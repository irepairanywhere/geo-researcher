# What actually works in AI search (December 2026)

**Last updated: 2026-12-29.** Updated weekly by the `geo-researcher` skill in this repo.

Every row has a date, a source link, and an honest grade. Where the publisher sells GEO tools or services, it's flagged, because they have a reason to find that GEO matters. Numbers are paraphrased from the sources; click through before you quote them.

**Grades**

| Grade | Meaning |
|---|---|
| **Official** | The engine said it or documented it |
| **Data** | A study with a disclosed sample |
| **Data\*** | Same, but the publisher sells AI visibility tools or GEO/SEO services |
| **Practitioner** | An experienced practitioner's observation, no published sample |

**Status:** ✅ Working · 👀 Watch · 📉 Fading · ❌ Myth

---

## TL;DR

1. **For Google, GEO is still mostly SEO.** About three quarters of AI Overview citations come from pages ranking in the top 10.
2. **Google says it ignores llms.txt, special AI schema and "chunking."** That's in its official guide, updated Dec 2, 2026.
3. **For ChatGPT, page titles that match the buyer's sub-questions are the strongest signal** found so far, and readable URLs help.
4. **Mentions beat links.** Branded web mentions and YouTube mentions correlate with AI visibility far more than backlinks do.
5. **Engines don't agree.** Only a few percent of cited URLs overlap between ChatGPT, Perplexity and AI Overviews for the same prompt, so track each engine on its own.
6. **ChatGPT cut Reddit citations sharply in August 2026.** Reddit still matters on Google and Grok.
7. **Local: ChatGPT leans on Bing and Yelp, Google on its Business Profile.** In legal, firms in the Maps top 3 were named in AI answers 94% of the time.
8. **Free first-party AI data now exists.** That covers Google Search Console's Generative AI report, Bing's AI Performance report and ChatGPT business profiles.
9. **Generic "GEO rewrites" can backfire.** Diagnose why a specific page isn't cited and fix that gap.
10. **Freshness matters.** Most cited pages were updated in the last year.

---

## 1. Get crawled and included

