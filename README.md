# Loop Query ID Rules for Elementor

**English** | [Traditional Chinese](README.zh-TW.md)

**[Download the WordPress plugin · 0.6.6 ZIP](https://github.com/ragsitemap-maker/Loop-Query-ID-Rules-for-Elementor/releases/download/v0.6.6/loop-query-id-rules-for-elementor-0.6.6.zip)**  ·  [Release notes](https://github.com/ragsitemap-maker/Loop-Query-ID-Rules-for-Elementor/releases/tag/v0.6.6)

WordPress 6.0+  ·  PHP 7.4+

Keep the existing installation folder on upgrade · `query-id-rules-for-elementor-loop-grid/`

Loop Query ID Rules for Elementor is a WordPress plugin for creating and
reusing server-side Elementor Query ID rules without maintaining custom PHP
snippets for every Loop Grid or Loop Carousel.

Each published rule registers one Elementor Query ID. The rule can narrow the
existing Loop Grid or Loop Carousel query with taxonomy and ACF/custom-field conditions, combine
other rules, apply custom-field sorting, preserve the current Polylang language,
and control what happens when the final result is empty.

This repository publishes the plugin source, documentation, and
installable release packages. It is not affiliated with or endorsed by
Elementor Ltd.

## What the Plugin Does

- Creates reusable Query IDs from **Tools → Loop Query ID**.
- Filters one or more post types by taxonomy Term IDs.
- Supports `IN`, `AND`, and `NOT IN` taxonomy operators.
- Filters by fixed post-meta values or values read from the current page or
  current taxonomy archive term.
- Supports common `WP_Query` meta comparisons and serialized ACF array matching.
- Combines reusable rules for expressions such as
  `COMMON AND (RULE_A OR RULE_B)`.
- Sorts by a custom field with a deterministic fallback order.
- Preserves Elementor's existing Current Query constraints instead of replacing
  them.
- Optionally maps configured taxonomy terms to the current Polylang language.
- Hides the containing Nested Tabs button, or another CSS target, when the
  completed initial Loop Grid or Loop Carousel query is empty.

Supported queries are post queries in the legacy Loop Grid and Loop Carousel widgets (`loop-grid` and `loop-carousel`). Atomic Collection Loop and term-listing sources are not supported. Related-source fallback queries retain the configured rule and sorting.

## What It Does Not Do

- It does not add a visitor-facing filter widget, dropdown, checkbox list, or
  AJAX filtering interface.
- It does not replace Elementor's normal Loop Grid or Loop Carousel query controls.
- It does not translate arbitrary ACF text values.
- It does not monitor later AJAX filter, load-more, or pagination transitions
  for empty-result visibility.
- It does not add a persistent query cache.

## Requirements

- WordPress 6.0 or later
- PHP 7.4 or later
- Elementor Pro with the Loop Grid or Loop Carousel widget
- ACF is optional
- Polylang is optional

Rules can still be configured while Elementor Pro is inactive, but they are
only applied when Elementor Pro runs the matching Loop Grid or Loop Carousel Query ID.

## Installation

1. Download the latest installable ZIP from
   [GitHub Releases](https://github.com/ragsitemap-maker/Loop-Query-ID-Rules-for-Elementor/releases).
2. In WordPress, open **Plugins → Add New Plugin → Upload Plugin**.
3. Upload the ZIP and activate **Loop Query ID Rules for Elementor**.
4. Open **Tools → Loop Query ID**.

## Quick Start

1. Choose **Tools → Loop Query ID → Add Query ID Rule**.
2. Give the rule a descriptive title.
3. Generate or enter a Query ID.
4. Add the required taxonomy and/or ACF/custom-field conditions.
5. Optionally configure rule composition, sorting, or empty-result visibility.
6. Enable and publish the rule.
7. Copy its Query ID into **Elementor Loop Grid or Loop Carousel → Query → Query ID**.

## Rule Composition

For an “All” tab made from two reusable child rules:

```text
TAB_ALL common conditions AND (TAB_A results OR TAB_B results)
```

Put conditions shared by every tab directly on `TAB_ALL`, then include `TAB_A`
and `TAB_B` in its composition panel. The parent rule owns final sorting.

Taxonomy-only and meta-only branches are compiled into their corresponding
WordPress query structures. Mixed taxonomy-plus-meta branches use an ID-union
fallback with request-scoped caching isolated by REST context segment and current post/term. Nested REST callbacks restore the outer context on return.

## Empty Results

Empty-result visibility is enabled by default for new rules. Leave the CSS
selector empty to hide the Elementor Nested Tabs button whose panel contains the
empty Loop Grid or Loop Carousel, or enter a selector to hide another target. This consumes
the final query after the initial widget render, including Related fallback, and does not rerun it. Intermediate and helper queries do not change visibility. It waits
briefly for an affected Nested Tabs group to initialize, then activates the
available button with the highest exact WordPress query-result total even when
the current button is non-empty. Ties use the first button in DOM order.
Incomplete or ambiguous totals keep an available current button unchanged; a
hidden current button falls back to the next available button. The readiness
retry runs at 100 ms intervals and stops after at most 100 attempts or 10 seconds,
leaving no persistent observer, interval, or event listener.

## Polylang

When Polylang is active, the plugin preserves the current query language and can
translate configured taxonomy Term IDs to the current language. Store canonical
or default-language Term IDs in rules. Non-translated post types and taxonomies
are left unchanged.

## On-demand Nested Tabs (0.6.6)

Supported Nested Tabs load inactive Loop cards on demand automatically. No per-rule checkbox, global switch or bulk edit is required, including for existing or newly added Query IDs. Old on-demand flags from 0.6.0/0.6.1 no longer control this behavior; existing rule metadata is not bulk rewritten. Each panel must have one direct post Loop; all use the same widget type and Loop Item template, with enabled Query ID rules and automatic empty-result visibility. Mixed or unknown layouts, Avoid Duplicates, alternate templates, dynamic query settings, admin, editor, preview (including TranslatePress), REST and AJAX retain native rendering. Normal signed-in frontend visits are included.

Native initial queries still establish real empty results and exact totals; the native first and selected panels render immediately; other hidden card PHP rendering is deferred. Groups with no deferred panels keep native document caching and do not load the lazy script. Groups with empty results keep largest-total selection; other groups keep the native first tab. Loading follows the current page URL to preserve page/archive/language and access context, so other page regions still run. There is no zero-query or fixed-speed claim.

Card widgets supported: Heading, Text Editor, Button, Image, Icon, Divider and Spacer in containers. Text Editor scripts/shortcodes, third-party and nested Loop widgets retain native rendering. All groups share one complete-page request, with explicit retry/full-page fallback and native Elementor initialization. Disabling restores native output without changing saved cache settings. Empty visibility does not track later filter/pagination transitions.

Cached pages may use combined or differently versioned document scripts. Those URL differences do not reject a supported Loop response. Fetched document scripts are never imported or executed, and scripts inside the target Loop remain rejected.

The first tab load shows only an animation, following that Loop's Elementor spinner icon, color and responsive spacing for Load More or Infinite Scroll. Without a native icon, including numbered pagination and Carousel, it uses a CSS ring. Loading status remains available to screen readers; error/retry and the complete-page fallback remain visible when needed. Elementor owns subsequent pagination and its loader; saved spinner settings are unchanged.

Previously loaded panels display immediately without another request or loader. Selecting a Tab shares the background request, while its indicator waits 150ms before appearing; content ready sooner is inserted without a loader flash. This does not delay the request or content and does not assume a server cache file is already available in the browser.

After the initial panel is painted, one background GET prepares the complete native page at the same URL. All groups share that response; selecting another Tab imports its prepared Loop without another page request. Existing loaded DOM and native Load More remain intact. Incomplete responses are excluded from page caching; complete responses use WP Fastest Cache's existing storage, visitor exclusions and invalidation. Its native preloader also receives complete pages. No new cache, queue or setting is added. Signed-in HTML is not shared between users. The cold visit still pays for initial rendering plus a complete background render; this does not promise a shorter time until every Tab is ready. Existing query-string, mobile and other cache exclusions still apply.

## License

GPL-2.0-or-later
