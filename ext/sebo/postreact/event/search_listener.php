<?php

/**
 *
 * PostReaction. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, sebo, https://www.fiatpandaclub.org
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace sebo\postreact\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use sebo\postreact\service\icon_manager;
use sebo\postreact\service\reaction_count_cache;

/**
 * Handles the custom "sebo_user_reactions" search: injecting results,
 * setting the page title, and annotating regular search results with
 * PostReaction icons.
 */
class search_listener implements EventSubscriberInterface
{
	/** @var \phpbb\language\language */
	protected $language;
	/** @var \phpbb\db\driver\driver_interface */
	protected $db;
	/** @var \phpbb\user */
	protected $user;
	/** @var \phpbb\request\request */
	protected $request;
	/** @var \phpbb\template\template */
	protected $template;
	/** @var string */
	protected $table_prefix;
	/** @var \phpbb\auth\auth */
	protected $auth;
	/** @var string */
	protected $php_ext;
	/** @var string */
	protected $phpbb_root_path;
	/** @var icon_manager */
	protected $icon_manager;
	/** @var reaction_count_cache */
	protected $reaction_count_cache;
	/** @var \phpbb\config\config */
	protected $config;

	public static function getSubscribedEvents()
	{
		return [
			'core.search_modify_param_after'   => 'search_user_reactions_title',
			'core.search_backend_search_after' => 'search_user_reactions',
			'core.search_modify_rowset'        => 'preload_search_reactions',
			'core.search_modify_tpl_ary'       => 'search_edit',
			'core.search_modify_url_parameters'   => 'keep_url_parameters',
		];
	}

	public function __construct(
		\phpbb\language\language $language,
		\phpbb\db\driver\driver_interface $db,
		$user,
		\phpbb\request\request $request,
		\phpbb\template\template $template,
		$table_prefix,
		\phpbb\auth\auth $auth,
		$php_ext,
		$phpbb_root_path,
		icon_manager $icon_manager,
		reaction_count_cache $reaction_count_cache,
		\phpbb\config\config $config
	)
	{
		$this->language = $language;
		$this->db = $db;
		$this->user = $user;
		$this->request = $request;
		$this->template = $template;
		$this->table_prefix = $table_prefix;
		$this->auth = $auth;
		$this->php_ext = $php_ext;
		$this->phpbb_root_path = $phpbb_root_path;
		$this->icon_manager = $icon_manager;
		$this->reaction_count_cache = $reaction_count_cache;
		$this->config = $config;
	}

	/**
	 * Handle custom search results injection
	 *
	 * @param \phpbb\event\data $event The event object
	 */
	public function search_user_reactions($event)
	{
		// We use request variable here because search_id might be reset in search.php logic
		if ($this->request->variable('search_id', '') !== 'sebo_user_reactions')
		{
			return;
		}

		if (!$this->auth->acl_get('u_new_sebo_postreact_view'))
		{
			return;
		}

		$user_id = $this->request->variable('u', 0);
		$icon_id = $this->request->variable('icon_id', 0);
		$mode    = $this->request->variable('mode', 'sent');

		if (!$user_id)
		{
			return;
		}

		$sql_array = [
			'SELECT'    => 'pr.post_id',
			'FROM'      => [
				$this->table_prefix . 'sebo_postreact_table' => 'pr',
			],
			'LEFT_JOIN' => [
				[
					'FROM'  => [$this->table_prefix . 'posts' => 'p'],
					'ON'    => 'pr.post_id = p.post_id',
				],
			],
			'WHERE'     => 'p.post_id IS NOT NULL AND p.post_visibility = ' . ITEM_APPROVED,
			'ORDER_BY'  => 'p.post_time DESC, p.post_id DESC',
		];

		if ($mode === 'received')
		{
			$sql_array['WHERE'] .= ' AND p.poster_id = ' . (int) $user_id;
		}
		else
		{
			$sql_array['WHERE'] .= ' AND pr.user_id = ' . (int) $user_id;
		}

		if ($icon_id > 0)
		{
			$sql_array['WHERE'] .= ' AND pr.icon_id = ' . (int) $icon_id;
		}

		// Scope the query to the forums this user may actually search.
		// search.php re-applies its own ex_fid_ary filter to the post ids we
		// inject, so the individual results were never readable - but
		// $id_ary was sliced here *before* that filter ran, and
		// $total_match_count was counted here from the unrestricted set.
		// Both therefore reflected forums the user cannot read: the count
		// leaked, and pages came back short because the slice counted rows
		// that were then filtered away.
		$ex_fid_ary = $this->get_excluded_forum_ids();
		if (!empty($ex_fid_ary))
		{
			$sql_array['WHERE'] .= ' AND ' . $this->db->sql_in_set('p.forum_id', $ex_fid_ary, true);
		}

		$sql = $this->db->sql_build_query('SELECT', $sql_array);
		$result = $this->db->sql_query($sql);

		$id_ary = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$id_ary[] = (int) $row['post_id'];
		}
		$this->db->sql_freeresult($result);

