document.addEventListener('DOMContentLoaded', function () {
    NotificationHelper.initNotificationDropdownEvents();
    NotificationHelper.subscribePusherNotifications();

    (async () => {
        //run immediately but don't block the app. load notification counts from indexdb
        await NotificationHelper.renderTopbarNotificationCount("web", 0, "initial");
        await NotificationHelper.renderTopbarNotificationCount("message", 0, "initial");
    })();

    LiveUpdates.start();
});

/*
 * Live updates without a 3rd party service (server: Controllers/Live_updates.php, Libraries/Live_events.php).
 *
 * - One request (live_updates/check) brings the new events of the user + the badge counts (only when something changed).
 * - One tab per browser sends it (leader: Web Locks, else a localStorage lease). The results go to every tab (BroadcastChannel,
 *   else storage events), so more open tabs don't make more requests.
 * - Every tab wants an interval (its visibility, its watchers like an open chat, idle time); the shortest one drives the polling.
 *   Quiet rounds slow it down step by step, errors back off up to 5 minutes, hidden tabs poll rarely (online status).
 * - Web Push wakes the pages right away when a notification arrives, so the normal interval can stay long.
 * - Pages: LiveUpdates.watch(name, level fast|medium, condition, eventType) while something live is open; listen to
 *   rise:chat_message, rise:ai_chat_updated, rise:ticket_updated or rise:live_event (event, data).
 *   rise:notification_received (data, seen): set seen.handled = true when the page shows it already (no alert), then
 *   mark it as read on the server and LiveUpdates.requestCheck(["web"]).
 */
