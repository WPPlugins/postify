<?php

/**
 * Base controller for the React admin SPA REST endpoints.
 *
 * Holds the shared namespace, capability gate and the schema/sanitization
 * helpers that read the standalone {@see SchemaRegistry} — the single source of
 * truth the field configs register into — and normalize it for React. The
 * concrete controllers (SettingsRest, LayoutsRest, ToolsRest, …) extend this
 * and register their own routes.
 *
 * Backward compatibility note: every id this layer emits is the id the
 * Codestar-derived framework used. The schema is a different *renderer* for the
 * same field configs, not a different data model, so values already stored
 * under `ta_postify_options` / `ta_postify_layouts` / `ta_postify_view_options`
 * round-trip through it untouched.
 *
 * @package postify
 * @subpackage postify/src/Admin/Rest
 * @author     ThemeAtelier<themeatelierbd@gmail.com>
 */

namespace ThemeAtelier\Postify\Admin\Rest;

use ThemeAtelier\Postify\Admin\Schema\SchemaRegistry;
use ThemeAtelier\Postify\Admin\Views\PostifyMetaboxes;
use ThemeAtelier\Postify\Admin\Views\PostifySettings;
use ThemeAtelier\Postify\Admin\Views\PostifyTools;
use ThemeAtelier\Postify\Admin\Views\GetHelp;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyPostKinds;

if (! defined('ABSPATH')) {
    die;
}

abstract class AbstractRestController
{
    /**
     * REST namespace shared with the rest of the plugin.
     */
    const NS = 'postify/v1';

    /**
     * The global settings option key: every colour, accessibility and
     * advanced setting, plus the custom CSS and JavaScript.
     */
    const SETTINGS_KEY = 'ta_postify_options';

    /**
     * Maps the REST `type` segment to its post type and meta keys.
     *
     * Only one type today — the `postify` view/shortcode post type — but the
     * indirection is what lets a route be written once and a second type be
     * added later without touching the controllers.
     */
    const TYPE_MAP = [
        'layout' => [
            'post_type' => 'postify_view',
            'shortcode' => 'postify',
            'layouts'   => 'ta_postify_layouts',
            'options'   => 'ta_postify_view_options',
            'display'   => 'ta_postify_display_shortcode',
        ],
    ];

    /**
     * Keys whose values React renders as raw HTML (via dangerouslySetInnerHTML)
     * and must NOT be entity-decoded.
     */
    const HTML_LABEL_KEYS = ['desc', 'help', 'title_help', 'content', 'before', 'after'];

    /**
     * Field types whose children's values are stored **nested under their own
     * id** rather than flat beside them.
     *
     * The framework renders these by passing `unique[field_id]` down as the
     * name prefix (see PostifyField_fieldset / _sortable / _accordion), so
     * `ta_postify_view_options[event_content_sorter][postify_event_thumb][event_thumb_show]`
     * is where the Content Fields thumbnail switch actually lives — and it is
     * exactly where the front end reads it back from (templates/item/thumbnail.php).
     *
     * Flattening those ids into the top level, as the first cut of this
     * controller did, produced a schema whose defaults, types and saved values
     * all disagreed with the renderer: every field inside Content Fields, every
     * fieldset and every accordion panel wrote to a key nothing reads.
     */
    const CONTAINER_TYPES = ['fieldset', 'sortable', 'accordion'];

    public function __construct()
    {
        \add_action('rest_api_init', [$this, 'register_routes']);
    }

    /**
     * Register this controller's routes. Called on `rest_api_init`.
     */
    abstract public function register_routes(): void;

    /**
     * Resolve a type slug to its config, or null when unknown.
     *
     * @param string $type The REST type segment.
     * @return array|null
     */
    protected function type_config(string $type): ?array
    {
        return self::TYPE_MAP[$type] ?? null;
    }

    /**
     * Permission gate for every admin route.
     *
     * Delegates to the same helper the framework screens used, so a site that
     * filtered the capability keeps the access rules it already had.
     *
     * @return bool
     */
    public function can_manage(): bool
    {
        return \current_user_can(PostifyFunctions::postify_dashboard_capability());
    }

    /**
     * Returns the normalized layouts + options schema (with defaults) for a type.
     *
     * @param array $cfg A {@see self::TYPE_MAP} entry.
     * @return array
     */
    public function full_schema(array $cfg): array
    {
        $layout_sections = $this->get_registered_sections($cfg['layouts']);
        $option_sections = $this->get_registered_sections($cfg['options']);

        return [
            'layouts' => [
                'schema'   => $this->normalize_sections($layout_sections),
                'defaults' => $this->collect_defaults($layout_sections),
            ],
            'options' => [
                'schema'   => $this->normalize_sections($option_sections),
                'defaults' => $this->collect_defaults($option_sections),
            ],
            // Each post type's kind, and the content fields each kind starts
            // with: the editor applies them when the Post Type changes.
            'post_kinds' => PostifyPostKinds::editor_data(),
        ];
    }

    // ─── Schema helpers ─────────────────────────────────────────────────────

