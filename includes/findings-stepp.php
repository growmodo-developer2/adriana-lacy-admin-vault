<?php
/**
 * Findings table (§2.6–2.7) and STEPP scoring (§11.1) persistence.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

const TAV_CREATOR_FINDINGS_META       = 'creator_findings';
const TAV_FINDING_IMPLICATIONS_META   = 'finding_implications';
const TAV_CREATOR_STEPP_META          = 'creator_stepp_scores';
const TAV_BC_STEPP_META               = 'brief_candidate_stepp_scores';
const TAV_CLEARANCE_AMENDMENTS_META   = 'clearance_amendments';
const TAV_AUTHENTICITY_FRESHNESS_DAYS = 90;

/**
 * Creator-level findings for a storyteller.
 *
 * @return array<int, array<string, mixed>>
 */
function tav_get_creator_findings(int $creator_id): array
{
    if ($creator_id <= 0) {
        return [];
    }

    $raw = get_post_meta($creator_id, TAV_CREATOR_FINDINGS_META, true);
    if (!is_array($raw)) {
        return [];
    }

    return array_values($raw);
}

/**
 * Brief-specific implications keyed by finding row index.
 *
 * @return array<int, string>
 */
function tav_get_finding_implications(int $candidate_id): array
{
    $raw = get_post_meta($candidate_id, TAV_FINDING_IMPLICATIONS_META, true);

    return is_array($raw) ? array_map('strval', $raw) : [];
}

/**
 * STEPP scores for creator or brief-candidate dimensions.
 *
 * @return array<string, array{score: int, evidence_url: string, note: string}>
 */
function tav_get_stepp_scores(int $post_id, string $scope): array
{
    $key = $scope === 'creator' ? TAV_CREATOR_STEPP_META : TAV_BC_STEPP_META;
    $raw = get_post_meta($post_id, $key, true);

    return is_array($raw) ? $raw : [];
}

/**
 * Parse findings + implications + STEPP from workspace POST.
 *
 * @return true|WP_Error
 */
function tav_save_findings_stepp_from_post(int $candidate_id, int $creator_id, array $post, bool $can_edit): bool|WP_Error
{
    if (!$can_edit || $candidate_id <= 0) {
        return true;
    }

    $types        = $post['finding_type'] ?? [];
    $severities   = $post['finding_severity'] ?? [];
    $descriptions = $post['finding_description'] ?? [];
    $urls         = $post['finding_evidence_url'] ?? [];
    $dates        = $post['finding_date'] ?? [];
    $visible      = $post['finding_client_visible'] ?? [];
    $implications = $post['finding_implication'] ?? [];

    $findings = [];
    if (is_array($types)) {
        foreach ($types as $i => $type) {
            $type = sanitize_key((string) $type);
            $desc = sanitize_text_field(wp_unslash((string) ($descriptions[$i] ?? '')));
            if ($type === '' && $desc === '') {
                continue;
            }
            $url = esc_url_raw(wp_unslash((string) ($urls[$i] ?? '')));
            if ($url === '') {
                return new WP_Error(
                    'finding_evidence',
                    __('Every finding needs an evidence URL — a clearance record without a source is not defensible.', 'the-admin-vault')
                );
            }

            $ids = $post['finding_id'] ?? [];
            $id  = sanitize_text_field((string) ($ids[$i] ?? ''));
            if ($id === '') {
                $id = wp_generate_uuid4();
            }

            $findings[] = [
                'id'             => $id,
                'type'           => $type,
                'severity'       => sanitize_key((string) ($severities[$i] ?? '')),
                'description'    => $desc,
                'evidence_url'   => $url,
                'date_observed'  => sanitize_text_field(wp_unslash((string) ($dates[$i] ?? ''))),
                'client_visible' => isset($visible[$i]),
            ];
        }
    }

    if ($creator_id > 0) {
        update_post_meta($creator_id, TAV_CREATOR_FINDINGS_META, $findings);
    }

    $impl_map = [];
    if (is_array($implications)) {
        foreach ($findings as $i => $finding) {
            $key = (string) ($finding['id'] ?? (string) $i);
            $impl_map[$key] = sanitize_textarea_field(wp_unslash((string) ($implications[$i] ?? '')));
        }
    }
    update_post_meta($candidate_id, TAV_FINDING_IMPLICATIONS_META, $impl_map);

    $defs = function_exists('tav_get_stepp_dimension_defs') ? tav_get_stepp_dimension_defs() : [];
    $creator_scores = [];
    $bc_scores      = [];

    foreach ($defs as $key => $dim) {
        $score = (int) ($post['stepp_score'][$key] ?? 0);
        $url   = esc_url_raw(wp_unslash((string) ($post['stepp_evidence'][$key] ?? '')));
        $note  = sanitize_textarea_field(wp_unslash((string) ($post['stepp_note'][$key] ?? '')));
        $entry = [
            'score'        => max(0, min(5, $score)),
            'evidence_url' => $url,
            'note'         => $note,
        ];
        if (($dim['lives_on'] ?? '') === 'Creator' || in_array($key, ['standards', 'engagement', 'platform_native'], true)) {
            $creator_scores[$key] = $entry;
        } else {
            $bc_scores[$key] = $entry;
        }
    }

    if ($creator_id > 0 && !empty($creator_scores)) {
        $existing = tav_get_stepp_scores($creator_id, 'creator');
        update_post_meta($creator_id, TAV_CREATOR_STEPP_META, array_merge($existing, $creator_scores));
    }
    if (!empty($bc_scores)) {
        $existing = tav_get_stepp_scores($candidate_id, 'brief_candidate');
        update_post_meta($candidate_id, TAV_BC_STEPP_META, array_merge($existing, $bc_scores));
    }

    return true;
}

