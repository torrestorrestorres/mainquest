# MainQuest

Website ohne Framework: HTML/CSS/Vanilla-JS (Web Components) im Frontend, PHP + SQLite im Backend.

## Lokal starten

Voraussetzung: PHP 8.2+ mit `pdo_sqlite` und `gd` (`winget install PHP.PHP.8.3`).

```bash
cp app/config.example.php app/config.php   # einmalig
php app/cli/seed.php                        # optional: Demo-Events anlegen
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
| Editor | Events, Anfragen, Team, FAQ, Partner-Logos |
| Admin | zusätzlich Seiten (Impressum, Datenschutz), Benutzer, Einstellungen |

**Team:** Name, Rolle, Foto, Text auf der Rückseite (Flip-Karte), Reihenfolge, ein-/ausblenden. Normale Fotos bekommen eine von 5 schrägen Formen (per CSS, `.team-shape-1` … in `design.css`), bereits freigestellte PNGs die Option „Keine“.

**FAQ / Partner:** Fragen und Logos der Startseite, sortierbar und ausblendbar. Logos werden auf max. 240 × 100 px angezeigt, weiße Hintergründe automatisch ausgeblendet.

**Startseite:** alle Texte der Startseite (Hero, Partner-Zeile, „Was ist MainQuest?“, Zahlen, Überschriften). `*Wort*` = braun hervorgehoben. Felder und Standardtexte stehen in `app/home.php`.

**Fehler:** werden in `data/error.log` protokolliert (Admin → Einstellungen → Fehlerprotokoll). Mit `error_mail` in der `config.php` kommt zusätzlich eine Mail (max. eine pro Stunde).

**Seiten:** Impressum und Datenschutz (`/impressum`, `/datenschutz`, verlinkt im Footer). Einfache Formatierung: `## Überschrift`, `- Aufzählung`, Leerzeile = Absatz, Links und E-Mails werden klickbar.

Entwürfe sind nur für eingeloggte Benutzer sichtbar (Vorschau).

**Anfragen:** Das Kontaktformular (`/kontakt`) speichert jede Nachricht und benachrichtigt die Empfänger aus den Einstellungen per Mail („Antworten“ geht direkt an den Absender). Im Admin unter „Anfragen“ mit Status Neu / In Bearbeitung / Erledigt. Spam-Schutz ohne Captcha: verstecktes Fallenfeld, Mindest-Ausfüllzeit, max. 5 Nachrichten pro Stunde und IP.

**Einstellungen** (nur Admins): öffentliche Kontakt-Mail, Empfänger für Anfragen, Social-Media-Links.

## Achievements

Kleine Belohnungen für Besucher (`public/achievements.js`, Liste oben in der Datei): Toast beim Freischalten, 🏆-Übersicht im Footer. Der Fortschritt wird nur nach Zustimmung (Frage im ersten Toast) im Browser gespeichert (`localStorage`), nichts geht an den Server. In der Übersicht lässt er sich jederzeit löschen.

Auslöser per Attribut: `data-achievement="id"` (beim Anzeigen der Seite) oder `data-achievement-click="id"` (beim Klick). Sonderfälle (alle FAQ geöffnet, 20× Logo, Konami-Code) sind im Script programmiert.

## Aufbau

```
public/            Web-Verzeichnis (Domain zeigt hierhin)
  index.php        Startseite
  events.php       /events
  event.php        /events/<slug>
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
  security.php     Content-Security-Policy
  config.php       Einstellungen pro Umgebung (nicht in Git!)
  migrations/      Datenbank-Änderungen, laufen automatisch einmal
  views/           Wiederverwendbare Seitenteile
data/              SQLite-Datenbank (nicht in Git)
router.php         Routing für den lokalen PHP-Server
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
- [ ] Apache-Hoster wählen (All-Inkl, netcup, IONOS …). Bei nginx gelten die `.htaccess`-Regeln nicht und müssten in die Server-Konfiguration übertragen werden.

### Gut zu wissen

- **Externe Inhalte** (z. B. ein eingebettetes YouTube-Video, eine Karte) blockiert die Content-Security-Policy. Sie müssen erst in `app/security.php` freigegeben werden, z. B. `'frame-src' => "https://www.youtube-nocookie.com"`.
- **Keine Inline-Scripts** (`<script>…</script>`, `onclick=""`) verwenden, sie werden blockiert. Code gehört in die `.js`-Dateien. `style=""`-Attribute sind erlaubt.
- **Offen / optional:** Zwei-Faktor-Login für Admins, Backups von Datenbank und Uploads.
