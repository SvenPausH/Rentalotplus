# Changelog

Alle wichtigen Änderungen an Rentalot Plus. Die Versionsnummer entspricht dem Git-Tag (Version 22.10 = Tag `v22.10`).

## 22.33 – 29.12.2026

- Neue Benutzer-E-Mail **Variablen-Übersicht** (Deutsch und Englisch). In einer Buchung unter **E-Mail** ausgewählt, zeigt sie alle Variablen nach Themen geordnet, mit Erklärung und dem Ergebnis für diese Buchung. Die Installation legt sie einmal an. Gelöschte oder geänderte Übersichten fasst ein Update nicht an.
- Mit einem Ausrufezeichen wird eine Variable nicht ersetzt, sondern ihr Name angezeigt: `%!T_NAME%` ergibt `%T_NAME%`.
- `%T_ANREDE%` fehlte in der Variablenliste der Text-Vorlagen.
- Neue Einstellung **Konfiguration → Allgemein → Kopie an Admin vorausgewählt**: Beim Senden einer E-Mail aus einer Buchung steht „Kopie an Admin“ dann gleich auf Ja.
- `%T_EXTRAS%`: Die Spalte für den Betrag ist breiter, die für die Anzahl schmaler. Der Betrag wird nicht mehr umbrochen.

## 22.32.2 – 28.12.2026

- Eine Kostenaufstellung wie im Mietvertrag ist jetzt auch in E-Mails möglich: In Text-Vorlagen wiederholt sich eine Tabellenzeile mit `%T_ITEM_NAME%` und `%T_ITEM_PRICE%` für jedes Extra und für die Kurtaxe. Vorhandene Vorlagen mit `%T_EXTRAS%` funktionieren weiter.
- `%T_TOURIST_TAX_DETAIL%` endete mit einem überflüssigen Komma. Das ist behoben.
- Handbuch: Die Anrede heißt `%T_ANREDE% %T_SALUTATION%`. Mit `%T_SURNAME%` dahinter stand der Nachname doppelt.

## 22.32.1 – 28.12.2026

- Bei den Auswahllisten auf der Seite **Dokumente** einer Buchung und bei den ODT-Vorlagen fehlte der Pfeil. Es war nicht zu erkennen, dass es mehrere Vorlagen gibt. Jetzt sehen sie aus wie die anderen Auswahllisten.

## 22.32 – 28.12.2026

**Kurtaxe nach Saison und Objekt**
- Neue Seite **Konfiguration → Kurtaxe-Regelungen**: beliebig viele Saisonzeiten mit Tag, Monat und optionalem Jahr, auch über den Jahreswechsel. Eine Zeile mit Jahr hat Vorrang. So lassen sich neue Sätze schon vorher eintragen.
- Eigene Sätze für Erwachsene, Ermäßigte, Kinder und Babys, ein Betrag pro Buchung oder ein Prozentsatz vom Mietpreis.
- Die Zählweise ist einstellbar: pro Nacht, pro Tag mit An- und Abreisetag, pro Tag ohne Anreisetag oder einmalig pro Aufenthalt. Dazu Höchstzahl der Tage und freie Personen.
- Eine Regelung gilt für alle oder für bestimmte Objekte. Die für ein bestimmtes Objekt hat Vorrang.
- Eingeschaltet wird das unter **Konfiguration → Steuer** mit der Berechnungsgrundlage „Nach Saison und Objekt“. Ohne diese Einstellung bleibt die Kurtaxe wie bisher. Vorhandene Buchungen ändern sich nicht.
- Neues Feld „davon ermäßigt“ in der Buchung. Auf Wunsch erscheint es mit eigenem Hinweistext auch im Anfrageformular und in der Online-Buchung. Beim Umwandeln einer Anfrage wird es übernommen.

**Mietvertrag und Buchungsbestätigung aus eigenen ODT-Vorlagen**
- Neue Seite **Konfiguration → Dokumentvorlagen (ODT)**: Vorlagen aus LibreOffice Writer (ODT oder OTT) hochladen, mit eigenem Briefkopf, eigener Schrift und Unterschrift. Ein Muster lässt sich dort herunterladen.
- In der Buchung füllt **Dokumente → Dokument aus Vorlage** die gewählte Vorlage aus und lädt sie herunter. In LibreOffice wird daraus ein PDF.
- Die Vorlagen verwenden dieselben Variablen wie die E-Mails, auch `{ … }` für Text, der nur bei Bedarf erscheint.
- Eine Tabellenzeile mit `%T_ITEM_NAME%` und `%T_ITEM_PRICE%` wiederholt sich für jedes Extra und für die Kurtaxe. Die Kurtaxe erscheint ausführlich oder in einer Zeile.
- Der Dateiname ist je Vorlage einstellbar, mit Text und Variablen.
- Die Schaltfläche **Dokumente** gibt es in der Buchung jetzt auch ohne Dokumentenordner.

**Extras**
- Neues Feld **Text zum Preis**, zum Beispiel „pro Hund“ oder „pro Garnitur“. Der Text steht statt des Preis-Typs hinter dem Preis und ist übersetzbar. Ohne Text bleibt die Anzeige wie bisher. Auf die Berechnung hat er keinen Einfluss.
- Neuer Preis-Typ **einmalig**: Der Preis bleibt gleich, egal wie groß die Menge ist. Damit lässt sich zum Beispiel eine Zusatzreinigung mit Hund pauschal abrechnen und trotzdem die Zahl der Hunde angeben.
- Neues Feld **Bei den Gästen mitzählen**, zum Beispiel „Hund|Hunde“, für die Variable `%T_GUESTS%`.
- Neues Feld **Im Finanzbericht als Kurtaxe zählen**. Wer die Kurtaxe bisher über ein Extra abgerechnet hat, stellt es dort auf Ja. Dann stimmen auch die Berichte über frühere Buchungen.

