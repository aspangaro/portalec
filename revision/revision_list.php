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
 * \file		revision/revision_list.php
 * \ingroup	dolicomptaexpert
 * \brief		List of the revisions of all the visible dossiers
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

global $db, $langs, $user;

$langs->loadLangs(array('dolicomptaexpert@dolicomptaexpert', 'accountancy'));

if (!$user->hasRight('dolicomptaexpert', 'read')) {
	accessforbidden();
}

llxHeader('', $langs->transnoentities('DoliComptaExpertMenuRevisions'));

print load_fiche_titre($langs->transnoentities('DoliComptaExpertMenuRevisions'), '', 'dolicomptaexpert_color@dolicomptaexpert');

$sql = 'SELECT r.rowid, r.ref, r.fk_client, r.status, r.fiscalyear_start, r.fiscalyear_end, c.label as client_label';
$sql .= ' FROM '.$db->prefix().'dolicomptaexpert_revision as r';
$sql .= ' INNER JOIN '.$db->prefix().'dolicomptaexpert_client as c ON c.rowid = r.fk_client';

$visibleByAll = (!empty($user->admin) || $user->hasRight('dolicomptaexpert', 'client', 'write'));
if (!$visibleByAll) {
	$sql .= ' LEFT JOIN '.$db->prefix().'societe_commerciaux as sc ON sc.fk_soc = c.fk_soc AND sc.fk_user = '.((int) $user->id);
}
$sql .= ' WHERE c.entity IN ('.getEntity('dolicomptaexpert_client').')';
if (!$visibleByAll) {
	$sql .= ' AND (c.fk_user_collab = '.((int) $user->id).' OR sc.rowid IS NOT NULL)';
}
$sql .= $db->order('r.date_creation', 'DESC');

$result = $db->query($sql);
if (!$result) {
	setEventMessages($db->lasterror(), null, 'errors');
} else {
	print '<div class="div-table-responsive">';
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre">';
	print '<th>'.$langs->transnoentities('DoliComptaExpertRevisionRef').'</th>';
	print '<th>'.$langs->transnoentities('DoliComptaExpertClientLabel').'</th>';
	print '<th class="center">'.$langs->transnoentities('DoliComptaExpertPeriod').'</th>';
	print '<th class="center">'.$langs->transnoentities('Status').'</th>';
	print '</tr>';

	while ($obj = $db->fetch_object($result)) {
		print '<tr class="oddeven">';
		print '<td>'.dolPrintLabel($obj->ref).'</td>';
		print '<td><a href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/revision/revision.php?id='.((int) $obj->fk_client).'">'.dolPrintLabel($obj->client_label).'</a></td>';
		print '<td class="center">'.dolPrintLabel($obj->fiscalyear_start.' - '.$obj->fiscalyear_end).'</td>';
		print '<td class="center">'.$langs->transnoentities('DoliComptaExpertRevisionStatus'.$obj->status).'</td>';
		print '</tr>';
	}
	print '</table>';
	print '</div>';
}

llxFooter();
$db->close();
