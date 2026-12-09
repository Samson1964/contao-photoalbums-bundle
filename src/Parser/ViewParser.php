<?php

declare(strict_types=1);

/*
 * Dieses Bundle verwaltet Fotoalben und gibt sie unter Contao 4.13
 * und Contao 5 im Frontend aus.
 *
 * @license LGPL-3.0-or-later
 */

namespace Schachbulle\ContaoPhotoalbumsBundle\Parser;

use Contao\Config;
use Contao\Controller;
use Contao\CoreBundle\Exception\ResponseException;
use Contao\Date;
use Contao\FilesModel;
use Contao\FrontendTemplate;
use Contao\Input;
use Contao\PageModel;
use Contao\StringUtil;
use Contao\Template;
use Contao\UserModel;
use Schachbulle\ContaoPhotoalbumsBundle\Album\Album;
use Schachbulle\ContaoPhotoalbumsBundle\Download\AlbumArchive;
use Schachbulle\ContaoPhotoalbumsBundle\Helper\EmptyTemplate;
use Schachbulle\ContaoPhotoalbumsBundle\Helper\Runtime;
use Schachbulle\ContaoPhotoalbumsBundle\Model\ArchiveModel;

/**
 * Gemeinsamer Unterbau der beiden Ansichten.
 *
 * Ein Parser bekommt das Template des Moduls oder Inhaltselements, reichert es
 * an und gibt es fertig zurück. Die Aufteilung in `generate()` (Werte aus den
 * Moduleinstellungen übernehmen) und `compile()` (Daten holen und Teil-
 * Templates bauen) stammt aus der Urfassung und ist beibehalten worden, damit
 * eigene Ableitungen weiter funktionieren.
 *
 * Die früher hier benutzte Elternklasse `Contao\Frontend` ist entfallen. Ihre
 * Methoden `parseDate()`, `prepareMetaDescription()` und `generateFrontendUrl()`
 * gibt es unter Contao 5 nicht mehr; sie sind hier durch eigene, in beiden
 * Fassungen funktionierende Wege ersetzt.
 */
abstract class ViewParser
{
	/**
	 * Das Template, das am Ende ausgegeben wird.
	 *
	 * @var Template
	 */
	protected $Template;

	/**
	 * @param Template $objTemplate Das Template des Moduls oder Inhaltselements
	 */
	public function __construct($objTemplate)
	{
		if (!$objTemplate instanceof Template)
		{
			return;
		}

		$this->Template = $objTemplate;

		$this->generate();
		$this->handleDownloadRequest();
		$this->compile();
	}

	/**
	 * Liefert das Archiv aus, wenn die Adresse eines anfordert.
	 *
	 * Der Aufruf steht zwischen `generate()` und `compile()`: Die
	 * Moduleinstellungen sind dann übernommen, aber noch kein einziges
	 * Vorschaubild erzeugt. Bei einem Album mit tausend Fotos spart das den
	 * gesamten Aufbau der Seite, den ohnehin niemand zu sehen bekäme.
	 *
	 * Wer herunterladen darf, entscheidet dieselbe Klasse wie bei der Anzeige:
	 * {@see Album} wirft alles heraus, was nicht veröffentlicht, nicht
	 * freigegeben, aus einem gesperrten Archiv oder außerhalb des Zeitfilters
	 * ist. Es gibt für den Download also keine zweite Regel, die von der
	 * Anzeige abweichen könnte. Fällt das angeforderte Album durch, wird nicht
	 * etwa ein Fehler gemeldet, sondern schlicht die gewohnte Seite
	 * ausgegeben — dem Anfragenden verrät das nichts darüber, ob es das Album
	 * überhaupt gibt.
	 *
	 * @throws ResponseException Mit der Antwort, die das Archiv ausliefert
	 *
	 * @return void Kehrt zurück, wenn kein Archiv auszuliefern ist
	 */
	protected function handleDownloadRequest(): void
	{
		if (!$this->isDownloadEnabled())
		{
			return;
		}

		$intAlbumId = (int) Input::get('pa2_download');

		if ($intAlbumId < 1 || !$this->isDownloadableAlbum($intAlbumId))
		{
			return;
		}

		$objAlbumList = new Album($intAlbumId, $this->Template->getData());
		$objAlbums = $objAlbumList->getAlbums();

		if (null === $objAlbums || $objAlbums->count() < 1)
		{
			return;
		}

		$objArchive = new AlbumArchive($objAlbums->current());
		$objResponse = $objArchive->getResponse();

		// Ein Album ohne eine einzige lesbare Datei ergäbe ein leeres Archiv
		if (null === $objResponse)
		{
			return;
		}

		throw new ResponseException($objResponse);
	}