    /**
     * Returns the raw registered section arrays for a config key, lazily
     * triggering registration if the configs haven't been built yet.
     *
     * Registration normally happens on `after_setup_theme`. A REST request
     * reaches this class after that has fired, but the fallback keeps the
     * endpoints working on installs where a theme or another plugin has
     * short-circuited the hook.
     *
     * @param string $unique The config key (option name or meta key).
     * @return array
     */
    public function get_registered_sections(string $unique): array
    {
        if (empty(SchemaRegistry::$sections[$unique])) {
            switch ($unique) {
                case self::SETTINGS_KEY:
                    PostifySettings::settings($unique);
                    break;
                case 'ta_postify_layouts':
                    PostifyMetaboxes::layout_metabox($unique);
                    break;
                case 'ta_postify_view_options':
                    PostifyMetaboxes::option_metabox($unique);
                    break;
                case 'ta_postify_display_shortcode':
                    PostifyMetaboxes::shortcode_metabox($unique);
                    break;
                case 'postify_tools':
                    PostifyTools::settings($unique);
                    break;
                case 'ch_help':
                    GetHelp::options($unique);
                    break;
            }
        }

        $sections = SchemaRegistry::$sections[$unique] ?? [];
        return \is_array($sections) ? $sections : [];
    }

    /**
     * Normalizes the flat section list into a tab tree: top-level sections
     * become tabs; sections carrying `parent` become sub-tabs.
     *
     * @param array $sections Raw registered sections.
     * @return array<int,array>
     */
    public function normalize_sections(array $sections): array
    {
        $tabs         = [];
        $index        = [];
        $sub_position = 0;

        $position = 0;

        foreach ($sections as $section) {
            if (! empty($section['parent'])) {
                continue;
            }
            // Falls back to the section's position, never to uniqid(): a random
            // id would differ between the nav inlined into the page and the
            // schema fetched a moment later, and would break a bookmarked
            // ?section= link on the very next request.
            $id = $this->section_id($section, 'sec', $position);
            $position++;
            $node = [
                'id'     => $id,
                'title'  => $section['title'] ?? '',
                'icon'   => $section['icon'] ?? '',
                'fields' => $this->clean_fields($section['fields'] ?? []),
                'subs'   => [],
                'flat'   => ! empty($section['flat']),
            ];
            $tabs[]     = $node;
            $index[$id] = \count($tabs) - 1;
        }

        foreach ($sections as $section) {
            if (empty($section['parent'])) {
                continue;
            }
            $parent = $section['parent'];
            $sub    = [
                'id'     => $this->section_id($section, 'sub', $sub_position++),
                'title'  => $section['title'] ?? '',
                'icon'   => $section['icon'] ?? '',
                'fields' => $this->clean_fields($section['fields'] ?? []),
            ];
            if (isset($index[$parent])) {
                $tabs[$index[$parent]]['subs'][] = $sub;
            } else {
                // Orphan child — promote to a top-level tab so it isn't lost.
                $tabs[] = [
                    'id'     => $sub['id'],
                    'title'  => $sub['title'],
                    'icon'   => $sub['icon'],
                    'fields' => $sub['fields'],
                    'subs'   => [],
                    'flat'   => false,
                ];
            }
        }

        // Decode HTML entities in plain-text labels so React, which renders
        // them as text nodes, shows "Event's" rather than "Event&#039;s". The
        // HTML keys are left intact since React renders those as markup.
        return $this->decode_labels($tabs);
    }

    /**
     * A stable id for a section, sub-section or tab.
     *
     * Prefers a declared id, then a slug of the title, and only then falls back
     * to the entry's position. The position is the important part: the previous
     * fallback was uniqid(), which meant an untitled section got a different id
     * on every request — so the nav inlined into the page never matched the
     * schema fetched afterwards, and a bookmarked `?section=` link was dead the
     * moment it was created.
     *
     * @param array  $entry    The section/tab config.
     * @param string $prefix   Prefix for the positional fallback.
     * @param int    $position Index within its own list.
     * @return string
     */
    protected function section_id(array $entry, string $prefix, int $position): string
    {
        if (! empty($entry['id'])) {
            return (string) $entry['id'];
        }

        $slug = ! empty($entry['title']) ? \sanitize_title($entry['title']) : '';

        return '' !== $slug ? $slug : $prefix . '_' . $position;
    }

