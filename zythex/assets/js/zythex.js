(function(){
var $=function(i){return document.getElementById(i)};
function ls(k,v){try{if(v===undefined)return localStorage.getItem(k);localStorage.setItem(k,v)}catch(e){}return null}
function money(n){return "$"+(+n).toFixed(2)+'&nbsp;<span class="cur">USD</span>'}

/* age and research gate: shown on a visitor's first visit, remembered for 30 days */
var gate=$("gate");
if(gate&&$("genter")){
 var gc=[].slice.call(document.querySelectorAll(".gc")),t=+ls("zx_gate");
 var passed=t&&Date.now()-t<30*864e5;
 function gOk(){$("genter").disabled=!gc.every(function(c){return c.checked})}
 gc.forEach(function(c){c.onchange=gOk});
 $("gleave").onclick=function(){$("gmsg").textContent="This site is only for qualified researchers 21 and older.";location.href="https://www.google.com"};
 gate.addEventListener("cancel",function(e){e.preventDefault()});
 $("genter").onclick=function(){ls("zx_gate",String(Date.now()));gate.close()};
 /* The Emerald Vault: 3D opening on the gate, loaded only when the gate shows. Static lineup stays if WebGL or motion is unavailable. */
 var vault=null;
 function vaultGo(){var st=$("zgs");if(!st||matchMedia("(prefers-reduced-motion: reduce)").matches)return;
  try{var c=document.createElement("canvas");if(!(c.getContext("webgl2")||c.getContext("webgl")))return}catch(e){return}
  var icon=new Image();icon.src=st.getAttribute("data-base")+"zx-icon.png";
  var s=document.createElement("script");s.src=st.getAttribute("data-js");s.async=true;
  s.onload=function(){var fonts=document.fonts&&document.fonts.load?document.fonts.load("800 190px Inter"):Promise.resolve();
   Promise.all([fonts,new Promise(function(r){if(icon.complete)r();else{icon.onload=icon.onerror=r}})]).then(function(){
    if(!gate.open||!window.ZXVault)return;
    vault=window.ZXVault.start(st,{base:st.getAttribute("data-base"),icon:icon.naturalWidth?icon:null,onReady:function(){st.classList.add("on")}})})};
  document.head.appendChild(s)}
 gate.addEventListener("close",function(){if(vault){vault.stop();vault=null}});
 if(!passed&&gate.showModal){gate.showModal();vaultGo()}
}

/* menu */
if($("burger")&&$("menu")){
 $("burger").onclick=function(){$("menu").showModal()};
 $("mx").onclick=function(){$("menu").close()};
 $("menu").addEventListener("click",function(e){if(e.target.closest("a")||e.target===$("menu"))$("menu").close()});
}

/* catalog: search, categories, sort, size picker, add to cart */
var grid=$("grid");
if(grid){
 var st={g:window.ZX_ACTIVE||"All",q:"",sort:""},cards=[].slice.call(grid.children);
 var apply=function(){
  var vis=cards.filter(function(c){return((st.g==="All"&&c.dataset.g!=="Lab essentials")||c.dataset.g===st.g)&&c.dataset.name.indexOf(st.q)>-1});
  if(st.sort==="lo")vis.sort(function(a,b){return a.dataset.price-b.dataset.price});
  else if(st.sort==="hi")vis.sort(function(a,b){return b.dataset.price-a.dataset.price});
  else if(st.sort==="az")vis.sort(function(a,b){return a.dataset.name.localeCompare(b.dataset.name)});
  else vis.sort(function(a,b){return a.dataset.i-b.dataset.i});
  cards.forEach(function(c){c.hidden=vis.indexOf(c)<0});
  vis.forEach(function(c){grid.appendChild(c)});
  $("rc").textContent=vis.length+(vis.length===1?" compound":" compounds");$("none").hidden=vis.length>0};
 $("tools").addEventListener("click",function(e){var c=e.target.closest(".cat");if(!c)return;st.g=c.dataset.g;[].forEach.call($("tools").querySelectorAll(".cat"),function(x){x.setAttribute("aria-pressed",x===c)});apply()});
 $("q").oninput=function(){st.q=this.value.trim().toLowerCase();apply()};
 $("sorts").addEventListener("click",function(e){var c=e.target.closest(".sb");if(!c)return;st.sort=c.dataset.s;[].forEach.call($("sorts").querySelectorAll(".sb"),function(x){x.setAttribute("aria-pressed",x===c)});apply()});
 grid.addEventListener("change",function(e){var s=e.target.closest("select");if(!s)return;var o=s.selectedOptions[0],c=s.closest(".pc");
  c.querySelector(".zx-p").innerHTML=money(o.dataset.price);var im=c.querySelector(".im img");if(im&&o.dataset.img)im.src=o.dataset.img});
 grid.addEventListener("click",function(e){var b=e.target.closest(".add");if(!b||b.disabled)return;var c=b.closest(".pc"),s=c.querySelector("select"),fd=new FormData();
  fd.append("action","zx_add");fd.append("pid",c.dataset.pid);
  if(s){fd.append("vid",s.value);fd.append("attrs",s.selectedOptions[0].dataset.attrs||"{}")}else fd.append("vid","0");
  b.disabled=true;
  fetch(ZX.ajax,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){
   b.disabled=false;
   if(j&&j.ok){b.textContent="Added";[].forEach.call(document.querySelectorAll(".zx-count"),function(n){n.textContent=j.count});if(window.zxCart)zxCart.open(j.cart);setTimeout(function(){b.textContent="Add"},900)}
   else{window.location=c.querySelector("a.im").href}
  }).catch(function(){b.disabled=false;window.location=c.querySelector("a.im").href})});
 apply();
 [].forEach.call($("tools").querySelectorAll(".cat"),function(x){x.setAttribute("aria-pressed",x.dataset.g===st.g)});
}

/* lab results lookup */
if($("clist")&&window.ZX){
 var cshow=8,COA=ZX.reports||[];
 var coaList=function(){var q=$("cq").value.trim().toLowerCase(),l=COA.filter(function(r){return!q||(r.p+" "+r.size+" "+r.lot+" "+r.id).toLowerCase().indexOf(q)>-1}),vis=l.slice(0,cshow),h="";
  vis.forEach(function(r){var bits=["Lot "+r.lot];if(r.pu)bits.push("purity "+r.pu);if(r.date)bits.push(r.date);
   h+='<div class="cr"><b>'+r.p+(r.size?" "+r.size:"")+'</b><a class="dl" href="'+r.url+'" target="_blank" rel="noopener">View report</a><span>'+bits.join(" &middot; ")+'</span></div>'});
  $("clist").innerHTML=h||'<p class="note">No reports match that search yet. More lots are added as they are tested.</p>';$("cmore").hidden=l.length<=cshow};
 $("cq").oninput=function(){cshow=8;coaList()};
 $("cmore").onclick=function(){cshow+=8;coaList()};
 coaList();
}
})();