	/**
	 * Sagt, ob diese Ansicht den Download anbietet.
	 *
	 * Die Ableitungen beantworten das aus der Einstellung ihrer jeweiligen
	 * Ansicht — die Übersicht aus `pa2AlbumsDownload`, die Foto-Ansicht aus
	 * `pa2ImagesDownload`. Die Basisfassung verneint, damit eine eigene
	 * Ableitung nicht versehentlich einen Download öffnet.
	 *
	 * @return bool true, wenn der Download angeboten wird
	 */
	protected function isDownloadEnabled(): bool
	{
		return false;
	}

	/**
	 * Sagt, ob diese Ansicht gerade für dieses Album zuständig ist.
	 *
	 * Die Alben-Übersicht bejaht das für jedes Album ihrer Auswahl — sie zeigt
	 * ja viele auf einmal. Die Foto-Ansicht dagegen zeigt genau ein Album und
	 * liefert auch nur dieses aus.
	 *
	 * Das ist keine Zugriffsgrenze — die zieht {@see Album} unabhängig davon —,
	 * sondern hält das Verhalten vorhersagbar: Wer im Modul „Leser“ den
	 * Download einschaltet, meint das angezeigte Album und nicht jedes andere,
	 * das zufällig im selben Archiv liegt.
	 *
	 * @param int $intAlbumId Die angeforderte Albumnummer
	 *
	 * @return bool true, wenn diese Ansicht das Album ausliefern darf
	 */
	protected function isDownloadableAlbum(int $intAlbumId): bool
	{
		return true;
	}

	/**
	 * Baut den Verweis, der das Archiv eines Albums anfordert.
	 *
	 * Der Verweis bleibt auf der aktuellen Seite: Nur das Modul, das die
	 * Ansicht erzeugt, kennt die Archiv-Auswahl und den Zeitfilter, unter denen
	 * geprüft werden muss. Eine eigene Route hätte diesen Zusammenhang nicht.
	 *
	 * @param int $intAlbumId Die Nummer des Albums
	 *
	 * @return string Die Adresse, oder eine leere Zeichenkette ohne gültige Nummer
	 */
	protected function getDownloadLink(int $intAlbumId): string
	{
		if ($intAlbumId < 1)
		{
			return '';
		}

		// Ohne Referer-Kennung: Die gehört ins Backend, im Frontend verlängert
		// sie die Adresse nur und wechselt bei jedem Aufruf
		return StringUtil::ampersand(Controller::addToUrl('pa2_download='.$intAlbumId, false));
	}

	/**
	 * Übernimmt die Moduleinstellungen in die Arbeitsvariablen des Templates.
	 *
	 * Die Basisfassung tut nichts; die Ableitungen füllen hier Werte wie
	 * `intItemsPerPage` oder `strSubtemplate`.
	 *
	 * @return void
	 */
	protected function generate(): void
	{
	}

	/**
	 * Holt die Daten und baut die Teil-Templates.
	 *
	 * @return void
	 */
	abstract protected function compile(): void;

	/**
	 * Ersetzt das Template durch die Meldung „nichts gefunden“.
	 *
	 * Die Gestaltungsangaben des Moduls (CSS-Klasse, ID, Überschrift) werden
	 * mitübernommen, damit die Meldung an derselben Stelle und im selben
	 * Rahmen erscheint wie sonst die Alben.
	 *
	 * @param string            $strMessage Der Meldungstext
	 * @param array<int, mixed> $arrItems   Bereits gefundene Einträge; sind es
	 *                                      welche, bleibt das Template stehen
	 *
	 * @return void
	 */
	protected function setEmptyTemplate(string $strMessage, array $arrItems = array()): void
	{
		$objEmpty = new EmptyTemplate($strMessage, $arrItems);
		$objTemplate = $objEmpty->run();

		if (null === $objTemplate)
		{
			return;
		}

		$objTemplate->class = $this->Template->class ?? '';
		$objTemplate->cssID = $this->Template->cssID ?? '';
		$objTemplate->style = $this->Template->style ?? '';
		$objTemplate->headline = $this->Template->headline ?? '';
		$objTemplate->hl = $this->Template->hl ?? 'h1';

		$this->Template = $objTemplate;
	}

