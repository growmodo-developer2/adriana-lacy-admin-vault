<?php
/**
 * Money dashboard — Build Spec §8 (UI shell).
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

if (!current_user_can('edit_storytellers')) {
    echo '<div class="tav-notice tav-notice-error"><p>' . esc_html__('You do not have permission to view money.', 'the-admin-vault') . '</p></div>';
    return;
}

$stats = [
    'booked_month'    => '$28,400',
    'awaiting'        => '$6,200',
    'invoiced'        => '$12,800',
    'collected'       => '$184,500',
    'avg_per_brief'   => '$3,150',
];

$ageing = [
    ['client' => 'Globex', 'brief' => 'Annual Report', 'amount' => '$4,200', 'bucket' => '0–30 days'],
    ['client' => 'Northwind', 'brief' => 'Policy Brief', 'amount' => '$2,000', 'bucket' => '31–60 days'],
];
?>

<div class="tav-page-header">
    <div>
        <h1 class="tav-page-title"><?php esc_html_e('Money', 'the-admin-vault'); ?></h1>
        <p class="tav-page-subtitle"><?php esc_html_e('Booked, awaiting payment, invoiced outstanding, and collected revenue.', 'the-admin-vault'); ?></p>
    </div>
</div>

<?php tav_render_ui_shell_notice('§8 Money'); ?>

<div class="tav-stats-grid" style="margin-bottom: 1.5rem;">
    <?php foreach ([
        'booked_month'  => __('Booked this month', 'the-admin-vault'),
        'awaiting'      => __('Awaiting payment', 'the-admin-vault'),
        'invoiced'      => __('Invoiced outstanding', 'the-admin-vault'),
        'collected'     => __('Collected to date', 'the-admin-vault'),
        'avg_per_brief' => __('Avg value per brief', 'the-admin-vault'),
    ] as $key => $label) : ?>
        <div class="tav-stat-card">
            <div class="tav-stat-value"><?php echo esc_html($stats[$key]); ?></div>
            <div class="tav-stat-label"><?php echo esc_html($label); ?></div>
        </div>
    <?php endforeach; ?>
</div>

<section class="tav-card">
    <h2 class="tav-card-title"><?php esc_html_e('Awaiting payment — ageing buckets', 'the-admin-vault'); ?></h2>
    <div class="tav-table-wrap">
        <table class="tav-table">
            <thead>
                <tr>
                    <th><?php esc_html_e('Client', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Brief', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Amount', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Ageing', 'the-admin-vault'); ?></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ageing as $row) : ?>
                    <tr>
                        <td><?php echo esc_html($row['client']); ?></td>
                        <td><?php echo esc_html($row['brief']); ?></td>
                        <td><?php echo esc_html($row['amount']); ?></td>
                        <td><span class="tav-payment-pill tav-payment-outstanding"><?php echo esc_html($row['bucket']); ?></span></td>
                        <td><button type="button" class="tav-btn tav-btn-secondary tav-btn-sm" disabled><?php esc_html_e('Send reminder', 'the-admin-vault'); ?></button></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
