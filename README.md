# MainQuest

Website ohne Framework: HTML/CSS/Vanilla-JS (Web Components) im Frontend, PHP + SQLite im Backend.

## Lokal starten

Voraussetzung: PHP 8.2+ mit `pdo_sqlite` und `gd` (`winget install PHP.PHP.8.3`).

**Windows:** Doppelklick auf **`start.vbs`**, und die Seite öffnet sich im Browser. **`stop.vbs`** beendet den Server.

- **Erster Start:** `app/config.php` wird automatisch mit zufälligen Secrets angelegt.
- **Port belegt:** Ist 8000 schon belegt, nimmt das Skript den nächsten freien Port (bis 8020).
- **Mehrere Projekte:** Jedes Projekt erkennt nur seinen eigenen Server, der Server eines anderen Projekts wird nie beendet.
- **Im Terminal:** `.\scripts\dev-server.ps1 start|stop -Quiet`

**Von Hand (alle Systeme):**

```bash
php console.php config:init                  # einmalig: app/config.php mit zufälligen Secrets
php console.php test:users                   # optional: Testzugänge (siehe unten)
php console.php db:seed                      # optional: Demo-Events anlegen
php -S localhost:8000 -t public router.php
```

→ http://localhost:8000

**Am Handy testen:** Server mit `php -S 0.0.0.0:8000 -t public router.php` starten und am Handy (gleiches WLAN) `http://<IP-des-PCs>:8000` öffnen.

## Admin

Unter `/admin/` werden Events gepflegt (Texte, Datum, Titelbild, Galerie). Bilder werden beim Upload automatisch gedreht, auf max. 2000 px verkleinert und als WebP gespeichert.

**Erster Admin:** In `app/config.php` einen langen zufälligen `setup_token` eintragen und `/admin/setup.php?token=<setup_token>` öffnen. Das funktioniert nur, solange es noch keinen Benutzer gibt.

**Weitere Personen:** Admin → Benutzer → einladen. Der Einladungslink geht per Mail raus (falls `mail.enabled`) und wird zusätzlich zum Kopieren angezeigt. Lokal landen Mails in `data/mail.log`.

| Rolle | Darf |
|---|---|
| Editor | Events, Startseite, Collabs, Anfragen, Team, FAQ, Partner-Logos |
| Admin | zusätzlich Pitch-Decks, Seiten (Impressum, Datenschutz), Benutzer, Einstellungen |

**Team:** Name, Rolle, Foto, Slogan unten auf der Karte (`*Wort*` = braun), Text auf der Rückseite (Flip-Karte), Reihenfolge, ein-/ausblenden. Normale Fotos bekommen eine von 5 schrägen Formen (per CSS, `.team-shape-1` … in `design.css`), bereits freigestellte PNGs die Option „Keine“.

**FAQ / Partner:** Fragen und Logos der Startseite, sortierbar und ausblendbar. Logos werden auf max. 240 × 100 px angezeigt, weiße Hintergründe automatisch ausgeblendet.

**Startseite / Collabs:** alle Texte und Bilder der Startseite (Hero, Partner-Zeile, „Was ist MainQuest?“, Zahlen, Überschriften, Stadtbild der Team-Intro-Karte) und der Seite `/collabs`. `*Wort*` = braun hervorgehoben. Jedes Bild kann ersetzt und wieder aufs Standardbild zurückgesetzt werden, die Collage-Bilder auf `/collabs` lassen sich auch ausblenden. Felder, Standardtexte und Standardbilder stehen in `app/home.php` und `app/collabs.php`, die gemeinsame Logik in `app/page_content.php`.

**Fehler:** werden in `data/error.log` protokolliert (Admin → Einstellungen → Fehlerprotokoll). Mit `error_mail` in der `config.php` kommt zusätzlich eine Mail (max. eine pro Stunde).

**Seiten:** Impressum und Datenschutz (`/impressum`, `/datenschutz`, verlinkt im Footer). Einfache Formatierung: `## Überschrift`, `- Aufzählung`, Leerzeile = Absatz, Links und E-Mails werden klickbar.

Entwürfe sind nur für eingeloggte Benutzer sichtbar (Vorschau).

**Anfragen:** Das Kontaktformular (`/kontakt`) speichert jede Nachricht und benachrichtigt die Empfänger aus den Einstellungen per Mail („Antworten“ geht direkt an den Absender). Im Admin unter „Anfragen“ mit Status Neu / In Bearbeitung / Erledigt. Spam-Schutz ohne Captcha: verstecktes Fallenfeld, Mindest-Ausfüllzeit, max. 5 Nachrichten pro Stunde und IP.