	/**
	 * Bereitet Text aus dem Rich-Text-Editor für die Ausgabe auf.
	 *
	 * Der früher zusätzliche Aufruf von `StringUtil::toHtml5()` ist entfallen:
	 * Die Methode gibt es unter Contao 5 nicht mehr, und sie hat ohnehin nur
	 * XHTML-Reste aus Contao-3-Zeiten aufgeräumt.
	 *
	 * @param mixed $varText Der Text aus dem Editor
	 *
	 * @return string Der Text mit verschleierten E-Mail-Adressen
	 */
	public function cleanRteOutput($varText): string
	{
		if (!\is_string($varText) || '' === $varText)
		{
			return '';
		}

		return StringUtil::encodeEmail($varText);
	}

	/**
	 * Hängt das Kommentarformular an das Template.
	 *
	 * Kommentare setzen das Paket `contao/comments-bundle` voraus. Fehlt es,
	 * bleibt `allowComments` auf false und das Template gibt gar nichts aus —
	 * ein fehlendes Zusatzpaket darf die Fotoalben nicht lahmlegen.
	 *
	 * @param object $objAlbum Der Albumdatensatz
	 *
	 * @return void
	 */
	public function addComments($objAlbum): void
	{
		if ($objAlbum->noComments || !class_exists('Contao\Comments'))
		{
			$this->Template->allowComments = false;

			return;
		}

		$objArchive = ArchiveModel::findByPk($objAlbum->pid);

		if (null === $objArchive || !$objArchive->allowComments)
		{
			$this->Template->allowComments = false;

			return;
		}

		$this->Template->allowComments = true;

		// Die Kommentar-Überschrift eine Stufe unter die Modul-Überschrift setzen
		$intHl = min((int) str_replace('h', '', (string) ($this->Template->hl ?? 'h2')), 5);
		$this->Template->hlc = 'h'.($intHl + 1);

		$arrNotifies = array();

		if ('notify_author' !== $objArchive->notify && !empty($GLOBALS['TL_ADMIN_EMAIL']))
		{
			$arrNotifies[] = $GLOBALS['TL_ADMIN_EMAIL'];
		}

		if ('notify_admin' !== $objArchive->notify)
		{
			$objAuthor = UserModel::findByPk($objAlbum->author);

			if (null !== $objAuthor)
			{
				$arrNotifies[] = $objAuthor->email;
			}
		}

		$objConfig = new \stdClass();
		$objConfig->perPage = $objArchive->perPage;
		$objConfig->order = $objArchive->sortOrder;
		$objConfig->template = 'com_default';
		$objConfig->requireLogin = $objArchive->requireLogin;
		$objConfig->disableCaptcha = $objArchive->disableCaptcha;
		$objConfig->bbcode = $objArchive->bbcode;
		$objConfig->moderate = $objArchive->moderate;

		$strClass = 'Contao\Comments';
		$objComments = new $strClass();
		$objComments->addCommentsToTemplate($this->Template, $objConfig, 'tl_photoalbums2_album', $objAlbum->id, $arrNotifies);
	}

