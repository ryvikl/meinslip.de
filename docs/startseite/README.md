# Bildschirmfotos der Startseite

Die Startseite zeigt die App in Handy-Rahmen. Die Bilder liegen unter
`public/assets/start/` und entstehen aus einer Demo-Datenbank, nicht aus
echten Shops.

## Neu bauen

```bash
docs/startseite/bauen.sh
```

Das Skript legt in einem Wegwerf-Ordner eine SQLite-Datenbank an, füllt sie
mit `saat.php`, startet die App, fotografiert sechs Bildschirme mit
`bilder.js` und legt sie als WebP ab. Die echte Datenbank wird nicht berührt.

Nötig ist das, sobald sich die gezeigten Bildschirme sichtbar ändern:
Entdecken, Shop, Timeline, Chat, Wunsch und »Mein Shop«.

## Was erfunden ist

Alles. Die fünf Shops (Mila Rosé, Lena Noir, Carla Rot, Frau Fuchs, Stella
Samt), die Käufer, Texte, Preise und Bewertungen gibt es nicht. Die Fotos in
`fotos/` sind KI-erzeugt und zeigen nur Gegenstände, keine Personen. Auf der
Startseite steht deshalb der Hinweis »Die Shops in den Bildern sind Beispiele.«

## Dateien

| Datei | Zweck |
|---|---|
| `bauen.sh` | Alles in einem Lauf |
| `saat.php` | Demo-Shops, Artikel, Beiträge, Stories, Chats |
| `bilder.js` | Aufnahmen mit Playwright, 393 × 800 in doppelter Auflösung |
| `wandeln.php` | PNG zu WebP |
| `fotos/` | Vorlagen für Artikel-, Profil- und Beitragsbilder |