    /**
     * Recursively HTML-entity-decode plain-text label strings in a config tree,
     * skipping keys that hold trusted HTML markup.
     *
     * @param mixed  $value The value to process.
     * @param string $key   The array key $value was found under.
     * @return mixed
     */
    protected function decode_labels($value, string $key = '')
    {
        if (\is_array($value)) {
            $out = [];
            foreach ($value as $k => $v) {
                $out[$k] = $this->decode_labels($v, (string) $k);
            }
            return $out;
        }

        if (\is_string($value) && ! \in_array($key, self::HTML_LABEL_KEYS, true)) {
            return \html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return $value;
    }

    /**
     * Presentation/behaviour keys carried through to React.
     *
     * An allowlist rather than a blocklist: the configs also hold PHP callables
     * (`sanitize`, `validate`) and framework-only plumbing, none of which can
     * or should be serialized into a page. Anything absent here simply never
     * reaches the client.
     *
     * @return string[]
     */
    protected function kept_field_keys(): array
    {
        return [
            // Identity and copy.
            'id', 'type', 'title', 'subtitle', 'desc', 'help', 'title_help',
            'default', 'placeholder', 'content', 'label', 'empty_message',
            // Choices and their presentation.
            'options', 'multiple', 'sortable', 'chosen', 'search', 'searchable',
            'inline', 'columns', 'image', 'icon',
            // Conditional display. Read by lib/dependency.js on the client.
            'dependency',
            // Switcher copy/sizing.
            'text_on', 'text_off', 'text_width',
            // Numeric controls.
            'min', 'max', 'step', 'unit', 'units', 'show_units',
            // Layout of the field within its row.
            'row_layout', 'width', 'height', 'style', 'styles', 'class',
            'attributes', 'before', 'after', 'prepend', 'append',
            // Nested structures.
            'fields', 'nested', 'nested_fields', 'tabs', 'accordions',
            'button_title', 'add_button', 'button', 'button_hide',
            // Spacing / dimensions sub-controls.
            'top', 'right', 'bottom', 'left', 'all', 'top_icon', 'right_icon',
            'all_icon', 'top_placeholder', 'right_placeholder', 'all_placeholder',
            'border_radius',
            // Slider "from/to" range mode.
            'from_to', 'text_from', 'text_to',
            // Typography sub-option flags (which controls render).
            'color', 'hover_color', 'text_align', 'letter_spacing', 'subset',
            'enqueue_webfont', 'preview',
            // Media / editor settings.
            'library', 'settings', 'mode', 'max_length', 'taxonomy', 'create',
            // Presentational flags.
            'badge', 'inset', 'optional', 'disabled_when', 'disabled_desc',
            'required', 'hint_only', 'ajax', 'autosave',
            // Upsell markers the configs already carry.
            'only_pro', 'pro_only', 'option_demo_url', 'link',
            // Post-type conditions: the post types a field, or each of its
            // options, applies to. Read by FieldRenderer against the layout's
            // Post Type.
            'option_post_types', 'post_types', 'hide_when_no_options',
            // Template choices that suit some kinds of post type only, and
            // options kept out of a list unless they are the saved value.
            'option_kinds', 'hidden_options',
        ];
    }

    /**
     * Strips non-serializable bits from field configs and keeps the
     * presentation/behaviour keys React needs.
     *
     * @param array $fields Raw field configs.
     * @return array
     */
    protected function clean_fields(array $fields): array
    {
        $keep = $this->kept_field_keys();
        $out  = [];

        foreach ($fields as $field) {
            if (! \is_array($field)) {
                continue;
            }

            $clean = [];
            foreach ($keep as $k) {
                if (\array_key_exists($k, $field)) {
                    $clean[$k] = $field[$k];
                }
            }

            // Resolve dynamic option sources ('posts', 'categories', …) into a
            // real {value => label} map. The framework resolved these
            // server-side at render time; React only ever sees plain data.
            if (isset($clean['options']) && \is_string($clean['options'])) {
                $clean['options'] = $this->resolve_options($field);
                $map              = $this->option_post_types_for((string) $field['options'], $clean['options']);
                if ($map) {
                    $clean['option_post_types'] = $map + (isset($clean['option_post_types']) && \is_array($clean['option_post_types']) ? $clean['option_post_types'] : []);
                }
            }

            // Template choices for some kinds of post type ("Shop card" for
            // products): the post types of those kinds, resolved now that
            // every plugin has registered its types.
            if (isset($clean['option_kinds']) && \is_string($clean['option_kinds'])) {
                $clean['option_post_types'] = PostifyPostKinds::template_post_types($clean['option_kinds'])
                    + (isset($clean['option_post_types']) && \is_array($clean['option_post_types']) ? $clean['option_post_types'] : []);
                unset($clean['option_kinds']);
            }
            // Post types hidden from the Post Type list (Settings › Advanced).
            if (isset($clean['hidden_options']) && 'hidden_post_types' === $clean['hidden_options']) {
                $clean['hidden_options'] = PostifyFunctions::postify_hidden_post_types();
            }

            // "taxonomy:category": the post types that have that taxonomy.
            if (isset($clean['post_types']) && \is_string($clean['post_types']) && 0 === \strpos($clean['post_types'], 'taxonomy:')) {
                $clean['post_types'] = $this->post_types_with_taxonomy(\substr($clean['post_types'], 9));
            }
            // A field whose options all belong to other post types has
            // nothing to offer: it applies to the types its options cover.
            if (! empty($clean['hide_when_no_options']) && isset($clean['options']) && \is_array($clean['options'])) {
                $map   = isset($clean['option_post_types']) && \is_array($clean['option_post_types']) ? $clean['option_post_types'] : [];
                $types = [];
                foreach (\array_keys($clean['options']) as $key) {
                    $types = \array_merge($types, $map[(string) $key] ?? []);
                }
                $clean['post_types'] = \array_values(\array_unique($types));
            }
            // Written as one more dependency condition, which the editor
            // already evaluates against the layout's Post Type.
            if (isset($clean['post_types']) && \is_array($clean['post_types'])) {
                $rule = ['postify_post_type', 'any', $clean['post_types'] ? \implode(',', $clean['post_types']) : '__none__'];
                $dep  = $clean['dependency'] ?? null;
                if (empty($dep)) {
                    $clean['dependency'] = $rule;
                } elseif (\is_array($dep[0] ?? null)) {
                    $clean['dependency'][] = $rule;
                } else {
                    $clean['dependency'] = [\array_slice($dep, 0, 3), $rule];
                }
            }

            // The template-style pickers show what each style looks like. The
            // framework printed the image next to the <select> and swapped its
            // src on change (PostifyField_select, and the .theme_style_*
            // handlers in the old admin's postify-admin.js, since removed);
            // React gets the whole map up
            // front instead, so the swap is a lookup rather than a string
            // rewrite on an attribute.
            if (! empty($clean['preview']) && ! empty($clean['options']) && \is_array($clean['options'])) {
                $images = $this->style_preview_images(
                    (string) $clean['preview'],
                    \array_keys($clean['options'])
                );
                if ($images) {
                    $clean['preview_images'] = $images;
                }
            }

            // The image-size picker declares no options of its own: the
            // framework built the list from the sizes WordPress has registered
            // at render time, which is the only place they are known. Without
            // this the field reaches React as a type with nothing to choose
            // from, and every "Size" control in Content Fields renders empty.
            if (! empty($clean['type']) && 'image_sizes' === $clean['type'] && empty($clean['options'])) {
                $clean['options'] = $this->image_size_choices();
            }

            // Recurse into nested field lists (repeater / group / column /
            // fieldset all use the same `fields` key).
            if (! empty($field['fields']) && \is_array($field['fields'])) {
                $clean['fields'] = $this->clean_fields($field['fields']);
            }

            if (! empty($field['nested_fields']) && \is_array($field['nested_fields'])) {
                $clean['nested_fields'] = $this->clean_fields($field['nested_fields']);
            }

            // section_tab sub-sections. Their fields keep their own top-level
            // ids, so they still save flat into the same option/meta array.
            if (! empty($field['tabs']) && \is_array($field['tabs'])) {
                $clean['tabs'] = \array_map(function ($tab, $i) {
                    return [
                        'id'     => $this->section_id($tab, 'tab', $i),
                        'title'  => $tab['title'] ?? '',
                        'icon'   => $tab['icon'] ?? '',
                        // A tab can carry a condition of its own — the
                        // Pagination tab under Display Options declares one —
                        // and without it here the tab would show for every
                        // layout regardless of what the config says.
                        'dependency' => $tab['dependency'] ?? null,
                        'fields' => $this->clean_fields($tab['fields'] ?? []),
                    ];
                }, \array_values($field['tabs']), \array_keys(\array_values($field['tabs'])));
            }

            // The `accordion` field nests its panels the same way.
            if (! empty($field['accordions']) && \is_array($field['accordions'])) {
                $clean['accordions'] = \array_map(function ($panel) {
                    return [
                        'title'  => $panel['title'] ?? '',
                        'icon'   => $panel['icon'] ?? '',
                        'dependency' => $panel['dependency'] ?? null,
                        'fields' => $this->clean_fields($panel['fields'] ?? []),
                    ];
                }, \array_values($field['accordions']));
            }

            $out[] = $clean;
        }

        return $out;
    }

    /**
     * Resolve a dynamic-options token (string) into an id => label map.
     * Unknown tokens resolve to an empty list rather than leaking the token.
     *
     * @param array $field The raw field config (may carry `query_args`).
     * @return array<string,string>
     */
    protected function resolve_options(array $field): array
    {
        $token = $field['options'];
        $out   = [];

        switch ($token) {
            case 'posts': {
                $args = (isset($field['query_args']) && \is_array($field['query_args']))
                    ? $field['query_args']
                    : ['post_type' => 'post'];
                $args['posts_per_page'] = $args['posts_per_page'] ?? -1;
                $args['post_status']    = $args['post_status'] ?? 'publish';
                foreach (\get_posts($args) as $post) {
                    $out[(string) $post->ID] = ('' !== $post->post_title)
                        ? $post->post_title
                        /* translators: %d: post ID of an untitled post. */
                        : \sprintf(\__('(no title) #%d', 'postify'), $post->ID);
                }
                break;
            }

            case 'pages': {
                foreach (\get_pages(['post_status' => 'publish']) as $page) {
                    $out[(string) $page->ID] = ('' !== $page->post_title)
                        ? $page->post_title
                        /* translators: %d: post ID of an untitled page. */
                        : \sprintf(\__('(no title) #%d', 'postify'), $page->ID);
                }
                break;
            }

            // Post categories and tags. Resolved here rather than at
            // registration time because the configs are built on
            // `after_setup_theme`, before `init` has registered the
            // taxonomies — a get_terms() there returns WP_Error.
            case 'categories': {
                $taxonomy = $field['taxonomy'] ?? 'category';
                $out      = $this->term_choices($taxonomy);
                break;
            }

            case 'tags': {
                $taxonomy = $field['taxonomy'] ?? 'post_tag';
                $out      = $this->term_choices($taxonomy);
                break;
            }

            // Post types, taxonomies and terms for custom post type layouts.
            // Resolved per request because plugins register them on `init`.
            case 'post_types': {
                $out = PostifyFunctions::postify_post_types();
                break;
            }

            case 'layout_posts': {
                $types = PostifyFunctions::postify_post_types();
                if (! $types) {
                    break;
                }
                $args                   = (isset($field['query_args']) && \is_array($field['query_args'])) ? $field['query_args'] : [];
                $args['post_type']      = \array_keys($types);
                $args['posts_per_page'] = $args['posts_per_page'] ?? -1;
                $args['post_status']    = 'publish';
                $args['orderby']        = ['post_type' => 'ASC', 'date' => 'DESC'];
                foreach (\get_posts($args) as $post) {
                    $title = ('' !== $post->post_title)
                        ? $post->post_title
                        /* translators: %d: post ID of an untitled post. */
                        : \sprintf(\__('(no title) #%d', 'postify'), $post->ID);
                    // Posts keep their bare titles, as before; other types say what they are.
                    $out[(string) $post->ID] = 'post' === $post->post_type
                        ? $title
                        /* translators: 1: item title, 2: post type name. */
                        : \sprintf(\__('%1$s — %2$s', 'postify'), $title, $types[$post->post_type]);
                }
                break;
            }

            // Published layouts, for the Archive Pages settings. "0" keeps
            // the theme's template; as the lowest number it also stays first
            // once the editor orders the numeric keys.
            case 'postify_views': {
                $out['0'] = \__('Theme default', 'postify');
                $views    = \get_posts([
                    'post_type'      => 'postify_view',
                    'post_status'    => 'publish',
                    'posts_per_page' => -1,
                    'orderby'        => 'title',
                    'order'          => 'ASC',
                ]);
                foreach ($views as $post) {
                    $out[(string) $post->ID] = ('' !== $post->post_title)
                        ? $post->post_title
                        /* translators: %d: post ID of an untitled layout. */
                        : \sprintf(\__('(no title) #%d', 'postify'), $post->ID);
                }
                break;
            }

            case 'filter_options': {
                $out = [
                    'category'        => \__('Categories', 'postify'),
                    'event_tag'       => \__('Tags', 'postify'),
                    'postify_author'  => \__('Author', 'postify'),
                    'postify_sort'    => \__('Sort by', 'postify'),
                    'event_timeframe' => \__('Publish date: timeframe', 'postify'),
                    'event_month'     => \__('Publish date: month', 'postify'),
                    'event_year'      => \__('Publish date: year', 'postify'),
                ] + PostifyFunctions::postify_custom_filter_taxonomies();
                break;
            }

            case 'related_taxonomies': {
                $out = [
                    'all'      => \__('Any shared term', 'postify'),
                    'category' => \__('Categories', 'postify'),
                    'post_tag' => \__('Tags', 'postify'),
                ] + PostifyFunctions::postify_custom_filter_taxonomies();
                break;
            }

            case 'authors': {
                $types = \array_keys(PostifyFunctions::postify_post_types());
                $users = \get_users([
                    'has_published_posts' => $types ? $types : ['post'],
                    'orderby'             => 'display_name',
                    'fields'              => ['ID', 'display_name'],
                ]);
                foreach ($users as $user) {
                    $out[(string) $user->ID] = $user->display_name;
                }
                break;
            }

            case 'sort_choices': {
                foreach (\ThemeAtelier\Postify\Frontend\Helpers\PostifyPostTypeSupport::sort_choices() as $key => $choice) {
                    $out[$key] = $choice['label'];
                }
                break;
            }

            case 'meta_taxonomies': {
                $out = [
                    'category' => \__('Categories', 'postify'),
                    'post_tag' => \__('Tags', 'postify'),
                ] + PostifyFunctions::postify_custom_filter_taxonomies();
                break;
            }

            case 'custom_terms': {
                foreach (PostifyFunctions::postify_custom_filter_taxonomies() as $taxonomy => $label) {
                    $name = \get_taxonomy($taxonomy)->labels->name;
                    foreach ($this->term_choices($taxonomy) as $id => $term) {
                        // term_choices() indents children; the "Taxonomy ›" prefix replaces that.
                        $out[$id] = $name . ' › ' . \preg_replace('/^[\x{00A0}\x{221F}\s]+/u', '', $term);
                    }
                }
                break;
            }

            case 'post_years': {
                $years = [];
                foreach (\array_keys(PostifyFunctions::postify_post_types()) as $type) {
                    $years = \array_merge($years, PostifyFunctions::postify_get_post_years($type));
                }
                $years = \array_unique($years);
                \rsort($years);
                foreach ($years as $year) {
                    $out[(string) $year] = (string) $year;
                }
                break;
            }

            // Custom field keys defined on posts, for the custom-field display
            // rows. Read from the registered meta keys rather than a hard-coded
            // list so ACF/Pods/Toolset fields show up too.
            case 'custom_fields': {
                $out = $this->custom_field_choices();
                break;
            }
        }

        return $out;
    }

    /**
     * Which post types each option of a resolved token applies to, for the
     * options that do not apply to every type. The editor hides the rest
     * once a Post Type is chosen.
     *
     * @param string $token   The options token.
     * @param array  $options The resolved options.
     * @return array<string,string[]>
     */
    protected function option_post_types_for(string $token, array $options): array
    {
        $map = [];
        switch ($token) {
            case 'filter_options':
            case 'related_taxonomies':
            case 'meta_taxonomies':
                foreach (\array_keys($options) as $key) {
                    $taxonomy = 'event_tag' === $key ? 'post_tag' : (string) $key;
                    if (\in_array($taxonomy, ['all', 'postify_author', 'postify_sort', 'event_timeframe', 'event_month', 'event_year'], true)) {
                        continue;
                    }
                    $map[(string) $key] = $this->post_types_with_taxonomy($taxonomy);
                }
                break;

            case 'custom_terms':
                $by_taxonomy = [];
                foreach (\array_keys(PostifyFunctions::postify_custom_filter_taxonomies()) as $taxonomy) {
                    $by_taxonomy[$taxonomy] = $this->post_types_with_taxonomy($taxonomy);
                }
                if (! $by_taxonomy || ! $options) {
                    break;
                }
                $terms = \get_terms([
                    'taxonomy'   => \array_keys($by_taxonomy),
                    'include'    => \array_map('intval', \array_keys($options)),
                    'hide_empty' => false,
                ]);
                if (! \is_wp_error($terms)) {
                    foreach ($terms as $term) {
                        $map[(string) $term->term_id] = $by_taxonomy[$term->taxonomy] ?? [];
                    }
                }
                break;

            case 'sort_choices':
                foreach (\ThemeAtelier\Postify\Frontend\Helpers\PostifyPostTypeSupport::sort_choices() as $key => $choice) {
                    if (! empty($choice['types'])) {
                        $map[$key] = $choice['types'];
                    }
                }
                break;
        }
        return $map;
    }

    /**
     * The post types a layout can show that have a taxonomy.
     *
     * @param string $taxonomy Taxonomy slug.
     * @return string[]
     */
    protected function post_types_with_taxonomy(string $taxonomy): array
    {
        $out = [];
        foreach (\array_keys(PostifyFunctions::postify_post_types()) as $type) {
            if (\is_object_in_taxonomy($type, $taxonomy)) {
                $out[] = $type;
            }
        }
        return $out;
    }

    /**
     * Terms of a taxonomy as id => name, indented by depth.
     *
     * @param string $taxonomy Taxonomy slug.
     * @return array<string,string>
     */
    protected function term_choices(string $taxonomy): array
    {
        if (! \taxonomy_exists($taxonomy)) {
            return [];
        }

        $terms = \get_terms([
            'taxonomy'   => $taxonomy,
            'hide_empty' => false,
        ]);

        if (\is_wp_error($terms) || empty($terms)) {
            return [];
        }

        $choices    = [];
        $hierarchic = \is_taxonomy_hierarchical($taxonomy);

        foreach ($terms as $term) {
            $depth = $hierarchic
                ? \count(\get_ancestors((int) $term->term_id, $taxonomy, 'taxonomy'))
                : 0;

            $choices[(string) $term->term_id] = \str_repeat("\u{00A0}\u{00A0}", $depth)
                . ($depth ? "\u{221F} " : '')
                . $term->name;
        }

        return $choices;
    }

    /**
     * Where the template-style artwork lives, as [ filesystem path, URL ] pairs
     * in the order they are tried.
     *
     * This plugin's own copy first. The images used to be read out of the free
     * Postify plugin, which is where the framework kept them — but the React
     * admin dropped every other dependency on that plugin (this was the only
     * `POSTIFY_DIR_PATH` reference left in `src/`), so an install running Pro
     * without it got no previews at all, silently. The free plugin is still
     * checked second, so a site that has it keeps working if this plugin's copy
     * is ever pruned from a build.
     *
     * @return array<int,array{0:string,1:string}>
     */
    protected function style_preview_roots(): array
    {
        $roots = [
            [
                POSTIFY_DIR_PATH . 'src/Admin/assets/images/theme/',
                POSTIFY_DIR_URL . 'src/Admin/assets/images/theme/',
            ],
        ];

        if (\defined('POSTIFY_DIR_PATH') && \defined('POSTIFY_DIR_URL')) {
            // Two locations, newest first: the free plugin moved these out of
            // src/Admin/Framework/ when it dropped the options framework, so a
            // site on an older free build still resolves through the second.
            $roots[] = [
                POSTIFY_DIR_PATH . 'src/Admin/assets/images/theme/',
                POSTIFY_DIR_URL . 'src/Admin/assets/images/theme/',
            ];
        }

        return $roots;
    }

    /**
     * Preview images for a template-style picker, as option value => URL.
     *
     * Only the styles that actually ship artwork get a map: `grid` and
     * `minimal-list` have images, `list`, `table` and `accordion` never did,
     * and the framework printed no <img> for those either. Each file is
     * checked on disk so a missing one is left out rather than shipped as a
     * broken image.
     *
     * @param string   $style  The field's `preview` value ('grid', 'minimal_list', …).
     * @param string[] $values The option values ('theme-one', …).
     * @return array<string,string>
     */
    protected function style_preview_images(string $style, array $values): array
    {
        // The `preview` key is underscored; the directories are hyphenated.
        $dir   = \str_replace('_', '-', $style);
        $roots = $this->style_preview_roots();
        $out   = [];

        foreach ($values as $value) {
            $file = \sanitize_file_name((string) $value) . '.webp';

            foreach ($roots as $root) {
                list($path, $url) = $root;
                if (\is_readable($path . $dir . '/' . $file)) {
                    // Versioned by file time, so a browser that cached an
                    // older preview picks up a redrawn one.
                    $out[(string) $value] = \esc_url_raw(
                        \add_query_arg('ver', (string) \filemtime($path . $dir . '/' . $file), $url . $dir . '/' . $file)
                    );
                    break;
                }
            }
        }

        return $out;
    }

    /**
     * Registered image sizes as value => label, plus the two synthetic entries
     * the framework appended.
     *
     * Labels match what the old select showed ("Thumbnail - hard:150x150"), so
     * a site owner recognises the list they have been picking from.
     *
     * @return array<string,string>
     */
    protected function image_size_choices(): array
    {
        global $_wp_additional_image_sizes;

        $sizes = [];

        foreach (\get_intermediate_image_sizes() as $size) {
            if (\in_array($size, ['thumbnail', 'medium', 'medium_large', 'large'], true)) {
                $width  = \get_option("{$size}_size_w");
                $height = \get_option("{$size}_size_h");
                $crop   = \get_option("{$size}_crop") ? 'hard' : 'soft';
            } elseif (isset($_wp_additional_image_sizes[$size])) {
                $width  = $_wp_additional_image_sizes[$size]['width'];
                $height = $_wp_additional_image_sizes[$size]['height'];
                $crop   = $_wp_additional_image_sizes[$size]['crop'] ? 'hard' : 'soft';
            } else {
                continue;
            }

            $sizes[$size] = \ucfirst("{$size} - {$crop}:{$width}x{$height}");
        }

        $sizes['full']   = \__('Original uploaded image', 'postify');
        $sizes['custom'] = \__('Set custom size', 'postify');

        return $sizes;
    }

    /**
     * Meta keys available on posts, as key => key.
     *
     * Underscore-prefixed keys are hidden by WordPress convention and are not
     * things a site owner picks from a list, so they are skipped.
     *
     * @return array<string,string>
     */
    protected function custom_field_choices(): array
    {
        global $wpdb;

        $keys = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- No core API returns this; the query is prepared. Read once per admin request.
            $wpdb->prepare(
                "SELECT DISTINCT pm.meta_key
                 FROM {$wpdb->postmeta} pm
                 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
                 WHERE p.post_type = %s
                 ORDER BY pm.meta_key ASC
                 LIMIT 300",
                'post'
            )
        );

        $out = [];
        foreach ((array) $keys as $key) {
            if ('_' === \substr($key, 0, 1)) {
                continue;
            }
            $out[$key] = $key;
        }

        return $out;
    }