	/**
	 * Schreibt das Aufnahmedatum ins Template.
	 *
	 * **Hier steckt die Behebung des Fehlers mit Daten vor 1970.** Die
	 * Urfassung hat mit `$intStartdate > 0` geprüft und damit jeden negativen
	 * Zeitstempel verworfen — eine Olympiade von 1968 hatte im Frontend gar
	 * kein Datum. Geprüft wird jetzt auf „leer“ statt auf „größer null“.
	 *
	 * Der Wert 0 gilt weiterhin als „kein Datum“: Er steht in Altbeständen
	 * für ein nicht gesetztes Enddatum, und der 1. Januar 1970 ist als
	 * Aufnahmedatum eines Fotoalbums nicht zu erwarten.
	 *
	 * @param object $objTemplate   Das Ziel-Template
	 * @param mixed  $varStartdate  Startdatum als Unix-Zeitstempel
	 * @param mixed  $varEnddate    Enddatum als Unix-Zeitstempel
	 *
	 * @return object Dasselbe Template mit gesetzter Eigenschaft `date`
	 */
	protected function addDateToTemplate($objTemplate, $varStartdate, $varEnddate)
	{
		if (!\is_object($objTemplate))
		{
			return $objTemplate;
		}

		global $objPage;

		$strFormat = (string) ((null !== $objPage && '' !== (string) $objPage->dateFormat) ? $objPage->dateFormat : Config::get('dateFormat'));

		// Ohne Seitenobjekt und ohne Systemeinstellung bleibt der Contao-Standard
		if ('' === $strFormat)
		{
			$strFormat = 'd.m.Y';
		}

		$strStartdate = $this->parseAlbumDate($strFormat, $varStartdate);
		$strEnddate = $this->parseAlbumDate($strFormat, $varEnddate);

		// Für <time datetime> in der Meta-Ausgabe; null heißt „nicht gesetzt“
		$objTemplate->dateStartTstamp = '' !== $strStartdate ? (int) $varStartdate : null;
		$objTemplate->dateEndTstamp = '' !== $strEnddate ? (int) $varEnddate : null;

		if ('' === $strStartdate)
		{
			$objTemplate->date = $strEnddate;
		}
		elseif ('' === $strEnddate || $strStartdate === $strEnddate)
		{
			$objTemplate->date = $strStartdate;
		}
		else
		{
			$objTemplate->date = $strStartdate.' - '.$strEnddate;
		}

		return $objTemplate;
	}

	/**
	 * Formatiert einen einzelnen Zeitstempel eines Albums.
	 *
	 * @param string $strFormat Das Datumsformat der Seite
	 * @param mixed  $varTstamp Der Zeitstempel; leer oder 0 gilt als „nicht gesetzt“
	 *
	 * @return string Das formatierte Datum oder eine leere Zeichenkette
	 */
	private function parseAlbumDate(string $strFormat, $varTstamp): string
	{
		if (null === $varTstamp || '' === (string) $varTstamp || !is_numeric($varTstamp))
		{
			return '';
		}

		$intTstamp = (int) $varTstamp;

		if (0 === $intTstamp)
		{
			return '';
		}

		return Date::parse($strFormat, $intTstamp);
	}

	/**
	 * Baut aus den Meta-Feldern die Liste für die Ausgabe.
	 *
	 * Welche Felder erscheinen, steht im Modul (`pa2AlbumsMetaFields` bzw.
	 * `pa2ImagesMetaFields`). Je nach Einstellung wird die Beschriftung
	 * mitgegeben („Fotograf: Max Mustermann“) oder weggelassen.
	 *
	 * @param object $objTemplate Das Ziel-Template
	 *
	 * @return object Dasselbe Template, gegebenenfalls mit `metaFields`
	 */
	protected function addMetaFieldsToTemplate($objTemplate)
	{
		if (!\is_object($objTemplate))
		{
			return $objTemplate;
		}

		$arrMetaFields = StringUtil::deserialize($objTemplate->arrMetaFields, true);

		// Leer vorbelegen: Die Templates geben metaHtml ohne Prüfung aus
		$objTemplate->metaHtml = '';

		if (empty($arrMetaFields))
		{
			return $objTemplate;
		}

		$arrOutput = array();

		foreach ($arrMetaFields as $strField)
		{
			$varFieldValue = $objTemplate->$strField ?? '';

			if ('' === (string) $varFieldValue)
			{
				continue;
			}

			$varLabel = $objTemplate->showMetaDescriptions
				? ($GLOBALS['TL_LANG']['PA2']['pa2MetaFieldDescription'][$strField] ?? '%s')
				: ($GLOBALS['TL_LANG']['PA2']['pa2MetaFieldWithoutDescription'][$strField] ?? '');

			// Einige Beschriftungen haben eine Einzahl- und eine Mehrzahlform
			if (\is_array($varLabel))
			{
				$varLabel = ('1' == $varFieldValue || \count($varLabel) < 2) ? $varLabel[0] : $varLabel[1];
			}

			// Ohne Platzhalter würde der Wert selbst verlorengehen
			if (false === strpos((string) $varLabel, '%s'))
			{
				$varLabel = '%s';
			}

			$arrOutput[] = array(
				'key'   => $strField,
				'value' => sprintf((string) $varLabel, $varFieldValue),
			);
		}

		if (!empty($arrOutput))
		{
			$objTemplate->metaFields = $arrOutput;
		}

		$objTemplate->metaHtml = $this->renderMetaPartial($objTemplate, $arrMetaFields);

		return $objTemplate;
	}

