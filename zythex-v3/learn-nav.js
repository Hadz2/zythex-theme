/* Research Library links in the v3 header, mobile menu and footer.
   The header and footer are drawn by the built site (Hadz2/zythex-v2, components/v3). Until "Learn" is added
   there and the site is rebuilt, this adds it after the page has started, and again whenever a menu is redrawn. */
(function () {
  "use strict";
  var d = document, LEARN = "/learn/";
  var LIB = [["Research Library", "/learn/"], ["Peptide Fundamentals", "/learn/category/peptide-fundamentals/"], ["Quality & Testing", "/learn/category/quality-testing/"], ["Compound Research", "/learn/category/compound-research/"], ["Laboratory Education", "/learn/category/laboratory-education/"], ["Industry & Transparency", "/learn/category/industry-transparency/"], ["Scientific Glossary", "/learn/glossary/"]];
  var here = location.pathname.indexOf(LEARN) === 0;

  function addMenuItems() {
    // every link list that offers Lab Results outside the footer: the desktop pill menu and the mobile menu
    var links = d.querySelectorAll('a[href="/lab-results/"]');
    for (var i = 0; i < links.length; i++) {
      var a = links[i], li = a.parentElement, ul = li && li.parentElement;
      if (a.closest("footer")) continue;
      // mobile menu: the links sit directly in a section, each with an icon, a label and a chevron
      if (li && li.tagName !== "LI") {
        if (li.querySelector('a[href="' + LEARN + '"]')) continue;
        var row = a.cloneNode(true), spans = row.querySelectorAll("span");
        row.setAttribute("href", LEARN);
        row.setAttribute("data-zx-learn", "");
        row.removeAttribute("aria-current");
        if (spans.length > 1) {
          spans[spans.length - 1].textContent = "Learn";
          spans[0].innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5.5A1.5 1.5 0 0 1 5.5 4H11v16H5.5A1.5 1.5 0 0 1 4 18.5zM20 5.5A1.5 1.5 0 0 0 18.5 4H13v16h5.5a1.5 1.5 0 0 0 1.5-1.5z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>';
        } else row.textContent = "Learn";
        li.insertBefore(row, a.nextSibling);
        continue;
      }
      if (!ul || ul.querySelector('a[href="' + LEARN + '"]')) continue;
      var item = li.cloneNode(true), b = item.querySelector("a");
      b.setAttribute("href", LEARN);
      b.textContent = "Learn";
      b.removeAttribute("aria-current");
      if (here) b.setAttribute("aria-current", "page");
      item.setAttribute("data-zx-learn", "");
      // after Lab Results, so the reading order stays Shop, Lab Results, Learn, ...
      ul.insertBefore(item, li.nextSibling);
    }
  }

  function addFooter() {
    var f = d.querySelector("footer");
    if (!f || f.querySelector("[data-zx-learn-footer]")) return;
    var box = d.createElement("nav");
    box.setAttribute("aria-label", "Research Library");
    box.setAttribute("data-zx-learn-footer", "");
    box.style.cssText = "position:relative;margin:0 auto;padding:22px 20px 6px;max-width:1240px;color:#fff";
    var h = '<p style="margin:0 0 10px;font-size:13px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:#8FF0DD">Research Library</p><ul style="display:flex;flex-wrap:wrap;gap:6px 22px;margin:0;padding:0;list-style:none">';
    for (var i = 0; i < LIB.length; i++) h += '<li><a href="' + LIB[i][1] + '" style="display:inline-block;padding:6px 0;font-size:15px;color:rgba(255,255,255,.8);text-decoration:none">' + LIB[i][0].replace("&", "&amp;") + "</a></li>";
    box.innerHTML = h + "</ul>";
    // just above the copyright line, which is the footer's last block
    var last = f.lastElementChild;
    if (last) f.insertBefore(box, last); else f.appendChild(box);
  }

  function run() { try { addMenuItems(); addFooter(); } catch (e) {} }
  function start() {
    run();
    // menus can be redrawn (mobile menu opening, client navigation): put the items back when that happens
    var t; new MutationObserver(function () { clearTimeout(t); t = setTimeout(run, 60); }).observe(d.body, { childList: true, subtree: true });
  }
  // wait for the built site to take over the page first, so its first render is not disturbed
  if (d.readyState === "complete") setTimeout(start, 400);
  else window.addEventListener("load", function () { setTimeout(start, 400); });
})();
