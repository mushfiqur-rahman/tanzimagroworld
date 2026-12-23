# Tanzim Agro World

Online shop with a customer panel and an admin, built with Laravel 13 and Tailwind CSS.

## Set up on a new computer

You need PHP 8.4.1 or newer, Composer, Node.js 22 or newer, and MySQL or MariaDB (XAMPP has it).

1. Create a database and a user that can only open that database. In phpMyAdmin, run this with your own password:

   ```sql
   CREATE DATABASE tanzim_agro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'tanzim_app'@'localhost' IDENTIFIED BY 'choose-a-long-password';
   GRANT ALL PRIVILEGES ON tanzim_agro.* TO 'tanzim_app'@'localhost';
   ```

2. Copy `.env.example` to `.env` and write the database password in it.
3. Run these one after another:

   ```sh
   composer install
   npm install
   php artisan key:generate
   php artisan migrate --seed
   php artisan storage:link
   npm run build
   ```

## Start the shop

```sh
php artisan serve
```

Open http://localhost:8000. While you change the design, also run `npm run dev` in a second window.

If the page has no styling, `npm run dev` was closed badly: delete the file `public/hot`.

## Make the owner account

Nobody can sign up as staff on the website. Run this and open the link it prints:

```sh
php artisan shop:owner you@example.com --name="Your name"
```

Choose a password, sign in, and turn on two-step login with an app such as Google Authenticator. The admin is at `/admin`. Add other staff from **Admin > Staff**.

These are the starting roles. Change them or add your own in **Admin > Roles**. The Owner role cannot be changed.

| Role | Can do |
| --- | --- |
| Owner | Everything |
| Manager | Everything except staff and settings |
| Order staff | Orders, and viewing customers and products |
| Content editor | Products, banners and pages |

## Email

Order emails go out from `no-reply@tanzimagroworld.com`. Create that mailbox with your hosting company, then put its details in `.env`:

```
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=your mail server
MAIL_PORT=465
MAIL_USERNAME=no-reply@tanzimagroworld.com
MAIL_PASSWORD=its password
```

Restart the shop, then press **Send a test email to me** in **Admin > Settings**. Until then, emails are only written to `storage/logs/laravel.log`. Ask your hosting company to set up SPF and DKIM for the domain, or emails may land in spam.

## Sign-in by mobile code and Google

Customers can always sign in with a password. The other two ways show on the live shop once their keys are in `.env`:

- **Mobile code**: open an account with sms.net.bd, then set `SMS_DRIVER=sms.net.bd` and `SMS_API_KEY`. To use another SMS company, add it in `app/Services/Sms.php`. **Admin > Settings > Sign-in codes by SMS** limits how many codes go out, because each one costs money.
- **Google**: make an OAuth client at https://console.cloud.google.com/apis/credentials with the address `https://your-shop/login/google/callback`, then set `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`.

On your own computer the codes are written to `storage/logs` instead of being sent. Staff always sign in with their password and two-step login.

## Questions page

Write the questions on `/faq` in **Admin > FAQ**. The answers about delivery charges and payment follow **Admin > Settings** by themselves.

## Fake orders and activity

**Admin > Settings > Fake order protection** sets how many website orders one IP address and one phone number may place in 24 hours (3 to start with). **Admin > Activity log** shows sign-ins, orders, refused orders and every change by staff. Lines older than a year are removed.

## Being found by Google and AI assistants

Titles, descriptions, product data, the sitemap (`/sitemap.xml`), `/robots.txt` and `/llms.txt` are made from the catalogue by themselves. After the shop is live:

1. Add the shop to [Google Search Console](https://search.google.com/search-console) and [Bing Webmaster Tools](https://www.bing.com/webmasters). Paste their codes in **Admin > Settings > Google and Bing**, then send them the address of the sitemap.
2. Add real photos to every product. Google does not list products without one.
3. Write the questions customers really ask, with short answers, in each product's questions section.

## Before opening to customers

- In **Admin > Settings**, check the phone, address and delivery charges, and add your DBID.
- In **Admin > Pages**, read the return, privacy and terms pages and change what is not right for you.
- Add real product photos, your cost prices and stock.

## Put it on a live server

Follow [docs/hostinger.md](docs/hostinger.md). On any other server the same rules hold:

- Point the web address at the `public` folder, never at the project folder.
- Start from `.env.hostinger.example`.
- `bash deploy/update.sh` puts the newest code from GitHub live. Run `npm run build` and commit `public/build` before you push.
- If the server sits behind a proxy such as Cloudflare, put its IP addresses in `SHOP_TRUSTED_PROXIES` in `.env`. Without this, all customers seem to share one IP address and the whole shop stops at 3 orders a day.
- Run `php artisan schedule:run` every minute with cron. It removes old activity lines.
- Back up the database, `storage/app/public` and `.env` every day.

## Tests

```sh
php artisan test
```

They use their own temporary database, so your shop's data is not touched.

## Credits

District and upazila names are in `resources/data/bd-geo`, with their licence.
