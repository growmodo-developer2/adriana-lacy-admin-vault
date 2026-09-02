<?php
/**
 * The Admin Vault — Dashboard Page
 *
 * Renders the custom admin dashboard with real data and dynamically loads views.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

/*--------------------------------------------------------------
 * Register the Dashboard admin page & enqueue assets
 *------------------------------------------------------------*/
add_action('admin_menu', 'tav_register_dashboard_page');

function tav_register_dashboard_page(): void
{
    $hook = add_menu_page(
        __('Storytellers Dashboard', 'the-admin-vault'),
        __('Admin Vault', 'the-admin-vault'),
        'vs_access_operator_portal',
        'tav-dashboard',
        'tav_render_dashboard',
        'dashicons-shield-alt',
        3
    );

    // Ensure Dashboard is the first item in the submenu
    add_submenu_page(
        'tav-dashboard',
        __('Dashboard', 'the-admin-vault'),
        __('Dashboard', 'the-admin-vault'),
        'vs_access_operator_portal',
        'tav-dashboard',
        'tav_render_dashboard'
    );

    add_action("load-{$hook}", 'tav_dashboard_on_load');
}

function tav_dashboard_on_load(): void
{
    if (function_exists('acf_form_head')) {
        acf_form_head();
    }

    if (sanitize_key($_GET['view'] ?? '') === 'account-settings' && function_exists('UM')) {
        add_action('admin_enqueue_scripts', static function (): void {
            wp_enqueue_script('um_account');
            wp_enqueue_style('um_account');
            wp_enqueue_style('um_default_css');
        });
    }

    tav_process_fulfillment_submission();
    tav_process_assignment_actions();
    tav_process_brief_workspace_submission();
    tav_process_create_brief_submission();

    // Enqueue dashboard CSS.
    add_action('admin_enqueue_scripts', function () {
        // Use the file's modification time as the cache-busting version so any
        // edit to the stylesheet is picked up immediately (filemtime() runs at
        // runtime and is not frozen by OPcache like a constant would be).
        $css_path = TAV_PLUGIN_DIR . 'assets/css/tav-dashboard.css';
        $css_ver  = file_exists($css_path) ? (string) filemtime($css_path) : TAV_VERSION;

        wp_enqueue_style(
            'tav-dashboard',
            TAV_PLUGIN_URL . 'assets/css/tav-dashboard.css',
            [],
            $css_ver
        );

        // Inter font from Google Fonts.
        wp_enqueue_style(
            'tav-google-fonts',
            'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap',
            [],
            null
        );

        if (sanitize_key($_GET['view'] ?? '') === 'account-settings' && defined('CCC_PLUGIN_URL') && defined('CCC_VERSION')) {
            wp_enqueue_style(
                'ccc-dashboard-admin-account',
                CCC_PLUGIN_URL . 'assets/css/dashboard.css',
                ['tav-dashboard'],
                CCC_VERSION
            );

            if (sanitize_key($_GET['tab'] ?? 'profile') === 'profile') {
                wp_enqueue_script(
                    'ccc-account-settings',
                    CCC_PLUGIN_URL . 'assets/js/account-settings.js',
                    [],
                    CCC_VERSION,
                    true
                );

                wp_localize_script('ccc-account-settings', 'cccAccountSettings', [
                    'ajaxurl'     => admin_url('admin-ajax.php'),
                    'avatarNonce' => wp_create_nonce('ccc_upload_avatar'),
                    'uploading'   => __('Uploading photo…', 'client-command-center'),
                    'success'     => __('Photo updated.', 'client-command-center'),
                    'error'       => __('Could not update photo. Please try again.', 'client-command-center'),
                ]);
            }
        }

        wp_enqueue_media();

        wp_enqueue_script(
            'chartjs',
            'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js',
            [],
            '4.4.0',
            true
        );

        $js_path = TAV_PLUGIN_DIR . 'assets/js/tav-dashboard.js';
        $js_ver  = file_exists($js_path) ? (string) filemtime($js_path) : TAV_VERSION;

        wp_enqueue_script(
            'tav-dashboard',
            TAV_PLUGIN_URL . 'assets/js/tav-dashboard.js',
            ['jquery', 'chartjs'],
            $js_ver,
            true
        );

        wp_localize_script('tav-dashboard', 'tavData', [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('tav_dashboard_nonce'),
            'chart'   => tav_get_revenue_chart_data('30days'),
        ]);
    });

    add_filter('admin_body_class', function (string $classes): string {
        return $classes . ' tav-page';
    });
}

/**
 * Handle fulfillment form POST (Assign to Project). Works in wp-admin and front-end portal.
 */
function tav_process_fulfillment_submission(): void
{
    $view = isset($_POST['view'])
        ? sanitize_text_field(wp_unslash($_POST['view']))
        : (isset($_GET['view']) ? sanitize_text_field(wp_unslash($_GET['view'])) : '');

    if ($view !== 'fulfill') {
        return;
    }

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }

    if (!isset($_POST['tav_fulfill_nonce']) || !wp_verify_nonce($_POST['tav_fulfill_nonce'], 'tav_fulfill_action')) {
        return;
    }

    if (!tav_user_can('vs_manage_briefs')) {
        return;
    }

    $req_id = isset($_POST['request_id'])
        ? (int) $_POST['request_id']
        : (isset($_GET['request_id']) ? (int) $_GET['request_id'] : 0);

    $selected_storytellers = isset($_POST['storytellers']) ? array_map('intval', (array) $_POST['storytellers']) : [];
    $selected_storytellers = array_values(array_filter(array_unique($selected_storytellers)));

    if ($req_id <= 0) {
        error_log('TAV Fulfillment: POST received with an invalid request ID.');
        return;
    }

    $current_status = get_post_meta($req_id, 'status', true);
    $fulfillable_statuses = ['in_vetting', 'matching', 'paid', 'ready_review'];
    if (!in_array($current_status, $fulfillable_statuses, true)) {
        error_log("TAV Fulfillment: Blocked request #{$req_id} — status is '{$current_status}', not payable.");
        wp_safe_redirect(tav_get_dashboard_view_url('requests', ['error' => 'not_paid']));
        exit;
    }

    $limits = tav_get_fulfillment_selection_limits($req_id);
    $selection_count = count($selected_storytellers);

    if ($selection_count < $limits['min'] || $selection_count > $limits['max']) {
        wp_safe_redirect(tav_get_dashboard_view_url('fulfill', ['request_id' => $req_id, 'error' => 'selection_count']));
        exit;
    }

    update_post_meta($req_id, 'storytellers', $selected_storytellers);

    if (function_exists('tav_sync_brief_candidates_for_brief')) {
        tav_sync_brief_candidates_for_brief($req_id, $selected_storytellers);
    }

    if (!empty($selected_storytellers)) {
        update_post_meta($req_id, 'status', 'ready_review');
        if (function_exists('update_field')) {
            update_field('status', 'ready_review', $req_id);
        }

        wp_update_post([
            'ID'          => $req_id,
            'post_status' => 'publish',
        ]);

        $client_id = get_post_field('post_author', $req_id);
        $client_user = get_userdata($client_id);

        if ($client_user) {
            $to = $client_user->user_email;
            $subject_tmpl = get_option('tav_email_fulfill_subject', 'Your storytellers are ready!');
            $body_tmpl = get_option('tav_email_fulfill_body', "Hi {{client_name}},\n\nWe have found some great storytellers for your project {{project_name}}.\n\nLog in to view them here: {{platform_url}}\n\nBest,\nThe Team");

            $st_list_text = '';
            foreach ($selected_storytellers as $st_id) {
                $st_post = get_post($st_id);
                if ($st_post) {
                    $bio = get_field('bio', $st_id);
                    $st_list_text .= '• ' . $st_post->post_title . ($bio ? ': ' . wp_trim_words($bio, 20) : '') . "\n";
                }
            }

            $review_page = get_page_by_path('review-storytellers');
            $review_url  = $review_page
                ? add_query_arg('request_id', $req_id, get_permalink($review_page))
                : add_query_arg('request_id', $req_id, site_url('/client-dashboard/'));

            $replacements = [
                '{{client_name}}'      => $client_user->display_name,
                '{{project_name}}'     => get_the_title($req_id),
                '{{request_id}}'       => (string) $req_id,
                '{{storyteller_list}}' => $st_list_text,
                '{{platform_url}}'     => $review_url,
            ];

            $subject = str_replace(array_keys($replacements), array_values($replacements), $subject_tmpl);
            $body = str_replace(array_keys($replacements), array_values($replacements), $body_tmpl);

            $sent = wp_mail($to, $subject, $body);
            if (!$sent) {
                error_log("TAV Email Alert: Failed to send fulfillment email to {$to} for request #{$req_id}");
            }
        } else {
            error_log("TAV Email Alert: No client user found for request #{$req_id}");
        }
    }

    $redirect_url = tav_get_dashboard_view_url('requests', ['notified' => '1', 'status' => 'ready_review']);
    wp_safe_redirect($redirect_url);
    exit;
}

