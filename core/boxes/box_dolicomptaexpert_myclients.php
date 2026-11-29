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
 * \file		core/boxes/box_dolicomptaexpert_myclients.php
 * \ingroup	dolicomptaexpert
 * \brief		Home widget: the dossiers of the logged collaborator and
 *				their up-to-date status
 */

include_once DOL_DOCUMENT_ROOT.'/core/boxes/modules_boxes.php';

/**
 * Class to manage the box showing the dossiers of the collaborator
 */
class box_dolicomptaexpert_myclients extends ModeleBoxes
{
	/**
	 * @var string Alphanumeric ID of the module
	 */
	public $module = 'dolicomptaexpert';

	/**
	 * @var string Box label
	 */
	public $boxlabel = 'DoliComptaExpertBoxMyClients';

	/**
	 * @var string Box icon
	 */
	public $boximg = 'dolicomptaexpert_color@dolicomptaexpert';

	/**
	 * @var string Position of the box
	 */
	public $boxorder = '1';

	/**
	 * @var DoliDB Database handler
	 */
	public $db;

	/**
	 * @var mixed Box parameter
	 */
	public $param;

	/**
	 * Constructor
	 *
	 * @param DoliDB $db    Database handler
	 * @param string $param More parameters
	 */
	public function __construct($db, $param = '')
	{
		global $user;

		$this->db = $db;

		$this->disablefortest = false;
		$this->dependsOnSkills = array();
		$this->enabled = isModEnabled('dolicomptaexpert') && $user->hasRight('dolicomptaexpert', 'read');
	}

	/**
	 * Load the box content into memory
	 *
	 * @param  int     $max Maximum number of records to load
	 * @return void
	 */
	public function loadBox($max = 5)
	{
		global $langs, $user;

		$this->max = $max;

		require_once __DIR__.'/../../class/dolicomptaexpertclient.class.php';
		require_once __DIR__.'/../../lib/dolicomptaexpert.lib.php';

		$langs->load('dolicomptaexpert@dolicomptaexpert');

		$this->info_box_head = array('text' => $langs->transnoentities('DoliComptaExpertBoxMyClients'));

		$client = new DoliComptaExpertClient($this->db);
		$nbClients = $client->fetchAllVisible($user, (string) DoliComptaExpertClient::STATUS_ACTIVE);

		// Pending deadlines per dossier (single query)
		$pendingDeadlines = array();
		$sqlPending = 'SELECT fk_client, COUNT(rowid) as nb FROM '.$this->db->prefix().'dolicomptaexpert_deadline';
		$sqlPending .= ' WHERE status = 0 GROUP BY fk_client';
		$resultPending = $this->db->query($sqlPending);
		if ($resultPending) {
			while ($objPending = $this->db->fetch_object($resultPending)) {
				$pendingDeadlines[(int) $objPending->fk_client] = (int) $objPending->nb;
			}
		}

		$this->info_box_contents = array();
		$lineIndex = 0;

		if ($nbClients < 0) {
			$this->info_box_contents[$lineIndex][0] = array('text' => $langs->transnoentities('Error'), 'maxlength' => 0);
			return;
		}

		foreach ($client->lines as $clientLine) {
			if ($lineIndex >= $this->max) {
				break;
			}
			$nbPending = $pendingDeadlines[(int) $clientLine->rowid] ?? 0;
			$badge = 'dolicomptaexpert-badge-ok';
			$statusLabel = $langs->transnoentities('DoliComptaExpertUpToDate');
			if ($nbPending > 0) {
				$badge = 'dolicomptaexpert-badge-warn';
				$statusLabel = (string) $nbPending.' '.$langs->transnoentities('DoliComptaExpertPendingDeadlines');
			} elseif ((int) $clientLine->status != 1) {
				$badge = 'dolicomptaexpert-badge-ko';
				$statusLabel = $langs->transnoentities('DoliComptaExpertClientStatusError');
			}

			$this->info_box_contents[$lineIndex][0] = array(
				'text' => '<a href="'.DOL_URL_ROOT.'/custom/dolicomptaexpert/client.php?id='.((int) $clientLine->rowid).'">'.dolPrintLabel($clientLine->label).'</a>',
				'maxlength' => 40,
				'target' => 'none'
			);
			$this->info_box_contents[$lineIndex][1] = array(
				'text' => '<span class="dolicomptaexpert-badge '.$badge.'">'.dolPrintLabel($statusLabel).'</span>',
				'maxlength' => 0
			);
			$lineIndex++;
		}

		if ($lineIndex == 0) {
			$this->info_box_contents[$lineIndex][0] = array('text' => $langs->transnoentities('DoliComptaExpertNoClients'), 'maxlength' => 0);
		}
	}

	/**
	 * Method to show the box
	 *
	 * @param  array<string,mixed> $head Array with properties of the box
	 * @param  array<int,mixed> $contents Array with properties of the box lines
	 * @param  int $nooutput 0 = Output, 1 = Return the HTML
	 * @return string
	 */
	public function showBox($head = null, $contents = null, $nooutput = 0)
	{
		return parent::showBox($this->info_box_head, $this->info_box_contents, $nooutput);
	}
}