/* product page: size, savings tiers, quantity, add to cart */
(function(){
var pp=document.querySelector(".zxp[data-zxp]");if(!pp||!window.ZX)return;
var O;try{O=JSON.parse(pp.dataset.opts)}catch(e){return}
var $=function(i){return document.getElementById(i)},cur={i:0,q:1},CI='<svg class="zbi" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.7 12.2a1 1 0 0 0 1 .8h8.8a1 1 0 0 0 1-.8L20 7H6"/></svg>';
function money(n){return "$"+(+n).toFixed(2)+'&nbsp;<span class="cur">USD</span>'}
function pct(q){return q>=3?.10:q>=2?.05:0}
function vials(n,o){var u=o.cut||o.img,c=o.cut?' class="c"':'',h="";for(var i=0;i<n;i++)h+='<i'+c+' style="background-image:url(\''+u+'\')"></i>';return h}
function draw(){var o=O[cur.i],net=o.price*cur.q*(1-pct(cur.q));
 pp.querySelector(".zx-big").innerHTML=money(net);
 var b=$("sadd");if(b&&!b.dataset.busy){b.innerHTML=o.stock?CI+"Add to Cart — "+money(net):"Sold Out";b.disabled=!o.stock}
 $("zxq").textContent=cur.q;$("zxg").src=o.img;
 [].forEach.call(pp.querySelectorAll("[data-z]"),function(x){x.setAttribute("aria-pressed",+x.dataset.z===cur.i)});
 [].forEach.call(pp.querySelectorAll(".gdots i"),function(x){x.className=+x.dataset.d===cur.i?"on":""});
 [].forEach.call(pp.querySelectorAll(".tier"),function(x){var t=+x.dataset.t;x.setAttribute("aria-pressed",(cur.q>=3?3:cur.q)===t);x.querySelector(".pv").innerHTML=vials(t,o)});
 var lot=$("zxlot"),c=$("zxcoa");
 
 if(o.lot){lot.hidden=false;lot.textContent="Lot "+o.lot}else lot.hidden=true;
 if(o.rep){c.href=o.rep;c.target="_blank";c.rel="noopener"}else{c.href=ZX.lab;c.removeAttribute("target")}
 var si=$("zst-i");if(si){si.src=o.img;$("zst-o").textContent=(o.label?o.label+" · ":"")+cur.q+(cur.q>1?" Vials":" Vial")+(pct(cur.q)?" ("+Math.round(pct(cur.q)*100)+"% Off)":"");$("zst-p").innerHTML=money(net);var sb=$("zst-b");if(sb&&!sb.dataset.busy){sb.disabled=!o.stock}}}
pp.addEventListener("toggle",function(e){var d=e.target;if(d.classList&&d.classList.contains("repemb")&&d.open){var f=d.querySelector("iframe[data-src]");if(f){f.src=f.dataset.src;f.removeAttribute("data-src")}}},true);
pp.addEventListener("click",function(e){var z=e.target.closest("[data-z]"),t=e.target.closest(".tier"),q=e.target.closest("[data-q]"),a=e.target.closest("#sadd");
 var gn=e.target.closest("[data-gn]");
 if(gn){cur.i=(cur.i+ +gn.dataset.gn+O.length)%O.length;draw()}
 else if(z){cur.i=+z.dataset.z;draw()}
 else if(e.target.closest(".gdots i")){cur.i=+e.target.closest(".gdots i").dataset.d;draw()}
 else if(t){cur.q=+t.dataset.t;draw()}
 else if(q){cur.q=Math.max(1,Math.min(99,cur.q+ +q.dataset.q));draw()}
 else if(a&&!a.disabled){var o=O[cur.i],fd=new FormData(),m=$("zxm");fd.append("action","zx_add");fd.append("pid",pp.dataset.pid);fd.append("vid",o.id);fd.append("attrs",JSON.stringify(o.attrs||{}));fd.append("qty",cur.q);
  a.disabled=true;a.dataset.busy="1";m.textContent="";
  fetch(ZX.ajax,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){
   if(j&&j.ok){a.textContent="Added";if(window.zxCart)zxCart.open(j.cart);var sb2=$("zst-b");if(sb2)sb2.textContent="Added";[].forEach.call(document.querySelectorAll(".zx-count"),function(n){n.textContent=j.count});m.innerHTML='Added to your cart. <a href="'+ZX.cart+'" style="color:#0F7B5A">View cart</a>'}
   else m.textContent="Could not add that item. Please try again.";
   setTimeout(function(){delete a.dataset.busy;var sb3=$("zst-b");if(sb3)sb3.textContent="Add to Cart";draw()},1100)}).catch(function(){delete a.dataset.busy;m.textContent="Could not add that item. Please try again.";draw()})}});
draw();
var zb=$("zst-b"),zs=$("zst"),mainBtn=$("sadd");
if(zb&&zs&&mainBtn){zb.onclick=function(){mainBtn.click()};
 if("IntersectionObserver" in window){new IntersectionObserver(function(es){var r=es[0];var off=!r.isIntersecting&&r.boundingClientRect.top<0;zs.classList.toggle("on",off);zs.setAttribute("aria-hidden",off?"false":"true");zb.tabIndex=off?0:-1}).observe(mainBtn)}}
})();

