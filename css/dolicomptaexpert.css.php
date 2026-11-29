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
 * \file		css/dolicomptaexpert.css.php
 * \ingroup	dolicomptaexpert
 * \brief		Theme of the DoliCompta+ Expert portal (colors from
 *				https://www.dolicomptaplus.dolibiz.net/)
 */

header('Content-type: text/css');

// Points are required to keep the CSS valid after the Dolibarr parameter replacement
?>
/* DoliCompta+ Expert portal theme: dark teal + emerald green */
.dolicomptaexpert-badge {
	display: inline-block;
	padding: 2px 8px;
	border-radius: 10px;
	font-size: 11px;
	font-weight: 600;
	color: #ffffff;
	white-space: nowrap;
}
.dolicomptaexpert-badge-ok {
	background-color: #00695C;
}
.dolicomptaexpert-badge-warn {
	background-color: #00897B;
}
.dolicomptaexpert-badge-ko {
	background-color: #b71c1c;
}
.dolicomptaexpert-row-late td {
	background-color: #ffebee;
}
.dolicomptaexpert-box-title {
	color: #004D40;
	font-weight: 700;
}
