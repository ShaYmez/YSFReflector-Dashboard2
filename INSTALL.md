# YSFReflector-Dashboard2 — Installation Guide

For **your own** G4KLX YSFReflector or IU5JAE pYSFReflector (any reflector ID, any host). This is the official Dashboard2 used on FreeSTAR and by independent reflector operators.

## Prerequisites

- Linux (Debian/Ubuntu recommended)
- Working **YSFReflector** (G4KLX) or **pYSFReflector**
- PHP 7.4–8.3 (`php`, `php-cli`, `php-mbstring`)
- Node.js >= 16.x (to build CSS once)
- Apache or Nginx
- Git

## 1. Install packages (Debian/Ubuntu)

```bash
sudo apt update
sudo apt install -y apache2 php php-cli php-mbstring php-xml git nodejs npm
# or: sudo apt install -y nginx php-fpm php-cli php-mbstring git nodejs npm
```

## 2. Clone

```bash
cd /var/www/html
sudo git clone https://github.com/ShaYmez/YSFReflector-Dashboard2.git
cd YSFReflector-Dashboard2
```

Default branch is **`master`**.

## 3. Build CSS

```bash
sudo npm install
sudo npm run build:css
```

## 4. Permissions

```bash
sudo chown -R www-data:www-data /var/www/html/YSFReflector-Dashboard2
sudo chmod -R 755 /var/www/html/YSFReflector-Dashboard2
sudo mkdir -p /var/www/html/YSFReflector-Dashboard2/config
sudo chown www-data:www-data /var/www/html/YSFReflector-Dashboard2/config
sudo chmod 775 /var/www/html/YSFReflector-Dashboard2/config
```

Replace `www-data` with `apache` / `nginx` if needed. **Do not use `chmod 777`.**

## 5. Virtual host

### Apache

Create `/etc/apache2/sites-available/ysf-dashboard.conf`:

```apache
<VirtualHost *:80>
    ServerName ysf.yourdomain.com
    DocumentRoot /var/www/html/YSFReflector-Dashboard2

    <Directory /var/www/html/YSFReflector-Dashboard2>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    <Directory /var/www/html/YSFReflector-Dashboard2/config>
        Require all denied
    </Directory>
    <Directory /var/www/html/YSFReflector-Dashboard2/.git>
        Require all denied
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/ysf-dashboard-error.log
    CustomLog ${APACHE_LOG_DIR}/ysf-dashboard-access.log combined
</VirtualHost>
```

```bash
sudo a2ensite ysf-dashboard
sudo systemctl reload apache2
```

Point DNS (or a hosts file) at this server, then open `http://ysf.yourdomain.com/setup.php`.

### Nginx

Create `/etc/nginx/sites-available/ysf-dashboard`:

```nginx
server {
    listen 80;
    server_name ysf.yourdomain.com;
    root /var/www/html/YSFReflector-Dashboard2;
    index index.php index.html;

    location / {
        try_files $uri $uri/ =404;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
    }

    location ~ /\.(git|ht) {
        deny all;
    }

    location ^~ /config/ {
        deny all;
    }

    location ^~ /include/ {
        deny all;
    }
}
```

Adjust the PHP-FPM socket to your version (`php7.4-fpm.sock`, `php8.3-fpm.sock`, …).

```bash
sudo ln -s /etc/nginx/sites-available/ysf-dashboard /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

## 6. Setup wizard

1. Browse to `http://ysf.yourdomain.com/setup.php`
2. Set dashboard name, tagline, logo, log path, and `YSFReflector.ini` path
3. Save, then **delete setup.php**:

```bash
sudo rm /var/www/html/YSFReflector-Dashboard2/setup.php
```

YSFReflector logs (dated or logrotate) are both supported:

```ini
[Log]
FilePath=/var/log/YSFReflector/
FileRoot=YSFReflector
FileRotate=1
```

The web user must be able to **read** that directory.

YSFReflector / pYSFReflector `[Info]` Name, Id, and Description are shown in the header.

## HTTPS

```bash
sudo apt install -y certbot python3-certbot-apache   # or python3-certbot-nginx
sudo certbot --apache -d ysf.yourdomain.com
```

## Updating

Always pull **`master`** as the owner of the clone (usually root), then restore `www-data` ownership. That avoids `fatal: detected dubious ownership` and `cannot open '.git/FETCH_HEAD': Permission denied`.

```bash
cd /var/www/html/YSFReflector-Dashboard2
sudo git pull origin master
sudo npm install
sudo npm run build:css
sudo chown -R www-data:www-data .
sudo rm -f setup.php
```

If git still complains about ownership:

```bash
sudo git config --global --add safe.directory /var/www/html/YSFReflector-Dashboard2
```

## Layout options (`config/config.php`)

The page refreshes itself in the browser every 2 seconds by default (`REFRESHAFTER` is unused). Change it with
`define("LIVE_REFRESH_SECONDS", 1);` (minimum 1; decimals like `1.5` work). Each refresh reads the log and the collector
database on the server, so on a busy reflector with a very large log keep it at 2 or more. Polling pauses while the
browser tab is hidden.

```php
define("LAST_HEARD_FIRST", true);   // last heard above linked list
define("SHOW_SYSTEM_INFO", false);  // hide uptime / load panel
define("LOG_TIMEZONE", "Europe/London"); // zone of the timestamps in the reflector log
define("TIMEZONE", "Europe/London");     // zone shown on the dashboard
```

