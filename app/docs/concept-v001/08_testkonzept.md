# 08 – Testkonzept

## 1. Ziel

Die Teststrategie muss nicht nur funktionale Korrektheit prüfen. Bei diesem System sind Anonymität, Einmalteilnahme, Publish-Unveränderlichkeit und korrekte Statistik eigenständige Abnahmegegenstände.

## 2. Testebenen

### 2.1 Unit Tests

- Survey-Logic;
- Validatoren;
- Methodikregeln;
- Statistikformeln;
- Token-/Passwortgenerator;
- Pfadvalidierung;
- Template-Rendering;
- JSON-Serialisierung.

### 2.2 Integrationstests

- PHP API + Dateisystem;
- Sessions;
- Locks;
- Commit-Journal;
- Publish;
- Outbox;
- Retention.

### 2.3 E2E-Tests

Mindestens Chromium; für Release zusätzlich Firefox und WebKit/Safari-kompatibler Runner.

Kritische Flows:

- anonym vollständig;
- anonym unterbrechen/wiederaufnehmen;
- anonym double submit;
- persönlich vollständig;
- persönlich Cross-Device-Resume;
- Admin Publish;
- Reportgenerierung.

### 2.4 Privacy Tests

Tests untersuchen nicht nur API-Ausgaben, sondern die tatsächlich geschriebenen Dateien. Ein Test darf gezielt rekursiv nach verbotenen Feldern und bekannten Token-/E-Mail-Werten suchen.

### 2.5 Security Tests

- CSRF;
- Session fixation;
- Pfadmanipulation;
- ungültige IDs;
- manipulierte JSON-Payloads;
- XSS in Teilnehmer-/Survey-Texten;
- Markdown-Sanitizing;
- Rate Limit;
- Zugriff auf Data Root.

### 2.6 Accessibility Tests

Automatisiert plus manuell:

- Keyboard-only;
- Fokus;
- Labels;
- Matrix mobile;
- Screenreader-Smoke;
- Kontrast.

## 3. Testdaten

Das Verzeichnis `testdata/` enthält:

- anonyme Survey mit mehreren Fragetypen, Logic und Skalen;
- persönliche Survey;
- synthetische Teilnehmer;
- Entitlements;
- finale anonyme Responses;
- persönliche Draft/Final Responses;
- Outbox-Dateien;
- Reportfixture;
- persönliches Auditfixture.

Testdaten dürfen niemals als Produktionssecrets übernommen werden.

## 4. Kritische Invarianten

### 4.1 Anonymous Response Invariant

Keine Datei unter `responses/<anonymousSurvey>` darf eines der folgenden bekannten Testmerkmale enthalten:

```text
@example.com
participantId
token
tokenHash
tokenHmac
password
userAgent
ipAddress
submittedAt
```

### 4.2 Entitlement Invariant

Anonymes Entitlement darf keine `responseId` und keine Personendaten enthalten.

### 4.3 Admin API Invariant

Anonymer Statusendpunkt liefert nur Aggregate.

### 4.4 Publish Invariant

Nach Publish darf kein fachlicher Mutationsendpunkt den Survey verändern.

## 5. Referenztestfälle

