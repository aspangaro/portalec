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
 * \file		tabs/balance.php
 * \ingroup	dolicomptaexpert
 * \brief		Trial balance of a client dossier, for a given period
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
$action = GETPOST('action', 'aZ09');

$object = new DoliComptaExpertClient($db);
if ($id <= 0 || $object->fetch($id) <= 0) {
	accessforbidden();
}

/* Actions */

$dateStart = GETPOST('date_start', 'alphanohtml');
$dateEnd = GETPOST('date_end', 'alphanohtml');
if ($action == 'refresh') {
	$cache = new DoliComptaExpertCache($db);
	$cache->clear($object->id, 'trialbalance');
}

/* Views */

llxHeader('', $object->label.' - '.$langs->transnoentities('DoliComptaExpertTrialBalance'));

$head = dolicomptaexpert_prepare_head(array('id' => $object->id));
print dol_get_fiche_head($head, 'balance', $langs->transnoentities('DoliComptaExpertTrialBalance'), -1, 'dolicomptaexpert_color@dolicomptaexpert');

// Period filter form
print '<form method="POST" action="'.dol_buildpath('/dolicomptaexpert/tabs/balance.php', 1).'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="id" value="'.((int) $object->id).'">';
print '<input type="hidden" name="action" value="refresh">';
print '<div class="inline-block">';
print $langs->transnoentities('DoliComptaExpertPeriodStart').' <input type="date" name="date_start" value="'.dolPrintHTMLForAttribute($dateStart).'">';
print ' '.$langs->transnoentities('DoliComptaExpertPeriodEnd').' <input type="date" name="date_end" value="'.dolPrintHTMLForAttribute($dateEnd).'">';
print ' <input type="submit" class="button small" value="'.dolPrintHTMLForAttribute($langs->transnoentities('Refresh')).'">';
print '</div>';
print '</form>';

$cache = new DoliComptaExpertCache($db);
$connector = new DoliComptaExpertConnector($object);
$ttl = max(0, (int) ($object->cache_ttl_ledger ?: getDolGlobalInt('DOLICOMPTAEXPERT_DEFAULT_TTL_LEDGER', 300)));

$params = array('start' => $dateStart, 'end' => $dateEnd);
$balance = $cache->remember($object->id, 'trialbalance', $params, $ttl, function () use ($connector, $dateStart, $dateEnd) {
	return $connector->fetchTrialBalance((string) $dateStart, (string) $dateEnd);
});

if ($balance === null) {
	setEventMessages($langs->transnoentities($connector->error ?: 'DoliComptaExpertErrConnectionFailed'), null, 'errors');
} else {
	print '<div class="div-table-responsive">';
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre">';
	print '<th>'.$langs->transnoentities('Account').'</th>';
	print '<th>'.$langs->transnoentities('Label').'</th>';
	print '<th class="right">'.$langs->transnoentities('Debit').'</th>';
	print '<th class="right">'.$langs->transnoentities('Credit').'</th>';
	print '<th class="right">'.$langs->transnoentities('Balance').'</th>';
	print '</tr>';

	foreach ($balance as $balanceLine) {
		if (!is_array($balanceLine)) {
			continue;
		}
		print '<tr class="oddeven">';
		print '<td>'.dolPrintLabel((string) ($balanceLine['numero_compte'] ?? '')).'</td>';
		print '<td>'.dolPrintText((string) ($balanceLine['label_compte'] ?? '')).'</td>';
		print '<td class="right">'.(!empty($balanceLine['debit']) ? price($balanceLine['debit']) : '').'</td>';
		print '<td class="right">'.(!empty($balanceLine['credit']) ? price($balanceLine['credit']) : '').'</td>';
		print '<td class="right">'.(!empty($balanceLine['solde']) ? price($balanceLine['solde']) : '').'</td>';
		print '</tr>';
	}
	print '</table>';
	print '</div>';
}

print dol_get_fiche_end();
llxFooter();
$db->close();