/**
 * Append a clearance amendment on a delivered brief (§2.8).
 *
 * @param array<string, mixed> $change
 */
function tav_append_clearance_amendment(int $candidate_id, array $change): void
{
    $log   = get_post_meta($candidate_id, TAV_CLEARANCE_AMENDMENTS_META, true);
    $log   = is_array($log) ? $log : [];
    $log[] = array_merge([
        'amended_at' => gmdate('Y-m-d H:i:s'),
        'amended_by' => get_current_user_id(),
    ], $change);
    update_post_meta($candidate_id, TAV_CLEARANCE_AMENDMENTS_META, $log);
}

/**
 * Whether audience authenticity check is stale (>90 days).
 */
function tav_audience_authenticity_is_stale(int $candidate_id): bool
{
    if (!function_exists('get_field')) {
        return false;
    }
    $block = get_field('screening_block', $candidate_id);
    if (!is_array($block)) {
        return false;
    }
    $date = trim((string) ($block['audience_authenticity_date'] ?? ''));
    if ($date === '') {
        return true;
    }
    $ts = strtotime($date);
    if (!$ts) {
        return false;
    }

    return $ts < strtotime('-' . TAV_AUTHENTICITY_FRESHNESS_DAYS . ' days');
}

/**
 * Link delivered client on creator engaged_with (§11.7).
 */
function tav_sync_engaged_with_on_delivery(int $request_id): void
{
    if (!function_exists('get_field') || !function_exists('update_field')) {
        return;
    }

    $client_id = (int) get_post_field('post_author', $request_id);
    if ($client_id <= 0) {
        return;
    }

    foreach (tav_get_brief_candidate_ids_at_stage($request_id, 'cleared') as $bc_id) {
        $creator_id = (int) get_field('creator', $bc_id);
        if ($creator_id <= 0) {
            continue;
        }

        $existing = get_field('engaged_with', $creator_id);
        $ids      = [];
        if (is_array($existing)) {
            foreach ($existing as $item) {
                $ids[] = is_object($item) ? (int) $item->ID : (int) $item;
            }
        }
        if (!in_array($client_id, $ids, true)) {
            $ids[] = $client_id;
            update_field('engaged_with', $ids, $creator_id);
        }
    }
}

/**
 * Organization type choices for client accounts (§11.4).
 *
 * @return array<string, string>
 */
function tav_get_organization_type_choices(): array
{
    return [
        'standard'   => __('Standard', 'the-admin-vault'),
        'government' => __('Government', 'the-admin-vault'),
        'political'  => __('Political', 'the-admin-vault'),
    ];
}

/**
 * Client organization type for §11.4 validity shortening.
 */
function tav_get_brief_client_organization_type(int $request_id): string
{
    $client_id = (int) get_post_field('post_author', $request_id);
    if ($client_id <= 0) {
        return 'standard';
    }

    $type = (string) get_user_meta($client_id, 'vs_organization_type', true);

    return in_array($type, ['government', 'political', 'standard'], true) ? $type : 'standard';
}

/**
 * Client-visible findings for a creator, with brief-specific implications.
 *
 * @return array<int, array<string, mixed>>
 */
function tav_get_client_visible_findings(int $creator_id, int $candidate_id): array
{
    $findings     = tav_get_creator_findings($creator_id);
    $implications = tav_get_finding_implications($candidate_id);
    $out          = [];

    foreach ($findings as $i => $finding) {
        if (empty($finding['client_visible'])) {
            continue;
        }
        $id = (string) ($finding['id'] ?? (string) $i);
        $finding['implication'] = (string) ($implications[$id] ?? $implications[$i] ?? '');
        $out[] = $finding;
    }

    return $out;
}

/**
 * Display names of clients already recorded on this creator.
 *
 * @return string[]
 */
function tav_get_creator_engaged_client_labels(int $creator_id): array
{
    if ($creator_id <= 0 || !function_exists('get_field')) {
        return [];
    }

    $raw = get_field('engaged_with', $creator_id);
    if (!is_array($raw)) {
        return [];
    }

    $labels = [];
    foreach ($raw as $item) {
        $id = is_object($item) ? (int) $item->ID : (int) $item;
        if ($id <= 0) {
            continue;
        }
        $user = get_userdata($id);
        if ($user instanceof WP_User) {
            $labels[] = $user->display_name !== '' ? $user->display_name : $user->user_email;
        }
    }

    return array_values(array_unique($labels));
}

/**
 * Amendments on a delivered clearance, oldest first.
 *
 * @return array<int, array<string, mixed>>
 */
function tav_get_clearance_amendments(int $candidate_id): array
{
    $log = get_post_meta($candidate_id, TAV_CLEARANCE_AMENDMENTS_META, true);

    return is_array($log) ? $log : [];
}
