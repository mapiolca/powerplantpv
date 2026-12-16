<?php
/* Copyright (C) 2026		Pierre Ardoin				<developpeur@lesmetiersdubatiment.fr> */

dol_include_once('/powerplantpv/core/modules/attestation/doc/pdf_attestation_base.modules.php');

/**
 * Dynamic inverter bridage attestation PDF.
 */
class pdf_attestation_bridage_dynamique extends pdf_attestation_base
{
	public function __construct($db)
	{
		parent::__construct($db);
		$this->setModelTranslationKeys('AttestationPdfModelBridageDynamiqueName', 'AttestationPdfModelBridageDynamiqueDescription');
		$this->titleKey = 'AttestationTypeBridageDynamiqueOnduleur';
	}

	/**
	 * Render dynamic inverter bridage attestation body.
	 *
	 * @param	TCPDF|TCPDI				$pdf				PDF
	 * @param	PowerPlantPVAttestation	$object				Attestation
	 * @param	Translate				$outputlangs		Output lang
	 * @param	int						$defaultFontSize	Default font size
	 * @return	void
	 */
	protected function renderBody($pdf, $object, $outputlangs, $defaultFontSize)
	{
		$derivedData = powerplantpvAttestationGetDerivedData($object, $outputlangs);
		$powerplant = $this->fetchPowerPlant($object);
		$producerName = $this->fetchProducerName($object);
		$maxExportPower = $this->formatPower($object->max_export_power_kw, 'kW');
		$attestationDate = !empty($object->date_attestation) ? dol_print_date($object->date_attestation, 'day', 'tzuser', $outputlangs) : '';

		$pdf->SetFont('', '', $defaultFontSize);
		$this->renderParagraphWithStyledNotProvided($pdf, $outputlangs, $outputlangs->transnoentities(
			'AttestationDynamicIntro',
			$this->valueOrNotProvided($derivedData['writer_name'], $outputlangs),
			$this->valueOrNotProvided($derivedData['installer_name'], $outputlangs),
			$this->valueOrNotProvided($derivedData['installer_siret'], $outputlangs)
		), 0, 5, 0, 'L');

		$pdf->Ln(4);
		$this->renderSectionTitle($pdf, $outputlangs, 'AttestationDynamicInstallationTitle', $defaultFontSize);
		$this->renderInfoTable($pdf, $outputlangs, $defaultFontSize, array(
			array('AttestationDynamicProducer', $this->valueOrNotProvided($producerName, $outputlangs)),
			array('AttestationDynamicSiteAddress', $this->valueOrNotProvided($derivedData['site_full_address'], $outputlangs)),
			array('AttestationDynamicPrmPdlReference', $this->valueOrNotProvided($this->getPowerPlantValue($powerplant, 'prm_pdl_number'), $outputlangs)),
			array('AttestationDynamicConnectionRequestReference', $this->valueOrNotProvided($this->getPowerPlantValue($powerplant, 'connection_request_number'), $outputlangs)),
			...$this->getCurtailmentPowerRows($powerplant, $object, $outputlangs),
			array('AttestationDynamicAuthorizedMaxInjectionPower', $this->valueOrNotProvided($maxExportPower, $outputlangs)),
		));

		$pdf->Ln(4);
		$pdf->SetFont('', '', $defaultFontSize);
		$pdf->MultiCell(0, 5, $outputlangs->convToOutputCharset($outputlangs->transnoentities('AttestationDynamicLimitText')), 0, 'L');
		$pdf->Ln(2);
		$pdf->SetFillColor(245, 245, 245);
		$pdf->SetDrawColor(190, 190, 190);
		$pdf->SetFont('', 'B', $defaultFontSize + 2);
		$this->renderParagraphWithStyledNotProvided($pdf, $outputlangs, $outputlangs->transnoentities(
			'AttestationDynamicMaxInjectedPower',
			$this->valueOrNotProvided($maxExportPower, $outputlangs)
		), 0, 8, 1, 'C', true);
		$pdf->SetDrawColor(0, 0, 0);
		$pdf->SetFont('', '', $defaultFontSize);
		$pdf->Ln(2);
		$pdf->MultiCell(0, 5, $outputlangs->convToOutputCharset($outputlangs->transnoentities('AttestationDynamicMeasureControlText')), 0, 'L');

		$pdf->Ln(4);
		$this->renderSectionTitle($pdf, $outputlangs, 'AttestationDynamicEquipmentUsed', $defaultFontSize);
		$this->renderEquipmentTable($pdf, $object, $outputlangs, $defaultFontSize);

		$pdf->Ln(4);
		$this->renderSectionTitle($pdf, $outputlangs, 'AttestationDynamicChecksDone', $defaultFontSize);
		$this->renderBulletList($pdf, $outputlangs, array(
			'AttestationDynamicCheckMeasureDirection',
			'AttestationDynamicCheckInverterCommunication',
			'AttestationDynamicCheckInjectionLimit',
			'AttestationDynamicCheckDynamicBridageTest',
		));

		$this->ensureSpace($pdf, $this->getFinalResultSignatureBlockHeight($pdf, $object, $outputlangs, $defaultFontSize, $derivedData, $attestationDate));
		$pdf->Ln(4);
		$this->renderSectionTitle($pdf, $outputlangs, 'AttestationDynamicResult', $defaultFontSize);
		$pdf->SetFont('', '', $defaultFontSize);
		$pdf->MultiCell(0, 5, $outputlangs->convToOutputCharset($outputlangs->transnoentities('AttestationDynamicResultText')), 0, 'L');

		$pdf->Ln(5);
		$this->renderParagraphWithStyledNotProvided($pdf, $outputlangs, $outputlangs->transnoentities(
			'AttestationDynamicDoneAt',
			$this->valueOrNotProvided($derivedData['place'], $outputlangs),
			$this->valueOrNotProvided($attestationDate, $outputlangs)
		), 0, 5, 0, 'L');

		$this->renderDynamicSignatureBlock($pdf, $object, $outputlangs, $defaultFontSize, $derivedData);
	}

