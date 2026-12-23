<?php
/* Copyright (C) 2026 Pierre Ardoin <developpeur@lesmetiersdubatiment.fr>
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

require_once DOL_DOCUMENT_ROOT.'/core/triggers/dolibarrtriggers.class.php';

/** Prepare the ticket before Dolibarr's priority 50 TicketEmail trigger. */
class InterfacePowerPlantPVTicketLabels extends DolibarrTriggers
{
	public function __construct(DoliDB $db)
	{
		parent::__construct($db);
		$this->description = 'Prepare power plant and dictionary labels for native ticket emails';
		$this->version = self::VERSIONS['prod'];
		$this->picto = 'fa-sun';
	}

	/**
	 * @param string    $action Native event
	 * @param object    $object Object triggering the event
	 * @param User      $user   Acting user
	 * @param Translate $langs Language used by TicketEmail
	 * @param Conf      $conf  Dolibarr configuration
	 * @return int Always neutral, no writes or mail delivery
	 */
	public function runTrigger($action, $object, User $user, Translate $langs, Conf $conf)
	{
		if (($action !== 'TICKET_CREATE' && $action !== 'TICKET_ASSIGNED') || !($object instanceof Ticket)
			|| !isModEnabled('powerplantpv') || !isModEnabled('ticket')) {
			return 0;
		}

		$key = 'options_powerplantpv_powerplant';
		if (!is_array($object->array_options) || !array_key_exists($key, $object->array_options)) {
			return 0;
		}

		// TicketEmail translates the full option key and prints even empty values.
		$value = $object->array_options[$key];
		if ($value === null || (is_scalar($value) && in_array(trim((string) $value), array('', '0', '-1'), true))) {
			unset($object->array_options[$key]);
		}
		$langs->loadLangs(array('ticket', 'powerplantpv@powerplantpv'));

		// Creation can supply raw dictionary labels. Use the same keys as Ticket::fetch().
		foreach (array('type' => 'TicketTypeShort', 'category' => 'TicketCategoryShort', 'severity' => 'TicketSeverityShort') as $field => $prefix) {
			$code = $object->{$field.'_code'} ?? '';
			if (!is_string($code) || $code === '') {
				continue;
			}
			$translationKey = $prefix.$code;
			$label = $langs->trans($translationKey);
			if ($label !== $translationKey && $label !== '') {
				$object->{$field.'_label'} = $label;
			}
		}

		return 0;
	}
}
