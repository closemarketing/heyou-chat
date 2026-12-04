=== Heyou Chat ===
Contributors: closetechnology, closemarketing
Tags: chat, chatbot, ai, woocommerce, rest-api
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds the Heyou chat widget to your site and syncs your content and WooCommerce products with Heyou.

== Description ==

* Chat widget: paste your Heyou channel key and the widget is loaded on the public site.
* Signed REST API (`/wp-json/heyou/v1/status`, `/items`, `/item/<id>`) authenticated with an API key and an HMAC-SHA256 signature.
* Webhooks: content changes are queued (Action Scheduler when available, WP-Cron otherwise) and delivered with retries.
* Per-item "Exclude from Heyou" control.
* WooCommerce products are exposed only when WooCommerce is active.

== External services ==

This plugin connects to Heyou (https://heyou.es), a customer messaging and AI chat service operated by Closemarketing, the plugin author. A Heyou account is required.

**Chat widget.** When the widget is enabled and a channel key is set in Settings > Heyou, every public page loads the script `https://app.heyou.es/widget.js` in the visitor's browser. The script tag carries your channel key. When the script loads, the visitor's browser sends Heyou its IP address, user agent and the URL of the page being viewed. When a visitor opens the chat and writes, the messages and any contact details the visitor types (for example name, email or phone) are sent to Heyou to be answered by the AI assistant or by your team. Nothing is loaded while the widget is disabled.

**Content sync (webhooks).** Only when a webhook URL is configured, each time a post, page or WooCommerce product that is not excluded from Heyou is published, updated, unpublished or deleted, the plugin sends that item to the configured URL: your site URL, the item ID, and for published items its public data (title, URL, excerpt, content, featured image, categories and tags, and for products SKU, prices, stock status, images and attributes). No visitor or user personal data is sent. The requests are signed with HMAC-SHA256.

Heyou can also read the same public content through the plugin's signed REST API (`/wp-json/heyou/v1/`), which only answers requests signed with your API key.

* Terms of service: https://heyou.es/condiciones/
* Privacy policy: https://heyou.es/politica-privacidad/

== Changelog ==

= 1.0.0 =
* Initial release on WordPress.org.
