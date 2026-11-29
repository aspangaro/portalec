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
 * \file		tabs/indicators.php
 * \ingroup	dolicomptaexpert
 * \brief		Accounting indicators of a client dossier, served through the cache
 */

// Load Dolibarr environment
$res = 0;
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res) {
	die('Include of main fails');
}

require_once __DIR__.'/../class/dolicomptaexpertclient.class.php';
require_once __DIR__.'/../class/dolicomptaexpertconnector.class.php';
require_once __DIR__.'/../class/dolicomptaexpertcache.class.php';
require_once __DIR__.'/../lib/dolicomptaexpert.lib.php';

global $db, $langs, $user;

$langs->loadLangs(array('dolicomptaexpert@dolicomptaexpert', 'accountancy'));

if (!$user->hasRight('dolicomptaexpert', 'read')) {
	accessforbidden();
}

$id = GETPOSTINT('id');
$action = GETPOST('action', 'aZ09');

$object = new DoliComptaExpertClient($db);
if ($id <= 0 || $object->fetch($id) <= 0) {
	accessforbidden();
}

/* Actions */

if ($action == 'refresh' && $user->hasRight('dolicomptaexpert', 'accounting', 'read')) {
	$cache = new DoliComptaExpertCache($db);
	$cache->clear($object->id, 'indicators');
}

/* Views */

llxHeader('', $object->label.' - '.$langs->transnoentities('DoliComptaExpertIndicators'));

$head = dolicomptaexpert_prepare_head(array('id' => $object->id));
print dol_get_fiche_head($head, 'indicators', $langs->transnoentities('DoliComptaExpertIndicators'), -1, 'dolicomptaexpert_color@dolicomptaexpert');

$cache = new DoliComptaExpertCache($db);
$connector = new DoliComptaExpertConnector($object);
$ttl = max(60, (int) ($object->cache_ttl_indicators ?: getDolGlobalInt('DOLICOMPTAEXPERT_DEFAULT_TTL_INDICATORS', 900)));

// The cache layer serves the stored payload when it is still valid,
// and fetches from the client Dolibarr only on miss (see the API contract)
$indicators = $cache->remember($object->id, 'indicators', array(), $ttl, function () use ($connector) {
	return $connector->fetchIndicators();
});

if ($indicators === null) {
	setEventMessages($langs->transnoentities($connector->error ?: 'DoliComptaExpertErrConnectionFailed'), null, 'errors');
} else {
	print '<div class="div-table-responsive">';
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre">';
	print '<th>'.$langs->transnoentities('DoliComptaExpertIndicators').'</th>';
	print '<th class="right">'.$langs->transnoentities('Value').'</th>';
	print '</tr>';

	foreach ($indicators as $indicatorKey => $indicatorValue) {
		if (!is_scalar($indicatorValue)) {
			continue;
		}
		print '<tr class="oddeven">';
		print '<td>'.dolPrintLabel($langs->transnoentities($indicatorKey) != $indicatorKey ? $langs->transnoentities($indicatorKey) : $indicatorKey).'</td>';
		print '<td class="right">'.dolPrintLabel((string) $indicatorValue).'</td>';
		print '</tr>';
	}
	print '</table>';
	print '</div>';
}

print '<div class="tabsAction">';
print '<a class="butAction" href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/tabs/indicators.php?action=refresh&id='.((int) $object->id).'&token='.newToken().'">'.$langs->transnoentities('DoliComptaExpertRefresh').'</a>';
print '</div>';

print dol_get_fiche_end();
llxFooter();
$db->close();
