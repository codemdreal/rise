setThemeColor();
window.lastAjaxRequestTime = 0;
window.minAjaxRequestInterval = 300;

function appAjaxRequest(options) {
    const now = Date.now();
    const scheduledTime = Math.max(window.lastAjaxRequestTime + window.minAjaxRequestInterval, now);
    const delay = scheduledTime - now;

    window.lastAjaxRequestTime = scheduledTime;

    setTimeout(() => {
        $.ajax(options);
    }, delay);
}

const IDBHelper = (() => {
    const DB_NAME = 'RISE_indexedDB';
    const STORE_NAME = 'rise_store';
    const DB_VERSION = 1;

    function isSupported() {
        return 'indexedDB' in window;
    }

    function getUserId() {
        return (window.AppHelper && AppHelper.userId) ? AppHelper.userId : 0;
    }

    function openDB() {
        return new Promise((resolve, reject) => {
            if (!isSupported()) {
                return reject('IndexedDB not supported');
            }

            const request = indexedDB.open(DB_NAME, DB_VERSION);

            request.onupgradeneeded = (event) => {
                const db = event.target.result;

                if (!db.objectStoreNames.contains(STORE_NAME)) {
                    const store = db.createObjectStore(STORE_NAME, { keyPath: 'id' });
                    store.createIndex('userId', 'userId', { unique: false });
                }
            };

            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error);
        });
    }

    async function setValue(key, value) {
        if (!isSupported()) {
            return new Promise((resolve, reject) => {
                console.log("IndexedDB not supported");
                resolve(false); //don't show error message
            });
        }
        const userId = getUserId();
        const db = await openDB();
        const tx = db.transaction(STORE_NAME, 'readwrite');
        const store = tx.objectStore(STORE_NAME);

        const data = {
            id: `user_${userId}_${key}`,
            userId: userId,
            key: key,
            value: value
        };

        return new Promise((resolve, reject) => {
            const req = store.put(data);
            req.onsuccess = () => resolve(true);
            req.onerror = () => reject(req.error);
        });
    }

    async function getValue(key) {
        if (!isSupported()) {
            return new Promise((resolve, reject) => {
                console.log("IndexedDB not supported");
                resolve(""); //don't show error message
            });
        }
        const userId = getUserId();
        const db = await openDB();
        const tx = db.transaction(STORE_NAME, 'readonly');
        const store = tx.objectStore(STORE_NAME);

        const id = `user_${userId}_${key}`;

        return new Promise((resolve, reject) => {
            const req = store.get(id);
            req.onsuccess = () => resolve(req.result ? req.result.value : null);
            req.onerror = () => reject(req.error);
        });
    }

    return {
        isSupported,
        setValue,
        getValue,
    };
})();


//hide the page pre-loader once the page is ready (DOM + scripts), not on window load:
//window load waits for every image/iframe (ex: slow external images on public pages), so the page stayed hidden behind the loader
var removePagePreLoader = function () {
    var $preLoader = $('#pre-loader');
    if (!$preLoader.length || $preLoader.data("removing")) {
        return;
    }

    $preLoader.data("removing", true).delay(250).fadeOut(function () {
        $preLoader.remove();
    });
};

$(document).ready(removePagePreLoader);
$(window).on('load', removePagePreLoader); //fallback

$(document).ready(function () {
    $.ajaxSetup({ cache: false });

    setThemeColor();

    syncThemeColorMeta();

    //clicked on toggle button
    $('.sidebar-toggle-btn').on('click', function () {
        toggleLeftMenu(true);
    });

    //it's already in minimized state from server
    if ($("body").hasClass('sidebar-toggled')) {
        setTimeout(function () {
            toggleLeftMenu();
        }, 200);
    }

    //call the feather.replace() method
    feather.replace();

    $(document).bind("ajaxComplete", function () {
        feather.replace();
    });

    //expand or collapse sidebar menu 
    $("#sidebar-toggle-md").click(function () {
        $("#sidebar").toggleClass('collapsed');
        if ($("#sidebar").hasClass("collapsed")) {
            $(this).find(".fa").removeClass("fa-dedent");
            $(this).find(".fa").addClass("fa-indent");
        } else {
            $(this).find(".fa").addClass("fa-dedent");
            $(this).find(".fa").removeClass("fa-indent");
        }
    });

    $("#sidebar-collapse").click(function () {
        $("#sidebar").addClass('collapsed');
    });

    //expand or collaps sidebar menu items
    $("#sidebar-menu > .expand > a").click(function () {
        var $target = $(this).parent();
        if ($target.hasClass('main')) {
            if ($target.hasClass('open')) {
                $target.removeClass('open');
            } else {
                $("#sidebar-menu >.expand").removeClass('open');
                $target.addClass('open');
            }
            if (!$(this).closest(".collapsed").length) {
                return false;
            }
        }
    });


    $("#sidebar-toggle").click(function () {
        $("body").toggleClass("off-screen");
        $("#sidebar").removeClass("collapsed");
        $("#sidebar").toggleClass("w100p");
        $("#page-container").toggleClass("hide");
    });

    $(".change-theme").click(function () {
        if ($(this).attr("data-color")) {
            $(".custom-theme-color").remove();
            //set theme color
            setCookie("theme_color", $(this).attr("data-color"));
            setThemeColor();
        } else {
            //reset theme
            $(".custom-theme-color").remove();
            setCookie("theme_color", "");
            AppChart.refresh();
        }

    });

    //set custom scrollbar
    setPageScrollable();
    setMenuScrollable();
    $(window).resize(function () {
        setPageScrollable();
        setMenuScrollable();
    });

    $('body').on('click', '.timeline-images:not(.app-modal-view) a', function () {

        var $gallery = $(this).closest(".timeline-images");

        $gallery.magnificPopup({
            delegate: 'a',
            type: 'image',
            closeOnContentClick: false,
            closeBtnInside: false,
            mainClass: 'mfp-with-zoom mfp-img-mobile',
            gallery: {
                enabled: true
            },
            image: {
                titleSrc: 'data-title'
            },
            callbacks: {
                change: function (item) {

                    var itemData = $(item.el).data();
                    setTimeout(function () {
                        if (itemData && itemData.viewer === 'google') {
                            $(".mfp-content").addClass("full-width-mfp-content");
                        } else {
                            $(".mfp-content").removeClass("full-width-mfp-content");
                        }
                    });

                }
            }
        });
        $gallery.magnificPopup('open');

        return false;

    });


    //convert buttons to dropdown in mobive view
    convertTabButtonsToDropdownOnMobileView();
    convertTabButtonsToDropdownOnMobileView(".convert-to-dropdown-on-mobile");
    //show home button if there is no dropdown to show
    if (!$("#mobile-function-button").html()) {
        var dashboardLink = $("#mobile-function-button").attr("data-home-url") || $("#dashboard-link").attr("href");
        $("#mobile-function-button").html("<a class='nav-link home-btn' href='" + dashboardLink + "'><i data-feather='home' class='icon'></i></a>");
        addMobileBottomMenuLabel($("#mobile-function-button .home-btn"), $("#mobile-function-button").attr("data-home-label"));
    }
    feather.replace(); //icons were drawn above, before these buttons existed (pages without ajax calls never redraw them)

    //replace icon on row collapsing in responsive state of datatable
    $('body').on('click', '.dataTable tr', function () {
        if ($(this).hasClass("parent")) {
            feather.replace();
        }
    });

    //add a hidden filed in form when clicking on delete file link
    $('body').on('click', '.delete-saved-file', function () {
        var fileName = $(this).attr("data-file_name");
        //add a hidden filed with the file name for delete
        $(this).closest(".saved-file-item-container").html("<input type='hidden' name=delete_file[] value='" + fileName + "' />");
        return false;
    });

    //apply summernote on textarea after click
    $('body').on('focus', 'textarea', function () {
        initOnDemandWYSIWYGEditor($(this));
    });

    //show/hide summernote dropdown
    $('body').on('click', ".note-editor [data-toggle='dropdown']", function (e) {
        $(this).closest("div").find("ul.dropdown-menu").toggleClass("show");
    });

    //hide dropdown on clicking outside of the content
    $('body').on('click', function (e) {
        if (!($(e.target).hasClass("dropdown-toggle") || $(e.target).closest(".dropdown-toggle").length)) {
            $(".note-editor [data-toggle='dropdown']").each(function () {
                $(this).closest("div").find("ul.dropdown-menu").removeClass("show");
            });
        }
    });

    setTimeout(function () {
        $('body').on('click', '.note-btn', function () {
            var $noteBtn = $(this);
            setTimeout(function () {
                if ($noteBtn.hasClass("note-icon-link")
                    || $noteBtn.find(".note-icon-link").length
                    || $noteBtn.hasClass("note-icon-picture")
                    || $noteBtn.find(".note-icon-picture").length
                    || $noteBtn.hasClass("note-icon-video")
                    || $noteBtn.find(".note-icon-video").length
                ) {
                    var $modals = $('.modal');
                    $modals.each(function () {
                        var $modalEl = $(this);
                        if ($modalEl.hasClass("note-modal")) {
                            var modalInstance = bootstrap.Modal.getInstance($modalEl[0]);
                            if (modalInstance) {
                                modalInstance.dispose();
                            }
                        }
                    });
                }
            }, 300);

            $(".note-modal .btn-close, .note-link-btn, .note-image-btn, .note-video-btn").click(function () {
                $(".note-modal").remove();
            });
        });
    }, 1000);


    //show dropdowns of navbar like a collapse panel in mobile devices
    $("#personal-language-icon, #web-notification-icon, #message-notification-icon, #user-dropdown-icon, #project-timer-icon, #quick-add-icon").click(function () {
        if (isMobile()) {
            var $dropdown = $(this).closest("li").find('.dropdown-menu'),
                handlerId = $(this).attr("id");

            $("#navbar").find('.dropdown-menu').addClass("hide");

            if ($("#navbar").find("[data-clone-id='" + handlerId + "']").attr("data-clone-id")) {
                //close dropdown
                $(this).closest("#navbar").find("[is-clone='1']").remove();
            } else {
                //open dropdown
                $(this).closest("#navbar").find("[is-clone='1']").remove(); //remove previously opened dropdown first
                appendDropdownClone($dropdown, handlerId);
            }

        }

    });

    //save the selected tab of ajax-tab list to cookie user-wise
    $('body').on('click', '[data-bs-toggle="ajax-tab"] li a', function () {
        var tab = $(this).attr("data-bs-target"),
            tabList = $(this).closest("ul").attr("id");

        setCookie("user_" + AppHelper.userId + "_" + tabList, tab);
    });

    //set keyboard condition
    document.onkeyup = function (e) {
        if (document.activeElement) {
            var activeElement = document.activeElement.tagName;

            if (activeElement) {
                activeElement = activeElement.toLowerCase();
            }

            //Shortcut isn't triggers when typing in rich text editor
            var isInTextEditor = $(document.activeElement).closest(".note-frame").length;
            if (activeElement !== "input" && activeElement !== "textarea" && !isInTextEditor && !$("#ajaxModal").hasClass('in') && !$("#confirmationModal").hasClass('in') && (!AppHelper.settings.disableKeyboardShortcuts || AppHelper.settings.disableKeyboardShortcuts === "0")) {
                var triggerBtn = keyboardShortcuts(e.which);

                $("body").find(triggerBtn).first().trigger("click");
            }
        }

        //close modal if esc pressed
        if (e.keyCode === 27) {
            $('#ajaxModal').modal("hide");
        }
    };

    //close popover on clicking outside
    //don't close popover on clicking popover content
    //this is for custom popover
    $(document).on('click', function (e) {
        $('.app-popover').each(function () {
            if (!$(this).is(e.target) && $(this).has(e.target).length === 0 && $('.popover').has(e.target).length === 0) {
                $(".app-popover").remove();
            }

            //Ref: https://stackoverflow.com/a/14857326/10735160
        });
    });

    //close popover on clicking outside
    //don't close popover on clicking popover content
    //this is for bs popover
    $('body').on('click', function (e) {
        //did not click a popover toggle or popover content
        if (!($(e.target).attr("aria-describedby") || $(e.target).hasClass("bs-popover-end") || $(e.target).closest(".bs-popover-end").length)) {
            $('[data-bs-toggle="popover"]').popover('hide');
        }
    });


    var color = getCookie("theme_color");
    if (color == "1E202D") {
        $(".g-recaptcha").attr("data-theme", "dark");
    }

    var addCommentLink = function (event) {
        //modify comment link copied text on pasting
        var clipboardData = event.originalEvent.clipboardData.getData('text/plain');
        if (clipboardData.indexOf('/#comment') > -1) {
            //pasted comment link
            event.preventDefault();

            var splitClipboardData = clipboardData.split("/"),
                splitClipboardDataCount = splitClipboardData.length,
                commentId = splitClipboardData[splitClipboardDataCount - 1];

            if (!commentId) {
                //there has an extra / at last
                splitClipboardDataCount = splitClipboardDataCount - 1;
                commentId = splitClipboardData[splitClipboardDataCount - 1];
            }

            var splitCommentId = commentId.split("-");
            commentId = splitCommentId[1];

            var taskId = splitClipboardData[splitClipboardDataCount - 2];

            var newClipboardData = "#[" + taskId + "-" + commentId + "] (" + AppLanguage.comment + ") ";

            document.execCommand('insertText', false, newClipboardData);
        }
    };

    //normal input/textarea
    $('body').on('paste', 'input, textarea', function (e) {
        addCommentLink(e);
    });

    //summernote
    $('body').on('summernote.paste', function (e, ne) {
        addCommentLink(ne);
    });

    // Copy the clicked variable to clipboard
    $('body').on('click', '.js-variable-tag', function () {
        var $this = $(this);
        var textToCopy = $this.text().trim();

        var originalTitle = $this.attr("data-title") || "Copy";
        var afterClickTitle = $this.attr("data-after-click-title") || "Copied";

        navigator.clipboard.writeText(textToCopy).then(function () {
            $this.attr("data-bs-original-title", afterClickTitle).tooltip("show");

            setTimeout(function () {
                $this.attr("data-bs-original-title", originalTitle).tooltip("hide");
            }, 1500);
        }).catch(function (e) {
        });
    });

    // Handle apply button
    $("body").on('click', '#ai-assistant-popover-custom-prompt-submit-btn', function () {
        var inputContent = $('#ai-assistant-custom-prompt').val().trim();
        showStaticPopover(window.lastStaticPopoverInitiator);

        let finalMessages = [];
        finalMessages.push({
            role: 'user',
            content: inputContent
        });

        runAIAssistant('custom_prompt', finalMessages, window.lastStaticPopoverInitiator);
    });

    // Handle quick ai assistant action
    $('body').on('click', '.quick-ai-assistant .quick-ai-assistant-action', function (e) {

        var $button = $(this);
        var action = $button.data('action');
        var $quickAiAssistant = $button.closest('.quick-ai-assistant');

        //the field to insert into (decides the insert/replace buttons)
        var writesIntoField = action == "improve" || action == "improve_selection" || action == "write_with_agent" || action == "enter_custom_prompt";
        window.aiAssistantInputInstance = writesIntoField ? getQuickAIAssistantTargetField($quickAiAssistant) : null;

        var buttonDom = getAiActionButtons(action);

        var popoverContent = "";
        if (action == "enter_custom_prompt") {
            popoverContent = `<div class="general-form form-group mb0">
                <textarea id="ai-assistant-custom-prompt" class="form-control" rows="5" cols="40" placeholder="${AppLanguage.enterPromptHere}"></textarea>
            </div>
            ${buttonDom}`;
        }

        showStaticPopover($quickAiAssistant, popoverContent);

        if (action == "enter_custom_prompt") {
            setTimeout(function () {
                $('#ai-assistant-custom-prompt').focus();
            }, 20);

            return; // don't call ajax for this action
        }

        let finalMessages = [];

        if ($quickAiAssistant.attr('data-quick-ai-assistant-content-source')) {

            // for content type of source, there will be summarize, describe, key_points actions
            var text = $('body').find($quickAiAssistant.attr('data-quick-ai-assistant-content-source')).text().trim();
            // text = getPromptForAction(action, text);
            finalMessages.push({
                role: 'user',
                content: text
            });

        } else if ($quickAiAssistant.attr("data-quick-ai-assistant-list-source") && action == "write_with_agent") {

            var aiAssistantMaxMessagesCount = parseInt(AppHelper.aiAssistantMaxMessagesCount || "10");

            // for write_with_agent, there will be a list of messages
            let isDescending = $quickAiAssistant.attr("data-quick-ai-assistant-is-decending-list");
            var messagesAreaSelector = $quickAiAssistant.attr("data-quick-ai-assistant-list-source");

            if (messagesAreaSelector) {

                let $messagesArea = $(messagesAreaSelector);
                if ($messagesArea.length) {

                    let messages = $messagesArea.find(".quick-ai-assistant-message");
                    let messagesArray = messages.toArray();
                    if (isDescending) {
                        messagesArray = messagesArray.reverse();
                    }

                    // Apply max messages limit if specified, keep the latest messages
                    if (aiAssistantMaxMessagesCount > 0 && messagesArray.length > aiAssistantMaxMessagesCount) {
                        messagesArray = messagesArray.slice(-aiAssistantMaxMessagesCount);
                    }

                    // Process the messages
                    messagesArray.forEach(function (message) {
                        let $message = $(message);
                        finalMessages.push({
                            role: $message.attr("data-quick-ai-assistant-message-type"),
                            content: $message.html()
                        });
                    });
                }
            }

        } else if (action == "improve") {

            // for improve, there will be an input field
            var text = getQuickAIAssistantFieldText(getQuickAIAssistantTargetField($quickAiAssistant));
            //text = getPromptForAction(action, text);
            finalMessages.push({
                role: 'user',
                content: text
            });
        } else if (action == "improve_selection") {

            finalMessages.push({
                role: 'user',
                content: window.aiAssistantSelection.text
            });
        }


        setTimeout(function () {
            runAIAssistant(action, finalMessages, $quickAiAssistant, $button.attr("data-agent-id"));
        }, 100);
    });

    $("body").on('click', '.ai-assistant-popover-close-btn', function () {
        $(".app-popover").remove();
    });

});

