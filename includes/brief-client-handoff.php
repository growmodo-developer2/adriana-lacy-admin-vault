<?php
/**
 * Brief-level handoffs between the team and the client (Build Spec §5, §8).
 *
 * Two transitions live here, both of which release work to the client:
 *  - screening → awaiting_client_ranking (the screened pool)
 *  - outreach  → delivered (the clearance record)
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

/**
 * Who may push a brief across a client-facing boundary.
 *
 * Reviewers and admins always can; a researcher only on their own accepted brief.
 */
function tav_user_can_manage_brief_handoff(int $request_id, ?WP_User $user = null): bool
{
    $user = $user ?? wp_get_current_user();

    if (!$user->exists() || !tav_user_can_access_brief_workspace($request_id, $user)) {
        return false;
    }

    return !tav_brief_is_immutable($request_id) || user_can($user, 'administrator');
}

/**
 * Whether the user may deliver the clearance record to the client.
 *
 * Releasing the screened pool is researcher work, but clearance is a §4
 * "promote to cleared" decision and belongs to the reviewer or an admin. A
 * researcher screening the brief must not be able to publish findings.
 */
function tav_user_can_deliver_brief_clearance(int $request_id, ?WP_User $user = null): bool
{
    $user = $user ?? wp_get_current_user();

    if (!tav_user_can_manage_brief_handoff($request_id, $user)) {
        return false;
    }

    return tav_user_can('tav_promote_cleared', $user);
}

/**
 * BriefCandidate IDs on a brief sitting at a given stage.
 *
 * @return int[]
 */
function tav_get_brief_candidate_ids_at_stage(int $request_id, string $stage): array
{
    $ids = [];

    foreach (tav_get_brief_candidates_for_brief($request_id) as $candidate) {
        $candidate_stage = function_exists('get_field')
            ? (string) get_field('stage', $candidate->ID)
            : (string) get_post_meta($candidate->ID, 'stage', true);

        if ($candidate_stage === $stage) {
            $ids[] = (int) $candidate->ID;
        }
    }

    return $ids;
}

/**
 * Whether the screened pool can still be released to the client.
 */
function tav_brief_can_release_screened_pool(int $request_id): bool
{
    $status = function_exists('ccc_get_request_status')
        ? ccc_get_request_status($request_id)
        : (string) get_post_meta($request_id, 'status', true);

    if (function_exists('ccc_normalize_brief_status')) {
        $status = ccc_normalize_brief_status($status);
    }

    if (!in_array($status, ['assigned', 'screening'], true)) {
        return false;
    }

    return !empty(tav_get_brief_candidate_ids_at_stage($request_id, 'screened'));
}

/**
 * Release the screened pool and hand the brief to the client for ranking.
 *
 * The gate is the ranking size, not the full screened pool target: the client
 * cannot submit ceil(N × 1.5) ranks out of fewer candidates than that.
 *
 * @return true|WP_Error
 */
function tav_release_screened_pool_to_client(int $request_id): bool|WP_Error
{
    if ($request_id <= 0 || get_post_type($request_id) !== 'request') {
        return new WP_Error('invalid_brief', __('Brief not found.', 'the-admin-vault'));
    }

    if (!tav_user_can_manage_brief_handoff($request_id)) {
        return new WP_Error('forbidden', __('You cannot release this brief to the client.', 'the-admin-vault'));
    }

    if (!tav_brief_can_release_screened_pool($request_id)) {
        return new WP_Error('handoff_state', __('This brief is not in a state where the screened pool can be released.', 'the-admin-vault'));
    }

    $screened = tav_get_brief_candidate_ids_at_stage($request_id, 'screened');
    $required = function_exists('ccc_get_brief_ranking_size') ? ccc_get_brief_ranking_size($request_id) : count($screened);

    if (count($screened) < $required) {
        return new WP_Error(
            'pool_too_small',
            sprintf(
                /* translators: %1$d: screened count, %2$d: required ranking size */
                __('Only %1$d candidates are screened. The client must rank %2$d, so screen more before releasing.', 'the-admin-vault'),
                count($screened),
                $required
            )
        );
    }

    foreach ($screened as $candidate_id) {
        if (function_exists('update_field')) {
            update_field('visibility', 'screened', $candidate_id);
        }
        update_post_meta($candidate_id, 'visibility', 'screened');
    }

    update_post_meta($request_id, 'screened_pool_released_at', gmdate('Y-m-d H:i:s'));
    update_post_meta($request_id, 'screened_pool_size', count($screened));

    if (function_exists('ccc_set_request_status')) {
        ccc_set_request_status($request_id, 'awaiting_client_ranking');
    }

    if (function_exists('ccc_send_client_ranking_ready_email')) {
        ccc_send_client_ranking_ready_email($request_id);
    }

    return true;
}

