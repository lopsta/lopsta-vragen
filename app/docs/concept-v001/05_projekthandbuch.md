# 05 – Projekthandbuch

## 1. Zweck des Handbuchs

Dieses Handbuch beschreibt die verbindliche Projektorganisation, den technischen Aufbau, Entwicklungsregeln, Deployment, Betrieb, Datensicherung, Wartung und die Abnahme des Survey-Systems. Es ist zusammen mit Lastenheft, Pflichtenheft, Testkonzept und den JSON-Schemata maßgeblich.

## 2. Projektstruktur

```text
survey-system/
├─ frontend/
├─ backend/
├─ schemas/
├─ tests/
├─ docs/
├─ scripts/
└─ README.md
```

Laufzeitdaten gehören nicht in das Repository.

## 3. Entwicklungsgrundsätze

1. Kein produktiver Code greift direkt auf beliebige JSON-Pfade zu. Dateizugriffe laufen ausschließlich über Storage-Services.
2. Kein Frontend-Code entscheidet über Berechtigungen oder Unveränderlichkeit.
3. Survey-Logic wird deklarativ ausgewertet.
4. Methodik- und Statistikfunktionen sind unabhängig von React.
5. Jeder Publish-Vorgang erfolgt ausschließlich serverseitig.
6. Anonyme und persönliche Survey-Flows werden in Tests getrennt behandelt.
7. Testdaten verwenden ausschließlich synthetische Personen.
8. Keine Secrets im Repository.
9. Produktionsdaten dürfen niemals in Unit-/E2E-Testfixtures übernommen werden.
10. Alle sicherheitsrelevanten Fehler verhalten sich fail-closed.

## 4. Frontend

### 4.1 Grundaufbau

Empfohlene Module:

```text
frontend/src/
├─ app/
│  ├─ store.js
│  ├─ router.jsx
│  └─ providers.jsx
├─ features/
│  ├─ admin-auth/
│  ├─ survey-builder/
│  ├─ participants/
│  ├─ participant-survey/
│  ├─ results/
│  └─ reports/
├─ survey-engine/
├─ methodology/
├─ statistics-view/
├─ services/
├─ components/
└─ theme/
```

### 4.2 Redux

Redux Toolkit ist die bevorzugte Implementierung. Globale Zustände werden auf tatsächlich geteilte Applikationszustände beschränkt. Lokaler Formularzustand bleibt in den jeweiligen Komponenten oder Form-Layern, solange keine übergreifende Synchronisation erforderlich ist.

RTK Query kann für die PHP-API verwendet werden.

### 4.3 MUI Material

MUI bildet das UI-Grundsystem. Verbindlich:

- Theme als zentrale Quelle für Typografie, Spacing und Breakpoints;
- keine verstreuten Magic Numbers;
- responsive Survey-Komponenten;
- konsistente Fehler-, Warn- und Infozustände;
- `Dialog`/Bestätigungsmechanismus für Publish und endgültiges Absenden;
- semantisch korrekte Formcontrols.

### 4.4 Iconify

Icons werden ausschließlich ergänzend verwendet. Ein Icon ersetzt keine notwendige Textbeschriftung bei sicherheits- oder methodikrelevanten Aktionen.

### 4.5 Barrierefreiheit

Ziel: WCAG 2.2 AA.

Zu testen:

- vollständige Tastaturbedienung;
- sichtbarer Fokus;
- verständliche Labels;
- `fieldset`/`legend` für Antwortgruppen;
- Screenreader-taugliche Fehlermeldungen;
- ausreichende Kontraste;
- Matrixfragen in mobiler Alternative;
- keine Information ausschließlich über Farbe.

## 5. Backend

### 5.1 Schichten

```text
Http/
  Controller, Request, Response
Auth/
  AdminSession, ParticipantSession
Survey/
  SurveyService, PublishService, SurveyValidator
Access/
  ParticipantService, EntitlementService, InvitationService
Response/
  DraftService, FinalResponseService, AnonymousCommitService
Report/
  ReportService, Renderer
Statistics/
  Descriptive, Correlation, ScaleAnalysis
Storage/
  JsonStore, AtomicWriter, LockManager, PathGuard
Security/
  Csrf, RateLimit, HmacToken, PasswordGenerator
```

### 5.2 Front Controller

Alle API-Zugriffe laufen über einen zentralen Einstiegspunkt. Routing darf einfach gehalten werden. Die API liefert ausschließlich JSON, mit Ausnahme expliziter Report-Downloads.

### 5.3 Konfiguration

Produktive Konfiguration liegt außerhalb des Webroots beziehungsweise außerhalb des Repositories:

```php
return [
    'data_root' => '/var/lib/survey-system',
    'base_url' => 'https://survey.example.org',
    'invitation_pepper' => '...',
    'transaction_key' => '...',
    'session' => [...],
];
```

