<?php
/**
 * Admin roster CSV export — guarded by vs_export_roster (§4).
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

add_action('init', 'tav_maybe_export_roster_csv', 5);

/**
 * Stream a basic roster CSV when requested from the operator portal.
 */
function tav_maybe_export_roster_csv(): void
{
    if (!isset($_GET['tav_export']) || $_GET['tav_export'] !== 'roster') {
        return;
    }

    if (!is_user_logged_in() || !tav_user_can('vs_export_roster')) {
        wp_die(esc_html__('You do not have permission to export the roster.', 'the-admin-vault'), 403);
    }

    if (!isset($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'tav_export_roster')) {
        wp_die(esc_html__('Invalid export request.', 'the-admin-vault'), 403);
    }

    $posts = get_posts([
        'post_type'      => 'storyteller',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ]);

    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=verified-storytellers-roster-' . gmdate('Y-m-d') . '.csv');

    $out = fopen('php://output', 'w');
    if ($out === false) {
        exit;
    }

    fputcsv($out, ['ID', 'Name', 'Country', 'City', 'Niche', 'Primary Platform', 'Followers', 'Record Status']);

    foreach ($posts as $post) {
        $id      = $post->ID;
        $country = function_exists('get_field') ? (string) get_field('country', $id) : '';
        $city    = function_exists('get_field') ? (string) get_field('city', $id) : '';
        $niches  = wp_get_post_terms($id, 'vs_niche', ['fields' => 'names']);
        $niche   = !empty($niches[0]) ? (string) $niches[0] : '';
        $platform = '';
        $followers = '';
        if (function_exists('tav_get_creator_platform_rows')) {
            $rows = tav_get_creator_platform_rows($id);
            if (!empty($rows[0])) {
                $platform  = (string) ($rows[0]['platform'] ?? '');
                $followers = (string) ($rows[0]['follower_count'] ?? '');
            }
        }
        $status = function_exists('get_field') ? (string) get_field('record_status', $id) : '';

        fputcsv($out, [$id, get_the_title($id), $country, $city, $niche, $platform, $followers, $status]);
    }

    fclose($out);
    exit;
}

/**
 * Export URL for the storytellers view.
 */
function tav_get_roster_export_url(): string
{
    return add_query_arg([
        'tav_export' => 'roster',
        '_wpnonce'   => wp_create_nonce('tav_export_roster'),
    ], tav_get_dashboard_view_url('storytellers'));
}
