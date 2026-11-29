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
 * \brief		Setup page of the DoliCompta+ Expert portal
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

/* Views */

llxHeader('', $langs->transnoentities('DoliComptaExpertSetup'));

print load_fiche_titre($langs->transnoentities('DoliComptaExpertSetup'), '', 'dolicomptaexpert_color@dolicomptaexpert');

print '<form method="POST" action="'.dol_buildpath('/dolicomptaexpert/admin/setup.php', 1).'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="update">';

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

print '<div class="center">';
print '<input type="submit" class="button" value="'.dolPrintHTMLForAttribute($langs->transnoentities('Save')).'">';
print '</div>';
print '</form>';

llxFooter();
$db->close();
