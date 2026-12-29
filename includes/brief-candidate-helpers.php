<?php
/**
 * BriefCandidate helpers — find/create, query, uniqueness (P0).
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

/**
 * Stage choices for BriefCandidate.
 *
 * @return array<string, string>
 */
function tav_get_brief_candidate_stage_choices(): array
{
    return [
        'sourced'             => __('Sourced', 'the-admin-vault'),
        'screened'            => __('Screened', 'the-admin-vault'),
        'rejected_at_screen'  => __('Rejected at Screen', 'the-admin-vault'),
        'client_ranked'       => __('Client Ranked', 'the-admin-vault'),
        'in_clearance'        => __('In Clearance', 'the-admin-vault'),
        'cleared'             => __('Cleared', 'the-admin-vault'),
        'flagged'             => __('Flagged', 'the-admin-vault'),
        'withdrawn'           => __('Withdrawn', 'the-admin-vault'),
    ];
}

/**
 * Visibility choices for BriefCandidate and field scoping.
 *
 * @return array<string, string>
 */
function tav_get_visibility_choices(): array
{
    return [
        'internal' => __('Internal', 'the-admin-vault'),
        'screened' => __('Screened', 'the-admin-vault'),
        'cleared'  => __('Cleared', 'the-admin-vault'),
    ];
}

/**
 * Defaults for a newly created BriefCandidate row.
 *
 * Fulfillment and the P0 migration must both use these — a row backfilled from
 * legacy `storytellers` meta has to be indistinguishable from one created by an
 * assignment, or migrated candidates end up at a different visibility level than
 * live ones once client-facing scoping is enforced (WS-7).
 *
 * @return array<string, string>
 */
function tav_get_new_brief_candidate_defaults(): array
{
    return [
        'stage'      => 'sourced',
        'visibility' => 'internal',
    ];
}

/**
 * Find existing BriefCandidate for a creator + brief pair.
 */
function tav_find_brief_candidate(int $brief_id, int $creator_id): ?WP_Post
{
    if ($brief_id <= 0 || $creator_id <= 0) {
        return null;
    }

    $posts = get_posts([
        'post_type'      => 'brief_candidate',
        'post_status'    => 'any',
        'posts_per_page' => 1,
        'fields'         => 'all',
        'meta_query'     => [
            'relation' => 'AND',
            [
                'key'     => 'brief',
                'value'   => $brief_id,
                'compare' => '=',
            ],
            [
                'key'     => 'creator',
                'value'   => $creator_id,
                'compare' => '=',
            ],
        ],
    ]);

    return !empty($posts[0]) ? $posts[0] : null;
}

/**
 * Find or create a BriefCandidate row for fulfillment / migration.
 */
function tav_find_or_create_brief_candidate(int $brief_id, int $creator_id, array $defaults = []): int|WP_Error
{
    if ($brief_id <= 0 || $creator_id <= 0) {
        return new WP_Error('invalid_ids', __('Invalid brief or creator ID.', 'the-admin-vault'));
    }

    $existing = tav_find_brief_candidate($brief_id, $creator_id);
    if ($existing instanceof WP_Post) {
        $candidate_id = (int) $existing->ID;

        // Re-activate a withdrawn row when the creator is selected again. Never
        // downgrade stage or visibility on an active assignment — re-fulfillment
        // must not wipe screening or clearance work already recorded.
        if (function_exists('get_field') && function_exists('update_field')) {
            $stage = (string) get_field('stage', $candidate_id);
            if ($stage === 'withdrawn' && !empty($defaults)) {
                update_field('stage', $defaults['stage'] ?? 'sourced', $candidate_id);
                update_field('visibility', $defaults['visibility'] ?? 'internal', $candidate_id);
            }
        }

        return $candidate_id;
    }

    $brief_post   = get_post($brief_id);
    $creator_post = get_post($creator_id);
    if (!$brief_post || $brief_post->post_type !== 'request') {
        return new WP_Error('invalid_brief', __('Brief not found.', 'the-admin-vault'));
    }
    if (!$creator_post || $creator_post->post_type !== 'storyteller') {
        return new WP_Error('invalid_creator', __('Creator not found.', 'the-admin-vault'));
    }

    $title = sprintf(
        __('Brief #%1$d × %2$s', 'the-admin-vault'),
        $brief_id,
        $creator_post->post_title
    );

    $candidate_id = wp_insert_post([
        'post_type'   => 'brief_candidate',
        'post_status' => 'publish',
        'post_title'  => $title,
    ], true);

    if (is_wp_error($candidate_id)) {
        return $candidate_id;
    }

    if (function_exists('update_field')) {
        update_field('brief', $brief_id, $candidate_id);
        update_field('creator', $creator_id, $candidate_id);
        update_field('stage', $defaults['stage'] ?? 'sourced', $candidate_id);
        update_field('visibility', $defaults['visibility'] ?? 'internal', $candidate_id);

        if (!empty($defaults['fit_rationale'])) {
            update_field('fit_rationale', $defaults['fit_rationale'], $candidate_id);
        }
    } else {
        update_post_meta($candidate_id, 'brief', $brief_id);
        update_post_meta($candidate_id, 'creator', $creator_id);
        update_post_meta($candidate_id, 'stage', $defaults['stage'] ?? 'sourced');
        update_post_meta($candidate_id, 'visibility', $defaults['visibility'] ?? 'internal');
    }

    return (int) $candidate_id;
}

