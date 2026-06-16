=== Native SEO Sitemap Customizer ===
Contributors: fernandot, ayudawp
Tags: sitemap, xml sitemap, seo, wp-sitemap, google
Requires at least: 5.5
Tested up to: 7.0
Stable tag: 1.9.1
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Now part of Visibility — native XML sitemap control is bundled there.

== Description ==

**This plugin is now part of [Visibility](https://wordpress.org/plugins/native-aeo-pack/).**

Everything this plugin does is bundled into Visibility, a single lightweight
plugin that unifies the three AyudaWP "Native SEO" plugins (Meta Tags, NoIndexer
and Sitemap Customizer) into one, built entirely on WordPress native features.

This plugin still works and stays available, but new features and fixes now go
into Visibility. If you're setting up a new site, install Visibility
instead of this one.

= Moving to Visibility =

1. Install and activate **Visibility**.
2. Open its settings, enable the modules you need (Meta Tags, NoIndex, Sitemap)
   and set your site-wide options.
3. Deactivate this plugin. Visibility reminds you while both are active,
   because running both at once prints duplicate tags.
4. Check your page source: you should see a single set of tags, from Visibility.

Your settings are not imported automatically in this first version. Site-wide
options take a minute to re-enter. For per-post values (individual noindex/nofollow,
custom titles and descriptions, Open Graph images), deactivate this plugin rather
than deleting it, so the data stays in place for the automatic importer planned
for a future Visibility release.

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/native-sitemap-customizer/` or install through WordPress plugins screen
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Go to Settings > Sitemap to configure your sitemap options
4. Submit your sitemap to Google Search Console and Bing Webmaster Tools

== Frequently Asked Questions ==

= Should I install Visibility before or after removing this plugin? =

Install and activate Visibility first, configure it, and only then deactivate
this plugin. That way your site is never left without meta tags or sitemap output.
A short overlap with both active is fine; just don't leave both on long-term.

= Will my settings move over automatically? =

Not in this first version. Site-wide settings are quick to re-enter on Native AEO
Pack's settings page. Per-post and per-term values are stored under this plugin's
own meta keys, which Visibility does not read yet. An importer that moves them
across automatically is planned for a later release.

= Can I run both plugins at the same time? =

Only briefly, while you set up Visibility. With both active you emit duplicate
<head> tags (or duplicate sitemaps), which hurts SEO, so deactivate this plugin
once Visibility is configured. Visibility detects this plugin and reminds
you on its settings screen.

= I have a lot of per-post noindex settings. What's the safest path? =

Deactivate this plugin instead of deleting it: deactivating leaves your data in the
database untouched, ready for the automatic importer in an upcoming release. If you'd
rather not wait, Visibility's Quick Edit and Bulk Actions let you re-apply
noindex/nofollow across many posts in seconds.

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

Need private support or custom development?

Do you need one-on-one help, priority troubleshooting, or a custom feature, integration, or tweak built specifically for your site? I offer private support and custom development. Just [contact me](mailto:native-sitemap-customizer@ayudawp.com) and tell me what you need.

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