    /**
     * Field defaults across a section list, shaped the way they are stored.
     *
     * Flat for ordinary fields; nested under its own id for a container, which
     * is also what seeds a brand new view with a complete, correctly ordered
     * Content Fields list rather than an empty one.
     *
     * @param array $sections Raw sections.
     * @return array<string,mixed>
     */
    public function collect_defaults(array $sections): array
    {
        $defaults = [];
        foreach ($sections as $section) {
            if (empty($section['fields']) || ! \is_array($section['fields'])) {
                continue;
            }
            $defaults = \array_merge($defaults, $this->field_defaults($section['fields']));
        }
        return $defaults;
    }

    /**
     * Defaults for one list of sibling fields.
     *
     * @param array $fields Field configs.
     * @return array<string,mixed>
     */
    protected function field_defaults(array $fields): array
    {
        $defaults = [];

        foreach ($fields as $field) {
            if (! \is_array($field)) {
                continue;
            }

            if ($this->is_container($field)) {
                $defaults[$field['id']] = $this->container_defaults($field);
                continue;
            }

            if (! empty($field['id']) && \array_key_exists('default', $field)) {
                $defaults[$field['id']] = $this->decode_labels($field['default']);
            }

            foreach ($this->child_field_lists($field) as $children) {
                $defaults = \array_merge($defaults, $this->field_defaults($children));
            }
        }

        return $defaults;
    }

