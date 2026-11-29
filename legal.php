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
 * \file		legal.php
 * \ingroup	dolicomptaexpert
 * \brief		Legal tracking of the client dossiers (statutes, AG, filings...)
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
require_once __DIR__.'/class/dolicomptaexpertlegal.class.php';
require_once __DIR__.'/lib/dolicomptaexpert.lib.php';

global $db, $langs, $user;

$langs->loadLangs(array('dolicomptaexpert@dolicomptaexpert', 'companies'));

if (!$user->hasRight('dolicomptaexpert', 'legal', 'write')) {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');
$id = GETPOSTINT('id');					// legal event id
$fkClient = GETPOSTINT('fk_client');	// dossier id

$object = new DoliComptaExpertLegal($db);
if ($id > 0) {
	$object->fetch($id);
	$fkClient = (int) $object->fk_client;
}

$client = new DoliComptaExpertClient($db);
$clientFetched = ($fkClient > 0 && $client->fetch($fkClient) > 0);
if ($clientFetched && !$client->canBeAccessedBy($user)) {
	accessforbidden();
}

/* Actions */

if ($action == 'add' && $fkClient > 0) {
	$object = new DoliComptaExpertLegal($db);
	$object->fk_client = $fkClient;
	$object->legal_type = GETPOST('legal_type', 'aZ09');
	$object->label = GETPOST('label', 'alphanohtml');
	$object->legal_date = GETPOST('legal_date', 'alphanohtml');
	$object->next_due_date = GETPOST('next_due_date', 'alphanohtml');
	$object->note_private = GETPOST('note_private', 'restricthtml');
	$object->fk_user = GETPOSTINT('fk_user') ?: null;

	if ($object->label === '' || $object->legal_type === '') {
		setEventMessages($langs->transnoentities('ErrorFieldRequired', $langs->transnoentities('Label')), null, 'errors');
	} else {
		if ($object->create($user) > 0) {
			setEventMessages($langs->transnoentities('RecordSaved'), null);
			$fkClientOnly = $fkClient;
			header('Location: '.DOL_URL_ROOT.'/custom/dolicomptaexpert/legal.php?fk_client='.$fkClientOnly);
			exit;
		} else {
			setEventMessages('Failed to create the legal event', null, 'errors');
		}
	}
	$action = 'create';
}

if ($action == 'update' && $object->id > 0) {
	$object->legal_type = GETPOST('legal_type', 'aZ09');
	$object->label = GETPOST('label', 'alphanohtml');
	$object->legal_date = GETPOST('legal_date', 'alphanohtml');
	$object->next_due_date = GETPOST('next_due_date', 'alphanohtml');
	$object->status = GETPOSTINT('status');
	$object->note_private = GETPOST('note_private', 'restricthtml');
	if ($object->update()) {
		setEventMessages($langs->transnoentities('RecordSaved'), null);
	}
	$action = 'view';
}

if ($action == 'delete' && $object->id > 0) {
	if ($object->delete()) {
		setEventMessages($langs->transnoentities('RecordDeleted'), null);
	}
	$action = 'list';
	$id = 0;
}

/* Views */

llxHeader('', $langs->transnoentities('DoliComptaExpertMenuLegal'));

$head = null;
if ($fkClient > 0) {
	$head = dolicomptaexpert_prepare_head(array('id' => $fkClient));
	print dol_get_fiche_head($head, 'legal', $langs->transnoentities('DoliComptaExpertMenuLegal'), -1, 'dolicomptaexpert_color@dolicomptaexpert');
} else {
	print load_fiche_titre($langs->transnoentities('DoliComptaExpertMenuLegal'), '', 'dolicomptaexpert_color@dolicomptaexpert');
}

if ($action == 'create') {
	// Creation form (global or from a dossier)
	print '<form method="POST" action="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/legal.php">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="action" value="add">';
	print '<input type="hidden" name="fk_client" value="'.((int) $fkClient).'">';

	print '<table class="border centpercent">';
	print '<tr><td class="fieldrequired">'.$langs->transnoentities('DoliComptaExpertClientLabel').'</td><td>';
	if ($fkClient > 0) {
		print dolPrintLabel($client->label);
	} else {
		$clientList = new DoliComptaExpertClient($db);
		$clientList->fetchAllVisible($user);
		print '<select name="fk_client" class="flat">';
		print '<option value="0">&nbsp;</option>';
		foreach ($clientList->lines as $clientLine) {
			print '<option value="'.((int) $clientLine->rowid).'">'.dolPrintLabel($clientLine->label).'</option>';
		}
		print '</select>';
	}
	print '</td></tr>';

	print '<tr><td class="fieldrequired">'.$langs->transnoentities('Type').'</td><td>';
	print '<select name="legal_type" class="flat">';
	$legalTypes = array('statutes', 'ag', 'capital', 'director', 'rcs', 'other');
	foreach ($legalTypes as $legalType) {
		print '<option value="'.$legalType.'"'.(($object->legal_type ?? '') == $legalType ? ' selected' : '').'>'.$object->getLibType($legalType).'</option>';
	}
	print '</select></td></tr>';

	print '<tr><td class="fieldrequired">'.$langs->transnoentities('Label').'</td><td>';
	print '<input class="minwidth300" type="text" name="label" value="'.dolPrintHTMLForAttribute($object->label ?? '').'">';
	print '</td></tr>';
	print '<tr><td>'.$langs->transnoentities('Date').'</td><td>';
	print '<input type="date" name="legal_date" value="'.dolPrintHTMLForAttribute($object->legal_date ?? '').'">';
	print '</td></tr>';
	print '<tr><td>'.$langs->transnoentities('DoliComptaExpertNextDueDate').'</td><td>';
	print '<input type="date" name="next_due_date" value="'.dolPrintHTMLForAttribute($object->next_due_date ?? '').'">';
	print '</td></tr>';
	print '<tr><td>'.$langs->transnoentities('NotePrivate').'</td><td>';
	print '<textarea class="centpercent" name="note_private" rows="3">'.dolPrintHTMLForTextArea($object->note_private ?? '').'</textarea>';
	print '</td></tr>';
	print '</table>';

	print '<div class="center"><input type="submit" class="button" value="'.dolPrintHTMLForAttribute($langs->transnoentities('Create')).'"></div>';
	print '</form>';
} else {
	print '<div class="tabsAction">';
	print '<a class="butAction" href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/legal.php?action=create'.($fkClient > 0 ? '&fk_client='.((int) $fkClient) : '').'&token='.newToken().'">'.$langs->transnoentities('DoliComptaExpertLegalNew').'</a>';
	print '</div>';

	$legal = new DoliComptaExpertLegal($db);
	$now = dol_now();
	$nowSqlDate = dol_print_date($now, '%Y-%m-%d');

	if ($fkClient > 0) {
		$nbEvents = $legal->fetchAllOfClient($fkClient);
	} else {
		$nbEvents = $legal->fetchAllUpcoming($user, 500);
	}

	if ($nbEvents < 0) {
		setEventMessages('Failed to load the legal events', null, 'errors');
	} elseif ($nbEvents == 0) {
		print '<div class="opacitymedium">'.$langs->transnoentities('DoliComptaExpertNoLegalEvents').'</div>';
	} else {
		print '<div class="div-table-responsive">';
		print '<table class="noborder centpercent">';
		print '<tr class="liste_titre">';
		if ($fkClient == 0) {
			print '<th>'.$langs->transnoentities('DoliComptaExpertClientLabel').'</th>';
		}
		print '<th>'.$langs->transnoentities('Type').'</th>';
		print '<th>'.$langs->transnoentities('Label').'</th>';
		print '<th class="center">'.$langs->transnoentities('Date').'</th>';
		print '<th class="center">'.$langs->transnoentities('DoliComptaExpertNextDueDate').'</th>';
		print '<th class="center">'.$langs->transnoentities('Status').'</th>';
		print '<th class="center">'.$langs->transnoentities('Action').'</th>';
		print '</tr>';

		foreach ($legal->lines as $legalLine) {
			$dueDate = $legalLine->next_due_date ?? '';
			$cssClass = 'oddeven';
			if ($dueDate !== '' && $dueDate < $nowSqlDate) {
				$cssClass = 'dolicomptaexpert-row-late';
			}

			print '<tr class="'.$cssClass.'">';
			if ($fkClient == 0) {
				print '<td><a href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/client.php?id='.((int) $legalLine->fk_client).'">'.dolPrintLabel($legalLine->client_label).'</a></td>';
			}
			print '<td>'.dolPrintLabel($legal->getLibType($legalLine->legal_type)).'</td>';
			print '<td>'.dolPrintText($legalLine->label).'</td>';
			print '<td class="center">'.dolPrintLabel($legalLine->legal_date ?? '').'</td>';
			print '<td class="center">'.dolPrintLabel($dueDate).'</td>';
			print '<td class="center">'.((int) $legalLine->status == 2 ? $langs->transnoentities('DoliComptaExpertLegalStatusAlert') : ($legalLine->status ? $langs->transnoentities('Opened') : $langs->transnoentities('Closed'))).'</td>';
			print '<td class="center"><a class="butAction small" href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/legal.php?action=delete&id='.((int) $legalLine->rowid).'&token='.newToken().'">'.$langs->transnoentities('Delete').'</a></td>';
			print '</tr>';
		}
		print '</table>';
		print '</div>';
	}
}

if ($fkClient > 0) {
	print dol_get_fiche_end();
}

llxFooter();
$db->close();
