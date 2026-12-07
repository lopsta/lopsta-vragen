# 07 – Pflichtenheft

## 1. Realisierungsvorgabe

Dieses Pflichtenheft konkretisiert das Lastenheft in eine implementierbare Zielarchitektur. Es ist verbindlich für Entwicklung und Abnahme.

## 2. Systemkomponenten

### 2.1 Frontend
React/Vite Single Page Application mit zwei fachlich getrennten Oberflächen:

- Teilnehmeroberfläche;
- Adminoberfläche.

### 2.2 Backend
PHP-REST-API mit zentralem Front Controller, Sessionverwaltung, Fachservices und Storage-Layer.

### 2.3 Persistenz
JSON-Dateien in getrennten Datenroots; Markdown-Outbox; Report-Artefakte; technischer Runtime-Bereich.

## 3. Umsetzung der Anforderungen

| Lasten-ID | Priorität | Technische Umsetzung |
| --- | --- | --- |
| L-001 | MUSS | SurveyRepository verwaltet beliebig viele Survey-Verzeichnisse; Admin-UI bietet Liste, Neu, Öffnen, Duplizieren. |
| L-002 | MUSS | AdminAuthService mit genau einem Account in system/admin.json; keine Registrierungsroute. |
| L-003 | MUSS | Vite-React-Frontend mit Redux Toolkit, React Router, MUI Material und Iconify. |
| L-004 | MUSS | PHP-API mit Front Controller; keine DB-Treiber oder ORM erforderlich. |
| L-005 | MUSS | JsonStore als einzige Persistenzschnittstelle; JSON Schema-Validierung vor Write. |
| L-006 | MUSS | Getrennte Roots surveys/access/responses mit separaten Services und PathGuard. |
| L-007 | MUSS | Survey.state Enum draft\|published; Laufzeitstatus nur berechnet. |
| L-008 | MUSS | MutationService prüft state; published führt zu HTTP 409; DuplicateService erzeugt neuen Draft. |
| L-009 | MUSS | startAt/expiresAt als ISO-8601 mit Zeitzone; serverseitige Runtime-Prüfung bei Verify und Commit. |
| L-010 | MUSS | survey.mode Enum anonymous\|personal; getrennte Servicepfade. |
| L-011 | MUSS | AnonymousResponse Schema verbietet participantId/token/tokenHash; Entitlement verbietet responseId. |
| L-012 | MUSS | IndexedDbDraftStore; Anonymous Draft API existiert nicht. |
| L-013 | MUSS | AdminStatsEndpoint liefert invited/completed/responseRate als Aggregate. |
| L-014 | MUSS | Anonymous Participant API enthält keine started/completed-Felder; UI rendert keine Statusspalte. |
| L-015 | MUSS | Entitlement.consumed bzw. personal status; FinalCommit prüft und sperrt atomar. |
| L-016 | MUSS | InvitationService erzeugt 256-Bit-Token und 12-stelliges Passwort aus sicherem Alphabet. |
| L-017 | MUSS | Token-Link bleibt identisch; Anonymous lädt IndexedDB, Personal lädt serverseitigen Draft. |
| L-018 | MUSS | FinalResponse immutable; Write-once; Entitlement wird beim Commit verbraucht. |
| L-019 | MUSS | Verify liefert ACCESS_CONSUMED; Participant UI zeigt Abschlussmeldung ohne Antworten. |
| L-020 | MUSS | Participant schema enthält required identity fields und surveydefinierte customFields. |
| L-021 | MUSS | Admin Participant Form + CSV Importer mit Preview, Mapping und Validierung. |
| L-022 | MUSS | OutboxRenderer erzeugt YAML-Frontmatter plus Markdown-Body. |
| L-023 | MUSS | Anonymous ReminderService akzeptiert nur scope=all; Statusfilter wird serverseitig abgelehnt. |
| L-024 | MUSS | survey.texts enthält die definierten Textslots; TemplateRenderer unterstützt Variablen. |
| L-025 | MUSS | QuestionRenderer Registry und JSON-Schema für alle sieben Fragetypen. |
| L-026 | MUSS | comment-Konfiguration als Zusatzobjekt; StatisticsEngine ignoriert comments. |
| L-027 | MUSS | Declarative Logic AST; kein eval; Validator mit Referenz- und Zyklusprüfung. |
| L-028 | MUSS | survey.sections[] mit order und questionIds. |
| L-029 | MUSS | MethodologyValidator mit item/questionnaire/analysis rules und severity. |
| L-030 | MUSS | question.measurementLevel Enum nominal\|ordinal\|interval_like\|metric. |
| L-031 | MUSS | survey.scales[] mit item references und Scoring. |
| L-032 | MUSS | Scale item.reverse und score.minimumAnsweredRatio. |
| L-033 | MUSS | survey.analysis als expliziter Analyseplan. |
| L-034 | MUSS | StatisticsEngine DescriptiveModule. |
| L-035 | MUSS | Wilson CI für Proportionen; t-basiertes CI für geeignete Mittelwerte. |
| L-036 | MUSS | CrossTableService und CorrelationService mit expliziten Plans. |
| L-037 | SOLL | ComparisonService nur für konfigurierte Gruppierungsfragen; keine Participant-Metadaten als Default. |
| L-038 | MUSS | ScaleAnalysisService berechnet Cronbach Alpha. |
| L-039 | MUSS | survey.methodology.population und sampling. |
| L-040 | MUSS | ReportBuilder erzeugt ein Canonical Report Model vor jedem Renderer. |
| L-041 | MUSS | Renderer-Interface mit JsonRenderer, MarkdownRenderer, XmlRenderer, HtmlRenderer. |
| L-042 | MUSS | ChartViewModelFactory erzeugt standardisierte Datenmodelle für Chartadapter. |
| L-043 | MUSS | Keine Interpretationsengine; Renderer geben nur Werte, Beschriftungen und Methodennotizen aus. |
| L-044 | MUSS | Admin Router und Navigation mit vier Hauptbereichen. |
| L-045 | MUSS | Preview namespace/storage getrennt; Testresponses nur im Memory/Test-Root. |
| L-046 | MUSS | privacy-Objekt mit controller, purpose, legalBasis, notice. |
| L-047 | MUSS | retention-Objekt mit getrennten Fristen; RetentionService. |
| L-048 | MUSS | AnonymousResponse DTO kennt keine Netzwerk-/Browsermetadaten; Middleware protokolliert sie nicht. |
| L-049 | MUSS | AuditService ist für anonymous survey scope deaktiviert. |
| L-050 | MUSS | Personal AuditService loggt Eventtypen ohne answer payload. |
| L-051 | MUSS | AtomicJsonWriter mit temp file, lock, flush/fsync, rename. |
| L-052 | MUSS | AnonymousCommitService mit Survey-lock und verschlüsseltem Two-Phase-Journal. |
| L-053 | MUSS | PHP Session strict mode, Secure/HttpOnly/SameSite=Strict, CSRF middleware. |
| L-054 | MUSS | DATA_ROOT außerhalb Webroot; Start-up self-check bricht bei öffentlich liegendem Data Root ab, soweit prüfbar. |
| L-055 | MUSS | Token aus random_bytes(32), base64url; persistiert wird nur HMAC-SHA256-Verifier. |
| L-056 | MUSS | Passwort via CSPRNG, Persistenz via password_hash(PASSWORD_DEFAULT). |
| L-057 | MUSS | PublishService schreibt survey.sha256; ReadService verifiziert Digest. |
| L-058 | SOLL | MUI a11y patterns, keyboard tests, axe-basierte E2E-Prüfung empfohlen. |
| L-059 | MUSS | ProductionConfig.requireHttps=true; Reverse-Proxy-Header nur aus Trusted Proxy berücksichtigen. |
| L-060 | MUSS | Build erzeugt statisches Frontend und PHP-Backend; Deployment-Anleitungen für Apache/Nginx ohne Container. |

