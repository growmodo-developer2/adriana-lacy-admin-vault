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
    $title = function_exists('ccc_get_request_display_name')
        ? ccc_get_request_display_name($req_id)
        : get_the_title($req_id);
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

    $card = [
        'id'          => $req_id,
        'title'       => $title,
        'client'      => $client_name,
        'researcher'  => $researcher_name,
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

    if (isset($columns[$status])) {
        $columns[$status]['cards'][] = $card;
    } else {
        $other[] = $card;
    }
}
?>

<div class="tav-page-header">
    <div>
        <h1 class="tav-page-title"><?php esc_html_e('Pipeline Board', 'the-admin-vault'); ?></h1>
        <p class="tav-page-subtitle">
            <?php esc_html_e('Briefs by stage. Overdue cards flag themselves — no hunting.', 'the-admin-vault'); ?>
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
                    <p class="tav-pipeline-col-empty"><?php esc_html_e('None', 'the-admin-vault'); ?></p>
                <?php else : ?>
                    <?php foreach ($col['cards'] as $card) : ?>
                        <article class="tav-pipeline-card<?php echo $card['overdue'] ? ' is-overdue' : ''; ?>">
                            <h3 class="tav-pipeline-card-title"><?php echo esc_html($card['title']); ?></h3>
                            <p class="tav-pipeline-card-client"><?php echo esc_html($card['client']); ?></p>
                            <p class="tav-pipeline-card-meta">
                                <span><?php echo esc_html($card['researcher']); ?></span>
                                <span><?php echo esc_html($card['amount']); ?></span>
                            </p>
                            <p class="tav-pipeline-card-meta">
                                <?php if ($card['overdue']) : ?>
                                    <span class="tav-pipeline-overdue-badge"><?php esc_html_e('Overdue', 'the-admin-vault'); ?></span>
                                <?php elseif ($card['paused']) : ?>
                                    <span class="tav-pipeline-paused-badge"><?php esc_html_e('Client window', 'the-admin-vault'); ?></span>
                                <?php endif; ?>
                                <span><?php echo esc_html(sprintf(__('%d days', 'the-admin-vault'), $card['days'])); ?></span>
                                <span><?php echo esc_html($card['due']); ?></span>
                            </p>
                            <?php if ($card['accepted']) : ?>
                                <a href="<?php echo esc_url($card['workspace']); ?>" class="tav-btn tav-btn-primary tav-btn-sm"><?php esc_html_e('Workspace', 'the-admin-vault'); ?></a>
                            <?php else : ?>
                                <a href="<?php echo esc_url(tav_get_dashboard_view_url('requests')); ?>" class="tav-btn tav-btn-secondary tav-btn-sm"><?php esc_html_e('Requests', 'the-admin-vault'); ?></a>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