	/**
	 * Render a section title.
	 *
	 * @param	TCPDF|TCPDI	$pdf			PDF
	 * @param	Translate	$outputlangs	Output lang
	 * @param	string		$key			Translation key
	 * @param	int			$fontSize		Font size
	 * @return	void
	 */
	protected function renderSectionTitle($pdf, $outputlangs, $key, $fontSize)
	{
		$pdf->SetFont('', 'B', $fontSize + 1);
		$pdf->MultiCell(0, 6, $outputlangs->convToOutputCharset($outputlangs->transnoentities($key)), 0, 'L');
		$pdf->SetFont('', '', $fontSize);
	}

	/**
	 * Render a translated bullet list.
	 *
	 * @param	TCPDF|TCPDI			$pdf			PDF
	 * @param	Translate			$outputlangs	Output lang
	 * @param	array<int,string>	$keys			Translation keys
	 * @return	void
	 */
	protected function renderBulletList($pdf, $outputlangs, $keys)
	{
		foreach ($keys as $key) {
			$pdf->MultiCell(0, 5, $outputlangs->convToOutputCharset('- '.$outputlangs->transnoentities($key)), 0, 'L');
		}
	}

	/**
	 * Return the height required to keep result, date/place and signature boxes on one page.
	 *
	 * @param	TCPDF|TCPDI					$pdf				PDF
	 * @param	PowerPlantPVAttestation		$object				Attestation
	 * @param	Translate					$outputlangs		Output lang
	 * @param	int							$defaultFontSize	Default font size
	 * @param	array<string,mixed>			$derivedData		Derived data
	 * @param	string						$attestationDate	Attestation date
	 * @return	float											Required height
	 */
	protected function getFinalResultSignatureBlockHeight($pdf, $object, $outputlangs, $defaultFontSize, $derivedData, $attestationDate)
	{
		$contentWidth = $this->page_largeur - $this->marge_gauche - $this->marge_droite;
		$height = 4 + 6; // Spacing and result title.

		$resultText = $outputlangs->convToOutputCharset($outputlangs->transnoentities('AttestationDynamicResultText'));
		$doneAtText = $outputlangs->convToOutputCharset($outputlangs->transnoentities(
			'AttestationDynamicDoneAt',
			$this->valueOrNotProvided($derivedData['place'], $outputlangs),
			$this->valueOrNotProvided($attestationDate, $outputlangs)
		));

		$pdf->SetFont('', '', $defaultFontSize);
		if (method_exists($pdf, 'getStringHeight')) {
			$height += max(5, $pdf->getStringHeight($contentWidth, $resultText));
			$height += 5;
			$height += max(5, $pdf->getStringHeight($contentWidth, $doneAtText));
		} else {
			$height += 5 * (substr_count($resultText, "\n") + 1);
			$height += 5;
			$height += 5 * (substr_count($doneAtText, "\n") + 1);
		}

		$height += 6 + 5 + 4 + 1 + 20 + 2; // Signature block spacing, labels, signer line, boxes and trailing spacing.
		if (!empty($object->date_signature)) {
			$height += 5;
		}

		return $height + 4;
	}

