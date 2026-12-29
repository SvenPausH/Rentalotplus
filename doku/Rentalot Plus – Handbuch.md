# Rentalot Plus – Handbuch

20\. Dez. 2026 · @Sven

## Einführung

Rentalot Plus ist eine Joomla-Komponente für die Vermietung von Ferienhäusern, Ferienwohnungen und anderen Mietobjekten. Sie verwaltet Objekte, Preise, Anfragen und Buchungen, zeigt Belegungskalender und Preise auf der Website und gleicht Belegungen mit Buchungsportalen ab. Dieses Handbuch beschreibt den Stand der Version 22.32 (Dezember 2026) für Joomla 5 und 6.

Die Komponente ist ein Fork des ursprünglichen Rentalot Plus von Les Arbres Design und wird auf GitHub weiterentwickelt: [github.com/SvenPausH/Rentalotplus](https://github.com/SvenPausH/Rentalotplus). Sie steht unter der GNU General Public License. Dieses Handbuch ist ein eigenständig neu geschriebener Text; es ersetzt das frühere Handbuch zur Version 21.06.

**Wofür Rentalot Plus gedacht ist:** kleine Vermieter mit einem oder einigen Objekten, die Anfragen und Buchungen selbst bearbeiten und ihre Belegung auf der eigenen Joomla-Website zeigen. Die Oberfläche gibt es in mehreren Sprachen; dieses Handbuch beschreibt sie auf Deutsch.

**Aufbau:** Die Kapitel folgen der Arbeit mit der Komponente. Nach Installation und ersten Schritten kommen Objekte, Preise und Extras, dann Anfragen, Buchungen und die Anzeige auf der Website. Danach folgen Vorlagen, Synchronisation, Berichte, Konfiguration und Wartung. Was sich von Version zu Version geändert hat, steht in der Datei `CHANGELOG.md` im Repository.

## Installation und Update

Rentalot Plus wird wie jede Joomla-Erweiterung als ZIP-Paket installiert; Updates bietet Joomla selbst an, sobald auf GitHub ein neues Release erscheint.

### Voraussetzungen

| Komponente | Anforderung |
| --- | --- |
| Joomla | 4, 5 oder 6 (getestet bis 6.2.2). Ab Joomla 7 zeigt die Installation einen Hinweis. |
| PHP | mindestens 7.0, empfohlen 8.1 oder neuer |
| Datenbank | MySQL ab 5.5.3 oder MariaDB |
| Online-Zahlung (optional) | Komponente Payage ab Version 4.00 |

Die Kalender-Beschleunigung (siehe Konfiguration) braucht eine gespeicherte Prozedur in der Datenbank. Nicht jeder Hoster erlaubt das; ohne sie funktioniert alles, nur etwas langsamer.

### Installieren

1. Das Paket `com_rentalotplus_<version>.zip` unter [Releases](https://github.com/SvenPausH/Rentalotplus/releases) herunterladen.
2. In Joomla unter **System → Erweiterungen → Installieren** hochladen.
3. Rentalot Plus erscheint danach im Menü **Komponenten**. Weiter mit dem Kapitel „Erste Schritte“.

### Aktualisieren

Joomla meldet neue Versionen unter **System → Aktualisieren → Erweiterungen**, weil das Paket die GitHub-Releases als Updateserver einträgt. Alternativ das neue Paket wie bei der Installation hochladen; vorher deinstallieren ist nicht nötig. Daten und Einstellungen bleiben erhalten, neue Tabellen, Spalten und Einstellungen legt der Installer selbst an.

Vor einem Update auf der echten Website die Datenbank sichern und die neue Version zuerst auf einer Testinstallation ausprobieren.

**Testversionen:** Neue Funktionen erscheinen manchmal zuerst als Testversion (zum Beispiel 22.24-beta1, auf GitHub als „Pre-release“ gekennzeichnet). Joomla bietet sie nur an, wenn unter **Konfiguration → Allgemein → Updates** der Update-Kanal „Testversionen“ gewählt ist. Mit „Nur stabile Versionen“ (Standard) erscheinen nur veröffentlichte Versionen. Testversionen sind für Testinstallationen gedacht.

### Deinstallieren

Beim Deinstallieren entfernt Joomla die Programmdateien, die Daten bleiben in der Datenbank. Eine spätere Neuinstallation findet sie wieder. Wer die Daten wirklich löschen will, bekommt nach der Deinstallation den passenden SQL-Befehl angezeigt (Tabellen `#__rentalot_plus_…`).

### Zusatz-Erweiterungen

| Erweiterung | Zweck |
| --- | --- |
| [Rentalot Plus Multi-View](https://github.com/SvenPausH/Rentalotplus-Multiview-Plugin) | Inhalts-Plugin: Kalender, Preise und Extras in Beiträgen anzeigen |
| [Rentalot Plus Danalock](https://github.com/SvenPausH/Rentalotplus_Danalock) | PIN-Codes für ein elektronisches Türschloss von Danalock aus den Buchungen verwalten |

## Erste Schritte

Nach der Installation ist Rentalot Plus in rund zehn Schritten einsatzbereit; die meisten Einstellungen liegen unter **Komponenten → Rentalot Plus → Konfiguration**.

1. **Allgemein:** E-Mail-Adressen für Benachrichtigungen, Datumsformate, Zeitzone und Ländervorwahl einstellen.
2. **Währungen:** die Basiswährung prüfen, in der alle Preise gespeichert werden (zum Beispiel EUR mit Format 1.234,56).
3. **Objekte:** jedes Mietobjekt anlegen, mit Mindest- und Höchstaufenthalt und Kaution.
4. **Objekt-Eigenschaften:** Ausstattung wie WLAN, Sauna oder Haustiere erlaubt anlegen und den Objekten zuordnen.
5. **Preise:** für jeden Zeitraum einen Preis je Nacht hinterlegen (Menü **Preise**).
6. **Extras:** Endreinigung, Bettwäsche, Haustier und Ähnliches mit ihren Preisen anlegen.
7. **Anfrage- und Buchungsoptionen:** festlegen, welche Felder Gäste ausfüllen müssen und ob Online-Buchung möglich ist.
8. **Text-Vorlagen:** die E-Mails an Gäste und an dich selbst anpassen.
9. **Menüpunkte** in Joomla für Belegungskalender und Anfrageformular anlegen (Kapitel „Anzeige auf der Website“).
10. **Test:** eine Anfrage über die Website stellen, im Backend in eine Buchung umwandeln und die E-Mails prüfen.

Wer Belegungen mit Buchungsportalen abgleicht, richtet danach die **Buchungssynchronisierung** ein (iCal). Ein Adressbuch der Gäste für Telefon und Fritzbox gibt es dort ebenfalls (CardDAV).

## Objekte und Ausstattung

Ein Objekt ist eine Einheit, die gebucht werden kann, etwa ein Ferienhaus oder eine Wohnung. Objekte werden unter **Konfiguration → Objekte** angelegt, Ausstattungsmerkmale unter **Konfiguration → Objekt-Eigenschaften**.

### Objekt anlegen

| Feld | Bedeutung |
| --- | --- |
| Name des Objekts | Erscheint im Kalender, in Auswahllisten und E-Mails. |
| Maximale Belegung | Höchstzahl der Gäste; die Formulare lassen nicht mehr zu. |
| Breitengrad, Längengrad | Position für die Kartenanzeige. |
| Online buchbar | Ob Gäste das Objekt direkt auf der Website buchen können. Bei „Nein“ sind nur Anfragen möglich. |
| Kontengruppe | Nur mit Payage: eigene Zahlungskonten für dieses Objekt. |
| Mindestbuchung, Höchstbuchung (Tage) | Erlaubte Aufenthaltsdauer. |
| Kaution | Betrag, der mit der Buchung fällig wird und nach der Abreise zurückgezahlt wird. |
| Allgemeine Geschäftsbedingungen | Eigene AGB-Vorlage für dieses Objekt statt der allgemeinen. |
| Belegungszuschlag | Aufpreis ab einer bestimmten Personenzahl: Berechnungsgrundlage (zum Beispiel fester Betrag pro Person pro Nacht), Personen zum Grundpreis und Betrag. |
| Langbeschreibung, Kurzbeschreibung | Texte für die Detailseite und die Suche. |

Ist die Website mehrsprachig, lassen sich Name und Beschreibungen für jede Sprache übersetzen.

### Abweichende Zeiträume

Für bis zu fünf Zeiträume gelten eigene Werte für Mindesttage, Höchsttage und Kaution, zum Beispiel Sommerferien mit mindestens 7 Nächten. Ein Zeitraum besteht aus Tag und Monat für Beginn und Ende und gilt dann jedes Jahr.

Mit einer zusätzlichen Jahreszahl gilt er nur einmal, zum Beispiel vom 18.12.2026 bis 09.01.2027. Ist nur bei einem der beiden Daten ein Jahr eingetragen, ergänzt Rentalot Plus das andere beim Speichern. Maßgeblich ist das Anreisedatum der Buchung.

### Objekt-Eigenschaften

Eine Eigenschaft hat einen Namen, ein Icon und die Einstellung **Durchsuchbar**. Durchsuchbare Eigenschaften werden in der Verfügbarkeitssuche als Filter angeboten. Rentalot Plus bringt zahlreiche Icons für Ferienunterkünfte in fünf Farbstilen mit (Ordner `media/com_rentalotplus/iconsets/` mit den Unterordnern `grey`, `white`, `colour`, `pastel` und `dark`); die Dateinamen und Motive stehen in `ICONS.txt` im selben Ordner. Eigene Bilder aus `images/` oder `media/` lassen sich ebenfalls auswählen. Welche Eigenschaften ein Objekt hat, wird beim Objekt festgelegt.

## Preise

Jeder Preis gilt für ein Objekt und einen Zeitraum, meist eine Nacht oder eine Woche. Der Mietpreis einer Buchung ist die Summe der Preise aller Zeiträume, die der Aufenthalt umfasst. Preise werden im Menü **Preise** verwaltet.

### Preise anlegen

**Neu** öffnet einen Assistenten: Objekt, Startdatum, ein Muster aus bis zu sieben Abschnitten und ein Enddatum („Wiederholen bis“). Jeder Abschnitt hat eine Anzahl Nächte, einen Preis, optional die Tarifpreise und einen Kommentar. Das Muster wird bis zum Enddatum wiederholt. Mit **Vorschau** lässt sich das Ergebnis vor dem Speichern prüfen.

Tage, für die das Objekt schon einen Preis hat, sind in der Datumsauswahl ausgegraut. Ist das Startdatum leer, öffnet sie sich beim ersten Tag ohne Preis.

Beispiel: Abschnitt 1 mit 1 Nacht zu 145 € und dem Kommentar „Nebensaison“, wiederholt vom 15.03. bis 30.06., erzeugt einen Preis für jede Nacht in diesem Zeitraum.

### Felder eines Preises

| Feld | Bedeutung |
| --- | --- |
| Objekt, Anreise- und Abreisedatum | Wofür und für welchen Zeitraum der Preis gilt. Zeiträume eines Objekts dürfen sich nicht überschneiden. |
| Preis | Der Standardpreis für diesen Zeitraum. |
| Tarif 1, Tarif 2 | Eigene Preise für Buchungen aus bestimmten Quellen, zum Beispiel ein Buchungsportal mit Provision. Leer oder 0 bedeutet: Es gilt der Standardpreis. |
| Rabattfähig | Ob auf diesen Zeitraum Rabatte angewendet werden. |
| Kommentar | Wird in der Preistabelle auf der Website als Name der Saison angezeigt. |
| Veröffentlicht | Nur veröffentlichte Preise sind buchbar. |

Welcher Preis für eine Buchung gilt, hängt von ihrer **Quelle** ab (Konfiguration → Quellen). Jede Quelle hat einen Preistarif: Standardpreis, Tarif 1 oder Tarif 2. Die Tarifspalten erscheinen nur, wenn mindestens eine Quelle einen Tarif verwendet.

### Werkzeuge in der Preisliste

| Schaltfläche | Funktion |
| --- | --- |
| Alle bearbeiten | Die ausgewählten Preise auf einer Seite gemeinsam ändern. |
| Rabattfähig / nicht rabattfähig | Die Einstellung für mehrere Preise auf einmal setzen. |
| Klonen | Die Preise eines Objekts und Zeitraums auf ein anderes Objekt kopieren. |
| Exportieren, Importieren | Preise als CSV-Datei sichern oder einlesen; Datums- und Währungsformat der Datei sind wählbar. |
| Fehlende Tage prüfen | Zeigt Tage, für die kein Preis hinterlegt ist; dort ist keine Buchung möglich. |
| Preisbericht | Fasst die Preise zu Saisons zusammen; eine neue Saison beginnt, sobald sich ein Preis ändert. |

## Extras, Rabatte, Steuern und Kurtaxe

Zum Mietpreis kommen Extras, Rabatte, Steuern und die Kurtaxe hinzu. Alle werden unter **Konfiguration** eingerichtet und bei jeder Buchung automatisch berechnet.

### Extras

Extras sind buchbare Zusatzleistungen wie Endreinigung, Bettwäsche, Handtücher oder ein Haustier (Konfiguration → Extras).

| Feld | Bedeutung |
| --- | --- |
| Name, Icon, Beschreibung | Anzeige im Formular und in der Extras-Übersicht. |
| Preis-Typ und Preis | Wie der Preis berechnet wird: pro Buchung, pro Nacht, pro Woche oder pro Stück, jeweils auch pro Person oder nur für Erwachsene, Kinder oder Babys. Der Preis gilt mal der eingegebenen Menge. Nur bei „einmalig“ bleibt er gleich, egal wie groß die Menge ist, zum Beispiel für eine Zusatzreinigung bei beliebig vielen Hunden. |
| Text zum Preis | Steht statt des Preis-Typs hinter dem Preis, zum Beispiel „pro Hund“ oder „pro Garnitur“. Leer: der Preis-Typ. Auf die Berechnung hat der Text keinen Einfluss. |
| Mindestens, Maximal verfügbar, Standardwert | Erlaubte Menge; ein Mindestwert von 1 macht ein Extra zur Pflicht, etwa die Endreinigung. 0 bei „Maximal“ bedeutet ohne Grenze. Der Standardwert ist in den Formularen und bei einer neuen Buchung im Backend schon eingetragen. |
| Objekte | Für welche Objekte das Extra angeboten wird. |
| Im Reinigungsbericht anzeigen | Ob das Extra als Spalte im Reinigungsbericht erscheint, mit der Menge oder nur als „X“. |
| Im Anfrageformular | „Auswählbar“: Der Gast gibt die Menge an. „Nur anzeigen“: Er sieht Name, Beschreibung und Preis, zum Beispiel bei einer Energiepauschale, die du selbst berechnest. „Nicht angezeigt“: Das Extra erscheint nicht auf der Anfrageseite. |
| Bei den Gästen mitzählen | Einzahl und Mehrzahl, getrennt durch einen senkrechten Strich, zum Beispiel „Hund\|Hunde“. Die Variable %T\_GUESTS% ergibt dann „4 Personen und 2 Hunde“. Leer: nicht mitzählen. |
| Im Finanzbericht als Kurtaxe zählen | Für ein Extra, mit dem Kurtaxe abgerechnet wird oder früher abgerechnet wurde. Die Berichte führen den Betrag dann als Kurtaxe und nicht als Einnahme, auch bei vorhandenen Buchungen. |

### Rabatte

Unter **Konfiguration → Rabatt** gibt es zwei Arten:

- **Rabatt für mehrere Zeiträume:** ab einer Zahl gebuchter Preiszeiträume (zum Beispiel ab 14 Nächten) ein Prozentsatz oder fester Betrag.
- **Frühbucher-Rabatt:** bei Buchung eine bestimmte Zahl von Tagen vor der Anreise.

Rabatte gelten nur für Preiszeiträume, die als „rabattfähig“ markiert sind.

### Gutscheine

Unter **Konfiguration → Rabatt-Gutscheine** werden Codes angelegt, die Gäste bei der Buchung eingeben. Ein Gutschein hat einen Gültigkeitszeitraum, einen Prozentsatz oder festen Betrag und eine maximale Zahl von Benutzungen (0 = unbegrenzt). Rentalot Plus zählt mit, wie oft er verwendet wurde.

### Steuern und Kurtaxe

Unter **Konfiguration → Steuer** lassen sich getrennte Steuersätze für Unterkunft und Extras eintragen. Ohne Eintrag wird keine Steuer ausgewiesen.

Die **Kurtaxe** hat einen Namen, eine Beschreibung und eine Berechnungsgrundlage, etwa ein fester Betrag pro Person und Nacht. Dazu kommen eigene Sätze für Buchung, Erwachsene, Kinder und Babys, die Zahl freier Personen je Gruppe und eine Höchstzahl berechneter Nächte. Auf Wunsch fließen Steuer und Extras in die Berechnung ein.

### Kurtaxe nach Saison und Objekt

Hat der Ort verschiedene Sätze für Haupt- und Nebensaison, für Ermäßigte oder je nach Lage des Objekts, wird die Kurtaxe über Regelungen berechnet:

1. Unter **Konfiguration → Steuer** die Berechnungsgrundlage „Nach Saison und Objekt (Kurtaxe-Regelungen)“ wählen und speichern.
2. Unter **Konfiguration → Kurtaxe-Regelungen** mit **Neu** eine Regelung anlegen.

Eine Regelung gilt für alle oder für bestimmte Objekte. Eine Regelung für ein bestimmtes Objekt hat Vorrang. Die Sätze sind ein Betrag pro Person, ein Betrag pro Buchung oder ein Prozentsatz vom Mietpreis.

Wie An- und Abreisetag zählen, regelt die Satzung des Ortes. Das Beispiel zeigt einen Aufenthalt vom 1. bis 5. Mai:

| Zählweise | Berechnet werden |
| --- | --- |
| Pro Nacht (An- und Abreisetag zusammen ein Tag) | 4 Tage, 1. bis 4. Mai |
| Pro Tag (An- und Abreisetag zählen einzeln) | 5 Tage, 1. bis 5. Mai |
| Pro Tag ohne Anreisetag | 4 Tage, 2. bis 5. Mai |
| Einmalig pro Aufenthalt | einmal, Satz des Anreisetags |

Die Tabelle der **Saisonzeiten** hat beliebig viele Zeilen:

- Ohne Jahr gilt eine Zeile jedes Jahr, auch über den Jahreswechsel, zum Beispiel vom 1. November bis 28. Februar.
- Eine Zeile mit Jahr hat Vorrang. So lassen sich neue Sätze schon vorher eintragen.
- Beträge pro Person gibt es für Erwachsene, Ermäßigte, Kinder und Babys. Bleibt ein Feld leer, zahlen Ermäßigte wie Erwachsene, Kinder und Babys sind frei.
- Wechselt die Saison während des Aufenthalts, gilt für jeden Tag der Satz seiner Saison.

**Ermäßigte** sind ein Teil der Erwachsenen. In der Buchung steht ihre Zahl im Feld „davon ermäßigt“. Mit **Gäste nach Ermäßigten fragen** (Konfiguration → Steuer) erscheint das Feld auch im Anfrageformular und in der Online-Buchung, sofern dort nach der Zahl der Personen gefragt wird. Den Hinweis, wer ermäßigt ist, kann man selbst formulieren.

Die Berechnung steht in der Buchung im Bereich **Zahlungen**. Nach Änderungen an Zeitraum oder Personen berechnet **Preise anzeigen** sie neu. Vorhandene Buchungen ändern sich durch neue Regelungen nicht von selbst.

## Anfragen

Eine Anfrage ist eine unverbindliche Nachricht eines Gastes über das Anfrageformular der Website. Sie blockiert keine Tage im Kalender, bis sie in eine Buchung umgewandelt wird. Anfragen stehen im Menü **Anfragen**.

### Anfrageformular einstellen

Unter **Konfiguration → Anfrageoptionen** wird festgelegt, was das Formular zeigt und abfragt:

- Untertitel, Liste der Extras und Beschreibungstext (oben, unten oder gar nicht).
- Anrede, Nachrichtenfeld und Quelle jeweils als „nicht angezeigt“, „optional“ oder „erforderlich“; Beschriftung und Höhe des Nachrichtenfelds.
- Im Reiter **Kontaktdaten und Extras**: Telefon, Straße, PLZ, Ort und Land, jeweils „nicht angezeigt“, „optional“ oder „erforderlich“, dazu die Zahl der Personen und ob der Gast die Extras schon im Formular auswählt.
- Ob der Gast eine Kopie seiner Anfrage per E-Mail bekommt: nie, auf Wunsch oder immer.
- Die Datenschutzerklärung als Textvorlage oder als Link.
- Ein Schutz gegen Spam: klassisches Captcha (Wörter oder Rechenaufgaben), Google reCAPTCHA oder hCaptcha.

Zusätzliche Fragen, etwa nach der Zahl der Hunde oder Handtüchern, kommen über die **Benutzerdefinierten Felder** ins Formular (Kapitel „Konfiguration“).

Nach dem Absenden sieht der Gast die Text-Vorlage **Anfragebestätigungstext** (Konfiguration → Text-Vorlagen). Ist sie leer, erscheint ein Standardtext, und die Anfrage-E-Mail an dich enthält einen Hinweis darauf. Kann diese E-Mail nicht gesendet werden, ist die Anfrage trotzdem gespeichert: Im Backend steht dann eine Warnung, bis die Liste der Anfragen geöffnet wird.

### Anfragen bearbeiten

Die Liste zeigt in einer eigenen Spalte, ob eine Anfrage bearbeitet ist. Ein Klick auf das Symbol oder die Schaltflächen **Bearbeitet** und **Nicht bearbeitet** ändern das. Eine Anfrage kann geöffnet, geändert und gelöscht werden.

### In Buchung umwandeln

**In Buchung umwandeln** legt aus der Anfrage eine Buchung an und übernimmt Objekt, Zeitraum, Name, E-Mail und Nachricht. Kontaktdaten, Personen und Extras kommen dazu, wenn das Formular danach fragt. Extras, die der Gast nicht auswählen konnte, bekommen ihren Standardwert. Deutsche Mobilnummern landen im Feld „Mobil“, alle anderen unter „Telefon“. Die Buchung öffnet sich danach zum Prüfen: Status setzen, Preise und Zahlungsplan kontrollieren und speichern.

Beim Speichern prüft Rentalot Plus die Telefonnummern (Kapitel „Buchungen“). Steht im Telefonfeld etwas, das keine Nummer ist, muss es vor dem Speichern korrigiert werden.

## Buchungen

Eine Buchung belegt ein Objekt für einen Zeitraum und enthält Gäste, Preise und Zahlungen. Buchungen entstehen durch Umwandeln einer Anfrage, durch Online-Buchung, durch iCal-Import oder werden im Menü **Buchungen** von Hand angelegt.

### Status

| Status | Bedeutung | Im Kalender belegt |
| --- | --- | --- |
| Reserviert | Vorläufig, zum Beispiel bis zur Anzahlung | ja |
| Gebucht | Fest gebucht | ja |
| Abgeschlossen | Aufenthalt beendet und abgerechnet | ja |
| Storniert | Buchung gilt nicht mehr | nein |
| Geblockt | Kein Gast, das Objekt ist gesperrt (Eigennutzung, Reparatur) | ja |

Unter **Statusdetails** lässt sich ein kurzer Vermerk zum Status speichern.

### Buchung bearbeiten

Die Bearbeitungsseite ist in Bereiche geteilt:

- **Buchung:** Objekt, Status, Anreise, Abreise, Personen, Buchungsreferenz, Buchungsdatum, Gutschein, Quelle und Sprache des Gastes. „Erstellt von“ zeigt, woher die Buchung stammt (Administrator, Onlinebuchung, iCal-Import).
- **Gast:** Anrede, Name, E-Mail, Anschrift, Telefon und Mobil.
- **Bemerkungen** und **Zahlungs-Details** für interne Notizen.
- **Benutzerdefinierte Felder** und **Extras** mit Mengen.
- **Zahlungen:** Währung, Unterkunftspreis, Rabatt, Extras, Kurtaxe, Kaution und bis zu vier Zahlungen mit Fälligkeit, Betrag und „bezahlt“.

**Preise anzeigen** berechnet die Preise neu aus Preisliste, Extras, Rabatten und Kurtaxe. **Zahlungsplan anzeigen** verteilt den Gesamtbetrag nach dem Zahlungsplan der Konfiguration auf die Zahlungen. Beides wird erst mit dem Speichern übernommen.

### Telefonnummern

Beim Speichern bringt Rentalot Plus Telefon und Mobil in das internationale Format. Leerzeichen, Striche, Klammern und „(0)“ fallen weg, „00“ wird zu „+“, und eine führende 0 wird durch die Ländervorwahl ersetzt (Konfiguration → Allgemein, Standard 49).

| Eingabe | Gespeichert |
| --- | --- |
| 0171 123 45 67 | +491711234567 |
| 0049 (0)30/1234-567 | +49301234567 |
| +31 6 12345678 | +31612345678 |
| Bello | Fehlermeldung, nicht gespeichert |

Gäste aus dem Ausland sollten ihre Nummer mit „+“ und Ländervorwahl eingeben. Sonst nimmt Rentalot Plus die eingestellte Ländervorwahl an.

### E-Mails und Dokumente

**E-Mail** öffnet eine Nachricht an den Gast, vorausgefüllt aus einer Text-Vorlage (zum Beispiel Buchungsbestätigung oder Zahlungserinnerung). Der Text kann vor dem Senden geändert werden; jede gesendete E-Mail steht im Systemprotokoll. Mit **Kopie an Admin** geht sie zusätzlich an die eigene Adresse. Ob der Schalter von Anfang an auf Ja steht, legt **Konfiguration → Allgemein → Kopie an Admin vorausgewählt** fest.

**Dokumente** verwaltet die Dateien, die der Gast auf seiner Seite „Meine Buchung“ herunterladen kann, etwa Rechnung, Anfahrtsbeschreibung oder Hausordnung. Dateien lassen sich hier hochladen oder aus einer Vorlage „Meine Buchung“ erzeugen. Steht in der Vorlage **Auto** auf „Ja“, entsteht das Dokument beim Speichern der Buchung von selbst, aber nur einmal: Spätere Änderungen an der Buchung übernimmt es nicht.

Der Speicherort ist der **Dokumentenordner** unter Konfiguration → Buchungsoptionen. Liegt er auf der Website, sperrt Rentalot Plus ihn mit einer `.htaccess` gegen direkte Aufrufe. Das geht nur, wenn der Ordner ausschließlich Buchungsdokumente enthält; sonst erscheint eine Warnung. Ist kein Ordner eingetragen, gibt es keine Dokumente.

**Schutz prüfen:** Im Browser die Datei `index.html` im Dokumentenordner aufrufen, zum Beispiel `https://www.example.com/documents/index.html`. Bei „403“ oder „Forbidden“ ist der Ordner gesperrt. Eine leere weiße Seite bedeutet, dass er nicht gesperrt ist. Bei „404“ stimmt der Pfad nicht, oder der Schutz wurde noch nicht angelegt; dann die Buchungsoptionen einmal speichern.

**Webserver nginx:** nginx wertet `.htaccess`-Dateien nicht aus, und Rentalot Plus kann das nicht erkennen. Dort gehört der Dokumentenordner in ein Verzeichnis außerhalb der Website, auf das PHP zugreifen darf. In den Buchungsoptionen steht dann der vollständige Pfad, zum Beispiel `/var/www/rentalot-dokumente`. Vorhandene Dokumente von Hand in den neuen Ordner verschieben. An der `.htaccess` im Joomla-Hauptverzeichnis ist für die Dokumente nichts zu ändern.

### Mietvertrag und Buchungsbestätigung als ODT

Schreiben mit eigenem Briefkopf, eigener Schrift und Unterschrift gestaltet man als Vorlage in LibreOffice Writer. Rentalot Plus füllt sie mit den Daten der Buchung aus:

1. Vorlage im Format ODT oder OTT anlegen und die Variablen als normalen Text hineinschreiben, zum Beispiel `%T_SURNAME%`. Es sind dieselben wie in den E-Mail-Vorlagen.
2. Unter **Konfiguration → Dokumentvorlagen (ODT)** mit **Neu** hochladen. Dort gibt es auch ein Muster zum Herunterladen.
3. In der gespeicherten Buchung **Dokumente** öffnen, die Vorlage wählen und **Erstellen und herunterladen** klicken.
4. Die Datei in LibreOffice öffnen, prüfen und als PDF exportieren.

Ausgefüllte Dokumente werden nicht auf dem Server gespeichert. Ein Dokumentenordner ist dafür nicht nötig. Die Vorlagen selbst liegen in der Datenbank und sind damit in jeder Datenbank-Sicherung enthalten.

**Positionen:** Eine Tabellenzeile mit `%T_ITEM_NAME%` und `%T_ITEM_PRICE%` wiederholt sich für jedes Extra und für die Kurtaxe. Gibt es keine Position, entfällt sie. Die Kurtaxe erscheint ausführlich mit einer Zeile je Saison und Personengruppe oder zusammengefasst in einer Zeile. Weicht die Summe der Extras in der Buchung von den einzelnen Extras ab, gleicht die Zeile „Anpassung Extras“ das aus.

**Text nur bei Bedarf:** Text in geschweiften Klammern entfällt, wenn eine Variable darin leer oder 0 ist. Beispiel: `{Der Restbetrag von %T_PAYMENT_AMOUNT_2% ist später fällig.}` Der Text muss in einem Absatz stehen.

**Datum:** Jede Datumsvariable kann ein eigenes Format haben, mit d für Tag, m für Monat und Y für Jahr. `%T_START_DATE:d.m.Y%` ergibt zum Beispiel 01.05.2027.

**Dateiname:** Er besteht aus Text und Variablen. `%T_START_DATE:Y.m.d%-%T_END_DATE:Y.m.d% %T_INITIAL%%T_SURNAME% %T_BOOKING_DATE:d.m.Y%` ergibt zum Beispiel `2027.05.01-2027.05.08 E.Mustermann 12.01.2027.odt`. Zeichen, die in Dateinamen nicht erlaubt sind, entfallen, ein Schrägstrich wird zum Bindestrich.

### Weitere Funktionen der Liste

- Filter nach Status, Objekt, Zeitraum und Suchbegriff.
- **Als neue Buchung kopieren** für Stammgäste.
- **Exportieren** als CSV-Datei.
- Der Benachrichtigungsdienst setzt auf Wunsch reservierte Buchungen auf Storniert, wenn sie älter als eine eingestellte Zahl von Tagen sind (Konfiguration → Buchungsoptionen, „Dauer einer Reservierung“).

## Online-Buchung und Zahlung

Gäste können ein Objekt direkt auf der Website buchen und bezahlen, wenn die Zahlungskomponente **Payage** (ab 4.00) installiert ist und das Objekt als „online buchbar“ markiert ist. Ohne Payage sind nur Anfragen möglich.

### Ablauf für den Gast

1. Objekt, Anreise, Abreise und Personen wählen; Rentalot Plus prüft Verfügbarkeit, Mindest- und Höchstaufenthalt.
2. Extras auswählen; der Preis wird sofort mit Extras, Rabatten, Gutschein und Kurtaxe berechnet.
3. Kontaktdaten eingeben und die Geschäftsbedingungen bestätigen.
4. Die erste Zahlung über Payage leisten (zum Beispiel PayPal oder Überweisung).
5. Nach der Zahlung landet der Gast auf der Seite „Nach der Zahlung“ und bekommt eine Bestätigung per E-Mail.

Die Buchung wird erst angelegt, wenn Payage die Zahlung meldet. Ihr Status richtet sich nach **Konfiguration → Buchungsoptionen**: ein Status für abgeschlossene Zahlungen und einer für offene Zahlungen, etwa bei Überweisung.

### Buchungsoptionen

| Einstellung | Wirkung |
| --- | --- |
| Anreise- / Abreisedatum erzwingen | Buchungen müssen an Grenzen von Preiszeiträumen beginnen bzw. enden, etwa samstags. |
| Babys bei der Belegung berücksichtigen | Ob Babys zur Maximalbelegung zählen. |
| Mindestvorlauf in Tagen | Wie viele Tage vor Anreise online gebucht werden kann. |
| Dauer einer Reservierung | Reservierte Buchungen werden nach so vielen Tagen auf Storniert gesetzt; 0 = nie. |
| Kontengruppe, Layout der Zahlungsschaltflächen | Welche Payage-Konten angeboten und wie die Schaltflächen gezeigt werden. |
| Buchungsformular | Welche Felder angezeigt werden und welche Pflicht sind: Anrede, Personen, Telefon, Mobil, Anschrift, Land, Wünsche, Quelle. |
| Allgemeine Geschäftsbedingungen | Als Text-Vorlage oder als Link. |
| Dokumentenordner | Wo die Dokumente der Buchungen liegen (Kapitel „Buchungen“). Neuinstallationen verwenden einen Ordner mit zufälligem Namen. |

### Zahlungsplan

Unter **Konfiguration → Zahlungsplan** wird festgelegt, wie der Gesamtbetrag auf bis zu vier Zahlungen verteilt wird. Jede Zahlung ist ein Prozentsatz, ein fester Betrag oder der Rest, fällig sofort, eine Zahl von Tagen oder Wochen vor der Anreise oder nach der Buchung. Die Kaution wird auf alle Zahlungen verteilt oder mit der ersten bzw. letzten eingezogen.

Beispiel: 20 % sofort, der Rest 30 Tage vor Anreise.

### Meine Buchung

Auf der Seite „Meine Buchung“ sieht ein Gast über einen persönlichen Link den Stand seiner Buchung, offene Zahlungen und seine Dokumente. Weitere Zahlungen kann er dort direkt leisten. Ob auch stornierte Buchungen die Seite öffnen dürfen, steht in den Buchungsoptionen.

## Anzeige auf der Website

Kalender, Preise und Formulare kommen auf zwei Wegen auf die Website: als eigene Joomla-Menüpunkte oder mit dem Multi-View-Plugin mitten in einem Beitrag.

### Menüpunkte

In Joomla unter **Menüs → Neuer Menüeintrag → Rentalot Plus** stehen diese Arten zur Wahl. Jede hat eine Überschrift und Texte oberhalb und unterhalb; Kalender lassen sich auf ein Objekt und einen Zeitraum begrenzen.

| Menüpunkt | Inhalt |
| --- | --- |
| Tägliche Verfügbarkeit | Monatskalender mit freien und belegten Tagen, optional mit Preisen und Wechseltagen |
| Klassische Verfügbarkeits-Seite | Tabelle der Preiszeiträume mit Status und Preis |
| Block-Verfügbarkeit | Die Preiszeiträume eines Objekts als Kacheln mit Status und Preis |
| Verfügbarkeit überprüfen | Gast gibt Daten ein und erfährt, ob frei ist und was es kostet |
| Suchseite Objekte | Suche freier Objekte nach Zeitraum, Personen und Eigenschaften |
| Anfrage-Seite | Anfrageformular |
| Onlinebuchung | Buchungsformular mit Zahlung |
| Meine Buchung | Seite des Gastes zu seiner Buchung |
| Nach der Zahlung | Zielseite nach der Online-Zahlung |
| Reinigungsplan | Anreisen, Abreisen und Wechseltage je Objekt für die Reinigung |

Wie die Kalender aussehen, steht unter **Konfiguration → Verfügbarkeitsoptionen**: Layout (voll, scrollend, ein Monat mit Auswahl), Legende, Tooltips, Preise, Wechseltage, Buttons „Jetzt buchen“ und „Anfrage“, maximale Zahl der Monate und Texte für die Status. Im Tageskalender steht der Status jedes Tages zusätzlich als Text, damit Screenreader ihn vorlesen.

### Multi-View-Plugin

Das Inhalts-Plugin [Rentalot Plus Multi-View](https://github.com/SvenPausH/Rentalotplus-Multiview-Plugin) ersetzt Platzhalter in Beiträgen durch Ansichten der Komponente:

```
{rentalot_plus view=daily unit_id=1 max_months=18}
{rentalot_plus view=prices unit_id=1 extra_id=5 show_selectors=no}
{rentalot_plus view=extras heading_level=2}
```

Verfügbare Ansichten sind unter anderem `daily`, `classic`, `block`, `prices`, `extras`, `check`, `search`, `enquiry`, `map`, `key` und `buttons` sowie einzelne Angaben eines Objekts wie Name, Kurz- und Langbeschreibung und Belegung. Alle Parameter beschreibt die README des Plugins.

Die Preistabelle (`view=prices`) wird bei jedem Aufruf aus den gespeicherten Preisen berechnet. Sie zeigt Saison, Zeitraum, Mindestnächte, den Preis für den Mindestaufenthalt inklusive Pflicht-Extras und den Preis je weitere Nacht. Vergangene Zeiträume werden ausgeblendet. Mit `heading_level` passt die Überschrift der Extras in die Gliederung des Beitrags.

## Text-Vorlagen

Alle E-Mails und viele Texte auf der Website kommen aus Vorlagen, die unter **Konfiguration → Text-Vorlagen** bearbeitet werden. Platzhalter wie `%T_NAME%` werden beim Versand durch die Daten der Buchung ersetzt.

### Arten von Vorlagen

| Art | Wofür | Beispiele |
| --- | --- | --- |
| System-E-Mail an Benutzer | Automatische E-Mails an Gäste | Anfrage-E-Mail an Benutzer, Buchungs-E-Mail an den Kunden, E-Mail bei fälliger Zahlung, Anreise- und Abreise-E-Mail |
| System-E-Mail an Admin | Automatische E-Mails an dich | Anfrage-E-Mail an Admin, Buchungs-E-Mail an den Administrator, Doppelbuchung, Folgezahlung |
| Benutzer-E-Mail | Eigene E-Mails, die du aus einer Buchung heraus sendest | Buchungsbestätigung, Zahlungserinnerung, Anreiseinformationen |
| Text mit Variablen | Texte auf der Website mit Buchungsdaten | Anfragebestätigungstext, Danktext nach Zahlung |
| Text | Feste Texte ohne Platzhalter | Text vor Zahlung, Text bei fehlgeschlagener Zahlung |
| Vorlage „Meine Buchung“ | Dokumente, die beim Speichern für „Meine Buchung“ erzeugt werden | Rechnung, Buchungsbestätigung als Dokument |

Mit **Neu** lassen sich Benutzer-E-Mails und Vorlagen „Meine Buchung“ anlegen. Alle anderen sind Systemvorlagen: Rentalot Plus verwendet sie bei einem bestimmten Ereignis, ihr Name ist fest, und sie lassen sich nicht löschen, nur im Text ändern. Für Geschäftsbedingungen und Datenschutzerklärung wird eine selbst angelegte Vorlage verwendet.

Ist die Website mehrsprachig, hat jede Vorlage Betreff und Text in allen Sprachen; der Gast bekommt die Sprache seiner Buchung.

### Platzhalter

**Übersicht mit echten Werten:** Rentalot Plus bringt die Benutzer-E-Mail **Variablen-Übersicht** mit. In einer Buchung unter **E-Mail** ausgewählt, zeigt sie jede Variable mit Erklärung und dem Ergebnis für diese Buchung. Sie ist nur zum Nachschlagen gedacht, nicht zum Versenden an Gäste. Wird sie gelöscht, legt ein Update sie nicht wieder an. Wurde sie geändert, bleibt sie, wie sie ist.

Mit einem Ausrufezeichen wird eine Variable nicht ersetzt: `%!T_NAME%` zeigt den Text `%T_NAME%`.

Beim Bearbeiten einer Vorlage mit Variablen zeigt Rentalot Plus die Liste aller Platzhalter. Die wichtigsten:

| Gruppe | Platzhalter |
| --- | --- |
| Gast | `%T_ANREDE%`, `%T_SALUTATION%`, `%T_FORENAMES%`, `%T_SURNAME%`, `%T_NAME%`, `%T_EMAIL%`, `%T_HOME_PHONE%`, `%T_MOBILE_PHONE%`, `%T_ADDRESS%`, `%T_CITY%`, `%T_POSTCODE%`, `%T_COUNTRY%` |
| Aufenthalt | `%T_UNIT_NAME%`, `%T_START_DATE%`, `%T_START_DAY%`, `%T_END_DATE%`, `%T_END_DAY%`, `%T_NIGHTS%`, `%T_NUM_PEOPLE%`, `%T_NUM_ADULTS%`, `%T_NUM_REDUCED%`, `%T_NUM_CHILDREN%`, `%T_NUM_BABIES%`, `%T_GUESTS%`, `%T_NIGHT_PRICE%`, `%T_B_REF%`, `%T_BOOKING_DATE%` |
| Preise | `%T_BASE_PRICE%`, `%T_EXTRAS%`, `%T_EXTRAS_PRICE%`, `%T_DISCOUNT%`, `%T_TOURIST_TAX%`, `%T_DEPOSIT%`, `%T_TOTAL_PRICE%`, `%T_TOTAL_COST%`, Netto- und Steuerbeträge (`%T_TOTAL_NET%`, `%T_TOTAL_TAX%` …) |
| Zahlungen | `%T_PAYMENT_DATE_1%` bis `_4%`, `%T_PAYMENT_AMOUNT_1%` bis `_4%`, `%T_AMOUNT_PAID%`, `%T_AMOUNT_DUE%`, `%T_TOTAL_DUE%`, `%T_TOTAL_DUE_NOW%`, `%T_DATE_DUE%`, `%T_PAYMENT_LINK%` |
| Sonstiges | `%T_MYBOOKING_LINK%`, `%T_SITE_NAME%`, `%T_SITE_URL%`, `%T_DATE_TODAY%`, `%T_LEAD_SOURCE%`, `%T_VOUCHER_CODE%`, `%T_UDF1%` bis `%T_UDF5%`, `%T_UDL1%`, `%T_B_NOTES%` |

`%T_ANREDE%` liefert „Sehr geehrter“, wenn die Anrede „Herr“ lautet, sonst „Sehr geehrte“. Zusammen mit den anderen Platzhaltern ergibt `%T_ANREDE% %T_SALUTATION%` zum Beispiel „Sehr geehrter Herr Müller“.

**Kostenaufstellung:** Eine Tabellenzeile mit `%T_ITEM_NAME%` und `%T_ITEM_PRICE%` wiederholt sich für jedes Extra und für die Kurtaxe, wie in den ODT-Vorlagen. Gibt es keine Position, entfällt sie. Mietpreis, Kaution und Summen stehen als eigene Zeilen in derselben Tabelle. So stehen alle Beträge untereinander:

| Text | Betrag |
| --- | --- |
| Mietpreis (`%T_NIGHTS%` Nächte) | `%T_BASE_PRICE%` |
| `%T_ITEM_NAME%` | `%T_ITEM_PRICE%` |
| Kaution | `%T_DEPOSIT%` |
| Gesamtbetrag | `%T_TOTAL_COST%` |

### Automatischer Versand

Anfrage- und Buchungs-E-Mails gehen sofort beim Ereignis hinaus. Erinnerungen vor Anreise, nach Abreise und bei fälligen Zahlungen verschickt der **Benachrichtigungsdienst** (Kapitel „Konfiguration“). Jede gesendete E-Mail steht mit Text im Systemprotokoll.

## Buchungssynchronisierung

Das Menü **Buchungssynchronisierung** verbindet Rentalot Plus mit anderen Systemen. Es gibt drei Arten von Aufgaben: iCal-Import holt Belegungen von Buchungsportalen, iCal-Export gibt die eigene Belegung als Kalender aus, und das CardDAV-Adressbuch stellt die Gäste für Telefon und Fritzbox bereit.

### iCal-Import

Ein Import liest regelmäßig die iCal-Adresse eines Portals (zum Beispiel Booking.com oder Airbnb) und legt daraus Buchungen an, damit diese Tage auf der eigenen Website belegt sind.

| Feld | Bedeutung |
| --- | --- |
| Import-URL, Zeitlimit | Die iCal-Adresse des Portals und wie lange auf dessen Server gewartet wird. |
| Objekt | Das Objekt, zu dem die Belegungen gehören, oder „Von iCal ORT“, wenn der Kalender das Objekt im Feld LOCATION nennt. |
| Name des Gastes | Woher der Name kommt: SUMMARY, DESCRIPTION, PRODID, Name der Aufgabe oder „Importiert“. |
| Filtertext | Text, der aus dem Namen entfernt wird, oder ein regulärer Ausdruck, dessen Klammergruppe den Namen liefert. |
| Ignorieren | Einträge mit diesem Text werden nicht importiert. |
| Buchungen vor der Synchronisierung löschen | Ob vorher importierte Buchungen gelöscht werden, etwa alle zukünftigen des Objekts. |
| Mehrtägige Zusammenfassung | Aufeinanderfolgende Einträge zu einer Buchung zusammenfassen. |
| Quelle | Die Quelle, die importierte Buchungen bekommen. |

Beispiele für die Filter: Der Filtertext ` Reserved -  ` entfernt dieses Präfix aus „Reserved - Meier“. Der Ausdruck `/Gast: (.*)/` holt „Meier“ aus „Gast: Meier“. Ignorieren mit `Not available` überspringt gesperrte Tage eines Portals.

**Vorschau** zeigt, was importiert würde, **Jetzt importieren** führt den Import sofort aus, **Herunterladen** speichert die gelesene Datei. Automatisch läuft der Import über den Benachrichtigungsdienst und vor Verfügbarkeitsprüfungen, höchstens einmal pro Minute. Bei Fehlern wird die Aufgabe in der Liste rot markiert und der Administrator per E-Mail informiert.

### iCal-Export

Ein Export stellt die Belegung als iCal-Adresse bereit, die Portale, Google Kalender, Outlook oder EGroupware abonnieren. Die Adresse steht nach dem Speichern zum Kopieren auf der Seite; ein geheimer Schlüssel in der Adresse schützt sie.

| Feld | Bedeutung |
| --- | --- |
| Name des Gastes | Voller Name, Initialen oder Buchungsreferenz. |
| Datum | Ganze Tage, mit Check-in- und Check-out-Zeit, oder ganze Tage mit dem Abreisetag eingeschlossen. |
| Beschreibung | Buchungsstatus, eine Text-Vorlage mit Platzhaltern oder keine. |
| Objekte, Status einbeziehen | Welche Objekte und Buchungsstatus exportiert werden. |
| Buchungen einbeziehen | Alle oder nur die von Rentalot Plus erstellten, damit importierte Portalbuchungen nicht zurückgespielt werden. |

### CardDAV-Adressbuch

Das Adressbuch stellt die aktuellen und künftigen Gäste für eine Fritzbox, ein iPhone, Android mit DAVx5 oder Thunderbird bereit. Ein Anrufer wird dann mit Namen erkannt, und seine Nummer ist schnell zur Hand. Das Adressbuch ist nur lesbar; Änderungen in Geräten werden abgelehnt.

**Einrichten:**

1. In der Liste **CardDAV-Adressbuch** wählen, einen Namen eingeben, auf „Veröffentlicht“ stellen und speichern.
2. Rentalot Plus erzeugt Benutzername und ein Passwort aus 20 Zeichen. Das Passwort wird nur einmal angezeigt; jetzt kopieren.
3. Im Gerät die CardDAV-Adresse, den Benutzernamen und das Passwort eintragen. Bei der Fritzbox: Telefonie → Telefonbuch → Neues Telefonbuch → Online-Anbieter → CardDAV-Anbieter.

| Feld | Bedeutung |
| --- | --- |
| Objekte, Status, Buchungen einbeziehen | Welche Buchungen ins Adressbuch kommen, wie beim iCal-Export. Standard: Reserviert, Gebucht und Abgeschlossen. |
| Vorlauf | Alle künftigen Buchungen oder nur ab 7 bis 365 Tagen vor Anreise. |
| Nachlauf | Wie lange ein Gast nach der Abreise bleibt: bis zum Abreisetag, 1 bis 52 Wochen oder nie entfernen. Standard: 2 Wochen. |
| Benutzername | Wird erzeugt und kann geändert werden; jedes Adressbuch braucht einen eigenen. |
| CardDAV-Adresse | Für alle Adressbücher gleich: `…/index.php?option=com_rentalotplus&task=carddav`. Der Benutzername entscheidet, welches Adressbuch geliefert wird. |

Jede Buchung wird ein Kontakt mit Vorname, Nachname, E-Mail, Telefon und Mobil. Geblockte Zeiträume und Buchungen ohne Telefon und E-Mail bleiben draußen. Die Nummern werden ins Format +49… gebracht; was sich nicht umwandeln lässt, zeigt die **Vorschau** rot und lässt es weg.

**Neues Passwort** erzeugt ein neues Passwort, das alte gilt sofort nicht mehr. Für jedes Gerät kann ein eigenes Adressbuch mit eigenem Zugang angelegt werden; so lässt sich ein verlorenes Gerät einzeln sperren.

Kommt beim Einrichten das Anmeldefenster immer wieder, reicht der Webserver die Anmeldung nicht an PHP weiter. Dann gehören diese Zeilen in die `.htaccess` im Joomla-Hauptverzeichnis:

```
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
```

## Berichte

Das Menü **Berichte** fasst Buchungen, Zahlungen und Zahlen zusammen. Die meisten Berichte lassen sich nach Zeitraum, Objekt und Status filtern.

| Bericht | Inhalt |
| --- | --- |
| Buchungsübersicht | Kalender aller Objekte mit ihren Buchungen |
| Zahlungs-Fälligkeits-Bericht | Welche Zahlungen wann fällig sind und welche bezahlt sind |
| Finanzbericht | Gesamtkosten und Umsatz je Buchung, umgerechnet in die Basiswährung. Die Kurtaxe hat eine eigene Spalte und zählt nicht zum Gewinn. Die Summenzeile gilt für den ganzen gewählten Zeitraum. |
| Quellenbericht | Welche Quellen zu welchen Buchungen und Umsätzen geführt haben |
| Zeitplan-Bericht | Reinigungsplan mit Buchungsdetails, gewünschten Extras und Abreiseinformationen, mit oder ohne Gastdaten |
| Reinigungsbericht | Buchungen eines Zeitraums mit den Extras als Spalten, die beim Extra für diesen Bericht markiert sind |
| Finanz-Balkendiagramm | Umsatz pro Jahr, ohne Kurtaxe. Bei mehreren Objekten hat jedes Objekt je Jahr einen eigenen Balken. Eine Buchung zählt in dem Jahr, in dem sie anfängt. |
| Extras Balkendiagramm | Gebuchte Extras im Vergleich |
| Quellen-Tortendiagramm | Anteil der Quellen an den Buchungen |
| Tagesgrafik | Aufrufe der Kalender je Objekt, wenn die tägliche Statistik eingeschaltet ist |

### Reinigungsbericht

Der Reinigungsbericht ist als Übersicht zum Weiterleiten an die Reinigung gedacht. Die Spalte „Personen“ zählt Erwachsene, Kinder und Babys aus der Buchung zusammen. Welche Extras als Spalte erscheinen, steht beim Extra unter „Im Reinigungsbericht anzeigen“: mit Menge oder nur als „X“.

Ein Klick auf die Buchungsreferenz färbt die ganze Zeile: zuerst als neu oder geändert, dann als storniert, dann wieder ohne Farbe. Ein Klick auf ein anderes Feld färbt nur dieses Feld. So lassen sich Änderungen seit der letzten Liste markieren, bevor sie verschickt wird.

## Konfiguration

Die Seite **Konfiguration** führt zu allen Einstellungen. Bereiche, die zu einem Kapitel gehören, sind dort beschrieben; hier stehen die übrigen.

| Bereich | Beschrieben in |
| --- | --- |
| Objekte, Objekt-Eigenschaften | Objekte und Ausstattung |
| Extras, Rabatt, Rabatt-Gutscheine, Steuer | Extras, Rabatte, Steuern und Kurtaxe |
| Anfrageoptionen | Anfragen |
| Buchungsoptionen, Zahlungsplan | Online-Buchung und Zahlung |
| Verfügbarkeitsoptionen | Anzeige auf der Website |
| Text-Vorlagen | Text-Vorlagen |
| CSS-Dateien | Gestaltung mit CSS |
| Datenaufbewahrung | Datenschutz und Aufbewahrung |

### Allgemein

- **Namen:** Wie Objekte und Extras auf der Website heißen, etwa „Ferienhaus“ und „Zusatzleistungen“, in allen Sprachen.
- **E-Mail:** Empfänger der Admin-E-Mails, eine Kopie (cc), das Datumsformat in E-Mails und die Sprache der Admin-E-Mails.
- **Termine:** Art und Farbe der Datumsauswahl, Datumsformate für Website und Backend, erster Wochentag und Zeitzone.
- **Ländervorwahl:** Für Telefonnummern ohne „+“ oder „00“, Standard 49 für Deutschland (Kapitel „Buchungen“).
- **Sonstiges:** CSS-Klasse der Schaltflächen, Aufbewahrung der täglichen Statistik, ob die Website nur für angemeldete Benutzer sichtbar ist, und das Format von Exportdateien (CSV oder TSV).
- **Kalender-Beschleunigung:** Der Verfügbarkeitskalender liest dann aus einer Zwischentabelle, die eine gespeicherte Prozedur in der Datenbank füllt. Das ist deutlich schneller. Rentalot Plus prüft beim Einschalten, ob der Datenbankserver das erlaubt, und misst auf Wunsch den Geschwindigkeitsgewinn. Die Zwischentabelle aktualisiert ein stündliches MySQL-Event. Erlaubt der Server keine Events, aktualisiert sie der Kalender beim Aufruf, wenn sie älter als 60 Minuten ist. Neue Buchungen erscheinen im Kalender also spätestens nach einer Stunde. Mit der Option „Nach Änderungen sofort neu aufbauen“ wird die Tabelle zusätzlich nach jedem Speichern oder Löschen von Buchungen und Preisen im Backend neu aufgebaut. Das kann das Speichern verlangsamen; läuft PHP als FastCGI (PHP-FPM) oder unter LiteSpeed, geschieht es im Hintergrund.
- **Updates:** Der Update-Kanal legt fest, welche Versionen Joomla unter **System → Aktualisieren → Erweiterungen** anbietet. „Nur stabile Versionen“ ist der Standard. Mit „Testversionen“ trägt Rentalot Plus eine zweite Update-Quelle in Joomla ein; Joomla bietet dann die jeweils neueste Version an, Testversion oder stabile Version. Beim Zurückschalten wird die zweite Quelle wieder entfernt. Eine schon installierte Testversion bleibt installiert, bis die nächste stabile Version erscheint.

### Benachrichtigungsdienst

Der Benachrichtigungsdienst arbeitet im Hintergrund. Er wird durch Seitenaufrufe der Website oder des Backends angestoßen; ein eigener Cronjob ist nicht nötig. Ohne Admin-E-Mail-Adresse unter „Allgemein“ bricht er ab.

- **Stündlich:** iCal-Importe abholen.
- **Täglich:** Zahlungs-, Anreise- und Abreiseerinnerungen an Gäste und Admin senden, jeweils mit einstellbarer Zahl von Tagen vorher; Wechselkurse aktualisieren; die Regeln der Datenaufbewahrung umsetzen; Reservierungen, die älter als die „Dauer einer Reservierung“ sind, auf Storniert setzen und den Admin per E-Mail informieren.

Auf der Seite des Dienstes lässt er sich auch von Hand starten.

### Benutzerdefinierte Felder

Fünf Textfelder und ein Listenfeld ergänzen Anfragen und Buchungen um eigene Fragen, etwa „Anzahl der Hunde“ oder „Benötigen Sie Handtücher?“. Jedes Feld hat eine Beschriftung und eine Einstellung, wo es erscheint: nicht angezeigt, nur im Backend, in Anfragen, in Buchungen oder in beiden, jeweils optional oder Pflicht. Das Listenfeld bekommt seine Auswahl als Liste mit Kommas.

### Kartenoptionen

Objekte lassen sich auf einer Karte von Google oder Mapbox zeigen. Einzustellen sind API-Schlüssel, Größe, Zoomfaktor, Kartenmitte, ob Preise und eine Schaltfläche zu Anfrage oder Verfügbarkeit erscheinen.

### Währungen

Jede Währung hat Code, Namen, Symbol, Zahlenformat und Rundung. Ein Unterstrich im Symbol steht für ein Leerzeichen: „\_€“ ergibt „1.234,56 €“. Die Basiswährung ist die, in der Preise gespeichert sind. Weitere Währungen werden mit einem Kurs umgerechnet, der sich mit einer App-ID von Open Exchange Rates automatisch aktualisieren lässt. Ein Anpassungsfaktor schlägt auf Wunsch einen Aufschlag auf den Tageskurs.

### Quellen und Länder

**Quellen** sind die Wege, über die Gäste kommen, etwa eigene Website, Stammgast oder ein Portal. Jede Quelle hat einen Preistarif (Kapitel „Preise“) und fließt in den Quellenbericht ein. **Länder** ist die Liste für das Feld Land mit ISO-Codes.

### Importieren

Übernimmt Daten aus der kostenlosen Vorgängerversion Rentalot.

## Sicherung, Protokoll und Trace

Drei Werkzeuge helfen beim Sichern und bei der Fehlersuche: Import/Export für die Daten, das Systemprotokoll für Ereignisse und das Trace für technische Details.

### Import/Export

Unter **Import/Export** werden die Daten als SQL-Datei gesichert oder wieder eingelesen. Welche Bereiche exportiert werden, ist wählbar:

| Bereich | Inhalt |
| --- | --- |
| Vermietungsdaten | Objekte, Eigenschaften, Buchungen, Anfragen, Extras, Quellen, Währungen, Länder, Gutscheine, Synchronisationsaufgaben (iCal und CardDAV), Einstellungen und Vorlagen |
| Preise | Alle Preiszeiträume |
| Systemprotokoll | Alle Einträge des Protokolls |
| Tägliche Statistik | Aufrufe der Kalender |
| Payage-Konten, Payage-Zahlungen | Daten der Zahlungskomponente; ohne Payage leer |

Der Import überschreibt die vorhandenen Daten der enthaltenen Bereiche. Er ist für den Umzug auf eine andere Website oder das Zurückspielen einer Sicherung gedacht. Eine Sicherung der ganzen Joomla-Datenbank, etwa mit einer Backup-Erweiterung, ersetzt er nicht.

### Systemprotokoll

Das **Systemprotokoll** führt alle wichtigen Ereignisse: gesendete und fehlgeschlagene E-Mails mit Text, iCal-Importe mit ihren Änderungen, Läufe des Benachrichtigungsdienstes, Wechselkurse und Datenbankfehler. **Jetzt starten** startet den Benachrichtigungsdienst von Hand. Alte Einträge löscht die Datenaufbewahrung.

### Trace

Das Trace schreibt jeden Aufruf der Komponente mit technischen Einzelheiten in eine Datei im Ordner `components/com_rentalotplus/`. Ihr Name hat die Form `trace_<32 Zufallszeichen>.txt` und wird bei jedem Einschalten neu erzeugt. In der Datei stehen Versionen, Einstellungen, Datenbankabfragen, CardDAV-Anfragen und deren Antworten. Dazu kommt die Dauer jeder Aufgabe im Backend und des Neuaufbaus der Kalender-Zwischentabelle (Zeilen mit „Timing“).

Auf der Seite **Über** schalten die Knöpfe **On** und **Off** das Trace ein und aus; der Link **Trace File** öffnet die Datei. Beim Ausschalten werden alle Trace-Dateien gelöscht.

**Achtung:** Solange das Trace läuft, kann jeder die Datei abrufen, der ihren Namen kennt, und sie kann Gästedaten enthalten. Der Zufallsname ist praktisch nicht zu erraten, den Link aber trotzdem nicht weitergeben. Das Trace nur für die Fehlersuche einschalten und danach sofort wieder ausschalten.

## Gestaltung mit CSS

Das Aussehen der Kalender, Formulare und Tabellen auf der Website wird mit CSS-Dateien gesteuert, die unter **Konfiguration → CSS-Dateien** verwaltet werden.

### Reihenfolge der CSS-Dateien

Auf der Website lädt Rentalot Plus die Dateien immer in dieser Reihenfolge:

1. `rp_datepicker.css`: das Aussehen der Datumsauswahl. Sie ist eine eigene Datei, weil auch das Backend sie braucht.
2. `rentalotplus_base.css`: die Grundgestaltung für alles andere.
3. Die **aktive CSS-Datei**: genau eine, gewählt in der Liste der CSS-Dateien. Mitgeliefert sind die Farbschemata blau, braun, dunkel und grün.

Bei gleichem Selektor gewinnt die zuletzt geladene Datei. Die aktive Datei hat also Vorrang vor den Vorgaben. Sie braucht nur die Regeln zu enthalten, die anders aussehen sollen; alles andere kommt aus der Grundgestaltung. Neue Vorgaben aus einem Update wirken deshalb von selbst, auch wenn eine eigene Datei aktiv ist.

### Eigene CSS-Datei anlegen

1. Unter **Konfiguration → CSS-Dateien** eines der Farbschemata auswählen, **Kopieren** und der Kopie einen eigenen Namen geben.
2. Die Kopie öffnen und nur die Regeln stehen lassen oder ergänzen, die anders sein sollen.
3. Die Kopie mit dem Stern als aktive Datei wählen.

Beispiel für eine eigene Farbe der Datumsauswahl und der Bestätigung nach einer Anfrage:

```
.rp-dp {--rp-dp-head:#0a7d6c; --rp-dp-accent:#0a7d6c}
.rp_anfrage_ok {border-color:#0a7d6c}
```

### Geschützte Dateien

`rentalotplus_base.css`, `rp_datepicker.css` und die vier Farbschemata gehören zu Rentalot Plus. Sie lassen sich im Backend weder bearbeiten noch löschen; der Löschen-Knopf bleibt grau, solange eine davon ausgewählt ist. Wird die eigene aktive Datei gelöscht, gilt wieder nur die Grundgestaltung.

Eigene Anpassungen gehören in eine eigene Datei, nicht in die mitgelieferten Dateien und nicht in das CSS des Templates: Ein Update überschreibt die mitgelieferten Dateien, und Template-CSS geht bei einem Templatewechsel verloren.

Die CSS-Klassen der Komponente beginnen mit diesen Vorsätzen:

| Vorsatz | Bereich |
| --- | --- |
| `rp_` | Allgemein, etwa Schaltflächen und Formulare |
| `rpc_` | Klassische Verfügbarkeitstabelle |
| `rpd_` | Tageskalender |
| `rpe_` | Extras |
| `rpp_` | Preistabelle |
| `rp-dp` | Datumsauswahl |

Die Klasse der Schaltflächen lässt sich unter Konfiguration → Allgemein ändern, etwa um die Button-Klassen des Templates zu verwenden.

## Datenschutz und Aufbewahrung

Rentalot Plus speichert personenbezogene Daten von Gästen: Namen, Anschriften, E-Mail-Adressen, Telefonnummern und Nachrichten. Unter **Konfiguration → Datenaufbewahrung** wird festgelegt, wie lange sie bleiben. Dieses Kapitel ist keine Rechtsberatung.

### Aufbewahrungsfristen

Alle Fristen werden in Tagen angegeben; 0 bedeutet, dass nichts gelöscht wird. Der Benachrichtigungsdienst setzt sie einmal am Tag um.

| Einstellung | Wirkung |
| --- | --- |
| Abgeschlossene Buchungen anonymisieren nach | Betrifft abgeschlossene und stornierte Buchungen, gezählt ab dem Abreisetag. Vor- und Nachname werden auf den Anfangsbuchstaben gekürzt, Straße, PLZ, E-Mail und Telefonnummern geleert. Zeitraum, Ort und Beträge bleiben für Berichte erhalten. |
| Abgeschlossene Buchungen löschen nach | Abgeschlossene und stornierte Buchungen werden vollständig gelöscht, gezählt ab dem Abreisetag. |
| Buchungsdokumente löschen nach | Dateien aus „Meine Buchung“ werden gelöscht. |
| Anfragen anonymisieren nach, Anfragen löschen nach | Dasselbe für Anfragen, gezählt ab dem Tag der Anfrage. Beim Anonymisieren werden auch die Nachricht und die benutzerdefinierten Textfelder geleert, weil dort oft Adressen stehen. |
| Vergangene Preise löschen nach | Alte Preiszeiträume werden entfernt. |
| Protokolleinträge löschen nach | Alte Einträge des Systemprotokolls, die auch E-Mail-Texte enthalten, werden gelöscht. |

Gesetzliche Aufbewahrungspflichten, etwa für Rechnungen, sind bei der Wahl der Fristen zu beachten.

### Weitere Stellen mit Gästedaten

- **Anfrageformular:** Der Link zur Datenschutzerklärung wird unter Anfrageoptionen eingetragen.
- **CardDAV-Adressbuch:** Kontaktdaten der Gäste liegen auch auf den angeschlossenen Geräten. Der Nachlauf bestimmt, wann sie dort wieder verschwinden. Das Passwort ist nur verschlüsselt gespeichert.
- **iCal-Export:** Mit der Option „Name des Gastes: Initialen“ oder „Buchungsreferenz“ verlässt kein voller Name die Website.
- **Trace:** Die Trace-Datei kann Gästedaten enthalten und ist über ihren zufälligen Namen abrufbar, solange das Trace läuft.
- **Sicherungen:** Exportdateien enthalten alle Daten und sollten sicher aufbewahrt werden.

## Fehlersuche

Die meisten Probleme lassen sich mit dem Systemprotokoll und dem Trace eingrenzen. Diese Tabelle nennt häufige Fälle und ihre Ursache.

| Problem | Ursache und Lösung |
| --- | --- |
| Ein Zeitraum ist im Kalender nicht buchbar | Für diese Tage fehlt ein Preis oder er ist nicht veröffentlicht. In der Preisliste **Fehlende Tage prüfen**. |
| Gäste bekommen keine E-Mails | Die E-Mail-Einstellungen von Joomla prüfen (System → Globale Konfiguration → Server). Fehlgeschlagene E-Mails stehen mit Fehlermeldung im Systemprotokoll. |
| Keine Erinnerungen, keine Importe | Benachrichtigungsdienst eingeschaltet? Admin-E-Mail-Adresse unter Allgemein eingetragen? Im Systemprotokoll nach dem letzten Lauf sehen. |
| iCal-Import rot markiert | Die Fehlermeldung steht auf der Bearbeitungsseite der Aufgabe. Oft ist die Adresse des Portals abgelaufen oder das Zeitlimit zu kurz. |
| Kalender lädt langsam | Kalender-Beschleunigung einschalten (Konfiguration → Allgemein), falls der Datenbankserver es erlaubt. |
| Speichern einer Buchung scheitert mit Hinweis auf die Telefonnummer | Im Feld steht keine gültige Nummer. Als +49 171 1234567 eingeben oder leeren. |
| CardDAV: Anmeldefenster kommt immer wieder | Der Webserver reicht die Anmeldung nicht an PHP weiter. Die Zeilen aus dem Kapitel „Buchungssynchronisierung“ in die `.htaccess` eintragen. |
| CardDAV: Telefonbuch der Fritzbox bleibt leer | Ist das Adressbuch veröffentlicht? Zeigt die **Vorschau** Gäste? Im Trace nach Zeilen mit „CardDAV“ sehen. Geänderte Zugangsdaten übernimmt die Fritzbox nicht immer; dann das Telefonbuch in der Fritzbox löschen und neu anlegen. |
| Fehlermeldungen nach einem Update | Zuerst die Seite neu laden und den Joomla-Cache leeren. Bleibt der Fehler, das Trace einschalten und den Ablauf wiederholen. |

Fehler und Verbesserungsvorschläge nimmt das Projekt unter [Issues auf GitHub](https://github.com/SvenPausH/Rentalotplus/issues) entgegen. Hilfreich sind die Version, die Joomla- und PHP-Version und ein Ausschnitt aus dem Trace ohne Gästedaten.
