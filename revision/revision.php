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
 * \file		revision/revision.php
 * \ingroup	dolicomptaexpert
 * \brief		Revision of a client dossier (subfolder revision/): create,
 *				follow and validate the revision, then teledeclare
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
if ($id <= 0 || $object->fetch($id) <= 0 || !$object->canBeAccessedBy($user)) {
	accessforbidden();
}

/* Actions */

if ($action == 'createrevision') {
	// Create a revision record for the dossier
	$revisionRef = 'REV'.dol_print_date(dol_now(), '%y%m%d%H%M%S');
	$sql = 'INSERT INTO '.$db->prefix().'dolicomptaexpert_revision';
	$sql .= ' (ref, fk_client, fiscalyear_start, fiscalyear_end, status, note_private, entity, date_creation)';
	$sql .= ' VALUES ('."'".$db->escape($revisionRef)."', ".((int) $object->id);
	$sql .= ', '.(!empty($object->fiscalyear_start) ? "'".$db->escape($object->fiscalyear_start)."'" : 'NULL');
	$sql .= ', '.(!empty($object->fiscalyear_end) ? "'".$db->escape($object->fiscalyear_end)."'" : 'NULL');
	$sql .= ', 1, '."'".$db->escape(GETPOST('note_private', 'restricthtml'))."'";
	$sql .= ', '.(int) $object->entity.', '."'".$db->idate(dol_now())."')";
	$result = $db->query($sql);
	if ($result) {
		$object->logSync('revision.create', 'local', null, true, $revisionRef);
		setEventMessages($langs->transnoentities('RecordSaved'), null);
	} else {
		setEventMessages($db->lasterror(), null, 'errors');
	}
}

if ($action == 'setstatus') {
	$revisionId = GETPOSTINT('revision_id');
	$newStatus = GETPOSTINT('status');
	$updateUserField = '';
	if ($newStatus == 3) {
		$updateUserField = ", date_valid = '".$db->idate(dol_now())."', fk_user_valid = ".((int) $user->id);
	}
	$sql = 'UPDATE '.$db->prefix().'dolicomptaexpert_revision SET status = '.((int) $newStatus).$updateUserField;
	$sql .= ' WHERE rowid = '.((int) $revisionId).' AND fk_client = '.((int) $object->id);
	if ($db->query($sql)) {
		$object->logSync('revision.setstatus'.$newStatus, 'local', null, true, (string) $revisionId);
		setEventMessages($langs->transnoentities('RecordSaved'), null);
	}
}

if ($action == 'teledeclare') {
	// Push the teledeclaration information to the client Dolibarr
	$declarationPayload = array(
		'type' => GETPOST('declaration_type', 'aZ09'),
		'period_start' => GETPOST('period_start', 'alphanohtml'),
		'period_end' => GETPOST('period_end', 'alphanohtml'),
		'reference' => GETPOST('declaration_reference', 'alphanohtml'),
		'validated_by' => $user->login,
		'validated_at' => dol_print_date(dol_now(), 'standard'),
	);

	if ($object->type != 'dolibarr') {
		setEventMessages($langs->transnoentities('DoliComptaExpertErrNotConnected'), null, 'errors');
	} else {
		$connector = new DoliComptaExpertConnector($object);
		if ($connector->pushDeclaration($declarationPayload)) {
			setEventMessages($langs->transnoentities('DoliComptaExpertTeledeclarationDone'), null);
		} else {
			setEventMessages($langs->transnoentities('DoliComptaExpertTeledeclarationKo'), null, 'errors');
		}
	}
}

/* Views */

llxHeader('', $object->label.' - '.$langs->transnoentities('DoliComptaExpertRevision'));

$head = dolicomptaexpert_prepare_head(array('id' => $object->id));
print dol_get_fiche_head($head, 'revision', $langs->transnoentities('DoliComptaExpertRevision'), -1, 'dolicomptaexpert_color@dolicomptaexpert');