/**
 * Handle researcher assignment accept/decline and admin offer POST (P1).
 */
function tav_process_assignment_actions(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }

    $view = isset($_POST['view'])
        ? sanitize_text_field(wp_unslash($_POST['view']))
        : '';

    // Admin: offer brief to researcher from requests view.
    if ($view === 'requests' && isset($_POST['tav_offer_assignment'])) {
        if (!isset($_POST['tav_offer_nonce']) || !wp_verify_nonce($_POST['tav_offer_nonce'], 'tav_offer_assignment')) {
            return;
        }
        if (!tav_user_can('vs_assign_researchers')) {
            return;
        }

        $req_id = (int) ($_POST['request_id'] ?? 0);
        $researcher_id = (int) ($_POST['researcher_id'] ?? 0);
        $backup_id = (int) ($_POST['backup_researcher_id'] ?? 0);
        $result = tav_offer_brief_to_researcher($req_id, $researcher_id, $backup_id);
        $args = ['request_id' => $req_id];
        if (is_wp_error($result)) {
            $args['assignment_error'] = $result->get_error_code();
        } else {
            $args['assignment_offered'] = '1';
        }
        wp_safe_redirect(tav_get_dashboard_view_url('requests', $args));
        exit;
    }

    if (!isset($_POST['tav_assignment_nonce']) || !wp_verify_nonce($_POST['tav_assignment_nonce'], 'tav_assignment_action')) {
        return;
    }

    $action = sanitize_key($_POST['tav_assignment_action'] ?? '');
    $req_id = (int) ($_POST['request_id'] ?? 0);
    $user_id = get_current_user_id();

    if ($req_id <= 0 || $user_id <= 0) {
        return;
    }

    if ($action === 'accept') {
        $result = tav_accept_brief_assignment($req_id, $user_id);
    } elseif ($action === 'decline') {
        $reason = isset($_POST['decline_reason']) ? sanitize_textarea_field(wp_unslash($_POST['decline_reason'])) : '';
        $result = tav_decline_brief_assignment($req_id, $user_id, $reason);
    } else {
        return;
    }

    $redirect_view = $view !== '' ? $view : 'my-assignments';
    $args = [];
    if (is_wp_error($result)) {
        $args['assignment_error'] = $result->get_error_code();
    } else {
        $args['assignment_saved'] = $action;
    }

    if ($action === 'accept') {
        wp_safe_redirect(tav_get_dashboard_view_url('brief-workspace', ['request_id' => $req_id]));
        exit;
    }

    wp_safe_redirect(tav_get_dashboard_view_url($redirect_view, $args));
    exit;
}

/*--------------------------------------------------------------
 * Data helpers
 *------------------------------------------------------------*/

/**
 * Min/max storyteller selection for fulfillment (Flow 3: 5–8).
 *
 * `target_creator_count` is the P0 field the client fills in on the brief; the legacy
 * `storyteller_count` meta is the pre-P0 equivalent and is only read as a fallback.
 * The 5–8 band still bounds the shortlist — the target is what the client asked for.
 */
function tav_get_fulfillment_selection_limits(int $request_id): array
{
    $requested = 0;
    if (function_exists('get_field')) {
        $requested = (int) get_field('target_creator_count', $request_id);
    }

    if ($requested <= 0) {
        $requested = (int) get_post_meta($request_id, 'target_creator_count', true);
    }

    if ($requested <= 0) {
        $requested = (int) get_post_meta($request_id, 'storyteller_count', true);
    }

    if ($requested <= 0 && function_exists('get_field')) {
        $requested = (int) get_field('storyteller_count', $request_id);
    }

    $min = 5;
    $max = 8;
    $target = $requested > 0 ? max($min, min($max, $requested)) : 8;

    return [
        'min'    => $min,
        'max'    => $max,
        'target' => $target,
    ];
}

/**
 * Normalize platform name to a filter slug.
 */
function tav_normalize_platform_slug(string $name): string
{
    $name = strtolower(trim($name));
    $aliases = [
        'x / twitter' => 'twitter',
        'x'           => 'twitter',
        'twitter/x'   => 'twitter',
    ];

    if (isset($aliases[$name])) {
        return $aliases[$name];
    }

    return preg_replace('/[^a-z0-9]/', '', $name);
}

/**
 * Total followers across all platforms for a storyteller.
 */
function tav_get_storyteller_total_followers(int $post_id): int
{
    $cached = (int) get_post_meta($post_id, 'tav_total_followers', true);
    if ($cached > 0) {
        return $cached;
    }

    $total = 0;
    $rows  = function_exists('get_field') ? (get_field('platforms_repeater', $post_id) ?: []) : [];
    foreach ($rows as $row) {
        $total += (int) ($row['follower_count'] ?? 0);
    }

    return $total;
}

/**
 * Whether storyteller total followers match a range filter.
 */
function tav_storyteller_matches_followers(int $post_id, string $range): bool
{
    if ($range === '') {
        return true;
    }

    $total = tav_get_storyteller_total_followers($post_id);
    $ranges = [
        'under_10k' => [0, 9999],
        '10k_50k'   => [10000, 49999],
        '50k_100k'  => [50000, 99999],
        '100k_plus' => [100000, PHP_INT_MAX],
    ];

    if (!isset($ranges[$range])) {
        return true;
    }

    [$min, $max] = $ranges[$range];
    return $total >= $min && $total <= $max;
}

/**
 * Whether storyteller has a given platform.
 */
function tav_storyteller_matches_platform(int $post_id, string $platform): bool
{
    if ($platform === '') {
        return true;
    }

    $stored = get_post_meta($post_id, 'tav_platforms', true);
    if (is_string($stored) && $stored !== '') {
        $slugs = array_filter(array_map('trim', explode(',', $stored)));
        return in_array($platform, $slugs, true);
    }

    $rows = function_exists('get_field') ? (get_field('platforms_repeater', $post_id) ?: []) : [];
    foreach ($rows as $row) {
        $slug = tav_normalize_platform_slug((string) ($row['platform_name'] ?? ''));
        if ($slug === $platform) {
            return true;
        }
    }

    return false;
}

/**
 * Search storytellers for the fulfillment picker.
 */
function tav_search_fulfillment_storytellers(array $filters): array
{
    $search_term       = $filters['s_term'] ?? '';
    $niche_filter      = $filters['s_niche'] ?? '';
    $country_filter    = $filters['s_country'] ?? '';
    $city_filter       = $filters['s_city'] ?? '';
    $language_filter   = $filters['s_language'] ?? '';
    $platform_filter   = $filters['s_platform'] ?? '';
    $followers_filter  = $filters['s_followers'] ?? '';
    $engagement_filter = $filters['s_engagement'] ?? '';

    $args = [
        'post_type'      => 'storyteller',
        'posts_per_page' => 100,
        'post_status'    => 'publish',
        'orderby'        => 'title',
        'order'          => 'ASC',
    ];

    if ($search_term) {
        $args['s'] = $search_term;
    }

    if ($niche_filter) {
        $args['tax_query'] = [[
            'taxonomy' => 'vs_niche',
            'field'    => 'slug',
            'terms'    => $niche_filter,
        ]];
    }

    $meta_queries = [];

    // Geography filters match the structured fields first, falling back to the
    // legacy free-text `location` so records that predate the P0 migration
    // (or that migrated with an ambiguous location) are still findable.
    if ($country_filter) {
        $country_label = tav_get_country_choices()[$country_filter] ?? '';

        $country_clauses = [
            'relation' => 'OR',
            [
                'key'     => 'country',
                'value'   => $country_filter,
                'compare' => '=',
            ],
        ];

        if ($country_label) {
            $country_clauses[] = [
                'key'     => 'location',
                'value'   => $country_label,
                'compare' => 'LIKE',
            ];
        }

        $meta_queries[] = $country_clauses;
    }

    if ($city_filter) {
        $meta_queries[] = [
            'relation' => 'OR',
            [
                'key'     => 'city',
                'value'   => $city_filter,
                'compare' => 'LIKE',
            ],
            [
                'key'     => 'location',
                'value'   => $city_filter,
                'compare' => 'LIKE',
            ],
        ];
    }

    if ($language_filter) {
        // ACF multi-selects are stored serialized, so LIKE is the usable comparison.
        $meta_queries[] = [
            'key'     => 'languages',
            'value'   => '"' . $language_filter . '"',
            'compare' => 'LIKE',
        ];
    }

    if ($platform_filter) {
        $meta_queries[] = [
            'key'     => 'tav_platforms',
            'value'   => $platform_filter,
            'compare' => 'LIKE',
        ];
    }

    if ($followers_filter) {
        $follower_ranges = [
            'under_10k' => [0, 9999],
            '10k_50k'   => [10000, 49999],
            '50k_100k'  => [50000, 99999],
            '100k_plus' => [100000, 999999999],
        ];
        if (isset($follower_ranges[$followers_filter])) {
            $meta_queries[] = [
                'key'     => 'tav_total_followers',
                'value'   => $follower_ranges[$followers_filter],
                'type'    => 'NUMERIC',
                'compare' => 'BETWEEN',
            ];
        }
    }

    if ($engagement_filter) {
        $eng_ranges = [
            'under_2' => [0, 2],
            '2_5'     => [2, 5],
            '5_10'    => [5, 10],
            '10_plus' => [10, 100],
        ];
        if (isset($eng_ranges[$engagement_filter])) {
            $meta_queries[] = [
                'key'     => 'tav_avg_engagement_rate',
                'value'   => $eng_ranges[$engagement_filter],
                'type'    => 'DECIMAL',
                'compare' => 'BETWEEN',
            ];
        }
    }

    if (!empty($meta_queries)) {
        $meta_queries['relation'] = 'AND';
        $args['meta_query'] = $meta_queries;
    }

    $storytellers = get_posts($args);

    if ($platform_filter || $followers_filter) {
        $storytellers = array_values(array_filter($storytellers, static function ($post) use ($platform_filter, $followers_filter): bool {
            if ($platform_filter && !tav_storyteller_matches_platform($post->ID, $platform_filter)) {
                return false;
            }
            if ($followers_filter && !tav_storyteller_matches_followers($post->ID, $followers_filter)) {
                return false;
            }
            return true;
        }));
    }

    return $storytellers;
}

