<?php
/**
 * Public creator sign-up — Build Spec §10 P2.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

add_shortcode('vs_creator_signup', 'tav_creator_signup_shortcode');
add_action('init', 'tav_process_creator_signup_submission', 5);

/**
 * Whether this request is the public creator sign-up page.
 */
function tav_is_creator_signup_page(): bool
{
    if (!is_singular('page')) {
        return false;
    }

    $post = get_queried_object();
    if (!$post instanceof WP_Post) {
        return false;
    }

    return $post->post_name === 'join-the-roster'
        || has_shortcode((string) $post->post_content, 'vs_creator_signup');
}

/**
 * Load the same portal form CSS Contact and Pricing use (works logged out).
 */
function tav_enqueue_creator_signup_assets(): void
{
    if (!tav_is_creator_signup_page()) {
        return;
    }

    wp_enqueue_style(
        'ccc-google-fonts',
        'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap',
        [],
        null
    );

    if (defined('CCC_PLUGIN_URL')) {
        wp_enqueue_style(
            'ccc-dashboard',
            CCC_PLUGIN_URL . 'assets/css/dashboard.css',
            ['ccc-google-fonts'],
            defined('CCC_VERSION') ? CCC_VERSION : TAV_VERSION
        );
        $modern_path = (defined('CCC_PLUGIN_DIR') ? CCC_PLUGIN_DIR : '') . 'assets/css/ccc-modern.css';
        wp_enqueue_style(
            'ccc-modern',
            CCC_PLUGIN_URL . 'assets/css/ccc-modern.css',
            ['ccc-dashboard'],
            file_exists($modern_path) ? (string) filemtime($modern_path) : (defined('CCC_VERSION') ? CCC_VERSION : TAV_VERSION)
        );
    }
}
add_action('wp_enqueue_scripts', 'tav_enqueue_creator_signup_assets', 25);

/**
 * Mark the page so the theme H1 can be hidden (the shortcode owns the heading).
 *
 * @param string[] $classes
 * @return string[]
 */
function tav_creator_signup_body_class(array $classes): array
{
    if (!tav_is_creator_signup_page()) {
        return $classes;
    }

    $classes[] = 'vs-join-roster';
    // Clients already sit in the portal shell; guests must keep the marketing header.
    if (function_exists('ccc_is_client') && ccc_is_client()) {
        $classes[] = 'ccc-portal-page';
    }

    return $classes;
}
add_filter('body_class', 'tav_creator_signup_body_class');

/**
 * Render the public creator application form.
 */
function tav_creator_signup_shortcode(): string
{
    $use_portal = function_exists('ccc_is_client') && ccc_is_client() && function_exists('ccc_portal_layout_open');
    $error      = get_transient('tav_creator_signup_error_' . (get_current_user_id() ?: 0));
    if ($error) {
        delete_transient('tav_creator_signup_error_' . (get_current_user_id() ?: 0));
    }
    $success = !empty($_GET['creator_applied']);

    $title    = __('Join the roster', 'the-admin-vault');
    $subtitle = __('Apply as a creator. We review applications and add qualifying people as candidate records — this is not a talent directory listing.', 'the-admin-vault');

    ob_start();
    if ($use_portal) {
        ccc_portal_layout_open('dashboard', 'ccc-form-page vs-join-roster-portal');
        ccc_portal_page_header($title, $subtitle);
    } else {
        echo '<div class="vs-join-roster-shell">';
        echo '<header class="vs-join-roster-header">';
        echo '<h1>' . esc_html($title) . '</h1>';
        echo '<p>' . esc_html($subtitle) . '</p>';
        echo '</header>';
    }

    if ($error) {
        echo '<div class="ccc-notice ccc-notice-error" role="alert"><p>' . esc_html($error) . '</p></div>';
    }
    if ($success) {
        echo '<div class="ccc-notice ccc-notice-success" role="status"><p>' . esc_html__('Thank you — your application is in the roster queue for review.', 'the-admin-vault') . '</p></div>';
    }

    if (!$success) {
        ?>
        <form class="ccc-card ccc-contact-form vs-join-roster-form" method="post" action="">
            <?php wp_nonce_field('tav_creator_signup', 'tav_creator_signup_nonce'); ?>
            <input type="hidden" name="tav_creator_signup" value="1">
            <div class="ccc-form-field">
                <label for="cs_name"><?php esc_html_e('Display name', 'the-admin-vault'); ?></label>
                <input type="text" id="cs_name" name="display_name" required autocomplete="name"
                       placeholder="<?php esc_attr_e('How we should list you', 'the-admin-vault'); ?>">
            </div>
            <div class="ccc-form-field">
                <label for="cs_email"><?php esc_html_e('Contact email', 'the-admin-vault'); ?></label>
                <input type="email" id="cs_email" name="contact_email" required autocomplete="email"
                       placeholder="<?php esc_attr_e('you@email.com', 'the-admin-vault'); ?>">
            </div>
            <div class="ccc-form-field">
                <label for="cs_handle"><?php esc_html_e('Primary handle', 'the-admin-vault'); ?></label>
                <input type="text" id="cs_handle" name="primary_handle" required autocomplete="off"
                       placeholder="@example">
            </div>
            <div class="ccc-form-field">
                <label for="cs_platform"><?php esc_html_e('Primary platform', 'the-admin-vault'); ?></label>
                <select id="cs_platform" name="primary_platform" required>
                    <option value="instagram"><?php esc_html_e('Instagram', 'the-admin-vault'); ?></option>
                    <option value="tiktok"><?php esc_html_e('TikTok', 'the-admin-vault'); ?></option>
                    <option value="youtube"><?php esc_html_e('YouTube', 'the-admin-vault'); ?></option>
                    <option value="twitter"><?php esc_html_e('X / Twitter', 'the-admin-vault'); ?></option>
                    <option value="linkedin"><?php esc_html_e('LinkedIn', 'the-admin-vault'); ?></option>
                </select>
            </div>
            <div class="ccc-form-field">
                <label for="cs_bio"><?php esc_html_e('Short bio', 'the-admin-vault'); ?></label>
                <textarea id="cs_bio" name="bio" rows="4"
                          placeholder="<?php esc_attr_e('Subject area, audience, and why you work with institutions.', 'the-admin-vault'); ?>"></textarea>
            </div>
            <p><button type="submit" class="ccc-btn ccc-btn-primary"><?php esc_html_e('Apply to join the roster', 'the-admin-vault'); ?></button></p>
        </form>
        <?php
    }

    if ($use_portal) {
        ccc_portal_layout_close();
    } else {
        echo '</div>';
    }

    return (string) ob_get_clean();
}

