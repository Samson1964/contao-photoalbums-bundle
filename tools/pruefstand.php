<?php

declare(strict_types=1);

/*
 * Prüfstand des Fotoalben-Bundles.
 *
 * Prüft ohne Datenbank und ohne Composer-Installation des Bundles, ob sich
 * Klassen, Konfiguration, Sprachdateien und Datenbereiche unter einer
 * bestimmten Contao-Fassung überhaupt laden lassen. Das fängt genau die
 * Fehler ab, die ein `php -l` nicht sieht: fehlende Klassen, entfallene
 * Konstanten, falsche Elternklassen.
 *
 * Aufruf (der XAMPP-Interpreter ist nötig, die Testinstallationen sind für
 * PHP 8.4 gebaut):
 *
 *   C:\xampp\php\php.exe tools/pruefstand.php F:\Claude\contao-test-413
 *   C:\xampp\php\php.exe tools/pruefstand.php F:\Claude\contao-test
 *
 * @license LGPL-3.0-or-later
 */

use Contao\System;
use Schachbulle\ContaoPhotoalbumsBundle\Helper\Video;
use Schachbulle\ContaoPhotoalbumsBundle\Routing\AlbumUrlResolver as Resolver;
use Symfony\Component\DependencyInjection\ContainerBuilder;

$strInstall = $argv[1] ?? '';

if ('' === $strInstall || !is_file($strInstall.'/vendor/autoload.php'))
{
	fwrite(STDERR, "Aufruf: php tools/pruefstand.php <Pfad zur Contao-Installation>\n");
	exit(1);
}

$strBundleDir = \dirname(__DIR__);

/*
 * Der eigene Autoloader muss VOR dem von Composer stehen: Liegt in der
 * Testinstallation schon eine Packagist-Fassung des Bundles, würde sonst die
 * geprüft und nicht der Arbeitsstand.
 */
spl_autoload_register(
	static function (string $strClass) use ($strBundleDir): void
	{
		$strPrefix = 'Schachbulle\\ContaoPhotoalbumsBundle\\';

		if (0 !== strncmp($strClass, $strPrefix, \strlen($strPrefix)))
		{
			return;
		}

		$strFile = $strBundleDir.'/src/'.str_replace('\\', '/', substr($strClass, \strlen($strPrefix))).'.php';

		if (is_file($strFile))
		{
			require_once $strFile;
		}
	},
	true,
	true
);

require $strInstall.'/vendor/autoload.php';

$intErrors = 0;
$intChecks = 0;

/**
 * Meldet das Ergebnis einer Prüfung.
 *
 * @param string $strLabel Was geprüft wurde
 * @param bool   $blnOk    Ergebnis
 * @param string $strHint  Zusatzangabe im Fehlerfall
 */
function pruefe(string $strLabel, bool $blnOk, string $strHint = ''): void
{
	global $intErrors, $intChecks;

	++$intChecks;

	if ($blnOk)
	{
		echo '  [ok]   '.$strLabel."\n";

		return;
	}

	++$intErrors;
	echo '  [FEHL] '.$strLabel.('' !== $strHint ? ' — '.$strHint : '')."\n";
}

echo "Prüfstand Fotoalben — Installation: $strInstall\n";
echo 'Contao-Fassung: '.(class_exists('Contao\CoreBundle\ContaoCoreBundle') ? \Contao\CoreBundle\ContaoCoreBundle::getVersion() : 'unbekannt')."\n";
echo 'PHP: '.PHP_VERSION."\n\n";

/*
 * Ein leerer Behälter genügt: Die eigenen Klassen fragen ihn nur nach
 * Diensten, die sie im Zweifel auch entbehren können.
 */
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $strInstall.'/public/index.php';

$container = new ContainerBuilder();
$container->setParameter('kernel.debug', false);
$container->setParameter('kernel.project_dir', $strInstall);
$container->setParameter('contao.web_dir', $strInstall.'/public');
$container->setParameter('contao.image.valid_extensions', array('jpg', 'jpeg', 'png', 'gif', 'webp'));
$container->compile();
System::setContainer($container);

echo "1. Klassen\n";

