/*! Evo Support, the chat as a tab of Better Messages, readable. Built with esbuild from the TypeScript of the plugin, each part under a line naming the file it comes from. Sites load the minified copy beside it, tab.min.js. */
"use strict";
(() => {
  // ── packages/widget/src/tab.ts
  var NAMESPACE = "evo-support";
  var safely = (call) => {
    try {
      call();
    } catch {
    }
  };
  var WAIT = 4e3;
  var MESSENGER = ".bm-wrap-main";
  var PRINTED = `.bm-mini-widgets-wrap,#bm-mini-mobile-open,${MESSENGER}`;
  var seen = (selector) => {
    const node = document.querySelector(selector);
    return !!node && node.getClientRects().length > 0;
  };
  var paged = () => Array.from(document.querySelectorAll("[data-evo-support-open]")).some((node) => node.getClientRects().length > 0);
  var keysOf = (config) => config.help ? [config.key, config.help] : [config.key];
  function reached(config) {
    const any = (before) => keysOf(config).some((key) => seen(`${before}[data-tab="${key}"]`));
    const on = (bar) => config.bars.includes(bar);
    return !paged() && (on("mini") && (any(".bm-mini__tab") || seen(".bm-bubble-button")) || on("side") && (any('.bm-side-tabs[data-surface="side"] ') || any(".bm-inbox-rail__tab")) || on("mobile") && (any('.bm-side-tabs[data-surface="mobile"] ') || seen("#bm-mini-mobile-open:not(.bm-mobile-button-off)")));
  }
  function tabLink(config, hooks, now = Date.now) {
    const keys = keysOf(config);
    const sectionOf = (key) => key === config.help ? "help" : "chat";
    let bubble = null;
    let count = 0;
    let online = !!config.online;
    let waiting = 0;
    let taken = null;
    let decided = false;
    let since = 0;
    let checking = 0;
    const panels = new Set();
    let front = null;
    let watch = null;
    const rank = (surface) => surface === "mini" ? 1 : 0;
    const shown = () => Array.from(panels).filter((drawn) => drawn.panel.getAttribute("data-active") === "1");
    const pick = () => {
      var _a;
      return taken ? (_a = shown().sort((a, b) => rank(a.surface) - rank(b.surface))[0]) != null ? _a : null : null;
    };
    const side = document.createElement("div");
    side.id = "evo-support-side";
    side.className = "bsp-in-tab wp-exclude-emoji";
    side.style.cssText = "display:block;height:100%";
    let column = null;
    let split = false;
    let left = false;
    let asked = false;
    const gone = () => {
      column = null;
      left = true;
      place();
    };
    const place = () => {
      var _a, _b;
      const host = bubble == null ? void 0 : bubble.host;
      if (!host) return;
      front = pick();
      const main = (_a = front == null ? void 0 : front.main) != null ? _a : null;
      if (column && column !== main) {
        column.hide(host);
        column = null;
      }
      if (!front) left = false;
      let refused = false;
      if (main && !column && (front == null ? void 0 : front.key) === config.key && !left) {
        if (asked || !main.busy()) {
          if (main.show(host, gone)) column = main;
          else refused = true;
        } else {
          left = true;
        }
      }
      if ((front == null ? void 0 : front.key) === config.key) asked = false;
      split = !!main && !refused;
      const parent = split ? document.body : (_b = front == null ? void 0 : front.panel) != null ? _b : document.body;
      if (!column && host.parentNode !== parent) parent.appendChild(host);
      if (!split) side.remove();
      else if (side.parentNode !== front.panel) front.panel.appendChild(side);
      host.classList.toggle("bsp-in-tab", !!column || !split && !!front);
      host.classList.toggle("bsp-tab", !!taken);
      bubble == null ? void 0 : bubble.changed();
    };
    const ask = () => {
      left = false;
      asked = true;
      if ((front == null ? void 0 : front.key) === config.key) place();
    };
    const take = (next) => {
      if (next === taken) return;
      taken = next;
      place();
    };
    const decide = () => {
      checking = 0;
      const reach = reached(config);
      if (!reach && !decided && now() - since < WAIT && document.querySelector(PRINTED) && !paged()) {
        later(250);
        return;
      }
      decided = true;
      take(reach || shown().length > 0);
    };
    const later = (wait) => {
      if (!checking) checking = window.setTimeout(decide, wait);
    };
    const turned = () => {
      const next = shown().length > 0;
      if (next && !taken) {
        decided = true;
        take(true);
        return;
      }
      if (bubble && pick() === front) return;
      place();
    };
    const render = (key) => (panel, context) => {
      var _a;
      const drawn = { surface: String((_a = context == null ? void 0 : context.surface) != null ? _a : ""), key, panel, main: context == null ? void 0 : context.main };
      panels.add(drawn);
      (watch != null ? watch : watch = new MutationObserver(turned)).observe(panel, { attributes: true, attributeFilter: ["data-active"] });
      turned();
      return () => {
        panels.delete(drawn);
        if (front === drawn) place();
      };
    };
    safely(() => hooks.addFilter("better_messages_navigation_tabs", NAMESPACE, (tabs, surface) => {
      if (!Array.isArray(tabs) || !tabs.some((tab) => tab && keys.includes(tab.key))) return tabs;
      if (surface === "mini" && config.bars.includes("side") && document.querySelector(MESSENGER)) {
        return tabs.filter((tab) => !(tab && keys.includes(tab.key)));
      }
      return tabs.map((tab) => {
        var _a;
        return tab && keys.includes(tab.key) ? { ...tab, ...tab.key === config.key ? { badge: count + waiting, dot: online, dotLabel: ((_a = config.dot) != null ? _a : "%s").replace("%s", String(tab.label)), onClick: ask } : {}, footer: false, render: render(tab.key) } : tab;
      });
    }));
    let counted = false;
    safely(() => hooks.addAction("better_messages_update_unread", NAMESPACE, () => {
      if (counted) return;
      counted = true;
      safely(() => hooks.addFilter("better_messages_total_unread", NAMESPACE, (total) => (Number(total) || 0) + count + waiting));
    }));
    const refresh = () => {
      if (counted) safely(() => hooks.doAction("better_messages_refresh_total_unread"));
      safely(() => hooks.doAction("better_messages_refresh_navigation_tabs"));
    };
    return {
      start(given) {
        bubble = given;
        since = now();
        take(reached(config) || !!document.querySelector(PRINTED));
        decide();
        new MutationObserver(() => later(150)).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ["class", "hidden"] });
        window.addEventListener("resize", () => later(150));
        const tabs = keysOf(config).map((key) => `[data-tab="${key}"]`).join();
        const near = (event) => {
          var _a, _b;
          return ((_b = (_a = event.target).closest) == null ? void 0 : _b.call(_a, tabs)) && window.evoSupportBubble.load();
        };
        document.addEventListener("pointerover", near);
        document.addEventListener("focusin", near);
      },
      taken: () => !!taken,
      active: () => front !== null,
      inView: () => front !== null && (column !== null || !split),
      section: () => front ? sectionOf(front.key) : null,
      side,
      split: () => split,
      open(section = "chat") {
        if (section === "chat") ask();
        safely(() => hooks.doAction("better_messages_open_navigation_tab", section === "help" && config.help ? config.help : config.key));
      },
      unread(next) {
        next = Math.max(0, next);
        if (next === count) return;
        count = next;
        refresh();
      },
      status(on, next) {
        if (on === online && next === waiting) return;
        online = on;
        waiting = next;
        refresh();
      },
      sound() {
        var _a, _b, _c;
        const messenger = window.BetterMessages;
        if (config.sound) void ((_c = (_b = (_a = messenger == null ? void 0 : messenger.playMessageSound) == null ? void 0 : _a.call(messenger)) == null ? void 0 : _b.catch) == null ? void 0 : _c.call(_b, () => void 0));
      }
    };
  }
  window.evoSupportTab = (config) => {
    var _a;
    const hooks = (_a = window.wp) == null ? void 0 : _a.hooks;
    return hooks ? tabLink(config, hooks) : void 0;
  };
})();
