<?php
/**
 * Platform handle normalization, deduplication, engagement validation (P0).
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

/**
 * Normalize a social handle for uniqueness checks.
 */
function tav_normalize_platform_handle(string $handle): string
{
    $handle = trim($handle);
    if ($handle === '') {
        return '';
    }

    $handle = preg_replace('#^https?://(www\.)?(instagram\.com|tiktok\.com/@?|twitter\.com|x\.com|facebook\.com|youtube\.com/@?|linkedin\.com/in/)#i', '', $handle) ?? $handle;
    $handle = trim($handle, '/@ ');
    $handle = ltrim($handle, '@');
    $handle = strtolower($handle);

    return $handle;
}

/**
 * Denominator bases an engagement rate can be calculated against (§11.2).
 *
 * @return array<string, string>
 */
function tav_get_denominator_type_choices(): array
{
    return [
        'follower' => __('Follower-based', 'the-admin-vault'),
        'view'     => __('View-based', 'the-admin-vault'),
    ];
}

/**
 * Non-blocking data-quality warnings for platform rows.
 *
 * Blocking rules live in tav_prepare_platform_rows(). These are the soft ones:
 * rates that are high but plausible, and figures that are missing or stale.
 *
 * @param array<int, array<string, mixed>> $rows
 * @return string[]
 */
function tav_get_platform_row_warnings(array $rows): array
{
    $warnings = [];

    foreach ($rows as $row) {
        $platform = (string) ($row['platform_name'] ?? '');
        if ($platform === '') {
            continue;
        }
        $label = ucfirst($platform);

        $rate = isset($row['engagement_rate']) ? (float) $row['engagement_rate'] : 0.0;
        if ($rate > 15) {
            $warnings[] = sprintf(
                __('%1$s: engagement of %2$.2f%% is above the 15%% review threshold.', 'the-admin-vault'),
                $label,
                $rate
            );
        }

        $has_figures = $rate > 0 || (int) ($row['follower_count'] ?? 0) > 0;
        $as_of       = trim((string) ($row['figures_as_of'] ?? ''));

        if ($has_figures && $as_of === '') {
            $warnings[] = sprintf(
                __('%s: follower or engagement figures are recorded without a "figures as of" date.', 'the-admin-vault'),
                $label
            );
            continue;
        }

        if ($as_of !== '') {
            $timestamp = strtotime($as_of);
            if ($timestamp && $timestamp < strtotime('-60 days')) {
                $warnings[] = sprintf(
                    __('%1$s: figures are from %2$s and are more than 60 days old.', 'the-admin-vault'),
                    $label,
                    date_i18n(get_option('date_format'), $timestamp)
                );
            }
        }
    }

    return $warnings;
}

/**
 * Prepare platform repeater rows before save: normalized_handle + validation.
 *
 * @param array<int, array<string, mixed>> $rows
 * @return array<int, array<string, mixed>>|WP_Error
 */
function tav_prepare_platform_rows(array $rows, int $post_id = 0): array|WP_Error
{
    $seen = [];

    foreach ($rows as $index => &$row) {
        $platform = (string) ($row['platform_name'] ?? '');
        $handle   = (string) ($row['handle'] ?? '');
        $normalized = tav_normalize_platform_handle($handle);
        $row['normalized_handle'] = $normalized;

        $rate = isset($row['engagement_rate']) ? (float) $row['engagement_rate'] : 0.0;
        if ($rate > 40) {
            return new WP_Error(
                'engagement_too_high',
                sprintf(__('Engagement rate %.2f%% exceeds the maximum allowed (40%%).', 'the-admin-vault'), $rate)
            );
        }

        if ($platform === '' || $normalized === '') {
            continue;
        }

        $key = strtolower($platform) . ':' . $normalized;
        if (isset($seen[$key])) {
            return new WP_Error(
                'duplicate_handle_row',
                __('The same platform handle appears twice on this creator.', 'the-admin-vault')
            );
        }
        $seen[$key] = true;

        $duplicate_id = tav_find_creator_by_platform_handle($platform, $normalized, $post_id);
        if ($duplicate_id > 0) {
            $title = get_the_title($duplicate_id);
            return new WP_Error(
                'duplicate_handle_global',
                sprintf(
                    __('Handle @%1$s on %2$s already exists on creator: %3$s.', 'the-admin-vault'),
                    $normalized,
                    $platform,
                    $title
                )
            );
        }
    }
    unset($row);

    return $rows;
}

