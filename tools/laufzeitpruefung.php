<?php

declare(strict_types=1);

/*
 * Laufzeitprüfung des Fotoalben-Bundles.
 *
 * Anders als tools/pruefstand.php braucht dieses Werkzeug eine vollständige
 * Contao-Installation samt Datenbank, in der das Bundle per Composer
 * eingebunden ist. Es startet den Kernel, lädt die Datenbereiche mit den
 * echten Kern-Definitionen und ruft einzelne Rückrufe gegen echte Datensätze
 * auf. Damit fällt auf, was der reine Ladetest nicht sieht — etwa eine
 * Palette, die auf ein Kernfeld verweist, das es gar nicht gibt.
 *
 * Aufruf aus dem Verzeichnis der Contao-Installation heraus:
 *
 *   C:\xampp\php\php.exe <Bundle>\tools\laufzeitpruefung.php
 *
 * @license LGPL-3.0-or-later
 */

use Contao\Controller;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\ManagerBundle\HttpKernel\ContaoKernel;
use Contao\System;
use Symfony\Component\HttpFoundation\Request;

$strAppDir = getcwd();

if (!is_file($strAppDir.'/vendor/autoload.php'))
{
	fwrite(STDERR, "Bitte aus dem Wurzelverzeichnis einer Contao-Installation aufrufen.\n");
	exit(1);
}

require $strAppDir.'/vendor/autoload.php';

$intErrors = 0;
$intChecks = 0;

/**
 * Meldet das Ergebnis einer Prüfung.
 *
 * @param string $strLabel Was geprüft wurde
 * @param bool   $blnOk    Ergebnis
 * @param string $strHint  Zusatzangabe
 */
function pruefe(string $strLabel, bool $blnOk, string $strHint = ''): void
{
	global $intErrors, $intChecks;

	++$intChecks;

	if ($blnOk)
	{
		echo '  [ok]   '.$strLabel.('' !== $strHint ? ' — '.$strHint : '')."\n";

		return;
	}

	++$intErrors;
	echo '  [FEHL] '.$strLabel.('' !== $strHint ? ' — '.$strHint : '')."\n";
}

$kernel = ContaoKernel::fromInput($strAppDir, new Symfony\Component\Console\Input\ArgvInput(array('', '--env=prod')));
$kernel->boot();

$container = $kernel->getContainer();
System::setContainer($container);

// Eine Backend-Anfrage vortäuschen, damit Scope-Abfragen sinnvoll antworten
$request = Request::create('/contao?do=photoalbums2');
$request->attributes->set('_scope', 'backend');
$container->get('request_stack')->push($request);

/** @var ContaoFramework $framework */
$framework = $container->get('contao.framework');
$framework->initialize();

echo "Laufzeitprüfung Fotoalben\n";
echo 'Contao: '.Contao\CoreBundle\ContaoCoreBundle::getVersion().'    PHP: '.PHP_VERSION."\n\n";

echo "1. Datenbereiche mit den Kern-Definitionen zusammenführen\n";

foreach (array('tl_photoalbums2_archive', 'tl_photoalbums2_album', 'tl_module', 'tl_content', 'tl_layout', 'tl_user', 'tl_user_group') as $strTable)
{
	try
	{
		Controller::loadDataContainer($strTable);
		System::loadLanguageFile($strTable, 'de');
		pruefe($strTable, isset($GLOBALS['TL_DCA'][$strTable]));
	}
	catch (\Throwable $e)
	{
		pruefe($strTable, false, $e->getMessage());
	}
}

System::loadLanguageFile('default', 'de');
System::loadLanguageFile('modules', 'de');

echo "\n2. Paletten und Beschriftungen\n";

pruefe('Album-Palette vollständig', str_contains((string) $GLOBALS['TL_DCA']['tl_photoalbums2_album']['palettes']['default'], 'startdate,enddate'));
pruefe('Modul-Palette photoalbums2', isset($GLOBALS['TL_DCA']['tl_module']['palettes']['pa2_on_one_page']));
pruefe('Element-Palette photoalbums2', isset($GLOBALS['TL_DCA']['tl_content']['palettes']['photoalbums2']));
pruefe('skipPhotoalbums2 im Layout', str_contains((string) $GLOBALS['TL_DCA']['tl_layout']['palettes']['default'], 'skipPhotoalbums2'));
pruefe('Rechte in tl_user', str_contains((string) $GLOBALS['TL_DCA']['tl_user']['palettes']['extend'], 'photoalbums2s'));
pruefe('Beschriftung Startdatum', 'Startdatum' === ($GLOBALS['TL_LANG']['tl_photoalbums2_album']['startdate'][0] ?? ''));
pruefe('Beschriftung Backend-Modul', '' !== ($GLOBALS['TL_LANG']['MOD']['photoalbums2'][0] ?? ''));

