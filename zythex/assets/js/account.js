/* Zythex Labs: account + partner dashboard helpers */
(function () {
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };

  /* sign in / create account tabs */
  var box = $(".zxau");
  if (box && $(".zxa-tabs", box)) {
    var setTab = function (t, focus) {
      box.setAttribute("data-tab", t);
      $$(".zxa-tabs [role=tab]", box).forEach(function (b) { b.setAttribute("aria-selected", b.dataset.t === t ? "true" : "false"); });
      $("#zxa-p1").hidden = t !== "signin";
      $("#zxa-p2").hidden = t !== "register";
      try { history.replaceState(null, "", location.pathname + (t === "register" ? "?tab=register" : "") + location.hash); } catch (e) {}
      if (focus) { var f = $(t === "register" ? "#zx_first" : "#username"); if (f) f.focus(); }
    };
    $$("[data-t]", box).forEach(function (b) { b.addEventListener("click", function () { setTab(b.dataset.t, true); }); });
    $(".zxa-tabs", box).addEventListener("keydown", function (e) {
      if (e.key === "ArrowRight" || e.key === "ArrowLeft") { var t = box.getAttribute("data-tab") === "signin" ? "register" : "signin"; setTab(t); $(".zxa-tabs [data-t=" + t + "]", box).focus(); }
    });
    /* quick checks before sending, so people see what's missing right away */
    var reg = $("#zxa-p2 form");
    if (reg) reg.addEventListener("submit", function (e) {
      var msg = [], first = $("#zx_first"), em = $("#reg_email"), pw = $("#reg_password"), ck = $("input[name=zx_ruo]", reg);
      $$(".zxa-err", reg).forEach(function (x) { x.remove(); });
      $(".zxa-req", reg).classList.remove("bad");
      var bad = function (el, t) { var p = document.createElement("p"); p.className = "zxa-err"; p.textContent = t; el.closest(".zxa-f").appendChild(p); msg.push(el); };
      if (!first.value.trim()) bad(first, "Enter your first name.");
      if (!/^\S+@\S+\.\S+$/.test(em.value.trim())) bad(em, "Enter a valid email.");
      if (pw.value.length < 8) bad(pw, "Use at least 8 characters.");
      if (!ck.checked) { $(".zxa-req", reg).classList.add("bad"); msg.push(ck); }
      if (msg.length) { e.preventDefault(); msg[0].focus(); return; }
      var go = $(".zxa-go", reg); go.disabled = false; go.querySelector("span").textContent = "Creating your account…";
    });
    var log = $("#zxa-p1 form");
    if (log) log.addEventListener("submit", function () { var go = $(".zxa-go", log); go.querySelector("span").textContent = "Signing in…"; });
  }

  /* show / hide password */
  document.addEventListener("click", function (e) {
    var b = e.target.closest(".zxa-eye"); if (!b) return;
    var i = b.parentNode.querySelector("input"); var on = i.type === "password";
    i.type = on ? "text" : "password"; b.setAttribute("aria-pressed", on ? "true" : "false"); b.setAttribute("aria-label", on ? "Hide password" : "Show password");
  });

  /* password strength bar */
  $$("input[autocomplete=new-password]").forEach(function (pw) {
    var f = pw.closest(".zxa-f"); if (!f) return; var bar = $(".zxa-pw", f), hint = $(".zxa-hint", f);
    if (!bar) return;
    pw.addEventListener("input", function () {
      var v = pw.value, s = 0;
      if (v.length >= 8) s++; if (v.length >= 12) s++; if (/[A-Z]/.test(v) && /[a-z]/.test(v)) s++; if (/\d/.test(v) && /[^A-Za-z0-9]/.test(v)) s++;
      if (v.length && v.length < 8) s = 1;
      bar.setAttribute("data-s", v ? Math.max(1, s) : 0);
      hint.textContent = !v ? "Use 8 or more characters." : v.length < 8 ? (8 - v.length) + " more character" + (8 - v.length === 1 ? "" : "s") + " needed." : s >= 3 ? "Strong password." : "Good. Longer or mixed characters make it stronger.";
    });
  });

  /* copy buttons on the partner dashboard */
  document.addEventListener("click", function (e) {
    var b = e.target.closest("[data-zcopy]"); if (!b) return;
    var el = document.getElementById(b.getAttribute("data-zcopy")); if (!el) return;
    var t = el.value !== undefined && el.tagName === "INPUT" ? el.value : el.textContent;
    var lab = b.querySelector("span") || b, old = lab.textContent;
    var done = function () { b.classList.add("ok"); lab.textContent = "Copied"; setTimeout(function () { b.classList.remove("ok"); lab.textContent = old; }, 1600); };
    var fb = function () { var ta = document.createElement("textarea"); ta.value = t; ta.style.position = "fixed"; ta.style.opacity = "0"; document.body.appendChild(ta); ta.select(); try { document.execCommand("copy"); } catch (x) {} ta.remove(); done(); };
    try { navigator.clipboard.writeText(t).then(done, fb); } catch (x) { fb(); }
  });

  /* link builder: any page + your ref code */
  var lb = $("#zxd-lbs");
  if (lb) {
    var out = $("#zxd-lbo"), code = lb.getAttribute("data-code");
    var upd = function () { var u = lb.value; out.textContent = u + (u.indexOf("?") > -1 ? "&" : "?") + "ref=" + encodeURIComponent(code); };
    lb.addEventListener("change", upd); upd();
  }
})();
/* verify code: digits only, auto-submit at 6, resend countdown */
(function () {
  var c = document.getElementById("zx_code");
  if (c) c.addEventListener("input", function () {
    c.value = c.value.replace(/\D/g, "").slice(0, 6);
    if (c.value.length === 6) { var b = c.form.querySelector(".zxa-go span"); if (b) b.textContent = "Verifying…"; c.form.submit(); }
  });
  var r = document.getElementById("zxv-rs");
  if (r) { var w = +r.getAttribute("data-wait") || 0; if (w > 0) { var t = setInterval(function () { w--; if (w <= 0) { clearInterval(t); r.disabled = false; r.textContent = "send a new code"; } else r.textContent = "send a new code (" + w + "s)"; }, 1000); } }
})();
/* custom partner code: live "is it taken?" check */
(function () {
  [].forEach.call(document.querySelectorAll("[data-zxcode]"), function (inp) {
    var msg = document.getElementById(inp.getAttribute("aria-describedby")), t = null, last = "";
    var hint = msg ? msg.innerHTML : "";
    var check = function () {
      var v = inp.value; if (!v || !window.ZX || !ZX.ajax) { if (msg) { msg.className = "zxc-m"; msg.innerHTML = hint; } return; }
      if (v === last) return; last = v;
      if (v.length < 4) { msg.className = "zxc-m"; msg.textContent = "Use at least 4 letters or numbers."; return; }
      msg.className = "zxc-m"; msg.textContent = "Checking " + v + "…";
      var fd = new FormData(); fd.append("action", "zx_code_check"); fd.append("code", v);
      fetch(ZX.ajax, { method: "POST", body: fd, credentials: "same-origin" }).then(function (r) { return r.json(); }).then(function (d) {
        if (inp.value !== v) return;
        msg.className = "zxc-m " + (d.ok ? "good" : "bad"); msg.innerHTML = (d.ok ? "✓ " : "✕ ") + d.msg;
      }).catch(function () { msg.className = "zxc-m"; msg.innerHTML = hint; });
    };
    inp.addEventListener("input", function () {
      var p = inp.selectionStart, v = inp.value.toUpperCase().replace(/[^A-Z0-9]/g, "").slice(0, 15);
      if (v !== inp.value) { inp.value = v; try { inp.setSelectionRange(p, p); } catch (e) {} }
      clearTimeout(t); t = setTimeout(check, 350);
    });
    if (inp.value) check();
  });
})();