/**
 * Get storyteller counts grouped by campaign status.
 */
function tav_get_status_counts(): array
{
    global $wpdb;

    $results = $wpdb->get_results(
        "SELECT pm.meta_value as status, COUNT(p.ID) as count
         FROM {$wpdb->posts} p
         JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
         WHERE p.post_type = 'storyteller'
           AND p.post_status = 'publish'
           AND pm.meta_key = 'campaign_status'
         GROUP BY pm.meta_value"
    );

    $counts = [
        'prospect' => 0,
        'active' => 0,
        'paused' => 0,
        'completed' => 0,
        'declined' => 0,
    ];

    foreach ($results as $row) {
        if (isset($counts[$row->status])) {
            $counts[$row->status] = (int)$row->count;
        }
    }

    return $counts;
}

/**
 * Get count of verified storytellers (score >= 70).
 */
function tav_get_verified_count(): int
{
    global $wpdb;

    $count = $wpdb->get_var(
        "SELECT COUNT(p.ID)
         FROM {$wpdb->posts} p
         JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
         WHERE p.post_type = 'storyteller'
           AND p.post_status = 'publish'
           AND pm.meta_key = 'authenticity_score'
           AND CAST(pm.meta_value AS UNSIGNED) >= 70"
    );

    return (int)$count;
}

/**
 * Total published storytellers.
 */
function tav_get_total_storytellers(): int
{
    $counts = wp_count_posts('storyteller');
    return (int)($counts->publish ?? 0);
}

/**
 * Decode client_feedback meta (JSON or serialized array).
 *
 * @return array<int|string, string>
 */
function tav_decode_client_feedback(mixed $raw): array
{
    if (empty($raw)) {
        return [];
    }

    if (is_array($raw)) {
        return $raw;
    }

    if (!is_string($raw)) {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        $decoded = maybe_unserialize($raw);
    }

    return is_array($decoded) ? $decoded : [];
}

/**
 * Client satisfaction rate for the admin dashboard.
 *
 * Business rules (Verified Storytellers workflow):
 *
 * 1. Score (displayed as X.X/5.0)
 *    After admin fulfills a request, clients review storytellers on the
 *    review page and mark each one "interested" or "pass" (stored in
 *    `client_feedback` as storyteller_id => feedback).
 *    Satisfaction score = 5 × (interested reviews ÷ total reviews).
 *
 * 2. Finished badge (displayed as "X% Finished")
 *    Project completion rate among paid requests — what share of requests
 *    that moved past payment have reached the `completed` status.
 *
 * @return array{
 *   score_display: string,
 *   finished_display: string,
 *   score: float|null,
 *   finished_pct: int,
 *   interested_count: int,
 *   feedback_count: int,
 *   completed_count: int,
 *   pipeline_count: int
 * }
 */
function tav_get_satisfaction_rate(): array
{
    global $wpdb;

    $interested_count = 0;
    $feedback_count   = 0;

    $feedback_rows = $wpdb->get_results(
        "SELECT pm.meta_value
         FROM {$wpdb->postmeta} pm
         INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
         WHERE pm.meta_key = 'client_feedback'
           AND p.post_type = 'request'
           AND p.post_status = 'publish'",
        ARRAY_A
    );

    foreach ($feedback_rows as $row) {
        $entries = tav_decode_client_feedback($row['meta_value'] ?? '');
        foreach ($entries as $value) {
            if (!in_array($value, ['interested', 'pass'], true)) {
                continue;
            }
            $feedback_count++;
            if ($value === 'interested') {
                $interested_count++;
            }
        }
    }

    $score = null;
    if ($feedback_count > 0) {
        $score = round(5 * ($interested_count / $feedback_count), 1);
    }

    $pipeline_statuses = ['paid', 'in_vetting', 'matching', 'ready_review', 'assigned', 'completed'];
    $placeholders      = implode(',', array_fill(0, count($pipeline_statuses), '%s'));

    $pipeline_count = (int) $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(DISTINCT p.ID)
             FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
             WHERE p.post_type = 'request'
               AND p.post_status = 'publish'
               AND pm.meta_key = 'status'
               AND pm.meta_value IN ($placeholders)",
            ...$pipeline_statuses
        )
    );

    $completed_count = (int) $wpdb->get_var(
        "SELECT COUNT(DISTINCT p.ID)
         FROM {$wpdb->posts} p
         INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
         WHERE p.post_type = 'request'
           AND p.post_status = 'publish'
           AND pm.meta_key = 'status'
           AND pm.meta_value = 'completed'"
    );

    $finished_pct = $pipeline_count > 0
        ? (int) round(($completed_count / $pipeline_count) * 100)
        : 0;

    return [
        'score'             => $score,
        'score_display'     => $score !== null ? number_format($score, 1) . '/5.0' : '—/5.0',
        'finished_pct'      => $finished_pct,
        'finished_display'  => $pipeline_count > 0
            ? sprintf(__('%d%% Finished', 'the-admin-vault'), $finished_pct)
            : __('No data', 'the-admin-vault'),
        'interested_count'  => $interested_count,
        'feedback_count'    => $feedback_count,
        'completed_count'   => $completed_count,
        'pipeline_count'    => $pipeline_count,
    ];
}

/**
 * @deprecated Use tav_get_satisfaction_rate(). Kept for backward compatibility.
 */
function tav_get_match_acceptance_rate(): array
{
    $satisfaction = tav_get_satisfaction_rate();

    return [
        'value'       => $satisfaction['score_display'],
        'numerator'   => $satisfaction['interested_count'],
        'denominator' => $satisfaction['feedback_count'],
    ];
}

/**
 * Total revenue from WooCommerce orders.
 * Returns [month => float, all_time => float].
 */
function tav_get_revenue(): array
{
    $result = ['month' => 0.0, 'all_time' => 0.0];

    if (!class_exists('WooCommerce')) {
        return $result;
    }

    $all_orders = wc_get_orders([
        'status' => ['completed', 'processing'],
        'limit'  => -1,
        'return' => 'ids',
    ]);

    foreach ($all_orders as $oid) {
        $order = wc_get_order($oid);
        if (!$order) continue;
        $result['all_time'] += (float) $order->get_total();
    }

    $month_orders = wc_get_orders([
        'status'     => ['completed', 'processing'],
        'date_after' => gmdate('Y-m-01'),
        'limit'      => -1,
        'return'     => 'ids',
    ]);

    foreach ($month_orders as $oid) {
        $order = wc_get_order($oid);
        if (!$order) continue;
        $result['month'] += (float) $order->get_total();
    }

    return $result;
}

/**
 * Revenue grouped by day/month/hour for the selected period.
 *
 * @return array{labels:string[],received:float[],pending:float[],total:float}
 */
