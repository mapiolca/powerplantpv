<?php
/* Copyright (C) 2026 Pierre Ardoin <developpeur@lesmetiersdubatiment.fr>
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * Run with: php test/attestation_power_units.php /path/to/dolibarr/htdocs
 * Uses native core classes/helpers with an in-memory SQL fixture, without main.inc.php,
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
require_once DOL_DOCUMENT_ROOT.'/core/class/translate.class.php';

$conf = (object) array(
	'entity' => 1,
	'global' => (object) array(
		'MAIN_MAX_DECIMALS_UNIT' => 8,
		'MAIN_MAX_DECIMALS_TOT' => 8,
		'MAIN_MAX_DECIMALS_SHOWN' => 8,
	),
	'file' => (object) array('dol_document_root' => array('main' => DOL_DOCUMENT_ROOT, 'module' => dirname(__DIR__, 2))),
);
$langs = new Translate('', $conf);
$langs->defaultlang = 'en_US';
$langs->tab_translate = array('SeparatorDecimal' => '.', 'SeparatorThousand' => 'None');

/** SQL fixture: only explicitly supported queries can run; no real database is opened. */
final class AttestationPowerUnitsDatabase
{
	/** @var array<int,object> */
	public array $products = array();
	/** @var list<object> */
	public array $compositionRows = array();
	/** @var list<object>|false */
	public $strings = array();
	public bool $failProductQuery = false;
	public ?float $savedInstalledPower = null;

	public function prefix(): string { return MAIN_DB_PREFIX; }
	public function sanitize(string $value): string { return $value; }
	public function escape(string $value): string { return addslashes($value); }
	public function plimit(int $limit): string { return ' LIMIT '.$limit; }

	/** @return ArrayIterator<int,object>|false */
	public function query(string $sql)
	{
		if (strpos($sql, 'SELECT s.fk_inverter,') === 0) {
			foreach (array('s.fk_powerplant = 42', 's.entity = 1', 's.is_connected = 1', 'panel.pmax', 's.module_power') as $filter) {
				if (!str_contains($sql, $filter)) {
					throw new RuntimeException('Missing string scope or power: '.$filter);
				}
			}
			return $this->strings === false ? false : new ArrayIterator($this->strings);
		}
		if (strpos($sql, 'SHOW COLUMNS') === 0) {
			return new ArrayIterator(array());
		}
		if (strpos($sql, 'SELECT value FROM '.MAIN_DB_PREFIX.'const') === 0) {
			// Explicitly configured: no category is exempt from serial-number controls.
			$value = strpos($sql, '_CONFIGURED') !== false ? '1' : '';
			return new ArrayIterator(array((object) array('value' => $value)));
		}
		if (strpos($sql, 'SELECT c.rowid as fk_powerplant_line') === 0) {
			return new ArrayIterator($this->compositionRows);
		}
		if (strpos($sql, 'SELECT p.rowid as fk_product') === 0) {
			if ($this->failProductQuery) {
				return false;
			}
			if (!preg_match('/AND p.rowid = (\d+)/', $sql, $matches)) {
				throw new RuntimeException('Expected product lookup: '.$sql);
			}
			$row = $this->products[(int) $matches[1]] ?? null;
			if ($row === null) {
				return new ArrayIterator(array());
			}
			$row = clone $row;
			// A fixture must not return a column omitted by the actual SELECT.
			if (strpos($sql, 'inv.ac_apparent_power') === false) {
				unset($row->ac_apparent_power);
			}
			return new ArrayIterator(array($row));
		}
		if (strpos($sql, 'SELECT c.fk_product, c.qty') === 0) {
			return new ArrayIterator(array((object) array('fk_product' => 450, 'qty' => 20)));
		}
		if (strpos($sql, 'SELECT pmax') === 0) {
			return new ArrayIterator(array((object) array('pmax' => '450.00000000')));
		}
		if (preg_match('/SET installed_power = ([0-9.]+)/', $sql, $matches)) {
			$this->savedInstalledPower = (float) $matches[1];
			return new ArrayIterator(array());
		}
		throw new RuntimeException('Unexpected SQL: '.$sql);
	}

