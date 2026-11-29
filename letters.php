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
 * \file		letters.php
 * \ingroup	dolicomptaexpert
 * \brief		Letters of mission: list, creation prefilled with the dossier
 *				indicators, ODT generation from the module template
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
require_once __DIR__.'/class/dolicomptaexpertletter.class.php';
require_once __DIR__.'/class/dolicomptaexpertconnector.class.php';
require_once __DIR__.'/class/dolicomptaexpertcache.class.php';
require_once __DIR__.'/lib/dolicomptaexpert.lib.php';

global $db, $langs, $user;

$langs->loadLangs(array('dolicomptaexpert@dolicomptaexpert', 'companies'));

if (!$user->hasRight('dolicomptaexpert', 'letter', 'write')) {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');
$id = GETPOSTINT('id');				// letter id
$fkClient = GETPOSTINT('fk_client');	// dossier id (from the dossier tab)

$object = new DoliComptaExpertLetter($db);
if ($id > 0) {
	$object->fetch($id);
}

$client = new DoliComptaExpertClient($db);
if ($object->id > 0) {
	$fkClient = (int) $object->fk_client;
}
if ($fkClient > 0 && $client->fetch($fkClient) > 0) {
	if (!$client->canBeAccessedBy($user)) {
		accessforbidden();
	}
}

/* Actions */

if ($action == 'add' && $fkClient > 0) {
	$object = new DoliComptaExpertLetter($db);
	$object->fk_client = $fkClient;
	$object->letter_type = GETPOST('letter_type', 'aZ09');
	$object->title = GETPOST('title', 'alphanohtml');
	$object->mission_start = GETPOST('mission_start', 'alphanohtml');
	$object->mission_end = GETPOST('mission_end', 'alphanohtml');
	$object->fee_amount = price2num(GETPOST('fee_amount', 'alpha'));

	// Snapshot the current indicators of the dossier (cache first)
	$indicators = array();
	if ($client->id > 0 && $client->type == 'dolibarr') {
		$cache = new DoliComptaExpertCache($db);
		$connector = new DoliComptaExpertConnector($client);
		$ttl = max(60, (int) ($client->cache_ttl_indicators ?: getDolGlobalInt('DOLICOMPTAEXPERT_DEFAULT_TTL_INDICATORS', 900)));
		$indicators = (array) $cache->remember($client->id, 'indicators', array(), $ttl, function () use ($connector) {
			return $connector->fetchIndicators();
		});
	}
	$object->indicators_snapshot = json_encode($indicators);

	$newId = $object->create($user);
	if ($newId < 0) {
		setEventMessages('Failed to create the letter', null, 'errors');
	} else {
		setEventMessages($langs->transnoentities('RecordSaved'), null);
		header('Location: '.DOL_URL_ROOT.'/custom/dolicomptaexpert/letters.php?id='.$newId);
		exit;
	}
}

if ($action == 'generate' && $object->id > 0) {
	$indicators = array();
	if (is_string($object->indicators_snapshot) && $object->indicators_snapshot !== '') {
		$decodedSnapshot = json_decode($object->indicators_snapshot, true);
		if (is_array($decodedSnapshot)) {
			$indicators = $decodedSnapshot;
		}
	}
	$filename = $object->generateDocument($client, $indicators, $user);
	if ($filename === '') {
		setEventMessages($langs->transnoentities($object->error ?: 'ErrorFailedToWriteFile'), null, 'errors');
	} else {
		setEventMessages($langs->transnoentities('DoliComptaExpertLetterGenerated'), null);
	}
	$action = 'view';
}

if ($action == 'setstatus' && $object->id > 0) {
	$newStatus = GETPOSTINT('status');
	$object->setStatus($newStatus);
	setEventMessages($langs->transnoentities('RecordSaved'), null);
	$action = 'view';
}

/* Views */

llxHeader('', $langs->transnoentities('DoliComptaExpertMenuLetters'));

if ($action == 'create' && $fkClient > 0) {
	print load_fiche_titre($langs->transnoentities('DoliComptaExpertLetterNew'), '', 'dolicomptaexpert_color@dolicomptaexpert');

	print '<form method="POST" action="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/letters.php">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="action" value="add">';
	print '<input type="hidden" name="fk_client" value="'.((int) $fkClient).'">';

	print '<table class="border centpercent">';
	print '<tr><td>'.$langs->transnoentities('DoliComptaExpertClientLabel').'</td><td>'.dolPrintLabel($client->label).'</td></tr>';
	print '<tr><td class="fieldrequired">'.$langs->transnoentities('Type').'</td><td>';
	print '<select name="letter_type" class="flat">';
	print '<option value="mission">'.$langs->transnoentities('DoliComptaExpertLetterTypeMission').'</option>';
	print '<option value="renewal">'.$langs->transnoentities('DoliComptaExpertLetterTypeRenewal').'</option>';
	print '<option value="addon">'.$langs->transnoentities('DoliComptaExpertLetterTypeAddon').'</option>';
	print '</select></td></tr>';
	print '<tr><td>'.$langs->transnoentities('Title').'</td><td>';
	print '<input class="minwidth300" type="text" name="title" value="'.dolPrintHTMLForAttribute(GETPOST('title', 'alphanohtml')).'">';
	print '</td></tr>';
	print '<tr><td>'.$langs->transnoentities('DoliComptaExpertMissionStart').'</td><td>';
	print '<input type="date" name="mission_start" value="'.dolPrintHTMLForAttribute(GETPOST('mission_start', 'alphanohtml')).'">';
	print '</td></tr>';
	print '<tr><td>'.$langs->transnoentities('DoliComptaExpertMissionEnd').'</td><td>';
	print '<input type="date" name="mission_end" value="'.dolPrintHTMLForAttribute(GETPOST('mission_end', 'alphanohtml')).'">';
	print '</td></tr>';
	print '<tr><td>'.$langs->transnoentities('DoliComptaExpertFeeAmount').'</td><td>';
	print '<input type="text" name="fee_amount" value="'.dolPrintHTMLForAttribute(GETPOST('fee_amount', 'alpha')).'">';
	print '</td></tr>';
	print '</table>';

	print '<div class="center"><input type="submit" class="button" value="'.dolPrintHTMLForAttribute($langs->transnoentities('Create')).'"></div>';
	print '</form>';
} else {
	// Dossier context: show the letters of the dossier, else all letters
	$head = null;
	if ($fkClient > 0) {
		$head = dolicomptaexpert_prepare_head(array('id' => $fkClient));
		print dol_get_fiche_head($head, 'letters', $langs->transnoentities('DoliComptaExpertTabLetters'), -1, 'dolicomptaexpert_color@dolicomptaexpert');
	} else {
		print load_fiche_titre($langs->transnoentities('DoliComptaExpertMenuLetters'), '', 'dolicomptaexpert_color@dolicomptaexpert');
	}

	if ($object->id > 0) {
		// Letter card
		print '<table class="border centpercent">';
		print '<tr><td class="titlefield">'.$langs->transnoentities('DoliComptaExpertRevisionRef').'</td><td>'.dolPrintLabel($object->ref).'</td></tr>';
		print '<tr><td>'.$langs->transnoentities('DoliComptaExpertClientLabel').'</td><td>'.dolPrintLabel($client->label).'</td></tr>';
		print '<tr><td>'.$langs->transnoentities('Type').'</td><td>'.dolPrintLabel($object->letter_type).'</td></tr>';
		print '<tr><td>'.$langs->transnoentities('DoliComptaExpertMissionStart').'</td><td>'.dolPrintLabel($object->mission_start ?? '').'</td></tr>';
		print '<tr><td>'.$langs->transnoentities('DoliComptaExpertMissionEnd').'</td><td>'.dolPrintLabel($object->mission_end ?? '').'</td></tr>';
		print '<tr><td>'.$langs->transnoentities('DoliComptaExpertFeeAmount').'</td><td>'.($object->fee_amount !== null ? price($object->fee_amount) : '').'</td></tr>';
		print '<tr><td>'.$langs->transnoentities('Status').'</td><td>'.$object->getLibStatus($object->status).'</td></tr>';
		print '<tr><td>'.$langs->transnoentities('Filename').'</td><td>'.dolPrintLabel($object->filename ?? '').'</td></tr>';
		print '</table>';

		print '<div class="tabsAction">';
		if ($object->status < DoliComptaExpertLetter::STATUS_GENERATED) {
			print '<a class="butAction" href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/letters.php?action=generate&id='.((int) $object->id).'&token='.newToken().'">'.$langs->transnoentities('DoliComptaExpertLetterGenerate').'</a>';
		}
		if ($object->status == DoliComptaExpertLetter::STATUS_GENERATED) {
			print '<a class="butAction" href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/letters.php?action=setstatus&status=2&id='.((int) $object->id).'&token='.newToken().'">'.$langs->transnoentities('DoliComptaExpertLetterMarkSent').'</a>';
		}
		if ($object->status == DoliComptaExpertLetter::STATUS_SENT) {
			print '<a class="butAction" href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/letters.php?action=setstatus&status=3&id='.((int) $object->id).'&token='.newToken().'">'.$langs->transnoentities('DoliComptaExpertLetterMarkSigned').'</a>';
		}
		print '</div>';
	} else {
		// List
		print '<div class="tabsAction">';
		if ($fkClient > 0) {
			print '<a class="butAction" href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/letters.php?action=create&fk_client='.((int) $fkClient).'&token='.newToken().'">'.$langs->transnoentities('DoliComptaExpertLetterNew').'</a>';
		}
		print '</div>';

		$letterList = new DoliComptaExpertLetter($db);
		$nbLetters = $letterList->fetchAllOfClient($fkClient > 0 ? $fkClient : 0);

		if ($nbLetters > 0) {
			print '<div class="div-table-responsive">';
			print '<table class="noborder centpercent">';
			print '<tr class="liste_titre">';
			print '<th>'.$langs->transnoentities('DoliComptaExpertRevisionRef').'</th>';
			print '<th>'.$langs->transnoentities('DoliComptaExpertClientLabel').'</th>';
			print '<th>'.$langs->transnoentities('Type').'</th>';
			print '<th class="center">'.$langs->transnoentities('DoliComptaExpertMissionStart').'</th>';
			print '<th class="center">'.$langs->transnoentities('DoliComptaExpertMissionEnd').'</th>';
			print '<th class="center">'.$langs->transnoentities('Status').'</th>';
			print '</tr>';
			foreach ($letterList->lines as $letterLine) {
				print '<tr class="oddeven">';
				print '<td><a href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/letters.php?id='.((int) $letterLine->rowid).'">'.dolPrintLabel($letterLine->ref).'</a></td>';
				print '<td>'.dolPrintLabel($letterLine->client_label).'</td>';
				print '<td>'.dolPrintLabel($letterLine->letter_type).'</td>';
				print '<td class="center">'.dolPrintLabel($letterLine->mission_start ?? '').'</td>';
				print '<td class="center">'.dolPrintLabel($letterLine->mission_end ?? '').'</td>';
				print '<td class="center">'.$letterList->getLibStatus((int) $letterLine->status).'</td>';
				print '</tr>';
			}
			print '</table>';
			print '</div>';
		} else {
			print '<div class="opacitymedium">'.$langs->transnoentities('DoliComptaExpertNoLetters').'</div>';
		}
	}

	if ($fkClient > 0) {
		print dol_get_fiche_end();
	}
}

llxFooter();
$db->close();
