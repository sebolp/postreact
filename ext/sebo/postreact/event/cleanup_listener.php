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
use sebo\postreact\service\notification_helper;
use sebo\postreact\service\reaction_count_cache;

/**
 * Removes PostReaction notifications when posts or users are deleted.
 */
class cleanup_listener implements EventSubscriberInterface
{
	/** @var notification_helper */
	protected $notification_helper;

	/** @var reaction_count_cache */
	protected $reaction_count_cache;

	public static function getSubscribedEvents()
	{
		return [
			'core.delete_posts_after'			=> 'delete_post_notifications',
			'core.delete_user_after'			=> 'delete_user_reactions',
			'core.move_posts_after'				=> 'refresh_counts',
			'core.set_post_visibility_after'	=> 'refresh_counts',
			'core.set_topic_visibility_after'	=> 'refresh_counts',
		];
	}

	public function __construct(notification_helper $notification_helper, reaction_count_cache $reaction_count_cache)
	{
		$this->notification_helper = $notification_helper;
		$this->reaction_count_cache = $reaction_count_cache;
	}

	/**
	 * @param \phpbb\event\data $event
	 */
	public function delete_post_notifications($event)
	{
		$post_ids = isset($event['post_ids']) ? (array) $event['post_ids'] : [];
		$this->notification_helper->delete_for_posts($post_ids);
	}

	/**
	 * @param \phpbb\event\data $event
	 */
	public function delete_user_reactions($event)
	{
		$user_ids = isset($event['user_ids']) ? array_map('intval', (array) $event['user_ids']) : [];
		$user_ids = array_filter($user_ids);

		if (empty($user_ids))
		{
			return;
		}
		$this->notification_helper->delete_for_users($user_ids);
		$this->reaction_count_cache->purge_all_topic_counts();
	}

	/**
	 * Refreshes the reaction counts cache for all topics.
	 */
	public function refresh_counts()
	{
		$this->reaction_count_cache->purge_all_topic_counts();
	}
}
