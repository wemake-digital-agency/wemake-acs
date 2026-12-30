/* Wemake Accessibility - settings page: live preview, default colors, a warning about colors that are hard to read */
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

            if (a.type !== "color" || b.type !== "color") return;

            var l = [luminance(a.value, 1), luminance(b.value, pair[3])],
                ratio = (Math.max(l[0], l[1]) + 0.05) / (Math.min(l[0], l[1]) + 0.05);

            if (ratio >= pair[2]) return;

            lines.push(note.getAttribute("data-text")
                .replace("%1$s", a.parentNode.textContent.trim())
                .replace("%2$s", b.parentNode.textContent.trim())
                .replace("%3$s", (Math.floor(ratio * 100) / 100) + ":1")
                .replace("%4$s", pair[2] + ":1"));
        });

        say(note, lines.join(" "));
    }

    // ---------- Unsaved changes ----------

    var unsaved = form.querySelector(".wmacs-unsaved"),
        saved = values();

    function values() {
        return Array.prototype.map.call(form.elements, function (el) {
            return el.name && (el.type === "checkbox" || el.type === "radio" ? el.checked : el.value);
        }).join("|");
    }

    // ---------- Preview ----------

    var preview = wrap.querySelector(".wmacs-preview"),
        stage = preview.querySelector(".wmacs-stage"),
        frame = stage.querySelector("iframe"),
        hiddenNote = preview.querySelector(".wmacs-hidden-note"),
        // Wider than 768px, so that the widget takes its look for computers
        sizes = {pc: 800, mob: 375},
        HEIGHT = 760,
        device = "pc",
        ready = false;

    function resize() {
        var scale = stage.clientWidth / sizes.pc;

        frame.style.width = sizes[device] + "px";
        frame.style.height = HEIGHT + "px";
        frame.style.left = (stage.clientWidth - sizes[device] * scale) / 2 + "px";
        frame.style.transform = "scale(" + scale + ")";
        stage.style.height = HEIGHT * scale + "px";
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
        say(unsaved, values() === saved ? "" : unsaved.getAttribute("data-text"));
        send(!(place || name === "button_color" || name === "icon_color"));
    }

    form.addEventListener("input", function (e) {
        changed(e.target.name);
    });

    card.querySelector(".wmacs-default-colors").addEventListener("click", function () {
        all("[data-default]").forEach(function (input) {
            input.type = "color";
            input.value = input.getAttribute("data-default").toLowerCase();
        });
        changed("");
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
    // The menu of wp-admin can be folded without a resize of the window
    if (window.ResizeObserver) new ResizeObserver(resize).observe(preview);

    frame.srcdoc = frame.getAttribute("data-html");

    check();
})();
