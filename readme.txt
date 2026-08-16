=== Native SEO Sitemap Customizer ===
Contributors: fernandot, ayudawp
Tags: sitemap, xml sitemap, seo, wp-sitemap, google
Requires at least: 5.5
Tested up to: 7.0
Stable tag: 1.9.1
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
* **Static Sitemap Detector**: Spot leftover `sitemap.xml`, `sitemap_index.xml`, `news-sitemap.xml` and similar files in your WordPress root that silently override the native sitemap, and remove them with one click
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

= Complements the AyudaWP ecosystem =

Designed to work alongside the rest of the Native SEO Suite and other AyudaWP plugins:

* [Native SEO Meta Tags](https://wordpress.org/plugins/native-seo-meta-tags/) — automatic title, meta description, Open Graph, Twitter Card and JSON-LD schema.
* [Native SEO NoIndexer](https://wordpress.org/plugins/noindexer/) — noindex and nofollow control per post, taxonomy, archive and feed.
* [VigIA](https://wordpress.org/plugins/vigia/) — AI visibility, crawler analytics, Site Identity JSON-LD.
* [AI Share & Summarize](https://wordpress.org/plugins/ai-share-summarize/) — social and AI sharing buttons.
* [SEO Read More Buttons](https://wordpress.org/plugins/seo-read-more-buttons-ayudawp/) — customized read-more links.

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

= 1.9.1 =
* Fix: cross-promo banner styling at the bottom of the settings page. The CSS rules were chained to a wrapper class and heading level that the markup never used (since 1.8.0), so the "Install" buttons stretched to full column width with WordPress's default 40px-tall sizing instead of the compact inline layout the rest of the AyudaWP plugins use.

= 1.9.0 =
* New: static sitemap file detector — warns when a physical `sitemap.xml`, `sitemap_index.xml`, `news-sitemap.xml`, etc. exists in the WordPress root. These files are served by the web server before reaching PHP, silently bypassing the native dynamic sitemap and all configuration in this plugin. Includes a one-click "Delete file" button per detected file, with nonce + capability checks and a whitelist of accepted filenames.
* Improved: cross-promo banner catalog refreshed with three newly published AyudaWP plugins (DietPress, EU Withdrawal Compliance, Terms & Conditions Consent Log).
* Fix: removed the orphan `NSM_Promo_Banner` class file. It was superseded by the shared `NSEO_Core_Promo_Banner` in 1.8.0 but the old file kept shipping unused inside the plugin .zip.
* Fix: Native SEO Meta Tags now appears again in the cross-promo banner rotation. Since 1.8.0 a duplicate array key was silently overriding its entry, so the slot was effectively unreachable.

For older changelog entries, please check the [changelog.txt](https://plugins.svn.wordpress.org/native-sitemap-customizer/trunk/changelog.txt) file

== Upgrade Notice ==

= 1.9.1 =
Fix for the cross-promo banner at the bottom of the settings page: buttons no longer stretch full-width and the section heading is styled correctly. No functional change to the sitemap itself.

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