    /**
     * Defaults for one container, in the order its children are declared.
     *
     * A `sortable` gets an entry for **every** child, because the key order of
     * its value is the setting: it is what decides the order the parts of an
     * event render in, so a part missing from the map is a part with no place
     * in the list. The other containers only carry the children that state a
     * default, exactly as the flat collector did.
     *
     * A container may also declare the whole map itself — Popup Fields puts its
     * parts' on/off values on the `sortable` rather than on each switcher — and
     * that wins over a child's own default without disturbing the order.
     *
     * @param array $field The container field config.
     * @return array<string,mixed>
     */
    protected function container_defaults(array $field): array
    {
        $own = (isset($field['default']) && \is_array($field['default']))
            ? $this->decode_labels($field['default'])
            : [];

        $every = ('sortable' === $field['type']);
        $out   = [];

        foreach ($this->container_children($field) as $child) {
            if (empty($child['id'])) {
                continue;
            }

            $id = $child['id'];

            if ($this->is_container($child)) {
                $out[$id] = $this->container_defaults($child);
                continue;
            }

            if (\array_key_exists($id, $own)) {
                $out[$id] = $own[$id];
            } elseif (\array_key_exists('default', $child)) {
                $out[$id] = $this->decode_labels($child['default']);
            } elseif ($every) {
                $out[$id] = '';
            }
        }

        // A key the config states but no child declares — a part retired from
        // the field list but still named in the default map — is kept rather
        // than dropped, so the two never silently disagree.
        foreach ($own as $id => $value) {
            if (! \array_key_exists($id, $out)) {
                $out[$id] = $value;
            }
        }

        return $out;
    }