	/** @param ArrayIterator<int,object> $result */
	public function num_rows(ArrayIterator $result): int { return $result->count(); }
	/** @param ArrayIterator<int,object> $result */
	public function free(ArrayIterator $result): void {}
	/** @param ArrayIterator<int,object> $result @return object|false */
	public function fetch_object(ArrayIterator $result)
	{
		if (!$result->valid()) {
			return false;
		}
		$row = $result->current();
		$result->next();
		return $row;
	}
}

$db = new AttestationPowerUnitsDatabase();
$user = new class {
	public int $id = 1;
	public int $socid = 0;
	public bool $read = true;
	public function hasRight(string ...$keys): bool { return $this->read; }
};
require_once dirname(__DIR__).'/lib/powerplantpv_attestation.lib.php';
require_once dirname(__DIR__).'/lib/powerplantpv_powerplant.lib.php';
foreach (array('bridage_dynamique', 'bridage_statique', 'reglage_max_freq') as $model) {
	require_once dirname(__DIR__).'/core/modules/attestation/doc/pdf_attestation_'.$model.'.modules.php';
}

/** Build unique product references so resolver caching remains representative. */
function equipmentFixture(?string $maximum, ?string $nominal, ?string $apparent, string $category = 'ONDULE'): PowerPlantPVAttestationEquipmentLine
{
	global $db;
	$id = count($db->products) + 1;
	$db->products[$id] = (object) array(
		'fk_product' => $id, 'product_ref' => 'PRODUCT-'.$id, 'product_label' => $category,
		'category_code' => $category, 'category_label' => $category === 'ONDULE' ? 'Inverter' : 'PV module',
		'categorie_photovoltaique' => 0, 'composition_serial_number' => 'SERIAL-'.$id,
		'imported_serial_number' => null, 'ac_max_power' => $maximum,
		'ac_nominal_power' => $nominal, 'ac_apparent_power' => $apparent,
	);
	return PowerPlantPVAttestationEquipmentLine::fromArray(array('entity' => 1, 'fk_product' => $id));
}

$checks = 0;
$failures = array();
function checkValue($expected, $actual, string $label): void
{
	global $checks, $failures;
	$checks++;
	$equal = is_float($expected) && is_numeric($actual) ? abs($expected - (float) $actual) < 1.0e-10 : $expected === $actual;
	if (!$equal) {
		$failures[] = $label.': expected '.var_export($expected, true).', got '.var_export($actual, true);
	}
}

$first = equipmentFixture('30000', '25000', '33000');
$second = equipmentFixture('500.125', '450', '550.5');
$missing = equipmentFixture('30000', '25000', null);
$zero = equipmentFixture('0', '25000', '0');
$module = equipmentFixture(null, null, null, 'MODULE');
$legacy = PowerPlantPVAttestationEquipmentLine::fromArray(array('equipment_type' => 'INVERTER', 'max_power_kw' => 36));
$specimen = (new ReflectionClass(PowerPlantPVAttestation::class))->newInstanceWithoutConstructor();
$specimen->initAsSpecimen();

