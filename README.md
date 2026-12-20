# Rentalot Plus

Joomla-Komponente für die Vermietung von Ferienwohnungen und Ferienhäusern: Objekte, Preise, Verfügbarkeitskalender, Anfragen, Buchungen, E-Mails, Berichte und Kalender-Abgleich mit Buchungsportalen.

*Vacation rental management component for Joomla (bookings, enquiries, prices, availability calendars, iCal sync, reports). The user interface is available in several languages; this documentation is in German.*

Rentalot Plus wurde ursprünglich von Chris (Les Arbres Design) entwickelt. Dieses Repository führt die Entwicklung als Fork weiter.

---

## Inhalt

- [Funktionen](#funktionen)
- [Voraussetzungen](#voraussetzungen)
- [Installation und Update](#installation-und-update)
- [Erste Schritte](#erste-schritte)
- [Anzeige auf der Website](#anzeige-auf-der-website)
- [Gäste-Adressbuch (CardDAV)](#gäste-adressbuch-carddav)
- [Gestaltung (CSS)](#gestaltung-css)
- [Zusatz-Erweiterungen](#zusatz-erweiterungen)
- [Änderungen und Fehlermeldungen](#änderungen-und-fehlermeldungen)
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
- Verfügbarkeitsprüfung, Anfrageformular mit Spam-Schutz und Online-Buchung
- Buchungsstatus Provisorisch, Gebucht, Abgeschlossen, Storniert und Geblockt
- Anfragen in Buchungen umwandeln, Buchungen kopieren
- Extras (pro Buchung, pro Nacht, pro Person …), Gutscheine und Kurtaxe
- Anzahlungen und Restzahlungen; Online-Zahlung über die Komponente Payage (optional)
- Seite „Meine Buchung“ für Gäste

**E-Mails und Vorlagen**
- Vorlagen für E-Mails und Seitentexte mit Variablen (Gastdaten, Zeitraum, Extras, Beträge …)
- Mehrsprachige Anrede

**Kalender-Abgleich (iCal)**
- Eingehende Synchronisierung von Belegungen aus Buchungsportalen
- Ausgehender iCal-Export je Objekt, konfigurierbar (Beschreibung, ganze Tage oder mit Uhrzeit, Abreisetag eingeschlossen)

**Gäste-Adressbuch (CardDAV)**
- Aktuelle und künftige Gäste als Adressbuch für Fritzbox, Handy, Thunderbird usw., nur lesend
- Telefonnummern im internationalen Format, damit Anrufer erkannt werden

**Berichte**
- Buchungsübersicht als Kalender, Zahlungs-Fälligkeiten, Finanzbericht, Quellenbericht, Extras- und Finanzdiagramme
- Reinigungsbericht mit Extras als Spalten, zum Weiterleiten an die Reinigung
- Aufrufstatistik je Objekt

**Website**
- Belegungskalender in mehreren Ansichten (täglich, klassisch, Blöcke), Verfügbarkeitssuche und Objektseiten
- Einbindung in Joomla-Beiträge über das Plugin [Rentalot Plus Multi-View](https://github.com/SvenPausH/Rentalotplus-Multiview-Plugin), unter anderem mit automatischer Saison-Preistabelle
- Mehrere Währungen mit Umrechnung
- Oberfläche in Deutsch, Englisch und weiteren Sprachen

---

## Voraussetzungen

| | |
|---|---|
| Joomla | 4.x oder 5.x (Neuere Hauptversionen sind nicht getestet; die Installation zeigt dann einen Hinweis.) |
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

- `rentalotplus_base.css` enthält die Grundgestaltung und wird immer geladen.
- Unter **Konfiguration → CSS** wird zusätzlich eine aktive CSS-Datei gewählt. Mitgeliefert sind die Farbschemata blau, braun, dunkel und grün. Sie lassen sich nicht bearbeiten, aber kopieren; die Kopie kann man dort bearbeiten und aktivieren.
- Eigene Anpassungen gehören in eine solche Kopie und nicht in die mitgelieferten Dateien, denn diese werden bei einem Update überschrieben.
- Die Klassen beginnen mit `rp_` (allgemein), `rpc_` (klassische Tabelle), `rpd_` (Tageskalender), `rpe_` (Extras) und `rpp_` (Preistabelle).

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

Ältere Handbücher des ursprünglichen Entwicklers liegen im Ordner `doku` (Stand Version 21, auf Englisch). Neuere Funktionen sind dort nicht beschrieben.

---

## Credits und Lizenz

Ursprünglich entwickelt von Chris (Les Arbres Design). Weiterentwicklung und Pflege durch Sven. Herzlichen Dank an Chris für die solide Grundlage dieser Komponente.

Lizenz: [GNU General Public License v3](LICENSE)
