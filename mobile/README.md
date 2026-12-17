# CampusConnect Flutter client

This Flutter app implements the Module 13 API-backed announcements, events, weekly schedule, and notifications screens; the Module 14 login, registration, session restore, profile editing, and logout flow; and the Module 15 admin student-management feature.

Administrators can open **My Profile → Manage students** to search and page through student accounts, inspect details, create accounts, edit student profiles, and delete accounts. Student-management routes are hidden from non-admin users, and the API independently enforces admin authorization. The student list is cached per signed-in administrator and can be viewed offline; create, edit, and delete require an API connection. Student accounts use the existing `users` table (`student_id` is also exposed as `student_number`), with optional course and year-level profile fields.

## Run locally

Start the Laravel API from the repository root:

```powershell
php artisan serve --host=0.0.0.0
```

Install Dart packages and launch the app:

```powershell
cd mobile
flutter pub get
flutter run
```

The default API URL targets the Android emulator (`http://10.0.2.2:8000/api/v1`). For Chrome, pass:

```powershell
flutter run -d chrome --dart-define=API_BASE_URL=http://127.0.0.1:8000/api/v1
```

For a physical device, use the computer's LAN IP address in `API_BASE_URL`, and allow the device to reach the Laravel server. The Android debug manifest permits cleartext HTTP for local development; use HTTPS in production.

## Validate

```powershell
flutter analyze
flutter test
flutter build web --dart-define=API_BASE_URL=http://127.0.0.1:8000/api/v1
```

Tokens, cached profile data, and the administrator's last synced student list use SharedPreferences to match the teaching module. Use platform-secure storage before shipping a production app.

Run `php artisan migrate` after pulling the student-profile migration. The student-management endpoints are under `/api/v1/admin/students` and are administrator-only.

The matching backend/Postman integration collection is in `../postman/collections/CampusConnect Modules 12-14 Integration.postman_collection.json`.

## Railway deployment

Deploy the Laravel API as a Railway service from the repository root using Railpack's PHP/Laravel detection. Add a Railway PostgreSQL service to the same project, then add these variables to the API service:

| Variable | Value |
| --- | --- |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | Generate with `php artisan key:generate --show`; keep the value secret |
| `APP_URL` | The API service's public HTTPS URL |
| `DB_CONNECTION` | `pgsql` |
| `DATABASE_URL` | Reference the database service URL, e.g. `${{Postgres.DATABASE_URL}}` (use the actual Railway database service name) |
| `RAILPACK_PHP_EXTENSIONS` | `pdo_pgsql,pgsql` |
| `ADMIN_EMAIL` | The initial administrator's email |
| `ADMIN_PASSWORD` | A unique, strong secret; do not use the test password |

The app maps Railway's `DATABASE_URL` to Laravel's PostgreSQL connection. Railpack starts Laravel on its assigned port and runs migrations on startup by default. Set the API service health check path to `/api/v1/health`. Keep a single API replica while using startup migrations.

After the first successful API deployment, run `php artisan db:seed --force` once from the Railway service shell to create the initial admin. The `DatabaseSeeder` only creates that account in production, and only when `ADMIN_PASSWORD` is set. Demo student/faculty accounts are seeded only in local and testing environments. Do not run repeated demo seeds in production or copy `.env.example` values to Railway.

Railway hosts the Laravel API and the Flutter web client as separate services; it does not produce installable Android/iOS packages.

To deploy the web client from the same GitHub repository:

1. Add a Railway service from the repository and set its root directory to `/mobile`. Railway uses `mobile/Dockerfile` to build the Flutter web app and serve it with Nginx on port `8080`.
2. Generate a public domain targeting port `8080` and set the service health check path to `/health`.
3. Add `CORS_ALLOWED_ORIGINS=https://<your-flutter-domain>` to the Laravel API service and redeploy it so browser requests from the Flutter app are allowed.

The Dockerfile compiles the web app with the deployed API URL `https://campusconnect-production-97080e10.up.railway.app/api/v1`. If the API domain changes, update the Dockerfile's `API_BASE_URL` build argument and redeploy the web service. For local builds, pass `--dart-define=API_BASE_URL=https://your-api-domain.up.railway.app/api/v1`.

Enable PostgreSQL backups in Railway before using the service with real student data. Review Railway's current pricing, storage, and retention options for your plan.
