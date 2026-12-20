<?php
/**
 * YSFReflector-Dashboard2 - Core Functions
 * Functions for reading and parsing YSFReflector logs
 * Copyright (C) 2025-2026  Shane Daley, M0VUB Aka. ShaYmez
 */

// Constants for log parsing
define('MAX_CALLSIGN_LENGTH', 11);
define('FROM_KEYWORD_OFFSET', 5); // Length of "from "
define('TO_KEYWORD_OFFSET', 5);   // Correct offset for callsign extraction
define('TX_TIMEOUT', 180);        // seconds a stream without end marker is still shown as on the air

function getYSFReflectorVersion() {
    $filename = YSFREFLECTORPATH."/YSFReflector";
    // Validate that the path exists and is executable
    if (!file_exists($filename) || !is_executable($filename)) {
        return getYSFReflectorFileVersion();
    }
    exec(escapeshellcmd($filename)." -v 2>&1", $output);
    if (isset($output[0]) && !startsWith(substr($output[0],21,8),"20")) {
        return getYSFReflectorFileVersion();
    } else {
        return isset($output[0]) ? substr($output[0],21,8)." (compiled ".getYSFReflectorFileVersion().")" : "Unknown";
    }
}

function getYSFReflectorFileVersion() {
    $filename = YSFREFLECTORPATH."/YSFReflector";
    if (file_exists($filename)) {
        return date("d M Y", filectime($filename));
    }
    return "Unknown";
}

function getGitVersion(){
    if (file_exists(".git")) {
        exec("git rev-parse --short HEAD", $output);
        if (isset($output[0]) && !empty($output[0])) {
            $commitHash = htmlspecialchars($output[0], ENT_QUOTES, 'UTF-8');
            return 'GitID #<a href="https://github.com/ShaYmez/YSFReflector-Dashboard2/commit/'.$commitHash.'" target="_blank">'.$commitHash.'</a>';
        }
        return 'GitID unknown';
    } else {
        return 'GitID unknown';
    }
}

function getYSFReflectorConfig() {
    $conf = array();
    $configPath = YSFREFLECTORINIPATH."/".YSFREFLECTORINIFILENAME;
    
    // Check if file exists and is readable
    if (!file_exists($configPath)) {
        error_log("YSFReflector config file not found: " . $configPath);
        return $conf;
    }
    
    if (!is_readable($configPath)) {
        error_log("YSFReflector config file not readable: " . $configPath);
        return $conf;
    }
    
    if ($configs = fopen($configPath, 'r')) {
        while ($config = fgets($configs)) {
            array_push($conf, trim ( $config, " \t\n\r\0\x0B"));
        }
        fclose($configs);
    }
    return $conf;
}

function getConfigItem($section, $key, $configs) {
    if (empty($configs) || !is_array($configs)) {
        return '';
    }
    
    // Validate and sanitize section and key parameters
    // Only allow alphanumeric characters, underscores, and hyphens
    if (!is_string($section) || !is_string($key)) {
        return '';
    }
    
    // Remove any characters that could be used for injection
    $section = preg_replace('/[^a-zA-Z0-9_-]/', '', $section);
    $key = preg_replace('/[^a-zA-Z0-9_-]/', '', $key);
    
    if (empty($section) || empty($key)) {
        return '';
    }
    
    $sectionIndex = array_search("[" . $section . "]", $configs);
    if ($sectionIndex === false) {
        return '';
    }
    
    $sectionpos = $sectionIndex + 1;
    $len = count($configs);
    
    while($sectionpos < $len) {
        if (startsWith($configs[$sectionpos],"[")) {
            return '';
        }
        if (startsWith($configs[$sectionpos], $key."=")) {
            return substr($configs[$sectionpos], strlen($key) + 1);
        }
        $sectionpos++;
    }
    return '';
}

/**
 * Resolve the reflector log file for dated G4KLX/pYSF logs, logrotate (PREFIX.log),
 * or the newest PREFIX-*.log. Do not glob PREFIX*.log — that would match
 * other FileRoot names in the same directory (e.g. YSFReflector2350).
 */
function resolveReflectorLogFile($logDir, $logPrefix) {
    $logDir = rtrim($logDir, "/\\");
    $dated = $logDir . "/" . $logPrefix . "-" . date("Y-m-d") . ".log";
    if (is_readable($dated)) {
        return $dated;
    }
    $plain = $logDir . "/" . $logPrefix . ".log";
    if (is_readable($plain)) {
        return $plain;
    }
    $matches = glob($logDir . "/" . $logPrefix . "-*.log");
    if ($matches) {
        usort($matches, function ($a, $b) {
            return filemtime($b) - filemtime($a);
        });
        foreach ($matches as $file) {
            if (is_readable($file)) {
                return $file;
            }
        }
    }
    return $dated;
}

function getYSFReflectorLog() {
    $logPath = resolveReflectorLogFile(YSFREFLECTORLOGPATH, YSFREFLECTORLOGPREFIX);
    $logLines = array();
    if (file_exists($logPath) && is_readable($logPath)) {
        if ($log = fopen($logPath, 'r')) {
            while ($logLine = fgets($log)) {
                if (startsWith($logLine, "M:")) {
                    array_push($logLines, $logLine);
                }
            }
            fclose($log);
        }
    }
    return $logLines;
}

function getLastHeard($logLines, $dgidByStream = array(), $geoByStream = array()) {
    //returns last heard list from log
    $lastHeard = array();
    $heardCalls = array();
    $heardList = getHeardList($logLines, $dgidByStream, $geoByStream);
    foreach ($heardList as $listElem) {
        if(array_search($listElem[1], $heardCalls) === false) {
            array_push($heardCalls, $listElem[1]);
            array_push($lastHeard, $listElem);
        }
    }
    return $lastHeard;
}

function isNoiseLogLine($logLine) {
    return (strpos($logLine,"Data from") !== false || strpos($logLine,"Received command") !== false || 
            strpos($logLine,"blocked") !== false || strpos($logLine,"Reload the Blacklist from File") !== false || 
            strpos($logLine,"YSF server status enquiry from") !== false);
}

function isYSFTransmissionLine($logLine) {
    if (isNoiseLogLine($logLine) || isTransmissionEndLine($logLine)) {
        return false;
    }
    return (strpos($logLine, "Received data from") !== false
        || strpos($logLine, "Received RF data from") !== false
        || strpos($logLine, "Received network data from") !== false
        || strpos($logLine, "Transmission from") !== false);
}

function sanitizeYSFTarget($target) {
    $target = trim($target);
    if ($target === '' || strpos($target, '*') !== false || stripos($target, 'FICH') !== false) {
        return 'ALL';
    }
    return $target;
}

