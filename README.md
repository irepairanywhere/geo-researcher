# GEO Researcher

**A Claude skill that keeps you on top of AI search, every week.**

ChatGPT, Google AI Overviews and AI Mode, Perplexity, Gemini, Claude and Copilot change how they pick sources all the time. Most advice about "GEO" or "AEO" is guesswork or a vendor selling a tool.

This skill turns Claude into a researcher that:

- **Finds what actually changed** across every major AI engine, from official sources first
- **Grades the evidence** (Official, Data, Practitioner, Rumor), so hype never makes it into your playbook
- **Checks if *your* brand gets cited** for the prompts your buyers really type, and who's winning instead
- **Turns it into a short to-do list** for your site, off-site presence and content
- **Keeps a running hub** of which tactics are Working, Watch, Fading or Myth, with dates and sources

No dashboard subscription. No black box. Every claim links to its source.

## Install

```bash
npx skills add irepairanywhere/geo-researcher
```

Or copy `SKILL.md` into your skills folder (for example `~/.claude/skills/geo-researcher/SKILL.md`), or upload it as a skill in Claude.

## Use

Just ask:

- "What changed in AI search this week?"
- "Run my GEO brief"
- "Is llms.txt actually doing anything?"
- "Why does ChatGPT cite my competitor and not me?"

On the first run it asks for your brand, niche, competitors and 5 to 10 buyer prompts, then saves them to `geo-config.md`.

Best used **weekly**. If your setup supports scheduled tasks, have it run every week and write a fresh brief.

## What you get

```
geo-research/
├── GEO Research Hub.md        # living playbook: tactics, per-engine notes, visibility history
└── briefs/
    └── 2026-12-08 GEO Brief.md  # what changed, graded, plus your actions for the week
```

## Works better with

- **Web search** (required for research)
- **An AI visibility or SERP API** such as DataForSEO, for the brand citation check (optional, falls back to browser or web search)

## Built by

[Rocket Launch Media](https://rocketlaunchmedia.com), a marketing agency for law firms, which uses this skill to track AI search for itself and its clients.

PRs welcome: better sources, niche prompt packs, visibility-check scripts.

## License

MIT
