# 01 – Fachkonzept

## 1. Zielsetzung

Das System dient der Erstellung, Durchführung und Auswertung eigenständiger Online-Umfragen. Es ist nicht auf einen einzelnen Befragungszweck festgelegt. Ein Administrator kann nacheinander beliebig viele Umfragen anlegen, vorbereiten, veröffentlichen, durchführen, auswerten und nach Abschluss archivieren oder löschen.

Die Anwendung richtet jede veröffentlichte Teilnehmeroberfläche vollständig auf die jeweils aktive Umfrage aus. Für Teilnehmende tritt die Mehrmandantenfähigkeit des Systems nicht in Erscheinung. Der Administrator arbeitet dagegen in einem zentralen Dashboard.

Die typische Teilnehmerzahl liegt unter 100 Personen. Diese Größenordnung rechtfertigt eine bewusst schlanke Architektur ohne relationale Datenbank. Sämtliche Fachdaten werden in JSON-Dateien gespeichert. Die Dateisystemarchitektur muss dennoch Konsistenz, Sperrmechanismen, Wiederanlauf nach Fehlern, Zugriffsschutz und revisionsfähige Nachvollziehbarkeit gewährleisten.

## 2. Nutzerrollen

### 2.1 Administrator

Es existiert genau ein lokaler Administratoraccount. Der Administrator kann:

- Umfragen als Entwurf anlegen und bearbeiten;
- Abschnitte, Fragen, Antwortoptionen und Survey-Logic konfigurieren;
- Methodik- und Analyseparameter definieren;
- Teilnehmer manuell erfassen oder über CSV importieren;
- Einladungs-, Reminder- und sonstige Teilnehmertexte pflegen;
- individuelle Einladungen und Reminder als Markdown-Dateien erzeugen;
- Umfragen im Preview-/Testmodus vollständig durchlaufen;
- eine Umfrage veröffentlichen und damit unveränderlich versiegeln;
- bei persönlichen Umfragen individuelle Teilnahmestände einsehen;
- bei anonymen Umfragen ausschließlich die Gesamtzahl endgültig abgeschlossener Teilnahmen einsehen;
- Ergebnisse, Diagramme und Reports erzeugen;
- personenbezogene Daten entsprechend hinterlegter Fristen löschen;
- veröffentlichte Umfragen duplizieren, um daraus einen neuen Entwurf zu erzeugen.

### 2.2 Teilnehmer

Teilnehmende erhalten eine individualisierte Einladung mit:

- persönlicher Anrede;
- Beschreibung der Umfrage;
- individuellem Zugangslink;
- individuellem, systemgeneriertem Passwort;
- eindeutig ausgewiesenem Ablaufdatum einschließlich Uhrzeit;
- Datenschutzhinweisen beziehungsweise Link auf die Datenschutzhinweise;
- Hinweisen zur Unterbrechung und Fortsetzung.

## 3. Survey-Arten

### 3.1 Anonyme Umfrage

Anonyme Umfragen sind technisch so auszugestalten, dass Antwortdaten und Identitäts-/Zugangsdaten nicht miteinander verknüpft werden.

Fachliche Regeln:

1. Vor dem endgültigen Absenden werden Antworten ausschließlich lokal im Browser gespeichert.
2. Der Server speichert keinen Bearbeitungsfortschritt und keinen Status `started`.
3. Der Server muss dennoch feststellen können, ob ein Zugang bereits endgültig verbraucht wurde. Dies ist ausschließlich eine technische Einmalteilnahme-Sperre.
4. Der Administrator erhält keinen personenbezogenen Einblick in diese Sperre. Im Dashboard erscheint allein die aggregierte Zahl der verbrauchten Zugänge beziehungsweise final eingegangenen Antwortdateien.
5. Die endgültige Antwortdatei enthält keinen Teilnehmer-Identifier, keinen Zugangsschlüssel, keinen Passwortbezug, keine IP-Adresse, keinen User-Agent und grundsätzlich keinen präzisen Absendezeitpunkt.
6. Der Zugangsdatensatz enthält seinerseits keine Response-ID.
7. Nach endgültigem Absenden werden lokal gespeicherte Antworten gelöscht.
8. Bei erneutem Aufruf eines bereits verbrauchten Zugangs wird lediglich angezeigt, dass die Umfrage bereits abgeschlossen und die Antworten festgeschrieben wurden.
9. Individuell auf „noch nicht teilgenommen“ selektierte Reminder sind ausgeschlossen. Reminder werden entweder für sämtliche Eingeladenen erzeugt oder gar nicht.
10. Kommentarfelder werden nicht automatisch ausgewertet. Die Oberfläche weist darauf hin, in anonymen Kommentaren keine identifizierenden Angaben zu machen.

