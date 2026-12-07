# 09 – API-Spezifikation

## 1. Allgemeine Regeln

Basis:

```text
/api
```

Content-Type:

```text
application/json; charset=utf-8
```

Same-Origin only. Zustandsändernde Admin-Requests benötigen gültige Admin-Session und CSRF-Token. Teilnehmerzugriffe verwenden eine kurzlebige Participant-Session.

Alle Zeitwerte werden als ISO-8601 mit Offset gespeichert und verarbeitet.

## 2. Fehlerformat

```json
{
  "error": {
    "code": "SURVEY_EXPIRED",
    "message": "Die Umfrage ist beendet.",
    "requestId": "req_Vx9..."
  }
}
```

Fehlertexte enthalten keine sensitiven Details.

## 3. Admin Auth

### POST `/api/admin/login`

Request:

```json
{
  "username": "admin",
  "password": "..."
}
```

Response `200`:

```json
{
  "authenticated": true,
  "csrfToken": "..."
}
```

### POST `/api/admin/logout`

Beendet Session und löscht Sessioncookie.

### GET `/api/admin/session`

Liefert nur Authstatus und ggf. CSRF-Token.

## 4. Surveys

### GET `/api/admin/surveys`

Liste aller Surveys mit:

- id
- title
- state
- mode
- startAt
- expiresAt
- abgeleitetem runtimeStatus

### POST `/api/admin/surveys`

Legt Draft an.

### GET `/api/admin/surveys/{surveyId}`

Liest vollständigen Survey.

### PUT `/api/admin/surveys/{surveyId}`

Nur `draft`. Vollständiger Replace nach Schema-/Fachvalidierung.

### POST `/api/admin/surveys/{surveyId}/validate`

Liefert:

```json
{
  "errors": [],
  "warnings": [],
  "info": []
}
```

### POST `/api/admin/surveys/{surveyId}/publish`

Versiegelt Draft.

### POST `/api/admin/surveys/{surveyId}/duplicate`

Erzeugt neuen Draft mit neuer ID/Slug.

## 5. Preview

### POST `/api/admin/surveys/{surveyId}/preview/session`

Erzeugt isolierte Preview-Session.

### POST `/api/admin/surveys/{surveyId}/preview/reset`

Verwirft Testantworten.

Preview-Daten dürfen niemals unter produktivem `responses/` gespeichert werden.

## 6. Participants

### GET `/api/admin/surveys/{surveyId}/participants`

Persönlich: Teilnehmer einschließlich Status.

Anonym: Teilnehmerstammdaten ausschließlich zu Verwaltungs-/Einladungszwecken, ohne Teilnahmezustand.

### POST `/api/admin/surveys/{surveyId}/participants`

Manuelle Anlage.

### POST `/api/admin/surveys/{surveyId}/participants/import`

CSV-Upload oder bereits clientseitig gelesene tabellarische Daten; serverseitige Validierung zwingend.

### POST `/api/admin/surveys/{surveyId}/participants/import/validate`

Preview ohne Persistenz.

## 7. Outbox

### POST `/api/admin/surveys/{surveyId}/outbox/invitations`

Erzeugt individuelle Markdown-Einladungen.

### POST `/api/admin/surveys/{surveyId}/outbox/reminders`

Persönlich:

```json
{"scope":"not_started|started|not_completed|all"}
```

Anonym zulässig ausschließlich:

```json
{"scope":"all"}
```

Andere Scopes führen zu `400 ANONYMOUS_STATUS_FILTER_FORBIDDEN`.

### POST `/api/admin/surveys/{surveyId}/outbox/thanks`

Nur persönliche Umfragen.

### GET `/api/admin/surveys/{surveyId}/outbox`

Listet erzeugte Dateien und Metadaten, nicht deren serverinterne Secrets außerhalb des Dateiinhalts.

## 8. Public Survey

### GET `/api/public/surveys/{slug}`

Liefert nur veröffentlichte öffentliche Survey-Metadaten und die zur Darstellung benötigte Konfiguration. Keine Analyse- oder Adminmetadaten, die nicht erforderlich sind.