	/**
	 * Render section rows as a native-looking PDF table.
	 *
	 * @param	TCPDF|TCPDI							$pdf				PDF
	 * @param	Translate							$outputlangs		Output lang
	 * @param	int									$defaultFontSize	Default font size
	 * @param	array<int,array{0:string,1:string}>	$rows				Rows
	 * @param	float $labelWidth Label column width in millimetres
	 * @return	void
	 */
	protected function renderInfoTable($pdf, $outputlangs, $defaultFontSize, $rows, $labelWidth = 62)
	{
		$valueWidth = $this->page_largeur - $this->marge_gauche - $this->marge_droite - $labelWidth;
		$fontSize = max($defaultFontSize - 1, 7);

		foreach ($rows as $row) {
			$this->renderInfoTableRow($pdf, $outputlangs, array($labelWidth, $valueWidth), $row[0], $row[1], $fontSize);
		}
		$pdf->Ln(2);
	}

	/**
	 * Render a multiline table row.
	 *
	 * @param	TCPDF|TCPDI			$pdf			PDF
	 * @param	Translate			$outputlangs	Output lang
	 * @param	array<int,float>	$widths			Column widths
	 * @param	string				$labelKey		Translation key
	 * @param	string				$value			Value
	 * @param	int					$fontSize		Font size
	 * @return	void
	 */
	protected function renderInfoTableRow($pdf, $outputlangs, $widths, $labelKey, $value, $fontSize)
	{
		$label = $outputlangs->convToOutputCharset($outputlangs->transnoentities($labelKey));
		$text = $outputlangs->convToOutputCharset((string) $value);
		$lineHeight = 4;
		$cellPadding = 2;
		$verticalPadding = $this->centerTableCells ? 4 : $cellPadding;
		$height = $this->centerTableCells ? 7.5 : 6;
		if (method_exists($pdf, 'getStringHeight')) {
			$pdf->SetFont('', 'B', $fontSize);
			$height = max($height, $pdf->getStringHeight(max($widths[0] - $cellPadding, 1), $label) + $verticalPadding);
			$pdf->SetFont('', '', $fontSize);
			$height = max($height, $pdf->getStringHeight(max($widths[1] - $cellPadding, 1), $text) + $verticalPadding);
		} else {
			$height = max($height, $lineHeight * (max(substr_count((string) $label, "\n"), substr_count((string) $value, "\n")) + 1) + $cellPadding);
		}
		$this->ensureSpace($pdf, $height + 2);

		$x = $this->marge_gauche;
		$y = $pdf->GetY();
		$pdf->SetDrawColor(190, 190, 190);
		$pdf->SetFillColor(245, 245, 245);
		$pdf->Rect($x, $y, $widths[0], $height, 'DF');
		$pdf->Rect($x + $widths[0], $y, $widths[1], $height, 'D');

		$pdf->SetFont('', 'B', $fontSize);
		$this->renderTableCellText($pdf, $widths[0] - 2, $height, $label, $x + 1, $y);
		$x += $widths[0];

		$this->setPdfTextStyleForValue($pdf, $value, $outputlangs, $fontSize);
		$this->renderTableCellText($pdf, $widths[1] - 2, $height, $text, $x + 1, $y);
		$this->resetPdfTextStyle($pdf);
		$pdf->SetDrawColor(0, 0, 0);
		$pdf->SetY($y + $height);
	}

