=== Lz SEO Neo ===
Contributors: hjlstudiolz
Tags: seo, aeo, schema, llms.txt, local business
Requires at least: 6.2
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

SEO plus Answer Engine Optimization (AEO): meta, schema, sitemaps, redirects, an AI crawler policy, llms.txt and Markdown pages, for any industry. Works with Flatsome, Divi and custom themes, in English and Vietnamese.

== Description ==

Lz SEO Neo covers the everyday SEO toolkit and adds checks and controls for answer engines (Google AI features, ChatGPT search, Perplexity, Claude and others).

**SEO**

* Titles, meta descriptions, canonical, robots directives, Open Graph and X cards, with variable templates.
* Live analysis in the editor: SEO, readability and AEO scores with an evidence label on every check (Google-confirmed, best practice or experimental).
* Vietnamese-aware text analysis (syllable counting, diacritic-insensitive keyphrase matching).
* XML sitemap with images, redirects manager with regex support, automatic redirects on URL change and a 404 monitor.
* Bulk editor and site-wide audit.
* Import from Yoast SEO and Rank Math.
* Compatibility mode: when another SEO plugin is active, overlapping output is switched off automatically.

**AEO**

* AI crawler policy (allow, answer engines only, block) with per-crawler overrides, written to robots.txt.
* AI bot visit report (daily totals, no IP addresses).
* llms.txt and llms-full.txt (experimental; no major AI provider has confirmed using them).
* Markdown version of every public page at `<permalink>.md` (experimental).
* Target questions per page and a coverage check.
* FAQ block and shortcode. FAQPage schema is only output when the Q&A is visible on the page.
* Entity consistency checks for name, address and phone.

**Any industry, any theme**

* Industry presets (general, restaurant, hospitality, retail, services, health, beauty, education, real estate, automotive, home services, online) set sensible schema defaults.
* Choose a schema business type per location from 70+ schema.org types; food-only properties (cuisine, menu, table reservations) apply only to food businesses.
* Choose the schema entity (Article, BlogPosting, NewsArticle, Service) per post type or per post, plus the WebPage subtype.
* Theme compatibility: title-tag fallback for themes without support, Flatsome UX Builder and Divi content analysis, lazy-loaded image detection, and a Head Doctor tool that finds duplicate titles, descriptions, canonicals and schema.
* Theme helpers: `[lz_breadcrumbs]`, `[lz_faq]` and `lz_seo_breadcrumbs()`.

**Locations and restaurants**

* Locations post type: address, phone, opening hours, special hours, price range, cuisine, reservation URL and Google Business Profile reference fields.
* Restaurant schema per location with opening hours and a ReserveAction.
* WooCommerce menu mode: products become Menu / MenuSection / MenuItem schema with dietary labels.
* Divi and other page builders: analysis reads the rendered page.

**What it deliberately does not do**

* No self-serving review or rating markup. No HowTo markup. No keyword stuffing advice.
* No tracking and no external service calls, except optional IndexNow pings to the IndexNow API.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install the zip in Plugins > Add New.
2. Activate the plugin.
3. Open Lz SEO Neo > Settings and fill in General and Schema.
4. Optional: Tools > Import from Yoast SEO or Rank Math.
5. Add your locations under Locations.

== Frequently Asked Questions ==

= Can I run it next to Yoast SEO or Rank Math? =
Yes. Overlapping output (meta tags, schema, sitemap, social tags) is turned off automatically. AEO features, llms.txt, Markdown pages, redirects, 404 monitoring and locations keep working.

= Does blocking an AI crawler remove me from Google? =
No. Blocking Google-Extended does not affect Google Search or AI Overviews. Only blocking Googlebot would.

= Is llms.txt required? =
No. It is an experimental community proposal. The plugin generates it and logs whether AI crawlers ever request it.

= What data is stored? =
Settings, per-post SEO fields, redirects, an aggregated 404 log and aggregated AI bot visit counts. No IP addresses or full user agents. Data can be removed on uninstall (Advanced settings).

== Changelog ==

= 1.1.1 =
* Better analysis for Divi, UX Builder, other page builders and custom themes: drafts are now rendered through a signed loopback, ARIA headings and text in plain divs are read, the theme-printed title counts as H1, and site header/footer chrome is stripped.
* New rocket menu icon.

= 1.1.0 =
* Renamed to Lz SEO Neo.
* Industry presets and per-location schema business types.
* Schema entity per post type and per post; new Service schema; generic AEO question templates.
* Theme compatibility layer (Flatsome, Divi, custom themes) and Head Doctor diagnostic.
* New `[lz_breadcrumbs]`, `[lz_faq]` shortcodes and `lz_seo_breadcrumbs()`.

= 1.0.0 =
* First release.
