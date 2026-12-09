# Table of Contents (TOC) Block - Developer Documentation

This technical reference documents the architecture, hooks, block attributes, storage model, and CSS API of **Table of Contents (TOC) Block - Fast & SEO Friendly** (`wpwing-table-of-contents-block`, v1.15.0).

---

## Technical Architecture Overview

### Plugin Bootstrap & File Layout

- **Entry point:** `src/wpwing-table-of-contents-block.php`
- **Minimum requirements:** WordPress `5.8+` (tested up to `7.1`), PHP `7.1+`
- **Defined constants:**
  - `WPWING_TOC_FILE` - absolute path to the main plugin file.
  - `WPWING_TOC_DIR` - absolute path to the plugin root directory.
- **Included modules:**
  - `src/includes/block-registration.php` - loads translations, registers `wpwing/toc` from `assets/public/block.json`, and adds plugin list action/meta links.
  - `src/includes/settings.php` - registers and sanitizes `wpwing_toc_settings` and injects saved `block_defaults` into block metadata.
  - `src/includes/admin-menu.php` - registers the shared `WPWing` top-level menu and `TOC Block` submenu (`admin.php?page=wpwing-toc`).
  - `src/includes/importers/class-importer-luckywp.php` - detects and maps `lwptoc_general` / `lwptoc_autoInsert` options into `wpwing_toc_settings`.
  - `src/includes/auto-insert.php` - splices a `wpwing/toc` block into `the_content` at priority `0` for configured post types.
  - `src/includes/render.php` - parses headings, assigns anchor IDs at `the_content` priority `1`, renders `<nav class="wpwing-toc">`, prints conditional inline footer scripts/styles, and registers Rank Math and Yoast SEO compatibility.

### Database Storage & HPOS Compatibility

- **Custom database tables:** None. The plugin creates zero custom tables.
- **Options API:** All site-wide settings are stored in a single `wp_options` entry named `wpwing_toc_settings` (array):
  - `auto_insert_post_types` (`string[]`, default `[]`)
  - `auto_insert_position` (`'before_first_heading' | 'after_first_paragraph' | 'top'`, default `'before_first_heading'`)
  - `auto_insert_min_headings` (`int`, minimum `1`, default `2`)
  - `block_defaults` (`array`, default `[]`) - sanitized subset of `wpwing/toc` block attributes.
- **LuckyWP importer reads:** `lwptoc_general` and `lwptoc_autoInsert` via `get_option()`.
- **WooCommerce HPOS compatibility:** Not applicable. This plugin has no WooCommerce dependency and does not query `wp_posts` or `wp_postmeta` for WooCommerce orders.

### Rendering & Content Pipeline

`wpwing/toc` is a dynamic Gutenberg block (`apiVersion: 3`; `save()` returns `null`; rendered server-side via `wpwing_toc_render_callback`).

1. **Auto-insert (`the_content`, priority `0`):** `wpwing_toc_auto_insert_block()` runs before `do_blocks()` on singular main-query requests (page `1` only, skipped during `get_the_excerpt` or when `wpwing/toc` / `wpwing-toc-list` is already present). It splices a serialized `wpwing/toc` block into the top-level block array so auto-inserted TOCs pass through the exact same rendering pipeline as manual blocks.
2. **Heading ID injection (`the_content`, priority `1`):** `wpwing_toc_add_ids_to_content()` runs when the post has a `wpwing/toc` block or qualifies for auto-insert. It recursively walks `core/heading` blocks (including nested groups), preserves existing `id` attributes (`wpwing_toc_existing_anchor()`), generates deduplicated anchors (`wpwing_toc_unique_anchor()` + `wpwing_toc_sanitize_string()`) using `DOMDocument` and `DOMXPath`, and optionally appends per-section `.wpwing-toc-back-top` links.
3. **TOC generation (`wpwing_toc_render_callback()`):** Recursively collects `core/heading` blocks (including inside `core/block` reusable blocks and nested `innerBlocks`), tracks `core/nextpage` pagination via `data-page`, filters by `min_level` / `max_level` / `wpwing-toc-hidden` / `exclude_keywords`, enforces `min_headings`, and outputs semantic `<nav>` markup via `wpwing_toc_generate_toc()`.

