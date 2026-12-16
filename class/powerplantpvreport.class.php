<?php
/* Copyright (C) 2026		Pierre Ardoin				<developpeur@lesmetiersdubatiment.fr>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file		class/powerplantpvreport.class.php
 * \ingroup		powerplantpv
 * \brief		Generated intervention report snapshot object.
 */

dol_include_once('/powerplantpv/class/powerplantpvreportgeneratedbase.class.php');

/**
 * Generated intervention report snapshot object.
 */
class PowerPlantPVReport extends PowerPlantPVReportGeneratedBase
{
	public const STATUS_DRAFT = 'draft';
	public const STATUS_SAVED = 'saved';

	public $element = 'powerplantpv_report';
	public $table_element = 'powerplantpv_report';
	public $TRIGGER_PREFIX = 'POWERPLANTPV_REPORT';

	/** Publish a report lifecycle change through the native Agenda CRUD triggers. */
	public function recordLifecycleEvent(Fichinter $intervention, User $actor, string $operation, string $partCode = ''): int
	{
		global $langs;

		$labels = array(
			'created' => 'PowerPlantPVReportAgendaCreated',
			'stage_validated' => 'PowerPlantPVReportAgendaStageValidated',
			'signed' => 'PowerPlantPVReportAgendaSigned',
			'stage_reopened' => 'PowerPlantPVReportAgendaStageReopened',
			'finalized' => 'PowerPlantPVReportAgendaFinalized',
		);
		if (!isset($labels[$operation]) || (int) $this->fk_fichinter !== (int) $intervention->id
			|| (int) $this->entity !== (int) $intervention->entity) {
			return -1;
		}
		$langs->load('powerplantpv@powerplantpv');
		$stage = $partCode;
		if (preg_match('/^AC([1-6])$/D', $partCode, $matches)) {
			$stage = $langs->transnoentities('PowerPlantPVAutocontrolPartNumber', (int) $matches[1]);
		} elseif ($stage === '') {
			$stage = $langs->transnoentities('PowerPlantPVReportTab');
		} elseif ($stage === 'FINAL') {
			$stage = $langs->transnoentities('PowerPlantPVAutocontrolFinalValidation');
		}
		$this->context['trigger_reason'] = $operation;
		$this->context['part_code'] = $partCode;
		$this->context['actionmsg2'] = $langs->transnoentities($labels[$operation], (string) $intervention->ref, $stage);
		$result = $this->call_trigger($this->TRIGGER_PREFIX.($operation === 'created' ? '_CREATE' : '_UPDATE'), $actor);
		unset($this->context['trigger_reason'], $this->context['part_code'], $this->context['actionmsg2']);

		return $result;
	}

	/** Link from the native Agenda to the report of the parent intervention. */
	public function getNomUrl($withpicto = 0)
	{
		global $langs, $user;

		$langs->load('powerplantpv@powerplantpv');
		$label = $langs->trans('PowerPlantPVReportTab');
		if (!($user->hasRight('powerplantpv', 'report', 'read') || !empty($user->admin)) || !$user->hasRight('ficheinter', 'lire')) {
			return $label;
		}
		$url = dol_buildpath('/powerplantpv/maintenance_intervention_report.php', 1).'?id='.(int) $this->fk_fichinter;

		return '<a href="'.dol_escape_htmltag($url).'">'.($withpicto ? img_picto('', 'fa-file-alt') : '').$label.'</a>';
	}

