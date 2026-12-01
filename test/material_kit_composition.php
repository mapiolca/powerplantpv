<?php
/* Copyright (C) 2026 Pierre Ardoin <developpeur@lesmetiersdubatiment.fr>
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

if (PHP_SAPI !== 'cli' || !isset($argv[1])) {
	exit(1);
}

define('DOL_DOCUMENT_ROOT', $argv[1]);
define('MAIN_DB_PREFIX', 'kit_');
require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/security.lib.php';
require_once __DIR__.'/../lib/powerplantpv.lib.php';

function dol_syslog($message, $level)
{
}

function getEntity($element)
{
	return $element === 'product' ? '1,2' : '1';
}

function GETPOST($key, $type = '', $method = 0)
{
	return $key === 'action' ? $GLOBALS['plantAction'] : '';
}

function isModEnabled($module)
{
	return in_array($module, array('commande', 'propal', 'societe'), true);
}

function getDolGlobalString($key)
{
	return $key === 'MAIN_MODULES_FOR_EXTERNAL' ? $GLOBALS['externalModules'] : '';
}

function getDolGlobalInt($key)
{
	return 0;
}

function dol_include_once($path)
{
	return 1; // The order fixture supplies the supported commercial-document contract.
}

function price($quantity)
{
	return (string) $quantity;
}

class Commande
{
	const STATUS_DRAFT = 0;
	const STATUS_CLOSED = 3;
	const STATUS_CANCELED = -1;

	public $status = self::STATUS_CLOSED;
	public $entity = 1;
	public $lines = array();

	public function fetch($id)
	{
		$this->lines = $GLOBALS['orderLines'];
		$this->entity = $id;
		return 1;
	}

	public function fetch_lines()
	{
		return count($this->lines);
	}
}

class MaterialKitDatabase
{
	public $pdo;

	public function __construct()
	{
		$this->pdo = new PDO('sqlite::memory:');
	}

	public function prefix() { return 'kit_'; }
	public function sanitize($value) { return $value; }
	public function escape($value) { return str_replace("'", "''", $value); }
	public function query($sql) { return $this->pdo->query($sql); }
	public function fetch_object($result) { return $result->fetchObject(); }
	public function fetch_array($result) { return $result->fetch(PDO::FETCH_BOTH); }
	public function num_rows($result)
	{
		$count = count($result->fetchAll());
		$result->execute();
		return $count;
	}

	public function free($result) { $result->closeCursor(); }
}

function expectMaterialKit(bool $condition, string $label): void
{
	if (!$condition) {
		throw new RuntimeException($label);
	}
	echo "OK $label\n";
}

$db = new MaterialKitDatabase();
$plantAction = 'create';
$externalModules = 'propal';
class User
{
	public $id = 10;
	public $socid = 0;
	public $admin = 0;
	public $readProducts = true;

	public function hasRight($module, $action)
	{
		return $action === 'lire' && ($module !== 'produit' || $this->readProducts);
	}
}
$user = new User();
$langs = new class {
	public function trans($key, ...$args)
	{
		return implode(' ', array_merge(array($key), $args));
	}
};
$db->pdo->exec("
	CREATE TABLE kit_commande (rowid INTEGER PRIMARY KEY, entity INTEGER, fk_soc INTEGER);
	CREATE TABLE kit_societe_commerciaux (fk_soc INTEGER, fk_user INTEGER);
	INSERT INTO kit_commande VALUES (1,1,20),(2,2,20);
	INSERT INTO kit_societe_commerciaux VALUES (20,10);
	CREATE TABLE kit_product (rowid INTEGER PRIMARY KEY, ref TEXT, label TEXT, entity INTEGER, fk_product_type INTEGER);
	CREATE TABLE kit_product_association (rowid INTEGER PRIMARY KEY, fk_product_pere INTEGER, fk_product_fils INTEGER, qty REAL, incdec INTEGER, rang INTEGER);
	CREATE TABLE kit_product_extrafields (fk_object INTEGER, categorie_photovoltaique INTEGER);
	CREATE TABLE kit_c_powerplantpv_categorypv (rowid INTEGER, code TEXT, label TEXT);
	CREATE TABLE kit_powerplantpv_powerplantcomp (fk_powerplant INTEGER, fk_product INTEGER, fk_status INTEGER, qty REAL, serial_number TEXT, commissioning_date TEXT, entity INTEGER);
	INSERT INTO kit_product VALUES (1,'KIT','Kit',1,0),(2,'SUB','Sub-kit',2,0),(3,'PV','Panel',2,0),(4,'CLIP','Clip',1,0),(5,'LABOUR','Service',1,1),(6,'HIDDEN','Other entity',3,0),(7,'ORPHAN','Missing category',1,0);
	INSERT INTO kit_product_association VALUES (1,1,2,2,1,1),(2,2,3,3,0,1),(3,1,3,1.25,0,2),(4,1,4,1,0,3),(5,1,5,1,0,4),(7,1,7,1,0,5);
	INSERT INTO kit_product_extrafields VALUES (3,7),(5,7),(7,99);
	INSERT INTO kit_c_powerplantpv_categorypv VALUES (7,'MODULE','Panels');
");
$orderLines = array(
	(object) array('id' => 11, 'fk_product' => 1, 'qty' => 2),
	(object) array('id' => 12, 'fk_product' => 3, 'qty' => 1),
);

$catalog = new Product($db);
$cache = array();
$pieces = powerplantpvResolveMaterialProducts($catalog, 1, 2.0, $cache);
expectMaterialKit(array_keys($pieces) === array(3), 'nested kit yields only physical products with an existing PV category');
expectMaterialKit($pieces[3]['quantity'] === 14.5, 'multiply across levels and sum repeated leaves regardless of stock setting');
expectMaterialKit(powerplantpvResolveMaterialProducts($catalog, 4, 1.0, $cache) === array(), 'uncategorized standalone product stays out of composition');

$summary = powerplantpvGetAutomaticMaterialSummary('commande', 1);
expectMaterialKit($summary['total_components'] === 15 && $summary['lines'][0]['source_line_id'] === 11, 'plant creation previews a closed order with read-only order rights');
expectMaterialKit($summary['total_ignored_qty'] === 0.5 && count($summary['warnings']) === 1, 'preview reports fractional remainder');
$plant = (object) array('id' => 10, 'entity' => 2, 'db' => $db, 'context' => array());
expectMaterialKit(powerplantpvCreateComponentsFromOrigin($plant, 'commande', 1, $user) === 15, 'order persists the previewed pieces');
$persisted = $db->pdo->query('SELECT fk_product, COUNT(*) FROM kit_powerplantpv_powerplantcomp WHERE entity = 2 AND qty = 1 GROUP BY fk_product')->fetchAll(PDO::FETCH_KEY_PAIR);
expectMaterialKit(array_map('intval', $persisted) === array(3 => 15), 'one row per piece in the plant owner entity');

expectMaterialKit(powerplantpvGetAutomaticMaterialSummary('commande', 2)['total_components'] === 0, 'order outside the source entity scope is refused');
$user->id = 11;
expectMaterialKit(powerplantpvGetAutomaticMaterialSummary('commande', 1)['total_components'] === 0, 'order outside the sales assignment is refused');
$user->id = 10;
$user->socid = 20;
expectMaterialKit(powerplantpvGetAutomaticMaterialSummary('commande', 1)['total_components'] === 0, 'external user module restrictions are enforced');
$externalModules = 'commande,propal';
expectMaterialKit(powerplantpvGetAutomaticMaterialSummary('commande', 1)['total_components'] === 15, 'external user with the matching third party can read the order');
$user->socid = 21;
expectMaterialKit(powerplantpvGetAutomaticMaterialSummary('commande', 1)['total_components'] === 0, 'external user with a different third party cannot read the order');
$user->socid = 0;
$user->readProducts = false;
expectMaterialKit(powerplantpvGetAutomaticMaterialSummary('commande', 1)['errors'] === array('PowerPlantMaterialProductAccessDenied'), 'product read permission is required');
$user->readProducts = true;
$db->pdo->exec('INSERT INTO kit_product_association VALUES (6,2,6,1,0,2)');
expectMaterialKit(powerplantpvCreateComponentsFromOrigin($plant, 'commande', 1, $user) < 0, 'an inaccessible nested component blocks creation');
expectMaterialKit((int) $db->pdo->query('SELECT COUNT(*) FROM kit_powerplantpv_powerplantcomp')->fetchColumn() === 15, 'failed expansion adds no partial rows');
$db->pdo->exec('UPDATE kit_product_association SET fk_product_fils = 1 WHERE rowid = 6');
expectMaterialKit(powerplantpvGetAutomaticMaterialSummary('commande', 1)['errors'] === array('PowerPlantKitExpansionError'), 'cyclic kits are rejected');
