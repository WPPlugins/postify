/**
 * Editor side of the "Postify Archive Layout" block. The block renders on the
 * server, for the archive being viewed, so the editor shows a placeholder.
 */
(function (wp) {
  if (!wp || !wp.blocks) return;
  var el = wp.element.createElement;
  var __ = wp.i18n.__;
  var useBlockProps = wp.blockEditor.useBlockProps;

  wp.blocks.registerBlockType("postify/archive-layout", {
    edit: function () {
      return el(
        "div",
        useBlockProps({
          style: {
            border: "1px dashed #8c99a8",
            borderRadius: "8px",
            padding: "28px 24px",
            textAlign: "center",
            background: "rgba(15,111,184,.04)",
          },
        }),
        el("strong", { style: { display: "block", fontSize: "16px", marginBottom: "6px" } }, __("Postify Archive Layout", "postify")),
        el(
          "span",
          { style: { fontSize: "13px", opacity: 0.8 } },
          __("The archive's title, description and posts, shown with the layout chosen in Postify › Settings › Archive Pages.", "postify")
        )
      );
    },
    save: function () {
      return null;
    },
  });
})(window.wp);
