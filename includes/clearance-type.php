<?php
/**
 * Standard vs refresh clearance classification — Build Spec §5.
 *
 * A refresh is a clearance on a creator we have already cleared and whose
 * clearance has not expired: the researcher is checking what changed rather than
 * starting from nothing. §5 is explicit that this is derived by the system from
 * the clearance history, not a box a researcher ticks — otherwise the scope of
 * the work becomes a matter of opinion.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

add_action('ccc_brief_candidate_stage_changed', 'tav_on_brief_candidate_stage_changed', 10, 2);

/**
 * @return array<string, string>
 */
function tav_get_clearance_type_choices(): array
{
    return [
        'standard' => __('Standard — first clearance for this creator', 'the-admin-vault'),
        'refresh'  => __('Refresh — prior clearance still inside its validity window', 'the-admin-vault'),
    ];
}

/**
 * Re-derive the clearance type when a candidate enters clearance.
 */
function tav_on_brief_candidate_stage_changed(int $candidate_id, string $stage): void
{
    if ($stage === 'in_clearance') {
        tav_sync_brief_candidate_clearance_type($candidate_id, true);
    }
}

/**
 * The most recent still-valid clearance for a creator, from another brief.
 *
 * @return array{candidate_id: int, brief_id: int, valid_until: string}|null
 */
function tav_find_creator_valid_clearance(int $creator_id, int $exclude_candidate_id = 0): ?array
{
    if ($creator_id <= 0) {
        return null;
    }

    $candidates = get_posts([
        'post_type'      => 'brief_candidate',
        'post_status'    => 'any',
        'posts_per_page' => 50,
        'fields'         => 'ids',
        'orderby'        => 'modified',
        'order'          => 'DESC',
        'meta_query'     => [
            'relation' => 'AND',
            ['key' => 'creator', 'value' => $creator_id, 'compare' => '='],
            ['key' => 'stage', 'value' => 'cleared', 'compare' => '='],
        ],
    ]);

    $today = current_time('Y-m-d');

    foreach ($candidates as $candidate_id) {
        $candidate_id = (int) $candidate_id;

        if ($candidate_id === $exclude_candidate_id) {
            continue;
        }

        $valid_until = tav_read_candidate_clearance_value($candidate_id, 'valid_until');
        if ($valid_until === '' || $valid_until < $today) {
            continue;
        }

        return [
            'candidate_id' => $candidate_id,
            'brief_id'     => tav_get_candidate_brief_id($candidate_id),
            'valid_until'  => $valid_until,
        ];
    }

    return null;
}

/**
 * Read a clearance block sub-value, whether ACF or flat meta holds it.
 */
function tav_read_candidate_clearance_value(int $candidate_id, string $field): string
{
    $flat = get_post_meta($candidate_id, 'clearance_block_' . $field, true);
    if (is_string($flat) && $flat !== '') {
        return $flat;
    }

    if (function_exists('get_field')) {
        $block = get_field('clearance_block', $candidate_id);
        if (is_array($block) && isset($block[$field]) && is_string($block[$field])) {
            return $block[$field];
        }
    }

    return '';
}

function tav_get_candidate_brief_id(int $candidate_id): int
{
    $brief = get_post_meta($candidate_id, 'brief', true);
    if ($brief === '' && function_exists('get_field')) {
        $brief = get_field('brief', $candidate_id);
    }

    return is_object($brief) ? (int) $brief->ID : (int) $brief;
}

function tav_get_candidate_creator_id(int $candidate_id): int
{
    $creator = get_post_meta($candidate_id, 'creator', true);
    if ($creator === '' && function_exists('get_field')) {
        $creator = get_field('creator', $candidate_id);
    }

    return is_object($creator) ? (int) $creator->ID : (int) $creator;
}

/**
 * Work out whether this candidate's clearance is standard or a refresh.
 */
function tav_derive_brief_candidate_clearance_type(int $candidate_id): string
{
    $creator_id = tav_get_candidate_creator_id($candidate_id);
    $prior      = tav_find_creator_valid_clearance($creator_id, $candidate_id);

    return $prior === null ? 'standard' : 'refresh';
}

/**
 * Store the derived classification on the candidate.
 */
function tav_sync_brief_candidate_clearance_type(int $candidate_id, bool $force = false): string
{
    $stored = tav_read_candidate_clearance_value($candidate_id, 'clearance_type');

    if (!$force && $stored !== '') {
        return $stored;
    }

    $type = tav_derive_brief_candidate_clearance_type($candidate_id);

    update_post_meta($candidate_id, 'clearance_block_clearance_type', $type);

    if (function_exists('get_field') && function_exists('update_field')) {
        $block = get_field('clearance_block', $candidate_id);
        $block = is_array($block) ? $block : [];
        $block['clearance_type'] = $type;
        update_field('clearance_block', $block, $candidate_id);
    }

    return $type;
}

/**
 * Classification for display, derived on first read if it is not stored yet.
 */
function tav_get_brief_candidate_clearance_type(int $candidate_id): string
{
    $stored = tav_read_candidate_clearance_value($candidate_id, 'clearance_type');

    return $stored !== '' ? $stored : tav_sync_brief_candidate_clearance_type($candidate_id);
}

/**
 * Short label for the workspace badge.
 */
function tav_get_clearance_type_label(string $type): string
{
    return $type === 'refresh'
        ? __('Refresh', 'the-admin-vault')
        : __('Standard', 'the-admin-vault');
}
