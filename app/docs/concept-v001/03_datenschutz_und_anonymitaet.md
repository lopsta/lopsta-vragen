# 03 – Datenschutz-, Anonymitäts- und Sicherheitskonzept

## 1. Schutzziele

Das System verfolgt die Schutzziele Vertraulichkeit, Integrität, Verfügbarkeit, Nichtverkettbarkeit und Datenminimierung. Für anonyme Surveys tritt als besonderes Schutzziel die möglichst weitgehende technische Trennung von Identitäts- und Antwortdaten hinzu.

Die Konzeption setzt die Grundsätze aus Art. 5 DSGVO – insbesondere Zweckbindung, Datenminimierung und Speicherbegrenzung – sowie Datenschutz durch Technikgestaltung und datenschutzfreundliche Voreinstellungen nach Art. 25 DSGVO technisch um.

## 2. Datenklassen

### 2.1 Survey-Daten

Enthalten Fragestellungen, Skalen, Texte, Methodik, Datenschutzinformationen und Analyseplan. Sie sind regelmäßig nicht personenbezogen.

### 2.2 Teilnehmer-/Access-Daten

Enthalten je nach Survey-Art:

- E-Mail;
- Name;
- Vorname;
- Titel;
- frei definierte weitere Teilnehmermerkmale;
- technische Berechtigungsdaten;
- Passwort-Hash;
- bei persönlichen Surveys Teilnahmezustand.

Diese Daten sind personenbezogen.

### 2.3 Response-Daten

Persönliche Surveys: personenbezogen beziehungsweise mindestens pseudonymisiert, solange die Zuordnung über `participantId` besteht.

Anonyme Surveys: technisch nicht mit Teilnehmerdaten verknüpft. Gleichwohl kann der Inhalt einzelner Antworten, insbesondere ein freiwilliger Kommentar, identifizierende Angaben enthalten. Das System weist hierauf hin und vermeidet jede Aussage, Anonymität könne gegen eine bewusste Selbstidentifikation im Antwortinhalt garantieren.

### 2.4 Outbox

Die Einladungs-Outbox enthält personenbezogene Kommunikationsdaten sowie Klartext-Link und Klartextpasswort. Sie ist deshalb besonders schutzbedürftig.

### 2.5 Reports

Reports sollen standardmäßig aggregiert sein. Rohantworten sind kein Reportformat.

## 3. Privacy by Design

### 3.1 Trennung der Speicherbereiche

`surveys`, `access`, `responses`, `outbox` und `reports` werden getrennt gespeichert und getrennt über Services angesprochen. Ein generischer „Dateibrowser“ existiert im Adminbereich nicht.

### 3.2 Keine Nebenmetadaten in Antworten

Anonyme Antworten speichern nicht:

- IP-Adresse;
- User-Agent;
- Referer;
- Session-ID;
- Teilnehmer-ID;
- Zugangstoken;
- Token-HMAC;
- individuelles Passwort;
- E-Mail;
- exakten Absendezeitpunkt.

Auch der Dateiname wird zufällig erzeugt.

### 3.3 Keine personenbezogene Teilnahmeübersicht

Für anonyme Surveys liefert die Admin-API lediglich:

```json
{
  "invited": 60,
  "completed": 41
}
```

Sie liefert weder Namen der Abgeschlossenen noch Namen der Nichtabgeschlossenen.

### 3.4 Keine anonyme Started-Erfassung

Das Öffnen, Authentifizieren, Lesen, Beantworten und lokale Zwischenspeichern einer anonymen Umfrage ändert keinen dauerhaften Teilnehmerstatus. Erst der finale Commit verbraucht das technische Entitlement.

## 4. Reminder und Nichtverkettbarkeit

Statusselektierte Reminder würden offenbaren, welcher konkrete Zugang bereits verbraucht ist. Sie sind deshalb bei anonymer Erhebung unzulässig.

Zulässig:

- Reminder an sämtliche ursprünglich Eingeladenen;
- kein Reminder.

Die Outbox kann aus den ursprünglichen Einladungsempfängern erneut Reminder-Dateien erzeugen. Der Remindertext soll ausdrücklich darauf hinweisen, dass die Nachricht ignoriert werden kann, falls bereits teilgenommen wurde.

## 5. Rechtsgrundlagen-Metadaten

Das System entscheidet nicht selbst, auf welcher Rechtsgrundlage eine konkrete Befragung erfolgt. Der Administrator muss im Survey mindestens konfigurieren:

```json
{
  "privacy": {
    "controller": {},
    "purpose": "...",
    "legalBasis": {
      "type": "consent|contract|legal_obligation|public_task|legitimate_interest|other",
      "reference": "..."
    },
    "specialCategoryData": false,
    "privacyNotice": "...",
    "dataSubjectContact": "..."
  }
}
```

