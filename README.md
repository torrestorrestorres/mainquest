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
  .htaccess        Routing + Sicherheit auf dem Server
app/               PHP-Code, von außen nicht erreichbar
  bootstrap.php    Einstieg für jede Seite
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

1. Beim Hoster: Subdomain `test.…` anlegen, Dokument-Verzeichnis auf `<ordner>/public` setzen, Passwortschutz aktivieren.
2. Per FTP einmalig `app/config.php` auf dem Server anlegen (`env`, `debug => false`, `base_url`, `setup_token`, `app_secret`, `mail` anpassen). Beim Hoster `upload_max_filesize` auf mind. 25M setzen.
3. GitHub → Settings → Secrets and variables → Actions:
   - Secrets: `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `FTP_DIR_TEST`, `FTP_DIR_LIVE` (mit `/` am Ende)
   - Variable: `DEPLOY_ENABLED` = `true`

Datenbank, Uploads und `config.php` auf dem Server werden vom Deploy nie überschrieben.

## Sicherheit (Server)

- **SSL-Zertifikat zuerst aktivieren** (beim Hoster, meist Let's Encrypt): Die `.htaccess` leitet alles auf `https://` um und setzt HSTS (Browser nutzen ein Jahr lang nur noch HTTPS).
- Die Domain muss auf `public/` zeigen. Falls das beim Hoster nicht geht, sperren `app/.htaccess` und die automatisch angelegte `data/.htaccess` den Zugriff trotzdem (nur Apache, nicht nginx).
- Content-Security-Policy (`app/security.php`): nur eigene Scripts. Externe Inhalte (z. B. ein YouTube-Video) müssen dort erst freigegeben werden.
- Testseite beim Hoster mit Passwort schützen, SPF/DKIM für die Absender-Domain einrichten.
- GitHub Actions sind auf Commit-Hashes festgelegt, Dependabot schlägt Updates vor.