$arrClasses = array(
	'Schachbulle\ContaoPhotoalbumsBundle\ContaoPhotoalbumsBundle',
	'Schachbulle\ContaoPhotoalbumsBundle\ContaoManager\Plugin',
	'Schachbulle\ContaoPhotoalbumsBundle\DependencyInjection\ContaoPhotoalbumsExtension',
	'Schachbulle\ContaoPhotoalbumsBundle\Model\AlbumModel',
	'Schachbulle\ContaoPhotoalbumsBundle\Model\ArchiveModel',
	'Schachbulle\ContaoPhotoalbumsBundle\Album\ItemList',
	'Schachbulle\ContaoPhotoalbumsBundle\Album\Album',
	'Schachbulle\ContaoPhotoalbumsBundle\Album\Archive',
	'Schachbulle\ContaoPhotoalbumsBundle\Album\Image',
	'Schachbulle\ContaoPhotoalbumsBundle\Sorter\FileSorter',
	'Schachbulle\ContaoPhotoalbumsBundle\Sorter\ImageSorter',
	'Schachbulle\ContaoPhotoalbumsBundle\Sorter\AlbumSorter',
	'Schachbulle\ContaoPhotoalbumsBundle\Parser\ViewParser',
	'Schachbulle\ContaoPhotoalbumsBundle\Parser\AlbumViewParser',
	'Schachbulle\ContaoPhotoalbumsBundle\Parser\ImageViewParser',
	'Schachbulle\ContaoPhotoalbumsBundle\Helper\Runtime',
	'Schachbulle\ContaoPhotoalbumsBundle\Helper\Assets',
	'Schachbulle\ContaoPhotoalbumsBundle\Helper\Palette',
	'Schachbulle\ContaoPhotoalbumsBundle\Helper\Pagination',
	'Schachbulle\ContaoPhotoalbumsBundle\Helper\PreviewImage',
	'Schachbulle\ContaoPhotoalbumsBundle\Helper\TimeFilter',
	'Schachbulle\ContaoPhotoalbumsBundle\Helper\Thumbnail',
	'Schachbulle\ContaoPhotoalbumsBundle\Helper\EmptyTemplate',
	'Schachbulle\ContaoPhotoalbumsBundle\Helper\Video',
	'Schachbulle\ContaoPhotoalbumsBundle\Download\ZipStream',
	'Schachbulle\ContaoPhotoalbumsBundle\Download\AlbumArchive',
	'Schachbulle\ContaoPhotoalbumsBundle\Routing\AlbumUrlResolver',
	'Schachbulle\ContaoPhotoalbumsBundle\Helper\AlbumAlias',
	'Schachbulle\ContaoPhotoalbumsBundle\Migration\AlbumAliasMigration',
	'Schachbulle\ContaoPhotoalbumsBundle\EventListener\InsertTagsListener',
	// Scheitert als fataler Fehler, wenn eine Signatur nicht zur Elternklasse
	// dieser Contao-Fassung passt — der eigentliche Verträglichkeitstest
	'Schachbulle\ContaoPhotoalbumsBundle\Picker\PhotoalbumPickerProvider',
	'Schachbulle\ContaoPhotoalbumsBundle\Widget\ImageSortWizard',
	'Schachbulle\ContaoPhotoalbumsBundle\Widget\SortWizard',
	'Schachbulle\ContaoPhotoalbumsBundle\Modules\ModulePhotoalbums2',
	'Schachbulle\ContaoPhotoalbumsBundle\Modules\ModulePhotoalbums2List',
	'Schachbulle\ContaoPhotoalbumsBundle\Modules\ModulePhotoalbums2View',
	'Schachbulle\ContaoPhotoalbumsBundle\Elements\ContentPhotoalbums2',
	'Schachbulle\ContaoPhotoalbumsBundle\Feed\FeedGenerator',
	'Schachbulle\ContaoPhotoalbumsBundle\Migration\TranslationFieldsMigration',
	'Schachbulle\ContaoPhotoalbumsBundle\EventListener\DataContainer\AlbumListener',
	'Schachbulle\ContaoPhotoalbumsBundle\EventListener\DataContainer\ArchiveListener',
	'Schachbulle\ContaoPhotoalbumsBundle\EventListener\DataContainer\ModuleListener',
	'Schachbulle\ContaoPhotoalbumsBundle\EventListener\DataContainer\ContentListener',
	'Schachbulle\ContaoPhotoalbumsBundle\EventListener\DataContainer\TemplateListener',
	'Schachbulle\ContaoPhotoalbumsBundle\EventListener\DataContainer\TimeFilterListener',
	'Schachbulle\ContaoPhotoalbumsBundle\EventListener\DataContainer\FeedListener',
);

foreach ($arrClasses as $strClass)
{
	try
	{
		pruefe($strClass, class_exists($strClass));
	}
	catch (\Throwable $e)
	{
		pruefe($strClass, false, $e->getMessage());
	}
}

echo "\n2. Sprachdateien\n";

foreach (array('de', 'en') as $strLanguage)
{
	foreach (glob($strBundleDir.'/src/Resources/contao/languages/'.$strLanguage.'/*.php') as $strFile)
	{
		try
		{
			include $strFile;
			pruefe($strLanguage.'/'.basename($strFile), true);
		}
		catch (\Throwable $e)
		{
			pruefe($strLanguage.'/'.basename($strFile), false, $e->getMessage());
		}
	}
}

echo "\n3. Konfiguration\n";

try
{
	include $strBundleDir.'/src/Resources/contao/config/config.php';
	pruefe('config.php geladen', true);
}
catch (\Throwable $e)
{
	pruefe('config.php geladen', false, $e->getMessage());
}

pruefe('BE_MOD-Eintrag vorhanden', isset($GLOBALS['BE_MOD']['content']['photoalbums2']));
pruefe('Drei Frontend-Module', 3 === \count($GLOBALS['FE_MOD']['photoalbums2_legend'] ?? array()));
pruefe('Inhaltselement registriert', isset($GLOBALS['TL_CTE']['media']['photoalbums2']));

foreach (($GLOBALS['FE_MOD']['photoalbums2_legend'] ?? array()) as $strType => $strClass)
{
	pruefe('Modulklasse '.$strType, class_exists($strClass));
}

pruefe('Elementklasse', class_exists($GLOBALS['TL_CTE']['media']['photoalbums2'] ?? ''));
pruefe('Widget pa2ImageSortWizard', class_exists($GLOBALS['BE_FFL']['pa2ImageSortWizard'] ?? ''));
pruefe('Widget pa2SortWizard', class_exists($GLOBALS['BE_FFL']['pa2SortWizard'] ?? ''));

echo "\n4. Datenbereiche\n";

/*
 * Die Kerntabellen werden nur so weit vorbelegt, wie die eigenen Ergänzungen
 * es brauchen. Ein echtes loadDataContainer() wäre ohne Kernel nicht möglich.
 */
$GLOBALS['TL_DCA']['tl_module'] = array(
	'palettes' => array('__selector__' => array('type')),
	'fields'   => array('name' => array('eval' => array())),
);
$GLOBALS['TL_DCA']['tl_content'] = array(
	'palettes' => array('__selector__' => array('type')),
	'fields'   => array(),
);
$GLOBALS['TL_DCA']['tl_layout'] = array(
	'palettes' => array('default' => '{title_legend},name;{style_legend},framework,external,combineScripts'),
	'fields'   => array(),
);
$GLOBALS['TL_DCA']['tl_settings'] = array(
	'palettes' => array('default' => '{global_legend},dateFormat'),
	'fields'   => array(),
);
$GLOBALS['TL_DCA']['tl_user'] = array(
	'palettes' => array(
		'extend' => '{name_legend},username;{filemounts_legend},filemounts,fop;{account_legend},disable',
		'custom' => '{name_legend},username;{filemounts_legend},filemounts,fop;{account_legend},disable',
	),
	'fields' => array(),
);
$GLOBALS['TL_DCA']['tl_user_group'] = array(
	'palettes' => array('default' => '{name_legend},name;{filemounts_legend},filemounts,fop;{account_legend},disable'),
	'fields'   => array(),
);

foreach (glob($strBundleDir.'/src/Resources/contao/dca/*.php') as $strFile)
{
	try
	{
		include $strFile;
		pruefe(basename($strFile), true);
	}
	catch (\Throwable $e)
	{
		pruefe(basename($strFile), false, $e->getMessage());
	}
}

