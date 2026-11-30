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
 * \file		core/modules/dolicomptaexpert/modules_dolicomptaexpert.php
 * \ingroup	dolicomptaexpert
 * \brief		Base class for the numbering models of client dossiers
 */

// Load the Dolibarr ModeleNumRef base class when available
if (!class_exists('ModeleNumRef')) {
	$modeNumRefFile = DOL_DOCUMENT_ROOT.'/core/modules/modules.php';
	if (file_exists($modeNumRefFile)) {
		require_once $modeNumRefFile;
	}
}

if (!class_exists('ModeleNumRef')) {
	/**
	 * Minimal fallback of the Dolibarr ModeleNumRef base class
	 * (not present on every Dolibarr versions)
	 */
	abstract class ModeleNumRef
	{
		/**
		 * @var string Error code (or message)
		 */
		public $error = '';

		/**
		 * Return model name
		 *
		 * @param  ?Translate $langs Lang object
		 * @return string Model name
		 */
		public function getName($langs = null)
		{
			return isset($this->name) ? $this->name : '';
		}

		/**
		 * Return version of the numbering model
		 *
		 * @return string Version string
		 */
		public function getVersion()
		{
			global $langs;
			$langs->load('admin');
			return $langs->transnoentities('NotAvailable');
		}
	}
}

/**
 * Base class of the numbering models for client dossiers
 *
 * Like the invoice numbering models (Terre, Mercure, Mars), each model
 * is named after a figure of accounting history (Pacioli, Savary).
 */
abstract class ModeleNumRefDossier extends ModeleNumRef
{
	/**
	 * @var int Position of the model in the setup list (like the invoice models)
	 */
	public $position = 0;

	/**
	 * The model is always enabled (like the invoice numbering modules)
	 *
	 * @return bool True
	 */
	public function isEnabled()
	{
		return true;
	}

	/**
	 * Return next value for a client dossier
	 *
	 * @param  Object $object Client dossier
	 * @param  string $mode   'next' for next value or 'last' for last value
	 * @return string|int Value if OK, <= 0 if KO
	 */
	abstract public function getNextValue($object, $mode = 'next');
}

/**
 * Return the list of the available numbering models for client dossiers
 *
 * @return array<string,string> Array of model name => label
 */
function dolicomptaexpert_list_numbering_models(): array
{
	global $langs;

	$langs->load('dolicomptaexpert@dolicomptaexpert');

	return array(
		'mod_dolicomptaexpert_pacioli' => $langs->transnoentities('DoliComptaExpertNumberingPacioli'),
		'mod_dolicomptaexpert_savary' => $langs->transnoentities('DoliComptaExpertNumberingSavary'),
		'mod_dolicomptaexpert_libre' => $langs->transnoentities('DoliComptaExpertNumberingLibre'),
	);
}

/**
 * Return an instance of the numbering model selected in the module setup
 *
 * @param  DoliDB $db Database handler
 * @return ModeleNumRefDossier|null The model instance, null if not loadable
 */
function dolicomptaexpert_get_numbering_model(DoliDB $db): ?ModeleNumRefDossier
{
	$addonName = getDolGlobalString('DOLICOMPTAEXPERT_DOSSIER_ADDON', 'mod_dolicomptaexpert_pacioli');

	$addonFiles = array(
		'mod_dolicomptaexpert_pacioli' => 'mod_dolicomptaexpert_pacioli.class.php',
		'mod_dolicomptaexpert_savary' => 'mod_dolicomptaexpert_savary.class.php',
		'mod_dolicomptaexpert_libre' => 'mod_dolicomptaexpert_libre.class.php',
	);

	if (!isset($addonFiles[$addonName])) {
		dol_syslog(__METHOD__.' unknown numbering model '.$addonName, LOG_WARNING);
		return null;
	}

	require_once __DIR__.'/'.$addonFiles[$addonName];

	if (!class_exists($addonName)) {
		dol_syslog(__METHOD__.' class '.$addonName.' not found', LOG_WARNING);
		return null;
	}

	return new $addonName();
}