// Reproduce attestation 13: two 125 kVA inverters and five inverter accessories.
$huawei = equipmentFixture('115000', '115000', '125000');
$db->products[$huawei->fk_product]->product_label = 'Onduleur HUAWEI SUN2000-115KTL-M2';
$rogowski = equipmentFixture(null, null, null, 'ONDACC');
$db->products[$rogowski->fk_product]->category_label = 'Accessoire Onduleur';
$db->products[$rogowski->fk_product]->product_label = "Transformateur d'intensité ouvrant Rogowski";
$supply = equipmentFixture(null, null, null, 'ONDACC');
$db->products[$supply->fk_product]->category_label = 'Inverter accessory';
$db->products[$supply->fk_product]->product_label = 'Alimentation AC-DC DIN';
$integrator = equipmentFixture(null, null, null, 'ONDACC');
$db->products[$integrator->fk_product]->category_label = 'Accessoire Onduleur';
$db->products[$integrator->fk_product]->product_label = 'Intégrateur triphasé pour sonde Rogowski';
$incidentLines = array($huawei, $huawei, $rogowski, $rogowski, $rogowski, $supply, $integrator);
foreach ($incidentLines as $rank => $incidentLine) {
	$row = clone $db->products[$incidentLine->fk_product];
	$row->fk_powerplant_line = $rank + 1;
	$row->fk_powerplant_serialnumber = null;
	$row->categorie_photovoltaique = 1;
	$db->compositionRows[] = $row;
}
foreach (array(
	'canonical inverter code without translated label' => array('ONDULE', '', 'SUN2000-115KTL-M2', 'INVERTER'),
	'French inverter accessory' => array('ONDACC', 'Accessoire Onduleur', 'Sonde Rogowski', 'ACCESSORY'),
	'English inverter accessory' => array('ONDACC', 'Inverter accessory', 'Meter', 'ACCESSORY'),
	'accessory labelled as an inverter' => array('ONDACC', '', 'Inverter monitoring kit', 'ACCESSORY'),
	'module mentioning an inverter' => array('MODULE', 'Module photovoltaïque', 'Module pour onduleur', 'MODULE'),
	'AC box mentioning an inverter' => array('COFFAC', 'Coffret AC', 'Coffret onduleur', 'BOX'),
	'DC box' => array('COFFDC', '', '', 'BOX'),
	'datalogger' => array('DATLOG', '', 'Inverter datalogger', 'ACCESSORY'),
	'optimizer' => array('OPTMIZ', '', 'Inverter optimizer', 'ACCESSORY'),
	'battery' => array('BATTER', '', 'Battery with inverter', 'ACCESSORY'),
	'battery accessory' => array('BATACC', '', 'Inverter adapter', 'ACCESSORY'),
	'integration system remains installer equipment' => array('SYSINT', '', '', 'MODULE'),
	'legacy French inverter label' => array('', 'Onduleur', '', 'INVERTER'),
	'custom English inverter label' => array('CUSTOM', 'Inverter', '', 'INVERTER'),
	'legacy connector' => array('', 'Connecteur', '', 'CONNECTOR'),
	'legacy box' => array('', 'Coffret', '', 'BOX'),
) as $label => $case) {
	checkValue($case[3], powerplantpvAttestationGuessEquipmentType((object) array(
		'category_code' => $case[0], 'category_label' => $case[1], 'product_label' => $case[2],
	)), $label);
}
foreach (array(
	PowerPlantPVAttestationTypes::TYPE_BRIDAGE_DYNAMIQUE_ONDULEUR,
	PowerPlantPVAttestationTypes::TYPE_BRIDAGE_STATIQUE_ONDULEUR,
	PowerPlantPVAttestationTypes::TYPE_REGLAGE_MAX_FREQ_51_5HZ,
) as $typeCode) {
	$snapshot = powerplantpvAttestationBuildEquipmentSnapshot((object) array('id' => 13, 'entity' => 1), $typeCode);
	checkValue(2, count($snapshot), $typeCode.' snapshot keeps only the two inverters');
	checkValue(array(1, 2), array_map(static function ($line) { return $line->fk_powerplant_line; }, $snapshot), $typeCode.' keeps distinct installed units');
}

foreach (array(
	'maximum' => array($first, 30.0, 33.0),
	'fractional sub-kilo' => array($second, 0.500125, 0.5505),
	'nominal fallback' => array(equipmentFixture(null, '6000', '6600'), 6.0, 6.6),
	'empty maximum' => array(equipmentFixture('', '6000', ''), 6.0, null),
	'zero is valid' => array($zero, 0.0, 0.0),
	'no active to apparent conversion' => array($missing, 30.0, null),
	'no apparent to active conversion' => array(equipmentFixture(null, null, '33000'), null, 33.0),
	'all absent' => array(equipmentFixture(null, null, null), null, null),
	'legacy already in kW' => array($legacy, 36.0, null),
) as $label => $case) {
	$resolved = powerplantpvAttestationResolveEquipmentLine($case[0]);
	checkValue($case[1], $resolved['max_power_kw'], $label.' (kW)');
	checkValue($case[2], $resolved['apparent_power_kva'] ?? null, $label.' (kVA)');
}