pruefe('Album-Tabelle definiert', isset($GLOBALS['TL_DCA']['tl_photoalbums2_album']['fields']['startdate']));
pruefe('startdate ist varchar(11)', str_starts_with((string) ($GLOBALS['TL_DCA']['tl_photoalbums2_album']['fields']['startdate']['sql'] ?? ''), 'varchar(11)'), (string) ($GLOBALS['TL_DCA']['tl_photoalbums2_album']['fields']['startdate']['sql'] ?? ''));
pruefe('Kein translation-fields-Rückruf mehr', !str_contains(serialize($GLOBALS['TL_DCA']['tl_photoalbums2_album']), 'TranslationFieldsHelper'));
pruefe('Palette photoalbums2 vorhanden', isset($GLOBALS['TL_DCA']['tl_module']['palettes']['photoalbums2']));
pruefe('skipPhotoalbums2 in tl_layout', str_contains((string) $GLOBALS['TL_DCA']['tl_layout']['palettes']['default'], 'skipPhotoalbums2'));
pruefe('photoalbums2s in tl_user (extend)', str_contains((string) $GLOBALS['TL_DCA']['tl_user']['palettes']['extend'], 'photoalbums2s'));
pruefe('photoalbums2s in tl_user_group', str_contains((string) $GLOBALS['TL_DCA']['tl_user_group']['palettes']['default'], 'photoalbums2s'));

echo "\n5. Rückrufe aus den Datenbereichen\n";

$arrCallbacks = array();

/**
 * Sammelt alle Rückrufe aus einer DCA-Teilstruktur ein.
 *
 * @param mixed                       $varNode Ein Ausschnitt der DCA
 * @param array<int, array<int, mixed>> $arrOut  Sammelbehälter
 */
function sammleRueckrufe($varNode, array &$arrOut): void
{
	if (!\is_array($varNode))
	{
		return;
	}

	if (2 === \count($varNode) && isset($varNode[0], $varNode[1]) && \is_string($varNode[0]) && \is_string($varNode[1]) && str_starts_with($varNode[0], 'Schachbulle\\'))
	{
		$arrOut[] = $varNode;

		return;
	}

	foreach ($varNode as $varChild)
	{
		sammleRueckrufe($varChild, $arrOut);
	}
}

foreach (array('tl_photoalbums2_album', 'tl_photoalbums2_archive', 'tl_module', 'tl_content') as $strTable)
{
	sammleRueckrufe($GLOBALS['TL_DCA'][$strTable] ?? array(), $arrCallbacks);
}

$arrSeen = array();

foreach ($arrCallbacks as $arrCallback)
{
	$strKey = $arrCallback[0].'::'.$arrCallback[1];

	if (isset($arrSeen[$strKey]))
	{
		continue;
	}

	$arrSeen[$strKey] = true;

	pruefe($strKey, class_exists($arrCallback[0]) && method_exists($arrCallback[0], $arrCallback[1]));
}

pruefe('Mindestens zehn Rückrufe gefunden', \count($arrSeen) >= 10, 'gefunden: '.\count($arrSeen));

echo "\n6. Zeitrechnung mit Daten vor 1970\n";

$intStart = mktime(0, 0, 0, 10, 17, 1968);
$intEnd = mktime(0, 0, 0, 11, 7, 1968);

pruefe('Startdatum negativ', \is_int($intStart) && $intStart < 0, (string) $intStart);
pruefe('Contao\Date formatiert 1968', '17.10.1968' === \Contao\Date::parse('d.m.Y', $intStart), \Contao\Date::parse('d.m.Y', $intStart));
pruefe('Enddatum nach Startdatum', $intEnd > $intStart);
pruefe('Zeitstempel passt in varchar(11)', \strlen((string) $intStart) <= 11, (string) \strlen((string) $intStart));

/*
 * Der eigentliche Fehler steckte in der Ansicht: Sie hat mit "> 0" geprüft.
 * Hier wird die geerbte Methode über Reflection direkt aufgerufen.
 */
$objTemplate = new \stdClass();
$objParser = (new \ReflectionClass(\Schachbulle\ContaoPhotoalbumsBundle\Parser\AlbumViewParser::class))->newInstanceWithoutConstructor();
$objMethod = new \ReflectionMethod(\Schachbulle\ContaoPhotoalbumsBundle\Parser\ViewParser::class, 'addDateToTemplate');
$objMethod->setAccessible(true);
$objMethod->invoke($objParser, $objTemplate, $intStart, $intEnd);

pruefe('Ansicht gibt den Zeitraum aus', '17.10.1968 - 07.11.1968' === ($objTemplate->date ?? ''), (string) ($objTemplate->date ?? '(leer)'));

$objTemplate2 = new \stdClass();
$objMethod->invoke($objParser, $objTemplate2, $intStart, 0);
pruefe('Ohne Enddatum nur das Startdatum', '17.10.1968' === ($objTemplate2->date ?? ''), (string) ($objTemplate2->date ?? '(leer)'));

echo "\n7. Sortierung und Zeitfilter\n";

$objSorter = new \Schachbulle\ContaoPhotoalbumsBundle\Sorter\ImageSorter('name_asc', array(), array());
pruefe('ImageSorter mit leerer Liste', array() === $objSorter->getSortedUuids());

$objAlbumSorter = new \Schachbulle\ContaoPhotoalbumsBundle\Sorter\AlbumSorter('custom', array(3, 1, 2), array(2, 1));
pruefe('AlbumSorter eigene Reihenfolge', array(2, 1, 3) === $objAlbumSorter->getSortedIds(), implode(',', $objAlbumSorter->getSortedIds()));

$objFilter = new \Schachbulle\ContaoPhotoalbumsBundle\Helper\TimeFilter(
	array('unit' => 'days', 'value' => 10),
	array('unit' => 'days', 'value' => 0)
);
pruefe('Zeitfilter: heute bleibt drin', !$objFilter->doFilter(time(), time()));
pruefe('Zeitfilter: 1968 fällt heraus', $objFilter->doFilter($intStart, $intEnd));

