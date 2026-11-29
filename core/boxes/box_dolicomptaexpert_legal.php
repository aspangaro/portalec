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
 * \file		core/boxes/box_dolicomptaexpert_legal.php
 * \ingroup	dolicomptaexpert
 * \brief		Home widget: next legal due dates of the visible dossiers
 */

include_once DOL_DOCUMENT_ROOT.'/core/boxes/modules_boxes.php';

/**
 * Class to manage the box showing the next legal events
 */
class box_dolicomptaexpert_legal extends ModeleBoxes
{
	/**
	 * @var string Alphanumeric ID of the module
	 */
	public $module = 'dolicomptaexpert';

	/**
	 * @var string Box label
	 */
	public $boxlabel = 'DoliComptaExpertBoxLegal';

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
		$this->enabled = isModEnabled('dolicomptaexpert') && $user->hasRight('dolicomptaexpert', 'legal', 'write');
	}

	/**
	 * Load the box content into memory
	 *
	 * @param  int $max Maximum number of records to load
	 * @return void
	 */
	public function loadBox($max = 5)
	{
		global $langs, $user;

		$this->max = $max;

		require_once __DIR__.'/../../class/dolicomptaexpertlegal.class.php';

		$langs->load('dolicomptaexpert@dolicomptaexpert');

		$this->info_box_head = array('text' => $langs->transnoentities('DoliComptaExpertBoxLegal'));

		$legal = new DoliComptaExpertLegal($this->db);
		$nbEvents = $legal->fetchAllUpcoming($user, $this->max + 5);

		$nowSqlDate = dol_print_date(dol_now(), '%Y-%m-%d');
		$this->info_box_contents = array();
		$lineIndex = 0;

		if ($nbEvents < 0) {
			$this->info_box_contents[$lineIndex][0] = array('text' => $langs->transnoentities('Error'), 'maxlength' => 0);
			return;
		}

		foreach ($legal->lines as $legalLine) {
			if ($lineIndex >= $this->max) {
				break;
			}
			$dueDate = $legalLine->next_due_date ?? '';
			$cssClass = ($dueDate !== '' && $dueDate < $nowSqlDate) ? 'dolicomptaexpert-badge-ko' : 'dolicomptaexpert-badge-ok';

			$this->info_box_contents[$lineIndex][0] = array(
				'text' => '<a href="'.dol_buildpath('/dolicomptaexpert/legal.php', 1).'">'.dolPrintLabel($legalLine->client_label).' - '.dolPrintLabel($legalLine->label).'</a>',
				'maxlength' => 40
			);
			$this->info_box_contents[$lineIndex][1] = array(
				'text' => '<span class="dolicomptaexpert-badge '.$cssClass.'">'.dolPrintLabel($dueDate).'</span>',
				'maxlength' => 0
			);
			$lineIndex++;
		}

		if ($lineIndex == 0) {
			$this->info_box_contents[$lineIndex][0] = array('text' => $langs->transnoentities('DoliComptaExpertNoLegalEvents'), 'maxlength' => 0);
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