	/**
	 * Baut die gestaltbare Meta-Ausgabe über das Partial-Template `pa2_meta`.
	 *
	 * **Warum zusätzlich zu `metaFields`?** Dort sind Bezeichnung und Wert schon
	 * zu einem Text verklebt („Aufnahmedatum: 17.10.1968“); kein Template kann
	 * sie wieder trennen. Hier stehen sie getrennt, die Bezeichnung ohne
	 * Doppelpunkt — den setzt bei Bedarf das CSS. `metaFields` bleibt
	 * unverändert erhalten, damit eigene Templates eines Themes, die darüber
	 * laufen, weiter funktionieren.
	 *
	 * Gerendert wird hier im Parser und nicht im Template, damit ein Theme das
	 * Partial an **einer** Stelle überschreiben kann und seine eigenen
	 * Kachel-Templates nur `<?= $this->metaHtml ?>` brauchen. `FrontendTemplate`
	 * sucht `pa2_meta` dabei wie jedes andere Template zuerst im Templateordner
	 * des Themes.
	 *
	 * Die Beschreibung ist kein Listeneintrag, sondern bekommt einen eigenen
	 * Block hinter der Liste: Sie ist Fließtext aus dem Editor und gehört nicht
	 * in eine Reihe kleiner Etiketten. Ist „Meta-Beschreibungen anzeigen“
	 * ausgeschaltet, bleiben die Bezeichnungen trotzdem im Markup — ein `<dl>`
	 * ohne `<dt>` wäre ungültig —, und eine Modifier-Klasse blendet sie aus.
	 *
	 * @param object             $objTemplate  Das Template mit den Feldwerten
	 * @param array<int, string> $arrMetaFields Die gewählten Felder in ihrer Reihenfolge
	 *
	 * @return string Das Markup; leer, wenn kein einziges Feld einen Wert hat
	 */
	protected function renderMetaPartial($objTemplate, array $arrMetaFields): string
	{
		$arrLabels = $GLOBALS['TL_LANG']['PA2']['metaLabel'] ?? array();
		$arrItems = array();
		$strDescription = '';

		foreach ($arrMetaFields as $strField)
		{
			$strValue = (string) ($objTemplate->$strField ?? '');

			// Leer heißt auch: nur Markup oder Leerraum, etwa <p>&nbsp;</p> aus dem Editor
			if ('' === trim(str_replace(array('&nbsp;', "\xC2\xA0"), ' ', strip_tags($strValue, '<img>'))))
			{
				continue;
			}

			if ('description' === $strField)
			{
				$strDescription = $strValue;

				continue;
			}

			switch ($strField)
			{
				case 'date':
					$strHtml = $this->buildDateHtml($objTemplate);
					$strModifier = 'date';
					break;

				case 'numberOfAllImages':
					$intCount = (int) $strValue;
					$arrUnit = (array) ($GLOBALS['TL_LANG']['PA2']['metaCountUnit'] ?? array('', ''));
					$strUnit = (string) (1 === $intCount ? ($arrUnit[0] ?? '') : ($arrUnit[1] ?? $arrUnit[0] ?? ''));
					$strHtml = '<span class="pa2-meta__number">'.$intCount.'</span>'.('' !== $strUnit ? ' '.$strUnit : '');
					$strModifier = 'count';
					break;

				default:
					$strHtml = $strValue;
					$strModifier = $strField;
			}

			if ('' === $strHtml)
			{
				continue;
			}

			$arrItems[] = array(
				'key' => $strField,
				'modifier' => $strModifier,
				'label' => (string) ($arrLabels[$strField] ?? $strField),
				'html' => $strHtml,
			);
		}

		if (empty($arrItems) && '' === $strDescription)
		{
			return '';
		}

		$objPartial = new FrontendTemplate('pa2_meta');
		$objPartial->context = $this->getMetaContext();
		$objPartial->labelsHidden = !$objTemplate->showMetaDescriptions;
		$objPartial->items = $arrItems;
		$objPartial->description = $strDescription;
		$objPartial->descriptionLabel = (string) ($arrLabels['description'] ?? 'description');

		return $objPartial->parse();
	}