function isTransmissionEndLine($logLine) {
    return (strpos($logLine,"end of") !== false || strpos($logLine,"watchdog has expired") !== false || 
            strpos($logLine,"ended RF data") !== false || strpos($logLine,"ended network") !== false);
}

function getHeardList($logLines, $dgidByStream = array(), $geoByStream = array()) {
    $heardList = array();
    $dttxend = "";
    foreach ($logLines as $logLine) {
        if (!isYSFTransmissionLine($logLine)) {
            if (isTransmissionEndLine($logLine)) {
                $txend = substr($logLine, 3, 19);
                try {
                    $dttxend = new DateTime($txend);
                } catch (Exception $e) {
                    $dttxend = "";
                }
            }
            continue;
        }

        $fromPos = strpos($logLine, "from");
        $toPos = strpos($logLine, " to ");
        $atPos = strpos($logLine, " at ");

        if ($fromPos !== false && $toPos !== false && $atPos !== false && $toPos > $fromPos && $atPos > $toPos) {
            $duration = "transmitting";
            $timestamp = substr($logLine, 3, 19);
            try {
                $dttimestamp = new DateTime($timestamp);
                if ($dttxend !== "") {
                    $duration = $dttimestamp->diff($dttxend)->format("%s");
                }
            } catch (Exception $e) {
                $duration = "";
            }

            $callsign = trim(substr($logLine, $fromPos + FROM_KEYWORD_OFFSET, $toPos - $fromPos - TO_KEYWORD_OFFSET));
            $target = sanitizeYSFTarget(substr($logLine, $toPos + 4, $atPos - $toPos - 4));
            $gateway = substr($logLine, $atPos + 4);
            if (strpos($gateway, "FICH") !== false) {
                $gateway = substr($gateway, 0, strpos($gateway, "FICH"));
            }
            $gateway = trim($gateway);

            if (strlen($callsign) < MAX_CALLSIGN_LENGTH) {
                // DG-ID of the stream (pYSF3), looked up by the <stream id> written in the log
                $streamId = getLogStreamId($logLine);
                $dgid = null;
                $dgidUncertain = false;
                if ($streamId !== null && isset($dgidByStream[$streamId])) {
                    $dgid = $dgidByStream[$streamId][0];
                    $dgidUncertain = $dgidByStream[$streamId][1];
                }
                $geo = ($streamId !== null && isset($geoByStream[$streamId])) ? $geoByStream[$streamId] : array(null, null, '');
                array_push($heardList, array(convertTimezone($timestamp), $callsign, $target, $gateway, $duration, $dgid, $dgidUncertain, $geo[0], $geo[1], $geo[2]));
            }
        }
    }
    return $heardList;
}

/**
 * Split a "Currently linked" line (or any peer line) into its parts.
 * Supports the stock G4KLX format:
 *     GATEWAY   : 217.82.212.214:42000 2/60
 * and the extended pYSFReflector3 format, which also carries the connection
 * time, the DG-ID and the back-to-home data:
 *     GATEWAY   :   217.82.212.214:42000 12/60 : 2026-12-12 10:00:00 31  0  0      0      0
 */
function parseLinkedPeerLine($logLine) {
    $timestamp = substr($logLine, 3, 19);
    $rest = trim((string)substr($logLine, 27));
    $peer = array(
        'callsign'  => '',
        'timestamp' => $timestamp,
        'ipport'    => '',
        'dgid'      => null,
        'connected' => null,
        't_hold'    => null,
        'uncertain' => false
    );
    if (preg_match('/^([^\s:]+)\s*:\s*(\S+)(.*)$/', $rest, $m)) {
        $peer['callsign'] = $m[1];
        $peer['ipport'] = $m[2];
        if (preg_match('/\d+\/\d+\s*:\s*(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\s+(\d+)\s+(-?\d+)\s+-?\d+\s+-?\d+\s+-?\d+/', $m[3], $x)) {
            $peer['connected'] = $x[1];
            $peer['dgid'] = (string)intval($x[2]);
            $peer['t_hold'] = intval($x[3]);
        }
    } else {
        $peer['callsign'] = trim(substr($logLine, 31, 10));
        $peer['ipport'] = trim(substr($logLine, 31));
    }
    return $peer;
}

/**
 * Add a peer to a keyed list. The identity of a gateway is its IP:port, NOT its
 * callsign: two different stations may legitimately use the same callsign
 * (e.g. a hotspot and a repeater, or two bridges) and both must be listed.
 */
function addLinkedPeer(&$peers, $peer, &$seq) {
    if (trim($peer['callsign']) === '') {
        return;
    }
    if ($peer['ipport'] !== '') {
        $key = $peer['ipport'];
    } else {
        $key = 'cs:' . $peer['callsign'] . '#' . (++$seq);
    }
    if (!isset($peers[$key])) {
        $peers[$key] = $peer;
    }
}

/** Set the room of one connection from a line that identifies it without doubt. */
function setGatewayDgid(&$gateways, $key, $to, $line) {
    $gateways[$key]['dgid'] = (string)intval($to);
    $gateways[$key]['uncertain'] = false;
    $gateways[$key]['dgid_line'] = $line;
}

/**
 * Apply a DG-ID change (pYSF3 "Changed DG-ID for X from A to B" or
 * "X Back to Home at DG-ID B") to the tracked gateways. A patched reflector adds
 * the connection: "... to B (1.2.3.4:42000)", and then the change is exact. The
 * stock line only carries the callsign, so when several gateways share it the
 * change cannot be pinned to one of them: they are flagged "uncertain" until a
 * later line (gateway address, collector3 or the next full list) settles it.
 *
 * dgid_line is the log line of the last word about the room, exact or doubtful.
 */
function applyGatewayDgidChange(&$gateways, $callsign, $from, $to, $addr = null, $line = 0) {
    if ($addr !== null && isset($gateways[$addr])) {
        setGatewayDgid($gateways, $addr, $to, $line);
        return;
    }
    $cands = array();
    $exact = array();
    foreach ($gateways as $key => $gw) {
        if ($gw['callsign'] !== $callsign) {
            continue;
        }
        $cands[] = $key;
        // an uncertain gateway may be in any room, so it can never be ruled out
        if ($from === null || $gw['dgid'] === null || !empty($gw['uncertain']) || $gw['dgid'] === (string)intval($from)) {
            $exact[] = $key;
        }
    }
    if (count($exact) === 1) {
        setGatewayDgid($gateways, $exact[0], $to, $line);
    } elseif (count($cands) === 1) {
        setGatewayDgid($gateways, $cands[0], $to, $line);
    } else {
        foreach ((count($exact) > 0 ? $exact : $cands) as $key) {
            $gateways[$key]['uncertain'] = true;
            $gateways[$key]['dgid_line'] = $line;
        }
    }
}

/**
 * Parse the "from X to Y at GATEWAY" part of a transmission line.
 * Returns null when the line is not a usable transmission line.
 */
