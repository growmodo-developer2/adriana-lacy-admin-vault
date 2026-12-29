<?php
/**
 * Roles & permissions matrix — Build Spec §4 (UI shell).
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

if (!tav_user_can('vs_access_operator_portal')) {
    echo '<div class="tav-notice tav-notice-error"><p>' . esc_html__('You do not have permission to view roles.', 'the-admin-vault') . '</p></div>';
    return;
}

$rows = function_exists('tav_get_roles_matrix_rows') ? tav_get_roles_matrix_rows() : [];
$roles = [
    'admin'      => __('Admin', 'the-admin-vault'),
    'reviewer'   => __('Reviewer / QA', 'the-admin-vault'),
    'researcher' => __('Researcher', 'the-admin-vault'),
    'client'     => __('Client user', 'the-admin-vault'),
];
?>

<div class="tav-page-header">
    <div>
        <h1 class="tav-page-title"><?php esc_html_e('Roles & Permissions', 'the-admin-vault'); ?></h1>
        <p class="tav-page-subtitle"><?php esc_html_e('Access rules per role — researchers gather evidence; reviewers grant clearance.', 'the-admin-vault'); ?></p>
    </div>
</div>

<div class="tav-card" style="margin-bottom: 1.5rem;">
    <h2 class="tav-card-title"><?php esc_html_e('Who can sign in', 'the-admin-vault'); ?></h2>
    <ul class="tav-role-list">
        <li><strong><?php esc_html_e('Administrator', 'the-admin-vault'); ?></strong> — <?php esc_html_e('Full admin access', 'the-admin-vault'); ?></li>
        <li><strong><?php esc_html_e('Reviewer / QA', 'the-admin-vault'); ?></strong> — <?php esc_html_e('Pass or return clearance', 'the-admin-vault'); ?></li>
        <li><strong><?php esc_html_e('Researcher', 'the-admin-vault'); ?></strong> — <?php esc_html_e('Assignments, workspace, and roster search (no bulk export)', 'the-admin-vault'); ?></li>
        <li><strong><?php esc_html_e('Client', 'the-admin-vault'); ?></strong> — <?php esc_html_e('Own briefs, ranked selection, and cleared delivery', 'the-admin-vault'); ?></li>
    </ul>
</div>

<div class="tav-table-wrap">
    <table class="tav-table tav-roles-matrix">
        <thead>
            <tr>
                <th><?php esc_html_e('Capability', 'the-admin-vault'); ?></th>
                <?php foreach ($roles as $label) : ?>
                    <th><?php echo esc_html($label); ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row) : ?>
                <tr>
                    <td><?php echo esc_html($row['capability']); ?></td>
                    <td><?php echo esc_html($row['admin']); ?></td>
                    <td><?php echo esc_html($row['reviewer']); ?></td>
                    <td><?php echo esc_html($row['researcher']); ?></td>
                    <td><?php echo esc_html($row['client']); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="tav-card tav-rules-callout" style="margin-top: 1.5rem;">
    <h3><?php esc_html_e('Two rules', 'the-admin-vault'); ?></h3>
    <ol>
        <li><?php esc_html_e('Researchers can search but not extract — roster access without bulk export or other clients’ findings.', 'the-admin-vault'); ?></li>
        <li><?php esc_html_e('Researchers gather evidence; a named reviewer makes the clearance call. No path for a researcher to mark cleared.', 'the-admin-vault'); ?></li>
    </ol>
</div>
