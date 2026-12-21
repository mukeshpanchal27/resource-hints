=== Resource Hints ===
Contributors: mukesh27
Tags: performance, preconnect, dns-prefetch, prefetch, resource hints
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add dns-prefetch, preconnect, prefetch and preload hints to your site from an admin screen.

== Description ==

Resource hints tell the browser about a connection or a file before the page asks for it. The browser can then do some of the work early, and the page loads faster.

WordPress core already prints some resource hints, and developers can add more with the `wp_resource_hints` filter. This plugin gives site owners an admin screen to do the same without code.

With this plugin you can:

* Add `dns-prefetch`, `preconnect` and `prefetch` hints.
* Set the `crossorigin` mode of a `preconnect` or `prefetch` hint.
* Set the `as` type of a `prefetch` hint.
* Add `preload` hints for fonts, images, scripts, styles and fetch requests, with an optional MIME type and media query. Font preloads get `crossorigin="anonymous"` automatically.
* Load a hint on all pages, or only on the front page, single posts, pages, or archives and the blog page.
* Switch each hint on or off, or delete it.
* Scan the front page for the other sites it loads files from, and add a suggested preconnect hint with one click.
* Choose the mode and eagerness of core Speculative Loading, or turn it off, and list paths that it should never load, such as `/cart/*`.

The plugin adds its hints through the core `wp_resource_hints` filter, and its preload hints through the core `wp_preload_resources` filter. Core escapes the output and prints each URL only once, even when core or another plugin adds the same hint.

The plugin stores all hints in one option. It adds no database table and runs no extra query on the front end.

== Installation ==

1. In the WordPress admin, go to **Plugins > Add New Plugin**, and select **Upload Plugin**.
2. Choose the `resource-hints.zip` file, and select **Install Now**.
3. Select **Activate Plugin**.
4. Go to **Resource Hints** in the admin menu.
5. Choose a hint type, enter the URL, and select **Add hint**.

To install the plugin by hand, upload the `resource-hints` folder to `/wp-content/plugins/`, then activate it on the **Plugins** screen.

== Frequently Asked Questions ==

= Which hint type should I use? =

* **dns-prefetch** looks up the IP address of another domain early. It costs very little, so use it for third-party domains that the page may use.
* **preconnect** looks up the address and also opens the connection, including TLS. Use it for the few third-party origins that the page needs right away, such as a font or CDN host. Each preconnect uses resources, so keep the list short. The plugin warns you when a page gets more than four preconnect hints.
* **prefetch** downloads a file that the next page will probably need, at low priority.
* **preload** downloads a file that the current page needs soon, at high priority. Use it for a few important files that the browser finds late, such as a web font or the main image. A preload that the page does not use wastes bandwidth.

= Which origins should I preconnect to? =

Select **Scan front page** on the plugin screen. The plugin lists each other site that the front page loads scripts, styles, fonts or images from, and leaves out origins that already have a hint. Add a preconnect hint only for the few origins that the page needs early, such as a font host. The plugin keeps the scan for one hour. Select **Scan again** to scan right away.

The scan loads your front page from your own server. Some hosts block these requests. If the scan fails, the plugin shows the error.

= Does the plugin send data to other sites? =

No. The plugin does not track visitors, and it sends nothing to the plugin author or any other service.

The plugin makes outgoing requests only when an administrator selects **Scan front page** or **Scan again**:

* One request for your own front page.
* Up to five requests for the stylesheets on other sites that your front page links to, such as a Google Fonts stylesheet. The plugin reads these to find the font and image hosts that they use.

These are the same requests that a browser makes when it opens your front page. The hints themselves only tell your visitors' browsers to connect to the URLs that you enter.

= When do I need crossorigin on a preconnect hint? =

Fonts and other files loaded in CORS mode use a separate connection. For those origins, choose `anonymous`. For example, a preconnect to `https://fonts.gstatic.com` needs `crossorigin` set to `anonymous`.

= Why can I not add a prerender hint? =

Browsers no longer do a full prerender for `<link rel="prerender">`, so the plugin no longer offers it. Since WordPress 6.8, core includes Speculative Loading, which prefetches or prerenders the next page with the Speculation Rules API.

To prerender pages, set the Speculative Loading mode to "Prerender" on the plugin screen.

If your site already has prerender hints, they still print, and the admin screen marks them as deprecated. Delete them when you no longer need them.

= Does the plugin add hints on every page? =

By default, yes. When you add a hint, you can choose to load it only on the front page, on single posts, on pages, or on archives and the blog page. A hint that a page does not use wastes bandwidth, so restrict hints that only one kind of page needs.

= What happens to my hints when I delete the plugin? =

The plugin deletes its hints, its Speculative Loading settings and its version option. It also drops the database table that the GitHub version of the plugin used, if your site still has it. On multisite, it does this for each site.

== Screenshots ==

1. Add a hint, and switch each hint on or off in the hints table.
2. Scan the front page, and add a suggested preconnect hint with one click.
3. Choose the mode, eagerness and excluded paths of core Speculative Loading.

== Changelog ==

= 1.0.0 =

* First release on WordPress.org. Hints and settings from the earlier GitHub version move over automatically.
* Security: Only administrators can add, change or delete hints. Every request checks a nonce.
* Security: Escape hint values in the admin screen and on the front end.
* Security: Remove two files that changed hints without a login check.
* Fix: Validate hint values before saving.
* Fix: Print `as` and `crossorigin` only when they apply, and use valid `crossorigin` values.
* Enhancement: Print hints through the core `wp_resource_hints` filter.
* Enhancement: Store hints in an option instead of a custom table. Existing hints move over automatically.
* Enhancement: Delete hints from the admin screen.
* Enhancement: Add preload hints through the core `wp_preload_resources` filter.
* Enhancement: Add settings for the mode, eagerness and excluded paths of core Speculative Loading.
* Enhancement: Restrict a hint to one kind of page.
* Enhancement: Suggest preconnect hints for the other sites that the front page loads files from.
* Enhancement: Warn when a page gets more than four preconnect hints.
* Deprecation: Remove the prerender option. Existing prerender hints still print, and the admin screen marks them as deprecated.
* Enhancement: Load admin files only on the plugin screen, and no files on the front end.
* Enhancement: Make all strings translatable.
* Enhancement: Clean up all plugin data on uninstall.
* Enhancement: Use the standard WordPress admin styles on the plugin screen.
* Enhancement: Remove jQuery from the admin screen.
* Requirement: The plugin now needs WordPress 7.0 or later.

