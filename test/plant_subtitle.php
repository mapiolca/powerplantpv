<?php
/* Copyright (C) 2026 Pierre Ardoin <developpeur@lesmetiersdubatiment.fr>
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

// CLI arguments: Dolibarr htdocs path and simulated version. Use the actual core HTML escaping function.
if (PHP_SAPI !== 'cli' || empty($argv[2]) || !is_file($argv[1].'/core/lib/functions.lib.php')) {
	exit(1);
}
define('DOL_DOCUMENT_ROOT', realpath($argv[1]));
define('DOL_VERSION', $argv[2]);
$conf = (object) array('file' => (object) array('dol_document_root' => array('main' => DOL_DOCUMENT_ROOT)));
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions.lib.php';
if (!function_exists('dol_escape_htmltag')) {
	require_once DOL_DOCUMENT_ROOT.'/core/lib/html.lib.php';
}
require_once dirname(__DIR__).'/class/powerplantpvcompatibility.class.php';
require_once dirname(__DIR__).'/lib/powerplantpv_powerplant.lib.php';

if (powerplantListSubtitle('Plant', true) !== '' || powerplantListSubtitle('   ') !== '' || powerplantListSubtitle('') !== '') {
	throw new RuntimeException('Unexpected duplicate or empty line');
}
$html = powerplantListSubtitle('Été "A" & <B>');
if ((int) DOL_VERSION < 24) {
	if ($html !== '') {
		throw new RuntimeException('Unexpected subtitle before Dolibarr 24');
	}
} else {
	$style = in_array(DOL_VERSION, array('24.0.0', '24.0.1'), true) ? 'small opacitymedium' : 'spantitle';
	$text = '&Eacute;t&eacute; &quot;A&quot; &amp; &lt;B&gt;';
	if (!str_contains($html, 'title="'.$text.'"') || !str_contains($html, '<span class="'.$style.'">'.$text.'</span>')
		|| !str_contains(powerplantListSubtitle('0'), '>0</span>')) {
		throw new RuntimeException('Invalid subtitle or tooltip: '.$html);
	}
}
echo DOL_VERSION." OK\n";