function convertTabButtonsToDropdownOnMobileView(element = ".title-button-group", mobileMirror = false) {
    if (isMobile() || mobileMirror) {

        var $dropdownMenu = $('<div class="dropdown-menu mt-1 mobile-function-button-dropdown" x-placement="top-start" role="menu"></div>');

        if (!element) {
            element = ".title-button-group"
        }
        $(element + ':not(.skip-dropdown-migration)').children().each(function () {
            var $listItem = $('<div role="presentation"></div>');
            var $it = $(this);
            if ($it.is('a')) {
                $it.addClass("dropdown-item").removeClass("btn");
                $listItem.append($it);
            } else if ($it.hasClass('dropdown')) {

                $dropdownMenu.prepend("<div class='dropdown-divider'></div>")
                $it.find(".dropdown-menu").children().each(function () {
                    $listItem.append($(this).find("a"));
                })
                $it.remove();
            }
            $dropdownMenu.prepend($listItem);
        });

        if ($dropdownMenu.children().length) {

            var icon = "grid",
                iconClass = "";
            if (mobileMirror) {
                icon = "more-vertical";
                iconClass = "icon-16";
            }

            var $dropdown = $('<div class="dropdown"></div>');
            var $dropdownToggle = $('<div class="dropdown-toggle" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown" aria-expanded="false"><i data-feather="' + icon + '" class="icon ' + iconClass + '"></i></div>');
            $dropdown.append($dropdownToggle);
            $dropdown.append($dropdownMenu);
            $("#mobile-function-button").html($dropdown);

            if (!mobileMirror) {
                addMobileBottomMenuLabel($dropdownToggle, $("#mobile-bottom-menu #mobile-function-button").attr("data-label"));
            }
        }
    }

    $(element).addClass("skip-dropdown-migration");
    if (!$(element).children().length) {
        $(element).remove();
    }
}

//text under a bottom menu icon, so the user knows what each button does
function addMobileBottomMenuLabel($button, label) {
    if ($button.length && label && !$button.find(".menu-label").length) {
        $button.append($("<span class='menu-label'></span>").text(label));
    }
}

function toggleLeftMenu(keyPressed) {
    if (keyPressed) {
        $("body").toggleClass('sidebar-toggled');

        if (!isMobile()) {
            if ($("body").hasClass('sidebar-toggled')) {
                //minimized
                setCookie("left_menu_minimized", "1");
            } else {
                //maximized
                setCookie("left_menu_minimized", "");
            }
        }
    }

    $("body").find("div#left-menu-toggle-mask").removeAttr("style");
    $("body").find("div#left-menu-toggle-mask").find("div.sidebar").removeAttr("style");

    if ($("body").hasClass('sidebar-toggled')) {
        initScrollbar('#left-menu-toggle-mask', {
            setHeight: $(window).height() + 20
        });
    }

    $("body").find("div#left-menu-toggle-mask").find("div.main-scrollable-page").removeAttr("style");
    $("body").find("div#left-menu-toggle-mask").find("div.main-scrollable-page").toggleClass("scrollable-page");
    $("body").find("div#left-menu-toggle-mask").find("div.main-scrollable-page").closest("div.page-container").toggleClass("overflow-auto");

    if ($("body").hasClass('sidebar-toggled')) {
        var $leftMenuToggleMask = $("body").find("div#left-menu-toggle-mask");
        if ($(window).width() >= 990 && $leftMenuToggleMask.length) {
            $leftMenuToggleMask.find("div.sidebar").css({ "height": $leftMenuToggleMask[0].scrollHeight });
        }

        if (typeof window.fullCalendar !== 'undefined') {
            window.fullCalendar.refetchEvents();
        }

        setTimeout(function () {
            $("#timeline-content").removeAttr("style");
            $("#user-list-container").removeAttr("style");
        }, 100);
    }

    setPageScrollable();
};

