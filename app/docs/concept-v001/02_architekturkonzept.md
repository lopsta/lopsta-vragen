# 02 – Architekturkonzept

## 1. Architekturprinzipien

Die Architektur folgt sechs verbindlichen Leitlinien:

1. **Same-Origin-Architektur.** Frontend und PHP-API werden unter derselben Origin betrieben. Cross-Origin-Komplexität wird vermieden.
2. **Dateisystem statt Datenbank.** Sämtliche Fachdaten werden als JSON gespeichert. Konsistenz wird durch atomare Schreiboperationen, Sperrdateien und einen kleinen Transaktionsmechanismus abgesichert.
3. **Strikte Datendomänen.** Survey-Konfiguration, Zugangs-/Identitätsdaten und Antworten liegen in getrennten Verzeichnisbäumen.
4. **Privacy by Architecture.** Anonyme Response-Dateien sind technisch nicht mit Teilnehmerdaten verknüpft.
5. **Immutability after Publish.** Veröffentlichte Surveys sind read-only.
6. **Pure Core.** Survey-Logic, Validierung und Statistik werden als möglichst nebenwirkungsarme Services implementiert, damit sie unabhängig testbar bleiben.

## 2. Technologiestack

### 2.1 Frontend

- React
- Redux Toolkit als Redux-Implementierung
- React Router
- MUI Material
- Iconify / `@iconify/react`
- Vite
- IndexedDB für lokale anonyme Zwischenstände
- eine gekapselte Chart-Abstraktion; als konkrete Bibliothek kann Apache ECharts eingesetzt werden, ohne die Fachlogik daran zu binden

Die exakten Paketversionen werden bei Projektstart auf aktuelle stabile Versionen festgelegt und im Lockfile fixiert. Ein automatisches „floating latest“ ist für produktive Builds ausgeschlossen.

### 2.2 Backend

- PHP 8.x
- native PHP Sessions
- JSON-Dateispeicherung
- native Kryptographie (`random_bytes`, `hash_hmac`, `password_hash`, `password_verify`)
- Dateisperren mit `flock`
- optional Sodium für den verschlüsselten Commit-Journal
- kein Framework zwingend erforderlich; empfohlen ist ein kleiner eigener Front Controller mit klar getrennten Services statt eines schweren Full-Stack-Frameworks

### 2.3 Webserver

Bestehender Apache- oder Nginx-Webserver. Kein Docker.

Voraussetzungen:

- HTTPS zwingend;
- Rewrite/Fallback auf `index.html` für React Router;
- `/api` an PHP;
- persistente Daten außerhalb des Webroots;
- restriktive Dateirechte;
- kein Directory Listing;
- keine Auslieferung von JSON-Fachdaten.

## 3. Deployment-Topologie

```mermaid
flowchart LR
    B[Browser] -->|HTTPS| W[Webserver]
    W --> F[React/Vite Build]
    W --> A[PHP API]
    A --> S[Survey JSON]
    A --> X[Access JSON]
    A --> R[Response JSON]
    A --> O[Outbox Markdown]
    A --> P[Report JSON/MD/XML/HTML]
    A --> J[Runtime/Transaction Journal]
```

Frontend und API liegen unter derselben Origin, etwa:

```text
https://survey.example.org/
https://survey.example.org/api/
```

## 4. Verzeichnisstruktur im Repository

```text
survey-system/
├─ frontend/
│  ├─ src/
│  │  ├─ app/
│  │  ├─ routes/
│  │  ├─ features/
│  │  │  ├─ admin/
│  │  │  ├─ survey-builder/
│  │  │  ├─ participant/
│  │  │  ├─ results/
│  │  │  └─ reports/
│  │  ├─ components/
│  │  ├─ services/
│  │  ├─ methodology/
│  │  ├─ survey-engine/
│  │  ├─ statistics/
│  │  └─ theme/
│  └─ vite.config.js
├─ backend/
│  ├─ public/
│  │  └─ index.php
│  ├─ src/
│  │  ├─ Http/
│  │  ├─ Auth/
│  │  ├─ Survey/
│  │  ├─ Access/
│  │  ├─ Response/
│  │  ├─ Report/
│  │  ├─ Statistics/
│  │  ├─ Storage/
│  │  ├─ Security/
│  │  └─ Support/
│  └─ config/
├─ schemas/
├─ tests/
└─ docs/
```

## 5. Persistente Laufzeitdaten

Empfohlenes Verzeichnis außerhalb des Webroots:

```text
/var/lib/survey-system/
├─ surveys/
│  └─ <surveyId>/
│     ├─ survey.json
│     └─ survey.sha256
├─ access/
│  └─ <surveyId>/
│     ├─ participants/
│     │  └─ <participantId>.json
│     └─ entitlements/
│        └─ <tokenHmac>.json
├─ responses/
│  └─ <surveyId>/
│     └─ <responseId-or-participantId>.json
├─ outbox/
│  └─ <surveyId>/
│     ├─ invitations/
│     ├─ reminders/
│     └─ thanks/
├─ reports/
│  └─ <surveyId>/
├─ audit/
│  └─ <surveyId>/
├─ runtime/
│  ├─ locks/
│  ├─ rate-limit/
│  ├─ sessions/
│  └─ transactions/
└─ system/
   ├─ admin.json
   └─ secrets.php
```

Für anonyme Surveys wird kein surveybezogenes Audit-Log geführt. Systemweite Security-Logs dürfen keine Survey- oder Teilnehmerzuordnung enthalten.

## 6. Frontend-Architektur

### 6.1 Router

Öffentliche Routen:

```text
/s/:slug
/s/:slug/join
/s/:slug/questionnaire
/s/:slug/complete
/s/:slug/closed
```

Admin-Routen:

```text
/admin/login
/admin
/admin/surveys
/admin/surveys/new
/admin/surveys/:surveyId
/admin/surveys/:surveyId/preview
/admin/surveys/:surveyId/participants
/admin/surveys/:surveyId/results
/admin/surveys/:surveyId/reports
```

Der Einladungstoken wird nicht als Router-Parameter geführt, sondern im URL-Fragment:

```text
/s/:slug/join#t=<opaque-token>
```

### 6.2 Redux-Slices

Empfohlen:

- `adminAuthSlice`
- `surveyListSlice`
- `surveyEditorSlice`
- `participantAccessSlice`
- `questionnaireSlice`
- `resultsSlice`
- `reportSlice`
- `uiSlice`

API-Zugriffe können über RTK Query gekapselt werden.

Nicht in Redux persistiert werden sollen:

- Admin-Session-ID;
- Klartextpasswörter;
- Klartext-Einladungstoken über die Join-Phase hinaus;
- anonyme Antworten als dauerhafte Redux-Persistenz.

Anonyme Antworten werden in IndexedDB gehalten und nur zur Darstellung in den Redux-State gespiegelt.

### 6.3 Survey Engine

Die Survey Engine ist unabhängig von React. Kernfunktionen:

```text
getVisibleSections(survey, answers)
getVisibleQuestions(section, answers)
validateAnswer(question, value)
validateSection(section, answers)
computeProgress(survey, answers)
applyRandomization(survey, seed)
validateSurveyLogic(survey)
```

Keine Funktion darf Umfragedaten mittels `eval`, `new Function` oder dynamisch geladenem JavaScript ausführen.

## 7. Lokale Speicherung anonymer Antworten

### 7.1 IndexedDB

Store: `surveyDrafts`

Beispielstruktur:

```json
{
  "key": "survey-anon-2026:sha256(token)",
  "surveyId": "survey-anon-2026",
  "answers": {},
  "comments": {},
  "presentationSeed": "local-random-seed",
  "currentSectionId": "section-03",
  "updatedAtLocal": "2026-09-10T10:15:00+02:00"
}
```

Der Klartexttoken wird nicht in IndexedDB gespeichert.

### 7.2 Löschung

Nach bestätigtem finalem Commit löscht das Frontend den Draft. Zusätzlich wird beim Öffnen geprüft:

- Survey bereits abgeschlossen → Draft löschen;
- Survey abgelaufen → Draft nach Hinweis löschen oder zur lokalen Einsicht bis zu einer kurzen Grace Period behalten;
- Survey-ID unbekannt → nicht automatisch übertragen.

Eine „sichere Löschung“ im forensischen Sinn kann ein Browser nicht garantieren. Die Anwendung darf dies deshalb nicht behaupten.

## 8. Zugangsmodell

### 8.1 Token

Token:

```text
base64url(random_bytes(32))
```

Serverseitiger Lookup-Key:

```php
hash_hmac('sha256', $token, INVITATION_PEPPER)
```

Der HMAC-Wert wird als Dateiname des Entitlements verwendet. Der Klartexttoken wird nicht in der Access-Domäne persistiert.

### 8.2 Passwort

Generierung aus einem beschränkten Alphabet ohne verwechselbare Zeichen. Beispiel:

```text
K7HM-4QPF-N82R
```

Persistenz:

```php
password_hash($password, PASSWORD_DEFAULT)
```

### 8.3 Anonymes Entitlement

```json
{
  "schemaVersion": "1.0",
  "surveyId": "survey-anon-2026",
  "passwordHash": "...",
  "consumed": false
}
```

Nicht enthalten:

- participantId
- email
- name
- responseId
- startedAt
- consumedAt
- IP
- userAgent

### 8.4 Persönliches Entitlement

```json
{
  "schemaVersion": "1.0",
  "surveyId": "survey-personal-2026",
  "participantId": "p-001",
  "passwordHash": "...",
  "status": "not_started"
}
```

Hier sind Status und Teilnehmerbezug zulässig.

## 9. Teilnehmer-Authentifizierung

Ablauf:

1. Browser lädt öffentliche Join-Seite ohne Tokenübertragung an den Server.
2. React liest Token aus dem Fragment.
3. Teilnehmer gibt individuelles Passwort ein.
4. POST `/api/public/access/verify`.
5. PHP berechnet Token-HMAC und findet Entitlement.
6. `password_verify()` prüft das Passwort.
7. Ablaufdatum und Survey-Status werden geprüft.
8. Bei Erfolg wird eine kurzlebige Participant-Session über ein `HttpOnly`, `Secure`, `SameSite=Strict` Cookie erzeugt.
9. Der Token wird aus der URL entfernt (`history.replaceState`).
10. Bei anonymen Surveys enthält die Session nur den technischen Entitlement-Schlüssel und Survey-ID, keine Antwortdaten.

## 10. Admin-Authentifizierung

Ein Account in `system/admin.json`:

```json
{
  "username": "admin",
  "passwordHash": "...",
  "enabled": true
}
```

Vorgaben:

- native PHP-Session;
- `session.use_strict_mode=1`;
- Session-ID-Regeneration nach Login;
- Cookie `Secure`, `HttpOnly`, `SameSite=Strict`;
- keine persistente „remember me“-Funktion;
- CSRF-Token für zustandsändernde Admin-Requests;
- Inaktivitäts-Timeout;
- Login-Rate-Limit ohne dauerhafte IP-Protokollierung.

## 11. Schreibkonsistenz

### 11.1 Atomare Einzeldatei

Jede JSON-Schreiboperation:

1. Zielpfad normalisieren und gegen erlaubten Root prüfen.
2. Schema-validieren.
3. temporäre Datei im selben Dateisystem anlegen.
4. exklusives Lock setzen.
5. JSON mit `JSON_THROW_ON_ERROR` serialisieren.
6. vollständig schreiben.
7. flushen; soweit verfügbar `fsync`.
8. Datei schließen.
9. temporäre Datei atomar auf Zielnamen umbenennen.
10. Lock freigeben.

### 11.2 Finaler anonymer Commit

Das Finalisieren berührt zwei Domänen: Response-Datei und verbrauchtes Entitlement. Eine einfache Reihenfolge allein ist crash-anfällig. Deshalb wird ein kleiner Two-Phase-Commit verwendet.

Unter einem Survey-weiten Commit-Lock:

1. Entitlement erneut validieren und `consumed=false` sicherstellen.
2. Response-ID unabhängig und zufällig erzeugen.
3. verschlüsselten Transaktionsjournal-Eintrag anlegen, der ausschließlich für Recovery die temporäre Relation zwischen Entitlement und Response kennt;
4. Response-Datei atomar schreiben;
5. Entitlement auf `consumed=true` setzen;
6. Journal als abgeschlossen markieren und unmittelbar löschen;
7. Lock freigeben;
8. Erfolg an Client melden.

Der Journalinhalt wird mit einem serverseitigen Schlüssel verschlüsselt. Er wird niemals durch die Admin-API ausgeliefert. Nach regulärem Abschluss existiert keine persistente Relation zwischen Zugang und Antwort.

Crash Recovery:

- Journal `prepared`, Response fehlt → Journal verwerfen, Zugang bleibt frei;
- Response vorhanden, Zugang frei → Zugang konsumieren, Journal löschen;
- Zugang konsumiert, Response vorhanden → Journal löschen;
- Zugang konsumiert, Response fehlt → Incident-Status; kein stiller Reset.

Damit wird eine doppelte Antwort bei einem Prozessabbruch vermieden, ohne dauerhaft eine Identitäts-Response-Mappingdatei zu führen.

## 12. Veröffentlichungsintegrität

Beim Publish:

1. vollständige Fach- und Methodikvalidierung;
2. Canonical JSON erzeugen;
3. `state=published` setzen;
4. unveränderliche `publishedAt`-Angabe setzen;
5. `survey.json` atomar schreiben;
6. SHA-256-Digest in `survey.sha256` speichern;
7. spätere PUT/PATCH-Versuche mit `409 SURVEY_IMMUTABLE` ablehnen.

Das Backend prüft den Digest mindestens vor Auswertung und bei administrativem Öffnen veröffentlichter Surveys.

## 13. Report-Pipeline

```mermaid
flowchart LR
    R[Final Responses] --> S[Statistics Engine]
    S --> C[Canonical Report Model]
    C --> J[JSON Renderer]
    C --> M[Markdown Renderer]
    C --> X[XML Renderer]
    C --> H[HTML Renderer]
    C --> V[Chart View Models]
```

Das Canonical Report Model enthält ausschließlich berechnete Daten und Methodenmetadaten. Renderer dürfen die Berechnung nicht verändern.

## 14. Fehlerkonzept

API-Fehler besitzen:

```json
{
  "error": {
    "code": "SURVEY_EXPIRED",
    "message": "Die Umfrage ist beendet.",
    "requestId": "opaque-id"
  }
}
```

`requestId` ist zufällig und enthält keine Benutzerinformation.

Fehlercodes u. a.:

- `AUTH_REQUIRED`
- `AUTH_INVALID`
- `CSRF_INVALID`
- `SURVEY_NOT_FOUND`
- `SURVEY_IMMUTABLE`
- `SURVEY_NOT_OPEN`
- `SURVEY_EXPIRED`
- `ACCESS_INVALID`
- `ACCESS_CONSUMED`
- `ANSWER_INVALID`
- `SURVEY_LOGIC_INVALID`
- `SCHEMA_INVALID`
- `COMMIT_CONFLICT`
- `STORAGE_ERROR`

## 15. Sicherheitsheader

Mindestens:

```text
Strict-Transport-Security
Content-Security-Policy
X-Content-Type-Options: nosniff
Referrer-Policy: no-referrer
Permissions-Policy
Cache-Control: no-store
```

Framing wird über CSP `frame-ancestors 'none'` verhindert, soweit keine Einbettung fachlich erforderlich ist.

## 16. Eingabe- und Dateisicherheit

- keine benutzergesteuerten Pfade;
- IDs nur nach Allowlist-Regex;
- CSV-Größenlimit;
- JSON-Request-Größenlimit;
- keine ausführbaren Uploads;
- HTML-Escaping aller Teilnehmerdaten;
- Markdown nur über Sanitizer, kein ungeprüftes Raw-HTML;
- Content-Type nicht als alleinige Uploadprüfung verwenden;
- Uploads außerhalb Webroot oder ausschließlich kontrolliert verarbeitet;
- Least-Privilege-Dateirechte.

## 17. Performance

Bei weniger als 100 Teilnehmern ist eine Dateisystemsuche vertretbar. Dennoch werden Dateien kleinteilig gehalten:

- ein Participant pro Datei;
- ein Entitlement pro Datei;
- eine Response pro Datei.

Dadurch entstehen keine großen konkurrierenden Schreibvorgänge auf zentrale Arrays. Für Ergebnisberechnungen werden finale Antworten einmalig eingelesen und im Requestspeicher verarbeitet.

## 18. Backup und Restore

Backups müssen die Datendomänen getrennt behandeln:

- Surveys;
- Access/Identität;
- Responses;
- Outbox;
- Reports;
- Systemkonfiguration.

Bei anonymen Befragungen ist insbesondere zu verhindern, dass aus historischen Backups eine inzwischen gelöschte Verknüpfungsinformation rekonstruiert wird. Löschkonzept und Backup-Retention müssen deshalb zusammenpassen.

## 19. Abgrenzung des Anonymitätsversprechens

Die Architektur verhindert eine reguläre Anwendungszuordnung zwischen anonymer Response und Teilnehmer. Sie schützt auch gegen einen Administrator, der ausschließlich die Adminoberfläche und vorgesehene Exporte nutzt.

Ein privilegierter Serveradministrator mit vollständigem Echtzeitzugriff auf Dateisystem, Secrets, Prozessspeicher, Outbox und Netzwerkbetrieb kann technisch stärkere Korrelationsmöglichkeiten besitzen. Gegen einen solchen adversarialen Infrastrukturbetreiber wäre eine getrennte Trust-Domain oder ein kryptographisches Mix-/Blind-Signature-Verfahren erforderlich. Dies ist bewusst nicht Bestandteil der schlanken Zielarchitektur.
