# Fotoalben Changelog

## Version 1.6.0 (2026-12-09)

* Add: **Meta-Angaben per CSS gestaltbar.** Aufnahmedatum, Ereignis, Ort,
  Fotograf, Anzahl und Beschreibung gibt jetzt das Partial-Template `pa2_meta`
  aus — in Foto-Ansicht, Alben-Übersicht und Inhaltselement gleich, nur der
  Modifier unterscheidet `pa2-info--image` und `pa2-info--album`. Ein Theme
  überschreibt das Markup an dieser einen Stelle; eigene Kachel-Templates
  brauchen nur `<?= $this->metaHtml ?>`.

  Statt eines Textes „Aufnahmedatum: …“ je Feld gibt es ein `<dl class="pa2-meta">`
  mit `dt` und `dd`, Bezeichnungen ohne Doppelpunkt aus den Sprachdateien, Daten
  als `<time datetime>` (ein einzelner Tag als ein Element), die Anzahl mit
  `<span class="pa2-meta__number">` und die Beschreibung in einem eigenen Block.
  Leere Felder fehlen ganz. Ist „Meta-Beschreibungen anzeigen“ aus, blendet
  `pa2-info--nolabels` die Bezeichnungen aus, statt sie wegzulassen.

* Add: Standard-CSS `photoalbums-meta.css`, gestaltbar über 15 CSS-Variablen
  auf `.pa2-info`. Foto-Ansicht: heller Kasten mit farbiger Leiste, Angaben als
  Etiketten in einer umbrechenden Zeile, Beschreibung darunter; Übersicht
  schlicht. Ohne Media Queries, Kontraste nach WCAG AA, ohne `!important`.
  Abschaltbar mit „Fotoalben Stylesheet ignorieren“.

  Die Variablen haben die Spezifität null, jede andere Regel die einer einzigen
  Klasse. Rein mit `:where()` ging es nicht: Contaos eigene `reset.css`
  (`div { margin: 0; padding: 0 }`) schlug dann jeden Abstand — in der
  Testinstallation gemessen.

* Change: Die alten Klassen `info`, `date`, `event`, `place`, `photographer`,
  `description` und `numberOfAllImages` bleiben zusätzlich im Markup und gelten
  als veraltet. `$this->metaFields` liefert unverändert dieselben Daten, damit
  eigene Theme-Templates mit der alten Schleife weiterlaufen.

* Fix: Eine leere Beschreibung aus dem Editor (`<p>&nbsp;</p>`) erschien als
  leerer Kasten; sie gilt jetzt als leer.

## Version 1.5.0 (2026-12-09)

* Add: Die Albenliste im Backend zeigt hinter jedem Titel das Aufnahmedatum,
  etwa `Olympiade 1968 [17.10.1968 – 07.11.1968]`. Ohne Enddatum oder bei
  gleichem Tag steht ein einzelnes Datum, ohne Startdatum gar keins. Daten vor
  1970 erscheinen ebenso.

* Change: Die Laufzeitprüfung erwartet für die automatisch ermittelte
  Album-Adresse keine feste Seitennummer mehr, sondern prüft, dass die
  gefundene Seite tatsächlich ein Fotoalben-Modul trägt. Die Testinstallationen
  werden auch von anderen Sitzungen umgebaut.

## Version 1.4.0 (2026-09-28)

* Fix: **Keine Umlaute mehr im Album-Alias.** `StringUtil::standardize()` hat
  unter Contao 3 umgeschrieben, unter Contao 4 und 5 lässt es Umlaute stehen —
  so entstanden Aliase wie `dsam-düsseldorf-2023` (im Abzug vom 03.09.2026: 4
  von 618). Der neue `Helper\AlbumAlias` bildet den Alias mit dem Slug-Generator
  des Kerns und deutschem Gebietsschema; das trifft die alte Konvention genau
  (`ä` → `ae`, `ß` → `ss`, führende Ziffer → `id-`), auch für Akzente und
  osteuropäische Zeichen. Gilt für automatisch gebildete und für eingetippte
  Aliase; die Prüfung auf Doppelung läuft am umgeschriebenen Wert.

