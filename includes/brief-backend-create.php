<?php
/**
 * Backend brief creation — Build Spec §10 P1, §9 route 2.
 *
 * Route 2 of §9: the team takes a brief over email or a call and needs it in the
 * system without asking the client to fill in the self-serve form. This creates
 * the client account if it does not exist, writes the same §6 fields the client
 * intake form writes, and runs the same roster auto-match.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

/**
 * Existing client accounts, newest first.
 *
 * @return array<int, string> User ID => label.
 */
function tav_get_client_user_choices(): array
{
    $users = get_users([
        'role'    => 'um_client',
        'orderby' => 'display_name',
        'order'   => 'ASC',
        'number'  => 500,
    ]);

    $choices = [];

    foreach ($users as $user) {
        if (!$user instanceof WP_User) {
            continue;
        }

        $org   = (string) get_user_meta($user->ID, 'organization_name', true);
        $label = $user->display_name ?: $user->user_login;

        if ($org !== '' && stripos($label, $org) === false) {
            $label = $org . ' — ' . $label;
        }

        $choices[(int) $user->ID] = $label . ' (' . $user->user_email . ')';
    }

    return $choices;
}

/**
 * Find or create the client account a backend brief belongs to.
 *
 * @return int|WP_Error User ID.
 */
function tav_resolve_backend_brief_client(array $input): int|WP_Error
{
    $existing_id = (int) ($input['client_id'] ?? 0);

    if (($input['client_mode'] ?? 'existing') === 'existing') {
        if ($existing_id <= 0 || !get_userdata($existing_id)) {
            return new WP_Error('client_required', __('Choose an existing client, or switch to creating a new one.', 'the-admin-vault'));
        }

        $org_type = sanitize_key((string) ($input['organization_type'] ?? ''));
        if ($org_type !== '' && function_exists('tav_get_organization_type_choices') && isset(tav_get_organization_type_choices()[$org_type])) {
            update_user_meta($existing_id, 'vs_organization_type', $org_type);
        }

        return $existing_id;
    }

    $email = sanitize_email((string) ($input['contact_email'] ?? ''));
    $org   = sanitize_text_field((string) ($input['org_name'] ?? ''));

    if ($email === '' || !is_email($email)) {
        return new WP_Error('email_required', __('A valid contact email is required to create a client.', 'the-admin-vault'));
    }

    if ($org === '') {
        return new WP_Error('org_required', __('An organisation name is required to create a client.', 'the-admin-vault'));
    }

    // Reuse the account if this email is already on the system rather than
    // failing — the same contact often comes back with a second brief.
    $existing_user = get_user_by('email', $email);
    if ($existing_user) {
        if (!in_array('um_client', (array) $existing_user->roles, true)) {
            $existing_user->add_role('um_client');
        }
        update_user_meta($existing_user->ID, 'organization_name', $org);
        $org_type = sanitize_key((string) ($input['organization_type'] ?? 'standard'));
        if (function_exists('tav_get_organization_type_choices') && isset(tav_get_organization_type_choices()[$org_type])) {
            update_user_meta($existing_user->ID, 'vs_organization_type', $org_type);
        }

        return (int) $existing_user->ID;
    }

    $user_id = wp_insert_user([
        'user_login'   => wp_slash(sanitize_user($email, true)),
        'user_email'   => $email,
        'user_pass'    => wp_generate_password(20, true),
        'display_name' => $org,
        'role'         => 'um_client',
    ]);

    if (is_wp_error($user_id)) {
        return $user_id;
    }

    update_user_meta($user_id, 'organization_name', $org);
    $org_type = sanitize_key((string) ($input['organization_type'] ?? 'standard'));
    if (function_exists('tav_get_organization_type_choices') && isset(tav_get_organization_type_choices()[$org_type])) {
        update_user_meta($user_id, 'vs_organization_type', $org_type);
    }
    update_user_meta($user_id, 'ccc_client_status', 'active');
    // Ultimate Member gates its login form on approval status.
    update_user_meta($user_id, 'account_status', 'approved');

    return (int) $user_id;
}

