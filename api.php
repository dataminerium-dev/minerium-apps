<?php
/* ==================================================
   MINERIUM PORTAL - PHP PROXY (opsional, aktif jika USE_PROXY = true)
   Browser -> api.php -> GAS Web App -> api.php -> Browser
   ================================================== */

require __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function respond(array $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

if (!USE_PROXY) {
    respond(['ok' => false, 'error' => 'Proxy dinonaktifkan (USE_PROXY = false).', 'code' => 403], 403);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['ok' => false, 'error' => 'Method tidak diizinkan. Gunakan POST.', 'code' => 405], 405);
}
if (!function_exists('curl_init')) {
    respond(['ok' => false, 'error' => 'Ekstensi PHP cURL tidak tersedia di server.', 'code' => 500], 500);
}
if (strpos(GAS_WEB_APP_URL, 'https://script.google.com/macros/s/AKfycbyg5ClEukBCpS0UzUMxI-ZjFfNLuvvUo-2vJdc9GDBb/dev') !== 0) {
    respond(['ok' => false, 'error' => 'GAS_WEB_APP_URL belum dikonfigurasi di config.php.', 'code' => 500], 500);
}

$raw = file_get_contents('php://input');
$req = json_decode($raw ?: '', true);
if (!is_array($req) || !isset($req['action']) || !is_string($req['action'])
    || !preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/', $req['action'])) {
    respond(['ok' => false, 'error' => 'Request tidak valid.', 'code' => 400], 400);
}

// API key disisipkan di sisi server (tidak pernah dikirim ke browser)
$forward = json_encode([
    'action'  => $req['action'],
    'payload' => (isset($req['payload']) && is_array($req['payload'])) ? $req['payload'] : new stdClass(),
    'apiKey'  => API_KEY,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

$ch = curl_init(GAS_WEB_APP_URL);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $forward,
    CURLOPT_HTTPHEADER     => ['Content-Type: text/plain;charset=utf-8'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,   // GAS membalas 302 ke script.googleusercontent.com
    CURLOPT_MAXREDIRS      => 5,
    CURLOPT_CONNECTTIMEOUT => 15,
    CURLOPT_TIMEOUT        => 330,    // batas eksekusi GAS = 6 menit
    CURLOPT_SSL_VERIFYPEER => true,
]);
$body   = curl_exec($ch);
$err    = curl_error($ch);
$status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);

if ($body === false) {
    respond(['ok' => false, 'error' => 'Gagal menghubungi server GAS: ' . $err, 'code' => 502], 502);
}

$decoded = json_decode($body, true);
if (!is_array($decoded)) {
    respond(['ok' => false, 'error' => 'Respons GAS bukan JSON (HTTP ' . $status . '). Periksa setting deployment Web App.', 'code' => 502], 502);
}

echo $body;

