# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.1.9] - 2026-12-15

### Fixed
- The On air counter moves one second at a time. A dashboard refresh no longer restarts it, so the number does not sit still and then jump.

## [2.1.8] - 2026-12-14

### Fixed
- Unknown DG-ID no longer marks every same-callsign gateway ON AIR. A single connection is still marked; several connections are marked only when the room matches (`1 of N` in that room).
- A locked, missing-table, or unreadable `collector3.db` no longer takes the dashboard down. The collector query is limited to open streams and the stream ids in the current log, and the database is opened read-only.
- Log stamps follow `LOG_TIMEZONE` (or the PHP default timezone) instead of a hardcoded UTC suffix.
- GDPR mode omits the raw callsign from the JSON as well as from the page.
- Saving `setup.php` again keeps the pYSFReflector3 options and any define the wizard does not own.
- A transmission longer than 180 seconds stays on the air while data lines are still arriving, or while collector3 still marks the stream TX. The 180 second window is from the latest data line.
- Collector rows that match both the open-stream query and the log id list are kept once, so a log line without a stream id can still take the exact DG-ID.
- A negative collector DG-ID with no known local room no longer keeps the log's guessed room as if it were exact.
- The PDO collector connection uses the same 1500 ms busy timeout as SQLite3.

## [2.1.7] - 2026-12-13

### Added
- **DG-ID Rooms** block (number and name of each room), shown only when `DGID_DESCRIPTIONS` is defined in `config/config.php`.

### Fixed
- **Connected Gateways showed the wrong room for up to 2 minutes** after a gateway connected and chose its room with an options
  packet (`Static DG-ID (n) via Options for ...`). That line is now followed in real time; with several connections of
  the same callsign it applies to the newest one.
- ON AIR badge no longer wraps onto two lines.

---

## [2.1.6] - 2026-12-13

### Added
- **Position map**: Map button (OpenStreetMap, loaded on click) and APRS link for transmissions with GPS, in the live card and in
  Last Heard (new *Map* column, shown only when there is something to show). Read from `latitude`, `longitude`, `aprs` of
  `collector3.db`; invalid positions (999) are ignored; hidden in GDPR mode. Older databases without those columns keep working.
- **Exact gateway for same-callsign connections**: optional `Gateway address` line for pYSFReflector3 (`pYSFReflector3-gateway-address.patch`).
  With it, only the connection (IP:port) that transmits is marked ON AIR, and the DG-ID is exact even without collector3.

### Changed
- Without that line, several connections that match the transmission (same callsign and DG-ID) are marked `ON AIR · 1 of N`
  instead of all being shown as transmitting.

---

## [2.1.5] - 2026-12-13

### Added
- `LIVE_REFRESH_SECONDS` option (default 2 s, was a fixed 5 s; minimum 1).
- "On air" timers count every second between refreshes.

### Changed
- A new request starts only after the previous one finished (no piling up on a slow server), and polling pauses while the
  tab is hidden and resumes immediately when it is shown again.

---

## [2.1.4] - 2026-12-13

### Changed
- Default collector database is now `/opt/pYSFReflector3/collector3.db`; `/opt/pysfreflector/collector3.db` is tried as well, so no
  configuration is needed with the standard pYSFReflector3 install. `COLLECTOR_DB` still overrides both.
- The local DG-ID is also read from the `pysfreflector.ini` located next to the collector database.
- The footer lists the paths tried when the database is not found.

---

## [2.1.3] - 2026-12-13

### Fixed
- Room / DG-ID empty in TRANSMITTING and Last Heard, and both same-callsign gateways ON AIR, when the transmission is in
  the reflector's **local room** and `collector3.db` has no local DG-ID (empty `reflector` table). The local DG-ID now also
  comes from `LOCAL_DGID` (config) or `local=` in the `[DGID]` section of `pysfreflector.ini`.
- A stream with unknown DG-ID no longer marks every same-callsign gateway ON AIR; none is marked unless the callsign has a
  single connection.
- Streams are matched with the collector database also when the log line has no stream id (open stream of that user
  through that gateway).

### Added
- The footer shows why the collector database is or is not used (`collector_status` in the API too).

---

## [2.1.2] - 2026-12-12

### Fixed
- **Two gateways with the same callsign, one in the reflector's local room: both showed ON AIR.** For a stream of the
  local room pYSFReflector3 reports a negative value (`-<gateway id>`) instead of the DG-ID; it is now translated to the
  reflector's local DG-ID (`dgid_loc` in `collector3.db`), so only the gateway of the room being used is marked.
- The **TRANSMITTING** card now has a dedicated *Room (DG-ID)* field with number and room name of the room the
  transmission is actually going out on (the radio may send DG-ID 00).