$objOhneFilter = new \Schachbulle\ContaoPhotoalbumsBundle\Helper\TimeFilter('', '');
pruefe('Ohne Filter fällt nichts heraus', !$objOhneFilter->doFilter($intStart, $intEnd));

echo "\n8. Erkennung der Verweisnummern in der Migration\n";

/*
 * extractReference() entscheidet, ob ein Feldwert ein Verweis auf
 * tl_translation_fields ist. Zu großzügig hieße: echte Texte werden
 * geleert. Zu streng hieße: eine Nummer bleibt im Frontend stehen — genau
 * das war bei einer im Editor gespeicherten Beschreibung der Fall
 * (`<p>2071</p>`). Die Fälle sind deshalb hier festgeschrieben.
 */
$objMigrationRefl = new \ReflectionClass(\Schachbulle\ContaoPhotoalbumsBundle\Migration\TranslationFieldsMigration::class);
$objMigration = $objMigrationRefl->newInstanceWithoutConstructor();
$objExtract = $objMigrationRefl->getMethod('extractReference');
$objExtract->setAccessible(true);

$arrCases = array(
	// Wert                             erwartete Nummer (null = kein Verweis)
	array('2071', 2071),
	array('<p>2071</p>', 2071),
	array("  <p>  2071  </p>\n", 2071),
	array('<p>&nbsp;2071</p>', 2071),
	array('<div><p>2071</p></div>', 2071),
	array('<p><strong>2071</strong></p>', 2071),
	array('', null),
	array('0', null),
	array('<p>0</p>', null),
	array('1968er Jahrgang', null),
	array('<p>Siehe 2071 Fotos</p>', null),
	array('2071 und 2072', null),
	array('20.71', null),
	array('Berlin, Hauptbahnhof', null),
	array('<p>Turnierseite: <a href="{{link_url::466}}">Männer</a></p>', null),
	array('Frank Hoppe', null),
);

foreach ($arrCases as $arrCase)
{
	$varResult = $objExtract->invoke($objMigration, $arrCase[0]);
	$strLabel = '' === $arrCase[0] ? '(leer)' : str_replace("\n", '\n', $arrCase[0]);

	pruefe(
		sprintf('%-52s -> %s', $strLabel, null === $arrCase[1] ? 'kein Verweis' : $arrCase[1]),
		$varResult === $arrCase[1],
		null === $varResult ? 'kein Verweis' : (string) $varResult
	);
}

echo "\n9. Videos\n";

/*
 * Was als Video gilt, entscheidet allein die Dateiendung — der Sortierer holt
 * die Dateien aus dem Dateisystem, ohne sie zu öffnen. Die Liste steht in
 * $GLOBALS['pa2']['videoExtensions'] und darf von einer Installation
 * überschrieben werden; die Klasse muss beides vertragen.
 */
$arrVideoCases = array(
	// Endung   ist Video   MIME-Typ
	array('mp4', true, 'video/mp4'),
	array('MP4', true, 'video/mp4'),
	array('m4v', true, 'video/mp4'),
	array('webm', true, 'video/webm'),
	array('ogv', true, 'video/ogg'),
	array('jpg', false, ''),
	array('png', false, ''),
	array('avif', false, ''),
	array('pdf', false, ''),
	array('mov', false, ''),
	array('', false, ''),
	array(null, false, ''),
);

foreach ($arrVideoCases as $arrCase)
{
	$strLabel = null === $arrCase[0] ? '(null)' : ('' === $arrCase[0] ? '(leer)' : $arrCase[0]);

	pruefe(
		sprintf('%-8s ist %-10s', $strLabel, $arrCase[1] ? 'Video' : 'kein Video'),
		Video::isVideoExtension($arrCase[0]) === $arrCase[1]
	);
	pruefe(
		sprintf('%-8s MIME %s', $strLabel, '' === $arrCase[2] ? '(keiner)' : $arrCase[2]),
		Video::getMimeType($arrCase[0]) === $arrCase[2],
		Video::getMimeType($arrCase[0])
	);
}

pruefe('Voreingestellte Endungen', array('mp4', 'm4v', 'webm', 'ogv') === Video::getExtensions(), implode(',', Video::getExtensions()));

// Eine eigene Liste muss durchschlagen, auch mit Leerzeichen und Großschreibung
$strMerker = $GLOBALS['pa2']['videoExtensions'];
$GLOBALS['pa2']['videoExtensions'] = 'MP4, MOV ,mkv';
pruefe('Eigene Liste wird genommen', Video::isVideoExtension('mov') && Video::isVideoExtension('mkv'));
pruefe('Nicht Gelistetes fällt heraus', !Video::isVideoExtension('webm'));
$GLOBALS['pa2']['videoExtensions'] = $strMerker;

pruefe('mediaExtensions enthält Fotos und Videos', false !== strpos($GLOBALS['pa2']['mediaExtensions'], 'jpg') && false !== strpos($GLOBALS['pa2']['mediaExtensions'], 'mp4'));
pruefe('imageExtensions bleibt ohne Videos', false === strpos($GLOBALS['pa2']['imageExtensions'], 'mp4'));

// Die Platzhalterkachel muss ausgeliefert werden können
pruefe('Platzhaltergrafik vorhanden', is_file($strBundleDir.'/src/Resources/public/images/video.svg'));
pruefe('Überlagerer-Skript vorhanden', is_file($strBundleDir.'/src/Resources/public/photoalbums-video.js'));
pruefe('Überlagerer-Stilvorlage vorhanden', is_file($strBundleDir.'/src/Resources/public/photoalbums-video.css'));
pruefe('PLACEHOLDER zeigt auf die Grafik', 'bundles/contaophotoalbums/images/video.svg' === Video::PLACEHOLDER, Video::PLACEHOLDER);

/*
 * addVideoAssets() darf nichts doppelt eintragen: Ein Album mit zwanzig Videos
 * ruft es zwanzigmal auf, im Kopf der Seite darf das Skript trotzdem nur
 * einmal stehen.
 */