/*
 * Jedes Feld einer Palette muss auch definiert sein — sonst bricht der Data
 * Container beim Öffnen ab.
 */
foreach (array('tl_photoalbums2_album', 'tl_photoalbums2_archive') as $strTable)
{
	foreach ($GLOBALS['TL_DCA'][$strTable]['palettes'] as $strName => $varPalette)
	{
		if ('__selector__' === $strName || !\is_string($varPalette))
		{
			continue;
		}

		foreach (explode(',', preg_replace('/\{[^}]+\}/', '', str_replace(';', ',', $varPalette))) as $strField)
		{
			$strField = trim($strField);

			if ('' === $strField)
			{
				continue;
			}

			pruefe($strTable.'.'.$strName.': '.$strField, isset($GLOBALS['TL_DCA'][$strTable]['fields'][$strField]));
		}
	}
}

foreach (array('tl_module' => array('pa2_on_one_page', 'pa2_only_album_view', 'pa2_with_detail_page', 'photoalbums2list', 'photoalbums2view'), 'tl_content' => array('photoalbums2')) as $strTable => $arrPalettes)
{
	foreach ($arrPalettes as $strName)
	{
		$arrMissing = array();

		foreach (explode(',', preg_replace('/\{[^}]+\}/', '', str_replace(';', ',', (string) $GLOBALS['TL_DCA'][$strTable]['palettes'][$strName]))) as $strField)
		{
			$strField = trim($strField);

			if ('' !== $strField && !isset($GLOBALS['TL_DCA'][$strTable]['fields'][$strField]))
			{
				$arrMissing[] = $strField;
			}
		}

		pruefe($strTable.'.'.$strName.': alle Felder vorhanden', empty($arrMissing), implode(', ', $arrMissing));
	}
}

echo "\n3. Datum vor 1970 im Datenbereich\n";

$objDb = Contao\Database::getInstance();
$objAlbum = $objDb->prepare("SELECT * FROM tl_photoalbums2_album WHERE startdate < 0")->limit(1)->execute();

if ($objAlbum->numRows < 1)
{
	pruefe('Testalbum mit Datum vor 1970 vorhanden', false, 'kein Datensatz mit negativem startdate gefunden');
}
else
{
	$intId = (int) $objAlbum->id;
	$strStart = (string) $objAlbum->startdate;
	$strEnd = (string) $objAlbum->enddate;

	pruefe('Startdatum in der Datenbank', '' !== $strStart && (int) $strStart < 0, $strStart);

	// Der onsubmit_callback darf das Datum nicht verbiegen
	$objDc = (new ReflectionClass(Contao\DC_Table::class))->newInstanceWithoutConstructor();
	$objRefl = new ReflectionObject($objDc);

	while ($objRefl && !$objRefl->hasProperty('intId'))
	{
		$objRefl = $objRefl->getParentClass();
	}

	$objProperty = $objRefl->getProperty('intId');
	$objProperty->setAccessible(true);
	$objProperty->setValue($objDc, $intId);

	$objListener = new Schachbulle\ContaoPhotoalbumsBundle\EventListener\DataContainer\AlbumListener();
	$objListener->adjustTime($objDc);

	$objAfter = $objDb->prepare('SELECT startdate, enddate FROM tl_photoalbums2_album WHERE id=?')->limit(1)->execute($intId);

	pruefe('adjustTime lässt das Startdatum stehen', $strStart === (string) $objAfter->startdate, (string) $objAfter->startdate);
	pruefe('adjustTime lässt das Enddatum stehen', $strEnd === (string) $objAfter->enddate, (string) $objAfter->enddate);
	pruefe('Datum bleibt 1968', '17.10.1968' === Contao\Date::parse('d.m.Y', (int) $objAfter->startdate), Contao\Date::parse('d.m.Y', (int) $objAfter->startdate));

	pruefe('Keine Verweisnummer mehr im Feld event', !preg_match('/^[0-9]+$/', (string) $objAlbum->event), (string) $objAlbum->event);
	pruefe('Keine Verweisnummer mehr im Feld place', !preg_match('/^[0-9]+$/', (string) $objAlbum->place), (string) $objAlbum->place);

	echo "\n4. Backend-Ausgabe der Albenliste\n";

	$strRow = $objListener->listAlbums($objAlbum->row());
	pruefe('Albumzeile enthält den Titel', str_contains($strRow, (string) $objAlbum->title));
	pruefe('Albumzeile enthält die Statusklasse', str_contains($strRow, 'cte_type'));
}

echo "\n5. Sortier-Assistent\n";

