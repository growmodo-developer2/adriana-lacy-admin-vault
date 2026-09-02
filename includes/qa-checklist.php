<?php
/**
 * Internal QA checklist — Build Spec §10 P1.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

/**
 * @return array<string, string> slug => label
 */
function tav_get_qa_checklist_items(): array
{
    return [
        'findings_evidence'   => __('Findings supported by evidence URLs', 'the-admin-vault'),
        'conflicts_sourced'   => __('Conflicts documented with sources', 'the-admin-vault'),
        'controversy_scan'    => __('Controversy scan record complete', 'the-admin-vault'),
        'risk_tolerance'      => __('Recommendation matches client risk tolerance', 'the-admin-vault'),
        'disqualifier_version'=> __('Disqualifier checklist version recorded', 'the-admin-vault'),
    ];
}

/**
 * @return array<string, bool>
 */
function tav_parse_qa_checklist_from_post(array $post): array
{
    $items   = tav_get_qa_checklist_items();
    $checked = [];
    foreach (array_keys($items) as $slug) {
        $checked[$slug] = !empty($post['qa_check'][$slug]);
    }

    return $checked;
}

/**
 * @param array<string, bool> $checked
 */
function tav_qa_checklist_is_complete(array $checked): bool
{
    foreach (array_keys(tav_get_qa_checklist_items()) as $slug) {
        if (empty($checked[$slug])) {
            return false;
        }
    }

    return true;
}

/**
 * Load saved checklist for a candidate.
 *
 * @return array<string, bool>
 */
function tav_get_saved_qa_checklist(int $candidate_id): array
{
    if (!function_exists('get_field')) {
        return [];
    }
    $block = get_field('clearance_block', $candidate_id);
    if (!is_array($block)) {
        return [];
    }
    $raw = $block['qa_checklist'] ?? '';
    if (is_string($raw) && $raw !== '') {
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    return is_array($raw) ? $raw : [];
}

/**
 * @param array<string, bool> $checked
 */
function tav_save_qa_checklist_to_candidate(int $candidate_id, array $checked): void
{
    if (!function_exists('get_field') || !function_exists('update_field')) {
        return;
    }
    $existing = get_field('clearance_block', $candidate_id);
    if (!is_array($existing)) {
        $existing = [];
    }
    $existing['qa_checklist'] = wp_json_encode($checked);
    update_field('clearance_block', $existing, $candidate_id);
}
