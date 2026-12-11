/*! Evo Support, the chat bubble, readable. Built with esbuild from the TypeScript of the plugin, each part under a line naming the file it comes from. Sites load the minified copy beside it, bubble.min.js. */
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
  function mayKeep(config2) {
    var _a;
    const has = window.wp_has_consent;
    try {
      return !!(config2.visit && !config2.visit.consent) || !!(config2.website ? (_a = window.EvoSupport) == null ? void 0 : _a.agreed : typeof has == "function" && (has("statistics") || has("marketing"))) || localStorage[MEMORY] != null;
    } catch {
      return false;
    }
  }
  var landed = () => !(document.referrer + "/").startsWith(location.origin + "/");

  // ── packages/widget/src/bubble.ts
  var CHAT = '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>';
  var DOWN = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
  var X = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>';
  var STYLE = `:host{all:initial;font-family:inherit}
.bsp-root{position:fixed;bottom:24px;margin-bottom:var(--bsp-bottom);z-index:2147483000;-webkit-font-smoothing:antialiased}
.bsp-root.is-right{right:24px}.bsp-root.is-left{left:24px}
.bsp-launcher{position:relative;width:60px;height:60px;border-radius:50%;border:none;padding:0;background:var(--bsp-accent);color:#fff;box-shadow:0 10px 28px rgba(17,24,39,.22);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:transform .15s ease-out}
.bsp-launcher:hover{transform:scale(1.04)}
.bsp-launcher:focus-visible,.bsp-teaser button:focus-visible{outline:3px solid var(--bsp-accent);outline-offset:3px}
.bsp-badge{position:absolute;top:-2px;right:-2px;min-width:20px;height:20px;padding:0;box-sizing:content-box;border-radius:10px;background:#DC2626;color:#fff;font-size:11px;font-weight:700;display:flex;align-items:center;justify-content:center;border:2px solid #fff}
.bsp-badge[hidden]{display:none}
.bsp-teaser{position:absolute;bottom:72px;width:max-content;max-width:270px;animation:bsp-tin .3s cubic-bezier(.16,1,.3,1)}
.is-right .bsp-teaser{right:0}.is-left .bsp-teaser{left:0}
.bsp-tcard{display:flex;gap:10px;align-items:center;padding:10px 12px;border:none;border-radius:12px;background:#fff;color:#111827;box-shadow:0 6px 20px rgba(0,0,0,.12);font:inherit;font-size:13px;line-height:1.45;text-align:start;cursor:pointer}
.bsp-tfaces{display:flex;flex:none}
.bsp-tface{position:relative;width:24px;height:24px;border-radius:50%;border:2px solid #fff;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;overflow:hidden}
.bsp-tface+.bsp-tface{margin-inline-start:-8px}
.bsp-tface img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.bsp-tx{position:absolute;top:-10px;inset-inline-end:-10px;width:24px;height:24px;border-radius:50%;border:none;padding:0;background:#fff;color:#4B5563;box-shadow:0 2px 8px rgba(0,0,0,.18);display:flex;align-items:center;justify-content:center;cursor:pointer}
:host([data-scheme="dark"]) .bsp-tcard,:host([data-scheme="dark"]) .bsp-tx{background:#1F2937;color:#F9FAFB}:host([data-scheme="dark"]) .bsp-tface{border-color:#1F2937}
@keyframes bsp-tin{from{opacity:0;transform:translateY(8px)}}
:host(.bsp-tab) .bsp-launcher,:host(.bsp-tab) .bsp-teaser{display:none}
:host(.bsp-tab) .bsp-root.is-right{right:var(--bm-mini-widget-offset-x,24px)}:host(.bsp-tab) .bsp-root{bottom:calc(var(--bm-mini-widget-offset-y,24px) + var(--bm-bubble-size,56px) - 60px)}@media (min-width:601px){:host(.bsp-tab) .bsp-invite{width:320px}}
:host(.bsp-covered:not(.bsp-in-tab)){display:none}
:host(.bsp-in-tab){display:block;height:100%}:host(.bsp-in-tab) .bsp-root,:host(.bsp-in-tab) .bsp-slot{position:static;height:100%}
@media (max-width:600px){.bsp-root{bottom:20px}.bsp-root.is-right{right:16px}.bsp-root.is-left{left:16px}.bsp-launcher{width:58px;height:58px}.bsp-teaser{bottom:70px;max-width:calc(100vw - 32px)}.bsp-root.is-open .bsp-launcher{display:none}}
@media (prefers-reduced-motion:reduce){.bsp-launcher{transition:none}.bsp-teaser{animation:none}}`;
  var COLORS = ["FDE68A78350F", "BFDBFE1E3A8A", "E9D5FF5B21B6", "BBF7D014532D", "FECDD3881337", "C7D2FE312E81"];
  var TEASER = "evo-support-teaser";
  var make = (tag, cls, text = "") => {
    const node = document.createElement(tag);
    node.className = cls;
    node.textContent = text;
    return node;
  };
  function teaserDone(set) {
    try {
      if (set) window.localStorage.setItem(TEASER, "1");
      return window.localStorage.getItem(TEASER) === "1";
    } catch {
      return !!set;
    }
  }
  function start(config2) {
    var _a, _b, _c;
    if (document.getElementById("evo-support")) {
      return;
    }
    const host = document.createElement("div");
    host.id = "evo-support";
    host.className = "wp-exclude-emoji";
    if (config2.font) {
      host.style.fontFamily = config2.font;
    } else if (/^(?:"?times(?: new roman)?"?|serif)?$/i.test(getComputedStyle(document.body).fontFamily.trim())) {
      host.style.fontFamily = 'system-ui,-apple-system,"Segoe UI",Roboto,sans-serif';
    }
    const now = config2.scheme === "dark" ? "dark" : "light";
    let side;
    const scheme = () => {
      host.setAttribute("data-scheme", now);
      side == null ? void 0 : side.setAttribute("data-scheme", now);
    };
    scheme();
    const shadow = host.attachShadow({ mode: "open" });
    shadow.innerHTML = `<style>${STYLE}</style><div class="bsp-root is-${config2.corner === "left" ? "left" : "right"}" dir="${config2.rtl ? "rtl" : "ltr"}"><div class="bsp-slot"></div><button type="button" class="bsp-launcher" aria-expanded="false"><span class="bsp-icon"></span><span class="bsp-badge" hidden></span></button></div>`;
    const rootEl = shadow.querySelector(".bsp-root");
    rootEl.style.setProperty("--bsp-accent", config2.color);
    document.body.appendChild(host);
    const covered = () => host.classList.toggle("bsp-covered", document.body.classList.contains("bm-full-screen") || document.body.classList.contains("bm-mobile"));
    covered();
    new MutationObserver(covered).observe(document.body, { attributes: true, attributeFilter: ["class"] });
    const slot = shadow.querySelector(".bsp-slot");
    const launcher = shadow.querySelector(".bsp-launcher");
    const icon = shadow.querySelector(".bsp-icon");
    const badge = shadow.querySelector(".bsp-badge");
    if (config2.window) launcher.style.display = "none";
    const listeners = [];
    let open = false;
    let unread = 0;
    let loading = null;
    let teaser = null;
    const hideTeaser = (forGood, keep = true) => {
      teaser == null ? void 0 : teaser.remove();
      teaser = null;
      if (forGood && keep) teaserDone(true);
    };
    const draw = () => {
      var _a2;
      icon.innerHTML = open ? DOWN : config2.icon || CHAT;
      launcher.setAttribute("aria-expanded", String(open));
      launcher.setAttribute("aria-label", open ? config2.labels.close : unread > 0 ? (_a2 = config2.labels.unread[Math.min(unread, 10) - 1]) != null ? _a2 : config2.labels.open : config2.labels.open);
      badge.hidden = open || unread === 0;
      badge.textContent = unread > 9 ? "9+" : String(unread);
      rootEl.classList.toggle("is-open", open);
    };
    const tab = config2.tab && ((_a = window.evoSupportTab) == null ? void 0 : _a.call(window, config2.tab));
    const inTab = () => !!tab && tab.taken();
    let told = false;
    const tell = () => {
      const now2 = panelHost.isOpen();
      if (now2 !== told) listeners.forEach((listener) => listener(told = now2));
    };
    const panelHost = {
      config: config2,
      root: slot,
      shadow,
      isOpen: () => inTab() ? tab.inView() : open,
      setOpen: (next) => {
        if (inTab()) {
          if (next) tab.open();
          return;
        }
        if (open === next) return;
        open = next;
        if (open) hideTeaser(true);
        draw();
        tell();
        if (!open) launcher.focus();
      },
      setUnread: (count) => {
        unread = Math.max(0, count);
        tab == null ? void 0 : tab.unread(unread);
        draw();
      },
      onToggle: (listener) => {
        listeners.push(listener);
      },
      sound: () => {
        if (!tab) return false;
        tab.sound();
        return true;
      },
      tabbed: inTab,
      tabStatus: (online, waiting) => tab == null ? void 0 : tab.status(online, waiting),
      tabSection: () => inTab() && tab.active() ? tab.section() : null,
      showTab: (section) => {
        if (inTab() && tab.active() && tab.section() !== section) tab.open(section);
      },
      side: tab ? tab.side : void 0,
      tabSplit: () => inTab() && tab.split()
    };
    side = panelHost.side;
    scheme();
    const script = (src, ordered) => new Promise((resolve, reject) => {
      const tag = document.createElement("script");
      tag.src = src;
      tag.async = !ordered;
      tag.onload = () => resolve();
      tag.onerror = () => reject(new Error(src));
      document.head.appendChild(tag);
    });
    const load = () => {
      if (!loading) {
        const visitor = !config2.nonce && !window.wordplusVisitor && config2.visitor;
        if (visitor) document.head.appendChild(Object.assign(document.createElement("link"), { rel: "preload", as: "script", href: visitor.script }));
        if (config2.words) script(config2.words, true).catch(() => void 0);
        loading = script(config2.panel, true).then(() => {
          var _a2;
          return (_a2 = window.evoSupportPanel) == null ? void 0 : _a2.mount(panelHost);
        });
        loading.catch(() => {
          loading = null;
        });
      }
      return loading;
    };
    rootEl.addEventListener("pointerover", load);
    rootEl.addEventListener("focusin", load);
    tab == null ? void 0 : tab.start({
      host,
      changed: () => {
        var _a2, _b2;
        if (inTab()) open = false;
        draw();
        const section = panelHost.tabSection();
        if (section) (_a2 = panelHost.toSection) == null ? void 0 : _a2.call(panelHost, section);
        (_b2 = panelHost.toSplit) == null ? void 0 : _b2.call(panelHost, panelHost.tabSplit());
        tell();
        if (panelHost.isOpen() || section) void load().then(tell);
      }
    });
    let context = null;
    const opening = () => {
      var _a2;
      if (context == null ? void 0 : context.help) (_a2 = panelHost.help) == null ? void 0 : _a2.call(panelHost, context.help, true);
    };
    launcher.addEventListener("click", () => {
      if (window.evoSupportPanel && loading) {
        if (!open) opening();
        panelHost.setOpen(!open);
        return;
      }
      void load().then(() => {
        opening();
        panelHost.setOpen(true);
      });
    });
    const fired = [];
    config2.trigger = (name) => void fired.push(String(name));
    window.evoSupportBubble = {
      open: (asked) => load().then(() => {
        var _a2;
        if (asked == null ? void 0 : asked.help) (_a2 = panelHost.help) == null ? void 0 : _a2.call(panelHost, asked.help);
        panelHost.setOpen(true);
      }),
      context: (next) => {
        context = next;
      },
      load,
      isOpen: () => panelHost.isOpen(),
      invite: (invitation, closed) => {
        hideTeaser(false);
        void load().then(() => {
          var _a2, _b2;
          return (_b2 = (_a2 = window.evoSupportPanel) == null ? void 0 : _a2.invite) == null ? void 0 : _b2.call(_a2, invitation, closed);
        });
      },
      fired: () => fired,
      host: panelHost
    };
    if (config2.visit) {
      const idle = (_b = window.requestIdleCallback) != null ? _b : ((fn) => window.setTimeout(fn, 1500));
      idle(() => void script(config2.visit.script).catch(() => void 0));
    }
    const memory = readMemory();
    panelHost.setUnread(memory.unread);
    const linked = config2.window || /[?&]evo-support=/.test(window.location.search) || /[#&]evo-support-check=/.test(window.location.hash);
    if (config2.teaser !== false && config2.welcome.trim() && !teaserDone() && memory.open.length === 0 && !memory.shown && !linked && (landed() || mayKeep(config2))) {
      teaser = make("div", "bsp-teaser");
      const card = make("button", "bsp-tcard");
      card.type = "button";
      const faces = make("span", "bsp-tfaces");
      faces.setAttribute("aria-hidden", "true");
      for (const face of config2.faces.slice(0, 2)) {
        const color = (_c = COLORS[(face.order % COLORS.length + COLORS.length) % COLORS.length]) != null ? _c : COLORS[0];
        const avatar = make("span", "bsp-tface", (face.name.trim().charAt(0) || "?").toLocaleUpperCase());
        avatar.style.background = "#" + color.slice(0, 6);
        avatar.style.color = "#" + color.slice(6);
        if (face.photo) {
          const photo = make("img", "");
          photo.alt = "";
          photo.src = face.photo;
          photo.onerror = () => photo.remove();
          avatar.appendChild(photo);
        }
        faces.appendChild(avatar);
      }
      card.append(faces, make("span", "", config2.welcome));
      card.addEventListener("click", () => launcher.click());
      const dismiss = make("button", "bsp-tx");
      dismiss.type = "button";
      dismiss.innerHTML = X;
      dismiss.setAttribute("aria-label", config2.labels.dismiss);
      dismiss.addEventListener("click", () => {
        hideTeaser(true, mayKeep(config2));
        launcher.focus();
      });
      teaser.append(card, dismiss);
      rootEl.insertBefore(teaser, launcher);
    }
    if (memory.open.length > 0 || memory.shown || linked) {
      void load().then(() => {
        if (memory.shown && !inTab() || linked) {
          panelHost.setOpen(true);
        }
      });
    }
  }
  var config = window.evoSupport;
  if (config) {
    if (document.body) {
      start(config);
    } else {
      document.addEventListener("DOMContentLoaded", () => start(config));
    }
  }
})();