	/**
	 * Setzt das Aufnahmedatum als `<time>`-Elemente zusammen.
	 *
	 * Ein einzelner Tag — nur Start, nur Ende oder beide gleich — ergibt ein
	 * Element, ein Zeitraum zwei mit Halbgeviertstrich dazwischen. Die
	 * maschinenlesbare Angabe in `datetime` ist immer `JJJJ-MM-TT`; `date()`
	 * rechnet negative Zeitstempel richtig, Daten vor 1970 gehen also nicht
	 * verloren.
	 *
	 * @param object $objTemplate Das Template mit `dateStartTstamp`,
	 *                            `dateEndTstamp` und dem fertigen `date`
	 *
	 * @return string Das Markup; leer ohne Datum
	 */
	private function buildDateHtml($objTemplate): string
	{
		global $objPage;

		$strFormat = (string) ((null !== $objPage && '' !== (string) $objPage->dateFormat) ? $objPage->dateFormat : Config::get('dateFormat'));

		if ('' === $strFormat)
		{
			$strFormat = 'd.m.Y';
		}

		$arrStamps = array();

		foreach (array($objTemplate->dateStartTstamp ?? null, $objTemplate->dateEndTstamp ?? null) as $varStamp)
		{
			if (null !== $varStamp)
			{
				$arrStamps[date('Y-m-d', (int) $varStamp)] = (int) $varStamp;
			}
		}

		$arrParts = array();

		foreach ($arrStamps as $strIso => $intStamp)
		{
			$arrParts[] = '<time datetime="'.$strIso.'">'.Date::parse($strFormat, $intStamp).'</time>';
		}

		return implode(' – ', $arrParts);
	}

	/**
	 * Nennt die Ansicht für die Modifier-Klasse der Meta-Ausgabe.
	 *
	 * @return string `image` in der Foto-Ansicht und im Inhaltselement,
	 *                `album` in der Alben-Übersicht
	 */
	protected function getMetaContext(): string
	{
		return 'image';
	}