/* welcome offer: 20% code for an email */
(function(){
var $=function(i){return document.getElementById(i)},pr=$("promo");if(!pr||!window.ZX)return;
function ls(k,v){try{if(v===undefined)return localStorage.getItem(k);localStorage.setItem(k,v)}catch(e){}return null}
var busy=false;
function showWin(j,now){var w=document.querySelector("#promo .zw-rot");
 var fin=function(){$("wwon").textContent=j.name?"You won "+j.name+"!":"";$("wmsg").textContent=(j.hint?j.hint+" ":"")+"Your code is applied to your cart automatically.";
  $("wcode").textContent=j.code?"Your code: "+j.code+" (single use, valid 30 days)":"";
  $("wres").hidden=false;$("wlead").hidden=true;$("psub").textContent="Here is your prize.";
  [].forEach.call(document.querySelectorAll(".zx-count"),function(n){if(j.count!=null)n.textContent=j.count});strip(j)};
 if(w&&j.idx!=null){var n=8,deg=360*(now?0:6)-j.idx*(360/n)+(now?0:(Math.random()*20-10));w.style.transition=now?"none":"transform 4.6s cubic-bezier(.17,.67,.18,1)";w.style.transform="rotate("+deg+"deg)";if(!now){setTimeout(fin,4700);return}}
 fin()}
var saved=null;try{saved=JSON.parse(ls("zx_welcome_res")||"null")}catch(e){}
/* prize strip under the header */
function strip(j){var h=document.querySelector("header.h2");if(!h)return;var b=$("zps");
 if(!b){b=document.createElement("div");b.id="zps";b.className="zps";h.insertAdjacentElement("afterend",b);
  b.addEventListener("click",function(e){if(e.target.closest(".zps-b")&&!pr.open)pr.showModal()})}
 var tree='<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2l5 7h-3l4 6h-3l3 5H6l3-5H6l4-6H7z"/><path d="M12 20v2"/></svg>';
 b.innerHTML='<span class="zps-i">'+tree+'</span><b>Holiday Wheel</b><span class="zps-s">'+(j&&j.name?"Your Prize: "+String(j.name).replace(/[<>&]/g,""):"Spin for up to Buy 1 Get 2 Free")+'</span><button type="button" class="zps-b">'+(j&&j.name?"View":"Spin")+'</button>'}
strip(saved);
if(saved&&saved.code){showWin(saved,true);busy=true}
function say(t){$("wmsg2").textContent=t}
function go(){if(busy)return;var v=$("wc").value.trim();
 if(!/^\S+@\S+\.\S+$/.test(v)){say("Enter a valid email address.");$("wc").focus();return}
 say("");busy=true;$("wgo").disabled=true;
 var fd=new FormData();fd.append("action","zx_welcome");fd.append("email",v);
 fetch(ZX.ajax,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){
  if(!j||!j.ok){busy=false;$("wgo").disabled=false;say(j&&j.msg?j.msg:"Something went wrong. Please try again.");return}
  ls("zx_welcome_res",JSON.stringify(j));showWin(j)
 }).catch(function(){busy=false;$("wgo").disabled=false;say("Could not reach the server. Please try again.")})}
$("wgo").onclick=go;
$("wc").addEventListener("keydown",function(e){if(e.key==="Enter"){e.preventDefault();go()}});
$("wlead").addEventListener("submit",function(e){e.preventDefault()});
$("px").onclick=function(){pr.close()};$("pk").onclick=function(){pr.close()};
/* offer it once: a moment after the age gate, or a few seconds into a later visit */
function later(){if(saved||ls("zx_promo_seen"))return;var p=location.pathname;if(/\/(cart|checkout|my-account)\//.test(p)||/page-template-page-partner/.test(document.body.className))return;ls("zx_promo_seen","1");if(!pr.open&&!($("gate")&&$("gate").open))pr.showModal()}
var gate=$("gate");
if(gate&&gate.open)gate.addEventListener("close",function(){setTimeout(later,1200)});
else setTimeout(later,4000);
})();

/* same-day cutoff countdown */
(function(){var els=document.querySelectorAll(".zcd");if(!els.length)return;
function p(n){return(n<10?"0":"")+n}
function tick(){var now=Date.now()/1000;[].forEach.call(els,function(e){var c=+e.getAttribute("data-cut"),s=Math.floor(c-now);
 if(s<=0){c+=86400;e.setAttribute("data-cut",c);s=Math.floor(c-now);var h=e.querySelector(".zcd-h");if(h)h.innerHTML="Order now. <em>Ships tomorrow.</em>";var l=e.querySelector(".zcd-l");if(l)l.innerHTML="until tomorrow\u2019s 2 PM CT cutoff &middot; we ship 7 days a week"}
 e.querySelector(".zh").textContent=p(Math.floor(s/3600));e.querySelector(".zm").textContent=p(Math.floor(s%3600/60));e.querySelector(".zs").textContent=p(s%60);
 var b=e.querySelector(".zcd-b i");if(b)b.style.width=(100-s/864).toFixed(1)+"%"})}
tick();setInterval(tick,1000)})();

/* new lot alerts signup */
(function(){var f=document.getElementById("eform");if(!f||!window.ZX)return;
f.addEventListener("submit",function(e){e.preventDefault();var m=document.getElementById("emsg"),v=document.getElementById("eml").value.trim();
 if(!/^\S+@\S+\.\S+$/.test(v)){m.textContent="Enter a valid email address.";return}
 var fd=new FormData();fd.append("action","zx_alert");fd.append("email",v);m.textContent="Sending...";
 fetch(ZX.ajax,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){
  m.textContent=j&&j.msg?j.msg:"Something went wrong. Please try again.";if(j&&j.ok)f.reset()}).catch(function(){m.textContent="Could not reach the server. Please try again."})})})();

