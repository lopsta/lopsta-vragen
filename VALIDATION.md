# Validierung Windows Portable v003-5x5

Stand: 2026-09-10

## Durchgeführt

- PHP-Syntaxprüfung für sämtliche Dateien unter `app/backend/` und `app/scripts/`: PASS.
- Strukturprüfung der portablen Root-Dateien und Templates: PASS.
- Frische Admininitialisierung mit PHP 8.4 NTS: PASS.
- Frischer Seed beider Testumfragen in isoliertem temporären Datenverzeichnis: PASS.
- Backend-Selbsttest: vollständig PASS.
- Anonyme Teilnehmerliste enthält keinen Individualstatus: PASS.
- Persönliche Teilnehmerliste enthält Statusinformationen: PASS.
- Testumfragen werden als veröffentlicht und offen erkannt: PASS.


## Ergänzende Validierung 5X5-Verteidigung

- JSON-Schema Draft 2020-12: PASS.
- Fachvalidator: 0 Fehler; lediglich Hinweis auf noch ausstehenden produktiven Pretest.
- Exakt 25 Kernfragen `q01` bis `q25`: PASS.
- Zwei vorgeschaltete Erfahrungsvariablen und acht bedingte Folgefragen: PASS.
- Drei synthetische Dummy-Teilnehmer/Einladungen: PASS.
- Anonyme Entitlements enthalten weder `participantId` noch `responseId`: PASS.
- Vor Testbeginn existieren keine Response-Dateien: PASS.
- Benutzerdefinierte Beschriftung optionaler Kommentarfelder wurde im Schema und Renderer ergänzt.

## Nicht in dieser Build-Umgebung ausführbar

Der Vite-Produktionsbuild konnte nicht erzeugt werden, weil die Build-Umgebung keinen Zugriff auf die npm Registry besitzt und die benötigten Pakete nicht vollständig im lokalen npm-Cache vorhanden sind. `build.ps1` führt auf dem Zielsystem `npm install` beziehungsweise `npm ci` und anschließend `npm run build` aus.

Die Windows-spezifischen PowerShell-Skripte wurden statisch geprüft. Eine native Ausführung von `nginx.exe` und `php-cgi.exe` ist in der Linux-Build-Umgebung naturgemäß nicht möglich. Das Paket enthält deshalb bewusst keine fremden Nginx-/PHP-Binaries; diese werden in die vorgesehenen Verzeichnisse entpackt.
