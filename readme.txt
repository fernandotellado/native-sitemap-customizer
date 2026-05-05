=== Native Sitemap Customizer ===
Contributors: fernandot, ayudawp
Tags: sitemap, xml sitemap, seo, wp-sitemap, google
Requires at least: 5.5
Tested up to: 7.0
Stable tag: 1.7.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Native Sitemap Customizer gives you complete control over the native WordPress XML sitemap (wp-sitemap.xml) without requiring a full SEO plugin.

== Description ==

Native Sitemap Customizer gives you complete control over the native WordPress XML sitemap (wp-sitemap.xml) introduced in WordPress 5.5, without requiring a full SEO plugin.

= Features =

* **Lastmod Dates**: Adds last modification dates to every URL in the sitemap and to every entry in the sitemap index (Google's most used optional field)
* **Exclude Post Types**: Remove any custom post type from the sitemap
* **Exclude Taxonomies**: Control which taxonomies appear in the sitemap
* **User Control**: Exclude specific user roles, individual users, or disable the entire users sitemap for single-author sites
* **Flexible Exclusions**: Exclude posts/pages by ID or by slug patterns
* **SEO Plugin Integration**: Auto-exclude noindex content from Yoast, Rank Math, AIOSEO, SEOPress, The SEO Framework, NoIndexer, Slim SEO, SureRank
* **Smart Redirects**: Automatically redirect old sitemap URLs from SEO and sitemap plugins (Yoast, Rank Math, AIOSEO, SEOPress, Google XML Sitemaps, XML Sitemap & Google News, Dynamic XML Sitemaps Generator for Google, Sitemap by BestWebSoft, Jetpack) to the native WordPress sitemap (301)
* **Performance**: Customize the maximum number of URLs per sitemap (1-50,000)
* **Conflict Detection**: Warns you if SEO plugins are active or indexing is disabled
* **Clean Interface**: Two-column layout for easy navigation and configuration
* **Clean Uninstall**: All plugin data is removed from the database when the plugin is deleted

= Perfect For =

* Sites that don't need a full SEO plugin
* Developers who want full control over every sitemap detail
* Anyone looking to optimize their WordPress native sitemap
* Sites using headless WordPress or custom SEO solutions

= Requirements =

* WordPress 5.5 or higher (when native sitemaps were introduced)
* PHP 7.4 or higher

= How It Works =

Native Sitemap Customizer works by applying filters to WordPress's built-in sitemap functionality. It doesn't generate its own sitemap - it simply controls what appears in the native wp-sitemap.xml that WordPress creates.

= Do you really need a full SEO plugin? =

Most WordPress sites don't need a 100-feature SEO plugin just to manage a sitemap or set noindex rules. WordPress already generates a native sitemap and a robots.txt file — the two core pieces search engines need to crawl your site properly.

Native Sitemap Customizer handles the sitemap side: decide what content appears in your XML sitemap. For noindex control, [NoIndexer](https://wordpress.org/plugins/noindexer/) lets you mark entire post types or individual posts as noindex without any bloat. Together with the robots.txt that WordPress generates automatically, you have everything essential for technical SEO — no bloat, no unused features, no performance overhead.

= Important Notes =

* If you have an SEO plugin active (Yoast, Rank Math, etc.), you should disable their sitemap functionality to avoid conflicts
* The plugin will warn you if search engine indexing is disabled in WordPress Reading Settings
* Changes take effect immediately - your sitemap is dynamically generated

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/native-sitemap-customizer/` or install through WordPress plugins screen
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Go to Settings > Sitemap to configure your sitemap options
4. Submit your sitemap to Google Search Console and Bing Webmaster Tools

== Frequently Asked Questions ==

= Does this plugin create its own sitemap? =

No. This plugin manages the native WordPress sitemap (wp-sitemap.xml) that WordPress generates automatically since version 5.5.

= What are lastmod dates and why do they matter? =

Lastmod dates tell search engines when a URL was last modified. Google has explicitly stated this is the only optional sitemap field they actively use to prioritize crawling. WordPress core supports this field but doesn't populate it by default - our plugin fills that gap.

= Will this conflict with my SEO plugin? =

Old sitemap URLs from SEO plugins (like sitemap.xml, sitemap_index.xml, post-sitemap.xml, etc.) are automatically redirected to the native WordPress sitemap using 301 permanent redirects. This ensures search engines update their indexes and you don't lose any SEO value during the migration. However, we strongly recommend disabling the sitemap functionality in your SEO plugin to avoid unnecessary code execution, database queries, and potential redirect loops if the SEO plugin tries to redirect the native sitemap to its own.

= What about content marked as noindex in my SEO plugin? =

The plugin can automatically detect and exclude posts and taxonomy terms marked as noindex by popular SEO plugins (Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework, Slim SEO, SureRank) and by [NoIndexer](https://wordpress.org/plugins/noindexer/). This feature is enabled by default in Advanced Settings and ensures your sitemap only includes content you actually want indexed by search engines.

= Where is my sitemap located? =

Your sitemap is available at: `https://yourdomain.com/wp-sitemap.xml`

= Can I change the sitemap URL? =

No, WordPress uses a fixed URL structure for its native sitemap. This is intentional to maintain compatibility and standards.

= How do I submit my sitemap to search engines? =

Submit your sitemap manually to Google Search Console (https://search.google.com/search-console) and Bing Webmaster Tools (https://www.bing.com/webmasters). Automatic ping services are no longer supported by major search engines as of 2023.

= Why are my changes not appearing? =

WordPress may cache the sitemap. Try clearing your cache plugin (if any) and test in an incognito browser window. Changes take effect immediately in the WordPress core.

= Can I exclude specific posts? =

Yes! You can exclude posts by ID (enter one ID per line) or by slug patterns (any post containing that text in its slug will be excluded).

= Can I exclude specific taxonomy terms? =

Yes! You can exclude taxonomy terms by ID (enter one ID per line) or by slug patterns (any taxonomy term containing that text in its slug will be excluded).

= What's the recommended maximum URLs setting? =

The default of 1,000 URLs per sitemap is recommended for most sites. Lower values can improve performance on large sites. The maximum allowed by the sitemap protocol is 50,000.

= What happens when I delete the plugin? =

All plugin settings and data are completely removed from your database. Your WordPress native sitemap will continue to work with default settings.

== Screenshots ==

1. Native Sitemap settings page
2. Post types selection options
3. Taxonomies selection options
4. User role exclusion options
5. Post exclusions per ID or Slug options
6. Term exclusions per ID or Slug options
7. Advanced settings

== Changelog ==

= 1.7.0 =
* New: Lastmod dates in the sitemap index (wp-sitemap.xml) — every entry now reports the most recent modification date of its sub-sitemap, complementing the existing per-URL lastmod
* New: Slim SEO integration — automatically excludes posts and taxonomy terms marked as noindex by Slim SEO from the sitemap
* New: SureRank integration — automatically excludes posts and taxonomy terms marked as noindex by SureRank from the sitemap
* New: Conflict warnings for additional sitemap-generating plugins: Dynamic XML Sitemaps Generator for Google, Sitemap by BestWebSoft, and Jetpack (when its sitemap module is active)
* New: Old sitemap URL redirects now cover non-mappable types (news, image, video, misc) — they redirect to the main native sitemap index instead of returning 404
* New: DietPress added to the recommended plugins catalog
* Improved: Lastmod toggle now controls both per-entry and index-level dates from a single setting

= 1.6.1 =
* Fix: Post types excluded by third-party plugins (e.g. NoIndexer) are no longer re-added to the sitemap — respects legitimate exclusions from other plugins
* Changed: Reverts the override behavior introduced in 1.1.0 that re-added all public post types regardless of third-party filters

= 1.6.0 =
* New: NoIndexer integration — automatically excludes posts marked as noindex by NoIndexer from the sitemap
* New: NoIndexer added to the SEO Plugin Integration detection and promo banner catalog
* Changed: Tips & Recommendations section is now collapsed by default
* Tested up to WordPress 7.0

= 1.5.1 =
* Fix: Fixed promotional banner button alignment on WordPress 7.0 due to core CSS specificity changes
* Tested up to WordPress 7.0

= 1.5.0 =
* New: Lastmod dates - adds last modification dates to posts, taxonomy terms, and user sitemap entries
* New: Uninstall handler - all plugin data is cleaned from database on deletion
* New: Rotative promotional banner with full AyudaWP plugin catalog
* Improved: Settings page redesign with aligned grid layout, info bar, and collapsible tips
* Improved: Saving settings always flushes permalinks, recommended after activating/deactivating SEO, WooCommerce, or LMS plugins
* Removed: Heavy plugins_api() calls on settings page (replaced by lightweight Thickbox links)

= 1.4.0 =
* New: Automatic 301 redirects from old SEO plugin sitemap URLs to native WordPress sitemap
* Supported URL patterns: Yoast SEO, Rank Math, All in One SEO, SEOPress, Google XML Sitemaps
* Redirects sitemap index URLs: sitemap.xml, sitemap_index.xml, sitemaps.xml
* Redirects sub-sitemaps: post-sitemap.xml, page-sitemap.xml, category-sitemap.xml, author-sitemap.xml, etc.
* Handles pagination: post-sitemap2.xml redirects to wp-sitemap-posts-post-2.xml

= 1.3.0 =
* New: Auto-exclude posts and terms marked as noindex by SEO plugins
* New: Supported SEO plugins: Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework
* New: Plugin recommendations section with one-click installer
* Fixed: Entry/entries counter now properly internationalized
* Improved: Automatic permalink flush on activation and settings save to prevent 404 errors on sitemap

= 1.2.1 =
* Fixed: Admin notice dismissal now works correctly with object cache (Redis, Memcached)
* Fixed: Notices no longer reappear after clearing cache in SG Optimizer, WP Rocket, or Cloudflare
* Fixed: Noindex warning was incorrectly showing promotional content
* Changed: Switched from transients to options for storing dismissed notices
* Changed: Replaced dismissible promotional notice with static maintenance services box
* Changed: Noindex notice now displays as error (red) instead of warning to better reflect its importance
* Improved: Better JavaScript error handling for notice dismissal

= 1.2.0 =
* New: Exclude taxonomy terms (categories, tags, etc.) by ID
* New: Exclude taxonomy terms containing specific text in their slug
* Fixed: Use wp_safe_redirect() instead of wp_redirect() for improved security
* Renamed exclusion sections for clarity (Post Exclusions / Term Exclusions)

= 1.1.0 =
* New: Override third-party plugin sitemap exclusions (e.g., Sensei LMS lessons now appear in sitemap by default)
* Post types blocked by other plugins are now automatically re-included unless user explicitly excludes them

= 1.0.1 =
* Tested up to WordPress 6.9

= 1.0.0 =
* Initial release
* Exclude post types from sitemap
* Exclude taxonomies from sitemap
* Exclude user roles and specific users
* Exclude entire users sitemap for single-author sites
* Exclude posts by ID and slug patterns
* Customize maximum URLs per sitemap (1-50,000)
* Detection of SEO plugin conflicts
* Detection of disabled indexing
* Reset to defaults functionality
* Clean two-column admin interface

== Upgrade Notice ==

= 1.7.0 =
New: Lastmod dates in the sitemap index, plus integrations with Slim SEO and SureRank for noindex detection, and conflict warnings/redirects for more sitemap-generating plugins (Jetpack module, Dynamic XML Sitemaps Generator for Google, Sitemap by BestWebSoft).

== Support ==

Need help or have suggestions?

* [Official website](https://servicios.ayudawp.com)
* [WordPress support forum](https://wordpress.org/support/plugin/native-sitemap-customizer/)
* [YouTube channel](https://www.youtube.com/AyudaWordPressES)
* [Documentation and tutorials](https://ayudawp.com)

Love the plugin? Please leave us a [5-star review](https://wordpress.org/support/plugin/native-sitemap-customizer/reviews/#new-post) and help spread the word!

== About AyudaWP ==

We are specialists in WordPress security, SEO, AI and performance optimization plugins. We create tools that solve real problems for WordPress site owners while maintaining the highest coding standards and accessibility requirements.

== Privacy ==

This plugin does not collect or store any personal data. It only modifies which URLs appear in your public sitemap.