`LOG_TIMEZONE` is the clock the reflector writes. `TIMEZONE` is only the clock on the page. A new setup sets both to the timezone you pick. An existing config that calls `date_default_timezone_set('UTC')` and does not define `LOG_TIMEZONE` still reads the log as UTC. Re-running `setup.php` keeps defines the wizard does not own, and rewrites the options above from the form.

## pYSFReflector3: DG-ID and multi-stream (`config/config.php`)

With pYSFReflector3 the dashboard shows the DG-ID of every gateway, transmission and last-heard entry,
one **TRANSMITTING** card per simultaneous stream, and an **ON AIR** marker on the gateway that is
transmitting. All of it is hidden on the stock G4KLX YSFReflector, which has no DG-IDs.

### Exact DG-ID: collector3 (recommended)

The reflector text log does not say on which DG-ID a transmission went out. When two gateways share a
callsign on different DG-IDs the log alone cannot tell which one is talking. The `collector3.py` service
that ships with pYSFReflector3 records every stream with its exact DG-ID in `collector3.db`; the dashboard
matches those records with the stream id written in the log, so the DG-ID is exact.

```php
define("COLLECTOR_DB", "/opt/pYSFReflector3/collector3.db");   // only needed if the database is somewhere else
// Optional: room names (if missing, the names set in collector3.py are used)
define("DGID_DESCRIPTIONS", array("9" => "Local_reflector", "22" => "MP_Italia", "31" => "MP_Sardegna"));
define("SHOW_GATEWAY_IP", false);   // show gateway IP:port (last octet hidden) to tell same-callsign gateways apart
```

Requirements:

- `collector3` running (`systemctl status collector`) and PHP with the `sqlite3` extension (`sudo apt install php-sqlite3`, then reload the web server).
- The web server user (e.g. `www-data`) must be able to read the database and its folder:
  `sudo chmod 755 /opt/pysfreflector && sudo chmod 644 /opt/pysfreflector/collector3.db`.
- The page footer shows `DG-ID source: collector3 (collector3: ok, N streams, local DG-ID X)` when the database is in use.
  If it says `log only`, the text in brackets tells why (file not found, not readable, PHP sqlite3 missing, ...).
- **Local room:** transmissions in the reflector's local DG-ID are reported by pYSF3 with a negative number. The dashboard
  translates it with the local DG-ID, taken in this order from: the collector database, `define("LOCAL_DGID", 15);` in
  `config/config.php`, `local=` in the `[DGID]` section of `pysfreflector.ini` (the one set in the dashboard config, or the one next to the database). If the footer says `local DG-ID unknown`,
  set `LOCAL_DGID`.

### Two connections with the same callsign (and the same room)

The reflector log and the collector only carry the **callsign** of the gateway a transmission came through, not its
IP:port. When two connections share callsign and DG-ID the dashboard cannot know which one is talking, so both are marked
`ON AIR · 1 of 2` (never "both are transmitting").

To make it exact, add one log line to pYSFReflector3 (`YSFReflector`, right after the `Received data from` line; also in
`pYSFReflector3-gateway-address.patch`):

```python
printlog(1, '<' + str(tx[5]).zfill(7) + '> Gateway address ' + str(gw_tx[0]) + ':' + str(gw_tx[1]))
```

Restart the reflector. The dashboard reads that line and marks exactly the connection (IP:port) that is transmitting;
it also gives the exact DG-ID in log-only mode. The line is optional and harmless for other tools.

### Position (GPS) and APRS

If the radio sends GPS data, `collector3` stores it and the dashboard shows a **Map** button (OpenStreetMap, opened in a
window only when clicked) and an **APRS** link (when APRS is enabled in the reflector) in the live card and in Last Heard.
Nothing is loaded from OpenStreetMap until the button is pressed. In GDPR mode positions and APRS links are never shown.

### DG-ID Rooms block

If `DGID_DESCRIPTIONS` is defined, a **DG-ID Rooms** block lists every room with its number and name (a red dot marks a
room with a transmission on the air). If the option is not defined the block is not shown.

```php
define("DGID_DESCRIPTIONS", array("15" => "test", "44" => "Chiriqui-Link", "22" => "Panama"));
```

### How fast Connected Gateways updates

The list follows the reflector log line by line (connections, disconnections, room changes), so it changes as fast as the
rest of the page (`LIVE_REFRESH_SECONDS`, there is no separate setting). Two delays come from the reflector itself and
cannot be shortened from the dashboard: a gateway that disappears without disconnecting is removed by the reflector
after 60 seconds, and a change the reflector makes without writing it in the log (reload of the home DG-ID file) is only
seen in the full list that the reflector writes every 120 seconds.

### Without collector3 (log only)

The dashboard still works from the log (`Adding`, `Changed DG-ID`, the periodic gateway list). A transmission
through a callsign that is connected on several DG-IDs is then shown with `-` instead of a guessed DG-ID,
and none of those gateways is marked ON AIR. A callsign with only one connection is marked ON AIR.
Keep `FileLevel=1` (or `0`) in the `[Log]` section of
`pysfreflector.ini` so those lines are written.

## Support

- Issues: https://github.com/ShaYmez/YSFReflector-Dashboard2/issues
- Live example: https://ysf.freestar.network
