<?php
/**
 * Collector rows must not be doubled, and a negative DG-ID without a local
 * room must not be presented as the log's guess.
 */
define('TIMEZONE', 'UTC');
define('LOG_TIMEZONE', 'UTC');

$dbPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ysf-dash-collector-match.sqlite';
if (file_exists($dbPath)) {
    unlink($dbPath);
}
if (!class_exists('SQLite3')) {
    echo "skip\n";
    exit(0);
}

$db = new SQLite3($dbPath);
$db->exec('CREATE TABLE streams (stream_id INTEGER, status TEXT, call TEXT, gw TEXT, dgid TEXT, gid_desc TEXT, latitude REAL, longitude REAL, aprs TEXT)');
$db->exec("INSERT INTO streams (stream_id, status, call, gw, dgid, gid_desc) VALUES (7, 'TX', 'M0ABC', 'CALL', '44', 'Room')");
$db->exec("INSERT INTO streams (stream_id, status, call, gw, dgid, gid_desc) VALUES (8, 'TX', 'M0DEF', 'CALL', '-5', 'local')");
$db->close();
define('COLLECTOR_DB', $dbPath);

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

$ts = '2026-12-13 22:00:00';
$now = logStampToUnix($ts) + 5;

// Stream 7 is both "status TX" and in the log id list. The second line has no id
// and must still receive DG-ID 44 from that single open row.
$matched = buildDashboardPayload(array(
    logLine($ts, 'Adding CALL (1.1.1.1:42000) DG-ID 10'),
    logLine($ts, '<0000007> Received data from M0ZZZ to ALL at OTHER'),
    logLine($ts, 'Received data from M0ABC to ALL at CALL'),
), 20, $now);

$noid = null;
foreach ($matched['tx_streams'] as $tx) {
    if ($tx['source'] === 'M0ABC') {
        $noid = $tx;
    }
}
check($noid !== null, 'log line without a stream id is still tracked');
check($noid['dgid'] === '44', 'open collector row is applied once, got ' . json_encode($noid));

// Stream 8 is a negative local-room id and this install has no local DG-ID.
// The single linked gateway would otherwise make DG-ID 10 look exact.
$negative = buildDashboardPayload(array(
    logLine($ts, 'Adding CALL (1.1.1.1:42000) DG-ID 10'),
    logLine($ts, '<0000008> Received data from M0DEF to ALL at CALL'),
), 20, $now);
$local = null;
foreach ($negative['tx_streams'] as $tx) {
    if ($tx['source'] === 'M0DEF') {
        $local = $tx;
    }
}
check($local !== null && $local['dgid'] === null && $local['dgid_uncertain'] === true, 'unresolved local room is not shown as exact, got ' . json_encode($local));

echo "ok\n";