function keyboardShortcuts(keyupCode) {
    var shortcuts = {
        "84": "#js-quick-add-task",
        "77": "#js-quick-add-multiple-task",
        "73": "#js-quick-add-project-time",
        "69": "#js-quick-add-event",
        "78": "#js-quick-add-note",
        "68": "#js-quick-add-to-do",
        "83": "#js-quick-add-ticket",
        "191": "#global-search-btn",
        "37": ".app-modal-previous-button",
        "39": ".app-modal-next-button"
    };

    return shortcuts[keyupCode];
};

//apply scrollbar on modal
function setModalScrollbar() {
    var $scroll = $("#ajaxModalContent").find(".modal-body"),
        height = $scroll.height(),
        maxHeight = $(window).height() - 200,
        isFullHeight = isMobile() || $scroll.closest(".modal-fullscreen").length;

    if (isFullHeight) {
        //show full screen in mobile devices and fullscreen modals, leave the real space of the header and footer (a footer can wrap to 2 rows)
        maxHeight = $(window).height() - getMobileModalChromeHeight();
    }

    if (height > maxHeight) {
        height = maxHeight;
        $scroll.css({ "min-height": "" }); //an earlier call (shorter content) may have set it, it would push the footer off the screen
        initScrollbar($scroll, { setHeight: height });
    } else {
        if (isFullHeight) {
            $scroll.css({ "min-height": $(window).height() - getMobileModalChromeHeight() });
        };
    }
};

//height of the modal header + the footer outside of the modal body
function getMobileModalChromeHeight() {
    var $content = $("#ajaxModalContent"),
        height = $content.closest(".modal-content").find(".modal-header:visible").first().outerHeight() || 0;

    $content.find(".modal-footer:visible").each(function () {
        if (!$(this).closest(".modal-body").length) {
            height += $(this).outerHeight();
        }
    });

    return Math.max(height, 60);
}

//upload pasted image in server for summernote input box and return reference as image element
function uploadPastedImage(file, $instance) {
    appLoader.show();

    var data = new FormData();
    data.append("file", file);

    if ($instance.data("full_size_image")) {
        data.append("full_size_image", 1);
    }

    appAjaxRequest({
        url: AppHelper.uploadPastedImageLink,
        data: data,
        cache: false,
        contentType: false,
        processData: false,
        type: 'POST',
        success: function (imageHtml) {
            if (imageHtml) {
                insertHTMLintoWYSIWYGEditor($instance, imageHtml);
            }

            appLoader.hide();
        }
    });
};


//append dropdown clone to the topbar
function appendDropdownClone($dropdown, handlerId) {
    var $dropdownClone = $dropdown.clone();
    $dropdownClone.attr({ "is-clone": "1", "data-clone-id": handlerId }); //add attributes to grab later
    $dropdownClone.css({ "display": "block", "width": "100%", "min-width": "100%", "margin-top": "0" });
    $dropdownClone.removeClass("hide");
    $("#navbar").append($dropdownClone);
}

//set scrollbar on page
function setPageScrollable() {

    $("#page-content").css("min-height", $(window).height() - 115);

    if ($(window).width() <= 640) {
        $('html').css({ "overflow": "initial" });
        $('body').css({ "overflow": "initial" });
    } else {
        if ($("body").find("div.footer").length || !$("body").find("nav.fixed-top").length) {
            //has footer or no topbar: fill the space below the scrollable area's top (topbar/margins vary), so the page's bottom stays reachable and no blank strip is left below it
            initScrollbar('.scrollable-page', {
                setHeight: $(window).height() - $(".scrollable-page").offset().top
            });
        } else {

            initScrollbar('.scrollable-page', {
                setHeight: $(window).height() - 65
            });
        }
    }
};
//set scrollbar on left menu
function setMenuScrollable() {
    initScrollbar('.sidebar-scroll', {
        setHeight: $(window).height() - 65
    });
};

function initScrollbar(selector, options) {
    if (!options) {
        options = {};
    }

    if (!$(selector).length)
        return false;

    if (selector && (typeof selector === "object")) {
        //it's a jquery element
        //add a id with the elment and then apply scrollbar
        var id = getRandomAlphabet(8);
        selector.attr("id", id);
        selector = "#" + id;
    }

    var defaults = {
        wheelPropagation: true
    },
        settings = $.extend({}, defaults, options);


    if (options.setHeight) {
        $(selector).css({ "height": settings.setHeight + "px", position: "relative" })
    }

    if (AppHelper.settings.scrollbar == "native") {
        $(selector).css({ "overflow-y": "scroll" });
    } else {
        var ps = new PerfectScrollbar(selector);
    }

    $(selector).data("scrollbar-added", "1");

};

// generate reandom string 
function getRndomString(length) {
    var result = '',
        chars = '!-().0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    for (var i = length; i > 0; --i)
        result += chars[Math.round(Math.random() * (chars.length - 1))];
    return result;
};


// getnerat random small alphabet 
function getRandomAlphabet(length) {
    var result = '',
        chars = 'abcdefghijklmnopqrstuvwxyz';
    for (var i = length; i > 0; --i)
        result += chars[Math.round(Math.random() * (chars.length - 1))];
    return result;
};


//show an element (ex: a gallery slide with a video) in full screen, iPhone only supports it on a video element
function showElementInFullscreen(element) {
    if (!element) {
        return;
    }

    if (element.requestFullscreen) {
        var request = element.requestFullscreen();
        if (request && request.catch) {
            request.catch(function () { }); //not allowed (ex: in an iframe), nothing to do
        }
        return;
    } else if (element.webkitRequestFullscreen) {
        element.webkitRequestFullscreen();
        return;
    }

    var video = element.tagName === "VIDEO" ? element : $(element).find("video")[0];
    if (video && video.webkitEnterFullscreen) {
        video.webkitEnterFullscreen();
    }
}

