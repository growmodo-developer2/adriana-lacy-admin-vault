<?php
/**
 * Front-end Admin Portal — operator dashboard at /admin-dashboard/
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

function tav_get_admin_portal_url(): string
{
    $page = get_page_by_path('admin-dashboard');
    if ($page) {
        return get_permalink($page);
    }

    return home_url('/admin-dashboard/');
}

/**
 * Query vars preserved on the front-end admin portal.
 */
function tav_portal_query_vars(): array
{
    return [
        'view',
        'tab',
        'req_search',
        'st_search',
        'status_filter',
        'client_id',
        'niche',
        'date_from',
        'date_to',
        'request_id',
        'paged',
        's',
        'notified',
        'error',
        'saved',
        'tav_form_error',
        // Storyteller list geography filters (P0 — replaced free-text `loc`)
        'st_country',
        'st_city',
        'st_language',
        // Fulfillment search filters
        's_term',
        's_niche',
        's_country',
        's_city',
        's_language',
        's_platform',
        's_followers',
        's_engagement',
    ];
}

add_filter('query_vars', static function (array $vars): array {
    return array_merge($vars, tav_portal_query_vars());
});

/**
 * Whether a URL targets the front-end admin portal page.
 */
function tav_is_admin_portal_url(?string $url = null): bool
{
    if ($url === null || $url === '') {
        $path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    } else {
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
    }

    $home_path = trim((string) parse_url(home_url(), PHP_URL_PATH), '/');
    if ($home_path !== '' && str_starts_with($path, $home_path . '/')) {
        $path = substr($path, strlen($home_path) + 1);
    }

    return $path === 'admin-dashboard';
}

/**
 * Keep filter/search query args on /admin-dashboard/ (avoid canonical strip + page= conflicts).
 */
add_filter('redirect_canonical', static function ($redirect_url, $requested_url) {
    if (tav_is_admin_portal_url($requested_url)) {
        return false;
    }

    return $redirect_url;
}, 10, 2);

/**
 * Hidden fields for dashboard GET forms (wp-admin vs front-end portal).
 */
function tav_render_dashboard_form_hiddens(string $view): void
{
    if (tav_is_frontend_portal_context()) {
        printf('<input type="hidden" name="view" value="%s">', esc_attr($view));

        return;
    }

    echo '<input type="hidden" name="page" value="tav-dashboard">';
    printf('<input type="hidden" name="view" value="%s">', esc_attr($view));
}

/**
 * Whether the dashboard is rendering on the front-end portal.
 */
function tav_is_frontend_portal_context(): bool
{
    return !empty($GLOBALS['tav_frontend_portal']);
}

/**
 * Base URL for admin dashboard navigation (portal or wp-admin).
 */
function tav_get_dashboard_base_url(): string
{
    if (tav_is_frontend_portal_context() || tav_is_admin_portal_page()) {
        return tav_get_admin_portal_url();
    }

    return admin_url('admin.php');
}

/**
 * Link to a dashboard view.
 */
function tav_get_dashboard_view_url(string $view = 'dashboard', array $extra_args = []): string
{
    $args = array_merge(['view' => $view], $extra_args);

    if (tav_is_frontend_portal_context() || tav_is_admin_portal_page()) {
        return add_query_arg($args, tav_get_admin_portal_url());
    }

    $args['page'] = 'tav-dashboard';

    return add_query_arg($args, admin_url('admin.php'));
}

/**
 * Prepare Ultimate Member account tab rendering on the operator dashboard.
 */
function tav_prepare_um_account_tab(string $um_tab): array
{
    $args = ['tab' => $um_tab];

    if (!function_exists('UM') || !is_object(UM()->account())) {
        return $args;
    }

    $user_id = get_current_user_id();
    if ($user_id && function_exists('um_fetch_user')) {
        um_fetch_user($user_id);
    }

    $um_fields = UM()->fields();
    if ($um_fields) {
        $um_fields->set_mode    = 'account';
        $um_fields->editing     = true;
        $um_fields->global_args = ['mode' => 'account'];
    }

    try {
        UM()->account()->init_tabs($args);
    } catch (\Throwable $e) {
        // Tabs stay empty; native fallback form will render.
    }

    UM()->account()->current_tab = $um_tab;

    return $args;
}

