/* Zythex v3: the same falling particles as the new pages, on pages still drawn by the parent theme
   (cart, checkout, account). Behind the content; CSS animation only; off for reduced motion; paused in background tabs. */
(function () {
  if (!window.matchMedia || matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  var mobile = matchMedia("(max-width: 767px)").matches;
  var c = mobile ? { n: 32, s: [2, 4.5], d: [6, 15], o: [0.22, 0.4] } : { n: 64, s: [2, 5], d: [6, 15], o: [0.22, 0.42] };
  var colors = ["#0E7F7A", "#0E7F7A", "#127A72", "#3AA79E", "#3AA79E", "#8FD9CF", "#BFF0E8", "#FFFFFF"], speck = "#0B2A2C";
  var seed = 29 + (mobile ? 1 : 0);
  function r() { seed = (seed * 1664525 + 1013904223) >>> 0; return seed / 4294967296; }
  function lerp(a, t) { return a[0] + (a[1] - a[0]) * t; }
  var st = document.createElement("style");
  st.textContent = ".zx3p{position:fixed;inset:0;pointer-events:none;overflow:hidden;z-index:30;container-type:size}" +
    ".zx3p i{position:absolute;top:-8px;border-radius:999px;opacity:0;will-change:transform,opacity;animation:zx3fall linear infinite}" +
    ".zx3p.off i{animation-play-state:paused}" +
    "@keyframes zx3fall{0%{transform:translate3d(0,0,0);opacity:0}8%{opacity:var(--o)}88%{opacity:var(--o)}100%{transform:translate3d(var(--dx),calc(100cqh + 16px),0);opacity:0}}";
  document.head.appendChild(st);
  var box = document.createElement("div"); box.className = "zx3p"; box.setAttribute("aria-hidden", "true");
  for (var i = 0; i < c.n; i++) {
    var sp = r() < 0.25, size = sp ? lerp([1, 2], r()) : lerp(c.s, r()), dur = lerp(c.d, r());
    var col = sp ? speck : colors[Math.floor(r() * colors.length)], op = sp ? lerp(c.o, r()) * 0.6 : lerp(c.o, r());
    var e = document.createElement("i");
    e.style.cssText = "left:" + (r() * 100) + "%;width:" + size + "px;height:" + (sp ? size * 0.8 : size) + "px;background:" + col +
      ";animation-duration:" + dur + "s;animation-delay:" + (-r() * dur) + "s;--o:" + op + ";--dx:" + ((r() - 0.5) * 48) + "px" +
      (sp || size < 2.5 ? "" : ";box-shadow:0 0 " + size * 2 + "px " + col);
    box.appendChild(e);
  }
  document.body.appendChild(box);
  document.addEventListener("visibilitychange", function () { box.classList.toggle("off", document.hidden); });
})();
