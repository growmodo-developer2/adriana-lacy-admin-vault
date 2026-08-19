<?php
/**
 * Researcher load view — Build Spec §8 (UI shell).
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

if (!current_user_can('edit_storytellers')) {
    echo '<div class="tav-notice tav-notice-error"><p>' . esc_html__('You do not have permission to view researcher load.', 'the-admin-vault') . '</p></div>';
    return;
}

$researchers = [
    [
        'name'       => 'Alex Researcher',
        'capacity'   => 2,
        'active'     => 2,
        'pending'    => 1,
        'avg_screen' => '2.1d',
        'avg_clear'  => '3.8d',
        'qa_returns' => '4%',
        'status'     => 'at_capacity',
    ],
    [
        'name'       => 'Sam Researcher',
        'capacity'   => 3,
        'active'     => 1,
        'pending'    => 0,
        'avg_screen' => '1.8d',
        'avg_clear'  => '4.2d',
        'qa_returns' => '8%',
        'status'     => 'available',
    ],
    [
        'name'       => 'Jordan Researcher',
        'capacity'   => 2,
        'active'     => 0,
        'pending'    => 0,
        'avg_screen' => '—',
        'avg_clear'  => '—',
        'qa_returns' => '—',
        'status'     => 'unavailable',
    ],
];
?>

<div class="tav-page-header">
    <div>
        <h1 class="tav-page-title"><?php esc_html_e('Researchers', 'the-admin-vault'); ?></h1>
        <p class="tav-page-subtitle"><?php esc_html_e('Assignments, capacity vs load, turnaround per stage, QA return rate.', 'the-admin-vault'); ?></p>
    </div>
</div>

<?php tav_render_ui_shell_notice('§8 Researcher load'); ?>

<div class="tav-table-wrap">
    <table class="tav-table tav-researchers-table">
        <thead>
            <tr>
                <th><?php esc_html_e('Researcher', 'the-admin-vault'); ?></th>
                <th><?php esc_html_e('Declared capacity', 'the-admin-vault'); ?></th>
                <th><?php esc_html_e('Active briefs', 'the-admin-vault'); ?></th>
                <th><?php esc_html_e('Pending offers', 'the-admin-vault'); ?></th>
                <th><?php esc_html_e('Avg screening', 'the-admin-vault'); ?></th>
                <th><?php esc_html_e('Avg clearance', 'the-admin-vault'); ?></th>
                <th><?php esc_html_e('QA return rate', 'the-admin-vault'); ?></th>
                <th><?php esc_html_e('Availability', 'the-admin-vault'); ?></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($researchers as $r) :
                $badge = match ($r['status']) {
                    'at_capacity' => 'warning',
                    'unavailable' => 'default',
                    default       => 'success',
                };
                $label = match ($r['status']) {
                    'at_capacity' => __('At capacity', 'the-admin-vault'),
                    'unavailable' => __('Unavailable', 'the-admin-vault'),
                    default       => __('Available', 'the-admin-vault'),
                };
                ?>
                <tr>
                    <td><strong><?php echo esc_html($r['name']); ?></strong></td>
                    <td><?php echo esc_html((string) $r['capacity']); ?></td>
                    <td><?php echo esc_html((string) $r['active']); ?></td>
                    <td><?php echo esc_html((string) $r['pending']); ?></td>
                    <td><?php echo esc_html($r['avg_screen']); ?></td>
                    <td><?php echo esc_html($r['avg_clear']); ?></td>
                    <td><?php echo esc_html($r['qa_returns']); ?></td>
                    <td><span class="tav-status-pill tav-status-<?php echo esc_attr($badge); ?>"><?php echo esc_html($label); ?></span></td>
                    <td>
                        <a href="<?php echo esc_url(tav_get_dashboard_view_url('my-assignments')); ?>" class="tav-btn tav-btn-secondary tav-btn-sm"><?php esc_html_e('Assignments', 'the-admin-vault'); ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
