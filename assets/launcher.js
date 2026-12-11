/*! Evo Support, the launchers of a page of Evo Support, readable. Built with esbuild from the TypeScript of the plugin, each part under a line naming the file it comes from. Sites load the minified copy beside it, launcher.min.js. */
"use strict";
(() => {
  // ── packages/widget/src/config.ts
  var MEMORY = "evo-support";
  function readMemory() {
    var _a;
    try {
      const value = JSON.parse((_a = window.localStorage.getItem(MEMORY)) != null ? _a : "null");
      if (value && Array.isArray(value.open)) {
        return { open: value.open.filter((id) => typeof id === "number"), unread: Number(value.unread) || 0, shown: !!value.shown, home: !!value.home, ...value.last ? { last: Number(value.last) } : {} };
      }
    } catch {
    }
    return { open: [], unread: 0, shown: false, home: false };
  }

  // ── packages/widget/src/launcher.ts
  var OPEN = "[data-evo-support-open]";
  var GAP = 12;
  var EDGE = 16;
  var STYLE = ":host(.bsp-page) .bsp-launcher,:host(.bsp-page) .bsp-teaser,:host(.bsp-menu) .bsp-launcher,:host(.bsp-menu) .bsp-teaser{display:none}@media (min-width:601px){:host(.bsp-page) .bsp-panel:not(.is-max):not(.is-phone),:host(.bsp-page) .bsp-invite{top:0;bottom:auto}}";
  var seen = (node) => node.getClientRects().length > 0;
  function launchers(bubble) {
    const panel = bubble.host;
    if (!panel || panel.config.window) return;
    const shadow = panel.shadow;
    const host = shadow.host;
    const root = shadow.querySelector(".bsp-root");
    const button = shadow.querySelector(".bsp-launcher");
    const left = root.classList.contains("is-left");
    const style = document.createElement("style");
    style.textContent = STYLE;
    shadow.appendChild(style);
    let anchor = null;
    let unread = readMemory().unread;
    let queued = 0;
    const tell = (name, detail) => document.dispatchEvent(new CustomEvent("evo-support:" + name, { detail }));
    const place = (page2) => {
      const s = root.style;
      if (!page2) {
        s.left = s.top = s.right = s.bottom = "";
        root.classList.toggle("is-left", left);
        root.classList.toggle("is-right", !left);
        return;
      }
      const r = anchor.getBoundingClientRect();
      const box = panel.root.querySelector(".bsp-panel:not([hidden]),.bsp-invite");
      const w = box ? box.offsetWidth : 0;
      const h = box ? box.offsetHeight : 0;
      const right = r.left + r.width / 2 < window.innerWidth / 2;
      root.classList.toggle("is-left", right);
      root.classList.toggle("is-right", !right);
      s.left = (right ? Math.max(EDGE, Math.min(r.right + GAP, window.innerWidth - EDGE - w)) : Math.min(window.innerWidth - EDGE, Math.max(r.left - GAP, EDGE + w))) + "px";
      s.top = Math.max(EDGE, Math.min(r.top, window.innerHeight - EDGE - h)) + "px";
      s.right = s.bottom = "auto";
    };
    const sync = () => {
      var _a, _b;
      queued = 0;
      const all = Array.from(document.querySelectorAll(OPEN));
      const open = String(panel.isOpen());
      const count = unread > 9 ? "9+" : String(unread);
      for (const node of all) {
        if (node.hidden) node.hidden = false;
        if (node.getAttribute("aria-expanded") !== open) node.setAttribute("aria-expanded", open);
      }
      document.querySelectorAll("[data-evo-support-badge]").forEach((badge) => {
        if (badge.textContent !== count) badge.textContent = count;
        if (badge.hidden !== !unread) badge.hidden = !unread;
      });
      if (!anchor || !all.includes(anchor) || !seen(anchor)) anchor = (_a = all.find(seen)) != null ? _a : null;
      const tabbed = (_b = panel.tabbed) == null ? void 0 : _b.call(panel);
      const page2 = !!anchor && !tabbed;
      host.classList.toggle("bsp-page", page2);
      host.classList.toggle("bsp-menu", !(page2 || tabbed || !document.querySelector("[data-evo-support-open=menu]")));
      place(page2);
    };
    const later = () => {
      if (!queued && host.isConnected) queued = window.requestAnimationFrame(sync);
    };
    const toggle = () => button.click();
    const at = (event) => {
      var _a, _b;
      return host.isConnected && ((_b = (_a = event.target).closest) == null ? void 0 : _b.call(_a, OPEN));
    };
    const near = (event) => at(event) && bubble.load();
    document.addEventListener("pointerover", near);
    document.addEventListener("focusin", near);
    document.addEventListener("click", (event) => {
      const node = at(event);
      if (!node) return;
      event.preventDefault();
      anchor = node;
      sync();
      toggle();
    });
    panel.onToggle((open) => {
      tell(open ? "open" : "close");
      if (!open && anchor && host.classList.contains("bsp-page")) queueMicrotask(() => anchor == null ? void 0 : anchor.focus());
      later();
    });
    const set = panel.setUnread;
    panel.setUnread = (next) => {
      set(next);
      next = Math.max(0, next);
      if (next === unread) return;
      unread = next;
      tell("unread", { count: next });
      later();
    };
    const page = window.EvoSupport = window.EvoSupport || {};
    page.open = () => void (panel.isOpen() || toggle());
    page.close = () => panel.setOpen(false);
    page.toggle = toggle;
    new MutationObserver(later).observe(document.body, { childList: true, subtree: true });
    new MutationObserver(later).observe(host, { attributes: true, attributeFilter: ["class"] });
    new MutationObserver(later).observe(panel.root, { childList: true, subtree: true, attributes: true, attributeFilter: ["hidden", "class"] });
    window.addEventListener("resize", later);
    window.addEventListener("scroll", later, { passive: true, capture: true });
    sync();
  }
  var begin = () => window.evoSupportBubble && launchers(window.evoSupportBubble);
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", begin);
  else begin();
})();