try
{
	$strClass = $GLOBALS['BE_FFL']['pa2ImageSortWizard'];
	$objWidget = new $strClass($strClass::getAttributesFromDca(
		$GLOBALS['TL_DCA']['tl_photoalbums2_album']['fields']['imageSort'],
		'imageSort',
		null,
		'imageSort',
		'tl_photoalbums2_album'
	));

	$strOutput = $objWidget->generate();
	pruefe('Assistent erzeugt Markup', \is_string($strOutput) && '' !== $strOutput);
	pruefe('Skript eingebunden', \in_array('bundles/contaophotoalbums/sortwizard.js', $GLOBALS['TL_JAVASCRIPT'] ?? array(), true));

	/*
	 * Ohne Datensatz kennt der Assistent keine Dateien. Für die Kacheln
	 * braucht es deshalb ein Album mit echtem Inhalt — gesucht wird eines,
	 * das sowohl ein Foto als auch ein Video enthält.
	 */
	$objMitVideo = null;
	$objAlle = $objDb->execute('SELECT id, images FROM tl_photoalbums2_album');

	while ($objAlle->next())
	{
		$arrUuids = Contao\StringUtil::deserialize($objAlle->images, true);
		$blnFoto = false;
		$blnVideo = false;

		foreach ($arrUuids as $uuid)
		{
			$objDatei = Contao\FilesModel::findByUuid($uuid);

			if (null === $objDatei)
			{
				continue;
			}

			if (Schachbulle\ContaoPhotoalbumsBundle\Helper\Video::isVideoExtension((string) $objDatei->extension))
			{
				$blnVideo = true;
			}
			else
			{
				$blnFoto = true;
			}
		}

		if ($blnFoto && $blnVideo)
		{
			$objMitVideo = $objAlle->row();
			break;
		}
	}

	if (null === $objMitVideo)
	{
		pruefe('Testalbum mit Foto und Video vorhanden', false, 'kein Album gefunden, das beides enthält');
	}
	else
	{
		$objDcWizard = (new ReflectionClass(Contao\DC_Table::class))->newInstanceWithoutConstructor();
		$objReflWizard = new ReflectionObject($objDcWizard);

		while ($objReflWizard && !$objReflWizard->hasProperty('intId'))
		{
			$objReflWizard = $objReflWizard->getParentClass();
		}

		$objPropWizard = $objReflWizard->getProperty('intId');
		$objPropWizard->setAccessible(true);
		$objPropWizard->setValue($objDcWizard, (int) $objMitVideo['id']);

		$objWidget2 = new $strClass($strClass::getAttributesFromDca(
			$GLOBALS['TL_DCA']['tl_photoalbums2_album']['fields']['imageSort'],
			'imageSort',
			null,
			'imageSort',
			'tl_photoalbums2_album',
			$objDcWizard
		));

		$strMarkup = $objWidget2->generate();
		$intItems = substr_count($strMarkup, 'class="pa2-sortitem"');

		pruefe('Assistent zeigt beide Kacheln', $intItems >= 2, $intItems.' Kacheln');
		pruefe('Video bekommt die Platzhaltergrafik', str_contains($strMarkup, 'images/video.svg'));

		/*
		 * Der Pfad muss relativ bleiben — genau wie der von Contao erzeugte
		 * Daumennagel daneben. Eine vollständige Adresse wäre hier nicht
		 * sicherer, sondern unsicherer: Auf der Kommandozeile hat die Anfrage
		 * gar keinen Rechnernamen, und `Environment::get('base')` lieferte
		 * dann `http:///`.
		 */
		pruefe(
			'Platzhalter mit relativem Pfad',
			str_contains($strMarkup, 'src="bundles/contaophotoalbums/images/video.svg"'),
			$strMarkup
		);

		// Das Foto geht weiterhin durch die Bildbearbeitung
		pruefe('Foto bekommt ein erzeugtes Bild', str_contains($strMarkup, 'assets/images/'));
	}
}
catch (\Throwable $e)
{
	pruefe('Sortier-Assistent', false, $e->getMessage());
}

echo "\n6. Templates\n";

foreach (array('pa2_wrap', 'pa2_album', 'pa2_album_fluid', 'pa2_image', 'pa2_image_fluid', 'pa2_lightbox_image', 'pa2_empty') as $strTemplate)
{
	try
	{
		Contao\TemplateLoader::getPath($strTemplate, 'html5');
		pruefe($strTemplate, true);
	}
	catch (\Throwable $e)
	{
		pruefe($strTemplate, false, $e->getMessage());
	}
}

$arrGroup = Controller::getTemplateGroup('pa2_wrap');
pruefe('Templategruppe pa2_wrap gefunden', !empty($arrGroup), implode(', ', array_keys($arrGroup)));

echo "\n7. Adresse eines Albums, Insert-Tags und Link-Picker\n";

