# Registrierung, Authentifizierung und Autorisierung

Stand: 28.09.2026 · betrifft den Admin-Bereich (`/admin/`). Die öffentliche Website hat keine Benutzerkonten.

**Begriffe**

- **Registrierung**: Wie ein Benutzerkonto entsteht.
- **Authentifizierung**: *Wer bist du?* Login, Passwort, Session.
- **Autorisierung**: *Was darfst du?* Rollen und Rechte.

**Beteiligte Dateien**

| Datei | Inhalt |
|---|---|
| [`app/auth.php`](../app/auth.php) | Login, Sessions, Rollenprüfung, CSRF, Login-Sperre |
| [`app/users.php`](../app/users.php) | Benutzer, Passwörter, Einmal-Tokens (Einladung, Reset) |
| [`app/migrations/002_users.sql`](../app/migrations/002_users.sql), [`006_session_version.sql`](../app/migrations/006_session_version.sql) | Tabellen `users`, `user_tokens`, `login_attempts` |
| [`public/admin/setup.php`](../public/admin/setup.php) | Erster Admin |
| [`public/admin/login.php`](../public/admin/login.php), [`logout.php`](../public/admin/logout.php) | Login / Logout |
| [`public/admin/forgot.php`](../public/admin/forgot.php), [`password.php`](../public/admin/password.php) | Passwort vergessen / Passwort setzen per Link |
| [`public/admin/users.php`](../public/admin/users.php) | Einladen, Rollen, Löschen (nur Admins) |

---

## 1. Registrierung

Es gibt **keine Selbstregistrierung**. Konten entstehen nur auf zwei Wegen.

### 1.1 Erster Admin (Bootstrap)

```mermaid
sequenceDiagram
    participant A as Betreiber
    participant S as setup.php
    participant DB as Datenbank
    A->>S: GET /admin/setup.php?token=<setup_token>
    S->>DB: Gibt es schon Benutzer?
    alt Benutzer vorhanden ODER Token falsch/leer
        S-->>A: 404 (Seite "existiert nicht")
    else keine Benutzer + Token korrekt
        S-->>A: Formular (Name, E-Mail, Passwort)
        A->>S: POST + CSRF-Token
        S->>DB: Admin anlegen (Passwort als Hash)
        S-->>A: direkt eingeloggt → /admin/
    end
```

- Der `setup_token` steht in `app/config.php`, die nicht in Git liegt. Verglichen wird mit `hash_equals` (gleiche Laufzeit, egal wo sich die Werte unterscheiden).
- Die Seite funktioniert **nur, solange die Tabelle `users` leer ist**. Danach antwortet sie immer mit 404 und verrät nicht einmal, dass es sie gibt.

### 1.2 Einladung weiterer Personen

```mermaid
sequenceDiagram
    participant Ad as Admin
    participant U as users.php
    participant DB as Datenbank
    participant P as Eingeladene Person
    Ad->>U: E-Mail, Name, Rolle (POST + CSRF)
    U->>DB: Benutzer anlegen, password_hash = NULL
    U->>DB: Token: 32 Zufallsbytes, gespeichert nur als SHA-256-Hash, 72 h gültig
    U-->>Ad: Link anzeigen (+ Mail an Person, falls Mailversand aktiv)
    Ad->>P: Link (per Mail oder selbst weitergegeben)
    P->>DB: GET /admin/password.php?token=…  (Token gültig, unbenutzt?)
    P->>DB: POST neues Passwort + CSRF
    DB-->>P: Passwort gesetzt, Token verbraucht, direkt eingeloggt
```

- Solange die Einladung nicht angenommen ist, hat das Konto **kein Passwort** (`password_hash = NULL`). Ein Login ist dann unmöglich.
- In der Datenbank steht nur der **Hash** des Tokens. Wer die Datenbank liest, kann damit keine Einladung übernehmen.
- Ein neuer Link für dieselbe Person macht alle älteren, unbenutzten Links desselben Typs ungültig.
- Die E-Mail-Adresse ist eindeutig, Groß- und Kleinschreibung spielen keine Rolle (`COLLATE NOCASE`).

---

## 2. Authentifizierung

### 2.1 Passwörter

| Aspekt | Umsetzung |
|---|---|
| Speicherung | `password_hash(…, PASSWORD_DEFAULT)` = **bcrypt** mit eingebautem Salt, im Klartext nie gespeichert |
| Prüfung | `password_verify()` |
| Automatisches Upgrade | `password_needs_rehash()` beim Login: Erhöht PHP die Standard-Stärke (z. B. bcrypt-Kosten 10 → 12 in PHP 8.4), wird der Hash beim nächsten Login unbemerkt erneuert |
| Regeln | mindestens 10 Zeichen, zweimal eingeben. Keine weiteren Regeln |

