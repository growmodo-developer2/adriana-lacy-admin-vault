<?php
/**
 * Brief workspace — screening/clearance panels, freshness, save handlers (P1 Phase 2).
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

/** Days before platform figures are considered stale (Build Spec §11.5 / P1-09). */
const TAV_FIGURES_FRESHNESS_DAYS = 60;

/** Disqualifier checklist version stored on screening saves. */
const TAV_DISQUALIFIER_CHECKLIST_VERSION = 'v1';

/**
 * Build-spec placeholder disqualifier checklist (§11.3 v1).
 *
 * @return array<int, array{id: string, tier: string, label: string}>
 */
function tav_get_disqualifier_checklist_items(): array
{
    $items = [
        ['id' => 'dq_01', 'tier' => 'hard_fail', 'label' => __('Active hate speech or extremist affiliation', 'the-admin-vault')],
        ['id' => 'dq_02', 'tier' => 'hard_fail', 'label' => __('Fraud, impersonation, or purchased audience', 'the-admin-vault')],
        ['id' => 'dq_03', 'tier' => 'hard_fail', 'label' => __('Undisclosed paid political advocacy', 'the-admin-vault')],
        ['id' => 'dq_04', 'tier' => 'hard_fail', 'label' => __('Criminal conviction directly relevant to brief', 'the-admin-vault')],
        ['id' => 'dq_05', 'tier' => 'hard_fail', 'label' => __('Platform ban or permanent suspension on primary channel', 'the-admin-vault')],
        ['id' => 'dq_06', 'tier' => 'hard_fail', 'label' => __('Cannot verify identity or platform ownership', 'the-admin-vault')],
        ['id' => 'dq_07', 'tier' => 'hard_fail', 'label' => __('Active litigation disclosed as disqualifying', 'the-admin-vault')],
        ['id' => 'dq_08', 'tier' => 'hard_fail', 'label' => __('Refusal to complete standard authenticity check', 'the-admin-vault')],
        ['id' => 'dq_09', 'tier' => 'escalate', 'label' => __('Repeated controversial statements (context-dependent)', 'the-admin-vault')],
        ['id' => 'dq_10', 'tier' => 'escalate', 'label' => __('Undisclosed brand conflicts with client sector', 'the-admin-vault')],
        ['id' => 'dq_11', 'tier' => 'escalate', 'label' => __('Prior public criticism of client or peer org', 'the-admin-vault')],
        ['id' => 'dq_12', 'tier' => 'escalate', 'label' => __('Inflated or inconsistent audience metrics', 'the-admin-vault')],
        ['id' => 'dq_13', 'tier' => 'escalate', 'label' => __('Sensitive personal content in recent posts', 'the-admin-vault')],
        ['id' => 'dq_14', 'tier' => 'escalate', 'label' => __('Management disputes or reputation risk in trade press', 'the-admin-vault')],
        ['id' => 'dq_15', 'tier' => 'escalate', 'label' => __('Geo or language mismatch with brief requirements', 'the-admin-vault')],
        ['id' => 'dq_16', 'tier' => 'escalate', 'label' => __('Rate or availability misaligned with client budget', 'the-admin-vault')],
        ['id' => 'dq_17', 'tier' => 'brief_fit', 'label' => __('Niche overlap weak for stated campaign goal', 'the-admin-vault')],
        ['id' => 'dq_18', 'tier' => 'brief_fit', 'label' => __('Audience size below brief floor', 'the-admin-vault')],
        ['id' => 'dq_19', 'tier' => 'brief_fit', 'label' => __('Content tone misaligned with client brand', 'the-admin-vault')],
        ['id' => 'dq_20', 'tier' => 'brief_fit', 'label' => __('Limited sample work in required format', 'the-admin-vault')],
    ];

    return $items;
}

/**
 * Tier labels for disqualifier UI.
 *
 * @return array<string, string>
 */
function tav_get_disqualifier_tier_labels(): array
{
    return [
        'hard_fail' => __('Hard fail (auto-reject)', 'the-admin-vault'),
        'escalate'  => __('Escalate to reviewer', 'the-admin-vault'),
        'brief_fit' => __('Brief fit', 'the-admin-vault'),
    ];
}

/**
 * Which workspace panel to show for a BriefCandidate stage.
 *
 * @return 'screening'|'clearance'|'readonly'
 */