### Asset Loading

- **Block assets (compiled via `@wordpress/scripts` from `src/assets/src/` to `src/assets/public/`):**
  - `editorScript`: `file:./index.js`
  - `editorStyle`: `file:./index.css`
  - `style`: `file:./style-index.css` (and RTL variants `index-rtl.css`, `style-index-rtl.css`)
- **Frontend JavaScript & CSS footprint:** Zero frontend JavaScript is enqueued by default. Inline `<style>` and `<script>` tags are conditionally attached to `wp_footer` (using named callbacks so WordPress automatically deduplicates them when multiple TOC blocks appear on the same page):
  - `wpwing_toc_print_smooth_scroll_style` - printed only when `add_smooth` is `true`.
  - `wpwing_toc_print_scroll_offset_style` - printed only when `scroll_offset > 0` (uses the largest offset requested on the page).
  - `wpwing_toc_print_sticky_style` - printed only when `sticky` is `true`.
  - `wpwing_toc_print_frontend_script` - printed only when JS collapsible mode (`collapsible` is `true` and `collapse_mode !== 'native'`), `show_back_to_top`, `add_back_to_top`, or `copy_anchor` is enabled.
  - `wpwing_toc_print_scrollspy_script` - printed only when `scrollspy` is `true` (uses `IntersectionObserver`).

---

## Action Hooks (`do_action`)

### Custom Plugin Actions

This plugin does **not** fire any custom `do_action()` hooks.

### WordPress Actions Registered by the Plugin

The plugin hooks into the following WordPress core actions. Developers can inspect or unhook these callbacks when customizing behavior:

| Action Hook | Callback | Priority | File Path | Purpose |
| --- | --- | --- | --- | --- |
| `init` | `wpwing_toc_register_block` | `10` | `src/includes/block-registration.php` | Loads textdomain, registers `wpwing/toc`, attaches plugin list links. |
| `admin_init` | `wpwing_toc_register_settings` | `10` | `src/includes/settings.php` | Registers `wpwing_toc_settings` option and sanitizer. |
| `admin_init` | `wpwing_toc_redirect_parent_menu` | `15` | `src/includes/admin-menu.php` | Redirects shared `wpwing` parent slug to `wpwing-toc` when a sibling WPWing plugin registered the parent menu. |
| `admin_menu` | `wpwing_toc_add_settings_page` | `10` | `src/includes/admin-menu.php` | Registers `WPWing` top-level menu (if absent) and `TOC Block` submenu. |
| `admin_post_wpwing_toc_import_luckywp` | `wpwing_toc_handle_luckywp_import` | `10` | `src/includes/importers/class-importer-luckywp.php` | Handles nonce-verified LuckyWP settings import (`manage_options` required). |
| `wp` | `wpwing_toc_setup_top_anchor` | `10` | `src/includes/render.php` | Hooks `wpwing_toc_print_top_anchor` to `wp_body_open` when `add_back_to_top` or `show_back_to_top` is enabled. |
| `wp_body_open` | `wpwing_toc_print_top_anchor` | `10` | `src/includes/render.php` | Outputs `<span id="top" aria-hidden="true"></span>` for no-JS back-to-top fallback. |
| `wp_footer` | `wpwing_toc_print_smooth_scroll_style` | `10` | `src/includes/render.php` | Prints inline smooth-scroll CSS when `add_smooth` is enabled. |
| `wp_footer` | `wpwing_toc_print_scroll_offset_style` | `10` | `src/includes/render.php` | Prints `scroll-margin-top` CSS for `h1[id]` through `h6[id]`. |
| `wp_footer` | `wpwing_toc_print_sticky_style` | `10` | `src/includes/render.php` | Sets `--wpwing-toc-sticky-top` CSS custom property. |
| `wp_footer` | `wpwing_toc_print_frontend_script` | `10` | `src/includes/render.php` | Prints inline JS for JS collapse toggle, back-to-top smooth scroll, and copy-anchor button. |
| `wp_footer` | `wpwing_toc_print_scrollspy_script` | `10` | `src/includes/render.php` | Prints inline `IntersectionObserver` scrollspy script. |

