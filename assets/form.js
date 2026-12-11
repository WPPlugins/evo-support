/*! Evo Support, a form of Evo Support, readable. Built with esbuild from the TypeScript of the plugin, each part under a line naming the file it comes from. Sites load the minified copy beside it, form.min.js. It includes: @wordplus/realtime-ui 1.2.0, MIT License, Copyright (c) 2026 WordPlus. */
"use strict";
(() => {
  var __defProp = Object.defineProperty;
  var __defNormalProp = (obj, key, value) => key in obj ? __defProp(obj, key, { enumerable: true, configurable: true, writable: true, value }) : obj[key] = value;
  var __publicField = (obj, key, value) => __defNormalProp(obj, typeof key !== "symbol" ? key + "" : key, value);

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/components/forms/core.ts
  var LIMITS = {
    forms: 50,
    fields: 100,
    options: 50,
    key: 64,
    pattern: 200,
    patternInput: 1e3,
    text: 1e3,
    paragraph: 1e4,
    email: 254,
    stars: 10,
    conditionDepth: 8,
    other: 200
  };
  var KINDS = [
    "text",
    "paragraph",
    "email",
    "phone",
    "number",
    "website",
    "dropdown",
    "one",
    "checkboxes",
    "many",
    "date",
    "time",
    "name",
    "address",
    "country",
    "rating",
    "scale",
    "files",
    "consent",
    "heading",
    "textblock",
    "divider",
    "page",
    "hidden"
  ];
  var LAYOUT_KINDS = ["heading", "textblock", "divider", "page"];
  var lengthOf = (text) => [...text].length;
  var isObject = (v) => typeof v === "object" && v !== null && !Array.isArray(v);
  var own = (map, key) => Object.prototype.hasOwnProperty.call(map, key);
  function isEmpty(v) {
    if (v === null || v === void 0) return true;
    if (typeof v === "string") return v.trim() === "";
    if (typeof v === "number") return !Number.isFinite(v);
    if (typeof v === "boolean") return !v;
    if (Array.isArray(v)) return v.every(isEmpty);
    if (isObject(v)) {
      if ("agreed" in v) return v.agreed !== true;
      return Object.values(v).every(isEmpty);
    }
    return true;
  }
  function numberOf(v) {
    if (typeof v === "number") return Number.isFinite(v) ? v : null;
    if (typeof v === "string" && /^\s*-?(\d+(\.\d*)?|\.\d+)\s*$/.test(v)) return parseFloat(v);
    return null;
  }
  var textOf = (v) => {
    if (typeof v === "string") return v.trim();
    if (typeof v === "number") return Number.isFinite(v) ? String(v) : "";
    if (v === true) return "1";
    return "";
  };
  var same = (a, b) => {
    const na = numberOf(a), nb = numberOf(b);
    if (na !== null && nb !== null) return na === nb;
    return textOf(a).toLowerCase() === textOf(b).toLowerCase();
  };
  var momentOf = (v) => {
    var _a, _b;
    const s = typeof v === "string" ? v.trim() : "";
    let m = /^(\d{4}-\d{2}-\d{2})$/.exec(s);
    if (m) return ["date", m[1]];
    m = /^(\d{2}):(\d{2})(?::(\d{2}))?$/.exec(s);
    if (m) return ["time", `${m[1]}:${m[2]}:${(_a = m[3]) != null ? _a : "00"}`];
    m = /^(\d{4}-\d{2}-\d{2})[T ](\d{2}):(\d{2})(?::(\d{2}))?$/.exec(s);
    if (m) return ["datetime", `${m[1]}T${m[2]}:${m[3]}:${(_b = m[4]) != null ? _b : "00"}`];
    return null;
  };
  function runTest(test, answer, value) {
    const list = Array.isArray(answer) ? answer : null;
    switch (test) {
      case "empty":
        return isEmpty(answer);
      case "filled":
        return !isEmpty(answer);
      case "is":
        if (list) return list.some((item) => same(item, value));
        if (isObject(answer)) return false;
        return same(answer, value);
      case "not":
        return !runTest("is", answer, value);
      case "in": {
        const values = Array.isArray(value) ? value : [value];
        if (list) return list.some((item) => values.some((one2) => same(item, one2)));
        if (isObject(answer)) return false;
        return values.some((one2) => same(answer, one2));
      }
      case "contains":
        if (list) return list.some((item) => same(item, value));
        if (isObject(answer)) return false;
        return textOf(answer).toLowerCase().includes(textOf(value).toLowerCase());
      case "over":
      case "under": {
        const a = list ? list.filter((item) => !isEmpty(item)).length : numberOf(answer);
        const b = numberOf(value);
        if (a === null || b === null) return false;
        return test === "over" ? a > b : a < b;
      }
      case "before":
      case "after": {
        const a = momentOf(answer), b = momentOf(value);
        if (!a || !b || a[0] !== b[0]) return false;
        return test === "before" ? a[1] < b[1] : a[1] > b[1];
      }
      default:
        return false;
    }
  }
  function layoutOf(form) {
    var _a;
    const pages = [];
    const byId = new Map();
    const pageOf = new Map();
    const sectionOf = new Map();
    let section = null;
    for (const field of Array.isArray(form.fields) ? form.fields : []) {
      if (!field || typeof field.id !== "string") continue;
      if (!byId.has(field.id)) byId.set(field.id, field);
      if (field.kind === "page") {
        pages.push({ id: field.id, name: (_a = field.name) != null ? _a : "", field, fields: [] });
        section = null;
        continue;
      }
      if (pages.length === 0) pages.push({ id: "", name: "", field: null, fields: [] });
      const page = pages[pages.length - 1];
      page.fields.push(field);
      if (field.kind === "heading") section = field.id;
      if (!pageOf.has(field.id)) {
        pageOf.set(field.id, page.id);
        sectionOf.set(field.id, field.kind === "heading" ? null : section);
      }
    }
    return { pages, byId, pageOf, sectionOf };
  }
  function pagesOf(form) {
    return layoutOf(form).pages;
  }
  var Reader = class {
    constructor(form, answers, layout = layoutOf(form)) {
      __publicField(this, "form", form);
      __publicField(this, "answers", answers);
      __publicField(this, "layout", layout);
      __publicField(this, "memo", new Map());
    }
    shown(id) {
      var _a;
      const known2 = this.memo.get(id);
      if (known2 !== void 0) return known2;
      const field = this.layout.byId.get(id);
      if (!field) return false;
      this.memo.set(id, false);
      let shown = true;
      if (field.kind !== "page") {
        const page = this.layout.pageOf.get(id);
        if (page) shown = this.shown(page);
        const section = this.layout.sectionOf.get(id);
        if (shown && section) shown = this.shown(section);
      }
      if (shown) shown = this.holds((_a = field.show) != null ? _a : null, 0);
      this.memo.set(id, shown);
      return shown;
    }
    read(path) {
      const dot = path.indexOf(".");
      const base = dot < 0 ? path : path.slice(0, dot);
      if (!this.layout.byId.has(base) || !this.shown(base) || !own(this.answers, base)) return void 0;
      const value = this.answers[base];
      if (dot < 0) return value;
      const part = path.slice(dot + 1);
      return isObject(value) && own(value, part) ? value[part] : void 0;
    }
    holds(condition, depth) {
      if (!condition || !isObject(condition)) return true;
      if (depth > LIMITS.conditionDepth) return false;
      const one2 = (item) => {
        if (!isObject(item)) return false;
        if ("all" in item || "any" in item) return this.holds(item, depth + 1);
        const test = item;
        if (typeof test.field !== "string" || typeof test.test !== "string") return false;
        return runTest(test.test, this.read(test.field), test.value);
      };
      if (Array.isArray(condition.all)) return condition.all.every(one2);
      if (Array.isArray(condition.any)) return condition.any.length === 0 || condition.any.some(one2);
      return true;
    }
  };
  function nextPage(form, pageId, answers) {
    return nextOf(new Reader(form, answers), pageId);
  }
  function nextOf(reader, pageId) {
    var _a, _b;
    const pages = reader.layout.pages;
    const at = pages.findIndex((page) => page.id === pageId);
    if (at < 0) return null;
    const pageShows = (index) => pages[index].field ? reader.shown(pages[index].id) : true;
    for (const rule of (_b = (_a = pages[at].field) == null ? void 0 : _a.next) != null ? _b : []) {
      if (!isObject(rule) || typeof rule.to !== "string") continue;
      const to = pages.findIndex((page) => page.id === rule.to);
      if (to <= at || !pageShows(to)) continue;
      if (reader.holds(rule.when, 0)) return pages[to].id;
    }
    for (let i = at + 1; i < pages.length; i++) if (pageShows(i)) return pages[i].id;
    return null;
  }
  function visible(form, answers) {
    return visibleOf(new Reader(form, answers));
  }
  function visibleOf(reader) {
    const pages = reader.layout.pages;
    const path = [];
    const first = pages.findIndex((page) => !page.field || reader.shown(page.id));
    let at = first < 0 ? null : pages[first].id;
    while (at !== null && !path.includes(at) && path.length < pages.length) {
      path.push(at);
      at = nextOf(reader, at);
    }
    const fields = [];
    for (const page of pages) {
      if (!path.includes(page.id)) continue;
      for (const field of page.fields) if (reader.shown(field.id) && !fields.includes(field.id)) fields.push(field.id);
    }
    return { pages: path, fields };
  }
  var PATTERN_UNSAFE = [
    /\(\?<[=!]/,
    /\(\?<[a-z]/i,
    /\(\?P/,
    /\\k</,
    /\\[1-9]/
  ];
  function slowPattern(pattern) {
    const opens = [];
    const marks = [];
    for (let i = 0; i < pattern.length; i++) {
      const c = pattern[i];
      if (c === "\\") {
        i++;
        continue;
      }
      if (c === "[") {
        for (i++; i < pattern.length && pattern[i] !== "]"; i++) if (pattern[i] === "\\") i++;
        continue;
      }
      if (c === "(") {
        opens.push(i);
        continue;
      }
      if (c === "+" || c === "*" || c === "{" || c === "|") {
        marks.push(i);
        continue;
      }
      if (c === ")") {
        const open = opens.pop();
        const next = pattern[i + 1];
        if (open !== void 0 && (next === "+" || next === "*" || next === "{") && marks.some((at) => at > open && at < i)) return true;
      }
    }
    return false;
  }
  function patternOf(pattern) {
    if (typeof pattern !== "string" || pattern === "" || lengthOf(pattern) > LIMITS.pattern) return null;
    if (PATTERN_UNSAFE.some((unsafe) => unsafe.test(pattern)) || slowPattern(pattern)) return null;
    try {
      return new RegExp("^(?:" + pattern + ")$", "u");
    } catch {
      return null;
    }
  }
  var SHAPES = {
    letters: /^[\p{L}\p{M}\s'’.-]+$/u,
    digits: /^[0-9]+$/,
    postcode: /^[A-Za-z0-9](?:[A-Za-z0-9 -]{0,8}[A-Za-z0-9])?$/
  };
  var EMAIL = /^[^\s@]+@[^\s@.]+(\.[^\s@.]+)+$/u;
  var WEBSITE = /^(https?:\/\/)?[\p{L}\p{N}-]+(\.[\p{L}\p{N}-]+)+(:\d{1,5})?([/?#]\S*)?$/u;
  var PHONE = /^\+?[0-9 ().-]+$/;
  var validDate = (s) => {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s);
    if (!m) return false;
    const y = +m[1], mo = +m[2], d = +m[3];
    if (mo < 1 || mo > 12 || d < 1) return false;
    const days = [31, y % 4 === 0 && y % 100 !== 0 || y % 400 === 0 ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31][mo - 1];
    return d <= days;
  };
  var validTime = (s) => /^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/.test(s);
  var minOf = (field) => {
    var _a, _b;
    return numberOf((_b = (_a = field.checks) == null ? void 0 : _a.min) != null ? _b : null);
  };
  var maxOf = (field) => {
    var _a, _b;
    return numberOf((_b = (_a = field.checks) == null ? void 0 : _a.max) != null ? _b : null);
  };
  var wholeIn = (n, from, to) => n !== null && Number.isInteger(n) && n >= from && n <= to;
  var otherTaken = (field) => field.other === true && (field.kind === "one" || field.kind === "checkboxes");
  function checkText(field, value) {
    var _a, _b, _c;
    if (typeof value !== "string" && typeof value !== "number") return "invalid";
    const text = String(value).trim();
    const length = lengthOf(text);
    const min = minOf(field), max = maxOf(field);
    const most = field.kind === "paragraph" ? LIMITS.paragraph : LIMITS.text;
    if (min !== null && length < min) return "too_short";
    if (length > (max !== null ? Math.min(max, most) : most)) return "too_long";
    const shape = (_b = (_a = field.checks) == null ? void 0 : _a.shape) != null ? _b : "";
    if (shape === "custom") {
      const pattern = patternOf((_c = field.checks) == null ? void 0 : _c.pattern);
      if (pattern && (length > LIMITS.patternInput || !pattern.test(text))) return "pattern";
    } else if (own(SHAPES, shape) && !SHAPES[shape].test(text)) {
      return shape;
    }
    return null;
  }
  function checkAnswer(field, value) {
    var _a, _b, _c, _d, _e, _f, _g;
    const kind = field.kind;
    if (LAYOUT_KINDS.includes(kind) || kind === "hidden") return null;
    const empty = kind === "name" && field.parts === 2 && field.required ? !isObject(value) || isEmpty(value.first) || isEmpty(value.last) : kind === "address" && field.required ? !isObject(value) || isEmpty(value.line) || isEmpty(value.city) || isEmpty(value.country) : isEmpty(value);
    if (empty) return field.required ? "required" : null;
    if (!KINDS.includes(kind)) return null;
    switch (kind) {
      case "text":
      case "paragraph":
        return checkText(field, value);
      case "email": {
        if (typeof value !== "string") return "invalid";
        const text = value.trim();
        return lengthOf(text) > LIMITS.email || !EMAIL.test(text) ? "email" : null;
      }
      case "phone": {
        if (typeof value !== "string") return "invalid";
        const text = value.trim();
        const digits = text.replace(/[^0-9]/g, "").length;
        return !PHONE.test(text) || digits < 6 || digits > 15 ? "phone" : null;
      }
      case "website": {
        if (typeof value !== "string") return "invalid";
        const text = value.trim();
        return text.length > 2e3 || !WEBSITE.test(text) ? "website" : null;
      }
      case "number": {
        const n = numberOf(value);
        if (n === null) return "number";
        const min = minOf(field), max = maxOf(field);
        if (min !== null && n < min) return "too_low";
        if (max !== null && n > max) return "too_high";
        return null;
      }
      case "date":
        return typeof value === "string" && validDate(value.trim()) ? null : "date";
      case "time":
        return typeof value === "string" && validTime(value.trim()) ? null : "time";
      case "dropdown":
      case "one": {
        if (typeof value !== "string" && typeof value !== "number") return "invalid";
        const options = (_a = field.options) != null ? _a : [];
        if (!options.length || options.some((option) => option.value === String(value))) return null;
        if (!otherTaken(field)) return "option";
        return lengthOf(String(value).trim()) > LIMITS.other ? "too_long" : null;
      }
      case "checkboxes":
      case "many": {
        if (!Array.isArray(value)) return "invalid";
        const picked = value.filter((item) => !isEmpty(item));
        const options = (_b = field.options) != null ? _b : [];
        if (picked.some((item) => typeof item !== "string" && typeof item !== "number")) return "option";
        const others = options.length > 0 ? picked.filter((item) => !options.some((option) => option.value === String(item))) : [];
        if (others.length > (otherTaken(field) ? 1 : 0)) return "option";
        if (others.some((item) => lengthOf(String(item).trim()) > LIMITS.other)) return "too_long";
        const min = minOf(field), max = maxOf(field);
        if (min !== null && picked.length < min) return "too_few";
        if (max !== null && picked.length > max) return "too_many";
        return null;
      }
      case "name": {
        if (typeof value === "string") return lengthOf(value.trim()) > 200 ? "too_long" : null;
        if (!isObject(value)) return "invalid";
        for (const part of [value.first, value.last]) {
          if (part !== void 0 && part !== null && typeof part !== "string") return "invalid";
          if (typeof part === "string" && lengthOf(part.trim()) > 100) return "too_long";
        }
        return null;
      }
      case "address": {
        if (!isObject(value)) return "invalid";
        for (const part of ["line", "city", "postcode", "region", "country"]) {
          const one2 = value[part];
          if (one2 !== void 0 && one2 !== null && typeof one2 !== "string") return "invalid";
          if (typeof one2 === "string" && lengthOf(one2.trim()) > 200) return "too_long";
        }
        const country = typeof value.country === "string" ? value.country.trim() : "";
        return country !== "" && !/^[A-Z]{2}$/.test(country) ? "country" : null;
      }
      case "country":
        return typeof value === "string" && /^[A-Z]{2}$/.test(value.trim()) ? null : "country";
      case "rating":
        return wholeIn(numberOf(value), 1, Math.max(1, Math.min(LIMITS.stars, (_c = field.most) != null ? _c : 5))) ? null : "rating";
      case "scale":
        return wholeIn(numberOf(value), (_d = field.from) != null ? _d : 0, (_e = field.to) != null ? _e : 10) ? null : "scale";
      case "files": {
        if (!Array.isArray(value)) return "invalid";
        if (value.some((id) => !(typeof id === "number" && Number.isInteger(id) && id > 0 || typeof id === "string" && /^[A-Za-z0-9_-]{1,64}$/.test(id)))) return "files";
        return value.length > ((_g = (_f = field.checks) == null ? void 0 : _f.most) != null ? _g : 5) ? "files_most" : null;
      }
      case "consent":
        return value === true || isObject(value) && value.agreed === true ? null : "invalid";
      default:
        return null;
    }
  }
  function checkAnswers(form, answers, pageId) {
    const reader = new Reader(form, answers);
    const errors = {};
    for (const id of visibleOf(reader).fields) {
      if (pageId !== void 0 && reader.layout.pageOf.get(id) !== pageId) continue;
      const error = checkAnswer(reader.layout.byId.get(id), own(answers, id) ? answers[id] : void 0);
      if (error) errors[id] = error;
    }
    return errors;
  }

  // ── packages/chat/src/email.ts
  var DOMAINS = {
    "gmial.com": "gmail.com",
    "gmal.com": "gmail.com",
    "gmai.com": "gmail.com",
    "gamil.com": "gmail.com",
    "gnail.com": "gmail.com",
    "gmail.co": "gmail.com",
    "gmail.con": "gmail.com",
    "gmaill.com": "gmail.com",
    "hotmial.com": "hotmail.com",
    "hotmal.com": "hotmail.com",
    "hotmai.com": "hotmail.com",
    "hotmail.con": "hotmail.com",
    "yahooo.com": "yahoo.com",
    "yaho.com": "yahoo.com",
    "yahoo.con": "yahoo.com",
    "outlok.com": "outlook.com",
    "outloo.com": "outlook.com",
    "outlook.con": "outlook.com",
    "iclod.com": "icloud.com",
    "icould.com": "icloud.com",
    "icloud.con": "icloud.com",
    "exmaple.com": "example.com",
    "gmx.ne": "gmx.net",
    "web.de.": "web.de"
  };
  function suggestEmail(text) {
    const value = text.trim();
    const at = value.lastIndexOf("@");
    if (at < 1) {
      return "";
    }
    const domain = value.slice(at + 1).toLowerCase();
    const fixed = DOMAINS[domain];
    return fixed ? value.slice(0, at + 1) + fixed : "";
  }

  // ── packages/widget/src/form/answers.ts
  var LAYOUT = ["heading", "textblock", "divider", "page"];
  var PARTS = ["line", "city", "postcode", "region", "country"];
  var NUMBERS = ["number", "rating", "scale"];
  var all = (form, name) => Array.from(form.querySelectorAll(`[name="${name}"]`));
  var one = (form, name) => form.querySelector(`[name="${name}"]`);
  function held(form, name) {
    var _a, _b;
    const first = one(form, name);
    if (!first) return "";
    if (first.type === "radio") return (_b = (_a = all(form, name).find((radio) => radio.checked)) == null ? void 0 : _a.value) != null ? _b : "";
    return first.value.trim();
  }
  function readAnswers(form, def, files) {
    var _a, _b;
    const out = {};
    for (const field of (_a = def.fields) != null ? _a : []) {
      const name = `lsf[${field.id}]`;
      let value;
      if (LAYOUT.includes(field.kind)) continue;
      if (field.kind === "files") {
        const count = files(field.id);
        value = count ? Array.from({ length: count }, (_, i) => "file" + (i + 1)) : void 0;
      } else if (field.kind === "checkboxes" || field.kind === "many") {
        const list = all(form, name + "[]").filter((box) => box.checked).map((box) => box.value);
        value = list.length ? list : void 0;
      } else if (field.kind === "name" && field.parts === 2) {
        const both = { first: held(form, name + "[first]"), last: held(form, name + "[last]") };
        value = both.first || both.last ? both : void 0;
      } else if (field.kind === "address") {
        const parts = {};
        for (const part of PARTS) parts[part] = held(form, `${name}[${part}]`);
        value = PARTS.slice(0, 4).some((part) => parts[part]) ? parts : void 0;
      } else if (field.kind === "consent") {
        value = ((_b = one(form, name)) == null ? void 0 : _b.checked) ? true : void 0;
      } else {
        const text = held(form, name);
        value = text === "" ? void 0 : NUMBERS.includes(field.kind) && text.trim() !== "" && Number.isFinite(Number(text)) ? Number(text) : text;
      }
      if (value !== void 0) out[field.id] = value;
    }
    return out;
  }
  function putAnswers(form, def, answers, onlyEmpty = false) {
    var _a;
    for (const field of (_a = def.fields) != null ? _a : []) {
      if (!(field.id in answers) || LAYOUT.includes(field.kind) || field.kind === "files" || field.kind === "hidden") continue;
      const value = answers[field.id];
      const name = `lsf[${field.id}]`;
      const set = (input, text) => {
        if (input && (!onlyEmpty || input.value.trim() === "")) input.value = String(text != null ? text : "");
      };
      if (field.kind === "checkboxes" || field.kind === "many") {
        const list = Array.isArray(value) ? value.map(String) : [];
        all(form, name + "[]").forEach((box) => box.checked = list.includes(box.value));
      } else if (field.kind === "name" && field.parts === 2 || field.kind === "address") {
        const parts = value && typeof value === "object" ? value : {};
        for (const part of field.kind === "name" ? ["first", "last"] : PARTS) if (part in parts) set(one(form, `${name}[${part}]`), parts[part]);
      } else if (field.kind === "consent") {
        const box = one(form, name);
        if (box) box.checked = value === true || typeof value === "object" && !!(value == null ? void 0 : value.agreed);
      } else {
        const first = one(form, name);
        if ((first == null ? void 0 : first.type) === "radio") all(form, name).forEach((radio) => radio.checked = radio.value === String(value));
        else set(first, value);
      }
    }
  }

  // ── packages/widget/src/form/index.ts
  async function captchaToken(handle, wait = 3e4) {
    if (!handle || !handle.ready()) return "";
    return Promise.race([handle.token().catch(() => ""), new Promise((resolve) => window.setTimeout(() => resolve(""), wait))]);
  }
  var CHECK = '<svg class="bspf-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M20 6 9 17l-5-5"/></svg>';
  var KEPT_FOR = 7 * 24 * 3600 * 1e3;
  var fill = (text, ...values) => {
    let next = 0;
    return text.replace(/%(?:(\d)\$)?[sd]|%%/g, (match, n) => {
      var _a;
      return match === "%%" ? "%" : String((_a = values[n ? Number(n) - 1 : next++]) != null ? _a : "");
    });
  };
  function controlId(field, base) {
    var _a, _b, _c;
    switch (field.kind) {
      case "name":
        return field.parts === 2 ? base + "-first" : base;
      case "address":
        return base + "-line";
      case "one":
        return field.shown === "dropdown" ? base : base + "-0";
      case "checkboxes":
        return base + "-0";
      case "many":
        return ((_b = (_a = field.options) == null ? void 0 : _a.length) != null ? _b : 0) >= 8 ? base + "-search" : base + "-0";
      case "rating":
        return base + "-1";
      case "scale":
        return `${base}-${Math.trunc((_c = field.from) != null ? _c : 0)}`;
      default:
        return base;
    }
  }
  var make = (tag, className, text) => {
    const el = document.createElement(tag);
    el.className = className;
    if (text !== void 0) el.textContent = text;
    return el;
  };
  var load = (src) => new Promise((resolve, reject) => {
    const tag = document.createElement("script");
    tag.src = src;
    tag.onload = () => resolve();
    tag.onerror = () => reject(new Error(src));
    document.head.appendChild(tag);
  });
  var pickKey = () => Array.from(crypto.getRandomValues(new Uint8Array(16)), (b) => b.toString(16).padStart(2, "0")).join("");
  async function known(config) {
    if (config.nonce || !config.visitor) return {};
    if (!window.wordplusVisitor) {
      window.wordplusVisitorConfig = { endpoint: config.visitor.endpoint };
      await load(config.visitor.script);
    }
    await window.wordplusVisitor.ensure();
    return window.wordplusVisitor.headers();
  }
  var store = () => {
    try {
      return window.localStorage;
    } catch {
      return null;
    }
  };
  function start(host) {
    var _a, _b, _c, _d, _e, _f, _g, _h, _i, _j, _k, _l, _m, _n, _o, _p, _q, _r, _s, _t, _u;
    let root = host.shadowRoot;
    if (!root) {
      const template = host.querySelector(":scope > template");
      if (!template) return;
      root = host.attachShadow({ mode: "open" });
      root.appendChild(template.content);
      template.remove();
    }
    if (host.hasAttribute("data-ready")) return;
    host.setAttribute("data-ready", "");
    let config;
    try {
      config = JSON.parse((_a = host.dataset.evoSupportForm) != null ? _a : "{}");
    } catch {
      return;
    }
    const words = (_b = config.words) != null ? _b : {};
    const scope = root;
    (_c = scope.querySelector("[data-lsf-chat]")) == null ? void 0 : _c.addEventListener("click", () => {
      var _a2;
      return void ((_a2 = window.evoSupportBubble) == null ? void 0 : _a2.open());
    });
    const form = scope.querySelector("form.bspf-form");
    if (!form || !config.form) {
      (_d = scope.querySelector(".bspf-thanks")) == null ? void 0 : _d.focus();
      return;
    }
    const def = config.form;
    const fieldsOf = new Map(((_e = def.fields) != null ? _e : []).map((field) => [field.id, field]));
    const params = Array.from(new URLSearchParams(location.search)).filter(([name]) => name !== "evo-support-form" && name !== "conversation");
    if (params.length) {
      let carried = form.querySelector('input[name="lsf_query"]');
      if (!carried) {
        carried = make("input", "");
        carried.type = "hidden";
        carried.name = "lsf_query";
        form.prepend(carried);
      }
      carried.value = JSON.stringify(Object.fromEntries(params));
    }
    const main = form.parentElement;
    const summary = form.querySelector(".wps-form-errors");
    const button = form.querySelector('button[type="submit"]');
    const token = form.querySelector('input[name="lsf_token"]');
    let tokenAt = config.drawn;
    let gotAt = Date.now();
    let keepEmail = (_g = (_f = form.querySelector('input[name="lsf_keep"]')) == null ? void 0 : _f.value) != null ? _g : "";
    let offered = "";
    const pick = pickKey();
    const staged = new Map();
    let sending = false;
    const pages = pagesOf(def);
    const stepped = pages.length > 1;
    const pageOf = new Map();
    for (const page2 of pages) for (const field of page2.fields) pageOf.set(field.id, page2.id);
    const storeKey = `wplus-form:${(_h = def.owner) != null ? _h : ""}:${(_i = def.key) != null ? _i : config.key}:${(_j = def.version) != null ? _j : 0}`;
    const keeps = ((_k = def.steps) == null ? void 0 : _k.keep) !== false;
    let at = null;
    let back = [];
    const left = new Set();
    const tried = new Set();
    let refused = {};
    let line = "";
    let answers = {};
    let done = false;
    try {
      const kept = JSON.parse(keeps && ((_l = store()) == null ? void 0 : _l.getItem(storeKey)) || "null");
      if (kept && Date.now() - kept.at < KEPT_FOR) {
        putAnswers(form, def, kept.answers);
        at = kept.page;
        back = Array.isArray(kept.back) ? kept.back : [];
      } else if (kept) (_m = store()) == null ? void 0 : _m.removeItem(storeKey);
    } catch {
    }
    const count = (id) => {
      var _a2;
      return ((_a2 = staged.get(id)) != null ? _a2 : []).filter((file) => file.status !== "error").length;
    };
    const cells = () => Array.from(form.querySelectorAll("[data-cell]"));
    const sections = Array.from(form.querySelectorAll(".bspf-page"));
    const base = (id) => `${config.prefix}-${id}`;
    const said = (id, code) => {
      var _a2, _b2, _c2, _d2, _e2, _f2;
      return code === "suggest" ? fill((_a2 = words.meant) != null ? _a2 : "", suggestEmail(String((_b2 = answers[id]) != null ? _b2 : ""))) : (_f2 = (_e2 = (_c2 = config.messages[id]) == null ? void 0 : _c2[code]) != null ? _e2 : (_d2 = config.messages[id]) == null ? void 0 : _d2.required) != null ? _f2 : "";
    };
    const steps = stepped ? make("div", "wps-form-steps") : null;
    if (steps) form.insertBefore(steps, summary);
    const backButton = make("button", "wps-form__button is-second", (_n = words.back) != null ? _n : "");
    backButton.type = "button";
    backButton.hidden = true;
    button.before(backButton);
    function markField(cell, message) {
      var _a2, _b2;
      const box = cell.querySelector(".wps-form-field");
      if (!box) return;
      const id = cell.dataset.cell;
      const hintId = base(id) + "-hint";
      let hint = box.querySelector(".wps-form-field__hint");
      if (box.dataset.help === void 0) box.dataset.help = (_a2 = hint == null ? void 0 : hint.textContent) != null ? _a2 : "";
      const help = box.dataset.help;
      box.classList.toggle("is-invalid", !!message);
      const controls = Array.from(box.querySelectorAll('input:not([type="hidden"]):not([type="search"]), select, textarea'));
      const described = box.tagName === "FIELDSET" && box.dataset.kind !== "name" && box.dataset.kind !== "address" ? [box] : controls;
      if (message || help) {
        if (!hint) {
          hint = make("span", "wps-form-field__hint");
          hint.id = hintId;
          ((_b2 = box.querySelector(".wps-form-field__drop-text")) != null ? _b2 : box).appendChild(hint);
        }
        hint.textContent = message || help;
        hint.classList.toggle("is-error", !!message);
        described.forEach((el) => {
          var _a3;
          const ids = new Set(((_a3 = el.getAttribute("aria-describedby")) != null ? _a3 : "").split(" ").filter(Boolean));
          ids.add(hintId);
          el.setAttribute("aria-describedby", Array.from(ids).join(" "));
        });
      } else if (hint) {
        hint.remove();
        described.forEach((el) => {
          var _a3;
          const ids = ((_a3 = el.getAttribute("aria-describedby")) != null ? _a3 : "").split(" ").filter((one2) => one2 && one2 !== hintId);
          if (ids.length) el.setAttribute("aria-describedby", ids.join(" "));
          else el.removeAttribute("aria-describedby");
        });
      }
      controls.forEach((el) => message ? el.setAttribute("aria-invalid", "true") : el.removeAttribute("aria-invalid"));
    }
    function render() {
      var _a2, _b2, _c2, _d2, _e2, _f2, _g2, _h2, _i2, _j2, _k2, _l2, _m2, _n2;
      if (!host.isConnected) return { shown: [], pagesShown: [], errors: {} };
      answers = readAnswers(form, def, count);
      const shown = visible(def, answers);
      const errors = { ...checkAnswers(def, answers) };
      for (const [id, value] of Object.entries(answers)) {
        if (((_a2 = fieldsOf.get(id)) == null ? void 0 : _a2.kind) === "email" && !errors[id] && typeof value === "string" && suggestEmail(value) && value.toLowerCase() !== keepEmail.toLowerCase()) errors[id] = "suggest";
      }
      if (at === null || !shown.pages.includes(at)) at = (_b2 = shown.pages[0]) != null ? _b2 : "";
      back = back.filter((one2) => shown.pages.includes(one2));
      sections.forEach((section) => {
        var _a3;
        const id = (_a3 = section.dataset.page) != null ? _a3 : "";
        section.hidden = !shown.pages.includes(id);
        section.classList.toggle("is-on", id === at);
      });
      const listed = [];
      for (const cell of cells()) {
        const id = cell.dataset.cell;
        const on = shown.fields.includes(id);
        cell.hidden = !on;
        const page2 = (_c2 = pageOf.get(id)) != null ? _c2 : "";
        const code = errors[id];
        const message = on ? (_d2 = refused[id]) != null ? _d2 : code && (tried.has(page2) || tried.has("*") || left.has(id)) ? said(id, code) : "" : "";
        markField(cell, message);
        if (message && (tried.has(page2) || tried.has("*")) && (!stepped || page2 === at)) {
          const field = fieldsOf.get(id);
          const label = field.label || (field.kind === "consent" ? (_e2 = words.agreement) != null ? _e2 : "" : "");
          listed.push({ id: controlId(field, base(id)), text: label ? `${label}: ${message}` : message });
        }
      }
      const title = line || (listed.length ? fill(listed.length === 1 ? config.summary.one : config.summary.many, listed.length) : "");
      summary.hidden = !title;
      summary.replaceChildren();
      if (title) {
        summary.appendChild(make("strong", "wps-form-errors__title", title));
        if (listed.length) {
          const list = make("ul", "wps-form-errors__list");
          for (const one2 of listed) {
            const link = make("a", "", one2.text);
            link.href = "#" + one2.id;
            link.addEventListener("click", (event) => {
              var _a3;
              event.preventDefault();
              (_a3 = scope.getElementById(one2.id)) == null ? void 0 : _a3.focus();
            });
            list.appendChild(make("li", "")).appendChild(link);
          }
          summary.appendChild(list);
        }
      }
      const index = Math.max(0, shown.pages.indexOf(at));
      const last = !stepped || nextPage(def, at, answers) === null;
      if (steps) {
        const names = shown.pages.map((id) => {
          var _a3, _b3;
          return (_b3 = (_a3 = pages.find((one2) => one2.id === id)) == null ? void 0 : _a3.name) != null ? _b3 : "";
        });
        const bars = make("div", "wps-form-steps__bars");
        bars.setAttribute("aria-hidden", "true");
        names.forEach((_, i) => bars.appendChild(make("i", i < index ? "is-done" : i === index ? "is-on" : "")));
        const here = make("span", "wps-form-steps__here", fill((_f2 = words.step) != null ? _f2 : "", index + 1, names.length) + (names[index] ? ", " : ""));
        here.setAttribute("aria-live", "polite");
        if (names[index]) here.appendChild(make("b", "", names[index]));
        const wordsRow = make("div", "wps-form-steps__words");
        wordsRow.append(here, make("span", "wps-form-steps__next", index + 1 < names.length ? names[index + 1] ? fill((_g2 = words.nextName) != null ? _g2 : "", names[index + 1]) : "" : (_h2 = words.lastStep) != null ? _h2 : ""));
        steps.replaceChildren(bars, wordsRow);
        steps.hidden = shown.pages.length < 2;
      }
      form.classList.toggle("is-stepped", stepped);
      backButton.hidden = back.length === 0;
      if (!sending) button.textContent = last ? (_i2 = words.send) != null ? _i2 : "" : (_j2 = words.next) != null ? _j2 : "";
      const keep = {};
      for (const id of shown.fields) if (id in answers && !["files", "hidden"].includes((_l2 = (_k2 = fieldsOf.get(id)) == null ? void 0 : _k2.kind) != null ? _l2 : "")) keep[id] = answers[id];
      try {
        if (!done && keeps && Object.keys(keep).length) (_m2 = store()) == null ? void 0 : _m2.setItem(storeKey, JSON.stringify({ at: Date.now(), answers: keep, page: at, back }));
      } catch {
      }
      form.querySelectorAll('.wps-form-field[data-kind="many"]').forEach((box) => {
        var _a3;
        const count2 = box.querySelector(".wps-form-field__count");
        if (count2) count2.textContent = fill((_a3 = words.chosen) != null ? _a3 : "", box.querySelectorAll('input[type="checkbox"]:checked').length);
      });
      form.querySelectorAll('.wps-form-field[data-kind="rating"]').forEach((box) => {
        var _a3, _b3;
        const given = Number((_b3 = (_a3 = box.querySelector("input:checked")) == null ? void 0 : _a3.value) != null ? _b3 : 0);
        box.querySelectorAll(".wps-form-field__star").forEach((star, i) => star.classList.toggle("is-on", i < given));
      });
      const wrong = {};
      for (const id of shown.fields) if (errors[id] || refused[id]) wrong[id] = (_n2 = refused[id]) != null ? _n2 : errors[id];
      return { shown: shown.fields, pagesShown: shown.pages, errors: wrong };
    }
    function stop(page2) {
      var _a2;
      tried.add(page2);
      if (at !== page2) at = page2;
      render();
      summary.focus();
      for (const [id, value] of Object.entries(answers)) if (((_a2 = fieldsOf.get(id)) == null ? void 0 : _a2.kind) === "email" && typeof value === "string" && suggestEmail(value)) offered = value;
    }
    const onPage = (page2, errors) => Object.keys(errors).some((id) => {
      var _a2;
      return ((_a2 = pageOf.get(id)) != null ? _a2 : "") === page2;
    });
    const firstControl = () => {
      var _a2;
      return (_a2 = form.querySelector('.bspf-page.is-on [data-cell]:not([hidden]) input:not([type="hidden"]), .bspf-page.is-on [data-cell]:not([hidden]) select, .bspf-page.is-on [data-cell]:not([hidden]) textarea')) == null ? void 0 : _a2.focus();
    };
    function lay(box) {
      var _a2;
      const country = box.querySelector('select[name$="[country]"]');
      if (!country || !config.address) return;
      const layout = (_a2 = config.address.layouts[country.value]) != null ? _a2 : config.address.layouts["*"];
      const parts = {};
      box.querySelectorAll(".wps-form-field__sub[data-part]").forEach((part2) => parts[part2.dataset.part] = part2);
      if (!parts.region && parts.city) {
        const region = parts.city.cloneNode(true);
        const input = region.querySelector("input");
        region.dataset.part = "region";
        input.id = input.id.replace(/-city$/, "-region");
        input.name = input.name.replace(/\[city\]$/, "[region]");
        input.value = "";
        input.removeAttribute("required");
        input.setAttribute("autocomplete", "address-level1");
        region.setAttribute("for", input.id);
        parts.region = region;
      }
      box.querySelectorAll(".wps-form-field__row").forEach((row) => row.remove());
      const at2 = parts.country;
      for (const row of layout.rows) {
        const line2 = make("div", "wps-form-field__row");
        line2.dataset.parts = String(row.length);
        row.forEach((part2) => parts[part2] && line2.appendChild(parts[part2]));
        at2.before(line2);
      }
      if (parts.region && !layout.rows.some((row) => row.includes("region"))) {
        parts.region.hidden = true;
        parts.region.querySelector("input").value = "";
        at2.before(parts.region);
      } else if (parts.region) parts.region.hidden = false;
      const name = (part2, word) => {
        var _a3, _b2;
        const label = (_a3 = parts[part2]) == null ? void 0 : _a3.querySelector(".wps-form-field__sub-label");
        if (label) label.textContent = (_b2 = config.address.words[word]) != null ? _b2 : "";
      };
      name("postcode", layout.postcode);
      name("region", layout.region || "region");
    }
    form.addEventListener("change", (event) => {
      const box = event.target.closest('.wps-form-field[data-kind="address"]');
      if (box && event.target.matches("select")) lay(box);
    });
    form.addEventListener("input", (event) => {
      var _a2, _b2;
      const target = event.target;
      if (target.classList.contains("wps-form-field__search")) {
        const query2 = target.value.trim().toLowerCase();
        const list = target.closest(".wps-form-field").querySelector(".wps-form-field__many");
        let found = 0;
        list.querySelectorAll(".wps-form-field__check").forEach((option) => {
          var _a3;
          option.hidden = !!query2 && !((_a3 = option.textContent) != null ? _a3 : "").toLowerCase().includes(query2);
          found += option.hidden ? 0 : 1;
        });
        let none = list.querySelector(".wps-form-field__none");
        if (!none) list.appendChild(none = make("span", "wps-form-field__none", (_a2 = words.noMatch) != null ? _a2 : ""));
        none.hidden = found > 0;
        return;
      }
      const id = (_b2 = target.closest("[data-cell]")) == null ? void 0 : _b2.dataset.cell;
      if (id && refused[id]) delete refused[id];
      line = "";
      render();
    });
    form.addEventListener("change", () => render());
    form.addEventListener("focusout", (event) => {
      const cell = event.target.closest("[data-cell]");
      if (!cell || event.relatedTarget instanceof Node && cell.contains(event.relatedTarget) || left.has(cell.dataset.cell)) return;
      left.add(cell.dataset.cell);
      render();
    });
    form.querySelectorAll('.wps-form-field[data-kind="address"]').forEach(lay);
    backButton.addEventListener("click", () => {
      const to = back.pop();
      if (to === void 0) return;
      at = to;
      render();
      firstControl();
    });
    render();
    let guest = "";
    try {
      guest = config.nonce || !config.visitor ? "" : (_p = (_o = store()) == null ? void 0 : _o.getItem("wordplus-visitor")) != null ? _p : "";
    } catch {
      guest = "";
    }
    if (!/^[1-9]\d{0,18}\.[\w-]{16,128}$/.test(guest)) guest = "";
    const query = (_r = (_q = form.querySelector('input[name="lsf_query"]')) == null ? void 0 : _q.value) != null ? _r : "";
    const page = (_t = (_s = form.querySelector('input[name="lsf_page"]')) == null ? void 0 : _s.value) != null ? _t : "";
    const fresh = async (renew, fillIn = false) => {
      const answer = await fetch(`${config.rest}/token?page=${encodeURIComponent(page)}&query=${encodeURIComponent(query)}`, { credentials: "same-origin", headers: { Accept: "application/json", ...guest ? { "X-WordPlus-Visitor": guest } : {} } });
      if (!answer.ok) return;
      const data = await answer.json();
      if (renew) {
        token.value = data.token;
        tokenAt = Math.floor(Date.now() / 1e3);
        gotAt = Date.now();
      }
      const online = scope.querySelector("[data-lsf-online]");
      if (online && data.online) online.textContent = data.online;
      if (fillIn && data.defaults) {
        putAnswers(form, def, data.defaults, true);
        render();
      }
    };
    const old = () => Date.now() / 1e3 - tokenAt > 3600;
    const asksWho = ((_u = def.fields) != null ? _u : []).some((field) => {
      var _a2, _b2;
      return ["user", "visitor"].includes((_b2 = (_a2 = field.default) == null ? void 0 : _a2.from) != null ? _b2 : "");
    });
    form.addEventListener("focusin", () => {
      if (old() || guest && asksWho) void fresh(old(), true).catch(() => void 0);
    }, { once: true });
    let widget = null;
    const captchaField = form.querySelector('input[name="lsf_captcha"]');
    const place = form.querySelector(".bspf-captcha");
    const drawCaptcha = (client) => {
      const draw = () => {
        const captcha = window.wordplusCaptcha;
        if (!captcha || !place || !captchaField) return false;
        widget = captcha.render(place, client, {
          labels: { working: words.checking, done: words.checked, failed: words.notChecked, retry: words.checkAgain },
          onChange: (value) => captchaField.value = value
        });
        return true;
      };
      let tries = 0;
      if (!draw()) {
        const wait = window.setInterval(() => (draw() || ++tries > 200) && window.clearInterval(wait), 300);
      }
    };
    if (config.captcha) drawCaptcha(config.captcha);
    let part = null;
    const loaded = () => window.evoSupportFormFiles;
    const files = () => part != null ? part : part = loaded() ? Promise.resolve(loaded()) : load(config.filesScript).then(() => loaded());
    form.querySelectorAll('.wps-form-field[data-kind="files"]').forEach((field) => {
      var _a2, _b2, _c2;
      const id = field.dataset.field;
      const input = field.querySelector('input[type="file"]');
      const drop = field.querySelector(".wps-form-field__drop");
      const shelf = make("div", "wps-staged-files");
      drop.after(shelf);
      const most = Number((_c2 = (_b2 = (_a2 = fieldsOf.get(id)) == null ? void 0 : _a2.checks) == null ? void 0 : _b2.most) != null ? _c2 : 5);
      const list = [];
      staged.set(id, list);
      input.addEventListener("click", () => void files().catch(() => void 0));
      const draw = () => files().then((made) => {
        shelf.replaceChildren(...list.map((file) => made.chip(file, words, () => {
          var _a3;
          (_a3 = file.abort) == null ? void 0 : _a3.abort();
          list.splice(list.indexOf(file), 1);
          delete refused[id];
          void draw();
          input.focus();
        })));
        render();
      }).catch(() => void 0);
      const add = (picked) => {
        var _a3, _b3, _c3, _d2, _e2;
        let problem = "";
        for (const file of Array.from(picked)) {
          const ext = ((_a3 = file.name.split(".").pop()) != null ? _a3 : "").toLowerCase();
          if (list.filter((one2) => one2.status !== "error").length >= most) problem = fill(most === 1 ? (_b3 = words.mostOne) != null ? _b3 : "" : (_c3 = words.most) != null ? _c3 : "", most);
          else if (!file.name.includes(".") || !config.files.exts.includes(ext)) problem = fill((_d2 = words.kind) != null ? _d2 : "", file.name);
          else if (file.size > config.files.maxSize) problem = fill((_e2 = words.size) != null ? _e2 : "", file.name, Math.round(config.files.maxSize / 1024 / 1024));
          else {
            const entry = { name: file.name, type: file.type, status: "uploading", progress: 0, abort: new AbortController() };
            list.push(entry);
            const fail = (error) => {
              if (entry.abort.signal.aborted) return;
              entry.status = "error";
              entry.error = error instanceof Error ? error.message : "";
              void draw();
            };
            entry.up = files().then((made) => made.upload(config.rest + "/files?token=" + encodeURIComponent(token.value), pick, file, (done2) => {
              entry.progress = done2;
              void draw();
            }, entry.abort.signal)).then(
              (kept) => {
                entry.status = "done";
                entry.progress = 1;
                entry.id = kept.id;
                void draw();
              },
              fail
            );
          }
        }
        if (problem) refused[id] = problem;
        else delete refused[id];
        void draw();
      };
      input.addEventListener("change", () => {
        var _a3;
        if ((_a3 = input.files) == null ? void 0 : _a3.length) add(input.files);
        input.value = "";
      });
      let depth = 0;
      let strip = null;
      const carries = (event) => {
        var _a3, _b3;
        return Array.from((_b3 = (_a3 = event.dataTransfer) == null ? void 0 : _a3.types) != null ? _b3 : []).includes("Files");
      };
      const leave = () => {
        depth = 0;
        strip == null ? void 0 : strip.remove();
        strip = null;
      };
      drop.addEventListener("dragenter", (event) => {
        if (!carries(event)) return;
        event.preventDefault();
        depth += 1;
        void files().then((made) => {
          if (depth > 0 && !strip) drop.appendChild(strip = made.strip(words));
        }).catch(() => void 0);
      });
      drop.addEventListener("dragover", (event) => {
        if (!carries(event)) return;
        event.preventDefault();
        event.dataTransfer.dropEffect = "copy";
      });
      drop.addEventListener("dragleave", (event) => {
        if (!carries(event)) return;
        depth = Math.max(0, depth - 1);
        if (depth === 0) leave();
      });
      drop.addEventListener("drop", (event) => {
        var _a3;
        if (!carries(event)) return;
        event.preventDefault();
        leave();
        if ((_a3 = event.dataTransfer) == null ? void 0 : _a3.files.length) add(event.dataTransfer.files);
      });
    });
    function say(words2) {
      line = words2;
      render();
      if (words2) summary.focus();
    }
    async function post(headers) {
      const body = new FormData(form);
      form.querySelectorAll('input[type="file"]').forEach((input) => body.delete(input.name));
      for (const [id, list] of staged) list.forEach((file) => file.status === "done" && file.id && body.append("lsf_files_" + id + "[]", file.id));
      body.set("lsf_pick", pick);
      if (place) body.set("lsf_captcha_can", "1");
      if (keepEmail) body.set("lsf_keep", keepEmail);
      if (config.nonce) headers["X-WP-Nonce"] = config.nonce;
      return fetch(config.rest, { method: "POST", body, credentials: "same-origin", headers: { Accept: "application/json", ...headers } });
    }
    function busy(on) {
      var _a2;
      sending = on;
      button.disabled = on;
      if (on) button.textContent = (_a2 = words.sending) != null ? _a2 : "";
      form.setAttribute("aria-busy", on ? "true" : "false");
      if (!on) render();
    }
    function again() {
      form.reset();
      for (const list of staged.values()) list.length = 0;
      form.querySelectorAll(".wps-staged-files").forEach((shelf) => shelf.replaceChildren());
      keepEmail = offered = line = "";
      done = false;
      at = null;
      back = [];
      tried.clear();
      left.clear();
      refused = {};
      render();
    }
    function thanks(sent) {
      var _a2, _b2, _c2, _d2;
      const box = make("div", "bspf-thanks");
      box.setAttribute("role", "status");
      box.tabIndex = -1;
      const tick = make("span", "bspf-thanks__mark");
      tick.setAttribute("aria-hidden", "true");
      tick.innerHTML = CHECK;
      box.append(tick, make("span", "bspf-thanks__title", (_a2 = sent.heading) != null ? _a2 : ""));
      if (sent.text) box.appendChild(make("span", "bspf-thanks__text", sent.text));
      const actions = make("span", "bspf-thanks__actions");
      const bubble = window.evoSupportBubble;
      if (sent.chat && bubble) {
        const open = make("button", "bspf-button", (_b2 = words.openChat) != null ? _b2 : "");
        open.type = "button";
        open.addEventListener("click", () => void bubble.open());
        actions.appendChild(open);
        void bubble.open();
      } else if (sent.url) {
        const see = make("a", "bspf-button", (_c2 = words.see) != null ? _c2 : "");
        see.href = sent.url;
        actions.appendChild(see);
      }
      const another = make("button", "bspf-button is-plain", (_d2 = words.another) != null ? _d2 : "");
      another.type = "button";
      another.addEventListener("click", () => {
        box.remove();
        again();
        form.hidden = false;
        firstControl();
      });
      actions.appendChild(another);
      box.appendChild(actions);
      form.hidden = true;
      main.appendChild(box);
      box.focus();
    }
    form.addEventListener("submit", (event) => {
      var _a2, _b2, _c2;
      event.preventDefault();
      if (sending) return;
      line = "";
      for (const [id, value] of Object.entries(answers)) if (((_a2 = fieldsOf.get(id)) == null ? void 0 : _a2.kind) === "email" && value === offered && offered) keepEmail = offered;
      const { pagesShown, errors } = render();
      const here = at != null ? at : "";
      if (stepped && nextPage(def, here, answers) !== null) {
        if (onPage(here, errors)) {
          stop(here);
          return;
        }
        back.push(here);
        at = nextPage(def, here, answers);
        render();
        firstControl();
        (_b2 = host.scrollIntoView) == null ? void 0 : _b2.call(host, { block: "start", behavior: "smooth" });
        return;
      }
      const wrong = pagesShown.find((one2) => onPage(one2, errors));
      if (wrong !== void 0) {
        stop(wrong);
        return;
      }
      if (config.captcha && !(widget == null ? void 0 : widget.ready())) {
        say((_c2 = words.person) != null ? _c2 : "");
        return;
      }
      void send();
    });
    async function send() {
      var _a2, _b2, _c2, _d2, _e2, _f2;
      busy(true);
      try {
        await Promise.all(Array.from(staged.values()).flatMap((list) => list.map((file) => file.up)));
        if (config.captcha && captchaField) {
          captchaField.value = await captchaToken(widget);
          if (!captchaField.value) {
            say((_a2 = words.person) != null ? _a2 : "");
            return;
          }
        }
        if (old() || Date.now() / 1e3 - tokenAt > config.longest - 600) await fresh(true).catch(() => void 0);
        const wait = Math.min(config.fastest * 1e3, config.fastest * 1e3 + 250 - (Date.now() - gotAt));
        if (wait > 0) await new Promise((resolve) => window.setTimeout(resolve, wait));
        const headers = await known(config).catch(() => ({}));
        let answer = await post({ ...headers });
        if (answer.status === 403 && config.nonce) {
          const renewed = await fetch(config.nonceUrl, { credentials: "same-origin" });
          config.nonce = renewed.ok ? (await renewed.text()).trim() : "";
          answer = await post({ ...headers });
        }
        const sent = await answer.json().catch(() => ({ ok: false }));
        if (sent.token) {
          token.value = sent.token;
          tokenAt = Math.floor(Date.now() / 1e3);
          gotAt = Date.now();
        }
        if (sent.ok) {
          done = true;
          try {
            (_b2 = store()) == null ? void 0 : _b2.removeItem(storeKey);
          } catch {
          }
          if (sent.redirect) {
            window.location.assign(sent.redirect);
            return;
          }
          thanks(sent);
          return;
        }
        refused = { ...(_c2 = sent.fields) != null ? _c2 : {} };
        if (sent.suggest) offered = String((_e2 = (_d2 = Object.entries(answers).find(([id]) => {
          var _a3;
          return ((_a3 = fieldsOf.get(id)) == null ? void 0 : _a3.kind) === "email";
        })) == null ? void 0 : _d2[1]) != null ? _e2 : "");
        const first = Object.keys(refused).map((id) => {
          var _a3;
          return (_a3 = pageOf.get(id)) != null ? _a3 : "";
        })[0];
        tried.add("*");
        if (first !== void 0) at = first;
        line = Object.keys(refused).length ? "" : sent.error || words.failed || "";
        if (sent.captcha && !config.captcha) drawCaptcha(config.captcha = sent.captcha);
        if (widget) {
          if (captchaField) captchaField.value = "";
          widget.reset();
        }
      } catch {
        line = (_f2 = words.offline) != null ? _f2 : "";
      } finally {
        busy(false);
        if (line || Object.keys(refused).length) summary.focus();
      }
    }
  }
  function startAll() {
    document.querySelectorAll("[data-evo-support-form]").forEach(start);
  }
  window.evoSupportFormStart = startAll;
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", startAll);
  else startAll();
})();
