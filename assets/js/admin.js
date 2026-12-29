/* Wemake Accessibility - settings page: default colors and a warning about colors that are hard to read */
(function () {
    "use strict";

    var card = document.querySelector(".wmacs-card-style");

    if (!card) return;

    var note = card.querySelector(".wmacs-contrast"),
        // Text needs 4.5:1 (WCAG 1.4.3). The color of the button is also behind the names of the tools that are on,
        // there it is 12% darker (--wmacs-fill in wemake-acs.css)
        pairs = [["icon_color", "button_color", 4.5, 0.88], ["text_color", "popup_color", 4.5, 1], ["link_color", "popup_color", 4.5, 1]];

    function field(name) {
        return card.querySelector("[name='" + name + "']");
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

        note.textContent = lines.join(" ");
    }

    card.addEventListener("input", check);

    card.querySelector(".wmacs-default-colors").addEventListener("click", function () {
        card.querySelectorAll("[data-default]").forEach(function (input) {
            input.type = "color";
            input.value = input.getAttribute("data-default").toLowerCase();
        });
        check();
    });

    check();
})();
