=== IAV Asset Live Board ===
Contributors: MGutberg
Tags: inventory, assets, ocr, management
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0

Inventarverwaltung für IT-Geräte mit Grundriss-Ansicht und OCR-Erkennung aus Fotos.

== Description ==

Webbasierte Inventarverwaltung für IT-Geräte in Firmenräumen.

Features:
* Geräte verwalten (Drucker, Monitore, Dockingstations, Switches, ...)
* Räume mit Gebäude und Etage
* Benutzerdefinierte Felder pro Kategorie
* Grundriss-Upload pro Etage mit Pin-Setzung für Räume
* Foto-Erfassung per Kamera oder Upload
* OCR-Erkennung im Browser (Tesseract.js) - erkennt Seriennummer, Hersteller, Modell automatisch
* Live-Dashboard mit Statistiken

== Installation ==

1. Plugin-Verzeichnis als ZIP herunterladen
2. WordPress Admin > Plugins > Installieren > Plugin hochladen
3. Aktivieren
4. Im Menü unter "Asset Board":
   - Kategorien anlegen (Drucker, Monitor, ...)
   - Räume anlegen
   - Grundrisse hochladen und Raum-Pins setzen
   - Optional: benutzerdefinierte Felder pro Kategorie
5. Auf einer Seite den Shortcode einfügen:  [asset_live_board]

== Nutzung ==

Admin-Bereich (WP-Backend):
* Asset Board > Dashboard: Statistiken und Grundriss-Übersicht
* Asset Board > Räume: Räume verwalten, Grundrisse hochladen, Pins setzen
* Asset Board > Kategorien: Geräte-Typen definieren
* Asset Board > Felder: Zusatzfelder pro Kategorie
* Asset Board > Geräte: Alle Geräte mit Filter und Suche

Frontend (via Shortcode auf beliebiger Seite):
* Dashboard mit Statistiken
* Gerät erfassen: Foto hochladen -> OCR erkennt Daten -> speichern
* Alle Geräte mit Filtern und Suche

== Changelog ==

= 1.0.0 =
* Erste Version
