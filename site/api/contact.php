<?php
/**
 * Moyasys Controls — inquiry form handler (Phase 1).
 * Validates input, checks spam controls and CAPTCHA, stores the inquiry,
 * emails the team via authenticated SMTP and sends the visitor an acknowledgement.
 * Built by MEX AI.
 */
declare(strict_types=1);
date_default_timezone_set('Asia/Riyadh');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

require __DIR__ . '/lib/PHPMailer/Exception.php';
require __DIR__ . '/lib/PHPMailer/PHPMailer.php';
require __DIR__ . '/lib/PHPMailer/SMTP.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function respond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, ['ok' => false, 'code' => 'method']);
}

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    error_log('[moyasys-form] config.php missing');
    respond(500, ['ok' => false, 'code' => 'config']);
}
$cfg = require $configFile;

// ---------- Origin check (blocks forms posted from other websites) ----------
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin === '' && !empty($_SERVER['HTTP_REFERER'])) {
    $p = parse_url($_SERVER['HTTP_REFERER']);
    $origin = ($p['scheme'] ?? '') . '://' . ($p['host'] ?? '') . (isset($p['port']) ? ':' . $p['port'] : '');
}
if ($origin !== '' && !in_array($origin, $cfg['allowed_origins'], true)) {
    respond(403, ['ok' => false, 'code' => 'origin']);
}

// ---------- Storage ----------
$store = rtrim($cfg['storage_dir'], '/');
if (!is_dir($store) && !mkdir($store, 0750, true) && !is_dir($store)) {
    error_log('[moyasys-form] cannot create storage dir');
    respond(500, ['ok' => false, 'code' => 'storage']);
}

// ---------- Helpers ----------
function field(string $name, int $max): string
{
    $v = $_POST[$name] ?? '';
    if (!is_string($v)) return '';
    $v = trim(str_replace("\0", '', $v));
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    return mb_substr($v, 0, $max);
}
function oneLine(string $v): string
{
    return trim(preg_replace('/[\r\n]+/', ' ', $v) ?? '');
}

$lang    = field('lang', 2) === 'ar' ? 'ar' : 'en';
$types   = ['expert', 'quote', 'general', 'partner'];
$areas   = ['water', 'flow', 'marine', 'industrial', 'control', 'environmental', 'other', ''];
$type    = in_array(field('type', 20), $types, true) ? field('type', 20) : 'general';
$area    = in_array(field('area', 20), $areas, true) ? field('area', 20) : '';
$name    = oneLine(field('name', 120));
$company = oneLine(field('company', 160));
$email   = oneLine(field('email', 160));
$phone   = oneLine(field('phone', 25));
$country = oneLine(field('country', 60));
$message = field('message', 4000);
$consent = field('consent', 1) === '1';

// ---------- Spam controls ----------
$ip     = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
$ipHash = hash('sha256', $ip . '|moyasys');   // IP is never stored in plain text

// 1. Honeypot: real visitors never see or fill this field
if (field('website', 200) !== '') {
    respond(200, ['ok' => true]);   // pretend success so bots learn nothing
}
// 2. Submitted too quickly
$ts = (int) field('ts', 20);
if ($ts > 0 && (time() * 1000 - $ts) < ($cfg['min_seconds'] * 1000)) {
    respond(200, ['ok' => true]);
}
// 3. Rate limit per IP
$rateFile = $store . '/rate.json';
$now = time();
$fh = fopen($rateFile, 'c+');
if ($fh && flock($fh, LOCK_EX)) {
    $rates = json_decode(stream_get_contents($fh) ?: '{}', true) ?: [];
    $window = $cfg['rate_window_min'] * 60;
    foreach ($rates as $k => $list) {
        $rates[$k] = array_values(array_filter($list, fn($t) => $t > $now - $window));
        if (!$rates[$k]) unset($rates[$k]);
    }
    if (count($rates[$ipHash] ?? []) >= $cfg['rate_limit']) {
        flock($fh, LOCK_UN); fclose($fh);
        respond(429, ['ok' => false, 'code' => 'rate']);
    }
    $rates[$ipHash][] = $now;
    ftruncate($fh, 0); rewind($fh);
    fwrite($fh, json_encode($rates));
    flock($fh, LOCK_UN); fclose($fh);
}