function tav_get_brief_workspace_panel_type(string $stage): string
{
    if (in_array($stage, ['client_ranked', 'in_clearance', 'cleared', 'flagged'], true)) {
        return 'clearance';
    }

    if (in_array($stage, ['sourced', 'screened', 'rejected_at_screen'], true)) {
        return 'screening';
    }

    return 'readonly';
}

/**
 * Platform repeater rows for a creator.
 *
 * @return array<int, array<string, mixed>>
 */
function tav_get_creator_platform_rows(int $creator_id): array
{
    if ($creator_id <= 0 || !function_exists('get_field')) {
        return [];
    }

    $rows = get_field('platforms_repeater', $creator_id);

    return is_array($rows) ? $rows : [];
}

/**
 * Platform rows with figures older than freshness threshold.
 *
 * @return array<int, array<string, mixed>>
 */
function tav_get_stale_creator_platform_rows(int $creator_id): array
{
    $stale  = [];
    $cutoff = strtotime('-' . TAV_FIGURES_FRESHNESS_DAYS . ' days');

    foreach (tav_get_creator_platform_rows($creator_id) as $row) {
        $as_of = trim((string) ($row['figures_as_of'] ?? ''));
        if ($as_of === '') {
            $has_figures = (float) ($row['engagement_rate'] ?? 0) > 0 || (int) ($row['follower_count'] ?? 0) > 0;
            if ($has_figures) {
                $stale[] = $row;
            }
            continue;
        }

        $ts = strtotime($as_of);
        if ($ts && $ts < $cutoff) {
            $stale[] = $row;
        }
    }

    return $stale;
}

/**
 * Whether any platform figures on the creator are stale or undated.
 */
function tav_creator_figures_are_stale(int $creator_id): bool
{
    return !empty(tav_get_stale_creator_platform_rows($creator_id));
}

/**
 * Whether the brief is immutable after delivery (§2.8).
 */
function tav_brief_is_immutable(int $request_id): bool
{
    $status = function_exists('ccc_get_request_status')
        ? ccc_get_request_status($request_id)
        : (string) get_post_meta($request_id, 'status', true);

    return in_array($status, ['delivered', 'closed'], true);
}

/**
 * Whether the user may edit workspace forms (not locked in QA / post-delivery).
 */
function tav_user_can_edit_brief_workspace(int $request_id, ?WP_User $user = null): bool
{
    if (!tav_user_can_access_brief_workspace($request_id, $user)) {
        return false;
    }

    $user = $user ?? wp_get_current_user();
    if (!$user->exists()) {
        return false;
    }

    if (tav_brief_is_immutable($request_id)) {
        return user_can($user, 'administrator');
    }

    $brief_status = function_exists('ccc_get_request_status')
        ? ccc_get_request_status($request_id)
        : (string) get_post_meta($request_id, 'status', true);

    if ($brief_status === 'internal_qa') {
        return false;
    }

    if (user_can($user, 'administrator') || user_can($user, 'edit_storytellers')) {
        return true;
    }

    if (function_exists('tav_user_is_reviewer') && tav_user_is_reviewer($user)) {
        return false;
    }

    return in_array('vs_researcher', (array) $user->roles, true);
}

/**
 * Whether the user may pass/return QA on this brief.
 */
function tav_user_can_review_brief_qa(int $request_id, ?WP_User $user = null): bool
{
    if (!tav_user_can_access_brief_workspace($request_id, $user)) {
        return false;
    }

    $user = $user ?? wp_get_current_user();
    if (!tav_user_can('vs_review_qa', $user)) {
        return false;
    }

    $brief_status = function_exists('ccc_get_request_status')
        ? ccc_get_request_status($request_id)
        : (string) get_post_meta($request_id, 'status', true);

    return $brief_status === 'internal_qa';
}

/**
 * BriefCandidates a reviewer still owes a QA decision on.
 *
 * Only rows explicitly submitted for review count. A row with no QA status has
 * not been submitted yet, so it belongs to the researcher, not the reviewer —
 * counting it here would hold the whole brief in internal_qa and lock the
 * researcher out of clearance work they have not started.
 *
 * @return int[]
 */