### 3.2 Persönliche Umfrage

Bei persönlichen Umfragen darf und soll die Zuordnung zwischen Teilnehmer und Antwort erhalten bleiben. Mindestidentitätsdaten sind:

- E-Mail-Adresse;
- Nachname;
- Vorname;
- Titel.

Weitere Identitäts- oder Organisationsmerkmale können pro Umfrage als frei definierbare Teilnehmerfelder konfiguriert werden.

Bei persönlichen Umfragen darf der Server:

- `not_started`, `started`, `completed` speichern;
- Zwischenspeicherungen der Antworten serverseitig vornehmen;
- die Umfrage auch auf einem anderen Gerät fortsetzbar machen;
- zielgerichtete Reminder an noch nicht oder nicht vollständig Teilnehmende erzeugen;
- Antwortdateien über einen Teilnehmer-Identifier zuordnen.

## 4. Lebenszyklus einer Umfrage

Das fachliche Zustandsmodell enthält ausschließlich:

- `draft`
- `published`

### 4.1 Draft

Im Zustand `draft` ist die Umfrage vollständig editierbar. Teilnehmerdaten können angelegt, Testläufe durchgeführt und die Methodikprüfung wiederholt werden.

### 4.2 Published

Der Publish-Vorgang ist eine bewusste, bestätigungspflichtige Aktion. Mit ihm wird die Umfrage strukturell versiegelt. Nach Veröffentlichung dürfen insbesondere nicht mehr geändert werden:

- Fragen;
- Antwortoptionen;
- Reihenfolge;
- Skalen;
- Pflichtfeldstatus;
- Survey-Logic;
- Analyseplan;
- Anonymitätsmodus;
- Beginn und Ablaufdatum;
- Datenschutzparameter mit Einfluss auf die Verarbeitung;
- Teilnehmerfelddefinitionen.

Rein redaktionelle Änderungen an nicht messrelevanten Texten sollten ebenfalls nicht im Original erfolgen. Das System folgt deshalb einem einfachen Grundsatz: `published` ist read-only. Soll eine Umfrage verändert werden, wird sie als neuer `draft` dupliziert.

Ein gesonderter Versionsmechanismus besteht nicht. `schemaVersion` bezeichnet ausschließlich die technische Datenformatversion und ist keine fachliche Survey-Versionierung.

### 4.3 Laufzeitstatus

Der für die Teilnehmeroberfläche relevante Laufzeitstatus wird ausschließlich aus den veröffentlichten Zeitangaben abgeleitet:

- `scheduled`: Beginn liegt in der Zukunft;
- `open`: aktueller Zeitpunkt liegt zwischen Beginn und Ende;
- `expired`: Ablaufdatum einschließlich Uhrzeit ist erreicht.

## 5. Aufbau einer Umfrage

Eine Umfrage besteht aus:

1. Stammdaten;
2. Datenschutzangaben;
3. Beschreibungstexten;
4. Abschnitten;
5. Fragen;
6. Survey-Logic;
7. Konstrukten/Skalen;
8. Methodik-Konfiguration;
9. Analyseplan;
10. Teilnehmerfelddefinitionen;
11. Textvorlagen;
12. Aufbewahrungsfristen.

Die typische Umfrage umfasst 30 bis 50 Fragen. Sie wird in thematisch abgegrenzte Abschnitte gegliedert. Jeder Abschnitt besitzt eine Überschrift, eine optionale Einleitung und eine definierte Reihenfolge.

