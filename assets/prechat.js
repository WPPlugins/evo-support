/*! Evo Support, the fields of the pre-chat form, readable. Built with esbuild from the TypeScript of the plugin, each part under a line naming the file it comes from. Sites load the minified copy beside it, prechat.min.js. It includes: @wordplus/realtime-ui 1.2.0, MIT License, Copyright (c) 2026 WordPlus. @wordplus/sdk 1.4.7, GPL 2.0 or later. preact 10.29.8, MIT License, Copyright (c) 2015-present Jason Miller. react-merge-refs 2.1.1, MIT License, Copyright (c) 2020 Greg Bergé. */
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

  // ── @wordpress/i18n, read from the page (made by the build)
  var require_i18n = __commonJS({
    "panel-i18n:@wordpress/i18n"(exports, module) {
      module.exports = window.evoSupportI18n;
    }
  });

  // ── preact/compat, read from the page (made by the build)
  var require_compat = __commonJS({
    "panel-preact:preact/compat"(exports, module) {
      module.exports = window.evoSupportPreact;
    }
  });

  // ── preact/jsx-runtime, read from the page (made by the build)
  var require_jsx_runtime = __commonJS({
    "panel-preact:preact/jsx-runtime"(exports, module) {
      module.exports = window.evoSupportPreact;
    }
  });

  // ── kit-styles, read from the page (made by the build)
  var kit_styles_default = '\n.wps-form-field {\n  display: flex;\n  flex-direction: column;\n  gap: 6px;\n  min-width: 0;\n  margin: 0;\n  padding: 0;\n  border: 0;\n  color: var(--wps-form-field-ink);\n}\n.wps-form-field__label {\n  display: block;\n  margin: 0;\n  padding: 0;\n  font-size: 14px;\n  font-weight: 600;\n  line-height: 1.4;\n  color: inherit;\n}\n.wps-form-field__mark {\n  color: var(--wps-form-field-bad);\n}\n.wps-form-field__optional {\n  font-weight: 400;\n  color: var(--wps-form-field-muted);\n}\n.wps-form-field__hint {\n  font-size: 13px;\n  line-height: 1.45;\n  color: var(--wps-form-field-muted);\n}\n.wps-form-field__hint.is-error {\n  color: var(--wps-form-field-bad);\n}\n.wps-form-field__control {\n  box-sizing: border-box;\n  width: 100%;\n  height: var(--wps-form-field-height, 46px);\n  margin: 0;\n  padding: 0 14px;\n  font: inherit;\n  font-size: var(--wps-form-field-size, 15px);\n  line-height: normal;\n  color: var(--wps-form-field-ink);\n  background: var(--wps-form-field-fill);\n  border: 1px solid var(--wps-form-field-line);\n  border-radius: var(--wps-form-field-radius, 10px);\n  box-shadow: none;\n  outline: none;\n  appearance: none;\n}\n.wps-form-field__control[type=date], .wps-form-field__control[type=time] {\n  appearance: auto;\n}\n.wps-form-field__control:focus-visible {\n  border-color: var(--wps-form-field-accent);\n  box-shadow: 0 0 0 1px var(--wps-form-field-accent);\n}\n.is-invalid > .wps-form-field__control, .wps-form-field__control[aria-invalid=true] {\n  border-color: var(--wps-form-field-bad);\n}\n.wps-form-field__area {\n  height: 110px;\n  min-height: 110px;\n  padding: 12px 14px;\n  line-height: 1.5;\n  resize: vertical;\n}\n.wps-form-field__input {\n  position: absolute;\n  width: 1px;\n  height: 1px;\n  margin: 0;\n  padding: 0;\n  opacity: 0;\n  pointer-events: none;\n}\n.wps-form-field__options {\n  display: flex;\n  flex-wrap: wrap;\n  gap: 8px;\n}\n.wps-form-field__options[data-look=rows] {\n  flex-direction: column;\n}\n.wps-form-field__option {\n  position: relative;\n  display: inline-flex;\n  margin: 0;\n  font-weight: 400;\n  cursor: pointer;\n}\n.wps-form-field__options[data-look=pills] .wps-form-field__option-text {\n  display: inline-flex;\n  align-items: center;\n  min-height: 38px;\n  padding: 0 14px;\n  font-size: 14px;\n  font-weight: 500;\n  color: inherit;\n  border: 1px solid var(--wps-form-field-line);\n  border-radius: 999px;\n}\n.wps-form-field__options[data-look=pills] .wps-form-field__input:checked + .wps-form-field__option-text {\n  color: var(--wps-form-field-on-accent);\n  background: var(--wps-form-field-accent);\n  border-color: transparent;\n}\n.wps-form-field__options[data-look=rows] .wps-form-field__option {\n  display: flex;\n  align-items: center;\n  gap: 12px;\n  width: 100%;\n  min-height: 56px;\n  box-sizing: border-box;\n  padding: 10px 14px;\n  background: var(--wps-form-field-fill);\n  border: 1px solid var(--wps-form-field-line);\n  border-radius: 14px;\n}\n.wps-form-field__options[data-look=rows] .wps-form-field__option:has(.wps-form-field__input:checked) {\n  border-color: var(--wps-form-field-accent);\n  box-shadow: 0 0 0 1px var(--wps-form-field-accent);\n}\n.wps-form-field__ring {\n  flex: none;\n  position: relative;\n  box-sizing: border-box;\n  width: 20px;\n  height: 20px;\n  border: 2px solid var(--wps-form-field-muted);\n  border-radius: 50%;\n}\n.wps-form-field__input:checked + .wps-form-field__ring {\n  border-color: var(--wps-form-field-accent);\n}\n.wps-form-field__input:checked + .wps-form-field__ring::after {\n  content: "";\n  position: absolute;\n  inset: 3px;\n  border-radius: 50%;\n  background: var(--wps-form-field-accent);\n}\n.wps-form-field__options[data-look=rows] .wps-form-field__option-text {\n  flex: 1;\n  min-width: 0;\n  display: flex;\n  flex-direction: column;\n  gap: 2px;\n  text-align: start;\n}\n.wps-form-field__option-hint {\n  font-size: 13px;\n  color: var(--wps-form-field-muted);\n}\n.wps-form-field__checks {\n  display: flex;\n  flex-direction: column;\n  gap: 10px;\n}\n.wps-form-field__check {\n  position: relative;\n  display: flex;\n  align-items: flex-start;\n  gap: 10px;\n  margin: 0;\n  font-size: 14px;\n  font-weight: 400;\n  line-height: 1.5;\n  color: inherit;\n  cursor: pointer;\n}\n.wps-form-field__check a {\n  color: inherit;\n  text-decoration: underline;\n}\n.wps-form-field__box {\n  flex: none;\n  display: inline-flex;\n  align-items: center;\n  justify-content: center;\n  box-sizing: border-box;\n  width: 20px;\n  height: 20px;\n  margin-top: 1px;\n  background: var(--wps-form-field-fill);\n  border: 1.5px solid var(--wps-form-field-line);\n  border-radius: 5px;\n}\n.wps-form-field__box svg {\n  visibility: hidden;\n  color: var(--wps-form-field-on-accent);\n}\n.wps-form-field__input:checked + .wps-form-field__box {\n  background: var(--wps-form-field-accent);\n  border-color: var(--wps-form-field-accent);\n}\n.wps-form-field__input:checked + .wps-form-field__box svg {\n  visibility: visible;\n}\n.is-invalid .wps-form-field__box,\n.is-invalid .wps-form-field__options[data-look=pills] .wps-form-field__option-text,\n.is-invalid .wps-form-field__options[data-look=rows] .wps-form-field__option {\n  border-color: var(--wps-form-field-bad);\n}\n.wps-form-field__input:focus-visible + .wps-form-field__option-text,\n.wps-form-field__input:focus-visible + .wps-form-field__ring,\n.wps-form-field__input:focus-visible + .wps-form-field__box {\n  outline: 2px solid var(--wps-form-field-accent);\n  outline-offset: 2px;\n}';

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/host.ts
  var import_i18n = __toESM(require_i18n(), 1);
  var words = {
    translate: (text, context) => context ? (0, import_i18n._x)(text, context, "evo-support") : (0, import_i18n.__)(text, "evo-support"),
    translatePlural: (single, plural, count) => count === 1 ? single : plural,
    applyFilters: (_name, value) => value
  };
  var host = () => words;

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/inc/globals.ts
  function _x2(text, context, domain) {
    return host().translate(text, context, domain);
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
  var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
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
      return (0, import_jsx_runtime.jsxs)(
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
            (0, import_jsx_runtime.jsx)("path", { d: "M12 20h.01" }),
            (0, import_jsx_runtime.jsx)("path", { d: "M8.5 16.429a5 5 0 0 1 7 0" }),
            (0, import_jsx_runtime.jsx)("path", { d: "M5 12.859a10 10 0 0 1 14 0", opacity: "0.3" }),
            (0, import_jsx_runtime.jsx)("path", { d: "M2 8.82a15 15 0 0 1 20 0", opacity: "0.3" })
          ]
        }
      );
    }
    const d = Object.prototype.hasOwnProperty.call(ICONS, name) ? ICONS[name] : void 0;
    if (typeof d !== "string") return null;
    const paths = d.includes("|") ? d.split("|") : [d];
    const cls = RTL_MIRRORED.has(name) ? className ? className + " wps-icon-rtl" : "wps-icon-rtl" : className;
    return (0, import_jsx_runtime.jsx)(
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
        children: paths.map((pathD, i) => pathD.startsWith("*") ? (0, import_jsx_runtime.jsx)("path", { d: pathD.slice(1), fill: "currentColor" }, i) : (0, import_jsx_runtime.jsx)("path", { d: pathD }, i))
      }
    );
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/components/chat/form-fields.tsx
  var import_react = __toESM(require_compat(), 1);
  var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);
  var hintId = (id) => id + "-hint";
  function Mark({ mark }) {
    if (mark === "required") return (0, import_jsx_runtime2.jsx)("span", { className: "wps-form-field__mark", "aria-hidden": "true", children: " *" });
    if (mark === "optional") return (0, import_jsx_runtime2.jsxs)("span", { className: "wps-form-field__optional", children: [
      " ",
      _x2("(optional)", "Form field", "bp-better-messages")
    ] });
    return null;
  }
  function Hint({ id, help, error }) {
    const shown = error || help;
    if (!shown) return null;
    return (0, import_jsx_runtime2.jsx)("span", { id: hintId(id), className: "wps-form-field__hint" + (error ? " is-error" : ""), children: shown });
  }
  function boxProps(kind, base) {
    var _a;
    const data = {};
    for (const [key, value] of Object.entries((_a = base.data) != null ? _a : {})) if (value !== void 0) data["data-" + key] = value;
    return {
      className: "wps-form-field" + (base.invalid || base.error ? " is-invalid" : "") + (base.className ? " " + base.className : ""),
      "data-kind": kind,
      ...data
    };
  }
  function aria(base) {
    return {
      "aria-describedby": base.help || base.error ? hintId(base.id) : void 0,
      "aria-invalid": base.invalid || base.error ? true : void 0
    };
  }
  function TextField(props) {
    const { id, label, help, error, required, mark, name, type = "text", kind, value, defaultValue, onChange, autoComplete, inputMode, maxLength, placeholder, list, inputProps, children } = props;
    return (0, import_jsx_runtime2.jsxs)("div", { ...boxProps(kind != null ? kind : type, props), children: [
      (0, import_jsx_runtime2.jsxs)("label", { className: "wps-form-field__label", htmlFor: id, children: [
        label,
        (0, import_jsx_runtime2.jsx)(Mark, { mark })
      ] }),
      (0, import_jsx_runtime2.jsx)(
        "input",
        {
          ...inputProps,
          id,
          className: "wps-form-field__control",
          type,
          name,
          value,
          defaultValue,
          onChange: onChange ? (e) => onChange(e.currentTarget.value) : void 0,
          autoComplete,
          inputMode,
          maxLength,
          placeholder,
          list,
          required: required || void 0,
          ...aria(props)
        }
      ),
      children,
      (0, import_jsx_runtime2.jsx)(Hint, { id, help, error })
    ] });
  }
  function ParagraphField(props) {
    const { id, label, help, error, required, mark, name, value, defaultValue, onChange, rows = 5, maxLength, placeholder } = props;
    return (0, import_jsx_runtime2.jsxs)("div", { ...boxProps("paragraph", props), children: [
      (0, import_jsx_runtime2.jsxs)("label", { className: "wps-form-field__label", htmlFor: id, children: [
        label,
        (0, import_jsx_runtime2.jsx)(Mark, { mark })
      ] }),
      (0, import_jsx_runtime2.jsx)(
        "textarea",
        {
          id,
          className: "wps-form-field__control wps-form-field__area",
          name,
          rows,
          value,
          defaultValue,
          onChange: onChange ? (e) => onChange(e.currentTarget.value) : void 0,
          maxLength,
          placeholder,
          required: required || void 0,
          ...aria(props)
        }
      ),
      (0, import_jsx_runtime2.jsx)(Hint, { id, help, error })
    ] });
  }
  var optionOf = (option) => typeof option === "string" ? { value: option, label: option, hint: void 0 } : option;
  function ChoiceField(props) {
    const { id, label, help, error, required, mark, name, options, value, defaultValue, onChange, look = "pills", kind = "choice", children } = props;
    const shown = aria(props);
    return (0, import_jsx_runtime2.jsxs)("fieldset", { ...boxProps(kind, props), "aria-describedby": shown["aria-describedby"], children: [
      (0, import_jsx_runtime2.jsxs)("legend", { className: "wps-form-field__label", id: id + "-label", children: [
        label,
        (0, import_jsx_runtime2.jsx)(Mark, { mark })
      ] }),
      (0, import_jsx_runtime2.jsx)("div", { className: "wps-form-field__options", "data-look": look, children: options.map(optionOf).map((option, i) => (0, import_jsx_runtime2.jsxs)("label", { className: "wps-form-field__option", children: [
        (0, import_jsx_runtime2.jsx)(
          "input",
          {
            type: "radio",
            className: "wps-form-field__input",
            id: id + "-" + i,
            name: name != null ? name : id,
            value: option.value,
            checked: value === void 0 ? void 0 : value === option.value,
            defaultChecked: defaultValue === void 0 ? void 0 : defaultValue === option.value,
            onChange: onChange ? () => onChange(option.value) : void 0,
            required: required || void 0,
            "aria-invalid": shown["aria-invalid"]
          }
        ),
        look === "rows" && (0, import_jsx_runtime2.jsx)("span", { className: "wps-form-field__ring", "aria-hidden": "true" }),
        (0, import_jsx_runtime2.jsxs)("span", { className: "wps-form-field__option-text", children: [
          look === "rows" ? (0, import_jsx_runtime2.jsx)("strong", { children: option.label }) : option.label,
          look === "rows" && option.hint ? (0, import_jsx_runtime2.jsx)("span", { className: "wps-form-field__option-hint", children: option.hint }) : null
        ] })
      ] }, option.value)) }),
      children,
      (0, import_jsx_runtime2.jsx)(Hint, { id, help, error })
    ] });
  }
  function CheckboxesField(props) {
    const { id, label, help, error, mark, name, options, value, defaultValue, onChange, children } = props;
    const shown = aria(props);
    const flip = (option, on) => onChange == null ? void 0 : onChange(on ? [...(value != null ? value : []).filter((one) => one !== option), option] : (value != null ? value : []).filter((one) => one !== option));
    return (0, import_jsx_runtime2.jsxs)("fieldset", { ...boxProps("checkboxes", props), "aria-describedby": shown["aria-describedby"], children: [
      (0, import_jsx_runtime2.jsxs)("legend", { className: "wps-form-field__label", id: id + "-label", children: [
        label,
        (0, import_jsx_runtime2.jsx)(Mark, { mark })
      ] }),
      (0, import_jsx_runtime2.jsx)("div", { className: "wps-form-field__checks", children: options.map(optionOf).map((option, i) => (0, import_jsx_runtime2.jsxs)("label", { className: "wps-form-field__check", children: [
        (0, import_jsx_runtime2.jsx)(
          "input",
          {
            type: "checkbox",
            className: "wps-form-field__input",
            id: id + "-" + i,
            name: (name != null ? name : id) + "[]",
            value: option.value,
            checked: value === void 0 ? void 0 : value.includes(option.value),
            defaultChecked: defaultValue === void 0 ? void 0 : defaultValue.includes(option.value),
            onChange: onChange ? (e) => flip(option.value, e.currentTarget.checked) : void 0,
            "aria-invalid": shown["aria-invalid"]
          }
        ),
        (0, import_jsx_runtime2.jsx)("span", { className: "wps-form-field__box", "aria-hidden": "true", children: (0, import_jsx_runtime2.jsx)(Icon, { name: "check", size: 12, strokeWidth: 3.5 }) }),
        (0, import_jsx_runtime2.jsx)("span", { className: "wps-form-field__check-text", children: option.label })
      ] }, option.value)) }),
      children,
      (0, import_jsx_runtime2.jsx)(Hint, { id, help, error })
    ] });
  }
  function ConsentField(props) {
    const { id, help, error, required, name, children, checked, defaultChecked, onChange, value = "1" } = props;
    return (0, import_jsx_runtime2.jsxs)("div", { ...boxProps("consent", { ...props, label: null }), children: [
      (0, import_jsx_runtime2.jsxs)("label", { className: "wps-form-field__check wps-form-field__consent", children: [
        (0, import_jsx_runtime2.jsx)(
          "input",
          {
            type: "checkbox",
            className: "wps-form-field__input",
            id,
            name,
            value,
            checked,
            defaultChecked,
            onChange: onChange ? (e) => onChange(e.currentTarget.checked) : void 0,
            required: required || void 0,
            ...aria({ ...props, label: null })
          }
        ),
        (0, import_jsx_runtime2.jsx)("span", { className: "wps-form-field__box", "aria-hidden": "true", children: (0, import_jsx_runtime2.jsx)(Icon, { name: "check", size: 12, strokeWidth: 3.5 }) }),
        (0, import_jsx_runtime2.jsx)("span", { className: "wps-form-field__check-text", children })
      ] }),
      (0, import_jsx_runtime2.jsx)(Hint, { id, help, error })
    ] });
  }

  // ── packages/widget/src/prechat.tsx
  var words2 = __toESM(require_i18n(), 1);

  // ── ../../wordplus-sdk-worktrees/evo-1.0.0-b34948cb/profiles/src/i18n.ts
  var translate = (text) => text;
  function setTranslate(next) {
    translate = next;
  }
  function _x3(text, context, domain) {
    void domain;
    return translate(text, context);
  }

  // ── ../../wordplus-sdk-worktrees/evo-1.0.0-b34948cb/profiles/src/visitor-form.tsx
  var import_element = __toESM(require_compat());
  var NAME_MAX = 100;
  var EMAIL_MAX = 254;
  function isEnter(event) {
    var _a;
    return event.key === "Enter" && !((_a = event.nativeEvent) == null ? void 0 : _a.isComposing) && event.keyCode !== 229;
  }
  function VisitorForm(props) {
    var _a, _b, _c, _d, _e, _f, _g, _h, _i;
    const ask = { name: (_a = props.name) != null ? _a : "required", email: (_b = props.email) != null ? _b : "required" };
    const classes = (_c = props.classes) != null ? _c : {};
    const labels = (_d = props.labels) != null ? _d : {};
    const errors = (_e = props.errors) != null ? _e : {};
    const ids = { name: (_g = (_f = props.ids) == null ? void 0 : _f.name) != null ? _g : "wps-visitor-name", email: (_i = (_h = props.ids) == null ? void 0 : _h.email) != null ? _i : "wps-visitor-email" };
    const field = (key) => {
      var _a2, _b2, _c2, _d2, _e2, _f2, _g2, _h2, _i2, _j;
      if (ask[key] === "off") {
        return null;
      }
      const id = ids[key];
      const error = (_a2 = errors[key]) != null ? _a2 : "";
      const marked = props.marked && key in props.marked ? !!props.marked[key] : error !== "";
      const hint = key === "email" && labels.emailHint ? labels.emailHint : "";
      const described = [error ? id + "-error" : "", hint ? id + "-hint" : ""].filter(Boolean).join(" ");
      const label = key === "name" ? (_b2 = labels.name) != null ? _b2 : _x3("Your name", "Visitor form", "wordplus-sdk") : (_c2 = labels.email) != null ? _c2 : _x3("Your email", "Visitor form", "wordplus-sdk");
      const optional = ask[key] === "optional" ? (_d2 = labels.optional) != null ? _d2 : _x3("(optional)", "Visitor form", "wordplus-sdk") : "";
      const parts = (0, import_element.createElement)(import_element.Fragment, null, (0, import_element.createElement)("label", { htmlFor: id, className: (_e2 = classes.label) != null ? _e2 : "wps-profile__label" }, label, optional ? (0, import_element.createElement)("span", { className: "wps-visitor-form__optional" }, " ", optional) : null), (0, import_element.createElement)(
        "input",
        {
          id,
          className: [(_f2 = classes.input) != null ? _f2 : "wps-profile__input", marked ? (_g2 = classes.invalid) != null ? _g2 : "is-invalid" : ""].filter(Boolean).join(" "),
          type: key === "email" ? "email" : "text",
          inputMode: key === "email" ? "email" : void 0,
          autoComplete: key,
          maxLength: key === "email" ? EMAIL_MAX : NAME_MAX,
          value: props.values[key],
          disabled: props.disabled,
          autoFocus: props.autoFocus === key,
          "aria-required": ask[key] === "required" ? "true" : void 0,
          "aria-invalid": error ? "true" : "false",
          "aria-describedby": described || void 0,
          onChange: (event) => props.onChange({ ...props.values, [key]: event.currentTarget.value }),
          onKeyDown: props.onEnter ? (event) => {
            if (isEnter(event)) {
              event.preventDefault();
              props.onEnter();
            }
          } : void 0
        }
      ), hint ? (0, import_element.createElement)("div", { id: id + "-hint", className: (_h2 = classes.hint) != null ? _h2 : "wps-profile__muted" }, hint) : null, error ? (0, import_element.createElement)("p", { id: id + "-error", className: (_i2 = classes.error) != null ? _i2 : "wps-profile__error", role: "alert" }, error) : null);
      return classes.field === "" ? (0, import_element.createElement)(import_element.Fragment, { key }, parts) : (0, import_element.createElement)("div", { className: (_j = classes.field) != null ? _j : "wps-profile__field", key }, parts);
    };
    return (0, import_element.createElement)(import_element.Fragment, null, field("name"), field("email"), props.children);
  }

  // ── packages/widget/src/panel/prechat-fields.tsx
  var import_i18n3 = __toESM(require_i18n(), 1);

  // ── packages/widget/src/panel/before-shown.ts
  function beforeShown(field, answers) {
    return !field.when || answers[field.when.field] === field.when.is;
  }

  // ── packages/widget/src/panel/prechat-fields.tsx
  var import_jsx_runtime3 = __toESM(require_jsx_runtime(), 1);
  function shownAnswers(asked, answers) {
    const out = {};
    for (const field of asked.fields) {
      if (beforeShown(field, answers) && answers[field.id] !== void 0) out[field.id] = answers[field.id];
    }
    return out;
  }
  function checkBefore(asked, answers) {
    const bad = {};
    for (const field of asked.fields) {
      if (!beforeShown(field, answers)) continue;
      const given = answers[field.id];
      const value = Array.isArray(given) ? given.join(",") : (given != null ? given : "").trim();
      if (field.kind === "consent") {
        if (field.required && given !== "1") bad[field.id] = (0, import_i18n3.__)("Tick the box about the privacy policy to start the chat.", "evo-support");
      } else if (field.kind === "number" && value !== "" && !Number.isFinite(Number(value))) {
        bad[field.id] = (0, import_i18n3.sprintf)(
          (0, import_i18n3._x)("%s takes a number.", "A field of a form", "evo-support"),
          field.label
        );
      } else if (field.required && value === "") {
        bad[field.id] = (0, import_i18n3.sprintf)(
          (0, import_i18n3._x)("%s is needed to start the chat.", "A field of the pre-chat form", "evo-support"),
          field.label
        );
      }
    }
    const first = asked.fields.find((field) => bad[field.id]);
    return { bad, line: first ? bad[first.id] : "" };
  }
  function consentWords(text, privacy) {
    const policy = (0, import_i18n3.__)("privacy policy", "evo-support");
    const parts = text.split("{privacy policy}");
    return parts.flatMap((part, i) => i === 0 ? [part] : [privacy ? (0, import_jsx_runtime3.jsx)("a", { href: privacy, target: "_blank", rel: "noopener noreferrer", children: policy }, i) : policy, part]);
  }
  function BeforeFields({ asked, answers, bad, onChange }) {
    return (0, import_jsx_runtime3.jsx)(import_jsx_runtime3.Fragment, { children: asked.fields.filter((field) => beforeShown(field, answers)).map((field) => {
      const id = "bsp-before-" + field.id;
      const base = { id, label: field.label, help: field.help || void 0, required: field.required, invalid: !!bad[field.id], data: { field: field.id } };
      const text = typeof answers[field.id] === "string" ? answers[field.id] : "";
      switch (field.kind) {
        case "paragraph":
          return (0, import_jsx_runtime3.jsx)(ParagraphField, { ...base, rows: 4, maxLength: 5e3, value: text, onChange: (value) => onChange(field.id, value) }, field.id);
        case "choice":
          return (0, import_jsx_runtime3.jsx)(ChoiceField, { ...base, options: field.options, value: text, onChange: (value) => onChange(field.id, value) }, field.id);
        case "checkboxes":
          return (0, import_jsx_runtime3.jsx)(CheckboxesField, { ...base, options: field.options, value: Array.isArray(answers[field.id]) ? answers[field.id] : [], onChange: (value) => onChange(field.id, value) }, field.id);
        case "consent":
          return (0, import_jsx_runtime3.jsx)(ConsentField, { id, required: field.required, invalid: !!bad[field.id], data: { field: field.id }, checked: text === "1", onChange: (on) => onChange(field.id, on ? "1" : ""), children: consentWords(field.text, asked.privacy) }, field.id);
      }
      const type = field.kind === "number" ? "number" : field.kind === "date" ? "date" : "text";
      return (0, import_jsx_runtime3.jsx)(TextField, { ...base, type, inputMode: type === "number" ? "decimal" : void 0, maxLength: type === "text" ? 255 : void 0, value: text, onChange: (value) => onChange(field.id, value) }, field.id);
    }) });
  }

  // ── packages/widget/src/panel/prechat.css
  var prechat_default = ".bsp-form {\n  --wps-form-field-ink: var(--bsp-ink);\n  --wps-form-field-muted: var(--bsp-muted);\n  --wps-form-field-line: var(--bsp-field-line);\n  --wps-form-field-fill: var(--bsp-field);\n  --wps-form-field-accent: var(--bsp-accent);\n  --wps-form-field-on-accent: #FFFFFF;\n  --wps-form-field-bad: var(--bsp-error);\n  --wps-form-field-height: 48px;\n  --wps-form-field-radius: 12px;\n  --wps-form-field-size: 16px;\n}\n.bsp-form .bsp-about {\n  margin-bottom: 12px;\n}\n";

  // ── packages/widget/src/prechat.tsx
  setTranslate((text, context) => words2._x(text, context, "evo-support"));
  window.evoSupportPrechat = { styles: kit_styles_default + prechat_default, ChoiceField, BeforeFields, VisitorForm, check: checkBefore, shown: shownAnswers };
})();