Secrets werden nicht in JSON-Konfigurationsdateien gespeichert, die über das Admin-Frontend erreichbar sind.

## 6. Datenschema-Management

Jede Fachdatei enthält `schemaVersion`. Das ist eine technische Formatversion.

Migrationen:

- sind explizite Skripte;
- erzeugen vor Änderung ein Backup;
- verändern veröffentlichte Survey-Inhalte fachlich nicht;
- dokumentieren alte und neue Schema-Version;
- werden zuerst gegen Testfixtures ausgeführt.

Eine Migration ist keine fachliche Survey-Versionierung.

## 7. Entwicklungsworkflow

Empfohlene Branches:

```text
main
develop
feature/*
fix/*
```

Alternativ kann bei Einzelentwicklung direkt mit kurzen Feature-Branches gearbeitet werden.

Vor Merge:

- Lint;
- Unit Tests;
- PHP Tests;
- Schema-Validierung;
- E2E-Smoketest für anonym und persönlich;
- keine Secrets;
- keine produktiven Daten.

## 8. Build

### 8.1 Frontend

Typischer Ablauf:

```powershell
cd .\frontend
npm install
npm run lint
npm run test
npm run build
```

Der Vite-Devserver ist kein Produktionsserver.

### 8.2 Backend

PHP-Abhängigkeiten sollen minimal bleiben. Falls Composer verwendet wird:

```powershell
cd .\backend
composer install --no-dev --classmap-authoritative
```

Ein Framework ist nicht erforderlich. Für JSON-Schema-Validierung kann eine gepflegte Composer-Bibliothek eingesetzt werden; die gewählte Bibliothek ist im technischen Entscheidungsprotokoll festzuhalten.

## 9. Deployment

### 9.1 Zielstruktur

Beispiel:

```text
/var/www/survey/
├─ public/
│  ├─ index.html
│  ├─ assets/
│  └─ api/
└─ backend/

/var/lib/survey-system/
├─ surveys/
├─ access/
├─ responses/
├─ outbox/
├─ reports/
├─ audit/
├─ runtime/
└─ system/
```

Der Webserverprozess benötigt Schreibrechte nur in den erforderlichen Datenpfaden. Kein Datenverzeichnis darf als statischer Webpfad konfiguriert sein.

### 9.2 Apache

Erforderlich:

- HTTPS VirtualHost;
- React-Router-Fallback;
- PHP-Ausführung ausschließlich im API-Pfad;
- Verbot des Zugriffs auf Datenpfade;
- Security Header.

### 9.3 Nginx

Erforderlich:

- `try_files` für Frontend-Routing;
- `/api/` an PHP-FPM;
- Datenpfade nicht als `root`/`alias`;
- Security Header.

## 10. Initiale Inbetriebnahme

1. Datenroot anlegen.
2. Dateirechte setzen.
3. Server-Secrets erzeugen.
4. Adminaccount mittels Setup-CLI oder einmaligem Setup-Skript erzeugen.
5. HTTPS prüfen.
6. Session-Cookies prüfen.
7. Testsurvey importieren.
8. Anonymous-E2E-Test durchführen.
9. Personal-E2E-Test durchführen.
10. Backup und Restore testen.
11. Erst danach produktive Survey erstellen.

## 11. Adminaccount

Es gibt kein öffentliches Registrierungsformular.

Adminanlage erfolgt lokal am Server, etwa über:

```text
php bin/admin-create.php
```

Das Skript fragt Benutzername und Passwort interaktiv ab und speichert ausschließlich den Hash.

Passwortwechsel erfolgt ebenfalls serverseitig oder über eine gesicherte Admin-Funktion mit erneuter Authentifizierung.

## 12. Survey-Erstellung

Verbindlicher Arbeitsablauf:

1. Draft anlegen.
2. Stammdaten und Zeitraum festlegen.
3. Survey-Art festlegen.
4. Datenschutzparameter erfassen.
5. Abschnitte und Fragen anlegen.
6. Survey-Logic definieren.
7. Konstrukte/Skalen definieren.
8. Analyseplan konfigurieren.
9. Texte erfassen.
10. Teilnehmerfelder definieren.
11. Methodikprüfung ausführen.
12. Preview/Testlauf durchführen.
13. Teilnehmer importieren/anlegen.
14. Publish bestätigen.
15. Einladungs-Outbox erzeugen.
16. Einladungen extern versenden.
17. Durchführung beobachten.
18. Survey läuft automatisch ab.
19. Report erzeugen.
20. Retention überwachen.

## 13. Publish

Publish ist irreversibel für das konkrete Survey-Objekt.

Der Dialog zeigt:

- Survey-ID;
- Titel;
- Modus anonym/persönlich;
- Beginn;
- Ende;
- Teilnehmerzahl;
- offene Methodikwarnungen;
- Datenschutzcheck;
- Hinweis „Nach Veröffentlichung nicht mehr editierbar“.