/* partner links: remember ?ref=CODE, and copy buttons on the partner pages */
(function(){var ref=null;try{ref=new URLSearchParams(location.search).get("ref")}catch(e){}
if(ref&&window.ZX){var k="zx_ref_sent_"+ref;try{if(sessionStorage.getItem(k))ref=null;else sessionStorage.setItem(k,"1")}catch(e){}
 if(ref){var fd=new FormData();fd.append("action","zx_ref");fd.append("ref",ref);fetch(ZX.ajax,{method:"POST",body:fd,credentials:"same-origin"}).catch(function(){})}}
document.addEventListener("click",function(e){var b=e.target.closest("[data-copy]");if(!b)return;var el=document.getElementById(b.getAttribute("data-copy"));if(!el)return;
 var ok=function(){var o=b.textContent;b.textContent="Copied";setTimeout(function(){b.textContent=o},1500)};
 var fb=function(){var r=document.createRange();r.selectNodeContents(el);var s=getSelection();s.removeAllRanges();s.addRange(r);ok()};
 try{navigator.clipboard.writeText(el.innerText||el.textContent).then(ok,fb)}catch(x){fb()}})})();

/* header search icon: land on the catalog and focus the search box */
(function(){try{if(/[?&]s=1\b/.test(location.search)){var q=document.getElementById("q");if(q){setTimeout(function(){q.scrollIntoView({block:"center"});q.focus()},300)}}}catch(e){}})();

/* cart page: quantity steppers submit the cart form */
(function(){
 document.addEventListener("click",function(e){
  var b=e.target.closest&&e.target.closest("[data-zq]");if(!b)return;
  var w=b.closest(".zqty"),i=w&&w.querySelector("input.qty");if(!i)return;
  e.preventDefault();
  var v=parseInt(i.value||"1",10)+(b.getAttribute("data-zq")==="up"?1:-1);
  var mx=parseInt(i.getAttribute("max")||"0",10);if(mx>0&&v>mx)v=mx;
  if(v<1){var rm=b.closest(".zci").querySelector("a.remove");if(rm)location.href=rm.href;return}
  i.value=v;var f=b.closest("form"),u=f&&f.querySelector("[name=update_cart]");
  if(u){u.disabled=false;f.classList.add("busy");u.click()}
 });
})();

/* v1.7 motion: scroll reveal, header shadow, cart badge pop */
(function(){try{
 if(window.matchMedia&&matchMedia("(prefers-reduced-motion:reduce)").matches)return;
 var de=document.documentElement,h=document.querySelector("header.h2");
 if(h){var f=function(){h.classList.toggle("sc",scrollY>8)};addEventListener("scroll",f,{passive:true});f()}
 if("IntersectionObserver" in window){
  var els=[].slice.call(document.querySelectorAll(".sh,.tc,.rc,.qm,.ti,.faq details,.ecard,.sample,.trust .ti,.aff .card,.lab .rep,.pc,.lc"));
    els.forEach(function(e){e.classList.add("zrv");var s=e.parentNode&&[].indexOf.call(e.parentNode.children,e);if((e.classList.contains("pc")||e.classList.contains("lc"))&&s>0)e.style.transitionDelay=Math.min(s,5)*70+"ms"});
  de.classList.add("zxa");
  var io=new IntersectionObserver(function(es){es.forEach(function(x){x.target.classList.toggle("in",x.isIntersecting)})},{rootMargin:"0px 0px -8% 0px",threshold:.05});
  els.forEach(function(e){io.observe(e)});
 }
 var last=null;
 var fly=function(btn){if(!window.ZX||!ZX.vial||matchMedia("(prefers-reduced-motion: reduce)").matches)return;var c=document.querySelector("header .ct")||document.querySelector(".ct");if(!c)return;
  var card=btn.closest(".pc,.zxp,.zxc,.card,li");var im=card&&card.querySelector("img");var a=im&&im.getBoundingClientRect();if(!a||a.top<70||a.bottom>innerHeight||a.width>innerWidth*.6)a=btn.getBoundingClientRect();var z=c.getBoundingClientRect(); // product page: launch from the button you tappedif(!z.width)return;
  var S=64,x0=a.left+a.width/2-S/2,y0=a.top+a.height/2-S/2,dx=z.left+z.width/2-S/2-x0,dy=z.top+z.height/2-S/2-y0;
  var f=new Image();f.src=ZX.vial;f.alt="";f.style.cssText="position:fixed;z-index:9999;pointer-events:none;width:"+S+"px;height:"+S+"px;left:"+x0+"px;top:"+y0+"px;filter:drop-shadow(0 0 10px rgba(17,24,20,0.121)) drop-shadow(0 0 22px rgba(17,24,20,0.081))";document.body.appendChild(f);
  window.zxFlyEnd=Date.now()+850;f.animate([{transform:"translate(0,0) scale(.6) rotate(0)",opacity:0},{transform:"translate(0,-24px) scale(1.15) rotate(-8deg)",opacity:1,offset:.18},{transform:"translate("+dx*.55+"px,"+(dy*.55-70)+"px) scale(.8) rotate(12deg)",opacity:1,offset:.6},{transform:"translate("+dx+"px,"+dy+"px) scale(.25) rotate(24deg)",opacity:.2}],{duration:850,easing:"cubic-bezier(.45,0,.25,1)"}).onfinish=function(){f.remove();c.animate([{transform:"scale(1)"},{transform:"scale(1.25)"},{transform:"scale(1)"}],{duration:300,easing:"ease-out"})}};
 document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest(".add,#sadd,.zx-add,.single_add_to_cart_button,[data-zx-add]");if(b&&!b.disabled)fly(b)},true);
 setInterval(function(){var n=document.querySelector(".zx-count");if(!n)return;var v=n.textContent;if(last!==null&&v!==last){[].forEach.call(document.querySelectorAll(".bc.zx-count,.fcart"),function(b){b.classList.remove("pop");void b.offsetWidth;b.classList.add("pop")})}last=v},300);
}catch(e){}})();

