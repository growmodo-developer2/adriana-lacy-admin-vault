<?php
/**
 * P1 brief researcher assignments — Build Spec §2.1 Assignment, §10 P1.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

/** Hours the researcher has to accept or decline (spec: 4 business hours). */
const TAV_ASSIGNMENT_RESPONSE_HOURS = 4;

/**
 * Assignment status choices stored on the brief.
 *
 * @return array<string, string>
 */
function tav_get_assignment_status_choices(): array
{
    return [
        'unassigned'          => __('Unassigned', 'the-admin-vault'),
        'pending_acceptance'  => __('Pending Acceptance', 'the-admin-vault'),
        'accepted'            => __('Accepted', 'the-admin-vault'),
        'declined'            => __('Declined', 'the-admin-vault'),
        'reassigned'          => __('Reassigned', 'the-admin-vault'),
    ];
}

/**
 * Read assignment block from a brief (request).
 *
 * @return array<string, mixed>
 */
function tav_get_brief_assignment(int $request_id): array
{
    $defaults = [
        'researcher_id'        => 0,
        'backup_researcher_id' => 0,
        'assignment_status'    => 'unassigned',
        'offered_at'           => '',
        'response_deadline'    => '',
        'accepted_at'          => '',
        'declined_at'          => '',
        'assigned_by'          => 0,
        'declined_reason'      => '',
        'previous_researcher_id' => 0,
    ];

    if (!function_exists('get_field')) {
        return $defaults;
    }

    $block = get_field('brief_assignment', $request_id);
    if (!is_array($block)) {
        return $defaults;
    }

    return array_merge($defaults, $block);
}

/**
 * Persist assignment block on a brief.
 *
 * @param array<string, mixed> $data
 */
function tav_save_brief_assignment(int $request_id, array $data): void
{
    $current = tav_get_brief_assignment($request_id);
    $merged  = array_merge($current, $data);

    if (function_exists('update_field')) {
        update_field('brief_assignment', $merged, $request_id);
    }
}

/**
 * Add business hours to a timestamp (Mon–Fri, 09:00–17:00 local).
 */
function tav_add_business_hours(int $start_ts, int $hours): int
{
    $remaining = max(0, $hours);
    $cursor    = $start_ts;

    while ($remaining > 0) {
        $cursor += HOUR_IN_SECONDS;
        $dow = (int) gmdate('N', $cursor + (int) (get_option('gmt_offset') * HOUR_IN_SECONDS));
        if ($dow >= 6) {
            continue;
        }
        --$remaining;
    }

    return $cursor;
}

/**
 * Offer a brief to a researcher (starts accept/decline clock).
 */
function tav_offer_brief_to_researcher(int $request_id, int $researcher_id, int $backup_id = 0, ?int $assigned_by = null): bool|WP_Error
{
    if ($request_id <= 0 || $researcher_id <= 0) {
        return new WP_Error('invalid_assignment', __('Invalid brief or researcher.', 'the-admin-vault'));
    }

    if (function_exists('ccc_brief_payment_allows_assignment') && !ccc_brief_payment_allows_assignment($request_id)) {
        return new WP_Error('payment_gate', __('Brief cannot be assigned until payment is received or invoiced.', 'the-admin-vault'));
    }

    $researcher = get_user_by('id', $researcher_id);
    if (!$researcher || !in_array('vs_researcher', (array) $researcher->roles, true)) {
        if (!user_can($researcher_id, 'administrator')) {
            return new WP_Error('invalid_researcher', __('Selected user is not a researcher.', 'the-admin-vault'));
        }
    }

    $now       = time();
    $deadline  = tav_add_business_hours($now, TAV_ASSIGNMENT_RESPONSE_HOURS);
    $assigned  = $assigned_by ?? get_current_user_id();

    tav_save_brief_assignment($request_id, [
        'researcher_id'        => $researcher_id,
        'backup_researcher_id' => max(0, $backup_id),
        'assignment_status'    => 'pending_acceptance',
        'offered_at'           => gmdate('Y-m-d H:i:s', $now),
        'response_deadline'    => gmdate('Y-m-d H:i:s', $deadline),
        'accepted_at'          => '',
        'declined_at'          => '',
        'assigned_by'          => $assigned,
        'declined_reason'      => '',
    ]);

    if (function_exists('ccc_set_request_status')) {
        ccc_set_request_status($request_id, 'assigned');
    } else {
        update_post_meta($request_id, 'status', 'assigned');
        if (function_exists('update_field')) {
            update_field('status', 'assigned', $request_id);
        }
    }

    tav_send_assignment_offer_email($request_id, $researcher_id);

    return true;
}

/**
 * Researcher accepts an offered brief.
 */