/**
 * Find another storyteller with the same platform + normalized handle.
 */
function tav_find_creator_by_platform_handle(string $platform, string $normalized_handle, int $exclude_post_id = 0): int
{
    if ($normalized_handle === '') {
        return 0;
    }

    $storytellers = get_posts([
        'post_type'      => 'storyteller',
        'post_status'    => 'any',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'post__not_in'   => $exclude_post_id > 0 ? [$exclude_post_id] : [],
    ]);

    foreach ($storytellers as $storyteller_id) {
        $rows = function_exists('get_field') ? get_field('platforms_repeater', $storyteller_id) : [];
        if (!is_array($rows)) {
            continue;
        }
        foreach ($rows as $row) {
            $row_platform = (string) ($row['platform_name'] ?? '');
            $row_normalized = (string) ($row['normalized_handle'] ?? tav_normalize_platform_handle((string) ($row['handle'] ?? '')));
            if (strtolower($row_platform) === strtolower($platform) && $row_normalized === $normalized_handle) {
                return (int) $storyteller_id;
            }
        }
    }

    return 0;
}

/**
 * Follower-weighted average engagement for rows sharing a denominator type.
 *
 * @param array<int, array<string, mixed>> $rows
 */
function tav_calculate_weighted_engagement_rate(array $rows, string $denominator_type = 'follower'): float
{
    $weighted_sum = 0.0;
    $weight_total = 0.0;

    foreach ($rows as $row) {
        $row_denom = (string) ($row['denominator_type'] ?? 'follower');
        if ($row_denom !== $denominator_type) {
            continue;
        }

        $rate = (float) ($row['engagement_rate'] ?? 0);
        if ($rate <= 0) {
            continue;
        }

        $weight = $denominator_type === 'view'
            ? max(1, (int) ($row['sample_size'] ?? 12))
            : max(1, (int) ($row['follower_count'] ?? 0));

        $weighted_sum += $rate * $weight;
        $weight_total += $weight;
    }

    if ($weight_total <= 0) {
        return 0.0;
    }

    return round($weighted_sum / $weight_total, 2);
}

/**
 * The single engagement figure stored on the creator for lists and filters.
 *
 * Follower-based rows win; view-based is only used when a creator has no
 * follower-based rows at all. The two are never mixed into one number.
 *
 * @param array<int, array<string, mixed>> $rows
 */
function tav_get_primary_engagement_rate(array $rows): float
{
    if (empty($rows)) {
        return 0.0;
    }

    $avg = tav_calculate_weighted_engagement_rate($rows, 'follower');
    if ($avg > 0) {
        return $avg;
    }

    return tav_calculate_weighted_engagement_rate($rows, 'view');
}

add_filter('acf/update_value/name=platforms_repeater', 'tav_acf_update_platforms_repeater', 10, 3);

function tav_acf_update_platforms_repeater($value, $post_id, $field)
{
    if (get_post_type($post_id) !== 'storyteller') {
        return $value;
    }

    if (!is_array($value)) {
        return $value;
    }

    $prepared = tav_prepare_platform_rows($value, (int) $post_id);
    if (is_wp_error($prepared)) {
        if (is_admin()) {
            add_filter('redirect_post_location', static function ($location) use ($prepared) {
                return add_query_arg('tav_platform_error', rawurlencode($prepared->get_error_message()), $location);
            });
        }
        return $value;
    }

    return $prepared;
}

add_action('admin_notices', 'tav_platform_error_admin_notice');

function tav_platform_error_admin_notice(): void
{
    if (!isset($_GET['tav_platform_error'])) {
        return;
    }
    $message = sanitize_text_field(wp_unslash($_GET['tav_platform_error']));
    if ($message === '') {
        return;
    }
    echo '<div class="notice notice-error"><p>' . esc_html($message) . '</p></div>';
}

add_action('admin_notices', 'tav_platform_warning_admin_notice');

/**
 * Surface soft data-quality warnings on the native storyteller edit screen.
 */
