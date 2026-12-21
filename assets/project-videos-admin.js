(function ($) {
  "use strict";

  function syncIds($field) {
    var ids = $field
      .find(".kv2ps-video-item")
      .map(function () {
        return $(this).attr("data-id");
      })
      .get();
    $field.find(".kv2ps-video-ids").val(ids.join(",")).trigger("change");
  }

  function buildCard(item) {
    var title = item.title || item.filename || kv2psProjectVideos.unknownTitle;
    var mime = item.mime || "video";
    var $card = $('<div class="kv2ps-video-item">').attr("data-id", String(item.id));
    var $video = $("<video>").attr({
      src: item.url,
      controls: true,
      preload: "metadata",
      playsinline: "playsinline",
    });
    var $meta = $('<div class="kv2ps-video-meta">').append(
      $("<strong>").text(title),
      $("<span>").text(mime),
    );
    var $remove = $('<button class="button-link-delete kv2ps-remove-video" type="button">')
      .attr("aria-label", kv2psProjectVideos.removeLabel)
      .text("×");

    return $card.append($video, $meta, $remove);
  }

  $(document).on("click", ".kv2ps-select-videos", function (event) {
    event.preventDefault();
    var $field = $(this).closest(".kv2ps-video-field");
    var frame = wp.media({
      title: kv2psProjectVideos.mediaTitle,
      button: { text: kv2psProjectVideos.mediaButton },
      library: { type: "video" },
      multiple: true,
    });

    frame.on("select", function () {
      var existing = $field
        .find(".kv2ps-video-item")
        .map(function () {
          return String($(this).attr("data-id"));
        })
        .get();

      frame
        .state()
        .get("selection")
        .each(function (attachment) {
          var item = attachment.toJSON();
          var id = String(item.id);
          if (existing.indexOf(id) !== -1) {
            return;
          }
          existing.push(id);
          $field.find(".kv2ps-video-preview").append(buildCard(item));
        });

      syncIds($field);
    });

    frame.open();
  });

  $(document).on("click", ".kv2ps-remove-video", function () {
    var $field = $(this).closest(".kv2ps-video-field");
    $(this).closest(".kv2ps-video-item").remove();
    syncIds($field);
  });

  $(function () {
    $(".kv2ps-video-preview").sortable({
      items: ".kv2ps-video-item",
      handle: ".kv2ps-video-meta",
      cursor: "move",
      update: function () {
        syncIds($(this).closest(".kv2ps-video-field"));
      },
    });
  });
})(jQuery);
