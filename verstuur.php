<?php
// Receives the "Plan een adviesgesprek" form from index.html and mails it to info@vgeeitsbv.nl.
// Answers with JSON: 200 when PHP's mail() accepted the message, 4xx for bad input, 5xx when sending failed.
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');

const TO   = 'info@vgeeitsbv.nl';
const FROM = 'website@vgeeitsbv.nl';

function answer(int $code, string $msg): void {
    http_response_code($code);
    echo json_encode(['ok' => $code === 200, 'message' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') answer(405, 'Alleen POST.');

// a field people never see: a bot that fills it gets a quiet 200 and no mail
if (trim((string)($_POST['website'] ?? '')) !== '') answer(200, 'Verstuurd.');

// one line, no control characters, at most $max characters
function line(string $key, int $max): string {
    $v = trim((string)($_POST[$key] ?? ''));
    $v = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v) ?? '';
    return mb_substr($v, 0, $max);
}

$naam       = line('naam', 120);
$corporatie = line('corporatie', 160);
$email      = line('email', 200);
$bericht    = trim(mb_substr((string)($_POST['bericht'] ?? ''), 0, 5000));
$bericht    = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', '', $bericht) ?? '';

if ($naam === '' || $corporatie === '' || $bericht === '') answer(422, 'Vul alle velden in.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) answer(422, 'Vul een geldig e-mailadres in.');

$subject = 'Adviesgesprek aangevraagd: ' . $corporatie;
$body = "Nieuwe aanvraag via vgeeitsbv.nl\n\n"
      . "Naam:        $naam\n"
      . "Corporatie:  $corporatie\n"
      . "E-mail:      $email\n\n"
      . "Waar gaat het over:\n$bericht\n";

$headers = [
    'From: VgeeITS website <' . FROM . '>',
    'Reply-To: ' . $email,
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
];

$sent = mail(TO, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers), '-f' . FROM);
if (!$sent) answer(502, 'Niet verstuurd.');
answer(200, 'Verstuurd.');
