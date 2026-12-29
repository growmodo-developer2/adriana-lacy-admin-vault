<?php
/**
 * Pipeline board view — Build Spec §8.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

if (!tav_user_can('vs_view_all_briefs')) {
    echo '<div class="tav-notice tav-notice-error"><p>' . esc_html__('You do not have permission to view the pipeline.', 'the-admin-vault') . '</p></div>';
    return;
}

$column_slugs = [
    'pending_payment',
    'paid',
    'assigned',
    'screening',
    'awaiting_client_ranking',
    'clearance',
    'internal_qa',
    'outreach',
];

$columns = [];
foreach ($column_slugs as $slug) {
    $display = function_exists('ccc_get_brief_status_display')
        ? ccc_get_brief_status_display($slug)
        : ['label' => $slug, 'badge' => 'default'];
    $columns[$slug] = [
        'label' => $display['label'],
        'badge' => $display['badge'],
        'cards' => [],
    ];
}

$briefs = function_exists('ccc_get_pipeline_brief_posts') ? ccc_get_pipeline_brief_posts(150) : [];
$overdue_count = 0;
$other = [];

foreach ($briefs as $post) {
    $req_id = $post->ID;
    $status = function_exists('ccc_get_request_status') ? ccc_get_request_status($req_id) : '';
    if ((string) get_post_meta($req_id, 'stage_due', true) === '' && $status !== '' && function_exists('ccc_sync_brief_sla_meta')) {
        ccc_sync_brief_sla_meta($req_id, $status);
    }
    if ($status === 'invoiced_approved') {
        $status = 'paid';
    }
    $display = function_exists('ccc_get_brief_status_display')
        ? ccc_get_brief_status_display($status)
        : ['label' => $status, 'badge' => 'default'];
    $assignment = function_exists('tav_get_brief_assignment') ? tav_get_brief_assignment($req_id) : [];
    $researcher_id = (int) ($assignment['researcher_id'] ?? 0);
    $researcher_name = $researcher_id > 0 ? (get_userdata($researcher_id)->display_name ?? ('#' . $researcher_id)) : '—';
    $backup_id = (int) ($assignment['backup_researcher_id'] ?? 0);
    $backup_user = $backup_id > 0 ? get_userdata($backup_id) : false;
    $backup_name = $backup_user instanceof WP_User ? $backup_user->display_name : '—';
    $submitted = get_the_date('M j, Y', $req_id) ?: '—';
    $title = function_exists('ccc_get_request_display_name')
        ? ccc_get_request_display_name($req_id)
        : get_the_title($req_id);
    if (trim((string) $title) === '' || $title === 'Auto Draft') {
        $title = sprintf(
            /* translators: %d: brief post ID */
            __('Untitled brief #%d', 'the-admin-vault'),
            $req_id
        );
    }
    $client_id = (int) get_post_field('post_author', $req_id);
    $client_name = get_the_author_meta('display_name', $client_id) ?: '—';
    $stage_due = function_exists('ccc_get_brief_stage_due_display') ? ccc_get_brief_stage_due_display($req_id) : '—';
    $days_in = function_exists('ccc_get_brief_days_in_status') ? ccc_get_brief_days_in_status($req_id) : 0;
    $is_overdue = function_exists('ccc_brief_is_stage_overdue') && ccc_brief_is_stage_overdue($req_id);
    $is_paused = (bool) get_post_meta($req_id, 'sla_paused', true);
    $payment = function_exists('ccc_get_brief_payment_display') ? ccc_get_brief_payment_display($req_id) : ['label' => '—', 'state' => 'unknown'];
    $amount = function_exists('ccc_get_brief_amount_display') ? ccc_get_brief_amount_display($req_id) : '—';
    $workspace_url = tav_get_dashboard_view_url('brief-workspace', ['request_id' => $req_id]);
    if ($is_overdue) {
        ++$overdue_count;
    }

    $board_status = function_exists('ccc_normalize_brief_status') ? ccc_normalize_brief_status($status) : $status;
    if ($board_status === 'invoiced_approved') {
        $board_status = 'paid';
    }
    if ($board_status === 'awaiting_payment') {
        $board_status = 'pending_payment';
    }

    $card = [
        'id'          => $req_id,
        'title'       => $title,
        'client'      => $client_name,
        'researcher'  => $researcher_name,
        'backup'      => $backup_name,
        'submitted'   => $submitted,
        'due'         => $stage_due,
        'days'        => $days_in,
        'overdue'     => $is_overdue,
        'paused'      => $is_paused,
        'amount'      => $amount,
        'payment'     => $payment,
        'workspace'   => $workspace_url,
        'accepted'    => ($assignment['assignment_status'] ?? '') === 'accepted',
        'badge'       => $display['badge'],
        'status_label'=> $display['label'],
    ];

    if (isset($columns[$board_status])) {
        $columns[$board_status]['cards'][] = $card;
    } else {
        $other[] = $card;
    }
}

