<?php
declare(strict_types=1);

// ============================================================
// Contactformulier handler
// Pas het e-mailadres hieronder aan naar jouw eigen adres.
// ============================================================
define('TO_EMAIL',   'info@martnl.nl');
define('FROM_EMAIL', 'noreply@martnl.nl');
define('SITE_NAME',  'martnl.nl');

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$raw  = file_get_contents('php://input');
$body = json_decode($raw, true);

if (!$body) {
    http_response_code(400);
    echo json_encode(['error' => 'Ongeldige aanvraag']);
    exit;
}

// Valideren en opschonen
$naam    = trim(strip_tags((string) ($body['naam']    ?? '')));
$email   = trim((string) ($body['email']   ?? ''));
$bedrijf = trim(strip_tags((string) ($body['bedrijf'] ?? '')));
$bericht = trim(strip_tags((string) ($body['bericht'] ?? '')));

if (!$naam || !$bericht) {
    http_response_code(400);
    echo json_encode(['error' => 'Naam en bericht zijn verplicht']);
    exit;
}

$email = filter_var($email, FILTER_VALIDATE_EMAIL);
if (!$email) {
    http_response_code(400);
    echo json_encode(['error' => 'Ongeldig e-mailadres']);
    exit;
}

// Velden begrenzen
$naam    = mb_substr($naam,    0, 100);
$bedrijf = mb_substr($bedrijf, 0, 100);
$bericht = mb_substr($bericht, 0, 5000);

// E-mail opbouwen
$subject = '=?UTF-8?B?' . base64_encode('Nieuw contactverzoek van ' . $naam) . '?=';

$body_text = implode("\n", [
    'Nieuw bericht via ' . SITE_NAME,
    str_repeat('-', 40),
    'Naam:    ' . $naam,
    'E-mail:  ' . $email,
    'Bedrijf: ' . ($bedrijf ?: '—'),
    '',
    'Bericht:',
    $bericht,
    str_repeat('-', 40),
    'Verstuurd op: ' . date('d-m-Y H:i'),
]);

$headers = implode("\r\n", [
    'From: ' . SITE_NAME . ' <' . FROM_EMAIL . '>',
    'Reply-To: ' . $naam . ' <' . $email . '>',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
    'MIME-Version: 1.0',
    'X-Mailer: PHP/' . phpversion(),
]);

if (mail(TO_EMAIL, $subject, $body_text, $headers)) {
    echo json_encode(['ok' => true]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'E-mail kon niet worden verzonden']);
}