function tav_get_revenue_chart_data(string $period = '30days'): array
{
    $empty = [
        'labels'   => [],
        'received' => [],
        'pending'  => [],
        'total'    => 0.0,
    ];

    if (!class_exists('WooCommerce')) {
        return $empty;
    }

    $received_by_key = [];
    $pending_by_key  = [];
    $since           = null;
    $key_format      = 'Y-m-d';
    $label_format    = 'M j';

    if ($period === '24hours') {
        $since        = strtotime('-24 hours');
        $key_format   = 'Y-m-d H';
        $label_format = 'g A';
    } elseif ($period === '7days') {
        $since = strtotime('-6 days midnight');
    } elseif ($period === '30days') {
        $since = strtotime('-29 days midnight');
    }

    $order_args = [
        'type'   => 'shop_order',
        'limit'  => -1,
        'return' => 'objects',
    ];
    if ($since) {
        $order_args['date_created'] = '>' . $since;
    }

    foreach (wc_get_orders(array_merge($order_args, ['status' => ['completed', 'processing']])) as $order) {
        $created = $order->get_date_created();
        if (!$created) {
            continue;
        }
        $key = $period === 'alltime'
            ? gmdate('Y-m', $created->getTimestamp())
            : gmdate($key_format, $created->getTimestamp());
        $received_by_key[$key] = ($received_by_key[$key] ?? 0.0) + (float) $order->get_total();
    }

    foreach (wc_get_orders(array_merge($order_args, ['status' => ['pending', 'on-hold']])) as $order) {
        $created = $order->get_date_created();
        if (!$created) {
            continue;
        }
        $key = $period === 'alltime'
            ? gmdate('Y-m', $created->getTimestamp())
            : gmdate($key_format, $created->getTimestamp());
        $pending_by_key[$key] = ($pending_by_key[$key] ?? 0.0) + (float) $order->get_total();
    }

    $labels   = [];
    $received = [];
    $pending  = [];

    if ($period === 'alltime') {
        $start = new DateTime('first day of -11 months');
        $end   = new DateTime('first day of next month');
        $step  = new DateInterval('P1M');
        for ($cursor = clone $start; $cursor < $end; $cursor->add($step)) {
            $key       = $cursor->format('Y-m');
            $labels[]  = $cursor->format('M');
            $received[] = round($received_by_key[$key] ?? 0.0, 2);
            $pending[]  = round($pending_by_key[$key] ?? 0.0, 2);
        }
    } elseif ($period === '24hours') {
        for ($i = 23; $i >= 0; $i--) {
            $ts        = strtotime("-{$i} hours");
            $key       = gmdate('Y-m-d H', $ts);
            $labels[]  = gmdate($label_format, $ts);
            $received[] = round($received_by_key[$key] ?? 0.0, 2);
            $pending[]  = round($pending_by_key[$key] ?? 0.0, 2);
        }
    } elseif ($period === '7days') {
        for ($i = 6; $i >= 0; $i--) {
            $ts        = strtotime("-{$i} days");
            $key       = gmdate('Y-m-d', $ts);
            $labels[]  = gmdate($label_format, $ts);
            $received[] = round($received_by_key[$key] ?? 0.0, 2);
            $pending[]  = round($pending_by_key[$key] ?? 0.0, 2);
        }
    } else {
        for ($i = 29; $i >= 0; $i--) {
            $ts        = strtotime("-{$i} days");
            $key       = gmdate('Y-m-d', $ts);
            $labels[]  = gmdate($label_format, $ts);
            $received[] = round($received_by_key[$key] ?? 0.0, 2);
            $pending[]  = round($pending_by_key[$key] ?? 0.0, 2);
        }
    }

    return [
        'labels'   => $labels,
        'received' => $received,
        'pending'  => $pending,
        'total'    => round(array_sum($received), 2),
    ];
}

/**
 * Effective request status (matches table display — includes assigned override).
 */
function tav_get_request_status(int $request_id): string
{
    if (function_exists('ccc_get_request_status')) {
        return ccc_get_request_status($request_id);
    }

    $status = function_exists('get_field') ? get_field('status', $request_id) : '';
    if (!is_string($status) || $status === '') {
        $status = (string) get_post_meta($request_id, 'status', true);
    }

    $client_selected = function_exists('get_field')
        ? get_field('client_selected_storytellers', $request_id)
        : get_post_meta($request_id, 'client_selected_storytellers', true);

    if (!empty($client_selected)) {
        return 'assigned';
    }

    if ($status === '') {
        return 'pending_payment';
    }

    return $status;
}

/**
 * Case-insensitive search across request title, brief fields, and client name/email.
 */
function tav_request_matches_search(int $request_id, string $search): bool
{
    $needle = trim(mb_strtolower($search));
    if ($needle === '') {
        return true;
    }

    if (function_exists('ccc_request_matches_search') && ccc_request_matches_search($request_id, $search)) {
        return true;
    }

    $title = tav_get_request_title($request_id);
    if ($title !== '' && mb_strpos(mb_strtolower($title), $needle) !== false) {
        return true;
    }

    $author_id = (int) get_post_field('post_author', $request_id);
    if ($author_id) {
        foreach ([get_the_author_meta('display_name', $author_id), get_the_author_meta('user_email', $author_id)] as $text) {
            if (is_string($text) && $text !== '' && mb_strpos(mb_strtolower($text), $needle) !== false) {
                return true;
            }
        }
    }

    return false;
}

/**
 * Sort requests with paid status first, then newest.
 *
 * @param array<int, WP_Post> $posts
 * @return array<int, WP_Post>
 */
function tav_sort_requests_by_paid_first(array $posts): array
{
    usort($posts, static function ($a, $b) {
        $a_paid = tav_get_request_status($a->ID) === 'paid' ? 0 : 1;
        $b_paid = tav_get_request_status($b->ID) === 'paid' ? 0 : 1;
        if ($a_paid !== $b_paid) {
            return $a_paid <=> $b_paid;
        }

        return strcmp($b->post_date, $a->post_date);
    });

    return $posts;
}

/**
 * Preserve active request filters in dashboard URLs.
 */
function tav_requests_filter_url(array $overrides = []): string
{
    $base = array_filter([
        'req_search'    => sanitize_text_field($_GET['req_search'] ?? ''),
        'status_filter' => sanitize_text_field($_GET['status_filter'] ?? ''),
        'client_id'     => (int) ($_GET['client_id'] ?? 0),
        'niche'         => sanitize_text_field($_GET['niche'] ?? ''),
        'date_from'     => sanitize_text_field($_GET['date_from'] ?? ''),
        'date_to'       => sanitize_text_field($_GET['date_to'] ?? ''),
    ], static function ($value) {
        return $value !== '' && $value !== 0;
    });

    $args = array_merge($base, $overrides);
    if (isset($args['paged']) && (int) $args['paged'] <= 1) {
        unset($args['paged']);
    }

    $args = array_filter($args, static function ($value) {
        return $value !== '' && $value !== 0;
    });

    return tav_get_dashboard_view_url('requests', $args);
}

/**
 * Case-insensitive search across storyteller name, bio, location, niche, and platform.
 */
function tav_storyteller_matches_search(int $post_id, string $search): bool
{
    $needle = trim(mb_strtolower($search));
    if ($needle === '') {
        return true;
    }

    $haystacks = [
        get_the_title($post_id),
    ];

    if (function_exists('get_field')) {
        $haystacks[] = (string) get_field('bio', $post_id);
        $haystacks[] = (string) get_field('city', $post_id);
        $haystacks[] = tav_format_location_display(
            get_field('country', $post_id),
            get_field('city', $post_id),
            (string) get_field('location', $post_id)
        );
        $haystacks[] = (string) get_field('location', $post_id);

        $language_choices = tav_get_language_choices();
        foreach ((array) (get_field('languages', $post_id) ?: []) as $language_code) {
            $haystacks[] = $language_choices[$language_code] ?? (string) $language_code;
        }
    }

    $niche_terms = wp_get_post_terms($post_id, 'vs_niche', ['fields' => 'names']);
    if (!is_wp_error($niche_terms) && !empty($niche_terms)) {
        $haystacks[] = implode(' ', $niche_terms);
    }

    if (function_exists('get_field')) {
        $platform_rows = get_field('platforms_repeater', $post_id);
        if (is_array($platform_rows)) {
            foreach ($platform_rows as $row) {
                $haystacks[] = (string) ($row['platform_name'] ?? '');
                $haystacks[] = (string) ($row['normalized_handle'] ?? $row['handle'] ?? '');
            }
        }
    }

    foreach (array_filter($haystacks) as $text) {
        if (mb_strpos(mb_strtolower((string) $text), $needle) !== false) {
            return true;
        }
    }

    return false;
}

/**
 * Preserve active storyteller filters in dashboard URLs.
 */
function tav_storytellers_filter_url(array $overrides = []): string
{
    $search = sanitize_text_field($_GET['st_search'] ?? $_GET['s'] ?? '');

    $base = array_filter([
        'st_search'   => $search,
        'st_country'  => sanitize_text_field($_GET['st_country'] ?? ''),
        'st_city'     => sanitize_text_field($_GET['st_city'] ?? ''),
        'st_language' => sanitize_text_field($_GET['st_language'] ?? ''),
        'niche'       => sanitize_text_field($_GET['niche'] ?? ''),
    ], static function ($value) {
        return $value !== '' && $value !== 0;
    });

    $args = array_merge($base, $overrides);
    if (isset($args['paged']) && (int) $args['paged'] <= 1) {
        unset($args['paged']);
    }

    $args = array_filter($args, static function ($value) {
        return $value !== '' && $value !== 0;
    });

    return tav_get_dashboard_view_url('storytellers', $args);
}

