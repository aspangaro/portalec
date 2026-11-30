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
 * \file		client.php
 * \ingroup	dolicomptaexpert
 * \brief		Client dossier card (create, edit, delete, test connection)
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
require_once __DIR__.'/class/dolicomptaexpertconnector.class.php';
require_once __DIR__.'/lib/dolicomptaexpert.lib.php';
require_once __DIR__.'/core/modules/dolicomptaexpert/modules_dolicomptaexpert.php';

global $db, $langs, $user;

$langs->loadLangs(array('dolicomptaexpert@dolicomptaexpert', 'companies'));

// Security check
if (!$user->hasRight('dolicomptaexpert', 'read')) {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');
$id = GETPOSTINT('id');
$cancel = GETPOST('cancel', 'aZ09');

$object = new DoliComptaExpertClient($db);
if ($id > 0 && $object->fetch($id) <= 0) {
	$langs->load('errors');
	setEventMessages($langs->transnoentities('ErrorRecordNotFound'), null, 'errors');
	$id = 0;
} elseif ($id > 0 && !$object->canBeAccessedBy($user)) {
	accessforbidden();
}

// Security: to edit, the write permission on clients is required
if (in_array($action, array('add', 'update', 'delete')) && !$user->hasRight('dolicomptaexpert', 'client', 'write')) {
	accessforbidden();
}

/* Actions */

if ($cancel) {
	$action = '';
	header('Location: '.dol_buildpath('/dolicomptaexpert/index.php', 1));
	exit;
}

if ($action == 'add' || $action == 'update') {
	$object->label = GETPOST('label', 'alphanohtml');
	$object->siret = GETPOST('siret', 'alphanohtml');
	$object->type = GETPOST('type', 'aZ09') == 'fec' ? 'fec' : 'dolibarr';
	$object->ref = GETPOST('ref', 'alphanohtml');
	$object->fk_user_collab = GETPOSTINT('fk_user_collab') ?: null;
	$object->fiscalyear_start = GETPOST('fiscalyear_start', 'alphanohtml');
	$object->fiscalyear_end = GETPOST('fiscalyear_end', 'alphanohtml');
	$object->dolibarr_url = GETPOST('dolibarr_url', 'url');	// must be https and will be forced by the connector
	$object->api_user_login = GETPOST('api_user_login', 'alphanohtml');
	$object->fk_soc = GETPOSTINT('fk_soc') ?: null;
	$object->status = GETPOSTINT('status');
	$object->cache_ttl_indicators = max(60, GETPOSTINT('cache_ttl_indicators'));
	$object->cache_ttl_ledger = max(0, GETPOSTINT('cache_ttl_ledger'));
	$object->note_private = GETPOST('note_private', 'restricthtml');

	$plainApiKey = GETPOST('api_key', 'none');
	if ($plainApiKey !== '') {
		$object->setApiKeyFromPlain($plainApiKey);
	}

	$isUrlRequired = ($object->type == 'dolibarr');
	$isRefRequired = (getDolGlobalString('DOLICOMPTAEXPERT_DOSSIER_ADDON', 'mod_dolicomptaexpert_pacioli') == 'mod_dolicomptaexpert_libre' && $action == 'add');
	if ($object->label === '' || ($isUrlRequired && $object->dolibarr_url === '') || ($isRefRequired && $object->ref === '')) {
		setEventMessages($langs->transnoentities('ErrorFieldRequired', $langs->transnoentities('Label')), null, 'errors');
		$action = ($action == 'add') ? 'create' : 'edit';
	} else {
		if ($action == 'add') {
			$result = $object->create($user);
			if ($result < 0) {
				setEventMessages($object->error, null, 'errors');
				$action = 'create';
			} else {
				setEventMessages($langs->transnoentities('RecordSaved'), null);
				header('Location: '.dol_buildpath('/dolicomptaexpert/client.php?id=', 1).$result);
				exit;
			}
		} else {
			$result = $object->update($user);
			if ($result < 0) {
				setEventMessages($object->error, null, 'errors');
				$action = 'edit';
			} else {
				if ($plainApiKey !== '') {
					setEventMessages($langs->transnoentities('DoliComptaExpertNewRef'), null);
				}
				setEventMessages($langs->transnoentities('RecordSaved'), null);
				$action = 'view';
			}
		}
	}
}

if ($action == 'delete') {
	if ($object->id > 0 && $object->delete($user) > 0) {
		setEventMessages($langs->transnoentities('RecordDeleted'), null);
		header('Location: '.dol_buildpath('/dolicomptaexpert/index.php', 1));
		exit;
	} else {
		setEventMessages($object->error, null, 'errors');
		$action = 'view';
	}
}

if ($action == 'ping') {
	$connector = new DoliComptaExpertConnector($object);
	if ($connector->ping()) {
		setEventMessages($langs->transnoentities('DoliComptaExpertPingOk'), null);
	} else {
		setEventMessages($langs->transnoentities('DoliComptaExpertPingKo'), null, 'errors');
	}
	$action = 'view';
}

/* Views */

$title = $object->id > 0 ? $object->label : $langs->transnoentities('DoliComptaExpertMenuNewClient');
llxHeader('', $title);

if ($action == 'create' || $action == 'edit') {
	$form = new Form($db);

	print '<form method="POST" action="'.dol_buildpath('/dolicomptaexpert/client.php', 1).'">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="action" value="'.($action == 'create' ? 'add' : 'update').'">';
	if ($object->id > 0) {
		print '<input type="hidden" name="id" value="'.((int) $object->id).'">';
	}

	print load_fiche_titre(($action == 'create' ? $langs->transnoentities('DoliComptaExpertMenuNewClient') : $langs->transnoentities('DoliComptaExpertClient')), '', 'dolicomptaexpert_color@dolicomptaexpert');

	print '<table class="border centpercent">';

	$activeNumberingModel = dolicomptaexpert_get_numbering_model($db);
	$nextRefExample = '';
	if ($activeNumberingModel) {
		$nextRefExample = (string) $activeNumberingModel->getNextValue($object, 'next');
	}
	$isLibreModel = is_object($activeNumberingModel) && get_class($activeNumberingModel) == 'mod_dolicomptaexpert_libre';

	print '<tr><td'.($isLibreModel ? ' class="fieldrequired"' : '').'>'.$langs->transnoentities('DoliComptaExpertClientRef').'</td><td>';
	if ($isLibreModel || $action == 'edit') {
		print '<input class="minwidth200" type="text" name="ref" value="'.dolPrintHTMLForAttribute($object->ref ?: GETPOST('ref', 'alphanohtml')).'">';
	} else {
		print '<input type="hidden" name="ref" value="">';
		print '<span class="opacitymedium">'.dolPrintLabel($nextRefExample !== '' ? $nextRefExample : '').'</span>';
		print ' '.$form->textwithpicto('', $langs->transnoentities('DoliComptaExpertNumberingAutoHelp'));
	}
	print '</td></tr>';

	print '<tr><td class="fieldrequired">'.$langs->transnoentities('DoliComptaExpertClientLabel').'</td><td>';
	print '<input class="minwidth300" type="text" name="label" value="'.dolPrintHTMLForAttribute($object->label).'">';
	print '</td></tr>';

	print '<tr><td>'.$langs->transnoentities('DoliComptaExpertClientSiret').'</td><td>';
	print '<input type="text" name="siret" value="'.dolPrintHTMLForAttribute($object->siret).'">';
	print '</td></tr>';

	print '<tr><td>'.$langs->transnoentities('Type').'</td><td>';
	print $form->selectarray('type', array('dolibarr' => 'Dolibarr + AccountancyToolbox', 'fec' => $langs->transnoentities('DoliComptaExpertTypeFec')), (string) ($object->type ?: (GETPOST('type', 'aZ09') ?: 'dolibarr')));
	print '</td></tr>';

	print '<tr><td>'.$langs->transnoentities('DoliComptaExpertCollaborator').'</td><td>';
	print $form->select_dolusers((int) ($object->fk_user_collab ?? 0), 'fk_user_collab', 1, null, 0, '', 0, 'minwidth200');
	print ' '.info_admin($langs->transnoentities('DoliComptaExpertCollaboratorHelp'), 0, 1);
	print '</td></tr>';

	print '<tr><td>'.$langs->transnoentities('DoliComptaExpertPeriodStart').'</td><td>';
	print '<input type="date" name="fiscalyear_start" value="'.dolPrintHTMLForAttribute($object->fiscalyear_start ?? '').'">';
	print '</td></tr>';

	print '<tr><td>'.$langs->transnoentities('DoliComptaExpertPeriodEnd').'</td><td>';
	print '<input type="date" name="fiscalyear_end" value="'.dolPrintHTMLForAttribute($object->fiscalyear_end ?? '').'">';
	print '</td></tr>';

	print '<tr><td'.($object->type == 'dolibarr' ? ' class="fieldrequired"' : '').'>'.$langs->transnoentities('DoliComptaExpertClientUrl').'</td><td>';
	print '<input class="minwidth300" type="url" name="dolibarr_url" placeholder="https://client.example.com" value="'.dolPrintHTMLForAttributeUrl($object->dolibarr_url).'">';
	print '</td></tr>';

	print '<tr><td'.($object->type == 'dolibarr' ? ' class="fieldrequired"' : '').'>'.$langs->transnoentities('DoliComptaExpertClientApiKey').'</td><td>';
	print '<input class="minwidth300" type="password" name="api_key" autocomplete="off" placeholder="'.($object->id > 0 ? dolPrintHTMLForAttribute($langs->transnoentities('KeepEmptyToKeepKey')) : '').'">';
	print ' '.info_admin($langs->transnoentities('DoliComptaExpertClientApiKeyHelp'), 0, 1);
	print '</td></tr>';

	print '<tr><td>'.$langs->transnoentities('DoliComptaExpertClientApiLogin').'</td><td>';
	print '<input type="text" name="api_user_login" value="'.dolPrintHTMLForAttribute($object->api_user_login).'">';
	print '</td></tr>';

	print '<tr><td>'.$langs->transnoentities('Status').'</td><td>';
	print $form->selectarray('status', array('0' => $langs->transnoentities('Suspended'), '1' => $langs->transnoentities('Active'), '2' => $langs->transnoentities('DoliComptaExpertClientStatusError')), (string) ($object->id > 0 ? $object->status : 1));
	print '</td></tr>';

	print '<tr><td>'.$langs->transnoentities('DoliComptaExpertClientTtlIndicators').'</td><td>';
	print '<input type="number" name="cache_ttl_indicators" value="'.(int) ($object->cache_ttl_indicators ?: getDolGlobalInt('DOLICOMPTAEXPERT_DEFAULT_TTL_INDICATORS', 900)).'">';
	print '</td></tr>';

	print '<tr><td>'.$langs->transnoentities('DoliComptaExpertClientTtlLedger').'</td><td>';
	print '<input type="number" name="cache_ttl_ledger" value="'.(int) ($object->cache_ttl_ledger ?: getDolGlobalInt('DOLICOMPTAEXPERT_DEFAULT_TTL_LEDGER', 300)).'">';
	print '</td></tr>';

	print '<tr><td>'.$form->textwithpicto($langs->transnoentities('NotePrivate'), '').'</td><td>';
	print '<textarea class="centpercent" name="note_private" rows="4">'.dolPrintHTMLForTextArea($object->note_private ?? '').'</textarea>';
	print '</td></tr>';

	print '</table>';

	print '<div class="center">';
	print '<input type="submit" class="button" name="save" value="'.dolPrintHTMLForAttribute($langs->transnoentities('Save')).'">';
	print ' &nbsp; ';
	print '<input type="submit" class="button" name="cancel" value="'.dolPrintHTMLForAttribute($langs->transnoentities('Cancel')).'">';
	print '</div>';
	print '</form>';
} else {
	// Card view with tabs
	$head = dolicomptaexpert_prepare_head(array('id' => $object->id));
	print dol_get_fiche_head($head, 'client', $langs->transnoentities('DoliComptaExpertClient'), -1, 'dolicomptaexpert_color@dolicomptaexpert');

	print '<div class="fichecenter">';
	print '<div class="fichehalfleft">';

	print '<table class="border centpercent">';

	print '<tr><td class="titlefield">'.$langs->transnoentities('DoliComptaExpertClientRef').'</td><td>'.dolPrintLabel($object->ref).'</td></tr>';
	print '<tr><td>'.$langs->transnoentities('DoliComptaExpertClientLabel').'</td><td>'.dolPrintLabel($object->label).'</td></tr>';
	print '<tr><td>'.$langs->transnoentities('Type').'</td><td>'.($object->type == 'fec' ? $langs->transnoentities('DoliComptaExpertTypeFec') : 'Dolibarr + AccountancyToolbox').'</td></tr>';
	print '<tr><td>'.$langs->transnoentities('DoliComptaExpertClientUrl').'</td><td>'.dolPrintText($object->dolibarr_url ?? '').'</td></tr>';
	print '<tr><td>'.$langs->transnoentities('DoliComptaExpertCollaborator').'</td><td>';
	$fetchedCollab = new User($db);
	if (!empty($object->fk_user_collab) && $fetchedCollab->fetch((int) $object->fk_user_collab) > 0) {
		print $fetchedCollab->getNomUrl(1);
	}
	print '</td></tr>';
	print '<tr><td>'.$langs->transnoentities('DoliComptaExpertClientStatus').'</td><td>'.$object->getLibStatus($object->status).' '.img_picto('', dolicomptaexpert_client_status_picto($object->status)).'</td></tr>';
	print '<tr><td>'.$langs->transnoentities('DoliComptaExpertClientLastSync').'</td><td>'.($object->last_sync ? dol_print_date($object->last_sync, 'dayhour') : $langs->transnoentities('Never')).'</td></tr>';

	print '</table>';
	print '</div>';
	print '</div>';

	print '<div class="tabsAction">';
	if ($user->hasRight('dolicomptaexpert', 'client', 'write')) {
		print '<a class="butAction" href="'.dol_buildpath('/dolicomptaexpert/client.php?action=edit&id=', 1).((int) $object->id).'">'.$langs->transnoentities('Modify').'</a>';
		print '<a class="butAction" href="'.dol_buildpath('/dolicomptaexpert/client.php?action=ping&id=', 1).((int) $object->id).'&token='.newToken().'">'.$langs->transnoentities('DoliComptaExpertPingTest').'</a>';
		print '<a class="butActionDelete" href="'.dol_buildpath('/dolicomptaexpert/client.php?action=delete&id=', 1).((int) $object->id).'&token='.newToken().'">'.$langs->transnoentities('Delete').'</a>';
	}
	print '</div>';

	print dol_get_fiche_end();
}

llxFooter();
$db->close();
