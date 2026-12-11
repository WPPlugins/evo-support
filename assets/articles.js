/*! Evo Support, the articles, readable. Built with esbuild from the TypeScript of the plugin, each part under a line naming the file it comes from. Sites load the minified copy beside it, articles.min.js. */
"use strict";
(() => {
  var __create = Object.create;
  var __defProp = Object.defineProperty;
  var __getOwnPropDesc = Object.getOwnPropertyDescriptor;
  var __getOwnPropNames = Object.getOwnPropertyNames;
  var __getProtoOf = Object.getPrototypeOf;
  var __hasOwnProp = Object.prototype.hasOwnProperty;
  var __commonJS = (cb, mod) => function __require() {
    try {
      return mod || (0, cb[__getOwnPropNames(cb)[0]])((mod = { exports: {} }).exports, mod), mod.exports;
    } catch (e) {
      throw mod = 0, e;
    }
  };
  var __copyProps = (to, from, except, desc) => {
    if (from && typeof from === "object" || typeof from === "function") {
      for (let key of __getOwnPropNames(from))
        if (!__hasOwnProp.call(to, key) && key !== except)
          __defProp(to, key, { get: () => from[key], enumerable: !(desc = __getOwnPropDesc(from, key)) || desc.enumerable });
    }
    return to;
  };
  var __toESM = (mod, isNodeMode, target) => (target = mod != null ? __create(__getProtoOf(mod)) : {}, __copyProps(
    isNodeMode || !mod || !mod.__esModule ? __defProp(target, "default", { value: mod, enumerable: true }) : target,
    mod
  ));

  // ── @wordpress/element, read from the page (made by the build)
  var require_element = __commonJS({
    "globals:@wordpress/element"(exports, module) {
      module.exports = window.wp.element;
    }
  });

  // ── @wordpress/i18n, read from the page (made by the build)
  var require_i18n = __commonJS({
    "globals:@wordpress/i18n"(exports, module) {
      module.exports = window.wp.i18n;
    }
  });

  // ── @wordplus/ui, read from the page (made by the build)
  var require_ui = __commonJS({
    "globals:@wordplus/ui"(exports, module) {
      module.exports = window.wordplusUi;
    }
  });

  // ── packages/admin/src/articles/index.tsx
  var import_element2 = __toESM(require_element(), 1);

  // ── packages/chat/src/api.ts
  var ApiError = class extends Error {
    constructor(code, message, status, data) {
      super(message);
      this.code = code;
      this.status = status;
      this.data = data;
    }
    get offline() {
      return this.status === 0;
    }
  };
  function routeUrl(base, path) {
    const route = path.replace(/^\//, "");
    return base.includes("?") ? base + route.replace("?", "&") : base + route;
  }
  function withQuery(path, query = {}) {
    const params = Object.entries(query).filter(([, value]) => value !== void 0 && value !== "").map(([key, value]) => encodeURIComponent(key) + "=" + encodeURIComponent(String(value))).join("&");
    return params ? path + (path.includes("?") ? "&" : "?") + params : path;
  }
  function sendWatched(xhr, url, headers, form, watch) {
    return new Promise((resolve, reject) => {
      var _a, _b;
      if ((_a = watch.signal) == null ? void 0 : _a.aborted) {
        reject(new DOMException("Stopped", "AbortError"));
        return;
      }
      xhr.open("POST", url);
      for (const [name, value] of Object.entries(headers)) {
        xhr.setRequestHeader(name, value);
      }
      xhr.upload.onprogress = (event) => {
        var _a2;
        if (event.lengthComputable && event.total > 0) (_a2 = watch.progress) == null ? void 0 : _a2.call(watch, event.loaded / event.total);
      };
      xhr.onload = () => {
        let data = null;
        try {
          data = JSON.parse(xhr.responseText);
        } catch {
          data = null;
        }
        resolve({ ok: xhr.status >= 200 && xhr.status < 300, status: xhr.status, data });
      };
      xhr.onerror = () => resolve({ ok: false, status: 0, data: null });
      xhr.onabort = () => reject(new DOMException("Stopped", "AbortError"));
      (_b = watch.signal) == null ? void 0 : _b.addEventListener("abort", () => xhr.abort(), { once: true });
      xhr.send(form);
    });
  }
  function createApi(options) {
    var _a, _b;
    let nonce = (_a = options.nonce) != null ? _a : "";
    const send = (_b = options.fetch) != null ? _b : ((input, init) => fetch(input, init));
    const fetched = async (method, url, headers, body) => {
      var _a2;
      let response;
      try {
        response = await send(url, { method, headers, body, credentials: "same-origin" });
      } catch (error) {
        throw new ApiError("offline", (_a2 = error == null ? void 0 : error.message) != null ? _a2 : "offline", 0);
      }
      let data = null;
      try {
        data = await response.json();
      } catch {
        data = null;
      }
      return { ok: response.ok, status: response.status, data };
    };
    const request = async (method, path, body, json, again = true, watch) => {
      var _a2;
      const headers = { Accept: "application/json", ...options.headers ? options.headers() : {} };
      if (json) {
        headers["Content-Type"] = "application/json";
      }
      if (nonce) {
        headers["X-WP-Nonce"] = nonce;
      }
      const url = routeUrl(options.base, path);
      const answer = watch && body instanceof FormData ? await sendWatched(((_a2 = options.xhr) != null ? _a2 : (() => new XMLHttpRequest()))(), url, headers, body, watch) : await fetched(method, url, headers, body);
      const data = answer.data;
      if (answer.ok) {
        return data;
      }
      if (answer.status === 0) {
        throw new ApiError("offline", "offline", 0);
      }
      const code = typeof (data == null ? void 0 : data.code) === "string" ? data.code : "http_" + answer.status;
      if (again && code === "rest_cookie_invalid_nonce" && options.nonceUrl) {
        const fresh = await send(options.nonceUrl, { credentials: "same-origin" }).then((r) => r.ok ? r.text() : "").catch(() => "");
        nonce = /^[a-f0-9]{10}$/.test(fresh.trim()) ? fresh.trim() : "";
        return request(method, path, body, json, false, watch);
      }
      throw new ApiError(code, typeof (data == null ? void 0 : data.message) === "string" ? data.message : "", answer.status, data == null ? void 0 : data.data);
    };
    return {
      get(path, query) {
        return request("GET", withQuery(path, query), null, false);
      },
      post(path, body) {
        return request("POST", path, JSON.stringify(body != null ? body : {}), true);
      },
      upload(path, form, watch) {
        return request("POST", path, form, false, true, watch);
      }
    };
  }

  // ── packages/chat/src/format.ts
  var import_i18n = __toESM(require_i18n(), 1);

  // ── packages/chat/src/events.ts
  var import_i18n4 = __toESM(require_i18n(), 1);

  // ── packages/chat/src/cobrowse/lines.ts
  var import_i18n2 = __toESM(require_i18n(), 1);

  // ── packages/chat/src/tickets.ts
  var import_i18n3 = __toESM(require_i18n(), 1);

  // ── packages/chat/src/cobrowse/link.ts
  var PIECE = 16 * 1024;
  var MOST_BUFFERED = 1024 * 1024;
  var LOW = 256 * 1024;
  var MOST_FRAME = 32 * 1024 * 1024;

  // ── packages/chat/src/kit-theme.ts
  var KIT_TOKEN_PREFIX = "--wps-";
  var named = (tokens) => Object.fromEntries(Object.entries(tokens).map(([name, value]) => [KIT_TOKEN_PREFIX + name, value]));
  var INBOX_ASSISTANT = named({
    "color-bubble-self-bg": "var(--wps-color-accent-subtle)",
    "color-bubble-self-text": "var(--wps-color-text-primary)",
    "color-bubble-self-link": "var(--wps-color-text-primary)"
  });

  // ── packages/chat/src/kit-list.ts
  var i18n = __toESM(require_i18n(), 1);

  // ── packages/chat/src/reactions.ts
  var import_i18n5 = __toESM(require_i18n(), 1);
  var REACTIONS = [
    { key: "1f44d", emoji: "👍", label: (0, import_i18n5._x)("Thumbs up", "A reaction", "evo-support") },
    { key: "2764", emoji: "❤️", label: (0, import_i18n5._x)("Heart", "A reaction", "evo-support") },
    { key: "1f602", emoji: "😂", label: (0, import_i18n5._x)("Laughing", "A reaction", "evo-support") },
    { key: "1f64f", emoji: "🙏", label: (0, import_i18n5._x)("Thank you", "A reaction", "evo-support") }
  ];
  var REACTION_KEYS = REACTIONS.map((r) => r.key);

  // ── packages/admin/src/articles/articles.tsx
  var import_element = __toESM(require_element(), 1);
  var import_i18n6 = __toESM(require_i18n(), 1);
  var import_ui = __toESM(require_ui(), 1);
  function placesText(places) {
    if (places.includes("centre") && places.includes("tab")) {
      return (0, import_i18n6.__)("the help center and the Help tab", "evo-support");
    }
    return places.includes("tab") ? (0, import_i18n6.__)("the Help tab", "evo-support") : (0, import_i18n6.__)("the help center", "evo-support");
  }
  function searchText(search) {
    return (0, import_i18n6.sprintf)(
      (0, import_i18n6._n)("Searched %1$d time, last on %2$s, in %3$s", "Searched %1$d times, last on %2$s, in %3$s", search.times, "evo-support"),
      search.times,
      search.lastText,
      placesText(search.places)
    );
  }
  function pillLabel(count) {
    return (0, import_i18n6.sprintf)(
      (0, import_i18n6._n)("%d visitor said something was missing, show what", "%d visitors said something was missing, show what", count, "evo-support"),
      count
    );
  }
  var SearchIcon = () => (0, import_element.createElement)("svg", { width: "18", height: "18", viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", strokeWidth: "2", strokeLinecap: "round", strokeLinejoin: "round", "aria-hidden": "true", focusable: "false" }, (0, import_element.createElement)("circle", { cx: "11", cy: "11", r: "8" }), (0, import_element.createElement)("path", { d: "m21 21-4.3-4.3" }));
  var BookIcon = () => (0, import_element.createElement)("svg", { width: "24", height: "24", viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", strokeWidth: "2", strokeLinecap: "round", strokeLinejoin: "round", "aria-hidden": "true", focusable: "false" }, (0, import_element.createElement)("path", { d: "M4 19.5A2.5 2.5 0 0 1 6.5 17H20" }), (0, import_element.createElement)("path", { d: "M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" }));
  var CloseIcon = ({ size = 20 }) => (0, import_element.createElement)("svg", { width: size, height: size, viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", strokeWidth: "2", strokeLinecap: "round", strokeLinejoin: "round", "aria-hidden": "true", focusable: "false" }, (0, import_element.createElement)("path", { d: "M18 6 6 18" }), (0, import_element.createElement)("path", { d: "m6 6 12 12" }));
  function Articles({ data, api, list = document }) {
    const [searches, setSearches] = (0, import_element.useState)(data.searches);
    const [answers, setAnswers] = (0, import_element.useState)(data.answers);
    const [drawer, setDrawer] = (0, import_element.useState)(() => {
      const linked = Number(new URLSearchParams(window.location.search).get("evo_support_missing") || 0);
      return linked > 0 && data.articles[String(linked)] ? linked : 0;
    });
    const [note, setNote] = (0, import_element.useState)(
      data.drafted && data.drafted.query ? {
        text: (0, import_i18n6.sprintf)(
          (0, import_i18n6._x)("Draft “%1$s” started from the search for “%2$s”.", "A notice: the draft, the search", "evo-support"),
          data.drafted.title,
          data.drafted.query
        ),
        link: { label: (0, import_i18n6.__)("Edit it", "evo-support"), href: data.drafted.editUrl }
      } : null
    );
    const [busy, setBusy] = (0, import_element.useState)("");
    (0, import_element.useEffect)(() => {
      const click = (event) => {
        var _a, _b;
        const pill = (_b = (_a = event.target).closest) == null ? void 0 : _b.call(_a, ".bsp-missing-pill");
        if (pill) {
          const article2 = Number(pill.getAttribute("data-article"));
          setDrawer((open) => open === article2 ? 0 : article2);
        }
      };
      list.addEventListener("click", click);
      return () => list.removeEventListener("click", click);
    }, [list]);
    (0, import_element.useEffect)(() => {
      list.querySelectorAll(".bsp-missing-pill").forEach((pill) => {
        var _a;
        const article2 = Number(pill.getAttribute("data-article"));
        const count = answers.filter((answer) => answer.article === article2).length;
        if (count === 0) {
          const none = ((_a = pill.ownerDocument) != null ? _a : document).createElement("span");
          none.className = "bsp-none";
          none.setAttribute("aria-hidden", "true");
          none.textContent = "—";
          pill.replaceWith(none);
          return;
        }
        const counter = pill.querySelector(".bsp-missing-count");
        if (counter) counter.textContent = String(count);
        pill.setAttribute("aria-label", pillLabel(count));
        pill.setAttribute("aria-expanded", drawer === article2 ? "true" : "false");
        pill.classList.toggle("is-open", drawer === article2);
      });
    }, [answers, drawer, list]);
    (0, import_element.useEffect)(() => {
      if (!drawer) return void 0;
      const escape = (event) => {
        if (event.key === "Escape") setDrawer(0);
      };
      document.addEventListener("keydown", escape);
      return () => document.removeEventListener("keydown", escape);
    }, [drawer]);
    const write = async (search) => {
      setBusy("write:" + search.query);
      try {
        await api.post("knowledge/searches/write", { query: search.query });
        const url = new URL(window.location.href);
        url.searchParams.delete("evo_support_missing");
        window.location.assign(url.toString());
      } catch (error) {
        (0, import_ui.showApiError)(error);
        setBusy("");
      }
    };
    const dismiss = async (search) => {
      setBusy("dismiss:" + search.query);
      const before = searches;
      try {
        const answer = await api.post("knowledge/searches/dismiss", { query: search.query });
        setSearches(answer.searches);
        setNote({
          text: (0, import_i18n6.sprintf)(
            (0, import_i18n6._x)("“%s” dismissed. It comes back if visitors search for it again.", "A notice: the search", "evo-support"),
            search.query
          ),
          undo: () => {
            setNote(null);
            setSearches(before);
            void api.post("knowledge/searches/restore", { query: search.query }).then((restored) => setSearches(restored.searches)).catch(import_ui.showApiError);
          }
        });
      } catch (error) {
        (0, import_ui.showApiError)(error);
      }
      setBusy("");
    };
    const done = async (answer) => {
      setBusy("done:" + answer.id);
      try {
        await api.post(`knowledge/missing/${answer.id}/done`, {});
        setAnswers((all) => all.filter((kept) => kept.id !== answer.id));
      } catch (error) {
        (0, import_ui.showApiError)(error);
      }
      setBusy("");
    };
    const article = drawer ? data.articles[String(drawer)] : void 0;
    const waiting = answers.filter((answer) => answer.article === drawer);
    return (0, import_element.createElement)(import_element.Fragment, null, note ? (0, import_element.createElement)("div", { className: "notice notice-success inline is-dismissible bsp-notice", role: "status" }, (0, import_element.createElement)("p", null, note.text, " ", note.undo ? (0, import_element.createElement)("button", { type: "button", className: "button-link bsp-undo", onClick: note.undo }, (0, import_i18n6.__)("Undo", "evo-support")) : null, note.link ? (0, import_element.createElement)("a", { href: note.link.href }, note.link.label) : null), (0, import_element.createElement)("button", { type: "button", className: "notice-dismiss", onClick: () => setNote(null) }, (0, import_element.createElement)("span", { className: "screen-reader-text" }, (0, import_i18n6.__)("Dismiss this notice", "evo-support")))) : null, data.empty ? (0, import_element.createElement)("section", { className: "wplus-section bsp-empty-card", "aria-label": (0, import_i18n6.__)("Your help center starts here", "evo-support") }, (0, import_element.createElement)("div", { className: "bsp-empty-body" }, (0, import_element.createElement)("span", { className: "bsp-empty-icon" }, (0, import_element.createElement)(BookIcon, null)), (0, import_element.createElement)("div", { className: "bsp-empty-text" }, (0, import_element.createElement)("h2", null, (0, import_i18n6.__)("Your help center starts here", "evo-support")), (0, import_element.createElement)("p", null, (0, import_i18n6.sprintf)(
      (0, import_i18n6._x)("Visitors see the help center at %s and the Help tab in the chat once an article is public. Until then the assistant answers from your pages and products.", "The help center address", "evo-support"),
      data.help
    ))), (0, import_element.createElement)(import_ui.Button, { variant: "primary", href: data.newUrl }, (0, import_i18n6.__)("Write the first article", "evo-support")))) : null, !data.empty && searches.length > 0 ? (0, import_element.createElement)(
      import_ui.Section,
      {
        className: "bsp-searches",
        title: (0, import_i18n6.__)("Searched, nothing found", "evo-support"),
        description: (0, import_i18n6.__)("Searches in the help center and the Help tab in the last 30 days that found no article", "evo-support")
      },
      (0, import_element.createElement)("ul", { className: "bsp-search-list" }, searches.map((search) => (0, import_element.createElement)("li", { className: "bsp-search", key: search.query }, (0, import_element.createElement)("span", { className: "bsp-search-icon" }, (0, import_element.createElement)(SearchIcon, null)), (0, import_element.createElement)("span", { className: "bsp-search-text" }, (0, import_element.createElement)("strong", null, (0, import_i18n6.sprintf)(
        (0, import_i18n6._x)("“%s”", "A search, in quotes", "evo-support"),
        search.query
      )), (0, import_element.createElement)("span", { className: "bsp-search-detail" }, searchText(search))), (0, import_element.createElement)("span", { className: "bsp-search-actions" }, (0, import_element.createElement)(import_ui.Button, { small: true, busy: busy === "write:" + search.query, disabled: busy !== "", onClick: () => void write(search) }, (0, import_i18n6.__)("Write an article", "evo-support")), (0, import_element.createElement)(import_ui.Button, { small: true, busy: busy === "dismiss:" + search.query, disabled: busy !== "", onClick: () => void dismiss(search) }, (0, import_i18n6.__)("Dismiss", "evo-support"))))))
    ) : null, drawer && article ? (0, import_element.createElement)("aside", { className: "bsp-drawer", "aria-labelledby": "bsp-drawer-title" }, (0, import_element.createElement)("div", { className: "bsp-drawer-head" }, (0, import_element.createElement)("div", { className: "bsp-drawer-titles" }, (0, import_element.createElement)("h2", { id: "bsp-drawer-title" }, (0, import_i18n6.__)("What was missing", "evo-support")), (0, import_element.createElement)("p", null, (0, import_i18n6.sprintf)(
      (0, import_i18n6._x)("%1$s · %2$s yes, %3$s no", "The drawer: an article, its answers", "evo-support"),
      article.title,
      article.yes,
      article.no
    ))), (0, import_element.createElement)("button", { type: "button", className: "bsp-icon-button", "aria-label": (0, import_i18n6.__)("Close", "evo-support"), onClick: () => setDrawer(0) }, (0, import_element.createElement)(CloseIcon, null))), (0, import_element.createElement)("div", { className: "bsp-drawer-list" }, waiting.length === 0 ? (0, import_element.createElement)("p", { className: "bsp-drawer-empty" }, (0, import_i18n6.__)("Nothing waiting. New answers show here and beside the article in the editor.", "evo-support")) : waiting.map((answer) => (0, import_element.createElement)("div", { className: "bsp-answer", key: answer.id }, (0, import_element.createElement)("blockquote", { className: "bsp-quote" }, answer.text), (0, import_element.createElement)("p", { className: "bsp-answer-meta" }, (0, import_i18n6.sprintf)(
      (0, import_i18n6._x)("%1$s · %2$s", "A missing answer: when, where", "evo-support"),
      answer.whenText,
      answer.where
    )), (0, import_element.createElement)("span", { className: "bsp-answer-actions" }, (0, import_element.createElement)(import_ui.Button, { small: true, href: article.editUrl }, (0, import_i18n6.__)("Open the article", "evo-support")), (0, import_element.createElement)(import_ui.Button, { small: true, busy: busy === "done:" + answer.id, disabled: busy !== "", onClick: () => void done(answer) }, (0, import_i18n6.__)("Done", "evo-support")))))), (0, import_element.createElement)("p", { className: "bsp-drawer-foot" }, (0, import_i18n6.__)("Visitors write these after No on Was this helpful. Done takes one off the list, for everyone on the team.", "evo-support"))) : null);
  }

  // ── packages/admin/src/articles/index.tsx
  function applyFiltersOnChange(root = document) {
    const selects = root.querySelectorAll("select.bsp-filter");
    const filter = root.querySelector("#post-query-submit");
    if (filter && selects.length > 0) {
      filter.hidden = true;
      filter.style.display = "none";
    }
    selects.forEach((select) => {
      select.addEventListener("change", () => {
        var _a;
        const button = root.querySelector("#post-query-submit");
        if (button) {
          button.click();
        } else {
          (_a = select.form) == null ? void 0 : _a.submit();
        }
      });
    });
  }
  function start() {
    const element = document.getElementById("evo-support-articles");
    const data = window.evoSupportArticles;
    applyFiltersOnChange();
    if (!element || !data || element.hasAttribute("data-mounted")) {
      return;
    }
    element.setAttribute("data-mounted", "1");
    (0, import_element2.createRoot)(element).render((0, import_element2.createElement)(Articles, { data, api: createApi({ base: data.restUrl, nonce: data.nonce, nonceUrl: data.nonceUrl }) }));
  }
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", start);
  } else {
    start();
  }
})();