**Einstellungen** (nur Admins): öffentliche Kontakt-Mail, Empfänger für Anfragen, Social-Media-Links.

**Pitch-Decks** (nur Admins): PDF hochladen, Passwort vergeben → eigener geheimer Link `/pitch/<zufall>`.

- **Ablauf für Empfänger:** Wer den Link öffnet, sieht nur „Geschützter Download“. Nach dem richtigen Passwort erscheinen Titel und Download-Button, 60 Minuten lang auf diesem Gerät.
- **Nicht auffindbar:** Die Seite ist nirgends verlinkt, steht nicht in der Sitemap und ist für Suchmaschinen gesperrt.
- **Passwort:** Wird nur als Hash gespeichert und nach dem Speichern einmal angezeigt. Ein Vorschlag wird automatisch erzeugt. Am besten Link und Passwort getrennt verschicken.
- **Im Admin pro Deck:**
  - für wen (nur intern)
  - gültig bis (optional)
  - aktiv / deaktiviert
  - Download-Zähler mit letztem Download
  - PDF ersetzen (der Link bleibt gleich)
  - neues Passwort oder neuer Link: alte Freischaltungen bzw. der alte Link funktionieren sofort nicht mehr
- **Speicherort:** Die PDFs liegen in `data/pitch-decks/`, also außerhalb von `public/`, und werden nur nach der Passwortprüfung ausgeliefert (`app/pitch_decks.php`).

## Skripte & Konsole

Die Admin-Konsole erledigt Benutzer, Testzugänge, Zurücksetzen und Sicherungen ohne Browser.

- **Windows:** Doppelklick auf **`console.cmd`** öffnet ein Menü. `console.cmd <befehl>` geht auch im Terminal und findet PHP selbst.
- **Alle Systeme:** `php console.php <befehl>`

| Befehl | Was passiert |
|---|---|
| `status` | Umgebung, Datenbank, Benutzer, Anzahl Events / Anfragen / Pitch-Decks |
| `test:users` | Testzugänge `admin@mainquest.test` (Admin) und `editor@mainquest.test` (Editor), Passwort **`testtest123`**. Gibt es sie schon, werden Passwort und Rolle zurückgesetzt. |
| `test:clean` | Testzugänge wieder löschen. Solange es sie gibt, erinnert die Admin-Startseite daran. |
| `user:create <mail> [--name="…"] [--role=admin\|editor] [--password=…] [--invite]` | Zugang direkt anlegen. Ohne `--password` wird ein zufälliges Passwort erzeugt und einmal angezeigt. Mit `--invite` gibt es stattdessen einen Einladungs-Link. |
| `user:list` | Alle Zugänge, mit letztem Login und `[Test]`-Markierung |
| `user:password <mail> [--password=…]` | Neues Passwort setzen (beendet alle Anmeldungen dieses Zugangs) |
| `user:link <mail>` | Einmal-Link zum Passwort-Setzen ausgeben |
| `user:role <mail> admin\|editor` | Rolle ändern (der letzte Admin bleibt immer Admin) |
| `user:delete <mail> [--yes]` | Zugang löschen |
| `db:backup` | Sicherung der Datenbank nach `data/backups/` |
| `db:restore [<datei>] [--yes]` | Sicherung zurückspielen. Der aktuelle Stand wird vorher gesichert. |
| `db:reset [--keep-users] [--seed] [--yes]` | **Alles löschen:** Datenbank (Events, Anfragen, Inhalte, Pitch-Decks, Einstellungen), hochgeladene Bilder, Pitch-Deck-PDFs, Logs. Vorher wird automatisch gesichert. `--keep-users` behält die Zugänge, `--seed` legt danach Demo-Events an. |
| `db:seed` | Demo-Events anlegen (nur wenn es noch keine gibt, `app/seeds/`) |
| `security:check` | Sicherheits-Check: Konfiguration, Upload-Ordner, gefährliche PHP-Funktionen im Code |
| `config:init [--env=test\|live] [--base-url=…] [--force]` | `app/config.php` mit zufälligen Secrets anlegen |

**Typischer Testablauf:**

```bash
php console.php test:users                   # einloggen + testen
php console.php test:clean                   # danach wieder weg
php console.php db:reset --keep-users --seed # Inhalte auf Anfang, eigene Zugänge bleiben
```

**Auf live gesperrt:** Zurücksetzen, Zurückspielen und Testzugänge. Bestätigungen fragt die Konsole im Terminal ab, ohne Terminal braucht es `--yes`.

**Woher die Konsole kommt:** Es ist dieselbe wie im Grundstein-Gerüst (`Desktop/grundstein`), angepasst an MainQuest (`app/console.php`).

## Achievements

