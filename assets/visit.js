/*! Evo Support, the check-ins of visitors browsing and the invitations, readable. Built with esbuild from the TypeScript of the plugin, each part under a line naming the file it comes from. Sites load the minified copy beside it, visit.min.js. It includes: @wordplus/sdk 1.4.7, GPL 2.0 or later. */
"use strict";
(() => {
  // ── ../../wordplus-sdk-worktrees/evo-1.0.0-b34948cb/browsing/src/follow.ts
  var EVERY = 2e4;
  function utm(search) {
    const params = new URLSearchParams(search);
    const out = {};
    for (const key of ["source", "medium", "campaign"]) {
      const value = params.get("utm_" + key);
      if (value) out[key] = value.slice(0, 100);
    }
    return out;
  }
  function referrer(before, origin) {
    return before && !before.startsWith(origin) ? before.slice(0, 500) : "";
  }
  function details() {
    var _a2;
    let timezone = "";
    try {
      timezone = (_a2 = Intl.DateTimeFormat().resolvedOptions().timeZone) != null ? _a2 : "";
    } catch {
      timezone = "";
    }
    return { language: typeof navigator !== "undefined" && navigator.language || "", timezone };
  }
  function follow(options) {
    var _a2, _b, _c, _d;
    const doc = (_a2 = options.document) != null ? _a2 : document;
    const win = (_b = options.window) != null ? _b : window;
    const page = (_c = options.page) != null ? _c : (() => ({
      url: win.location.href,
      title: doc.title,
      referrer: referrer(doc.referrer, win.location.origin),
      utm: utm(win.location.search),
      details: details()
    }));
    let every = (_d = options.every) != null ? _d : EVERY;
    let stopped = false;
    let busy = false;
    let timer = 0;
    const stop = () => {
      stopped = true;
      if (timer) win.clearInterval(timer);
      timer = 0;
      doc.removeEventListener("visibilitychange", visible);
    };
    const start = () => {
      if (timer) win.clearInterval(timer);
      timer = win.setInterval(() => void checkIn2(), every);
    };
    async function checkIn2() {
      var _a3;
      if (stopped || busy || doc.visibilityState !== "visible") return;
      busy = true;
      try {
        const answer = await options.send(page());
        if (answer.follow === false) stop();
        const wanted = Number(answer.every) * 1e3;
        if (!stopped && wanted >= 5e3 && wanted !== every) {
          every = wanted;
          start();
        }
        (_a3 = options.onAnswer) == null ? void 0 : _a3.call(options, answer);
      } catch {
      } finally {
        busy = false;
      }
    }
    function visible() {
      if (doc.visibilityState === "visible") void checkIn2();
    }
    doc.addEventListener("visibilitychange", visible);
    start();
    void checkIn2();
    return {
      checkIn: checkIn2,
      stop,
      get stopped() {
        return stopped;
      }
    };
  }

  // ── packages/chat/src/rooms.ts
  var PREFIX = "evo-support";
  var cloudRoom = (room) => room === "team" ? PREFIX + "-team" : PREFIX + ":" + room;
  function loadScript(src) {
    var _a2;
    const loaded = (_a2 = loadScript.done) != null ? _a2 : loadScript.done = new Map();
    const known2 = loaded.get(src);
    if (known2) return known2;
    const done = new Promise((resolve, reject) => {
      const tag = document.createElement("script");
      tag.src = src;
      tag.async = true;
      tag.onload = () => resolve();
      tag.onerror = () => {
        loaded.delete(src);
        reject(new Error(src));
      };
      document.head.appendChild(tag);
    });
    loaded.set(src, done);
    return done;
  }
  function give([rooms, kept], config2) {
    var _a2, _b, _c, _d, _e, _f, _g;
    if (kept === config2) return;
    kept.grants = [...(_a2 = kept.grants) != null ? _a2 : [], ...(_b = config2.grants) != null ? _b : []];
    (_e = rooms.keyring) == null ? void 0 : _e.add((_d = (_c = config2.keys) == null ? void 0 : _c.entries) != null ? _d : [], "page");
    (_g = rooms.carry) == null ? void 0 : _g.call(rooms, { grants: (_f = config2.grants) != null ? _f : [] });
  }
  function dropGrant(token) {
    var _a2, _b, _c;
    if (!token) return;
    const w = window;
    for (const settings2 of [(_a2 = w.evoSupportPageRooms) == null ? void 0 : _a2[1], (_b = w.evoSupportRooms) == null ? void 0 : _b[1]]) {
      for (const grant of (_c = settings2 == null ? void 0 : settings2.grants) != null ? _c : []) {
        if ((grant == null ? void 0 : grant.token) === token) grant.exp = 0;
      }
    }
  }
  function withGrant(page, grant) {
    var _a2, _b, _c;
    if (!(grant == null ? void 0 : grant.token)) return page;
    const keys = page.config.keys;
    return {
      ...page,
      config: {
        ...page.config,
        grants: [...(_a2 = page.config.grants) != null ? _a2 : [], { token: grant.token, exp: grant.exp, rooms: grant.rooms }],
        keys: { ...keys != null ? keys : {}, entries: [...(_b = keys == null ? void 0 : keys.entries) != null ? _b : [], ...(_c = grant.keys) != null ? _c : []], ...grant.identity ? { identity: grant.identity } : {} }
      }
    };
  }
  function ownRooms() {
    var _a2;
    return (_a2 = window.evoSupportRooms) != null ? _a2 : null;
  }
  async function loadRooms(page, headers, visitor) {
    var _a2, _b, _c, _d, _e, _f, _g, _h;
    const w = window;
    const config2 = JSON.parse(JSON.stringify(page.config));
    for (const part of ["auth", "calls", "keys"]) {
      if (config2[part]) config2[part].headers = { ...(_a2 = config2[part].headers) != null ? _a2 : {}, ...headers };
    }
    const embedded = config2.embedded;
    const made = () => {
      const own = embedded ? ownRooms() : w.evoSupportPageRooms;
      if (own) give(own, config2);
      return own == null ? void 0 : own[0];
    };
    const before = made();
    if (before) return before;
    if (!embedded) w.wordplusRealtimeConfig = config2;
    else if (visitor) config2.visitor = visitor;
    if (!w.wordplusRealtimeClient) await loadScript(page.script);
    const meanwhile = made();
    if (meanwhile) return meanwhile;
    const rt = (_e = embedded ? (_c = (_b = w.wordplusRealtimeClient) == null ? void 0 : _b.rooms) == null ? void 0 : _c.call(_b, config2) : (_d = w.wordplusRealtimeClient) == null ? void 0 : _d.page(config2)) != null ? _e : null;
    if (rt) {
      if (embedded) w.evoSupportRooms = [rt, config2];
      else w.evoSupportPageRooms = [rt, config2];
      (_h = rt.keyring) == null ? void 0 : _h.add((_g = (_f = config2.keys) == null ? void 0 : _f.entries) != null ? _g : [], "page");
    }
    return rt;
  }

  // ── packages/widget/src/config.ts
  var WHO_ANSWERS = "evo-support-who-answers";
  var MEMORY = "evo-support";
  function readMemory() {
    var _a2;
    try {
      const value = JSON.parse((_a2 = window.localStorage.getItem(MEMORY)) != null ? _a2 : "null");
      if (value && Array.isArray(value.open)) {
        return { open: value.open.filter((id) => typeof id === "number"), unread: Number(value.unread) || 0, shown: !!value.shown, home: !!value.home, ...value.last ? { last: Number(value.last) } : {} };
      }
    } catch {
    }
    return { open: [], unread: 0, shown: false, home: false };
  }
  function mayKeep(config2) {
    var _a2;
    const has = window.wp_has_consent;
    try {
      return !!(config2.visit && !config2.visit.consent) || !!(config2.website ? (_a2 = window.EvoSupport) == null ? void 0 : _a2.agreed : typeof has == "function" && (has("statistics") || has("marketing"))) || localStorage[MEMORY] != null;
    } catch {
      return false;
    }
  }

  // ── packages/widget/src/registry.ts
  var TOKEN = /^[1-9][0-9]{0,18}\.[A-Za-z0-9_-]{16,128}$/;
  function registry(config2) {
    var _a2;
    if (!config2.website || !config2.visitor) return window.wordplusVisitor;
    return (_a2 = window.evoSupportVisitor) != null ? _a2 : window.evoSupportVisitor = websiteVisitor(config2.visitor.endpoint, config2.rest);
  }
  function storageKey(rest) {
    let host = rest;
    try {
      host = new URL(rest).host;
    } catch {
    }
    return "evo-support-visitor@" + host;
  }
  function websiteVisitor(endpoint, rest) {
    const key = storageKey(rest);
    let held = "";
    let asking2 = null;
    const token = () => {
      var _a2;
      try {
        const kept = (_a2 = window.localStorage.getItem(key)) != null ? _a2 : "";
        if (TOKEN.test(kept)) return kept;
      } catch {
      }
      return held;
    };
    const id = () => {
      const kept = token();
      return kept ? -Number(kept.slice(0, kept.indexOf("."))) : 0;
    };
    const headers = () => {
      const kept = token();
      return kept ? { "X-WordPlus-Visitor": kept } : {};
    };
    const keep2 = (given) => {
      if (typeof given !== "string" || !TOKEN.test(given)) return false;
      held = given;
      try {
        window.localStorage.setItem(key, given);
      } catch {
      }
      return true;
    };
    const ensure = () => {
      if (id() < 0) return Promise.resolve(id());
      if (asking2) return asking2;
      asking2 = fetch(endpoint, { method: "POST", credentials: "omit", headers: { "Content-Type": "application/json" }, body: "{}" }).then(async (response) => {
        var _a2, _b;
        const answer = await response.json().catch(() => null);
        if (id() < 0) return id();
        if (!response.ok || !keep2(String((_a2 = answer == null ? void 0 : answer.token) != null ? _a2 : ""))) throw new Error("wordplus-visitor: " + ((_b = answer == null ? void 0 : answer.code) != null ? _b : response.status));
        return id();
      }).finally(() => {
        asking2 = null;
      });
      return asking2;
    };
    const forget = () => {
      held = "";
      try {
        window.localStorage.removeItem(key);
      } catch {
      }
    };
    return { token, id, headers, ensure, keep: keep2, forget };
  }
  function samePerson(config2) {
    var _a2, _b, _c, _d, _e;
    const page = window.EvoSupport;
    if (!config2.website || !page || !("user" in page)) return;
    const who = String((_b = (_a2 = page.user) == null ? void 0 : _a2.email) != null ? _b : "").trim().toLowerCase();
    const key = storageKey(config2.rest) + "#who";
    try {
      const was = (_c = window.localStorage.getItem(key)) != null ? _c : "";
      if (was && was !== who) (_e = (_d = registry(config2)) == null ? void 0 : _d.forget) == null ? void 0 : _e.call(_d);
      if (who) window.localStorage.setItem(key, who);
      else window.localStorage.removeItem(key);
    } catch {
    }
  }

  // ── packages/widget/src/sight.ts
  var SIGHT_STATES = ["hidden", "unfocused", "active"];
  var SIGHT = "evo-support-sight";
  var SIGHT_REFRESH = 3e3;
  var SIGHT_FRESH = 1e4;
  function pageState(doc = document) {
    if (doc.visibilityState !== "visible") return "hidden";
    return doc.hasFocus() ? "active" : "unfocused";
  }
  function read() {
    var _a2;
    try {
      const value = JSON.parse((_a2 = window.localStorage.getItem(SIGHT)) != null ? _a2 : "null");
      return value && typeof value === "object" ? value : {};
    } catch {
      return {};
    }
  }
  function write(entries) {
    try {
      window.localStorage.setItem(SIGHT, JSON.stringify(entries));
    } catch {
    }
  }
  function noteSight(page, state, now = Date.now()) {
    const entries = read();
    const mine = entries[page];
    if (mine && mine.state === state && (state === "hidden" || now - Number(mine.at) < SIGHT_REFRESH)) return;
    for (const [id, entry] of Object.entries(entries)) {
      if (id !== page && (!entry || now - Number(entry.at) > SIGHT_FRESH * 6)) delete entries[id];
    }
    entries[page] = { state, at: now };
    write(entries);
  }
  function browserSight(page, own, now = Date.now()) {
    let best = own;
    for (const [id, entry] of Object.entries(read())) {
      if (id === page || !entry || now - Number(entry.at) > SIGHT_FRESH) continue;
      if (SIGHT_STATES.indexOf(entry.state) > SIGHT_STATES.indexOf(best)) best = entry.state;
    }
    return best;
  }

  // ── packages/widget/src/who-answers.ts
  function liveAnswers(online, heard2) {
    let last = null;
    const gone = new Set();
    const keep2 = (ids) => ids.filter((id) => !gone.has(String(id)));
    const tell = () => {
      if (!last) return;
      const here2 = keep2(last.here);
      const by = last.by ? Object.fromEntries(Object.entries(last.by).map(([department, ids]) => [department, keep2(ids)])) : null;
      heard2({ online: last.online && here2.length > 0, here: here2, by });
    };
    online == null ? void 0 : online.on("change", ({ id, online: on }) => {
      if (on ? gone.delete(id) : !gone.has(id) && !!gone.add(id)) tell();
    });
    return (said2) => {
      var _a2;
      last = said2;
      online == null ? void 0 : online.watch([...new Set([...said2.here, ...Object.values((_a2 = said2.by) != null ? _a2 : {}).flat()])]);
      tell();
    };
  }

  // ── packages/widget/src/visit.ts
  var LIMITS = "evo-support-invites";
  var DAY = 864e5;
  var VISIT_GAP = 18e5;
  var QUIET = 6e4;
  var config = window.evoSupport;
  var settings = config.visit;
  var bubble = window.evoSupportBubble;
  var visit = null;
  var team = [];
  var answering = null;
  var website = "site";
  var _a;
  var facts = { ...(_a = config.facts) != null ? _a : {} };
  var following = false;
  var checkedIn = false;
  var watching = false;
  var showing = false;
  var asking = false;
  var quietUntil = 0;
  var scrolled = 0;
  var leaving = false;
  var pageStart = Date.now();
  var here = () => window.location.href.split("#")[0];
  var address = here();
  var movedHere = false;
  var SETTLE = 300;
  function pageTitle() {
    return movedHere ? document.title : config.page.title || document.title;
  }
  function limits() {
    var _a2;
    try {
      const value = JSON.parse((_a2 = window.localStorage.getItem(LIMITS)) != null ? _a2 : "null");
      if (value && typeof value === "object") return { visit: Number(value.visit) || 0, at: Number(value.at) || 0, closed: Number(value.closed) || 0 };
    } catch {
    }
    return { visit: 0, at: 0, closed: 0 };
  }
  function keep(change) {
    try {
      window.localStorage.setItem(LIMITS, JSON.stringify({ ...limits(), ...change }));
    } catch {
    }
  }
  async function known() {
    if (config.nonce || !config.visitor) return;
    if (!config.website && !window.wordplusVisitor) {
      window.wordplusVisitorConfig = { endpoint: config.visitor.endpoint };
      await new Promise((resolve, reject) => {
        const tag = document.createElement("script");
        tag.src = config.visitor.script;
        tag.onload = () => resolve();
        tag.onerror = () => reject(new Error("registry"));
        document.head.appendChild(tag);
      });
    }
  }
  function keepGuest(answer) {
    var _a2, _b, _c, _d;
    if (!answer.token) return true;
    const kept = (_b = (_a2 = registry(config)) == null ? void 0 : _a2.token()) != null ? _b : "";
    if (kept && kept !== answer.token) return false;
    (_d = (_c = registry(config)) == null ? void 0 : _c.keep) == null ? void 0 : _d.call(_c, answer.token);
    return true;
  }
  async function checkIn() {
    const answer = await send();
    return keepGuest(answer) ? answer : send();
  }
  async function post(path, body, keepalive = false) {
    var _a2, _b;
    const headers = { "Content-Type": "application/json", Accept: "application/json", ...(_b = (_a2 = registry(config)) == null ? void 0 : _a2.headers()) != null ? _b : {} };
    if (config.nonce) headers["X-WP-Nonce"] = config.nonce;
    const response = await fetch(config.rest + path, { method: "POST", headers, body: JSON.stringify(body), credentials: "same-origin", keepalive });
    if (!response.ok) throw new Error(String(response.status));
    return response.json();
  }
  function leave() {
    if (!visit || joined || !followed) return;
    post("chat/visit/leave", { page: PAGE_ID }, true).catch(() => void 0);
  }
  var PAGE_ID = Math.random().toString(36).slice(2, 12);
  var followed = true;
  var wasOpen = false;
  var OPENED_IN = "evo-support-opened";
  function toldIn() {
    try {
      return Number(window.localStorage.getItem(OPENED_IN)) || 0;
    } catch {
      return 0;
    }
  }
  var toldOpen = -Infinity;
  var OPENED_EVERY = 6e4;
  function watchOpen(now = Date.now()) {
    if (!visit) return;
    const open = bubble.isOpen();
    if (open && !wasOpen && now - toldOpen >= OPENED_EVERY) {
      toldOpen = now;
      try {
        window.localStorage.setItem(OPENED_IN, String(visit.id));
      } catch {
      }
      void post("chat/visit/opened", {}).catch(() => void 0);
    }
    wasOpen = open;
  }
  async function send() {
    var _a2, _b;
    if (config.website && settings.consent && !((_a2 = window.EvoSupport) == null ? void 0 : _a2.agreed)) throw new Error("consent");
    samePerson(config);
    const user = config.website ? (_b = window.EvoSupport) == null ? void 0 : _b.user : null;
    try {
      await known();
      return await post("chat/visit", {
        ...(user == null ? void 0 : user.email) ? { user: { name: user.name, email: user.email, signature: user.signature } } : {},
        url: window.location.href,
        title: pageTitle(),
        kind: movedHere ? void 0 : config.page.type,
        referrer: referrer(document.referrer, window.location.origin),
        utm: utm(window.location.search),
        details: details(),
        page: PAGE_ID,
        ...config.realtime ? { sight: browserSight(PAGE_ID, pageState()) } : {}
      });
    } finally {
      checkedIn = true;
    }
  }
  function heard(answer) {
    var _a2, _b, _c, _d;
    keepGuest(answer);
    if (!visit) wasOpen = readMemory().shown && toldIn() === ((_a2 = answer.visit) == null ? void 0 : _a2.id);
    visit = answer.visit;
    followed = answer.follow !== false;
    team = (_b = answer.team) != null ? _b : [];
    website = (_c = answer.website) != null ? _c : website;
    facts = { ...facts, ...(_d = answer.facts) != null ? _d : {} };
    offer(answer.invite);
  }
  function offer(invite) {
    if (invite && !showing) {
      showing = true;
      forgetAnswer();
      bubble.invite({ ...invite, page: pageTitle() }, closed);
      if (!invite.shown) void post("chat/invite", { visit: invite.visit, action: "shown" }).catch(() => void 0);
    }
  }
  function closed(invitation) {
    keep({ closed: Date.now() });
    if (invitation.visit > 0) void post("chat/invite", { visit: invitation.visit, action: "closed" }).catch(() => void 0);
  }
  function isPhone() {
    return window.matchMedia("(max-width: 767px)").matches || /Mobi|Android/i.test(navigator.userAgent);
  }
  function inCountry(value) {
    var _a2;
    const code = (_a2 = visit == null ? void 0 : visit.country) != null ? _a2 : "";
    const wanted = value.trim().toLowerCase();
    if (!code || !wanted) return false;
    if (wanted === code.toLowerCase()) return true;
    try {
      return [config.locale, "en"].some((lang) => {
        var _a3;
        return ((_a3 = new Intl.DisplayNames([lang], { type: "region" }).of(code)) != null ? _a3 : "").toLowerCase() === wanted;
      });
    } catch {
      return false;
    }
  }
  function holds(type, value, now = Date.now()) {
    var _a2, _b;
    const number = Number(value) || 0;
    switch (type) {
      case "page":
        return config.page.type === value;
      case "url":
        return String(value) !== "" && window.location.href.includes(String(value));
      case "timeOnPage":
        return (now - pageStart) / 1e3 >= number;
      case "pages":
        return ((_a2 = visit == null ? void 0 : visit.count) != null ? _a2 : 0) >= number;
      case "timeOnSite":
        return !!visit && (now - visit.startedAt) / 6e4 >= number;
      case "source":
        return (visit == null ? void 0 : visit.source) === value;
      case "visit":
        return !!visit && value === "first" === visit.first;
      case "country":
        return inCountry(String(value));
      case "device":
        return value === "phone" === isPhone();
      case "scroll":
        return scrolled >= number;
      case "leaving":
        return leaving;
      case "event":
        return bubble.fired().includes(String(value));
    }
    const condition = ((_b = config.conditions) != null ? _b : []).find((c) => c.key === type);
    if (!condition) return false;
    const fact = facts[condition.fact];
    switch (condition.compare) {
      case "atLeast":
        return Number(fact) >= number;
      case "atMost":
        return Number(fact) <= number;
      case "isNot":
        return String(fact) !== String(value);
      case "contains":
        return String(fact != null ? fact : "").includes(String(value));
      default:
        return String(fact) === String(value);
    }
  }
  function allowed(now) {
    const kept = limits();
    if (settings.skipClosed && now - kept.closed < 7 * DAY) return false;
    if (settings.once === "visit") return visit && kept.visit ? kept.visit !== visit.id : now - kept.at >= VISIT_GAP;
    return now - kept.at >= (settings.once === "week" ? 7 : 1) * DAY;
  }
  async function ask(rule, member) {
    var _a2, _b;
    asking = true;
    try {
      const answer = await post("chat/invite/ask", { rule: rule.id, visit: (_a2 = visit == null ? void 0 : visit.id) != null ? _a2 : 0, user: (_b = member == null ? void 0 : member.id) != null ? _b : 0 });
      if (!answer.invite || showing || bubble.isOpen()) {
        quietUntil = Date.now() + QUIET;
        return;
      }
      showing = true;
      keep({ visit: answer.invite.visit, at: Date.now() });
      bubble.invite({ ...answer.invite, page: pageTitle() }, closed);
    } catch {
      quietUntil = Date.now() + QUIET;
    } finally {
      asking = false;
    }
  }
  function check(now = Date.now()) {
    var _a2;
    if (showing || asking || now < quietUntil || bubble.isOpen() || readMemory().open.length > 0) return;
    if (!mayKeep(config)) return;
    if (following && !checkedIn) return;
    if (!allowed(now)) return;
    for (const rule of settings.rules) {
      if (!rule.conditions.every((c) => holds(c.type, c.value, now))) continue;
      const member = (_a2 = team[0]) != null ? _a2 : null;
      const from = rule.from === "assistant" || rule.from === "either" && visit && !member ? "assistant" : rule.from;
      if (from === "team" && visit && !member || from === "assistant" && !config.bot.on) continue;
      void ask(rule, member);
      return;
    }
  }
  var PERSON = "evo-support-person";
  var PERSON_AFTER = 5e3;
  function person(now = Date.now()) {
    if (!settings.people) return Promise.resolve();
    if (navigator.webdriver) return new Promise(() => void 0);
    try {
      if (now - (Number(window.localStorage.getItem(PERSON)) || 0) < VISIT_GAP) return Promise.resolve();
    } catch {
    }
    return new Promise((resolve) => {
      const kinds = ["pointermove", "pointerdown", "keydown", "touchstart", "wheel"];
      let since = 0;
      const done = () => {
        kinds.forEach((kind) => window.removeEventListener(kind, used, true));
        window.clearInterval(looking);
        keepPerson();
        resolve();
      };
      const used = (event) => {
        if (event.isTrusted) done();
      };
      kinds.forEach((kind) => window.addEventListener(kind, used, { capture: true, passive: true }));
      const looking = window.setInterval(() => {
        since = document.visibilityState === "visible" && document.hasFocus() ? since + 1e3 : 0;
        if (since >= PERSON_AFTER) done();
      }, 1e3);
    });
  }
  function keepPerson() {
    try {
      window.localStorage.setItem(PERSON, String(Date.now()));
    } catch {
    }
  }
  function follow2() {
    if (following || !settings.browsing) return;
    following = true;
    void person().then(followPerson);
  }
  function followPerson() {
    if (settings.people) keepPerson();
    window.addEventListener("pagehide", leave);
    window.setInterval(() => {
      watchOpen();
      watchAddress();
      watchSight();
    }, 1e3);
    if (config.realtime) {
      watchSight();
      for (const kind of ["focus", "blur"]) window.addEventListener(kind, () => watchSight());
      document.addEventListener("visibilitychange", () => watchSight());
    }
    window.addEventListener("pageshow", (event) => {
      if (event.persisted && visit) void send().then(heard).catch(() => void 0);
    });
    if (config.website) {
      let there = signedThere();
      document.addEventListener("evosupport", () => {
        if (signedThere() === there) return;
        there = signedThere();
        forgetAnswer();
        if (checkedIn) void checkIn().then(heard).catch(() => void 0);
      });
    }
    let page = null;
    const checkInHere = () => {
      const following2 = follow({
        send: checkIn,
        onAnswer: (answer) => {
          heard(answer);
          if (answer.room && config.realtime && !joined) {
            following2.stop();
            keepAnswer(answer);
            void join(answer.room, answer.grant, answer.pages, answer.duty);
          }
        }
      });
      page = following2;
    };
    checkInAgain = checkInHere;
    void known().catch(() => void 0).then(() => keptAnswer()).then(async (kept) => {
      var _a2;
      if (!kept) return checkInHere();
      checkedIn = true;
      heard(kept);
      said = "";
      if (!await join(kept.room, kept.grant, kept.pages, kept.duty, (_a2 = kept.at) != null ? _a2 : 0)) {
        forgetAnswer();
        joined = false;
        checkInHere();
      }
    });
    let hidden = 0;
    document.addEventListener("visibilitychange", () => {
      window.clearInterval(hidden);
      hidden = 0;
      if (document.visibilityState === "hidden" && !joined && page && !page.stopped) {
        hidden = window.setInterval(() => {
          if (joined || !page || page.stopped) return window.clearInterval(hidden);
          void send().then(heard).catch(() => void 0);
        }, HIDDEN_EVERY);
      }
    });
  }
  var KEPT = "evo-support-checked";
  function arrival() {
    const before = referrer(document.referrer, window.location.origin);
    const campaign = utm(window.location.search);
    return before || Object.keys(campaign).length > 0 ? [before, JSON.stringify(campaign), here()].join("|") : "";
  }
  function cart() {
    var _a2, _b;
    return (_b = (_a2 = /(?:^|;\s*)woocommerce_cart_hash=([^;]*)/.exec(document.cookie)) == null ? void 0 : _a2[1]) != null ? _b : "";
  }
  function whose() {
    var _a2, _b, _c, _d;
    return [config.rest, (_b = (_a2 = config.user) == null ? void 0 : _a2.email) != null ? _b : "", signedThere(), (_d = (_c = registry(config)) == null ? void 0 : _c.token()) != null ? _d : "", cart()].join("|");
  }
  function signedThere() {
    var _a2, _b, _c;
    const user = config.website ? (_a2 = window.EvoSupport) == null ? void 0 : _a2.user : null;
    return (user == null ? void 0 : user.email) ? [user.email, (_b = user.name) != null ? _b : "", (_c = user.signature) != null ? _c : ""].join("|") : "";
  }
  function keepAnswer(answer) {
    if (!answer.grant || !answer.room || !answer.duty || answer.invite) return forgetAnswer();
    try {
      const now = Date.now();
      const kept = { answer: { ...answer, token: void 0, invite: null }, at: now, seen: now, who: whose(), from: arrival() };
      window.localStorage.setItem(KEPT, JSON.stringify(kept));
    } catch {
    }
  }
  function changeKept(change) {
    var _a2, _b;
    try {
      const kept = JSON.parse((_a2 = window.localStorage.getItem(KEPT)) != null ? _a2 : "null");
      if (!((_b = kept == null ? void 0 : kept.answer) == null ? void 0 : _b.visit)) return;
      change(kept);
      window.localStorage.setItem(KEPT, JSON.stringify(kept));
    } catch {
    }
  }
  var pageKept = (count) => changeKept((kept) => {
    var _a2;
    kept.answer.visit.count = count;
    kept.seen = Math.max((_a2 = kept.seen) != null ? _a2 : kept.at, Date.now());
  });
  function heardTeam(data) {
    var _a2, _b;
    const said2 = data;
    const answers = (_a2 = said2 == null ? void 0 : said2.sites) == null ? void 0 : _a2[website];
    if (answers) answering == null ? void 0 : answering(answers);
    const faces = (_b = answers == null ? void 0 : answers.team) != null ? _b : said2 == null ? void 0 : said2.team;
    if (!Array.isArray(faces)) return;
    team = faces;
    changeKept((kept) => void (kept.answer.team = team));
  }
  function forgetAnswer() {
    try {
      window.localStorage.removeItem(KEPT);
    } catch {
    }
  }
  function keptAnswer(now = Date.now()) {
    var _a2, _b;
    if (!config.realtime) return null;
    let kept = null;
    try {
      kept = JSON.parse((_a2 = window.localStorage.getItem(KEPT)) != null ? _a2 : "null");
    } catch {
      return null;
    }
    const from = arrival();
    if (from && from !== (kept == null ? void 0 : kept.from)) return null;
    const answer = kept == null ? void 0 : kept.answer;
    if (!kept || !(answer == null ? void 0 : answer.room) || !answer.grant || !answer.duty || !answer.visit || kept.who !== whose()) return null;
    const ends = Math.min(((_b = kept.seen) != null ? _b : kept.at) + VISIT_GAP, answer.grant.exp * 1e3 - 6e4, answer.grant.identity ? answer.grant.identity.exp * 1e3 - 6e4 : Infinity);
    return now >= kept.at && now < ends ? answer : null;
  }
  function watchAddress(now = Date.now()) {
    const current = here();
    if (current === address) return;
    address = current;
    movedHere = true;
    pageStart = now;
    scrolled = 0;
    window.setTimeout(() => {
      if (here() === current) sayPage();
    }, SETTLE);
  }
  function sayPage() {
    if (said === here()) return;
    said = here();
    if (pagesRoom && pagesRoom.state !== "failed") {
      pagesRoom.emit("page", { url: window.location.href, title: pageTitle(), ...movedHere ? {} : { kind: config.page.type } });
      if (visit) {
        visit.count++;
        pageKept(visit.count);
      }
      return;
    }
    void send().then(heard).catch(() => void 0);
  }
  var sightSeen = "";
  var sightSince = 0;
  var sightWait = 0;
  var SIGHT_SAID = "evo-support-sight-said";
  var SIGHT_SETTLE_UP = 1e3;
  var SIGHT_SETTLE_DOWN = 4e3;
  function watchSight(now = Date.now()) {
    if (!config.realtime) return;
    const own = pageState();
    noteSight(PAGE_ID, own, now);
    const state = browserSight(PAGE_ID, own, now);
    if (state !== sightSeen) {
      sightWait = sightSeen === "" ? 0 : SIGHT_STATES.indexOf(state) > SIGHT_STATES.indexOf(sightSeen) ? SIGHT_SETTLE_UP : SIGHT_SETTLE_DOWN;
      sightSeen = state;
      sightSince = now;
    }
    if (!pagesRoom || pagesRoom.state === "failed" || !visit || now - sightSince < sightWait) return;
    const key = [pagesRoomName, visit.id, state].join(":");
    try {
      if (window.localStorage.getItem(SIGHT_SAID) === key) return;
    } catch {
    }
    if (sightSaid === key) return;
    sightSaid = key;
    try {
      window.localStorage.setItem(SIGHT_SAID, key);
    } catch {
    }
    pagesRoom.emit("sight", { state });
  }
  var sightSaid = "";
  var HIDDEN_EVERY = 3e4;
  var joined = false;
  var pagesRoom = null;
  var pagesRoomName = "";
  var said = here();
  var inRooms = null;
  var checkInAgain = null;
  var renewed = false;
  var RENEW = ["expired", "auth_failed", "bad_token"];
  function renew(error) {
    var _a2, _b, _c;
    if (renewed || !inRooms || (error == null ? void 0 : error.event) || !RENEW.includes((_a2 = error == null ? void 0 : error.code) != null ? _a2 : "")) return;
    renewed = true;
    forgetAnswer();
    dropGrant(inRooms.token);
    for (const name of inRooms.names) (_c = (_b = inRooms.rooms).leave) == null ? void 0 : _c.call(_b, name);
    inRooms = null;
    joined = false;
    pagesRoom = null;
    pagesRoomName = "";
    checkInAgain == null ? void 0 : checkInAgain();
  }
  async function join(room, grant, pages, duty, since = 0) {
    var _a2, _b, _c;
    joined = true;
    try {
      const visitor = registry(config);
      const rooms = await loadRooms(withGrant(config.realtime, grant), visitor ? visitor.headers() : {}, config.website && visitor ? () => visitor.token() : void 0);
      if (!rooms) return false;
      const names = [room, ...duty ? [duty] : [], ...pages ? [pages] : []].map(cloudRoom);
      inRooms = { rooms, names, token: (_a2 = grant == null ? void 0 : grant.token) != null ? _a2 : "" };
      const inRoom = rooms.join(cloudRoom(room));
      inRoom.on("error", renew);
      inRoom.on("invite", (invite) => offer(invite));
      inRoom.on("forget", forgetAnswer);
      if (since > 0) {
        void ((_b = inRoom.history) == null ? void 0 : _b.call(inRoom, { limit: 5 }).then((last) => {
          const news = last.events.filter((event) => event.at > since);
          if (news.some((event) => event.event === "forget")) return forgetAnswer();
          const invited = news.filter((event) => event.event === "invite" || event.event === "withdrawn").pop();
          if ((invited == null ? void 0 : invited.event) === "invite") offer(invited.data);
        }).catch(() => void 0));
      }
      if (duty) {
        answering != null ? answering : answering = liveAnswers(rooms.online, (answers) => {
          window.evoSupportWhoAnswers = { live: true, last: answers };
          window.dispatchEvent(new CustomEvent(WHO_ANSWERS, { detail: answers }));
        });
        const onDuty = rooms.join(cloudRoom(duty));
        onDuty.on("team", heardTeam);
        onDuty.on("error", renew);
        window.evoSupportWhoAnswers = { live: true, ...window.evoSupportWhoAnswers };
        void ((_c = onDuty.history) == null ? void 0 : _c.call(onDuty, { limit: 1 }).then((last) => {
          const said2 = last.events.filter((event) => event.event === "team").pop();
          if (said2) heardTeam(said2.data);
        }).catch(() => void 0));
      }
      if (pages) {
        const pagesIn = rooms.join(cloudRoom(pages));
        pagesIn.on("error", renew);
        pagesRoom = pagesIn;
        pagesRoomName = pages;
        sayPage();
        watchSight();
      }
      return true;
    } catch {
      return false;
    }
  }
  function watch() {
    if (watching || settings.rules.length === 0) return;
    watching = true;
    window.addEventListener(
      "scroll",
      () => {
        const height = document.documentElement.scrollHeight - window.innerHeight;
        scrolled = Math.max(scrolled, height > 0 ? Math.round(window.scrollY / height * 100) : 100);
      },
      { passive: true }
    );
    document.addEventListener("mouseout", (event) => {
      if (!event.relatedTarget && event.clientY <= 0) leaving = true;
    });
    window.setInterval(() => check(), 1e3);
  }
  watch();
  var hasConsent = window.wp_has_consent;
  if (!settings.consent) {
    follow2();
  } else if (config.website) {
    const agreed = () => {
      var _a2;
      if ((_a2 = window.EvoSupport) == null ? void 0 : _a2.agreed) follow2();
    };
    agreed();
    document.addEventListener("evosupport", agreed);
  } else if (typeof hasConsent === "function") {
    if (hasConsent("statistics") || hasConsent("marketing")) {
      follow2();
    }
    document.addEventListener("wp_listen_for_consent_change", (event) => {
      var _a2;
      const changed = (_a2 = event.detail) != null ? _a2 : {};
      if (changed.statistics === "allow" || changed.marketing === "allow") follow2();
    });
  }
})();