## 6. Unterstützte Fragetypen

### 6.1 Boolean

Ja/Nein oder andere binäre Antwortpaare.

### 6.2 Single Choice

Genau eine Antwort aus einer Liste. Antwortoptionen müssen überschneidungsfrei und soweit fachlich möglich erschöpfend sein.

### 6.3 Multiple Choice

Mehrere Antworten aus einer Liste. Optional können Mindest- und Höchstzahl auswählbarer Optionen festgelegt werden.

### 6.4 Likert

Geordnete Antwortskala mit konfigurierbarer Zahl von Stufen. Zu hinterlegen sind:

- numerischer Wert;
- sichtbare Bezeichnung;
- Skalenrichtung;
- neutrale Kategorie ja/nein;
- `not_applicable` beziehungsweise `cannot_answer` als von Messwerten getrennte Nichtantwortoption.

### 6.5 Numerische Skala

Numerischer Wertebereich mit Minimum, Maximum, Schrittweite und optionalen Ankerbezeichnungen.

### 6.6 Ranking

Ordnung einer vorgegebenen Menge von Elementen. Teilranking kann optional zulässig sein.

### 6.7 Matrix

Mehrere Items werden auf einer gemeinsamen Spaltenskala beantwortet. Jede Zeile wird analytisch als eigenes Item behandelt. Auf kleinen Displays muss die Matrix in ein zugängliches, zeilenweises Layout umschalten.

### 6.8 Kommentarfeld

Freitext wird nicht als eigenständiger auswertbarer Fragetyp vorgesehen. Stattdessen kann jede geeignete Frage oder jeder Abschnitt ein optionales Kommentarfeld erhalten. Kommentare sind ausdrücklich von der automatischen Statistik ausgeschlossen.

## 7. Survey-Logic

Die Survey-Logic wird deklarativ in JSON gespeichert. Aus Sicherheits- und Wartbarkeitsgründen wird kein JavaScript aus Umfragedaten ausgeführt.

Unterstützte Operatoren:

- `equals`
- `notEquals`
- `in`
- `notIn`
- `contains`
- `greaterThan`
- `greaterOrEqual`
- `lessThan`
- `lessOrEqual`
- `answered`
- `notAnswered`
- logische Verknüpfung über `all`, `any`, `not`

Die Logik kann die Sichtbarkeit von Folgefragen und ganzen Abschnitten steuern.

Vor Veröffentlichung prüft der Methodik-/Validierungsdienst:

- Referenzen auf existente Fragen;
- Datentypkompatibilität;
- zyklische Abhängigkeiten;
- unerreichbare Fragen;
- Pflichtfragen, die aufgrund von Bedingungen unerreichbar werden können;
- Inkonsistenzen zwischen Filterlogik und Analyseplan.

## 8. Teilnehmerverwaltung

### 8.1 Manuelle Eingabe

Teilnehmer können im Adminbereich einzeln angelegt werden.

### 8.2 CSV-Import

CSV-Import unterstützt:

- UTF-8;
- konfigurierbares Trennzeichen;
- Kopfzeile;
- Mapping von CSV-Spalten auf Teilnehmerfelder;
- Vorabvalidierung;
- Duplikatprüfung anhand der E-Mail-Adresse;
- Vorschau vor Übernahme;
- Fehlerreport ohne Teilimport, sofern der Administrator keinen ausdrücklich zugelassenen Teilimport wählt.

Bei anonymer Befragung werden Teilnehmeridentität und technische Zugangsberechtigung getrennt persistiert.

## 9. Einladung und Zugang

Für jeden Teilnehmer werden erzeugt:

- ein kryptographisch zufälliger Link-Token;
- ein individuelles kryptographisch zufälliges Passwort.

Das Passwort soll ein gut übertragbares Format wie `K7HM-4QPF-N82R` verwenden. Verwechslungsträchtige Zeichen werden aus dem Alphabet entfernt.

Der Link wird bevorzugt als Fragment-Link gestaltet:

`https://example.org/s/meine-umfrage/join#t=<TOKEN>`

