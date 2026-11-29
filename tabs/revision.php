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
 * \file		tabs/revision.php
 * \ingroup	dolicomptaexpert
 * \brief		Dossier revision and teledeclaration push
 */

// Load Dolibarr environment
$res = 0;
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res) {
	die('Include of main fails');
}

require_once __DIR__.'/../class/dolicomptaexpertclient.class.php';
require_once __DIR__.'/../class/dolicomptaexpertconnector.class.php';
require_once __DIR__.'/../lib/dolicomptaexpert.lib.php';

global $db, $langs, $user;

$langs->loadLangs(array('dolicomptaexpert@dolicomptaexpert', 'accountancy'));

if (!$user->hasRight('dolicomptaexpert', 'revision', 'write')) {
	accessforbidden();
}

$id = GETPOSTINT('id');
$action = GETPOST('action', 'aZ09');

$object = new DoliComptaExpertClient($db);
if ($id <= 0 || $object->fetch($id) <= 0) {
	accessforbidden();
}

/* Actions */

if ($action == 'teledeclare') {
	// Build the declaration payload from the revision form
	$declarationPayload = array(
		'type' => GETPOST('declaration_type', 'aZ09'),
		'period_start' => GETPOST('period_start', 'alphanohtml'),
		'period_end' => GETPOST('period_end', 'alphanohtml'),
		'reference' => GETPOST('declaration_reference', 'alphanohtml'),
		'validated_by' => $user->login,
		'validated_at' => dol_print_date(dol_now(), 'standard'),
	);

	$connector = new DoliComptaExpertConnector($object);
	if ($connector->pushDeclaration($declarationPayload)) {
		setEventMessages($langs->transnoentities('DoliComptaExpertTeledeclarationDone'), null);
	} else {
		setEventMessages($langs->transnoentities('DoliComptaExpertTeledeclarationKo'), null, 'errors');
	}
}

/* Views */

llxHeader('', $object->label.' - '.$langs->transnoentities('DoliComptaExpertRevision'));

$head = dolicomptaexpert_prepare_head(array('id' => $object->id));
print dol_get_fiche_head($head, 'revision', $langs->transnoentities('DoliComptaExpertRevision'), -1, 'dolicomptaexpert_color@dolicomptaexpert');

print '<form method="POST" action="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/tabs/revision.php">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="id" value="'.((int) $object->id).'">';
print '<input type="hidden" name="action" value="teledeclare">';

print '<table class="border centpercent">';

print '<tr><td class="fieldrequired">'.$langs->transnoentities('DoliComptaExpertFiscalYear').'</td><td>';
print '<input type="text" name="declaration_type" placeholder="e.g. liassefiscale, tva" value="'.dolPrintHTMLForAttribute(GETPOST('declaration_type', 'aZ09')).'">';
print '</td></tr>';

print '<tr><td class="fieldrequired">'.$langs->transnoentities('DoliComptaExpertPeriodStart').'</td><td>';
print '<input type="date" name="period_start" value="'.dolPrintHTMLForAttribute(GETPOST('period_start', 'alphanohtml')).'">';
print '</td></tr>';

print '<tr><td class="fieldrequired">'.$langs->transnoentities('DoliComptaExpertPeriodEnd').'</td><td>';
print '<input type="date" name="period_end" value="'.dolPrintHTMLForAttribute(GETPOST('period_end', 'alphanohtml')).'">';
print '</td></tr>';

print '<tr><td>'.$langs->transnoentities('DoliComptaExpertRevisionRef').'</td><td>';
print '<input type="text" name="declaration_reference" value="'.dolPrintHTMLForAttribute(GETPOST('declaration_reference', 'alphanohtml')).'">';
print '</td></tr>';

print '</table>';

print '<div class="center">';
print '<input type="submit" class="button" value="'.dolPrintHTMLForAttribute($langs->transnoentities('DoliComptaExpertRevisionTeledeclare')).'">';
print '</div>';
print '</form>';

print dol_get_fiche_end();
llxFooter();
$db->close();
