<?php
/**
 * Shared unit master helpers for STC apps.
 * Units are stored by title string (e.g. NOS, KGS) in product/requisition tables.
 */
if (!function_exists('stc_ensure_unit_table')) {
	function stc_ensure_unit_table($con) {
		static $done = false;
		if ($done || !$con) {
			return;
		}
		mysqli_query($con, "
			CREATE TABLE IF NOT EXISTS `stc_unit` (
			  `stc_unit_id` int(11) NOT NULL AUTO_INCREMENT,
			  `stc_unit_title` varchar(50) NOT NULL,
			  `stc_unit_status` int(11) NOT NULL DEFAULT 1,
			  PRIMARY KEY (`stc_unit_id`),
			  UNIQUE KEY `stc_unit_title_unique` (`stc_unit_title`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
		");
		$done = true;
	}
}

if (!function_exists('stc_unit_rows')) {
	function stc_unit_rows($con, $activeOnly = true) {
		stc_ensure_unit_table($con);
		$where = $activeOnly ? " WHERE `stc_unit_status`=1 " : "";
		$q = mysqli_query($con, "
			SELECT `stc_unit_id`, `stc_unit_title`, `stc_unit_status`
			FROM `stc_unit`
			".$where."
			ORDER BY `stc_unit_title` ASC
		");
		$rows = array();
		if ($q) {
			while ($row = mysqli_fetch_assoc($q)) {
				$rows[] = $row;
			}
		}
		return $rows;
	}
}

if (!function_exists('stc_unit_options_html')) {
	/**
	 * Build <option> HTML from stc_unit.
	 * @param mysqli $con
	 * @param string $selected Selected unit title (case-insensitive)
	 * @param string $placeholder First option label
	 * @param string $placeholderValue First option value (use '' to omit placeholder)
	 * @param bool $activeOnly
	 */
	function stc_unit_options_html($con, $selected = '', $placeholder = 'Select Unit', $placeholderValue = 'NA', $activeOnly = true) {
		$selected = strtoupper(trim((string)$selected));
		$html = '';
		if ($placeholderValue !== '' || $placeholder !== '') {
			$html .= '<option value="'.htmlspecialchars((string)$placeholderValue, ENT_QUOTES, 'UTF-8').'"'.($selected === '' || $selected === strtoupper((string)$placeholderValue) ? ' selected' : '').'>'.htmlspecialchars($placeholder, ENT_QUOTES, 'UTF-8').'</option>';
		}
		foreach (stc_unit_rows($con, $activeOnly) as $row) {
			$title = strtoupper(trim((string)$row['stc_unit_title']));
			$sel = ($selected !== '' && $selected === $title) ? ' selected' : '';
			$html .= '<option value="'.htmlspecialchars($title, ENT_QUOTES, 'UTF-8').'"'.$sel.'>'.htmlspecialchars($title, ENT_QUOTES, 'UTF-8').'</option>';
		}
		return $html;
	}
}
