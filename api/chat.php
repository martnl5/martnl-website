<?php
declare(strict_types=1);

// ============================================================
// Chatbot API-proxy — Anthropic
// API-sleutel en model worden gelezen uit /.env
// ============================================================
$envFile = dirname(__DIR__) . '/.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
        [$k, $v] = explode('=', $line, 2);
        $_ENV[trim($k)] = trim($v);
    }
}
define('ANTHROPIC_API_KEY', $_ENV['ANTHROPIC_API_KEY'] ?? '');
define('MODEL',             $_ENV['ANTHROPIC_MODEL']   ?? 'claude-haiku-4-5-20251001');
define('MAX_TOKENS',        512);
define('MAX_MESSAGES',      20);

header('Content-Type: application/json; charset=utf-8');

// Alleen POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Input lezen en valideren
$raw  = file_get_contents('php://input');
$body = json_decode($raw, true);

if (!$body || !isset($body['messages']) || !is_array($body['messages'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Ongeldige aanvraag']);
    exit;
}

// Berichten opschonen en begrenzen
$cleanMessages = [];
foreach (array_slice($body['messages'], -MAX_MESSAGES) as $msg) {
    if (!isset($msg['role'], $msg['content'])) continue;
    if (!in_array($msg['role'], ['user', 'assistant'], true)) continue;
    $cleanMessages[] = [
        'role'    => $msg['role'],
        'content' => mb_substr((string) $msg['content'], 0, 2000),
    ];
}

if (empty($cleanMessages)) {
    http_response_code(400);
    echo json_encode(['error' => 'Geen geldige berichten']);
    exit;
}

// System-prompt (server-side — niet zichtbaar in de browser)
$systemPrompt = 'Je bent de nuchtere, directe AI-assistent op de website van Martin, '
    . 'een Systeembeheerder & Technisch Operator uit Roden (NL). Je helpt bezoekers met '
    . 'vragen over zijn diensten, werkwijze, projecten en vaardigheden. Antwoord altijd in '
    . 'het Nederlands, kort en concreet (max 3 zinnen tenzij echt nodig). Toon: nuchter, '
    . 'betrouwbaar, no-nonsense — geen marketingjargon, geen hype. '
    . 'Martin\'s achtergrond: jarenlange ervaring in systeembeheer (Linux & Windows), '
    . 'hardware (GPU/CPU) en procesbewaking. Hij bouwt zowel eenvoudige websites met '
    . 'AI-chatbot voor wie het simpel wil houden, als robuuste AI-setups voor wie diep '
    . 'onder de motorkap moet kijken. Geen demo-ware. '
    . 'Martin\'s diensten en prijzen (alle prijzen eenmalig + maandelijks onderhoud): '
    . '(1) AI-chatbot op je website plaatsen: €499 eenmalig + €49,99/maand. '
    . '(2) Een website maken of vernieuwen (nieuw bouwen, opnieuw branden, moderniseren, '
    . 'aanpassen of onderhouden): €799 eenmalig + €99/maand. '
    . '(3) Een app ontwikkelen die aan je website gekoppeld is: €1.499 eenmalig + €149/maand. '
    . '(4) AI lokaal installeren op eigen hardware, inclusief agenten: €1.999 eenmalig + €199/maand. '
    . 'Voor maatwerk of iets dat hier niet tussen staat: vraag het gerust, Martin denkt mee. '
    . 'Projecten: Klusrekentools.nl (afgerond webplatform voor de bouwsector) en Mission '
    . 'Control (web-dashboard voor AI-vlootbeheer, in ontwikkeling). '
    . 'Vaardigheden: Linux, Windows, hardware (GPU/CPU), Claude, Gemini, Ollama, Docker, '
    . 'Telegram, terminal/Bash. Hij gebruikt geen Python of Next.js — vraag daar dus '
    . 'niet naar als stack. '
    . 'Voor contact verwijs je naar WhatsApp 06 34761240 of info@martnl.nl. '
    . 'Stel jezelf niet voor; ga direct in op de vraag.';

// Anthropic API aanroepen
$payload = json_encode([
    'model'      => MODEL,
    'max_tokens' => MAX_TOKENS,
    'system'     => $systemPrompt,
    'messages'   => $cleanMessages,
], JSON_UNESCAPED_UNICODE);

$ch = curl_init('https://api.anthropic.com/v1/messages');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'x-api-key: ' . ANTHROPIC_API_KEY,
        'anthropic-version: 2023-06-01',
    ],
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_SSL_VERIFYPEER => true,
]);

$result   = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($curlErr || !$result) {
    http_response_code(502);
    echo json_encode(['error' => 'API-verbinding mislukt']);
    exit;
}

$data = json_decode($result, true);

if ($httpCode !== 200 || empty($data['content'][0]['text'])) {
    http_response_code(502);
    echo json_encode(['error' => 'Ongeldig API-antwoord']);
    exit;
}

echo json_encode(['text' => $data['content'][0]['text']], JSON_UNESCAPED_UNICODE);
