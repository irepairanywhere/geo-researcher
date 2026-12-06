# Immigration Law AI Visibility Study (Dec 2026, pilot)

When someone asks an AI assistant to recommend an immigration lawyer in their city, who gets named, and which websites does the AI rely on? As far as we know, this is the first published data on that question for immigration law.

Full write-up: https://rocketlaunchmedia.com/immigration-lawyer-ai-search-study/
Findings in this folder: [findings.md](findings.md)

## Method

- **Run date:** 2026-12-06, single run (about 10:52-10:55 UTC)
- **Tool:** DataForSEO AI Optimization "LLM Responses" API with web search on, plus one Google SERP pull
- **Engines:** ChatGPT (gpt-5.4-mini), Perplexity (sonar), Gemini (gemini-3.8-flash), Google AI Overview (desktop SERP, Houston TX)
- **Cities (10):** Houston, Los Angeles, Miami, New York, Chicago, Dallas, Atlanta, Phoenix, Newark, Columbus OH
- **Prompts:** best immigration lawyer in {city}; affordable immigration attorney in {city} for a green card; who should I hire for a deportation defense lawyer in {city}; immigration lawyer in {city} that speaks Spanish
- **Sample:** 25 answers, 225 citations (Perplexity 17 answers / 170 citations, ChatGPT 5 / 30, Gemini 2 / 15, Google AI Overview 1 / 10)

## Limits

- One run. AI answers change from run to run, so treat every number as directional.
- The ChatGPT and Gemini samples are small (5 and 2 answers).
- API models may not match what a logged-in consumer sees.
- Only one Google SERP was pulled.
- Firm names and source types were classified by hand.

## Files

| File | What it is |
|---|---|
| `findings.md` | Method, headline findings, tables |
| `citations_by_source_type.csv` | Citation share by source type, per engine and overall |
| `perplexity_by_intent.csv` | Perplexity citations: "best lawyer" vs specific-need prompts |
| `top_domains.csv` | Most-cited domains, per engine and overall |
| `reasons.csv` | Reasons the AI gave for recommending a firm |
| `engine_overlap.csv` | Firm-name overlap between engines on the same city and prompt |
| `raw.jsonl` | One line per answer |

Charts: [`assets/study/`](../../assets/study/)

## License

Data and charts: [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). You can reuse them, including commercially, as long as you credit **Rocket Launch Media** with a link to https://rocketlaunchmedia.com/immigration-lawyer-ai-search-study/.
