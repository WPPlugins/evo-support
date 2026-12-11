/*! Evo Support, the help center, readable. Built with esbuild from the TypeScript of the plugin, each part under a line naming the file it comes from. Sites load the minified copy beside it, help.min.js. */

// ── packages/widget/src/help/centre.ts
import { store, getContext, getElement } from "@wordpress/interactivity";
var TYPING = 120;
var SETTLED = 1500;
var bubble = () => {
  var _a;
  return (_a = window.evoSupportBubble) != null ? _a : null;
};
function routeUrl(base, path) {
  return base.includes("?") ? base + path.replace("?", "&") : base + path;
}
function request(path, body) {
  return fetch(routeUrl(state.rest, path), {
    method: body === void 0 ? "GET" : "POST",
    headers: body === void 0 ? { Accept: "application/json" } : { Accept: "application/json", "Content-Type": "application/json" },
    body: body === void 0 ? void 0 : JSON.stringify(body),
    credentials: "same-origin",
    keepalive: body !== void 0
  }).then((response) => response.ok ? response.json() : Promise.reject(new Error(String(response.status))));
}
function openChat(context) {
  var _a;
  void ((_a = bubble()) == null ? void 0 : _a.open(context));
}
var runs = new WeakMap();
var rootOf = (element) => {
  var _a;
  return (_a = element.closest(".lsh")) != null ? _a : element;
};
function runOf(element) {
  const root = rootOf(element);
  let run = runs.get(root);
  if (!run) {
    run = { typing: 0, settled: 0, asked: 0, counted: new Set() };
    runs.set(root, run);
  }
  return run;
}
function here(context) {
  return context.view === "article" && context.article > 0 ? { help: { article: context.article, title: context.title, url: pageUrl(context), place: "centre" } } : { help: { from: "help" } };
}
var pageUrl = (context) => context.url || window.location.href.split("#")[0];
var close = (context) => {
  context.open = false;
  mark(context, -1, false);
};
function mark(context, index, wrap = true) {
  const total = context.results.length + (context.canAsk ? 1 : 0);
  const active = total === 0 || !wrap && index < 0 ? -1 : (index + total) % total;
  context.active = active;
  context.results.forEach((row, i) => {
    row.selected = i === active;
  });
  context.askSelected = context.canAsk && active === context.results.length;
  context.activeId = active < 0 ? null : active < context.results.length ? context.results[active].domId : "bsph-result-ask";
}
function draw(context, query, found) {
  context.results = found.slice(0, 5).map((article, i) => {
    var _a;
    return {
      id: article.id,
      domId: "bsph-result-" + i,
      title: article.title,
      line: [(_a = article.category) == null ? void 0 : _a.name, article.snippet].filter(Boolean).join(" · "),
      url: article.url,
      selected: false
    };
  });
  context.none = found.length === 0;
  context.canAsk = context.chatOn;
  context.askTitle = state.words.ask.replace("%s", query);
  context.open = true;
  mark(context, -1, false);
}
function step(context, name) {
  context.stepAsk = name === "ask";
  context.stepMissing = name === "missing";
  context.stepYes = name === "yes";
  context.stepSent = name === "sent";
}
var where = (context) => ({ place: "centre", page_url: pageUrl(context), page_title: context.title, page_type: "article" });
var { state } = store("evo-support/help", {
  actions: {
    type(event) {
      var _a;
      const context = getContext();
      const input = event.target;
      const run = runOf(input);
      const query = input.value;
      context.query = query;
      const trimmed = query.trim();
      window.clearTimeout(run.typing);
      window.clearTimeout(run.settled);
      if (!trimmed) {
        run.asked++;
        close(context);
        return;
      }
      const asked = ++run.asked;
      const term = Number((_a = input.closest("form")) == null ? void 0 : _a.getAttribute("data-lsh-term")) || 0;
      run.typing = window.setTimeout(() => {
        request("help/search?limit=5" + (context.base ? "&base=" + context.base : "") + "&q=" + encodeURIComponent(trimmed)).then((answer) => {
          if (asked !== run.asked) return;
          draw(context, query, answer.articles);
          if (answer.articles.length === 0 && !run.counted.has(trimmed.toLowerCase())) {
            run.settled = window.setTimeout(() => {
              run.counted.add(trimmed.toLowerCase());
              void request("help/searches", { query: trimmed, place: "centre", term }).catch(() => void 0);
            }, SETTLED);
          }
        }).catch(() => void 0);
      }, TYPING);
    },
    key(event) {
      var _a;
      const context = getContext();
      const input = event.target;
      if (!context.open) {
        if (event.key === "ArrowDown" && input.value.trim()) {
          context.open = true;
          mark(context, 0);
          event.preventDefault();
        }
        return;
      }
      if (event.key === "ArrowDown" || event.key === "ArrowUp") {
        event.preventDefault();
        mark(context, context.active + (event.key === "ArrowDown" ? 1 : -1));
        window.setTimeout(() => {
          var _a2, _b;
          return (_b = (_a2 = rootOf(input).querySelector('.bsph-results [aria-selected="true"]')) == null ? void 0 : _a2.scrollIntoView) == null ? void 0 : _b.call(_a2, { block: "nearest" });
        }, 0);
      } else if (event.key === "Escape") {
        event.preventDefault();
        close(context);
      } else if (event.key === "Enter" && context.active >= 0) {
        event.preventDefault();
        (_a = rootOf(input).querySelectorAll('.bsph-results [role="option"]:not([hidden])')[context.active]) == null ? void 0 : _a.click();
      }
    },
    focus(event) {
      const context = getContext();
      if (event.target.value.trim() && (context.results.length > 0 || context.none || context.canAsk)) {
        context.open = true;
      }
    },
    outside(event) {
      var _a;
      const form = (_a = getElement().ref) == null ? void 0 : _a.querySelector("form.bsph-search");
      if (form && !form.contains(event.target)) close(getContext());
    },
    ask(event) {
      var _a;
      const context = getContext();
      const input = (_a = event.currentTarget.closest("form")) == null ? void 0 : _a.querySelector('input[type="search"]');
      const trimmed = (context.query || (input == null ? void 0 : input.value) || "").trim();
      context.query = "";
      if (input) input.value = "";
      close(context);
      openChat({ help: { query: trimmed } });
    },
    chatArticle() {
      openChat(here(getContext()));
    },
    chatHelp() {
      openChat({ help: { from: "help" } });
    },
    vote(event) {
      const context = getContext();
      const button = event.currentTarget;
      const vote = button.getAttribute("data-lsh-vote") === "no" ? "no" : "yes";
      void request(`help/articles/${context.article}/vote`, { vote, ...where(context) }).catch(() => void 0);
      step(context, vote === "no" ? "missing" : "yes");
      if (vote === "no") {
        const box = rootOf(button);
        window.setTimeout(() => {
          var _a;
          return (_a = box.querySelector(".bsph-missing textarea")) == null ? void 0 : _a.focus();
        }, 0);
      }
    },
    missing(event) {
      var _a, _b;
      event.preventDefault();
      const context = getContext();
      const text = (_b = (_a = event.currentTarget.querySelector("textarea")) == null ? void 0 : _a.value.trim()) != null ? _b : "";
      if (!text) {
        step(context, "sent");
        return;
      }
      context.sending = true;
      context.error = false;
      request(`help/articles/${context.article}/missing`, { text, ...where(context) }).then(() => step(context, "sent")).catch(() => {
        context.error = true;
      }).finally(() => {
        context.sending = false;
      });
    }
  },
  callbacks: {
    init() {
      var _a, _b;
      const context = getContext();
      const chat = context.chat && bubble() !== null;
      context.chatOn = chat;
      if (chat) {
        (_b = (_a = bubble()) == null ? void 0 : _a.context) == null ? void 0 : _b.call(_a, here(context));
      }
      if (context.view === "article" && context.article > 0) {
        context.ready = true;
        void request(`help/articles/${context.article}/view`, {}).catch(() => void 0);
      }
      const root = getElement().ref;
      return () => {
        var _a2, _b2;
        const run = root ? runs.get(root) : void 0;
        if (run) {
          run.asked++;
          window.clearTimeout(run.typing);
          window.clearTimeout(run.settled);
        }
        if (chat) {
          (_b2 = (_a2 = bubble()) == null ? void 0 : _a2.context) == null ? void 0 : _b2.call(_a2, null);
        }
      };
    }
  }
});
export {
  SETTLED,
  TYPING,
  openChat,
  routeUrl,
  state
};