### 2.2 Login-Ablauf

```mermaid
flowchart TD
    A[POST E-Mail + Passwort + CSRF] --> B{CSRF gültig?}
    B -- nein --> X1[400 Formular abgelaufen]
    B -- ja --> C{Gesperrt?<br/>≥5 Fehlversuche für diese E-Mail<br/>oder ≥20 von dieser IP<br/>in 15 Minuten}
    C -- ja --> X2[Zu viele Fehlversuche]
    C -- nein --> D[Benutzer suchen,<br/>Hash prüfen – auch wenn es<br/>die E-Mail nicht gibt]
    D -- falsch --> E[Fehlversuch speichern] --> X3[E-Mail oder Passwort ist falsch]
    D -- richtig --> F[Fehlversuche dieser E-Mail löschen<br/>Rehash falls nötig<br/>last_login_at setzen]
    F --> G[Neue Session-ID,<br/>user_id + session_version in Session]
    G --> H[Weiterleitung auf ?next=<br/>nur /admin/…]
```

**Schutz vor dem Erraten von E-Mail-Adressen:**
- Ob die E-Mail existiert oder das Passwort falsch ist: Die Fehlermeldung ist identisch.
- Existiert die E-Mail nicht, wird trotzdem ein Dummy-Hash geprüft. Dadurch ist die Antwortzeit gleich lang.
- „Passwort vergessen“ antwortet immer gleich, egal ob es das Konto gibt.

### 2.3 Sessions

| Einstellung | Wert | Zweck |
|---|---|---|
| Name | `mq_admin` | – |
| Speicherung | PHP-Standard (Dateien, meist `/tmp`) | – |
| Cookie | `HttpOnly`, `SameSite=Lax`, `Secure` bei HTTPS, gilt bis Browser-Ende | kein Zugriff per JS, kein Versand bei fremden POST-Anfragen, nur über HTTPS |
| `session.use_strict_mode` | an | Der Server akzeptiert keine selbst ausgedachten Session-IDs |
| Neue ID nach Login | `session_regenerate_id(true)` | verhindert Session Fixation |
| Inaktivität | nach 8 h (`session_idle_hours`) wird die Session geleert | – |
| Gültigkeit pro Anfrage | Der Benutzer wird **bei jeder Anfrage** frisch aus der DB geladen | Löschen und Rollenänderung wirken sofort |
| `session_version` | Zähler pro Benutzer, steigt bei jeder Passwortänderung. Passt er nicht zur Session, ist sie ungültig | Passwort-Reset wirft alle anderen Logins raus |
| Öffentliche Seiten | starten keine Session. Nur wer schon ein `mq_admin`-Cookie hat, wird erkannt (Entwurfs-Vorschau) | Besucher bekommen kein Cookie |

### 2.4 Passwort vergessen / zurücksetzen

1. `forgot.php`: Die E-Mail wird eingegeben. Hat das Konto ein Passwort, wird ein Reset-Token erzeugt (32 Zufallsbytes, SHA-256-Hash in der DB, **2 h gültig**) und per Mail verschickt. Die Antwort ist immer dieselbe.
2. Jede Anfrage zählt als Fehlversuch in `login_attempts`. Das bremst Massen-Anfragen.
3. `password.php?token=…`: Das neue Passwort wird gesetzt, das Token verbraucht, `session_version` erhöht (alle anderen Sessions sind damit ungültig), und man ist direkt eingeloggt.
4. Alternativ erzeugt ein Admin unter „Benutzer → Passwort-Link“ einen Link und gibt ihn selbst weiter.

### 2.5 Logout

Nur per **POST mit CSRF-Token**. Ein einfacher Link könnte sonst von fremden Seiten ausgelöst werden. Die Session wird geleert, zerstört und das Cookie gelöscht.

---

## 3. Autorisierung

### 3.1 Rollen

| Rolle | Darf |
|---|---|
| `editor` | Events, Startseite + Collabs (Texte und Bilder), Anfragen, Team, FAQ, Partner |
| `admin` | alles vom Editor **plus** Seiten (Impressum/Datenschutz), Benutzer, Einstellungen, Fehlerprotokoll |

Die Rolle steht in `users.role`, die Datenbank lässt nur diese zwei Werte zu (`CHECK (role IN ('admin','editor'))`).

### 3.2 Durchsetzung

Geprüft wird **pro Seite, ganz oben**, bevor irgendetwas passiert:

```php
$user = require_login();   // nicht eingeloggt → Weiterleitung zum Login
$user = require_admin();   // eingeloggt, aber kein Admin → 403
```

| Seite | Prüfung |
|---|---|
| `index`, `event`, `home`, `messages`, `team`, `faq`, `partners` | `require_login()` |
| `users`, `settings`, `pages` | `require_admin()` |
| `login`, `logout`, `forgot`, `password`, `setup` | öffentlich (eigene Prüfungen: Token bzw. CSRF) |

Die Menüpunkte für Admin-Bereiche werden Editoren nicht angezeigt. Das ist **nur Kosmetik**, die eigentliche Sperre ist die Prüfung auf der Seite (getestet: Editor → `/admin/users.php` = 403).

### 3.3 Schutzregeln in der Benutzerverwaltung

- Es bleibt **immer mindestens ein Admin** (der letzte kann weder herabgestuft noch gelöscht werden).
- Niemand kann **sich selbst löschen**.
- Rollen kommen nur aus der festen Liste `ROLES`.

### 3.4 Querschnitt

| Thema | Umsetzung |
|---|---|
| CSRF | Ein Zufalls-Token pro Session in jedem Formular, Vergleich per `hash_equals` (Lücke siehe 5.1) |
| Weiterleitungen | `?next=` wird nur akzeptiert, wenn es mit `/admin/` beginnt. Keine Umleitung auf fremde Seiten |
| Einbetten | CSP `frame-ancestors 'self'`: Der Admin lässt sich nicht in fremde Seiten einbetten (Clickjacking) |
| Suchmaschinen | `noindex` + `robots.txt` sperren `/admin/` |

---

## 4. Unterschiede zu Standardverfahren

| Thema | Üblich (z. B. Laravel, WordPress, SaaS) | Hier | Bewertung |
|---|---|---|---|
| Registrierung | Selbstregistrierung + Bestätigungsmail | Nur Einladung durch Admin, erster Admin per Setup-Token | ✅ für ein internes Tool besser (kleinere Angriffsfläche) |
| E-Mail-Bestätigung | Link beweist Zugriff auf das Postfach | Die Einladung ist gleichzeitig die Bestätigung. **Aber:** gibt ein Admin den Link selbst weiter, ist die E-Mail nie bestätigt | ⚠️ leichte Abweichung |
| Passwort-Hashing | bcrypt oder Argon2id | bcrypt (PHP-Standard) mit automatischem Upgrade | ✅ Standard. Argon2id wäre laut OWASP erste Wahl, bcrypt ist aber anerkannt |
| Passwortregeln | Mindestlänge + Abgleich mit geleakten Passwörtern (NIST 800-63B) | nur Mindestlänge 10 | ⚠️ Abgleich fehlt |
| Brute-Force-Schutz | Pro Konto *und* IP, oft mit wachsender Wartezeit oder Captcha | Feste Sperre pro E-Mail **oder** pro IP | ⚠️ lässt sich missbrauchen (5.2) |
| Zweiter Faktor | 2FA (TOTP/Passkeys) für Admin-Konten üblich | keiner | ❌ fehlt |
| Session-Speicher | Datenbank, Redis oder privates Verzeichnis | PHP-Standard-Dateien | ⚠️ abhängig vom Hoster (5.3) |
| Session-Lebensdauer | Inaktivitäts-Timeout **und** absolute Obergrenze, „angemeldet bleiben“ optional | nur Inaktivität (8 h) | ⚠️ keine Obergrenze |
| Sensible Aktionen | erneute Passworteingabe („sudo mode“) z. B. vor Rollenänderung | keine | ⚠️ fehlt |
| CSRF-Token | Framework-Middleware, Token nach Login erneuert | eigenes Token pro Session, nicht erneuert | ⚠️ Lücke bei leeren Tokens (5.1) |
| Benachrichtigungen | Mail bei Passwortänderung / neuem Gerät | keine | ⚠️ fehlt |
| Audit-Log | Protokoll wer was geändert hat | keins | ⚠️ fehlt |
| Rechte | oft feingranular (Rechte pro Aktion/Objekt) | zwei Rollen, seitenweise | ✅ bewusst einfach, reicht für die Teamgröße |
| Admin-Adresse | oft eigene Subdomain oder IP-Beschränkung | gleiche Domain wie die Website unter `/admin/` | ⚠️ siehe 5.9 |

---

## 5. Schwachstellen und Verbesserungsbedarf

Sortiert nach Risiko. Jeder Punkt beschreibt, **warum** er unsicher ist, ein **konkretes Angriffsszenario** und die **Lösung**.

