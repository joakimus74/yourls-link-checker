# Link check for YOURLS

Check the target of every short link, in small batches, and keep a record of what happened. A link is marked broken only after two consecutive failures. A site that answers 403 or 429 is reported as “could not verify”, not as broken.

The usual redirect stays in place. A page for known-broken links, and a page for keywords that do not exist, are off until you turn them on.

License: MIT.

## Schedule

The default interval is 7 days. Change “Days between full checks” on the Link check admin page.

Shared hosting often has no cron that can run PHP. Three ways are included:

1. **HTTP.** Set a long random value in `user/config.php`:

   ```php
   define('YOURLS_LINK_CHECK_TOKEN', 'replace-this-with-a-long-random-string');
   ```

   Then call this address until the JSON says `"done": true`:

   ```text
   https://example.com/s/yourls-loader.php?lc=cron&token=replace-this-with-a-long-random-string
   ```

   Use the host of your own `YOURLS_SITE`, and keep `yourls-loader.php`. A front page in redirect mode sends `/?…` away before PHP runs. One request checks one batch. Repeat while `done` is false. You can also send `Authorization: Bearer` instead of the query token.

2. **Command line**, on a machine that has the YOURLS files:

   ```bash
   php user/plugins/link-checker/bin/check.php /path/to/yourls
   ```

3. **Admin pages.** While a run is due, or already started, opening the YOURLS admin continues one batch. This is a fallback, not a clock.

The AI Connector tool `run_link_check` checks one keyword, or the next batch when the keyword is omitted. A connector host that can reach the install can call it on a schedule.

## What a check does

The checker sends `HEAD`, then `GET` when a site rejects `HEAD`. It follows up to five redirects and stores the final address. Each host is contacted at most once a second. The User-Agent is `YOURLS-LinkChecker/1.0`, not a browser.

A permanent redirect (301 or 308) to a different public address can be accepted as the new target from the admin page or with `accept_link_redirect`.

Private, loopback, and link-local addresses are refused, including after DNS and on every redirect. `http` and `https` are the only schemes.

## Visitors

“Show a page instead of redirecting a broken link” replaces the redirect for links already marked broken. The page says the link is being fixed, links to the front page, and shows an archive.org copy when one was found.

Unknown keywords can keep YOURLS’s usual behaviour, show their own page, or redirect to the front page.

## Notifications

Email and webhook are empty by default. After a full run, only links whose failure state changed are sent. Turn on “Repeat the same failures every run” to send the current failures every time.

## With AI Connector

`list_link_checks` and `get_link_status` are read-only. `run_link_check` and `ignore_link_check` change records and are not destructive. `update_link_target` and `accept_link_redirect` replace the destination and need approval.

Requires YOURLS 1.10.5 or newer and PHP 8.1 or newer. To upgrade, replace this folder. Settings stay in the database. Deactivating does not delete them. See [Upgrade and uninstall](../../README.md#upgrade-and-uninstall).

## Svenska

Länkkontroll granskar målet för varje kort länk i små omgångar. Standard är en gång i veckan. En länk blir trasig först efter två fel i rad. Svar 403 och 429 visas som ”kunde inte kontrolleras”, inte som trasiga.

Sätt `YOURLS_LINK_CHECK_TOKEN` i `user/config.php` och låt en extern tjänst anropa `https://example.com/s/yourls-loader.php?lc=cron&token=…`. Byt ut adressen mot din egen `YOURLS_SITE` och behåll `yourls-loader.php`. Upprepa medan `done` är false. Kommandot `php user/plugins/link-checker/bin/check.php /sökväg/till/yourls` fungerar på en dator som har filerna. Adminsidor fortsätter en påbörjad omgång.

Vanlig omdirigering är kvar. En sida för trasiga länkar och en sida för okända nyckelord slås på var för sig. E-post och webhook är av tills du fyller i dem, och samma fel skickas inte om varje gång om du inte ber om det.