| Test-ID | Bereich | Testfall | Anforderungen |
| --- | --- | --- | --- |
| T-001 | Admin | Login mit gültigen Daten erzeugt sichere Session; ungültige Daten nicht. | L-002,L-053 |
| T-002 | Admin | Session-Fixation: Session-ID wird nach Login gewechselt. | L-053 |
| T-003 | Admin | State-changing Request ohne gültigen CSRF-Token wird abgewiesen. | L-053 |
| T-004 | Survey | Neuer Survey wird als draft angelegt. | L-001,L-007 |
| T-005 | Survey | Published Survey lässt sich über Mutation API nicht ändern. | L-008 |
| T-006 | Survey | Duplizieren eines Published Survey erzeugt neue ID und draft. | L-008 |
| T-007 | Survey | Survey vor startAt ist nicht teilnehmbar. | L-009 |
| T-008 | Survey | Survey nach expiresAt ist nicht mehr finalisierbar. | L-009 |
| T-009 | Questions | Alle vorgesehenen Fragetypen rendern und validieren. | L-025 |
| T-010 | Logic | Bedingte Folgefrage wird nur bei erfüllter Bedingung sichtbar. | L-027 |
| T-011 | Logic | Zyklische Survey-Logic blockiert Publish. | L-027,L-029 |
| T-012 | Methodik | Ordinalfrage mit Pearson-Analyse erzeugt Fehler/Warnung entsprechend Regelwerk. | L-029,L-030,L-033 |
| T-013 | Methodik | Randomisierung ordinaler Antwortoptionen wird beanstandet. | L-029 |
| T-014 | Scale | Reverse Scoring und minimumAnsweredRatio werden korrekt angewandt. | L-031,L-032 |
| T-015 | Scale | Cronbach Alpha wird gegen bekannte Fixture berechnet. | L-038 |
| T-016 | Anonymous | Join-Linktoken liegt im Fragment und erscheint nicht im initialen Requestpfad. | L-011,L-055 |
| T-017 | Anonymous | Falsches Passwort führt zu generischem ACCESS_INVALID. | L-016,L-056 |
| T-018 | Anonymous | Während Bearbeitung entsteht keine serverseitige Response/Draft-Datei. | L-012 |
| T-019 | Anonymous | Browser-Reload lädt lokalen IndexedDB-Draft. | L-017 |
| T-020 | Anonymous | Zweites Gerät ohne lokalen Draft erhält keinen Zwischenstand. | L-012,L-017 |
| T-021 | Anonymous | Admin API liefert nur invited/completed Aggregate. | L-013,L-014 |
| T-022 | Anonymous | Anonymous Entitlement enthält keinen participantId. | L-011 |
| T-023 | Anonymous | Anonymous Response enthält keinen participantId, Token, IP, User-Agent oder Submit-Timestamp. | L-011,L-048 |
| T-024 | Anonymous | Anonymous Response-ID ist unabhängig zufällig und steht nicht im Entitlement. | L-011 |
| T-025 | Anonymous | Doppelklick auf Final Submit erzeugt genau eine finale Response. | L-015,L-018,L-052 |
| T-026 | Anonymous | Zwei parallele Final Requests mit demselben Zugang erzeugen genau eine Response. | L-052 |
| T-027 | Anonymous | Crash-Recovery prepared ohne Response gibt Entitlement frei. | L-052 |
| T-028 | Anonymous | Crash-Recovery mit Response und unconsumed Entitlement konsumiert und löscht Journal. | L-052 |
| T-029 | Anonymous | Erneuter Join nach Abschluss zeigt nur Abschlussmeldung. | L-019 |
| T-030 | Anonymous | Lokaler Draft wird nach erfolgreichem Commit entfernt. | L-018 |
| T-031 | Anonymous | Reminder-API lehnt Statusfilter ab. | L-023 |
| T-032 | Anonymous | Reminder scope=all erzeugt Dateien für alle Teilnehmer. | L-023 |
| T-033 | Anonymous | Surveybezogenes Audit bleibt leer/nicht vorhanden. | L-049 |
| T-034 | Personal | Join erzeugt/aktualisiert started-Status. | L-010,L-017 |
| T-035 | Personal | Autosave erzeugt serverseitigen Draft. | L-017 |
| T-036 | Personal | Wiederaufnahme auf anderem Gerät lädt Draft nach Authentifizierung. | L-017 |
| T-037 | Personal | Finalisierung setzt Response final und Status completed. | L-018 |
| T-038 | Personal | Gezielter Reminder für not_started/started ist möglich. | L-023 |
| T-039 | Personal | Audit protokolliert Ereignis, aber keine Antwortwerte. | L-050 |
| T-040 | Participants | Manuelle Anlage validiert Mindestfelder. | L-020,L-021 |
| T-041 | Participants | CSV-Import zeigt Preview und lehnt ungültige Zeilen nachvollziehbar ab. | L-021 |
| T-042 | Outbox | Einladung enthält YAML und Ablaufdatum im Body. | L-022,L-024 |
| T-043 | Outbox | Individuelle Passwörter unterscheiden sich zwischen Teilnehmern. | L-016 |
| T-044 | Comments | Kommentare werden gespeichert, aber fehlen in Statistikresultaten. | L-026 |
| T-045 | Statistics | Häufigkeiten/Prozente stimmen gegen Fixture. | L-034 |
| T-046 | Statistics | Median/Mittelwert/SD stimmen gegen Fixture. | L-034 |
| T-047 | Statistics | Wilson-Konfidenzintervall stimmt gegen Referenzfixture. | L-035 |
| T-048 | Statistics | Spearman-Korrelation stimmt gegen Referenzfixture. | L-036 |
| T-049 | Statistics | Kreuztabelle enthält korrekte Zellhäufigkeiten. | L-036 |
| T-050 | Reports | Alle vier Renderer nutzen identische Canonical-Report-Werte. | L-040,L-041 |
| T-051 | Reports | Kein Renderer erzeugt automatische inhaltliche Interpretation. | L-043 |
| T-052 | Charts | Alle vorgesehenen Chart View Models können aus Reportdaten erzeugt werden. | L-042 |
| T-053 | Preview | Preview-Responses erscheinen nicht unter produktiven Responses. | L-045 |
| T-054 | Privacy | Publish ohne Privacy-Pflichtdaten wird blockiert. | L-046 |
| T-055 | Retention | Dry-run listet fällige Löschungen ohne Mutation. | L-047 |
| T-056 | Retention | Ausgeführter Löschlauf entfernt nur fällige Domänen. | L-047 |
| T-057 | Storage | Simulierter Partial Write beschädigt Ziel-JSON nicht. | L-051 |
| T-058 | Storage | Concurrent Write wird über Lock serialisiert. | L-051 |
| T-059 | Integrity | Manipulierter Published Survey schlägt Digestprüfung fehl. | L-057 |
| T-060 | Security | Direkter HTTP-Zugriff auf data root ist nicht möglich. | L-054,L-059,L-060 |