Kleine Belohnungen für Besucher (`public/achievements.js`, Liste oben in der Datei): Toast beim Freischalten, 🏆-Übersicht im Footer. Der Fortschritt wird nur nach Zustimmung (Frage im ersten Toast) im Browser gespeichert (`localStorage`), nichts geht an den Server. In der Übersicht lässt er sich jederzeit löschen.

Auslöser per Attribut: `data-achievement="id"` (beim Anzeigen der Seite) oder `data-achievement-click="id"` (beim Klick). Sonderfälle (alle FAQ geöffnet, 20× Logo, Konami-Code) sind im Script programmiert.

## Aufbau

```
public/            Web-Verzeichnis (Domain zeigt hierhin)
  index.php        Startseite
  collabs.php       /collabs (Collabs: Brands & Creator)
  events.php       /events
  event.php        /events/<slug>
  pitch.php        /pitch/<token> (Pitch-Deck-Download mit Passwort, nirgends verlinkt)
  admin/           Admin-Bereich (Login, Events, Benutzer)
  design.css       Variablen (Farben, Größen, Abstände …)
  styles.css       Layout & Komponenten-Styles
  components.js    Web Components (<mq-…>), Navigation (NAV_LINKS)
  effects.js       Seitenweite Effekte (Sticky Nav)
  transitions.js   Seitenübergänge (welches Bild morpht)
  achievements.js  Achievements (Toasts, 🏆-Übersicht)
  .htaccess        Routing + Sicherheit auf dem Server
app/               PHP-Code, von außen nicht erreichbar
  bootstrap.php    Einstieg für jede Seite
  console.php      Admin-Konsole (Befehle, siehe „Skripte & Konsole“)
  seeds/           Demo-Daten für db:seed
  security.php     Content-Security-Policy
  pitch_decks.php  Pitch-Decks: Upload, Passwortprüfung, Freischaltung, Download
  config.php       Einstellungen pro Umgebung (nicht in Git!)
  migrations/      Datenbank-Änderungen, laufen automatisch einmal
  views/           Wiederverwendbare Seitenteile
data/              SQLite-Datenbank + Pitch-Deck-PDFs (nicht in Git, wird nie deployt)
router.php         Routing für den lokalen PHP-Server
console.php        Einstieg der Admin-Konsole (nur Kommandozeile)
console.cmd        Konsole unter Windows (Doppelklick = Menü)
start.vbs/stop.vbs Lokalen Server starten / stoppen (Doppelklick)
scripts/           PowerShell-Skripte dazu (werden nicht deployt)
```

**Datenbank ändern:** neue Datei `app/migrations/00X_name.sql` anlegen. Sie läuft beim nächsten Seitenaufruf automatisch – lokal wie auf dem Server. Bestehende Migrationen nie ändern.

## Deploy

Push auf `develop` → Testseite, Push auf `main` → Live-Seite (`.github/workflows/deploy.yml`).

Einmalige Einrichtung, sobald das Hosting steht:

