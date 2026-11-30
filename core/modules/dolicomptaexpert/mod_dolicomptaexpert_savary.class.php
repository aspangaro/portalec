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
 * \file		core/modules/dolicomptaexpert/mod_dolicomptaexpert_savary.class.php
 * \ingroup	dolicomptaexpert
 * \brief		Mask based numbering model of client dossiers, named after
 *				Jacques Savary, author of "Le Parfait Negociant" (1675).
 *
 * Supported mask tokens:
 * - {TTT} : establishment code (3 chars, constant DOLICOMPTAEXPERT_SAVARY_TTT)
 * - {AA}  : accounting year on 2 digits (year of creation, -1 if fiscal year end is in the first semester)
 * - {YY}  : alias of {AA}
 * - {0000}: counter on as many digits as zeros (4 to 6)
 * Any other character of the mask is literal (e.g. mask '{TTT}AA{0000}'
 * matches the AAAAYY{0000} pattern where the establishment is TTT).
 */

require_once __DIR__.'/modules_dolicomptaexpert.php';

/**
 * Class of the numbering model Savary for client dossiers
 */
class mod_dolicomptaexpert_savary extends ModeleNumRefDossier
{
	/**
	 * @var string Model name
	 */
	public $position = 20;

	public $name = 'Savary';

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

		$text = $langs->transnoentities('DoliComptaExpertNumberingSavaryDesc', $this->getExample());

		// Inline parameters of the model, like the Mercure row of the invoice setup
		$text .= '<br><br>';
		$text .= '<form method="POST" action="'.dol_buildpath('/dolicomptaexpert/admin/setup.php', 1).'">';
		$text .= '<input type="hidden" name="token" value="'.newToken().'">';
		$text .= '<input type="hidden" name="action" value="setmodparams">';
		$text .= '<input type="hidden" name="params_addon" value="mod_dolicomptaexpert_savary">';
		$text .= '<span class="hideonsmartphone">'.$langs->transnoentities('DoliComptaExpertNumberingSavaryMask').' ';
		$text .= '</span><input class="flat minwidth150" type="text" name="DOLICOMPTAEXPERT_SAVARY_MASK" value="'.dolPrintHTMLForAttribute($this->getMask()).'">';
		$text .= '<span class="hideonsmartphone"> '.$langs->transnoentities('DoliComptaExpertNumberingSavaryTTT').' ';
		$text .= '</span><input class="flat minwidth80" type="text" name="DOLICOMPTAEXPERT_SAVARY_TTT" value="'.dolPrintHTMLForAttribute(getDolGlobalString('DOLICOMPTAEXPERT_SAVARY_TTT', 'TTT')).'">';
		$text .= ' <input type="submit" class="button small" value="'.dolPrintHTMLForAttribute($langs->transnoentities('Save')).'">';
		$text .= '</form>';

		return $text;
	}

	/**
	 * Return the current mask
	 *
	 * @return string Mask
	 */
	public function getMask(): string
	{
		$mask = getDolGlobalString('DOLICOMPTAEXPERT_SAVARY_MASK', '');
		if ($mask === '') {
			$mask = '{TTT}{AA}{0000}';
		}
		return $mask;
	}

	/**
	 * Return an example of numbering
	 *
	 * @return string Example
	 */
	public function getExample(): string
	{
		$refPrefix = $this->getPrefixPart();
		$counterLength = $this->getCounterLength();

		return $refPrefix.sprintf('%0'.$counterLength.'d', 1);
	}

	/**
	 * Return the prefix part of the mask (all tokens except the counter)
	 *
	 * @return string Prefix
	 */
	public function getPrefixPart(): string
	{
		$mask = $this->getMask();
		$counterLength = $this->getCounterLength();

		// Remove the counter token to get the fixed prefix
		$prefixPart = preg_replace('/\{0{3,6}\}/', '', $mask);
		$prefixPart = $this->replaceTokens((string) $prefixPart);

		return $prefixPart;
	}

	/**
	 * Return the number of digits of the counter token
	 *
	 * @return int Number of digits (4 if no counter token)
	 */
	public function getCounterLength(): int
	{
		$mask = $this->getMask();
		if (preg_match('/\{(0{3,6})\}/', $mask, $regCounter)) {
			return strlen($regCounter[1]);
		}
		return 4;
	}

	/**
	 * Replace the non counter tokens of a mask by their value
	 *
	 * @param  string $maskPart Mask part (without the counter token)
	 * @return string Mask part with tokens replaced
	 */
	private function replaceTokens(string $maskPart): string
	{
		$establishmentCode = strtoupper(dol_substr(getDolGlobalString('DOLICOMPTAEXPERT_SAVARY_TTT', 'TTT'), 0, 3));

		$year2 = dol_print_date(dol_now(), '%y');

		$maskPart = str_replace('{TTT}', $establishmentCode, $maskPart);
		$maskPart = str_replace('{YY}', $year2, $maskPart);
		$maskPart = str_replace('{AA}', $year2, $maskPart);

		return $maskPart;
	}

	/**
	 * Test if the model can be activated: the mask must contain a counter token
	 *
	 * @param  Object $object Object
	 * @return bool True if OK
	 */
	public function canBeActivated($object): bool
	{
		global $langs;

		$langs->load('dolicomptaexpert@dolicomptaexpert');

		$mask = $this->getMask();
		if (!preg_match('/\{0{3,6}\}/', $mask)) {
			$this->error = $langs->transnoentities('DoliComptaExpertNumberingErrNoCounter');
			return false;
		}

		if (strlen($this->getPrefixPart()) + $this->getCounterLength() > 64) {
			$this->error = $langs->transnoentities('DoliComptaExpertNumberingErrMaskTooLong');
			return false;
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

		$prefixPart = $this->getPrefixPart();
		$counterLength = $this->getCounterLength();

		$sql = 'SELECT MAX(CAST(SUBSTRING(ref FROM '.(strlen($prefixPart) + 1).') AS SIGNED)) as max';
		$sql .= ' FROM '.$db->prefix().'dolicomptaexpert_client';
		$sql .= " WHERE ref LIKE '".$db->escape($prefixPart)."%'";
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
			return $prefixPart.sprintf('%0'.$counterLength.'d', $max);
		}

		$next = $max + 1;
		$maxCounter = (int) (pow(10, $counterLength) - 1);
		if ($next > $maxCounter) {
			$this->error = 'DoliComptaExpertNumberingErrOverflow';
			return -1;
		}

		$nextValue = $prefixPart.sprintf('%0'.$counterLength.'d', $next);
		dol_syslog(__METHOD__.' return '.$nextValue);

		return $nextValue;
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
