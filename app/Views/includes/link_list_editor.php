<?php
/**
 * Inline link list editor (title + link items): sortable, collapsible rows, edited in place.
 * The items are saved as a JSON array in a hidden input (submitted with the parent form).
 *
 * All settings come in one array, $link_list (view variables are shared between views, so separate optional
 * variables would leak into the next editor of the page):
 * id           unique id of the editor
 * input_name   name of the hidden input
 * items        saved items (array of objects/arrays); other keys of an item are kept as they are
 * title_key    item key for the title (default: menu_name)
 * url_key      item key for the link (default: url)
 * options      optional: the title is picked from a list instead of typed (ex: social link platforms)
 *              key => array("title" => "", "icon" => "<safe icon html>", "placeholder" => "", "inactive" => bool)
 * title_label  optional label of the title field (default: Title)
 */

$editor_id = get_array_value($link_list, "id");
$input_name = get_array_value($link_list, "input_name");
$items = get_array_value($link_list, "items");
$title_key = get_array_value($link_list, "title_key") ?: "menu_name";
$url_key = get_array_value($link_list, "url_key") ?: "url";
$options = get_array_value($link_list, "options");
$options = is_array($options) ? $options : array();
$title_label = get_array_value($link_list, "title_label") ?: app_lang("title");

$editor_items = array();
if (is_array($items)) {
    foreach ($items as $item) {
        $editor_items[] = (array) $item;
    }
}

$editor_options = array();
foreach ($options as $key => $option) {
    $editor_options[$key] = array(
        "title" => get_array_value($option, "title") . (get_array_value($option, "inactive") ? " (" . app_lang("inactive") . ")" : ""),
        "icon" => get_array_value($option, "icon"),
        "placeholder" => get_array_value($option, "placeholder")
    );
}
?>

<div class="link-list-editor" id="<?php echo esc($editor_id); ?>" data-title_key="<?php echo esc($title_key); ?>" data-url_key="<?php echo esc($url_key); ?>" data-items="<?php echo esc(json_encode($editor_items)); ?>" data-options="<?php echo esc(json_encode((object) $editor_options)); ?>">
    <input type="hidden" class="link-list-editor-data" name="<?php echo esc($input_name); ?>" value="" />
    <div class="link-list-editor-items"></div>
    <button type="button" class="link-list-editor-add"><i data-feather="plus" class="icon-16"></i> <?php echo app_lang("add_item"); ?></button>

    <template class="link-list-editor-template">
        <div class="link-list-item">
            <div class="link-list-item-head">
                <span class="link-list-item-move" title="<?php echo app_lang("move"); ?>"><i data-feather="menu" class="icon-16"></i></span>
                <span class="link-list-item-toggle"><i data-feather="chevron-right" class="icon-16"></i></span>
                <?php if ($options) { ?><span class="link-list-item-icon"></span><?php } ?>
                <span class="link-list-item-title"></span>
                <span class="link-list-item-action link-list-item-copy" title="<?php echo app_lang("copy"); ?>"><i data-feather="copy" class="icon-16"></i></span>
                <span class="link-list-item-action link-list-item-delete" title="<?php echo app_lang("delete"); ?>"><i data-feather="x" class="icon-16"></i></span>
            </div>
            <div class="link-list-item-body">
                <div class="link-list-item-field">
                    <label><?php echo $title_label; ?></label>
                    <?php if ($options) { ?>
                        <select class="form-select link-list-item-title-input">
                            <option value="">-</option>
                            <?php foreach ($editor_options as $key => $option) { ?>
                                <option value="<?php echo esc($key); ?>"><?php echo esc($option["title"]); ?></option>
                            <?php } ?>
                        </select>
                    <?php } else { ?>
                        <input type="text" class="form-control link-list-item-title-input" />
                    <?php } ?>
                </div>
                <div class="link-list-item-field">
                    <label><?php echo app_lang("link"); ?></label>
                    <input type="text" class="form-control link-list-item-url-input" placeholder="https://" />
                </div>
            </div>
        </div>
    </template>
</div>