$table_rows = [];
foreach ($columns as $col) {
    foreach ($col['cards'] as $card) {
        $table_rows[] = $card;
    }
}
foreach ($other as $card) {
    $table_rows[] = $card;
}
usort($table_rows, static function (array $a, array $b): int {
    if ($a['overdue'] !== $b['overdue']) {
        return $a['overdue'] ? -1 : 1;
    }

    return (int) $b['days'] <=> (int) $a['days'];
});
?>

<div class="tav-page-header">
    <div>
        <h1 class="tav-page-title"><?php esc_html_e('Pipeline Board', 'the-admin-vault'); ?></h1>
        <p class="tav-page-subtitle">
            <?php esc_html_e('Every brief across every client. Overdue rows flag themselves.', 'the-admin-vault'); ?>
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
    <div class="tav-pipeline-board">
        <?php foreach ($columns as $slug => $col) : ?>
            <section class="tav-pipeline-col">
                <header class="tav-pipeline-col-head">
                    <h2><?php echo esc_html($col['label']); ?></h2>
                    <span class="tav-nav-badge"><?php echo esc_html((string) count($col['cards'])); ?></span>
                </header>
                <?php if (empty($col['cards'])) : ?>
                    <p class="tav-pipeline-col-empty"><?php esc_html_e('No briefs', 'the-admin-vault'); ?></p>
                <?php else : ?>
                    <?php foreach ($col['cards'] as $card) : ?>
                        <article class="tav-pipeline-card<?php echo $card['overdue'] ? ' is-overdue' : ''; ?>">
                            <h3 class="tav-pipeline-card-title" title="<?php echo esc_attr($card['title']); ?>"><?php echo esc_html($card['title']); ?></h3>
                            <p class="tav-pipeline-card-client" title="<?php echo esc_attr($card['client']); ?>"><?php echo esc_html($card['client']); ?></p>
                            <p class="tav-pipeline-card-meta">
                                <?php if ($card['researcher'] !== '' && $card['researcher'] !== '—') : ?>
                                    <span><?php echo esc_html($card['researcher']); ?></span>
                                <?php endif; ?>
                                <?php if ($card['backup'] !== '' && $card['backup'] !== '—') : ?>
                                    <span><?php printf(esc_html__('Backup: %s', 'the-admin-vault'), esc_html($card['backup'])); ?></span>
                                <?php endif; ?>
                                <?php if ($card['amount'] !== '' && $card['amount'] !== '—') : ?>
                                    <span><?php echo esc_html($card['amount']); ?></span>
                                <?php endif; ?>
                            </p>
                            <p class="tav-pipeline-card-meta">
                                <?php if ($card['overdue']) : ?>
                                    <span class="tav-pipeline-overdue-badge"><?php esc_html_e('Overdue', 'the-admin-vault'); ?></span>
                                <?php elseif ($card['paused']) : ?>
                                    <span class="tav-pipeline-paused-badge"><?php esc_html_e('Client window', 'the-admin-vault'); ?></span>
                                <?php endif; ?>
                                <span><?php echo esc_html(sprintf(__('%d days', 'the-admin-vault'), $card['days'])); ?></span>
                                <?php if ($card['due'] !== '' && $card['due'] !== '—') : ?>
                                    <span><?php echo esc_html($card['due']); ?></span>
                                <?php endif; ?>
                            </p>
                            <?php if ($card['accepted']) : ?>
                                <a href="<?php echo esc_url($card['workspace']); ?>" class="tav-btn tav-btn-primary tav-btn-sm"><?php esc_html_e('Workspace', 'the-admin-vault'); ?></a>
                            <?php else : ?>
                                <a href="<?php echo esc_url($card['workspace']); ?>" class="tav-btn tav-btn-secondary tav-btn-sm"><?php esc_html_e('Open brief', 'the-admin-vault'); ?></a>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
        <?php if (!empty($other)) : ?>
            <section class="tav-pipeline-col">
                <header class="tav-pipeline-col-head">
                    <h2><?php esc_html_e('Other', 'the-admin-vault'); ?></h2>
                    <span class="tav-nav-badge"><?php echo esc_html((string) count($other)); ?></span>
                </header>
                <?php foreach ($other as $card) : ?>
                    <article class="tav-pipeline-card">
                        <h3 class="tav-pipeline-card-title" title="<?php echo esc_attr($card['title']); ?>"><?php echo esc_html($card['title']); ?></h3>
                        <p class="tav-pipeline-card-client"><?php echo esc_html($card['client']); ?></p>
                        <p class="tav-pipeline-card-meta">
                            <span><?php echo esc_html($card['status_label']); ?></span>
                        </p>
                        <a href="<?php echo esc_url($card['workspace']); ?>" class="tav-btn tav-btn-secondary tav-btn-sm"><?php esc_html_e('Open brief', 'the-admin-vault'); ?></a>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </div>

    <section class="tav-card tav-pipeline-table-card">
        <h2 class="tav-card-title"><?php esc_html_e('All briefs', 'the-admin-vault'); ?></h2>
        <p class="tav-card-desc"><?php esc_html_e('Brief, client, status, researcher, backup, submitted date, stage due, days in status, amount, and payment.', 'the-admin-vault'); ?></p>
        <div class="tav-table-wrap tav-pipeline-table-wrap">
            <table class="tav-table tav-pipeline-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Brief', 'the-admin-vault'); ?></th>
                        <th class="tav-pipeline-col-client"><?php esc_html_e('Client', 'the-admin-vault'); ?></th>
                        <th><?php esc_html_e('Status', 'the-admin-vault'); ?></th>
                        <th><?php esc_html_e('Researcher', 'the-admin-vault'); ?></th>
                        <th><?php esc_html_e('Backup', 'the-admin-vault'); ?></th>
                        <th><?php esc_html_e('Submitted', 'the-admin-vault'); ?></th>
                        <th><?php esc_html_e('Stage due', 'the-admin-vault'); ?></th>
                        <th><?php esc_html_e('Days in status', 'the-admin-vault'); ?></th>
                        <th><?php esc_html_e('Amount', 'the-admin-vault'); ?></th>
                        <th><?php esc_html_e('Payment', 'the-admin-vault'); ?></th>
                        <th class="tav-col-actions"><?php esc_html_e('Actions', 'the-admin-vault'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($table_rows as $row) :
                        $pay_state = (string) ($row['payment']['state'] ?? 'unknown');
                        $pay_class = $pay_state === 'paid' ? 'tav-payment-paid' : 'tav-payment-outstanding';
                        ?>
                        <tr class="<?php echo $row['overdue'] ? 'tav-pipeline-row--overdue' : ''; ?>">
                            <td>
                                <span class="tav-cell-primary" title="<?php echo esc_attr($row['title']); ?>"><?php echo esc_html($row['title']); ?></span>
                                <?php if ($row['overdue']) : ?>
                                    <span class="tav-pipeline-overdue-badge"><?php esc_html_e('Overdue', 'the-admin-vault'); ?></span>
                                <?php elseif ($row['paused']) : ?>
                                    <span class="tav-pipeline-paused-badge"><?php esc_html_e('Client window', 'the-admin-vault'); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="tav-pipeline-col-client" title="<?php echo esc_attr($row['client']); ?>"><?php echo esc_html($row['client']); ?></td>
                            <td><?php echo esc_html($row['status_label']); ?></td>
                            <td><?php echo esc_html($row['researcher']); ?></td>
                            <td><?php echo esc_html($row['backup']); ?></td>
                            <td><?php echo esc_html($row['submitted']); ?></td>
                            <td><?php echo esc_html($row['due']); ?></td>
                            <td><?php echo esc_html((string) $row['days']); ?></td>
                            <td><?php echo esc_html($row['amount']); ?></td>
                            <td>
                                <span class="tav-payment-pill <?php echo esc_attr($pay_class); ?>">
                                    <?php echo esc_html((string) ($row['payment']['label'] ?? '—')); ?>
                                </span>
                            </td>
                            <td class="tav-col-actions">
                                <a href="<?php echo esc_url($row['workspace']); ?>" class="tav-btn tav-btn-<?php echo $row['accepted'] ? 'primary' : 'secondary'; ?> tav-btn-sm">
                                    <?php echo $row['accepted'] ? esc_html__('Workspace', 'the-admin-vault') : esc_html__('Open brief', 'the-admin-vault'); ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
