# Icon-Sätze erzeugen

Erzeugt die Icons unter `media/iconsets/` in fünf Stilen (`grey`, `white`, `colour`, `pastel`, `dark`).
Dieser Ordner wird nicht mit der Komponente ausgeliefert.

```bash
cd tools/iconsets
npm install
node build.mjs
```

Neue Motive: in `build.mjs` einen Eintrag in `ICONS` ergänzen (Dateiname, deutscher Name, Gruppe, Quelle) und das Skript erneut ausführen. Quellen sind Material Symbols (`ms:`), Material Design Icons (`mdi:`) oder eigene Zeichnungen (`cu:`). Die Gruppe bestimmt die Farbe in den Stilen `colour` und `pastel`. Neue Quellen in `media/iconsets/NOTICE.txt` eintragen.
