<?php
/**
 * GEO Researcher MCP server (Streamable HTTP, stateless, read-only).
 * https://github.com/irepairanywhere/geo-researcher
 * MIT License, Rocket Launch Media.
 */

declare(strict_types=1);

const SERVER_NAME = 'geo-researcher';
const SERVER_VERSION = '1.3.0';
const SUPPORTED_PROTOCOLS = ['2025-11-25', '2025-06-18', '2025-03-26'];
const MAX_BYTES = 2000000;
const USER_AGENT = 'GEO-Researcher-MCP/1.2 (+https://github.com/irepairanywhere/geo-researcher)';

const AI_BOTS = [
    ['token' => 'OAI-SearchBot', 'owner' => 'OpenAI', 'purpose' => 'ChatGPT search index (blocking it keeps you out of ChatGPT search answers)'],
    ['token' => 'ChatGPT-User', 'owner' => 'OpenAI', 'purpose' => 'Fetches pages when a ChatGPT user or agent asks for them'],
    ['token' => 'GPTBot', 'owner' => 'OpenAI', 'purpose' => 'Model training only'],
    ['token' => 'Claude-SearchBot', 'owner' => 'Anthropic', 'purpose' => 'Claude search index'],
    ['token' => 'Claude-User', 'owner' => 'Anthropic', 'purpose' => 'Fetches pages when a Claude user asks'],
    ['token' => 'ClaudeBot', 'owner' => 'Anthropic', 'purpose' => 'Model training only'],
    ['token' => 'PerplexityBot', 'owner' => 'Perplexity', 'purpose' => 'Perplexity search index'],
    ['token' => 'Perplexity-User', 'owner' => 'Perplexity', 'purpose' => 'Fetches pages when a Perplexity user asks'],
    ['token' => 'Googlebot', 'owner' => 'Google', 'purpose' => 'Google Search, AI Overviews and AI Mode'],
    ['token' => 'Google-Extended', 'owner' => 'Google', 'purpose' => 'Gemini training and grounding opt-out (does not affect AI Overviews)'],
    ['token' => 'Bingbot', 'owner' => 'Microsoft', 'purpose' => 'Bing, Copilot, and much of ChatGPT search'],
    ['token' => 'Applebot-Extended', 'owner' => 'Apple', 'purpose' => 'Apple Intelligence training opt-out'],
    ['token' => 'CCBot', 'owner' => 'Common Crawl', 'purpose' => 'Open crawl used by many model trainers'],
    ['token' => 'meta-externalagent', 'owner' => 'Meta', 'purpose' => 'Meta AI training and retrieval'],
];

const PLAYBOOKS = [
    'chatgpt' => 'geo-chatgpt', 'google-ai' => 'geo-google-ai', 'gemini' => 'geo-gemini',
    'perplexity' => 'geo-perplexity', 'claude' => 'geo-claude', 'copilot' => 'geo-copilot',
    'local' => 'geo-local', 'law-firms' => 'geo-law-firms', 'page-audit' => 'geo-page-audit',
    'content-refresh' => 'geo-content-refresh', 'competitor-gap' => 'geo-competitor-gap',
    'visibility-tracker' => 'geo-visibility-tracker', 'researcher' => 'geo-researcher',
];

/* ---------- HTTP layer ---------- */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Accept, Mcp-Session-Id, Mcp-Protocol-Version, Authorization');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('X-Content-Type-Options: nosniff');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'OPTIONS') { http_response_code(204); exit; }
if ($method === 'GET') {
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    if (stripos($accept, 'text/event-stream') !== false) { http_response_code(405); header('Allow: POST'); exit; }
    header('Content-Type: application/json');
    echo json_encode(['name' => SERVER_NAME, 'version' => SERVER_VERSION, 'transport' => 'streamable-http', 'endpoint' => 'POST this URL with MCP JSON-RPC', 'source' => 'https://github.com/irepairanywhere/geo-researcher'], JSON_UNESCAPED_SLASHES);
    exit;
}
if ($method !== 'POST') { http_response_code(405); header('Allow: POST, GET, OPTIONS'); exit; }

$raw = file_get_contents('php://input', false, null, 0, 1000000);
$msg = json_decode((string)$raw, true);
if (!is_array($msg)) { respond(rpc_error(null, -32700, 'Parse error')); }

if (array_is_list($msg)) {
    $out = [];
    foreach ($msg as $m) { $r = handle(is_array($m) ? $m : []); if ($r !== null) { $out[] = $r; } }
    if (!$out) { http_response_code(202); exit; }
    respond($out);
}
$r = handle($msg);
if ($r === null) { http_response_code(202); exit; }
respond($r);

function respond($payload): void {
    header('Content-Type: application/json');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function rpc_error($id, int $code, string $message): array {
    return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]];
}

function rpc_result($id, array $result): array {
    return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
}

/* ---------- JSON-RPC dispatch ---------- */