/**
 * Whether the clearance record can be delivered to the client.
 */
function tav_brief_can_deliver_to_client(int $request_id): bool
{
    $status = function_exists('ccc_get_request_status')
        ? ccc_get_request_status($request_id)
        : (string) get_post_meta($request_id, 'status', true);

    if (function_exists('ccc_normalize_brief_status')) {
        $status = ccc_normalize_brief_status($status);
    }

    if (!in_array($status, ['clearance', 'outreach'], true)) {
        return false;
    }

    return !empty(tav_get_brief_candidate_ids_at_stage($request_id, 'cleared'));
}

/**
 * Deliver the clearance record to the client.
 *
 * @return true|WP_Error
 */
function tav_deliver_brief_to_client(int $request_id): bool|WP_Error
{
    if ($request_id <= 0 || get_post_type($request_id) !== 'request') {
        return new WP_Error('invalid_brief', __('Brief not found.', 'the-admin-vault'));
    }

    if (!tav_user_can_deliver_brief_clearance($request_id)) {
        return new WP_Error('forbidden', __('Only a reviewer or administrator can deliver the clearance record.', 'the-admin-vault'));
    }

    if (!tav_brief_can_deliver_to_client($request_id)) {
        return new WP_Error('handoff_state', __('This brief has no cleared candidates to deliver yet.', 'the-admin-vault'));
    }

    foreach (tav_get_brief_candidate_ids_at_stage($request_id, 'cleared') as $candidate_id) {
        if (function_exists('update_field')) {
            update_field('visibility', 'cleared', $candidate_id);
        }
        update_post_meta($candidate_id, 'visibility', 'cleared');
    }

    update_post_meta($request_id, 'delivered_at', gmdate('Y-m-d H:i:s'));
    update_post_meta($request_id, 'delivered_by', get_current_user_id());

    if (function_exists('ccc_set_request_status')) {
        ccc_set_request_status($request_id, 'delivered');
    }

    if (function_exists('ccc_send_client_delivery_ready_email')) {
        ccc_send_client_delivery_ready_email($request_id);
    }

    if (function_exists('tav_sync_engaged_with_on_delivery')) {
        tav_sync_engaged_with_on_delivery($request_id);
    }

    return true;
}

/**
 * Clearance summary for the workspace header.
 *
 * @return array{ranked: int, cleared: int, in_clearance: int, queued: int, target: int}
 */
function tav_get_brief_ranking_summary(int $request_id): array
{
    if (!function_exists('ccc_get_brief_clearance_progress')) {
        return ['ranked' => 0, 'cleared' => 0, 'in_clearance' => 0, 'queued' => 0, 'target' => 0];
    }

    $progress = ccc_get_brief_clearance_progress($request_id);

    return [
        'ranked'       => count(ccc_get_brief_ranked_candidate_ids($request_id)),
        'cleared'      => (int) $progress['cleared'],
        'in_clearance' => (int) $progress['in_clearance'],
        'queued'       => (int) $progress['queued'],
        'target'       => (int) $progress['target'],
    ];
}
