# GEO Researcher MCP server

A tiny, read-only MCP server (Streamable HTTP, stateless) in one PHP file. Runs on any shared host with PHP 8.1+ and curl. No database, no API keys, no auth.

## Tools

| Tool | What it does |
|---|---|
| `check_ai_crawlers` | Reads robots.txt and reports, per AI bot (OpenAI, Anthropic, Perplexity, Google, Microsoft, Apple, Meta, Common Crawl), whether it may crawl the page and what blocking it costs |
| `audit_page` | Fetches one page and scores AI search readiness: indexability, snippets, canonical, title/meta, H1, question headings, answer-first opening, depth, lists/tables, specifics, schema, entity, freshness, author, llms.txt (info only) |
| `get_engine_playbook` | Returns the evidence-graded playbook for chatgpt, google-ai, gemini, perplexity, claude, copilot, local, law-firms, and the tool skills |
| `get_evidence` | Searches EVIDENCE.md: is a tactic proven, data-backed, practitioner opinion, or rumor |

All tools are annotated `readOnlyHint: true`. URL fetches block private and reserved IPs, re-check every redirect, cap responses at 2 MB and time out at 12 s.

## Deploy

```sh
./build.sh            # copies skills/*/SKILL.md and EVIDENCE.md into data/
# upload index.php, .htaccess and data/ to e.g. public_html/geo-mcp/
```

Then point `mcp.json` at the URL. Test:

```sh
curl -s -X POST https://YOUR-HOST/geo-mcp/ -H 'content-type: application/json' \
  -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}'
```
