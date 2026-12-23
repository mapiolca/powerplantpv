<?php
/* Copyright (C) 2026 Pierre Ardoin <developpeur@lesmetiersdubatiment.fr>
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * Test native ticket labels without a database connection or mail transport.
 * Run with php test/translations.php /path/to/dolibarr/htdocs
 */
if (PHP_SAPI !== 'cli') {
	exit(1);
}
$root = realpath($argv[1] ?? dirname(__DIR__, 2).'/dolibarr/htdocs');
if ($root === false || !is_file($root.'/core/lib/functions.lib.php')) {
	throw new RuntimeException('Pass the Dolibarr htdocs directory as the first argument.');
}
define('DOL_DOCUMENT_ROOT', $root);
define('DOL_URL_ROOT', '');
define('MAIN_DB_PREFIX', 'pvtest_');
if (is_file(DOL_DOCUMENT_ROOT.'/version.inc.php')) {
	require_once DOL_DOCUMENT_ROOT.'/version.inc.php';
} else {
	$source = file_get_contents(DOL_DOCUMENT_ROOT.'/filefunc.inc.php');
	if (!is_string($source) || !preg_match('/define\([\'"]DOL_VERSION[\'"],\s*[\'"]([^\'"]+)/', $source, $matches)) {
		throw new RuntimeException('Cannot identify the Dolibarr version.');
	}
	define('DOL_VERSION', $matches[1]);
}
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions.lib.php';
foreach (array('html', 'images') as $library) {
	if (is_file(DOL_DOCUMENT_ROOT.'/core/lib/'.$library.'.lib.php')) {
		require_once DOL_DOCUMENT_ROOT.'/core/lib/'.$library.'.lib.php';
	}
}
require_once DOL_DOCUMENT_ROOT.'/core/db/Database.interface.php';
require_once DOL_DOCUMENT_ROOT.'/core/db/DoliDB.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/db/mysqli.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/conf.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/translate.class.php';
require_once DOL_DOCUMENT_ROOT.'/user/class/user.class.php';
require_once DOL_DOCUMENT_ROOT.'/ticket/class/ticket.class.php';

require_once __DIR__.'/../core/triggers/interface_40_modPowerPlantPV_PowerPlantPVTicketLabels.class.php';
require_once __DIR__.'/../core/modules/modPowerPlantPV.class.php';

$conf = new Conf();
$conf->entity = 1;
$conf->global = new stdClass();
$conf->file = (object) array('dol_document_root' => array('main' => DOL_DOCUMENT_ROOT, 'module' => dirname(__DIR__, 2)));
$conf->modules['powerplantpv'] = 1;
$conf->modules['ticket'] = 1;
$db = (new ReflectionClass(DoliDBMysqli::class))->newInstanceWithoutConstructor();
$user = new User($db);
$key = 'options_powerplantpv_powerplant';