* Add: Migration „Umlaute in Album-Aliassen umschreiben“. Sie fasst nur Aliase
  mit Sonderzeichen an, hängt bei einem Zusammenstoß die Albumnummer an und
  nennt im Protokoll jede Änderung. `shouldRun()` und `run()` stützen sich auf
  dieselbe Auswertung; der zweite Lauf findet nachweislich nichts mehr.

* Add: **301-Weiterleitung alter Adressen.** `…/dsam-düsseldorf-2023` leitet
  dauerhaft auf `…/dsam-duesseldorf-2023` weiter, Parameter hinter `?` gehen
  mit. Bei einem Zusammenstoß führt die alte Adresse zum umbenannten Album und
  nicht zu dem, das schon immer so hieß. Auch Insert-Tags mit altem Alias
  finden das Album.

* Change: `ausi/slug-generator` steht jetzt ausdrücklich in `composer.json`.
  Es kam schon bisher mit dem Contao-Kern, wird aber nun unmittelbar benutzt.

## Version 1.3.0 (2026-09-28)

* Add: **Reiter „Fotoalben“ im Link-Picker**, neben Seiten, Dateien,
  Nachrichten, Events, FAQ und Artikeln. Er fügt `{{photoalbum_url::ID}}` ein;
  ist schon ein Album verlinkt, öffnet er gleich dessen Archiv. Eine einzige
  Klasse bedient Contao 4.13 und 5: Die Schnittstellen unterscheiden sich in den
  Typhinweisen, und die Methoden sind so weit gefasst geschrieben, dass sie zu
  beiden passen.

* Add: **Insert-Tags** `{{photoalbum_url::…}}`, `{{photoalbum::…}}`,
  `{{photoalbum_open::…}}` und `{{photoalbum_title::…}}`, mit Nummer oder
  Alias, auf Wunsch mit `|absolute`. Registriert über den Hook
  `replaceInsertTags`, den auch Contao 5.7 noch für alle Tags aufruft, die kein
  Resolver kennt.

* Add: **Automatische Ermittlung der Album-Adresse.** Fotoalben haben keine feste
  Weiterleitungsseite; wo ein Album erscheint, ergibt sich aus der Einbindung
  der Module. Der neue `Routing\AlbumUrlResolver` sucht Detailseiten, Seiten
  mit Leser-Modul, Seiten mit Modul „auf einer Seite“ und Inhaltselemente mit
  genau diesem Album zusammen und wählt nach einer festen, im Prüfstand
  festgeschriebenen Rangfolge. Module, die das Archiv tatsächlich führen,
  gehen vor; bei mehrsprachigen Auftritten gewinnt der eigene Seitenbaum.

* Add: Die Albenliste im Backend zeigt unter jedem Album, wohin Verweise
  führen und warum — oder dass keine Seite gefunden wurde. Das fällt damit auf,
  bevor jemand im Picker ein Album wählt, das ins Leere führen würde.

* Change: Das Archiv-Feld `modulePage` heißt jetzt „Seite mit der
  Foto-Ansicht“, steht in den Grundeinstellungen statt in den Feed-Einstellungen
  und ist keine Pflichtangabe mehr. Eingetragen übersteuert es die Automatik;
  leer ermittelt die Automatik die Seite. Der Feed bildet seine Verweise jetzt
  über dieselbe Ermittlung.

* Change: Echte Umlaute im gesamten Altbestand. Kommentare, Meldungen der
  Prüfwerkzeuge und Fehlermeldungen schrieben seit der Portierung `ue`, `oe`,
  `ae` und `ss` — 909 Stellen in 80 Dateien. Ersetzt wurde nach einer
  ausdrücklichen Wortliste und nur in Kommentaren und Textzeichenketten; für
  jede PHP-Datei und jedes Template ist nachgewiesen, dass der Codeanteil
  byte-gleich geblieben ist. Bewusst unverändert: Wörter mit echtem `ue`
  („neue“, „Quelle“, „aktuell“), Wörter mit `ss` nach heutiger Rechtschreibung
  („dass“, „muss“, „Klasse“) sowie Datei- und Bezeichnernamen wie
  `tools/pruefstand.php`.

## Version 1.2.0 (2026-09-28)