Der Fragmentteil wird bei einem normalen HTTP-Aufruf nicht an den Webserver übertragen. Das Frontend liest den Token aus und sendet ihn erst zusammen mit dem Passwort in einem POST-Request an die API. Dadurch erscheint der Token nicht in üblichen Webserver-Requestpfaden, Browser-Referern oder Proxy-Logs.

Serverseitig wird der Token nicht im Klartext gespeichert. Verwendet wird ein HMAC-Verifier mit einem serverseitigen Secret. Das Passwort wird ausschließlich als `password_hash()`-Hash gespeichert.

## 10. Unterbrechung und Fortsetzung

### 10.1 Anonym

Antworten werden in IndexedDB lokal gespeichert. Gespeichert werden:

- Survey-ID;
- lokaler Draft-Identifier;
- clientseitiger Hash des Zugangstokens als lokaler Zuordnungsschlüssel;
- Antworten;
- lokaler Präsentations-/Randomisierungsseed;
- zuletzt besuchter Abschnitt;
- lokale Änderungszeit.

Nicht gespeichert werden müssen E-Mail, Name oder das Klartextpasswort.

Bei erneutem Aufruf desselben Einladungslinks auf demselben Browser werden die lokalen Antworten wieder geladen. Ein Geräte- oder Browserwechsel kann bei echter anonymer Erhebung nicht serverseitig synchronisiert werden und führt deshalb nicht zur Wiederherstellung des lokalen Zwischenstands.

### 10.2 Persönlich

Bei persönlichen Befragungen darf der Zwischenstand serverseitig in der dem Teilnehmer zugeordneten Response-Datei gespeichert werden. Dadurch ist geräteübergreifende Fortsetzung möglich.

## 11. Endgültiger Abschluss

Vor dem finalen Absenden zeigt das System eine Zusammenfassung beziehungsweise einen eindeutigen Hinweis:

- Antworten werden endgültig festgeschrieben;
- nach Abschluss ist eine Änderung ausgeschlossen;
- bei anonymer Befragung kann eine einzelne Antwort anschließend nicht mehr einer Person zugeordnet und deshalb grundsätzlich auch nicht personenbezogen korrigiert oder gelöscht werden;
- lokale Zwischenspeicher werden nach erfolgreicher Übermittlung entfernt.

Der finalen Commit ist serverseitig atomar beziehungsweise transaktional abzusichern.

## 12. Texte und Kommunikation

Jede Umfrage besitzt mindestens folgende frei editierbare Textbausteine:

- Einladungs-E-Mail;
- Reminder-E-Mail;
- Danksagungs-E-Mail für persönliche Umfragen;
- Beschreibung der Umfrage;
- Datenschutzhinweis beziehungsweise Datenschutztext;
- Danksagung nach Abschluss;
- Text, wie und gegebenenfalls wo Teilnehmende spätere Ergebnisse erhalten können;
- Text für bereits abgeschlossene Teilnahme;
- Text für abgelaufene Umfrage.

Die Anwendung versendet keine E-Mails selbst. Sie erzeugt Markdown-Dateien mit YAML-Frontmatter.

Beispiel:

```yaml
---
type: invitation
surveyId: survey-2026-001
participantId: p-001
email: max.mustermann@example.com
createdAt: 2026-09-10T10:00:00+02:00
expiresAt: 2026-10-15T18:00:00+02:00
---
```

Darunter folgt der versandfertige Nachrichtentext.

## 13. Reminder

### 13.1 Persönliche Umfragen

Reminder können nach Status gefiltert werden:

- noch nicht begonnen;
- begonnen, aber nicht abgeschlossen;
- alle nicht abgeschlossenen.

### 13.2 Anonyme Umfragen

Eine statusbasierte personenbezogene Selektion ist ausgeschlossen. Das System erzeugt Reminder nur:

- für alle Eingeladenen oder
- für keinen Teilnehmer.

Empfohlener Hinweis: Wer bereits teilgenommen hat, kann die Erinnerung als gegenstandslos betrachten. Ein bereits verbrauchter Link führt ohnehin nur zur Abschlussmeldung.

