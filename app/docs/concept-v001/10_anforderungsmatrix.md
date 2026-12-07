# 10 – Anforderungsmatrix

Die Matrix verbindet Lastenheft, technische Realisierung und primären Abnahmetest. Mehrere Anforderungen werden zusätzlich durch weitere Tests aus `08_testkonzept.md` abgedeckt.

| Lasten-ID | Fachliche Anforderung | Realisierung | Primärtest |
| --- | --- | --- | --- |
| L-001 | System unterstützt mehrere nacheinander angelegte Umfragen innerhalb einer Installation. | SurveyRepository verwaltet beliebig viele Survey-Verzeichnisse; Admin-UI bietet Liste, Neu, Öffnen, Duplizieren. | T-001 |
| L-002 | Es existiert genau ein lokaler Administratoraccount mit Benutzername und Passwort. | AdminAuthService mit genau einem Account in system/admin.json; keine Registrierungsroute. | T-002 |
| L-003 | Frontend verwendet React, Redux, React Router, MUI Material, Iconify und Vite. | Vite-React-Frontend mit Redux Toolkit, React Router, MUI Material und Iconify. | T-003 |
| L-004 | Backend wird in PHP ohne Datenbank umgesetzt. | PHP-API mit Front Controller; keine DB-Treiber oder ORM erforderlich. | T-004 |
| L-005 | Persistente Fachdaten werden in JSON-Dateien gespeichert. | JsonStore als einzige Persistenzschnittstelle; JSON Schema-Validierung vor Write. | T-005 |
| L-006 | Survey-, Access-/Identitäts- und Response-Daten werden in getrennten Speicherbereichen gehalten. | Getrennte Roots surveys/access/responses mit separaten Services und PathGuard. | T-006 |
| L-007 | Umfragen kennen nur die fachlichen Zustände draft und published. | Survey.state Enum draft\|published; Laufzeitstatus nur berechnet. | T-007 |
| L-008 | Published-Umfragen sind technisch unveränderlich; Änderungen erfolgen durch Duplizieren in einen neuen Draft. | MutationService prüft state; published führt zu HTTP 409; DuplicateService erzeugt neuen Draft. | T-008 |
| L-009 | Jede Umfrage besitzt Beginn sowie Ablaufdatum mit Uhrzeit und schließt automatisch. | startAt/expiresAt als ISO-8601 mit Zeitzone; serverseitige Runtime-Prüfung bei Verify und Commit. | T-009 |
| L-010 | Umfragen können anonym oder persönlich durchgeführt werden. | survey.mode Enum anonymous\|personal; getrennte Servicepfade. | T-010 |
| L-011 | Anonyme Responses dürfen technisch nicht mit Teilnehmer- oder Einladungsschlüsseln verknüpft gespeichert werden. | AnonymousResponse Schema verbietet participantId/token/tokenHash; Entitlement verbietet responseId. | T-011 |
| L-012 | Bei anonymen Surveys werden Antworten bis zum finalen Absenden ausschließlich lokal im Browser gespeichert. | IndexedDbDraftStore; Anonymous Draft API existiert nicht. | T-012 |
| L-013 | Bei anonymen Surveys sieht der Administrator nur die aggregierte Zahl final abgeschlossener Teilnahmen. | AdminStatsEndpoint liefert invited/completed/responseRate als Aggregate. | T-013 |
| L-014 | Bei anonymen Surveys wird kein personenbezogener started-/completed-Status in der Adminoberfläche bereitgestellt. | Anonymous Participant API enthält keine started/completed-Felder; UI rendert keine Statusspalte. | T-014 |
| L-015 | Mehrfachteilnahmen werden durch einen einmal verwendbaren individuellen Zugang verhindert. | Entitlement.consumed bzw. personal status; FinalCommit prüft und sperrt atomar. | T-015 |
| L-016 | Jeder Teilnehmer erhält einen individuellen Link und ein systemgeneriertes individuelles Passwort. | InvitationService erzeugt 256-Bit-Token und 12-stelliges Passwort aus sicherem Alphabet. | T-016 |
| L-017 | Der individuelle Link ermöglicht die Wiederaufnahme; bei anonymen Surveys nur auf demselben Browser/Gerät mit lokalem Draft. | Token-Link bleibt identisch; Anonymous lädt IndexedDB, Personal lädt serverseitigen Draft. | T-017 |
| L-018 | Nach finalem Abschluss sind Antworten unveränderlich und der Zugang als verbraucht zu behandeln. | FinalResponse immutable; Write-once; Entitlement wird beim Commit verbraucht. | T-018 |
| L-019 | Bei erneutem Aufruf nach Abschluss wird nur auf den bereits erfolgten Abschluss hingewiesen. | Verify liefert ACCESS_CONSUMED; Participant UI zeigt Abschlussmeldung ohne Antworten. | T-019 |
| L-020 | Persönliche Surveys speichern mindestens E-Mail, Nachname, Vorname und Titel; weitere Teilnehmerfelder sind flexibel definierbar. | Participant schema enthält required identity fields und surveydefinierte customFields. | T-020 |
| L-021 | Teilnehmer können manuell erfasst und per CSV importiert werden. | Admin Participant Form + CSV Importer mit Preview, Mapping und Validierung. | T-021 |
| L-022 | Einladungen, Reminder und persönliche Danksagungen werden als Markdown-Dateien mit YAML-Frontmatter erzeugt. | OutboxRenderer erzeugt YAML-Frontmatter plus Markdown-Body. | T-022 |
| L-023 | Für anonyme Surveys dürfen Reminder nicht nach individuellem Teilnahmestatus selektiert werden. | Anonymous ReminderService akzeptiert nur scope=all; Statusfilter wird serverseitig abgelehnt. | T-023 |
| L-024 | Survey-Texte umfassen Einladung, Reminder, persönliche Danksagung, Beschreibung, Abschlussdank und Hinweis zur späteren Ergebnisbereitstellung. | survey.texts enthält die definierten Textslots; TemplateRenderer unterstützt Variablen. | T-024 |
| L-025 | Unterstützt werden Boolean, Single Choice, Multiple Choice, Likert, numerische Skalen, Ranking und Matrixfragen. | QuestionRenderer Registry und JSON-Schema für alle sieben Fragetypen. | T-025 |
| L-026 | Freitext ist ausschließlich als optionales Kommentarfeld vorgesehen und wird nicht automatisch ausgewertet. | comment-Konfiguration als Zusatzobjekt; StatisticsEngine ignoriert comments. | T-026 |
| L-027 | Survey-Logic für bedingte Fragen und Abschnitte ist Teil des Datenmodells. | Declarative Logic AST; kein eval; Validator mit Referenz- und Zyklusprüfung. | T-027 |
| L-028 | Umfragen werden in thematische Abschnitte/Seiten gegliedert. | survey.sections[] mit order und questionIds. | T-028 |
| L-029 | Methodik-Layer prüft Item-, Fragebogen- und Analyseebene. | MethodologyValidator mit item/questionnaire/analysis rules und severity. | T-029 |
| L-030 | Skalenniveaus werden explizit im Datenmodell geführt. | question.measurementLevel Enum nominal\|ordinal\|interval_like\|metric. | T-030 |
| L-031 | Mehrere Items können zu Konstrukten/Skalen zusammengefasst werden. | survey.scales[] mit item references und Scoring. | T-031 |
| L-032 | Reverse-Scoring und Mindestquote beantworteter Skalenitems sind konfigurierbar. | Scale item.reverse und score.minimumAnsweredRatio. | T-032 |
| L-033 | Analyseplan ist Bestandteil der Survey-Konfiguration. | survey.analysis als expliziter Analyseplan. | T-033 |
| L-034 | Auswertung unterstützt Häufigkeiten, Prozente, Mittelwert, Median und Standardabweichung, soweit methodisch zulässig. | StatisticsEngine DescriptiveModule. | T-034 |
| L-035 | Auswertung unterstützt Konfidenzintervalle mit expliziter Methodik. | Wilson CI für Proportionen; t-basiertes CI für geeignete Mittelwerte. | T-035 |
| L-036 | Auswertung unterstützt Kreuztabellen und explizit konfigurierte Korrelationen. | CrossTableService und CorrelationService mit expliziten Plans. | T-036 |
| L-037 | Auswertung unterstützt explizit konfigurierte Gruppenvergleiche ohne automatische demografische Segmentierung. | ComparisonService nur für konfigurierte Gruppierungsfragen; keine Participant-Metadaten als Default. | T-037 |
| L-038 | Skalenanalyse unterstützt mindestens Cronbachs Alpha. | ScaleAnalysisService berechnet Cronbach Alpha. | T-038 |
| L-039 | Survey-Metadaten bilden Population und Stichproben-/Vollerhebungsart ab. | survey.methodology.population und sampling. | T-039 |
| L-040 | Reports werden aus einem neutralen Canonical Report Model erzeugt. | ReportBuilder erzeugt ein Canonical Report Model vor jedem Renderer. | T-040 |
| L-041 | Reportexporte stehen als JSON, Markdown, XML und HTML bereit. | Renderer-Interface mit JsonRenderer, MarkdownRenderer, XmlRenderer, HtmlRenderer. | T-041 |
| L-042 | Grafiken umfassen Balken, Säulen, Linien, Donut, Heatmaps, Likert-Verteilungen und Vergleichsgrafiken. | ChartViewModelFactory erzeugt standardisierte Datenmodelle für Chartadapter. | T-042 |
| L-043 | Es findet keine automatische inhaltliche Interpretation der Ergebnisse statt. | Keine Interpretationsengine; Renderer geben nur Werte, Beschriftungen und Methodennotizen aus. | T-043 |
| L-044 | Admin-Dashboard ist in Survey, Participants, Results und Reports gegliedert. | Admin Router und Navigation mit vier Hauptbereichen. | T-044 |
| L-045 | Preview/Testlauf ist möglich und darf niemals produktive Ergebnisse verändern. | Preview namespace/storage getrennt; Testresponses nur im Memory/Test-Root. | T-045 |
| L-046 | Datenschutzinformationen, Zweck, Rechtsgrundlage und Aufbewahrungsfristen sind pro Survey konfigurierbar. | privacy-Objekt mit controller, purpose, legalBasis, notice. | T-046 |
| L-047 | Teilnehmer-, Response-, Outbox-, Report- und Audit-Retention sind getrennt konfigurierbar. | retention-Objekt mit getrennten Fristen; RetentionService. | T-047 |
| L-048 | Anonyme Responses speichern keine IP-Adresse, User-Agent- oder Fingerprintingdaten. | AnonymousResponse DTO kennt keine Netzwerk-/Browsermetadaten; Middleware protokolliert sie nicht. | T-048 |
| L-049 | Für anonyme Surveys wird kein surveybezogenes Audit-Log geführt. | AuditService ist für anonymous survey scope deaktiviert. | T-049 |
| L-050 | Für persönliche Surveys existiert ein Audit-Log ohne Antwortwerte. | Personal AuditService loggt Eventtypen ohne answer payload. | T-050 |
| L-051 | Alle JSON-Schreiboperationen erfolgen validiert und atomar mit Locking. | AtomicJsonWriter mit temp file, lock, flush/fsync, rename. | T-051 |
| L-052 | Finale anonyme Übermittlung verhindert auch bei Konkurrenzzugriffen doppelte Responses. | AnonymousCommitService mit Survey-lock und verschlüsseltem Two-Phase-Journal. | T-052 |
| L-053 | Admin-Authentifizierung nutzt sichere PHP-Sessions, CSRF-Schutz und sichere Cookie-Attribute. | PHP Session strict mode, Secure/HttpOnly/SameSite=Strict, CSRF middleware. | T-053 |
| L-054 | Datenverzeichnisse sind nicht direkt über HTTP erreichbar. | DATA_ROOT außerhalb Webroot; Start-up self-check bricht bei öffentlich liegendem Data Root ab, soweit prüfbar. | T-054 |
| L-055 | Teilnehmer-Linktoken werden kryptographisch sicher erzeugt und nicht im Klartext in der Access-Domäne gespeichert. | Token aus random_bytes(32), base64url; persistiert wird nur HMAC-SHA256-Verifier. | T-055 |
| L-056 | Individuelle Passwörter werden kryptographisch sicher erzeugt und ausschließlich gehasht gespeichert. | Passwort via CSPRNG, Persistenz via password_hash(PASSWORD_DEFAULT). | T-056 |
| L-057 | Veröffentlichte Surveys erhalten eine Integritätsprüfung per kryptographischem Digest. | PublishService schreibt survey.sha256; ReadService verifiziert Digest. | T-057 |
| L-058 | Die Teilnehmeroberfläche erfüllt WCAG 2.2 AA soweit für die verwendeten Komponenten erreichbar. | MUI a11y patterns, keyboard tests, axe-basierte E2E-Prüfung empfohlen. | T-058 |
| L-059 | Alle produktiven Zugriffe erfolgen über HTTPS. | ProductionConfig.requireHttps=true; Reverse-Proxy-Header nur aus Trusted Proxy berücksichtigen. | T-059 |
| L-060 | Die Anwendung ist ohne Docker auf einem bestehenden Apache- oder Nginx-Webserver deploybar. | Build erzeugt statisches Frontend und PHP-Backend; Deployment-Anleitungen für Apache/Nginx ohne Container. | T-060 |

## Hinweis

Die Zuordnung `Primärtest` ist eine Traceability-Hilfe und bedeutet nicht, dass ausschließlich dieser Test maßgeblich ist. Datenschutz- und Anonymitätsanforderungen werden bewusst durch mehrere Invarianten- und E2E-Tests redundant abgesichert.