## 6. Statistik-Referenztests

Für statistische Algorithmen werden kleine Fixtures verwendet, deren Ergebnis unabhängig mit einer zweiten Implementierung vorab berechnet wurde.

Zu prüfen:

- arithmetisches Mittel;
- Median gerade/ungerade n;
- Stichprobenstandardabweichung;
- Wilson CI;
- Pearson;
- Spearman inklusive Rangbindungen;
- Cramérs V;
- Cronbach Alpha;
- Reverse Scoring;
- Missing-Policy.

Toleranz für Fließkommazahlen wird explizit festgelegt, typischerweise `1e-9` intern und gerundete Darstellung erst im Renderer.

## 7. Commit-Fehlertests

Fehler werden künstlich an jedem Schritt injiziert:

```text
A: vor Journal
B: nach Journal
C: nach Response temp
D: nach Response rename
E: nach Entitlement consume
F: vor Journal delete
```

Nach Restart muss für jede Position definiert sein:

- existiert genau eine Response?
- ist Entitlement korrekt frei/verbraucht?
- existiert ein auflösbarer Journal?
- ist kein zweiter Submit möglich?

## 8. Lasttests

Die Zielgröße ist klein. Dennoch:

- 100 Teilnehmer;
- 100 gleichzeitige Verify-Requests als technischer Stresstest;
- 20 parallele Final-Submits auf unterschiedliche Entitlements;
- 2 parallele Final-Submits auf dasselbe Entitlement;
- Report über 100 Responses × 50 Fragen.

Ziel ist nicht Hochskalierung, sondern Nachweis stabilen Locking- und Dateiverhaltens.

## 9. Browser-/Local-Draft-Tests

- Reload;
- Tab schließen/neu öffnen;
- Browserneustart;
- mehrere Tabs;
- gleicher Link in zwei Tabs;
- lokaler Draft veraltet gegenüber Survey-Ablauf;
- IndexedDB nicht verfügbar;
- Storage Quota Fehler.

Bei nicht verfügbarer lokaler Speicherung muss die anonyme UI klar warnen, dass eine spätere Fortsetzung nicht garantiert werden kann.

## 10. Abnahme

Releasefähig nur wenn:

- alle MUSS-Testfälle grün;
- keine offene kritische Security-/Privacy-Abweichung;
- keine Zuordnungsinformation in anonymen Responses;
- Testreport reproduzierbar;
- Backup/Restore einmal erfolgreich getestet;
- Deploymentcheck HTTPS/Data Root bestanden.