/**
 * Human-readable request title for dashboard lists.
 */
function tav_get_request_title(int $request_id, string $fallback = ''): string
{
    $title = trim($fallback !== '' ? $fallback : get_the_title($request_id));
    if ($title !== '' && !in_array($title, ['Auto Draft', '(no title)'], true)) {
        return $title;
    }

    if (function_exists('get_field')) {
        $goal = get_field('campaign_goal', $request_id);
        if (is_string($goal) && $goal !== '') {
            return $goal;
        }
    }

    return sprintf(__('Request #%d', 'the-admin-vault'), $request_id);
}

/**
 * Count of active requests (statuses that represent work in progress).
 */
function tav_get_active_requests_count(): int
{
    global $wpdb;

    $count = $wpdb->get_var(
        "SELECT COUNT(p.ID)
         FROM {$wpdb->posts} p
         JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
         WHERE p.post_type = 'request'
           AND pm.meta_key = 'status'
           AND pm.meta_value IN ('in_vetting', 'matching', 'ready_review', 'paid')"
    );

    return (int) $count;
}

/**
 * Recent storytellers (latest N).
 */
function tav_get_recent_storytellers(int $count = 5): array
{
    return get_posts([
        'post_type' => 'storyteller',
        'post_status' => 'publish',
        'posts_per_page' => $count,
        'orderby' => 'date',
        'order' => 'DESC',
    ]);
}

/**
 * Recent requests (latest N).
 */
function tav_get_recent_requests(int $count = 5): array
{
    return get_posts([
        'post_type' => 'request',
        'post_status' => 'any',
        'posts_per_page' => $count,
        'orderby' => 'date',
        'order' => 'DESC',
    ]);
}

/**
 * Pending fulfillment requests — paid/in_vetting/matching, oldest first.
 */
function tav_get_pending_fulfillment_requests(int $limit = 5): array
{
    $posts = get_posts([
        'post_type'      => 'request',
        'post_status'    => 'publish',
        'posts_per_page' => $limit,
        'orderby'        => 'date',
        'order'          => 'ASC',
        'meta_query'     => [[
            'key'     => 'status',
            'value'   => ['paid', 'in_vetting', 'matching'],
            'compare' => 'IN',
        ]],
    ]);

    $out = [];
    foreach ($posts as $p) {
        $out[] = [
            'id'       => $p->ID,
            'title'    => tav_get_request_title($p->ID, $p->post_title),
            'status'   => get_post_meta($p->ID, 'status', true),
            'due_date' => get_post_meta($p->ID, 'due_date', true),
            'client'   => get_the_author_meta('display_name', (int) $p->post_author) ?: __('Unknown', 'the-admin-vault'),
        ];
    }
    return $out;
}

/**
 * Recent storytellers with a specific campaign status.
 */
function tav_get_recent_by_status(int $count = 5): array
{
    return get_posts([
        'post_type' => 'storyteller',
        'post_status' => 'publish',
        'posts_per_page' => $count,
        'orderby' => 'modified',
        'order' => 'DESC',
        'meta_key' => 'campaign_status',
    ]);
}

/**
 * Format large numbers to human-readable strings (e.g. 125000 → 125K).
 */
function tav_format_metric(int $num): string
{
    if ($num >= 1000000) {
        return round($num / 1000000, 1) . 'M';
    }
    if ($num >= 1000) {
        return round($num / 1000) . 'K';
    }
    return (string)$num;
}

/**
 * Human-readable time-ago string from a Unix timestamp.
 * e.g. "just now", "4 minutes ago", "2 hours ago", "3 days ago".
 */
function tav_time_ago(int $timestamp): string
{
    $diff = time() - $timestamp;

    if ($diff < 60) {
        return __('just now', 'the-admin-vault');
    }
    if ($diff < 3600) {
        $n = (int) round($diff / 60);
        return sprintf(_n('%d minute ago', '%d minutes ago', $n, 'the-admin-vault'), $n);
    }
    if ($diff < 86400) {
        $n = (int) round($diff / 3600);
        return sprintf(_n('%d hour ago', '%d hours ago', $n, 'the-admin-vault'), $n);
    }
    if ($diff < 2592000) { // < 30 days
        $n = (int) round($diff / 86400);
        return sprintf(_n('%d day ago', '%d days ago', $n, 'the-admin-vault'), $n);
    }
    if ($diff < 31536000) { // < 365 days
        $n = (int) round($diff / 2592000);
        return sprintf(_n('%d month ago', '%d months ago', $n, 'the-admin-vault'), $n);
    }
    $n = (int) round($diff / 31536000);
    return sprintf(_n('%d year ago', '%d years ago', $n, 'the-admin-vault'), $n);
}

/**
 * Unified activity feed — chronological merge of up to $limit events across:
 *   1. New requests submitted    (status: pending_payment — uses post_date)
 *   2. Payments received         (status: paid            — uses post_modified)
 *   3. Requests fulfilled        (status: ready_review    — uses post_modified)
 *   4. Client selections made    (status: assigned        — uses post_modified)
 *   5. New storytellers added    (storyteller post_date)
 *   6. New clients registered    (user user_registered)
 *
 * Each event has keys: timestamp (int), type (string), icon (string), label (string).
 */
function tav_get_activity_feed(int $limit = 10): array
{
    $events = [];

    // ── 1–4: Request-based events ─────────────────────────────────────────────
    $requests = get_posts([
        'post_type'      => 'request',
        'post_status'    => 'any',
        'posts_per_page' => $limit * 3, // over-fetch so the merged sort has enough candidates
        'orderby'        => 'modified',
        'order'          => 'DESC',
        'meta_query'     => [
            [
                'key'     => 'status',
                'value'   => ['pending_payment', 'paid', 'ready_review', 'assigned'],
                'compare' => 'IN',
            ],
        ],
    ]);

    foreach ($requests as $post) {
        $status      = get_post_meta($post->ID, 'status', true);
        $author_id   = (int) $post->post_author;
        $client_name = $author_id
            ? (get_the_author_meta('display_name', $author_id) ?: __('Unknown client', 'the-admin-vault'))
            : __('Unknown client', 'the-admin-vault');
        $title = $post->post_title ?: __('(untitled)', 'the-admin-vault');

        switch ($status) {
            case 'pending_payment':
                $events[] = [
                    'timestamp' => strtotime($post->post_date),
                    'type'      => 'new_request',
                    'icon'      => 'dashicons-clipboard',
                    'label'     => sprintf(
                        /* translators: 1: client name, 2: request title */
                        __('%1$s submitted a new request: %2$s', 'the-admin-vault'),
                        $client_name,
                        $title
                    ),
                ];
                break;

            case 'paid':
                $events[] = [
                    'timestamp' => strtotime($post->post_modified),
                    'type'      => 'payment',
                    'icon'      => 'dashicons-money-alt',
                    'label'     => sprintf(
                        /* translators: 1: client name, 2: request title */
                        __('%1$s completed payment for %2$s', 'the-admin-vault'),
                        $client_name,
                        $title
                    ),
                ];
                break;

            case 'ready_review':
                $events[] = [
                    'timestamp' => strtotime($post->post_modified),
                    'type'      => 'fulfilled',
                    'icon'      => 'dashicons-yes-alt',
                    'label'     => sprintf(
                        /* translators: %s: request title */
                        __('Request fulfilled: %s — storytellers sent to client', 'the-admin-vault'),
                        $title
                    ),
                ];
                break;

            case 'assigned':
                $events[] = [
                    'timestamp' => strtotime($post->post_modified),
                    'type'      => 'selections',
                    'icon'      => 'dashicons-heart',
                    'label'     => sprintf(
                        /* translators: 1: client name, 2: request title */
                        __('%1$s selected storytellers for %2$s', 'the-admin-vault'),
                        $client_name,
                        $title
                    ),
                ];
                break;
        }
    }

    // ── 5: New storyteller events ──────────────────────────────────────────────
    $storytellers = get_posts([
        'post_type'      => 'storyteller',
        'post_status'    => 'publish',
        'posts_per_page' => $limit,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ]);

    foreach ($storytellers as $post) {
        $events[] = [
            'timestamp' => strtotime($post->post_date),
            'type'      => 'new_storyteller',
            'icon'      => 'dashicons-id-alt',
            'label'     => sprintf(
                /* translators: %s: storyteller name */
                __('New storyteller added: %s', 'the-admin-vault'),
                $post->post_title ?: __('(untitled)', 'the-admin-vault')
            ),
        ];
    }

    // ── 6: New client registrations ───────────────────────────────────────────
    $client_role_slugs = apply_filters('tav_client_role_slugs', ['um_client', 'client']);
    $new_clients = get_users([
        'role__in' => (array) $client_role_slugs,
        'number'   => $limit,
        'orderby'  => 'registered',
        'order'    => 'DESC',
    ]);

    foreach ($new_clients as $user) {
        $events[] = [
            'timestamp' => strtotime($user->user_registered),
            'type'      => 'new_client',
            'icon'      => 'dashicons-admin-users',
            'label'     => sprintf(
                /* translators: %s: client display name */
                __('New client registered: %s', 'the-admin-vault'),
                $user->display_name ?: $user->user_login
            ),
        ];
    }

    // ── Sort newest-first, return top $limit ───────────────────────────────────
    usort($events, static function (array $a, array $b): int {
        return $b['timestamp'] <=> $a['timestamp'];
    });

    return array_slice($events, 0, $limit);
}

