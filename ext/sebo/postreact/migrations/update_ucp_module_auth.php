<?php

/**
 *
 * PostReaction. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, sebo, https://www.fiatpandaclub.org
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace sebo\postreact\migrations;

class update_ucp_module_auth extends \phpbb\db\migration\migration
{
	/**
	 * This migration must run after the UCP module has been installed.
	 *
	 * @return array
	 */
	public static function depends_on()
	{
		return ['\sebo\postreact\migrations\install_ucp_module'];
	}

	/**
	 * Fix the authorization of already-installed UCP module records.
	 *
	 * @return array
	 */
	public function update_data()
	{
		return [
			['custom', [[$this, 'update_module_auth']]],
		];
	}

	/**
	 * Set the extension-enabled condition on the UCP module,
	 * so it is hidden when the extension is disabled.
	 *
	 * @return void
	 */
	public function update_module_auth()
	{
		$sql = 'UPDATE ' . $this->table_prefix . "modules
			SET module_auth = 'ext_sebo/postreact'
			WHERE module_class = 'ucp'
				AND module_basename = '" . $this->db->sql_escape('\sebo\postreact\ucp\main_module') . "'";
		$this->db->sql_query($sql);
	}
}
