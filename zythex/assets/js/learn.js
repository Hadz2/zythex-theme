/* Zythex Research Library: search suggestions, table of contents, reading progress, copy link,
   glossary filter, interactive certificate, reveal motion and (when switched on) anonymous reader counts. */
(function () {
  "use strict";
  var d = document, w = window, cfg = w.ZXL || {};
  var reduce = w.matchMedia && w.matchMedia("(prefers-reduced-motion: reduce)").matches;
  d.documentElement.classList.add("zxl-js");
  var $ = function (s, r) { return (r || d).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || d).querySelectorAll(s)); };
  var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; }); };

  function beacon(data) {
    if (!cfg.track || !cfg.ajax) return;
    var f = new FormData(); f.append("action", "zxl_hit");
    for (var k in data) f.append(k, data[k]);
    if (navigator.sendBeacon) navigator.sendBeacon(cfg.ajax, f); else fetch(cfg.ajax, { method: "POST", body: f, keepalive: true }).catch(function () {});
  }

  /* reveal on scroll */
  var rv = $$(".zxl-card, .zxl-fig, .zxl-take, .zxl-answer, .zxl-glossband-in, .zxl-gl-group");
  if (!reduce && "IntersectionObserver" in w) {
    var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add("is-in"); io.unobserve(e.target); } }); }, { rootMargin: "0px 0px -8% 0px" });
    rv.forEach(function (el, i) { if (el.getBoundingClientRect().top < innerHeight) return; el.classList.add("zxl-rv"); el.style.setProperty("--i", i % 3); io.observe(el); });
  }

  /* reading progress + table of contents */
  var bar = $(".zxl-progress span"), body = $(".zxl-prose");
  if (bar && body) {
    var main = $(".zxl-main"), tick = false;
    var upd = function () {
      tick = false;
      var r = main.getBoundingClientRect(), total = r.height - innerHeight * 0.6;
      bar.style.setProperty("--p", Math.max(0, Math.min(1, -r.top / Math.max(total, 1))).toFixed(4));
    };
    addEventListener("scroll", function () { if (!tick) { tick = true; requestAnimationFrame(upd); } }, { passive: true });
    upd();
  }
  var tocLinks = $$(".zxl-side .zxl-toc-l a");
  if (tocLinks.length && "IntersectionObserver" in w) {
    var map = {}; tocLinks.forEach(function (a) { map[a.getAttribute("href").slice(1)] = a; });
    var heads = Object.keys(map).map(function (id) { return d.getElementById(id); }).filter(Boolean);
    var on = function (id) { tocLinks.forEach(function (a) { a.classList.toggle("is-on", a === map[id]); }); };
    var tio = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) on(e.target.id); });
    }, { rootMargin: "-100px 0px -70% 0px" });
    heads.forEach(function (h) { tio.observe(h); });
  }
  $$(".zxl-toc-m a").forEach(function (a) { a.addEventListener("click", function () { var dt = a.closest("details"); if (dt) dt.open = false; }); });

  /* copy link */
  $$(".zxl-copy").forEach(function (b) {
    b.addEventListener("click", function () {
      var url = b.getAttribute("data-url") || location.href, em = b.querySelector("em");
      var done = function () { b.classList.add("is-done"); if (em) em.textContent = "Copied"; setTimeout(function () { b.classList.remove("is-done"); if (em) em.textContent = "Copy link"; }, 1800); };
      if (navigator.clipboard) navigator.clipboard.writeText(url).then(done, function () { prompt("Copy this link", url); });
      else prompt("Copy this link", url);
    });
  });

  /* search suggestions (library home and category pages carry the index) */
  var idxEl = $("#zxl-index"), form = $(".zxl-search[role=search]");
  if (form) {
    var input = $("input", form), box = $(".zxl-sug", form), rows = [], sel = -1, timer = 0, logged = "";
    try { rows = idxEl ? JSON.parse(idxEl.textContent) : []; } catch (e) { rows = []; }
    var norm = function (s) { return String(s).toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, ""); };
    var hl = function (t, q) { var i = norm(t).indexOf(q); return i < 0 ? esc(t) : esc(t.slice(0, i)) + "<mark>" + esc(t.slice(i, i + q.length)) + "</mark>" + esc(t.slice(i + q.length)); };
    var log = function (q) { if (q.length > 1 && q !== logged) { logged = q; beacon({ k: "search", q: q }); } };
    var render = function () {
      var q = norm(input.value.trim());
      if (!rows.length || q.length < 2) { box.hidden = true; return; }
      var words = q.split(/\s+/);
      var hits = rows.map(function (r) {
        var t = norm(r.t), hay = t + " " + norm(r.d) + " " + norm(r.k) + " " + norm(r.c), s = 0;
        for (var i = 0; i < words.length; i++) { if (hay.indexOf(words[i]) < 0) return null; if (t.indexOf(words[i]) >= 0) s += 3; }
        if (t.indexOf(q) === 0) s += 4;
        return { r: r, s: s };
      }).filter(Boolean).sort(function (a, b) { return b.s - a.s; }).slice(0, 7);
      sel = -1;
      box.innerHTML = hits.length ? hits.map(function (h, i) { return '<a role="option" id="zxl-s' + i + '" href="' + esc(h.r.u) + '"><small>' + esc(h.r.c) + "</small><b>" + hl(h.r.t, q) + "</b></a>"; }).join("")
        : "<p>No matches yet. Press Enter to search every article.</p>";
      box.hidden = false;
      clearTimeout(timer); timer = setTimeout(function () { log(q); }, 1600);
    };
    if (rows.length) {
      input.setAttribute("role", "combobox"); input.setAttribute("aria-autocomplete", "list"); input.setAttribute("aria-expanded", "false");
      input.addEventListener("input", function () { render(); input.setAttribute("aria-expanded", String(!box.hidden)); });
      input.addEventListener("focus", render);
      input.addEventListener("keydown", function (e) {
        var opts = $$("a", box);
        if (e.key === "ArrowDown" || e.key === "ArrowUp") {
          if (!opts.length) return; e.preventDefault();
          sel = (sel + (e.key === "ArrowDown" ? 1 : -1) + opts.length) % opts.length;
          opts.forEach(function (o, i) { o.setAttribute("aria-selected", String(i === sel)); });
          input.setAttribute("aria-activedescendant", opts[sel].id);
        } else if (e.key === "Enter" && sel >= 0 && opts[sel]) { e.preventDefault(); log(norm(input.value.trim())); location.href = opts[sel].href; }
        else if (e.key === "Escape") { box.hidden = true; input.setAttribute("aria-expanded", "false"); }
      });
      d.addEventListener("click", function (e) { if (!form.contains(e.target)) { box.hidden = true; input.setAttribute("aria-expanded", "false"); } });
    }
    form.addEventListener("submit", function () { log(norm(input.value.trim())); });
  }

  /* glossary filter */
  var gq = $("#zxl-gq");
  if (gq) {
    var items = $$(".zxl-gl-item"), groups = $$(".zxl-gl-group"), none = $(".zxl-gl-none"), gt = 0;
    gq.addEventListener("input", function () {
      var q = gq.value.trim().toLowerCase(), any = false;
      items.forEach(function (it) { var m = !q || it.getAttribute("data-term").indexOf(q) >= 0; it.hidden = !m; any = any || m; });
      groups.forEach(function (g) { g.hidden = !$$(".zxl-gl-item:not([hidden])", g).length; });
      if (none) none.hidden = any;
      clearTimeout(gt); gt = setTimeout(function () { if (q.length > 1) beacon({ k: "search", q: q }); }, 1600);
    });
    $$(".zxl-gl-anchor").forEach(function (a) { a.addEventListener("click", function (e) { e.stopPropagation(); }); });
    var letters = $$(".zxl-letters a");
    if (letters.length && "IntersectionObserver" in w) {
      var lio = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { var id = e.target.id; letters.forEach(function (a) { a.classList.toggle("is-on", a.getAttribute("href") === "#" + id); }); } }); }, { rootMargin: "-160px 0px -70% 0px" });
      groups.forEach(function (g) { lio.observe(g); });
    }
    if (location.hash) { var t = d.getElementById(location.hash.slice(1)); if (t) { var dt = t.querySelector("details"); if (dt) dt.open = true; } }
  }

  /* interactive certificate */
  $$(".zxl-coa").forEach(function (fig) {
    var data = {}; try { data = JSON.parse(fig.getAttribute("data-coa")); } catch (e) {}
    var keys = Object.keys(data), panel = $(".zxc-panel", fig), pt = $(".zxc-pt", fig), pd = $(".zxc-pd", fig), cur = -1;
    var btns = $$(".zxc-f", fig);
    var show = function (k, scroll) {
      if (!data[k]) return;
      cur = keys.indexOf(k);
      btns.forEach(function (b) { b.setAttribute("aria-pressed", String(b.getAttribute("data-k") === k)); });
      pt.textContent = data[k][0]; pd.textContent = data[k][1];
      panel.classList.remove("is-new"); void panel.offsetWidth; panel.classList.add("is-new");
      if (scroll) { var b = $('.zxc-f[data-k="' + k + '"]', fig); if (b && b.scrollIntoView) b.scrollIntoView({ block: "nearest", behavior: reduce ? "auto" : "smooth" }); }
    };
    btns.forEach(function (b) { b.addEventListener("click", function () { show(b.getAttribute("data-k")); }); });
    var next = $(".zxc-next", fig), prev = $(".zxc-prev", fig);
    if (next) next.addEventListener("click", function () { show(keys[(cur + 1) % keys.length], true); });
    if (prev) prev.addEventListener("click", function () { show(keys[(cur - 1 + keys.length) % keys.length], true); });
  });

  /* anonymous reader counts (only when switched on in wp-admin) */
  if (cfg.track && cfg.id) {
    var ref = d.referrer, src = "direct";
    try {
      if (ref) {
        var h = new URL(ref).hostname;
        if (h === location.hostname) src = "internal";
        else if (/google\.|bing\.|duckduckgo\.|yahoo\.|ecosia\.|yandex\.|baidu\.|brave\.|startpage\./.test(h)) src = "search";
        else if (/chatgpt\.com|openai\.com|perplexity\.ai|claude\.ai|gemini\.google|copilot\.microsoft/.test(h)) src = "ai";
        else if (/facebook\.|instagram\.|t\.co$|twitter\.|x\.com|linkedin\.|reddit\.|tiktok\.|youtube\.|pinterest\./.test(h)) src = "social";
        else src = "other";
      }
    } catch (e) {}
    var key = "zxl_seen_" + cfg.id, first = 0;
    try { if (!localStorage.getItem(key)) { first = 1; localStorage.setItem(key, "1"); } } catch (e) {}
    setTimeout(function () { beacon({ k: "view", id: cfg.id, src: src, first: first }); }, 1500);
    var active = 0, last = Date.now(), visible = !d.hidden, sent = false;
    var flush = function () { if (visible) active += Date.now() - last; last = Date.now(); };
    d.addEventListener("visibilitychange", function () {
      flush(); visible = !d.hidden;
      if (d.hidden && !sent) { sent = true; beacon({ k: "time", id: cfg.id, s: Math.round(active / 1000) }); }
    });
  }
})();
