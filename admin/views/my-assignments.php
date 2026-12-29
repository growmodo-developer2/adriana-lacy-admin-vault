<?php
/**
 * Researcher — My Assignments (P1).
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

$user_id  = get_current_user_id();
$filter   = sanitize_key($_GET['assignment_filter'] ?? 'active');
$capacity = tav_get_researcher_capacity($user_id);

if (isset($_POST['tav_capacity_nonce']) && wp_verify_nonce($_POST['tav_capacity_nonce'], 'tav_save_capacity')) {
    $new_cap = isset($_POST['vs_researcher_capacity']) ? (int) $_POST['vs_researcher_capacity'] : 2;
    tav_set_researcher_capacity($user_id, $new_cap);
    tav_set_researcher_unavailable_until($user_id, (string) ($_POST['vs_researcher_unavailable_until'] ?? ''));
    $capacity = tav_get_researcher_capacity($user_id);
    $capacity_saved = true;
}

$unavailable_until = tav_get_researcher_unavailable_until($user_id);

$assignments = tav_get_researcher_assignment_requests($user_id, $filter);
$status_defs = function_exists('tav_get_assignment_status_choices') ? tav_get_assignment_status_choices() : [];
?>

<div class="tav-page-header">
    <div>
        <h1 class="tav-page-title"><?php esc_html_e('My Assignments', 'the-admin-vault'); ?></h1>
        <p class="tav-page-subtitle"><?php esc_html_e('Briefs offered to you for screening and clearance work.', 'the-admin-vault'); ?></p>
    </div>
</div>

<?php if (!empty($capacity_saved)) : ?>
    <div class="tav-notice tav-notice-success"><?php esc_html_e('Capacity updated.', 'the-admin-vault'); ?></div>
<?php endif; ?>

<div class="tav-card tav-card--compact tav-ux-capacity" style="margin-bottom: 1.5rem;">
    <h2 class="tav-card-title"><?php esc_html_e('Capacity', 'the-admin-vault'); ?></h2>
    <form method="post" class="tav-ux-capacity-form">
        <?php wp_nonce_field('tav_save_capacity', 'tav_capacity_nonce'); ?>
        <input type="hidden" name="view" value="my-assignments">
        <div class="tav-ux-capacity-field">
            <label for="vs_researcher_capacity"><?php esc_html_e('Concurrent briefs I can take', 'the-admin-vault'); ?></label>
            <input type="number" id="vs_researcher_capacity" name="vs_researcher_capacity" min="1" max="10" value="<?php echo esc_attr((string) $capacity); ?>">
        </div>
        <div class="tav-ux-capacity-field">
            <label for="vs_researcher_unavailable_until"><?php esc_html_e('Unavailable until (optional)', 'the-admin-vault'); ?></label>
            <input type="date" id="vs_researcher_unavailable_until" name="vs_researcher_unavailable_until" value="<?php echo esc_attr($unavailable_until); ?>">
        </div>
        <div class="tav-ux-capacity-field tav-ux-capacity-save">
            <button type="submit" class="tav-btn tav-btn-secondary"><?php esc_html_e('Save', 'the-admin-vault'); ?></button>
        </div>
    </form>
    <?php if (tav_researcher_is_unavailable($user_id)) : ?>
        <p class="tav-text-muted">
            <?php printf(
                /* translators: %s: date */
                esc_html__('You are shown as unavailable until %s. Clear the date to take assignments again.', 'the-admin-vault'),
                esc_html($unavailable_until)
            ); ?>
        </p>
    <?php endif; ?>
</div>

<div class="tav-filter-tabs" style="margin-bottom: 1rem;">
    <?php
    foreach ([
        'active'  => __('Active', 'the-admin-vault'),
        'pending' => __('Awaiting Response', 'the-admin-vault'),
        'all'     => __('All', 'the-admin-vault'),
    ] as $key => $label) :
        $url = tav_get_dashboard_view_url('my-assignments', ['assignment_filter' => $key]);
        ?>
        <a href="<?php echo esc_url($url); ?>" class="tav-filter-tab <?php echo $filter === $key ? 'is-active' : ''; ?>"><?php echo esc_html($label); ?></a>
    <?php endforeach; ?>
</div>

<?php if (empty($assignments)) : ?>
    <div class="tav-empty-state">
        <p><?php esc_html_e('No assignments in this view yet.', 'the-admin-vault'); ?></p>
    </div>
<?php else : ?>
    <div class="tav-table-wrap">
        <table class="tav-table">
            <thead>
                <tr>
                    <th><?php esc_html_e('Brief', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Status', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Assignment', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Response By', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Actions', 'the-admin-vault'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($assignments as $req) :
                    $req_id     = $req->ID;
                    $assignment = tav_get_brief_assignment($req_id);
                    $a_status   = (string) ($assignment['assignment_status'] ?? 'unassigned');
                    $brief_status = function_exists('ccc_get_request_status') ? ccc_get_request_status($req_id) : '';
                    $display    = function_exists('ccc_get_brief_status_display')
                        ? ccc_get_brief_status_display($brief_status)
                        : ['label' => $brief_status, 'badge' => 'default'];
                    $deadline   = (string) ($assignment['response_deadline'] ?? '');
                    $workspace_url = tav_get_dashboard_view_url('brief-workspace', ['request_id' => $req_id]);
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo esc_html(function_exists('ccc_get_request_display_name') ? ccc_get_request_display_name($req_id) : get_the_title($req_id)); ?></strong>
                            <div class="tav-text-muted">#<?php echo esc_html((string) $req_id); ?></div>
                        </td>
                        <td><span class="tav-status-pill tav-status-<?php echo esc_attr($display['badge']); ?>"><?php echo esc_html($display['label']); ?></span></td>
                        <td><?php echo esc_html($status_defs[$a_status] ?? $a_status); ?></td>
                        <td><?php echo $deadline !== '' ? esc_html($deadline) : '—'; ?></td>
                        <td class="tav-table-actions">
                            <?php if ($a_status === 'pending_acceptance') : ?>
                                <form method="post" class="tav-inline-form" style="display:inline;">
                                    <?php wp_nonce_field('tav_assignment_action', 'tav_assignment_nonce'); ?>
                                    <input type="hidden" name="view" value="my-assignments">
                                    <input type="hidden" name="tav_assignment_action" value="accept">
                                    <input type="hidden" name="request_id" value="<?php echo esc_attr((string) $req_id); ?>">
                                    <button type="submit" class="tav-btn tav-btn-primary tav-btn-sm"><?php esc_html_e('Accept', 'the-admin-vault'); ?></button>
                                </form>
                                <form method="post" class="tav-inline-form" style="display:inline;">
                                    <?php wp_nonce_field('tav_assignment_action', 'tav_assignment_nonce'); ?>
                                    <input type="hidden" name="view" value="my-assignments">
                                    <input type="hidden" name="tav_assignment_action" value="decline">
                                    <input type="hidden" name="request_id" value="<?php echo esc_attr((string) $req_id); ?>">
                                    <button type="submit" class="tav-btn tav-btn-secondary tav-btn-sm"><?php esc_html_e('Decline', 'the-admin-vault'); ?></button>
                                </form>
                            <?php elseif ($a_status === 'accepted') : ?>
                                <a href="<?php echo esc_url($workspace_url); ?>" class="tav-btn tav-btn-primary tav-btn-sm"><?php esc_html_e('Open Workspace', 'the-admin-vault'); ?></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
