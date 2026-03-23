# BimmerTech Firmware Download — Symfony App

**Repository:** https://github.com/Zulfiqar44/tech-firmware

A Symfony 6.4 application that reimplements the BimmerTech CarPlay/Android Auto firmware download page and API endpoint, adding an admin panel for non-technical staff to manage software versions without touching code.

---

## System Requirements

| Requirement | Version |
|---|---|
| PHP | 8.2 or higher |
| PHP extensions | `pdo`, `pdo_sqlite`, `sqlite3`, `json`, `mbstring`, `xml` |
| Composer | 2.x |
| SQLite | 3.x (included with most Linux distributions) |

> **MySQL/MariaDB alternative:** The app uses SQLite by default for zero-configuration setup. To switch to MySQL, see the [Database Configuration](#database-configuration) section below.

---

## Installation

### 1. Clone / Extract the project

```bash
# If you received a zip file:
unzip bimmertech-firmware.zip
cd bimmertech-firmware

# Or if using git:
git clone <repository-url> bimmertech-firmware
cd bimmertech-firmware
```

### 2. Install PHP dependencies

```bash
composer install
```

### 3. Set up your environment

Copy the example environment file:
```bash
cp .env .env.local
```

Edit `.env.local` and change the admin credentials:
```dotenv
ADMIN_USERNAME=admin
ADMIN_PASSWORD=your-secure-password-here
```

> **Security note:** Change the password from the default `changeme` before running in any shared environment.

### 4. Create the database and run migrations

```bash
php bin/console doctrine:migrations:migrate --no-interaction
```

This creates the SQLite database at `var/data.db` and sets up the `software_version` table.

### 5. Import the firmware version data

```bash
php bin/console app:import-seed --force
```

This loads all 116 firmware versions from `data/seed.sql` into the database.

**Verify it worked:**
```bash
php bin/console dbal:run-sql "SELECT COUNT(*) FROM software_version"
# Should show: 116
```

---

## Running the Application

### Development server (built-in PHP)

```bash
php -S localhost:8000 -t public
```

Then open:
- **Customer download page:** http://localhost:8000/carplay/software-download
- **Admin panel:** http://localhost:8000/admin
- **API endpoint:** POST http://localhost:8000/api/carplay/software/version

### Production (Apache / Nginx)

Point your web server's document root to the `public/` directory.

**Apache** — add to your VirtualHost:
```apache
DocumentRoot /path/to/bimmertech-firmware/public
<Directory /path/to/bimmertech-firmware/public>
    AllowOverride All
    Require all granted
</Directory>
```

**Nginx:**
```nginx
root /path/to/bimmertech-firmware/public;
location / {
    try_files $uri /index.php$is_args$args;
}
location ~ \.php$ {
    fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
    fastcgi_split_path_info ^(.+\.php)(/.*)$;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
}
```

For production, set `APP_ENV=prod` in `.env.local` and clear the cache:
```bash
APP_ENV=prod php bin/console cache:clear
```

---

## Database Configuration

### Default: SQLite (zero configuration)

The app is pre-configured to use SQLite at `var/data.db`. No additional setup needed.

### Optional: Switch to MySQL / MariaDB

1. Edit `.env.local` and replace the `DATABASE_URL`:
   ```dotenv
   # MySQL 8.x
   DATABASE_URL="mysql://username:password@127.0.0.1:3306/bimmertech?serverVersion=8.0.32&charset=utf8mb4"

   # MariaDB 10.x
   DATABASE_URL="mysql://username:password@127.0.0.1:3306/bimmertech?serverVersion=10.11.2-MariaDB&charset=utf8mb4"
   ```

2. Create the database and run migrations:
   ```bash
   php bin/console doctrine:database:create
   php bin/console doctrine:migrations:migrate --no-interaction
   ```

3. Import data (adjust command for MySQL syntax if needed):
   ```bash
   php bin/console app:import-seed --force
   ```

---

## Admin Panel

**URL:** `/admin`
**Default credentials:**
- Username: `admin`
- Password: `changeme` *(change this in `.env.local`)*

### What you can do in the admin panel

- **View all software versions** — searchable, filterable by product family and latest status
- **Add a new version** — step-by-step form with inline help text
- **Edit an existing version** — update download links or mark as latest
- **Delete a version** — remove obsolete entries

---

## Managing Software Versions

### How to add a new firmware version (step-by-step)

1. Log in to the admin panel at `/admin`
2. Click **"+ Add New Version"** (green button on the dashboard) or **"Software Versions → New"** in the sidebar
3. Fill in the form:

   | Field | What to enter | Example |
   |---|---|---|
   | **Product Family Name** | Copy exactly from an existing entry | `MMI Prime CIC` |
   | **System Version (with v)** | New version string with leading `v` | `v3.3.8.mmipri.c` |
   | **System Version Alt (without v)** | Same string, no `v` at the start | `3.3.8.mmipri.c` |
   | **Is This the Latest Version?** | Toggle ON if this is the newest release | ✓ |
   | **General Download Link** | Google Drive folder URL (optional) | `https://drive.google.com/...` |
   | **ST Variant Download Link** | For ST hardware customers (optional) | `https://drive.google.com/...` |
   | **GD Variant Download Link** | For GD hardware customers (optional) | `https://drive.google.com/...` |

4. Click **Save**

> **Important:** When you toggle "Is Latest Version" to YES, the system automatically sets all other entries with the same Product Family Name to "not latest". You do not need to manually update old entries.

### Product Family Names (use exactly as shown)

| Name | Hardware type |
|---|---|
| `MMI Prime CIC` | Standard CIC |
| `MMI Prime NBT` | Standard NBT |
| `MMI Prime EVO` | Standard EVO |
| `MMI PRO CIC` | Standard CIC (PRO) |
| `MMI PRO NBT` | Standard NBT (PRO) |
| `MMI PRO EVO` | Standard EVO (PRO) |
| `LCI MMI Prime CIC` | LCI CIC |
| `LCI MMI Prime NBT` | LCI NBT |
| `LCI MMI Prime EVO` | LCI EVO |
| `LCI MMI PRO CIC` | LCI CIC (PRO) |
| `LCI MMI PRO NBT` | LCI NBT (PRO) |
| `LCI MMI PRO EVO` | LCI EVO (PRO) |

### Re-importing all data from scratch

If you ever need to wipe and re-import all firmware versions from the seed file:
```bash
php bin/console app:import-seed
# Answer 'yes' when prompted, or add --force to skip confirmation
```

---

## API Reference

### POST `/api/carplay/software/version`

Used internally by the download page. Identical to the original `ConnectedSiteController::softwareDownload` endpoint.

**Request (form data or JSON):**

| Parameter | Required | Description |
|---|---|---|
| `version` | Yes | Customer's current software version (with or without leading `v`) |
| `hwVersion` | Yes | Customer's hardware version |
| `mcuVersion` | No | Not used (accepted for compatibility) |

**HW Version patterns accepted:**

| Pattern | Type | Download variant |
|---|---|---|
| `CPAA_YYYY.MM.DD` | Standard | ST link |
| `CPAA_G_YYYY.MM.DD` | Standard | GD link |
| `B_C_YYYY.MM.DD` | LCI CIC | ST link |
| `B_N_G_YYYY.MM.DD` | LCI NBT | GD link |
| `B_E_G_YYYY.MM.DD` | LCI EVO | GD link |

**Response:**

```json
// Version found, update available:
{
    "versionExist": true,
    "msg": "The latest version of software is v3.3.7 ",
    "link": "https://...",
    "st": "https://...",
    "gd": ""
}

// Version found, already up to date:
{
    "versionExist": true,
    "msg": "Your system is upto date!",
    "link": "",
    "st": "",
    "gd": ""
}

// Version not found / HW version invalid:
{
    "versionExist": false,
    "msg": "There was a problem identifying your software. Contact us for help.",
    "link": "",
    "st": "",
    "gd": ""
}
```

---

## Project Structure

```
bimmertech-firmware/
├── src/
│   ├── Controller/
│   │   ├── Api/FirmwareController.php       # POST /api/carplay/software/version
│   │   ├── DownloadController.php           # GET /carplay/software-download
│   │   └── Admin/
│   │       ├── DashboardController.php      # EasyAdmin dashboard
│   │       ├── SoftwareVersionCrudController.php  # CRUD for versions
│   │       └── SecurityController.php       # Login/logout
│   ├── Entity/SoftwareVersion.php           # Doctrine entity
│   ├── Repository/SoftwareVersionRepository.php
│   ├── Security/
│   │   ├── AdminUser.php                    # Admin user model
│   │   └── AdminUserProvider.php            # Loads admin from .env
│   └── Command/ImportSeedCommand.php        # php bin/console app:import-seed
├── templates/
│   ├── base.html.twig
│   ├── download/index.html.twig             # Customer-facing page
│   └── admin/
│       ├── dashboard.html.twig
│       └── login.html.twig
├── migrations/                              # Doctrine migration (creates table)
├── data/
│   └── seed.sql                             # All 116 firmware versions
├── var/
│   └── data.db                             # SQLite database (auto-created)
├── .env                                     # Default config (commit this)
├── .env.local                               # Your local overrides (do NOT commit)
└── README.md
```

---

## Troubleshooting

### "SQLite3 extension not loaded"
```bash
# Ubuntu/Debian
sudo apt-get install php8.2-sqlite3

# Check it's enabled
php -m | grep sqlite
```

### "Permission denied on var/data.db"
```bash
chmod -R 775 var/
```

### "Cache issues after config change"
```bash
php bin/console cache:clear
```

### Admin password not working
Edit `.env.local`, update `ADMIN_PASSWORD`, then clear cache:
```bash
php bin/console cache:clear
```

---

## Before & After Comparison

### Before (Original System)

| Aspect | Original |
|---|---|
| **Technology** | Symfony (legacy AppBundle) + Vue.js frontend + JSON file for data |
| **API** | `ConnectedSiteController.php` reads `softwareversions.json` from disk |
| **Adding new versions** | Developer must edit `softwareversions.json` and potentially update hardcoded PHP patterns |
| **Deployment** | Requires developer involvement for every firmware release |
| **Admin access** | No admin panel — direct file editing only |
| **Data storage** | Flat JSON file, no history, no search |
| **Risk of error** | High — JSON must be manually maintained, wrong format breaks everything |

### After (This Application)

| Aspect | New Symfony App |
|---|---|
| **Technology** | Symfony 6.4 LTS + Doctrine ORM + EasyAdmin 4 + Bootstrap 5 |
| **API** | `FirmwareController.php` queries SQLite via Doctrine — identical response format |
| **Adding new versions** | Non-technical staff add versions through the admin UI in minutes |
| **Deployment** | Run migrations once; subsequent firmware releases require no developer |
| **Admin access** | Password-protected admin panel at `/admin` with search, filter, and form validation |
| **Data storage** | Relational SQLite database (easily switchable to MySQL) with 116 pre-seeded entries |
| **Risk of error** | Low — inline help text, automatic "latest" flag management, URL validation |

### API Compatibility

The new API endpoint is **100% backward compatible** with the original:
- Same URL path: `POST /api/carplay/software/version`
- Same request parameters: `version`, `hwVersion`, `mcuVersion`
- Same response JSON structure: `versionExist`, `msg`, `link`, `st`, `gd`
- Same error messages (exact string match)
- Same HW version pattern matching logic (ported verbatim)
- Same "latest" version labels (`v3.3.7` for standard, `v3.4.4` for LCI)
