<?php
/**
 * OutreachAttempt log — Build Spec §2.1, §10 P2.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

add_action('init', 'tav_register_outreach_attempt_cpt');

function tav_register_outreach_attempt_cpt(): void
{
    register_post_type('outreach_attempt', [
        'labels'              => ['name' => __('Outreach Attempts', 'the-admin-vault')],
        'public'              => false,
        'show_ui'             => false,
        'show_in_menu'        => false,
        'supports'            => ['title'],
        'capability_type'     => 'post',
        'map_meta_cap'        => true,
    ]);
}

/**
 * @return array<int, array<string, string>>
 */
function tav_get_outreach_attempts(int $brief_id, int $candidate_id = 0): array
{
    $meta_query = [[
        'key'   => 'brief_id',
        'value' => $brief_id,
    ]];
    if ($candidate_id > 0) {
        $meta_query[] = [
            'key'   => 'candidate_id',
            'value' => $candidate_id,
        ];
    }

    $posts = get_posts([
        'post_type'      => 'outreach_attempt',
        'post_status'    => 'publish',
        'posts_per_page' => 50,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'meta_query'     => $meta_query,
    ]);

    $rows = [];
    foreach ($posts as $post) {
        $rows[] = [
            'id'           => (string) $post->ID,
            'channel'      => (string) get_post_meta($post->ID, 'channel', true),
            'outcome'      => (string) get_post_meta($post->ID, 'outcome', true),
            'contacted_at' => (string) get_post_meta($post->ID, 'contacted_at', true),
            'notes'        => (string) get_post_meta($post->ID, 'notes', true),
            'creator'      => (string) get_post_meta($post->ID, 'creator_label', true),
        ];
    }

    return $rows;
}

/**
 * @return true|WP_Error
 */
function tav_log_outreach_attempt(array $input): bool|WP_Error
{
    $brief_id     = (int) ($input['brief_id'] ?? 0);
    $candidate_id = (int) ($input['candidate_id'] ?? 0);
    $channel      = sanitize_key($input['channel'] ?? '');
    $outcome      = sanitize_key($input['outcome'] ?? '');
    $notes        = sanitize_textarea_field((string) ($input['notes'] ?? ''));

    if ($brief_id <= 0 || $candidate_id <= 0) {
        return new WP_Error('invalid', __('Brief and candidate are required.', 'the-admin-vault'));
    }
    if ($channel === '' || $outcome === '') {
        return new WP_Error('required', __('Channel and outcome are required.', 'the-admin-vault'));
    }

    $creator_id = function_exists('get_field') ? (int) get_field('creator', $candidate_id) : 0;
    $creator_label = $creator_id > 0 ? get_the_title($creator_id) : '';

    $post_id = wp_insert_post([
        'post_type'   => 'outreach_attempt',
        'post_status' => 'publish',
        'post_title'  => sprintf(__('Outreach — brief #%d', 'the-admin-vault'), $brief_id),
    ], true);

    if (is_wp_error($post_id)) {
        return $post_id;
    }

    update_post_meta($post_id, 'brief_id', $brief_id);
    update_post_meta($post_id, 'candidate_id', $candidate_id);
    update_post_meta($post_id, 'channel', $channel);
    update_post_meta($post_id, 'outcome', $outcome);
    update_post_meta($post_id, 'notes', $notes);
    update_post_meta($post_id, 'contacted_at', gmdate('Y-m-d H:i:s'));
    update_post_meta($post_id, 'creator_label', $creator_label);
    update_post_meta($post_id, 'logged_by', get_current_user_id());

    return true;
}

/**
 * Stuck outreach rows for exceptions panel.
 *
 * @return array<int, array<string, string>>
 */
function tav_get_stuck_outreach_rows(): array
{
    $rows   = [];
    $briefs = function_exists('ccc_get_pipeline_brief_posts') ? ccc_get_pipeline_brief_posts(200) : [];

    foreach ($briefs as $post) {
        if (function_exists('ccc_get_request_status') && ccc_get_request_status($post->ID) !== 'outreach') {
            continue;
        }
        $attempts = tav_get_outreach_attempts($post->ID);
        $last     = $attempts[0]['contacted_at'] ?? (string) get_post_meta($post->ID, 'status_entered_at', true);
        $days     = function_exists('ccc_get_brief_days_in_status') ? ccc_get_brief_days_in_status($post->ID) : 0;
        if ($days < 8) {
            continue;
        }
        $creator = $attempts[0]['creator'] ?? '—';
        $rows[]  = [
            'brief'        => function_exists('tav_ops_brief_label') ? tav_ops_brief_label($post->ID) : get_the_title($post->ID),
            'creator'      => $creator,
            'last_contact' => function_exists('tav_ops_format_date') ? tav_ops_format_date((string) $last) : ($last !== '' ? substr($last, 0, 10) : '—'),
            'channel'      => $attempts[0]['channel'] ?? '—',
            '_url'         => function_exists('tav_ops_brief_workspace_url') ? tav_ops_brief_workspace_url($post->ID) : '',
            '_action'      => __('Workspace', 'the-admin-vault'),
        ];
    }

    return $rows;
}

/**
 * Handle outreach log POST from workspace.
 */
function tav_process_outreach_attempt_submission(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }
    if (sanitize_key($_POST['workspace_panel'] ?? '') !== 'outreach') {
        return;
    }
    if (!isset($_POST['tav_workspace_nonce']) || !wp_verify_nonce($_POST['tav_workspace_nonce'], 'tav_brief_workspace_save')) {
        return;
    }

    $request_id   = (int) ($_POST['request_id'] ?? 0);
    $candidate_id = (int) ($_POST['candidate_id'] ?? 0);
    if ($request_id <= 0 || !tav_user_can_edit_brief_workspace($request_id)) {
        return;
    }

    $result = tav_log_outreach_attempt([
        'brief_id'     => $request_id,
        'candidate_id' => $candidate_id,
        'channel'      => $_POST['outreach_channel'] ?? '',
        'outcome'      => $_POST['outreach_outcome'] ?? '',
        'notes'        => $_POST['outreach_notes'] ?? '',
    ]);

    $args = ['request_id' => $request_id, 'candidate_id' => $candidate_id];
    if (is_wp_error($result)) {
        $args['workspace_error'] = $result->get_error_code();
        set_transient('tav_workspace_error_' . get_current_user_id(), $result->get_error_message(), 60);
    } else {
        $args['workspace_saved'] = 'outreach_logged';
    }

    wp_safe_redirect(tav_get_dashboard_view_url('brief-workspace', $args));
    exit;
}

add_action('init', 'tav_process_outreach_attempt_submission', 5);