function tav_get_pending_qa_candidate_ids(int $request_id): array
{
    $pending = [];
    foreach (tav_get_brief_candidates_for_brief($request_id) as $bc) {
        $stage = function_exists('get_field') ? (string) get_field('stage', $bc->ID) : '';
        if (!in_array($stage, ['in_clearance', 'client_ranked'], true)) {
            continue;
        }
        $clearance = function_exists('get_field') ? get_field('clearance_block', $bc->ID) : [];
        $qa = is_array($clearance) ? (string) ($clearance['qa_status'] ?? '') : '';
        if ($qa === 'pending') {
            $pending[] = (int) $bc->ID;
        }
    }

    return $pending;
}

/**
 * Checked disqualifier IDs from screening block storage.
 *
 * @param array<string, mixed>|null $screening
 *
 * @return string[]
 */
function tav_parse_disqualifier_checked(?array $screening): array
{
    if (!is_array($screening)) {
        return [];
    }

    $raw = $screening['disqualifier_checked'] ?? [];
    if (is_string($raw) && $raw !== '') {
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? array_map('sanitize_key', $decoded) : [];
    }

    return is_array($raw) ? array_map('sanitize_key', $raw) : [];
}

/**
 * Any checked hard-fail disqualifier IDs.
 *
 * @param string[] $checked_ids
 *
 * @return bool
 */
function tav_disqualifier_has_hard_fail(array $checked_ids): bool
{
    $hard = [];
    foreach (tav_get_disqualifier_checklist_items() as $item) {
        if (($item['tier'] ?? '') === 'hard_fail') {
            $hard[] = $item['id'];
        }
    }

    return !empty(array_intersect($checked_ids, $hard));
}

/**
 * Save screening panel + optional stage promotion.
 *
 * @return true|WP_Error
 */
function tav_save_brief_candidate_screening(int $candidate_id, array $post, string $action): bool|WP_Error
{
    if (!function_exists('get_field') || !function_exists('update_field')) {
        return new WP_Error('acf_missing', __('ACF is required to save screening data.', 'the-admin-vault'));
    }

    $brief = get_field('brief', $candidate_id);
    $brief_id = is_object($brief) ? (int) $brief->ID : (int) $brief;
    if ($brief_id > 0 && tav_brief_is_immutable($brief_id)) {
        return new WP_Error('immutable', __('This brief is delivered and cannot be edited.', 'the-admin-vault'));
    }

    $creator_id = (int) get_field('creator', $candidate_id);
    if ($creator_id > 0 && $action === 'mark_screened' && tav_creator_figures_are_stale($creator_id)) {
        return new WP_Error(
            'freshness_gate',
            __('Cannot mark as screened until platform figures are refreshed (figures as of must be within 60 days).', 'the-admin-vault')
        );
    }

    $existing_block = get_field('screening_block', $candidate_id);
    $existing_block = is_array($existing_block) ? $existing_block : [];

    $auth_result = sanitize_key($post['audience_authenticity_result'] ?? '');
    if ($auth_result === '') {
        $auth_result = sanitize_key($existing_block['audience_authenticity_result'] ?? '');
    }
    $auth_date = sanitize_text_field(wp_unslash($post['audience_authenticity_date'] ?? ''));
    if ($auth_date === '') {
        $auth_date = sanitize_text_field($existing_block['audience_authenticity_date'] ?? '');
    }
    $auth_method = sanitize_text_field(wp_unslash($post['audience_authenticity_method'] ?? ''));
    if ($auth_method === '') {
        $auth_method = sanitize_text_field($existing_block['audience_authenticity_method'] ?? '');
    }

    if ($action === 'mark_screened') {
        $fit = trim(sanitize_textarea_field(wp_unslash($post['fit_rationale'] ?? '')));
        if ($fit === '') {
            $fit = trim((string) get_field('fit_rationale', $candidate_id));
        }
        if ($fit === '') {
            return new WP_Error(
                'fit_required',
                __('Fit rationale is required before marking screened.', 'the-admin-vault')
            );
        }

        if ($auth_result === '' || $auth_date === '') {
            return new WP_Error(
                'authenticity_required',
                __('Audience authenticity result and date are required before marking screened.', 'the-admin-vault')
            );
        }

        $freshness_days = defined('TAV_AUTHENTICITY_FRESHNESS_DAYS') ? (int) TAV_AUTHENTICITY_FRESHNESS_DAYS : 90;
        $auth_ts        = strtotime($auth_date);
        if (!$auth_ts || $auth_ts < strtotime('-' . $freshness_days . ' days')) {
            return new WP_Error(
                'authenticity_stale',
                __('Cannot mark as screened until the audience authenticity check is refreshed (must be within 90 days).', 'the-admin-vault')
            );
        }
    }

    $checked = isset($post['disqualifier_checked']) ? array_map('sanitize_key', (array) $post['disqualifier_checked']) : [];

    $screening = [
        'disqualifier_checklist_version' => TAV_DISQUALIFIER_CHECKLIST_VERSION,
        'disqualifier_checked'         => wp_json_encode(array_values($checked)),
        'audience_authenticity_result' => $auth_result,
        'audience_authenticity_method' => $auth_method,
        'audience_authenticity_date'   => $auth_date,
        'screened_by'                  => get_current_user_id(),
        'screened_on'                  => gmdate('Y-m-d H:i:s'),
    ];

    update_field('screening_block', $screening, $candidate_id);

    $fit_rationale = sanitize_textarea_field(wp_unslash($post['fit_rationale'] ?? ''));
    if ($fit_rationale !== '') {
        update_field('fit_rationale', $fit_rationale, $candidate_id);
    }

    $interest = [
        'contact_status'     => sanitize_key($post['contact_status'] ?? ''),
        'rate_quoted'        => sanitize_text_field(wp_unslash($post['rate_quoted'] ?? '')),
        'preferred_channel'  => sanitize_key($post['preferred_channel'] ?? ''),
    ];
    update_field('interest_block', $interest, $candidate_id);

    if ($action === 'save_screening') {
        return true;
    }

    if ($action === 'reject_screen') {
        update_field('stage', 'rejected_at_screen', $candidate_id);

        return true;
    }

    if ($action === 'mark_screened') {
        if (tav_disqualifier_has_hard_fail($checked)) {
            update_field('stage', 'rejected_at_screen', $candidate_id);

            return true;
        }

        update_field('stage', 'screened', $candidate_id);

        return true;
    }

    return true;
}