const LiveUpdates = (() => {
    const SECOND = 1000;
    const LEVELS = {
        fast: {min: 4 * SECOND, max: 15 * SECOND}, //an open chat
        medium: {min: 10 * SECOND, max: 30 * SECOND}, //ticket list/details, ai chat list
        normal: {min: 20 * SECOND, max: 60 * SECOND} //max: check_notification_after_every
    };
    const HIDDEN_INTERVAL = 120 * SECOND; //keeps the online status (5 minutes) while the tabs are hidden
    const HIDDEN_INTERVAL_WITH_PUSH = 240 * SECOND;
    const PUSHER_INTERVAL = 120 * SECOND; //pusher is connected: only a fallback
    const MAX_ERROR_INTERVAL = 300 * SECOND;
    const IDLE_AFTER = 15 * 60 * SECOND;
    const MIN_GAP = 2 * SECOND; //between two checks
    const COUNTS_REFRESH = 5 * 60 * SECOND;
    const CATCH_UP_AFTER = 10 * 60 * SECOND; //a long sleep: refresh everything
    const RESET_AFTER = 50 * 60 * SECOND; //the server keeps the events for 60 minutes

    const tabId = Date.now().toString(36) + Math.random().toString(36).slice(2);
    const watchers = {};
    const pendingCounts = {};

    let started = false;
    let stopped = false;
    let isLeader = false;
    let bus = null;
    let timer = null;
    let requestInFlight = false;
    let quietRounds = 0;
    let failures = 0;
    let lastActivityAt = Date.now();
    let lastResultAt = 0;
    let handledUpToId = 0;
    let waitingSince = 0; //a non-leader tab asked for a check

    function _userId() {
        return (window.AppHelper && AppHelper.userId) ? AppHelper.userId : "";
    }

    function _storageKey(name) {
        return "rise_" + name + "_" + _userId();
    }

    function _read(name) {
        try {
            return JSON.parse(localStorage.getItem(_storageKey(name)) || "null");
        } catch (e) {
            return null;
        }
    }

    function _write(name, value) {
        try {
            localStorage.setItem(_storageKey(name), JSON.stringify(value));
        } catch (e) {
            //private mode/full storage: works per tab
        }
    }

    function _state() {
        const state = _read("live_state") || {};
        return {
            lastId: typeof state.lastId === "number" ? state.lastId : -1, //-1: start from now
            lastPollAt: state.lastPollAt || 0,
            lastCountsAt: state.lastCountsAt || 0
        };
    }

    /* tabs */

    function _initBus() {
        if (typeof BroadcastChannel !== "undefined") {
            bus = new BroadcastChannel("rise_live_" + _userId());
            bus.onmessage = function (e) {
                _onBusMessage(e.data);
            };
            return true;
        }

        if (window.localStorage) {
            window.addEventListener("storage", function (e) {
                if (e.key === _storageKey("live_bus") && e.newValue) {
                    try {
                        _onBusMessage(JSON.parse(e.newValue).message);
                    } catch (ex) {
                        //ignore
                    }
                }
            });
            bus = {
                postMessage: function (message) {
                    _write("live_bus", {message: message, nonce: Math.random()});
                }
            };
            return true;
        }

        return false;
    }

    function _post(message) {
        if (bus) {
            bus.postMessage(message);
        }
    }

    function _onBusMessage(message) {
        if (!message || stopped) {
            return;
        }

        if (message.type === "check_request" && isLeader) {
            $.each(message.counts || [], function (i, type) {
                pendingCounts[type] = true;
            });
            _checkSoon();
        } else if (message.type === "result") {
            _handleResult(message.result);
        } else if (message.type === "counts") {
            _renderCounts(message.counts, false);
        }
    }

    //the page asked for counts while the previous page still held the lead (ex. an opened ticket marked its notifications read): check now
    function _scheduleAsNewLeader() {
        if (Object.keys(pendingCounts).length) {
            _checkSoon();
        } else {
            _schedule();
        }
    }

    function _electLeader() {
        if (!bus) {
            isLeader = true; //can't share the results: every tab checks for itself
            return;
        }

        if (navigator.locks && navigator.locks.request) {
            navigator.locks.request("rise_live_leader_" + _userId(), function () {
                isLeader = true;
                _scheduleAsNewLeader();
                return new Promise(function () {
                    //hold the lock while this page is open
                });
            }).catch(function () {
                isLeader = true;
            });
            return;
        }

        //http sites (no Web Locks): a lease in localStorage
        const renewLease = function () {
            const lease = _read("live_leader");
            const now = Date.now();
            if (!lease || lease.tab === tabId || now - lease.ts > 15 * SECOND) {
                _write("live_leader", {tab: tabId, ts: now});
                const confirmed = _read("live_leader");
                const wasLeader = isLeader;
                isLeader = confirmed ? confirmed.tab === tabId : true;
                if (isLeader && !wasLeader) {
                    _scheduleAsNewLeader();
                }
            } else if (isLeader) {
                isLeader = false; //another tab took over while this one slept
            }
        };

        renewLease();
        setInterval(renewLease, 5 * SECOND);
        window.addEventListener("pagehide", function () {
            const lease = _read("live_leader");
            if (lease && lease.tab === tabId) {
                localStorage.removeItem(_storageKey("live_leader"));
            }
        });
    }

    /* interval */

    function _currentLevel() {
        let level = "normal";
        $.each(watchers, function (name, watcher) {
            let active = true;
            try {
                active = watcher.condition ? watcher.condition() : true;
            } catch (e) {
                active = false;
            }

            if (!active) {
                return; //closed or not visible now (watch() again replaces it)
            }

            if (watcher.eventType && NotificationHelper.isCoveredByPusher(watcher.eventType)) {
                return; //pusher sends these events right away
            }

            if (watcher.level === "fast" || (watcher.level === "medium" && level === "normal")) {
                level = watcher.level;
            }
        });

        return level;
    }

    function _normalMaxInterval() {
        let seconds = Number(AppHelper.settings.liveCheckInterval) || 60;
        seconds = Math.min(Math.max(seconds, 30), 300);
        return seconds * SECOND;
    }

    function _desiredInterval() {
        let interval;
        const isVisible = document.visibilityState === "visible";
        const isIdle = Date.now() - lastActivityAt > IDLE_AFTER;

        if (!isVisible || isIdle) {
            interval = WebPushHelper.isActive() ? HIDDEN_INTERVAL_WITH_PUSH : HIDDEN_INTERVAL;
        } else {
            const level = _currentLevel();
            const range = LEVELS[level];
            const max = level === "normal" ? _normalMaxInterval() : range.max;
            interval = Math.min(range.min * Math.pow(1.5, quietRounds), max);

            if (level === "normal" && NotificationHelper.isPusherActive()) {
                interval = Math.max(interval, PUSHER_INTERVAL);
            }
        }

        if (failures) {
            interval = Math.min(Math.max(interval, 10 * SECOND) * Math.pow(2, failures), MAX_ERROR_INTERVAL);
        }

        return interval * (0.9 + Math.random() * 0.2); //spread the requests of many users
    }

    function _schedule(delay) {
        if (stopped) {
            return;
        }

        clearTimeout(timer);
        timer = setTimeout(_tick, typeof delay === "number" ? delay : _desiredInterval());
    }

    function _tick() {
        if (stopped) {
            return;
        }

        if (isLeader) {
            _check();
        } else {
            //ask the leader; check directly when it doesn't answer (closed, frozen)
            if (waitingSince && Date.now() - waitingSince > 15 * SECOND) {
                waitingSince = 0;
                _check();
            } else {
                if (!waitingSince) {
                    waitingSince = Date.now();
                }
                _post({type: "check_request", counts: Object.keys(pendingCounts)});
                _schedule(Math.max(_desiredInterval(), 16 * SECOND)); //the answer resets this timer
            }
        }
    }

    function _checkSoon() {
        const sinceLast = Date.now() - (_state().lastPollAt || 0);
        _schedule(Math.max(0, MIN_GAP - sinceLast) + 50);
    }

    /* check */

    function _check() {
        if (requestInFlight || stopped) {
            return;
        }

        const state = _state();
        const now = Date.now();

        if (now - state.lastPollAt < MIN_GAP) {
            _schedule(MIN_GAP);
            return;
        }

        //no state or too old: start from now with full counts (the events of the gap are not available anymore)
        let lastId = state.lastId;
        if (!state.lastPollAt || now - state.lastPollAt > RESET_AFTER) {
            lastId = -1;
        }

        const counts = Object.keys(pendingCounts);
        if (now - (state.lastCountsAt || 0) > COUNTS_REFRESH) {
            counts.push("web", "message");
        }

        requestInFlight = true;
        state.lastPollAt = now;
        _write("live_state", state);

        $.ajax({
            url: AppHelper.settings.liveUpdatesUrl,
            type: "POST",
            dataType: "json",
            data: {
                last_id: lastId,
                counts: counts.join(","),
                active_message_id: getCookie("active_chat_id") || ""
            },
            success: function (result) {
                requestInFlight = false;
                if (!result || (!result.success && !result.signed_out)) {
                    _onError();
                    return;
                }

                const newState = _state();
                if (result.success) {
                    newState.lastId = result.last_id || 0;
                    if (lastId < 0 || counts.length) {
                        newState.lastCountsAt = Date.now();
                    }
                    $.each(counts, function (i, type) {
                        delete pendingCounts[type];
                    });
                }
                _write("live_state", newState);

                result.from_reset = lastId < 0;
                _post({type: "result", result: result});
                _handleResult(result);
            },
            error: function () {
                requestInFlight = false;
                _onError();
            }
        });
    }

    function _onError() {
        _post({type: "result", result: {error: true}});
        _handleResult({error: true});
    }

    //every tab (the leader too)
    function _handleResult(result) {
        if (!result) {
            return;
        }

        waitingSince = 0;

        if (result.signed_out) {
            stopped = true;
            clearTimeout(timer);
            return;
        }

        if (result.error) {
            failures = Math.min(failures + 1, 5);
            _schedule();
            return;
        }

        failures = 0;
        const now = Date.now();
        const hadResult = lastResultAt > 0;
        const longBreak = hadResult && now - lastResultAt > CATCH_UP_AFTER;
        lastResultAt = now;

        const events = result.events || [];
        let hasEvents = false;
        $.each(events, function (i, item) {
            if (item.id > handledUpToId) {
                handledUpToId = item.id;
                hasEvents = true;
                NotificationHelper.handleLiveEvent(item.event, item.data || {}, "poll");
            }
        });

        if (result.from_reset && result.last_id > handledUpToId) {
            handledUpToId = result.last_id;
        }

        _renderCounts(result.counts, true);

        //missed events can't be loaded: the open pages load their data again
        if (longBreak || (result.from_reset && hadResult)) {
            _catchUp();
        }

        quietRounds = hasEvents ? 0 : Math.min(quietRounds + 1, 10);
        _schedule(result.more ? MIN_GAP : undefined);
    }

    function _renderCounts(counts, playSound) {
        if (!counts) {
            return;
        }

        $.each(["web", "message"], function (i, type) {
            if (typeof counts[type] !== "undefined") {
                NotificationHelper.renderTopbarNotificationCount(type, Number(counts[type]) || 0, playSound ? "fetch_count" : "reset");
            }
        });
    }

    //after a sleep/connection loss: the open pages load their data again
    function _catchUp() {
        $(window).trigger("rise:ai_chat_updated", [{}]);
        $(window).trigger("rise:ticket_updated", [{}]);
        $(window).trigger("rise:chat_message", [{}]);
    }

    /* public */

    function start() {
        if (started || !_userId() || !(window.AppHelper && AppHelper.settings && AppHelper.settings.liveUpdatesUrl)) {
            return;
        }
        started = true;

        _initBus();
        _electLeader();

        handledUpToId = Math.max(_state().lastId, 0);

        $(document).on("visibilitychange", function () {
            if (document.visibilityState === "visible") {
                lastActivityAt = Date.now();
                if (Date.now() - (_state().lastPollAt || 0) > 15 * SECOND) {
                    requestCheck();
                } else {
                    _schedule();
                }
            }
        });

        let lastActivityCheck = 0;
        $(document).on("mousedown keydown touchstart scroll", function () {
            const now = Date.now();
            const wasIdle = now - lastActivityAt > IDLE_AFTER;
            lastActivityAt = now;
            if (wasIdle && now - lastActivityCheck > 30 * SECOND) {
                lastActivityCheck = now;
                requestCheck(); //back from a long break
            }
        });

        //first check of the page: a little later (the page's own requests first); a check of another page counts
        //counts requested by the page (the badge shows the cached count until then): soon
        const sinceLast = Date.now() - (_state().lastPollAt || 0);
        const firstDelay = Object.keys(pendingCounts).length ? SECOND : Math.max(3 * SECOND, Math.min(_desiredInterval() - sinceLast, 20 * SECOND));
        _schedule(firstDelay);
    }

    //something live is open on this page. level: fast|medium. condition(): false = not open now. eventType: chat|ai_chat|ticket (skipped when pusher sends it)
    function watch(name, level, condition, eventType) {
        const isNew = !watchers[name];
        watchers[name] = {level: level, condition: condition, eventType: eventType};
        if (isNew) {
            quietRounds = 0;
            _schedule();
        }
    }

    function unwatch(name) {
        delete watchers[name];
    }

    //something just happened (the user sent a message): check more often for a while
    function boost() {
        quietRounds = 0;
        lastActivityAt = Date.now();
        _schedule();
    }

    //check now (counts: ["web", "message"] to calculate them)
    function requestCheck(counts) {
        if (stopped) {
            return;
        }

        $.each(counts || [], function (i, type) {
            pendingCounts[type] = true;
        });

        if (!started) {
            return; //a page script asked before start() (ex. an opened ticket marked its notifications read): the first check brings these counts
        }

        if (isLeader) {
            _checkSoon();
        } else {
            if (!waitingSince) {
                waitingSince = Date.now();
            }
            _post({type: "check_request", counts: counts || []});
            _schedule(Math.max(_desiredInterval(), 16 * SECOND));
        }
    }

    //a count changed in this tab (marked as read): show it in the other tabs too
    function shareCounts(counts) {
        _post({type: "counts", counts: counts});
    }

    return {
        start,
        watch,
        unwatch,
        boost,
        requestCheck,
        shareCounts
    };
})();

