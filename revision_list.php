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
 * \file		revision_list.php
 * \ingroup	dolicomptaexpert
 * \brief		List of dossier revisions of all client dossiers
 */

// Load Dolibarr environment
$res = 0;
if (!$res && file_exists("../main.inc.php")) {
	$res = @include "../main.inc.php";
}
if (!$res) {
	die('Include of main fails');
}

require_once __DIR__.'/class/dolicomptaexpertclient.class.php';

global $db, $langs, $user;

$langs->load('dolicomptaexpert@dolicomptaexpert');

if (!$user->hasRight('dolicomptaexpert', 'read')) {
	accessforbidden();
}

llxHeader('', $langs->transnoentities('DoliComptaExpertMenuRevisions'));

print load_fiche_titre($langs->transnoentities('DoliComptaExpertMenuRevisions'), '', 'dolicomptaexpert_color@dolicomptaexpert');

$sqlSelect = 'SELECT r.rowid, r.ref, r.fk_client, r.status, r.fiscalyear_start, r.fiscalyear_end, c.label as client_label';
$sqlSelect .= ' FROM '.MAIN_DB_PREFIX.'dolicomptaexpert_revision as r';
$sqlSelect .= ' LEFT JOIN '.MAIN_DB_PREFIX.'dolicomptaexpert_client as c ON c.rowid = r.fk_client';
$sqlSelect .= ' WHERE c.entity IN ('.getEntity('dolicomptaexpert_client').')';
$sqlSelect .= ' ORDER BY r.date_creation DESC';

$result = $db->query($sqlSelect);
if (!$result) {
	setEventMessages($db->lasterror(), null, 'errors');
} else {
	print '<div class="div-table-responsive">';
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre">';
	print '<th>'.$langs->transnoentities('DoliComptaExpertRevisionRef').'</th>';
	print '<th>'.$langs->transnoentities('DoliComptaExpertClientLabel').'</th>';
	print '<th>'.$langs->transnoentities('DoliComptaExpertPeriod').'</th>';
	print '<th class="center">'.$langs->transnoentities('Status').'</th>';
	print '</tr>';

	while ($obj = $db->fetch_object($result)) {
		print '<tr class="oddeven">';
		print '<td>'.dolPrintLabel($obj->ref).'</td>';
		print '<td><a href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/client.php?id='.((int) $obj->fk_client).'">'.dolPrintLabel($obj->client_label).'</a></td>';
		print '<td>'.dolPrintLabel($obj->fiscalyear_start.' - '.$obj->fiscalyear_end).'</td>';
		print '<td class="center">'.$langs->transnoentities('DoliComptaExpertRevisionStatus'.$obj->status).'</td>';
		print '</tr>';
	}
	print '</table>';
	print '</div>';
}

llxFooter();
$db->close();
