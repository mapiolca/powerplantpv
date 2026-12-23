<?php
/* Copyright (C) 2026		Pierre Ardoin				<developpeur@lesmetiersdubatiment.fr>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file		maintenance_list.php
 * \ingroup		powerplantpv
 * \brief		Global calculated maintenance list.
 */

$res = 0;
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include str_replace("..", "", $_SERVER["CONTEXT_DOCUMENT_ROOT"])."/main.inc.php";
}
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];
$tmp2 = realpath(__FILE__);
$i = strlen($tmp) - 1;
$j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--;
	$j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) {
	$res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) {
	$res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
}
if (!$res && file_exists("../main.inc.php")) {
	$res = @include "../main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}
/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 */
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
require_once __DIR__.'/class/powerplantpvcompatibility.class.php';
dol_include_once('/powerplantpv/lib/powerplantpv.lib.php');
dol_include_once('/powerplantpv/lib/powerplantpv_maintenance.lib.php');
dol_include_once('/powerplantpv/lib/powerplantpv_powerplant.lib.php');
dol_include_once('/powerplantpv/class/powerplantpvmaintenancescheduler.class.php');

$langs->loadLangs(array('powerplantpv@powerplantpv', 'other', 'companies', 'contracts', 'interventions', 'products'));

$action = GETPOST('action', 'aZ09');
$contextpage = 'maintenance_list';
$limit = GETPOSTINT('limit') ? GETPOSTINT('limit') : $conf->liste_limit;
$page = GETPOSTISSET('pageplusone') ? (GETPOSTINT('pageplusone') - 1) : GETPOSTINT('page');
if (empty($page) || $page < 0 || GETPOST('button_search', 'alpha') || GETPOST('button_removefilter', 'alpha')) {
	$page = 0;
}
$sortfield = GETPOST('sortfield', 'aZ09');
$sortorder = strtoupper(GETPOST('sortorder', 'aZ09'));
$allowedSortFields = array('powerplant', 'thirdparty', 'contract', 'recurrence', 'period', 'last_intervention', 'status', 'entity');
if (!in_array($sortfield, $allowedSortFields, true)) {
	$sortfield = 'period';
}
if (!in_array($sortorder, array('ASC', 'DESC'), true)) {
	$sortorder = 'ASC';
}

$searchPowerplant = max(0, GETPOSTINT('search_fk_powerplant'));
$searchSocid = max(0, GETPOSTINT('search_fk_soc'));
$searchStatus = GETPOST('search_status', 'alphanohtml');
$searchStatus = ($searchStatus === '-1') ? '' : $searchStatus;
$searchNature = max(0, GETPOSTINT('search_intervention_nature'));
$searchService = max(0, GETPOSTINT('search_maintenance_service'));
$searchEntity = powerplantSanitizeEntityIdArray(GETPOST('search_entity', 'array:int'));
$searchDateStart = dol_mktime(0, 0, 0, GETPOSTINT('search_date_startmonth'), GETPOSTINT('search_date_startday'), GETPOSTINT('search_date_startyear'));
$searchDateEnd = dol_mktime(23, 59, 59, GETPOSTINT('search_date_endmonth'), GETPOSTINT('search_date_endday'), GETPOSTINT('search_date_endyear'));

if (GETPOST('button_removefilter', 'alpha') || GETPOST('button_removefilter_x', 'alpha') || GETPOST('button_removefilter.x', 'alpha')) {
	$searchPowerplant = 0;
	$searchSocid = 0;
	$searchStatus = '';
	$searchNature = 0;
	$searchService = 0;
	$searchDateStart = 0;
	$searchDateEnd = 0;
	$searchEntity = array();
}
if (!empty($user->socid)) {
	$searchSocid = (int) $user->socid;
}

if (!isModEnabled('powerplantpv') || !getDolGlobalInt('POWERPLANTPV_MAINTENANCE_ENABLE', 1)) {
	accessforbidden();
}
if (!powerplantpvUserHasMaintenanceRight($user, 'read') || !powerplantpvUserHasRightPath($user, array('powerplantpv', 'powerplant', 'read'))) {
	accessforbidden();
}

// Save the selected list columns with the native Dolibarr user preference mechanism.
include DOL_DOCUMENT_ROOT.'/core/actions_changeselectedfields.inc.php';

$entityOptions = powerplantGetAccessibleEntityOptions();
$searchEntity = array_values(array_intersect($searchEntity, array_keys($entityOptions)));
$showEnvironment = count($entityOptions) > 1;

$filters = powerplantpvMaintenanceActiveListFilters(array(
	'fk_powerplant' => $searchPowerplant,
	'fk_soc' => $searchSocid,
	'status' => $searchStatus,
	'date_start' => $searchDateStart,
	'date_end' => $searchDateEnd,
	'intervention_nature' => $searchNature,
	'maintenance_service' => $searchService,
	'entities' => $searchEntity,
));

$form = new Form($db);
$scheduler = new PowerPlantPVMaintenanceScheduler($db);
$rows = $scheduler->getMaintenanceRows($user, $filters);
$rows = powerplantpvMaintenanceSortRows($rows, $sortfield, $sortorder);
$nbtotalofrecords = count($rows);
if ($limit > 0 && $page * $limit >= $nbtotalofrecords) {
	$page = 0;
}
// print_barre_liste() requires one extra row to detect the next page.
$pagedRows = ($limit > 0) ? array_slice($rows, $page * $limit, $limit + 1) : $rows;
$num = count($pagedRows);

$powerplantOptions = powerplantpvGetSelectablePowerPlantOptions(null, $searchPowerplant > 0 ? array($searchPowerplant) : array());
$statusOptions = powerplantpvMaintenanceStatusOptions();
// Keep combined dashboard filters selected when the native list form is submitted.
$statusOptions['planned,due'] = $langs->trans('PowerPlantPVHomeMaintenancePlanned');
$statusOptions['planned,due,scheduled,overdue,covered,incomplete'] = $langs->trans('PowerPlantPVHomeMaintenanceTotal');
$natureOptions = powerplantpvMaintenanceInterventionNatureOptions(1);
$serviceOptions = powerplantpvMaintenanceServiceOptions();
$createAllowed = powerplantpvMaintenanceCanCreateIntervention($user);

$arrayfields = array(
	'powerplant' => array('label' => 'PowerPlant', 'checked' => 1, 'enabled' => 1, 'position' => 10),
	'thirdparty' => array('label' => 'ThirdParty', 'checked' => 1, 'enabled' => 1, 'position' => 20),
	'contract' => array('label' => 'Contract', 'checked' => 1, 'enabled' => 1, 'position' => 30),
	'active_services' => array('label' => 'PowerPlantPVMaintenanceActiveServices', 'checked' => 1, 'enabled' => 1, 'position' => 40),
	'prestations' => array('label' => 'PowerPlantPVMaintenancePrestations', 'checked' => 1, 'enabled' => 1, 'position' => 50),
	'recurrence' => array('label' => 'PowerPlantPVMaintenanceRecurrence', 'checked' => 1, 'enabled' => 1, 'position' => 60),
	'period' => array('label' => 'PowerPlantPVMaintenancePeriod', 'checked' => 1, 'enabled' => 1, 'position' => 70),
	'last_intervention' => array('label' => 'PowerPlantPVMaintenanceIntervention', 'checked' => 1, 'enabled' => 1, 'position' => 80),
	'status' => array('label' => 'PowerPlantPVMaintenanceListStatus', 'checked' => 1, 'enabled' => 1, 'position' => 90, 'csslist' => 'center'),
	'entity' => array('label' => 'PowerPlantEnvironment', 'checked' => $showEnvironment ? 1 : 0, 'enabled' => $showEnvironment ? 1 : 0, 'position' => 100, 'csslist' => 'center'),
);

$param = '';
if ($limit > 0 && $limit != $conf->liste_limit) {
	$param .= '&limit='.((int) $limit);
}
if ($searchPowerplant > 0) {
	$param .= '&search_fk_powerplant='.$searchPowerplant;
}
if ($searchSocid > 0 && empty($user->socid)) {
	$param .= '&search_fk_soc='.$searchSocid;
}
if ($searchStatus !== '') {
	$param .= '&search_status='.urlencode($searchStatus);
}
if ($searchNature > 0) {
	$param .= '&search_intervention_nature='.$searchNature;
}
if ($searchService > 0) {
	$param .= '&search_maintenance_service='.$searchService;
}
if ($searchDateStart > 0) {
	$param .= '&search_date_startmonth='.GETPOSTINT('search_date_startmonth').'&search_date_startday='.GETPOSTINT('search_date_startday').'&search_date_startyear='.GETPOSTINT('search_date_startyear');
}
if ($searchDateEnd > 0) {
	$param .= '&search_date_endmonth='.GETPOSTINT('search_date_endmonth').'&search_date_endday='.GETPOSTINT('search_date_endday').'&search_date_endyear='.GETPOSTINT('search_date_endyear');
}
foreach ($searchEntity as $entityId) {
	$param .= '&search_entity[]='.((int) $entityId);
}

$title = $langs->trans('ListMaintenances');
llxHeader('', $title, '', '', 0, 0, '', '', '', 'mod-powerplantpv page-maintenance-list bodyforlist');

print '<form method="POST" id="searchFormList" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="formfilteraction" id="formfilteraction" value="list">';
print '<input type="hidden" name="action" value="list">';
print '<input type="hidden" name="page" value="'.$page.'">';
print '<input type="hidden" name="sortfield" value="'.dol_escape_htmltag($sortfield).'">';
print '<input type="hidden" name="sortorder" value="'.dol_escape_htmltag($sortorder).'">';

$newcardbutton = dolGetButtonTitle($langs->trans('NewMaintenanceIntervention'), '', 'fa fa-plus-circle', dol_buildpath('/powerplantpv/maintenance_intervention_card.php', 1).'?action=create&backtopage='.urlencode($_SERVER['PHP_SELF'].($param ? '?'.ltrim($param, '&') : '')), '', $createAllowed);
print_barre_liste($title, $page, $_SERVER['PHP_SELF'], $param, $sortfield, $sortorder, '', $num, $nbtotalofrecords, 'fa-tools', 0, $newcardbutton, '', $limit);

$actionColumnOnLeft = !empty($conf->main_checkbox_left_column);
$reorderColumns = PowerPlantPVCompatibility::isColumnReorderingAvailable() && !empty($conf->use_javascript_ajax);
if ($reorderColumns) {
	PowerPlantPVCompatibility::applyListColumnPositions($arrayfields, (string) ($user->conf->{'MAIN_POSITIONFIELDS_'.$contextpage} ?? ''));
}
$selectedfields = $form->multiSelectArrayWithCheckbox('selectedfields', $arrayfields, $contextpage, $conf->main_checkbox_left_column, (int) $reorderColumns);
$visibleColumnCount = 1;
foreach ($arrayfields as $field) {
	if (!empty($field['checked'])) {
		$visibleColumnCount++;
	}
}

print '<div class="div-table-responsive">';
print '<table class="tagtable nobottomiftotal noborder liste listwithfilterbefore">';
print '<tr class="liste_titre_filter">';
if ($actionColumnOnLeft) {
	print '<td class="liste_titre center maxwidthsearch">'.$form->showFilterButtons('left').'</td>';
}
foreach ($arrayfields as $columnKey => $column) {
	if (empty($column['checked'])) {
		continue;
	}
	switch ($columnKey) {
		case 'powerplant':
			print '<td>'.$form->selectarray('search_fk_powerplant', $powerplantOptions, $searchPowerplant, 1, 0, 0, '', 0, 0, 0, '', 'maxwidth150').'</td>';
			break;
		case 'thirdparty':
			print '<td>';
			if (empty($user->socid)) {
				print $form->select_company($searchSocid, 'search_fk_soc', '', 1, 0, 0, array(), 0, 'maxwidth150');
			}
			print '</td>';
			break;
		case 'prestations':
			print '<td>'.$form->selectarray('search_maintenance_service', $serviceOptions, $searchService, 1, 0, 0, '', 0, 0, 0, '', 'maxwidth150').'</td>';
			break;
		case 'period':
			print '<td class="center">';
			print '<div class="nowrap">'.$form->selectDate($searchDateStart > 0 ? $searchDateStart : '', 'search_date_start', 0, 0, 1, '', 1, 0, 0, '', '', '', '', 1, '', $langs->trans('From')).'</div>';
			print '<div class="nowrap">'.$form->selectDate($searchDateEnd > 0 ? $searchDateEnd : '', 'search_date_end', 0, 0, 1, '', 1, 0, 0, '', '', '', '', 1, '', $langs->trans('to')).'</div>';
			print '</td>';
			break;
		case 'last_intervention':
			print '<td>'.$form->selectarray('search_intervention_nature', $natureOptions, $searchNature, 1, 0, 0, '', 0, 0, 0, '', 'maxwidth150').'</td>';
			break;
		case 'status':
			print '<td class="center">'.$form->selectarray('search_status', $statusOptions, $searchStatus, 1, 0, 0, '', 0, 0, 0, '', 'maxwidth125').'</td>';
			break;
		case 'entity':
			print '<td class="center">'.$form->multiselectarray('search_entity', $entityOptions, $searchEntity, 0, 0, 'maxwidth150', 0, '100%').'</td>';
			break;
		default:
			print '<td></td>';
			break;
	}
}
if (!$actionColumnOnLeft) {
	print '<td class="liste_titre center maxwidthsearch">'.$form->showFilterButtons().'</td>';
}
print '</tr>';

print '<tr class="liste_titre">';
if ($actionColumnOnLeft) {
	print getTitleFieldOfList($selectedfields, 0, $_SERVER['PHP_SELF'], '', '', '', '', $sortfield, $sortorder, 'center maxwidthsearch ')."\n";
}
foreach ($arrayfields as $key => $field) {
	if (!empty($field['checked'])) {
		$sortableField = in_array($key, $allowedSortFields, true) ? $key : '';
		$css = !empty($field['csslist']) ? (string) $field['csslist'] : '';
		print getTitleFieldOfList($field['label'], 0, $_SERVER['PHP_SELF'], $sortableField, '', $param, '', $sortfield, $sortorder, $css)."\n";
	}
}
if (!$actionColumnOnLeft) {
	print getTitleFieldOfList($selectedfields, 0, $_SERVER['PHP_SELF'], '', '', '', '', $sortfield, $sortorder, 'center maxwidthsearch ')."\n";
}
print '</tr>';

if (empty($pagedRows)) {
	print '<tr class="oddeven"><td colspan="'.$visibleColumnCount.'"><span class="opacitymedium">'.$langs->trans('NoRecordFound').'</span></td></tr>';
} else {
	$imax = ($limit > 0) ? min($num, $limit) : $num;
	for ($i = 0; $i < $imax; $i++) {
		$row = $pagedRows[$i];
		$powerplant = $row['powerplant'];
		$contract = (!empty($row['contract']) && is_array($row['contract'])) ? $row['contract'] : array();
		$coveringIntervention = (!empty($row['covering_intervention']) && is_array($row['covering_intervention'])) ? $row['covering_intervention'] : null;
		$scheduledIntervention = (!empty($row['scheduled_intervention']) && is_array($row['scheduled_intervention'])) ? $row['scheduled_intervention'] : null;
		$displayedIntervention = is_array($coveringIntervention) ? $coveringIntervention : $scheduledIntervention;
		$actionCellHtml = '<span class="opacitymedium">-</span>';
		if (!empty($row['is_eligible']) && powerplantpvMaintenanceStatusAllowsCreation((string) $row['status'])) {
			$urlCreate = powerplantpvMaintenanceBuildCreateInterventionUrl($powerplant, $row, dol_buildpath('/powerplantpv/maintenance_list.php', 1).($param ? '?'.ltrim($param, '&') : ''));
			$actionCellHtml = dolGetButtonAction($langs->trans('PowerPlantPVCreateMaintenanceInterventionTooltip'), $langs->trans('Create'), 'default', $urlCreate, '', ($createAllowed && !empty($row['fk_soc'])));
		}
		print '<tr class="oddeven">';
		if ($actionColumnOnLeft) {
			print '<td class="center nowrap">'.$actionCellHtml.'</td>';
		}
		foreach ($arrayfields as $columnKey => $column) {
			if (empty($column['checked'])) {
				continue;
			}
			switch ($columnKey) {
				case 'powerplant':
					print '<td class="nowrap">'.powerplantpvMaintenancePowerPlantLink($powerplant)
						.powerplantListSubtitle((string) $powerplant->label).'</td>';
					break;
				case 'thirdparty':
					print '<td>'.powerplantpvMaintenanceThirdPartyLink((int) $row['fk_soc']).'</td>';
					break;
				case 'contract':
					print '<td class="nowrap">'.powerplantpvMaintenanceContractLink((int) $row['contract_id'], !empty($contract['ref']) ? (string) $contract['ref'] : '').'</td>';
					break;
				case 'active_services':
					print '<td>'.powerplantpvMaintenanceRenderActiveServices($row['active_services']).'</td>';
					break;
				case 'prestations':
					print '<td>'.powerplantpvMaintenanceRenderPrestations($row['active_services']).'</td>';
					break;
				case 'recurrence':
					print '<td>'.dol_escape_htmltag(powerplantpvMaintenanceRecurrenceLabel((string) $row['recurrence'])).'</td>';
					break;
				case 'period':
					print '<td>'.powerplantpvMaintenanceFormatPeriod((int) $row['period_start'], (int) $row['period_end']).'</td>';
					break;
				case 'last_intervention':
					print '<td>';
					if (is_array($displayedIntervention)) {
						print powerplantpvMaintenanceInterventionDataLink($displayedIntervention);
					} else {
						print '<span class="opacitymedium">-</span>';
					}
					print '</td>';
					break;
				case 'status':
					print '<td class="center">'.powerplantpvMaintenanceStatusBadge((string) $row['status']).'</td>';
					break;
				case 'entity':
					print '<td class="center">'.powerplantGetEntityBadgeHtml((int) $row['entity']).'</td>';
					break;
			}
		}
		if (!$actionColumnOnLeft) {
			print '<td class="center nowrap">'.$actionCellHtml.'</td>';
		}
		print '</tr>';
	}
}
print '</table>';
print '</div>';
print '</form>';

llxFooter();
$db->close();