**Example - Disable the plugin's inline smooth-scroll style if your theme already handles `scroll-behavior`:**

```php
add_action( 'wp_footer', function () {
	remove_action( 'wp_footer', 'wpwing_toc_print_smooth_scroll_style', 10 );
}, 1 );
```

---

## Filter Hooks (`apply_filters`)

### Custom Plugin Filters

This plugin does **not** define any custom `apply_filters()` hooks.

### WordPress & Third-Party Filters Registered by the Plugin

| Filter Hook | Callback | Priority | Parameters | Return Type | File Path |
| --- | --- | --- | --- | --- | --- |
| `block_type_metadata_settings` | `wpwing_toc_apply_block_defaults` | `10` | `array $settings, array $metadata` | `array` | `src/includes/settings.php` |
| `the_content` | `wpwing_toc_auto_insert_block` | `0` | `string $content` | `string` | `src/includes/auto-insert.php` |
| `the_content` | `wpwing_toc_add_ids_to_content` | `1` | `string $content` | `string` | `src/includes/render.php` |
| `plugin_row_meta` | `wpwing_toc_plugin_meta` | `10` | `array $links, string $file` | `array` | `src/includes/block-registration.php` |
| `plugin_action_links_{basename}` | `wpwing_toc_plugin_action_links` | `10` | `array $links` | `array` | `src/includes/block-registration.php` |
| `rank_math/researches/toc_plugins` | Closure | `10` | `array $toc_plugins` | `array` | `src/includes/render.php` |
| `wpseo_table_of_contents_blocks` | Closure | `10` | `array $blocks` | `array` | `src/includes/render.php` |

**Example 1 - Override block defaults programmatically via `block_type_metadata_settings`:**

```php
add_filter( 'block_type_metadata_settings', function ( $settings, $metadata ) {
	if ( 'wpwing/toc' === ( $metadata['name'] ?? '' ) ) {
		$settings['attributes']['style_preset']['default'] = 'card';
		$settings['attributes']['scroll_offset']['default'] = 96;
	}
	return $settings;
}, 20, 2 );
```

**Example 2 - Wrap or modify the rendered TOC HTML using WordPress core's `render_block_wpwing/toc` filter:**

```php
add_filter( 'render_block_wpwing/toc', function ( $block_content, $block ) {
	if ( empty( $block_content ) ) {
		return $block_content;
	}
	return '<div class="my-theme-toc-wrapper">' . $block_content . '</div>';
}, 10, 2 );
```

---

## Shortcodes, Gutenberg Block Attributes, and REST API Endpoints

### Shortcodes

None. This plugin does not register any shortcodes.

### REST API Endpoints

None. This plugin does not register custom REST routes. Editor live previews use WordPress core's `@wordpress/server-side-render` component against the core block renderer endpoint (`/wp/v2/block-renderer/wpwing/toc`).

### Gutenberg Block: `wpwing/toc`

Defined in `src/assets/src/block.json` (`apiVersion: 3`, category: `widgets`, icon: `list-view`).

**Block Supports:**

- `align`: `["wide", "full"]`
- `color.background`: `true`
- `color.text`: `true`

**Block Attributes:**

