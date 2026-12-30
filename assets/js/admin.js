/* Wemake Accessibility - settings page: live preview, ready-made colors, a warning about colors that are hard to read */
(function () {
    "use strict";

    var wrap = document.querySelector(".wmacs-wrap"),
        form = wrap && wrap.querySelector(".wmacs-form");

    if (!form) return;

    function field(name) {
        return form.querySelector("[name='" + name + "']");
    }

    function all(selector) {
        return Array.prototype.slice.call(wrap.querySelectorAll(selector));
    }

    // A status is written only when it changes: screen readers read it again after every write
    function say(el, text) {
        if (el.textContent !== text) el.textContent = text;
    }

    // ---------- Colors ----------

    var card = form.querySelector(".wmacs-card-style"),
        note = card.querySelector(".wmacs-contrast"),
        // Text needs 4.5:1 (WCAG 1.4.3). The color of the button is also behind the names of the tools that are on,
        // there it is 18% darker (--wmacs-fill in widget.css)
        pairs = [["icon_color", "button_color", 4.5, 0.82], ["text_color", "popup_color", 4.5, 1], ["link_color", "popup_color", 4.5, 1]];

    // The colors of the popup and its text have no field of their own, only a hidden one
    function title(input) {
        return input.getAttribute("data-name") || input.parentNode.textContent.trim();
    }

    function isHex(input) {
        return /^#[0-9a-f]{6}$/i.test(input.value);
    }

    function luminance(hex, shade) {
        return [1, 3, 5].reduce(function (sum, at, i) {
            var v = parseInt(hex.substr(at, 2), 16) * shade / 255;
            return sum + [0.2126, 0.7152, 0.0722][i] * (v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4));
        }, 0);
    }

    function check() {
        var lines = [];

        pairs.forEach(function (pair) {
            var a = field(pair[0]), b = field(pair[1]);

            if (!isHex(a) || !isHex(b)) return;

            var l = [luminance(a.value, 1), luminance(b.value, pair[3])],
                ratio = (Math.max(l[0], l[1]) + 0.05) / (Math.min(l[0], l[1]) + 0.05);

            if (ratio >= pair[2]) return;

            lines.push(note.getAttribute("data-text")
                .replace("%1$s", title(a))
                .replace("%2$s", title(b))
                .replace("%3$s", (Math.floor(ratio * 100) / 100) + ":1")
                .replace("%4$s", pair[2] + ":1"));
        });

        say(note, lines.join(" "));
    }

    // ---------- Ready-made colors ----------

    var templates = all(".wmacs-template").map(function (button) {
        return {button: button, colors: JSON.parse(button.getAttribute("data-colors"))};
    });

    function markTemplate() {
        templates.forEach(function (template) {
            var chosen = Object.keys(template.colors).every(function (name) {
                return field(name).value.toLowerCase() === template.colors[name].toLowerCase();
            });

            template.button.setAttribute("aria-pressed", chosen ? "true" : "false");
        });
    }

    templates.forEach(function (template) {
        template.button.addEventListener("click", function () {
            Object.keys(template.colors).forEach(function (name) {
                if (field(name).type !== "hidden") field(name).type = "color";
                field(name).value = template.colors[name].toLowerCase();
            });
            changed("");
        });
    });

    // ---------- Unsaved changes ----------

    var unsaved = wrap.querySelector(".wmacs-unsaved"),
        saved = values();

    function values() {
        return Array.prototype.map.call(form.elements, function (el) {
            return el.name && (el.type === "checkbox" || el.type === "radio" ? el.checked : el.value);
        }).join("|");
    }

    // ---------- Preview ----------

    var preview = wrap.querySelector(".wmacs-preview"),
        layout = wrap.querySelector(".wmacs-layout"),
        stage = preview.querySelector(".wmacs-stage"),
        frame = stage.querySelector("iframe"),
        hiddenNote = preview.querySelector(".wmacs-hidden-note"),
        device = "pc",
        ready = false;

    // The frame is as large as the free place on the screen, in real size. Only on a small screen it is scaled down:
    // the widget needs more than 768px for its look on computers, and the whole panel has to fit
    function resize() {
        var width = stage.clientWidth,
            top = layout.getBoundingClientRect().top + window.pageYOffset +
                stage.getBoundingClientRect().top - preview.getBoundingClientRect().top,
            height = Math.max(460, window.innerHeight - top - 56),
            scale = Math.min(1, height / 720, device === "pc" ? width / 800 : 1),
            size = device === "pc" ? {w: width / scale, h: height / scale} : {w: 375, h: Math.min(812, height / scale)};

        stage.style.height = height + "px";
        frame.style.width = size.w + "px";
        frame.style.height = size.h + "px";
        frame.style.left = (width - size.w * scale) / 2 + "px";
        frame.style.top = (height - size.h * scale) / 2 + "px";
        frame.style.transform = "scale(" + scale + ")";
    }

    function setDevice(name) {
        device = name;
        stage.classList.toggle("is-phone", name === "mob");
        all(".wmacs-devices button").forEach(function (button) {
            button.setAttribute("aria-pressed", button.getAttribute("data-device") === name ? "true" : "false");
        });
        resize();
    }

    // open: true or false opens or closes the panel, otherwise it stays as it is
    function send(open) {
        var data = {on: {}, vars: {}, position: {}, open: open};

        all("[type='checkbox']").forEach(function (input) {
            data.on[input.name] = input.checked;
        });

        // There is no list on a site without pages
        data.on.statement_page = !!field("statement_page") && field("statement_page").value !== "0";

        ["pc", "mob"].forEach(function (name) {
            data.position[name] = form.querySelector("[name='position_" + name + "']:checked").value;
        });

        // The same as wmacs_custom_colors_css() in inc/frontend.php
        all("[data-vars]").forEach(function (input) {
            if (input.value.toLowerCase() === input.getAttribute("data-default").toLowerCase()) return;

            input.getAttribute("data-vars").split(" ").forEach(function (name) {
                data.vars[name] = input.value;
            });

            if (input.name === "popup_color") data.vars["--wmacs-tile"] = "color-mix(in srgb,var(--wmacs-bg) 94%,var(--wmacs-text))";
        });

        // "*": a sandboxed frame has no origin of its own. There is nothing private in the message
        if (ready) frame.contentWindow.postMessage({wmacs: data}, "*");

        say(hiddenNote, data.on["show_for_" + device] ? "" : hiddenNote.getAttribute("data-text"));
    }

    // What was changed has to be visible: the button is best seen without the panel over it
    function changed(name) {
        var place = /^(?:position|show_for)_(pc|mob)$/.exec(name);

        if (place) setDevice(place[1]);

        check();
        markTemplate();
        say(unsaved, values() === saved ? "" : unsaved.getAttribute("data-text"));
        send(!(place || name === "button_color" || name === "icon_color"));
    }

    form.addEventListener("input", function (e) {
        changed(e.target.name);
    });

    all(".wmacs-devices button").forEach(function (button) {
        button.addEventListener("click", function () {
            setDevice(button.getAttribute("data-device"));
            send();
        });
    });

    frame.addEventListener("load", function () {
        ready = true;
        send(true);
    });

    preview.hidden = false;
    resize();
    window.addEventListener("resize", resize);
    // WordPress and other plugins move their notices above the form
    window.addEventListener("load", resize);
    // The menu of wp-admin can be folded without a resize of the window
    if (window.ResizeObserver) new ResizeObserver(resize).observe(preview);

    frame.srcdoc = frame.getAttribute("data-html");

    check();
    markTemplate();
})();
