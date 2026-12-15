<?php
$status_icon = function ($success) {
    return $success ? '<span class="status-badge success"><i data-feather="check" class="icon"></i> OK</span>' : '<span class="status-badge failed"><i data-feather="x" class="icon"></i> Fix</span>';
};

$extensions = array(
    array("title" => "MySQLi", "success" => $mysql_success, "required" => "On"),
    array("title" => "GD", "success" => $gd_success, "required" => "On"),
    array("title" => "cURL", "success" => $curl_success, "required" => "On"),
    array("title" => "mbstring", "success" => $mbstring_success, "required" => "On"),
    array("title" => "intl", "success" => $intl_success, "required" => "On"),
    array("title" => "json", "success" => $json_success, "required" => "On"),
    array("title" => "mysqlnd", "success" => $mysqlnd_success, "required" => "On"),
    array("title" => "xml", "success" => $xml_success, "required" => "On"),
    array("title" => "zlib.output_compression", "success" => $zlib_success, "required" => "Off"),
);
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=Edge" >
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="">
        <meta name="author" content="fairsketch">
        <link rel="icon" href="../assets/images/favicon.png" />
        <title>RISE - Ultimate Project Manager & CRM Installation</title>
        <link rel='stylesheet' type='text/css' href='../assets/bootstrap/css/bootstrap.min.css' />

        <link rel='stylesheet' type='text/css' href='install.css' />

        <script type='text/javascript'  src='../assets/js/jquery-3.5.1.min.js'></script>
        <script type='text/javascript'  src='../assets/js/feather-icons/feather.min.js'></script>
        <script type='text/javascript'  src='../assets/js/jquery-validation/jquery.validate.min.js'></script>
        <script type='text/javascript'  src='../assets/js/jquery-validation/jquery.form.js'></script>

    </head>
    <body>
        <div class="install-box">

            <div class="card card-install">
                <div class="install-header">
                    <h1>Installation</h1>
                    <p>RISE - Ultimate Project Manager & CRM</p>
                </div>

                <div class="install-steps">
                    <div id="pre-installation" class="tab-title active"><i data-feather="circle" class="icon"></i><strong>Pre-Installation</strong></div>
                    <div id="configuration" class="tab-title"><i data-feather="circle" class="icon"></i><strong>Configuration</strong></div>
                    <div id="finished" class="tab-title"><i data-feather="circle" class="icon"></i><strong>Finished</strong></div>
                </div>

                <div class="tab-content">
                    <div role="tabpanel" class="tab-pane active" id="pre-installation-tab">
                        <div class="section">
                            <h4>1. PHP settings</h4>
                            <p class="section-note">Please configure your PHP settings to match the following requirements.</p>
                            <table class="requirement-table">
                                <thead>
                                    <tr>
                                        <th class="w-col">PHP Settings</th>
                                        <th class="w-col">Current Version</th>
                                        <th>Required Version</th>
                                        <th class="text-end">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>PHP Version</td>
                                        <td><?php echo htmlspecialchars($current_php_version); ?></td>
                                        <td><?php echo $php_version_required; ?>+</td>
                                        <td class="text-end"><?php echo $status_icon($php_version_success); ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="section">
                            <h4>2. Extensions</h4>
                            <p class="section-note">Please make sure the extensions/settings listed below are installed/enabled.</p>
                            <table class="requirement-table">
                                <thead>
                                    <tr>
                                        <th class="w-col">Extension/settings</th>
                                        <th class="w-col">Current Settings</th>
                                        <th>Required Settings</th>
                                        <th class="text-end">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    foreach ($extensions as $extension) {
                                        $off_required = $extension["required"] === "Off";
                                        $current = ($extension["success"] xor $off_required) ? "On" : "Off";
                                        ?>
                                        <tr>
                                            <td><?php echo $extension["title"]; ?></td>
                                            <td><?php echo $current; ?></td>
                                            <td><?php echo $extension["required"]; ?></td>
                                            <td class="text-end"><?php echo $status_icon($extension["success"]); ?></td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="section">
                            <h4>3. Writable permission</h4>
                            <p class="section-note">Please make sure you have set the <strong>writable</strong> permission on the following folders/files.</p>
                            <table class="requirement-table">
                                <tbody>
                                    <?php
                                    foreach ($writeable_directories as $value) {
                                        $is_writable = is_writeable(".." . $value);
                                        if (!$is_writable) {
                                            $all_requirement_success = false;
                                        }
                                        ?>
                                        <tr>
                                            <td><code class="path"><?php echo $value; ?></code></td>
                                            <td class="text-end"><?php echo $status_icon($is_writable); ?></td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="card-footer">
                            <?php if (!$all_requirement_success) { ?>
                                <span class="footer-note">Fix the items marked above, then reload this page.</span>
                            <?php } ?>
                            <button type="button" <?php
                            if (!$all_requirement_success) {
                                echo "disabled=disabled";
                            }
                            ?> class="btn btn-primary form-next">Next <i data-feather="chevron-right" class='icon'></i></button>
                        </div>

                    </div>
                    <div role="tabpanel" class="tab-pane" id="configuration-tab">
                        <form name="config-form" id="config-form" action="do_install.php" method="post">

                            <div class="section">
                                <h4>1. Database</h4>
                                <p class="section-note">Please enter your database connection details.</p>
                                <div class="form-group">
                                    <div class="row">
                                        <label for="host" class="col-md-3">Database Host</label>
                                        <div class="col-md-9">
                                            <input type="text" value="" id="host"  name="host" class="form-control" placeholder="Database Host (usually localhost)" />
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <div class="row">
                                        <label for="dbuser" class="col-md-3">Database User</label>
                                        <div class="col-md-9">
                                            <input id="dbuser" type="text" value="" name="dbuser" class="form-control" autocomplete="off" placeholder="Database user name" />
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <div class="row">
                                        <label for="dbpassword" class="col-md-3">Password</label>
                                        <div class="col-md-9">
                                            <input id="dbpassword" type="password" value="" name="dbpassword" class="form-control" autocomplete="off" placeholder="Database user password" />
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <div class="row">
                                        <label for="dbname" class="col-md-3">Database Name</label>
                                        <div class="col-md-9">
                                            <input id="dbname" type="text" value="" name="dbname" class="form-control" placeholder="Database Name" />
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <div class="row">
                                        <label for="dbprefix" class="col-md-3">Table Prefix</label>
                                        <div class="col-md-9">
                                            <input id="dbprefix" type="text" value="rise_" name="dbprefix" class="form-control" placeholder="Table Prefix" maxlength="21" />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="section">
                                <h4>2. Admin account</h4>
                                <p class="section-note">Please enter your account details for administration.</p>
                                <div class="form-group">
                                    <div class="row">
                                        <label for="first_name" class="col-md-3">First Name</label>
                                        <div class="col-md-9">
                                            <input type="text" value=""  id="first_name"  name="first_name" class="form-control"  placeholder="Your first name" />
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <div class="row">
                                        <label for="last_name" class="col-md-3">Last Name</label>
                                        <div class="col-md-9">
                                            <input type="text" value="" id="last_name"  name="last_name" class="form-control"  placeholder="Your last name" />
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <div class="row">
                                        <label for="email" class="col-md-3">Email</label>
                                        <div class="col-md-9">
                                            <input id="email" type="text" value="" name="email" class="form-control" placeholder="Your email" />
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <div class="row">
                                        <label for="password" class="col-md-3">Password</label>
                                        <div class="col-md-9">
                                            <input id="password" type="password" value="" name="password" class="form-control" placeholder="Login password" />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="section">
                                <h4>3. Purchase code</h4>
                                <p class="section-note">Please enter your item purchase code.</p>
                                <div class="form-group">
                                    <div class="row">
                                        <label for="purchase_code" class="col-md-3">Item purchase code</label>
                                        <div class="col-md-9">
                                            <input type="text" value=""  id="purchase_code"  name="purchase_code" class="form-control"  placeholder="Find in codecanyon item download section" />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-footer">
                                <div id="alert-container"></div>
                                <button type="submit" class="btn btn-primary form-next">
                                    <span class="loader hide">Please wait...</span>
                                    <span class="button-text">Finish <i data-feather="chevron-right" class='icon'></i></span>
                                </button>
                            </div>

                        </form>
                    </div>

                    <div role="tabpanel" class="tab-pane" id="finished-tab">
                        <div class="section finished-section">
                            <div class="finished-icon"><i data-feather="check" class="icon"></i></div>
                            <h4>Congratulations!</h4>
                            <p>You have successfully installed RISE - Ultimate Project Manager & CRM.</p>
                            <div class="delete-install-note">
                                <i data-feather="alert-triangle" class="icon"></i> Don't forget to delete the <b>install</b> directory!
                            </div>
                            <a class="btn btn-primary go-to-login-page" href="<?php echo htmlspecialchars($domain); ?>">Go to your login page <i data-feather="arrow-right" class="icon"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <script type="text/javascript">
        
            var onFormSubmit = function ($form) {
                $form.find('[type="submit"]').attr('disabled', 'disabled').find(".loader").removeClass("hide");
                $form.find('[type="submit"]').find(".button-text").addClass("hide");
                $("#alert-container").html("");
            };
            //show the error right above the Finish button and keep it in view
            var showError = function (message) {
                var $alert = $('<div class="alert alert-danger" role="alert"></div>').html(message);
                $("#alert-container").html($alert);
                $alert[0].scrollIntoView({behavior: "smooth", block: "center"});
            };
                        var onSubmitSussess = function ($form) {
                $form.find('[type="submit"]').removeAttr('disabled').find(".loader").addClass("hide");
                $form.find('[type="submit"]').find(".button-text").removeClass("hide");
            };
        
            feather.replace();
        
            $(document).ready(function () {
                var $preInstallationTab = $("#pre-installation-tab"),
                        $configurationTab = $("#configuration-tab");
        
                $(".form-next").click(function () {
                    if ($preInstallationTab.hasClass("active")) {
                        $preInstallationTab.removeClass("active");
                        $configurationTab.addClass("active");
                        $("#pre-installation").find("svg").remove();
                        $("#pre-installation").prepend('<i data-feather="check-circle" class="icon"></i>');
                        feather.replace();
                        $("#configuration").addClass("active");
                        $("#host").focus();
                    }
                });
        
                $("#config-form").submit(function () {
                    var $form = $(this);
                    onFormSubmit($form);
                    $form.ajaxSubmit({
                        dataType: "json",
                        success: function (result) {
                            onSubmitSussess($form, result);
                            if (result.success) {
                                $configurationTab.removeClass("active");
                                $("#configuration").find("svg").remove();
                                $("#configuration").prepend('<i data-feather="check-circle" class="icon"></i>');
                                $("#finished").find("svg").remove();
                                $("#finished").prepend('<i data-feather="check-circle" class="icon"></i>');
                                feather.replace();
                                $("#finished").addClass("active");
                                $("#finished-tab").addClass("active");
                                window.scrollTo(0, 0);
                            } else {
                                showError(result.message);
                            }
                        },
                        error: function (xhr) {
                            onSubmitSussess($form);
                            showError("Installation failed" + (xhr.status >= 400 ? " (HTTP " + xhr.status + ")" : "") + ". Please check the server error log and try again.");
                        }
                    });
                    return false;
                });
        
                //lowercase 
                //21 max characers 
                //only a-z letter and underscore allowed
                $('#dbprefix').on('keyup', function () {
                    var $dbPrefix = $('#dbprefix'),
                            replacedValue = $dbPrefix.val().replace(/[^a-z_]/g, '');
        
                    $dbPrefix.val(replacedValue);
                });
        
                //add an underscore at the end
                $('#dbprefix').on('blur', function () {
                    var $dbPrefix = $('#dbprefix'),
                            dbPrefixValue = $dbPrefix.val();
        
                    //allow only 20 characters fo prefix since the last one will be an underscore
                    dbPrefixValue = dbPrefixValue.substring(0, 20);
        
                    //add underscore if not exists
                    var lastChar = dbPrefixValue.substr(dbPrefixValue.length - 1);
                    if (lastChar !== "_") {
                        dbPrefixValue = dbPrefixValue + "_";
                    }
        
                    $dbPrefix.val(dbPrefixValue);
                });
        
            });
        </script>
    </body>
</html>