/**
 * Sync BriefCandidate rows for a brief from storyteller ID list (fulfillment bridge).
 *
 * Candidates dropped from the selection are marked `withdrawn` rather than deleted,
 * so any screening or clearance work already recorded against them survives a
 * re-assignment.
 *
 * @param int[] $creator_ids
 */
function tav_sync_brief_candidates_for_brief(int $brief_id, array $creator_ids): void
{
    $creator_ids = array_values(array_filter(array_unique(array_map('intval', $creator_ids))));

    foreach ($creator_ids as $creator_id) {
        tav_find_or_create_brief_candidate($brief_id, $creator_id, tav_get_new_brief_candidate_defaults());
    }

    tav_withdraw_unselected_brief_candidates($brief_id, $creator_ids);
    tav_promote_brief_candidates_for_client_review($brief_id, $creator_ids);
}

/**
 * Bump selected BriefCandidate rows to client-visible when fulfillment ships.
 *
 * Fulfillment creates rows at visibility=internal. Once the brief moves to
 * ready_review, selected candidates should be visible on the client portal.
 * Never downgrade a row that has already been promoted to cleared.
 *
 * @param int[] $creator_ids
 */
function tav_promote_brief_candidates_for_client_review(int $brief_id, array $creator_ids): void
{
    if (!function_exists('get_field') || !function_exists('update_field')) {
        return;
    }

    $visibility_order = ['internal' => 0, 'screened' => 1, 'cleared' => 2];

    foreach ($creator_ids as $creator_id) {
        $candidate = tav_find_brief_candidate($brief_id, (int) $creator_id);
        if (!$candidate instanceof WP_Post) {
            continue;
        }

        $candidate_id = (int) $candidate->ID;
        $visibility   = (string) get_field('visibility', $candidate_id);
        $current      = $visibility_order[$visibility] ?? 0;

        if ($current < $visibility_order['screened']) {
            update_field('visibility', 'screened', $candidate_id);
        }
    }
}

/**
 * Mark BriefCandidate rows withdrawn when their creator is no longer selected.
 *
 * @param int[] $selected_creator_ids
 */
function tav_withdraw_unselected_brief_candidates(int $brief_id, array $selected_creator_ids): void
{
    if (!function_exists('update_field')) {
        return;
    }

    $candidates = get_posts([
        'post_type'      => 'brief_candidate',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'meta_query'     => [
            [
                'key'     => 'brief',
                'value'   => $brief_id,
                'compare' => '=',
            ],
        ],
    ]);

    foreach ($candidates as $candidate_id) {
        $creator    = get_field('creator', $candidate_id);
        $creator_id = is_object($creator) ? (int) $creator->ID : (int) $creator;

        if ($creator_id <= 0 || in_array($creator_id, $selected_creator_ids, true)) {
            continue;
        }

        if ((string) get_field('stage', $candidate_id) === 'withdrawn') {
            continue;
        }

        update_field('stage', 'withdrawn', $candidate_id);
    }
}

/**
 * Get creator IDs for a brief — BriefCandidate first, legacy meta fallback.
 *
 * @param string[] $exclude_stages Stages that no longer count as assigned.
 *
 * @return int[]
 */
function tav_get_assigned_creator_ids_for_brief(int $brief_id, array $exclude_stages = ['withdrawn']): array
{
    $candidates = get_posts([
        'post_type'      => 'brief_candidate',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'meta_query'     => [
            [
                'key'     => 'brief',
                'value'   => $brief_id,
                'compare' => '=',
            ],
        ],
    ]);

    if (!empty($candidates)) {
        $ids = [];
        foreach ($candidates as $candidate_id) {
            $stage = function_exists('get_field')
                ? get_field('stage', $candidate_id)
                : get_post_meta($candidate_id, 'stage', true);
            if (in_array((string) $stage, $exclude_stages, true)) {
                continue;
            }

            $creator = function_exists('get_field')
                ? get_field('creator', $candidate_id)
                : get_post_meta($candidate_id, 'creator', true);
            $creator_id = is_object($creator) ? (int) $creator->ID : (int) $creator;
            if ($creator_id > 0) {
                $ids[] = $creator_id;
            }
        }

        // BriefCandidate rows exist for this brief — treat them as source of truth
        // even when every row is withdrawn (do not resurrect stale legacy meta).
        return array_values(array_unique($ids));
    }

    $legacy = get_post_meta($brief_id, 'storytellers', true);
    if (!is_array($legacy)) {
        return [];
    }

    return array_values(array_filter(array_map(static function ($item) {
        return is_object($item) ? (int) $item->ID : (int) $item;
    }, $legacy)));
}