function handle(array $m): ?array {
    $id = $m['id'] ?? null;
    $isNotification = !array_key_exists('id', $m);
    $method = $m['method'] ?? '';
    $params = is_array($m['params'] ?? null) ? $m['params'] : [];

    if ($isNotification) { return null; }

    switch ($method) {
        case 'initialize':
            $requested = (string)($params['protocolVersion'] ?? '');
            $version = in_array($requested, SUPPORTED_PROTOCOLS, true) ? $requested : SUPPORTED_PROTOCOLS[0];
            return rpc_result($id, [
                'protocolVersion' => $version,
                'capabilities' => ['tools' => ['listChanged' => false]],
                'serverInfo' => ['name' => SERVER_NAME, 'title' => 'GEO Researcher', 'version' => SERVER_VERSION],
                'instructions' => 'Read-only tools for AI search visibility (GEO/AEO). Use check_ai_crawlers to see which AI bots a site lets in, audit_page to check one page for AI search readiness, get_engine_playbook for evidence-graded tactics per AI engine, and get_evidence to look up what is proven vs rumor. Tools never change any website.',
            ]);
        case 'ping':
            return rpc_result($id, []);
        case 'tools/list':
            return rpc_result($id, ['tools' => tool_definitions()]);
        case 'tools/call':
            return call_tool($id, (string)($params['name'] ?? ''), is_array($params['arguments'] ?? null) ? $params['arguments'] : []);
        case 'resources/list':
            return rpc_result($id, ['resources' => []]);
        case 'prompts/list':
            return rpc_result($id, ['prompts' => []]);
        default:
            return rpc_error($id, -32601, 'Method not found: ' . $method);
    }
}

function tool_definitions(): array {
    $ro = ['readOnlyHint' => true, 'destructiveHint' => false, 'idempotentHint' => true];
    return [
        [
            'name' => 'check_ai_crawlers',
            'title' => 'Check AI crawler access',
            'description' => "Reads a website's robots.txt and reports, for each major AI crawler (OpenAI, Anthropic, Perplexity, Google, Microsoft, Apple, Meta, Common Crawl), whether it may crawl the given page, which rule decided it, and what blocking that bot costs in AI search visibility. Use when someone asks whether ChatGPT, Claude, Perplexity or Google AI can see their site, or why they are not cited.",
            'inputSchema' => ['type' => 'object', 'properties' => ['url' => ['type' => 'string', 'description' => 'Any page URL or bare domain, e.g. https://example.com/services/ or example.com']], 'required' => ['url'], 'additionalProperties' => false],
            'annotations' => $ro + ['openWorldHint' => true, 'title' => 'Check AI crawler access'],
        ],
        [
            'name' => 'audit_page',
            'title' => 'Audit a page for AI search',
            'description' => 'Fetches one public web page and checks the signals that evidence shows matter for being cited by AI search (ChatGPT search, Google AI Overviews and AI Mode, Perplexity, Gemini, Claude, Copilot): indexability, title and meta, answer-first opening, headings phrased as questions, lists and tables, visible dates and freshness, structured data, author and organization info, and llms.txt presence (reported as optional, not a ranking factor). Law firm pages get 7 extra checks: legal directory profiles, Google Business Profile, LegalService/Attorney schema, bar admission, FAQ, click-to-call and consultation CTA. Returns a score and a prioritized fix list. Use when someone shares a URL and asks why it is not cited or how to make it AI ready.',
            'inputSchema' => ['type' => 'object', 'properties' => ['url' => ['type' => 'string', 'description' => 'Full page URL to audit']], 'required' => ['url'], 'additionalProperties' => false],
            'annotations' => $ro + ['openWorldHint' => true, 'title' => 'Audit a page for AI search'],
        ],
        [
            'name' => 'get_engine_playbook',
            'title' => 'Get an AI engine playbook',
            'description' => 'Returns the evidence-graded playbook for getting found and cited in one AI engine or situation: chatgpt, google-ai (AI Overviews and AI Mode), gemini, perplexity, claude, copilot, local (local businesses), law-firms, page-audit, content-refresh, competitor-gap, visibility-tracker, or researcher (weekly brief method). Use when someone asks how a specific AI engine picks sources or what to do to show up in it.',
            'inputSchema' => ['type' => 'object', 'properties' => ['engine' => ['type' => 'string', 'enum' => array_keys(PLAYBOOKS), 'description' => 'Which playbook to return']], 'required' => ['engine'], 'additionalProperties' => false],
            'annotations' => $ro + ['openWorldHint' => false, 'title' => 'Get an AI engine playbook'],
        ],
        [
            'name' => 'get_evidence',
            'title' => 'Look up GEO evidence',
            'description' => 'Searches the evidence table of GEO / AEO tactics and claims (for example llms.txt, schema, freshness, Reddit, reviews, robots rules) and returns each matching claim with its evidence grade (official, data, practitioner, rumor) and source. Use when someone asks whether a tactic actually works or is a myth. Leave query empty to get the full table.',
            'inputSchema' => ['type' => 'object', 'properties' => ['query' => ['type' => 'string', 'description' => 'Words to match, e.g. "llms.txt" or "schema"']], 'additionalProperties' => false],
            'annotations' => $ro + ['openWorldHint' => false, 'title' => 'Look up GEO evidence'],
        ],
    ];
}