**Variablen für E-Mails und Vorlagen**
- Neu: `%T_GUESTS%` („4 Personen und 2 Hunde“), `%T_NIGHT_PRICE%` (Preis pro Nacht), `%T_INITIAL%` („S.“) und `%T_NUM_REDUCED%` (Zahl der Ermäßigten).
- Datumsvariablen können ein eigenes Format haben, zum Beispiel `%T_START_DATE:d.m.Y%`.
- Text in `{ … }` blieb bei einem Betrag von 0 stehen, wenn das Währungszeichen mit einem Unterstrich für das Leerzeichen eingetragen ist („_€“). Das ist behoben.

**Finanzbericht und Finanz-Balkendiagramm**
- Der Finanzbericht und sein Export haben eine eigene Spalte **Kurtaxe**. Sie zählt zum Gesamtbetrag, aber nicht zum Gewinn, weil sie an die Gemeinde abgeführt wird. Bisher fehlte die Kurtaxe aus der Buchung im Bericht ganz.
- Die Summenzeile galt nur für die angezeigte Seite. Jetzt gilt sie für den ganzen gewählten Zeitraum.
- Das Balkendiagramm zeigt bei mehreren Objekten je Jahr einen eigenen Balken für jedes Objekt, mit Legende. So lassen sich die Objekte und die Jahre vergleichen.
- Der Zeitraum muss für das Balkendiagramm nicht mehr mindestens 365 Tage umfassen. Eine Buchung zählt dort in dem Jahr, in dem sie anfängt.

**Weitere Berichte**
- Reinigungsbericht: neue Spalte **Personen**, in der Erwachsene, Kinder und Babys aus der Buchung zusammengezählt sind. Ein eigenes Extra für die Personenzahl ist dafür nicht mehr nötig.
- Extras-Balkendiagramm: Bei der Auswertung nach Beträgen erscheint auch die Kurtaxe.
- Die Auswahl „Buchungen und Anfragen“ (bisher „Alle“) enthielt auch stornierte Buchungen. Jetzt zeigt sie nur reservierte, gebuchte und abgeschlossene Buchungen und die Anfragen. Das betrifft das Extras-Balkendiagramm, den Quellenbericht, das Quellen-Tortendiagramm und die Buchungsübersicht.
- Zeitplan-Bericht: Im Export fehlte der Buchungsstatus. Im Bericht fehlte die Markierung für An- und Abreise am selben Tag, wenn keine Buchung Extras hatte. Beides ist behoben.
- Bei den Berichten mit einer Mindestdauer zählt der letzte Tag jetzt mit. Bisher wurde zum Beispiel der 1. bis 30. November als 29 Tage abgelehnt.
- Ein Apostroph im Namen eines Objekts oder Extras verhindert die Anzeige der Diagramme nicht mehr.

**Beträge und Zahlen im Backend**
- Beträge und Stückzahlen stehen in den Listen und Berichten rechtsbündig untereinander, auch die Spaltenköpfe.
- Alle Berichte verwenden das eingestellte Währungsformat. Bisher standen Beträge teilweise in englischer Schreibweise, und ein Unterstrich im Währungszeichen erschien als „_“.
- Bei der Währung steht jetzt am Feld **Symbol**, dass ein Unterstrich ein Leerzeichen ergibt.
- In der Buchungsliste fehlte die Kurtaxe im Gesamtbetrag.

## 22.31 – 26.12.2026

**Anfrageformular: Kontaktdaten, Personen und Extras**
- Neuer Reiter **Konfiguration → Anfrageoptionen → Kontaktdaten und Extras**: Telefon, Straße, PLZ, Ort und Land lassen sich einzeln als „nicht angezeigt“, „optional“ oder „erforderlich“ einstellen, dazu die Zahl der Personen und die Auswahl der Extras. Nach dem Update ist alles ausgeschaltet, das Formular bleibt also zunächst unverändert.
- Neue Einstellung **Im Anfrageformular** bei jedem Extra (Konfiguration → Extras): „Auswählbar“, „Nur anzeigen“ oder „nicht angezeigt“. Bei „Nur anzeigen“ sieht der Gast Name, Beschreibung und Preis mit dem Hinweis „wird von uns berechnet“, kann aber keine Menge eingeben. Nach dem Update sind alle Extras „Auswählbar“.
- Telefonnummern und Adressen werden wie bei der Online-Buchung geprüft, ebenso die Höchstzahl der Personen und die Mindest- und Höchstmengen der Extras.
- Die Angaben stehen in der Anfrage-Mail (`%T_B_DETAILS%`) und in der Anfrage im Backend. Beim Umwandeln in eine Buchung landen sie in den richtigen Feldern. Extras, die der Gast nicht auswählen konnte, bekommen dabei ihren Standardwert.

**Extras in Buchungen**
- Bei einer neuen Buchung im Backend und beim Umwandeln einer Anfrage ist der Standardwert der Extras jetzt eingetragen, zum Beispiel 1 bei der Endreinigung. Bisher stand dort immer 0. Extras, die nur für bestimmte Objekte gelten, richten sich nach dem gewählten Objekt.
- Schlägt das Speichern einer neuen Buchung fehl oder wird der Zahlungsplan neu berechnet, bleiben die eingetragenen Extras erhalten.
- Wird die Menge eines Extras auf 0 gesetzt, entfernt „Preise anzeigen“ auch seinen Preis.
- Beim Umwandeln werden die Extras auch dann berechnet, wenn es für den Zeitraum noch keinen Mietpreis gibt.

