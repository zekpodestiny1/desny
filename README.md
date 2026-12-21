# DESNY — Personal social publishing platform

A lightweight PHP/MySQL personal social network for Zekpo Destiny. It uses no framework, Composer package or Node build step.

## Included

- Public feed, owner profile identity and a native DESNY blue verification badge beside the display name.
- Public publications with categories, hashtags, instant feed likes, comments and share links.
- Anonymous comments, held for moderation before appearing publicly.
- High-resolution square share-card PNG export and Open Graph/Twitter preview metadata.
- Guest private conversations without visitor account creation.
- Private administrator studio for publications, comment moderation, inbox, profile and editorial knowledge.
- Manual Google research workflow: search current topics, verify sources, then save selected notes in the private DESNY knowledge library.
- Prewritten 2027 publishing calendar, scheduled for 00:00 Africa/Lagos. Sundays receive an additional topic publication alongside the faith/reset post; the first day of each month receives a separate monthly reset post.
- Installable PWA shell, offline caching for public pages/assets, responsive card interactions, spring-like touch feedback, 3D hover tilt, reduced-motion support and self-hosted Web Push alerts for new publications.
- Profile, banner and publication image uploads up to 25 MB per image, subject to the hosting PHP configuration.

## Requirements

- PHP 8.1+ (8.2 recommended), MySQL 5.7+ or MariaDB 10.4+.
- PHP extensions: PDO MySQL, cURL, mbstring, OpenSSL and fileinfo.
- HTTPS and a writable, persistent `uploads/` directory.

## Deployment

1. Create a MySQL database and user in the hosting control panel.
2. Deploy the repository contents to the domain document root.
3. Configure the database and full application URL.
4. Import `schema.sql`.
5. Visit `/install.php` once to create the administrator, then remove the installer.
6. Sign in at `/admin/login.php`; update profile details and upload images in Profile & settings.
7. Confirm EthioDeploy honours the root `.user.ini` settings. The app accepts 25 MB per image; the included file requests a 30 MB upload limit and 65 MB request limit. Hosting-level limits may override these values.
8. Ensure `uploads/` is writable and persistent across deployments.

No Ollama, OpenRouter key or external model is required. The editorial research button opens Google Search; the owner reviews and chooses which information to store. DESNY does not silently ingest search results.

## Automatic 2027 publishing

Configure the following task in EthioDeploy to run every minute:

```bash
/usr/local/bin/php /home/CPANEL_USER/public_html/cron/publish_scheduled.php
```

On its first run, the task seeds the annual queue. Later runs publish due items. The seeder uses stable slugs so repeated executions do not duplicate posts. Confirm the correct PHP CLI path and application path with the host.

The queue is prewritten and does not require an AI service or a device to remain online. The hosting task must be enabled for midnight releases.

## Important notes

- Visitor accounts are not part of this release. Likes use a first-party browser cookie, not verified identity.
- Anonymous and named comments enter moderation before public display.
- Private conversation links are bearer secrets; anyone who has the link can access that conversation.
- The PWA caches public pages and static assets only. Admin pages, conversations and private endpoints are excluded.
- Visitors can opt into Web Push alerts. DESNY stores device subscriptions and sends a notification when scheduled publications go live; delivery still depends on browser permission, platform support and the host's outbound HTTPS access.
- Social links open external services. DESNY does not publish directly to those networks.
- Back up the database and `config.php`; never commit production credentials.

## Production checks

- Verify admin login, feed likes, comment moderation, private chat and profile uploads from a second device.
- Test installation on Android/Chrome and iOS Safari (Share → Add to Home Screen).
- Confirm uploads survive a redeploy and verify actual host request-size limits.
- Confirm the scheduled publishing task is running and inspect its output.
