<div id="page-content" class="page-wrapper clearfix">
    <div class="row">
        <div class="col-sm-3 col-lg-2">
            <?php
            $tab_view['active_tab'] = "updates";
            echo view("settings/tabs", $tab_view);
            ?>
        </div>

        <div class="col-sm-9 col-lg-10">
            <div class="card">
                <div class="page-title clearfix">
                    <h4> <?php echo "App " . app_lang('updates'); ?></h4>
                    <div class="title-button-group">
                        <?php echo anchor("Updates/systeminfo",  "<i data-feather='package' class='icon-16 mr5'></i>" . "Php Info", array("class" => "btn btn-warning php-info-btn", "target" => "_blank")); ?>
                        <a href='https://github.com/codemdreal/rise' class='btn btn-info text-white' target='_blank' rel='noopener'><i data-feather='help-circle' class='icon-16 mr5'></i><?php echo app_lang('help'); ?></a>
                    </div>
                </div>

                <div id="app-update-container" class="card-body font-14">
                    <?php

                    $current_version_info = "<p><strong>" . app_lang("current_version") . ": " . $current_version . "</strong></p>";

                    if (count($installable_updates) || count($downloadable_updates)) { ?>

                        <div class="alert alert-warning" role="alert">
                            <i data-feather='alert-triangle' class='icon-16'></i> Before updating, please <strong>backup all files and database</strong> to avoid any accidental data loss.
                        </div>

                    <?php

                        echo $current_version_info;

                        $count = 1;
                        foreach ($installable_updates as $salt => $version) {

                            if ($count > 1) {
                                echo "<p>Click here to Install the version - <b>$version</b></p>";
                            } else {
                                echo "<p><a class='do-update' data-version='$version' href='#'>Click here to Install the version - <b>$version</b></a></p>";
                            }

                            $count++;
                        }
                        foreach ($downloadable_updates as $salt => $version) {
                            $count++;
                            echo "<p class='download-updates' data-salt='$salt' data-version='$version'>Version - <b>$version</b> available, awaiting for download.</p>";
                        }
                    } else {

                        echo $current_version_info;

                        echo "<p>No local updates found. Rise is open source — get updates from the GitHub repository, or place an update zip file in the <code>updates/</code> directory and refresh this page.</p>";
                    }

                    if ($current_version === "3.4") {
                        //check session configs between App.php and Session.php
                        //both configs should be same
                        $app_config = config("App");
                        $session_config = config("Session");
                        if (!($app_config->sessionDriver === $session_config->driver && $app_config->sessionSavePath === $session_config->savePath)) {
                            echo "<div class='alert alert-warning'>There has custom session configurations in ...app/Config/App.php file. Please add these configurations to the ...app/Config/Session.php file.</div>";
                        }
                    }
                    ?>

                </div>

            </div>
            <div class="card open-source-card">
                <div class="card-header">
                    <i data-feather='file-text' class='icon-16 mr5'></i>
                    <span class="fw-bold"><?php echo "Open Source"; ?></span>
                </div>

                <div class="card-body">
                    <p>Rise is now open source (MIT License). No purchase code or license activation is required, and this site does not need to contact any license or update server.</p>
                    <p>Updates are obtained from the <a href='https://github.com/codemdreal/rise' target='_blank' rel='noopener'>GitHub repository</a> (for example with <code>git pull</code>), or you can place an update zip file in the <code>updates/</code> directory and install it above.</p>
                    <p>Existing installations need no action: any previously stored purchase code is simply ignored.</p>
                </div>

            </div>



        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        var startDownload = function() {
            var $link = $(".download-updates").first(),
                version = $link.attr("data-version"),
                salt = $link.attr("data-salt");

            if ($link.length) {
                $link.replaceWith("<p class='downloading downloading-" + version + "'><span class='download-loader spinning-btn spinning'></span> Downloading the version - <b>" + version + "</b>. Please wait...</p>");
                appAjaxRequest({
                    url: "<?php echo_uri("Updates/download_updates/"); ?>" + version,
                    dataType: "json",
                    success: function(response) {
                        if (response.success) {
                            $(".downloading").html("<a class='do-update' data-version='" + version + "' href='#'>Click here to Install the version - <b>" + version + "</b></a>").removeClass("downloading");
                            startDownload();
                        } else {
                            $(".downloading").html("<p>" + response.message + "</p>").removeClass("downloading").addClass("alert alert-danger");
                        }
                    }
                });
            }
        };
        startDownload();


        $('body').on('click', '.do-update', function() {
            var version = $(this).attr("data-version");
            var acknowledged = $(this).attr("data-acknowledged");
            if (!acknowledged) {
                acknowledged = 0;
            }
            $("#app-update-container").html("<h3><span class='download-loader-lg spinning-btn spinning'></span> Installing version - " + version + ". Please wait... </h3>");
            appAjaxRequest({
                url: "<?php echo_uri("Updates/do_update/"); ?>" + version + "/" + getFileHash(version) + "/" + acknowledged,
                dataType: "json",
                success: function(response) {
                    $("#app-update-container").html("");
                    if (response.response_type === "success") {
                        appAlert.success(response.message, {
                            container: "#app-update-container",
                            animate: false
                        });
                        setTimeout(function() {
                            location.reload();
                        }, 2000);
                    } else if (response.response_type === "acknowledgement_required") {
                        appAlert.info(response.message, {
                            container: "#app-update-container",
                            animate: false
                        });
                        $("#app-update-container").append("<p><a class='do-update' data-acknowledged='1' data-version='" + version + "' href='#'>I understand, install the version - <b>" + version + "</b></a></p>");
                        $("#app-update-container").find(".app-alert-message").removeClass("app-alert-message");

                    } else {
                        appAlert.error(response.message, {
                            container: "#app-update-container",
                            animate: false
                        });
                    }

                }
            });
        });

    });
</script>