	/**
	 * @var array<string,array<string,mixed>> Fields
	 */
	public $fields = array(
		'rowid' => array('type' => 'integer', 'label' => 'TechnicalID', 'enabled' => 1, 'position' => 1, 'notnull' => 1, 'visible' => 0),
		'entity' => array('type' => 'integer', 'label' => 'Entity', 'enabled' => 1, 'position' => 5, 'notnull' => 1, 'visible' => -2),
		'fk_fichinter' => array('type' => 'integer', 'label' => 'Intervention', 'enabled' => 1, 'position' => 10, 'notnull' => 1, 'visible' => 1),
		'fk_soc' => array('type' => 'integer', 'label' => 'ThirdParty', 'enabled' => 1, 'position' => 20, 'notnull' => 0, 'visible' => 1),
		'fk_project' => array('type' => 'integer', 'label' => 'Project', 'enabled' => 1, 'position' => 30, 'notnull' => 0, 'visible' => 1),
		'fk_intervention_nature' => array('type' => 'integer', 'label' => 'PowerPlantPVMaintenanceNature', 'enabled' => 1, 'position' => 40, 'notnull' => 0, 'visible' => 1),
		'intervention_nature_code' => array('type' => 'varchar(64)', 'label' => 'Code', 'enabled' => 1, 'position' => 41, 'notnull' => 0, 'visible' => 1),
		'intervention_nature_label' => array('type' => 'varchar(255)', 'label' => 'Label', 'enabled' => 1, 'position' => 42, 'notnull' => 0, 'visible' => 1),
		'intervention_nature_label_en' => array('type' => 'varchar(255)', 'label' => 'PowerPlantPVEnglishLabel', 'enabled' => 1, 'position' => 43, 'notnull' => 0, 'visible' => 1),
		'fk_report_template' => array('type' => 'integer', 'label' => 'PowerPlantPVReportTemplate', 'enabled' => 1, 'position' => 50, 'notnull' => 0, 'visible' => 1),
		'report_template_code' => array('type' => 'varchar(64)', 'label' => 'PowerPlantPVReportTemplateCode', 'enabled' => 1, 'position' => 51, 'notnull' => 0, 'visible' => 1),
		'report_template_label' => array('type' => 'varchar(255)', 'label' => 'PowerPlantPVReportTemplate', 'enabled' => 1, 'position' => 52, 'notnull' => 0, 'visible' => 1),
		'report_template_label_en' => array('type' => 'varchar(255)', 'label' => 'PowerPlantPVEnglishLabel', 'enabled' => 1, 'position' => 53, 'notnull' => 0, 'visible' => 1),
		'source_mode' => array('type' => 'varchar(16)', 'label' => 'PowerPlantPVReportSourceMode', 'enabled' => 1, 'position' => 60, 'notnull' => 1, 'visible' => 1, 'default' => 'contract'),
		'status' => array('type' => 'varchar(16)', 'label' => 'Status', 'enabled' => 1, 'position' => 70, 'notnull' => 1, 'visible' => 1, 'default' => self::STATUS_DRAFT),
		'fk_user_technical_sign' => array('type' => 'integer:User:user/class/user.class.php', 'label' => 'PowerPlantPVVisualTechnicalServiceSignature', 'enabled' => 1, 'position' => 71, 'notnull' => 0, 'visible' => 0),
		'date_technical_sign' => array('type' => 'datetime', 'label' => 'Date', 'enabled' => 1, 'position' => 72, 'notnull' => 0, 'visible' => 0),
		'fk_user_technician_sign' => array('type' => 'integer:User:user/class/user.class.php', 'label' => 'PowerPlantPVReportTechnicianSignature', 'enabled' => 1, 'position' => 74, 'notnull' => 0, 'visible' => 0),
		'date_technician_sign' => array('type' => 'datetime', 'label' => 'Date', 'enabled' => 1, 'position' => 75, 'notnull' => 0, 'visible' => 0),
		'technician_signer_name' => array('type' => 'varchar(255)', 'label' => 'Name', 'enabled' => 1, 'position' => 76, 'notnull' => 0, 'visible' => 0),
		'technical_signer_name' => array('type' => 'varchar(255)', 'label' => 'Name', 'enabled' => 1, 'position' => 73, 'notnull' => 0, 'visible' => 0),
		'date_creation' => array('type' => 'datetime', 'label' => 'DateCreation', 'enabled' => 1, 'position' => 500, 'notnull' => 0, 'visible' => -2),
		'tms' => array('type' => 'timestamp', 'label' => 'DateModification', 'enabled' => 1, 'position' => 501, 'notnull' => 0, 'visible' => -2),
		'fk_user_creat' => array('type' => 'integer:User:user/class/user.class.php', 'label' => 'UserAuthor', 'enabled' => 1, 'position' => 510, 'notnull' => 0, 'visible' => -2),
		'fk_user_modif' => array('type' => 'integer:User:user/class/user.class.php', 'label' => 'UserModif', 'enabled' => 1, 'position' => 511, 'notnull' => 0, 'visible' => -2),
		'import_key' => array('type' => 'varchar(14)', 'label' => 'ImportId', 'enabled' => 1, 'position' => 1000, 'notnull' => 0, 'visible' => -2),
	);