**Benutzerdefinierte Felder und Umlaute**
- Eine Liste, die nur aus Zahlen besteht (zum Beispiel `0,1,2,3`), lässt sich jetzt speichern. Bisher erschien „Ungültig: Listenelemente“.
- Beschriftungen von benutzerdefinierten Feldern, Nachrichtenfeld und Captcha dürfen jetzt 150 statt 60 Zeichen lang sein.
- Längere Texte wurden nach Bytes statt nach Zeichen gekürzt. Fiel die Grenze in einen Umlaut, meldete die Datenbank „Incorrect string value: '\xC3'“ und speicherte nicht. Das ist überall behoben, wo Rentalot Plus Texte kürzt, auch bei Namen und Buchungsreferenz.
- iCal-Export mit Initialen: Namen, die mit einem Umlaut beginnen, ergaben ein ungültiges Zeichen im Kalender.
- Texte ohne lateinische Buchstaben, zum Beispiel eine Nachricht auf Ukrainisch oder Griechisch, werden nicht mehr als „Ungültig“ abgelehnt.

**Datenschutz**
- Beim Anonymisieren alter Anfragen werden jetzt auch Nachricht, benutzerdefinierte Textfelder, Telefon, Straße und PLZ geleert. Bisher blieben Adressen in diesen Texten stehen. Das gilt auch für schon anonymisierte Anfragen, sofern die Frist eingeschaltet ist.

## 22.30 – 25.12.2026

**Neue Datumsauswahl ohne jQuery UI**
- Die Datumsauswahl im Frontend und im Backend ist jetzt eine eigene, kleine Komponente (`rp_datepicker.js`, `rp_datepicker.css`). Das veraltete jQuery UI ist nicht mehr im Paket; der alte Ordner `media/com_rentalotplus/js/jquery` wird beim Update gelöscht.
- Belegte Tage, frühestes Datum, Datumsformate, erster Wochentag, Größe und die acht Farben aus der Konfiguration funktionieren wie bisher.
- Bedienung mit der Tastatur: Pfeil nach unten öffnet die Auswahl, Pfeiltasten wechseln den Tag, Bild auf/ab den Monat (mit Umschalt das Jahr), Eingabe wählt, Esc schließt.
- Achtung: Eigenes CSS für die alte Datumsauswahl (`.ui-datepicker`, `#ui-datepicker-div`) wirkt nicht mehr. Farben lassen sich über CSS-Variablen anpassen, ein Beispiel steht im Handbuch.
- `rp_front.js` wird nach einem Update nicht mehr aus dem Browser-Cache geladen.

**Preise**
- Tage, für die das Objekt schon einen Preis hat, sind in der Datumsauswahl ausgegraut (Hinweis „Preis vorhanden“). Ist das Datumsfeld leer, öffnet sie sich beim ersten Tag ohne Preis.
- Gebuchte Tage sperren die Datumsauswahl beim Bearbeiten eines Preises nicht mehr.
- Umschloss ein neuer, kopierter oder bearbeiteter Preis einen vorhandenen vollständig, wurde das nicht bemerkt, und es gab für dieselben Tage zwei Preise. Jetzt erscheint auch dann die Fehlermeldung.

**Anfrageformular**
- Bei einem Fehler steht oben im Formular, welche Felder betroffen sind und warum. Die Seite springt zu dieser Meldung. Wer schnell korrigiert und erneut sendet, wird nicht mehr vom Spam-Schutz abgelehnt.
- Nach dem Absenden springt die Seite zur Bestätigung. Sie ist auffälliger gestaltet.
- Neue Standardvorlage für den Anfragebestätigungstext mit Name, Objekt und Reisedaten, auf Deutsch oder Englisch. Sie gilt für Neuinstallationen, vorhandene Vorlagen bleiben unverändert. Ist die Vorlage leer, sieht der Gast diesen Standardtext, und die Anfrage-Mail an den Vermieter enthält einen Hinweis.
- Kann die Mail an den Vermieter nicht gesendet werden, sieht der Gast trotzdem die Bestätigung, denn die Anfrage ist gespeichert. Im Backend erscheint eine Warnung, bis die Liste der Anfragen geöffnet wird.
- Die Angaben des Gastes werden als Formulardaten (POST) statt in der Adresse (GET) gesendet. Name, E-Mail und Nachricht stehen damit nicht mehr im Protokoll des Webservers.

**Buchungsdokumente sind besser geschützt**
- Der Dokumentenordner wird gegen direkte Aufrufe gesperrt (`.htaccess`), wenn er nur Buchungsdokumente enthält. Sonst erscheint eine Warnung. Neuinstallationen bekommen einen Ordner mit zufälligem Namen.
- Der Link zu „Meine Buchung“ wird für neue Buchungen mit einem sicheren Zufallsgenerator erzeugt. Vorhandene Links funktionieren weiter.

**CSS-Dateien und Text-Vorlagen**
- Reihenfolge auf der Website: `rp_datepicker.css`, `rentalotplus_base.css`, aktive CSS-Datei. Das eigene CSS hat damit immer Vorrang.
- Die mitgelieferten CSS-Dateien, die Rentalot Plus braucht, sind gegen Löschen und Überschreiben geschützt, jetzt auch `rp_datepicker.css` und `rentalotplus_dark.css`. Der Löschen-Knopf bleibt grau, solange eine davon ausgewählt ist, ebenso bei System-Vorlagen.

