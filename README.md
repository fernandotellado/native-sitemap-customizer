# Native SEO Sitemap Customizer

Complete control over the native WordPress XML sitemap (`wp-sitemap.xml`) without requiring a full SEO plugin.

WordPress has generated its own XML sitemap since version 5.5. This plugin does not replace it, it configures it: what goes in, what stays out, and which optional fields get filled.

## Features

* **Lastmod dates** — Adds last modification dates to every URL in the sitemap and to every entry in the sitemap index. It is the optional field Google actually uses, and core leaves it empty.
* **Exclude post types** — Remove any post type, custom ones included, from the sitemap.
* **Exclude taxonomies** — Control which taxonomies appear.
* **User control** — Exclude specific roles, individual users, or the whole users sitemap for single-author sites.
* **Flexible exclusions** — Exclude posts and pages by ID or by slug pattern.
* **SEO plugin integration** — Auto-exclude content marked noindex in Yoast, Rank Math, AIOSEO, SEOPress, The SEO Framework, NoIndexer, Slim SEO and SureRank.
* **Smart redirects** — 301 old sitemap URLs from SEO and sitemap plugins (Yoast, Rank Math, AIOSEO, SEOPress, Google XML Sitemaps, XML Sitemap & Google News, Dynamic XML Sitemaps Generator, Sitemap by BestWebSoft, Jetpack) to the native sitemap.
* **Static sitemap detector** — Spots leftover `sitemap.xml`, `sitemap_index.xml`, `news-sitemap.xml` and similar files in your WordPress root that silently override the native sitemap, and removes them with one click.
* **Performance** — Set the maximum number of URLs per sitemap, from 1 to 50,000.
* **Conflict detection** — Warns you when an SEO plugin is active or when indexing is disabled in Reading Settings.
* **Clean uninstall** — Deleting the plugin removes all of its data from the database.

## How it works

The plugin applies filters to the sitemap functionality already built into WordPress. It does not generate a sitemap of its own, it only controls what appears in the `wp-sitemap.xml` that WordPress creates. Changes take effect immediately, since the sitemap is generated dynamically.

## Requirements

* WordPress 5.5 or higher, when native sitemaps were introduced
* PHP 7.4 or higher

## Installation

1. Download this repository as a ZIP, or clone it.
2. Copy the plugin folder to `/wp-content/plugins/native-sitemap-customizer/`.
3. Activate the plugin through the Plugins screen in WordPress.
4. Go to **Settings → Sitemap** to configure your options.
5. Submit your sitemap to Google Search Console and Bing Webmaster Tools.

## FAQ

**Does this plugin create its own sitemap?**
No. It manages the native `wp-sitemap.xml` that WordPress has generated automatically since 5.5.

**What are lastmod dates and why do they matter?**
They tell search engines when a URL last changed. Google has stated it is the one optional sitemap field it uses to prioritize crawling. Core supports the field but does not populate it, and this plugin fills that gap.

**Will this conflict with my SEO plugin?**
Old sitemap URLs are redirected to the native one with 301s, so you do not lose SEO value. Even so, disable the sitemap feature in your SEO plugin to avoid redundant queries and possible redirect loops.

**Where is my sitemap, and can I change its URL?**
At `https://yourdomain.com/wp-sitemap.xml`. The URL is fixed by WordPress and cannot be changed.

**Why are my changes not showing up?**
A caching plugin may be serving an old copy. Clear the cache and check again in a private window.

**What happens when I delete the plugin?**
All of its settings are removed and the native sitemap keeps working with WordPress defaults.

## Privacy

The plugin collects and stores no personal data. It only changes which URLs appear in your public sitemap.

## Changelog

See [`readme.txt`](readme.txt) for the latest releases and [`changelog.txt`](changelog.txt) for the full history. Every published version is tagged in this repository.

## License

GPLv2 or later. See the [full license text](https://www.gnu.org/licenses/gpl-2.0.html).

## Support

* [Official website](https://servicios.ayudawp.com)
* [Documentation and tutorials](https://ayudawp.com)
* [YouTube channel](https://www.youtube.com/AyudaWordPressES)

---

**A note on WordPress.org:** this plugin used to be published in the WordPress.org plugin directory. I retired it from there, so it is no longer listed or installable from within your WordPress admin, and that is the only reason this repository exists. The plugin itself works normally: install it from here and use it as usual.
