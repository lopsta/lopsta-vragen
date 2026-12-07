# 04 – Methodik- und Auswertungskonzept

## 1. Ziel

Der Methodik-Layer soll nicht lediglich Fragetypen technisch darstellen. Er soll den Administrator bei der Konstruktion eines methodisch belastbaren Fragebogens unterstützen und verhindern, dass statistische Verfahren ohne Bezug zum Skalenniveau oder zur Erhebungslogik verwendet werden.

Er ersetzt keine sozialwissenschaftliche Methodenkompetenz. Er implementiert überprüfbare Regeln, Warnungen und Analysegrenzen.

## 2. Methodische Grundprinzipien

Die Anwendung berücksichtigt insbesondere:

- klare und möglichst eindeutige Formulierungen;
- nur einen Gegenstand pro Frage;
- neutrale, nicht suggestive Sprache;
- überschneidungsfreie Antwortkategorien;
- soweit sachgerecht erschöpfende Antwortkategorien;
- kontrollierten Einsatz von Pflichtfragen;
- Trennung von sachlichen Nichtantwortkategorien wie „nicht anwendbar“ vom numerischen Skalenwert;
- geordnete Darstellung ordinaler Skalen;
- Randomisierung ungeordneter Antwortlisten, soweit sinnvoll;
- Beachtung von Frage- und Antwortreiheneffekten;
- thematische Abschnittsbildung;
- Pretest/Preview;
- konsistente Formulierung bei Wiederholungsmessungen.

Diese Leitlinien entsprechen der etablierten Survey-Methodik. Das 2026 aktualisierte UN-Handbuch betont die Bedeutung von Fragebogenentwicklung, Instrumentierung und Testung; CDC/NCHS verwendet kognitive Interviews zur Untersuchung des Frageverständnisses; Pew weist auf Wortlaut-, Antwortreihenfolge- und Fragefolgeeffekte hin.

## 3. Drei Ebenen des Methodik-Layers

### 3.1 Item-Ebene

Prüfungen:

- Frage ohne Fragetext;
- doppelte Antwortwerte;
- überlappende numerische Kategorien;
- unbalancierte Likert-Skala;
- fehlende Endpunktbezeichnungen;
- inkonsistente Skalenrichtung;
- Pflichtfrage plus `not_applicable`-Konflikt;
- Randomisierung einer ordinalen Skala;
- Multiple Choice ohne Auswahlgrenzen bei offensichtlich erforderlicher Begrenzung;
- zu große Matrix;
- Kommentar als Pflichtfeld;
- unzulässige automatische Auswertung von Kommentaren.

Semantische Warnungen, die nur heuristisch möglich sind:

- doppelte Fragestellung („und“/mehrere Prädikate);
- suggestive oder wertende Formulierung;
- unbestimmte Zeiträume;
- unnötige Fachsprache;
- Negationen beziehungsweise doppelte Negationen.

Solche Warnungen dürfen niemals als sicherer Befund bezeichnet werden.

### 3.2 Fragebogen-Ebene

Prüfungen:

- 30–50 Fragen als Zielkorridor, aber nicht als starre Grenze;
- Anzahl Pflichtfragen;
- Abschnittslänge;
- Zahl aufeinanderfolgender Matrizen;
- Logikzyklen;
- unerreichbare Items;
- sehr späte Filterfragen;
- sensible Fragen am Beginn;
- inkonsistente Skalenausrichtung;
- zufällige und feste Reihenfolgen;
- geschätzte Bearbeitungsbelastung;
- Ablaufdatum und Surveybeschreibung;
- Preteststatus.

### 3.3 Analyse-Ebene

Jede Frage besitzt ein Skalenniveau und einen expliziten Analyseplan. Nur kompatible Verfahren werden angeboten.

## 4. Skalenniveaus

```text
nominal
ordinal
interval_like
metric
```

`interval_like` ist für zusammengesetzte oder ausdrücklich als intervallähnlich behandelte Ratings vorgesehen. Ein einzelnes Likert-Item ist standardmäßig `ordinal`. Eine aus mehreren Items gebildete Skala kann nach ausdrücklicher Konfiguration als `interval_like` analysiert werden.

## 5. Standardauswertung nach Skalenniveau

| Skalenniveau | Standardmäßig zulässig |
|---|---|
| nominal | n, Missing, Häufigkeiten, Prozente, Modus, Kreuztabelle, Cramérs V |
| ordinal | n, Missing, Häufigkeiten, Prozente, Median, Quartile, Spearman, Kendall |
| interval_like | zusätzlich Mittelwert, Standardabweichung, CI bei expliziter Freigabe |
| metric | Mittelwert, Median, SD, Varianz, Min/Max, Quantile, CI, Pearson/Spearman |

Ein Mittelwert für ein einzelnes ordinales Likert-Item kann optional zugelassen werden, muss aber durch `treatAsInterval: true` ausdrücklich aktiviert werden. Der Report weist die methodische Entscheidung aus.

## 6. Analyseplan im Survey-Datenmodell

Beispiel:

```json
{
  "analysis": {
    "defaults": {
      "confidenceLevel": 0.95,
      "missingPolicy": "exclude_pairwise"
    },
    "questions": {
      "q12": {
        "frequencies": true,
        "percentages": true,
        "median": true,
        "mean": false
      }
    },
    "correlations": [
      {
        "id": "corr-01",
        "left": "q12",
        "right": "q14",
        "method": "spearman"
      }
    ]
  }
}
```

Die Auswertungslogik gehört damit ausdrücklich zur Survey-Spezifikation. Das ist sinnvoll, weil dadurch vor Datenerhebung festgelegt werden kann, welche Kennzahlen und Beziehungen untersucht werden sollen. Post-hoc-Auswertungen bleiben möglich, sind aber als solche im Report zu kennzeichnen.

## 7. Konstrukte und Skalen

Mehrere Items können zu einem Konstrukt zusammengefasst werden.

```json
{
  "id": "scale-digital",
  "label": "Digitale Servicezufriedenheit",
  "items": [
    {"questionId": "q12", "reverse": false},
    {"questionId": "q13", "reverse": true},
    {"questionId": "q14", "reverse": false}
  ],
  "score": {
    "method": "mean",
    "minimumAnsweredRatio": 0.8
  },
  "analysis": {
    "reliability": ["cronbach_alpha"]
  }
}
```

### 7.1 Reverse Scoring

Invertierte Items müssen ausdrücklich markiert werden. Der Methodik-Layer prüft, ob alle Items identische beziehungsweise transformierbare Wertebereiche besitzen.

### 7.2 Fehlende Werte

Pro Skala wird festgelegt:

- `complete_case`;
- `minimumAnsweredRatio`;
- keine automatische Imputation als Default.

Automatische Mittelwertimputation einzelner fehlender Items wird nicht empfohlen und daher nicht standardmäßig angeboten.

### 7.3 Reliabilität

Initial unterstützt:

- Cronbachs Alpha für explizit definierte Skalen.

Als spätere Erweiterung kann ordinales Alpha auf Basis polychorischer Korrelationen vorgesehen werden. Für die erste, schlanke PHP-Implementierung wäre dies unnötig komplex.

Reliabilität ist nicht mit Validität gleichzusetzen. Ein hoher Alpha-Wert beweist nicht, dass das intendierte Konstrukt tatsächlich gemessen wird.

## 8. Häufigkeiten und Prozentwerte

Für jede kategoriale Frage:

- absolute Zahl gültiger Antworten;
- absolute Zahl fehlender Antworten;
- Häufigkeit je Kategorie;
- Prozent bezogen auf gültige Antworten;
- optional Prozent bezogen auf alle finalen Responses.

Die Bezugsbasis wird im Report ausdrücklich angegeben.

## 9. Lage- und Streuungsmaße

Für geeignete Daten:

- Mittelwert;
- Median;
- Standardabweichung;
- Varianz;
- Minimum;
- Maximum;
- Q1/Q3;
- Interquartilsabstand.

Keine Kennzahl wird berechnet, wenn der Analyseplan sie nicht freigibt oder der Datentyp sie ausschließt.

## 10. Konfidenzintervalle

### 10.1 Proportionen

Empfohlen: Wilson-Intervall statt einfacher Wald-Näherung, insbesondere bei kleinen Stichproben.

### 10.2 Mittelwerte

t-basiertes Intervall für geeignete metrische/intervalähnliche Daten.

### 10.3 Methodikmetadaten

Survey-Metadaten enthalten:

```json
{
  "population": {
    "type": "closed_population",
    "size": 83
  },
  "sampling": {
    "type": "census"
  }
}
```

Alternativen:

```text
census
random_sample
nonprobability_sample
unknown
```

Die Engine verwendet diese Angaben nicht, um automatisch Repräsentativität zu behaupten. Der Report nennt lediglich die konfigurierte Erhebungsform und die Berechnungsmethode.

## 11. Korrelationen

Verfahren:

- Pearson für geeignete metrische/intervalähnliche Variablen;
- Spearman für ordinale oder nichtparametrisch zu behandelnde Werte;
- optional Kendall Tau als robuste Alternative bei ordinalen Daten;
- Cramérs V für nominale Kreuztabellen.

Die Korrelation wird nur berechnet, wenn sie im Analyseplan explizit definiert ist. Es gibt keine automatische Suche nach „interessanten“ Korrelationen.

## 12. Kreuztabellen

Kreuztabellen dürfen zwei ausdrücklich konfigurierte kategoriale Variablen verbinden. Sie dienen beispielsweise der Untersuchung:

`Nutzung eines Angebots × Bewertung des Angebots`

Dies ist von einer allgemeinen demografischen Teilgruppenanalyse zu unterscheiden. Das System erzeugt keine automatische Segmentierung aller Antworten nach personenbezogenen Teilnehmermerkmalen.

## 13. Gruppenvergleiche

Gruppenvergleiche sind optional und müssen im Survey-Analyseplan explizit definiert werden. Gruppierungsvariablen stammen aus Survey-Antworten, nicht automatisch aus Teilnehmerstammdaten.

Zulässige Verfahren können in einer späteren Ausbaustufe umfassen:

- Mann-Whitney-U;
- Kruskal-Wallis;
- t-Test bei ausdrücklich interval/metric behandelten Daten;
- Chi-Quadrat beziehungsweise Fisher für geeignete kategoriale Tabellen.

Bei der typischen Fallzahl unter 100 muss der Methodik-Layer vor instabilen Kleinzellen und sehr kleinen Gruppen warnen. Automatische Signifikanzinterpretationen sind ausgeschlossen.

## 14. Ranking

Auswertung:

- Häufigkeit je Rangposition;
- mittlerer Rang;
- Medianrang;
- optional Borda-ähnlicher Score, wenn im Analyseplan ausdrücklich gewählt.

Der Report muss das gewählte Scoring transparent ausweisen.

## 15. Matrixfragen

Jede Zeile ist analytisch ein Item. Zusätzlich können zeilenübergreifende Skalen gebildet werden, sofern dies vorab als Konstrukt definiert ist.

Grafische Darstellung:

- gestapelte Likert-Balken;
- Heatmap der Antwortverteilung;
- itemweiser Vergleich.

## 16. Kommentare

Kommentare:

- werden gespeichert;
- werden nicht tokenisiert, kategorisiert oder statistisch ausgewertet;
- fließen nicht in automatische Reports ein, sofern `includeComments` nicht ausdrücklich für einen rein dokumentarischen Anhang aktiviert wird;
- werden niemals durch automatische Interpretation verarbeitet.

Bei anonymer Erhebung ist vor dem Kommentarfeld ein Hinweis möglich, keine identifizierenden personenbezogenen Angaben zu verwenden.

## 17. Grafiken

Unterstützte Visualisierungen:

- Balkendiagramm;
- Säulendiagramm;
- Liniendiagramm;
- Donutdiagramm;
- Heatmap;
- Likert-Verteilung;
- Vergleichsgrafik.

Jede Grafik basiert auf demselben Canonical Report Model wie Text-/Datenexporte. Damit entstehen keine divergierenden Berechnungen.

## 18. Report-Datenlayer

Canonical Report Model:

```json
{
  "reportId": "rpt-...",
  "surveyId": "survey-anon-2026",
  "generatedAt": "2026-10-20T10:00:00+02:00",
  "methodology": {},
  "sample": {},
  "questionResults": [],
  "scaleResults": [],
  "crossTables": [],
  "correlations": [],
  "comparisons": [],
  "charts": []
}
```

Renderer:

- JSON;
- Markdown;
- XML;
- HTML.

Markdown, XML und HTML sind reine Darstellungsformen desselben Modells.

## 19. Keine automatische Interpretation

Nicht erzeugt werden Aussagen wie:

- „Die Mitglieder sind sehr zufrieden.“
- „Gruppe A ist signifikant kritischer.“
- „Daraus folgt Handlungsbedarf.“

Zulässig sind deskriptive, reproduzierbare Methodensätze:

- „47 von 63 gültigen Antworten entfielen auf Kategorie 4.“
- „Der Median beträgt 4.“
- „Spearman ρ = 0,42; n = 58.“

Auch die Bezeichnung „signifikant“ sollte nur als statistisches Resultat in Tabellen erscheinen, nicht als automatische inhaltliche Deutung.

## 20. Methodik-Prüfstatus

Die Prüfung liefert:

```text
ERROR
WARNING
INFO
```

`ERROR` verhindert Publish, etwa:

- ungültige Survey-Logic;
- Frage ohne Antwortoptionen;
- Analyseverfahren passt technisch nicht zum Datentyp;
- Scale verweist auf nicht existente Items.

`WARNING` darf der Administrator bewusst akzeptieren, etwa:

- Mittelwert eines einzelnen ordinalen Likert-Items;
- sehr lange Matrix;
- fehlende neutrale Kategorie;
- viele Pflichtfragen.

`INFO` dokumentiert Empfehlungen.

## 21. Pretest

Der Preview-Modus erhält eine methodische Checkliste:

- Verständlichkeit;
- Antwortoptionen vollständig;
- Antwortoptionen überschneidungsfrei;
- Filterlogik korrekt;
- Layout mobil nutzbar;
- Zeitbedarf plausibel;
- sensible Fragen angemessen platziert;
- Skalenanker verständlich;
- Kommentare tatsächlich nur ergänzend.

Die Anwendung kann Testläufe technisch unterstützen; kognitive Interviews oder fachliche Pretests bleiben organisatorische Verfahren außerhalb der Software.

## 22. Referenzen

- United Nations Statistics Division, *Handbook of Surveys on Households and Individuals: Foundations and Emerging Approaches*, Chapter 4, 2026.
- CDC/NCHS CCQDER, *Question Evaluation* und *Cognitive Interviewing*.
- Pew Research Center, *Writing Survey Questions*.
- Sullivan/Garcia, *Analyzing and Interpreting Data From Likert-Type Scales*, J Grad Med Educ. 2013.
- Literatur zur Reliabilitätsanalyse: Cronbachs Alpha als verbreitetes Maß interner Konsistenz; bei ordinalen Items sind alternative ordinale Reliabilitätsmaße methodisch erwägenswert.
