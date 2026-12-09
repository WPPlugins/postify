document.querySelectorAll(".event_meta_address").forEach((address) => {
  const spans = address.querySelectorAll("span");

  spans.forEach((span, index) => {
    span.textContent = span.textContent.replace(/,\s*$/, "");

    if (spans.length >= 2 && index < spans.length - 1) {
      span.textContent += ",";
    }
  });
});
function isGutenbergEditor() {
  return (
    typeof wp !== "undefined" && wp.data && wp.data.select("core/block-editor")
  );
}

jQuery(document).ready(function ($) {
  "use strict";

  $(".show_hide_filter").on("click", function (e) {
    e.preventDefault();
    e.stopPropagation();

    // Only this layout's filters: other layouts on the page keep theirs.
    const $scope = $(this).closest(".ta-container");
    const $bars = $scope.length ? $scope.find(".postify__filter_bar") : $(".postify__filter_bar");
    $bars.toggleClass("active");

    // Toggle button text
    const isActive = $bars.hasClass("active");
    $(this).attr("aria-expanded", isActive ? "true" : "false");
    const showHtml = $(this).data("show_button");
    const hideHtml = $(this).data("hide_button");

    $(this).html(isActive ? hideHtml : showHtml);
  });

  // Swiper's `.swiper-lazy-preloader` spinner has no CSS "done" state — it spins until Swiper
  // deletes the element. Swiper 11 only ever does that for images it can match with
  // `[loading="lazy"]`, and only while wiring up at init: `unlazy()` then strips that attribute
  // from in-view slides, and nothing re-scans afterwards. (The `lazy` option this plugin passes
  // to Swiper is also a no-op — the lazy module was removed back in Swiper 9.) So on every path
  // where that one-shot pass misses an image — a slide swapped in by AJAX filtering/pagination,
  // a cached image that was already `complete`, cube/flip where the carousel disables lazy —
  // the spinner is left sitting on top of a fully loaded image forever. Clear them ourselves
  // instead of relying on Swiper's bookkeeping.
  function postify_remove_preloader($preloader) {
    $preloader.remove();
  }

  function postify_sync_swiper_preloaders(context) {
    var $scope = context ? $(context) : $(document);
    $scope.find(".swiper-lazy-preloader").each(function () {
      var $preloader = $(this);
      var $img = $preloader
        .closest(".postify__item--thumbnail")
        .find("img")
        .first();
      // A video/audio thumbnail renders no <img>, so nothing would ever clear the spinner.
      if (!$img.length) {
        postify_remove_preloader($preloader);
        return;
      }
      // `complete` is also true for images that failed, which is what we want — either way
      // there is nothing left to wait for.
      if ($img[0].complete) {
        postify_remove_preloader($preloader);
        return;
      }
      $img.one("load.postifyPreloader error.postifyPreloader", function () {
        postify_remove_preloader($preloader);
      });
    });
  }

  // `load` does not bubble, so this has to listen in the capture phase. It catches any image
  // that finishes after the sweep above — including the duplicate slides Swiper builds for
  // loop mode, which are cloned complete with a copy of the preloader.
  document.addEventListener(
    "load",
    function (e) {
      var img = e.target;
      if (!img || "IMG" !== img.tagName) {
        return;
      }
      var $preloader = $(img)
        .closest(".postify__item--thumbnail")
        .find(".swiper-lazy-preloader");
      if ($preloader.length) {
        postify_remove_preloader($preloader);
      }
    },
    true,
  );

  postify_sync_swiper_preloaders();
  $(window).on("load.postifyPreloader", function () {
    postify_sync_swiper_preloaders();
  });

  var postify_myScript = function () {
    if ($(".ta-container").length > 0) {
      $(".ta-container").each(function () {
        var postify_container = $(this),
          postify_container_id = postify_container.attr("id"),
          postify_Wrapper_ID = "#" + postify_container_id,
          postify_sid = $(postify_Wrapper_ID).data("sid"), // The Shortcode ID.
          layout_preset = $(postify_Wrapper_ID).data("layout"),
          postifyCarousel = $(
            "#" + postify_container_id + " .ta-postify-carousel",
          ),
          postifyAccordion = $(
            "#" + postify_container_id + " .ta-collapse",
          ),
          postifyfilter = $(
            "#" + postify_container_id + ".postify-filter-wrapper",
          ),
          ajaxurl = ta_postify.ajaxurl,
          nonce = ta_postify.nonce,
          postifyCarouselDir = postifyCarousel.attr("dir"),
          postifySwiper,
          postifyCarouselData = postifyCarousel.data("carousel");

        if (postifyCarousel.length > 0) {
          var mobile_land = parseInt(
              postifyCarouselData.responsive.mobile_landscape,
            ),
            tablet_size = parseInt(postifyCarouselData.responsive.tablet),
            desktop_size = parseInt(postifyCarouselData.responsive.desktop),
            lg_desktop_size = parseInt(
              postifyCarouselData.responsive.lg_desktop,
            );
        }

        // Carousel Init function.
        function postify_carousel_init() {
          // Carousel ticker mode.
          if (postifyCarouselData.mode == "ticker") {
            var item = postifyCarousel.find(
              ".swiper-wrapper .swiper-slide",
            ).length;
            postifySwiper = postifyCarousel.find(".swiper-wrapper").bxSlider({
              mode: "horizontal",
              moveSlides: 1,
              slideMargin: postifyCarouselData.spaceBetween,
              infiniteLoop: postifyCarouselData.loop,
              slideWidth: postifyCarouselData.ticker_width,
              minSlides: postifyCarouselData.slidesPerView.mobile,
              maxSlides: postifyCarouselData.slidesPerView.lg_desktop,
              speed: postifyCarouselData.ticker_speed * item,
              ticker: true,
              tickerHover: postifyCarouselData.stop_onHover,
              autoDirection: postifyCarouselDir,
            });
          }

          // Carousel Swiper for Standard & Center mode.
          if (
            postifyCarouselData.mode == "standard" ||
            postifyCarouselData.mode == "multi-rows" ||
            postifyCarouselData.mode == "center"
          ) {
            var postifyIsCoverflow =
              postifyCarouselData.effect == "coverflow";

            if (
              postifyCarouselData.effect == "fade" ||
              postifyCarouselData.effect == "cube" ||
              postifyCarouselData.effect == "flip" ||
              postifyIsCoverflow
            ) {
              // The value a responsive setting takes at this width — the same
              // breakpoints the Slide effect hands Swiper further down. This
              // branch used to stop at Mobile Landscape, so the Mobile value of
              // Column(s) and Rows was never read.
              var postifyAtWidth = function (map, fallback) {
                var w = $(window).width();
                var v;
                if (w > lg_desktop_size) v = map.lg_desktop;
                else if (w > desktop_size) v = map.desktop;
                else if (w > tablet_size) v = map.tablet;
                else if (w > mobile_land) v = map.mobile_landscape;
                else v = map.mobile;
                return Math.max(1, parseInt(v, 10) || fallback);
              };
              var slidePerView = postifyAtWidth(postifyCarouselData.slidesPerView, 1);

              // Coverflow — Standard and Multi Row alike. Every coverflow card
              // is one column: a single event, or with Multi Row, that column's
              // events stacked top to bottom. Column(s) sets how many cards are
              // in view.
              //
              // Coverflow used to be grouped like fade/cube/flip, which show a
              // whole page at a time: Column(s) events side by side inside one
              // 420px card. With three columns that left each event ~140px
              // wide, tilted, and the rest of the carousel empty. Multi Row
              // coverflow also used to hand Swiper `grid.rows` on top, laying
              // the rows out twice.
              var postifyColumnCoverflow = postifyIsCoverflow;
              var postifyRowsNow =
                postifyColumnCoverflow && postifyCarouselData.mode == "multi-rows"
                  ? postifyAtWidth(postifyCarouselData.slidesRow, 1)
                  : 1;

              // A column stacks its events at full width; the other effects keep
              // their page of `slidePerView` events side by side.
              var postifyGroupSize = postifyColumnCoverflow
                ? postifyRowsNow
                : slidePerView;

              $(
                postify_Wrapper_ID +
                  " .ta-postify-carousel .swiper-wrapper > .postify__carousel_item",
              )
                .css(
                  "width",
                  postifyColumnCoverflow ? "100%" : 100 / slidePerView + "%",
                )
                .removeClass("swiper-slide");
              var fade_items = $(
                postify_Wrapper_ID +
                  " .ta-postify-carousel .swiper-wrapper > .postify__carousel_item",
              );
              var style = postifyColumnCoverflow
                ? "marginBottom"
                : postifyCarouselDir == "rtl"
                  ? "marginLeft"
                  : "marginRight";
              for (var i = 0; i < fade_items.length; i += postifyGroupSize) {
                var postifyGroup = fade_items.slice(i, i + postifyGroupSize);
                postifyGroup.wrapAll(
                  postifyColumnCoverflow
                    ? '<div class="swiper-slide postify-coverflow-column"></div>'
                    : '<div class="swiper-slide"></div>',
                );
                if (postifyColumnCoverflow) {
                  // Space between the events in a column, none under the last.
                  postifyGroup.css(style, postifyCarouselData.spaceBetween + "px");
                  postifyGroup.last().css(style, 0);
                  // Swiper gives every slide the carousel's full height; a
                  // column sizes to the events it holds, stacked in order.
                  postifyGroup.parent().css({
                    display: "flex",
                    "flex-direction": "column",
                    height: "auto",
                  });
                } else {
                  fade_items.eq(i - 1).css(style, 0);
                }
              }
              // Coverflow pages through whole columns, edge to edge,
              // like the plain Slide effect does. Coverflow still tilts every
              // column around the middle of the carousel (Swiper measures the
              // tilt from the viewport centre, not from the active slide), so
              // nothing needs centring: a centred active column put half-columns
              // at both edges whenever Columns was even (2 on tablet), and left
              // the carousel empty beside the first and last columns.
              var postifyColumnsNow = slidePerView;
              postifySwiper = new PostifySwiper(
                "#" + postify_container_id + " .ta-postify-carousel",
                {
                  speed: postifyCarouselData.speed,
                  slidesPerView: postifyColumnCoverflow ? postifyColumnsNow : 1,
                  spaceBetween: postifyCarouselData.spaceBetween,
                  loop: postifyCarouselData.loop,
                  effect: postifyCarouselData.effect,
                  // Coverflow scrolls columns, so Slides To Scroll applies per
                  // breakpoint as it does for Slide. Fade/cube/flip turn whole
                  // pages and keep the single value they always used.
                  slidesPerGroup: postifyColumnCoverflow
                    ? Math.min(
                        postifyAtWidth(postifyCarouselData.slideToScroll, 1),
                        postifyColumnsNow,
                      )
                    : postifyCarouselData.slideToScroll.mobile,
                  preloadImages: false,
                  observer: true,
                  runCallbacksOnInit: false,
                  initialSlide: 0,
                  // No `grid` here: this branch groups events into slides
                  // itself, so Swiper's Grid module would lay the rows out a
                  // second time (see the grouping above).
                  autoHeight:
                    postifyCarouselData.slidesRow.lg_desktop > "1" ||
                    postifyCarouselData.slidesRow.desktop > "1" ||
                    postifyCarouselData.slidesRow.tablet > "1" ||
                    postifyCarouselData.slidesRow.mobile_landscape > "1" ||
                    postifyCarouselData.slidesRow.mobile > "1"
                      ? false
                      : postifyCarouselData.autoHeight,
                  simulateTouch: postifyCarouselData.simulateTouch,
                  allowTouchMove: postifyCarouselData.allowTouchMove,
                  mousewheel: postifyCarouselData.slider_mouse_wheel,
                  // Once only: this used to be declared twice, and the later
                  // key (center_mode) overrode the coverflow one.
                  centeredSlides: postifyColumnCoverflow
                    ? false
                    : postifyCarouselData.center_mode,
                  lazy: postifyCarouselData.lazy,
                  pagination:
                    postifyCarouselData.pagination == true
                      ? {
                          el: ".swiper-pagination",
                          clickable: true,
                          dynamicBullets: postifyCarouselData.dynamicBullets,
                          renderBullet: function (index, className) {
                            if (postifyCarouselData.bullet_types == "number") {
                              return (
                                '<span class="' +
                                className +
                                '">' +
                                (index + 1) +
                                "</span>"
                              );
                            } else {
                              return '<span class="' + className + '"></span>';
                            }
                          },
                        }
                      : false,
                  autoplay: {
                    delay: postifyCarouselData.autoplay_speed,
                  },
                  navigation:
                    postifyCarouselData.navigation == true
                      ? {
                          nextEl: ".postify-button-next",
                          prevEl: ".postify-button-prev",
                        }
                      : false,
                  fadeEffect: {
                    crossFade: true,
                  },
                  cubeEffect: {
                    shadow: true,
                    slideShadows: true,
                    shadowOffset: 20,
                    shadowScale: 0.94,
                  },
                  flipEffect: {
                    slideShadows: true,
                    limitRotation: true,
                  },
                  coverflowEffect: {
                    rotate: 35,
                    stretch: 0,
                    depth: 120,
                    modifier: 1,
                    slideShadows: false,
                  },
                  a11y: {
                    enabled: postifyCarouselData.enabled,
                    prevSlideMessage: postifyCarouselData.prevSlideMessage,
                    nextSlideMessage: postifyCarouselData.nextSlideMessage,
                    firstSlideMessage: postifyCarouselData.firstSlideMessage,
                    lastSlideMessage: postifyCarouselData.lastSlideMessage,
                    paginationBulletMessage:
                      postifyCarouselData.paginationBulletMessage,
                  },
                  keyboard: {
                    enabled:
                      postifyCarouselData.keyboard === "true" ? true : false,
                  },
                  // Coverflow shows exactly the Column(s) it was given.
                  // Coverflow angles the side columns away, and an angled card
                  // projects narrower than its slot — so the column beyond it
                  // showed through at each edge, and a 3-column carousel read as
                  // four or five. With the columns aligned to the left edge,
                  // slide.progress is 0 for the first column in view and
                  // -(Columns - 1) for the last; anything more than half a column
                  // outside that range is faded out, and taken out of the tab
                  // order and pointer hit-testing while it is.
                  watchSlidesProgress: postifyColumnCoverflow,
                  on: postifyColumnCoverflow
                    ? {
                        progress: function (swiper) {
                          var last = -(postifyColumnsNow - 1);
                          // Swiper counts progress the other way in RTL: the
                          // columns in view run 0 … +(Columns - 1) there.
                          var sign = swiper.rtlTranslate ? -1 : 1;
                          swiper.slides.forEach(function (slide) {
                            var at = sign * slide.progress;
                            var out = at > 0.5 || at < last - 0.5;
                            slide.style.opacity = out ? "0" : "1";
                            slide.style.pointerEvents = out ? "none" : "";
                            slide.setAttribute("aria-hidden", out ? "true" : "false");
                          });
                        },
                        setTransition: function (swiper, duration) {
                          // Fade on the same clock as the coverflow movement.
                          swiper.slides.forEach(function (slide) {
                            slide.style.transitionProperty = "transform, opacity";
                            slide.style.transitionDuration = duration + "ms";
                          });
                        },
                      }
                    : {},
                },
              );
            } else {
              postifySwiper = new PostifySwiper(
                "#" + postify_container_id + " .ta-postify-carousel",
                {
                  speed: postifyCarouselData.speed,
                  slidesPerView: postifyCarouselData.slidesPerView.mobile,
                  spaceBetween: postifyCarouselData.spaceBetween,
                  loop: postifyCarouselData.loop,
                  effect: postifyCarouselData.effect,
                  slidesPerGroup: postifyCarouselData.slideToScroll.mobile,
                  preloadImages: false,
                  observer: true,
                  runCallbacksOnInit: false,
                  initialSlide: 0,
                  grid: {
                    rows: postifyCarouselData.slidesRow.mobile,
                    fill: "row",
                  },
                  autoHeight:
                    postifyCarouselData.slidesRow.lg_desktop > "1" ||
                    postifyCarouselData.slidesRow.desktop > "1" ||
                    postifyCarouselData.slidesRow.tablet > "1" ||
                    postifyCarouselData.slidesRow.mobile_landscape > "1" ||
                    postifyCarouselData.slidesRow.mobile > "1"
                      ? false
                      : postifyCarouselData.autoHeight,
                  simulateTouch: postifyCarouselData.simulateTouch,
                  allowTouchMove: postifyCarouselData.allowTouchMove,
                  mousewheel: postifyCarouselData.slider_mouse_wheel,
                  centeredSlides: postifyCarouselData.center_mode,
                  lazy: postifyCarouselData.lazy,
                  pagination:
                    postifyCarouselData.pagination == true
                      ? {
                          el: ".swiper-pagination",
                          clickable: true,
                          dynamicBullets: postifyCarouselData.dynamicBullets,
                          renderBullet: function (index, className) {
                            if (postifyCarouselData.bullet_types == "number") {
                              return (
                                '<span class="' +
                                className +
                                '">' +
                                (index + 1) +
                                "</span>"
                              );
                            } else {
                              return '<span class="' + className + '"></span>';
                            }
                          },
                        }
                      : false,
                  autoplay: {
                    delay: postifyCarouselData.autoplay_speed,
                  },
                  navigation:
                    postifyCarouselData.navigation == true
                      ? {
                          nextEl: ".postify-button-next",
                          prevEl: ".postify-button-prev",
                        }
                      : false,
                  breakpoints: {
                    [mobile_land]: {
                      slidesPerView:
                        postifyCarouselData.slidesPerView.mobile_landscape,
                      slidesPerGroup:
                        postifyCarouselData.slideToScroll.mobile_landscape,
                      grid: {
                        rows: postifyCarouselData.slidesRow.mobile_landscape,
                      },
                      navigation:
                        postifyCarouselData.navigation_mobile == true
                          ? {
                              nextEl: ".postify-button-next",
                              prevEl: ".postify-button-prev",
                            }
                          : false,
                      pagination:
                        postifyCarouselData.pagination_mobile == true
                          ? {
                              el: ".swiper-pagination",
                              clickable: true,
                              dynamicBullets:
                                postifyCarouselData.dynamicBullets,
                              renderBullet: function (index, className) {
                                if (
                                  postifyCarouselData.bullet_types == "number"
                                ) {
                                  return (
                                    '<span class="' +
                                    className +
                                    '">' +
                                    (index + 1) +
                                    "</span>"
                                  );
                                } else {
                                  return (
                                    '<span class="' + className + '"></span>'
                                  );
                                }
                              },
                            }
                          : false,
                    },
                    [tablet_size]: {
                      slidesPerView: postifyCarouselData.slidesPerView.tablet,
                      slidesPerGroup: postifyCarouselData.slideToScroll.tablet,
                      grid: {
                        rows: postifyCarouselData.slidesRow.tablet,
                      },
                    },
                    [desktop_size]: {
                      slidesPerView: postifyCarouselData.slidesPerView.desktop,
                      slidesPerGroup:
                        postifyCarouselData.slideToScroll.desktop,
                      grid: {
                        rows: postifyCarouselData.slidesRow.desktop,
                      },
                    },
                    [lg_desktop_size]: {
                      slidesPerView:
                        postifyCarouselData.slidesPerView.lg_desktop,
                      slidesPerGroup:
                        postifyCarouselData.slideToScroll.lg_desktop,
                      grid: {
                        rows: postifyCarouselData.slidesRow.lg_desktop,
                      },
                    },
                  },
                  fadeEffect: {
                    crossFade: true,
                  },
                  a11y: {
                    enabled: postifyCarouselData.enabled,
                    prevSlideMessage: postifyCarouselData.prevSlideMessage,
                    nextSlideMessage: postifyCarouselData.nextSlideMessage,
                    firstSlideMessage: postifyCarouselData.firstSlideMessage,
                    lastSlideMessage: postifyCarouselData.lastSlideMessage,
                    paginationBulletMessage:
                      postifyCarouselData.paginationBulletMessage,
                  },
                  keyboard: {
                    enabled:
                      postifyCarouselData.keyboard === "true" ? true : false,
                  },
                },
              );
            }
            if (postifyCarouselData.autoplay === false) {
              postifySwiper.autoplay.stop();
            }
            if (
              postifyCarouselData.stop_onHover &&
              postifyCarouselData.autoplay
            ) {
              $(postifyCarousel).on({
                mouseenter: function () {
                  postifySwiper.autoplay.stop();
                },
                mouseleave: function () {
                  postifySwiper.autoplay.start();
                },
              });
            }
            $(window).on("resize", function () {
              postifySwiper.update();
            });
            $(window).trigger("resize");
          }
        }
        if (postifyCarousel.length > 0) {
          postify_carousel_init();
        }
        $(
          ".ta-overlay.ta-postify-post,.ta-content-box.ta-postify-post",
          postify_Wrapper_ID,
        ).on("mouseover", function () {
          $(this)
            .find(
              ".postify__item__content.animated:not(.postify_hover)",
            )
            .addClass("postify_hover");
        });

        // Same-height equalization is handled globally by `same_height_item()`
        // below, which iterates every `.ta-postify-section.postify_same_height`
        // independently — so multiple shortcodes on one page each get their
        // own image-wait and row-grouping pass.

        /**
         * postify Post Popup.
         *
         * Script start to enable Post Ajax Popup.
         *
         * @since 2.0.0
         */
        // Post all Id list.
        function postify_event_id_list() {
          var list = new Array();
          $(postify_Wrapper_ID)
            .find(".postify__item")
            .each(function (index) {
              list.push($(this).data("id"));
            });
          return list;
        }

        // Return array key number of a value.
        function postify_val2key(val, array) {
          for (var all_key in array) {
            if (array[all_key] == val) {
              return all_key;
            }
          }
          return false;
        }

        // Go to previous array key.
        function postify_array_key_prev(all_key, postify_id_length) {
          all_key--;
          if (all_key < 0) {
            all_key = postify_id_length - 1;
          }
          return all_key;
        }

        // Go to next array key.
        function postify_array_key_next(all_key, postify_id_length) {
          all_key++;
          if (all_key > postify_id_length - 1) {
            all_key = 0;
          }
          return all_key;
        }

        // Change Popup content on next prev button click.
        function ajax_popup_next_prev(id, shortcode_id, url) {
          $.ajax({
            type: "POST",
            url: url,
            data: {
              event_id: id,
              scode_id: shortcode_id,
              nonce: nonce,
              action: "postify_post_popup_next_prev",
            },
            success: function (response) {
              var $data = $(response);
              var $newElements = $data.css({
                opacity: 0,
              });
              $(".popup_ajax_content").html($newElements);
              $newElements.animate({
                opacity: 1,
              });
            },
          });
        }

        // Popup modal on ajax.
        $(function () {
          var postify_array_key;
          var postify_id_list;
          var postify_id_length;
          $(postify_Wrapper_ID).on(
            "click",
            ".popup-modal",
            function (event) {
              event.preventDefault();
              event.stopPropagation();
              var that = $(this),
                active_id = that.parents(".postify__item").data("id");
              postify_id_list = postify_event_id_list();
              postify_array_key = postify_val2key(
                active_id,
                postify_id_list,
              );
              postify_id_length = postify_id_list.length;
              $.ajax({
                type: "POST",
                url: ajaxurl,
                data: {
                  event_id: active_id,
                  scode_id: postify_sid, // The shortcode ID, gets from the container.
                  action: "postify_post_popup",
                  nonce: nonce,
                },
                success: function (response) {
                  var $data = $(response);
                  var $newElements = $data.css({
                    opacity: 0,
                  });
                  $.magnificPopup.open({
                    type: "inline",
                    mainClass:
                      "postify-popup postify-popup-" + postify_sid,
                    showCloseBtn: false,
                    closeBtnInshortcode_ide: false,
                    enableEscapeKey: true,
                    closeOnBgClick: true,
                    items: {
                      src: $newElements,
                    },
                    callbacks: {
                      open: function () {
                        postify_id_length = postify_id_list.length;
                      },
                    },
                  });
                  $newElements.animate({
                    opacity: 1,
                  });
                },
              });

              // Popup Next.
              $(document).on(
                "click",
                ".postify-popup-button-next",
                function (event) {
                  event.preventDefault();
                  event.stopPropagation();
                  postify_array_key = postify_array_key_next(
                    postify_array_key,
                    postify_id_length,
                  );
                  ajax_popup_next_prev(
                    postify_id_list[postify_array_key],
                    postify_sid,
                    ajaxurl,
                  );
                },
              );
              // Popup Prev.
              $(document).on(
                "click",
                ".postify-popup-button-prev",
                function (event) {
                  event.preventDefault();
                  event.stopPropagation();
                  postify_array_key = postify_array_key_prev(
                    postify_array_key,
                    postify_id_length,
                  );
                  ajax_popup_next_prev(
                    postify_id_list[postify_array_key],
                    postify_sid,
                    ajaxurl,
                  );
                },
              );
            },
          );
        });

        // Ajax Action for Live filter.
        var keyword = "",
          taxonomy = "",
          term_id = "",
          page = "",
          ta_postify_lang = $(postify_Wrapper_ID).data("lang"),
          postify_hash_url = Array(),
          postify_last_filter = "";

        // Every filter change fires four AJAX requests (grid, both pagination
        // bars and the filter bar), and each of those runs several unbounded
        // event queries in PHP. Firing that set on every keystroke means a short
        // search term puts dozens of query-heavy requests on the server at the
        // same time, which is enough to exhaust the database connection pool on
        // shared hosting. Keep at most one request of each kind alive: a new one
        // aborts the request it supersedes.
        var postify_xhr = {};
        var postify_search_timer = null;
        var postify_last_keyword = null;
        var postify_search_delay = 400;

        function postify_ajax_send(request_key, settings) {
          if (postify_xhr[request_key]) {
            postify_xhr[request_key].abort();
          }
          var xhr = jQuery.ajax(settings);
          postify_xhr[request_key] = xhr;
          xhr.always(function () {
            if (postify_xhr[request_key] === xhr) {
              delete postify_xhr[request_key];
            }
          });
          return xhr;
        }

        // A request that lands while the database is unreachable — or while PHP
        // is out of workers or memory — answers with a full WordPress error page
        // instead of a markup fragment. Injecting that into the results
        // container is what makes the "Error establishing a database connection"
        // notice flash on screen mid-search, so discard those responses and
        // leave the currently rendered results alone.
        function postify_is_error_response(data) {
          if (typeof data !== "string") {
            return false;
          }
          return /Error establishing a database connection|There has been a critical error|wp-die-message|<html[\s>]/i.test(
            data,
          );
        }

        function postify_ajax_action(selected_term_list = null) {
          var formData = $(this).serialize();
          postify_ajax_send("postify_post_order", {
            url: ajaxurl,
            type: "POST",
            data: {
              action: "postify_post_order",
              id: postify_sid,
              lang: ta_postify_lang,
              keyword: keyword,
              taxonomy: taxonomy,
              term_id: term_id,
              nonce: nonce,
              term_list: selected_term_list,
              formData,
            },
            success: function (data) {
              if (isGutenbergEditor()) return;
              if (postify_is_error_response(data)) return;
              var $data = $(data);
              var $newElements = $data;

              if ($(postify_Wrapper_ID).hasClass("postify-masonry")) {
                var $event_wrapper = $(
                  ".postify .ta-row",
                  postify_Wrapper_ID,
                );
                $event_wrapper.masonry("destroy");
                $event_wrapper.html($newElements).imagesLoaded(function () {
                  $event_wrapper.masonry();
                });
              } else if (postifyCarousel.length > 0) {
                if (postifyCarouselData.mode == "ticker") {
                  postifySwiper.destroySlider();
                  $(".swiper-wrapper", postify_Wrapper_ID).html(
                    $newElements,
                  );
                  postify_carousel_init();
                  postifySwiper.reloadSlider();
                } else {
                  postifySwiper.destroy(true, true);
                  $(".swiper-wrapper", postify_Wrapper_ID).html(
                    $newElements,
                  );
                  postify_carousel_init();
                }
              } else {
                var $newElements = $data.css({
                  opacity: 0,
                });
                $(
                  ".postify .ta-row, .postify-timeline-grid, .ta-collapse, .table-responsive tbody",
                  postify_Wrapper_ID,
                ).html($newElements);
                var $newElements = $data.css({
                  opacity: 1,
                });
              }
              postify_lazyload();
              postify_sync_swiper_preloaders();
            },
          });
        }

        // Pagination.
        function postify_pagination_action(selected_term_list = null) {
          var LoadMoreText = $(
            ".ta-postify-pagination-data",
            postify_Wrapper_ID,
          ).data("loadmoretext");
          var EndingMessage = $(
            ".ta-postify-pagination-data",
            postify_Wrapper_ID,
          ).data("endingtext");
          postify_ajax_send("postify_post_pagination_bar_mobile", {
            url: ajaxurl,
            type: "POST",
            data: {
              action: "postify_post_pagination_bar_mobile",
              id: postify_sid,
              lang: ta_postify_lang,
              keyword: keyword,
              taxonomy: taxonomy,
              term_id: term_id,
              page: page,
              nonce: nonce,
              term_list: selected_term_list,
            },
            success: function (data) {
              if (isGutenbergEditor()) return;
              if (postify_is_error_response(data)) return;
              var $data = $(data);
              var $newElements = $data;
              $(
                ".postify__event_pagination.postify-on-mobile:not(.no_ajax)",
                postify_Wrapper_ID,
              ).html($newElements);
              if (
                Pagination_Type == "infinite_scroll" ||
                Pagination_Type == "ajax_load_more"
              ) {
                $(".postify-load-more", postify_Wrapper_ID)
                  .removeClass("finished")
                  .removeClass("postify-hide")
                  .html(
                    '<button data-postify-processing="0">' +
                      LoadMoreText +
                      "</button>",
                  );
                if (
                  !$(
                    ".postify__event_pagination a",
                    postify_Wrapper_ID,
                  ).length
                ) {
                  $(".postify-load-more", postify_Wrapper_ID)
                    .show()
                    .html(EndingMessage);
                }
              }
              if (Pagination_Type == "infinite_scroll") {
                $(".postify-load-more", postify_Wrapper_ID).addClass(
                  "postify-hide",
                );
              }
            },
          });
          postify_ajax_send("postify_post_pagination_bar", {
            url: ajaxurl,
            type: "POST",
            data: {
              action: "postify_post_pagination_bar",
              id: postify_sid,
              lang: ta_postify_lang,
              keyword: keyword,
              taxonomy: taxonomy,
              term_id: term_id,
              page: page,
              nonce: nonce,
              term_list: selected_term_list,
            },
            success: function (data) {
              if (isGutenbergEditor()) return;
              if (postify_is_error_response(data)) return;
              var $data = $(data);
              var $newElements = $data;
              $(
                ".postify__event_pagination.postify-on-desktop:not(.no_ajax)",
                postify_Wrapper_ID,
              ).html($newElements);
              if (
                Pagination_Type == "infinite_scroll" ||
                Pagination_Type == "ajax_load_more"
              ) {
                $(".postify-load-more", postify_Wrapper_ID)
                  .removeClass("finished")
                  .removeClass("postify-hide")
                  .html(
                    '<button data-postify-processing="0">' +
                      LoadMoreText +
                      "</button>",
                  );
              }
              if (Pagination_Type == "infinite_scroll") {
                $(".postify-load-more", postify_Wrapper_ID).addClass(
                  "postify-hide",
                );
              }
              if (
                !$(".postify__event_pagination a", postify_Wrapper_ID)
                  .length
              ) {
                $(".postify-load-more", postify_Wrapper_ID)
                  .show()
                  .html(EndingMessage);
              }
              postify_lazyload();
              postify_sync_swiper_preloaders();
            },
          });
        }
        // Live filter button reset on ajax call.
        function postify_live_filter_reset(selected_term_list = null) {
          // Show reset button when filter is active
          if (keyword !== "" || selected_term_list.length > 0) {
            $(".reset_search_filter", postify_Wrapper_ID).show();
            $(
              ".postify-on-desktop.no_ajax",
              postify_Wrapper_ID,
            ).hide();
          } else {
            $(".reset_search_filter", postify_Wrapper_ID).hide();
            $(
              ".postify-on-desktop.no_ajax",
              postify_Wrapper_ID,
            ).show();
          }
          var formData = $(this).serialize();

          postify_ajax_send("live_filter_reset", {
            url: ajaxurl,
            type: "POST",
            data: {
              action: "postify_live_filter_reset",
              id: postify_sid,
              lang: ta_postify_lang,
              keyword: keyword,
              taxonomy: taxonomy,
              term_id: term_id,
              nonce: nonce,
              term_list: selected_term_list,
              last_filter: postify_last_filter,
              formData,
            },
            success: function (data) {
              if (isGutenbergEditor()) return;
              if (postify_is_error_response(data)) return;
              var $data = $(data);
              var $newElements = $data.animate({
                opacity: 0.5,
              });
              $(".postify__filter_bar", postify_Wrapper_ID).html(
                $newElements,
              );
              $newElements.animate({
                opacity: 1,
              });
            },
          });
        }
        // Update Hash url array.
        function postify_hash_update_arr(
          postify_filter_keyword,
          filter_arr,
          key,
        ) {
          if (postify_hash_url.length > 0) {
            postify_hash_url.forEach(function (row) {
              if (
                $.inArray(
                  postify_filter_keyword,
                  row.postify_filter_keyword,
                )
              ) {
                row[key] = postify_filter_keyword;
              } else {
                postify_hash_url.push(filter_arr);
              }
            });
          } else {
            postify_hash_url.push(filter_arr);
          }
          return postify_hash_url;
        }
        // On normal pagination go to current shortcode.
        var url_hash = window.location.search;
        if (url_hash.indexOf("paged") >= 0) {
          var s_id = /paged(\d+)/.exec(url_hash)[1];
          var spscurrent_id = document.getElementById("postify_" + s_id);
          spscurrent_id.scrollIntoView();
        }
        // Update url.
        var selected_term_list = Array();
        // Initially hide the reset button
        $(".reset_search_filter", postify_Wrapper_ID).hide();

        // Ajax post search.
        var is_pagination_url_change = false;
        // Searching is debounced so a burst of typing produces one round of
        // requests once the visitor pauses, instead of one round per character.
        // Keystrokes that do not change the term (arrows, modifiers, tabbing)
        // are ignored outright.
        $("input.postify-search-field", postify_Wrapper_ID).on(
          "keyup",
          function () {
            var that = $(this);
            var current_keyword = that.val();

            if (current_keyword === postify_last_keyword) {
              return;
            }
            postify_last_keyword = current_keyword;

            clearTimeout(postify_search_timer);
            postify_search_timer = setTimeout(function () {
              keyword = current_keyword;
              postify_last_filter = "keyword";
              var postify_search_arr = { keyword, keyword };
              postify_live_filter_reset(selected_term_list);
              postify_hash_update_arr(
                keyword,
                postify_search_arr,
                "keyword",
              );
              postify_ajax_action(selected_term_list);
              postify_pagination_action();
              is_pagination_url_change = false;
              postify_hash_update_arr("page", { page: "" }, "page");
            }, postify_search_delay);
          },
        );

        $(".reset_search_filter", postify_Wrapper_ID).on(
          "click",
          function (e) {
            e.preventDefault();

            // Get the closest wrapper that includes both the button and input
            var $wrapper = $(this).closest(".postify_filter_wrapper");

            // Find the search input within that wrapper
            var $input = $wrapper.find("input.postify-search-field");

            // Reset the input value
            $input.val("");

            // Drop any search still waiting on the debounce timer, otherwise it
            // would fire straight after the reset and restore the old results.
            clearTimeout(postify_search_timer);

            // Reset global keyword and other filters
            keyword = "";
            postify_last_keyword = "";
            postify_last_filter = "keyword";
            var postify_search_arr = { keyword: "" };

            // Clear selected term list if needed
            selected_term_list = [];

            // Re-trigger filtering functions
            postify_live_filter_reset(selected_term_list);
            postify_hash_update_arr(
              "",
              postify_search_arr,
              "keyword",
            );
            postify_ajax_action(selected_term_list);
            postify_pagination_action();

            // Reset pagination
            is_pagination_url_change = false;
            postify_hash_update_arr("page", { page: "" }, "page");
          },
        );

        function postify_filter_push(myarr, item) {
          var found = false;
          var i = 0;
          while (i < myarr.length) {
            if (myarr[i] === item) {
              // Do the logic (delete or replace)
              found = true;
              break;
            }
            i++;
          }
          // Add the item
          if (!found) myarr.push(item);
          return myarr;
        }

        // Pre Filter Init.
        var tax_list = Array();
        $(".postify__filter_by", postify_Wrapper_ID)
          .find("option:selected, input:radio:checked")
          .each(function () {
            term_id = $(this).val();
            taxonomy = $(this).data("taxonomy");
            var selected_tax_length = selected_term_list.length;
            if (selected_tax_length > 0) {
              var selected_tax =
                selected_term_list[selected_tax_length - 1]["taxonomy"];
              selected_term_list.map(function (person) {
                if (person.taxonomy === taxonomy) {
                  person.term_id = term_id;
                }
              });
              // if ($.inArray(taxonomy, tax_list) == -1) {
              selected_term_list.push({
                taxonomy,
                term_id,
              });
              //  }
              if (
                selected_term_list[selected_tax_length - 1]["term_id"] ==
                  "all" &&
                selected_tax === taxonomy
              ) {
                tax_list = tax_list.filter(function (val) {
                  return val !== taxonomy;
                });
              } else {
                tax_list = postify_filter_push(tax_list, taxonomy);
              }
              selected_term_list = $.grep(selected_term_list, function (e, i) {
                return e.term_id != "all";
              });
            } else {
              selected_term_list.push({
                taxonomy,
                term_id,
              });
              selected_term_list = $.grep(selected_term_list, function (e, i) {
                return e.term_id != "all";
              });
              tax_list = Array(taxonomy);
            }
          });
        $("input.postify-search-field", postify_Wrapper_ID).each(
          function () {
            var that;
            var that = $(this);
            keyword = that.val();
          },
        );
        $(".postify__filter_by-checkbox", postify_Wrapper_ID).each(
          function () {
            var current_tax = $(this).data("taxonomy");
            var term_ids = "";
            $(this)
              .find("input[name='" + current_tax + "']:checkbox:checked")
              .each(function () {
                term_ids += $(this).val() + ",";
                taxonomy = $(this).data("taxonomy");
              });
            term_id = term_ids.replace(/,(?=\s*$)/, "");
            selected_term_list.map(function (person) {
              if (person.taxonomy === current_tax) {
                person.term_id = term_id;
              }
            });
            selected_term_list.push({
              taxonomy,
              term_id,
            });
          },
        );
        selected_term_list = $.grep(selected_term_list, function (e, i) {
          return e.term_id.length;
        });

        selected_term_list = selected_term_list
          .map(JSON.stringify)
          .reverse() // convert to JSON string the array content, then reverse it (to check from end to beginning)
          .filter(function (item, index, arr) {
            return arr.indexOf(item, index + 1) === -1;
          }) // check if there is any occurence of the item in whole array
          .reverse()
          .map(JSON.parse);
        // Filter by checkbox.
        $(postify_Wrapper_ID).on(
          "change",
          ".postify__filter_by-checkbox",
          function (e) {
            e.stopPropagation();
            e.preventDefault();
            $(
              ".postify__filter_by-checkbox",
              postify_Wrapper_ID,
            ).each(function () {
              var current_tax = $(this).data("taxonomy");
              var term_ids = "";
              $(this)
                .find("input[name='" + current_tax + "']:checkbox:checked")
                .each(function () {
                  term_ids += $(this).val() + ",";
                  taxonomy = $(this).data("taxonomy");
                });
              term_id = term_ids.replace(/,(?=\s*$)/, "");
              selected_term_list.map(function (person) {
                if (person.taxonomy === current_tax) {
                  person.term_id = term_id;
                }
              });
              selected_term_list.push({
                taxonomy,
                term_id,
              });
            });
            selected_term_list = $.grep(selected_term_list, function (e, i) {
              return e.term_id.length;
            });
            selected_term_list = selected_term_list
              .map(JSON.stringify)
              .reverse() // convert to JSON string the array content, then reverse it (to check from end to beginning)
              .filter(function (item, index, arr) {
                return arr.indexOf(item, index + 1) === -1;
              }) // check if there is any occurence of the item in whole array
              .reverse()
              .map(JSON.parse);
            var term_ids = "";
            $(this)
              .find("input:checkbox:checked")
              .each(function () {
                term_ids += $(this).val() + ",";
                taxonomy = $(this).data("taxonomy");
              });
            taxonomy = $(this).data("taxonomy");
            term_id = term_ids.replace(/,(?=\s*$)/, "");
            if (term_id.length > 0) {
              postify_last_filter = taxonomy;
            } else {
              postify_last_filter = postify_last_filter;
            }
            postify_hash_update_arr("page", { page: "" }, "page");
            postify_live_filter_reset(selected_term_list);
            postify_ajax_action(selected_term_list);
            postify_pagination_action(selected_term_list);
          },
        );
        // Filter by taxonomy.
        $(postify_Wrapper_ID).on(
          "change",
          ".postify__filter_by",
          function (e) {
            e.stopPropagation();
            e.preventDefault();
            $(this)
              .find("option:selected, input:radio:checked")
              .each(function () {
                term_id = $(this).val();
                taxonomy = $(this).data("taxonomy");
                var selected_tax_length = selected_term_list.length;
                if (selected_tax_length > 0) {
                  var selected_tax =
                    selected_term_list[selected_tax_length - 1]["taxonomy"];
                  selected_term_list.map(function (person) {
                    if (person.taxonomy === taxonomy) {
                      person.term_id = term_id;
                    }
                  });
                  // if ($.inArray(taxonomy, tax_list) == -1) {
                  selected_term_list.push({
                    taxonomy,
                    term_id,
                  });
                  //  }
                  if (
                    selected_term_list[selected_tax_length - 1]["term_id"] ==
                      "all" &&
                    selected_tax === taxonomy
                  ) {
                    tax_list = tax_list.filter(function (val) {
                      return val !== taxonomy;
                    });
                  } else {
                    tax_list = postify_filter_push(tax_list, taxonomy);
                  }
                  selected_term_list = $.grep(
                    selected_term_list,
                    function (e, i) {
                      return e.term_id != "all";
                    },
                  );
                } else {
                  selected_term_list.push({
                    taxonomy,
                    term_id,
                  });
                  tax_list = Array(taxonomy);
                }
              });
            if (term_id == "all") {
              postify_last_filter = postify_last_filter;
            } else {
              postify_last_filter = taxonomy;
            }
            selected_term_list = selected_term_list
              .map(JSON.stringify)
              .reverse()
              .filter(function (item, index, selected_term_list) {
                return selected_term_list.indexOf(item, index + 1) === -1;
              })
              .reverse()
              .map(JSON.parse);
            postify_hash_update_arr("page", { page: "" }, "page");
            postify_live_filter_reset(selected_term_list);
            postify_ajax_action(selected_term_list);
            postify_pagination_action(selected_term_list);
          },
        );

        // Event order asc/dsc.
        $(postify_Wrapper_ID).on(
          "change",
          ".postify__order",
          function (e) {
            var that;
            $(this)
              .find("option:selected, input:radio:checked")
              .each(function () {
                that = $(this);
                order = $(this).val();
              });
            var order_arr = { order, order };
            postify_hash_update_arr(order, order_arr, "order");
            postify_ajax_action();
            postify_pagination_action();
            postify_hash_update_arr("page", { page: "" }, "page");
          },
        );

        /**
         * Grid masonry.
         */
        if ($(postify_Wrapper_ID).hasClass("postify-masonry")) {
          var $postify_masonry_grid = $(postify_Wrapper_ID + " .ta-masonry_layout");
          $postify_masonry_grid.masonry({
            itemSelector: ".ta-masonry-item",
          });

          // The first layout runs before lazy-loaded thumbnails, web fonts and
          // late images have settled, so cards change height afterwards and
          // leave gaps. Re-run the layout (debounced) whenever that happens.
          var postify_masonry_timer;
          var postify_masonry_relayout = function () {
            clearTimeout(postify_masonry_timer);
            postify_masonry_timer = setTimeout(function () {
              if ($postify_masonry_grid.data("masonry")) {
                $postify_masonry_grid.masonry("layout");
              }
            }, 60);
          };
          if ($postify_masonry_grid[0]) {
            $postify_masonry_grid[0].addEventListener(
              "load",
              function (e) {
                if (e.target && "IMG" === e.target.tagName) {
                  postify_masonry_relayout();
                }
              },
              true,
            );
          }
          $(window).on("load", postify_masonry_relayout);
          if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(postify_masonry_relayout);
          }
        }

        /**
         * The Pagination effects.
         *
         * The effects for pagination to work for both mobile and other screens.
         */
        var Pagination_Type = $(postify_Wrapper_ID).data("pagination");
        if ($(window).width() <= 480) {
          var Pagination_Type = $(postify_Wrapper_ID).data(
            "pagination_mobile",
          );
        }
        // Ajax number pagination
        if (Pagination_Type == "ajax_pagination") {
          $(postify_Wrapper_ID).on(
            "click",
            ".postify__event_pagination a",
            function (e) {
              e.preventDefault();
              var that = $(this);
              var totalPage = $(
                  ".postify__event_pagination.postify-on-desktop a:not(.postify_next, .postify_prev)",
                  postify_Wrapper_ID,
                ).length,
                currentPage = parseInt(
                  $(
                    ".postify__event_pagination.postify-on-desktop .active:not(.postify_next, .postify_prev)",
                    postify_Wrapper_ID,
                  ).data("page"),
                );
              if ($(window).width() <= 480) {
                var totalPage = $(
                    ".postify__event_pagination.postify-on-mobile a:not(.postify_next, .postify_prev)",
                    postify_Wrapper_ID,
                  ).length,
                  currentPage = parseInt(
                    $(
                      ".postify__event_pagination.postify-on-mobile .active:not(.postify_next, .postify_prev)",
                      postify_Wrapper_ID,
                    ).data("page"),
                  );
              }
              page = parseInt(that.data("page"));
              if (that.hasClass("postify_next")) {
                if (totalPage > currentPage) {
                  var page = currentPage + 1;
                } else {
                  return;
                }
              }
              if (that.hasClass("postify_prev")) {
                if (currentPage > 1) {
                  var page = currentPage - 1;
                } else {
                  return;
                }
              }
              var postify_paged = { page, page };
              $.ajax({
                url: ajaxurl,
                type: "post",
                data: {
                  page: page,
                  id: postify_sid,
                  action: "postify_post_grid_ajax",
                  lang: ta_postify_lang,
                  keyword: keyword,
                  taxonomy: taxonomy,
                  term_id: term_id,
                  term_list: selected_term_list,
                  nonce: nonce,
                },
                error: function (response) {},
                success: function (response) {
                  var $data = $(response);
                  var $newElements = $data;
                  if ($(postify_Wrapper_ID).hasClass("postify-masonry")) {
                    var $event_wrapper = $(
                      ".postify .ta-row",
                      postify_Wrapper_ID,
                    );
                    $event_wrapper.masonry("destroy");
                    $event_wrapper.html($newElements).imagesLoaded(function () {
                      $event_wrapper.masonry();
                    });
                  } else {
                    $(
                      ".postify .ta-row, .postify-timeline-grid, .ta-collapse, .table-responsive tbody",
                      postify_Wrapper_ID,
                    ).html($newElements);
                    var $newElements = $data.css({
                      opacity: 1,
                    });
                  }
                  $(".page-numbers", postify_Wrapper_ID).removeClass(
                    "active",
                  );
                  $(".page-numbers", postify_Wrapper_ID).each(function () {
                    // if (parseInt($('.postify__event_pagination a').data('page')) === page) {
                    $(
                      ".postify__event_pagination a[data-page=" +
                        page +
                        "]",
                      postify_Wrapper_ID,
                    ).addClass("active");
                    // }
                  });
                  $(".postify_next", postify_Wrapper_ID).removeClass(
                    "active",
                  );
                  $(".postify_prev", postify_Wrapper_ID).removeClass(
                    "active",
                  );
                  $(
                    ".postify__event_pagination a.active",
                    postify_Wrapper_ID,
                  ).each(function () {
                    if (parseInt($(this).data("page")) === totalPage) {
                      $(".postify_next", postify_Wrapper_ID).addClass(
                        "active",
                      );
                    }
                    if (parseInt($(this).data("page")) === 1) {
                      $(".postify_prev", postify_Wrapper_ID).addClass(
                        "active",
                      );
                    }
                  });
                  $newElements.animate({
                    opacity: 1,
                  });
                  postify_lazyload();
                  postify_sync_swiper_preloaders();
                  // Ajax Number pagination go to current shortcode top.
                  var url_hash = window.location.search;
                  if (url_hash.indexOf("postify_page") >= 0) {
                    var current_screen_id = document.querySelector(
                      postify_Wrapper_ID,
                    );
                    current_screen_id.scrollIntoView();
                  }
                },
              });
              postify_hash_update_arr(page, postify_paged, "page");
            },
          );
        }

        /**
         * Ajax load on click and Infinite scroll.
         */
        if (
          Pagination_Type == "infinite_scroll" ||
          Pagination_Type == "ajax_load_more"
        ) {
          $(postify_Wrapper_ID).each(function () {
            var EndingMessage = $(this)
              .find(".ta-postify-pagination-data")
              .data("endingtext");
            var LoadMoreText = $(this)
              .find(".ta-postify-pagination-data")
              .data("loadmoretext");
            if (
              !$(this)
                .find(".postify-load-more")
                .hasClass("postify-load-more-initialize")
            ) {
              if (
                $(".postify__event_pagination a", postify_Wrapper_ID)
                  .length
              ) {
                $(".postify__event_pagination", postify_Wrapper_ID)
                  .eq(0)
                  .before(
                    '<div class="postify-load-more"><button data-postify-processing="0">' +
                      LoadMoreText +
                      "</button></div>",
                  );
              }
              if (Pagination_Type == "infinite_scroll") {
                $(".postify-load-more", postify_Wrapper_ID).addClass(
                  "postify-hide",
                );
              }
              $(
                ".postify__event_pagination",
                postify_Wrapper_ID,
              ).addClass("postify-hide");
              $(this)
                .find(".postify-load-more")
                .addClass("postify-load-more-initialize");
              $(this).on(
                "click",
                ".postify-load-more button",
                function (e) {
                  e.preventDefault();
                  if (
                    $(
                      ".postify__event_pagination a.active:not(.postify_next, .postify_prev)",
                      postify_Wrapper_ID,
                    ).length
                  ) {
                    $(".postify-load-more button").attr(
                      "data-postify-processing",
                      1,
                    );
                    var current_page = parseInt(
                      $(
                        ".postify__event_pagination a.active:not(.postify_next, .postify_prev)",
                        postify_Wrapper_ID,
                      ).data("page"),
                    );
                    current_page = current_page + 1;
                    $(
                      ".postify-load-more",
                      postify_Wrapper_ID,
                    ).hide();
                    $(
                      ".postify__event_pagination",
                      postify_Wrapper_ID,
                    )
                      .eq(0)
                      .before(
                        '<div class="postify-infinite-scroll-loader"><svg width="44" height="44" viewBox="0 0 44 44" xmlns="http://www.w3.org/2000/svg" stroke="#444"><g fill="none" fill-rule="evenodd" stroke-width="2"><circle cx="22" cy="22" r="1"><animate attributeName="r" begin="0s" dur="1.8s" values="1; 20" calcMode="spline" keyTimes="0; 1" keySplines="0.165, 0.84, 0.44, 1" repeatCount="indefinite" /> <animate attributeName="stroke-opacity" begin="0s" dur="1.8s" values="1; 0" calcMode="spline" keyTimes="0; 1" keySplines="0.3, 0.61, 0.355, 1" repeatCount="indefinite" /> </circle> <circle cx="22" cy="22" r="1"> <animate attributeName="r" begin="-0.9s" dur="1.8s" values="1; 20" calcMode="spline" keyTimes="0; 1" keySplines="0.165, 0.84, 0.44, 1" repeatCount="indefinite" /> <animate attributeName="stroke-opacity" begin="-0.9s" dur="1.8s" values="1; 0" calcMode="spline" keyTimes="0; 1" keySplines="0.3, 0.61, 0.355, 1" repeatCount="indefinite"/></circle></g></svg></div>',
                      );
                    var totalPage = $(
                      ".postify__event_pagination.postify-on-desktop.infinite_scroll a:not(.postify_next, .postify_prev), .postify__event_pagination.postify-on-desktop.ajax_load_more a:not(.postify_next, .postify_prev)",
                      postify_Wrapper_ID,
                    ).length;
                    if ($(window).width() <= 480) {
                      var totalPage = $(
                        ".postify__event_pagination.postify-on-mobile.infinite_scroll a:not(.postify_next, .postify_prev), .postify__event_pagination.ajax_load_more.postify-on-mobile  a:not(.postify_next, .postify_prev)",
                        postify_Wrapper_ID,
                      ).length;
                    }
                    page = current_page;
                    $.ajax({
                      url: ajaxurl,
                      type: "post",
                      data: {
                        page: page,
                        id: postify_sid,
                        action: "postify_post_grid_ajax",
                        lang: ta_postify_lang,
                        keyword: keyword,
                        taxonomy: taxonomy,
                        term_id: term_id,
                        term_list: selected_term_list,
                        nonce: nonce,
                      },
                      error: function (response) {},
                      success: function (response) {
                        var $data = $(response);
                        var $newElements = $data;
                        if (
                          $(postify_Wrapper_ID).hasClass(
                            "postify-masonry",
                          )
                        ) {
                          var $event_wrapper = $(
                            ".postify .ta-row",
                            postify_Wrapper_ID,
                          );
                          $event_wrapper.masonry("destroy");
                          $event_wrapper
                            .append($newElements)
                            .imagesLoaded(function () {
                              $event_wrapper.masonry();
                            });
                        } else {
                          var $newElements = $data.css({
                            opacity: 0,
                          });
                          $(
                            ".postify .ta-row, .postify-timeline-grid, .ta-collapse, .table-responsive tbody",
                            postify_Wrapper_ID,
                          ).append($newElements);
                          var $newElements = $data.css({
                            opacity: 1,
                          });
                        }
                        $(".page-numbers", postify_Wrapper_ID).removeClass(
                          "active",
                        );
                        $(".page-numbers", postify_Wrapper_ID).each(
                          function () {
                            $(
                              ".postify__event_pagination a[data-page=" +
                                page +
                                "]",
                              postify_Wrapper_ID,
                            ).addClass("active");
                          },
                        );
                        $(
                          ".postify-infinite-scroll-loader",
                          postify_Wrapper_ID,
                        ).remove();
                        if (Pagination_Type == "ajax_load_more") {
                          $(".postify-load-more").show();
                        }
                        $(".postify-load-more button").attr(
                          "data-postify-processing",
                          0,
                        );
                        if (totalPage == current_page) {
                          $(".postify-load-more", postify_Wrapper_ID)
                            .addClass("finished")
                            .removeClass("postify-hide");
                          $(".postify-load-more", postify_Wrapper_ID)
                            .show()
                            .html(EndingMessage);
                        }
                        postify_lazyload();
                        postify_sync_swiper_preloaders();
                      },
                    });
                  } else {
                    $(".postify-load-more", postify_Wrapper_ID)
                      .addClass("finished")
                      .removeClass("postify-hide");
                    $(".postify-load-more", postify_Wrapper_ID)
                      .show()
                      .html(EndingMessage);
                  }
                },
              );
            }
            if (Pagination_Type == "infinite_scroll") {
              var bufferBefore = Math.abs(20);
              $(window).scroll(function () {
                if (
                  $(
                    ".postify .ta-row, .ta-collapse, .postify-timeline-grid, .table-responsive tbody",
                    postify_Wrapper_ID,
                  ).length
                ) {
                  var TopAndContent =
                    $(
                      ".postify .ta-row, .ta-collapse, .postify-timeline-grid, .table-responsive tbody",
                      postify_Wrapper_ID,
                    ).offset().top +
                    $(
                      ".postify .ta-row, .ta-collapse, .postify-timeline-grid, .table-responsive tbody",
                      postify_Wrapper_ID,
                    ).outerHeight();
                  var areaLeft = TopAndContent - $(window).scrollTop();
                  if (areaLeft - bufferBefore < $(window).height()) {
                    if (
                      $(
                        ".postify-load-more button",
                        postify_Wrapper_ID,
                      ).attr("data-postify-processing") == 0
                    ) {
                      $(
                        ".postify-load-more button",
                        postify_Wrapper_ID,
                      ).trigger("click");
                    }
                  }
                }
              });
            }
          });
        }

        /* This code added for divi-builder ticker mode compatibility. */
        if (
          postifyCarousel.length > 0 &&
          postifyCarouselData.mode == "ticker"
        ) {
          $(".ta-postify-carousel img").removeAttr("loading");
          $(window).on("load", function () {
            $(".ta-postify-carousel").each(function () {
              var thisdfd = $(this);
              var thisCSS = thisdfd.attr("style");
              $(this).removeAttr("style");
              setTimeout(function () {
                thisdfd.attr("style", thisCSS);
              }, 0);
            });
          });
        }

        /* Preloader js */
        $(document).ready(function () {
          $(".postify-preloader", postify_Wrapper_ID).css({
            backgroundImage: "none",
            visibility: "hidden",
          });
        });
        // This function added for postify-Lazyload.
        function postify_lazyload() {
          var $is_find = $(".postify__item--thumbnail img").hasClass(
            "postify-lazyload",
          );
          if ($is_find) {
            $("img.postify-lazyload")
              .postify_lazyload({ effect: "fadeIn", effectTime: 2000 })
              .removeClass("postify-lazyload")
              .addClass("postify-lazyloaded");
          }
        }
        postify_lazyload();
        postify_sync_swiper_preloaders();
      });
    }
  };
  postify_myScript();

  // Change maginific popup overlay color.
  function getPopupOverlayColor() {
    var modal = document.querySelector(".postify__modal");
    if (modal) {
      var color = getComputedStyle(modal).getPropertyValue(
        "--popup_overlay_color",
      );
      return color ? color.trim() : "#0b0b0b";
    }
    return "#0b0b0b";
  }

  $(document).on("mfpOpen", function () {
    var overlayBgColor = getPopupOverlayColor();
    $(".mfp-bg").css("background", overlayBgColor);
  });

  // Calls `callback` once every <img> in `imgArray` has loaded or errored.
  //
  // The custom lazy-loader (postify-lazyload.js) works in two steps:
  //   1. Immediately sets src to a 1×1 data-URI placeholder on every lazy image.
  //   2. Later sets src to the real URL when the image scrolls into view, then
  //      calls fadeIn() — which synchronously restores display:block — before
  //      the MutationObserver microtask fires.
  //
  // We must therefore skip src changes to data-URI values (the placeholder) and
  // only act when the real URL is set, ensuring correct image dimensions exist
  // in the layout before we measure heights.
  function postify_waitImagesLoaded(imgArray, callback) {
    if (!imgArray.length) { requestAnimationFrame(callback); return; }
    var remaining = 0;

    // Use rAF so the browser has one layout pass after the last image settles.
    function done() {
      remaining--;
      if (remaining === 0) requestAnimationFrame(callback);
    }

    // A lazy image is pending when it still has no real (non-data-URI) src.
    function isRealSrc(src) {
      return src && src.indexOf("data:") !== 0;
    }

    imgArray.forEach(function (img) {
      var src = img.getAttribute("src");
      var hasLazyAttr = img.hasAttribute("data-postify_src");
      if (hasLazyAttr && !isRealSrc(src)) {
        remaining++;           // lazy image awaiting its real URL
      } else if (!img.complete) {
        remaining++;           // regular image still downloading
      }
    });

    if (remaining === 0) { requestAnimationFrame(callback); return; }

    imgArray.forEach(function (img) {
      var src = img.getAttribute("src");
      var hasLazyAttr = img.hasAttribute("data-postify_src");

      if (hasLazyAttr && !isRealSrc(src)) {
        // Observe src attribute; ignore the 1×1 placeholder (data: URI) and
        // wait for the actual image URL.  By the time the MutationObserver
        // microtask runs, the lazy-loader has already called fadeIn() which
        // restores display:block, so dimensions are readable.
        var observer = new MutationObserver(function (mutations, obs) {
          var newSrc = img.getAttribute("src");
          if (isRealSrc(newSrc)) {
            obs.disconnect();
            if (img.complete) {
              done();
            } else {
              $(img).one("load.ewh error.ewh", done);
            }
          }
          // data-URI placeholder — keep observing.
        });
        observer.observe(img, { attributes: true, attributeFilter: ["src"] });
      } else if (!img.complete) {
        $(img).one("load.ewh error.ewh", done);
      }
    });
  }

  // Run equalization for every same-height section independently. Each
  // section has its own image-wait + resize debounce so multiple shortcodes
  // on the same page can't interfere with each other.
  function postify_equalize_section($section) {
    var $items = $section.find(".postify__item:visible");
    if (!$items.length) return;
    setSameHeight($items, $section[0]);
  }

  function same_height_item() {
    $(".ta-postify-section.postify_same_height").each(function () {
      var $section = $(this);
      if ($section.data("postifySameHeightBound")) {
        postify_equalize_section($section);
        return;
      }
      $section.data("postifySameHeightBound", true);

      var runFor = function () { postify_equalize_section($section); };

      postify_waitImagesLoaded(
        $section.find("img").toArray(),
        runFor
      );

      var sid = $section.data("sid") || $section.attr("id") || Math.random();
      var resizeTimer;
      $(window).on("resize.postify_same_height_" + sid, function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(runFor, 150);
      });
    });
  }
  same_height_item();
  // Re-equalize once the full page (fonts, late images) is settled, since
  // initial layout for shortcodes far below the fold can shift after load.
  $(window).on("load.postify_same_height", function () {
    same_height_item();
  });

  function setSameHeight(items, scope) {
    var $items = $(items);
    // Reset any previously locked heights so natural dimensions are measured.
    $items.css("height", "");

    // Suppress card transforms for the measurement pass. The center-mode carousel renders
    // its non-active cards at `transform: scale(0.9)`, and getBoundingClientRect() returns
    // the visual (post-transform) box — so a scaled card both reports a height ~10% short
    // and sits at a different `top` than the active card. Left uncorrected that means the
    // scaled cards get grouped into a separate "row" from the active one, and then have a
    // too-short height locked in, which clips their own content. Added and removed within
    // this synchronous block, so nothing is ever painted untransformed.
    $items.addClass("postify-measuring");

    // Group items by flex row using each item's top relative to the section
    // (not the document). Using a per-section reference and a small tolerance
    // prevents subpixel drift from splitting one row into singletons and
    // prevents cross-shortcode interference when multiple shortcodes coexist.
    //
    // Tops and heights are read from layout (offsetTop / offsetHeight), not from
    // getBoundingClientRect(). The class above only clears a transform on the
    // card itself; a carousel also transforms the card's *ancestors* — the
    // Swiper wrapper is translated, and the coverflow effect rotates and pushes
    // back every slide around the centred one. Measured visually, a card in a
    // tilted coverflow column reported a shorter height and a different top than
    // its row, was locked at that shorter height, and its content (the Read More
    // button, the gap under it) spilled out of the card. Which cards were hit
    // depended on where the carousel happened to be when the images finished
    // loading, so it came and went between page loads. Layout ignores
    // transforms, so every card is measured at its real size wherever it sits.
    var layoutTop = function (el) {
      var top = 0;
      while (el) {
        top += el.offsetTop;
        el = el.offsetParent;
      }
      return top;
    };
    var layoutHeight = function (el) {
      // offsetHeight is rounded; keep the fractional box height whenever it
      // agrees (no transform in play), so equalized cards never lose a subpixel.
      var h = el.offsetHeight;
      var r = el.getBoundingClientRect().height;
      return Math.abs(r - h) < 1 ? Math.max(r, h) : h;
    };
    var scopeTop = scope && scope.offsetParent !== undefined ? layoutTop(scope) : 0;

    // Rows are equalized top to bottom, re-reading the tops after each one.
    // Where cards stack inside a column (Multi Row carousels), a second-row
    // card sits wherever the card above it ends, so grouping every card up
    // front scattered one visual row across several "rows" by the first row's
    // natural heights. Once the row above is equalized, the next lines up.
    var tolerance = 4; // px
    var remaining = $items.toArray();
    while (remaining.length) {
      var tops = [];
      var minTop = Infinity;
      for (var i = 0; i < remaining.length; i++) {
        tops[i] = layoutTop(remaining[i]) - scopeTop;
        if (tops[i] < minTop) minTop = tops[i];
      }
      var row = [];
      var rest = [];
      for (var j = 0; j < remaining.length; j++) {
        (Math.abs(tops[j] - minTop) <= tolerance ? row : rest).push(remaining[j]);
      }

      var maxH = 0;
      row.forEach(function (el) {
        var h = layoutHeight(el);
        if (h > maxH) maxH = h;
      });
      if (maxH > 0) {
        row.forEach(function (el) {
          $(el).outerHeight(maxH);
        });
      }
      remaining = rest;
    }

    $items.removeClass("postify-measuring");
  }
});