function parseTransmissionFields($logLine) {
    $fromPos = strpos($logLine, "from");
    $toPos = strpos($logLine, " to ");
    $atPos = strpos($logLine, " at ");
    if ($fromPos === false || $toPos === false || $atPos === false || $toPos <= $fromPos || $atPos <= $toPos) {
        return null;
    }
    $callsign = trim(substr($logLine, $fromPos + FROM_KEYWORD_OFFSET, $toPos - $fromPos - TO_KEYWORD_OFFSET));
    if (strlen($callsign) >= MAX_CALLSIGN_LENGTH) {
        return null;
    }
    $target = sanitizeYSFTarget(substr($logLine, $toPos + 4, $atPos - $toPos - 4));
    $gateway = substr($logLine, $atPos + 4);
    if (strpos($gateway, "FICH") !== false) {
        $gateway = substr($gateway, 0, strpos($gateway, "FICH"));
    }
    $sql = 0;
    if (preg_match('/\bSQL:(\d+)/', $logLine, $m)) {
        $sql = intval($m[1]);
    }
    // pYSF3 writes the DG-ID sent by the radio as SQC (0 = none)
    $sqc = null;
    if (preg_match('/\bSQC:(\d+)/', $logLine, $m)) {
        $sqc = intval($m[1]);
    }
    return array(
        'callsign' => $callsign,
        'target'   => $target,
        'gateway'  => trim($gateway),
        'sql'      => $sql,
        'sqc'      => $sqc
    );
}

/** Stream id written by pYSF3 in front of the message: "<0123456> ..." */
function getLogStreamId($logLine) {
    if (preg_match('/^<(\d+)>/', (string)substr($logLine, 27), $m)) {
        return $m[1];
    }
    return null;
}

function closeLoggedStream(&$streams, &$open, $key, $ts, $type) {
    if (!isset($open[$key])) {
        return;
    }
    $streams[$open[$key]]['end'] = $ts;
    $streams[$open[$key]]['end_type'] = $type;
    unset($open[$key]);
}

/**
 * Validate a GPS position reported with a stream. The reflector uses 999 when the radio sends no position.
 * Returns array('lat' => float, 'lon' => float) or null.
 */
function parseStreamPosition($lat, $lon) {
    if (!is_numeric($lat) || !is_numeric($lon)) {
        return null;
    }
    $lat = (float)$lat;
    $lon = (float)$lon;
    if (abs($lat) > 90 || abs($lon) > 180 || ($lat == 0.0 && $lon == 0.0)) {
        return null;
    }
    return array('lat' => round($lat, 5), 'lon' => round($lon, 5));
}

/** APRS link stored by collector3 (only https://aprs.fi/<call> is accepted). */
function parseAprsLink($link) {
    $link = trim((string)$link);
    return preg_match('#^https://aprs\.fi/[A-Za-z0-9/_-]+$#', $link) ? $link : '';
}

/**
 * Read the pYSFReflector3 collector database (collector3.py, SQLite).
 *
 * The collector listens to the reflector JSON stream, where every "stream_start" carries the
 * exact DG-ID the transmission went out on. The text log does not, so with two gateways sharing
 * a callsign on different DG-IDs it can only guess. Streams are matched by the stream id that
 * pYSF3 writes in front of every log line ("<0001234> Received data from ...").
 *
 * Config (config/config.php): define("COLLECTOR_DB", "/opt/pysfreflector/collector3.db");
 * (that path is also the default). The web server user needs read access to the file.
 *
 * Returns array('streams' => stream_id(int) => row, 'open' => open streams by call|gw,
 * 'local_dgid' => ..., 'names' => dgid => name)
 * or null when not available.
 */
/** Stream ids written in the log, as integers (leading zeros stripped). */
function logStreamIds($logLines) {
    $ids = array();
    foreach ($logLines as $logLine) {
        $id = getLogStreamId($logLine);
        if ($id !== null) {
            $ids[intval($id)] = true;
        }
    }
    return array_keys($ids);
}

/**
 * WHERE clauses for the collector. Open streams, plus the ids that appear in this log,
 * in chunks so a long day does not load the whole history table.
 */
function collectorWhereClauses($streamIds) {
    $wheres = array("status IN ('TX', 'TB')");
    if (!is_array($streamIds)) {
        return $wheres;
    }
    foreach (array_chunk($streamIds, 400) as $chunk) {
        if (count($chunk) === 0) {
            continue;
        }
        $wheres[] = 'stream_id IN (' . implode(',', array_map('intval', $chunk)) . ')';
    }
    return $wheres;
}

function sqlite3CollectRows($db, $columns, $wheres) {
    $rows = array();
    foreach ($wheres as $where) {
        $res = $db->query('SELECT ' . $columns . ' FROM streams WHERE ' . $where);
        if (!($res instanceof SQLite3Result)) {
            throw new RuntimeException('collector3 query returned no result');
        }
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $rows[] = $row;
        }
        $res->finalize();
    }
    return $rows;
}

