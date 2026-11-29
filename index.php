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
 * \file		index.php
 * \ingroup	dolicomptaexpert
 * \brief		Home page of the DoliCompta+ Expert portal: list of client dossiers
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
require_once __DIR__.'/class/dolicomptaexpertcache.class.php';
require_once __DIR__.'/lib/dolicomptaexpert.lib.php';

global $db, $langs, $user;

// Load translation files required by the page
$langs->loadLangs(array('dolicomptaexpert@dolicomptaexpert', 'companies'));

// Security check
if (!$user->hasRight('dolicomptaexpert', 'read')) {
	accessforbidden();
}

// Actions
$action = GETPOST('action', 'aZ09');
if ($action == 'refreshcacheall' && $user->hasRight('dolicomptaexpert', 'client', 'write')) {
	$cache = new DoliComptaExpertCache($db);
	$clientForCache = new DoliComptaExpertClient($db);
	if ($clientForCache->fetchAll() >= 0) {
		foreach ($clientForCache->lines as $clientLineForCache) {
			$cache->clear((int) $clientLineForCache->rowid);
		}
		setEventMessages($langs->transnoentities('DoliComptaExpertRefresh'), null);
	}
}

/*
 * View
 */

$title = $langs->transnoentities('DoliComptaExpertClients');
$helpUrl = '';
llxHeader('', $title, $helpUrl);

print load_fiche_titre($title, '', 'dolicomptaexpert_color@dolicomptaexpert');

$client = new DoliComptaExpertClient($db);
$nbClients = $client->fetchAllVisible($user, '');

if ($nbClients < 0) {
	setEventMessages($client->error, null, 'errors');
} elseif ($nbClients == 0) {
	print '<div class="opacitymedium">'.$langs->transnoentities('DoliComptaExpertNoClients').'</div>';
} else {
	$cache = new DoliComptaExpertCache($db);

	print '<div class="div-table-responsive">';
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre">';
	print '<th>'.$langs->transnoentities('DoliComptaExpertClientRef').'</th>';
	print '<th>'.$langs->transnoentities('DoliComptaExpertClientLabel').'</th>';
	print '<th>'.$langs->transnoentities('DoliComptaExpertClientUrl').'</th>';
	print '<th class="center">'.$langs->transnoentities('Status').'</th>';
	print '<th class="center">'.$langs->transnoentities('DoliComptaExpertClientLastSync').'</th>';
	print '<th class="center">'.$langs->transnoentities('DoliComptaExpertUpToDate').'</th>';
	print '<th class="center">'.$langs->transnoentities('Action').'</th>';
	print '</tr>';

	// Batch queries to avoid N+1: pending deadlines and last cache fetch per dossier
	$pendingDeadlines = array();
	$sqlPending = 'SELECT fk_client, COUNT(rowid) as nb FROM '.$db->prefix().'dolicomptaexpert_deadline';
	$sqlPending .= ' WHERE status = 0 GROUP BY fk_client';
	$resultPending = $db->query($sqlPending);
	if ($resultPending) {
		while ($objPending = $db->fetch_object($resultPending)) {
			$pendingDeadlines[(int) $objPending->fk_client] = (int) $objPending->nb;
		}
	}
	$nowSqlDate = dol_print_date(dol_now(), '%Y-%m-%d %H:%M:%S');

	foreach ($client->lines as $clientLine) {
		print '<tr class="oddeven">';
		print '<td>'.dolPrintHTMLForAttribute($clientLine->ref).'</td>';
		print '<td><a href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/client.php?id='.((int) $clientLine->rowid).'">'.dolPrintLabel($clientLine->label).'</a></td>';
		print '<td>'.dolPrintText($clientLine->dolibarr_url).'</td>';
		print '<td class="center">'.$client->getLibStatus((int) $clientLine->status).' '.img_picto('', dolicomptaexpert_client_status_picto((int) $clientLine->status)).'</td>';
		print '<td class="center">'.($clientLine->last_sync ? dol_print_date($db->jdate($clientLine->last_sync), 'dayhour') : '').'</td>';
		$nbPending = $pendingDeadlines[(int) $clientLine->rowid] ?? 0;
		$isUpToDate = ((int) $clientLine->status == 1 && $nbPending == 0);
		print '<td class="center">';
		if ($isUpToDate) {
			print '<span class="dolicomptaexpert-badge dolicomptaexpert-badge-ok">'.$langs->transnoentities('DoliComptaExpertUpToDate').'</span>';
		} elseif ($nbPending > 0) {
			print '<span class="dolicomptaexpert-badge dolicomptaexpert-badge-warn">'.((int) $nbPending).' '.$langs->transnoentities('DoliComptaExpertPendingDeadlines').'</span>';
		} else {
			print '<span class="dolicomptaexpert-badge dolicomptaexpert-badge-ko">'.$langs->transnoentities('DoliComptaExpertClientStatusError').'</span>';
		}
		print '</td>';
		print '<td class="center">';
		print '<a class="butAction small" href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/client.php?action=ping&id='.((int) $clientLine->rowid).'&token='.newToken().'">'.$langs->transnoentities('DoliComptaExpertPingTest').'</a>';
		print '</td>';
		print '</tr>';
	}
	print '</table>';
	print '</div>';
}

// End of page
llxFooter();
$db->close();
