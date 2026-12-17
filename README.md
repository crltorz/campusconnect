<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## CampusConnect API

The versioned API is available under `/api/v1`. Protected endpoints use a Sanctum bearer token returned by `POST /api/v1/auth/login` or `POST /api/v1/auth/register`.

- Authentication: `POST /auth/register`, `POST /auth/login`, `GET /auth/me`, `PUT /auth/profile`, `POST /auth/logout`
- Announcements and events: collection/detail endpoints, with role-protected writes and event RSVP at `POST /events/{id}/rsvp`
- Schedules: `GET /schedules` returns seven ordered day groups for the authenticated user; `?day=Monday` filters the classes
- Notifications: `GET /notifications` returns `unread_count` and the filtered `notifications`; use `PATCH /notifications/{id}/read` to mark one as read
- Chatbot: `POST /chatbot` persists an exchange and `GET /chatbot/history` returns the authenticated user's history

The older `/chatbot/messages` endpoints remain available for compatibility. For local setup, set a private `ADMIN_PASSWORD` in `.env` before running `php artisan migrate --seed`; demo student/faculty accounts are seeded only in local and testing environments. Run `php artisan test` to run the API test suite.

The Flutter client for Modules 13–15 is in [`mobile/`](./mobile/); see its [run and configuration instructions](./mobile/README.md). Administrators can manage student accounts from **My Profile → Manage students**. The API exposes student CRUD at `/api/v1/admin/students`; run `php artisan migrate` to add the optional course and year-level fields.

For Railway deployment, follow the production setup in [`mobile/README.md`](./mobile/README.md#railway-deployment). It covers PostgreSQL, the runtime variables, migrations, and initial admin creation.

For the Module 12 API workflow, import [`CampusConnect Modules 12-14 Integration.postman_collection.json`](./postman/collections/CampusConnect%20Modules%2012-14%20Integration.postman_collection.json) and select the `CampusConnect Local` environment. Run the collection in order; it chains login tokens and resource IDs and includes 60+ response assertions.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