/**
 * Get initialized UM account tabs (safe array).
 */
function tav_get_um_account_tabs(): array
{
    if (!function_exists('UM') || !is_object(UM()->account())) {
        return [];
    }

    $tabs = UM()->account()->tabs;

    return is_array($tabs) ? $tabs : [];
}

function tav_is_admin_portal_page(): bool
{
    if (is_singular('page')) {
        $post = get_queried_object();
        if ($post instanceof WP_Post && $post->post_name === 'admin-dashboard') {
            return true;
        }
    }

    $path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $home_path = trim((string) parse_url(home_url(), PHP_URL_PATH), '/');
    if ($home_path !== '' && str_starts_with($path, $home_path . '/')) {
        $path = substr($path, strlen($home_path) + 1);
    } elseif ($home_path !== '' && $path === $home_path) {
        $path = '';
    }

    return $path === 'admin-dashboard';
}

function tav_enqueue_admin_portal_assets(): void
{
    wp_enqueue_style('dashicons');

    $css_path = TAV_PLUGIN_DIR . 'assets/css/tav-dashboard.css';
    $css_ver  = file_exists($css_path) ? (string) filemtime($css_path) : TAV_VERSION;

    wp_enqueue_style(
        'tav-dashboard',
        TAV_PLUGIN_URL . 'assets/css/tav-dashboard.css',
        ['dashicons'],
        $css_ver
    );

    wp_enqueue_style(
        'tav-admin-portal',
        TAV_PLUGIN_URL . 'assets/css/tav-admin-portal.css',
        ['tav-dashboard'],
        TAV_VERSION
    );

    $modern_path = TAV_PLUGIN_DIR . 'assets/css/tav-modern.css';
    wp_enqueue_style(
        'tav-modern',
        TAV_PLUGIN_URL . 'assets/css/tav-modern.css',
        ['tav-dashboard', 'tav-admin-portal'],
        file_exists($modern_path) ? (string) filemtime($modern_path) : TAV_VERSION
    );

    wp_enqueue_style(
        'tav-google-fonts-portal',
        'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap',
        [],
        null
    );

    wp_enqueue_script(
        'chartjs',
        'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js',
        [],
        '4.4.0',
        true
    );

    wp_enqueue_script(
        'tav-dashboard',
        TAV_PLUGIN_URL . 'assets/js/tav-dashboard.js',
        ['jquery', 'chartjs'],
        TAV_VERSION,
        true
    );

    wp_localize_script('tav-dashboard', 'tavData', [
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('tav_dashboard_nonce'),
        'chart'   => tav_get_revenue_chart_data('30days'),
    ]);

    wp_add_inline_script(
        'tav-dashboard',
        'var ajaxurl = ' . wp_json_encode(admin_url('admin-ajax.php')) . ';',
        'before'
    );

    $view = sanitize_key($_GET['view'] ?? 'dashboard');
    if (in_array($view, ['add-teller', 'edit-teller'], true) && function_exists('tav_enqueue_storyteller_form_assets')) {
        tav_enqueue_storyteller_form_assets();
    }
    if ($view === 'brief-workspace') {
        wp_enqueue_script(
            'tav-workspace-findings',
            TAV_PLUGIN_URL . 'assets/js/workspace-findings.js',
            [],
            TAV_VERSION,
            true
        );
    }
    if ($view === 'account-settings') {
        if (function_exists('UM')) {
            wp_enqueue_script('um_account');
            wp_enqueue_style('um_account');
            wp_enqueue_style('um_default_css');
        }

        if (defined('CCC_PLUGIN_URL') && defined('CCC_VERSION')) {
            wp_enqueue_style(
                'ccc-dashboard-admin-account',
                CCC_PLUGIN_URL . 'assets/css/dashboard.css',
                ['tav-dashboard'],
                CCC_VERSION
            );

            $ccc_modern = CCC_PLUGIN_DIR . 'assets/css/ccc-modern.css';
            wp_enqueue_style(
                'ccc-modern',
                CCC_PLUGIN_URL . 'assets/css/ccc-modern.css',
                ['ccc-dashboard-admin-account'],
                file_exists($ccc_modern) ? (string) filemtime($ccc_modern) : CCC_VERSION
            );
        }

        if (defined('CCC_PLUGIN_URL') && defined('CCC_VERSION')
            && sanitize_key($_GET['tab'] ?? 'profile') === 'profile') {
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
}

function tav_admin_dashboard_shortcode(): string
{
    if (!is_user_logged_in()) {
        $login = wp_login_url(tav_get_admin_portal_url());

        return '<div class="tav-admin-portal-message"><p>' .
            esc_html__('Please log in to access the admin dashboard.', 'the-admin-vault') .
            '</p><p><a class="tav-btn-sm tav-btn-primary" href="' . esc_url($login) . '">' .
            esc_html__('Log in', 'the-admin-vault') . '</a></p></div>';
    }

    if (!tav_is_operator()) {
        return '<div class="tav-admin-portal-message"><p>' .
            esc_html__('You do not have permission to view this dashboard.', 'the-admin-vault') .
            '</p></div>';
    }

    tav_enqueue_admin_portal_assets();

    $GLOBALS['tav_frontend_portal'] = true;

    ob_start();
    if (function_exists('tav_render_dashboard')) {
        tav_render_dashboard();
    }
    unset($GLOBALS['tav_frontend_portal']);

    return ob_get_clean();
}
add_shortcode('tav_admin_dashboard', 'tav_admin_dashboard_shortcode');

function tav_ensure_admin_dashboard_page_content(): void
{
    $page = get_page_by_path('admin-dashboard');
    if (!$page instanceof WP_Post) {
        return;
    }

    $content      = (string) $page->post_content;
    $needs_update = !has_shortcode($content, 'tav_admin_dashboard');

    if ($needs_update) {
        $content = '[tav_admin_dashboard]';
    }

    if (get_post_meta($page->ID, '_elementor_edit_mode', true)) {
        delete_post_meta($page->ID, '_elementor_edit_mode');
        delete_post_meta($page->ID, '_elementor_data');
        delete_post_meta($page->ID, '_elementor_template_type');
        delete_post_meta($page->ID, '_elementor_page_settings');
        $needs_update = true;
    }

    if ($needs_update) {
        wp_update_post([
            'ID'           => $page->ID,
            'post_content' => $content,
        ]);
        clean_post_cache($page->ID);
    }
}

function tav_admin_portal_the_content(string $content): string
{
    if (!tav_is_admin_portal_page()) {
        return $content;
    }

    if (has_shortcode($content, 'tav_admin_dashboard')) {
        return do_shortcode($content);
    }

    return tav_admin_dashboard_shortcode();
}
add_filter('the_content', 'tav_admin_portal_the_content', 1);

function tav_admin_portal_hide_page_title(bool $show): bool
{
    if (tav_is_admin_portal_page()) {
        return false;
    }

    return $show;
}
add_filter('hello_elementor_page_title', 'tav_admin_portal_hide_page_title');

/**
 * Process dashboard POST actions on the front-end portal (brief workspace, assignments, etc.).
 */
function tav_admin_portal_handle_post_actions(): void
{
    if (!tav_is_admin_portal_page()) {
        return;
    }

    if (!is_user_logged_in() || !tav_is_operator()) {
        return;
    }

    if (function_exists('tav_process_assignment_actions')) {
        tav_process_assignment_actions();
    }
    if (function_exists('tav_process_brief_workspace_submission')) {
        tav_process_brief_workspace_submission();
    }
    if (function_exists('tav_process_create_brief_submission')) {
        tav_process_create_brief_submission();
    }
    if (function_exists('tav_handle_storyteller_form_submission')) {
        tav_handle_storyteller_form_submission();
    }
}
add_action('template_redirect', 'tav_admin_portal_handle_post_actions', 0);

/**
 * The admin dashboard is a full-screen operator console, so drop the
 * WordPress admin bar and the top-margin offset it injects (the
 * html { margin-top } rules) to keep the layout flush to the top.
 */
function tav_disable_admin_bar_on_portal(): void
{
    if (is_admin() || !tav_is_admin_portal_page()) {
        return;
    }

    add_filter('show_admin_bar', '__return_false');
    remove_action('wp_head', '_admin_bar_bump_cb');
    remove_action('wp_footer', '_admin_bar_bump_cb');
}
add_action('wp', 'tav_disable_admin_bar_on_portal');

function tav_admin_portal_access_guard(): void
{
    if (!tav_is_admin_portal_page()) {
        return;
    }

    if (!is_user_logged_in()) {
        if (function_exists('ccc_redirect_to_login')) {
            ccc_redirect_to_login('session');
        }
        auth_redirect();
    }

    if (!tav_is_operator()) {
        if (function_exists('ccc_is_client') && ccc_is_client()) {
            $client_dashboard = get_page_by_path('client-dashboard');
            wp_safe_redirect($client_dashboard ? get_permalink($client_dashboard) : home_url('/client-dashboard/'));
        } else {
            wp_safe_redirect(home_url('/'));
        }
        exit;
    }
}
add_action('template_redirect', 'tav_admin_portal_access_guard', 1);

function tav_admin_portal_render_full_page(): void
{
    if (!tav_is_admin_portal_page()) {
        return;
    }

    tav_enqueue_admin_portal_assets();

    status_header(200);
    nocache_headers();

    ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <?php wp_head(); ?>
</head>
<body <?php body_class('tav-admin-portal-page'); ?>>
<?php wp_body_open(); ?>
<?php echo tav_admin_dashboard_shortcode(); ?>
<?php wp_footer(); ?>
</body>
</html>
    <?php
    exit;
}
add_action('template_redirect', 'tav_admin_portal_render_full_page', 2);

function tav_maybe_create_admin_dashboard_page(): void
{
    if (get_page_by_path('admin-dashboard')) {
        tav_ensure_admin_dashboard_page_content();
        return;
    }

    $page_id = wp_insert_post([
        'post_title'   => 'Admin Dashboard',
        'post_name'    => 'admin-dashboard',
        'post_content' => '[tav_admin_dashboard]',
        'post_status'  => 'publish',
        'post_type'    => 'page',
        'post_author'  => 1,
    ], true);

    if (!is_wp_error($page_id) && $page_id) {
        flush_rewrite_rules(false);
    }
}
add_action('admin_init', 'tav_maybe_create_admin_dashboard_page');
add_action('init', 'tav_maybe_create_admin_dashboard_page', 20);
add_action('init', 'tav_ensure_admin_dashboard_page_content', 21);

function tav_admin_portal_404_bootstrap(): void
{
    if (!is_404()) {
        return;
    }

    $path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $home_path = trim((string) parse_url(home_url(), PHP_URL_PATH), '/');
    if ($home_path !== '' && str_starts_with($path, $home_path . '/')) {
        $path = substr($path, strlen($home_path) + 1);
    }

    if ($path !== 'admin-dashboard') {
        return;
    }

    tav_maybe_create_admin_dashboard_page();

    if (get_page_by_path('admin-dashboard')) {
        wp_safe_redirect(tav_get_admin_portal_url());
        exit;
    }
}
add_action('template_redirect', 'tav_admin_portal_404_bootstrap', 0);