* Add: **Album als ZIP-Archiv herunterladen.** Zwei neue Schalter in den
  Moduleinstellungen — „Download in Alben-Übersicht anbieten“ und „Download in
  Foto-Ansicht anbieten“ — blenden einen Knopf ein. Das Archiv enthält alle
  Fotos und Videos in Originalgröße sowie eine Textdatei `album.txt` mit Titel,
  Aufnahmedatum, Ereignis, Ort, Fotograf und Beschreibung.

  Wer ein Album sehen darf, darf es herunterladen: Geprüft wird mit derselben
  Klasse wie bei der Anzeige, es gibt also keine zweite Zugriffsregel, die
  davon abweichen könnte. Steht der Schalter aus, liefert auch die Adresse mit
  `pa2_download` nichts.

* Add: **Alben mit weit über tausend Fotos sind ausdrücklich vorgesehen.** Der
  neue `Download\ZipStream` schreibt das Archiv unmittelbar in die Ausgabe,
  statt es erst auf der Platte zu bauen. Der Download beginnt sofort, es wird
  nichts zwischengespeichert, und der Speicherbedarf bleibt bei 256 KiB —
  gleichgültig, wie groß das Album ist.

  Ohne Komprimierung (Fotos sind bereits komprimiert), mit nachgestellter
  Prüfsumme (sonst müsste jede Datei zweimal gelesen werden) und durchgehend im
  ZIP64-Format (ein klassisches ZIP endet bei 4 GB und 65535 Einträgen). Weil
  damit jede Länge von vornherein feststeht, geht ein genaues `Content-Length`
  an den Browser: Er zeigt Fortschritt und Restdauer an. Die Sitzung wird vor
  dem Streamen geschlossen, damit der Besucher weitersurfen kann, während sein
  Album lädt.

* Add: `tools/zipprobe.php` prüft den ZIP-Schreiber ohne Contao. Jeder Prüffall
  wird in einem Unterprozess erzeugt — also über denselben Weg wie im
  Webserver — und danach mit PHPs `ZipArchive` gegengelesen, das dabei jede
  CRC-32 selbst nachrechnet. 48 Prüfungen, darunter 1200 Dateien in einem
  Archiv und die byte-genaue Vorausberechnung.

* Fix: Im englischen `tl_content.php` war die Beschriftung `pa2ImagesShowTeaser`
  deutsch geblieben, und der Hilfetext zu `pa2ImagesShowTitle` sprach vom
  Modultitel statt vom Albumtitel. `tools/sprachvergleich.php` meldet jetzt auch
  englische Werte, die wortgleich mit dem deutschen sind — das ist die Prüfung,
  die den Fehler gefunden hätte. Kurze Werte und solche ohne zwei
  kleingeschriebene Wörter bleiben ausgenommen, damit Eigennamen und
  Abkürzungen nicht ständig anschlagen.

## Version 1.1.0 (2026-09-04)

* Add: **Videos in Alben.** Neben Fotos dürfen jetzt auch Videodateien in einem
  Album liegen — ab Werk `mp4`, `m4v`, `webm` und `ogv`, änderbar über
  `$GLOBALS['pa2']['videoExtensions']`. Ausgewählt und sortiert werden sie im
  selben Feld und im selben Assistenten wie die Fotos.

  Ein Video bekommt eine einheitliche Platzhalterkachel in der Größe, die für
  die Ansicht eingestellt ist; Einzelbilder aus der Datei greift das Bundle
  nicht ab.

* Add: Eigener Video-Überlagerer (`photoalbums-video.js`, `photoalbums-video.css`).
  Die Lightbox des Themes kommt dafür nicht in Frage: Sie bekommt ihre
  Einstellungen einmal für alle Verweise mit `data-lightbox`, und colorbox
  erkennt am Dateinamen nur Bilder. Ein Video trägt deshalb `data-pa2-video`.
  Der Überlagerer kommt ohne Bibliothek aus und wird samt Stilvorlage nur auf
  Seiten geladen, auf denen tatsächlich ein Video steht. Escape oder ein Klick
  auf den Hintergrund schließt; dabei hält das Video an und springt an den
  Anfang.

