/* Functions injected into the active tab with chrome.scripting.executeScript.
   Each must be self-contained: no outside variables. */

/* Reads the rendered page and returns AI search readiness facts. */
function geoAuditPage() {
  const txt = (el) => (el ? (el.innerText || el.textContent || '').replace(/\s+/g, ' ').trim() : '');
  const meta = (sel) => { const m = document.querySelector(sel); return m ? (m.getAttribute('content') || '').trim() : ''; };

  const robotsMeta = meta('meta[name="robots"]').toLowerCase() + ' ' + meta('meta[name="googlebot"]').toLowerCase();
  const canonical = (document.querySelector('link[rel="canonical"]') || {}).href || '';
  const title = (document.title || '').trim();
  const description = meta('meta[name="description"]');
  const h1s = Array.from(document.querySelectorAll('h1')).map(txt).filter(Boolean);
  const subheads = Array.from(document.querySelectorAll('h2, h3')).map(txt).filter(Boolean);

  const body = document.body;
  const clone = body ? body.cloneNode(true) : null;
  if (clone) clone.querySelectorAll('script,style,noscript,nav,header,footer,template,svg').forEach((n) => n.remove());
  const bodyText = clone ? txt(clone) : '';
  let mainEl = null;
  for (const sel of ['main', 'article', '[role="main"]']) {
    const c = clone && clone.querySelector(sel);
    if (c && txt(c).length >= 0.4 * bodyText.length) { mainEl = c; break; }
  }
  const mainText = mainEl ? txt(mainEl) : bodyText;
  const scope = mainEl || clone || document.body;
  const words = mainText ? mainText.split(/\s+/).length : 0;

  let firstP = '';
  for (const p of (scope ? scope.querySelectorAll('p') : [])) { const t = txt(p); if (t.length >= 60) { firstP = t; break; } }

  const lists = scope ? scope.querySelectorAll('ul, ol').length : 0;
  const tables = scope ? scope.querySelectorAll('table').length : 0;
  const figures = (mainText.match(/\b\d[\d,.]*\s?(%|percent|days|weeks|months|years)|\$\s?\d/gi) || []).length;

  const types = new Set(); let dateModified = '';
  document.querySelectorAll('script[type="application/ld+json"]').forEach((s) => {
    try {
      const walk = (o) => {
        if (!o || typeof o !== 'object') return;
        if (Array.isArray(o)) { o.forEach(walk); return; }
        for (const [k, v] of Object.entries(o)) {
          if (k === '@type') [].concat(v).forEach((t) => types.add(String(t)));
          else if (k === 'dateModified' && !dateModified) dateModified = String(v);
          else walk(v);
        }
      };
      walk(JSON.parse(s.textContent));
    } catch (e) { /* ignore bad JSON-LD */ }
  });
  const timeEl = document.querySelector('time[datetime]');
  const date = dateModified || meta('meta[property="article:modified_time"]') || meta('meta[property="og:updated_time"]') || (timeEl ? timeEl.getAttribute('datetime') : '');
  const author = meta('meta[name="author"]') || (types.has('Person') ? 'Person schema' : '') || (document.querySelector('[rel="author"], .author, .byline') ? 'author element on page' : '');

  /* Outbound link hosts and schema sameAs, for directory and profile checks. */
  const outHosts = new Set();
  document.querySelectorAll('a[href]').forEach((a) => {
    try { const u = new URL(a.href); if (/^https?:$/.test(u.protocol) && u.hostname !== location.hostname) outHosts.add(u.hostname.replace(/^www\./, '') + u.pathname.slice(0, 40)); } catch (e) { /* skip */ }
  });
  const sameAs = [];
  document.querySelectorAll('script[type="application/ld+json"]').forEach((s) => {
    try { const w = (o) => { if (!o || typeof o !== 'object') return; if (Array.isArray(o)) { o.forEach(w); return; } if (o.sameAs) [].concat(o.sameAs).forEach((x) => sameAs.push(String(x))); Object.values(o).forEach(w); }; w(JSON.parse(s.textContent)); } catch (e) { /* ignore */ }
  });
  const fullText = bodyText.toLowerCase();
  const legal = {
    signal: types.has('LegalService') || types.has('Attorney') || /\b(attorney|lawyer|law firm|law office|esq\.?)\b/.test(fullText.slice(0, 20000)),
    barAdmission: /\b(admitted to|member of the .{0,40}bar|bar admission|state bar|licensed to practice)\b/.test(fullText),
    consultation: /\b(free consultation|schedule a consultation|book a consultation|case evaluation)\b/.test(fullText),
    results: /\b(case results|verdicts?|settlements?|approved|won)\b/.test(fullText),
  };
  const faq = types.has('FAQPage') || document.querySelectorAll('details summary').length >= 2 || subheads.some((h) => /faq|frequently asked/i.test(h));
  const phone = !!document.querySelector('a[href^="tel:"]');

  return {
    url: location.href, origin: location.origin, title, description, canonical, robotsMeta,
    h1s, subheads, words, firstP, lists, tables, figures,
    schemaTypes: Array.from(types), date, author,
    outHosts: Array.from(outHosts).slice(0, 400), sameAs, legal, faq, phone,
  };
}

