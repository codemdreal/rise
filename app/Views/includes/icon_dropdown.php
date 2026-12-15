<?php
/**
 * Searchable dropdown of every feather icon (icon + name).
 * Params: name (default "icon"), id (default = name), selected_icon.
 * The options are built in JS from feather.icons, so new feather versions are listed automatically.
 */
$name = isset($name) && $name ? $name : "icon";
$id = isset($id) && $id ? $id : $name;
$selected_icon = isset($selected_icon) ? (string) $selected_icon : "";
?>
<select name="<?php echo esc($name); ?>" id="<?php echo esc($id); ?>" class="select2 icon-dropdown" data-selected="<?php echo esc($selected_icon); ?>">
    <option value=""><?php echo app_lang("none"); ?></option>
    <?php if ($selected_icon) { ?>
        <option value="<?php echo esc($selected_icon); ?>" selected><?php echo esc($selected_icon); ?></option>
    <?php } ?>
</select>

<script type="text/javascript">
    $(document).ready(function () {
        var $dropdown = $("#<?php echo esc($id); ?>"),
                selected = $dropdown.attr("data-selected") || "";

        if (window.feather && feather.icons) {
            $dropdown.find("option[value!='']").remove();
            Object.keys(feather.icons).sort().forEach(function (icon) {
                $dropdown.append($("<option></option>").val(icon).text(icon).prop("selected", icon === selected));
            });
        }

        //select2 v3: the format functions return html
        var renderIcon = function (option) {
            var text = $("<div></div>").text(option.text).html();
            if (!option.id || !window.feather || !feather.icons[option.id]) {
                return text;
            }
            return "<span class='icon-dropdown-option'>" + feather.icons[option.id].toSvg({width: 16, height: 16}) + text + "</span>";
        };

        $dropdown.select2({
            formatResult: renderIcon,
            formatSelection: renderIcon
        });
    });
</script>
