=== Loop Query ID Rules for Elementor ===
Tags: elementor, loop-grid, loop-carousel, query-id, taxonomy
Requires at least: 6.0
Requires PHP: 7.4
Tested up to: 7.1
Stable tag: 0.6.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create reusable Elementor Loop Grid and Loop Carousel Query ID rules with taxonomy, ACF/custom-field filters, composition, and sorting.

== Description ==

This plugin adds a Query ID Rules screen in WordPress admin. Each published and enabled rule registers one Elementor Query ID.

Supported rule components:

* One or more target post types.
* Multiple taxonomy conditions with AND/OR relationships.
* Term-ID-only taxonomy filters with IN, AND, and NOT IN operators.
* Fixed ACF/custom-field values.
* A value read from the current page's ACF field or post meta.
* A value read from the current taxonomy archive term's ACF field or term meta.
* Standard WP_Query meta comparisons and serialized ACF array matching.
* Custom-field sorting with a fallback order.
* Safe merging with filters already configured by Elementor.
* Query ID Rule composition for TAB_ALL = common conditions AND (TAB_A OR TAB_B).
* Optional Polylang current-language isolation and taxonomy-term translation.
* Optional empty-result visibility that can hide the containing Elementor Nested Tabs button or a custom CSS target.

Supported queries are post queries in the legacy Loop Grid and Loop Carousel widgets (`loop-grid` and `loop-carousel`). Atomic Collection Loop and term-listing sources are not supported. Related-source fallback queries use the same configured rule, including required constraints and sorting.

== Installation ==

1. Download the latest installable ZIP from the GitHub Releases page.
2. In WordPress, go to Plugins > Add New Plugin > Upload Plugin.
3. Upload the ZIP and activate Loop Query ID Rules for Elementor.
4. Go to Tools > Loop Query ID and create the first rule.

== Usage ==

1. Go to WordPress admin > Tools > Loop Query ID > Add Query ID Rule, or click Settings / Loop Query ID on the Plugins screen.
2. Give the rule a descriptive title.
3. Generate or enter a Query ID.
4. Optionally choose a target post type. Leave all unchecked to preserve Elementor's selection.
5. Add taxonomy and/or ACF/custom-field rows.
6. Optionally enable sorting and enter the site's actual custom-field name.
7. Empty-result visibility is enabled by default. Uncheck it to keep an empty target visible. Leave its selector empty to hide the containing Nested Tabs button automatically, or enter a CSS selector for another target.
8. Enable and publish the rule.
9. Copy the Query ID into Elementor Loop Grid or Loop Carousel > Query > Query ID.

Each Loop Grid or Loop Carousel used in a tab can use a different rule while reusing the same Loop Item template.

== On-demand Nested Tabs ==

Supported Nested Tabs automatically load inactive Loop cards on demand. No per-rule checkbox, global switch or bulk edit is required. Existing and new matching Query IDs are included. Upgrading from 0.6.0 or 0.6.1 enables this behavior automatically; old per-rule on-demand flags are ignored and stored rules are not bulk rewritten.

Each panel must contain one direct post Loop, with the same Loop widget type and Loop Item template throughout the group. All Query IDs must have published, enabled rules. Empty-result visibility must be enabled with an empty selector. Avoid Duplicates, alternate templates, dynamic query settings and mixed panels keep native rendering.

Supported card widgets: Heading, Text Editor, Button, Image, Icon, Divider and Spacer in containers. Text Editor scripts and shortcodes are not admitted. Unknown, third-party or nested Loop widgets keep the whole group native. Normal signed-in frontend visits are included; admin, editor, preview (including TranslatePress), AJAX and REST retain native rendering.

Initial native queries still determine exact totals and real empty results. The native first panel and the selected panel complete their card rendering; other nonempty panels are deferred initially. A group with empty tabs retains the existing largest-exact-total rule; without empty tabs the native first tab remains selected. Groups with no deferred panels keep native document caching and do not load the lazy script. This feature does not promise zero initial queries or a fixed speed improvement.

Loading uses the current page URL, preserving WordPress page/archive/language and access checks. It still processes other regions of that page. All groups share one complete-page request, explicit error/retry and a complete-page link. Document scripts from fetched HTML are never imported or executed; different combined or versioned script URLs do not block a supported Loop. Scripts inside the target Loop still use the complete-page fallback. No arbitrary template endpoint, persistent cache or background job is added. Deactivating the plugin restores native rendering. Visibility remains based on initial results, not subsequent filter/pagination changes.

The first tab load shows only an animation, using that Loop's configured Elementor spinner icon, color and responsive spacing for Load More and Infinite Scroll. When no native icon is available, including numbered pagination and Carousel, a CSS ring indicates the deferred load. Loading text remains available to screen readers. Error/retry and the complete-page fallback remain visible when needed. After insertion, Elementor owns pagination and its loading UI; the plugin never changes the chosen pagination mode or saved spinner settings.

