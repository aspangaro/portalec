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
 * \file		admin/setup.php
 * \ingroup	dolicomptaexpert
 * \brief		Setup page of the DoliCompta+ Expert portal (general parameters
 *				and numbering models of the client dossiers, like the invoice
 *				module setup)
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

require_once __DIR__.'/../core/modules/dolicomptaexpert/modules_dolicomptaexpert.php';

global $db, $langs, $user;

$langs->loadLangs(array('dolicomptaexpert@dolicomptaexpert', 'admin'));

if (!$user->admin && !$user->hasRight('dolicomptaexpert', 'setup')) {
	accessforbidden();
}

$action = GETPOST('action', 'aZ09');

/* Actions */

if ($action == 'update' && ($user->admin || $user->hasRight('dolicomptaexpert', 'setup'))) {
	$setupConstants = array(
		'DOLICOMPTAEXPERT_DEFAULT_TTL_INDICATORS' => max(60, GETPOSTINT('DOLICOMPTAEXPERT_DEFAULT_TTL_INDICATORS')),
		'DOLICOMPTAEXPERT_DEFAULT_TTL_LEDGER' => max(0, GETPOSTINT('DOLICOMPTAEXPERT_DEFAULT_TTL_LEDGER')),
		'DOLICOMPTAEXPERT_HTTP_TIMEOUT' => max(1, GETPOSTINT('DOLICOMPTAEXPERT_HTTP_TIMEOUT')),
		'DOLICOMPTAEXPERT_LEDGER_PAGE_SIZE' => max(1, GETPOSTINT('DOLICOMPTAEXPERT_LEDGER_PAGE_SIZE')),
	);
	foreach ($setupConstants as $setupKey => $setupValue) {
		dolibarr_set_const($db, $setupKey, (string) $setupValue, 'chaine', 0, '', 0);
	}
	setEventMessages($langs->transnoentities('SetupSaved'), null);
}

// Activate a numbering model (like the invoice module setup)
if ($action == 'setmod' && ($user->admin || $user->hasRight('dolicomptaexpert', 'setup'))) {
	$newAddonName = GETPOST('value', 'aZ09');

	$addonFiles = array(
		'mod_dolicomptaexpert_pacioli' => 'mod_dolicomptaexpert_pacioli.class.php',
		'mod_dolicomptaexpert_savary' => 'mod_dolicomptaexpert_savary.class.php',
		'mod_dolicomptaexpert_libre' => 'mod_dolicomptaexpert_libre.class.php',
	);

	if (isset($addonFiles[$newAddonName])) {
		require_once __DIR__.'/../core/modules/dolicomptaexpert/'.$addonFiles[$newAddonName];

		$newAddon = new $newAddonName();
		if ($newAddon->canBeActivated(null)) {
			dolibarr_set_const($db, 'DOLICOMPTAEXPERT_DOSSIER_ADDON', $newAddonName, 'chaine', 0, '', 0);
			setEventMessages($langs->transnoentities('SetupSaved'), null);
		} else {
			setEventMessages($newAddon->error, null, 'errors');
		}
	}
}

// Save the parameters of a numbering model (inline in its row, like Mercure)
if ($action == 'setmodparams' && ($user->admin || $user->hasRight('dolicomptaexpert', 'setup'))) {
	$paramsAddon = GETPOST('params_addon', 'aZ09');

	$addonConstants = array(
		'mod_dolicomptaexpert_pacioli' => array(
			'DOLICOMPTAEXPERT_PACIOLI_START' => max(1, GETPOSTINT('DOLICOMPTAEXPERT_PACIOLI_START')),
		),
		'mod_dolicomptaexpert_savary' => array(
			'DOLICOMPTAEXPERT_SAVARY_MASK' => preg_replace('/[^A-Za-z0-9{}]/', '', GETPOST('DOLICOMPTAEXPERT_SAVARY_MASK', 'nohtml')) ?: '{TTT}{AA}{0000}',
			'DOLICOMPTAEXPERT_SAVARY_TTT' => dol_substr(preg_replace('/[^A-Za-z0-9]/', '', GETPOST('DOLICOMPTAEXPERT_SAVARY_TTT', 'alphanohtml')), 0, 3) ?: 'TTT',
		),
	);

	if (isset($addonConstants[$paramsAddon])) {
		foreach ($addonConstants[$paramsAddon] as $paramKey => $paramValue) {
			dolibarr_set_const($db, $paramKey, (string) $paramValue, 'chaine', 0, '', 0);
		}
		setEventMessages($langs->transnoentities('SetupSaved'), null);
	}
}

