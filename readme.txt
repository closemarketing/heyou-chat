=== Heyou Chat ===
Contributors: closemarketing
Tags: chat, chatbot, ai, woocommerce, rest-api
Requires at least: 6.4
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds the Heyou chat widget to your site and syncs your content and WooCommerce products with Heyou.

== Description ==

* Chat widget: paste your Heyou channel key and the widget is loaded on the public site.
* Signed REST API (`/wp-json/heyou/v1/status`, `/items`, `/item/<id>`) authenticated with an API key and an HMAC-SHA256 signature.
* Webhooks: content changes are queued (Action Scheduler when available, WP-Cron otherwise) and delivered with retries.
* Per-item "Exclude from Heyou" control.
* WooCommerce products are exposed only when WooCommerce is active.

= External service =

When the widget is enabled, visitors' browsers load `https://chat.heyou.es/widget.js` from Heyou. When a webhook URL is configured, content changes are sent to that URL.

== Changelog ==

= 0.1.0 =
* Initial release.
