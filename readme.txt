=== Citara ===
Contributors: citara
Tags: llms.txt, ai, seo, chatgpt, crawlers
Requires at least: 6.4
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Publish an llms.txt file so AI assistants can find the pages that matter on your site.

== Description ==

AI assistants such as ChatGPT, Claude and Perplexity increasingly read `/llms.txt`, a short plain-text index of a site's most useful pages, described at [llmstxt.org](https://llmstxt.org). Citara publishes one for you and keeps it current.

* **Works straight away.** The file is built from your home page, menus, pages, latest posts and, with WooCommerce, your best-selling products.
* **Stays current.** It is rebuilt whenever you publish, update or delete content or change a menu.
* **Respects noindex.** Pages that Yoast SEO or Rank Math mark noindex are left out.
* **Write your own.** Switch to a custom file and Citara serves it exactly as written, with a format check as you go.
* **Works on awkward hosts.** If your server answers `.txt` requests without WordPress, Citara can write the file to your site's root folder and keep it up to date.
* **Plays fair with other plugins.** If another plugin or an existing file already provides llms.txt, Citara tells you and lets you choose. It never overwrites a file it did not write.
* **Site Health check.** Tools → Site Health reports whether your llms.txt is live and well formed.

= Citara-optimised file (optional) =

With a Citara account you can connect the plugin using an API key. Citara then audits your site and builds an llms.txt chosen for how AI assistants read it, and the plugin serves that file instead of the basic one. This is optional; everything above works without an account.

== External services ==

This plugin connects to the Citara service **only if you connect a Citara account** by entering an API key under Settings → Citara. Until then it makes no requests to any outside service.

When connected, once a day and whenever you press "Rebuild now", the plugin sends Citara:

* your site's home address, and
* the address, title and type (page, post, product or other) of the published pages it would list in llms.txt, plus the site name, summary and notes you set.

Citara uses this to audit your public site and return an llms.txt file. Your API key is sent with each request to identify your account. No visitor data, user accounts or private content are sent. Disconnecting stops all requests.

* Citara terms of service: https://citara.example.com/terms
* Citara privacy policy: https://citara.example.com/privacy

The plugin also requests your own site's `/llms.txt` when you press "Check now" or open Site Health, to confirm the file is live.

== Installation ==

1. Install and activate the plugin.
2. Visit `https://your-site/llms.txt` to see your file.
3. Optional: adjust it under Settings → Citara.

== Frequently Asked Questions ==

= My site already has an llms.txt =

Citara will not overwrite it. On activation it switches its own file off and explains what it found. You can keep the existing file, or let Citara rename it to `llms.txt.bak` and take over.

= /llms.txt shows "not found" =

Some servers send `.txt` files without involving WordPress. Press "Check now" under Settings → Citara; if this is the cause, Citara offers to write the file to your site's root folder instead.

= My site is in a sub-folder =

AI assistants look for llms.txt at the root of the domain, which WordPress cannot serve from a sub-folder. Citara shows the file so you can upload it to the domain root yourself.

= Does it work on multisite? =

Yes, each site has its own settings. A site on its own domain or sub-domain serves its own file; a site in a sub-folder has the limit above.

== Changelog ==

= 0.1.0 =
* First release: llms.txt publishing with basic, custom and Citara-optimised content, static-file fallback, conflict detection and a Site Health check.