/* Views */

llxHeader('', $langs->transnoentities('DoliComptaExpertSetup'));

$form = new Form($db);

print load_fiche_titre($langs->transnoentities('DoliComptaExpertSetup'), '', 'dolicomptaexpert_color@dolicomptaexpert');

// General parameters
print '<form method="POST" action="'.dol_buildpath('/dolicomptaexpert/admin/setup.php', 1).'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="update">';

print load_fiche_titre($langs->transnoentities('DoliComptaExpertSetupParameters'), '', '');

print '<div class="div-table-responsive">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<th>'.$langs->transnoentities('Parameter').'</th>';
print '<th>'.$langs->transnoentities('Value').'</th>';
print '</tr>';

$setupRows = array(
	'DOLICOMPTAEXPERT_DEFAULT_TTL_INDICATORS' => 'DoliComptaExpertDefaultTtlIndicators',
	'DOLICOMPTAEXPERT_DEFAULT_TTL_LEDGER' => 'DoliComptaExpertDefaultTtlLedger',
	'DOLICOMPTAEXPERT_HTTP_TIMEOUT' => 'DoliComptaExpertHttpTimeout',
	'DOLICOMPTAEXPERT_LEDGER_PAGE_SIZE' => 'DoliComptaExpertLedgerPageSize',
);

foreach ($setupRows as $setupKey => $setupLabel) {
	$currentValue = getDolGlobalString($setupKey);
	print '<tr class="oddeven">';
	print '<td>'.$langs->transnoentities($setupLabel).'</td>';
	print '<td><input type="number" name="'.$setupKey.'" value="'.dolPrintHTMLForAttribute($currentValue).'"></td>';
	print '</tr>';
}

print '</table>';
print '</div>';

print '<div class="center">';
print '<input type="submit" class="button" value="'.dolPrintHTMLForAttribute($langs->transnoentities('Save')).'">';
print '</div>';
print '</form>';

// Numbering module (same code block as the invoice module setup)

print load_fiche_titre($langs->transnoentities("DoliComptaExpertNumberingModel"), '', '');

print '<div class="div-table-responsive-no-min">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td>'.$langs->transnoentities("Name").'</td>';
print '<td>'.$langs->transnoentities("Description").'</td>';
print '<td class="nowrap">'.$langs->transnoentities("Example").'</td>';
print '<td class="center" width="60">'.$langs->transnoentities("Status").'</td>';
print '<td class="center" width="16">'.$langs->transnoentities("ShortInfo").'</td>';
print '</tr>'."\n";

clearstatcache();

$arrayofmodules = array();

$dirmodels = array_merge(array('dolicomptaexpert/'), array());