$fallbackLine = equipmentFixture(null, '', null);
$fallbackLine->max_power_kw = 36;
checkValue(36.0, powerplantpvAttestationResolveEquipmentLine($fallbackLine)['max_power_kw'], 'linked legacy kW stays in kW');
checkValue(30.0, powerplantpvAttestationResolveEquipmentLine($first)['max_power_kw'], 'cached result is not converted twice');
$db->failProductQuery = true;
$failedLine = equipmentFixture('30000', '25000', '33000');
checkValue(null, powerplantpvAttestationResolveEquipmentLine($failedLine)['apparent_power_kva'] ?? null, 'query failure has no apparent power');
$db->failProductQuery = false;
$absentLine = PowerPlantPVAttestationEquipmentLine::fromArray(array('entity' => 1, 'fk_product' => 9999));
checkValue(null, powerplantpvAttestationResolveEquipmentLine($absentLine)['apparent_power_kva'] ?? null, 'missing product has no apparent power');

// The existing PV calculation already converts Wc to kWc before attestation rendering.
$plant = (object) array('id' => 1, 'entity' => 1, 'installed_power' => null);
checkValue(1, powerplantRecalculateInstalledPower($plant), 'PV calculation succeeds');
checkValue(9.0, $plant->installed_power, '20 modules of 450 Wc give 9 kWc');
checkValue(9.0, $db->savedInstalledPower, 'stored plant power is already in kWc');

foreach (array('bridage_dynamique', 'bridage_statique', 'reglage_max_freq') as $model) {
	$reflection = new ReflectionClass('pdf_attestation_'.$model);
	$pdfModel = $reflection->newInstanceWithoutConstructor();
	$sum = $reflection->getMethod('getInverterPower');
	$sum->setAccessible(true);
	$format = $reflection->getMethod('formatPower');
	$format->setAccessible(true);
	$getPlantValue = $reflection->getMethod('getPowerPlantValue');
	$getPlantValue->setAccessible(true);
	foreach (array(
		'multiple inverters' => array(array($first, $second, $module), 33.5505),
		'repeated product units' => array(array($first, $first), 66.0),
		'zero' => array(array($zero), 0.0),
		'no equipment' => array(array(), ''),
		'no inverter' => array(array($module), ''),
		'missing apparent power' => array(array($missing), ''),
		'incomplete total' => array(array($first, $missing), ''),
		'legacy kW cannot mean kVA' => array(array($legacy), ''),
		'query failure prevents partial total' => array(array($first, $failedLine), ''),
		'missing product prevents partial total' => array(array($first, $absentLine), ''),
		'specimen already in kVA' => array($specimen->lines, 36.0),
		'attestation 13 with existing accessory lines' => array($incidentLines, 250.0),
		'attestation 13 new snapshot' => array($snapshot, 250.0),
		'accessories alone' => array(array($rogowski, $supply, $integrator), ''),
		'accessory cannot hide missing inverter power' => array(array($huawei, $missing, $rogowski), ''),
	) as $label => $case) {
		$attestation = (object) array('lines' => $case[0]);
		checkValue($case[1], $sum->invoke($pdfModel, $attestation), $model.' '.$label);
	}
	checkValue(price(33.5505).' kVA', $format->invoke($pdfModel, $sum->invoke($pdfModel, (object) array('lines' => array($first, $second))), 'kVA'), $model.' formatted apparent power');
	checkValue(price(9).' kWc', $format->invoke($pdfModel, $getPlantValue->invoke($pdfModel, $plant, 'installed_power'), 'kWc'), $model.' no double conversion of installed power');
	checkValue(price(36).' kW', $format->invoke($pdfModel, 36, 'kW'), $model.' manual export limit is already in kW');
}

