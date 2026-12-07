# 06 – Lastenheft

## 1. Gegenstand

Gegenstand ist die Entwicklung eines universell wiederverwendbaren webbasierten Survey-Systems für typischerweise weniger als 100 Teilnehmende je Umfrage. Das System soll wissenschaftlich methodenbewusste Befragungen, starke technische Anonymisierung, persönliche Befragungen, JSON-basierte Persistenz ohne Datenbank sowie reproduzierbare Auswertungen ermöglichen.

## 2. Auftraggeberziele

Das System soll mit möglichst geringer Betriebs- und Wartungskomplexität auf einem vorhandenen Webserver betrieben werden. Die Erhebung soll technisch transparent bleiben. Abhängigkeiten von externen Plattformen, proprietären Survey-Diensten, Cloud-Datenbanken und E-Mail-Providern sind nicht erforderlich.

Die fachliche Qualität wird durch einen Methodik-Layer gestützt. Dieser prüft Fragekonstruktion, Survey-Logic, Skalenniveau und Analyseverfahren, ohne eine wissenschaftliche Validität zu fingieren.

## 3. Systemgrenzen

Im Leistungsumfang:

- Survey-Builder;
- Teilnehmerverwaltung;
- Einladungs-/Reminder-Outbox;
- Teilnehmerfrontend;
- lokale und serverseitige Fortsetzung abhängig vom Survey-Modus;
- Auswertung;
- grafische Darstellung;
- Reporting;
- Datenschutz-/Retention-Funktionen;
- Test-/Preview-Modus.

Nicht im Leistungsumfang:

- SMTP-/E-Mail-Versand;
- Mehrbenutzer-/Rollenverwaltung;
- Datenbankserver;
- automatische KI-Interpretation;
- externe Identitätsprovider;
- mobile Native-App;
- absolute Anonymität gegenüber einem voll privilegierten Infrastrukturadministrator.

## 4. Muss-/Soll-Anforderungen

