<?php
defined('ABSPATH') || exit;

$current_user    = wp_get_current_user();
$display_name    = $current_user->display_name ?: $current_user->user_login;
$total           = tav_get_total_storytellers();
$ops             = function_exists('tav_get_clearance_ops_stats') ? tav_get_clearance_ops_stats() : [
    'active' => 0, 'overdue' => 0, 'awaiting_ranking' => 0, 'expiring' => 0, 'roster' => $total,
];
$revenue         = tav_get_revenue();
$recent_st       = tav_get_recent_storytellers(5);
$activity_feed   = tav_get_activity_feed(12);
$chart_data      = tav_get_revenue_chart_data('30days');
$pending_fulfillment = tav_get_pending_fulfillment_requests(5);

$requests_url = tav_get_dashboard_view_url('requests');
$storytellers_url = tav_get_dashboard_view_url('storytellers');
$pipeline_url = tav_get_dashboard_view_url('pipeline');
$exceptions_url = tav_get_dashboard_view_url('exceptions');
?>

<div class="tav-dash-topbar">
    <div class="tav-page-header">
        <h1 class="tav-page-title"><?php echo esc_html(sprintf(__('Welcome, %s', 'the-admin-vault'), $display_name)); ?></h1>
        <p class="tav-page-subtitle"><?php esc_html_e('Clearance operations — briefs in flight, overdue stages, and records nearing expiry.', 'the-admin-vault'); ?></p>
    </div>
</div>

