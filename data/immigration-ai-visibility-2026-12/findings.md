# Immigration Law AI Visibility Study: first run

**Question:** when someone asks an AI assistant to recommend an immigration lawyer in their city, who gets named, and which websites does the AI rely on?

Nobody has published this for immigration law. Existing legal AI-visibility studies cover personal injury or mixed practice areas.

## Method

- **Date:** 2026-12-06 (single run, ~10:52-10:55 UTC)
- **Tool:** DataForSEO AI Optimization "LLM Responses" API with web search on, plus one Google SERP pull
- **Engines and models:**
  - ChatGPT: gpt-5.4-mini (2026-03-17), web search on
  - Perplexity: sonar
  - Gemini: gemini-3.8-flash, web search on
  - Google: desktop SERP for "immigration lawyer houston", located in Houston TX
- **Cities (10):** Houston, Los Angeles, Miami, New York, Chicago, Dallas, Atlanta, Phoenix, Newark, Columbus OH
- **Prompts:**
  - P1: best immigration lawyer in {city}
  - P2: affordable immigration attorney in {city} for a green card
  - P3: who should I hire for a deportation defense lawyer in {city}
  - P4: immigration lawyer in {city} that speaks Spanish
- **What actually ran:** 25 answers and 225 citations.

| Engine | Answers | Citations |
|---|---|---|
| Perplexity | 17 (P1 × 10 cities, P2 × 2, P3 × 3, P4 × 2) | 170 |
| ChatGPT | 5 (P1 × 4 cities, P3 × 1) | 30 |
| Gemini | 2 (P1 × 2 cities) | 15 |
| Google AI Overview | 1 | 10 |

- **Cost:** about $0.32 in API fees.
- **Why smaller than the 160-call design:** each ChatGPT response with web search returns about 10K tokens of search results. The run was cut to what could be parsed by hand in one session. Perplexity got full city coverage; ChatGPT and Gemini are a smaller sample.
- **How sources were classified:**
  - **Legal directory or ranking:** Avvo, Justia, Super Lawyers, Best Lawyers / Best Law Firms, Lawyers.com, LawInfo, FindLaw, Martindale, Chambers, AILA lawyer search, state bar sites
  - **"Best of" listicle sites:** Expertise.com, Forbes Advisor, bestinhood, ThreeBestRated, and similar
  - **Paid placements:** URLs that are plainly press releases (EIN Presswire on AP News, a "press-release" page on delawareonline) or marked "news-from-our-partners"
  - **Law firm websites**
  - **Gov / bar / nonprofit**
  - **Google Business Profile**
- **Limits:**
  - One run. AI answers vary from run to run, so treat every number as directional.
  - The ChatGPT and Gemini samples are small: 5 and 2 answers.
  - The API's models are not guaranteed to match what a logged-in consumer sees.
  - Only one Google SERP was pulled.
  - Firm names were matched by hand.

## Headline findings

1. **Directories carry the "best lawyer" question.**
   - For "best immigration lawyer in {city}", 74% of Perplexity's citations were legal directories or rankings (74 of 100). Another 17% were "best of" listicle sites.
   - Only 6% were firm websites.
   - The most-cited domains across all engines were bestlawyers.com (25), justia.com (24), avvo.com (15) and attorneys.superlawyers.com (14).

2. **Ask something specific, and firm websites take over.**
   - For affordable, deportation-defense and Spanish-speaking prompts, 64% of Perplexity's citations were firm websites (45 of 70).
   - In the "Spanish-speaking lawyer in Los Angeles" answer, all 10 citations were firm sites. The first was a page titled "Spanish-speaking immigration lawyer in Los Angeles."
   - In Phoenix, one firm (Alcock & Associates) earned 3 of 10 citations through three separate pages (green card, adjustment of status, immigration), all describing the firm as affordable.

3. **The engines barely agree.**
   - On the same city and prompt, ChatGPT and Perplexity named 1 firm in common across 5 comparisons (Fragomen, in LA). That's 1 overlap out of 20 ChatGPT names and 30 Perplexity names.
   - In Houston, ChatGPT named none of the firms that Perplexity, Gemini or Google's AI Overview named.
   - Perplexity and Gemini overlapped more: 3 of 6-7 names in Houston, 1 in Columbus.