/**
 * Parse conflicts repeater from POST.
 *
 * @return array<int, array<string, string>>
 */
function tav_parse_clearance_conflicts_from_post(array $post): array
{
    $types = $post['conflict_type'] ?? [];
    $notes = $post['conflict_note'] ?? [];
    $urls  = $post['conflict_url'] ?? [];

    if (!is_array($types)) {
        return [];
    }

    $conflicts = [];
    foreach ($types as $i => $type) {
        $type = sanitize_text_field(wp_unslash((string) $type));
        if ($type === '') {
            continue;
        }

        $conflicts[] = [
            'conflict_type' => $type,
            'note'          => sanitize_textarea_field(wp_unslash((string) ($notes[$i] ?? ''))),
            'evidence_url'  => esc_url_raw(wp_unslash((string) ($urls[$i] ?? ''))),
        ];
    }

    return $conflicts;
}

/**
 * Save clearance panel fields.
 *
 * @return true|WP_Error
 */
function tav_save_brief_candidate_clearance(int $candidate_id, array $post, string $action): bool|WP_Error
{
    if (!function_exists('update_field')) {
        return new WP_Error('acf_missing', __('ACF is required to save clearance data.', 'the-admin-vault'));
    }

    $brief = function_exists('get_field') ? get_field('brief', $candidate_id) : 0;
    $brief_id = is_object($brief) ? (int) $brief->ID : (int) $brief;

    $existing = function_exists('get_field') ? get_field('clearance_block', $candidate_id) : [];
    if (!is_array($existing)) {
        $existing = [];
    }

    $immutable = $brief_id > 0 && tav_brief_is_immutable($brief_id);

    if ($immutable) {
        if (!function_exists('tav_user_can_deliver_brief_clearance') || !tav_user_can_deliver_brief_clearance($brief_id)) {
            return new WP_Error('immutable', __('This brief is delivered and cannot be edited.', 'the-admin-vault'));
        }

        $new_narrative = wp_kses_post(wp_unslash($post['findings_narrative'] ?? ''));
        $old_narrative = (string) ($existing['findings_narrative'] ?? '');
        if ($new_narrative !== $old_narrative) {
            $existing['findings_narrative'] = $new_narrative;
            update_field('clearance_block', $existing, $candidate_id);
            if (function_exists('tav_append_clearance_amendment')) {
                tav_append_clearance_amendment($candidate_id, [
                    'field'     => 'findings_narrative',
                    'old_value' => $old_narrative,
                    'new_value' => $new_narrative,
                ]);
            }
        }

        return true;
    }

    $clearance = array_merge($existing, [
        'findings_narrative'       => wp_kses_post(wp_unslash($post['findings_narrative'] ?? '')),
        'conflicts'                => tav_parse_clearance_conflicts_from_post($post),
        'controversy_scan_terms'   => sanitize_text_field(wp_unslash($post['controversy_scan_terms'] ?? '')),
        'controversy_scan_platforms' => sanitize_text_field(wp_unslash($post['controversy_scan_platforms'] ?? '')),
        'controversy_scan_date'    => sanitize_text_field(wp_unslash($post['controversy_scan_date'] ?? '')),
        'overall_recommendation'   => sanitize_key($post['overall_recommendation'] ?? ''),
        'valid_until'              => sanitize_text_field(wp_unslash($post['valid_until'] ?? '')),
    ]);

    if ($action === 'submit_for_review') {
        $clearance['qa_status'] = 'pending';
        $clearance['qa_notes']  = '';
        $clearance['qa_by']     = 0;
    }

    update_field('clearance_block', $clearance, $candidate_id);

    $creator_id = (int) (function_exists('get_field') ? get_field('creator', $candidate_id) : 0);
    if (function_exists('tav_save_findings_stepp_from_post')) {
        $saved = tav_save_findings_stepp_from_post($candidate_id, $creator_id, $post, true);
        if (is_wp_error($saved)) {
            return $saved;
        }
    }

    if ($action === 'submit_for_review') {
        update_field('stage', 'in_clearance', $candidate_id);
        tav_sync_brief_candidate_clearance_type($candidate_id);

        $brief = function_exists('get_field') ? get_field('brief', $candidate_id) : 0;
        $brief_id = is_object($brief) ? (int) $brief->ID : (int) $brief;

        if ($brief_id > 0 && function_exists('ccc_set_request_status')) {
            ccc_set_request_status($brief_id, 'internal_qa');
        }
    } elseif ($action === 'save_clearance') {
        $stage = function_exists('get_field') ? (string) get_field('stage', $candidate_id) : '';
        if ($stage === 'client_ranked') {
            update_field('stage', 'in_clearance', $candidate_id);
            tav_sync_brief_candidate_clearance_type($candidate_id, true);
        }
    }

    return true;
}