foreach ($dirmodels as $reldir) {
	$dir = dol_buildpath($reldir."core/modules/dolicomptaexpert/");
	if (is_dir($dir)) {
		$handle = opendir($dir);
		if (is_resource($handle)) {
			while (($file = readdir($handle)) !== false) {
				if (!is_dir($dir.$file) || (substr($file, 0, 1) != '.' && substr($file, 0, 3) != 'CVS')) {
					$filebis = $file;
					$classname = preg_replace('/(\.class)?\.php$/', '', $file);
					// For compatibility
					if (!is_file($dir.$filebis)) {
						$filebis = $file."/".$file.".modules.php";
						$classname = "mod_dolicomptaexpert_".$file;
					}
					if (is_readable($dir.$filebis) && (preg_match('/mod_/', $filebis) || preg_match('/mod_/', $classname)) && substr($filebis, dol_strlen($filebis) - 3, 3) == 'php') {
						// Loading the numbering class
						require_once $dir.$filebis;

						$module = new $classname($db);

						$arrayofmodules[] = $module;
					}
				}
			}
			closedir($handle);
		}
	}
}

$arrayofmodules = dol_sort_array($arrayofmodules, 'position');

foreach ($arrayofmodules as $module) {
	$file = dol_strtolower($module->getName($langs));
	if (!preg_match('/^mod_dolicomptaexpert_/', $file)) {
		$file = 'mod_dolicomptaexpert_'.$file;
	}

	// Show modules according to features level
	if ($module->version == 'development' && getDolGlobalInt('MAIN_FEATURES_LEVEL') < 2) {
		continue;
	}
	if ($module->version == 'experimental' && getDolGlobalInt('MAIN_FEATURES_LEVEL') < 1) {
		continue;
	}

	if ($module->isEnabled()) {
		print '<tr class="oddeven"><td width="100">';
		print preg_replace('/\-.*$/', '', preg_replace('/mod_dolicomptaexpert_/', '', $module->getName($langs)));
		print "</td><td>\n";
		print $module->info($langs);
		print '</td>';

		// Show example of numbering module
		print '<td class="nowrap">';
		$tmp = $module->getExample();
		if (preg_match('/^Error/', $tmp)) {
			$langs->load("errors");
			print '<div class="error">'.$langs->trans($tmp).'</div>';
		} elseif ($tmp == 'NotConfigured') {
			print '<span class="opacitymedium">'.$langs->trans($tmp).'</span>';
		} else {
			print $tmp;
		}
		print '</td>'."\n";

		print '<td class="center">';
		if (getDolGlobalString('DOLICOMPTAEXPERT_DOSSIER_ADDON') == $file || getDolGlobalString('DOLICOMPTAEXPERT_DOSSIER_ADDON').'.php' == $file) {
			print img_picto($langs->transnoentities("Activated"), 'switch_on');
		} else {
			print '<a class="reposition" href="'.$_SERVER["PHP_SELF"].'?action=setmod&token='.newToken().'&value='.preg_replace('/\.php$/', '', $file).'" alt="'.$langs->transnoentities("Default").'">'.img_picto($langs->transnoentities("Disabled"), 'switch_off').'</a>';
		}
		print '</td>';

		$htmltooltip = '';

		$htmltooltip .= ''.$langs->transnoentities("Version").': <b>'.$module->getVersion().'</b><br>';
		$nextval = $module->getNextValue(null, 'next');
		if ("$nextval" != $langs->transnoentities("NotAvailable")) {  // Keep " on nextval
			$htmltooltip .= $langs->transnoentities("DoliComptaExpertNumberingExample").': ';
			if ($nextval) {
				if (preg_match('/^Error/', $nextval) || $nextval == 'NotConfigured') {
					$nextval = $langs->trans($nextval);
				}
				$htmltooltip .= $nextval.'<br>';
			} else {
				$htmltooltip .= $langs->transnoentities($module->error).'<br>';
			}
		}

		print '<td class="center">';
		print $form->textwithpicto('', $htmltooltip, 1, 'info');

		if (getDolGlobalString('DOLICOMPTAEXPERT_DOSSIER_ADDON').'.php' == $file) {  // If module is the one used, we show existing errors
			if (!empty($module->error)) {
				dol_htmloutput_mesg($module->error, array(), 'error', 1);
			}
		}

		print '</td>';

		print "</tr>\n";
	}
}

print '</table>';
print '</div>';

llxFooter();
$db->close();
