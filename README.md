# GEO Researcher

**Free agent skills that tell you what actually gets a brand cited by ChatGPT, Google AI Overviews, Perplexity, Gemini, Claude and Copilot, and whether that brand is yours.**

Most "GEO" and "AEO" advice is guesswork or a vendor selling a dashboard. This repo does three things instead:

1. **Researches** what changed in AI search, from the engines' own docs first, and grades every claim by evidence.
2. **Audits** your pages against checks that have evidence behind them, and tells you which popular tactics to skip.
3. **Tracks** whether AI engines name you for the questions your buyers ask, engine by engine, week over week.

Every claim links to a dated source.

---

## What changed in AI search lately

From [EVIDENCE.md](EVIDENCE.md), the graded table this repo keeps updated:

- **Google's official guide (Dec 2, 2026) says it doesn't use llms.txt, needs no special schema for AI features, and doesn't need "chunked" content.**
- **For ChatGPT, titles that match the buyer's sub-questions were the strongest citation signal** in a 1.4M-prompt study. Readable URLs helped too.
- **Brand mentions and YouTube mentions correlate with AI visibility far more than backlinks** (75K brands, correlation).
- **ChatGPT's Reddit citations dropped about 80% in August 2026.** Reddit still matters on Google and Grok.
- **Only about 2.4% of cited URLs overlap** between ChatGPT, Perplexity and AI Overviews for the same prompt. One "AI search score" hides more than it shows.
- **Free first-party data now exists:** Search Console's Generative AI report, Bing's AI Performance report, and ChatGPT business profiles.

Full table with sources, sample sizes and publisher conflicts: **[EVIDENCE.md](EVIDENCE.md)**

---

## The skills

| Skill | Use it for | Example ask |
|---|---|---|
| [`geo-researcher`](skills/geo-researcher/SKILL.md) | A weekly brief: what changed, how sure we are, what to do | "Run my GEO brief" · "Is llms.txt still a thing?" |
| [`geo-page-audit`](skills/geo-page-audit/SKILL.md) | A prioritized fix list for a page or site, evidence-graded, with a skip list of myths | "Audit example.com/pricing for AI search" |
| [`geo-visibility-tracker`](skills/geo-visibility-tracker/SKILL.md) | Whether ChatGPT, Perplexity, Gemini, Claude and AI Overviews name you, and who wins instead | "Does ChatGPT recommend us for 'best payroll app for restaurants'?" |

They work on their own and work better together: the tracker shows where you're missing, the audit says what to fix, and the researcher keeps the checks current.

## Install

**Claude Code (or any agent that supports the open skills format)**

```bash
npx skills add irepairanywhere/geo-researcher
```

**Claude.ai and the Claude apps:** download a skill's `.zip` from [Releases](https://github.com/irepairanywhere/geo-researcher/releases) and upload it under Settings > Capabilities > Skills (if your plan and organization allow custom skills).

**Cursor, Codex and other agents:** copy the `skills/` folder into your project and point your agent at it. [AGENTS.md](AGENTS.md) tells the agent where to look.

## Quick start

1. Ask: *"Set up GEO research for my brand."* The skill asks for your brand, niche, competitors and 5 to 10 buyer prompts, then saves them to `geo-config.md`. Need prompt ideas? See [prompt-packs/](prompt-packs/) for law firms, local services, SaaS, ecommerce and agencies.
2. Ask: *"Run my GEO brief."* You get a brief like this:

```
geo-research/
├── GEO Research Hub.md          # your living playbook: tactics, per-engine notes, visibility history
├── briefs/
│   └── 2026-12-06 GEO Brief.md  # what changed (graded) + this week's actions
└── visibility/
    └── visibility-2026-12-06.md # who AI engines named for your prompts
```

3. Run it weekly. If your setup supports scheduled tasks, schedule it. For the visibility check there's also an optional [GitHub Action](.github/workflows/visibility.yml).

Example output: [examples/](examples/)

## What you need

- **Web search** in your agent (for research)
- **Optional:** a [DataForSEO](https://dataforseo.com) account for the visibility check (API or MCP). Without it, the tracker falls back to a browser or web search and says so. The standalone script is [`skills/geo-visibility-tracker/scripts/visibility_check.py`](skills/geo-visibility-tracker/scripts/visibility_check.py).

## FAQ

**Is GEO different from SEO?**
For Google, mostly not: most AI Overview citations come from pages that already rank. The differences show up in ChatGPT, Perplexity and Claude, which lean on different indexes and sources, and in local, where ChatGPT leans on Bing and Yelp more than Google Business Profile.

**Why grade the evidence?**
Because a lot of GEO numbers come from companies selling GEO tools. They're often still useful, so they're kept, but flagged with `Data*` so you can weigh them.

**Will this get me cited?**
Nobody can promise that. It shows you where you stand, what has evidence behind it, and what to try next, then measures whether it worked.

**How current is it?**
Check the "last updated" date at the top of [EVIDENCE.md](EVIDENCE.md). When you run the researcher skill, it searches for anything newer than that date.

**Can I contribute?**
Yes. See [CONTRIBUTING.md](CONTRIBUTING.md). The bar: a dated, linkable source and an honest grade.

## Credits

Built and maintained by [Rocket Launch Media](https://rocketlaunchmedia.com), a marketing agency for law firms. We use these skills on our own site and our clients' sites.

## License

[MIT](LICENSE)