/**
 * Reviewer passes internal QA on a candidate.
 *
 * A pass records the reviewer's decision; the recommendation on the clearance
 * block decides the outcome. Clear means cleared. Flag or reject means the
 * candidate is out and the next candidate down the client's ranking is pulled
 * into clearance automatically (§5 rework path 2) — the client is not consulted.
 *
 * @return true|WP_Error
 */
function tav_reviewer_pass_brief_candidate_qa(int $candidate_id, int $request_id): bool|WP_Error
{
    if (!function_exists('update_field') || !function_exists('get_field')) {
        return new WP_Error('acf_missing', __('ACF is required.', 'the-admin-vault'));
    }

    if (!tav_user_can_review_brief_qa($request_id)) {
        return new WP_Error('forbidden', __('You cannot review QA on this brief.', 'the-admin-vault'));
    }

    $existing = get_field('clearance_block', $candidate_id);
    if (!is_array($existing)) {
        $existing = [];
    }

    $now = gmdate('Y-m-d H:i:s');
    $user_id = get_current_user_id();

    $clearance = array_merge($existing, [
        'qa_status'    => 'passed',
        'qa_by'        => $user_id,
        'reviewed_by'  => $user_id,
        'reviewed_on'  => $now,
        'valid_until'  => !empty($existing['valid_until'])
            ? $existing['valid_until']
            : gmdate('Y-m-d', strtotime('+' . tav_get_clearance_validity_days($request_id) . ' days')),
    ]);

    update_field('clearance_block', $clearance, $candidate_id);

    $recommendation = (string) ($existing['overall_recommendation'] ?? '');
    $is_cleared     = !in_array($recommendation, ['flag', 'reject'], true);

    if ($is_cleared) {
        update_field('stage', 'cleared', $candidate_id);
        update_field('visibility', 'cleared', $candidate_id);
    } else {
        update_field('stage', 'flagged', $candidate_id);
    }

    tav_advance_brief_after_qa_decision($request_id);

    return true;
}