/*
 * Erwartet wird Album 1 „Olympiade 1968“ in Archiv 1, ohne eingetragene Seite
 * am Archiv — die Adresse muss also die Automatik finden. Welche Seite das
 * ist, hängt davon ab, wie die Testinstallation gerade eingerichtet ist (sie
 * wird auch von anderen Sitzungen umgebaut). Geprüft wird deshalb nicht eine
 * feste Seitennummer, sondern dass die gefundene Seite wirklich ein
 * Fotoalben-Modul trägt.
 */
Schachbulle\ContaoPhotoalbumsBundle\Routing\AlbumUrlResolver::reset();

$objAlbum1 = Contao\Database::getInstance()->prepare('SELECT * FROM tl_photoalbums2_album WHERE id=?')->limit(1)->execute(1);

if ($objAlbum1->numRows < 1)
{
	pruefe('Testalbum 1 vorhanden', false);
}
else
{
	$objResolver = new Schachbulle\ContaoPhotoalbumsBundle\Routing\AlbumUrlResolver();
	$arrTarget = $objResolver->findTarget((object) $objAlbum1->row());

	pruefe('Automatik findet eine Seite', null !== $arrTarget);
	$intTargetPage = null !== $arrTarget ? (int) $arrTarget['page']->id : 0;
	$intModulesOnPage = (int) $objDb
		->prepare("SELECT COUNT(*) AS n FROM tl_content c JOIN tl_article a ON a.id=c.pid JOIN tl_module m ON m.id=c.module WHERE a.pid=? AND c.type='module' AND m.type LIKE 'photoalbums2%'")
		->execute($intTargetPage)
		->n;

	pruefe('Gefundene Seite trägt ein Fotoalben-Modul', $intModulesOnPage > 0 || 'archive' === ($arrTarget['source'] ?? ''), 'Seite '.$intTargetPage.' über '.($arrTarget['source'] ?? '–'));
	pruefe('Gefunden über die Einbindung eines Moduls', null !== $arrTarget && \in_array($arrTarget['source'], array('detailPage', 'reader', 'onePage', 'albumView'), true), $arrTarget['source'] ?? '');
	pruefe('Album kommt als Parameter in die Adresse', null !== $arrTarget && true === $arrTarget['withParameter']);

	$strUrl = $objResolver->generate((object) $objAlbum1->row());
	pruefe('Adresse enthält Seite und Alias', null !== $arrTarget && false !== strpos($strUrl, (string) $arrTarget['page']->alias) && false !== strpos($strUrl, 'olympiade-1968'), $strUrl);

	$strAbsolute = $objResolver->generate((object) $objAlbum1->row(), true);
	pruefe('Absolute Adresse mit Schema', (bool) preg_match('#^https?://#', $strAbsolute), $strAbsolute);

	/*
	 * Über Contaos eigenen Parser, nicht über die eigene Klasse: So ist auch
	 * geprüft, dass der Hook in dieser Fassung überhaupt aufgerufen wird.
	 */
	$objParser = $container->get('contao.insert_tag.parser');
	$fnReplace = static function (string $strText) use ($objParser): string
	{
		return method_exists($objParser, 'replaceInline') ? (string) $objParser->replaceInline($strText) : (string) $objParser->replace($strText);
	};

	pruefe('{{photoalbum_url::1}} liefert die Adresse', $strUrl === $fnReplace('{{photoalbum_url::1}}'), $fnReplace('{{photoalbum_url::1}}'));
	pruefe('Alias statt Nummer ergibt dasselbe', $strUrl === $fnReplace('{{photoalbum_url::olympiade-1968}}'), $fnReplace('{{photoalbum_url::olympiade-1968}}'));
	pruefe('{{photoalbum_title::1}} liefert den Titel', 'Olympiade 1968' === $fnReplace('{{photoalbum_title::1}}'), $fnReplace('{{photoalbum_title::1}}'));
	pruefe('{{photoalbum::1}} liefert einen Verweis', (bool) preg_match('#^<a href="[^"]*olympiade-1968[^"]*" title="Olympiade 1968">Olympiade 1968</a>$#', $fnReplace('{{photoalbum::1}}')), $fnReplace('{{photoalbum::1}}'));
	pruefe('|absolute liefert Schema und Domain', (bool) preg_match('#^https?://#', $fnReplace('{{photoalbum_url::1|absolute}}')), $fnReplace('{{photoalbum_url::1|absolute}}'));
	pruefe('Unbekanntes Album ergibt nichts', '' === $fnReplace('{{photoalbum_url::999999}}'));
	pruefe('Fremde Tags bleiben unberührt', date('Y') === $fnReplace('{{date::Y}}'), $fnReplace('{{date::Y}}'));

	// Die Zeile in der Albenliste des Backends zeigt dieselbe Adresse
	$strRow = (new Schachbulle\ContaoPhotoalbumsBundle\EventListener\DataContainer\AlbumListener())->listAlbums($objAlbum1->row());
	pruefe('Albenliste zeigt die Zielseite', false !== strpos($strRow, 'pa2-urltarget') && false !== strpos($strRow, 'olympiade-1968'), strip_tags($strRow));

	/*
	 * Das Aufnahmedatum steht hinter dem Titel — auch vor 1970. Erwartet wird
	 * genau das, was Contaos Datumsformat aus den negativen Zeitstempeln macht.
	 */
	$strFormat = (string) (Contao\Config::get('dateFormat') ?: 'd.m.Y');
	$strExpectedDate = Contao\Date::parse($strFormat, (int) $objAlbum1->startdate).' – '.Contao\Date::parse($strFormat, (int) $objAlbum1->enddate);
	pruefe('Albenliste zeigt das Aufnahmedatum', false !== strpos($strRow, '['.$strExpectedDate.']'), $strExpectedDate);

	// Ohne Enddatum nur ein Datum, ohne Startdatum gar keins
	$arrOnlyStart = $objAlbum1->row();
	$arrOnlyStart['enddate'] = '';
	pruefe('Nur Startdatum ergibt ein Datum', false !== strpos((new Schachbulle\ContaoPhotoalbumsBundle\EventListener\DataContainer\AlbumListener())->listAlbums($arrOnlyStart), '['.Contao\Date::parse($strFormat, (int) $objAlbum1->startdate).']'));

	$arrNoDate = $objAlbum1->row();
	$arrNoDate['startdate'] = '';
	$arrNoDate['enddate'] = '';
	pruefe('Ohne Datum keine Klammer', false === strpos((new Schachbulle\ContaoPhotoalbumsBundle\EventListener\DataContainer\AlbumListener())->listAlbums($arrNoDate), 'pa2-albumdate'));
}