/**
 * Create storyteller at record_status=candidate from public form.
 */
function tav_process_creator_signup_submission(): void
{
    if (empty($_POST['tav_creator_signup'])) {
        return;
    }
    if (!isset($_POST['tav_creator_signup_nonce']) || !wp_verify_nonce($_POST['tav_creator_signup_nonce'], 'tav_creator_signup')) {
        return;
    }

    $name    = sanitize_text_field(wp_unslash($_POST['display_name'] ?? ''));
    $email   = sanitize_email(wp_unslash($_POST['contact_email'] ?? ''));
    $handle  = sanitize_text_field(wp_unslash($_POST['primary_handle'] ?? ''));
    $platform = sanitize_key($_POST['primary_platform'] ?? 'instagram');
    $bio     = sanitize_textarea_field(wp_unslash($_POST['bio'] ?? ''));

    if ($name === '' || $email === '' || $handle === '') {
        set_transient('tav_creator_signup_error_' . (get_current_user_id() ?: 0), __('Name, email and handle are required.', 'the-admin-vault'), 60);
        return;
    }

    $post_id = wp_insert_post([
        'post_type'   => 'storyteller',
        'post_status' => 'publish',
        'post_title'  => $name,
    ], true);

    if (is_wp_error($post_id)) {
        set_transient('tav_creator_signup_error_' . (get_current_user_id() ?: 0), $post_id->get_error_message(), 60);
        return;
    }

    if (function_exists('update_field')) {
        update_field('record_status', 'candidate', $post_id);
        update_field('contact_email', $email, $post_id);
        update_field('bio', $bio, $post_id);
        update_field('source', 'public_signup', $post_id);
        update_field('platforms_repeater', [[
            'platform_name' => $platform,
            'handle'        => $handle,
        ]], $post_id);
    }

    $redirect = wp_get_referer() ?: home_url('/');
    wp_safe_redirect(add_query_arg('creator_applied', '1', $redirect));
    exit;
}

/**
 * Public page for §10 P2 creator sign-up.
 */
function tav_maybe_create_creator_signup_page(): void
{
    $existing = get_page_by_path('join-the-roster');
    if ($existing instanceof WP_Post) {
        if (!has_shortcode((string) $existing->post_content, 'vs_creator_signup')) {
            wp_update_post([
                'ID'           => $existing->ID,
                'post_content' => '[vs_creator_signup]',
            ]);
        }

        return;
    }

    wp_insert_post([
        'post_title'   => 'Join the roster',
        'post_name'    => 'join-the-roster',
        'post_content' => '[vs_creator_signup]',
        'post_status'  => 'publish',
        'post_type'    => 'page',
        'post_author'  => 1,
    ], true);
}
add_action('init', 'tav_maybe_create_creator_signup_page', 22);
