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
 * \file		tabs/fec.php
 * \ingroup	dolicomptaexpert
 * \brief		FEC import and browse of a dossier: for clients not on
 *				Dolibarr, or to initialize a dossier coming from another software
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
require_once __DIR__.'/../class/dolicomptaexpertfec.class.php';
require_once __DIR__.'/../lib/dolicomptaexpert.lib.php';

global $db, $langs, $user;

$langs->loadLangs(array('dolicomptaexpert@dolicomptaexpert', 'accountancy'));

if (!$user->hasRight('dolicomptaexpert', 'fec', 'write')) {
	accessforbidden();
}

$id = GETPOSTINT('id');
$page = max(0, GETPOSTINT('page'));
$action = GETPOST('action', 'aZ09');

$object = new DoliComptaExpertClient($db);
if ($id <= 0 || $object->fetch($id) <= 0 || !$object->canBeAccessedBy($user)) {
	accessforbidden();
}

$fec = new DoliComptaExpertFec($db);

/* Actions */

if ($action == 'import' && !empty($_FILES['fecfile']['tmp_name'])) {
	if (function_exists('dol_is_file') ? dol_is_file($_FILES['fecfile']['tmp_name']) : is_file($_FILES['fecfile']['tmp_name'])) {
		$fecFileId = $fec->importFile($_FILES['fecfile']['tmp_name'], $_FILES['fecfile']['name'], (int) $object->id, $user);
		if ($fecFileId > 0) {
			setEventMessages($langs->transnoentities('DoliComptaExpertFecImported'), null);
		} else {
			setEventMessages($langs->transnoentities($fec->error ?: 'ErrorFailedToCopyFile'), null, 'errors');
		}
	} else {
		setEventMessages($langs->transnoentities('ErrorFileNotFound'), null, 'errors');
	}
}

/* Views */

llxHeader('', $object->label.' - FEC');

$head = dolicomptaexpert_prepare_head(array('id' => $object->id));
print dol_get_fiche_head($head, 'fec', 'FEC', -1, 'dolicomptaexpert_color@dolicomptaexpert');

// Import form
print '<form method="POST" action="'.dol_buildpath('/dolicomptaexpert/tabs/fec.php', 1).'"';
print ' enctype="multipart/form-data">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="id" value="'.((int) $object->id).'">';
print '<input type="hidden" name="action" value="import">';
print '<div class="inline-block">';
print $langs->transnoentities('DoliComptaExpertFecFileHelp');
print ' <input type="file" name="fecfile" accept=".txt,.csv,.fec">';
print ' <input type="submit" class="button" value="'.dolPrintHTMLForAttribute($langs->transnoentities('Upload')).'">';
print '</div>';
print '</form>';
print '<br>';

// Imported files
$nbFiles = $fec->fetchAllFilesOfClient((int) $object->id);
if ($nbFiles > 0) {
	print '<div class="div-table-responsive">';
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre">';
	print '<th>'.$langs->transnoentities('DoliComptaExpertRevisionRef').'</th>';
	print '<th>'.$langs->transnoentities('Filename').'</th>';
	print '<th class="right">'.$langs->transnoentities('Size').'</th>';
	print '<th class="right">'.$langs->transnoentities('DoliComptaExpertFecNbEntries').'</th>';
	print '<th class="center">'.$langs->transnoentities('DoliComptaExpertPeriodStart').'</th>';
	print '<th class="center">'.$langs->transnoentities('DoliComptaExpertPeriodEnd').'</th>';
	print '</tr>';
	foreach ($fec->lines as $fecFileLine) {
		print '<tr class="oddeven">';
		print '<td>'.dolPrintLabel($fecFileLine->ref).'</td>';
		print '<td>'.dolPrintLabel($fecFileLine->label).'</td>';
		print '<td class="right">'.dol_print_size((int) $fecFileLine->filesize).'</td>';
		print '<td class="right">'.(int) $fecFileLine->nb_entries.'</td>';
		print '<td class="center">'.dolPrintLabel($fecFileLine->date_start ?? '').'</td>';
		print '<td class="center">'.dolPrintLabel($fecFileLine->date_end ?? '').'</td>';
		print '</tr>';
	}
	print '</table>';
	print '</div>';
	print '<br>';
}