$GLOBALS['TL_CSS'] = array();
$GLOBALS['TL_JAVASCRIPT'] = array();
\Schachbulle\ContaoPhotoalbumsBundle\Helper\Assets::addVideoAssets();
\Schachbulle\ContaoPhotoalbumsBundle\Helper\Assets::addVideoAssets();
pruefe('Stilvorlage genau einmal eingebunden', 1 === \count($GLOBALS['TL_CSS']), implode(',', $GLOBALS['TL_CSS']));
pruefe('Skript genau einmal eingebunden', 1 === \count($GLOBALS['TL_JAVASCRIPT']), implode(',', $GLOBALS['TL_JAVASCRIPT']));

// Ein Video darf niemals in die Lightbox-Gruppe des Themes geraten
foreach (array('pa2_image', 'pa2_image_fluid') as $strTemplate)
{
	$strMarkup = file_get_contents($strBundleDir.'/src/Resources/contao/templates/'.$strTemplate.'.html5');
	$arrLines = preg_split('/\r\n|\n/', $strMarkup);
	$blnMixed = false;

	foreach ($arrLines as $strLine)
	{
		if (false !== strpos($strLine, 'data-pa2-video=') && false !== strpos($strLine, 'data-lightbox'))
		{
			$blnMixed = true;
		}
	}

	pruefe($strTemplate.': Videoverweis ohne data-lightbox', !$blnMixed);
	pruefe($strTemplate.': Videozweig vorhanden', false !== strpos($strMarkup, 'data-pa2-video='));
}

echo "\n10. Download\n";

/*
 * Das ZIP-Format selbst prüft `tools/zipprobe.php` — dort wird jedes erzeugte
 * Archiv mit ZipArchive gegengelesen. Hier geht es nur um den Einbau: Stehen
 * die Felder in den richtigen Paletten, gibt es die Beschriftungen, und tragen
 * die Templates den Knopf?
 */
foreach (array('pa2AlbumsDownload', 'pa2ImagesDownload') as $strField)
{
	pruefe('tl_module: Feld '.$strField, isset($GLOBALS['TL_DCA']['tl_module']['fields'][$strField]));
}

pruefe('tl_content: Feld pa2ImagesDownload', isset($GLOBALS['TL_DCA']['tl_content']['fields']['pa2ImagesDownload']));

/*
 * Jede Palette muss genau den Schalter führen, dessen Ansicht sie überhaupt
 * erzeugt: Der Modus „Nur Album-Ansicht mit Lightbox“ hat keine Foto-Ansicht,
 * das Modul „Leser“ keine Übersicht. Ein Schalter in der falschen Palette
 * wäre ein Knopf, der nie erscheint.
 */
$arrPaletteChecks = array(
	'pa2_on_one_page' => array('pa2AlbumsDownload' => true, 'pa2ImagesDownload' => true),
	'pa2_only_album_view' => array('pa2AlbumsDownload' => true, 'pa2ImagesDownload' => false),
	'pa2_with_detail_page' => array('pa2AlbumsDownload' => true, 'pa2ImagesDownload' => true),
	'photoalbums2list' => array('pa2AlbumsDownload' => true, 'pa2ImagesDownload' => false),
	'photoalbums2view' => array('pa2AlbumsDownload' => false, 'pa2ImagesDownload' => true),
);

foreach ($arrPaletteChecks as $strPalette => $arrExpected)
{
	$strValue = (string) ($GLOBALS['TL_DCA']['tl_module']['palettes'][$strPalette] ?? '');

	foreach ($arrExpected as $strField => $blnExpected)
	{
		pruefe(
			sprintf('%-22s %s %s', $strPalette, $blnExpected ? 'führt   ' : 'ohne    ', $strField),
			(false !== strpos($strValue, ','.$strField)) === $blnExpected
		);
	}
}

pruefe(
	'tl_content-Palette führt pa2ImagesDownload',
	false !== strpos((string) ($GLOBALS['TL_DCA']['tl_content']['palettes']['photoalbums2'] ?? ''), ',pa2ImagesDownload')
);

// Beschriftungen in beiden Sprachen
foreach (array('de', 'en') as $strLanguage)
{
	$GLOBALS['TL_LANG'] = array();

	include $strBundleDir.'/src/Resources/contao/languages/'.$strLanguage.'/default.php';
	include $strBundleDir.'/src/Resources/contao/languages/'.$strLanguage.'/tl_module.php';
	include $strBundleDir.'/src/Resources/contao/languages/'.$strLanguage.'/tl_content.php';

	pruefe($strLanguage.': Knopfbeschriftung', '' !== (string) ($GLOBALS['TL_LANG']['PA2']['downloadAlbum'][0] ?? ''));
	pruefe($strLanguage.': Titel mit Platzhalter', false !== strpos((string) ($GLOBALS['TL_LANG']['PA2']['downloadAlbum'][1] ?? ''), '%s'));
	pruefe($strLanguage.': Quellzeile mit zwei Platzhaltern', 2 === substr_count((string) ($GLOBALS['TL_LANG']['PA2']['downloadInfo']['source'] ?? ''), '%s'));

	foreach (array('date', 'event', 'place', 'photographer', 'files', 'description') as $strKey)
	{
		pruefe($strLanguage.': Infodatei-Beschriftung '.$strKey, '' !== (string) ($GLOBALS['TL_LANG']['PA2']['downloadInfo'][$strKey] ?? ''));
	}

	foreach (array('tl_module' => 'pa2AlbumsDownload', 'tl_content' => 'pa2ImagesDownload') as $strTable => $strField)
	{
		pruefe($strLanguage.': '.$strTable.'.'.$strField, '' !== (string) ($GLOBALS['TL_LANG'][$strTable][$strField][0] ?? ''));
	}
}

// Die Templates tragen den Knopf, und zwar mit den Bremsen gegen Crawler
foreach (array('pa2_wrap', 'pa2_album', 'pa2_album_fluid') as $strTemplate)
{
	$strMarkup = file_get_contents($strBundleDir.'/src/Resources/contao/templates/'.$strTemplate.'.html5');

	pruefe($strTemplate.': Knopf vorhanden', false !== strpos($strMarkup, 'class="pa2-download"'));
	pruefe($strTemplate.': Verweis mit nofollow', false !== strpos($strMarkup, 'rel="nofollow"'));
	pruefe($strTemplate.': vom Indexer ausgenommen', false !== strpos($strMarkup, 'indexer::stop'));
}