Previously loaded panels display their existing content immediately, without another request or loader. Selecting a Tab shares the background request; the loading indicator appears only if content is still being prepared after 150 milliseconds. A fast or cached response that is ready before then displays without a loader flash. This delay never postpones the request or ready content. A server cache file alone does not mean the browser has received the required content.

After the initial panel is painted, one background GET prepares the complete native page at the same URL. All groups share that response; selecting another Tab imports its prepared Loop without another page request. Existing loaded DOM and native Load More remain intact. Incomplete responses are excluded from page caching; complete responses use WP Fastest Cache's existing storage, visitor exclusions and invalidation. Its native preloader also receives complete pages. No new cache, queue or setting is added. Signed-in HTML is not shared between users. The cold visit still pays for initial rendering plus a complete background render; this does not promise a shorter time until every Tab is ready. Existing query-string, mobile and other cache exclusions still apply.

== Frequently Asked Questions ==

= Is Elementor Pro required? =

Yes. Rules can be configured while Elementor Pro is inactive, but Elementor Pro Loop Grid or Loop Carousel is required to run the matching Query ID.

= Is ACF required? =

No. ACF is optional. ACF field values are queried through standard WordPress post or term meta.

= Is Polylang required? =

No. When Polylang is active, the plugin can preserve the current language and translate configured taxonomy Term IDs.

= Does this add a visitor-facing filter widget? =

No. It modifies the server-side query for an Elementor Loop Grid or Loop Carousel using Query ID rules. It does not add dropdowns, checkboxes, or an AJAX filter interface.

= Does empty-result visibility follow AJAX filtering or pagination? =

No. It consumes the final query after the initial Loop Grid or Loop Carousel render, including Related fallback, and does not track later AJAX filter, load-more, or pagination transitions.

== TAB_ALL composition ==

1. Create, enable, and publish the TAB_A rule.
2. Create, enable, and publish the TAB_B rule.
3. Create the TAB_ALL rule.
4. In Query ID Rule composition, select TAB_A and TAB_B.
5. Put conditions shared by every tab, such as the main category, directly on TAB_ALL.

The result is:

`TAB_ALL common conditions AND (TAB_A results OR TAB_B results)`

The child rules may contain their own taxonomy and ACF/custom-field conditions. TAB_ALL controls the final ordering; child-rule ordering is ignored while building the union.

For performance, taxonomy-only child rules are compiled into one tax query, and ACF/meta-only child rules are compiled into one meta query. Mixed taxonomy-plus-ACF branches use the ID-union fallback because WordPress cannot safely express that cross-table OR relationship in one standard WP_Query. Fallback IDs are cached for the current PHP request using the current REST context segment, post/term identity, and result-affecting child-query arguments; pagination and sorting inputs overwritten by the ID-only child query do not fragment that cache. No persistent cache or invalidation system is added.

== ACF current-page example ==

To use the page containing the Loop Grid or Loop Carousel as the filter source:

* Target field: the field stored on the listed posts
* Value source: Current page ACF
* Source field: the field stored on the page containing the Loop Grid or Loop Carousel
* Compare: `=`

If several pages have the same source-field value, they produce the same filtered result.

== ACF current-archive-term example ==

For a Loop Grid or Loop Carousel whose Source is Current Query on a taxonomy archive:

* Target field: the field stored on the listed posts
* Value source: Current archive term ACF
* Source field: the field stored on the currently viewed category, tag, or custom-taxonomy term
* Compare: `=`

The source is the archive term selected by WordPress/Polylang, never the shared Elementor Archive Template document.

The request must retain the viewed archive term. A standalone REST refresh that supplies only an Archive Template ID cannot identify that term; a required empty source configured as "no results" remains empty. Normal archive page and AJAX pagination requests that retain the archive context continue to use the viewed term.

== Polylang ==

The same Query ID can be used on every translation of a page. When Polylang is active, the plugin:

* Preserves Polylang's current-language query condition.
* Recovers the language from the page containing the Loop Grid or Loop Carousel during Elementor REST/editor requests when needed.
* Translates configured taxonomy terms to the current language at query time.
* Keeps Query ID Rule records global and unavailable for Polylang translation.
* Leaves non-translated post types and taxonomies unchanged.

Store canonical/default-language Term IDs in taxonomy rows. Slugs, names, and term-taxonomy IDs are intentionally not accepted, which avoids ambiguity and keeps cross-language mapping predictable.

For ACF filters, use a language-neutral stored code or Current page ACF as the value source. Polylang cannot infer that two unrelated translated text strings represent the same ACF filter value.

== Notes ==

