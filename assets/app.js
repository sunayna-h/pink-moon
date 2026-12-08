/* PeriodTracker — front-end enhancements (vanilla JS, no dependencies).
   Themes (light/dark + color palettes), Bangla/English, PWA install,
   animated backdrop, mobile nav, reveals, count-ups, tilt, table filter,
   SOS, and toasts. All motion respects reduced-motion. */
(function () {
  "use strict";
  var root = document.documentElement;
  var reduce = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var touch = window.matchMedia && window.matchMedia("(hover: none)").matches;
  var ls = { get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
             set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} } };

  var PALETTES = [
    { id: "rose", c: "#d55c86" }, { id: "berry", c: "#a855f7" }, { id: "ocean", c: "#0ea5b7" },
    { id: "forest", c: "#3f9d6b" }, { id: "sunset", c: "#f9743a" }, { id: "plum", c: "#9d4edd" },
    { id: "teal", c: "#0d9488" }, { id: "mono", c: "#64748b" },
    { id: "candy", c: "#ec4899" }, { id: "electric", c: "#6366f1" }, { id: "lime", c: "#65a30d" },
    { id: "tangerine", c: "#f97316" },
    { id: "blush", c: "#f7a8c4" }, { id: "mint", c: "#86ddc0" }, { id: "sky", c: "#9cc9f7" },
    { id: "butter", c: "#f6d271" }, { id: "lavender", c: "#c4b5fd" },
    { id: "cherry", c: "#e11d48" }, { id: "azure", c: "#2563eb" }, { id: "magenta", c: "#d946ef" },
    { id: "peach", c: "#fbb9a0" }, { id: "sage", c: "#a7d3b8" }, { id: "periwinkle", c: "#b9c2f5" }
  ];

  /* ---------------- i18n (nav + key labels) ---------------- */
  var I18N = { bn: {
    "Home": "হোম", "Dashboard": "ড্যাশবোর্ড", "Insights": "ইনসাইটস", "Cycles": "চক্র",
    "Symptoms": "উপসর্গ", "Activity": "কার্যকলাপ", "Reminders": "রিমাইন্ডার", "Community": "কমিউনিটি",
    "Together": "একসাথে", "Support": "সহায়তা", "Report": "রিপোর্ট", "Feedback": "মতামত",
    "More": "আরও", "E-books": "ই-বুক", "My profile": "আমার প্রোফাইল", "Edit my info": "তথ্য সম্পাদনা", "Log out": "লগ আউট",
    "Admin": "অ্যাডমিন", "Profile": "প্রোফাইল", "Logout": "লগআউট", "Login": "লগইন", "Register": "রেজিস্টার", "Features": "ফিচার",
    "Get Started →": "শুরু করুন →", "I already have an account": "আমার অ্যাকাউন্ট আছে",
    "📲 Download the app": "📲 অ্যাপ ডাউনলোড করুন", "🆘 Need help now?": "🆘 এখন সাহায্য দরকার?"
  }};
  function applyLang(l) {
    root.setAttribute("lang", l === "bn" ? "bn" : "en");
    var dict = l === "bn" ? I18N.bn : null;
    document.querySelectorAll("[data-i18n]").forEach(function (el) {
      var k = el.getAttribute("data-i18n");
      el.textContent = (dict && dict[k]) ? dict[k] : k;
    });
    ls.set("pt-lang", l);
  }

  /* ---------------- theme / palette bootstrap (before paint) ---------------- */
  (function initTheme() {
    var t = ls.get("pt-theme");
    if (!t && window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches) t = "dark";
    if (t) root.setAttribute("data-theme", t);
    root.setAttribute("data-palette", ls.get("pt-palette") || "rose");
  })();
  function applyTheme(t) { root.setAttribute("data-theme", t); ls.set("pt-theme", t); }
  function applyPalette(p) { root.setAttribute("data-palette", p); ls.set("pt-palette", p); }

  /* ---------------- Loading splash (blooming flower) ---------------- */
  (function () {
    var loader = document.querySelector(".pt-loader");
    if (!loader) return;
    // Show the centred bloom splash once per browser session — not on every
    // page navigation (repeating it on each click felt weird / flashed).
    var seen = false;
    try { seen = sessionStorage.getItem("pt-splashed") === "1"; } catch (e) {}
    if (seen) { loader.classList.add("hide"); return; }
    try { sessionStorage.setItem("pt-splashed", "1"); } catch (e) {}
    var started = Date.now();
    function hide() {
      var bar = loader.querySelector(".pt-bar span");
      if (bar) bar.style.width = "100%";
      var wait = Math.max(0, 650 - (Date.now() - started)); // let the bloom be seen
      setTimeout(function () { loader.classList.add("hide"); }, wait);
    }
    if (document.readyState === "complete") hide();
    else window.addEventListener("load", hide);
  })();

  var deferredPrompt = null;
  window.addEventListener("beforeinstallprompt", function (e) {
    e.preventDefault(); deferredPrompt = e;
    document.querySelectorAll(".js-install").forEach(function (b) { b.hidden = false; });
  });

  document.addEventListener("DOMContentLoaded", function () {
    var header = document.querySelector("header");

    /* ---- Aurora backdrop ---- */
    if (!document.querySelector(".aurora")) {
      var a = document.createElement("div");
      a.className = "aurora"; a.setAttribute("aria-hidden", "true");
      a.innerHTML = "<span></span><span></span><span></span>";
      document.body.insertBefore(a, document.body.firstChild);
    }

    /* ---- Mobile nav toggle ---- */
    var nav = header && header.querySelector("nav");
    if (header && nav && !header.querySelector(".nav-toggle")) {
      var nb = document.createElement("button");
      nb.type = "button"; nb.className = "nav-toggle"; nb.setAttribute("aria-label", "Toggle menu");
      nb.innerHTML = "&#9776;";
      nb.addEventListener("click", function () { nav.classList.toggle("open"); });
      nav.parentNode.insertBefore(nb, nav);
    }

    /* ---- Settings popover (appearance / colour / language) ---- */
    if (header && !header.querySelector(".settings-btn")) {
      var sb = document.createElement("button");
      sb.type = "button"; sb.className = "settings-btn"; sb.setAttribute("aria-label", "Settings"); sb.textContent = "⚙️";

      var panel = document.createElement("div");
      panel.className = "settings-panel"; panel.hidden = true;
      var curTheme = root.getAttribute("data-theme") === "dark" ? "dark" : "light";
      var curPal = root.getAttribute("data-palette") || "rose";
      var curLang = ls.get("pt-lang") || "en";

      panel.innerHTML =
        '<h4>Appearance</h4><div class="seg" data-seg="theme">' +
          '<button data-v="light">☀️ Light</button><button data-v="dark">🌙 Dark</button></div>' +
        '<h4>Colour</h4><div class="swatches">' +
          PALETTES.map(function (p) { return '<button class="swatch" data-pal="' + p.id + '" style="background:' + p.c + '" aria-label="' + p.id + '"></button>'; }).join("") +
        '</div>' +
        '<h4>Language</h4><div class="seg" data-seg="lang">' +
          '<button data-v="en">EN</button><button data-v="bn">বাংলা</button></div>' +
        (header.dataset.auth === "1" ?
          '<h4>Account</h4><div class="settings-account">' +
            '<a href="account.php?tab=avatar"><span data-i18n="My profile">My profile</span></a>' +
            '<a href="account.php?tab=info"><span data-i18n="Edit my info">Edit my info</span></a>' +
          '</div><button type="button" class="btn settings-logout" onclick="location.href=\'logout.php\'" data-i18n="Log out">Log out</button>'
          : '');

      function sync() {
        panel.querySelectorAll('[data-seg="theme"] button').forEach(function (b) { b.classList.toggle("on", b.getAttribute("data-v") === (root.getAttribute("data-theme") || "light")); });
        panel.querySelectorAll('[data-seg="lang"] button').forEach(function (b) { b.classList.toggle("on", b.getAttribute("data-v") === (ls.get("pt-lang") || "en")); });
        panel.querySelectorAll(".swatch").forEach(function (b) { b.classList.toggle("on", b.getAttribute("data-pal") === (root.getAttribute("data-palette") || "rose")); });
      }
      panel.querySelectorAll('[data-seg="theme"] button').forEach(function (b) { b.addEventListener("click", function () { applyTheme(b.getAttribute("data-v")); sync(); }); });
      panel.querySelectorAll('[data-seg="lang"] button').forEach(function (b) { b.addEventListener("click", function () { applyLang(b.getAttribute("data-v")); sync(); }); });
      panel.querySelectorAll(".swatch").forEach(function (b) { b.addEventListener("click", function () { applyPalette(b.getAttribute("data-pal")); sync(); }); });

      sb.addEventListener("click", function (e) { e.stopPropagation(); panel.hidden = !panel.hidden; sync(); });
      document.addEventListener("click", function (e) { if (!panel.hidden && !panel.contains(e.target) && e.target !== sb) panel.hidden = true; });

      header.appendChild(sb);
      document.body.appendChild(panel);
    }

    /* ---- Client-side image compression (so photos fit the upload limit) ---- */
    document.querySelectorAll('input[type="file"][data-compress]').forEach(function (input) {
      input.addEventListener("change", function () {
        var file = input.files && input.files[0];
        if (!file || !/^image\//.test(file.type)) return;
        if (file.size < 900 * 1024) return; // already small enough
        var url = URL.createObjectURL(file), img = new Image();
        img.onload = function () {
          URL.revokeObjectURL(url);
          var max = 1280, w = img.width, h = img.height;
          if (w > max || h > max) { if (w >= h) { h = Math.round(h * max / w); w = max; } else { w = Math.round(w * max / h); h = max; } }
          var canvas = document.createElement("canvas"); canvas.width = w; canvas.height = h;
          try { canvas.getContext("2d").drawImage(img, 0, 0, w, h); } catch (e) { return; }
          canvas.toBlob(function (blob) {
            if (!blob || blob.size >= file.size) return; // keep original if not smaller
            try {
              var nf = new File([blob], (file.name.replace(/\.\w+$/, "") || "photo") + ".jpg", { type: "image/jpeg" });
              var dt = new DataTransfer(); dt.items.add(nf); input.files = dt.files;
            } catch (e) {}
          }, "image/jpeg", 0.82);
        };
        img.onerror = function () { URL.revokeObjectURL(url); };
        img.src = url;
      });
    });

    /* ---- Scroll reveal ---- */
    var reveals = document.querySelectorAll(".reveal");
    if (reveals.length) {
      if (reduce || !("IntersectionObserver" in window)) { reveals.forEach(function (el) { el.classList.add("in"); }); }
      else {
        var io = new IntersectionObserver(function (es) {
          es.forEach(function (e) { if (e.isIntersecting) { var el = e.target, i = Array.prototype.indexOf.call(el.parentNode.children, el); el.style.transitionDelay = Math.min(i * 80, 400) + "ms"; el.classList.add("in"); io.unobserve(el); } });
        }, { threshold: 0.12 });
        reveals.forEach(function (el) { io.observe(el); });
      }
    }

    /* ---- Count-up ---- */
    document.querySelectorAll("[data-count]").forEach(function (el) {
      var target = parseFloat(el.getAttribute("data-count")); if (isNaN(target)) return;
      if (reduce) { el.textContent = target.toLocaleString(); return; }
      var suffix = el.getAttribute("data-suffix") || "", dur = 1400, start = null;
      function step(ts) { if (!start) start = ts; var p = Math.min((ts - start) / dur, 1), e = 1 - Math.pow(1 - p, 3); el.textContent = Math.round(target * e).toLocaleString() + suffix; if (p < 1) requestAnimationFrame(step); }
      requestAnimationFrame(step);
    });

    /* ---- Tilt ---- */
    if (!reduce && !touch) {
      document.querySelectorAll("[data-tilt]").forEach(function (card) {
        card.addEventListener("mousemove", function (e) { var r = card.getBoundingClientRect(), px = (e.clientX - r.left) / r.width - 0.5, py = (e.clientY - r.top) / r.height - 0.5; card.style.transform = "perspective(700px) rotateX(" + (-py * 6) + "deg) rotateY(" + (px * 6) + "deg) translateY(-6px)"; });
        card.addEventListener("mouseleave", function () { card.style.transform = ""; });
      });
    }

    /* ---- Instant table filter ---- */
    document.querySelectorAll("[data-filter]").forEach(function (input) {
      var table = document.querySelector(input.getAttribute("data-filter")); if (!table) return;
      input.addEventListener("input", function () {
        var q = input.value.trim().toLowerCase();
        table.querySelectorAll("tr").forEach(function (row) { if (row.querySelector("th")) return; row.style.display = row.textContent.toLowerCase().indexOf(q) !== -1 ? "" : "none"; });
      });
    });

    /* ---- Phase productivity to-do checkboxes (date-keyed → fresh each day) ---- */
    document.querySelectorAll(".todo-check").forEach(function (cb) {
      var k = cb.getAttribute("data-key");
      if (ls.get(k) === "1") { cb.checked = true; var li0 = cb.closest("li"); if (li0) li0.classList.add("done"); }
      cb.addEventListener("change", function () {
        ls.set(k, cb.checked ? "1" : "0");
        var li = cb.closest("li"); if (li) li.classList.toggle("done", cb.checked);
      });
    });

    /* ---- Your own to-do items (persist until removed) ---- */
    var todoAddForm = document.getElementById("todoAddForm");
    var todoList = document.getElementById("todoList");
    if (todoAddForm && todoList) {
      var CKEY = "pt-todo-custom";
      function loadCustom() { try { return JSON.parse(ls.get(CKEY) || "[]"); } catch (e) { return []; } }
      function saveCustom(a) { ls.set(CKEY, JSON.stringify(a)); }
      function renderCustom() {
        todoList.querySelectorAll("li.custom").forEach(function (li) { li.remove(); });
        var arr = loadCustom();
        arr.forEach(function (item, idx) {
          var li = document.createElement("li"); li.className = "custom" + (item.done ? " done" : "");
          var label = document.createElement("label");
          var cb = document.createElement("input"); cb.type = "checkbox"; cb.checked = !!item.done;
          cb.addEventListener("change", function () { var a = loadCustom(); if (a[idx]) { a[idx].done = cb.checked; saveCustom(a); } li.classList.toggle("done", cb.checked); });
          var span = document.createElement("span"); span.textContent = item.text;
          label.appendChild(cb); label.appendChild(span);
          var del = document.createElement("button"); del.type = "button"; del.className = "todo-del"; del.setAttribute("aria-label", "Remove"); del.textContent = "✕";
          del.addEventListener("click", function () { var a = loadCustom(); a.splice(idx, 1); saveCustom(a); renderCustom(); });
          li.appendChild(label); li.appendChild(del);
          todoList.appendChild(li);
        });
      }
      todoAddForm.addEventListener("submit", function (e) {
        e.preventDefault();
        var inp = document.getElementById("todoAddInput");
        var v = (inp.value || "").trim(); if (!v) return;
        var arr = loadCustom(); arr.push({ text: v, done: false }); saveCustom(arr);
        inp.value = ""; renderCustom();
      });
      renderCustom();
    }

    /* ---- Emoji + sticker picker for [data-emoji] fields ---- */
    var EMOJI = ["😊","😂","🥰","😍","😢","😮","😅","🤗","😴","🤔","👍","🙏","💪","🎉","🔥","✨","💜","💗","🌸","🌈","☕","🍫","🌙","☀️","🥳","😎","🤍","🌻"];
    var STICKERS = ["🎉","💐","🌸","💜","🫂","✨","🌈","🦋","🌷","💫","🐣","🍀","🧸","🌙","🌟","🍰"];
    function insertAtCursor(field, text) {
      var s = field.selectionStart || 0, e = field.selectionEnd || 0, v = field.value;
      field.value = v.slice(0, s) + text + v.slice(e); field.focus();
      var p = s + text.length; try { field.setSelectionRange(p, p); } catch (x) {}
    }
    document.querySelectorAll("[data-emoji]").forEach(function (field) {
      if (field.dataset.emojiReady) return; field.dataset.emojiReady = "1";
      var wrap = document.createElement("div"); wrap.className = "emoji-wrap";
      field.parentNode.insertBefore(wrap, field); wrap.appendChild(field);
      var btn = document.createElement("button"); btn.type = "button"; btn.className = "emoji-btn"; btn.setAttribute("aria-label", "Emoji"); btn.textContent = "😊"; wrap.appendChild(btn);
      var pop = document.createElement("div"); pop.className = "emoji-pop"; pop.hidden = true;
      pop.innerHTML = '<div class="emoji-tabs"><button type="button" class="on" data-t="e">Emoji</button><button type="button" data-t="s">Stickers</button></div><div class="emoji-grid"></div>';
      wrap.appendChild(pop);
      var grid = pop.querySelector(".emoji-grid");
      function fill(list, big) { grid.innerHTML = ""; grid.classList.toggle("big", !!big); list.forEach(function (em) { var b = document.createElement("button"); b.type = "button"; b.textContent = em; b.addEventListener("click", function () { insertAtCursor(field, em); }); grid.appendChild(b); }); }
      fill(EMOJI, false);
      pop.querySelectorAll(".emoji-tabs button").forEach(function (tb) { tb.addEventListener("click", function () { pop.querySelectorAll(".emoji-tabs button").forEach(function (x) { x.classList.remove("on"); }); tb.classList.add("on"); fill(tb.getAttribute("data-t") === "s" ? STICKERS : EMOJI, tb.getAttribute("data-t") === "s"); }); });
      btn.addEventListener("click", function (e) { e.stopPropagation(); pop.hidden = !pop.hidden; });
      document.addEventListener("click", function (e) { if (!pop.hidden && !wrap.contains(e.target)) pop.hidden = true; });
    });

    /* ---- SOS ---- */
    if (header && !document.querySelector(".sos-fab")) {
      var fab = document.createElement("button");
      fab.type = "button"; fab.className = "sos-fab"; fab.setAttribute("data-i18n", "🆘 Need help now?"); fab.textContent = "🆘 Need help now?";
      var ov = document.createElement("div"); ov.className = "sos-overlay"; ov.hidden = true;
      ov.innerHTML = '<div class="sos-modal" role="dialog" aria-modal="true" aria-label="Crisis support">' +
        '<h3>You are not alone 💜</h3><p>If you are struggling, reaching out helps. These lines offer free, confidential support.</p>' +
        '<div class="sos-line"><span>Kaan Pete Roi — emotional support</span><span class="sos-num">09612-119911</span></div>' +
        '<div class="sos-line"><span>National Emergency (Bangladesh)</span><span class="sos-num">999</span></div>' +
        '<div class="sos-line"><span>Connect with a psychiatrist</span><span class="sos-num"><a href="support.php">Support page →</a></span></div>' +
        '<p class="sos-note">If you are in immediate danger, call your local emergency number. Please confirm helpline numbers for your region.</p>' +
        '<button type="button" class="btn sos-close">Close</button></div>';
      fab.addEventListener("click", function () { ov.hidden = false; });
      ov.addEventListener("click", function (e) { if (e.target === ov) ov.hidden = true; });
      ov.querySelector(".sos-close").addEventListener("click", function () { ov.hidden = true; });
      document.addEventListener("keydown", function (e) { if (e.key === "Escape") ov.hidden = true; });
      document.body.appendChild(fab); document.body.appendChild(ov);
    }

    /* ---- PWA: manifest link, icons, service worker, install ---- */
    if (!document.querySelector('link[rel="manifest"]')) {
      var m = document.createElement("link"); m.rel = "manifest"; m.href = "manifest.json"; document.head.appendChild(m);
      var tc = document.createElement("meta"); tc.name = "theme-color"; tc.content = "#d55c86"; document.head.appendChild(tc);
      var ai = document.createElement("link"); ai.rel = "apple-touch-icon"; ai.href = "assets/icon-192.png"; document.head.appendChild(ai);
    }
    /* ---- Favicon: the flower logo in the browser tab ---- */
    if (!document.querySelector('link[rel="icon"]')) {
      var favSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#d55c86"/><stop offset="1" stop-color="#9a86f0"/></linearGradient></defs><rect x="2" y="2" width="36" height="36" rx="10" fill="url(#g)"/><g fill="#fff"><circle cx="20" cy="12" r="4.1"/><circle cx="27.6" cy="17.5" r="4.1"/><circle cx="24.7" cy="26.5" r="4.1"/><circle cx="15.3" cy="26.5" r="4.1"/><circle cx="12.4" cy="17.5" r="4.1"/></g><circle cx="20" cy="20" r="3.6" fill="#fff"/><circle cx="20" cy="20" r="1.9" fill="url(#g)"/></svg>';
      var fav = document.createElement("link"); fav.rel = "icon"; fav.type = "image/svg+xml";
      fav.href = "data:image/svg+xml," + encodeURIComponent(favSvg); document.head.appendChild(fav);
      var favP = document.createElement("link"); favP.rel = "alternate icon"; favP.href = "assets/icon-192.png"; document.head.appendChild(favP);
    }
    if ("serviceWorker" in navigator) {
      window.addEventListener("load", function () { navigator.serviceWorker.register("sw.js").catch(function () {}); });
    }
    // install buttons anywhere on the page
    document.querySelectorAll(".js-install").forEach(function (btn) {
      if (deferredPrompt) btn.hidden = false;
      btn.addEventListener("click", function () {
        if (deferredPrompt) { deferredPrompt.prompt(); deferredPrompt = null; }
        else { showInstallHelp(); }
      });
    });

    applyLang(ls.get("pt-lang") || "en");
  });

  /* ---- Install instructions modal (for iOS / unsupported) ---- */
  function showInstallHelp() {
    var ov = document.createElement("div"); ov.className = "sos-overlay";
    ov.innerHTML = '<div class="sos-modal"><h3>📲 Install PeriodTracker</h3>' +
      '<p>Add it to your home screen for a full-screen, app-like experience:</p>' +
      '<div class="sos-line"><span><strong>Android</strong> (Chrome)</span><span>Menu ⋮ → “Install app”</span></div>' +
      '<div class="sos-line"><span><strong>iPhone / iPad</strong> (Safari)</span><span>Share → “Add to Home Screen”</span></div>' +
      '<div class="sos-line"><span><strong>Windows / Mac</strong> (Chrome/Edge)</span><span>Install icon ⊕ in the address bar</span></div>' +
      '<p class="sos-note">Works offline once installed. It’s the same secure app, just on your home screen.</p>' +
      '<button type="button" class="btn sos-close">Got it</button></div>';
    ov.addEventListener("click", function (e) { if (e.target === ov) ov.remove(); });
    ov.querySelector(".sos-close").addEventListener("click", function () { ov.remove(); });
    document.body.appendChild(ov);
  }
  window.showInstallHelp = showInstallHelp;

  /* ---- Toast ---- */
  window.showToast = function (title, body) {
    var wrap = document.getElementById("toast-wrap");
    if (!wrap) { wrap = document.createElement("div"); wrap.id = "toast-wrap"; document.body.appendChild(wrap); }
    var t = document.createElement("div"); t.className = "toast"; t.innerHTML = "<b>" + title + "</b><br>" + body; wrap.appendChild(t);
    setTimeout(function () { t.style.transition = "opacity .4s ease, transform .4s ease"; t.style.opacity = "0"; t.style.transform = "translateY(8px)"; setTimeout(function () { t.remove(); }, 400); }, 6000);
  };

  /* ---- Professional confirm modal (window.ptConfirm) ---- */
  window.ptConfirm = function (opts, onOk) {
    opts = opts || {};
    var ov = document.createElement("div"); ov.className = "pt-modal-overlay";
    var modal = document.createElement("div"); modal.className = "pt-modal"; modal.setAttribute("role", "dialog"); modal.setAttribute("aria-modal", "true");
    modal.innerHTML =
      '<div class="pt-modal-ic">' + (opts.danger ? "🗑️" : "❓") + '</div>' +
      '<h3></h3><p></p>' +
      '<div class="pt-modal-actions">' +
        '<button type="button" class="btn btn-ghost pt-modal-cancel"></button>' +
        '<button type="button" class="btn pt-modal-ok' + (opts.danger ? " danger" : "") + '"></button>' +
      '</div>';
    modal.querySelector("h3").textContent = opts.title || "Are you sure?";
    modal.querySelector("p").textContent = opts.message || "";
    modal.querySelector(".pt-modal-cancel").textContent = opts.cancelText || "Cancel";
    modal.querySelector(".pt-modal-ok").textContent = opts.okText || "Confirm";
    ov.appendChild(modal);
    function close() { ov.classList.remove("in"); document.removeEventListener("keydown", onKey); setTimeout(function () { if (ov.parentNode) ov.parentNode.removeChild(ov); }, 200); }
    function onKey(e) { if (e.key === "Escape") close(); }
    modal.querySelector(".pt-modal-cancel").addEventListener("click", close);
    modal.querySelector(".pt-modal-ok").addEventListener("click", function () { close(); if (typeof onOk === "function") onOk(); });
    ov.addEventListener("click", function (e) { if (e.target === ov) close(); });
    document.addEventListener("keydown", onKey);
    document.body.appendChild(ov);
    requestAnimationFrame(function () { ov.classList.add("in"); });
    var ok = modal.querySelector(".pt-modal-ok"); if (ok) ok.focus();
  };

  /* Any form with [data-confirm] gets the modal (community's own fp-del is handled there) */
  document.addEventListener("submit", function (e) {
    var form = e.target;
    if (!form || !form.matches || !form.matches("form[data-confirm]")) return;
    if (form.dataset.ptConfirmed === "1") return;
    if (form.classList.contains("fp-del")) return;
    e.preventDefault();
    window.ptConfirm({
      title: form.getAttribute("data-confirm-title") || "Are you sure?",
      message: form.getAttribute("data-confirm") || "",
      okText: form.getAttribute("data-confirm-ok") || "Confirm",
      danger: form.hasAttribute("data-confirm-danger")
    }, function () { form.dataset.ptConfirmed = "1"; if (form.requestSubmit) form.requestSubmit(); else form.submit(); });
  }, true);

  /* ---- Reminders: check on EVERY page (when logged in), toast + chime ---- */
  (function reminders() {
    // only when logged in — nav sets <header data-auth="1"> (bell also present)
    if (!document.querySelector('header[data-auth="1"]') && !document.querySelector('.nav-bell')) return;
    var actx = null;
    function ensureAudio() {
      try { var AC = window.AudioContext || window.webkitAudioContext; if (AC && !actx) actx = new AC();
            if (actx && actx.state === "suspended") actx.resume(); } catch (e) {}
    }
    document.addEventListener("pointerdown", ensureAudio);
    document.addEventListener("keydown", ensureAudio);
    function chime() {
      ensureAudio(); if (!actx) return;
      try {
        [880, 1175, 1568].forEach(function (f, i) {
          var o = actx.createOscillator(), g = actx.createGain();
          o.type = "sine"; o.frequency.value = f; o.connect(g); g.connect(actx.destination);
          var t = actx.currentTime + i * 0.16;
          g.gain.setValueAtTime(0.0001, t);
          g.gain.exponentialRampToValueAtTime(0.28, t + 0.02);
          g.gain.exponentialRampToValueAtTime(0.0001, t + 0.4);
          o.start(t); o.stop(t + 0.42);
        });
      } catch (e) {}
    }
    function check() {
      fetch("dashboard.php?action=check_reminders", { credentials: "same-origin" })
        .then(function (r) { return r.ok ? r.json() : []; })
        .then(function (list) {
          if (!Array.isArray(list) || !list.length) return;
          chime();
          list.forEach(function (rem) {
            if (window.showToast) window.showToast("⏰ Reminder: " + (rem.type || "Reminder"), "Scheduled for " + (rem.date_time || ""));
          });
        }).catch(function () {});
    }
    setTimeout(check, 2500);
    setInterval(check, 25000);
  })();
})();
