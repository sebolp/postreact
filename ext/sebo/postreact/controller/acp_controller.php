<?php

/**
 *
 * PostReaction. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, sebo, https://www.fiatpandaclub.org
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace sebo\postreact\controller;

use sebo\postreact\service\icon_manager;
use sebo\postreact\service\reaction_count_cache;
use sebo\postreact\service\notification_helper;

/**
 * PostReaction ACP controller.
 */
class acp_controller
{
	/** @var \phpbb\language\language */
	protected $language;
	/** @var \phpbb\request\request */
	protected $request;
	/** @var \phpbb\template\template */
	protected $template;
	/** @var \phpbb\user */
	protected $user;
	/** @var string Custom form action */
	protected $u_action;
	protected $table_prefix;
	/** @var \phpbb\db\driver\driver_interface */
	protected $db;
	/** @var php_ext */
	protected $php_ext;
	/** @var \phpbb\config\config */
	protected $config;
	/** @var string phpBB root path */
	protected $phpbb_root_path;
	/** @var icon_manager */
	protected $icon_manager;
	/** @var reaction_count_cache */
	protected $reaction_count_cache;
	/** @var \phpbb\filesystem\filesystem */
	protected $filesystem;
	/** @var string Path to reaction images */
	protected $url_reactions_path = 'images/sebo_postreact/reactions/';
	/** @var notification_helper */
	protected $notification_helper;
	/** @var \phpbb\files\upload */
	protected $files_upload;
	/**
	 * Constructor.
	 *
	 * @param \phpbb\language\language	$language	Language object
	 * @param \phpbb\log\log			$log		Log object
	 * @param \phpbb\request\request	$request	Request object
	 * @param \phpbb\template\template	$template	Template object
	 * @param \phpbb\user				$user		User object
	 */
	public function __construct(
		\phpbb\language\language $language,
		\phpbb\request\request $request,
		\phpbb\template\template $template,
		$user,
		$table_prefix,
		\phpbb\db\driver\driver_interface $db,
		$php_ext,
		\phpbb\config\config $config,
		$phpbb_root_path,
		icon_manager $icon_manager,
		reaction_count_cache $reaction_count_cache,
		\phpbb\filesystem\filesystem $filesystem,
		notification_helper $notification_helper,
		\phpbb\files\upload $files_upload
	)
	{
		$this->language	= $language;
		$this->request	= $request;
		$this->template	= $template;
		$this->user		= $user;
		$this->table_prefix = $table_prefix;
		$this->db		= $db;
		$this->php_ext = $php_ext;
		$this->config   = $config;
		$this->phpbb_root_path = $phpbb_root_path;
		$this->icon_manager = $icon_manager;
		$this->reaction_count_cache = $reaction_count_cache;
		$this->filesystem = $filesystem;
		$this->notification_helper = $notification_helper;
		$this->files_upload = $files_upload;
	}

	/**
	 * Recursively remove a directory and its contents.
	 *
	 * @param string $path Path to the directory
	 * @return void
	 */
	private function remove_directory($path)
	{
		if (!is_dir($path))
		{
			return;
		}

		try
		{
			$this->filesystem->remove($path);
		}
		catch (\phpbb\filesystem\exception\filesystem_exception $e)
		{
			$this->template->assign_var('PR_DIR_REMOVE_FAILED', true);
		}
	}