function tav_accept_brief_assignment(int $request_id, int $user_id): bool|WP_Error
{
    $assignment = tav_get_brief_assignment($request_id);
    if ((int) ($assignment['researcher_id'] ?? 0) !== $user_id) {
        return new WP_Error('not_assignee', __('You are not the assigned researcher for this brief.', 'the-admin-vault'));
    }

    if (($assignment['assignment_status'] ?? '') !== 'pending_acceptance') {
        return new WP_Error('invalid_state', __('This assignment is not awaiting acceptance.', 'the-admin-vault'));
    }

    tav_save_brief_assignment($request_id, [
        'assignment_status' => 'accepted',
        'accepted_at'       => gmdate('Y-m-d H:i:s'),
    ]);

    if (function_exists('ccc_set_request_status')) {
        ccc_set_request_status($request_id, 'screening');
    } else {
        update_post_meta($request_id, 'status', 'screening');
        if (function_exists('update_field')) {
            update_field('status', 'screening', $request_id);
        }
    }

    return true;
}

/**
 * Researcher declines — rolls to backup when configured.
 */
function tav_decline_brief_assignment(int $request_id, int $user_id, string $reason = ''): bool|WP_Error
{
    $assignment = tav_get_brief_assignment($request_id);
    if ((int) ($assignment['researcher_id'] ?? 0) !== $user_id) {
        return new WP_Error('not_assignee', __('You are not the assigned researcher for this brief.', 'the-admin-vault'));
    }

    if (($assignment['assignment_status'] ?? '') !== 'pending_acceptance') {
        return new WP_Error('invalid_state', __('This assignment is not awaiting acceptance.', 'the-admin-vault'));
    }

    $backup_id = (int) ($assignment['backup_researcher_id'] ?? 0);
    $now       = gmdate('Y-m-d H:i:s');

    if ($backup_id > 0) {
        $deadline = tav_add_business_hours(time(), TAV_ASSIGNMENT_RESPONSE_HOURS);
        tav_save_brief_assignment($request_id, [
            'previous_researcher_id' => $user_id,
            'researcher_id'          => $backup_id,
            'backup_researcher_id'   => 0,
            'assignment_status'      => 'pending_acceptance',
            'offered_at'             => $now,
            'response_deadline'      => gmdate('Y-m-d H:i:s', $deadline),
            'declined_at'            => $now,
            'declined_reason'        => sanitize_textarea_field($reason),
        ]);

        tav_send_assignment_offer_email($request_id, $backup_id);

        return true;
    }

    tav_save_brief_assignment($request_id, [
        'assignment_status' => 'declined',
        'declined_at'       => $now,
        'declined_reason'   => sanitize_textarea_field($reason),
    ]);

    return true;
}

/**
 * Briefs offered to or accepted by a researcher.
 *
 * @return WP_Post[]
 */
function tav_get_researcher_assignment_requests(int $user_id, string $filter = 'active'): array
{
    if ($user_id <= 0) {
        return [];
    }

    $filter = sanitize_key($filter);
    if ($filter === 'all') {
        // no extra filter
    } elseif ($filter === 'pending') {
        // handled in loop
    }

    $all = get_posts([
        'post_type'      => 'request',
        'post_status'    => 'publish',
        'posts_per_page' => 100,
        'orderby'        => 'modified',
        'order'          => 'DESC',
    ]);

    $matched = [];
    foreach ($all as $post) {
        $assignment = tav_get_brief_assignment($post->ID);
        if ((int) ($assignment['researcher_id'] ?? 0) !== $user_id) {
            continue;
        }

        $status = (string) ($assignment['assignment_status'] ?? 'unassigned');
        if ($filter === 'pending' && $status !== 'pending_acceptance') {
            continue;
        }
        if ($filter === 'active' && !in_array($status, ['pending_acceptance', 'accepted'], true)) {
            continue;
        }
        if ($filter === 'all') {
            // include all assignment states for this researcher
        }

        $matched[] = $post;
    }

    return $matched;
}

/**
 * Researcher declared capacity (max concurrent briefs).
 */
function tav_get_researcher_capacity(int $user_id): int
{
    $cap = (int) get_user_meta($user_id, 'vs_researcher_capacity', true);

    return $cap > 0 ? $cap : 2;
}

/**
 * Update researcher capacity declaration.
 */
function tav_set_researcher_capacity(int $user_id, int $capacity): void
{
    update_user_meta($user_id, 'vs_researcher_capacity', max(1, min(10, $capacity)));
}

/**
 * Date a researcher has declared themselves unavailable until (§8), or ''.
 */
function tav_get_researcher_unavailable_until(int $user_id): string
{
    return (string) get_user_meta($user_id, 'vs_researcher_unavailable_until', true);
}

/**
 * Store the unavailable-until declaration. An empty or past date clears it.
 */
function tav_set_researcher_unavailable_until(int $user_id, string $date): void
{
    $date = trim($date);

    if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < current_time('Y-m-d')) {
        delete_user_meta($user_id, 'vs_researcher_unavailable_until');
        return;
    }

    update_user_meta($user_id, 'vs_researcher_unavailable_until', $date);
}

/**
 * Whether a researcher is currently declared unavailable.
 *
 * §8 makes capacity a rolling declaration — "2 briefs this week" or
 * "unavailable until the 12th" — so assignment has to respect both halves.
 */
function tav_researcher_is_unavailable(int $user_id): bool
{
    $until = tav_get_researcher_unavailable_until($user_id);

    return $until !== '' && $until >= current_time('Y-m-d');
}

/**
 * Whether the current user may open the brief workspace for a request.
 */