**Weitere Fehler behoben**
- Wer im Backend eine Buchung öffnet, die es nicht mehr gibt, landet mit einer Meldung in der Buchungsliste statt auf einer Fehlerseite. Das gilt auch für die Seiten „E-Mail“ und „Dokumente“ der Buchung.
- Beim Öffnen einer CSS-Datei meldete der Joomla-Editor einen JavaScript-Fehler.

**Altlasten entfernt**
- `test.css`, `kopieren_rentalotplus_base.css` und `OLD_com_rentalotplus.css` sind nicht mehr im Paket. Das Update löscht sie auch auf der Website, außer eine davon ist aktiv oder wurde geändert.
- 45 nicht mehr verwendete Bilder und die alte Icon-Schrift `rp-icons` sind nicht mehr im Paket. Auf vorhandenen Websites bleiben sie liegen, weil eigene CSS-Dateien, Vorlagen oder Objekt-Eigenschaften sie noch verwenden könnten.

**Dokumentation**
- Handbuch und User Guide erklären die Reihenfolge der CSS-Dateien, das Anlegen einer eigenen CSS-Datei und den Schutz der mitgelieferten Dateien. Ergänzt oder berichtigt: Preise anlegen, Anfragebestätigung, Dokumente und Arten von Text-Vorlagen.

## 22.29.1 – 25.12.2026

**Anfrageformular: Anfragen werden wieder angenommen**
- Seit Version 22.03 lehnte der Spam-Schutz jede Anfrage mit „Die Anfrage konnte nicht gesendet werden“ ab, weil er den Zeitstempel des Formulars nicht fand.
- War die Captcha-Einstellung in der Datenbank leer statt „Keine“, wurde ein Captcha geprüft, das gar nicht angezeigt wird.

## 22.29 – 23.12.2026

**Preis-Import löscht keine angrenzenden Preise mehr**
- Beim Import eines Teilzeitraums wurde auch der Preis gelöscht, der direkt am letzten Abreisetag der Datei beginnt. Er bleibt jetzt erhalten.
- Ein vorhandener Preis, der den ganzen importierten Zeitraum umfasst und darüber hinausgeht, blieb bisher stehen, sodass es für dieselben Tage zwei Preise gab. Er wird jetzt ersetzt. Für die Tage außerhalb der Datei gibt es danach keinen Preis („Fehlende Tage prüfen“ zeigt sie an).

## 22.28 – 23.12.2026

**Preise: Kommentar im Export und Import**
- Der Preis-Export enthält jetzt den Kommentar (neue letzte Spalte „Comment“). Der Import liest ihn ein und zeigt ihn in der Vorschau. Bisher gingen Kommentare beim Import verloren, weil er die vorhandenen Preise im Zeitraum ersetzt.
- Dateien ohne diese Spalte werden weiter importiert. Achtung: Die Preise im Zeitraum haben danach keinen Kommentar mehr.
- Umlaute: Die Export-Datei ist als UTF-8 gekennzeichnet, damit Excel sie richtig anzeigt.

## 22.27 – 23.12.2026

**Menüpunkt der Danalock-Erweiterung**
- Bei einem Update von Rentalot Plus bleibt der Menüpunkt der Danalock-PIN-Verwaltung im Joomla-Menü jetzt unter „Rentalot Plus“. Bisher rutschte er auf die oberste Ebene.

## 22.26 – 23.12.2026

**iCal-Export genauer nach Standard (RFC 5545)**
- Beim Export mit An- und Abreisezeit enthält die Datei jetzt die Definition der Zeitzone (`VTIMEZONE`). Ist in Joomla UTC eingestellt, stehen die Zeiten als UTC-Zeiten in der Datei.
- Der Zeitstempel `DTSTAMP` ist jetzt wirklich UTC. Bisher stand dort die Ortszeit, je nach Jahreszeit ein bis zwei Stunden in der Zukunft.

## 22.25 – 23.12.2026

**Icons besser erkennbar**
- … (Text aus beta1)

**Neue Icons**
- … (Text aus beta2)

## 22.25-beta2 – 22.12.2026 (Testversion)

**Neue Icons**
- Energiepauschale zeigt jetzt Steckdose und Stecker statt eines Blitzes, Handtücher zwei Handtücher an einer Stange statt eines Kleiderbügels, Bettwäsche Kopfkissen und Bettdecke. Dateinamen bleiben gleich (`energy.png`, `towels.png`, `bed-linen.png`), zugeordnete Icons ändern sich nach dem Update von selbst.
- Neues Icon Wohnmobil / Stellplatz (`motorhome.png`) in allen fünf Stilen.

## 22.25-beta1 – 22.12.2026 (Testversion)

**Icons besser erkennbar**
- Die Symbole der Icon-Sätze sind größer (104 statt 80 von 128 Pixeln), Rahmen und Eckenrundung schmaler, und alle Stile nutzen die gefüllten Varianten der Symbole. Bei der Anzeige in 24 oder 32 Pixeln sind sie dadurch deutlich besser zu erkennen. Dateinamen und Ordner bleiben gleich, zugeordnete Icons ändern sich nach dem Update von selbst.

## 22.24 – 22.12.2026