    /**
     * A tree of id => field type across a section list, mirroring where each
     * value is stored.
     *
     * A container's entry is an array carrying its own type under `__type` and
     * its children's tree under `__children`, so {@see self::sanitize_values()}
     * can walk into the nested blob and still know what each leaf is.
     *
     * @param array $sections Raw sections.
     * @return array<string,mixed>
     */
    public function collect_field_types(array $sections): array
    {
        $types = [];
        foreach ($sections as $section) {
            if (empty($section['fields']) || ! \is_array($section['fields'])) {
                continue;
            }
            $types = \array_merge($types, $this->field_type_tree($section['fields']));
        }
        return $types;
    }

    /**
     * The type tree for one list of sibling fields.
     *
     * @param array $fields Field configs.
     * @return array<string,mixed>
     */
    protected function field_type_tree(array $fields): array
    {
        $types = [];

        foreach ($fields as $field) {
            if (! \is_array($field)) {
                continue;
            }

            if ($this->is_container($field)) {
                $types[$field['id']] = [
                    '__type'     => $field['type'],
                    '__children' => $this->field_type_tree($this->container_children($field)),
                ];
                continue;
            }

            if (! empty($field['id']) && ! empty($field['type'])) {
                $types[$field['id']] = $field['type'];
            }

            foreach ($this->child_field_lists($field) as $children) {
                $types = \array_merge($types, $this->field_type_tree($children));
            }
        }

        return $types;
    }