## 4. Fachobjekte

### 4.1 Survey

Pflichtfelder:

```text
schemaVersion
id
slug
state
mode
title
description
startAt
expiresAt
privacy
retention
methodology
sections
questions
logic
scales
analysis
participantFields
texts
```

### 4.2 Participant

Persönliche Stammdaten. Bei anonymen Surveys darf dieses Objekt keine technische Information enthalten, die auf das Entitlement oder eine Response verweist.

### 4.3 Entitlement

Technische Teilnahmeberechtigung. Bei anonymen Surveys ohne `participantId`.

### 4.4 Response

Anonym: zufällige Response-ID, Survey-ID, Antworten, Kommentare, technische Schema-Version. Keine Zeit-/Identitätsmetadaten.

Persönlich: `participantId`, Status `draft|final`, Antworten und zulässige Fortschrittsmetadaten.

### 4.5 Canonical Report

Neutraler Datenlayer für sämtliche Renderer und Grafiken.

## 5. Publish-Verfahren

Der Server akzeptiert Publish nur, wenn:

- Survey `draft`;
- JSON-Schema gültig;
- Logik gültig;
- harte Methodikfehler = 0;
- Datenschutzpflichtfelder vollständig;
- Beginn < Ablauf;
- Survey-Modus bestimmt;
- Teilnehmerfelddefinitionen gültig.

Nach Publish:

- State = `published`;
- `publishedAt` gesetzt;
- JSON atomar geschrieben;
- Digest geschrieben;
- Mutationsrouten liefern 409.

## 6. Anonymous-Flow

### 6.1 Join

1. Frontend liest Tokenfragment.
2. Passwortabfrage.
3. Verify-POST.
4. Server erzeugt Participant-Session.
5. Token aus URL entfernen.
6. lokalen Draft anhand `surveyId + clientHash(token)` suchen.
7. Survey darstellen.

### 6.2 Save

Nur IndexedDB. Kein Save-Request.

### 6.3 Final Submit