* ACF is optional. ACF values are ultimately queried through WordPress post meta.
* Use `ACF serialized contains` for a value stored inside an ACF Checkbox, Relationship, or other serialized array.
* Repeater subfields are not optimized for this type of query. A dedicated flat field or taxonomy is recommended for large datasets.
* Rules are loaded on the next request after being saved.
* Empty-result visibility uses the final query after the initial Loop Grid or Loop Carousel render; intermediate Related queries and Taxonomy Filter helper queries do not change visibility. It does not rerun the query and does not track later AJAX filter or pagination updates.
* The small empty-result hide stylesheet stays in the page head to avoid a flash; the frontend script and runtime config load only when the request actually produces an empty configured Loop Grid or Loop Carousel.
* When a Nested Tabs group contains an automatically hidden empty-result TAB, the available TAB with the highest exact WP_Query result total is activated after Elementor finishes initializing, even when the current TAB is non-empty. Ties use the first TAB in DOM order. Incomplete or ambiguous totals keep an available current TAB unchanged, while a hidden current TAB safely falls back to the next available TAB.
* Elementor is a trademark of Elementor Ltd. This independent plugin is not affiliated with or endorsed by Elementor Ltd.

== Changelog ==

= 0.6.6 =
* Prepare one complete native page after the initial Tab is painted; all deferred Tabs share that response instead of requesting the page individually.
* Keep incomplete responses out of page caches and let WP Fastest Cache store the complete normal URL under its existing visitor and invalidation rules.
* Preserve WP Fastest Cache's native preload, native pagination, and the text-free loading animation.

= 0.6.5 =
* Show only an animation during deferred Tab loading, retaining screen-reader status and error/retry controls.
* Use a CSS loading ring when a native spinner icon is unavailable, without changing native pagination settings.

= 0.6.4 =
* Fix deferred Tabs failing when cached pages and their responses use different combined or versioned script URLs.
* Keep target Loop script rejection and native initialization without importing document scripts.

= 0.6.3 =
* Include normal signed-in frontend visits while preserving editor and preview exclusions, including TranslatePress.
* Render the native first panel and selected panel before deferring other hidden cards.
* Keep native document caching and omit the lazy script when no panels are deferred.

= 0.6.2 =
* Automatically load supported inactive Nested Tabs Loops on demand, without per-rule or global switches.
* Preserve existing rules and skip the loader for ready content or fast responses; show it only while waiting.

= 0.6.1 =
* Use each Loop's Elementor spinner icon, color and responsive spacing during its first deferred tab load.
* Respect an empty spinner setting and retain native pagination modes after loading.

= 0.6.0 =
* Opt-in on-demand rendering for inactive Nested Tabs post Loops, using native same-page requests.
* Preserve initial empty-result and exact-total selection; unloaded panels are never treated as empty.
* Preserve page/archive/language context, native pagination and supported card assets; unsupported groups render normally.
* Keep transformed documents out of Elementor's document cache without changing saved cache settings.


= 0.5.9 =
* Apply configured rules and sorting to Related-source fallback queries in Loop Grid and Loop Carousel.
* Capture the final rendered query for empty-result visibility, avoiding intermediate and helper-query results.
* Restore outer REST context after nested callbacks and isolate composed-query caches by context segment and current term.
* Keep posts with a missing sort field last even when they have other metadata.

= 0.5.8 =
* Rename the Tools menu entry to Loop Query ID and update its settings shortcut and usage instructions.

= 0.5.7 =
* Rename the public plugin name to Loop Query ID Rules for Elementor.
* Retain the existing installation identifiers and saved Query ID rules for upgrades.

= 0.5.6 =
* Apply existing Query ID rules to Elementor Loop Carousel as well as Loop Grid, including taxonomy Term IDs, ACF/meta filters, sorting, and composition.
* Capture Loop Carousel query results for the existing optional empty-result visibility behavior.

= 0.5.5 =
* Select the highest exact-total TAB whenever the affected Nested Tabs group contains an automatically hidden empty result, even if the current TAB is non-empty.
* Keep an available current TAB unchanged when totals are incomplete; preserve next-and-wrap only when the current TAB is hidden.
* Deduplicate affected tablists inside one 100 ms readiness loop capped at 100 attempts or 10 seconds, without adding observers, intervals, events, or queries.

= 0.5.4 =
* Prefer the available TAB with the highest exact WordPress query-result total when the selected TAB is hidden for an empty Loop Grid.
* Resolve tied maximum totals by TAB order and preserve the 0.5.3 next-and-wrap behavior when any candidate total is unavailable or ambiguous.
* Reuse completed Loop Grid queries without adding database queries, persistent observers, intervals, or event listeners.

= 0.5.3 =
* Switch from a hidden selected TAB to the next available TAB after Elementor Nested Tabs finishes initializing.
* Hide all empty TAB targets before choosing the fallback, including consecutive empty TABs and end-to-start wrapping.
* Use a bounded readiness retry without persistent observers, intervals, or event listeners.

= 0.5.0 =
* Rename the public plugin identity to Query ID Rules for Elementor Loop Grid.
* Align the plugin folder, main file, and Text Domain with the proposed WordPress.org slug `query-id-rules-for-elementor-loop-grid`.
* Add complete license metadata and separate the historical changelog into `changelog.txt`.
* Preserve existing Query ID Rule storage and runtime behavior.

= Earlier versions =

See `changelog.txt` for the complete version history.