	/**
	 * Render equipment lines as a table.
	 *
	 * @param	TCPDF|TCPDI				$pdf				PDF
	 * @param	PowerPlantPVAttestation	$object				Attestation
	 * @param	Translate				$outputlangs		Output lang
	 * @param	int						$defaultFontSize	Default font size
	 * @return	void
	 */
	protected function renderEquipmentTable($pdf, $object, $outputlangs, $defaultFontSize)
	{
		$tableWidth = $this->page_largeur - $this->marge_gauche - $this->marge_droite;
		$widths = array(36, 32, $tableWidth - 36 - 32 - 46, 46);
		$fontSize = max($defaultFontSize - 1, 7);

		$headerValues = array(
			$outputlangs->transnoentities('AttestationEquipmentCategory'),
			$outputlangs->transnoentities('Ref'),
			$outputlangs->transnoentities('Designation'),
			$outputlangs->transnoentities('PowerPlantSerialNumber'),
		);

		$bodyRows = array();
		if (empty($object->lines)) {
			$bodyRows[] = array(
				'widths' => array($tableWidth),
				'values' => array($outputlangs->transnoentities('None')),
			);
		} else {
			foreach ($object->lines as $line) {
				$equipment = powerplantpvAttestationResolveEquipmentLine($line, $outputlangs);
				$bodyRows[] = array(
					'widths' => $widths,
					'values' => array(
						$this->valueOrNotProvided($equipment['category'], $outputlangs),
						$this->valueOrNotProvided($equipment['product_ref'], $outputlangs),
						$this->valueOrNotProvided($equipment['designation'], $outputlangs),
						$this->valueOrNotProvided($equipment['serial_number'], $outputlangs),
					),
				);
			}
		}

		$headerStyles = array('B', 'B', 'B', 'B');
		$headerHeight = $this->getTableRowHeight($pdf, $outputlangs, $widths, $headerValues, $fontSize, $headerStyles);
		$firstRowHeight = $this->getTableRowHeight($pdf, $outputlangs, $bodyRows[0]['widths'], $bodyRows[0]['values'], $fontSize);
		$renderHeader = function () use ($pdf, $outputlangs, $widths, $headerValues, $fontSize, $headerStyles) {
			$this->renderEquipmentTableRow($pdf, $outputlangs, $widths, $headerValues, $fontSize, $headerStyles, true);
		};

		$this->ensureTableHeaderWithFirstRow($pdf, $headerHeight, $firstRowHeight);
		$renderHeader();
		foreach ($bodyRows as $row) {
			$rowHeight = $this->getTableRowHeight($pdf, $outputlangs, $row['widths'], $row['values'], $fontSize);
			$this->repeatTableHeaderIfRowDoesNotFit($pdf, $rowHeight, $headerHeight, $renderHeader);
			$this->renderEquipmentTableRow($pdf, $outputlangs, $row['widths'], $row['values'], $fontSize, array(), false, false);
		}
		$pdf->Ln(2);
	}

	/**
	 * Render a table row with a height based on the tallest cell.
	 *
	 * @param	TCPDF|TCPDI			$pdf			PDF
	 * @param	Translate			$outputlangs	Output lang
	 * @param	array<int,float>	$widths			Column widths
	 * @param	array<int,string>	$values			Cell values
	 * @param	int					$fontSize		Font size
	 * @param	array<int,string>	$styles			Column font styles
	 * @param	bool				$fill			Fill row
	 * @param	bool				$checkSpace		Check available space
	 * @return	void
	 */
	protected function renderEquipmentTableRow($pdf, $outputlangs, $widths, $values, $fontSize, $styles = array(), $fill = false, $checkSpace = true)
	{
		$this->renderPdfTableRow($pdf, $outputlangs, $widths, $values, $fontSize, $styles, $fill, $checkSpace);
	}

