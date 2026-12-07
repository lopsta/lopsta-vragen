# Survey System Windows Portable v003-5x5

Portable Windows-Fassung des Survey-Systems mit React/Vite-Frontend, PHP-FastCGI-Backend und Nginx. Es wird keine Datenbank verwendet. Alle produktiven Daten werden als JSON-Dateien unter `data/` gespeichert.

## Ziel

Der gesamte Ordner kann zwischen Laufwerken und Verzeichnissen verschoben werden. Persistente absolute Laufwerkspfade werden vermieden. Bei jedem Start erzeugt `start.ps1` aus dem aktuellen `$PSScriptRoot` eine frische Nginx- und PHP-Laufzeitkonfiguration.

## Verzeichnisstruktur

```text
survey-system-windows-portable-v003-5x5/
├── nginx/
│   └── PUT-NGINX-HERE.txt
├── php/
│   └── PUT-PHP-HERE.txt
├── app/
│   ├── backend/
│   ├── frontend/
│   ├── scripts/
│   ├── schemas/
│   └── testdata/
├── data/
├── config/
│   ├── server.json
│   ├── survey.php.example
│   ├── nginx.conf.template
│   ├── php.ini.template
│   └── common.ps1
├── runtime/
├── logs/
├── init.ps1
├── start.ps1
├── stop.ps1
├── restart.ps1
├── status.ps1
├── build.ps1
└── test.ps1
```

## Voraussetzungen

1. Windows 10/11 oder Windows Server.
2. PowerShell 5.1 oder neuer.
3. Nginx/Windows ZIP von `https://nginx.org/en/download.html`.
4. PHP 8.4 x64 Non Thread Safe ZIP von `https://windows.php.net/download/`.
5. Microsoft Visual C++ Redistributable, soweit PHP dies auf dem Zielsystem benoetigt.
6. Node.js >= 22.12 nur fuer den einmaligen Vite-Produktionsbuild.

## Schritt 1: Nginx einlegen

Den Inhalt des Nginx-Windows-ZIP direkt nach `nginx/` entpacken. Danach muss existieren:

```text
nginx\nginx.exe
nginx\conf\mime.types
```

## Schritt 2: PHP einlegen

Den Inhalt des PHP-x64-NTS-ZIP direkt nach `php/` entpacken. Danach muss existieren:

```text
php\php.exe
php\php-cgi.exe
php\ext\
```

Test:

```powershell
.\php\php.exe -v
```

## Schritt 3: Initialisieren

```powershell
Set-ExecutionPolicy -Scope Process Bypass
.\init.ps1
```

`init.ps1` erledigt:

- Pruefung von Nginx und PHP;
- Anlage aller Daten- und Runtime-Verzeichnisse;
- Erzeugung zweier kryptographischer Secrets;
- einmaligen Vite-Build, falls `app/public/index.html` noch fehlt;
- Anlage/Aktualisierung des lokalen Admin-Accounts;
- Installation der beiden technischen Testumfragen sowie der produktnahen Umfrage `5X5-Verteidigung` mit drei synthetischen Dummy-Teilnehmern und anonymen Einladungszugängen.

Der Adminname ist standardmaessig `admin`. Das Passwort wird interaktiv abgefragt und muss mindestens 12 Zeichen besitzen.

Optional:

```powershell
.\init.ps1 -NoDemo
.\init.ps1 -No5x5Survey
.\init.ps1 -SkipBuild
.\init.ps1 -AdminUser surveyadmin
```

`-ForceSecrets` darf bei einer produktiv genutzten Installation **nicht** verwendet werden, weil bestehende Einladungstokens dadurch unbrauchbar werden koennen.

## Schritt 4: Starten

```powershell
.\start.ps1
```

Standardadressen:

```text
Web:   http://127.0.0.1:8080
Admin: http://127.0.0.1:8080/admin/login
API:   http://127.0.0.1:8080/api/health
```

Der Server ist standardmaessig nur vom lokalen Rechner erreichbar.

## Server steuern

```powershell
.\status.ps1
.\stop.ps1
.\restart.ps1
.\test.ps1
```

`stop.ps1` beendet Nginx geordnet mit `-s quit` und anschliessend nur den anhand seiner PID zu dieser Installation gehoerenden PHP-CGI-Prozess.

## Servereinstellungen

`config/server.json`:

```json
{
  "httpHost": "127.0.0.1",
  "httpPort": 8080,
  "fastCgiHost": "127.0.0.1",
  "fastCgiPort": 9000,
  "baseUrl": "http://127.0.0.1:8080",
  "requireHttps": false
}
```

Fuer einen anderen lokalen Port muessen `httpPort` und `baseUrl` konsistent geaendert werden.

Die Einstellung `httpHost: 127.0.0.1` verhindert Zugriffe aus dem LAN. Fuer einen echten Internetbetrieb ist eine gesonderte HTTPS-Konfiguration erforderlich; die portable Default-Konfiguration sollte dafuer nicht unveraendert eingesetzt werden.

## Frontend neu bauen

Nach Aenderungen unter `app/frontend/`:

```powershell
.\build.ps1
.\restart.ps1
```

Der Produktionsbuild wird nach `app/public/` geschrieben. Node.js ist danach fuer den laufenden Server nicht erforderlich.

## Testumfragen

Die Vorlagen befinden sich unter `app/testdata/`. Bei der Standardinitialisierung installiert `init.ps1`:

- `survey-anon-2026`: anonyme Testbefragung;
- `survey-personal-2026`: persoenliche Testbefragung;
- `survey-5x5-verteidigung`: anonyme Befragung **5X5-Verteidigung** mit 25 Kernfragen, Erfahrungsfiltern und bedingten Folgefragen.

Für `5X5-Verteidigung` werden drei klar synthetische Dummy-Teilnehmer angelegt. Ihre Stammdaten dienen nur der Einladung. Die anonymen Entitlements enthalten keine `participantId`, und die finalen Antworten sind technisch nicht mit den Einladungsdaten verknüpft. Die erzeugten Testzugänge stehen in `app/5X5-CREDENTIALS.md`.

Eine bereits initialisierte Installation kann die Umfrage nachträglich mit folgendem Befehl ergänzen:

```powershell
.\install-5x5.ps1
```

Die erzeugten Demo-Einladungen und Passwoerter werden nach dem Seed in `app/DEMO-CREDENTIALS.md` abgelegt. Diese Datei ist nur fuer Tests vorgesehen und muss vor einem produktiven Einsatz geloescht werden.

## Datenschutz und Portabilitaet

- Nginx-Access-Logging ist standardmaessig deaktiviert.
- Antwortdaten liegen nicht unter dem Webroot.
- Anonyme finale Antworten enthalten keine Teilnehmer-ID, keinen Einladungstoken, keine IP-Adresse und keinen User-Agent.
- Der Einladungstoken wird im URL-Fragment `#t=...` transportiert und gelangt dadurch nicht als Teil des HTTP-Requestpfads an Nginx.
- `config/survey.php` enthaelt geheime kryptographische Werte. Diese Datei sichern und nicht veroeffentlichen.

## Backup

Fuer eine vollstaendige Wiederherstellung mindestens sichern:

```text
data\
config\survey.php
```

Ohne denselben `invitationPepper` koennen bestehende Einladungslinks unbrauchbar werden.

## Fehlerdiagnose

```text
logs\nginx-error.log
logs\php-error.log
logs\php-cgi-stdout.log
logs\php-cgi-stderr.log
```

Konfigurationscheck von Nginx erfolgt bei jedem `start.ps1` automatisch vor dem eigentlichen Start.