/**
 * Create a brief from the backend form.
 *
 * @param array<string, mixed> $input Sanitised form input.
 * @return int|WP_Error Brief post ID.
 */
function tav_create_backend_brief(array $input): int|WP_Error
{
    $client_id = tav_resolve_backend_brief_client($input);
    if (is_wp_error($client_id)) {
        return $client_id;
    }

    $title = sanitize_text_field((string) ($input['title'] ?? ''));
    if ($title === '') {
        return new WP_Error('title_required', __('Give the brief a title so the team can find it.', 'the-admin-vault'));
    }

    $language = sanitize_text_field((string) ($input['language'] ?? ''));
    if ($language === '') {
        return new WP_Error('language_required', __('Language is required — it is a matching criterion.', 'the-admin-vault'));
    }

    $brief_id = wp_insert_post([
        'post_type'   => 'request',
        'post_status' => 'publish',
        'post_title'  => $title,
        'post_author' => $client_id,
    ], true);

    if (is_wp_error($brief_id)) {
        return $brief_id;
    }

    $brief_id = (int) $brief_id;
    $target   = max(1, min(20, (int) ($input['target_n'] ?? 5)));

    tav_write_brief_field($brief_id, 'target_creator_count', $target);

    tav_write_brief_group($brief_id, 'project_brief', [
        'campaign_goal' => sanitize_textarea_field((string) ($input['campaign_goal'] ?? '')),
        'country'       => sanitize_text_field((string) ($input['country'] ?? '')),
        'city'          => sanitize_text_field((string) ($input['city'] ?? '')),
        'language'      => $language,
    ]);

    tav_write_brief_group($brief_id, 'creator_requirements', [
        'deliverable_type' => sanitize_text_field((string) ($input['deliverable_type'] ?? '')),
        'follower_floor'   => max(0, (int) ($input['follower_floor'] ?? 0)),
        'platforms'        => array_map('sanitize_text_field', (array) ($input['platforms'] ?? [])),
    ]);

    $risk = [];
    foreach (['political', 'commercial', 'criticism'] as $dimension) {
        $value = sanitize_text_field((string) ($input['risk_' . $dimension] ?? 'medium'));
        $risk['risk_' . $dimension] = in_array($value, ['low', 'medium', 'high'], true) ? $value : 'medium';
    }
    tav_write_brief_group($brief_id, 'risk_tolerance', $risk);

    if (!empty($input['niches'])) {
        wp_set_object_terms($brief_id, array_map('intval', (array) $input['niches']), 'vs_niche');
    }

    // §9 route 2: an invoiced brief clears the payment gate on approval, a
    // payment-link brief waits for Stripe like any self-serve brief.
    $route = ($input['payment_route'] ?? 'stripe_link') === 'invoiced' ? 'invoiced' : 'stripe_link';
    update_post_meta($brief_id, 'payment_route', $route);
    update_post_meta($brief_id, 'brief_origin', 'backend');
    update_post_meta($brief_id, 'created_by_operator', get_current_user_id());

    if ($route === 'invoiced') {
        update_post_meta($brief_id, 'po_number', sanitize_text_field((string) ($input['po_number'] ?? '')));
    }

    $amount = (float) preg_replace('/[^0-9.]/', '', (string) ($input['amount'] ?? ''));
    if ($amount > 0) {
        update_post_meta($brief_id, 'brief_amount', $amount);
        update_post_meta($brief_id, 'backend_brief_amount', $amount);
    }

    $status = $route === 'invoiced' && !empty($input['mark_approved'])
        ? 'invoiced_approved'
        : 'pending_payment';

    if (function_exists('ccc_set_request_status')) {
        ccc_set_request_status($brief_id, $status);
    } else {
        update_post_meta($brief_id, 'status', $status);
    }

    // Same seeding the self-serve route gets. Forced because the brief was just
    // created and the fingerprint check has nothing to compare against yet.
    if (function_exists('ccc_auto_match_brief_roster')) {
        ccc_auto_match_brief_roster($brief_id, true);
    }

    if ($route === 'stripe_link' && function_exists('ccc_woo_create_payment_link_for_brief')) {
        $pay_url = ccc_woo_create_payment_link_for_brief($brief_id);
        if (!is_wp_error($pay_url) && $pay_url !== '' && function_exists('ccc_send_brief_payment_link_email')) {
            ccc_send_brief_payment_link_email($brief_id, $pay_url);
        }
    }

    return $brief_id;
}

