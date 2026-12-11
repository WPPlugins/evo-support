/*! Evo Support, the visitor panel, readable. Built with esbuild from the TypeScript of the plugin, each part under a line naming the file it comes from. Sites load the minified copy beside it, panel.min.js. It includes: @tannin/compile 1.1.0, MIT License, Copyright Andrew Duthie. @tannin/evaluate 1.2.0, MIT License, Copyright Andrew Duthie. @tannin/plural-forms 1.1.0, MIT License, Copyright Andrew Duthie. @tannin/postfix 1.1.0, MIT License, Copyright Andrew Duthie. @wordplus/realtime-ui 1.2.0, MIT License, Copyright (c) 2026 WordPlus. @wordpress/i18n 5.26.0, GPL 2.0 or later, Copyright 2016-2025 by the contributors, Copyright 2003-2010 by the contributors. memize 2.1.1, MIT License, Copyright Andrew Duthie. preact 10.29.8, MIT License, Copyright (c) 2015-present Jason Miller. react-merge-refs 2.1.1, MIT License, Copyright (c) 2020 Greg Bergé. sprintf-js 1.1.3, BSD 3-Clause License, Copyright (c) 2007-present, Alexandru Mărășteanu. tannin 1.2.0, MIT License, Copyright Andrew Duthie. */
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
    } catch (e3) {
      throw mod = 0, e3;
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
        function sprintf4(key) {
          return sprintf_format(sprintf_parse(key), arguments);
        }
        function vsprintf(fmt, argv) {
          return sprintf4.apply(null, [fmt].concat(argv || []));
        }
        function sprintf_format(parse_tree, argv) {
          var cursor = 1, tree_length = parse_tree.length, arg, output = "", i3, k4, ph, pad, pad_character, pad_length, is_positive, sign;
          for (i3 = 0; i3 < tree_length; i3++) {
            if (typeof parse_tree[i3] === "string") {
              output += parse_tree[i3];
            } else if (typeof parse_tree[i3] === "object") {
              ph = parse_tree[i3];
              if (ph.keys) {
                arg = argv[cursor];
                for (k4 = 0; k4 < ph.keys.length; k4++) {
                  if (arg == void 0) {
                    throw new Error(sprintf4('[sprintf] Cannot access property "%s" of undefined value "%s"', ph.keys[k4], ph.keys[k4 - 1]));
                  }
                  arg = arg[ph.keys[k4]];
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
                throw new TypeError(sprintf4("[sprintf] expecting number but found %T", arg));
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
          exports["sprintf"] = sprintf4;
          exports["vsprintf"] = vsprintf;
        }
        if (typeof window !== "undefined") {
          window["sprintf"] = sprintf4;
          window["vsprintf"] = vsprintf;
          if (typeof define === "function" && define["amd"]) {
            define(function() {
              return {
                "sprintf": sprintf4,
                "vsprintf": vsprintf
              };
            });
          }
        }
      })();
    }
  });

  // ── preact/dist/preact.module.js
  var n;
  var l;
  var u;
  var t;
  var i;
  var r;
  var o;
  var e;
  var f;
  var c;
  var a;
  var s;
  var h;
  var p;
  var v;
  var y;
  var d = {};
  var w = [];
  var _ = /acit|ex(?:s|g|n|p|$)|rph|grid|ows|mnc|ntw|ine[ch]|zoo|^ord|itera/i;
  var g = Array.isArray;
  function m(n2, l3) {
    for (var u4 in l3) n2[u4] = l3[u4];
    return n2;
  }
  function b(n2) {
    n2 && n2.parentNode && n2.parentNode.removeChild(n2);
  }
  function k(l3, u4, t3) {
    var i3, r3, o4, e3 = {};
    for (o4 in u4) "key" == o4 ? i3 = u4[o4] : "ref" == o4 ? r3 = u4[o4] : e3[o4] = u4[o4];
    if (arguments.length > 2 && (e3.children = arguments.length > 3 ? n.call(arguments, 2) : t3), "function" == typeof l3 && null != l3.defaultProps) for (o4 in l3.defaultProps) void 0 === e3[o4] && (e3[o4] = l3.defaultProps[o4]);
    return x(l3, e3, i3, r3, null);
  }
  function x(n2, t3, i3, r3, o4) {
    var e3 = { type: n2, props: t3, key: i3, ref: r3, __k: null, __: null, __b: 0, __e: null, __c: null, constructor: void 0, __v: null == o4 ? ++u : o4, __i: -1, __u: 0 };
    return null == o4 && null != l.vnode && l.vnode(e3), e3;
  }
  function M() {
    return { current: null };
  }
  function S(n2) {
    return n2.children;
  }
  function C(n2, l3) {
    this.props = n2, this.context = l3;
  }
  function $(n2, l3) {
    if (null == l3) return n2.__ ? $(n2.__, n2.__i + 1) : null;
    for (var u4; l3 < n2.__k.length; l3++) if (null != (u4 = n2.__k[l3]) && null != u4.__e) return u4.__e;
    return "function" == typeof n2.type ? $(n2) : null;
  }
  function I(n2) {
    if (n2.__P && n2.__d) {
      var u4 = n2.__v, t3 = u4.__e, i3 = [], r3 = [], o4 = m({}, u4);
      o4.__v = u4.__v + 1, l.vnode && l.vnode(o4), q(n2.__P, o4, u4, n2.__n, n2.__P.namespaceURI, 32 & u4.__u ? [t3] : null, i3, null == t3 ? $(u4) : t3, !!(32 & u4.__u), r3), o4.__v = u4.__v, o4.__.__k[o4.__i] = o4, D(i3, o4, r3), u4.__e = u4.__ = null, o4.__e != t3 && P(o4);
    }
  }
  function P(n2) {
    if (null != (n2 = n2.__) && null != n2.__c) return n2.__e = n2.__c.base = null, n2.__k.some(function(l3) {
      if (null != l3 && null != l3.__e) return n2.__e = n2.__c.base = l3.__e;
    }), P(n2);
  }
  function A(n2) {
    (!n2.__d && (n2.__d = true) && i.push(n2) && !H.__r++ || r != l.debounceRendering) && ((r = l.debounceRendering) || o)(H);
  }
  function H() {
    try {
      for (var n2, l3 = 1; i.length; ) i.length > l3 && i.sort(e), n2 = i.shift(), l3 = i.length, I(n2);
    } finally {
      i.length = H.__r = 0;
    }
  }
  function L(n2, l3, u4, t3, i3, r3, o4, e3, f4, c3, a3) {
    var s3, h3, p3, v3, y3, _3, g4 = t3 && t3.__k || w, m3 = l3.length;
    for (f4 = T(u4, l3, g4, f4, m3), s3 = 0; s3 < m3; s3++) null != (p3 = u4.__k[s3]) && (h3 = -1 != p3.__i && g4[p3.__i] || d, p3.__i = s3, _3 = q(n2, p3, h3, i3, r3, o4, e3, f4, c3, a3), v3 = p3.__e, p3.ref && h3.ref != p3.ref && (h3.ref && J(h3.ref, null, p3), a3.push(p3.ref, p3.__c || v3, p3)), null == y3 && null != v3 && (y3 = v3), 4 & p3.__u ? (f4 = j(p3, f4, n2), h3.__e && (h3.__e = null)) : "function" == typeof p3.type && void 0 !== _3 ? f4 = _3 : v3 && (f4 = v3.nextSibling), p3.__u &= -7);
    return u4.__e = y3, f4;
  }
  function T(n2, l3, u4, t3, i3) {
    var r3, o4, e3, f4, c3, a3 = u4.length, s3 = a3, h3 = 0;
    for (n2.__k = new Array(i3), r3 = 0; r3 < i3; r3++) null != (o4 = l3[r3]) && "boolean" != typeof o4 && "function" != typeof o4 ? ("string" == typeof o4 || "number" == typeof o4 || "bigint" == typeof o4 || o4.constructor == String ? o4 = n2.__k[r3] = x(null, o4, null, null, null) : g(o4) ? o4 = n2.__k[r3] = x(S, { children: o4 }, null, null, null) : void 0 === o4.constructor && o4.__b > 0 ? o4 = n2.__k[r3] = x(o4.type, o4.props, o4.key, o4.ref ? o4.ref : null, o4.__v) : n2.__k[r3] = o4, f4 = r3 + h3, o4.__ = n2, o4.__b = n2.__b + 1, e3 = null, -1 != (c3 = o4.__i = O(o4, u4, f4, s3)) && (s3--, (e3 = u4[c3]) && (e3.__u |= 2)), null == e3 || null == e3.__v ? (-1 == c3 && (i3 > a3 ? h3-- : i3 < a3 && h3++), "function" != typeof o4.type && (o4.__u |= 4)) : c3 != f4 && (c3 == f4 - 1 ? h3-- : c3 == f4 + 1 ? h3++ : (c3 > f4 ? h3-- : h3++, o4.__u |= 4))) : n2.__k[r3] = null;
    if (s3) for (r3 = 0; r3 < a3; r3++) null != (e3 = u4[r3]) && 0 == (2 & e3.__u) && (e3.__e == t3 && (t3 = $(e3)), K(e3, e3));
    return t3;
  }
  function j(n2, l3, u4) {
    var t3, i3;
    if ("function" == typeof n2.type) {
      for (t3 = n2.__k, i3 = 0; t3 && i3 < t3.length; i3++) t3[i3] && (t3[i3].__ = n2, l3 = j(t3[i3], l3, u4));
      return l3;
    }
    n2.__e != l3 && (l3 && n2.type && !l3.parentNode && (l3 = $(n2)), l3 = u4.insertBefore(n2.__e, l3 || null));
    do {
      l3 = l3 && l3.nextSibling;
    } while (null != l3 && 8 == l3.nodeType);
    return l3;
  }
  function F(n2, l3) {
    return l3 = l3 || [], null == n2 || "boolean" == typeof n2 || (g(n2) ? n2.some(function(n3) {
      F(n3, l3);
    }) : l3.push(n2)), l3;
  }
  function O(n2, l3, u4, t3) {
    var i3, r3, o4, e3 = n2.key, f4 = n2.type, c3 = l3[u4], a3 = null != c3 && 0 == (2 & c3.__u);
    if (null === c3 && null == e3 || a3 && e3 == c3.key && f4 == c3.type) return u4;
    if (t3 > (a3 ? 1 : 0)) {
      for (i3 = u4 - 1, r3 = u4 + 1; i3 >= 0 || r3 < l3.length; ) if (null != (c3 = l3[o4 = i3 >= 0 ? i3-- : r3++]) && 0 == (2 & c3.__u) && e3 == c3.key && f4 == c3.type) return o4;
    }
    return -1;
  }
  function z(n2, l3, u4) {
    "-" == l3[0] ? n2.setProperty(l3, null == u4 ? "" : u4) : n2[l3] = null == u4 ? "" : "number" != typeof u4 || _.test(l3) ? u4 : u4 + "px";
  }
  function N(n2, l3, u4, t3, i3) {
    var r3, o4;
    n: if ("style" == l3) if ("string" == typeof u4) n2.style.cssText = u4;
    else {
      if ("string" == typeof t3 && (n2.style.cssText = t3 = ""), t3) for (l3 in t3) u4 && l3 in u4 || z(n2.style, l3, "");
      if (u4) for (l3 in u4) t3 && u4[l3] == t3[l3] || z(n2.style, l3, u4[l3]);
    }
    else if ("o" == l3[0] && "n" == l3[1]) r3 = l3 != (l3 = l3.replace(s, "$1")), o4 = l3.toLowerCase(), l3 = o4 in n2 || "onFocusOut" == l3 || "onFocusIn" == l3 ? o4.slice(2) : l3.slice(2), n2.l || (n2.l = {}), n2.l[l3 + r3] = u4, u4 ? t3 ? u4[a] = t3[a] : (u4[a] = h, n2.addEventListener(l3, r3 ? v : p, r3)) : n2.removeEventListener(l3, r3 ? v : p, r3);
    else {
      if ("http://www.w3.org/2000/svg" == i3) l3 = l3.replace(/xlink(H|:h)/, "h").replace(/sName$/, "s");
      else if ("width" != l3 && "height" != l3 && "href" != l3 && "list" != l3 && "form" != l3 && "tabIndex" != l3 && "download" != l3 && "rowSpan" != l3 && "colSpan" != l3 && "role" != l3 && "popover" != l3 && l3 in n2) try {
        n2[l3] = null == u4 ? "" : u4;
        break n;
      } catch (n3) {
      }
      "function" == typeof u4 || (null == u4 || false === u4 && "-" != l3[4] ? n2.removeAttribute(l3) : n2.setAttribute(l3, "popover" == l3 && 1 == u4 ? "" : u4));
    }
  }
  function V(n2) {
    return function(u4) {
      if (this.l) {
        var t3 = this.l[u4.type + n2];
        if (null == u4[c]) u4[c] = h++;
        else if (u4[c] < t3[a]) return;
        return t3(l.event ? l.event(u4) : u4);
      }
    };
  }
  function q(n2, u4, t3, i3, r3, o4, e3, f4, c3, a3) {
    var s3, h3, p3, v3, y3, d3, _3, k4, x4, M3, I3, P4, A4, H3, T4, j4, F4 = u4.type;
    if (void 0 !== u4.constructor) return null;
    128 & t3.__u && (c3 = !!(32 & t3.__u), o4 = [f4 = u4.__e = t3.__e]), (s3 = l.__b) && s3(u4);
    n: if ("function" == typeof F4) {
      h3 = e3.length;
      try {
        if (x4 = u4.props, M3 = F4.prototype && F4.prototype.render, I3 = (s3 = F4.contextType) && i3[s3.__c], P4 = s3 ? I3 ? I3.props.value : s3.__ : i3, t3.__c ? k4 = (p3 = u4.__c = t3.__c).__ = p3.__E : (M3 ? u4.__c = p3 = new F4(x4, P4) : (u4.__c = p3 = new C(x4, P4), p3.constructor = F4, p3.render = Q), I3 && I3.sub(p3), p3.state || (p3.state = {}), p3.__n = i3, v3 = p3.__d = true, p3.__h = [], p3._sb = []), M3 && null == p3.__s && (p3.__s = p3.state), M3 && null != F4.getDerivedStateFromProps && (p3.__s == p3.state && (p3.__s = m({}, p3.__s)), m(p3.__s, F4.getDerivedStateFromProps(x4, p3.__s))), y3 = p3.props, d3 = p3.state, p3.__v = u4, v3) M3 && null == F4.getDerivedStateFromProps && null != p3.componentWillMount && p3.componentWillMount(), M3 && null != p3.componentDidMount && p3.__h.push(p3.componentDidMount);
        else {
          if (M3 && null == F4.getDerivedStateFromProps && x4 !== y3 && null != p3.componentWillReceiveProps && p3.componentWillReceiveProps(x4, P4), u4.__v == t3.__v || !p3.__e && null != p3.shouldComponentUpdate && false === p3.shouldComponentUpdate(x4, p3.__s, P4)) {
            u4.__v != t3.__v && (p3.props = x4, p3.state = p3.__s, p3.__d = false), u4.__e = t3.__e, u4.__k = t3.__k, u4.__k.some(function(n3) {
              n3 && (n3.__ = u4);
            }), w.push.apply(p3.__h, p3._sb), p3._sb = [], p3.__h.length && e3.push(p3), f4 = $(t3);
            break n;
          }
          null != p3.componentWillUpdate && p3.componentWillUpdate(x4, p3.__s, P4), M3 && null != p3.componentDidUpdate && p3.__h.push(function() {
            p3.componentDidUpdate(y3, d3, _3);
          });
        }
        if (p3.context = P4, p3.props = x4, p3.__P = n2, p3.__e = false, A4 = l.__r, H3 = 0, M3) p3.state = p3.__s, p3.__d = false, A4 && A4(u4), s3 = p3.render(p3.props, p3.state, p3.context), w.push.apply(p3.__h, p3._sb), p3._sb = [];
        else do {
          p3.__d = false, A4 && A4(u4), s3 = p3.render(p3.props, p3.state, p3.context), p3.state = p3.__s;
        } while (p3.__d && ++H3 < 25);
        p3.state = p3.__s, null != p3.getChildContext && (i3 = m(m({}, i3), p3.getChildContext())), M3 && !v3 && null != p3.getSnapshotBeforeUpdate && (_3 = p3.getSnapshotBeforeUpdate(y3, d3)), T4 = null != s3 && s3.type === S && null == s3.key ? E(s3.props.children) : s3, f4 = L(n2, g(T4) ? T4 : [T4], u4, t3, i3, r3, o4, e3, f4, c3, a3), p3.base = u4.__e, u4.__u &= -161, p3.__h.length && e3.push(p3), k4 && (p3.__E = p3.__ = null);
      } catch (n3) {
        if (e3.length = h3, u4.__v = null, c3 || null != o4) {
          if (n3.then) {
            for (u4.__u |= c3 ? 160 : 128; f4 && 8 == f4.nodeType && f4.nextSibling; ) f4 = f4.nextSibling;
            null != o4 && (o4[o4.indexOf(f4)] = null), u4.__e = f4;
          } else if (null != o4) for (j4 = o4.length; j4--; ) b(o4[j4]);
        } else u4.__e = t3.__e;
        null == u4.__k && (u4.__k = t3.__k || []), n3.then || B(u4), l.__e(n3, u4, t3);
      }
    } else null == o4 && u4.__v == t3.__v ? (u4.__k = t3.__k, u4.__e = t3.__e) : f4 = u4.__e = G(t3.__e, u4, t3, i3, r3, o4, e3, c3, a3);
    return (s3 = l.diffed) && s3(u4), 128 & u4.__u ? void 0 : f4;
  }
  function B(n2) {
    n2 && (n2.__c && (n2.__c.__e = true), n2.__k && n2.__k.some(B));
  }
  function D(n2, u4, t3) {
    for (var i3 = 0; i3 < t3.length; i3++) J(t3[i3], t3[++i3], t3[++i3]);
    l.__c && l.__c(u4, n2), n2.some(function(u5) {
      try {
        n2 = u5.__h, u5.__h = [], n2.some(function(n3) {
          n3.call(u5);
        });
      } catch (n3) {
        l.__e(n3, u5.__v);
      }
    });
  }
  function E(n2) {
    return "object" != typeof n2 || null == n2 || n2.__b > 0 ? n2 : g(n2) ? n2.map(E) : void 0 !== n2.constructor ? null : m({}, n2);
  }
  function G(u4, t3, i3, r3, o4, e3, f4, c3, a3) {
    var s3, h3, p3, v3, y3, w4, _3, m3 = i3.props || d, k4 = t3.props, x4 = t3.type;
    if ("svg" == x4 ? o4 = "http://www.w3.org/2000/svg" : "math" == x4 ? o4 = "http://www.w3.org/1998/Math/MathML" : o4 || (o4 = "http://www.w3.org/1999/xhtml"), null != e3) {
      for (s3 = 0; s3 < e3.length; s3++) if ((y3 = e3[s3]) && "setAttribute" in y3 == !!x4 && (x4 ? y3.localName == x4 : 3 == y3.nodeType)) {
        u4 = y3, e3[s3] = null;
        break;
      }
    }
    if (null == u4) {
      if (null == x4) return document.createTextNode(k4);
      u4 = document.createElementNS(o4, x4, k4.is && k4), c3 && (l.__m && l.__m(t3, e3), c3 = false), e3 = null;
    }
    if (null == x4) m3 === k4 || c3 && u4.data == k4 || (u4.data = k4);
    else {
      if (e3 = "textarea" == x4 && null != k4.defaultValue ? null : e3 && n.call(u4.childNodes), !c3 && null != e3) for (m3 = {}, s3 = 0; s3 < u4.attributes.length; s3++) m3[(y3 = u4.attributes[s3]).name] = y3.value;
      for (s3 in m3) y3 = m3[s3], "dangerouslySetInnerHTML" == s3 ? p3 = y3 : "children" == s3 || s3 in k4 || "value" == s3 && "defaultValue" in k4 || "checked" == s3 && "defaultChecked" in k4 || N(u4, s3, null, y3, o4);
      for (s3 in k4) y3 = k4[s3], "children" == s3 ? v3 = y3 : "dangerouslySetInnerHTML" == s3 ? h3 = y3 : "value" == s3 ? w4 = y3 : "checked" == s3 ? _3 = y3 : c3 && "function" != typeof y3 || m3[s3] === y3 || N(u4, s3, y3, m3[s3], o4);
      if (h3) c3 || p3 && (h3.__html == p3.__html || h3.__html == u4.innerHTML) || (u4.innerHTML = h3.__html), t3.__k = [];
      else if (p3 && (u4.innerHTML = ""), L("template" == t3.type ? u4.content : u4, g(v3) ? v3 : [v3], t3, i3, r3, "foreignObject" == x4 ? "http://www.w3.org/1999/xhtml" : o4, e3, f4, e3 ? e3[0] : i3.__k && $(i3, 0), c3, a3), null != e3) for (s3 = e3.length; s3--; ) b(e3[s3]);
      c3 && "textarea" != x4 || (s3 = "value", "progress" == x4 && null == w4 ? u4.removeAttribute("value") : null != w4 && (w4 !== u4[s3] || "progress" == x4 && !w4 || "option" == x4 && w4 != m3[s3]) && N(u4, s3, w4, m3[s3], o4), s3 = "checked", null != _3 && _3 != u4[s3] && N(u4, s3, _3, m3[s3], o4));
    }
    return u4;
  }
  function J(n2, u4, t3) {
    try {
      if ("function" == typeof n2) {
        var i3 = "function" == typeof n2.__u;
        i3 && n2.__u(), i3 && null == u4 || (n2.__u = n2(u4));
      } else n2.current = u4;
    } catch (n3) {
      l.__e(n3, t3);
    }
  }
  function K(n2, u4, t3) {
    var i3, r3;
    if (l.unmount && l.unmount(n2), (i3 = n2.ref) && (i3.current && i3.current != n2.__e || J(i3, null, u4)), null != (i3 = n2.__c)) {
      if (i3.componentWillUnmount) try {
        i3.componentWillUnmount();
      } catch (n3) {
        l.__e(n3, u4);
      }
      i3.base = i3.__P = i3.__n = null;
    }
    if (i3 = n2.__k) for (r3 = 0; r3 < i3.length; r3++) i3[r3] && K(i3[r3], u4, t3 || "function" != typeof n2.type);
    t3 || b(n2.__e), n2.__c = n2.__ = n2.__e = void 0;
  }
  function Q(n2, l3, u4) {
    return this.constructor(n2, u4);
  }
  function R(u4, t3, i3) {
    var r3, o4, e3, f4;
    t3 == document && (t3 = document.documentElement), l.__ && l.__(u4, t3), o4 = (r3 = "function" == typeof i3) ? null : i3 && i3.__k || t3.__k, e3 = [], f4 = [], q(t3, u4 = (!r3 && i3 || t3).__k = k(S, null, [u4]), o4 || d, d, t3.namespaceURI, !r3 && i3 ? [i3] : o4 ? null : t3.firstChild ? n.call(t3.childNodes) : null, e3, !r3 && i3 ? i3 : o4 ? o4.__e : t3.firstChild, r3, f4), D(e3, u4, f4), u4.props.children = null;
  }
  function U(n2, l3) {
    R(n2, l3, U);
  }
  function W(l3, u4, t3) {
    var i3, r3, o4, e3, f4 = m({}, l3.props);
    for (o4 in l3.type && l3.type.defaultProps && (e3 = l3.type.defaultProps), u4) "key" == o4 ? i3 = u4[o4] : "ref" == o4 ? r3 = u4[o4] : f4[o4] = void 0 === u4[o4] && null != e3 ? e3[o4] : u4[o4];
    return arguments.length > 2 && (f4.children = arguments.length > 3 ? n.call(arguments, 2) : t3), x(l3.type, f4, i3 || l3.key, r3 || l3.ref, null);
  }
  function X(n2) {
    function l3(n3) {
      var u4, t3;
      return this.getChildContext || (u4 = new Set(), (t3 = {})[l3.__c] = this, this.getChildContext = function() {
        return t3;
      }, this.componentWillUnmount = function() {
        u4 = null;
      }, this.shouldComponentUpdate = function(n4) {
        this.props.value != n4.value && u4.forEach(function(n5) {
          n5.__e = true, A(n5);
        });
      }, this.sub = function(n4) {
        u4.add(n4);
        var l4 = n4.componentWillUnmount;
        n4.componentWillUnmount = function() {
          u4 && u4.delete(n4), l4 && l4.call(n4);
        };
      }), n3.children;
    }
    return l3.__c = "__cC" + y++, l3.__ = n2, l3.Provider = l3.__l = (l3.Consumer = function(n3, l4) {
      return n3.children(l4);
    }).contextType = l3, l3;
  }
  n = w.slice, l = { __e: function(n2, l3, u4, t3) {
    for (var i3, r3, o4; l3 = l3.__; ) if ((i3 = l3.__c) && !i3.__) try {
      if ((r3 = i3.constructor) && null != r3.getDerivedStateFromError && (i3.setState(r3.getDerivedStateFromError(n2)), o4 = i3.__d), null != i3.componentDidCatch && (i3.componentDidCatch(n2, t3 || {}), o4 = i3.__d), o4) return i3.__E = i3;
    } catch (l4) {
      n2 = l4;
    }
    throw n2;
  } }, u = 0, t = function(n2) {
    return null != n2 && void 0 === n2.constructor;
  }, C.prototype.setState = function(n2, l3) {
    var u4;
    u4 = null != this.__s && this.__s != this.state ? this.__s : this.__s = m({}, this.state), "function" == typeof n2 && (n2 = n2(m({}, u4), this.props)), n2 && m(u4, n2), null != n2 && this.__v && (l3 && this._sb.push(l3), A(this));
  }, C.prototype.forceUpdate = function(n2) {
    this.__v && (this.__e = true, n2 && this.__h.push(n2), A(this));
  }, C.prototype.render = S, i = [], o = "function" == typeof Promise ? Promise.prototype.then.bind(Promise.resolve()) : setTimeout, e = function(n2, l3) {
    return n2.__v.__b - l3.__v.__b;
  }, H.__r = 0, f = Math.random().toString(8), c = "__d" + f, a = "__a" + f, s = /(PointerCapture)$|Capture$/i, h = 0, p = V(false), v = V(true), y = 0;

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/inc/globals.ts
  function __(text, domain) {
    return host().translate(text, void 0, domain);
  }
  function _x(text, context, domain) {
    return host().translate(text, context, domain);
  }
  function _nx(single, plural, count, context, domain) {
    return host().translatePlural(single, plural, count, context, domain);
  }
  function sprintf(format, ...args) {
    let next = 0;
    return format.replace(/%(?:(\d+)\$)?([sd%])/g, (match, position, type) => {
      if (type === "%") return "%";
      const value = args[position ? Number(position) - 1 : next++];
      if (value === void 0) return match;
      return type === "d" ? String(Math.trunc(Number(value))) : String(value);
    });
  }
  function applyFilters(name, value, ...args) {
    return host().applyFilters(name, value, ...args);
  }

  // ── preact/hooks/dist/hooks.module.js
  var t2;
  var r2;
  var u2;
  var i2;
  var o2 = 0;
  var f2 = [];
  var c2 = l;
  var e2 = c2.__b;
  var a2 = c2.__r;
  var v2 = c2.diffed;
  var l2 = c2.__c;
  var m2 = c2.unmount;
  var p2 = c2.__;
  function s2(n2, t3) {
    c2.__h && c2.__h(r2, n2, o2 || t3), o2 = 0;
    var u4 = r2.__H || (r2.__H = { __: [], __h: [] });
    return n2 >= u4.__.length && u4.__.push({}), u4.__[n2];
  }
  function d2(n2) {
    return o2 = 1, y2(D2, n2);
  }
  function y2(n2, u4, i3) {
    var o4 = s2(t2++, 2);
    if (o4.t = n2, !o4.__c && (o4.__ = [i3 ? i3(u4) : D2(void 0, u4), function(n3) {
      var t3 = o4.__N ? o4.__N[0] : o4.__[0], r3 = o4.t(t3, n3);
      t3 !== r3 && (o4.__N = [r3, o4.__[1]], o4.__c.setState({}));
    }], o4.__c = r2, !r2.__f)) {
      var f4 = function(n3, t3, r3) {
        if (!o4.__c.__H) return true;
        var u5 = false, i4 = o4.__c.props !== n3;
        if (o4.__c.__H.__.some(function(n4) {
          if (n4.__N) {
            u5 = true;
            var t4 = n4.__[0];
            n4.__ = n4.__N, n4.__N = void 0, t4 !== n4.__[0] && (i4 = true);
          }
        }), c3) {
          var f5 = c3.call(this, n3, t3, r3);
          return u5 ? f5 || i4 : f5;
        }
        return !u5 || i4;
      };
      r2.__f = true;
      var c3 = r2.shouldComponentUpdate, e3 = r2.componentWillUpdate;
      r2.componentWillUpdate = function(n3, t3, r3) {
        if (this.__e) {
          var u5 = c3;
          c3 = void 0, f4(n3, t3, r3), c3 = u5;
        }
        e3 && e3.call(this, n3, t3, r3);
      }, r2.shouldComponentUpdate = f4;
    }
    return o4.__N || o4.__;
  }
  function h2(n2, u4) {
    var i3 = s2(t2++, 3);
    !c2.__s && C2(i3.__H, u4) && (i3.__ = n2, i3.u = u4, r2.__H.__h.push(i3));
  }
  function _2(n2, u4) {
    var i3 = s2(t2++, 4);
    !c2.__s && C2(i3.__H, u4) && (i3.__ = n2, i3.u = u4, r2.__h.push(i3));
  }
  function A2(n2) {
    return o2 = 5, T2(function() {
      return { current: n2 };
    }, []);
  }
  function F2(n2, t3, r3) {
    o2 = 6, _2(function() {
      if ("function" == typeof n2) {
        var r4 = n2(t3());
        return function() {
          n2(null), r4 && "function" == typeof r4 && r4();
        };
      }
      if (n2) return n2.current = t3(), function() {
        return n2.current = null;
      };
    }, null == r3 ? r3 : r3.concat(n2));
  }
  function T2(n2, r3) {
    var u4 = s2(t2++, 7);
    return C2(u4.__H, r3) && (u4.__ = n2(), u4.__H = r3, u4.__h = n2), u4.__;
  }
  function q2(n2, t3) {
    return o2 = 8, T2(function() {
      return n2;
    }, t3);
  }
  function x2(n2) {
    var u4 = r2.context[n2.__c], i3 = s2(t2++, 9);
    return i3.c = n2, u4 ? (null == i3.__ && (i3.__ = true, u4.sub(r2)), u4.props.value) : n2.__;
  }
  function P2(n2, t3) {
    c2.useDebugValue && c2.useDebugValue(t3 ? t3(n2) : n2);
  }
  function g2() {
    var n2 = s2(t2++, 11);
    if (!n2.__) {
      for (var u4 = r2.__v; null !== u4 && !u4.__m && null !== u4.__; ) u4 = u4.__;
      var i3 = u4.__m || (u4.__m = [0, 0]);
      n2.__ = "P" + i3[0] + "-" + i3[1]++;
    }
    return n2.__;
  }
  function j2() {
    for (var n2; n2 = f2.shift(); ) {
      var t3 = n2.__H;
      if (n2.__P && t3) try {
        t3.__h.some(z2), t3.__h.some(B2), t3.__h = [];
      } catch (r3) {
        t3.__h = [], c2.__e(r3, n2.__v);
      }
    }
  }
  c2.__b = function(n2) {
    r2 = null, e2 && e2(n2);
  }, c2.__ = function(n2, t3) {
    n2 && t3.__k && t3.__k.__m && (n2.__m = t3.__k.__m), p2 && p2(n2, t3);
  }, c2.__r = function(n2) {
    a2 && a2(n2), t2 = 0;
    var i3 = (r2 = n2.__c).__H;
    i3 && (u2 === r2 ? (i3.__h = [], r2.__h = [], i3.__.some(function(n3) {
      n3.__N && (n3.__ = n3.__N), n3.u = n3.__N = void 0;
    })) : (i3.__h.some(z2), i3.__h.some(B2), i3.__h = [], t2 = 0)), u2 = r2;
  }, c2.diffed = function(n2) {
    v2 && v2(n2);
    var t3 = n2.__c;
    t3 && t3.__H && (t3.__H.__h.length && (1 !== f2.push(t3) && i2 === c2.requestAnimationFrame || ((i2 = c2.requestAnimationFrame) || w2)(j2)), t3.__H.__.some(function(n3) {
      n3.u && (n3.__H = n3.u, n3.u = void 0);
    })), u2 = r2 = null;
  }, c2.__c = function(n2, t3) {
    t3.some(function(n3) {
      try {
        n3.__h.some(z2), n3.__h = n3.__h.filter(function(n4) {
          return !n4.__ || B2(n4);
        });
      } catch (r3) {
        t3.some(function(n4) {
          n4.__h && (n4.__h = []);
        }), t3 = [], c2.__e(r3, n3.__v);
      }
    }), l2 && l2(n2, t3);
  }, c2.unmount = function(n2) {
    m2 && m2(n2);
    var t3, r3 = n2.__c;
    r3 && r3.__H && (r3.__H.__.some(function(n3) {
      try {
        z2(n3);
      } catch (n4) {
        t3 = n4;
      }
    }), r3.__H = void 0, t3 && c2.__e(t3, r3.__v));
  };
  var k2 = "function" == typeof requestAnimationFrame;
  function w2(n2) {
    var t3, r3 = function() {
      clearTimeout(u4), k2 && cancelAnimationFrame(t3), setTimeout(n2);
    }, u4 = setTimeout(r3, 35);
    k2 && (t3 = requestAnimationFrame(r3));
  }
  function z2(n2) {
    var t3 = r2, u4 = n2.__c;
    "function" == typeof u4 && (n2.__c = void 0, u4()), r2 = t3;
  }
  function B2(n2) {
    var t3 = r2;
    n2.__c = n2.__(), r2 = t3;
  }
  function C2(n2, t3) {
    return !n2 || n2.length !== t3.length || t3.some(function(t4, r3) {
      return t4 !== n2[r3];
    });
  }
  function D2(n2, t3) {
    return "function" == typeof t3 ? t3(n2) : t3;
  }

  // ── preact/compat/dist/compat.module.js
  function g3(n2, t3) {
    for (var e3 in t3) n2[e3] = t3[e3];
    return n2;
  }
  function E2(n2, t3) {
    for (var e3 in n2) if ("__source" !== e3 && !(e3 in t3)) return true;
    for (var r3 in t3) if ("__source" !== r3 && n2[r3] !== t3[r3]) return true;
    return false;
  }
  function C3(n2, t3) {
    var e3 = t3(), r3 = d2({ t: { __: e3, u: t3 } }), u4 = r3[0].t, o4 = r3[1];
    return _2(function() {
      u4.__ = e3, u4.u = t3, R2(u4) && o4({ t: u4 });
    }, [n2, e3, t3]), h2(function() {
      return R2(u4) && o4({ t: u4 }), n2(function() {
        R2(u4) && o4({ t: u4 });
      });
    }, [n2]), e3;
  }
  function R2(n2) {
    try {
      return !((t3 = n2.__) === (e3 = n2.u()) && (0 !== t3 || 1 / t3 == 1 / e3) || t3 != t3 && e3 != e3);
    } catch (n3) {
      return true;
    }
    var t3, e3;
  }
  function x3(n2) {
    n2();
  }
  function w3(n2) {
    return n2;
  }
  function k3() {
    return [false, x3];
  }
  var I2 = _2;
  function M2(n2, t3) {
    this.props = n2, this.context = t3;
  }
  function N2(n2, e3) {
    function r3(n3) {
      var t3 = this.props.ref;
      return t3 != n3.ref && t3 && ("function" == typeof t3 ? t3(null) : t3.current = null), e3 ? !e3(this.props, n3) || t3 != n3.ref : E2(this.props, n3);
    }
    function u4(e4) {
      return this.shouldComponentUpdate = r3, k(n2, e4);
    }
    return u4.displayName = "Memo(" + (n2.displayName || n2.name) + ")", u4.__f = u4.prototype.isReactComponent = true, u4.type = n2, u4;
  }
  (M2.prototype = new C()).isPureReactComponent = true, M2.prototype.shouldComponentUpdate = function(n2, t3) {
    return E2(this.props, n2) || E2(this.state, t3);
  };
  var T3 = l.__b;
  l.__b = function(n2) {
    n2.type && n2.type.__f && n2.ref && (n2.props.ref = n2.ref, n2.ref = null), T3 && T3(n2);
  };
  var A3 = "undefined" != typeof Symbol && Symbol.for && Symbol.for("react.forward_ref") || 3911;
  function D3(n2) {
    function t3(t4) {
      var e3 = g3({}, t4);
      return delete e3.ref, n2(e3, t4.ref || null);
    }
    return t3.$$typeof = A3, t3.render = n2, t3.prototype.isReactComponent = t3.__f = true, t3.displayName = "ForwardRef(" + (n2.displayName || n2.name) + ")", t3;
  }
  var F3 = function(n2, t3) {
    return null == n2 ? null : F(F(n2).map(t3));
  };
  var L2 = { map: F3, forEach: F3, count: function(n2) {
    return n2 ? F(n2).length : 0;
  }, only: function(n2) {
    var t3 = F(n2);
    if (1 !== t3.length) throw "Children.only";
    return t3[0];
  }, toArray: F };
  var O2 = l.__e;
  l.__e = function(n2, t3, e3, r3) {
    if (n2.then) {
      for (var u4, o4 = t3; o4 = o4.__; ) if ((u4 = o4.__c) && u4.__c) return null == t3.__e && (t3.__e = e3.__e, t3.__k = e3.__k || []), u4.__c(n2, t3);
    }
    O2(n2, t3, e3, r3);
  };
  var U2 = l.unmount;
  function V2(n2, t3, e3) {
    return n2 && (n2.__c && n2.__c.__H && (n2.__c.__H.__.forEach(function(n3) {
      "function" == typeof n3.__c && n3.__c();
    }), n2.__c.__H = null), null != (n2 = g3({}, n2)).__c && (n2.__c.__P === e3 && (n2.__c.__P = t3), n2.__c.__e = true, n2.__c = null), n2.__k = n2.__k && n2.__k.map(function(n3) {
      return V2(n3, t3, e3);
    })), n2;
  }
  function W2(n2, t3, e3) {
    return n2 && e3 && (n2.__v = null, n2.__k = n2.__k && n2.__k.map(function(n3) {
      return W2(n3, t3, e3);
    }), n2.__c && n2.__c.__P === t3 && (n2.__e && e3.appendChild(n2.__e), n2.__c.__e = true, n2.__c.__P = e3)), n2;
  }
  function P3() {
    this.__u = 0, this.o = null, this.__b = null;
  }
  function j3(n2) {
    var t3 = n2.__ && n2.__.__c;
    return t3 && t3.__a && t3.__a(n2);
  }
  function z3(n2) {
    var e3, r3, u4, o4 = null;
    function i3(i4) {
      if (e3 || (e3 = n2()).then(function(n3) {
        n3 && (o4 = n3.default || n3), u4 = true;
      }, function(n3) {
        r3 = n3, u4 = true;
      }), r3) throw r3;
      if (!u4) throw e3;
      return o4 ? k(o4, i4) : null;
    }
    return i3.displayName = "Lazy", i3.__f = true, i3;
  }
  function B3() {
    this.i = null, this.l = null;
  }
  l.unmount = function(n2) {
    var t3 = n2.__c;
    t3 && (t3.__z = true), t3 && t3.__R && t3.__R(), t3 && 32 & n2.__u && (n2.type = null), U2 && U2(n2);
  }, (P3.prototype = new C()).__c = function(n2, t3) {
    var e3 = t3.__c, r3 = this;
    null == r3.o && (r3.o = []), r3.o.push(e3);
    var u4 = j3(r3.__v), o4 = false, i3 = function() {
      o4 || r3.__z || (o4 = true, e3.__R = null, u4 ? u4(f4) : f4());
    };
    e3.__R = i3;
    var l3 = e3.__P;
    e3.__P = null;
    var f4 = function() {
      if (!--r3.__u) {
        if (r3.state.__a) {
          var n3 = r3.state.__a;
          r3.__v.__k[0] = W2(n3, n3.__c.__P, n3.__c.__O);
        }
        var t4;
        for (r3.setState({ __a: r3.__b = null }); t4 = r3.o.pop(); ) t4.__P = l3, t4.forceUpdate();
      }
    };
    r3.__u++ || 32 & t3.__u || r3.setState({ __a: r3.__b = r3.__v.__k[0] }), n2.then(i3, i3);
  }, P3.prototype.componentWillUnmount = function() {
    this.o = [];
  }, P3.prototype.render = function(n2, e3) {
    if (this.__b) {
      if (this.__v.__k) {
        var r3 = document.createElement("div"), o4 = this.__v.__k[0].__c;
        this.__v.__k[0] = V2(this.__b, r3, o4.__O = o4.__P);
      }
      this.__b = null;
    }
    var i3 = e3.__a && k(S, null, n2.fallback);
    return i3 && (i3.__u &= -33), [k(S, null, e3.__a ? null : n2.children), i3];
  };
  var H2 = function(n2, t3, e3) {
    if (++e3[1] === e3[0] && n2.l.delete(t3), n2.props.revealOrder && ("t" !== n2.props.revealOrder[0] || !n2.l.size)) for (e3 = n2.i; e3; ) {
      for (; e3.length > 3; ) e3.pop()();
      if (e3[1] < e3[0]) break;
      n2.i = e3 = e3[2];
    }
  };
  function Z(n2) {
    return this.getChildContext = function() {
      return n2.context;
    }, n2.children;
  }
  function Y(n2) {
    var e3 = this, r3 = n2.h;
    if (e3.componentWillUnmount = function() {
      R(null, e3.v), e3.v = null, e3.h = null;
    }, e3.h && e3.h !== r3 && e3.componentWillUnmount(), !e3.v) {
      for (var u4 = e3.__v; null !== u4 && !u4.__m && null !== u4.__; ) u4 = u4.__;
      e3.h = r3, e3.v = { nodeType: 1, parentNode: r3, childNodes: [], __k: { __m: u4.__m }, contains: function() {
        return true;
      }, namespaceURI: r3.namespaceURI, insertBefore: function(n3, t3) {
        this.childNodes.push(n3), e3.h.insertBefore(n3, t3);
      }, removeChild: function(n3) {
        this.childNodes.splice(this.childNodes.indexOf(n3) >>> 1, 1), e3.h.removeChild(n3);
      } };
    }
    R(k(Z, { context: e3.context }, n2.__v), e3.v);
  }
  function $2(n2, e3) {
    var r3 = k(Y, { __v: n2, h: e3 });
    return r3.containerInfo = e3, r3;
  }
  (B3.prototype = new C()).__a = function(n2) {
    var t3 = this, e3 = j3(t3.__v), r3 = t3.l.get(n2);
    return r3[0]++, function(u4) {
      var o4 = function() {
        t3.props.revealOrder ? (r3.push(u4), H2(t3, n2, r3)) : u4();
      };
      e3 ? e3(o4) : o4();
    };
  }, B3.prototype.render = function(n2) {
    this.i = null, this.l = new Map();
    var t3 = F(n2.children);
    n2.revealOrder && "b" === n2.revealOrder[0] && t3.reverse();
    for (var e3 = t3.length; e3--; ) this.l.set(t3[e3], this.i = [1, 0, this.i]);
    return n2.children;
  }, B3.prototype.componentDidUpdate = B3.prototype.componentDidMount = function() {
    var n2 = this;
    this.l.forEach(function(t3, e3) {
      H2(n2, e3, t3);
    });
  };
  var q3 = "undefined" != typeof Symbol && Symbol.for && Symbol.for("react.element") || 60103;
  var G2 = /^(?:accent|alignment|arabic|baseline|cap|clip(?!PathU)|color|dominant|fill|flood|font|glyph(?!R)|horiz|image(!S)|letter|lighting|marker(?!H|W|U)|overline|paint|pointer|shape|stop|strikethrough|stroke|text(?!L)|transform|underline|unicode|units|v|vector|vert|word|writing|x(?!C))[A-Z]/;
  var J2 = /^on(Ani|Tra|Tou|BeforeInp|Compo)/;
  var K2 = /[A-Z0-9]/g;
  var Q2 = "undefined" != typeof document;
  var X2 = function(n2) {
    return ("undefined" != typeof Symbol && "symbol" == typeof Symbol() ? /fil|che|rad/ : /fil|che|ra/).test(n2);
  };
  function nn(n2, t3, e3) {
    return null == t3.__k && (t3.textContent = ""), R(n2, t3), "function" == typeof e3 && e3(), n2 ? n2.__c : null;
  }
  function tn(n2, t3, e3) {
    return U(n2, t3), "function" == typeof e3 && e3(), n2 ? n2.__c : null;
  }
  C.prototype.isReactComponent = true, ["componentWillMount", "componentWillReceiveProps", "componentWillUpdate"].forEach(function(t3) {
    Object.defineProperty(C.prototype, t3, { configurable: true, get: function() {
      return this["UNSAFE_" + t3];
    }, set: function(n2) {
      Object.defineProperty(this, t3, { configurable: true, writable: true, value: n2 });
    } });
  });
  var en = l.event;
  l.event = function(n2) {
    return en && (n2 = en(n2)), n2.persist = function() {
    }, n2.isPropagationStopped = function() {
      return this.cancelBubble;
    }, n2.isDefaultPrevented = function() {
      return this.defaultPrevented;
    }, n2.nativeEvent = n2;
  };
  var rn;
  var un = { configurable: true, get: function() {
    return this.class;
  } };
  var on = l.vnode;
  l.vnode = function(n2) {
    "string" == typeof n2.type && (function(n3) {
      var t3 = n3.props, e3 = n3.type, u4 = {}, o4 = -1 == e3.indexOf("-");
      for (var i3 in t3) {
        var l3 = t3[i3];
        if (!("value" === i3 && "defaultValue" in t3 && null == l3 || Q2 && "children" === i3 && "noscript" === e3 || "class" === i3 || "className" === i3)) {
          var f4 = i3.toLowerCase();
          "defaultValue" === i3 && "value" in t3 && null == t3.value ? i3 = "value" : "download" === i3 && true === l3 ? l3 = "" : "translate" === f4 && "no" === l3 ? l3 = false : "o" === f4[0] && "n" === f4[1] ? "ondoubleclick" === f4 ? i3 = "ondblclick" : "onchange" !== f4 || "input" !== e3 && "textarea" !== e3 || X2(t3.type) ? "onfocus" === f4 ? i3 = "onfocusin" : "onblur" === f4 ? i3 = "onfocusout" : J2.test(i3) && (i3 = f4) : f4 = i3 = "oninput" : o4 && G2.test(i3) ? i3 = i3.replace(K2, "-$&").toLowerCase() : null === l3 && (l3 = void 0), "oninput" === f4 && u4[i3 = f4] && (i3 = "oninputCapture"), u4[i3] = l3;
        }
      }
      "select" == e3 && (u4.multiple && Array.isArray(u4.value) && (u4.value = F(t3.children).forEach(function(n4) {
        n4.props.selected = -1 != u4.value.indexOf(n4.props.value);
      })), null != u4.defaultValue && (u4.value = F(t3.children).forEach(function(n4) {
        n4.props.selected = u4.multiple ? -1 != u4.defaultValue.indexOf(n4.props.value) : u4.defaultValue == n4.props.value;
      }))), t3.class && !t3.className ? (u4.class = t3.class, Object.defineProperty(u4, "className", un)) : t3.className && (u4.class = u4.className = t3.className), n3.props = u4;
    })(n2), n2.$$typeof = q3, on && on(n2);
  };
  var ln = l.__r;
  l.__r = function(n2) {
    ln && ln(n2), rn = n2.__c;
  };
  var fn = l.diffed;
  l.diffed = function(n2) {
    fn && fn(n2);
    var t3 = n2.props, e3 = n2.__e;
    null != e3 && "textarea" === n2.type && "value" in t3 && t3.value !== e3.value && (e3.value = null == t3.value ? "" : t3.value), rn = null;
  };
  var an = { ReactCurrentDispatcher: { current: { readContext: function(n2) {
    return rn.__n[n2.__c].props.value;
  }, useCallback: q2, useContext: x2, useDebugValue: P2, useDeferredValue: w3, useEffect: h2, useId: g2, useImperativeHandle: F2, useInsertionEffect: I2, useLayoutEffect: _2, useMemo: T2, useReducer: y2, useRef: A2, useState: d2, useSyncExternalStore: C3, useTransition: k3 } } };
  function sn(n2) {
    return k.bind(null, n2);
  }
  function hn(n2) {
    return !!n2 && n2.$$typeof === q3;
  }
  function vn(n2) {
    return hn(n2) && n2.type === S;
  }
  function dn(n2) {
    return !!n2 && "string" == typeof n2.displayName && 0 == n2.displayName.indexOf("Memo(");
  }
  function mn(n2) {
    return hn(n2) ? W.apply(null, arguments) : n2;
  }
  function pn(n2) {
    return !!n2.__k && (R(null, n2), true);
  }
  function yn(n2) {
    return n2 && (n2.base || 1 === n2.nodeType && n2) || null;
  }
  var _n = function(n2, t3) {
    return n2(t3);
  };
  var bn = function(n2, t3) {
    var r3, u4 = l.debounceRendering;
    l.debounceRendering = function(n3) {
      r3 = n3;
    };
    try {
      var o4 = n2(t3);
      return r3 && r3(), o4;
    } finally {
      l.debounceRendering = u4;
    }
  };
  var Sn = hn;
  var gn = { useState: d2, useId: g2, useReducer: y2, useEffect: h2, useLayoutEffect: _2, useInsertionEffect: I2, useTransition: k3, useDeferredValue: w3, useSyncExternalStore: C3, startTransition: x3, useRef: A2, useImperativeHandle: F2, useMemo: T2, useCallback: q2, useContext: x2, useDebugValue: P2, version: "18.3.1", Children: L2, render: nn, hydrate: tn, unmountComponentAtNode: pn, createPortal: $2, createElement: k, createContext: X, createFactory: sn, cloneElement: mn, createRef: M, Fragment: S, isValidElement: hn, isElement: Sn, isFragment: vn, isMemo: dn, findDOMNode: yn, Component: C, PureComponent: M2, memo: N2, forwardRef: D3, flushSync: bn, unstable_batchedUpdates: _n, StrictMode: S, Suspense: P3, SuspenseList: B3, lazy: z3, __SECRET_INTERNALS_DO_NOT_USE_OR_YOU_WILL_BE_FIRED: an };

  // ── preact/jsx-runtime/dist/jsxRuntime.module.js
  var f3 = 0;
  function u3(e3, t3, n2, o4, i3, u4) {
    t3 || (t3 = {});
    var a3, c3, p3 = t3;
    if ("ref" in p3) for (c3 in p3 = {}, t3) "ref" == c3 ? a3 = t3[c3] : p3[c3] = t3[c3];
    var l3 = { type: e3, props: p3, key: n2, ref: a3, __k: null, __: null, __b: 0, __e: null, __c: null, constructor: void 0, __v: --f3, __i: -1, __u: 0, __source: i3, __self: u4 };
    if ("function" == typeof e3 && (a3 = e3.defaultProps)) for (c3 in a3) void 0 === p3[c3] && (p3[c3] = a3[c3]);
    return l.vnode && l.vnode(l3), l3;
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/components/users/user-avatar.tsx
  function FallbackAvatar(props) {
    const user = uiUser(props.user_id);
    return u3("span", { className: "avatar bbpm-avatar", children: (user == null ? void 0 : user.avatar) ? u3(
      "img",
      {
        src: user.avatar,
        className: "avatar avatar-" + props.size,
        width: props.size,
        height: props.size,
        alt: sprintf(_x("Profile picture of %s", "Messages List - Avatar Alt", "bp-better-messages"), user.name)
      }
    ) : u3("div", { className: "wps-placeholder-wrapper", style: { position: "relative", width: props.size, height: props.size, borderRadius: "var(--wps-radius-avatar)", overflow: "hidden" }, children: u3("div", { className: "wps-placeholder" }) }) });
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/components/users/user-name.tsx
  function FallbackName(props) {
    var _a, _b, _c;
    return u3("span", { className: "wps-uname", children: (_c = (_b = (_a = uiUser(props.user_id)) == null ? void 0 : _a.name) != null ? _b : props.fallback) != null ? _c : "" });
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/inc/shared-parts.ts
  var own;
  function setOwnTooltips(tooltips) {
    own = tooltips;
  }
  function sharedTooltips() {
    var _a;
    return typeof window === "undefined" ? void 0 : (_a = window.wordplusTooltips) != null ? _a : own;
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/inc/names.ts
  function plainName(name) {
    const stripped = (name != null ? name : "").replace(/<[^>]*>/g, " ");
    const once = stripped.indexOf("&") === -1 ? stripped : decodeEntities(stripped);
    return once.replace(/<\/?[a-zA-Z][^>]*>/g, " ").replace(/\s+/g, " ").trim();
  }
  function escapeHtml(text) {
    return text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#39;");
  }
  var REFERENCE = /&(?:#(\d+)|#[xX]([\da-fA-F]+)|([0-9a-zA-Z]+));?/g;
  var WINDOWS_1252 = {
    0: 65533,
    128: 8364,
    130: 8218,
    131: 402,
    132: 8222,
    133: 8230,
    134: 8224,
    135: 8225,
    136: 710,
    137: 8240,
    138: 352,
    139: 8249,
    140: 338,
    142: 381,
    145: 8216,
    146: 8217,
    147: 8220,
    148: 8221,
    149: 8226,
    150: 8211,
    151: 8212,
    152: 732,
    153: 8482,
    154: 353,
    155: 8250,
    156: 339,
    158: 382,
    159: 376
  };
  var COMMON = {
    amp: "&",
    lt: "<",
    gt: ">",
    quot: '"',
    apos: "'",
    nbsp: " ",
    AMP: "&",
    LT: "<",
    GT: ">",
    QUOT: '"',
    copy: "©",
    reg: "®",
    COPY: "©",
    REG: "®",
    trade: "™",
    hellip: "…",
    mdash: "—",
    ndash: "–",
    lsquo: "‘",
    rsquo: "’",
    sbquo: "‚",
    ldquo: "“",
    rdquo: "”",
    bdquo: "„",
    laquo: "«",
    raquo: "»",
    bull: "•",
    middot: "·",
    euro: "€",
    pound: "£",
    yen: "¥",
    cent: "¢",
    deg: "°",
    times: "×",
    divide: "÷",
    sect: "§",
    para: "¶",
    iexcl: "¡",
    iquest: "¿",
    hearts: "♥",
    star: "☆",
    check: "✓"
  };
  var LEGACY = [
    "amp",
    "lt",
    "gt",
    "quot",
    "nbsp",
    "AMP",
    "LT",
    "GT",
    "QUOT",
    "copy",
    "reg",
    "COPY",
    "REG",
    "laquo",
    "raquo",
    "middot",
    "pound",
    "yen",
    "cent",
    "deg",
    "times",
    "divide",
    "sect",
    "para",
    "iexcl",
    "iquest"
  ].sort((a3, b2) => b2.length - a3.length);
  var LONGER = new Set([
    "centerdot",
    "copysr",
    "divideontimes",
    "gtcc",
    "gtcir",
    "gtdot",
    "gtlPar",
    "gtquest",
    "gtrapprox",
    "gtrarr",
    "gtrdot",
    "gtreqless",
    "gtreqqless",
    "gtrless",
    "gtrsim",
    "ltcc",
    "ltcir",
    "ltdot",
    "lthree",
    "ltimes",
    "ltlarr",
    "ltquest",
    "ltrPar",
    "ltri",
    "ltrie",
    "ltrif",
    "parallel",
    "timesb",
    "timesbar",
    "timesd"
  ]);
  var readers;
  function browserReads(reference, inAttribute) {
    if (readers === void 0) {
      try {
        readers = typeof document !== "undefined" && typeof document.createElement === "function" ? { text: document.createElement("textarea"), attribute: document.createElement("template") } : null;
      } catch {
        readers = null;
      }
      if (readers) {
        const lt = browserReads("&lt;", false), eacute = browserReads("&eacute;", true);
        if (lt !== "<" || eacute !== "é") readers = null;
      }
    }
    if (!readers) return null;
    try {
      if (!inAttribute) {
        readers.text.innerHTML = reference;
        return readers.text.value;
      }
      readers.attribute.innerHTML = `<i title="${reference}"></i>`;
      return readers.attribute.content.firstChild.getAttribute("title");
    } catch {
      readers = null;
      return null;
    }
  }
  function numeric(code, asPage) {
    if (asPage ? code > 1114111 || code >= 55296 && code <= 57343 : code >= 1114111) return String.fromCharCode(65533);
    return code > 65535 ? String.fromCodePoint(code) : String.fromCharCode(WINDOWS_1252[code] || code);
  }
  var HTML4 = { "&lang;": "〈", "&rang;": "〉" };
  function named(reference, name, inAttribute, asPage) {
    if (!asPage && Object.prototype.hasOwnProperty.call(HTML4, reference)) return HTML4[reference];
    const read2 = browserReads(reference, inAttribute);
    if (read2 !== null) return read2;
    if (reference.endsWith(";") && Object.prototype.hasOwnProperty.call(COMMON, name)) return COMMON[name];
    if (reference.endsWith(";") && LONGER.has(name)) return reference;
    const legacy = LEGACY.find((old) => name.startsWith(old));
    if (!legacy || inAttribute && legacy !== name) return reference;
    return COMMON[legacy] + reference.slice(legacy.length + 1);
  }
  function decode(text, inAttribute, asPage) {
    if (!text) return "";
    if (text.indexOf("&") === -1) return text;
    return text.replace(REFERENCE, (reference, decimal, hex, name, at) => {
      if (name !== void 0) {
        if (inAttribute && !reference.endsWith(";") && text[at + reference.length] === "=") return reference;
        return named(reference, name, inAttribute, asPage);
      }
      return numeric(decimal !== void 0 ? parseInt(decimal, 10) : parseInt(hex, 16), asPage);
    });
  }
  function decodeEntities(text) {
    return decode(text, false, false);
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/host.ts
  var users = new Map();
  function uiUser(id) {
    return users.get(String(id));
  }
  var defaults = {
    translate: (text) => text,
    translatePlural: (single, plural, count, context, domain) => current.translate(count === 1 ? single : plural, context, domain),
    applyFilters: (_name, value) => value,
    accentColor: () => "#21759b",
    currentUserId: () => 0,
    showError: (error) => console.error(error),
    confirm: async (question) => typeof window !== "undefined" && window.confirm(question.message ? question.title + "\n\n" + question.message : question.title),
    Avatar: FallbackAvatar,
    Name: FallbackName,
    nameHtml: (name) => escapeHtml(plainName(name)),
    defaultAvatar: () => "",
    presenceKnown: () => true,
    whenShared: (part, run) => {
      if (typeof window === "undefined") return;
      if (part === "tooltips" ? sharedTooltips() : window[SHARED_GLOBALS[part]]) run();
    },
    effectsUrl: () => "",
    noiseUrl: () => "",
    noiseDefault: () => "off",
    backgrounds: () => [],
    builtInBackgrounds: () => [],
    ownBackgrounds: () => false,
    cameraSize: () => null
  };
  var SHARED_GLOBALS = {
    toasts: "wordplusToasts",
    tooltips: "wordplusTooltips",
    menus: "wordplusMenus"
  };
  var current = defaults;
  function configureUi(host2) {
    current = { ...current, ...host2 };
  }
  function host() {
    return current;
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/primitives/icons/chat.ts
  var CHAT_ICONS = {
    edit: "M12 20h9M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5Z",
    phone: "M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.94.34 1.86.66 2.74a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.34-1.34a2 2 0 0 1 2.11-.45c.88.32 1.8.54 2.74.66A2 2 0 0 1 22 16.92Z",
    video: "m16 13 5.223 3.482a.5.5 0 0 0 .777-.416V7.87a.5.5 0 0 0-.752-.432L16 10.5|M4 6h10a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-10a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2z",
    smile: "M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0zM8 14.5s1.5 2.5 4 2.5 4-2.5 4-2.5M9 10h.01M15 10h.01",
    paperclip: "m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48",
    mic: "M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3zM19 11v1a7 7 0 0 1-14 0v-1M12 19v3M8 22h8",
    send: "M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z",
    sticker: "M18 3H6a3 3 0 0 0-3 3v12a3 3 0 0 0 3 3h7l8-8V6a3 3 0 0 0-3-3z|M13 21v-4a4 4 0 0 1 4-4h4",
    gif: "M5 5h14a3 3 0 0 1 3 3v8a3 3 0 0 1-3 3H5a3 3 0 0 1-3-3V8a3 3 0 0 1 3-3z|M9 8.5H7.5a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2H9v-3H8|M12 8.5v7|M18.5 8.5H15v7|M15 12h2.75",
    pin: "M12 17v5M9 10.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24V16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z",
    check2: "M20 6 9 17l-5-5",
    check: "M20 6 9 17l-5-5",
    checks: "M2 12l4.5 4.5L16 7M9.5 13.5l3 3L22 7",
    spinner: "M12 2a10 10 0 0 1 10 10",
    clock: "M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20z|M12 6v6l4 2",
    chevronL: "m15 18-6-6 6-6",
    chevronR: "m9 18 6-6-6-6",
    chevronD: "m6 9 6 6 6-6",
    x: "M18 6 6 18M6 6l12 12",
    bolt: "M13 2 3 14h9l-1 8 10-12h-9l1-8z",
    image: "M3 5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5zM8.5 11a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zM21 15l-5-5L5 21",
    textFormat: "M4 20h16|m6 16 6-12 6 12|M8 12h8",
    thread: "M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z",
    archive: "M3 3h18a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-18a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1z|M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8|M10 12h4",
    file: "M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9l-7-7zM13 2v7h7",
    copy: "M10 8h10a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H10a2 2 0 0 1-2-2V10a2 2 0 0 1 2-2z|M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2",
    download: "M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3",
    upload: "M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4|m17 8-5-5-5 5|M12 3v12",
    reaction: "M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0zM8 14.5s1.5 2.5 4 2.5 4-2.5 4-2.5M9 10h.01M15 10h.01",
    alert: "M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20z|M12 8v4|M12 16h.01"
  };

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/primitives/icon.tsx
  /*! The icons of @wordplus/realtime-ui are drawn on Lucide's geometry (https://lucide.dev), many copied from Lucide.
  
  ISC License
  
  Copyright (c) for portions of Lucide are held by Cole Bemis 2013-2026 as part of Feather (MIT). All other copyright (c) for Lucide are held by Lucide Contributors 2026.
  
  Permission to use, copy, modify, and/or distribute this software for any
  purpose with or without fee is hereby granted, provided that the above
  copyright notice and this permission notice appear in all copies.
  
  THE SOFTWARE IS PROVIDED "AS IS" AND THE AUTHOR DISCLAIMS ALL WARRANTIES
  WITH REGARD TO THIS SOFTWARE INCLUDING ALL IMPLIED WARRANTIES OF
  MERCHANTABILITY AND FITNESS. IN NO EVENT SHALL THE AUTHOR BE LIABLE FOR
  ANY SPECIAL, DIRECT, INDIRECT, OR CONSEQUENTIAL DAMAGES OR ANY DAMAGES
  WHATSOEVER RESULTING FROM LOSS OF USE, DATA OR PROFITS, WHETHER IN AN
  ACTION OF CONTRACT, NEGLIGENCE OR OTHER TORTIOUS ACTION, ARISING OUT OF
  OR IN CONNECTION WITH THE USE OR PERFORMANCE OF THIS SOFTWARE.
  
  ---
  
  The MIT License (MIT) (for portions derived from Feather)
  
  Copyright (c) 2013-2026 Cole Bemis
  
  Permission is hereby granted, free of charge, to any person obtaining a copy
  of this software and associated documentation files (the "Software"), to deal
  in the Software without restriction, including without limitation the rights
  to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
  copies of the Software, and to permit persons to whom the Software is
  furnished to do so, subject to the following conditions:
  
  The above copyright notice and this permission notice shall be included in all
  copies or substantial portions of the Software.
  
  THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
  IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
  FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
  AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
  LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING OUT OF
  OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
  SOFTWARE.
  
  The same text is src/primitives/icons/LICENSE-lucide.txt, and THIRD-PARTY-NOTICES.txt beside the package's scripts. */
  var ICONS = { ...CHAT_ICONS };
  var RTL_MIRRORED = new Set([
    "chevronL",
    "chevronR",
    "reply",
    "send",
    "panelOpen",
    "panelClose",
    "logout",
    "screenShare",
    "screenShareOff"
  ]);
  function Icon({ name, size = 18, strokeWidth, className, style }) {
    const sw = strokeWidth != null ? strokeWidth : Math.max(1.6, Math.min(2.9, 1.15 * 24 / size));
    if (name === "wifiWeak") {
      return u3(
        "svg",
        {
          viewBox: "0 0 24 24",
          width: size,
          height: size,
          className,
          style,
          fill: "none",
          stroke: "currentColor",
          strokeWidth: sw,
          strokeLinecap: "round",
          strokeLinejoin: "round",
          "aria-hidden": "true",
          children: [
            u3("path", { d: "M12 20h.01" }),
            u3("path", { d: "M8.5 16.429a5 5 0 0 1 7 0" }),
            u3("path", { d: "M5 12.859a10 10 0 0 1 14 0", opacity: "0.3" }),
            u3("path", { d: "M2 8.82a15 15 0 0 1 20 0", opacity: "0.3" })
          ]
        }
      );
    }
    const d3 = Object.prototype.hasOwnProperty.call(ICONS, name) ? ICONS[name] : void 0;
    if (typeof d3 !== "string") return null;
    const paths = d3.includes("|") ? d3.split("|") : [d3];
    const cls = RTL_MIRRORED.has(name) ? className ? className + " wps-icon-rtl" : "wps-icon-rtl" : className;
    return u3(
      "svg",
      {
        viewBox: "0 0 24 24",
        width: size,
        height: size,
        className: cls,
        style,
        fill: "none",
        stroke: "currentColor",
        strokeWidth: sw,
        strokeLinecap: "round",
        strokeLinejoin: "round",
        "aria-hidden": "true",
        children: paths.map((pathD, i3) => pathD.startsWith("*") ? u3("path", { d: pathD.slice(1), fill: "currentColor" }, i3) : u3("path", { d: pathD }, i3))
      }
    );
  }

  // ── preact/compat/client.mjs
  function createRoot(container) {
    return {
      render: function(children) {
        nn(children, container);
      },
      unmount: function() {
        pn(container);
      }
    };
  }

  // ── react-merge-refs/dist/index.mjs
  function o3(f4) {
    return (r3) => {
      f4.forEach((n2) => {
        typeof n2 == "function" ? n2(r3) : n2 != null && (n2.current = r3);
      });
    };
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/inc/functions/browser-info.ts
  var OLD_SAFARI = [["/8", "1.0"], ["/1", "1.2"], ["/3", "1.3"], ["/412", "2.0"], ["/416", "2.0.2"], ["/417", "2.0.3"], ["/419", "2.0.4"]];
  var oldSafari = (build) => {
    var _a;
    return (_a = OLD_SAFARI.find(([token]) => build.toLowerCase().includes(token))) == null ? void 0 : _a[1];
  };
  var BROWSERS = [
    [/\b(?:crmo|crios)\/([\w.]+)/i, (m3) => ["Chrome", m3[1]]],
    [/edg(?:e|ios|a)?\/([\w.]+)/i, (m3) => ["Edge", m3[1]]],
    [/(opera mini)\/([-\w.]+)/i, (m3) => [m3[1], m3[2]]],
    [/(opera (?:mobi|tablet))\b.+version\/([-\w.]+)/i, (m3) => [m3[1], m3[2]]],
    [/(opera)(?:.+version\/|[/ ]+)([\w.]+)/i, (m3) => [m3[1], m3[2]]],
    [/opios[/ ]+([\w.]+)/i, (m3) => ["Opera Mini", m3[1]]],
    [/\bop(?:rg)?x\/([\w.]+)/i, (m3) => ["Opera GX", m3[1]]],
    [/\bopr\/([\w.]+)/i, (m3) => ["Opera", m3[1]]],
    [/(?:ms|\()(ie) ([\w.]+)/i, (m3) => [m3[1], m3[2]]],
    [/(vivaldi|silk|brave|whale(?!.+naver)|duckduckgo|puffin|midori|epiphany|falkon|iron)\/([-\w.]+)/i, (m3) => [m3[1], m3[2]]],
    [/\bddg\/([\w.]+)/i, (m3) => ["DuckDuckGo", m3[1]]],
    [/(?:\buc? ?browser|juc.+ucweb)[/ ]?([\w.]+)/i, (m3) => ["UCBrowser", m3[1]]],
    [/micromessenger\/([\w.]+)/i, (m3) => ["WeChat", m3[1]]],
    [/trident.+rv[: ]([\w.]{1,9})\b.+like gecko/i, (m3) => ["IE", m3[1]]],
    [/ya(?:search)?browser\/([\w.]+)/i, (m3) => ["Yandex", m3[1]]],
    [/(avast|avg)\/([\w.]+)/i, (m3) => [m3[1] + " Secure Browser", m3[2]]],
    [/\bfocus\/([\w.]+)/i, (m3) => ["Firefox Focus", m3[1]]],
    [/\bopt\/([\w.]+)/i, (m3) => ["Opera Touch", m3[1]]],
    [/coc_coc\w+\/([\w.]+)/i, (m3) => ["Coc Coc", m3[1]]],
    [/miuibrowser\/([\w.]+)/i, (m3) => ["MIUI Browser", m3[1]]],
    [/fxios\/([\w.-]+)/i, (m3) => ["Firefox", m3[1]]],
    [/(oculus|huawei|vivo|pico)browser\/([\w.]+)/i, (m3) => [m3[1] + " Browser", m3[2]]],
    [/samsungbrowser\/([\w.]+)/i, (m3) => ["Samsung Internet", m3[1]]],
    [/(electron)\/([\w.]+) safari/i, (m3) => [m3[1], m3[2]]],
    [/(?:fban\/fbios|fb_iab\/fb4a)(?!.+fbav)|;fbav\/([\w.]+);/i, (m3) => ["Facebook", m3[1]]],
    [/safari (line)\/([\w.]+)/i, (m3) => [m3[1], m3[2]]],
    [/\b(line)\/([\w.]+)\/iab/i, (m3) => [m3[1], m3[2]]],
    [/(chromium|instagram|snapchat)[/ ]([-\w.]+)/i, (m3) => [m3[1], m3[2]]],
    [/\bgsa\/([\w.]+) .*safari\//i, (m3) => ["GSA", m3[1]]],
    [/musical_ly(?:.+app_?version\/|_)([\w.]+)/i, (m3) => ["TikTok", m3[1]]],
    [/headlesschrome(?:\/([\w.]+)| )/i, (m3) => ["Chrome Headless", m3[1]]],
    [/ wv\).+chrome\/([\w.]+)/i, (m3) => ["Chrome WebView", m3[1]]],
    [/droid.+ version\/([\w.]+)\b.+(?:mobile safari|safari)/i, (m3) => ["Android Browser", m3[1]]],
    [/(chrome)\/v?([\w.]+)/i, (m3) => [m3[1], m3[2]]],
    [/version\/([\w.,]+) .*mobile\/\w+ safari/i, (m3) => ["Mobile Safari", m3[1]]],
    [/version\/([\w(.|,)]+) .*(mobile ?safari|safari)/i, (m3) => [m3[2], m3[1]]],
    [/webkit.+?(mobile ?safari|safari)(\/[\w.]+)/i, (m3) => [m3[1], oldSafari(m3[2])]],
    [/(webkit|khtml)\/([\w.]+)/i, (m3) => [m3[1], m3[2]]],
    [/(waterfox|palemoon|seamonkey|librewolf)\/([-\w.]+)/i, (m3) => [m3[1], m3[2]]],
    [/(firefox)\/([\w.]+)/i, (m3) => [m3[1], m3[2]]],
    [/(mozilla)\/([\w.]+) .+rv:.+gecko\/\d+/i, (m3) => [m3[1], m3[2]]]
  ];
  var WINDOWS = { "4.90": "ME", "5.0": "2000", "5.1": "XP", "5.2": "XP", "6.0": "Vista", "6.1": "7", "6.2": "8", "6.3": "8.1", "6.4": "10", "10.0": "10" };
  var dotted = (version) => version == null ? void 0 : version.replace(/_/g, ".");
  var SYSTEMS = [
    [/(windows (?:phone(?: os)?|mobile))[/ ]?([\d.]*)/i, (m3) => [m3[1], m3[2]]],
    [/windows nt 6\.2; arm/i, () => ["Windows", "RT"]],
    [/windows nt ([\d.]+)(?!.+xbox)/i, (m3) => {
      var _a;
      return ["Windows", (_a = WINDOWS[m3[1]]) != null ? _a : "NT " + m3[1]];
    }],
    [/(?:iphone|ipad|ipod|phone)\b.*os (\w+) like mac/i, (m3) => ["iOS", dotted(m3[1])]],
    [/(?:ios;fbsv\/|iphone.+ios[/ ])([\d.]+)/i, (m3) => ["iOS", dotted(m3[1])]],
    [/cfnetwork\/.+darwin/i, () => ["iOS", void 0]],
    [/mac os x ?([\w. ]*)/i, (m3) => ["Mac OS", dotted(m3[1])]],
    [/macintosh|mac_powerpc\b/i, () => ["Mac OS", void 0]],
    [/droid ([\w.]+)\b.+(android[- ]x86|harmonyos)/i, (m3) => [m3[2], m3[1]]],
    [/(android|bada|blackberry|kaios|maemo|meego|openharmony|qnx|sailfish|series40|symbian|tizen|webos)\w*[-/; ]?([\d.]*)/i, (m3) => [m3[1], m3[2]]],
    [/\(bb(10);/i, (m3) => ["BlackBerry", m3[1]]],
    [/crkey\/([\d.]+)/i, (m3) => ["Chromecast", m3[1]]],
    [/cros \w+(?:\)| ([\w.]+)\b)/i, (m3) => ["Chromium OS", m3[1]]],
    [/([kxl]?ubuntu|debian|fedora|opensuse|suse|gentoo|arch(?= linux)|centos|red ?hat|manjaro|raspbian)(?: gnu\/linux)?(?:[- ]linux)?[-/ ]?(?!chrom|package)([-\w.]*)/i, (m3) => [m3[1], m3[2]]],
    [/(linux)(?: arm\w*| x86\w*| ?)([\w.]*)/i, (m3) => [m3[1], m3[2]]],
    [/\b((?:free|open|net)bsd)[/ ]?([\w.]*)/i, (m3) => [m3[1], m3[2]]]
  ];
  var NOT_IN_HAND = /smart-tv|\b(?:android tv|smart[- ]?tv|opera tv|tv; rv:)\b|aquos|bravia[\w ]+(?: bui|\))|netcast|hbbtv|\broku|apple ?tv|crkey|droid.+aft\w+(?: bui|\))|shield \w+ tv|mi(?:tv|box)-?\w+ bui|playstation \w+|xbox|nintendo [wids3utch]+|ouya|droid.+; shield(?: bui|\))|\bsm-[lr]\d\d[0156]|gear live|pebbleapp|(?:asus|google|lg|oppo) (?:pixel |zen)?watch|watch(?: ?os[,/]|\d,\d\/)|droid.+; glass \d|; quest|pico (?:4|neo3)|tesla|windows iot|homepod.+mac os/i;
  var IN_HAND = /\(ip(?:hone|od|ad)|ip(?:hone|od)[\w, ]*[/;]|\bipad\d\d?,\d|droid .*?;|mobile(?:[;/]| [ \w/.]*safari)|phone|tablet|\btab[;/]|playbook|\(bb10;|iemobile|focus\/\d(?!.+mobile)/i;
  function agentInfo(source) {
    var _a, _b;
    let ua = (_a = source == null ? void 0 : source.userAgent) != null ? _a : "";
    if (ua.length > 500) ua = ua.replace(/^\s\s*/, "").substring(0, 500);
    const first = (rules) => {
      for (const [pattern, take] of rules) {
        const m3 = pattern.exec(ua);
        if (m3) return take(m3);
      }
      return [void 0, void 0];
    };
    let [browserName, browserVersion] = first(BROWSERS);
    if ((source == null ? void 0 : source.brave) && typeof source.brave.isBrave === "function") browserName = "Brave";
    let [osName, osVersion] = first(SYSTEMS);
    const hints = source == null ? void 0 : source.userAgentData;
    if (!osName && (hints == null ? void 0 : hints.platform) && hints.platform !== "Unknown") osName = hints.platform.replace(/chrome os/i, "Chromium OS").replace(/macos/i, "Mac OS");
    const elsewhere = NOT_IN_HAND.test(ua);
    let handheld = !elsewhere && IN_HAND.test(ua);
    if (!handheld && !elsewhere && (hints == null ? void 0 : hints.mobile)) handheld = true;
    if (/macintosh;/i.test(ua) && !/\(ip(?:hone|od|ad)/i.test(ua) && typeof (source == null ? void 0 : source.standalone) !== "undefined" && ((_b = source.maxTouchPoints) != null ? _b : 0) > 2) handheld = true;
    return {
      browser: { name: browserName || void 0, version: browserVersion || void 0 },
      os: { name: osName || void 0, version: osVersion || void 0 },
      handheld
    };
  }
  var read;
  function info() {
    return read != null ? read : read = agentInfo(typeof navigator !== "undefined" ? navigator : void 0);
  }
  function isMobile() {
    var _a;
    if (typeof window !== "undefined" && ((_a = window.Better_Messages) == null ? void 0 : _a.forceMobileView) === "1") {
      return true;
    }
    return info().handheld;
  }
  function isFirefox() {
    const { browser } = info();
    return !!browser.name && browser.name.toLowerCase() === "firefox";
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/primitives/tooltip.tsx
  var REACT_19 = parseInt(gn.version, 10) >= 19;
  function tooltipContent(label) {
    if (typeof label === "string" || typeof label === "number") {
      return String(label);
    }
    return (el) => {
      const holder = document.createElement("span");
      holder.style.display = "contents";
      el.appendChild(holder);
      const root = createRoot(holder);
      bn(() => root.render(label));
      return () => root.unmount();
    };
  }
  function Tooltip({ label, ariaLabel, side = "auto", delay = 0, children, disabled, anchorEl, open: openProp }) {
    var _a, _b, _c, _d, _e;
    const wrapRef = A2(null);
    const shown = A2(null);
    const anchored = anchorEl !== void 0;
    const expanded = ((_a = children == null ? void 0 : children.props) != null ? _a : {})["aria-expanded"];
    const active = !!label && !disabled && expanded !== true && expanded !== "true" && !isMobile();
    const show = (el) => {
      if (!el || !active) return;
      shown.current = el;
      host().whenShared("tooltips", () => {
        var _a2;
        return (_a2 = sharedTooltips()) == null ? void 0 : _a2.show(el, tooltipContent(label), { side, delay, className: "wps-tooltip" });
      });
    };
    const hide = () => {
      var _a2;
      const el = shown.current;
      shown.current = null;
      if (el) (_a2 = sharedTooltips()) == null ? void 0 : _a2.hide(el);
    };
    h2(() => {
      if (!anchored) return;
      if (openProp && anchorEl && active) {
        const el = anchorEl;
        queueMicrotask(() => show(el));
      } else {
        hide();
      }
    }, [anchored, openProp, anchorEl, label, active]);
    h2(() => {
      if (anchored || !shown.current) return;
      if (!active) {
        hide();
        return;
      }
      const el = shown.current;
      queueMicrotask(() => show(el));
    }, [label, active]);
    h2(() => () => hide(), []);
    if (!label || disabled) return children != null ? children : null;
    if (isMobile()) {
      if (!children) return null;
      const only = gn.Children.only(children);
      const props = (_b = only.props) != null ? _b : {};
      const mobileName = ariaLabel != null ? ariaLabel : typeof label === "string" ? label : "";
      return mobileName && !props["aria-label"] ? gn.cloneElement(only, { "aria-label": mobileName }) : children;
    }
    if (anchored) return null;
    const child = gn.Children.only(children);
    const childProps = (_c = child.props) != null ? _c : {};
    const accessibleName = (_e = (_d = childProps["aria-label"]) != null ? _d : ariaLabel) != null ? _e : typeof label === "string" ? label : "";
    const childRef = REACT_19 ? childProps.ref : child.ref;
    const cloneProps = {
      ref: o3([wrapRef, childRef != null ? childRef : null]),
      onMouseEnter: (e3) => {
        var _a2;
        show(wrapRef.current);
        (_a2 = childProps.onMouseEnter) == null ? void 0 : _a2.call(childProps, e3);
      },
      onMouseLeave: (e3) => {
        var _a2;
        hide();
        (_a2 = childProps.onMouseLeave) == null ? void 0 : _a2.call(childProps, e3);
      },
      onFocus: (e3) => {
        var _a2;
        show(wrapRef.current);
        (_a2 = childProps.onFocus) == null ? void 0 : _a2.call(childProps, e3);
      },
      onBlur: (e3) => {
        var _a2;
        hide();
        (_a2 = childProps.onBlur) == null ? void 0 : _a2.call(childProps, e3);
      },
      onClick: (e3) => {
        var _a2;
        hide();
        (_a2 = childProps.onClick) == null ? void 0 : _a2.call(childProps, e3);
      },
      "aria-label": accessibleName
    };
    return gn.cloneElement(child, cloneProps);
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/components/presence/avatar-face.tsx
  function PresenceDot({ presence, size = 10, ringColor = "rgba(var(--wps-color-surface), 1)", color }) {
    const p3 = presence || "offline";
    return u3(
      "span",
      {
        className: "wps-presence-dot",
        "aria-label": `presence-${p3}`,
        "data-presence": p3,
        style: {
          width: size,
          height: size,
          boxShadow: `0 0 0 2px ${ringColor}`,
          ...color && p3 !== "offline" ? { background: color } : {}
        }
      }
    );
  }
  var SHAPE_RADIUS = {
    circle: "var(--wps-radius-circle)",
    rounded: "var(--wps-radius-md)",
    square: "var(--wps-radius-xs)"
  };
  function defaultAvatarSrc() {
    return host().defaultAvatar();
  }
  function avatarSrc(user) {
    return user && user.avatar || defaultAvatarSrc();
  }
  function avatarKey(user, index) {
    var _a;
    return String((_a = user.user_id) != null ? _a : "x") + "-" + index;
  }
  var V2_AVATAR_CLASS_BASE = "avatar bbpm-avatar";
  function avatarFilterExtras(user) {
    const filtered = String(applyFilters("avatar_class", V2_AVATAR_CLASS_BASE, user));
    const extraClass = filtered === V2_AVATAR_CLASS_BASE ? "" : filtered.split(/\s+/).filter((c3) => c3 && c3 !== "avatar" && c3 !== "bbpm-avatar").join(" ");
    const attributes = applyFilters("avatar_attributes", {}, user);
    return { extraClass, attributes };
  }
  var AvatarFace = D3(function AvatarFace2({ user, size, shape, presence, presenceColor, presenceRing, dotSize, letters, showOffline, decorative, ...wrap }, ref) {
    if (!user) return null;
    const { extraClass, attributes } = avatarFilterExtras(user);
    return u3(
      "span",
      {
        ref,
        className: "wps-avatar-wrap" + (extraClass ? " " + extraClass : ""),
        ...attributes,
        ...wrap,
        "aria-hidden": decorative ? "true" : void 0,
        children: u3(
          FaceInside,
          {
            user,
            size,
            shape,
            presence,
            presenceColor,
            presenceRing,
            dotSize,
            letters,
            showOffline,
            decorative
          }
        )
      }
    );
  });
  function FaceInside({ user, size = 36, shape, presence, presenceColor, presenceRing, dotSize, letters, showOffline, decorative }) {
    const [failed, setFailed] = d2("");
    const dot = dotSize != null ? dotSize : Math.max(6, Math.round(size * 0.28));
    const radius = shape ? SHAPE_RADIUS[shape] : void 0;
    const ring = presenceRing != null ? presenceRing : "rgba(var(--wps-color-surface), 1)";
    const name = decorative ? "" : plainName(user.name);
    if (letters) {
      const own2 = user.avatar && user.avatar !== failed ? user.avatar : "";
      return u3(S, { children: [
        u3(
          "span",
          {
            className: "wps-avatar wps-avatar-letters",
            role: decorative ? void 0 : "img",
            "aria-label": decorative ? void 0 : name,
            style: {
              width: size,
              height: size,
              borderRadius: radius,
              background: letters.background,
              color: letters.color,
              "--wps-avatar-size": size + "px"
            },
            children: [
              letters.text,
              own2 ? u3("img", { className: "wps-avatar-letters__picture", src: own2, alt: "", onError: () => setFailed(own2) }) : null
            ]
          }
        ),
        u3(Dot, { ...{ presence, showOffline, dot, ring, presenceColor } })
      ] });
    }
    const src = avatarSrc(user);
    return u3(S, { children: [
      src ? u3(
        "img",
        {
          className: "wps-avatar wps-avatar-img avatar",
          src,
          alt: name,
          width: size,
          height: size,
          style: {
            width: size,
            height: size,
            borderRadius: radius
          }
        }
      ) : u3(
        "span",
        {
          className: "wps-avatar wps-avatar-img wps-avatar-blank",
          role: decorative ? void 0 : "img",
          "aria-label": decorative ? void 0 : name,
          style: { width: size, height: size, borderRadius: radius }
        }
      ),
      u3(Dot, { ...{ presence, showOffline, dot, ring, presenceColor } })
    ] });
  }
  function Dot({ presence, showOffline, dot, ring, presenceColor }) {
    if (!presence || presence === "offline" && !showOffline) return null;
    return u3("span", { className: "wps-presence-dot-wrap", children: u3(PresenceDot, { presence, size: dot, ringColor: ring, color: presenceColor }) });
  }
  function AvatarStack({ users: users2, size = 28, max = 3, shape, avatar }) {
    const valid = users2.filter((u4) => !!u4);
    const list = valid.slice(0, max);
    const more = valid.length - list.length;
    const radius = shape ? SHAPE_RADIUS[shape] : void 0;
    return u3("span", { className: "wps-avatar-stack", children: [
      list.map((u4, i3) => {
        var _a;
        const drawn = (_a = avatar == null ? void 0 : avatar(u4, i3)) != null ? _a : {};
        const face = u3(AvatarFace, { size, shape, ...drawn, user: u4 });
        const name = drawn.decorative ? "" : plainName(u4.name);
        return u3("span", { className: "wps-avatar-stack__item", style: {
          marginInlineStart: i3 === 0 ? 0 : -size * 0.35,
          borderRadius: radius
        }, children: name ? u3(Tooltip, { label: name, ariaLabel: name, children: face }) : face }, avatarKey(u4, i3));
      }),
      more > 0 && u3("span", { className: "wps-avatar-stack__more", style: {
        marginInlineStart: -size * 0.35,
        width: size,
        height: size,
        borderRadius: radius,
        fontSize: size * 0.32
      }, children: [
        "+",
        more
      ] })
    ] });
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/components/presence/presence.tsx
  function TypingDots({ small }) {
    return u3("span", { className: "wps-typing-dots", "data-small": small ? 1 : void 0, children: [0, 1, 2].map((i3) => u3(
      "span",
      {
        className: "wps-typing-dots__dot",
        style: { animationDelay: `${i3 * 0.15}s` }
      },
      i3
    )) });
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/inc/helpers/btn.tsx
  function keepPointerFocus(e3) {
    e3.preventDefault();
  }
  var Btn = D3(function Btn2({
    as = "span",
    className,
    disabled,
    autoFocus,
    role = "button",
    tabIndex,
    onClick,
    onClickCapture,
    onKeyDown,
    children,
    ...rest
  }, ref) {
    const own2 = A2(null);
    h2(() => {
      var _a;
      if (autoFocus && !disabled) (_a = own2.current) == null ? void 0 : _a.focus();
    }, [autoFocus, disabled]);
    const handleKeyDown = (e3) => {
      onKeyDown == null ? void 0 : onKeyDown(e3);
      if (disabled || e3.defaultPrevented) return;
      if (e3.key !== "Enter" && e3.key !== " " && e3.key !== "Spacebar") return;
      if (e3.currentTarget !== e3.target) return;
      e3.preventDefault();
      e3.currentTarget.click();
    };
    const handleClickCapture = (e3) => {
      if (disabled) {
        e3.preventDefault();
        e3.stopPropagation();
        return;
      }
      onClickCapture == null ? void 0 : onClickCapture(e3);
    };
    const Tag = as;
    return u3(
      Tag,
      {
        ...rest,
        ref: o3([own2, ref]),
        className: "wps-btn" + (className ? " " + className : ""),
        role,
        tabIndex: disabled ? -1 : tabIndex != null ? tabIndex : 0,
        "aria-disabled": disabled ? true : void 0,
        "data-disabled": disabled ? "1" : void 0,
        onClick: disabled ? void 0 : onClick,
        onClickCapture: handleClickCapture,
        onKeyDown: handleKeyDown,
        children
      }
    );
  });
  var btn_default = Btn;

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/components/chat/message-parts.tsx
  function DaySeparator({ label, title }) {
    return u3("div", { className: "wps-day-sep", children: u3(Tooltip, { label: title != null ? title : "", children: u3("span", { className: "wps-day-pill", children: label }) }) });
  }
  function SystemRow({ type, tone = "neutral", icon = "bolt", title, variant = "pill", children }) {
    const line = variant === "line";
    return u3("div", { className: "wps-system-row", "data-system-type": type != null ? type : void 0, "data-variant": line ? "line" : void 0, children: u3(Tooltip, { label: title != null ? title : "", children: u3("div", { className: "wps-system-row__pill", "data-tone": tone, children: [
      icon !== null && u3(Icon, { name: icon, size: line ? 13 : 11 }),
      u3("span", { className: "wps-system-row__text", children })
    ] }) }) });
  }
  function MessageStack({ isMe, side, bubble, blocked, avatar, name, time, children }) {
    var _a;
    return u3("div", { className: "wps-msg-stack", "data-is-me": isMe ? 1 : void 0, "data-side": side, "data-bubble": bubble, "data-blocked": blocked ? 1 : void 0, children: [
      avatar && u3("div", { className: "wps-msg-stack__avatar", children: avatar }),
      u3("div", { className: "wps-msg-stack__bubbles", children: [
        u3("div", { className: "wps-msg-stack__info", children: [
          name,
          time && u3(Tooltip, { label: (_a = time.title) != null ? _a : "", children: u3("span", { className: "wps-msg-stack__time", children: time.label }) })
        ] }),
        children
      ] })
    ] });
  }
  function MessageBody({ isMe, className = "wps-msg-body wps-message", forwarded, after, children, ...attributes }) {
    return u3("div", { className, "data-is-me": isMe ? 1 : 0, ...attributes, children: [
      forwarded,
      u3("div", { className: "wps-msg-main", children }),
      after
    ] });
  }
  function MessageText({ children, after }) {
    return u3("div", { className: "wps-msg-bubble wps-message-content", children: [
      u3("div", { className: "wps-msg-bubble__text wps-message-content-text", children }),
      after
    ] });
  }
  var tickLabel = (status) => {
    switch (status) {
      case "failed":
        return _x("Not sent", "Message Delivery Status Tooltip", "bp-better-messages");
      case "queued":
        return _x("Waiting to send", "Message Delivery Status Tooltip", "bp-better-messages");
      case "sending":
        return _x("Sending...", "Message Delivery Status Tooltip", "bp-better-messages");
      case "seen":
        return _x("Seen", "Message Delivery Status Tooltip", "bp-better-messages");
      case "delivered":
        return _x("Delivered", "Message Delivery Status Tooltip", "bp-better-messages");
      default:
        return _x("Sent", "Message Delivery Status Tooltip", "bp-better-messages");
    }
  };
  function StatusTick({ status, label, interactive = true, onClick }) {
    const words = label != null ? label : tickLabel(status);
    const icon = status === "failed" ? u3(Icon, { name: "alert", size: 12 }) : status === "queued" ? u3(Icon, { name: "clock", size: 12 }) : status === "sending" ? u3("span", { className: "wps-status-spinner" }) : status === "seen" ? u3(Icon, { name: "checks", size: 12, strokeWidth: 3.2, className: "wps-status-read" }) : status === "delivered" ? u3(Icon, { name: "checks", size: 12 }) : u3(Icon, { name: "check2", size: 12 });
    return u3(Tooltip, { label: words, disabled: !interactive, children: u3("span", { className: "wps-msg-status", "data-status": status, "data-detailed": onClick ? 1 : void 0, onClick, children: icon }) });
  }
  function MetaPieces({ time, edited, pinned, favorite, status, translation, interactive }) {
    var _a;
    return u3(S, { children: [
      translation,
      edited && u3(Tooltip, { label: edited.title, disabled: !interactive, children: u3("span", { className: "wps-msg-meta__edited", children: u3(Icon, { name: "edit", size: 10 }) }) }),
      pinned && u3(Tooltip, { label: __("Message is pinned", "bp-better-messages"), disabled: !interactive, children: u3("span", { className: "wps-msg-meta__pinned", children: u3(Icon, { name: "pin", size: 10 }) }) }),
      favorite,
      time && u3(Tooltip, { label: (_a = time.title) != null ? _a : "", disabled: !interactive, children: u3("span", { className: "wps-msg-meta__time", children: time.label }) }),
      status && u3("span", { className: "wps-msg-meta__status", children: status })
    ] });
  }
  function MessageMeta({ variant = "inline", pieces }) {
    if (variant !== "inline") {
      return u3("span", { className: "wps-msg-meta", "data-variant": variant, children: pieces(true) });
    }
    return u3(S, { children: [
      u3("span", { className: "wps-msg-meta", "data-variant": "spacer", "aria-hidden": "true", children: pieces(false) }),
      u3("span", { className: "wps-msg-meta", "data-variant": "overlay", children: pieces(true) })
    ] });
  }
  function TypingPinned({ avatar, status, children }) {
    return u3("div", { className: "wps-typing-pinned", children: [
      avatar,
      u3("span", { className: "wps-typing-pinned__bubble", children: [
        children,
        status ? u3("span", { className: "wps-typing-pinned__status", children: status }) : null
      ] })
    ] });
  }
  function EmptyThread({ title, text } = {}) {
    return u3("div", { className: "wps-empty-thread", children: [
      u3("div", { className: "wps-empty-thread__disc", children: u3(Icon, { name: "thread", size: 28, strokeWidth: 1.5 }) }),
      u3("div", { className: "wps-empty-thread__text", children: [
        u3("div", { className: "wps-empty-thread__title", children: title != null ? title : _x("Say hi", "Empty conversation", "bp-better-messages") }),
        u3("div", { className: "wps-empty-thread__sub", children: text != null ? text : _x("No messages here yet — start the conversation from the composer below", "Empty conversation", "bp-better-messages") })
      ] })
    ] });
  }
  function ActionCard({ tone = "waiting", icon, title, subtitle, badge, state, line, children, actions, live, label }) {
    return u3("div", { className: `wps-action-card is-${tone}`, role: live ? "status" : "group", "aria-live": live ? "polite" : void 0, "aria-label": label, children: [
      u3("div", { className: "wps-action-card__head", children: [
        icon ? u3("span", { className: "wps-action-card__icon", "aria-hidden": "true", children: icon }) : null,
        u3("div", { className: "wps-action-card__title", children: [
          u3("strong", { children: title }),
          subtitle ? u3("span", { children: subtitle }) : null
        ] }),
        badge
      ] }),
      state ? u3("span", { className: "wps-action-card__state", children: [
        tone === "waiting" ? u3("span", { className: "wps-action-card__pulse", "aria-hidden": "true" }) : null,
        state
      ] }) : null,
      line ? u3("span", { className: "wps-action-card__line", children: line }) : null,
      children ? u3("div", { className: "wps-action-card__body", children }) : null,
      actions ? u3("div", { className: "wps-action-card__actions", children: actions }) : null
    ] });
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/primitives/icon-button.tsx
  function IconButton({
    icon,
    label,
    onClick,
    emphasis = "none",
    size = 18,
    padding = 8,
    tone,
    disabled,
    active,
    badge,
    title,
    "aria-label": ariaLabel,
    "data-action-key": actionKey,
    href,
    target,
    className,
    keepFocus
  }) {
    const style = {};
    if (padding !== 8) style.padding = padding;
    if (tone && emphasis === "none") style.color = tone;
    const isSpinner = icon === "spinner";
    const shared = {
      onClick: disabled ? void 0 : onClick,
      onMouseDown: keepFocus ? keepPointerFocus : void 0,
      title,
      "aria-label": ariaLabel != null ? ariaLabel : label,
      "data-emphasis": emphasis,
      "data-action-key": actionKey,
      "data-active": active ? 1 : void 0,
      className: "wps-icon-btn" + (isSpinner ? " wps-icon-spin" : "") + (className ? " " + className : ""),
      style
    };
    const content = u3(S, { children: [
      u3(Icon, { name: icon, size }),
      badge
    ] });
    const button = href ? u3(
      "a",
      {
        ...shared,
        href,
        target,
        rel: target === "_blank" ? "noopener noreferrer" : void 0,
        children: content
      }
    ) : u3(btn_default, { ...shared, disabled, children: content });
    return label ? u3(Tooltip, { label, children: button }) : button;
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/components/chat/composer-row.tsx
  var COUNTER_THRESHOLD = 0.6;
  function ComposerRow({
    hostRef,
    editableRef: givenEditableRef,
    onInput,
    onCompositionEnd,
    onBeforeInput,
    placeholder,
    disabled,
    maxLength,
    charCount,
    onKeyDown,
    onPaste,
    onSend,
    canSend,
    hasContent,
    sending,
    isEdit,
    limited,
    attachCount = 0,
    canRecordVoice,
    canRecordVideo,
    onStartVoice,
    onStartVideo,
    onAttachClick,
    attachLabel: givenAttachLabel,
    sendLabel,
    sendSlot,
    onEmojiClick,
    pickerLabel,
    pickerIcon = "smile",
    points,
    afterButtonHtml,
    formatToggle
  }) {
    const ownEditableRef = A2(null);
    const editableRef = givenEditableRef != null ? givenEditableRef : ownEditableRef;
    const beforeInputRef = A2(onBeforeInput);
    beforeInputRef.current = onBeforeInput;
    h2(() => {
      const el = editableRef.current;
      if (!el) return;
      const listener = (e3) => {
        var _a;
        return (_a = beforeInputRef.current) == null ? void 0 : _a.call(beforeInputRef, e3);
      };
      el.addEventListener("beforeinput", listener);
      return () => el.removeEventListener("beforeinput", listener);
    }, []);
    const unfocusTimer = A2(void 0);
    h2(() => () => {
      clearTimeout(unfocusTimer.current);
      document.body.classList.remove("wps-reply-area-focused");
    }, []);
    const onEditableFocus = () => {
      clearTimeout(unfocusTimer.current);
      document.body.classList.add("wps-reply-area-focused");
    };
    const onEditableBlur = () => {
      clearTimeout(unfocusTimer.current);
      unfocusTimer.current = setTimeout(() => {
        const active = document.activeElement;
        if (document.hasFocus() && active instanceof HTMLElement && active.classList.contains("wps-composer__editable")) return;
        document.body.classList.remove("wps-reply-area-focused");
      }, 0);
    };
    const onEditableClick = () => {
      var _a, _b;
      if (!isFirefox()) return;
      const sel = window.getSelection();
      const node = sel && sel.isCollapsed ? sel.anchorNode : null;
      const chip = (_a = node instanceof Element ? node : node == null ? void 0 : node.parentElement) == null ? void 0 : _a.closest(".wps-inline-mention");
      if (!sel || !chip || !((_b = editableRef.current) == null ? void 0 : _b.contains(chip))) return;
      const range = document.createRange();
      range.setStartAfter(chip);
      range.collapse(true);
      sel.removeAllRanges();
      sel.addRange(range);
    };
    const showCounter = limited && charCount / maxLength >= COUNTER_THRESHOLD;
    const counterWarn = limited && charCount > maxLength * 0.9;
    const overLimit = limited && charCount > maxLength;
    const attachLabel = givenAttachLabel ? givenAttachLabel : attachCount > 0 ? sprintf(
      _nx(
        "%s attachment added, click to add more attachments",
        "%s attachments added, click to add more attachments",
        attachCount,
        '"Add attachment" button tooltip with added files',
        "bp-better-messages"
      ),
      attachCount
    ) : _x("Add attachment", '"Add attachment" button tooltip', "bp-better-messages");
    return u3("div", { className: "wps-composer__row", "data-edit": isEdit ? 1 : void 0, children: [
      onAttachClick && u3("div", { className: "wps-composer__attach-wrap", children: [
        u3(
          IconButton,
          {
            icon: "paperclip",
            label: attachLabel,
            size: 18,
            keepFocus: true,
            onClick: onAttachClick
          }
        ),
        attachCount > 0 && u3("span", { className: "wps-composer__attach-badge", children: attachCount })
      ] }),
      u3("div", { ref: hostRef, className: "wps-editor wps-composer__editor", children: u3(
        "div",
        {
          ref: editableRef,
          className: "wps-editor-content wps-composer__editable notranslate wp-exclude-emoji",
          ...{ placeholder },
          role: "textbox",
          "aria-multiline": "true",
          "aria-label": placeholder || void 0,
          "aria-disabled": disabled ? "true" : void 0,
          contentEditable: !disabled,
          suppressContentEditableWarning: true,
          "data-no-translation": true,
          onInput,
          onCompositionEnd,
          onKeyDown,
          onPaste,
          onClick: onEditableClick,
          onFocus: onEditableFocus,
          onBlur: onEditableBlur
        }
      ) }),
      showCounter && u3("span", { className: "wps-composer__counter", "data-warn": counterWarn ? 1 : void 0, children: [
        charCount,
        "/",
        maxLength
      ] }),
      points && u3("span", { className: "wps-composer__points", children: points }),
      formatToggle && u3(
        IconButton,
        {
          icon: "textFormat",
          className: "wps-composer__format",
          label: formatToggle.open ? _x("Hide formatting", "Composer formatting button tooltip", "bp-better-messages") : _x("Formatting", "Composer formatting button tooltip", "bp-better-messages"),
          size: 18,
          keepFocus: true,
          active: formatToggle.open,
          onClick: formatToggle.onToggle
        }
      ),
      onEmojiClick && u3(
        IconButton,
        {
          icon: pickerIcon,
          className: "wps-composer__picker",
          label: pickerLabel != null ? pickerLabel : "",
          size: 18,
          keepFocus: !isMobile(),
          onClick: onEmojiClick
        }
      ),
      !hasContent && !isEdit && canRecordVideo && u3(
        IconButton,
        {
          icon: "video",
          label: __("Record Video Message", "bp-better-messages"),
          size: 18,
          onClick: onStartVideo
        }
      ),
      sendSlot && !isEdit && !overLimit ? (
        sendSlot
      ) : !hasContent && !isEdit && !sending && canRecordVoice ? u3(
        IconButton,
        {
          icon: "mic",
          label: __("Record Voice Message", "bp-better-messages"),
          emphasis: "accent",
          size: 18,
          onClick: onStartVoice
        }
      ) : u3(
        IconButton,
        {
          icon: sending ? "spinner" : isEdit ? "check" : "send",
          label: overLimit ? isEdit ? sprintf(_x("Message is too long. Maximum allowed length is %d characters", "Save button tooltip when over limit", "bp-better-messages"), maxLength) : sprintf(_x("Message is too long. Maximum allowed length is %d characters", "Send button tooltip when over limit", "bp-better-messages"), maxLength) : isEdit ? _x("Save Message", '"Edit message" button tooltip', "bp-better-messages") : sendLabel || __("Send Message", "bp-better-messages"),
          emphasis: "accent",
          size: 18,
          className: overLimit ? "wps-composer__send--over" : void 0,
          disabled: !canSend && !isEdit && !overLimit,
          keepFocus: !isMobile(),
          onClick: onSend
        }
      ),
      afterButtonHtml ? u3("span", { className: "wps-composer__after", dangerouslySetInnerHTML: { __html: afterButtonHtml } }) : null
    ] });
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/primitives/viewport.ts
  var VIEWPORT_EDGE = 8;
  function viewportSize() {
    const doc = document.documentElement;
    return {
      width: doc.clientWidth || window.innerWidth,
      height: doc.clientHeight || window.innerHeight
    };
  }
  function clampToViewport(left, top, w4, h3, edge = VIEWPORT_EDGE) {
    const { width, height } = viewportSize();
    return {
      left: Math.round(Math.max(edge, Math.min(width - edge - w4, left))),
      top: Math.round(Math.max(edge, Math.min(height - edge - h3, top)))
    };
  }
  function liveAnchorRect(anchor) {
    if (!anchor || !anchor.isConnected) return null;
    const r3 = anchor.getBoundingClientRect();
    return r3.width > 0 || r3.height > 0 ? r3 : null;
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/components/chat/reactions.tsx
  var HEX_KEY_RE = /^[0-9a-f]{2,6}(-[0-9a-f]{2,6})*$/i;
  function decodeReaction(value) {
    if (!HEX_KEY_RE.test(value)) return value;
    try {
      return String.fromCodePoint(...value.split("-").map((p3) => parseInt(p3, 16)));
    } catch {
      return value;
    }
  }
  function ReactionPills({ children, meta }) {
    return u3("div", { className: "wps-reactions", children: [
      children,
      meta
    ] });
  }
  function ReactionPill({ emoji, count, mine, label, onClick }) {
    const still = !!label && !onClick;
    const pill = u3(
      btn_default,
      {
        className: "wps-reaction-pill",
        "data-reacted-by-me": mine ? 1 : void 0,
        "data-static": onClick ? void 0 : 1,
        role: still ? "img" : void 0,
        tabIndex: still ? -1 : void 0,
        onClick,
        children: [
          u3("span", { className: "wps-reaction-pill__emoji", "aria-hidden": label ? true : void 0, children: emoji }),
          count > 1 && u3("span", { className: "wps-reaction-pill__count", "aria-hidden": label ? true : void 0, children: count })
        ]
      }
    );
    return label ? u3(Tooltip, { label, children: pill }) : pill;
  }
  var iconHeight = 32;
  var STRIP_MAX_HEIGHT = 300;
  var STRIP_CLOSE_MS = 120;
  var HOVER_GRACE_MS = 120;
  function triggerCorner(el) {
    const r3 = liveAnchorRect(el);
    if (!r3 || !el) return null;
    return {
      right: r3.left + r3.width / 2 + el.offsetWidth / 2,
      bottom: r3.top + r3.height / 2 + el.offsetHeight / 2
    };
  }
  function emojiText(key) {
    const text = decodeReaction(key);
    const points = [...text];
    return points.length === 1 && points[0].codePointAt(0) < 126976 ? text + "️" : text;
  }
  var textEmoji = (key, size) => u3("span", { className: "wps-reaction-emoji", style: { display: "inline-flex", alignItems: "center", justifyContent: "center", width: size, height: size, fontSize: Math.round(size * 0.85), lineHeight: 1 }, children: emojiText(key) });
  function ReactionPicker({ keys, mine, onPick, renderEmoji = textEmoji, label, labelOf }) {
    var _a, _b, _c;
    const touch = isMobile();
    const name = label || _x("React", "Reactions selector trigger", "bp-better-messages");
    const [isOpen, setIsOpen] = d2(false);
    const [mounted, setMounted] = d2(false);
    const [entered, setEntered] = d2(false);
    const [pos, setPos] = d2(null);
    const triggerRef = A2(null);
    const anchorRef = A2(null);
    const closeTimer = A2(0);
    const hoverBlocked = A2(false);
    const unblockRef = A2(null);
    const holdRef = A2(false);
    const keysRef = A2(false);
    const focusTrigger = () => requestAnimationFrame(() => {
      var _a2;
      return (_a2 = triggerRef.current) == null ? void 0 : _a2.focus();
    });
    const pressRef = A2(false);
    const markPress = (e3) => {
      pressRef.current = e3.key === "Enter" || e3.key === " " || e3.key === "Spacebar";
    };
    const takePress = () => {
      const pressed = pressRef.current;
      pressRef.current = false;
      return pressed;
    };
    const cancelClose = () => {
      if (!closeTimer.current) return;
      clearTimeout(closeTimer.current);
      closeTimer.current = 0;
    };
    const unblockHover = () => {
      hoverBlocked.current = false;
      if (!unblockRef.current) return;
      document.removeEventListener("pointermove", unblockRef.current, true);
      unblockRef.current = null;
    };
    const openStrip = (fromKeys = false) => {
      cancelClose();
      holdRef.current = false;
      keysRef.current = fromKeys;
      setMounted(true);
      setIsOpen(true);
    };
    const closeStrip = () => {
      cancelClose();
      setIsOpen(false);
    };
    const scheduleClose = () => {
      cancelClose();
      closeTimer.current = window.setTimeout(() => setIsOpen(false), HOVER_GRACE_MS);
    };
    const pinThroughThePick = () => {
      holdRef.current = true;
    };
    const hoverOpen = () => {
      if (!hoverBlocked.current) openStrip();
    };
    const dismissStrip = () => {
      closeStrip();
      unblockHover();
      hoverBlocked.current = true;
      const onMove = () => unblockHover();
      unblockRef.current = onMove;
      document.addEventListener("pointermove", onMove, true);
    };
    h2(() => () => {
      cancelClose();
      unblockHover();
    }, []);
    h2(() => {
      if (isOpen) return;
      setEntered(false);
      const t3 = window.setTimeout(() => {
        setMounted(false);
        setPos(null);
      }, STRIP_CLOSE_MS);
      return () => clearTimeout(t3);
    }, [isOpen]);
    _2(() => {
      if (!mounted) return;
      let raf = 0;
      let sig = "";
      const place = (corner) => {
        const el = anchorRef.current;
        if (!el || !corner) return;
        const cells = el.querySelectorAll(".wps-reaction-strip__item");
        const cell = cells.length ? cells[cells.length - 1].offsetHeight : 0;
        if (cell > 0) iconHeight = cell;
        const perColumn = Math.max(1, Math.floor(STRIP_MAX_HEIGHT / iconHeight));
        const columns = Math.max(1, Math.ceil(keys.length / perColumn));
        el.style.setProperty("--columns", String(columns));
        el.setAttribute("data-columns", String(columns));
        const w4 = el.offsetWidth;
        const h3 = el.offsetHeight;
        const next = clampToViewport(corner.right - w4, corner.bottom - h3, w4, h3);
        setPos((prev) => prev && prev.left === next.left && prev.top === next.top ? prev : next);
      };
      place(triggerCorner(triggerRef.current));
      const follow = () => {
        raf = requestAnimationFrame(follow);
        const el = anchorRef.current;
        if (!el) return;
        if (holdRef.current) return;
        const corner = triggerCorner(triggerRef.current);
        const vp = viewportSize();
        const now = [corner == null ? void 0 : corner.right, corner == null ? void 0 : corner.bottom, el.offsetWidth, el.offsetHeight, vp.width, vp.height].join("|");
        if (now === sig) return;
        sig = now;
        place(corner);
      };
      raf = requestAnimationFrame(follow);
      return () => cancelAnimationFrame(raf);
    }, [mounted, keys.length]);
    _2(() => {
      if (!isOpen || !pos) return;
      const raf = requestAnimationFrame(() => setEntered(true));
      return () => cancelAnimationFrame(raf);
    }, [isOpen, !!pos]);
    h2(() => {
      var _a2, _b2;
      if (!isOpen || !pos || !keysRef.current) return;
      const items = stripItems();
      (_b2 = (_a2 = items.find((el) => el.getAttribute("data-mine") === "1")) != null ? _a2 : items[0]) == null ? void 0 : _b2.focus();
    }, [isOpen, !!pos]);
    const stripItems = () => {
      var _a2, _b2;
      return [...(_b2 = (_a2 = anchorRef.current) == null ? void 0 : _a2.querySelectorAll(".wps-reaction-strip__item")) != null ? _b2 : []];
    };
    const walk = (e3) => {
      var _a2;
      const items = stripItems();
      const at = items.indexOf(e3.target);
      if (at < 0) return;
      const to = { ArrowRight: at + 1, ArrowDown: at + 1, ArrowLeft: at - 1, ArrowUp: at - 1, Home: 0, End: items.length - 1 }[e3.key];
      if (to === void 0) return;
      e3.preventDefault();
      (_a2 = items[(to + items.length) % items.length]) == null ? void 0 : _a2.focus();
    };
    h2(() => {
      if (!isOpen) return;
      const outside = (e3) => {
        var _a2, _b2, _c2, _d;
        const t3 = (_b2 = (_a2 = e3.composedPath) == null ? void 0 : _a2.call(e3)[0]) != null ? _b2 : e3.target;
        if (!t3) return;
        if (((_c2 = anchorRef.current) == null ? void 0 : _c2.contains(t3)) || ((_d = triggerRef.current) == null ? void 0 : _d.contains(t3))) return;
        dismissStrip();
      };
      const escape = (e3) => {
        if (e3.key !== "Escape") return;
        dismissStrip();
        if (keysRef.current) focusTrigger();
      };
      document.addEventListener("pointerdown", outside, true);
      document.addEventListener("keydown", escape, true);
      return () => {
        document.removeEventListener("pointerdown", outside, true);
        document.removeEventListener("keydown", escape, true);
      };
    }, [isOpen]);
    if (keys.length === 0) return null;
    const faceKey = mine && keys.includes(mine) ? mine : keys[keys.length - 1];
    const root = (_a = triggerRef.current) == null ? void 0 : _a.getRootNode();
    const target = root instanceof ShadowRoot ? root : document.body;
    return u3(S, { children: [
      u3(
        btn_default,
        {
          className: "wps-reaction-trigger" + (isOpen ? " wps-hidden" : ""),
          ref: triggerRef,
          "aria-label": name,
          "aria-haspopup": "menu",
          "aria-expanded": isOpen,
          onMouseEnter: touch ? void 0 : hoverOpen,
          onMouseLeave: touch ? void 0 : scheduleClose,
          onKeyDown: markPress,
          onClick: touch ? (() => {
            takePress();
            isOpen ? closeStrip() : openStrip();
          }) : (() => {
            const pressed = takePress();
            if (!isOpen) openStrip(pressed);
          }),
          children: renderEmoji(faceKey, 14)
        }
      ),
      mounted && $2(
        u3(
          "div",
          {
            className: "wps-reaction-strip-anchor",
            ref: anchorRef,
            "data-open": entered ? "1" : void 0,
            style: { left: (_b = pos == null ? void 0 : pos.left) != null ? _b : 0, top: (_c = pos == null ? void 0 : pos.top) != null ? _c : 0, visibility: pos ? void 0 : "hidden" },
            onMouseEnter: touch ? void 0 : cancelClose,
            onMouseLeave: touch ? void 0 : scheduleClose,
            onBlur: (e3) => {
              var _a2;
              const to = e3.relatedTarget;
              if (keysRef.current && to && !((_a2 = anchorRef.current) == null ? void 0 : _a2.contains(to)) && to !== triggerRef.current) closeStrip();
            },
            children: u3("div", { className: "wps-reaction-strip", role: "menu", "aria-label": name, onKeyDownCapture: markPress, onKeyDown: walk, children: keys.map((key) => u3(
              btn_default,
              {
                role: "menuitem",
                className: "wps-reaction-strip__item",
                "aria-label": (labelOf == null ? void 0 : labelOf(key)) || void 0,
                "data-mine": key === mine ? 1 : void 0,
                onClick: () => {
                  const pressed = takePress();
                  pinThroughThePick();
                  onPick(key);
                  if (touch || pressed) closeStrip();
                  if (pressed) focusTrigger();
                },
                children: renderEmoji(key, 20)
              },
              "reaction-" + key
            )) })
          }
        ),
        target
      )
    ] });
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/sdk/files-core.ts
  var DOCS = new Set(["doc", "docx", "odt", "txt", "rtf", "md", "xls", "xlsx", "ppt", "pptx", "csv", "ods", "odp"]);
  var CODE = new Set(["json", "js", "ts", "tsx", "jsx", "html", "css", "scss", "py", "rb", "php", "sh", "yaml", "yml", "xml"]);
  var ARCHIVES = new Set(["zip", "rar", "7z", "tar", "gz", "bz2"]);
  function kindOf(type, name) {
    const media = (type != null ? type : "").toLowerCase();
    if (media.startsWith("image/")) return "image";
    if (media.startsWith("video/")) return "video";
    if (media.startsWith("audio/")) return "audio";
    if (media === "application/pdf") return "pdf";
    const ext = extensionOf(name);
    if (ext === "pdf") return "pdf";
    if (DOCS.has(ext)) return "doc";
    if (CODE.has(ext)) return "code";
    if (ARCHIVES.has(ext)) return "archive";
    return "file";
  }
  var extensionOf = (name) => {
    var _a;
    return ((name == null ? void 0 : name.includes(".")) ? (_a = name.split(".").pop()) != null ? _a : "" : "").toLowerCase();
  };
  function badgeOf(name, kind) {
    const ext = extensionOf(name);
    if (ext && ext.length <= 4) return ext.toUpperCase();
    return { image: "IMG", video: "VID", audio: "AUD", pdf: "PDF", doc: "DOC", code: "CODE", archive: "ZIP", file: "FILE" }[kind];
  }
  function bytesLabel(n2) {
    if (!n2) return "";
    if (n2 < 1024) return `${n2} B`;
    if (n2 < 1024 * 1024) return `${(n2 / 1024).toFixed(0)} KB`;
    if (n2 < 1024 * 1024 * 1024) return `${(n2 / 1024 / 1024).toFixed(1)} MB`;
    return `${(n2 / 1024 / 1024 / 1024).toFixed(2)} GB`;
  }
  var UploadError = class extends Error {
  };
  function routeUploader(route, room) {
    return (file, progress, signal) => new Promise((resolve, reject) => {
      const xhr = new XMLHttpRequest();
      xhr.open("POST", route);
      xhr.upload.onprogress = (e3) => {
        if (e3.lengthComputable && e3.total > 0) progress(e3.loaded / e3.total);
      };
      xhr.onload = () => {
        var _a, _b, _c, _d, _e;
        let answer = null;
        try {
          answer = JSON.parse(xhr.responseText);
        } catch {
        }
        if (xhr.status >= 200 && xhr.status < 300) {
          const kept = answer;
          if (kept && (typeof kept.url === "string" && kept.url || !kept.url && "" + ((_a = kept.id) != null ? _a : "") !== "")) {
            resolve({
              id: String((_b = kept.id) != null ? _b : kept.url),
              url: kept.url || URL.createObjectURL(file),
              name: (_c = kept.name) != null ? _c : file.name,
              type: (_d = kept.type) != null ? _d : file.type,
              size: (_e = kept.size) != null ? _e : file.size,
              ...kept.width && kept.height ? { width: kept.width, height: kept.height } : {},
              ...kept.thumb ? { thumb: kept.thumb } : {}
            });
            return;
          }
        }
        const words = answer == null ? void 0 : answer.error;
        reject(new UploadError(typeof words === "string" && words.length <= 160 ? words : ""));
      };
      xhr.onerror = () => reject(new UploadError(""));
      xhr.onabort = () => reject(new DOMException("Removed", "AbortError"));
      signal.addEventListener("abort", () => xhr.abort(), { once: true });
      const form = new FormData();
      form.append("room", room);
      form.append("file", file, file.name);
      xhr.send(form);
    });
  }
  function shownUrl(url, hosts = []) {
    if (!url) return null;
    if (url.startsWith("blob:")) return url;
    const here = typeof location === "undefined" ? null : location;
    if (!here) return url.startsWith("/") && !url.startsWith("//") ? url : null;
    let address;
    try {
      address = new URL(url, here.href);
    } catch {
      return null;
    }
    if (address.protocol !== "https:" && address.protocol !== "http:") return null;
    if (address.origin !== here.origin && !hosts.includes(address.host) && !hosts.includes(address.origin)) return null;
    return url.startsWith("/") && !url.startsWith("//") ? url : address.href;
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/sdk/chat-files.tsx
  function MessageFiles({ files, hosts, attached, onOpen }) {
    const shown = files.map((file) => ({ file, url: shownUrl(file.url, hosts), thumb: shownUrl(file.thumb, hosts), kind: kindOf(file.type, file.name) }));
    const images = shown.filter((f4) => f4.kind === "image" && f4.url);
    const videos = shown.filter((f4) => f4.kind === "video" && f4.url);
    const rows = shown.filter((f4) => !images.includes(f4) && !videos.includes(f4));
    const viewed = images.map((f4) => ({ url: f4.url, name: f4.file.name }));
    const last = images.length ? "images" : videos.length ? "videos" : "rows";
    return u3(S, { children: [
      rows.length > 0 && u3("div", { className: "wps-files-list", children: rows.map((f4, i3) => u3(FileRow, { file: f4.file, url: f4.url, kind: f4.kind }, f4.file.id + i3)) }),
      videos.length > 0 && u3("div", { className: "realtime-chat-videos", children: videos.map((f4, i3) => {
        var _a;
        return u3(
          "video",
          {
            className: "realtime-chat-video",
            src: f4.url,
            poster: (_a = f4.thumb) != null ? _a : void 0,
            controls: true,
            playsInline: true,
            preload: "metadata",
            "data-attached": attached && last === "videos" && i3 === videos.length - 1 ? 1 : void 0
          },
          f4.file.id + i3
        );
      }) }),
      images.length > 0 && u3("div", { className: "wps-image-grid", "data-count": Math.min(images.length, 4), "data-attached": attached ? 1 : void 0, children: images.slice(0, 4).map((f4, i3) => {
        var _a;
        return u3(
          ImageTile,
          {
            src: (_a = f4.thumb) != null ? _a : f4.url,
            name: f4.file.name,
            more: i3 === 3 && images.length > 4 ? images.length - 4 : 0,
            onOpen: () => onOpen(viewed, i3)
          },
          f4.file.id + i3
        );
      }) })
    ] });
  }
  function ImageTile({ src, name, more, onOpen }) {
    const open = (e3) => {
      if (e3.key === "Enter" || e3.key === " ") {
        e3.preventDefault();
        onOpen();
      }
    };
    return u3("div", { className: "wps-image-tile", role: "button", tabIndex: 0, "aria-label": name, onClick: onOpen, onKeyDown: open, children: [
      u3("img", { src, alt: name, loading: "lazy" }),
      more > 0 && u3("div", { className: "wps-image-overflow", children: [
        "+",
        more
      ] })
    ] });
  }
  function FileRow({ file, url, kind }) {
    var _a;
    const name = file.name || _x("Attachment", "Conversation info panel", "bp-better-messages");
    const type = ((_a = file.type.split("/")[1]) != null ? _a : "") || extensionOf(file.name) || kind;
    const inner = u3(S, { children: [
      u3("span", { className: "wps-file-row__badge", "data-kind": kind, children: badgeOf(file.name, kind) }),
      u3("span", { className: "wps-file-row__body", children: [
        u3("span", { className: "wps-file-row__name", children: name }),
        u3("span", { className: "wps-file-row__meta", children: [
          file.size > 0 && u3(S, { children: [
            u3("span", { className: "wps-file-row__size", children: bytesLabel(file.size) }),
            u3("span", { className: "wps-file-row__sep", children: " · " })
          ] }),
          u3("span", { className: "wps-file-row__ext", children: type })
        ] })
      ] }),
      url && u3(Icon, { name: "download", size: 16, className: "wps-file-row__download" })
    ] });
    if (!url) return u3("span", { className: "wps-file-row", "data-kind": kind, "data-unlinked": "1", children: inner });
    return u3("a", { className: "wps-file-row", "data-kind": kind, href: url, target: "_blank", rel: "noopener noreferrer", download: file.name || true, children: inner });
  }
  function useStagedFiles(upload, { room = "", maxFileSize = 0, maxFiles = 10 } = {}) {
    const [staged, setStaged] = d2([]);
    const uploader = T2(() => typeof upload === "string" ? routeUploader(upload, room) : upload, [upload, room]);
    const update = (key, change) => setStaged((list) => list.map((s3) => s3.key === key ? { ...s3, ...change } : s3));
    const forget = (s3) => {
      s3.abort.abort();
      if (s3.preview) URL.revokeObjectURL(s3.preview);
    };
    const current2 = A2(staged);
    current2.current = staged;
    h2(() => () => current2.current.forEach(forget), []);
    const add = (picked) => {
      if (!uploader) return;
      const left = Math.max(0, maxFiles - current2.current.length);
      for (const file of picked.slice(0, left)) {
        const key = `f${Date.now()}-${Math.random().toString(36).slice(2)}`;
        const tooLarge = maxFileSize > 0 && file.size > maxFileSize;
        const entry = {
          key,
          name: file.name,
          type: file.type,
          size: file.size,
          abort: new AbortController(),
          preview: file.type.startsWith("image/") && typeof URL.createObjectURL === "function" ? URL.createObjectURL(file) : null,
          status: tooLarge ? "error" : "uploading",
          progress: 0,
          error: tooLarge ? sprintf(_x("Exceeds maximum size of %s MB", "Native uploader: rejected oversized file", "bp-better-messages"), Math.round(maxFileSize / 1024 / 1024 * 10) / 10) : void 0
        };
        setStaged((list) => [...list, entry]);
        if (tooLarge) continue;
        uploader(file, (done) => update(key, { progress: Math.min(1, Math.max(0, done)) }), entry.abort.signal).then(
          (kept) => update(key, { status: "done", progress: 1, file: kept }),
          (error) => {
            if (entry.abort.signal.aborted) return;
            update(key, { status: "error", error: error instanceof Error ? error.message : "" });
          }
        );
      }
    };
    const remove = (key) => {
      const gone = current2.current.find((s3) => s3.key === key);
      if (gone) forget(gone);
      setStaged((list) => list.filter((s3) => s3.key !== key));
    };
    const ready2 = () => staged.flatMap((s3) => s3.status === "done" && s3.file ? [s3.file] : []);
    const sent = () => {
      for (const s3 of current2.current) if (s3.status === "done" && s3.preview) URL.revokeObjectURL(s3.preview);
      setStaged((list) => list.filter((s3) => s3.status !== "done"));
    };
    return { can: !!uploader, uploader, staged, add, remove, ready: ready2, sent, uploading: staged.some((s3) => s3.status === "uploading") };
  }
  function useFileDrop(add, on2 = true) {
    const [dragging, setDragging] = d2(false);
    const depth = A2(0);
    const carriesFiles = (e3) => {
      var _a, _b;
      return Array.from((_b = (_a = e3.dataTransfer) == null ? void 0 : _a.types) != null ? _b : []).includes("Files");
    };
    const dropping = on2 ? {
      onDragEnter: (e3) => {
        if (!carriesFiles(e3)) return;
        e3.preventDefault();
        depth.current += 1;
        setDragging(true);
      },
      onDragOver: (e3) => {
        if (!carriesFiles(e3)) return;
        e3.preventDefault();
        e3.dataTransfer.dropEffect = "copy";
      },
      onDragLeave: (e3) => {
        if (!carriesFiles(e3)) return;
        depth.current = Math.max(0, depth.current - 1);
        if (depth.current === 0) setDragging(false);
      },
      onDrop: (e3) => {
        if (!carriesFiles(e3)) return;
        e3.preventDefault();
        depth.current = 0;
        setDragging(false);
        add(Array.from(e3.dataTransfer.files));
      }
    } : {};
    return { dragging: on2 && dragging, dropping };
  }
  function StagedFiles({ staged, onRemove, onOpen }) {
    if (!staged.length) return null;
    const pictures = staged.filter((s3) => s3.preview);
    return u3("div", { className: "wps-staged-files", children: staged.map((s3) => {
      const kind = kindOf(s3.type, s3.name);
      const status = s3.status === "error" ? s3.error || _x("Upload failed", "File Uploader", "bp-better-messages") : s3.status === "done" ? _x("Ready", "Native uploader: chip uploaded label", "bp-better-messages") : sprintf(_x("Uploading… %s%%", "Native uploader: chip uploading label", "bp-better-messages"), Math.round(s3.progress * 100));
      return u3("div", { className: "wps-staged-chip", "data-kind": kind, "data-status": s3.status, children: [
        s3.preview ? u3(
          btn_default,
          {
            className: "wps-staged-chip__badge wps-staged-chip__badge--thumb",
            "aria-label": sprintf(_x("Preview %s", "Native uploader: chip preview button", "bp-better-messages"), s3.name),
            onClick: () => onOpen(pictures.map((p3) => ({ url: p3.preview, name: p3.name })), pictures.indexOf(s3)),
            children: u3("img", { src: s3.preview, alt: "" })
          }
        ) : u3("span", { className: "wps-staged-chip__badge", children: badgeOf(s3.name, kind) }),
        u3("span", { className: "wps-staged-chip__body", children: [
          u3("span", { className: "wps-staged-chip__name", title: s3.name, children: s3.name }),
          u3("span", { className: "wps-staged-chip__status", "data-numeric": s3.status === "uploading" ? 1 : void 0, children: status })
        ] }),
        s3.status === "uploading" && u3("span", { className: "wps-staged-chip__progress", style: { width: `${Math.round(s3.progress * 100)}%` } }),
        u3(btn_default, { className: "wps-staged-chip__remove", "aria-label": _x("Remove file", "File Uploader", "bp-better-messages"), onClick: () => onRemove(s3.key), children: u3(Icon, { name: "x", size: 12 }) })
      ] }, s3.key);
    }) });
  }
  function DropStrip({ over }) {
    return u3("div", { className: "wps-attachments-dropzone", "data-over": over ? 1 : void 0, children: [
      u3(Icon, { name: "paperclip", size: 18 }),
      u3("span", { className: "wps-attachments-dropzone__title", children: _x("Drop your files here", "File Uploader", "bp-better-messages") })
    ] });
  }
  function ImageViewer({ images, index, onClose }) {
    const [at, setAt] = d2(Math.min(Math.max(index, 0), images.length - 1));
    const closeRef = A2(null);
    const step = (by) => setAt((now) => (now + by + images.length) % images.length);
    h2(() => {
      var _a;
      const before = document.activeElement;
      (_a = closeRef.current) == null ? void 0 : _a.focus();
      const keys = (e3) => {
        if (e3.key === "Escape") onClose();
        else if (e3.key === "ArrowLeft" && images.length > 1) step(-1);
        else if (e3.key === "ArrowRight" && images.length > 1) step(1);
        else return;
        e3.preventDefault();
      };
      document.addEventListener("keydown", keys);
      return () => {
        var _a2;
        document.removeEventListener("keydown", keys);
        (_a2 = before == null ? void 0 : before.focus) == null ? void 0 : _a2.call(before);
      };
    }, []);
    const image = images[at];
    if (!image) return null;
    const beside = (e3) => {
      if (e3.target === e3.currentTarget) onClose();
    };
    return u3("div", { className: "realtime-viewer", role: "dialog", "aria-modal": "true", "aria-label": image.name, onClick: beside, children: [
      u3("div", { className: "realtime-viewer__bar", children: [
        u3("span", { className: "realtime-viewer__name", children: image.name }),
        images.length > 1 && u3("span", { className: "realtime-viewer__count", children: [
          at + 1,
          " / ",
          images.length
        ] }),
        u3(
          "a",
          {
            className: "realtime-viewer__button",
            href: image.url,
            download: image.name || true,
            "aria-label": _x("Download", "Lightbox", "bp-better-messages"),
            title: _x("Download", "Lightbox", "bp-better-messages"),
            children: u3(Icon, { name: "download", size: 20 })
          }
        ),
        u3(btn_default, { ref: closeRef, className: "realtime-viewer__button", "aria-label": _x("Close", "Lightbox", "bp-better-messages"), onClick: onClose, children: u3(Icon, { name: "x", size: 20 }) })
      ] }),
      u3("img", { className: "realtime-viewer__image", src: image.url, alt: image.name, onClick: beside }),
      images.length > 1 && u3(S, { children: [
        u3(btn_default, { className: "realtime-viewer__step", "data-step": "previous", "aria-label": _x("Previous", "Lightbox", "bp-better-messages"), onClick: () => step(-1), children: u3(Icon, { name: "chevronL", size: 26 }) }),
        u3(btn_default, { className: "realtime-viewer__step", "data-step": "next", "aria-label": _x("Next", "Lightbox", "bp-better-messages"), onClick: () => step(1), children: u3(Icon, { name: "chevronR", size: 26 }) })
      ] })
    ] });
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/inc/floater.ts
  var EDGE = 8;
  function ownTooltips() {
    let box = null;
    let anchor = null;
    let side = "auto";
    let gap = 6;
    let cleanup;
    let timer;
    const place = () => {
      if (!box || !anchor) return;
      if (!anchor.isConnected) return hide();
      const a3 = anchor.getBoundingClientRect();
      const b2 = box.getBoundingClientRect();
      const width = window.innerWidth;
      const height = window.innerHeight;
      const clamp = (value, max) => Math.max(EDGE, Math.min(value, max - EDGE));
      let left;
      let top;
      if (side === "left" || side === "right") {
        const before = a3.left - gap - b2.width;
        const after = a3.right + gap;
        const fitsAfter = after + b2.width <= width - EDGE;
        const fitsBefore = before >= EDGE;
        left = side === "left" ? fitsBefore || !fitsAfter ? before : after : fitsAfter || !fitsBefore ? after : before;
        left = clamp(left, width - b2.width);
        top = clamp(a3.top + a3.height / 2 - b2.height / 2, height - b2.height);
      } else {
        const above = a3.top - gap - b2.height;
        const below = a3.bottom + gap;
        top = side === "bottom" || side !== "top" && above < EDGE ? below : above;
        top = clamp(top, height - b2.height);
        left = clamp(a3.left + a3.width / 2 - b2.width / 2, width - b2.width);
      }
      box.style.left = Math.round(left) + "px";
      box.style.top = Math.round(top) + "px";
    };
    const hide = (el) => {
      if (el && el !== anchor) return;
      clearTimeout(timer);
      if (typeof cleanup === "function") cleanup();
      cleanup = void 0;
      box == null ? void 0 : box.remove();
      box = null;
      anchor = null;
      window.removeEventListener("scroll", place, true);
      window.removeEventListener("resize", place);
    };
    const show = (el, content, options = {}) => {
      var _a, _b;
      hide();
      anchor = el;
      side = (_a = options.side) != null ? _a : "auto";
      gap = (_b = options.gap) != null ? _b : 6;
      const open = () => {
        var _a2, _b2;
        if (anchor !== el || !el.isConnected) return;
        box = document.createElement("div");
        box.className = "realtime-tooltip" + (options.className ? " " + options.className : "");
        box.setAttribute("role", "tooltip");
        for (const [name, value] of Object.entries((_a2 = options.attributes) != null ? _a2 : {})) box.setAttribute(name, value);
        for (const [name, value] of Object.entries((_b2 = options.style) != null ? _b2 : {})) box.style.setProperty(name, value);
        if (typeof content === "string") box.textContent = content;
        else if (content instanceof Node) box.appendChild(content);
        const root = el.getRootNode();
        (root instanceof ShadowRoot ? root : document.body).appendChild(box);
        if (typeof content === "function") cleanup = content(box);
        place();
        window.addEventListener("scroll", place, true);
        window.addEventListener("resize", place);
      };
      if (options.delay) timer = setTimeout(open, options.delay);
      else open();
    };
    return {
      get canHover() {
        return typeof matchMedia === "function" && matchMedia("(hover: hover)").matches;
      },
      show,
      hide,
      place
    };
  }

  // ── packages/chat/src/store.ts
  var Store = class {
    constructor(value) {
      this.listeners = new Set();
      this.value = value;
    }
    get() {
      return this.value;
    }
    set(next) {
      const value = typeof next === "function" ? next(this.value) : next;
      if (value === this.value) {
        return;
      }
      this.value = value;
      this.listeners.forEach((listener) => listener());
    }
    subscribe(listener) {
      this.listeners.add(listener);
      return () => {
        this.listeners.delete(listener);
      };
    }
  };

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
      let data2 = null;
      try {
        data2 = await response.json();
      } catch {
        data2 = null;
      }
      return { ok: response.ok, status: response.status, data: data2 };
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
      const data2 = answer.data;
      if (answer.ok) {
        return data2;
      }
      if (answer.status === 0) {
        throw new ApiError("offline", "offline", 0);
      }
      const code = typeof (data2 == null ? void 0 : data2.code) === "string" ? data2.code : "http_" + answer.status;
      if (again && code === "rest_cookie_invalid_nonce" && options.nonceUrl) {
        const fresh = await send(options.nonceUrl, { credentials: "same-origin" }).then((r3) => r3.ok ? r3.text() : "").catch(() => "");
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

  // ── packages/chat/src/transport.ts
  var QUIET_AFTER = 20;
  var PollTransport = class {
    constructor(options) {
      this.state = new Store("polling");
      this.handlers = new Set();
      this.rooms = [];
      this.cursor = 0;
      this.running = false;
      this.inFlight = false;
      this.again = false;
      this.handle = null;
      this.failures = 0;
      this.quiet = 0;
      this.seen = new Set();
      this.options = options;
    }
    start(cursor) {
      this.cursor = Math.max(this.cursor, cursor);
      if (this.running) {
        return;
      }
      this.quiet = 0;
      this.running = true;
      this.schedule(this.delay());
    }
    stop() {
      this.running = false;
      this.clear();
    }
    listen(rooms) {
      this.rooms = [...new Set(rooms)];
    }
    on(handler) {
      this.handlers.add(handler);
      return () => {
        this.handlers.delete(handler);
      };
    }
    poke() {
      this.quiet = 0;
      if (!this.running) {
        return;
      }
      if (this.inFlight) {
        this.again = true;
        return;
      }
      this.clear();
      void this.poll();
    }
    async once(cursor) {
      this.cursor = Math.max(this.cursor, cursor);
      const running = this.running;
      this.running = true;
      try {
        await this.poll(false);
      } finally {
        this.running = running;
      }
    }
    delay() {
      var _a, _b, _c;
      const fast = (_a = this.options.fast) != null ? _a : 3;
      const slow = (_b = this.options.slow) != null ? _b : 15;
      const idle = Math.max(fast, (_c = this.options.idle) != null ? _c : 10);
      const visible = this.options.visible ? this.options.visible() : typeof document === "undefined" || document.visibilityState !== "hidden";
      const steps = Math.floor(this.quiet / QUIET_AFTER);
      const base = visible ? Math.min(idle, fast * (1 + steps)) : slow;
      return this.failures > 0 ? Math.min(60, base * 2 ** this.failures) : base;
    }
    async poll(next = true) {
      var _a, _b, _c, _d;
      if (!this.running) {
        return;
      }
      this.inFlight = true;
      try {
        const answer = await this.options.api.get(this.options.path, {
          after: this.cursor,
          rooms: this.rooms.join(",")
        });
        this.failures = 0;
        this.state.set("polling");
        this.quiet = ((_a = answer.events) != null ? _a : []).some((event) => !this.seen.has(event.id)) ? 0 : this.quiet + 1;
        for (const event of (_b = answer.events) != null ? _b : []) {
          if (this.seen.has(event.id)) {
            continue;
          }
          this.seen.add(event.id);
          this.cursor = Math.max(this.cursor, event.id);
          this.handlers.forEach((handler) => handler(event));
        }
        this.cursor = Math.max(this.cursor, Number(answer.cursor) || 0);
        if (this.seen.size > 2e3) {
          this.seen.clear();
        }
        (_d = (_c = this.options).onAnswer) == null ? void 0 : _d.call(_c, answer);
      } catch (error) {
        this.failures++;
        this.state.set((error == null ? void 0 : error.offline) ? "offline" : "polling");
      } finally {
        this.inFlight = false;
      }
      if (!next) {
        return;
      }
      if (this.again) {
        this.again = false;
        void this.poll();
        return;
      }
      this.schedule(this.delay());
    }
    schedule(seconds) {
      var _a;
      if (!this.running) {
        return;
      }
      this.clear();
      const timers = (_a = this.options.timers) != null ? _a : { set: (fn2, ms) => setTimeout(fn2, ms), clear: (h3) => clearTimeout(h3) };
      this.handle = timers.set(() => void this.poll(), seconds * 1e3);
    }
    clear() {
      var _a;
      if (this.handle !== null) {
        const timers = (_a = this.options.timers) != null ? _a : { set: (fn2, ms) => setTimeout(fn2, ms), clear: (h3) => clearTimeout(h3) };
        timers.clear(this.handle);
        this.handle = null;
      }
    }
  };

  // ── packages/chat/src/conversation.ts
  var TYPING_FOR = 5e3;
  var STATUS_FOR = 65e3;
  var counter = 0;
  function newKey() {
    counter++;
    const random = Math.random().toString(36).slice(2, 10);
    return "k" + Date.now().toString(36) + counter.toString(36) + random;
  }
  function ordered(list) {
    var _a;
    const byKey = new Map();
    for (const message of list) {
      const key = message.id > 0 ? "id" + message.id : message.key;
      const earlier = (_a = byKey.get(key)) != null ? _a : message.key ? byKey.get(message.key) : void 0;
      byKey.set(key, earlier ? { ...earlier, ...message } : message);
    }
    const saved = new Set([...byKey.values()].filter((m3) => m3.id > 0).map((m3) => m3.key));
    const kept = [...byKey.values()].filter((m3) => m3.id > 0 || !saved.has(m3.key));
    return kept.sort((a3, b2) => {
      if (a3.id > 0 && b2.id > 0) return a3.id - b2.id;
      if (a3.id > 0) return -1;
      if (b2.id > 0) return 1;
      return a3.at - b2.at;
    });
  }
  var ConversationModel = class {
    constructor(options) {
      this.store = new Store({ conversation: null, messages: [], more: false, loadingOlder: false, typing: [], readByOther: 0 });
      this.typingUntil = new Map();
      this.drafts = new Map();
      this.sendingQueue = false;
      this.waiting = [];
      this.typingTimer = null;
      this.typingSentAt = Number.NEGATIVE_INFINITY;
      this.readSent = 0;
      this.aside = [];
      this.options = options;
    }
    now() {
      return this.options.now ? this.options.now() : Date.now();
    }
    get id() {
      var _a, _b;
      return (_b = (_a = this.store.get().conversation) == null ? void 0 : _a.id) != null ? _b : 0;
    }
    get queued() {
      return [...this.store.get().messages, ...this.aside].some((m3) => m3.id <= 0 && m3.state === "queued");
    }
    get sending() {
      return [...this.store.get().messages, ...this.aside].some((m3) => m3.id <= 0 && (m3.state === "queued" || m3.state === "sending"));
    }
    load(conversation, page, readByOther = 0, readByMe = 0) {
      var _a, _b;
      const id = (_a = conversation == null ? void 0 : conversation.id) != null ? _a : 0;
      const view = this.store.get();
      const same = !!conversation && !!view.conversation && view.conversation.id === conversation.id;
      this.readSent = same ? Math.max(this.readSent, readByMe) : readByMe;
      if (!same) this.typingUntil.clear();
      const pending = [...view.messages.filter((m3) => m3.id <= 0), ...this.aside];
      this.aside = pending.filter((m3) => m3.conversation !== id);
      this.store.set({
        ...view,
        conversation,
        messages: ordered([...same ? view.messages.filter((m3) => m3.id > 0) : [], ...(_b = page == null ? void 0 : page.messages) != null ? _b : [], ...pending.filter((m3) => m3.conversation === id)]),
        more: page ? page.more : same ? view.more : false,
        readByOther: Math.max(same ? view.readByOther : 0, readByOther),
        typing: same ? view.typing : []
      });
    }
    pending(change) {
      this.aside = this.aside.map(change);
      this.store.set((view) => ({ ...view, messages: view.messages.map((m3) => m3.id <= 0 ? change(m3) : m3) }));
    }
    apply(event) {
      var _a, _b, _c;
      const data2 = (_a = event.data) != null ? _a : {};
      switch (event.type) {
        case "message": {
          const message = data2;
          if (!message.id || this.id && message.conversation !== this.id) {
            return;
          }
          this.store.set((view) => ({ ...view, messages: ordered([...view.messages, { ...message, state: void 0 }]) }));
          this.typingUntil.delete(this.who(message));
          this.refreshTyping();
          return;
        }
        case "typing": {
          const who = String((_b = data2.who) != null ? _b : "");
          if (!who || who === this.options.me) {
            return;
          }
          const status = data2.on && typeof data2.status === "string" ? data2.status : "";
          if (data2.on) {
            this.typingUntil.set(who, this.now() + (status ? STATUS_FOR : TYPING_FOR));
          } else {
            this.typingUntil.delete(who);
          }
          this.store.set((view) => view.status === status ? view : { ...view, status });
          this.refreshTyping();
          return;
        }
        case "read": {
          const who = String((_c = data2.who) != null ? _c : "");
          if (who && who !== this.options.me && (this.options.me === "visitor" ? who !== "visitor" : who === "visitor")) {
            this.store.set((view) => ({ ...view, readByOther: Math.max(view.readByOther, Number(data2.id) || 0) }));
          }
          return;
        }
        case "reaction": {
          const id = Number(data2.id);
          this.store.set((view) => ({
            ...view,
            messages: view.messages.map((m3) => {
              var _a2;
              return m3.id === id ? { ...m3, reactions: { ...(_a2 = data2.reactions) != null ? _a2 : {} } } : m3;
            })
          }));
          return;
        }
        case "rated":
          this.store.set((view) => view.conversation ? { ...view, conversation: { ...view.conversation, rating: data2.rating, rated: true } } : view);
          return;
      }
    }
    who(message) {
      return message.author.type === "visitor" ? "visitor" : message.author.type === "team" ? "u" + message.author.id : message.author.type;
    }
    refreshTyping() {
      const now = this.now();
      for (const [who, until] of this.typingUntil) {
        if (until <= now) {
          this.typingUntil.delete(who);
        }
      }
      const typing = [...this.typingUntil.keys()];
      this.store.set((view) => view.typing.join() === typing.join() ? view : { ...view, typing, status: typing.length ? view.status : "" });
      if (this.typingTimer) {
        clearTimeout(this.typingTimer);
        this.typingTimer = null;
      }
      if (typing.length > 0) {
        this.typingTimer = setTimeout(() => this.refreshTyping(), TYPING_FOR);
      }
    }
    send(text, extra = {}) {
      var _a, _b;
      const key = newKey();
      const meta = (_a = extra.meta) != null ? _a : {};
      const message = {
        id: 0,
        conversation: this.id,
        key,
        author: this.options.author,
        kind: (_b = extra.kind) != null ? _b : "text",
        text,
        meta,
        at: this.now(),
        reactions: {},
        state: "sending"
      };
      this.drafts.set(key, { text, extra });
      this.store.set((view) => ({ ...view, messages: ordered([...view.messages, message]) }));
      this.stopTyping();
      void this.flush();
      return key;
    }
    retry(key) {
      this.mark(key, "sending");
      void this.flush();
    }
    online() {
      if (!this.queued) {
        return;
      }
      this.pending((m3) => m3.state === "queued" ? { ...m3, state: "sending" } : m3);
      void this.flush();
    }
    async flush() {
      var _a, _b;
      if (this.sendingQueue) {
        return;
      }
      this.sendingQueue = true;
      try {
        for (; ; ) {
          const shown = this.store.get().messages.find((m3) => m3.id <= 0 && m3.state === "sending");
          const next = shown != null ? shown : this.aside.find((m3) => m3.state === "sending");
          if (!next) {
            break;
          }
          const draft = this.drafts.get(next.key);
          if (!draft) {
            this.mark(next.key, "failed");
            continue;
          }
          const to = shown ? this.id : next.conversation;
          try {
            const result = await this.options.send(to, draft.text, next.key, draft.extra);
            this.drafts.delete(next.key);
            const started = !to || result.conversation.id !== to;
            if (this.store.get().messages.some((m3) => m3.id <= 0 && m3.key === next.key)) {
              this.store.set((view) => ({
                ...view,
                conversation: result.conversation,
                messages: ordered([
                  ...(started ? view.messages.filter((m3) => m3.id <= 0) : view.messages).map((m3) => m3.id <= 0 ? { ...m3, conversation: result.conversation.id } : m3),
                  { ...result.message, state: void 0 }
                ])
              }));
            } else {
              this.aside = this.aside.filter((m3) => m3.key !== next.key).map((m3) => started && m3.conversation === to ? { ...m3, conversation: result.conversation.id } : m3);
            }
            if (started) {
              (_b = (_a = this.options).onStarted) == null ? void 0 : _b.call(_a, result.conversation);
            }
          } catch (error) {
            const offline = (error == null ? void 0 : error.offline) === true;
            this.pending((m3) => m3.key === next.key || offline && m3.state === "sending" ? { ...m3, state: offline ? "queued" : m3.key === next.key ? "failed" : m3.state } : m3);
            if (offline) {
              break;
            }
          }
        }
      } finally {
        this.sendingQueue = false;
        this.waiting.splice(0).forEach((done) => done());
      }
    }
    settled() {
      if (!this.sendingQueue) {
        return Promise.resolve();
      }
      return new Promise((done) => this.waiting.push(done));
    }
    mark(key, state) {
      this.pending((m3) => m3.key === key ? { ...m3, state } : m3);
    }
    async older() {
      const view = this.store.get();
      const oldest = view.messages.find((m3) => m3.id > 0);
      if (!this.options.older || !view.more || view.loadingOlder || !oldest || !this.id) {
        return;
      }
      const id = this.id;
      this.store.set((v3) => ({ ...v3, loadingOlder: true }));
      try {
        const page = await this.options.older(id, oldest.id);
        if (this.id === id) {
          this.store.set((v3) => ({ ...v3, more: page.more, messages: ordered([...page.messages, ...v3.messages]) }));
        }
      } catch {
      }
      this.store.set((v3) => ({ ...v3, loadingOlder: false }));
    }
    typing() {
      if (!this.id || !this.options.typing) {
        return;
      }
      const now = this.now();
      if (now - this.typingSentAt < 3e3) {
        return;
      }
      this.typingSentAt = now;
      this.options.typing(this.id, true);
    }
    stopTyping() {
      if (Number.isFinite(this.typingSentAt) && this.id && this.options.typing) {
        this.options.typing(this.id, false);
      }
      this.typingSentAt = Number.NEGATIVE_INFINITY;
    }
    markRead() {
      const view = this.store.get();
      const newest = [...view.messages].reverse().find((m3) => m3.id > 0 && this.who(m3) !== this.options.me && m3.kind !== "event");
      if (!newest || newest.id <= this.readSent || !this.options.read || !this.id) {
        return;
      }
      const before = this.readSent;
      this.readSent = newest.id;
      void Promise.resolve(this.options.read(this.id, newest.id)).catch((error) => {
        if ((error == null ? void 0 : error.offline) === true && this.readSent === newest.id) this.readSent = before;
      });
    }
    drop(key) {
      this.drafts.delete(key);
      this.aside = this.aside.filter((m3) => m3.key !== key);
      this.store.set((view) => ({ ...view, messages: view.messages.filter((m3) => !(m3.key === key && m3.id <= 0)) }));
    }
  };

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
    "!": function(a3) {
      return !a3;
    },
    "*": function(a3, b2) {
      return a3 * b2;
    },
    "/": function(a3, b2) {
      return a3 / b2;
    },
    "%": function(a3, b2) {
      return a3 % b2;
    },
    "+": function(a3, b2) {
      return a3 + b2;
    },
    "-": function(a3, b2) {
      return a3 - b2;
    },
    "<": function(a3, b2) {
      return a3 < b2;
    },
    "<=": function(a3, b2) {
      return a3 <= b2;
    },
    ">": function(a3, b2) {
      return a3 > b2;
    },
    ">=": function(a3, b2) {
      return a3 >= b2;
    },
    "==": function(a3, b2) {
      return a3 === b2;
    },
    "!=": function(a3, b2) {
      return a3 !== b2;
    },
    "&&": function(a3, b2) {
      return a3 && b2;
    },
    "||": function(a3, b2) {
      return a3 || b2;
    },
    "?:": function(a3, b2, c3) {
      if (a3) {
        throw b2;
      }
      return c3;
    }
  };
  function evaluate(postfix2, variables) {
    var stack = [], i3, j4, args, getOperatorResult, term, value;
    for (i3 = 0; i3 < postfix2.length; i3++) {
      term = postfix2[i3];
      getOperatorResult = OPERATORS[term];
      if (getOperatorResult) {
        j4 = getOperatorResult.length;
        args = Array(j4);
        while (j4--) {
          args[j4] = stack.pop();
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
    return function(n2) {
      return +evaluate2({ n: n2 });
    };
  }

  // ── tannin/index.js
  var DEFAULT_OPTIONS = {
    contextDelimiter: "",
    onMissingKey: null
  };
  function getPluralExpression(pf) {
    var parts, i3, part;
    parts = pf.split(";");
    for (i3 = 0; i3 < parts.length; i3++) {
      part = parts[i3].trim();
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
  Tannin.prototype.getPluralForm = function(domain, n2) {
    var getPluralForm = this.pluralForms[domain], config, plural, pf;
    if (!getPluralForm) {
      config = this.data[domain][""];
      pf = config["Plural-Forms"] || config["plural-forms"] ||
      config.plural_forms;
      if (typeof pf !== "function") {
        plural = getPluralExpression(
          config["Plural-Forms"] || config["plural-forms"] ||
          config.plural_forms
        );
        pf = pluralForms(plural);
      }
      getPluralForm = this.pluralForms[domain] = pf;
    }
    return getPluralForm(n2);
  };
  Tannin.prototype.dcnpgettext = function(domain, context, singular, plural, n2) {
    var index, key, entry;
    if (n2 === void 0) {
      index = 0;
    } else {
      index = this.getPluralForm(domain, n2);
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
      plural_forms(n2) {
        return n2 === 1 ? 0 : 1;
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
      var _a;
      tannin.data[domain] = {
        ...tannin.data[domain],
        ...data2
      };
      tannin.data[domain][""] = {
        ...DEFAULT_LOCALE_DATA[""],
        ...(_a = tannin.data[domain]) == null ? void 0 : _a[""]
      };
      delete tannin.pluralForms[domain];
    };
    const setLocaleData = (data2, domain) => {
      doSetLocaleData(data2, domain);
      notifyListeners();
    };
    const addLocaleData = (data2, domain = "default") => {
      var _a;
      tannin.data[domain] = {
        ...tannin.data[domain],
        ...data2,
        "": {
          ...DEFAULT_LOCALE_DATA[""],
          ...(_a = tannin.data[domain]) == null ? void 0 : _a[""],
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
    const __3 = (text, domain) => {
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
    const _x3 = (text, context, domain) => {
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
    const _n3 = (single, plural, number, domain) => {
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
    const _nx3 = (single, plural, number, context, domain) => {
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
      return "rtl" === _x3("ltr", "text direction");
    };
    const hasTranslation = (single, context, domain) => {
      var _a, _b;
      const key = context ? context + "" + single : single;
      let result = !!((_b = (_a = tannin.data) == null ? void 0 : _a[domain !== null && domain !== void 0 ? domain : "default"]) == null ? void 0 : _b[key]);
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
      __: __3,
      _x: _x3,
      _n: _n3,
      _nx: _nx3,
      isRTL,
      hasTranslation
    };
  };

  // ── memize/dist/index.js
  function memize(fn2, options) {
    var size = 0;
    var head;
    var tail;
    options = options || {};
    function memoized() {
      var node = head, len = arguments.length, args, i3;
      searchCache: while (node) {
        if (node.args.length !== arguments.length) {
          node = node.next;
          continue;
        }
        for (i3 = 0; i3 < len; i3++) {
          if (node.args[i3] !== arguments[i3]) {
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
      for (i3 = 0; i3 < len; i3++) {
        args[i3] = arguments[i3];
      }
      node = {
        args,
        val: fn2.apply(null, args)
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
  function sprintf2(format, ...args) {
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
  var __2 = (text, domain) => i18n.__(text, domain);
  var _x2 = (text, context, domain) => i18n._x(text, context, domain);
  var _n2 = (single, plural, number, domain) => i18n._n(single, plural, number, domain);
  var _nx2 = (single, plural, number, context, domain) => i18n._nx(single, plural, number, context, domain);
  var sprintf3 = sprintf2;

  // ── packages/chat/src/format.ts
  var twelveHours = null;
  function setHours12(twelve) {
    twelveHours = typeof twelve === "boolean" ? twelve : null;
  }
  function hourOptions() {
    return twelveHours === null ? {} : { hourCycle: twelveHours ? "h12" : "h23" };
  }
  function timeOf(at, locale) {
    return new Date(at).toLocaleTimeString(locale, { hour: "numeric", minute: "2-digit", ...hourOptions() });
  }
  function daysBetween(at, now) {
    const start = (d3) => new Date(d3.getFullYear(), d3.getMonth(), d3.getDate()).getTime();
    return Math.round((start(new Date(now)) - start(new Date(at))) / 864e5);
  }
  function weekdayDateOf(at, now, locale) {
    const day = new Date(at);
    return day.toLocaleDateString(locale, { weekday: "short", day: "numeric", month: "short", ...day.getFullYear() === new Date(now).getFullYear() ? {} : { year: "numeric" } });
  }
  function chatDayOf(at, now = Date.now(), locale) {
    const days = daysBetween(at, now);
    if (days === 0) {
      return _x2("Today", "A day in the chat", "evo-support");
    }
    if (days === 1) {
      return _x2("Yesterday", "A day in the chat", "evo-support");
    }
    return weekdayDateOf(at, now, locale);
  }
  function listDayOf(at, now = Date.now(), locale) {
    const days = daysBetween(at, now);
    if (days === 0) {
      return _x2("Today", "A day in the chat", "evo-support");
    }
    if (days > 0 && days < 7) {
      return weekdayDateOf(at, now, locale);
    }
    const day = new Date(at);
    return day.toLocaleDateString(locale, { day: "numeric", month: "short", ...day.getFullYear() === new Date(now).getFullYear() ? {} : { year: "numeric" } });
  }
  function fullDayOf(at, locale) {
    return new Date(at).toLocaleDateString(locale, { weekday: "long", day: "numeric", month: "long", year: "numeric" });
  }
  function fullStampOf(at, locale) {
    return new Date(at).toLocaleString(locale, { weekday: "long", day: "numeric", month: "long", year: "numeric", hour: "numeric", minute: "2-digit", ...hourOptions() });
  }
  function stampOf(at, now = Date.now(), locale) {
    if (daysBetween(at, now) === 0) {
      return timeOf(at, locale);
    }
    return sprintf3(
      _x2("%1$s, %2$s", "A message: its day, then its time", "evo-support"),
      chatDayOf(at, now, locale),
      timeOf(at, locale)
    );
  }
  function sizeOf(bytes) {
    if (bytes < 1024) {
      return sprintf3(
        __2("%d B", "evo-support"),
        bytes
      );
    }
    if (bytes < 1024 * 1024) {
      return sprintf3(
        __2("%d KB", "evo-support"),
        Math.round(bytes / 1024)
      );
    }
    return sprintf3(
      __2("%s MB", "evo-support"),
      (bytes / 1024 / 1024).toFixed(1).replace(/\.0$/, "")
    );
  }
  function firstNameOf(who) {
    var _a;
    if (typeof who !== "string" && who.as) return who.name.trim();
    return (_a = (typeof who === "string" ? who : who.name).trim().split(/\s+/)[0]) != null ? _a : "";
  }
  function namesOf(names2, locale) {
    const list = names2.filter(Boolean);
    const Format = Intl.ListFormat;
    if (!Format) return list.join(", ");
    try {
      return new Format(locale, { type: "conjunction" }).format(list);
    } catch {
      return new Format(void 0, { type: "conjunction" }).format(list);
    }
  }

  // ── packages/chat/src/avatars.ts
  var TEAM = [
    { background: "#FDE68A", ink: "#78350F" },
    { background: "#BFDBFE", ink: "#1E3A8A" },
    { background: "#E9D5FF", ink: "#5B21B6" },
    { background: "#BBF7D0", ink: "#14532D" },
    { background: "#FECDD3", ink: "#881337" },
    { background: "#C7D2FE", ink: "#312E81" }
  ];
  var VISITORS = [
    { background: "#FCE7F3", ink: "#9D174D" },
    { background: "#FEF3C7", ink: "#92400E" },
    { background: "#DCFCE7", ink: "#166534" },
    { background: "#E0E7FF", ink: "#3730A3" },
    { background: "#FFEDD5", ink: "#9A3412" },
    { background: "#E0F2FE", ink: "#075985" },
    { background: "#EDE9FE", ink: "#5B21B6" },
    { background: "#FEF9C3", ink: "#854D0E" },
    { background: "#FFE4E6", ink: "#9F1239" },
    { background: "#CCFBF1", ink: "#115E59" },
    { background: "#F3F4F6", ink: "#374151" }
  ];
  var ASSISTANT = { background: "#111827", ink: "#FFFFFF" };
  function teamColors(order) {
    return TEAM[(order % TEAM.length + TEAM.length) % TEAM.length];
  }
  function visitorColors(id) {
    return VISITORS[Math.abs(id) % VISITORS.length];
  }
  function initials(name, kind, named3 = true) {
    var _a, _b;
    if (kind === "bot") {
      return "AI";
    }
    const words = name.trim().split(/\s+/).filter(Boolean);
    if (kind === "visitor") {
      if (!named3 || words.length === 0) {
        return "V";
      }
      const first = words[0].charAt(0);
      const last = words.length > 1 ? words[words.length - 1].charAt(0) : "";
      return (first + last).toLocaleUpperCase();
    }
    return ((_b = (_a = words[0]) == null ? void 0 : _a.charAt(0)) != null ? _b : "?").toLocaleUpperCase();
  }
  function avatarLetters(face, assistant = ASSISTANT) {
    var _a;
    const colors = face.type === "bot" ? assistant : face.type === "team" ? teamColors((_a = face.order) != null ? _a : 0) : visitorColors(face.id);
    const kind = face.type === "bot" ? "bot" : face.type === "team" ? "team" : "visitor";
    return { text: initials(face.name, kind, face.named !== false), background: colors.background, color: colors.ink };
  }
  function kitPerson(face) {
    return { user_id: face.type + "-" + face.id, name: face.name, avatar: face.avatar };
  }

  // ── packages/chat/src/cobrowse/lines.ts
  var nameOf = (meta, id) => {
    var _a;
    return firstNameOf(id && ((_a = meta.names) == null ? void 0 : _a[String(id)]) || "");
  };
  function visitorCobrowseText(message) {
    const meta = message.meta;
    const name = nameOf(meta, meta.user) || _x2("The team", "Who guides on the page, when no name is known", "evo-support");
    switch (meta.state) {
      case "shown":
        return sprintf3(
          _x2("You showed %s this page", "An event in the chat, a team member", "evo-support"),
          name
        );
      case "refused":
        return sprintf3(
          _x2("Not now. %s helps you here in the chat.", "An event in the chat, a team member", "evo-support"),
          name
        );
      case "control_refused":
        return sprintf3(
          _x2("Not now. %s still sees the page and points the way.", "An event in the chat, a team member", "evo-support"),
          name
        );
      case "control_given":
        return sprintf3(
          _x2("%s can click and type for you", "An event in the chat, a team member", "evo-support"),
          name
        );
      case "control_back":
        return _x2("You took control back", "An event in the chat", "evo-support");
      case "control_returned":
        return sprintf3(
          _x2("%s gave the control back to you", "An event in the chat, a team member", "evo-support"),
          name
        );
      case "stopped":
      case "ended":
      case "left":
        return sprintf3(
          _x2("%s stopped seeing the page", "An event in the chat, a team member", "evo-support"),
          name
        );
      default:
        return "";
    }
  }

  // ── packages/chat/src/tickets.ts
  var nameOf2 = (meta, id) => {
    var _a;
    return id && ((_a = meta.names) == null ? void 0 : _a[String(id)]) || "";
  };
  function visitorTicketText(message) {
    var _a;
    const meta = message.meta;
    const number = Number((_a = meta.number) != null ? _a : 0);
    switch (meta.type) {
      case "ticket":
        return meta.email ? sprintf3(
          __2("Your question is now request %1$d. We email you at %2$s when there is news, and you find it under Your chats.", "evo-support"),
          number,
          meta.email
        ) : sprintf3(
          __2("Your question is now request %d. Leave your email and we write to you when there is news.", "evo-support"),
          number
        );
      case "request":
        return sprintf3(
          __2("It became request %d. Answers come here and by email.", "evo-support"),
          number
        );
      case "solved": {
        if (meta.visitor) return sprintf3(
          __2("You marked request %d solved", "evo-support"),
          number
        );
        if (meta.waited) return sprintf3(
          __2("We marked request %d solved, as we did not hear from you", "evo-support"),
          number
        );
        const by = nameOf2(meta, meta.by);
        return by ? sprintf3(
          __2("%1$s marked request %2$d solved", "evo-support"),
          by,
          number
        ) : sprintf3(
          __2("Request %d is solved", "evo-support"),
          number
        );
      }
      case "reopened":
        return sprintf3(
          __2("Request %d is open again", "evo-support"),
          number
        );
      default:
        return "";
    }
  }

  // ── packages/chat/src/events.ts
  var nameOf3 = (meta, id) => {
    var _a;
    return id && ((_a = meta.names) == null ? void 0 : _a[String(id)]) || "";
  };
  function lengthOf(seconds) {
    const s3 = Math.max(0, Math.round(seconds));
    return Math.floor(s3 / 60) + ":" + String(s3 % 60).padStart(2, "0");
  }
  function visitorEventText(message, locale) {
    var _a, _b, _c, _d, _e, _f, _g, _h;
    const meta = message.meta;
    const user = nameOf3(meta, meta.user);
    const by = nameOf3(meta, meta.by);
    if (meta.number) return visitorTicketText(message);
    switch (meta.type) {
      case "taken":
      case "assigned":
        return user ? sprintf3(
          _x2("%s joined the chat", "A team member took the chat", "evo-support"),
          user
        ) : "";
      case "closed":
        return by ? sprintf3(
          _x2("%s closed the chat", "An event in the chat", "evo-support"),
          by
        ) : _x2("The chat was closed", "An event in the chat", "evo-support");
      case "reopened":
        return by ? sprintf3(
          _x2("%s opened the chat again", "An event in the chat", "evo-support"),
          by
        ) : _x2("You opened the chat again", "An event in the chat", "evo-support");
      case "handover":
        return meta.from === "assistant" && meta.reason !== "asks" ? meta.said || _x2("The assistant asked the team to reply here", "An event in the chat", "evo-support") : _x2("You asked for a person", "An event in the chat", "evo-support");
      case "helpful":
        return _x2("You marked the answer as helpful", "An event in the chat", "evo-support");
      case "email_given":
        return sprintf3(
          _x2("The team will reply to %s when they are back", "An event in the chat, the email address", "evo-support"),
          (_a = meta.email) != null ? _a : ""
        );
      case "bot_failed":
        return meta.said || (user ? sprintf3(
          _x2("The assistant cannot answer right now. %s will reply here.", "An event in the chat, a team member", "evo-support"),
          user
        ) : _x2("The assistant cannot answer right now. The team will reply here.", "An event in the chat", "evo-support"));
      case "away":
        return meta.back ? sprintf3(
          _x2("Nobody is online now. The team is back at %s.", "An event in the chat, a time", "evo-support"),
          typeof meta.back === "number" ? timeOf(Number(meta.back), locale) : String(meta.back)
        ) : _x2("Nobody is online now. The team replies by email.", "An event in the chat", "evo-support");
      case "late":
        return _x2("The team has not replied yet, so the AI assistant answers meanwhile. A person still replies here.", "An event in the chat", "evo-support");
      case "rated":
        return meta.rating === "bad" ? _x2("You said the help was not good", "An event in the chat", "evo-support") : _x2("You said the help was good", "An event in the chat", "evo-support");
      case "email_sent":
        return _x2("You left your email, and the team answered there", "An event in the chat", "evo-support");
      case "back":
        return _x2("You are back on the site, so answers come here now", "An event in the chat", "evo-support");
      case "invited":
        return by ? sprintf3(
          _x2("%1$s invited you on %2$s", "An event in the chat: who, on which page", "evo-support"),
          by,
          (_b = meta.page) != null ? _b : ""
        ) : sprintf3(_x2("%1$s invited you on %2$s", "An event in the chat: who, on which page", "evo-support"), (_c = meta.visitor) != null ? _c : __2("The team", "evo-support"), (_d = meta.page) != null ? _d : "");
      case "help_article":
        return meta.place === "centre" ? sprintf3(
          _x2("You opened the chat from “%s”", "An event in the chat, an article of the help center", "evo-support"),
          String((_e = meta.title) != null ? _e : "")
        ) : sprintf3(
          _x2("You asked about “%s”", "An event in the chat, an article of the help center", "evo-support"),
          String((_f = meta.title) != null ? _f : "")
        );
      case "help_search":
        return sprintf3(
          _x2("You searched help for “%s”", "An event in the chat, a search of the help center", "evo-support"),
          String((_g = meta.query) != null ? _g : "")
        );
      case "help_opened":
        return meta.place === "tab" ? _x2("You started a chat", "An event in the chat, from the Help tab", "evo-support") : _x2("You opened the chat from Help", "An event in the chat", "evo-support");
      case "moved":
        return sprintf3(
          _x2("Moved to %s", "An event in the chat, a department", "evo-support"),
          String((_h = meta.toName) != null ? _h : "")
        );
      case "call":
        return callText(meta, user);
      case "cobrowse":
        return visitorCobrowseText(message);
      default:
        return "";
    }
  }
  function movedBy(message) {
    var _a;
    const by = String((_a = message.meta.byName) != null ? _a : "");
    return !by ? "" : message.meta.who !== "assistant" ? sprintf3(
      _x2("%s passed your question on", "Under the line of a move: a team member", "evo-support"),
      by
    ) : sprintf3((" " + by).toLowerCase().endsWith(" " + _x2("assistant", "Under the line of a move: the last word of the name of an assistant", "evo-support").toLowerCase()) ? (
      _x2("The %s passed your question on", "Under the line of a move: the name of an assistant, ending in that word", "evo-support")
    ) : (
      _x2("The assistant %s passed your question on", "Under the line of a move: the name of an assistant", "evo-support")
    ), by);
  }
  function sharedWhat(what, whose) {
    switch (what) {
      case "tab":
        return whose === "your" ? _x2("this tab", "What the visitor shares", "evo-support") : _x2("a tab", "What a visitor shares", "evo-support");
      case "window":
        return _x2("a window", "What a visitor shares", "evo-support");
      default:
        return whose === "your" ? _x2("your screen", "What the visitor shares", "evo-support") : _x2("their screen", "What a visitor shares", "evo-support");
    }
  }
  function callText(meta, who) {
    var _a, _b;
    const video = meta.kind === "video";
    const theirs = meta.from === "visitor";
    switch (meta.state) {
      case "ended":
        return video ? sprintf3(
          _x2("Video call, %s", "A call in the chat, its length", "evo-support"),
          lengthOf((_a = meta.seconds) != null ? _a : 0)
        ) : sprintf3(
          _x2("Voice call, %s", "A call in the chat, its length", "evo-support"),
          lengthOf((_b = meta.seconds) != null ? _b : 0)
        );
      case "cancelled":
        return theirs ? _x2("Call cancelled", "A call in the chat", "evo-support") : sprintf3(
          _x2("Missed call from %s", "A call in the chat, a team member", "evo-support"),
          who
        );
      case "declined":
        return _x2("You declined the call", "A call in the chat", "evo-support");
      case "missed":
        return theirs ? _x2("Nobody could take the call. Write here and the team answers.", "A call in the chat", "evo-support") : sprintf3(_x2("Missed call from %s", "A call in the chat, a team member", "evo-support"), who);
      case "sharing":
        return theirs ? sprintf3(
          _x2("You are sharing %1$s with %2$s", "A call in the chat: what, a team member", "evo-support"),
          sharedWhat(meta.what, "your"),
          who
        ) : sprintf3(
          _x2("%s is sharing a screen with you", "A call in the chat, a team member", "evo-support"),
          who
        );
      case "sharing_stopped":
        return theirs ? _x2("You stopped sharing", "A call in the chat", "evo-support") : sprintf3(
          _x2("%s stopped sharing", "A call in the chat, a team member", "evo-support"),
          who
        );
      case "viewing_stopped":
        return sprintf3(
          _x2("%s stopped viewing your screen", "A call in the chat, a team member", "evo-support"),
          who
        );
      case "screen_refused":
        return _x2("You chose not to share your screen", "A call in the chat", "evo-support");
      default:
        return "";
    }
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
  function looksLikeEmail(text) {
    return /^[^\s@]+@[^\s@]+\.[^\s@.]{2,}$/.test(text.trim());
  }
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

  // ── packages/chat/src/rooms.ts
  var PREFIX = "evo-support";
  var cloudRoom = (room) => room === "team" ? PREFIX + "-team" : PREFIX + ":" + room;
  function loadScript(src) {
    var _a;
    const loaded = (_a = loadScript.done) != null ? _a : loadScript.done = new Map();
    const known = loaded.get(src);
    if (known) return known;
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
  function give([rooms, kept], config) {
    var _a, _b, _c, _d, _e, _f, _g;
    if (kept === config) return;
    kept.grants = [...(_a = kept.grants) != null ? _a : [], ...(_b = config.grants) != null ? _b : []];
    (_e = rooms.keyring) == null ? void 0 : _e.add((_d = (_c = config.keys) == null ? void 0 : _c.entries) != null ? _d : [], "page");
    (_g = rooms.carry) == null ? void 0 : _g.call(rooms, { grants: (_f = config.grants) != null ? _f : [] });
  }
  function withGrant(page, grant) {
    var _a, _b, _c;
    if (!(grant == null ? void 0 : grant.token)) return page;
    const keys = page.config.keys;
    return {
      ...page,
      config: {
        ...page.config,
        grants: [...(_a = page.config.grants) != null ? _a : [], { token: grant.token, exp: grant.exp, rooms: grant.rooms }],
        keys: { ...keys != null ? keys : {}, entries: [...(_b = keys == null ? void 0 : keys.entries) != null ? _b : [], ...(_c = grant.keys) != null ? _c : []], ...grant.identity ? { identity: grant.identity } : {} }
      }
    };
  }
  function ownRooms() {
    var _a;
    return (_a = window.evoSupportRooms) != null ? _a : null;
  }
  async function loadRooms(page, headers, visitor) {
    var _a, _b, _c, _d, _e, _f, _g, _h;
    const w4 = window;
    const config = JSON.parse(JSON.stringify(page.config));
    for (const part of ["auth", "calls", "keys"]) {
      if (config[part]) config[part].headers = { ...(_a = config[part].headers) != null ? _a : {}, ...headers };
    }
    const embedded = config.embedded;
    const made = () => {
      const own2 = embedded ? ownRooms() : w4.evoSupportPageRooms;
      if (own2) give(own2, config);
      return own2 == null ? void 0 : own2[0];
    };
    const before = made();
    if (before) return before;
    if (!embedded) w4.wordplusRealtimeConfig = config;
    else if (visitor) config.visitor = visitor;
    if (!w4.wordplusRealtimeClient) await loadScript(page.script);
    const meanwhile = made();
    if (meanwhile) return meanwhile;
    const rt = (_e = embedded ? (_c = (_b = w4.wordplusRealtimeClient) == null ? void 0 : _b.rooms) == null ? void 0 : _c.call(_b, config) : (_d = w4.wordplusRealtimeClient) == null ? void 0 : _d.page(config)) != null ? _e : null;
    if (rt) {
      if (embedded) w4.evoSupportRooms = [rt, config];
      else w4.evoSupportPageRooms = [rt, config];
      (_h = rt.keyring) == null ? void 0 : _h.add((_g = (_f = config.keys) == null ? void 0 : _f.entries) != null ? _g : [], "page");
    }
    return rt;
  }

  // ── packages/chat/src/cloud.ts
  var CloudTransport = class {
    constructor(options) {
      this.state = new Store("reconnecting");
      this.handlers = new Set();
      this.joined = new Map();
      this.seen = new Set();
      this.saidTyping = new Map();
      this.wanted = [];
      this.cursor = 0;
      this.started = false;
      this.options = options;
      options.poll.on((event) => this.deliver(event));
      options.rooms.on("connected", () => this.connected());
      options.rooms.on("disconnected", () => this.disconnected());
    }
    start(cursor) {
      this.cursor = Math.max(this.cursor, cursor);
      this.started = true;
      this.sync();
      if (this.options.rooms.connected) this.connected();
      if (this.state.get() !== "live") {
        this.options.poll.start(this.cursor);
      }
    }
    stop() {
      this.started = false;
      for (const room of this.joined.values()) room.leave();
      this.joined.clear();
      clearTimeout(this.catching);
      this.options.poll.stop();
    }
    listen(rooms) {
      this.wanted = [...new Set(rooms)];
      this.options.poll.listen(this.wanted);
      if (this.started) this.sync();
    }
    on(handler) {
      this.handlers.add(handler);
      return () => {
        this.handlers.delete(handler);
      };
    }
    poke() {
      if (this.state.get() !== "live") this.options.poll.poke();
    }
    typing(room, on2) {
      const joined = this.joined.get(room);
      if (!joined || this.state.get() !== "live" || joined.state !== "joined") return false;
      joined.volatile.emit("typing", { who: this.options.me, on: on2 });
      if (on2) this.saidTyping.set(room, Date.now());
      else this.saidTyping.delete(room);
      return true;
    }
    joinedBy(name, room) {
      const said = this.saidTyping.get(name);
      if (said === void 0 || Date.now() - said >= TYPING_FOR || room.state !== "joined") return;
      room.volatile.emit("typing", { who: this.options.me, on: true });
    }
    sync() {
      for (const [name, room] of this.joined) {
        if (!this.wanted.includes(name)) {
          room.leave();
          this.joined.delete(name);
          this.saidTyping.delete(name);
        }
      }
      for (const name of this.wanted) {
        if (this.joined.has(name)) continue;
        const room = this.options.rooms.join(cloudRoom(name));
        room.on("ls", (data2) => {
          var _a;
          for (const event of (_a = data2 == null ? void 0 : data2.events) != null ? _a : []) {
            this.deliver({ id: event.id, room: name, type: event.type, data: event.data });
          }
        });
        room.on("typing", (data2, meta) => {
          var _a, _b;
          if (!data2 || data2.who === this.options.me) return;
          this.deliver({ id: 0, room: name, type: "typing", data: { who: String((_b = (_a = data2.who) != null ? _a : meta == null ? void 0 : meta.from) != null ? _b : ""), on: !!data2.on, ...name === "team" ? {} : { conversation: Number(name.slice(1)) } } });
        });
        room.on("error", (error) => {
          if ((error == null ? void 0 : error.code) === "gap") this.catchUp();
        });
        room.on("joined", () => this.catchUp());
        room.on("join", () => this.joinedBy(name, room));
        this.joined.set(name, room);
      }
    }
    connected() {
      this.state.set("live");
      this.options.poll.stop();
      this.catchUp();
    }
    catchUp() {
      clearTimeout(this.catching);
      this.catching = setTimeout(() => this.options.poll.once(this.cursor), 250);
    }
    disconnected() {
      this.state.set("reconnecting");
      if (this.started) this.options.poll.start(this.cursor);
    }
    deliver(event) {
      if (event.id > 0) {
        if (this.seen.has(event.id)) return;
        this.seen.add(event.id);
        this.cursor = Math.max(this.cursor, event.id);
        if (this.seen.size > 2e3) this.seen.clear();
      }
      this.handlers.forEach((handler) => handler(event));
    }
  };

  // ── packages/chat/src/calls.ts
  var CALL_SCREEN_GLOBAL = "evoSupportCallScreen";
  async function loadCallScreen(src) {
    var _a;
    const own2 = window;
    if (!own2[CALL_SCREEN_GLOBAL]) {
      if (!src) return null;
      try {
        await loadScript(src);
      } catch {
        return null;
      }
    }
    return (_a = own2[CALL_SCREEN_GLOBAL]) != null ? _a : null;
  }
  var RING_FOR = 45e3;
  var IDLE_CALL = { phase: "idle", conversation: 0, kind: "audio", from: "team", peer: "", peerId: 0, drawn: false, camera: false, videoUsed: false, startedAt: 0, sharing: "", remoteScreen: false, remoteCamera: false, error: "" };
  var IDLE = IDLE_CALL;
  var nameOf4 = (info2) => {
    var _a;
    return String((_a = info2 == null ? void 0 : info2.name) != null ? _a : "");
  };
  function sharedOf(track) {
    var _a, _b;
    const surface = (_b = (_a = track.getSettings) == null ? void 0 : _a.call(track)) == null ? void 0 : _b.displaySurface;
    return surface === "browser" ? "tab" : surface === "window" ? "window" : "screen";
  }
  var SupportCalls = class {
    constructor(options) {
      this.options = options;
      this.view = new Store({ ...IDLE });
      this.sdk = null;
      this.loading = null;
      this.call = null;
      this.drawnCall = null;
      this.ringing = null;
      this.screen = null;
      this.quiet = false;
      this.waiting = null;
    }
    async request(conversation, kind, peer = "") {
      var _a;
      if (this.view.get().phase !== "idle" || !this.options.ring) return;
      const sdk = await this.ready();
      if (!sdk) return;
      this.view.set({ ...IDLE, phase: "calling", conversation, kind, from: "visitor", peer });
      let rings = RING_FOR;
      try {
        const answer = await this.options.ring(conversation, kind);
        if (answer == null ? void 0 : answer.for) rings = answer.for * 1e3;
      } catch (error) {
        this.view.set({ ...IDLE, error: String((_a = error == null ? void 0 : error.code) != null ? _a : "failed") });
        return;
      }
      this.waiting = setTimeout(() => {
        if (this.view.get().phase === "calling" && !this.call) {
          this.options.log(conversation, { state: "missed", kind, seconds: 0, from: "visitor" });
          this.view.set({ ...IDLE });
        }
      }, rings);
    }
    requestOver(conversation) {
      const view = this.view.get();
      if (view.phase !== "calling" || view.from !== "visitor" || this.call || this.ringing || view.conversation !== conversation) return;
      if (this.waiting) clearTimeout(this.waiting);
      this.view.set({ ...IDLE });
    }
    get devices() {
      var _a;
      return (_a = this.options.media) != null ? _a : typeof navigator !== "undefined" ? navigator.mediaDevices : void 0;
    }
    ready() {
      if (!this.loading) {
        this.loading = this.options.load().then((sdk) => {
          this.sdk = sdk;
          sdk == null ? void 0 : sdk.on("incoming", (incoming) => this.rang(incoming));
          return sdk;
        }).catch(() => null);
      }
      return this.loading;
    }
    async place(conversation, to, kind, from = "team", peer = "") {
      var _a;
      if (this.view.get().phase !== "idle") return;
      const sdk = await this.ready();
      if (!sdk) return;
      this.view.set({ ...IDLE, phase: "calling", conversation, kind, from, peer, peerId: to });
      try {
        this.follow(await sdk.start("evo-support:c" + conversation, { to, type: kind }), kind === "video");
      } catch (error) {
        this.view.set({ ...IDLE, error: String((_a = error == null ? void 0 : error.code) != null ? _a : "failed") });
      }
    }
    rang(incoming) {
      const conversation = this.options.conversationOf(incoming.call);
      if (!conversation) return;
      const view = this.view.get();
      if (view.phase === "calling" && !this.call && view.from === "visitor" && view.conversation === conversation) {
        if (this.waiting) clearTimeout(this.waiting);
        this.ringing = incoming;
        this.view.set((v3) => ({ ...v3, peer: nameOf4(incoming.info) || v3.peer, peerId: incoming.from }));
        void this.accept(view.kind === "video");
        return;
      }
      if (view.phase !== "idle") {
        void incoming.decline("busy");
        return;
      }
      this.ringing = incoming;
      this.view.set({ ...IDLE, phase: "incoming", conversation, kind: incoming.type, peer: nameOf4(incoming.info), peerId: incoming.from });
      incoming.on("over", () => {
        if (this.ringing === incoming && this.view.get().phase === "incoming") {
          this.ringing = null;
          this.view.set({ ...IDLE });
        }
      });
    }
    async accept(video) {
      const incoming = this.ringing;
      if (!incoming) return;
      this.ringing = null;
      this.view.set((v3) => ({ ...v3, phase: "calling" }));
      try {
        this.follow(await incoming.accept(), video);
      } catch {
        this.view.set({ ...IDLE });
      }
    }
    async decline() {
      const incoming = this.ringing;
      this.ringing = null;
      this.view.set({ ...IDLE });
      await (incoming == null ? void 0 : incoming.decline("declined"));
    }
    end() {
      const view = this.view.get();
      if (this.call) {
        this.call.end();
      } else if (this.ringing) {
        void this.decline();
      } else if (view.phase === "calling" && view.from === "visitor") {
        if (this.waiting) clearTimeout(this.waiting);
        this.options.log(view.conversation, { state: "cancelled", kind: view.kind, seconds: 0, from: "visitor" });
        this.view.set({ ...IDLE });
      }
    }
    screenCall() {
      return this.drawnCall;
    }
    attachScreen(handle) {
      this.screen = handle;
    }
    canShare() {
      var _a;
      return !!((_a = this.devices) == null ? void 0 : _a.getDisplayMedia);
    }
    async share() {
      if (!this.call || this.view.get().sharing || !this.screen) return false;
      try {
        await this.screen.share();
      } catch {
        return false;
      }
      return this.view.get().sharing !== "";
    }
    stopShare(quiet = false) {
      var _a;
      if (!this.view.get().sharing) return;
      this.quiet = quiet;
      void ((_a = this.screen) == null ? void 0 : _a.stopShare());
    }
    side() {
      return this.options.side;
    }
    sent(source, track) {
      if (source === "camera") {
        this.view.set((v3) => ({ ...v3, camera: !!track, videoUsed: v3.videoUsed || !!track }));
      } else if (source === "screen_share") {
        const view = this.view.get();
        if (track) {
          const what = sharedOf(track);
          if (view.sharing === what) return;
          this.view.set((v3) => ({ ...v3, sharing: what }));
          this.options.log(view.conversation, { state: "sharing", kind: view.kind, seconds: 0, from: this.side(), what });
        } else if (view.sharing) {
          this.view.set((v3) => ({ ...v3, sharing: "" }));
          if (!this.quiet && this.call) this.options.log(view.conversation, { state: "sharing_stopped", kind: view.kind, seconds: 0, from: this.side(), what: view.sharing });
          this.quiet = false;
        }
      }
    }
    screenOf(call, video) {
      const self = this;
      return {
        get id() {
          var _a;
          return (_a = call.id) != null ? _a : call.name;
        },
        name: call.name,
        type: video ? "video" : call.type,
        role: call.role,
        peer: call.peer,
        get state() {
          return call.state;
        },
        set state(state) {
          call.state = state;
        },
        get endReason() {
          return call.endReason;
        },
        set endReason(reason) {
          call.endReason = reason;
        },
        get remote() {
          return call.remote;
        },
        set remote(remote) {
          call.remote = remote;
        },
        on: (event, fn2) => call.on(event, fn2),
        off: (event, fn2) => {
          var _a;
          return (_a = call.off) == null ? void 0 : _a.call(call, event, fn2);
        },
        add: () => Promise.reject(Object.assign(new Error("not_supported"), { code: "not_supported" })),
        setTrack(source, track) {
          call.setTrack(source, track);
          self.sent(source, track);
        },
        end: () => call.end()
      };
    }
    follow(call, video) {
      this.call = call;
      this.drawnCall = this.screenOf(call, video);
      this.view.set((v3) => ({ ...v3, drawn: true }));
      let live = false;
      call.on("state", (state) => {
        if (state === "connected" && !live) {
          live = true;
          this.view.set((v3) => ({ ...v3, phase: "live", startedAt: Date.now() }));
          if (call.role === "caller") {
            const view = this.view.get();
            this.options.log(view.conversation, { state: "started", kind: video || view.camera ? "video" : "audio", seconds: 0, from: view.from });
          }
        }
      });
      call.on("remote", (remote) => {
        this.view.set((v3) => {
          var _a, _b;
          const remoteCamera = !!(remote.camera && ((_a = remote.media) == null ? void 0 : _a.camera) !== false);
          return { ...v3, remoteScreen: !!(remote.screen && ((_b = remote.media) == null ? void 0 : _b.screen_share) !== false), remoteCamera, videoUsed: v3.videoUsed || remoteCamera };
        });
      });
      call.on("ended", (reason) => this.ended(call, reason, live));
    }
    ended(call, reason, live) {
      const view = this.view.get();
      this.call = null;
      this.drawnCall = null;
      this.quiet = false;
      if (call.role === "caller") {
        let state = null;
        if (live) state = "ended";
        else if (reason === "rejected" || reason === "busy") state = "declined";
        else if (reason === "no_answer" || reason === "peer_lost") state = "missed";
        else if (reason === "cancelled" || reason === "hangup" || reason === "page_closed") state = "cancelled";
        if (state) {
          this.options.log(view.conversation, { state, kind: view.videoUsed ? "video" : "audio", seconds: live ? Math.round((Date.now() - view.startedAt) / 1e3) : 0, from: view.from });
        }
      }
      this.view.set({ ...IDLE });
    }
  };
  function conversationOfCall(name) {
    const match = /^evo-support:c(\d+)$/.exec(name);
    return match ? Number(match[1]) : 0;
  }
  async function loadCalls(script) {
    var _a, _b;
    const w4 = window;
    if (!script) return null;
    if (!w4.wordplusRealtimeCalls) {
      await loadScript(script);
    }
    const sdk = w4.wordplusRealtimeCalls;
    const own2 = ownRooms();
    return (_b = own2 ? sdk == null ? void 0 : sdk.calls(...own2) : (_a = sdk == null ? void 0 : sdk.page()) == null ? void 0 : _a.calls) != null ? _b : null;
  }

  // ── packages/chat/src/cobrowse/protocol.ts
  var PAGE_EVENT = "cobrowse_page";
  var GUIDE_EVENT = "cobrowse_guide";
  var SESSION_EVENT = "cobrowse";
  var NO_SESSION = { conversation: 0, state: "none", control: "none", member: 0, name: "", tab: "", since: 0, controlSince: 0, seen: 0, controlled: 0 };
  function randomId() {
    const bytes = new Uint8Array(9);
    if (typeof crypto !== "undefined" && crypto.getRandomValues) {
      crypto.getRandomValues(bytes);
    } else {
      for (let i3 = 0; i3 < bytes.length; i3++) bytes[i3] = Math.floor(Math.random() * 256);
    }
    return Array.from(bytes, (b2) => (b2 % 36).toString(36)).join("");
  }

  // ── packages/chat/src/cobrowse/mask.ts
  function validSelectors(list, doc = document) {
    const valid = [];
    for (const raw of list) {
      const selector = String(raw != null ? raw : "").trim();
      if (!selector) continue;
      try {
        doc.createDocumentFragment().querySelector(selector);
        valid.push(selector);
      } catch {
      }
    }
    return valid;
  }

  // ── packages/chat/src/cobrowse/link.ts
  var PIECE = 16 * 1024;
  var MOST_BUFFERED = 1024 * 1024;
  var LOW = 256 * 1024;
  var MOST_FRAME = 32 * 1024 * 1024;

  // ── packages/chat/src/kit-theme.ts
  var KIT_TOKEN_PREFIX = "--wps-";
  var PANEL_ACCENT = "#2563EB";
  function rgbOf(color) {
    const value = color.trim().toLowerCase();
    const hex = /^#([0-9a-f]{3}|[0-9a-f]{6})$/.exec(value);
    if (hex) {
      const digits = hex[1].length === 3 ? hex[1].replace(/./g, "$&$&") : hex[1];
      return [0, 2, 4].map((at) => parseInt(digits.slice(at, at + 2), 16));
    }
    const rgb = /^rgba?\(\s*(\d{1,3})[\s,]+(\d{1,3})[\s,]+(\d{1,3})\s*(?:[,/]\s*[\d.]+%?\s*)?\)$/.exec(value);
    if (rgb) {
      const parts = rgb.slice(1, 4).map(Number);
      return parts.every((part) => part <= 255) ? parts : null;
    }
    return null;
  }
  var triple = (rgb) => rgb.join(", ");
  function mix(rgb, toward, amount) {
    return rgb.map((part, i3) => Math.round(part + (toward[i3] - part) * amount));
  }
  var WHITE = [255, 255, 255];
  var BLACK = [0, 0, 0];
  var PANEL_LIGHT = { bg: "#FFFFFF", surface: "#F3F4F6", ink: "#111827", ink2: "#374151", soft: "#4B5563", muted: "#6B7280", line: "#E5E7EB", lineSoft: "#F3F4F6", online: "#22C55E", offline: "#9CA3AF" };
  var PANEL_DARK = { bg: "#111827", surface: "#1F2937", ink: "#F9FAFB", ink2: "#E5E7EB", soft: "#9CA3AF", muted: "#9CA3AF", line: "#374151", lineSoft: "#374151", online: "#22C55E", offline: "#9CA3AF" };
  var PANEL_SHAPES = {
    "messenger-font": "initial",
    "font-family-mono": "initial",
    "font-size-base": "14px",
    "font-size-x": "0.93",
    "font-size-name": "12px",
    "radius-bubble": "18px",
    "radius-date-pill": "0px",
    "shadow-card": "none",
    "density": "0.95",
    "bubble-max-width": "78%",
    "msg-actions-space": "0px",
    "tooltip-font": "initial"
  };
  var PANEL_PHONE = {
    "font-size-base": "15px",
    "font-size-name": "12.5px",
    "density": "1",
    "bubble-max-width": "80%"
  };
  var named2 = (tokens) => Object.fromEntries(Object.entries(tokens).map(([name, value]) => [KIT_TOKEN_PREFIX + name, value]));
  function colours(palette, accent, dark) {
    const c3 = (hex) => triple(rgbOf(hex));
    return {
      "color-accent": triple(accent),
      "color-accent-hover": triple(mix(accent, BLACK, 0.15)),
      "color-accent-subtle": triple(mix(accent, dark ? rgbOf(palette.bg) : WHITE, dark ? 0.8 : 0.9)),
      "color-text-on-accent": triple(WHITE),
      "color-bubble-self-bg": triple(accent),
      "color-bubble-self-text": triple(WHITE),
      "color-bubble-self-link": triple(WHITE),
      "color-bubble-self-seen": triple(WHITE),
      "color-bubble-self-nickname": c3(palette.soft),
      "color-bubble-other-bg": c3(palette.surface),
      "color-bubble-other-text": c3(palette.ink),
      "color-bubble-other-link": c3(palette.ink),
      "color-bubble-other-nickname": c3(palette.soft),
      "color-bg": c3(palette.bg),
      "color-bg-elevated": c3(dark ? palette.surface : palette.bg),
      "color-bg-hover": c3(palette.surface),
      "color-surface": c3(palette.bg),
      "color-chat-bg": c3(palette.bg),
      "color-composer-bg": c3(palette.bg),
      "color-text-primary": c3(palette.ink),
      "color-text-secondary": c3(palette.ink2),
      "color-text-tertiary": c3(palette.muted),
      "color-text-link": c3(palette.ink),
      "color-border": c3(palette.line),
      "color-border-subtle": c3(palette.lineSoft),
      "color-sticky-date-bg": c3(palette.bg),
      "color-sticky-date-text": c3(palette.muted),
      "tooltip-bg": c3(palette.ink),
      "tooltip-ink": c3(palette.bg),
      "color-online": c3(palette.online),
      "color-offline": c3(palette.offline)
    };
  }
  function panelTokens(look, scheme) {
    var _a;
    const accent = (_a = rgbOf(look.color)) != null ? _a : rgbOf(PANEL_ACCENT);
    const dark = scheme === "dark";
    return named2({ ...dark ? {} : PANEL_SHAPES, ...colours(dark ? PANEL_DARK : PANEL_LIGHT, accent, dark) });
  }
  var block = (selector, tokens) => selector + "{" + Object.entries(tokens).map(([name, value]) => name + ":" + value).join(";") + "}";
  var MESSENGER_TOKEN = { "tooltip-ink": "color-tooltip-text", "tooltip-bg": "color-tooltip-bg" };
  function messengerTokens(look) {
    var _a;
    const light = colours(PANEL_LIGHT, (_a = rgbOf(look.color)) != null ? _a : rgbOf(PANEL_ACCENT), false);
    const tokens = Object.fromEntries(Object.entries(light).map(([name, value]) => {
      var _a2;
      return [name, `var(--bm-${(_a2 = MESSENGER_TOKEN[name]) != null ? _a2 : name}, ${value})`];
    }));
    return named2({ ...tokens, "radius-date-pill": `var(--bm-radius-date-pill, ${PANEL_SHAPES["radius-date-pill"]})` });
  }
  function panelThemeCss(look) {
    return block(":host", panelTokens(look, "light")) + block(":host(.bsp-in-tab),:host(.bsp-tab)", messengerTokens(look)) + block(':host([data-scheme="dark"])', panelTokens(look, "dark")) + block(".bsp-panel.is-phone", named2(PANEL_PHONE));
  }
  var INBOX_ASSISTANT = named2({
    "color-bubble-self-bg": "var(--wps-color-accent-subtle)",
    "color-bubble-self-text": "var(--wps-color-text-primary)",
    "color-bubble-self-link": "var(--wps-color-text-primary)"
  });

  // ── packages/chat/src/kit-list.ts
  function kitWords() {
    const domain = "evo-support";
    return {
      translate: (text, context) => context ? _x2(text, context, domain) : __2(text, domain),
      translatePlural: (single, plural, count, context) => context ? _nx2(single, plural, count, context, domain) : _n2(single, plural, count, domain)
    };
  }
  function deliveryOf(message, readByOther) {
    if (message.state === "failed" || message.state === "queued" || message.state === "sending") return message.state;
    return message.id > 0 && message.id <= readByOther ? "seen" : "sent";
  }
  function stacksOf(items, sender) {
    const out = [];
    for (const item of items) {
      const line = item.kind === "event";
      const from = line ? "" : sender(item);
      const last = out[out.length - 1];
      if (last && !line && !last.line && last.from === from) last.items.push(item);
      else out.push({ line, from, items: [item] });
    }
    return out;
  }

  // ── packages/chat/src/reactions.ts
  var REACTIONS = [
    { key: "1f44d", emoji: "👍", label: _x2("Thumbs up", "A reaction", "evo-support") },
    { key: "2764", emoji: "❤️", label: _x2("Heart", "A reaction", "evo-support") },
    { key: "1f602", emoji: "😂", label: _x2("Laughing", "A reaction", "evo-support") },
    { key: "1f64f", emoji: "🙏", label: _x2("Thank you", "A reaction", "evo-support") }
  ];
  var REACTION_KEYS = REACTIONS.map((r3) => r3.key);
  function pickedReactions(reactions) {
    const order = (key) => {
      const at = REACTION_KEYS.indexOf(key);
      return at < 0 ? REACTION_KEYS.length : at;
    };
    return Object.entries(reactions != null ? reactions : {}).filter(([, who]) => who.length > 0).sort(([a3], [b2]) => order(a3) - order(b2));
  }
  var reactionName = (key) => {
    var _a, _b;
    return (_b = (_a = REACTIONS.find((r3) => r3.key === key)) == null ? void 0 : _a.label) != null ? _b : "";
  };
  function emojiOf(key) {
    const offered = REACTIONS.find((r3) => r3.key === key);
    if (offered) {
      return offered.emoji;
    }
    try {
      return key.split("-").map((hex) => String.fromCodePoint(parseInt(hex, 16))).join("");
    } catch {
      return "";
    }
  }
  function reactedWith(key, who, you) {
    switch (key) {
      case "1f44d":
        return you ? __2("You reacted with thumbs up", "evo-support") : sprintf3(
          _x2("%s reacted with a thumbs up", "A reaction, who", "evo-support"),
          who
        );
      case "2764":
        return you ? __2("You reacted with heart", "evo-support") : sprintf3(
          _x2("%s reacted with a heart", "A reaction, who", "evo-support"),
          who
        );
      case "1f602":
        return you ? __2("You reacted with laughing", "evo-support") : sprintf3(
          _x2("%s reacted with laughing", "A reaction, who", "evo-support"),
          who
        );
      case "1f64f":
        return you ? __2("You reacted with thank you", "evo-support") : sprintf3(
          _x2("%s reacted with a thank you", "A reaction, who", "evo-support"),
          who
        );
      default:
        return you ? sprintf3(
          _x2("You reacted with %s", "A reaction, its emoji", "evo-support"),
          emojiOf(key)
        ) : sprintf3(
          _x2("%1$s reacted with %2$s", "A reaction: who, its emoji", "evo-support"),
          who,
          emojiOf(key)
        );
    }
  }
  function reactionLabel(key, you, others, locale) {
    const named3 = others.filter(Boolean);
    if (you && named3.length === 0) return reactedWith(key, __2("You", "evo-support"), true);
    return reactedWith(key, namesOf([...you ? [__2("You", "evo-support")] : [], ...named3], locale), false);
  }

  // ── packages/chat/src/uploads.ts
  function kitFile(file) {
    return {
      id: String(file.id),
      url: file.url,
      name: file.name,
      type: file.mime,
      size: file.size,
      ...file.width && file.height ? { width: file.width, height: file.height } : {},
      ...file.thumb ? { thumb: file.thumb } : {}
    };
  }
  function siteFile(file) {
    return {
      id: Number(file.id) || 0,
      name: file.name,
      size: file.size,
      mime: file.type || "application/octet-stream",
      url: file.url,
      ...file.thumb ? { thumb: file.thumb } : {},
      ...file.width && file.height ? { width: file.width, height: file.height } : {}
    };
  }
  function fileHosts(files) {
    var _a;
    const hosts = new Set();
    for (const file of files) {
      for (const address of [file.url, (_a = file.thumb) != null ? _a : ""]) {
        try {
          const url = new URL(address);
          if (url.protocol === "https:" || url.protocol === "http:") hosts.add(url.host);
        } catch {
        }
      }
    }
    return [...hosts];
  }
  function fileUploader(options) {
    return async (file, progress, signal) => {
      var _a, _b, _c, _d;
      const why = (_b = (_a = options.refuse) == null ? void 0 : _a.call(options, file)) != null ? _b : "";
      if (why) {
        throw new Error(why);
      }
      const ready2 = options.prepare ? await options.prepare(file) : file;
      if (signal.aborted) {
        throw new DOMException("Stopped", "AbortError");
      }
      const form = new FormData();
      form.append("file", ready2, ready2.name || file.name || "file");
      for (const [name, value] of Object.entries((_d = (_c = options.fields) == null ? void 0 : _c.call(options)) != null ? _d : {})) {
        form.append(name, value);
      }
      try {
        const kept = (await options.api.upload(options.path(), form, { progress, signal })).file;
        return kitFile({ mime: ready2.type, size: ready2.size, ...kept, url: kept.url || URL.createObjectURL(ready2) });
      } catch (error) {
        if (error instanceof ApiError) {
          throw new Error(error.offline ? "" : error.message);
        }
        throw error;
      }
    };
  }

  // ── packages/chat/src/compose.ts
  function selectionOf(field) {
    var _a;
    const root = field.getRootNode();
    return (_a = "getSelection" in root && typeof root.getSelection === "function" ? root.getSelection() : null) != null ? _a : window.getSelection();
  }
  function insertText(field, text) {
    if (!text) return;
    if (typeof document.execCommand === "function" && document.execCommand("insertText", false, text)) return;
    const selection = selectionOf(field);
    const range = selection && selection.rangeCount > 0 && field.contains(selection.getRangeAt(0).startContainer) ? selection.getRangeAt(0) : null;
    const node = document.createTextNode(text);
    if (!range || !selection) {
      field.append(node);
    } else {
      range.deleteContents();
      range.insertNode(node);
      range.setStartAfter(node);
      range.collapse(true);
      selection.removeAllRanges();
      selection.addRange(range);
    }
    field.dispatchEvent(new Event("input", { bubbles: true }));
  }
  function fieldText(field) {
    var _a, _b;
    return ((_b = (_a = field.innerText) != null ? _a : field.textContent) != null ? _b : "").replace(/\n$/, "");
  }

  // ── packages/chat/src/sound.ts
  var audio;
  function ready() {
    try {
      audio != null ? audio : audio = new AudioContext();
      return audio.resume().then(() => audio, () => audio);
    } catch {
      return Promise.resolve(void 0);
    }
  }
  function unlockSound() {
    const unlock = () => {
      void ready();
      removeEventListener("pointerdown", unlock, true);
      removeEventListener("keydown", unlock, true);
    };
    addEventListener("pointerdown", unlock, true);
    addEventListener("keydown", unlock, true);
  }
  async function chime() {
    const sound = await ready();
    try {
      [880, 1318.5].forEach((frequency, i3) => {
        const at = sound.currentTime + i3 * 0.12;
        const tone = sound.createOscillator();
        const gain = sound.createGain();
        tone.frequency.value = frequency;
        gain.gain.setValueAtTime(0, at);
        gain.gain.linearRampToValueAtTime(0.18, at + 0.02);
        gain.gain.exponentialRampToValueAtTime(1e-3, at + 0.35);
        tone.connect(gain).connect(sound.destination);
        tone.start(at);
        tone.stop(at + 0.4);
      });
    } catch {
    }
  }

  // ── kit-styles, read from the page (made by the build)
  var kit_styles_default = ':host {\n  --wps-color-bg-elevated: 255, 255, 255;\n  --wps-color-bg-hover: 243, 244, 246;\n  --wps-color-surface: 255, 255, 255;\n  --wps-color-composer-bg: 255, 255, 255;\n  --wps-color-text-primary: 17, 24, 39;\n  --wps-color-text-secondary: 55, 65, 81;\n  --wps-color-text-tertiary: 107, 114, 128;\n  --wps-color-text-link: 17, 24, 39;\n  --wps-color-border: 229, 231, 235;\n  --wps-color-border-subtle: 243, 244, 246;\n  --wps-color-accent: 37, 99, 235;\n  --wps-color-accent-hover: 29, 78, 216;\n  --wps-color-accent-subtle: 241, 245, 249;\n  --wps-color-text-on-accent: 255, 255, 255;\n  --wps-color-success: 34, 197, 94;\n  --wps-color-warning: 245, 158, 11;\n  --wps-color-online: 61, 165, 18;\n  --wps-color-away: 245, 158, 11;\n  --wps-color-busy: 220, 53, 69;\n  --wps-color-offline: 156, 163, 175;\n  --wps-color-recording: 232, 65, 65;\n  --wps-color-bubble-self-bg: 37, 99, 235;\n  --wps-color-bubble-self-text: 255, 255, 255;\n  --wps-color-bubble-self-nickname: 55, 65, 81;\n  --wps-color-bubble-self-link: 255, 255, 255;\n  --wps-color-bubble-other-bg: 243, 244, 246;\n  --wps-color-bubble-other-text: 17, 24, 39;\n  --wps-color-bubble-other-nickname: 55, 65, 81;\n  --wps-color-bubble-other-link: 17, 24, 39;\n  --wps-color-bubble-self-seen: 255, 255, 255;\n  --wps-color-mention-bg: 219, 234, 254;\n  --wps-color-mention-text: 30, 64, 175;\n  --wps-color-sticky-date-bg: 17, 24, 39;\n  --wps-color-sticky-date-text: 255, 255, 255;\n  --wps-density: 1;\n  --wps-messenger-font: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", sans-serif;\n  --wps-font-family-mono: "SF Mono", Menlo, Consolas, monospace;\n  --wps-font-size-x: 1;\n  --wps-font-size-xs: calc(11px * var(--wps-font-size-x));\n  --wps-font-size-sm: calc(13px * var(--wps-font-size-x));\n  --wps-font-size-base: 15px;\n  --wps-font-size-md: calc(15px * var(--wps-font-size-x));\n  --wps-font-size-lg: calc(16px * var(--wps-font-size-x));\n  --wps-font-size-name: 12px;\n  --wps-line-height-normal: 1.45;\n  --wps-radius: 8px;\n  --wps-radius-xs: calc(var(--wps-radius) * 0.25);\n  --wps-radius-sm: calc(var(--wps-radius) * 0.5);\n  --wps-radius-md: var(--wps-radius);\n  --wps-radius-lg: calc(var(--wps-radius) * 1.5);\n  --wps-radius-pill: 999px;\n  --wps-radius-circle: 50%;\n  --wps-radius-bubble: 14px;\n  --wps-radius-avatar: var(--wps-radius-circle);\n  --wps-radius-button: var(--wps-radius-sm);\n  --wps-shadow-sm: none;\n  --wps-shadow-md: none;\n  --wps-shadow-card: none;\n  --wps-shadow-popover: none;\n  --wps-ease-out: cubic-bezier(0.0, 0.0, 0.2, 1);\n  --wps-z-tooltip: 2147483647;\n  --wps-msg-actions-space: 96px;\n  --wps-bubble-max-width: 70%;\n  --wps-radius-date-pill: 16px;\n}\n\n\n@media (prefers-color-scheme: dark) {\n  :host(:not([data-scheme="light"])) {\n    --wps-color-bg-elevated: 24, 33, 56;\n    --wps-color-bg-hover: 30, 41, 70;\n    --wps-color-text-primary: 241, 245, 249;\n    --wps-color-text-secondary: 203, 213, 225;\n    --wps-color-text-tertiary: 148, 163, 184;\n    --wps-color-text-link: 241, 245, 249;\n    --wps-color-border: 51, 65, 95;\n    --wps-color-border-subtle: 38, 50, 82;\n    --wps-color-accent-subtle: 19, 37, 77;\n    --wps-color-bubble-other-bg: 38, 50, 82;\n    --wps-color-bubble-other-text: 241, 245, 249;\n    --wps-color-bubble-other-nickname: 203, 213, 225;\n    --wps-color-bubble-other-link: 241, 245, 249;\n    --wps-color-bubble-self-bg: 37, 99, 235;\n    --wps-color-bubble-self-text: 255, 255, 255;\n    --wps-color-bubble-self-nickname: 203, 213, 225;\n    --wps-color-bubble-self-link: 255, 255, 255;\n    --wps-color-bubble-self-seen: 255, 255, 255;\n    --wps-color-mention-bg: 63, 72, 95;\n    --wps-color-mention-text: 255, 255, 255;\n    --wps-color-sticky-date-bg: 24, 33, 56;\n    --wps-color-sticky-date-text: 241, 245, 249;\n    --wps-shadow-card: none;\n    --wps-shadow-popover: none;\n    --wps-color-accent: 96, 165, 250;\n    --wps-color-accent-hover: 59, 130, 246;\n    --wps-color-text-on-accent: 17, 24, 39;\n    --wps-color-surface: 15, 23, 42;\n    --wps-color-composer-bg: 15, 23, 42;\n    --wps-color-online: 61, 165, 18;\n    --wps-color-away: 245, 158, 11;\n    --wps-color-busy: 220, 53, 69;\n    --wps-color-offline: 156, 163, 175;\n    --wps-color-recording: 232, 65, 65;\n  }\n}\n:host([data-scheme="dark"]) {\n  --wps-color-bg-elevated: 24, 33, 56;\n  --wps-color-bg-hover: 30, 41, 70;\n  --wps-color-text-primary: 241, 245, 249;\n  --wps-color-text-secondary: 203, 213, 225;\n  --wps-color-text-tertiary: 148, 163, 184;\n  --wps-color-text-link: 241, 245, 249;\n  --wps-color-border: 51, 65, 95;\n  --wps-color-border-subtle: 38, 50, 82;\n  --wps-color-accent-subtle: 19, 37, 77;\n  --wps-color-bubble-other-bg: 38, 50, 82;\n  --wps-color-bubble-other-text: 241, 245, 249;\n  --wps-color-bubble-other-nickname: 203, 213, 225;\n  --wps-color-bubble-other-link: 241, 245, 249;\n  --wps-color-bubble-self-bg: 37, 99, 235;\n  --wps-color-bubble-self-text: 255, 255, 255;\n  --wps-color-bubble-self-nickname: 203, 213, 225;\n  --wps-color-bubble-self-link: 255, 255, 255;\n  --wps-color-bubble-self-seen: 255, 255, 255;\n  --wps-color-mention-bg: 63, 72, 95;\n  --wps-color-mention-text: 255, 255, 255;\n  --wps-color-sticky-date-bg: 24, 33, 56;\n  --wps-color-sticky-date-text: 241, 245, 249;\n  --wps-shadow-card: none;\n  --wps-shadow-popover: none;\n  --wps-color-accent: 96, 165, 250;\n  --wps-color-accent-hover: 59, 130, 246;\n  --wps-color-text-on-accent: 17, 24, 39;\n  --wps-color-surface: 15, 23, 42;\n  --wps-color-composer-bg: 15, 23, 42;\n  --wps-color-online: 61, 165, 18;\n  --wps-color-away: 245, 158, 11;\n  --wps-color-busy: 220, 53, 69;\n  --wps-color-offline: 156, 163, 175;\n  --wps-color-recording: 232, 65, 65;\n}\n.wps-day-sep {\n  display: flex;\n  align-items: center;\n  justify-content: center;\n  position: sticky;\n  top: 0;\n  z-index: 2;\n  padding: 8px 0 4px;\n  pointer-events: none;\n}\n.wps-day-sep .wps-day-pill {\n  pointer-events: auto;\n}\n.wps-day-pill {\n  transition: opacity 0.25s ease;\n}\n.wps-day-pill {\n  font-size: 10.5px;\n  font-weight: 700;\n  line-height: var(--wps-line-height-normal);\n  letter-spacing: 0.04em;\n  text-transform: uppercase;\n  color: rgba(var(--wps-color-sticky-date-text), 1);\n  padding: 4px 12px;\n  background: rgba(var(--wps-color-sticky-date-bg), 0.82);\n  backdrop-filter: blur(8px);\n  border: 1px solid rgba(var(--wps-color-sticky-date-bg), 0.18);\n}\n.wps-day-pill:not(#\\9 ) {\n  border-radius: var(--wps-radius-date-pill);\n}\n.wps-day-pill {\n  box-shadow: var(--wps-shadow-card);\n  cursor: default;\n}\n.wps-system-row {\n  display: flex;\n  justify-content: center;\n  padding: 6px 0;\n}\n.wps-system-row__pill {\n  display: inline-flex;\n  align-items: center;\n  gap: 8px;\n  padding: 5px 12px;\n}\n.wps-system-row__pill:not(#\\9 ) {\n  border-radius: var(--wps-radius-pill);\n}\n.wps-system-row__pill {\n  background: rgba(var(--wps-color-bg-elevated), 1);\n  border: 1px solid rgba(var(--wps-color-border), 1);\n  color: rgba(var(--wps-color-text-tertiary), 1);\n  font-size: 12px;\n  font-weight: 500;\n  max-width: 88%;\n  line-height: 1.5;\n}\n.wps-system-row__pill > svg {\n  flex-shrink: 0;\n}\n.wps-system-row__text {\n  font-style: italic;\n  min-width: 0;\n  overflow-wrap: anywhere;\n  text-align: center;\n}\n.wps-msg-stack {\n  display: flex;\n  flex-direction: row;\n  gap: calc(6px + var(--wps-tail-size, 0px));\n  align-items: stretch;\n}\n.wps-msg-stack[data-blocked] {\n  opacity: 0.5;\n}\n.wps-msg-stack[data-side=right] {\n  flex-direction: row-reverse;\n}\n.wps-msg-stack__avatar {\n  flex: 0 0 auto;\n  position: relative;\n  z-index: 3;\n}\n.wps-msg-stack__avatar > a,\n.wps-msg-stack__avatar > .wps-avatar-wrap {\n  position: sticky;\n  top: -16px;\n}\n.wps-msg-stack__avatar > a {\n  display: block;\n  line-height: 0;\n  cursor: pointer;\n}\n.wps-msg-stack__bubbles {\n  display: flex;\n  flex-direction: column;\n  gap: 2px;\n  align-items: flex-start;\n  max-width: var(--wps-bubble-max-width);\n  min-width: 0;\n}\n.wps-msg-stack[data-side=left] .wps-msg-stack__bubbles {\n  margin-inline-end: var(--wps-msg-actions-space);\n}\n.wps-msg-stack[data-side=right] .wps-msg-stack__bubbles {\n  margin-inline-start: var(--wps-msg-actions-space);\n}\n.wps-msg-stack:has(.wps-call-event, .wps-location-bubble, .wps-outbox-banner) .wps-msg-stack__bubbles {\n  max-width: 100%;\n}\n.wps-msg-stack[data-side=right] .wps-msg-stack__bubbles {\n  align-items: flex-end;\n}\n.wps-msg-stack__info {\n  display: flex;\n  align-items: center;\n  gap: 6px;\n  padding: 0 4px;\n  margin-bottom: 2px;\n  font-size: var(--wps-font-size-name);\n  line-height: 1.3;\n  user-select: none;\n}\n.wps-msg-stack__info .wps-name {\n  display: inline-flex;\n  align-items: center;\n  gap: 3px;\n  font-weight: 600;\n  color: rgba(var(--wps-color-bubble-other-nickname), 1);\n}\n.wps-msg-stack__info .wps-name a {\n  color: inherit !important;\n  text-decoration: none;\n}\n.wps-msg-stack__info .wps-name a:hover {\n  color: rgba(var(--wps-color-text-primary), 1) !important;\n}\n.wps-msg-stack__info .wps-name svg {\n  width: 1em;\n  height: 1em;\n  display: block;\n}\n.wps-msg-stack[data-side=right] .wps-msg-stack__info {\n  justify-content: flex-end;\n}\n.wps-msg-stack[data-is-me="1"] .wps-msg-stack__info .wps-name {\n  color: rgba(var(--wps-color-bubble-self-nickname), 1);\n}\n.wps-msg-stack__time {\n  font-size: var(--wps-font-size-xs);\n  color: rgba(var(--wps-color-text-tertiary), 1);\n  user-select: none;\n}\n.wps-msg-body {\n  display: flex;\n  flex-direction: column;\n  max-width: 100%;\n  position: relative;\n  z-index: 0;\n}\n.wps-msg-body::after {\n  content: "";\n  position: absolute;\n  top: 0;\n  bottom: 0;\n  left: -100vw;\n  right: -100vw;\n  z-index: -1;\n}\n@media (pointer: coarse) {\n  .wps-msg-body {\n    -webkit-touch-callout: none;\n    -webkit-tap-highlight-color: transparent;\n  }\n  :root:not(.wps-pointer-mouse) .wps-msg-body {\n    user-select: none;\n    -webkit-user-select: none;\n  }\n  .wps-msg-body img {\n    -webkit-user-drag: none;\n  }\n}\n.wps-msg-main {\n  position: relative;\n  display: flex;\n  flex-direction: column;\n  max-width: 100%;\n}\n.wps-msg-bubble:not(#\\9 ) {\n  border-radius: var(--wps-radius-bubble);\n}\n.wps-msg-bubble {\n  background: rgba(var(--wps-color-bubble-other-bg), 1);\n  color: rgba(var(--wps-color-bubble-other-text), 1);\n  padding: calc(8px * var(--wps-density)) calc(14px * var(--wps-density));\n  font-size: var(--wps-font-size-base);\n  line-height: var(--wps-line-height-normal);\n  word-break: break-word;\n  position: relative;\n  display: flow-root;\n}\n.wps-msg-bubble__text {\n  position: relative;\n  display: flow-root;\n}\n.wps-msg-bubble__text h1, .wps-msg-bubble__text h2, .wps-msg-bubble__text h3, .wps-msg-bubble__text h4, .wps-msg-bubble__text h5, .wps-msg-bubble__text h6 {\n  margin: calc(10px * var(--wps-density)) 0 calc(4px * var(--wps-density)) !important;\n  padding: 0 !important;\n  border: 0 !important;\n  background: none !important;\n  color: inherit !important;\n  font-family: inherit !important;\n  font-weight: 600 !important;\n  line-height: 1.25 !important;\n  letter-spacing: normal !important;\n  text-transform: none !important;\n}\n.wps-msg-bubble__text h1 {\n  font-size: 1.35em !important;\n}\n.wps-msg-bubble__text h2 {\n  font-size: 1.25em !important;\n}\n.wps-msg-bubble__text h3 {\n  font-size: 1.15em !important;\n}\n.wps-msg-bubble__text h4, .wps-msg-bubble__text h5, .wps-msg-bubble__text h6 {\n  font-size: 1.05em !important;\n}\n.wps-msg-bubble__text p, .wps-msg-bubble__text ul, .wps-msg-bubble__text ol, .wps-msg-bubble__text blockquote, .wps-msg-bubble__text pre, .wps-msg-bubble__text table, .wps-msg-bubble__text figure {\n  margin-block: calc(6px * var(--wps-density)) !important;\n}\n.wps-msg-bubble__text ul, .wps-msg-bubble__text ol {\n  margin-inline: 0 !important;\n  padding-inline-start: calc(20px * var(--wps-density)) !important;\n  list-style-position: outside !important;\n}\n.wps-msg-bubble__text ul > li {\n  list-style-type: disc !important;\n}\n.wps-msg-bubble__text ol > li {\n  list-style-type: decimal !important;\n}\n.wps-msg-bubble__text li {\n  display: list-item !important;\n  margin-block: calc(2px * var(--wps-density)) !important;\n  padding: 0 !important;\n}\n.wps-msg-bubble__text li > p {\n  margin-block: 0 !important;\n}\n.wps-msg-bubble__text blockquote {\n  margin-inline: 0 !important;\n  padding-inline-start: calc(10px * var(--wps-density)) !important;\n  border-inline-start: 2px solid rgba(var(--wps-color-border), 1);\n}\n.wps-msg-bubble__text hr {\n  margin-block: calc(6px * var(--wps-density)) !important;\n  padding: 0 !important;\n  border: 0 !important;\n  border-block-start: 1px solid currentColor !important;\n  height: auto !important;\n  background: none !important;\n  opacity: 0.2;\n}\n.wps-msg-bubble__text pre {\n  display: block !important;\n  max-width: 100%;\n  overflow-x: auto;\n  padding: calc(8px * var(--wps-density)) calc(10px * var(--wps-density)) !important;\n  border: 1px solid rgba(var(--wps-color-border), 1) !important;\n}\n.wps-msg-bubble__text pre:not(#\\9 ) {\n  border-radius: var(--wps-radius-sm) !important;\n}\n.wps-msg-bubble__text pre {\n  background: rgba(var(--wps-color-text-primary), 0.04) !important;\n  color: inherit !important;\n  font-family: var(--wps-font-family-mono) !important;\n  font-size: 0.85em !important;\n  line-height: 1.5 !important;\n  white-space: pre !important;\n  word-break: normal !important;\n  overflow-wrap: normal !important;\n}\n.wps-msg-bubble__text pre code {\n  display: block !important;\n  margin: 0 !important;\n  padding: 0 !important;\n  border: 0 !important;\n  background: none !important;\n  color: inherit !important;\n  font: inherit !important;\n  white-space: inherit !important;\n  word-break: inherit !important;\n  overflow-wrap: inherit !important;\n}\n.wps-msg-bubble__text br:has(+ pre), .wps-msg-bubble__text br:has(+ br + pre), .wps-msg-bubble__text pre + br {\n  display: none;\n}\n.wps-msg-bubble__text :not(pre) > code {\n  margin: 0 !important;\n  padding: 0.1em 0.35em !important;\n}\n.wps-msg-bubble__text :not(pre) > code:not(#\\9 ) {\n  border-radius: var(--wps-radius-xs) !important;\n}\n.wps-msg-bubble__text :not(pre) > code {\n  background: rgba(var(--wps-color-text-primary), 0.07) !important;\n  font-family: var(--wps-font-family-mono) !important;\n  font-size: 0.88em !important;\n}\n.wps-msg-bubble__text > :first-child {\n  margin-block-start: 0 !important;\n}\n.wps-msg-bubble__text > :last-child {\n  margin-block-end: 0 !important;\n}\n.wps-msg-stack[data-is-me="1"] .wps-msg-body .wps-msg-bubble {\n  background: rgba(var(--wps-color-bubble-self-bg), 1);\n  color: rgba(var(--wps-color-bubble-self-text), 1);\n}\n.wps-msg-body[data-has-files="1"] .wps-msg-bubble:not(#\\9 ) {\n  border-radius: 0 0 var(--wps-radius-bubble) var(--wps-radius-bubble);\n}\n.wps-msg-body[data-content-kind=sticker] .wps-msg-bubble, .wps-msg-body[data-content-kind=gif] .wps-msg-bubble, .wps-msg-stack[data-side] .wps-msg-body[data-content-kind=sticker] .wps-msg-bubble, .wps-msg-stack[data-side] .wps-msg-body[data-content-kind=gif] .wps-msg-bubble {\n  background: transparent;\n  padding: 0;\n}\n.wps-msg-bubble a {\n  color: inherit !important;\n}\n.wps-msg-bubble__text:not(:has(> [data-variant=spacer])),\n.wps-msg-meta__time {\n  unicode-bidi: plaintext;\n}\n.wps-msg-bubble__text a:where(:not([class])) {\n  color: rgba(var(--wps-color-bubble-other-link), 1) !important;\n}\n:where(.wps-msg-stack[data-is-me="1"]) .wps-msg-bubble__text a:where(:not([class])) {\n  color: rgba(var(--wps-color-bubble-self-link), 1) !important;\n}\n:where(.wps-msg-stack:is([data-bubble=outline], [data-bubble=none])) .wps-msg-bubble__text a:where(:not([class])) {\n  color: rgba(var(--wps-color-text-link), 1) !important;\n}\n.wps-msg-bubble__text a:not(.url-wrap):not(.wps-mention-link) {\n  text-decoration: underline;\n}\n.wps-msg-bubble iframe {\n  max-width: 100%;\n  width: 100%;\n  border: 0;\n}\n.wps-msg-bubble iframe:not(#\\9 ) {\n  border-radius: var(--wps-radius-md);\n}\n.wps-msg-bubble iframe {\n  margin-top: 6px;\n  display: block;\n}\n.wps-msg-status[data-detailed="1"] {\n  cursor: pointer;\n}\n.wps-msg-meta {\n  display: inline-flex;\n  align-items: center;\n  gap: 4px;\n  line-height: 1;\n  font-size: 10.5px;\n  font-family: var(--wps-font-family-mono);\n  white-space: nowrap;\n  user-select: none;\n}\n.wps-msg-meta[data-variant=spacer] {\n  visibility: hidden;\n  margin-inline-start: 10px;\n}\n.wps-msg-meta[data-variant=overlay] {\n  position: absolute;\n  bottom: 0;\n  inset-inline-end: 0;\n}\n.wps-msg-meta {\n  --wps-meta-dim: 0.55;\n}\n.wps-msg-stack[data-is-me="1"] .wps-msg-body .wps-msg-meta {\n  --wps-meta-dim: 0.75;\n}\n.wps-msg-meta[data-variant=below] {\n  float: none;\n  display: flex;\n  align-items: center;\n  justify-content: flex-end;\n  width: 100%;\n  height: auto;\n  margin: 3px 0 0;\n  color: rgba(var(--wps-color-text-tertiary), 1);\n  --wps-meta-dim: 1;\n}\n.wps-msg-meta[data-variant=row] {\n  margin-inline-start: auto;\n  padding-inline-start: 6px;\n  flex: 0 0 auto;\n}\n.wps-msg-body > .wps-reactions .wps-msg-meta[data-variant=row] {\n  color: rgba(var(--wps-color-text-tertiary), 1);\n  --wps-meta-dim: 1;\n}\n.wps-msg-meta__edited, .wps-msg-meta__pinned {\n  display: inline-flex;\n  align-items: center;\n  opacity: var(--wps-meta-dim);\n}\n.wps-msg-meta__time {\n  cursor: default;\n  opacity: var(--wps-meta-dim);\n}\n.wps-msg-meta__status {\n  display: inline-flex;\n  align-items: center;\n  justify-content: center;\n  flex: 0 0 auto;\n  width: 12px;\n  height: 12px;\n  margin-inline-start: 1px;\n  opacity: var(--wps-meta-dim);\n}\n.wps-msg-meta[data-variant=overlay] .wps-status-read, .wps-msg-meta[data-variant=row] .wps-status-read {\n  color: rgba(var(--wps-color-bubble-self-seen), 1);\n}\n.wps-msg-body > .wps-reactions .wps-msg-meta[data-variant=row] .wps-status-read {\n  color: rgba(var(--wps-color-accent), 1);\n}\n.wps-msg-meta__status:has(.wps-status-read) {\n  opacity: 1;\n}\n.wps-status-spinner {\n  display: inline-block;\n  box-sizing: border-box;\n  width: 12px;\n  height: 12px;\n  border: 1.4px solid currentColor;\n}\n.wps-status-spinner:not(#\\9 ) {\n  border-radius: 50%;\n}\n.wps-status-spinner {\n  border-top-color: transparent;\n  animation: wps-spin 0.9s linear infinite;\n}\n.wps-status-read {\n  color: rgba(var(--wps-color-accent), 1);\n}\n.wps-typing-pinned {\n  position: absolute;\n  bottom: calc(3px * var(--wps-density));\n  inset-inline-start: calc(12px * var(--wps-density));\n  z-index: 2;\n  pointer-events: none;\n  display: flex;\n  align-items: center;\n  gap: 5px;\n  animation: wps-fade-up 0.15s ease-out both;\n}\n.wps-typing-pinned__bubble {\n  padding: calc(3px * var(--wps-density)) calc(8px * var(--wps-density));\n}\n.wps-typing-pinned__bubble:not(#\\9 ) {\n  border-radius: var(--wps-radius-bubble);\n}\n.wps-typing-pinned__bubble {\n  background: rgba(var(--wps-color-bubble-other-bg), 1);\n  color: rgba(var(--wps-color-text-secondary), 1);\n  display: inline-flex;\n  align-items: center;\n  gap: 6px;\n  line-height: 1.3;\n}\n.wps-typing-pinned__status {\n  font-size: 12.5px;\n  color: rgba(var(--wps-color-text-tertiary), 1);\n}\n.wps-empty-thread {\n  flex: 1;\n  display: flex;\n  flex-direction: column;\n  align-items: center;\n  justify-content: center;\n  gap: 14px;\n  padding: 32px 24px;\n  min-height: 200px;\n}\n.wps-empty-thread__disc {\n  width: 72px;\n  height: 72px;\n}\n.wps-empty-thread__disc:not(#\\9 ) {\n  border-radius: 999px;\n}\n.wps-empty-thread__disc {\n  display: grid;\n  place-items: center;\n  background: linear-gradient(145deg, rgba(var(--wps-color-accent), 0.18), rgba(var(--wps-color-accent), 0.06));\n  color: rgba(var(--wps-color-accent), 1);\n}\n.wps-empty-thread__text {\n  text-align: center;\n  max-width: 360px;\n}\n.wps-empty-thread__title {\n  font-size: var(--wps-font-size-lg);\n  font-weight: 700;\n  color: rgba(var(--wps-color-text-primary), 1);\n  letter-spacing: -0.015em;\n}\n.wps-empty-thread__sub {\n  margin-top: 4px;\n  font-size: var(--wps-font-size-sm);\n  color: rgba(var(--wps-color-text-tertiary), 1);\n  line-height: 1.5;\n}\n.wps-action-card {\n  --wps-action-tone: var(--wps-color-warning);\n  align-self: stretch;\n  display: flex;\n  flex-direction: column;\n  gap: 8px;\n  max-width: 100%;\n  padding: 12px 14px;\n  color: rgba(var(--wps-color-text-primary), 1);\n  background: rgba(var(--wps-color-bg-elevated), 1);\n  border: 1px solid rgba(var(--wps-color-border), 1);\n  border-radius: 14px;\n  box-shadow: 0 1px 3px rgba(17, 24, 39, 0.06);\n}\n.wps-action-card.is-done {\n  --wps-action-tone: var(--wps-color-success);\n}\n.wps-action-card__head {\n  display: flex;\n  align-items: center;\n  gap: 10px;\n}\n.wps-action-card__icon {\n  flex: none;\n  display: inline-flex;\n  align-items: center;\n  justify-content: center;\n  width: 32px;\n  height: 32px;\n  color: color-mix(in srgb, rgb(var(--wps-action-tone)) 60%, rgb(var(--wps-color-text-primary)));\n  background: rgba(var(--wps-action-tone), 0.16);\n  border-radius: 10px;\n}\n.wps-action-card__title {\n  flex: 1;\n  min-width: 0;\n  display: flex;\n  flex-direction: column;\n  gap: 1px;\n  font-size: 13px;\n  color: rgba(var(--wps-color-text-secondary), 1);\n  overflow-wrap: anywhere;\n}\n.wps-action-card__title strong {\n  font-size: 15px;\n  color: rgba(var(--wps-color-text-primary), 1);\n}\n.wps-action-card__state {\n  display: inline-flex;\n  align-items: center;\n  gap: 6px;\n  font-size: 13px;\n  font-weight: 600;\n  color: color-mix(in srgb, rgb(var(--wps-action-tone)) 60%, rgb(var(--wps-color-text-primary)));\n}\n.wps-action-card__pulse {\n  width: 8px;\n  height: 8px;\n  background: currentColor;\n  border-radius: 50%;\n  animation: wps-action-card-pulse 1.6s ease-in-out infinite;\n}\n.wps-action-card__line {\n  font-size: 13px;\n  color: rgba(var(--wps-color-text-secondary), 1);\n}\n.wps-action-card__body {\n  display: flex;\n  flex-direction: column;\n  gap: 10px;\n}\n.wps-action-card__actions {\n  display: flex;\n  flex-wrap: wrap;\n  align-items: center;\n  gap: 8px;\n}\n@keyframes wps-action-card-pulse {\n  50% {\n    opacity: 0.35;\n  }\n}\n@media (prefers-reduced-motion: reduce) {\n  .wps-action-card__pulse {\n    animation: none;\n  }\n}\n.wps-reactions {\n  display: flex;\n  flex-wrap: wrap;\n  align-items: center;\n  gap: 4px;\n  margin-top: 4px;\n}\n.wps-reaction-pill {\n  height: 24px;\n  padding: 0 7px;\n  border: 1px solid rgba(var(--wps-color-border-subtle), 1);\n  background: rgba(var(--wps-color-bg-elevated), 1);\n  color: rgba(var(--wps-color-text-secondary), 1);\n}\n.wps-reaction-pill:not(#\\9 ) {\n  border-radius: var(--wps-radius-pill);\n}\n.wps-reaction-pill {\n  font-size: 11.5px;\n  font-weight: 600;\n  font-family: inherit;\n  cursor: pointer;\n  display: inline-flex;\n  align-items: center;\n  gap: 5px;\n  line-height: 1;\n  transition: background 0.12s ease, transform 0.12s ease;\n}\n.wps-reaction-pill:hover {\n  background: rgba(var(--wps-color-bg-hover), 1);\n}\n.wps-reaction-pill:active {\n  transform: scale(0.94);\n}\n.wps-reaction-pill[data-static="1"] {\n  cursor: default;\n}\n.wps-reaction-pill[data-static="1"]:active {\n  transform: none;\n}\n.wps-reaction-pill[data-reacted-by-me="1"] {\n  border-color: rgba(var(--wps-color-accent), 1);\n  background: rgba(var(--wps-color-accent-subtle), 1);\n  color: rgba(var(--wps-color-accent-hover), 1);\n}\n.wps-reaction-pill[data-reacted-by-me="1"]:hover {\n  background: rgba(var(--wps-color-accent-subtle), 1);\n}\n.wps-reaction-pill__emoji {\n  display: inline-flex;\n  align-items: center;\n  line-height: 1;\n}\n.wps-reaction-pill__count {\n  margin-inline-end: 2px;\n  font-family: var(--wps-font-family-mono);\n  font-variant-numeric: tabular-nums;\n}\n.wps-msg-bubble .wps-reactions {\n  margin-top: 6px;\n}\n.wps-msg-bubble .wps-reaction-pill {\n  border: 0;\n  background: rgba(var(--wps-color-accent), 0.1);\n  color: rgba(var(--wps-color-accent-hover), 1);\n}\n.wps-msg-bubble .wps-reaction-pill:hover {\n  background: rgba(var(--wps-color-accent), 0.18);\n}\n.wps-msg-bubble .wps-reaction-pill[data-reacted-by-me="1"] {\n  background: rgba(var(--wps-color-accent), 1);\n  color: rgba(var(--wps-color-bubble-self-text), 1);\n}\n.wps-msg-bubble .wps-reaction-pill[data-reacted-by-me="1"]:hover {\n  background: rgba(var(--wps-color-accent-hover), 1);\n}\n.wps-msg-stack[data-bubble=filled][data-is-me="1"] .wps-msg-body .wps-msg-bubble .wps-reaction-pill {\n  background: rgba(var(--wps-color-bubble-self-text), 0.2);\n  color: rgba(var(--wps-color-bubble-self-text), 1);\n}\n.wps-msg-stack[data-bubble=filled][data-is-me="1"] .wps-msg-body .wps-msg-bubble .wps-reaction-pill:hover {\n  background: rgba(var(--wps-color-bubble-self-text), 0.3);\n}\n.wps-msg-stack[data-bubble=filled][data-is-me="1"] .wps-msg-body .wps-msg-bubble .wps-reaction-pill[data-reacted-by-me="1"] {\n  background: rgba(var(--wps-color-bubble-self-text), 1);\n  color: rgba(var(--wps-color-accent), 1);\n}\n.wps-msg-stack[data-bubble=filled][data-is-me="1"] .wps-msg-body .wps-msg-bubble .wps-reaction-pill[data-reacted-by-me="1"]:hover {\n  background: rgba(var(--wps-color-bubble-self-text), 0.9);\n}\n.wps-reaction-trigger {\n  position: absolute;\n  bottom: -8px;\n  inset-inline-end: -8px;\n  z-index: 2;\n  width: 26px;\n  height: 26px;\n  padding: 0;\n  display: grid;\n  place-items: center;\n  border: 1px solid rgba(var(--wps-color-border-subtle), 1);\n  background: rgba(var(--wps-color-bg-elevated), 1);\n}\n.wps-reaction-trigger:not(#\\9 ) {\n  border-radius: var(--wps-radius-circle);\n}\n.wps-reaction-trigger {\n  box-shadow: var(--wps-shadow-sm);\n  cursor: pointer;\n  line-height: 0;\n  opacity: 0;\n  transform: scale(0.85);\n  transition: opacity 0.18s cubic-bezier(0.2, 0, 0, 1), transform 0.18s cubic-bezier(0.2, 0, 0, 1), box-shadow 0.18s ease;\n}\n.wps-msg-body:hover .wps-reaction-trigger,\n.wps-msg-body[data-actions] .wps-reaction-trigger,\n.wps-reaction-trigger:focus-visible {\n  opacity: 1;\n  transform: scale(1);\n}\n@starting-style {\n  .wps-msg-body:hover .wps-reaction-trigger,\n  .wps-msg-body[data-actions] .wps-reaction-trigger,\n  .wps-reaction-trigger:focus-visible {\n    opacity: 0;\n    transform: scale(0.85);\n  }\n}\n.wps-reaction-trigger:hover {\n  opacity: 1;\n  transform: scale(1.08);\n  box-shadow: var(--wps-shadow-md);\n}\n.wps-reaction-trigger.wps-hidden {\n  opacity: 0 !important;\n  pointer-events: none;\n}\n.wps-reaction-strip-anchor {\n  position: fixed;\n  z-index: var(--wps-z-tooltip);\n}\n.wps-reaction-strip {\n  display: grid;\n  grid-template-columns: repeat(var(--columns, 1), 1fr);\n  gap: 2px;\n  padding: 5px;\n  background: rgba(var(--wps-color-bg-elevated), 1);\n  border: 1px solid rgba(var(--wps-color-border-subtle), 1);\n}\n.wps-reaction-strip:not(#\\9 ) {\n  border-radius: var(--wps-radius-lg);\n}\n.wps-reaction-strip {\n  box-shadow: var(--wps-shadow-popover);\n  transform-origin: bottom right;\n  opacity: 0;\n  transform: scale(0.85);\n  transition: opacity 0.12s cubic-bezier(0.2, 0, 0, 1), transform 0.12s cubic-bezier(0.2, 0, 0, 1);\n}\n.wps-reaction-strip-anchor[data-open="1"] .wps-reaction-strip {\n  opacity: 1;\n  transform: scale(1);\n  transition-duration: 0.18s;\n}\n.wps-reaction-strip-anchor[data-columns="1"] .wps-reaction-strip:not(#\\9 ) {\n  border-radius: var(--wps-radius-pill);\n}\n.wps-reaction-strip__item {\n  width: 32px;\n  height: 32px;\n  padding: 0;\n  border: 0;\n  display: grid;\n  place-items: center;\n  background: transparent;\n}\n.wps-reaction-strip__item:not(#\\9 ) {\n  border-radius: var(--wps-radius-circle);\n}\n.wps-reaction-strip__item {\n  cursor: pointer;\n  line-height: 0;\n  transition: background 0.15s cubic-bezier(0.2, 0, 0, 1);\n}\n.wps-reaction-strip__item:hover {\n  background: rgba(var(--wps-color-bg-hover), 1);\n}\n.wps-reaction-strip__item[data-mine="1"] {\n  background: rgba(var(--wps-color-accent-subtle), 1);\n  box-shadow: inset 0 0 0 1.5px rgba(var(--wps-color-accent), 1);\n}\n.wps-icon-btn.wps-composer__format[data-active] {\n  color: rgba(var(--wps-color-accent), 1);\n}\n.wps-composer {\n  flex: 0 0 auto;\n  background: rgba(var(--wps-color-composer-bg), 1);\n  border-top: 1px solid rgba(var(--wps-color-border), 1);\n  padding: 8px 12px;\n  display: flex;\n  flex-direction: column;\n  gap: 8px;\n  position: relative;\n}\n.wps-composer__row {\n  display: flex;\n  align-items: center;\n  gap: 4px;\n  padding: 0;\n  background: transparent;\n  border: 0;\n}\n.wps-composer__row:not(#\\9 ) {\n  border-radius: 0;\n}\n.wps-composer__attach-wrap {\n  position: relative;\n  flex: 0 0 auto;\n}\n.wps-composer__attach-wrap:has(.wps-composer__attach-badge) > * > button, .wps-composer__attach-wrap:has(.wps-composer__attach-badge) > * > .wps-btn {\n  color: rgba(var(--wps-color-accent), 1);\n}\n.wps-composer__attach-badge {\n  position: absolute;\n  top: -2px;\n  inset-inline-end: -2px;\n  min-width: 14px;\n  height: 14px;\n  padding: 0 4px;\n  box-sizing: border-box;\n}\n.wps-composer__attach-badge:not(#\\9 ) {\n  border-radius: var(--wps-radius-pill, 999px);\n}\n.wps-composer__attach-badge {\n  background: rgba(var(--wps-color-accent), 1);\n  color: rgba(var(--wps-color-text-on-accent), 1);\n  font-size: 9px;\n  font-weight: 700;\n  line-height: 14px;\n  text-align: center;\n  pointer-events: none;\n}\n@keyframes wps-spin {\n  to {\n    transform: rotate(360deg);\n  }\n}\n.wps-icon-spin svg {\n  animation: wps-spin 0.9s linear infinite;\n  transform-origin: 50% 50%;\n}\n.wps-composer__editor {\n  flex: 1;\n  min-width: 0;\n}\n.wps-composer .wps-editor-content {\n  outline: none !important;\n  border: 0;\n  margin: 0;\n  padding: 1px 4px;\n  min-height: 22px;\n  max-height: 160px;\n  overflow-y: auto;\n  overflow-x: hidden;\n  white-space: pre-wrap;\n  overflow-wrap: anywhere;\n  color: rgba(var(--wps-color-text-primary), 1);\n  font-size: var(--wps-font-size-base);\n  line-height: 1.4;\n  font-family: var(--wps-messenger-font, inherit);\n  cursor: text;\n}\n.wps-composer .wps-editor-content:empty::before {\n  content: attr(placeholder);\n  color: rgba(var(--wps-color-text-tertiary), 1);\n  white-space: nowrap;\n  overflow: hidden;\n  overflow: clip;\n  text-overflow: ellipsis;\n  pointer-events: none;\n  display: block;\n  max-width: 100%;\n}\n.wps-composer .wps-editor-content ul:not(#\\9 ), .wps-composer .wps-editor-content ol:not(#\\9 ) {\n  margin: 2px 0 !important;\n  padding: 0 !important;\n  padding-inline-start: 22px !important;\n  list-style-position: outside !important;\n}\n.wps-composer .wps-editor-content ul:not(#\\9 ) > li {\n  list-style-type: disc !important;\n}\n.wps-composer .wps-editor-content ol:not(#\\9 ) > li {\n  list-style-type: decimal !important;\n}\n.wps-composer .wps-editor-content li:not(#\\9 ) {\n  display: list-item !important;\n  margin: 0 !important;\n  padding: 0 !important;\n}\n.wps-composer .wps-editor-content h1:not(#\\9 ), .wps-composer .wps-editor-content h2:not(#\\9 ), .wps-composer .wps-editor-content h3:not(#\\9 ), .wps-composer .wps-editor-content h4:not(#\\9 ), .wps-composer .wps-editor-content h5:not(#\\9 ), .wps-composer .wps-editor-content h6:not(#\\9 ) {\n  margin: 2px 0 !important;\n  padding: 0 !important;\n  border: 0 !important;\n  color: inherit !important;\n  font-family: inherit !important;\n  font-weight: 600 !important;\n  line-height: 1.25 !important;\n  letter-spacing: normal !important;\n  text-transform: none !important;\n}\n.wps-composer .wps-editor-content h1:not(#\\9 ) {\n  font-size: 1.35em !important;\n}\n.wps-composer .wps-editor-content h2:not(#\\9 ) {\n  font-size: 1.25em !important;\n}\n.wps-composer .wps-editor-content h3:not(#\\9 ) {\n  font-size: 1.15em !important;\n}\n.wps-composer .wps-editor-content h4:not(#\\9 ), .wps-composer .wps-editor-content h5:not(#\\9 ), .wps-composer .wps-editor-content h6:not(#\\9 ) {\n  font-size: 1.05em !important;\n}\n.wps-composer .wps-editor-content a:not(#\\9 ) {\n  color: rgba(var(--wps-color-text-link), 1) !important;\n  text-decoration: underline !important;\n  cursor: text;\n}\n.wps-composer .wps-inline-mention {\n  display: inline-flex;\n  align-items: baseline;\n  padding: 0 4px;\n  margin: 0 1px;\n  vertical-align: baseline;\n}\n.wps-composer .wps-inline-mention:not(#\\9 ) {\n  border-radius: var(--wps-radius-xs);\n}\n.wps-composer .wps-inline-mention {\n  background: rgba(var(--wps-color-mention-bg), 1);\n  color: rgba(var(--wps-color-mention-text), 1);\n  font-weight: 500;\n  white-space: nowrap;\n}\n.wps-composer .wps-inline-mention > img.avatar {\n  align-self: center;\n  width: 16px;\n  height: 16px;\n  margin-inline-end: 4px;\n}\n.wps-composer .wps-inline-mention > img.avatar:not(#\\9 ) {\n  border-radius: var(--wps-radius-circle);\n}\n.wps-composer .wps-inline-mention > img.avatar {\n  object-fit: cover;\n}\n.wps-composer__counter {\n  align-self: center;\n  font-family: var(--wps-font-family-mono);\n  font-size: 10.5px;\n  color: rgba(var(--wps-color-text-tertiary), 1);\n  font-variant-numeric: tabular-nums;\n  flex: 0 0 auto;\n}\n.wps-composer__counter[data-warn="1"] {\n  color: rgba(var(--wps-color-recording), 1);\n}\n.wps-icon-btn.wps-composer__send--over {\n  opacity: 0.5;\n  cursor: not-allowed;\n}\n.wps-composer__points {\n  display: inline-flex;\n  align-items: center;\n}\n.wps-composer {\n  --wps-color-typing: var(--wps-color-text-tertiary);\n}\n.wps-icon-btn {\n  border: 0;\n  padding: 8px;\n  background: transparent;\n  color: rgba(var(--wps-color-text-secondary), 1);\n}\n.wps-icon-btn:not(#\\9 ) {\n  border-radius: var(--wps-radius-button);\n}\n.wps-icon-btn {\n  cursor: pointer;\n  display: inline-grid;\n  place-items: center;\n  line-height: 0;\n  position: relative;\n  transition: background 0.12s ease, filter 0.12s ease;\n}\n.wps-icon-btn[data-emphasis=none]:not(:disabled):not([aria-disabled=true]):hover {\n  background: rgba(var(--wps-color-bg-hover), 1);\n  color: rgba(var(--wps-color-text-primary), 1);\n}\n.wps-icon-btn[data-emphasis=accent] {\n  background: rgba(var(--wps-color-accent), 1);\n  color: rgba(var(--wps-color-text-on-accent), 1);\n}\n.wps-icon-btn[data-emphasis=danger] {\n  background: rgba(var(--wps-color-recording), 1);\n  color: rgb(255, 255, 255);\n}\n.wps-icon-btn:disabled, .wps-icon-btn[aria-disabled=true] {\n  cursor: not-allowed;\n  opacity: 0.5;\n}\na.wps-icon-btn:not(#\\9 ) {\n  color: rgba(var(--wps-color-text-secondary), 1);\n  text-decoration: none;\n}\na.wps-icon-btn:not(#\\9 )[data-emphasis=none]:not([aria-disabled=true]):hover {\n  color: rgba(var(--wps-color-text-primary), 1);\n}\na.wps-icon-btn:not(#\\9 )[data-emphasis=accent] {\n  color: rgba(var(--wps-color-text-on-accent), 1);\n}\na.wps-icon-btn:not(#\\9 )[data-emphasis=danger] {\n  color: rgb(255, 255, 255);\n}\n.wps-attachments-input:not(#\\9 ) {\n  position: absolute;\n  width: 1px;\n  height: 1px;\n  min-width: 0;\n  min-height: 0;\n  max-width: 1px;\n  max-height: 1px;\n  margin: 0;\n  padding: 0;\n  overflow: hidden;\n  opacity: 0;\n  pointer-events: none;\n  border: 0;\n  background: none;\n  box-shadow: none;\n  float: none;\n}\n.wps-staged-files {\n  display: flex;\n  flex-wrap: nowrap;\n  gap: 8px;\n  overflow-x: auto;\n  overflow-y: hidden;\n  padding: 6px 10px 2px;\n  margin: 0;\n  scrollbar-width: thin;\n}\n.wps-staged-files::-webkit-scrollbar {\n  height: 6px;\n}\n.wps-staged-files::-webkit-scrollbar-thumb {\n  background: rgba(var(--wps-color-border), 1);\n  border-radius: 999px;\n}\n.wps-staged-chip {\n  --wps-chip-accent: 110, 138, 240;\n  --wps-chip-bg: var(--wps-color-bg-elevated);\n  --wps-chip-border: var(--wps-color-border);\n  position: relative;\n  display: flex;\n  align-items: center;\n  gap: 10px;\n  padding: 8px 28px 8px 8px;\n  background: rgba(var(--wps-chip-bg), 1);\n  border: 1px solid rgba(var(--wps-chip-border), 1);\n}\n.wps-staged-chip:not(#\\9 ) {\n  border-radius: var(--wps-radius-md);\n}\n.wps-staged-chip {\n  width: 220px;\n  flex: 0 0 auto;\n  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);\n  overflow: hidden;\n}\n.wps-staged-chip[data-kind=image] {\n  --wps-chip-accent: 64, 159, 84;\n}\n.wps-staged-chip[data-kind=video] {\n  --wps-chip-accent: 175, 95, 255;\n}\n.wps-staged-chip[data-kind=audio] {\n  --wps-chip-accent: 232, 99, 99;\n}\n.wps-staged-chip[data-kind=pdf] {\n  --wps-chip-accent: 232, 99, 99;\n}\n.wps-staged-chip[data-kind=doc] {\n  --wps-chip-accent: 50, 132, 255;\n}\n.wps-staged-chip[data-kind=code] {\n  --wps-chip-accent: 110, 138, 240;\n}\n.wps-staged-chip[data-kind=archive] {\n  --wps-chip-accent: 230, 158, 60;\n}\n.wps-staged-chip[data-status=error] {\n  border-color: rgba(var(--wps-color-recording), 0.8);\n  background: rgba(var(--wps-color-recording), 0.06);\n}\n.wps-staged-chip[data-status=done] {\n  border-color: rgba(var(--wps-chip-accent), 0.6);\n}\n.wps-staged-chip__badge {\n  flex: 0 0 auto;\n  display: inline-grid;\n  place-items: center;\n  width: 36px;\n  height: 36px;\n}\n.wps-staged-chip__badge:not(#\\9 ) {\n  border-radius: var(--wps-radius-sm);\n}\n.wps-staged-chip__badge {\n  background: rgba(var(--wps-chip-accent), 1);\n  color: #fff;\n  font-size: 10.5px;\n  font-weight: 700;\n  letter-spacing: 0.04em;\n  text-transform: uppercase;\n  font-family: var(--wps-font-family-mono);\n  line-height: 1;\n  padding: 0 4px;\n}\n.wps-staged-chip__badge--thumb {\n  padding: 0;\n  overflow: hidden;\n  background: rgba(var(--wps-color-bg-elevated), 1);\n  position: relative;\n  cursor: zoom-in;\n}\n.wps-staged-chip__badge--thumb img:not(#\\9 ) {\n  width: 100%;\n  height: 100%;\n  object-fit: cover;\n  display: block;\n}\n.wps-staged-chip__badge--thumb img {\n  transition: transform 0.14s var(--wps-ease-out, ease-out);\n}\n.wps-staged-chip__badge--thumb:hover img, .wps-staged-chip__badge--thumb:focus-visible img {\n  transform: scale(1.06);\n}\n.wps-staged-chip__body {\n  flex: 1;\n  min-width: 0;\n  display: flex;\n  flex-direction: column;\n  gap: 2px;\n}\n.wps-staged-chip__name {\n  font-size: var(--wps-font-size-sm);\n  font-weight: 600;\n  color: rgba(var(--wps-color-text-primary), 1);\n  overflow: hidden;\n  text-overflow: ellipsis;\n  white-space: nowrap;\n  line-height: 1.25;\n}\n.wps-staged-chip__status {\n  font-size: 11px;\n  color: rgba(var(--wps-color-text-tertiary), 1);\n  overflow: hidden;\n  text-overflow: ellipsis;\n  white-space: nowrap;\n}\n.wps-staged-chip__status[data-numeric] {\n  font-family: var(--wps-font-family-mono);\n  font-variant-numeric: tabular-nums;\n}\n.wps-staged-chip[data-status=error] .wps-staged-chip__status {\n  color: rgba(var(--wps-color-recording), 1);\n  white-space: normal;\n  overflow-wrap: anywhere;\n}\n.wps-staged-chip__progress {\n  position: absolute;\n  inset-inline-start: 0;\n  bottom: 0;\n  height: 2px;\n  background: rgba(var(--wps-chip-accent), 1);\n  transition: width 0.15s linear;\n  pointer-events: none;\n}\n.wps-staged-chip__remove {\n  position: absolute;\n  top: 4px;\n  inset-inline-end: 4px;\n  width: 20px;\n  height: 20px;\n  display: grid;\n  place-items: center;\n  border: 0;\n  background: rgba(var(--wps-color-bg-hover), 1);\n  color: rgba(var(--wps-color-text-secondary), 1);\n}\n.wps-staged-chip__remove:not(#\\9 ) {\n  border-radius: 999px;\n}\n.wps-staged-chip__remove {\n  cursor: pointer;\n  padding: 0;\n  transition: background 0.12s, color 0.12s;\n}\n.wps-staged-chip__remove:hover {\n  background: rgba(var(--wps-color-recording), 1);\n  color: #fff;\n}\n.wps-attachments-dropzone {\n  position: absolute;\n  left: 4px;\n  right: 4px;\n  bottom: 4px;\n  height: 110px;\n  z-index: 5;\n  display: flex;\n  align-items: center;\n  justify-content: center;\n  gap: 8px;\n  border: 2px dashed rgba(var(--wps-color-border), 1);\n}\n.wps-attachments-dropzone:not(#\\9 ) {\n  border-radius: var(--wps-radius-md);\n}\n.wps-attachments-dropzone {\n  background: rgba(var(--wps-color-bg-elevated), 0.97);\n  color: rgba(var(--wps-color-text-secondary), 1);\n  font-size: var(--wps-font-size-md);\n  font-weight: 600;\n  animation: wps-dropzone-in 0.16s ease-out;\n  pointer-events: none;\n}\n.wps-attachments-dropzone[data-over] {\n  border-color: rgba(var(--wps-color-accent), 1);\n  background: rgba(var(--wps-color-accent-subtle), 1);\n  color: rgba(var(--wps-color-accent-hover), 1);\n}\n@keyframes wps-dropzone-in {\n  from {\n    opacity: 0;\n    transform: translateY(14px);\n  }\n  to {\n    opacity: 1;\n    transform: translateY(0);\n  }\n}\n@media (max-width: 720px) {\n  .wps-staged-chip {\n    width: 180px;\n  }\n  .wps-attachments-dropzone {\n    height: 90px;\n  }\n}\n.wps-files-list {\n  display: flex;\n  flex-direction: column;\n  gap: 6px;\n  min-width: min(220px, 100%);\n}\n.wps-image-grid {\n  display: grid;\n  gap: 3px;\n  max-width: 100%;\n  min-width: 0;\n  overflow: hidden;\n  background: rgba(var(--wps-color-bg-elevated), 1);\n}\n.wps-image-grid:not(#\\9 ) {\n  border-radius: var(--wps-radius-lg);\n}\n.wps-image-grid[data-count="1"] {\n  grid-template-columns: 1fr;\n  grid-template-rows: 1fr;\n  width: 320px;\n  height: 240px;\n}\n.wps-image-grid[data-count="2"] {\n  grid-template-columns: 1fr 1fr;\n  grid-template-rows: 1fr;\n  width: 340px;\n  height: 220px;\n}\n.wps-image-grid[data-count="4"] {\n  grid-template-columns: 1fr 1fr;\n  grid-template-rows: 1fr 1fr;\n  width: 340px;\n  height: 340px;\n}\n.wps-image-grid[data-count="3"] {\n  grid-template-columns: 1fr 1fr;\n  grid-template-rows: 200px 140px;\n  width: 340px;\n  height: auto;\n}\n.wps-image-grid[data-count="3"] > .wps-image-tile:first-child {\n  grid-column: span 2;\n}\n.wps-image-grid[data-attached="1"]:not(#\\9 ) {\n  border-radius: var(--wps-radius-lg) var(--wps-radius-lg) 0 0;\n}\n@container wps-thread (max-width: 435px) {\n  .wps-image-grid[data-count="1"] {\n    height: auto;\n    aspect-ratio: 320/240;\n  }\n  .wps-image-grid[data-count="2"] {\n    height: auto;\n    aspect-ratio: 340/220;\n  }\n  .wps-image-grid[data-count="4"] {\n    height: auto;\n    aspect-ratio: 1/1;\n  }\n  .wps-image-grid[data-count="3"] {\n    grid-template-rows: 200fr 140fr;\n    aspect-ratio: 340/343;\n  }\n}\n.wps-image-tile {\n  position: relative;\n  overflow: hidden;\n  background: rgba(var(--wps-color-bg-elevated), 1);\n  cursor: zoom-in;\n}\n.wps-image-tile img:not(#\\9 ) {\n  width: 100%;\n  height: 100%;\n  object-fit: cover;\n  display: block;\n}\n.wps-image-tile:focus-visible {\n  outline: 2px solid rgba(var(--wps-color-accent), 1);\n  outline-offset: -2px;\n}\n.wps-image-overflow {\n  position: absolute;\n  inset: 0;\n  background: rgba(0, 0, 0, 0.55);\n  color: white;\n  font-weight: 700;\n  font-size: 22px;\n  display: grid;\n  place-items: center;\n}\n.wps-file-row {\n  --wps-file-accent: 110, 138, 240;\n  display: flex;\n  align-items: center;\n  gap: 10px;\n  padding: 8px 10px;\n  background: rgba(var(--wps-color-bg-elevated), 1);\n  border: 1px solid rgba(var(--wps-color-border), 1);\n}\n.wps-file-row:not(#\\9 ) {\n  border-radius: var(--wps-radius-sm);\n}\n.wps-file-row {\n  text-decoration: none;\n  color: rgba(var(--wps-color-text-primary), 1);\n  min-width: min(240px, 100%);\n  max-width: 340px;\n  transition: background 0.12s;\n}\n.wps-file-row:hover {\n  background: rgba(var(--wps-color-bg-hover), 1);\n}\n.wps-file-row[data-unlinked] {\n  opacity: 0.7;\n}\n.wps-file-row[data-unlinked]:hover {\n  background: rgba(var(--wps-color-bg-elevated), 1);\n}\n.wps-file-row[data-kind=image] {\n  --wps-file-accent: 64, 159, 84;\n}\n.wps-file-row[data-kind=video] {\n  --wps-file-accent: 175, 95, 255;\n}\n.wps-file-row[data-kind=audio] {\n  --wps-file-accent: 232, 99, 99;\n}\n.wps-file-row[data-kind=pdf] {\n  --wps-file-accent: 232, 99, 99;\n}\n.wps-file-row[data-kind=doc] {\n  --wps-file-accent: 50, 132, 255;\n}\n.wps-file-row[data-kind=code] {\n  --wps-file-accent: 110, 138, 240;\n}\n.wps-file-row[data-kind=archive] {\n  --wps-file-accent: 230, 158, 60;\n}\n.wps-file-row__badge {\n  flex: 0 0 auto;\n  display: inline-grid;\n  place-items: center;\n  width: 40px;\n  height: 40px;\n}\n.wps-file-row__badge:not(#\\9 ) {\n  border-radius: var(--wps-radius-sm);\n}\n.wps-file-row__badge {\n  background: rgba(var(--wps-file-accent), 1);\n  color: #fff;\n  font-size: 10.5px;\n  font-weight: 700;\n  letter-spacing: 0.04em;\n  text-transform: uppercase;\n  font-family: var(--wps-font-family-mono);\n  line-height: 1;\n  padding: 0 4px;\n}\n.wps-file-row__body {\n  flex: 1;\n  min-width: 0;\n  display: flex;\n  flex-direction: column;\n  gap: 2px;\n}\n.wps-file-row__name {\n  display: block;\n  font-size: var(--wps-font-size-sm);\n  font-weight: 600;\n  overflow: hidden;\n  text-overflow: ellipsis;\n  white-space: nowrap;\n}\n.wps-file-row__meta {\n  display: block;\n  font-size: 11px;\n  color: rgba(var(--wps-color-text-tertiary), 1);\n  font-family: var(--wps-font-family-mono);\n  font-variant-numeric: tabular-nums;\n  overflow: hidden;\n  text-overflow: ellipsis;\n  white-space: nowrap;\n}\n.wps-file-row__ext {\n  text-transform: uppercase;\n}\n.wps-file-row__sep {\n  opacity: 0.55;\n}\n.wps-file-row__download {\n  color: rgba(var(--wps-color-text-tertiary), 1);\n  flex: 0 0 auto;\n  transition: color 0.12s;\n}\n.wps-file-row:hover .wps-file-row__download {\n  color: rgba(var(--wps-file-accent), 1);\n}\n@container wps-thread (max-width: 435px) {\n  .wps-file-row {\n    gap: 8px;\n    padding: 8px;\n  }\n  .wps-file-row__badge {\n    width: 32px;\n    height: 32px;\n    font-size: 9.5px;\n  }\n  .wps-file-row__name {\n    display: -webkit-box;\n    -webkit-box-orient: vertical;\n    -webkit-line-clamp: 2;\n    white-space: normal;\n    overflow-wrap: anywhere;\n  }\n}\n.wps-msg-body[data-has-files="1"][data-has-text="0"] .wps-files-list .wps-file-row:last-child:not(#\\9 ) {\n  border-bottom-left-radius: 0;\n}\n.wps-msg-body[data-has-files="1"][data-has-text="0"] .wps-files-list .wps-file-row:last-child:not(#\\9 ) {\n  border-bottom-right-radius: 0;\n}\n.wps-msg-body[data-has-files="1"][data-has-text="0"] .wps-files-list .wps-file-row:last-child {\n  border-bottom: 0;\n}\n.realtime-chat-videos {\n  display: flex;\n  flex-direction: column;\n  gap: 6px;\n}\n.realtime-chat-video {\n  display: block;\n  width: 340px;\n  max-width: 100%;\n  max-height: 360px;\n  background: #000;\n}\n.realtime-chat-video:not(#\\9 ) {\n  border-radius: var(--wps-radius-lg);\n}\n.realtime-chat-video[data-attached="1"]:not(#\\9 ) {\n  border-radius: var(--wps-radius-lg) var(--wps-radius-lg) 0 0;\n}\n.wps-msg-body[data-has-files="1"][data-has-text="1"] .wps-msg-bubble {\n  contain: inline-size;\n}\n.realtime-viewer {\n  position: fixed;\n  inset: 0;\n  z-index: 2147483000;\n  display: grid;\n  place-items: center;\n  padding: 64px 72px 24px;\n  background: rgba(10, 10, 12, 0.92);\n  color: #fff;\n  font-family: var(--wps-messenger-font, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif);\n  animation: realtime-viewer-in 0.16s ease-out;\n}\n.realtime-viewer *, .realtime-viewer *::before, .realtime-viewer *::after {\n  box-sizing: border-box;\n}\n@keyframes realtime-viewer-in {\n  from {\n    opacity: 0;\n  }\n  to {\n    opacity: 1;\n  }\n}\n.realtime-viewer__image {\n  max-width: 100%;\n  max-height: 100%;\n  object-fit: contain;\n  user-select: none;\n  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.45);\n}\n.realtime-viewer__image:not(#\\9 ) {\n  border-radius: 4px;\n}\n.realtime-viewer__bar {\n  position: absolute;\n  top: 0;\n  inset-inline: 0;\n  display: flex;\n  align-items: center;\n  gap: 8px;\n  padding: 12px 16px;\n  background: linear-gradient(to bottom, rgba(0, 0, 0, 0.5), transparent);\n}\n.realtime-viewer__name {\n  flex: 1;\n  min-width: 0;\n  overflow: hidden;\n  text-overflow: ellipsis;\n  white-space: nowrap;\n  font-size: 14px;\n  font-weight: 600;\n}\n.realtime-viewer__count {\n  font-size: 13px;\n  opacity: 0.75;\n  font-variant-numeric: tabular-nums;\n  padding-inline-end: 8px;\n}\n.realtime-viewer__button,\n.realtime-viewer__step {\n  display: inline-grid;\n  place-items: center;\n  width: 40px;\n  height: 40px;\n}\n.realtime-viewer__button:not(#\\9 ),\n.realtime-viewer__step:not(#\\9 ) {\n  border-radius: 999px;\n}\n.realtime-viewer__button,\n.realtime-viewer__step {\n  color: #fff;\n  background: rgba(255, 255, 255, 0.08);\n  text-decoration: none;\n  cursor: pointer;\n  transition: background 0.12s;\n}\n.realtime-viewer__button:hover, .realtime-viewer__button:focus-visible,\n.realtime-viewer__step:hover,\n.realtime-viewer__step:focus-visible {\n  background: rgba(255, 255, 255, 0.2);\n}\n.realtime-viewer__step {\n  position: absolute;\n  top: 50%;\n  width: 48px;\n  height: 48px;\n  transform: translateY(-50%);\n}\n.realtime-viewer__step[data-step=previous] {\n  inset-inline-start: 12px;\n}\n.realtime-viewer__step[data-step=next] {\n  inset-inline-end: 12px;\n}\n[dir=rtl] .realtime-viewer__step svg {\n  transform: scaleX(-1);\n}\n@media (max-width: 640px) {\n  .realtime-viewer {\n    padding: 60px 8px 16px;\n  }\n  .realtime-viewer__step {\n    top: auto;\n    bottom: 16px;\n    transform: none;\n  }\n}\n.wps-avatar-wrap {\n  position: relative;\n  display: inline-flex;\n  flex: 0 0 auto;\n  height: max-content;\n  line-height: 0;\n}\n.wps-avatar-img:not(#\\9 ),\n.wps-avatar-letters:not(#\\9 ),\n.wps-avatar-stack__item:not(#\\9 ),\n.wps-avatar-stack__more:not(#\\9 ) {\n  border-radius: var(--wps-radius-avatar);\n}\n.wps-avatar-blank {\n  display: inline-block;\n  background: rgba(var(--wps-color-bg-hover), 1);\n}\n.wps-avatar-letters {\n  position: relative;\n  display: inline-flex;\n  align-items: center;\n  justify-content: center;\n  flex: none;\n  overflow: hidden;\n  font-size: calc(var(--wps-avatar-size, 36px) * 0.38);\n  font-weight: 600;\n  line-height: 1;\n  white-space: nowrap;\n  user-select: none;\n}\n.wps-avatar-letters__picture {\n  position: absolute;\n  inset: 0;\n  object-fit: cover;\n  border-radius: inherit;\n}\n.wps-avatar-letters__picture:not(#\\9 ) {\n  width: 100%;\n  height: 100%;\n  max-width: none;\n}\n.wps-uname {\n  display: inline;\n}\n.wps-uname img,\n.wps-name img {\n  height: 1em;\n  width: auto;\n  max-width: none;\n  vertical-align: -0.15em;\n  display: inline-block;\n  object-fit: contain;\n}\n.wps-name a,\n.wps-name a:hover {\n  text-decoration: none;\n}\n.wps-avatar-img {\n  object-fit: cover;\n  background: rgba(var(--wps-color-bg-elevated), 1);\n  display: block;\n}\n.wps-presence-dot-wrap {\n  position: absolute;\n  inset-inline-end: 0;\n  bottom: 0;\n  transform: translate(20%, 20%);\n}\n[dir=rtl] .wps-presence-dot-wrap {\n  transform: translate(-20%, 20%);\n}\n.wps-presence-dot {\n  display: inline-block;\n}\n.wps-presence-dot:not(#\\9 ) {\n  border-radius: 50%;\n}\n.wps-presence-dot[data-presence=online] {\n  background: rgba(var(--wps-color-online), 1);\n}\n.wps-presence-dot[data-presence=busy] {\n  background: rgba(var(--wps-color-busy), 1);\n}\n.wps-presence-dot[data-presence=away] {\n  background: rgba(var(--wps-color-away), 1);\n}\n.wps-presence-dot[data-presence=offline] {\n  background: rgba(var(--wps-color-offline), 1);\n}\n.wps-avatar-stack {\n  display: inline-flex;\n  flex: 0 0 auto;\n}\n.wps-avatar-stack__item {\n  display: inline-flex;\n  box-shadow: 0 0 0 2px rgba(var(--wps-color-surface), 1);\n}\n.wps-avatar-stack__more {\n  background: rgba(var(--wps-color-bg-elevated), 1);\n  color: rgba(var(--wps-color-text-secondary), 1);\n  display: inline-flex;\n  align-items: center;\n  justify-content: center;\n  font-weight: 600;\n  box-shadow: 0 0 0 2px rgba(var(--wps-color-surface), 1);\n}\n.wps-typing-dots {\n  display: inline-flex;\n  align-items: center;\n  vertical-align: middle;\n  line-height: 0;\n  gap: 3px;\n}\n.wps-typing-dots[data-small="1"] {\n  gap: 2px;\n}\n.wps-typing-dots__dot {\n  display: inline-block;\n  flex-shrink: 0;\n  width: 5px;\n  height: 5px;\n}\n.wps-typing-dots__dot:not(#\\9 ) {\n  border-radius: 50%;\n}\n.wps-typing-dots__dot {\n  background: currentColor;\n  opacity: 0.7;\n  animation: wps-typing 1.2s ease-in-out infinite;\n}\n.wps-typing-dots[data-small="1"] .wps-typing-dots__dot {\n  width: 4px;\n  height: 4px;\n}\n@media (prefers-reduced-motion: reduce) {\n  .wps-typing-dots__dot {\n    animation: none;\n  }\n}\n@keyframes wps-typing {\n  0%, 100% {\n    transform: translateY(1.5px);\n    opacity: 0.35;\n  }\n  50% {\n    transform: translateY(-1.5px);\n    opacity: 1;\n  }\n}\n@keyframes wps-fade-up {\n  from {\n    opacity: 0;\n    transform: translateY(8px);\n  }\n  to {\n    opacity: 1;\n    transform: translateY(0);\n  }\n}\n.realtime-tooltip {\n  position: fixed;\n  z-index: var(--wps-tooltip-z, 2147483647);\n  top: 0;\n  left: 0;\n  max-width: var(--wps-tooltip-max-width, calc(100vw - 16px));\n  padding: var(--wps-tooltip-padding, 4px 9px);\n  background: rgba(var(--wps-tooltip-bg, 17, 24, 39), 1);\n  color: rgba(var(--wps-tooltip-ink, 255, 255, 255), 1);\n  border-radius: var(--wps-tooltip-radius, 4px);\n  box-shadow: var(--wps-tooltip-shadow, none);\n  font-family: var(--wps-tooltip-font, var(--wps-messenger-font, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif));\n  font-size: var(--wps-tooltip-font-size, 11.5px);\n  font-weight: 500;\n  line-height: 1.35;\n  text-align: var(--wps-tooltip-align, center);\n  pointer-events: none;\n  -webkit-font-smoothing: antialiased;\n}';

  // ── packages/widget/src/config.ts
  var WHO_ANSWERS = "evo-support-who-answers";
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
  function writeMemory(memory) {
    try {
      window.localStorage.setItem(MEMORY, JSON.stringify(memory));
    } catch {
    }
  }
  var SOUND_OFF = "evo-support-sound-off";
  function soundMuted() {
    try {
      return window.localStorage.getItem(SOUND_OFF) === "1";
    } catch {
      return false;
    }
  }
  function muteSound(off) {
    try {
      if (off) window.localStorage.setItem(SOUND_OFF, "1");
      else window.localStorage.removeItem(SOUND_OFF);
    } catch {
    }
  }

  // ── packages/widget/src/panel/files.ts
  var KINDS = {
    pictures: ["jpg", "jpeg", "png", "gif", "webp", "heic", "heif"],
    documents: ["pdf", "doc", "docx", "odt", "rtf", "txt", "xls", "xlsx", "ods", "csv", "ppt", "pptx", "odp"],
    other: ["zip", "7z", "tar", "mp3", "m4a", "aac", "wav", "ogg", "oga", "flac", "mp4", "m4v", "mov", "webm", "ogv", "avi", "wmv", "mkv", "3gp", "pages", "numbers", "key", "odg", "ics"]
  };
  var NEVER = ["php", "phtml", "phar", "cgi", "pl", "py", "sh", "exe", "js", "mjs", "html", "htm", "shtml", "xhtml", "xht", "xhtm", "xsl", "xslt", "rdf", "mhtml", "mht", "vtt", "swf", "svg", "svgz", "xml", "jsp", "asp", "aspx", "hta"];
  function refusal(file, kinds, maxMb) {
    var _a;
    const extension = ((_a = file.name.split(".").pop()) != null ? _a : "").toLowerCase();
    const named3 = (text) => sprintf3(text, file.name);
    if (!extension || NEVER.includes(extension)) {
      return named3(
        _x2("%s cannot be sent.", "A file name", "evo-support")
      );
    }
    if (file.size > maxMb * 1024 * 1024) {
      return sprintf3(
        _x2("%1$s is %2$s. Files up to %3$d MB can be sent.", "A file name, its size, the largest size", "evo-support"),
        file.name,
        sizeOf(file.size),
        maxMb
      );
    }
    if (kinds.some((kind) => {
      var _a2;
      return (_a2 = KINDS[kind]) == null ? void 0 : _a2.includes(extension);
    })) {
      return "";
    }
    if (kinds.includes("pictures") && kinds.includes("documents")) {
      return named3(
        _x2("%s cannot be sent. Only pictures and documents can be sent here.", "A file name", "evo-support")
      );
    }
    if (kinds.includes("pictures")) {
      return named3(
        _x2("%s cannot be sent. Only pictures can be sent here.", "A file name", "evo-support")
      );
    }
    if (kinds.includes("documents")) {
      return named3(
        _x2("%s cannot be sent. Only documents can be sent here.", "A file name", "evo-support")
      );
    }
    return named3(_x2("%s cannot be sent.", "A file name", "evo-support"));
  }
  var LARGEST = 2560;
  var SMALL_ENOUGH = 1.5 * 1024 * 1024;
  async function shrink(file) {
    var _a, _b, _c;
    if (!/^image\/(jpeg|webp)$/.test(file.type) || typeof createImageBitmap !== "function") {
      return file;
    }
    try {
      const bitmap = await createImageBitmap(file);
      const scale = Math.min(1, LARGEST / Math.max(bitmap.width, bitmap.height));
      if (scale === 1 && file.size <= SMALL_ENOUGH) {
        (_a = bitmap.close) == null ? void 0 : _a.call(bitmap);
        return file;
      }
      const canvas = document.createElement("canvas");
      canvas.width = Math.round(bitmap.width * scale);
      canvas.height = Math.round(bitmap.height * scale);
      (_b = canvas.getContext("2d")) == null ? void 0 : _b.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
      (_c = bitmap.close) == null ? void 0 : _c.call(bitmap);
      const blob = await new Promise((resolve) => canvas.toBlob(resolve, file.type, 0.85));
      return blob && blob.size < file.size ? new File([blob], file.name, { type: file.type, lastModified: file.lastModified }) : file;
    } catch {
      return file;
    }
  }
  function panelUploader(client) {
    return fileUploader({
      api: client.api,
      path: () => "chat/files",
      fields: () => ({ conversation: String(client.state.get().current || 0) }),
      refuse: (file) => refusal(file, client.config.files.kinds, client.config.files.maxSize || 10),
      prepare: async (file) => {
        await client.known();
        return shrink(file);
      }
    });
  }

  // ── packages/widget/src/registry.ts
  var registryOf = (config) => config.website ? window.evoSupportVisitor : window.wordplusVisitor;

  // ── packages/widget/src/panel/client.ts
  function departmentOf(state) {
    var _a, _b, _c, _d;
    if (state.department) return state.department;
    const list = (_b = (_a = state.offered) == null ? void 0 : _a.list) != null ? _b : [];
    const picked = state.picked < 0 ? (_c = state.offered) == null ? void 0 : _c.start : state.picked;
    return (_d = list.find((one) => one.id === picked)) != null ? _d : null;
  }
  function coveredByAssistant(messages) {
    const late = messages.map((m3) => m3.meta.type).lastIndexOf("late");
    return late >= 0 && !messages.slice(late).some((m3) => m3.author.type === "team" && m3.kind === "text");
  }
  function ruleHolds(rule, page, address) {
    return rule.conditions.some(({ type, value }) => {
      var _a, _b;
      if (type === "page") return page.type === value;
      if (type === "base") return ((_a = page.bases) != null ? _a : []).includes(Number(value));
      if (type === "category") return ((_b = page.terms) != null ? _b : []).includes(String(value));
      const wanted = String(value).replace(/^\/+/, "");
      const { host: host2, path } = hostAndPath(address);
      return (host2 + path).startsWith(wanted) || path.replace(/^\/+/, "").startsWith(wanted);
    });
  }
  function hostAndPath(address) {
    try {
      const url = new URL(address);
      return { host: url.host, path: url.pathname };
    } catch {
      return { host: "", path: address };
    }
  }
  var onlineBy = (team, here) => team.map((m3) => ({ ...m3, online: here.includes(m3.id) || !!m3.as && team.some((o4) => o4.as === m3.as && here.includes(o4.id)) }));
  var RETRY = [1, 2, 4, 8, 15, 30];
  var PanelClient = class {
    constructor(host2, options = {}) {
      this.pollOff = () => void 0;
      this.cloudLoading = false;
      this.cursor = 0;
      this.started = false;
      this.offlineSince = 0;
      this.retryTimer = null;
      this.retries = 0;
      this.sendsDown = false;
      this.roomDown = false;
      this.helpWaiting = null;
      this.cloudLater = false;
      this.wanted = 0;
      this.opening = 0;
      this.opened = 0;
      this.grant = null;
      this.preopened = null;
      this.kept = new Map();
      this.asking = new Map();
      this.articleKeys = 0;
      this.inviteClosed = null;
      this.queuedQuery = "";
      this.loading = {};
      this.shareFirst = 0;
      this.remoteScreen = false;
      var _a, _b, _c, _d, _e, _f, _g, _h, _i, _j, _k, _l, _m;
      this.host = host2;
      this.config = host2.config;
      const memory = readMemory();
      this.api = (_a = options.api) != null ? _a : createApi({
        base: this.config.rest,
        nonce: this.config.nonce,
        nonceUrl: this.config.nonceUrl,
        headers: () => {
          var _a2, _b2;
          return (_b2 = (_a2 = registryOf(this.config)) == null ? void 0 : _a2.headers()) != null ? _b2 : {};
        }
      });
      this.state = new Store({
        screen: "loading",
        team: [],
        online: false,
        sound: !!this.config.sound && !soundMuted(),
        visitor: null,
        conversations: [],
        current: 0,
        askEmail: false,
        problem: "",
        reconnecting: false,
        connected: false,
        notice: "",
        invite: null,
        card: false,
        ring: false,
        verdict: "",
        signIn: "",
        screenAsk: null,
        hours: (_b = this.config.hours) != null ? _b : null,
        fresh: false,
        section: (_d = (_c = host2.tabSection) == null ? void 0 : _c.call(host2)) != null ? _d : this.config.help.inChat && memory.open.length === 0 ? "help" : "chat",
        help: null,
        article: null,
        landing: memory.home ? "home" : memory.open.length > 0 ? "chat" : "",
        split: (_f = (_e = host2.tabSplit) == null ? void 0 : _e.call(host2)) != null ? _f : false,
        away: false,
        offered: null,
        picked: 0,
        department: null,
        before: { fields: [], privacy: "" },
        forms: [],
        drawing: 0
      });
      host2.help = (help, soft) => this.fromHelp(help, soft);
      host2.toSection = (section) => this.showSection(section, true);
      host2.toSplit = (split) => {
        this.state.set((s3) => s3.split === split ? s3 : { ...s3, split });
        this.settle();
      };
      this.transport = this.poll = (_g = options.transport) != null ? _g : new PollTransport({
        api: this.api,
        path: "chat/events",
        fast: 3,
        slow: 15,
        visible: () => typeof document === "undefined" || document.visibilityState !== "hidden" && this.host.isOpen(),
        onAnswer: (answer) => {
          this.model.online();
          this.whoAnswers(answer);
        }
      });
      if (typeof window !== "undefined") window.addEventListener(WHO_ANSWERS, (event) => {
        var _a2;
        return this.whoAnswers((_a2 = event.detail) != null ? _a2 : {});
      });
      const realtime = this.config.realtime;
      this.model = new ConversationModel({
        me: "visitor",
        author: { type: "visitor", id: 0, name: (_i = (_h = this.config.user) == null ? void 0 : _h.name) != null ? _i : "", avatar: "", title: "" },
        send: (conversation, text, key, extra) => this.post(conversation, text, key, extra).catch((error) => this.refused(error)),
        older: (conversation, before) => this.api.get(`chat/conversations/${conversation}/messages`, { before }),
        typing: (conversation, on2) => {
          const transport = this.transport;
          if (realtime && !(transport.typing && transport.typing(`c${conversation}`, on2))) {
            void this.api.post(`chat/conversations/${conversation}/typing`, { on: on2 }).catch(() => void 0);
          }
        },
        read: (conversation, id) => this.api.post(`chat/conversations/${conversation}/read`, { message: id }),
        onStarted: (conversation) => {
          var _a2;
          const shown = this.model.id === conversation.id && this.state.get().screen === "chat";
          const last = (_a2 = conversation.last) != null ? _a2 : [...this.model.store.get().messages].reverse().find((m3) => m3.id > 0 && m3.conversation === conversation.id);
          this.state.set((s3) => ({ ...s3, current: shown ? conversation.id : s3.current, conversations: [{ ...conversation, last }, ...s3.conversations.filter((c3) => c3.id !== conversation.id)] }));
          this.listen();
          this.remember();
          void this.useCloud();
        }
      });
      this.calls = this.config.calls && (options.calls || (realtime == null ? void 0 : realtime.calls)) ? new SupportCalls({
        load: (_k = (_j = options.calls) == null ? void 0 : _j.load) != null ? _k : (() => loadCalls(realtime.calls)),
        media: (_l = options.calls) == null ? void 0 : _l.media,
        conversationOf: conversationOfCall,
        side: "visitor",
        log: (conversation, line) => void this.api.post("chat/call/log", { conversation, ...line }).catch(() => void 0),
        ring: (conversation, kind) => this.api.post("chat/call", { conversation, type: kind, ...this.shareFirst === conversation ? { share: true } : {} })
      }) : null;
      (_m = this.calls) == null ? void 0 : _m.view.subscribe(() => this.callChanged());
      if (host2.tabStatus) {
        this.state.subscribe(() => {
          const s3 = this.state.get();
          if (s3.screen !== "loading") host2.tabStatus(s3.online, (s3.card && s3.invite ? 1 : 0) + (s3.ring ? 1 : 0));
        });
      }
      this.pollOff = this.transport.on((event) => this.heard(event));
      this.transport.state.subscribe(() => this.connection());
      this.model.store.subscribe(() => {
        this.remember();
        if (this.model.queued) {
          this.sendsDown = true;
          this.later();
        } else if (!this.model.sending) {
          this.sendsDown = false;
        }
        this.connection();
      });
      host2.onToggle((open) => {
        this.remember();
        if (open) {
          this.transport.poke();
          this.seen();
          if (this.cloudLater) {
            this.cloudLater = false;
            void this.useCloud();
          }
          const s3 = this.state.get();
          if (s3.invite) {
            this.state.set((now) => ({ ...now, card: false }));
            if (!this.model.store.get().conversation && s3.screen !== "chat") this.startNew();
          }
          if (s3.ring) this.state.set((now) => ({ ...now, ring: false }));
        }
      });
      if (typeof window !== "undefined") {
        window.addEventListener("online", () => this.reconnect());
        document.addEventListener("visibilitychange", () => {
          if (document.visibilityState === "hidden") return;
          if (this.stalled() || this.transport.state.get() === "offline") this.reconnect();
          this.seen();
        });
        window.addEventListener("focus", () => this.seen());
      }
    }
    restart() {
      if (!this.started) {
        this.state.set((s3) => ({ ...s3, problem: "" }));
        void this.start();
      }
    }
    stalled() {
      return !this.started && this.state.get().problem === "offline" || this.model.queued;
    }
    later() {
      if (this.retryTimer || !this.stalled() || typeof navigator !== "undefined" && navigator.onLine === false) {
        return;
      }
      const wait = RETRY[Math.min(this.retries, RETRY.length - 1)];
      this.retries++;
      this.retryTimer = setTimeout(() => {
        this.retryTimer = null;
        this.reconnect();
      }, wait * 1e3);
    }
    reconnect() {
      if (this.retryTimer) {
        clearTimeout(this.retryTimer);
        this.retryTimer = null;
      }
      if (!this.started && this.state.get().problem !== "") {
        void this.start();
      }
      this.model.online();
      this.transport.poke();
    }
    async start() {
      var _a, _b, _c;
      if (this.started) {
        return;
      }
      this.started = true;
      const back = this.state.get().problem === "offline";
      if (this.config.prechatAtOpen) void this.prechatKit();
      await this.claim();
      let answer;
      try {
        await this.registry().catch(() => void 0);
        const s3 = this.state.get();
        const open2 = this.wanted ? String(this.wanted) : s3.landing === "home" && !s3.split ? "" : "open";
        answer = await this.api.get("chat", { ...this.config.website ? { website: this.config.website.id, page: window.location.href.slice(0, 500) } : {}, ...open2 ? { open: open2 } : {} });
      } catch (error) {
        this.failed(error);
        return;
      }
      if (this.needsPrechat(answer.visitor)) {
        await this.prechatKit();
        if (!window.evoSupportPrechat) {
          this.failed(new ApiError("offline", "offline", 0));
          return;
        }
      }
      this.grant = (_a = answer.grant) != null ? _a : null;
      this.preopened = (_b = answer.opened) != null ? _b : null;
      if (answer.away) this.config.bot.on = false;
      if (answer.awayGets) this.config.away = answer.awayGets;
      const open = answer.conversations.find((c3) => c3.status === "open");
      const wanted = this.wantedConversation(answer.conversations);
      const current2 = (_c = wanted != null ? wanted : this.state.get().landing === "home" && !this.state.get().split ? null : open) != null ? _c : null;
      this.state.set((s3) => {
        var _a2, _b2, _c2, _d, _e;
        return {
          ...s3,
          team: answer.team,
          online: answer.online,
          away: !!answer.away,
          hours: answer.hours !== void 0 ? answer.hours : s3.hours,
          offered: (_a2 = answer.departments) != null ? _a2 : null,
          before: (_b2 = answer.before) != null ? _b2 : { fields: [], privacy: "" },
          forms: (_c2 = answer.forms) != null ? _c2 : [],
          visitor: answer.visitor,
          conversations: answer.conversations,
          current: (_d = current2 == null ? void 0 : current2.id) != null ? _d : 0,
          screen: current2 ? "loading" : answer.conversations.length > 0 ? "home" : this.firstScreen(answer.visitor, (_e = answer.departments) != null ? _e : null),
          landing: current2 ? "chat" : s3.landing,
          problem: ""
        };
      });
      if (current2) {
        try {
          await this.open(current2.id);
        } catch (error) {
          this.failed(error);
          return;
        }
      } else {
        this.model.load(null);
        this.settle();
      }
      this.listen();
      this.cursor = answer.cursor;
      this.transport.start(answer.cursor);
      this.unread();
      if (open || this.host.isOpen()) void this.useCloud();
      else this.cloudLater = true;
      this.retries = 0;
      if (back) {
        this.state.set((s3) => ({ ...s3, connected: true }));
        setTimeout(() => this.state.set((s3) => ({ ...s3, connected: false })), 1600);
      }
      const waiting = this.helpWaiting;
      this.helpWaiting = null;
      if (waiting) this.fromHelp(waiting.help, waiting.soft);
    }
    failed(error) {
      this.started = false;
      this.state.set((s3) => ({ ...s3, screen: "loading", problem: (error == null ? void 0 : error.offline) ? "offline" : "error" }));
      this.later();
    }
    async useCloud() {
      var _a;
      const page = this.config.realtime;
      if (!page || this.state.get().away || this.cloudLoading || this.transport !== this.poll || !(this.poll instanceof PollTransport)) {
        return;
      }
      const visitor = registryOf(this.config);
      if (!this.config.nonce && !(visitor == null ? void 0 : visitor.token())) {
        return;
      }
      this.cloudLoading = true;
      try {
        const rooms = await loadRooms(withGrant(page, this.grant), visitor ? visitor.headers() : {}, this.config.website && visitor ? () => visitor.token() : void 0);
        if (!rooms) return;
        this.pollOff();
        this.poll.stop();
        const cloud = new CloudTransport({ rooms, poll: this.poll, me: "visitor" });
        cloud.on((event) => this.heard(event));
        cloud.state.subscribe(() => this.connection());
        this.transport = cloud;
        this.listen();
        cloud.start(this.cursor);
        const poll = this.poll;
        if (rooms.online) watchTeam(
          rooms.online,
          () => {
            var _a2, _b;
            const s3 = this.state.get();
            return [...new Set([...s3.team.map((m3) => m3.id), ...((_b = (_a2 = s3.offered) == null ? void 0 : _a2.list) != null ? _b : []).flatMap((d3) => d3.team.map((m3) => m3.id))])];
          },
          (fn2) => this.state.subscribe(fn2),
          () => {
            var _a2;
            return void (((_a2 = window.evoSupportWhoAnswers) == null ? void 0 : _a2.live) || poll.once(0));
          }
        );
        void ((_a = this.calls) == null ? void 0 : _a.ready());
      } catch {
      } finally {
        this.cloudLoading = false;
      }
    }
    wantedConversation(list) {
      return this.wanted ? list.find((c3) => c3.id === this.wanted) : void 0;
    }
    async claim() {
      if (typeof window === "undefined") return;
      const url = new URL(window.location.href);
      const where = url.hash + url.search;
      const link = /[#?&]evo-support=((\d+)(?:\.([A-Za-z0-9]{32}))?)/.exec(where);
      const rating = /[#?&]evo-support-rating=(good|bad)/.exec(where);
      if (!link) return;
      if (url.hash.includes("evo-support=")) url.hash = "";
      url.searchParams.delete("evo-support");
      url.searchParams.delete("evo-support-rating");
      window.history.replaceState(window.history.state, "", url);
      this.wanted = Number(link[2]);
      if (rating) {
        this.state.set((s3) => ({ ...s3, verdict: rating[1] }));
      }
      try {
        if (link[3]) {
          await this.known();
          await this.api.post("chat/claim", { key: link[1] });
        }
      } catch (error) {
        const failed = error;
        if (failed.code === "evo_support_sign_in") {
          this.state.set((s3) => {
            var _a, _b;
            return { ...s3, signIn: String((_b = (_a = failed.data) == null ? void 0 : _a.login) != null ? _b : "") };
          });
        }
      }
    }
    needsPrechat(visitor) {
      if (this.config.before === "nothing") return false;
      return !!this.config.known || !this.config.user && !((visitor == null ? void 0 : visitor.name) && visitor.email);
    }
    firstScreen(visitor, offered) {
      if (this.needsPrechat(visitor)) return "prechat";
      const help = this.state.get().help;
      return (offered == null ? void 0 : offered.choose) && !this.pageRule() && !this.state.get().invite && (!help || "from" in help) ? "choose" : "chat";
    }
    pageRule() {
      var _a, _b;
      const rules = (_a = this.config.pageRules) != null ? _a : [];
      return (_b = rules.find((rule) => ruleHolds(rule, this.config.page, this.config.page.url || window.location.href))) != null ? _b : null;
    }
    pick(department) {
      this.state.set((now) => ({ ...now, picked: department, screen: now.screen === "prechat" ? "prechat" : "chat" }));
      if (department > 0) writeMemory({ ...readMemory(), last: department });
    }
    changeDepartment() {
      this.state.set((s3) => ({ ...s3, picked: 0, screen: "choose" }));
    }
    whoAnswers(answer) {
      if (Array.isArray(answer.here)) {
        const here = answer.here.map(Number);
        this.state.set((s3) => {
          const team = onlineBy(s3.team, here);
          const changed = team.some((m3, i3) => m3.online !== s3.team[i3].online) || s3.online !== here.length > 0;
          return changed ? { ...s3, online: here.length > 0, team } : s3;
        });
      }
      if (answer.by) this.departmentsHeard(answer.by);
    }
    departmentsHeard(by) {
      const update = (one) => {
        var _a;
        const here = ((_a = by[one.id]) != null ? _a : []).map(Number);
        return { ...one, online: here.length > 0, team: onlineBy(one.team, here) };
      };
      this.state.set((s3) => ({
        ...s3,
        offered: s3.offered ? { ...s3.offered, list: s3.offered.list.map(update) } : s3.offered,
        department: s3.department && by[s3.department.id] ? update(s3.department) : s3.department
      }));
    }
    async open(id, refresh = false) {
      var _a;
      const ask = ++this.opening;
      const given = ((_a = this.preopened) == null ? void 0 : _a.conversation.id) === id ? this.preopened : null;
      this.preopened = null;
      const kept = given || refresh ? null : this.kept.get(id);
      if (kept) this.show(id, kept);
      else if (!given && !refresh) {
        const row = this.state.get().conversations.find((c3) => c3.id === id);
        this.model.load(row != null ? row : null);
        this.state.set((s3) => {
          var _a2, _b;
          return { ...s3, current: id, screen: "chat", drawing: id, fresh: false, help: null, picked: 0, department: (_b = (_a2 = s3.offered) == null ? void 0 : _a2.list.find((d3) => d3.id === (row == null ? void 0 : row.department))) != null ? _b : null };
        });
      }
      const pressed = refresh ? void 0 : this.asking.get(id);
      this.asking.delete(id);
      let answer;
      try {
        answer = given != null ? given : await (pressed != null ? pressed : this.api.get(`chat/conversations/${id}`));
      } catch (error) {
        if (this.state.get().drawing === id && ask >= this.opened) this.home();
        throw error;
      }
      this.kept.set(id, answer);
      if (ask < this.opened || (refresh || kept) && !this.showing(id)) {
        return;
      }
      this.opened = ask;
      this.show(id, answer);
    }
    fetchChat(id) {
      let ask = this.asking.get(id);
      if (!ask) {
        const asked = ask = this.api.get(`chat/conversations/${id}`);
        const drop = () => this.asking.get(id) === asked && this.asking.delete(id);
        asked.then(() => setTimeout(drop, 1e3), drop);
        this.asking.set(id, asked);
      }
      return ask;
    }
    show(id, answer) {
      var _a, _b;
      this.model.load(answer.conversation, answer.page, Number(answer.read) || 0, Number(answer.conversation.visitorRead) || 0);
      const read2 = this.chatInView();
      const newest = [...answer.page.messages].reverse().find((m3) => m3.kind !== "event");
      const askEmail = answer.conversation.status !== "closed" && coveredByAssistant(answer.page.messages) && !((_a = this.state.get().visitor) == null ? void 0 : _a.email) && !((_b = this.config.user) == null ? void 0 : _b.email);
      this.state.set((s3) => {
        var _a2;
        return {
          ...s3,
          askEmail: s3.askEmail || askEmail,
          current: id,
          screen: "chat",
          fresh: s3.current === id && s3.fresh,
          help: null,
          picked: 0,
          drawing: 0,
          department: (_a2 = answer.department) != null ? _a2 : null,
          conversations: s3.conversations.map((c3) => {
            var _a3, _b2, _c, _d;
            return c3.id === id ? { ...answer.conversation, last: (_c = answer.conversation.last) != null ? _c : newest && newest.id >= ((_b2 = (_a3 = c3.last) == null ? void 0 : _a3.id) != null ? _b2 : 0) ? newest : c3.last, unread: read2 ? 0 : (_d = answer.conversation.unread) != null ? _d : c3.unread } : c3;
          })
        };
      });
      if (read2) {
        this.model.markRead();
      }
      this.listen();
      this.unread();
    }
    startNew(fromHome = false, help = null) {
      this.model.load(null);
      this.queuedQuery = "";
      this.state.set((s3) => ({ ...s3, current: 0, askEmail: false, person: false, fresh: fromHome, help, picked: 0, department: null, screen: "chat" }));
      this.state.set((s3) => ({ ...s3, screen: this.firstScreen(s3.visitor, s3.offered) }));
    }
    showSection(section, fromTab = false) {
      var _a, _b;
      if (section === "help" && !this.config.help.inChat) return;
      const changed = this.state.get().section !== section;
      this.state.set((s3) => s3.section === section ? s3 : { ...s3, section });
      if (section[0] === "#" && !window.evoSupportPanelForm) void this.chunk().then(() => this.state.set((s3) => ({ ...s3 })));
      if (!fromTab) (_b = (_a = this.host).showTab) == null ? void 0 : _b.call(_a, section);
      if (changed && section === "chat") this.seen();
    }
    chatInView() {
      const s3 = this.state.get();
      return this.host.isOpen() && (s3.section === "chat" || s3.split);
    }
    settle() {
      const s3 = this.state.get();
      if (!s3.split || s3.screen !== "home") return;
      const id = this.openChat();
      if (id) void this.open(id).catch(() => void 0);
      else this.startNew();
    }
    seen() {
      if (!this.chatInView()) return;
      this.model.markRead();
      const current2 = this.state.get().current;
      if (this.state.get().conversations.some((c3) => c3.id === current2 && c3.unread)) {
        this.state.set((s3) => ({ ...s3, conversations: s3.conversations.map((c3) => c3.id === current2 ? { ...c3, unread: 0 } : c3) }));
      }
      this.unread();
    }
    openArticle(id) {
      var _a, _b;
      if (!this.config.help.inChat || id <= 0) return;
      this.state.set((s3) => ({ ...s3, section: "help", article: { id, key: ++this.articleKeys } }));
      (_b = (_a = this.host).showTab) == null ? void 0 : _b.call(_a, "help");
    }
    leaveMessage() {
      this.state.set((s3) => ({ ...s3, askEmail: true }));
    }
    startWithPerson() {
      var _a, _b;
      const s3 = this.state.get();
      this.state.set({ ...s3, person: true, askEmail: s3.askEmail || !s3.online && !((_a = s3.visitor) == null ? void 0 : _a.email) && !((_b = this.config.user) == null ? void 0 : _b.email) });
    }
    invited(invitation, closed) {
      this.inviteClosed = closed;
      const open = this.host.isOpen();
      this.state.set((s3) => ({ ...s3, invite: invitation, card: !open }));
      if (open && !this.model.store.get().conversation && this.state.get().screen !== "chat") this.startNew();
    }
    closeCard() {
      var _a;
      const invitation = this.state.get().invite;
      this.state.set((s3) => ({ ...s3, card: false }));
      if (invitation) (_a = this.inviteClosed) == null ? void 0 : _a.call(this, invitation);
    }
    answerInvite(text) {
      if (!text.trim()) return;
      if (this.model.store.get().conversation || this.state.get().screen !== "chat") this.startNew();
      this.state.set((s3) => ({ ...s3, card: false, screen: "chat" }));
      this.host.setOpen(true);
      this.send(text);
    }
    ask(asked) {
      const query = asked.kind === "search" ? asked.query.trim() : "";
      const help = asked.kind === "article" ? { article: asked.article.id, title: asked.article.title, url: asked.article.url, place: "tab" } : asked.kind === "search" ? { query } : { from: "tab" };
      this.toChat(help, query);
    }
    chatSection() {
      const s3 = this.state.get();
      const view = this.model.store.get();
      if (s3.screen === "chat" && !view.conversation && !s3.help && !s3.invite && !s3.fresh && view.messages.length === 0 && this.openChat()) {
        this.toChat(null, "");
        return;
      }
      this.showSection("chat");
    }
    async helpLine(conversation, help) {
      try {
        const answer = await this.api.post(`chat/conversations/${conversation}/help`, { help, client_id: newKey() });
        this.model.apply({ id: 0, room: "c" + conversation, type: "message", data: answer.message });
      } catch {
      }
    }
    fromHelp(help, soft = false) {
      if (!this.started || this.state.get().screen === "loading") {
        this.helpWaiting = { help, soft };
        return;
      }
      const s3 = this.state.get();
      if (!soft) {
        this.toChat(help, "query" in help ? help.query.trim() : "");
        return;
      }
      if (s3.current || s3.help || s3.invite || s3.screen === "home" || this.model.store.get().conversation || this.model.store.get().messages.length) {
        return;
      }
      this.startNew(false, help);
      this.showSection("chat");
    }
    sendQuery(query) {
      if (this.state.get().screen === "prechat") {
        this.queuedQuery = query.trim();
        return;
      }
      this.send(query);
    }
    showing(id) {
      return this.state.get().screen === "chat" && (this.model.id === 0 || this.model.id === id);
    }
    home() {
      const s3 = this.state.get();
      if (s3.screen === "loading" && s3.conversations.length === 0) {
        this.state.set((now) => ({ ...now, landing: "home" }));
        return;
      }
      this.opened = ++this.opening;
      this.model.load(null);
      this.queuedQuery = "";
      this.state.set((s4) => ({ ...s4, screen: "home", current: 0, fresh: false, help: null, askEmail: false, person: false, section: "chat", picked: 0, department: null }));
      this.unread();
    }
    openChat() {
      var _a, _b;
      const s3 = this.state.get();
      const shown = this.model.store.get().conversation;
      if (s3.screen === "chat" && (shown == null ? void 0 : shown.status) === "open") {
        return shown.id;
      }
      return (_b = (_a = [...s3.conversations].filter((c3) => c3.status === "open").sort((a3, b2) => b2.updatedAt - a3.updatedAt)[0]) == null ? void 0 : _a.id) != null ? _b : 0;
    }
    toChat(help, query) {
      this.showSection("chat");
      const id = this.openChat();
      if (!id) {
        this.startNew(false, help);
        if (query) this.sendQuery(query);
        return;
      }
      const shown = this.state.get().screen === "chat" && this.model.id === id;
      void (shown ? Promise.resolve() : this.open(id)).then(async () => {
        if (!help || "from" in help) return;
        await this.helpLine(id, help);
        if (query && this.model.id === id) this.send(query);
      }, () => void 0);
    }
    send(text, files = []) {
      const trimmed = text.trim();
      if (!trimmed && files.length === 0) {
        return;
      }
      this.model.send(trimmed, files.length ? { meta: { files: files.map(siteFile) }, files: files.map((file) => Number(file.id)) } : {});
    }
    refused(error) {
      if (error instanceof ApiError && [413, 415, 429].includes(error.status) && error.message) {
        this.state.set((s3) => ({ ...s3, notice: error.message }));
      }
      throw error;
    }
    async post(conversation, text, key, extra) {
      var _a, _b;
      await this.known();
      const first = conversation === 0;
      const page = {
        page_url: this.config.page.url || window.location.href,
        page_title: this.config.page.title || document.title
      };
      let result;
      const help = first ? this.state.get().help : null;
      const files = Array.isArray(extra.files) ? extra.files.filter((id) => id > 0) : [];
      const invite = first ? this.state.get().invite : null;
      result = await this.api.post("chat/messages", {
        conversation,
        text,
        client_id: key,
        ...files.length ? { files } : {},
        ...first ? { ...page, details: this.details() } : {},
        ...invite ? { invite: invite.visit, ...invite.token ? { invite_token: invite.token } : {}, ...invite.department ? { invited: invite.department } : {} } : {},
        ...help ? { help } : {},
        ...first && this.state.get().person ? { person: true } : {},
        ...first ? this.departmentAsked() : {}
      });
      if (invite) {
        this.state.set((s3) => ({ ...s3, invite: null }));
        if (this.showing(result.conversation.id)) void this.open(result.conversation.id, true).catch(() => void 0);
      }
      this.retries = 0;
      this.state.set((s3) => ({ ...s3, conversations: s3.conversations.map((c3) => c3.id === result.conversation.id ? { ...c3, last: result.message, updatedAt: result.message.at } : c3) }));
      if (help && this.showing(result.conversation.id)) {
        void this.open(result.conversation.id, true).catch(() => void 0);
      }
      if ((text || files.length === 0) && !this.state.get().online && !((_a = this.state.get().visitor) == null ? void 0 : _a.email) && !((_b = this.config.user) == null ? void 0 : _b.email)) {
        this.state.set((s3) => ({ ...s3, askEmail: true }));
      }
      return result;
    }
    departmentAsked() {
      const s3 = this.state.get();
      if (!s3.offered) return {};
      const rule = this.pageRule();
      return { ...rule ? { rule: rule.id } : {}, ...s3.picked > 0 ? { department: s3.picked } : {} };
    }
    async registry() {
      var _a;
      if (this.config.nonce || !this.config.visitor || (this.config.website ? window.evoSupportWebsite : window.wordplusVisitor)) {
        return;
      }
      if (!this.config.website) window.wordplusVisitorConfig = { endpoint: this.config.visitor.endpoint };
      await new Promise((resolve, reject) => {
        const tag = document.createElement("script");
        tag.src = this.config.visitor.script;
        tag.onload = () => resolve();
        tag.onerror = () => reject(new ApiError("offline", "offline", 0));
        document.head.appendChild(tag);
      });
      (_a = window.evoSupportWebsite) == null ? void 0 : _a.call(window, this.host);
    }
    prechatKit() {
      var _a;
      const script = (_a = this.config.prechatScript) != null ? _a : this.config.panel.replace(/\/panel(\.min)?\.js/, "/prechat$1.js");
      return !script || this.config.user && !this.config.known || window.evoSupportPrechat ? Promise.resolve() : this.chunk(script);
    }
    chunk(script = this.config.panel.replace(/\/panel(\.min)?\.js/, "/panel-form$1.js")) {
      var _a, _b;
      window.evoSupportPreact = { ...gn, jsx: u3, jsxs: u3 };
      window.evoSupportI18n = { __: __2, _x: _x2, _n: _n2, _nx: _nx2, sprintf: sprintf3 };
      return (_b = (_a = this.loading)[script]) != null ? _b : _a[script] = new Promise((resolve) => {
        const tag = document.createElement("script");
        tag.src = script;
        tag.onload = tag.onerror = () => {
          this.loading[script] = void 0;
          resolve();
        };
        document.head.appendChild(tag);
      });
    }
    async known() {
      if (this.config.nonce || !this.config.visitor) {
        return;
      }
      await this.registry();
      try {
        await registryOf(this.config).ensure();
      } catch {
        this.state.set((s3) => ({ ...s3, problem: "no_visitor" }));
        throw new ApiError("evo_support_no_visitor", "", 401);
      }
    }
    details() {
      var _a, _b;
      let timezone = "";
      try {
        timezone = (_a = Intl.DateTimeFormat().resolvedOptions().timeZone) != null ? _a : "";
      } catch {
        timezone = "";
      }
      return {
        language: (_b = navigator.language) != null ? _b : "",
        timezone,
        referrer: document.referrer && !document.referrer.startsWith(window.location.origin) ? document.referrer.slice(0, 255) : ""
      };
    }
    async saveEmail(email) {
      await this.known();
      const visitor = await this.api.post("chat/me", { email, conversation: this.state.get().current });
      this.state.set((s3) => ({ ...s3, visitor, askEmail: false }));
      this.transport.poke();
    }
    async saveBeforeAnswers(answers) {
      await this.known();
      await this.api.post("chat/prechat", { answers });
    }
    async savePrechat(fields) {
      await this.known();
      const visitor = await this.api.post("chat/me", fields);
      this.state.set((s3) => ({ ...s3, visitor, screen: "chat" }));
      const query = this.queuedQuery;
      this.queuedQuery = "";
      if (query) this.send(query);
    }
    async rate(rating, text = "") {
      const id = this.state.get().current;
      const answer = await this.api.post(`chat/conversations/${id}/rating`, { rating, text });
      this.model.load(answer.conversation);
    }
    async cancelRequest(call) {
      await this.api.post(`chat/tool-calls/${call}/cancel`, {});
    }
    async solve(fast) {
      const id = this.state.get().current;
      if (!id) return;
      const answer = await this.api.post(`chat/conversations/${id}/${fast ? "fast" : "solve"}`, fast ? { do: fast } : {});
      this.model.load(answer.conversation);
      this.state.set((s3) => ({ ...s3, conversations: s3.conversations.map((c3) => c3.id === id ? { ...c3, ...answer.conversation, last: c3.last, unread: c3.unread } : c3) }));
      this.transport.poke();
    }
    async handover() {
      var _a, _b;
      const id = this.state.get().current;
      if (!id) return;
      await this.api.post(`chat/conversations/${id}/handover`, {});
      if (!this.state.get().online && !((_a = this.state.get().visitor) == null ? void 0 : _a.email) && !((_b = this.config.user) == null ? void 0 : _b.email)) {
        this.state.set((s3) => ({ ...s3, askEmail: true }));
      }
      this.transport.poke();
    }
    async helpful() {
      const id = this.state.get().current;
      if (!id) return;
      await this.api.post(`chat/conversations/${id}/helpful`, {});
      this.transport.poke();
    }
    accept() {
      return this.config.files.kinds.map((kind) => {
        var _a;
        return (kind === "pictures" ? ["image/*"] : []).concat(((_a = KINDS[kind]) != null ? _a : []).map((extension) => "." + extension)).join(",");
      }).filter(Boolean).join(",");
    }
    async react(message, key) {
      const answer = await this.api.post(`chat/conversations/${message.conversation}/reaction`, { message: message.id, key });
      this.model.apply({ id: 0, room: "", type: "reaction", data: { id: message.id, reactions: answer.reactions } });
    }
    callTeam(kind, share = false) {
      const conversation = this.model.store.get().conversation;
      if (!this.calls || !conversation) return;
      const member = conversation.member && this.state.get().team.find((m3) => m3.id === conversation.member.id && m3.online);
      this.shareFirst = share && this.calls.canShare() ? conversation.id : 0;
      void this.calls.request(conversation.id, kind, member ? member.name : "");
    }
    async shareScreen() {
      var _a;
      if (await ((_a = this.calls) == null ? void 0 : _a.share())) {
        this.state.set((s3) => ({ ...s3, screenAsk: null }));
      }
    }
    answerRing(video) {
      var _a;
      this.state.set((s3) => ({ ...s3, ring: false }));
      this.host.setOpen(true);
      void ((_a = this.calls) == null ? void 0 : _a.accept(video));
    }
    refuseScreen() {
      const ask = this.state.get().screenAsk;
      if (!ask) return;
      this.state.set((s3) => ({ ...s3, screenAsk: null }));
      if (ask.own) return;
      void this.api.post("chat/call/log", { conversation: ask.conversation, state: "screen_refused", kind: "audio" }).catch(() => void 0);
    }
    callChanged() {
      var _a, _b;
      const call = this.calls.view.get();
      if (call.phase === "incoming") {
        const s3 = this.state.get();
        if (s3.current !== call.conversation || s3.screen !== "chat") {
          void this.open(call.conversation).catch(() => void 0);
        }
        if (!this.host.isOpen()) {
          if ((_b = (_a = this.host).tabbed) == null ? void 0 : _b.call(_a)) {
            if (!s3.ring) this.state.set((now) => ({ ...now, ring: true }));
          } else {
            this.host.setOpen(true);
          }
        }
      } else if (this.state.get().ring) {
        this.state.set((s3) => ({ ...s3, ring: false }));
      }
      const sharing = call.phase === "live" && call.remoteScreen;
      if (sharing && !this.remoteScreen && !this.host.isOpen()) this.host.setOpen(true);
      this.remoteScreen = sharing;
      if (call.phase === "live" && this.shareFirst === call.conversation) {
        this.shareFirst = 0;
        if (call.from === "visitor" && !call.sharing) this.state.set((s3) => ({ ...s3, screenAsk: { conversation: call.conversation, name: call.peer, own: true } }));
      }
      if (call.phase === "idle") this.shareFirst = 0;
      if (call.phase === "idle" && this.state.get().screenAsk) {
        this.state.set((s3) => ({ ...s3, screenAsk: null }));
      }
    }
    callEvent(event, id) {
      var _a, _b, _c, _d;
      const data2 = (_a = event.data) != null ? _a : {};
      switch (event.type) {
        case "screen_request":
          if (((_b = this.calls) == null ? void 0 : _b.view.get().phase) === "live" && !this.calls.view.get().sharing) {
            this.state.set((s3) => {
              var _a2;
              return { ...s3, screenAsk: { conversation: id, name: String((_a2 = data2.name) != null ? _a2 : "") } };
            });
            if (!this.host.isOpen()) this.host.setOpen(true);
          }
          return true;
        case "screen_request_over":
          this.state.set((s3) => s3.screenAsk ? { ...s3, screenAsk: null } : s3);
          return true;
        case "screen_stop":
          (_c = this.calls) == null ? void 0 : _c.stopShare(true);
          return true;
        case "ring_over":
          (_d = this.calls) == null ? void 0 : _d.requestOver(id);
          return true;
        default:
          return false;
      }
    }
    listen() {
      const s3 = this.state.get();
      const rooms = s3.conversations.map((c3) => `c${c3.id}`);
      if (s3.current && !rooms.includes(`c${s3.current}`)) {
        rooms.push(`c${s3.current}`);
      }
      this.transport.listen(rooms);
    }
    heard(event) {
      var _a, _b, _c, _d, _e, _f, _g, _h, _i, _j, _k, _l;
      const id = Number(event.room.replace(/^c/, ""));
      const current2 = this.state.get().current;
      if (this.callEvent(event, id)) {
        return;
      }
      if (id === current2) {
        this.model.apply(event);
        if (event.type === "message" && ((_a = event.data.author) == null ? void 0 : _a.type) === "team" && this.state.get().askEmail) {
          this.state.set((s3) => ({ ...s3, askEmail: false }));
        }
        const said = event.type === "message" ? event.data : null;
        if (said && this.transport !== this.poll && this.poll instanceof PollTransport && saysWhoAnswersChanged(said, this.state.get().online)) {
          void this.poll.once(0);
        }
        if (event.type === "message" && this.chatInView() && document.visibilityState !== "hidden") {
          this.model.markRead();
        }
        const changed = event.type === "conversation" ? event.data.conversation : void 0;
        if (changed && this.model.id === id) {
          this.opened = ++this.opening;
          this.model.load(changed);
          this.state.set((s3) => ({ ...s3, conversations: s3.conversations.map((c3) => c3.id === id ? { ...c3, ...changed } : c3) }));
        } else if (event.type === "conversation") {
          void this.open(id).catch(() => void 0);
        }
      }
      const what = event.type === "conversation" ? String((_c = (_b = event.data) == null ? void 0 : _b.what) != null ? _c : "") : "";
      if (id !== current2 && (what === "closed" || what === "reopened")) {
        this.state.set((s3) => ({ ...s3, conversations: s3.conversations.map((c3) => c3.id === id ? { ...c3, status: what === "closed" ? "closed" : "open" } : c3) }));
      }
      if (id !== current2 && what && (what === "ticket" || this.state.get().conversations.some((c3) => c3.id === id && c3.kind === "ticket"))) {
        void this.api.get(`chat/conversations/${id}`).then((answer) => {
          this.state.set((s3) => ({ ...s3, conversations: s3.conversations.map((c3) => c3.id === id ? { ...c3, ...answer.conversation, last: c3.last, unread: c3.unread } : c3) }));
        }).catch(() => void 0);
      }
      if (event.type === "message" && ((_d = event.data.meta) == null ? void 0 : _d.type) === "ticket" && id === current2 && !event.data.meta.email && !((_e = this.state.get().visitor) == null ? void 0 : _e.email) && !((_f = this.config.user) == null ? void 0 : _f.email)) {
        this.state.set((s3) => ({ ...s3, askEmail: true }));
      }
      if (event.type === "message") {
        const message = event.data;
        const known = this.state.get().conversations.some((c3) => {
          var _a2;
          return c3.id === id && ((_a2 = c3.last) == null ? void 0 : _a2.id) === message.id;
        });
        this.state.set((s3) => ({
          ...s3,
          conversations: s3.conversations.map((c3) => c3.id === id ? { ...c3, last: message.kind === "event" ? c3.last : message, updatedAt: message.at } : c3)
        }));
        if (message.meta.pickup && !((_g = this.state.get().visitor) == null ? void 0 : _g.email) && !((_h = this.config.user) == null ? void 0 : _h.email)) {
          this.state.set((s3) => ({ ...s3, online: false, askEmail: true }));
        }
        if ((message.meta.type === "late" || message.meta.type === "away") && id === current2 && !((_i = this.state.get().visitor) == null ? void 0 : _i.email) && !((_j = this.config.user) == null ? void 0 : _j.email)) {
          this.state.set((s3) => ({ ...s3, askEmail: true }));
        }
        if (!known && message.author.type !== "visitor" && message.kind !== "event") {
          const inView = this.chatInView() && id === current2;
          if (!inView) {
            this.state.set((s3) => ({ ...s3, conversations: s3.conversations.map((c3) => {
              var _a2;
              return c3.id === id ? { ...c3, unread: ((_a2 = c3.unread) != null ? _a2 : 0) + 1 } : c3;
            }) }));
          }
          if (!inView || document.visibilityState === "hidden") {
            if (!((_l = (_k = this.host).sound) == null ? void 0 : _l.call(_k)) && this.state.get().sound) void chime();
          }
        }
        this.unread();
      }
    }
    setSound(on2) {
      muteSound(!on2);
      this.state.set((s3) => ({ ...s3, sound: on2 }));
      if (on2) void chime();
    }
    unread() {
      const s3 = this.state.get();
      const count = s3.conversations.reduce((sum, c3) => {
        var _a;
        return sum + (c3.id === s3.current && this.chatInView() ? 0 : (_a = c3.unread) != null ? _a : 0);
      }, 0);
      this.host.setUnread(count);
      this.remember();
    }
    remember() {
      const s3 = this.state.get();
      const before = readMemory();
      const shown = this.config.window ? before.shown : this.host.isOpen();
      if (s3.screen === "loading") {
        if (before.shown !== shown) writeMemory({ ...before, shown });
        return;
      }
      const open = s3.conversations.filter((c3) => c3.status === "open").map((c3) => c3.id);
      const view = this.model.store.get();
      if (view.conversation && view.conversation.status === "open" && !open.includes(view.conversation.id)) {
        open.push(view.conversation.id);
      }
      const unread = s3.conversations.reduce((sum, c3) => {
        var _a;
        return sum + ((_a = c3.unread) != null ? _a : 0);
      }, 0);
      const home = s3.screen === "home" || open.length === 0 && s3.conversations.length > 0;
      if (before.open.join() !== open.join() || before.unread !== unread || before.shown !== shown || before.home !== home) {
        writeMemory({ open, unread, shown, home, last: before.last });
      }
      if (this.transport === this.poll) this.poll[this.host.isOpen() || open.length ? "start" : "stop"](this.cursor);
    }
    connection() {
      const state = this.transport.state.get();
      const room = state === "offline" || state === "reconnecting" && this.poll.state.get() === "offline";
      const back = this.roomDown && !room;
      this.roomDown = room;
      if (back) this.model.online();
      const down = room || this.sendsDown;
      if (down && !this.offlineSince) {
        this.offlineSince = Date.now();
        setTimeout(() => {
          if (this.offlineSince && Date.now() - this.offlineSince >= 4e3) {
            this.state.set((s3) => ({ ...s3, reconnecting: true }));
          }
        }, 4e3);
      } else if (!down) {
        this.offlineSince = 0;
        if (this.state.get().reconnecting) {
          this.state.set((s3) => ({ ...s3, reconnecting: false, connected: true }));
          setTimeout(() => this.state.set((s3) => ({ ...s3, connected: false })), 1600);
        }
      }
    }
  };
  var TEAM_ASK_AFTER = 11e3;
  var saysWhoAnswersChanged = (said, online) => {
    var _a, _b;
    return ((_a = said.meta) == null ? void 0 : _a.type) === "away" || ((_b = said.author) == null ? void 0 : _b.type) === "team" && !online;
  };
  var TEAM_GONE_AFTER = 125e3;
  function watchTeam(online, ids, subscribe, ask) {
    let soon = 0;
    online.on("change", ({ online: on2 }) => {
      clearTimeout(soon);
      soon = window.setTimeout(ask, TEAM_ASK_AFTER);
      if (!on2) window.setTimeout(ask, TEAM_GONE_AFTER);
    });
    const watch = () => online.watch(ids());
    watch();
    subscribe(watch);
  }

  // ── packages/widget/src/panel/composer.tsx
  var MESSAGE_LENGTH = 1e4;
  function Composer({ client, files, dragging, onView, placeholder }) {
    const [text, setText] = d2("");
    const host2 = A2(null);
    const field = A2(null);
    const picker = A2(null);
    const words = text.trim();
    const ready2 = files.ready();
    const tooLong = words.length > MESSAGE_LENGTH;
    const canSend = (words.length > 0 || ready2.length > 0) && !files.uploading && !tooLong;
    const send = () => {
      if (!canSend) return;
      client.send(words, ready2);
      files.sent();
      setText("");
      if (field.current) field.current.textContent = "";
    };
    const onInput = (event) => {
      const value = fieldText(event.currentTarget);
      setText(value);
      client.model.markRead();
      if (value.trim()) client.model.typing();
      else client.model.stopTyping();
    };
    const onKeyDown = (event) => {
      if (event.key === "Enter" && !event.shiftKey && !event.isComposing) {
        event.preventDefault();
        send();
      }
    };
    const onPaste = (event) => {
      var _a, _b, _c, _d;
      event.preventDefault();
      const pasted = Array.from((_b = (_a = event.clipboardData) == null ? void 0 : _a.files) != null ? _b : []);
      if (pasted.length && files.can) {
        files.add(pasted);
        return;
      }
      insertText(event.currentTarget, (_d = (_c = event.clipboardData) == null ? void 0 : _c.getData("text/plain")) != null ? _d : "");
    };
    return u3("div", { class: "wps-composer bsp-composer", children: [
      u3(StagedFiles, { staged: files.staged, onRemove: files.remove, onOpen: onView }),
      files.can ? (
        u3(
          "input",
          {
            ref: picker,
            type: "file",
            multiple: true,
            accept: client.accept(),
            class: "wps-attachments-input",
            tabIndex: -1,
            "aria-hidden": "true",
            onChange: (event) => {
              var _a;
              files.add(Array.from((_a = event.currentTarget.files) != null ? _a : []));
              event.currentTarget.value = "";
            }
          }
        )
      ) : null,
      u3(
        ComposerRow,
        {
          hostRef: host2,
          editableRef: field,
          onInput,
          onKeyDown,
          onPaste,
          placeholder: placeholder != null ? placeholder : __2("Write a message", "evo-support"),
          maxLength: MESSAGE_LENGTH,
          charCount: words.length,
          limited: true,
          onSend: send,
          canSend,
          hasContent: words.length > 0 || files.staged.length > 0,
          sending: files.uploading,
          attachCount: files.staged.filter((s3) => s3.status !== "error").length,
          onAttachClick: files.can ? () => {
            var _a;
            return (_a = picker.current) == null ? void 0 : _a.click();
          } : void 0,
          attachLabel: __2("Attach a photo or file", "evo-support"),
          sendLabel: __2("Send", "evo-support"),
          canRecordVoice: false,
          canRecordVideo: false
        }
      ),
      dragging ? u3(DropStrip, { over: true }) : null
    ] });
  }

  // ── packages/widget/src/panel/icons.tsx
  var svg = (size, stroke, children) => u3("svg", { width: size, height: size, viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", "stroke-width": stroke, "stroke-linecap": "round", "stroke-linejoin": "round", "aria-hidden": "true", children });
  var Close = ({ size = 22, stroke = 2 }) => svg(size, stroke, [u3("path", { d: "M18 6 6 18" }), u3("path", { d: "m6 6 12 12" })]);
  var ChevronDown = ({ size = 20, stroke = 2 }) => svg(size, stroke, u3("path", { d: "m6 9 6 6 6-6" }));
  var ChevronLeft = ({ size = 22, stroke = 2 }) => svg(size, stroke, u3("path", { d: "m15 18-6-6 6-6" }));
  var Phone = ({ size = 18, stroke = 2 }) => svg(size, stroke, u3("path", { d: "M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" }));
  var Video = ({ size = 19, stroke = 2 }) => svg(size, stroke, [u3("path", { d: "m22 8-6 4 6 4V8Z" }), u3("rect", { x: "2", y: "6", width: "14", height: "12", rx: "2" })]);
  var Send = ({ size = 17, stroke = 2 }) => svg(size, stroke, [u3("path", { d: "m22 2-7 20-4-9-9-4Z" }), u3("path", { d: "M22 2 11 13" })]);
  var Mail = ({ size = 12, stroke = 2 }) => svg(size, stroke, [u3("rect", { width: "20", height: "16", x: "2", y: "4", rx: "2" }), u3("path", { d: "m22 7-10 6L2 7" })]);
  var Clock = ({ size = 18, stroke = 2 }) => svg(size, stroke, [u3("circle", { cx: "12", cy: "12", r: "10" }), u3("path", { d: "M12 6v6l4 2" })]);
  var HangUp = ({ size = 17, stroke = 2 }) => svg(size, stroke, [u3("path", { d: "M10.68 13.31a16 16 0 0 0 3.41 2.6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7 2 2 0 0 1 1.72 2v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.42 19.42 0 0 1-3.33-2.67m-2.67-3.34a19.79 19.79 0 0 1-3.07-8.63A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91" }), u3("path", { d: "M22 2 2 22" })]);
  var Monitor = ({ size = 18, stroke = 2 }) => svg(size, stroke, [u3("rect", { width: "20", height: "14", x: "2", y: "3", rx: "2" }), u3("path", { d: "M8 21h8" }), u3("path", { d: "M12 17v4" })]);
  var Sharing = ({ size = 16, stroke = 2 }) => svg(size, stroke, [u3("rect", { width: "20", height: "14", x: "2", y: "3", rx: "2" }), u3("path", { d: "M8 21h8" }), u3("path", { d: "M12 17v4" }), u3("circle", { cx: "12", cy: "10", r: "2.5", fill: "currentColor" })]);
  var Speaker = ({ size = 15, stroke = 2 }) => svg(size, stroke, [u3("path", { d: "M11 4.7a.7.7 0 0 0-1.2-.5L6.4 7.6A1.4 1.4 0 0 1 5.4 8H3a1 1 0 0 0-1 1v6a1 1 0 0 0 1 1h2.4a1.4 1.4 0 0 1 1 .4l3.4 3.4a.7.7 0 0 0 1.2-.5z" }), u3("path", { d: "M16 9a5 5 0 0 1 0 6" }), u3("path", { d: "M19.4 18.4a9 9 0 0 0 0-12.8" })]);
  var SoundOn = ({ size = 18, stroke = 2 }) => svg(size, stroke, [u3("path", { d: "M11 5 6 9H2v6h4l5 4V5Z" }), u3("path", { d: "M15.54 8.46a5 5 0 0 1 0 7.07" })]);
  var SoundOff = ({ size = 18, stroke = 2 }) => svg(size, stroke, [u3("path", { d: "M11 5 6 9H2v6h4l5 4V5Z" }), u3("path", { d: "m22 9-6 6" }), u3("path", { d: "m16 9 6 6" })]);
  var File2 = ({ size = 18, stroke = 2 }) => svg(size, stroke, [u3("path", { d: "M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" }), u3("path", { d: "M14 2v4a2 2 0 0 0 2 2h4" })]);
  var Alert = ({ size = 16, stroke = 2 }) => svg(size, stroke, [u3("circle", { cx: "12", cy: "12", r: "10" }), u3("line", { x1: "12", x2: "12", y1: "8", y2: "12" }), u3("line", { x1: "12", x2: "12.01", y1: "16", y2: "16" })]);
  var Search = ({ size = 18, stroke = 2 }) => svg(size, stroke, [u3("circle", { cx: "11", cy: "11", r: "8" }), u3("path", { d: "m21 21-4.3-4.3" })]);
  var Chat = ({ size = 18, stroke = 2 }) => svg(size, stroke, u3("path", { d: "M7.9 20A9 9 0 1 0 4 16.1L2 22Z" }));
  var ArrowUpRight = ({ size = 12, stroke = 2.2 }) => svg(size, stroke, [u3("path", { d: "M7 17 17 7" }), u3("path", { d: "M8 7h9v9" })]);
  var Book = ({ size = 18, stroke = 2 }) => svg(size, stroke, [u3("path", { d: "M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" })]);
  var Plus = ({ size = 18, stroke = 2 }) => svg(size, stroke, [u3("path", { d: "M5 12h14" }), u3("path", { d: "M12 5v14" })]);
  var ThumbUp = ({ size = 18, stroke = 2 }) => svg(size, stroke, [u3("path", { d: "M7 10v12" }), u3("path", { d: "M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z" })]);
  var ThumbDown = ({ size = 18, stroke = 2 }) => svg(size, stroke, [u3("path", { d: "M17 14V2" }), u3("path", { d: "M9 18.12 10 14H4.17a2 2 0 0 1-1.92-2.56l2.33-8A2 2 0 0 1 6.5 2H20a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-2.76a2 2 0 0 0-1.79 1.11L12 22a3.13 3.13 0 0 1-3-3.88Z" })]);
  var Spinner = ({ size = 15, stroke = 2.4 }) => svg(size, stroke, u3("path", { d: "M21 12a9 9 0 1 1-6.22-8.56" }));
  var Check = ({ size = 15, stroke = 2.4 }) => svg(size, stroke, u3("path", { d: "M20 6 9 17l-5-5" }));
  var Calendar = ({ size = 17, stroke = 2.2 }) => svg(size, stroke, [u3("rect", { x: "3", y: "4", width: "18", height: "18", rx: "2" }), u3("path", { d: "M16 2v4M8 2v4M3 10h18" })]);
  var Pointer = ({ size = 18, stroke = 2 }) => svg(size, stroke, [u3("path", { d: "m3 3 7.07 16.97 2.51-7.39 7.39-2.51L3 3z" }), u3("path", { d: "m13 13 6 6" })]);
  var Maximize = ({ size = 18, stroke = 2 }) => svg(size, stroke, [u3("path", { d: "M15 3h6v6" }), u3("path", { d: "M9 21H3v-6" }), u3("path", { d: "m21 3-7 7" }), u3("path", { d: "m3 21 7-7" })]);
  var Minimize = ({ size = 18, stroke = 2 }) => svg(size, stroke, [u3("path", { d: "M4 14h6v6" }), u3("path", { d: "M20 10h-6V4" }), u3("path", { d: "m14 10 7-7" }), u3("path", { d: "m3 21 7-7" })]);
  var PopOut = ({ size = 18, stroke = 2 }) => svg(size, stroke, [u3("path", { d: "M15 3h6v6" }), u3("path", { d: "M10 14 21 3" }), u3("path", { d: "M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" })]);

  // ── packages/widget/src/panel/views.tsx
  function whoReacted(key, who, team, fallback, locale) {
    const others = who.filter((person) => !person.startsWith("v")).map((person) => {
      var _a;
      return firstNameOf((_a = team.find((m3) => "u" + m3.id === person)) != null ? _a : fallback);
    });
    return reactionLabel(key, who.some((person) => person.startsWith("v")), others, locale);
  }
  function panelLine(text, at, key) {
    return { id: 0, conversation: 0, key, author: { type: "system", id: 0, name: "", avatar: "", title: "" }, kind: "event", text: "", meta: { type: "panel", text }, at, reactions: {} };
  }
  function lineText(message, locale) {
    var _a;
    return message.meta.type === "panel" ? String((_a = message.meta.text) != null ? _a : "") : visitorEventText(message, locale);
  }
  var PANEL_ASSISTANT = { background: "var(--bsp-ai-bg)", ink: "var(--bsp-ai-ink)" };
  var lettersOf = (face) => avatarLetters(face, PANEL_ASSISTANT);
  function Avatar2({ author, size = 28, presence, logo }) {
    return u3(AvatarFace, { user: kitPerson(author), size, letters: logo ? void 0 : lettersOf(author), presence: presence != null ? presence : null, showOffline: true, decorative: true });
  }
  function Faces({ faces, size, dot, max = 2 }) {
    return u3(
      AvatarStack,
      {
        users: faces.map(kitPerson),
        size,
        max,
        avatar: (_3, i3) => ({ letters: lettersOf(faces[i3]), decorative: true, presence: i3 === 0 ? dot != null ? dot : null : null, showOffline: true, presenceRing: "var(--bsp-head-ring, var(--bsp-accent))" })
      }
    );
  }
  var memberAuthor = (member) => {
    var _a;
    return { type: "team", id: member.id, name: member.name, avatar: member.photo, title: (_a = member.title) != null ? _a : "", order: member.order, as: member.as };
  };
  function RichText({ text }) {
    const parts = text.split(/(https?:\/\/[^\s<]+[^\s<.,:;"')\]!?])/g);
    return u3(S, { children: parts.map((part, i3) => i3 % 2 === 1 ? u3("a", { href: part, target: "_blank", rel: "noopener noreferrer nofollow", children: part }, i3) : part) });
  }
  function MessageList(props) {
    var _a, _b, _c;
    const list = A2(null);
    const atBottom = A2(true);
    const last = props.messages[props.messages.length - 1];
    _2(() => {
      const el = list.current;
      const own2 = (last == null ? void 0 : last.author.type) === "visitor" && last.state === "sending";
      if (el && (atBottom.current || own2)) {
        el.scrollTop = el.scrollHeight;
        atBottom.current = true;
      }
    }, [last == null ? void 0 : last.key, last == null ? void 0 : last.text, last == null ? void 0 : last.state, props.typing.length, props.status, props.children]);
    h2(() => {
      const el = list.current;
      if (!el || typeof ResizeObserver === "undefined") return void 0;
      const watch = new ResizeObserver(() => {
        if (atBottom.current && el.clientHeight > 0) el.scrollTop = el.scrollHeight;
      });
      watch.observe(el);
      return () => watch.disconnect();
    }, []);
    const onScroll = () => {
      const el = list.current;
      if (!el) return;
      atBottom.current = el.scrollHeight - el.scrollTop - el.clientHeight < 40;
      if (el.scrollTop < 60 && props.more && !props.loadingOlder) {
        props.onOlder();
      }
    };
    const shown = props.messages.filter((m3) => m3.kind !== "event" || m3.meta.type === "tool_call" || lineText(m3) !== "");
    const days = daysOf(shown);
    const face = props.phone ? 30 : 28;
    const [tapped, setTapped] = d2("");
    const closers = {};
    let closer = "";
    for (const m3 of props.messages) {
      if (m3.kind === "event" && m3.meta.type === "closed") {
        const names2 = (_a = m3.meta.names) != null ? _a : {};
        closer = firstNameOf((_c = names2[String((_b = m3.meta.by) != null ? _b : 0)]) != null ? _c : "");
      } else if (m3.kind === "event" && m3.meta.type === "rated") {
        closers[m3.key] = closer;
      }
    }
    const typing = props.typing.map((author) => {
      var _a2;
      const name = firstNameOf(author);
      const writing = name ? sprintf3(_x2("%s is writing", "Someone is typing", "evo-support"), name) : "";
      const words = author.type === "bot" ? (_a2 = props.status) != null ? _a2 : "" : writing;
      return u3("div", { class: "bsp-typing", role: "status", children: u3(TypingPinned, { avatar: u3(Avatar2, { author, size: face }), status: words || void 0, children: u3("span", { class: "bsp-dots", ...writing && !words ? { role: "img", "aria-label": writing } : { "aria-hidden": "true" }, children: u3(TypingDots, {}) }) }) }, "t" + author.type + author.id);
    });
    return u3("div", { class: "bsp-list-wrap", children: [
      u3("div", { class: "bsp-list", ref: list, onScroll, role: "log", "aria-live": "polite", "aria-relevant": "additions", "data-typing": typing.length ? "list" : void 0, children: [
        props.top,
        props.more ? u3("button", { type: "button", class: "bsp-older", onClick: props.onOlder, disabled: props.loadingOlder, children: props.loadingOlder ? __2("Loading…", "evo-support") : __2("Earlier messages", "evo-support") }) : null,
        shown.length === 0 && !props.more && !props.top && !props.children ? u3(EmptyThread, { title: __2("A new chat", "evo-support"), text: __2("Write a message, and the team answers here.", "evo-support") }) : null,
        days.map((day) => u3(S, { children: [
          u3(DaySeparator, { label: chatDayOf(day.at, Date.now(), props.locale), title: fullDayOf(day.at, props.locale) }),
          stacksOf(day.items, senderOf).map((run) => run.line ? run.items.map((m3) => {
            var _a2;
            return u3(Line, { message: m3, locale: props.locale, closer: (_a2 = closers[m3.key]) != null ? _a2 : "", onCancel: props.onCancel }, m3.key);
          }) : u3(Stack, { author: run.items[0].author, face, children: run.items.map((m3) => u3(MessageRow, { message: m3, tapped: tapped === m3.key, onTap: () => setTapped(tapped === m3.key ? "" : m3.key), ...props }, m3.key)) }, "s" + run.items[0].key))
        ] }, "d" + day.at)),
        props.children
      ] }),
      typing
    ] });
  }
  var senderOf = (m3) => m3.author.type + m3.author.id;
  function daysOf(messages) {
    const days = [];
    for (const m3 of messages) {
      const key = new Date(m3.at || Date.now()).toDateString();
      const day = days[days.length - 1];
      if (day && day.key === key) day.items.push(m3);
      else days.push({ at: m3.at || Date.now(), key, items: [m3] });
    }
    return days;
  }
  function SourceCard({ source }) {
    let host2 = "";
    try {
      host2 = source.url ? new URL(source.url).hostname : "";
    } catch {
    }
    const name = host2 && source.label.endsWith(", " + host2) ? source.label.slice(0, -(host2.length + 2)) : source.label;
    const site = host2.replace(/^www\./, "");
    const body = u3(S, { children: [
      u3("span", { class: "bsp-chip-icon", children: u3(File2, { size: 15 }) }),
      u3("span", { class: "bsp-chip-text", children: [
        u3("span", { class: "bsp-chip-name", children: name }),
        source.base || site ? u3("span", { class: "bsp-chip-host", children: [
          source.base ? u3(S, { children: [
            u3("span", { class: "bsp-sq", style: { background: source.color }, "aria-hidden": "true" }),
            source.base
          ] }) : null,
          source.base && site ? " · " : "",
          site
        ] }) : null
      ] }),
      source.url ? u3(ArrowUpRight, { size: 14 }) : null
    ] });
    return source.url ? u3("a", { class: "bsp-chip", href: source.url, target: "_blank", rel: "noopener noreferrer", children: body }) : u3("span", { class: "bsp-chip", children: body });
  }
  function Line({ message, locale, closer, onCancel }) {
    var _a, _b, _c;
    if (message.meta.type === "tool_call" && message.meta.call) {
      return u3(RequestCard, { card: message.meta.call, onCancel });
    }
    if (message.meta.type === "rated" && closer) {
      return u3(RatedCard, { name: closer, rating: message.meta.rating === "bad" ? "bad" : "good", note: String((_a = message.meta.text) != null ? _a : "").trim() !== "" });
    }
    if (message.meta.type === "moved") {
      const by = movedBy(message);
      return u3("div", { class: "bsp-move", role: "status", children: [
        u3("span", { class: "bsp-move-dot", style: { background: String((_b = message.meta.color) != null ? _b : "") }, "aria-hidden": "true" }),
        u3("span", { children: [
          u3("strong", { children: lineText(message, locale) }),
          by ? u3("span", { children: by }) : null
        ] })
      ] });
    }
    return u3(SystemRow, { type: String((_c = message.meta.type) != null ? _c : ""), icon: null, title: message.at ? fullStampOf(message.at, locale) : void 0, children: lineText(message, locale) });
  }
  function RequestCard({ card, onCancel }) {
    const waiting = card.state === "waiting";
    return u3(
      ActionCard,
      {
        live: true,
        tone: waiting ? "waiting" : card.state === "approved" ? "done" : "plain",
        icon: u3(Calendar, {}),
        title: card.line,
        subtitle: card.summary || void 0,
        state: card.word,
        line: card.text,
        actions: waiting && onCancel ? u3("button", { type: "button", class: "bsp-plain", onClick: () => onCancel(card.id), children: __2("Cancel this request", "evo-support") }) : void 0
      }
    );
  }
  function Stack({ author, face, children }) {
    const mine = author.type === "visitor";
    const bot = author.type === "bot";
    return u3(
      MessageStack,
      {
        isMe: mine,
        side: mine ? "right" : "left",
        bubble: "filled",
        avatar: mine ? void 0 : u3(Avatar2, { author, size: face }),
        name: mine || !author.name ? void 0 : u3("span", { class: "wps-name", children: [
          author.name,
          bot ? u3("span", { class: "bsp-ai", children: _x2("AI", "The badge beside the assistant", "evo-support") }) : null
        ] }),
        children
      }
    );
  }
  function Meta({ words, at, locale, lead, tick, after }) {
    return u3(
      MessageMeta,
      {
        variant: "below",
        pieces: (interactive) => u3(S, { children: [
          u3(MetaPieces, { interactive, translation: lead, time: { label: words, title: at ? fullStampOf(at, locale) : "" }, status: tick }),
          after
        ] })
      }
    );
  }
  function MessageRow({ message, readByOther, team, locale, onRetry, onReact, onSource, onView, tapped, onTap }) {
    var _a, _b, _c, _d;
    const files = (_a = message.meta.files) != null ? _a : [];
    const shown = files.length ? u3(MessageFiles, { files: files.map(kitFile), hosts: fileHosts(files), attached: !!message.text, onOpen: onView != null ? onView : (() => void 0) }) : null;
    const email = message.kind === "email" || message.meta.via === "email";
    const now = _x2("Now", "A message just sent", "evo-support");
    const time = message.at ? stampOf(message.at, Date.now(), locale) : now;
    const reactable = message.author.type === "team" && message.id > 0;
    const pills = u3(Reactions, { message, team, locale, onReact: reactable ? onReact : void 0 });
    const text = message.text ? u3(MessageText, { after: pills, children: u3("span", { class: "bsp-text", children: u3(RichText, { text: message.text }) }) }) : null;
    const after = message.text ? void 0 : pills;
    const joined = { "data-has-files": shown && 1, "data-has-text": +!!message.text };
    if (message.author.type === "visitor") {
      const state = message.state;
      const delivery = deliveryOf(message, readByOther);
      let meta;
      if (delivery === "failed") {
        const words = _x2("Not sent", "A message that could not be sent", "evo-support");
        meta = u3(
          Meta,
          {
            words,
            at: message.at,
            locale,
            lead: u3(StatusTick, { status: "failed", label: words, interactive: false }),
            after: u3("button", { type: "button", class: "bsp-retry", onClick: () => onRetry(message.key), children: __2("Retry", "evo-support") })
          }
        );
      } else if (delivery === "queued") {
        const words = __2("Waiting to send", "evo-support");
        meta = u3(Meta, { words, at: message.at, locale, lead: u3(StatusTick, { status: "queued", label: words, interactive: false }) });
      } else if (delivery === "sending") {
        meta = u3(Meta, { words: sprintf3(_x2("%1$s · %2$s", "A message, its time and whether it was read", "evo-support"), now, __2("Sending…", "evo-support")), at: 0, locale });
      } else {
        meta = u3(
          Meta,
          {
            words: email ? sprintf3(
              _x2("%s · by email", "A message that came by email, its time", "evo-support"),
              time
            ) : sprintf3(_x2("%1$s · %2$s", "A message, its time and whether it was read", "evo-support"), time, delivery === "seen" ? __2("Read", "evo-support") : __2("Sent", "evo-support")),
            at: message.at,
            locale,
            lead: email ? u3(Mail, {}) : void 0
          }
        );
      }
      return u3(MessageBody, { isMe: true, ...joined, "data-state": state && state !== "sent" ? state : void 0, after, children: [
        shown,
        text,
        meta
      ] });
    }
    const sources = (_b = message.meta.sources) != null ? _b : [];
    const articles = onSource ? sources.filter((source) => {
      var _a2;
      return ((_a2 = source.article) != null ? _a2 : 0) > 0;
    }) : [];
    const others = sources.filter((source) => !articles.includes(source));
    const mine = (_d = Object.entries((_c = message.reactions) != null ? _c : {}).find(([, who]) => who.some((person) => person.startsWith("v")))) == null ? void 0 : _d[0];
    const tap = (event) => {
      if (!event.target.closest('a, button, [role="button"], [role="img"]')) onTap();
    };
    return u3(MessageBody, { isMe: false, after, ...joined, ...reactable ? { "data-actions": tapped ? "reactions" : void 0, onClick: tap } : {}, children: [
      shown,
      text,
      others.length > 0 && !message.meta.streaming ? u3("div", { class: "bsp-sources is-cards", role: "group", "aria-label": _x2("Sources of this answer", "The sources of an answer", "evo-support"), children: others.map((source) => u3(SourceCard, { source }, source.label)) }) : null,
      articles.length > 0 && !message.meta.streaming ? u3("div", { class: "bsp-sources", children: articles.map((source) => u3("button", { type: "button", class: "bsp-source", onClick: () => onSource(source), children: [
        u3(Book, { size: 15 }),
        source.label
      ] }, source.label)) }) : null,
      email && message.at ? u3(Meta, { words: sprintf3(_x2("%s · by email", "A message that came by email, its time", "evo-support"), time), at: message.at, locale, lead: u3(Mail, {}) }) : null,
      reactable ? u3(
        ReactionPicker,
        {
          keys: REACTION_KEYS,
          mine,
          label: __2("React to this message", "evo-support"),
          labelOf: reactionName,
          onPick: (key) => onReact(message, key === mine ? "" : key)
        }
      ) : null
    ] });
  }
  function Reactions({ message, team, locale, onReact }) {
    const picked = pickedReactions(message.reactions);
    if (picked.length === 0) return null;
    return u3(ReactionPills, { children: picked.map(([key, who]) => {
      const you = who.some((person) => person.startsWith("v"));
      return u3(
        ReactionPill,
        {
          emoji: emojiOf(key),
          count: who.length,
          mine: you,
          label: whoReacted(key, who, team, message.author.name, locale),
          onClick: onReact ? () => onReact(message, you ? "" : key) : void 0
        },
        key
      );
    }) });
  }
  var refusedEmail = (failed) => failed instanceof ApiError && failed.code === "evo_support_email_member" ? failed.message : "";
  function EmailCard({ names: names2, onSave }) {
    const [email, setEmail] = d2("");
    const [busy, setBusy] = d2(false);
    const [error, setError] = d2("");
    const [suggest, setSuggest] = d2("");
    const [tried, setTried] = d2("");
    const form = A2(null);
    _2(() => {
      var _a, _b;
      if (error) (_b = (_a = form.current) == null ? void 0 : _a.scrollIntoView) == null ? void 0 : _b.call(_a, { block: "nearest" });
    }, [error, suggest]);
    const save = async (value) => {
      setBusy(true);
      try {
        await onSave(value);
      } catch (failed) {
        setError(refusedEmail(failed) || __2("The email could not be saved. Try again.", "evo-support"));
      } finally {
        setBusy(false);
      }
    };
    const submit = async (event) => {
      event.preventDefault();
      const value = email.trim();
      if (!looksLikeEmail(value)) {
        setSuggest("");
        setError(__2("This address looks wrong. Check it and send it again.", "evo-support"));
        return;
      }
      const better = suggestEmail(value);
      if (better && tried !== value) {
        setTried(value);
        setSuggest(better);
        setError(sprintf3(_x2("This address looks wrong. Did you mean %s?", "An email address", "evo-support"), better));
        return;
      }
      setError("");
      setSuggest("");
      await save(value);
    };
    return u3("form", { class: "bsp-card", ref: form, onSubmit: submit, noValidate: true, children: [
      u3("p", { class: "bsp-card-title", children: __2("Where should the team reply?", "evo-support") }),
      u3("p", { class: "bsp-card-text", children: names2 ? sprintf3(
        _x2("%s will answer when they are back, here and by email.", "Names of the team", "evo-support"),
        names2
      ) : __2("The team will answer when they are back, here and by email.", "evo-support") }),
      u3("label", { for: "bsp-email", class: "bsp-hidden", children: __2("Your email", "evo-support") }),
      u3(
        "input",
        {
          id: "bsp-email",
          class: "bsp-input" + (error ? " is-invalid" : ""),
          type: "email",
          inputMode: "email",
          autocomplete: "email",
          placeholder: __2("you@example.com", "evo-support"),
          value: email,
          "aria-invalid": error ? "true" : "false",
          "aria-describedby": error ? "bsp-email-error" : void 0,
          onInput: (e3) => {
            setEmail(e3.target.value);
            setError("");
            setSuggest("");
          }
        }
      ),
      error ? u3("p", { class: "bsp-error", id: "bsp-email-error", role: "alert", children: [
        u3(Alert, { size: 15 }),
        error
      ] }) : null,
      suggest ? u3("button", { type: "button", class: "bsp-secondary", disabled: busy, onClick: () => {
        setEmail(suggest);
        setError("");
        setSuggest("");
        void save(suggest);
      }, children: sprintf3(_x2("Use %s", "A suggested email address", "evo-support"), suggest) }) : null,
      u3("button", { type: "submit", class: "bsp-primary", disabled: busy, children: suggest ? __2("Keep it as typed", "evo-support") : __2("Send it to the team", "evo-support") })
    ] });
  }
  function FileNotice({ text, onDismiss }) {
    return u3("div", { class: "bsp-file-notice", role: "alert", children: [
      u3(File2, { size: 18 }),
      u3("span", { class: "bsp-file-notice-text", children: text }),
      u3("button", { type: "button", class: "bsp-file-notice-close", "aria-label": __2("Dismiss", "evo-support"), onClick: onDismiss, children: u3(Close, { size: 18 }) })
    ] });
  }
  function RatingCard({ name, author, onRate, onSkip, rated, picked = "" }) {
    const [verdict, setVerdict] = d2(picked);
    const [text, setText] = d2("");
    const [done, setDone] = d2(rated ? { rating: rated, note: false } : null);
    h2(() => {
      if (rated && !done) setDone({ rating: rated, note: false });
    }, [rated]);
    const finish = async (withNote) => {
      if (!verdict) return;
      const note = withNote ? text.trim() : "";
      setDone({ rating: verdict, note: note !== "" });
      try {
        await onRate(verdict, note);
      } catch {
      }
    };
    if (done) {
      return u3(RatedCard, { name, rating: done.rating, note: done.note });
    }
    return u3("section", { class: "bsp-card bsp-rating", "aria-label": __2("Rate the help", "evo-support"), children: [
      u3("button", { type: "button", class: "bsp-rating-skip", "aria-label": __2("Skip the rating", "evo-support"), onClick: onSkip, children: u3(Close, { size: 18 }) }),
      u3("div", { class: "bsp-rating-head is-asking", children: [
        u3(Avatar2, { author, size: 32 }),
        u3("span", { class: "bsp-card-title bsp-rating-title", children: sprintf3(
          _x2("How was the help from %s?", "The rating, who closed the chat", "evo-support"),
          name
        ) })
      ] }),
      u3("div", { class: "bsp-rate-row", children: [
        u3("button", { type: "button", class: "bsp-rate", "aria-pressed": verdict === "good", onClick: () => setVerdict("good"), children: [
          u3(ThumbUp, {}),
          __2("Good", "evo-support")
        ] }),
        u3("button", { type: "button", class: "bsp-rate", "aria-pressed": verdict === "bad", onClick: () => setVerdict("bad"), children: [
          u3(ThumbDown, {}),
          __2("Not good", "evo-support")
        ] })
      ] }),
      verdict ? u3("form", { class: "bsp-rating-form", onSubmit: (e3) => {
        e3.preventDefault();
        void finish(true);
      }, children: [
        u3("label", { for: "bsp-rating-text", class: "bsp-rating-label", children: [
          verdict === "good" ? __2("Anything to add?", "evo-support") : __2("What could be better?", "evo-support"),
          " ",
          u3("span", { children: __2("Optional", "evo-support") })
        ] }),
        u3("textarea", { id: "bsp-rating-text", class: "bsp-textarea", rows: 3, value: text, onInput: (e3) => setText(e3.target.value) }),
        u3("div", { class: "bsp-rating-actions", children: [
          u3("button", { type: "button", class: "bsp-text-btn", onClick: () => void finish(false), children: __2("Skip", "evo-support") }),
          u3("button", { type: "submit", class: "bsp-rating-send", children: __2("Send", "evo-support") })
        ] })
      ] }) : null
    ] });
  }
  function RatedCard({ name, rating, note }) {
    return u3("section", { class: "bsp-card bsp-rating bsp-rated is-done", "aria-label": __2("Rate the help", "evo-support"), children: u3("div", { class: "bsp-rating-head", children: [
      u3("span", { class: "bsp-rated-icon", "aria-hidden": "true", children: rating === "good" ? u3(ThumbUp, { size: 16 }) : u3(ThumbDown, { size: 16 }) }),
      u3("span", { class: "bsp-rated-text", children: [
        u3("span", { class: "bsp-card-title bsp-rating-title", children: sprintf3(
          _x2("Thanks, %s sees your answer", "After the rating, who closed the chat", "evo-support"),
          name
        ) }),
        u3("span", { class: "bsp-rated-line", children: [
          rating === "good" ? __2("Good", "evo-support") : __2("Not good", "evo-support"),
          note ? __2(", with your note", "evo-support") : ""
        ] })
      ] })
    ] }) });
  }
  function usePhone() {
    const query = typeof window !== "undefined" && window.matchMedia ? window.matchMedia("(max-width: 600px)") : null;
    const [phone, setPhone] = d2(query ? query.matches : false);
    h2(() => {
      var _a;
      if (!query) return void 0;
      const change = () => setPhone(query.matches);
      (_a = query.addEventListener) == null ? void 0 : _a.call(query, "change", change);
      return () => {
        var _a2;
        return (_a2 = query.removeEventListener) == null ? void 0 : _a2.call(query, "change", change);
      };
    }, []);
    return phone;
  }
  function useStored(key) {
    const read2 = () => {
      try {
        return window.localStorage.getItem(key) === "1";
      } catch {
        return false;
      }
    };
    const [value, setValue] = d2(read2);
    h2(() => setValue(read2()), [key]);
    return [value, () => {
      try {
        window.localStorage.setItem(key, "1");
      } catch {
      }
      setValue(true);
    }];
  }

  // ── packages/widget/src/panel/hours.ts
  function daysFrom(now, at) {
    const start = (t3) => {
      const d3 = new Date(t3);
      return new Date(d3.getFullYear(), d3.getMonth(), d3.getDate()).getTime();
    };
    return Math.round((start(at) - start(now)) / 864e5);
  }
  function outsideHours(hours, now = Date.now()) {
    return !hours.week.some((range) => now >= range.from && now < range.to);
  }
  function nextOpening(hours, now = Date.now()) {
    var _a, _b;
    if (hours.next > now) {
      return hours.next;
    }
    return (_b = (_a = hours.week.find((range) => range.from > now)) == null ? void 0 : _a.from) != null ? _b : 0;
  }
  function isToday(at, now = Date.now()) {
    return daysFrom(now, at) === 0;
  }
  function backWhen(at, now = Date.now(), locale) {
    const time = timeOf(at, locale);
    const days = daysFrom(now, at);
    if (days <= 0) {
      return sprintf3(
        _x2("today at %s", "When the team is back", "evo-support"),
        time
      );
    }
    if (days === 1) {
      return sprintf3(_x2("tomorrow at %s", "When the team is back", "evo-support"), time);
    }
    return sprintf3(
      _x2("on %1$s at %2$s", "When the team is back: a weekday, a time", "evo-support"),
      new Date(at).toLocaleDateString(locale, { weekday: "long" }),
      time
    );
  }
  function hoursLine(hours, now = Date.now(), locale) {
    const next = nextOpening(hours, now);
    return next && hours.line ? hours.line.split("{time}").join(backWhen(next, now, locale)) : "";
  }
  function weekLine(hours, locale) {
    const byDay = new Map();
    for (const range of hours.week) {
      const day = new Date(range.from);
      const index = (day.getDay() + 6) % 7;
      if (!byDay.has(index)) {
        byDay.set(index, { name: day.toLocaleDateString(locale, { weekday: "long" }), from: timeOf(range.from, locale), to: timeOf(range.to, locale) });
      }
    }
    const days = [...byDay.entries()].sort((a3, b2) => a3[0] - b2[0]);
    const parts = [];
    for (let i3 = 0; i3 < days.length; ) {
      const [index, first] = days[i3];
      let j4 = i3;
      while (j4 + 1 < days.length && days[j4 + 1][0] === index + (j4 + 1 - i3) && days[j4 + 1][1].from === first.from && days[j4 + 1][1].to === first.to) {
        j4++;
      }
      const which = i3 === j4 ? first.name : sprintf3(
        _x2("%1$s to %2$s", "Office hours: from one day to another", "evo-support"),
        first.name,
        days[j4][1].name
      );
      parts.push(sprintf3(
        _x2("%1$s %2$s to %3$s", "Office hours: the days, from a time, to a time", "evo-support"),
        which,
        first.from,
        first.to
      ));
      i3 = j4 + 1;
    }
    return parts.length ? sprintf3(
      _x2("%s, in your time", "Office hours, written in the visitor time", "evo-support"),
      parts.join(", ")
    ) : "";
  }

  // ── packages/widget/src/panel/invite.tsx
  var firstOf = (name) => {
    var _a;
    return (_a = name.trim().split(/\s+/)[0]) != null ? _a : name;
  };
  function InviteCard({ client, state }) {
    var _a;
    const [draft, setDraft] = d2("");
    const invitation = state.invite;
    if (!invitation || !state.card) {
      return null;
    }
    const config = client.config;
    const bot = invitation.from === "assistant" || !invitation.user;
    const name = bot ? config.bot.name : firstOf(invitation.user.name);
    const ready2 = draft.trim() !== "";
    const answer = (event) => {
      event.preventDefault();
      if (!ready2) return;
      client.answerInvite(draft);
      setDraft("");
    };
    return u3("section", { class: "bsp-invite", "aria-label": __2("Invitation to chat", "evo-support"), dir: config.rtl ? "rtl" : "ltr", children: [
      u3("div", { class: "bsp-invite__top", children: [
        u3("span", { class: "bsp-invite__face", children: u3(Avatar2, { author: bot ? { type: "bot", id: 0, name, avatar: (_a = config.bot.photo) != null ? _a : "" } : { type: "team", id: invitation.user.id, name: invitation.user.name, avatar: invitation.user.photo, order: invitation.user.order }, size: 40, presence: "online" }) }),
        u3("span", { class: "bsp-invite__who", children: [
          u3("span", { class: "bsp-invite__name", children: [
            name,
            bot ? u3("span", { class: "bsp-ai", children: _x2("AI", "A badge: the assistant", "evo-support") }) : null
          ] }),
          u3("span", { class: "bsp-invite__line", children: bot ? sprintf3(
            _x2("%s, answers at once", "An invitation from the assistant: the site", "evo-support"),
            config.site
          ) : sprintf3(
            _x2("%s, online now", "An invitation from a team member: the site", "evo-support"),
            config.site
          ) })
        ] }),
        u3("button", { type: "button", class: "bsp-invite__close", "aria-label": __2("Close the invitation", "evo-support"), onClick: () => client.closeCard(), children: u3(Close, { size: 18 }) })
      ] }),
      u3("p", { class: "bsp-invite__text", children: invitation.text }),
      u3("form", { class: "bsp-invite__reply", onSubmit: answer, children: [
        u3("label", { for: "bsp-invite-reply", class: "bsp-hidden", children: bot ? __2("Reply", "evo-support") : sprintf3(
          _x2("Reply to %s", "An invitation: the team member", "evo-support"),
          name
        ) }),
        u3(
          "input",
          {
            id: "bsp-invite-reply",
            type: "text",
            autoComplete: "off",
            value: draft,
            placeholder: bot ? __2("Reply", "evo-support") : sprintf3(_x2("Reply to %s", "An invitation: the team member", "evo-support"), name),
            onInput: (event) => setDraft(event.target.value)
          }
        ),
        u3("button", { type: "submit", class: "bsp-invite__send" + (ready2 ? " is-ready" : ""), "aria-label": __2("Send", "evo-support"), children: u3(Send, { size: 17 }) })
      ] })
    ] });
  }
  function invitationLines(invitation, client) {
    var _a, _b;
    const config = client.config;
    const bot = invitation.from === "assistant" || !invitation.user;
    const user = invitation.user;
    const now = Date.now();
    return [
      {
        id: 0,
        conversation: 0,
        key: "invite-event",
        author: { type: "system", id: 0, name: "", avatar: "", title: "" },
        kind: "event",
        text: "",
        meta: { type: "invited", by: bot ? 0 : user.id, visitor: config.site, page: invitation.page, names: bot ? {} : { [String(user.id)]: user.name } },
        at: now,
        reactions: {}
      },
      {
        id: 0,
        conversation: 0,
        key: "invite-text",
        author: bot ? { type: "bot", id: 0, name: config.bot.name, avatar: (_a = config.bot.photo) != null ? _a : "", title: "" } : { type: "team", id: user.id, name: user.name, avatar: user.photo, title: (_b = user.title) != null ? _b : "", order: user.order },
        kind: "text",
        text: invitation.text,
        meta: {},
        at: now,
        reactions: {}
      }
    ];
  }

  // ── packages/widget/src/panel/call.tsx
  var NO_CALLS = new Store(IDLE_CALL);
  var callStore = (client) => {
    var _a, _b;
    return (_b = (_a = client.calls) == null ? void 0 : _a.view) != null ? _b : NO_CALLS;
  };
  function callMember(call, state, conversation) {
    var _a, _b;
    const id = Number(call.peerId);
    return (_b = state.team.find((m3) => m3.id === id)) != null ? _b : (conversation == null ? void 0 : conversation.member) ? (_a = state.team.find((m3) => m3.id === conversation.member.id)) != null ? _a : null : null;
  }
  function callName(call, member) {
    return firstNameOf(call.peer || (member == null ? void 0 : member.name) || "");
  }
  function callStatus(call, name) {
    if (call.phase === "live" && name) {
      return sprintf3(
        _x2("In a call with %s", "The header, a team member", "evo-support"),
        name
      );
    }
    if (call.phase === "incoming") {
      return sprintf3(
        _x2("%s is calling you", "The header, a team member", "evo-support"),
        name
      );
    }
    return null;
  }
  function callable(client, call, conversation, team) {
    var _a, _b;
    if (!client.calls || !((_a = client.config.calls) == null ? void 0 : _a.visitor) || !(conversation == null ? void 0 : conversation.member) || conversation.status === "closed" || call.phase !== "idle") {
      return null;
    }
    const member = team.find((m3) => m3.id === conversation.member.id);
    return (member == null ? void 0 : member.online) && ((_b = member.calls) != null ? _b : conversation.member.calls) ? member : null;
  }
  function CallStrip({ client, call, conversation, team }) {
    const member = callable(client, call, conversation, team);
    if (!member) return null;
    const allowed = client.config.calls;
    const name = firstNameOf(member);
    return (
      u3("div", { class: "bsp-call-strip", role: "group", "aria-label": sprintf3(
        _x2("Call %s", "The strip under the header, a team member", "evo-support"),
        name
      ), children: [
        u3("button", { type: "button", class: "bsp-call-strip-btn", "aria-label": __2("Voice call", "evo-support"), onClick: () => client.callTeam("audio"), children: [
          u3(Phone, { size: 15 }),
          u3("span", { children: _x2("Call", "The strip under the header: a voice call", "evo-support") })
        ] }),
        allowed.video ? u3("button", { type: "button", class: "bsp-call-strip-btn", "aria-label": __2("Video call", "evo-support"), onClick: () => client.callTeam("video"), children: [
          u3(Video, { size: 16 }),
          u3("span", { children: _x2("Video", "The strip under the header: a video call", "evo-support") })
        ] }) : null,
        allowed.screen && client.calls.canShare() ? u3("button", { type: "button", class: "bsp-call-strip-btn", "aria-label": __2("Share your screen in a call", "evo-support"), onClick: () => client.callTeam("audio", true), children: [
          u3(Monitor, { size: 16 }),
          u3("span", { children: _x2("Share screen", "The strip under the header: a call to share the screen", "evo-support") })
        ] }) : null
      ] })
    );
  }
  function yourShare(what) {
    if (what === "tab") return _x2("this tab", "What the visitor shares", "evo-support");
    if (what === "window") return _x2("a window", "What a visitor shares", "evo-support");
    return _x2("your screen", "What the visitor shares", "evo-support");
  }
  function CallSpot({ client, author, name }) {
    const calls = client.calls;
    const spot = A2(null);
    const call = calls.screenCall();
    h2(() => {
      var _a, _b;
      const host2 = spot.current;
      if (!call || !host2) return void 0;
      let letGo = null;
      let gone = false;
      void loadCallScreen((_b = (_a = client.config.calls) == null ? void 0 : _a.script) != null ? _b : "").then((script) => {
        if (gone) return;
        if (!script) {
          calls.end();
          return;
        }
        letGo = script.mount(host2, {
          call,
          peer: { name: author.name, avatar: author.avatar, letters: lettersOf(author) },
          close: () => void 0,
          handle: (handle) => calls.attachScreen(handle),
          words: kitWords()
        });
      });
      return () => {
        gone = true;
        letGo == null ? void 0 : letGo();
        calls.attachScreen(null);
      };
    }, [call]);
    return u3("div", { class: "bsp-call", ref: spot, role: "region", "aria-label": sprintf3(
      _x2("Call with %s", "The call, a team member", "evo-support"),
      name || client.config.site
    ) });
  }
  var callAuthor = (client, call, member) => member ? memberAuthor(member) : { type: "team", id: 0, name: call.peer || client.config.site, avatar: "", title: "" };
  function Ringing({ client, call, member, card = false }) {
    var _a;
    const calls = client.calls;
    const name = callName(call, member);
    const accept = (video) => card ? client.answerRing(video) : void calls.accept(video);
    const title = sprintf3(
      _x2("%s is calling", "A call ringing, a team member", "evo-support"),
      name
    );
    return u3("div", { class: "bsp-ring" + (card ? " bsp-invite bsp-ring-card" : ""), role: "alertdialog", "aria-label": title, dir: client.config.rtl ? "rtl" : "ltr", children: [
      u3("span", { class: "bsp-ring-face", children: [
        u3("span", { class: "bsp-ring-wave" }),
        u3("span", { class: "bsp-ring-wave is-late" }),
        u3(Avatar2, { author: callAuthor(client, call, member), size: 68 })
      ] }),
      u3("span", { class: "bsp-ring-texts", children: [
        u3("strong", { children: title }),
        u3("span", { children: call.kind === "video" ? sprintf3(
          _x2("Video call from %s", "A call ringing, the site", "evo-support"),
          client.config.site
        ) : sprintf3(
          _x2("Voice call from %s", "A call ringing, the site", "evo-support"),
          client.config.site
        ) }),
        u3("span", { class: "bsp-ring-state", children: [
          u3(Speaker, {}),
          __2("Ringing", "evo-support")
        ] })
      ] }),
      u3("span", { class: "bsp-ring-row", children: [
        u3("button", { type: "button", class: "bsp-pill-call is-decline", onClick: () => void calls.decline(), children: [
          u3(HangUp, { size: 16 }),
          __2("Decline", "evo-support")
        ] }),
        u3("button", { type: "button", class: "bsp-pill-call is-accept", onClick: () => accept(false), children: [
          u3(Phone, { size: 16 }),
          __2("Accept", "evo-support")
        ] })
      ] }),
      ((_a = client.config.calls) == null ? void 0 : _a.video) ? u3("button", { type: "button", class: "bsp-pill-call is-video", onClick: () => accept(true), children: [
        u3(Video, { size: 17 }),
        __2("Accept with video", "evo-support")
      ] }) : null
    ] });
  }
  function RingCard({ client, state }) {
    const call = callStore(client).get();
    if (!state.ring || !client.calls || call.phase !== "incoming") return null;
    return u3(Ringing, { client, call, member: callMember(call, state, client.model.store.get().conversation), card: true });
  }
  function CallBlock({ client, call, member }) {
    const calls = client.calls;
    if (!calls || call.phase === "idle") return null;
    const name = callName(call, member);
    const author = callAuthor(client, call, member);
    if (call.phase === "incoming") {
      return u3(Ringing, { client, call, member });
    }
    if (!call.drawn) {
      return u3("div", { class: "bsp-call-waiting", role: "status", children: [
        u3("span", { class: "bsp-call-line", children: name ? sprintf3(
          _x2("Calling %s…", "The call bar, a team member", "evo-support"),
          name
        ) : __2("Calling the team…", "evo-support") }),
        u3("button", { type: "button", class: "bsp-round is-end", "aria-label": __2("End the call", "evo-support"), onClick: () => calls.end(), children: u3(HangUp, {}) })
      ] });
    }
    return u3(S, { children: [
      u3(CallSpot, { client, author, name }),
      call.sharing ? u3("div", { class: "bsp-sharing", children: [
        u3(Sharing, {}),
        u3("span", { children: sprintf3(
          _x2("You are sharing %1$s with %2$s", "The sharing bar: what, a team member", "evo-support"),
          yourShare(call.sharing),
          name
        ) }),
        u3("button", { type: "button", onClick: () => calls.stopShare(), children: __2("Stop", "evo-support") })
      ] }) : null
    ] });
  }
  function ScreenAskCard({ client, name, own: own2 = false }) {
    const title = own2 ? sprintf3(
      _x2("Share your screen with %s", "A team member, the visitor called to share", "evo-support"),
      name
    ) : sprintf3(
      _x2("%s asks to see your screen", "A team member", "evo-support"),
      name
    );
    return u3("div", { class: "bsp-card bsp-screen-ask", role: "group", "aria-label": title, children: [
      u3("span", { class: "bsp-screen-ask-head", children: [
        u3("span", { class: "bsp-screen-ask-icon", children: u3(Monitor, {}) }),
        u3("p", { class: "bsp-card-title", children: title })
      ] }),
      u3("p", { class: "bsp-card-text", children: sprintf3(
        _x2("%s sees only what you choose: this tab, a window or your whole screen. You can stop at any time.", "A team member", "evo-support"),
        name
      ) }),
      u3("span", { class: "bsp-card-row", children: [
        u3("button", { type: "button", class: "bsp-primary", onClick: () => void client.shareScreen(), children: __2("Share your screen", "evo-support") }),
        u3("button", { type: "button", class: "bsp-plain", onClick: () => client.refuseScreen(), children: __2("Not now", "evo-support") })
      ] })
    ] });
  }

  // ── packages/widget/src/panel/guide-client.ts
  var QUIET_FOR = 6e4;
  var TAB_KEY = "evo-support-tab";
  var guides = new WeakMap();
  function guideOf(client, options = {}) {
    const config = client.config.cobrowse;
    if (!config) return null;
    let guide = guides.get(client);
    if (!guide) {
      guide = new VisitorGuide(client, config, options);
      guides.set(client, guide);
      guide.start();
    }
    return guide;
  }
  var VisitorGuide = class {
    constructor(client, config, options = {}) {
      this.client = client;
      this.config = config;
      this.options = options;
      this.conversation = 0;
      this.room = null;
      this.realtime = null;
      this.page = null;
      this.heardAt = 0;
      this.watch = null;
      this.joining = 0;
      this.onLs = (data2) => {
        var _a, _b, _c;
        for (const event of (_a = data2 == null ? void 0 : data2.events) != null ? _a : []) {
          if (event.type === SESSION_EVENT && Number((_b = event.data) == null ? void 0 : _b.conversation) === this.conversation && ((_c = event.data) == null ? void 0 : _c.session)) this.apply(event.data.session);
        }
      };
      this.onGuide = (data2, meta) => this.heard(data2, meta);
      this.loading = null;
      this.starting = false;
      this.tab = this.tabId();
      this.store = new Store({ session: { ...NO_SESSION }, here: false, open: client.host.isOpen(), busy: false });
    }
    now() {
      var _a, _b, _c;
      return (_c = (_b = (_a = this.options).now) == null ? void 0 : _b.call(_a)) != null ? _c : Date.now();
    }
    start() {
      this.client.state.subscribe(() => this.follow());
      this.client.host.onToggle((open) => this.store.set((s3) => s3.open === open ? s3 : { ...s3, open }));
      this.follow();
    }
    phone() {
      if (this.options.phone) return this.options.phone();
      return typeof window !== "undefined" && !!window.matchMedia && window.matchMedia("(max-width: 600px)").matches;
    }
    member() {
      var _a;
      const id = this.store.get().session.member;
      return (_a = this.client.state.get().team.find((m3) => m3.id === id)) != null ? _a : null;
    }
    name() {
      var _a, _b;
      const session = this.store.get().session;
      return firstNameOf((_b = (_a = this.member()) == null ? void 0 : _a.name) != null ? _b : "") || session.name;
    }
    look() {
      var _a, _b;
      const member = this.member();
      const colors = teamColors((_a = member == null ? void 0 : member.order) != null ? _a : 0);
      const name = this.name();
      return { name, initials: initials(name, "team"), background: colors.background, ink: colors.ink, photo: (_b = member == null ? void 0 : member.photo) != null ? _b : "" };
    }
    tabId(keep) {
      const storage = this.options.storage !== void 0 ? this.options.storage : (() => {
        try {
          return window.sessionStorage;
        } catch {
          return null;
        }
      })();
      try {
        if (keep) storage == null ? void 0 : storage.setItem(TAB_KEY, keep);
        return (storage == null ? void 0 : storage.getItem(TAB_KEY)) || randomId();
      } catch {
        return randomId();
      }
    }
    follow() {
      const id = this.client.state.get().current;
      if (id === this.conversation) return;
      this.leave();
      this.conversation = id;
      this.token = void 0;
      this.apply({ ...NO_SESSION, conversation: id });
      if (id) {
        if (!this.client.config.realtime) void this.refresh();
        void this.join(id);
      }
    }
    async refresh() {
      const id = this.conversation;
      if (!id) return;
      try {
        const answer = await this.client.api.get("chat/cobrowse", { conversation: id });
        if (id === this.conversation) this.took(answer);
      } catch {
      }
    }
    took(answer) {
      var _a;
      this.token = (_a = answer.link) == null ? void 0 : _a.token;
      this.apply(answer.session);
    }
    rooms() {
      if (this.options.rooms) return this.options.rooms();
      const page = this.client.config.realtime;
      if (!page) return Promise.resolve(null);
      return new Promise((resolve) => {
        const ready2 = () => this.client.transport instanceof CloudTransport;
        const visitor = registryOf(this.client.config);
        const go = () => void loadRooms(page, visitor ? visitor.headers() : {}, this.client.config.website && visitor ? () => visitor.token() : void 0).then(resolve, () => resolve(null));
        if (ready2()) return go();
        const timer = window.setInterval(() => {
          if (!this.conversation) {
            window.clearInterval(timer);
            resolve(null);
          } else if (ready2()) {
            window.clearInterval(timer);
            go();
          }
        }, 1e3);
      });
    }
    async join(id) {
      const attempt = ++this.joining;
      const rooms = await this.rooms();
      if (!rooms || attempt !== this.joining || id !== this.conversation) return;
      const room = rooms.join(cloudRoom("c" + id));
      room.on("ls", this.onLs);
      room.on(GUIDE_EVENT, this.onGuide);
      this.room = room;
      this.realtime = rooms;
      void this.refresh();
    }
    leave() {
      var _a, _b;
      this.joining++;
      (_a = this.room) == null ? void 0 : _a.off("ls", this.onLs);
      (_b = this.room) == null ? void 0 : _b.off(GUIDE_EVENT, this.onGuide);
      this.room = null;
      this.stopPage();
    }
    heard(frame, meta) {
      var _a, _b;
      const state = this.store.get();
      if (!state.here || !frame || String((_a = meta == null ? void 0 : meta.from) != null ? _a : "") !== String(state.session.member)) return;
      this.heardAt = this.now();
      (_b = this.page) == null ? void 0 : _b.guide(frame);
    }
    apply(session) {
      var _a;
      const before = this.store.get().session;
      if (session.conversation && session.conversation !== this.conversation) return;
      const here = session.state === "on" && !!session.tab && session.tab === this.tab;
      this.store.set((s3) => ({ ...s3, session, here }));
      if (session.state === "asked" && before.state !== "asked") {
        if (this.client.state.get().screen !== "chat") void this.client.open(this.conversation).catch(() => void 0);
        this.client.showSection("chat");
        if (!this.client.host.isOpen()) this.client.host.setOpen(true);
      }
      if (here && session.control === "asked" && before.control !== "asked" && this.phone() && this.client.host.isOpen()) this.client.host.setOpen(false);
      if (here) {
        this.startPage();
        (_a = this.page) == null ? void 0 : _a.setControl(session.control === "on");
      } else {
        this.stopPage();
      }
    }
    engine() {
      if (this.options.page) return Promise.resolve(this.options.page);
      const made = () => window.evoSupportGuidePage ? (options) => new window.evoSupportGuidePage(options) : null;
      if (window.evoSupportGuidePage || !this.config.script) return Promise.resolve(made());
      if (!this.loading) {
        this.loading = new Promise((resolve, reject) => {
          const tag = document.createElement("script");
          tag.src = this.config.script;
          tag.async = true;
          tag.onload = () => resolve();
          tag.onerror = () => reject(new Error(this.config.script));
          document.head.appendChild(tag);
        }).catch(() => {
          this.loading = null;
        });
      }
      return this.loading.then(made);
    }
    startPage() {
      if (this.page || this.starting) return;
      this.starting = true;
      void this.engine().then((make) => {
        this.starting = false;
        if (!make || this.page || !this.store.get().here) return;
        this.runPage(make);
      });
    }
    runPage(make) {
      const options = {
        rules: { hide: validSelectors(this.config.hide), pay: validSelectors(this.config.pay) },
        send: (frame) => {
          var _a;
          return (_a = this.room) == null ? void 0 : _a.volatile.emit(PAGE_EVENT, frame);
        },
        member: () => this.look(),
        onTakeBack: () => void this.takeBack(),
        host: () => {
          var _a;
          return (_a = this.client.host.shadow.host) != null ? _a : null;
        },
        title: this.client.config.page.title,
        hiddenLabel: () => sprintf3(
          _x2("Hidden from %s", "A badge on a part of the page a team member cannot see", "evo-support"),
          this.name()
        ),
        rooms: () => this.realtime,
        token: async () => {
          if (!this.token) await this.refresh();
          return this.token;
        },
        heard: () => {
          this.heardAt = this.now();
        }
      };
      this.page = make(options);
      this.page.start();
      this.page.setControl(this.store.get().session.control === "on");
      this.heardAt = this.now();
      this.watch = setInterval(() => {
        if (this.store.get().here && this.now() - this.heardAt > QUIET_FOR) void this.step("quiet");
      }, 1e4);
    }
    stopPage() {
      var _a;
      (_a = this.page) == null ? void 0 : _a.stop();
      this.page = null;
      if (this.watch) clearInterval(this.watch);
      this.watch = null;
    }
    async step(action) {
      var _a;
      const id = this.conversation;
      if (!id) return false;
      this.store.set((s3) => ({ ...s3, busy: true }));
      this.tabId(this.tab);
      try {
        const answer = await this.client.api.post("chat/cobrowse", { conversation: id, action, tab: this.tab });
        this.took(answer);
        this.client.transport.poke();
        return true;
      } catch (error) {
        const session = (_a = error.data) == null ? void 0 : _a.session;
        if (session) this.apply(session);
        return false;
      } finally {
        this.store.set((s3) => ({ ...s3, busy: false }));
      }
    }
    async show() {
      if (await this.step("show") && this.phone()) this.client.host.setOpen(false);
    }
    refuse() {
      return this.step("refuse");
    }
    async letControl() {
      if (await this.step("let") && this.phone()) this.client.host.setOpen(false);
    }
    keepControl() {
      return this.step("keep");
    }
    takeBack() {
      var _a;
      if (this.store.get().session.control !== "on") return Promise.resolve(false);
      (_a = this.page) == null ? void 0 : _a.setControl(false);
      this.store.set((s3) => ({ ...s3, session: { ...s3.session, control: "none" } }));
      return this.step("take_back");
    }
    async stop() {
      this.stopPage();
      await this.step("stop");
      if (!this.client.host.isOpen()) this.client.host.setOpen(true);
    }
  };

  // ── packages/widget/src/panel/guide-styles.ts
  var GUIDE_STYLES = `
.bsp-guide-strip {
    position: fixed; top: 0; left: 0; right: 0; z-index: 2147483003; box-sizing: border-box; height: 48px;
    padding: 2px 4px 2px 14px; display: flex; align-items: center; gap: 10px;
    background: #1F2937; color: #FFFFFF; font-family: inherit; font-size: 14px; font-weight: 600; line-height: 1.3;
    -webkit-font-smoothing: antialiased; text-align: start;
}
.bsp-guide-strip.is-guiding { background: #B45309; }
.bsp-guide-strip svg { flex-shrink: 0; }
.bsp-guide-strip span { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.bsp-guide-strip button {
    height: 44px; padding: 0 14px; border-radius: 10px; border: 1px solid rgba(255, 255, 255, 0.6); background: transparent;
    color: #FFFFFF; font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; flex-shrink: 0;
}
.bsp-guide-strip button:focus-visible { outline: 2px solid #FFFFFF; outline-offset: 2px; }
@media (min-width: 601px) {
    .bsp-guide-strip { top: 12px; left: 50%; right: auto; transform: translateX(-50%); width: min(520px, calc(100vw - 32px)); border-radius: 12px; box-shadow: 0 10px 28px rgba(17, 24, 39, 0.22); }
}

.bsp-guide-card { gap: 12px; animation: bsp-in 0.3s cubic-bezier(.16, 1, .3, 1); }
.bsp-guide-card .bsp-card-title { display: flex; align-items: center; gap: 10px; font-size: 15px; font-weight: 600; }
.bsp-guide-card .bsp-card-text { font-size: 14px; line-height: 1.5; color: var(--bsp-ink-3); }
.bsp-panel.is-phone .bsp-guide-card .bsp-card-text { font-size: 14px; }
.bsp-guide-eye { width: 36px; height: 36px; border-radius: 50%; background: #EFF6FF; color: var(--bsp-accent); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.bsp-guide-row { display: flex; gap: 8px; }
.bsp-guide-row button { flex: 1; height: 48px; border-radius: 12px; font: inherit; font-size: 15px; font-weight: 600; cursor: pointer; }
.bsp-guide-no { background: var(--bsp-bg); color: var(--bsp-accent); border: 1px solid var(--bsp-accent); }
.bsp-guide-yes { background: var(--bsp-accent); color: #FFFFFF; border: none; }
.bsp-guide-row button[disabled] { opacity: 0.6; cursor: default; }
.bsp-panel:not(.is-phone) .bsp-guide-row button { height: 40px; border-radius: 10px; font-size: 14px; }
.bsp-panel:not(.is-phone) .bsp-guide-card .bsp-card-title { font-size: 14px; }
.bsp-panel:not(.is-phone) .bsp-guide-card .bsp-card-text { font-size: 13px; }

.bsp-guide-float { gap: 12px; }
.bsp-guide-float .bsp-card-title { display: flex; align-items: center; gap: 10px; margin: 0; font-size: 15px; font-weight: 600; color: var(--bsp-ink); }
.bsp-guide-float .bsp-card-text { margin: 0; font-size: 14px; line-height: 1.5; color: var(--bsp-ink-3); }
.bsp-guide-float .wps-avatar-letters { font-size: 13px; }
@media (max-width: 600px) {
    .bsp-guide-float { bottom: 76px; box-shadow: 0 18px 48px rgba(17, 24, 39, 0.22), 0 1px 3px rgba(17, 24, 39, 0.08); left: 12px; right: 12px; }
}

.bsp-guide-bar {
    --bsp-bg: #FFFFFF; --bsp-ink: #111827; --bsp-ink-3: #4B5563; --bsp-line: #E5E7EB;
    position: fixed; left: 0; right: 0; bottom: 0; z-index: 2147483002; box-sizing: border-box; height: 64px; width: 100%;
    padding: 0 10px 0 16px; display: flex; align-items: center; gap: 12px; text-align: start; cursor: pointer;
    color: var(--bsp-ink); background: var(--bsp-bg); border: none; border-top: 1px solid var(--bsp-line); box-shadow: 0 -6px 18px rgba(17, 24, 39, 0.08);
    font-family: inherit; font-size: 14px; line-height: 1.35; -webkit-font-smoothing: antialiased;
}
.bsp-guide-bar .wps-avatar-letters { font-size: 12px; }
.bsp-guide-bar-text { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 1px; }
.bsp-guide-bar-text strong { font-size: 14px; font-weight: 600; }
.bsp-guide-bar-text span { font-size: 13px; color: var(--bsp-ink-3); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.bsp-guide-bar-up { width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; color: var(--bsp-accent); flex-shrink: 0; }
/* Dark by the scheme on the host: the one the admin chose for the website, never the device of the visitor (decision 9, bubble.ts). */
:host([data-scheme="dark"]) .bsp-guide-bar { --bsp-bg: #111827; --bsp-ink: #F9FAFB; --bsp-ink-3: #D1D5DB; --bsp-line: #374151; }
@media (prefers-reduced-motion: reduce) { .bsp-guide-float, .bsp-guide-card { animation: none; } }
`;

  // ── packages/widget/src/panel/guide.tsx
  var Eye = ({ size = 18 }) => u3("svg", { width: size, height: size, viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", "stroke-width": "2", "stroke-linecap": "round", "stroke-linejoin": "round", "aria-hidden": "true", children: [
    u3("path", { d: "M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" }),
    u3("circle", { cx: "12", cy: "12", r: "3" })
  ] });
  var ChevronUp = () => u3("svg", { width: "22", height: "22", viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", "stroke-width": "2", "stroke-linecap": "round", "stroke-linejoin": "round", "aria-hidden": "true", children: u3("path", { d: "m18 15-6-6-6 6" }) });
  function useStore(store) {
    const [, redraw] = d2(0);
    const value = store.get();
    const drawn = A2(value);
    drawn.current = value;
    h2(() => {
      const off = store.subscribe(() => redraw((n2) => n2 + 1));
      if (store.get() !== drawn.current) redraw((n2) => n2 + 1);
      return off;
    }, [store]);
    return value;
  }
  var NO_GUIDE = new Store({ session: NO_SESSION, here: false, open: false, busy: false });
  function statusOf(guide, state) {
    if (!guide || !state.here || state.session.state !== "on") return null;
    return state.session.control === "on" ? sprintf3(
      _x2("%s is guiding you", "The header and the strip, a team member", "evo-support"),
      guide.name()
    ) : sprintf3(
      _x2("%s sees this page", "The header and the strip, a team member", "evo-support"),
      guide.name()
    );
  }
  function useGuideStatus(client) {
    var _a;
    const guide = guideOf(client);
    const state = useStore((_a = guide == null ? void 0 : guide.store) != null ? _a : NO_GUIDE);
    return statusOf(guide, state);
  }
  function GuideCards({ client }) {
    const guide = guideOf(client);
    if (!guide) return null;
    return u3(Cards, { guide, client });
  }
  function Cards({ guide, client }) {
    const state = useStore(guide.store);
    const view = useStore(client.model.store);
    const session = state.session;
    if (!view.conversation || view.conversation.id !== session.conversation) return null;
    if (session.state === "asked") return u3(SeeCard, { guide });
    if (state.here && session.state === "on" && session.control === "asked") return u3(ControlCard, { guide, floating: false });
    return null;
  }
  function SeeCard({ guide }) {
    const state = useStore(guide.store);
    const name = guide.name();
    const site = guide.client.config.site;
    const title = sprintf3(
      _x2("%s asks to see this page with you", "An ask in the chat, a team member", "evo-support"),
      name
    );
    return u3("div", { class: "bsp-card bsp-guide-card", role: "group", "aria-label": title, children: [
      u3("p", { class: "bsp-card-title", children: [
        u3("span", { class: "bsp-guide-eye", children: u3(Eye, {}) }),
        title
      ] }),
      u3("p", { class: "bsp-card-text", children: guide.phone() ? sprintf3(
        _x2("%1$s sees this page of %2$s as you do, and nothing else on your phone. Card and password fields stay hidden from %1$s.", "An ask in the chat: a team member, the site", "evo-support"),
        name,
        site
      ) : sprintf3(
        _x2("%1$s sees this page of %2$s as you do, and nothing else on your computer. Card and password fields stay hidden from %1$s.", "An ask in the chat: a team member, the site", "evo-support"),
        name,
        site
      ) }),
      u3("span", { class: "bsp-guide-row", children: [
        u3("button", { type: "button", class: "bsp-guide-no", disabled: state.busy, onClick: () => void guide.refuse(), children: __2("Not now", "evo-support") }),
        u3("button", { type: "button", class: "bsp-guide-yes", disabled: state.busy, onClick: () => void guide.show(), children: sprintf3(
          _x2("Show %s", "A button: let a team member see the page", "evo-support"),
          name
        ) })
      ] })
    ] });
  }
  function ControlCard({ guide, floating }) {
    const state = useStore(guide.store);
    const name = guide.name();
    const member = guide.member();
    const title = sprintf3(
      _x2("%s asks to click and type for you", "An ask, a team member", "evo-support"),
      name
    );
    const text = guide.phone() ? sprintf3(
      _x2("You see everything %s does. Touch the page to take it back.", "An ask, a team member", "evo-support"),
      name
    ) : sprintf3(
      _x2("You see everything %s does. Click or type on the page to take it back.", "An ask, a team member", "evo-support"),
      name
    );
    const buttons = u3("span", { class: "bsp-guide-row", children: [
      u3("button", { type: "button", class: "bsp-guide-no", disabled: state.busy, onClick: () => void guide.keepControl(), children: __2("Not now", "evo-support") }),
      u3("button", { type: "button", class: "bsp-guide-yes", disabled: state.busy, onClick: () => void guide.letControl(), children: sprintf3(
        _x2("Let %s", "A button: let a team member click and type on the page", "evo-support"),
        name
      ) })
    ] });
    if (floating) {
      return u3("section", { class: "bsp-invite bsp-guide-float", "aria-label": title, children: [
        u3("p", { class: "bsp-card-title", children: [
          member ? u3(Avatar2, { author: memberAuthor(member), size: 36 }) : null,
          title
        ] }),
        u3("p", { class: "bsp-card-text", children: text }),
        buttons
      ] });
    }
    return u3("div", { class: "bsp-card bsp-guide-card", role: "group", "aria-label": title, children: [
      u3("p", { class: "bsp-card-title", children: title }),
      u3("p", { class: "bsp-card-text", children: text }),
      buttons
    ] });
  }
  function lastLine(guide, client, messages, typing) {
    var _a, _b, _c;
    const name = guide.name();
    const member = guide.store.get().session.member;
    if (typing.includes("u" + member)) {
      return sprintf3(_x2("%s is writing", "Someone is typing", "evo-support"), name);
    }
    for (let i3 = messages.length - 1; i3 >= 0; i3--) {
      const message = messages[i3];
      if (message.kind === "event") {
        const text2 = visitorEventText(message);
        if (text2) return text2;
        continue;
      }
      const text = message.text || ((_c = (_b = (_a = message.meta.files) == null ? void 0 : _a[0]) == null ? void 0 : _b.name) != null ? _c : "");
      if (message.author.type === "visitor") return sprintf3(
        _x2("You: %s", "The chat bar, the last message", "evo-support"),
        text
      );
      const who = message.author.name.trim().split(/\s+/)[0] || client.config.site;
      return sprintf3(
        _x2("%1$s: %2$s", "The chat bar: who wrote, the last message", "evo-support"),
        who,
        text
      );
    }
    return "";
  }
  function GuideLayer({ client }) {
    const guide = guideOf(client);
    if (!guide) return null;
    return u3(Layer, { guide, client });
  }
  var STRIP = 48;
  function pushPage(doc = document, by = STRIP) {
    const view = doc.defaultView;
    const before = view ? parseFloat(view.getComputedStyle(doc.documentElement).marginTop) || 0 : 0;
    const style = doc.createElement("style");
    style.id = "evo-support-guide-push";
    style.textContent = "html{margin-top:" + Math.max(before, by) + "px!important}";
    doc.head.appendChild(style);
    return () => style.remove();
  }
  function Layer({ guide, client }) {
    const state = useStore(guide.store);
    const view = useStore(client.model.store);
    const session = state.session;
    const on2 = state.here && session.state === "on";
    usePhone();
    const phone = guide.phone();
    const name = guide.name();
    const member = guide.member();
    const asking = on2 && session.control === "asked";
    const bar = phone && !state.open && on2;
    h2(() => on2 && phone ? pushPage() : void 0, [on2 && phone]);
    const css = GUIDE_STYLES + (on2 && phone ? ".bsp-panel.is-phone{top:48px}" : "") + (bar ? ".bsp-launcher{display:none!important}" : "");
    return u3(S, { children: [
      u3("style", { children: css }),
      u3("div", { role: "status", "aria-live": "polite", children: on2 ? u3("div", { class: "bsp-guide-strip" + (session.control === "on" ? " is-guiding" : ""), children: [
        session.control === "on" ? u3(Pointer, { size: 18 }) : u3(Eye, {}),
        u3("span", { children: statusOf(guide, state) }),
        session.control === "on" ? u3("button", { type: "button", onClick: () => void guide.takeBack(), children: __2("Take back", "evo-support") }) : u3("button", { type: "button", onClick: () => void guide.stop(), children: __2("Stop", "evo-support") })
      ] }) : null }),
      asking && !state.open ? u3(ControlCard, { guide, floating: true }) : null,
      bar ? u3("button", { type: "button", class: "bsp-guide-bar", "aria-label": sprintf3(
        _x2("Open the chat with %s", "The chat bar, a team member", "evo-support"),
        name
      ), onClick: () => client.host.setOpen(true), children: [
        member ? u3(Avatar2, { author: memberAuthor(member), size: 34 }) : null,
        u3("span", { class: "bsp-guide-bar-text", children: [
          u3("strong", { children: sprintf3(
            _x2("Chat with %s", "The chat bar, a team member", "evo-support"),
            name
          ) }),
          u3("span", { children: lastLine(guide, client, view.messages, view.typing) })
        ] }),
        u3("span", { class: "bsp-guide-bar-up", children: u3(ChevronUp, {}) })
      ] }) : null
    ] });
  }

  // ── packages/widget/src/panel/skeleton.tsx
  var Bar = ({ w: w4 }) => u3("i", { class: "bsp-skel", style: { width: w4 }, "aria-hidden": "true" });
  var Loading = ({ class: name, children }) => u3("div", { class: name, role: "status", "aria-busy": "true", "aria-label": __2("Loading…", "evo-support"), children });
  var Rows = ({ n: n2, class: name }) => u3(Loading, { class: name, children: [...Array(n2)].map((_3, i3) => u3("span", { class: "bsp-skel-row", children: [
    u3(Bar, { w: "60%" }),
    u3(Bar, { w: "90%" })
  ] }, i3)) });
  var ChatShape = () => u3("div", { class: "bsp-chat", children: [
    u3(Loading, { class: "bsp-list", children: ["62%", "44%", "70%"].map((w4) => u3(Bar, { w: w4 }, w4)) }),
    u3("div", { class: "bsp-skel-composer", children: u3(Bar, { w: "100%" }) })
  ] });
  var HomeShape = () => u3("div", { class: "bsp-home", children: [
    u3("div", { class: "bsp-home-hi", children: [
      u3("h2", { children: u3(Bar, { w: "28%" }) }),
      u3("p", { children: u3(Bar, { w: "76%" }) })
    ] }),
    u3(Bar, { w: "100%" }),
    u3(Rows, { n: 1, class: "bsp-earlier" })
  ] });

  // ── packages/widget/src/panel/help.tsx
  var TYPING = 150;
  var SETTLED = 1500;
  function names(list) {
    var _a;
    if (list.length <= 1) {
      return (_a = list[0]) != null ? _a : "";
    }
    return sprintf3(_x2("%1$s and %2$s", "Two names", "evo-support"), list.slice(0, -1).join(", "), list[list.length - 1]);
  }
  function chatLine(bot, online) {
    if (bot) {
      if (online.length === 0) {
        return __2("The assistant answers first, the team replies by email", "evo-support");
      }
      return online.length === 1 ? sprintf3(
        _x2("The assistant answers first, %s is here too", "The Help tab, a team member online", "evo-support"),
        online[0]
      ) : sprintf3(
        _x2("The assistant answers first, %s are here too", "The Help tab, team members online", "evo-support"),
        names(online)
      );
    }
    if (online.length === 0) {
      return __2("The team replies by email", "evo-support");
    }
    return online.length === 1 ? sprintf3(
      _x2("%s is here to answer", "The Help tab, a team member online", "evo-support"),
      online[0]
    ) : sprintf3(
      _x2("%s are here to answer", "The Help tab, team members online", "evo-support"),
      names(online)
    );
  }
  function HelpTab({ api, help, bot, online, page, open, hidden = false, department = 0, onAsk }) {
    var _a, _b;
    const [query, setQuery] = d2("");
    const [popular, setPopular] = d2(null);
    const [found, setFound] = d2(null);
    const [article, setArticle] = d2(null);
    const [failed, setFailed] = d2(false);
    const [feedback, setFeedback] = d2("ask");
    const [missing, setMissing] = d2("");
    const [sending, setSending] = d2(false);
    const asked = A2(0);
    const counted = A2(new Set());
    const top = A2(null);
    const loadHome = () => {
      setFailed(false);
      api.get("help", department ? { department } : {}).then((home) => setPopular(home.popular)).catch(() => setFailed(true));
    };
    h2(loadHome, []);
    h2(() => {
      const trimmed2 = query.trim();
      if (!trimmed2) {
        setFound(null);
        return void 0;
      }
      const ask = ++asked.current;
      const timer = window.setTimeout(() => {
        api.get("help/search", { q: trimmed2, limit: 8, tab: 1 }).then((answer) => {
          if (ask === asked.current) {
            setFound({ query: trimmed2, ...answer });
          }
        }).catch(() => {
          if (ask === asked.current) {
            setFound({ query: trimmed2, articles: [] });
          }
        });
      }, TYPING);
      return () => window.clearTimeout(timer);
    }, [query]);
    h2(() => {
      var _a2, _b2;
      if (!found || found.articles.length + ((_b2 = (_a2 = found.pages) == null ? void 0 : _a2.length) != null ? _b2 : 0) > 0 || counted.current.has(found.query.toLowerCase())) {
        return void 0;
      }
      const timer = window.setTimeout(() => {
        counted.current.add(found.query.toLowerCase());
        void api.post("help/searches", { query: found.query, place: "tab" }).catch(() => void 0);
      }, SETTLED);
      return () => window.clearTimeout(timer);
    }, [found]);
    const articles = A2(new Map());
    const fetchArticle = (id) => {
      let ask = articles.current.get(id);
      if (!ask) {
        ask = api.get(`help/articles/${id}`).then((answer) => answer.article);
        ask.catch(() => articles.current.delete(id));
        articles.current.set(id, ask);
      }
      return ask;
    };
    const show = (id, row) => {
      var _a2, _b2;
      setFeedback("ask");
      setMissing("");
      setArticle(row != null ? row : { id, title: "" });
      (_b2 = (_a2 = top.current) == null ? void 0 : _a2.scrollTo) == null ? void 0 : _b2.call(_a2, { top: 0 });
      fetchArticle(id).then((whole) => setArticle((shown) => (shown == null ? void 0 : shown.id) === id ? whole : shown)).catch(() => {
        setArticle((shown) => (shown == null ? void 0 : shown.id) === id ? null : shown);
        setFailed(true);
      });
      void api.post(`help/articles/${id}/view`, {}).catch(() => void 0);
    };
    h2(() => {
      if (open && open.id > 0) {
        show(open.id);
      }
    }, [open == null ? void 0 : open.key]);
    const where = { place: "tab", page_url: page.url, page_title: page.title, page_type: page.type };
    const vote = (answer) => {
      if (!article) return;
      setFeedback(answer);
      void api.post(`help/articles/${article.id}/vote`, { vote: answer, ...where }).catch(() => void 0);
    };
    const sendMissing = async (event) => {
      event.preventDefault();
      if (!article || !missing.trim() || sending) return;
      setSending(true);
      try {
        await api.post(`help/articles/${article.id}/missing`, { text: missing.trim(), ...where });
      } catch {
      }
      setSending(false);
      setFeedback("sent");
    };
    if (article) {
      const meta = !article.updatedText ? u3(Bar, { w: "45%" }) : article.category ? sprintf3(
        _x2("%1$s · updated %2$s", "An article: its category, the day it was updated", "evo-support"),
        article.category.name,
        article.updatedText
      ) : sprintf3(
        _x2("Updated %s", "An article: the day it was updated", "evo-support"),
        article.updatedText
      );
      return u3("div", { class: "bsp-help bsp-help-article", ref: top, hidden, children: [
        u3("button", { type: "button", class: "bsp-help-back", onClick: () => setArticle(null), children: [
          u3("span", { "aria-hidden": "true", class: "bsp-help-back-icon", children: u3(ChevronLeft, { size: 20 }) }),
          __2("Help", "evo-support")
        ] }),
        u3("h2", { class: "bsp-help-title", children: article.title || u3(Bar, { w: "70%" }) }),
        u3("p", { class: "bsp-help-meta", children: meta }),
        article.html === void 0 ? (
          u3(Loading, { class: "bsp-help-body", children: u3("p", { children: ["100%", "94%", "98%", "62%"].map((w4) => u3(Bar, { w: w4 }, w4)) }) })
        ) : u3("div", { class: "bsp-help-body", dangerouslySetInnerHTML: { __html: article.html } }),
        article.html === void 0 ? null : u3("div", { class: "bsp-help-feedback", children: [
          feedback === "ask" ? u3("div", { class: "bsp-help-question", children: [
            u3("span", { class: "bsp-help-question-label", children: __2("Was this helpful?", "evo-support") }),
            u3("button", { type: "button", class: "bsp-help-pill", onClick: () => vote("yes"), children: __2("Yes", "evo-support") }),
            u3("button", { type: "button", class: "bsp-help-pill", onClick: () => vote("no"), children: __2("No", "evo-support") })
          ] }) : null,
          feedback === "yes" ? u3("p", { class: "bsp-help-thanks", role: "status", children: __2("Thanks, glad it helped.", "evo-support") }) : null,
          feedback === "no" ? u3("form", { class: "bsp-help-missing", onSubmit: sendMissing, children: [
            u3("p", { class: "bsp-help-thanks", role: "status", children: __2("Thanks, the team will make it clearer. Ask below and we answer now.", "evo-support") }),
            u3("label", { for: "bsp-help-missing", children: __2("What was missing?", "evo-support") }),
            u3("textarea", { id: "bsp-help-missing", rows: 2, maxLength: 1e3, value: missing, onInput: (e3) => setMissing(e3.target.value) }),
            u3("button", { type: "submit", class: "bsp-help-pill", disabled: sending || !missing.trim(), children: __2("Send", "evo-support") })
          ] }) : null,
          feedback === "sent" ? u3("p", { class: "bsp-help-thanks", role: "status", children: __2("Thanks. The team sees this beside the article, and fixes what was missing.", "evo-support") }) : null,
          u3("button", { type: "button", class: "bsp-help-pill is-accent", onClick: () => onAsk({ kind: "article", article }), children: __2("Ask about this article", "evo-support") })
        ] })
      ] });
    }
    const trimmed = query.trim();
    const now = found && found.query === trimmed ? found : null;
    const list = trimmed ? (_a = now == null ? void 0 : now.articles) != null ? _a : null : (_b = popular == null ? void 0 : popular.slice(0, 4)) != null ? _b : null;
    const pages = trimmed && (now == null ? void 0 : now.pages) || [];
    const label = !trimmed ? list && list.length > 0 ? help.popular || __2("Popular", "evo-support") : "" : pages.length ? "" : list && list.length > 0 ? __2("Articles", "evo-support") : list ? __2("No article matches yet", "evo-support") : "";
    return u3("div", { class: "bsp-help bsp-help-list", ref: top, hidden, children: [
      u3("h2", { class: "bsp-help-heading", children: __2("How can we help?", "evo-support") }),
      u3("div", { class: "bsp-help-search", children: [
        u3("span", { class: "bsp-help-search-icon", children: u3(Search, { size: 18 }) }),
        u3("label", { for: "bsp-help-q", class: "bsp-hidden", children: __2("Search help", "evo-support") }),
        u3(
          "input",
          {
            id: "bsp-help-q",
            type: "search",
            autocomplete: "off",
            placeholder: __2("Search help", "evo-support"),
            value: query,
            onInput: (e3) => setQuery(e3.target.value)
          }
        )
      ] }),
      failed ? u3("div", { class: "bsp-help-failed", role: "alert", children: [
        u3("span", { children: __2("Help could not load. Try again.", "evo-support") }),
        u3("button", { type: "button", class: "bsp-help-pill", onClick: loadHome, children: __2("Try again", "evo-support") })
      ] }) : null,
      !trimmed && !popular && !failed ? u3(S, { children: [
        u3("span", { class: "bsp-help-label", children: u3(Bar, { w: "64px" }) }),
        u3(Rows, { n: 4, class: "bsp-help-card" })
      ] }) : null,
      label ? u3("span", { class: "bsp-help-label", "aria-live": "polite", children: label }) : null,
      trimmed || list && list.length > 0 ? u3("ul", { class: "bsp-help-card", children: [
        (list != null ? list : []).map((item) => u3("li", { children: u3("button", { type: "button", class: "bsp-help-row", onPointerDown: () => void fetchArticle(item.id), onClick: () => show(item.id, item), children: [
          u3("span", { class: "bsp-help-row-text", children: [
            u3("span", { class: "bsp-help-row-title", children: item.title }),
            item.snippet ? u3("span", { class: "bsp-help-row-snippet", children: [
              item.base ? item.base + " · " : "",
              item.snippet
            ] }) : null
          ] }),
          u3("span", { class: "bsp-help-chevron", "aria-hidden": "true", children: "›" })
        ] }) }, item.id)),
        pages.map((item) => {
          const away = item.host !== location.hostname;
          return u3("li", { children: u3("a", { class: "bsp-help-row", href: item.url, target: away ? "_blank" : void 0, children: [
            u3("span", { class: "bsp-help-row-text", children: [
              u3("span", { class: "bsp-help-row-title", children: [
                item.title,
                away ? " ↗" : ""
              ] }),
              u3("span", { class: "bsp-help-row-snippet", children: item.detail }),
              u3("span", { class: "bsp-help-row-snippet", children: item.snippet })
            ] }),
            u3("span", { class: "bsp-help-chevron", "aria-hidden": "true", children: "›" })
          ] }) }, item.url);
        }),
        trimmed ? u3("li", { children: u3("button", { type: "button", class: "bsp-help-row is-ask", onClick: () => {
          var _a2;
          onAsk({ kind: "search", query: trimmed, article: (_a2 = list == null ? void 0 : list[0]) != null ? _a2 : null });
          setQuery("");
        }, children: [
          u3("span", { class: "bsp-help-row-text", children: [
            u3("span", { class: "bsp-help-row-title", children: bot ? sprintf3(
              _x2("Ask the assistant: “%s”", "The Help tab, what the visitor searched", "evo-support"),
              query
            ) : sprintf3(
              _x2("Ask in the chat: “%s”", "The Help tab, what the visitor searched", "evo-support"),
              query
            ) }),
            u3("span", { class: "bsp-help-row-snippet", children: bot ? help.answers || __2("It answers from our help and your orders", "evo-support") : __2("The team answers in the chat, or by email", "evo-support") })
          ] }),
          u3("span", { class: "bsp-help-chevron", "aria-hidden": "true", children: "›" })
        ] }) }) : null
      ] }) : null,
      u3("div", { class: "bsp-help-chat", children: [
        u3("span", { class: "bsp-help-chat-text", children: [
          u3("span", { class: "bsp-help-chat-title", children: __2("Chat with us", "evo-support") }),
          u3("span", { class: "bsp-help-chat-line", children: chatLine(bot, online) })
        ] }),
        u3("button", { type: "button", class: "bsp-help-pill is-accent", onClick: () => {
          setQuery("");
          onAsk({ kind: "start" });
        }, children: __2("Start", "evo-support") })
      ] }),
      help.url ? u3("a", { class: "bsp-help-all", href: help.url, children: __2("All help articles", "evo-support") }) : null
    ] });
  }
  function SectionTabs({ current: current2, onChange, help, forms }) {
    return u3("nav", { class: "bsp-sections", "aria-label": __2("Chat sections", "evo-support"), children: [
      help ? u3("button", { type: "button", class: "bsp-section", "aria-current": current2 === "help" ? "page" : "false", onClick: () => onChange("help"), children: [
        u3(Book, { size: 22 }),
        __2("Help", "evo-support")
      ] }) : null,
      u3("button", { type: "button", class: "bsp-section", "aria-current": current2 === "chat" ? "page" : "false", onClick: () => onChange("chat"), children: [
        u3(Chat, { size: 22 }),
        __2("Chat", "evo-support")
      ] }),
      forms.map((form) => u3("button", { type: "button", class: "bsp-section", "aria-current": current2 === "#" + form.key ? "page" : "false", onClick: () => onChange("#" + form.key), children: [
        u3(File2, { size: 22 }),
        form.name
      ] }))
    ] });
  }

  // ── packages/widget/src/panel/requests.tsx
  function requestWord(conversation) {
    switch (conversation.request) {
      case "you":
        return __2("Waiting on you", "evo-support");
      case "solved":
        return __2("Solved", "evo-support");
      default:
        return __2("With the team", "evo-support");
    }
  }
  function RequestLine({ conversation }) {
    var _a;
    return u3("span", { class: "bsp-earlier-line", children: [
      u3("span", { class: "bsp-req-chip is-number", children: sprintf3(
        __2("Request %d", "evo-support"),
        (_a = conversation.number) != null ? _a : 0
      ) }),
      u3("span", { class: "bsp-req-chip is-" + (conversation.request || "team"), children: requestWord(conversation) })
    ] });
  }
  function previewOf(last) {
    if (last.author.type === "visitor") return sprintf3(
      __2("You: %s", "evo-support"),
      last.text
    );
    const name = firstNameOf(last.author);
    return name ? sprintf3(
      __2("%1$s: %2$s", "evo-support"),
      name,
      last.text
    ) : last.text;
  }
  function requestPlaceholder(conversation, team) {
    var _a;
    if (conversation.request === "solved") return __2("Write to open it again", "evo-support");
    const member = conversation.member ? (_a = team.find((m3) => m3.id === conversation.member.id)) != null ? _a : conversation.member : null;
    return member ? sprintf3(
      __2("Write to %s", "evo-support"),
      firstNameOf(member)
    ) : __2("Write to the team", "evo-support");
  }
  function stripLine(conversation, days, reopen) {
    const name = conversation.member ? firstNameOf(conversation.member) : "";
    switch (conversation.request) {
      case "you":
        return name ? sprintf3(
          __2("%s asked you something. Answer here or by email.", "evo-support"),
          name
        ) : __2("The team asked you something. Answer here or by email.", "evo-support");
      case "solved": {
        if (reopen === "new") return __2("Writing here starts a new chat.", "evo-support");
        if (days === "always") return __2("Writing here opens it again.", "evo-support");
        const count = Number(days) || 7;
        return sprintf3(
          _n2("Writing here opens it again for %d day.", "Writing here opens it again for %d days.", count, "evo-support"),
          count
        );
      }
      default:
        return name ? sprintf3(
          __2("%s answers here and by email.", "evo-support"),
          name
        ) : __2("The team answers here and by email.", "evo-support");
    }
  }
  function RequestStrip({ conversation, days, reopen, onSolve }) {
    var _a;
    const state = conversation.request || "team";
    return u3("div", { class: "bsp-strip is-" + state, role: "status", children: [
      u3("span", { class: "bsp-strip-text", children: [
        u3("strong", { children: sprintf3(
          __2("Request %1$d · %2$s", "evo-support"),
          (_a = conversation.number) != null ? _a : 0,
          requestWord(conversation)
        ) }),
        u3("span", { children: stripLine(conversation, days, reopen) })
      ] }),
      state === "solved" ? null : u3("button", { type: "button", class: "bsp-strip-btn", onClick: onSolve, children: __2("I am all set", "evo-support") })
    ] });
  }

  // ── packages/widget/src/panel/app.tsx
  function Root({ client }) {
    const state = useStore2(client.state);
    return u3(S, { children: [
      u3(Panel, { client }),
      u3(InviteCard, { client, state }),
      u3(RingCard, { client, state }),
      u3(GuideLayer, { client })
    ] });
  }
  function Side({ client }) {
    const state = useStore2(client.state);
    const [open, setOpen] = d2(client.host.isOpen());
    const helpKept = A2(false);
    h2(() => {
      client.host.onToggle((next) => setOpen(next));
      setOpen(client.host.isOpen());
    }, []);
    const config = client.config;
    const helpShown = config.help.inChat && state.section === "help";
    if (helpShown) helpKept.current = true;
    return u3("section", { class: "bsp-panel bsp-side", "aria-label": __2("Your chats", "evo-support"), dir: config.rtl ? "rtl" : "ltr", children: [
      helpKept.current ? helpTab(client, state, !helpShown) : null,
      helpShown || state.screen === "loading" && state.conversations.length === 0 ? null : u3(Home, { client, state, current: open ? state.current : 0 })
    ] });
  }
  function helpTab(client, state, hidden) {
    var _a, _b, _c, _d;
    const config = client.config;
    return u3(
      HelpTab,
      {
        api: client.api,
        help: config.help,
        bot: botOf(state, client).on,
        online: teamNames((_b = (_a = departmentOf(state)) == null ? void 0 : _a.team) != null ? _b : state.team, true),
        department: (_d = (_c = departmentOf(state)) == null ? void 0 : _c.id) != null ? _d : 0,
        page: { url: config.page.url || window.location.href, title: config.page.title || document.title, type: config.page.type },
        open: state.article,
        hidden,
        onAsk: (asked) => client.ask(asked)
      }
    );
  }
  function useStore2(store) {
    const [, redraw] = d2(0);
    const value = store.get();
    const drawn = A2(value);
    drawn.current = value;
    h2(() => {
      const unsubscribe = store.subscribe(() => redraw((n2) => n2 + 1));
      if (store.get() !== drawn.current) {
        redraw((n2) => n2 + 1);
      }
      return unsubscribe;
    }, [store]);
    return value;
  }
  function namesOf2(names2) {
    var _a;
    if (names2.length <= 1) {
      return (_a = names2[0]) != null ? _a : "";
    }
    if (names2.length === 2) {
      return sprintf3(_x2("%1$s and %2$s", "Two names", "evo-support"), names2[0], names2[1]);
    }
    return sprintf3(_x2("%1$s and %2$s", "Two names", "evo-support"), names2.slice(0, -1).join(", "), names2[names2.length - 1]);
  }
  function orNamesOf(names2) {
    var _a;
    if (names2.length <= 1) {
      return (_a = names2[0]) != null ? _a : "";
    }
    return sprintf3(
      _x2("%1$s or %2$s", "Two names, either of them", "evo-support"),
      names2.slice(0, -1).join(", "),
      names2[names2.length - 1]
    );
  }
  var distinct = (team) => team.filter((m3, i3) => !m3.as || team.findIndex((o4) => o4.as === m3.as) === i3);
  var teamNames = (team, online) => distinct(online ? team.filter((m3) => m3.online) : team).map((m3) => firstNameOf(m3));
  var eventType = (message) => {
    var _a;
    return message.kind === "event" ? String((_a = message.meta.type) != null ? _a : "") : "";
  };
  var isHelpLine = (message) => ["help_article", "help_search", "help_opened"].includes(eventType(message));
  function helpLine(help, at) {
    var _a, _b;
    const meta = "article" in help ? { type: "help_article", article: help.article, title: help.title, url: (_a = help.url) != null ? _a : "", place: (_b = help.place) != null ? _b : "tab" } : "query" in help ? { type: "help_search", query: help.query.trim() } : { type: "help_opened", place: help.from === "tab" ? "tab" : "centre" };
    return { id: 0, conversation: 0, key: "help-line", author: { type: "system", id: 0, name: "", avatar: "", title: "" }, kind: "event", text: "", meta, at, reactions: {} };
  }
  function articleOpening(line, bot, online) {
    var _a, _b;
    const title = String((_a = line.meta.title) != null ? _a : "");
    const text = online.length ? sprintf3(
      _x2("Ask me anything about “%1$s”, or I can bring in %2$s.", "The assistant, in a chat begun from a help article: its title, team members online", "evo-support"),
      title,
      orNamesOf(online.slice(0, 2))
    ) : sprintf3(
      _x2("Ask me anything about “%s”, or I can take a message for the team.", "The assistant, in a chat begun from a help article: its title", "evo-support"),
      title
    );
    const url = String((_b = line.meta.url) != null ? _b : "");
    return {
      id: 0,
      conversation: line.conversation,
      key: "help-opening-" + (line.id || line.key),
      author: { type: "bot", id: 0, name: bot, avatar: "", title: "" },
      kind: "text",
      text,
      meta: { sources: [{ label: title, ...url ? { url } : {}, article: Number(line.meta.article) || 0 }] },
      at: line.at,
      reactions: {}
    };
  }
  function lastWritten(messages) {
    var _a;
    for (let i3 = messages.length - 1; i3 >= 0; i3--) {
      const m3 = messages[i3];
      if (m3.kind !== "event" && !(m3.author.type === "visitor" && !m3.text.trim() && ((_a = m3.meta.files) != null ? _a : []).length > 0)) {
        return { message: m3, index: i3 };
      }
    }
    return { message: void 0, index: -1 };
  }
  function askedForPerson(messages) {
    let lastBot = -1;
    messages.forEach((m3, i3) => {
      if (m3.author.type === "bot" && m3.kind !== "event") lastBot = i3;
    });
    return messages.slice(lastBot + 1).some((m3) => ["handover", "bot_failed"].includes(eventType(m3)));
  }
  function greetingOf(text, first) {
    return text.replace(/\s*\{first name\}/g, first && " " + first).replace(/^[\s,]+|,(?=\s*,)/g, "");
  }
  function botOf(state, client) {
    var _a;
    const department = departmentOf(state);
    if (!department) return client.config.bot;
    return (_a = department.bot) != null ? _a : { on: false, name: "", photo: "", id: 0 };
  }
  function chatHead(state, conversation, messages, client, phone = false, now = Date.now()) {
    var _a, _b;
    const department = state.screen === "chat" ? departmentOf(state) : null;
    if (!department) return headOf(state, conversation, messages, client, phone, now);
    const head = headOf({ ...state, team: department.team, hours: department.hours }, conversation, messages, client, phone, now);
    if (state.picked < 0 && department.id === ((_a = state.offered) == null ? void 0 : _a.start) && ((_b = department.bot) == null ? void 0 : _b.on)) {
      return { ...head, line: sprintf3(
        _x2("%s, and the team when you need it", "The header after Something else: the assistant", "evo-support"),
        department.bot.name
      ) };
    }
    if (head.title && head.dot === "online") return { ...head, line: department.name };
    return { ...head, line: head.line ? department.name + " · " + head.line : department.name };
  }
  function headOf(state, conversation, messages, client, phone, now) {
    var _a, _c, _d, _e, _f;
    const config = client.config;
    const online = state.team.filter((m3) => m3.online);
    const first = (who) => firstNameOf(who);
    const assistant = botOf(state, client);
    const bot = { type: "bot", id: 0, name: assistant.name, avatar: (_a = assistant.photo) != null ? _a : "", title: "" };
    const asTeam = (member2) => {
      var _a2;
      return memberAuthor((_a2 = state.team.find((m3) => m3.id === member2.id)) != null ? _a2 : member2);
    };
    const person = (member2, title = ((_b) => (_b = member2.title) != null ? _b : "")()) => {
      if (online.some((m3) => m3.id === member2.id)) {
        return { faces: [asTeam(member2)], title: member2.name, dot: "online", line: title || __2("Online", "evo-support"), team: false };
      }
      const line = online.length > 0 ? _x2("Away now, the team is here", "The header, the member who has the chat is away", "evo-support") : teamLine(state, config.locale, phone, now);
      return { faces: [asTeam(member2)], title: member2.name, dot: "offline", line, team: false };
    };
    const clickAway = () => sprintf3(
      _x2("The assistant, %s is a click away", "The header, a member online", "evo-support"),
      first(online[0])
    );
    const team = distinct([...state.team].sort((a3, b2) => Number(b2.online) - Number(a3.online))).slice(0, 2).map(memberAuthor);
    const teamHead = () => ({ faces: team.length ? team : assistant.on ? [bot] : [], line: teamLine(state, config.locale, phone, now), team: team.length > 0 });
    if (state.screen === "loading" && state.team.length === 0) {
      const faces = config.faces.slice(0, 2).map((face) => ({ type: "team", id: face.id, name: face.name, avatar: face.photo, title: "", order: face.order }));
      return { faces: faces.length ? faces : assistant.on ? [bot] : [], line: "", team: false };
    }
    if (!conversation && state.invite) {
      const inviter = state.invite.user;
      if (state.invite.from === "team" && inviter) {
        return person(inviter);
      }
      return { faces: [bot], line: online[0] ? clickAway() : teamLine(state, config.locale, phone, now), team: false };
    }
    if ((conversation == null ? void 0 : conversation.status) === "closed" && conversation.closedBy) {
      const closer = state.team.find((m3) => m3.id === conversation.closedBy);
      if (closer) {
        const closed = sprintf3(
          _x2("%s closed the chat", "The header of a closed chat", "evo-support"),
          first(closer)
        );
        return { faces: [memberAuthor(closer)], line: closer.online ? closed + " · " + sprintf3(_x2("%s is online", "The header", "evo-support"), first(closer)) : closed, team: false };
      }
    }
    const member = (conversation == null ? void 0 : conversation.member) ? (_c = state.team.find((m3) => m3.id === conversation.member.id)) != null ? _c : conversation.member : null;
    if (member) return person(member, (_f = (_e = (_d = conversation == null ? void 0 : conversation.member) == null ? void 0 : _d.title) != null ? _e : member.title) != null ? _f : "");
    const begun = messages.find((m3) => m3.kind !== "event");
    if (conversation && assistant.on && online.length > 0 && (begun == null ? void 0 : begun.author.type) === "bot" && !askedForPerson(messages)) {
      return { faces: [bot], line: clickAway(), team: false };
    }
    return teamHead();
  }
  function teamLine(state, locale, phone, now) {
    const names2 = teamNames(state.team, true);
    if (names2.length === 0) {
      const hours = state.hours;
      const next = (hours == null ? void 0 : hours.on) && outsideHours(hours, now) ? nextOpening(hours, now) : 0;
      if (next) {
        return isToday(next, now) ? sprintf3(
          _x2("Away now, back at %s", "The header, a time", "evo-support"),
          timeOf(next, locale)
        ) : sprintf3(
          _x2("Away now, back %s", "The header, when the team is back: tomorrow at 9:00", "evo-support"),
          backWhen(next, now, locale)
        );
      }
      return phone || state.away ? __2("Away now", "evo-support") : __2("We are away now, we reply by email", "evo-support");
    }
    if (names2.length === 1) {
      return sprintf3(_x2("%s is online", "The header", "evo-support"), names2[0]);
    }
    if (names2.length <= 3) {
      return sprintf3(
        _x2("%s are online", "The header, names", "evo-support"),
        namesOf2(names2)
      );
    }
    return sprintf3(
      _n2("%1$s, %2$s and %3$d more are online", "%1$s, %2$s and %3$d more are online", names2.length - 2, "evo-support"),
      names2[0],
      names2[1],
      names2.length - 2
    );
  }
  var MAXIMIZED = "evo-support-max";
  function maximizedKept(set) {
    try {
      if (set === true) window.sessionStorage.setItem(MAXIMIZED, "1");
      if (set === false) window.sessionStorage.removeItem(MAXIMIZED);
      return window.sessionStorage.getItem(MAXIMIZED) === "1";
    } catch {
      return !!set;
    }
  }
  var POPOUT_WINDOW = "evo-support";
  function popOut(client, current2) {
    var _a;
    const url = new URL(client.config.popout, window.location.href);
    if (current2 > 0) url.searchParams.set("evo-support", String(current2));
    const opened = window.open(url.toString(), POPOUT_WINDOW, "popup,width=440,height=720");
    if (!opened) return false;
    (_a = opened.focus) == null ? void 0 : _a.call(opened);
    client.host.setOpen(false);
    return true;
  }
  function Panel({ client }) {
    var _a, _b, _c, _d, _e, _f, _g, _h, _i, _j, _k;
    const state = useStore2(client.state);
    const view = useStore2(client.model.store);
    const phone = usePhone();
    const [open, setOpen] = d2(client.host.isOpen());
    const section = A2(null);
    const config = client.config;
    const helpKept = A2(false);
    const [maxedOn, setMaxedOn] = d2(maximizedKept);
    const setMaxed = (next) => setMaxedOn(maximizedKept(next));
    const maxedRef = A2(false);
    h2(() => {
      client.host.onToggle((next) => setOpen(next));
      setOpen(client.host.isOpen());
    }, []);
    h2(() => {
      var _a2, _b2, _c2;
      if (!open) return void 0;
      const field = phone ? section.current : (_b2 = (_a2 = section.current) == null ? void 0 : _a2.querySelector(".wps-composer__editable, .bsp-field")) != null ? _b2 : section.current;
      field == null ? void 0 : field.focus({ preventScroll: true });
      const key = (event) => {
        var _a3, _b3, _c3;
        if (event.key !== "Escape" || ((_a3 = section.current) == null ? void 0 : _a3.querySelector(".realtime-viewer, .wps-call-wrap--window"))) return;
        if ((_c3 = (_b3 = event.target) == null ? void 0 : _b3.closest) == null ? void 0 : _c3.call(_b3, ".bsp-call")) return;
        if (maxedRef.current) {
          setMaxed(false);
          return;
        }
        if (config.window) return;
        client.host.setOpen(false);
      };
      (_c2 = section.current) == null ? void 0 : _c2.addEventListener("keydown", key);
      return () => {
        var _a3;
        return (_a3 = section.current) == null ? void 0 : _a3.removeEventListener("keydown", key);
      };
    }, [open, state.screen, state.split && state.current]);
    const conversation = state.screen === "chat" ? view.conversation : null;
    const head = chatHead(state, conversation, state.screen === "chat" ? view.messages : [], client, phone);
    const anyOnline = (state.screen === "chat" ? (_b = (_a = departmentOf(state)) == null ? void 0 : _a.team) != null ? _b : state.team : state.team).some((m3) => m3.online);
    const call = useStore2(callStore(client));
    const guided = useGuideStatus(client);
    const inCall = call.phase !== "idle";
    const member = inCall ? callMember(call, state, view.conversation) : null;
    const wide = call.phase === "live" && call.remoteScreen && !phone;
    h2(() => {
      var _a2, _b2;
      if (state.screen !== "loading" && state.current && !((_b2 = (_a2 = client.host).tabSection) == null ? void 0 : _b2.call(_a2)) || state.invite || inCall) client.showSection("chat");
    }, [state.screen === "loading", state.invite, inCall]);
    const helpShown = !state.split && config.help.inChat && state.section === "help";
    if (helpShown) helpKept.current = true;
    const form = state.split ? void 0 : state.forms.find((one) => state.section === "#" + one.key);
    const formKit = window.evoSupportPanelForm;
    const folds = phone && guided !== null;
    const toChoice = !state.split && !helpShown && !form && state.screen === "chat" && !conversation && state.picked !== 0 && view.messages.length === 0;
    const back = toChoice || !state.split && !helpShown && !form && (state.screen === "loading" ? state.landing === "chat" : (state.screen === "chat" || state.screen === "prechat" || state.screen === "choose") && state.conversations.length > 0);
    const listed = !state.split && (state.screen === "home" || state.screen === "loading" && state.landing === "home");
    const inPage = !phone && !config.window && !((_d = (_c = client.host).tabbed) == null ? void 0 : _d.call(_c));
    const canMax = inPage && guided === null && !!config.maximize;
    const maxed = canMax && maxedOn;
    maxedRef.current = maxed;
    const canPop = inPage && guided === null && !inCall && !!config.popout;
    const canSound = !!config.sound && !((_f = (_e = client.host).tabbed) == null ? void 0 : _f.call(_e));
    return u3("section", { ref: section, class: "bsp-panel" + (phone ? " is-phone" : "") + (wide ? " is-wide" : "") + (maxed ? " is-max" : "") + (helpShown ? " is-help" : "") + (listed ? " is-home" : ""), hidden: !open, "aria-label": __2("Live chat", "evo-support"), dir: config.rtl ? "rtl" : "ltr", tabIndex: -1, children: [
      u3("header", { class: "bsp-head" + (back ? " has-back" : ""), children: [
        back ? u3("button", { type: "button", class: "bsp-head-btn bsp-back", "aria-label": toChoice ? __2("Back to the choice", "evo-support") : __2("Back to your chats", "evo-support"), onClick: () => toChoice ? client.changeDepartment() : client.home(), children: u3(ChevronLeft, { size: 22 }) }) : null,
        u3("div", { class: "bsp-faces", children: u3(Faces, { faces: head.faces, size: phone ? 38 : 36, dot: (_g = head.dot) != null ? _g : head.team && !phone ? anyOnline ? "online" : "offline" : void 0 }) }),
        u3("div", { class: "bsp-titles", children: [
          u3("span", { class: "bsp-site", children: head.title || config.site }),
          u3("span", { class: "bsp-status", children: (_i = (_h = callStatus(call, callName(call, member))) != null ? _h : guided) != null ? _i : head.line || (state.screen === "loading" && !state.problem ? u3(Bar, { w: "60%" }) : "") }),
          u3("div", { class: "bsp-head-tools", children: [
            canSound ? u3("button", { type: "button", class: "bsp-head-btn bsp-sound", "aria-label": state.sound ? __2("Turn the sound of replies off", "evo-support") : __2("Turn the sound of replies on", "evo-support"), "aria-pressed": state.sound, onClick: () => client.setSound(!state.sound), children: state.sound ? u3(SoundOn, {}) : u3(SoundOff, {}) }) : null,
            canMax ? u3("button", { type: "button", class: "bsp-head-btn bsp-max", "aria-label": maxed ? __2("Back to the corner", "evo-support") : __2("Fill the window", "evo-support"), "aria-pressed": maxed, onClick: () => setMaxed(!maxed), children: maxed ? u3(Minimize, {}) : u3(Maximize, {}) }) : null,
            canPop ? u3("button", { type: "button", class: "bsp-head-btn bsp-popout", "aria-label": __2("Open in a new window", "evo-support"), onClick: () => popOut(client, state.screen === "chat" ? state.current : 0), children: u3(PopOut, {}) }) : null,
            folds ? u3("button", { type: "button", class: "bsp-head-btn bsp-fold", "aria-label": __2("Fold the chat to see the page", "evo-support"), onClick: () => client.host.setOpen(false), children: u3(ChevronDown, { size: 22 }) }) : u3(S, { children: [
              u3("button", { type: "button", class: "bsp-head-btn bsp-close-down", "aria-label": __2("Close the chat", "evo-support"), onClick: () => client.host.setOpen(false), children: u3(ChevronDown, { size: 20 }) }),
              u3("button", { type: "button", class: "bsp-head-btn bsp-close-x", "aria-label": __2("Close the chat", "evo-support"), onClick: () => config.window ? window.close() : client.host.setOpen(false), children: u3(Close, { size: 22 }) })
            ] })
          ] })
        ] })
      ] }),
      helpShown || form ? null : u3(CallStrip, { client, call, conversation, team: (_k = state.screen === "chat" ? (_j = departmentOf(state)) == null ? void 0 : _j.team : null) != null ? _k : state.team }),
      inCall ? u3(CallBlock, { client, call, member, phone }) : null,
      u3("div", { role: "status", "aria-live": "polite", children: [
        state.reconnecting || state.problem === "offline" ? u3("div", { class: "bsp-banner is-down", children: [
          u3("span", { class: "bsp-spin", children: u3(Spinner, {}) }),
          __2("Reconnecting… Your messages go once it is back", "evo-support")
        ] }) : state.connected ? u3("div", { class: "bsp-banner is-back", children: [
          u3(Check, {}),
          __2("Connected", "evo-support")
        ] }) : null,
        state.signIn ? u3("div", { class: "bsp-banner", children: [
          __2("Sign in to continue this chat.", "evo-support"),
          " ",
          u3("a", { href: state.signIn, children: __2("Sign in", "evo-support") })
        ] }) : null
      ] }),
      config.help.inChat && helpKept.current ? helpTab(client, state, !helpShown) : null,
      helpShown ? null : form ? formKit ? u3(formKit.Tab, { client, form }) : u3("div", { class: "bsp-list", "aria-busy": "true" }) : u3(S, { children: [
        state.screen === "loading" ? (
          state.problem === "error" ? u3("div", { class: "bsp-list", children: u3("p", { class: "bsp-problem", role: "alert", children: [
            u3(Alert, { size: 15 }),
            u3("span", { children: __2("The chat could not load.", "evo-support") }),
            u3("button", { type: "button", class: "bsp-retry", onClick: () => client.restart(), children: __2("Retry", "evo-support") })
          ] }) }) : state.landing === "home" ? u3(HomeShape, {}) : u3(ChatShape, {})
        ) : null,
        state.screen === "home" && !state.split ? u3(Home, { client, state }) : null,
        state.screen === "prechat" ? u3(Prechat, { client, state }) : null,
        state.screen === "choose" && state.offered ? u3(Choose, { client, state }) : null,
        state.screen === "chat" ? state.drawing && state.drawing === state.current ? u3(ChatShape, {}) : u3(ChatScreen, { client, state, phone }) : null
      ] }),
      config.help.inChat || state.forms.length ? u3(SectionTabs, { current: state.section, help: config.help.inChat, forms: state.forms, onChange: (next) => next === "chat" ? client.chatSection() : client.showSection(next) }) : null
    ] });
  }
  function Home({ client, state, current: current2 = 0 }) {
    var _a, _b;
    const toChat = () => void (state.split && client.host.setOpen(true));
    const name = firstNameOf(((_a = state.visitor) == null ? void 0 : _a.name) || ((_b = client.config.user) == null ? void 0 : _b.name) || "");
    const online = teamNames(state.team, true);
    const everyone = teamNames(state.team);
    const answering = (online.length > 1 ? online : everyone.length > 1 ? everyone : online).slice(0, 3);
    const closed = state.conversations.some((c3) => c3.status === "closed");
    const requests = state.conversations.some((c3) => c3.kind === "ticket");
    const faces = [...state.team].sort((a3, b2) => Number(b2.online) - Number(a3.online)).slice(0, 3).map(memberAuthor);
    return u3("div", { class: "bsp-home", children: [
      u3("div", { class: "bsp-home-hi" + (faces.length ? " has-faces" : ""), children: [
        faces.length ? u3("span", { class: "bsp-home-faces", children: u3(Faces, { faces, size: 34, max: 3, dot: online.length ? "online" : "offline" }) }) : null,
        u3("h2", { children: name ? sprintf3(
          _x2("Hi %s", "Greeting on the panel home, a first name", "evo-support"),
          name
        ) : __2("Hi", "evo-support") }),
        u3("p", { children: online.length > 0 ? sprintf3(
          _n2("%s usually answers in a few minutes.", "%s usually answer in a few minutes.", answering.length, "evo-support"),
          namesOf2(answering)
        ) : __2("The team is away now. Write to us and we reply by email.", "evo-support") })
      ] }),
      u3("button", { type: "button", class: "bsp-start", onClick: () => {
        toChat();
        client.startNew(true);
      }, children: [
        u3(Plus, {}),
        __2("Start a new chat", "evo-support")
      ] }),
      state.conversations.length > 0 ? u3(S, { children: [
        u3("span", { class: "bsp-home-label", children: __2("Your chats", "evo-support") }),
        u3("ul", { class: "bsp-earlier", children: [...state.conversations].sort((a3, b2) => b2.updatedAt - a3.updatedAt).map((c3) => u3(HomeRow, { conversation: c3, team: state.team, locale: client.config.locale, current: c3.id === current2, onPress: (id) => void client.fetchChat(id), onOpen: (id) => {
          toChat();
          void client.open(id).catch(() => void 0);
        } }, c3.id)) })
      ] }) : null,
      requests ? u3("p", { class: "bsp-footnote", children: __2("Requests you sent by email or by a form are here too.", "evo-support") }) : closed ? u3("p", { class: "bsp-footnote", children: client.config.reopen === "new" ? __2("Writing in a closed chat starts a new one.", "evo-support") : __2("Writing in a closed chat opens it again.", "evo-support") }) : null
    ] });
  }
  function HomeRow({ conversation, team, locale, current: current2, onOpen, onPress }) {
    var _a;
    const member = conversation.member;
    const request = conversation.kind === "ticket";
    const title = request ? conversation.subject : member ? firstNameOf(member) : namesOf2(teamNames(team).slice(0, 2));
    const author = member ? memberAuthor({ ...member, order: (_a = member.order) != null ? _a : 0 }) : team[0] ? memberAuthor(team[0]) : { type: "bot", id: 0, name: "", avatar: "", title: "" };
    const last = conversation.last;
    return u3("li", { children: u3("button", { type: "button", "aria-current": current2 ? "true" : void 0, onPointerDown: () => onPress(conversation.id), onClick: () => onOpen(conversation.id), children: [
      u3("span", { class: "bsp-earlier-face", children: [
        u3(Avatar2, { author, size: 36 }),
        request && conversation.unread ? u3("span", { class: "bsp-earlier-new", "aria-label": __2("New answer", "evo-support") }) : null
      ] }),
      u3("span", { class: "bsp-earlier-text", children: [
        u3("span", { class: "bsp-earlier-top", children: [
          u3("span", { class: "bsp-earlier-title", children: title }),
          u3("span", { class: "bsp-earlier-date", children: listDayOf(conversation.updatedAt, Date.now(), locale) })
        ] }),
        (last == null ? void 0 : last.text) ? u3("span", { class: "bsp-earlier-preview", children: request ? previewOf(last) : last.text }) : null,
        request ? u3(RequestLine, { conversation }) : u3("span", { class: "bsp-earlier-line", children: [
          conversation.status === "closed" ? __2("Closed", "evo-support") : __2("Open", "evo-support"),
          conversation.rating ? u3("span", { class: "bsp-rated-chip", children: [
            conversation.rating === "good" ? u3(ThumbUp, { size: 12 }) : u3(ThumbDown, { size: 12 }),
            conversation.rating === "good" ? __2("Good", "evo-support") : __2("Not good", "evo-support")
          ] }) : null
        ] })
      ] }),
      !request && conversation.unread ? u3("span", { class: "bsp-unread", children: conversation.unread }) : null
    ] }) });
  }
  function departmentLine(department, client, form, now = Date.now()) {
    var _a;
    const online = teamNames(department.team, true);
    const team = teamNames(department.team);
    const next = shutUntil(department, now);
    const when = next ? backWhen(next, now, client.config.locale) : "";
    const bot = ((_a = department.bot) == null ? void 0 : _a.on) ? department.bot.name : "";
    const members = online.length ? sprintf3(_n2("%s is online", "%s are online", online.length, "evo-support"), namesOf2(online)) : bot ? when ? sprintf3(
      _x2("the team is back %s", "A department after its assistant: when the team is back", "evo-support"),
      when
    ) : __2("the team is away", "evo-support") : when ? sprintf3(
      _x2("Back %s", "A department closed: when it is back, as tomorrow at 9:00", "evo-support"),
      when
    ) : __2("Away now", "evo-support");
    if (!bot) return members;
    return form ? sprintf3(
      _x2("%1$s (AI) answers first, %2$s", "A department in the form: its assistant, then the team", "evo-support"),
      bot,
      members
    ) : sprintf3(
      _x2("%1$s (AI) answers now, %2$s", "A department: its assistant, then the team", "evo-support"),
      bot,
      members
    );
  }
  function sameLine(list, client, form) {
    var _a;
    const line = departmentLine(list[0], client, form);
    return list.length > 1 && list.every((one) => !shutUntil(one) && departmentLine(one, client, form) === line) ? ((_a = list[0].bot) == null ? void 0 : _a.on) ? list[0].bot.name : "" : null;
  }
  function shutUntil(department, now = Date.now()) {
    const hours = department.hours;
    if (!(hours == null ? void 0 : hours.on) || department.online || !outsideHours(hours, now)) return 0;
    return nextOpening(hours, now);
  }
  function otherLine(state) {
    var _a, _b;
    const start = (_a = state.offered) == null ? void 0 : _a.list.find((one) => {
      var _a2;
      return one.id === ((_a2 = state.offered) == null ? void 0 : _a2.start);
    });
    return ((_b = start == null ? void 0 : start.bot) == null ? void 0 : _b.on) ? sprintf3(
      _x2("%s finds the right person for it", "Something else: the assistant", "evo-support"),
      start.bot.name
    ) : __2("We find the right person", "evo-support");
  }
  function DepartmentFace({ department: { logo, bot, team } }) {
    const face = logo ? { type: "team", id: 0, name: logo.name, avatar: logo.photo } : (bot == null ? void 0 : bot.on) ? { type: "bot", id: bot.id, name: bot.name, avatar: bot.photo } : team[0] && memberAuthor(team[0]);
    return u3("span", { class: "bsp-pick-face", children: face ? u3(Avatar2, { author: face, size: 40, logo: !!logo }) : null });
  }
  function Choose({ client, state }) {
    const offered = state.offered;
    const last = readMemory().last;
    const same = sameLine(offered.list, client, false);
    return u3("div", { class: "bsp-choose", children: [
      u3("h2", { children: offered.question }),
      u3("p", { class: "bsp-intro", children: same ? sprintf3(
        __2("%s (AI) answers right away.", "evo-support"),
        same
      ) : __2("So the right people answer you.", "evo-support") }),
      u3("div", { class: "bsp-picks", role: "list", children: [
        offered.list.map((department) => u3("button", { type: "button", role: "listitem", class: "bsp-pick" + (department.id === last ? " is-on" : ""), "aria-current": department.id === last ? "true" : void 0, onClick: () => client.pick(department.id), children: [
          u3(DepartmentFace, { department }),
          u3("span", { class: "bsp-pick-text", children: [
            u3("strong", { children: department.name }),
            same === null ? u3("span", { children: [
              u3("span", { class: "bsp-pick-dot" + (department.online ? " is-on" : ""), "aria-hidden": "true" }),
              departmentLine(department, client, false)
            ] }) : null,
            shutUntil(department) ? u3("span", { class: "bsp-pick-then", children: __2("Write now and we answer then", "evo-support") }) : null
          ] }),
          u3("span", { "aria-hidden": "true", children: "›" })
        ] }, department.id)),
        offered.other ? u3("button", { type: "button", role: "listitem", class: "bsp-pick", onClick: () => client.pick(-1), children: [
          u3("span", { class: "bsp-pick-face is-other", "aria-hidden": "true", children: "?" }),
          u3("span", { class: "bsp-pick-text", children: [
            u3("strong", { children: __2("Something else", "evo-support") }),
            u3("span", { children: otherLine(state) })
          ] }),
          u3("span", { "aria-hidden": "true", children: "›" })
        ] }) : null
      ] }),
      state.conversations.length ? u3("p", { class: "bsp-footnote", children: __2("Your earlier chats are under Chat, after this one.", "evo-support") }) : null
    ] });
  }
  function missingLine(choice, name, email, offered) {
    if (name && email) {
      return offered ? __2("Pick what it is about, and fill in your name and an email to start.", "evo-support") : __2("Fill in your name and an email to start.", "evo-support");
    }
    if (name) {
      return offered ? __2("Pick what it is about, and fill in your name to start.", "evo-support") : __2("Fill in your name to start.", "evo-support");
    }
    if (email) {
      return offered ? __2("Pick what it is about, and fill in an email to start.", "evo-support") : __2("Fill in an email to start.", "evo-support");
    }
    return choice ? __2("Pick what it is about to start.", "evo-support") : "";
  }
  function Prechat({ client, state }) {
    var _a, _b, _c, _d, _e;
    const kit = window.evoSupportPrechat;
    const [values, setValues] = d2({ name: ((_a = state.visitor) == null ? void 0 : _a.name) || ((_b = client.config.user) == null ? void 0 : _b.name) || "", email: ((_c = state.visitor) == null ? void 0 : _c.email) || ((_d = client.config.user) == null ? void 0 : _d.email) || "" });
    const name = values.name;
    const email = values.email;
    const again = client.config.known == 2, v3 = state.visitor, u4 = client.config.user;
    const [asks] = d2(() => ({ name: again || !((v3 == null ? void 0 : v3.name) || (u4 == null ? void 0 : u4.name)), email: again || !((v3 == null ? void 0 : v3.email) || (u4 == null ? void 0 : u4.email)) }));
    const [error, setError] = d2("");
    const [line, setLine] = d2("");
    const [busy, setBusy] = d2(false);
    const [suggest, setSuggest] = d2("");
    const [tried, setTried] = d2("");
    const names2 = teamNames(state.team).slice(0, 2);
    const offered = ((_e = state.offered) == null ? void 0 : _e.choose) ? state.offered : null;
    const same = offered ? sameLine(offered.list, client, true) : null;
    const [picked, setPicked] = d2(() => {
      var _a2, _b2;
      return (_b2 = (_a2 = offered == null ? void 0 : offered.list.find((one) => one.id === readMemory().last)) == null ? void 0 : _a2.id) != null ? _b2 : 0;
    });
    const [answers, setAnswers] = d2({});
    const [bad, setBad] = d2({});
    const start = async (address) => {
      var _a2;
      if (offered) client.pick(picked);
      setBusy(true);
      try {
        if (state.before.fields.length && kit) await client.saveBeforeAnswers(kit.shown(state.before, answers));
        await client.savePrechat({ ...asks.name ? { name: name.trim() } : {}, ...asks.email ? { email: address } : {} });
      } catch (failed) {
        const fields = failed instanceof ApiError ? (_a2 = failed.data) == null ? void 0 : _a2.fields : void 0;
        setBad(fields != null ? fields : {});
        if (fields && failed instanceof ApiError && failed.message) setLine(failed.message);
        else setError(refusedEmail(failed) || __2("The chat could not start. Try again.", "evo-support"));
      } finally {
        setBusy(false);
      }
    };
    const submit = async (event) => {
      event.preventDefault();
      const address = email.trim();
      setSuggest("");
      setLine("");
      const missing = missingLine(!!offered && !picked, asks.name && !name.trim(), asks.email && !address, !!offered);
      if (missing) {
        setError(missing);
        return;
      }
      if (asks.email && !looksLikeEmail(address)) {
        setError(__2("This address looks wrong. Check it and send it again.", "evo-support"));
        return;
      }
      if (state.before.fields.length && kit) {
        const checked = kit.check(state.before, answers);
        setBad(checked.bad);
        if (checked.line) {
          setLine(checked.line);
          return;
        }
      }
      const better = asks.email ? suggestEmail(address) : "";
      if (better && tried !== address) {
        setTried(address);
        setSuggest(better);
        setError(sprintf3(_x2("This address looks wrong. Did you mean %s?", "An email address", "evo-support"), better));
        return;
      }
      setError("");
      await start(address);
    };
    return u3("form", { class: "bsp-form", onSubmit: submit, noValidate: true, children: [
      u3("h2", { children: __2("Before we start", "evo-support") }),
      u3("p", { class: "bsp-intro", children: offered && same ? sprintf3(
        __2("%s (AI) answers first, and the team can answer by email if you leave.", "evo-support"),
        same
      ) : offered ? __2("So the right people answer you, and can answer by email if you leave.", "evo-support") : names2.length ? sprintf3(
        _x2("So %s know who they are talking to, and can answer by email if you leave.", "Names of the team", "evo-support"),
        namesOf2(names2)
      ) : __2("So the team knows who they are talking to, and can answer by email if you leave.", "evo-support") }),
      kit ? u3("style", { children: kit.styles }) : null,
      offered && kit ? u3(
        kit.ChoiceField,
        {
          id: "bsp-about",
          label: offered.question,
          look: "rows",
          className: "bsp-about",
          value: picked ? String(picked) : "",
          onChange: (value) => {
            setPicked(Number(value));
            setError("");
          },
          options: [
            ...offered.list.map((department) => ({ value: String(department.id), label: department.name, hint: same === null ? departmentLine(department, client, true) : void 0 })),
            ...offered.other ? [{ value: "-1", label: __2("Something else", "evo-support"), hint: __2("We find the right person", "evo-support") }] : []
          ]
        }
      ) : null,
      kit ? u3(
        kit.VisitorForm,
        {
          name: asks.name ? "required" : "off",
          email: asks.email ? "required" : "off",
          values,
          onChange: (next) => {
            if (next.email !== values.email) setSuggest("");
            setValues(next);
            setError("");
          },
          errors: asks.email ? { email: error } : { name: error },
          marked: { name: false, email: !!suggest },
          labels: { name: __2("Your name", "evo-support"), email: __2("Your email", "evo-support") },
          ids: { name: "bsp-name", email: "bsp-mail" },
          classes: { field: "", label: "", input: "bsp-field", invalid: "is-invalid", error: "bsp-error" },
          children: [
            !asks.name && !asks.email && error ? u3("p", { class: "bsp-error", role: "alert", children: error }) : null,
            suggest ? u3("button", { type: "button", class: "bsp-secondary", disabled: busy, onClick: () => {
              setValues({ ...values, email: suggest });
              setError("");
              setSuggest("");
              void start(suggest);
            }, children: sprintf3(_x2("Use %s", "A suggested email address", "evo-support"), suggest) }) : null
          ]
        }
      ) : null,
      state.before.fields.length && kit ? u3(kit.BeforeFields, { asked: state.before, answers, bad, onChange: (id, value) => {
        setAnswers((now) => ({ ...now, [id]: value }));
        setBad((now) => ({ ...now, [id]: "" }));
        setLine("");
      } }) : null,
      line ? u3("p", { class: "bsp-error", role: "alert", children: line }) : null,
      u3("button", { type: "submit", class: "bsp-primary", disabled: busy, children: suggest ? __2("Keep it as typed", "evo-support") : __2("Start the chat", "evo-support") }),
      u3("p", { class: "bsp-footnote", children: offered ? __2("Your name and email are asked once.", "evo-support") : __2("Asked once. Next time the chat starts at once.", "evo-support") })
    ] });
  }
  function ChatScreen({ client, state, phone }) {
    var _a, _b, _c, _d, _e, _f, _g, _h, _i;
    const view = useStore2(client.model.store);
    const config = client.config;
    const conversation = view.conversation;
    const upload = T2(() => config.files.on ? panelUploader(client) : void 0, [config.files.on]);
    const files = useStagedFiles(upload);
    const { dragging, dropping } = useFileDrop(files.add, files.can);
    const [viewing, setViewing] = d2(null);
    const openImages = (images, index) => setViewing({ images, index });
    const [tapped, setTapped] = d2(0);
    const [skipped, skip] = useStored(`evo-support-skip-${(_a = conversation == null ? void 0 : conversation.id) != null ? _a : 0}`);
    const department = departmentOf(state);
    const team = (_b = department == null ? void 0 : department.team) != null ? _b : state.team;
    const bot = botOf(state, client);
    const online = team.some((m3) => m3.online);
    const onlineNames = teamNames(team, true);
    const typing = T2(() => view.typing.map((who) => {
      var _a2;
      if (who === "bot") {
        return { type: "bot", id: 0, name: bot.name, avatar: (_a2 = bot.photo) != null ? _a2 : "", title: "" };
      }
      const wrote = [...view.messages].reverse().find((m3) => m3.author.type === "team" && "u" + m3.author.id === who);
      if (wrote) return wrote.author;
      const member = [...team, ...state.team].find((m3) => "u" + m3.id === who);
      return member ? memberAuthor(member) : { type: "team", id: 0, name: "", avatar: "", title: "" };
    }), [view.typing, view.messages, team, bot.name]);
    const messages = view.messages;
    const { message: lastReal, index: lastIndex } = lastWritten(messages);
    const closed = (conversation == null ? void 0 : conversation.status) === "closed";
    const request = (conversation == null ? void 0 : conversation.kind) === "ticket" ? conversation : null;
    const closer = closed ? state.team.find((m3) => m3.id === (conversation.closedBy || (request ? conversation.assigned : 0))) : void 0;
    const ratedLine = messages.some((m3) => eventType(m3) === "rated");
    const showRating = closed && config.rating && closer && !skipped && !ratedLine;
    const settled = messages.slice(lastIndex + 1).some((m3) => {
      var _a2;
      return ["handover", "helpful", "bot_failed"].includes(String((_a2 = m3.meta.type) != null ? _a2 : ""));
    });
    const visitorKnown = !!(((_c = state.visitor) == null ? void 0 : _c.email) || ((_d = config.user) == null ? void 0 : _d.email));
    const botLast = (lastReal == null ? void 0 : lastReal.author.type) === "bot" && !request && !lastReal.meta.streaming && !(conversation == null ? void 0 : conversation.assigned) && !settled && lastReal.id !== tapped && !state.askEmail;
    const fastLast = !!request && !closed && (lastReal == null ? void 0 : lastReal.author.type) === "bot" && lastReal.kind === "email" && lastReal.id !== tapped && !messages.slice(lastIndex + 1).some((m3) => ["handover", "solved"].includes(eventType(m3)));
    const sayFast = (how) => {
      setTapped(lastReal.id);
      void client.solve(how).catch(() => void 0);
    };
    const awayPhone = phone && !online;
    const leaveOnly = awayPhone && !visitorKnown;
    const offer = !online && !visitorKnown && !state.askEmail && !state.away && messages.length > 0 && (!botLast || leaveOnly);
    const hours = department ? department.hours : state.hours;
    const away = (hours == null ? void 0 : hours.on) && !online && outsideHours(hours) ? hours : null;
    const startShown = !view.more && !(!conversation && state.invite) && !(messages[0] && eventType(messages[0]) === "invited");
    const startAt = ((_e = messages[0]) == null ? void 0 : _e.at) || Date.now();
    const awayGets = (_f = department == null ? void 0 : department.away) != null ? _f : config.away;
    const assistantAnswers = bot.on && !state.person && (online ? !bot.late : awayGets === "assistant");
    const personFirst = assistantAnswers && !conversation && messages.length === 0 && !state.invite && !state.help;
    const next = away ? nextOpening(away) : 0;
    const welcomeText = assistantAnswers && !online ? next ? isToday(next) ? sprintf3(
      _x2("Hi, the team is back at %s. I can answer most questions now, or take a message for them.", "The assistant greeting while the team is away, a time", "evo-support"),
      timeOf(next, config.locale)
    ) : sprintf3(
      _x2("Hi, the team is back %s. I can answer most questions now, or take a message for them.", "The assistant greeting while the team is away: tomorrow at 9:00", "evo-support"),
      backWhen(next, Date.now(), config.locale)
    ) : __2("Hi, the team is away right now. I can answer most questions, or take a message for them.", "evo-support") : (department == null ? void 0 : department.welcome) || config.welcome;
    const greeting = assistantAnswers && online && !request && bot.greeting ? greetingOf(bot.greeting, firstNameOf(((_g = state.visitor) == null ? void 0 : _g.name) || ((_h = config.user) == null ? void 0 : _h.name) || "")) : "";
    const first = [];
    if (startShown && state.fresh) {
      first.push(panelLine(
        onlineNames.length === 0 ? __2("A new chat. The team is away now", "evo-support") : onlineNames.length === 1 ? sprintf3(
          _x2("A new chat. %s is online", "A new chat, a team member", "evo-support"),
          onlineNames[0]
        ) : sprintf3(
          _x2("A new chat. %s are online", "A new chat, names of the team", "evo-support"),
          namesOf2(onlineNames.slice(0, 3))
        ),
        startAt,
        "fresh"
      ));
    }
    const welcome = (text, at) => {
      var _a2;
      return {
        id: 0,
        conversation: 0,
        key: "welcome",
        author: assistantAnswers ? { type: "bot", id: 0, name: bot.name, avatar: (_a2 = bot.photo) != null ? _a2 : "", title: "" } : team[0] ? memberAuthor(team[0]) : { type: "team", id: 0, name: config.site, avatar: "", title: "" },
        kind: "text",
        text,
        meta: {},
        at,
        reactions: {}
      };
    };
    const savedLead = startShown && messages[0] && isHelpLine(messages[0]) ? messages[0] : null;
    const localLead = startShown && state.help && !messages.some(isHelpLine) ? helpLine(state.help, startAt) : null;
    const lead = savedLead != null ? savedLead : localLead;
    const opening = (line, assistant) => {
      if (line.meta.type === "help_search") return null;
      if (line.meta.type === "help_article" && assistant) return articleOpening(line, bot.name, onlineNames);
      const text = welcomeText.trim() || (assistant ? greeting || __2("Hi, ask me anything, and I will bring in the team whenever you like.", "evo-support") : "");
      return text ? { ...welcome(text, line.at), key: "help-opening" } : null;
    };
    let rest = messages;
    if (lead) {
      first.push(lead);
      rest = savedLead ? messages.slice(1) : messages;
      const said = opening(lead, savedLead ? savedLead.meta.assistant === true : assistantAnswers);
      if (said) first.push(said);
    } else if (startShown) {
      if (welcomeText.trim()) first.push(welcome(welcomeText, startAt));
      if (greeting) first.push({ ...welcome(greeting, startAt), key: "greeting" });
    }
    rest = rest.flatMap((m3) => m3.meta.type === "help_article" && m3.kind === "event" && m3.meta.assistant === true ? [m3, articleOpening(m3, bot.name, onlineNames)] : [m3]);
    const askPerson = () => {
      var _a2;
      setTapped((_a2 = lastReal == null ? void 0 : lastReal.id) != null ? _a2 : 0);
      if (!online && !visitorKnown) {
        client.leaveMessage();
      } else {
        void client.handover();
      }
    };
    return (
      u3("div", { class: "bsp-chat", ...dropping, children: [
        request ? u3(RequestStrip, { conversation: request, days: (_i = config.reopenDays) != null ? _i : "7", reopen: config.reopen, onSolve: () => void client.solve().catch(() => void 0) }) : null,
        u3(
          MessageList,
          {
            messages: !conversation && state.invite ? [...invitationLines(state.invite, client), ...messages] : [...first, ...rest],
            readByOther: view.readByOther,
            team: state.team,
            locale: config.locale,
            phone,
            typing,
            status: view.status,
            onCancel: (call) => void client.cancelRequest(call).catch(() => void 0),
            more: view.more,
            loadingOlder: view.loadingOlder,
            onOlder: () => void client.model.older(),
            onRetry: (key) => client.model.retry(key),
            onReact: (message, key) => void client.react(message, key).catch(() => void 0),
            onSource: config.help.inChat ? (source) => {
              var _a2;
              return client.openArticle((_a2 = source.article) != null ? _a2 : 0);
            } : void 0,
            onView: openImages,
            top: u3(S, { children: [
              !conversation && state.picked !== 0 && messages.length === 0 ? u3("div", { class: "bsp-dept-bar", children: [
                state.picked < 0 ? __2("Something else", "evo-support") : department == null ? void 0 : department.name,
                u3("button", { type: "button", onClick: () => client.changeDepartment(), children: __2("Change", "evo-support") })
              ] }) : null,
              away && (hoursLine(away, Date.now(), config.locale) || weekLine(away, config.locale)) ? u3("div", { class: "bsp-hours", children: [
                u3(Clock, {}),
                u3("span", { children: [
                  u3("strong", { children: hoursLine(away, Date.now(), config.locale) }),
                  weekLine(away, config.locale)
                ] })
              ] }) : null
            ] }),
            children: [
              state.askEmail && !state.away ? u3(EmailCard, { names: orNamesOf(teamNames(team).slice(0, 2)), onSave: (email) => client.saveEmail(email) }) : null,
              state.screenAsk && state.screenAsk.conversation === (conversation == null ? void 0 : conversation.id) ? u3(ScreenAskCard, { client, name: firstNameOf(state.screenAsk.name), own: state.screenAsk.own }) : null,
              u3(GuideCards, { client }),
              showRating && closer ? u3(RatingCard, { name: firstNameOf(closer), author: memberAuthor(closer), rated: conversation.rating, picked: state.verdict, onSkip: skip, onRate: (rating, text) => client.rate(rating, text) }, conversation.id) : null
            ]
          }
        ),
        personFirst ? u3("div", { class: "bsp-suggestions", children: u3("button", { type: "button", class: "bsp-pill", onClick: () => client.startWithPerson(), children: online ? __2("Talk to a person", "evo-support") : __2("Leave a message for the team", "evo-support") }) }) : null,
        botLast && conversation && !awayPhone ? u3("div", { class: "bsp-suggestions", children: [
          u3("button", { type: "button", class: "bsp-pill is-main", onClick: askPerson, children: online ? __2("Talk to a person", "evo-support") : __2("Leave a message for the team", "evo-support") }),
          u3("button", { type: "button", class: "bsp-pill", onClick: () => {
            setTapped(lastReal.id);
            void client.helpful();
          }, children: __2("That answers it", "evo-support") })
        ] }) : null,
        fastLast ? u3("div", { class: "bsp-suggestions", children: [
          u3("button", { type: "button", class: "bsp-pill is-main", onClick: () => sayFast("helped"), children: __2("This answered my question", "evo-support") }),
          u3("button", { type: "button", class: "bsp-pill", onClick: () => sayFast("person"), children: __2("I need a person", "evo-support") })
        ] }) : null,
        offer ? u3("div", { class: "bsp-offer", children: u3("button", { type: "button", class: "bsp-pill is-main", onClick: () => client.leaveMessage(), children: __2("Leave a message for the team", "evo-support") }) }) : null,
        state.notice ? u3(FileNotice, { text: state.notice, onDismiss: () => client.state.set((s3) => ({ ...s3, notice: "" })) }) : null,
        state.away && !closed && messages.length > 0 ? u3("p", { class: "bsp-closed-note", children: __2("The team is away right now. Your messages wait for them here.", "evo-support") }) : null,
        closed && !request ? u3("p", { class: "bsp-closed-note", children: config.reopen === "new" ? __2("The chat is closed. Write to start a new one.", "evo-support") : __2("The chat is closed. Write to open it again.", "evo-support") }) : null,
        u3(Composer, { client, files, dragging, onView: openImages, placeholder: request ? requestPlaceholder(request, state.team) : void 0 }),
        viewing ? u3(ImageViewer, { images: viewing.images, index: viewing.index, onClose: () => setViewing(null) }) : null
      ] })
    );
  }

  // ── packages/widget/src/panel/styles.css
  var styles_default = '.bsp-panel,\n.bsp-invite {\n  --bsp-bg: #FFFFFF;\n  --bsp-surface: #F3F4F6;\n  --bsp-ink: #111827;\n  --bsp-ink-2: #374151;\n  --bsp-ink-3: #4B5563;\n  --bsp-ink-body: #1F2937;\n  --bsp-ink-soft: #4B5563;\n  --bsp-muted: #6B7280;\n  --bsp-line: #E5E7EB;\n  --bsp-line-soft: #F3F4F6;\n  --bsp-field: #FFFFFF;\n  --bsp-field-line: #D1D5DB;\n  --bsp-ai-bg: #111827;\n  --bsp-ai-ink: #FFFFFF;\n  --bsp-chip-ink: var(--bsp-accent);\n  --bsp-pill-ink: #374151;\n  --bsp-empty-send: #D1D5DB;\n  --bsp-error: #B91C1C;\n  --bsp-error-bg: #FEF2F2;\n  --bsp-note-bg: #F9FAFB;\n  --bsp-you-ink: #7A3D00;\n  --bsp-you-bg: #FFF1E0;\n  --bsp-you-strip: #FFF8EE;\n  --bsp-team-ink: #1E40AF;\n  --bsp-team-bg: #EFF6FF;\n  --bsp-team-strip: #F5F8FF;\n  --bsp-done-ink: #166534;\n  --bsp-done-bg: #DCFCE7;\n  --bsp-done-strip: #F0FDF4;\n}\n.bsp-panel {\n  position: absolute;\n  right: 0;\n  bottom: 72px;\n  width: 384px;\n  height: 624px;\n  max-height: calc(100vh - 120px);\n  border-radius: 20px;\n  background: var(--bsp-bg);\n  color: var(--bsp-ink);\n  box-shadow: 0 24px 64px rgba(17, 24, 39, 0.18), 0 2px 8px rgba(17, 24, 39, 0.06);\n  display: flex;\n  flex-direction: column;\n  overflow: hidden;\n  font-family: inherit;\n  font-size: 14px;\n  line-height: 1.45;\n  -webkit-font-smoothing: antialiased;\n  text-align: start;\n}\n.bsp-panel[hidden] {\n  display: none;\n}\n.bsp-panel:focus {\n  outline: none;\n}\n.is-left .bsp-panel {\n  right: auto;\n  left: 0;\n}\n.bsp-earlier-face {\n  position: relative;\n  flex: none;\n  display: inline-flex;\n}\n.bsp-earlier-new {\n  position: absolute;\n  top: -2px;\n  inset-inline-end: -2px;\n  width: 12px;\n  height: 12px;\n  border-radius: 50%;\n  background: #DC2626;\n  border: 2px solid var(--bsp-bg);\n  box-sizing: border-box;\n}\n.bsp-req-chip {\n  display: inline-flex;\n  align-items: center;\n  padding: 1px 8px;\n  font-size: 12px;\n  font-weight: 600;\n  line-height: 1.5;\n  border-radius: 999px;\n  white-space: nowrap;\n}\n.bsp-req-chip.is-number {\n  color: var(--bsp-ink-3);\n  background: var(--bsp-surface);\n}\n.bsp-req-chip.is-you {\n  color: var(--bsp-you-ink);\n  background: var(--bsp-you-bg);\n}\n.bsp-req-chip.is-team {\n  color: var(--bsp-team-ink);\n  background: var(--bsp-team-bg);\n}\n.bsp-req-chip.is-solved {\n  color: var(--bsp-done-ink);\n  background: var(--bsp-done-bg);\n}\n.bsp-strip {\n  flex: none;\n  display: flex;\n  align-items: center;\n  gap: 10px;\n  padding: 10px 16px;\n  border-bottom: 1px solid var(--bsp-line-soft);\n}\n.bsp-strip.is-you {\n  background: var(--bsp-you-strip);\n}\n.bsp-strip.is-team {\n  background: var(--bsp-team-strip);\n}\n.bsp-strip.is-solved {\n  background: var(--bsp-done-strip);\n}\n.bsp-strip-text {\n  flex: 1;\n  min-width: 0;\n  display: flex;\n  flex-direction: column;\n  gap: 1px;\n  line-height: 1.35;\n}\n.bsp-strip-text strong {\n  font-size: 13.5px;\n  font-weight: 600;\n}\n.bsp-strip-text span {\n  font-size: 12.5px;\n  color: var(--bsp-ink-3);\n}\n.bsp-strip-btn {\n  flex: none;\n  height: 36px;\n  padding: 0 12px;\n  border: 1px solid var(--bsp-field-line);\n  border-radius: 10px;\n  background: var(--bsp-bg);\n  font: inherit;\n  font-size: 13.5px;\n  font-weight: 600;\n  color: var(--bsp-ink);\n  cursor: pointer;\n}\n.bsp-strip-btn:hover {\n  background: var(--bsp-surface);\n}\n:host(.bsp-in-tab) .bsp-panel {\n  position: relative;\n  inset: auto;\n  width: auto;\n  height: 100%;\n  max-height: none;\n  border-radius: 0;\n  box-shadow: none;\n  z-index: auto;\n}\n:host(.bsp-in-tab) .bsp-panel .bsp-close-down,\n:host(.bsp-in-tab) .bsp-panel .bsp-close-x,\n:host(.bsp-in-tab) .bsp-panel .bsp-fold,\n:host(.bsp-in-tab) .bsp-panel .bsp-max,\n:host(.bsp-in-tab) .bsp-panel .bsp-popout {\n  display: none;\n}\n:host(.bsp-in-tab) .bsp-panel .bsp-sections {\n  display: none;\n}\n:host(.bsp-in-tab) .bsp-panel,\n:host(.bsp-tab) .bsp-invite {\n  --bsp-accent: rgb(var(--bm-color-accent, 37, 99, 235));\n  --bsp-bg: rgb(var(--bm-color-bg, 255, 255, 255));\n  --bsp-surface: rgb(var(--bm-color-bg-secondary, 243, 244, 246));\n  --bsp-ink: rgb(var(--bm-color-text-primary, 17, 24, 39));\n  --bsp-ink-2: rgb(var(--bm-color-text-secondary, 55, 65, 81));\n  --bsp-ink-3: rgb(var(--bm-color-text-secondary, 75, 85, 99));\n  --bsp-ink-body: rgb(var(--bm-color-text-primary, 31, 41, 55));\n  --bsp-ink-soft: rgb(var(--bm-color-text-secondary, 75, 85, 99));\n  --bsp-muted: rgb(var(--bm-color-text-tertiary, 107, 114, 128));\n  --bsp-line: rgb(var(--bm-color-border, 229, 231, 235));\n  --bsp-line-soft: rgb(var(--bm-color-border-subtle, 243, 244, 246));\n  --bsp-field: rgb(var(--bm-color-bg, 255, 255, 255));\n  --bsp-field-line: rgb(var(--bm-color-border-strong, 209, 213, 219));\n  --bsp-ai-bg: rgb(var(--bm-color-text-primary, 17, 24, 39));\n  --bsp-ai-ink: rgb(var(--bm-color-bg, 255, 255, 255));\n  --bsp-chip-ink: rgb(var(--bm-color-accent, 37, 99, 235));\n  --bsp-pill-ink: rgb(var(--bm-color-text-secondary, 55, 65, 81));\n  --bsp-empty-send: rgb(var(--bm-color-text-disabled, 209, 213, 219));\n  --bsp-error: rgb(var(--bm-color-danger, 185, 28, 28));\n  --bsp-error-bg: rgb(var(--bm-color-danger-bg, 254, 242, 242));\n  --bsp-note-bg: rgb(var(--bm-color-bg-secondary, 249, 250, 251));\n}\n:host(.bsp-in-tab) .bsp-primary,\n:host(.bsp-in-tab) .bsp-start,\n:host(.bsp-in-tab) .bsp-rating-send,\n:host(.bsp-in-tab) .bsp-rate[aria-pressed=true],\n:host(.bsp-in-tab) .bsp-help-pill.is-accent {\n  color: rgb(var(--bm-color-text-on-accent, 255, 255, 255));\n}\n:host(.bsp-in-tab) svg[stroke-width="2"]:not([width="12"], [width="14"], [width="15"]) {\n  stroke-width: 1.6;\n}\n:host(.bsp-in-tab) .bsp-head {\n  background: var(--bsp-bg);\n  color: var(--bsp-ink);\n  padding-block: 10px;\n  padding-inline: 14px 8px;\n  border-bottom: 1px solid var(--bsp-line);\n}\n:host(.bsp-in-tab) .bsp-head {\n  --bsp-head-ring: var(--bsp-bg);\n}\n:host(.bsp-in-tab) .bsp-status {\n  color: var(--bsp-muted);\n  opacity: 1;\n}\n:host(.bsp-in-tab) .bsp-head-btn {\n  color: var(--bsp-ink-soft);\n}\n:host(.bsp-in-tab) .bsp-head-btn:hover {\n  background: var(--bsp-surface);\n}\n:host(.bsp-in-tab) .bsp-head-btn:focus-visible {\n  outline-color: var(--bsp-accent);\n}\n:host(.bsp-in-tab) .bsp-panel.is-help .bsp-head,\n:host(.bsp-in-tab) .bsp-panel.is-home .bsp-head {\n  display: none;\n}\n:host(.bsp-in-tab) .bsp-head.has-back {\n  padding-inline-start: 6px;\n}\n:host(.bsp-in-tab) .bsp-back {\n  width: 34px;\n  height: 34px;\n  border-radius: var(--bm-radius-md, 8px);\n}\n:host(.bsp-in-tab) .bsp-back svg {\n  width: 18px;\n  height: 18px;\n}\n:host(.bsp-in-tab) .bsp-home {\n  padding: 0;\n  gap: 0;\n  background: var(--bsp-bg);\n}\n:host(.bsp-in-tab) .bsp-home-hi {\n  padding: 14px 12px 10px;\n  gap: 2px;\n}\n:host(.bsp-in-tab) .bsp-home-hi.has-faces {\n  display: grid;\n  grid-template-columns: auto 1fr;\n  column-gap: 10px;\n  align-items: center;\n}\n:host(.bsp-in-tab) .bsp-home-faces {\n  display: flex;\n  grid-row: span 2;\n  --bsp-head-ring: var(--bsp-bg);\n}\n:host(.bsp-in-tab) .bsp-home h2 {\n  font-size: var(--bm-font-size-lg, 16px);\n  font-weight: 600;\n  letter-spacing: 0;\n}\n:host(.bsp-in-tab) .bsp-home-hi p {\n  font-size: var(--bm-font-size-sm, 13px);\n  color: var(--bsp-muted);\n}\n:host(.bsp-in-tab) .bsp-start {\n  margin: 0 12px 14px;\n  height: 38px;\n  border-radius: var(--bm-radius-md, 8px);\n  font-size: var(--bm-font-size-sm, 13px);\n}\n:host(.bsp-in-tab) .bsp-home-label {\n  padding: 0 12px 6px;\n  font-size: var(--bm-font-size-xs, 11px);\n}\n:host(.bsp-in-tab) .bsp-earlier {\n  border: none;\n  border-top: 1px solid var(--bsp-line);\n  border-radius: 0;\n  background: transparent;\n}\n:host(.bsp-in-tab) .bsp-earlier button {\n  padding: calc(10px * var(--bm-density, 1)) calc(12px * var(--bm-density, 1));\n  gap: 10px;\n  background: transparent;\n  border-bottom-color: var(--bsp-line);\n}\n:host(.bsp-in-tab) .bsp-earlier li:last-child button {\n  border-bottom: 1px solid var(--bsp-line);\n}\n:host(.bsp-in-tab) .bsp-earlier button:hover {\n  background: rgb(var(--bm-color-bg-hover, 243, 244, 246));\n}\n:host(.bsp-in-tab) .bsp-earlier button[aria-current=true] {\n  background: rgb(var(--bm-color-accent-subtle, 239, 246, 255));\n}\n:host(.bsp-in-tab) .bsp-earlier-title {\n  font-size: var(--bm-font-size-md, 15px);\n}\n:host(.bsp-in-tab) .bsp-earlier-date {\n  font-size: var(--bm-font-size-xs, 11px);\n  color: var(--bsp-muted);\n}\n:host(.bsp-in-tab) .bsp-earlier-preview {\n  font-size: var(--bm-font-size-sm, 13px);\n  color: var(--bsp-ink-soft);\n}\n:host(.bsp-in-tab) .bsp-earlier-line {\n  font-size: var(--bm-font-size-xs, 11px);\n}\n:host(.bsp-in-tab) .bsp-home .bsp-footnote {\n  padding: 12px;\n  font-size: var(--bm-font-size-xs, 11px);\n}\n:host([data-scheme="dark"]) .bsp-panel,\n:host([data-scheme="dark"]) .bsp-invite {\n  --bsp-bg: #111827;\n  --bsp-surface: #1F2937;\n  --bsp-ink: #F9FAFB;\n  --bsp-ink-2: #E5E7EB;\n  --bsp-ink-3: #D1D5DB;\n  --bsp-ink-body: #E5E7EB;\n  --bsp-ink-soft: #9CA3AF;\n  --bsp-muted: #9CA3AF;\n  --bsp-line: #374151;\n  --bsp-line-soft: #374151;\n  --bsp-field: #1F2937;\n  --bsp-field-line: #4B5563;\n  --bsp-ai-bg: #F9FAFB;\n  --bsp-ai-ink: #111827;\n  --bsp-chip-ink: #93C5FD;\n  --bsp-pill-ink: #F9FAFB;\n  --bsp-empty-send: #374151;\n  --bsp-error: #FCA5A5;\n  --bsp-error-bg: #3F1D1D;\n  --bsp-note-bg: #1F2937;\n  --bsp-you-ink: #FCD34D;\n  --bsp-you-bg: #422006;\n  --bsp-you-strip: #2A1C0B;\n  --bsp-team-ink: #93C5FD;\n  --bsp-team-bg: #172554;\n  --bsp-team-strip: #131E3A;\n  --bsp-done-ink: #86EFAC;\n  --bsp-done-bg: #052E16;\n  --bsp-done-strip: #0B2A18;\n}\n:host(.bsp-in-tab[data-scheme="dark"]) .bsp-earlier button:hover {\n  background: var(--bsp-surface);\n}\n:host(.bsp-in-tab[data-scheme="dark"]) .bsp-earlier button[aria-current=true] {\n  background: var(--bsp-team-bg);\n}\n:host([data-scheme="dark"]) .bsp-panel .bsp-banner.is-down {\n  background: #422006;\n  color: #FCD34D;\n}\n:host([data-scheme="dark"]) .bsp-panel .bsp-banner.is-back {\n  background: #052E16;\n  color: #86EFAC;\n}\n:where(.bsp-panel) *,\n:where(.bsp-panel) *::before,\n:where(.bsp-panel) *::after {\n  box-sizing: border-box;\n}\n:where(.bsp-panel) button {\n  font: inherit;\n  cursor: pointer;\n}\n:where(.bsp-panel) input,\n:where(.bsp-panel) textarea {\n  font: inherit;\n}\n.bsp-panel a {\n  color: var(--bsp-ink-2);\n  text-decoration: none;\n}\n.bsp-panel a:hover {\n  color: var(--bsp-ink);\n}\n.bsp-panel :focus-visible {\n  outline: 2px solid var(--bsp-accent);\n  outline-offset: 2px;\n}\n.bsp-hidden {\n  position: absolute;\n  width: 1px;\n  height: 1px;\n  overflow: hidden;\n  clip: rect(0 0 0 0);\n  white-space: nowrap;\n}\n.bsp-head {\n  background: var(--bsp-accent);\n  color: #FFFFFF;\n  padding-block: 16px;\n  padding-inline: 18px 12px;\n  display: flex;\n  align-items: center;\n  gap: 12px;\n  flex-shrink: 0;\n}\n.bsp-faces {\n  display: flex;\n  flex-shrink: 0;\n}\n.bsp-faces .wps-avatar-stack__item {\n  border: 2px solid var(--bsp-head-ring, var(--bsp-accent));\n  box-shadow: none;\n}\n.bsp-faces .wps-avatar-stack__item:first-child {\n  position: relative;\n  z-index: 1;\n}\n.bsp-faces .wps-avatar-letters,\n.bsp-pick-face .wps-avatar-letters {\n  font-size: 14px;\n}\n.bsp-titles {\n  flex: 1;\n  min-width: 0;\n  display: grid;\n  grid-template-columns: minmax(0, 1fr) auto;\n  align-items: center;\n  gap: 4px 12px;\n  line-height: 1.25;\n}\n.bsp-site {\n  font-size: 15px;\n  font-weight: 600;\n  white-space: nowrap;\n  overflow: hidden;\n  text-overflow: ellipsis;\n}\n.bsp-status {\n  grid-column: 1 / -1;\n  font-size: 12.5px;\n  opacity: 0.9;\n  overflow-wrap: anywhere;\n}\n.bsp-status:empty::before {\n  content: "\\a0";\n}\n.bsp-head-tools {\n  grid-area: 1 / 2;\n  display: flex;\n  gap: 8px;\n  margin-block: -5px;\n}\n.bsp-head-btn {\n  position: relative;\n  width: 28px;\n  height: 28px;\n  border-radius: 8px;\n  border: none;\n  background: transparent;\n  color: #FFFFFF;\n  display: flex;\n  align-items: center;\n  justify-content: center;\n  flex-shrink: 0;\n  padding: 0;\n}\n.bsp-head-btn::after {\n  content: "";\n  position: absolute;\n  inset: -4px;\n}\n.bsp-head-btn:hover {\n  background: rgba(255, 255, 255, 0.18);\n}\n.bsp-head-btn:focus-visible {\n  outline-color: #FFFFFF;\n  outline-offset: -2px;\n}\n.bsp-close-x {\n  display: none;\n}\n.bsp-panel.is-max,\n:host(.bsp-window) .bsp-panel {\n  --bsp-gutter: max(0px, calc((100vw - 880px) / 2));\n  position: fixed;\n  inset: 0;\n  width: auto;\n  height: auto;\n  max-height: none;\n  border-radius: 0;\n  box-shadow: none;\n  z-index: 2147483001;\n  padding-inline: var(--bsp-gutter);\n}\n.bsp-panel.is-max > .bsp-head,\n:host(.bsp-window) .bsp-panel > .bsp-head {\n  margin-inline: calc(-1 * var(--bsp-gutter));\n  padding-inline: calc(var(--bsp-gutter) + 18px) calc(var(--bsp-gutter) + 12px);\n}\n.bsp-panel.is-max > .bsp-head.has-back,\n:host(.bsp-window) .bsp-panel > .bsp-head.has-back {\n  padding-inline-start: calc(var(--bsp-gutter) + 12px);\n}\n:host(.bsp-window) .bsp-panel .bsp-close-down {\n  display: none;\n}\n:host(.bsp-window) .bsp-panel .bsp-close-x {\n  display: flex;\n}\n.bsp-head.has-back {\n  padding-inline-start: 12px;\n}\n[dir=rtl] .bsp-back svg {\n  transform: scaleX(-1);\n}\n.bsp-call-strip {\n  display: flex;\n  align-items: center;\n  gap: 6px;\n  padding-block: 6px;\n  padding-inline: 14px;\n  background: var(--bsp-bg);\n  border-bottom: 1px solid var(--bsp-line);\n  flex-shrink: 0;\n}\n.bsp-call-strip-btn {\n  display: inline-flex;\n  align-items: center;\n  gap: 5px;\n  height: 30px;\n  padding-inline: 10px;\n  border: 1px solid var(--bsp-line);\n  border-radius: 999px;\n  background: var(--bsp-bg);\n  color: var(--bsp-chip-ink);\n  font: inherit;\n  font-size: 13px;\n  font-weight: 500;\n  white-space: nowrap;\n  flex-shrink: 0;\n  cursor: pointer;\n}\n.bsp-call-strip-btn:hover {\n  background: var(--bsp-surface);\n}\n.bsp-panel.is-max > .bsp-call-strip,\n:host(.bsp-window) .bsp-panel > .bsp-call-strip {\n  margin-inline: calc(-1 * var(--bsp-gutter));\n  padding-inline: calc(var(--bsp-gutter) + 18px) calc(var(--bsp-gutter) + 12px);\n}\n.wps-avatar-letters {\n  font-size: 11px;\n  font-weight: 700;\n}\n.bsp-banner {\n  padding: 8px 16px;\n  font-size: 12.5px;\n  background: var(--bsp-note-bg);\n  color: var(--bsp-ink-3);\n  border-bottom: 1px solid var(--bsp-line-soft);\n  display: flex;\n  align-items: center;\n  gap: 8px;\n  flex-shrink: 0;\n}\n.bsp-hours {\n  display: flex;\n  gap: 10px;\n  align-items: flex-start;\n  padding: 12px 14px;\n  border-radius: 14px;\n  background: var(--bsp-note-bg);\n  border: 1px solid var(--bsp-line-soft);\n  font-size: 13px;\n  color: var(--bsp-ink-2);\n}\n.bsp-hours svg {\n  flex-shrink: 0;\n  margin-top: 1px;\n  color: var(--bsp-muted);\n}\n.bsp-hours strong {\n  display: block;\n  font-weight: 600;\n  color: var(--bsp-ink);\n}\n.bsp-list-wrap {\n  position: relative;\n  flex: 1;\n  min-height: 0;\n  display: flex;\n  flex-direction: column;\n}\n.bsp-list {\n  flex: 1;\n  overflow-x: hidden;\n  overflow-y: auto;\n  padding: 16px 16px 8px;\n  display: flex;\n  flex-direction: column;\n  gap: 10px;\n  background: var(--bsp-bg);\n  overscroll-behavior: contain;\n}\n.bsp-list::-webkit-scrollbar {\n  width: 8px;\n}\n.bsp-list::-webkit-scrollbar-thumb {\n  background: var(--bsp-line);\n  border-radius: 8px;\n}\n.bsp-list[data-typing] {\n  padding-bottom: 50px;\n}\n.bsp-list .wps-day-sep {\n  position: static;\n}\n.bsp-problem {\n  align-self: center;\n  margin: auto 0;\n  display: flex;\n  align-items: center;\n  gap: 6px;\n  font-size: 13.5px;\n  color: var(--bsp-error);\n}\n.bsp-problem svg {\n  flex-shrink: 0;\n}\n.bsp-older {\n  align-self: center;\n  border: none;\n  background: transparent;\n  color: var(--bsp-muted);\n  font-size: 12px;\n  padding: 4px 8px;\n}\n.bsp-text {\n  white-space: pre-wrap;\n  overflow-wrap: anywhere;\n}\n.bsp-text a,\n.bsp-panel .bsp-text a:hover {\n  color: inherit;\n  text-decoration: underline;\n  text-underline-offset: 2px;\n}\n.bsp-ai {\n  font-size: 10px;\n  font-weight: 700;\n  letter-spacing: 0.04em;\n  padding: 1px 5px;\n  border-radius: 4px;\n  background: var(--bsp-ai-bg);\n  color: var(--bsp-ai-ink);\n}\n.bsp-list [data-state=sending],\n.bsp-list [data-state=queued],\n.bsp-list [data-state=failed] {\n  opacity: 0.72;\n}\n.bsp-list [data-state=failed] .wps-msg-meta {\n  color: var(--bsp-error);\n  font-size: 12.5px;\n  gap: 6px;\n}\n.bsp-retry {\n  margin: -12px -12px -12px 0;\n  padding: 0 12px;\n  height: 44px;\n  border: none;\n  background: transparent;\n  color: var(--bsp-error);\n  font-size: 12.5px;\n  font-weight: 600;\n  text-decoration: underline;\n}\n.bsp-banner.is-down {\n  background: #FEF3C7;\n  color: #92400E;\n  border-bottom: none;\n  font-size: 13px;\n  line-height: 1.35;\n}\n.bsp-banner.is-back {\n  background: #DCFCE7;\n  color: #166534;\n  border-bottom: none;\n  font-size: 13px;\n  line-height: 1.35;\n}\n.bsp-spin {\n  animation: bsp-spin 1s linear infinite;\n  display: inline-flex;\n}\n@keyframes bsp-spin {\n  to {\n    transform: rotate(360deg);\n  }\n}\n@media (prefers-reduced-motion: reduce) {\n  .bsp-spin,\n  .bsp-skel {\n    animation: none;\n  }\n}\n.bsp-skel {\n  display: inline-block;\n  vertical-align: middle;\n  height: 0.75em;\n  border-radius: 8px;\n  background: currentColor;\n  opacity: 0.1;\n  animation: bsp-skel 1.4s ease-in-out infinite;\n}\n@keyframes bsp-skel {\n  50% {\n    opacity: 0.05;\n  }\n}\n.bsp-list > .bsp-skel {\n  flex: none;\n  height: 40px;\n  border-radius: 16px;\n}\n.bsp-list > .bsp-skel:nth-child(2) {\n  margin-inline-start: auto;\n}\n.bsp-list > .bsp-skel:last-child {\n  height: 60px;\n}\n.bsp-skel-composer {\n  flex-shrink: 0;\n  padding: 8px 12px 12px;\n}\n.bsp-skel-composer > .bsp-skel,\n.bsp-home > .bsp-skel {\n  height: 46px;\n  border-radius: 99px;\n}\n.bsp-skel-row {\n  display: flex;\n  flex-direction: column;\n  gap: 10px;\n  padding: 18px 14px;\n}\n.bsp-skel-row + .bsp-skel-row {\n  border-top: 1px solid var(--bsp-line-soft);\n}\n.bsp-file-notice {\n  margin: 0 12px 8px;\n  padding-inline-start: 12px;\n  display: flex;\n  gap: 10px;\n  align-items: center;\n  background: #FFFBEB;\n  border: 1px solid #FDE68A;\n  border-radius: 14px;\n  color: #78350F;\n  font-size: 14px;\n  line-height: 1.4;\n  flex-shrink: 0;\n}\n.bsp-file-notice-text {\n  flex: 1;\n  padding: 10px 0;\n}\n.bsp-file-notice-close {\n  width: 44px;\n  height: 44px;\n  border: none;\n  background: transparent;\n  color: #78350F;\n  display: flex;\n  align-items: center;\n  justify-content: center;\n  padding: 0;\n  flex-shrink: 0;\n}\n.bsp-input.is-invalid {\n  border-color: #DC2626;\n}\n.bsp-error {\n  display: flex;\n  gap: 6px;\n  align-items: flex-start;\n}\n.bsp-error svg {\n  flex-shrink: 0;\n  margin-top: 2px;\n}\n.bsp-secondary {\n  height: 40px;\n  padding: 0 16px;\n  border: 1px solid var(--bsp-accent);\n  border-radius: 10px;\n  background: var(--bsp-bg);\n  color: var(--bsp-accent);\n  font-size: 14px;\n  font-weight: 600;\n}\n.bsp-panel.is-phone .bsp-secondary {\n  height: 48px;\n  border-radius: 12px;\n  font-size: 15px;\n}\n.bsp-sources {\n  display: flex;\n  flex-wrap: wrap;\n  gap: 6px;\n  align-items: center;\n}\n.bsp-sources.is-cards {\n  flex-flow: column;\n  align-items: stretch;\n  min-width: 0;\n}\n.bsp-panel .bsp-chip {\n  display: flex;\n  align-items: center;\n  gap: 10px;\n  padding: 8px;\n  padding-inline-end: 12px;\n  border: 1px solid var(--bsp-line);\n  border-radius: 12px;\n  background: var(--bsp-bg);\n  color: var(--bsp-pill-ink);\n  font-size: 13px;\n  font-weight: 600;\n  line-height: 1.3;\n}\n.bsp-chip-icon {\n  flex-shrink: 0;\n  display: flex;\n  align-items: center;\n  justify-content: center;\n  width: 30px;\n  height: 30px;\n  border-radius: 8px;\n  background: var(--bsp-surface);\n  color: var(--bsp-muted);\n}\n.bsp-chip-text {\n  flex: 1;\n  min-width: 0;\n  display: flex;\n  flex-direction: column;\n  gap: 1px;\n}\n.bsp-chip-name,\n.bsp-chip-host {\n  overflow: hidden;\n  text-overflow: ellipsis;\n  white-space: nowrap;\n}\n.bsp-chip-host {\n  display: flex;\n  align-items: center;\n  gap: 5px;\n  font-size: 12px;\n  font-weight: 400;\n  color: var(--bsp-muted);\n}\n.bsp-chip > svg {\n  flex-shrink: 0;\n  color: var(--bsp-chip-ink);\n}\n.bsp-panel a.bsp-chip:hover {\n  border-color: var(--bsp-field-line);\n  background: var(--bsp-note-bg);\n  color: var(--bsp-pill-ink);\n}\n.bsp-panel .bsp-source {\n  padding: 8px 12px;\n  border: 1px solid var(--bsp-line);\n  border-radius: 12px;\n  background: var(--bsp-bg);\n  color: var(--bsp-ink);\n  font-size: 13px;\n  line-height: 1.35;\n  display: inline-flex;\n  align-items: center;\n  gap: 8px;\n  text-align: start;\n}\n.bsp-panel .bsp-source:hover {\n  background: var(--bsp-note-bg);\n}\n.bsp-source svg {\n  flex-shrink: 0;\n}\n.bsp-dots {\n  display: inline-flex;\n  align-items: center;\n  height: 20px;\n  color: var(--bsp-muted);\n}\n.bsp-card {\n  align-self: stretch;\n  border: 1px solid var(--bsp-line);\n  border-radius: 16px;\n  padding: 14px;\n  display: flex;\n  flex-direction: column;\n  gap: 10px;\n  background: var(--bsp-bg);\n}\n.bsp-card-title {\n  font-size: 13.5px;\n  font-weight: 600;\n  color: var(--bsp-ink);\n  margin: 0;\n}\n.bsp-card-text {\n  font-size: 12.5px;\n  color: var(--bsp-ink-3);\n  margin: 0;\n}\n.bsp-card-row {\n  display: flex;\n  gap: 8px;\n}\n.bsp-card > .bsp-input {\n  flex: none;\n}\n.bsp-input {\n  flex: 1;\n  min-width: 0;\n  height: 40px;\n  border: 1px solid var(--bsp-field-line);\n  border-radius: 10px;\n  padding: 0 12px;\n  font-size: 14px;\n  color: var(--bsp-ink);\n  background: var(--bsp-field);\n}\n.bsp-primary {\n  height: 40px;\n  padding: 0 16px;\n  border: none;\n  border-radius: 10px;\n  background: var(--bsp-accent);\n  color: #FFFFFF;\n  font-size: 14px;\n  font-weight: 600;\n}\n.bsp-primary[disabled] {\n  opacity: 0.6;\n  cursor: default;\n}\n.bsp-error {\n  font-size: 13.5px;\n  line-height: 1.45;\n  color: var(--bsp-error);\n  margin: 0;\n}\n.bsp-suggestions {\n  padding: 4px 16px 10px;\n  display: flex;\n  gap: 8px;\n  flex-wrap: wrap;\n  flex-shrink: 0;\n}\n.bsp-pill {\n  height: 34px;\n  padding: 0 14px;\n  border-radius: 999px;\n  border: 1px solid var(--bsp-line);\n  background: var(--bsp-bg);\n  color: var(--bsp-pill-ink);\n  font-size: 13px;\n  font-weight: 500;\n}\n.bsp-pill:hover {\n  background: var(--bsp-surface);\n}\n.bsp-pill.is-main {\n  border-color: var(--bsp-accent);\n  color: var(--bsp-chip-ink);\n  font-weight: 600;\n}\n.bsp-offer {\n  padding: 4px 16px 10px;\n  flex-shrink: 0;\n}\n.bsp-offer .bsp-pill {\n  width: 100%;\n  height: 46px;\n  font-size: 15px;\n}\n.bsp-chat {\n  display: contents;\n}\n.bsp-composer {\n  flex-shrink: 0;\n}\n[dir=rtl] .bsp-invite__send svg {\n  transform: scaleX(-1);\n}\n.bsp-closed-note {\n  padding: 8px 16px 0;\n  font-size: 13px;\n  color: var(--bsp-muted);\n  text-align: center;\n}\n.bsp-form {\n  flex: 1;\n  overflow-y: auto;\n  padding: 24px 20px;\n  display: flex;\n  flex-direction: column;\n  gap: 16px;\n}\n.bsp-form > * {\n  flex-shrink: 0;\n}\n.bsp-form h2 {\n  margin: 0;\n  font-size: 20px;\n  font-weight: 700;\n  letter-spacing: -0.01em;\n}\n.bsp-form p.bsp-intro {\n  margin: -10px 0 0;\n  font-size: 14.5px;\n  color: var(--bsp-ink-3);\n  line-height: 1.5;\n}\n.bsp-form label {\n  font-size: 14px;\n  font-weight: 600;\n  margin-bottom: -8px;\n}\n.bsp-field {\n  height: 48px;\n  border: 1px solid var(--bsp-field-line);\n  border-radius: 12px;\n  padding: 0 14px;\n  font-size: 16px;\n  color: var(--bsp-ink);\n  background: var(--bsp-field);\n}\n.bsp-field.is-invalid {\n  border-color: #DC2626;\n}\n.bsp-form .bsp-secondary {\n  height: 50px;\n  border-radius: 12px;\n  font-size: 16px;\n}\n.bsp-form .bsp-primary {\n  height: 50px;\n  border-radius: 12px;\n  font-size: 16px;\n  margin-top: 4px;\n}\n.bsp-footnote {\n  font-size: 12.5px;\n  color: var(--bsp-muted);\n  text-align: center;\n  margin: 0;\n}\n.bsp-home {\n  flex: 1;\n  overflow-y: auto;\n  padding: 20px 16px;\n  display: flex;\n  flex-direction: column;\n  gap: 16px;\n  background: var(--bsp-note-bg);\n}\n.bsp-home-hi {\n  display: flex;\n  flex-direction: column;\n  gap: 4px;\n}\n.bsp-home-faces {\n  display: none;\n}\n.bsp-home h2 {\n  margin: 0;\n  font-size: 21px;\n  font-weight: 700;\n  letter-spacing: -0.01em;\n  color: var(--bsp-ink);\n}\n.bsp-home-hi p {\n  margin: 0;\n  font-size: 14.5px;\n  color: var(--bsp-ink-3);\n}\n.bsp-start {\n  height: 48px;\n  border: none;\n  border-radius: 999px;\n  background: var(--bsp-accent);\n  color: #FFFFFF;\n  font-size: 15.5px;\n  font-weight: 600;\n  display: flex;\n  align-items: center;\n  justify-content: center;\n  gap: 8px;\n  flex-shrink: 0;\n}\n.bsp-home-label {\n  font-size: 13px;\n  font-weight: 600;\n  color: var(--bsp-muted);\n}\n.bsp-earlier {\n  list-style: none;\n  margin: 0;\n  padding: 0;\n  background: var(--bsp-bg);\n  border: 1px solid var(--bsp-line);\n  border-radius: 14px;\n  overflow: hidden;\n  flex-shrink: 0;\n}\n.bsp-earlier button {\n  width: 100%;\n  text-align: start;\n  border: none;\n  border-bottom: 1px solid var(--bsp-line-soft);\n  background: var(--bsp-bg);\n  padding: 14px;\n  display: flex;\n  gap: 12px;\n  align-items: center;\n  color: var(--bsp-ink);\n}\n.bsp-earlier li:last-child button {\n  border-bottom: none;\n}\n.bsp-earlier button:hover {\n  background: var(--bsp-surface);\n}\n.bsp-earlier .wps-avatar-letters {\n  font-size: 13px;\n}\n.bsp-earlier-text {\n  flex: 1;\n  min-width: 0;\n  display: flex;\n  flex-direction: column;\n  gap: 3px;\n  line-height: 1.25;\n}\n.bsp-earlier-top {\n  display: flex;\n  justify-content: space-between;\n  align-items: baseline;\n  gap: 8px;\n}\n.bsp-earlier-title {\n  font-size: 15px;\n  font-weight: 600;\n  white-space: nowrap;\n  overflow: hidden;\n  text-overflow: ellipsis;\n}\n.bsp-earlier-date {\n  font-size: 12px;\n  color: var(--bsp-muted);\n  flex-shrink: 0;\n}\n.bsp-earlier-preview {\n  font-size: 13.5px;\n  color: var(--bsp-ink-3);\n  white-space: nowrap;\n  overflow: hidden;\n  text-overflow: ellipsis;\n}\n.bsp-earlier-line {\n  font-size: 12px;\n  color: var(--bsp-muted);\n  display: flex;\n  gap: 8px;\n  align-items: center;\n}\n.bsp-rated-chip {\n  display: inline-flex;\n  gap: 4px;\n  align-items: center;\n  padding: 1px 8px;\n  border-radius: 999px;\n  background: var(--bsp-surface);\n  color: var(--bsp-ink-2);\n  font-weight: 600;\n}\n.bsp-home .bsp-footnote {\n  font-size: 13px;\n  line-height: 1.5;\n}\n.bsp-unread {\n  min-width: 20px;\n  height: 20px;\n  padding: 0 6px;\n  border-radius: 10px;\n  background: #DC2626;\n  color: #FFFFFF;\n  font-size: 11px;\n  font-weight: 700;\n  display: inline-flex;\n  align-items: center;\n  justify-content: center;\n}\n.bsp-rating {\n  position: relative;\n  padding: 16px;\n  gap: 12px;\n  box-shadow: 0 4px 14px rgba(17, 24, 39, 0.06);\n  animation: bsp-rise 0.3s cubic-bezier(.16, 1, .3, 1);\n}\n@keyframes bsp-rise {\n  from {\n    opacity: 0;\n    transform: translateY(8px);\n  }\n  to {\n    opacity: 1;\n    transform: none;\n  }\n}\n@media (prefers-reduced-motion: reduce) {\n  .bsp-rating {\n    animation: none;\n  }\n}\n.bsp-rating.is-done {\n  animation: none;\n}\n.bsp-rating-skip {\n  position: absolute;\n  top: 4px;\n  inset-inline-end: 4px;\n  width: 44px;\n  height: 44px;\n  border-radius: 12px;\n  border: none;\n  background: transparent;\n  color: #9CA3AF;\n  display: flex;\n  align-items: center;\n  justify-content: center;\n  padding: 0;\n}\n.bsp-rating-skip:hover {\n  background: var(--bsp-surface);\n}\n.bsp-rating-head {\n  display: flex;\n  gap: 10px;\n  align-items: center;\n}\n.bsp-rating-head.is-asking {\n  padding-inline-end: 36px;\n}\n.bsp-rating-head .wps-avatar-letters {\n  font-size: 12px;\n}\n.bsp-panel .bsp-card.bsp-rating .bsp-rating-title {\n  font-size: 15.5px;\n  font-weight: 600;\n  color: var(--bsp-ink);\n}\n.bsp-rate-row {\n  display: flex;\n  gap: 8px;\n}\n.bsp-rate {\n  flex: 1;\n  height: 44px;\n  border-radius: 999px;\n  border: 1px solid var(--bsp-field-line);\n  background: var(--bsp-bg);\n  color: var(--bsp-ink);\n  font-size: 15px;\n  font-weight: 600;\n  display: inline-flex;\n  align-items: center;\n  justify-content: center;\n  gap: 8px;\n}\n.bsp-rate[aria-pressed=true] {\n  background: var(--bsp-accent);\n  border-color: var(--bsp-accent);\n  color: #FFFFFF;\n}\n.bsp-rating-form {\n  display: flex;\n  flex-direction: column;\n  gap: 8px;\n}\n.bsp-rating-label {\n  font-size: 14px;\n  font-weight: 600;\n  color: var(--bsp-ink-2);\n}\n.bsp-rating-label span {\n  font-weight: 400;\n  color: var(--bsp-muted);\n}\n.bsp-textarea {\n  border: 1px solid var(--bsp-field-line);\n  border-radius: 12px;\n  padding: 10px 12px;\n  font-size: 16px;\n  line-height: 1.45;\n  color: var(--bsp-ink);\n  background: var(--bsp-field);\n  resize: none;\n}\n.bsp-rating-actions {\n  display: flex;\n  justify-content: flex-end;\n  gap: 8px;\n}\n.bsp-text-btn {\n  height: 44px;\n  padding: 0 16px;\n  border: none;\n  background: transparent;\n  color: var(--bsp-ink-3);\n  font-size: 15px;\n}\n.bsp-rating-send {\n  height: 44px;\n  padding: 0 20px;\n  border: none;\n  border-radius: 999px;\n  background: var(--bsp-accent);\n  color: #FFFFFF;\n  font-size: 15px;\n  font-weight: 600;\n}\n.bsp-rated-icon {\n  width: 32px;\n  height: 32px;\n  border-radius: 50%;\n  background: var(--bsp-surface);\n  color: var(--bsp-ink-2);\n  display: flex;\n  align-items: center;\n  justify-content: center;\n  flex-shrink: 0;\n}\n.bsp-rated-text {\n  display: flex;\n  flex-direction: column;\n  gap: 2px;\n}\n.bsp-panel .bsp-card.bsp-rating.is-done .bsp-rating-title {\n  font-size: 15px;\n}\n.bsp-rated-line {\n  font-size: 13px;\n  color: var(--bsp-muted);\n}\n.bsp-panel.is-phone {\n  position: fixed;\n  inset: 0;\n  width: auto;\n  height: auto;\n  max-height: none;\n  border-radius: 0;\n  box-shadow: none;\n  z-index: 2147483001;\n}\n.bsp-panel.is-phone .bsp-head {\n  padding-block: 18px 16px;\n  padding-inline: 16px 12px;\n}\n.bsp-panel.is-phone .bsp-site {\n  font-size: 16px;\n}\n.bsp-panel.is-phone .bsp-status {\n  font-size: 13px;\n  opacity: 0.92;\n}\n.bsp-panel.is-phone .bsp-head-tools {\n  gap: 14px;\n}\n.bsp-panel.is-phone .bsp-head-btn {\n  width: 30px;\n  height: 30px;\n  border-radius: 10px;\n}\n.bsp-panel.is-phone .bsp-head-btn::after {\n  inset: -7px;\n}\n.bsp-panel.is-phone .bsp-call-strip {\n  padding-block: 8px;\n}\n.bsp-panel.is-phone .bsp-call-strip-btn {\n  height: 36px;\n}\n.bsp-panel.is-phone .bsp-head.has-back {\n  padding-inline: 12px;\n  gap: 10px;\n}\n.bsp-panel.is-phone .has-back .bsp-faces {\n  padding-inline-start: 4px;\n}\n.bsp-panel.is-phone .bsp-close-x {\n  display: flex;\n}\n.bsp-panel.is-phone .bsp-close-down {\n  display: none;\n}\n.bsp-panel.is-phone .bsp-list {\n  padding: 18px 16px 10px;\n  gap: 12px;\n}\n.bsp-panel.is-phone .bsp-list::-webkit-scrollbar {\n  width: 0;\n}\n.bsp-panel.is-phone .bsp-suggestions .bsp-pill {\n  height: 38px;\n  padding: 0 16px;\n  font-size: 14px;\n}\n.bsp-panel.is-phone .bsp-chip {\n  padding: 10px;\n  padding-inline-end: 14px;\n  font-size: 14px;\n}\n.bsp-panel.is-phone .bsp-home::-webkit-scrollbar {\n  width: 0;\n}\n.bsp-panel.is-phone .bsp-composer {\n  padding-bottom: 22px;\n}\n.bsp-panel.is-phone .wps-composer__editable {\n  font-size: 16px;\n}\n.bsp-panel.is-phone .bsp-card {\n  border-radius: 18px;\n  padding: 16px;\n  gap: 12px;\n}\n.bsp-panel.is-phone .bsp-card.bsp-rating {\n  border-radius: 16px;\n}\n.bsp-panel.is-phone .bsp-card-title {\n  font-size: 15px;\n}\n.bsp-panel.is-phone .bsp-card-text {\n  font-size: 13.5px;\n}\n.bsp-panel.is-phone .bsp-card-row {\n  flex-direction: column;\n}\n.bsp-panel.is-phone .bsp-input {\n  height: 48px;\n  border-radius: 12px;\n  padding: 0 14px;\n  font-size: 16px;\n}\n.bsp-panel.is-phone .bsp-card .bsp-primary {\n  height: 48px;\n  border-radius: 12px;\n  font-size: 15px;\n}\n.bsp-invite {\n  position: absolute;\n  right: 0;\n  bottom: 72px;\n  width: 352px;\n  box-sizing: border-box;\n  padding: 16px;\n  border-radius: 18px;\n  background: var(--bsp-bg);\n  color: var(--bsp-ink);\n  box-shadow: 0 18px 48px rgba(17, 24, 39, 0.18), 0 1px 3px rgba(17, 24, 39, 0.08);\n  display: flex;\n  flex-direction: column;\n  gap: 12px;\n  font-family: inherit;\n  font-size: 14px;\n  line-height: 1.45;\n  -webkit-font-smoothing: antialiased;\n  text-align: start;\n  animation: bsp-in 0.3s cubic-bezier(.16, 1, .3, 1);\n}\n.is-left .bsp-invite {\n  right: auto;\n  left: 0;\n}\n:where(.bsp-invite) *,\n:where(.bsp-invite) *::before,\n:where(.bsp-invite) *::after {\n  box-sizing: border-box;\n}\n:where(.bsp-invite) button {\n  font: inherit;\n  cursor: pointer;\n}\n.bsp-invite :focus-visible {\n  outline: 2px solid var(--bsp-accent);\n  outline-offset: 2px;\n}\n@keyframes bsp-in {\n  from {\n    opacity: 0;\n    transform: translateY(12px);\n  }\n  to {\n    opacity: 1;\n    transform: none;\n  }\n}\n@media (prefers-reduced-motion: reduce) {\n  .bsp-invite {\n    animation: none;\n  }\n}\n.bsp-invite__top {\n  display: flex;\n  align-items: center;\n  gap: 10px;\n}\n.bsp-invite__face {\n  position: relative;\n  display: flex;\n  flex: none;\n}\n.bsp-invite__face .wps-avatar-letters {\n  font-size: 14px;\n}\n.bsp-invite__who {\n  flex: 1;\n  min-width: 0;\n  display: flex;\n  flex-direction: column;\n  gap: 1px;\n}\n.bsp-invite__name {\n  font-size: 15px;\n  font-weight: 600;\n  display: flex;\n  align-items: center;\n  gap: 6px;\n}\n.bsp-invite__line {\n  font-size: 12.5px;\n  color: var(--bsp-muted);\n}\n.bsp-invite__close {\n  width: 36px;\n  height: 36px;\n  border: none;\n  border-radius: 10px;\n  background: transparent;\n  color: var(--bsp-muted);\n  display: flex;\n  align-items: center;\n  justify-content: center;\n  flex: none;\n}\n.bsp-invite__close:hover {\n  background: var(--bsp-surface);\n}\n.bsp-invite__text {\n  margin: 0;\n  font-size: 15px;\n  line-height: 1.5;\n  color: var(--bsp-ink);\n  white-space: pre-wrap;\n}\n.bsp-invite__reply {\n  display: flex;\n  gap: 8px;\n}\n.bsp-invite__reply input {\n  flex: 1;\n  min-width: 0;\n  height: 40px;\n  border: 1px solid var(--bsp-field-line);\n  border-radius: 20px;\n  padding: 0 16px;\n  font: inherit;\n  font-size: 14px;\n  color: var(--bsp-ink);\n  background: var(--bsp-field);\n  outline: none;\n}\n.bsp-invite__send {\n  width: 40px;\n  height: 40px;\n  border-radius: 50%;\n  border: none;\n  background: var(--bsp-empty-send);\n  color: #fff;\n  display: flex;\n  align-items: center;\n  justify-content: center;\n  flex: none;\n}\n.bsp-invite__send.is-ready {\n  background: var(--bsp-accent);\n}\n@media (max-width: 600px) {\n  .bsp-invite {\n    position: fixed;\n    left: 14px;\n    right: 14px;\n    bottom: 92px;\n    width: auto;\n    border-radius: 18px;\n    box-shadow: 0 18px 48px rgba(17, 24, 39, 0.2), 0 1px 3px rgba(17, 24, 39, 0.08);\n  }\n  .is-left .bsp-invite {\n    left: 14px;\n    right: 14px;\n  }\n  .bsp-invite__close {\n    width: 40px;\n    height: 40px;\n    border-radius: 12px;\n  }\n  .bsp-invite__close svg {\n    width: 20px;\n    height: 20px;\n  }\n  .bsp-invite__send svg {\n    width: 19px;\n    height: 19px;\n  }\n  .bsp-invite__text {\n    font-size: 15.5px;\n  }\n  .bsp-invite__reply input {\n    height: 44px;\n    border-radius: 22px;\n    font-size: 16px;\n  }\n  .bsp-invite__send {\n    width: 44px;\n    height: 44px;\n  }\n}\n.bsp-panel.is-wide {\n  width: 800px;\n  height: 636px;\n}\n.bsp-ring {\n  background: #111827;\n  color: #FFFFFF;\n  padding: 20px 16px 16px;\n  display: flex;\n  flex-direction: column;\n  align-items: center;\n  gap: 14px;\n  flex-shrink: 0;\n}\n.bsp-ring-face {\n  position: relative;\n  width: 68px;\n  height: 68px;\n  display: flex;\n}\n.bsp-ring-face .wps-avatar-letters {\n  font-size: 26px;\n}\n.bsp-ring-wave {\n  position: absolute;\n  inset: 0;\n  border-radius: 50%;\n  border: 2px solid rgba(253, 230, 138, 0.7);\n  animation: bsp-wave 1.6s ease-out infinite;\n}\n.bsp-ring-wave.is-late {\n  animation-delay: 0.8s;\n}\n@keyframes bsp-wave {\n  from {\n    transform: scale(1);\n    opacity: 1;\n  }\n  to {\n    transform: scale(1.55);\n    opacity: 0;\n  }\n}\n@media (prefers-reduced-motion: reduce) {\n  .bsp-ring-wave {\n    display: none;\n  }\n}\n.bsp-ring-texts {\n  display: flex;\n  flex-direction: column;\n  align-items: center;\n  gap: 3px;\n  text-align: center;\n}\n.bsp-ring-texts strong {\n  font-size: 17px;\n  font-weight: 700;\n}\n.bsp-ring-texts > span {\n  font-size: 13px;\n  color: #D1D5DB;\n}\n.bsp-ring-texts .bsp-ring-state {\n  display: inline-flex;\n  align-items: center;\n  gap: 6px;\n  margin-top: 4px;\n  font-size: 12px;\n  color: #FDE68A;\n}\n.bsp-ring-row {\n  align-self: stretch;\n  display: flex;\n  gap: 8px;\n}\n.bsp-ring-row .bsp-pill-call {\n  flex: 1;\n}\n.bsp-pill-call {\n  align-self: stretch;\n  height: 40px;\n  padding: 0 14px;\n  border-radius: 999px;\n  border: none;\n  font-size: 13.5px;\n  font-weight: 600;\n  color: #FFFFFF;\n  display: inline-flex;\n  align-items: center;\n  justify-content: center;\n  gap: 8px;\n}\n.bsp-pill-call.is-decline {\n  background: #DC2626;\n}\n.bsp-pill-call.is-accept {\n  background: #16A34A;\n}\n.bsp-pill-call.is-video {\n  background: #374151;\n}\n.bsp-ring-card {\n  width: 320px;\n  padding: 18px 16px 16px;\n  gap: 12px;\n}\n.bsp-ring-card .bsp-ring-state {\n  display: none;\n}\n@media (max-width: 600px) {\n  .bsp-ring-card {\n    width: auto;\n  }\n}\n.bsp-call {\n  position: relative;\n  height: 280px;\n  flex-shrink: 0;\n  background: #111827;\n}\n.bsp-panel.is-wide .bsp-call {\n  height: 400px;\n}\n.bsp-panel.is-phone .bsp-call {\n  height: 46vh;\n}\n.bsp-call-waiting {\n  background: #111827;\n  color: #FFFFFF;\n  padding: 12px 14px;\n  display: flex;\n  align-items: center;\n  justify-content: space-between;\n  gap: 10px;\n  flex-shrink: 0;\n}\n.bsp-call-line {\n  font-size: 13px;\n  color: #D1D5DB;\n  min-width: 0;\n  overflow: hidden;\n  text-overflow: ellipsis;\n  white-space: nowrap;\n}\n.bsp-round {\n  width: 38px;\n  height: 38px;\n  border-radius: 50%;\n  border: none;\n  background: #DC2626;\n  color: #FFFFFF;\n  display: flex;\n  align-items: center;\n  justify-content: center;\n  padding: 0;\n  flex-shrink: 0;\n}\n.bsp-round:hover {\n  background: #B91C1C;\n}\n.bsp-sharing {\n  padding: 9px 14px;\n  background: #E8F0FE;\n  color: #174EA6;\n  font-size: 13px;\n  display: flex;\n  align-items: center;\n  gap: 10px;\n  flex-shrink: 0;\n}\n.bsp-sharing > span {\n  flex: 1;\n}\n.bsp-sharing button {\n  height: 30px;\n  padding: 0 12px;\n  border-radius: 8px;\n  border: 1px solid #174EA6;\n  background: #FFFFFF;\n  color: #174EA6;\n  font-size: 12.5px;\n  font-weight: 600;\n}\n.bsp-screen-ask .bsp-card-title {\n  font-size: 14px;\n}\n.bsp-screen-ask .bsp-card-text {\n  line-height: 1.5;\n}\n.bsp-screen-ask-head {\n  display: flex;\n  align-items: center;\n  gap: 10px;\n}\n.bsp-screen-ask-icon {\n  width: 34px;\n  height: 34px;\n  border-radius: 10px;\n  background: #EFF6FF;\n  color: var(--bsp-accent);\n  display: flex;\n  align-items: center;\n  justify-content: center;\n  flex-shrink: 0;\n}\n.bsp-screen-ask .bsp-primary {\n  height: 38px;\n  font-size: 13.5px;\n}\n.bsp-plain {\n  height: 38px;\n  padding: 0 14px;\n  border: 1px solid var(--bsp-line);\n  border-radius: 10px;\n  background: var(--bsp-bg);\n  color: var(--bsp-ink-2);\n  font-size: 13.5px;\n  font-weight: 500;\n}\n.bsp-plain:hover {\n  background: var(--bsp-surface);\n}\n.bsp-choose {\n  flex: 1;\n  min-height: 0;\n  overflow-y: auto;\n  padding: 20px 16px;\n}\n.bsp-choose h2 {\n  margin: 0 0 4px;\n  font-size: 18px;\n  color: var(--bsp-ink);\n}\n.bsp-picks {\n  display: flex;\n  flex-direction: column;\n  gap: 8px;\n  margin-top: 12px;\n}\n.bsp-pick {\n  display: flex;\n  align-items: center;\n  gap: 12px;\n  width: 100%;\n  padding: 10px 12px;\n  border: 1px solid var(--bsp-line);\n  border-radius: 12px;\n  background: var(--bsp-bg);\n  color: var(--bsp-ink);\n  font: inherit;\n  text-align: left;\n  cursor: pointer;\n}\n.bsp-pick:hover {\n  border-color: var(--bsp-accent);\n}\n.bsp-pick.is-on {\n  border-color: var(--bsp-accent);\n  box-shadow: 0 0 0 1px var(--bsp-accent);\n}\n.bsp-pick > span:last-child {\n  color: var(--bsp-muted);\n  font-size: 18px;\n}\n.bsp-pick-face {\n  flex: none;\n  display: grid;\n  place-items: center;\n  width: 40px;\n  height: 40px;\n}\n.bsp-pick-face.is-other {\n  border-radius: 50%;\n  background: var(--bsp-surface);\n  color: var(--bsp-ink-2);\n  font-weight: 600;\n}\n.bsp-pick-face .wps-avatar-img {\n  background: none;\n}\n.bsp-pick-text {\n  flex: 1;\n  min-width: 0;\n  display: flex;\n  flex-direction: column;\n  gap: 2px;\n}\n.bsp-pick-text > span {\n  display: flex;\n  align-items: center;\n  gap: 5px;\n  font-size: 13px;\n  color: var(--bsp-muted);\n}\n.bsp-pick-text > .bsp-pick-then {\n  font-size: 12px;\n  color: var(--bsp-ink-soft);\n}\n.bsp-pick-dot {\n  flex: none;\n  width: 7px;\n  height: 7px;\n  border-radius: 50%;\n  background: var(--bsp-field-line);\n}\n.bsp-pick-dot.is-on {\n  background: #16a34a;\n}\n.bsp-dept-bar {\n  display: flex;\n  align-items: center;\n  justify-content: center;\n  gap: 8px;\n  margin: 4px 0 8px;\n  font-size: 13px;\n  color: var(--bsp-ink-3);\n}\n.bsp-dept-bar button {\n  padding: 0;\n  border: 0;\n  background: none;\n  color: var(--bsp-accent);\n  font: inherit;\n  text-decoration: underline;\n  cursor: pointer;\n}\n.bsp-move {\n  align-self: stretch;\n  display: flex;\n  align-items: center;\n  gap: 10px;\n  margin: 2px 8px;\n  padding: 10px 12px;\n  border: 1px solid var(--bsp-line);\n  border-radius: 14px;\n  background: var(--bsp-note-bg);\n  font-size: 12.5px;\n  color: var(--bsp-ink-3);\n}\n.bsp-move > span:last-child {\n  display: flex;\n  flex-direction: column;\n  gap: 1px;\n}\n.bsp-move strong {\n  color: var(--bsp-ink);\n  font-size: 13.5px;\n  font-weight: 600;\n}\n.bsp-move-dot {\n  flex: none;\n  width: 10px;\n  height: 10px;\n  border-radius: 50%;\n}\n.bsp-sq {\n  flex-shrink: 0;\n  width: 8px;\n  height: 8px;\n  border-radius: 2px;\n}\n';

  // ── packages/widget/src/panel/help.css
  var help_default = '.bsp-help {\n  flex: 1;\n  overflow-y: auto;\n  overscroll-behavior: contain;\n  display: flex;\n  flex-direction: column;\n  color: var(--bsp-ink);\n}\n.bsp-help::-webkit-scrollbar {\n  width: 0;\n}\n.bsp-panel .bsp-help[hidden] {\n  display: none;\n}\n.bsp-help-list {\n  padding: 20px 16px;\n  gap: 16px;\n  background: var(--bsp-note-bg);\n}\n.bsp-help-heading {\n  margin: 0;\n  font-size: 21px;\n  font-weight: 700;\n  letter-spacing: -0.01em;\n  line-height: 1.25;\n}\n.bsp-help-search {\n  height: 48px;\n  padding: 0 14px;\n  background: var(--bsp-field);\n  border: 1px solid var(--bsp-field-line);\n  border-radius: 12px;\n  display: flex;\n  align-items: center;\n  gap: 10px;\n  flex-shrink: 0;\n}\n.bsp-help-search:focus-within {\n  border-color: var(--bsp-accent);\n  box-shadow: 0 0 0 1px var(--bsp-accent);\n}\n.bsp-help-search-icon {\n  display: flex;\n  color: var(--bsp-muted);\n  flex-shrink: 0;\n}\n.bsp-help-search input {\n  flex: 1;\n  min-width: 0;\n  height: 100%;\n  border: none;\n  outline: none;\n  background: transparent;\n  color: var(--bsp-ink);\n  font-size: 16px;\n  padding: 0;\n}\n.bsp-help-search input::placeholder {\n  color: var(--bsp-muted);\n}\n.bsp-help-search input::-webkit-search-cancel-button {\n  cursor: pointer;\n}\n.bsp-panel .bsp-help-search input:focus-visible {\n  outline: none;\n}\n.bsp-help-label {\n  font-size: 13px;\n  font-weight: 600;\n  color: var(--bsp-muted);\n  margin-bottom: -6px;\n}\n.bsp-help-card {\n  list-style: none;\n  margin: 0;\n  padding: 0;\n  background: var(--bsp-bg);\n  border: 1px solid var(--bsp-line);\n  border-radius: 14px;\n  overflow: hidden;\n  flex-shrink: 0;\n}\n.bsp-help-card li + li {\n  border-top: 1px solid var(--bsp-line-soft);\n}\n.bsp-panel .bsp-help-row {\n  width: 100%;\n  padding: 13px 14px;\n  border: none;\n  background: transparent;\n  color: var(--bsp-ink);\n  text-align: start;\n  display: flex;\n  align-items: center;\n  gap: 10px;\n  font-size: 15px;\n  line-height: 1.3;\n}\n.bsp-help-row:hover {\n  background: var(--bsp-note-bg);\n}\n.bsp-help-row.is-ask {\n  background: var(--bsp-note-bg);\n}\n.bsp-help-row.is-ask:hover {\n  background: var(--bsp-surface);\n}\n.bsp-help-row.is-ask .bsp-help-row-title {\n  color: var(--bsp-chip-ink);\n}\n.bsp-help-row-text {\n  flex: 1;\n  min-width: 0;\n  display: flex;\n  flex-direction: column;\n  gap: 2px;\n}\n.bsp-help-row-title {\n  font-weight: 600;\n  overflow-wrap: anywhere;\n}\n.bsp-help-row-snippet {\n  font-size: 13px;\n  color: var(--bsp-muted);\n}\n.bsp-help-chevron {\n  color: #9CA3AF;\n  font-size: 15px;\n  line-height: 1;\n  flex-shrink: 0;\n}\n[dir=rtl] .bsp-help-chevron {\n  transform: scaleX(-1);\n}\n.bsp-help-chat {\n  padding: 14px;\n  background: var(--bsp-bg);\n  border: 1px solid var(--bsp-line);\n  border-radius: 14px;\n  display: flex;\n  align-items: center;\n  gap: 12px;\n  flex-shrink: 0;\n}\n.bsp-help-chat-text {\n  flex: 1;\n  min-width: 0;\n  display: flex;\n  flex-direction: column;\n  gap: 2px;\n}\n.bsp-help-chat-title {\n  font-size: 15px;\n  font-weight: 600;\n}\n.bsp-help-chat-line {\n  font-size: 13px;\n  color: var(--bsp-muted);\n}\n.bsp-help-all {\n  align-self: center;\n  font-size: 13.5px;\n  color: var(--bsp-ink-3);\n  text-decoration: underline;\n}\n.bsp-panel a.bsp-help-all {\n  color: var(--bsp-ink-3);\n  text-decoration: underline;\n}\n.bsp-help-failed {\n  display: flex;\n  align-items: center;\n  justify-content: space-between;\n  gap: 10px;\n  font-size: 13.5px;\n  color: var(--bsp-ink-2);\n}\n.bsp-panel .bsp-help-pill {\n  height: 40px;\n  padding: 0 16px;\n  border-radius: 999px;\n  border: 1px solid var(--bsp-field-line);\n  background: var(--bsp-bg);\n  color: var(--bsp-ink);\n  font-size: 14.5px;\n  font-weight: 600;\n  flex-shrink: 0;\n}\n.bsp-help-pill:hover {\n  background: var(--bsp-surface);\n}\n.bsp-help-pill[disabled] {\n  opacity: 0.6;\n  cursor: default;\n}\n.bsp-help-pill.is-accent {\n  border: none;\n  background: var(--bsp-accent);\n  color: #FFFFFF;\n}\n.bsp-help-pill.is-accent:hover {\n  filter: brightness(0.95);\n}\n.bsp-help-article {\n  padding: 12px 18px 20px;\n  gap: 14px;\n  background: var(--bsp-bg);\n}\n.bsp-panel .bsp-help-back {\n  align-self: flex-start;\n  flex-shrink: 0;\n  height: 36px;\n  padding: 0 8px 0 2px;\n  border: none;\n  background: transparent;\n  color: var(--bsp-ink-3);\n  font-size: 14.5px;\n  display: inline-flex;\n  align-items: center;\n  gap: 4px;\n}\n.bsp-help-back-icon {\n  display: inline-flex;\n}\n[dir=rtl] .bsp-help-back-icon {\n  transform: scaleX(-1);\n}\n.bsp-help-title {\n  margin: 0;\n  font-size: 22px;\n  font-weight: 700;\n  line-height: 1.25;\n  letter-spacing: -0.01em;\n}\n.bsp-help-meta {\n  margin: -8px 0 0;\n  font-size: 13px;\n  color: var(--bsp-muted);\n}\n.bsp-help-body {\n  display: flex;\n  flex-direction: column;\n  gap: 12px;\n  font-size: 15.5px;\n  line-height: 1.65;\n  color: var(--bsp-ink-body);\n  overflow-wrap: anywhere;\n}\n.bsp-help-body > * {\n  margin: 0;\n}\n.bsp-help-body h2,\n.bsp-help-body h3,\n.bsp-help-body h4 {\n  margin: 6px 0 0;\n  font-size: 17px;\n  line-height: 1.35;\n  color: var(--bsp-ink);\n}\n.bsp-help-body ol,\n.bsp-help-body ul {\n  padding-inline-start: 22px;\n  display: flex;\n  flex-direction: column;\n  gap: 6px;\n  line-height: 1.55;\n}\n.bsp-help-body li {\n  margin: 0;\n}\n.bsp-help-body a {\n  color: var(--bsp-chip-ink);\n  text-decoration: underline;\n}\n.bsp-help-body img,\n.bsp-help-body video,\n.bsp-help-body iframe {\n  max-width: 100%;\n  height: auto;\n  border-radius: 12px;\n}\n.bsp-help-body figure {\n  margin: 0;\n  display: flex;\n  flex-direction: column;\n  gap: 6px;\n}\n.bsp-help-body figcaption {\n  font-size: 13px;\n  color: var(--bsp-muted);\n}\n.bsp-help-body .has-background {\n  padding: 12px 14px;\n  border-radius: 12px;\n}\n.bsp-help-body table {\n  border-collapse: collapse;\n  font-size: 14px;\n}\n.bsp-help-body td,\n.bsp-help-body th {\n  border: 1px solid var(--bsp-line);\n  padding: 6px 8px;\n}\n.bsp-help-feedback {\n  padding-top: 14px;\n  border-top: 1px solid var(--bsp-line-soft);\n  display: flex;\n  flex-direction: column;\n  gap: 10px;\n}\n.bsp-help-question {\n  display: flex;\n  align-items: center;\n  gap: 8px;\n}\n.bsp-help-question-label {\n  flex: 1;\n  font-size: 14.5px;\n  font-weight: 600;\n}\n.bsp-help-thanks {\n  margin: 0;\n  font-size: 14.5px;\n  color: var(--bsp-ink-3);\n}\n.bsp-help-missing {\n  display: flex;\n  flex-direction: column;\n  gap: 8px;\n}\n.bsp-help-missing label {\n  font-size: 14px;\n  font-weight: 600;\n}\n.bsp-help-missing textarea {\n  min-height: 64px;\n  border: 1px solid var(--bsp-field-line);\n  border-radius: 10px;\n  padding: 10px 12px;\n  font-size: 15px;\n  line-height: 1.45;\n  color: var(--bsp-ink);\n  background: var(--bsp-field);\n  resize: vertical;\n}\n.bsp-help-missing .bsp-help-pill {\n  align-self: flex-start;\n}\n.bsp-sections {\n  display: flex;\n  border-top: 1px solid var(--bsp-line);\n  background: var(--bsp-bg);\n  flex-shrink: 0;\n}\n.bsp-panel.is-phone .bsp-sections {\n  padding-bottom: 14px;\n}\n.bsp-panel .bsp-section {\n  flex: 1;\n  padding: 8px 0 4px;\n  border: none;\n  background: transparent;\n  color: var(--bsp-muted);\n  font-size: 12px;\n  font-weight: 600;\n  line-height: 1.3;\n  display: flex;\n  flex-direction: column;\n  align-items: center;\n  gap: 3px;\n}\n.bsp-section[aria-current=page] {\n  color: var(--bsp-accent);\n}\n.bsp-section:not([aria-current=page]):hover {\n  color: var(--bsp-ink-2);\n}\n:host([data-scheme="dark"]) .bsp-section[aria-current=page] {\n  color: color-mix(in srgb, var(--bsp-accent) 55%, #FFF);\n}\n';

  // ── packages/widget/src/panel/index.tsx
  window.evoSupportPanel = {
    mount(host2) {
      var _a;
      if (host2.config.window) {
        host2.shadow.host.classList.add("bsp-window");
        try {
          const from = window.opener;
          const page = (_a = from == null ? void 0 : from.evoSupport) == null ? void 0 : _a.page;
          if (page) host2.config.page = { ...page, url: page.url || from.location.href, title: page.title || from.document.title };
        } catch {
        }
      }
      configureUi(kitWords());
      setOwnTooltips(ownTooltips());
      setHours12(host2.config.hours12);
      const style = document.createElement("style");
      style.textContent = kit_styles_default + styles_default + help_default + panelThemeCss({ color: host2.config.color, corner: host2.config.corner });
      host2.shadow.prepend(style);
      host2.root.style.setProperty("--bsp-accent", host2.config.color);
      const client = new PanelClient(host2);
      if (host2.config.sound) unlockSound();
      R(u3(Root, { client }), host2.root);
      if (host2.side) {
        const root = document.createElement("div");
        root.style.height = "100%";
        host2.side.attachShadow({ mode: "open" }).append(style.cloneNode(true), root);
        R(u3(Side, { client }), root);
      }
      void client.start();
      window.evoSupportPanel.invite = (invitation, closed) => client.invited(invitation, closed);
    }
  };
})();