/**
 * Clearance validity window in days — §11.4.
 *
 * 90 days standard, 30 where the client declared low tolerance on any risk
 * dimension, or where the client organisation type is government or political (§11.4).
 */
function tav_get_clearance_validity_days(int $request_id): int
{
    if (function_exists('tav_get_brief_client_organization_type')) {
        $org = tav_get_brief_client_organization_type($request_id);
        if (in_array($org, ['government', 'political'], true)) {
            return 30;
        }
    }

    if (function_exists('ccc_get_brief_risk_tolerance')) {
        return in_array('low', ccc_get_brief_risk_tolerance($request_id), true) ? 30 : 90;
    }

    return 90;
}

/**
 * Move the brief on after a QA decision, refilling clearance from the ranking.
 */
function tav_advance_brief_after_qa_decision(int $request_id): void
{
    if (function_exists('ccc_fill_brief_clearance_queue')) {
        ccc_fill_brief_clearance_queue($request_id);
    }

    if (!empty(tav_get_pending_qa_candidate_ids($request_id)) || !function_exists('ccc_set_request_status')) {
        return;
    }

    if (!function_exists('ccc_get_brief_clearance_progress')) {
        ccc_set_request_status($request_id, 'outreach');

        return;
    }

    $progress   = ccc_get_brief_clearance_progress($request_id);
    $target_met = $progress['cleared'] >= $progress['target'];
    $exhausted  = $progress['in_clearance'] === 0 && $progress['queued'] === 0;

    ccc_set_request_status($request_id, $target_met || $exhausted ? 'outreach' : 'clearance');
}

/**
 * Reviewer returns clearance to researcher with notes.
 *
 * @return true|WP_Error
 */
function tav_reviewer_return_brief_candidate_qa(int $candidate_id, int $request_id, string $notes): bool|WP_Error
{
    if (!function_exists('update_field') || !function_exists('get_field')) {
        return new WP_Error('acf_missing', __('ACF is required.', 'the-admin-vault'));
    }

    if (!tav_user_can_review_brief_qa($request_id)) {
        return new WP_Error('forbidden', __('You cannot review QA on this brief.', 'the-admin-vault'));
    }

    $existing = get_field('clearance_block', $candidate_id);
    if (!is_array($existing)) {
        $existing = [];
    }

    $clearance = array_merge($existing, [
        'qa_status' => 'returned',
        'qa_notes'  => sanitize_textarea_field($notes),
        'qa_by'     => get_current_user_id(),
    ]);

    update_field('clearance_block', $clearance, $candidate_id);
    update_field('stage', 'in_clearance', $candidate_id);

    $returns = (int) get_post_meta($request_id, 'qa_return_count', true);
    update_post_meta($request_id, 'qa_return_count', $returns + 1);
    update_post_meta($request_id, 'qa_last_return_at', gmdate('Y-m-d H:i:s'));

    if (function_exists('ccc_set_request_status')) {
        ccc_set_request_status($request_id, 'clearance');
    }

    return true;
}

/**
 * Handle POST saves from the brief workspace view.
 */
