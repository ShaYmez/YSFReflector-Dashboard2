<?php
/**
 * YSFReflector-Dashboard2 - Full Dashboard Data API
 * Returns all dashboard data for dynamic updates
 * Copyright (C) 2025-2026  Shane Daley, M0VUB Aka. ShaYmez
 *
 * The payload is built by buildDashboardPayload() (include/functions.php), which is
 * shared with index.php so the first page render and the live updates always match.
 *
 * Response fields:
 *   has_dgid       true when the reflector reports DG-IDs (pYSFReflector3)
 *   tx_streams     every transmission on the air right now (several can be active at once)
 *   tx_status      legacy field: the most recent of tx_streams, or null
 *   dgid_rooms     rooms named in DGID_DESCRIPTIONS, with on_air when a stream is in that room
 *   gateways       connected gateways (one entry per IP:port, even with the same callsign)
 *   last_heard     last heard list, with DG-ID per entry
 */

// Load configuration and includes
if (!file_exists("../config/config.php")) {
    http_response_code(503);
    echo json_encode(['error' => 'Configuration not found']);
    exit();
}

include "../config/config.php";
include "../include/tools.php";
include "../include/functions.php";

// Set JSON header
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

if (!defined("TIMEZONE")) {
    define("TIMEZONE", "UTC");
}

$response = array_merge(
    array('success' => true, 'timestamp' => time()),
    buildDashboardPayload(getYSFReflectorLog())
);

echo json_encode($response);
?>
