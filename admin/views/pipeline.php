<?php
/**
 * Pipeline board view — P1 Phase 3.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

if (!current_user_can('edit_storytellers') && !(function_exists('tav_user_is_reviewer') && tav_user_is_reviewer())) {
    echo '<div class="tav-notice tav-notice-error"><p>' . esc_html__('You do not have permission to view the pipeline.', 'the-admin-vault') . '</p></div>';
    return;
}

$briefs = function_exists('ccc_get_pipeline_brief_posts') ? ccc_get_pipeline_brief_posts(150) : [];
$overdue_count = 0;
foreach ($briefs as $b) {
    if (function_exists('ccc_brief_is_stage_overdue') && ccc_brief_is_stage_overdue($b->ID)) {
        ++$overdue_count;
    }
}
?>

<div class="tav-page-header">
    <div>
        <h1 class="tav-page-title"><?php esc_html_e('Pipeline Board', 'the-admin-vault'); ?></h1>
        <p class="tav-page-subtitle">
            <?php esc_html_e('Active briefs with stage due dates and SLA tracking.', 'the-admin-vault'); ?>
            <?php if ($overdue_count > 0) : ?>
                &middot; <span class="tav-pipeline-overdue-summary"><?php printf(esc_html__('%d overdue', 'the-admin-vault'), $overdue_count); ?></span>
            <?php endif; ?>
        </p>
    </div>
</div>

<?php if (empty($briefs)) : ?>
    <div class="tav-empty-state">
        <p><?php esc_html_e('No active briefs in the pipeline.', 'the-admin-vault'); ?></p>
    </div>
<?php else : ?>
    <div class="tav-table-wrap tav-pipeline-table-wrap">
        <table class="tav-table tav-pipeline-table">
            <thead>
                <tr>
                    <th><?php esc_html_e('Brief', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Client', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Status', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Researcher', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Backup', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Submitted', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Stage due', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Days in status', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Amount', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Payment', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Actions', 'the-admin-vault'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($briefs as $post) :
                    $req_id = $post->ID;
                    $status = function_exists('ccc_get_request_status') ? ccc_get_request_status($req_id) : '';
                    if ((string) get_post_meta($req_id, 'stage_due', true) === '' && $status !== '' && function_exists('ccc_sync_brief_sla_meta')) {
                        ccc_sync_brief_sla_meta($req_id, $status);
                    }
                    $display = function_exists('ccc_get_brief_status_display')
                        ? ccc_get_brief_status_display($status)
                        : ['label' => $status, 'badge' => 'default'];
                    $assignment = function_exists('tav_get_brief_assignment') ? tav_get_brief_assignment($req_id) : [];
                    $researcher_id = (int) ($assignment['researcher_id'] ?? 0);
                    $backup_id = (int) ($assignment['backup_researcher_id'] ?? 0);
                    $researcher_name = $researcher_id > 0 ? (get_userdata($researcher_id)->display_name ?? ('#' . $researcher_id)) : '—';
                    $backup_name = $backup_id > 0 ? (get_userdata($backup_id)->display_name ?? ('#' . $backup_id)) : '—';
                    $title = function_exists('ccc_get_request_display_name')
                        ? ccc_get_request_display_name($req_id)
                        : get_the_title($req_id);
                    $client_id = (int) get_post_field('post_author', $req_id);
                    $client_name = get_the_author_meta('display_name', $client_id) ?: '—';
                    $submitted = get_the_date('Y-m-d', $req_id);
                    $stage_due = function_exists('ccc_get_brief_stage_due_display') ? ccc_get_brief_stage_due_display($req_id) : '—';
                    $days_in = function_exists('ccc_get_brief_days_in_status') ? ccc_get_brief_days_in_status($req_id) : 0;
                    $is_overdue = function_exists('ccc_brief_is_stage_overdue') && ccc_brief_is_stage_overdue($req_id);
                    $is_paused = (bool) get_post_meta($req_id, 'sla_paused', true);
                    $payment = function_exists('ccc_get_brief_payment_display') ? ccc_get_brief_payment_display($req_id) : ['label' => '—', 'state' => 'unknown'];
                    $amount = function_exists('ccc_get_brief_amount_display') ? ccc_get_brief_amount_display($req_id) : '—';
                    $row_class = $is_overdue ? 'tav-pipeline-row--overdue' : '';
                    $workspace_url = tav_get_dashboard_view_url('brief-workspace', ['request_id' => $req_id]);
                    ?>
                    <tr class="<?php echo esc_attr($row_class); ?>">
                        <td>
                            <strong><?php echo esc_html($title); ?></strong>
                            <div class="tav-text-muted">#<?php echo esc_html((string) $req_id); ?></div>
                            <?php if ($is_overdue) : ?>
                                <span class="tav-pipeline-overdue-badge"><?php esc_html_e('Overdue', 'the-admin-vault'); ?></span>
                            <?php elseif ($is_paused) : ?>
                                <span class="tav-pipeline-paused-badge"><?php esc_html_e('Client window', 'the-admin-vault'); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html($client_name); ?></td>
                        <td><span class="tav-status-pill tav-status-<?php echo esc_attr($display['badge']); ?>"><?php echo esc_html($display['label']); ?></span></td>
                        <td><?php echo esc_html($researcher_name); ?></td>
                        <td><?php echo esc_html($backup_name); ?></td>
                        <td><?php echo esc_html($submitted); ?></td>
                        <td><?php echo esc_html($stage_due); ?></td>
                        <td><?php echo esc_html((string) $days_in); ?></td>
                        <td><?php echo esc_html($amount); ?></td>
                        <td><span class="tav-payment-pill tav-payment-<?php echo esc_attr($payment['state']); ?>"><?php echo esc_html($payment['label']); ?></span></td>
                        <td class="tav-table-actions">
                            <a href="<?php echo esc_url(tav_get_dashboard_view_url('requests')); ?>" class="tav-btn tav-btn-secondary tav-btn-sm"><?php esc_html_e('Requests', 'the-admin-vault'); ?></a>
                            <?php if (($assignment['assignment_status'] ?? '') === 'accepted') : ?>
                                <a href="<?php echo esc_url($workspace_url); ?>" class="tav-btn tav-btn-primary tav-btn-sm"><?php esc_html_e('Workspace', 'the-admin-vault'); ?></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