// List the revisions of the dossier
$sql = 'SELECT r.rowid, r.ref, r.fiscalyear_start, r.fiscalyear_end, r.status, r.date_creation, r.date_valid';
$sql .= ' FROM '.$db->prefix().'dolicomptaexpert_revision as r';
$sql .= ' WHERE r.fk_client = '.((int) $object->id);
$sql .= $db->order('r.date_creation', 'DESC');
$result = $db->query($sql);

print '<div class="tabsAction">';
print '<a class="butAction" href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/revision/revision.php?action=createrevision&id='.((int) $object->id).'&token='.newToken().'">'.$langs->transnoentities('DoliComptaExpertRevisionStart').'</a>';
print '</div>';

if ($result && $db->num_rows($result) > 0) {
	print '<div class="div-table-responsive">';
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre">';
	print '<th>'.$langs->transnoentities('DoliComptaExpertRevisionRef').'</th>';
	print '<th class="center">'.$langs->transnoentities('DoliComptaExpertPeriodStart').'</th>';
	print '<th class="center">'.$langs->transnoentities('DoliComptaExpertPeriodEnd').'</th>';
	print '<th class="center">'.$langs->transnoentities('Status').'</th>';
	print '<th class="center">'.$langs->transnoentities('Action').'</th>';
	print '</tr>';
	while ($obj = $db->fetch_object($result)) {
		print '<tr class="oddeven">';
		print '<td>'.dolPrintLabel($obj->ref).'</td>';
		print '<td class="center">'.dolPrintLabel($obj->fiscalyear_start ?? '').'</td>';
		print '<td class="center">'.dolPrintLabel($obj->fiscalyear_end ?? '').'</td>';
		print '<td class="center">'.$langs->transnoentities('DoliComptaExpertRevisionStatus'.$obj->status).'</td>';
		print '<td class="center">';
		if ((int) $obj->status < 3) {
			print '<a class="butAction small" href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/revision/revision.php?action=setstatus&status='.((int) $obj->status + 1).'&revision_id='.((int) $obj->rowid).'&id='.((int) $object->id).'&token='.newToken().'">'.$langs->transnoentities('DoliComptaExpertRevisionAdvance').'</a>';
		}
		print '</td>';
		print '</tr>';
	}
	print '</table>';
	print '</div>';
} else {
	print '<div class="opacitymedium">'.$langs->transnoentities('DoliComptaExpertNoRevisionYet').'</div>';
}

// Teledeclaration push form
print '<br>'.load_fiche_titre($langs->transnoentities('DoliComptaExpertRevisionTeledeclare'), '', '');
print '<form method="POST" action="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/revision/revision.php">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="id" value="'.((int) $object->id).'">';
print '<input type="hidden" name="action" value="teledeclare">';

print '<table class="border centpercent">';
print '<tr><td class="fieldrequired">'.$langs->transnoentities('DoliComptaExpertFiscalYear').'</td><td>';
print '<input type="text" name="declaration_type" placeholder="e.g. liassefiscale, tva" value="'.dolPrintHTMLForAttribute(GETPOST('declaration_type', 'aZ09')).'">';
print '</td></tr>';
print '<tr><td class="fieldrequired">'.$langs->transnoentities('DoliComptaExpertPeriodStart').'</td><td>';
print '<input type="date" name="period_start" value="'.dolPrintHTMLForAttribute(GETPOST('period_start', 'alphanohtml') ?: (string) ($object->fiscalyear_start ?? '')).'">';
print '</td></tr>';
print '<tr><td class="fieldrequired">'.$langs->transnoentities('DoliComptaExpertPeriodEnd').'</td><td>';
print '<input type="date" name="period_end" value="'.dolPrintHTMLForAttribute(GETPOST('period_end', 'alphanohtml') ?: (string) ($object->fiscalyear_end ?? '')).'">';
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
