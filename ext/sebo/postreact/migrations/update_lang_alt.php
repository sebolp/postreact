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

class update_lang_alt extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\sebo\postreact\migrations\install_data'];
	}

	public function update_data()
	{
		return [
			['custom', [[$this, 'convert_default_labels']]],
		];
	}

	/**
	 * Replace untouched English default labels with language keys.
	 * Labels customized by the administrator are left unchanged.
	 */
	public function convert_default_labels()
	{
		$map = [
			'Like'		=> 'SEBO_POSTREACT_ICON_LIKE',
			'Heart'		=> 'SEBO_POSTREACT_ICON_HEART',
			'Laught'	=> 'SEBO_POSTREACT_ICON_LAUGH',
			'Sad'		=> 'SEBO_POSTREACT_ICON_SAD',
			'Angry'		=> 'SEBO_POSTREACT_ICON_ANGRY',
			'Suprise'	=> 'SEBO_POSTREACT_ICON_SURPRISE',
			'Cool'		=> 'SEBO_POSTREACT_ICON_COOL',
			'Love'		=> 'SEBO_POSTREACT_ICON_LOVE',
			'Worker'	=> 'SEBO_POSTREACT_ICON_WORKER',
			'LOL'		=> 'SEBO_POSTREACT_ICON_LOL',
			'Party'		=> 'SEBO_POSTREACT_ICON_PARTY',
			'Mechanic'	=> 'SEBO_POSTREACT_ICON_MECHANIC',
			'Cry'		=> 'SEBO_POSTREACT_ICON_CRY',
			'Censored'	=> 'SEBO_POSTREACT_ICON_CENSORED',
			'Hello!'	=> 'SEBO_POSTREACT_ICON_HELLO',
		];

		foreach ($map as $old_label => $lang_key)
		{
			$sql = 'UPDATE ' . $this->table_prefix . 'sebo_postreact_icon
				SET icon_alt = \'' . $this->db->sql_escape($lang_key) . '\'
				WHERE icon_alt = \'' . $this->db->sql_escape($old_label) . '\'';
			$this->db->sql_query($sql);
		}
	}
}
