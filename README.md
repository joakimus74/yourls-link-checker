# Link check for YOURLS

[![Listed in Awesome YOURLS!](https://img.shields.io/badge/Awesome-YOURLS-C5A3BE)](https://github.com/YOURLS/awesome-yourls/)

🇸🇪 [Svensk version längre ner](#svenska)

Check the target of every short link, in small batches, and keep a record of what happened. A link is marked broken only after two consecutive failures. A site that answers 403 or 429 is reported as “could not verify”, not as broken.

The usual redirect stays in place. A page for known-broken links, and a page for keywords that do not exist, are off until you turn them on. Each page is turned on separately.

License: MIT.

## Install

Clone this repository into `user/plugins/yourls-link-checker` and activate **Link check**.

## Schedule

The default interval is 7 days (once a week). Change “Days between full checks” on the Link check admin page.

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

Email and webhook are empty by default. They stay off until you fill them in. After a full run, only links whose failure state changed are sent. Turn on “Repeat the same failures every run” to send the current failures every time.

## With AI Connector

`list_link_checks` and `get_link_status` are read-only. `run_link_check` and `ignore_link_check` change records and are not destructive. `update_link_target` and `accept_link_redirect` replace the destination and need approval.

Requires YOURLS 1.10.5 or newer and PHP 8.1 or newer. To upgrade, replace this folder. Settings stay in the database. Deactivating does not delete them.

## Upgrade and uninstall

Replace this directory, or pull the latest commit, to upgrade. When this plugin needs a library, `vendor/` is already included. Settings stay in the YOURLS database. Deactivating or deleting the plugin does not delete those settings. If password sign-in was turned off, put `define('YOURLS_PASSKEY_PASSWORD_LOGIN', true);` in `user/config.php` before removing [Passkeys](https://github.com/joakimus74/yourls-passkeys), or deactivate that plugin and the password form returns.

## Security

The checker accepts only `http` and `https`, refuses addresses with embedded passwords, and refuses loopback, link-local, and private addresses. It checks again after DNS and on every redirect. The scheduler secret is compared with `hash_equals` or `password_verify` and is rate limited. Call `YOURLS_SITE/yourls-loader.php?lc=cron&token=…` and repeat while `done` is false. Do not put a live token in a public issue.

Report a vulnerability privately to the maintainer of the install. Do not open a public issue that includes a working exploit, a live token, or a recovery code. See [SECURITY.md](SECURITY.md).

## Accessibility

Pages this plugin renders aim at WCAG 2.2 AAA for contrast, target size, and keyboard use, and at least AA elsewhere. Text, buttons, and links it colours are at least 7:1. Focus is a 3px outline. Action controls are at least 44px on the short side. Errors are exposed as alerts. This is not a certificate for unmodified YOURLS admin screens.

## Other plugins

- [AI Connector](https://github.com/joakimus74/yourls-ai-connector)
- [QR Styles](https://github.com/joakimus74/yourls-qr-styles)
- [Affiliate Switch](https://github.com/joakimus74/yourls-affiliate-switch)
- [Front Page & Themes](https://github.com/joakimus74/yourls-front-themes)
- [Passkeys](https://github.com/joakimus74/yourls-passkeys)
- [External sign-in](https://github.com/joakimus74/yourls-oidc-login)
- [Hide Version](https://github.com/joakimus74/yourls-hide-version)

## How AI was used

This plugin was built with heavy AI assistance, using Cursor cloud agents between November and December 2026. The exact model version for each change was not recorded. I (Joakim Uppsäll-Sjögren) decided what it should do, wrote the requirements, including the accessibility goals, and tested it on my own live YOURLS install. Most of the code, tests and documentation were written by the AI agents, which is why the commits are by `Cursor Agent`. Every change was checked against the automated tests before it was published.

If you find a bug or a security issue, please open an issue.

---

<a id="svenska"></a>

## Svenska

Länkkontroll granskar målet för varje kort länk i små omgångar. Den sparar vad som hände. En länk blir trasig först efter två fel i rad. Svar 403 och 429 visas som ”kunde inte kontrolleras”, inte som trasiga.

Vanlig omdirigering är kvar. En sida för kända trasiga länkar och en sida för nyckelord som inte finns är av tills du slår på dem. En sida för trasiga länkar och en sida för okända nyckelord slås på var för sig.

Licens: MIT.

### Installation

Klona det här arkivet till `user/plugins/yourls-link-checker` och aktivera **Link check**.

### Tidsplan

Standardintervallet är 7 dagar. Standard är en gång i veckan. Ändra ”Days between full checks” på adminsidan för Link check.

Delat webbhotell har ofta ingen cron som kan köra PHP. Det finns tre sätt:

1. **HTTP.** Sätt ett långt slumpvärde i `user/config.php`:

   ```php
   define('YOURLS_LINK_CHECK_TOKEN', 'replace-this-with-a-long-random-string');
   ```

   Sätt `YOURLS_LINK_CHECK_TOKEN` i `user/config.php` och låt en extern tjänst anropa `https://example.com/s/yourls-loader.php?lc=cron&token=…`.

   Anropa sedan den här adressen tills JSON säger `"done": true`:

   ```text
   https://example.com/s/yourls-loader.php?lc=cron&token=replace-this-with-a-long-random-string
   ```

   Byt ut adressen mot din egen `YOURLS_SITE` och behåll `yourls-loader.php`. Använd värden för din egen `YOURLS_SITE`, och behåll `yourls-loader.php`. En förstasida i omdirigeringsläge skickar `/?…` vidare innan PHP körs. En förfrågan kontrollerar en omgång. Upprepa medan `done` är false. Du kan också skicka `Authorization: Bearer` i stället för token i adressen.

2. **Kommandorad**, på en dator som har YOURLS-filerna:

   ```bash
   php user/plugins/link-checker/bin/check.php /path/to/yourls
   ```

   Kommandot `php user/plugins/link-checker/bin/check.php /sökväg/till/yourls` fungerar på en dator som har filerna. `/sökväg/till/yourls` är samma platshållare som `/path/to/yourls`.

3. **Adminsidor.** När en körning ska göras, eller redan har startat, fortsätter ett besök i YOURLS-admin en omgång. Adminsidor fortsätter en påbörjad omgång. Det är en reserv, inte en klocka.

Verktyget `run_link_check` i AI Connector kontrollerar ett nyckelord, eller nästa omgång när nyckelordet utelämnas. En connector-värd som kan nå installationen kan anropa det enligt schema.

### Vad en kontroll gör

Kontrollen skickar `HEAD`, och sedan `GET` när en sajt avvisar `HEAD`. Den följer högst fem omdirigeringar och sparar den slutliga adressen. Varje värd kontaktas högst en gång per sekund. User-Agent är `YOURLS-LinkChecker/1.0`, inte en webbläsare.

En permanent omdirigering (301 eller 308) till en annan publik adress kan godtas som det nya målet från adminsidan eller med `accept_link_redirect`.

Privata, loopback- och link-local-adresser nekas, även efter DNS och vid varje omdirigering. Bara `http` och `https` används.

### Besökare

”Show a page instead of redirecting a broken link” ersätter omdirigeringen för länkar som redan är markerade som trasiga. Sidan säger att länken håller på att lagas, länkar till förstasidan och visar en kopia på archive.org när en sådan hittades.

Okända nyckelord kan behålla YOURLS vanliga beteende, visa en egen sida, eller omdirigera till förstasidan.

### Aviseringar

E-post och webhook är tomma som standard. E-post och webhook är av tills du fyller i dem, och samma fel skickas inte om varje gång om du inte ber om det. Efter en hel körning skickas bara länkar vars felstatus har ändrats. Slå på ”Repeat the same failures every run” för att skicka de aktuella felen varje gång.

### Med AI Connector

`list_link_checks` och `get_link_status` är skrivskyddade. `run_link_check` och `ignore_link_check` ändrar poster och är inte förstörande. `update_link_target` och `accept_link_redirect` byter ut målet och behöver godkännande.

Kräver YOURLS 1.10.5 eller nyare och PHP 8.1 eller nyare. För att uppgradera, ersätt den här mappen. Inställningarna stannar i databasen. Inaktivering tar inte bort dem.

### Uppgradering och avinstallation

Ersätt den här katalogen, eller hämta den senaste committen, för att uppgradera. När tillägget behöver ett bibliotek ingår `vendor/` redan. Inställningarna stannar i YOURLS-databasen. Att inaktivera eller ta bort tillägget tar inte bort de inställningarna. Om lösenordsinloggning var avstängd, lägg in `define('YOURLS_PASSKEY_PASSWORD_LOGIN', true);` i `user/config.php` innan du tar bort [Passkeys](https://github.com/joakimus74/yourls-passkeys), eller inaktivera det tillägget så kommer lösenordsformuläret tillbaka.

### Säkerhet

Kontrollen tar bara emot `http` och `https`, nekar adresser med inbäddat lösenord och nekar loopback, link-local och privata adresser. Den kontrollerar igen efter DNS och vid varje omdirigering. Hemligheten för schemaläggaren jämförs med `hash_equals` eller `password_verify` och är hastighetsbegränsad. Anropa `YOURLS_SITE/yourls-loader.php?lc=cron&token=…` och upprepa medan `done` är false. Lägg inte en skarp token i en publik issue.

Rapportera en sårbarhet privat till den som sköter installationen. Öppna inte en publik issue som innehåller en fungerande exploit, en skarp token eller en återställningskod. Se [SECURITY.md](SECURITY.md).

### Tillgänglighet

Sidor som det här tillägget ritar siktar på WCAG 2.2 AAA för kontrast, målstorlek och tangentbord, och minst AA i övrigt. Text, knappar och länkar som det färgar har minst 7:1. Fokus är en kontur på 3px. Kontroller för åtgärder är minst 44px på den korta sidan. Fel visas som alerts. Det här är inte ett certifikat för YOURLS adminsidor som inte är ändrade.

### Andra tillägg

- [AI Connector](https://github.com/joakimus74/yourls-ai-connector)
- [QR Styles](https://github.com/joakimus74/yourls-qr-styles)
- [Affiliate Switch](https://github.com/joakimus74/yourls-affiliate-switch)
- [Front Page & Themes](https://github.com/joakimus74/yourls-front-themes)
- [Passkeys](https://github.com/joakimus74/yourls-passkeys)
- [External sign-in](https://github.com/joakimus74/yourls-oidc-login)
- [Hide Version](https://github.com/joakimus74/yourls-hide-version)

### Så användes AI

Det här tillägget byggdes med mycket hjälp av AI, med Cursors molnagenter mellan november och december 2026. Exakt vilken modellversion som användes för varje ändring sparades inte. Jag (Joakim Uppsäll-Sjögren) bestämde vad det skulle göra, skrev kraven, bland annat målen för tillgänglighet, och testade det på min egen YOURLS-installation som är i drift. Det mesta av koden, testerna och dokumentationen skrevs av AI-agenterna. Därför står commitarna på `Cursor Agent`. Varje ändring kontrollerades mot de automatiska testerna innan den publicerades.

Om du hittar ett fel eller ett säkerhetsproblem, öppna gärna en issue.