foreach (array('bridage_dynamique', 'bridage_statique') as $model) {
	$reflection = new ReflectionClass('pdf_attestation_'.$model);
	$pdfModel = $reflection->newInstanceWithoutConstructor();
	$powerRows = $reflection->getMethod('getCurtailmentPowerRows');
	$powerRows->setAccessible(true);
	$noActivePower = equipmentFixture(null, null, '33000');
	$noNominalPower = equipmentFixture('30000', null, '33000');
	$zeroNominalPower = equipmentFixture('0', '0', '0');
	$unevenInverters = array(equipmentFixture('40000', '40000', '40000'), equipmentFixture('50000', '50000', '50000'));
	$notProvided = 'AttestationDynamicNotProvided';
	foreach (array(
		'panel-limited at exactly 36 kVA' => array(36.75, 36, $incidentLines, 230.0, null, null, price(36.75).' kVA'),
		'nominal limits production below 36 kVA' => array(35.0, 30, array($first, $second, $rogowski), 30.500125, null, null, price(25.45).' kVA'),
		'just over 36 uses rounded maximum total' => array(35.0, 36.01, array($first, $second), 30.500125, null, null, price(31).' kW', 'AttestationCurtailmentEstimatedPower'),
		'panel-limited estimate' => array(221.84, 150, $incidentLines, 230.0, null, null, price(222).' kW', 'AttestationCurtailmentEstimatedPower'),
		'missing inverter power above 36' => array(90, 45, array($first, $noActivePower), null, null, null, $notProvided),
		'single inverter nominal fallback' => array(90, 45, array(equipmentFixture(null, '42000', null)), 42.0, null, 'kVA', price(42).' kVA', 'AttestationCurtailmentCalculatedPower'),
		'large BT dossier overrides live totals' => array(90.0, 45, $unevenInverters, 90.0, 50, 'kVA', price(50).' kVA'),
		'HTA dossier unit preserved' => array(221.84, 150, $incidentLines, 230.0, 199, 'kW', price(199).' kW'),
		'export limit cannot select regime' => array(9.0, null, $incidentLines, 230.0, null, null, $notProvided),
		'missing Pmax unit is not inferred' => array(9.0, 30, $incidentLines, 230.0, 50, null, $notProvided),
		'BT unit alone allows calculation' => array(9.0, 30, $incidentLines, 230.0, null, 'kVA', price(9).' kVA'),
		'wrong dossier unit omitted' => array(9.0, 30, $incidentLines, 230.0, 50, 'kWc', $notProvided),
		'zero is not complete nominal data' => array(9.0, 30, array($zeroNominalPower), 0.0, null, null, $notProvided),
		'missing plant power' => array(null, 30, $incidentLines, 230.0, null, null, $notProvided),
		'missing active and nominal power' => array(9.0, 30, array($first, $noActivePower), null, null, null, $notProvided),
		'maximum and apparent do not substitute for nominal' => array(9.0, 30, array($noNominalPower), 30.0, null, null, $notProvided),
		'no inverters' => array(9.0, 30, array($module), null, null, null, $notProvided),
	) as $label => $case) {
		$casePlant = (object) array('installed_power' => $case[0], 'connection_contract_power' => $case[1]);
		$attestation = (object) array(
			'lines' => $case[2], 'max_export_power_kw' => 6,
			'declared_installed_power' => $case[4], 'declared_installed_power_unit' => $case[5],
		);
		checkValue(array(
			array('AttestationCurtailmentPeakPower', $case[0] === null ? $notProvided : price($case[0]).' kWc'),
			array('AttestationCurtailmentMaxInverterPower', $case[3] === null ? $notProvided : price($case[3]).' kW'),
			array($case[7] ?? 'AttestationCurtailmentDeclaredPower', $case[6]),
		), $powerRows->invoke($pdfModel, $casePlant, $attestation, $langs), $model.' '.$label);
	}
	$plant = (object) array('id' => 42, 'entity' => 1, 'installed_power' => 90, 'connection_contract_power' => 50);
	$unevenInverters[0]->fk_powerplant_line = 11;
	$unevenInverters[1]->fk_powerplant_line = 12;
	$attestation = (object) array('fk_powerplant' => 42, 'lines' => $unevenInverters, 'declared_installed_power_unit' => 'kVA');
	$a = (object) array('fk_inverter' => 11, 'module_count' => 100, 'module_power' => 600);
	$b = (object) array('fk_inverter' => 12, 'module_count' => 30, 'module_power' => 500);
	foreach (array(
		'complete, multiple strings' => array(array($a, $b, $b), 'Calculated', price(70).' kVA'),
		'unbalanced total' => array(array($a, $b), 'Estimated', price(90).' kVA'),
		'absent' => array(array(), 'Estimated', price(90).' kVA'),
		'read error' => array(false, 'Declared', $notProvided),
	) as $label => [$strings, $kind, $value]) {
		$db->strings = $strings;
		$rows = $powerRows->invoke($pdfModel, $plant, $attestation, $langs);
		checkValue(array('AttestationCurtailment'.$kind.'Power', $value), $rows[2], $model.' '.$label);
	}
	$db->strings = array($a, $b, $b);
	$user->read = false;
	$rows = $powerRows->invoke($pdfModel, $plant, $attestation, $langs);
	checkValue(array('AttestationCurtailmentEstimatedPower', price(90).' kVA'), $rows[2], $model.' no access to wiring');
	$user->read = true;
	$attestation->declared_installed_power_unit = 'kW';
	$a->module_power = 598;
	$b->module_power = 503.33333333;
	$rows = $powerRows->invoke($pdfModel, $plant, $attestation, $langs);
	checkValue(array('AttestationCurtailmentCalculatedPower', price(71).' kW'), $rows[2], $model.' HTA rounded after summing');
	$db->strings = array();
}

