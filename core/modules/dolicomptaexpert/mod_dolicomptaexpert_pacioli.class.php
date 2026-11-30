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
 * \file		core/modules/dolicomptaexpert/mod_dolicomptaexpert_pacioli.class.php
 * \ingroup	dolicomptaexpert
 * \brief		Simple incremental numbering model of client dossiers
 *				(6 digits, start value configurable), named after Luca
 *				Pacioli, father of the double-entry bookkeeping.
 */

require_once __DIR__.'/modules_dolicomptaexpert.php';

/**
 * Class of the numbering model Pacioli for client dossiers
 */
class mod_dolicomptaexpert_pacioli extends ModeleNumRefDossier
{
	/**
	 * @var string Model name
	 */
	public $position = 10;

	public $name = 'Pacioli';

	/**
	 * @var string Model version ('development', 'experimental', 'dolibarr' or version string)
	 */
	public $version = '0.2.0';

	/**
	 * @var string Error code (or message)
	 */
	public $error = '';

	/**
	 * Returns the description of the numbering model
	 *
	 * @param  Translate $langs Lang object to use for output
	 * @return string Descriptive text
	 */
	public function info(Translate $langs): string
	{
		$langs->load('dolicomptaexpert@dolicomptaexpert');

		$text = $langs->transnoentities('DoliComptaExpertNumberingPacioliDesc', $this->getExample());

		// Inline parameters of the model, like the Mercure row of the invoice setup
		$text .= '<br><br>';
		$text .= '<form method="POST" action="'.dol_buildpath('/dolicomptaexpert/admin/setup.php', 1).'">';
		$text .= '<input type="hidden" name="token" value="'.newToken().'">';
		$text .= '<input type="hidden" name="action" value="setmodparams">';
		$text .= '<input type="hidden" name="params_addon" value="mod_dolicomptaexpert_pacioli">';
		$text .= $langs->transnoentities('DoliComptaExpertNumberingPacioliStart').' ';
		$text .= '<input type="text" size="4" name="DOLICOMPTAEXPERT_PACIOLI_START" value="'.dolPrintHTMLForAttribute(getDolGlobalString('DOLICOMPTAEXPERT_PACIOLI_START', '1')).'">';
		$text .= ' <input type="submit" class="button small" value="'.dolPrintHTMLForAttribute($langs->transnoentities('Save')).'">';
		$text .= '</form>';

		return $text;
	}

	/**
	 * Return an example of numbering
	 *
	 * @return string Example
	 */
	public function getExample(): string
	{
		$startValue = max(0, (int) getDolGlobalString('DOLICOMPTAEXPERT_PACIOLI_START', '1'));
		return sprintf('%06d', $startValue);
	}

	/**
	 * Test if the model can be activated: check that the start value does not
	 * collide with an existing reference.
	 *
	 * @param  Object $object Object
	 * @return bool True if OK
	 */
	public function canBeActivated($object): bool
	{
		global $db, $langs;

		$langs->load('dolicomptaexpert@dolicomptaexpert');

		$startValue = max(0, (int) getDolGlobalString('DOLICOMPTAEXPERT_PACIOLI_START', '1'));
		if ($startValue <= 0) {
			$this->error = $langs->transnoentities('DoliComptaExpertNumberingErrBadStart');
			return false;
		}

		$sql = 'SELECT MAX(CAST(ref AS SIGNED)) as max';
		$sql .= ' FROM '.$db->prefix().'dolicomptaexpert_client';
		$sql .= " WHERE ref REGEXP '^[0-9]{1,6}$'";
		$sql .= ' AND entity IN ('.getEntity('dolicomptaexpert_client').')';

		$result = $db->query($sql);
		if ($result) {
			$obj = $db->fetch_object($result);
			$currentMax = (int) ($obj->max ?? 0);
			if ($startValue <= $currentMax) {
				$this->error = $langs->transnoentities('DoliComptaExpertNumberingErrCollision', (string) $startValue, (string) $currentMax);
				return false;
			}
		}

		return true;
	}

	/**
	 * Return next value not used or last value used
	 *
	 * @param  Object $object Client dossier
	 * @param  string $mode   'next' for next value or 'last' for last value
	 * @return string|int Value if OK, <= 0 if KO
	 */
	public function getNextValue($object, $mode = 'next')
	{
		global $db;

		$startValue = max(0, (int) getDolGlobalString('DOLICOMPTAEXPERT_PACIOLI_START', '1'));

		$sql = 'SELECT MAX(CAST(ref AS SIGNED)) as max';
		$sql .= ' FROM '.$db->prefix().'dolicomptaexpert_client';
		$sql .= " WHERE ref REGEXP '^[0-9]{1,6}$'";
		$sql .= ' AND entity IN ('.getEntity('dolicomptaexpert_client').')';

		dol_syslog(__METHOD__, LOG_DEBUG);
		$result = $db->query($sql);
		if (!$result) {
			$this->error = $db->lasterror();
			return -1;
		}

		$obj = $db->fetch_object($result);
		$max = (int) ($obj->max ?? 0);

		if ($mode == 'last') {
			return sprintf('%06d', $max);
		}

		$next = max($startValue, $max + 1);
		if ($next > 999999) {
			$this->error = 'DoliComptaExpertNumberingErrOverflow';
			return -1;
		}

		dol_syslog(__METHOD__.' return '.sprintf('%06d', $next));
		return sprintf('%06d', $next);
	}

	/**
	 * Return version of the numbering model
	 *
	 * @return string Version string
	 */
	public function getVersion(): string
	{
		return $this->version;
	}
}