1. Client validiert sichtbar.
2. Server validiert vollständig erneut.
3. Commit-Lock.
4. Entitlement nicht verbraucht?
5. Response zufällig ID.
6. Recovery-Journal.
7. Response write.
8. Entitlement consume.
9. Journal löschen.
10. Client löscht IndexedDB-Draft.

## 7. Personal-Flow

### 7.1 Join
Wie anonym, aber Entitlement enthält `participantId`.

### 7.2 Save
Autosave oder explizites Save schreibt Response-Datei des Teilnehmers als `draft`.

### 7.3 Resume
Server liefert vorhandenen Draft nach erfolgreicher erneuter Zugangskontrolle.

### 7.4 Final
Response wird atomar auf `final` gesetzt, Status im Entitlement auf `completed`.

## 8. Randomisierung

Randomisierung ist nur dort zulässig, wo die Methodikkonfiguration sie erlaubt.

Anonyme Survey:
- Seed lokal generieren und in IndexedDB speichern.

Persönliche Survey:
- Seed kann im Response-Draft gespeichert werden.

Dadurch bleibt die Reihenfolge bei Wiederaufnahme stabil.

## 9. Survey-Logic-Auswertung

Die Engine verarbeitet ausschließlich deklarative Bedingungen. Jede Bedingung wird typisiert validiert. Zyklen führen zu Publish-Fehler.

## 10. Statistik

Die StatisticsEngine arbeitet ausschließlich auf finalen Responses. Sie liest keine Teilnehmerdateien, soweit nicht eine ausdrücklich zulässige persönliche Auswertung dies erfordert. Für die in diesem Projekt vorgesehene Standardanalyse werden Teilnehmerstammdaten nicht als Gruppierungsmerkmale herangezogen.

## 11. Reporting

Jeder Report speichert:

- Report-ID;
- Survey-ID;
- Generierungszeitpunkt;
- Survey-Digest;
- Zahl finaler Responses;
- angewandten Analyseplan;
- Ergebnisse;
- Methodennotizen.

Dadurch ist nachvollziehbar, auf welcher Survey-Konfiguration der Report beruht.

## 12. UI-Abnahmekriterien

Teilnehmerseite:

- mobil nutzbar;
- Fortschrittsanzeige;
- Abschnittswechsel;
- Antworten klar markiert;
- Pflichtfehler verständlich;
- finale Bestätigung;
- Ablaufhinweis;
- Wiederaufnahmehinweis;
- anonyme Datenschutzinformation.

Admin:

- vier Hauptbereiche;
- Draft/Published klar sichtbar;
- Publish-Warnung;
- anonyme Statusrestriktion technisch erzwungen;
- Methodikfehler/-warnungen sichtbar;
- Reportexport erreichbar.

## 13. Storage-Abnahmekriterien

- jeder Write über AtomicJsonWriter;
- kein direkter `file_put_contents` aus Fachservices;
- PathGuard vor jeder Pfadbildung;
- Locktimeout definiert;
- kaputte JSON-Datei führt zu Fehler, nicht zu stiller Neuerstellung;
- Response-Datei final ist write-once;
- Published Survey write-once;
- Datenroot nicht im statischen Webroot.

## 14. Sicherheitsabnahme

- HTTPS;
- Secure/HttpOnly/SameSite Cookies;
- CSRF;
- Session fixation verhindert;
- kein Token in Querystring;
- kein Klartextpasswort in Access-Dateien;
- kein Klartexttoken in Access-Dateien;
- keine Antwortwerte im Log;
- keine anonymen Statuslisten im Admin;
- keine IP/User-Agent-Felder in anonymen Responses.

## 15. Abnahmekriterien je Muss-Anforderung

Jede Muss-Anforderung gilt erst dann als erfüllt, wenn:

1. Implementierung vorhanden;
2. automatisierter Test vorhanden, soweit technisch automatisierbar;
3. mindestens ein E2E-Nachweis für kritische Flows vorhanden;
4. Dokumentation aktualisiert;
5. keine entgegenstehende Datenschutz- oder Methodikregel verletzt wird.

## 16. Nichtfunktionale Zielwerte

- typische Admin-API-Antwort bei <100 Responses: unter 1 Sekunde auf üblichem Webserver;
- Final-Submit idempotent gegen Doppelklick/Konkurrenz;
- keine Datenverluste bei simuliertem Abbruch vor/zwischen Commit-Schritten;
- Survey-UI ab 320 CSS-Pixel Breite bedienbar;
- aktuelle Chromium-/Firefox-/Safari-Versionen als Zielbrowser;
- keine Abhängigkeit von externen CDN-Ressourcen im produktiven Betrieb.

## 17. Erweiterungspunkte

Zulässige spätere Erweiterungen ohne Kernumbau:

- weitere Fragetypen;
- weitere Reportrenderer;
- zusätzliche statistische Module;
- SMTP-Adapter;
- weitere Importformate;
- PDF-Renderer;
- externe Authentifizierung für Admin.

Nicht vorwegnehmen: Mehrbenutzer-Rollenmodell oder Datenbank, solange dafür kein Bedarf besteht.