function tav_platform_warning_admin_notice(): void
{
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->base !== 'post' || $screen->post_type !== 'storyteller') {
        return;
    }

    $post_id = isset($_GET['post']) ? (int) $_GET['post'] : 0;
    if ($post_id <= 0 || !function_exists('get_field')) {
        return;
    }

    $rows = get_field('platforms_repeater', $post_id);
    if (!is_array($rows)) {
        return;
    }

    $warnings = tav_get_platform_row_warnings($rows);
    if (empty($warnings)) {
        return;
    }

    echo '<div class="notice notice-warning"><p><strong>'
        . esc_html__('Check these figures:', 'the-admin-vault')
        . '</strong></p><ul style="list-style:disc;margin-left:20px;">';
    foreach ($warnings as $warning) {
        echo '<li>' . esc_html($warning) . '</li>';
    }
    echo '</ul></div>';
}

/**
 * Creators whose display name is a close match (soft warning, §2.4).
 *
 * @return array<int, array{id: int, title: string}>
 */
function tav_find_creators_by_similar_name(string $name, int $exclude_post_id = 0): array
{
    $name = trim($name);
    if (strlen($name) < 3) {
        return [];
    }

    $posts = get_posts([
        'post_type'      => 'storyteller',
        'post_status'    => ['publish', 'draft'],
        'posts_per_page' => 8,
        's'              => $name,
        'post__not_in'   => $exclude_post_id > 0 ? [$exclude_post_id] : [],
    ]);

    $matches = [];
    $needle  = strtolower($name);
    foreach ($posts as $post) {
        $title = strtolower($post->post_title);
        similar_text($needle, $title, $pct);
        if ($pct >= 55 || str_contains($title, $needle) || str_contains($needle, $title)) {
            $matches[] = [
                'id'    => (int) $post->ID,
                'title' => $post->post_title,
                'url'   => function_exists('tav_get_dashboard_view_url')
                    ? tav_get_dashboard_view_url('edit-teller', ['post_id' => $post->ID])
                    : get_edit_post_link($post->ID, 'raw'),
            ];
        }
    }

    return $matches;
}

/**
 * AJAX: match a platform handle before create (§2.4 search-before-create).
 */
function tav_ajax_lookup_platform_handle(): void
{
    check_ajax_referer('tav_dashboard_nonce', 'nonce');
    if (!current_user_can('edit_storytellers') && !tav_user_can('vs_search_roster')) {
        wp_send_json_error(['message' => 'forbidden'], 403);
    }

    $platform = sanitize_key(wp_unslash($_POST['platform'] ?? ''));
    $handle   = tav_normalize_platform_handle((string) wp_unslash($_POST['handle'] ?? ''));
    $exclude  = (int) ($_POST['exclude'] ?? 0);

    if ($platform === '' || $handle === '') {
        wp_send_json_success(['match' => null]);
    }

    $id = tav_find_creator_by_platform_handle($platform, $handle, $exclude);
    if ($id <= 0) {
        wp_send_json_success(['match' => null]);
    }

    wp_send_json_success([
        'match' => [
            'id'    => $id,
            'title' => get_the_title($id),
            'url'   => function_exists('tav_get_dashboard_view_url')
                ? tav_get_dashboard_view_url('edit-teller', ['post_id' => $id])
                : get_edit_post_link($id, 'raw'),
        ],
    ]);
}
add_action('wp_ajax_tav_lookup_platform_handle', 'tav_ajax_lookup_platform_handle');

/**
 * AJAX: fuzzy display-name warning.
 */
function tav_ajax_lookup_creator_name(): void
{
    check_ajax_referer('tav_dashboard_nonce', 'nonce');
    if (!current_user_can('edit_storytellers') && !tav_user_can('vs_search_roster')) {
        wp_send_json_error(['message' => 'forbidden'], 403);
    }

    $first   = sanitize_text_field(wp_unslash($_POST['first_name'] ?? ''));
    $last    = sanitize_text_field(wp_unslash($_POST['last_name'] ?? ''));
    $exclude = (int) ($_POST['exclude'] ?? 0);
    $name    = trim($first . ' ' . $last);

    wp_send_json_success(['matches' => tav_find_creators_by_similar_name($name, $exclude)]);
}
add_action('wp_ajax_tav_lookup_creator_name', 'tav_ajax_lookup_creator_name');
