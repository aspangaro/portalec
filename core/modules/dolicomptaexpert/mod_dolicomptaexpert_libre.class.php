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
 * \file		core/modules/dolicomptaexpert/mod_dolicomptaexpert_libre.class.php
 * \ingroup	dolicomptaexpert
 * \brief		Free numbering model: the reference of the client dossier
 *				is typed manually on the creation form.
 */

require_once __DIR__.'/modules_dolicomptaexpert.php';

/**
 * Class of the free numbering model for client dossiers
 */
class mod_dolicomptaexpert_libre extends ModeleNumRefDossier
{
	/**
	 * @var string Model name
	 */
	public $position = 30;

	public $name = 'Libre';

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
		return $langs->transnoentities('DoliComptaExpertNumberingLibreDesc');
	}

	/**
	 * Return an example of numbering
	 *
	 * @return string Example
	 */
	public function getExample(): string
	{
		return '';
	}

	/**
	 * The free model can always be activated
	 *
	 * @param  Object $object Object
	 * @return bool True if OK
	 */
	public function canBeActivated($object): bool
	{
		return true;
	}

	/**
	 * Return the reference typed on the creation form (no automatic numbering)
	 *
	 * @param  Object $object Client dossier
	 * @param  string $mode   'next' or 'last'
	 * @return string|int Value if OK, <= 0 if KO
	 */
	public function getNextValue($object, $mode = 'next')
	{
		// The reference must be typed manually by the user on the creation form
		if ($mode == 'next' && !empty($object->ref)) {
			return $object->ref;
		}
		return '';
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
