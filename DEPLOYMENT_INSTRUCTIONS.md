# Secure Pass - Shared Hosting Deployment Guide

Deploy to **securepass.sera.com.ng** on shared hosting without SSH access.

---

## Prerequisites

Before uploading, ensure the build is ready:
```bash
composer install --optimize-autoloader --no-dev
npm install && npm run build
```

This has already been done. The `public/build/` folder contains compiled assets.

---

## Step 1: Prepare the File Structure

Shared hosting typically serves from `public_html` or a subdomain folder. Laravel's `public/` folder contents go there; everything else stays **outside** the web root.

**Example structure on hosting:**
```
/home/yourusername/
├── secure-pass/              ← Laravel app (NOT web-accessible)
│   ├── app/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   ├── resources/
│   ├── routes/
│   ├── storage/
│   ├── vendor/
│   ├── .env
│   └── ...
│
└── securepass.sera.com.ng/          ← Subdomain document root (web-accessible)
    ├── index.php             ← Modified from public/index.php
    ├── .htaccess             ← From public/.htaccess
    ├── build/                ← From public/build/
    ├── favicon.ico
    └── robots.txt
```

---

## Step 2: Upload Files

### A. Upload Laravel App Files

Upload **everything except `public/`** to a folder outside the web root:
- `/home/yourusername/secure-pass/`

This includes:
- `app/`
- `bootstrap/`
- `config/`
- `database/`
- `resources/`
- `routes/`
- `storage/`
- `vendor/`
- `artisan`
- `composer.json`
- `.env.example`

### B. Upload Public Files

Upload the **contents of `public/`** to the subdomain's document root:
- `/home/yourusername/securepass.sera.com.ng/`

This includes:
- `index.php`
- `.htaccess`
- `build/` (entire folder with assets)
- `favicon.ico`
- `robots.txt`

---

## Step 3: Modify `index.php`

Edit `/home/yourusername/securepass.sera.com.ng/index.php` to point to the Laravel app:

**Find these lines:**
```php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
```

**Replace with:**
```php
require __DIR__.'/../secure-pass/vendor/autoload.php';
$app = require_once __DIR__.'/../secure-pass/bootstrap/app.php';
```

> Adjust the path if your folder structure differs.

---

## Step 4: Configure `.env`

1. Copy `.env.example` to `.env` in the Laravel app folder
2. Generate an app key (or use an existing one):
   ```
   APP_KEY=base64:GENERATE_A_32_CHAR_RANDOM_KEY_HERE
   ```
   You can generate one at: https://generate-random.org/laravel-key-generator

3. Update these values:

```env
APP_NAME="Secure Pass"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://securepass.sera.com.ng

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_database_user
DB_PASSWORD=your_database_password

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

---

## Step 5: Set Storage Permissions

Via cPanel File Manager or FTP, ensure these folders are writable (chmod 775 or 755):
- `storage/`
- `storage/framework/`
- `storage/framework/cache/`
- `storage/framework/sessions/`
- `storage/framework/views/`
- `storage/logs/`
- `bootstrap/cache/`

---

## Step 6: Create the Database

1. In cPanel, create a new MySQL database
2. Create a database user with full privileges
3. Note the database name, username, and password for `.env`

---

## Step 7: Run Migrations (One-Time Setup)

Since you don't have SSH access, you'll need to run migrations using a secure temporary method:

### Option A: Use cPanel's PHP CLI (if available)
Some hosts provide terminal access via cPanel:
```bash
cd ~/secure-pass && php artisan migrate --force && php artisan db:seed --force
```

### Option B: Temporary Migration Script

1. Create a one-time migration file `migrate-once.php` in subdomain root:
   ```php
   <?php
   $secret = 'YOUR_UNIQUE_SECRET_HERE'; // Change this!
   if (($_GET['key'] ?? '') !== $secret) { die('Forbidden'); }
   
   require __DIR__ . '/../secure-pass/vendor/autoload.php';
   $app = require_once __DIR__ . '/../secure-pass/bootstrap/app.php';
   $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
   $kernel->call('migrate', ['--force' => true]);
   $kernel->call('db:seed', ['--force' => true]);
   echo 'Done. DELETE THIS FILE NOW.';
   ```

2. Visit: `https://securepass.sera.com.ng/migrate-once.php?key=YOUR_UNIQUE_SECRET_HERE`

3. **IMMEDIATELY DELETE** the `migrate-once.php` file after use

---

## Step 8: Create Symlink for Storage (Optional)

If you need public file uploads (receipts, etc.), create a symlink. Some hosts allow this via cPanel's Terminal or a PHP script:

Create a file `create-symlink.php` in your subdomain root:
```php
<?php
$target = __DIR__ . '/../secure-pass/storage/app/public';
$link = __DIR__ . '/storage';
symlink($target, $link);
echo 'Storage symlink created.';
unlink(__FILE__); // Self-delete
```

Visit it once: `https://securepass.sera.com.ng/create-symlink.php`

---

## Step 9: Verify Deployment

1. Visit `https://securepass.sera.com.ng/` - should show the marketing homepage
2. Visit `https://securepass.sera.com.ng/login` - should show login page
3. Test login with seeded credentials:
   - **Platform Admin:** `admin@securepass.app` / `password`
   - **Estate Admin:** `ops@oakviewsecurepass.app` / `password`
   - **Resident:** `ada@oakviewsecurepass.app` / `password`

---

## Troubleshooting

### 500 Internal Server Error
- Check `storage/logs/laravel.log` for details
- Verify `.env` database credentials
- Ensure storage folders are writable

### CSS/JS Not Loading
- Verify `build/` folder was uploaded to subdomain root
- Check browser console for 404 errors
- Clear browser cache

### Session Issues
- Ensure `sessions` table exists (run migrations)
- Check `SESSION_DRIVER=database` in `.env`

---

## Security Checklist

- [ ] Delete migration script immediately after first run
- [ ] Set `APP_DEBUG=false` in `.env`
- [ ] Set `APP_ENV=production` in `.env`
- [ ] Set `SESSION_ENCRYPT=true` in `.env`
- [ ] Set `SESSION_SECURE_COOKIE=true` in `.env`
- [ ] Use strong, unique database passwords
- [ ] Enable HTTPS (required - app enforces HTTPS in production)
- [ ] Change default seeded passwords for all production users
- [ ] Verify security headers are present (X-Frame-Options, etc.)
- [ ] Run `composer audit` and `npm audit` before deployment

---

## Post-Deployment: Election Setup

To set up the December 12th election:

1. Log in as estate admin (`ops@oakviewsecurepass.app`)
2. Go to **Elections** → **New election**
3. Enter:
   - Title: "2026 Estate EXCO Election"
   - Voting starts: December 12, 2026 (set time)
   - Voting ends: (set end date/time)
   - Positions (one per line):
     ```
     Chairman
     Vice Chairman
     Secretary
     Financial Secretary
     Treasurer
     Publicity Secretary
     ```
4. Add candidates to each position
5. Click **Open voting** when ready

---

*Last updated: December 2026*