/**
 * Get initials from a name.
 */
function tav_get_initials(string $name): string
{
    $parts = explode(' ', trim($name));
    $initials = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) {
        $initials .= strtoupper(substr(end($parts), 0, 1));
    }
    return $initials;
}



/*--------------------------------------------------------------
 * AJAX: Fetch Storyteller Details for Modal
 *------------------------------------------------------------*/
add_action('wp_ajax_tav_get_storyteller_details', 'tav_ajax_get_storyteller_details');

function tav_ajax_get_storyteller_details(): void
{
    check_ajax_referer('tav_dashboard_nonce', 'nonce');

    $st_id = isset($_GET['st_id']) ? (int)$_GET['st_id'] : 0;
    if (!$st_id || get_post_type($st_id) !== 'storyteller') {
        wp_send_json_error(['message' => __('Invalid Storyteller ID.', 'the-admin-vault')]);
    }

    $st_post = get_post($st_id);

    $bio = get_field('bio', $st_id);
    $location = tav_format_location_display(
        get_field('country', $st_id),
        get_field('city', $st_id),
        (string) get_field('location', $st_id)
    );

    $language_choices = tav_get_language_choices();
    $languages = array_map(
        static fn($code) => $language_choices[$code] ?? $code,
        (array) (get_field('languages', $st_id) ?: [])
    );

    $record_status = (string) (get_field('record_status', $st_id) ?: 'candidate');

    $denominator_labels = tav_get_denominator_type_choices();
    $platforms = [];
    foreach ((array) (get_field('platforms_repeater', $st_id) ?: []) as $row) {
        $as_of = (string) ($row['figures_as_of'] ?? '');
        $platforms[] = [
            'name'        => (string) ($row['platform_name'] ?? ''),
            'handle'      => (string) ($row['handle'] ?? ''),
            'followers'   => (int) ($row['follower_count'] ?? 0),
            'url'         => (string) ($row['profile_url'] ?? ''),
            'engagement'  => (float) ($row['engagement_rate'] ?? 0),
            'denominator' => $denominator_labels[(string) ($row['denominator_type'] ?? 'follower')] ?? '',
            'figures_as_of' => $as_of !== '' && strtotime($as_of)
                ? date_i18n(get_option('date_format'), strtotime($as_of))
                : '',
        ];
    }

    // Sample Work
    $samples = [];
    if (have_rows('sample_work', $st_id)) {
        while (have_rows('sample_work', $st_id)) {
            the_row();
            $samples[] = [
                'title' => get_sub_field('content_title'),
                'platform' => get_sub_field('platform'),
                'views' => get_sub_field('view_count'),
                'url' => get_sub_field('url'),
            ];
        }
    }

    wp_send_json_success([
        'title'         => $st_post->post_title,
        'bio'           => $bio ?: __('No bio provided.', 'the-admin-vault'),
        'location'      => $location ?: __('Unknown', 'the-admin-vault'),
        'languages'     => implode(', ', $languages),
        'record_status' => $record_status,
        'record_status_label' => ucwords(str_replace('_', ' ', $record_status)),
        'engagement'    => (float) get_post_meta($st_id, 'tav_avg_engagement_rate', true),
        'platforms'     => $platforms,
        'samples'       => $samples,
        'thumbnail'     => get_the_post_thumbnail_url($st_id, 'medium'),
    ]);
}

/*--------------------------------------------------------------
 * AJAX: Fetch Client Details for Modal
 *------------------------------------------------------------*/
add_action('wp_ajax_tav_get_client_details', 'tav_ajax_get_client_details');

function tav_ajax_get_client_details(): void
{
    check_ajax_referer('tav_dashboard_nonce', 'nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('Insufficient permissions.', 'the-admin-vault')], 403);
    }

    $client_id = isset($_GET['client_id']) ? (int) $_GET['client_id'] : 0;
    $user      = $client_id ? get_userdata($client_id) : false;

    if (!$user) {
        wp_send_json_error(['message' => __('Invalid client ID.', 'the-admin-vault')]);
    }

    $company = (string) get_user_meta($client_id, 'organization_name', true);
    $status  = (string) get_user_meta($client_id, 'ccc_client_status', true) ?: 'active';
    $notes   = (string) get_user_meta($client_id, 'ccc_client_notes',  true);

    // Tier label map — prefer live CCC pricing if the plugin is active.
    $tier_labels = [
        'quick'      => 'Quick Match',
        'custom'     => 'Custom Search',
        'premium'    => 'Premium Search',
        'retainer'   => 'Monthly Retainer',
        'enterprise' => 'Enterprise',
    ];
    if (function_exists('ccc_get_pricing')) {
        $p = ccc_get_pricing();
        foreach (($p['tiers'] ?? []) as $key => $tier) {
            $tier_labels[$key] = $tier['label'];
        }
    }

    // Request history (up to 20 most recent).
    $requests_raw = get_posts([
        'post_type'      => 'request',
        'post_status'    => 'any',
        'author'         => $client_id,
        'posts_per_page' => 20,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ]);

    $requests = [];
    foreach ($requests_raw as $req) {
        $pkg_key   = (string) get_post_meta($req->ID, 'package_tier', true);
        $pkg_label = $tier_labels[$pkg_key] ?? ucfirst($pkg_key ?: '—');

        $order_id = (int) get_post_meta($req->ID, 'woo_order_id', true);
        $total    = '—';
        if ($order_id && class_exists('WooCommerce')) {
            $order = wc_get_order($order_id);
            if ($order) {
                $total = '$' . number_format((float) $order->get_total(), 2);
            }
        }

        $requests[] = [
            'id'      => $req->ID,
            'title'   => ($req->post_title ?: "Request #{$req->ID}"),
            'package' => $pkg_label,
            'date'    => date_i18n('M j, Y', strtotime($req->post_date)),
            'total'   => $total,
        ];
    }

    wp_send_json_success([
        'id'       => $client_id,
        'name'     => $user->display_name,
        'email'    => $user->user_email,
        'company'  => $company,
        'status'   => $status,
        'notes'    => $notes,
        'requests' => $requests,
    ]);
}

/*--------------------------------------------------------------
 * AJAX: Save Client Status + Notes
 *------------------------------------------------------------*/
add_action('wp_ajax_tav_save_client_details', 'tav_ajax_save_client_details');

function tav_ajax_save_client_details(): void
{
    check_ajax_referer('tav_dashboard_nonce', 'nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('Insufficient permissions.', 'the-admin-vault')], 403);
    }

    $client_id = isset($_POST['client_id']) ? (int) $_POST['client_id'] : 0;
    if (!$client_id || !get_userdata($client_id)) {
        wp_send_json_error(['message' => __('Invalid client ID.', 'the-admin-vault')]);
    }

    $allowed_statuses = ['active', 'suspended', 'vip'];
    $status = (isset($_POST['status']) && in_array($_POST['status'], $allowed_statuses, true))
        ? $_POST['status']
        : 'active';

    $notes = isset($_POST['notes']) ? sanitize_textarea_field(wp_unslash($_POST['notes'])) : '';

    update_user_meta($client_id, 'ccc_client_status', $status);
    update_user_meta($client_id, 'ccc_client_notes',  $notes);

    wp_send_json_success(['message' => __('Changes saved.', 'the-admin-vault')]);
}

/*--------------------------------------------------------------
 * AJAX: Revenue chart data
 *------------------------------------------------------------*/
add_action('wp_ajax_tav_get_chart_data', function (): void {
    check_ajax_referer('tav_dashboard_nonce', 'nonce');
    // Revenue figures are billing data (§4: administrator only).
    if (!tav_user_can('vs_manage_billing')) {
        wp_send_json_error('Unauthorized', 403);
    }
    $allowed = ['7days', '30days', 'alltime', '24hours'];
    $period  = sanitize_text_field($_POST['period'] ?? '30days');
    if (!in_array($period, $allowed, true)) $period = '30days';
    wp_send_json_success(tav_get_revenue_chart_data($period));
});

/*--------------------------------------------------------------
 * Render
 *------------------------------------------------------------*/