/*
 * Der Picker-Provider wird hier von Hand gebaut: Im übersetzten Behälter ist
 * er privat. Die Rechteprüfung ersetzt ein Stellvertreter — ohne angemeldeten
 * Backend-Benutzer verneinte die echte jeden Zugriff.
 */
$fnAuth = static function (bool $blnGranted)
{
	return new class($blnGranted) implements Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface
	{
		private $blnGranted;

		public function __construct(bool $blnGranted)
		{
			$this->blnGranted = $blnGranted;
		}

		public function isGranted($attribute, $subject = null, $accessDecision = null): bool
		{
			return $this->blnGranted && 'contao_user.modules' === $attribute && 'photoalbums2' === $subject;
		}
	};
};

$fnProvider = static function (bool $blnGranted) use ($container, $fnAuth)
{
	return new Schachbulle\ContaoPhotoalbumsBundle\Picker\PhotoalbumPickerProvider(
		new Knp\Menu\MenuFactory(),
		$container->get('router'),
		$container->get('translator'),
		$fnAuth($blnGranted)
	);
};

$objProvider = $fnProvider(true);
$objConfig = new Contao\CoreBundle\Picker\PickerConfig('link', array(), '{{photoalbum_url::1}}', 'photoalbumPicker');

pruefe('Picker: Reiter beim Verlinken', $objProvider->supportsContext('link'));
pruefe('Picker: kein Reiter bei der Dateiauswahl', !$objProvider->supportsContext('file'));
pruefe('Picker: kein Reiter ohne Modulrecht', !$fnProvider(false)->supportsContext('link'));
pruefe('Picker: erkennt eigenen Tag', $objProvider->supportsValue($objConfig));
pruefe('Picker: erkennt fremden Tag nicht', !$objProvider->supportsValue(new Contao\CoreBundle\Picker\PickerConfig('link', array(), '{{news_url::1}}')));
pruefe('Picker: fügt {{photoalbum_url::5}} ein', '{{photoalbum_url::5}}' === $objProvider->convertDcaValue($objConfig, 5));
pruefe('Picker: wählt Album 1 vor', '1' === (string) ($objProvider->getDcaAttributes($objConfig)['value'] ?? ''));
pruefe('Picker: Liste der Alben', 'tl_photoalbums2_album' === $objProvider->getDcaTable());

$strPickerUrl = (string) $objProvider->getUrl($objConfig);
pruefe('Picker: öffnet gleich das Archiv des Albums', false !== strpos($strPickerUrl, 'do=photoalbums2') && false !== strpos($strPickerUrl, 'table=tl_photoalbums2_album') && (bool) preg_match('/[?&]id=1(&|$)/', $strPickerUrl), $strPickerUrl);