4. **Google's AI Overview is built from Google Business Profiles.**
   - For "immigration lawyer houston", the AI Overview was a list of 5 firm cards, each with its star rating and review count.
   - It cited the firms' homepages and their Google Business Profiles.
   - Two of the five also appeared in Gemini's answer (The Modi Law Firm, Naimeh Salem & Associates). Modi was also in the map 3-pack.

5. **Awards are the most common reason given.**
   - Super Lawyers, Best Lawyers, Chambers and "Lawyer of the Year" were cited as a reason in 15 of 24 AI answers.
   - Reviews and ratings: 10.
   - Spanish or bilingual: 9.
   - Years of experience: 9.
   - Texas or Florida board certification: 6.
   - Price, flat fees or free consults: 5.
   - AILA: 2.

6. **ChatGPT plays it safe on deportation.**
   - Asked who to hire for deportation defense in Houston, ChatGPT named no private firms.
   - It sent the user to nonprofits (Justice for All Immigrants, GHIRP, BakerRipley) and the AILA referral service.
   - Perplexity, for the same question, named 5 private firms.

7. **Paid placements get cited.**
   - Perplexity cited a confirmed press release or sponsored post in 5 of its 17 answers (6 citations).
   - A "Top Business Awards" press release for one Houston firm, hosted on AP News and delawareonline via EIN Presswire, was cited in 3 Houston answers. That firm was named in 2 of them.
   - Perplexity itself warned in one Miami answer that some lists may be promotional.

8. **Each engine has its own sources.**
   - ChatGPT leaned on Chambers, Avvo, the AILA site, state bar and county pages.
   - Perplexity leaned on Best Lawyers and Justia.
   - Gemini cited firm homepages for 10 of 15 citations.
   - ChatGPT's search fan-out queries targeted directories and bars by name, for example `site:texasbar.com`, `site:martindale.com` and `site:floridabar.org board certified`.

## Tables

**Citations by source type** (`citations_by_source_type.csv`)

| Engine | Directories / rankings | Firm websites | Listicles | Gov / bar / nonprofit | Paid placement | Google Business Profile |
|---|---|---|---|---|---|---|
| Perplexity (170) | 53% | 30% | 12% | 1% | 4% | - |
| ChatGPT (30) | 47% | 10% | 17% | 27% | - | - |
| Gemini (15) | 27% | 67% | 7% | - | - | - |
| Google AI Overview (10) | 20% | 40% | - | 10% | - | 30% |

**Perplexity by prompt intent** (`perplexity_by_intent.csv`)

| Prompt type | Directories | Firm websites | Listicles | Paid |
|---|---|---|---|---|
| "best lawyer" (100) | 74% | 6% | 17% | 3% |
| specific need (70) | 23% | 64% | 6% | 4% |

Also in this folder: `top_domains.csv`, `reasons.csv`, `engine_overlap.csv`, `raw.jsonl` (one line per answer).

## What immigration firms should do (only what this data supports)

1. **Get listed and recognized where the AI looks.** Claim and complete Justia, Avvo and Best Lawyers / Super Lawyers profiles. If you're eligible, pursue state board certification. These were the most-cited sources and the most-cited reasons.
2. **Build one page per real need.** Spanish-speaking, deportation defense, affordable or flat-fee green cards: each needs its own city-specific page that answers it plainly. Those pages are what got cited for specific questions.
3. **Treat Google Business Profile as part of AI search.** Google's AI Overview showed GBP cards with rating and review count.
4. **Don't judge AI visibility from one engine.** The engines named almost entirely different firms. Track ChatGPT, Perplexity, Gemini and Google separately.
5. **Be careful with paid "awards" and sponsored lists.** They did get cited by Perplexity here. Whether that lasts, or carries a reputation cost, is unknown.

## Firms and sites relevant to RLM, recorded only

- **Gemini named The Nemecek Firm** (jnimmigration.com) in its "best immigration lawyer in Columbus OH" answer.
- **No other listed RLM client was named** in this sample.
- **ChatGPT cited immigrationlawindex.com** as a Houston deportation-defense directory. It also retrieved the site, without citing it, for the Los Angeles prompt.