Falls besondere Kategorien personenbezogener Daten im Sinne von Art. 9 DSGVO erhoben werden sollen, ist dies gesondert zu kennzeichnen. Publish darf dann nur nach expliziter Bestätigung einer einschlägigen Ausnahme-/Rechtsgrundlage erfolgen.

## 6. Informationspflichten

Die Teilnehmeroberfläche muss vor Beginn transparent anzeigen oder erreichbar machen:

- Verantwortlichen;
- Zweck;
- Rechtsgrundlage;
- Kategorien verarbeiteter Daten;
- Empfänger beziehungsweise Hosting-/Auftragsverarbeitungshinweise;
- Speicherdauer;
- Betroffenenrechte;
- Kontakt;
- bei anonymer Umfrage: technische Grenzen späterer Individualrechte an der finalen Antwort mangels Zuordenbarkeit;
- Hinweis auf lokale Zwischenspeicherung;
- Ablaufdatum;
- freiwillige/obligatorische Fragen;
- Hinweis, bei anonymen Kommentaren keine identifizierenden Angaben einzutragen.

## 7. Löschkonzept

### 7.1 Teilnehmerdaten

Löschfrist separat konfigurierbar. Bei anonymer Umfrage sollen Teilnehmer-/Outboxdaten grundsätzlich früher gelöscht werden können als anonyme Ergebnisdaten.

### 7.2 Response-Daten

Persönliche Antworten werden entsprechend der konfigurierten Aufbewahrungsdauer gelöscht.

Anonyme Antworten können getrennt aufbewahrt werden, soweit ihr Inhalt tatsächlich anonym ist und der Zweck dies rechtfertigt.

### 7.3 Outbox

Outbox enthält Klartextzugänge. Sie erhält eine eigene, regelmäßig kurze Aufbewahrungsfrist. Vor Löschung ist zu beachten, dass anonyme Reminder danach nicht mehr mit demselben Link rekonstruiert werden können, sofern keine anderweitige versandseitige Kopie existiert.

### 7.4 Backups

Backup-Retention darf Löschfristen nicht faktisch unterlaufen. Backups sind zu verschlüsseln, Zugriff ist auf Administratoren des Servers zu beschränken, Restore-Prozesse müssen erneute Löschung bereits abgelaufener Datensätze berücksichtigen.

## 8. Betroffenenrechte

### 8.1 Persönliche Survey

Die Adminoberfläche soll Such-, Export-, Berichtigungs- und Löschfunktionen für Teilnehmerdaten und zuordenbare Antworten bereitstellen, soweit die jeweilige Rechtslage dies verlangt und keine gesetzlichen Aufbewahrungsinteressen entgegenstehen.

### 8.2 Anonyme Survey

Solange nur Einladung-/Accessdaten betroffen sind, sind diese personenbezogen zuordenbar. Nach endgültigem Eingang einer technisch nicht zuordenbaren Antwort kann die Anwendung eine konkrete Antwort gerade nicht mehr einem Betroffenen zuordnen. Dies muss im Datenschutztext vor Teilnahme transparent beschrieben werden.

## 9. Admin-Sicherheit

- ein Administrator;
- starkes Passwort;
- `password_hash(PASSWORD_DEFAULT)`;
- kurze Session-Lebensdauer;
- `Secure`, `HttpOnly`, `SameSite=Strict`;
- Session-Regeneration nach Login;
- CSRF-Schutz;
- keine Session-ID in URL;
- Logout löscht Session und setzt geeignete Cache-/Clear-Site-Data-Header;
- kein dauerhaftes Login-Cookie.

OWASP empfiehlt bedeutungslose, kryptographisch starke Session-IDs und sichere Cookies; PHP-eigene Sessionmechanismen sind gegenüber einer selbst erfundenen Sessionverwaltung vorzuziehen.

## 10. Teilnehmerzugang

- 256-Bit-Linktoken;
- separater individueller Passwortfaktor;
- Token im URL-Fragment;
- Passwort nur als Hash gespeichert;
- Teilnehmer-Session nach erfolgreicher Prüfung;
- Rate-Limit je Token-HMAC, nicht anhand dauerhaft gespeicherter IP-Adressen;
- nach mehreren Fehlversuchen progressive Verzögerung;
- keine Rückmeldung, ob Token oder Passwort falsch war.

## 11. Transport- und Browser-Sicherheit

HTTPS ist zwingend. Empfohlene Header:

```text
Strict-Transport-Security: max-age=31536000; includeSubDomains
Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; object-src 'none'; base-uri 'self'
X-Content-Type-Options: nosniff
Referrer-Policy: no-referrer
Permissions-Policy: camera=(), microphone=(), geolocation=()
Cache-Control: no-store
```

CSP muss an tatsächlich benötigte Icon-/Chart-Ressourcen angepasst werden. Externe CDNs sind für die produktive Teilnehmeroberfläche möglichst zu vermeiden; Pakete werden in den Vite-Build eingebunden.

## 12. Protokollierung

