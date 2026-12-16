/* Content Library editor helpers: repeatable FAQ/reference rows, share-image picker, character counts. */
jQuery(function ($) {
  $(document).on("click", ".zxl-add", function () {
    var name = $(this).data("for"), wrap = $('.zxl-rep[data-name="' + name + '"]'), rows = wrap.children(".zxl-rep-row");
    var row = rows.last().clone(), i = Date.now();
    row.find("input,textarea").each(function () {
      this.name = this.name.replace(/\[\d+\]/, "[" + i + "]");
      if (this.type === "checkbox") this.checked = false; else this.value = "";
    });
    wrap.append(row); row.find("input,textarea").first().trigger("focus");
  });
  $(document).on("click", ".zxl-del", function () {
    var row = $(this).closest(".zxl-rep-row");
    if (row.siblings(".zxl-rep-row").length) row.remove(); else row.find("input,textarea").val("").prop("checked", false);
  });
  var frame;
  $(document).on("click", ".zxl-pick", function (e) {
    e.preventDefault();
    if (!frame) {
      frame = wp.media({ title: "Social sharing image (1200 × 630)", library: { type: "image" }, multiple: false });
      frame.on("select", function () {
        var a = frame.state().get("selection").first().toJSON();
        $("#zxl_share").val(a.id);
        $(".zxl-share-prev").html('<img src="' + (a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url) + '" alt="">');
      });
    }
    frame.open();
  });
  $(document).on("click", ".zxl-unpick", function () { $("#zxl_share").val("0"); $(".zxl-share-prev").empty(); });
  $("[data-count]").each(function () {
    var el = $(this), out = $('<span class="zxl-count"></span>').insertAfter(el);
    var upd = function () { var v = el.val(), w = v.trim() ? v.trim().split(/\s+/).length : 0; out.text(v.length + " characters · " + w + " words"); };
    el.on("input", upd); upd();
  });
});