/* keep the cart badge right even when a page cache served old HTML */
(function(){
 function sync(){try{
  var x=new XMLHttpRequest();x.open("POST",ZX.ajax+"?_="+Date.now());x.setRequestHeader("Content-Type","application/x-www-form-urlencoded");
  x.onload=function(){try{var j=JSON.parse(x.responseText);if(j&&j.count!=null)[].forEach.call(document.querySelectorAll(".zx-count"),function(n){n.textContent=j.count})}catch(e){}};
  x.send("action=zx_count");
 }catch(e){}}
 sync();addEventListener("pageshow",function(e){if(e.persisted)sync()});
})();

/* side cart */
(function(){
var d=document.getElementById("scx");if(!d)return;
var bd=d.querySelector(".scx-c"),ft=d.querySelector(".scx-f"),hn=d.querySelector(".scx-n");
function post(x){var fd=new FormData();fd.append("action","zx_cart");for(var k in x)fd.append(k,x[k]);
 return fetch(ZX.ajax,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json()})}
var KEY="zx_sc";function paint(j){if(!j)return;bd.innerHTML=j.html;ft.innerHTML=j.foot||"";hn.textContent=j.count?"("+j.count+")":"";try{sessionStorage.setItem(KEY,JSON.stringify(j))}catch(e){}
 [].forEach.call(document.querySelectorAll(".zx-count"),function(n){n.textContent=j.count})}
function cached(){try{return JSON.parse(sessionStorage.getItem(KEY)||"null")}catch(e){return null}}
function load(x,quiet){if(!quiet)bd.classList.add("busy");post(x||{}).then(function(j){bd.classList.remove("busy");paint(j)}).catch(function(){bd.classList.remove("busy");bd.innerHTML='<p class="scx-err">Could not load your cart. <a href="'+ZX.cart+'">Open the cart page</a></p>'})}
function open(j){var w=(window.zxFlyEnd||0)-Date.now();if(w>0){setTimeout(function(){open(j)},w);return}d.classList.add("open");d.setAttribute("aria-hidden","false");document.documentElement.classList.add("scx-lock");
 if(j&&j.html)paint(j);else{var c=cached(),n=document.querySelector(".zx-count");if(c&&n&&String(c.count)===n.textContent.trim()){paint(c);load(null,true)}else load()}var x=d.querySelector(".scx-x");if(x)x.focus()}
function close(){d.classList.remove("open");d.setAttribute("aria-hidden","true");document.documentElement.classList.remove("scx-lock")}
window.zxCart={open:open,close:close,refresh:load};
document.addEventListener("click",function(e){
 var a=e.target.closest("a.fcart,a.ct");
 if(a&&!/woocommerce-(cart|checkout)/.test(document.body.className)){e.preventDefault();open();return}
 if(!d.contains(e.target))return;
 if(e.target.closest(".scx-x")||e.target===d.querySelector(".scx-ov")){close();return}
 var ad=e.target.closest(".scx-add");if(ad){ad.disabled=true;load({do:"add",pid:ad.dataset.pid});return}
 var it=e.target.closest(".scx-it");if(!it)return;var k=it.dataset.key,q=+it.querySelector(".scq b").textContent;
 if(e.target.closest(".scx-rm"))load({do:"remove",key:k});
 else if(e.target.closest(".scx-plus"))load({do:"qty",key:k,qty:q+1});
 else if(e.target.closest(".scx-minus"))load({do:"qty",key:k,qty:q-1});
});
document.addEventListener("keydown",function(e){if(e.key==="Escape"&&d.classList.contains("open"))close()});
})();
/* checkout: three steps */
(function(){
var f=document.querySelector("form.zx-co");if(!f)return;
var st=document.getElementById("zxs"),go=document.getElementById("zxgo"),bk=document.getElementById("zxback"),ruo=document.getElementById("zx_ruo"),rc=document.getElementById("zxrecap"),rr=document.getElementById("zxruo");
var cur=1;
function v(id){var e=document.getElementById(id);return e?(e.value||"").trim():""}
function sel(id){var e=document.getElementById(id);if(!e)return"";return e.tagName==="SELECT"&&e.selectedIndex>=0?(e.options[e.selectedIndex].text||"").trim():v(id)}
function recap(){
 rc.innerHTML="";
 function row(k,t){var d=document.createElement("div");d.className="zxrc-r";var a=document.createElement("span");a.textContent=k;var b=document.createElement("b");b.textContent=t;var c=document.createElement("button");c.type="button";c.className="zxrc-c";c.textContent="Change";c.onclick=function(){show(1)};d.appendChild(a);d.appendChild(b);d.appendChild(c);rc.appendChild(d)}
 row("Contact",v("billing_email"));
 var ad=[v("billing_address_1"),v("billing_address_2"),v("billing_city"),sel("billing_state"),v("billing_postcode")].filter(Boolean).join(", ");
 row("Ship To",(v("billing_first_name")+" "+v("billing_last_name")).trim()+(ad?" — "+ad:""));
 rc.hidden=false}
function show(n){
 cur=n;f.setAttribute("data-zxstep",n);
 [].forEach.call(st.querySelectorAll("li"),function(li){var s=+li.getAttribute("data-s");li.classList.toggle("on",s===n);li.classList.toggle("done",s<n)});
 go.querySelector("span").textContent=n===1?"Continue to Shipping":"Continue to Payment";
 if(n>1)recap();else rc.hidden=true;
 var y=st.getBoundingClientRect().top+window.pageYOffset-84;window.scrollTo({top:y<0?0:y,behavior:"smooth"})}
function validate(){
 var ok=true,first=null;
 [].forEach.call(f.querySelectorAll("#customer_details .validate-required"),function(r){
  if(r.offsetParent===null)return;var i=r.querySelector("input,select,textarea");if(!i)return;
  var bad=i.type==="checkbox"?!i.checked:!(i.value||"").trim();
  if(!bad&&i.type==="email")bad=!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(i.value.trim());
  r.classList.toggle("zx-bad",bad);if(bad){ok=false;if(!first)first=i}});
 if(!ruo.checked){ok=false;rr.classList.add("zx-bad");if(!first)first=ruo}else rr.classList.remove("zx-bad");
 if(first){try{first.focus()}catch(e){}}
 return ok}
go.addEventListener("click",function(){if(cur===1&&!validate())return;if(cur<3)show(cur+1)});
bk.addEventListener("click",function(){if(cur>1)show(cur-1)});
st.addEventListener("click",function(e){var li=e.target.closest("li");if(!li)return;var s=+li.getAttribute("data-s");if(s<cur)show(s)});
f.addEventListener("input",function(e){var r=e.target.closest(".zx-bad");if(r)r.classList.remove("zx-bad")});
f.addEventListener("change",function(e){var r=e.target.closest(".zx-bad");if(r)r.classList.remove("zx-bad")});
f.addEventListener("keydown",function(e){if(e.key==="Enter"&&cur<3&&e.target.tagName!=="TEXTAREA"&&e.target.tagName!=="BUTTON"){e.preventDefault();go.click()}});
f.addEventListener("submit",function(e){if(cur<3){e.preventDefault();e.stopImmediatePropagation();go.click()}},true);
if(window.jQuery)jQuery(document.body).on("checkout_error",function(){
 var miss=[].some.call(f.querySelectorAll("#customer_details .validate-required"),function(r){var i=r.querySelector("input,select");return i&&r.offsetParent!==null&&i.type!=="checkbox"&&!(i.value||"").trim()});
 if(miss||!ruo.checked)show(1)});
})();