//play a video file or a video link (iframe src) in full screen, the player is removed on exit
function showVideoInFullscreen(src, isEmbed) {
    if (!src) {
        return;
    }

    //a full window overlay with a close button (devices without element full screen, ex: iPhone, keep it as the player)
    var $player = $("<div class='media-fullscreen-player'><button type='button' class='media-fullscreen-close'><i data-feather='x' class='icon-18'></i></button></div>");
    if (isEmbed) {
        src += (src.indexOf("?") === -1 ? "?" : "&") + "autoplay=1";
        $player.append($("<iframe allow='autoplay; encrypted-media; picture-in-picture; fullscreen' allowfullscreen referrerpolicy='strict-origin-when-cross-origin'></iframe>").attr("src", src));
    } else {
        $player.append($("<video controls autoplay playsinline></video>").attr("src", src.replace(/#t=[\d.]+$/, "")));
    }

    $("body").append($player);
    feather.replace();

    var isFullscreen = function () {
        return document.fullscreenElement || document.webkitFullscreenElement;
    };

    var removePlayer = function () {
        $(document).off("fullscreenchange webkitfullscreenchange", onFullscreenChange);
        $player.remove();
    };

    var onFullscreenChange = function () {
        if (!isFullscreen()) {
            removePlayer();
        }
    };

    $player.find(".media-fullscreen-close").on("click", function () {
        if (isFullscreen()) {
            (document.exitFullscreen || document.webkitExitFullscreen).call(document); //the change event removes the player
        } else {
            removePlayer();
        }
    });

    $(document).on("fullscreenchange webkitfullscreenchange", onFullscreenChange);
    showElementInFullscreen($player[0]);
}

function attachDropzoneWithForm(dropzoneTarget, uploadUrl, validationUrl, options) {
    var $dropzonePreviewArea = $(dropzoneTarget),
        $dropzonePreviewScrollbar = $dropzonePreviewArea.find(".post-file-dropzone-scrollbar"),
        $previews = $dropzonePreviewArea.find(".post-file-previews"),
        $postFileUploadRow = $dropzonePreviewArea.find(".post-file-upload-row"),
        $uploadFileButton = $dropzonePreviewArea.find(".upload-file-button"),
        $submitButton = $dropzonePreviewArea.find("button[type=submit]"),
        previewsContainer = getRandomAlphabet(15),
        postFileUploadRowId = getRandomAlphabet(15),
        uploadFileButtonId = getRandomAlphabet(15);

    //set random id with the previws 
    $previews.attr("id", previewsContainer);
    $postFileUploadRow.attr("id", postFileUploadRowId);
    $uploadFileButton.attr("id", uploadFileButtonId);


    //get the template HTML and remove it from the doumenthe template HTML and remove it from the doument
    var previewNode = document.querySelector("#" + postFileUploadRowId);
    previewNode.id = "";
    var previewTemplate = previewNode.parentNode.innerHTML;
    previewNode.parentNode.removeChild(previewNode);

    if (!options)
        options = {};

    var postFilesDropzone = new Dropzone(dropzoneTarget, {
        url: uploadUrl,
        thumbnailWidth: 80,
        thumbnailHeight: 80,
        parallelUploads: 20,
        maxFilesize: 3000,
        previewTemplate: previewTemplate,
        dictDefaultMessage: AppLanguage.fileUploadInstruction,
        autoQueue: true,
        previewsContainer: "#" + previewsContainer,
        clickable: "#" + uploadFileButtonId,
        maxFiles: options.maxFiles ? options.maxFiles : 1000,
        timeout: 20000000, //20000 seconds
        sending: function (file, xhr, formData) {
            formData.append(AppHelper.csrfTokenName, AppHelper.csrfHash);
        },
        init: function () {
            this.on("maxfilesexceeded", function (file) {
                this.removeAllFiles();
                this.addFile(file);
            });

            //don't allow to submit the form until all files are validated and uploaded
            this.on("addedfile", function () {
                $submitButton.prop("disabled", true);
                appLoader.show();
            });

            //a failed file shouldn't be submitted with the form
            this.on("error", function (file, message) {
                $(file.previewElement).find("input").remove();
                $(file.previewElement).find(".progress-bar").removeClass("progress-bar-striped progress-bar-animated bg-warning").addClass("bg-danger").css("width", "100%");
                if (file.accepted) {
                    if (typeof message !== "string" || message.length > 200) {
                        message = AppLanguage.somethingWentWrong;
                    }
                    appAlert.error(file.name + ": " + message);
                }
            });
        },
        accept: function (file, done) {
            if (file.name.length > 200) {
                return done(AppLanguage.fileNameTooLong);
            }

            if (file.size > AppHelper.uploadMaxFileSize) {
                appAlert.error(AppLanguage.fileSizeTooLong);
                return done(AppLanguage.fileSizeTooLong);
            }

            $dropzonePreviewScrollbar.removeClass("hide");
            initScrollbar($dropzonePreviewScrollbar, { setHeight: 90 });

            $dropzonePreviewScrollbar.parent().removeClass("hide");
            $dropzonePreviewArea.find("textarea").focus();

            var postData = { file_name: file.name, file_size: file.size };

            //validate the file
            appAjaxRequest({
                url: validationUrl,
                data: postData,
                cache: false,
                type: 'POST',
                dataType: "json",
                success: function (response) {
                    if (response.success) {
                        $(file.previewTemplate).append(
                            $('<input type="hidden" name="file_names[]" />').val(file.name),
                            $('<input type="hidden" name="file_sizes[]" />').val(file.size)
                        );
                        done();
                    } else {
                        appAlert.error(response.message);
                        $(file.previewTemplate).find("input").remove();
                        done(response.message);

                    }
                },
                error: function () {
                    //otherwise the file stays in the queue forever
                    appAlert.error(file.name + ": " + AppLanguage.somethingWentWrong);
                    done(AppLanguage.somethingWentWrong);
                }
            });
        },
        processing: function () {
            $submitButton.prop("disabled", true);
            appLoader.show();
        },
        queuecomplete: function () {
            $submitButton.prop("disabled", false);
            appLoader.hide();
        },
        reset: function (file) {
            $dropzonePreviewScrollbar.addClass("hide");
        },
        fallback: function () {
            //add custom fallback;
            $("body").addClass("dropzone-disabled");

            $uploadFileButton.click(function () {
                //fallback for old browser
                $(this).html("<i data-feather='camera' class='icon-16'></i> Add more");

                $dropzonePreviewScrollbar.removeClass("hide");
                initScrollbar($dropzonePreviewScrollbar, { setHeight: 90 });

                $dropzonePreviewScrollbar.parent().removeClass("hide");
                $previews.prepend("<div class='clearfix p5 file-row'><button type='button' class='btn btn-xs btn-danger pull-left mr10 remove-file'><i data-feather='x' class='icon-16'></i></button> <input class='pull-left' type='file' name='manualFiles[]' /></div>");

            });
            $previews.on("click", ".remove-file", function () {
                $(this).parent().remove();
            });
        },
        success: function (file) {
            setTimeout(function () {
                $(file.previewElement).find(".progress-bar-striped").addClass("progress-bar-success").removeClass("progress-bar-striped progress-bar-animated bg-warning");
            }, 1000);
        }
    });

    //bind image pasting feature in a raw input box if there has any dropzone with the form
    $dropzonePreviewArea.find("textarea").each(function () {
        var $textArea = $(this);

        if (AppHelper.settings.enableRichTextEditor === "0" || !AppHelper.settings.enableRichTextEditor || (AppHelper.settings.enableRichTextEditor === "1" && $textArea.attr("data-rich-text-editor") == undefined)) {
            $textArea.on('paste', function (e) {
                var data = e.originalEvent;

                if (data.clipboardData && data.clipboardData.items) {
                    var items = data.clipboardData.items;

                    for (var i = 0; i < items.length; i++) {
                        if (items[i].type.indexOf('image') !== -1) {

                            //so, pasted item is an image
                            var image = items[i].getAsFile(),
                                imageName = "image_" + getRandomAlphabet(5) + ".png", //add random string to upload multiple images
                                blob = image.slice(0, image.size, image.type),
                                newImage = new File([blob], imageName, { type: image.type });

                            postFilesDropzone.addFile(newImage);
                        }
                    }
                }

            });
        }

    });

    return postFilesDropzone;
};

function teamAndMemberSelect2Format(option) {
    if (option.type === "team") {
        return "<i data-feather='users' class='icon-16 info'></i> " + option.text;
    } else {
        return "<i data-feather='user' class='icon-16'></i> " + option.text;
    }
};

function setDatePicker(element, options) {
    if (!options) {
        options = {};
    }
    var dateFormat = getJsDateFormat();
    var settings = $.extend({}, {
        autoclose: true,
        language: "custom",
        todayHighlight: true,
        weekStart: AppHelper.settings.firstDayOfWeek,
        format: dateFormat,
        onChangeDate: function (response) {
        }
    }, options);


    //set dateformat
    $.each(element.split(","), function (index, el) {
        $(el).attr("data-convert-date-format", "1");
        if (isMobile()) {
            $(el).attr("readonly", "true"); //make fields read only for mobile devices
        }

        var value = $(el).val();

        if (value) {
            var dateArray = value.split("-"),
                year = dateArray[0],
                month = dateArray[1],
                day = dateArray[2];

            if (year && month && day) {
                value = dateFormat.replace("yyyy", year).replace("mm", month).replace("dd", day);
                $(el).val(value);
            }
        }
        if (!$(el).attr("placeholder") || $(el).attr("placeholder") === "YYYY-MM-DD") {
            $(el).attr("placeholder", dateFormat.toUpperCase());
        }

    });


    $(element).datepicker(settings).on('changeDate', function (response) {
        settings.onChangeDate(new Date(response.date.getTime() - (response.date.getTimezoneOffset() * 60000)).toISOString().split("T")[0]);
    });


};


function getJsDateFormat() {
    var formats = {
        "d-m-Y": "dd-mm-yyyy",
        "m-d-Y": "mm-dd-yyyy",
        "Y-m-d": "yyyy-mm-dd",
        "d/m/Y": "dd/mm/yyyy",
        "m/d/Y": "mm/dd/yyyy",
        "Y/m/d": "yyyy/mm/dd",
        "d.m.Y": "dd.mm.yyyy",
        "m.d.Y": "mm.dd.yyyy",
        "Y.m.d": "yyyy.mm.dd"
    };

    return formats[AppHelper.settings.dateFormat] || "yyyy-mm-dd";
};

function setTimePicker(element, options) {
    if (!options) {
        options = {};
    }

    var appendWidgetTo = "#ajaxModal";
    if (!$("#ajaxModal").hasClass("show")) {
        appendWidgetTo = "body";
    }

    var showMeridian = AppHelper.settings.timeFormat == "24_hours" ? false : true;

    var settings = $.extend({}, {
        minuteStep: AppHelper.settings.timepickerMinutesInterval,
        defaultTime: "",
        appendWidgetTo: appendWidgetTo,
        showMeridian: showMeridian
    }, options);

    $(element).timepicker(settings);

    $(element).timepicker().on('show.timepicker', function (e) {
        feather.replace();
    });
};


function getSummernoteToolbarConfig(toolbar_type) {

    var summernoteTollbarConfig = [];
    summernoteTollbarConfig["no_toolbar"] = [];

    summernoteTollbarConfig["mini_toolbar"] = [
        ['style', ['style']],
        ['font', ['bold', 'italic', 'underline', 'clear']],
        ['para', ['ul', 'ol']],
        ['table', ['table']],
        ['insert', ['link', 'hr']],
        ['view', ['fullscreen', 'codeview']]
    ];

    summernoteTollbarConfig["pdf_friendly_toolbar"] = [
        ['style', ['style']],
        ['font', ['bold', 'italic', 'underline', 'clear']],
        ['color', ['color']],
        ['para', ['ul', 'ol', 'paragraph']],
        ['table', ['table']],
        ['insert', ['link', 'hr', 'picture']],
        ['view', ['fullscreen', 'codeview']]
    ];

    summernoteTollbarConfig["page_builder_toolbar"] = [
        ['style', ['style']],
        ['font', ['bold', 'italic', 'underline', 'clear']],
        ['fontname', ['fontname']],
        ['color', ['color']],
        ['para', ['ul', 'ol', 'paragraph']],
        ['height', ['height']],
        ['table', ['table']],
        ['insert', ['link', 'hr', 'picture', 'video']],
        ['view', ['fullscreen', 'codeview']]
    ];

    if (summernoteTollbarConfig[toolbar_type]) {
        return summernoteTollbarConfig[toolbar_type];
    } else {
        return summernoteTollbarConfig["mini_toolbar"];
    }
}

function getTinyMceToolbarConfig(toolbar_type) {

    var tinyMceTollbarConfig = [];
    tinyMceTollbarConfig["no_toolbar"] = [];
    tinyMceTollbarConfig["mini_toolbar"] = 'blocks bold italic underline strikethrough link  table  checklist numlist bullist code';
    tinyMceTollbarConfig["pdf_friendly_toolbar"] = 'blocks bold italic underline strikethrough forecolor fontsize link image table checklist numlist bullist align code';
    tinyMceTollbarConfig["page_builder_toolbar"] = 'blocks bold italic underline strikethrough fontfamily forecolor fontsize link image media table checklist numlist bullist indent outdent align lineheight code';

    if (tinyMceTollbarConfig[toolbar_type]) {
        return tinyMceTollbarConfig[toolbar_type];
    } else {
        return tinyMceTollbarConfig["mini_toolbar"];
    }
}

//apply richTextEditor to all textarea, if those have any values
function initAllNotEmptyWYSIWYGEditors(notFocus, $area) {

    var $element = $("textarea");
    if ($area) {
        $element = $area.find("textarea");
    }

    $element.each(function () {
        var $instance = $(this);
        if ($instance.val()) {

            setTimeout(function () {
                initOnDemandWYSIWYGEditor($instance, notFocus);
            }, 100);
        }
    });
};


function initOnDemandWYSIWYGEditor($instance, notFocus) {

    if (AppHelper.settings.enableRichTextEditor != "1") {
        return false;
    }

    if ($instance.attr("data-rich-text-editor") != undefined) {

        // $instance.fadeOut(100, function () {
        if (notFocus) {
            $instance.attr("data-no_focus", "1");
        }

        if (!$instance.attr("data-height")) {
            $instance.attr("data-height", 150);
        }


        if (!$instance.attr("data-toolbar")) {
            $instance.attr("data-toolbar", "mini_toolbar");
        }

        initWYSIWYGEditor($instance);
        // });


    }
};

//the field of a quick ai assistant button: looked up in its own form/modal first, as ids like #description can repeat on a page
function getQuickAIAssistantTargetField($quickAiAssistant) {
    var selector = $quickAiAssistant.attr("data-quick-ai-assistant-target-input-field");
    if (!selector) {
        return null;
    }

    var $field = $quickAiAssistant.closest("form, .modal-content").find(selector).first();
    if (!$field.length) {
        $field = $(selector).first();
    }

    return $field.length ? $field : null;
}

//show a quick ai assistant button in the top right corner of its field (on the editor toolbar), so it takes no extra space
function placeQuickAIAssistantInsideField($quickAiAssistant, $field) {
    var $wrapper = $field.parent(".quick-ai-assistant-field");

    if (!$wrapper.length) {
        if ($field.nextAll(".tox-tinymce").length) {
            return; //moving a running tinymce editor (iframe) loses its content, keep the button below the field
        }

        //the rich text editor is added next to the field, so it'll be in the wrapper too
        $field.add($field.nextAll(".note-editor").first()).wrapAll("<div class='quick-ai-assistant-field'></div>");
        $wrapper = $field.parent();
    }

    $wrapper.append($quickAiAssistant);
}

function hasWYSIWYGEditor($field) {
    if (AppHelper.settings.enableRichTextEditor !== "1") {
        return false;
    }

    if (AppHelper.settings.wysiwygEditor == "tinymce") {
        return getTinyMceEditorOf($field) ? true : false;
    }

    return $field.next(".note-editor").length ? true : false;
}

//plain text of a field, also when a rich text editor is on it
function getQuickAIAssistantFieldText($field) {
    if (!$field) {
        return "";
    }

    if (hasWYSIWYGEditor($field)) {
        if (AppHelper.settings.wysiwygEditor == "tinymce") {
            return getTinyMceEditorOf($field).getContent({format: "text"}).trim();
        }

        return ($field.next(".note-editor").find(".note-editable").get(0).innerText || "").trim();
    }

    return ($field.val() || "").trim();
}

function showHideAIContextMenu(menuParentButtonId, action, value) {
    if (value) {
        $(menuParentButtonId).find("[data-action='" + action + "']").removeClass("hide");
    } else {
        $(menuParentButtonId).find("[data-action='" + action + "']").addClass("hide");
    }
}

function cleanEditorStyles(instance) {
    var $editor = $(instance);
    if (!$editor) {
        return false;
    }

    var editor_data = $editor.data();

    if (editor_data && editor_data.clean_pdf_html == "1") {
        $editor.next().find('.note-editable [style]').each(function () {
            let styleAttr = this.getAttribute('style'); // Get raw style
            // Remove only specific properties with exact values (matching `var()` syntax)

            if (styleAttr) {
                styleAttr = styleAttr
                    .replace(/color:\s*var\([^\)]+\);?/g, '') // Match any color: var(...)
                    .replace(/font-weight:\s*var\([^\)]+\);?/g, '') // Match any font-weight: var(...)
                    .replace(/text-align:\s*var\([^\)]+\);?/g, '') // Match any text-align: var(...)
                    .replace(/background-color:\s*var\([^\)]+\);?/g, ''); // Match any background-color: var(...)

                // Trim and reapply styles
                styleAttr = styleAttr.trim();
                if (styleAttr === '') {
                    this.removeAttribute('style'); // Remove empty style attribute
                } else {
                    this.setAttribute('style', styleAttr); // Update the style attribute
                }
            }
        });

        //clear all span tags and keep only value
        $(instance).next().find('.note-editable span').each(function () {
            var value = $(this).html();
            if (!value.includes('<img')) {
                //Replace the <span> with its text content
                $(this).replaceWith($(this).text());
            }
        });

        //remove empty p tags.
        $(instance).next().find('.note-editable p').each(function () {
            var value = $(this).html().trim();
            if (value == '') {
                $(this).remove();
            }
        });

        //convert ------ in h5 
        $(instance).next().find('.note-editable h5').each(function () {
            var text = $(this).text();
            var dashCount = (text.match(/-/g) || []).length;
            if (dashCount >= 5) {
                var textAlign = $(this).css("text-align");
                var h5Color = $(this).css("color");
                var color = $(this).find("font").attr("color") || h5Color;
                var defaultStyle = 'line-height:1px; letter-spacing:-2px;';
                if (textAlign) {
                    defaultStyle += ' text-align:' + textAlign + ';';
                }
                if (color) {
                    defaultStyle += ' color:' + color + ';';
                }

                $(this).attr('style', defaultStyle);

                $(this).html(text);
            }
        });


    }


    // In template, support the variable as a link href and don't add the http by default
    $(instance).next().find('.note-editable a').each(function () {
        var href = $(this).attr('href');

        if (href) {
            // Clean the href if it matches the pattern
            var cleanedHref = href.replace(/(https?:\/\/)(\{[^}]+\})/g, '$2');
            $(this).attr('href', cleanedHref);
        }
    });

}

