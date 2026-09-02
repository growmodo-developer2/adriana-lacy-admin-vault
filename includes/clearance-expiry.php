<?php
/**
 * Clearance expiry and refresh_required — Build Spec §11.4.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

add_action('init', 'tav_sync_expired_clearances', 20);

/**
 * Mark creators with expired clearance as refresh_required on record_status.
 */
function tav_sync_expired_clearances(): void
{
    if (!is_admin() && !function_exists('tav_is_frontend_portal_context')) {
        return;
    }
    if (!is_admin() && !(function_exists('tav_is_frontend_portal_context') && tav_is_frontend_portal_context())) {
        return;
    }

    static $ran = false;
    if ($ran) {
        return;
    }
    $ran = true;

    $candidates = get_posts([
        'post_type'      => 'brief_candidate',
        'post_status'    => 'publish',
        'posts_per_page' => 100,
        'meta_query'     => [[
            'key'     => 'stage',
            'value'   => 'cleared',
            'compare' => '=',
        ]],
    ]);

    $today = gmdate('Y-m-d');
    foreach ($candidates as $bc) {
        $block = function_exists('get_field') ? get_field('clearance_block', $bc->ID) : [];
        $until = is_array($block) ? trim((string) ($block['valid_until'] ?? '')) : '';
        if ($until === '' || $until >= $today) {
            continue;
        }

        $creator_id = function_exists('get_field') ? (int) get_field('creator', $bc->ID) : 0;
        if ($creator_id <= 0) {
            continue;
        }

        if (function_exists('update_field')) {
            update_field('record_status', 'refresh_required', $creator_id);
        }
        update_post_meta($creator_id, 'record_status', 'refresh_required');
        update_post_meta($bc->ID, 'clearance_expired_at', gmdate('Y-m-d H:i:s'));
    }
}

/**
 * Whether a creator has refresh clearance type available.
 */
function tav_creator_needs_refresh_clearance(int $creator_id): bool
{
    if (!function_exists('get_field')) {
        return false;
    }

    return (string) get_field('record_status', $creator_id) === 'refresh_required';
}
