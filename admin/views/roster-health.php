<?php
/**
 * Roster health dashboard — Build Spec §8.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

if (!tav_user_can('vs_view_roster_full')) {
    echo '<div class="tav-notice tav-notice-error"><p>' . esc_html__('You do not have permission to view roster health.', 'the-admin-vault') . '</p></div>';
    return;
}

$status_counts = function_exists('tav_get_roster_record_status_counts') ? tav_get_roster_record_status_counts() : [];
$coverage      = function_exists('tav_get_roster_coverage_buckets') ? tav_get_roster_coverage_buckets() : [];
$stale         = function_exists('tav_get_roster_stale_figures_rows') ? tav_get_roster_stale_figures_rows() : [];
$duplicates    = function_exists('tav_get_roster_duplicate_handle_rows') ? tav_get_roster_duplicate_handle_rows() : [];
?>

<div class="tav-page-header">
    <div>
        <h1 class="tav-page-title"><?php esc_html_e('Roster Health', 'the-admin-vault'); ?></h1>
        <p class="tav-page-subtitle"><?php esc_html_e('Coverage, freshness, and data quality across the creator roster.', 'the-admin-vault'); ?></p>
    </div>
    <a class="tav-btn tav-btn-secondary" href="<?php echo esc_url(tav_get_dashboard_view_url('roster-merge')); ?>">
        <?php esc_html_e('Merge creators', 'the-admin-vault'); ?>
    </a>
</div>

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
    <?php if (empty($coverage)) : ?>
        <p class="tav-empty-inline"><?php esc_html_e('No roster data yet.', 'the-admin-vault'); ?></p>
    <?php else : ?>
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
    <?php endif; ?>
</section>

<section class="tav-card" style="margin-bottom: 1.5rem;">
    <h2 class="tav-card-title"><?php esc_html_e('Stale platform figures', 'the-admin-vault'); ?></h2>
    <p class="tav-text-muted"><?php esc_html_e('Follower counts older than 60 days.', 'the-admin-vault'); ?></p>
    <?php if (empty($stale)) : ?>
        <p class="tav-empty-inline"><?php esc_html_e('No stale platform figures.', 'the-admin-vault'); ?></p>
    <?php else : ?>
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
                            <td>
                                <a href="<?php echo esc_url(tav_get_dashboard_view_url('edit-teller', ['post_id' => $row['creator_id']])); ?>">
                                    <?php echo esc_html($row['creator']); ?>
                                </a>
                            </td>
                            <td><?php echo esc_html($row['platform']); ?></td>
                            <td><?php echo esc_html($row['figures_as_of']); ?></td>
                            <td><?php echo esc_html($row['days_stale']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="tav-card">
    <h2 class="tav-card-title"><?php esc_html_e('Duplicates awaiting merge', 'the-admin-vault'); ?></h2>
    <?php if (empty($duplicates)) : ?>
        <p class="tav-empty-inline"><?php esc_html_e('No duplicate handles waiting to merge.', 'the-admin-vault'); ?></p>
    <?php else : ?>
        <div class="tav-table-wrap">
            <table class="tav-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Handle', 'the-admin-vault'); ?></th>
                        <th><?php esc_html_e('Platform', 'the-admin-vault'); ?></th>
                        <th><?php esc_html_e('Records', 'the-admin-vault'); ?></th>
                        <th><?php esc_html_e('Status', 'the-admin-vault'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($duplicates as $row) : ?>
                        <tr>
                            <td><?php echo esc_html($row['handle']); ?></td>
                            <td><?php echo esc_html($row['platform']); ?></td>
                            <td><?php echo esc_html($row['candidates']); ?></td>
                            <td><?php echo esc_html($row['status']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="tav-text-muted" style="margin-top: 0.75rem;">
            <a class="tav-btn tav-btn-secondary tav-btn-sm" href="<?php echo esc_url(tav_get_dashboard_view_url('roster-merge')); ?>">
                <?php esc_html_e('Open merge tool', 'the-admin-vault'); ?>
            </a>
        </p>
    <?php endif; ?>
</section>