function tav_user_can_access_brief_workspace(int $request_id, ?WP_User $user = null): bool
{
    $user = $user ?? wp_get_current_user();
    if (!$user->exists()) {
        return false;
    }

    if (user_can($user, 'administrator') || in_array('vs_reviewer', (array) $user->roles, true)) {
        return true;
    }

    if (in_array('vs_researcher', (array) $user->roles, true)) {
        $assignment = tav_get_brief_assignment($request_id);

        return (int) ($assignment['researcher_id'] ?? 0) === (int) $user->ID
            && ($assignment['assignment_status'] ?? '') === 'accepted';
    }

    return user_can($user, 'vs_view_all_briefs');
}

/**
 * Researchers available for brief assignment (id => display label).
 *
 * @return array<int, string>
 */
function tav_get_researcher_user_choices(): array
{
    $users = get_users([
        'role__in' => ['vs_researcher', 'administrator'],
        'orderby'  => 'display_name',
        'order'    => 'ASC',
    ]);

    $choices = [];
    foreach ($users as $user) {
        if (!$user instanceof WP_User) {
            continue;
        }
        $label = $user->display_name ?: $user->user_login;
        if (in_array('vs_researcher', (array) $user->roles, true)) {
            $cap = tav_get_researcher_capacity((int) $user->ID);
            $label .= sprintf(' (%s: %d)', __('capacity', 'the-admin-vault'), $cap);

            // Surfaced rather than filtered out — an admin may still need to
            // assign someone who is away, but should not do it unknowingly.
            if (tav_researcher_is_unavailable((int) $user->ID)) {
                $label .= sprintf(
                    ' — %s',
                    sprintf(
                        /* translators: %s: date the researcher is unavailable until */
                        __('unavailable until %s', 'the-admin-vault'),
                        tav_get_researcher_unavailable_until((int) $user->ID)
                    )
                );
            }
        }
        $choices[(int) $user->ID] = $label;
    }

    return $choices;
}

/**
 * Whether an admin may offer this brief to a researcher from the portal.
 */
function tav_brief_can_offer_researcher(int $request_id): bool
{
    if ($request_id <= 0 || !tav_user_can('vs_assign_researchers')) {
        return false;
    }

    if (function_exists('ccc_brief_payment_allows_assignment') && !ccc_brief_payment_allows_assignment($request_id)) {
        return false;
    }

    $assignment = tav_get_brief_assignment($request_id);
    $status     = (string) ($assignment['assignment_status'] ?? 'unassigned');

    return in_array($status, ['unassigned', 'declined', ''], true);
}

/**
 * Default copy for assignment-offer emails (editable via wp_options later).
 *
 * @return array{subject: string, body: string}
 */
function tav_get_assignment_offer_email_defaults(): array
{
    return [
        'subject' => __('New brief assignment — respond within 4 business hours', 'the-admin-vault'),
        'body'    => "Hi {{researcher_name}},\n\n"
            . "You have been offered a new brief to screen and clear.\n\n"
            . "Brief: {{project_name}} (ID: {{request_id}})\n"
            . "Please accept or decline by: {{response_deadline}}\n\n"
            . "Open My Assignments: {{assignments_url}}\n\n"
            . "— Verified Storytellers",
    ];
}

/**
 * Notify the researcher that a brief was offered to them.
 */
function tav_send_assignment_offer_email(int $request_id, int $researcher_id): bool
{
    if ($request_id <= 0 || $researcher_id <= 0) {
        return false;
    }

    $researcher = get_user_by('id', $researcher_id);
    if (!$researcher instanceof WP_User || $researcher->user_email === '') {
        return false;
    }

    $assignment = tav_get_brief_assignment($request_id);
    $defaults   = tav_get_assignment_offer_email_defaults();
    $subject    = get_option('tav_email_assignment_subject', $defaults['subject']);
    $body       = get_option('tav_email_assignment_body', $defaults['body']);

    $project_name = function_exists('ccc_get_request_display_name')
        ? ccc_get_request_display_name($request_id)
        : get_the_title($request_id);

    $deadline = (string) ($assignment['response_deadline'] ?? '');
    if ($deadline !== '') {
        $deadline = wp_date(get_option('date_format') . ' ' . get_option('time_format'), strtotime($deadline . ' UTC'));
    }

    $assignments_url = function_exists('tav_get_dashboard_view_url')
        ? tav_get_dashboard_view_url('my-assignments')
        : admin_url('admin.php?page=tav-dashboard&view=my-assignments');

    $replacements = [
        '{{researcher_name}}'   => $researcher->display_name ?: $researcher->user_login,
        '{{project_name}}'      => $project_name,
        '{{request_id}}'        => (string) $request_id,
        '{{response_deadline}}' => $deadline !== '' ? $deadline : __('see My Assignments', 'the-admin-vault'),
        '{{assignments_url}}'   => $assignments_url,
    ];

    $subject = str_replace(array_keys($replacements), array_values($replacements), $subject);
    $body    = str_replace(array_keys($replacements), array_values($replacements), $body);

    return (bool) wp_mail($researcher->user_email, $subject, $body);
}