/* ---- release 2: contact form, FAQ filter, lab library search ---- */
(function(){
var f=document.getElementById("zxcf");
if(f&&window.ZX){f.addEventListener("submit",function(e){e.preventDefault();var m=document.getElementById("zxcm"),fd=new FormData(f);
 var bad=false;[].forEach.call(f.querySelectorAll("[required]"),function(i){var v=!i.value.trim()||(i.type==="email"&&!/^\S+@\S+\.\S+$/.test(i.value.trim()));i.classList.toggle("zx-bad",v);if(v)bad=true});
 if(bad){m.textContent="Please fill in the highlighted fields.";return}
 fd.append("action","zx_contact");m.textContent="Sending...";
 fetch(ZX.ajax,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){m.textContent=j&&j.msg?j.msg:"Something went wrong. Please try again.";if(j&&j.ok)f.reset()}).catch(function(){m.textContent="Could not reach the server. Please email info@zythexlabs.com."})})}
var q=document.getElementById("zxfq"),box=document.querySelector(".zx-faq");
if(box){var cat="";var run=function(){var t=q?q.value.trim().toLowerCase():"",n=0;[].forEach.call(box.querySelectorAll(".zx-fl details"),function(d){var ok=(!cat||d.dataset.c===cat)&&(!t||d.textContent.toLowerCase().indexOf(t)>-1);d.hidden=!ok;if(ok)n++});var no=box.querySelector(".zx-none");if(no)no.hidden=n>0};
 if(q)q.addEventListener("input",run);
 box.addEventListener("click",function(e){var b=e.target.closest(".zx-chips button");if(!b)return;cat=b.dataset.c;[].forEach.call(box.querySelectorAll(".zx-chips button"),function(x){x.classList.toggle("on",x===b)});run()})}
var ls=document.getElementById("zxls"),lib=document.getElementById("zxlib");
if(ls&&lib){ls.addEventListener("input",function(){var t=ls.value.trim().toLowerCase(),n=0;[].forEach.call(lib.querySelectorAll(".zx-row"),function(r){var ok=!t||r.dataset.q.indexOf(t)>-1;r.hidden=!ok;if(ok)n++});var no=lib.querySelector(".zx-none");if(no)no.hidden=n>0;var c=document.getElementById("zxlc");if(c)c.textContent=n});if(ls.value)ls.dispatchEvent(new Event("input"))}
})();

/* promo: Not Now closes like the X */
(function(){var n=document.getElementById("pnn"),x=document.getElementById("px");if(n&&x)n.addEventListener("click",function(){x.click()})})();

