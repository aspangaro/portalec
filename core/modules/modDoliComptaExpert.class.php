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
 * 	\defgroup   dolicomptaexpert     Module DoliComptaExpert
 *  \brief      DoliCompta+ Expert module descriptor.
 *
 *  \file       core/modules/modDoliComptaExpert.class.php
 *  \ingroup    dolicomptaexpert
 *  \brief      Description and activation file for module DoliCompta+ Expert
 */
include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 *  Description and activation class for module DoliCompta+ Expert
 *
 *  DoliCompta+ Expert is the portal side of the DoliCompta+ suite. It allows an
 *  accounting expert to remotely manage the accounting of its clients equipped
 *  with the AccountancyToolbox module (module id 432623), without logging into
 *  each client Dolibarr instance.
 */
class modDoliComptaExpert extends DolibarrModules
{
	/**
	 * Constructor. Define names, constants, directories, boxes, permissions
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		global $langs, $conf;

		$this->db = $db;

		$langs->loadLangs(array('dolicomptaexpert@dolicomptaexpert', 'companies', 'accountancy'));

		// Id for module (must be unique). AccountancyToolbox module id is 432623,
		// the portal uses the reserved range +10 (432623 + 10).
		$this->numero = 432633;

		// Key text used to identify module (for permissions, menus, etc...)
		$this->rights_class = 'dolicomptaexpert';

		// Family can be 'crm','financial','hr','projects','products','ecm','technic','interface','other'
		$this->family = 'Inovea Conseil';
		$this->module_position = 90;

		// Module label (no space allowed), used if translation string 'ModuleXXXName' not found
		$this->name = 'DoliComptaExpert';

		// Module description, used if translation string 'ModuleXXXDesc' not found
		$this->description = 'DoliComptaExpertDescription';
		$this->descriptionlong = 'DoliComptaExpertDescriptionLong';

		// Author
		$this->editor_name = '<b>Inovea Conseil</b>';
		$this->editor_url = 'https://www.inovea-conseil.com';
		$this->editor_squarred_logo = 'inoveaconseil@dolicomptaexpert';

		// Possible values for version are: 'development', 'experimental', 'dolibarr', 'dolibarr_deprecated' or a version string like 'x.y.z'
		$this->version = '0.2.0';

		// Key used in llx_const table to save module status enabled/disabled
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);

		// Name of image file used for this module
		$this->picto = 'dolicomptaexpert_color@dolicomptaexpert';

		// Define some features supported by module
		$this->module_parts = array(
			'css' => array(
				'/dolicomptaexpert/css/dolicomptaexpert.css.php',
			),
		);

		// Data directories to create when module is enabled
				$this->dirs = array('/dolicomptaexpert/temp', '/dolicomptaexpert/fec', '/dolicomptaexpert/letters');

		// Config pages
		$this->config_page_url = array('setup.php@dolicomptaexpert');

		// Dependencies
		$this->hidden = false;
		$this->depends = array();
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array('dolicomptaexpert@dolicomptaexpert');
		$this->phpmin = array(8, 1);
		$this->need_dolibarr_version = array(19, 0);

		// Messages at activation
		$this->warnings_activation = array();
		$this->warnings_activation_ext = array();

		// Constants
		$this->const = array(
			1 => array('DOLICOMPTAEXPERT_DEFAULT_TTL_INDICATORS', 'chaine', '900', 'DoliComptaExpertDefaultTtlIndicators', 0),
			2 => array('DOLICOMPTAEXPERT_DEFAULT_TTL_LEDGER', 'chaine', '300', 'DoliComptaExpertDefaultTtlLedger', 0),
			3 => array('DOLICOMPTAEXPERT_HTTP_TIMEOUT', 'chaine', '10', 'DoliComptaExpertHttpTimeout', 0),
			4 => array('DOLICOMPTAEXPERT_LEDGER_PAGE_SIZE', 'chaine', '100', 'DoliComptaExpertLedgerPageSize', 0),
			5 => array('DOLICOMPTAEXPERT_DOSSIER_ADDON', 'chaine', 'mod_dolicomptaexpert_pacioli', 'DoliComptaExpertNumberingModel', 0),
			6 => array('DOLICOMPTAEXPERT_PACIOLI_START', 'chaine', '1', 'DoliComptaExpertNumberingPacioliStart', 0),
			7 => array('DOLICOMPTAEXPERT_SAVARY_MASK', 'chaine', '{TTT}{AA}{0000}', 'DoliComptaExpertNumberingSavaryMask', 0),
			8 => array('DOLICOMPTAEXPERT_SAVARY_TTT', 'chaine', 'TTT', 'DoliComptaExpertNumberingSavaryTTT', 0),
		);

		if (!isset($conf->dolicomptaexpert) || !is_object($conf->dolicomptaexpert)) {
			$conf->dolicomptaexpert = new stdClass();
		}
		$conf->dolicomptaexpert->enabled = 0;

		// Array to add new pages in new tabs
		$this->tabs = array();

		// Dictionaries
		$this->dictionaries = array();

		// Boxes/Widgets: home widgets showing the dossiers of the logged
		// collaborator and their upcoming deadlines
		$this->boxes = array(
			0 => array('file' => 'box_dolicomptaexpert_myclients.php@dolicomptaexpert', 'note' => 'DoliComptaExpertBoxMyClients', 'enabledbydefaulton' => 'Home'),
			1 => array('file' => 'box_dolicomptaexpert_deadlines.php@dolicomptaexpert', 'note' => 'DoliComptaExpertBoxDeadlines', 'enabledbydefaulton' => 'Home'),
			2 => array('file' => 'box_dolicomptaexpert_legal.php@dolicomptaexpert', 'note' => 'DoliComptaExpertBoxLegal', 'enabledbydefaulton' => 'Home'),
		);

		// Cronjobs: periodic refresh of client indicators cache
		$datestart = dol_now();
		$this->cronjobs = array(
			0 => array(
				'label' => 'DoliComptaExpertCronRefreshCache',
				'jobtype' => 'method',
				'class' => 'dolicomptaexpert/class/dolicomptaexpertcron.class.php',
				'objectname' => 'DoliComptaExpertCron',
				'method' => 'refreshClientsCache',
				'parameters' => '',
				'comment' => 'Refresh the indicators cache of all active client instances',
				'frequency' => 15,
				'unitfrequency' => 60,
				'test' => 'isModEnabled("dolicomptaexpert")',
				'status' => 1,
				'datestart' => $datestart,
			),
		);

		// Permissions provided by this module
		$this->rights = array();
		$r = 0;

		$this->rights[$r][0] = $this->numero.sprintf('%02d', $r + 1);
		$this->rights[$r][1] = 'Read portal and client dossiers';
		$this->rights[$r][4] = 'read';
		$this->rights[$r][5] = '';
		$r++;

		$this->rights[$r][0] = $this->numero.sprintf('%02d', $r + 1);
		$this->rights[$r][1] = 'Create and configure client dossiers';
		$this->rights[$r][4] = 'client';
		$this->rights[$r][5] = 'write';
		$r++;

		$this->rights[$r][0] = $this->numero.sprintf('%02d', $r + 1);
		$this->rights[$r][1] = 'Read the full remote accounting (ledger, trial balance, FEC)';
		$this->rights[$r][4] = 'accounting';
		$this->rights[$r][5] = 'read';
		$r++;

		$this->rights[$r][0] = $this->numero.sprintf('%02d', $r + 1);
		$this->rights[$r][1] = 'Write into the remote accounting (lettering, entries)';
		$this->rights[$r][4] = 'accounting';
		$this->rights[$r][5] = 'write';
		$r++;

		$this->rights[$r][0] = $this->numero.sprintf('%02d', $r + 1);
		$this->rights[$r][1] = 'Manage revisions and teledeclaration';
		$this->rights[$r][4] = 'revision';
		$this->rights[$r][5] = 'write';
		$r++;

		$this->rights[$r][0] = $this->numero.sprintf('%02d', $r + 1);
		$this->rights[$r][1] = 'Manage deadlines of client dossiers';
		$this->rights[$r][4] = 'deadline';
		$this->rights[$r][5] = 'write';
		$r++;

		$this->rights[$r][0] = $this->numero.sprintf('%02d', $r + 1);
		$this->rights[$r][1] = 'Generate and manage letters of mission';
		$this->rights[$r][4] = 'letter';
		$this->rights[$r][5] = 'write';
		$r++;

		$this->rights[$r][0] = $this->numero.sprintf('%02d', $r + 1);
		$this->rights[$r][1] = 'Manage the legal tracking of client dossiers';
		$this->rights[$r][4] = 'legal';
		$this->rights[$r][5] = 'write';
		$r++;

		$this->rights[$r][0] = $this->numero.sprintf('%02d', $r + 1);
		$this->rights[$r][1] = 'Import FEC files into dossiers';
		$this->rights[$r][4] = 'fec';
		$this->rights[$r][5] = 'write';
		$r++;

		$this->rights[$r][0] = $this->numero.sprintf('%02d', $r + 1);
		$this->rights[$r][1] = 'Access to the module setup';
		$this->rights[$r][4] = 'setup';
		$this->rights[$r][5] = '';
		$r++;

		// Main menu entries
		$this->menu = array();
		$r = 0;

		$this->menu[$r] = array(
			'fk_menu' => 0,
			'type' => 'top',
			'titre' => 'DoliComptaExpertMenuPortal',
			'mainmenu' => 'dolicomptaexpert',
			'leftmenu' => 'dolicomptaexpert',
			'url' => '/dolicomptaexpert/index.php',
			'langs' => 'dolicomptaexpert@dolicomptaexpert',
			'position' => 100,
			'enabled' => 'isModEnabled("dolicomptaexpert")',
			'perms' => '$user->hasRight("dolicomptaexpert", "read")',
			'target' => '',
			'user' => 0,
		);
		$r++;

		$this->menu[$r] = array(
			'fk_menu' => 'fk_mainmenu=dolicomptaexpert',
			'type' => 'left',
			'titre' => 'DoliComptaExpertMenuClients',
			'mainmenu' => 'dolicomptaexpert',
			'leftmenu' => 'dolicomptaexpert_clients',
			'url' => '/dolicomptaexpert/index.php',
			'langs' => 'dolicomptaexpert@dolicomptaexpert',
			'position' => 110,
			'enabled' => 'isModEnabled("dolicomptaexpert")',
			'perms' => '$user->hasRight("dolicomptaexpert", "read")',
			'target' => '',
			'user' => 0,
		);
		$r++;

		$this->menu[$r] = array(
			'fk_menu' => 'fk_mainmenu=dolicomptaexpert',
			'type' => 'left',
			'titre' => 'DoliComptaExpertMenuNewClient',
			'mainmenu' => 'dolicomptaexpert',
			'leftmenu' => 'dolicomptaexpert_clients',
			'url' => '/dolicomptaexpert/client.php?action=create',
			'langs' => 'dolicomptaexpert@dolicomptaexpert',
			'position' => 120,
			'enabled' => 'isModEnabled("dolicomptaexpert")',
			'perms' => '$user->hasRight("dolicomptaexpert", "client", "write")',
			'target' => '',
			'user' => 0,
		);
		$r++;

		$this->menu[$r] = array(
			'fk_menu' => 'fk_mainmenu=dolicomptaexpert',
			'type' => 'left',
			'titre' => 'DoliComptaExpertMenuDeadlines',
			'mainmenu' => 'dolicomptaexpert',
			'leftmenu' => 'dolicomptaexpert_deadlines',
			'url' => '/dolicomptaexpert/deadlines.php',
			'langs' => 'dolicomptaexpert@dolicomptaexpert',
			'position' => 125,
			'enabled' => 'isModEnabled("dolicomptaexpert")',
			'perms' => '$user->hasRight("dolicomptaexpert", "read")',
			'target' => '',
			'user' => 0,
		);
		$r++;

		$this->menu[$r] = array(
			'fk_menu' => 'fk_mainmenu=dolicomptaexpert',
			'type' => 'left',
			'titre' => 'DoliComptaExpertMenuLetters',
			'mainmenu' => 'dolicomptaexpert',
			'leftmenu' => 'dolicomptaexpert_letters',
			'url' => '/dolicomptaexpert/letters.php',
			'langs' => 'dolicomptaexpert@dolicomptaexpert',
			'position' => 127,
			'enabled' => 'isModEnabled("dolicomptaexpert")',
			'perms' => '$user->hasRight("dolicomptaexpert", "letter", "write")',
			'target' => '',
			'user' => 0,
		);
		$r++;

		$this->menu[$r] = array(
			'fk_menu' => 'fk_mainmenu=dolicomptaexpert',
			'type' => 'left',
			'titre' => 'DoliComptaExpertMenuLegal',
			'mainmenu' => 'dolicomptaexpert',
			'leftmenu' => 'dolicomptaexpert_legal',
			'url' => '/dolicomptaexpert/legal.php',
			'langs' => 'dolicomptaexpert@dolicomptaexpert',
			'position' => 128,
			'enabled' => 'isModEnabled("dolicomptaexpert")',
			'perms' => '$user->hasRight("dolicomptaexpert", "legal", "write")',
			'target' => '',
			'user' => 0,
		);
		$r++;

		$this->menu[$r] = array(
			'fk_menu' => 'fk_mainmenu=dolicomptaexpert',
			'type' => 'left',
			'titre' => 'DoliComptaExpertMenuRevisions',
			'mainmenu' => 'dolicomptaexpert',
			'leftmenu' => 'dolicomptaexpert_revisions',
			'url' => '/dolicomptaexpert/revision/revision_list.php',
			'langs' => 'dolicomptaexpert@dolicomptaexpert',
			'position' => 130,
			'enabled' => 'isModEnabled("dolicomptaexpert")',
			'perms' => '$user->hasRight("dolicomptaexpert", "read")',
			'target' => '',
			'user' => 0,
		);
		$r++;
	}

	/**
	 *  Function called when module is enabled.
	 *  The init function add constants, boxes, permissions and menus (defined in constructor) into Dolibarr database.
	 *  It also creates data directories
	 *
	 *  @param      string  $options    Options when enabling module ('', 'noboxes')
	 *  @return     int                 1 if OK, 0 if KO
	 */
	public function init($options = '')
	{
		$result = $this->_load_tables('/dolicomptaexpert/sql/');
		if ($result < 0) {
			return -1;
		}

		$sql = array();

		return $this->_init($sql, $options);
	}

	/**
	 *  Function called when module is disabled.
	 *  Remove from database constants, boxes and permissions from Dolibarr database.
	 *  Data directories are not deleted
	 *
	 *  @param      string	$options    Options when enabling module ('', 'noboxes')
	 *  @return     int                 1 if OK, 0 if KO
	 */
	public function remove($options = '')
	{
		$sql = array();

		return $this->_remove($sql, $options);
	}
}
