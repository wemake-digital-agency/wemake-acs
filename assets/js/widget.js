/* Wemake Accessibility - front end. No libraries. */
(function () {
    "use strict";

    var PREFIX = "wm-plg-acs-",
        STORE = "wmacs",
        SIZE = "data-wmacs-size",
        // One click on "plus" or "minus", and one step of the slider
        STEP = 5,
        MAX = 200,
        // On a page with more elements the panel answers first and the text follows
        MANY = 1000,
        // Only one mode of a group can be on
        GROUPS = [["contrast", "contrast-negative", "contrast-light"], ["cursor-w", "cursor-b"]],
        // These change the text, so enlarged text is measured again after them
        TEXT = ["zoomIn", "zoomOut", "zoomTo", "clear", "fonts", "spacing"];

    var html = document.documentElement,
        root, opener, panel, slider,
        state = {on: [], zoom: 100},
        held = [],
        userVideos = [],
        selfVideos = [],
        lastClick = null,
        stopping = false,
        watching = false,
        measureStyle,
        restored = [],
        waiting = null,
        settleTimer, changeTimer, resizeTimer,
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

    // The original inline sizes and the measured size are kept on the element: carousels copy their slides, and a copy has to know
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
    // give a size from the middle of the change, and the text would grow with every click, also on "minus".
    // sameText: the text was measured before and nothing changed it since, only the scale is new
    function zoom(sameText) {
        var marked = document.querySelectorAll("[" + SIZE + "]");

        if (!measureStyle) {
            measureStyle = document.createElement("style");
            measureStyle.textContent = "html.wmacs-measure body *,html.wmacs-measure body *::before,html.wmacs-measure body *::after{transition:none!important}";
            document.head.appendChild(measureStyle);
        }

        html.classList.add("wmacs-measure");

        if (sameText && marked.length && state.zoom > 100) {
            marked.forEach(resize);
        } else {
            marked.forEach(function (el) {
                restoreSize(el);
                restored.push(el);
            });

            if (state.zoom > 100) enlarge();
        }

        // Transitions come back after the new sizes are on the screen: every change of this class is one more
        // calculation of all styles, and the visitor doesn't have to wait for it
        window.clearTimeout(settleTimer);
        settleTimer = window.setTimeout(settle, 60);
    }

    // Reading a size applies it before transitions are back, also in parts of the page that are not drawn yet
    function settle() {
        restored.concat(Array.prototype.slice.call(document.querySelectorAll("[" + SIZE + "]"))).forEach(function (el) {
            return getComputedStyle(el).fontSize;
        });

        restored = [];
        html.classList.remove("wmacs-measure");
    }

    function resize(el) {
        el.style.setProperty("font-size", (el.getAttribute(SIZE).split("|")[4] * state.zoom / 100).toFixed(2) + "px", "important");
    }

    function enlarge() {
        var found = [];

        document.body.querySelectorAll("*:not(script):not(style):not(noscript)").forEach(function (el) {
            if (!(ownText(el) || /^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName)) || root.contains(el) || el.closest("svg")) return;

            var css = getComputedStyle(el),
                size = parseFloat(css.fontSize),
                line = parseFloat(css.lineHeight);

            if (size) found.push({el: el, size: size, line: line ? line / size : 0});
        });

        found.forEach(function (item) {
            var style = item.el.style;

            item.el.setAttribute(SIZE, ["font-size", "line-height"].map(function (name) {
                return style.getPropertyValue(name) + "|" + style.getPropertyPriority(name);
            }).concat(item.size).join("|"));

            resize(item.el);
            if (item.line) style.setProperty("line-height", item.line.toFixed(3), "important");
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
        var $ = window.jQuery,
            lottie = window.lottie || window.bodymovin;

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

        // Only endless ones. One that plays once ends by itself, and a page can wait for its end (a loading screen)
        if (lottie && lottie.getRegisteredAnimations) {
            lottie.getRegisteredAnimations().forEach(function (film) {
                if (film.loop === true && !film.isPaused) hold(film, function () { film.pause(); }, function () { film.play(); });
            });
        }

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
            // "Stop" is for everything that moves now. Only what the visitor starts after it goes on
            if (!stopping) userVideos = [];
            stopping = true;
            stopMotion();
            motionTimer = window.setInterval(stopMotion, 1000);
        } else {
            stopping = false;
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

    // Did the visitor start this video? A theme starts its videos when they come into view, so a touch or a key that
    // scrolls the page says nothing: only a click does. A video that has played by itself before needs a click on it
    // or on a button over it
    function startedByVisitor(video) {
        var click = lastClick, box;

        if (!click || Date.now() - click.time > 1000) return false;
        if (click.target === video || selfVideos.indexOf(video) < 0) return true;

        box = video.getBoundingClientRect();

        return click.x >= box.left && click.x <= box.right && click.y >= box.top && click.y <= box.bottom;
    }

    function watchVideos() {
        function clicked(e) {
            var target = e.target, box;

            // Not a click that a script of the page made
            if (!e.isTrusted || !target.closest || root.contains(target)) return;

            box = target.getBoundingClientRect();
            // A click from the keyboard has no place on the screen
            lastClick = {
                time: Date.now(),
                target: target,
                x: e.detail ? e.clientX : box.left + box.width / 2,
                y: e.detail ? e.clientY : box.top + box.height / 2
            };
        }

        document.addEventListener("click", clicked, true);

        // The browser's own buttons on a video and buttons made of other tags don't always send a click
        document.addEventListener("pointerup", function (e) {
            if (e.target.tagName === "VIDEO" && e.target.controls) clicked(e);
        }, true);

        document.addEventListener("keydown", function (e) {
            if ((e.key === "Enter" || e.key === " ") && e.target.closest && e.target.closest("video, [role='button']")) clicked(e);
        }, true);

        document.querySelectorAll("video").forEach(function (video) {
            if (!video.paused || video.played.length) selfVideos.push(video);
        });

        document.addEventListener("play", function (e) {
            if (startedByVisitor(e.target)) {
                if (userVideos.indexOf(e.target) < 0) userVideos.push(e.target);
                return;
            }

            if (selfVideos.indexOf(e.target) < 0) selfVideos.push(e.target);

            if (isOn("motion")) {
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
            if (state.zoom > 100 && (isOn("fonts") || isOn("spacing"))) zoom();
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

    function showButtons() {
        root.querySelectorAll(".wm-plg-acs-link-item").forEach(function (button) {
            button.setAttribute("aria-pressed", isOn(button.getAttribute("data-wmacs-action")) ? "true" : "false");
        });
    }

    // The classes are on <html>. Before version 1.64 they were on <body>: styles of an old version left in a cache
    // must not work together with the new ones
    function showModes() {
        markBlank();

        root.querySelectorAll(".wm-plg-acs-link-item").forEach(function (button) {
            var action = button.getAttribute("data-wmacs-action");

            html.classList.toggle(PREFIX + action, isOn(action));
        });
    }

    function showZoom() {
        var value = root.querySelector(".wm-plg-acs-zoom-value"),
            less = root.querySelector("[data-wmacs-action='zoomOut']"),
            more = root.querySelector("[data-wmacs-action='zoomIn']");

        if (value && value.textContent !== state.zoom + "%") {
            // A screen reader reads the slider itself
            value.setAttribute("aria-live", slider && document.activeElement === slider ? "off" : "polite");
            value.textContent = state.zoom + "%";
        }

        if (slider) {
            slider.value = state.zoom;
            slider.setAttribute("aria-valuetext", state.zoom + "%");
            slider.style.setProperty("--wmacs-level", (state.zoom - 100) / (MAX - 100));
        }

        if (less) less.setAttribute("aria-disabled", state.zoom <= 100 ? "true" : "false");
        if (more) more.setAttribute("aria-disabled", state.zoom >= MAX ? "true" : "false");
    }

    // Carousels and other scripts of the page measure themselves again
    function pageChanged() {
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(function () {
            window.dispatchEvent(new Event("resize"));
        }, 300);
    }

    // size: only for "zoomTo" (the slider)
    function run(action, size) {
        var enlarged = state.zoom > 100,
            scale = /^zoom/.test(action);

        if (action === "clear") {
            state = {on: [], zoom: 100};
        } else if (scale) {
            if (action !== "zoomTo") size = state.zoom + (action === "zoomIn" ? STEP : -STEP);

            size = Math.min(MAX, Math.max(100, size));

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

        showButtons();
        showZoom();
        save();
        loadModes();
        changePage(!scale, TEXT.indexOf(action) >= 0, enlarged && scale, action === "zoomTo");
    }

    // What has to be done on the page: modes - the classes of the modes, text - the text is enlarged again,
    // sameText - see zoom(). On a long page the panel is drawn first, quick clicks change the page only once,
    // and while the slider moves the text waits for a pause
    function changePage(modes, text, sameText, moving) {
        if (waiting) {
            sameText = text && waiting.text ? sameText && waiting.sameText : text ? sameText : waiting.sameText;
            modes = modes || waiting.modes;
            text = text || waiting.text;
        }

        waiting = {modes: modes, text: text, sameText: sameText};
        window.clearTimeout(changeTimer);

        if (document.getElementsByTagName("*").length < MANY) return change();

        window.requestAnimationFrame(function () {
            window.clearTimeout(changeTimer);
            changeTimer = window.setTimeout(change, moving ? 150 : 0);
        });
    }

    function change() {
        var what = waiting;

        if (!what) return;

        waiting = null;
        watchContent();
        if (what.modes) showModes();
        if (what.text) zoom(what.sameText);
        if (what.modes) motion();
        pageChanged();
    }

    // Like the brightness of a phone: the finger can start anywhere on the slider, not only on its handle.
    // Browsers do it by themselves for a mouse, Safari on iPhone doesn't do it for a finger
    function bindSlider() {
        var HANDLE = 22, finger = null;

        function follow(e) {
            var box = slider.getBoundingClientRect(),
                part = (e.clientX - box.left - HANDLE / 2) / (box.width - HANDLE);

            if (getComputedStyle(slider).direction === "rtl") part = 1 - part;

            run("zoomTo", 100 + Math.round(Math.min(1, Math.max(0, part)) * (MAX - 100) / STEP) * STEP);
        }

        slider.addEventListener("input", function () {
            if (finger === null) run("zoomTo", +slider.value);
        });

        slider.addEventListener("pointerdown", function (e) {
            if (e.pointerType === "mouse" || !e.isPrimary) return;

            finger = e.pointerId;
            slider.setPointerCapture(finger);
            follow(e);
        });

        slider.addEventListener("pointermove", function (e) {
            if (e.pointerId === finger) follow(e);
        });

        ["pointerup", "pointercancel"].forEach(function (type) {
            slider.addEventListener(type, function (e) {
                if (e.pointerId !== finger) return;

                // The browser can still send its own "input" for this touch
                window.setTimeout(function () {
                    finger = null;
                    showZoom();
                }, 50);
            });
        });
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

        if (slider) bindSlider();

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
            timer = window.setTimeout(function () {
                zoom();
            }, 250);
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
        slider = root.querySelector(".wm-plg-acs-slider");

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
        showButtons();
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