	/**
	 * Render signature and company stamp boxes.
	 *
	 * @param	TCPDF|TCPDI				$pdf				PDF
	 * @param	PowerPlantPVAttestation	$object				Attestation
	 * @param	Translate				$outputlangs		Output lang
	 * @param	int						$defaultFontSize	Default font size
	 * @param	array<string,mixed>		$derivedData		Derived data
	 * @return	void
	 */
	protected function renderDynamicSignatureBlock($pdf, $object, $outputlangs, $defaultFontSize, $derivedData)
	{
		$pdf->Ln(6);
		$this->renderNativeSignatureStampBoxes($pdf, $object, $outputlangs, $defaultFontSize, $derivedData, 'AttestationDynamicCompanySeal');

		if (!empty($object->date_signature)) {
			$pdf->SetFont('', '', $defaultFontSize - 1);
			$pdf->MultiCell(0, 5, $outputlangs->convToOutputCharset($outputlangs->transnoentities(
				'AttestationSignedOn',
				dol_print_date($object->date_signature, 'dayhour', 'tzuser', $outputlangs)
			)), 0, 'L');
		}
	}

	/**
	 * Fetch linked power plant.
	 *
	 * @param	PowerPlantPVAttestation	$object	Attestation
	 * @return	PowerPlant|null				Power plant
	 */
	protected function fetchPowerPlant($object)
	{
		if (empty($object->fk_powerplant)) {
			return null;
		}
		dol_include_once('/powerplantpv/class/powerplant.class.php');
		$powerplant = new PowerPlant($this->db);
		if ($powerplant->fetch((int) $object->fk_powerplant) <= 0) {
			return null;
		}

		return $powerplant;
	}

	/**
	 * Fetch linked producer name.
	 *
	 * @param	PowerPlantPVAttestation	$object	Attestation
	 * @return	string							Producer name
	 */
	protected function fetchProducerName($object)
	{
		if (empty($object->fk_soc)) {
			return '';
		}
		require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';
		$thirdparty = new Societe($this->db);
		if ($thirdparty->fetch((int) $object->fk_soc) <= 0) {
			return '';
		}

		if (!empty($thirdparty->name)) {
			return (string) $thirdparty->name;
		}
		if (!empty($thirdparty->nom)) {
			return (string) $thirdparty->nom;
		}

		return '';
	}

	/**
	 * Get a power plant property value.
	 *
	 * @param	PowerPlant|null	$powerplant	Power plant
	 * @param	string			$key		Property
	 * @return	mixed						Value
	 */
	protected function getPowerPlantValue($powerplant, $key)
	{
		if (!is_object($powerplant) || !isset($powerplant->{$key})) {
			return '';
		}

		return $powerplant->{$key};
	}

	/**
	 * Format a numeric power value with its unit.
	 *
	 * @param	mixed	$value	Value
	 * @param	string	$unit	Unit
	 * @return	string			Formatted value
	 */
	protected function formatPower($value, $unit)
	{
		if ($value === null || $value === '') {
			return '';
		}

		return price($value).' '.$unit;
	}