function tav_process_brief_workspace_submission(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }

    $view = isset($_POST['view']) ? sanitize_text_field(wp_unslash($_POST['view'])) : '';
    if ($view !== 'brief-workspace') {
        return;
    }

    if (!isset($_POST['tav_workspace_nonce']) || !wp_verify_nonce($_POST['tav_workspace_nonce'], 'tav_brief_workspace_save')) {
        return;
    }

    $request_id   = (int) ($_POST['request_id'] ?? 0);
    $candidate_id = (int) ($_POST['candidate_id'] ?? 0);
    $panel        = sanitize_key($_POST['workspace_panel'] ?? '');
    $action       = sanitize_key($_POST['workspace_action'] ?? 'save');

    $args = ['request_id' => $request_id];

    // Brief-level handoffs act on the whole brief, so they carry no candidate.
    if ($panel === 'brief') {
        if ($request_id <= 0 || get_post_type($request_id) !== 'request') {
            $args['workspace_error'] = 'invalid';
        } else {
            $result = $action === 'deliver_brief'
                ? tav_deliver_brief_to_client($request_id)
                : ($action === 'release_screened_pool'
                    ? tav_release_screened_pool_to_client($request_id)
                    : ($action === 'refresh_roster_match'
                        ? (function () use ($request_id) {
                            if (!function_exists('ccc_auto_match_brief_roster')) {
                                return new WP_Error('missing', __('Roster matching is unavailable.', 'the-admin-vault'));
                            }
                            ccc_auto_match_brief_roster($request_id, true);

                            return true;
                        })()
                        : new WP_Error('invalid', __('Unknown action.', 'the-admin-vault'))));

            if (is_wp_error($result)) {
                $args['workspace_error'] = $result->get_error_code();
                set_transient('tav_workspace_error_' . get_current_user_id(), $result->get_error_message(), 60);
            } else {
                $args['workspace_saved'] = $action;
            }
        }

        wp_safe_redirect(tav_get_dashboard_view_url('brief-workspace', $args));
        exit;
    }

    if ($request_id <= 0 || $candidate_id <= 0 || get_post_type($candidate_id) !== 'brief_candidate') {
        $args['workspace_error'] = 'invalid';
        wp_safe_redirect(tav_get_dashboard_view_url('brief-workspace', $args));
        exit;
    }

    $brief = function_exists('get_field') ? get_field('brief', $candidate_id) : 0;
    $brief_id = is_object($brief) ? (int) $brief->ID : (int) $brief;
    if ($brief_id !== $request_id) {
        $args['workspace_error'] = 'invalid';
        wp_safe_redirect(tav_get_dashboard_view_url('brief-workspace', $args));
        exit;
    }

    if ($panel === 'qa') {
        if (!tav_user_can_review_brief_qa($request_id)) {
            $args['workspace_error'] = 'forbidden';
            wp_safe_redirect(tav_get_dashboard_view_url('brief-workspace', $args));
            exit;
        }
    } elseif (!tav_user_can_edit_brief_workspace($request_id)) {
        $may_amend = $panel === 'clearance'
            && $action === 'save_clearance'
            && function_exists('tav_user_can_deliver_brief_clearance')
            && tav_user_can_deliver_brief_clearance($request_id)
            && function_exists('tav_brief_is_immutable')
            && tav_brief_is_immutable($request_id);
        if (!$may_amend) {
            $args['workspace_error'] = 'locked';
            wp_safe_redirect(tav_get_dashboard_view_url('brief-workspace', $args));
            exit;
        }
    }

    if ($panel === 'screening') {
        $result = tav_save_brief_candidate_screening($candidate_id, $_POST, $action);
    } elseif ($panel === 'clearance') {
        $result = tav_save_brief_candidate_clearance($candidate_id, $_POST, $action);
    } elseif ($panel === 'qa') {
        if ($action === 'qa_pass') {
            $checked = function_exists('tav_parse_qa_checklist_from_post')
                ? tav_parse_qa_checklist_from_post($_POST)
                : [];
            if (function_exists('tav_save_qa_checklist_to_candidate')) {
                tav_save_qa_checklist_to_candidate($candidate_id, $checked);
            }
            if (function_exists('tav_qa_checklist_is_complete') && !tav_qa_checklist_is_complete($checked)) {
                $result = new WP_Error('qa_checklist', __('Complete the QA checklist before passing.', 'the-admin-vault'));
            } else {
                $result = tav_reviewer_pass_brief_candidate_qa($candidate_id, $request_id);
            }
        } elseif ($action === 'qa_return') {
            $notes = isset($_POST['qa_notes']) ? wp_unslash($_POST['qa_notes']) : '';
            $result = tav_reviewer_return_brief_candidate_qa($candidate_id, $request_id, $notes);
        } else {
            $args['workspace_error'] = 'invalid';
            wp_safe_redirect(tav_get_dashboard_view_url('brief-workspace', $args));
            exit;
        }
    } else {
        $args['workspace_error'] = 'invalid';
        wp_safe_redirect(tav_get_dashboard_view_url('brief-workspace', $args));
        exit;
    }

    if (is_wp_error($result)) {
        $args['workspace_error'] = $result->get_error_code();
        wp_safe_redirect(tav_get_dashboard_view_url('brief-workspace', $args));
        exit;
    }

    $args['workspace_saved'] = $action;
    $args['candidate_id']    = $candidate_id;
    wp_safe_redirect(tav_get_dashboard_view_url('brief-workspace', $args));
    exit;
}