- Room names fall back to the names configured in `collector3.py` when `DGID_DESCRIPTIONS` has no entry.

---

## [2.1.1] - 2026-12-12

### Fixed
- **Wrong DG-ID for a transmission** when several gateways share a callsign on different DG-IDs. The DG-ID of each
  stream is now read from the pYSFReflector3 collector database (`collector3.db`, matched by stream id), which holds the
  exact value sent by the reflector. Without the collector, an ambiguous stream shows `-` instead of a guess.
- The gateway that is transmitting is marked **ON AIR** in Connected Gateways (same-callsign gateways on different
  DG-IDs are told apart).
- Removed the `?` next to DG-IDs in Last Heard / Connected Gateways (an estimate now only has a tooltip).

### Removed
- The **Rooms (DG-ID)** panel and its options (`ROOM_USER_WINDOW`, `ROOM_USER_LIMIT`).

### Added
- `COLLECTOR_DB` option (default `/opt/pysfreflector/collector3.db`) and `dgid_source` in the API; the footer shows which
  source is in use.

---

## [2.1.0] - 2026-12-12

### Added
- **pYSFReflector3 DG-ID support** in Connected Gateways, Last Heard and the live transmission cards.
- **Simultaneous transmissions**: streams are tracked by stream id, one card each; `api/dashboard_data.php` gains
  `tx_streams` and `has_dgid` (`tx_status` kept for compatibility).
- Optional `DGID_DESCRIPTIONS` and `SHOW_GATEWAY_IP`.

### Fixed
- **Connected Gateways merged stations with the same callsign**: gateways are now identified by IP:port.
- Connected gateways follow `Adding` / `Removing` events between full lists.
- `Starting pYSFReflector` now clears the gateway list.
- Names are HTML-escaped and QRZ links URL-encoded; in GDPR mode QRZ links no longer expose the full callsign.

### Changed
- `index.php` and the API share one payload builder (`buildDashboardPayload()`).

---

## [2.0.3] - 2026-08-20

### Added
- SEO/AI: unique meta description, Open Graph, JSON-LD, `robots.txt`, `llms.txt`, `sitemap.php`, favicon.
- Layout options for community operators: `LAST_HEARD_FIRST` and `SHOW_SYSTEM_INFO` (defaults keep the current layout).
- Public INSTALL rewritten for independent YSFReflector / pYSFReflector hosts (virtual host, HTTPS, `master` branch, git ownership).

### Changed
- Apache examples disable directory indexes and deny `/config` and `/.git`.

### Removed
- Unused `api/tx_status.php`.

---

## [2.0.2] - 2026-08-20

### Fixed
- **Duplicate linked gateways** — Stop merging older "Currently linked" dumps when the newest dump is at the end of the log, and dedupe by callsign / IP:port (ignores keepalive counters such as `2/60`).
- **Last Heard garbage targets** — Only parse real QSO lines (`Received data from` / RF / network / `Transmission from`) and replace garbled dest fields (e.g. `*****FEJxu`) with `ALL`.
- **Logrotate / FileRotate=0** — Find `PREFIX-YYYY-MM-DD.log`, then `PREFIX.log`, then the newest `PREFIX-*.log`.
- **TX banner** — Consistent `TRANSMITTING...` wording.

### Removed
- Unused Chart.js CDN include.

## [2.0.1] - 2025-12-26

### Security
- **XSS Protection** - Added htmlspecialchars() escaping for all user-facing output to prevent cross-site scripting attacks
- **Input Validation** - Added parameter sanitization in getConfigItem() to prevent potential injection attacks
- **Command Injection Prevention** - Enhanced security of git output in getGitVersion() function
- **Safe File Operations** - Added file existence and readability checks in getYSFReflectorConfig()

### Fixed
- **TXing Disappearing Issue** - Increased TX timeout from 30 to 180 seconds to match standard amateur radio transmission timeout and prevent TX indicator from disappearing during active transmissions
- **TXing Duration Display** - Fixed getCurrentlyTXing() to display accurate QSO duration by calculating from transmission start instead of most recent data packet
- **TXing Callsign Accuracy** - Improved callsign tracking during overlapping transmissions to always show the correct active transmitter
- **Transmission End Detection** - Enhanced logic to properly detect when a transmission has ended by checking for end markers after the most recent data packet
- **Duration Calculation** - Now tracks backwards from most recent data to find when the same callsign started transmitting, providing accurate total QSO time
- **Error Handling** - Improved getConfigItem() with better bounds checking and empty array handling

### Changed
- Increased TX timeout from 30 to 180 seconds to align with standard amateur radio transmission timeout practices
- Updated package.json version to 2.0.1
- Updated browserslist database for latest browser compatibility