/*
 * Web Push (VAPID, built-in): the browser subscribes with the app's public key; the subscription is saved by
 * live_updates/save_push_subscription (again once a day, or when the user/subscription changes).
 * One subscription per browser: it's bound to the user who signed in last. Signing out removes the binding.
 * The service worker (Pwa::service_worker) shows the notification and tells the open pages (RISE_PUSH).
 */
const WebPushHelper = (() => {
    let registration = null;

    function _key(name) {
        return "rise_" + name + "_" + AppHelper.userId;
    }

    function _get(name) {
        try {
            return localStorage.getItem(_key(name));
        } catch (e) {
            return null;
        }
    }

    function _set(name, value) {
        try {
            if (value) {
                localStorage.setItem(_key(name), value);
            } else {
                localStorage.removeItem(_key(name));
            }
        } catch (e) {
            //ignore
        }
    }

    //not per user: tells which user this browser's subscription is bound to (user|endpoint|date)
    function _getBinding() {
        try {
            return localStorage.getItem("rise_web_push_binding");
        } catch (e) {
            return null;
        }
    }

    function _setBinding(value) {
        try {
            if (value) {
                localStorage.setItem("rise_web_push_binding", value);
            } else {
                localStorage.removeItem("rise_web_push_binding");
            }
        } catch (e) {
            //ignore
        }
    }

    function isConfigured() {
        return !!(window.AppHelper && AppHelper.userId && AppHelper.settings && AppHelper.settings.webPushPublicKey && window.isSecureContext && "serviceWorker" in navigator && "PushManager" in window && "Notification" in window);
    }

    function _isWanted() {
        return AppHelper.settings.userEnableWebNotification == "1" && AppHelper.settings.userDisablePushNotification !== "1";
    }

    //the service worker shows the notifications of this browser
    function isActive() {
        return isConfigured() && Notification.permission === "granted" && _get("web_push") === "1";
    }

    function _base64UrlToUint8Array(value) {
        const padding = "=".repeat((4 - value.length % 4) % 4);
        const raw = atob((value + padding).replace(/-/g, "+").replace(/_/g, "/"));
        const output = new Uint8Array(raw.length);
        for (let i = 0; i < raw.length; i++) {
            output[i] = raw.charCodeAt(i);
        }
        return output;
    }

    function _isSameKey(subscription) {
        const key = subscription && subscription.options && subscription.options.applicationServerKey;
        if (!key) {
            return false;
        }

        const bytes = new Uint8Array(key);
        const expected = _base64UrlToUint8Array(AppHelper.settings.webPushPublicKey);
        if (bytes.length !== expected.length) {
            return false;
        }

        for (let i = 0; i < bytes.length; i++) {
            if (bytes[i] !== expected[i]) {
                return false;
            }
        }
        return true;
    }

    async function init(serviceWorkerRegistration) {
        if (!isConfigured() || !serviceWorkerRegistration) {
            return;
        }

        registration = serviceWorkerRegistration;

        if (!_isWanted()) {
            await unsubscribe();
        } else if (Notification.permission === "granted") {
            await subscribe();
        } else {
            _set("web_push", "");
        }
    }

    async function subscribe() {
        if (!registration || !isConfigured() || !_isWanted() || Notification.permission !== "granted") {
            return;
        }

        try {
            let subscription = await registration.pushManager.getSubscription();
            if (subscription && !_isSameKey(subscription)) {
                await subscription.unsubscribe(); //old keys or another push service (Pusher Beams)
                subscription = null;
            }

            if (!subscription) {
                subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: _base64UrlToUint8Array(AppHelper.settings.webPushPublicKey)
                });
            }

            const json = subscription.toJSON();
            //once a day, and whenever another user signed in on this browser (the subscription must follow the user)
            const marker = AppHelper.userId + "|" + json.endpoint + "|" + new Date().toISOString().slice(0, 10);
            if (_getBinding() === marker && _get("web_push") === "1") {
                return;
            }

            $.ajax({
                url: AppHelper.settings.webPushSubscribeUrl,
                type: "POST",
                dataType: "json",
                data: {
                    endpoint: json.endpoint,
                    p256dh: json.keys ? json.keys.p256dh : "",
                    auth: json.keys ? json.keys.auth : ""
                },
                success: function (result) {
                    const success = result && result.success;
                    _set("web_push", success ? "1" : "");
                    _setBinding(success ? marker : "");
                }
            });
        } catch (e) {
            _set("web_push", "");
            console.log("Web push subscription failed: ", e);
        }
    }

    //a push for another user reached this browser (stale binding): bind it to the signed in user again
    function rebind() {
        _setBinding("");
        subscribe();
    }

    //sign out: this browser shouldn't get the notifications of the signed out user. keeps the browser subscription
    function unbind() {
        const binding = _getBinding();
        _setBinding("");
        _set("web_push", "");

        if (!registration || !binding) {
            return Promise.resolve();
        }

        return registration.pushManager.getSubscription().then(subscription => {
            if (!subscription) {
                return;
            }

            return new Promise(resolve => {
                $.ajax({
                    url: AppHelper.settings.webPushUnsubscribeUrl,
                    type: "POST",
                    dataType: "json",
                    timeout: 2000,
                    data: {endpoint: subscription.endpoint},
                    complete: resolve
                });
            });
        }).catch(() => {});
    }

    async function unsubscribe() {
        _set("web_push", "");
        _setBinding("");

        if (!registration) {
            return;
        }

        try {
            const subscription = await registration.pushManager.getSubscription();
            if (subscription && _isSameKey(subscription)) {
                const endpoint = subscription.endpoint;
                await subscription.unsubscribe();
                $.ajax({
                    url: AppHelper.settings.webPushUnsubscribeUrl,
                    type: "POST",
                    dataType: "json",
                    data: {endpoint: endpoint}
                });
            }
        } catch (e) {
            console.log("Web push unsubscribe failed: ", e);
        }
    }

    return {
        init,
        isActive,
        isConfigured,
        subscribe,
        unsubscribe,
        rebind,
        unbind
    };
})();