//keep the text inside a link while typing, for email content editors.
//browsers drop the <a> when its whole text is retyped and type outside it at its end,
//which turns the email buttons into plain text.
var keepLinksWhileTyping = function (editableElement) {
    if (!editableElement || editableElement.keepLinksWhileTyping) {
        return false;
    }
    editableElement.keepLinksWhileTyping = true;

    var retypedLink = null;

    var getLink = function (node) {
        var element = node && node.nodeType === 3 ? node.parentNode : node;
        var link = element && element.closest ? element.closest("a") : null;
        return link && editableElement.contains(link) ? link : null;
    };

    var isAtEndOfLink = function (range, link) {
        var rest = range.cloneRange();
        rest.setEnd(link, link.childNodes.length);
        return link.contains(range.startContainer) && rest.toString() === "";
    };

    editableElement.addEventListener("beforeinput", function (e) {
        if (e.inputType !== "insertText" || !e.data) {
            return;
        }

        var selection = editableElement.ownerDocument.getSelection();
        if (!selection || !selection.rangeCount) {
            return;
        }

        var range = selection.getRangeAt(0);
        var link = getLink(range.commonAncestorContainer);

        if (!link) {
            retypedLink = null;
            return;
        }

        if (range.collapsed) {
            var isButton = /display:\s*inline-block/i.test(link.getAttribute("style") || "");
            if (!((link === retypedLink || isButton) && isAtEndOfLink(range, link))) {
                return; //let the browser decide (typing in the middle stays inside the link)
            }
        }

        e.preventDefault();
        range.deleteContents();

        var textNode = editableElement.ownerDocument.createTextNode(e.data);
        range.insertNode(textNode);
        range.setStart(textNode, textNode.length);
        range.collapse(true);
        selection.removeAllRanges();
        selection.addRange(range);

        retypedLink = link;
        editableElement.dispatchEvent(new Event("input", {bubbles: true}));
    });
};

var initSummernote = function ($instance) {

    var editorData = $instance.data() || {};
    var options = {};
    options.toolbar = getSummernoteToolbarConfig(editorData.toolbar);
    options.height = editorData.height;
    options.lang = AppLanguage.localeLong;
    options.focus = editorData.no_focus == "1" ? false : true;


    var settings = $.extend({}, {
        height: 250,
        disableDragAndDrop: true,
        styleWithSpan: false,

        callbacks: {
            onInit: function () {
                if (editorData.standalone_content == "1") {
                    //email content: keep the app/theme styles out of the editable area
                    $instance.next(".note-editor").addClass("note-standalone-content");
                    keepLinksWhileTyping($instance.next(".note-editor").find(".note-editable").get(0));
                }

                $instance.on('summernote.mouseup', function (e, mouseEvent) {
                    var aiContextMenuId = $instance.attr("data-ai-context-menu-id");
                    if (aiContextMenuId) {
                        setTimeout(function () {
                            var range = $instance.summernote('createRange');
                            var selectedText = range.toString();

                            if (selectedText) {
                                window.aiAssistantSelection = {
                                    summernoteRange: range,
                                    text: selectedText
                                }
                            } else {
                                window.aiAssistantSelection = null;
                            }


                            showHideAIContextMenu(aiContextMenuId, "improve_selection", selectedText);
                        })
                    }
                });
            },

            onChange: delayAction(function () {
                var instance = this;
                cleanEditorStyles(instance);

                var aiContextMenuId = $instance.attr("data-ai-context-menu-id");
                if (aiContextMenuId) {
                    setTimeout(function () {
                        showHideAIContextMenu(aiContextMenuId, "improve", getQuickAIAssistantFieldText($instance));
                    })
                }

            }, 1000),

            onBlur: delayAction(function () {
                var instance = this;
                cleanEditorStyles(instance);
            }, 1000),
            onFocus: function () {
                var instance = this;
                cleanEditorStyles(instance);
            },
            onChangeCodeview: function (contents) {
                //keep the textarea in sync while in code view, else saving without switching back posts the old content
                $instance.val(contents);
            },
            onImageUpload: function (files, editor, $editable) {
                for (var i = 0; i < files.length; i++) {
                    uploadPastedImage(files[i], $instance);
                }
                $(".note-modal").remove();
            }
        }
    }, options);

    if (editorData.mention != undefined) {
        //generate mention data for summernote
        appAjaxRequest({
            url: editorData.mention_source,
            data: { project_id: editorData.mention_project_id },
            dataType: "json",
            method: "POST",
            success: function (result) {
                if (result.success && result.data) {
                    settings.hint = {
                        mentions: result.data,
                        match: /\B@(\w*)$/,
                        search: function (keyword, callback) {
                            callback($.grep(this.mentions, function (item) {
                                return item.name.toLowerCase().indexOf(keyword.toLowerCase()) === 0;
                            }));
                        },
                        template: function (item) {
                            return item.name;
                        },
                        content: function (item) {
                            return $('<span>' + item.content + '&nbsp;</span>')[0];
                        }
                    };
                }

                $instance.summernote(settings);
            }
        });
    } else {
        $instance.summernote(settings);

        $instance.on('summernote.codeview.toggled', function (e) {
            var $this = $(e.target);

            if ($this.summernote('codeview.isActivated')) {
                var htmlContent = $this.summernote('code');

                if (htmlContent) {
                    // Insert line breaks between normal tags (not inside <pre>, there they become blank code lines)
                    var preDepth = 0;
                    htmlContent = htmlContent.replace(/<(\/?)pre\b[^>]*>|>(?=<)/gi, function (match, closing, offset, content) {
                        if (match === '>') {
                            return preDepth ? match : '>\n';
                        }

                        if (closing) {
                            preDepth = Math.max(preDepth - 1, 0);
                            return (!preDepth && content.charAt(offset + match.length) === '<') ? match + '\n' : match;
                        }

                        preDepth++;
                        return match;
                    });

                    // Merge self-closing tags (like <br>, <img>) back to previous line
                    htmlContent = htmlContent.replace(/\n(<(br|hr|img|input|meta|link|source|area|col|embed|param|track)[^>]*?>)/gi, '$1');

                    // Merge empty tags (like <p><br></p>) into one line
                    htmlContent = htmlContent.replace(/<(\w+)([^>]*)>\s*(<(br|hr|img|input|meta|link|source|area|col|embed|param|track)[^>]*?>)\s*<\/\1>/gi, '<$1$2>$3</$1>');

                    // Merge totally empty tags (like <div></div>) into one line
                    htmlContent = htmlContent.replace(/<(\w+)([^>]*)>\s*<\/\1>/g, '<$1$2></$1>');

                    $this.summernote('code', htmlContent);
                }
            }
        });

    }

}

var getTinyMceSelector = function ($instance) {
    var id = $instance.data("tinymce_selector");
    var tagname = $instance.get(0) ? $instance.get(0).tagName : "";
    if (tagname) {
        return tagname.toLowerCase() + "[data-tinymce_selector='" + id + "']";
    } else {
        return "textarea[data-tinymce_selector='" + id + "']";
    }
}


