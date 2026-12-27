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

class add_reaction_table_indexes_fix extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\sebo\postreact\migrations\add_reaction_table_indexes'];
	}

	public function update_schema()
	{
		return [];
	}

	public function revert_schema()
	{
		return [
			'drop_keys' => [
				$this->table_prefix . 'sebo_postreact_table' => [
					'topic_id_idx',
					'post_id_idx',
				],
			],
		];
	}
}