/**
 * Write a top-level brief field to both ACF and plain meta.
 *
 * The brief is read through ACF in the portal and through raw meta in a few
 * older paths, so both have to agree.
 *
 * @param mixed $value
 */
function tav_write_brief_field(int $brief_id, string $field, $value): void
{
    if (function_exists('update_field')) {
        update_field($field, $value, $brief_id);
    }

    update_post_meta($brief_id, $field, $value);
}

/**
 * Write an ACF group and its flattened sub-field meta.
 *
 * @param array<string, mixed> $values
 */
function tav_write_brief_group(int $brief_id, string $group, array $values): void
{
    if (function_exists('update_field')) {
        update_field($group, $values, $brief_id);
    }

    update_post_meta($brief_id, $group, $values);

    foreach ($values as $field => $value) {
        update_post_meta($brief_id, $group . '_' . $field, $value);
    }
}

/**
 * Handle the backend brief creation POST.
 */
function tav_process_create_brief_submission(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }

    if (!isset($_POST['tav_create_brief_nonce'])
        || !wp_verify_nonce($_POST['tav_create_brief_nonce'], 'tav_create_brief')) {
        return;
    }

    if (!tav_user_can('vs_manage_briefs')) {
        return;
    }

    $input = [
        'client_mode'      => sanitize_key($_POST['client_mode'] ?? 'existing'),
        'client_id'        => (int) ($_POST['client_id'] ?? 0),
        'org_name'         => wp_unslash($_POST['org_name'] ?? ''),
        'contact_email'    => wp_unslash($_POST['contact_email'] ?? ''),
        'organization_type'=> wp_unslash($_POST['organization_type'] ?? 'standard'),
        'title'            => wp_unslash($_POST['title'] ?? ''),
        'campaign_goal'    => wp_unslash($_POST['campaign_goal'] ?? ''),
        'target_n'         => (int) ($_POST['target_n'] ?? 5),
        'country'          => wp_unslash($_POST['country'] ?? ''),
        'city'             => wp_unslash($_POST['city'] ?? ''),
        'language'         => wp_unslash($_POST['language'] ?? ''),
        'niches'           => (array) ($_POST['niches'] ?? []),
        'platforms'        => (array) ($_POST['platforms'] ?? []),
        'follower_floor'   => (int) ($_POST['follower_floor'] ?? 0),
        'deliverable_type' => wp_unslash($_POST['deliverable_type'] ?? ''),
        'risk_political'   => wp_unslash($_POST['risk_political'] ?? 'medium'),
        'risk_commercial'  => wp_unslash($_POST['risk_commercial'] ?? 'medium'),
        'risk_criticism'   => wp_unslash($_POST['risk_criticism'] ?? 'medium'),
        'payment_route'    => sanitize_key($_POST['payment_route'] ?? 'stripe_link'),
        'po_number'        => wp_unslash($_POST['po_number'] ?? ''),
        'amount'           => wp_unslash($_POST['amount'] ?? ''),
        'mark_approved'    => !empty($_POST['mark_approved']),
    ];

    $result = tav_create_backend_brief($input);

    if (is_wp_error($result)) {
        set_transient('tav_create_brief_error_' . get_current_user_id(), $result->get_error_message(), 60);
        wp_safe_redirect(tav_get_dashboard_view_url('create-brief', ['brief_error' => $result->get_error_code()]));
        exit;
    }

    $coverage = function_exists('ccc_get_brief_roster_coverage')
        ? ccc_get_brief_roster_coverage($result)
        : ['coverage' => 0, 'matched' => 0];

    wp_safe_redirect(tav_get_dashboard_view_url('requests', [
        'brief_created'  => $result,
        'roster_matched' => (int) $coverage['matched'],
        'roster_coverage' => (int) $coverage['coverage'],
    ]));
    exit;
}
