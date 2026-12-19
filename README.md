# SocialBoost Laravel Starter Kit

A Laravel starter scaffold for SocialBoost: a workspace-based social media management SaaS.

## Stack
- Laravel 11/12-style application structure
- Laravel Sanctum for mobile/API bearer tokens
- Laravel Blade for the admin panel
- MySQL
- Spatie Laravel Permission for roles and permissions

This is an installable source scaffold, not a complete Laravel distribution. Create a fresh Laravel project first, then copy these files into it.

## 1. Create the Laravel project

```bash
composer create-project laravel/laravel socialboost
cd socialboost

php artisan install:api
composer require spatie/laravel-permission
php artisan vendor:publish --provider="Spatie\\Permission\\PermissionServiceProvider"
```

Copy the contents of this package into the Laravel project, preserving paths.

## 2. Configure environment

Set your database credentials in `.env`. Add:

```dotenv
SOCIALBOOST_ADMIN_NAME="SocialBoost Admin"
SOCIALBOOST_ADMIN_EMAIL=admin@example.com
SOCIALBOOST_ADMIN_PASSWORD="ChangeThisStrongPassword!"
```

Do not commit `.env` or production credentials.

## 3. Register route files and middleware

In `bootstrap/app.php`, ensure API and web routes are registered. If using the standard Laravel 11/12 configuration, update the existing `withRouting` call:

```php
->withRouting(
    web: __DIR__.'/../routes/web.php',
    api: __DIR__.'/../routes/api.php',
    commands: __DIR__.'/../routes/console.php',
    health: '/up',
)
```

Add the Spatie middleware aliases inside the existing `withMiddleware` callback:

```php
use Spatie\\Permission\\Middleware\\RoleMiddleware;
use Spatie\\Permission\\Middleware\\PermissionMiddleware;
use Spatie\\Permission\\Middleware\\RoleOrPermissionMiddleware;

// Inside ->withMiddleware(function (Middleware $middleware) { ... })
$middleware->alias([
    'role' => RoleMiddleware::class,
    'permission' => PermissionMiddleware::class,
    'role_or_permission' => RoleOrPermissionMiddleware::class,
]);
```

Do not replace unrelated configuration already in your `bootstrap/app.php`.

## 4. Run migrations and seeders

```bash
php artisan migrate --seed
php artisan serve
```

Admin panel: `http://127.0.0.1:8000/admin/login`

API base: `http://127.0.0.1:8000/api/v1`

The seeder creates an initial Super Admin using the three `SOCIALBOOST_ADMIN_*` environment values. Change the password immediately and use a real email address.

## 5. Initial API

| Method | Endpoint | Purpose |
|---|---|---|
| POST | `/api/v1/auth/register` | Register customer and create workspace |
| POST | `/api/v1/auth/login` | Issue Sanctum token |
| POST | `/api/v1/auth/logout` | Revoke current token |
| GET | `/api/v1/me` | Current customer |
| GET | `/api/v1/workspaces` | List accessible workspaces |
| GET | `/api/v1/workspaces/{workspace}` | Workspace details |
| GET | `/api/v1/dashboard` | Workspace dashboard summary |

Pass the token as `Authorization: Bearer YOUR_TOKEN` and `Accept: application/json`.

## 6. Important implementation notes

- Workspace ownership and membership are enforced in the starter API through membership checks. Extend the same policy pattern to every workspace-owned resource.
- `social_tokens` uses Laravel's encrypted cast. Never expose token fields in API resources or logs.
- Social account connection, post publishing, analytics ingestion, Stripe and PayPal are represented by schema foundations only. Their live integrations require provider credentials, OAuth callback handlers, webhook verification and platform-specific app approvals.
- Payment webhooks must be signature-verified and idempotent before changing subscription state.
- The admin panel is intentionally a small Blade foundation. Add pagination, validation, audit coverage, rate limits, 2FA and stricter production authorization before launch.
- Use HTTPS in production. Set `APP_DEBUG=false`, a strong `APP_KEY`, secure cookies and a production mail provider.
- Consider a separate `workspace_id` scope and policies for every new customer-owned model. Never trust a workspace ID supplied by the client without checking membership.

## 7. Recommended next modules

1. Workspace switching and member invitations.
2. Social OAuth adapters for Meta, Google/YouTube and TikTok.
3. Post media upload, scheduling and queued publishing.
4. Stripe and PayPal checkout/webhook adapters.
5. Analytics ingestion and reporting.
6. Automated feature/plan-limit enforcement.