/*
 * Ohne gesetzten Schalter darf auch die Adresse mit `pa2_download` nichts
 * liefern — sonst wäre der abgeschaltete Knopf bloß unsichtbar. Die
 * Basisfassung des Parsers verneint deshalb grundsätzlich.
 */
$objStub = new class() extends \Schachbulle\ContaoPhotoalbumsBundle\Parser\ViewParser
{
	/**
	 * Umgeht den Konstruktor der Elternklasse, der ein Template verlangt.
	 */
	public function __construct()
	{
	}

	/**
	 * Pflichtmethode der Elternklasse; hier ohne Aufgabe.
	 *
	 * @return void
	 */
	protected function compile(): void
	{
	}

	/**
	 * Macht die geschützte Antwort für die Prüfung zugänglich.
	 *
	 * @return bool Was die Basisfassung sagt
	 */
	public function askDownloadEnabled(): bool
	{
		return $this->isDownloadEnabled();
	}
};

pruefe('ViewParser verneint den Download grundsätzlich', false === $objStub->askDownloadEnabled());

foreach (array('AlbumViewParser', 'ImageViewParser') as $strParser)
{
	$objRefl = new \ReflectionClass('Schachbulle\ContaoPhotoalbumsBundle\Parser\\'.$strParser);

	pruefe(
		$strParser.' beantwortet isDownloadEnabled selbst',
		$objRefl->getName() === $objRefl->getMethod('isDownloadEnabled')->getDeclaringClass()->getName()
	);
}

// Das Stylesheet hängt ausschließlich an der bundleeigenen Klasse
$strCss = file_get_contents($strBundleDir.'/src/Resources/public/photoalbums.css');

// Kommentare heraus, sonst zählen sie beim Zerlegen zum Selektor
$strCss = (string) preg_replace('#/\*.*?\*/#s', '', $strCss);

$arrDownloadRules = array();

foreach (explode('}', $strCss) as $strBlock)
{
	$intBrace = strpos($strBlock, '{');

	if (false === $intBrace || false === strpos($strBlock, 'pa2-download'))
	{
		continue;
	}

	$arrDownloadRules[] = trim(substr($strBlock, 0, $intBrace));
}

pruefe('Drei Regeln für den Knopf', 3 === \count($arrDownloadRules), implode(' | ', $arrDownloadRules));

$blnScoped = true;

foreach ($arrDownloadRules as $strSelector)
{
	foreach (explode(',', $strSelector) as $strSingle)
	{
		if (0 !== strpos(trim($strSingle), '.pa2-download'))
		{
			$blnScoped = false;
		}
	}
}

pruefe('Jede Regel beginnt mit .pa2-download', $blnScoped, implode(' | ', $arrDownloadRules));

echo "\n11. Rangfolge bei der Suche nach der Seite eines Albums\n";

/*
 * Welche Seite ein Verweis auf ein Album ansteuert, entscheidet die Wertung im
 * AlbumUrlResolver. Die Regeln sind hier einzeln festgeschrieben: Jede
 * spätere Änderung an der Wertung, die eine davon kippt, fällt sofort auf.
 */
$fnPick = static function (array $arrCandidates): int
{
	$arrSorted = Resolver::sortCandidates($arrCandidates);

	return (int) $arrSorted[0]['pageId'];
};

$fnCand = static function (int $intPage, string $strSource, bool $blnMatch, bool $blnSameRoot = false): array
{
	return array('pageId' => $intPage, 'score' => Resolver::score($strSource, $blnMatch), 'sameRoot' => $blnSameRoot);
};

$arrRankCases = array(
	'Archiv-Einstellung schlägt alles' => array(
		array($fnCand(10, Resolver::SOURCE_DETAIL_PAGE, true), $fnCand(20, Resolver::SOURCE_ARCHIVE, true)), 20,
	),
	'Detailseite vor Leser-Modul' => array(
		array($fnCand(10, Resolver::SOURCE_READER, true), $fnCand(20, Resolver::SOURCE_DETAIL_PAGE, true)), 20,
	),
	'Leser-Modul vor „auf einer Seite“' => array(
		array($fnCand(10, Resolver::SOURCE_ONE_PAGE, true), $fnCand(20, Resolver::SOURCE_READER, true)), 20,
	),
	'„Auf einer Seite“ vor Inhaltselement' => array(
		array($fnCand(10, Resolver::SOURCE_CONTENT_ELEMENT, true), $fnCand(20, Resolver::SOURCE_ONE_PAGE, true)), 20,
	),
	'Inhaltselement vor „nur Album-Ansicht“' => array(
		array($fnCand(10, Resolver::SOURCE_ALBUM_VIEW, true), $fnCand(20, Resolver::SOURCE_CONTENT_ELEMENT, true)), 20,
	),
	'Passendes Archiv schlägt bessere Stufe' => array(
		array($fnCand(10, Resolver::SOURCE_DETAIL_PAGE, false), $fnCand(20, Resolver::SOURCE_ALBUM_VIEW, true)), 20,
	),
	'Unpassendes nur als Rückfall' => array(
		array($fnCand(10, Resolver::SOURCE_READER, false)), 10,
	),
	'Gleichstand: eigener Seitenbaum gewinnt' => array(
		array($fnCand(10, Resolver::SOURCE_READER, true, false), $fnCand(20, Resolver::SOURCE_READER, true, true)), 20,
	),
	'Seitenbaum sticht die Stufe nicht' => array(
		array($fnCand(10, Resolver::SOURCE_DETAIL_PAGE, true, false), $fnCand(20, Resolver::SOURCE_READER, true, true)), 10,
	),
	'Voller Gleichstand: kleinere Seitennummer' => array(
		array($fnCand(30, Resolver::SOURCE_READER, true), $fnCand(20, Resolver::SOURCE_READER, true)), 20,
	),
);

foreach ($arrRankCases as $strLabel => list($arrCandidates, $intExpected))
{
	$intActual = $fnPick($arrCandidates);
	pruefe($strLabel, $intExpected === $intActual, 'gewählt: Seite '.$intActual);
}

echo "\n12. Album-Alias ohne Umlaute\n";