$strLabel = (string) $objProvider->createMenuItem($objConfig)->getLabel();
pruefe('Picker: Beschriftung des Reiters', \in_array($strLabel, array('Fotoalben', 'Photo albums'), true), $strLabel);

echo "\n8. Umlaute im Alias: Migration, Weiterleitung, Backend\n";

/*
 * Drei Prüfalben mit den kritischen Fällen: ein gewöhnlicher Umlaut-Alias,
 * und ein Paar, bei dem der umgeschriebene Alias mit einem vorhandenen
 * zusammenstößt. Sie werden am Ende in jedem Fall wieder gelöscht.
 */
$objDb = Contao\Database::getInstance();
$arrProbe = array();

try
{
	foreach (array('koeln' => array('Prüfalbum Köln 2020', 'köln-2020'), 'koelnAscii' => array('Prüfalbum Koeln 2020', 'koeln-2020'), 'strasse' => array('Prüfalbum Straße', 'straße')) as $strKey => $arrData)
	{
		$objInsert = $objDb
			->prepare("INSERT INTO tl_photoalbums2_album (pid, tstamp, sorting, title, alias, published) VALUES (1, ?, 99999, ?, ?, '1')")
			->execute(time(), $arrData[0], $arrData[1]);

		$arrProbe[$strKey] = (int) $objInsert->insertId;
	}

	$objMigration = new Schachbulle\ContaoPhotoalbumsBundle\Migration\AlbumAliasMigration($container->get('database_connection'));

	pruefe('Migration erkennt Arbeit', $objMigration->shouldRun());

	$objResult = $objMigration->run();
	pruefe('Migration läuft durch', $objResult->isSuccessful(), $objResult->getMessage());

	$fnAlias = static function (int $intId) use ($objDb): string
	{
		return (string) $objDb->prepare('SELECT alias FROM tl_photoalbums2_album WHERE id=?')->execute($intId)->alias;
	};

	pruefe('straße → strasse', 'strasse' === $fnAlias($arrProbe['strasse']), $fnAlias($arrProbe['strasse']));
	pruefe('köln-2020 stößt auf koeln-2020 und bekommt die Nummer', 'koeln-2020-'.$arrProbe['koeln'] === $fnAlias($arrProbe['koeln']), $fnAlias($arrProbe['koeln']));
	pruefe('Vorhandenes koeln-2020 bleibt unberührt', 'koeln-2020' === $fnAlias($arrProbe['koelnAscii']), $fnAlias($arrProbe['koelnAscii']));

	// Die Lehre aus der Endlosschleife: Nach dem Lauf darf nichts mehr offen sein
	pruefe('Zweiter Lauf findet nichts mehr', !$objMigration->shouldRun());

	$objFound = Schachbulle\ContaoPhotoalbumsBundle\Helper\AlbumAlias::findRenamed('straße');
	pruefe('Alter Alias straße findet das Album', null !== $objFound && (int) $objFound->id === $arrProbe['strasse']);

	/*
	 * Der heikle Fall: Die alte Adresse …/köln-2020 muss zum umbenannten Album
	 * führen, nicht zu dem, das schon immer koeln-2020 hieß.
	 */
	$objFound = Schachbulle\ContaoPhotoalbumsBundle\Helper\AlbumAlias::findRenamed('köln-2020');
	pruefe('Alter Alias köln-2020 findet das richtige Album', null !== $objFound && (int) $objFound->id === $arrProbe['koeln'], null !== $objFound ? 'gefunden: '.$objFound->id : 'nichts');

	pruefe('Ein ASCII-Alias löst keine Suche aus', null === Schachbulle\ContaoPhotoalbumsBundle\Helper\AlbumAlias::findRenamed('koeln-2020'));

	Schachbulle\ContaoPhotoalbumsBundle\Routing\AlbumUrlResolver::reset();
	pruefe('Insert-Tag mit altem Alias', false !== strpos($fnReplace('{{photoalbum_url::straße}}'), 'strasse'), $fnReplace('{{photoalbum_url::straße}}'));

	// Speichern im Backend: eingetippt und leer gelassen
	$objDcAlias = (new ReflectionClass(Contao\DC_Table::class))->newInstanceWithoutConstructor();
	$objReflAlias = new ReflectionObject($objDcAlias);

	while ($objReflAlias && !$objReflAlias->hasProperty('intId'))
	{
		$objReflAlias = $objReflAlias->getParentClass();
	}

	$objPropAlias = $objReflAlias->getProperty('intId');
	$objPropAlias->setAccessible(true);
	$objPropAlias->setValue($objDcAlias, $arrProbe['strasse']);

	$objListener = new Schachbulle\ContaoPhotoalbumsBundle\EventListener\DataContainer\AlbumListener();

	pruefe('Eingetippter Alias mit Umlaut wird umgeschrieben', 'duesseldorf-oeffnung' === $objListener->generateAlias('Düsseldorf Öffnung', $objDcAlias), $objListener->generateAlias('Düsseldorf Öffnung', $objDcAlias));
	pruefe('Leeres Feld wird aus dem Titel gebildet', 'pruefalbum-strasse' === $objListener->generateAlias('', $objDcAlias), $objListener->generateAlias('', $objDcAlias));
}
catch (\Throwable $e)
{
	pruefe('Alias-Prüfung', false, $e->getMessage());
}
finally
{
	foreach ($arrProbe as $intId)
	{
		$objDb->prepare('DELETE FROM tl_photoalbums2_album WHERE id=?')->execute($intId);
	}

	pruefe('Prüfalben wieder entfernt', 0 === (int) $objDb->execute("SELECT COUNT(*) AS n FROM tl_photoalbums2_album WHERE title LIKE 'Prüfalbum %'")->n);
}

