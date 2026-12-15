<?php
/**
 * YSFReflector-Dashboard2 by M0VUB Aka ShaYmez - Main Dashboard
 * Responsive dashboard for YSFReflector & pYSFReflector
 * Copyright (C) 2025-2026  Shane Daley, M0VUB Aka. ShaYmez
 */

$time = microtime();
$time = explode(' ', $time);
$time = $time[1] + $time[0];
$start = $time;

// Check if config exists
if (!file_exists("config/config.php")) {
    header("Location: setup.php");
    exit();
}

// Load configuration and includes
include "config/config.php";
include "include/tools.php";
include "include/functions.php";
include "include/seo.php";

// Initialize data
$configs = getYSFReflectorConfig();
if (!defined("TIMEZONE")) {
    define("TIMEZONE", "UTC");
}

$dash = buildDashboardPayload(getYSFReflectorLog());
$gateways = $dash['gateways'];
$hasDgid = $dash['has_dgid'];
$sysInfo = getSystemInfo();
$diskInfo = getDiskInfo();

// Version info
define("VERSION", "2.1.9");
$name = defined("DASHBOARD_NAME") ? DASHBOARD_NAME : "YSF Reflector Dashboard";
$tagline = defined("DASHBOARD_TAGLINE") ? DASHBOARD_TAGLINE : "Modern Dashboard for Amateur Radio";
$infoName = getConfigItem("Info", "Name", $configs);
$pageTitle = $name . (!empty($infoName) ? " - ".$infoName : " - YSF");
$description = $name . (!empty($tagline) ? " — ".$tagline : "") . ". Live YSFReflector dashboard for amateur radio: linked gateways, last heard activity, and host system status.";
$lastHeardFirst = defined("LAST_HEARD_FIRST") && LAST_HEARD_FIRST;
$showSystemInfo = !defined("SHOW_SYSTEM_INFO") || SHOW_SYSTEM_INFO;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="expires" content="0">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <?php renderSeoHead($pageTitle, $description, $name); ?>
    <link rel="stylesheet" href="assets/css/output.css">