* Change: Die Dateiauswahl des Albums und der Sortier-Assistent lassen jetzt
  `$GLOBALS['pa2']['mediaExtensions']` durch — Fotos **und** Videos. Der
  Sortierer bekam damit erstmals überhaupt eine Endungsliste; bislang nahm er
  aus einem mitausgewählten Ordner auch PDF- oder Textdateien auf, die als
  Kachel nur eine Lücke ergaben.

* Change: Das Feld „Vorschau Foto auswählen“ bleibt bei den Fotos. Automatisch
  (erstes oder zufälliges Foto) kommt ein Video erst zum Zuge, wenn das Album
  überhaupt kein Foto enthält.

* Change: Der Sortier-Assistent im Backend zeigt für ein Video dieselbe
  Platzhaltergrafik wie das Frontend. Zuvor blieb dort nur der Dateiname
  stehen, weil sich aus einer Videodatei kein Daumennagel erzeugen lässt.

* Change: Beschriftungen und Hilfetexte zu Auswahl, Sortierung und Vorschaubild
  in beiden Sprachen auf Videos erweitert.

## Version 1.0.1 (2026-09-03)

* Fix: Das mitgelieferte Stylesheet hat in Installationen mit **eigenen
  Templates** das Layout zerstört. Drei Regeln — `.albumInside`/`.imageInside`,
  `.album.first`/`.image.first` und `.album.last`/`.image.last` — griffen
  überall im Modul statt nur innerhalb der Umhüllungen `.albumswrap` und
  `.imagewrap`. In einem Theme mit eigenem Raster nahm `padding-left: 0`
  beziehungsweise `padding-right: 0` jeder ersten und letzten Kachel einer
  Zeile den Spaltenabstand.

  Die Regeln stammen aus der SCSS-Vorlage von photoalbums2, wo sie
  verschachtelt und damit eingegrenzt waren; beim Umschreiben in reines CSS
  hatte ich die Verschachtelung verloren. Aufgefallen ist es erst im
  Livebetrieb, weil die Urfassung ihr Stylesheet unter
  `system/modules/photoalbums2/assets/` einband — ein Pfad, den Contao 4 und 5
  gar nicht ausliefern. Die Regeln lagen dort also jahrelang brach, und dieses
  Bundle legt die Datei erstmals an eine Stelle, die wirklich geladen wird.

  Das Stylesheet ist jetzt selektorgleich mit der Urfassung: dieselben sieben
  Regeln mit denselben Selektoren (8, 8, 16, 32, 16, 16, 4).

## Version 1.0.0 (2026-09-03)

Erste Fassung des Bundles. Es tritt die Nachfolge von
`schachbulle/contao-photoalbums2` an, das seinerseits ein Fork von
`craffft/contao-photoalbums2` war. Der gesamte Altbestand aus
`system/modules/photoalbums2` wurde auf die Bundle-Struktur, auf Namensräume
und auf die heutigen Contao-Schnittstellen umgestellt.

* Add: Unterstützung für Contao 5 neben Contao 4.13
  (`contao/core-bundle: ^4.13 || ^5.0`, PHP `^7.4 || ^8.0`, geprüft unter
  PHP 8.4.24 gegen Contao 4.13.58 und 5.7.7).
* Add: Die Sortier-Assistenten aus `craffft/contao-imagesortwizard` und
  `craffft/contao-sortwizard` sind fest eingebaut. Beide Fremdpakete werden
  nicht mehr gebraucht.
* Add: Migration „Fotoalben: Texte aus tl_translation_fields in die Felder
  zurücknehmen“. Sie ersetzt in `tl_photoalbums2_album.event`, `.place`,
  `.photographer` und `.description` sowie in `tl_content.pa2Teaser` und
  `tl_module.pa2Teaser` die Verweisnummer durch den zugehörigen Text. Genau
  diese Nummern erschienen bisher im Backend und im Frontend anstelle der
  Texte. Die Tabelle `tl_translation_fields` selbst bleibt unangetastet.
