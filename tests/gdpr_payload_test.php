<?php
define('TIMEZONE', 'UTC');
define('LOG_TIMEZONE', 'UTC');
define('GDPR', true);
define('SHOWQRZ', true);

require __DIR__ . '/../include/tools.php';
require __DIR__ . '/../include/functions.php';

function logLine($ts, $msg) {
    return 'M: ' . $ts . '.000 ' . $msg . "\n";
}

$ts = '2026-12-13 22:00:00';
$now = logStampToUnix($ts) + 5;
$payload = buildDashboardPayload(array(
    logLine($ts, 'Adding GATEWAY (1.1.1.1:42000) DG-ID 10'),
    logLine($ts, '<0000001> Received data from M0ABC to ALL at GATEWAY'),
), 20, $now);

$tx = $payload['tx_streams'][0];
if ($tx['source'] !== 'M0A***' || $tx['gateway'] !== 'GAT***' || isset($tx['qrz_link']) || isset($tx['lat'])) {
    fwrite(STDERR, "FAIL: GDPR payload still exposes a callsign or a QRZ link: " . json_encode($tx) . "\n");
    exit(1);
}
if ($payload['gateways'][0]['callsign'] !== 'GAT***') {
    fwrite(STDERR, "FAIL: gateway callsign was not masked\n");
    exit(1);
}
echo "ok\n";