Wenn `scheduled`, kann eine Startinformation zurückgegeben werden. Wenn `expired`, wird kein Questionnaire-Start zugelassen.

## 9. Access Verify

### POST `/api/public/access/verify`

Request:

```json
{
  "surveySlug": "mitglieder-2026",
  "token": "<from-fragment>",
  "password": "K7HM-4QPF-N82R"
}
```

Response:

```json
{
  "ok": true,
  "mode": "anonymous",
  "runtimeStatus": "open"
}
```

Bei ungültigem Token oder Passwort identische Fehlermeldung `ACCESS_INVALID`.

Bei verbrauchtem anonymem Zugang:

```text
ACCESS_CONSUMED
```

Danach zeigt die UI lediglich die Abschlussmeldung.

## 10. Personal Draft API

Nur persönliche Survey.

### GET `/api/public/response/draft`

Lädt zugeordneten Draft.

### PUT `/api/public/response/draft`

Validiert und speichert Zwischenstand.

Bei anonymer Survey existieren diese Operationen fachlich nicht; der Server antwortet `404` oder `405`.

## 11. Final Submit

### POST `/api/public/response/final`

Request enthält nur Antworten/Kommentare. Participant-/Entitlement-Information wird aus der Session bestimmt.

Anonym:

```json
{
  "answers": {
    "q01": "yes",
    "q02": ["a","c"]
  },
  "comments": {
    "q02": "..."
  }
}
```

Serverseitig:

- Laufzeit prüfen;
- Survey-Digest prüfen;
- vollständige Antwortvalidierung;
- Survey-Logic prüfen;
- Pflichtfragen prüfen;
- entitlement lock/consume;
- finalen Response speichern.

Response:

```json
{
  "completed": true
}
```

Eine `responseId` muss dem anonymen Teilnehmer nicht zurückgegeben werden.

## 12. Admin Status

### GET `/api/admin/surveys/{surveyId}/progress`

Anonym:

```json
{
  "invited": 60,
  "completed": 41,
  "responseRate": 0.6833333333
}
```

Persönlich kann zusätzlich eine Statusverteilung zurückgegeben werden:

```json
{
  "invited": 60,
  "notStarted": 8,
  "started": 11,
  "completed": 41
}
```

## 13. Results

### POST `/api/admin/surveys/{surveyId}/results/calculate`

Erzeugt Canonical Report Model nach gespeichertem Analyseplan.

Optional darf ein `analysisOverride` nur bei expliziter Post-hoc-Auswertung akzeptiert werden. Der erzeugte Report kennzeichnet dies.

### GET `/api/admin/surveys/{surveyId}/results/latest`

Liest letzten Canonical Report.

## 14. Reports

### POST `/api/admin/surveys/{surveyId}/reports`

Request:

```json
{
  "formats": ["json","md","xml","html"]
}
```

### GET `/api/admin/surveys/{surveyId}/reports/{reportId}/{format}`

Geschützter Download.

## 15. Retention

### GET `/api/admin/maintenance/retention`

Liefert fällige Aktionen.

### POST `/api/admin/maintenance/retention/run`

Führt Löschlauf nach erneuter Bestätigung aus.

## 16. Security Regeln

- kein Token in Query-Parametern;
- kein Passwort in GET;
- keine Antwortdaten in Logs;
- keine CORS-Freigabe für beliebige Origins;
- Größenlimits;
- JSON-Parsing mit Fehlerbehandlung;
- Schema- und Fachvalidierung serverseitig;
- ID-Parameter gegen Allowlist;
- keine Dateipfade in API-Requests.

## 17. HTTP Statuscodes

```text
200 OK
201 Created
204 No Content
400 Validation/Business Rule
401 Not authenticated
403 CSRF/Forbidden
404 Not found
409 Immutable/Consumed/Commit conflict
410 Survey expired (optional statt 409)
422 Answer validation
429 Rate limited
500 Storage/Internal error
503 Temporary storage lock/recovery condition
```