	/**
	 * Setzt Positionsklassen und die Spaltenbreite eines Eintrags.
	 *
	 * Daraus entstehen im Markup die Klassen `first`, `last`, `even`, `odd`,
	 * `first_page`, `last_page`, `first_all`, `last_all` und `itemNumber_N`
	 * sowie die Umbrüche der Zeilen (`rowStart`/`rowEnd`).
	 *
	 * @param object $objTemplate Das Ziel-Template
	 * @param int    $i           Laufende Nummer des Eintrags auf dieser Seite,
	 *                            beginnend bei 0
	 *
	 * @return object Dasselbe Template
	 */
	protected function addSpecificClassesToTemplate($objTemplate, int $i)
	{
		if (!\is_object($objTemplate) || !is_numeric($objTemplate->totalItems) || !is_numeric($objTemplate->intItemsPerRow))
		{
			return $objTemplate;
		}

		$arrClasses = array();
		$arrStyles = array();

		$intTotalItems = (int) $objTemplate->totalItems;
		$intItemsPerRow = max((int) $objTemplate->intItemsPerRow, 1);
		$intItemsPerPage = (int) $objTemplate->intItemsPerPage;

		$objTemplate->rowStart = false;
		$objTemplate->rowEnd = false;

		// Ohne Seitenumbruch bilden alle Einträge eine einzige Seite;
		// das verhindert zugleich eine Division durch null
		if ($intItemsPerPage < 1)
		{
			$intItemsPerPage = max($intTotalItems, 1);
		}

		$intItemNumberInRow = $i % $intItemsPerRow;
		$intItemNumberPerPage = $i % $intItemsPerPage;

		$intMaxPage = (int) ceil($intTotalItems / $intItemsPerPage);

		$intPage = (int) Input::get('page');
		$intPage = $intPage > 0 ? $intPage : 1;
		$intPage = ($intMaxPage > 0 && $intPage > $intMaxPage) ? $intMaxPage : $intPage;

		$intItemNumber = $i + 1 + (($intPage - 1) * $intItemsPerPage);

		$intFirstItemInPageNumber = (($intPage - 1) * $intItemsPerPage) + 1;
		$intFirstItemInPageNumber = min($intFirstItemInPageNumber, $intTotalItems);

		$intLastItemInPageNumber = min($intPage * $intItemsPerPage, $intTotalItems);

		$arrStyles[] = 'width: '.(100 / $intItemsPerRow).'%;';

		// Hoch- oder Querformat aus der eingestellten Bildgröße ableiten
		$arrImageSize = StringUtil::deserialize($objTemplate->size, true);
		$intWidth = (int) ($arrImageSize[0] ?? 0);
		$intHeight = (int) ($arrImageSize[1] ?? 0);

		if ($intWidth > 0 && $intHeight > 0)
		{
			if ($intWidth > $intHeight)
			{
				$arrClasses[] = 'landscape';
			}
			elseif ($intWidth < $intHeight)
			{
				$arrClasses[] = 'portrait';
			}
			else
			{
				$arrClasses[] = 'square';
			}
		}

		if (0 === $intItemNumberInRow)
		{
			$arrClasses[] = 'first';
			$objTemplate->rowStart = true;
		}

		if (($intItemNumberInRow + 1) === $intItemsPerRow || ($intItemNumberPerPage + 1) === $intItemsPerPage || $intTotalItems === ($i + 1) || $intItemNumber === $intTotalItems)
		{
			$arrClasses[] = 'last';
			$objTemplate->rowEnd = true;
		}

		if ($intItemNumber === $intFirstItemInPageNumber)
		{
			$arrClasses[] = 'first_page';
		}

		if ($intItemNumber === $intLastItemInPageNumber)
		{
			$arrClasses[] = 'last_page';
		}

		if (1 === $intItemNumber)
		{
			$arrClasses[] = 'first_all';
		}

		if ($intItemNumber === $intTotalItems)
		{
			$arrClasses[] = 'last_all';
		}

		$arrClasses[] = 'itemNumber_'.$intItemNumber;
		$arrClasses[] = (0 === $i % 2) ? 'even' : 'odd';

		// Zeilen abwechselnd kennzeichnen
		if (0 === $intItemNumberInRow)
		{
			if (!isset($GLOBALS['pa2']['pa2RowEvenOdd']))
			{
				$GLOBALS['pa2']['pa2RowEvenOdd'] = 0;
			}

			$objTemplate->rowClass = (0 === $GLOBALS['pa2']['pa2RowEvenOdd'] % 2) ? 'even' : 'odd';

			++$GLOBALS['pa2']['pa2RowEvenOdd'];
		}

		$strClass = (string) ($objTemplate->class ?? '');
		$objTemplate->class = ('' === $strClass ? '' : $strClass.' ').implode(' ', $arrClasses);

		$strStyle = (string) ($objTemplate->style ?? '');
		$objTemplate->style = ('' === $strStyle ? '' : $strStyle.' ').implode(' ', $arrStyles);

		$objTemplate->itemNumber = $intItemNumber;
		$objTemplate->firstItemInPageNumber = $intFirstItemInPageNumber;
		$objTemplate->lastItemInPageNumber = $intLastItemInPageNumber;

		return $objTemplate;
	}