/*
 * Die ersten Fälle sind echte Titel aus dem Bestand samt dem Alias, den
 * photoalbums2 unter Contao 3 dafür gebildet hat — die neue Regel muss ihn
 * genau treffen. Danach die vier Umlaut-Aliase, die im Abzug vom 03.09.2026
 * standen, und Zeichen aus anderen Sprachen.
 */
$arrAliasCases = array(
	'Länderkampf Österreich - Bayern 2005' => 'laenderkampf-oesterreich-bayern-2005',
	'Frauen-Großmeisterturnier Erfurt 2010' => 'frauen-grossmeisterturnier-erfurt-2010',
	'33. Deutsche Lösemeisterschaft 2009' => 'id-33-deutsche-loesemeisterschaft-2009',
	'Verdienstmedaille für Roland Töpfer 2009' => 'verdienstmedaille-fuer-roland-toepfer-2009',
	'tag-0-eröffnungsfeier' => 'tag-0-eroeffnungsfeier',
	'dsam-düsseldorf-2023' => 'dsam-duesseldorf-2023',
	'frauenbundesliga-bad-königshofen-2023' => 'frauenbundesliga-bad-koenigshofen-2023',
	'außerordentlicher-bundeskongress-2023' => 'ausserordentlicher-bundeskongress-2023',
	'ÄÖÜ äöü ß' => 'aeoeue-aeoeue-ss',
	'Café Crème à Paris' => 'cafe-creme-a-paris',
	'Šahovski klub Čačak' => 'sahovski-klub-cacak',
	'2005' => 'id-2005',
	'„“ – …' => '',
	'olympiade-1968' => 'olympiade-1968',
);

foreach ($arrAliasCases as $strIn => $strExpected)
{
	// PHP macht aus dem Schlüssel '2005' eine Ganzzahl
	$strIn = (string) $strIn;
	$strOut =\Schachbulle\ContaoPhotoalbumsBundle\Helper\AlbumAlias::generate($strIn);
	pruefe(sprintf('%-40s → %s', $strIn, '' === $strExpected ? '(leer)' : $strExpected), $strExpected === $strOut, $strOut);
}

pruefe('Umlaut-Alias wird umgeschrieben', \Schachbulle\ContaoPhotoalbumsBundle\Helper\AlbumAlias::needsRewrite('dsam-düsseldorf-2023'));

/*
 * Ein reiner ASCII-Alias bleibt stehen, auch wenn die Regel ihn heute anders
 * bilden würde: `muelheimruhr` statt `muelheim-ruhr`. Jede Änderung bräche
 * Verweise von außen.
 */
pruefe('ASCII-Alias bleibt, auch wenn heute anders gebildet', !\Schachbulle\ContaoPhotoalbumsBundle\Helper\AlbumAlias::needsRewrite('bundesliga-in-muelheimruhr-2011'));

echo "\n13. Meta-Angaben: Partial, Templates, Sprachen, CSS\n";

$strTplDir = $strBundleDir.'/src/Resources/contao/templates/';
$strMeta = (string) @file_get_contents($strTplDir.'pa2_meta.html5');

pruefe('Partial pa2_meta vorhanden', '' !== $strMeta);

foreach (array('pa2-info', 'pa2-meta', 'pa2-meta__item', 'pa2-meta__label', 'pa2-meta__value', 'pa2-description', 'pa2-description__label', 'pa2-description__text') as $strClass)
{
	pruefe('pa2_meta trägt '.$strClass, false !== strpos($strMeta, $strClass));
}

// Rückwärtsverträglichkeit: alte Klassen bleiben an den passenden Elementen
pruefe('pa2_meta behält Klasse info', false !== strpos($strMeta, 'class="info pa2-info'));
pruefe('pa2_meta behält Klasse description', false !== strpos($strMeta, 'pa2-description description'));
pruefe('pa2_meta behält den Feldschlüssel als Klasse', false !== strpos($strMeta, "<?= \$item['key'] ?>"));

foreach (array('pa2_wrap', 'pa2_album', 'pa2_album_fluid') as $strTemplate)
{
	$strTpl = (string) file_get_contents($strTplDir.$strTemplate.'.html5');
	pruefe($strTemplate.' gibt metaHtml aus', false !== strpos($strTpl, '$this->metaHtml'));
	pruefe($strTemplate.' ohne eigene metaFields-Schleife', false === strpos($strTpl, 'foreach ($this->metaFields'));
}

foreach (array('de', 'en') as $strLanguage)
{
	$GLOBALS['TL_LANG'] = array();
	include $strBundleDir.'/src/Resources/contao/languages/'.$strLanguage.'/default.php';

	foreach ($GLOBALS['pa2']['metaFields'] as $strField)
	{
		$strLabel = (string) ($GLOBALS['TL_LANG']['PA2']['metaLabel'][$strField] ?? '');
		pruefe($strLanguage.': Bezeichnung '.$strField.' ohne Doppelpunkt', '' !== $strLabel && false === strpos($strLabel, ':'), $strLabel);
	}

	pruefe($strLanguage.': Einheit der Anzahl in Ein- und Mehrzahl', 2 === \count((array) ($GLOBALS['TL_LANG']['PA2']['metaCountUnit'] ?? array())));
}

/*
 * Spezifität des Standard-CSS. Variablen stehen in :where() (null); jede
 * andere Regel hat genau eine Klasse außerhalb von :where(). Weniger verlöre
 * gegen Contaos reset.css (`div { padding: 0 }`), mehr gewönne gegen
 * einfache Theme-Regeln.
 */
$strMetaCss = (string) @file_get_contents($strBundleDir.'/src/Resources/public/photoalbums-meta.css');
pruefe('photoalbums-meta.css vorhanden', '' !== $strMetaCss);
$strCssBody = (string) preg_replace('#/\*.*?\*/#s', '', $strMetaCss);

// Am Regelwerk ohne Kommentare: Die Erklärung im Kopf nennt beide Begriffe
pruefe('photoalbums-meta.css ohne !important', false === stripos($strCssBody, '!important'));
pruefe('photoalbums-meta.css ohne Media Queries', false === stripos($strCssBody, '@media'));
$arrWrongSpecificity = array();
$intRules = 0;