	/**
	 * Build the power rows shared by the static and dynamic curtailment attestations.
	 *
	 * @param PowerPlant|null $powerplant Power plant
	 * @param PowerPlantPVAttestation $object Attestation
	 * @param Translate $outputlangs Output language
	 * @return list<array{string, string}>
	 */
	protected function getCurtailmentPowerRows($powerplant, $object, $outputlangs)
	{
		$peakPower = $this->getPowerPlantValue($powerplant, 'installed_power');
		$inverterPower = $this->getInverterPower($object, 'max_power_kw');
		$declaredPower = '';
		$powerLabel = 'AttestationCurtailmentDeclaredPower';
		$dossierPower = $object->declared_installed_power ?? null;
		$dossierUnit = $object->declared_installed_power_unit ?? null;
		if ($dossierPower !== null && $dossierPower !== '') {
			// Copy the actual dossier value without converting units or rounding it again.
			if (is_numeric($dossierPower) && (float) $dossierPower > 0 && in_array($dossierUnit, array('kVA', 'kW'), true)) {
				$declaredPower = $this->formatPower($dossierPower, $dossierUnit);
			}
		} else {
			// Enedis-FOR-RAC_22E: distinguish contractual injection power from the editable export limit.
			$connectionPower = $this->getPowerPlantValue($powerplant, 'connection_contract_power');
			if (is_numeric($connectionPower) && (float) $connectionPower > 0 && (float) $connectionPower <= 36
				&& in_array($dossierUnit, array(null, '', 'kVA'), true)
				&& is_numeric($peakPower) && (float) $peakPower > 0) {
				$nominalPower = $this->getInverterPower($object, 'nominal_power_kw');
				if ($nominalPower !== '' && $nominalPower > 0) {
					$declaredPower = $this->formatPower(min((float) $peakPower, $nominalPower), 'kVA');
				}
			} elseif (is_numeric($connectionPower) && (float) $connectionPower > 36
				&& is_object($powerplant) && is_numeric($peakPower) && (float) $peakPower > 0
				&& $inverterPower !== '' && $inverterPower > 0
				&& in_array($dossierUnit, array(null, '', 'kVA', 'kW'), true)) {
				$installed = $this->largePlantPower($powerplant, $object, (float) $peakPower, $inverterPower);
				if ($installed !== null) {
					// Enedis-MOP-RES_089E §3.4: round the sum once, ignoring binary noise (8 decimals in W).
					$powerLabel = $installed['label'];
					$declaredPower = $this->formatPower(ceil(round($installed['power'], 11)), $dossierUnit ?: 'kW');
				}
			}
		}

		return array(
			array('AttestationCurtailmentPeakPower', $this->valueOrNotProvided($this->formatPower($peakPower, 'kWc'), $outputlangs)),
			array('AttestationCurtailmentMaxInverterPower', $this->valueOrNotProvided($this->formatPower($inverterPower, 'kW'), $outputlangs)),
			array($powerLabel, $this->valueOrNotProvided($declaredPower, $outputlangs)),
		);
	}

	/**
	 * Use connected strings only when they account for the whole array and every inverter.
	 * The minimum of totals is an upper bound, not a declaration. A failed read is not missing wiring.
	 *
	 * @param PowerPlant $plant
	 * @param PowerPlantPVAttestation $object
	 * @return array{label:string,power:float}|null
	 */
	private function largePlantPower($plant, $object, float $peak, float $maximum): ?array
	{
		global $db, $user;

		$estimate = array('label' => 'AttestationCurtailmentEstimatedPower', 'power' => min($peak, $maximum));
		$limits = array();
		$count = 0;
		foreach ($object->lines as $line) {
			$equipment = powerplantpvAttestationResolveEquipmentLine($line);
			if ($equipment['equipment_type'] !== 'INVERTER') {
				continue;
			}
			if (!is_numeric($equipment['max_power_kw']) || (float) $equipment['max_power_kw'] <= 0) {
				return null;
			}
			$count++;
			$limits[(int) $line->fk_powerplant_line] = (float) $equipment['max_power_kw'];
		}
		if ($count === 1) {
			return array('label' => 'AttestationCurtailmentCalculatedPower', 'power' => min($peak, $maximum));
		}
		// A shared composition line cannot identify each physical inverter.
		if (count($limits) !== $count || isset($limits[0])) {
			return $estimate;
		}

		$plantId = (int) $plant->id;
		$entity = (int) $plant->entity;
		if ($plantId <= 0 || $plantId !== (int) $object->fk_powerplant || $entity <= 0) {
			return null;
		}
		if (!is_object($user) || !$user->hasRight('powerplantpv', 'powerplant', 'read')) {
			return $estimate;
		}
		require_once DOL_DOCUMENT_ROOT.'/core/lib/security.lib.php';
		if (!checkUserAccessToObject($user, array('powerplantpv'), $plant, 'powerplantpv_powerplant&powerplant', '', 'fk_soc')) {
			return $estimate;
		}
		$sql = "SELECT s.fk_inverter, s.module_count, CASE WHEN s.fk_product IS NOT NULL THEN panel.pmax ELSE s.module_power END AS module_power";
		$sql .= " FROM ".$db->prefix()."powerplantpv_equipment_string s";
		$sql .= " LEFT JOIN ".$db->prefix()."product p ON p.rowid = s.fk_product AND p.entity IN (".$db->sanitize(getEntity('product')).")";
		$sql .= " LEFT JOIN ".$db->prefix()."powerplantpv_product_pvpanel panel ON panel.fk_product = p.rowid AND panel.entity = p.entity";
		$sql .= " WHERE s.fk_powerplant = ".$plantId." AND s.entity = ".$entity." AND s.is_connected = 1";
		$sql .= " AND s.entity IN (".$db->sanitize(getEntity('powerplant')).")";
		$result = $db->query($sql);
		if (!$result) {
			return null;
		}
		$peaks = array();
		while (is_object($row = $db->fetch_object($result))) {
			$id = (int) $row->fk_inverter;
			if (!isset($limits[$id]) || (int) $row->module_count <= 0 || (float) $row->module_power <= 0) {
				$db->free($result);
				return $estimate;
			}
			$peaks[$id] = ($peaks[$id] ?? 0.0) + (int) $row->module_count * (float) $row->module_power / 1000;
		}
		$db->free($result);
		if (count($peaks) !== count($limits) || round(array_sum($peaks), 8) !== round($peak, 8)) {
			return $estimate;
		}
		$total = 0.0;
		foreach ($peaks as $id => $power) {
			$total += min($power, $limits[$id]);
		}
		return array('label' => 'AttestationCurtailmentCalculatedPower', 'power' => $total);
	}

