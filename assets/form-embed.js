/*! Evo Support, the forms of Evo Support on another website, readable. Built with esbuild from the TypeScript of the plugin, each part under a line naming the file it comes from. Sites load the minified copy beside it, form-embed.min.js. */
"use strict";
(() => {
  // ── packages/widget/src/form/embed.ts
  var loaded = new Set();
  var load = (src) => {
    if (loaded.has(src)) return Promise.resolve();
    loaded.add(src);
    return new Promise((resolve) => {
      const tag = document.createElement("script");
      tag.src = src;
      tag.async = true;
      tag.onload = tag.onerror = () => resolve();
      document.head.appendChild(tag);
    });
  };
  var places = () => Array.from(document.querySelectorAll("[data-evo-support-form]:not([data-drawn])"));
  async function drawAll(config2) {
    var _a;
    const found = places();
    if (!found.length) return;
    const scripts = [];
    await Promise.all(
      found.map(async (place) => {
        var _a2, _b;
        place.setAttribute("data-drawn", "");
        const key = ((_a2 = place.dataset.evoSupportForm) != null ? _a2 : "").trim();
        if (!/^[a-z0-9_-]{1,40}$/.test(key)) return;
        try {
          const answer = await fetch(`${config2.rest}/${key}/embed`, { credentials: "omit", headers: { Accept: "application/json" } });
          if (!answer.ok) return;
          const drawn = await answer.json();
          if (typeof drawn.html !== "string" || !drawn.html) return;
          const box = document.createElement("div");
          box.innerHTML = drawn.html;
          const host = box.firstElementChild;
          if (!host) return;
          place.replaceChildren(host);
          for (const src of (_b = drawn.scripts) != null ? _b : []) if (typeof src === "string" && src) scripts.push(src);
        } catch {
        }
      })
    );
    for (const src of scripts) await load(src);
    const already = loaded.has(config2.script);
    await load(config2.script);
    if (already) (_a = window.evoSupportFormStart) == null ? void 0 : _a.call(window);
  }
  var config = window.evoSupportForms;
  if (config) {
    const go = () => void drawAll(config);
    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", go);
    else go();
  }
})();