    /**
     * Recursively visit every field across sections (including nested ones).
     *
     * Walks *through* containers as well, so a caller that only wants to see
     * every field once — collecting preview keys, say — still does. Callers
     * that care where a value is stored use {@see self::field_tree()} instead.
     *
     * @param array    $sections Raw sections.
     * @param callable $cb       Receives each field config.
     * @return void
     */
    protected function walk_fields(array $sections, callable $cb): void
    {
        foreach ($sections as $section) {
            if (empty($section['fields']) || ! \is_array($section['fields'])) {
                continue;
            }

            foreach ($section['fields'] as $field) {
                if (! \is_array($field)) {
                    continue;
                }

                $cb($field);

                foreach ($this->child_field_lists($field) as $children) {
                    $this->walk_fields([['fields' => $children]], $cb);
                }
            }
        }
    }

    /**
     * Every list of child field configs a field carries, in render order.
     *
     * One place to ask, so the defaults walk, the type walk and the schema
     * cleaner cannot drift apart on which keys nest fields.
     *
     * @param array $field A field config.
     * @return array<int,array> Lists of child field configs.
     */
    protected function child_field_lists(array $field): array
    {
        $lists = [];

        foreach (['fields', 'nested_fields'] as $key) {
            if (! empty($field[$key]) && \is_array($field[$key])) {
                $lists[] = $field[$key];
            }
        }

        foreach (['tabs', 'accordions'] as $group) {
            if (empty($field[$group]) || ! \is_array($field[$group])) {
                continue;
            }
            foreach ($field[$group] as $entry) {
                if (! empty($entry['fields']) && \is_array($entry['fields'])) {
                    $lists[] = $entry['fields'];
                }
            }
        }

        return $lists;
    }

