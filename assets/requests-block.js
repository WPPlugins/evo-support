/*! Evo Support, the block Your requests, readable. Built with esbuild from the TypeScript of the plugin, each part under a line naming the file it comes from. Sites load the minified copy beside it, requests-block.min.js. */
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

  // ── @wordpress/element, read from the page (made by the build)
  var require_element = __commonJS({
    "globals:@wordpress/element"(exports, module) {
      module.exports = window.wp.element;
    }
  });

  // ── @wordpress/i18n, read from the page (made by the build)
  var require_i18n = __commonJS({
    "globals:@wordpress/i18n"(exports, module) {
      module.exports = window.wp.i18n;
    }
  });

  // ── packages/admin/src/editor/requests-block.ts
  var import_element = __toESM(require_element(), 1);
  var import_i18n = __toESM(require_i18n(), 1);
  var wp = window.wp;
  wp.blocks.registerBlockType("evo-support/your-requests", {
    apiVersion: 3,
    title: (0, import_i18n.__)("Your requests", "evo-support"),
    description: (0, import_i18n.__)("What a visitor sent by email, by a form, or from a chat that became a request.", "evo-support"),
    icon: "format-chat",
    category: "widgets",
    attributes: {},
    supports: { html: false },
    edit: () => (0, import_element.createElement)("p", wp.blockEditor.useBlockProps(), (0, import_i18n.__)("The requests of the person reading show here, or a way to ask for them by email.", "evo-support")),
    save: () => null
  });
})();