// Trial balance computed on the imported FEC
$fecBalance = $fec->computeTrialBalance((int) $object->id);
if (!empty($fecBalance)) {
	print load_fiche_titre($langs->transnoentities('DoliComptaExpertTrialBalance'), '', '');
	print '<div class="div-table-responsive">';
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre">';
	print '<th>'.$langs->transnoentities('Account').'</th>';
	print '<th>'.$langs->transnoentities('Label').'</th>';
	print '<th class="right">'.$langs->transnoentities('Debit').'</th>';
	print '<th class="right">'.$langs->transnoentities('Credit').'</th>';
	print '<th class="right">'.$langs->transnoentities('Balance').'</th>';
	print '</tr>';
	foreach ($fecBalance as $fecBalanceLine) {
		print '<tr class="oddeven">';
		print '<td>'.dolPrintLabel($fecBalanceLine['compte_num']).'</td>';
		print '<td>'.dolPrintText((string) $fecBalanceLine['compte_lib']).'</td>';
		print '<td class="right">'.price($fecBalanceLine['debit']).'</td>';
		print '<td class="right">'.price($fecBalanceLine['credit']).'</td>';
		print '<td class="right">'.price($fecBalanceLine['solde']).'</td>';
		print '</tr>';
	}
	print '</table>';
	print '</div>';
	print '<br>';

	// Entries (page by page)
	$pageSize = max(20, (int) getDolGlobalInt('DOLICOMPTAEXPERT_LEDGER_PAGE_SIZE', 100));
	$fecEntries = $fec->fetchEntriesOfClient((int) $object->id, $page, $pageSize);

	print load_fiche_titre($langs->transnoentities('DoliComptaExpertLedgerEntries'), '', '');

	print '<div class="div-table-responsive">';
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre">';
	print '<th>'.$langs->transnoentities('EcritureNum').'</th>';
	print '<th>'.$langs->transnoentities('Date').'</th>';
	print '<th>'.$langs->transnoentities('Journal').'</th>';
	print '<th>'.$langs->transnoentities('Account').'</th>';
	print '<th>'.$langs->transnoentities('Piece').'</th>';
	print '<th>'.$langs->transnoentities('Label').'</th>';
	print '<th class="right">'.$langs->transnoentities('Debit').'</th>';
	print '<th class="right">'.$langs->transnoentities('Credit').'</th>';
	print '</tr>';
	foreach ($fecEntries as $fecEntry) {
		print '<tr class="oddeven">';
		print '<td>'.dolPrintLabel($fecEntry['ecriture_num']).'</td>';
		print '<td>'.dolPrintLabel($fecEntry['ecriture_date']).'</td>';
		print '<td>'.dolPrintLabel($fecEntry['journal_code']).'</td>';
		print '<td>'.dolPrintLabel($fecEntry['compte_num']).'</td>';
		print '<td>'.dolPrintLabel($fecEntry['piece_ref']).'</td>';
		print '<td>'.dolPrintText((string) $fecEntry['label_operation']).'</td>';
		print '<td class="right">'.(!empty($fecEntry['debit']) ? price($fecEntry['debit']) : '').'</td>';
		print '<td class="right">'.(!empty($fecEntry['credit']) ? price($fecEntry['credit']) : '').'</td>';
		print '</tr>';
	}
	print '</table>';
	print '</div>';

	print '<div class="center">';
	if ($page > 0) {
		print '<a class="butAction small" href="'.dol_buildpath('/dolicomptaexpert/tabs/fec.php?id=', 1).((int) $object->id).'&page='.($page - 1).'">'.$langs->transnoentities('PreviousPage').'</a>';
	}
	if (count($fecEntries) >= $pageSize) {
		print ' <a class="butAction small" href="'.dol_buildpath('/dolicomptaexpert/tabs/fec.php?id=', 1).((int) $object->id).'&page='.($page + 1).'">'.$langs->transnoentities('NextPage').'</a>';
	}
	print '</div>';
}

print dol_get_fiche_end();
llxFooter();
$db->close();
