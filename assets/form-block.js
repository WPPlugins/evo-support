/*! Evo Support, the block Evo Support form, readable. Built with esbuild from the TypeScript of the plugin, each part under a line naming the file it comes from. Sites load the minified copy beside it, form-block.min.js. */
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

  // ── packages/admin/src/editor/form-block.ts
  var import_element = __toESM(require_element(), 1);
  var import_i18n = __toESM(require_i18n(), 1);
  var wp = window.wp;
  var data = () => {
    var _a;
    return (_a = window.evoSupportForms) != null ? _a : { forms: [], color: "#2563EB", settings: "" };
  };
  var line = { display: "block", height: "40px", border: "1px solid #d6d3d1", borderRadius: "9px" };
  var muted = { fontSize: "12px", color: "#57534e" };
  function field(item, color) {
    let control;
    if (item.kind === "paragraph") {
      control = (0, import_element.createElement)("span", { style: { ...line, height: "80px" } });
    } else if (item.kind === "choice") {
      control = (0, import_element.createElement)("span", { style: { display: "flex", flexWrap: "wrap", gap: "6px" } }, item.options.map((option, i) => (0, import_element.createElement)("span", { key: option, style: { padding: "4px 12px", fontSize: "13px", borderRadius: "999px", border: "1px solid " + (i === 0 ? color : "#d6d3d1"), background: i === 0 ? color : "transparent", color: i === 0 ? "#fff" : "inherit" } }, option)));
    } else if (item.kind === "files") {
      control = (0, import_element.createElement)("span", { style: { ...line, height: "auto", padding: "10px 12px", border: "1.5px dashed #d6d3d1", ...muted } }, (0, import_i18n.__)("Choose files or drop them here", "evo-support"));
    } else if (item.kind === "consent") {
      return (0, import_element.createElement)("span", { style: { display: "flex", gap: "8px", fontSize: "13px" } }, (0, import_element.createElement)("span", { style: { flex: "none", width: "16px", height: "16px", border: "1.5px solid #a8a29e", borderRadius: "4px" } }), item.label);
    } else if (item.kind === "checkboxes") {
      control = (0, import_element.createElement)("span", { style: { display: "flex", flexDirection: "column", gap: "4px", fontSize: "13px" } }, item.options.map((option) => (0, import_element.createElement)("span", { key: option }, "☐ " + option)));
    } else {
      control = (0, import_element.createElement)("span", { style: line });
    }
    return (0, import_element.createElement)(
      "span",
      { style: { display: "flex", flexDirection: "column", gap: "5px" } },
      (0, import_element.createElement)("span", { style: { fontSize: "13px", fontWeight: 600 } }, item.label, item.required ? (0, import_element.createElement)("span", { style: { color: "#b91c1c" } }, " *") : null),
      control
    );
  }
  function preview(form, color, side) {
    const fields = form.fields.filter((item) => !item.when);
    return (0, import_element.createElement)(
      "div",
      { style: { display: "grid", gridTemplateColumns: side ? "minmax(0, 1fr) 220px" : "minmax(0, 1fr)", gap: "32px", fontFamily: "inherit" } },
      (0, import_element.createElement)(
        "div",
        { style: { display: "flex", flexDirection: "column", gap: "12px", maxWidth: "560px" } },
        fields.map((item, i) => (0, import_element.createElement)(import_element.Fragment, { key: i }, field(item, color))),
        (0, import_element.createElement)("span", { style: { alignSelf: "flex-start", padding: "10px 22px", borderRadius: "10px", background: color, color: "#fff", fontWeight: 600, fontSize: "14px" } }, (0, import_i18n.__)("Send", "evo-support"))
      ),
      side ? (0, import_element.createElement)("span", { style: { ...muted, paddingTop: "4px" } }, (0, import_i18n.__)("Other ways to reach us: the chat, the support address, the help center and office hours, those the site has.", "evo-support")) : null
    );
  }
  wp.blocks.registerBlockType("evo-support/form", {
    apiVersion: 3,
    title: (0, import_i18n.__)("Evo Support form", "evo-support"),
    description: (0, import_i18n.__)("A form of Settings, Forms: each sending opens a ticket or a chat.", "evo-support"),
    icon: "feedback",
    category: "widgets",
    attributes: { form: { type: "string", default: "" }, side: { type: "boolean", default: true } },
    supports: { html: false, align: ["wide", "full"] },
    edit: ({ attributes, setAttributes }) => {
      const { forms, color, settings } = data();
      const { SelectControl, ToggleControl, PanelBody, Placeholder } = wp.components;
      const { InspectorControls, useBlockProps } = wp.blockEditor;
      const blockProps = useBlockProps();
      const chosen = forms.find((form) => form.key === attributes.form);
      const options = [{ value: "", label: (0, import_i18n.__)("Pick a form", "evo-support") }, ...forms.map((form) => ({ value: form.key, label: form.name }))];
      const picker = (0, import_element.createElement)(SelectControl, { label: (0, import_i18n.__)("Form", "evo-support"), value: attributes.form, options, onChange: (form) => setAttributes({ form }), __nextHasNoMarginBottom: true });
      return (0, import_element.createElement)(
        "div",
        blockProps,
        (0, import_element.createElement)(
          InspectorControls,
          null,
          (0, import_element.createElement)(
            PanelBody,
            { title: (0, import_i18n.__)("Form", "evo-support") },
            picker,
            (0, import_element.createElement)(ToggleControl, { label: (0, import_i18n.__)("Other ways to reach us", "evo-support"), help: (0, import_i18n.__)("Beside the form: the chat, the support address, the help center and office hours.", "evo-support"), checked: attributes.side, onChange: (side) => setAttributes({ side }) }),
            settings ? (0, import_element.createElement)("p", null, (0, import_element.createElement)("a", { href: settings }, (0, import_i18n.__)("Edit the forms in Evo Support, Settings, Forms", "evo-support"))) : null
          )
        ),
        chosen ? (0, import_element.createElement)(
          "div",
          { style: { padding: "4px 0" } },
          (0, import_element.createElement)("p", { style: { ...muted, margin: "0 0 12px" } }, (0, import_i18n.sprintf)(
            (0, import_i18n.__)("Evo Support form %s, as visitors see it before they write", "evo-support"),
            chosen.name
          )),
          preview(chosen, color, attributes.side)
        ) : (0, import_element.createElement)(
          Placeholder,
          { icon: "feedback", label: (0, import_i18n.__)("Evo Support form", "evo-support"), instructions: forms.length ? (0, import_i18n.__)("Pick the form this page shows. Each sending opens a ticket or a chat.", "evo-support") : (0, import_i18n.__)("Make a form in Evo Support, Settings, Forms first.", "evo-support") },
          forms.length ? picker : null
        )
      );
    },
    save: () => null
  });
})();
