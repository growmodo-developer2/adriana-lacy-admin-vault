<?php
/**
 * Roles and permissions — Build Spec §4.
 *
 * The four roles are administrator, vs_reviewer, vs_researcher and um_client.
 * Each row of the §4 matrix gets its own capability so screens and write paths
 * can check the permission that names what they do. `edit_storytellers` used to
 * stand in for "is an operator", which made the three operator roles
 * indistinguishable in practice.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

/** Bump to re-run capability grants on existing roles after changing the map. */
const TAV_ROLE_CAPS_VERSION = 3;

register_activation_hook(dirname(__DIR__) . '/the-admin-vault.php', 'tav_register_p0_roles');
add_action('init', 'tav_register_p0_roles_once', 20);

function tav_register_p0_roles_once(): void
{
    if ((int) get_option('tav_role_caps_version') === TAV_ROLE_CAPS_VERSION) {
        return;
    }

    tav_register_p0_roles();
    update_option('tav_role_caps_version', TAV_ROLE_CAPS_VERSION);
    update_option('tav_p0_roles_registered', true);
}

/**
 * §4 capabilities, mapped to the roles that hold them.
 *
 * @return array<string, string[]> Capability => role slugs.
 */
function tav_get_spec_capability_map(): array
{
    return [
        // Read every brief across every client (§4 "All briefs": Full / Full / Assigned only).
        'vs_view_all_briefs'     => ['administrator', 'vs_reviewer'],
        // Create and edit briefs (§4: Yes / Yes / No).
        'vs_manage_briefs'       => ['administrator', 'vs_reviewer'],
        // Assign and reassign researchers (§4: Yes / Yes / No).
        'vs_assign_researchers'  => ['administrator', 'vs_reviewer'],
        // Pass or return internal QA (§4: Yes / Yes / No).
        'vs_review_qa'           => ['administrator', 'vs_reviewer'],
        // Submit a candidate ranking on a brief (§4 "Rank candidates": Yes / Yes / No / Yes).
        // The client holds this through ownership of their own brief, not this cap.
        'vs_rank_candidates'     => ['administrator', 'vs_reviewer'],
        // Grant clearance and release it to the client (§4 "Promote to cleared").
        'tav_promote_cleared'    => ['administrator', 'vs_reviewer'],
        // Roster access at all (§4 "Search creator roster": Yes / Yes / Basic fields).
        'vs_search_roster'       => ['administrator', 'vs_reviewer', 'vs_researcher'],
        // Unrestricted roster columns; researchers get the basic view (§4).
        'vs_view_roster_full'    => ['administrator', 'vs_reviewer'],
        // Bulk export the roster (§4: admin only).
        'vs_export_roster'       => ['administrator'],
        // Billing configuration, pricing, money (§4: admin only).
        'vs_manage_billing'      => ['administrator'],
        // Operator shell access — everything behind /admin-dashboard/.
        'vs_access_operator_portal' => ['administrator', 'vs_reviewer', 'vs_researcher'],
    ];
}

/**
 * Creator (storyteller) capabilities by role.
 *
 * §4 caps researchers at "create / edit creator, up to screened": they need to
 * add and refresh roster records, but not delete them or remove other people's
 * work.
 *
 * @return array<string, string[]>
 */
function tav_get_storyteller_capability_map(): array
{
    $read_write = [
        'edit_storyteller',
        'read_storyteller',
        'edit_storytellers',
        'edit_others_storytellers',
        'publish_storytellers',
        'read_private_storytellers',
        'edit_private_storytellers',
        'edit_published_storytellers',
        'create_storytellers',
    ];

    $destructive = [
        'delete_storyteller',
        'delete_storytellers',
        'delete_private_storytellers',
        'delete_published_storytellers',
        'delete_others_storytellers',
    ];

    return [
        'administrator' => array_merge($read_write, $destructive),
        'vs_reviewer'   => array_merge($read_write, $destructive),
        'vs_researcher' => $read_write,
    ];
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

    $storyteller_map = tav_get_storyteller_capability_map();
    $all_storyteller_caps = array_unique(array_merge(...array_values($storyteller_map)));

    foreach (['administrator', 'vs_reviewer', 'vs_researcher'] as $role_name) {
        $role = get_role($role_name);
        if (!$role) {
            continue;
        }

        $granted = $storyteller_map[$role_name] ?? [];
        foreach ($all_storyteller_caps as $cap) {
            if (in_array($cap, $granted, true)) {
                $role->add_cap($cap);
            } else {
                $role->remove_cap($cap);
            }
        }

        // BriefCandidate rows are the shared work surface for both operator
        // roles; §4 scoping happens per brief, not per capability.
        if ($role_name !== 'administrator') {
            tav_grant_brief_candidate_caps_to_role($role_name);
        }
    }

    tav_grant_brief_candidate_caps_to_role('administrator');

    foreach (tav_get_spec_capability_map() as $cap => $role_names) {
        foreach (['administrator', 'vs_reviewer', 'vs_researcher'] as $role_name) {
            $role = get_role($role_name);
            if (!$role) {
                continue;
            }

            if (in_array($role_name, $role_names, true)) {
                $role->add_cap($cap);
            } else {
                $role->remove_cap($cap);
            }
        }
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

/**
 * Capability check that always lets administrators through.
 *
 * Administrators are the one role §8 gives no restrictions, and on some sites
 * they may predate a capability being introduced.
 */
function tav_user_can(string $capability, ?WP_User $user = null): bool
{
    $user = $user ?? wp_get_current_user();

    if (!$user->exists()) {
        return false;
    }

    return user_can($user, 'administrator') || user_can($user, $capability);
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
