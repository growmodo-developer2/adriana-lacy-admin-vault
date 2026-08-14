<?php
/**
 * P0 roles and permissions — Admin, Reviewer, Researcher, Client.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

register_activation_hook(dirname(__DIR__) . '/the-admin-vault.php', 'tav_register_p0_roles');
add_action('init', 'tav_register_p0_roles_once', 20);

function tav_register_p0_roles_once(): void
{
    if (get_option('tav_p0_roles_registered')) {
        return;
    }
    tav_register_p0_roles();
    update_option('tav_p0_roles_registered', true);
}

function tav_register_p0_roles(): void
{
    if (!get_role('vs_reviewer')) {
        add_role('vs_reviewer', __('VS Reviewer', 'the-admin-vault'), [
            'read' => true,
        ]);
    }

    if (!get_role('vs_researcher')) {
        add_role('vs_researcher', __('VS Researcher', 'the-admin-vault'), [
            'read' => true,
        ]);
    }

    $storyteller_caps = [
        'edit_storyteller', 'read_storyteller', 'delete_storyteller',
        'edit_storytellers', 'edit_others_storytellers', 'publish_storytellers',
        'read_private_storytellers', 'delete_storytellers', 'delete_private_storytellers',
        'delete_published_storytellers', 'delete_others_storytellers',
        'edit_private_storytellers', 'edit_published_storytellers', 'create_storytellers',
    ];

    $reviewer = get_role('vs_reviewer');
    if ($reviewer) {
        foreach ($storyteller_caps as $cap) {
            $reviewer->add_cap($cap);
        }
        foreach (tav_get_brief_candidate_caps() as $cap) {
            $reviewer->add_cap($cap);
        }
        $reviewer->add_cap('tav_promote_cleared');
    }

    $researcher = get_role('vs_researcher');
    if ($researcher) {
        foreach ($storyteller_caps as $cap) {
            $researcher->add_cap($cap);
        }
        foreach (tav_get_brief_candidate_caps() as $cap) {
            $researcher->add_cap($cap);
        }
    }

    $admin = get_role('administrator');
    if ($admin) {
        $admin->add_cap('tav_promote_cleared');
        tav_grant_brief_candidate_caps_to_role('administrator');
    }
}

function tav_user_is_reviewer(?WP_User $user = null): bool
{
    $user = $user ?? wp_get_current_user();
    return user_can($user, 'administrator') || in_array('vs_reviewer', (array) $user->roles, true);
}

function tav_user_is_researcher(?WP_User $user = null): bool
{
    $user = $user ?? wp_get_current_user();
    return in_array('vs_researcher', (array) $user->roles, true);
}

function tav_user_can_promote_cleared(?WP_User $user = null): bool
{
    $user = $user ?? wp_get_current_user();
    return user_can($user, 'tav_promote_cleared') || user_can($user, 'administrator');
}

function tav_user_is_operator(?WP_User $user = null): bool
{
    $user = $user ?? wp_get_current_user();
    return user_can($user, 'administrator')
        || in_array('vs_reviewer', (array) $user->roles, true)
        || in_array('vs_researcher', (array) $user->roles, true);
}

function tav_is_operator(): bool
{
    return is_user_logged_in() && tav_user_is_operator();
}