function tav_render_dashboard(): void
{
    // Determine the view, then check it against the §4 capability map (see
    // includes/view-access.php) before any view file is included. Hiding a
    // sidebar link is not access control.
    $requested_view = sanitize_key((string) ($_GET['view'] ?? ''));
    $view           = $requested_view !== '' ? $requested_view : 'dashboard';
    $view_denied    = false;

    if (function_exists('tav_resolve_requested_view')) {
        $allowed = tav_resolve_requested_view($requested_view);

        if ($allowed === '') {
            $view_denied = true;
        } else {
            $view = $allowed;
        }
    } elseif ($view === 'dashboard' && function_exists('tav_user_is_researcher')
        && tav_user_is_researcher() && !current_user_can('administrator')) {
        $view = 'my-assignments';
    }

    $current_page_slug = 'tav-dashboard';

    // Sidebar active state logic.
    $is_dashboard = 'dashboard' === $view;
    $is_my_assignments = 'my-assignments' === $view || 'brief-workspace' === $view;
    $is_brief_workspace = 'brief-workspace' === $view;
    $is_storytellers = 'storytellers' === $view;
    $is_clients = 'clients' === $view;
    $is_requests = 'requests' === $view;
    $is_pipeline = 'pipeline' === $view;
    $is_exceptions = 'exceptions' === $view;
    $is_roster_health = 'roster-health' === $view;
    $is_roster_merge = 'roster-merge' === $view;
    $is_researchers = 'researchers' === $view;
    $is_money = 'money' === $view;
    $is_create_brief = 'create-brief' === $view;
    $is_roles = 'roles' === $view;
    $is_add_teller = 'add-teller' === $view;
    $is_edit_teller = 'edit-teller' === $view;
    $is_fulfill = 'fulfill' === $view;
    $is_settings = 'settings' === $view;
    $is_niches = 'niches' === $view;
    $is_pricing = 'pricing' === $view;
    $is_account_settings = 'account-settings' === $view;
    $is_notifications = 'notifications' === $view;
    $pending_requests_count = tav_get_active_requests_count();
    $is_researcher_only = function_exists('tav_user_is_researcher')
        && tav_user_is_researcher()
        && !current_user_can('administrator')
        && !in_array('vs_reviewer', (array) wp_get_current_user()->roles, true);

    // Sidebar links follow the same capability map as the view dispatch, so a
    // role never sees a link it would be denied on.
    $can_billing            = tav_user_can('vs_manage_billing');
    $can_all_briefs         = tav_user_can('vs_view_all_briefs');
    $can_manage_briefs      = tav_user_can('vs_manage_briefs');
    $can_assign_researchers = tav_user_can('vs_assign_researchers');
    $can_search_roster      = tav_user_can('vs_search_roster');
    $can_roster_full        = tav_user_can('vs_view_roster_full');
    $show_operations        = $can_all_briefs || $can_manage_briefs || $can_assign_researchers || $can_roster_full;

    ?>
    <div class="tav-dashboard-wrap<?php echo tav_is_frontend_portal_context() ? ' tav-front-portal' : ''; ?>">
        <main class="tav-main">

            <!-- ═══ SIDEBAR (Single with Collapsed/Expanded States) ═══ -->
            <aside class="tav-sidebar" id="tav-sidebar">
                <div class="tav-sidebar-header">
                    <div class="tav-sidebar-brand">
                        <button type="button"
                                class="tav-sidebar-logo-btn"
                                id="tav-sidebar-logo-toggle"
                                aria-label="<?php esc_attr_e('Toggle sidebar', 'the-admin-vault'); ?>"
                                aria-expanded="true"
                                aria-controls="tav-sidebar"
                                title="<?php esc_attr_e('Toggle menu', 'the-admin-vault'); ?>">
                            <span class="tav-sidebar-logo" aria-hidden="true">
                                <img class="tav-sidebar-logo-img tav-sidebar-logo-img--collapsed"
                                     src="<?php echo esc_url(TAV_PLUGIN_URL . 'assets/images/logo-collapsed.svg'); ?>"
                                     width="70"
                                     height="41"
                                     alt="" />
                                <img class="tav-sidebar-logo-img tav-sidebar-logo-img--expanded"
                                     src="<?php echo esc_url(TAV_PLUGIN_URL . 'assets/images/logo-expanded.svg'); ?>"
                                     width="145"
                                     height="41"
                                     alt="<?php esc_attr_e('Verified Storytellers', 'the-admin-vault'); ?>" />
                            </span>
                        </button>
                    </div>
                </div>

                <div class="tav-sidebar-section-label">
                    <span><?php esc_html_e('GENERAL', 'the-admin-vault'); ?></span>
                </div>

                <ul class="tav-sidebar-nav">
                    <?php if (!$can_billing) : ?>
                    <li>
                        <a href="<?php echo esc_url(tav_get_dashboard_view_url('my-assignments')); ?>"
                           class="<?php echo $is_my_assignments ? 'active' : ''; ?>" title="<?php esc_attr_e('My Assignments', 'the-admin-vault'); ?>">
                            <svg class="tav-nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M9 11l3 3L22 4"></path>
                                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                            </svg>
                            <span class="tav-nav-text"><?php esc_html_e('My Assignments', 'the-admin-vault'); ?></span>
                        </a>
                    </li>
                    <?php else : ?>
                    <li>
                        <a href="<?php echo esc_url(tav_get_dashboard_view_url('dashboard')); ?>"
                           class="<?php echo $is_dashboard ? 'active' : ''; ?>" title="<?php esc_attr_e('Dashboard', 'the-admin-vault'); ?>">
                            <svg class="tav-nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="3" width="7" height="9" rx="1"></rect>
                                <rect x="14" y="3" width="7" height="5" rx="1"></rect>
                                <rect x="14" y="12" width="7" height="9" rx="1"></rect>
                                <rect x="3" y="16" width="7" height="5" rx="1"></rect>
                            </svg>
                            <span class="tav-nav-text"><?php esc_html_e('Dashboard', 'the-admin-vault'); ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo esc_url(tav_get_dashboard_view_url('my-assignments')); ?>"
                           class="<?php echo $is_my_assignments ? 'active' : ''; ?>" title="<?php esc_attr_e('Researcher Assignments', 'the-admin-vault'); ?>">
                            <svg class="tav-nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="8.5" cy="7" r="4"></circle>
                                <polyline points="17 11 19 13 23 9"></polyline>
                            </svg>
                            <span class="tav-nav-text"><?php esc_html_e('Assignments', 'the-admin-vault'); ?></span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if ($show_operations) : ?>
                    <li class="tav-sidebar-section-label tav-sidebar-section-label--inline">
                        <span><?php esc_html_e('OPERATIONS', 'the-admin-vault'); ?></span>
                    </li>
                    <?php endif; ?>
                    <?php if ($can_all_briefs) : ?>
                    <li>
                        <a href="<?php echo esc_url(tav_get_dashboard_view_url('pipeline')); ?>"
                           class="<?php echo $is_pipeline ? 'active' : ''; ?>" title="<?php esc_attr_e('Pipeline Board', 'the-admin-vault'); ?>">
                            <svg class="tav-nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                                <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                                <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                                <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                            </svg>
                            <span class="tav-nav-text"><?php esc_html_e('Pipeline', 'the-admin-vault'); ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo esc_url(tav_get_dashboard_view_url('exceptions')); ?>"
                           class="<?php echo $is_exceptions ? 'active' : ''; ?>" title="<?php esc_attr_e('Exceptions', 'the-admin-vault'); ?>">
                            <svg class="tav-nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                                <line x1="12" y1="9" x2="12" y2="13"></line>
                                <line x1="12" y1="17" x2="12.01" y2="17"></line>
                            </svg>
                            <span class="tav-nav-text"><?php esc_html_e('Exceptions', 'the-admin-vault'); ?></span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if ($can_billing) : ?>
                    <li>
                        <a href="<?php echo esc_url(tav_get_dashboard_view_url('money')); ?>"
                           class="<?php echo $is_money ? 'active' : ''; ?>" title="<?php esc_attr_e('Money', 'the-admin-vault'); ?>">
                            <svg class="tav-nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="12" y1="1" x2="12" y2="23"></line>
                                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                            </svg>
                            <span class="tav-nav-text"><?php esc_html_e('Money', 'the-admin-vault'); ?></span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if ($can_roster_full) : ?>
                    <li>
                        <a href="<?php echo esc_url(tav_get_dashboard_view_url('roster-health')); ?>"
                           class="<?php echo $is_roster_health ? 'active' : ''; ?>" title="<?php esc_attr_e('Roster Health', 'the-admin-vault'); ?>">
                            <svg class="tav-nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
                            </svg>
                            <span class="tav-nav-text"><?php esc_html_e('Roster Health', 'the-admin-vault'); ?></span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if ($can_roster_full) : ?>
                    <li>
                        <a href="<?php echo esc_url(tav_get_dashboard_view_url('roster-merge')); ?>"
                           class="<?php echo $is_roster_merge ? 'active' : ''; ?>" title="<?php esc_attr_e('Merge Creators', 'the-admin-vault'); ?>">
                            <svg class="tav-nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M16 3h5v5"></path>
                                <path d="M8 3H3v5"></path>
                                <path d="M21 3l-7 7"></path>
                                <path d="M3 3l7 7"></path>
                            </svg>
                            <span class="tav-nav-text"><?php esc_html_e('Merge Creators', 'the-admin-vault'); ?></span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if ($can_assign_researchers) : ?>
                    <li>
                        <a href="<?php echo esc_url(tav_get_dashboard_view_url('researchers')); ?>"
                           class="<?php echo $is_researchers ? 'active' : ''; ?>" title="<?php esc_attr_e('Researchers', 'the-admin-vault'); ?>">
                            <svg class="tav-nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                            <span class="tav-nav-text"><?php esc_html_e('Researchers', 'the-admin-vault'); ?></span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if ($can_manage_briefs) : ?>
                    <li>
                        <a href="<?php echo esc_url(tav_get_dashboard_view_url('create-brief')); ?>"
                           class="<?php echo $is_create_brief ? 'active' : ''; ?>" title="<?php esc_attr_e('Create Brief', 'the-admin-vault'); ?>">
                            <svg class="tav-nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="12" y1="5" x2="12" y2="19"></line>
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                            </svg>
                            <span class="tav-nav-text"><?php esc_html_e('Create Brief', 'the-admin-vault'); ?></span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if ($can_all_briefs) : ?>
                    <li>
                        <a href="<?php echo esc_url(tav_get_dashboard_view_url('requests')); ?>"
                           class="<?php echo $is_requests || $is_fulfill ? 'active' : ''; ?>" title="<?php esc_attr_e('Requests', 'the-admin-vault'); ?>">
                            <svg class="tav-nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                            </svg>
                            <span class="tav-nav-text"><?php esc_html_e('Requests', 'the-admin-vault'); ?></span>
                            <?php if ($pending_requests_count > 0): ?>
                                <span class="tav-nav-badge"><?php echo esc_html($pending_requests_count); ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if ($can_search_roster) : ?>
                    <li>
                        <a href="<?php echo esc_url(tav_get_dashboard_view_url('storytellers')); ?>"
                           class="<?php echo $is_storytellers || $is_add_teller || $is_edit_teller ? 'active' : ''; ?>" title="<?php esc_attr_e('Storytellers', 'the-admin-vault'); ?>">
                            <svg class="tav-nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                            <span class="tav-nav-text"><?php esc_html_e('Storytellers', 'the-admin-vault'); ?></span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if ($can_all_briefs) : ?>
                    <li>
                        <a href="<?php echo esc_url(tav_get_dashboard_view_url('clients')); ?>"
                           class="<?php echo $is_clients ? 'active' : ''; ?>" title="<?php esc_attr_e('Clients', 'the-admin-vault'); ?>">
                            <svg class="tav-nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                            </svg>
                            <span class="tav-nav-text"><?php esc_html_e('Clients', 'the-admin-vault'); ?></span>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
                
                <!-- Bottom Section -->
                <div class="tav-sidebar-bottom-section">
                    <ul class="tav-sidebar-nav tav-sidebar-nav-bottom">
                        <?php if ($can_all_briefs) : ?>
                        <li>
                            <a href="<?php echo esc_url(tav_get_dashboard_view_url('notifications')); ?>"
                               class="<?php echo $is_notifications ? 'active' : ''; ?>" title="<?php esc_attr_e('Notifications', 'the-admin-vault'); ?>">
                                <svg class="tav-nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                                </svg>
                                <span class="tav-nav-text"><?php esc_html_e('Notifications', 'the-admin-vault'); ?></span>
                                <?php if ($pending_requests_count > 0): ?>
                                    <span class="tav-nav-badge"><?php echo esc_html($pending_requests_count); ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <?php endif; ?>
                        <li>
                            <a href="<?php echo esc_url(tav_get_dashboard_view_url('roles')); ?>"
                               class="<?php echo $is_roles ? 'active' : ''; ?>" title="<?php esc_attr_e('Roles & Permissions', 'the-admin-vault'); ?>">
                                <svg class="tav-nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                </svg>
                                <span class="tav-nav-text"><?php esc_html_e('Roles', 'the-admin-vault'); ?></span>
                            </a>
                        </li>
                        <?php if ($can_billing) : ?>
                        <li>
                            <a href="<?php echo esc_url(tav_get_dashboard_view_url('settings')); ?>"
                               class="<?php echo $is_settings || $is_niches || $is_pricing ? 'active' : ''; ?>" title="<?php esc_attr_e('Settings', 'the-admin-vault'); ?>">
                                <svg class="tav-nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="3"></circle>
                                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                                </svg>
                                <span class="tav-nav-text"><?php esc_html_e('Settings', 'the-admin-vault'); ?></span>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                    
                    <!-- User Profile Card -->
                    <?php
                    $current_user = wp_get_current_user();
                    $user_name    = $current_user->display_name;
                    $user_email   = $current_user->user_email;
                    $profile_url  = tav_get_dashboard_view_url('account-settings', ['tab' => 'profile']);
                    ?>
                    <a href="<?php echo esc_url($profile_url); ?>"
                       class="tav-sidebar-user-card <?php echo $is_account_settings ? 'is-active' : ''; ?>"
                       title="<?php esc_attr_e('My Profile', 'client-command-center'); ?>">
                        <div class="tav-user-avatar">
                            <?php echo get_avatar(get_current_user_id(), 40); ?>
                        </div>
                        <div class="tav-user-info">
                            <span class="tav-user-name"><?php echo esc_html($user_name); ?></span>
                            <span class="tav-user-email"><?php echo esc_html($user_email); ?></span>
                        </div>
                    </a>
                </div>
            </aside>

            <!-- ═══ CONTENT ═══════════════════════════════════ -->
            <div class="tav-content-column">
            <div class="tav-content">

                <?php
                if ($view_denied) {
                    tav_render_view_denied_notice($requested_view);
                } elseif ($is_my_assignments && $is_brief_workspace) {
                    require_once TAV_PLUGIN_DIR . 'admin/views/brief-workspace.php';
                } elseif ($is_my_assignments) {
                    require_once TAV_PLUGIN_DIR . 'admin/views/my-assignments.php';
                } elseif ($is_dashboard) {
                    require_once TAV_PLUGIN_DIR . 'admin/views/dashboard.php';
                } elseif ($is_storytellers || $is_add_teller || $is_edit_teller) {
                    require_once TAV_PLUGIN_DIR . 'admin/views/storytellers.php';
                } elseif ($is_clients) {
                    require_once TAV_PLUGIN_DIR . 'admin/views/clients.php';
                } elseif ($is_pipeline) {
                    require_once TAV_PLUGIN_DIR . 'admin/views/pipeline.php';
                } elseif ($is_exceptions) {
                    require_once TAV_PLUGIN_DIR . 'admin/views/exceptions.php';
                } elseif ($is_money) {
                    require_once TAV_PLUGIN_DIR . 'admin/views/money.php';
                } elseif ($is_roster_health) {
                    require_once TAV_PLUGIN_DIR . 'admin/views/roster-health.php';
                } elseif ($is_roster_merge) {
                    require_once TAV_PLUGIN_DIR . 'admin/views/roster-merge.php';
                } elseif ($is_researchers) {
                    require_once TAV_PLUGIN_DIR . 'admin/views/researchers.php';
                } elseif ($is_create_brief) {
                    require_once TAV_PLUGIN_DIR . 'admin/views/create-brief.php';
                } elseif ($is_roles) {
                    require_once TAV_PLUGIN_DIR . 'admin/views/roles-matrix.php';
                } elseif ($is_requests) {
                    require_once TAV_PLUGIN_DIR . 'admin/views/requests.php';
                } elseif ($is_fulfill) {
                    require_once TAV_PLUGIN_DIR . 'admin/views/fulfillment.php';
                } elseif ($is_settings) {
                    require_once TAV_PLUGIN_DIR . 'admin/views/settings.php';
                } elseif ($is_niches) {
                    require_once TAV_PLUGIN_DIR . 'admin/views/niches.php';
                } elseif ($is_pricing) {
                    require_once TAV_PLUGIN_DIR . 'admin/views/pricing.php';
                } elseif ($is_account_settings) {
                    require_once TAV_PLUGIN_DIR . 'admin/views/account-settings.php';
                } elseif ($is_notifications) {
                    require_once TAV_PLUGIN_DIR . 'admin/views/notifications.php';
                } else {
                    require_once TAV_PLUGIN_DIR . 'admin/views/dashboard.php';
                }
                ?>

            </div><!-- .tav-content -->
            </div><!-- .tav-content-column -->
        </main>
    </div>
    <?php
}