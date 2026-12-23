# Working on this shop

Laravel 13, Blade, Tailwind CSS 4, small plain JavaScript modules, MariaDB/MySQL. Read README.md for setup.

## Where things go

- `app/Actions`: one class per thing that happens (place an order, change its status). Controllers stay thin and call these.
- `app/Services`: shared rules and calculations (cart, coupons, stock, settings, reports).
- `app/Enums`: every fixed list (order status, permissions). Never compare raw strings.
- `routes/web.php` is the storefront, `routes/account.php` the user panel, `routes/admin.php` the admin.
- `resources/views/components` holds shared page parts. Use them before writing new markup.

## Rules that keep the shop safe

- Prices, delivery fees, discounts and stock are read from the database on the server. Never trust an amount from the browser.
- Change stock only through `App\Services\Inventory`, so every change is recorded.
- What was received, refunded or paid to the courier for an order changes only through `App\Actions\RecordOrderMoney`, so `App\Services\Cashbook` knows the day.
- Cash and profit are different: `Cashbook` counts money when it moves, `Reports::profit()` counts goods when they are sold or lost.
- Start user panel queries from `$request->user()`, or check a policy.
- Every admin route sits in a `can:` group. `AdminAccessTest` fails if one does not.
- No inline event handlers, `style=""` attributes or unescaped `{!! !!}` output. The content security policy blocks the first two and `SecurityTest` checks all three.
- `role`, `blocked_at` and `stock` are not mass assignable. Keep it that way.
- Check access with a `Permission`, never with a role name: the owner edits roles in the admin. `staff.manage` stays with the owner.
- `phone` is only what a customer typed. Only `verified_phone` and `google_id` sign someone in without a password, never staff, and only `ProvenIdentity` or a new account may set them.
- Record what people do with `ActivityLog::record()`. Never put passwords, codes or typed-in sign-in names in it.
- Emails to customers must not repeat text that a visitor typed.
- Money is whole taka, stored as integers.
- Keys of outside services live in `App\Services\Connections`, encrypted. Never show, log or commit one.
- An order becomes paid online only through `App\Actions\ConfirmOnlinePayment`, which asks the payment company. Each company is a class in `app/Services/Payments`. Never trust the return page or a notification.
- Nothing goes to Facebook without the visitor's yes. Use `App\Services\AdTracking`.

## Search engines and AI assistants

- Structured data comes from `App\Services\StructuredData`. Only claim what the page also shows. `SearchEngineTest` checks it.
- Anyone can call the tools in `app/Mcp` without signing in. They only read what every visitor sees: never orders, customers, costs or exact stock. `AgentTest` checks it.
- Every indexed page has one `h1`, its own title and its own description.

## Search

Product search is `App\Services\ProductSearch`. Fix a word nobody finds in **Admin > Categories** or **Products** under "Other words customers type", not in the code.

## Text

The shop and the admin are in English, in the Poppins font. Write shop text inside `__()` and add the Bangla to `lang/bn.json`, so a Bangla version can be switched on in `config/shop.php` later. `TranslationTest` lists anything missing and fails if Bangla shows in the English shop.

## Before committing

```sh
vendor/bin/pint
php artisan test
npm run build
```

Commit `public/build` too. The live server has no Node.js and serves those files. How the shop goes live is in `docs/hostinger.md`.