**Update-Kanal für Testversionen**
- Neue Option **Konfiguration → Allgemein → Updates → Update-Kanal**: „Nur stabile Versionen“ (Standard) oder „Testversionen“. Mit Testversionen trägt Rentalot Plus eine zweite Update-Quelle in Joomla ein (`updates-test.xml` im Branch `update-feed`); Joomla bietet dann die jeweils neueste Version an, Testversion oder stabile Version. Beim Zurückschalten wird die Quelle samt gefundener Updates wieder entfernt.
- Die Seite „Über“ zeigt als neueste Version die des gewählten Kanals.
- Release-Workflow: Tags wie `v22.24-beta1` oder `v22.24-rc1` (alpha, beta, rc) erzeugen ein Pre-release auf GitHub. Es erscheint nicht unter „latest“ und damit nicht im stabilen Kanal. Jeder Tag aktualisiert den Test-Kanal, eine ältere Version ersetzt dort keine neuere. Die Versionsprüfung nutzt jetzt `version_compare()` von PHP. Die Release-Notizen einer stabilen Version reichen bis zur vorigen stabilen Version.

## 22.23 – 22.12.2026

**Neue Icons in fünf Farbstilen**
- 77 einheitliche Icons für Ferienunterkünfte unter `media/com_rentalotplus/iconsets/`, jeweils in den Stilen Grau (`grey`), Weiß (`white`), Bunt (`colour`), Pastell (`pastel`) und Dunkel (`dark`). Neu sind unter anderem Wallbox, Codeschloss, Self-Check-in, Whirlpool, Sauna, gemauerter Grillkamin, Eierkocher, Toaster, Liegen, Bootsanleger, Stand-up-Paddling, Hundestrand, LAN-Anschluss, Rauchmelder, Energiepauschale und Kurtaxe. `ICONS.txt` im Ordner listet alle Dateien mit Motiv.
- Grundlage sind Material Symbols (Google) und Material Design Icons (Pictogrammers), beide unter der Apache-Lizenz 2.0, dazu einige eigene Zeichnungen. Lizenz und Herkunft stehen in `NOTICE.txt` und `LICENSE-Apache-2.0.txt` im selben Ordner.
- Die Bildauswahl bei Eigenschaften und Extras öffnet jetzt den Ordner `iconsets`.
- Die alten Icons (`icons`, `attributes`, `extras`) sind nicht mehr im Paket, weil ihre Herkunft nicht belegt ist. Auf bestehenden Installationen bleiben sie erhalten: Ein Update löscht sie nicht, bereits zugeordnete Icons werden weiter angezeigt und lassen sich in der Bildauswahl über den übergeordneten Ordner weiter auswählen.
- Der Generator für die Icons liegt unter `tools/iconsets/` und wird nicht mit ausgeliefert.

## 22.22 – 20.12.2026

**Neuaufbau des Kalenders nach Änderungen nur noch auf Wunsch**
- Neue Option **Konfiguration → Allgemein → Kalender-Beschleunigung → Nach Änderungen sofort neu aufbauen**, Standard „Nein“. Dann aktualisiert nur noch das stündliche MySQL-Event die Zwischentabelle, ohne Event der Kalender selbst, wenn sie älter als 60 Minuten ist. Speichern und Löschen von Buchungen und Preisen lösen keinen Neuaufbau mehr aus. Neue Buchungen erscheinen im Kalender spätestens nach einer Stunde.
- Mit „Ja“ wird wie in 22.21 nach jeder Änderung im Backend neu aufgebaut, unter PHP-FPM oder LiteSpeed im Hintergrund.
- Die Statusmeldungen zur Kalender-Beschleunigung nennen den Neuaufbau nach Änderungen nicht mehr pauschal.

## 22.21 – 20.12.2026

**Speichern ohne Wartezeit, schnellerer Kalender-Zwischenspeicher**
- Nach dem Speichern einer Buchung oder eines Preises wartet die Seite nicht mehr auf den Neuaufbau des Kalender-Zwischenspeichers (Kalender-Beschleunigung). Läuft PHP als FastCGI (PHP-FPM) oder unter LiteSpeed, bekommt der Browser zuerst die Antwort und der Zwischenspeicher wird danach aufgebaut. Ohne diese Möglichkeit wird er wie bisher sofort aufgebaut. Das Trace zeigt die Dauer als „calendar cache rebuilt in the background“.
- Die Abfrage hinter dem Kalender verbindet Preise und Buchungen jetzt direkt statt über eine Zwischenabfrage. Neue Indizes auf `#__rentalot_plus_prices (unit_id, date_from)` und `#__rentalot_plus_bookings (unit_id, date_to, date_from, state)` werden beim Update angelegt. Im Test mit rund 5600 Preisen und 1600 Buchungen sank die Dauer von 0,47 auf 0,09 Sekunden, das Ergebnis ist Zeile für Zeile gleich.
- Payage gibt es nicht mehr. Ist es nicht installiert, legt das Update leere Tabellen `#__payage_payments` und `#__payage_accounts` an. Dadurch erscheint beim Öffnen einer Buchung kein Datenbankfehler mehr im Trace und der Export der Payage-Daten läuft ohne Fehler durch. Ein installiertes Payage behält seine eigenen Tabellen.

## 22.20 – 20.12.2026

