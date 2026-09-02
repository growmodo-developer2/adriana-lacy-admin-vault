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
 * Render the public creator application form.
 */
function tav_creator_signup_shortcode(): string
{
    if (!is_user_logged_in() && !get_option('users_can_register')) {
        // Still allow logged-out submissions — creates pending roster records only.
    }

    ob_start();
    $error = get_transient('tav_creator_signup_error_' . (get_current_user_id() ?: 0));
    if ($error) {
        delete_transient('tav_creator_signup_error_' . (get_current_user_id() ?: 0));
        echo '<div class="tav-notice tav-notice-error"><p>' . esc_html($error) . '</p></div>';
    }
    $success = !empty($_GET['creator_applied']);
    if ($success) {
        echo '<div class="tav-notice tav-notice-success"><p>' . esc_html__('Thank you — your application is in the roster queue for review.', 'the-admin-vault') . '</p></div>';
    }
    ?>
    <form class="tav-form-shell tav-creator-signup-form" method="post" action="">
        <?php wp_nonce_field('tav_creator_signup', 'tav_creator_signup_nonce'); ?>
        <input type="hidden" name="tav_creator_signup" value="1">
        <div class="tav-form-group">
            <label for="cs_name"><?php esc_html_e('Display name', 'the-admin-vault'); ?></label>
            <input type="text" id="cs_name" name="display_name" required>
        </div>
        <div class="tav-form-group">
            <label for="cs_email"><?php esc_html_e('Contact email', 'the-admin-vault'); ?></label>
            <input type="email" id="cs_email" name="contact_email" required>
        </div>
        <div class="tav-form-group">
            <label for="cs_handle"><?php esc_html_e('Primary handle', 'the-admin-vault'); ?></label>
            <input type="text" id="cs_handle" name="primary_handle" placeholder="@example" required>
        </div>
        <div class="tav-form-group">
            <label for="cs_platform"><?php esc_html_e('Primary platform', 'the-admin-vault'); ?></label>
            <select id="cs_platform" name="primary_platform" required>
                <option value="instagram">Instagram</option>
                <option value="tiktok">TikTok</option>
                <option value="youtube">YouTube</option>
                <option value="twitter">X / Twitter</option>
                <option value="linkedin">LinkedIn</option>
            </select>
        </div>
        <div class="tav-form-group">
            <label for="cs_bio"><?php esc_html_e('Short bio', 'the-admin-vault'); ?></label>
            <textarea id="cs_bio" name="bio" rows="3"></textarea>
        </div>
        <button type="submit" class="tav-btn tav-btn-primary"><?php esc_html_e('Apply to join the roster', 'the-admin-vault'); ?></button>
    </form>
    <?php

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
