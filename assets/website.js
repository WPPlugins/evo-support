/*! Evo Support, the chat on another website, readable. Built with esbuild from the TypeScript of the plugin, each part under a line naming the file it comes from. Sites load the minified copy beside it, website.min.js. It includes: @tannin/compile 1.1.0, MIT License, Copyright Andrew Duthie. @tannin/evaluate 1.2.0, MIT License, Copyright Andrew Duthie. @tannin/plural-forms 1.1.0, MIT License, Copyright Andrew Duthie. @tannin/postfix 1.1.0, MIT License, Copyright Andrew Duthie. @wordpress/i18n 5.26.0, GPL 2.0 or later, Copyright 2016-2025 by the contributors, Copyright 2003-2010 by the contributors. memize 2.1.1, MIT License, Copyright Andrew Duthie. sprintf-js 1.1.3, BSD 3-Clause License, Copyright (c) 2007-present, Alexandru Mărășteanu. tannin 1.2.0, MIT License, Copyright Andrew Duthie. */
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

  // ── sprintf-js/src/sprintf.js
  var require_sprintf = __commonJS({
    "../../node_modules/.pnpm/sprintf-js@1.1.3/node_modules/sprintf-js/src/sprintf.js"(exports) {
      !(function() {
        "use strict";
        var re = {
          not_string: /[^s]/,
          not_bool: /[^t]/,
          not_type: /[^T]/,
          not_primitive: /[^v]/,
          number: /[diefg]/,
          numeric_arg: /[bcdiefguxX]/,
          json: /[j]/,
          not_json: /[^j]/,
          text: /^[^\x25]+/,
          modulo: /^\x25{2}/,
          placeholder: /^\x25(?:([1-9]\d*)\$|\(([^)]+)\))?(\+)?(0|'[^$])?(-)?(\d+)?(?:\.(\d+))?([b-gijostTuvxX])/,
          key: /^([a-z_][a-z_\d]*)/i,
          key_access: /^\.([a-z_][a-z_\d]*)/i,
          index_access: /^\[(\d+)\]/,
          sign: /^[+-]/
        };
        function sprintf3(key) {
          return sprintf_format(sprintf_parse(key), arguments);
        }
        function vsprintf(fmt, argv) {
          return sprintf3.apply(null, [fmt].concat(argv || []));
        }
        function sprintf_format(parse_tree, argv) {
          var cursor = 1, tree_length = parse_tree.length, arg, output = "", i, k, ph, pad, pad_character, pad_length, is_positive, sign;
          for (i = 0; i < tree_length; i++) {
            if (typeof parse_tree[i] === "string") {
              output += parse_tree[i];
            } else if (typeof parse_tree[i] === "object") {
              ph = parse_tree[i];
              if (ph.keys) {
                arg = argv[cursor];
                for (k = 0; k < ph.keys.length; k++) {
                  if (arg == void 0) {
                    throw new Error(sprintf3('[sprintf] Cannot access property "%s" of undefined value "%s"', ph.keys[k], ph.keys[k - 1]));
                  }
                  arg = arg[ph.keys[k]];
                }
              } else if (ph.param_no) {
                arg = argv[ph.param_no];
              } else {
                arg = argv[cursor++];
              }
              if (re.not_type.test(ph.type) && re.not_primitive.test(ph.type) && arg instanceof Function) {
                arg = arg();
              }
              if (re.numeric_arg.test(ph.type) && (typeof arg !== "number" && isNaN(arg))) {
                throw new TypeError(sprintf3("[sprintf] expecting number but found %T", arg));
              }
              if (re.number.test(ph.type)) {
                is_positive = arg >= 0;
              }
              switch (ph.type) {
                case "b":
                  arg = parseInt(arg, 10).toString(2);
                  break;
                case "c":
                  arg = String.fromCharCode(parseInt(arg, 10));
                  break;
                case "d":
                case "i":
                  arg = parseInt(arg, 10);
                  break;
                case "j":
                  arg = JSON.stringify(arg, null, ph.width ? parseInt(ph.width) : 0);
                  break;
                case "e":
                  arg = ph.precision ? parseFloat(arg).toExponential(ph.precision) : parseFloat(arg).toExponential();
                  break;
                case "f":
                  arg = ph.precision ? parseFloat(arg).toFixed(ph.precision) : parseFloat(arg);
                  break;
                case "g":
                  arg = ph.precision ? String(Number(arg.toPrecision(ph.precision))) : parseFloat(arg);
                  break;
                case "o":
                  arg = (parseInt(arg, 10) >>> 0).toString(8);
                  break;
                case "s":
                  arg = String(arg);
                  arg = ph.precision ? arg.substring(0, ph.precision) : arg;
                  break;
                case "t":
                  arg = String(!!arg);
                  arg = ph.precision ? arg.substring(0, ph.precision) : arg;
                  break;
                case "T":
                  arg = Object.prototype.toString.call(arg).slice(8, -1).toLowerCase();
                  arg = ph.precision ? arg.substring(0, ph.precision) : arg;
                  break;
                case "u":
                  arg = parseInt(arg, 10) >>> 0;
                  break;
                case "v":
                  arg = arg.valueOf();
                  arg = ph.precision ? arg.substring(0, ph.precision) : arg;
                  break;
                case "x":
                  arg = (parseInt(arg, 10) >>> 0).toString(16);
                  break;
                case "X":
                  arg = (parseInt(arg, 10) >>> 0).toString(16).toUpperCase();
                  break;
              }
              if (re.json.test(ph.type)) {
                output += arg;
              } else {
                if (re.number.test(ph.type) && (!is_positive || ph.sign)) {
                  sign = is_positive ? "+" : "-";
                  arg = arg.toString().replace(re.sign, "");
                } else {
                  sign = "";
                }
                pad_character = ph.pad_char ? ph.pad_char === "0" ? "0" : ph.pad_char.charAt(1) : " ";
                pad_length = ph.width - (sign + arg).length;
                pad = ph.width ? pad_length > 0 ? pad_character.repeat(pad_length) : "" : "";
                output += ph.align ? sign + arg + pad : pad_character === "0" ? sign + pad + arg : pad + sign + arg;
              }
            }
          }
          return output;
        }
        var sprintf_cache = Object.create(null);
        function sprintf_parse(fmt) {
          if (sprintf_cache[fmt]) {
            return sprintf_cache[fmt];
          }
          var _fmt = fmt, match, parse_tree = [], arg_names = 0;
          while (_fmt) {
            if ((match = re.text.exec(_fmt)) !== null) {
              parse_tree.push(match[0]);
            } else if ((match = re.modulo.exec(_fmt)) !== null) {
              parse_tree.push("%");
            } else if ((match = re.placeholder.exec(_fmt)) !== null) {
              if (match[2]) {
                arg_names |= 1;
                var field_list = [], replacement_field = match[2], field_match = [];
                if ((field_match = re.key.exec(replacement_field)) !== null) {
                  field_list.push(field_match[1]);
                  while ((replacement_field = replacement_field.substring(field_match[0].length)) !== "") {
                    if ((field_match = re.key_access.exec(replacement_field)) !== null) {
                      field_list.push(field_match[1]);
                    } else if ((field_match = re.index_access.exec(replacement_field)) !== null) {
                      field_list.push(field_match[1]);
                    } else {
                      throw new SyntaxError("[sprintf] failed to parse named argument key");
                    }
                  }
                } else {
                  throw new SyntaxError("[sprintf] failed to parse named argument key");
                }
                match[2] = field_list;
              } else {
                arg_names |= 2;
              }
              if (arg_names === 3) {
                throw new Error("[sprintf] mixing positional and named placeholders is not (yet) supported");
              }
              parse_tree.push(
                {
                  placeholder: match[0],
                  param_no: match[1],
                  keys: match[2],
                  sign: match[3],
                  pad_char: match[4],
                  align: match[5],
                  width: match[6],
                  precision: match[7],
                  type: match[8]
                }
              );
            } else {
              throw new SyntaxError("[sprintf] unexpected placeholder");
            }
            _fmt = _fmt.substring(match[0].length);
          }
          return sprintf_cache[fmt] = parse_tree;
        }
        if (typeof exports !== "undefined") {
          exports["sprintf"] = sprintf3;
          exports["vsprintf"] = vsprintf;
        }
        if (typeof window !== "undefined") {
          window["sprintf"] = sprintf3;
          window["vsprintf"] = vsprintf;
          if (typeof define === "function" && define["amd"]) {
            define(function() {
              return {
                "sprintf": sprintf3,
                "vsprintf": vsprintf
              };
            });
          }
        }
      })();
    }
  });

  // ── @tannin/postfix/index.js
  var PRECEDENCE;
  var OPENERS;
  var TERMINATORS;
  var PATTERN;
  PRECEDENCE = {
    "(": 9,
    "!": 8,
    "*": 7,
    "/": 7,
    "%": 7,
    "+": 6,
    "-": 6,
    "<": 5,
    "<=": 5,
    ">": 5,
    ">=": 5,
    "==": 4,
    "!=": 4,
    "&&": 3,
    "||": 2,
    "?": 1,
    "?:": 1
  };
  OPENERS = ["(", "?"];
  TERMINATORS = {
    ")": ["("],
    ":": ["?", "?:"]
  };
  PATTERN = /<=|>=|==|!=|&&|\|\||\?:|\(|!|\*|\/|%|\+|-|<|>|\?|\)|:/;
  function postfix(expression) {
    var terms = [], stack = [], match, operator, term, element;
    while (match = expression.match(PATTERN)) {
      operator = match[0];
      term = expression.substr(0, match.index).trim();
      if (term) {
        terms.push(term);
      }
      while (element = stack.pop()) {
        if (TERMINATORS[operator]) {
          if (TERMINATORS[operator][0] === element) {
            operator = TERMINATORS[operator][1] || operator;
            break;
          }
        } else if (OPENERS.indexOf(element) >= 0 || PRECEDENCE[element] < PRECEDENCE[operator]) {
          stack.push(element);
          break;
        }
        terms.push(element);
      }
      if (!TERMINATORS[operator]) {
        stack.push(operator);
      }
      expression = expression.substr(match.index + operator.length);
    }
    expression = expression.trim();
    if (expression) {
      terms.push(expression);
    }
    return terms.concat(stack.reverse());
  }

  // ── @tannin/evaluate/index.js
  var OPERATORS = {
    "!": function(a) {
      return !a;
    },
    "*": function(a, b) {
      return a * b;
    },
    "/": function(a, b) {
      return a / b;
    },
    "%": function(a, b) {
      return a % b;
    },
    "+": function(a, b) {
      return a + b;
    },
    "-": function(a, b) {
      return a - b;
    },
    "<": function(a, b) {
      return a < b;
    },
    "<=": function(a, b) {
      return a <= b;
    },
    ">": function(a, b) {
      return a > b;
    },
    ">=": function(a, b) {
      return a >= b;
    },
    "==": function(a, b) {
      return a === b;
    },
    "!=": function(a, b) {
      return a !== b;
    },
    "&&": function(a, b) {
      return a && b;
    },
    "||": function(a, b) {
      return a || b;
    },
    "?:": function(a, b, c) {
      if (a) {
        throw b;
      }
      return c;
    }
  };
  function evaluate(postfix2, variables) {
    var stack = [], i, j, args, getOperatorResult, term, value;
    for (i = 0; i < postfix2.length; i++) {
      term = postfix2[i];
      getOperatorResult = OPERATORS[term];
      if (getOperatorResult) {
        j = getOperatorResult.length;
        args = Array(j);
        while (j--) {
          args[j] = stack.pop();
        }
        try {
          value = getOperatorResult.apply(null, args);
        } catch (earlyReturn) {
          return earlyReturn;
        }
      } else if (variables.hasOwnProperty(term)) {
        value = variables[term];
      } else {
        value = +term;
      }
      stack.push(value);
    }
    return stack[0];
  }

  // ── @tannin/compile/index.js
  function compile(expression) {
    var terms = postfix(expression);
    return function(variables) {
      return evaluate(terms, variables);
    };
  }

  // ── @tannin/plural-forms/index.js
  function pluralForms(expression) {
    var evaluate2 = compile(expression);
    return function(n) {
      return +evaluate2({ n });
    };
  }

  // ── tannin/index.js
  var DEFAULT_OPTIONS = {
    contextDelimiter: "",
    onMissingKey: null
  };
  function getPluralExpression(pf) {
    var parts, i, part;
    parts = pf.split(";");
    for (i = 0; i < parts.length; i++) {
      part = parts[i].trim();
      if (part.indexOf("plural=") === 0) {
        return part.substr(7);
      }
    }
  }
  function Tannin(data2, options) {
    var key;
    this.data = data2;
    this.pluralForms = {};
    this.options = {};
    for (key in DEFAULT_OPTIONS) {
      this.options[key] = options !== void 0 && key in options ? options[key] : DEFAULT_OPTIONS[key];
    }
  }
  Tannin.prototype.getPluralForm = function(domain, n) {
    var getPluralForm = this.pluralForms[domain], config2, plural, pf;
    if (!getPluralForm) {
      config2 = this.data[domain][""];
      pf = config2["Plural-Forms"] || config2["plural-forms"] ||
      config2.plural_forms;
      if (typeof pf !== "function") {
        plural = getPluralExpression(
          config2["Plural-Forms"] || config2["plural-forms"] ||
          config2.plural_forms
        );
        pf = pluralForms(plural);
      }
      getPluralForm = this.pluralForms[domain] = pf;
    }
    return getPluralForm(n);
  };
  Tannin.prototype.dcnpgettext = function(domain, context, singular, plural, n) {
    var index, key, entry;
    if (n === void 0) {
      index = 0;
    } else {
      index = this.getPluralForm(domain, n);
    }
    key = singular;
    if (context) {
      key = context + this.options.contextDelimiter + singular;
    }
    entry = this.data[domain][key];
    if (entry && entry[index]) {
      return entry[index];
    }
    if (this.options.onMissingKey) {
      this.options.onMissingKey(singular, domain);
    }
    return index === 0 ? singular : plural;
  };

  // ── @wordpress/i18n/build-module/create-i18n.js
  var DEFAULT_LOCALE_DATA = {
    "": {
      plural_forms(n) {
        return n === 1 ? 0 : 1;
      }
    }
  };
  var I18N_HOOK_REGEXP = /^i18n\.(n?gettext|has_translation)(_|$)/;
  var createI18n = (initialData, initialDomain, hooks) => {
    const tannin = new Tannin({});
    const listeners = new Set();
    const notifyListeners = () => {
      listeners.forEach((listener) => listener());
    };
    const subscribe = (callback) => {
      listeners.add(callback);
      return () => listeners.delete(callback);
    };
    const getLocaleData = (domain = "default") => tannin.data[domain];
    const doSetLocaleData = (data2, domain = "default") => {
      var _a2;
      tannin.data[domain] = {
        ...tannin.data[domain],
        ...data2
      };
      tannin.data[domain][""] = {
        ...DEFAULT_LOCALE_DATA[""],
        ...(_a2 = tannin.data[domain]) == null ? void 0 : _a2[""]
      };
      delete tannin.pluralForms[domain];
    };
    const setLocaleData = (data2, domain) => {
      doSetLocaleData(data2, domain);
      notifyListeners();
    };
    const addLocaleData = (data2, domain = "default") => {
      var _a2;
      tannin.data[domain] = {
        ...tannin.data[domain],
        ...data2,
        "": {
          ...DEFAULT_LOCALE_DATA[""],
          ...(_a2 = tannin.data[domain]) == null ? void 0 : _a2[""],
          ...data2 == null ? void 0 : data2[""]
        }
      };
      delete tannin.pluralForms[domain];
      notifyListeners();
    };
    const resetLocaleData = (data2, domain) => {
      tannin.data = {};
      tannin.pluralForms = {};
      setLocaleData(data2, domain);
    };
    const dcnpgettext = (domain = "default", context, single, plural, number) => {
      if (!tannin.data[domain]) {
        doSetLocaleData(void 0, domain);
      }
      return tannin.dcnpgettext(domain, context, single, plural, number);
    };
    const getFilterDomain = (domain = "default") => domain;
    const __2 = (text, domain) => {
      let translation = dcnpgettext(domain, void 0, text);
      if (!hooks) {
        return translation;
      }
      translation =
      hooks.applyFilters("i18n.gettext", translation, text, domain);
      return (
        hooks.applyFilters("i18n.gettext_" + getFilterDomain(domain), translation, text, domain)
      );
    };
    const _x = (text, context, domain) => {
      let translation = dcnpgettext(domain, context, text);
      if (!hooks) {
        return translation;
      }
      translation =
      hooks.applyFilters("i18n.gettext_with_context", translation, text, context, domain);
      return (
        hooks.applyFilters("i18n.gettext_with_context_" + getFilterDomain(domain), translation, text, context, domain)
      );
    };
    const _n = (single, plural, number, domain) => {
      let translation = dcnpgettext(domain, void 0, single, plural, number);
      if (!hooks) {
        return translation;
      }
      translation =
      hooks.applyFilters("i18n.ngettext", translation, single, plural, number, domain);
      return (
        hooks.applyFilters("i18n.ngettext_" + getFilterDomain(domain), translation, single, plural, number, domain)
      );
    };
    const _nx = (single, plural, number, context, domain) => {
      let translation = dcnpgettext(domain, context, single, plural, number);
      if (!hooks) {
        return translation;
      }
      translation =
      hooks.applyFilters("i18n.ngettext_with_context", translation, single, plural, number, context, domain);
      return (
        hooks.applyFilters("i18n.ngettext_with_context_" + getFilterDomain(domain), translation, single, plural, number, context, domain)
      );
    };
    const isRTL = () => {
      return "rtl" === _x("ltr", "text direction");
    };
    const hasTranslation = (single, context, domain) => {
      var _a2, _b;
      const key = context ? context + "" + single : single;
      let result = !!((_b = (_a2 = tannin.data) == null ? void 0 : _a2[domain !== null && domain !== void 0 ? domain : "default"]) == null ? void 0 : _b[key]);
      if (hooks) {
        result =
        hooks.applyFilters("i18n.has_translation", result, single, context, domain);
        result =
        hooks.applyFilters("i18n.has_translation_" + getFilterDomain(domain), result, single, context, domain);
      }
      return result;
    };
    if (initialData) {
      setLocaleData(initialData, initialDomain);
    }
    if (hooks) {
      const onHookAddedOrRemoved = (hookName) => {
        if (I18N_HOOK_REGEXP.test(hookName)) {
          notifyListeners();
        }
      };
      hooks.addAction("hookAdded", "core/i18n", onHookAddedOrRemoved);
      hooks.addAction("hookRemoved", "core/i18n", onHookAddedOrRemoved);
    }
    return {
      getLocaleData,
      setLocaleData,
      addLocaleData,
      resetLocaleData,
      subscribe,
      __: __2,
      _x,
      _n,
      _nx,
      isRTL,
      hasTranslation
    };
  };

  // ── memize/dist/index.js
  function memize(fn, options) {
    var size = 0;
    var head;
    var tail;
    options = options || {};
    function memoized() {
      var node = head, len = arguments.length, args, i;
      searchCache: while (node) {
        if (node.args.length !== arguments.length) {
          node = node.next;
          continue;
        }
        for (i = 0; i < len; i++) {
          if (node.args[i] !== arguments[i]) {
            node = node.next;
            continue searchCache;
          }
        }
        if (node !== head) {
          if (node === tail) {
            tail = node.prev;
          }
          node.prev.next = node.next;
          if (node.next) {
            node.next.prev = node.prev;
          }
          node.next = head;
          node.prev = null;
          head.prev = node;
          head = node;
        }
        return node.val;
      }
      args = new Array(len);
      for (i = 0; i < len; i++) {
        args[i] = arguments[i];
      }
      node = {
        args,
        val: fn.apply(null, args)
      };
      if (head) {
        head.prev = node;
        node.next = head;
      } else {
        tail = node;
      }
      if (size ===
      options.maxSize) {
        tail =
        tail.prev;
        tail.next = null;
      } else {
        size++;
      }
      head = node;
      return node.val;
    }
    memoized.clear = function() {
      head = null;
      tail = null;
      size = 0;
    };
    return memoized;
  }

  // ── @wordpress/i18n/build-module/sprintf.js
  var import_sprintf_js = __toESM(require_sprintf());
  var logErrorOnce = memize(console.error);
  function sprintf(format, ...args) {
    try {
      return import_sprintf_js.default.sprintf(format, ...args);
    } catch (error) {
      if (error instanceof Error) {
        logErrorOnce("sprintf error: \n\n" + error.toString());
      }
      return format;
    }
  }

  // ── packages/widget/src/i18n.ts
  var data = typeof window !== "undefined" ? window.evoSupportWords : void 0;
  var i18n = createI18n(data, "evo-support");
  var __ = (text, domain) => i18n.__(text, domain);
  var sprintf2 = sprintf;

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
    let asking = null;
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
    const keep = (given) => {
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
      if (asking) return asking;
      asking = fetch(endpoint, { method: "POST", credentials: "omit", headers: { "Content-Type": "application/json" }, body: "{}" }).then(async (response) => {
        var _a2, _b;
        const answer = await response.json().catch(() => null);
        if (id() < 0) return id();
        if (!response.ok || !keep(String((_a2 = answer == null ? void 0 : answer.token) != null ? _a2 : ""))) throw new Error("wordplus-visitor: " + ((_b = answer == null ? void 0 : answer.code) != null ? _b : response.status));
        return id();
      }).finally(() => {
        asking = null;
      });
      return asking;
    };
    const forget = () => {
      held = "";
      try {
        window.localStorage.removeItem(key);
      } catch {
      }
    };
    return { token, id, headers, ensure, keep, forget };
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

  // ── packages/widget/src/website.ts
  var config = window.evoSupport;
  var _a;
  var visitor = (_a = window.evoSupportVisitor) != null ? _a : window.evoSupportVisitor = websiteVisitor(config.visitor.endpoint, config.rest);
  var route = (path) => config.rest.includes("?") ? config.rest + path.replace("?", "&") : config.rest + path;
  async function post(path, body) {
    var _a2;
    await visitor.ensure();
    const response = await fetch(route(path), { method: "POST", credentials: "omit", headers: { "Content-Type": "application/json", Accept: "application/json", ...visitor.headers() }, body: JSON.stringify(body) });
    const answer = await response.json().catch(() => null);
    if (!response.ok) throw Object.assign(new Error(String((_a2 = answer == null ? void 0 : answer.message) != null ? _a2 : response.status)), { answer });
    return answer;
  }
  var identified = "";
  async function identify() {
    var _a2, _b, _c;
    samePerson(config);
    const user = (_a2 = window.EvoSupport) == null ? void 0 : _a2.user;
    if (!(user == null ? void 0 : user.email)) return;
    const said = JSON.stringify([(_b = user.name) != null ? _b : "", user.email, (_c = user.signature) != null ? _c : ""]);
    if (said === identified) return;
    identified = said;
    await post("chat/me", { ...user.name ? { name: user.name } : {}, email: user.email, ...user.signature ? { signature: user.signature } : {} }).catch(() => {
      identified = "";
    });
  }
  var CHECK = /[#&]evo-support-check=([a-z0-9-]+\.[0-9]+\.[0-9]+\.[a-f0-9]{32})/;
  var STYLE = `.bsp-check{position:absolute;inset-inline:0;bottom:0;z-index:5;display:flex;flex-direction:column;gap:14px;padding:22px 18px;background:var(--bsp-note-bg);color:var(--bsp-ink);overflow-y:auto}
.bsp-check-mark{width:44px;height:44px;border-radius:50%;background:#DCFCE7;color:#15803D;display:flex;align-items:center;justify-content:center;flex:none}
.bsp-check-title{font-size:19px;font-weight:700;line-height:1.3;overflow-wrap:anywhere}
.bsp-check-text{font-size:14px;line-height:1.55;color:var(--bsp-ink-2)}
.bsp-check-note{font-size:13px;line-height:1.5;color:var(--bsp-ink-3)}
.bsp-check-sent{padding:12px 14px;border-radius:12px;background:var(--bsp-bg);border:1px solid var(--bsp-line);font-size:13.5px;line-height:1.5}
.bsp-check-sent.is-error{color:var(--bsp-error);background:var(--bsp-error-bg);border-color:transparent}
.bsp-check-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:auto}
.bsp-check-actions button{height:36px;padding:0 14px;font:inherit;font-size:13.5px;font-weight:600;border-radius:999px;cursor:pointer}
.bsp-check-send{border:0;background:var(--bsp-accent);color:#FFFFFF}
.bsp-check-done{border:1px solid var(--bsp-line);background:var(--bsp-bg);color:var(--bsp-ink-2)}
.bsp-check-done:hover{background:var(--bsp-surface)}
.bsp-check button:focus-visible{outline:3px solid var(--bsp-accent);outline-offset:2px}
.bsp-check button[disabled]{opacity:.6;cursor:default}`;
  var MARK = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
  var make = (tag, cls, text = "") => {
    const node = document.createElement(tag);
    node.className = cls;
    node.textContent = text;
    return node;
  };
  async function check(host, token) {
    const url = new URL(window.location.href);
    url.hash = url.hash.replace(CHECK, "").replace(/^#&?$/, "");
    window.history.replaceState(window.history.state, "", url.toString());
    let lines;
    try {
      lines = await post("chat/test", { token });
    } catch (error) {
      lines = { host: window.location.host, lines: [String(error.message)] };
    }
    const panel = host.root.querySelector(".bsp-panel");
    if (!panel) return;
    if (!host.shadow.querySelector("style[data-ls-check]")) {
      const style = make("style", "");
      style.dataset.lsCheck = "";
      style.textContent = STYLE;
      host.shadow.append(style);
    }
    const card = make("div", "bsp-check");
    card.setAttribute("role", "region");
    const title = sprintf2(__("Evo Support is on %s", "evo-support"), lines.host);
    card.setAttribute("aria-label", title);
    const mark = make("span", "bsp-check-mark");
    mark.innerHTML = MARK;
    const sent = make("div", "bsp-check-sent");
    sent.setAttribute("role", "status");
    sent.hidden = true;
    const actions = make("div", "bsp-check-actions");
    const send = make("button", "bsp-check-send", __("Send a test message", "evo-support"));
    const done = make("button", "bsp-check-done", __("Done", "evo-support"));
    send.type = done.type = "button";
    actions.append(send, done);
    card.append(mark, make("span", "bsp-check-title", title), make("span", "bsp-check-text", lines.lines.join(" ")), make("span", "bsp-check-note", __("Only you see this, because you opened the page from Settings. Visitors see the chat as usual.", "evo-support")), sent, actions);
    const place = () => {
      var _a2, _b;
      card.style.top = ((_b = (_a2 = panel.querySelector(".bsp-head")) == null ? void 0 : _a2.offsetHeight) != null ? _b : 64) + "px";
    };
    place();
    panel.append(card);
    window.addEventListener("resize", place);
    send.addEventListener("click", async () => {
      send.disabled = true;
      try {
        await post("chat/test", { token, send: true, page_url: window.location.href.slice(0, 500), page_title: document.title.slice(0, 255) });
        sent.className = "bsp-check-sent";
        sent.textContent = __("Test message sent. It is in the inbox now, marked Test, and closes itself in an hour.", "evo-support");
      } catch (error) {
        sent.className = "bsp-check-sent is-error";
        sent.textContent = String(error.message);
        send.disabled = false;
      }
      sent.hidden = false;
    });
    done.addEventListener("click", () => {
      window.removeEventListener("resize", place);
      card.remove();
    });
    send.focus();
  }
  window.evoSupportWebsite = (host) => {
    var _a2;
    void identify();
    document.addEventListener("evosupport", () => void identify());
    const token = (_a2 = CHECK.exec(window.location.hash)) == null ? void 0 : _a2[1];
    if (token) void check(host, token);
  };
})();
