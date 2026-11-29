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
 * \file		lib/dolicomptaexpert.lib.php
 * \ingroup	dolicomptaexpert
 * \brief		Helper functions for the DoliCompta+ Expert portal.
 */

/**
 * Return the tabs to show on a client dossier card
 *
 * @param  array<string,mixed> $params Array with key 'id' = client dossier id
 * @return array<int,array<int,string>>
 */
function dolicomptaexpert_prepare_head(array $params): array
{
	global $langs, $user;

	$id = (int) ($params['id'] ?? 0);
	$head = array();
	$i = 0;

	$head[$i][0] = DOL_URL_ROOT.'/custom/dolicomptaexpert/client.php?id='.$id;
	$head[$i][1] = $langs->transnoentities('DoliComptaExpertTabClient');
	$head[$i][2] = 'client';
	$i++;

	$head[$i][0] = DOL_URL_ROOT.'/custom/dolicomptaexpert/tabs/indicators.php?id='.$id;
	$head[$i][1] = $langs->transnoentities('DoliComptaExpertTabIndicators');
	$head[$i][2] = 'indicators';
	$i++;

	if ($user->hasRight('dolicomptaexpert', 'accounting', 'read')) {
		$head[$i][0] = DOL_URL_ROOT.'/custom/dolicomptaexpert/tabs/ledger.php?id='.$id;
		$head[$i][1] = $langs->transnoentities('DoliComptaExpertTabLedger');
		$head[$i][2] = 'ledger';
		$i++;

		$head[$i][0] = DOL_URL_ROOT.'/custom/dolicomptaexpert/tabs/balance.php?id='.$id;
		$head[$i][1] = $langs->transnoentities('DoliComptaExpertTabBalance');
		$head[$i][2] = 'balance';
		$i++;
	}

	if ($user->hasRight('dolicomptaexpert', 'fec', 'write')) {
		$head[$i][0] = DOL_URL_ROOT.'/custom/dolicomptaexpert/tabs/fec.php?id='.$id;
		$head[$i][1] = $langs->transnoentities('DoliComptaExpertTabFec');
		$head[$i][2] = 'fec';
		$i++;
	}

	if ($user->hasRight('dolicomptaexpert', 'letter', 'write')) {
		$head[$i][0] = DOL_URL_ROOT.'/custom/dolicomptaexpert/letters.php?id='.$id;
		$head[$i][1] = $langs->transnoentities('DoliComptaExpertTabLetters');
		$head[$i][2] = 'letters';
		$i++;
	}

	if ($user->hasRight('dolicomptaexpert', 'revision', 'write')) {
		$head[$i][0] = DOL_URL_ROOT.'/custom/dolicomptaexpert/revision/revision.php?id='.$id;
		$head[$i][1] = $langs->transnoentities('DoliComptaExpertTabRevision');
		$head[$i][2] = 'revision';
		$i++;
	}

	return $head;
}

/**
 * Return the picto of a client dossier status
 *
 * @param  int $status Status code
 * @return string Picto name
 */
function dolicomptaexpert_client_status_picto(int $status): string
{
	if ($status == 1) {
		return 'statut4';
	}
	if ($status == 2) {
		return 'statut8';
	}
	return 'statut5';
}
