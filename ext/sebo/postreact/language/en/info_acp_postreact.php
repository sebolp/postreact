<?php

/**
 *
 * PostReaction. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, sebo, https://www.fiatpandaclub.org
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */
if (!defined('IN_PHPBB'))
{
	exit;
}
if (empty($lang) || !is_array($lang))
{
	$lang = [];
}

$lang = array_merge($lang, [
	'ACP_POSTREACT_TITLE'	=> 'PostReaction',
	'ACP_POSTREACT'			=> 'Settings',
	'MEM_EXPLAIN'			=> 'To enable PostReaction, remember to setup permissions (and purge the cache!):',
	'PERM'					=> 'Permissions',
	'USER-GROUP'			=> 'User/Group',
	'ADVANCED'				=> 'Advanced permissions',
	'MESSAGES'				=> 'Messages',
	'ENABLE_DISABLE'		=> 'Enable / Disable',
	'DELETE'				=> 'Delete',
	'FREE_IP_EX'			=> '<strong>Free icon pack example:</strong> (external link)',
	'ADD_PR'				=> 'Add PostReaction',
	'ICON_ALT'				=> 'Alternative text',
	'ICON_HEIGHT'			=> 'Height (px)',
	'ICON_WIDTH'			=> 'Width (px)',
	'MEMORANDUM'			=> 'Watchout',
	'PR_PP_ME'				=> 'Buy me a beer for creating this extension',
	'PR_PP_ME_EXT'			=> '<label>Make a donation for this extension:</label><br><span>This extension is completely free. It is a project that I spend my time on for the enjoyment and use of the phpBB community. If you enjoy using this extension, or if it has benefited your forum, please consider <a href="https://www.paypal.com/donate/?hosted_button_id=GS3T9MFDJJGT4" target="_blank" rel="noreferrer noopener">buying me a beer</a>. It would be greatly appreciated. Thank you for downloading PostReaction!</span>',
	'PR_PP_ME_EXT_ALT'			=> 'Donate via PayPal',
	'ACP_POSTREACT_SETTING_SAVED'		=> 'Settings saved.',
	'ACP_POSTREACT_SETTING_NOT_SAVED'	=> 'OOPSSS! something wrong.',
	'POSTREACT_FAILED_ICONS'			=> 'Icons that failed to save',
	'DELETE_WARNING'					=> 'Are you sure you want to delete this icon? This cannot be undone.',
	'DELETE_DELETE'						=> 'Confirm',
	'DELETE_UNDONE'						=> 'Cancel',
	/* > 1.3.6 */
	'ACP_POSTREACT_PURGE'	=> 'P.R. Purge system',
	'ACP_POSTREACT_PURGE_T'	=> 'PostReaction Purge system',
	'PURGE_EXPLAIN'			=> 'To prevent unwanted reactions removal, visit "P.R. Purge System" module before uninstall the extension!',
	'PURGE_PAGE_EXPLAIN'	=> 'Welcome to PostReaction purge system. It was created to avoid unwanted icon and reactions removal while unistalling/updating the extension.<br>While you use Disable/Delete data from the extension manager without using this module, reactions won\'t be deleted.<br>This page has to be used to edit, check and remove reactions by your posts.<br>Use it before uninstall the extension to correctly drop your database tables. <strong>Those operations cannot be undone!</strong>.<br>You may have to manually drop tables in db if you want complete removal.',
	'PR_PS_S1'				=> 'Synchronize database',
	'PR_PS_S1_EXPLAIN'		=> 'Use this option to synchronize your reactions and posts. This checks if the reaction is still related to an existing post (e.g. it could has been deleted by mod or autopurge) or not. In case no post found, reaction will be deleted.<br>User stats are automatically updated.',
	'PR_PS_S1_EXPLAIN_SUB'	=> 'Depending on your database size, this can take a little bit. Check the timeout in your server settings if it fails.',
	'PR_PS_S2'				=> 'Purge reactions database',
	'PR_PS_S2_EXPLAIN'		=> 'Use this option to completely purge the post-associated reaction database. Do it before uninstalling the extension from the extension manager. You will lose all your reactions.',
	'PR_PS_S3'				=> 'Purge icons database',
	'PR_PS_S3_EXPLAIN'		=> 'Use this option to completely purge the icon/emoji database. Do it before uninstalling the extension from the extension manager. You will lose all your icons.',
	'PURGE_IT'				=> 'Delete data',
	'SYNC_IT'				=> 'Synchronize data',
	'PR_SYNCSYSTEM_UPDATED'	=> 'Database synchronization successful!<br>Removed <strong>%d</strong> reactions.<br><em>The query took %s seconds.</em>',
	'PR_PURGESYSTEM_UPDATED' => 'Database was successfully purged.<br>Removed <strong>%d</strong> reactions.<br><em>The query took %s seconds.</em>',
	'PR_PURGEICOSYSTEM_UPDATED' => 'Database was successfully purged.<br>Removed <strong>%d</strong> icons.<br><em>The query took %s seconds.</em>',
	/* > 2.1 */
	'CONFIG_SETTINGS'		=> 'General Settings',
	'ICON_SETTINGS'			=> 'Icon settings',
	'ENABLE_SELF_REACTING'	=> 'Allow users to react to their own posts',
	/* > 2.1.1 */
	'DISPLAY_POSITION'		=> 'Align reactions on post to ',
	'DISPLAY_POSITION_R'	=> 'RIGHT',
	'DISPLAY_POSITION_L'	=> 'LEFT',
	'SAVING_REQUIRED'		=> 'Remember to submit form to save this config',
	/* >2.3 */
	'ICON_EMOJI'			=> 'Emoji',
	'HOW_TO'				=> '<strong>To install a new reaction (animated too!):</strong><br>&#8226; Click the "Add PostReaction" button<br>',
	'FREE_EM_EX'            => '<strong>Free emoji collection example:</strong> (external link)',
	'PR_PURGE_REACTION_FOLDER'    => 'Purge reaction files folder',
	'PR_PURGE_REACTION_FOLDER_EXPLAIN' => 'Delete all reaction image files from the server folder. This will not delete the database entries, so use it after purging the database, before uninstalling this extension. This action cannot be undone!',
	'PR_PURGE_REACTION_FOLDER_EXPLAIN_AVOID' => 'You can avoid this operation if you manually delete the reaction files (and folders) from the server via FTP or file manager: from <code class="inline">%s</code> to <code class="inline">images/</code>',
	'PR_PURGE_FOLDER_BUTTON'    => 'Delete files and folders',
	'PR_PURGE_FOLDER_DONE'    => 'Files and directories deleted successfully.',
	'PR_DIR_NOT_EXISTS_MSG' => 'The reaction folder does not exist on the server: <code class="inline">%s</code>. Please create it and upload your reaction images there to use PostReaction extension. Otherwise, you will need to completely uninstall this extension and perform a fresh installation using the original extension files..',
	'ICON_URL'				=> 'Directory/Name - link',
	/* >2.4 */
	'RETURN_ACP'			=> '<a href="%s">Back to the ACP module</a>',
	/* >2.5 */
	/* for translators: edited in 2.5.0 'HOW_TO' lang key line 74, added "and search pages" for emojis use */
	'ACP_POSTREACT_ORDER'		=> 'Order',
	'ACP_POSTREACT_MOVE_UP'	=> 'Move Up',
	'ACP_POSTREACT_MOVE_DOWN'	=> 'Move Down',
	/* >2.5.1 */
	'PR_PURGE_CONFIRM_OPERATION' => 'Are you sure? This action cannot be undone!',
	'PR_IF_NOT_PURGE_BEFORE' => 'If you don\'t use the "PR Purge System", the data in the database will not be deleted to prevent unwanted uninstallations.',
	/* >2.6.4 */
	'PR_UPLOAD_IMAGE'		=> 'Upload image',
	'PR_UPLOAD_LOADING'		=> 'Uploading…',
	'PR_UPLOAD_DONE'		=> 'Image uploaded successfully.',
	'PR_UPLOAD_FAILED'		=> 'Upload failed.',
	'HOW_TO_UPLOAD_MANUAL'	=> '&#8226; add the file to the folder <code class="inline">%s</code><br>&#8226; Enter the file name including its extension: e.g., <code class="inline">icon.png</code> and path if needed e.g. <code class="inline">folder/icon.png</code><br>&#8226; add an emoji for web-push notification and search pages (optional)<br>&#8226; enable the reaction<br>&#8226; save settings',
	'HOW_TO_UPLOAD_AUTO'	=> '&#8226; click the newly created default image at the bottom of the list (file name, path, and size are auto-filled)<br>&#8226; change <b>only</b> the size if needed (<u>leave the name and path unchanged</u>)<br>&#8226; add the description / alternative text to be displayed<br>&#8226; add an emoji for web-push notification and search pages (optional)<br>&#8226; enable the reaction<br>&#8226; save settings',
	'HOW_TO_UPLOAD_AUTO_LABEL'	=> 'Automatic upload',
	'HOW_TO_UPLOAD_MANUAL_LABEL'	=> 'Manual upload',
]);
