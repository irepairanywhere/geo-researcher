/* robots.txt evaluation for AI crawlers (runs in the popup). */
const AI_BOTS = [
  { token: 'OAI-SearchBot', owner: 'OpenAI', purpose: 'ChatGPT search index', search: true },
  { token: 'ChatGPT-User', owner: 'OpenAI', purpose: 'Fetches pages for ChatGPT users and agents', search: true },
  { token: 'GPTBot', owner: 'OpenAI', purpose: 'Training only', search: false },
  { token: 'Claude-SearchBot', owner: 'Anthropic', purpose: 'Claude search index', search: true },
  { token: 'Claude-User', owner: 'Anthropic', purpose: 'Fetches pages for Claude users', search: true },
  { token: 'ClaudeBot', owner: 'Anthropic', purpose: 'Training only', search: false },
  { token: 'PerplexityBot', owner: 'Perplexity', purpose: 'Perplexity search index', search: true },
  { token: 'Perplexity-User', owner: 'Perplexity', purpose: 'Fetches pages for Perplexity users', search: true },
  { token: 'Googlebot', owner: 'Google', purpose: 'Search, AI Overviews, AI Mode', search: true },
  { token: 'Google-Extended', owner: 'Google', purpose: 'Gemini training and grounding opt-out', search: false },
  { token: 'Bingbot', owner: 'Microsoft', purpose: 'Bing, Copilot, much of ChatGPT search', search: true },
  { token: 'Applebot-Extended', owner: 'Apple', purpose: 'Apple Intelligence training opt-out', search: false },
  { token: 'CCBot', owner: 'Common Crawl', purpose: 'Open crawl used for training', search: false },
  { token: 'meta-externalagent', owner: 'Meta', purpose: 'Meta AI training and retrieval', search: false },
];

function parseRobots(txt) {
  const groups = []; let cur = null; let lastAgent = false;
  for (let line of String(txt || '').split(/\r\n|\r|\n/)) {
    line = line.replace(/#.*$/, '').trim();
    const i = line.indexOf(':');
    if (!line || i < 0) continue;
    const k = line.slice(0, i).trim().toLowerCase(); const v = line.slice(i + 1).trim();
    if (k === 'user-agent') {
      if (!lastAgent || !cur) { cur = { agents: [], rules: [] }; groups.push(cur); }
      cur.agents.push(v.toLowerCase()); lastAgent = true;
    } else if ((k === 'allow' || k === 'disallow') && cur) { cur.rules.push([k, v]); lastAgent = false; }
    else lastAgent = false;
  }
  return groups;
}

function robotsMatch(pattern, path) {
  const anchored = pattern.endsWith('$');
  const p = anchored ? pattern.slice(0, -1) : pattern;
  const re = new RegExp('^' + p.replace(/[.+?^${}()|[\]\\]/g, '\\$&').replace(/\*/g, '.*') + (anchored ? '$' : ''));
  return re.test(path);
}

function robotsDecision(groups, bot, path) {
  const b = bot.toLowerCase();
  let matched = groups.filter((g) => g.agents.some((a) => a && a !== '*' && b.includes(a)));
  const named = matched.length > 0;
  if (!named) matched = groups.filter((g) => g.agents.includes('*'));
  let best = null; let bestLen = -1;
  for (const g of matched) for (const [type, pat] of g.rules) {
    if (type === 'disallow' && pat === '') continue;
    if (robotsMatch(pat, path) && (pat.length > bestLen || (pat.length === bestLen && type === 'allow'))) { best = [type, pat]; bestLen = pat.length; }
  }
  return { allowed: !best || best[0] === 'allow', rule: best ? `${best[0] === 'allow' ? 'Allow' : 'Disallow'}: ${best[1]}` : 'no matching rule', named };
}
