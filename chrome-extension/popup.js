/* global geoAuditPage, geoFetchSameOrigin, geoCaptureSources, AI_BOTS, parseRobots, robotsDecision */
const $ = (id) => document.getElementById(id);
let tab = null;
let lastCapture = null;

const el = (tag, attrs = {}, ...kids) => {
  const n = document.createElement(tag);
  for (const [k, v] of Object.entries(attrs)) { if (k === 'class') n.className = v; else n.setAttribute(k, v); }
  kids.flat().forEach((k) => n.append(k instanceof Node ? k : document.createTextNode(String(k))));
  return n;
};

document.querySelectorAll('nav [role="tab"]').forEach((b) => b.addEventListener('click', () => {
  document.querySelectorAll('nav [role="tab"]').forEach((x) => x.setAttribute('aria-selected', String(x === b)));
  document.querySelectorAll('[role="tabpanel"]').forEach((p) => { p.hidden = p.id !== 'tab-' + b.dataset.tab; });
}));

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
    let tot = 0; let got = 0;
    checks.forEach((c) => { if (c.weight) { tot += c.weight; got += c.status === 'pass' ? c.weight : c.status === 'warn' ? c.weight / 2 : 0; } });
    const score = Math.round((got / tot) * 100);
    $('score').textContent = score;
    $('score-label').textContent = score >= 85 ? 'Strong. Now earn mentions on the sites AI trusts.' : score >= 65 ? 'Decent. Fix the items below.' : 'Weak. Start with the fixes below.';
    $('score-wrap').hidden = false;
    const fixes = checks.filter((c) => (c.status === 'fail' || c.status === 'warn') && c.fix)
      .sort((a, b) => (b.status === 'fail') - (a.status === 'fail') || b.weight - a.weight).slice(0, 6);
    $('fixes').replaceChildren(...fixes.map((f) => el('li', {}, el('b', {}, f.label), f.fix)));
    $('fix-title').hidden = !fixes.length;
    $('checks').replaceChildren(...checks.map((c) => el('li', {}, el('span', { class: 'dot ' + c.status }), el('span', {}, el('b', {}, c.label + ': '), c.detail))));
    $('all-wrap').hidden = false;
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

async function capture() {
  $('capture-status').textContent = 'Reading the answer…';
  try {
    const res = await run(geoCaptureSources);
    lastCapture = res;
    if (!res.sources.length) { $('capture-status').textContent = `No outside sources found on this ${res.engine} page. Open an answer that shows its sources, then try again.`; return; }
    const byDomain = {};
    res.sources.forEach((s) => { byDomain[s.domain] = (byDomain[s.domain] || 0) + 1; });
    $('capture-status').textContent = `${res.engine}: ${res.sources.length} links from ${Object.keys(byDomain).length} sites.`;
    $('sources').replaceChildren(...Object.entries(byDomain).sort((a, b) => b[1] - a[1]).map(([d, n]) => el('li', {}, el('span', { class: 'dom' }, d), ` ×${n}`)));
    $('source-actions').hidden = false;
    const { captures = [] } = await chrome.storage.local.get('captures');
    captures.unshift({ at: new Date().toISOString(), ...res });
    await chrome.storage.local.set({ captures: captures.slice(0, 200) });
    showHistory();
  } catch (e) {
    $('capture-status').textContent = 'This page cannot be read.';
  }
}

async function showHistory() {
  const { captures = [] } = await chrome.storage.local.get('captures');
  $('history').textContent = captures.length ? `${captures.length} capture(s) saved in this browser only.` : '';
}

async function copyCsv() {
  const { captures = [] } = await chrome.storage.local.get('captures');
  const esc = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
  const rows = [['captured_at', 'engine', 'prompt_or_title', 'answer_page', 'domain', 'url', 'link_text']];
  captures.forEach((c) => c.sources.forEach((s) => rows.push([c.at, c.engine, c.prompt, c.page, s.domain, s.url, s.text])));
  await navigator.clipboard.writeText(rows.map((r) => r.map(esc).join(',')).join('\n'));
  $('capture-status').textContent = `Copied ${rows.length - 1} rows.`;
}

$('capture').addEventListener('click', capture);
$('copy-csv').addEventListener('click', copyCsv);
$('clear-history').addEventListener('click', async () => { await chrome.storage.local.remove('captures'); $('sources').replaceChildren(); $('source-actions').hidden = true; showHistory(); });

(async () => {
  [tab] = await chrome.tabs.query({ active: true, currentWindow: true });
  try { $('host').textContent = new URL(tab.url).hostname || tab.url; } catch (e) { $('host').textContent = ''; }
  showHistory();
  if (/^https?:/.test(tab.url || '')) audit();
  else $('audit-status').textContent = 'Open a normal website to audit it.';
})();