		// A post can match several times (one row per reacting user), so
		// deduplicate: the count and the slice must be over distinct posts.
		$id_ary = array_values(array_unique($id_ary));
		if (!empty($id_ary))
		{
			// core resets $start for a search_id it does not know, so read it from the request
			$start = max(0, $this->request->variable('start', 0));
			$start = ($start >= count($id_ary)) ? 0 : $start;

			$event['total_match_count'] = count($id_ary);
			$event['id_ary'] = array_slice($id_ary, $start, (int) $event['per_page']);
			$event['start'] = $start;
			$event['show_results'] = 'posts';
		}
	}

	/**
	 * Forum ids the current user may not search, mirroring how search.php
	 * builds $ex_fid_ary: forums without f_read or f_search, plus
	 * password-protected forums the user has not authorised for this
	 * session.
	 *
	 * @return array
	 */
	protected function get_excluded_forum_ids()
	{
		$ex_fid_ary = array_unique(array_merge(
			array_keys($this->auth->acl_getf('!f_read', true)),
			array_keys($this->auth->acl_getf('!f_search', true))
		));

		$user_id = (int) $this->user->data['user_id'];

		$not_in_fid = (count($ex_fid_ary))
			? 'WHERE ' . $this->db->sql_in_set('f.forum_id', $ex_fid_ary, true)
				. " OR (f.forum_password <> '' AND fa.user_id <> " . $user_id . ')'
			: '';

		$sql = 'SELECT f.forum_id, f.forum_password, fa.user_id
			FROM ' . $this->table_prefix . 'forums f
			LEFT JOIN ' . $this->table_prefix . 'forums_access fa
				ON (fa.forum_id = f.forum_id
					AND fa.session_id = \'' . $this->db->sql_escape($this->user->session_id) . '\')
			' . $not_in_fid . '
			ORDER BY f.left_id';
		$result = $this->db->sql_query($sql);

		while ($row = $this->db->sql_fetchrow($result))
		{
			// A password-protected forum the user has not unlocked for this
			// session. fa.user_id is NULL when no access row matched.
			if ($row['forum_password'] && $row['user_id'] != $user_id)
			{
				$ex_fid_ary[] = (int) $row['forum_id'];
			}
		}
		$this->db->sql_freeresult($result);

		return array_values(array_unique($ex_fid_ary));
	}

	/**
	 * Set the page title for the custom search using the correct event
	 *
	 * @param \phpbb\event\data $event The event object
	 */
	public function search_user_reactions_title($event)
	{
		// Check the search_id from the event data
		if ($event['search_id'] !== 'sebo_user_reactions')
		{
			return;
		}

		$mode    = $this->request->variable('mode', 'sent');
		$user_id = $this->request->variable('u', 0);
		$icon_id = $this->request->variable('icon_id', 0);

		// Default username
		$username = $this->language->lang('GUEST');
		$icon_emoji = '';

		// 1. Retrieve Username
		if ($user_id > 0)
		{
			if ($user_id == $this->user->data['user_id'])
			{
				$username = $this->user->data['username'];
			}
			else
			{
				$sql = 'SELECT username
						FROM ' . USERS_TABLE . '
						WHERE user_id = ' . (int) $user_id;
				$result = $this->db->sql_query($sql);
				$row = $this->db->sql_fetchrow($result);
				$this->db->sql_freeresult($result);

				if ($row)
				{
					$username = $row['username'];
				}
			}
		}

		// 2. Retrieve Emoji
		if ($icon_id > 0)
		{
			$sql = 'SELECT icon_emoji
					FROM ' . $this->table_prefix . 'sebo_postreact_icon
					WHERE icon_id = ' . (int) $icon_id;
			$result = $this->db->sql_query($sql);
			$row = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);

			if ($row)
			{
				$icon_emoji = $row['icon_emoji'];
			}
		}

		// 3. Set Title into the event variable
		// FIX: Variable order swapped to match language string: "PostReact %s given by %s"
		// 1st arg: Emoji, 2nd arg: Username
		if ($mode === 'received')
		{
			$title = $this->language->lang('SEARCH_USER_REACTIONS_RECEIVED', $icon_emoji, $username);
		}
		else
		{
			$title = $this->language->lang('SEARCH_USER_REACTIONS', $icon_emoji, $username);
		}

		// Assign title to the event
		$event['l_search_title'] = $title;

		// edit last navlink
		$this->template->alter_block_array('navlinks', [
			'FORUM_NAME'		=> $title,
			'U_VIEW_FORUM'		=> append_sid($this->phpbb_root_path . 'search.' . $this->php_ext, "search_id=sebo_user_reactions&u=$user_id&icon_id=$icon_id&mode=$mode"),
		], true, 'change');
	}

	/**
	 * core.search_modify_rowset exposes the full result rowset before the
	 * per-row template loop, so every topic referenced in the search
	 * results can be batch-loaded in one query instead of one per row.
	 */
	public function preload_search_reactions($event)
	{
		$rowset = isset($event['rowset']) ? $event['rowset'] : [];
		if (empty($rowset))
		{
			return;
		}

		$topic_ids = [];
		$post_ids = [];
		foreach ($rowset as $row)
		{
			if (isset($row['topic_id']))
			{
				$topic_ids[] = (int) $row['topic_id'];
			}
			if (isset($row['post_id']))
			{
				$post_ids[] = (int) $row['post_id'];
			}
		}

		if (!empty($topic_ids))
		{
			$this->reaction_count_cache->load_topic_counts($topic_ids);
		}

		if (!empty($post_ids))
		{
			$this->reaction_count_cache->load_post_reactions($post_ids);
		}
	}

	public function search_edit($event)
	{
		$row = $event['row'];
		$post_id = isset($row['post_id']) ? (int) $row['post_id'] : 0;

		$reactions = $this->reaction_count_cache->get_post_reactions($post_id);
		$icon_counts = $reactions['counts'];
		$reactors = $reactions['reactors'];

		// Merge username/colour details onto each reactor for the popup,
		// same shape assign_to_template() uses for the viewtopic popup
		$reactors_with_details = [];
		foreach ($reactors as $icon_id => $entries)
		{
			foreach ($entries as $entry)
			{
				$reactors_with_details[$icon_id][] = [
					'user_id'     => $entry['user_id'],
					'username'    => $entry['username'],
					'user_colour' => $entry['user_colour'],
				];
			}
		}

		// Merge counts into each icon, same shape viewforum_listener.php builds
		$icons_with_counts = [];
		foreach ($this->icon_manager->get_icons() as $icon)
		{
			$icon_id = $icon['icon_id'];
			if (isset($icon_counts[$icon_id]))
			{
				$icons_with_counts[] = array_merge($icon, ['count' => $icon_counts[$icon_id]]);
			}
		}

		// template
		$event['tpl_ary'] = array_merge($event['tpl_ary'], [
			'ICONS'					=> $icons_with_counts,
			'ICON_COUNTS'			=> $icon_counts,
			'REACTORS'				=> $reactors_with_details,
			'POST_ID'				=> $post_id,
			'POSTREACT_FLOAT_CLASS'	=> ((int) $this->config['sebo_postreact_display_position'] === 1) ? 'left' : 'right',
			'PERM_W'				=> $this->auth->acl_get('u_new_sebo_postreact'),
			'PERM_R'				=> $this->auth->acl_get('u_new_sebo_postreact_view'),
		]);
	}

	/**
	 * Keep the custom search parameters in the pagination and sort links.
	 * Core does not know the "sebo_user_reactions" search id, so without
	 * this the links drop search_id, u, icon_id and mode, and page 2
	 * falls back to the empty search form.
	 *
	 * @param \phpbb\event\data $event The event object
	 */
	public function keep_url_parameters($event)
	{
		if ($this->request->variable('search_id', '') !== 'sebo_user_reactions')
		{
			return;
		}

		$mode = ($this->request->variable('mode', 'sent') === 'received') ? 'received' : 'sent';
		$event['u_search'] .= '&amp;search_id=sebo_user_reactions&amp;u=' . $this->request->variable('u', 0) . '&amp;icon_id=' . $this->request->variable('icon_id', 0) . '&amp;mode=' . $mode;
	}
}
