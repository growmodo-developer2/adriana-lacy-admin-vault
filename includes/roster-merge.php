<?php
/**
 * Creator roster merge tool — Build Spec §2.4, §10 P2.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

/**
 * Merge duplicate creator records — preserves BriefCandidate history.
 *
 * @return true|WP_Error
 */
function tav_merge_storyteller_records(int $keep_id, int $merge_id): bool|WP_Error
{
    if ($keep_id <= 0 || $merge_id <= 0 || $keep_id === $merge_id) {
        return new WP_Error('invalid', __('Choose two different creator records.', 'the-admin-vault'));
    }
    if (get_post_type($keep_id) !== 'storyteller' || get_post_type($merge_id) !== 'storyteller') {
        return new WP_Error('invalid', __('Both records must be creators.', 'the-admin-vault'));
    }
    if (!current_user_can('administrator') && !tav_user_can('vs_manage_briefs')) {
        return new WP_Error('forbidden', __('You cannot merge creator records.', 'the-admin-vault'));
    }

    // Re-point BriefCandidate rows.
    $bc_posts = get_posts([
        'post_type'      => 'brief_candidate',
        'post_status'    => 'any',
        'posts_per_page' => -1,
        'meta_query'     => [[
            'key'   => 'creator',
            'value' => $merge_id,
        ]],
    ]);

    foreach ($bc_posts as $bc) {
        if (function_exists('update_field')) {
            update_field('creator', $keep_id, $bc->ID);
        }
        update_post_meta($bc->ID, 'creator', $keep_id);
    }

    // Merge platform rows.
    if (function_exists('get_field') && function_exists('update_field')) {
        $keep_platforms  = (array) get_field('platforms_repeater', $keep_id);
        $merge_platforms = (array) get_field('platforms_repeater', $merge_id);
        update_field('platforms_repeater', array_merge($keep_platforms, $merge_platforms), $keep_id);

        $keep_samples  = (array) get_field('sample_work', $keep_id);
        $merge_samples = (array) get_field('sample_work', $merge_id);
        if (!empty($merge_samples)) {
            update_field('sample_work', array_merge($keep_samples, $merge_samples), $keep_id);
        }

        $keep_engaged = (array) get_field('engaged_with', $keep_id);
        $merge_engaged = (array) get_field('engaged_with', $merge_id);
        $ids = [];
        foreach (array_merge($keep_engaged, $merge_engaged) as $item) {
            $ids[] = is_object($item) ? (int) $item->ID : (int) $item;
        }
        update_field('engaged_with', array_values(array_unique(array_filter($ids))), $keep_id);

        $keep_findings = get_post_meta($merge_id, 'creator_findings', true);
        if (is_array($keep_findings) && !empty($keep_findings)) {
            $existing = get_post_meta($keep_id, 'creator_findings', true);
            $existing = is_array($existing) ? $existing : [];
            update_post_meta($keep_id, 'creator_findings', array_merge($existing, $keep_findings));
        }
    }

    update_post_meta($merge_id, 'merged_into', $keep_id);
    update_post_meta($merge_id, 'merged_at', gmdate('Y-m-d H:i:s'));
    wp_update_post([
        'ID'          => $merge_id,
        'post_status' => 'draft',
        'post_title'  => get_the_title($merge_id) . ' [merged]',
    ]);

    return true;
}

/**
 * Handle merge POST from roster-merge view.
 */
function tav_process_roster_merge_submission(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }
    if (sanitize_key($_POST['view'] ?? '') !== 'roster-merge') {
        return;
    }
    if (!isset($_POST['tav_roster_merge_nonce']) || !wp_verify_nonce($_POST['tav_roster_merge_nonce'], 'tav_roster_merge')) {
        return;
    }

    $keep   = (int) ($_POST['keep_id'] ?? 0);
    $merge  = (int) ($_POST['merge_id'] ?? 0);
    $result = tav_merge_storyteller_records($keep, $merge);

    if (is_wp_error($result)) {
        set_transient('tav_roster_merge_error_' . get_current_user_id(), $result->get_error_message(), 60);
        wp_safe_redirect(tav_get_dashboard_view_url('roster-merge', ['merge_error' => 1]));
        exit;
    }

    wp_safe_redirect(tav_get_dashboard_view_url('roster-merge', ['merged' => 1, 'keep_id' => $keep]));
    exit;
}

add_action('init', 'tav_process_roster_merge_submission', 5);
