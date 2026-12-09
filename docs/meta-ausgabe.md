# Meta-Angaben eines Albums: Markup, Klassen, CSS

Seit Version 1.6.0 gibt ein eigenes Partial-Template **`pa2_meta`** die
Meta-Angaben aus: Aufnahmedatum, Ereignis, Ort, Fotograf, Anzahl und
Beschreibung. Dieses Dokument zeigt das Markup vorher und nachher, listet alle
Klassen und beschreibt, wie ein Theme mit eigenen Templates umsteigt.

Die Beispiele sind keine Handarbeit: Die Laufzeitprüfung erzeugt sie mit dem
echten Code, den echten Sprachdateien und dem echten Template-Lader.

```bash
php <Bundle>/tools/laufzeitpruefung.php --zeige-meta
```

(aus dem Wurzelverzeichnis einer Contao-Installation; Einrückung hier geglättet)

## Vorher und nachher

### Einzelgalerie mit allen Feldern

Vorher:

```html
<div class="info">
  <div class="date">Aufnahmedatum: 17.10.1968 - 07.11.1968</div>
  <div class="event">Ereignis: Schacholympiade Lugano</div>
  <div class="place">Aufnahmeort: Lugano</div>
  <div class="photographer">Fotograf: Unbekannt</div>
  <div class="description">Beschreibung: <p>Schacholympiade mit <strong>64 Mannschaften</strong>.</p></div>
  <div class="numberOfAllImages">Anzahl: 12 Fotos</div>
</div>
```

Nachher:

```html
<div class="info pa2-info pa2-info--image">
  <dl class="pa2-meta">
    <div class="pa2-meta__item pa2-meta__item--date date">
      <dt class="pa2-meta__label">Aufnahmedatum</dt>
      <dd class="pa2-meta__value"><time datetime="1968-10-17">17.10.1968</time> – <time datetime="1968-11-07">07.11.1968</time></dd>
    </div>
    <div class="pa2-meta__item pa2-meta__item--event event">
      <dt class="pa2-meta__label">Ereignis</dt>
      <dd class="pa2-meta__value">Schacholympiade Lugano</dd>
    </div>
    <div class="pa2-meta__item pa2-meta__item--place place">
      <dt class="pa2-meta__label">Aufnahmeort</dt>
      <dd class="pa2-meta__value">Lugano</dd>
    </div>
    <div class="pa2-meta__item pa2-meta__item--photographer photographer">
      <dt class="pa2-meta__label">Fotograf</dt>
      <dd class="pa2-meta__value">Unbekannt</dd>
    </div>
    <div class="pa2-meta__item pa2-meta__item--count numberOfAllImages">
      <dt class="pa2-meta__label">Anzahl</dt>
      <dd class="pa2-meta__value"><span class="pa2-meta__number">12</span> Fotos</dd>
    </div>
  </dl>
  <div class="pa2-description description">
    <div class="pa2-description__label">Beschreibung</div>
    <div class="pa2-description__text"><p>Schacholympiade mit <strong>64 Mannschaften</strong>.</p></div>
  </div>
</div>
```

### Einzelgalerie mit wenigen Feldern

Vorher:

```html
<div class="info">
  <div class="date">Aufnahmedatum: 25.07.2025</div>
  <div class="place">Aufnahmeort: Berlin</div>
  <div class="photographer">Fotograf: Frank Binding</div>
  <div class="numberOfAllImages">Anzahl: 35 Fotos</div>
</div>
```

Nachher — ein einzelner Tag ergibt ein einziges `<time>`, und ohne
Beschreibung entfällt ihr Block ganz:

```html
<div class="info pa2-info pa2-info--image">
  <dl class="pa2-meta">
    <div class="pa2-meta__item pa2-meta__item--date date">
      <dt class="pa2-meta__label">Aufnahmedatum</dt>
      <dd class="pa2-meta__value"><time datetime="2025-07-25">25.07.2025</time></dd>
    </div>
    <div class="pa2-meta__item pa2-meta__item--place place">
      <dt class="pa2-meta__label">Aufnahmeort</dt>
      <dd class="pa2-meta__value">Berlin</dd>
    </div>
    <div class="pa2-meta__item pa2-meta__item--photographer photographer">
      <dt class="pa2-meta__label">Fotograf</dt>
      <dd class="pa2-meta__value">Frank Binding</dd>
    </div>
    <div class="pa2-meta__item pa2-meta__item--count numberOfAllImages">
      <dt class="pa2-meta__label">Anzahl</dt>
      <dd class="pa2-meta__value"><span class="pa2-meta__number">35</span> Fotos</dd>
    </div>
  </dl>
</div>
```

