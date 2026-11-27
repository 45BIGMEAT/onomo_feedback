# ONOMO Guest Feedback (Laravel 13)

Guests scan ONE QR code, pick their table, then rate their visit, request assistance or call the manager
(English, French, Kinyarwanda). Staff sign in at `/management/login`.

Stack: PHP 8.3+ (developed on 8.5), Laravel 13, Blade, Tailwind CSS, vanilla JavaScript, MySQL. No other packages.

## Set up on Windows (PowerShell)

Everything below assumes this overlay folder is unzipped somewhere, e.g. `D:\guest-feedback-platform\onomo-overlay`.

1. 📁 Run in: `D:\guest-feedback-platform`
   ```
   composer create-project laravel/laravel onomo-guest-feedback "^13.0"
   ```
2. 📁 Run in: `D:\guest-feedback-platform\onomo-guest-feedback`
   Remove the default files we replace:
   ```
   Remove-Item database\migrations\*.php, tests\Feature\ExampleTest.php, tests\Unit\ExampleTest.php, resources\js\bootstrap.js -ErrorAction SilentlyContinue
   ```
3. Copy the overlay over the project (merges folders, overwrites files):
   📁 Run in: `D:\guest-feedback-platform`
   ```
   Copy-Item -Recurse -Force .\onomo-overlay\* .\onomo-guest-feedback\
   ```
4. Create an empty MySQL database (phpMyAdmin or `CREATE DATABASE onomo_feedback CHARACTER SET utf8mb4;`).
5. Edit `.env` in the project folder:
   ```
   APP_NAME="ONOMO Guest Feedback"
   APP_URL=http://127.0.0.1:8000
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=onomo_feedback
   DB_USERNAME=root
   DB_PASSWORD=
   SESSION_DRIVER=database
   CACHE_STORE=file
   QUEUE_CONNECTION=sync
   ADMIN_NAME="Administrator"
   ADMIN_EMAIL=admin@example.com
   ADMIN_PASSWORD=ChangeMe12345
   ```
6. 📁 Run in: `D:\guest-feedback-platform\onomo-guest-feedback`
   ```
   php artisan key:generate
   php artisan migrate
   php artisan db:seed
   npm install
   npm run build
   php artisan test
   php artisan serve
   ```
   Open http://127.0.0.1:8000 (guest) and http://127.0.0.1:8000/management/login (staff).
   Change the admin password after first login (Staff > Edit).

## Roles
- Administrator: everything, including staff accounts and settings.
- Manager: feedback, status changes, guest contact details, assistance.
- Staff: read feedback (no guest contact details), update assistance requests.

## The single QR code
`public/qr/guest-feedback-global-qr.png` and `.svg` point to the URL given earlier. Guests choose their table
after scanning. Regenerate it if your real address differs.

## Hosting on InfinityFree (summary)
Run `npm run build` locally, then upload the whole project into `htdocs`. Import the database through phpMyAdmin
(use `php artisan migrate` locally against a copy, or export your local DB). Set `APP_ENV=production`,
`APP_DEBUG=false`, and the host's DB values in `.env`. Point `public/index.php` paths at the project root
(there is no SSH or symlink on the free plan). Guest photos are stored privately and served through the login.

## Files worth knowing
- `routes/web.php`: all routes.
- `app/Http/Controllers/{GuestController,ManagementController,StaffController}.php`: all logic.
- `resources/views/guest`, `resources/views/manage`: pages. `lang/fr.json`, `lang/rw.json`: translations
  (Kinyarwanda should be reviewed by a native speaker).
