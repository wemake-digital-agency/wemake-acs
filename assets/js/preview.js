/* Wemake Accessibility - inside the preview on the settings page: shows what is chosen in the form (admin.js) */
(function () {
    "use strict";

    var root = document.getElementById("wemake-plg-acs-frontend"),
        list = root.querySelector(".wm-plg-acs-items"),
        items = Array.prototype.slice.call(list.children);

    function find(selector) {
        return root.querySelector(selector);
    }

    // The styles of the widget are !important
    function show(el, visible) {
        if (visible) {
            el.style.removeProperty("display");
        } else {
            el.style.setProperty("display", "none", "important");
        }
    }

    function tools(on) {
        items.forEach(function (item) {
            var button = item.querySelector("button"),
                visible = on[item.getAttribute("data-wmacs-setting")];

            // Switched off in the settings while it is switched on in the preview
            if (!visible && button.getAttribute("aria-pressed") === "true") button.click();

            // Taken out, not hidden: a last tool without a pair is as wide as the panel
            if (item.parentNode) list.removeChild(item);
            if (visible) list.appendChild(item);
        });

        if (!on.increase_text && !on.decrease_text && find(".wm-plg-acs-zoom-value").textContent !== "100%") {
            find("[data-wmacs-action='clear']").click();
        }

        show(find("[data-wmacs-action='zoomIn']"), on.increase_text);
        show(find("[data-wmacs-action='zoomOut']"), on.decrease_text);
        show(find(".wm-plg-acs-slider"), on.increase_text && on.decrease_text);
        show(find(".wm-plg-acs-zoom"), on.increase_text || on.decrease_text);
        show(find(".wm-plg-acs-statement"), on.statement_page);
    }

    function classes(data) {
        var open = root.classList.contains("wm-plg-acs-open");

        if (typeof data.open === "boolean") open = data.open;

        root.className = "wm-plg-acs-pos-pc-" + data.position.pc + " wm-plg-acs-pos-mob-" + data.position.mob +
            (data.on.show_for_pc ? " wm-plg-acs-show-pc" : "") + (data.on.show_for_mob ? " wm-plg-acs-show-mob" : "") +
            (open ? " wm-plg-acs-open" : "");

        // Not a click: it would take the focus out of the form
        find(".wm-plg-acs-button").setAttribute("aria-expanded", open ? "true" : "false");
    }

    window.addEventListener("message", function (e) {
        if (e.source !== window.parent || !e.data || !e.data.wmacs) return;

        var data = e.data.wmacs;

        root.removeAttribute("style");
        Object.keys(data.vars).forEach(function (name) {
            root.style.setProperty(name, data.vars[name]);
        });

        tools(data.on);
        classes(data);
    });

    // Only the links to WeMake lead somewhere here, in a new tab
    document.addEventListener("click", function (e) {
        var link = e.target.closest("a");

        if (link && link.target !== "_blank") e.preventDefault();
    });
})();