Nebenbei behoben: Eine leere Beschreibung aus dem Editor (`<p>&nbsp;</p>`)
erschien vorher als leerer Kasten `<div class="description"><p>&nbsp;</p></div>`.
Sie gilt jetzt als leer und fehlt.

## Klassen

| Klasse | Element | Bedeutung |
| --- | --- | --- |
| `pa2-info` | äußerer `div` | Umhüllung, Träger der CSS-Variablen |
| `pa2-info--image` | äußerer `div` | Foto-Ansicht und Inhaltselement |
| `pa2-info--album` | äußerer `div` | Kachel in der Alben-Übersicht |
| `pa2-info--nolabels` | äußerer `div` | „Meta-Beschreibungen anzeigen“ ist aus |
| `pa2-meta` | `dl` | Liste der Angaben |
| `pa2-meta__item` | `div` um `dt`/`dd` | ein Eintrag |
| `pa2-meta__item--date`, `--event`, `--place`, `--photographer`, `--count` | dasselbe `div` | welcher Eintrag |
| `pa2-meta__label` | `dt` | Bezeichnung, ohne Doppelpunkt |
| `pa2-meta__value` | `dd` | Wert |
| `pa2-meta__number` | `span` | die Zahl in der Anzahl |
| `pa2-description` | `div` | Block der Beschreibung |
| `pa2-description__label` | `div` | ihre Bezeichnung |
| `pa2-description__text` | `div` | ihr HTML aus dem Editor |

**Veraltet**, nur noch für vorhandenes Theme-CSS im Markup: `info` (äußerer
`div`), `date`, `event`, `place`, `photographer`, `numberOfAllImages` (je
Eintrag) und `description` (Block der Beschreibung). Diese Klassen werden in
einer künftigen Hauptversion entfallen; neues CSS benutzt die mit `pa2-`.

`album_titel_info` hat das Bundle nie ausgegeben: Die Klasse stammt aus eigenen
Theme-Templates und bleibt dort, wo das Theme sie setzt.

## Warum das Standard-CSS eine Klasse Spezifität hat

Vorgesehen war, jeden Selektor ganz in `:where()` zu setzen (Spezifität null),
damit jede Theme-Regel gewinnt. In der Testinstallation zeigte die Messung
aber, dass Contaos eigene `reset.css` dann gewinnt:

```css
body, div, h1, …, dl, dt, dd, … { margin: 0; padding: 0; }
```

Ein Elementselektor (0,0,1) schlägt `:where()` (0,0,0). Kasten und Etiketten
hatten damit keinen Innenabstand und keinen Abstand zum Bildraster — unter
einem Reset, den viele Layouts eingeschaltet haben.

Deshalb gilt jetzt:

* Die **Variablen** stehen in `:where(.pa2-info)` — Spezifität null. Jede
  Neubelegung im Theme gewinnt immer.
* Jede **andere Regel** hat genau eine Klasse außerhalb von `:where()`, der
  Rest steht darin, etwa `.pa2-info--image :where(.pa2-meta__item)` — die
  Spezifität einer einzigen Klasse (0,1,0).

Damit gewinnt das Stylesheet gegen Element-Resets. Es verliert gegen jede
Theme-Regel mit mindestens einer Klasse, weil Contao die Stylesheets des
Seitenlayouts **nach** denen der Module lädt (in den Testinstallationen unter
4.13 und 5.7 gleich gemessen: `photoalbums.css`, `photoalbums-meta.css`, dann
`reset.css`, dann `theme.css`). `!important` braucht es nirgends. Der Prüfstand hält diese Regel
fest: Er zerlegt die Datei Selektor für Selektor und meldet jede Abweichung.

## Eigene Theme-Templates umstellen

Wer `pa2_wrap`, `pa2_album` oder `pa2_album_fluid` im Theme überschrieben hat,
behält zunächst die alte Ausgabe: Diese Templates laufen weiter über
`$this->metaFields`, und das liefert dieselben Daten wie bisher. Umgestellt wird
mit einer Zeile — die bisherige Schleife

```php
<?php if ($this->metaFields): ?>
  <div class="info">
    <?php foreach ($this->metaFields as $metaField): ?>
      <div class="<?= $metaField['key'] ?>"><?= $metaField['value'] ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
```

wird ersetzt durch

```php
<?= $this->metaHtml ?>
```

Danach gilt das Markup aus `pa2_meta`, und wer es anders braucht, überschreibt
nur noch dieses eine Partial.

Dabei zu beachten, wenn das Theme eigene Hüllen um die Werte gelegt hat (auf
schachbund.de etwa `<span class="wert">` in der Alben-Übersicht): Die
verschwinden mit der Schleife. Theme-CSS, das `.info .wert` anspricht, muss auf
`.pa2-meta__value` umziehen.
