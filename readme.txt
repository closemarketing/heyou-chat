=== Heyou Chat ===
Contributors: closetechnology, closemarketing, davidperez
Tags: chat, chatbot, ai chatbot, whatsapp, woocommerce
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI chat that answers your customers 24/7 with your own content and takes orders in the conversation. Requires a Heyou account.

== Description ==

**Heyou Chat connects your website to your [Heyou](https://heyou.es/) account and puts an AI sales and support assistant on it.** It answers your visitors in seconds, day and night, using what is already on your site: pages, posts and WooCommerce products. When a question needs a person, the conversation goes to your team with the full context.

The same assistant also works on WhatsApp, Instagram and Facebook Messenger, so your customers can write wherever they prefer and your team replies to everyone from a single inbox.

= Take orders through the chat =

Your customers order the way they already do: by writing. "Same as last time, but three more boxes." Heyou understands the message, finds the products in your catalog, builds the cart with that customer's prices and shows a summary with the total. When the customer replies "yes", the order is created in your ERP and the customer gets a link to track it.

* Repeat the last order in a single message.
* No product codes needed: customers write in plain language.
* Stock and prices are checked again before the order is created.
* Nothing is ordered without the customer's explicit confirmation.
* If something goes wrong, a person on your team takes over.

Orders currently go to Holded, with more ERP integrations on the way.

= Why Heyou =

* **Answer instantly, 24/7.** A customer asks at 11 pm and gets an answer at 11 pm, not the next morning.
* **Serve more customers without growing your team.** The assistant handles the repetitive questions; your team focuses on the conversations that need a person.
* **It learns from your website.** Pages, posts and WooCommerce products sync automatically. Update your site and the assistant already knows.
* **Hands over to a human when it matters.** If it doesn't know the answer, or the customer asks for an agent, the conversation reaches your team without the customer repeating anything.
* **One inbox for every channel.** Website chat, WhatsApp, Instagram and Messenger on the same screen, in real time, for your whole team.
* **Daily metrics at a glance.** Conversations, how many the assistant solved, how many are waiting for a person and the orders that came in.
* **Set up for you.** The Close team connects your channels, trains the assistant with your information and tunes it to the way your business works.

= What this plugin does =

* Adds the Heyou chat widget to your public site: paste your channel key, switch it on and the chat appears on every page.
* Keeps the assistant up to date: content changes are sent to Heyou automatically through signed webhooks, with retries (Action Scheduler when available, WP-Cron otherwise).
* Exposes your public content to Heyou through a signed REST API (`/wp-json/heyou/v1/`) authenticated with an API key and HMAC-SHA256.
* Lets you exclude any post, page or product from Heyou with one checkbox.
* Includes WooCommerce products (prices, stock, images and attributes) only when WooCommerce is active.

= Requirements =

**A Heyou account is required.** The plugin does nothing on its own: it connects your site to the Heyou service. Request a demo at [heyou.es](https://heyou.es/) to get your account and channel key.

== Installation ==

1. Get a Heyou account at [heyou.es](https://heyou.es/). You will need the channel key from it.
2. Install and activate Heyou Chat from Plugins > Add New.
3. Go to Settings > Heyou Chat.
4. Paste the channel key from your Heyou account and enable the widget.
5. Optional: copy the API key and secret into Heyou, and add the webhook URL Heyou gives you, so your content stays in sync.

== Frequently Asked Questions ==

= Do I need a Heyou account? =

Yes. The plugin connects your site to Heyou, so you need an account first. Request a demo at [heyou.es](https://heyou.es/) and the Close team will set it up with you.

= Do I need technical knowledge? =

No. The Close team connects your channels, loads your website content and configures the assistant with you. Your team only uses the inbox, which works like any messaging app.

= Can customers place orders through the chat? =

Yes. The assistant identifies the customer (by phone number on WhatsApp, by email and a code on the web), builds the cart from your catalog with that customer's prices and creates the order in your ERP once the customer confirms. Holded is supported today.

= What happens if the assistant doesn't know the answer? =

It hands the conversation to a person on your team and lets the customer know. The same happens if the customer asks for an agent. Your team sees the whole conversation.

= Does it work with my current WhatsApp number? =

Usually yes. It connects through Meta's official WhatsApp Business Platform. We review it with you first, because in some cases a new number is the better option.

= Does it work without WooCommerce? =

Yes. The chat and the content sync work with posts and pages on any WordPress site. Products are added when WooCommerce is active.

= Can I keep some content out of the assistant? =

Yes. Every post, page and product has an "Exclude from Heyou" checkbox.

== External services ==

This plugin connects to Heyou (https://heyou.es), a customer messaging and AI chat service operated by Closemarketing, the plugin author. A Heyou account is required.

**Chat widget.** When the widget is enabled and a channel key is set in Settings > Heyou, every public page loads the script `https://app.heyou.es/widget.js` in the visitor's browser. The script tag carries your channel key. When the script loads, the visitor's browser sends Heyou its IP address, user agent and the URL of the page being viewed. When a visitor opens the chat and writes, the messages and any contact details the visitor types (for example name, email or phone) are sent to Heyou to be answered by the AI assistant or by your team. Nothing is loaded while the widget is disabled.

**Content sync (webhooks).** Only when a webhook URL is configured, each time a post, page or WooCommerce product that is not excluded from Heyou is published, updated, unpublished or deleted, the plugin sends that item to the configured URL: your site URL, the item ID, and for published items its public data (title, URL, excerpt, content, featured image, categories and tags, and for products SKU, prices, stock status, images and attributes). No visitor or user personal data is sent. The requests are signed with HMAC-SHA256.

Heyou can also read the same public content through the plugin's signed REST API (`/wp-json/heyou/v1/`), which only answers requests signed with your API key.

* Terms of service: https://heyou.es/condiciones/
* Privacy policy: https://heyou.es/politica-privacidad/

== Changelog ==

= 1.0.1 =
* New readme: product description, ordering through the chat, installation steps and FAQ.

= 1.0.0 =
* Initial release on WordPress.org.
