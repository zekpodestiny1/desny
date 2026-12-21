# DESNY — Personal social publishing platform

A lightweight PHP/MySQL application designed for conventional shared hosting/cPanel-style deployment. It uses no framework, no Composer packages and no Node build step.

## Included in this first deployable MVP

- Public DESNY home/feed and About/portfolio page.
- Owner profile identity and native DESNY blue verification badge.
- Public text posts with category, hashtags, likes, comments and share links.
- High-resolution square social-card PNG export generated in the visitor's browser.
- Guest private conversations: visitors choose a display name and message without creating an account.
- Private continuation links are generated at conversation creation. After the visitor has sent at least three messages, a save-link prompt is shown once per browser session. The link can be copied and used on another device.
- Private administrator login, dashboard, publications, comments moderation, inbox and profile/social-link settings.
- Local AI post generation through Ollama running on the owner's computer.
- A prewritten 365-day 2027 publication queue stored in MySQL and scheduled for 00:00 Africa/Lagos each day. Sunday posts follow a faith/reflection rhythm; Friday posts close the week; Saturday posts encourage rest; major annual observances receive contextual posts.
- Automatic scheduled publishing through a hosting cron job. The annual queue is seeded idempotently: repeated cron runs do not create duplicates.
- Responsive light interface with the approved palette: Midnight Navy `#101827`, Electric Blue `#2878F0`, White `#FFFFFF`, Silver Grey `#A7B0BE`.

## Requirements

- PHP 8.1 or newer (8.2 recommended).
- MySQL 5.7+ or MariaDB 10.4+.
- PHP extensions: PDO MySQL, cURL, mbstring, OpenSSL, fileinfo.
- Apache with `.htaccess` support (or equivalent protection on your host).
- HTTPS strongly recommended; required for secure production use of private conversation links and session cookies.

## Deployment

1. Create a MySQL database and database user in your hosting control panel. Grant that user full privileges on the new database.
2. Upload the contents of this folder into your domain's document root (often `public_html/`).
3. Configure database credentials and the full site URL. No hosted AI API key is used.
4. Import `schema.sql` into the new database using phpMyAdmin or your host's database tool.
5. Visit `https://your-domain.com/install.php` and create your administrator username and a strong password (12+ characters).
6. Immediately delete `install.php` from the server after successful setup.
7. Visit `/admin/login.php`, sign in, and open Profile & settings to update your biography and social links.
8. Upload your profile picture and banner under Profile & settings. JPG, PNG and WebP images up to 4 MB are accepted. Ensure the `uploads/` folder is writable by PHP.
9. Install Ollama on the computer used to administer DESNY. Run `ollama pull qwen2.5:0.5b`, then start Ollama with browser access allowed for `https://desny.ethiodeploy.app` using `OLLAMA_ORIGINS=https://desny.ethiodeploy.app`. Generate from Admin → Create a publication. The model runs on your computer; DESNY hosting does not call an AI provider.

## Daily AI draft cron job

Enable **Daily automatic draft** under Admin → Profile & settings. Then create a cron job in your hosting panel to run once daily, for example at 07:00 server time:

```bash
/usr/local/bin/php /home/CPANEL_USER/public_html/cron/daily_generate.php
```

The PHP binary and home path vary by host. Use the exact PHP CLI path shown by your hosting provider. Configure the account timezone as Africa/Lagos if your panel supports it. The cron checks that no post/draft has already been created that day and creates a **draft**, not a public post. The publishing cron above handles the full queue.

## Important implementation notes

- Visitor accounts are intentionally not supported in this first release. The only authenticated account is the site owner/admin.
- Conversation links are bearer secrets. Anyone who possesses a link can access that conversation. Visitors should keep links private. The owner can archive/delete conversations in a later admin enhancement; this MVP does not yet expose a revoke control.
- Guest comments are held for moderation. Likes use a first-party browser cookie and are not a proof of a real-world identity.
- Message updates are currently page-refresh based, not real-time WebSockets. A production upgrade can add short polling or a push service after host capabilities are known.
- Social links open external services. DESNY does not post directly to those networks in this MVP.
- AI output must be reviewed by the owner. The app does not automatically publish AI-generated content.
- Add backups for the MySQL database and `config.php`. Do not commit `config.php` or expose the OpenRouter API key.

## Before production launch

1. Confirm the exact EthioDeploy package limits: PHP version, MySQL version, cron support, cURL/SSL, upload limits and document-root path.
2. Set HTTPS and test that session cookies are marked Secure.
3. Remove installer and confirm direct access to config/schema files is blocked.
4. Test admin login, post creation, AI generation, comment moderation, likes and guest chat from a second device.
5. Set up database backups and monitor AI usage/cost limits.
6. Add conversation revocation/archive controls and admin password reset in the next iteration. Message threads use lightweight 7-second polling in this MVP.