1. Beim Hoster: Subdomain `test.…` anlegen, Dokument-Verzeichnis auf `<ordner>/public` setzen, SSL-Zertifikat und Passwortschutz aktivieren (siehe Checkliste unter „Sicherheit“).
2. Per FTP einmalig `app/config.php` auf dem Server anlegen (`env`, `debug => false`, `base_url`, `setup_token`, `app_secret`, `mail` anpassen). Beim Hoster `upload_max_filesize` auf mind. 25M setzen.
3. GitHub → Settings → Secrets and variables → Actions:
   - Secrets: `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `FTP_DIR_TEST`, `FTP_DIR_LIVE` (mit `/` am Ende)
   - Variable: `DEPLOY_ENABLED` = `true`

Datenbank, Uploads und `config.php` auf dem Server werden vom Deploy nie überschrieben.

## Sicherheit

### Was im Code abgesichert ist

| Bereich | Maßnahme | Wo |
|---|---|---|
| SQL-Injection | Alle Abfragen mit Prepared Statements, Tabellennamen nur aus einer festen Liste | `app/*.php` |
| XSS (eingeschleuster Code) | Jede Ausgabe escaped (`e()` in PHP, `escapeHtml` in den Komponenten), Links nur mit `http(s)://` | `app/helpers.php`, `public/components.js` |
| Content-Security-Policy | Browser führt nur eigene Script-Dateien aus, keine Inline-Scripts, keine fremden Quellen; Seite nicht in fremde Seiten einbettbar; Formulare senden nur an den eigenen Server | `app/security.php` |
| CSRF | Jedes Admin-Formular hat ein geheimes Token, Logout nur per POST | `app/auth.php` |
| Login | Passwörter nur als Hash (min. 10 Zeichen), Sperre nach 5 Fehlversuchen pro E-Mail / 20 pro IP (15 min), gleiche Antwortzeit egal ob die E-Mail existiert | `app/auth.php` |
| Sessions | Cookie HttpOnly + SameSite (+ Secure bei HTTPS), neue Session-ID nach Login, Logout nach 8 h Inaktivität. Passwortänderung beendet alle anderen Logins des Benutzers (`session_version`), gelöschte Benutzer / geänderte Rollen wirken sofort | `app/auth.php` |
| Zugänge | Keine öffentliche Registrierung. Erster Admin nur mit `setup_token` und nur solange es keinen Benutzer gibt. Einladungs-/Reset-Links zufällig, nur als Hash gespeichert, einmalig, laufen ab (72 h / 2 h) | `app/users.php` |
| Uploads | Echter Dateityp wird geprüft, max. 25 MB und 50 Megapixel (vor dem Einlesen geprüft), jedes Bild wird neu als WebP gespeichert (entfernt versteckten Code + Metadaten), zufällige Dateinamen, im Upload-Ordner wird nichts ausgeführt | `app/images.php`, `public/uploads/.htaccess` |
| Pitch-Decks | PDFs außerhalb von `public/`, nur per PHP nach Passwortprüfung. Echter Dateityp geprüft (`%PDF-`), zufällige Dateinamen. Link mit 96 Bit Zufall. Passwort als Hash, Sperre nach 5 Fehlversuchen pro IP / 30 pro Deck (15 min). Freischaltung als signiertes HttpOnly-Cookie nur für diesen Link. Download mit `no-store`, `noindex`, als Anhang mit `CSP: sandbox` | `app/pitch_decks.php` |
| Dateistruktur | Code (`app/`) und Datenbank (`data/`) liegen außerhalb des Web-Verzeichnisses; zusätzlich per `.htaccess` gesperrt (`data/.htaccess` wird automatisch angelegt) | `app/.htaccess` |
| HTTPS | Weiterleitung von http auf https (außer `/.well-known/` für das Zertifikat), HSTS für 1 Jahr (ohne Subdomains, damit die Testseite erreichbar bleibt) | `public/.htaccess` |
| Header | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` (keine Kamera, Mikrofon, Standort, Zahlungen) | `public/.htaccess` |
| Sonstiges | Keine Weiterleitung auf fremde Seiten (`?next=`), Spam-Schutz im Kontaktformular, keine Header-Injection in Mails, Fehlerdetails nur mit `debug => true`, Testumgebungen für Suchmaschinen gesperrt | |
| Deploy | GitHub Actions auf Commit-Hashes festgelegt (Tags könnten auf fremden Code umgebogen werden), nur Leserechte, Dependabot schlägt monatlich Updates vor | `.github/` |

Wie Login, Einladungen, Sessions und Rollen im Detail funktionieren, was vom Standard abweicht und wo Verbesserungsbedarf besteht: [docs/AUTH.md](docs/AUTH.md).

### Checkliste beim Hoster

- [ ] **SSL-Zertifikat aktivieren, bevor deployt wird** (meist Let's Encrypt, ein Klick). Sonst leitet die `.htaccess` auf `https://` um, bevor es funktioniert.
- [ ] Domain / Subdomain zeigt auf den Ordner `public/`.
- [ ] Testseite (`test.…`) mit Passwort schützen (Verzeichnisschutz im Hoster-Menü).
- [ ] SPF und DKIM für die Absender-Domain aktivieren, sonst landen Einladungen und Anfragen im Spam.
- [ ] In der `config.php` auf dem Server: `debug => false`, lange zufällige Werte für `setup_token` und `app_secret`, `base_url` mit `https://`.
- [ ] `upload_max_filesize` / `post_max_size` groß genug für Pitch-Decks (z. B. 50M). Das aktuelle Limit steht im Admin beim Upload.
- [ ] Apache-Hoster wählen (All-Inkl, netcup, IONOS …). Bei nginx gelten die `.htaccess`-Regeln nicht und müssten in die Server-Konfiguration übertragen werden.

### Gut zu wissen

- **Externe Inhalte** (z. B. ein eingebettetes YouTube-Video, eine Karte) blockiert die Content-Security-Policy. Sie müssen erst in `app/security.php` freigegeben werden, z. B. `'frame-src' => "https://www.youtube-nocookie.com"`.
- **Keine Inline-Scripts** (`<script>…</script>`, `onclick=""`) verwenden, sie werden blockiert. Code gehört in die `.js`-Dateien. `style=""`-Attribute sind erlaubt.
- **Offen / optional:** Zwei-Faktor-Login für Admins, Backups von Datenbank und Uploads.
