=== GEO Researcher: AI Search Visibility ===
Contributors: rocketlaunchmedia
Tags: ai search, chatgpt, geo, ai overviews, perplexity
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

See which AI bots read your site and how many people ChatGPT, Perplexity and Gemini send you. Control AI crawlers. Check posts for AI search.

== Description ==

AI search engines (ChatGPT search, Google AI Overviews and AI Mode, Perplexity, Gemini, Claude, Copilot) now answer questions your customers used to Google. This plugin shows you where you stand, without sending your data anywhere.

**AI bot visit log**
Counts visits from OAI-SearchBot, ChatGPT-User, GPTBot, Claude-SearchBot, ClaudeBot, PerplexityBot, Google-Extended, Bingbot and more, per day and per page. No IP addresses. Kept 120 days. See which pages AI engines actually read.

**People sent by AI assistants**
Counts visitors who arrive from ChatGPT, Perplexity, Gemini, Copilot, Claude, Meta AI, DeepSeek and Grok, per page, next to the bot visits from the same engine. Bots without people means AI reads you but does not recommend you. Works behind full-page caches. No cookies, no IP addresses.

**Weekly email report and CSV export**
Optional Monday email with people and bot visits per AI engine and your top pages. Download all data as CSV.

**AI crawler controls**
Block or allow each AI crawler in your robots.txt with checkboxes. The plugin tells you which bots are training-only (safe to block) and which ones you need for AI search visibility (blocking them removes you from that engine's answers).

**Editor readiness check**
A sidebar box on every post and page scores the saved content on what evidence says matters for being cited: an answer-first opening, question-style headings, lists or tables, real numbers, depth, freshness, and whether search engines are allowed at all.

**Law firm mode**
Adds legal checks to the editor box: an FAQ for client questions, a consultation call to action, the lawyer's expertise, and the jurisdiction the advice covers.

**IndexNow on publish (optional)**
Pings IndexNow when you publish or update, so Bing, Copilot and the engines that share its index pick up changes fast. Off by default in case your SEO plugin already does it.

**What it does not do:** no llms.txt generator (no major AI search engine has confirmed using it), no fake "AI schema", no tracking of people, no cookies, no external calls except the optional IndexNow ping.

Open-source playbooks for each AI engine: https://github.com/irepairanywhere/geo-researcher

== Installation ==

1. Upload the `geo-researcher` folder to `/wp-content/plugins/`, or install the zip from Plugins > Add New > Upload.
2. Activate the plugin.
3. Go to Tools > AI Search Visibility.

== Frequently Asked Questions ==

= Will blocking GPTBot hurt my ChatGPT visibility? =
No. GPTBot is for training. ChatGPT search uses OAI-SearchBot and ChatGPT-User. The settings page marks which bots matter for visibility.

= How is "people sent by AI" counted? =
When someone arrives from chatgpt.com, perplexity.ai, gemini.google.com, copilot.microsoft.com, claude.ai, meta.ai, chat.deepseek.com or grok.com (by referrer, or utm_source such as chatgpt.com), a small script reports the engine and page once per browser session. Apps that hide the referrer are not counted, so treat it as a minimum.

= Why are no visits showing? =
Full-page caches can serve bots before WordPress runs. Visits are counted when the request reaches WordPress. Bots that ignore your site will not appear either.

= My site has a physical robots.txt file. =
WordPress cannot change a physical file. The plugin warns you; edit the file yourself or remove it so WordPress serves robots.txt.

== Privacy ==

The plugin stores daily visit counts by bot name and page path in your own database. When referral counting is on, a small script in the page checks whether the visitor came from an AI assistant and, only then, sends the engine name and page path to your own site's REST API. It stores no IP addresses, cookies or personal data and makes no outside requests unless you turn on IndexNow, which sends the published URL to api.indexnow.org.

== Changelog ==

= 1.1.0 =
* New: people sent by AI assistants, per engine and per page, next to bot visits.
* New: weekly email report (opt-in) and CSV export.
* New: law firm mode with four legal checks in the editor box.
* New: bot visits to missing pages are marked [404] so you can redirect them.

= 1.0.2 =
* Plugin Check fixes: translator comments, escaped table name.

= 1.0.1 =
* Title check uses the Yoast or Rank Math SEO title when set.
* Number check counts counts and figures, scaled to post length.

= 1.0.0 =
* First release: AI bot visit log, AI crawler controls, editor readiness check, IndexNow.