	/**
	 * Setzt den Verweis auf die Foto-Ansicht eines Albums.
	 *
	 * Ziel ist entweder die im Modul eingestellte Detailseite oder — wenn keine
	 * eingestellt ist — die aktuelle Seite. Der Ersatz für das unter Contao 5
	 * entfallene `Controller::generateFrontendUrl()` ist
	 * `PageModel::getFrontendUrl()`; es gibt beide Fassungen.
	 *
	 * @param object $objTemplate Das Ziel-Template
	 * @param mixed  $varAlbum    Albumnummer oder Albumdatensatz
	 *
	 * @return object Dasselbe Template mit gesetzter Eigenschaft `href`
	 */
	protected function addLinkToTemplate($objTemplate, $varAlbum)
	{
		global $objPage;

		if (!\is_object($objTemplate))
		{
			return $objTemplate;
		}

		if (is_numeric($varAlbum))
		{
			$objAlbumList = new Album($varAlbum, $objTemplate->getData());
			$objAlbums = $objAlbumList->getAlbums();

			if (null === $objAlbums)
			{
				return $objTemplate;
			}

			$varAlbum = $objAlbums->current();
		}

		if (!\is_object($varAlbum))
		{
			return $objTemplate;
		}

		$intPageId = (null !== $objPage) ? (int) $objPage->id : 0;

		if (!empty($objTemplate->intDetailPage) && is_numeric($objTemplate->intDetailPage))
		{
			$intPageId = (int) $objTemplate->intDetailPage;
		}

		$objTargetPage = PageModel::findWithDetails($intPageId);

		if (null === $objTargetPage)
		{
			return $objTemplate;
		}

		$strAlias = '' !== (string) $varAlbum->alias ? $varAlbum->alias : $varAlbum->id;
		$strParams = Runtime::useAutoItem() ? '/'.$strAlias : '/album/'.$strAlias;

		$objTemplate->href = $objTargetPage->getFrontendUrl($strParams);

		return $objTemplate;
	}

	/**
	 * Erzeugt eine im Seitenaufbau eindeutige Kennung.
	 *
	 * Gebraucht wird sie, um die Lightbox-Gruppen mehrerer Alben auf derselben
	 * Seite auseinanderzuhalten.
	 *
	 * @return string Zwölf Zeichen aus einer Prüfsumme
	 */
	protected function generateIndividualId(): string
	{
		if (!isset($GLOBALS['pa2']['individualId']) || !\is_array($GLOBALS['pa2']['individualId']))
		{
			$GLOBALS['pa2']['individualId'] = array('count' => 0, 'id' => array());
		}

		++$GLOBALS['pa2']['individualId']['count'];

		$strId = substr(md5('pa2_'.$GLOBALS['pa2']['individualId']['count']), 1, 12);

		if (\in_array($strId, $GLOBALS['pa2']['individualId']['id'] ?? array(), true))
		{
			return $this->generateIndividualId();
		}

		$GLOBALS['pa2']['individualId']['id'][] = $strId;

		return $strId;
	}

	/**
	 * Liest den Titel eines Fotos aus den Metadaten.
	 *
	 * @param FilesModel|null $objImage Der Dateidatensatz des Fotos
	 *
	 * @return string Der Meta-Titel in der Seitensprache, ersatzweise der
	 *                englische und zuletzt der Dateiname
	 */
	protected function getImageTitle($objImage): string
	{
		if (!\is_object($objImage))
		{
			return '';
		}

		$arrMeta = StringUtil::deserialize($objImage->meta, true);
		$strLanguage = $GLOBALS['TL_LANGUAGE'] ?? 'de';

		if (!empty($arrMeta[$strLanguage]['title']))
		{
			return (string) $arrMeta[$strLanguage]['title'];
		}

		if (!empty($arrMeta['en']['title']))
		{
			return (string) $arrMeta['en']['title'];
		}

		return (string) $objImage->name;
	}

	/**
	 * Kürzt einen Text auf die Länge einer Meta-Beschreibung.
	 *
	 * Ersatz für `Frontend::prepareMetaDescription()`, das es unter Contao 5
	 * nicht mehr gibt.
	 *
	 * @param mixed $varText Der Ausgangstext, üblicherweise die
	 *                       Albumbeschreibung aus dem Editor
	 *
	 * @return string Der auf 320 Zeichen gekürzte Text ohne Markup
	 */
	protected function prepareDescription($varText): string
	{
		if (!\is_string($varText) || '' === $varText)
		{
			return '';
		}

		$strText = Runtime::replaceInsertTags($varText);
		$strText = strip_tags($strText);
		$strText = str_replace("\n", ' ', $strText);

		return trim(StringUtil::substr($strText, 320));
	}

	/**
	 * Liefert das fertig aufbereitete Template.
	 *
	 * @return Template Das Template, das der Aufrufer ausgeben soll
	 */
	public function getViewParserTemplate()
	{
		return $this->Template;
	}
}
