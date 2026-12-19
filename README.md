# SocialBoost

SocialBoost is a workspace-based social media management application built with Laravel 12, Blade, Sanctum and Spatie Laravel Permission.

## Local setup

Use PHP 8.2 or newer with GD, PDO SQLite and Composer. From the project root on a fresh checkout, run

```bash
composer install
cp -n .env.example .env
php artisan key:generate
touch database/database.sqlite
```

Set `SOCIALBOOST_ADMIN_EMAIL` and a unique `SOCIALBOOST_ADMIN_PASSWORD` in the local `.env` before seeding. Use a fresh admin email. Seeding refuses to promote an existing customer account. Keep the environment file private.

SQLite is the default. To use MySQL instead, configure the database connection in `.env` before migrating.

```bash
php artisan migrate --seed
php artisan test
php artisan serve
```

Visit [admin login](http://127.0.0.1:8000/admin/login) and sign in with the seeded credentials. The Blade pages run without a frontend build.

## Customer access

Choose Personal or Café at [registration](http://127.0.0.1:8000/register). Existing customers can [sign in](http://127.0.0.1:8000/login) to manage their [dashboard](http://127.0.0.1:8000/dashboard).

- Personal accounts have Portfolio, Profile Settings and My QR. Projects can include photos and links.
- Café accounts have My Shop, Profile and My QR. Menu items use EUR prices.
- Pages start private. Publish in the profile editor to share the page and its current items. Switching categories hides the old page and keeps its content for later.
- My QR downloads a PNG for the current page. Generate it on the deployed site before printing. Localhost links only work on the host computer.

## Page templates

[Templates](http://127.0.0.1:8000/dashboard/templates) shows designs for the current category. Preview uses the customer's content without publishing it. Applying a design updates the public page without changing its address or QR. Personal starts with Studio and Café with Garden.

[Template management](http://127.0.0.1:8000/admin/templates) requires the settings management permission. Admins can create combinations of the built-in layouts and palettes, edit EUR prices, hide templates and review requests. The price is a one-time amount independent of subscription plans. Confirm payment separately before approving a request. Approval unlocks the design for the account and the customer chooses when to apply it.

## Subscription plans

Customers use [Plans](http://127.0.0.1:8000/dashboard/plans) to compare plans and request or withdraw a change. The original workspace owned by the account holds its subscription across categories. New registrations start on Free. The default limits per page are 5 items on Free, 50 on Pro and unlimited on Business.

Staff with subscription management permission can [manage plans](http://127.0.0.1:8000/admin/plans) and review requests. Staff with customer access can also assign a plan from customer details if they have subscription management permission. Approval or direct assignment activates the plan immediately. Prices are informational. No payment collection, automatic renewal, trials or invoicing runs in this manual workflow.

### Promo codes

[Manage promo codes](http://127.0.0.1:8000/admin/promos) with subscription management permission. Choose a whole percentage or a fixed euro discount, eligible plans, optional dates and redemption limits. Codes are case-insensitive. Leaving the plan selection empty includes all paid plans.

Customers can apply one code on the Plans page to preview the first billing period. The discount cannot exceed the plan price. Admins can also enter a code when directly assigning a plan. For individually created promos, requests do not reserve uses. Activation checks eligibility again and records the redemption with the original price and discount on the subscription. Withdrawn or declined requests do not consume a use. Templates are excluded.

[Generate a batch](http://127.0.0.1:8000/admin/promos/bulk) for 1 to 1,000 unique codes with common discount settings and an optional prefix. Each generated code is permanently limited to one redemption across all customers. A pending request reserves the code. Withdrawal or decline releases it. Open a batch from the promo list to download its CSV, which includes reserved and used codes with their current status.

## Initial API

| Method | Endpoint | Purpose |
|---|---|---|
| POST | `/api/v1/auth/register` | Register customer and create workspace |
| POST | `/api/v1/auth/login` | Issue Sanctum token |
| POST | `/api/v1/auth/logout` | Revoke current token |
| GET | `/api/v1/me` | Current customer |
| GET | `/api/v1/workspaces` | List accessible workspaces |
| GET | `/api/v1/workspaces/{workspace}` | Workspace details |
| GET | `/api/v1/dashboard?workspace_id={id}` | Workspace dashboard summary |

Pass the token as `Authorization: Bearer YOUR_TOKEN` and `Accept: application/json`.

## Important implementation notes

- Workspace ownership and membership are enforced in the starter API through membership checks. Extend the same policy pattern to every workspace-owned resource.
- `social_tokens` uses Laravel's encrypted cast. Never expose token fields in API resources or logs.
- Social account connection, post publishing, analytics ingestion, Stripe and PayPal are represented by schema foundations only. Their live integrations require provider credentials, OAuth callback handlers, webhook verification and platform-specific app approvals.
- Payment webhooks must be signature-verified and idempotent before changing subscription state.
- The admin panel is intentionally a small Blade foundation. Add pagination, validation, audit coverage, 2FA and stricter production authorization before launch.
- Use HTTPS in production. Set `APP_DEBUG=false`, a strong `APP_KEY`, secure cookies and a production mail provider.
- Consider a separate `workspace_id` scope and policies for every new customer-owned model. Never trust a workspace ID supplied by the client without checking membership.

## Recommended next modules

1. Workspace switching and member invitations.
2. Social OAuth adapters for Meta, Google/YouTube and TikTok.
3. Post media upload, scheduling and queued publishing.
4. Stripe and PayPal checkout/webhook adapters.
5. Analytics ingestion and reporting.
6. Provider-backed subscription renewals and invoicing.