// Check source files directly so language fallback cannot hide a missing key.
$formats = array();
foreach (array('fr_FR', 'en_US', 'de_DE', 'es_ES', 'it_IT') as $locale) {
	$entries = file(__DIR__.'/../langs/'.$locale.'/powerplantpv.lang', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
	if ($entries === false) {
		throw new RuntimeException("Missing language file for $locale");
	}
	$formats[$locale] = array();
	foreach ($entries as $line) {
		if (!preg_match('/^([a-zA-Z0-9_]+)\s*=\s*(.*)$/', $line, $entry)) {
			continue;
		}
		$name = $entry[1];
		if (isset($formats[$locale][$name]) || trim($entry[2]) === '') {
			throw new RuntimeException("Duplicate or empty key $name in $locale");
		}
		preg_match_all('/%(?:[0-9]+\$)?[sd]/', $entry[2], $placeholders);
		$formats[$locale][$name] = $placeholders[0];
	}
	ksort($formats[$locale]);
	if (!isset($formats[$locale][$key])) {
		throw new RuntimeException("Missing ticket field in $locale");
	}
	$langs = new Translate('', $conf);
	$langs->defaultlang = $locale;
	$langs->load('main', 0, 0, '', 1);
	$descriptor = new modPowerPlantPV($db);
	$help = $descriptor->dictionaries['tabhelp'] ?? array();
	if (count($help) !== count($descriptor->dictionaries['tabname'])) {
		throw new RuntimeException("Incomplete dictionary help in $locale");
	}
	foreach ($help as $row) {
		if (empty($row['code']) || $row['code'] === 'PowerPlantPVConnectionCodeHelp'
			|| $row['code'] !== $langs->trans('PowerPlantPVConnectionCodeHelp')) {
			throw new RuntimeException("Untranslated dictionary help in $locale");
		}
	}
	if ($langs->trans($key) === $key || $langs->trans($key) !== $langs->trans('PowerPlant')) {
		throw new RuntimeException("Untranslated or inconsistent ticket field in $locale");
	}
}

if ($formats['fr_FR'] !== $formats['en_US']) {
	throw new RuntimeException('French and English keys or placeholders differ.');
}

// Raw dictionary labels on creation and expected text in the assignee's email.
$severities = array(
	'LOW' => array('raw' => 'Low', 'fr_FR' => 'Faible', 'en_US' => 'Low'),
	'NORMAL' => array('raw' => 'Normal', 'fr_FR' => 'Normal', 'en_US' => 'Normal'),
	'HIGH' => array('raw' => 'High', 'fr_FR' => 'Élevé', 'en_US' => 'High'),
	'BLOCKING' => array('raw' => 'Critical / blocking', 'fr_FR' => 'Critique, bloquant', 'en_US' => 'Critical, Blocking'),
	'CUSTOM_PV' => array('raw' => 'Support PV', 'fr_FR' => 'Support PV', 'en_US' => 'Support PV'),
);

$checkLabels = static function (Ticket $ticket, Translate $langs, string $code, string $expected): void {
	$severity = html_entity_decode($ticket->severity_label, ENT_QUOTES, 'UTF-8');
	if ($ticket->severity_code !== $code || $severity !== $expected
		|| $ticket->type_label !== $langs->trans('TicketTypeShortOTHER')
		|| $ticket->category_label !== 'Support PV') {
		throw new RuntimeException("Invalid ticket labels for $code in $langs->defaultlang (severity $severity)");
	}
};

$trigger = new InterfacePowerPlantPVTicketLabels($db);
foreach (array('fr_FR', 'en_US') as $locale) {
	foreach (array('TICKET_CREATE', 'TICKET_ASSIGNED') as $action) {
		foreach (array(null, '', '  ', 0, '0', -1, '-1', 42, '42') as $value) {
			$langs = new Translate('', $conf);
			$langs->defaultlang = $locale;
			$langs->load('main', 0, 0, '', 1);
			$template = new Ticket($db);
			$template->array_options = array($key => $value, 'options_other' => '0');
			$template->type_code = 'OTHER';
			$template->type_label = 'Other';
			$template->category_code = 'CUSTOM';
			$template->category_label = 'Support PV';
			$expected = $template->array_options;
			if ($value !== 42 && $value !== '42') {
				unset($expected[$key]);
			}
			foreach ($severities as $code => $labels) {
				$ticket = clone $template;
				$ticket->severity_code = $code;
				// Exercise missing labels too, especially NORMAL which reads the same in both languages.
				$ticket->severity_label = ($value === 42 && $code !== 'CUSTOM_PV') ? '' : $labels['raw'];
				$result = $trigger->runTrigger($action, $ticket, $user, $langs, $conf);
				$checkLabels($ticket, $langs, $code, $labels[$locale]);
				if ($result !== 0 || $ticket->array_options !== $expected || $langs->trans($key) === $key) {
					throw new RuntimeException("Invalid ticket labels or values for $action in $locale");
				}
			}
		}
	}
}

$ticket = new Ticket($db);
$ticket->severity_code = 'BLOCKING';
$ticket->severity_label = 'Original';
foreach (array('TICKET_MODIFY', 'TICKET_ASSIGNED', 'TICKET_CREATE') as $action) {
	$ticket->array_options = $action === 'TICKET_ASSIGNED' ? array() : array($key => null);
	$conf->modules['powerplantpv'] = $action === 'TICKET_CREATE' ? 0 : 1;
	$original = clone $ticket;
	$trigger->runTrigger($action, $ticket, $user, $langs, $conf);
	if ($ticket != $original) {
		throw new RuntimeException("Unrelated ticket changed for $action");
	}
}

echo "OK ticket translations ".DOL_VERSION."\n";
