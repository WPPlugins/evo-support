/*! Evo Support, the page of another website telling the chat, readable. Built with esbuild from the TypeScript of the plugin, each part under a line naming the file it comes from. Sites load the minified copy beside it, embed.min.js. */
"use strict";
(() => {
  // ── packages/widget/src/config.ts
  var MEMORY = "evo-support";
  var landed = () => !(document.referrer + "/").startsWith(location.origin + "/");

  // ── packages/widget/src/embed.ts
  var page = window.EvoSupport = window.EvoSupport || {};
  var said = () => document.dispatchEvent(new Event("evosupport"));
  page.identify = (user) => {
    page.user = user;
    said();
  };
  page.consent = (agreed) => {
    page.agreed = !!agreed;
    said();
  };
  var _a;
  var named = Number((_a = document.currentScript) == null ? void 0 : _a.dataset.department);
  var config = window.evoSupport;
  var _a2;
  if (named > 0 && config) config.pageRules = [{ id: "code-" + named, department: named, conditions: [{ type: "url", value: "" }] }, ...(_a2 = config.pageRules) != null ? _a2 : []];
  var website = config == null ? void 0 : config.website;
  if (website == null ? void 0 : website.origins) {
    if (!RegExp(website.origins).test(location.origin)) window.evoSupport = void 0;
    const key = "bsp-seen-" + website.id;
    try {
      const keeps = !!(config.visit && !config.visit.consent) || page.agreed || localStorage[MEMORY] != null;
      if (keeps ? Date.now() - localStorage[key] > 3e5 || !localStorage[key] : landed()) {
        if (keeps) localStorage[key] = Date.now();
        navigator.sendBeacon(website.seen + "?page=" + encodeURIComponent(location.origin + location.pathname));
      }
    } catch {
    }
  }
})();