function call_tool($id, string $name, array $args): array {
    try {
        switch ($name) {
            case 'check_ai_crawlers': $out = tool_check_ai_crawlers((string)($args['url'] ?? '')); break;
            case 'audit_page': $out = tool_audit_page((string)($args['url'] ?? '')); break;
            case 'get_engine_playbook': $out = tool_playbook((string)($args['engine'] ?? '')); break;
            case 'get_evidence': $out = tool_evidence((string)($args['query'] ?? '')); break;
            default: return rpc_error($id, -32602, 'Unknown tool: ' . $name);
        }
        return rpc_result($id, [
            'content' => [['type' => 'text', 'text' => $out['text']]],
            'structuredContent' => $out['data'],
            'isError' => false,
        ]);
    } catch (Throwable $e) {
        return rpc_result($id, ['content' => [['type' => 'text', 'text' => 'Error: ' . $e->getMessage()]], 'isError' => true]);
    }
}

/* ---------- Safe fetching ---------- */

function normalize_url(string $url): string {
    $url = trim($url);
    if ($url === '') { throw new RuntimeException('url is required'); }
    if (!preg_match('#^https?://#i', $url)) { $url = 'https://' . $url; }
    $p = parse_url($url);
    if (!$p || empty($p['host']) || !in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true)) {
        throw new RuntimeException('Only public http(s) URLs are supported');
    }
    return $url;
}

function assert_public_host(string $host): string {
    $host = strtolower(trim($host, '[]'));
    if ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
        throw new RuntimeException('Private hosts are not allowed');
    }
    $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : array_merge(
        array_column(@dns_get_record($host, DNS_A) ?: [], 'ip'),
        array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6')
    );
    if (!$ips) { throw new RuntimeException('Could not resolve host ' . $host); }
    foreach ($ips as $ip) {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw new RuntimeException('Private or reserved addresses are not allowed');
        }
    }
    return $ips[0];
}