## 14. Admin-Dashboard

Das Dashboard gliedert sich in vier Hauptbereiche:

### 14.1 Survey

- Umfrageliste;
- Entwurf bearbeiten;
- Preview/Testlauf;
- Methodikprüfung;
- Publish;
- Duplizieren;
- Zeitraum und Ablauf;
- Textbausteine.

### 14.2 Participants

Persönliche Umfragen:

- Teilnehmerliste;
- Status;
- Einladungen;
- Reminder;
- CSV-Import.

Anonyme Umfragen:

- Teilnehmerstammdaten für Einladungszwecke;
- Erzeugung der Einladung;
- keine personenbezogene Teilnahmeinformation;
- ausschließlich aggregierte Anzahl `completed`.

### 14.3 Results

- gültige finale Antworten;
- Häufigkeiten;
- Prozentwerte;
- Lage- und Streuungsmaße;
- Konfidenzintervalle;
- Kreuztabellen;
- Korrelationen;
- explizit konfigurierte Vergleiche;
- Skalenwerte und Reliabilitätsmaße;
- Diagramme.

### 14.4 Reports

- Auswahl eines Reportprofils;
- Report-Preview;
- Export als JSON, Markdown, XML und HTML;
- kein automatischer Interpretationstext.

## 15. Ergebnisdarstellung für Teilnehmende

Teilnehmerergebnisse werden nicht automatisch veröffentlicht. Die Umfrage enthält lediglich einen redaktionellen Text, der erklärt, ob und auf welchem Weg Ergebnisse später zugänglich gemacht werden.

## 16. Test-/Preview-Modus

Der Administrator kann die Umfrage vollständig wie ein Teilnehmer durchlaufen. Testläufe:

- verwenden eigene Testzugänge;
- werden sichtbar als Testlauf gekennzeichnet;
- schreiben niemals in produktive Response-Verzeichnisse;
- fließen niemals in Auswertungen ein;
- können alle Survey-Logic-Zweige simulieren.

## 17. Aufbewahrungsfristen

Pro Umfrage werden mindestens getrennt festgelegt:

- `participantDataRetention`
- `responseDataRetention`
- `outboxRetention`
- `reportDataRetention`
- `auditDataRetention` – nur soweit Audit für die Survey-Art zulässig ist.

Fristen werden relativ zum Ablaufdatum oder als absolutes Löschdatum gespeichert. Die Anwendung zeigt fällige Löschungen im Dashboard an und kann sie über eine gesicherte Wartungsfunktion beziehungsweise einen Server-Cronjob ausführen.

## 18. Fachliche Grenzen

Das System gewährleistet keine inhaltliche Validität einer vom Administrator frei formulierten Frage. Es kann methodische Risiken erkennen, Prüfregeln anwenden, geeignete Skalen und Analyseverfahren erzwingen beziehungsweise warnend markieren. Eine wissenschaftlich tragfähige Befragung setzt jedoch weiterhin eine sachgerechte Operationalisierung, gegebenenfalls kognitive Pretests und eine zum Erkenntnisziel passende Stichproben- beziehungsweise Vollerhebungsstrategie voraus.

Bei kleinen Stichproben sind deskriptive Kennzahlen regelmäßig tragfähiger als weitreichende inferenzstatistische Schlussfolgerungen. Konfidenzintervalle und Signifikanzverfahren werden deshalb nur zusammen mit Methodikmetadaten und ohne automatische Interpretation bereitgestellt.

## 19. Referenzen

- Verordnung (EU) 2016/679, Art. 5 und Art. 25, EUR-Lex.
- United Nations Statistics Division, *Handbook of Surveys on Households and Individuals: Foundations and Emerging Approaches*, 2026, Chapter 4.
- CDC/NCHS, Collaborating Center for Questionnaire Design and Evaluation Research, Question Evaluation und Cognitive Interviewing.
- Pew Research Center, *Writing Survey Questions*.
- OWASP Cheat Sheet Series, insbesondere Session Management, Input Validation und File Upload.
- PHP Manual, `password_hash()`, `password_verify()`, `random_bytes()`, `flock()`.