foreach (explode('}', $strCssBody) as $strBlock)
{
	$intBrace = strpos($strBlock, '{');

	if (false === $intBrace)
	{
		continue;
	}

	$strSelector = trim(substr($strBlock, 0, $intBrace));
	$strBody = substr($strBlock, $intBrace + 1);

	foreach (array_map('trim', explode(',', $strSelector)) as $strSingle)
	{
		++$intRules;
		$strOutside = (string) preg_replace('/:where\((?:[^()]|\([^()]*\))*\)/', '', $strSingle);
		$intClasses = preg_match_all('/\.[A-Za-z_-][\w-]*/', $strOutside);
		$blnOnlyVariables = (bool) preg_match('/^\s*(--[\w-]+\s*:[^;]*;\s*)+$/', $strBody);
		$intExpected = $blnOnlyVariables ? 0 : 1;

		if ($intClasses !== $intExpected || preg_match('/#|\[/', $strOutside))
		{
			$arrWrongSpecificity[] = $strSingle;
		}
	}
}

pruefe('Spezifität: Variablen 0, alle anderen Regeln genau eine Klasse ('.$intRules.' Selektoren)', empty($arrWrongSpecificity), implode(' | ', $arrWrongSpecificity));

foreach (array('--pa2-info-bg', '--pa2-info-border', '--pa2-info-accent', '--pa2-info-radius', '--pa2-info-padding', '--pa2-chip-bg', '--pa2-chip-border', '--pa2-chip-color', '--pa2-gap', '--pa2-label-display') as $strVar)
{
	pruefe('Variable '.$strVar.' definiert', (bool) preg_match('/'.preg_quote($strVar, '/').'\s*:/', $strMetaCss));
}

pruefe('Assets bindet photoalbums-meta.css ein', false !== strpos((string) file_get_contents($strBundleDir.'/src/Helper/Assets.php'), "'photoalbums-meta.css'"));

echo "\n14. Dienstdefinitionen\n";

try
{
	$objDiContainer = new ContainerBuilder();
	$objDiContainer->setParameter('kernel.debug', false);
	$objDiContainer->setParameter('kernel.project_dir', $strInstall);

	// Abhängigkeiten, die der Kernel sonst mitbringt
	$objDiContainer->register('contao.framework', \Contao\CoreBundle\Framework\ContaoFramework::class)->setSynthetic(true);
	$objDiContainer->register('database_connection', \Doctrine\DBAL\Connection::class)->setSynthetic(true);
	$objDiContainer->setAlias(\Contao\CoreBundle\Framework\ContaoFramework::class, 'contao.framework');
	$objDiContainer->setAlias(\Doctrine\DBAL\Connection::class, 'database_connection');

	// Für den Link-Picker; die Dienst-IDs sind in beiden Fassungen dieselben
	foreach (array('knp_menu.factory', 'router', 'translator', 'security.authorization_checker') as $strService)
	{
		$objDiContainer->register($strService, \stdClass::class)->setSynthetic(true);
	}

	$objExtension = new \Schachbulle\ContaoPhotoalbumsBundle\DependencyInjection\ContaoPhotoalbumsExtension();
	$objExtension->load(array(), $objDiContainer);

	pruefe('services.yml geladen', true);
	pruefe('Cron-Auftrag registriert', $objDiContainer->hasDefinition(\Schachbulle\ContaoPhotoalbumsBundle\Feed\FeedGenerator::class));
	pruefe('Migration registriert', $objDiContainer->hasDefinition(\Schachbulle\ContaoPhotoalbumsBundle\Migration\TranslationFieldsMigration::class));
	pruefe('Alias-Migration registriert', $objDiContainer->hasDefinition(\Schachbulle\ContaoPhotoalbumsBundle\Migration\AlbumAliasMigration::class));

	$strPicker = \Schachbulle\ContaoPhotoalbumsBundle\Picker\PhotoalbumPickerProvider::class;
	$arrPickerTags = $objDiContainer->hasDefinition($strPicker) ? $objDiContainer->getDefinition($strPicker)->getTag('contao.picker_provider') : array();

	/*
	 * Genau ein Tag, mit Priorität: Beide Fassungen tagen Picker-Provider bei
	 * autoconfigure von selbst. Stünde es hier ein zweites Mal, erschiene der
	 * Reiter doppelt im Picker.
	 */
	pruefe('Picker-Provider genau einmal getaggt', 1 === \count($arrPickerTags), \count($arrPickerTags).' Tags');
	pruefe('Picker-Provider nicht autokonfiguriert', $objDiContainer->hasDefinition($strPicker) && !$objDiContainer->getDefinition($strPicker)->isAutoconfigured());
	pruefe('Picker hinter FAQ, vor Artikeln (Priorität 32)', 32 === (int) ($arrPickerTags[0]['priority'] ?? 0));

	$arrHookTags = $objDiContainer->hasDefinition(\Schachbulle\ContaoPhotoalbumsBundle\EventListener\InsertTagsListener::class)
		? $objDiContainer->getDefinition(\Schachbulle\ContaoPhotoalbumsBundle\EventListener\InsertTagsListener::class)->getTag('contao.hook')
		: array();

	pruefe('Insert-Tags am Hook replaceInsertTags', 'replaceInsertTags' === ($arrHookTags[0]['hook'] ?? ''));

	$objDiContainer->compile();
	pruefe('Behälter übersetzt', true);
}
catch (\Throwable $e)
{
	pruefe('Dienstdefinitionen', false, $e->getMessage());
}

pruefe('Migration ist eine Contao-Migration', is_subclass_of(\Schachbulle\ContaoPhotoalbumsBundle\Migration\TranslationFieldsMigration::class, \Contao\CoreBundle\Migration\MigrationInterface::class));
pruefe('AsCronJob am FeedGenerator', array() !== (new \ReflectionClass(\Schachbulle\ContaoPhotoalbumsBundle\Feed\FeedGenerator::class))->getAttributes(\Contao\CoreBundle\DependencyInjection\Attribute\AsCronJob::class));

echo "\n";
echo $intErrors > 0
	? "ERGEBNIS: $intErrors von $intChecks Prüfungen fehlgeschlagen.\n"
	: "ERGEBNIS: alle $intChecks Prüfungen bestanden.\n";

exit($intErrors > 0 ? 1 : 0);