var initTinyMCE = function ($instance) {

    if (!$instance.attr("data-tinymce_selector")) {
        $instance.attr("data-tinymce_selector", getRandomAlphabet(8));
    }

    var selector = getTinyMceSelector($instance);

    destroyWYSIWYGEditor(selector, true);

    var editorData = $instance.data() || {};
    var options = {};
    options.toolbar = getTinyMceToolbarConfig(editorData.toolbar);
    options.height = (editorData.height ? editorData.height : 600) + 100;
    options.lang = AppLanguage.localeLong;
    options.directionality = $(document).attr("dir") == "rtl" ? "rtl" : "ltr";

    var contentStyle = 'body { color: #4e5e6a; }';
    if ($("body").attr("data-color") == "1E202D") {
        contentStyle = 'body { color: #898fa9; }';
    }

    var contentCss = "default";
    if (editorData.standalone_content == "1") {
        //email content: show it like a mail client, independent of the theme
        contentStyle = 'body { font-family: Arial, Helvetica, sans-serif; font-size: 14px; color: #222; background-color: #fff; }';
        contentCss = false;
    }

    var settings = $.extend({}, {
        selector: selector,
        menubar: false,
        //statusbar: false,
        branding: false,
        plugins: 'anchor autolink charmap codesample emoticons image link lists media searchreplace table visualblocks wordcount linkchecker code',
        toolbar_mode: "wrap",  //'floating', 'sliding', 'scrolling', 'wrap'
        content_style: contentStyle,
        content_css: contentCss,
        relative_urls: false,
        remove_script_host: false,
        convert_urls: false,
        images_upload_handler: (blobInfo, progress) => new Promise((resolve, reject) => {

            appLoader.show();

            var data = new FormData();
            data.append("file", blobInfo.blob(), blobInfo.filename());

            if (editorData.full_size_image == "1") {
                data.append("full_size_image", 1);
            }

            appAjaxRequest({
                url: AppHelper.uploadPastedImageLink,
                data: data,
                cache: false,
                contentType: false,
                processData: false,
                type: 'POST',
                success: function (imageHtml) {
                    if (imageHtml) {

                        tinymce.activeEditor.insertContent(imageHtml);

                        var imageUrl = imageHtml.match(/<img[^>]+src=['"]([^'"]+)['"]/i);

                        var finalImageUrl = "";
                        if (imageUrl && imageUrl[1]) {
                            finalImageUrl = imageUrl[1];
                        }

                        resolve(finalImageUrl);

                        $('[data-mce-name="close"]').click();

                        var content = tinymce.activeEditor.getContent();

                        // Find the <img> tag with the data-mce-src attribute
                        content = content.replace(/<img\s+[[^>]*data-mce-src=['"][^'"]+['"][^>]*>/gi, imageHtml);

                        //remove image tag which is using the data:base64
                        content = content.replace(/<img\s+[^>]*src="data:[^"]*"[^>]*>/gi, '');
                        tinymce.activeEditor.setContent(content);
                    }

                    appLoader.hide();
                },
                onerror: function () {
                    reject('HTTP Error');
                }
            });

        }),
        init_instance_callback: function (editor) {
            if (editorData.mention_source) {
                $(editor.contentDocument.activeElement).appMention({
                    source: editorData.mention_source,
                    data: { project_id: editorData.mention_project_id }
                });
            }

            if ($instance.attr("data-move-cursor-to-first") == "1") {
                tinymce.activeEditor.selection.setCursorLocation(
                    tinymce.activeEditor.dom.select("p")[0],
                    0
                );
            }

        },
        setup: (editor) => {
            editor.on('init', function (e) {
                if (editorData.standalone_content == "1") {
                    keepLinksWhileTyping(editor.getBody());
                }

                if (editorData.no_focus != "1") {
                    editor.selection.select(editor.getBody(), true);
                    editor.selection.collapse(false);
                    editor.focus();
                }
            }),
                editor.on('change', function () {
                    editor.save();
                })

            editor.on('input change SetContent', delayAction(function () {
                var aiContextMenuId = $instance.attr("data-ai-context-menu-id");
                if (aiContextMenuId) {
                    showHideAIContextMenu(aiContextMenuId, "improve", editor.getContent({format: "text"}).trim());
                }
            }, 500));

            editor.on('mouseup keyup', function () {
                var aiContextMenuId = $instance.attr("data-ai-context-menu-id");
                if (aiContextMenuId) {
                    var selectedText = editor.selection.getContent({format: "text"}).trim();
                    window.aiAssistantSelection = selectedText ? {
                        tinymceEditor: editor,
                        tinymceRange: editor.selection.getRng().cloneRange(),
                        text: selectedText
                    } : null;

                    showHideAIContextMenu(aiContextMenuId, "improve_selection", selectedText);
                }
            });
        }
    }, options);

    tinymce.init(settings);

}

function destroyWYSIWYGEditor(selector, intialLoad) {
    $instance = selector;
    if (!($instance instanceof jQuery)) {
        $instance = $(selector);
    }

    if (AppHelper.settings.wysiwygEditor == "tinymce") {
        var tinySelector = getTinyMceSelector($instance);
        tinymce.remove(tinySelector);
        if (!intialLoad) {
            $instance.val("");
        }
    } else {
        $instance.summernote('destroy');
    }
};


function initWYSIWYGEditor(selector) {
    var $instance = selector;

    if (!($instance instanceof jQuery)) {
        $instance = $(selector);
    }

    if (AppHelper.settings.wysiwygEditor == "tinymce") {
        initTinyMCE($instance);
    } else {
        initSummernote($instance);
    }
};

function getWYSIWYGEditorHTML(selector) {
    var $instance = selector;
    if (!($instance instanceof jQuery)) {
        $instance = $(selector);
    }

    if (AppHelper.settings.wysiwygEditor == "tinymce") {
        return tinymce.get(getTinyMceSelector($instance)).getContent();
    } else {
        return $instance.summernote('code');
    }
};

function getTinyMceEditorOf($instance) {
    if (typeof tinymce === "undefined" || !$instance.get(0)) {
        return null;
    }

    return tinymce.get().find(function (editor) {
        return editor.getElement() === $instance.get(0);
    }) || null;
}

function setWYSIWYGEditorHTML(selector, html) {
    var $instance = selector;
    if (!($instance instanceof jQuery)) {
        $instance = $(selector);
    }

    if (AppHelper.settings.wysiwygEditor == "tinymce") {
        var editor = getTinyMceEditorOf($instance);
        if (editor) {
            editor.setContent(html);
        }
    } else {
        $instance.summernote('code', html);
    }
};

function insertHTMLintoWYSIWYGEditor(selector, html) {
    var $instance = selector;
    if (!($instance instanceof jQuery)) {
        $instance = $(selector);
    }

    if (AppHelper.settings.wysiwygEditor == "tinymce") {
        var editor = getTinyMceEditorOf($instance);
        if (editor) {
            editor.insertContent(html);
        }
    } else {
        $instance.summernote('restoreRange');
        $instance.summernote('pasteHTML', html);
    }

};


function combineCustomFieldsColumns(defaultFields, customFieldString) {
    if (defaultFields && customFieldString) {

        var startAfter = defaultFields.slice(-1)[0];
        //count no of custom fields
        var noOfCustomFields = customFieldString.split(',').length - 1;
        if (noOfCustomFields) {
            for (var i = 1; i <= noOfCustomFields; i++) {
                defaultFields.push(i + startAfter);
            }
        }
    }
    return defaultFields;
};


//the same prefix as the PHP set_cookie()/get_cookie() (Config\Cookie::$prefix, tenant id in multi tenancy)
function getCookiePrefix() {
    return (window.AppHelper && AppHelper.cookiePrefix) || "";
}

function setCookie(cname, cvalue, exdays) {
    cname = getCookiePrefix() + cname;
    if (!exdays) {
        exdays = 1000;
    }

    var d = new Date();
    d.setTime(d.getTime() + (exdays * 24 * 60 * 60 * 1000));
    var expires = "expires=" + d.toUTCString();
    document.cookie = cname + "=" + cvalue + ";" + expires + ";path=/";
}

function getCookie(cname) {
    var name = getCookiePrefix() + cname + "=";
    var ca = document.cookie.split(';');
    for (var i = 0; i < ca.length; i++) {
        var c = ca[i];
        while (c.charAt(0) == ' ') {
            c = c.substring(1);
        }
        if (c.indexOf(name) == 0) {
            return c.substring(name.length, c.length);
        }
    }
    return "";
}

function setThemeColor() {
    var color = getCookie("theme_color") || AppHelper.settings.defaultThemeColor;
    if (color && color !== "F2F2F2") {
        var href = AppHelper.assetsDirectory + "css/color/" + color + ".css";
        if ($("#custom-theme-color").attr("href") !== href) { //don't reload the same theme
            $("#custom-theme-color").remove();
            var $link = $('<link id="custom-theme-color" class="custom-theme-color" rel="stylesheet" type="text/css" />');
            $link.on("load", function () {
                AppChart.refresh();
                syncThemeColorMeta();
            });
            $('head').append($link.attr("href", href));
        }
    }

    $("body").addClass("color-" + color).removeClass("color-" + $("body").attr("data-color")).attr("data-color", color);

}

//the browser/PWA status bar follows the topbar color of the active theme
function syncThemeColorMeta() {
    var isTransparent = function (color) {
        return !color || color === "transparent" || /rgba\(.*,\s*0\)$/.test(color);
    };

    var color = $(".navbar-custom").css("background-color");
    if (isTransparent(color)) {
        color = $("body").css("background-color");
    }

    if (!isTransparent(color)) {
        $("#theme-color-meta-tag").attr("content", color);
    }
}

//chart colors come from the --chart-* css variables (assets/scss/_tokens.scss), so themes can restyle charts
var AppChart = {
    _tokens: {}, //resolved value => [token, alpha], used to re-resolve colors after a theme change

    cssValue: function (name) {
        return getComputedStyle(document.documentElement).getPropertyValue("--chart-" + name).trim();
    },

    //AppChart.color("primary") or AppChart.color("primary", 0.2)
    color: function (name, alpha) {
        var value = this.cssValue(name);
        if (alpha !== undefined && alpha !== null) {
            value = this.withAlpha(value, alpha);
        }
        this._tokens[value] = [name, alpha];
        return value;
    },

    palette: function () {
        return this.cssValue("palette").split(",").map(function (color) {
            return color.trim();
        });
    },

    withAlpha: function (color, alpha) {
        var rgb;
        if (color.charAt(0) === "#") {
            var hex = color.slice(1);
            if (hex.length === 3) {
                hex = hex.replace(/(.)/g, "$1$1");
            }
            rgb = [0, 2, 4].map(function (i) {
                return parseInt(hex.substr(i, 2), 16);
            });
        } else {
            rgb = (color.match(/[\d.]+/g) || [0, 0, 0]).slice(0, 3);
        }
        return "rgba(" + rgb.join(", ") + ", " + alpha + ")";
    },

    applyDefaults: function () {
        if (typeof Chart === "undefined") {
            return;
        }
        var rootStyle = getComputedStyle(document.documentElement);
        Chart.defaults.global.defaultFontFamily = rootStyle.getPropertyValue("--app-font-family").trim() || Chart.defaults.global.defaultFontFamily;
        Chart.defaults.global.defaultFontColor = this.cssValue("text");
        Chart.defaults.scale.gridLines.color = this.cssValue("grid");
    },

    //re-read the variables (e.g. after a theme stylesheet loaded) and redraw existing charts
    refresh: function () {
        var me = this, oldTokens = me._tokens;
        me._tokens = {};
        me.applyDefaults();

        if (typeof Chart === "undefined") {
            return;
        }

        var resolve = function (value) {
            var token = oldTokens[value];
            return token ? me.color(token[0], token[1]) : value;
        };

        $.each(Chart.instances, function (i, chart) {
            $.each(chart.data.datasets, function (j, dataset) {
                $.each(["backgroundColor", "borderColor", "pointBackgroundColor", "pointBorderColor", "hoverBackgroundColor"], function (k, prop) {
                    if ($.isArray(dataset[prop])) {
                        dataset[prop] = dataset[prop].map(resolve);
                    } else if (dataset[prop]) {
                        dataset[prop] = resolve(dataset[prop]);
                    }
                });
            });
            chart.update();
        });
    }
};

AppChart.applyDefaults();

function isMobile() {
    return window.matchMedia("(max-width: 800px)").matches;
}


function getUniqueArray(array) {
    var returnUique = function (value, index, array) {
        return array.indexOf(value) === index;
    };
    return array.filter(returnUique);
}

function initSignature(element, options) {
    if (!options) {
        options = {};
    }

    var settings = $.extend({}, {
        backgroundColor: 'rgb(255, 255, 255)',
        onEnd: function () {
            storeSignatureData();
        }
    }, options);

    //create an input field to grab image data
    var dom = "<input type='hidden' name='" + element + "' id='" + element + "-data' " + (settings.required ? (" class='validate-hidden' data-rule-required='true' data-msg-required='" + settings.requiredMessage + "' ") : "") + " />";
    $("#" + element).append(dom);

    var wrapper = document.getElementById(element);
    var canvas = wrapper.querySelector("canvas");

    var signaturePad = new SignaturePad(canvas, settings);

    //save base64 image data on input field
    function storeSignatureData() {
        var encodedData = signaturePad.toDataURL();
        if (signaturePad.isEmpty()) {
            encodedData = "";
        }

        $("#" + element + "-data").val(encodedData);
    }

    //set canvas width
    canvas.width = wrapper.offsetWidth - 2;

};

function handleStickyTopButtonOnScroll(element, offsetTop) {
    var scrollTop = $(window).scrollTop(),
        $spacer = element.prev(".details-view-top-button-spacer");

    if (scrollTop > offsetTop) {
        if (!element.hasClass("position-fixed-top")) {
            //keep the button's space in the flow, so the page doesn't jump up when it becomes fixed
            $spacer.css("height", element.outerHeight(true));
            element.addClass("position-fixed-top");
        }
    } else if (element.hasClass("position-fixed-top")) {
        element.removeClass("position-fixed-top");
        $spacer.css("height", 0);
    }
}

// Initialize mobile view layout for compact/mobile view pages
// Handles sticky top button behavior on scroll and touch events
// Optionally supports a custom bottom menu and dynamic removal of a selector
function initMobileViewLayout(customBottomMenu = false, removableSelector = "") {
    var $stickyTopButton = $(".details-view-top-button");
    if (!$stickyTopButton.length) return;

    if (!$stickyTopButton.prev(".details-view-top-button-spacer").length) {
        $stickyTopButton.before("<div class='details-view-top-button-spacer'></div>");
    }

    var initialOffsetTop = $stickyTopButton.offset().top;
    if ($("#compact-details-page").length) {
        initialOffsetTop = 20;
    }

    // Handle both touch and scroll events for better mobile support
    $(window).on("scroll touchmove", function () {
        handleStickyTopButtonOnScroll($stickyTopButton, initialOffsetTop);
    });

    // Store the current scroll position in window object
    $(document).on("click", ".dataTable .box-label", function (e) {
        e.preventDefault();

        window.lastScrollPosition = $(window).scrollTop();
    });

    // In mobile view, when navigate back button is clicked, slide out the details page to the right
    $(".navigate-back").on("click", function (event) {
        event.stopPropagation();
        event.preventDefault();

        var listSection = $(".list-section"),
            compactDetailsPage = $("#compact-details-page"),
            detailsViewBottomMenu = $("#details-view-bottom-menu"),
            $mobileBottomMenu = $("#mobile-bottom-menu");

        if (!listSection.length) {
            window.location.href = $(this).attr("href");
        }
        if (!compactDetailsPage.length) {
            return;
        }

        // Slide out the details page to the right
        compactDetailsPage.removeClass("slide-in-right").addClass("slide-out-right");
        detailsViewBottomMenu.removeClass("slide-in-right").addClass("slide-out-right");

        setTimeout(function () {
            compactDetailsPage.addClass("hide");
            detailsViewBottomMenu.addClass("hide");
        }, 50);

        // After animation completes, show the list 
        setTimeout(function () {
            listSection.removeClass("hide").removeClass("slide-out-left").addClass("slide-in-left");

            // Slide in the removable selector
            if (removableSelector) {
                $(removableSelector).removeClass("hide").removeClass("slide-out-left").addClass("slide-in-left");
            }

            if (customBottomMenu) {
                $mobileBottomMenu.removeClass("slide-out-left").addClass("in-out-left");
            }

            $(".navbar").removeClass("hide");
            $(".navbar-custom").removeClass("hide");

            compactDetailsPage.addClass("hide").removeClass("slide-out-right");
            detailsViewBottomMenu.addClass("hide").removeClass("slide-out-right");

            window.scrollTo({
                top: window.lastScrollPosition,
                behavior: "instant" // default, instant scroll with no animation
            });

        }, 250);
    });

    // Reply button click logic
    $(".reply-button").click(function (event) {
        event.stopPropagation();
        event.preventDefault();

        $("#comment-form-container").removeClass("hidden-xs");
        setTimeout(function () {
            window.scrollTo({
                top: 0,
                behavior: "instant" // default, instant scroll with no animation
            });
            setTimeout(function () {
                if ($(".note-editable").length) {
                    $(".note-editable").focus();
                } else {
                    $("#description").focus();
                }
            });
        }, 200);
    });

    // Bottom menu item tap handling
    $('#bottom-menu .menu-item').on('touchend', function (e) {
        e.preventDefault();
        e.stopPropagation();

        var target = $(this).attr('data-target');
        var $target = $('#' + target);
        var isCompactView = $("#compact-details-page").length;
        var isFixedTopBtn = $stickyTopButton.hasClass("position-fixed-top");

        if ($target.length) {
            var headerOffset = isCompactView ? 75 : 115;
            if (isFixedTopBtn && !isCompactView) {
                headerOffset -= 42;
            }

            if (!isFixedTopBtn && isCompactView) {
                headerOffset += 42;
            }

            var scrollPosition = $target.offset().top - headerOffset;
            requestAnimationFrame(() => {
                window.scrollTo({
                    top: scrollPosition,
                    behavior: 'smooth'
                });
            });
        }

        return false;
    });

    // Mobile-specific UI adjustments
    if (isMobile() && $("#compact-details-page").length) {
        var $listSection = $(".list-section"),
            $compactPage = $("#compact-details-page"),
            $bottomMenu = $("#bottom-menu"),
            $mobileBottomMenu = $("#mobile-bottom-menu"),
            $navbar = $(".navbar"),
            $navbarCustom = $(".navbar-custom");

        $listSection.addClass("hide");
        $navbar.addClass("hide");
        $navbarCustom.addClass("hide");
        $listSection.removeClass("slide-in-left").addClass("slide-out-left");
        if (customBottomMenu) {
            $mobileBottomMenu.removeClass("slide-in-left").addClass("slide-out-left");
        }

        if ($navbar.hasClass("hide")) {
            $("body").addClass("sm-details-page");
        }

        setTimeout(function () {
            $listSection.addClass("hide");
            $compactPage.addClass("fixed-details");

            // Remove the removable class
            if (removableSelector) {
                $(removableSelector).removeClass("slide-in-left").addClass("slide-out-left").addClass("hide");
            }
        }, 50);

        setTimeout(function () {
            $compactPage.removeClass("hide").addClass("slide-in-right");
            $bottomMenu.addClass("slide-in-right");
        }, 50);

        setTimeout(function () {
            $compactPage.removeClass("slide-in-right");
            $bottomMenu.removeClass("slide-in-right");
        }, 250);
    }
}

function getAiActionButtons(action) {
    var submitBtnDom = ``,
        copyBtnDom = ``;

    if (action == "enter_custom_prompt") {
        submitBtnDom = `<div id='ai-assistant-popover-custom-prompt-submit-btn' class='btn btn-primary'><i data-feather='check' class='icon-16'></i></div>`;
    } else {
        copyBtnDom = `<div id='ai-assistant-popover-copy-btn' class='mr10 float-start clickable'><i data-feather='copy' class='icon-16'></i></div>`;
    }

    var insertBtnDom = ``;
    if (window.aiAssistantInputInstance && action !== "enter_custom_prompt" && action !== "improve_selection") {
        insertBtnDom = `<div id='ai-assistant-popover-insert-btn' class='mr10 float-start clickable'><i data-feather='check-circle' class='icon-16'></i></div>`;
    }

    var replaceBtnDom = ``;
    if (window.aiAssistantInputInstance && action == "improve_selection") {
        replaceBtnDom = `<div id='ai-assistant-popover-replace-btn' class='mr10 float-start clickable'><i data-feather='repeat' class='icon-16'></i></div>`;
    }

    return `<div class='custom-popover-button-area mt10 clearfix'>
        ${submitBtnDom}
        ${insertBtnDom}
        ${replaceBtnDom}
        ${copyBtnDom}
    </div>`;
}


//notice shown in the ai response areas when the ai service can't respond (not configured, invalid key, quota, network etc.)
function getAiUnavailableNoticeDom(message) {
    return "<div class='ai-unavailable-notice'>"
        + "<i data-feather='cloud-off' class='icon-16'></i>"
        + "<span>" + (message || AppLanguage.aiServiceUnavailable) + "</span>"
        + "</div>";
}

function runAIAssistant(action, messages, $popoverSelector, agentId) {
    // Set up the UI for streaming
    var hasReceivedFirstData = false,
        hasError = false;

    var showUnavailableNotice = function (message) {
        if (hasError) {
            return;
        }

        hasError = true;

        //the popup may not be ready if nothing has been received
        if (!$("#static-popup").find('.ai-response-container').length) {
            $("body").staticPopup("setContent", '<div class="pt5 pb5"><div class="ai-response-container"></div></div>');
        }

        var $popup = $("#static-popup");
        $popup.find('.ai-response-container').html(getAiUnavailableNoticeDom(message)).css("min-height", "");
        $popup.find(".custom-popover-button-area").remove();
        feather.replace();
    };

    // Make streaming request using XMLHttpRequest
    const xhr = new XMLHttpRequest();
    xhr.open('POST', AppHelper.processQuickActionUrl, true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.setRequestHeader('Accept', 'text/event-stream');
    if (AppHelper.csrfTokenName) {
        xhr.setRequestHeader('X-CSRF-TOKEN', AppHelper.csrfHash);
    }

    // Prepare form data
    const formData = new URLSearchParams();
    formData.append('messages', JSON.stringify(messages));
    formData.append('agent_id', agentId ? parseInt(agentId) : 0);
    formData.append('action', action);

    let buffer = '';

    xhr.onprogress = function (e) {
        const response = xhr.responseText;
        // Only process new data
        const newData = response.substring(buffer.length);

        // If this is the first data we're receiving
        if (!hasReceivedFirstData && newData.trim()) {
            hasReceivedFirstData = true;


            // Create container for the response with a fixed height and scroll
            var content = '<div class="pt5 pb5"><div class="ai-response-container" style="white-space: pre-wrap; line-height: 1.5; min-height: 100px;"></div></div>';
            content = content + getAiActionButtons(action);

            $("body").staticPopup(
                "setContent",
                content
            );


        }

        buffer = response;

        // Process complete SSE messages
        const lines = newData.split('\n\n');

        for (const line of lines) {

            if (line.startsWith('response: ') || line.startsWith('error: ')) {

                try {

                    var $responseContainer = $("#static-popup").find('.ai-response-container');

                    if (line.startsWith('response: ')) {

                        var data = JSON.parse(line.substring(10).trim());
                        if (data.content) {

                            //the reply is plain text, never render it as html (the prompt can contain user content)
                            $responseContainer.append(document.createTextNode(data.content));
                            $responseContainer[0].scrollTop = $responseContainer[0].scrollHeight;
                        }
                    } else {

                        // Handle error case
                        showUnavailableNotice(line.substring(7).trim());
                    }
                } catch (e) {
                    console.error('Error parsing SSE data:', e);
                }
            }
        }

        // Auto-scroll to bottom
        if ($responseContainer && !hasError) {
            $responseContainer.scrollTop($responseContainer[0].scrollHeight);

            if ($responseContainer.height() >= 300 && $responseContainer.css('overflow-y') != 'scroll') {
                initScrollbar($responseContainer, {
                    setHeight: 300
                });
            }
        }
    };

    xhr.onload = function () {
        var $responseContainer = $(".sp-body").find('.ai-response-container');
        if (xhr.status >= 200 && xhr.status < 300) {
            //Stream complete
            if (!xhr.responseText.trim()) {
                showUnavailableNotice();
            }
        } else {
            console.error('Request failed with status:', xhr.status);
            showUnavailableNotice();
        }

        if (hasError) {
            return;
        }

        // Handle copy button
        $("body").off('click', '#ai-assistant-popover-copy-btn').on('click', '#ai-assistant-popover-copy-btn', function (e) {
            const el = document.createElement('textarea');
            el.value = $responseContainer.text();
            document.body.appendChild(el);
            el.select();
            document.execCommand('copy');
            document.body.removeChild(el);

            // Show copied feedback
            const $btn = $(this);
            const originalHTML = $btn.html();
            $btn.html('<i data-feather="check" class="icon-16"></i>');
            feather.replace();

            setTimeout(() => {
                $btn.html(originalHTML);
                feather.replace();
            }, 2000);
        });

        // Add insert functionality if there's an input field
        if (window.aiAssistantInputInstance) {

            $("#ai-assistant-popover-insert-btn").click(function () {

                if (hasWYSIWYGEditor(window.aiAssistantInputInstance)) {
                    insertHTMLintoWYSIWYGEditor(window.aiAssistantInputInstance, getAiTextAsSafeHtml($responseContainer.text()));
                } else {
                    //insert only text when rich editor isn't enabled
                    $(window.aiAssistantInputInstance).val($responseContainer.text());
                    $(window.aiAssistantInputInstance).trigger("input").focus();
                }

                $(".app-popover").remove();
            });

            $("#ai-assistant-popover-replace-btn").click(function () {
                const selection = window.aiAssistantSelection;
                if (!selection) {
                    console.error("No selection found");
                    return;
                }

                const responseText = $responseContainer.text().trim();
                if (!responseText) {
                    console.error("No response text available");
                    return;
                }

                try {
                    if (selection.summernoteRange) {
                        selection.summernoteRange.pasteHTML(getAiTextAsSafeHtml(responseText));
                    } else if (selection.tinymceEditor) {
                        selection.tinymceEditor.selection.setRng(selection.tinymceRange);
                        selection.tinymceEditor.selection.setContent(getAiTextAsSafeHtml(responseText));
                        selection.tinymceEditor.save();
                    } else if (selection.input) {
                        const input = selection.input;
                        const newValue = input.value.substring(0, selection.start) +
                            responseText +
                            input.value.substring(selection.end);

                        // Update the input field
                        $(input).val(newValue).trigger('input');

                        // Set cursor position after the inserted text
                        const newCursorPos = selection.start + responseText.length;
                        input.setSelectionRange(newCursorPos, newCursorPos);

                    }


                    // Clean up and close popover
                    window.aiAssistantSelection = null;
                } catch (error) {
                    console.error("Error replacing text:", error);
                }
            });
        }
    };

    xhr.onerror = function () {
        console.error('Request failed');
        showUnavailableNotice();
    };

    // Send the request
    xhr.send(formData.toString());
}




//escape an ai reply (plain text) to insert it as html
function getAiTextAsSafeHtml(text) {
    return $("<div></div>").text(text || "").html().replace(/\n/g, "<br>");
}

function showStaticPopover($initiator, content) {
    window.lastStaticPopoverInitiator = $initiator;
    $("body").staticPopup({
        width: 400,
        maxHeight: 400
    });

    //the popup is in a fixed overlay: use the position on the screen (the page itself scrolls on phones)
    $("body").staticPopup(
        "open",
        $initiator.offset().left - $(window).scrollLeft(),
        $initiator.offset().top - $(window).scrollTop(),
        content
    );
}

function makeResizable($selector, options) {
    if (typeof $selector === 'string') {
        $selector = $($selector);
    }

    var minWidth = options.minWidth || 300,
        maxWidth = options.maxWidth || 800;
    var minHeight = options.minHeight || 400,
        maxHeight = options.maxHeight || 800;
    var handles = options.handle || ['left', 'right', 'top', 'bottom'];
    var onResize = typeof options.onResize === 'function' ? options.onResize : null;

    setTimeout(function () {
        $(handles).each(function (index, handle) {
            $selector.addClass("resizable-" + handle);
        });
    }, 200);

    var isResizing = false;
    var resizeDirection = null;
    var lastX, lastY;

    function getEdge(e) {
        var offset = $selector.offset();
        var width = $selector.outerWidth();
        var height = $selector.outerHeight();
        var edgeX = e.pageX - offset.left;
        var edgeY = e.pageY - offset.top;
        var edgeRight = width - edgeX;
        var edgeBottom = height - edgeY;

        if (handles.includes('left') && edgeX < 10) return 'left';
        if (handles.includes('right') && edgeRight < 10) return 'right';
        if (handles.includes('top') && edgeY < 10) return 'top';
        if (handles.includes('bottom') && edgeBottom < 10) return 'bottom';

        return null;
    }

    $selector.on('mousedown', function (e) {
        resizeDirection = getEdge(e);
        if (!resizeDirection) return;

        isResizing = true;
        lastX = e.clientX;
        lastY = e.clientY;
        $selector.addClass('resizing-' + resizeDirection);
        e.preventDefault();
        e.stopPropagation();
    });

    $(document).on('mousemove.makeResizable', function (e) {
        if (!isResizing) return;

        if ($selector.hasClass('full-screen')) {
            return;
        }

        var width = $selector.outerWidth();
        var height = $selector.outerHeight();
        var offset = $selector.offset();

        if (resizeDirection === 'left') {
            var deltaX = e.clientX - lastX;
            var newWidth = width - deltaX;
            newWidth = Math.min(Math.max(newWidth, minWidth), maxWidth);

            var widthDiff = width - newWidth;

            if (widthDiff !== 0) {
                $selector.css({
                    width: newWidth + 'px',
                    left: offset.left + widthDiff + 'px'
                });
                lastX = e.clientX - (deltaX - widthDiff);
            }
        }

        if (resizeDirection === 'right') {
            var deltaX = e.clientX - lastX;
            var newWidth = width + deltaX;
            newWidth = Math.min(Math.max(newWidth, minWidth), maxWidth);
            $selector.css({ width: newWidth + 'px' });
            lastX = e.clientX;
        }

        if (resizeDirection === 'top') {
            var deltaY = e.clientY - lastY;
            var newHeight = height - deltaY;
            newHeight = Math.min(Math.max(newHeight, minHeight), maxHeight);

            var heightDiff = height - newHeight;

            if (heightDiff !== 0) {
                var newTop = parseInt($selector.css("top")) + heightDiff;

                if (newTop < 66) {
                    newTop = 66;
                    newHeight = height + (parseInt($selector.css("top")) - 66);
                }

                $selector.css({
                    height: newHeight + 'px',
                    top: newTop + 'px'
                });

                lastY = e.clientY - (deltaY - heightDiff);
            }
        }

        if (resizeDirection === 'bottom') {
            var deltaY = e.clientY - lastY;
            var newHeight = height + deltaY;
            newHeight = Math.min(Math.max(newHeight, minHeight), maxHeight);
            $selector.css({ height: newHeight + 'px' });
            lastY = e.clientY;
        }

        // Trigger callback after resizing
        if (onResize) onResize($selector);
    });


    $(document).on('mouseup.makeResizable', function () {
        if (isResizing) {
            isResizing = false;
            $selector.removeClass('resizing-left resizing-right resizing-top resizing-bottom');
        }
    });

    $(document).on('selectstart.makeResizable', function () {
        return !isResizing;
    });
}

// make draggable
function makeDraggable(handleSelector, targetSelector, onDrag) {
    var headerHeight = $('.navbar').outerHeight() || 66;
    var sidebarWidth = $('.sidebar').outerWidth() || 70;

    var minLeft = sidebarWidth,
        minTop = headerHeight,
        maxLeft = $(window).width(),
        maxTop = $(window).height();

    $(document).on("mousedown", handleSelector, function (e) {
        var $target = $(targetSelector);
        if ($target.hasClass("full-screen")) {
            return;
        }

        var dragging = {};
        dragging.pageX0 = e.pageX;
        dragging.pageY0 = e.pageY;
        dragging.offset0 = $target.offset();

        function handleDragging(e) {
            var left = dragging.offset0.left + (e.pageX - dragging.pageX0);
            var top = dragging.offset0.top + (e.pageY - dragging.pageY0);

            var width = $target.outerWidth();
            var height = $target.outerHeight();

            if (left < minLeft) left = minLeft;
            if (left + width > maxLeft) left = maxLeft - width;

            if (top < minTop) top = minTop;
            if (top + height > maxTop) top = maxTop - height;

            $target.offset({
                top: top,
                left: left
            });

            if (typeof onDrag === "function") {
                onDrag({
                    top: top,
                    left: left,
                    event: e,
                    target: $target
                });
            }
        }

        function handleMouseup() {
            $("body").off("mousemove", handleDragging).off("mouseup", handleMouseup);
        }

        $("body").on("mousemove", handleDragging).on("mouseup", handleMouseup);

        e.preventDefault();
    });
}

function resizableHandles($wrapper) {
    if (typeof $wrapper === 'string') {
        $wrapper = $($wrapper);
    }

    var resizableClasses = ["left", "right", "top", "bottom"];

    // Check if the wrapper has any class starting with "resizable-"
    if ($wrapper.attr('class') && $wrapper.attr('class').split(' ').some(cls => cls.startsWith('resizable-'))) {
        resizableClasses.forEach(function (handle) {
            // Only append the handle if the class is present
            if ($wrapper.hasClass('resizable-' + handle)) {
                var $handle = $('<span class="wrapper-resizable resizable-' + handle + '"></span>');
                $wrapper.append($handle);
            }
        });
    }
}

function chatScrollToBottom() {
    //scroll to bottom only if the foucs on textarea
    var $focused = $(':focus');
    if (($focused && $focused.is("textarea"))) {
        $(".rise-chat-body").animate({
            scrollTop: 10000000
        }, 100);
    }
}