	/**
	 * 	Check if directory exists to display error
	 */
	private function check_pr_directory($path)
	{
		return is_dir($path);
	}
	/**
	 * Keep the stored language key when the submitted label still matches
	 * its translation, so untouched default labels remain translatable.
	 * Any other value is treated as an administrator-customized label.
	 *
	 * @param string $submitted Label submitted from the form
	 * @param string $stored    Value currently stored in the database
	 * @return string
	 */
	protected function resolve_icon_alt($submitted, $stored)
	{
		if ($stored !== '' && $this->language->is_set($stored)
			&& $submitted === utf8_htmlspecialchars($this->language->lang($stored)))
		{
			return $stored;
		}

		return $submitted;
	}
	/**
	 * Display the options a user can configure for this extension.
	 *
	 * @return void
	 */
	public function display_options()
	{
		// Add our common language file
		$this->language->add_lang('common', 'sebo/postreact');
		$this->language->add_lang('permissions_postreact', 'sebo/postreact');
		// ##
		// handle move_up / move_down
		$action = $this->request->variable('action', '');
		if ($action === 'upload_icon')
		{
			$this->upload_icon();
		}
		if ($action === 'move_up' || $action === 'move_down')
		{
			// CSRF check
			if (!check_link_hash($this->request->variable('link_hash', ''), 'move_pr'))
			{
				trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}
			$move_id = $this->request->variable('id', 0);

			// Load all icons ordered by icon_order
			$sql_array = [
				'SELECT'	=> 'icon_id, icon_order',
				'FROM'		=> [
					$this->table_prefix . 'sebo_postreact_icon'	=> ''
				],
				'ORDER_BY'	=> 'icon_order ASC, icon_id ASC',
			];

			// Compile the SQL statement using phpBB DBAL method
			$sql = $this->db->sql_build_query('SELECT', $sql_array);
			// Execute the query
			$result = $this->db->sql_query($sql);
			$icons = [];
			while ($row = $this->db->sql_fetchrow($result))
			{
				$icons[] = $row;
			}
			$this->db->sql_freeresult($result);

			// Find current position and swap with neighbour
			foreach ($icons as $i => $icon)
			{
				if ((int) $icon['icon_id'] === $move_id)
				{
					$swap_index = ($action === 'move_up') ? $i - 1 : $i + 1;
					if (isset($icons[$swap_index]))
					{
						$order_a = (int) $icons[$i]['icon_order'];
						$order_b = (int) $icons[$swap_index]['icon_order'];

						// If orders are identical, just assign sequential values
						if ($order_a === $order_b)
						{
							$order_a = $i + 1;
							$order_b = $swap_index + 1;
						}

						// Prepare the array for the first update
						$sql_ary_b =
							[
								'icon_order'	=> (int) $order_b,
							];

						// Build and execute the first UPDATE query
						$sql = 'UPDATE ' . $this->table_prefix . 'sebo_postreact_icon
							SET ' . $this->db->sql_build_array('UPDATE', $sql_ary_b) . '
							WHERE icon_id = ' . (int) $move_id;
						$this->db->sql_query($sql);

						// Prepare the array for the second update
						$sql_ary_a =
							[
								'icon_order'	=> (int) $order_a,
							];

						// Build and execute the second UPDATE query
						$sql = 'UPDATE ' . $this->table_prefix . 'sebo_postreact_icon
							SET ' . $this->db->sql_build_array('UPDATE', $sql_ary_a) . '
							WHERE icon_id = ' . (int) $icons[$swap_index]['icon_id'];
						$this->db->sql_query($sql);
					}
					break;
				}
			}

			if ($this->request->is_ajax())
			{
				$json_response = new \phpbb\json_response();
				$json_response->send(['success' => true]);
			}

			redirect($this->u_action);
		}
		// ##
		// check if adding icon
		if ($this->request->is_set('add_pr'))
		{
			$add_pr = $this->request->variable('add_pr', 0);
			if ($add_pr !== 1)
			{
				redirect($this->u_action);
			}
			// CSRF Check
			if (!check_link_hash($this->request->variable('link_hash', ''), 'add_pr'))
			{
				trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			$sql_array = [
				'SELECT'    => 'icon_id',
				'FROM'      => [$this->table_prefix . 'sebo_postreact_icon' => ''],
				'ORDER_BY'     => 'icon_id DESC',
			];
			$sql_last = $this->db->sql_build_query('SELECT', $sql_array);
			$result_last = $this->db->sql_query_limit($sql_last, 1);
			$last_id = $this->db->sql_fetchrow($result_last);
			$this->db->sql_freeresult($result_last);
			$new_id = ($last_id) ? ($last_id['icon_id'] + 1) : 1;
			// Get max icon_order for new icon
			// Build the query array to fetch the maximum icon_order value
			$sql_array = [
				'SELECT'	=> 'MAX(icon_order) AS max_order',
				'FROM'		=> [
					$this->table_prefix . 'sebo_postreact_icon'	=> ''
				]
			];

			// Compile the SQL statement using phpBB DBAL method
			$sql_max_order = $this->db->sql_build_query('SELECT', $sql_array);
			$result_max = $this->db->sql_query($sql_max_order);
			$max_order_row = $this->db->sql_fetchrow($result_max);
			$this->db->sql_freeresult($result_max);
			$new_order = (int) $max_order_row['max_order'] + 1;
			// Default array creating
			$data = [
				'icon_id'    => $new_id, // icon_id
				'icon_url'   => $this->url_reactions_path . 'default.svg', // icon_url
				'icon_width' => 32, // icon_width
				'icon_height' => 32, // icon_height
				'icon_alt'   => '', // icon_alt
				'status'     => 0,  // status
				'icon_emoji' => '', // emoji
				'icon_order' => $new_order, // order
			];
			$sql_insert = 'INSERT INTO ' . $this->table_prefix . 'sebo_postreact_icon ' .
				$this->db->sql_build_array('INSERT', $data);
			$this->db->sql_query($sql_insert);

			$this->icon_manager->reset_cache();
			redirect($this->u_action);
		}
		//##
		// check if deleting icon
		if ($this->request->is_set('remove_pr'))
		{
			$remove_pr = $this->request->variable('remove_pr', 0);
			// CSRF check
			if (!check_link_hash($this->request->variable('link_hash', ''), 'remove_pr'))
			{
				trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			$sql_remove = 'DELETE FROM ' . $this->table_prefix . 'sebo_postreact_icon
								WHERE icon_id = ' . (int) $remove_pr;
			$result_remove = $this->db->sql_query($sql_remove);

			// Also remove any reaction rows still pointing to the deleted icon
			$sql_remove_reactions = 'DELETE FROM ' . $this->table_prefix . 'sebo_postreact_table
								WHERE icon_id = ' . (int) $remove_pr;
			$this->db->sql_query($sql_remove_reactions);

			$this->icon_manager->reset_cache();
			$this->reaction_count_cache->purge_all_topic_counts();
		}
		// ##
		// display error if directory not exists
		if (!$this->check_pr_directory($this->phpbb_root_path . $this->url_reactions_path))
		{
			$this->template->assign_var('PR_DIR_NOT_EXISTS', true);
		}
		// ##
		// grab icons (decoded for display), sourced from the shared icon_manager
		// so this list always reflects the add/remove/reorder above
		$data_ico = $this->icon_manager->get_icons(true);
		// Build move URLs for each icon
		$total_icons = count($data_ico);
		foreach ($data_ico as $idx => &$ico)
		{
			$ico['U_UPLOAD'] = append_sid($this->u_action, 'action=upload_icon&id=' . $ico['icon_id'] . '&link_hash=' . generate_link_hash('upload_pr'));
			$ico['S_FIRST_ROW'] = ($idx === 0);
			$ico['S_LAST_ROW']  = ($idx === $total_icons - 1);
			$ico['U_MOVE_UP']   = append_sid($this->u_action, 'action=move_up&id=' . $ico['icon_id'] . '&link_hash=' . generate_link_hash('move_pr'));
			$ico['U_MOVE_DOWN'] = append_sid($this->u_action, 'action=move_down&id=' . $ico['icon_id'] . '&link_hash=' . generate_link_hash('move_pr'));
		}
		unset($ico);
		// ## main one
		add_form_key('sebo_postreact_acp');
		$errors = [];
		// Is the form being submitted to us?
		if ($this->request->is_set_post('submit'))
		{
			// Test if the submitted form is valid
			if (!check_form_key('sebo_postreact_acp'))
			{
				$errors[] = $this->language->lang('FORM_INVALID');
			}
			// If no errors, process the form data
			if (empty($errors))
			{

				// save self_react config
				// Checkbox on -> want value 0
				// Checkbox null -> want value 1 (denied)
				$self_react_status = $this->request->variable('config_self_react', '');
				$new_config_value = ($self_react_status === 'on') ? 0 : 1;

				$this->config->set('sebo_postreact_self_react', $new_config_value);
				// end

				// save display_position config
				// Checkbox on -> want value 0 - right
				// Checkbox null -> want value 1 - left
				$display_position_status = $this->request->variable('config_display_position', '');
				$new_display_position_value = ($display_position_status === 'on') ? 0 : 1;

				$this->config->set('sebo_postreact_display_position', $new_display_position_value);
				// end

				// save button_position config
				$button_position_status = $this->request->variable('config_button_position', '');
				if (in_array($button_position_status, ['up', 'low', 'emoji-level'], true))
				{
					$this->config->set('sebo_postreact_butt_position', $button_position_status);
				}
				// end

				$update_data = [];
				$icon_ids = $this->request->variable('icon_ids', [0]);
				if (!is_array($icon_ids))
				{
					$icon_ids = explode(',', $icon_ids);
				}
				foreach ($icon_ids as $icon_id)
				{
					// remove extremes
					$raw_url = trim($this->request->variable('icon_url_' . (int) $icon_id, ''));
					// only simple car, no double . to prevent upgoing in path
					if ($raw_url !== '' && (
						preg_match('#(^|/)\.\.(/|$)#', $raw_url) ||
						$raw_url[0] === '/' ||
						!preg_match('#^[a-z0-9_\-./]+$#i', $raw_url)
					))
					{
						trigger_error($this->language->lang('PR_INVALID_PATH', (int) $icon_id) . adm_back_link($this->u_action), E_USER_WARNING);
					}

					// grab variables
					$update_data[$icon_id] = [
						'url' => $this->request->variable('icon_url_' . (int) $icon_id, ''),
						'icon_alt' => $this->resolve_icon_alt(
							$this->request->variable('icon_alt_' . (int) $icon_id, '', true),
							$this->request->variable('icon_alt_key_' . (int) $icon_id, '', true)
						),
						'icon_width' => $this->request->variable('icon_width_' . (int) $icon_id, ''),
						'icon_height' => $this->request->variable('icon_height_' . (int) $icon_id, ''),
						'status' => $this->request->variable('status_' . (int) $icon_id, '') === 'on' ? 1 : 0,
						'icon_emoji' => $this->request->variable('icon_emoji_' . (int) $icon_id, '', true),
					];
				}
				$all_queries_successful = true;
				$failed_icon_urls = [];

				foreach ($update_data as $icon_id => $data)
				{
					// mb_convert_encoding(..., 'HTML-ENTITIES', ...) is
					// deprecated as of PHP 8.2; mb_encode_numericentity()
					// with a full-range convmap is the portable replacement
					// for turning UTF-8 emoji into numeric HTML entities.
					$emoji_safe = mb_encode_numericentity($data['icon_emoji'], [0x80, 0x10FFFF, 0, 0xFFFFFF], 'UTF-8');
					$sql_array = [
						'icon_url'    => $this->url_reactions_path . $data['url'],
						'icon_alt'    => utf8_encode_ucr($data['icon_alt']),
						'icon_width'  => (int) $data['icon_width'],
						'icon_height' => (int) $data['icon_height'],
						'status'      => (int) $data['status'],
						'icon_emoji'  => $emoji_safe,
					];

					$sql = 'UPDATE ' . $this->table_prefix . 'sebo_postreact_icon SET ' . $this->db->sql_build_array('UPDATE', $sql_array) . ' WHERE icon_id = ' . (int) $icon_id;

					$query_result = $this->db->sql_query($sql);

					if (!$query_result)
					{
						$all_queries_successful = false;
						$failed_icon_urls[] = $data['url'];
					}
				}

				if ($all_queries_successful)
				{
					trigger_error($this->language->lang('ACP_POSTREACT_SETTING_SAVED') . adm_back_link($this->u_action));
				}
				else
				{
					$error_message = $this->language->lang('ACP_POSTREACT_SETTING_NOT_SAVED');
					if (!empty($failed_icon_urls))
					{
						$error_message .= '<br />' . $this->language->lang('POSTREACT_FAILED_ICONS') . ': ' . implode(', ', $failed_icon_urls);
					}
					trigger_error($error_message . adm_back_link($this->u_action));
				}
			}
		}
		// Create urlS
		$delete_url = append_sid($this->u_action, 'link_hash=' . generate_link_hash('remove_pr')) . '&remove_pr=';
		$create_url = append_sid($this->u_action, 'add_pr=1&link_hash=' . generate_link_hash('add_pr'));
		$s_errors = !empty($errors);

		$this->template->assign_vars([
			'PR_DEFAULT_ICON' => $this->url_reactions_path . 'default.svg',
			'POSTREACT_ADM_PATH' => '../ext/sebo/postreact/adm/style/',
			'DISPLAY_OPTION_VAL' => (int) $this->config['sebo_postreact_display_position'],
			'SELF_REACT_VAL' => (int) $this->config['sebo_postreact_self_react'],
			'BUTT_POSITION' => $this->config['sebo_postreact_butt_position'],
			'ICONS' 		=> $data_ico,
			'ARROW' 		=> '<i class="fa icon fa-chevron-right fa-fw" aria-hidden="true"></i>',
			'S_ERROR'		=> $s_errors,
			'ERROR_MSG'		=> $s_errors ? implode('<br />', $errors) : '',
			'DELETE_PR_URL'	=> $delete_url,
			'CREATE_PR_URL' => $create_url,
			'U_ACTION'		=> $this->u_action,
			'LINK_DONATE'	=> 'https://www.paypal.com/donate/?hosted_button_id=GS3T9MFDJJGT4',
			'PR_FOLDER_PATH' => $this->url_reactions_path,
			'EMOJI_MART_PICK_JS_LOCAL_PATH' => $this->phpbb_root_path . 'ext/sebo/postreact/adm/style/js/emoji-picker-5-6-0.js',
			'EMOJI_JS_PATH' => $this->phpbb_root_path . 'ext/sebo/postreact/adm/style/js/emoji_picker.js',
			'EMOJI_MART_DATA_PATH' => $this->phpbb_root_path . 'ext/sebo/postreact/adm/style/js/emoji-mart-data/native.json',
			'EMOJI_MART_I18N_BASE_PATH' => $this->phpbb_root_path . 'ext/sebo/postreact/adm/style/js/emoji-mart-data/i18n/',
		]);

		// purge module
		if ($this->request->is_set_post('sync'))
		{
			// Test if the submitted form is valid
			if (!check_form_key('sebo_postreact_acp'))
			{
				$errors[] = $this->language->lang('FORM_INVALID');
			}
			// If no errors, process the form data
			if (empty($errors))
			{
				// take query time
				$start_pr_sync_time = microtime(true);

				// Count
				$sql_count = 'SELECT COUNT(*) AS total_missing
							  FROM ' . $this->table_prefix . 'sebo_postreact_table s
							  LEFT JOIN ' . $this->table_prefix . 'posts p
								  ON s.post_id = p.post_id
							  WHERE p.post_id IS NULL';
				$result = $this->db->sql_query($sql_count);
				$total_missing = (int) $this->db->sql_fetchfield('total_missing');
				$this->db->sql_freeresult($result);

				// Remove the notifications of orphan reactions first
				$this->notification_helper->delete_orphans();

				// Delete (portable form: NOT IN subquery instead of a
				// MySQL/MSSQL-only aliased multi-table DELETE ... JOIN,
				// which PostgreSQL, Oracle and SQLite reject)
				$sql_delete = 'DELETE FROM ' . $this->table_prefix . 'sebo_postreact_table
							   WHERE post_id NOT IN (SELECT post_id FROM ' . $this->table_prefix . 'posts)';
				$this->db->sql_query($sql_delete);
				$this->reaction_count_cache->purge_all_topic_counts();

				// Stop time
				$execution_pr_sync_time = microtime(true) - $start_pr_sync_time;

				meta_refresh(5, $this->u_action);
							$message = $this->language->lang('PR_SYNCSYSTEM_UPDATED', $total_missing, round($execution_pr_sync_time, 3)) . '<br /><br />' . $this->language->lang('RETURN_ACP', $this->u_action);
				trigger_error($message);
			}
		}
		if ($this->request->is_set_post('purge'))
		{
			// Test if the submitted form is valid
			if (!check_form_key('sebo_postreact_acp'))
			{
				$errors[] = $this->language->lang('FORM_INVALID');
			}
			// If no errors, process the form data
			if (empty($errors))
			{
				// Start timer
				$start_pr_purge_time = microtime(true);

				// Count before
				$sql_count = 'SELECT COUNT(*) AS total_rows
							  FROM ' . $this->table_prefix . 'sebo_postreact_table';
				$result = $this->db->sql_query($sql_count);
				$total_deleted = (int) $this->db->sql_fetchfield('total_rows');
				$this->db->sql_freeresult($result);

				$this->notification_helper->delete_all();
				// do it (DELETE FROM instead of TRUNCATE TABLE: SQLite, a
				// supported phpBB database, has no TRUNCATE statement)
				$sql_truncate = 'DELETE FROM ' . $this->table_prefix . 'sebo_postreact_table';
				$this->db->sql_query($sql_truncate);
				$this->reaction_count_cache->purge_all_topic_counts();

				// Stop time
				$execution_pr_purge_time = microtime(true) - $start_pr_purge_time;

				meta_refresh(5, $this->u_action);
				$message = $this->language->lang('PR_PURGESYSTEM_UPDATED', $total_deleted, round($execution_pr_purge_time, 3)) . '<br /><br />' . $this->language->lang('RETURN_ACP', $this->u_action);

				trigger_error($message);
			}
		}
		if ($this->request->is_set_post('purge_ico'))
		{
			// Test if the submitted form is valid
			if (!check_form_key('sebo_postreact_acp'))
			{
				$errors[] = $this->language->lang('FORM_INVALID');
			}
			// If no errors, process the form data
			if (empty($errors))
			{
				// Start timer
				$start_pr_purge_time = microtime(true);

				// Count before
				$sql_count = 'SELECT COUNT(*) AS total_rows
							  FROM ' . $this->table_prefix . 'sebo_postreact_icon';
				$result = $this->db->sql_query($sql_count);
				$total_deleted = (int) $this->db->sql_fetchfield('total_rows');
				$this->db->sql_freeresult($result);

				// do it (DELETE FROM instead of TRUNCATE TABLE: SQLite, a
				// supported phpBB database, has no TRUNCATE statement)
				$sql_truncate = 'DELETE FROM ' . $this->table_prefix . 'sebo_postreact_icon';
				$this->db->sql_query($sql_truncate);
				$this->icon_manager->reset_cache();

				// Stop time
				$execution_pr_purge_time = microtime(true) - $start_pr_purge_time;

				meta_refresh(5, $this->u_action);
				$message = $this->language->lang('PR_PURGEICOSYSTEM_UPDATED', $total_deleted, round($execution_pr_purge_time, 3)) . '<br /><br />' . $this->language->lang('RETURN_ACP', $this->u_action);

				trigger_error($message);
			}
		}

		if ($this->request->is_set_post('purge_reaction_folder'))
		{
			// Test if the submitted form is valid
			if (!check_form_key('sebo_postreact_acp'))
			{
				$errors[] = $this->language->lang('FORM_INVALID');
			}
			// If no errors, process the form data
			if (empty($errors))
			{
				// Step 1: Get the full path to reactions: root/images/sebo_postreact/reactions/
				$reaction_subfolder = $this->phpbb_root_path . $this->url_reactions_path;

				// Step 2: Get the parent folder: root/images/sebo_postreact/
				// dirname() strips the last folder from the path
				$extension_main_folder = dirname($reaction_subfolder);

				// Step 3: Remove the entire extension folder in images
				// This removes sebo_postreact and everything inside it (including reactions)
				$this->remove_directory($extension_main_folder);

				meta_refresh(5, $this->u_action);
				$message = $this->language->lang('PR_PURGE_FOLDER_DONE') . '<br /><br />' . $this->language->lang('RETURN_ACP', $this->u_action);

				trigger_error($message);
			}
		}
	}

	/**
	 * Upload an image for a reaction which still uses the default icon.
	 * Sends a JSON response and terminates the request.
	 *
	 * @return void
	 */
	private function upload_icon()
	{
		$this->language->add_lang('posting');

		if (!$this->request->is_ajax() || !check_link_hash($this->request->variable('link_hash', ''), 'upload_pr'))
		{
			$this->send_upload_error($this->language->lang('FORM_INVALID'));
		}

		$icon_id = $this->request->variable('id', 0);

		$sql = 'SELECT icon_url
			FROM ' . $this->table_prefix . 'sebo_postreact_icon
			WHERE icon_id = ' . (int) $icon_id;
		$result = $this->db->sql_query($sql);
		$current_url = $this->db->sql_fetchfield('icon_url');
		$this->db->sql_freeresult($result);

		if ($current_url !== $this->url_reactions_path . 'default.svg')
		{
			$this->send_upload_error($this->language->lang('PR_UPLOAD_FAILED'));
		}

		try
		{
			if (!$this->filesystem->exists($this->phpbb_root_path . $this->url_reactions_path))
			{
				$this->filesystem->mkdir($this->phpbb_root_path . $this->url_reactions_path, 0755);
			}
		}
		catch (\phpbb\filesystem\exception\filesystem_exception $e)
		{
			$this->send_upload_error($this->language->lang('PR_UPLOAD_FAILED'));
		}

		// SVG is deliberately excluded because it can carry scripts
		$this->files_upload->set_allowed_extensions(['jpg', 'jpeg', 'png', 'gif', 'webp']);
		$this->files_upload->set_max_filesize(2 * 1024 * 1024);
		$this->files_upload->set_disallowed_content(explode('|', $this->config['mime_triggers']));

		$file = $this->files_upload->handle_upload('files.types.form', 'pr_icon');

		if (count($file->error))
		{
			$this->send_upload_error(implode(' ', array_filter($file->error)));
		}

		$file->clean_filename('real');

		// Use a random name if the original one is not accepted by the ACP form or is already taken
		$filename = $file->get('realname');
		if (!preg_match('#^[a-z0-9_\-]+\.(jpe?g|png|gif|webp)$#', $filename)
			|| $this->filesystem->exists($this->phpbb_root_path . $this->url_reactions_path . $filename))
		{
			$file->clean_filename('unique_ext', 'pr' . (int) $icon_id . '_');
		}

		$file->move_file(rtrim($this->url_reactions_path, '/'));

		// Missing dimensions mean that the file is not a real image
		if (count($file->error) || !$file->get('width') || !$file->get('height'))
		{
			$file->remove();
			$this->send_upload_error(implode(' ', array_filter($file->error)));
		}

		$filename = $file->get('realname');
		$sql_ary = [
			'icon_url'		=> $this->url_reactions_path . $filename,
			'icon_width'	=> (int) $file->get('width'),
			'icon_height'	=> (int) $file->get('height'),
		];

		$sql = 'UPDATE ' . $this->table_prefix . 'sebo_postreact_icon
			SET ' . $this->db->sql_build_array('UPDATE', $sql_ary) . '
			WHERE icon_id = ' . (int) $icon_id;
		$this->db->sql_query($sql);

		$this->icon_manager->reset_cache();

		$json_response = new \phpbb\json_response();
		$json_response->send(array_merge($sql_ary, [
			'success'	=> true,
			'filename'	=> $filename,
		]));
	}

	/**
	 * Send an upload error as JSON and terminate the request.
	 *
	 * @param string $message Error message
	 * @return void
	 */
	private function send_upload_error($message)
	{
		$json_response = new \phpbb\json_response();
		$json_response->send([
			'success'	=> false,
			'message'	=> ($message !== '') ? $message : $this->language->lang('PR_UPLOAD_FAILED'),
		]);
	}

	public function set_page_url($u_action)
	{
		$this->u_action = $u_action;
	}
}