// ---------- Validation ----------
if ($name === '')     respond(422, ['ok' => false, 'field' => 'name', 'code' => 'required']);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) respond(422, ['ok' => false, 'field' => 'email', 'code' => 'email']);
if (!preg_match('/^\+?[0-9\s\-()]{7,20}$/', $phone)) respond(422, ['ok' => false, 'field' => 'phone', 'code' => 'phone']);
if ($message === '')  respond(422, ['ok' => false, 'field' => 'message', 'code' => 'required']);
if (!$consent)        respond(422, ['ok' => false, 'field' => 'consent', 'code' => 'consent']);

// ---------- CAPTCHA (Cloudflare Turnstile) ----------
if (!empty($cfg['turnstile_secret'])) {
    $token = field('cf-turnstile-response', 2048);
    if ($token === '') respond(422, ['ok' => false, 'field' => 'captcha', 'code' => 'captcha']);
    $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_POSTFIELDS => http_build_query(['secret' => $cfg['turnstile_secret'], 'response' => $token, 'remoteip' => $ip]),
    ]);
    $res = json_decode((string) curl_exec($ch), true);
    curl_close($ch);
    if (empty($res['success'])) respond(422, ['ok' => false, 'field' => 'captcha', 'code' => 'captcha']);
}

// ---------- Store the inquiry (so nothing is lost even if email fails) ----------
$labels = [
    'type' => ['expert' => 'Talk to an Expert', 'quote' => 'Request a Quote', 'general' => 'General Inquiry', 'partner' => 'Partnership / Supplier'],
    'area' => ['water' => 'Water Quality Monitoring', 'flow' => 'Flow & Hydrology', 'marine' => 'Marine & Coastal Monitoring',
               'industrial' => 'Industrial Process Solutions', 'control' => 'Control & Automation Systems',
               'environmental' => 'Environmental Monitoring', 'other' => 'Other / Not sure', '' => '—'],
];
$ref = strtoupper(date('ymd') . '-' . substr(bin2hex(random_bytes(3)), 0, 5));
$record = [
    'ref' => $ref, 'time' => date('c'), 'lang' => $lang, 'type' => $type, 'area' => $area,
    'name' => $name, 'company' => $company, 'email' => $email, 'phone' => $phone, 'country' => $country,
    'message' => $message, 'ip_hash' => substr($ipHash, 0, 16), 'mail' => 'pending',
];
file_put_contents($store . '/inquiries-' . date('Y-m') . '.jsonl',
    json_encode($record, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);

// ---------- Email ----------
function mailer(array $cfg): PHPMailer
{
    $m = new PHPMailer(true);
    $m->CharSet = 'UTF-8';
    $m->isSMTP();
    $m->Host = $cfg['smtp']['host'];
    $m->Port = (int) $cfg['smtp']['port'];
    $m->SMTPAuth = true;
    $m->Username = $cfg['smtp']['username'];
    $m->Password = $cfg['smtp']['password'];
    $m->SMTPSecure = $cfg['smtp']['secure'] === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
    $m->Timeout = 15;
    $m->setFrom($cfg['from_email'], $cfg['from_name']);
    return $m;
}
$h = fn(string $s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

$rows = [
    'Reference' => $ref, 'Inquiry type' => $labels['type'][$type], 'Solution area' => $labels['area'][$area],
    'Name' => $name, 'Company' => $company ?: '—', 'Email' => $email, 'Phone / WhatsApp' => $phone, 'Country' => $country ?: '—',
    'Page language' => $lang === 'ar' ? 'Arabic' : 'English', 'Received' => date('d M Y, H:i T'),
];
$table = '';
foreach ($rows as $k => $v) {
    $table .= '<tr><td style="padding:8px 12px;background:#f3f6fa;font-weight:600;width:170px">' . $h($k) .
              '</td><td style="padding:8px 12px">' . $h($v) . '</td></tr>';
}
$internalHtml = '<div style="font-family:Arial,sans-serif;font-size:14px;color:#16202c">'
    . '<h2 style="color:#0d2540;margin:0 0 12px">New website inquiry: ' . $h($labels['type'][$type]) . '</h2>'
    . '<table style="border-collapse:collapse;border:1px solid #dbe3ec">' . $table . '</table>'
    . '<h3 style="color:#0d2540;margin:18px 0 6px">Message</h3>'
    . '<div style="white-space:pre-wrap;border:1px solid #dbe3ec;padding:12px;border-radius:6px" dir="auto">' . $h($message) . '</div>'
    . '<p style="color:#5a6676;font-size:12px;margin-top:16px">Reply to this email to answer the customer directly.</p></div>';
$internalText = "New website inquiry\n\n";
foreach ($rows as $k => $v) $internalText .= "$k: $v\n";
$internalText .= "\nMessage:\n$message\n";

$sent = false;
$error = '';
if (($cfg['transport'] ?? 'smtp') === 'log') {
    file_put_contents($store . '/mail-log.txt', "=== $ref ===\n$internalText\n", FILE_APPEND | LOCK_EX);
    $sent = true;
} else {
    try {
        $m = mailer($cfg);
        $to = array_filter(array_map('trim', explode(',', $cfg['recipients'][$type] ?? $cfg['recipients']['general'])));
        foreach ($to as $addr) $m->addAddress($addr);
        $m->addReplyTo($email, $name);
        $m->Subject = '[Website] ' . $labels['type'][$type] . ' – ' . $name . ($company ? " ($company)" : '') . " – $ref";
        $m->isHTML(true);
        $m->Body = $internalHtml;
        $m->AltBody = $internalText;
        $m->send();
        $sent = true;

        if (!empty($cfg['auto_reply'])) {
            $a = mailer($cfg);
            $a->addAddress($email, $name);
            $a->addReplyTo($to[0] ?? $cfg['from_email'], 'Moyasys Controls');
            $a->Subject = 'We received your inquiry | تم استلام استفسارك – ' . $ref;
            $a->isHTML(true);
            $a->Body = '<div style="font-family:Arial,sans-serif;font-size:15px;color:#16202c;line-height:1.6">'
                . '<p>Dear ' . $h($name) . ',</p>'
                . '<p>Thank you for contacting Moyasys Controls. We have received your inquiry (reference <b>' . $ref . '</b>) and an engineer will contact you within one business day.</p>'
                . '<p>Kind regards,<br>Moyasys Controls</p><hr style="border:0;border-top:1px solid #dbe3ec;margin:20px 0">'
                . '<div dir="rtl" style="text-align:right;font-family:Tahoma,Arial,sans-serif"><p>عزيزي/عزيزتي ' . $h($name) . '،</p>'
                . '<p>شكرًا لتواصلك مع Moyasys Controls. تم استلام استفسارك (رقم المرجع <b>' . $ref . '</b>) وسيتواصل معك أحد مهندسينا خلال يوم عمل واحد.</p>'
                . '<p>مع أطيب التحيات،<br>Moyasys Controls</p></div></div>';
            $a->AltBody = "Thank you for contacting Moyasys Controls. Your reference is $ref. An engineer will contact you within one business day.\n\n"
                . "شكرًا لتواصلك مع Moyasys Controls. رقم المرجع $ref. سيتواصل معك أحد مهندسينا خلال يوم عمل واحد.";
            try { $a->send(); } catch (MailException $e) { error_log('[moyasys-form] auto-reply failed: ' . $a->ErrorInfo); }
        }
    } catch (MailException $e) {
        $error = isset($m) ? $m->ErrorInfo : $e->getMessage();
        error_log('[moyasys-form] internal mail failed (' . $ref . '): ' . $error);
    }
}

file_put_contents($store . '/inquiries-' . date('Y-m') . '.jsonl',
    json_encode(['ref' => $ref, 'mail' => $sent ? 'sent' : 'failed', 'error' => $error], JSON_UNESCAPED_UNICODE) . "\n",
    FILE_APPEND | LOCK_EX);

// The inquiry is saved either way, so the visitor sees success; the team is alerted in the server log if mail failed.
respond(200, ['ok' => true, 'ref' => $ref]);
