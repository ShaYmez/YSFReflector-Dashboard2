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

Live tables refresh every 5 seconds in the browser (`REFRESHAFTER` is unused).

```php
define("LAST_HEARD_FIRST", true);   // last heard above linked list
define("SHOW_SYSTEM_INFO", false);  // hide uptime / load panel
```

## pYSFReflector3: DG-ID rooms and multi-stream (`config/config.php`)

When the reflector is pYSFReflector3 the dashboard detects DG-IDs from the reflector log
(no collector or SQLite database needed) and automatically shows:

- a **Rooms (DG-ID)** panel: gateways connected to each DG-ID, users heard on it and every
  transmission on the air in that room;
- one **TRANSMITTING** card per simultaneous stream (several DG-IDs can be talking at once);
- a **DG-ID** column in *Connected Gateways* and *Last Heard*.

All of this is hidden on the stock G4KLX YSFReflector, which has no DG-IDs.

```php
// Optional: names shown next to each DG-ID
define("DGID_DESCRIPTIONS", array("9" => "Local_reflector", "22" => "MP_Italia", "31" => "MP_Sardegna"));
define("ROOM_USER_WINDOW", 3600);   // seconds a user stays listed in a room after being heard (default 3600)
define("ROOM_USER_LIMIT", 15);      // max users listed per room (default 15)
define("SHOW_GATEWAY_IP", false);   // show gateway IP:port (last octet hidden) to tell same-callsign gateways apart
```

Notes:

- The reflector only sees gateways and talkers, so a user appears in a room when he has been
  heard on it, not while merely listening.
- The log identifies a gateway by callsign only. If two gateways share a callsign **and** are on
  different DG-IDs, a stream through them is shown with `?` until it can be told apart; the full
  gateway list (every 2 minutes) corrects it.
- Keep `FileLevel=1` (the default) or `0` in the `[Log]` section of `pysfreflector.ini`; level 2 hides the `Adding` / `Changed DG-ID` / transmission lines the dashboard reads.

## Support

- Issues: https://github.com/ShaYmez/YSFReflector-Dashboard2/issues
- Live example: https://ysf.freestar.network
