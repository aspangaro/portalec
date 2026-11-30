<?php
/* Copyright (C) 2026 Alexandre Spangaro <alexandre@inovea-conseil.com>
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
 * \file		admin/setup.php
 * \ingroup	dolicomptaexpert
 * \brief		Setup page of the DoliCompta+ Expert portal (general parameters
 *				and numbering models of the client dossiers, like the invoice
 *				module setup)
 */

// Load Dolibarr environment
$res = 0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
}
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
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
// Try main.inc.php using relative path (works also when the module is into shared_custom)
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

require_once __DIR__.'/../core/modules/dolicomptaexpert/modules_dolicomptaexpert.php';

global $db, $langs, $user;

$langs->loadLangs(array('dolicomptaexpert@dolicomptaexpert', 'admin'));

if (!$user->admin && !$user->hasRight('dolicomptaexpert', 'setup')) {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');

/* Actions */

if ($action == 'update' && ($user->admin || $user->hasRight('dolicomptaexpert', 'setup'))) {
	$setupConstants = array(
		'DOLICOMPTAEXPERT_DEFAULT_TTL_INDICATORS' => max(60, GETPOSTINT('DOLICOMPTAEXPERT_DEFAULT_TTL_INDICATORS')),
		'DOLICOMPTAEXPERT_DEFAULT_TTL_LEDGER' => max(0, GETPOSTINT('DOLICOMPTAEXPERT_DEFAULT_TTL_LEDGER')),
		'DOLICOMPTAEXPERT_HTTP_TIMEOUT' => max(1, GETPOSTINT('DOLICOMPTAEXPERT_HTTP_TIMEOUT')),
		'DOLICOMPTAEXPERT_LEDGER_PAGE_SIZE' => max(1, GETPOSTINT('DOLICOMPTAEXPERT_LEDGER_PAGE_SIZE')),
	);
	foreach ($setupConstants as $setupKey => $setupValue) {
		dolibarr_set_const($db, $setupKey, (string) $setupValue, 'chaine', 0, '', 0);
	}
	setEventMessages($langs->transnoentities('SetupSaved'), null);
}

// Activate a numbering model (like the invoice module setup)
if ($action == 'setaddon' && ($user->admin || $user->hasRight('dolicomptaexpert', 'setup'))) {
	$newAddonName = GETPOST('value', 'aZ09');

	$addonFiles = array(
		'mod_dolicomptaexpert_pacioli' => 'mod_dolicomptaexpert_pacioli.class.php',
		'mod_dolicomptaexpert_savary' => 'mod_dolicomptaexpert_savary.class.php',
		'mod_dolicomptaexpert_libre' => 'mod_dolicomptaexpert_libre.class.php',
	);

	if (isset($addonFiles[$newAddonName])) {
		require_once __DIR__.'/../core/modules/dolicomptaexpert/'.$addonFiles[$newAddonName];

		$newAddon = new $newAddonName();
		if ($newAddon->canBeActivated(null)) {
			dolibarr_set_const($db, 'DOLICOMPTAEXPERT_DOSSIER_ADDON', $newAddonName, 'chaine', 0, '', 0);
			setEventMessages($langs->transnoentities('SetupSaved'), null);
		} else {
			setEventMessages($newAddon->error, null, 'errors');
		}
	}
}

// Save the parameters of a numbering model (inline in its row, like Mercure)
if ($action == 'setparams' && ($user->admin || $user->hasRight('dolicomptaexpert', 'setup'))) {
	$paramsAddon = GETPOST('params_addon', 'aZ09');

	$addonConstants = array(
		'mod_dolicomptaexpert_pacioli' => array(
			'DOLICOMPTAEXPERT_PACIOLI_START' => max(1, GETPOSTINT('DOLICOMPTAEXPERT_PACIOLI_START')),
		),
		'mod_dolicomptaexpert_savary' => array(
			'DOLICOMPTAEXPERT_SAVARY_MASK' => preg_replace('/[^A-Za-z0-9{}]/', '', GETPOST('DOLICOMPTAEXPERT_SAVARY_MASK', 'nohtml')) ?: '{TTT}{AA}{0000}',
			'DOLICOMPTAEXPERT_SAVARY_TTT' => dol_substr(preg_replace('/[^A-Za-z0-9]/', '', GETPOST('DOLICOMPTAEXPERT_SAVARY_TTT', 'alphanohtml')), 0, 3) ?: 'TTT',
		),
	);

	if (isset($addonConstants[$paramsAddon])) {
		foreach ($addonConstants[$paramsAddon] as $paramKey => $paramValue) {
			dolibarr_set_const($db, $paramKey, (string) $paramValue, 'chaine', 0, '', 0);
		}
		setEventMessages($langs->transnoentities('SetupSaved'), null);
	}
}

/* Views */

llxHeader('', $langs->transnoentities('DoliComptaExpertSetup'));

$form = new Form($db);

print load_fiche_titre($langs->transnoentities('DoliComptaExpertSetup'), '', 'dolicomptaexpert_color@dolicomptaexpert');

// General parameters
print '<form method="POST" action="'.dol_buildpath('/dolicomptaexpert/admin/setup.php', 1).'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="update">';

print load_fiche_titre($langs->transnoentities('DoliComptaExpertSetupParameters'), '', '');

print '<div class="div-table-responsive">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<th>'.$langs->transnoentities('Parameter').'</th>';
print '<th>'.$langs->transnoentities('Value').'</th>';
print '</tr>';

$setupRows = array(
	'DOLICOMPTAEXPERT_DEFAULT_TTL_INDICATORS' => 'DoliComptaExpertDefaultTtlIndicators',
	'DOLICOMPTAEXPERT_DEFAULT_TTL_LEDGER' => 'DoliComptaExpertDefaultTtlLedger',
	'DOLICOMPTAEXPERT_HTTP_TIMEOUT' => 'DoliComptaExpertHttpTimeout',
	'DOLICOMPTAEXPERT_LEDGER_PAGE_SIZE' => 'DoliComptaExpertLedgerPageSize',
);

foreach ($setupRows as $setupKey => $setupLabel) {
	$currentValue = getDolGlobalString($setupKey);
	print '<tr class="oddeven">';
	print '<td>'.$langs->transnoentities($setupLabel).'</td>';
	print '<td><input type="number" name="'.$setupKey.'" value="'.dolPrintHTMLForAttribute($currentValue).'"></td>';
	print '</tr>';
}

print '</table>';
print '</div>';

print '<div class="center">';
print '<input type="submit" class="button" value="'.dolPrintHTMLForAttribute($langs->transnoentities('Save')).'">';
print '</div>';
print '</form>';

// Numbering models of the client dossiers (like the invoice module setup)
print '<br>';

$selectedAddon = getDolGlobalString('DOLICOMPTAEXPERT_DOSSIER_ADDON', 'mod_dolicomptaexpert_pacioli');
$addonFiles = array(
	'mod_dolicomptaexpert_pacioli' => 'mod_dolicomptaexpert_pacioli.class.php',
	'mod_dolicomptaexpert_savary' => 'mod_dolicomptaexpert_savary.class.php',
	'mod_dolicomptaexpert_libre' => 'mod_dolicomptaexpert_libre.class.php',
);

print load_fiche_titre($langs->transnoentities('DoliComptaExpertNumberingModel'), '', '');

print '<div class="div-table-responsive">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<th>'.$langs->transnoentities('Name').'</th>';
print '<th>'.$langs->transnoentities('Description').'</th>';
print '<th class="nowrap">'.$langs->transnoentities('Example').'</th>';
print '<th class="center">'.$langs->transnoentities('Status').'</th>';
print '<th class="center">'.$langs->transnoentities('Infos').'</th>';
print '</tr>';

// Sort models like declared in the engine list
$addonList = array_keys(dolicomptaexpert_list_numbering_models());
foreach ($addonList as $addonName) {
	require_once __DIR__.'/../core/modules/dolicomptaexpert/'.$addonFiles[$addonName];
	$addon = new $addonName();
	$isAddonActive = ($selectedAddon === $addonName);

	print '<tr class="oddeven">';
	print '<td>'.dolPrintLabel($addon->name).'</td>';
	print '<td>';
	print $addon->info($langs);

	// Parameters of the model, inline like the Mercure row of the invoice setup
	if ($addonName == 'mod_dolicomptaexpert_pacioli') {
		print '<br><br>';
		print '<form method="POST" action="'.dol_buildpath('/dolicomptaexpert/admin/setup.php', 1).'">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="setparams">';
		print '<input type="hidden" name="params_addon" value="'.$addonName.'">';
		print $langs->transnoentities('DoliComptaExpertNumberingPacioliStart').' ';
		print '<input type="text" size="4" name="DOLICOMPTAEXPERT_PACIOLI_START" value="'.dolPrintHTMLForAttribute(getDolGlobalString('DOLICOMPTAEXPERT_PACIOLI_START', '1')).'">';
		print ' <input type="submit" class="button small" value="'.dolPrintHTMLForAttribute($langs->transnoentities('Save')).'">';
		print '</form>';
	} elseif ($addonName == 'mod_dolicomptaexpert_savary') {
		print '<br><br>';
		print '<form method="POST" action="'.dol_buildpath('/dolicomptaexpert/admin/setup.php', 1).'">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="setparams">';
		print '<input type="hidden" name="params_addon" value="'.$addonName.'">';
		print $form->textwithpicto($langs->transnoentities('DoliComptaExpertNumberingSavaryMask'), $langs->transnoentities('DoliComptaExpertNumberingSavaryMaskHelp')).' ';
		print '<input class="minwidth150" type="text" name="DOLICOMPTAEXPERT_SAVARY_MASK" value="'.dolPrintHTMLForAttribute(getDolGlobalString('DOLICOMPTAEXPERT_SAVARY_MASK', '{TTT}{AA}{0000}')).'">';
		print ' &nbsp;'.$langs->transnoentities('DoliComptaExpertNumberingSavaryTTT').' ';
		print '<input class="minwidth80" type="text" name="DOLICOMPTAEXPERT_SAVARY_TTT" value="'.dolPrintHTMLForAttribute(getDolGlobalString('DOLICOMPTAEXPERT_SAVARY_TTT', 'TTT')).'">';
		print ' <input type="submit" class="button small" value="'.dolPrintHTMLForAttribute($langs->transnoentities('Save')).'">';
		print '</form>';
	}
	print '</td>';
	print '<td>'.dolPrintLabel($addon->getExample() ?: '&nbsp;').'</td>';

	// Status / activate toggle
	print '<td class="center">';
	if ($isAddonActive) {
		print '<span class="dolicomptaexpert-badge dolicomptaexpert-badge-ok">'.$langs->transnoentities('Activated').'</span>';
	} else {
		print '<a class="reposition" href="'.dol_buildpath('/dolicomptaexpert/admin/setup.php', 1).'?action=setaddon&value='.$addonName.'&token='.newToken().'">';
		print img_picto($langs->transnoentities('Disabled'), 'switch_off');
		print '</a>';
	}
	print '</td>';

	// Infos: version of the model
	print '<td class="center">';
	print '<span class="opacitymedium">'.dolPrintLabel($addon->getVersion()).'</span>';
	print '</td>';

	print '</tr>';
}

print '</table>';
print '</div>';

llxFooter();
$db->close();