### 5.1 Leeres CSRF-Token wird akzeptiert · Risiko: mittel · *nachgewiesen*

**Warum unsicher:** `verify_csrf()` vergleicht `$_SESSION['csrf'] ?? ''` mit `$_POST['_csrf'] ?? ''`. Hat die Session noch kein Token (z. B. weil der Browser noch nie ein Formular von uns geladen hat) und das Formular schickt keins mit, sind beide Seiten leer, und `hash_equals('', '')` ist `true`. Getestet: Ein POST auf `/admin/login.php` ohne Cookie und ohne Token wird verarbeitet.

**Angriff:**
- Eine fremde Seite schickt unbemerkt Formulare an `/admin/login.php` oder `/admin/forgot.php`. Wegen `SameSite=Lax` wird das Session-Cookie dabei gar nicht mitgesendet, der Server startet eine leere Session, und die Prüfung besteht.
- **Login-CSRF:** Das Opfer wird in ein Konto des Angreifers eingeloggt, falls dieser selbst Zugang hat.
- **Massen-Reset-Anfragen** von vielen Besuchern der fremden Seite. Das verstärkt 5.2.

Eingeloggte Admin-Aktionen sind praktisch nicht betroffen, weil jede eingeloggte Session beim Anzeigen einer Admin-Seite ein Token bekommt. Die Schutzfunktion hängt aber an diesem Zufall statt an der Prüfung selbst.

**Lösung:** Leere Tokens immer ablehnen. Nach dem Login ein neues CSRF-Token erzeugen.

### 5.2 Konten lassen sich absichtlich sperren · Risiko: mittel

**Warum unsicher:** Die Sperre zählt Fehlversuche **pro E-Mail, egal von welcher IP**. „Passwort vergessen“ zählt ebenfalls als Fehlversuch.

**Angriff:** Wer die Admin-Adresse kennt (oft `info@…` oder Vorname@Firma), schickt alle 15 Minuten 5 falsche Passwörter oder 5 Reset-Anfragen. Der echte Admin kann sich dann **dauerhaft nicht einloggen**. Das richtige Passwort wird während der Sperre ebenfalls abgewiesen.

**Lösung:**
- Sperre pro Kombination aus **E-Mail und IP**. Ein Angreifer sperrt dann nur sich selbst.
- Dazu ein großzügiges globales Limit pro E-Mail (z. B. 50 / 15 min) gegen verteilte Angriffe.
- „Passwort vergessen“ separat zählen.
- Optional: wachsende Wartezeit statt harter Sperre.

### 5.3 Session-Dateien im gemeinsamen Temp-Ordner · Risiko: mittel (abhängig vom Hoster)

**Warum unsicher:** PHP speichert Sessions standardmäßig als Dateien in `session.save_path`, oft `/tmp`. Auf Shared Hosting ist dieser Ordner bei manchen Anbietern für mehrere Kunden auf demselben Server erreichbar. Außerdem kann dort ein fremder Aufräumprozess unsere Sessions früher löschen (unerwartete Logouts).

**Angriff:** Ein anderer Kunde auf demselben Server liest die Session-Dateien, findet eine gültige Session-ID mit `user_id` und setzt sie als Cookie. Er ist dann ohne Passwort als Admin eingeloggt.

**Lösung:** eigener Speicherort `data/sessions/`. Der Ordner liegt außerhalb des Web-Verzeichnisses und ist zusätzlich per `.htaccess` gesperrt. Alternativ Sessions in der SQLite-Datenbank.

### 5.4 Kein zweiter Faktor · Risiko: mittel

**Warum unsicher:** Ein einziges Passwort schützt alles, auch Kontaktanfragen mit personenbezogenen Daten (Name, E-Mail, Nachricht) und die Benutzerverwaltung.

**Angriff:** Das Passwort wird auf einer anderen Website wiederverwendet und dort geleakt (Credential Stuffing), per Phishing abgegriffen oder am Rechner mitgelesen. Der Angreifer loggt sich damit direkt ein.

**Lösung:**
- **TOTP-2FA** (Authenticator-App) zumindest für Admins, am besten für alle. Geht mit PHP-Bordmitteln ohne externe Dienste.
- Zwischenlösung: zusätzlicher Verzeichnisschutz (HTTP Basic Auth) auf `/admin/` über den Hoster, also ein zweites, gemeinsames Passwort vor dem Login.

### 5.5 Kein Abgleich mit geleakten Passwörtern · Risiko: niedrig–mittel

**Warum unsicher:** `Passwort123!` erfüllt die Mindestlänge, steht aber in jeder Angriffsliste.

