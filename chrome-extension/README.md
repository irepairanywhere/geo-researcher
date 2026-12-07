# GEO Researcher: AI Search Audit (Chrome extension)

One click on any page:

| Tab | What you get |
|---|---|
| **Page audit** | A 0-100 AI search readiness score and a fix-first list: indexability, snippets, canonical, title, H1, question headings, answer-first opening, depth, lists/tables, real numbers, schema, entity, freshness, author |
| **AI bots** | Which AI crawlers this site's robots.txt allows or blocks (OpenAI, Anthropic, Perplexity, Google, Microsoft, Apple, Meta, Common Crawl), and whether that hurts AI search visibility |
| **Law firm checks** | On law firm pages: legal directory profiles (Avvo, Justia, Super Lawyers, FindLaw, Martindale), Google Business Profile link, LegalService/Attorney schema, bar admission, FAQ, click-to-call, consultation CTA |
| **Sources** | On ChatGPT, Perplexity, Google AI Overviews / AI Mode, Gemini, Copilot or Claude: one click captures which sites the answer cited, flags your domains and competitors, and builds share of voice across all captures. Opens automatically on AI answer pages. Copy everything as CSV |
| **Track** | Save the prompts your buyers ask and open each one in ChatGPT, Perplexity, Google AI Mode, Copilot or Claude with one click. Shows when you last captured it and whether you were cited |

Extras: copy the audit as a Markdown report, score badge on the toolbar icon, keyboard shortcut **Alt+Shift+G**.

**Private by design:** runs only when you click, no background scripts, no servers, no tracking. See [PRIVACY.md](PRIVACY.md).

## Install (developer mode)

1. Download this folder (or the `geo-researcher-chrome-extension.zip` from Releases and unzip it).
2. Open `chrome://extensions`, turn on **Developer mode**.
3. Click **Load unpacked** and pick the `chrome-extension` folder.

## Permissions

- `activeTab` + `scripting`: read the current page only after you click the icon.
- `storage`: keep your source captures in your own browser.

Part of the [GEO Researcher](https://github.com/irepairanywhere/geo-researcher) open-source pack. MIT license.
