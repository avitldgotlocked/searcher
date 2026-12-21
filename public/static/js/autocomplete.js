(() => {
    const MIN_CHARS = 1;
    const DEBOUNCE_MS = 180;
    const SVG_NS = "http://www.w3.org/2000/svg";

    const searchIcon = () => {
        const svg = document.createElementNS(SVG_NS, "svg");
        svg.setAttribute("class", "icon");
        svg.setAttribute("viewBox", "0 0 24 24");
        svg.setAttribute("fill", "none");
        svg.setAttribute("stroke", "currentColor");
        svg.setAttribute("stroke-width", "2");
        svg.setAttribute("stroke-linecap", "round");
        svg.setAttribute("stroke-linejoin", "round");
        svg.setAttribute("aria-hidden", "true");
        const circle = document.createElementNS(SVG_NS, "circle");
        circle.setAttribute("cx", "11");
        circle.setAttribute("cy", "11");
        circle.setAttribute("r", "8");
        const path = document.createElementNS(SVG_NS, "path");
        path.setAttribute("d", "m21 21-4.35-4.35");
        svg.append(circle, path);
        return svg;
    };

    document.querySelectorAll("form.search-form").forEach((form) => {
        const input = form.querySelector('input[name="q"]');
        const list = form.querySelector(".suggest-list");
        if (!(input instanceof HTMLInputElement) || !(list instanceof HTMLElement)) {
            return;
        }

        let timer = 0;
        let controller = null;
        let items = [];
        let active = -1;
        let lastQuery = "";

        const hide = () => {
            list.hidden = true;
            list.replaceChildren();
            items = [];
            active = -1;
            input.setAttribute("aria-expanded", "false");
            input.removeAttribute("aria-activedescendant");
        };

        const highlight = (index) => {
            const options = list.querySelectorAll("[role='option']");
            options.forEach((option, i) => {
                option.classList.toggle("is-active", i === index);
                if (i === index) {
                    input.setAttribute("aria-activedescendant", option.id);
                }
            });
            active = index;
        };

        const apply = (value, submit) => {
            input.value = value;
            hide();
            if (submit) {
                form.requestSubmit();
            }
        };

        const render = (suggestions) => {
            items = suggestions;
            list.replaceChildren();
            if (suggestions.length === 0) {
                hide();
                return;
            }

            suggestions.forEach((suggestion, index) => {
                if (typeof suggestion !== 'string' || suggestion.trim() === '') {
                    return;
                }
                const item = document.createElement("li");
                item.id = "suggest-item-" + index;
                item.setAttribute("role", "option");
                item.appendChild(searchIcon());
                const typed = input.value.trim();
                const text = document.createElement("span");
                if (typed !== "" && suggestion.toLowerCase().startsWith(typed.toLowerCase())) {
                    text.append(suggestion.slice(0, typed.length));
                    const rest = document.createElement("strong");
                    rest.textContent = suggestion.slice(typed.length);
                    text.appendChild(rest);
                } else {
                    text.textContent = suggestion;
                }
                item.appendChild(text);
                item.addEventListener("mousedown", (event) => {
                    event.preventDefault();
                    apply(suggestion, true);
                });
                list.appendChild(item);
            });

            list.hidden = false;
            input.setAttribute("aria-expanded", "true");
            highlight(-1);
        };

        const fetchSuggestions = async (value) => {
            if (controller) {
                controller.abort();
            }
            controller = new AbortController();
            try {
                const response = await fetch("/suggest.php?q=" + encodeURIComponent(value), {
                    signal: controller.signal,
                    headers: { Accept: "application/json" },
                });
                if (!response.ok) {
                    hide();
                    return;
                }
                const data = await response.json();
                if (input.value.trim() !== value) {
                    return;
                }
                const suggestions = Array.isArray(data) && Array.isArray(data[1]) ? data[1] : [];
                render(suggestions.filter((item) => typeof item === "string" && item.trim() !== ""));
            } catch (error) {
                if (error && error.name === "AbortError") {
                    return;
                }
                hide();
            }
        };

        const schedule = () => {
            const value = input.value.trim();
            if (value.length < MIN_CHARS) {
                lastQuery = "";
                hide();
                return;
            }
            if (value === lastQuery) {
                return;
            }
            lastQuery = value;
            window.clearTimeout(timer);
            timer = window.setTimeout(() => {
                fetchSuggestions(value);
            }, DEBOUNCE_MS);
        };

        input.addEventListener("input", schedule);
        input.addEventListener("focus", () => {
            if (items.length > 0) {
                list.hidden = false;
                input.setAttribute("aria-expanded", "true");
            } else {
                schedule();
            }
        });
        input.addEventListener("keydown", (event) => {
            if (list.hidden || items.length === 0) {
                if (event.key === "Escape") {
                    hide();
                }
                return;
            }
            if (event.key === "ArrowDown") {
                event.preventDefault();
                highlight(active < items.length - 1 ? active + 1 : 0);
            } else if (event.key === "ArrowUp") {
                event.preventDefault();
                highlight(active > 0 ? active - 1 : items.length - 1);
            } else if (event.key === "Enter" && active >= 0) {
                event.preventDefault();
                apply(items[active], true);
            } else if (event.key === "Escape") {
                event.preventDefault();
                hide();
            }
        });
        input.addEventListener("blur", () => {
            window.setTimeout(hide, 120);
        });
    });
})();