### Removed
- **Code Cleanup** - Removed unused functions: getMHZ(), isProcessRunning(), getOldYSFReflectorLog()
- **Dead Code** - Eliminated unused $oldlogLines variable

### Technical
- Rewrote getCurrentlyTXing() function with improved three-step algorithm:
  1. Find most recent transmission data to identify current transmitter
  2. Check for end markers after most recent data
  3. Calculate duration from actual transmission start time
- Increased `$txTimeout` from 30 to 180 seconds in getCurrentlyTXing() function to match standard ham radio timeout
- Added input validation with regex pattern matching in getConfigItem()
- Enhanced error logging in getYSFReflectorConfig()
- All PHP files pass syntax validation
- Zero NPM security vulnerabilities
- Updated documentation to reflect 180-second TX timeout
- Removed unused transmissionStartIndex variable for cleaner code
- Added comprehensive test coverage for TX detection scenarios

## [2.0.0] - 2025-12-25

### Added
- **Modern Glossy UI** - Complete redesign with beautiful glass-morphism design using Tailwind CSS 3.4
- **Fully Responsive Design** - Seamless experience across desktop, tablet, and mobile devices
- **Real-time Monitoring Dashboard** - Enhanced view of connected gateways, last heard list, and system statistics
- **Currently Transmitting (TXing) Indicator** - Prominent real-time alert showing active transmissions with pulsing animation, callsign, target, and gateway information
- **Initial Setup Wizard** - Easy first-time configuration with guided setup process
- **Branding Support** - Customizable dashboard name, tagline, and logo options
- **System Monitoring** - Comprehensive CPU load, temperature, disk usage, and uptime monitoring
- **Privacy Options** - GDPR-compliant callsign anonymization feature
- **QRZ Integration** - Optional clickable links to QRZ.com for callsigns in last heard list
- **Animated Background** - Beautiful gradient background with animated pulse effects
- **System Stats Grid** - Four-card grid showing connected gateways, CPU load, temperature, and disk usage
- **Connected Gateways Table** - Real-time display of currently connected gateways with timestamps
- **System Information Panel** - Detailed system uptime, load averages, and version information
- **Last Heard List** - Complete table of recent activity with callsign, target, and gateway information
- **Version Display** - Dashboard version shown in footer with YSFReflector version
- **Auto-refresh Support** - Configurable automatic page refresh interval
- **Page Generation Time** - Performance metrics displayed in footer

### Changed
- **Complete UI Overhaul** - Migrated from legacy design to modern Tailwind CSS-based interface
- **Enhanced Performance** - Optimized page generation and rendering
- **Improved Readability** - Better contrast and modern typography throughout the dashboard
- **Better Mobile Experience** - Responsive tables and card layouts for all screen sizes

### Technical
- **PHP Compatibility** - Tested and confirmed working with PHP 7.4, 8.0, 8.1, 8.2, and 8.3
- **YSFReflector Support** - Compatible with G4KLX YSFReflector (C++ implementation)
- **pYSFReflector Support** - Confirmed working with IU5JAE's Python implementation
- **Node.js Build System** - Integration with npm for CSS building and development
- **Tailwind CSS 3.4** - Modern utility-first CSS framework for styling
- **Chart.js Integration** - Support for future data visualization features
- **Modular Architecture** - Separated functions and tools into dedicated include files

### Security
- **Setup Security** - Instructions to remove setup.php after initial configuration
- **File Permissions** - Proper guidelines for secure file and directory permissions
- **HTTPS Ready** - Prepared for secure production deployments
- **GDPR Compliance** - Optional callsign anonymization for privacy requirements

### Documentation
- **Comprehensive README** - Complete installation and configuration guide
- **Installation Guide** - Step-by-step setup instructions for Apache and Nginx
- **Configuration Examples** - Sample configurations for web servers and YSFReflector
- **Screenshot Documentation** - Visual reference for dashboard appearance
- **Customization Guide** - Instructions for custom styling and branding

## Release Information

Version 2.0.0 represents a complete rewrite and modernization of the YSFReflector Dashboard. This major version includes a brand-new user interface, improved compatibility, and enhanced features while maintaining full backward compatibility with YSFReflector configurations.

### Upgrade Notes
- This is a major version release with significant UI changes
- All existing configuration from previous versions should be migrated through the setup wizard
- Ensure Node.js >= 16.x is installed for building CSS assets
- Run `npm install` and `npm run build:css` after updating

### Credits
- Designed by M0VUB (ShaYmez)
- Based on the original YSFReflector-Dashboard by DG9VH
- Compatible with pYSFReflector by IU5JAE
- Built with Tailwind CSS

---

**For more information, visit:** [GitHub Repository](https://github.com/ShaYmez/YSFReflector-Dashboard2)