* Fix: **Aufnahmedaten vor 1970 lassen sich eintragen und werden angezeigt.**
  Zwei Stellen waren schuld. Beim Speichern prüfte
  `tl_photoalbums2_album::adjustTime()` mit `$startdate < 1` und ersetzte damit
  jeden negativen Zeitstempel durch das heutige Datum; geprüft wird jetzt auf
  eine leere Angabe. In der Ansicht verwarf `addDateToTemplate()` mit
  `$intStartdate > 0` jedes negative Datum, so dass im Frontend gar keines
  erschien. Zusätzlich sind `startdate` und `enddate` von `varchar(10)` auf
  `varchar(11)` erweitert, weil das Minuszeichen eine Stelle braucht.
* Change: Die Mehrsprachigkeit über `craffft/contao-translation-fields`
  entfällt ersatzlos. Die betroffenen Felder führen wieder den Text selbst;
  `tl_content.pa2Teaser` wechselt dabei von einer Ganzzahl- auf eine
  Textspalte.
* Change: Die Frontend-Module und das Inhaltselement hängen weiterhin in
  `$GLOBALS['FE_MOD']` und `$GLOBALS['TL_CTE']`, jetzt aber mit dem vollen
  Klassennamen — das funktioniert in beiden Contao-Fassungen.
* Change: Die DCA-Rückrufe stecken nicht mehr als globale Klassen in den
  DCA-Dateien, sondern in eigenen Klassen unter `src/EventListener/DataContainer`.
  Das umgeht die Falle, dass Contao 5 zusammengeführte DCA-Dateien samt
  Rückrufklasse zwischenspeichert.
* Fix: Die Migration blieb dauerhaft als „ausstehend" stehen und der
  Installationsassistent lief im Kreis: Er bot die Migration an, meldete
  „Es waren keine Verweise auf tl_translation_fields zu ersetzen." und bot sie
  danach erneut an. Ursache war, dass `shouldRun()` einen Verweis schon dann
  als Arbeit zählte, wenn es die Zeile in `tl_translation_fields` überhaupt
  gab, während `run()` nur bei **nicht leerem** Text ersetzte. Beide benutzen
  jetzt dieselbe Auswertung. Zusätzlich bleibt ein Verweis unangetastet, dessen
  Text selbst wieder wie eine Verweisnummer aussieht — sonst hätte die Migration
  beim nächsten Lauf erneut zugeschlagen.
* Fix: Der Hilfetext zum Feed-Alias nannte in beiden Sprachen noch das
  Wurzelverzeichnis als Ablageort der XML-Datei. Die Feeds liegen jetzt im
  Verzeichnis `share` unterhalb des Webverzeichnisses.
* Fix: Die englische Beschriftung der Album-Einstellung „Erstes Vorschau Foto"
  (`albumPreviewImageTypes.first_preview_image`) fehlte; in einem englischen
  Backend erschien dort der rohe Schlüssel. Der tote Schlüssel
  `previewImageModuleTypes.first_image`, den es nur im Englischen gab, ist
  entfallen.
* Add: Die Hilfetexte der beiden Sortier-Assistenten erklären die Bedienung —
  Ziehen mit der Maus oder Verschieben mit Strg und den Pfeiltasten, und dass
  die Reihenfolge erst beim Speichern übernommen wird.
* Fix: Eine Verweisnummer, die im Rich-Text-Editor gelandet und dabei in Markup
  verpackt worden war (`<p>2071</p>`), hat die Migration übersehen — die Zahl
  blieb im Backend und im Frontend stehen. Betrifft die Felder mit Editor,
  also `description` sowie `tl_content.pa2Teaser` und `tl_module.pa2Teaser`,
  und dort jeden Datensatz, der nach dem Umstieg einmal geöffnet und
  gespeichert wurde. Erkannt wird jetzt beides: die nackte Zahl und die in
  Markup verpackte. Umgebender Text schützt weiterhin davor, dass ein echter
  Inhalt angetastet wird; die Fälle sind in `tools/pruefstand.php`
  festgeschrieben.