**Lösung:** Beim Setzen gegen eine Liste häufiger Passwörter prüfen, oder gegen die „Have I Been Pwned“-API. Letztere ist anonym (k-Anonymität: es werden nur die ersten 5 Zeichen des SHA-1-Hashs übertragen). Zusätzlich eine **Maximallänge von 72 Bytes**: bcrypt ignoriert alles danach stillschweigend.

### 5.6 Keine erneute Passworteingabe für kritische Aktionen · Risiko: niedrig–mittel

**Warum unsicher:** Wer an einem kurz unbeaufsichtigten, eingeloggten Rechner sitzt oder eine Session übernommen hat, kann sofort Benutzer einladen, Rollen ändern oder andere Admins löschen.

**Lösung:** Vor Benutzerverwaltung und Einstellungen das Passwort erneut abfragen (gültig für ca. 10 Minuten).

### 5.7 Keine absolute Session-Obergrenze · Risiko: niedrig

**Warum unsicher:** Die Session endet nur nach 8 h *Inaktivität*. Wer regelmäßig klickt oder eine Admin-Seite offen lässt, die neu lädt, bleibt unbegrenzt eingeloggt. Auch das Aufrufen einer Event-Detailseite verlängert die Session (dort wird für die Entwurfs-Vorschau geprüft, ob jemand eingeloggt ist).

**Lösung:** Zusätzlich eine feste Obergrenze, z. B. 7 Tage seit dem Login, danach neu anmelden.

### 5.8 Keine Benachrichtigungen, kein Audit-Log · Risiko: niedrig

**Warum unsicher:** Wird ein Passwort geändert, ein Benutzer angelegt oder ein Event gelöscht, merkt das niemand. Ein Einbruch bleibt unentdeckt, und ein Versehen lässt sich nicht nachvollziehen.

**Lösung:**
- Mail an den Betroffenen bei Passwortänderung und an alle Admins bei neuen Benutzern oder Rollenänderungen.
- Einfaches Protokoll (wer, wann, was) im Admin.

### 5.9 Admin auf derselben Domain wie die Website · Risiko: niedrig

**Warum unsicher:** Eine Lücke auf der öffentlichen Seite (z. B. eingeschleuster Code) liefe im selben „Origin“ wie der Admin. Ein Script dort könnte im Namen eines eingeloggten Admins Anfragen stellen. Das Session-Cookie selbst ist durch `HttpOnly` geschützt.

**Abmilderung schon vorhanden:** Content-Security-Policy (nur eigene Scripts), konsequentes Escaping.

**Lösung (optional):** Admin auf eine eigene Subdomain (`admin.…`) mit eigenem Cookie.

### 5.10 Kleinigkeiten · Risiko: sehr niedrig

- **Setup-Token bleibt in der Config**, auch nach der Einrichtung. Er ist dann wirkungslos, sollte aber als Aufräumschritt geleert werden.
- **GET ändert Daten:** Das Öffnen einer Anfrage setzt den Status auf „In Bearbeitung“. Eine fremde Seite könnte das per eingebettetem Link auslösen.
- **Laufzeitunterschied bei „Passwort vergessen“:** Existiert das Konto, wird eine Mail verschickt, und das dauert messbar länger. Theoretisch lässt sich so herausfinden, welche Adressen ein Konto haben.
- **Tokens in der URL:** Einladungs- und Reset-Links landen im Browserverlauf. Das ist übliche Praxis und durch kurze Gültigkeit und Einmal-Nutzung abgemildert.
- **Keine Änderung der eigenen E-Mail-Adresse** möglich. Bei einem Wechsel muss ein Admin das Konto neu anlegen.

---

## 6. Empfohlene Reihenfolge

| Priorität | Maßnahme | Aufwand |
|---|---|---|
| 1 | 5.1 leere CSRF-Tokens ablehnen, Token nach Login erneuern | klein |
| 2 | 5.2 Sperre pro E-Mail + IP, Reset separat zählen | klein |
| 3 | 5.3 eigener Session-Speicherort | klein |
| 4 | 5.10 Setup-Token leeren (Doku), Status-Änderung nur per POST | klein |
| 5 | 5.4 Zwei-Faktor-Login (TOTP) – oder übergangsweise Verzeichnisschutz beim Hoster | mittel / klein |
| 6 | 5.5 Passwort-Blacklist + Maximallänge | klein |
| 7 | 5.6 Passwort erneut abfragen vor Benutzerverwaltung | klein |
| 8 | 5.7 absolute Session-Obergrenze | klein |
| 9 | 5.8 Benachrichtigungen + Audit-Log | mittel |
| 10 | 5.9 Admin-Subdomain | mittel (Hosting) |