### 12.1 Anonyme Surveys

Kein surveybezogenes Audit-Log. Keine Ereignisse wie:

- Teilnehmer authentifiziert;
- Teilnehmer hat begonnen;
- Teilnehmer hat abgeschlossen;
- Response empfangen von X.

Der Admin sieht nur aus den Access-Entitlements beziehungsweise Response-Zahlen abgeleitete Aggregate.

### 12.2 Persönliche Surveys

Audit zulässig, aber ohne Antwortwerte. Zulässige Ereignisse:

- Survey veröffentlicht;
- Teilnehmer importiert;
- Einladung erzeugt;
- Status geändert;
- Report erzeugt;
- Löschlauf ausgeführt.

### 12.3 System-Security-Log

Kann Loginfehler, Storagefehler und Integritätsfehler protokollieren, jedoch ohne Surveyantworten und soweit möglich ohne dauerhafte IP-/User-Agent-Speicherung.

## 13. Webserver-Logs

Webserverlogs werden organisatorisch gesondert behandelt. Technisch reduziert das Fragment-Token-Konzept das Risiko, dass Einladungstoken in Request-URLs protokolliert werden. Request-Bodies mit Passwörtern oder Antworten dürfen niemals durch Application Performance Monitoring, Debug-Logging oder Reverse-Proxy-Body-Logging erfasst werden.

## 14. CSV- und Dateiverarbeitung

CSV-Import ist auf Administratoren beschränkt. Dateien:

- erhalten Größenlimits;
- werden als Daten, nicht als ausführbarer Inhalt behandelt;
- werden außerhalb öffentlich erreichbarer Pfade verarbeitet;
- verwenden serverseitig generierte temporäre Dateinamen;
- werden nach Verarbeitung gelöscht;
- Teilnehmerwerte werden beim Rendern konsequent escaped.

Diese Grundsätze entsprechen den OWASP-Empfehlungen, Uploads zu validieren, Dateinamen nicht zu vertrauen und Dateien außerhalb des Webroots zu speichern.

## 15. Integrität

- Survey-Digest nach Publish;
- JSON-Schema-Validierung vor jedem Write;
- atomare Writes;
- Locks;
- Commit-Journal bei anonymem Finalisieren;
- keine stillen Reparaturen beschädigter JSON-Dateien;
- Fehler führen fail-closed zum Abbruch;
- beschädigte veröffentlichte Survey-Datei darf nicht weiter ausgewertet werden.

## 16. Verfügbarkeitsmaßnahmen

Bei der Zielgröße sind einfache Maßnahmen ausreichend:

- limitierte Requestgröße;
- limitierte Kommentargröße;
- maximale Fragen-/Optionenzahlen;
- Timeouts;
- regelmäßige Backups;
- Recovery-Test;
- Sperren mit kontrolliertem Timeout;
- kein ungebremstes Generieren sehr großer Reports.

## 17. Datenschutz-Prüfliste vor Publish

Der Publish-Dialog zeigt mindestens:

- Verantwortlicher hinterlegt?
- Zweck hinterlegt?
- Rechtsgrundlage hinterlegt?
- Datenschutzhinweis hinterlegt?
- besondere Kategorien geprüft?
- Anonym/persönlich ausdrücklich bestätigt?
- Aufbewahrungsfristen festgelegt?
- Ablaufdatum festgelegt?
- Kommentarhinweis bei anonymer Survey gesetzt?
- Preview durchgeführt?
- Methodikwarnungen geprüft?

Ein fehlender Pflichtpunkt blockiert Publish. Reine Methodikwarnungen können vom Administrator bestätigt werden.

## 18. Grenzen echter Anonymität

Die Anwendung darf nicht mit „absoluter Anonymität“ werben. Sie gewährleistet eine technisch starke Nichtverkettbarkeit innerhalb der regulären Applikationsarchitektur. Grenzen bestehen insbesondere bei:

- selbstidentifizierenden Kommentaren;
- extrem seltenen Antwortkombinationen;
- sehr kleinen bekannten Teilnehmergruppen;
- privilegiertem Echtzeitzugriff eines Serveradministrators auf Secrets, Outbox und Dateisystem;
- externen Webserver-/Hostinglogs;
- kompromittiertem Endgerät.

Die UI und Dokumentation verwenden deshalb vorzugsweise die Formulierung „anonyme Befragung mit technisch getrennter Speicherung von Zugangs- und Antwortdaten“.

## 19. Referenzen

- DSGVO, Art. 5: Zweckbindung, Datenminimierung, Speicherbegrenzung.
- DSGVO, Art. 25: Datenschutz durch Technikgestaltung und datenschutzfreundliche Voreinstellungen.
- OWASP Session Management Cheat Sheet.
- OWASP Input Validation Cheat Sheet.
- OWASP File Upload Cheat Sheet.
- PHP Manual: `password_hash()`, `password_verify()`, `random_bytes()`, `flock()`.