// ─── Vertical timeline scroll-driven progress fill ──────────────────────────
// Updates `--timeline-progress` on each vertical `.layout_timeline` so the
// `::after` overlay (defined in _timeline.scss) fills from top to bottom
// as the user scrolls. The horizontal timeline (.ta-postify-swiper) is skipped.
// When inside `.postify_preview_box` (admin live preview), scroll and viewport
// dimensions are taken from that container, not from window.
(function () {
  "use strict";

  var timelines = []; // array of { el, container } — container null for front-end
  var ticking = false;
  var attachedContainers = [];

  function getScrollContainer(el) {
    var node = el.parentElement;
    while (node) {
      if (node.classList && node.classList.contains("postify_preview_box")) {
        return node;
      }
      node = node.parentElement;
    }
    return null;
  }

  function update() {
    ticking = false;
    for (var i = 0; i < timelines.length; i++) {
      var item = timelines[i];
      var el = item.el;
      var container = item.container;
      var rect = el.getBoundingClientRect();
      var viewCenter, relTop, fillPx;

      if (container) {
        var cRect = container.getBoundingClientRect();
        viewCenter = container.clientHeight * 0.5;
        relTop = rect.top - cRect.top;
      } else {
        var vh = window.innerHeight || document.documentElement.clientHeight;
        viewCenter = vh * 0.5;
        relTop = rect.top;
      }

      // Fill the line up to the viewport center: the dot of whichever event
      // the user is currently looking at will always be covered.
      fillPx = viewCenter - relTop;
      if (fillPx < 0) fillPx = 0;
      if (fillPx > el.offsetHeight) fillPx = el.offsetHeight;
      el.style.setProperty("--timeline-progress", fillPx.toFixed(2) + "px");
    }
  }

  function request() {
    if (ticking) return;
    ticking = true;
    window.requestAnimationFrame(update);
  }

  function refresh() {
    var nodes = document.querySelectorAll(
      ".layout_timeline:not(.ta-postify-swiper)"
    );
    timelines = Array.prototype.slice.call(nodes).map(function (el) {
      return { el: el, container: getScrollContainer(el) };
    });
    // Attach scroll listener to any newly found preview-box containers.
    for (var i = 0; i < timelines.length; i++) {
      var c = timelines[i].container;
      if (c && attachedContainers.indexOf(c) === -1) {
        attachedContainers.push(c);
        c.addEventListener("scroll", request, { passive: true });
      }
    }
    // Schedule via rAF so the caller path is always debounced correctly.
    request();
    // Re-scan for horizontal timeline containers injected via AJAX (admin preview).
    if (typeof window.postifyHorizontalTimelineInit === "function") {
      window.postifyHorizontalTimelineInit();
    }
  }

  function init() {
    refresh();
    // Scroll and resize only schedule an rAF frame — no DOM queries here.
    window.addEventListener("scroll", request, { passive: true });
    window.addEventListener("resize", request);
    // Re-measure after images/fonts load — the timeline height may grow.
    window.addEventListener("load", function () {
      refresh();
    });
  }

  // Expose globally so the admin preview can re-query the DOM after its
  // AJAX response is injected, without re-attaching listeners.
  window.postifyTimelineRefresh = refresh;

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();

// ─── Horizontal timeline Swiper-driven progress fill ────────────────────────
// Updates `--timeline-progress-x` on each `.horizontal_timeline .layout_timeline`
// based on the underlying Swiper instance's `progress` (0..1). The CSS rule in
// _timeline.scss reads that var as the width of the ::after fill.
//
// Swiper attaches itself to the container element asynchronously (the carousel
// init IIFE earlier in this file runs on document ready). We poll briefly for
// `container.swiper` to appear, then subscribe to its `progress`/`slideChange`
// events for reactive updates.
//
// In admin preview, preview.js runs twice (once via jQuery .html() script tag,
// once via $.getScript), creating two Swiper instances on the same element.
// We track by Swiper instance (via a flag on the instance) so re-calling init()
// after the second Swiper is created correctly re-attaches to the new instance.
//
// `init` is exposed as `window.postifyHorizontalTimelineInit` so the admin
// preview can call it again after $.getScript() finishes and the final Swiper
// is in place.
(function () {
  "use strict";

  function update(container) {
    if (!container || !container.swiper || typeof container.swiper.progress !== "number") {
      return;
    }
    var p = container.swiper.progress;
    if (p < 0) p = 0;
    if (p > 1) p = 1;
    container.style.setProperty("--timeline-progress-x", (p * 100).toFixed(2) + "%");
  }

  function attach(container) {
    var tries = 0;
    var maxTries = 40; // ~2s at 50ms intervals
    (function poll() {
      var swiper = container.swiper;
      // Guard per Swiper instance: if this exact instance is already wired, stop.
      if (swiper && swiper.__progressAttached) return;
      if (swiper && typeof swiper.on === "function") {
        swiper.__progressAttached = true;
        swiper.on("progress",     function () { update(container); });
        swiper.on("slideChange",  function () { update(container); });
        swiper.on("resize",       function () { update(container); });
        swiper.on("transitionEnd",function () { update(container); });
        update(container);
        return;
      }
      if (++tries < maxTries) {
        setTimeout(poll, 50);
      }
    })();
  }

  function init() {
    var nodes = document.querySelectorAll(
      ".horizontal_timeline .layout_timeline.ta-postify-swiper"
    );
    if (!nodes.length) return;
    Array.prototype.forEach.call(nodes, function (container) {
      container.style.setProperty("--timeline-progress-x", "0%");
      attach(container);
    });
  }

  // Exposed so admin preview can call after $.getScript() creates the final
  // Swiper instance (the second init overwrites the first).
  window.postifyHorizontalTimelineInit = init;

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();

/**
 * Screen readers hear what a filter, search or Load More changed: a polite
 * live region in each layout announces how many posts it now shows.
 */
(function ($) {
  if (!$) return;
  var i18n = (window.ta_postify && window.ta_postify.i18n) || {};
  var watched = { postify_post_order: "shown", postify_post_grid_ajax: "loaded" };

  function announce(id, kind) {
    var $wrapper = $('.ta-container[data-sid="' + id + '"]').first();
    if (!$wrapper.length) return;
    var $status = $wrapper.children(".postify-sr-status");
    if (!$status.length) {
      $status = $('<div class="postify-sr-status" role="status" aria-live="polite" aria-atomic="true"></div>').prependTo($wrapper);
    }
    var count = $wrapper.find(".postify__item").length;
    var text = !count
      ? i18n.none || "No posts found."
      : (kind === "loaded" ? i18n.loaded || "%d posts shown." : i18n.shown || "%d posts found.").replace("%d", count);
    // Emptied first, so the same message twice is still read out.
    $status.text("");
    setTimeout(function () { $status.text(text); }, 120);
  }

  $(document).ajaxSuccess(function (event, xhr, settings) {
    var data = settings && settings.data;
    if (!data) return;
    if (typeof data !== "string") data = $.param(data);
    var action = (data.match(/(?:^|&)action=([a-z_]+)/) || [])[1];
    var id = (data.match(/(?:^|&)id=(\d+)/) || [])[1];
    if (!action || !id || !watched[action]) return;
    // After the layout's own success handler has put the posts in.
    setTimeout(function () { announce(id, watched[action]); }, 400);
  });
})(window.jQuery);