* Change: Zeigt ein Verweis auf eine Zeile in `tl_translation_fields`, die es
  zwar gibt, die aber **leeren** Text enthält, wird die Nummer jetzt aus dem
  Feld entfernt. Das Feld war unter photoalbums2 auch schon leer; die Nummer
  war nur ein Überbleibsel des Übersetzungsverfahrens. Bisher blieb sie stehen
  und erschien im Backend und im Frontend als nackte Zahl. Eine Zahl **ohne**
  Zeile in `tl_translation_fields` bleibt weiterhin unangetastet — sie ist dann
  ein echter Wert und kein Verweis. Geprüft an einem Abzug einer echten
  Installation: 913 leere Verweise entfernt, danach keine Zahl mehr in
  `event`, `place`, `photographer` und `description`.
* Change: Die Migration meldet am Ende, wie viele Texte übernommen und wie
  viele leere Verweise entfernt wurden, sowie wie viele Verweise auf eine
  weitere Nummer zeigen und deshalb unangetastet bleiben.
* Change: Der `replace`-Eintrag auf `contao-legacy/photoalbums2` ist entfallen.
  Er stammte aus der Urfassung und führte dazu, dass Composer beim Umstieg
  „They all replace contao-legacy/photoalbums2” meldete — also ein Paket aus
  Contao-3-Zeiten nannte statt des tatsächlich installierten
  `schachbulle/contao-photoalbums2`. Die Sperre selbst bleibt über `conflict`
  bestehen, die Meldung nennt jetzt das richtige Paket.
* Fix: Im Modus „Nur Album-Ansicht mit Lightbox” stand das erste Foto zweimal
  in der Bildergalerie. Sowohl der Titel als auch das Vorschaubild trugen den
  Lightbox-Verweis, und beide zeigten auf dasselbe Foto. Jetzt trägt nur ein
  sichtbares Element den Verweis: das Vorschaubild, und nur wenn es keines gibt,
  der Titel.
* Fix: Der Foto-Sortier-Assistent hat die Reihenfolge beim Speichern
  weggeworfen. `Widget::validator()` ruft sich bei einem Feld über `array_map`
  für jeden Eintrag selbst auf; die eigene Fassung bekam dadurch statt des
  Feldes eine einzelne UUID und lieferte ein leeres Feld zurück. In der
  Datenbank stand danach ein Feld aus leeren Feldern. Die Prüfung läuft jetzt
  ohne Aufruf der Elternfassung.
* Change: Die Sortier-Assistenten sortieren im Browser statt über
  Adressparameter mit sofortigem Datenbankschreibvorgang. Das mitgelieferte
  Skript kommt ohne MooTools aus, das Contao 5 im Backend nicht mehr ausliefert.
  Neu ist die Bedienung per Tastatur (Strg + Pfeiltaste).
* Change: Der tägliche Feed-Lauf hängt am Attribut `AsCronJob` statt an
  `$GLOBALS['TL_CRON']`, das es unter Contao 5 nicht mehr gibt. Die Feeds
  liegen jetzt unter `<Webverzeichnis>/share/`, wo auch Contao seine eigenen
  ablegt — bisher landeten sie im Wurzelverzeichnis.
* Change: Der Umschalter „veröffentlicht“ in der Albenliste nutzt den
  eingebauten Weg (`act=toggle&field=published`); der eigene Rückruf entfällt.
* Change: Die Ergänzungen an `tl_layout`, `tl_user` und `tl_user_group` laufen
  über den `PaletteManipulator` statt über `str_replace` auf die Kernpalette.
  Das frühere Ankerfeld `loadingOrder` gibt es unter Contao 5 nicht mehr.
* Fix: Das leere Ein-Punkt-Bild der versteckten Lightbox-Verweise steckt als
  Datenadresse im Markup. Bisher zeigte es auf
  `system/modules/photoalbums2/assets/blank.gif` — einen Pfad, den es seit
  Contao 4 nicht mehr gibt.
* Fix: Der Rückruf für den Zeitfilter schrieb auch beim Inhaltselement nach
  `tl_module`; jetzt wird die Tabelle aus dem Data Container genommen.
* Fix: `Pa2AlbumSorter` griff beim Sortieren nach Start- oder Enddatum auf eine
  nicht gesetzte Variable zu, wenn ein Album kein Datum hatte.
* Fix: Der Verweis „Album bearbeiten“ am Inhaltselement zeigte auf
  `contao/main.php`, das es seit Contao 4 nicht mehr gibt; die Adresse kommt
  jetzt aus dem Router.