/* Explore the Catalog: carousel dots, add to cart, bottom sheet */
(function(){
var rail=document.getElementById("zxx-rail");if(!rail)return;
var dots=document.getElementById("zxx-dots"),cards=[].slice.call(rail.querySelectorAll(".zxc"));
function per(){var c=cards[0];if(!c)return 1;return Math.max(1,Math.round((rail.clientWidth+1)/(c.offsetWidth+parseFloat(getComputedStyle(rail).columnGap||getComputedStyle(rail).gap||0))))}
function pages(){return Math.max(1,Math.ceil(cards.length/per()))}
function build(){var n=pages();dots.innerHTML="";dots.hidden=n<2;for(var i=0;i<n;i++){var b=document.createElement("button");b.type="button";b.setAttribute("role","tab");b.setAttribute("aria-label","Page "+(i+1));b.dataset.i=i;dots.appendChild(b)}sync()}
function sync(){var n=pages(),max=rail.scrollWidth-rail.clientWidth,i=max<=2?0:Math.round(rail.scrollLeft/max*(n-1));[].forEach.call(dots.children,function(b,k){b.setAttribute("aria-selected",k===i?"true":"false")})}
dots.addEventListener("click",function(e){var b=e.target.closest("button");if(!b)return;var n=pages(),max=rail.scrollWidth-rail.clientWidth;rail.scrollTo({left:n>1?max*(+b.dataset.i/(n-1)):0,behavior:"smooth"})});
var tk;rail.addEventListener("scroll",function(){cancelAnimationFrame(tk);tk=requestAnimationFrame(sync)},{passive:true});
window.addEventListener("resize",function(){build()});build();
/* cart helpers */
function setCount(n){if(n==null)return;[].forEach.call(document.querySelectorAll(".zx-count"),function(x){x.textContent=n})}
var sh=document.getElementById("zxsheet"),cur=null,sel=0,qty=1,busy=false;
function $(i){return document.getElementById(i)}
function money(n){return "$"+(+n).toFixed(2)}
function tok(){return Date.now().toString(36)+Math.random().toString(36).slice(2,8)}
function post(d){var fd=new FormData();fd.append("action","zx_xadd");for(var k in d)fd.append(k,d[k]);return fetch(ZX.ajax,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json()})}
function total(){var o=cur.opts[sel];$("zxs-gt").textContent="Add to Cart · "+money(o.price*qty)}
function paint(){var o=cur.opts[sel];[].forEach.call($("zxs-v").children,function(b,k){b.setAttribute("aria-pressed",k===sel?"true":"false")});$("zxs-qn").textContent=qty;total();$("zxs-go").disabled=!o.stock}
function openSheet(card){cur=card;sel=0;for(var i=0;i<cur.opts.length;i++)if(cur.opts[i].stock){sel=i;break}qty=1;busy=false;
 $("zxs-n").textContent=cur.name;$("zxs-i").src=cur.img;$("zxs-u").href=cur.url;$("zxs-msg").textContent="";$("zxs-ck").checked=false;$("zxs-ckw").hidden=!cur.ruo;
 var vw=$("zxs-vw"),v=$("zxs-v");v.innerHTML="";var many=cur.opts.length>1;vw.hidden=!many;
 if(many)cur.opts.forEach(function(o,k){var b=document.createElement("button");b.type="button";b.textContent=o.label||("Option "+(k+1));if(!o.stock){b.disabled=true;b.title="Sold out"}b.addEventListener("click",function(){sel=k;paint()});v.appendChild(b)});
 paint();if(sh.showModal)sh.showModal();else sh.setAttribute("open","")}
function closeSheet(){if(sh.close)sh.close();else sh.removeAttribute("open")}
$("zxs-x").addEventListener("click",closeSheet);
sh.addEventListener("click",function(e){if(e.target===sh)closeSheet()});
$("zxs-m").addEventListener("click",function(){if(qty>1){qty--;paint()}});
$("zxs-pl").addEventListener("click",function(){if(qty<99){qty++;paint()}});
function send(card,o,q,ruo,btn,msg,done){if(busy)return;busy=true;if(btn)btn.disabled=true;
 post({pid:card.pid,vid:o.id,qty:q,ruo:ruo?1:"",tok:tok()}).then(function(j){busy=false;if(btn)btn.disabled=false;
  if(j&&j.ok){setCount(j.count);done&&done();if(window.zxCart)zxCart.open(j.cart)}
  else if(msg)msg.textContent=(j&&j.msg)||"Could not add that to your cart."}).catch(function(){busy=false;if(btn)btn.disabled=false;if(msg)msg.textContent="Connection problem. Please try again."})}
$("zxs-go").addEventListener("click",function(){if(!cur)return;var o=cur.opts[sel],m=$("zxs-msg");
 if(cur.ruo&&!$("zxs-ck").checked){m.textContent="Please confirm the research-use statement to continue.";$("zxs-ck").focus();return}
 send(cur,o,qty,cur.ruo,$("zxs-go"),m,function(){closeSheet()})});
rail.addEventListener("click",function(e){var b=e.target.closest(".zxc-add");if(!b||b.disabled)return;var c=b.closest(".zxc"),card;try{card=JSON.parse(c.dataset.card)}catch(x){return}
 var inStock=card.opts.filter(function(o){return o.stock});
 if(!card.ruo&&card.opts.length===1&&inStock.length===1){var lab=b.querySelector("span"),t=lab.textContent;send(card,inStock[0],1,false,b,null,function(){lab.textContent="Added";setTimeout(function(){lab.textContent=t},1100)});return}
 openSheet(card)});
})();