| Tactic | Status | Evidence | Grade | Date | Source |
|---|---|---|---|---|---|
| Allow `OAI-SearchBot` in robots.txt and your CDN/firewall | ✅ | It's the bot that controls inclusion in ChatGPT search answers. `GPTBot` is training only. `ChatGPT-User` may ignore robots.txt. `OAI-AdsBot` only visits ad landing pages | Official | fetched 2026-12 | [OpenAI bots](https://developers.openai.com/api/docs/bots) |
| Allow `Claude-SearchBot` and `Claude-User` | ✅ | Anthropic says blocking them can reduce visibility in Claude's search results. `ClaudeBot` is training only | Official | 2026-11-04 | [Anthropic](https://support.claude.com/en/articles/8896518) |
| Allow `PerplexityBot` and `Perplexity-User`; check "block AI bots" CDN settings | ✅ | Needed to be crawled. Cloudflare reported Perplexity using undeclared crawlers when blocked, which Perplexity disputes | Data | 2025-08-04 | [Cloudflare](https://blog.cloudflare.com/perplexity-is-using-stealth-undeclared-crawlers-to-evade-website-no-crawl-directives/) |
| Keep Search Console's Generative AI setting on "Included" | ✅ | A setting can remove a site from AI Overviews, AI Mode and Discover AI. `Google-Extended` only controls training, not AI Overview inclusion | Official | 2026-06-03 | [Google](https://support.google.com/webmasters/answer/16908024) |
| Sitemaps with accurate `lastmod` | ✅ | Bing says sitemaps and real lastmod dates still matter for AI search | Official | 2025-07 | [Bing](https://blogs.bing.com/webmaster/July-2025/Keeping-Content-Discoverable-with-Sitemaps-in-AI-Powered-Search) |
| IndexNow | ✅ | Recommended by Microsoft for freshness in Copilot and Bing AI | Official | 2026-02-10 | [Bing](https://blogs.bing.com/webmaster/February-2026/Introducing-AI-Performance-in-Bing-Webmaster-Tools-Public-Preview) |

## 2. Rank, then get picked

| Tactic | Status | Evidence | Grade | Date | Sample | Source |
|---|---|---|---|---|---|---|
| Rank in classic search | ✅ | About 76% of AI Overview citations rank in the top 10, 86% in the top 100 | Data\* (Ahrefs) | updated 2026-07 | 1.9M citations, 1M AIOs | [Ahrefs](https://ahrefs.com/blog/search-rankings-ai-citations/) |
| Rank in classic search (ChatGPT) | ✅ | About 88% of ChatGPT citations come from search-index results. A page has to rank to enter the candidate pool | Data\* (Ahrefs) | 2026-04-15 | ~1.4M prompts | [Ahrefs](https://ahrefs.com/blog/why-chatgpt-cites-pages/) |
| Titles that match the buyer's sub-questions | ✅ | Title match to ChatGPT's internal fan-out questions was the strongest relevance signal | Data\* (Ahrefs) | 2026-04-15 | ~1.4M prompts | [Ahrefs](https://ahrefs.com/blog/why-chatgpt-cites-pages/) |
| Page wording that matches the prompts you want to win | ✅ | Prompt-to-page wording overlap was the strongest page-level predictor of citations (about +30% per standard deviation), well behind domain strength. FAQ and TLDR blocks had small effects. Correlation only, and it weakened out of sample | Data\* (Discovered Labs) | 2026-09 | ~2.1M citations, 10,042 pages, B2B SaaS | [arXiv](https://arxiv.org/abs/2609.35077) |
| Readable, natural-language URLs | ✅ | Descriptive slugs were cited more (about 90% vs 81%). Don't change old slugs without redirects | Data\* (Ahrefs) | 2026-04-15 | ~1.4M prompts | same |
| Unique, non-commodity content | ✅ | Google's guide favors original value. Practitioners say the Nov 2026 core update rewarded original data | Official + Practitioner | 2026-12-02 | n/a | [Google guide](https://developers.google.com/search/docs/fundamentals/ai-optimization-guide) |
| Keep pages fresh with a visible updated date | ✅ | 75% of cited pages had been updated in the past year, but only 42% were published that recently. Gemini is most freshness-hungry (78%), then ChatGPT (73%), then Perplexity (65%) | Data\* (Seer) | 2026-07-24 | 47,097 citations, 4 brands | [Seer](https://www.seerinteractive.com/insights/study-content-recencys-impact-on-ai-visibility-in-2026) |
| Diagnose per page and fix the specific gap | ✅ | Targeted fixes lifted citations 15 to 40% while changing about 5% of content. Generic optimization hurt some long-tail pages | Data (academic) | 2026 | controlled benchmark | [AgentGEO, arXiv](https://arxiv.org/abs/2603.09296) |
| Generic "GEO rewrite" tactics (add stats, quotes, fluency) | 👀 | Lifted visibility up to 40% on a benchmark (2024), but in a realistic retrieve-rerank-generate pipeline most tactics proved impractical and often hurt | Data (academic) | 2024 / 2026 | benchmarks | [Princeton GEO](https://arxiv.org/abs/2311.09735) · [SAGEO Arena](https://arxiv.org/abs/2602.12187) |
| Put answers in the page's HTML, not in pop-ups that load on click | 👀 | Moving hidden features into the page HTML, copy unchanged, took one page from cited in 13% to 72% of Perplexity answers and 14% to 44% of ChatGPT answers in 13 days. An unchanged sister page moved 2.0% to 4.7% and 1.0% to 4.3%. AI Overviews never cited it. One client, one page, short window | Data\* (Seer) | 2026-12-21 | 35 prompts, 1 page plus control | [Seer](https://www.seerinteractive.com/insights/hidden-content-ai-citations) |
| Clear headings, tables, FAQs, evidence-backed claims | ✅ | Microsoft's official guidance for Copilot and Bing AI visibility | Official | 2026-02 / 2026-06 | n/a | [Bing](https://blogs.bing.com/search/June-2026/New-AI-Visibility-Insights-in-Bing-Webmaster-Tools-Intents-Topics-Citation-Share-Compare) |
| Current year in titles of "best X" pages | 👀 | Claude's query fan-outs often include the current year | Practitioner | undated | not published | [Search Engine Land](https://searchengineland.com/claude-visibility-brave-search-rankings-480053) |
| Self-promotional "best X" lists ranking yourself #1 | 📉 | Sites with hundreds of these lost 29 to 49% of visibility in Google and AI Overviews. In AI Overviews for 64 "best software" searches, self-promoting vendor lists fell from 37% of linked pages (June) to 2% (December 2026); vendor product and home pages rose from 12% to 45%. Perplexity still cites them | Practitioner + Data (64 queries, one vertical) | 2026-02-03 / 2026-12-16 | case studies / 64 queries | [Lily Ray](https://lilyraynyc.substack.com/p/is-google-finally-cracking-down-on) · [SEJ](https://www.searchenginejournal.com/google-ai-overviews-linked-product-pages-ahead-of-lists-in-64-searches/601815/) |

## 3. Off-site: mentions, video, communities

| Tactic | Status | Evidence | Grade | Date | Sample | Source |
|---|---|---|---|---|---|---|
| Branded mentions on third-party sites | ✅ | Correlation with AI visibility about 0.66 to 0.71. Domain Rating about 0.27 to 0.33, and backlinks very weak. This is correlation, not proof of cause | Data\* (Ahrefs) | updated 2026-08-12 | 75K brands | [Ahrefs](https://ahrefs.com/blog/ai-brand-visibility-correlations/) |
| YouTube mentions | ✅ | Strongest correlate in the same study (about 0.74). Note that ChatGPT rarely cites YouTube URLs directly | Data\* (Ahrefs) | 2026-08-12 | 75K brands | same |
| Small YouTube videos can get cited by Google AI | 👀 | YouTube appeared in 37.2% of AI Overviews and 27.4% of AI Mode answers with sources; nearly 70% of cited long videos had under 10,000 views | Practitioner (vendor, sample size not disclosed) | 2026-12-14 | not disclosed | [Profound via SEL](https://searchengineland.com/youtube-videos-cited-google-ai-views-report-504290) |
| Reddit, for ChatGPT | 📉 | ChatGPT Reddit citations fell about 81 to 86% around Aug 14, 2026. Smaller drops in AI Overviews (−11%) and AI Mode (−31%). The cause isn't confirmed | Data\* (two vendors, one without a published sample) | 2026-08-20 | provisional | [Axios](https://axios.com/2026/08/20/chatgpt-reddit-citations-geo-strategy) · [Inc.](https://www.inc.com/victoria-salves/chatgpt-suddenly-cut-reddit-citations-by-81-percent-new-report-found/91394126) |
| Reddit, YouTube and Facebook, for Grok | ✅ | Reddit 16.3%, YouTube 15.1% and Facebook 13.9% of mentions. Small US audience | Data\* (Ahrefs) | 2026-06 | 1.9M US queries | [Ahrefs](https://ahrefs.com/blog/most-cited-domains-grok/) |
| Public posts and Reels, for Facebook's AI search | 👀 | Facebook's AI answers draw from public posts, Groups, Reels and Marketplace (US) | Official (press-reported) | 2026-06-15 | n/a | [The Next Web](https://thenextweb.com/news/meta-facebook-ai-mode-search-public-posts-groups-reels) |
| Earned press | 👀 | About 11% of citations in a small legal sample | Data\* | 2026-06-16 | 236 citations | [Taqtics](https://taqtics.com/studies/legal-citations/) |

## 4. Local businesses

| Tactic | Status | Evidence | Grade | Date | Sample | Source |
|---|---|---|---|---|---|---|
| Google Business Profile complete and active | ✅ | Google's guide tells local businesses to rely on GBP. GBP was 28.6% of local AI citations across ChatGPT, AI Mode and AIO | Official + Data\* (BrightLocal) | 2026-12 / 2026-09 | ~1.97M citations | [Google](https://developers.google.com/search/docs/fundamentals/ai-optimization-guide) · [BrightLocal](https://www.brightlocal.com/research/local-ai-visibility-study/) |
| Bing Places and Yelp (for ChatGPT) | ✅ | ChatGPT barely uses GBP and leans on Yelp and Bing. Yelp was 9.5% of local citations overall | Data\* (BrightLocal) | 2026-09-16 | ~200K searches | [BrightLocal](https://www.brightlocal.com/research/local-ai-visibility-study/) |
| Your own site | ✅ | Business websites were the largest cited source (42%) in local AI answers | Data\* (BrightLocal) | 2026-09-16 | ~1.97M citations | same |
| Claim your ChatGPT business profile | 👀 | Claimable listing with a mentions and clicks dashboard (beta, launched Nov 10). Verify by business phone, business email or website domain, then a Persona identity check. OpenAI says it doesn't guarantee placement. Eligibility still varies by business type and location | Official | 2026-11-10, verification options reported 2026-12-11 | n/a | [OpenAI](https://openai.com/index/introducing-businesses-chatgpt/) · [OpenAI help](https://help.openai.com/en/articles/20001635-setting-up-your-business-on-chatgpt) · [SER](https://www.seroundtable.com/chatgpt-business-hub-open-to-more-businesses-and-adds-verification-methods-42741.html) |
| Be ready for calls from Gemini | 👀 | Google's free Gemini agent can phone US local businesses for the user. No published data yet on volume or which categories get called | Official | 2026-12-14 | n/a | [Gemini release notes](https://gemini.google/release-notes/) |
| AI Mode and AIO pick the same businesses | ❌ | They named the same businesses only 29% of the time | Data\* (BrightLocal) | 2026-09-16 | ~200K searches | same |

## 5. Law firms (legal-specific data)

| Finding | Evidence | Grade | Date | Sample | Source |
|---|---|---|---|---|---|
| Maps top 3 ≈ named in AI answers | Firms in the Maps top 3 were named 94% of the time. Firm websites were the most-cited source on every engine (about 46% on ChatGPT, up to about 78% on Gemini and AIO) | Data\* (legal marketing firm) | 2026-10-17 | ~17.4K answers, 111K citations, 100 cities, personal injury | [OptimizeMyFirm](https://optimizemyfirm.com/research/ai-study/) |
| Directories that matter depend on the engine | Google AI: Super Lawyers (~25%), Justia (~20%), Avvo ~2%. ChatGPT: Avvo (~60%), Super Lawyers (~43%). Perplexity: Super Lawyers (~58%), Avvo (~44%). Claude cites directories least (~5%) | Data\* (agency) | 2026-10-05 | 1,280 answers, 10 practice areas | [WeDoWeb](https://www.wedoweb.com/blog/legal-directories-with-most-ai-search-visibility/) |
| ChatGPT leans on Avvo and Expertise.com | Avvo was in 36% and Expertise.com in 32% of ChatGPT legal answers. Avvo was nearly absent in Google AI (1 to 2%) | Data\* | 2026-10-17 | ~17.4K answers | [OptimizeMyFirm](https://optimizemyfirm.com/research/ai-study/) |
| AI Overviews are rare on "hire a lawyer" searches | AIO triggered on about 20% of transactional legal queries. AIOs show on ~95% of comparison queries but ~5% of transactional ones across industries | Practitioner (FindLaw, opaque method) + Data (Seer) | 2026-03-02 / 2026-04-24 | 300+ queries / 5.47M queries | [FindLaw](https://www.findlaw.com/lawyer-marketing/white-papers/website-visibility-in-google-ai-search-major-ai-tools-for-legal-services-queries/) · [Seer](https://seerinteractive.com/insights/aio-impact-on-google-ctr-2026-update) |
| ChatGPT ads allow US legal services | Licensed legal services, including immigration, are allowed with licensure proof. No issue or enforcement messaging, and no ads in "urgent legal jeopardy" chats. Since v1.8, ad URLs and landing pages may not link to Instagram | Official | policy v1.5 2026-08, v1.7 2026-11, v1.8 2026-12-09 | n/a | [OpenAI ad policies](https://openai.com/policies/ad-policies/) |
| Immigration law: first data | For "best immigration lawyer in {city}", 74% of Perplexity citations were directories or rankings (Best Lawyers, Justia, Avvo, Super Lawyers led). For specific needs (affordable, deportation defense, Spanish-speaking), 64% were firm websites. ChatGPT and Perplexity named 1 firm in common across 5 same-city comparisons. Google's AI Overview showed Business Profile cards. Awards were the top reason AI gave. ChatGPT sent deportation-defense askers to nonprofits | Data (Rocket Launch Media, single run, 25 answers, 225 citations, small ChatGPT and Gemini samples) | 2026-12-06 | 10 cities, 4 prompts | [study summary](skills/geo-law-firms/references/immigration-study-2026-12.md) |
| Google AI Mode cites Business Profiles most, but not on legal questions | Business Profiles 52.9% of AI Mode sources, law firm sites 21.4%, directories and ranking lists 12.7%. On legal questions AI Mode cited no Business Profiles, and firm sites took 50% of US citations | Data\* (legal marketing agency, method disclosed) | 2026-12-06 | 1,100 searches, 25 cities, 3,820 cited sources | [Inbound Legal](https://www.inboundlegal.com/legal-ai-search-index/) |
| Perplexity leans on directories for "best lawyer" prompts | A directory was the first source in 77.8% of answers. Directories were at least 51.8% of citations, identifiable firm sites 7.5%, and 36.0% could not be classified. Justia led with 9.7% of citations | Data\* (sells GEO to law firms) | 2026-07-20 | 1,620 answers, 18,900 citations, Perplexity Sonar only | [InterCore](https://intercore.net/research/state-of-ai-search-visibility-for-law-firms-2026) |

## 6. Measure it

| Tool | What it gives you | Grade | Date | Source |
|---|---|---|---|---|
| Google Search Console, Generative AI report | Clicks, CTR, query groups and AI impression share (20% bands) for AI Overviews and AI Mode. No position. Gemini app not included | Official | 2026-12-01 | [Google](https://support.google.com/webmasters/answer/16984139) |
| Bing Webmaster Tools, AI Performance | Citations, cited pages, grounding queries, intents, topics, citation share vs competitors, for Copilot and Bing AI | Official | 2026-02-10 / 2026-06-16 | [Bing](https://blogs.bing.com/search/June-2026/New-AI-Visibility-Insights-in-Bing-Webmaster-Tools-Intents-Topics-Citation-Share-Compare) |
| Search Console API and Google Analytics, AI data | The API's `generativeAi` scope returns clicks, impressions and CTR; Analytics gets a Generative AI report by page, country and device (rollout may be partial). Data starts 2026-05-18. No queries, no position | Official (details press-reported) | 2026-12-09 / 2026-12-10 | [Google](https://developers.google.com/search/blog/2026/12/search-console-api-ai-platforms) · [SER](https://www.seroundtable.com/google-analytics-search-console-generative-ai-metrics-42740.html) |
| ChatGPT business profile dashboard | ChatGPT mentions, website clicks, conversation types (beta, claimed businesses) | Official (press-reported) | 2026-11-10 | [NRN](https://www.nrn.com/restaurant-technology/chatgpt-launches-google-like-profiles-for-businesses) |
| Your own prompt checks | Run buyer prompts per engine weekly (see `skills/geo-visibility-tracker`). Repeat each prompt: sources that recur across runs are the ones more likely to be cited, so one run is a weak signal ([NUS and Xi'an Jiaotong, arXiv](https://arxiv.org/abs/2610.15382), 80 queries). Citations also swing by platform: ChatGPT went from about 9 source links per answer to 4 in the week starting Aug 25, 2026, while brand mentions moved less ([Kevin Indig on HubSpot data, SEL](https://searchengineland.com/ai-citation-churn-504848), Data\*, about 210M prompt runs), so track mentions first and citations second. Engines disagree: only about 2.4% of cited URLs appeared in ChatGPT, Perplexity and AIO for the same prompt | Data | 2026-05-12 | [Search Engine Journal / Kevin Indig](https://www.searchenginejournal.com/the-consensus-gap/574534/) |

**Clicks context:** with an AI Overview present, organic CTR was 2.36% vs 3.82% without (Feb 2026). Brands cited inside the AIO got about twice the CTR of brands that weren't (Data\*, Seer, 5.47M queries, [source](https://seerinteractive.com/insights/aio-impact-on-google-ctr-2026-update)). Ahrefs measured position-1 CTR down about 58% on keywords with an AIO (Data\*, 300K keywords, [source](https://ahrefs.com/blog/ai-overviews-reduce-clicks-update/)). In Search Console's own data, AI features were a median 13.6% of Google clicks across 143 sites (Sept to Nov 2026; AI clicks +1%, traditional clicks −14% vs the prior three months; Data\*, Siege Media, [source](https://searchengineland.com/google-ai-clicks-rise-traditional-search-clicks-fall-study-503770)) and 14.0% of total clicks across 52 sites (Data\*, Walker Sands, [source](https://searchengineland.com/what-new-google-ai-search-click-data-reveals-503744)). Measure leads and citations, not just sessions.

## 7. Myths (don't spend time here)

| Claim | Status | Why | Grade | Source |
|---|---|---|---|---|
| "Add llms.txt to get cited" | ❌ | Google says Search doesn't use it. No correlation with citations across ~300K domains. No other engine documents using it | Official + Data\* (SE Ranking) | [Google guide](https://developers.google.com/search/docs/fundamentals/ai-optimization-guide) · [SEJ](https://www.searchenginejournal.com/llms-txt-shows-no-clear-effect-on-ai-citations-based-on-300k-domains/561542/) |
| "Add schema so AI cites you" | ❌ (as a GEO lever) | Google says AI features need no special schema. A difference-in-differences test of 1,885 pages found no significant citation lift. One academic simulation did see help from structured info. Keep schema for rich results | Official + Data\* (Ahrefs) + Data (academic) | [Google](https://developers.google.com/search/docs/appearance/ai-features) · [Ahrefs](https://ahrefs.com/blog/schema-ai-citations/) · [SAGEO](https://arxiv.org/abs/2602.12187) |
| "Chunk content into 134 to 167 word blocks" | ❌ | Google says no chunking is needed and there's no ideal length. No primary study backs a word count | Official | [Google guide](https://developers.google.com/search/docs/fundamentals/ai-optimization-guide) |
| "Make a page for every query variation or city" | ❌ (risky) | Google calls fan-out gaming ineffective and a spam policy violation. Practitioners say templated page farms lost in the Nov 2026 core update | Official + Practitioner | [Google guide](https://developers.google.com/search/docs/fundamentals/ai-optimization-guide) · [PPC Land](https://ppc.land/look-alike-pages-hit-hardest-in-googles-november-update-consultants-say/) |
| "Blocking GPTBot / Google-Extended hides you from AI answers" | ❌ | Those control training. Search inclusion is `OAI-SearchBot` and Search Console's Generative AI setting | Official | [OpenAI](https://developers.openai.com/api/docs/bots) · [Google](https://support.google.com/webmasters/answer/16908024) |
| "AI-written content gets penalized" | ❌ | Google says AI-written content is fine if it meets spam policies. Mass-produced pages can still be scaled content abuse | Official | [Google guide](https://developers.google.com/search/docs/fundamentals/ai-optimization-guide) |
| "Optimize once for 'AI search'" | ❌ | Engines cite different sources. 35 to 40% of queries shared no cited domain across models | Data (5.5M API responses, vendor) | [Search Atlas](https://searchatlas.com/blog/comparative-analysis-of-llm-citation-behavior/) |

## Per engine, at a glance

| Engine | How it seems to pick sources | Latest change |
|---|---|---|
| **Google AI Overviews / AI Mode** | Mostly classic ranking. GBP for local. Gemini 3.5 Flash runs AI Mode | Official GEO guide (Dec 2), Search Console AI clicks and CTR (Dec 1), "Favorites" replaces Preferred Sources (Dec 1), navigation card for brand searches in AI Mode (Dec 4), December 2026 spam update ran Dec 8 to 9 and is complete ([status](https://status.search.google.com/incidents/heo3hA3QQ3rnMjqxFW5z)); AI data in the Search Console API (Dec 9); December 2026 core update ran Dec 2 to 18, announced only on Dec 16 ([SER](https://www.seroundtable.com/google-december-2026-core-update-done-42784.html)); January 2027 core update preannounced, focus on freshness for longer, complex questions ([SER](https://www.seroundtable.com/google-preannounces-january-2027-core-update-42786.html)); autocomplete suggestions seen in the AI Overview and AI Mode follow-up box from Dec 25 (observed, not announced, [SER](https://www.seroundtable.com/google-ai-overviews-and-ai-mode-autocomplete-42860.html)) |
| **ChatGPT** | OpenAI names relevance, recency and intent, with no weights ([OpenAI help](https://help.openai.com/en/articles/20001763-chatgpt-search-recommendation-ranking-and-personalization), reported Dec 24). Pages that rank, titles matching sub-questions, readable URLs. Bing and Yelp for local. Avvo for legal | Business profiles (Nov 10; more verification options reported Dec 11), ads open to SMBs and US legal (Jun to Nov), sponsored agent chats in ads ("Enable agent chats", docs live late Nov, reported Dec 8, [OpenAI help](https://help.openai.com/en/articles/20001651)), ad policy v1.8 bars Instagram links (Dec 9), about 9 source links per answer down to 4 (week of Aug 25, Data\*), no ads beside sensitive health, legal or financial content (reported Dec 21, [policy](https://openai.com/policies/ad-policies/)), Reddit citations cut (Aug) |
| **Perplexity** | Leans on established directories and third-party lists (Super Lawyers, Avvo, FindLaw, LawInfo, Martindale in legal). `PerplexityBot` for search inclusion; `Perplexity-User` ignores robots.txt for user fetches ([docs](https://docs.perplexity.ai/docs/resources/perplexity-crawlers.md)) | Stopped taking new advertisers (late 2025) |
| **Gemini** | Grounds on Google Search. Most freshness-sensitive (78% of citations updated within a year). Across all topics Reddit (29.9%), Wikipedia and YouTube lead; for local services, business websites lead | Free agent that can call US local businesses (Dec 14). Share of responses with any citation fell from 99% to 76% (Feb to Mar 2026, [Seer](https://www.seerinteractive.com/insights/gemini-citations-decreased-23pp-why-that-matters), Data*) |
| **Claude** | Appears to use Brave's index. ~8% citation overlap with ChatGPT. Cites directories least | Bot documentation (Nov 4) |
| **Copilot / Bing** | Bing index. Microsoft recommends IndexNow, Bing Places, structured headings and FAQs | AI Performance report with citation share (Jun 16). Temporary AI grounding preference for sites with NoArchive/NoCache (Dec 15); new AI Training and AI Grounding controls honored from Feb 1, 2027, NoArchive/NoCache phase-out by Mar 1, 2027 ([SER](https://www.seroundtable.com/bing-webmaster-tools-temporary-ai-preferences-42774.html)) |
| **Grok** | Heavy on Reddit, YouTube, Facebook | n/a |

---

## Go deeper

| Topic | Skill |
|---|---|
| ChatGPT | [`geo-chatgpt`](skills/geo-chatgpt/SKILL.md) |
| Google AI Overviews and AI Mode | [`geo-google-ai`](skills/geo-google-ai/SKILL.md) |
| Gemini app | [`geo-gemini`](skills/geo-gemini/SKILL.md) |
| Perplexity | [`geo-perplexity`](skills/geo-perplexity/SKILL.md) |
| Claude | [`geo-claude`](skills/geo-claude/SKILL.md) |
| Copilot and Bing | [`geo-copilot`](skills/geo-copilot/SKILL.md) |
| Local businesses | [`geo-local`](skills/geo-local/SKILL.md) |
| Law firms | [`geo-law-firms`](skills/geo-law-firms/SKILL.md) |
| Fix a page | [`geo-page-audit`](skills/geo-page-audit/SKILL.md) · [`geo-content-refresh`](skills/geo-content-refresh/SKILL.md) |
| Who wins instead of you | [`geo-competitor-gap`](skills/geo-competitor-gap/SKILL.md) |
| Track it weekly | [`geo-visibility-tracker`](skills/geo-visibility-tracker/SKILL.md) |

---

**How this is maintained:** the `geo-researcher` skill checks official engine sources first, then studies, then practitioners, and grades everything the same way. Moving a tactic between statuses requires Official or Data evidence. Spot something wrong or new? Open an issue with a dated, linkable source.

Maintained by [Rocket Launch Media](https://rocketlaunchmedia.com). MIT licensed: copy it, cite it, improve it.
