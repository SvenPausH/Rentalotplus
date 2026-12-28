# Rentalot Plus

Joomla-Komponente für die Vermietung von Ferienwohnungen und Ferienhäusern: Objekte, Preise, Verfügbarkeitskalender, Anfragen, Buchungen, E-Mails, Berichte und Kalender-Abgleich mit Buchungsportalen.

*Free vacation rental booking and management component for Joomla 5 and 6. [English summary below](#in-english).*

Rentalot Plus wurde ursprünglich von Chris (Les Arbres Design) entwickelt. Seit Les Arbres Design die Entwicklung eingestellt hat, wird die Komponente hier als Fork weitergeführt, kostenlos und unter der GPL.

---

## Inhalt

- [Funktionen](#funktionen)
- [Screenshots](#screenshots)
- [Voraussetzungen](#voraussetzungen)
- [Installation und Update](#installation-und-update)
- [Erste Schritte](#erste-schritte)
- [Anzeige auf der Website](#anzeige-auf-der-website)
- [Gäste-Adressbuch (CardDAV)](#gäste-adressbuch-carddav)
- [Gestaltung (CSS)](#gestaltung-css)
- [Zusatz-Erweiterungen](#zusatz-erweiterungen)
- [Änderungen und Fehlermeldungen](#änderungen-und-fehlermeldungen)
- [In English](#in-english)
- [Credits und Lizenz](#credits-und-lizenz)

---

## Funktionen

**Objekte**
- Beliebig viele Objekte mit Beschreibung, Kurzbeschreibung, Bildern, Ausstattungsmerkmalen (Attribute) und Übersetzungen
- Mindest- und Höchstaufenthalt sowie Kaution je Objekt
- Bis zu fünf Zeiträume mit abweichenden Mindesttagen, Höchsttagen und Kaution, wahlweise jedes Jahr (nur Tag und Monat) oder für ein bestimmtes Jahr
- Preisanpassung nach Belegung (z. B. Aufschlag ab einer bestimmten Personenzahl)

**Preise**
- Preise je Zeitraum und Objekt, mit Kommentar (z. B. Saisonname)
- Preistarife je Ursprungsquelle: Standardpreis, Tarif 1 und Tarif 2, z. B. für Buchungen aus anderen Portalen
- Preise neu anlegen, kopieren und in einer Liste gemeinsam bearbeiten („Alle bearbeiten“, inklusive Kommentar)
- Prüfung auf Tage ohne Preis und Preisbericht nach Saisons
- Import und Export als CSV

**Anfragen und Buchungen**
- Verfügbarkeitsprüfung, Anfrageformular mit Spam-Schutz (auf Wunsch mit Adresse, Telefon, Personen und Extras) und Online-Buchung
- Buchungsstatus Provisorisch, Gebucht, Abgeschlossen, Storniert und Geblockt
- Anfragen in Buchungen umwandeln, Buchungen kopieren
- Extras (pro Buchung, pro Nacht, pro Person …), Gutscheine und Kurtaxe (auch nach Saison, Objekt und mit ermäßigten Sätzen)
- Anzahlungen und Restzahlungen; Online-Zahlung über die Komponente Payage (optional)
- Seite „Meine Buchung“ für Gäste

**E-Mails und Vorlagen**
- Vorlagen für E-Mails und Seitentexte mit Variablen (Gastdaten, Zeitraum, Extras, Beträge …)
- Mietvertrag und Buchungsbestätigung aus eigenen LibreOffice-Vorlagen (ODT) ausfüllen
- Mehrsprachige Anrede

**Kalender-Abgleich (iCal)**
- Eingehende Synchronisierung von Belegungen aus Buchungsportalen
- Ausgehender iCal-Export je Objekt, konfigurierbar (Beschreibung, ganze Tage oder mit Uhrzeit, Abreisetag eingeschlossen)

**Gäste-Adressbuch (CardDAV)**
- Aktuelle und künftige Gäste als Adressbuch für Fritzbox, Handy, Thunderbird usw., nur lesend
- Telefonnummern im internationalen Format, damit Anrufer erkannt werden

**Berichte**
- Buchungsübersicht als Kalender, Zahlungs-Fälligkeiten, Finanzbericht (Kurtaxe getrennt ausgewiesen), Quellenbericht, Extras- und Finanzdiagramme, auch im Vergleich mehrerer Objekte
- Reinigungsbericht mit Personenzahl und Extras als Spalten, zum Weiterleiten an die Reinigung
- Aufrufstatistik je Objekt

**Website**
- Belegungskalender in mehreren Ansichten (täglich, klassisch, Blöcke), Verfügbarkeitssuche und Objektseiten
- Einbindung in Joomla-Beiträge über das Plugin [Rentalot Plus Multi-View](https://github.com/SvenPausH/Rentalotplus-Multiview-Plugin), unter anderem mit automatischer Saison-Preistabelle
- Mehrere Währungen mit Umrechnung
- Oberfläche in Deutsch, Englisch und weiteren Sprachen

---

## Screenshots

Beispiele von [residenz-am-see.eu](https://www.residenz-am-see.eu/), einer Website mit Rentalot Plus (Farbschema angepasst).

| Belegungskalender | Preistabelle (Multi-View-Plugin) |
|---|---|
| <img src="screenshots/belegungskalender.png" alt="Belegungskalender über mehrere Monate" width="400"> | <img src="screenshots/preistabelle.png" alt="Automatische Saison-Preistabelle" width="400"> |

| Anfrageformular | Extras |
|---|---|
| <img src="screenshots/anfrageformular.png" alt="Anfrageformular" width="400"> | <img src="screenshots/extras.png" alt="Liste der Extras mit Preisen" width="400"> |

---

## Voraussetzungen

| | |
|---|---|
| Joomla | 5.x oder 6.x (Joomla 4 wird nicht mehr getestet) |
| PHP | 7.0 oder neuer, empfohlen 8.1 oder neuer |
| Datenbank | MySQL ab 5.5.3 bzw. MariaDB |
| Optional | Komponente Payage ab Version 4.00 für Online-Zahlungen |

Die Kalender-Beschleunigung (Zwischentabelle mit gespeicherter Prozedur) ist optional. Nicht jeder Anbieter erlaubt gespeicherte Prozeduren oder MySQL-Events; die Installation funktioniert auch ohne.

---

## Installation und Update

1. Das aktuelle Paket `com_rentalotplus_<version>.zip` unter [Releases](https://github.com/SvenPausH/Rentalotplus/releases) herunterladen.
2. In Joomla unter **System → Erweiterungen → Installieren** hochladen.
3. Für ein Update genauso vorgehen. Daten und Einstellungen bleiben erhalten; neue Tabellen und Spalten legt der Installer selbst an.

Vor einem Update auf dem Produktivsystem: Datenbank sichern und die neue Version zuerst auf einer Testinstanz ausprobieren.

**Testversionen:** Neue Funktionen erscheinen manchmal zuerst als Testversion, auf GitHub als *Pre-release* gekennzeichnet (zum Beispiel `22.24-beta1`). Wer sie über Joomla angeboten bekommen möchte, stellt unter **Konfiguration → Allgemein → Updates** den Update-Kanal auf „Testversionen“. Standard ist „Nur stabile Versionen“.

---

## Erste Schritte

1. **Konfiguration:** Datumsformat, Währung, E-Mail-Absender, Buchungs- und Zahlungsbedingungen einstellen.
2. **Objekte** anlegen, mit Mindestaufenthalt und Kaution; bei Bedarf abweichende Zeiträume (z. B. Sommerferien mit 7 Nächten).
3. **Preise** für die Zeiträume eintragen. Ein Kommentar je Zeitraum wird als Saisonname in der Preistabelle angezeigt.
4. **Extras** wie Endreinigung, Bettwäsche oder Haustier anlegen.
5. **Vorlagen** für die E-Mails an Gäste und an dich selbst anpassen.
6. Optional: **Ursprungsquellen** mit Preistarifen und den **Kalender-Abgleich** mit Buchungsportalen einrichten.
7. Menüpunkte für Kalender, Anfrage und Buchung anlegen oder die Ansichten mit dem Multi-View-Plugin in Beiträge einbinden.

---

## Anzeige auf der Website

**Menüpunkte** der Komponente: Belegungskalender (täglich, klassisch, Blöcke), Verfügbarkeitssuche, Anfrage, Buchung und „Meine Buchung“.

**In Beiträgen** mit dem [Multi-View-Plugin](https://github.com/SvenPausH/Rentalotplus-Multiview-Plugin), zum Beispiel:

```
{rentalot_plus view=daily unit_id=1 max_months=18}
{rentalot_plus view=prices unit_id=1 extra_id=5 show_selectors=no}
{rentalot_plus view=extras heading_level=2}
```

Die Preistabelle (`view=prices`) wird bei jedem Aufruf aus den gespeicherten Preisen berechnet: Saison, Zeitraum, Mindestnächte, Preis für den Mindestaufenthalt inklusive Extras (z. B. Endreinigung) und Preis je weitere Nacht. Vergangene und nicht mehr buchbare Zeiträume werden ausgeblendet. Alle Ansichten und Parameter beschreibt die README des Plugins.

---

## Gäste-Adressbuch (CardDAV)

Rentalot Plus stellt die Gäste als CardDAV-Adressbuch bereit. Eine Fritzbox, ein iPhone, Android mit DAVx5 oder Thunderbird können es abonnieren. So wird ein Gast beim Anruf erkannt, und seine Nummer ist schnell zur Hand. Das Adressbuch kann nur gelesen werden; Änderungen in Fritzbox oder Handy werden abgelehnt.

**Einrichten:** Unter **Buchungs-Synchronisation → CardDAV-Adressbuch** ein neues Adressbuch anlegen und speichern. Dabei werden Benutzername und Passwort erzeugt. Das Passwort wird nur einmal angezeigt; mit **Neues Passwort** lässt sich jederzeit ein neues erzeugen (das alte gilt dann nicht mehr). Für jedes Gerät kann man ein eigenes Adressbuch mit eigenem Zugang anlegen.

**Welche Gäste:** Status, Objekte und „Buchungen einbeziehen“ wie beim iCal-Export. Dazu der **Vorlauf** (ab wann ein künftiger Gast erscheint) und der **Nachlauf** (wie lange er nach der Abreise bleibt). Übernommen werden Vorname, Nachname, E-Mail, Telefon und Mobil. Nummern werden ins Format `+49…` umgewandelt; was sich nicht umwandeln lässt, zeigt die **Vorschau** rot an und bleibt draußen.

**Im Gerät eintragen:** Die angezeigte CardDAV-Adresse (`…/index.php?option=com_rentalotplus&task=carddav`) mit Benutzername und Passwort. Bei der Fritzbox: Telefonie → Telefonbuch → Neues Telefonbuch → Online-Anbieter → CardDAV-Anbieter.

**Wenn das Anmeldefenster immer wiederkommt:** Manche Server reichen die Anmeldung nicht an PHP weiter. Dann in die `.htaccess` im Joomla-Hauptverzeichnis eintragen (oder ergänzen):

```
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
```

---

## Gestaltung (CSS)

Auf der Website werden die CSS-Dateien immer in dieser Reihenfolge geladen. Bei gleichem Selektor gewinnt die spätere Datei:

1. `rp_datepicker.css`: Datumsauswahl (wird auch im Backend gebraucht)
2. `rentalotplus_base.css`: Grundgestaltung
3. die aktive CSS-Datei, gewählt unter **Konfiguration → CSS-Dateien**. Mitgeliefert sind die Farbschemata blau, braun, dunkel und grün.

- Eigene Anpassungen gehören in eine eigene Datei: ein Farbschema kopieren, nur die gewünschten Änderungen darin behalten und die Kopie aktivieren.
- Die mitgelieferten Dateien sind im Backend gegen Bearbeiten und Löschen geschützt. Ein Update überschreibt sie.
- Die Klassen beginnen mit `rp_` (allgemein), `rpc_` (klassische Tabelle), `rpd_` (Tageskalender), `rpe_` (Extras), `rpp_` (Preistabelle) und `rp-dp` (Datumsauswahl).

---

## Zusatz-Erweiterungen

| Erweiterung | Zweck |
|---|---|
| [Rentalot Plus Multi-View](https://github.com/SvenPausH/Rentalotplus-Multiview-Plugin) | Content-Plugin: Kalender, Preistabelle, Extras, Suche und weitere Ansichten in Joomla-Beiträgen |
| [Rentalot Plus Danalock](https://github.com/SvenPausH/Rentalotplus_Danalock) | Zugangscodes für elektronische Türschlösser (Danalock) zu Buchungen |

---

## Änderungen und Fehlermeldungen

- Alle Versionen und Änderungen stehen in der [CHANGELOG.md](CHANGELOG.md).
- Fehler und Vorschläge bitte als [Issue](https://github.com/SvenPausH/Rentalotplus/issues) melden.

- Das Handbuch liegt im Ordner [`doku`](doku), auf Deutsch und auf Englisch.

---

## In English

Rentalot Plus is a free vacation rental management and booking component for Joomla 5 and 6. Your data stays in your own Joomla database; no external booking service or fees.

**Features:** any number of properties with prices per period, minimum stays and deposits · availability calendars (daily, classic, blocks) and availability search · enquiry form with spam protection and online booking · booking states, extras, vouchers, tourist tax, deposits and balance payments · e-mail templates with variables · iCal import from booking portals and iCal export · read-only CardDAV guest address book (e.g. for a Fritzbox, smartphone or Thunderbird) · reports (bookings, payments, finances, cleaning schedule) · multiple currencies · multilingual user interface (German, English and more).

**Screenshots:** see [above](#screenshots) (availability calendar, price table, enquiry form, extras).

**Installation:** download `com_rentalotplus_<version>.zip` from [Releases](https://github.com/SvenPausH/Rentalotplus/releases) and install it via *System → Install Extensions*. Updates appear in Joomla's update manager.

**Add-ons** (both need Rentalot Plus): [Multi-View](https://github.com/SvenPausH/Rentalotplus-Multiview-Plugin) shows calendars, price tables and forms inside articles; [Danalock](https://github.com/SvenPausH/Rentalotplus_Danalock) manages smart-lock PIN codes per booking.

A user guide in English is in the [`doku`](doku) folder. Bug reports and questions are welcome as [issues](https://github.com/SvenPausH/Rentalotplus/issues), in English or German.

Rentalot Plus was created by Chris of Les Arbres Design. After Les Arbres Design stopped development, this fork continues it.

---

## Credits und Lizenz

Rentalot Plus wurde von Chris (Les Arbres Design) entwickelt und über viele Jahre gepflegt. Ich habe die Komponente selbst rund zehn Jahre als zahlender Abonnent genutzt. Als Chris die Arbeit nicht mehr fortsetzen konnte, habe ich sie hier weitergeführt, damit sie auch unter aktuellen Joomla-Versionen verfügbar bleibt. Ein herzliches Dankeschön an Chris für diese durchdachte und solide Codebasis, ohne die es dieses Projekt nicht gäbe.

Copyright der ursprünglichen Fassung: Les Arbres Design 2009–2024. Änderungen und Weiterentwicklung: Sven. Die Copyright-Hinweise in den Quelldateien nennen beide.

Dieses Projekt ist unabhängig und steht nicht in Verbindung mit Les Arbres Design.

Lizenz: [GNU General Public License, Version 2](LICENSE). Die ursprüngliche Fassung von Les Arbres Design steht unter der GPL v2; die Änderungen und Erweiterungen in diesem Repository stehen unter der GPL v2 oder (nach Wahl) einer späteren Version.
