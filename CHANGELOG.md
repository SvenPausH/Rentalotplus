# Changelog

Alle wichtigen Änderungen an Rentalot Plus. Die Versionsnummer entspricht dem Git-Tag (Version 22.10 = Tag `v22.10`).

## 22.30-beta13 – 25.12.2026 (Testversion)

- Wer im Backend eine Buchung öffnet, die es nicht mehr gibt, landet mit einer Meldung in der Buchungsliste statt auf einer Fehlerseite (Fehler 500). Das gilt auch für die Seiten „E-Mail“ und „Dokumente“ der Buchung.
- Beim Öffnen einer CSS-Datei meldete der Joomla-Editor einen JavaScript-Fehler, weil ihm eine ID fehlte. Das ist behoben, auch für Buchungsdokumente, wenn CodeMirror der Standardeditor ist.

## 22.30-beta12 – 25.12.2026 (Testversion)

**Altlasten entfernt**
- `OLD_com_rentalotplus.css` (CSS der Version 14.05) ist nicht mehr im Paket. Das Update löscht die unveränderte Datei auch auf der Website.
- 45 Bilder in `media/images` und die alte Icon-Schrift `rp-icons`, die Rentalot Plus nicht mehr verwendet, sind nicht mehr im Paket. Auf vorhandenen Websites bleiben sie liegen, weil eigene CSS-Dateien, Vorlagen oder Objekt-Eigenschaften sie noch verwenden könnten.

## 22.30-beta11 – 25.12.2026 (Testversion)

- Die Dateien `test.css` und `kopieren_rentalotplus_base.css` waren versehentlich im Paket und sind entfernt. Das Update löscht sie auch auf der Website. Ist eine davon die aktive CSS-Datei oder wurde sie geändert, bleibt sie erhalten.

## 22.30-beta10 – 25.12.2026 (Testversion)

Die Version 22.30-beta9 enthielt versehentlich noch den Stand der beta7. Die Änderungen aus beta8 und beta9 sind ab dieser Version enthalten.

**CSS-Dateien**
- `rp_datepicker.css` wird auf der Homepage vor der `rentalotplus_base.css` geladen. Das eigene CSS hat damit auch beim Kalender Vorrang.
- Alle mitgelieferten CSS-Dateien, die Rentalot Plus braucht, sind gegen Löschen und Überschreiben geschützt, jetzt auch `rp_datepicker.css` und `rentalotplus_dark.css`. Der Löschen-Knopf bleibt grau, solange eine davon ausgewählt ist.

**Dokumentation**
- Handbuch und User Guide erklären die Reihenfolge der CSS-Dateien, das Anlegen einer eigenen CSS-Datei und den Schutz der mitgelieferten Dateien.
- Ergänzt oder berichtigt: Preise anlegen, Anfragebestätigung, Dokumente und Arten von Text-Vorlagen.

## 22.30-beta8 – 25.12.2026 (Testversion)

- Das Aussehen der Anfragebestätigung steht jetzt wie alle anderen Vorgaben in `rentalotplus_base.css`. Die eigene Datei `rp_confirm.css` aus der beta7 entfällt und wird beim Update gelöscht. Eigenes CSS hat weiterhin Vorrang.

## 22.30-beta7 – 25.12.2026 (Testversion)

**Anfragen: der Gast bekommt immer eine klare Bestätigung**
- Neue Standardvorlage für den Anfragebestätigungstext mit Name, Objekt und Reisedaten, auf Deutsch oder Englisch. Sie gilt für Neuinstallationen, vorhandene Vorlagen bleiben unverändert. Das Aussehen steht in `rp_confirm.css`.
- Ist die Vorlage leer, sieht der Gast diesen Standardtext statt einer leeren Seite, und in der Anfrage-Mail an den Vermieter steht ein Hinweis.
- Kann die Mail an den Vermieter nicht gesendet werden (zum Beispiel bei einer Störung des Mailversands), sieht der Gast trotzdem die Bestätigung, denn die Anfrage ist gespeichert. Im Backend erscheint eine Warnung, bis die Liste der Anfragen geöffnet wird.

**Buchungsdokumente sind besser geschützt**
- Der Dokumentenordner wird gegen direkte Aufrufe gesperrt (`.htaccess`), wenn er nur Buchungsdokumente enthält. Neuinstallationen bekommen einen Ordner mit zufälligem Namen.
- Der Link zu „Meine Buchung“ wird für neue Buchungen mit einem sicheren Zufallsgenerator erzeugt. Vorhandene Links funktionieren weiter.

