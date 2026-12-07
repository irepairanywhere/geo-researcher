# GEO Researcher Chrome extension: privacy policy

Last updated: December 6, 2026 (version 1.1.0)

**Short version: nothing leaves your browser.**

- The extension only reads a page when you open its popup (Chrome's `activeTab` permission). It never runs in the background and never reads other tabs.
- **Page audit:** reads the page you are on and that site's own `/robots.txt` and `/llms.txt`. The results are shown to you and not sent anywhere.
- **AI answer sources:** when you click "Capture sources", it reads the links in the AI answer on screen. Captures are saved only in your browser (`chrome.storage.local`) so you can copy them as CSV. "Clear saved captures" deletes them.
- **Settings and prompts:** the domains you mark as yours or as competitors, and the prompts you save in the Track tab, are stored only in your browser (`chrome.storage.local`).
- **Open in an engine:** the Track tab's buttons open ChatGPT, Perplexity, Google, Bing or Claude in a new tab with your prompt in the address, only when you click them. Those sites then handle it under their own privacy policies.
- **Score badge:** the score is shown on the toolbar icon for that tab only.
- No analytics, no tracking, no accounts, no remote servers, no selling or sharing of data.
- The two links in the footer open public web pages only if you click them.

Questions: open an issue at https://github.com/irepairanywhere/geo-researcher/issues

Rocket Launch Media, 6651 Brock St, Dublin, OH 43017