/**
 * All BriefCandidate posts for a brief (including withdrawn).
 *
 * @return WP_Post[]
 */
function tav_get_brief_candidates_for_brief(int $brief_id): array
{
    if ($brief_id <= 0) {
        return [];
    }

    $posts = get_posts([
        'post_type'      => 'brief_candidate',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
        'meta_query'     => [
            [
                'key'     => 'brief',
                'value'   => $brief_id,
                'compare' => '=',
            ],
        ],
    ]);

    return is_array($posts) ? $posts : [];
}

/**
 * BriefCandidate IDs for a brief.
 *
 * @return int[]
 */
function tav_get_brief_candidate_ids(int $brief_id): array
{
    if (function_exists('ccc_get_brief_candidate_ids')) {
        return ccc_get_brief_candidate_ids($brief_id);
    }

    return array_map(static function ($post): int {
        return (int) $post->ID;
    }, tav_get_brief_candidates_for_brief($brief_id));
}

/**
 * Stage of every BriefCandidate on a brief, keyed by creator ID.
 *
 * Includes withdrawn rows — the fulfillment UI needs to show that a de-selected
 * creator still has a row carrying earlier screening work.
 *
 * @return array<int, string>
 */
function tav_get_brief_candidate_stages_for_brief(int $brief_id): array
{
    if ($brief_id <= 0) {
        return [];
    }

    $candidates = get_posts([
        'post_type'      => 'brief_candidate',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'meta_query'     => [
            [
                'key'     => 'brief',
                'value'   => $brief_id,
                'compare' => '=',
            ],
        ],
    ]);

    $stages = [];
    foreach ($candidates as $candidate_id) {
        $creator = function_exists('get_field')
            ? get_field('creator', $candidate_id)
            : get_post_meta($candidate_id, 'creator', true);
        $creator_id = is_object($creator) ? (int) $creator->ID : (int) $creator;
        if ($creator_id <= 0) {
            continue;
        }

        $stage = function_exists('get_field')
            ? get_field('stage', $candidate_id)
            : get_post_meta($candidate_id, 'stage', true);

        $stages[$creator_id] = (string) $stage;
    }

    return $stages;
}

/**
 * Whether a field visibility level is visible to the client at their current stage.
 */
function tav_visibility_visible_to_client(string $field_visibility, string $client_stage = 'screened'): bool
{
    $order = ['internal' => 0, 'screened' => 1, 'cleared' => 2];
    $client_level = $order[$client_stage] ?? 1;
    $field_level  = $order[$field_visibility] ?? 0;

    return $field_level <= $client_level && $field_level > 0;
}

add_action('acf/save_post', 'tav_validate_brief_candidate_uniqueness', 5);

function tav_validate_brief_candidate_uniqueness($post_id): void
{
    if (get_post_type($post_id) !== 'brief_candidate') {
        return;
    }

    if (!function_exists('get_field')) {
        return;
    }

    $brief   = get_field('brief', $post_id);
    $creator = get_field('creator', $post_id);
    $brief_id   = is_object($brief) ? (int) $brief->ID : (int) $brief;
    $creator_id = is_object($creator) ? (int) $creator->ID : (int) $creator;

    if ($brief_id <= 0 || $creator_id <= 0) {
        return;
    }

    $duplicate = tav_find_brief_candidate($brief_id, $creator_id);
    if ($duplicate instanceof WP_Post && (int) $duplicate->ID !== (int) $post_id) {
        wp_die(
            esc_html__('A brief candidate already exists for this creator and brief.', 'the-admin-vault'),
            esc_html__('Duplicate Brief Candidate', 'the-admin-vault'),
            ['response' => 403, 'back_link' => true]
        );
    }
}

add_action('acf/save_post', 'tav_guard_brief_candidate_clearance', 20);

function tav_guard_brief_candidate_clearance($post_id): void
{
    if (get_post_type($post_id) !== 'brief_candidate') {
        return;
    }

    if (tav_user_can_promote_cleared()) {
        return;
    }

    if (!function_exists('get_field')) {
        return;
    }

    $stage = get_field('stage', $post_id);
    if (in_array($stage, ['cleared', 'flagged'], true)) {
        update_field('stage', 'in_clearance', $post_id);
    }
}