Der Administrator muss ausdrücklich bestätigen.

## 14. Outbox-Workflow

### 14.1 Einladung

Dateipfad:

```text
outbox/<surveyId>/invitations/<participantId>.md
```

YAML enthält technische Versandmetadaten. Der Markdown-Body enthält die fertige Nachricht.

### 14.2 Reminder anonym

Alle Teilnehmer erhalten eine Reminder-Datei. Keine Selektion nach Abschluss.

### 14.3 Reminder persönlich

Selektion nach:

- `not_started`;
- `started`;
- alle nicht `completed`.

### 14.4 Danksagung

Nur persönliche Survey: Nach Abschluss kann eine individuelle Danksagungsdatei erzeugt werden.

## 15. Betrieb einer anonymen Survey

Das Dashboard darf anzeigen:

```text
Eingeladen: 60
Final abgeschlossen: 41
Rücklauf: 68,3 %
```

Es darf nicht anzeigen:

```text
Max Mustermann – abgeschlossen
Erika Beispiel – noch offen
```

Auch CSV-/JSON-Exporte aus dem Adminbereich dürfen eine solche Liste nicht erzeugen.

## 16. Betrieb einer persönlichen Survey

Zulässig:

```text
Name | E-Mail | Status
Mustermann | ... | completed
Beispiel | ... | started
```

Der Admin kann gezielt Reminder erzeugen.

## 17. Datensicherung

### 17.1 Umfang

Sichern:

- Survey-Daten;
- Access-Daten;
- Responses;
- Outbox solange erforderlich;
- Reports;
- Systemkonfiguration getrennt und verschlüsselt.

### 17.2 Häufigkeit

Bei laufenden Surveys mindestens täglich. Bei besonders wichtigen Surveys zusätzlich kurz vor Publish und unmittelbar nach Ablauf.

### 17.3 Restore-Test

Mindestens vor produktiver Erstnutzung und nach Änderungen am Storage-Layer.

## 18. Retention und Löschlauf

Ein Wartungsbefehl soll vorgesehen werden:

```text
php bin/retention-run.php --dry-run
php bin/retention-run.php
```

`--dry-run` listet ausschließlich fällige Aktionen.

Für Server mit Cron:

```text
einmal täglich retention-run
```

Ohne Cron zeigt das Dashboard überfällige Löschaktionen an.

## 19. Monitoring

Keine personenbezogene Telemetrie.

Zulässige technische Kennzahlen:

- freier Speicher;
- Anzahl Storagefehler;
- Integritätsfehler;
- letzte erfolgreiche Sicherung;
- fällige Löschläufe;
- PHP-/App-Version.

Keine Antwortinhalte und keine Teilnehmerpfade in externes Monitoring übertragen.

## 20. Incident-Verfahren

Bei Storage-/Commitfehler:

1. keine automatische Wiederholung mit potenzieller Doppelabgabe;
2. Transaction-Journal prüfen;
3. Survey ggf. temporär für Final-Submit sperren;
4. Recovery-Regel anwenden;
5. Integrität der Response-Anzahl prüfen;
6. bei anonymem Survey keine manuelle Zuordnung zu Teilnehmern versuchen.

## 21. Änderungsmanagement

Änderungen am technischen System werden versioniert. Änderungen an einem veröffentlichten Survey sind verboten.

Neue Fragearten oder Statistikverfahren erfordern:

- Schemaerweiterung;
- Validator;
- Survey Engine;
- UI;
- Report Model;
- Tests;
- Dokumentation.

## 22. Definition of Done

Eine Funktion ist abgeschlossen, wenn:

- fachliche Anforderung umgesetzt;
- serverseitig validiert;
- Fehlerfälle definiert;
- Unit-Test vorhanden;
- Integrations-/E2E-Test soweit erforderlich;
- Datenschutzwirkung geprüft;
- Dokumentation aktualisiert;
- keine Regression im anonymen Flow.

## 23. Abnahme

Abnahme erfolgt gegen `06_lastenheft.md`, `07_pflichtenheft.md`, `08_testkonzept.md` und `10_anforderungsmatrix.md`.

Kritische Abnahmekriterien:

- keine Zuordnung anonymer Responses im Admin;
- keine serverseitigen anonymen Draftantworten;
- Double-Submit verhindert;
- Publish-Immutable;
- Auswertung reproduzierbar;
- Outbox korrekt;
- Ablaufdatum serverseitig erzwungen;
- Datenschutzfelder und Retention vorhanden.

## 24. Technische Referenzen

- OWASP Session Management Cheat Sheet.
- OWASP Input Validation Cheat Sheet.
- OWASP File Upload Cheat Sheet.
- PHP Manual zu `password_hash`, `random_bytes`, `flock`.
- DSGVO Art. 5 und 25.