</head>
<body>
    <!-- Animated Background -->
    <div class="fixed inset-0 -z-10 overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-br from-slate-900 via-blue-900 to-slate-900"></div>
        <div class="absolute top-0 left-0 w-full h-full opacity-20">
            <div class="absolute top-20 left-20 w-96 h-96 bg-blue-500 rounded-full filter blur-3xl animate-pulse"></div>
            <div class="absolute bottom-20 right-20 w-96 h-96 bg-purple-500 rounded-full filter blur-3xl animate-pulse" style="animation-delay: 1s;"></div>
        </div>
    </div>

    <div class="container mx-auto px-4 py-8">
        <?php checkSetup(); ?>

        <!-- Header -->
        <div class="card-glossy p-6 mb-8">
            <div class="flex flex-col lg:flex-row items-center justify-between">
                <div class="flex-1">
                    <h1 class="text-4xl font-bold mb-2 bg-clip-text text-transparent bg-gradient-to-r from-blue-200 to-purple-200">
                        <?php echo htmlspecialchars(defined("DASHBOARD_NAME") ? DASHBOARD_NAME : "YSF Reflector Dashboard", ENT_QUOTES, 'UTF-8'); ?>
                    </h1>
                    <p class="text-lg text-white/80">
                        <?php echo htmlspecialchars(defined("DASHBOARD_TAGLINE") ? DASHBOARD_TAGLINE : "Modern Dashboard for Amateur Radio", ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                    <div class="mt-4 flex flex-wrap gap-4 text-sm">
                        <div class="flex items-center">
                            <svg class="w-5 h-5 mr-2 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>Reflector: <strong><?php echo htmlspecialchars(getConfigItem("Info", "Name", $configs), ENT_QUOTES, 'UTF-8'); ?></strong></span>
                        </div>
                        <div class="flex items-center">
                            <svg class="w-5 h-5 mr-2 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                            </svg>
                            <span>ID: <strong>#<?php echo htmlspecialchars(getConfigItem("Info", "Id", $configs), ENT_QUOTES, 'UTF-8'); ?></strong></span>
                        </div>
                        <div class="flex items-center">
                            <svg class="w-5 h-5 mr-2 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                            </svg>
                            <span><?php echo htmlspecialchars(getConfigItem("Info", "Description", $configs), ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                    </div>
                </div>
                <?php 
                $logoPath = getLogoPath();
                if ($logoPath !== false) { 
                ?>
                <div class="mt-6 lg:mt-0">
                    <img src="<?php echo htmlspecialchars($logoPath, ENT_QUOTES, 'UTF-8'); ?>" 
                         alt="Logo" 
                         class="max-w-xs h-32 object-contain rounded-xl shadow-glossy">
                </div>
                <?php } ?>
            </div>
        </div>

        <!-- Currently TXing Alert: one card per simultaneous transmission (filled by JS) -->
        <div id="tx-alert" class="card-glossy p-6 mb-8 border-2 border-red-500/50" style="display:none">
            <div class="flex items-center mb-4">
                <span class="inline-block w-3 h-3 bg-red-500 rounded-full mr-3 animate-pulse"></span>
                <h2 class="text-3xl font-bold text-red-400">TRANSMITTING...</h2>
                <span id="tx-count" class="ml-4 px-3 py-1 rounded-full bg-red-500/20 text-red-300 text-sm font-semibold"></span>
            </div>
            <div id="tx-list" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4"></div>
        </div>

        <!-- System Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Connected Gateways -->
            <div class="card-glossy p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-white/60 text-sm font-semibold uppercase tracking-wide">Connected</p>
                        <p id="gateway-count" class="text-4xl font-bold mt-2"><?php echo count($gateways); ?></p>
                        <p class="text-sm text-white/80 mt-1">Gateways</p>
                    </div>
                    <div class="bg-blue-500/20 p-4 rounded-xl">
                        <svg class="w-10 h-10 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- CPU Load -->
            <div class="card-glossy p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-white/60 text-sm font-semibold uppercase tracking-wide">CPU Load</p>
                        <p class="text-4xl font-bold mt-2"><?php echo number_format($sysInfo['load'][0], 2); ?></p>
                        <p class="text-sm text-white/80 mt-1">Average (1m)</p>
                    </div>
                    <div class="bg-green-500/20 p-4 rounded-xl">
                        <svg class="w-10 h-10 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Temperature -->
            <div class="card-glossy p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-white/60 text-sm font-semibold uppercase tracking-wide">Temperature</p>
                        <p class="text-4xl font-bold mt-2 <?php echo (defined('TEMPERATUREALERT') && $sysInfo['temperature'] > TEMPERATUREHIGHLEVEL) ? 'text-red-500' : ''; ?>"><?php echo $sysInfo['temperature']; ?>°C</p>
                        <p class="text-sm text-white/80 mt-1">CPU Temp</p>
                    </div>
                    <div class="bg-orange-500/20 p-4 rounded-xl">
                        <svg class="w-10 h-10 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Disk Usage -->
            <div class="card-glossy p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-white/60 text-sm font-semibold uppercase tracking-wide">Disk Usage</p>
                        <p class="text-4xl font-bold mt-2"><?php echo $diskInfo['percent']; ?>%</p>
                        <p class="text-sm text-white/80 mt-1"><?php echo $diskInfo['used']; ?> / <?php echo $diskInfo['total']; ?> GB</p>
                    </div>
                    <div class="bg-purple-500/20 p-4 rounded-xl">
                        <svg class="w-10 h-10 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <?php ob_start(); ?>
        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 <?php echo $showSystemInfo ? 'lg:grid-cols-2' : ''; ?> gap-8 mb-8">
            <!-- Connected Gateways -->
            <div class="card-glossy p-6">
                <h2 class="text-2xl font-bold mb-6 flex items-center">
                    <svg class="w-6 h-6 mr-3 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"></path>
                    </svg>
                    Connected Gateways
                </h2>
                <div class="overflow-x-auto">
                    <table class="table-glossy">
                        <thead>
                            <tr>
                                <th>Time (<?php echo TIMEZONE;?>)</th>
                                <th>Callsign</th>
                                <th id="gateways-th-dgid" style="<?php echo $hasDgid ? '' : 'display:none'; ?>">DG-ID</th>
                            </tr>
                        </thead>
                        <tbody id="gateways-table-body">
                            <tr><td colspan="3" class="text-center text-white/60">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if ($showSystemInfo) { ?>
            <!-- System Information -->
            <div class="card-glossy p-6">
                <h2 class="text-2xl font-bold mb-6 flex items-center">
                    <svg class="w-6 h-6 mr-3 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"></path>
                    </svg>
                    System Information
                </h2>
                <div class="space-y-4">
                    <div class="flex justify-between items-center py-3 border-b border-white/10">
                        <span class="text-white/80">System Uptime</span>
                        <span class="font-semibold"><?php echo $sysInfo['uptime']; ?></span>
                    </div>
                    <div class="flex justify-between items-center py-3 border-b border-white/10">
                        <span class="text-white/80">Load Average (1m)</span>
                        <span class="font-semibold"><?php echo number_format($sysInfo['load'][0], 2); ?></span>
                    </div>
                    <div class="flex justify-between items-center py-3 border-b border-white/10">
                        <span class="text-white/80">Load Average (5m)</span>
                        <span class="font-semibold"><?php echo number_format($sysInfo['load'][1], 2); ?></span>
                    </div>
                    <div class="flex justify-between items-center py-3 border-b border-white/10">
                        <span class="text-white/80">Load Average (15m)</span>
                        <span class="font-semibold"><?php echo number_format($sysInfo['load'][2], 2); ?></span>
                    </div>
                    <div class="flex justify-between items-center py-3 border-b border-white/10">
                        <span class="text-white/80">YSFReflector Version</span>
                        <span class="font-semibold text-sm"><?php echo getYSFReflectorVersion(); ?></span>
                    </div>
                    <div class="flex justify-between items-center py-3">
                        <span class="text-white/80">Dashboard Version</span>
                        <span class="font-semibold"><?php echo VERSION; ?></span>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>

        <!-- DG-ID Rooms: names from DGID_DESCRIPTIONS (shown only when that option is defined) -->
        <div id="dgid-rooms-section" class="card-glossy p-6 mb-8" style="display:none">
            <h2 class="text-2xl font-bold mb-6 flex items-center">
                <svg class="w-6 h-6 mr-3 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
                DG-ID Rooms
            </h2>
            <div id="dgid-rooms-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3"></div>
        </div>
        <?php $listsHtml = ob_get_clean(); ?>

        <?php ob_start(); ?>
        <!-- Last Heard List -->
        <div class="card-glossy p-6 mb-8">
            <h2 class="text-2xl font-bold mb-6 flex items-center">
                <svg class="w-6 h-6 mr-3 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"></path>
                </svg>
                Last Heard List
            </h2>
            <div class="overflow-x-auto">
                <table class="table-glossy">
                    <thead>
                        <tr>
                            <th>Time (<?php echo TIMEZONE;?>)</th>
                            <th>Callsign</th>
                            <th>Target</th>
                            <th>Gateway</th>
                            <th id="last-heard-th-dgid" style="<?php echo $hasDgid ? '' : 'display:none'; ?>">DG-ID</th>
                            <th id="last-heard-th-map" style="display:none">Map</th>
                        </tr>
                    </thead>
                    <tbody id="last-heard-table-body">
                        <tr><td colspan="5" class="text-center text-white/60">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
        $lastHeardHtml = ob_get_clean();
        echo $lastHeardFirst ? ($lastHeardHtml . $listsHtml) : ($listsHtml . $lastHeardHtml);
        ?>

        <!-- Footer -->
        <div class="card-glossy p-6 text-center">
            <div class="text-sm text-white/80">
                <?php
                $lastReload = new DateTime();
                $lastReload->setTimezone(new DateTimeZone(TIMEZONE));
                echo "YSFReflector-Dashboard2 V".VERSION." | Last Reload ".$lastReload->format('Y-m-d, H:i:s')." (".TIMEZONE.")";
                if ($hasDgid) {
                    echo " | DG-ID source: ".($dash['dgid_source'] === 'collector' ? 'collector3' : 'log only')." (collector3: ".htmlspecialchars($dash['collector_status'], ENT_QUOTES, 'UTF-8').")";
                }
                $time = microtime();
                $time = explode(' ', $time);
                $time = $time[1] + $time[0];
                $finish = $time;
                $total_time = round(($finish - $start), 4);
                echo ' | Page generated in '.$total_time.' seconds';
                ?>
            </div>
            <div class="mt-3">
                <a href="https://github.com/ShaYmez/YSFReflector-Dashboard2" target="_blank" rel="noopener noreferrer" class="text-blue-400 hover:text-blue-300 underline text-sm">
                    Get your own at GitHub
                </a>
            </div>
        </div>
    </div>
    
    <!-- Position map (OpenStreetMap embed, loaded only when a Map button is clicked) -->
    <div id="map-modal" style="display:none" class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4">
        <div class="card-glossy w-full max-w-3xl p-4" style="background:rgba(15,23,42,0.97)">
            <div class="flex items-center justify-between mb-3">
                <h3 id="map-title" class="text-xl font-bold"></h3>
                <button type="button" id="map-close" class="px-3 py-1 rounded-lg bg-white/10 hover:bg-white/20">&times; Close</button>
            </div>
            <iframe id="map-frame" title="Position" class="w-full rounded-lg border border-white/20" style="height:60vh" loading="lazy" referrerpolicy="no-referrer"></iframe>
            <p class="mt-3 text-sm"><a id="map-open" target="_blank" rel="noopener noreferrer" class="text-blue-300 hover:text-blue-200 underline">Open larger map</a></p>
        </div>
    </div>

    <!-- Live dashboard: first render from the server payload, then refreshed on LIVE_REFRESH_SECONDS -->
    <script>
        // Same payload that api/dashboard_data.php returns (already escaped/GDPR-filtered server side)
        const initialDashboard = <?php echo json_encode($dash, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

        function fmtDuration(sec) {
            sec = Math.max(0, parseInt(sec, 10) || 0);
            return Math.floor(sec / 60) + ':' + ('0' + (sec % 60)).slice(-2);
        }

        function shownDuration(el, now) {
            const at = parseInt(el.getAttribute('data-at'), 10);
            const base = parseInt(el.getAttribute('data-sec'), 10) || 0;
            if (!at) return base;
            return base + Math.max(0, Math.floor((now - at) / 1000));
        }

        // Keep the second already on screen. A refresh only moves the clock when it is off by more than two seconds.
        function syncDuration(el, serverSec, key) {
            const now = Date.now();
            const same = el.getAttribute('data-key') === key && el.getAttribute('data-at');
            const shown = shownDuration(el, now);
            if (same && Math.abs(shown - serverSec) <= 2) {
                return;
            }
            el.setAttribute('data-key', key);
            el.setAttribute('data-sec', String(serverSec));
            el.setAttribute('data-at', String(now));
            el.textContent = fmtDuration(serverSec);
        }

        function paintDurations() {
            const now = Date.now();
            document.querySelectorAll('#tx-list .tx-dur').forEach(function(el) {
                if (!el.getAttribute('data-at')) return;
                const text = fmtDuration(shownDuration(el, now));
                if (el.textContent !== text) el.textContent = text;
            });
        }

        function txDurationKey(tx) {
            if (tx.id !== null && tx.id !== undefined && String(tx.id) !== '') {
                return String(tx.id);
            }
            return [tx.source || '', tx.gateway || '', tx.target || '', tx.timestamp || ''].join('|');
        }

        function attrEscape(value) {
            return String(value).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
        }

        function dgBadge(item) {
            if (item.dgid === null || item.dgid === undefined) {
                return '<span class="text-white/40">-</span>';
            }
            const tip = item.dgid_uncertain ? ' title="Estimated from the log (collector3 not available)"' : '';
            let html = '<span class="inline-flex items-center gap-2"' + tip + '><span class="px-2 py-0.5 rounded-md bg-blue-500/20 text-blue-300 font-semibold">' + item.dgid + '</span>';
            if (item.dgid_description) {
                html += '<span class="text-white/70 text-sm">' + item.dgid_description + '</span>';
            }
            return html + '</span>';
        }

        function callsignHtml(display, qrzLink) {
            if (qrzLink) {
                return '<a target="_blank" rel="noopener noreferrer" href="' + qrzLink + '" class="text-blue-300 hover:text-blue-200 underline">' + display + '</a>';
            }
            return display;
        }

        // Position (GPS) and APRS buttons; position map opens in a modal
        function geoButtons(item) {
            let html = '';
            if (item.lat !== undefined && item.lon !== undefined) {
                html += '<button type="button" class="map-btn px-2 py-0.5 rounded-md bg-emerald-500/20 text-emerald-300 text-xs font-semibold hover:bg-emerald-500/30" data-lat="' +
                    Number(item.lat) + '" data-lon="' + Number(item.lon) + '" data-title="' + (item.source_display || item.callsign_display || '') + '">Map</button>';
            }
            if (item.aprs_link) {
                html += ' <a target="_blank" rel="noopener noreferrer" href="' + item.aprs_link + '" class="px-2 py-0.5 rounded-md bg-blue-500/20 text-blue-300 text-xs font-semibold hover:bg-blue-500/30">APRS</a>';
            }
            return html;
        }

        function openMap(lat, lon, title) {
            if (!isFinite(lat) || !isFinite(lon)) return;
            const dx = 0.02, dy = 0.012;
            document.getElementById('map-title').innerHTML = title;
            document.getElementById('map-frame').src = 'https://www.openstreetmap.org/export/embed.html?bbox=' +
                (lon - dx).toFixed(5) + ',' + (lat - dy).toFixed(5) + ',' + (lon + dx).toFixed(5) + ',' + (lat + dy).toFixed(5) + '&layer=mapnik&marker=' + lat + ',' + lon;
            document.getElementById('map-open').href = 'https://www.openstreetmap.org/?mlat=' + lat + '&mlon=' + lon + '#map=14/' + lat + '/' + lon;
            document.getElementById('map-modal').style.display = 'flex';
        }

        function closeMap() {
            document.getElementById('map-modal').style.display = 'none';
            document.getElementById('map-frame').src = 'about:blank';
        }

        document.addEventListener('click', e => {
            const btn = e.target.closest('.map-btn');
            if (btn) {
                openMap(parseFloat(btn.dataset.lat), parseFloat(btn.dataset.lon), btn.dataset.title || '');
            } else if (e.target.id === 'map-modal' || e.target.closest('#map-close')) {
                closeMap();
            }
        });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') closeMap(); });

        // One card per transmission on the air (several can be active at the same time)
        function renderTx(streams) {
            const alertEl = document.getElementById('tx-alert');
            if (!alertEl) return;
            if (!streams || streams.length === 0) {
                alertEl.style.display = 'none';
                return;
            }
            alertEl.style.display = 'block';
            const txCount = document.getElementById('tx-count');
            txCount.textContent = streams.length > 1 ? streams.length + ' simultaneous' : '';
            txCount.style.display = streams.length > 1 ? '' : 'none';

            const kept = {};
            document.querySelectorAll('#tx-list .tx-dur').forEach(function(el) {
                const key = el.getAttribute('data-key');
                if (key && el.getAttribute('data-at')) {
                    kept[key] = { sec: el.getAttribute('data-sec'), at: el.getAttribute('data-at') };
                }
            });

            let html = '';
            streams.forEach(tx => {
                const hasRoom = (tx.dgid !== null && tx.dgid !== undefined);
                html += '<div class="rounded-xl bg-red-500/10 border border-red-500/30 p-4">';
                html += '<p class="text-white/60 text-xs uppercase tracking-wide">Callsign</p>';
                html += '<p class="text-2xl font-bold text-white mt-1">' + callsignHtml(tx.source_display, tx.qrz_link) + '</p>';
                html += '<div class="mt-3 rounded-lg bg-white/10 px-3 py-2">';
                html += '<p class="text-white/60 text-xs uppercase tracking-wide">Room (DG-ID)</p>';
                if (hasRoom) {
                    html += '<p class="text-lg font-bold text-blue-300">' + tx.dgid + (tx.dgid_description ? ' &middot; ' + tx.dgid_description : '') + '</p>';
                } else {
                    html += '<p class="text-lg font-bold text-white/40">-</p>';
                }
                html += '</div>';
                html += '<div class="grid grid-cols-2 gap-2 mt-3">';
                html += '<div><p class="text-white/60 text-xs uppercase tracking-wide">Target</p><p class="font-semibold">' + tx.target + '</p></div>';
                html += '<div><p class="text-white/60 text-xs uppercase tracking-wide">Via Gateway</p><p class="font-semibold">' + tx.gateway_display + '</p></div>';
                html += '</div>';
                const txGeo = geoButtons(tx);
                if (txGeo) html += '<div class="mt-2 flex gap-2">' + txGeo + '</div>';
                const key = txDurationKey(tx);
                const serverSec = parseInt(tx.duration, 10) || 0;
                html += '<p class="text-sm text-red-300 mt-2">On air <span class="tx-dur" data-key="' + attrEscape(key) + '" data-sec="' + serverSec + '">' + fmtDuration(serverSec) + '</span></p>';
                html += '</div>';
            });
            document.getElementById('tx-list').innerHTML = html;
            document.querySelectorAll('#tx-list .tx-dur').forEach(function(el) {
                const key = el.getAttribute('data-key');
                const serverSec = parseInt(el.getAttribute('data-sec'), 10) || 0;
                const prev = kept[key];
                if (prev) {
                    el.setAttribute('data-sec', prev.sec);
                    el.setAttribute('data-at', prev.at);
                }
                syncDuration(el, serverSec, key);
                const text = fmtDuration(shownDuration(el, Date.now()));
                if (el.textContent !== text) el.textContent = text;
            });
        }

        // DG-ID Rooms: number and name of every room defined in DGID_DESCRIPTIONS
        function renderDgidRooms(rooms) {
            const section = document.getElementById('dgid-rooms-section');
            if (!section) return;
            if (!rooms || rooms.length === 0) {
                section.style.display = 'none';
                return;
            }
            section.style.display = 'block';
            let html = '';
            rooms.forEach(room => {
                html += '<div class="flex items-center rounded-xl px-3 py-2 border ' + (room.on_air ? 'border-red-500/60 bg-red-500/10' : 'border-white/15 bg-white/5') + '">';
                html += '<span class="px-2 py-0.5 rounded-md bg-blue-500/20 text-blue-300 font-semibold mr-3">' + room.dgid + '</span>';
                html += '<span class="font-medium truncate">' + room.name + '</span>';
                if (room.on_air) html += '<span class="ml-auto inline-block w-2 h-2 bg-red-500 rounded-full animate-pulse"></span>';
                html += '</div>';
            });
            document.getElementById('dgid-rooms-grid').innerHTML = html;
        }

        function setColumnVisible(id, visible) {
            const el = document.getElementById(id);
            if (el) el.style.display = visible ? '' : 'none';
        }

        function renderGateways(gateways, hasDgid) {
            const tbody = document.getElementById('gateways-table-body');
            if (!tbody) return;
            setColumnVisible('gateways-th-dgid', hasDgid);

            if (gateways.length === 0) {
                tbody.innerHTML = '<tr><td colspan="' + (hasDgid ? 3 : 2) + '" class="text-center text-white/60">No gateways connected</td></tr>';
                return;
            }
            let html = '';
            gateways.forEach(gateway => {
                html += '<tr' + (gateway.on_air ? ' class="bg-red-500/10"' : '') + '><td>' + gateway.timestamp + '</td><td>';
                if (gateway.on_air) html += '<span class="inline-block w-2 h-2 bg-red-500 rounded-full mr-2 animate-pulse"></span>';
                html += gateway.callsign_display;
                if (gateway.on_air) {
                    html += (gateway.on_air_of > 1)
                        ? ' <span class="ml-2 px-2 py-0.5 rounded bg-amber-500/20 text-amber-300 text-xs whitespace-nowrap" title="Several connections share this callsign and DG-ID; the reflector does not say which one is transmitting">ON AIR &middot; 1 of ' + gateway.on_air_of + '</span>'
                        : ' <span class="ml-2 px-2 py-0.5 rounded bg-red-500/20 text-red-300 text-xs whitespace-nowrap">ON AIR</span>';
                }
                if (gateway.fixed) html += ' <span class="ml-2 px-2 py-0.5 rounded bg-purple-500/20 text-purple-300 text-xs">FIXED</span>';
                if (gateway.ip_display) html += ' <span class="ml-2 text-white/40 text-xs">' + gateway.ip_display + '</span>';
                html += '</td>';
                if (hasDgid) html += '<td>' + dgBadge(gateway) + '</td>';
                html += '</tr>';
            });
            tbody.innerHTML = html;
        }

        function renderLastHeard(lastHeard, hasDgid) {
            const tbody = document.getElementById('last-heard-table-body');
            if (!tbody) return;
            const hasMap = lastHeard.some(h => h.lat !== undefined || h.aprs_link);
            setColumnVisible('last-heard-th-dgid', hasDgid);
            setColumnVisible('last-heard-th-map', hasMap);

            if (lastHeard.length === 0) {
                tbody.innerHTML = '<tr><td colspan="' + (4 + (hasDgid ? 1 : 0) + (hasMap ? 1 : 0)) + '" class="text-center text-white/60">No activity recorded</td></tr>';
                return;
            }
            let html = '';
            lastHeard.forEach(heard => {
                html += '<tr><td>' + heard.time + '</td>';
                html += '<td>' + callsignHtml(heard.callsign_display, heard.qrz_link) + '</td>';
                html += '<td>' + heard.target + '</td><td>' + heard.gateway_display + '</td>';
                if (hasDgid) html += '<td>' + dgBadge(heard) + '</td>';
                if (hasMap) html += '<td>' + geoButtons({lat: heard.lat, lon: heard.lon, aprs_link: heard.aprs_link, source_display: heard.callsign_display}) + '</td>';
                html += '</tr>';
            });
            tbody.innerHTML = html;
        }

        function renderDashboard(data) {
            const hasDgid = !!data.has_dgid;
            renderTx(data.tx_streams);
            renderDgidRooms(data.dgid_rooms);

            const gatewayCountEl = document.getElementById('gateway-count');
            if (gatewayCountEl) gatewayCountEl.textContent = data.gateway_count;

            renderGateways(data.gateways, hasDgid);
            renderLastHeard(data.last_heard, hasDgid);
        }

        // Refresh period in milliseconds (config: define("LIVE_REFRESH_SECONDS", 2);  default 2, minimum 1)
        const refreshMs = <?php echo (int)round(max(1, (float)(defined('LIVE_REFRESH_SECONDS') ? LIVE_REFRESH_SECONDS : 2)) * 1000); ?>;
        let refreshTimer = null;

        function scheduleUpdate() {
            clearTimeout(refreshTimer);
            refreshTimer = setTimeout(updateDashboard, refreshMs);
        }

        // The next request starts only when the previous one finished, so a slow server never piles up requests
        function updateDashboard() {
            fetch('api/dashboard_data.php', { cache: 'no-store' })
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        console.error('Dashboard update failed:', data.error);
                        return;
                    }
                    renderDashboard(data);
                })
                .catch(error => {
                    console.error('Error fetching dashboard data:', error);
                })
                .finally(() => {
                    if (!document.hidden) scheduleUpdate();
                });
        }

        setInterval(paintDurations, 200);

        // Hidden tab: stop polling; refresh immediately when it becomes visible again
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                clearTimeout(refreshTimer);
            } else {
                updateDashboard();
            }
        });

        renderDashboard(initialDashboard);
        scheduleUpdate();
    </script>
</body>
</html>