// Exercise the Ajax parameters and the local help used before the first save.
if (!function_exists('dol_escape_htmltag')) {
	require_once DOL_DOCUMENT_ROOT.'/core/lib/html.lib.php';
}
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
$conf->currency = 'EUR';
$form = new Form($db);
$conf->use_javascript_ajax = 1;
$conf->global->MAIN_ENABLE_AJAX_TOOLTIP = 1;
$specimen->id = 42;
$html = powerplantpvAttestationDeclaredPowerLabel($specimen, $form);
checkValue(true, str_contains($html, 'classforajaxtooltip'), 'native Ajax help');
preg_match('/data-params="([^"]+)"/', $html, $matches);
$params = json_decode(html_entity_decode($matches[1] ?? '', ENT_QUOTES), true);
checkValue(array('id' => 42, 'objecttype' => 'attestation@powerplantpv', 'option' => 'curtailmentPower'), $params, 'Ajax request');
$help = $specimen->getTooltipContent(array('fromajaxtooltip' => 1, 'option' => 'curtailmentPower'));
checkValue(true, str_contains($help, '36 kVA') && str_contains($help, 'This estimate'), 'Enedis calculation and estimate');
$specimen->id = 0;
$html = powerplantpvAttestationDeclaredPowerLabel($specimen, $form);
checkValue(true, str_contains($html, 'classfortooltip') && str_contains($html, '36 kVA'), 'local help before save');
$conf->dol_no_mouse_hover = 1;
checkValue(true, str_contains(powerplantpvAttestationDeclaredPowerLabel($specimen, $form), $help), 'touch help');

foreach ($failures as $failure) {
	fwrite(STDERR, 'FAIL '.$failure."\n");
}
echo $checks.' checks, '.count($failures).' failures; PHP '.PHP_VERSION.', Dolibarr '.DOL_VERSION." (simulated SQL, native helpers).\n";
exit(count($failures) ? 1 : 0);