const NotificationHelper = (() => {
    const notificationSelector = {
        web: "#web-notification-icon",
        message: "#message-notification-icon"
    };

    const notificationName = {
        web: "web_notification_count",
        message: "message_notification_count"
    };

    let pusherSubscribed = false;

    function playNotificationSound() {
        const volume = _getNotificationSoundVolume();
        if (!volume || document.visibilityState !== 'visible') {
            return;
        }

        const playerId = "notificationPlayer";

        if (!document.getElementById(playerId)) {
            const player = document.createElement("audio");
            player.src = AppHelper.notificationSoundSrc;
            player.id = playerId;
            player.type = "audio/mpeg";
            player.volume = volume;
            document.body.appendChild(player);
        }

        const player = document.getElementById(playerId);
        player.play().catch((e) => {
            console.warn("Notification sound play failed:", e);
        });
    }

    let pusherInstance = null;
    let typingChannel = null;

    //one connection per page; every channel is private (authorized by notifications/pusher_auth)
    function getPusher() {
        if (!pusherInstance && _isPusherEnabled()) {
            const auth = {params: {}, headers: {}};
            if (AppHelper.csrfTokenName && AppHelper.csrfHash) {
                auth.params[AppHelper.csrfTokenName] = AppHelper.csrfHash;
                auth.headers["X-CSRF-TOKEN"] = AppHelper.csrfHash;
            }

            pusherInstance = new Pusher(AppHelper.settings.pusherKey, {
                cluster: AppHelper.settings.pusherCluster,
                forceTLS: true,
                authEndpoint: AppHelper.settings.pusherAuthUrl,
                auth: auth
            });
        }

        return pusherInstance;
    }

    function subscribePusherNotifications() {
        if (!_isPusherEnabled()) {
            return;
        }

        const pusher = getPusher();
        const channel = pusher.subscribe("private-user_" + AppHelper.userId + "_channel");

        channel.bind('rise-pusher-event', function (data) {
            handleLiveEvent("notification", data, "pusher");
        });

        channel.bind('rise-chat-event', function (data) {
            handleLiveEvent("chat", data, "pusher");
        });

        //client/public ai chat changed (new message, transfer, status): the review page and the client's chat panel reload it
        channel.bind('rise-ai-chat-event', function (data) {
            handleLiveEvent("ai_chat", data, "pusher");
        });

        //ticket changed (new ticket, reply, note, status, assignee): ids only, the pages load the content themselves
        channel.bind('rise-ticket-event', function (data) {
            handleLiveEvent("ticket", data, "pusher");
        });

        channel.bind('pusher:subscription_succeeded', function () {
            pusherSubscribed = true;
        });

        channel.bind('pusher:subscription_error', function (error) {
            pusherSubscribed = false;
            console.log("Pusher subscription failed: ", error);
        });

        //after a connection loss: catch up what was missed
        let connectionLost = false;
        pusher.connection.bind('state_change', function (states) {
            if (states.previous === "connected") {
                connectionLost = true;
            } else if (states.current === "connected" && connectionLost) {
                connectionLost = false;
                LiveUpdates.requestCheck(["web", "message"]);
                $(window).trigger("rise:ai_chat_updated", [{}]);
                $(window).trigger("rise:ticket_updated", [{}]);
                $(window).trigger("rise:chat_message", [{}]);
            }
        });
    }

    //typing indicator of the open chat (one channel at a time)
    function subscribeTypingChannel(messageId, callback) {
        const pusher = getPusher();
        if (!pusher || !_isChatViaPusherEnabled()) {
            return;
        }

        if (typingChannel) {
            pusher.unsubscribe(typingChannel.name);
            typingChannel = null;
        }

        if (messageId) {
            typingChannel = pusher.subscribe("private-user_" + AppHelper.userId + "_message_id_" + messageId + "_channel");
            typingChannel.bind('rise-chat-typing-event', callback);
        }
    }

    //realtime events are arriving: no need to poll
    function isPusherActive() {
        return !!(pusherSubscribed && pusherInstance && pusherInstance.connection.state === "connected");
    }

    function isChatViaPusherActive() {
        return _isChatViaPusherEnabled() && isPusherActive();
    }

    //pusher sends this event type to this page right away
    function isCoveredByPusher(eventType) {
        if (eventType === "chat" || eventType === "ai_chat") {
            return isChatViaPusherActive();
        }
        return isPusherActive();
    }

    /*
     * One handler for the live events of the poller and of pusher.
     * source: poll|pusher
     */
    function handleLiveEvent(event, data, source) {
        data = data || {};

        if (source === "poll" && isCoveredByPusher(event)) {
            return; //this page got it from pusher already
        }

        if (event === "notification") {
            _handleNotificationEvent(data, source);
        } else if (event === "chat") {
            if (data.message_id && window.activeChatMessageId && data.message_id == window.activeChatMessageId) {
                $(window).trigger("rise:chat_message", [data]); //the open chat loads the new messages
            }
            if (source === "pusher") {
                LiveUpdates.requestCheck(["message"]);
            }
        } else if (event === "ai_chat") {
            if (data.ai_chat_id) {
                $(window).trigger("rise:ai_chat_updated", [data]);
            }
            if (source === "pusher") {
                LiveUpdates.requestCheck(["message"]); //waiting ai chats are in the messages badge
            }
        } else if (event === "ticket") {
            if (data.ticket_id) {
                $(window).trigger("rise:ticket_updated", [data]);
            }
        }

        $(window).trigger("rise:live_event", [event, data, source]);
    }

    function _handleNotificationEvent(data, source) {
        //an open page can tell it's already seen there (ex. the open ticket shows the reply): no alert, the page marks it as read
        const seen = {handled: false};
        $(window).trigger("rise:notification_received", [data, seen]);
        if (seen.handled) {
            return;
        }

        if (!_isWebNotificationEnabled()) {
            return;
        }

        if (source === "pusher") {
            LiveUpdates.requestCheck(["web"]);
        }

        const isFocused = document.visibilityState === 'visible' && document.hasFocus();

        if (isFocused || (document.visibilityState === 'visible' && !_canShowBrowserNotification(data))) {
            if (_claimNotification(data)) {
                showAppNotification(data);
            }
        } else if (!WebPushHelper.isActive() && _canShowBrowserNotification(data)) {
            //web push shows it by the service worker
            if (_claimNotification(data)) {
                showBrowserNotification(data);
            }
        }
    }

    //one alert per notification in all tabs (and for web push + poller)
    function _claimNotification(data) {
        const id = data && data.notification_id ? String(data.notification_id) : "";
        if (!id || data.test_event) {
            return true;
        }

        const key = "rise_shown_notifications_" + AppHelper.userId;
        let shown = {};
        try {
            shown = JSON.parse(localStorage.getItem(key) || "{}") || {};
        } catch (e) {
            shown = {};
        }

        if (shown[id]) {
            return false;
        }

        const now = Date.now();
        $.each(Object.keys(shown), function (i, shownId) {
            if (now - shown[shownId] > 30 * 60 * 1000) {
                delete shown[shownId];
            }
        });
        shown[id] = now;

        try {
            localStorage.setItem(key, JSON.stringify(shown));
        } catch (e) {
            //ignore
        }
        return true;
    }

    //message from the service worker: a web push arrived (shown = the service worker showed the notification)
    function handleWebPushMessage(data, shown) {
        if (!data) {
            return;
        }

        if (data.user_id && window.AppHelper && AppHelper.userId && String(data.user_id) !== String(AppHelper.userId)) {
            //it's for another user who used this browser before: never show it, move the subscription to this user
            WebPushHelper.rebind();
            return;
        }

        if (shown) {
            _claimNotification(data); //don't show it again in the app
        } else if (document.visibilityState === 'visible' && document.hasFocus() && _claimNotification(data)) {
            showAppNotification(data);
        }

        LiveUpdates.requestCheck(["web"]);
    }

    function showAppNotification(data) {
        var appAlertText = data.title + " " + data.message;
        if (data.url_attributes) {
            appAlertText = "<a class='color-white' " + data.url_attributes + ">" + appAlertText + "</a>";
        }
        appAlert.info(appAlertText, { duration: 10000 });
        playNotificationSound();
    }

    function showBrowserNotification(data) {
        var notificationData = {
            icon: data.icon,
            body: data.message,
            tag: data.notification_id, //to prevent multiple notifications for multiple tab
        };

        if (isMobile()) {
            showAppNotification(data);
        } else {
            var notification = new Notification(data.title, notificationData);

            var timeout = data.notificationTimeout ? data.notificationTimeout : 10000;
            setTimeout(notification.close.bind(notification), timeout);

            notification.onclick = function () {
                handleNotificationClick(data);
                //remove notification
                notification.close();
            };
        }

        playNotificationSound();
    };

    function requestBrowserNotificationPermission() {
        if (!_isHttps() || !_isWebNotificationEnabled() || !window.Notification || Notification.permission == 'denied') {
            return;
        }

        if (Notification.permission !== "granted") {
            const request = Notification.requestPermission();
            if (request && request.then) {
                request.then(function (permission) {
                    if (permission === "granted") {
                        WebPushHelper.subscribe();
                    }
                });
            }
        }
    }

    //kept for plugins: the counts come with the live updates now
    function initTimeBasedNotificationChecking() {
        LiveUpdates.start();
    }

    async function renderTopbarNotificationCount(type, count, countType = "reset") {

        if (type != "web" && type != "message") {
            return;
        }

        //countType = initial/fetch_count/reset

        const selectorId = notificationSelector[type];
        const indexedItemName = notificationName[type];

        const savedCount = await IDBHelper.getValue(indexedItemName);

        if (countType == "initial") {
            count = savedCount;
        } else {
            IDBHelper.setValue(indexedItemName, count);
        }

        let badge = "";
        if (count > 0) {
            badge = "<span class='badge bg-danger up'>" + count + "</span>";
        }
        $(selectorId).find(".notification-badge-container").html(badge);

        if (type == "web") {
            _setAppBadge(count);
        }

        if (type == "message" && window.prepareUnreadMessageChatBox && count > 0) {
            window.prepareUnreadMessageChatBox(count);
        }

        if (countType == "fetch_count") {
            //new messages: sound (the web notifications play it with their alert)
            if (type == "message" && count > savedCount && !isChatViaPusherActive()) {
                playNotificationSound();
            }

            if (count > 0) {
                requestBrowserNotificationPermission();
            }
        }
    }

    function initNotificationDropdownEvents() {
        $(notificationSelector.web).on('click', function () {
            _fetchNotificationList("web", true);
        });
    }

    function updateLastMessageCheckingStatus() {
        _updateLastNotificationCheckingStatus("message");
    }

    function _getNotificationSoundVolume() {
        if (AppHelper && AppHelper.settings && AppHelper.settings.notificationSoundVolume) {
            return Number("0." + AppHelper.settings.notificationSoundVolume) || 0;
        }
        return 0;
    }

    function _isHttps() {
        if (AppHelper && AppHelper.https == "1") {
            return true;
        }
    }

    function _isPusherEnabled() {
        return AppHelper && AppHelper.userId && AppHelper.settings && AppHelper.settings.enablePushNotification == "1" && AppHelper.settings.pushService === "pusher" && AppHelper.settings.pusherKey && AppHelper.settings.pusherCluster && typeof Pusher !== 'undefined';
    }

    function _isChatViaPusherEnabled() {
        return AppHelper && AppHelper.settings && AppHelper.settings.enablePushNotification == "1" && AppHelper.settings.pushService === "pusher" && AppHelper.settings.enableChatViaPusher == "1";
    }

    function _isWebNotificationEnabled() {
        return AppHelper && AppHelper.userId && AppHelper.settings && AppHelper.settings.userEnableWebNotification == "1";
    }

    function _canShowBrowserNotification(data) {
        if (data && data.test_event) {
            return _isHttps() && window.Notification && Notification.permission == 'granted';
        }

        if (AppHelper && AppHelper.userId && getCookie("pusher_beams_user_started_" + AppHelper.userId) == "1" && AppHelper.settings.pushService === "pusher") {
            return false; // Beams is already started. Don't show duplicate notification. Show in app notification
        }

        return _isHttps() && window.Notification && Notification.permission == 'granted' && AppHelper && AppHelper.settings && AppHelper.settings.userDisablePushNotification !== "1";
    }

    function _fetchNotificationList(type, updateStatus = false) {
        const $selector = $(notificationSelector[type]);
        const notificationListUrl = $selector.data("list_url");
        if (!notificationListUrl) {
            return;
        }
        appAjaxRequest({
            url: notificationListUrl,
            type: "POST",
            dataType: 'json',
            success: function (result) {
                if (result.success) {
                    $selector.parent().find(".dropdown-details").html(result.notification_list);

                    if (updateStatus) {
                        _updateLastNotificationCheckingStatus(type);
                    }
                }
            }
        });
    }

    //app icon badge of the installed app (Badging API) = unread notifications. a plugin can take it over with window.riseAppBadge = false
    function _setAppBadge(count) {
        if (window.riseAppBadge === false || !navigator.setAppBadge) {
            return;
        }

        count = Number(count) || 0;
        (count > 0 ? navigator.setAppBadge(count) : navigator.clearAppBadge()).catch(function () {});
    }

    function _updateLastNotificationCheckingStatus(type = "web") {

        const statusUpdateUrl = $(notificationSelector[type]).data("status_update_url");
        if (!statusUpdateUrl) {
            return;
        }
        appAjaxRequest({
            url: statusUpdateUrl,
            type: "POST",
            success: function () {
                renderTopbarNotificationCount(type, 0);
                const counts = {};
                counts[type] = 0;
                LiveUpdates.shareCounts(counts);
            }
        });
    }

    function handleNotificationClick(data) {
        if (data && data.url_attributes && data.notification_id) {
            var linkId = 'push-notification-link-' + data.notification_id;
            $("#default-navbar").append("<a id='" + linkId + "' " + data.url_attributes + "></a>");

            var $link = $("#" + linkId);

            //mark the notification as read
            if (!data.isReminder) {
                appAjaxRequest({
                    url: AppHelper.settings.pushNotficationMarkAsReadUrl + '/' + data.notification_id
                });
            }

            if ($link.attr("data-act")) {
                $link.trigger("click");  //if the link is modal
            } else if ($link.attr("href")) {
                window.location.href = $link.attr("href"); //if the link is not a modal
            }

            //remove link
            $link.remove();
            window.focus();
        } else if (data && data.url) {
            window.location.href = data.url;
        }
    }

    return {
        initTimeBasedNotificationChecking,
        initNotificationDropdownEvents,
        playNotificationSound,
        renderTopbarNotificationCount,
        requestBrowserNotificationPermission,
        subscribePusherNotifications,
        getPusher,
        subscribeTypingChannel,
        isPusherActive,
        isChatViaPusherActive,
        isCoveredByPusher,
        handleLiveEvent,
        handleWebPushMessage,
        showBrowserNotification,
        updateLastMessageCheckingStatus,
        handleNotificationClick
    };
})();

//sign out: remove this browser's push binding first, so the signed out user's notifications don't appear here
$(document).on("click", "a[href$='signin/sign_out']", function (e) {
    if (!WebPushHelper.isConfigured()) {
        return;
    }

    e.preventDefault();
    const url = this.href;
    let done = false;
    const go = () => {
        if (!done) {
            done = true;
            window.location.href = url;
        }
    };

    setTimeout(go, 2500); //never block the sign out
    WebPushHelper.unbind().then(go, go);
});