function fetch(string $url, int $maxRedirects = 4): array {
    for ($i = 0; $i <= $maxRedirects; $i++) {
        $p = parse_url($url);
        $host = $p['host'] ?? '';
        $ip = assert_public_host($host);
        $port = (int)($p['port'] ?? (strtolower($p['scheme']) === 'https' ? 443 : 80));
        $body = '';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HEADER => false,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_USERAGENT => USER_AGENT,
            CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml,text/plain;q=0.9,*/*;q=0.5'],
            CURLOPT_RESOLVE => [$host . ':' . $port . ':' . (str_contains($ip, ':') ? '[' . $ip . ']' : $ip)],
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_ENCODING => '',
            CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$body) {
                if (strlen($body) + strlen($chunk) > MAX_BYTES) { return 0; }
                $body .= $chunk; return strlen($chunk);
            },
        ]);
        $headers = [];
        curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($ch, $line) use (&$headers) {
            $parts = explode(':', $line, 2);
            if (count($parts) === 2) { $headers[strtolower(trim($parts[0]))] = trim($parts[1]); }
            return strlen($line);
        });
        curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($status === 0) { throw new RuntimeException('Could not fetch ' . $url . ($err ? ' (' . $err . ')' : '')); }
        if ($status >= 300 && $status < 400 && !empty($headers['location'])) {
            $url = absolutize($headers['location'], $url);
            if (!preg_match('#^https?://#i', $url)) { throw new RuntimeException('Redirect to unsupported scheme'); }
            continue;
        }
        return ['status' => $status, 'url' => $url, 'headers' => $headers, 'body' => $body];
    }
    throw new RuntimeException('Too many redirects');
}

function absolutize(string $loc, string $base): string {
    if (preg_match('#^https?://#i', $loc)) { return $loc; }
    $b = parse_url($base);
    $origin = $b['scheme'] . '://' . $b['host'] . (isset($b['port']) ? ':' . $b['port'] : '');
    if (str_starts_with($loc, '//')) { return $b['scheme'] . ':' . $loc; }
    if (str_starts_with($loc, '/')) { return $origin . $loc; }
    $dir = preg_replace('#/[^/]*$#', '/', $b['path'] ?? '/');
    return $origin . $dir . $loc;
}

/* ---------- robots.txt ---------- */

function parse_robots(string $txt): array {
    $groups = []; $current = null; $lastWasAgent = false;
    foreach (preg_split('/\r\n|\r|\n/', $txt) as $line) {
        $line = trim(preg_replace('/#.*$/', '', $line));
        if ($line === '' || !str_contains($line, ':')) { continue; }
        [$k, $v] = array_map('trim', explode(':', $line, 2));
        $k = strtolower($k);
        if ($k === 'user-agent') {
            if (!$lastWasAgent || $current === null) { $groups[] = ['agents' => [], 'rules' => []]; $current = count($groups) - 1; }
            $groups[$current]['agents'][] = strtolower($v);
            $lastWasAgent = true;
        } elseif (($k === 'allow' || $k === 'disallow') && $current !== null) {
            $groups[$current]['rules'][] = [$k, $v];
            $lastWasAgent = false;
        } else {
            $lastWasAgent = false;
        }
    }
    return $groups;
}

function robots_decision(array $groups, string $bot, string $path): array {
    $botL = strtolower($bot);
    $matched = []; $specific = false;
    foreach ($groups as $g) {
        foreach ($g['agents'] as $a) {
            if ($a !== '*' && $a !== '' && str_contains($botL, $a)) { $matched[] = $g; $specific = true; break; }
        }
    }
    if (!$matched) {
        foreach ($groups as $g) { if (in_array('*', $g['agents'], true)) { $matched[] = $g; } }
    }
    $best = null; $bestLen = -1;
    foreach ($matched as $g) {
        foreach ($g['rules'] as [$type, $pattern]) {
            if ($type === 'disallow' && $pattern === '') { continue; }
            if (robots_match($pattern, $path)) {
                $len = strlen($pattern);
                if ($len > $bestLen || ($len === $bestLen && $type === 'allow')) { $best = [$type, $pattern]; $bestLen = $len; }
            }
        }
    }
    $allowed = $best === null || $best[0] === 'allow';
    return [
        'allowed' => $allowed,
        'rule' => $best ? ucfirst($best[0]) . ': ' . $best[1] : 'no matching rule (allowed by default)',
        'group' => $matched ? ($specific ? 'named in robots.txt' : 'falls back to User-agent: *') : 'no group applies',
    ];
}

function robots_match(string $pattern, string $path): bool {
    $anchored = str_ends_with($pattern, '$');
    if ($anchored) { $pattern = substr($pattern, 0, -1); }
    $regex = '#^' . str_replace('\*', '.*', preg_quote($pattern, '#')) . ($anchored ? '$' : '') . '#';
    return (bool)preg_match($regex, $path);
}

function tool_check_ai_crawlers(string $url): array {
    $url = normalize_url($url);
    $p = parse_url($url);
    $origin = strtolower($p['scheme']) . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
    $path = ($p['path'] ?? '/') . (isset($p['query']) ? '?' . $p['query'] : '');
    if ($path === '') { $path = '/'; }
    $res = fetch($origin . '/robots.txt');
    $note = '';
    if ($res['status'] >= 400 && $res['status'] < 500) { $groups = []; $note = 'No robots.txt (HTTP ' . $res['status'] . '): every crawler is allowed by default.'; }
    elseif ($res['status'] >= 500) { $groups = [['agents' => ['*'], 'rules' => [['disallow', '/']]]]; $note = 'robots.txt returned a server error (HTTP ' . $res['status'] . '); many crawlers treat that as "do not crawl". Fix it.'; }
    else { $groups = parse_robots($res['body']); }

    $rows = []; $lines = [];
    foreach (AI_BOTS as $b) {
        $d = robots_decision($groups, $b['token'], $path);
        $rows[] = ['bot' => $b['token'], 'owner' => $b['owner'], 'purpose' => $b['purpose']] + $d;
        $lines[] = sprintf('- %s %s (%s): %s. %s [%s]', $d['allowed'] ? 'ALLOWED' : 'BLOCKED', $b['token'], $b['owner'], $b['purpose'], $d['rule'], $d['group']);
    }
    $blockedSearch = array_values(array_filter($rows, fn($r) => !$r['allowed'] && in_array($r['bot'], ['OAI-SearchBot', 'ChatGPT-User', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User', 'Googlebot', 'Bingbot'], true)));
    $verdict = $blockedSearch
        ? 'Visibility risk: these search or user-fetch bots are blocked, so those AI engines cannot cite this page: ' . implode(', ', array_column($blockedSearch, 'bot')) . '.'
        : 'All AI search and user-fetch bots can reach this page. Training-only bots (GPTBot, ClaudeBot, Google-Extended, CCBot) can be blocked without hurting AI search visibility.';
    $text = "AI crawler access for {$url}\nrobots.txt: {$origin}/robots.txt\n" . ($note ? $note . "\n" : '') . $verdict . "\n\n" . implode("\n", $lines)
        . "\n\nNote: robots.txt is only one layer. A CDN or firewall (for example Cloudflare bot blocking) can still block these bots; check your WAF settings too.";
    return ['text' => $text, 'data' => ['url' => $url, 'robots_url' => $origin . '/robots.txt', 'robots_status' => $res['status'], 'verdict' => $verdict, 'bots' => $rows]];
}

/* ---------- Page audit ---------- */

function tool_audit_page(string $url): array {
    $url = normalize_url($url);
    $res = fetch($url);
    $checks = [];
    $add = function (string $id, string $label, string $status, string $detail, int $weight, string $fix = '') use (&$checks) {
        $checks[] = compact('id', 'label', 'status', 'detail', 'weight', 'fix');
    };

    if (in_array($res['status'], [401, 403, 406, 429, 503], true)) {
        $add('status', 'Page loads', 'fail', 'HTTP ' . $res['status'] . ' (refused by a firewall, CDN or bot protection)', 10, 'The site refused this auditor. Bot protection that blocks automated visitors can also block AI crawlers. In your CDN or firewall (for example Cloudflare: Security > Bots, or AI Crawl Control), make sure verified AI search bots such as OAI-SearchBot, ChatGPT-User, Claude-SearchBot and PerplexityBot are allowed. Then audit the page with the GEO Researcher Chrome extension, which reads it in your own browser.');
        return finish_audit($url, $res['url'], $checks, []);
    }
    if ($res['status'] >= 400) {
        $add('status', 'Page loads', 'fail', 'HTTP ' . $res['status'], 10, 'Make the page return HTTP 200.');
        return finish_audit($url, $res['url'], $checks, []);
    }
    $ctype = $res['headers']['content-type'] ?? '';
    if ($ctype && stripos($ctype, 'html') === false) {
        $add('html', 'Page is HTML', 'fail', 'Content-Type is ' . $ctype, 5, 'Audit an HTML page.');
        return finish_audit($url, $res['url'], $checks, []);
    }
    $add('status', 'Page loads', 'pass', 'HTTP ' . $res['status'] . ($res['url'] !== $url ? ' after redirect to ' . $res['url'] : ''), 10);

    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $dom->loadHTML('<?xml encoding="utf-8"?>' . $res['body'], LIBXML_NOWARNING | LIBXML_NOERROR | LIBXML_NONET);
    $xp = new DOMXPath($dom);
    $txt = fn($n) => trim(preg_replace('/\s+/u', ' ', $n->textContent ?? ''));
    $first = fn(string $q) => ($l = $xp->query($q)) && $l->length ? $l->item(0) : null;

    // Indexability
    $robotsMeta = strtolower(($n = $first('//meta[@name="robots"]/@content')) ? $n->nodeValue : '');
    $xRobots = strtolower($res['headers']['x-robots-tag'] ?? '');
    if (str_contains($robotsMeta . ' ' . $xRobots, 'noindex')) {
        $add('noindex', 'Indexable', 'fail', 'noindex found (meta robots or X-Robots-Tag)', 15, 'Remove noindex. AI search engines only cite pages in their search index.');
    } else { $add('noindex', 'Indexable', 'pass', 'No noindex', 15); }
    if (str_contains($robotsMeta . ' ' . $xRobots, 'nosnippet') || str_contains($robotsMeta, 'max-snippet:0')) {
        $add('nosnippet', 'Snippets allowed', 'fail', 'nosnippet / max-snippet:0 set', 8, 'Remove nosnippet. It keeps Google from quoting the page in AI Overviews.');
    } else { $add('nosnippet', 'Snippets allowed', 'pass', 'No snippet restrictions', 8); }

    $canon = ($n = $first('//link[@rel="canonical"]/@href')) ? trim($n->nodeValue) : '';
    if ($canon === '') { $add('canonical', 'Canonical tag', 'warn', 'No canonical tag', 3, 'Add a self-referencing canonical.'); }
    elseif (rtrim(absolutize($canon, $res['url']), '/') !== rtrim($res['url'], '/')) { $add('canonical', 'Canonical tag', 'warn', 'Canonical points elsewhere: ' . $canon, 5, 'If this page should be cited, make the canonical point to itself.'); }
    else { $add('canonical', 'Canonical tag', 'pass', 'Self-referencing', 5); }

    // Title and meta
    $title = ($n = $first('//title')) ? $txt($n) : '';
    $tl = mb_strlen($title);
    if ($title === '') { $add('title', 'Title tag', 'fail', 'Missing', 8, 'Write a title that matches the question a buyer would ask.'); }
    elseif ($tl < 25 || $tl > 70) { $add('title', 'Title tag', 'warn', "\"{$title}\" ({$tl} chars)", 8, 'Aim for 30 to 65 characters that state the topic in the words people search with.'); }
    else { $add('title', 'Title tag', 'pass', "\"{$title}\" ({$tl} chars)", 8); }
    $desc = ($n = $first('//meta[@name="description"]/@content')) ? trim($n->nodeValue) : '';
    if ($desc === '') { $add('meta_description', 'Meta description', 'warn', 'Missing', 3, 'Add a one-sentence summary that answers the main question.'); }
    else { $add('meta_description', 'Meta description', 'pass', mb_strlen($desc) . ' chars', 3); }

    // Headings
    $h1s = $xp->query('//h1');
    $add('h1', 'One clear H1', $h1s->length === 1 ? 'pass' : 'warn', $h1s->length . ' H1 found' . ($h1s->length ? ': "' . mb_substr($txt($h1s->item(0)), 0, 90) . '"' : ''), 4, $h1s->length === 1 ? '' : 'Use exactly one H1 that names the topic.');
    $subheads = [];
    foreach ($xp->query('//h2|//h3') as $h) { $subheads[] = $txt($h); }
    $questions = array_values(array_filter($subheads, fn($h) => preg_match('/\?$|^(how|what|why|when|where|who|which|can|do|does|is|are|should|will)\b/i', $h)));
    if (count($subheads) < 2) { $add('structure', 'Section headings', 'warn', count($subheads) . ' H2/H3 headings', 6, 'Break the page into sections with clear H2s; each section should answer one question.'); }
    else { $add('structure', 'Section headings', 'pass', count($subheads) . ' H2/H3 headings', 6); }
    $add('question_headings', 'Headings match buyer questions', count($questions) >= 2 ? 'pass' : 'warn', count($questions) . ' question-style headings', 5, count($questions) >= 2 ? '' : 'Phrase some H2s as the questions buyers ask (AI engines split prompts into sub-questions and look for sections that answer them).');

    // Collect outbound links and full text before nav/footer are stripped (directory badges often sit in the footer).
    $outLinks = [];
    $selfHost = strtolower(preg_replace('/^www\./', '', parse_url($res['url'], PHP_URL_HOST) ?? ''));
    foreach ($xp->query('//a[@href]') as $a) {
        $href = absolutize(trim($a->getAttribute('href')), $res['url']);
        $h = strtolower(preg_replace('/^www\./', '', parse_url($href, PHP_URL_HOST) ?? ''));
        if ($h && $h !== $selfHost) { $outLinks[] = $h . (parse_url($href, PHP_URL_PATH) ?? ''); }
        if (str_starts_with(strtolower($a->getAttribute('href')), 'tel:')) { $outLinks[] = 'tel:'; }
    }
    $fullText = strtolower(($b0 = $first('//body')) ? $txt($b0) : '');

    // Main content and answer-first
    foreach ($xp->query('//script[not(@type="application/ld+json")]|//style|//nav|//footer|//header|//noscript|//template') as $junk) { $junk->parentNode?->removeChild($junk); }
    $body = $first('//body');
    $bodyLen = $body ? mb_strlen($txt($body)) : 0;
    $main = $body;
    foreach (['//main', '//article'] as $q) {
        $cand = $first($q);
        if ($cand && mb_strlen($txt($cand)) >= 0.4 * $bodyLen) { $main = $cand; break; }
    }
    $bodyText = $main ? $txt($main) : '';
    $words = $bodyText === '' ? 0 : count(preg_split('/\s+/u', $bodyText));
    $add('content_depth', 'Enough visible text', $words >= 300 ? 'pass' : ($words >= 120 ? 'warn' : 'fail'), $words . ' words of visible main text', 8, $words >= 300 ? '' : 'Add substantive, specific text. If the content is loaded by JavaScript, AI crawlers that do not run JS may see an empty page.');
    $firstP = '';
    foreach ($xp->query('.//p', $main) as $pnode) { $t = $txt($pnode); if (mb_strlen($t) >= 60) { $firstP = $t; break; } }
    $fpWords = $firstP === '' ? 0 : count(preg_split('/\s+/u', $firstP));
    $answerFirst = $firstP !== '' && $fpWords <= 80 && preg_match('/\b(is|are|costs?|means|takes|requires|can|should|will|\d)\b/i', $firstP);
    $add('answer_first', 'Answer-first opening', $answerFirst ? 'pass' : 'warn', $firstP ? 'First paragraph (' . $fpWords . ' words): "' . mb_substr($firstP, 0, 160) . (mb_strlen($firstP) > 160 ? '...' : '') . '"' : 'No opening paragraph found', 7, $answerFirst ? '' : 'Open with a 1 to 3 sentence direct answer to the main question, before any story or sales copy.');

    $lists = $xp->query('.//ul|.//ol', $main)->length; $tables = $xp->query('.//table', $main)->length;
    $add('scannable', 'Lists or tables', ($lists + $tables) > 0 ? 'pass' : 'warn', "{$lists} lists, {$tables} tables", 4, ($lists + $tables) > 0 ? '' : 'Add a list of steps, options or a comparison table. Extractable structure is easier for AI answers to quote.');
    $numbers = preg_match_all('/\b\d[\d,.]*\s?(%|percent|days|weeks|months|years|\$)|\$\s?\d/u', $bodyText);
    $add('specifics', 'Concrete facts and numbers', $numbers >= 3 ? 'pass' : 'warn', $numbers . ' figures (prices, timelines, percentages)', 5, $numbers >= 3 ? '' : 'Add specific numbers: prices, timelines, counts, outcomes. Specifics get cited; vague claims do not.');

    // Structured data
    $types = [];
    $sameAs = [];
    $dateModified = '';
    foreach ($xp->query('//script[@type="application/ld+json"]') as $s) {
        $j = json_decode(trim($s->textContent), true);
        if (!is_array($j)) { continue; }
        $walk = function ($o) use (&$walk, &$types, &$dateModified, &$sameAs) {
            if (!is_array($o)) { return; }
            foreach ($o as $k => $v) {
                if ($k === '@type') { foreach ((array)$v as $t) { $types[] = (string)$t; } }
                elseif ($k === 'dateModified' && !$dateModified && is_string($v)) { $dateModified = $v; }
                elseif ($k === 'sameAs') { foreach ((array)$v as $u) { if (is_string($u)) { $sameAs[] = strtolower(preg_replace('#^https?://(www\.)?#i', '', $u)); } } }
                else { $walk($v); }
            }
        };
        $walk($j);
    }
    $types = array_values(array_unique($types));
    $add('schema', 'Structured data', $types ? 'pass' : 'warn', $types ? 'JSON-LD types: ' . implode(', ', array_slice($types, 0, 12)) : 'No JSON-LD found', 4, $types ? '' : 'Add Organization (or LocalBusiness/LegalService) and Article schema that matches what is visible. Schema helps entity understanding; Google says no special AI schema is required.');
    $hasEntity = (bool)array_intersect(array_map('strtolower', $types), ['organization', 'localbusiness', 'legalservice', 'attorney', 'person', 'professionalservice', 'corporation']);
    $add('entity', 'Who is behind it', $hasEntity ? 'pass' : 'warn', $hasEntity ? 'Organization/Person entity present' : 'No Organization, LocalBusiness or Person entity', 4, $hasEntity ? '' : 'Mark up the business or author so engines can connect the page to a known entity (name, address, phone, sameAs profiles).');

    // Freshness
    $metaDate = '';
    foreach (['//meta[@property="article:modified_time"]/@content', '//meta[@property="og:updated_time"]/@content', '//time/@datetime'] as $q) { if ($n = $first($q)) { $metaDate = $n->nodeValue; break; } }
    $date = $dateModified ?: $metaDate;
    $lm = $res['headers']['last-modified'] ?? '';
    $ts = $date ? strtotime($date) : false;
    if ($ts) {
        $days = (int)floor((time() - $ts) / 86400);
        $add('freshness', 'Visible update date', $days <= 365 ? 'pass' : 'warn', 'Last updated ' . date('Y-m-d', $ts) . " ({$days} days ago)", 5, $days <= 365 ? '' : 'Review and genuinely update the content, then show the new date. Several AI engines favor recent pages.');
    } else {
        $add('freshness', 'Visible update date', 'warn', 'No dateModified or article date found' . ($lm ? ' (server Last-Modified: ' . $lm . ')' : ''), 5, 'Show a real "last updated" date and include dateModified in Article schema.');
    }

    // Author
    $author = ($n = $first('//meta[@name="author"]/@content')) ? trim($n->nodeValue) : '';
    if (!$author && in_array('Person', $types, true)) { $author = 'Person schema'; }
    if (!$author && $xp->query('//*[@rel="author" or contains(@class,"author")]')->length) { $author = 'author element on page'; }
    $add('author', 'Author or expert shown', $author ? 'pass' : 'warn', $author ?: 'No author found', 3, $author ? '' : 'Show who wrote or reviewed the page and their credentials (important for legal, medical and money topics).');

    // Law firm checks: only when the page is a law firm page.
    $legal = (bool)array_intersect(array_map('strtolower', $types), ['legalservice', 'attorney'])
        || preg_match('/\b(attorney|lawyer|law firm|law office|esq\.)\b/', mb_substr($fullText, 0, 20000));
    if ($legal) {
        $hay = array_merge($outLinks, $sameAs);
        $dirs = [];
        foreach (['avvo.com', 'justia.com', 'superlawyers.com', 'findlaw.com', 'martindale.com', 'lawinfo.com', 'nolo.com', 'lawyers.com', 'expertise.com', 'yelp.com', 'bbb.org'] as $d) {
            foreach ($hay as $h) { if ($h === $d || str_starts_with($h, $d . '/') || str_contains($h, '.' . $d)) { $dirs[] = $d; break; } }
        }
        $gbp = (bool)array_filter($hay, fn($h) => preg_match('#^(google\.[a-z.]+/maps|maps\.google|g\.page|maps\.app\.goo\.gl|business\.google|g\.co/kgs)#', $h));
        $legalSchema = (bool)array_intersect(array_map('strtolower', $types), ['legalservice', 'attorney']);
        $bar = (bool)preg_match('/\b(admitted to|member of the .{0,40}bar|bar admission|state bar|licensed to practice)\b/', $fullText);
        $faq = in_array('FAQPage', $types, true) || $xp->query('//details/summary')->length >= 2 || (bool)array_filter($subheads, fn($h) => preg_match('/faq|frequently asked/i', $h));
        $tel = in_array('tel:', $outLinks, true);
        $cta = (bool)preg_match('/\b(free consultation|schedule a consultation|book a consultation|case evaluation)\b/', $fullText);
        $add('legal_directories', 'Law firm: directory profiles linked', count($dirs) >= 2 ? 'pass' : 'warn', $dirs ? implode(', ', $dirs) : 'None linked', 5, 'Link (and list in schema sameAs) your Avvo, Justia, Super Lawyers, FindLaw and Martindale profiles. Google AI leans on Super Lawyers and Justia, ChatGPT on Avvo and Yelp, Perplexity on FindLaw and Martindale.');
        $add('legal_gbp', 'Law firm: Google Business Profile linked', $gbp ? 'pass' : 'warn', $gbp ? 'Maps or GBP link found' : 'No Maps or GBP link', 4, 'Link your Google Business Profile. Firms in the Maps top 3 are named far more often in AI answers.');
        $add('legal_schema', 'Law firm: LegalService or Attorney schema', $legalSchema ? 'pass' : 'warn', $legalSchema ? 'Present' : 'Missing', 4, 'Add LegalService (firm) and Attorney or Person (lawyer) schema with name, address, phone, areaServed and sameAs.');
        $add('legal_bar', 'Law firm: bar admission shown', $bar ? 'pass' : 'warn', $bar ? 'Found' : 'Not found', 3, 'State where each lawyer is licensed to practice.');
        $add('legal_faq', 'Law firm: FAQ section', $faq ? 'pass' : 'warn', $faq ? 'Found' : 'Not found', 3, 'Answer the questions clients ask: cost, timeline, eligibility.');
        $add('legal_phone', 'Law firm: click-to-call phone', $tel ? 'pass' : 'warn', $tel ? 'tel: link found' : 'No tel: link', 2, 'Make the phone number a tel: link.');
        $add('legal_cta', 'Law firm: consultation call to action', $cta ? 'pass' : 'warn', $cta ? 'Found' : 'Not found', 2, 'Offer a clear consultation call to action near the top.');
    }

    // llms.txt (informational)
    $extras = [];
    try {
        $pu = parse_url($res['url']);
        $l = fetch($pu['scheme'] . '://' . $pu['host'] . '/llms.txt', 2);
        $extras['llms_txt'] = $l['status'] === 200 && stripos($l['headers']['content-type'] ?? 'text/plain', 'html') === false;
    } catch (Throwable $e) { $extras['llms_txt'] = null; }
    $add('llms_txt', 'llms.txt (optional)', 'info', $extras['llms_txt'] ? 'Present' : 'Not found', 0, 'Optional. No major AI search engine has confirmed using llms.txt for ranking or citations; Google says it is not needed.');

    return finish_audit($url, $res['url'], $checks, ['title' => $title, 'word_count' => $words, 'schema_types' => $types, 'law_firm_page' => $legal] + $extras);
}

function finish_audit(string $url, string $finalUrl, array $checks, array $facts): array {
    $total = 0; $got = 0;
    foreach ($checks as $c) {
        if ($c['weight'] <= 0) { continue; }
        $total += $c['weight'];
        $got += $c['status'] === 'pass' ? $c['weight'] : ($c['status'] === 'warn' ? $c['weight'] / 2 : 0);
    }
    $score = $total ? (int)round($got / $total * 100) : 0;
    $fixes = array_values(array_filter($checks, fn($c) => in_array($c['status'], ['fail', 'warn'], true) && $c['fix']));
    usort($fixes, fn($a, $b) => [($b['status'] === 'fail'), $b['weight']] <=> [($a['status'] === 'fail'), $a['weight']]);
    $lines = ["AI search readiness for {$finalUrl}: {$score}/100", ''];
    if ($fixes) {
        $lines[] = 'Fix first:';
        foreach (array_slice($fixes, 0, 8) as $i => $f) { $lines[] = ($i + 1) . '. ' . $f['label'] . ' (' . strtoupper($f['status']) . ', ' . $f['detail'] . '): ' . $f['fix']; }
        $lines[] = '';
    }
    $lines[] = 'All checks:';
    foreach ($checks as $c) { $lines[] = '- [' . strtoupper($c['status']) . '] ' . $c['label'] . ': ' . $c['detail']; }
    $lines[] = '';
    $lines[] = 'Reminder: ranking in normal search is the entry ticket for AI Overviews, AI Mode and ChatGPT search. On-page fixes help, but third-party mentions (directories, reviews, lists, press) usually decide who gets named. Run check_ai_crawlers too.';
    return ['text' => implode("\n", $lines), 'data' => ['url' => $url, 'final_url' => $finalUrl, 'score' => $score, 'checks' => $checks, 'facts' => $facts]];
}

/* ---------- Bundled knowledge ---------- */

function data_dir(): string { return __DIR__ . '/data'; }

function tool_playbook(string $engine): array {
    $engine = strtolower(trim($engine));
    if (!isset(PLAYBOOKS[$engine])) { throw new RuntimeException('engine must be one of: ' . implode(', ', array_keys(PLAYBOOKS))); }
    $file = data_dir() . '/skills/' . PLAYBOOKS[$engine] . '.md';
    if (!is_file($file)) { throw new RuntimeException('Playbook file missing on server'); }
    $md = (string)file_get_contents($file);
    $md = preg_replace('/^---.*?---\s*/s', '', $md, 1);
    return ['text' => $md . "\n\nSource: https://github.com/irepairanywhere/geo-researcher/tree/main/skills/" . PLAYBOOKS[$engine], 'data' => ['engine' => $engine, 'skill' => PLAYBOOKS[$engine], 'markdown' => $md]];
}

function tool_evidence(string $query): array {
    $file = data_dir() . '/EVIDENCE.md';
    if (!is_file($file)) { throw new RuntimeException('Evidence file missing on server'); }
    $md = (string)file_get_contents($file);
    $query = trim($query);
    if ($query === '') {
        return ['text' => $md, 'data' => ['query' => '', 'matches' => null]];
    }
    $terms = array_filter(preg_split('/\s+/', strtolower($query)));
    $header = []; $rows = [];
    foreach (preg_split('/\r\n|\n/', $md) as $line) {
        if (!str_starts_with(trim($line), '|')) { continue; }
        if (!$header) { $header[] = $line; continue; }
        if (preg_match('/^\|\s*-+/', trim($line))) { $header[] = $line; continue; }
        $l = strtolower($line);
        $hit = true;
        foreach ($terms as $t) { if (!str_contains($l, $t)) { $hit = false; break; } }
        if ($hit) { $rows[] = $line; }
    }
    if (!$rows) {
        foreach (preg_split('/\r\n|\n/', $md) as $line) {
            $l = strtolower($line);
            foreach ($terms as $t) { if (str_contains($l, $t)) { $rows[] = $line; break; } }
        }
        $text = $rows ? "Lines mentioning \"{$query}\":\n" . implode("\n", array_slice($rows, 0, 40)) : "No evidence entries match \"{$query}\". Call get_evidence with an empty query for the full table.";
    } else {
        $text = "Evidence matching \"{$query}\" (grades: official, data, practitioner, rumor):\n" . implode("\n", array_slice($header, 0, 2)) . "\n" . implode("\n", array_slice($rows, 0, 40));
    }
    return ['text' => $text . "\n\nFull table: https://github.com/irepairanywhere/geo-researcher/blob/main/EVIDENCE.md", 'data' => ['query' => $query, 'matches' => count($rows)]];
}
