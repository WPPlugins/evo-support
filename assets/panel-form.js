/*! Evo Support, the forms of the chat panel, readable. Built with esbuild from the TypeScript of the plugin, each part under a line naming the file it comes from. Sites load the minified copy beside it, panel-form.min.js. It includes: @wordplus/realtime-ui 1.2.0, MIT License, Copyright (c) 2026 WordPlus. @wordplus/sdk 1.4.7, GPL 2.0 or later. preact 10.29.8, MIT License, Copyright (c) 2015-present Jason Miller. react-merge-refs 2.1.1, MIT License, Copyright (c) 2020 Greg Bergé. */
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

  // ── preact/hooks, read from the page (made by the build)
  var require_hooks = __commonJS({
    "panel-preact:preact/hooks"(exports, module) {
      module.exports = window.evoSupportPreact;
    }
  });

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
  var kit_styles_default = ':root {\n  --wps-color-bg-elevated: 255, 255, 255;\n  --wps-color-bg-hover: 243, 244, 246;\n  --wps-color-text-primary: 17, 24, 39;\n  --wps-color-text-secondary: 55, 65, 81;\n  --wps-color-text-tertiary: 107, 114, 128;\n  --wps-color-border: 229, 231, 235;\n  --wps-color-accent: 37, 99, 235;\n  --wps-color-accent-hover: 29, 78, 216;\n  --wps-color-accent-subtle: 241, 245, 249;\n  --wps-color-recording: 232, 65, 65;\n  --wps-messenger-font: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", sans-serif;\n  --wps-font-family-mono: "SF Mono", Menlo, Consolas, monospace;\n  --wps-font-size-x: 1;\n  --wps-font-size-sm: calc(13px * var(--wps-font-size-x));\n  --wps-font-size-md: calc(15px * var(--wps-font-size-x));\n  --wps-radius: 8px;\n  --wps-radius-sm: calc(var(--wps-radius) * 0.5);\n  --wps-radius-md: var(--wps-radius);\n  --wps-ease-out: cubic-bezier(0.0, 0.0, 0.2, 1);\n}\n\n\n@media (prefers-color-scheme: dark) {\n  body:not(.wps-messages-light) {\n    --wps-color-bg-elevated: 24, 33, 56;\n    --wps-color-bg-hover: 30, 41, 70;\n    --wps-color-text-primary: 241, 245, 249;\n    --wps-color-text-secondary: 203, 213, 225;\n    --wps-color-text-tertiary: 148, 163, 184;\n    --wps-color-border: 51, 65, 95;\n    --wps-color-accent-subtle: 19, 37, 77;\n    --wps-color-accent: 96, 165, 250;\n    --wps-color-accent-hover: 59, 130, 246;\n    --wps-color-recording: 232, 65, 65;\n  }\n}\nbody.wps-messages-dark {\n  --wps-color-bg-elevated: 24, 33, 56;\n  --wps-color-bg-hover: 30, 41, 70;\n  --wps-color-text-primary: 241, 245, 249;\n  --wps-color-text-secondary: 203, 213, 225;\n  --wps-color-text-tertiary: 148, 163, 184;\n  --wps-color-border: 51, 65, 95;\n  --wps-color-accent-subtle: 19, 37, 77;\n  --wps-color-accent: 96, 165, 250;\n  --wps-color-accent-hover: 59, 130, 246;\n  --wps-color-recording: 232, 65, 65;\n}\n.wps-form-field {\n  display: flex;\n  flex-direction: column;\n  gap: 6px;\n  min-width: 0;\n  margin: 0;\n  padding: 0;\n  border: 0;\n  color: var(--wps-form-field-ink);\n}\n.wps-form-field__label {\n  display: block;\n  margin: 0;\n  padding: 0;\n  font-size: 14px;\n  font-weight: 600;\n  line-height: 1.4;\n  color: inherit;\n}\n.wps-form-field__mark {\n  color: var(--wps-form-field-bad);\n}\n.wps-form-field__optional {\n  font-weight: 400;\n  color: var(--wps-form-field-muted);\n}\n.wps-form-field__hint {\n  font-size: 13px;\n  line-height: 1.45;\n  color: var(--wps-form-field-muted);\n}\n.wps-form-field__hint.is-error {\n  color: var(--wps-form-field-bad);\n}\n.wps-form-field__control {\n  box-sizing: border-box;\n  width: 100%;\n  height: var(--wps-form-field-height, 46px);\n  margin: 0;\n  padding: 0 14px;\n  font: inherit;\n  font-size: var(--wps-form-field-size, 15px);\n  line-height: normal;\n  color: var(--wps-form-field-ink);\n  background: var(--wps-form-field-fill);\n  border: 1px solid var(--wps-form-field-line);\n  border-radius: var(--wps-form-field-radius, 10px);\n  box-shadow: none;\n  outline: none;\n  appearance: none;\n}\n.wps-form-field__control[type=date], .wps-form-field__control[type=time] {\n  appearance: auto;\n}\n.wps-form-field__control:focus-visible {\n  border-color: var(--wps-form-field-accent);\n  box-shadow: 0 0 0 1px var(--wps-form-field-accent);\n}\n.is-invalid > .wps-form-field__control, .wps-form-field__control[aria-invalid=true] {\n  border-color: var(--wps-form-field-bad);\n}\n.wps-form-field__area {\n  height: 110px;\n  min-height: 110px;\n  padding: 12px 14px;\n  line-height: 1.5;\n  resize: vertical;\n}\n.wps-form-field__input {\n  position: absolute;\n  width: 1px;\n  height: 1px;\n  margin: 0;\n  padding: 0;\n  opacity: 0;\n  pointer-events: none;\n}\n.wps-form-field__options {\n  display: flex;\n  flex-wrap: wrap;\n  gap: 8px;\n}\n.wps-form-field__options[data-look=rows] {\n  flex-direction: column;\n}\n.wps-form-field__option {\n  position: relative;\n  display: inline-flex;\n  margin: 0;\n  font-weight: 400;\n  cursor: pointer;\n}\n.wps-form-field__options[data-look=pills] .wps-form-field__option-text {\n  display: inline-flex;\n  align-items: center;\n  min-height: 38px;\n  padding: 0 14px;\n  font-size: 14px;\n  font-weight: 500;\n  color: inherit;\n  border: 1px solid var(--wps-form-field-line);\n  border-radius: 999px;\n}\n.wps-form-field__options[data-look=pills] .wps-form-field__input:checked + .wps-form-field__option-text {\n  color: var(--wps-form-field-on-accent);\n  background: var(--wps-form-field-accent);\n  border-color: transparent;\n}\n.wps-form-field__options[data-look=rows] .wps-form-field__option {\n  display: flex;\n  align-items: center;\n  gap: 12px;\n  width: 100%;\n  min-height: 56px;\n  box-sizing: border-box;\n  padding: 10px 14px;\n  background: var(--wps-form-field-fill);\n  border: 1px solid var(--wps-form-field-line);\n  border-radius: 14px;\n}\n.wps-form-field__options[data-look=rows] .wps-form-field__option:has(.wps-form-field__input:checked) {\n  border-color: var(--wps-form-field-accent);\n  box-shadow: 0 0 0 1px var(--wps-form-field-accent);\n}\n.wps-form-field__ring {\n  flex: none;\n  position: relative;\n  box-sizing: border-box;\n  width: 20px;\n  height: 20px;\n  border: 2px solid var(--wps-form-field-muted);\n  border-radius: 50%;\n}\n.wps-form-field__input:checked + .wps-form-field__ring {\n  border-color: var(--wps-form-field-accent);\n}\n.wps-form-field__input:checked + .wps-form-field__ring::after {\n  content: "";\n  position: absolute;\n  inset: 3px;\n  border-radius: 50%;\n  background: var(--wps-form-field-accent);\n}\n.wps-form-field__options[data-look=rows] .wps-form-field__option-text {\n  flex: 1;\n  min-width: 0;\n  display: flex;\n  flex-direction: column;\n  gap: 2px;\n  text-align: start;\n}\n.wps-form-field__option-hint {\n  font-size: 13px;\n  color: var(--wps-form-field-muted);\n}\n.wps-form-field__checks {\n  display: flex;\n  flex-direction: column;\n  gap: 10px;\n}\n.wps-form-field__check {\n  position: relative;\n  display: flex;\n  align-items: flex-start;\n  gap: 10px;\n  margin: 0;\n  font-size: 14px;\n  font-weight: 400;\n  line-height: 1.5;\n  color: inherit;\n  cursor: pointer;\n}\n.wps-form-field__check a {\n  color: inherit;\n  text-decoration: underline;\n}\n.wps-form-field__box {\n  flex: none;\n  display: inline-flex;\n  align-items: center;\n  justify-content: center;\n  box-sizing: border-box;\n  width: 20px;\n  height: 20px;\n  margin-top: 1px;\n  background: var(--wps-form-field-fill);\n  border: 1.5px solid var(--wps-form-field-line);\n  border-radius: 5px;\n}\n.wps-form-field__box svg {\n  visibility: hidden;\n  color: var(--wps-form-field-on-accent);\n}\n.wps-form-field__input:checked + .wps-form-field__box {\n  background: var(--wps-form-field-accent);\n  border-color: var(--wps-form-field-accent);\n}\n.wps-form-field__input:checked + .wps-form-field__box svg {\n  visibility: visible;\n}\n.is-invalid .wps-form-field__box,\n.is-invalid .wps-form-field__options[data-look=pills] .wps-form-field__option-text,\n.is-invalid .wps-form-field__options[data-look=rows] .wps-form-field__option {\n  border-color: var(--wps-form-field-bad);\n}\n.wps-form-field__input:focus-visible + .wps-form-field__option-text,\n.wps-form-field__input:focus-visible + .wps-form-field__ring,\n.wps-form-field__input:focus-visible + .wps-form-field__box {\n  outline: 2px solid var(--wps-form-field-accent);\n  outline-offset: 2px;\n}\n.wps-form-field__drop {\n  position: relative;\n  display: flex;\n  flex-wrap: wrap;\n  align-items: center;\n  gap: 12px;\n  padding: 12px 14px;\n  background: var(--wps-form-field-soft);\n  border: 1.5px dashed var(--wps-form-field-line);\n  border-radius: var(--wps-form-field-radius, 10px);\n}\n.is-invalid > .wps-form-field__drop {\n  border-color: var(--wps-form-field-bad);\n}\n.wps-form-field__drop .wps-attachments-dropzone {\n  inset: 0;\n  height: auto;\n  border-color: var(--wps-form-field-accent);\n}\n.wps-form-field__drop-icon {\n  flex: none;\n  display: block;\n  color: var(--wps-form-field-muted);\n}\n.wps-form-field__drop-text {\n  flex: 1;\n  min-width: 180px;\n  display: flex;\n  flex-direction: column;\n  font-size: 14px;\n}\n.wps-form-field__choose {\n  display: inline;\n  margin: 0;\n  font-weight: 600;\n  color: var(--wps-form-field-accent);\n  text-decoration: underline;\n  cursor: pointer;\n}\n.wps-form-field__file {\n  position: absolute;\n  width: 1px;\n  height: 1px;\n  min-width: 0;\n  min-height: 0;\n  max-width: 1px;\n  max-height: 1px;\n  margin: 0;\n  padding: 0;\n  overflow: hidden;\n  opacity: 0;\n  pointer-events: none;\n  border: 0;\n  background: none;\n  box-shadow: none;\n  float: none;\n}\n.wps-form-field__drop:has(.wps-form-field__file:focus-visible) .wps-form-field__choose {\n  outline: 2px solid var(--wps-form-field-accent);\n  outline-offset: 2px;\n}\n.wps-form-field > .wps-staged-files {\n  flex-wrap: wrap;\n  overflow: visible;\n  padding: 0;\n}\n@media (prefers-reduced-motion: reduce) {\n  .wps-form-field__drop .wps-attachments-dropzone {\n    animation: none;\n  }\n}\n.wps-form {\n  container-type: inline-size;\n  display: flex;\n  flex-direction: column;\n  gap: 16px;\n  min-width: 0;\n  color: var(--wps-form-field-ink);\n}\n.wps-form__grid {\n  display: grid;\n  grid-template-columns: repeat(6, minmax(0, 1fr));\n  gap: 16px 14px;\n}\n.wps-form__cell {\n  grid-column: span 6;\n  min-width: 0;\n}\n@container (max-width: 599px) {\n  .wps-form-field__row {\n    flex-direction: column;\n  }\n  .wps-form-field__scale {\n    grid-template-columns: repeat(6, minmax(0, 1fr));\n  }\n}\n.wps-form__send {\n  display: flex;\n  flex-wrap: wrap;\n  align-items: center;\n  gap: 12px;\n}\n.wps-form__button {\n  display: inline-flex;\n  align-items: center;\n  justify-content: center;\n  min-height: 44px;\n  margin: 0;\n  padding: 0 22px;\n  font: inherit;\n  font-size: 15px;\n  font-weight: 600;\n  color: var(--wps-form-field-on-accent);\n  background: var(--wps-form-field-accent);\n  border: 1px solid transparent;\n  border-radius: var(--wps-form-field-radius, 10px);\n  cursor: pointer;\n}\n.wps-form__button.is-second {\n  color: var(--wps-form-field-ink);\n  background: var(--wps-form-field-fill);\n  border-color: var(--wps-form-field-line);\n}\n.wps-form__button:focus-visible {\n  outline: 2px solid var(--wps-form-field-accent);\n  outline-offset: 2px;\n}\n.wps-form__button[disabled] {\n  opacity: 0.6;\n  cursor: progress;\n}\n.wps-form__note {\n  font-size: 13px;\n  color: var(--wps-form-field-muted);\n}\n.wps-form__done {\n  padding: 22px;\n  font-size: 15px;\n  line-height: 1.5;\n  background: var(--wps-form-field-soft);\n  border-radius: var(--wps-form-field-radius, 10px);\n}\n.wps-form-steps {\n  display: flex;\n  flex-direction: column;\n  gap: 8px;\n}\n.wps-form-steps__bars {\n  display: flex;\n  gap: 6px;\n}\n.wps-form-steps__bars i {\n  flex: 1;\n  height: 5px;\n  border-radius: 3px;\n  background: var(--wps-form-field-line);\n}\n.wps-form-steps__bars i.is-done,\n.wps-form-steps__bars i.is-on {\n  background: var(--wps-form-field-accent);\n}\n.wps-form-steps.is-bar .wps-form-steps__bars,\n.wps-form--bar .wps-form-steps__bars {\n  gap: 0;\n  overflow: hidden;\n  border-radius: 3px;\n  background: var(--wps-form-field-line);\n}\n.wps-form-steps.is-bar .wps-form-steps__bars i,\n.wps-form--bar .wps-form-steps__bars i {\n  border-radius: 0;\n  background: transparent;\n}\n.wps-form-steps.is-bar .wps-form-steps__bars i.is-done,\n.wps-form-steps.is-bar .wps-form-steps__bars i.is-on,\n.wps-form--bar .wps-form-steps__bars i.is-done,\n.wps-form--bar .wps-form-steps__bars i.is-on {\n  background: var(--wps-form-field-accent);\n}\n.wps-form--no-steps .wps-form-steps,\n.wps-form--no-names .wps-form-steps__next,\n.wps-form--no-back .wps-form__button.is-second {\n  display: none !important;\n}\n.wps-form-steps__words {\n  display: flex;\n  flex-wrap: wrap;\n  justify-content: space-between;\n  gap: 4px 12px;\n  font-size: 13px;\n  color: var(--wps-form-field-muted);\n}\n.wps-form-steps__words b {\n  font-weight: 600;\n  color: var(--wps-form-field-ink);\n}\n.wps-form-errors {\n  display: flex;\n  flex-direction: column;\n  gap: 6px;\n  padding: 12px 14px;\n  font-size: 14px;\n  border: 1px solid var(--wps-form-field-bad);\n  border-inline-start-width: 4px;\n  border-radius: var(--wps-form-field-radius, 10px);\n}\n.wps-form-errors:focus-visible {\n  outline: 2px solid var(--wps-form-field-bad);\n  outline-offset: 2px;\n}\n.wps-form-errors__list {\n  margin: 0;\n  padding: 0;\n  list-style: none;\n  display: flex;\n  flex-direction: column;\n  gap: 4px;\n}\n.wps-form-errors__list a {\n  color: var(--wps-form-field-bad);\n  text-decoration: underline;\n}\n.wps-form-heading {\n  margin: 8px 0 0;\n  padding: 0;\n  font-size: 17px;\n  font-weight: 700;\n  line-height: 1.35;\n  color: inherit;\n}\n.wps-form-text {\n  font-size: 14px;\n  line-height: 1.55;\n  color: var(--wps-form-field-muted);\n}\n.wps-form-text p {\n  margin: 0 0 8px;\n}\n.wps-form-text p:last-child {\n  margin-bottom: 0;\n}\n.wps-form-divider {\n  width: 100%;\n  height: 0;\n  margin: 4px 0;\n  border: 0;\n  border-top: 1px solid var(--wps-form-field-line);\n}\n.wps-form-field__select {\n  padding-inline-end: 36px;\n  background-image: linear-gradient(45deg, transparent 50%, currentColor 50%), linear-gradient(135deg, currentColor 50%, transparent 50%);\n  background-position: calc(100% - 20px) 50%, calc(100% - 15px) 50%;\n  background-size: 5px 5px, 5px 5px;\n  background-repeat: no-repeat;\n}\n[dir=rtl] .wps-form-field__select {\n  background-position: 15px 50%, 20px 50%;\n}\n.wps-form-field__many {\n  max-height: 260px;\n  overflow-y: auto;\n  padding: 2px;\n}\n.wps-form-field__none,\n.wps-form-field__count {\n  font-size: 13px;\n  color: var(--wps-form-field-muted);\n}\n.wps-form-field__row {\n  display: flex;\n  gap: 12px;\n}\n.wps-form-field__sub {\n  flex: 1;\n  min-width: 0;\n  display: flex;\n  flex-direction: column;\n  gap: 4px;\n  margin: 0;\n  font-weight: 400;\n}\n.wps-form-field__row[data-parts="3"] > .wps-form-field__sub[data-part=city] {\n  flex: 2;\n}\n.wps-form-field__sub-label {\n  font-size: 13px;\n  color: var(--wps-form-field-muted);\n}\n.wps-form-field__stars {\n  display: flex;\n  flex-wrap: wrap;\n  gap: 4px;\n}\n.wps-form-field__star {\n  position: relative;\n  display: inline-flex;\n  margin: 0;\n  padding: 4px;\n  cursor: pointer;\n  border-radius: 6px;\n}\n.wps-form-field__star svg {\n  display: block;\n  fill: transparent;\n  stroke: var(--wps-form-field-muted);\n  stroke-width: 1.5;\n  stroke-linejoin: round;\n}\n.wps-form-field__star.is-on svg {\n  fill: var(--wps-form-field-star, #d97706);\n  stroke: var(--wps-form-field-star, #d97706);\n}\n.wps-form-field__star:has(.wps-form-field__input:focus-visible) {\n  outline: 2px solid var(--wps-form-field-accent);\n  outline-offset: 1px;\n}\n.is-invalid .wps-form-field__star svg {\n  stroke: var(--wps-form-field-bad);\n}\n.wps-form-field__scale {\n  display: grid;\n  grid-template-columns: repeat(var(--wps-form-scale-count, 11), minmax(0, 1fr));\n  gap: 4px;\n}\n.wps-form-field__step {\n  position: relative;\n  display: flex;\n  margin: 0;\n  cursor: pointer;\n}\n.wps-form-field__step-text {\n  flex: 1;\n  display: flex;\n  align-items: center;\n  justify-content: center;\n  min-height: 40px;\n  font-size: 14px;\n  font-weight: 500;\n  background: var(--wps-form-field-fill);\n  border: 1px solid var(--wps-form-field-line);\n  border-radius: 8px;\n}\n.wps-form-field__input:checked + .wps-form-field__step-text {\n  color: var(--wps-form-field-on-accent);\n  background: var(--wps-form-field-accent);\n  border-color: transparent;\n}\n.wps-form-field__input:focus-visible + .wps-form-field__step-text {\n  outline: 2px solid var(--wps-form-field-accent);\n  outline-offset: 2px;\n}\n.is-invalid .wps-form-field__step-text {\n  border-color: var(--wps-form-field-bad);\n}\n.wps-form-field__ends {\n  display: flex;\n  justify-content: space-between;\n  gap: 12px;\n  font-size: 13px;\n  color: var(--wps-form-field-muted);\n}\n.wps-form-field__other {\n  display: none;\n}\n.wps-form-field:has(.wps-form-field__input[value=__other]:checked) > .wps-form-field__other, .wps-form-field:has(option[value=__other]:checked) > .wps-form-field__other {\n  display: block;\n}\n.wps-form--inside .wps-form-field:is([data-kind=text], [data-kind=email], [data-kind=phone], [data-kind=website], [data-kind=number], [data-kind=paragraph], [data-kind=date], [data-kind=time], [data-kind=dropdown], [data-kind=country], [data-kind=order], [data-kind=product], div[data-kind=name], div[data-kind=one]) {\n  position: relative;\n}\n.wps-form--inside .wps-form-field:is([data-kind=text], [data-kind=email], [data-kind=phone], [data-kind=website], [data-kind=number], [data-kind=paragraph], [data-kind=date], [data-kind=time], [data-kind=dropdown], [data-kind=country], [data-kind=order], [data-kind=product], div[data-kind=name], div[data-kind=one]) > .wps-form-field__label {\n  position: absolute;\n  inset-inline-start: 15px;\n  top: 16px;\n  max-width: calc(100% - 30px);\n  overflow: hidden;\n  font-size: var(--wps-form-field-size, 15px);\n  font-weight: 400;\n  white-space: nowrap;\n  text-overflow: ellipsis;\n  color: var(--wps-form-field-muted);\n  pointer-events: none;\n  transition: top 0.15s ease, font-size 0.15s ease;\n}\n.wps-form--inside .wps-form-field:is([data-kind=text], [data-kind=email], [data-kind=phone], [data-kind=website], [data-kind=number], [data-kind=paragraph], [data-kind=date], [data-kind=time], [data-kind=dropdown], [data-kind=country], [data-kind=order], [data-kind=product], div[data-kind=name], div[data-kind=one]) > .wps-form-field__control:not(.wps-form-field__other) {\n  height: calc(var(--wps-form-field-height, 46px) + 8px);\n  padding-top: 20px;\n}\n.wps-form--inside .wps-form-field:is([data-kind=text], [data-kind=email], [data-kind=phone], [data-kind=website], [data-kind=number], [data-kind=paragraph], [data-kind=date], [data-kind=time], [data-kind=dropdown], [data-kind=country], [data-kind=order], [data-kind=product], div[data-kind=name], div[data-kind=one]) > .wps-form-field__area {\n  height: 118px;\n  padding-top: 26px;\n}\n.wps-form--inside .wps-form-field:is([data-kind=text], [data-kind=email], [data-kind=phone], [data-kind=website], [data-kind=number], [data-kind=paragraph], [data-kind=date], [data-kind=time], [data-kind=dropdown], [data-kind=country], [data-kind=order], [data-kind=product], div[data-kind=name], div[data-kind=one]) > .wps-form-field__control::placeholder {\n  color: transparent;\n}\n.wps-form--inside .wps-form-field:is([data-kind=text], [data-kind=email], [data-kind=phone], [data-kind=website], [data-kind=number], [data-kind=paragraph], [data-kind=date], [data-kind=time], [data-kind=dropdown], [data-kind=country], [data-kind=order], [data-kind=product], div[data-kind=name], div[data-kind=one]):focus-within > .wps-form-field__label, .wps-form--inside .wps-form-field:is([data-kind=text], [data-kind=email], [data-kind=phone], [data-kind=website], [data-kind=number], [data-kind=paragraph], [data-kind=date], [data-kind=time], [data-kind=dropdown], [data-kind=country], [data-kind=order], [data-kind=product], div[data-kind=name], div[data-kind=one]):has(> .wps-form-field__control:not(:placeholder-shown)) > .wps-form-field__label, .wps-form--inside .wps-form-field:is([data-kind=text], [data-kind=email], [data-kind=phone], [data-kind=website], [data-kind=number], [data-kind=paragraph], [data-kind=date], [data-kind=time], [data-kind=dropdown], [data-kind=country], [data-kind=order], [data-kind=product], div[data-kind=name], div[data-kind=one]):is([data-kind=date], [data-kind=time], [data-kind=dropdown], [data-kind=country], div[data-kind=one]) > .wps-form-field__label {\n  top: 7px;\n  font-size: 12px;\n  font-weight: 600;\n}\n.wps-form--inside .wps-form-field:is([data-kind=text], [data-kind=email], [data-kind=phone], [data-kind=website], [data-kind=number], [data-kind=paragraph], [data-kind=date], [data-kind=time], [data-kind=dropdown], [data-kind=country], [data-kind=order], [data-kind=product], div[data-kind=name], div[data-kind=one]):focus-within > .wps-form-field__control::placeholder {\n  color: var(--wps-form-field-muted);\n}\n.wps-form--inside .wps-form-field:is([data-kind=text], [data-kind=email], [data-kind=phone], [data-kind=website], [data-kind=number], [data-kind=paragraph], [data-kind=date], [data-kind=time], [data-kind=dropdown], [data-kind=country], [data-kind=order], [data-kind=product], div[data-kind=name], div[data-kind=one]):focus-within > .wps-form-field__label {\n  color: var(--wps-form-field-accent);\n}\n@media (prefers-reduced-motion: reduce) {\n  .wps-form--inside .wps-form-field__label {\n    transition: none !important;\n  }\n}\n.wps-form--builder {\n  gap: 24px;\n}\n.wps-form__page {\n  display: flex;\n  flex-direction: column;\n  gap: 16px;\n}\n.wps-form__cell.is-built {\n  display: flex;\n  flex-direction: column;\n  gap: 6px;\n}\n.wps-form__pick {\n  padding: 8px;\n  margin: -8px;\n  border: 1px dashed transparent;\n  border-radius: 12px;\n  cursor: pointer;\n}\n.wps-form__pick:hover {\n  border-color: var(--wps-form-field-line);\n}\n.wps-form__pick:focus-visible {\n  outline: 2px solid var(--wps-form-field-accent);\n  outline-offset: 2px;\n}\n.is-selected > .wps-form__pick {\n  border-style: solid;\n  border-color: var(--wps-form-field-accent);\n  box-shadow: 0 0 0 1px var(--wps-form-field-accent);\n}\n.wps-form__chips {\n  display: flex;\n  flex-wrap: wrap;\n  gap: 6px;\n}\n.wps-form__page-name {\n  font-size: 13px;\n  font-weight: 600;\n  letter-spacing: 0.02em;\n  text-transform: uppercase;\n  color: var(--wps-form-field-muted);\n}\n.wps-form__hidden {\n  display: block;\n  font-size: 13px;\n  font-style: italic;\n  color: var(--wps-form-field-muted);\n}\n.wps-attachments-input:not(#\\9 ) {\n  position: absolute;\n  width: 1px;\n  height: 1px;\n  min-width: 0;\n  min-height: 0;\n  max-width: 1px;\n  max-height: 1px;\n  margin: 0;\n  padding: 0;\n  overflow: hidden;\n  opacity: 0;\n  pointer-events: none;\n  border: 0;\n  background: none;\n  box-shadow: none;\n  float: none;\n}\n.wps-staged-files {\n  display: flex;\n  flex-wrap: nowrap;\n  gap: 8px;\n  overflow-x: auto;\n  overflow-y: hidden;\n  padding: 6px 10px 2px;\n  margin: 0;\n  scrollbar-width: thin;\n}\n.wps-staged-files::-webkit-scrollbar {\n  height: 6px;\n}\n.wps-staged-files::-webkit-scrollbar-thumb {\n  background: rgba(var(--wps-color-border), 1);\n  border-radius: 999px;\n}\n.wps-staged-chip {\n  --wps-chip-accent: 110, 138, 240;\n  --wps-chip-bg: var(--wps-color-bg-elevated);\n  --wps-chip-border: var(--wps-color-border);\n  position: relative;\n  display: flex;\n  align-items: center;\n  gap: 10px;\n  padding: 8px 28px 8px 8px;\n  background: rgba(var(--wps-chip-bg), 1);\n  border: 1px solid rgba(var(--wps-chip-border), 1);\n}\n.wps-staged-chip:not(#\\9 ) {\n  border-radius: var(--wps-radius-md);\n}\n.wps-staged-chip {\n  width: 220px;\n  flex: 0 0 auto;\n  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);\n  overflow: hidden;\n}\n.wps-staged-chip[data-kind=image] {\n  --wps-chip-accent: 64, 159, 84;\n}\n.wps-staged-chip[data-kind=video] {\n  --wps-chip-accent: 175, 95, 255;\n}\n.wps-staged-chip[data-kind=audio] {\n  --wps-chip-accent: 232, 99, 99;\n}\n.wps-staged-chip[data-kind=pdf] {\n  --wps-chip-accent: 232, 99, 99;\n}\n.wps-staged-chip[data-kind=doc] {\n  --wps-chip-accent: 50, 132, 255;\n}\n.wps-staged-chip[data-kind=code] {\n  --wps-chip-accent: 110, 138, 240;\n}\n.wps-staged-chip[data-kind=archive] {\n  --wps-chip-accent: 230, 158, 60;\n}\n.wps-staged-chip[data-status=error] {\n  border-color: rgba(var(--wps-color-recording), 0.8);\n  background: rgba(var(--wps-color-recording), 0.06);\n}\n.wps-staged-chip[data-status=done] {\n  border-color: rgba(var(--wps-chip-accent), 0.6);\n}\n.wps-staged-chip__badge {\n  flex: 0 0 auto;\n  display: inline-grid;\n  place-items: center;\n  width: 36px;\n  height: 36px;\n}\n.wps-staged-chip__badge:not(#\\9 ) {\n  border-radius: var(--wps-radius-sm);\n}\n.wps-staged-chip__badge {\n  background: rgba(var(--wps-chip-accent), 1);\n  color: #fff;\n  font-size: 10.5px;\n  font-weight: 700;\n  letter-spacing: 0.04em;\n  text-transform: uppercase;\n  font-family: var(--wps-font-family-mono);\n  line-height: 1;\n  padding: 0 4px;\n}\n.wps-staged-chip__badge--thumb {\n  padding: 0;\n  overflow: hidden;\n  background: rgba(var(--wps-color-bg-elevated), 1);\n  position: relative;\n  cursor: zoom-in;\n}\n.wps-staged-chip__badge--thumb img:not(#\\9 ) {\n  width: 100%;\n  height: 100%;\n  object-fit: cover;\n  display: block;\n}\n.wps-staged-chip__badge--thumb img {\n  transition: transform 0.14s var(--wps-ease-out, ease-out);\n}\n.wps-staged-chip__badge--thumb:hover img, .wps-staged-chip__badge--thumb:focus-visible img {\n  transform: scale(1.06);\n}\n.wps-staged-chip__body {\n  flex: 1;\n  min-width: 0;\n  display: flex;\n  flex-direction: column;\n  gap: 2px;\n}\n.wps-staged-chip__name {\n  font-size: var(--wps-font-size-sm);\n  font-weight: 600;\n  color: rgba(var(--wps-color-text-primary), 1);\n  overflow: hidden;\n  text-overflow: ellipsis;\n  white-space: nowrap;\n  line-height: 1.25;\n}\n.wps-staged-chip__status {\n  font-size: 11px;\n  color: rgba(var(--wps-color-text-tertiary), 1);\n  overflow: hidden;\n  text-overflow: ellipsis;\n  white-space: nowrap;\n}\n.wps-staged-chip__status[data-numeric] {\n  font-family: var(--wps-font-family-mono);\n  font-variant-numeric: tabular-nums;\n}\n.wps-staged-chip[data-status=error] .wps-staged-chip__status {\n  color: rgba(var(--wps-color-recording), 1);\n  white-space: normal;\n  overflow-wrap: anywhere;\n}\n.wps-staged-chip__progress {\n  position: absolute;\n  inset-inline-start: 0;\n  bottom: 0;\n  height: 2px;\n  background: rgba(var(--wps-chip-accent), 1);\n  transition: width 0.15s linear;\n  pointer-events: none;\n}\n.wps-staged-chip__remove {\n  position: absolute;\n  top: 4px;\n  inset-inline-end: 4px;\n  width: 20px;\n  height: 20px;\n  display: grid;\n  place-items: center;\n  border: 0;\n  background: rgba(var(--wps-color-bg-hover), 1);\n  color: rgba(var(--wps-color-text-secondary), 1);\n}\n.wps-staged-chip__remove:not(#\\9 ) {\n  border-radius: 999px;\n}\n.wps-staged-chip__remove {\n  cursor: pointer;\n  padding: 0;\n  transition: background 0.12s, color 0.12s;\n}\n.wps-staged-chip__remove:hover {\n  background: rgba(var(--wps-color-recording), 1);\n  color: #fff;\n}\n.wps-attachments-dropzone {\n  position: absolute;\n  left: 4px;\n  right: 4px;\n  bottom: 4px;\n  height: 110px;\n  z-index: 5;\n  display: flex;\n  align-items: center;\n  justify-content: center;\n  gap: 8px;\n  border: 2px dashed rgba(var(--wps-color-border), 1);\n}\n.wps-attachments-dropzone:not(#\\9 ) {\n  border-radius: var(--wps-radius-md);\n}\n.wps-attachments-dropzone {\n  background: rgba(var(--wps-color-bg-elevated), 0.97);\n  color: rgba(var(--wps-color-text-secondary), 1);\n  font-size: var(--wps-font-size-md);\n  font-weight: 600;\n  animation: wps-dropzone-in 0.16s ease-out;\n  pointer-events: none;\n}\n.wps-attachments-dropzone[data-over] {\n  border-color: rgba(var(--wps-color-accent), 1);\n  background: rgba(var(--wps-color-accent-subtle), 1);\n  color: rgba(var(--wps-color-accent-hover), 1);\n}\n@keyframes wps-dropzone-in {\n  from {\n    opacity: 0;\n    transform: translateY(14px);\n  }\n  to {\n    opacity: 1;\n    transform: translateY(0);\n  }\n}\n@media (max-width: 720px) {\n  .wps-staged-chip {\n    width: 180px;\n  }\n  .wps-attachments-dropzone {\n    height: 90px;\n  }\n}\n.realtime-viewer {\n  position: fixed;\n  inset: 0;\n  z-index: 2147483000;\n  display: grid;\n  place-items: center;\n  padding: 64px 72px 24px;\n  background: rgba(10, 10, 12, 0.92);\n  color: #fff;\n  font-family: var(--wps-messenger-font, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif);\n  animation: realtime-viewer-in 0.16s ease-out;\n}\n.realtime-viewer *, .realtime-viewer *::before, .realtime-viewer *::after {\n  box-sizing: border-box;\n}\n@keyframes realtime-viewer-in {\n  from {\n    opacity: 0;\n  }\n  to {\n    opacity: 1;\n  }\n}\n.realtime-viewer__image {\n  max-width: 100%;\n  max-height: 100%;\n  object-fit: contain;\n  user-select: none;\n  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.45);\n}\n.realtime-viewer__image:not(#\\9 ) {\n  border-radius: 4px;\n}\n.realtime-viewer__bar {\n  position: absolute;\n  top: 0;\n  inset-inline: 0;\n  display: flex;\n  align-items: center;\n  gap: 8px;\n  padding: 12px 16px;\n  background: linear-gradient(to bottom, rgba(0, 0, 0, 0.5), transparent);\n}\n.realtime-viewer__name {\n  flex: 1;\n  min-width: 0;\n  overflow: hidden;\n  text-overflow: ellipsis;\n  white-space: nowrap;\n  font-size: 14px;\n  font-weight: 600;\n}\n.realtime-viewer__count {\n  font-size: 13px;\n  opacity: 0.75;\n  font-variant-numeric: tabular-nums;\n  padding-inline-end: 8px;\n}\n.realtime-viewer__button,\n.realtime-viewer__step {\n  display: inline-grid;\n  place-items: center;\n  width: 40px;\n  height: 40px;\n}\n.realtime-viewer__button:not(#\\9 ),\n.realtime-viewer__step:not(#\\9 ) {\n  border-radius: 999px;\n}\n.realtime-viewer__button,\n.realtime-viewer__step {\n  color: #fff;\n  background: rgba(255, 255, 255, 0.08);\n  text-decoration: none;\n  cursor: pointer;\n  transition: background 0.12s;\n}\n.realtime-viewer__button:hover, .realtime-viewer__button:focus-visible,\n.realtime-viewer__step:hover,\n.realtime-viewer__step:focus-visible {\n  background: rgba(255, 255, 255, 0.2);\n}\n.realtime-viewer__step {\n  position: absolute;\n  top: 50%;\n  width: 48px;\n  height: 48px;\n  transform: translateY(-50%);\n}\n.realtime-viewer__step[data-step=previous] {\n  inset-inline-start: 12px;\n}\n.realtime-viewer__step[data-step=next] {\n  inset-inline-end: 12px;\n}\n[dir=rtl] .realtime-viewer__step svg {\n  transform: scaleX(-1);\n}\n@media (max-width: 640px) {\n  .realtime-viewer {\n    padding: 60px 8px 16px;\n  }\n  .realtime-viewer__step {\n    top: auto;\n    bottom: 16px;\n    transform: none;\n  }\n}';

  // ── packages/widget/src/panel-form.tsx
  var import_hooks = __toESM(require_hooks(), 1);
  var import_i18n6 = __toESM(require_i18n(), 1);
  var words2 = __toESM(require_i18n(), 1);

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
  var OTHER = "__other";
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
    var _a2, _b;
    const s = typeof v === "string" ? v.trim() : "";
    let m = /^(\d{4}-\d{2}-\d{2})$/.exec(s);
    if (m) return ["date", m[1]];
    m = /^(\d{2}):(\d{2})(?::(\d{2}))?$/.exec(s);
    if (m) return ["time", `${m[1]}:${m[2]}:${(_a2 = m[3]) != null ? _a2 : "00"}`];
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
        if (list) return list.some((item) => values.some((one) => same(item, one)));
        if (isObject(answer)) return false;
        return values.some((one) => same(answer, one));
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
    var _a2;
    const pages = [];
    const byId = new Map();
    const pageOf = new Map();
    const sectionOf = new Map();
    let section = null;
    for (const field of Array.isArray(form.fields) ? form.fields : []) {
      if (!field || typeof field.id !== "string") continue;
      if (!byId.has(field.id)) byId.set(field.id, field);
      if (field.kind === "page") {
        pages.push({ id: field.id, name: (_a2 = field.name) != null ? _a2 : "", field, fields: [] });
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
      this.form = form;
      this.answers = answers;
      this.layout = layout;
      this.memo = new Map();
    }
    shown(id) {
      var _a2;
      const known = this.memo.get(id);
      if (known !== void 0) return known;
      const field = this.layout.byId.get(id);
      if (!field) return false;
      this.memo.set(id, false);
      let shown2 = true;
      if (field.kind !== "page") {
        const page = this.layout.pageOf.get(id);
        if (page) shown2 = this.shown(page);
        const section = this.layout.sectionOf.get(id);
        if (shown2 && section) shown2 = this.shown(section);
      }
      if (shown2) shown2 = this.holds((_a2 = field.show) != null ? _a2 : null, 0);
      this.memo.set(id, shown2);
      return shown2;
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
      const one = (item) => {
        if (!isObject(item)) return false;
        if ("all" in item || "any" in item) return this.holds(item, depth + 1);
        const test = item;
        if (typeof test.field !== "string" || typeof test.test !== "string") return false;
        return runTest(test.test, this.read(test.field), test.value);
      };
      if (Array.isArray(condition.all)) return condition.all.every(one);
      if (Array.isArray(condition.any)) return condition.any.length === 0 || condition.any.some(one);
      return true;
    }
  };
  function nextPage(form, pageId, answers) {
    return nextOf(new Reader(form, answers), pageId);
  }
  function nextOf(reader, pageId) {
    var _a2, _b;
    const pages = reader.layout.pages;
    const at = pages.findIndex((page) => page.id === pageId);
    if (at < 0) return null;
    const pageShows = (index) => pages[index].field ? reader.shown(pages[index].id) : true;
    for (const rule of (_b = (_a2 = pages[at].field) == null ? void 0 : _a2.next) != null ? _b : []) {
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
    var _a2, _b;
    return numberOf((_b = (_a2 = field.checks) == null ? void 0 : _a2.min) != null ? _b : null);
  };
  var maxOf = (field) => {
    var _a2, _b;
    return numberOf((_b = (_a2 = field.checks) == null ? void 0 : _a2.max) != null ? _b : null);
  };
  var wholeIn = (n, from, to) => n !== null && Number.isInteger(n) && n >= from && n <= to;
  var otherTaken = (field) => field.other === true && (field.kind === "one" || field.kind === "checkboxes");
  function checkText(field, value) {
    var _a2, _b, _c;
    if (typeof value !== "string" && typeof value !== "number") return "invalid";
    const text = String(value).trim();
    const length = lengthOf(text);
    const min = minOf(field), max = maxOf(field);
    const most = field.kind === "paragraph" ? LIMITS.paragraph : LIMITS.text;
    if (min !== null && length < min) return "too_short";
    if (length > (max !== null ? Math.min(max, most) : most)) return "too_long";
    const shape = (_b = (_a2 = field.checks) == null ? void 0 : _a2.shape) != null ? _b : "";
    if (shape === "custom") {
      const pattern = patternOf((_c = field.checks) == null ? void 0 : _c.pattern);
      if (pattern && (length > LIMITS.patternInput || !pattern.test(text))) return "pattern";
    } else if (own(SHAPES, shape) && !SHAPES[shape].test(text)) {
      return shape;
    }
    return null;
  }
  function checkAnswer(field, value) {
    var _a2, _b, _c, _d, _e, _f, _g;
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
        const options = (_a2 = field.options) != null ? _a2 : [];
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
          const one = value[part];
          if (one !== void 0 && one !== null && typeof one !== "string") return "invalid";
          if (typeof one === "string" && lengthOf(one.trim()) > 200) return "too_long";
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
  function sentAnswers(form, answers) {
    const reader = new Reader(form, answers);
    const out = {};
    for (const id of visibleOf(reader).fields) {
      if (LAYOUT_KINDS.includes(reader.layout.byId.get(id).kind)) continue;
      if (own(answers, id) && answers[id] !== void 0) out[id] = answers[id];
    }
    return out;
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/components/forms/fields.tsx
  var import_react4 = __toESM(require_compat(), 1);

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/components/chat/form-fields.tsx
  var import_react3 = __toESM(require_compat(), 1);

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

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/host.ts
  var import_i18n = __toESM(require_i18n(), 1);
  var words = {
    translate: (text, context) => context ? (0, import_i18n._x)(text, context, "evo-support") : (0, import_i18n.__)(text, "evo-support"),
    translatePlural: (single, plural, count, context) => context ? (0, import_i18n._nx)(single, plural, count, context, "evo-support") : (0, import_i18n._n)(single, plural, count, "evo-support"),
    applyFilters: (_name, value) => value
  };
  var host = () => words;

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/inc/globals.ts
  function _x2(text, context, domain) {
    return host().translate(text, context, domain);
  }
  function _nx2(single, plural, count, context, domain) {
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

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/sdk/chat-files.tsx
  var import_react2 = __toESM(require_compat(), 1);

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/inc/helpers/btn.tsx
  var import_react = __toESM(require_compat(), 1);

  // ── react-merge-refs/dist/index.mjs
  function o(f) {
    return (r) => {
      f.forEach((n) => {
        typeof n == "function" ? n(r) : n != null && (n.current = r);
      });
    };
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/inc/helpers/btn.tsx
  var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);
  var Btn = (0, import_react.forwardRef)(function Btn2({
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
    const own2 = (0, import_react.useRef)(null);
    (0, import_react.useEffect)(() => {
      var _a2;
      if (autoFocus && !disabled) (_a2 = own2.current) == null ? void 0 : _a2.focus();
    }, [autoFocus, disabled]);
    const handleKeyDown = (e) => {
      onKeyDown == null ? void 0 : onKeyDown(e);
      if (disabled || e.defaultPrevented) return;
      if (e.key !== "Enter" && e.key !== " " && e.key !== "Spacebar") return;
      if (e.currentTarget !== e.target) return;
      e.preventDefault();
      e.currentTarget.click();
    };
    const handleClickCapture = (e) => {
      if (disabled) {
        e.preventDefault();
        e.stopPropagation();
        return;
      }
      onClickCapture == null ? void 0 : onClickCapture(e);
    };
    const Tag = as;
    return (0, import_jsx_runtime2.jsx)(
      Tag,
      {
        ...rest,
        ref: o([own2, ref]),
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
    var _a2;
    return ((name == null ? void 0 : name.includes(".")) ? (_a2 = name.split(".").pop()) != null ? _a2 : "" : "").toLowerCase();
  };
  function badgeOf(name, kind) {
    const ext = extensionOf(name);
    if (ext && ext.length <= 4) return ext.toUpperCase();
    return { image: "IMG", video: "VID", audio: "AUD", pdf: "PDF", doc: "DOC", code: "CODE", archive: "ZIP", file: "FILE" }[kind];
  }
  var UploadError = class extends Error {
  };
  function routeUploader(route, room) {
    return (file, progress, signal) => new Promise((resolve, reject) => {
      const xhr = new XMLHttpRequest();
      xhr.open("POST", route);
      xhr.upload.onprogress = (e) => {
        if (e.lengthComputable && e.total > 0) progress(e.loaded / e.total);
      };
      xhr.onload = () => {
        var _a2, _b, _c, _d, _e;
        let answer = null;
        try {
          answer = JSON.parse(xhr.responseText);
        } catch {
        }
        if (xhr.status >= 200 && xhr.status < 300) {
          const kept = answer;
          if (kept && (typeof kept.url === "string" && kept.url || !kept.url && "" + ((_a2 = kept.id) != null ? _a2 : "") !== "")) {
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
        const words3 = answer == null ? void 0 : answer.error;
        reject(new UploadError(typeof words3 === "string" && words3.length <= 160 ? words3 : ""));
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

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/sdk/chat-files.tsx
  var import_jsx_runtime3 = __toESM(require_jsx_runtime(), 1);
  function useStagedFiles(upload, { room = "", maxFileSize = 0, maxFiles = 10 } = {}) {
    const [staged, setStaged] = (0, import_react2.useState)([]);
    const uploader = (0, import_react2.useMemo)(() => typeof upload === "string" ? routeUploader(upload, room) : upload, [upload, room]);
    const update = (key, change) => setStaged((list) => list.map((s) => s.key === key ? { ...s, ...change } : s));
    const forget2 = (s) => {
      s.abort.abort();
      if (s.preview) URL.revokeObjectURL(s.preview);
    };
    const current = (0, import_react2.useRef)(staged);
    current.current = staged;
    (0, import_react2.useEffect)(() => () => current.current.forEach(forget2), []);
    const add = (picked) => {
      if (!uploader) return;
      const left = Math.max(0, maxFiles - current.current.length);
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
          error: tooLarge ? sprintf(_x2("Exceeds maximum size of %s MB", "Native uploader: rejected oversized file", "bp-better-messages"), Math.round(maxFileSize / 1024 / 1024 * 10) / 10) : void 0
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
      const gone = current.current.find((s) => s.key === key);
      if (gone) forget2(gone);
      setStaged((list) => list.filter((s) => s.key !== key));
    };
    const ready = () => staged.flatMap((s) => s.status === "done" && s.file ? [s.file] : []);
    const sent = () => {
      for (const s of current.current) if (s.status === "done" && s.preview) URL.revokeObjectURL(s.preview);
      setStaged((list) => list.filter((s) => s.status !== "done"));
    };
    return { can: !!uploader, uploader, staged, add, remove, ready, sent, uploading: staged.some((s) => s.status === "uploading") };
  }
  function useFileDrop(add, on = true) {
    const [dragging, setDragging] = (0, import_react2.useState)(false);
    const depth = (0, import_react2.useRef)(0);
    const carriesFiles = (e) => {
      var _a2, _b;
      return Array.from((_b = (_a2 = e.dataTransfer) == null ? void 0 : _a2.types) != null ? _b : []).includes("Files");
    };
    const dropping = on ? {
      onDragEnter: (e) => {
        if (!carriesFiles(e)) return;
        e.preventDefault();
        depth.current += 1;
        setDragging(true);
      },
      onDragOver: (e) => {
        if (!carriesFiles(e)) return;
        e.preventDefault();
        e.dataTransfer.dropEffect = "copy";
      },
      onDragLeave: (e) => {
        if (!carriesFiles(e)) return;
        depth.current = Math.max(0, depth.current - 1);
        if (depth.current === 0) setDragging(false);
      },
      onDrop: (e) => {
        if (!carriesFiles(e)) return;
        e.preventDefault();
        depth.current = 0;
        setDragging(false);
        add(Array.from(e.dataTransfer.files));
      }
    } : {};
    return { dragging: on && dragging, dropping };
  }
  function StagedFiles({ staged, onRemove, onOpen }) {
    if (!staged.length) return null;
    const pictures = staged.filter((s) => s.preview);
    return (0, import_jsx_runtime3.jsx)("div", { className: "wps-staged-files", children: staged.map((s) => {
      const kind = kindOf(s.type, s.name);
      const status = s.status === "error" ? s.error || _x2("Upload failed", "File Uploader", "bp-better-messages") : s.status === "done" ? _x2("Ready", "Native uploader: chip uploaded label", "bp-better-messages") : sprintf(_x2("Uploading… %s%%", "Native uploader: chip uploading label", "bp-better-messages"), Math.round(s.progress * 100));
      return (0, import_jsx_runtime3.jsxs)("div", { className: "wps-staged-chip", "data-kind": kind, "data-status": s.status, children: [
        s.preview ? (0, import_jsx_runtime3.jsx)(
          btn_default,
          {
            className: "wps-staged-chip__badge wps-staged-chip__badge--thumb",
            "aria-label": sprintf(_x2("Preview %s", "Native uploader: chip preview button", "bp-better-messages"), s.name),
            onClick: () => onOpen(pictures.map((p) => ({ url: p.preview, name: p.name })), pictures.indexOf(s)),
            children: (0, import_jsx_runtime3.jsx)("img", { src: s.preview, alt: "" })
          }
        ) : (0, import_jsx_runtime3.jsx)("span", { className: "wps-staged-chip__badge", children: badgeOf(s.name, kind) }),
        (0, import_jsx_runtime3.jsxs)("span", { className: "wps-staged-chip__body", children: [
          (0, import_jsx_runtime3.jsx)("span", { className: "wps-staged-chip__name", title: s.name, children: s.name }),
          (0, import_jsx_runtime3.jsx)("span", { className: "wps-staged-chip__status", "data-numeric": s.status === "uploading" ? 1 : void 0, children: status })
        ] }),
        s.status === "uploading" && (0, import_jsx_runtime3.jsx)("span", { className: "wps-staged-chip__progress", style: { width: `${Math.round(s.progress * 100)}%` } }),
        (0, import_jsx_runtime3.jsx)(btn_default, { className: "wps-staged-chip__remove", "aria-label": _x2("Remove file", "File Uploader", "bp-better-messages"), onClick: () => onRemove(s.key), children: (0, import_jsx_runtime3.jsx)(Icon, { name: "x", size: 12 }) })
      ] }, s.key);
    }) });
  }
  function DropStrip({ over }) {
    return (0, import_jsx_runtime3.jsxs)("div", { className: "wps-attachments-dropzone", "data-over": over ? 1 : void 0, children: [
      (0, import_jsx_runtime3.jsx)(Icon, { name: "paperclip", size: 18 }),
      (0, import_jsx_runtime3.jsx)("span", { className: "wps-attachments-dropzone__title", children: _x2("Drop your files here", "File Uploader", "bp-better-messages") })
    ] });
  }
  function ImageViewer({ images, index, onClose }) {
    const [at, setAt] = (0, import_react2.useState)(Math.min(Math.max(index, 0), images.length - 1));
    const closeRef = (0, import_react2.useRef)(null);
    const step = (by) => setAt((now) => (now + by + images.length) % images.length);
    (0, import_react2.useEffect)(() => {
      var _a2;
      const before = document.activeElement;
      (_a2 = closeRef.current) == null ? void 0 : _a2.focus();
      const keys = (e) => {
        if (e.key === "Escape") onClose();
        else if (e.key === "ArrowLeft" && images.length > 1) step(-1);
        else if (e.key === "ArrowRight" && images.length > 1) step(1);
        else return;
        e.preventDefault();
      };
      document.addEventListener("keydown", keys);
      return () => {
        var _a3;
        document.removeEventListener("keydown", keys);
        (_a3 = before == null ? void 0 : before.focus) == null ? void 0 : _a3.call(before);
      };
    }, []);
    const image = images[at];
    if (!image) return null;
    const beside = (e) => {
      if (e.target === e.currentTarget) onClose();
    };
    return (0, import_jsx_runtime3.jsxs)("div", { className: "realtime-viewer", role: "dialog", "aria-modal": "true", "aria-label": image.name, onClick: beside, children: [
      (0, import_jsx_runtime3.jsxs)("div", { className: "realtime-viewer__bar", children: [
        (0, import_jsx_runtime3.jsx)("span", { className: "realtime-viewer__name", children: image.name }),
        images.length > 1 && (0, import_jsx_runtime3.jsxs)("span", { className: "realtime-viewer__count", children: [
          at + 1,
          " / ",
          images.length
        ] }),
        (0, import_jsx_runtime3.jsx)(
          "a",
          {
            className: "realtime-viewer__button",
            href: image.url,
            download: image.name || true,
            "aria-label": _x2("Download", "Lightbox", "bp-better-messages"),
            title: _x2("Download", "Lightbox", "bp-better-messages"),
            children: (0, import_jsx_runtime3.jsx)(Icon, { name: "download", size: 20 })
          }
        ),
        (0, import_jsx_runtime3.jsx)(btn_default, { ref: closeRef, className: "realtime-viewer__button", "aria-label": _x2("Close", "Lightbox", "bp-better-messages"), onClick: onClose, children: (0, import_jsx_runtime3.jsx)(Icon, { name: "x", size: 20 }) })
      ] }),
      (0, import_jsx_runtime3.jsx)("img", { className: "realtime-viewer__image", src: image.url, alt: image.name, onClick: beside }),
      images.length > 1 && (0, import_jsx_runtime3.jsxs)(import_jsx_runtime3.Fragment, { children: [
        (0, import_jsx_runtime3.jsx)(btn_default, { className: "realtime-viewer__step", "data-step": "previous", "aria-label": _x2("Previous", "Lightbox", "bp-better-messages"), onClick: () => step(-1), children: (0, import_jsx_runtime3.jsx)(Icon, { name: "chevronL", size: 26 }) }),
        (0, import_jsx_runtime3.jsx)(btn_default, { className: "realtime-viewer__step", "data-step": "next", "aria-label": _x2("Next", "Lightbox", "bp-better-messages"), onClick: () => step(1), children: (0, import_jsx_runtime3.jsx)(Icon, { name: "chevronR", size: 26 }) })
      ] })
    ] });
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/components/chat/form-fields.tsx
  var import_jsx_runtime4 = __toESM(require_jsx_runtime(), 1);
  var hintId = (id) => id + "-hint";
  function Mark({ mark }) {
    if (mark === "required") return (0, import_jsx_runtime4.jsx)("span", { className: "wps-form-field__mark", "aria-hidden": "true", children: " *" });
    if (mark === "optional") return (0, import_jsx_runtime4.jsxs)("span", { className: "wps-form-field__optional", children: [
      " ",
      _x2("(optional)", "Form field", "bp-better-messages")
    ] });
    return null;
  }
  function Hint({ id, help, error }) {
    const shown2 = error || help;
    if (!shown2) return null;
    return (0, import_jsx_runtime4.jsx)("span", { id: hintId(id), className: "wps-form-field__hint" + (error ? " is-error" : ""), children: shown2 });
  }
  function boxProps(kind, base) {
    var _a2;
    const data = {};
    for (const [key, value] of Object.entries((_a2 = base.data) != null ? _a2 : {})) if (value !== void 0) data["data-" + key] = value;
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
    return (0, import_jsx_runtime4.jsxs)("div", { ...boxProps(kind != null ? kind : type, props), children: [
      (0, import_jsx_runtime4.jsxs)("label", { className: "wps-form-field__label", htmlFor: id, children: [
        label,
        (0, import_jsx_runtime4.jsx)(Mark, { mark })
      ] }),
      (0, import_jsx_runtime4.jsx)(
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
      (0, import_jsx_runtime4.jsx)(Hint, { id, help, error })
    ] });
  }
  function ParagraphField(props) {
    const { id, label, help, error, required, mark, name, value, defaultValue, onChange, rows = 5, maxLength, placeholder } = props;
    return (0, import_jsx_runtime4.jsxs)("div", { ...boxProps("paragraph", props), children: [
      (0, import_jsx_runtime4.jsxs)("label", { className: "wps-form-field__label", htmlFor: id, children: [
        label,
        (0, import_jsx_runtime4.jsx)(Mark, { mark })
      ] }),
      (0, import_jsx_runtime4.jsx)(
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
      (0, import_jsx_runtime4.jsx)(Hint, { id, help, error })
    ] });
  }
  var optionOf = (option) => typeof option === "string" ? { value: option, label: option, hint: void 0 } : option;
  function ChoiceField(props) {
    const { id, label, help, error, required, mark, name, options, value, defaultValue, onChange, look = "pills", kind = "choice", children } = props;
    const shown2 = aria(props);
    return (0, import_jsx_runtime4.jsxs)("fieldset", { ...boxProps(kind, props), "aria-describedby": shown2["aria-describedby"], children: [
      (0, import_jsx_runtime4.jsxs)("legend", { className: "wps-form-field__label", id: id + "-label", children: [
        label,
        (0, import_jsx_runtime4.jsx)(Mark, { mark })
      ] }),
      (0, import_jsx_runtime4.jsx)("div", { className: "wps-form-field__options", "data-look": look, children: options.map(optionOf).map((option, i) => (0, import_jsx_runtime4.jsxs)("label", { className: "wps-form-field__option", children: [
        (0, import_jsx_runtime4.jsx)(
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
            "aria-invalid": shown2["aria-invalid"]
          }
        ),
        look === "rows" && (0, import_jsx_runtime4.jsx)("span", { className: "wps-form-field__ring", "aria-hidden": "true" }),
        (0, import_jsx_runtime4.jsxs)("span", { className: "wps-form-field__option-text", children: [
          look === "rows" ? (0, import_jsx_runtime4.jsx)("strong", { children: option.label }) : option.label,
          look === "rows" && option.hint ? (0, import_jsx_runtime4.jsx)("span", { className: "wps-form-field__option-hint", children: option.hint }) : null
        ] })
      ] }, option.value)) }),
      children,
      (0, import_jsx_runtime4.jsx)(Hint, { id, help, error })
    ] });
  }
  function CheckboxesField(props) {
    const { id, label, help, error, mark, name, options, value, defaultValue, onChange, children } = props;
    const shown2 = aria(props);
    const flip = (option, on) => onChange == null ? void 0 : onChange(on ? [...(value != null ? value : []).filter((one) => one !== option), option] : (value != null ? value : []).filter((one) => one !== option));
    return (0, import_jsx_runtime4.jsxs)("fieldset", { ...boxProps("checkboxes", props), "aria-describedby": shown2["aria-describedby"], children: [
      (0, import_jsx_runtime4.jsxs)("legend", { className: "wps-form-field__label", id: id + "-label", children: [
        label,
        (0, import_jsx_runtime4.jsx)(Mark, { mark })
      ] }),
      (0, import_jsx_runtime4.jsx)("div", { className: "wps-form-field__checks", children: options.map(optionOf).map((option, i) => (0, import_jsx_runtime4.jsxs)("label", { className: "wps-form-field__check", children: [
        (0, import_jsx_runtime4.jsx)(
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
            "aria-invalid": shown2["aria-invalid"]
          }
        ),
        (0, import_jsx_runtime4.jsx)("span", { className: "wps-form-field__box", "aria-hidden": "true", children: (0, import_jsx_runtime4.jsx)(Icon, { name: "check", size: 12, strokeWidth: 3.5 }) }),
        (0, import_jsx_runtime4.jsx)("span", { className: "wps-form-field__check-text", children: option.label })
      ] }, option.value)) }),
      children,
      (0, import_jsx_runtime4.jsx)(Hint, { id, help, error })
    ] });
  }
  function ConsentField(props) {
    const { id, help, error, required, name, children, checked, defaultChecked, onChange, value = "1" } = props;
    return (0, import_jsx_runtime4.jsxs)("div", { ...boxProps("consent", { ...props, label: null }), children: [
      (0, import_jsx_runtime4.jsxs)("label", { className: "wps-form-field__check wps-form-field__consent", children: [
        (0, import_jsx_runtime4.jsx)(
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
        (0, import_jsx_runtime4.jsx)("span", { className: "wps-form-field__box", "aria-hidden": "true", children: (0, import_jsx_runtime4.jsx)(Icon, { name: "check", size: 12, strokeWidth: 3.5 }) }),
        (0, import_jsx_runtime4.jsx)("span", { className: "wps-form-field__check-text", children })
      ] }),
      (0, import_jsx_runtime4.jsx)(Hint, { id, help, error })
    ] });
  }
  function FilesField(props) {
    const { id, label, help, error, required, mark, name, files, accept, single } = props;
    const { dragging, dropping } = useFileDrop(files.add, files.can);
    const [viewing, setViewing] = (0, import_react3.useState)(null);
    return (0, import_jsx_runtime4.jsxs)("div", { ...boxProps("files", props), children: [
      (0, import_jsx_runtime4.jsxs)("span", { className: "wps-form-field__label", id: id + "-label", children: [
        label,
        (0, import_jsx_runtime4.jsx)(Mark, { mark })
      ] }),
      (0, import_jsx_runtime4.jsxs)("div", { className: "wps-form-field__drop", ...dropping, children: [
        (0, import_jsx_runtime4.jsx)(Icon, { name: "upload", size: 22, className: "wps-form-field__drop-icon" }),
        (0, import_jsx_runtime4.jsxs)("span", { className: "wps-form-field__drop-text", children: [
          (0, import_jsx_runtime4.jsxs)("span", { children: [
            (0, import_jsx_runtime4.jsx)("label", { className: "wps-form-field__choose", htmlFor: id, children: _x2("Choose files", "Form field of files", "bp-better-messages") }),
            " " + _x2("or drop them here", "Form field of files: after Choose files", "bp-better-messages")
          ] }),
          (0, import_jsx_runtime4.jsx)(Hint, { id, help, error })
        ] }),
        (0, import_jsx_runtime4.jsx)(
          "input",
          {
            type: "file",
            id,
            className: "wps-attachments-input wps-form-field__file",
            name,
            multiple: !single,
            accept,
            "aria-labelledby": id + "-label",
            required: required && files.staged.length === 0 ? true : void 0,
            ...aria(props),
            onChange: (e) => {
              var _a2;
              const picked = Array.from((_a2 = e.currentTarget.files) != null ? _a2 : []);
              e.currentTarget.value = "";
              if (picked.length) files.add(picked);
            }
          }
        ),
        dragging && (0, import_jsx_runtime4.jsx)(DropStrip, { over: true })
      ] }),
      (0, import_jsx_runtime4.jsx)(StagedFiles, { staged: files.staged, onRemove: files.remove, onOpen: (images, index) => setViewing({ images, index }) }),
      viewing && (0, import_jsx_runtime4.jsx)(ImageViewer, { images: viewing.images, index: viewing.index, onClose: () => setViewing(null) })
    ] });
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/inc/form-languages.ts
  var addFormLanguages = () => {
  };

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/components/forms/i18n.ts
  addFormLanguages();

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/components/forms/countries.ts
  var COUNTRY_CODES = "AD AE AF AG AI AL AM AO AQ AR AS AT AU AW AX AZ BA BB BD BE BF BG BH BI BJ BL BM BN BO BQ BR BS BT BV BW BY BZ CA CC CD CF CG CH CI CK CL CM CN CO CR CU CV CW CX CY CZ DE DJ DK DM DO DZ EC EE EG EH ER ES ET FI FJ FK FM FO FR GA GB GD GE GF GG GH GI GL GM GN GP GQ GR GS GT GU GW GY HK HM HN HR HT HU ID IE IL IM IN IO IQ IR IS IT JE JM JO JP KE KG KH KI KM KN KP KR KW KY KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MF MG MH MK ML MM MN MO MP MQ MR MS MT MU MV MW MX MY MZ NA NC NE NF NG NI NL NO NP NR NU NZ OM PA PE PF PG PH PK PL PM PN PR PS PT PW PY QA RE RO RS RU RW SA SB SC SD SE SG SH SI SJ SK SL SM SN SO SR SS ST SV SX SY SZ TC TD TF TG TH TJ TK TL TM TN TO TR TT TV TW TZ UA UG UM US UY UZ VA VC VE VG VI VN VU WF WS XK YE YT ZA ZM ZW".split(" ");
  function pageLanguage() {
    if (typeof document !== "undefined" && document.documentElement.lang) return document.documentElement.lang;
    if (typeof navigator !== "undefined" && navigator.language) return navigator.language;
    return "en";
  }
  function countryOptions(language = pageLanguage()) {
    let names = null;
    try {
      names = new Intl.DisplayNames([language, "en"], { type: "region" });
    } catch {
      names = null;
    }
    const list = COUNTRY_CODES.map((code) => {
      var _a2;
      return { value: code, label: (_a2 = names == null ? void 0 : names.of(code)) != null ? _a2 : code };
    });
    let collator = null;
    try {
      collator = new Intl.Collator(language);
    } catch {
      collator = null;
    }
    return list.sort((a, b) => collator ? collator.compare(a.label, b.label) : a.label < b.label ? -1 : 1);
  }
  var POSTCODE_BEFORE_CITY = { rows: [["line"], ["postcode", "city"]], region: null, postcode: "postcode" };
  var ADDRESS_LAYOUTS = {
    US: { rows: [["line"], ["city", "region", "postcode"]], region: "state", postcode: "zip" },
    CA: { rows: [["line"], ["city", "region", "postcode"]], region: "province", postcode: "postal" },
    AU: { rows: [["line"], ["city", "region", "postcode"]], region: "state", postcode: "postcode" },
    GB: { rows: [["line"], ["city"], ["postcode"]], region: null, postcode: "postcode" },
    IE: { rows: [["line"], ["city", "region"], ["postcode"]], region: "county", postcode: "postcode" },
    IT: { rows: [["line"], ["postcode", "city", "region"]], region: "province", postcode: "postcode" },
    ES: { rows: [["line"], ["postcode", "city"], ["region"]], region: "province", postcode: "postcode" },
    DE: POSTCODE_BEFORE_CITY,
    AT: POSTCODE_BEFORE_CITY,
    CH: POSTCODE_BEFORE_CITY,
    FR: POSTCODE_BEFORE_CITY,
    BE: POSTCODE_BEFORE_CITY,
    NL: POSTCODE_BEFORE_CITY,
    PL: POSTCODE_BEFORE_CITY,
    PT: POSTCODE_BEFORE_CITY,
    HR: POSTCODE_BEFORE_CITY,
    DK: POSTCODE_BEFORE_CITY,
    SE: POSTCODE_BEFORE_CITY,
    NO: POSTCODE_BEFORE_CITY,
    FI: POSTCODE_BEFORE_CITY,
    CZ: POSTCODE_BEFORE_CITY,
    IL: POSTCODE_BEFORE_CITY
  };
  var GENERAL_ADDRESS = { rows: [["line"], ["city", "region"], ["postcode"]], region: "region", postcode: "postcode" };
  var addressLayout = (country) => Object.prototype.hasOwnProperty.call(ADDRESS_LAYOUTS, country) ? ADDRESS_LAYOUTS[country] : GENERAL_ADDRESS;

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/components/forms/fields.tsx
  var import_jsx_runtime5 = __toESM(require_jsx_runtime(), 1);
  var hintId2 = (id) => id + "-hint";
  function Mark2({ mark }) {
    if (mark === "required") return (0, import_jsx_runtime5.jsx)("span", { className: "wps-form-field__mark", "aria-hidden": "true", children: " *" });
    if (mark === "optional") return (0, import_jsx_runtime5.jsxs)("span", { className: "wps-form-field__optional", children: [
      " ",
      _x2("(optional)", "Form field", "bp-better-messages")
    ] });
    return null;
  }
  function Hint2({ id, help, error }) {
    const shown2 = error || help;
    if (!shown2) return null;
    return (0, import_jsx_runtime5.jsx)("span", { id: hintId2(id), className: "wps-form-field__hint" + (error ? " is-error" : ""), children: shown2 });
  }
  function boxProps2(kind, base) {
    var _a2;
    const data = {};
    for (const [key, value] of Object.entries((_a2 = base.data) != null ? _a2 : {})) if (value !== void 0) data["data-" + key] = value;
    return {
      className: "wps-form-field" + (base.invalid || base.error ? " is-invalid" : "") + (base.className ? " " + base.className : ""),
      "data-kind": kind,
      ...data
    };
  }
  var described = (base, ...more) => {
    const ids = [base.help || base.error ? hintId2(base.id) : "", ...more].filter(Boolean).join(" ");
    return ids || void 0;
  };
  var invalid = (base) => base.invalid || base.error ? true : void 0;
  function EmailField(props) {
    return (0, import_jsx_runtime5.jsx)(TextField, { autoComplete: "email", inputMode: "email", ...props, type: "email", kind: "email" });
  }
  function PhoneField(props) {
    return (0, import_jsx_runtime5.jsx)(TextField, { autoComplete: "tel", inputMode: "tel", ...props, type: "tel", kind: "phone" });
  }
  function UrlField(props) {
    return (0, import_jsx_runtime5.jsx)(TextField, { autoComplete: "url", inputMode: "url", ...props, type: "url", kind: "website" });
  }
  function NumberField({ min, max, step = "any", inputProps, ...props }) {
    return (0, import_jsx_runtime5.jsx)(
      TextField,
      {
        inputMode: "decimal",
        ...props,
        type: "number",
        kind: "number",
        inputProps: { ...inputProps, min: min != null ? min : void 0, max: max != null ? max : void 0, step }
      }
    );
  }
  function DateField({ min, max, inputProps, ...props }) {
    return (0, import_jsx_runtime5.jsx)(TextField, { ...props, type: "date", kind: "date", inputProps: { ...inputProps, min, max } });
  }
  function TimeField({ min, max, inputProps, ...props }) {
    return (0, import_jsx_runtime5.jsx)(TextField, { ...props, type: "time", kind: "time", inputProps: { ...inputProps, min, max } });
  }
  var optionOf2 = (option) => typeof option === "string" ? { value: option, label: option } : option;
  function DropdownField(props) {
    const { id, label, help, error, required, mark, name, options, value, onChange, placeholder, autoComplete, kind = "dropdown", children } = props;
    return (0, import_jsx_runtime5.jsxs)("div", { ...boxProps2(kind, props), children: [
      (0, import_jsx_runtime5.jsxs)("label", { className: "wps-form-field__label", htmlFor: id, children: [
        label,
        (0, import_jsx_runtime5.jsx)(Mark2, { mark })
      ] }),
      (0, import_jsx_runtime5.jsxs)(
        "select",
        {
          id,
          className: "wps-form-field__control wps-form-field__select",
          name,
          value: value != null ? value : "",
          autoComplete,
          onChange: onChange ? (e) => onChange(e.currentTarget.value) : void 0,
          required: required || void 0,
          "aria-describedby": described(props),
          "aria-invalid": invalid(props),
          children: [
            (0, import_jsx_runtime5.jsx)("option", { value: "", children: placeholder || _x2("Choose one", "Form field: the first line of a dropdown", "bp-better-messages") }),
            options.map(optionOf2).map((option) => (0, import_jsx_runtime5.jsx)("option", { value: option.value, children: typeof option.label === "string" ? option.label : option.value }, option.value))
          ]
        }
      ),
      children,
      (0, import_jsx_runtime5.jsx)(Hint2, { id, help, error })
    ] });
  }
  var otherOption = () => ({ value: OTHER, label: _x2("Other", "Form field: the answer Other of a choice, with a line to type", "bp-better-messages") });
  function OtherLine({ id, name, value, onChange }) {
    return (0, import_jsx_runtime5.jsx)(
      "input",
      {
        type: "text",
        id: id + "-other",
        className: "wps-form-field__control wps-form-field__other",
        name,
        value,
        maxLength: LIMITS.other,
        onChange: (e) => onChange(e.currentTarget.value),
        "aria-label": _x2("Other, in your words", "Form field: the line of the answer Other", "bp-better-messages"),
        placeholder: _x2("Your answer", "Form field: the line of the answer Other, before anything is typed", "bp-better-messages")
      }
    );
  }
  function OneOfField({ shown: shown2 = "buttons", other = false, otherName, ...props }) {
    var _a2;
    const values = props.options.map((option) => optionOf2(option).value);
    const given = (_a2 = props.value) != null ? _a2 : "";
    const typed = other && given !== "" && given !== OTHER && !values.includes(given) ? given : "";
    const [open, setOpen] = (0, import_react4.useState)(false);
    const on = other && (open && !values.includes(given) || typed !== "" || given === OTHER);
    if (!other) {
      if (shown2 === "dropdown") return (0, import_jsx_runtime5.jsx)(DropdownField, { ...props });
      const { placeholder: _placeholder2, autoComplete: _autoComplete2, kind: kind2 = "one", ...rest2 } = props;
      return (0, import_jsx_runtime5.jsx)(ChoiceField, { ...rest2, kind: kind2, look: shown2 === "list" ? "rows" : "pills" });
    }
    const pick = (value2) => {
      var _a3;
      setOpen(value2 === OTHER);
      (_a3 = props.onChange) == null ? void 0 : _a3.call(props, value2 === OTHER ? typed : value2);
    };
    const line = (0, import_jsx_runtime5.jsx)(OtherLine, { id: props.id, name: otherName, value: typed, onChange: (text) => {
      var _a3;
      setOpen(true);
      (_a3 = props.onChange) == null ? void 0 : _a3.call(props, text);
    } });
    const options = [...props.options, otherOption()];
    const value = on ? OTHER : props.value;
    if (shown2 === "dropdown") return (0, import_jsx_runtime5.jsx)(DropdownField, { ...props, options, value, onChange: pick, children: line });
    const { placeholder: _placeholder, autoComplete: _autoComplete, kind = "one", ...rest } = props;
    return (0, import_jsx_runtime5.jsx)(ChoiceField, { ...rest, options, value, onChange: pick, kind, look: shown2 === "list" ? "rows" : "pills", children: line });
  }
  function ChecksField({ other = false, otherName, ...props }) {
    var _a2, _b;
    const values = props.options.map((option) => optionOf2(option).value);
    const list = (_a2 = props.value) != null ? _a2 : [];
    const typed = other ? (_b = list.find((one) => one !== OTHER && !values.includes(one))) != null ? _b : "" : "";
    const [open, setOpen] = (0, import_react4.useState)(false);
    if (!other) return (0, import_jsx_runtime5.jsx)(CheckboxesField, { ...props });
    const on = open || typed !== "" || list.includes(OTHER);
    const picked = list.filter((one) => values.includes(one));
    const change = (next) => {
      var _a3;
      const ticked = next.includes(OTHER);
      setOpen(ticked);
      (_a3 = props.onChange) == null ? void 0 : _a3.call(props, [...next.filter((one) => values.includes(one)), ...ticked && typed ? [typed] : []]);
    };
    const words3 = (text) => {
      var _a3;
      setOpen(true);
      (_a3 = props.onChange) == null ? void 0 : _a3.call(props, [...picked, ...text ? [text] : []]);
    };
    return (0, import_jsx_runtime5.jsx)(CheckboxesField, { ...props, options: [...props.options, otherOption()], value: on ? [...picked, OTHER] : picked, onChange: change, children: (0, import_jsx_runtime5.jsx)(OtherLine, { id: props.id, name: otherName, value: typed, onChange: words3 }) });
  }
  function ManyOfField(props) {
    var _a2;
    const { id, label, help, error, mark, name, options, value = [], onChange } = props;
    const all = (0, import_react4.useMemo)(() => options.map(optionOf2), [options]);
    const [query, setQuery] = (0, import_react4.useState)("");
    const searched = (_a2 = props.search) != null ? _a2 : all.length >= 8;
    const words3 = query.trim().toLowerCase();
    const matches = (option) => !words3 || String(typeof option.label === "string" ? option.label : option.value).toLowerCase().includes(words3);
    const found = all.filter(matches).length;
    const flip = (option, on) => onChange == null ? void 0 : onChange(on ? [...value.filter((one) => one !== option), option] : value.filter((one) => one !== option));
    return (0, import_jsx_runtime5.jsxs)("fieldset", { ...boxProps2("many", props), "aria-describedby": described(props, id + "-count"), children: [
      (0, import_jsx_runtime5.jsxs)("legend", { className: "wps-form-field__label", children: [
        label,
        (0, import_jsx_runtime5.jsx)(Mark2, { mark })
      ] }),
      searched && (0, import_jsx_runtime5.jsx)(
        "input",
        {
          type: "search",
          id: id + "-search",
          className: "wps-form-field__control wps-form-field__search",
          value: query,
          placeholder: _x2("Search the answers", "Form field of many answers", "bp-better-messages"),
          "aria-label": _x2("Search the answers", "Form field of many answers", "bp-better-messages"),
          "aria-controls": id + "-list",
          onChange: (e) => setQuery(e.currentTarget.value)
        }
      ),
      (0, import_jsx_runtime5.jsxs)("div", { className: "wps-form-field__checks wps-form-field__many", id: id + "-list", children: [
        all.map((option, i) => (0, import_jsx_runtime5.jsxs)("label", { className: "wps-form-field__check", hidden: !matches(option) || void 0, children: [
          (0, import_jsx_runtime5.jsx)(
            "input",
            {
              type: "checkbox",
              className: "wps-form-field__input",
              id: id + "-" + i,
              name: (name != null ? name : id) + "[]",
              value: option.value,
              checked: value.includes(option.value),
              onChange: (e) => flip(option.value, e.currentTarget.checked),
              "aria-invalid": invalid(props)
            }
          ),
          (0, import_jsx_runtime5.jsx)("span", { className: "wps-form-field__box", "aria-hidden": "true", children: (0, import_jsx_runtime5.jsx)("svg", { viewBox: "0 0 24 24", width: "12", height: "12", fill: "none", stroke: "currentColor", strokeWidth: "3.5", strokeLinecap: "round", strokeLinejoin: "round", children: (0, import_jsx_runtime5.jsx)("path", { d: "M20 6 9 17l-5-5" }) }) }),
          (0, import_jsx_runtime5.jsx)("span", { className: "wps-form-field__check-text", children: option.label })
        ] }, option.value)),
        found === 0 && (0, import_jsx_runtime5.jsx)("span", { className: "wps-form-field__none", children: _x2("No answers match", "Form field of many answers: the search found none", "bp-better-messages") })
      ] }),
      (0, import_jsx_runtime5.jsx)("span", { className: "wps-form-field__count", id: id + "-count", "aria-live": "polite", children: sprintf(_nx2("%d chosen", "%d chosen", value.length, "Form field of many answers: how many are ticked", "bp-better-messages"), value.length) }),
      (0, import_jsx_runtime5.jsx)(Hint2, { id, help, error })
    ] });
  }
  function NameField(props) {
    const { id, label, help, error, required, mark, name, parts = 1, value, onChange, placeholder } = props;
    if (parts !== 2) {
      const { parts: _parts, value: _value, onChange: _onChange, ...base } = props;
      return (0, import_jsx_runtime5.jsx)(
        TextField,
        {
          ...base,
          kind: "name",
          type: "text",
          autoComplete: "name",
          value: typeof value === "string" ? value : [value == null ? void 0 : value.first, value == null ? void 0 : value.last].filter(Boolean).join(" "),
          onChange: onChange ? (text) => onChange(text) : void 0,
          placeholder
        }
      );
    }
    const both = typeof value === "object" && value ? value : {};
    const part = (key, words3, autoComplete) => {
      var _a2;
      return (0, import_jsx_runtime5.jsxs)("label", { className: "wps-form-field__sub", htmlFor: `${id}-${key}`, children: [
        (0, import_jsx_runtime5.jsx)("span", { className: "wps-form-field__sub-label", children: words3 }),
        (0, import_jsx_runtime5.jsx)(
          "input",
          {
            id: `${id}-${key}`,
            className: "wps-form-field__control",
            name: `${name != null ? name : id}[${key}]`,
            autoComplete,
            value: (_a2 = both[key]) != null ? _a2 : "",
            required: required || void 0,
            "aria-describedby": described(props),
            "aria-invalid": invalid(props),
            onChange: onChange ? (e) => onChange({ ...both, [key]: e.currentTarget.value }) : void 0
          }
        )
      ] });
    };
    return (0, import_jsx_runtime5.jsxs)("fieldset", { ...boxProps2("name", props), children: [
      (0, import_jsx_runtime5.jsxs)("legend", { className: "wps-form-field__label", children: [
        label,
        (0, import_jsx_runtime5.jsx)(Mark2, { mark })
      ] }),
      (0, import_jsx_runtime5.jsxs)("div", { className: "wps-form-field__row", children: [
        part("first", _x2("First name", "Form field of a name", "bp-better-messages"), "given-name"),
        part("last", _x2("Last name", "Form field of a name", "bp-better-messages"), "family-name")
      ] }),
      (0, import_jsx_runtime5.jsx)(Hint2, { id, help, error })
    ] });
  }
  function CountryField({ language, ...props }) {
    const options = (0, import_react4.useMemo)(() => countryOptions(language != null ? language : pageLanguage()), [language]);
    return (0, import_jsx_runtime5.jsx)(
      DropdownField,
      {
        ...props,
        options,
        autoComplete: "country",
        kind: "country",
        placeholder: _x2("Choose a country", "Form field of a country", "bp-better-messages")
      }
    );
  }
  function AddressField(props) {
    const { id, label, help, error, required, mark, name, value = {}, onChange, country: fallback = "", language } = props;
    const country = value.country || fallback;
    const layout = addressLayout(country);
    const options = (0, import_react4.useMemo)(() => countryOptions(language != null ? language : pageLanguage()), [language]);
    const words3 = {
      line: _x2("Street and number", "Form field of an address", "bp-better-messages"),
      city: _x2("City", "Form field of an address", "bp-better-messages"),
      postcode: layout.postcode === "zip" ? _x2("ZIP code", "Form field of an address", "bp-better-messages") : layout.postcode === "postal" ? _x2("Postal code", "Form field of an address", "bp-better-messages") : _x2("Postcode", "Form field of an address", "bp-better-messages"),
      region: layout.region === "state" ? _x2("State", "Form field of an address", "bp-better-messages") : layout.region === "province" ? _x2("Province", "Form field of an address", "bp-better-messages") : layout.region === "county" ? _x2("County", "Form field of an address", "bp-better-messages") : _x2("Region", "Form field of an address", "bp-better-messages")
    };
    const AUTO = { line: "street-address", city: "address-level2", postcode: "postal-code", region: "address-level1", country: "country" };
    const set = (key, text) => onChange == null ? void 0 : onChange({ ...value, country, [key]: text });
    const needed = (key) => required && (key === "line" || key === "city");
    return (0, import_jsx_runtime5.jsxs)("fieldset", { ...boxProps2("address", props), children: [
      (0, import_jsx_runtime5.jsxs)("legend", { className: "wps-form-field__label", children: [
        label,
        (0, import_jsx_runtime5.jsx)(Mark2, { mark })
      ] }),
      layout.rows.map((row, r) => (0, import_jsx_runtime5.jsx)("div", { className: "wps-form-field__row", "data-parts": row.length, children: row.map((key) => {
        var _a2;
        return (0, import_jsx_runtime5.jsxs)("label", { className: "wps-form-field__sub", htmlFor: `${id}-${key}`, "data-part": key, children: [
          (0, import_jsx_runtime5.jsx)("span", { className: "wps-form-field__sub-label", children: words3[key] }),
          (0, import_jsx_runtime5.jsx)(
            "input",
            {
              id: `${id}-${key}`,
              className: "wps-form-field__control",
              name: `${name != null ? name : id}[${key}]`,
              autoComplete: AUTO[key],
              value: (_a2 = value[key]) != null ? _a2 : "",
              required: needed(key) || void 0,
              "aria-describedby": described(props),
              "aria-invalid": invalid(props),
              onChange: (e) => set(key, e.currentTarget.value)
            }
          )
        ] }, key);
      }) }, r)),
      (0, import_jsx_runtime5.jsxs)("label", { className: "wps-form-field__sub", htmlFor: `${id}-country`, "data-part": "country", children: [
        (0, import_jsx_runtime5.jsx)("span", { className: "wps-form-field__sub-label", children: _x2("Country", "Form field of an address", "bp-better-messages") }),
        (0, import_jsx_runtime5.jsxs)(
          "select",
          {
            id: `${id}-country`,
            className: "wps-form-field__control wps-form-field__select",
            name: `${name != null ? name : id}[country]`,
            autoComplete: AUTO.country,
            value: country,
            required: required || void 0,
            "aria-describedby": described(props),
            "aria-invalid": invalid(props),
            onChange: (e) => set("country", e.currentTarget.value),
            children: [
              (0, import_jsx_runtime5.jsx)("option", { value: "", children: _x2("Choose a country", "Form field of a country", "bp-better-messages") }),
              options.map((option) => (0, import_jsx_runtime5.jsx)("option", { value: option.value, children: option.label }, option.value))
            ]
          }
        )
      ] }),
      (0, import_jsx_runtime5.jsx)(Hint2, { id, help, error })
    ] });
  }
  var STAR = "m12 2 3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z";
  function RatingField(props) {
    var _a2;
    const { id, label, help, error, required, mark, name, value, onChange } = props;
    const most = Math.max(1, Math.min(10, Math.trunc((_a2 = props.most) != null ? _a2 : 5)));
    return (0, import_jsx_runtime5.jsxs)("fieldset", { ...boxProps2("rating", props), "aria-describedby": described(props), children: [
      (0, import_jsx_runtime5.jsxs)("legend", { className: "wps-form-field__label", children: [
        label,
        (0, import_jsx_runtime5.jsx)(Mark2, { mark })
      ] }),
      (0, import_jsx_runtime5.jsx)("div", { className: "wps-form-field__stars", children: Array.from({ length: most }, (_, i) => i + 1).map((n) => (0, import_jsx_runtime5.jsxs)("label", { className: "wps-form-field__star" + (value && n <= value ? " is-on" : ""), children: [
        (0, import_jsx_runtime5.jsx)(
          "input",
          {
            type: "radio",
            className: "wps-form-field__input",
            id: `${id}-${n}`,
            name: name != null ? name : id,
            value: n,
            checked: value === n,
            required: required || void 0,
            "aria-invalid": invalid(props),
            onChange: () => onChange == null ? void 0 : onChange(n),
            "aria-label": sprintf(_nx2("%1$d star of %2$d", "%1$d stars of %2$d", n, "Form field of a rating", "bp-better-messages"), n, most)
          }
        ),
        (0, import_jsx_runtime5.jsx)("svg", { viewBox: "0 0 24 24", width: "28", height: "28", "aria-hidden": "true", children: (0, import_jsx_runtime5.jsx)("path", { d: STAR }) })
      ] }, n)) }),
      (0, import_jsx_runtime5.jsx)(Hint2, { id, help, error })
    ] });
  }
  function ScaleField(props) {
    var _a2, _b, _c, _d;
    const { id, label, help, error, required, mark, name, value, onChange, ends = [] } = props;
    const from = Math.trunc((_a2 = props.from) != null ? _a2 : 0), to = Math.max(from + 1, Math.trunc((_b = props.to) != null ? _b : 10));
    const numbers = Array.from({ length: Math.min(21, to - from + 1) }, (_, i) => from + i);
    const [low, high] = [(_c = ends[0]) != null ? _c : "", (_d = ends[1]) != null ? _d : ""];
    return (0, import_jsx_runtime5.jsxs)("fieldset", { ...boxProps2("scale", props), "aria-describedby": described(props), children: [
      (0, import_jsx_runtime5.jsxs)("legend", { className: "wps-form-field__label", children: [
        label,
        (0, import_jsx_runtime5.jsx)(Mark2, { mark })
      ] }),
      (0, import_jsx_runtime5.jsx)("div", { className: "wps-form-field__scale", style: { "--wps-form-scale-count": numbers.length }, children: numbers.map((n, i) => (0, import_jsx_runtime5.jsxs)("label", { className: "wps-form-field__step", children: [
        (0, import_jsx_runtime5.jsx)(
          "input",
          {
            type: "radio",
            className: "wps-form-field__input",
            id: `${id}-${n}`,
            name: name != null ? name : id,
            value: n,
            checked: value === n,
            required: required || void 0,
            "aria-invalid": invalid(props),
            onChange: () => onChange == null ? void 0 : onChange(n),
            "aria-label": i === 0 && low ? `${n}, ${low}` : i === numbers.length - 1 && high ? `${n}, ${high}` : void 0
          }
        ),
        (0, import_jsx_runtime5.jsx)("span", { className: "wps-form-field__step-text", "aria-hidden": i === 0 && low || i === numbers.length - 1 && high ? true : void 0, children: n })
      ] }, n)) }),
      (low || high) && (0, import_jsx_runtime5.jsxs)("div", { className: "wps-form-field__ends", "aria-hidden": "true", children: [
        (0, import_jsx_runtime5.jsx)("span", { children: low }),
        (0, import_jsx_runtime5.jsx)("span", { children: high })
      ] }),
      (0, import_jsx_runtime5.jsx)(Hint2, { id, help, error })
    ] });
  }
  function Heading({ id, level = 2, children, className }) {
    const Tag = "h" + Math.max(2, Math.min(4, Math.trunc(level)));
    return (0, import_jsx_runtime5.jsx)(Tag, { id, className: "wps-form-heading" + (className ? " " + className : ""), children });
  }
  function TextBlock({ id, text, className }) {
    const paragraphs = text.split(/\n\s*\n/).map((one) => one.trim()).filter(Boolean);
    return (0, import_jsx_runtime5.jsx)("div", { id, className: "wps-form-text" + (className ? " " + className : ""), children: paragraphs.map((one, i) => (0, import_jsx_runtime5.jsx)("p", { children: one }, i)) });
  }
  function Divider({ className }) {
    return (0, import_jsx_runtime5.jsx)("hr", { className: "wps-form-divider" + (className ? " " + className : "") });
  }
  function HiddenField({ id, name, value }) {
    return (0, import_jsx_runtime5.jsx)("input", { type: "hidden", id, name: name != null ? name : id, value: value != null ? value : "", "data-kind": "hidden" });
  }

  // ── ../kit-pin-c17b8c0c/packages/@wordplus/realtime-ui/src/components/forms/view.tsx
  var import_react5 = __toESM(require_compat(), 1);
  var import_jsx_runtime6 = __toESM(require_jsx_runtime(), 1);
  var PICKED = ["one", "dropdown", "checkboxes", "many", "rating", "scale", "country"];
  function errorText(field, error) {
    var _a2, _b, _c, _d, _e, _f, _g, _h;
    const own2 = (_b = (_a2 = field.checks) == null ? void 0 : _a2.message) == null ? void 0 : _b.trim();
    if (own2 && error !== "required") return own2;
    const min = (_d = (_c = field.checks) == null ? void 0 : _c.min) != null ? _d : 0, max = (_f = (_e = field.checks) == null ? void 0 : _e.max) != null ? _f : 0;
    switch (error) {
      case "required":
        if (field.kind === "consent") return _x2("Agree to send", "Form error: a box to agree to, not ticked", "bp-better-messages");
        if (field.kind === "files") return _x2("Add a file", "Form error: a field of files, none added", "bp-better-messages");
        if (PICKED.includes(field.kind)) return _x2("Choose an answer", "Form error: a choice, none picked", "bp-better-messages");
        return _x2("Fill this in", "Form error: a field left empty", "bp-better-messages");
      case "too_short":
        return sprintf(_nx2("Write at least %d character", "Write at least %d characters", min, "Form error", "bp-better-messages"), min);
      case "too_long":
        return sprintf(_nx2("Write at most %d character", "Write at most %d characters", max, "Form error", "bp-better-messages"), max);
      case "too_low":
        return sprintf(_x2("The lowest is %s", "Form error: a number under the lowest", "bp-better-messages"), String(min));
      case "too_high":
        return sprintf(_x2("The highest is %s", "Form error: a number over the highest", "bp-better-messages"), String(max));
      case "too_few":
        return sprintf(_nx2("Choose at least %d answer", "Choose at least %d answers", min, "Form error", "bp-better-messages"), min);
      case "too_many":
        return sprintf(_nx2("Choose at most %d answer", "Choose at most %d answers", max, "Form error", "bp-better-messages"), max);
      case "letters":
        return _x2("Use letters only", "Form error", "bp-better-messages");
      case "digits":
        return _x2("Use numbers only", "Form error", "bp-better-messages");
      case "postcode":
        return _x2("Check the postcode", "Form error", "bp-better-messages");
      case "pattern":
        return _x2("Check how this is written", "Form error: an answer not in the shape asked", "bp-better-messages");
      case "email":
        return _x2("Check the address, it does not look like an email", "Form error", "bp-better-messages");
      case "phone":
        return _x2("Check the number, with its country code if it is not local", "Form error", "bp-better-messages");
      case "website":
        return _x2("Check the address of the website", "Form error", "bp-better-messages");
      case "number":
        return _x2("Write a number", "Form error", "bp-better-messages");
      case "date":
        return _x2("Choose a day", "Form error", "bp-better-messages");
      case "time":
        return _x2("Choose a time", "Form error", "bp-better-messages");
      case "option":
        return _x2("Choose one of the answers", "Form error", "bp-better-messages");
      case "country":
        return _x2("Choose a country", "Form field of a country", "bp-better-messages");
      case "rating":
        return _x2("Choose a rating", "Form error", "bp-better-messages");
      case "scale":
        return _x2("Choose a number on the scale", "Form error", "bp-better-messages");
      case "files":
        return _x2("A file did not go up, add it again", "Form error", "bp-better-messages");
      case "files_most": {
        const most = (_h = (_g = field.checks) == null ? void 0 : _g.most) != null ? _h : 5;
        return sprintf(_nx2("Add at most %d file", "Add at most %d files", most, "Form error", "bp-better-messages"), most);
      }
      default:
        return _x2("Check this answer", "Form error: any other", "bp-better-messages");
    }
  }
  function Steps({ names, at, bar = false, next = true }) {
    var _a2;
    const of = names.length;
    const name = (_a2 = names[at]) != null ? _a2 : "";
    const step = sprintf(_x2("Step %1$d of %2$d", "Form steps", "bp-better-messages"), at + 1, of);
    return (0, import_jsx_runtime6.jsxs)("div", { className: "wps-form-steps" + (bar ? " is-bar" : ""), children: [
      (0, import_jsx_runtime6.jsx)("div", { className: "wps-form-steps__bars", "aria-hidden": "true", children: names.map((_, i) => (0, import_jsx_runtime6.jsx)("i", { className: i < at ? "is-done" : i === at ? "is-on" : void 0 }, i)) }),
      (0, import_jsx_runtime6.jsxs)("div", { className: "wps-form-steps__words", children: [
        (0, import_jsx_runtime6.jsxs)("span", { className: "wps-form-steps__here", "aria-live": "polite", children: [
          step,
          name ? (0, import_jsx_runtime6.jsxs)(import_jsx_runtime6.Fragment, { children: [
            ", ",
            (0, import_jsx_runtime6.jsx)("b", { children: name })
          ] }) : null
        ] }),
        next && (0, import_jsx_runtime6.jsx)("span", { className: "wps-form-steps__next", children: at + 1 < of ? names[at + 1] ? sprintf(_x2("Next: %s", "Form steps: the name of the next page", "bp-better-messages"), names[at + 1]) : null : _x2("Last step", "Form steps", "bp-better-messages") })
      ] })
    ] });
  }
  var FormErrors = (0, import_react5.forwardRef)(function FormErrors2({ errors }, ref) {
    if (errors.length === 0) return null;
    const go = (event, id) => {
      var _a2;
      const target = typeof document !== "undefined" ? document.getElementById(id) : null;
      if (!target) return;
      event.preventDefault();
      target.focus();
      (_a2 = target.scrollIntoView) == null ? void 0 : _a2.call(target, { block: "center" });
    };
    return (0, import_jsx_runtime6.jsxs)("div", { ref, className: "wps-form-errors", role: "alert", tabIndex: -1, children: [
      (0, import_jsx_runtime6.jsx)("strong", { className: "wps-form-errors__title", children: sprintf(_nx2("%d answer needs a look before sending", "%d answers need a look before sending", errors.length, "Form errors: their summary", "bp-better-messages"), errors.length) }),
      (0, import_jsx_runtime6.jsx)("ul", { className: "wps-form-errors__list", children: errors.map((one) => (0, import_jsx_runtime6.jsx)("li", { children: (0, import_jsx_runtime6.jsx)("a", { href: "#" + one.id, onClick: (e) => go(e, one.id), children: one.label ? `${one.label}: ${one.message}` : one.message }) }, one.id)) })
    ] });
  });
  var KEPT_FOR = 7 * 24 * 3600 * 1e3;
  var storageOf = () => {
    try {
      return typeof window !== "undefined" ? window.localStorage : null;
    } catch {
      return null;
    }
  };
  function readKept(key) {
    var _a2, _b;
    if (!key) return null;
    try {
      const raw = (_a2 = storageOf()) == null ? void 0 : _a2.getItem(key);
      if (!raw) return null;
      const kept = JSON.parse(raw);
      if (typeof kept.at !== "number" || Date.now() - kept.at > KEPT_FOR || typeof kept.answers !== "object" || !kept.answers) {
        (_b = storageOf()) == null ? void 0 : _b.removeItem(key);
        return null;
      }
      const back = Array.isArray(kept.back) ? kept.back.filter((one) => typeof one === "string") : [];
      return { answers: kept.answers, page: typeof kept.page === "string" ? kept.page : null, back };
    } catch {
      return null;
    }
  }
  function keep(key, answers, page, back) {
    var _a2;
    if (!key) return;
    try {
      (_a2 = storageOf()) == null ? void 0 : _a2.setItem(key, JSON.stringify({ at: Date.now(), answers, page, back }));
    } catch {
    }
  }
  function forget(key) {
    var _a2;
    if (!key) return;
    try {
      (_a2 = storageOf()) == null ? void 0 : _a2.removeItem(key);
    } catch {
    }
  }
  function controlId(field, base) {
    var _a2, _b, _c;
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
        return ((_b = (_a2 = field.options) == null ? void 0 : _a2.length) != null ? _b : 0) >= 8 ? base + "-search" : base + "-0";
      case "rating":
        return base + "-1";
      case "scale":
        return `${base}-${Math.trunc((_c = field.from) != null ? _c : 0)}`;
      default:
        return base;
    }
  }
  function FilesKeeper({ field, uploader, onState, onFiles }) {
    var _a2, _b, _c, _d;
    const files = useStagedFiles(uploader, { maxFiles: (_b = (_a2 = field.checks) == null ? void 0 : _a2.most) != null ? _b : 5, maxFileSize: ((_d = (_c = field.checks) == null ? void 0 : _c.size) != null ? _d : 10) * 1024 * 1024 });
    const ids = files.staged.filter((one) => one.status === "done" && one.file).map((one) => one.file.id).join("\n");
    const told = (0, import_react5.useRef)({ onState, onFiles, files });
    told.current = { onState, onFiles, files };
    (0, import_react5.useEffect)(() => {
      told.current.onState(told.current.files);
    }, [files.staged, files.uploading, files.can]);
    const first = (0, import_react5.useRef)(true);
    (0, import_react5.useEffect)(() => {
      if (first.current) {
        first.current = false;
        if (!ids) return;
      }
      told.current.onFiles(ids ? ids.split("\n") : []);
    }, [ids]);
    return null;
  }
  var acceptOf = (field) => {
    var _a2, _b;
    return ((_b = (_a2 = field.checks) == null ? void 0 : _a2.types) != null ? _b : []).map((type) => type.startsWith(".") || type.includes("/") ? type : "." + type).join(",") || void 0;
  };
  var NO_FILES = { can: false, uploader: void 0, staged: [], add: () => {
  }, remove: () => {
  }, ready: () => [], sent: () => {
  }, uploading: false };
  function FormView(props) {
    var _a2, _b, _c, _d, _e, _f, _g, _h, _i, _j, _k, _l, _m;
    const { form, initial, onChange, onSubmit, uploader, renderField, consentText, builder, language, className } = props;
    const key = (_a2 = form.key) != null ? _a2 : "form";
    const prefix = (_b = props.idPrefix) != null ? _b : `wps-form-${key}-`;
    const namePrefix = (_c = props.namePrefix) != null ? _c : "wplus_form";
    const storageKey = builder || ((_d = form.steps) == null ? void 0 : _d.keep) === false ? null : props.storageKey === void 0 ? `wps-form:${(_e = form.owner) != null ? _e : ""}:${key}:${(_f = form.version) != null ? _f : 0}` : props.storageKey;
    const inside = ((_g = form.look) == null ? void 0 : _g.labels) === "inside";
    const kept = (0, import_react5.useMemo)(() => readKept(storageKey), [storageKey]);
    const [answers, setAnswers] = (0, import_react5.useState)(() => {
      var _a3;
      const start = { ...initial, ...kept == null ? void 0 : kept.answers };
      for (const field of (_a3 = form.fields) != null ? _a3 : []) if (field.kind === "hidden") {
        if (initial && field.id in initial) start[field.id] = initial[field.id];
        else delete start[field.id];
      }
      return start;
    });
    const pages = pagesOf(form);
    const shown2 = (0, import_react5.useMemo)(() => visible(form, answers), [form, answers]);
    const [page, setPage] = (0, import_react5.useState)(() => {
      var _a3;
      return (kept == null ? void 0 : kept.page) && shown2.pages.includes(kept.page) ? kept.page : (_a3 = shown2.pages[0]) != null ? _a3 : null;
    });
    const [back, setBack] = (0, import_react5.useState)(() => (kept == null ? void 0 : kept.page) ? kept.back.filter((one) => shown2.pages.includes(one)) : []);
    const [staging, setStaging] = (0, import_react5.useState)({});
    const [left, setLeft] = (0, import_react5.useState)({});
    const [tried, setTried] = (0, import_react5.useState)({});
    const [refused, setRefused] = (0, import_react5.useState)({});
    const [sending, setSending] = (0, import_react5.useState)(false);
    const [done, setDone] = (0, import_react5.useState)(false);
    const summary = (0, import_react5.useRef)(null);
    const [focusSummary, setFocusSummary] = (0, import_react5.useState)(0);
    const at = page !== null && shown2.pages.includes(page) ? page : (_h = shown2.pages[0]) != null ? _h : null;
    const errors = (0, import_react5.useMemo)(() => builder ? {} : checkAnswers(form, answers), [builder, form, answers]);
    (0, import_react5.useEffect)(() => {
      var _a3;
      if (focusSummary) (_a3 = summary.current) == null ? void 0 : _a3.focus();
    }, [focusSummary]);
    const change = (id, value) => {
      setAnswers((was) => {
        const next2 = { ...was, [id]: value };
        onChange == null ? void 0 : onChange(next2);
        return next2;
      });
      if (refused[id]) setRefused((was) => {
        const next2 = { ...was };
        delete next2[id];
        return next2;
      });
    };
    (0, import_react5.useEffect)(() => {
      var _a3;
      if (done) return;
      const keptAnswers = sentAnswers(form, answers);
      for (const field of (_a3 = form.fields) != null ? _a3 : []) if (field.kind === "files" || field.kind === "hidden") delete keptAnswers[field.id];
      if (Object.values(keptAnswers).some((value) => !isEmpty(value))) keep(storageKey, keptAnswers, at, back);
    }, [answers, at, back, done, form, storageKey]);
    const fieldsOn = (pageId) => {
      var _a3, _b2;
      return (_b2 = (_a3 = pages.find((one) => one.id === pageId)) == null ? void 0 : _a3.fields) != null ? _b2 : [];
    };
    const errorOf = (field) => {
      var _a3, _b2;
      if (refused[field.id]) return errorText(field, refused[field.id]);
      const error = errors[field.id];
      if (!error) return void 0;
      const pageOfIt = (_b2 = (_a3 = pages.find((one) => one.fields.includes(field))) == null ? void 0 : _a3.id) != null ? _b2 : "";
      return tried[pageOfIt] || tried["*"] || left[field.id] ? errorText(field, error) : void 0;
    };
    const pageErrors = (pageId) => fieldsOn(pageId).filter((field) => shown2.fields.includes(field.id) && (errors[field.id] || refused[field.id]));
    const listed = (list) => list.map((field) => ({
      id: controlId(field, prefix + field.id),
      label: field.label || (field.kind === "consent" ? _x2("Agreement", "Form errors: a box to agree to, in the summary", "bp-better-messages") : ""),
      message: refused[field.id] ? errorText(field, refused[field.id]) : errorText(field, errors[field.id])
    }));
    const stop = (pageId) => {
      setTried((was) => ({ ...was, [pageId != null ? pageId : ""]: true }));
      setFocusSummary((n) => n + 1);
    };
    const next = () => {
      if (at === null) return;
      if (pageErrors(at).length) {
        stop(at);
        return;
      }
      const to = nextPage(form, at, answers);
      if (to === null) return;
      setBack((was) => [...was, at]);
      setPage(to);
    };
    const previous = () => {
      const to = back[back.length - 1];
      if (to === void 0) return;
      setBack((was) => was.slice(0, -1));
      setPage(to);
    };
    const submit = async (event) => {
      event == null ? void 0 : event.preventDefault();
      if (builder || sending) return;
      if (at !== null && nextPage(form, at, answers) !== null) {
        next();
        return;
      }
      const wrong = shown2.pages.find((one) => pageErrors(one).length);
      if (wrong !== void 0) {
        if (wrong !== at) setPage(wrong);
        stop(wrong);
        return;
      }
      setSending(true);
      try {
        const result = await (onSubmit == null ? void 0 : onSubmit(sentAnswers(form, answers)));
        if (result && result.errors && Object.keys(result.errors).length) {
          setRefused(result.errors);
          const first = shown2.pages.find((one) => fieldsOn(one).some((field) => result.errors[field.id]));
          if (first !== void 0 && first !== at) setPage(first);
          setTried((was) => ({ ...was, "*": true }));
          setFocusSummary((n) => n + 1);
          return;
        }
        forget(storageKey);
        setDone(true);
      } finally {
        setSending(false);
      }
    };
    if (done) {
      return (0, import_jsx_runtime6.jsx)("div", { className: "wps-form wps-form--done" + (className ? " " + className : ""), role: "status", children: (0, import_jsx_runtime6.jsx)("div", { className: "wps-form__done", children: (_j = props.thanks) != null ? _j : ((_i = form.after) == null ? void 0 : _i.thanks) || _x2("Thank you, we have your answers", "Form: after sending", "bp-better-messages") }) });
    }
    const draw = (field) => {
      var _a3, _b2, _c2, _d2, _e2, _f2, _g2, _h2, _i2, _j2, _k2;
      const id = prefix + field.id;
      const name = `${namePrefix}[${field.id}]`;
      const value = answers[field.id];
      const error = builder ? void 0 : errorOf(field);
      const mark = field.required ? "required" : void 0;
      const base = {
        id,
        name,
        label: (_a3 = field.label) != null ? _a3 : "",
        help: field.help || void 0,
        error,
        required: field.required,
        mark,
        className: field.css || void 0,
        data: { field: field.id }
      };
      const text = typeof value === "string" ? value : value === void 0 || value === null ? "" : String(value);
      const line = { ...base, value: text, placeholder: field.placeholder || (inside ? " " : void 0), onChange: (v) => change(field.id, v) };
      const otherName = `${namePrefix}_other[${field.id}]`;
      const checks = (_b2 = field.checks) != null ? _b2 : {};
      switch (field.kind) {
        case "text":
          return (0, import_jsx_runtime6.jsx)(TextField, { ...line, maxLength: (_c2 = checks.max) != null ? _c2 : void 0 });
        case "paragraph":
          return (0, import_jsx_runtime6.jsx)(ParagraphField, { ...line, maxLength: (_d2 = checks.max) != null ? _d2 : void 0 });
        case "email":
          return (0, import_jsx_runtime6.jsx)(EmailField, { ...line });
        case "phone":
          return (0, import_jsx_runtime6.jsx)(PhoneField, { ...line });
        case "website":
          return (0, import_jsx_runtime6.jsx)(UrlField, { ...line });
        case "number":
          return (0, import_jsx_runtime6.jsx)(NumberField, { ...line, min: checks.min, max: checks.max });
        case "date":
          return (0, import_jsx_runtime6.jsx)(DateField, { ...line });
        case "time":
          return (0, import_jsx_runtime6.jsx)(TimeField, { ...line });
        case "dropdown":
        case "one":
          return (0, import_jsx_runtime6.jsx)(
            OneOfField,
            {
              ...base,
              options: (_e2 = field.options) != null ? _e2 : [],
              value: text,
              placeholder: field.placeholder || void 0,
              shown: field.kind === "dropdown" ? "dropdown" : field.shown,
              kind: field.kind,
              onChange: (v) => change(field.id, v),
              other: field.kind === "one" && field.other === true,
              otherName
            }
          );
        case "checkboxes":
          return (0, import_jsx_runtime6.jsx)(
            ChecksField,
            {
              ...base,
              options: (_f2 = field.options) != null ? _f2 : [],
              value: Array.isArray(value) ? value.map(String) : [],
              onChange: (v) => change(field.id, v),
              other: field.other === true,
              otherName
            }
          );
        case "many":
          return (0, import_jsx_runtime6.jsx)(ManyOfField, { ...base, options: (_g2 = field.options) != null ? _g2 : [], value: Array.isArray(value) ? value.map(String) : [], onChange: (v) => change(field.id, v) });
        case "name":
          return (0, import_jsx_runtime6.jsx)(
            NameField,
            {
              ...base,
              parts: field.parts === 2 ? 2 : 1,
              value,
              placeholder: line.placeholder,
              onChange: (v) => change(field.id, v)
            }
          );
        case "address":
          return (0, import_jsx_runtime6.jsx)(AddressField, { ...base, value: value != null ? value : {}, language, onChange: (v) => change(field.id, v) });
        case "country":
          return (0, import_jsx_runtime6.jsx)(CountryField, { ...base, value: text, language, onChange: (v) => change(field.id, v) });
        case "rating":
          return (0, import_jsx_runtime6.jsx)(RatingField, { ...base, most: field.most, value: typeof value === "number" ? value : null, onChange: (v) => change(field.id, v) });
        case "scale":
          return (0, import_jsx_runtime6.jsx)(ScaleField, { ...base, from: field.from, to: field.to, ends: field.ends, value: typeof value === "number" ? value : null, onChange: (v) => change(field.id, v) });
        case "files":
          return (0, import_jsx_runtime6.jsx)(FilesField, { ...base, files: (_h2 = staging[field.id]) != null ? _h2 : NO_FILES, accept: acceptOf(field), single: ((_i2 = checks.most) != null ? _i2 : 5) === 1 });
        case "consent": {
          const agreed = value === true || typeof value === "object" && value !== null && value.agreed === true;
          return (0, import_jsx_runtime6.jsx)(
            ConsentField,
            {
              ...base,
              checked: agreed,
              value: "1",
              onChange: (on) => {
                var _a4, _b3;
                return change(field.id, on ? { agreed: true, words: (_a4 = field.text) != null ? _a4 : "", at: Math.floor(Date.now() / 1e3) } : { agreed: false, words: (_b3 = field.text) != null ? _b3 : "", at: 0 });
              },
              children: consentText ? consentText(field) : field.text || field.label
            }
          );
        }
        case "heading":
          return (0, import_jsx_runtime6.jsx)(Heading, { id, level: field.level, children: field.text || field.label });
        case "textblock":
          return (0, import_jsx_runtime6.jsx)(TextBlock, { id, text: (_j2 = field.text) != null ? _j2 : "" });
        case "divider":
          return (0, import_jsx_runtime6.jsx)(Divider, {});
        case "hidden":
          return builder ? (0, import_jsx_runtime6.jsx)("span", { className: "wps-form__hidden", "data-field": field.id, children: field.label || field.id }) : (0, import_jsx_runtime6.jsx)(HiddenField, { id, name, value: text });
        case "page":
          return (0, import_jsx_runtime6.jsx)("div", { className: "wps-form__page-name", children: field.name || field.label || field.id });
        default:
          return (_k2 = renderField == null ? void 0 : renderField(field, { id, name, value, error, onChange: (v) => change(field.id, v), onLeave: () => setLeft((was) => ({ ...was, [field.id]: true })) })) != null ? _k2 : null;
      }
    };
    const cell = (field) => {
      const width = field.width === "half" || field.width === "third" ? field.width : "full";
      const full = LAYOUT_KINDS.includes(field.kind) || field.kind === "hidden";
      const content = draw(field);
      if (builder) {
        const selected = builder.selected === field.id;
        return (0, import_jsx_runtime6.jsxs)("div", { className: `wps-form__cell is-${full ? "full" : width} is-built` + (selected ? " is-selected" : ""), "data-field": field.id, children: [
          (0, import_jsx_runtime6.jsx)(
            "div",
            {
              className: "wps-form__pick",
              role: "button",
              tabIndex: 0,
              "aria-pressed": selected,
              "aria-label": field.label || field.text || field.name || field.id,
              onClick: () => {
                var _a3;
                return (_a3 = builder.onSelect) == null ? void 0 : _a3.call(builder, field.id);
              },
              onKeyDown: (e) => {
                var _a3;
                if (e.key === "Enter" || e.key === " ") {
                  e.preventDefault();
                  (_a3 = builder.onSelect) == null ? void 0 : _a3.call(builder, field.id);
                }
              },
              children: (0, import_jsx_runtime6.jsx)(Inert, { children: content })
            }
          ),
          builder.chips && (0, import_jsx_runtime6.jsx)("div", { className: "wps-form__chips", children: builder.chips(field) })
        ] }, field.id);
      }
      if (field.kind === "hidden") return (0, import_jsx_runtime6.jsx)(import_react5.default.Fragment, { children: content }, field.id);
      return (0, import_jsx_runtime6.jsx)(
        Cell,
        {
          className: `wps-form__cell is-${full ? "full" : width}`,
          onLeave: () => setLeft((was) => was[field.id] ? was : { ...was, [field.id]: true }),
          children: content
        },
        field.id
      );
    };
    const names = shown2.pages.map((id) => {
      var _a3, _b2;
      return (_b2 = (_a3 = pages.find((one) => one.id === id)) == null ? void 0 : _a3.name) != null ? _b2 : "";
    });
    const index = at === null ? 0 : shown2.pages.indexOf(at);
    const last = at === null || nextPage(form, at, answers) === null;
    const summaryErrors = listed(tried[at != null ? at : ""] || tried["*"] ? pageErrors(at) : []);
    const steps = (_k = form.steps) != null ? _k : {};
    const progress = steps.progress === "bar" || steps.progress === "none" ? steps.progress : "steps";
    const look = [
      progress === "bar" && "wps-form--bar",
      progress === "none" && "wps-form--no-steps",
      steps.names === false && "wps-form--no-names",
      steps.back === false && "wps-form--no-back",
      inside && "wps-form--inside"
    ].filter(Boolean).map((one) => " " + one).join("");
    const words3 = (_l = form.words) != null ? _l : {};
    if (builder) {
      return (0, import_jsx_runtime6.jsx)("div", { className: "wps-form wps-form--builder" + look + (className ? " " + className : ""), children: pages.map((one) => (0, import_jsx_runtime6.jsxs)("section", { className: "wps-form__page", "data-page": one.id, children: [
        one.field && cell(one.field),
        (0, import_jsx_runtime6.jsx)("div", { className: "wps-form__grid", children: one.fields.map(cell) })
      ] }, one.id || "start")) });
    }
    return (0, import_jsx_runtime6.jsxs)("form", { className: "wps-form" + look + (className ? " " + className : ""), noValidate: true, onSubmit: submit, "data-form": key, children: [
      shown2.pages.length > 1 && progress !== "none" && (0, import_jsx_runtime6.jsx)(Steps, { names, at: index, bar: progress === "bar", next: steps.names !== false }),
      (0, import_jsx_runtime6.jsx)(FormErrors, { ref: summary, errors: summaryErrors }),
      (0, import_jsx_runtime6.jsx)("div", { className: "wps-form__grid", children: fieldsOn(at).filter((field) => shown2.fields.includes(field.id)).map(cell) }),
      (0, import_jsx_runtime6.jsxs)("div", { className: "wps-form__send", children: [
        back.length > 0 && steps.back !== false && (0, import_jsx_runtime6.jsx)("button", { type: "button", className: "wps-form__button is-second", onClick: previous, children: words3.back || _x2("Back", "Form: the button to the page before", "bp-better-messages") }),
        (0, import_jsx_runtime6.jsx)("button", { type: "submit", className: "wps-form__button", disabled: sending || void 0, "aria-busy": sending || void 0, children: last ? props.send || words3.send || _x2("Send", "Form: the button that sends it", "bp-better-messages") : words3.next || _x2("Next", "Form: the button to the next page", "bp-better-messages") }),
        props.note && (0, import_jsx_runtime6.jsx)("span", { className: "wps-form__note", children: props.note })
      ] }),
      ((_m = form.fields) != null ? _m : []).filter((field) => field.kind === "files").map((field) => (0, import_jsx_runtime6.jsx)(
        FilesKeeper,
        {
          field,
          uploader,
          onState: (state) => setStaging((was) => ({ ...was, [field.id]: state })),
          onFiles: (ids) => change(field.id, ids)
        },
        field.id
      ))
    ] });
  }
  function Cell({ className, onLeave, children }) {
    const box = (0, import_react5.useRef)(null);
    const left = (0, import_react5.useRef)(onLeave);
    left.current = onLeave;
    (0, import_react5.useEffect)(() => {
      const el = box.current;
      if (!el) return void 0;
      const out = (event) => {
        if (event.relatedTarget instanceof Node && el.contains(event.relatedTarget)) return;
        left.current();
      };
      el.addEventListener("focusout", out);
      return () => el.removeEventListener("focusout", out);
    }, []);
    return (0, import_jsx_runtime6.jsx)("div", { ref: box, className, children });
  }
  function Inert({ children }) {
    const box = (0, import_react5.useRef)(null);
    (0, import_react5.useEffect)(() => {
      var _a2;
      (_a2 = box.current) == null ? void 0 : _a2.setAttribute("inert", "");
    }, []);
    return (0, import_jsx_runtime6.jsx)("div", { ref: box, className: "wps-form__inert", children });
  }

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
    var _a2;
    return event.key === "Enter" && !((_a2 = event.nativeEvent) == null ? void 0 : _a2.isComposing) && event.keyCode !== 229;
  }
  function VisitorForm(props) {
    var _a2, _b, _c, _d, _e, _f, _g, _h, _i;
    const ask = { name: (_a2 = props.name) != null ? _a2 : "required", email: (_b = props.email) != null ? _b : "required" };
    const classes = (_c = props.classes) != null ? _c : {};
    const labels = (_d = props.labels) != null ? _d : {};
    const errors = (_e = props.errors) != null ? _e : {};
    const ids = { name: (_g = (_f = props.ids) == null ? void 0 : _f.name) != null ? _g : "wps-visitor-name", email: (_i = (_h = props.ids) == null ? void 0 : _h.email) != null ? _i : "wps-visitor-email" };
    const field = (key) => {
      var _a3, _b2, _c2, _d2, _e2, _f2, _g2, _h2, _i2, _j;
      if (ask[key] === "off") {
        return null;
      }
      const id = ids[key];
      const error = (_a3 = errors[key]) != null ? _a3 : "";
      const marked = props.marked && key in props.marked ? !!props.marked[key] : error !== "";
      const hint = key === "email" && labels.emailHint ? labels.emailHint : "";
      const described2 = [error ? id + "-error" : "", hint ? id + "-hint" : ""].filter(Boolean).join(" ");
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
          "aria-describedby": described2 || void 0,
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
  var import_i18n5 = __toESM(require_i18n(), 1);

  // ── packages/widget/src/panel/before-shown.ts
  function beforeShown(field, answers) {
    return !field.when || answers[field.when.field] === field.when.is;
  }

  // ── packages/widget/src/panel/prechat-fields.tsx
  var import_jsx_runtime7 = __toESM(require_jsx_runtime(), 1);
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
        if (field.required && given !== "1") bad[field.id] = (0, import_i18n5.__)("Tick the box about the privacy policy to start the chat.", "evo-support");
      } else if (field.kind === "number" && value !== "" && !Number.isFinite(Number(value))) {
        bad[field.id] = (0, import_i18n5.sprintf)(
          (0, import_i18n5._x)("%s takes a number.", "A field of a form", "evo-support"),
          field.label
        );
      } else if (field.required && value === "") {
        bad[field.id] = (0, import_i18n5.sprintf)(
          (0, import_i18n5._x)("%s is needed to start the chat.", "A field of the pre-chat form", "evo-support"),
          field.label
        );
      }
    }
    const first = asked.fields.find((field) => bad[field.id]);
    return { bad, line: first ? bad[first.id] : "" };
  }
  function consentWords(text, privacy) {
    const policy = (0, import_i18n5.__)("privacy policy", "evo-support");
    const parts = text.split("{privacy policy}");
    return parts.flatMap((part, i) => i === 0 ? [part] : [privacy ? (0, import_jsx_runtime7.jsx)("a", { href: privacy, target: "_blank", rel: "noopener noreferrer", children: policy }, i) : policy, part]);
  }
  function BeforeFields({ asked, answers, bad, onChange }) {
    return (0, import_jsx_runtime7.jsx)(import_jsx_runtime7.Fragment, { children: asked.fields.filter((field) => beforeShown(field, answers)).map((field) => {
      const id = "bsp-before-" + field.id;
      const base = { id, label: field.label, help: field.help || void 0, required: field.required, invalid: !!bad[field.id], data: { field: field.id } };
      const text = typeof answers[field.id] === "string" ? answers[field.id] : "";
      switch (field.kind) {
        case "paragraph":
          return (0, import_jsx_runtime7.jsx)(ParagraphField, { ...base, rows: 4, maxLength: 5e3, value: text, onChange: (value) => onChange(field.id, value) }, field.id);
        case "choice":
          return (0, import_jsx_runtime7.jsx)(ChoiceField, { ...base, options: field.options, value: text, onChange: (value) => onChange(field.id, value) }, field.id);
        case "checkboxes":
          return (0, import_jsx_runtime7.jsx)(CheckboxesField, { ...base, options: field.options, value: Array.isArray(answers[field.id]) ? answers[field.id] : [], onChange: (value) => onChange(field.id, value) }, field.id);
        case "consent":
          return (0, import_jsx_runtime7.jsx)(ConsentField, { id, required: field.required, invalid: !!bad[field.id], data: { field: field.id }, checked: text === "1", onChange: (on) => onChange(field.id, on ? "1" : ""), children: consentWords(field.text, asked.privacy) }, field.id);
      }
      const type = field.kind === "number" ? "number" : field.kind === "date" ? "date" : "text";
      return (0, import_jsx_runtime7.jsx)(TextField, { ...base, type, inputMode: type === "number" ? "decimal" : void 0, maxLength: type === "text" ? 255 : void 0, value: text, onChange: (value) => onChange(field.id, value) }, field.id);
    }) });
  }

  // ── packages/widget/src/panel/prechat.css
  var prechat_default = ".bsp-form {\n  --wps-form-field-ink: var(--bsp-ink);\n  --wps-form-field-muted: var(--bsp-muted);\n  --wps-form-field-line: var(--bsp-field-line);\n  --wps-form-field-fill: var(--bsp-field);\n  --wps-form-field-accent: var(--bsp-accent);\n  --wps-form-field-on-accent: #FFFFFF;\n  --wps-form-field-bad: var(--bsp-error);\n  --wps-form-field-height: 48px;\n  --wps-form-field-radius: 12px;\n  --wps-form-field-size: 16px;\n}\n.bsp-form .bsp-about {\n  margin-bottom: 12px;\n}\n";

  // ── packages/widget/src/panel/panel-form.css
  var panel_form_default = ".bsp-form-tab {\n  flex: 1;\n  min-height: 0;\n  overflow-y: auto;\n  padding: 18px 20px 20px;\n  display: flex;\n  flex-direction: column;\n  gap: 14px;\n  background: var(--bsp-bg);\n  overscroll-behavior: contain;\n  --wps-form-field-ink: var(--bsp-ink);\n  --wps-form-field-muted: var(--bsp-muted);\n  --wps-form-field-line: var(--bsp-field-line);\n  --wps-form-field-fill: var(--bsp-field);\n  --wps-form-field-soft: var(--bsp-field);\n  --wps-form-field-accent: var(--bsp-accent);\n  --wps-form-field-on-accent: #FFFFFF;\n  --wps-form-field-bad: var(--bsp-error);\n  --wps-form-field-height: 44px;\n  --wps-form-field-radius: 10px;\n  --wps-form-field-size: 15px;\n}\n.bsp-form-tab > * {\n  flex-shrink: 0;\n}\n.bsp-form-tab__head h2 {\n  margin: 0;\n  font-size: 16px;\n  font-weight: 700;\n  letter-spacing: -0.01em;\n  color: var(--bsp-ink);\n}\n.bsp-form-tab .wps-form {\n  gap: 14px;\n}\n.bsp-form-tab .wps-form-field__mark {\n  display: none;\n}\n.bsp-form-tab .wps-form__send {\n  display: flex;\n  flex-wrap: wrap;\n  align-items: center;\n  gap: 10px;\n}\n.bsp-form-tab .wps-form__button {\n  height: 44px;\n  padding: 0 18px;\n  border: none;\n  border-radius: 10px;\n  background: var(--bsp-accent);\n  color: #FFFFFF;\n  font: inherit;\n  font-size: 15px;\n  font-weight: 600;\n  cursor: pointer;\n}\n.bsp-form-tab .wps-form__button.is-second {\n  background: var(--bsp-bg);\n  color: var(--bsp-accent);\n  border: 1px solid var(--bsp-accent);\n}\n.bsp-form-tab .wps-form__button[disabled] {\n  opacity: 0.6;\n  cursor: default;\n}\n.bsp-form-tab .wps-form__note {\n  flex-basis: 100%;\n  font-size: 13.5px;\n}\n.bsp-form-tab__done {\n  margin: auto 0;\n  display: flex;\n  flex-direction: column;\n  align-items: center;\n  gap: 10px;\n  text-align: center;\n  padding: 12px 4px;\n}\n.bsp-form-tab__done h3 {\n  margin: 4px 0 0;\n  font-size: 17px;\n  font-weight: 700;\n  color: var(--bsp-ink);\n}\n.bsp-form-tab__done p {\n  margin: 0;\n  font-size: 14.5px;\n  line-height: 1.5;\n  color: var(--bsp-ink-3);\n}\n.bsp-form-tab__done .bsp-primary,\n.bsp-form-tab__done .bsp-secondary {\n  min-width: 200px;\n}\n.bsp-form-tab__number {\n  font-weight: 600;\n  color: var(--bsp-ink) !important;\n}\n.bsp-form-tab__check {\n  width: 44px;\n  height: 44px;\n  border-radius: 50%;\n  display: flex;\n  align-items: center;\n  justify-content: center;\n  background: var(--bsp-accent);\n  color: #FFFFFF;\n  font-size: 22px;\n  font-weight: 700;\n}\n.bsp-before-fields {\n  display: flex;\n  flex-direction: column;\n  gap: 22px;\n}\n.bsp-panel.is-phone .bsp-form-tab {\n  --wps-form-field-height: 48px;\n  --wps-form-field-size: 16px;\n}\n";

  // ── packages/widget/src/panel-form.tsx
  var import_jsx_runtime8 = __toESM(require_jsx_runtime(), 1);
  var styles = prechat_default + panel_form_default;
  setTranslate((text, context) => words2._x(text, context, "evo-support"));
  function consentWords2(text, privacy) {
    const policy = (0, import_i18n6.__)("privacy policy", "evo-support");
    return text.split("{privacy policy}").flatMap((part, i) => i === 0 ? [part] : [privacy ? (0, import_jsx_runtime8.jsx)("a", { href: privacy, target: "_blank", rel: "noopener noreferrer", children: policy }, i) : policy, part]);
  }
  function BeforeField({ field, value, error, privacy, onChange }) {
    var _a2, _b, _c, _d, _e, _f, _g, _h;
    const id = "bsp-before-" + field.id;
    const base = { id, name: id, label: (_a2 = field.label) != null ? _a2 : "", help: field.help || void 0, error, required: field.required, mark: field.required ? void 0 : "optional", data: { field: field.id } };
    const text = typeof value === "string" ? value : value === void 0 || value === null ? "" : String(value);
    const line = { ...base, value: text, placeholder: field.placeholder || void 0, onChange };
    const checks = (_b = field.checks) != null ? _b : {};
    switch (field.kind) {
      case "paragraph":
        return (0, import_jsx_runtime8.jsx)(ParagraphField, { ...line, maxLength: (_c = checks.max) != null ? _c : void 0 });
      case "email":
        return (0, import_jsx_runtime8.jsx)(EmailField, { ...line });
      case "phone":
        return (0, import_jsx_runtime8.jsx)(PhoneField, { ...line });
      case "website":
        return (0, import_jsx_runtime8.jsx)(UrlField, { ...line });
      case "number":
        return (0, import_jsx_runtime8.jsx)(NumberField, { ...line, min: checks.min, max: checks.max });
      case "date":
        return (0, import_jsx_runtime8.jsx)(DateField, { ...line });
      case "time":
        return (0, import_jsx_runtime8.jsx)(TimeField, { ...line });
      case "dropdown":
      case "one":
        return (0, import_jsx_runtime8.jsx)(OneOfField, { ...base, options: (_d = field.options) != null ? _d : [], value: text, placeholder: field.placeholder || void 0, shown: field.kind === "dropdown" ? "dropdown" : field.shown, kind: field.kind, onChange });
      case "checkboxes":
        return (0, import_jsx_runtime8.jsx)(CheckboxesField, { ...base, options: (_e = field.options) != null ? _e : [], value: Array.isArray(value) ? value.map(String) : [], onChange });
      case "many":
        return (0, import_jsx_runtime8.jsx)(ManyOfField, { ...base, options: (_f = field.options) != null ? _f : [], value: Array.isArray(value) ? value.map(String) : [], onChange });
      case "name":
        return (0, import_jsx_runtime8.jsx)(NameField, { ...base, parts: field.parts === 2 ? 2 : 1, value, onChange });
      case "address":
        return (0, import_jsx_runtime8.jsx)(AddressField, { ...base, value: value != null ? value : {}, onChange });
      case "country":
        return (0, import_jsx_runtime8.jsx)(CountryField, { ...base, value: text, onChange });
      case "rating":
        return (0, import_jsx_runtime8.jsx)(RatingField, { ...base, most: field.most, value: typeof value === "number" ? value : null, onChange });
      case "scale":
        return (0, import_jsx_runtime8.jsx)(ScaleField, { ...base, from: field.from, to: field.to, ends: field.ends, value: typeof value === "number" ? value : null, onChange });
      case "consent": {
        const agreed = typeof value === "object" && value !== null && value.agreed === true;
        return (0, import_jsx_runtime8.jsx)(ConsentField, { ...base, checked: agreed, value: "1", onChange: (on) => {
          var _a3;
          return onChange(on ? { agreed: true, words: (_a3 = field.text) != null ? _a3 : "", at: Math.floor(Date.now() / 1e3) } : void 0);
        }, children: consentWords2(field.text || field.label || "", privacy) });
      }
      case "heading":
        return (0, import_jsx_runtime8.jsx)(Heading, { id, level: field.level, children: field.text || field.label });
      case "textblock":
        return (0, import_jsx_runtime8.jsx)(TextBlock, { id, text: (_g = field.text) != null ? _g : "" });
      case "divider":
        return (0, import_jsx_runtime8.jsx)(Divider, {});
      case "hidden":
        return null;
    }
    return (0, import_jsx_runtime8.jsx)(TextField, { ...line, maxLength: (_h = checks.max) != null ? _h : 255 });
  }
  var formOf = (asked) => asked.form;
  function BeforeFields2(props) {
    var _a2;
    const form = formOf(props.asked);
    if (!form) return (0, import_jsx_runtime8.jsx)(BeforeFields, { ...props });
    const answers = props.answers;
    const shown2 = visible(form, answers).fields;
    return (0, import_jsx_runtime8.jsx)("div", { class: "bsp-before-fields", children: ((_a2 = form.fields) != null ? _a2 : []).filter((field) => shown2.includes(field.id)).map((field) => (0, import_jsx_runtime8.jsx)(BeforeField, { field, value: answers[field.id], error: props.bad[field.id] || void 0, privacy: props.asked.privacy, onChange: (value) => props.onChange(field.id, value) }, field.id)) });
  }
  function check(asked, answers) {
    var _a2;
    const form = formOf(asked);
    if (!form) return checkBefore(asked, answers);
    const codes = checkAnswers(form, answers);
    const bad = {};
    let line = "";
    for (const field of (_a2 = form.fields) != null ? _a2 : []) {
      if (!codes[field.id]) continue;
      bad[field.id] = errorText(field, codes[field.id]);
      line || (line = field.label ? field.label + ": " + bad[field.id] : bad[field.id]);
    }
    return { bad, line };
  }
  function shown(asked, answers) {
    const form = formOf(asked);
    return form ? sentAnswers(form, answers) : shownAnswers(asked, answers);
  }
  var definitions = {};
  var pickKey = () => Array.from(crypto.getRandomValues(new Uint8Array(16)), (b) => b.toString(16).padStart(2, "0")).join("");
  var FASTEST = 2200;
  var KEEP = { errors: { "*": "invalid" } };
  function Tab({ client, form: tab }) {
    var _a2, _b;
    const [got, setGot] = (0, import_hooks.useState)((_a2 = definitions[tab.key]) != null ? _a2 : null);
    const [failed, setFailed] = (0, import_hooks.useState)(false);
    const [sent, setSent] = (0, import_hooks.useState)(null);
    const [line, setLine] = (0, import_hooks.useState)("");
    const given = (0, import_hooks.useRef)(Date.now());
    const pick = (0, import_hooks.useMemo)(pickKey, [tab.key]);
    const load = () => {
      setFailed(false);
      client.api.get(`forms/${tab.key}`, { query: JSON.stringify(Object.fromEntries(new URLSearchParams(window.location.search))) }).then(
        (answer) => {
          definitions[tab.key] = answer;
          given.current = Date.now();
          setGot(answer);
        },
        () => setFailed(true)
      );
    };
    (0, import_hooks.useEffect)(() => {
      setSent(null);
      setLine("");
      if (!definitions[tab.key]) load();
      else setGot(definitions[tab.key]);
    }, [tab.key]);
    const files = (0, import_hooks.useMemo)(() => {
      var _a3;
      return routeUploader(`${client.config.rest}forms/${tab.key}/files?token=${encodeURIComponent((_a3 = got == null ? void 0 : got.token) != null ? _a3 : "")}`, pick);
    }, [got == null ? void 0 : got.token, pick]);
    const submit = async (answers) => {
      var _a3, _b2, _c;
      if (!got) return;
      setLine("");
      const body = { lsf_token: got.token, lsf_panel: 1, lsf_pick: pick, lsf_query: JSON.stringify(Object.fromEntries(new URLSearchParams(window.location.search))) };
      const lsf = {};
      for (const field of (_a3 = got.form.fields) != null ? _a3 : []) {
        if (!(field.id in answers)) continue;
        if (field.kind === "files") body["lsf_files_" + field.id] = answers[field.id];
        else lsf[field.id] = answers[field.id];
      }
      body.lsf = lsf;
      let answer;
      try {
        await client.known();
        const wait = FASTEST - (Date.now() - given.current);
        if (wait > 0) await new Promise((resolve) => setTimeout(resolve, wait));
        answer = await client.api.post(`forms/${tab.key}`, body);
      } catch {
        setLine((0, import_i18n6.__)("It could not be sent. Check your connection and try again.", "evo-support"));
        return KEEP;
      }
      if (answer.token) {
        got.token = answer.token;
        given.current = Date.now();
      }
      if (!answer.ok) {
        setLine((_b2 = answer.error) != null ? _b2 : "");
        return { errors: { ...KEEP.errors, ...Object.fromEntries(Object.keys((_c = answer.fields) != null ? _c : {}).map((id) => [id, "invalid"])), ...answer.codes } };
      }
      setSent(answer);
    };
    const see = (id) => {
      client.showSection("chat");
      void client.open(id).catch(() => void 0);
    };
    return (0, import_jsx_runtime8.jsxs)("div", { class: "bsp-form-tab", children: [
      (0, import_jsx_runtime8.jsx)("style", { children: kit_styles_default + styles }),
      (0, import_jsx_runtime8.jsx)("div", { class: "bsp-form-tab__head", children: (0, import_jsx_runtime8.jsx)("h2", { children: tab.name }) }),
      sent ? (0, import_jsx_runtime8.jsxs)("div", { class: "bsp-form-tab__done", role: "status", children: [
        (0, import_jsx_runtime8.jsx)("span", { class: "bsp-form-tab__check", "aria-hidden": "true", children: "✓" }),
        (0, import_jsx_runtime8.jsx)("h3", { children: sent.heading }),
        sent.text ? (0, import_jsx_runtime8.jsx)("p", { children: sent.text }) : null,
        sent.number && !`${sent.heading} ${sent.text}`.includes(String(sent.number)) ? (0, import_jsx_runtime8.jsx)("p", { class: "bsp-form-tab__number", children: (0, import_i18n6.sprintf)(
          (0, import_i18n6._x)("Request %s", "The number of a request", "evo-support"),
          "#" + sent.number
        ) }) : null,
        sent.conversation ? (0, import_jsx_runtime8.jsx)("button", { type: "button", class: "bsp-primary", onClick: () => see(sent.conversation), children: (0, import_i18n6.__)("See your request", "evo-support") }) : null,
        (0, import_jsx_runtime8.jsx)("button", { type: "button", class: "bsp-secondary", onClick: () => {
          setSent(null);
          load();
        }, children: (0, import_i18n6.__)("Send another", "evo-support") })
      ] }) : got ? (0, import_jsx_runtime8.jsx)(
        FormView,
        {
          form: got.form,
          initial: got.defaults,
          idPrefix: `bsp-tab-${tab.key}-`,
          namePrefix: "lsf",
          storageKey: `evo-support-form:${tab.key}:${(_b = got.form.version) != null ? _b : 0}`,
          uploader: files,
          consentText: (field) => consentWords2(field.text || field.label || "", got.privacy),
          renderField: (field, at) => {
            var _a3;
            return (0, import_jsx_runtime8.jsx)(
              TextField,
              {
                id: at.id,
                name: at.name,
                label: (_a3 = field.label) != null ? _a3 : "",
                help: field.help || void 0,
                placeholder: field.placeholder || void 0,
                required: field.required,
                mark: field.required ? void 0 : "optional",
                error: at.error,
                value: typeof at.value === "string" ? at.value : "",
                onChange: at.onChange,
                data: { field: field.id },
                maxLength: 255
              }
            );
          },
          send: (0, import_i18n6.__)("Send", "evo-support"),
          note: line ? (0, import_jsx_runtime8.jsx)("span", { class: "bsp-error", role: "alert", children: line }) : void 0,
          onSubmit: submit,
          className: "bsp-form-tab__form"
        },
        tab.key
      ) : failed ? (0, import_jsx_runtime8.jsxs)("p", { class: "bsp-problem", role: "alert", children: [
        (0, import_jsx_runtime8.jsx)("span", { children: (0, import_i18n6.__)("The form could not load.", "evo-support") }),
        (0, import_jsx_runtime8.jsx)("button", { type: "button", class: "bsp-retry", onClick: load, children: (0, import_i18n6.__)("Retry", "evo-support") })
      ] }) : (0, import_jsx_runtime8.jsx)("div", { class: "bsp-list", "aria-busy": "true" })
    ] });
  }
  window.evoSupportPanelForm = { Tab };
  var _a;
  (_a = window.evoSupportPrechat) != null ? _a : window.evoSupportPrechat = { styles: kit_styles_default + styles, ChoiceField, BeforeFields: BeforeFields2, VisitorForm, check, shown };
})();