	public $fk_fichinter;
	public $fk_soc;
	public $fk_project;
	public $fk_intervention_nature;
	public $intervention_nature_code;
	public $intervention_nature_label;
	public $intervention_nature_label_en;
	public $fk_report_template;
	public $report_template_code;
	public $report_template_label;
	public $report_template_label_en;
	public $source_mode;
	public $status;
	public $fk_user_technical_sign;
	public $date_technical_sign;
	public $technical_signer_name;
	public $fk_user_technician_sign;
	public $date_technician_sign;
	public $technician_signer_name;

	/** Only a global administrator can act in either signing role by default. */
	public static function isGlobalAdministrator(User $actor): bool
	{
		return (int) $actor->id > 0 && empty($actor->socid) && !empty($actor->admin)
			&& (!isModEnabled('multicompany') || (isset($actor->entity) && (string) $actor->entity === '0'));
	}

	/** Check the actor on the authorized intervention, independently of the hierarchy. */
	public function canSignInternal(Fichinter $intervention, User $signer, string $role): bool
	{
		if ((int) $signer->id <= 0 || !empty($signer->socid) || (int) $intervention->id <= 0
			|| (int) $this->fk_fichinter !== (int) $intervention->id || (int) $this->entity <= 0
			|| (int) $this->entity !== (int) $intervention->entity) {
			return false;
		}
		$superadmin = self::isGlobalAdministrator($signer);
		if (!$superadmin && (!$signer->hasRight('ficheinter', 'lire') || !$signer->hasRight('powerplantpv', 'report', 'read'))) {
			return false;
		}
		if ($role === 'technical') {
			return empty($this->fk_user_technical_sign) && ($superadmin || $signer->hasRight('powerplantpv', 'report', 'sign_technical'))
				&& $this->technicalSignatureEnabled();
		}
		if ($role !== 'technician' || !empty($this->fk_user_technician_sign)) {
			return false;
		}
		if ($superadmin || $signer->hasRight('powerplantpv', 'report', 'write')) {
			return true;
		}
		// Preserve signing access for an assigned technician without report editing rights.
		return self::hasActiveContact($intervention, $signer, 'INTERVENING');
	}

