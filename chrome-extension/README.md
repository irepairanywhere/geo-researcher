# GEO Researcher: AI Search Audit (Chrome extension)

One click on any page:

| Tab | What you get |
|---|---|
| **Page audit** | A 0-100 AI search readiness score and a fix-first list: indexability, snippets, canonical, title, H1, question headings, answer-first opening, depth, lists/tables, real numbers, schema, entity, freshness, author |
| **AI bots** | Which AI crawlers this site's robots.txt allows or blocks (OpenAI, Anthropic, Perplexity, Google, Microsoft, Apple, Meta, Common Crawl), and whether that hurts AI search visibility |
| **AI answer sources** | On ChatGPT, Perplexity, Google AI Overviews / AI Mode, Gemini, Copilot or Claude: click to capture which sites the answer cited. Saved locally, copy all captures as CSV |

**Private by design:** runs only when you click, no background scripts, no servers, no tracking. See [PRIVACY.md](PRIVACY.md).

## Install (developer mode)

1. Download this folder (or the `geo-researcher-chrome-extension.zip` from Releases and unzip it).
2. Open `chrome://extensions`, turn on **Developer mode**.
3. Click **Load unpacked** and pick the `chrome-extension` folder.

## Permissions

- `activeTab` + `scripting`: read the current page only after you click the icon.
- `storage`: keep your source captures in your own browser.

Part of the [GEO Researcher](https://github.com/irepairanywhere/geo-researcher) open-source pack. MIT license.
