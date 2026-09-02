<?php
/**
 * Operator portal view access — Build Spec §4.
 *
 * The dashboard used to map `?view=` straight to a `require_once`, so hiding a
 * link in the sidebar was the only thing keeping a researcher out of the money
 * or pricing screens. This maps every view to the capability that governs it
 * and is checked before the view file is included.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

/**
 * View slug => required capability.
 *
 * Views absent from this map fall back to portal access, which every operator
 * role holds. Add new views here rather than relying on the sidebar.
 *
 * @return array<string, string>
 */
function tav_get_view_capability_map(): array
{
    return [
        // Own work — every operator role.
        'my-assignments'   => 'vs_access_operator_portal',
        'brief-workspace'  => 'vs_access_operator_portal',
        'account-settings' => 'vs_access_operator_portal',
        'roles'            => 'vs_access_operator_portal',

        // Roster — researchers included, but the full column set is gated below.
        'storytellers'     => 'vs_search_roster',
        'add-teller'       => 'vs_search_roster',
        'edit-teller'      => 'vs_search_roster',
        'roster-health'    => 'vs_view_roster_full',
        'roster-merge'     => 'vs_view_roster_full',

        // Cross-client brief visibility.
        'pipeline'         => 'vs_view_all_briefs',
        'exceptions'       => 'vs_view_all_briefs',
        'requests'         => 'vs_view_all_briefs',
        'clients'          => 'vs_view_all_briefs',
        'notifications'    => 'vs_view_all_briefs',

        // Brief authoring and configuration.
        'create-brief'     => 'vs_manage_briefs',
        'fulfill'          => 'vs_manage_briefs',
        'niches'           => 'vs_manage_briefs',

        // Assignment.
        'researchers'      => 'vs_assign_researchers',

        // Money — administrator only (§4 billing configuration).
        'dashboard'        => 'vs_manage_billing',
        'money'            => 'vs_manage_billing',
        'pricing'          => 'vs_manage_billing',
        'settings'         => 'vs_manage_billing',
    ];
}

/**
 * Capability required to open a view.
 */
function tav_get_view_capability(string $view): string
{
    return tav_get_view_capability_map()[$view] ?? 'vs_access_operator_portal';
}

/**
 * Whether the user may open a portal view.
 */
function tav_user_can_view(string $view, ?WP_User $user = null): bool
{
    return tav_user_can(tav_get_view_capability($view), $user);
}

/**
 * The view a user should land on when they have no explicit one.
 *
 * Researchers get their assignments; anyone without billing access skips the
 * revenue overview and lands on the pipeline instead.
 */
function tav_get_default_view_for_user(?WP_User $user = null): string
{
    $user = $user ?? wp_get_current_user();

    if (tav_user_is_researcher($user) && !user_can($user, 'administrator')) {
        return 'my-assignments';
    }

    if (tav_user_can('vs_manage_billing', $user)) {
        return 'dashboard';
    }

    if (tav_user_can('vs_view_all_briefs', $user)) {
        return 'pipeline';
    }

    return 'my-assignments';
}

/**
 * Resolve the requested view to one the user is allowed to open.
 *
 * Returns the requested view when permitted, otherwise an empty string so the
 * caller can render a denial rather than silently showing something else.
 */
function tav_resolve_requested_view(string $requested, ?WP_User $user = null): string
{
    $user = $user ?? wp_get_current_user();

    if ($requested === '' || $requested === 'dashboard') {
        $default = tav_get_default_view_for_user($user);

        // An explicit ?view=dashboard from someone without billing access is a
        // stale link, not an attempt to snoop — send them to their landing view.
        return tav_user_can_view($default, $user) ? $default : '';
    }

    // Legacy / mistaken slug from early UI shells.
    if ($requested === 'roles-matrix') {
        $requested = 'roles';
    }

    return tav_user_can_view($requested, $user) ? $requested : '';
}

/**
 * Standard denial notice for a blocked view.
 */
function tav_render_view_denied_notice(string $view): void
{
    echo '<div class="tav-notice tav-notice-error"><p>';
    esc_html_e('You do not have permission to open this screen.', 'the-admin-vault');
    echo ' <span class="tav-text-muted">' . esc_html(sprintf(
        /* translators: %s: capability slug */
        __('Requires %s.', 'the-admin-vault'),
        tav_get_view_capability($view)
    )) . '</span></p></div>';
}
