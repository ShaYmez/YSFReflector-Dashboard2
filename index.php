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
define("VERSION", "2.1.0");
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

        <!-- Rooms (DG-ID): gateways, users heard and live transmissions per room (pYSFReflector3) -->
        <div id="rooms-section" class="card-glossy p-6 mb-8" style="display:none">
            <h2 class="text-2xl font-bold mb-6 flex items-center">
                <svg class="w-6 h-6 mr-3 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
                Rooms (DG-ID)
            </h2>
            <div id="rooms-grid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4"></div>
            <p class="text-xs text-white/50 mt-4">Users are listed in the room where they were last heard (last hour). <span class="text-amber-300">?</span> = the DG-ID could not be told apart (several gateways share the callsign).</p>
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
    
    <!-- Live dashboard: first render from the server payload, then refreshed every 5 seconds -->
    <script>
        // Same payload that api/dashboard_data.php returns (already escaped/GDPR-filtered server side)
        const initialDashboard = <?php echo json_encode($dash, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

        function fmtDuration(sec) {
            sec = Math.max(0, parseInt(sec, 10) || 0);
            return Math.floor(sec / 60) + ':' + ('0' + (sec % 60)).slice(-2);
        }

        function dgBadge(item) {
            if (item.dgid === null || item.dgid === undefined) {
                return '<span class="text-white/40">-</span>';
            }
            let html = '<span class="inline-flex items-center gap-2"><span class="px-2 py-0.5 rounded-md bg-blue-500/20 text-blue-300 font-semibold">' +
                item.dgid + (item.dgid_uncertain ? '<span class="text-amber-300" title="DG-ID not certain: several gateways share this callsign">?</span>' : '') + '</span>';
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

        // One card per transmission on the air (several can be active at the same time)
        function renderTx(streams) {
            const alertEl = document.getElementById('tx-alert');
            if (!alertEl) return;
            if (!streams || streams.length === 0) {
                alertEl.style.display = 'none';
                return;
            }
            alertEl.style.display = 'block';
            document.getElementById('tx-count').textContent = streams.length > 1 ? streams.length + ' simultaneous' : '';

            let html = '';
            streams.forEach(tx => {
                html += '<div class="rounded-xl bg-red-500/10 border border-red-500/30 p-4">';
                html += '<div class="flex items-center justify-between">';
                html += '<p class="text-white/60 text-xs uppercase tracking-wide">Callsign</p>';
                html += (tx.dgid !== null && tx.dgid !== undefined) ? dgBadge(tx) : '';
                html += '</div>';
                html += '<p class="text-2xl font-bold text-white mt-1">' + callsignHtml(tx.source_display, tx.qrz_link) + '</p>';
                html += '<div class="grid grid-cols-2 gap-2 mt-3">';
                html += '<div><p class="text-white/60 text-xs uppercase tracking-wide">Target</p><p class="font-semibold">' + tx.target + '</p></div>';
                html += '<div><p class="text-white/60 text-xs uppercase tracking-wide">Via Gateway</p><p class="font-semibold">' + tx.gateway_display + '</p></div>';
                html += '</div>';
                html += '<p class="text-sm text-red-300 mt-2">On air ' + fmtDuration(tx.duration) + '</p>';
                html += '</div>';
            });
            document.getElementById('tx-list').innerHTML = html;
        }

        // Rooms: who is connected and who is talking, per DG-ID
        function renderRooms(rooms, hasDgid) {
            const section = document.getElementById('rooms-section');
            if (!section) return;
            if (!hasDgid) {
                section.style.display = 'none';
                return;
            }
            section.style.display = 'block';
            const grid = document.getElementById('rooms-grid');
            if (!rooms || rooms.length === 0) {
                grid.innerHTML = '<p class="text-white/60">No active rooms</p>';
                return;
            }

            let html = '';
            rooms.forEach(room => {
                const onAir = room.tx.length > 0;
                html += '<div class="rounded-xl p-4 border ' + (onAir ? 'border-red-500/60 bg-red-500/10' : 'border-white/15 bg-white/5') + '">';
                html += '<div class="flex items-start justify-between mb-3"><div>';
                html += '<p class="text-2xl font-bold">DG-ID ' + room.dgid + '</p>';
                if (room.description) {
                    html += '<p class="text-sm text-white/60">' + room.description + '</p>';
                }
                html += '</div><span class="px-2 py-1 rounded-full text-xs font-semibold bg-blue-500/20 text-blue-300">' +
                    room.gateways.length + (room.gateways.length === 1 ? ' gateway' : ' gateways') + '</span></div>';

                // Every transmission currently on the air in this room
                room.tx.forEach(tx => {
                    html += '<div class="flex items-center justify-between rounded-lg bg-red-500/20 px-3 py-2 mb-2">';
                    html += '<div class="flex items-center min-w-0"><span class="inline-block w-2 h-2 bg-red-500 rounded-full mr-2 animate-pulse"></span>';
                    html += '<span class="font-bold">' + callsignHtml(tx.source_display, tx.qrz_link) + '</span>';
                    html += '<span class="text-white/60 text-sm ml-2 truncate">&rarr; ' + tx.target + ' via ' + tx.gateway_display + '</span></div>';
                    html += '<span class="text-sm text-red-300 ml-2">' + fmtDuration(tx.duration) + '</span></div>';
                });

                html += '<p class="text-xs uppercase tracking-wide text-white/50 mt-3 mb-1">Gateways</p><div class="flex flex-wrap gap-2">';
                if (room.gateways.length === 0) {
                    html += '<span class="text-white/40 text-sm">none connected</span>';
                }
                room.gateways.forEach(gw => {
                    html += '<span class="px-2 py-1 rounded-md bg-white/10 text-sm">' + gw.callsign_display;
                    if (gw.fixed) html += ' <span class="text-purple-300 text-xs">FIXED</span>';
                    if (gw.ip_display) html += ' <span class="text-white/40 text-xs">' + gw.ip_display + '</span>';
                    html += '</span>';
                });
                html += '</div>';

                html += '<p class="text-xs uppercase tracking-wide text-white/50 mt-3 mb-1">Users heard</p>';
                if (room.users.length === 0) {
                    html += '<p class="text-white/40 text-sm">nobody heard recently</p>';
                } else {
                    html += '<ul class="space-y-1">';
                    room.users.forEach(u => {
                        html += '<li class="flex items-center justify-between text-sm"><span>';
                        if (u.on_air) html += '<span class="inline-block w-2 h-2 bg-red-500 rounded-full mr-2 animate-pulse"></span>';
                        html += callsignHtml(u.callsign_display, u.qrz_link);
                        if (u.dgid_uncertain) html += '<span class="text-amber-300" title="DG-ID not certain">?</span>';
                        html += ' <span class="text-white/40">via ' + u.gateway_display + '</span></span>';
                        html += '<span class="text-white/50">' + String(u.time).substring(11) + '</span></li>';
                    });
                    html += '</ul>';
                }
                html += '</div>';
            });
            grid.innerHTML = html;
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
                html += '<tr><td>' + gateway.timestamp + '</td><td>' + gateway.callsign_display;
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
            setColumnVisible('last-heard-th-dgid', hasDgid);

            if (lastHeard.length === 0) {
                tbody.innerHTML = '<tr><td colspan="' + (hasDgid ? 5 : 4) + '" class="text-center text-white/60">No activity recorded</td></tr>';
                return;
            }
            let html = '';
            lastHeard.forEach(heard => {
                html += '<tr><td>' + heard.time + '</td>';
                html += '<td>' + callsignHtml(heard.callsign_display, heard.qrz_link) + '</td>';
                html += '<td>' + heard.target + '</td><td>' + heard.gateway_display + '</td>';
                if (hasDgid) html += '<td>' + dgBadge(heard) + '</td>';
                html += '</tr>';
            });
            tbody.innerHTML = html;
        }

        function renderDashboard(data) {
            const hasDgid = !!data.has_dgid;
            renderTx(data.tx_streams);
            renderRooms(data.rooms, hasDgid);

            const gatewayCountEl = document.getElementById('gateway-count');
            if (gatewayCountEl) gatewayCountEl.textContent = data.gateway_count;

            renderGateways(data.gateways, hasDgid);
            renderLastHeard(data.last_heard, hasDgid);
        }

        function updateDashboard() {
            fetch('api/dashboard_data.php')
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
                });
        }

        renderDashboard(initialDashboard);
        setInterval(updateDashboard, 5000);
    </script>
</body>
</html>