/* Fetches small text files from the page's own origin (robots.txt, llms.txt). */
async function geoFetchSameOrigin(paths) {
  const out = {};
  for (const p of paths) {
    try {
      const r = await fetch(p, { credentials: 'omit', cache: 'no-store', redirect: 'follow' });
      const ct = r.headers.get('content-type') || '';
      const text = r.ok && !/html/i.test(ct) ? (await r.text()).slice(0, 500000) : '';
      out[p] = { status: r.status, text };
    } catch (e) { out[p] = { status: 0, text: '', error: String(e) }; }
  }
  return out;
}

/* Collects the outside links cited in the AI answer currently on screen. */
function geoCaptureSources() {
  const host = location.hostname;
  const engines = [
    [/chatgpt\.com|chat\.openai\.com/, 'ChatGPT', '[data-message-author-role="assistant"]'],
    [/perplexity\.ai/, 'Perplexity', 'main'],
    [/gemini\.google\.com/, 'Gemini', 'model-response, message-content, main'],
    [/copilot\.microsoft\.com|bing\.com/, 'Copilot / Bing', 'main, #b_results'],
    [/claude\.ai/, 'Claude', '[data-is-streaming], .font-claude-message, main'],
    [/google\./, 'Google AI', '#rcnt, #search, main'],
  ];
  let engine = 'Other', selector = 'main';
  for (const [re, name, sel] of engines) { if (re.test(host)) { engine = name; selector = sel; break; } }
  let containers = Array.from(document.querySelectorAll(selector));
  if (engine === 'ChatGPT' && containers.length) containers = [containers[containers.length - 1]];
  if (!containers.length) containers = [document.body];

  const skip = /(^|\.)(google\.[a-z.]+|gstatic\.com|googleusercontent\.com|openai\.com|chatgpt\.com|perplexity\.ai|bing\.com|microsoft\.com|claude\.ai|anthropic\.com|gemini\.google\.com|accounts\.google\.com)$/i;
  const seen = new Map();
  containers.forEach((c) => c.querySelectorAll('a[href]').forEach((a) => {
    let href = a.href;
    try {
      let u = new URL(href);
      if (/google\./.test(u.hostname) && u.pathname === '/url') { const q = u.searchParams.get('q') || u.searchParams.get('url'); if (q) u = new URL(q); }
      if (!/^https?:$/.test(u.protocol) || u.hostname === host || skip.test(u.hostname)) return;
      u.hash = '';
      ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term'].forEach((k) => u.searchParams.delete(k));
      href = u.toString();
      if (!seen.has(href)) seen.set(href, { url: href, domain: u.hostname.replace(/^www\./, ''), text: (a.innerText || a.getAttribute('aria-label') || '').trim().slice(0, 120) });
    } catch (e) { /* skip bad URL */ }
  }));
  const users = document.querySelectorAll('[data-message-author-role="user"]');
  const q = new URLSearchParams(location.search).get('q');
  const prompt = (users.length && users[users.length - 1].innerText)
    || q
    || (document.querySelector('textarea[name="q"], input[name="q"]') || {}).value
    || (engine === 'Perplexity' && (document.querySelector('h1') || {}).innerText)
    || document.title;
  return { engine, page: location.href, prompt: (prompt || '').trim().slice(0, 300), sources: Array.from(seen.values()).slice(0, 80) };
}
