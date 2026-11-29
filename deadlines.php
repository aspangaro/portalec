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
 * \file		deadlines.php
 * \ingroup	dolicomptaexpert
 * \brief		All fiscal deadlines of the connected dossiers (see the
 *				accountancytoolbox deadlines page for the computation rules)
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

require_once __DIR__.'/class/dolicomptaexpertclient.class.php';
require_once __DIR__.'/class/dolicomptaexpertdeadline.class.php';
require_once __DIR__.'/class/dolicomptaexpertconnector.class.php';

global $db, $langs, $user;

$langs->loadLangs(array('dolicomptaexpert@dolicomptaexpert', 'accountancy', 'compta'));

if (!$user->hasRight('dolicomptaexpert', 'read')) {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');
$id = GETPOSTINT('id');
$showDone = GETPOSTINT('showdone') ? true : false;
$typeFilter = GETPOST('type_filter', 'aZ09');
$respFilter = GETPOST('resp_filter', 'aZ09');

/* Actions */

if ($action == 'sync' && $id > 0 && $user->hasRight('dolicomptaexpert', 'deadline', 'write')) {
	$client = new DoliComptaExpertClient($db);
	if ($client->fetch($id) > 0 && $client->canBeAccessedBy($user) && $client->type == 'dolibarr') {
		$connector = new DoliComptaExpertConnector($client);
		$deadlineSync = new DoliComptaExpertDeadline($db);
		$nbSync = $deadlineSync->syncFromClient($client, $connector);
		if ($nbSync >= 0) {
			setEventMessages($langs->transnoentities('DoliComptaExpertDeadlinesSynced', (string) $nbSync), null);
		} else {
			setEventMessages($langs->transnoentities($connector->error ?: 'DoliComptaExpertErrConnectionFailed'), null, 'errors');
		}
	}
}

if ($action == 'marktransmitted' && $id > 0 && $user->hasRight('dolicomptaexpert', 'deadline', 'write')) {
	$deadline = new DoliComptaExpertDeadline($db);
	if ($deadline->fetch($id) > 0) {
		$client = new DoliComptaExpertClient($db);
		if ($client->fetch($deadline->fk_client) > 0 && $client->canBeAccessedBy($user)) {
			$deadline->markTransmitted($user, GETPOST('declared_ref', 'alphanohtml'));
			setEventMessages($langs->transnoentities('DoliComptaExpertDeadlineMarkedTransmitted'), null);
		}
	}
}

if ($action == 'markdone' && $id > 0 && $user->hasRight('dolicomptaexpert', 'deadline', 'write')) {
	$deadline = new DoliComptaExpertDeadline($db);
	if ($deadline->fetch($id) > 0) {
		$client = new DoliComptaExpertClient($db);
		if ($client->fetch($deadline->fk_client) > 0 && $client->canBeAccessedBy($user)) {
			$deadline->markDone($user);

			// For firm-responsible declarations, push the declaration
			// reference to the client Dolibarr (teledeclaration transmission)
			$declaredRef = GETPOST('declared_ref', 'alphanohtml');
			if ($client->type == 'dolibarr' && $declaredRef !== '') {
				$connector = new DoliComptaExpertConnector($client);
				$connector->pushDeclaration(array(
					'type' => $deadline->deadline_type,
					'period' => $deadline->period,
					'reference' => $declaredRef,
					'due_date' => $deadline->due_date,
					'validated_by' => $user->login,
				));
			}
			setEventMessages($langs->transnoentities('DoliComptaExpertDeadlineMarkedDone'), null);
		}
	}
}

/* Views */

llxHeader('', $langs->transnoentities('DoliComptaExpertMenuDeadlines'));

print load_fiche_titre($langs->transnoentities('DoliComptaExpertMenuDeadlines'), '', 'dolicomptaexpert_color@dolicomptaexpert');

// Filters
print '<form method="POST" action="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/deadlines.php">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print $langs->transnoentities('Type').' ';
$typeChoices = array('' => $langs->transnoentities('All'), 'tva' => 'TVA', 'is' => 'IS', 'cfe' => 'CFE', 'cvae' => 'CVAE', 'das2' => 'DAS2');
print img_picto('', 'filter', 'class="pictofixedwidth"');
print '<select name="type_filter" class="flat">';
foreach ($typeChoices as $typeCode => $typeLabel) {
	print '<option value="'.$typeCode.'"'.($typeFilter === $typeCode ? ' selected' : '').'>'.dolPrintLabel($typeLabel).'</option>';
}
print '</select> ';
print $langs->transnoentities('DoliComptaExpertResponsibility').' ';
print '<select name="resp_filter" class="flat">';
print '<option value=""'.($respFilter === '' ? ' selected' : '').'>'.$langs->transnoentities('All').'</option>';
print '<option value="client"'.($respFilter === 'client' ? ' selected' : '').'>'.$langs->transnoentities('DoliComptaExpertRespClient').'</option>';
print '<option value="firm"'.($respFilter === 'firm' ? ' selected' : '').'>'.$langs->transnoentities('DoliComptaExpertRespFirm').'</option>';
print '</select> ';
print '<input type="hidden" name="showdone" value="'.($showDone ? 1 : 0).'">';
print '<input type="submit" class="button small" value="'.dolPrintHTMLForAttribute($langs->transnoentities('Refresh')).'">';
print ' <a class="butAction small" href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/deadlines.php?showdone='.($showDone ? 0 : 1).'">'.$langs->transnoentities($showDone ? 'DoliComptaExpertHideDone' : 'DoliComptaExpertShowDone').'</a>';
print '</form>';
print '<br>';

$deadline = new DoliComptaExpertDeadline($db);
$nbDeadlines = $deadline->fetchAllUpcoming($user, 500, $typeFilter, $respFilter, !$showDone);

if ($nbDeadlines < 0) {
	setEventMessages('Failed to load deadlines', null, 'errors');
} elseif ($nbDeadlines == 0) {
	print '<div class="opacitymedium">'.$langs->transnoentities('DoliComptaExpertNoDeadlines').'</div>';
} else {
	$now = dol_now();
	$canWrite = $user->hasRight('dolicomptaexpert', 'deadline', 'write');

	print '<div class="div-table-responsive">';
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre">';
	print '<th>'.$langs->transnoentities('DoliComptaExpertClientLabel').'</th>';
	print '<th>'.$langs->transnoentities('Label').'</th>';
	print '<th>'.$langs->transnoentities('DoliComptaExpertPeriod').'</th>';
	print '<th class="center">'.$langs->transnoentities('DateDue').'</th>';
	print '<th class="right">'.$langs->transnoentities('Amount').'</th>';
	print '<th class="center">'.$langs->transnoentities('DoliComptaExpertResponsibility').'</th>';
	print '<th class="center">'.$langs->transnoentities('Status').'</th>';
	if ($canWrite) {
		print '<th class="center">'.$langs->transnoentities('Action').'</th>';
	}
	print '</tr>';

	foreach ($deadline->lines as $deadlineLine) {
		$dueTs = dol_stringtotime($deadlineLine->due_date.' 12:00:00');
		$cssClass = 'oddeven';
		if ($dueTs && $dueTs < $now && (int) $deadlineLine->status == 0) {
			$cssClass = 'dolicomptaexpert-row-late';
		}

		print '<tr class="'.$cssClass.'">';
		print '<td><a href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/client.php?id='.((int) $deadlineLine->fk_client).'">'.dolPrintLabel($deadlineLine->client_label).'</a></td>';
		print '<td>'.dolPrintLabel($deadlineLine->label).'</td>';
		print '<td>'.dolPrintLabel($deadlineLine->period ?? '').'</td>';
		print '<td class="center">'.dol_print_date($dueTs, 'day').'</td>';
		print '<td class="right">'.($deadlineLine->amount !== null ? price($deadlineLine->amount) : '').'</td>';
		print '<td class="center">'.$langs->transnoentities($deadlineLine->responsibility == 'firm' ? 'DoliComptaExpertRespFirm' : 'DoliComptaExpertRespClient').'</td>';
		print '<td class="center">'.$deadline->getLibStatus((int) $deadlineLine->status).'</td>';
		if ($canWrite) {
			print '<td class="center">';
			if ((int) $deadlineLine->status < 1) {
				print '<a class="butAction small" href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/deadlines.php?action=marktransmitted&id='.((int) $deadlineLine->rowid).'&token='.newToken().'">'.$langs->transnoentities('DoliComptaExpertMarkTransmitted').'</a> ';
			}
			if ((int) $deadlineLine->status < 2) {
				print '<a class="butAction small" href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/deadlines.php?action=markdone&id='.((int) $deadlineLine->rowid).'&declared_ref='.dolPrintHTMLForAttributeUrl($deadlineLine->period).'&token='.newToken().'">'.$langs->transnoentities('DoliComptaExpertMarkDone').'</a>';
			}
			print '</td>';
		}
		print '</tr>';
	}
	print '</table>';
	print '</div>';
}

// Sync button for the connected dossiers of the user
if ($user->hasRight('dolicomptaexpert', 'deadline', 'write')) {
	$client = new DoliComptaExpertClient($db);
	if ($client->fetchAllVisible($user, (string) DoliComptaExpertClient::STATUS_ACTIVE) > 0) {
		print '<br>'.$langs->transnoentities('DoliComptaExpertSyncDeadlinesOf').': ';
		foreach ($client->lines as $clientLine) {
			if ($clientLine->type != 'dolibarr') {
				continue;
			}
			print ' <a class="butAction small" href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/deadlines.php?action=sync&id='.((int) $clientLine->rowid).'&token='.newToken().'">'.dolPrintLabel($clientLine->label).'</a>';
		}
	}
}

llxFooter();
$db->close();