| Attribute | Type | Default | Allowed Values / Notes |
| --- | --- | --- | --- |
| `min_level` | `integer` | `2` | Minimum heading level (`1` to `6`; editor UI offers `2` to `6`). |
| `max_level` | `integer` | `6` | Maximum heading level (`1` to `6`; editor UI offers `2` to `6`). |
| `title_text` | `string` | `""` | Custom TOC title; falls back to localized `Table of Contents`. |
| `no_title` | `boolean` | `false` | Hides the `<h2 class="wpwing-toc-title">` element (and title badges). |
| `use_ol` | `boolean` | `false` | Uses `<ol>` instead of `<ul>` when no custom `numbering_style` is active. |
| `remove_indent` | `boolean` | `false` | Adds `.wpwing-toc-list--flat` to remove first-level list indentation and bullets. |
| `use_absolute_urls` | `boolean` | `false` | Prefixes `#anchor` links with `get_permalink()`. |
| `add_smooth` | `boolean` | `false` | Adds `.smooth-scroll` to links and prints `html{scroll-behavior:smooth}` in `wp_footer`. |
| `collapsible` | `boolean` | `false` | Enables expand/collapse UI and adds `.wpwing-toc--collapsible`. |
| `collapse_mode` | `string` | `"js"` | Enum: `"js"`, `"native"` (`<details>` / `<summary>` with zero JS). |
| `style_preset` | `string` | `"default"` | `"default"`, `"boxed"`, `"minimal"`, `"card"`, `"dark"`. |
| `show_back_to_top` | `boolean` | `false` | Outputs `<a href="#top" class="wpwing-toc-back-top">` below the TOC list. |
| `updated` | `integer` | `0` | Timestamp updated by the toolbar refresh button to trigger `ServerSideRender` re-fetch. |
| `min_headings` | `integer` | `1` | Minimum qualifying headings required before rendering the TOC on the frontend. |
| `add_back_to_top` | `boolean` | `false` | Appends `.wpwing-toc-back-top` after each non-excluded heading in `the_content`. |
| `show_heading_count` | `boolean` | `false` | Outputs `.wpwing-toc-count` badge next to the title. |
| `exclude_keywords` | `string` | `""` | Comma-separated case-insensitive substrings to exclude matching headings. |
| `hierarchical_numbers` | `boolean` | `false` | Enables hierarchical outline numbering (`1`, `1.1`, `1.1.1`); overrides `numbering_style` to `"hierarchical"`. |
| `copy_anchor` | `boolean` | `false` | Outputs `.wpwing-toc-copy` button beside each link and adds `.wpwing-toc--copyable`. |
| `start_collapsed` | `boolean` | `false` | Starts collapsible TOCs closed (adds `.wpwing-toc--start-collapsed` in JS mode; omits `open` on `<details>` in native mode). |
| `seo_nosnippet` | `boolean` | `false` | Adds `data-nosnippet="true"` to the `<nav>` wrapper. |
| `scroll_offset` | `integer` | `0` | Pixels (`0` to `300` in editor) applied as `scroll-margin-top` on `h1[id]`-`h6[id]` and scrollspy `rootMargin`. |
| `scrollspy` | `boolean` | `false` | Adds `.wpwing-toc--scrollspy` and loads `IntersectionObserver` active-link highlighting. |
| `sticky` | `boolean` | `false` | Adds `.wpwing-toc--sticky` (`position: sticky` at `@media (min-width: 782px)`). |
| `numbering_style` | `string` | `"decimal"` | Enum: `"decimal"`, `"hierarchical"`, `"roman"`, `"alpha"`, `"padded"`. |
| `show_reading_time` | `boolean` | `false` | Outputs `.wpwing-toc-reading-time` badge next to the title. |
| `reading_time_wpm` | `integer` | `200` | Words per minute (`50` to `500`) used to compute estimated reading time. |

---

## CSS Classes & Custom Properties for Theme Styling

### CSS Custom Properties

Defined in `src/assets/src/style.scss` and `src/includes/render.php`:

| Custom Property | Default Value | Scope / Usage |
| --- | --- | --- |
| `--wpwing-toc-active-color` | `var(--wp--preset--color--primary, #0073aa)` | Active scrollspy link color (`.wpwing-toc .wpwing-toc-list a.is-active`) and `.wpwing-toc--minimal` left border color. |
| `--wpwing-toc-sticky-top` | `20px` (overridden inline to `scroll_offset` px when `scroll_offset > 0`) | Top sticky offset and `max-height` calculation on `.wpwing-toc.wpwing-toc--sticky` at `min-width: 782px`. |