function pdoCollectRows($pdo, $columns, $wheres) {
    $rows = array();
    foreach ($wheres as $where) {
        $stmt = $pdo->query('SELECT ' . $columns . ' FROM streams WHERE ' . $where);
        if ($stmt === false) {
            throw new RuntimeException('collector3 query returned no result');
        }
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function getCollectorData($streamIds = null) {
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    $cache = null;
    $GLOBALS['collector_status'] = 'ok';
    // COLLECTOR_DB if set, otherwise the usual install folders of pYSFReflector3 (first one that exists)
    $candidates = defined("COLLECTOR_DB")
        ? array(COLLECTOR_DB)
        : array('/opt/pYSFReflector3/collector3.db', '/opt/pysfreflector/collector3.db');
    $file = '';
    foreach ($candidates as $candidate) {
        if (is_string($candidate) && $candidate !== '' && file_exists($candidate)) {
            $file = $candidate;
            break;
        }
    }
    if ($file === '') {
        $GLOBALS['collector_status'] = 'database not found (tried ' . implode(', ', array_map('strval', $candidates)) . ')';
        return null;
    }
    if (!is_readable($file)) {
        $GLOBALS['collector_status'] = 'database not readable by the web server user';
        error_log('YSFReflector-Dashboard collector3 not readable: ' . $file);
        return null;
    }
    $columnsFull = 'stream_id, status, call, gw, dgid, gid_desc, latitude, longitude, aprs';
    $columnsBasic = 'stream_id, status, call, gw, dgid, gid_desc'; // older databases
    $wheres = collectorWhereClauses($streamIds);
    $localDgid = null;
    $rows = array();
    try {
        if (class_exists('SQLite3')) {
            $db = new SQLite3($file, SQLITE3_OPEN_READONLY);
            $db->enableExceptions(true);
            $db->busyTimeout(1500);
            try {
                $rows = sqlite3CollectRows($db, $columnsFull, $wheres);
            } catch (Exception $e) {
                $rows = sqlite3CollectRows($db, $columnsBasic, $wheres);
            }
            try {
                $localDgid = $db->querySingle("SELECT dgid_loc FROM reflector LIMIT 1");
            } catch (Exception $e) {
                $localDgid = null;
            }
            $db->close();
        } elseif (class_exists('PDO') && in_array('sqlite', PDO::getAvailableDrivers())) {
            $pdoOptions = array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION);
            if (defined('PDO::SQLITE_ATTR_OPEN_FLAGS') && defined('PDO::SQLITE_OPEN_READONLY')) {
                $pdoOptions[PDO::SQLITE_ATTR_OPEN_FLAGS] = PDO::SQLITE_OPEN_READONLY;
            }
            $pdo = new PDO('sqlite:' . $file, null, null, $pdoOptions);
            $pdo->exec('PRAGMA busy_timeout = 1500');
            try {
                $rows = pdoCollectRows($pdo, $columnsFull, $wheres);
            } catch (Exception $e) {
                $rows = pdoCollectRows($pdo, $columnsBasic, $wheres);
            }
            try {
                $localDgid = $pdo->query("SELECT dgid_loc FROM reflector LIMIT 1")->fetchColumn();
            } catch (Exception $e) {
                $localDgid = null;
            }
        } else {
            $GLOBALS['collector_status'] = 'PHP sqlite3 extension missing (sudo apt install php-sqlite3)';
            return null;
        }
    } catch (Throwable $e) {
        if (isset($db) && $db instanceof SQLite3) {
            $db->close();
        }
        error_log('YSFReflector-Dashboard collector3: ' . $e->getMessage());
        $GLOBALS['collector_status'] = 'database error (see the web server error log)';
        return null;
    }
    $streams = array();
    $open = array();
    $names = array();
    foreach ($rows as $row) {
        // A stream can match both the open-status clause and the id list. Keep one row.
        // The column has INTEGER affinity: '0001234' is stored as 1234.
        $streams[intval($row['stream_id'])] = $row;
        $dg = trim((string)$row['dgid']);
        $desc = trim((string)$row['gid_desc']);
        if ($dg !== '' && ctype_digit($dg) && $desc !== '' && $desc !== 'not assigned') {
            $names[(string)intval($dg)] = $desc;
        }
    }
    foreach ($streams as $row) {
        if ($row['status'] === 'TX') {
            $open[trim((string)$row['call']) . '|' . trim((string)$row['gw'])][] = $row;
        }
    }

    // DG-ID of the reflector's local room: collector db, then config, then the dashboard's ini setting
    $local = (is_scalar($localDgid) && ctype_digit(trim((string)$localDgid))) ? (string)intval($localDgid) : null;
    if ($local === null && defined("LOCAL_DGID") && ctype_digit((string)LOCAL_DGID)) {
        $local = (string)intval(LOCAL_DGID);
    }
    if ($local === null && defined("YSFREFLECTORINIPATH") && defined("YSFREFLECTORINIFILENAME")) {
        $ini = getConfigItem("DGID", "local", getYSFReflectorConfig());
        if (is_string($ini) && ctype_digit(trim($ini))) {
            $local = (string)intval($ini);
        }
    }
    // ... and the pysfreflector.ini that lives next to the collector database
    if ($local === null) {
        foreach (array(dirname($file) . '/pysfreflector.ini', dirname($file) . '/pYSFReflector.ini') as $iniFile) {
            if (is_readable($iniFile)) {
                $ini = @parse_ini_file($iniFile, true);
                if (is_array($ini) && isset($ini['DGID']['local']) && ctype_digit(trim((string)$ini['DGID']['local']))) {
                    $local = (string)intval($ini['DGID']['local']);
                    break;
                }
            }
        }
    }
    $GLOBALS['collector_status'] = 'ok, ' . count($streams) . ' streams' . ($local === null ? ', local DG-ID unknown' : ', local DG-ID ' . $local);
    $cache = array('streams' => $streams, 'open' => $open, 'local_dgid' => $local, 'names' => $names);
    return $cache;
}

/** Why the collector database is (not) in use; shown in the page footer. */
function getCollectorStatus() {
    getCollectorData();
    return isset($GLOBALS['collector_status']) ? $GLOBALS['collector_status'] : 'unknown';
}

/**
 * Single pass over the reflector log that rebuilds, in order:
 *  - the connected gateways (last full list + later Adding/Removing events),
 *    each one identified by IP:port, with its current DG-ID when known;
 *  - every stream (transmission), with its stream id, start/end and the DG-ID
 *    of the gateway it came through, so several simultaneous streams (pYSF3
 *    multi-stream) are tracked independently;
 *  - the streams that are on the air right now.
 *
 * Works with the stock G4KLX YSFReflector log (no DG-ID, no stream ids: streams
 * are then tracked by callsign) and with pYSFReflector3.
 */
function getReflectorState($logLines, $now = null, $collector = null) {
    if ($now === null) {
        $now = time();
    }
    $gateways = array();
    $pending = array();
    $mode = null;
    $seq = 0;
    $streams = array();
    $open = array();
    $change = null; // last DG-ID change logged without its IP:port, until the stream that caused it is seen
    $line = 0;
    $listTs = '';

    foreach ($logLines as $logLine) {
        $line++;
        $ts = substr($logLine, 3, 19);
        $msg = rtrim((string)substr($logLine, 27));
        $indented = (substr($msg, 0, 3) === '   ');

        // A list block (indented lines) ends at the first non indented line
        if ($mode !== null && !$indented) {
            if ($mode === 'linked') {
                $gateways = $pending;
                // The reflector writes the list from another thread: an event can land in the
                // middle of it, and the rest of the list comes after that event.
                $mode = 'linked_rest';
            } elseif ($mode === 'muted') {
                $mode = null;
            }
            $pending = array();
        }
        if ($indented) {
            $peer = parseLinkedPeerLine($logLine);
            $peer['dgid_line'] = $line;
            if ($mode === 'linked') {
                addLinkedPeer($pending, $peer, $seq);
            } elseif ($mode === 'linked_rest') {
                addLinkedPeer($gateways, $peer, $seq);
            }
            continue;
        }

        if (preg_match('/^Starting p?YSFReflector/i', $msg)) {
            $gateways = array();
            $mode = null;
            $change = null;
            foreach (array_keys($open) as $k) {
                closeLoggedStream($streams, $open, $k, $ts, 'RS');
            }
            continue;
        }
        if (strpos($msg, 'Currently linked repeaters/gateways') !== false) {
            $mode = 'linked';
            $listTs = $ts;
            $pending = array();
            continue;
        }
        if (strpos($msg, 'Currently muted repeaters/gateways') !== false) {
            $mode = 'muted';
            continue;
        }
        if (strpos($msg, 'No repeaters/gateways muted') !== false) {
            $mode = null;
            continue;
        }
        if (strpos($msg, 'No repeaters/gateways linked') !== false) {
            $gateways = array();
            $mode = null;
            continue;
        }
        if (preg_match('/^Adding\s+(\S+)\s+\(([^)]+)\)(?:\s+DG-ID\s+(\d+))?/', $msg, $m)) {
            $key = trim($m[2]);
            $gateways[$key] = array(
                'callsign'  => $m[1],
                'timestamp' => $ts,
                'ipport'    => $key,
                'dgid'      => (isset($m[3]) && $m[3] !== '') ? (string)intval($m[3]) : null,
                'connected' => $ts,
                't_hold'    => null,
                'uncertain' => false,
                'dgid_line' => $line
            );
            continue;
        }
        if (preg_match('/^Removing\s+(\S+)\s+\(([^)]+)\)/', $msg, $m)) {
            $key = trim($m[2]);
            if (isset($gateways[$key])) {
                unset($gateways[$key]);
            } else {
                foreach ($gateways as $k => $gw) {
                    if ($gw['callsign'] === $m[1]) {
                        unset($gateways[$k]);
                        break;
                    }
                }
            }
            continue;
        }
        // "Static DG-ID (44) via Options for GW": the gateway chose its room with an options packet, normally
        // a moment after it connected. The log has no IP, so with several connections of the same callsign it
        // belongs to the newest one, unless a patched reflector adds "(IP:port)" at the end.
        if (preg_match('/^Static DG-ID \((\d+)\) via Options for (\S+)(?:\s+\(([^)]+)\))?/', $msg, $m)) {
            if (isset($m[3]) && isset($gateways[$m[3]])) {
                setGatewayDgid($gateways, $m[3], $m[1], $line);
                continue;
            }
            $to = (string)intval($m[1]);
            $cands = array();
            foreach ($gateways as $k => $gw) {
                if ($gw['callsign'] === $m[2]) {
                    $cands[] = $k;
                }
            }
            if (count($cands) === 1) {
                setGatewayDgid($gateways, $cands[0], $to, $line);
            } elseif (count($cands) > 1) {
                $newest = null;
                foreach ($cands as $k) {
                    if ($gateways[$k]['connected'] !== null && ($newest === null || $gateways[$k]['connected'] > $gateways[$newest]['connected'])) {
                        $newest = $k;
                    }
                }
                $eventAt = logStampToUnix($ts);
                $connectedAt = ($newest !== null) ? logStampToUnix($gateways[$newest]['connected']) : false;
                if ($newest !== null && $eventAt !== false && $connectedAt !== false && ($eventAt - $connectedAt) <= 30) {
                    setGatewayDgid($gateways, $newest, $to, $line);
                } else {
                    foreach ($cands as $k) {
                        $gateways[$k]['uncertain'] = true;
                        $gateways[$k]['dgid_line'] = $line;
                    }
                }
            }
            continue;
        }
        if (preg_match('/^Changed DG-ID for (\S+)\s+from (\d+) to (\d+)(?:\s+\(([^)]+)\))?/', $msg, $m)) {
            $addr = isset($m[4]) ? $m[4] : null;
            $change = null;
            if ($addr === null || !isset($gateways[$addr])) {
                $change = array('callsign' => $m[1], 'to' => intval($m[3]), 'ts' => logStampToUnix($ts), 'stream' => null, 'before' => array());
                foreach ($gateways as $k => $gw) {
                    if ($gw['callsign'] === $m[1]) {
                        $change['before'][$k] = $gw;
                    }
                }
            }
            applyGatewayDgidChange($gateways, $m[1], $m[2], $m[3], $addr, $line);
            continue;
        }
        if (preg_match('/^(\S+) Back to Home at DG-ID (\d+)(?:\s+\(([^)]+)\))?/', $msg, $m)) {
            applyGatewayDgidChange($gateways, $m[1], null, $m[2], isset($m[3]) ? $m[3] : null, $line);
            continue;
        }
        // Optional line written by a patched reflector: "<id> Gateway address 1.2.3.4:42000" = the exact
        // gateway connection (IP:port) the stream came through
        if (preg_match('/^<(\d+)> Gateway address (\S+)/', $msg, $m)) {
            if (isset($open[$m[1]])) {
                $idx = $open[$m[1]];
                $addr = trim($m[2]);
                $streams[$idx]['gw_addr'] = $addr;
                // The transmission that caused the last room change: now we know which connection moved.
                // The others with the same callsign go back to what was known before the change.
                if ($change !== null && $change['stream'] === $m[1] && isset($gateways[$addr])) {
                    foreach ($change['before'] as $k => $gw) {
                        if (isset($gateways[$k])) {
                            $gateways[$k] = $gw;
                        }
                    }
                    setGatewayDgid($gateways, $addr, $change['to'], $line);
                    $change = null;
                }
                if (isset($gateways[$addr]) && $gateways[$addr]['dgid'] !== null && empty($gateways[$addr]['uncertain'])) {
                    $streams[$idx]['dgid'] = $gateways[$addr]['dgid'];
                    $streams[$idx]['dgid_all'] = array($gateways[$addr]['dgid']);
                    $streams[$idx]['uncertain'] = false;
                }
            }
            continue;
        }
        if (preg_match('/^Timeout (\S+)/', $msg, $m)) {
            foreach ($open as $k => $idx) {
                if ($streams[$idx]['callsign'] === $m[1]) {
                    closeLoggedStream($streams, $open, $k, $ts, 'TO');
                }
            }
            continue;
        }

        // Stream start
        if (isYSFTransmissionLine($logLine)) {
            $f = parseTransmissionFields($logLine);
            if ($f === null) {
                continue;
            }
            $id = getLogStreamId($logLine);
            $key = ($id !== null) ? $id : 'L:' . $f['callsign'];
            if (isset($open[$key])) {
                // Another data line for a stream that is still open. The 180s window
                // is measured from the latest line, not from the start of the QSO.
                $heard = logStampToUnix($ts);
                if ($heard !== false) {
                    $streams[$open[$key]]['heard'] = $heard;
                }
                continue;
            }
            // The reflector logs the room change and then the stream that asked for it, one after the other
            if ($change !== null) {
                $streamAt = logStampToUnix($ts);
                if ($change['stream'] === null && $id !== null && $f['gateway'] === $change['callsign']
                    && ($f['sqc'] === null || $f['sqc'] === $change['to'])
                    && $streamAt !== false && $change['ts'] !== false && abs($streamAt - $change['ts']) <= 1) {
                    $change['stream'] = $id;
                } else {
                    $change = null;
                }
            }
            $dgids = array();
            $uncertain = false;
            foreach ($gateways as $gw) {
                if ($gw['callsign'] === $f['gateway'] && $gw['dgid'] !== null) {
                    $dgids[(string)$gw['dgid']] = true;
                    if (!empty($gw['uncertain'])) {
                        $uncertain = true;
                    }
                }
            }
            $dgids = array_map('strval', array_keys($dgids));
            if (count($dgids) === 0 && $f['sql'] > 0) {
                // Gateway not seen yet: fall back to the DG-ID the radio asked for
                $dgids = array((string)$f['sql']);
                $uncertain = true;
            }
            if (count($dgids) > 1) {
                $uncertain = true;
            }
            $streams[] = array(
                'id'        => $id,
                'callsign'  => $f['callsign'],
                'target'    => $f['target'],
                'gateway'   => $f['gateway'],
                'start_ts'  => $ts,
                'start'     => (($startUnix = logStampToUnix($ts)) === false) ? 0 : $startUnix,
                'heard'     => ($startUnix === false) ? 0 : $startUnix,
                'end'       => null,
                'end_type'  => null,
                // several candidate DG-IDs (same-callsign gateways) and no collector data: do not guess
                'dgid'      => (count($dgids) === 1) ? $dgids[0] : null,
                'dgid_all'  => $dgids,
                'uncertain' => $uncertain,
                'exact'     => false,
                'gw_addr'   => null,
                'line'      => $line,
                'lat'       => null,
                'lon'       => null,
                'aprs'      => '',
                'legacy'    => ($id === null)
            );
            $open[$key] = count($streams) - 1;
            continue;
        }

        // Stream end
        if (isTransmissionEndLine($logLine) && !isNoiseLogLine($logLine)) {
            $id = getLogStreamId($logLine);
            $type = (strpos($msg, 'watchdog') !== false) ? 'WD' : 'TC';
            if ($id !== null) {
                closeLoggedStream($streams, $open, $id, $ts, $type);
            } else {
                foreach (array_keys($open) as $k) {
                    if (strpos($k, 'L:') === 0) {
                        closeLoggedStream($streams, $open, $k, $ts, $type);
                    }
                }
            }
        }
    }
    if ($mode === 'linked') {
        // The log ends with the list. If it was written just now it may be incomplete: keep the gateways not listed yet.
        $listAt = logStampToUnix($listTs);
        $gateways = ($listAt !== false && ($now - $listAt) <= 2) ? $pending + $gateways : $pending;
    }

    // Exact DG-ID / status of every stream from the collector database (when available)
    if ($collector !== null) {
        foreach ($streams as $i => $s) {
            $row = null;
            if ($s['id'] !== null && isset($collector['streams'][intval($s['id'])])) {
                $cand = $collector['streams'][intval($s['id'])];
                if (trim($cand['call']) === $s['callsign']) { // same id reused by another stream: ignore
                    $row = $cand;
                }
            }
            if ($row === null && $s['end'] === null) {
                // no stream id in the log (or not found): match the one open stream of this user through this gateway
                $k = $s['callsign'] . '|' . $s['gateway'];
                if (isset($collector['open'][$k]) && count($collector['open'][$k]) === 1) {
                    $row = $collector['open'][$k][0];
                }
            }
            if ($row === null) {
                continue;
            }
            $pos = parseStreamPosition(isset($row['latitude']) ? $row['latitude'] : null, isset($row['longitude']) ? $row['longitude'] : null);
            if ($pos !== null) {
                $streams[$i]['lat'] = $pos['lat'];
                $streams[$i]['lon'] = $pos['lon'];
            }
            $streams[$i]['aprs'] = parseAprsLink(isset($row['aprs']) ? $row['aprs'] : '');
            $dg = trim((string)$row['dgid']);
            if ($dg !== '' && $dg[0] === '-') {
                // pYSF3 reports a stream of the reflector's local room as -<gateway id>, not as a DG-ID.
                // Without a local DG-ID, drop the log's guess so it is not shown as the exact room.
                if ($collector['local_dgid'] !== null) {
                    $dg = $collector['local_dgid'];
                } else {
                    $streams[$i]['dgid'] = null;
                    $streams[$i]['dgid_all'] = array();
                    $streams[$i]['uncertain'] = true;
                    $streams[$i]['exact'] = false;
                    $dg = '';
                }
            }
            if ($dg !== '' && ctype_digit($dg)) {
                $streams[$i]['dgid'] = (string)intval($dg);
                $streams[$i]['dgid_all'] = array($streams[$i]['dgid']);
                $streams[$i]['uncertain'] = false;
                $streams[$i]['exact'] = true;
            }
            if ($s['end'] === null && ($row['status'] === 'TX' || $row['status'] === 'TB')) {
                $streams[$i]['collector_open'] = true;
            } elseif ($s['end'] === null) {
                $streams[$i]['end'] = $s['start_ts'];
                $streams[$i]['end_type'] = $row['status'];
                $streams[$i]['collector_open'] = false;
            }
        }
    }

    // A stream with a known connection (gateway address) and an exact room (collector3) also tells the room
    // of that connection, unless the log said something newer about it.
    foreach ($streams as $s) {
        if ($s['exact'] && $s['gw_addr'] !== null && isset($gateways[$s['gw_addr']])
            && $s['line'] > $gateways[$s['gw_addr']]['dgid_line']) {
            setGatewayDgid($gateways, $s['gw_addr'], $s['dgid'], $s['line']);
        }
    }

    $active = array();
    $dgidByStream = array();
    $geoByStream = array();
    $hasDgid = false;
    foreach ($streams as $i => $s) {
        $last = isset($s['heard']) ? $s['heard'] : $s['start'];
        $quiet = $now - $last;
        $fresh = ($s['end'] === null && $quiet >= 0 && $quiet <= TX_TIMEOUT);
        $streams[$i]['active'] = $fresh || (!empty($s['collector_open']) && $s['end'] === null);
        if ($streams[$i]['active']) {
            $active[] = $streams[$i];
        }
        if ($s['id'] !== null) {
            $dgidByStream[$s['id']] = array($streams[$i]['dgid'], $streams[$i]['uncertain']);
            if ($streams[$i]['lat'] !== null || $streams[$i]['aprs'] !== '') {
                $geoByStream[$s['id']] = array($streams[$i]['lat'], $streams[$i]['lon'], $streams[$i]['aprs']);
            }
        }
    }
    foreach ($gateways as $gw) {
        if ($gw['dgid'] !== null) {
            $hasDgid = true;
            break;
        }
    }
    // most recent transmission first
    usort($active, function ($a, $b) {
        return $b['start'] - $a['start'];
    });

    return array(
        'gateways'     => array_values($gateways),
        'streams'      => $streams,
        'active'       => $active,
        'dgidByStream' => $dgidByStream,
        'geoByStream'  => $geoByStream,
        'has_dgid'     => $hasDgid,
        'source'       => ($collector !== null) ? 'collector' : 'log'
    );
}

/** Connected gateways (kept for backwards compatibility). */
function getLinkedGateways($logLines) {
    $state = getReflectorState($logLines);
    return $state['gateways'];
}

/** Most recent active transmission (kept for backwards compatibility). */
function getCurrentlyTXing($logLines) {
    $state = getReflectorState($logLines);
    if (count($state['active']) === 0) {
        return null;
    }
    $s = $state['active'][0];
    return array(
        'timestamp' => convertTimezone($s['start_ts']),
        'source'    => $s['callsign'],
        'target'    => $s['target'],
        'gateway'   => $s['gateway'],
        'duration'  => max(0, time() - $s['start'])
    );
}

/** Name of a DG-ID: config DGID_DESCRIPTIONS first, then the names known to collector3. */
function getDgidDescription($dgid) {
    if ($dgid === null) {
        return '';
    }
    $key = (string)intval($dgid);
    if (defined("DGID_DESCRIPTIONS") && is_array(DGID_DESCRIPTIONS) && isset(DGID_DESCRIPTIONS[$key])) {
        return (string)DGID_DESCRIPTIONS[$key];
    }
    // fallback: names configured in collector3.py (gid_desc), as seen in its stream records
    $collector = getCollectorData();
    if ($collector !== null && isset($collector['names'][$key])) {
        return (string)$collector['names'][$key];
    }
    return '';
}

/** Callsign for JSON. GDPR mode keeps only the masked form, so the raw callsign is not in the response. */
function callsignForApi($callsign) {
    $c = (string)$callsign;
    if (defined("GDPR") && GDPR) {
        return substr($c, 0, 3) . "***";
    }
    return $c;
}

/** Callsign ready for HTML output: GDPR mask, slashed zero, escaped. */
function formatCallsignForDisplay($callsign) {
    return htmlspecialchars(str_replace("0", "Ø", callsignForApi($callsign)), ENT_QUOTES, 'UTF-8');
}

/** QRZ.com link for a callsign, or null (never offered in GDPR mode). */
function getQrzLink($callsign) {
    if (defined("SHOWQRZ") && SHOWQRZ && !(defined("GDPR") && GDPR)
        && $callsign !== "??????????" && !is_numeric($callsign)) {
        return 'https://qrz.com/db/' . rawurlencode($callsign);
    }
    return null;
}

/** 88.1.2.3:42000 -> 88.1.2.***:42000 (only when SHOW_GATEWAY_IP is enabled). */
function getGatewayIpDisplay($ipport) {
    if (!defined("SHOW_GATEWAY_IP") || !SHOW_GATEWAY_IP) {
        return '';
    }
    if (preg_match('/^(\d+\.\d+\.\d+)\.\d+(:\d+)?$/', $ipport, $m)) {
        return $m[1] . '.***' . (isset($m[2]) ? $m[2] : '');
    }
    return '***';
}

/**
 * Rooms named in DGID_DESCRIPTIONS (config). Empty when the option is not defined.
 * on_air = a transmission is active on that DG-ID right now.
 */
function getDgidRooms($state) {
    $rooms = array();
    if (!defined("DGID_DESCRIPTIONS") || !is_array(DGID_DESCRIPTIONS)) {
        return $rooms;
    }
    $busy = array();
    foreach ($state['active'] as $act) {
        if ($act['dgid'] !== null) {
            $busy[$act['dgid']] = true;
        }
    }
    foreach (DGID_DESCRIPTIONS as $dgid => $name) {
        $dgid = (string)intval($dgid);
        if ($dgid === '0' || trim((string)$name) === '') {
            continue;
        }
        $label = trim((string)$name);
        if (preg_match('/^.{1,40}/us', $label, $cut)) { // at most 40 characters, without needing mbstring
            $label = $cut[0];
        }
        $rooms[intval($dgid)] = array(
            'dgid'   => $dgid,
            'name'   => htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            'on_air' => isset($busy[$dgid])
        );
    }
    ksort($rooms);
    return array_values($rooms);
}

/** Position / APRS fields for the payload (never exposed in GDPR mode). */
function getGeoFields($lat, $lon, $aprs) {
    $out = array();
    if (defined("GDPR") && GDPR) {
        return $out;
    }
    if ($lat !== null && $lon !== null) {
        $out['lat'] = $lat;
        $out['lon'] = $lon;
    }
    if ($aprs !== '' && $aprs !== null) {
        $out['aprs_link'] = $aprs;
    }
    return $out;
}

/**
 * Everything the dashboard shows, already formatted for output (GDPR, QRZ,
 * escaping, DG-ID names). Shared by index.php and api/dashboard_data.php.
 */
function buildDashboardPayload($logLines, $lastHeardLimit = 20, $now = null) {
    if ($now === null) {
        $now = time();
    }
    $state = getReflectorState($logLines, $now, getCollectorData(logStreamIds($logLines)));
    $reverseLogLines = $logLines;
    array_multisort($reverseLogLines, SORT_DESC);
    $lastHeard = getLastHeard($reverseLogLines, $state['dgidByStream'], $state['geoByStream']);

    $dgInfo = function ($dgid, $uncertain) {
        return array(
            'dgid'             => $dgid,
            'dgid_description' => htmlspecialchars(getDgidDescription($dgid), ENT_QUOTES, 'UTF-8'),
            'dgid_uncertain'   => (bool)$uncertain
        );
    };
    $streamItem = function ($s) use ($now, $dgInfo) {
        $item = array(
            'id'              => $s['id'],
            'timestamp'       => convertTimezone($s['start_ts']),
            'source'          => callsignForApi($s['callsign']),
            'source_display'  => formatCallsignForDisplay($s['callsign']),
            'target'          => htmlspecialchars($s['target'], ENT_QUOTES, 'UTF-8'),
            'gateway'         => callsignForApi($s['gateway']),
            'gateway_display' => formatCallsignForDisplay($s['gateway']),
            'duration'        => max(0, $now - $s['start'])
        );
        $qrz = getQrzLink($s['callsign']);
        if ($qrz !== null) {
            $item['qrz_link'] = $qrz;
        }
        return array_merge($item, $dgInfo($s['dgid'], $s['uncertain']), getGeoFields($s['lat'], $s['lon'], $s['aprs']));
    };

    $payload = array(
        'has_dgid'      => $state['has_dgid'],
        'tx_status'     => null,
        'tx_streams'    => array(),
        'last_heard'    => array(),
        'gateways'      => array(),
        'gateway_count' => count($state['gateways']),
        'dgid_source'   => $state['source'],
        'dgid_rooms'    => getDgidRooms($state),
        'collector_status' => getCollectorStatus()
    );

    foreach ($state['active'] as $s) {
        $payload['tx_streams'][] = $streamItem($s);
    }
    if (count($payload['tx_streams']) > 0) {
        // legacy single-transmission field (most recent one)
        $payload['tx_status'] = array_merge(array('is_transmitting' => true), $payload['tx_streams'][0]);
    }

    $limit = min($lastHeardLimit, count($lastHeard));
    for ($i = 0; $i < $limit; $i++) {
        $h = $lastHeard[$i];
        $item = array(
            'time'            => $h[0],
            'callsign'        => callsignForApi($h[1]),
            'callsign_display'=> formatCallsignForDisplay($h[1]),
            'target'          => htmlspecialchars($h[2], ENT_QUOTES, 'UTF-8'),
            'gateway'         => callsignForApi($h[3]),
            'gateway_display' => formatCallsignForDisplay($h[3])
        );
        $qrz = getQrzLink($h[1]);
        if ($qrz !== null) {
            $item['qrz_link'] = $qrz;
        }
        $payload['last_heard'][] = array_merge($item, $dgInfo($h[5], $h[6]), getGeoFields($h[7], $h[8], $h[9]));
    }

    // Which gateway connections are transmitting. A patched reflector's "Gateway address" line is exact.
    // Otherwise match callsign and DG-ID. Several connections in that same room are "1 of N".
    // An unknown DG-ID marks a gateway only when that callsign has a single connection.
    $onAirOf = array();
    foreach ($state['active'] as $act) {
        $cands = array();
        if (!empty($act['gw_addr'])) {
            foreach ($state['gateways'] as $idx => $gw) {
                if ($gw['ipport'] === $act['gw_addr']) {
                    $cands[] = $idx;
                }
            }
        }
        if (count($cands) === 0) {
            $sameCall = array();
            foreach ($state['gateways'] as $idx => $gw) {
                if ($gw['callsign'] === $act['gateway']) {
                    $sameCall[] = $idx;
                }
            }
            if ($act['dgid'] === null) {
                if (count($sameCall) === 1) {
                    $cands = $sameCall;
                }
            } else {
                foreach ($sameCall as $idx) {
                    if ($state['gateways'][$idx]['dgid'] === $act['dgid']) {
                        $cands[] = $idx;
                    }
                }
                if (count($cands) === 0 && count($sameCall) === 1) {
                    $cands = $sameCall;
                }
            }
        }
        foreach ($cands as $idx) {
            $onAirOf[$idx] = isset($onAirOf[$idx]) ? max($onAirOf[$idx], count($cands)) : count($cands);
        }
    }

    foreach ($state['gateways'] as $gwIndex => $gw) {
        $onAir = isset($onAirOf[$gwIndex]);
        $item = array(
            'on_air'           => $onAir,
            'on_air_of'        => $onAir ? $onAirOf[$gwIndex] : 0,
            'timestamp'        => convertTimezone($gw['connected'] !== null ? $gw['connected'] : $gw['timestamp']),
            'callsign'         => callsignForApi($gw['callsign']),
            'callsign_display' => formatCallsignForDisplay($gw['callsign']),
            'fixed'            => ($gw['t_hold'] !== null && $gw['t_hold'] < 0),
            'ip_display'       => htmlspecialchars(getGatewayIpDisplay($gw['ipport']), ENT_QUOTES, 'UTF-8')
        );
        $payload['gateways'][] = array_merge($item, $dgInfo($gw['dgid'], $gw['uncertain']));
    }

    return $payload;
}

function getSystemInfo() {
    $uptimeData = file_get_contents('/proc/uptime');
    $uptime = explode(" ", $uptimeData);
    
    $load = sys_getloadavg();
    
    $temperature = 0;
    if (file_exists('/sys/class/thermal/thermal_zone0/temp')) {
        $temperature = round(file_get_contents('/sys/class/thermal/thermal_zone0/temp') / 1000, 1);
    }
    
    return array(
        'uptime' => format_time($uptime[0]),
        'load' => $load,
        'temperature' => $temperature
    );
}

function getDiskInfo() {
    $total = disk_total_space("/");
    $free = disk_free_space("/");
    $used = $total - $free;
    $percentUsed = round(($used / $total) * 100, 1);
    
    return array(
        'total' => round($total / 1024 / 1024 / 1024, 2),
        'used' => round($used / 1024 / 1024 / 1024, 2),
        'free' => round($free / 1024 / 1024 / 1024, 2),
        'percent' => $percentUsed
    );
}

/**
 * Get supported logo file formats
 * @return array List of supported file extensions
 */
function getSupportedLogoFormats() {
    return ['png', 'jpg', 'jpeg', 'bmp', 'webp', 'gif', 'svg'];
}

/**
 * Get display string of supported logo formats for UI
 * @return string Formatted string like "PNG, JPEG, BMP, WEBP, GIF, SVG"
 */
function getLogoFormatsDisplay() {
    $formats = getSupportedLogoFormats();
    $displayFormats = array_map(function($ext) {
        // Display 'jpg' as 'JPEG' for clarity
        return ($ext === 'jpg') ? 'JPEG' : strtoupper($ext);
    }, $formats);
    // Remove duplicates (jpg and jpeg both shown as JPEG)
    return implode(', ', array_unique($displayFormats));
}

/**
 * Get logo path - checks for local logo files first, then falls back to LOGO constant
 * Supports jpg, jpeg, png, bmp, webp, gif, svg formats
 * @return string|false Logo path/URL or false if no logo configured
 */
function getLogoPath() {
    // Check if LOGO constant is defined and is a URL (starts with http:// or https://)
    if (defined("LOGO") && !empty(LOGO)) {
        // If it's a URL, return it directly
        if (preg_match('/^https?:\/\//i', LOGO)) {
            return LOGO;
        }
        // If it's a relative path and the file exists, return it
        if (file_exists(LOGO)) {
            return LOGO;
        }
    }
    
    // Check for local logo files in img/ directory (case-insensitive)
    $supportedFormats = getSupportedLogoFormats();
    
    // Scan the img directory for logo files
    if (is_dir('img') && is_readable('img')) {
        $files = scandir('img');
        // Check if scandir failed or returned false
        if ($files === false) {
            return false;
        }
        
        foreach ($files as $file) {
            // Skip directory entries
            if ($file === '.' || $file === '..') {
                continue;
            }
            
            // Check if filename (without extension) is "logo" (case-insensitive)
            $pathInfo = pathinfo($file);
            if (isset($pathInfo['extension']) && isset($pathInfo['filename'])) {
                $filenameLower = strtolower($pathInfo['filename']);
                $extensionLower = strtolower($pathInfo['extension']);
                
                if ($filenameLower === 'logo' && in_array($extensionLower, $supportedFormats)) {
                    return 'img/' . $file;
                }
            }
        }
    }
    
    // No logo found
    return false;
}
?>