**Trace, Export und Seite „Über“**
- Die Trace-Datei hat jetzt einen zufälligen Namen (`trace_<32 Zeichen>.txt`), der beim Einschalten neu erzeugt wird. Vorher lag sie unter dem festen, erratbaren Namen `trace.txt` öffentlich im Ordner `components/com_rentalotplus/`. Beim Ausschalten werden alle Trace-Dateien gelöscht, auch eine alte `trace.txt`.
- Export: Die Zuordnung der Eigenschaften zu den Objekten (`#__rentalot_plus_unitattributes`) und die Synchronisationsaufgaben (`#__rentalot_plus_sync`, iCal und CardDAV) wurden wegen eines Tippfehlers nicht exportiert. Sie sind jetzt in den Vermietungsdaten enthalten.
- Seite „Über“: Das Feld „Kauf-ID“ und die Schaltfläche zum Speichern sind entfernt. Die neueste Version wird aus der `updates.xml` des letzten GitHub-Releases gelesen und eine Stunde in Joomlas tmp-Ordner zwischengespeichert. Bisher wurde eine nicht vorhandene Adresse abgefragt und die Fehlerseite als `latest_version.xml` im Komponentenordner abgelegt; beim Installieren meldete Joomla deshalb ungültiges XML.
- Die versehentlich ins Repository geratene Datei `admin/latest_version.xml` ist entfernt.
- Trace: Zeitmessung für Aufgaben im Backend (Dauer der Aufgabe und des Neuaufbaus des Kalender-Zwischenspeichers) und für das Erzeugen der „Meine Buchung“-Dokumente beim Speichern einer Buchung.

## 22.19 – 20.12.2026

**Telefonnummern werden beim Speichern geprüft und vereinheitlicht**
- Beim Speichern einer Buchung (Backend) und bei der Online-Buchung werden Telefon und Mobil ins internationale Format umgewandelt: Leerzeichen, Striche, Punkte, Schrägstriche, Klammern und `(0)` werden entfernt, `00` wird zu `+`, eine führende `0` wird durch die Ländervorwahl ersetzt. Beispiel: `0049 (0)30/1234-567` → `+49301234567`, `0171 123 45 67` → `+491711234567`.
- Was danach keine gültige Nummer ist (`+` und 7 bis 15 Ziffern), wird nicht gespeichert, sondern mit Fehlermeldung abgelehnt, z. B. „Bello“ oder „0171“. Im Backend nennt die Meldung das Feld und den eingegebenen Wert. Bisher wurde fast jede Zeichenfolge mit 6 Ziffern, Leerzeichen oder Strichen angenommen.
- Neue Einstellung **Konfiguration → Allgemein → Ländervorwahl** (Standard `49`) für Nummern ohne `+` oder `00`. Gäste aus dem Ausland sollten ihre Nummer mit `+` eingeben, sonst wird die Ländervorwahl vorangestellt.
- Bestehende Buchungen bleiben unverändert. Ihre Nummern werden beim nächsten Speichern umgewandelt bzw. gemeldet, wenn sie ungültig sind.
- Das CardDAV-Adressbuch verwendet dieselbe Ländervorwahl.

## 22.18 – 20.12.2026

**CardDAV-Adressbuch mit echten Gästen**
- Neuer Aufgabentyp unter **Buchungs-Synchronisation → CardDAV-Adressbuch**. Die festen Testkontakte und der Testzugang `carddav-test` sind entfernt.
- Gäste werden wie beim iCal-Export nach Status, Objekten und „Buchungen einbeziehen“ ausgewählt. Neu: **Vorlauf** (alle künftigen Buchungen oder 7 bis 365 Tage vor Anreise) und **Nachlauf** (bis zum Abreisetag, 1 bis 52 Wochen nach Abreise oder nie entfernen). Standard: Reserviert + Gebucht + Abgeschlossen, alle künftigen Buchungen, 2 Wochen Nachlauf.
- Geblockte Zeiträume, Anfragen und Buchungen ohne Telefonnummer und E-Mail kommen nicht ins Adressbuch. Ein Kontakt je Buchung.
- Jedes Adressbuch hat einen eigenen Benutzernamen (wird erzeugt, änderbar) und ein erzeugtes Passwort aus 20 Zeichen. Das Passwort wird nur verschlüsselt gespeichert und nach dem Speichern einmal angezeigt. **Neues Passwort** erzeugt ein neues; das alte gilt sofort nicht mehr. Eine Kopie bekommt einen eigenen Benutzernamen.
- Die CardDAV-Adresse ist für alle Adressbücher gleich; der Benutzername entscheidet, welches Adressbuch ausgeliefert wird. Ein deaktiviertes Adressbuch lehnt die Anmeldung ab.
- Telefonnummern werden für das Adressbuch ins Format `+49…` umgewandelt (Leerzeichen, Striche, Klammern, `(0)` entfernt, `00` → `+`, führende `0` → `+49`). Nummern, die sich nicht umwandeln lassen, werden weggelassen. Die gespeicherten Buchungsdaten bleiben unverändert.
- **Vorschau** zeigt die Gäste so, wie die Geräte sie bekommen; nicht umwandelbare Nummern sind rot markiert.
- Neue Spalten in `#__rentalot_plus_sync`: `carddav_user`, `carddav_password`, `days_before`, `weeks_after` (werden beim Update und bei Bedarf automatisch angelegt).
- README: neuer Abschnitt „Gäste-Adressbuch (CardDAV)“ mit Hinweis zur `.htaccess`.

## 22.17 – 20.12.2026