### CSS Classes Reference

| Class | Element | Purpose |
| --- | --- | --- |
| `.wp-block-wpwing-toc` | `<nav>` | Core WordPress block wrapper class added by `get_block_wrapper_attributes()`. |
| `.wpwing-toc` | `<nav>` | Base TOC container class. |
| `.wpwing-toc--boxed` | `<nav>` | Boxed preset (`padding`, `border-radius`, subtle border shadow). |
| `.wpwing-toc--minimal` | `<nav>` | Minimalist preset (transparent background with `3px` inline-start accent border). |
| `.wpwing-toc--card` | `<nav>` | Modern Card preset (white card with `8px` radius and drop shadow). |
| `.wpwing-toc--dark` | `<nav>` | Dark Mode preset (`#1e1e1e` background, `#f0f0f0` text, `#38bdf8` active link). |
| `.wpwing-toc--collapsible` | `<nav>` | Applied when `collapsible` is enabled. |
| `.wpwing-toc--start-collapsed` | `<nav>` | Applied when `collapsible` and `start_collapsed` are enabled. |
| `.wpwing-toc--copyable` | `<nav>` | Applied when `copy_anchor` is enabled. |
| `.wpwing-toc--scrollspy` | `<nav>` | Applied when `scrollspy` is enabled. |
| `.wpwing-toc--sticky` | `<nav>` | Applied when `sticky` is enabled. |
| `.wpwing-toc-details` | `<details>` | Native HTML collapsible wrapper (`collapse_mode === 'native'`). |
| `.wpwing-toc-header` | `<div>` | Flex container holding title and toggle button in JS collapsible mode. |
| `.wpwing-toc-title` | `<h2>` or `<summary>` | TOC heading / summary title. |
| `.wpwing-toc-toggle` | `<button>` | JS collapse toggle button (`aria-expanded`, `aria-controls`). |
| `.wpwing-toc-toggle-icon` | `<span>` | CSS chevron indicator inside `.wpwing-toc-toggle` (RTL-aware). |
| `.wpwing-toc-count` | `<span>` | Heading count badge inside the title. |
| `.wpwing-toc-reading-time` | `<span>` | Estimated reading time badge inside the title. |
| `.wpwing-toc-list` | `<ul>` or `<ol>` | Top-level TOC list element. |
| `.wpwing-toc-list--flat` | `<ul>` or `<ol>` | Removes `padding-inline-start` and `list-style` on the first level. |
| `.wpwing-toc-list--numbered` | `<ul>` | Removes native list markers when custom `.wpwing-toc-number` spans are rendered. |
| `.wpwing-toc-number` | `<span>` | Custom numbering label (`1.1`, `I.`, `A.`, `01.`) with `tabular-nums`. |
| `.smooth-scroll` | `<a>` | Added to TOC links when `add_smooth` is enabled. |
| `.is-active` | `<a>` | Toggled dynamically by Scrollspy on the currently active TOC link. |
| `.wpwing-toc-copy` | `<button>` | Copy-anchor button beside each link (gains `.is-copied` for 1.5s after click). |
| `.wpwing-toc-back-top` | `<a>` | Back-to-top link rendered below the TOC and/or after headings. |
| `.wpwing-toc-hidden` | `<h1>`-`<h6>` | User-applied class on a Heading block to exclude that heading from the TOC. |
| `.screen-reader-text` | `<span>` | Visually hidden accessible label inside `.wpwing-toc-toggle`. |

### Theme Styling Example

```css
.wpwing-toc {
	--wpwing-toc-active-color: #2563eb;
	--wpwing-toc-sticky-top: 96px;
}

.wpwing-toc .wpwing-toc-list a {
	text-decoration: none;
}

.wpwing-toc .wpwing-toc-list a:hover,
.wpwing-toc .wpwing-toc-list a.is-active {
	text-decoration: underline;
}
```
