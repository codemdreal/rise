/*
 * Extra icons for feather (RISE): drawn in the feather style – 24x24 grid, 2px round strokes, no fills.
 * They are added to feather.icons, so data-feather="<name>", feather.replace(), feather.icons[name].toSvg()
 * and the icon dropdown (includes/icon_dropdown) work the same as for the built-in feather icons.
 * Names that already exist in feather are never overwritten.
 * Load right after feather.min.js (see the js build list in app/Views/includes/head.php).
 */
(function () {
    if (!window.feather || !feather.icons || !feather.icons.circle) {
        return;
    }

    var Icon = feather.icons.circle.constructor;

    //name: [svg contents, search tags]
    var icons = {
        "badge-check": ['<path d="M12 2L15.21 4.24L19.07 4.93L19.76 8.79L22 12L19.76 15.21L19.07 19.07L15.21 19.76L12 22L8.79 19.76L4.93 19.07L4.24 15.21L2 12L4.24 8.79L4.93 4.93L8.79 4.24z"></path><polyline points="8.5 12 11 14.5 15.5 10"></polyline>', ["verified", "approved"]],
        "bot": ['<rect x="3" y="8" width="18" height="12" rx="2"></rect><path d="M12 8V4"></path><path d="M10 4h4"></path><path d="M8 13v2"></path><path d="M16 13v2"></path><path d="M1 13v3"></path><path d="M23 13v3"></path>', ["robot", "ai", "assistant"]],
        "bug": ['<rect x="8" y="6" width="8" height="14" rx="4"></rect><path d="M12 20v-9"></path><path d="M3 13h5"></path><path d="M16 13h5"></path><path d="M4 7l4 2"></path><path d="M20 7l-4 2"></path><path d="M4 20l4-3"></path><path d="M20 20l-4-3"></path><path d="M9 6V5a3 3 0 0 1 6 0v1"></path>', ["issue", "error"]],
        "building": ['<rect x="4" y="2" width="16" height="20" rx="2"></rect><path d="M9 22v-4h6v4"></path><path d="M8 6h.01"></path><path d="M12 6h.01"></path><path d="M16 6h.01"></path><path d="M8 10h.01"></path><path d="M12 10h.01"></path><path d="M16 10h.01"></path><path d="M8 14h.01"></path><path d="M12 14h.01"></path><path d="M16 14h.01"></path>', ["company", "office"]],
        "calendar-check": ['<rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line><polyline points="9 16 11 18 15 14"></polyline>', ["event", "done", "schedule"]],
        "clipboard-list": ['<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect><path d="M8 11h.01"></path><path d="M11 11h5"></path><path d="M8 16h.01"></path><path d="M11 16h5"></path>', ["tasks", "checklist"]],
        "coins": ['<circle cx="9" cy="9" r="6"></circle><path d="M17.05 9.36A6 6 0 1 1 9.36 17.05"></path>', ["money", "payment", "finance"]],
        "file-check": ['<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><polyline points="9 15 11 17 15 13"></polyline>', ["document", "approved"]],
        "flask": ['<path d="M9 2h6"></path><path d="M10 2v6L4.5 19a2 2 0 0 0 1.8 3h11.4a2 2 0 0 0 1.8-3L14 8V2"></path><path d="M7 15h10"></path>', ["lab", "test", "experiment"]],
        "graduation-cap": ['<path d="M22 9L12 4 2 9l10 5 10-5z"></path><path d="M6 11v5c2 1.5 4 2 6 2s4-.5 6-2v-5"></path><path d="M22 9v6"></path>', ["education", "course", "training", "learn"]],
        "grid-dots": ['<circle cx="5" cy="5" r="1"></circle><circle cx="12" cy="5" r="1"></circle><circle cx="19" cy="5" r="1"></circle><circle cx="5" cy="12" r="1"></circle><circle cx="12" cy="12" r="1"></circle><circle cx="19" cy="12" r="1"></circle><circle cx="5" cy="19" r="1"></circle><circle cx="12" cy="19" r="1"></circle><circle cx="19" cy="19" r="1"></circle>', ["apps", "launcher", "menu"]],
        "hourglass": ['<path d="M6 2h12"></path><path d="M6 22h12"></path><path d="M7 2v4l5 6-5 6v4"></path><path d="M17 2v4l-5 6 5 6v4"></path>', ["time", "waiting", "pending"]],
        "id-card": ['<rect x="2" y="5" width="20" height="14" rx="2"></rect><circle cx="8" cy="11" r="2"></circle><path d="M5 16a3 3 0 0 1 6 0"></path><path d="M14 10h5"></path><path d="M14 14h4"></path>', ["identity", "profile", "contact"]],
        "kanban": ['<rect x="3" y="3" width="18" height="18" rx="2"></rect><path d="M8 7v7"></path><path d="M12 7v4"></path><path d="M16 7v9"></path>', ["board", "columns", "project"]],
        "landmark": ['<path d="M3 22h18"></path><path d="M4 18h16"></path><path d="M6 18V9"></path><path d="M10 18V9"></path><path d="M14 18V9"></path><path d="M18 18V9"></path><path d="M12 2l9 5v2H3V7z"></path>', ["bank", "government", "institution"]],
        "lightbulb": ['<path d="M9 18h6"></path><path d="M10 22h4"></path><path d="M9 14v4"></path><path d="M15 14v4"></path><path d="M15 14c.2-1 .7-1.7 1.5-2.5A6 6 0 1 0 7.5 11.5c.8.8 1.3 1.5 1.5 2.5"></path>', ["idea", "tip", "hint"]],
        "list-checks": ['<polyline points="3 6 4.5 7.5 7 5"></polyline><polyline points="3 13 4.5 14.5 7 12"></polyline><path d="M4 20h.01"></path><path d="M11 6h10"></path><path d="M11 13h10"></path><path d="M11 20h10"></path>', ["todo", "checklist", "tasks"]],
        "leaf": ['<path d="M4 20c0-9 6-16 16-16 0 10-7 16-16 16z"></path><path d="M4 20l9-9"></path>', ["nature", "eco", "green"]],
        "medal": ['<circle cx="12" cy="15" r="6"></circle><path d="M8.2 10.3L5 2h5l2 4.5L14 2h5l-3.2 8.3"></path>', ["prize", "achievement"]],
        "megaphone": ['<path d="M10.1 3.2A7.29 1.75 62.2 0 1 16.9 16.1A7.29 1.75 62.2 0 1 10.1 3.2z"></path><path d="M10.1 3.2L5.6 11.4L7.95 15.5L16.9 16.1"></path><path d="M5.6 11.4L3.6 12.5A2.36 2.36 0 0 0 5.95 16.6L7.95 15.5"></path><path d="M8.8 15.56L9.9 19.6A1.6 1.6 0 0 0 12.95 18.65L12.1 15.78"></path><path d="M16.2 5.5L17.5 3.4M18.1 8.2L20.4 7M18.7 11L21.5 10.9"></path>', ["announcement", "marketing", "campaign"]],
        "newspaper": ['<path d="M5 22h14a2 2 0 0 0 2-2V4a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v16a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-9a1 1 0 0 1 1-1h3"></path><path d="M11 7h6"></path><path d="M11 11h6"></path><path d="M11 15h6"></path>', ["news", "blog", "article"]],
        "palette": ['<path d="M12 2a10 10 0 0 0 0 20c1.1 0 2-.9 2-2 0-.5-.2-1-.5-1.3-.3-.4-.5-.8-.5-1.3 0-1.1.9-2 2-2h2.4a4.6 4.6 0 0 0 4.6-4.6C22 5.9 17.5 2 12 2z"></path><circle cx="7.5" cy="11" r="1"></circle><circle cx="10" cy="6.5" r="1"></circle><circle cx="15" cy="6.5" r="1"></circle><circle cx="17.5" cy="10.5" r="1"></circle>', ["design", "color", "theme"]],
        "plug": ['<path d="M9 2v5"></path><path d="M15 2v5"></path><path d="M6 7h12v4a6 6 0 0 1-12 0z"></path><path d="M12 17v5"></path>', ["plugin", "integration", "connect"]],
        "quote": ['<path d="M3 21c3 0 7-1 7-8V5H3v7h4"></path><path d="M14 21c3 0 7-1 7-8V5h-7v7h4"></path>', ["testimonial", "citation"]],
        "receipt": ['<path d="M5 2h14v20l-2.5-1.5L14 22l-2-1.5L10 22l-2.5-1.5L5 22z"></path><path d="M9 7h6"></path><path d="M9 11h6"></path><path d="M9 15h4"></path>', ["invoice", "bill", "payment"]],
        "rocket": ['<path d="M12 2c3 2 5 5.5 5 9.5V16H7v-4.5C7 7.5 9 4 12 2z"></path><path d="M7 12l-3 3v3h3"></path><path d="M17 12l3 3v3h-3"></path><circle cx="12" cy="9" r="1.5"></circle><path d="M10 16l2 5 2-5"></path>', ["launch", "startup", "getting started"]],
        "ruler": ['<rect x="2" y="7" width="20" height="10" rx="2"></rect><path d="M6 7v4"></path><path d="M10 7v3"></path><path d="M14 7v4"></path><path d="M18 7v3"></path>', ["measure", "size"]],
        "scale": ['<path d="M12 3v18"></path><path d="M7 21h10"></path><path d="M5 7h14"></path><path d="M5 7l-3 7a3 3 0 0 0 6 0z"></path><path d="M19 7l-3 7a3 3 0 0 0 6 0z"></path>', ["legal", "law", "balance", "contract"]],
        "shield-check": ['<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><polyline points="9 12 11 14 15 10"></polyline>', ["security", "safe", "protected"]],
        "shopping-bag-off": ['<path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path><line x1="1" y1="1" x2="23" y2="23"></line>', ["store", "hidden", "not available"]],
        "sparkles": ['<path d="M10 3l1.8 5.2L17 10l-5.2 1.8L10 17l-1.8-5.2L3 10l5.2-1.8z"></path><path d="M18 3v4"></path><path d="M16 5h4"></path><path d="M19 15v6"></path><path d="M16 18h6"></path>', ["ai", "magic", "new"]],
        "sticky-note": ['<path d="M15 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10z"></path><path d="M15 21v-4a2 2 0 0 1 2-2h4"></path>', ["note", "memo"]],
        "store": ['<path d="M3 9l1.5-5h15L21 9"></path><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"></path><path d="M5 11.5V21h14v-9.5"></path><path d="M10 21v-5h4v5"></path>', ["shop", "market"]],
        "ticket": ['<path d="M3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v3a2 2 0 0 0 0 4v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3a2 2 0 0 0 0-4z"></path><path d="M14 5v2"></path><path d="M14 11v2"></path><path d="M14 17v2"></path>', ["support", "coupon", "event"]],
        "timer": ['<circle cx="12" cy="13" r="8"></circle><path d="M12 9v4l2 2"></path><path d="M10 2h4"></path><path d="M12 2v3"></path>', ["stopwatch", "time tracking"]],
        "trophy": ['<path d="M8 21h8"></path><path d="M12 15v6"></path><path d="M7 4h10v6a5 5 0 0 1-10 0z"></path><path d="M7 6H4v2a3 3 0 0 0 3 3"></path><path d="M17 6h3v2a3 3 0 0 1-3 3"></path>', ["winner", "goal", "achievement"]],
        "wallet": ['<path d="M19 4H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H5a2 2 0 0 1-2-2V6"></path><path d="M19 4v4"></path><path d="M16 14h.01"></path>', ["money", "balance", "payment"]],
        "workflow": ['<rect x="3" y="3" width="7" height="7" rx="1.5"></rect><rect x="14" y="14" width="7" height="7" rx="1.5"></rect><path d="M6.5 10v4a3 3 0 0 0 3 3H14"></path>', ["automation", "process", "flow"]]
    };

    Object.keys(icons).forEach(function (name) {
        if (!feather.icons[name]) {
            feather.icons[name] = new Icon(name, icons[name][0], icons[name][1]);
        }
    });
})();