| ID | Priorität | Anforderung |
| --- | --- | --- |
| L-001 | MUSS | System unterstützt mehrere nacheinander angelegte Umfragen innerhalb einer Installation. |
| L-002 | MUSS | Es existiert genau ein lokaler Administratoraccount mit Benutzername und Passwort. |
| L-003 | MUSS | Frontend verwendet React, Redux, React Router, MUI Material, Iconify und Vite. |
| L-004 | MUSS | Backend wird in PHP ohne Datenbank umgesetzt. |
| L-005 | MUSS | Persistente Fachdaten werden in JSON-Dateien gespeichert. |
| L-006 | MUSS | Survey-, Access-/Identitäts- und Response-Daten werden in getrennten Speicherbereichen gehalten. |
| L-007 | MUSS | Umfragen kennen nur die fachlichen Zustände draft und published. |
| L-008 | MUSS | Published-Umfragen sind technisch unveränderlich; Änderungen erfolgen durch Duplizieren in einen neuen Draft. |
| L-009 | MUSS | Jede Umfrage besitzt Beginn sowie Ablaufdatum mit Uhrzeit und schließt automatisch. |
| L-010 | MUSS | Umfragen können anonym oder persönlich durchgeführt werden. |
| L-011 | MUSS | Anonyme Responses dürfen technisch nicht mit Teilnehmer- oder Einladungsschlüsseln verknüpft gespeichert werden. |
| L-012 | MUSS | Bei anonymen Surveys werden Antworten bis zum finalen Absenden ausschließlich lokal im Browser gespeichert. |
| L-013 | MUSS | Bei anonymen Surveys sieht der Administrator nur die aggregierte Zahl final abgeschlossener Teilnahmen. |
| L-014 | MUSS | Bei anonymen Surveys wird kein personenbezogener started-/completed-Status in der Adminoberfläche bereitgestellt. |
| L-015 | MUSS | Mehrfachteilnahmen werden durch einen einmal verwendbaren individuellen Zugang verhindert. |
| L-016 | MUSS | Jeder Teilnehmer erhält einen individuellen Link und ein systemgeneriertes individuelles Passwort. |
| L-017 | MUSS | Der individuelle Link ermöglicht die Wiederaufnahme; bei anonymen Surveys nur auf demselben Browser/Gerät mit lokalem Draft. |
| L-018 | MUSS | Nach finalem Abschluss sind Antworten unveränderlich und der Zugang als verbraucht zu behandeln. |
| L-019 | MUSS | Bei erneutem Aufruf nach Abschluss wird nur auf den bereits erfolgten Abschluss hingewiesen. |
| L-020 | MUSS | Persönliche Surveys speichern mindestens E-Mail, Nachname, Vorname und Titel; weitere Teilnehmerfelder sind flexibel definierbar. |
| L-021 | MUSS | Teilnehmer können manuell erfasst und per CSV importiert werden. |
| L-022 | MUSS | Einladungen, Reminder und persönliche Danksagungen werden als Markdown-Dateien mit YAML-Frontmatter erzeugt. |
| L-023 | MUSS | Für anonyme Surveys dürfen Reminder nicht nach individuellem Teilnahmestatus selektiert werden. |
| L-024 | MUSS | Survey-Texte umfassen Einladung, Reminder, persönliche Danksagung, Beschreibung, Abschlussdank und Hinweis zur späteren Ergebnisbereitstellung. |
| L-025 | MUSS | Unterstützt werden Boolean, Single Choice, Multiple Choice, Likert, numerische Skalen, Ranking und Matrixfragen. |
| L-026 | MUSS | Freitext ist ausschließlich als optionales Kommentarfeld vorgesehen und wird nicht automatisch ausgewertet. |
| L-027 | MUSS | Survey-Logic für bedingte Fragen und Abschnitte ist Teil des Datenmodells. |
| L-028 | MUSS | Umfragen werden in thematische Abschnitte/Seiten gegliedert. |
| L-029 | MUSS | Methodik-Layer prüft Item-, Fragebogen- und Analyseebene. |
| L-030 | MUSS | Skalenniveaus werden explizit im Datenmodell geführt. |
| L-031 | MUSS | Mehrere Items können zu Konstrukten/Skalen zusammengefasst werden. |
| L-032 | MUSS | Reverse-Scoring und Mindestquote beantworteter Skalenitems sind konfigurierbar. |
| L-033 | MUSS | Analyseplan ist Bestandteil der Survey-Konfiguration. |
| L-034 | MUSS | Auswertung unterstützt Häufigkeiten, Prozente, Mittelwert, Median und Standardabweichung, soweit methodisch zulässig. |
| L-035 | MUSS | Auswertung unterstützt Konfidenzintervalle mit expliziter Methodik. |
| L-036 | MUSS | Auswertung unterstützt Kreuztabellen und explizit konfigurierte Korrelationen. |
| L-037 | SOLL | Auswertung unterstützt explizit konfigurierte Gruppenvergleiche ohne automatische demografische Segmentierung. |
| L-038 | MUSS | Skalenanalyse unterstützt mindestens Cronbachs Alpha. |
| L-039 | MUSS | Survey-Metadaten bilden Population und Stichproben-/Vollerhebungsart ab. |
| L-040 | MUSS | Reports werden aus einem neutralen Canonical Report Model erzeugt. |
| L-041 | MUSS | Reportexporte stehen als JSON, Markdown, XML und HTML bereit. |
| L-042 | MUSS | Grafiken umfassen Balken, Säulen, Linien, Donut, Heatmaps, Likert-Verteilungen und Vergleichsgrafiken. |
| L-043 | MUSS | Es findet keine automatische inhaltliche Interpretation der Ergebnisse statt. |
| L-044 | MUSS | Admin-Dashboard ist in Survey, Participants, Results und Reports gegliedert. |
| L-045 | MUSS | Preview/Testlauf ist möglich und darf niemals produktive Ergebnisse verändern. |
| L-046 | MUSS | Datenschutzinformationen, Zweck, Rechtsgrundlage und Aufbewahrungsfristen sind pro Survey konfigurierbar. |
| L-047 | MUSS | Teilnehmer-, Response-, Outbox-, Report- und Audit-Retention sind getrennt konfigurierbar. |
| L-048 | MUSS | Anonyme Responses speichern keine IP-Adresse, User-Agent- oder Fingerprintingdaten. |
| L-049 | MUSS | Für anonyme Surveys wird kein surveybezogenes Audit-Log geführt. |
| L-050 | MUSS | Für persönliche Surveys existiert ein Audit-Log ohne Antwortwerte. |
| L-051 | MUSS | Alle JSON-Schreiboperationen erfolgen validiert und atomar mit Locking. |
| L-052 | MUSS | Finale anonyme Übermittlung verhindert auch bei Konkurrenzzugriffen doppelte Responses. |
| L-053 | MUSS | Admin-Authentifizierung nutzt sichere PHP-Sessions, CSRF-Schutz und sichere Cookie-Attribute. |
| L-054 | MUSS | Datenverzeichnisse sind nicht direkt über HTTP erreichbar. |
| L-055 | MUSS | Teilnehmer-Linktoken werden kryptographisch sicher erzeugt und nicht im Klartext in der Access-Domäne gespeichert. |
| L-056 | MUSS | Individuelle Passwörter werden kryptographisch sicher erzeugt und ausschließlich gehasht gespeichert. |
| L-057 | MUSS | Veröffentlichte Surveys erhalten eine Integritätsprüfung per kryptographischem Digest. |
| L-058 | SOLL | Die Teilnehmeroberfläche erfüllt WCAG 2.2 AA soweit für die verwendeten Komponenten erreichbar. |
| L-059 | MUSS | Alle produktiven Zugriffe erfolgen über HTTPS. |
| L-060 | MUSS | Die Anwendung ist ohne Docker auf einem bestehenden Apache- oder Nginx-Webserver deploybar. |

## 5. Qualitätsanforderungen

### 5.1 Datenschutz

Die Systemgestaltung muss eine reale technische Trennung zwischen Identitäts- und Antwortdaten bei anonymen Befragungen herstellen. Datenschutz darf nicht lediglich eine UI-Konvention sein.

### 5.2 Integrität

Veröffentlichte Surveys und endgültige Antworten dürfen nicht still verändert werden. Dateischreibvorgänge müssen gegen Teilwrites und Konkurrenzzugriffe geschützt sein.

### 5.3 Bedienbarkeit

Die Teilnehmeransicht muss bei 30–50 Fragen auch auf Mobilgeräten übersichtlich bleiben. Abschnitte, Fortschrittsanzeige, Fehlermeldungen und Wiederaufnahme sind erforderlich.

### 5.4 Nachvollziehbarkeit

Jede statistische Kennzahl muss auf einen expliziten Analyseplan, eine bekannte Bezugsbasis und eine reproduzierbare Berechnung zurückzuführen sein.

### 5.5 Wartbarkeit

Survey Engine, Methodik, Statistik, Storage und UI sind logisch getrennt zu implementieren. Ein Austausch einer Chartbibliothek darf keine statistische Berechnung verändern.

## 6. Abnahmerahmen

Die Abnahme erfolgt anhand des Pflichtenhefts und des Testkonzepts. Muss-Anforderungen sind vollständig zu erfüllen. Soll-Anforderungen können nur aufgrund dokumentierter technischer oder methodischer Gründe zurückgestellt werden.