/* particles + role dropdown */
(function(){
if(window.matchMedia&&matchMedia("(prefers-reduced-motion:reduce)").matches)return;
if(document.querySelector(".zx-snow"))return; // snow replaces particles; don't run a hidden loop
var c=document.getElementById("fx");
if(!c){c=document.createElement("canvas");c.id="fx";c.setAttribute("aria-hidden","true")}
if(!c.getContext)return;document.body.appendChild(c);
var bc=document.body.className,mode=/zx-fx-home/.test(bc)?"home":/zx-fx-faint/.test(bc)?"faint":"soft";
var C={home:{lo:40,hi:60,dens:15000,r:[1.4,1.1],big:[2.2,1.2],bp:.12,a:[.26,.40],v:[10,22],g:2.8},
 soft:{lo:30,hi:46,dens:18000,r:[1.3,1],big:[2,1],bp:.08,a:[.2,.30],v:[7,12],g:2.4},
 faint:{lo:18,hi:28,dens:30000,r:[1.1,.8],big:[1.6,.6],bp:0,a:[.11,.17],v:[5,8],g:2.2}}[mode];
var x=c.getContext("2d"),W=0,H=0,P=[],dpr=Math.min(window.devicePixelRatio||1,2),on=true,last=0;
var EM=["127,211,165","61,220,151","37,145,95","168,235,198"];
function mk(init){var big=Math.random()<C.bp,L=7+Math.random()*9;return{x:Math.random()*W,y:init?Math.random()*H:H+10,
 r:big?C.big[0]+Math.random()*C.big[1]:C.r[0]+Math.random()*C.r[1],v:C.v[0]+Math.random()*C.v[1],
 a:C.a[0]+Math.random()*C.a[1]+.08,s:Math.random()*6.28,w:.2+Math.random()*.4,d:(Math.random()-.5)*8,t:init?Math.random()*L:0,L:L,h:EM[Math.random()*EM.length|0]}}
function size(){var r=c.getBoundingClientRect();W=r.width;H=r.height;c.width=W*dpr;c.height=H*dpr;x.setTransform(dpr,0,0,dpr,0,0);
 var n=Math.round(Math.min(C.hi,Math.max(C.lo,W*H/C.dens)));while(P.length<n)P.push(mk(true));P.length=n}
function tick(t){if(!on)return;var dt=Math.min((t-last)/1000||0,.05);last=t;x.clearRect(0,0,W,H);
 for(var i=0;i<P.length;i++){var p=P[i];p.t+=dt;p.y-=p.v*dt;p.s+=dt*p.w;p.x+=(Math.sin(p.s)*9+p.d)*dt;if(p.y<-10||p.t>p.L||p.x<-20||p.x>W+20){P[i]=mk(false);continue}
  var fa=p.a*Math.sin(Math.PI*p.t/p.L); // fade in, then out
  var g=x.createRadialGradient(p.x,p.y,0,p.x,p.y,p.r*C.g);g.addColorStop(0,"rgba("+p.h+","+fa+")");g.addColorStop(1,"rgba("+p.h+",0)");
  x.fillStyle=g;x.beginPath();x.arc(p.x,p.y,p.r*C.g,0,6.283);x.fill()}
 requestAnimationFrame(tick)}
size();window.addEventListener("resize",size);
document.addEventListener("visibilitychange",function(){if(document.hidden)on=false;else if(!on){on=true;last=performance.now();requestAnimationFrame(tick)}});
requestAnimationFrame(tick)})();


(function(){var sel=document.getElementById("gt"),b=document.getElementById("gtb"),l=document.getElementById("gtlist"),t=document.getElementById("gtt");if(!sel||!b)return;b.className+=" ph";
function set(o){l.hidden=!o;b.setAttribute("aria-expanded",o?"true":"false")}
b.addEventListener("click",function(){set(l.hidden)});
l.addEventListener("click",function(e){var o=e.target.closest(".gopt");if(!o)return;sel.value=o.dataset.v;t.textContent=o.dataset.v;b.classList.remove("ph");[].forEach.call(l.children,function(c){c.setAttribute("aria-selected",c===o?"true":"false")});set(false);sel.dispatchEvent(new Event("change",{bubbles:true}));sel.dispatchEvent(new Event("input",{bubbles:true}))});

document.getElementById("gate").addEventListener("keydown",function(e){if(e.key==="Escape"&&!l.hidden){set(false);b.focus()}})})();

/* close the header account menu when tapping elsewhere */
document.addEventListener("click",function(e){var d=document.querySelector(".hdd[open]");if(d&&!d.contains(e.target))d.removeAttribute("open")});

/* v1.50 count-up for [data-zxc] numbers (off with reduced motion) */
(function () {
  if (matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) return;
  var io = new IntersectionObserver(function (es) {
    es.forEach(function (e) {
      if (!e.isIntersecting) return;
      var el = e.target, t = el.textContent, m = t.match(/(\d[\d,]*(?:\.\d+)?)/);
      io.unobserve(el); el.style.visibility = ''; if (!m) return;
      var end = parseFloat(m[1].replace(/,/g, '')), dp = (m[1].split('.')[1] || '').length, cm = m[1].indexOf(',') > -1, t0 = performance.now();
      (function step(now) {
        var k = Math.min(1, (now - t0) / 1100), v = end * (1 - Math.pow(1 - k, 3));
        el.textContent = t.replace(m[1], cm ? v.toLocaleString('en-US', { minimumFractionDigits: dp, maximumFractionDigits: dp }) : v.toFixed(dp));
        if (k < 1) requestAnimationFrame(step);
        else { var ok = el.parentNode.querySelector('.zxc-ok'); if (ok) ok.classList.add('on'); }
      })(t0);
    });
  }, { threshold: .6 });
  document.querySelectorAll('[data-zxc]').forEach(function (el) { el.style.visibility = 'hidden'; io.observe(el); }); // hidden until counting, so the final number never flashes first

})();
