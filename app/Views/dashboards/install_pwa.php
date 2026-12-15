<div id="install-pwa-button" class="install-pwa-button alert alert-warning alert-dismissible m15 mb0 p0" style="display: none;">
    <div id="install-pwa" class="clickable p15">
        <i data-feather='smartphone' class='icon mr10'></i> <?php echo js_anchor(app_lang("install_this_app")); ?>
    </div>
    <?php echo js_anchor("", array("class" => "btn-close", "id" => "close-install-pwa")); ?>
</div>

<div id="pwa-install-message-iphone">
    <h4><?php echo app_lang("install_this_app"); ?></h4>
    <div class="install-message"><?php echo sprintf(app_lang("pwa_install_message_for_iphone"), '<i data-feather="share" class="icon-14"></i>'); ?></div>
    <button id="pwa-install-message-close-btn" type="button" class="btn btn-default"> <?php echo app_lang("got_it"); ?></button>
</div>

<div style='display: none;'>
    <script type='text/javascript'>
        (function() {
            var installButton = document.getElementById("install-pwa-button"),
                iphoneMessage = document.getElementById("pwa-install-message-iphone"),
                dismissedKey = "pwa_install_dismissed_at",
                deferredPrompt = null;

            function isAppInstalled() {
                return window.navigator.standalone ||
                    window.matchMedia("(display-mode: standalone)").matches ||
                    window.matchMedia("(display-mode: minimal-ui)").matches;
            }

            //iPhone and iPad (iPadOS reports itself as a Mac with touch support)
            function isIos() {
                return (/iPhone|iPad|iPod/.test(navigator.userAgent) || (/Macintosh/.test(navigator.userAgent) && navigator.maxTouchPoints > 1)) && !window.MSStream;
            }

            //don't ask again for 14 days after the banner was closed
            function isDismissed() {
                try {
                    var dismissedAt = parseInt(localStorage.getItem(dismissedKey), 10);
                    return dismissedAt && (Date.now() - dismissedAt) < 14 * 24 * 60 * 60 * 1000;
                } catch (e) {
                    return false;
                }
            }

            function showButton() {
                if (installButton && !isAppInstalled() && !isDismissed()) {
                    installButton.style.display = "";
                }
            }

            function removeButton() {
                if (installButton) {
                    installButton.remove();
                    installButton = null;
                }
            }

            //the browser can install the app: keep the event and show our own button
            window.addEventListener("beforeinstallprompt", function(e) {
                e.preventDefault();
                deferredPrompt = e;
                showButton();
            });

            window.addEventListener("appinstalled", removeButton);

            //iOS has no install prompt, the button shows the "Add to Home Screen" instructions
            if (isIos()) {
                showButton();
            }

            document.getElementById("install-pwa").addEventListener("click", function() {
                if (deferredPrompt) {
                    deferredPrompt.prompt();
                    deferredPrompt.userChoice.then(function(choiceResult) {
                        if (choiceResult.outcome === "accepted") {
                            removeButton();
                        }
                        deferredPrompt = null;
                    });
                } else if (isIos()) {
                    iphoneMessage.style.display = "block";
                }
            });

            document.getElementById("close-install-pwa").addEventListener("click", function() {
                try {
                    localStorage.setItem(dismissedKey, Date.now());
                } catch (e) {}
                removeButton();
            });

            document.getElementById("pwa-install-message-close-btn").addEventListener("click", function() {
                iphoneMessage.style.display = "none";
            });
        })();
    </script>
</div>