    /**
     * Whether a field stores its children under its own id.
     *
     * @param array $field A field config.
     * @return bool
     */
    protected function is_container(array $field): bool
    {
        return ! empty($field['id'])
            && ! empty($field['type'])
            && \in_array($field['type'], self::CONTAINER_TYPES, true);
    }

    /**
     * A container's children, flattened across whichever key holds them.
     *
     * An `accordion` splits its fields over `accordions[].fields`, but every
     * panel shares one value scope — the framework passes the same
     * `unique[field_id]` prefix into all of them — so they are one list here.
     *
     * @param array $field A container field config.
     * @return array
     */
    protected function container_children(array $field): array
    {
        $children = [];
        foreach ($this->child_field_lists($field) as $list) {
            foreach ($list as $child) {
                if (\is_array($child)) {
                    $children[] = $child;
                }
            }
        }
        return $children;
    }

    /**
     * Type-aware sanitization of an incoming values map.
     *
     * Walks into a container's nested blob rather than treating it as one
     * opaque array, so a code editor or textarea inside a fieldset is
     * sanitized as what it is instead of being flattened to a single line.
     *
     * Key order is the incoming order, which for the Content Fields sorter *is*
     * the setting: the front end renders the parts of an event in the order
     * they appear in `event_content_sorter`.
     *
     * @param array $values   Raw incoming values.
     * @param array $type_map The type tree from {@see self::collect_field_types()}.
     * @return array
     */
    public function sanitize_values(array $values, array $type_map): array
    {
        $clean = [];

        foreach ($values as $key => $value) {
            $node = $type_map[$key] ?? '';

            if (\is_array($node) && isset($node['__children'])) {
                $clean[$key] = \is_array($value)
                    ? $this->sanitize_values($value, $node['__children'])
                    : $this->sanitize_value($value, '');
                continue;
            }

            $clean[$key] = $this->sanitize_value($value, \is_string($node) ? $node : '');
        }

        return $clean;
    }

    /**
     * Sanitize one value according to its declared field type.
     *
     * @param mixed  $value The value.
     * @param string $type  The field type.
     * @return mixed
     */
    protected function sanitize_value($value, string $type = '')
    {
        if (\is_array($value)) {
            $out = [];
            foreach ($value as $k => $v) {
                // Nested values carry no type of their own, so they fall
                // through to the text default — except that composite fields
                // (typography, border, …) are all scalar sub-values anyway.
                $out[\sanitize_text_field((string) $k)] = $this->sanitize_value($v, '');
            }
            return $out;
        }

        switch ($type) {
            case 'textarea':
                return $this->sanitize_multiline((string) $value);
            case 'wp_editor':
                return \wp_kses_post((string) $value);
            // Custom CSS/JS. `wp_kses_post()` would mangle CSS selectors like
            // `a > b` and strip a script wholesale, so these are stored raw and
            // gated on the capability check the route already performed —
            // exactly what the framework's code_editor field did.
            case 'code_editor':
                return (string) $value;
            case 'switcher':
            case 'checkbox':
                return $value;
            // Numbers are stored as strings, not cast to int/float. The
            // framework saved form input, which is always a string, so that is
            // what every existing install has on disk — `'20'`, not `20`.
            // Casting here would rewrite those values on the first save of an
            // upgraded site for no benefit, and PHP compares `'20'` and `20`
            // loosely anyway, so nothing downstream needs the cast.
            default:
                return $this->sanitize_line((string) $value);
        }
    }

    /**
     * Sanitize a single-line value **without** trimming it.
     *
     * `sanitize_text_field()` trims, and at least one shipped field depends on
     * whitespace being significant: `event_meta_separator` is commonly a single
     * space, and trimming it to `''` runs a site's event meta fields together
     * with no separator between them. That is a visible change to the front end
     * caused purely by saving a settings screen, which is exactly what this
     * rewrite must not do.
     *
     * The interior of the value is sanitized normally; only the surrounding
     * whitespace is preserved.
     *
     * @param string $value The value.
     * @return string
     */
    protected function sanitize_line(string $value): string
    {
        // A value made only of whitespace is still a value. Anything that is
        // not ordinary whitespace is dropped, so nothing can hide in here.
        if ('' === \trim($value)) {
            return (string) \preg_replace('/[^\s]/u', '', $value);
        }

        $lead  = \substr($value, 0, \strlen($value) - \strlen(\ltrim($value)));
        $trail = \substr($value, \strlen(\rtrim($value)));

        return $lead . \sanitize_text_field(\trim($value)) . $trail;
    }

    /**
     * Sanitize a multi-line value without trimming it. See {@see self::sanitize_line()}.
     *
     * @param string $value The value.
     * @return string
     */
    protected function sanitize_multiline(string $value): string
    {
        if ('' === \trim($value)) {
            return (string) \preg_replace('/[^\s]/u', '', $value);
        }

        $lead  = \substr($value, 0, \strlen($value) - \strlen(\ltrim($value)));
        $trail = \substr($value, \strlen(\rtrim($value)));

        return $lead . \sanitize_textarea_field(\trim($value)) . $trail;
    }
}