echo "\n9. Meta-Angaben (Partial pa2_meta)\n";

/*
 * Gerendert wird über den echten Parser-Code, mit echten Sprachdateien und
 * echtem Template-Lader. Eine Stellvertreterklasse umgeht nur den Konstruktor
 * und macht die beiden geschützten Methoden zugänglich.
 *
 * Mit --zeige-meta gibt das Werkzeug zusätzlich das Markup vorher (alte
 * Schleife über metaFields) und nachher aus — für Doku und Vergleich.
 */
$blnShowMeta = \in_array('--zeige-meta', $argv ?? array(), true);

// Weiter oben wurden die englischen Sprachdateien geladen; hier wird Deutsch erwartet
System::loadLanguageFile('default', 'de', true);

$fnMetaParser = static function (string $strContext)
{
	return new class($strContext) extends Schachbulle\ContaoPhotoalbumsBundle\Parser\ViewParser
	{
		private $strContext;

		public function __construct(string $strContext)
		{
			$this->strContext = $strContext;
		}

		protected function compile(): void
		{
		}

		protected function getMetaContext(): string
		{
			return $this->strContext;
		}

		public function build(array $arrData, $varStart, $varEnd)
		{
			$objTemplate = new Contao\FrontendTemplate('pa2_wrap');
			$objTemplate->setData($arrData);
			$objTemplate = $this->addDateToTemplate($objTemplate, $varStart, $varEnd);

			return $this->addMetaFieldsToTemplate($objTemplate);
		}
	};
};

$fnOldMarkup = static function ($objTemplate): string
{
	if (empty($objTemplate->metaFields))
	{
		return '';
	}

	$strOut = '<div class="info">';

	foreach ($objTemplate->metaFields as $arrField)
	{
		$strOut .= "\n  <div class=\"".$arrField['key'].'">'.$arrField['value'].'</div>';
	}

	return $strOut."\n</div>";
};

$strAllFields = serialize(array('date', 'event', 'place', 'photographer', 'description', 'numberOfAllImages'));

