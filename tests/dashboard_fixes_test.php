<?php
/**
 * Checks the PR review fixes: ON AIR rules, log timezone, and a collector
 * database that does not match the expected schema.
 */
define('TIMEZONE', 'UTC');
define('LOG_TIMEZONE', 'UTC');

$badDb = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ysf-dash-collector-bad.sqlite';
if (file_exists($badDb)) {
    unlink($badDb);
}
if (class_exists('SQLite3')) {
    $db = new SQLite3($badDb);
    $db->exec('CREATE TABLE note (id INTEGER)');
    $db->close();
    define('COLLECTOR_DB', $badDb);
}

require __DIR__ . '/../include/tools.php';
require __DIR__ . '/../include/functions.php';

function check($cond, $message) {
    if (!$cond) {
        fwrite(STDERR, "FAIL: " . $message . "\n");
        exit(1);
    }
}

function logLine($ts, $msg) {
    return 'M: ' . $ts . '.000 ' . $msg . "\n";
}

function onAir($payload) {
    $out = array();
    foreach ($payload['gateways'] as $gw) {
        if (!empty($gw['on_air'])) {
            $out[] = $gw['callsign'] . ':' . $gw['on_air_of'] . ':' . $gw['dgid'];
        }
    }
    sort($out);
    return $out;
}

$ts = '2026-12-13 22:00:00';
$utc = new DateTime($ts, new DateTimeZone('UTC'));
check(logStampToUnix($ts) === $utc->getTimestamp(), 'log stamp uses LOG_TIMEZONE');
check(logStampToUnix('not-a-stamp') === false, 'bad stamp does not throw');

$now = logStampToUnix($ts) + 5;

$ambiguous = buildDashboardPayload(array(
    logLine($ts, 'Adding CALL (1.1.1.1:42000) DG-ID 10'),
    logLine($ts, 'Adding CALL (2.2.2.2:42000) DG-ID 20'),
    logLine($ts, '<0000001> Received data from M0ABC to ALL at CALL'),
), 20, $now);
check(onAir($ambiguous) === array(), 'two rooms and an unknown DG-ID mark nobody, got ' . json_encode(onAir($ambiguous)));
check(isset($ambiguous['tx_streams'][0]) && $ambiguous['tx_streams'][0]['dgid'] === null, 'ambiguous stream DG-ID stays empty');
check($ambiguous['tx_streams'][0]['source'] === 'M0ABC', 'raw callsign remains when GDPR is off');

$single = buildDashboardPayload(array(
    logLine($ts, 'Adding CALL (1.1.1.1:42000) DG-ID 10'),
    logLine($ts, '<0000002> Received data from M0ABC to ALL at CALL'),
), 20, $now);
check(onAir($single) === array('CALL:1:10'), 'one connection is on air, got ' . json_encode(onAir($single)));

$sameRoom = buildDashboardPayload(array(
    logLine($ts, 'Adding CALL (1.1.1.1:42000) DG-ID 10'),
    logLine($ts, 'Adding CALL (2.2.2.2:42000) DG-ID 10'),
    logLine($ts, '<0000003> Received data from M0ABC to ALL at CALL'),
), 20, $now);
check(onAir($sameRoom) === array('CALL:2:10', 'CALL:2:10'), 'same room is 1 of 2, got ' . json_encode(onAir($sameRoom)));

$addressed = buildDashboardPayload(array(
    logLine($ts, 'Adding CALL (1.1.1.1:42000) DG-ID 10'),
    logLine($ts, 'Adding CALL (2.2.2.2:42000) DG-ID 20'),
    logLine($ts, '<0000004> Received data from M0ABC to ALL at CALL'),
    logLine($ts, '<0000004> Gateway address 1.1.1.1:42000'),
), 20, $now);
check(onAir($addressed) === array('CALL:1:10'), 'gateway address marks one connection, got ' . json_encode(onAir($addressed)));

$longStart = '2026-12-13 22:00:00';
$longLater = '2026-12-13 22:04:00';
$longNow = logStampToUnix($longLater) + 5;
$long = buildDashboardPayload(array(
    logLine($longStart, 'Adding CALL (1.1.1.1:42000) DG-ID 10'),
    logLine($longStart, '<0000006> Received data from M0ABC to ALL at CALL'),
    logLine($longLater, '<0000006> Received data from M0ABC to ALL at CALL'),
), 20, $longNow);
check(count($long['tx_streams']) === 1, 'a QSO longer than 180 seconds stays on air while data is still arriving');
check($long['tx_streams'][0]['duration'] >= 240, 'duration is counted from the start of the QSO');

$onlyStart = buildDashboardPayload(array(
    logLine($longStart, 'Adding CALL (1.1.1.1:42000) DG-ID 10'),
    logLine($longStart, '<0000007> Received data from M0ABC to ALL at CALL'),
), 20, $longNow);
check(count($onlyStart['tx_streams']) === 0, 'silence longer than 180 seconds clears the TX card');

$staleAt = logStampToUnix('2026-12-13 20:00:00');
$stale = buildDashboardPayload(array(
    logLine('2026-12-13 20:00:00', 'Adding ONLY (9.9.9.9:42000) DG-ID 4'),
    logLine('2026-12-13 20:00:00', '<0000005> Received data from M0ABC to ALL at ONLY'),
), 20, $staleAt + 10000);
check(count($stale['tx_streams']) === 0, 'a transmission older than 180 seconds is not on air');

if (defined('COLLECTOR_DB')) {
    check(strpos(getCollectorStatus(), 'database error') === 0, 'unexpected collector schema is reported, got ' . getCollectorStatus());
    check(isset($ambiguous['gateways']), 'dashboard payload is still built when collector3 cannot be read');
}

echo "ok\n";
