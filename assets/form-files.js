/*! Evo Support, the files of a form of Evo Support, readable. Built with esbuild from the TypeScript of the plugin, each part under a line naming the file it comes from. Sites load the minified copy beside it, form-files.min.js. It includes: @wordplus/realtime-ui 1.2.0, MIT License, Copyright (c) 2026 WordPlus. */
"use strict";
(() => {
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

  // ── packages/widget/src/form/files.ts
  var glyph = (size, d) => `<svg viewBox="0 0 24 24" width="${size}" height="${size}" fill="none" stroke="currentColor" stroke-width="${Math.max(1.6, Math.min(2.9, 1.15 * 24 / size))}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${d}"></path></svg>`;
  var X = glyph(12, "M18 6 6 18M6 6l12 12");
  var CLIP = glyph(18, "m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48");
  var make = (tag, className, text) => {
    const el = document.createElement(tag);
    el.className = className;
    if (text !== void 0) el.textContent = text;
    return el;
  };
  function chip(file, words, remove) {
    var _a, _b, _c;
    const kind = kindOf(file.type, file.name);
    const box = make("div", "wps-staged-chip");
    box.dataset.kind = kind;
    box.dataset.status = file.status;
    const body = make("span", "wps-staged-chip__body");
    const name = make("span", "wps-staged-chip__name", file.name);
    name.title = file.name;
    const percent = Math.round(file.progress * 100);
    const state = make("span", "wps-staged-chip__status", file.status === "error" ? file.error || words.uploadFailed || "" : file.status === "done" ? (_a = words.ready) != null ? _a : "" : ((_b = words.uploading) != null ? _b : "%s%%").replace("%s", String(percent)).replace("%%", "%"));
    if (file.status === "uploading") state.dataset.numeric = "1";
    body.append(name, state);
    box.append(make("span", "wps-staged-chip__badge", badgeOf(file.name, kind)), body);
    if (file.status === "uploading") {
      const bar = make("span", "wps-staged-chip__progress");
      bar.style.width = percent + "%";
      box.appendChild(bar);
    }
    const x = make("span", "wps-btn wps-staged-chip__remove");
    x.setAttribute("role", "button");
    x.tabIndex = 0;
    x.setAttribute("aria-label", (_c = words.removeFile) != null ? _c : "");
    x.innerHTML = X;
    x.addEventListener("click", () => remove == null ? void 0 : remove());
    x.addEventListener("keydown", (event) => {
      if (event.key !== "Enter" && event.key !== " ") return;
      event.preventDefault();
      x.click();
    });
    box.appendChild(x);
    return box;
  }
  function strip(words) {
    var _a;
    const box = make("div", "wps-attachments-dropzone");
    box.dataset.over = "1";
    box.innerHTML = CLIP;
    box.appendChild(make("span", "wps-attachments-dropzone__title", (_a = words.drop) != null ? _a : ""));
    return box;
  }
  var upload = (route, pick, file, progress, signal) => new Promise((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    xhr.open("POST", route);
    xhr.upload.onprogress = (event) => {
      if (event.lengthComputable && event.total > 0) progress(event.loaded / event.total);
    };
    xhr.onload = () => {
      let answer = null;
      try {
        answer = JSON.parse(xhr.responseText);
      } catch {
      }
      if (xhr.status >= 200 && xhr.status < 300 && answer && (typeof answer.id === "number" || typeof answer.id === "string") && String(answer.id) !== "") {
        resolve({ id: String(answer.id) });
        return;
      }
      const words = answer == null ? void 0 : answer.error;
      reject(new Error(typeof words === "string" && words.length <= 160 ? words : ""));
    };
    xhr.onerror = () => reject(new Error(""));
    xhr.onabort = () => reject(new DOMException("Removed", "AbortError"));
    signal.addEventListener("abort", () => xhr.abort(), { once: true });
    const form = new FormData();
    form.append("room", pick);
    form.append("file", file, file.name);
    xhr.send(form);
  });
  window.evoSupportFormFiles = { chip, strip, upload };
})();