try
{
	// A: alle Felder, Foto-Ansicht, Bezeichnungen an, Zeitraum vor 1970
	$objA = $fnMetaParser('image')->build(array(
		'arrMetaFields' => $strAllFields,
		'showMetaDescriptions' => true,
		'event' => 'Schacholympiade Lugano',
		'place' => 'Lugano',
		'photographer' => 'Unbekannt',
		'description' => '<p>Schacholympiade mit <strong>64 Mannschaften</strong>.</p>',
		'numberOfAllImages' => 12,
	), -38106000, -36291600);

	$strA = (string) $objA->metaHtml;

	pruefe('Modifier pa2-info--image samt alter Klasse info', false !== strpos($strA, 'class="info pa2-info pa2-info--image"'));
	pruefe('Fünf Einträge in der Liste', 5 === substr_count($strA, 'class="pa2-meta__item '));
	pruefe('Bezeichnungen ohne Doppelpunkt', !preg_match('#<dt[^>]*>[^<]*:</dt>#', $strA));
	pruefe('Bezeichnung aus der Sprachdatei', false !== strpos($strA, '<dt class="pa2-meta__label">Aufnahmedatum</dt>'));
	pruefe('Zeitraum als zwei time-Elemente', 2 === substr_count($strA, '<time datetime="') && false !== strpos($strA, 'datetime="1968-10-17"') && false !== strpos($strA, 'datetime="1968-11-07"'));
	pruefe('Anzahl mit pa2-meta__number', false !== strpos($strA, '<span class="pa2-meta__number">12</span> Fotos'));
	pruefe('Anzahl trägt --count und numberOfAllImages', false !== strpos($strA, 'pa2-meta__item--count numberOfAllImages'));
	pruefe('Beschreibung im eigenen Block', (bool) preg_match('#<div class="pa2-description description">\s*<div class="pa2-description__label">Beschreibung</div>\s*<div class="pa2-description__text"><p>#', $strA));
	pruefe('Beschreibung nicht in der Liste', false === strpos($strA, 'pa2-meta__item--description'));
	pruefe('Alte Klassen an den Einträgen', false !== strpos($strA, 'pa2-meta__item--date date') && false !== strpos($strA, 'pa2-meta__item--photographer photographer'));
	pruefe('metaFields für alte Templates unverändert', 'Aufnahmedatum: '.Contao\Date::parse((string) (Contao\Config::get('dateFormat') ?: 'd.m.Y'), -38106000) === substr((string) ($objA->metaFields[0]['value'] ?? ''), 0, \strlen('Aufnahmedatum: '.Contao\Date::parse((string) (Contao\Config::get('dateFormat') ?: 'd.m.Y'), -38106000))), (string) ($objA->metaFields[0]['value'] ?? ''));

	// B: wenige Felder, Übersicht, Bezeichnungen aus, leere Beschreibung
	$objB = $fnMetaParser('album')->build(array(
		'arrMetaFields' => $strAllFields,
		'showMetaDescriptions' => false,
		'event' => '',
		'place' => 'Berlin',
		'photographer' => '',
		'description' => '<p>&nbsp;</p>',
		'numberOfAllImages' => 1,
	), '', '');

	$strB = (string) $objB->metaHtml;

	pruefe('Modifier pa2-info--album und --nolabels', false !== strpos($strB, 'class="info pa2-info pa2-info--album pa2-info--nolabels"'));
	pruefe('Leere Felder fehlen ganz', 2 === substr_count($strB, 'class="pa2-meta__item ') && false === strpos($strB, '--event') && false === strpos($strB, '--date'));
	pruefe('Leere Beschreibung (<p>&nbsp;</p>) fehlt ganz', false === strpos($strB, 'pa2-description'));
	pruefe('Einzahl bei einem Foto', false !== strpos($strB, '<span class="pa2-meta__number">1</span> Foto<'));

	// C: ein einzelner Tag ergibt ein einziges time-Element
	$strC = (string) $fnMetaParser('image')->build(array('arrMetaFields' => serialize(array('date')), 'showMetaDescriptions' => true), 1730000000, 1730000000)->metaHtml;
	pruefe('Gleicher Tag: ein time-Element', 1 === substr_count($strC, '<time '));

	$strC2 = (string) $fnMetaParser('image')->build(array('arrMetaFields' => serialize(array('date')), 'showMetaDescriptions' => true), 1730000000, '')->metaHtml;
	pruefe('Nur Start: ein time-Element', 1 === substr_count($strC2, '<time '));

	// D: nichts gesetzt ergibt gar keine Ausgabe
	$strD = (string) $fnMetaParser('image')->build(array('arrMetaFields' => $strAllFields, 'showMetaDescriptions' => true), '', '')->metaHtml;
	pruefe('Ohne Werte kein Block', '' === trim($strD), $strD);

	// E: Einzelgalerie mit wenigen Feldern, Bezeichnungen an, ein einzelner Tag
	$objE = $fnMetaParser('image')->build(array(
		'arrMetaFields' => $strAllFields,
		'showMetaDescriptions' => true,
		'place' => 'Berlin',
		'photographer' => 'Frank Binding',
		'numberOfAllImages' => 35,
	), 1753394400, 1753394400);

	$strE = (string) $objE->metaHtml;
	pruefe('Wenige Felder in der Einzelgalerie: vier Einträge, keine Beschreibung', 4 === substr_count($strE, 'class="pa2-meta__item ') && false === strpos($strE, 'pa2-description'));

	if ($blnShowMeta)
	{
		echo "\n===== VORHER, Einzelgalerie mit allen Feldern =====\n".$fnOldMarkup($objA)."\n";
		echo "\n===== NACHHER, Einzelgalerie mit allen Feldern =====\n".trim($strA)."\n";
		echo "\n===== VORHER, Einzelgalerie mit wenigen Feldern =====\n".$fnOldMarkup($objE)."\n";
		echo "\n===== NACHHER, Einzelgalerie mit wenigen Feldern =====\n".trim($strE)."\n";
	}
}
catch (\Throwable $e)
{
	pruefe('Meta-Prüfung', false, $e->getMessage().' in '.$e->getFile().':'.$e->getLine());
}

echo "\n";
echo $intErrors > 0
	? "ERGEBNIS: $intErrors von $intChecks Prüfungen fehlgeschlagen.\n"
	: "ERGEBNIS: alle $intChecks Prüfungen bestanden.\n";

exit($intErrors > 0 ? 1 : 0);
