/*! Evo Support, the article editor, readable. Built with esbuild from the TypeScript of the plugin, each part under a line naming the file it comes from. Sites load the minified copy beside it, editor.min.js. */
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

  // ── packages/admin/src/editor/index.tsx
  var import_element2 = __toESM(require_element(), 1);
  var import_i18n8 = __toESM(require_i18n(), 1);

  // ── packages/chat/src/api.ts
  var ApiError = class extends Error {
    constructor(code, message, status, data2) {
      super(message);
      this.code = code;
      this.status = status;
      this.data = data2;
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
      var _a2, _b;
      if ((_a2 = watch.signal) == null ? void 0 : _a2.aborted) {
        reject(new DOMException("Stopped", "AbortError"));
        return;
      }
      xhr.open("POST", url);
      for (const [name, value] of Object.entries(headers)) {
        xhr.setRequestHeader(name, value);
      }
      xhr.upload.onprogress = (event) => {
        var _a3;
        if (event.lengthComputable && event.total > 0) (_a3 = watch.progress) == null ? void 0 : _a3.call(watch, event.loaded / event.total);
      };
      xhr.onload = () => {
        let data2 = null;
        try {
          data2 = JSON.parse(xhr.responseText);
        } catch {
          data2 = null;
        }
        resolve({ ok: xhr.status >= 200 && xhr.status < 300, status: xhr.status, data: data2 });
      };
      xhr.onerror = () => resolve({ ok: false, status: 0, data: null });
      xhr.onabort = () => reject(new DOMException("Stopped", "AbortError"));
      (_b = watch.signal) == null ? void 0 : _b.addEventListener("abort", () => xhr.abort(), { once: true });
      xhr.send(form);
    });
  }
  function createApi(options) {
    var _a2, _b;
    let nonce = (_a2 = options.nonce) != null ? _a2 : "";
    const send = (_b = options.fetch) != null ? _b : ((input, init) => fetch(input, init));
    const fetched = async (method, url, headers, body) => {
      var _a3;
      let response;
      try {
        response = await send(url, { method, headers, body, credentials: "same-origin" });
      } catch (error) {
        throw new ApiError("offline", (_a3 = error == null ? void 0 : error.message) != null ? _a3 : "offline", 0);
      }
      let data2 = null;
      try {
        data2 = await response.json();
      } catch {
        data2 = null;
      }
      return { ok: response.ok, status: response.status, data: data2 };
    };
    const request = async (method, path, body, json, again = true, watch) => {
      var _a3;
      const headers = { Accept: "application/json", ...options.headers ? options.headers() : {} };
      if (json) {
        headers["Content-Type"] = "application/json";
      }
      if (nonce) {
        headers["X-WP-Nonce"] = nonce;
      }
      const url = routeUrl(options.base, path);
      const answer = watch && body instanceof FormData ? await sendWatched(((_a3 = options.xhr) != null ? _a3 : (() => new XMLHttpRequest()))(), url, headers, body, watch) : await fetched(method, url, headers, body);
      const data2 = answer.data;
      if (answer.ok) {
        return data2;
      }
      if (answer.status === 0) {
        throw new ApiError("offline", "offline", 0);
      }
      const code = typeof (data2 == null ? void 0 : data2.code) === "string" ? data2.code : "http_" + answer.status;
      if (again && code === "rest_cookie_invalid_nonce" && options.nonceUrl) {
        const fresh = await send(options.nonceUrl, { credentials: "same-origin" }).then((r) => r.ok ? r.text() : "").catch(() => "");
        nonce = /^[a-f0-9]{10}$/.test(fresh.trim()) ? fresh.trim() : "";
        return request(method, path, body, json, false, watch);
      }
      throw new ApiError(code, typeof (data2 == null ? void 0 : data2.message) === "string" ? data2.message : "", answer.status, data2 == null ? void 0 : data2.data);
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

  // ── packages/admin/src/editor/panel.tsx
  var import_element = __toESM(require_element(), 1);
  var import_i18n7 = __toESM(require_i18n(), 1);

  // ── packages/admin/src/settings/words.ts
  var import_i18n6 = __toESM(require_i18n(), 1);
  var import_ui = __toESM(require_ui(), 1);
  function joinWords(items) {
    var _a2;
    if (items.length < 2) {
      return (_a2 = items[0]) != null ? _a2 : "";
    }
    return (0, import_i18n6.sprintf)(
      (0, import_i18n6._x)("%1$s and %2$s", "A list in a sentence: the items before the last, then the last", "evo-support"),
      items.slice(0, -1).join((0, import_i18n6._x)(", ", "Between items of a list in a sentence", "evo-support")),
      items[items.length - 1]
    );
  }

  // ── packages/admin/src/editor/panel.tsx
  function readingState(state) {
    if (state.phase === "reading") return "reading";
    if (state.dirty) return "changed";
    if (state.phase === "read") return "read";
    if (state.savedStatus !== "publish") return "draft";
    return state.article.read > 0 && state.article.read >= state.article.modified - 1e3 ? "current" : "unread";
  }
  function readingLine(reading, readText) {
    switch (reading) {
      case "current":
        return { tone: "green", text: (0, import_i18n7.sprintf)(
          (0, import_i18n7._x)("Read by the assistant on %s, after the last save. It reads each new version as you save.", "The editor, a day", "evo-support"),
          readText
        ) };
      case "changed":
        return { tone: "grey", text: (0, import_i18n7.__)("Not saved yet. The assistant answers from the last saved version.", "evo-support") };
      case "reading":
        return { tone: "yellow", text: (0, import_i18n7.__)("The assistant is reading the new version…", "evo-support") };
      case "read":
        return { tone: "green", text: (0, import_i18n7.__)("The assistant read the new version, just now. Its answers use it from the next message.", "evo-support") };
      case "draft":
        return { tone: "grey", text: (0, import_i18n7.__)("Not published yet. The assistant reads it once it is published.", "evo-support") };
      default:
        return { tone: "grey", text: (0, import_i18n7.__)("Not read yet. The assistant reads it each time you save.", "evo-support") };
    }
  }
  function helpfulText(article, savedStatus) {
    if (savedStatus !== "publish") return (0, import_i18n7.__)("Not published yet", "evo-support");
    if (article.audience === "assistant" || article.private) return (0, import_i18n7.__)("Visitors do not see it", "evo-support");
    return (0, import_i18n7.sprintf)(
      (0, import_i18n7._x)("%1$s yes, %2$s no", "How many found an article helpful", "evo-support"),
      article.yes,
      article.no
    );
  }
  function namesOf2(names) {
    var _a2;
    if (names.length <= 1) return (_a2 = names[0]) != null ? _a2 : "";
    return (0, import_i18n7.sprintf)(
      (0, import_i18n7._x)("%1$s and %2$s", "Two names", "evo-support"),
      names.slice(0, -1).join(", "),
      names[names.length - 1]
    );
  }
  function quotedText(article) {
    var _a2;
    const on = ((_a2 = article.quotedOn) != null ? _a2 : []).map((one) => (0, import_i18n7.sprintf)(
      (0, import_i18n7._x)("%1$d on %2$s", "The quotes of an article on a website", "evo-support"),
      one.count,
      one.name
    ));
    return on.length && article.quoted ? (0, import_i18n7.sprintf)(
      (0, import_i18n7._n)("Quoted %1$d time in 30 days: %2$s", "Quoted %1$d times in 30 days: %2$s", article.quoted, "evo-support"),
      article.quoted,
      on.join(", ")
    ) : (0, import_i18n7.sprintf)(
      (0, import_i18n7._n)("Quoted %d time in 30 days", "Quoted %d times in 30 days", article.quoted, "evo-support"),
      article.quoted
    );
  }
  function reachOf(article, bases) {
    var _a2;
    return [...new Set(((_a2 = article.bases) != null ? _a2 : []).filter((base) => bases.includes(base.id)).flatMap((base) => {
      var _a3;
      return (_a3 = base.websites) != null ? _a3 : [];
    }))];
  }
  function BasesPanel({ article, bases, onBases }) {
    var _a2;
    const all = (_a2 = article.bases) != null ? _a2 : [];
    if (all.length < 2) return null;
    const chosen = all.filter((base) => bases.includes(base.id));
    const departments = [...new Set(chosen.flatMap((base) => base.departments))];
    const reach = reachOf(article, bases);
    return (0, import_element.createElement)("fieldset", { className: "bsp-editor-shown" }, (0, import_element.createElement)("legend", { className: "bsp-editor-label" }, (0, import_i18n7.__)("Knowledge bases", "evo-support")), all.map((base) => {
      var _a3;
      return (0, import_element.createElement)("label", { className: "bsp-editor-radio", key: base.id }, (0, import_element.createElement)("input", { type: "checkbox", checked: bases.includes(base.id), onChange: () => onBases(bases.includes(base.id) ? bases.filter((id) => id !== base.id) : [...bases, base.id]) }), (0, import_element.createElement)("span", { className: "bsp-editor-radio-text" }, (0, import_element.createElement)("span", { className: "bsp-editor-radio-label" }, (0, import_element.createElement)("span", { className: "bsp-base__dot", style: { background: base.color }, "aria-hidden": "true" }), base.name), (0, import_element.createElement)("span", { className: "bsp-editor-hint" }, !base.departments.length ? (0, import_i18n7.__)("No department uses it yet", "evo-support") : ((_a3 = base.websites) == null ? void 0 : _a3.length) ? (0, import_i18n7.sprintf)(
        (0, import_i18n7._x)("Answers in %1$s, on %2$s", "A knowledge base: the departments that use it, the websites that offer them", "evo-support"),
        namesOf2(base.departments),
        namesOf2(base.websites)
      ) : (0, import_i18n7.sprintf)(
        (0, import_i18n7._x)("Answers in %s", "A knowledge base: the departments that use it", "evo-support"),
        namesOf2(base.departments)
      ))));
    }), chosen.length === 0 ? (0, import_element.createElement)("p", { className: "bsp-editor-warning" }, (0, import_i18n7.__)("In no knowledge base, no help center lists it and no website answers from it. Save it like this to keep a draft for later.", "evo-support")) : (0, import_element.createElement)("p", { className: "bsp-editor-hint" }, departments.length && reach.length ? (0, import_i18n7.sprintf)(
      (0, import_i18n7._x)("Listed in the help centers of %1$s. The assistants of %2$s answer from it on %3$s.", "An article: knowledge bases, departments, websites", "evo-support"),
      namesOf2(chosen.map((base) => base.name)),
      namesOf2(departments),
      namesOf2(reach)
    ) : departments.length ? (0, import_i18n7.sprintf)(
      (0, import_i18n7._x)("Listed in the help centers of %1$s. The assistants of %2$s answer from it.", "An article: knowledge bases, departments", "evo-support"),
      namesOf2(chosen.map((base) => base.name)),
      namesOf2(departments)
    ) : (0, import_i18n7.sprintf)(
      (0, import_i18n7._x)("Listed in the help centers of %s.", "An article: knowledge bases", "evo-support"),
      namesOf2(chosen.map((base) => base.name))
    )));
  }
  function ArticlePanel({ article, audience, savedAudience, savedStatus, reading, onAudience, neverSuggest, onNeverSuggest }) {
    const line = readingLine(reading, article.readText);
    const options = [
      { value: "public", label: (0, import_i18n7.__)("Public", "evo-support"), hint: (0, import_i18n7.__)("In the help center, the Help tab and to the assistant", "evo-support") },
      { value: "assistant", label: (0, import_i18n7.__)("Only the assistant", "evo-support"), hint: (0, import_i18n7.__)("Visitors never see it, the assistant answers from it", "evo-support") }
    ];
    return (0, import_element.createElement)("div", { className: "bsp-editor" }, (0, import_element.createElement)("fieldset", { className: "bsp-editor-shown" }, (0, import_element.createElement)("legend", { className: "bsp-editor-label" }, (0, import_i18n7.__)("Shown to", "evo-support")), article.private ? (0, import_element.createElement)("p", { className: "bsp-editor-hint" }, (0, import_i18n7.__)("Private, as its knowledge bases are. Only the assistants and the team read it. Put it in a public one for visitors to see it", "evo-support")) : null, options.map((option) => (0, import_element.createElement)("label", { className: "bsp-editor-radio" + (article.private ? " is-disabled" : ""), key: option.value }, (0, import_element.createElement)("input", { type: "radio", name: "bsp-shown-to", value: option.value, disabled: article.private, checked: article.private ? option.value === "assistant" : audience === option.value, onChange: () => audience !== option.value && onAudience(option.value) }), (0, import_element.createElement)("span", { className: "bsp-editor-radio-text" }, (0, import_element.createElement)("span", { className: "bsp-editor-radio-label" }, option.label), (0, import_element.createElement)("span", { className: "bsp-editor-hint" }, option.hint))))), onNeverSuggest && audience === "public" && !article.private ? (0, import_element.createElement)("label", { className: "bsp-editor-radio" }, (0, import_element.createElement)("input", { type: "checkbox", checked: !!neverSuggest, onChange: (event) => onNeverSuggest(event.target.checked) }), (0, import_element.createElement)("span", { className: "bsp-editor-radio-text" }, (0, import_element.createElement)("span", { className: "bsp-editor-radio-label" }, (0, import_i18n7.__)("Never suggest it", "evo-support")), (0, import_element.createElement)("span", { className: "bsp-editor-hint" }, (0, import_i18n7.__)("Left out of Popular in the help center and the Help tab. Search and the assistant still find it", "evo-support")))) : null, audience === "assistant" && savedAudience === "public" ? (0, import_element.createElement)("p", { className: "bsp-editor-warning" }, (0, import_i18n7.__)("On saving, it leaves the help center and the Help tab, and its address stops working. The assistant still answers from it.", "evo-support")) : null, (0, import_element.createElement)("dl", { className: "bsp-editor-rows" }, (0, import_element.createElement)("dt", null, (0, import_i18n7.__)("Helpful", "evo-support")), (0, import_element.createElement)("dd", null, helpfulText(article, savedStatus)), (0, import_element.createElement)("dt", null, (0, import_i18n7.__)("In chats", "evo-support")), (0, import_element.createElement)("dd", null, quotedText(article))), (0, import_element.createElement)("p", { className: "bsp-editor-status is-" + line.tone, role: "status" }, (0, import_element.createElement)("span", { className: "bsp-editor-dot", "aria-hidden": "true" }), (0, import_element.createElement)("span", null, line.text)));
  }
  function missingTitle(count) {
    return (0, import_i18n7.sprintf)(
      (0, import_i18n7._x)("What visitors said was missing (%d)", "The editor panel, how many answers wait", "evo-support"),
      count
    );
  }
  function MissingList({ answers, busy, onDone }) {
    if (answers.length === 0) {
      return (0, import_element.createElement)("p", { className: "bsp-editor-hint" }, (0, import_i18n7.__)("Nothing waiting. Visitors write these after No on Was this helpful.", "evo-support"));
    }
    return (0, import_element.createElement)("ul", { className: "bsp-editor-missing" }, answers.map((answer) => (0, import_element.createElement)("li", { key: answer.id }, (0, import_element.createElement)("span", { className: "bsp-editor-quote" }, (0, import_i18n7.sprintf)(
      (0, import_i18n7._x)("“%s”", "What a visitor wrote, in quotes", "evo-support"),
      answer.text
    )), (0, import_element.createElement)("span", { className: "bsp-editor-hint" }, (0, import_i18n7.sprintf)((0, import_i18n7._x)("%1$s · %2$s", "A missing answer: when, where", "evo-support"), answer.whenText, answer.whereShort)), (0, import_element.createElement)("button", { type: "button", className: "components-button is-secondary is-small bsp-editor-done", disabled: busy === answer.id, "aria-busy": busy === answer.id || void 0, onClick: () => onDone(answer) }, (0, import_i18n7.__)("Done", "evo-support")))));
  }
  function LinkRow({ link }) {
    return (0, import_element.createElement)("div", { className: "bsp-editor-link" }, (0, import_element.createElement)("span", { className: "bsp-editor-link-label" }, (0, import_i18n7.__)("Link", "evo-support")), (0, import_element.createElement)("span", { className: "bsp-editor-link-value" + (link ? " is-address" : "") }, link || (0, import_i18n7.__)("None, only the assistant reads it", "evo-support")));
  }
  function hints() {
    return {
      featured: (0, import_i18n7.__)("Shown beside the article in the help center and in search results.", "evo-support"),
      heading: (0, import_i18n7.__)("The help center lists the H2 headings of a long article at its top.", "evo-support"),
      image: (0, import_i18n7.__)("The assistant reads it too.", "evo-support"),
      categories: (0, import_i18n7.__)("Categories are shared. A help center shows those that hold its articles.", "evo-support")
    };
  }
  function savedNotice(websites) {
    return websites.length ? (0, import_i18n7.sprintf)(
      (0, import_i18n7._x)("Article updated. The assistant reads the new version on %s.", "The websites of an article", "evo-support"),
      joinWords(websites)
    ) : (0, import_i18n7.__)("Article updated.", "evo-support");
  }
  function doneFailed() {
    return (0, import_i18n7.__)("The answer could not be marked done. Try again.", "evo-support");
  }

  // ── packages/admin/src/editor/index.tsx
  var AUDIENCE = "evo_support_audience";
  var NEVER_SUGGEST = "evo_support_never_suggest";
  var BASES = "evo-support-bases";
  var wordpress = () => window.wp;
  var slot = (name) => {
    var _a2, _b, _c;
    return (_c = (_a2 = wordpress().editor) == null ? void 0 : _a2[name]) != null ? _c : (_b = wordpress().editPost) == null ? void 0 : _b[name];
  };
  var PANELS = ["evo-support/evo-support", "evo-support/evo-support-missing"];
  function openPanelsOnce() {
    var _a2;
    const key = "evo-support-editor-panels";
    try {
      if (window.localStorage.getItem(key) === "1") return;
      window.localStorage.setItem(key, "1");
    } catch {
    }
    const wp2 = wordpress();
    const store = typeof ((_a2 = wp2.data.select("core/editor")) == null ? void 0 : _a2.isEditorPanelOpened) === "function" ? "core/editor" : "core/edit-post";
    PANELS.forEach((panel) => {
      if (!wp2.data.select(store).isEditorPanelOpened(panel)) {
        wp2.data.dispatch(store).toggleEditorPanelOpened(panel);
      }
    });
  }
  function Panels({ data: data2, api }) {
    const wp2 = wordpress();
    const post = wp2.data.useSelect((select) => {
      var _a2, _b, _c, _d;
      const editor = select("core/editor");
      return {
        meta: (_a2 = editor.getEditedPostAttribute("meta")) != null ? _a2 : {},
        savedMeta: (_b = editor.getCurrentPostAttribute("meta")) != null ? _b : {},
        savedStatus: String((_c = editor.getCurrentPostAttribute("status")) != null ? _c : ""),
        dirty: Boolean(editor.isEditedPostDirty()),
        saving: Boolean(editor.isSavingPost()),
        autosaving: Boolean(editor.isAutosavingPost()),
        bases: (_d = editor.getEditedPostAttribute(BASES)) != null ? _d : []
      };
    }, []);
    const { editPost } = wp2.data.useDispatch("core/editor");
    const [article, setArticle] = (0, import_element2.useState)(data2.article);
    const [phase, setPhase] = (0, import_element2.useState)("idle");
    const [done, setDone] = (0, import_element2.useState)([]);
    const [busy, setBusy] = (0, import_element2.useState)(0);
    const wasSaving = (0, import_element2.useRef)(false);
    const wasPublished = (0, import_element2.useRef)(false);
    (0, import_element2.useEffect)(openPanelsOnce, []);
    (0, import_element2.useEffect)(() => {
      var _a2;
      const finished = wasSaving.current && !post.saving && !post.autosaving;
      if (post.saving && !post.autosaving && !wasSaving.current) wasPublished.current = post.savedStatus === "publish";
      wasSaving.current = post.saving && !post.autosaving;
      if (!finished) return;
      const editor = wp2.data.select("core/editor");
      if (wasPublished.current && post.savedStatus === "publish" && !((_a2 = editor == null ? void 0 : editor.didPostSaveRequestFail) == null ? void 0 : _a2.call(editor))) {
        const reach = reachOf(article, post.bases);
        window.setTimeout(() => {
          var _a3, _b, _c;
          return (_c = (_a3 = wp2.data.dispatch("core/notices")) == null ? void 0 : _a3.createSuccessNotice) == null ? void 0 : _c.call(_a3, savedNotice(reach.length ? reach : (_b = data2.websites) != null ? _b : []), { id: "editor-save", type: "snackbar" });
        }, 0);
      }
      setPhase("reading");
      api.get(`knowledge/articles/${article.id}`).then((answer) => {
        setArticle(answer.article);
        setPhase(answer.article.read > 0 && answer.article.read >= answer.article.modified - 1e3 ? "read" : "idle");
      }).catch(() => setPhase("idle"));
    }, [post.saving]);
    const audience = post.meta[AUDIENCE] === "assistant" ? "assistant" : "public";
    const savedAudience = post.savedMeta[AUDIENCE] === "assistant" ? "assistant" : "public";
    const answers = article.missing.filter((answer) => !done.includes(answer.id));
    const finish = (answer) => {
      setBusy(answer.id);
      api.post(`knowledge/missing/${answer.id}/done`, {}).then(() => setDone((all) => [...all, answer.id])).catch(() => {
        var _a2;
        return (_a2 = wp2.data.dispatch("core/notices")) == null ? void 0 : _a2.createErrorNotice(doneFailed(), { id: "evo-support-missing-done", type: "snackbar" });
      }).finally(() => setBusy(0));
    };
    const DocumentPanel = slot("PluginDocumentSettingPanel");
    const StatusInfo = slot("PluginPostStatusInfo");
    return (0, import_element2.createElement)(import_element2.Fragment, null, DocumentPanel ? (0, import_element2.createElement)(DocumentPanel, { name: "evo-support", title: (0, import_i18n8._x)("Evo Support", "The plugin name", "evo-support"), className: "bsp-editor-panel", initialOpen: true }, (0, import_element2.createElement)(BasesPanel, { article, bases: post.bases, onBases: (next) => editPost({ [BASES]: next }) }), (0, import_element2.createElement)(
      ArticlePanel,
      {
        article: { ...article, audience: savedAudience },
        audience,
        savedAudience,
        savedStatus: post.savedStatus,
        reading: readingState({ phase, dirty: post.dirty, savedStatus: post.savedStatus, article }),
        onAudience: (next) => editPost({ meta: { ...post.meta, [AUDIENCE]: next } }),
        neverSuggest: post.meta[NEVER_SUGGEST] === true,
        onNeverSuggest: (next) => editPost({ meta: { ...post.meta, [NEVER_SUGGEST]: next } })
      }
    )) : null, DocumentPanel ? (0, import_element2.createElement)(DocumentPanel, { name: "evo-support-missing", title: missingTitle(answers.length), className: "bsp-editor-panel", initialOpen: true }, (0, import_element2.createElement)(MissingList, { answers, busy, onDone: finish })) : null, StatusInfo && (savedAudience === "assistant" || post.savedStatus === "publish" && article.link) ? (0, import_element2.createElement)(StatusInfo, { className: "bsp-editor-link-row" }, (0, import_element2.createElement)(LinkRow, { link: savedAudience === "assistant" ? "" : article.link })) : null);
  }
  function addHints(altGroup, data2) {
    var _a2, _b;
    const wp2 = wordpress();
    const words = hints();
    const { InspectorControls } = wp2.blockEditor;
    wp2.hooks.addFilter("editor.PostFeaturedImage", "evo-support/featured-image", (Original) => (props) => (0, import_element2.createElement)(import_element2.Fragment, null, (0, import_element2.createElement)(Original, { ...props }), (0, import_element2.createElement)("p", { className: "bsp-editor-hint bsp-editor-featured" }, words.featured)));
    if (data2.taxonomy && ((_b = (_a2 = data2.article.bases) == null ? void 0 : _a2.length) != null ? _b : 0) > 1) {
      wp2.hooks.addFilter("editor.PostTaxonomyType", "evo-support/categories", (Original) => (props) => (0, import_element2.createElement)(import_element2.Fragment, null, (0, import_element2.createElement)(Original, { ...props }), props.slug === data2.taxonomy ? (0, import_element2.createElement)("p", { className: "bsp-editor-hint bsp-editor-categories" }, words.categories) : null));
    }
    wp2.hooks.addFilter("editor.BlockEdit", "evo-support/hints", wp2.compose.createHigherOrderComponent(
      (BlockEdit) => (props) => {
        const image = props.name === "core/image";
        const hint = props.name === "core/heading" ? words.heading : image ? words.image : "";
        return (0, import_element2.createElement)(import_element2.Fragment, null, (0, import_element2.createElement)(BlockEdit, { ...props }), hint && props.isSelected ? (0, import_element2.createElement)(InspectorControls, { ...image && altGroup !== "default" ? { group: altGroup } : {} }, (0, import_element2.createElement)("p", { className: "bsp-editor-hint bsp-editor-block-hint" }, hint)) : null);
      },
      "withLiveSupportHints"
    ));
  }
  function Root({ data: data2 }) {
    const api = (0, import_element2.useMemo)(() => createApi({ base: data2.restUrl, nonce: data2.nonce, nonceUrl: data2.nonceUrl }), []);
    return (0, import_element2.createElement)(Panels, { data: data2, api });
  }
  var data = window.evoSupportEditor;
  var wp = window.wp;
  var _a;
  if (data && (wp == null ? void 0 : wp.plugins) && wp.data && wp.hooks) {
    wordpress().plugins.registerPlugin("evo-support", { render: () => (0, import_element2.createElement)(Root, { data }), icon: null });
    addHints((_a = data.altGroup) != null ? _a : "default", data);
  }
})();