**CardDAV: Kontakte kommen in der Fritzbox an**
- Die Fritzbox schickt beim Abholen der Kontakte (`addressbook-multiget`) die Adressen mit `&` statt `&amp;`. Das ist kein gültiges XML, die Anfrage wurde mit 400 abgelehnt und das Telefonbuch blieb leer. Solche `&` werden jetzt vor dem Auswerten korrigiert.
- vCards werden in den Antworten wie bei anderen verbreiteten CardDAV-Servern ohne `&#13;` ausgegeben.
- Das Trace zeigt jetzt auch die Antwort des Servers (z. B. `207 Multi-Status with 3 response(s)` oder `400 Bad request`).

## 22.16 – 20.12.2026

**CardDAV: Fritzbox-Anbindung**
- Die Fritzbox hängt an die CardDAV-Adresse einen `/` an (`task=carddav/`). Bisher führte das zur Weiterleitung auf die Startseite, jetzt wird die Adresse erkannt.
- Die Adressen in den CardDAV-Antworten entsprechen jetzt genau der aufgerufenen Adresse (kein `%2F` statt `/`).
- Das Trace protokolliert bei PROPFIND und REPORT zusätzlich den Inhalt der Anfrage (die ersten 2000 Zeichen).
- Hinweis zur Einrichtung: Die Anmeldung mit Benutzername und Passwort erreicht PHP nur, wenn der Server sie weiterreicht. Bei Bedarf in die `.htaccess` im Joomla-Hauptverzeichnis eintragen:
  `RewriteEngine On` und `RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]`

## 22.15 – 20.12.2026

**CardDAV-Adressbuch (Prototyp, nur lesen)**
- Neue Adresse `index.php?option=com_rentalotplus&task=carddav`: RentalotPlus stellt dort ein CardDAV-Adressbuch bereit, das z. B. eine Fritzbox, ein iPhone, DAVx5 oder Thunderbird abonnieren kann.
- Das Adressbuch kann nur gelesen werden. Schreibversuche (PUT, DELETE, PROPPATCH, MKCOL, POST …) werden mit 403 abgelehnt.
- Unterstützt: OPTIONS, GET, HEAD, PROPFIND (Depth 0/1), REPORT `addressbook-multiget` und `addressbook-query`. vCards im Format 3.0.
- Ein GET im Browser liefert alle vCards in einer Datei. Damit lässt sich der Zugang einfach prüfen.
- Prototyp: Zugangsdaten (`carddav-test` / `carddav-test`) und drei Testkontakte sind fest eingebaut. Echte Gäste, Filter wie beim iCal-Export, wählbare Felder und erzeugte Zugangsdaten folgen.

## 22.11 – 17.12.2026

**Belegungskalender barrierefrei: Status als Text**
- Jeder Tag im Tageskalender (`view=daily`) enthält den Status jetzt zusätzlich als Text („Verfügbar“, „Reserviert“, „Nicht verfügbar“). Bisher war er nur an der Farbe erkennbar.
- Für Screenreader steht der Status als unsichtbarer Text hinter der Tageszahl (neue CSS-Klasse `rpd_sr`, ausgeblendet über `.rpd_table .rpd_sr` in `rentalotplus_base.css`).
- Ohne eingeschaltete Tooltips zeigt die Maus den Status als einfachen Hinweis (`title`). Mit Tooltips bleibt alles wie bisher.
- Vergangene Tage werden als „Nicht verfügbar“ ausgegeben.
- Die Ermittlung des Status-Textes steckt jetzt in einer eigenen Funktion `_status_text()`, die auch der Tooltip verwendet. Der Tooltip zeigt dasselbe wie bisher.

## 22.10 – 17.12.2026

**Objekte: abweichende Zeiträume optional mit Jahr**
- Bei „Mindesttage, Höchsttage und Kaution für bestimmte Zeiträume abweichend festlegen“ kann für Start und Ende jetzt optional ein Jahr eingetragen werden.
- Ohne Jahr gilt der Zeitraum wie bisher jedes Jahr (nur Tag und Monat). Mit Jahr gilt er nur zwischen den beiden Daten, z. B. 18.12.2026 bis 09.01.2027.
- Ist nur ein Jahr eingetragen, wird das andere beim Speichern ergänzt (18.12.2026 bis 09.01. → 09.01.2027).
- Beim Speichern wird geprüft, dass das Startdatum nicht nach dem Enddatum liegt und das Jahr zwischen 2000 und 2099 liegt.
- Bestehende Zeiträume bleiben unverändert; eine Datenbankänderung ist nicht nötig.

## 22.09 – 16.12.2026

**Beitragsansicht Extras: Ebene der Überschrift einstellbar**
- Neuer Parameter `heading_level` für `{rentalot_plus view=extras}`: `2` bis `6` für `<h2>` bis `<h6>`, Standard `3`. Damit stimmt die Reihenfolge der Überschriften im Beitrag (wichtig für Barrierefreiheit und Suchmaschinen).
- Die Seiten der Komponente verwenden weiter `<h3>`.
- Die mitgelieferten Farbschemata (blau, braun, dunkel, grün) gestalten `<h2>` in der Extras-Box wie `<h3>`.

## 22.08 – 16.12.2026

**Preistabelle im Beitrag (`view=prices`)**
- Neuer Parameter `table_class`: eigene CSS-Klasse der Tabelle statt `rpc_table`, z. B. um die Gestaltung einer vorhandenen Tabelle im Template zu übernehmen.
- Der Zeitraum steht in einer Zelle („18.12.2026 – 09.01.2027“).
- Jede Zelle hat ein `data-label` mit ihrer Spaltenüberschrift; die Tabelle steckt in `div.table-responsive`. Damit lässt sie sich auf dem Handy als Karten darstellen.
- Mindestnächte: angezeigt wird der Wert, der für die meisten Anreisetage der Saison gilt (bei Gleichstand der größere). Vorher zählte nur der erste Anreisetag, was falsche Werte ergab, wenn ein abweichender Zeitraum einen Tag nach der Saison begann.

