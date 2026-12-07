/* global geoAuditPage, geoFetchSameOrigin, geoCaptureSources, AI_BOTS, parseRobots, robotsDecision */
const $ = (id) => document.getElementById(id);
let tab = null;

const el = (tag, attrs = {}, ...kids) => {
  const n = document.createElement(tag);
  for (const [k, v] of Object.entries(attrs)) { if (k === 'class') n.className = v; else n.setAttribute(k, v); }
  kids.flat().forEach((k) => n.append(k instanceof Node ? k : document.createTextNode(String(k))));
  return n;
};

function showTab(name) {
  document.querySelectorAll('nav [role="tab"]').forEach((x) => x.setAttribute('aria-selected', String(x.dataset.tab === name)));
  document.querySelectorAll('[role="tabpanel"]').forEach((p) => { p.hidden = p.id !== 'tab-' + name; });
}
document.querySelectorAll('nav [role="tab"]').forEach((b) => b.addEventListener('click', () => showTab(b.dataset.tab)));

const ENGINE_HOSTS = /(^|\.)(chatgpt\.com|chat\.openai\.com|perplexity\.ai|gemini\.google\.com|copilot\.microsoft\.com|claude\.ai)$/;
const isEnginePage = (u) => { try { const x = new URL(u); return ENGINE_HOSTS.test(x.hostname) || (/(^|\.)google\.[a-z.]+$/.test(x.hostname) && x.pathname === '/search') || (/bing\.com$/.test(x.hostname) && x.pathname === '/search'); } catch (e) { return false; } };
const splitDomains = (s) => String(s || '').split(/[\s,]+/).map((d) => d.trim().toLowerCase().replace(/^https?:\/\//, '').replace(/^www\./, '').replace(/\/.*$/, '')).filter(Boolean);
const matches = (domain, list) => list.find((d) => domain === d || domain.endsWith('.' + d));
let settings = { myDomains: [], competitors: [] };
let lastReport = '';

const DIRECTORIES = ['avvo.com', 'justia.com', 'superlawyers.com', 'findlaw.com', 'martindale.com', 'lawinfo.com', 'nolo.com', 'lawyers.com', 'expertise.com', 'yelp.com', 'bbb.org', 'lawyer.com', 'attorneys.com'];
function legalChecks(f) {
  const hay = f.outHosts.concat(f.sameAs.map((s) => s.replace(/^https?:\/\/(www\.)?/, '')));
  const dirs = DIRECTORIES.filter((d) => hay.some((h) => h === d || h.startsWith(d + '/') || h.includes('.' + d)));
  const gbp = hay.some((h) => /^(google\.[a-z.]+\/maps|maps\.google|g\.page|maps\.app\.goo\.gl|business\.google|g\.co\/kgs)/.test(h));
  const legalSchema = f.schemaTypes.some((t) => /^(legalservice|attorney)$/i.test(t));
  const c = [];
  const add = (label, ok, detail, weight, fix) => c.push({ label, status: ok ? 'pass' : 'warn', detail, weight, fix });
  add('Legal directory profiles linked', dirs.length >= 2, dirs.length ? dirs.join(', ') : 'None linked', 5, 'Link (and add to schema sameAs) your Avvo, Justia, Super Lawyers, FindLaw and Martindale profiles. Each AI engine leans on different directories.');
  add('Google Business Profile linked', gbp, gbp ? 'Maps / GBP link found' : 'No Maps or GBP link', 4, 'Link your Google Business Profile. Firms in the Maps top 3 get named far more often in AI answers.');
  add('LegalService or Attorney schema', legalSchema, legalSchema ? 'Present' : 'Missing', 4, 'Add LegalService (firm) and Attorney or Person (lawyer) schema with name, address, phone, areaServed and sameAs.');
  add('Bar admission shown', f.legal.barAdmission, f.legal.barAdmission ? 'Found' : 'Not found', 3, 'State where each lawyer is licensed. It is a trust signal AI answers repeat.');
  add('FAQ section', f.faq, f.faq ? 'Found' : 'Not found', 3, 'Add an FAQ answering the exact questions clients ask (cost, timeline, eligibility).');
  add('Click-to-call phone', f.phone, f.phone ? 'tel: link found' : 'No tel: link', 2, 'Make the phone number a tel: link.');
  add('Consultation call to action', f.legal.consultation, f.legal.consultation ? 'Found' : 'Not found', 2, 'Offer a clear consultation CTA near the top.');
  return c;
}

async function loadSettings() {
  const { geoSettings } = await chrome.storage.local.get('geoSettings');
  settings = { myDomains: [], competitors: [], ...(geoSettings || {}) };
  $('my-domains').value = settings.myDomains.join(', ');
  $('competitors').value = settings.competitors.join(', ');
}
$('open-settings').addEventListener('click', () => showTab('settings'));
$('save-settings').addEventListener('click', async () => {
  settings = { myDomains: splitDomains($('my-domains').value), competitors: splitDomains($('competitors').value) };
  await chrome.storage.local.set({ geoSettings: settings });
  $('settings-status').textContent = 'Saved.';
  renderSov();
});

async function run(func, args = []) {
  const [res] = await chrome.scripting.executeScript({ target: { tabId: tab.id }, func, args });
  return res && res.result;
}

function scoreChecks(f, files) {
  const c = [];
  const add = (label, status, detail, weight, fix = '') => c.push({ label, status, detail, weight, fix });
  add('Indexable', /noindex/.test(f.robotsMeta) ? 'fail' : 'pass', /noindex/.test(f.robotsMeta) ? 'noindex in meta robots' : 'No noindex', 15, 'Remove noindex. AI search only cites pages in its index.');
  add('Snippets allowed', /nosnippet|max-snippet:0/.test(f.robotsMeta) ? 'fail' : 'pass', /nosnippet/.test(f.robotsMeta) ? 'nosnippet set' : 'No snippet limits', 8, 'Remove nosnippet so Google can quote the page in AI Overviews.');
  const canonOk = f.canonical && f.canonical.replace(/\/$/, '') === f.url.split('#')[0].replace(/\/$/, '');
  add('Canonical tag', !f.canonical ? 'warn' : canonOk ? 'pass' : 'warn', f.canonical || 'Missing', 5, 'Use a self-referencing canonical on pages you want cited.');
  const tl = f.title.length;
  add('Title tag', !tl ? 'fail' : tl < 25 || tl > 70 ? 'warn' : 'pass', f.title ? `"${f.title}" (${tl} chars)` : 'Missing', 8, 'Write a 30 to 65 character title in the words buyers search with.');
  add('Meta description', f.description ? 'pass' : 'warn', f.description ? `${f.description.length} chars` : 'Missing', 3, 'Add a one-sentence summary that answers the main question.');
  add('One clear H1', f.h1s.length === 1 ? 'pass' : 'warn', `${f.h1s.length} H1`, 4, 'Use exactly one H1 that names the topic.');
  add('Section headings', f.subheads.length >= 2 ? 'pass' : 'warn', `${f.subheads.length} H2/H3`, 6, 'Break the page into sections with clear H2s, one question each.');
  const q = f.subheads.filter((h) => /\?$|^(how|what|why|when|where|who|which|can|do|does|is|are|should|will)\b/i.test(h)).length;
  add('Headings match buyer questions', q >= 2 ? 'pass' : 'warn', `${q} question-style headings`, 5, 'Phrase some H2s as the questions buyers ask; AI engines split prompts into sub-questions.');
  add('Enough visible text', f.words >= 300 ? 'pass' : f.words >= 120 ? 'warn' : 'fail', `${f.words} words`, 8, 'Add specific, substantive text.');
  const fpw = f.firstP ? f.firstP.split(/\s+/).length : 0;
  const af = f.firstP && fpw <= 80 && /\b(is|are|costs?|means|takes|requires|can|should|will|\d)\b/i.test(f.firstP);
  add('Answer-first opening', af ? 'pass' : 'warn', f.firstP ? `"${f.firstP.slice(0, 120)}${f.firstP.length > 120 ? '…' : ''}"` : 'No opening paragraph', 7, 'Open with a 1 to 3 sentence direct answer before any story or pitch.');
  add('Lists or tables', f.lists + f.tables > 0 ? 'pass' : 'warn', `${f.lists} lists, ${f.tables} tables`, 4, 'Add a list of steps or a comparison table that answers can quote.');
  add('Concrete facts and numbers', f.figures >= 3 ? 'pass' : 'warn', `${f.figures} figures`, 5, 'Add prices, timelines, counts and outcomes. Specifics get cited.');
  add('Structured data', f.schemaTypes.length ? 'pass' : 'warn', f.schemaTypes.length ? f.schemaTypes.slice(0, 8).join(', ') : 'No JSON-LD', 4, 'Add Organization / LocalBusiness and Article schema that matches the page.');
  const ent = f.schemaTypes.some((t) => /^(organization|localbusiness|legalservice|attorney|person|professionalservice|corporation)$/i.test(t));
  add('Who is behind it', ent ? 'pass' : 'warn', ent ? 'Entity marked up' : 'No Organization or Person entity', 4, 'Mark up the business or author (name, address, phone, sameAs).');
  const ts = Date.parse(f.date);
  const days = Number.isNaN(ts) ? null : Math.floor((Date.now() - ts) / 864e5);
  add('Visible update date', days === null ? 'warn' : days <= 365 ? 'pass' : 'warn', days === null ? 'No date found' : `Updated ${new Date(ts).toISOString().slice(0, 10)} (${days} days ago)`, 5, 'Show a real "last updated" date and genuinely refresh old pages.');
  add('Author or expert shown', f.author ? 'pass' : 'warn', f.author || 'No author found', 3, 'Show who wrote or reviewed it and their credentials.');
  const llms = files['/llms.txt'];
  add('llms.txt (optional)', 'info', llms && llms.status === 200 && llms.text ? 'Present' : 'Not found', 0, '');
  return c;
}

async function audit() {
  $('audit-status').textContent = 'Reading the page…';
  try {
    await run(() => new Promise((res) => {
      if (document.readyState === 'complete') return res(true);
      window.addEventListener('load', () => res(true), { once: true });
      setTimeout(() => res(false), 5000);
    }));
    const facts = await run(geoAuditPage);
    if (/please wait|just a moment|checking your browser|attention required|verify you are human|security check/i.test(facts.title) && facts.words < 80) {
      $('audit-status').textContent = 'This is a bot-check screen, not the real page. Let it finish, then reopen the extension.';
      return;
    }
    const files = await run(geoFetchSameOrigin, [['/robots.txt', '/llms.txt']]);
    const checks = scoreChecks(facts, files || {});
    const legal = facts.legal && facts.legal.signal ? legalChecks(facts) : [];
    checks.push(...legal);
    $('legal').replaceChildren(...legal.map((c) => el('li', {}, el('span', { class: 'dot ' + c.status }), el('span', {}, el('b', {}, c.label + ': '), c.detail))));
    $('legal-wrap').hidden = !legal.length;
    let tot = 0; let got = 0;
    checks.forEach((c) => { if (c.weight) { tot += c.weight; got += c.status === 'pass' ? c.weight : c.status === 'warn' ? c.weight / 2 : 0; } });
    const score = Math.round((got / tot) * 100);
    $('score').textContent = score;
    $('score-label').textContent = score >= 85 ? 'Strong. Now earn mentions on the sites AI trusts.' : score >= 65 ? 'Decent. Fix the items below.' : 'Weak. Start with the fixes below.';
    $('score-wrap').hidden = false;
    try {
      await chrome.action.setBadgeText({ tabId: tab.id, text: String(score) });
      await chrome.action.setBadgeBackgroundColor({ tabId: tab.id, color: score >= 85 ? '#1f9d63' : score >= 65 ? '#c98a12' : '#d64545' });
    } catch (e) { /* badge is optional */ }
    const fixes = checks.filter((c) => (c.status === 'fail' || c.status === 'warn') && c.fix)
      .sort((a, b) => (b.status === 'fail') - (a.status === 'fail') || b.weight - a.weight).slice(0, 6);
    $('fixes').replaceChildren(...fixes.map((f) => el('li', {}, el('b', {}, f.label), f.fix)));
    $('fix-title').hidden = !fixes.length;
    $('checks').replaceChildren(...checks.map((c) => el('li', {}, el('span', { class: 'dot ' + c.status }), el('span', {}, el('b', {}, c.label + ': '), c.detail))));
    $('all-wrap').hidden = false;
    lastReport = [
      `# AI search readiness: ${score}/100`, '', `Page: ${facts.url}`, `Checked: ${new Date().toISOString().slice(0, 10)} with GEO Researcher`, '',
      '## Fix first', ...fixes.map((x, i) => `${i + 1}. **${x.label}**: ${x.fix}`), '',
      '## All checks', ...checks.map((x) => `- ${x.status === 'pass' ? 'PASS' : x.status === 'fail' ? 'FAIL' : x.status === 'warn' ? 'WARN' : 'INFO'} ${x.label}: ${x.detail}`),
    ].join('\n');
    $('audit-status').textContent = 'Checks the rendered page. Ranking in normal search and mentions on other sites still decide most AI citations.';
    renderBots(facts, files || {});
  } catch (e) {
    $('audit-status').textContent = 'This page cannot be read (browser pages, the Web Store and PDFs are off limits). Try a normal website.';
  }
}

function renderBots(facts, files) {
  const r = files['/robots.txt'] || { status: 0, text: '' };
  const path = new URL(facts.url).pathname || '/';
  const groups = r.status >= 500 ? [{ agents: ['*'], rules: [['disallow', '/']] }] : parseRobots(r.text);
  const rows = AI_BOTS.map((b) => ({ ...b, ...robotsDecision(groups, b.token, path) }));
  const blocked = rows.filter((x) => !x.allowed && x.search).map((x) => x.token);
  $('bots-verdict').textContent = r.status >= 400 && r.status < 500
    ? 'No robots.txt, so every bot is allowed.'
    : blocked.length ? `Visibility risk: ${blocked.join(', ')} blocked. Those engines cannot cite this page.`
      : 'All AI search bots can reach this page. Training-only bots can be blocked without losing AI search visibility.';
  $('bots').replaceChildren(...rows.map((x) => el('li', {},
    el('span', { class: 'dot ' + (x.allowed ? 'pass' : x.search ? 'fail' : 'warn') }),
    el('span', {}, el('b', {}, `${x.allowed ? 'Allowed' : 'Blocked'} ${x.token}`), ` (${x.owner}): ${x.purpose}. ${x.rule}`))));
}

async function capture(auto = false) {
  $('capture-status').textContent = 'Reading the answer…';
  try {
    const res = await run(geoCaptureSources);
    if (!res.sources.length) {
      $('capture-status').textContent = auto ? `No cited sources visible yet on this ${res.engine} page. When the answer shows its sources, click Capture.` : `No outside sources found on this ${res.engine} page. Open an answer that shows its sources, then try again.`;
      return;
    }
    const byDomain = {};
    res.sources.forEach((s) => { byDomain[s.domain] = (byDomain[s.domain] || 0) + 1; });
    $('capture-status').textContent = `${res.engine}: ${res.sources.length} links from ${Object.keys(byDomain).length} sites. Saved.`;
    $('sources').replaceChildren(...Object.entries(byDomain).sort((a, b) => b[1] - a[1]).map(([d, n]) => {
      const mine = matches(d, settings.myDomains); const comp = matches(d, settings.competitors);
      return el('li', { class: mine ? 'mine' : comp ? 'comp' : '' }, el('span', { class: 'dom' }, d), ` ×${n}`, mine ? el('span', { class: 'tag' }, 'you') : comp ? el('span', { class: 'tag' }, 'competitor') : '');
    }));
    const mineHit = Object.keys(byDomain).filter((d) => matches(d, settings.myDomains));
    $('you-cited').hidden = !settings.myDomains.length;
    $('you-cited').textContent = mineHit.length ? `You are cited in this answer (${mineHit.join(', ')}).` : 'You are not cited in this answer. The sites above are who you need to show up on or beat.';
    const { captures = [] } = await chrome.storage.local.get('captures');
    const last = captures[0];
    if (!(last && last.page === res.page && last.sources.length === res.sources.length)) {
      captures.unshift({ at: new Date().toISOString(), ...res });
      await chrome.storage.local.set({ captures: captures.slice(0, 500) });
    }
    const { prompts = [] } = await chrome.storage.local.get('prompts');
    const norm = (t) => String(t || '').toLowerCase().replace(/\s+/g, ' ').trim();
    const p = prompts.find((x) => res.prompt && norm(res.prompt).includes(norm(x.text)));
    if (p) { p.last = new Date().toISOString(); p.lastCited = mineHit.length > 0; await chrome.storage.local.set({ prompts }); renderPrompts(); }
    showHistory(); renderSov();
  } catch (e) {
    $('capture-status').textContent = 'This page cannot be read.';
  }
}

async function renderSov() {
  const { captures = [] } = await chrome.storage.local.get('captures');
  $('source-actions').hidden = !captures.length;
  $('sov-title').hidden = captures.length < 2;
  if (captures.length < 2) { $('sov').replaceChildren(); return; }
  const count = {};
  captures.forEach((c) => new Set(c.sources.map((s) => s.domain)).forEach((d) => { count[d] = (count[d] || 0) + 1; }));
  const rows = Object.entries(count).sort((a, b) => b[1] - a[1]);
  const top = rows.slice(0, 10);
  settings.myDomains.concat(settings.competitors).forEach((d) => { const r = rows.find(([x]) => matches(x, [d])); if (r && !top.includes(r)) top.push(r); });
  $('sov').replaceChildren(...top.map(([d, n]) => {
    const pct = Math.round((n / captures.length) * 100);
    const mine = matches(d, settings.myDomains); const comp = matches(d, settings.competitors);
    return el('li', { class: mine ? 'mine' : comp ? 'comp' : '' }, el('span', { class: 'bar', style: `width:${Math.max(pct, 3)}%` }), el('span', { class: 'lbl' }, `${d}  ${pct}%`));
  }));
  if (settings.myDomains.length && !settings.myDomains.some((d) => rows.find(([x]) => matches(x, [d])))) {
    $('sov').append(el('li', { class: 'mine' }, el('span', { class: 'lbl' }, `${settings.myDomains[0]}  0% (never cited yet)`)));
  }
}

async function showHistory() {
  const { captures = [] } = await chrome.storage.local.get('captures');
  $('history').textContent = captures.length ? `${captures.length} capture(s) saved in this browser only.` : '';
}

async function copyCsv() {
  const { captures = [] } = await chrome.storage.local.get('captures');
  const esc = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
  const rows = [['captured_at', 'engine', 'prompt_or_title', 'answer_page', 'domain', 'url', 'link_text', 'is_mine', 'is_competitor']];
  captures.forEach((c) => c.sources.forEach((s) => rows.push([c.at, c.engine, c.prompt, c.page, s.domain, s.url, s.text, matches(s.domain, settings.myDomains) ? 'yes' : '', matches(s.domain, settings.competitors) ? 'yes' : ''])));
  await navigator.clipboard.writeText(rows.map((r) => r.map(esc).join(',')).join('\n'));
  $('capture-status').textContent = `Copied ${rows.length - 1} rows. Paste into Google Sheets or Excel.`;
}

const ENGINES = [
  ['ChatGPT', (q) => `https://chatgpt.com/?q=${encodeURIComponent(q)}&hints=search`],
  ['Perplexity', (q) => `https://www.perplexity.ai/search?q=${encodeURIComponent(q)}`],
  ['Google AI Mode', (q) => `https://www.google.com/search?q=${encodeURIComponent(q)}&udm=50`],
  ['Copilot', (q) => `https://www.bing.com/search?q=${encodeURIComponent(q)}&showconv=1`],
  ['Claude', (q) => `https://claude.ai/new?q=${encodeURIComponent(q)}`],
];

async function renderPrompts() {
  const { prompts = [] } = await chrome.storage.local.get('prompts');
  $('prompts').replaceChildren(...prompts.map((p, i) => el('li', {},
    el('div', { class: 'ptext' }, p.text),
    el('div', { class: 'pmeta muted small' }, p.last ? `Last captured ${new Date(p.last).toLocaleDateString()}${typeof p.lastCited === 'boolean' && settings.myDomains.length ? (p.lastCited ? ' · you were cited' : ' · you were not cited') : ''}` : 'Not captured yet'),
    el('div', { class: 'pbtns' }, ...ENGINES.map(([name, url]) => {
      const b = el('button', { class: 'mini', title: `Open in ${name}` }, name);
      b.addEventListener('click', () => chrome.tabs.create({ url: url(p.text) }));
      return b;
    }), (() => { const x = el('button', { class: 'mini del', title: 'Remove', 'aria-label': 'Remove prompt' }, '×'); x.addEventListener('click', async () => { prompts.splice(i, 1); await chrome.storage.local.set({ prompts }); renderPrompts(); }); return x; })()),
  )));
}
$('prompt-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const text = $('prompt-input').value.trim();
  if (!text) return;
  const { prompts = [] } = await chrome.storage.local.get('prompts');
  if (!prompts.some((p) => p.text.toLowerCase() === text.toLowerCase())) prompts.push({ text, added: new Date().toISOString() });
  await chrome.storage.local.set({ prompts: prompts.slice(0, 50) });
  $('prompt-input').value = '';
  renderPrompts();
});

$('capture').addEventListener('click', () => capture(false));
$('copy-csv').addEventListener('click', copyCsv);
$('copy-report').addEventListener('click', async () => { await navigator.clipboard.writeText(lastReport); $('copy-report').textContent = 'Copied'; setTimeout(() => { $('copy-report').textContent = 'Copy report'; }, 1500); });
$('clear-history').addEventListener('click', async () => { await chrome.storage.local.remove('captures'); $('sources').replaceChildren(); $('you-cited').hidden = true; showHistory(); renderSov(); });

(async () => {
  [tab] = await chrome.tabs.query({ active: true, currentWindow: true });
  try { $('host').textContent = new URL(tab.url).hostname || tab.url; } catch (e) { $('host').textContent = ''; }
  await loadSettings();
  showHistory(); renderSov(); renderPrompts();
  if (isEnginePage(tab.url || '')) {
    showTab('sources');
    $('audit-status').textContent = 'This is an AI answer page. Open the Sources tab to capture who it cites, or open your own site to audit it.';
    capture(true);
  } else if (/^https?:/.test(tab.url || '')) audit();
  else $('audit-status').textContent = 'Open a normal website to audit it.';
})();
