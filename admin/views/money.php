<?php
/**
 * Money dashboard — Build Spec §8.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

if (!tav_user_can('vs_manage_billing')) {
    echo '<div class="tav-notice tav-notice-error"><p>' . esc_html__('You do not have permission to view money.', 'the-admin-vault') . '</p></div>';
    return;
}

$stats  = function_exists('tav_get_money_dashboard_stats') ? tav_get_money_dashboard_stats() : [];
$ageing = function_exists('tav_get_money_ageing_rows') ? tav_get_money_ageing_rows() : [];
?>

<div class="tav-page-header">
    <div>
        <h1 class="tav-page-title"><?php esc_html_e('Money', 'the-admin-vault'); ?></h1>
        <p class="tav-page-subtitle"><?php esc_html_e('Booked, awaiting payment, invoiced outstanding, and collected revenue.', 'the-admin-vault'); ?></p>
    </div>
</div>

<div class="tav-stats-grid" style="margin-bottom: 1.5rem;">
    <?php foreach ([
        'booked_month'  => __('Booked this month', 'the-admin-vault'),
        'awaiting'      => __('Awaiting payment', 'the-admin-vault'),
        'invoiced'      => __('Invoiced outstanding', 'the-admin-vault'),
        'collected'     => __('Collected to date', 'the-admin-vault'),
        'avg_per_brief' => __('Avg value per brief', 'the-admin-vault'),
    ] as $key => $label) : ?>
        <div class="tav-stat-card">
            <div class="tav-stat-value"><?php echo esc_html($stats[$key] ?? '—'); ?></div>
            <div class="tav-stat-label"><?php echo esc_html($label); ?></div>
        </div>
    <?php endforeach; ?>
</div>

<section class="tav-card">
    <h2 class="tav-card-title"><?php esc_html_e('Awaiting payment — ageing buckets', 'the-admin-vault'); ?></h2>
    <?php if (empty($ageing)) : ?>
        <div class="tav-empty-state"><p><?php esc_html_e('No outstanding payments in the ageing buckets.', 'the-admin-vault'); ?></p></div>
    <?php else : ?>
        <div class="tav-table-wrap">
            <table class="tav-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Client', 'the-admin-vault'); ?></th>
                        <th><?php esc_html_e('Brief', 'the-admin-vault'); ?></th>
                        <th><?php esc_html_e('Amount', 'the-admin-vault'); ?></th>
                        <th><?php esc_html_e('Ageing', 'the-admin-vault'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ageing as $row) : ?>
                        <tr>
                            <td><?php echo esc_html($row['client'] !== '' ? $row['client'] : '—'); ?></td>
                            <td><?php echo esc_html($row['brief']); ?></td>
                            <td><?php echo esc_html($row['amount']); ?></td>
                            <td><span class="tav-payment-pill tav-payment-outstanding"><?php echo esc_html($row['bucket']); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
