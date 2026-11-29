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
 * \file		tabs/ledger.php
 * \ingroup	dolicomptaexpert
 * \brief		Ledger entries of a client dossier, browsed page by page through the cache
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
require_once __DIR__.'/../class/dolicomptaexpertcache.class.php';
require_once __DIR__.'/../lib/dolicomptaexpert.lib.php';

global $db, $langs, $user;

$langs->loadLangs(array('dolicomptaexpert@dolicomptaexpert', 'accountancy'));

if (!$user->hasRight('dolicomptaexpert', 'accounting', 'read')) {
	accessforbidden();
}

$id = GETPOSTINT('id');
$page = max(0, GETPOSTINT('page'));
$action = GETPOST('action', 'aZ09');

$object = new DoliComptaExpertClient($db);
if ($id <= 0 || $object->fetch($id) <= 0) {
	accessforbidden();
}

/* Actions */

$selectedLines = GETPOSTARRAY('ledger_entry_lines');
if ($action == 'letter' || $action == 'unletter') {
	if (!$user->hasRight('dolicomptaexpert', 'accounting', 'write')) {
		accessforbidden();
	}
	$connector = new DoliComptaExpertConnector($object);
	if ($connector->lettering(array_map('intval', $selectedLines), ($action == 'unletter'))) {
		setEventMessages($langs->transnoentities('DoliComptaExpertLetteringDone'), null);
		$cache = new DoliComptaExpertCache($db);
		$cache->clear($object->id, 'ledger');
	} else {
		setEventMessages($langs->transnoentities('DoliComptaExpertLetteringKo'), null, 'errors');
	}
}

/* Views */

llxHeader('', $object->label.' - '.$langs->transnoentities('DoliComptaExpertLedgerEntries'));

$head = dolicomptaexpert_prepare_head(array('id' => $object->id));
print dol_get_fiche_head($head, 'ledger', $langs->transnoentities('DoliComptaExpertLedgerEntries'), -1, 'dolicomptaexpert_color@dolicomptaexpert');

$cache = new DoliComptaExpertCache($db);
$connector = new DoliComptaExpertConnector($object);
$ttl = max(0, (int) ($object->cache_ttl_ledger ?: getDolGlobalInt('DOLICOMPTAEXPERT_DEFAULT_TTL_LEDGER', 300)));

// Only the requested page is fetched, never the whole ledger
$params = array('page' => $page);
$entries = $cache->remember($object->id, 'ledger', $params, $ttl, function () use ($connector, $page) {
	return $connector->fetchLedgerEntries($page);
});

if ($entries === null) {
	setEventMessages($langs->transnoentities($connector->error ?: 'DoliComptaExpertErrConnectionFailed'), null, 'errors');
} else {
	$canWrite = $user->hasRight('dolicomptaexpert', 'accounting', 'write');

	print '<form method="POST" action="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/tabs/ledger.php">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="id" value="'.((int) $object->id).'">';
	print '<input type="hidden" name="page" value="'.((int) $page).'">';

	print '<div class="div-table-responsive">';
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre">';
	if ($canWrite) {
		print '<th></th>';
	}
	print '<th>'.$langs->transnoentities('Piece').'</th>';
	print '<th>'.$langs->transnoentities('Date').'</th>';
	print '<th>'.$langs->transnoentities('Journal').'</th>';
	print '<th>'.$langs->transnoentities('Account').'</th>';
	print '<th>'.$langs->transnoentities('Label').'</th>';
	print '<th class="right">'.$langs->transnoentities('Debit').'</th>';
	print '<th class="right">'.$langs->transnoentities('Credit').'</th>';
	print '<th>'.$langs->transnoentities('Lettering').'</th>';
	print '</tr>';

	foreach ($entries as $entry) {
		if (!is_array($entry)) {
			continue;
		}
		print '<tr class="oddeven">';
		if ($canWrite) {
			print '<td><input type="checkbox" name="ledger_entry_lines[]" value="'.(int) ($entry['id'] ?? 0).'"></td>';
		}
		print '<td>'.dolPrintLabel((string) ($entry['piece_num'] ?? $entry['id'])).'</td>';
		print '<td>'.dolPrintLabel((string) ($entry['doc_date'] ?? '')).'</td>';
		print '<td>'.dolPrintLabel((string) ($entry['code_journal'] ?? '')).'</td>';
		print '<td>'.dolPrintLabel((string) ($entry['numero_compte'] ?? '')).'</td>';
		print '<td>'.dolPrintText((string) ($entry['label_operation'] ?? '')).'</td>';
		print '<td class="right">'.(!empty($entry['debit']) ? price($entry['debit']) : '').'</td>';
		print '<td class="right">'.(!empty($entry['credit']) ? price($entry['credit']) : '').'</td>';
		print '<td>'.dolPrintLabel((string) ($entry['lettering_code'] ?? '')).'</td>';
		print '</tr>';
	}
	print '</table>';
	print '</div>';

	if ($canWrite) {
		print '<div class="center">';
		print '<button type="submit" class="button" name="action" value="letter">'.$langs->transnoentities('DoliComptaExpertLettering').'</button>';
		print ' ';
		print '<button type="submit" class="button" name="action" value="unletter">'.$langs->transnoentities('DoliComptaExpertUnletter').'</button>';
		print '</div>';
	}
	print '</form>';

	// Pagination links (previous / next page)
	print '<div class="center">';
	if ($page > 0) {
		print '<a class="butAction small" href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/tabs/ledger.php?id='.((int) $object->id).'&page='.($page - 1).'">'.$langs->transnoentities('PreviousPage').'</a>';
	}
	print ' '.dolPrintLabel(sprintf($langs->transnoentities('DoliComptaExpertPageOf'), (string) ($page + 1), '?')).' ';
	print '<a class="butAction small" href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/tabs/ledger.php?id='.((int) $object->id).'&page='.($page + 1).'">'.$langs->transnoentities('NextPage').'</a>';
	print '</div>';
}

print dol_get_fiche_end();
llxFooter();
$db->close();
