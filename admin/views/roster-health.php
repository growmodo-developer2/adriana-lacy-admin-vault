<?php
/**
 * Roster health dashboard — Build Spec §8 (UI shell).
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

if (!current_user_can('edit_storytellers')) {
    echo '<div class="tav-notice tav-notice-error"><p>' . esc_html__('You do not have permission to view roster health.', 'the-admin-vault') . '</p></div>';
    return;
}

$status_counts = [
    'candidate'         => 142,
    'screened'          => 89,
    'cleared_somewhere' => 34,
    'flagged'           => 7,
    'rejected'          => 12,
    'archived'          => 5,
];

$coverage = [
    ['region' => 'United States', 'language' => 'English', 'niche' => 'Health', 'count' => 48],
    ['region' => 'United Kingdom', 'language' => 'English', 'niche' => 'Policy', 'count' => 22],
    ['region' => 'Germany', 'language' => 'German', 'niche' => 'Science', 'count' => 15],
];

$stale = [
    ['creator' => 'Example Creator A', 'platform' => 'Instagram', 'figures_as_of' => '2026-04-01', 'days_stale' => '139'],
    ['creator' => 'Example Creator B', 'platform' => 'TikTok', 'figures_as_of' => '2026-05-15', 'days_stale' => '95'],
];

$duplicates = [
    ['handle' => '@foodbabe', 'platform' => 'Instagram', 'candidates' => '2 records', 'status' => __('Awaiting merge', 'the-admin-vault')],
];
?>

<div class="tav-page-header">
    <div>
        <h1 class="tav-page-title"><?php esc_html_e('Roster Health', 'the-admin-vault'); ?></h1>
        <p class="tav-page-subtitle"><?php esc_html_e('Coverage, freshness, and data quality across the creator roster.', 'the-admin-vault'); ?></p>
    </div>
</div>

<?php tav_render_ui_shell_notice('§8 Roster health'); ?>

<div class="tav-stats-grid tav-stats-grid--compact" style="margin-bottom: 1.5rem;">
    <?php foreach ($status_counts as $status => $count) : ?>
        <div class="tav-stat-card">
            <div class="tav-stat-value"><?php echo esc_html((string) $count); ?></div>
            <div class="tav-stat-label"><?php echo esc_html(ucwords(str_replace('_', ' ', $status))); ?></div>
        </div>
    <?php endforeach; ?>
</div>

<section class="tav-card" style="margin-bottom: 1.5rem;">
    <h2 class="tav-card-title"><?php esc_html_e('Coverage by region, language, niche', 'the-admin-vault'); ?></h2>
    <div class="tav-table-wrap">
        <table class="tav-table">
            <thead>
                <tr>
                    <th><?php esc_html_e('Region', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Language', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Niche', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Creators', 'the-admin-vault'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($coverage as $row) : ?>
                    <tr>
                        <td><?php echo esc_html($row['region']); ?></td>
                        <td><?php echo esc_html($row['language']); ?></td>
                        <td><?php echo esc_html($row['niche']); ?></td>
                        <td><?php echo esc_html((string) $row['count']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="tav-card" style="margin-bottom: 1.5rem;">
    <h2 class="tav-card-title"><?php esc_html_e('Stale platform figures', 'the-admin-vault'); ?></h2>
    <p class="tav-text-muted"><?php esc_html_e('figures_as_of beyond 60-day freshness window.', 'the-admin-vault'); ?></p>
    <div class="tav-table-wrap">
        <table class="tav-table">
            <thead>
                <tr>
                    <th><?php esc_html_e('Creator', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Platform', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Figures as of', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Days stale', 'the-admin-vault'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stale as $row) : ?>
                    <tr class="tav-pipeline-row--overdue">
                        <td><?php echo esc_html($row['creator']); ?></td>
                        <td><?php echo esc_html($row['platform']); ?></td>
                        <td><?php echo esc_html($row['figures_as_of']); ?></td>
                        <td><?php echo esc_html($row['days_stale']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="tav-card">
    <h2 class="tav-card-title"><?php esc_html_e('Duplicates awaiting merge', 'the-admin-vault'); ?></h2>
    <div class="tav-table-wrap">
        <table class="tav-table">
            <thead>
                <tr>
                    <th><?php esc_html_e('Handle', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Platform', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Records', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Status', 'the-admin-vault'); ?></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($duplicates as $row) : ?>
                    <tr>
                        <td><?php echo esc_html($row['handle']); ?></td>
                        <td><?php echo esc_html($row['platform']); ?></td>
                        <td><?php echo esc_html($row['candidates']); ?></td>
                        <td><?php echo esc_html($row['status']); ?></td>
                        <td><button type="button" class="tav-btn tav-btn-secondary tav-btn-sm" disabled><?php esc_html_e('Merge tool', 'the-admin-vault'); ?></button></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
