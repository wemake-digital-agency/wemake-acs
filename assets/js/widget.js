/* Wemake Accessibility - front end. No libraries. */
(function () {
    "use strict";

    var PREFIX = "wm-plg-acs-",
        STORE = "wmacs",
        SIZE = "data-wmacs-size",
        STEP = 20,
        MAX = 200,
        // Only one mode of a group can be on
        GROUPS = [["contrast", "contrast-negative", "contrast-light"], ["cursor-w", "cursor-b"]],
        // These change the text, so enlarged text is measured again after them
        TEXT = ["zoomIn", "zoomOut", "clear", "fonts", "spacing"];

    var html = document.documentElement,
        root, opener, panel,
        state = {on: [], zoom: 100},
        held = [],
        userVideos = [],
        lastUserAction = 0,
        watching = false,
        measureStyle,
        motionTimer, videoTimer;

    // ---------- Saved choice ----------

    function load() {
        try {
            var saved = JSON.parse(localStorage.getItem(STORE) || "{}");

            if (Array.isArray(saved.on)) {
                state.on = saved.on.filter(function (action) {
                    return !!root.querySelector(".wm-plg-acs-link-item[data-wmacs-action='" + String(action).replace(/[^a-z-]/g, "") + "']");
                });
            }

            if (saved.zoom > 100 && saved.zoom <= MAX && root.querySelector("[data-wmacs-action='zoomIn'], [data-wmacs-action='zoomOut']")) {
                state.zoom = Math.round(saved.zoom / STEP) * STEP;
            }
        } catch (e) {
            // The storage is blocked: the choice lasts until the page is closed
        }
    }

    function save() {
        try {
            if (state.on.length || state.zoom > 100) {
                localStorage.setItem(STORE, JSON.stringify(state));
            } else {
                localStorage.removeItem(STORE);
            }
        } catch (e) {
        }
    }

    // ---------- Text size ----------

    function ownText(el) {
        for (var node = el.firstChild; node; node = node.nextSibling) {
            if (node.nodeType === 3 && node.nodeValue.trim()) return true;
        }
        return false;
    }

    // The original inline sizes are kept on the element: carousels copy their slides, and a copy has to know
    // that its text is already enlarged
    function restoreSize(el) {
        var was = el.getAttribute(SIZE).split("|");

        el.style.setProperty("font-size", was[0], was[1]);
        el.style.setProperty("line-height", was[2], was[3]);
        el.removeAttribute(SIZE);
        if (!el.getAttribute("style")) el.removeAttribute("style");
    }

    // Every element with its own text is measured at the original size first and enlarged after that,
    // so sizes set in em are not enlarged twice. Without transitions: a theme that changes sizes smoothly would
    // give a size from the middle of the change, and the text would grow with every click, also on "minus"
    function zoom() {
        var changed = Array.prototype.slice.call(document.querySelectorAll("[" + SIZE + "]"));

        if (!measureStyle) {
            measureStyle = document.createElement("style");
            measureStyle.textContent = ["", "::before", "::after"].map(function (part) {
                return "html.wmacs-measure body *:not(#wemake-plg-acs-frontend *)" + part;
            }).join(",") + "{transition:none!important}";
            document.head.appendChild(measureStyle);
        }

        html.classList.add("wmacs-measure");
        changed.forEach(restoreSize);
        if (state.zoom > 100) changed = changed.concat(enlarge());

        // Reading a size applies it before transitions are back, also in parts of the page that are not drawn yet
        changed.forEach(function (el) {
            return getComputedStyle(el).fontSize;
        });

        html.classList.remove("wmacs-measure");
    }

    function enlarge() {
        var scale = state.zoom / 100,
            found = [];

        document.body.querySelectorAll("*:not(script):not(style):not(noscript)").forEach(function (el) {
            if (root.contains(el) || el.closest("svg") || !(ownText(el) || /^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName))) return;

            var css = getComputedStyle(el),
                size = parseFloat(css.fontSize),
                line = parseFloat(css.lineHeight);

            if (size) found.push({el: el, size: size * scale, line: line ? line / size : 0});
        });

        return found.map(function (item) {
            var style = item.el.style;

            item.el.setAttribute(SIZE, ["font-size", "line-height"].map(function (name) {
                return style.getPropertyValue(name) + "|" + style.getPropertyPriority(name);
            }).join("|"));

            style.setProperty("font-size", item.size.toFixed(2) + "px", "important");
            if (item.line) style.setProperty("line-height", item.line.toFixed(3), "important");

            return item.el;
        });
    }

    // Text that the page adds later (a mini cart, "load more", a popup) gets the same size and colors.
    // Short texts are skipped: a countdown changes every second.
    // Starts with the first tool: a visitor who doesn't use the panel has no observer on the page
    function watchContent() {
        var timer, last = 0;

        if (watching || !window.MutationObserver || !(state.on.length || state.zoom > 100)) return;

        watching = true;

        function isNew(node) {
            if (node.nodeType !== 1 || root.contains(node)) return false;
            if (state.zoom === 100 && (node.hasAttribute(SIZE) || node.querySelector("[" + SIZE + "]"))) return true;

            return (state.zoom > 100 || GROUPS[0].some(isOn)) && (node.textContent.trim().length > 20 || !!node.querySelector("img"));
        }

        new MutationObserver(function (records) {
            if (timer || !records.some(function (record) {
                return Array.prototype.some.call(record.addedNodes, isNew);
            })) return;

            timer = window.setTimeout(function () {
                timer = 0;
                last = Date.now();
                markBlank();
                zoom();
            }, state.zoom > 100 && Date.now() - last < 3000 ? 3000 : 400);
        }).observe(document.body, {childList: true, subtree: true});
    }

    // ---------- Stop animations: CSS animations are stopped by the styles, the rest here ----------

    function hold(el, stop, resume) {
        stop();

        if (held.some(function (item) { return item.el === el; })) return;

        held.push({el: el, resume: resume});
    }

    function stopMotion() {
        var $ = window.jQuery;

        document.querySelectorAll("video").forEach(function (video) {
            // Only videos that play by themselves, not one that the visitor started
            if (video.paused || !(video.autoplay || video.loop || video.muted) || userVideos.indexOf(video) >= 0) return;

            hold(video, function () {
                video.pause();
            }, function () {
                var playing = video.play();
                if (playing) playing.catch(function () {});
            });
        });

        document.querySelectorAll("marquee").forEach(function (el) {
            if (el.stop) hold(el, function () { el.stop(); }, function () { el.start(); });
        });

        document.querySelectorAll(".swiper, .swiper-container").forEach(function (el) {
            var auto = el.swiper && el.swiper.autoplay;

            if (auto && auto.running) hold(el, function () { auto.stop(); }, function () { auto.start(); });
        });

        document.querySelectorAll(".slick-initialized").forEach(function (el) {
            var slick = el.slick;

            if (slick && slick.options.autoplay && !slick.paused) hold(el, function () { slick.slickPause(); }, function () { slick.slickPlay(); });
        });

        if (!$ || !$.fn) return;

        document.querySelectorAll(".owl-loaded").forEach(function (el) {
            var owl = $(el).data("owl.carousel");

            if (owl && owl.settings && owl.settings.autoplay) {
                hold(el, function () { $(el).trigger("stop.owl.autoplay"); }, function () { $(el).trigger("play.owl.autoplay"); });
            }
        });

        document.querySelectorAll(".flexslider").forEach(function (el) {
            var flex = $(el).data("flexslider");

            if (flex && flex.playing) hold(el, function () { flex.pause(); }, function () { flex.play(); });
        });
    }

    // Again every second: carousels start late, or start again after a resize
    function motion() {
        window.clearInterval(motionTimer);

        if (isOn("motion")) {
            stopMotion();
            motionTimer = window.setInterval(stopMotion, 1000);
        } else {
            held.forEach(function (item) {
                try {
                    item.resume();
                } catch (e) {
                    // The page removed the carousel in the meantime
                }
            });
            held = [];
        }
    }

    function watchVideos() {
        ["pointerdown", "keydown"].forEach(function (type) {
            document.addEventListener(type, function (e) {
                if (!root.contains(e.target)) lastUserAction = Date.now();
            }, true);
        });

        document.addEventListener("play", function (e) {
            if (Date.now() - lastUserAction < 1000) {
                if (userVideos.indexOf(e.target) < 0) userVideos.push(e.target);
            } else if (isOn("motion")) {
                // Not at once: a theme can start its video again after every pause
                window.clearTimeout(videoTimer);
                videoTimer = window.setTimeout(stopMotion, 300);
            }
        }, true);
    }

    // ---------- Styles of the modes ----------

    // They are not on the page until they are needed (see modes.css). A visitor with a saved choice gets them from the
    // script in <head>. Nothing waits for them: the text is only measured again, because some modes change its lines
    function loadModes() {
        var link = document.getElementById("wmacs-modes");

        if (!link) {
            link = document.createElement("link");
            link.id = "wmacs-modes";
            link.rel = "stylesheet";
            link.href = root.getAttribute("data-wmacs-modes");
            document.head.appendChild(link);
        }

        if (link.sheet || link.wmacsWaits) return;

        link.wmacsWaits = true;
        link.addEventListener("load", function () {
            if (state.zoom > 100) zoom();
            if (state.on.length) pageChanged();
        });
    }

    // ---------- Applying the choice ----------

    // A thin short line with its own color: the bars of a menu button (upright ones can be turned by the theme)
    function isBar(css, width, height) {
        var thin = Math.min(width, height), length = Math.max(width, height);

        return thin >= 1 && thin <= 6 && length >= 10 && length <= 60 && !/^rgba\(.*, 0\)$|^transparent$/.test(css.backgroundColor);
    }

    // Small boxes without text: bars get the color of links, icons that are background pictures get an outline
    function markSmall(el) {
        if (el.hasAttribute("data-wmacs-bar") || !el.offsetWidth || el.offsetWidth > 60 || el.offsetHeight > 60) return;

        var picture = /url\(/.test(getComputedStyle(el).backgroundImage);

        var bars = ["before", "after"].filter(function (name) {
            var css = getComputedStyle(el, "::" + name);

            if (css.content !== "none" && /url\(/.test(css.content + css.backgroundImage)) picture = true;

            return css.content !== "none" && isBar(css, parseFloat(css.width), parseFloat(css.height));
        });

        if (isBar(getComputedStyle(el), el.offsetWidth, el.offsetHeight)) bars.push("self");
        if (picture) bars.push("icon");
        if (bars.length) el.setAttribute("data-wmacs-bar", bars.join(" "));
    }

    // Boxes without content: pictures and overlays that must not get the plain background of a contrast mode
    function markBlank() {
        if (!GROUPS[0].some(isOn)) return;

        document.body.querySelectorAll("div, span, a, i, li, button, section, figure").forEach(function (el) {
            // A box without text that lies over a picture (a banner link) would hide the picture
            if (!el.textContent.trim() && (!el.firstElementChild || getComputedStyle(el).position === "absolute")) {
                el.setAttribute("data-wmacs-blank", "");
                markSmall(el);
            } else if (el.hasAttribute("data-wmacs-blank")) {
                el.removeAttribute("data-wmacs-blank");
            }
        });

        // Links and buttons whose background is drawn by ::before or ::after: only wide ones, a small one is an icon
        document.body.querySelectorAll("a, button, [role='button']").forEach(function (el) {
            if (root.contains(el) || el.hasAttribute("data-wmacs-plain") || !el.textContent.trim()) return;

            var plain = ["before", "after"].filter(function (name) {
                var css = getComputedStyle(el, "::" + name);

                return css.position === "absolute" && el.offsetWidth &&
                    parseFloat(css.width) > el.offsetWidth * 0.6 && parseFloat(css.height) > el.offsetHeight * 0.6;
            });

            if (plain.length) el.setAttribute("data-wmacs-plain", plain.join(" "));
        });
    }

    function isOn(action) {
        return state.on.indexOf(action) >= 0;
    }

    // The classes are on <html>. Before version 1.64 they were on <body>: styles of an old version left in a cache
    // must not work together with the new ones
    function showModes() {
        markBlank();

        root.querySelectorAll(".wm-plg-acs-link-item").forEach(function (button) {
            var action = button.getAttribute("data-wmacs-action"),
                on = isOn(action);

            button.setAttribute("aria-pressed", on ? "true" : "false");
            html.classList.toggle(PREFIX + action, on);
        });
    }

    function showZoom() {
        var value = root.querySelector(".wm-plg-acs-zoom-value"),
            less = root.querySelector("[data-wmacs-action='zoomOut']"),
            more = root.querySelector("[data-wmacs-action='zoomIn']");

        if (value && value.textContent !== state.zoom + "%") value.textContent = state.zoom + "%";
        if (less) less.setAttribute("aria-disabled", state.zoom <= 100 ? "true" : "false");
        if (more) more.setAttribute("aria-disabled", state.zoom >= MAX ? "true" : "false");
    }

    // Carousels and other scripts of the page measure themselves again
    function pageChanged() {
        window.setTimeout(function () {
            window.dispatchEvent(new Event("resize"));
        }, 300);
    }

    function run(action) {
        if (action === "clear") {
            state = {on: [], zoom: 100};
        } else if (action === "zoomIn" || action === "zoomOut") {
            var size = Math.min(MAX, Math.max(100, state.zoom + (action === "zoomIn" ? STEP : -STEP)));

            if (size === state.zoom) return;

            state.zoom = size;
        } else if (isOn(action)) {
            state.on.splice(state.on.indexOf(action), 1);
        } else {
            GROUPS.forEach(function (group) {
                if (group.indexOf(action) < 0) return;

                state.on = state.on.filter(function (other) {
                    return group.indexOf(other) < 0;
                });
            });

            state.on.push(action);
        }

        loadModes();
        watchContent();
        showModes();
        showZoom();
        if (TEXT.indexOf(action) >= 0) zoom();
        motion();
        save();
        pageChanged();
    }

    // ---------- Panel ----------

    function isOpen() {
        return root.classList.contains(PREFIX + "open");
    }

    function open() {
        root.classList.add(PREFIX + "open");
        opener.setAttribute("aria-expanded", "true");
        panel.focus({preventScroll: true});
        loadModes();
    }

    function close(returnFocus) {
        if (!isOpen()) return;

        root.classList.remove(PREFIX + "open");
        opener.setAttribute("aria-expanded", "false");
        if (returnFocus) opener.focus({preventScroll: true});
    }

    function bind() {
        opener.addEventListener("click", function () {
            if (isOpen()) {
                close(true);
            } else {
                open();
            }
        });

        root.querySelector(".wm-plg-acs-close").addEventListener("click", function () {
            close(true);
        });

        panel.addEventListener("click", function (e) {
            var button = e.target.closest("[data-wmacs-action]");

            if (button) run(button.getAttribute("data-wmacs-action"));
        });

        root.addEventListener("keydown", function (e) {
            if (e.key === "Escape" && isOpen()) {
                e.stopPropagation();
                close(true);
            }
        });

        // Tab past the last control, or a click next to the panel, closes it
        root.addEventListener("focusout", function (e) {
            if (e.relatedTarget && !root.contains(e.relatedTarget)) close(false);
        });

        // Not "click": Safari on iPhone doesn't send it for plain parts of the page. And not a click made by a
        // script: some themes "click" their own elements to close menus on every click
        document.addEventListener("pointerup", function (e) {
            if (e.isTrusted && !root.contains(e.target)) close(false);
        });

        // A new breakpoint of the theme has its own text sizes
        var width = window.innerWidth,
            timer;

        window.addEventListener("resize", function () {
            if (state.zoom === 100 || window.innerWidth === width) return;

            width = window.innerWidth;
            window.clearTimeout(timer);
            timer = window.setTimeout(zoom, 250);
        });
    }

    // ---------- Page ----------

    // The visible focus frame is for people who use the keyboard
    document.addEventListener("keydown", function (e) {
        if (e.key === "Tab") html.classList.add("wmacs-tab");
    });

    document.addEventListener("mousedown", function () {
        html.classList.remove("wmacs-tab");
    });

    // Carousels: the copies of slides that Owl Carousel and bxSlider add for an endless loop repeat the
    // same links, so only the original slides stay in the Tab order
    function skipSlideCopies() {
        document.querySelectorAll(".owl-item.cloned a, .bx-clone a").forEach(function (link) {
            link.setAttribute("tabindex", "-1");
        });
    }

    function start() {
        root = document.getElementById("wemake-plg-acs-frontend");

        skipSlideCopies();
        window.addEventListener("load", skipSlideCopies);

        if (!root) return;

        opener = root.querySelector(".wm-plg-acs-button");
        panel = root.querySelector(".wm-plg-acs-overlay");

        // Page cached before the update: its HTML is for the previous version
        if (!opener || !panel || !root.querySelector(".wm-plg-acs-close")) return;

        // The widget is hidden on this kind of device: no modes either, there would be no way to turn them off
        if (getComputedStyle(root).display === "none") return dropModes();

        load();
        bind();
        watchVideos();

        dropModes();
        showZoom();

        if (!state.on.length && state.zoom === 100) return;

        loadModes();
        watchContent();
        showModes();
        motion();

        if (state.zoom > 100) {
            zoom();
            pageChanged();
        }
    }

    // Modes set in <head> are checked again: a tool can be switched off in the settings since the last visit
    function dropModes() {
        Array.prototype.slice.call(html.classList).forEach(function (name) {
            if (name.indexOf(PREFIX) === 0) html.classList.remove(name);
        });
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", start);
    } else {
        start();
    }
})();
