/* Moyasys admin: image picker for bilingual field boxes */
jQuery(function ($) {
  $(document).on("click", ".moy-pick", function (e) {
    e.preventDefault();
    var box = $(this).closest(".moy-image");
    var frame = wp.media({ title: "Choose image", button: { text: "Use this image" }, library: { type: "image" }, multiple: false });
    frame.on("select", function () {
      var a = frame.state().get("selection").first().toJSON();
      var url = (a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url);
      box.find("input").val(a.id);
      box.find("img").attr("src", url).prop("hidden", false);
      box.find(".moy-clear").prop("hidden", false);
    });
    frame.open();
  });
  $(document).on("click", ".moy-clear", function (e) {
    e.preventDefault();
    var box = $(this).closest(".moy-image");
    box.find("input").val("");
    box.find("img").attr("src", "").prop("hidden", true);
    $(this).prop("hidden", true);
  });
});