<script type="text/javascript">
    if (typeof window.initLinkListEditor !== "function") {
        window.initLinkListEditor = function (selector) {
            var $editor = $(selector),
                    $items = $editor.find(".link-list-editor-items"),
                    template = $editor.find(".link-list-editor-template").html(),
                    titleKey = $editor.attr("data-title_key"),
                    urlKey = $editor.attr("data-url_key"),
                    options = {};

            var parseAttr = function (name, defaultValue) {
                try {
                    return JSON.parse($editor.attr(name)) || defaultValue;
                } catch (e) {
                    return defaultValue;
                }
            };

            options = parseAttr("data-options", {});
            var hasOptions = !$.isEmptyObject(options);

            var getValues = function ($item) {
                return {
                    title: $.trim($item.find(".link-list-item-title-input").val() || ""),
                    url: $.trim($item.find(".link-list-item-url-input").val() || "")
                };
            };

            var saveItems = function () {
                var items = [];
                $items.find(".link-list-item").each(function () {
                    var values = getValues($(this));

                    if (values.title && values.url) {
                        //keep the other keys of the saved item
                        var item = $.extend({}, $(this).data("item") || {});
                        item[titleKey] = values.title;
                        item[urlKey] = values.url;
                        items.push(item);
                    }
                });

                $editor.find(".link-list-editor-data").val(JSON.stringify(items));
            };

            var setTitle = function ($item) {
                var value = getValues($item).title,
                        title = value;

                if (hasOptions) {
                    var option = options[value] || {};
                    title = option.title || "";
                    $item.find(".link-list-item-icon").html(option.icon || "");
                    $item.find(".link-list-item-url-input").attr("placeholder", option.placeholder || "https://");
                }

                $item.find(".link-list-item-title").text(title || "-");
            };

            var addItem = function (item, $after, expanded) {
                var $item = $(template),
                        $title = $item.find(".link-list-item-title-input"),
                        title = item[titleKey] || "";

                //a saved value that's not in the list anymore (ex: an old custom link): keep it as an option of this row
                if (hasOptions && title && !options[title]) {
                    $title.append($("<option>").val(title).text(item.title || title));
                }

                $item.data("item", item);
                $title.val(title);
                $item.find(".link-list-item-url-input").val(item[urlKey] || "");
                setTitle($item);
                $item.toggleClass("expanded", !!expanded);

                if ($after) {
                    $after.after($item);
                } else {
                    $items.append($item);
                }

                return $item;
            };

            $.each(parseAttr("data-items", []), function (index, item) {
                addItem(item || {});
            });

            if (window.feather) {
                feather.replace();
            }

            saveItems();

            $editor.on("click", ".link-list-item-head", function (e) {
                if ($(e.target).closest(".link-list-item-action, .link-list-item-move").length) {
                    return;
                }

                $(this).closest(".link-list-item").toggleClass("expanded");
            });

            $editor.on("input change", ".link-list-item input, .link-list-item select", function () {
                setTitle($(this).closest(".link-list-item"));
                saveItems();
            });

            $editor.on("keydown", ".link-list-item input", function (e) {
                if (e.keyCode === 13) {
                    e.preventDefault(); //don't submit the settings form
                }
            });

            $editor.on("click", ".link-list-item-copy", function () {
                var $item = $(this).closest(".link-list-item"),
                        values = getValues($item),
                        item = $.extend({}, $item.data("item") || {});

                item[titleKey] = values.title;
                item[urlKey] = values.url;
                addItem(item, $item);
                feather.replace();
                saveItems();
            });

            $editor.on("click", ".link-list-item-delete", function () {
                $(this).closest(".link-list-item").fadeOut(200, function () {
                    $(this).remove();
                    saveItems();
                });
            });

            $editor.find(".link-list-editor-add").on("click", function () {
                var $item = addItem({}, null, true);
                feather.replace();
                $item.find(".link-list-item-title-input").focus();
            });

            Sortable.create($items[0], {
                animation: 150,
                handle: ".link-list-item-move",
                chosenClass: "sortable-chosen",
                ghostClass: "sortable-ghost",
                onUpdate: saveItems
            });
        };
    }

    $(document).ready(function () {
        initLinkListEditor("#<?php echo esc($editor_id); ?>");
    });
</script>
