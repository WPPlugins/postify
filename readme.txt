=== Postify – Post Grid, Carousel, Slider & Ajax Post Filter ===
Contributors: faysal61, shshakib2001
Tags: post grid, post carousel, post filter, post slider, related posts
Requires at least: 5.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.3.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Show posts, products and events as a grid, carousel, slider, list, timeline or masonry, with Ajax filters, search, sorting and related posts.

== Description ==

Postify turns your posts into a polished, responsive layout you can place anywhere — no code and no page builder required.

Build a **layout** in the visual editor: pick one of six presets, choose which posts it shows, decide what each card displays, and preview it before you publish. Place it with a shortcode, the Postify block or the Postify Elementor widget.

It works with **any post type**: blog posts, pages, WooCommerce products, The Events Calendar events, portfolios, recipes, team members — whatever your theme and plugins add. When a post type needs options of its own, Postify shows them for that type only, so the editor never fills up with settings you can't use.

[youtube https://youtu.be/lIl2bHD7Fao]

= Six layout presets =

*   **Post Grid** — responsive columns at five screen widths
*   **Post Carousel** — Standard, Ticker (continuous scroll), Center and Multi Row styles
*   **Post Slider** — one post at a time, with slide, fade, coverflow, cube and flip transitions
*   **Minimal List** — a compact list for sidebars and "latest posts" boxes
*   **Post Timeline** — vertical (five styles, optional month separators) or horizontal (three styles)
*   **Masonry** — posts of different heights packed together without cropping

Every layout can use the **Custom** template, built from reorderable content fields, or one of the **pre-made templates**.

= Templates for every post type =

Postify knows what it is showing. Products, events, courses, jobs, portfolios, team members, testimonials and docs — from WooCommerce, Easy Digital Downloads, The Events Calendar, Events Manager, Modern Events Calendar, EventON, WP Event Manager, LearnDash, Tutor LMS, WP Job Manager and more, or any custom post type — each get cards that suit them:

*   **General templates** for any post type: Classic card, Editorial, Date badge and Image tile; Date strip, Compact thumbnail, Agenda and Index table lists
*   **Made for one kind**: Shop card and Boutique for products, Ticket and Poster for events, Profile card for team members, Quote card for testimonials, and Price list, Event schedule and Job board lists
*   **Cards that adapt**: no author or comments where a type has none, the event's start date and venue, the product's price and cart button, and buttons such as "View Product" or "View Event"
*   Switching a layout's post type sets its card fields and template to suit; change anything afterwards

= Ajax post filter and search =

Let visitors find what they want without reloading the page:

*   Filter by category, tag, any custom taxonomy, **author**, publish date, month or year
*   A **Sort by** dropdown: newest, oldest, title A–Z, most commented, recently updated — and price, best selling or top rated for products
*   Live keyword search and a Reset link
*   Show each filter as pill buttons, a dropdown, radio buttons or checkboxes, with post counts and empty choices hidden
*   An inline filter bar that puts the search box and dropdowns on one tidy row
*   Load More, Ajax page numbers, infinite scroll or classic pagination, with a separate choice for mobile

= Choose exactly which posts appear =

*   Latest posts, sticky posts, hand-picked posts, or **related posts** that share a category, tag or other term with the post being viewed
*   Only some categories, tags or terms — or everything except them
*   Only some authors, or everyone except them
*   Exclude specific posts, the post being viewed and password-protected posts
*   Limit by date: one date, one year, a period, or the last few days
*   A custom field condition, such as "featured is yes" or "price below 50"
*   Order by date, title, comment count, menu order, random or a custom field
*   A limit, and "skip first" to leave out posts another layout already shows

= Blog and archive pages =

Show your blog page and archives with a Postify layout instead of the theme's template. In **Postify › Settings › Archive Pages**, pick a layout for:

*   The **Posts page** (your blog)
*   **Category**, **tag**, **author** and **date** archives
*   The archive of every post type, such as the WooCommerce **Shop** or The Events Calendar's **Events** page
*   Every custom taxonomy, such as product categories or event categories
*   **Search results**

Each page lists its own posts — a category page shows that category's posts — with the layout's filters, sorting and pagination, under the archive's title and description. The filter for the archive's own taxonomy is hidden, so a category page doesn't offer other categories. One category or term can have its own layout, or keep the theme's template, from its edit screen. Archives left on "Theme default" keep the theme's template.

Page numbers are real links to `/page/2/`, `/page/3/` and so on, so search engines can follow them, while visitors still get Ajax pagination. In block themes the page uses a "Postify Archive" template you can edit in the Site Editor.

= WooCommerce product grid and carousel =

Choose **Products** as the post type and Postify becomes a product showcase:

*   Show all products, products on sale, or featured products
*   Hide out-of-stock products; products hidden from your catalog never appear
*   Order by price, sales or rating
*   Price with a Sale badge, star rating and an Ajax **Add to Cart** button on every card

= Event lists for The Events Calendar =

Choose **Events** as the post type to list upcoming or past events, sorted by event date, with the date and venue on every card.

= Every detail is adjustable =

*   Card border, radius, box shadow, padding, background and hover background
*   Thumbnail size and crop, retina images, zoom and grayscale effects, lazy loading, and first-image/video/audio fallback
*   Title tag and length, meta fields (author with avatar, date or "time ago", categories or tags, comment count, reading time) with icons
*   Excerpt, trimmed content or full content; Read More as a button or text link
*   Social share buttons for 13 networks
*   Custom fields from ACF, Pods, Toolset or plain post meta
*   Open posts on their page, in a new tab, in a popup (with next/previous), at a custom-field URL, or not at all
*   Typography for every element, including Google Fonts and tablet and mobile sizes
*   Carousel controls: autoplay, speed, loop, direction, rows, arrows, dots, touch, mouse wheel and keyboard navigation

= Built for real sites =

*   Live preview at desktop, tablet and phone widths — even before a layout is first saved
*   Works on cached pages, and stays fast on large blogs: post counts and lists are cached until your content changes
*   Accessible filters: labelled groups and fields, keyboard use, and screen readers hear how many posts were found
*   Right-to-left languages and multisite networks are supported
*   Global Color Scheme, Custom CSS and JavaScript, and accessibility labels for the carousel
*   Export and import layouts and settings
*   SEO schema markup for each layout: an ItemList of articles, products (price, availability, rating) or events (dates, venue)
*   Assets load only on pages that show a layout
*   Translation ready; every template can be overridden from your theme

== Installation ==

1. Upload the `postify` folder to `/wp-content/plugins/`, or install Postify from **Plugins → Add New**.
2. Activate the plugin.
3. Go to **Postify → Add New Layout**, choose a preset and save.
4. Paste the layout's shortcode — for example `[postify id="123"]` — into any post, page or widget, or add the **Postify** block or Elementor widget.

== Frequently Asked Questions ==

= I used Postify 1.x. Will my shortcodes keep working? =

Yes. Shortcodes you added with Postify 1.x, such as `[postify layout="carousel" theme="2"]`, keep working with every attribute they had, and nothing in your posts is changed. Postify 1.x stored no settings in the database, so there is nothing to migrate. Create a layout in the new editor whenever you want the new options.

= Which posts can Postify show? =

Any public post type: posts, pages, WooCommerce products, The Events Calendar events, and the custom post types your theme or other plugins add. Filters work with their categories, tags and custom taxonomies.

= Can I show related posts under each article? =

Yes. Set **Filter Posts → Posts → Show** to "Related to the current post" and choose what they should share (category, tag or any term). Add the layout to your single post template or below the content. On pages that are not a single post, it shows the latest posts instead.

= Does it work with WooCommerce? =

Yes. Choose Products as the post type to show products on sale, featured products or best sellers, with the price, rating and an Add to Cart button. Visitors can sort by price, popularity or rating.

= Can visitors filter and sort the posts? =

Yes. Turn on the search box and filters on the **Visitor Filters** tab. Each filter can be buttons or a dropdown, and filtering, search and pagination all happen without reloading the page.

= Can I preview a layout before publishing it? =

Yes. Press **Show Preview** in the editor at any time — even for a layout you have not saved yet — or open the preview in a new tab.

= Can Postify replace my blog page and category archives? =

Yes. Go to **Postify › Settings › Archive Pages** and pick a layout for the Posts page, category, tag, author or date archives, search results, any post type's archive (such as the Shop page) or any custom taxonomy.

To give one category or term a different layout, edit it under Posts › Categories (or the taxonomy's screen) and choose one under **Postify Layout**, or "Theme default" to keep the theme's page there.

In a block theme, change the page around the layout in **Appearance › Editor › Templates › Postify Archive**; the **Postify Archive Layout** block shows the layout. In a classic theme, copy `src/Frontend/templates/archive.php` to `postify/archive.php` in the theme.

= Can search engines follow the pages of an archive? =

Yes. With **Crawlable Page Links** on (Settings › Archive Pages, on by default), page numbers link to `/page/2/` and so on, and those pages show the same posts the layout would. Visitors who click still get Ajax pagination. Load More and infinite scroll have no page numbers, so choose number pagination for archives that should be crawled.

= Does Postify slow my site down? =

No. A layout's post counts and lists are cached for up to 15 minutes, and the cache is cleared whenever a post, term or custom field changes. Searches and random orders are not cached. Turn it off under **Settings › Advanced › Cache Post Counts**, or change the time with the `postify_cache_ttl` filter.

= Can I use more than one layout on a page? =

Yes. Each layout keeps its own filters and pagination.

= Can I change the templates? =

Copy any file from `postify/src/Frontend/templates/` to `your-theme/postify/templates/`, keeping its folder structure, and edit the copy.

= What happens to my layouts if I delete the plugin? =

They are kept, so reinstalling brings them back. To remove everything instead, tick **Settings → Advanced → Delete All Data On Uninstall** before deleting the plugin. On a multisite network each site's own setting decides for that site.

= Why can't I save Custom JavaScript? =

Custom JavaScript runs for every visitor, so it can only be changed by users who are allowed to post unfiltered HTML — normally administrators.

== Screenshots ==

1. Post grid with live category filter buttons, using pre-made Template One: date badge and category on the image, author and reading time, a three-line excerpt, Read More and the comment count.
2. Post carousel with navigation arrows and dots, using Template Two: a date band across the image, the category as an accent label and an arrow Read More link.
3. Post slider: one large post at a time with the title, meta and excerpt over the image (Overlay content position).
4. Overlay grid: post text on top of the image with a readable gradient, in a custom template.
5. Grid with Template Three: a rounded date badge overlapping the image, with the category and author beside it and a solid button.
6. Masonry layout: cards at their natural heights, packed into columns.
7. Vertical timeline with a month separator, posts alternating either side of the line.
8. Horizontal timeline that scrolls sideways with arrows.
9. Minimal List, Template Four: an index table of category, title, one-line excerpt, date, reading time and Read More.
10. Minimal List, Template One: a date strip, thumbnail, category, author and title — ideal for sidebars and "latest posts" boxes.
11. The layout editor: name the layout, pick one of six layout presets, and copy its shortcode.
12. Template Styles: choose Custom or Pre-made, pick a template from its preview, and set its colours, alignment, image size and excerpt length.
13. Live preview: see the layout update as you edit, at desktop, tablet and phone widths, before you publish.
14. Filter Posts: choose the post type and which posts appear on the Posts tab; add a search box, filters and a sort dropdown for visitors on the Visitor Filters tab.
15. Carousel controls: Standard, Ticker, Center and Multi Row styles, slides to scroll, autoplay, speed, loop, navigation and pagination.
16. Typography: font family, style, transform, alignment, size and line height for desktop, tablet and mobile, with colours.
17. Built-in Help: a searchable manual covering every setting, with troubleshooting steps.
18. All Layouts: every saved layout with its shortcode, preset and status.

== Changelog ==

= 2.3.0 – 19 December 2026 =
A release about templates that suit what you show. Products, events, courses, jobs, portfolios, team members and testimonials each get cards that fit them, and new templates made for them. Saved layouts keep their settings and look.
* New: templates made for one kind of post — Shop card and Boutique for products; Ticket and Poster for events; Profile card for team members; Quote card for testimonials; Price list, Event schedule and Job board lists. The general templates gain Image tile.
* New: the template picker shows the general templates plus the ones made for the chosen post type.
* New: Postify recognises popular post types — WooCommerce and Easy Digital Downloads products, events from The Events Calendar, Events Manager, Modern Events Calendar, EventON and WP Event Manager, LearnDash, Tutor LMS, LifterLMS and Sensei courses, WP Job Manager jobs, portfolios, team members, testimonials, docs and FAQs — and custom types by their names.
* New: switching a layout's Post Type sets the card's meta, text, button and template to suit it; you can change any of them afterwards.
* New: Hide From the Post Type List under Settings › Advanced. Pages are hidden by default; a layout that already shows pages keeps them.
* Improved: every template adapts to the post type — no author or comments where a type has none, the event's start date instead of its publish date, the product's price and cart button, and button labels such as "View Product" or "View Event".
* Improved: every custom post type managed in the dashboard is listed, including ones without public pages (their cards have no link). Builder templates and other internal types are left out.
* Improved: the Elementor widget offers the same templates.
* Improved: template previews show a single card or row, smaller and sharper.
* Fixed: in Price list, Event schedule and Job board rows, the title no longer shrinks to a narrow column; the price, date or button moves below it when the row is too narrow.
* Improved: Compact thumbnail images no longer have a grey frame by default; set a Thumbnail Border to add one. Layouts that saved a border keep it.
* Fixed: Compact thumbnail and Agenda lists are divider rows again; the default post border no longer boxed them with the text touching its sides.
* Tested with WordPress 7.2.

= 2.2.0 – 4 December 2026 =
A release about choosing and filtering posts. Postify now shows any post type, with options for WooCommerce products and The Events Calendar events, related posts, and a cleaner, easier filter bar. Saved layouts keep their settings and look.
* New: any post type — pages, WooCommerce products, The Events Calendar events and other custom post types — with their taxonomies in filters.
* New: WooCommerce options — all, on sale or featured products; hide out of stock; order by price, sales or rating; price, Sale badge, star rating and Ajax Add to Cart on cards. Products hidden from the catalog are never listed.
* New: The Events Calendar options — upcoming, past or all events; order by event date; event date and venue on cards.
* New: Archive Pages — show the blog page, category, tag, author and date archives, every post type's archive (Shop, Events, …) and every custom taxonomy with a Postify layout, under Postify › Settings › Archive Pages. Filters, sorting and Load More stay on the archive's posts.
* New: Related posts — posts sharing a category, tag or any term with the post being viewed.
* New: narrow a layout to some categories, tags, terms or authors, or leave them out.
* New: Skip First (offset), a custom field condition, ordering by a custom field, and "last N days" under Limit by Date.
* New: Author and Sort by filters for visitors.
* New: inline filter bar layout, and a cleaner filter design — pill buttons in sentence case, compact dropdowns, keyboard focus, and empty choices such as an unused "Uncategorized" hidden on new layouts.
* New: preview a layout before it is first saved.
* New: Postify widget settings in Elementor itself, with the same choices as the layout editor: related posts, terms, authors, product and event options, Skip First, the new sort orders, Author and Sort filters, and the filter bar layout.
* Improved: Filter Posts is split into a Posts tab and a Visitor Filters tab, with plainer labels. Options that belong to one post type only appear for that type.
* Improved: "Specific Date, Year or Period" is now "Limit by Date" on the Posts tab; layouts that used it keep working unchanged.
* Improved: Exclude works with every source, not only hand-picked posts.
* Improved: faster filters, search and pagination on large blogs; carousels, sliders and the horizontal timeline show up to 100 posts when no Limit is set.
* Fixed: filters, pagination and popups on cached pages.
* Fixed: the Postify block in the block editor.
* Fixed: the Reset button text can now be translated.
* Fixed: "All events" now includes past events; The Events Calendar no longer limits them to upcoming ones.
* Fixed: Add to Cart links after filtering or Load More now point to the visitor's page.
* Fixed: filter Alignment now works for buttons, radios and checkboxes in both filter bar layouts, and for the search box, whose label now shows.
* Fixed: Match "AND" now applies to what visitors tick, and each choice's count shows what picking it would list.
* Fixed: with the "All" option left empty, no choice looked selected while every post was listed.
* Fixed: the Filter Icon on buttons, and filter labels now keep their text as typed in one consistent style.
* Fixed: the comments count in the meta row sat lower than the author and date and had no icon; the filter Reset link, reading time and social link icons were also blank.
* Fixed: pre-made templates — the comment icon had extra space before its count, and Minimal List four squeezed the title to a sliver in narrower content areas.
* Fixed: the Show/Hide Filter button appeared only when the filter types were ticked in a particular order.
* New: search results with a Postify layout; filters and Load More keep the visitor's keyword.
* New: choose a layout for one category, tag or term, or keep the theme's template there, from its edit screen.
* New: on an archive, the filter for its own category, tag, author or date is hidden.
* New: page numbers on archives are real links search engines can follow (Crawlable Page Links), and pages past the last one return "not found".
* New: "Postify Archive" template and Postify Archive Layout block for block themes, editable in the Site Editor.
* New: schema markup for products (price, currency, availability, rating) and events (dates, status, venue or online), with a switch under Settings › Advanced.
* New: post counts and lists behind layouts and filters are cached until content changes (Settings › Advanced › Cache Post Counts).
* Improved: accessibility — filter groups, dropdowns and the search box are labelled for screen readers, page links say which page they open, the Show/Hide Filter button reports its state, and the number of posts found is announced after filtering or Load More.
* Improved: right-to-left languages — spacing in cards and the filter bar follows the reading direction.
* Improved: the admin app uses WordPress's own React, so it loads less code.
* Fixed: two layouts filtering the same taxonomy on one page no longer share a dropdown ID.
* Fixed: deleting the plugin with "Delete All Data" on now also removes its cache and term settings, on every site of a network.

= 2.1.0 – 16 November 2026 =
A design and polish release. Every layout and pre-made template was reviewed and refined, settings are easier to find, and Postify now has a built-in manual. Your saved layouts and 1.x shortcodes keep working; no settings are renamed or migrated.
* New: built-in, searchable Help manual covering every setting, with a troubleshooting checklist. It works offline and replaces the external documentation links.
* New: Text Alignment option in every Typography group (Inherit, Left, Center, Right, Justify).
* New: pre-made templates now look clearly different — Template One "Classic card", Template Two "Editorial" (date band and arrow link) and Template Three "Date badge" (overlapping badge and solid button) — with descriptive names in the template picker and new preview images.
* New: pre-made cards show the author and reading time where the date and category were repeated, and the comment count beside Read More.
* New: pre-made grid and carousel cards are equal height with their buttons aligned along the bottom.
* New: new pre-made layouts default to a three-line excerpt, so every card's text is the same height.
* Improved: thumbnails frame at the Custom size ratio, so small images and the no-image placeholder line up with cropped ones (Masonry keeps natural heights).
* Improved: Overlay content position — text is white on a gradient when the layout has no Typography colours of its own, the card grows to fit its text, and posts without an image show on a dark panel.
* Improved: "On Right" and "On Left" content positions fill the card height and stack on phones.
* Improved: Minimal List — a proper image column in the Custom template, and refined Date strip, Compact thumbnail, Agenda and Index table templates.
* Improved: two-sided vertical timelines (styles 02 and 03) collapse to one column on tablets and phones.
* Improved: meta items no longer break in the middle ("0 Comments"), and slider and single-sided timeline images fill the card.
* Improved: settings — the template picker comes first when you choose Pre-made, and unclear labels are renamed (e.g. "Limit Title Length", "Reset Filters Button", "Show/Hide Filters Toggle").
* Improved: tooltips explain each setting in plain text instead of linking to demo pages.
* Improved: layout and template classes on the wrapper (`postify-layout-{layout}`, `postify-template-{custom|pre-made}`) for theme styling.
* Fixed: Post Box border radius was ignored, so cards were always square.
* Fixed: "Mark Links As Nofollow" — Read More printed a broken rel attribute, and titles and images never added nofollow. New-tab links also get rel="noopener".
* Fixed: pre-made templates ignored the Detail Page Target and Nofollow settings.
* Fixed: the comment count in pre-made templates was hidden.
* Fixed: the "Post Category" switch was ignored by grid Template Three, Minimal List Template Four and the category badge of Template One.
* Fixed: Overlay "on hover" animation did not run.
* Fixed: Masonry left gaps when images or fonts loaded after the first layout.
* Fixed: excerpts joined paragraphs without a space ("end.Next"), and an excerpt cut at a sentence end showed four dots.
* Fixed: the "Lines" excerpt length brought images, headings and embeds into the card.
* Fixed: tablet content line height and mobile section title size were never applied.
* Fixed: post titles with quotes could break the image alt text in pre-made templates.

= 2.0.0 – 31 October 2026 =
A complete rebuild. Postify now has the same editor, options and front-end design as Eventful Pro, applied to your posts. Postify 1.x shortcodes keep working unchanged.
* New: six layout presets — Carousel (Standard, Ticker, Center and Multi Row styles), Slider, Grid, Minimal List, Timeline (vertical and horizontal) and Masonry.
* New: pre-made templates — three for Carousel, Slider, Grid, Masonry and Timeline, four for Minimal List — alongside the Custom template.
* New: Custom template content positions (default, image left, image right, overlay) and reorderable content fields.
* New: responsive columns at five screen widths, spacing between items and an equal-height option.
* New: timeline controls — five vertical and three horizontal styles, month and year separators, line thickness and colours.
* New: latest, sticky (featured) or hand-picked posts; include and exclude lists; exclude the current or password-protected posts.
* New: Sticky Posts option — normal order, pinned to the top, or hidden.
* New: filter by category and tag (IN, AND or NOT IN), keyword, publish timeframe, month, year, or a specific date, year or period.
* New: hide posts without a featured image; order by date, modified date, title, slug, ID, comment count, menu order or random.
* New: Ajax live filters by category, tag, timeframe, month and year, as buttons, dropdowns, radio buttons or checkboxes, with icons, labels, post counts, column layout and colours.
* New: live keyword search, a filter reset button and a show/hide filter toggle.
* New: Load More, Ajax page numbers, infinite scroll and classic pagination, with a separate type for mobile, custom labels, colours, borders and alignment.
* New: card border, radius, box shadow, padding, background and sticky-post background; section title; preloader.
* New: thumbnail size and crop, retina images, image replacement from the post's first image, video or audio, zoom and grayscale effects, border, radius and margins.
* New: meta fields for author (with avatar), date (published, modified or "time ago", with any format), categories or tags, comment count and reading time, each with its own icon.
* New: excerpt, trimmed or full content, with HTML tag control; Read More as a button or text link with its own colours and border.
* New: social sharing for 13 networks and custom fields from ACF, Pods, Toolset or post meta.
* New: link types — single page, popup (single or with next/previous), custom-field URL or none — with target and nofollow.
* New: typography for every element, including Google Fonts and tablet and mobile sizes.
* New: carousel and slider controls — autoplay, speed, loop, direction, rows, slides to scroll, transition effects, nine navigation positions, seven arrow styles, dots or numbers, dynamic bullets, adaptive height, touch, mouse drag, mouse wheel and keyboard navigation.
* New: a visual layout editor with a live preview, the layout presets beside the title and the shortcode in the sidebar.
* New: All Layouts screen with search, status tabs, bulk actions, duplicate and one-click shortcode copy.
* New: Settings — Color Scheme, Custom CSS and JavaScript (edited with WordPress's built-in code editor), carousel accessibility labels and asset loading.
* New: export and import of layouts and settings as JSON. Layouts exported from Eventful Pro can be imported too.
* New: Postify block for the block editor and widget for Elementor.
* New: Help screen with a getting-started guide.
* New: SEO schema markup — an ItemList of BlogPosting for each layout.
* All Postify 1.x shortcodes keep working, with every attribute and its 1.x default honoured. Theme 1 and Theme 2 use the Custom template; Theme 3 uses the pre-made date-badge template. Nothing in your content is changed and nothing is migrated.
* Postify's settings use their own `ta_postify_` option names, so they cannot collide with other plugins.
* Custom JavaScript can only be saved by users allowed to post unfiltered HTML.
* Imported layouts only bring in Postify's own settings, and never PHP objects.
* A post that contains a Postify shortcode can be listed by another layout without the two rendering each other endlessly.
* Postify and Eventful Pro can run side by side on the same page.
* Data is only removed on uninstall when "Delete All Data On Uninstall" is ticked.

= 1.1.1 =
* Tested with WordPress 6.9.

= 1.0 =
* Initial release.

== Upgrade Notice ==

= 2.3.0 =
New templates for products, events, team members, testimonials and jobs, and cards that adapt to each post type. Pages are hidden from the Post Type list by default. Saved layouts keep their settings and look.

= 2.2.0 =
Products, events and any post type; blog, archive and search pages shown with your layouts; related posts; author and sort filters; a cleaner filter bar; and previews before publishing. Saved layouts keep their settings and look.

= 2.1.0 =
Refined layouts and pre-made templates, a built-in Help manual, a Text Alignment option and many display fixes (border radius, nofollow, overlay, masonry). Saved layouts keep their settings; some cards will look more polished after updating.

= 2.0.0 =
A complete rebuild with six layouts, live filters, pagination and a new visual editor. Your Postify 1.x shortcodes keep working unchanged; nothing is migrated or removed.