## 22.07 – 15.12.2026

- Neue Beitragsansicht `{rentalot_plus view=prices}`: Saison-Preistabelle mit Saisonname (Kommentar des Preises), Zeitraum, Mindestnächten, Preis für den Mindestaufenthalt inklusive Extras (`extra_id=5` oder `5+7`) und Preis je weitere Nacht. Angezeigt werden nur buchbare Zeiträume ab heute.
- Preise → Alle bearbeiten: Kommentar je Zeitraum bearbeitbar; Kommentar per „Setzen“ in alle angehakten Zeiträume übernehmen.
- Preisbericht: Spalte Kommentar; eine neue Zeile beginnt auch, wenn sich nur der Kommentar ändert.
- Datumsfelder: fehlende führende Nullen und zweistellige Jahre werden ergänzt (1.1.28 → 01.01.2028).
- Filterlisten, z. B. die Buchungssuche: Enter startet die Suche wie „Los“.
- Das Admin-JavaScript wird nach jeder Änderung neu geladen (Versionsparameter = Dateidatum).

## 22.06 – 15.12.2026

- Deutsche Sprachdateien vollständig übersetzt.

## 22.05 – 15.12.2026

**Kalender-Beschleunigung optional (Konfiguration → Allgemein)**
- Die Zwischentabelle mit gespeicherter Prozedur ist jetzt eine Option; beim Einschalten wird geprüft, ob der Server sie erlaubt.
- Installation und Deinstallation brechen nicht mehr ab, wenn Prozedur oder Event nicht angelegt werden können.
- Ohne MySQL-Event wird die Zwischentabelle beim Kalenderaufruf aktualisiert, wenn sie älter als 60 Minuten ist.
- Statusanzeige mit letzter Aktualisierung und Geschwindigkeitstest (ohne/mit Zwischentabelle).
- Der Kalender zeigt wieder nur das gewählte Objekt und beachtet Datumsbereich, Datumsformat, Wochennummern und Währung.

**Neuinstallation repariert**
- Der vollständige Installer (Tabellen, neue Spalten, Grundeinstellungen) liegt jetzt in der `install.php` im Hauptordner, die Joomla tatsächlich ausführt.
- Im Manifest fehlte der Ordner `sql`; dadurch brach jede Neuinstallation ab.
- Prüfung auf das Hathor-Template entfernt (gibt es seit Joomla 4 nicht mehr).

## 22.04 – 13.12.2026

- Preise → Neu: Spalten Tarif 1 und Tarif 2 je Preisperiode, auch in der Vorschau. Ein leeres Feld (= 0) bedeutet: es gilt der Standardpreis.
- Preise → Alle bearbeiten: je Zeitraum Status, Datum und Haken in Zeile 1, Preis, Tarif 1 und Tarif 2 in Zeile 2. „Setzen“ setzt auch die Tarife in den angehakten Zeiträumen; ein leeres Feld lässt den Wert unverändert.
- Import/Export: neue Spalten „Price Tariff 1“ und „Price Tariff 2“; Dateien ohne diese Spalten werden weiter importiert.
- Neuer Button „Fehlende Tage prüfen“: findet Tage ohne Preis im gewählten Zeitraum.
- Neuer Preisbericht: Preise als Saisons je Objekt; Lücken werden rot angezeigt.

## 22.03 – 13.12.2026

- Preistarife je Ursprungsquelle: Jede Quelle nutzt den Standardpreis, Tarif 1 oder Tarif 2. Fest eingebaute Quellen-IDs im Preis-Code entfernt.
- Tarif 1 und Tarif 2 in Preisliste, Einzelbearbeitung und „Alle bearbeiten“; die Felder erscheinen nur, wenn eine Quelle einen Tarif nutzt.
- iCal-Export: neue Datumsoption „Ganze Tage, Abreisetag eingeschlossen (+1 Tag)“; die zweite Datei `*_2.ics` entfällt.
- Release-Workflow prüft die Version des Tags und schreibt sie beim Bau ins Manifest.

## 22.02 – 11.12.2026

- Neuer Buchungsstatus „Geblockt“: blockiert Tage im Kalender und in der Verfügbarkeitsprüfung, wird im iCal-Export als belegt geliefert und zählt in keinem Bericht.
- iCal-Export je Sync-Objekt konfigurierbar (Beschreibung, ganze Tage oder mit Uhrzeit).
- Neuer Reinigungsbericht mit Extras als Spalten, mit oder ohne Gastdaten, Stornos in Rot.
- Berichtsfilter Buchungen / Anfragen / Alle für Quellen-Diagramm, Quellenbericht, Extras-Diagramm und Buchungsübersicht.
- Buchungsliste mit neuen Filtern.
- E-Mail-Variable `%T_ANREDE%` mehrsprachig.
- Deutsche Oberfläche: Status „Inaktiv“ heißt jetzt „Storniert“.

## Frühere Versionen

- Plan sofort aktuell, Spam-Schutz im Anfrageformular, Absicherung von SQL-Abfragen und gespeicherten Daten.
- Buchung kopieren, Eingabebereinigung, gesperrte Tage im Kalender, Sicherheitskorrekturen.
- Weitere Änderungen siehe [Git-Historie](https://github.com/SvenPausH/Rentalotplus/commits/main).
