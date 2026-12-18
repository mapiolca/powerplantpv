<?php
/* Copyright (C) 2026 Pierre Ardoin <developpeur@lesmetiersdubatiment.fr>
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * Run with: php test/buyback_tariff.php /path/to/dolibarr/htdocs
 * Uses native core classes/helpers for field rendering, without main.inc.php,
 * a database connection, PDF file generation or changes to an installed instance.
 */
if (PHP_SAPI !== 'cli') {
	exit(1);
}
$coreRoot = $argv[1] ?? dirname(__DIR__, 2).'/dolibarr/htdocs';
if (!is_file($coreRoot.'/core/lib/functions.lib.php')) {
	fwrite(STDERR, "Pass the Dolibarr htdocs directory as the first argument.\n");
	exit(1);
}
define('DOL_DOCUMENT_ROOT', $coreRoot);
define('DOL_URL_ROOT', '');
define('MAIN_DB_PREFIX', 'unit_test_');
if (is_file(DOL_DOCUMENT_ROOT.'/version.inc.php')) {
	require_once DOL_DOCUMENT_ROOT.'/version.inc.php';
} else {
	// Older core versions define their version in filefunc.inc.php; do not bootstrap an instance.
	$versionSource = file_get_contents(DOL_DOCUMENT_ROOT.'/filefunc.inc.php');
	if (!is_string($versionSource) || !preg_match('/define\([\'"]DOL_VERSION[\'"],\s*[\'"]([^\'"]+)/', $versionSource, $versionMatch)) {
		throw new RuntimeException('Cannot identify the Dolibarr core version.');
	}
	define('DOL_VERSION', $versionMatch[1]);
}
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions.lib.php';
if (is_file(DOL_DOCUMENT_ROOT.'/core/lib/html.lib.php')) {
	require_once DOL_DOCUMENT_ROOT.'/core/lib/html.lib.php';
}
require_once DOL_DOCUMENT_ROOT.'/core/class/translate.class.php';

$conf = (object) array(
	'entity' => 1,
	'global' => (object) array(
		'MAIN_MAX_DECIMALS_UNIT' => 2,
		'MAIN_MAX_DECIMALS_TOT' => 2,
		'MAIN_MAX_DECIMALS_SHOWN' => 2,
	),
	'file' => (object) array('dol_document_root' => array('main' => DOL_DOCUMENT_ROOT, 'module' => dirname(__DIR__, 2))),
);
$langs = new Translate('', $conf);
$langs->defaultlang = 'en_US';
$langs->tab_translate = array('SeparatorDecimal' => '.', 'SeparatorThousand' => 'None');
$langs->cache_currencies['EUR'] = array('unicode' => array(8364));
require_once __DIR__.'/../class/powerplant.class.php';
require_once __DIR__.'/../lib/powerplantpv_powerplant.lib.php';

$conf->currency = 'EUR';
$form = new stdClass();
$plant = (new ReflectionClass(PowerPlant::class))->newInstanceWithoutConstructor();
$key = 'buyback_tariff';
$def = $plant->fields[$key];
foreach (array('fr_FR' => ',', 'en_US' => '.') as $locale => $separator) {
	$langs->defaultlang = $locale;
	$langs->tab_translate['SeparatorDecimal'] = $separator;
	foreach (array(array('0.12345678', '0.1235'), array('0.1234', '0.1234'), array('0.1', '0.1000'), array('0', '0.0000'), array(null, '')) as [$value, $expected]) {
		$output = powerplantRenderPowerPlantOutputField($plant, $def, $key, $value);
		$input = powerplantRenderPowerPlantInputField($plant, $def, $key, $value);
		$display = str_replace('.', $separator, $expected);
		if ($display === '' ? $output !== '' : !str_contains($output, $display)) {
			throw new RuntimeException("Unexpected display for $locale ($value): $output");
		}
		if (!preg_match('/value="([^"]*)"/', $input, $matches) || (string) price2num($matches[1]) !== (string) $value) {
			throw new RuntimeException("Lost precision for $locale ($value): $input");
		}
		if ($plant->fields[$key] !== $def) {
			throw new RuntimeException('Field definition changed');
		}
	}
}
echo 'Buyback tariff OK '.DOL_VERSION.PHP_EOL;