<div class="tav-dashboard-layout">
    <div class="tav-dashboard-main">
        <div class="tav-stats-grid tav-stats-grid--compact">
            <a class="tav-stat-card" href="<?php echo esc_url($pipeline_url); ?>">
                <div class="tav-stat-top">
                    <div class="tav-stat-icon requests"><span class="dashicons dashicons-clipboard"></span></div>
                    <span class="tav-stat-badge positive"><?php esc_html_e('In flight', 'the-admin-vault'); ?></span>
                </div>
                <div class="tav-stat-value"><?php echo esc_html((string) $ops['active']); ?></div>
                <div class="tav-stat-label"><?php esc_html_e('Active briefs', 'the-admin-vault'); ?></div>
            </a>

            <a class="tav-stat-card" href="<?php echo esc_url($exceptions_url); ?>">
                <div class="tav-stat-top">
                    <div class="tav-stat-icon verified"><span class="dashicons dashicons-warning"></span></div>
                    <span class="tav-stat-badge <?php echo $ops['overdue'] > 0 ? 'negative' : 'neutral'; ?>"><?php esc_html_e('SLA', 'the-admin-vault'); ?></span>
                </div>
                <div class="tav-stat-value"><?php echo esc_html((string) $ops['overdue']); ?></div>
                <div class="tav-stat-label"><?php esc_html_e('Overdue stages', 'the-admin-vault'); ?></div>
            </a>

            <a class="tav-stat-card" href="<?php echo esc_url($exceptions_url); ?>#tav-exception-stale_client">
                <div class="tav-stat-top">
                    <div class="tav-stat-icon satisfaction"><span class="dashicons dashicons-yes-alt"></span></div>
                    <span class="tav-stat-badge neutral"><?php echo esc_html((string) $ops['expiring']); ?> <?php esc_html_e('expiring', 'the-admin-vault'); ?></span>
                </div>
                <div class="tav-stat-value"><?php echo esc_html((string) $ops['awaiting_ranking']); ?></div>
                <div class="tav-stat-label"><?php esc_html_e('Waiting on ranking', 'the-admin-vault'); ?></div>
            </a>
        </div>

        <div class="tav-panel tav-revenue-chart-panel">
            <div class="tav-chart-header">
                <div>
                    <h3 class="tav-chart-title"><?php esc_html_e('Total Revenue', 'the-admin-vault'); ?></h3>
                    <div class="tav-chart-summary">
                        <span class="tav-chart-total" id="tav-chart-total">$<?php echo esc_html(number_format($chart_data['total'], 2)); ?></span>
                        <span class="tav-chart-sub"><?php echo esc_html(sprintf(__('$%s all time', 'the-admin-vault'), number_format($revenue['all_time']))); ?></span>
                    </div>
                </div>
                <div class="tav-chart-filters">
                    <button type="button" class="tav-chart-btn" data-period="alltime"><?php esc_html_e('All Time', 'the-admin-vault'); ?></button>
                    <button type="button" class="tav-chart-btn tav-chart-active" data-period="30days"><?php esc_html_e('30 days', 'the-admin-vault'); ?></button>
                    <button type="button" class="tav-chart-btn" data-period="7days"><?php esc_html_e('7 days', 'the-admin-vault'); ?></button>
                    <button type="button" class="tav-chart-btn" data-period="24hours"><?php esc_html_e('24 hours', 'the-admin-vault'); ?></button>
                </div>
            </div>
            <div class="tav-chart-canvas-wrap">
                <canvas id="tav-revenue-chart" aria-label="<?php esc_attr_e('Revenue chart', 'the-admin-vault'); ?>"></canvas>
            </div>
            <div class="tav-chart-legend">
                <span class="tav-legend-item tav-legend-received"><?php esc_html_e('Received', 'the-admin-vault'); ?></span>
                <span class="tav-legend-item tav-legend-pending"><?php esc_html_e('Pending', 'the-admin-vault'); ?></span>
            </div>
        </div>

        <div class="tav-panel tav-fulfillment-center ">
            <div class="tav-fulfillment-header">
                <div class="tav-fulfillment-heading">
                    <h3><?php esc_html_e('Briefs waiting on the team', 'the-admin-vault'); ?></h3>
                    <p class="tav-fulfillment-subtitle"><?php esc_html_e('Paid and assigned work that still needs a researcher or a workspace.', 'the-admin-vault'); ?></p>
                </div>
                <a href="<?php echo esc_url($requests_url); ?>" class="tav-panel-link"><?php esc_html_e('View all', 'the-admin-vault'); ?></a>
            </div>
            <?php if (empty($pending_fulfillment)): ?>
                <div class="tav-empty-state"><p><?php esc_html_e('No briefs waiting on the team.', 'the-admin-vault'); ?></p></div>
            <?php else: ?>
                <?php
                $tav_fulfillment_status_pills = [
                    'paid'       => ['label' => __('Paid', 'the-admin-vault'),        'fg' => '#0369a1', 'bg' => '#e0f2fe'],
                    'in_vetting' => ['label' => __('Screening', 'the-admin-vault'),  'fg' => '#92400e', 'bg' => '#fef3c7'],
                    'matching'   => ['label' => __('Screening', 'the-admin-vault'),    'fg' => '#3730a3', 'bg' => '#e0e7ff'],
                ];
                ?>
                <ul class="tav-fulfillment-list">
                    <?php foreach ($pending_fulfillment as $item):
                        $pill = $tav_fulfillment_status_pills[$item['status']] ?? [
                            'label' => ucwords(str_replace('_', ' ', (string) $item['status'])),
                            'fg'    => '#475569',
                            'bg'    => '#f1f5f9',
                        ];
                    ?>
                        <li class="tav-fulfillment-item">
                            <div class="tav-fulfillment-info">
                                <p class="tav-fulfillment-title"><?php echo esc_html($item['title']); ?></p>
                                <p class="tav-fulfillment-meta">
                                    <span><?php echo esc_html($item['client']); ?></span>
                                    <?php if (!empty($item['due_date'])): ?>
                                        <span class="tav-fulfillment-due">· <?php echo esc_html(sprintf(__('Due: %s', 'the-admin-vault'), date_i18n('M j', strtotime($item['due_date'])))); ?></span>
                                    <?php endif; ?>
                                    <span class="tav-pill tav-fulfillment-pill" style="--pill-fg:<?php echo esc_attr($pill['fg']); ?>;--pill-bg:<?php echo esc_attr($pill['bg']); ?>;"><?php echo esc_html($pill['label']); ?></span>
                                </p>
                            </div>
                            <a href="<?php echo esc_url(tav_get_dashboard_view_url('brief-workspace', ['request_id' => (int) $item['id']])); ?>" class="tav-fulfillment-view-btn">
                                <?php esc_html_e('Open workspace', 'the-admin-vault'); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <aside class="tav-dashboard-rail">
        <div class="tav-panel tav-activity-panel">
            <div class="tav-panel-header tav-panel-header--row">
                <h2 class="tav-panel-title"><?php esc_html_e('Recent activity', 'the-admin-vault'); ?></h2>
            </div>
            <?php if (!empty($activity_feed)):
                $activity_colors = [
                    'new_request'     => '#2271b1',
                    'payment'         => '#16a34a',
                    'fulfilled'       => '#0891b2',
                    'selections'      => '#db2777',
                    'new_storyteller' => '#7c3aed',
                    'new_client'      => '#ea580c',
                ];
                ?>
                <ul class="tav-activity-list">
                    <?php foreach ($activity_feed as $event):
                        $icon_color = $activity_colors[$event['type']] ?? '#64748b';
                        ?>
                        <li class="tav-activity-item">
                            <span class="tav-activity-dot" style="background:<?php echo esc_attr($icon_color); ?>"></span>
                            <div class="tav-activity-body">
                                <p class="tav-activity-label"><?php echo esc_html($event['label']); ?></p>
                                <p class="tav-activity-time"><?php echo esc_html(tav_time_ago($event['timestamp'])); ?></p>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="tav-empty-state"><?php esc_html_e('No recent activity.', 'the-admin-vault'); ?></div>
            <?php endif; ?>
        </div>

        <div class="tav-panel tav-storytellers-panel">
            <div class="tav-panel-header">
                <h2 class="tav-panel-title"><?php esc_html_e('Recently added creators', 'the-admin-vault'); ?></h2>
            </div>
            <?php if (!empty($recent_st)): ?>
                <ul class="tav-panel-list tav-panel-list--compact">
                    <?php foreach ($recent_st as $post):
                        $metrics = 0;
                        if (function_exists('have_rows') && have_rows('platforms_repeater', $post->ID)) {
                            while (have_rows('platforms_repeater', $post->ID)) {
                                the_row();
                                $metrics += (int) get_sub_field('follower_count');
                            }
                        }
                        $initials = tav_get_initials($post->post_title);
                        $thumb_id = get_post_thumbnail_id($post->ID);
                        $creator_url = tav_get_dashboard_view_url('edit-teller', ['post_id' => (int) $post->ID]);
                        $location = '';
                        if (function_exists('get_field')) {
                            $city    = trim((string) get_field('city', $post->ID));
                            $country = trim((string) get_field('country', $post->ID));
                            $location = $city !== '' ? $city : $country;
                        }
                    ?>
                        <li>
                            <div class="tav-st-avatar">
                                <?php if ($thumb_id):
                                    echo wp_get_attachment_image($thumb_id, [40, 40]);
                                else:
                                    echo esc_html($initials);
                                endif; ?>
                            </div>
                            <div class="tav-st-info">
                                <p class="tav-st-name">
                                    <a href="<?php echo esc_url($creator_url); ?>"><?php echo esc_html($post->post_title); ?></a>
                                </p>
                                <p class="tav-st-location"><?php echo esc_html($location !== '' ? $location : '—'); ?></p>
                            </div>
                            <span class="tav-st-metrics"><?php echo esc_html(tav_format_metric($metrics)); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="tav-empty-state"><?php esc_html_e('No creators on the roster yet.', 'the-admin-vault'); ?></div>
            <?php endif; ?>
            <div class="tav-panel-footer">
                <a href="<?php echo esc_url($storytellers_url); ?>"><?php esc_html_e('Open roster', 'the-admin-vault'); ?></a>
            </div>
        </div>
    </aside>
</div>

<script type="application/json" id="tav-chart-initial-data"><?php echo wp_json_encode($chart_data); ?></script>