**Textvorlagen**
- Der Löschen-Knopf bleibt grau, solange eine Systemvorlage ausgewählt ist.

## 22.30-beta6 – 25.12.2026 (Testversion)

**Anfrageformular: Bestätigung ist sofort im Bild**
- Nach dem Absenden springt die Seite zum Bestätigungstext statt ganz nach oben. Bei einem hohen Seitenkopf, vor allem am Handy, war er sonst nicht zu sehen.

## 22.30-beta5 – 25.12.2026 (Testversion)

**Anfrageformular: Anfragen werden wieder angenommen**
- Seit Version 22.03 lehnte der Spam-Schutz jede Anfrage mit „Die Anfrage konnte nicht gesendet werden“ ab, weil er den Zeitstempel des Formulars nicht fand.
- Die Angaben des Gastes werden nicht mehr in der Adresse (GET), sondern als Formulardaten (POST) gesendet. Name, E-Mail und Nachricht stehen damit nicht mehr im Protokoll des Webservers.
- Wer nach einer Fehlermeldung schnell korrigiert und erneut sendet, wird nicht mehr vom Spam-Schutz abgelehnt.

## 22.30-beta4 – 25.12.2026 (Testversion)

**Anfrageformular: Fehler sind für den Gast erkennbar**
- Bei einem Fehler steht jetzt oben im Formular, welche Felder betroffen sind und warum. Die Seite springt automatisch zu dieser Meldung.
- War die Captcha-Einstellung in der Datenbank leer statt „Keine“, wurde ein Captcha geprüft, das gar nicht angezeigt wird. Die Anfrage ließ sich dann nie absenden.
- Fehler aus 22.30-beta1 behoben: Nach einer Fehlermeldung reagierten der Senden-Knopf und die Datumsauswahl nicht mehr, bis die Seite neu geladen wurde.

## 22.30-beta3 – 24.12.2026 (Testversion)

**Preise: Tage mit vorhandenem Preis sind ausgegraut**
- Bei „Neue Preise“ und beim Bearbeiten eines Preises lassen sich Tage, für die das gewählte Objekt schon einen Preis hat, nicht mehr anklicken (Hinweis „Preis vorhanden“). Der letzte Tag eines Preises bleibt als Startdatum wählbar. Beim Bearbeiten zählt der geöffnete Preis selbst nicht mit.
- Ist das Datumsfeld leer, öffnet sich die Auswahl beim ersten Tag ohne Preis.

**Überschneidungen von Preisen werden immer erkannt**
- Umschloss ein neuer, kopierter oder bearbeiteter Preis einen vorhandenen Preis vollständig, wurde das beim Speichern nicht bemerkt, und es gab für dieselben Tage zwei Preise. Jetzt erscheint auch dann die Fehlermeldung.

## 22.30-beta2 – 24.12.2026 (Testversion)

**Preise: belegte Tage sperren die Datumsauswahl nicht mehr**
- Beim Bearbeiten eines Preises ließen sich Tage nicht anklicken, an denen das Objekt gebucht ist, beim Enddatum auch alle Tage nach der nächsten Buchung. Belegte Tage werden jetzt nur noch beim Bearbeiten einer Buchung gesperrt.

## 22.30-beta1 – 24.12.2026 (Testversion)

**Neue Datumsauswahl ohne jQuery UI**
- Die Datumsauswahl im Frontend und im Backend ist jetzt eine eigene, kleine Komponente (`rp_datepicker.js`, `rp_datepicker.css`). Das veraltete jQuery UI ist nicht mehr im Paket; der alte Ordner `media/com_rentalotplus/js/jquery` wird beim Update gelöscht.
- Belegte Tage, frühestes Datum, Datumsformate, erster Wochentag, Größe und die acht Farben aus der Konfiguration funktionieren wie bisher.
- Bedienung mit der Tastatur: Pfeil nach unten öffnet die Auswahl, Pfeiltasten wechseln den Tag, Bild auf/ab den Monat (mit Umschalt das Jahr), Eingabe wählt, Esc schließt.
- Eigenes CSS für die alte Datumsauswahl (`.ui-datepicker`, `#ui-datepicker-div`) wirkt nicht mehr. Farben lassen sich über CSS-Variablen anpassen, ein Beispiel steht am Anfang von `rp_datepicker.css`.
- `rp_front.js` wird nach einem Update nicht mehr aus dem Browser-Cache geladen.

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