	private static function hasActiveContact(Fichinter $intervention, User $actor, string $code): bool
	{
		$contacts = $intervention->liste_contact(4, 'internal', 0, $code);
		if (!is_array($contacts)) {
			return false;
		}
		foreach ($contacts as $contact) {
			if ((int) ($contact['id'] ?? 0) === (int) $actor->id && ($contact['code'] ?? '') === $code) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Add the authenticated actor to the authorized intervention in the caller's transaction.
	 * An explicit signature takes precedence over the actor's usual role.
	 * @return int 1 on success, 0 when not applicable, -1 on failure
	 */
	public static function assignInterventionActor(Fichinter $intervention, User $actor, string $operation): int
	{
		if ((int) $actor->id <= 0 || !empty($actor->socid)) {
			return 0;
		}
		// Fichinter::create() in v20 inserts the active entity without setting it on the trigger object.
		if ((int) $intervention->id <= 0 || ($operation !== 'FICHINTER_CREATE' && (int) $intervention->entity <= 0)) {
			return -1;
		}
		if ($operation === 'technician' || $operation === 'technical') {
			$technical = $operation === 'technical';
		} elseif (in_array($operation, array('save', 'FICHINTER_CREATE', 'FICHINTER_VALIDATE', 'FICHINTER_CLOSE'), true)) {
			$technical = self::isGlobalAdministrator($actor) || $actor->hasRight('powerplantpv', 'report', 'sign_technical');
			if (!$technical && $operation === 'FICHINTER_CLOSE') {
				return 0;
			}
		} else {
			return 0;
		}
		$code = $technical ? 'INTERREPFOLL' : 'INTERVENING';
		$result = $intervention->add_contact((int) $actor->id, $code, 'internal');
		if ($result === 0) {
			// Core returns zero both for a duplicate and for an unavailable dictionary entry.
			if (self::hasActiveContact($intervention, $actor, $code)) {
				return 1;
			}
			// A disabled contact type must not prevent a native intervention operation.
			if (str_starts_with($operation, 'FICHINTER_')) {
				dol_syslog(__METHOD__.' unavailable contact type '.$code.' for intervention '.((int) $intervention->id), LOG_WARNING);
				return 0;
			}
		}
		if ($result <= 0) {
			dol_syslog(__METHOD__.' '.$code.' assignment failed for intervention '.((int) $intervention->id), LOG_ERR);
			return -1;
		}
		return 1;
	}

	/**
	 * Read the native signature state, including in v20 where Fichinter::fetch() does not load it.
	 * A signing transaction locks the intervention before updating the report.
	 * @return object{signed_status: int|string|null, fk_statut: int|string, last_main_doc: ?string}|null
	 */
	public function readInterventionSignatureState(Fichinter $intervention, bool $lock = false): ?object
	{
		$sql = "SELECT signed_status, fk_statut, last_main_doc FROM ".$this->db->prefix()."fichinter";
		$sql .= " WHERE rowid = ".((int) $intervention->id)." AND entity = ".((int) $intervention->entity);
		if ($lock) {
			$sql .= " FOR UPDATE";
		}
		$result = $this->db->query($sql);
		if (!$result) {
			return null;
		}
		$row = $this->db->fetch_object($result);
		$this->db->free($result);

		return is_object($row) ? $row : null;
	}

	/**
	 * Derive the native signed_status from the existing third-party status and the report's internal signatures.
	 * @param array<string,int> $statuses Native signature statuses for the active core
	 */
	public static function resolveInterventionSignatureStatus(array $statuses, int $currentStatus, bool $technicianSigned, bool $technicalRequired, bool $technicalSigned): int
	{
		$internallySigned = $technicianSigned && (!$technicalRequired || $technicalSigned);
		$receiverSigned = $currentStatus === $statuses['STATUS_SIGNED_RECEIVER']
			|| $currentStatus === ($statuses['STATUS_SIGNED_RECEIVER_ONLINE'] ?? -1);
		if ($internallySigned) {
			return $receiverSigned || $currentStatus === $statuses['STATUS_SIGNED_ALL']
				? $statuses['STATUS_SIGNED_ALL'] : $statuses['STATUS_SIGNED_SENDER'];
		}
		if ($currentStatus === $statuses['STATUS_SIGNED_SENDER']) {
			return $statuses['STATUS_NO_SIGNATURE'];
		}
		if ($currentStatus === $statuses['STATUS_SIGNED_ALL']) {
			return $statuses['STATUS_SIGNED_RECEIVER_ONLINE'] ?? $statuses['STATUS_SIGNED_RECEIVER'];
		}

		return $currentStatus;
	}

	/** @return array<string,int> Native signature status names and values. */
	public static function interventionSignatureStatuses(): array
	{
		if (property_exists(Fichinter::class, 'SIGNED_STATUSES')) {
			return Fichinter::$SIGNED_STATUSES;
		}

		return array(
			'STATUS_NO_SIGNATURE' => (int) constant('Fichinter::STATUS_NO_SIGNATURE'),
			'STATUS_SIGNED_SENDER' => (int) constant('Fichinter::STATUS_SIGNED_SENDER'),
			'STATUS_SIGNED_RECEIVER' => (int) constant('Fichinter::STATUS_SIGNED_RECEIVER'),
			'STATUS_SIGNED_ALL' => (int) constant('Fichinter::STATUS_SIGNED_ALL'),
		);
	}

	/**
	 * Synchronize a finalized maintenance report within the caller's intervention transaction.
	 * @return int 1 on persisted state, 0 when the intervention has no finalized report, -1 on error
	 */
	public function synchronizeInterventionSignature(Fichinter $intervention, User $user, int $observedStatus): int
	{
		$sql = "SELECT rowid, entity, fk_user_technician_sign, fk_user_technical_sign FROM ".$this->db->prefix().$this->table_element;
		$sql .= " WHERE fk_fichinter = ".((int) $intervention->id)." AND entity = ".((int) $intervention->entity);
		$sql .= " AND status = '".self::STATUS_SAVED."' ORDER BY rowid DESC";
		$sql .= $this->db->plimit(1)." FOR UPDATE";
		$result = $this->db->query($sql);
		if (!$result) {
			return -1;
		}
		$row = $this->db->fetch_object($result);
		$this->db->free($result);
		if (!is_object($row)) {
			return 0;
		}
		$this->entity = (int) $row->entity;
		$nextStatus = self::resolveInterventionSignatureStatus(
			self::interventionSignatureStatuses(),
			$observedStatus,
			(int) $row->fk_user_technician_sign > 0,
			$this->technicalSignatureEnabled(),
			(int) $row->fk_user_technical_sign > 0
		);
		if ($nextStatus !== (int) $intervention->signed_status) {
			$lifecycleStatus = (int) $intervention->status;
			$context = $intervention->context;
			$oldCopy = $intervention->oldcopy;
			$result = $intervention->setSignedStatus($user, $nextStatus, 1);
			$intervention->status = $lifecycleStatus;
			$intervention->context = $context;
			$intervention->oldcopy = $oldCopy;
			if ($result <= 0) {
				return -1;
			}
		}
		$intervention->signed_status = $nextStatus;

		return 1;
	}

	/** Whether the native status includes a signature from the third party. */
	public static function interventionSignedByThirdParty(int $status): bool
	{
		$statuses = self::interventionSignatureStatuses();

		return $status === $statuses['STATUS_SIGNED_RECEIVER'] || $status === $statuses['STATUS_SIGNED_ALL']
			|| $status === ($statuses['STATUS_SIGNED_RECEIVER_ONLINE'] ?? -1);
	}

	/**
	 * Reserve the client slot inside the PDF transaction, even for an already open public link.
	 * @return int 1 reserved, 0 outside finalized reports, -2 already signed, -1 database failure
	 */
	public function reserveClientSignature(Fichinter $intervention): int
	{
		$state = $this->readInterventionSignatureState($intervention, true);
		if (!$state) {
			return -1;
		}
		$sql = "SELECT rowid FROM ".$this->db->prefix().$this->table_element;
		$sql .= " WHERE fk_fichinter = ".((int) $intervention->id)." AND entity = ".((int) $intervention->entity);
		$sql .= " AND status = '".self::STATUS_SAVED."'".$this->db->plimit(1)." FOR UPDATE";
		$result = $this->db->query($sql);
		if (!$result) {
			return -1;
		}
		$row = $this->db->fetch_object($result);
		$this->db->free($result);
		if (!is_object($row)) {
			return 0;
		}
		$intervention->signed_status = (int) $state->signed_status;
		return self::interventionSignedByThirdParty((int) $state->signed_status) ? -2 : 1;
	}

	/** Store the drawing and signer on the same finalized report revision. */
	public function signDrawn(Fichinter $intervention, User $signer, string $role, string $name, string $drawing): int
	{
		require_once __DIR__.'/../lib/powerplantpv_reportsignature.lib.php';
		if (!$this->isSaved() || !in_array($role, powerplantpvReportSignatureRoles(), true)) {
			return -1;
		}
		if (!$this->canSignInternal($intervention, $signer, $role)) {
			return -1;
		}

		// The role is selected from a fixed list and is used in column names only.
		$signerColumn = 'fk_user_'.$role.'_sign';
		$sql = "UPDATE ".$this->db->prefix().$this->table_element;
		$sql .= " SET ".$signerColumn." = ".((int) $signer->id);
		$sql .= ", date_".$role."_sign = '".$this->db->idate(dol_now())."'";
		$sql .= ", ".$role."_signer_name = '".$this->db->escape(dol_substr($name, 0, 255))."'";
		$sql .= " WHERE rowid = ".((int) $this->id)." AND entity = ".((int) $this->entity);
		$sql .= " AND status = '".self::STATUS_SAVED."' AND ".$signerColumn." IS NULL";

		if ($this->db->begin() <= 0) {
			return -1;
		}
		$state = $this->readInterventionSignatureState($intervention, true);
		if ($state === null || (int) $state->fk_statut !== Fichinter::STATUS_VALIDATED) {
			$this->db->rollback();
			return -1;
		}
		$intervention->signed_status = (int) $state->signed_status;
		$intervention->last_main_doc = (string) $state->last_main_doc;
		$result = $this->db->query($sql);
		if (!$result || (int) $this->db->affected_rows($result) !== 1) {
			$this->db->rollback();
			return -1;
		}
		$path = powerplantpvReportSignaturePath((int) $this->entity, (int) $this->id, $role, true);
		if (self::assignInterventionActor($intervention, $signer, $role) < 0) {
			$this->error = 'PowerPlantPVInterventionActorFailed';
			$this->db->rollback();
			return -1;
		}
		if (!powerplantpvReportSignatureStore($drawing, $path)) {
			$this->db->rollback();
			return -1;
		}
		if ($this->synchronizeInterventionSignature($intervention, $signer, (int) $state->signed_status) <= 0
			|| $this->recordLifecycleEvent($intervention, $signer, 'signed') < 0
			|| $this->db->commit() <= 0) {
			$this->db->rollback();
			dol_delete_file($path, 1, 1, 1, null, false, 0);
			return -1;
		}

		return 1;
	}

	public function technicalSignatureEnabled(): bool
	{
		global $conf;
		if ((int) $this->entity === (int) $conf->entity) {
			return getDolGlobalInt('POWERPLANTPV_REPORT_PDF_TECHNICAL_SERVICE_SIGNATURE') > 0;
		}
		require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';

		return (int) dolibarr_get_const($this->db, 'POWERPLANTPV_REPORT_PDF_TECHNICAL_SERVICE_SIGNATURE', (int) $this->entity) > 0;
	}

	/** Record the signer's identity and date once for this finalized snapshot. */
	public function signAsTechnicalSupervisor($intervention, User $signer, string $signerName): int
	{
		if (!$this->isSaved() || !$this->canSignInternal($intervention, $signer, 'technical') || $this->db->begin() <= 0) {
			return -1;
		}
		$state = $this->readInterventionSignatureState($intervention, true);
		if (!$state || (int) $state->fk_statut !== Fichinter::STATUS_VALIDATED) {
			$this->db->rollback();
			return -1;
		}
		$id = (int) $this->id;
		$entity = (int) $this->entity;
		$now = dol_now();
		$sql = "UPDATE ".$this->db->prefix().$this->table_element;
		$sql .= " SET fk_user_technical_sign = ".((int) $signer->id).", date_technical_sign = '".$this->db->idate($now)."'";
		$sql .= ", technical_signer_name = '".$this->db->escape(dol_substr($signerName, 0, 255))."'";
		$sql .= " WHERE rowid = ".$id." AND entity = ".$entity;
		$sql .= " AND status = '".self::STATUS_SAVED."' AND fk_user_technical_sign IS NULL";
		$result = $this->db->query($sql);

		if (!$result || (int) $this->db->affected_rows($result) !== 1
			|| self::assignInterventionActor($intervention, $signer, 'technical') < 0 || $this->db->commit() <= 0) {
			$this->db->rollback();
			return -1;
		}
		return 1;
	}

	/** Check the technical signature under a database lock within a report edit transaction. */
	public function lockUnsignedForEdit(bool $requireDraft = false): bool
	{
		$sql = "SELECT fk_user_technical_sign, fk_user_technician_sign, status FROM ".$this->db->prefix().$this->table_element;
		$sql .= " WHERE rowid = ".((int) $this->id)." AND entity = ".((int) $this->entity)." FOR UPDATE";
		$result = $this->db->query($sql);
		if (!$result) {
			return false;
		}
		$row = $this->db->fetch_object($result);
		$this->db->free($result);

		return is_object($row) && empty($row->fk_user_technical_sign) && empty($row->fk_user_technician_sign)
			&& (!$requireDraft || $row->status === self::STATUS_DRAFT);
	}

	/**
	 * Fetch report by intervention.
	 *
	 * @param	int	$interventionId	Intervention id
	 * @return	int					>0 if found, 0 if not found, <0 on error
	 */
	public function fetchByIntervention($interventionId)
	{
		$interventionId = (int) $interventionId;
		if ($interventionId <= 0) {
			return 0;
		}

		$sql = "SELECT rowid";
		$sql .= " FROM ".$this->db->prefix().$this->table_element;
		$sql .= " WHERE fk_fichinter = ".$interventionId;
		$sql .= " AND entity IN (".$this->db->sanitize(getEntity('fichinter')).")";
		$sql .= " ORDER BY rowid DESC";
		$sql .= " LIMIT 1";

		$resql = $this->db->query($sql);
		if (!$resql) {
			$this->setError($this->db->lasterror());
			return -1;
		}
		$obj = $this->db->fetch_object($resql);
		$this->db->free($resql);
		if (!is_object($obj)) {
			return 0;
		}

		return $this->fetch((int) $obj->rowid);
	}

	/**
	 * Return true when status is saved.
	 *
	 * @return	bool	True if saved
	 */
	public function isSaved()
	{
		return (string) $this->status === self::STATUS_SAVED;
	}
}