	/**
	 * Sum the requested inverter power from equipment lines. An incomplete total is unavailable.
	 *
	 * @param PowerPlantPVAttestation $object Attestation
	 * @param 'apparent_power_kva'|'max_power_kw'|'nominal_power_kw' $powerKey Equipment power characteristic to sum
	 * @return float|'' Total in kVA or kW, or empty string
	 */
	protected function getInverterPower($object, $powerKey = 'apparent_power_kva')
	{
		$total = 0;
		$found = 0;
		if (empty($object->lines)) {
			return '';
		}
		foreach ($object->lines as $line) {
			$equipment = powerplantpvAttestationResolveEquipmentLine($line);
			if ((string) $equipment['equipment_type'] === '') {
				// Unresolved equipment must not silently reduce the declared total.
				return '';
			}
			if ((string) $equipment['equipment_type'] !== 'INVERTER') {
				continue;
			}
			if (!is_numeric($equipment[$powerKey]) || ($powerKey === 'nominal_power_kw' && (float) $equipment[$powerKey] <= 0)) {
				return '';
			}
			$total += (float) $equipment[$powerKey];
			$found = 1;
		}

		return $found ? $total : '';
	}

	/**
	 * Format signer line.
	 *
	 * @param	array<string,mixed>	$derivedData	Derived data
	 * @param	Translate			$outputlangs	Output lang
	 * @return	string								Signer
	 */
	protected function formatSigner($derivedData, $outputlangs)
	{
		$parts = array();
		if (!empty($derivedData['writer_name'])) {
			$parts[] = (string) $derivedData['writer_name'];
		}
		if (!empty($derivedData['writer_function'])) {
			$parts[] = (string) $derivedData['writer_function'];
		}

		return $this->valueOrNotProvided(implode(' / ', $parts), $outputlangs);
	}

	/**
	 * Return a printable value or translated fallback.
	 *
	 * @param	mixed		$value			Value
	 * @param	Translate	$outputlangs	Output lang
	 * @return	string						Printable value
	 */
	protected function valueOrNotProvided($value, $outputlangs)
	{
		if ($value === null || $value === '') {
			return $outputlangs->transnoentities('AttestationDynamicNotProvided');
		}

		return (string) $value;
	}
}
