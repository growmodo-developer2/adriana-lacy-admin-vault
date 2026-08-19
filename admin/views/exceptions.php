<?php
/**
 * Exceptions panel — Build Spec §8 (UI shell).
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

if (!current_user_can('edit_storytellers') && !(function_exists('tav_user_is_reviewer') && tav_user_is_reviewer())) {
    echo '<div class="tav-notice tav-notice-error"><p>' . esc_html__('You do not have permission to view exceptions.', 'the-admin-vault') . '</p></div>';
    return;
}

$sections = [
    'overdue_stages' => [
        'title' => __('Past stage deadline', 'the-admin-vault'),
        'desc'  => __('Briefs past internal SLA for current stage.', 'the-admin-vault'),
        'rows'  => [
            ['brief' => 'Field Nine — Q3 Campaign', 'client' => 'Field Nine', 'status' => 'clearance', 'due' => '2026-08-12', 'days' => '6'],
            ['brief' => 'Acme Wellness Launch', 'client' => 'Acme Corp', 'status' => 'screening', 'due' => '2026-08-14', 'days' => '4'],
        ],
    ],
    'stale_client' => [
        'title' => __('Awaiting client response', 'the-admin-vault'),
        'desc'  => __('Client ranking window exceeded threshold.', 'the-admin-vault'),
        'rows'  => [
            ['brief' => 'Northwind Policy Brief', 'client' => 'Northwind', 'status' => 'awaiting_client_ranking', 'since' => '2026-08-05', 'days' => '13'],
        ],
    ],
    'payments' => [
        'title' => __('Outstanding payments', 'the-admin-vault'),
        'desc'  => __('Awaiting payment beyond terms with ageing.', 'the-admin-vault'),
        'rows'  => [
            ['brief' => 'Globex Annual Report', 'client' => 'Globex', 'amount' => '$4,200', 'age' => '18 days', 'terms' => 'Net 30'],
        ],
    ],
    'expiring_clearances' => [
        'title' => __('Clearances expiring (30 days)', 'the-admin-vault'),
        'desc'  => __('Valid-until date within next 30 days.', 'the-admin-vault'),
        'rows'  => [
            ['creator' => 'Dr. Jane Example', 'brief' => 'Prior — Acme Q1', 'valid_until' => '2026-09-10', 'reviewer' => 'A. Reviewer'],
        ],
    ],
    'stuck_outreach' => [
        'title' => __('Stuck outreach', 'the-admin-vault'),
        'desc'  => __('No creator response past follow-up window.', 'the-admin-vault'),
        'rows'  => [
            ['brief' => 'Contoso Launch', 'creator' => '@example_creator', 'last_contact' => '2026-07-28', 'channel' => 'DM'],
        ],
    ],
    'qa_returns' => [
        'title' => __('Repeat QA returns', 'the-admin-vault'),
        'desc'  => __('Same brief returned more than once.', 'the-admin-vault'),
        'rows'  => [
            ['brief' => 'Fabrikam Health', 'researcher' => 'R. Researcher', 'returns' => '2', 'last' => '2026-08-16'],
        ],
    ],
];
?>

<div class="tav-page-header">
    <div>
        <h1 class="tav-page-title"><?php esc_html_e('Exceptions', 'the-admin-vault'); ?></h1>
        <p class="tav-page-subtitle"><?php esc_html_e('Operational issues surfaced automatically — no manual hunting.', 'the-admin-vault'); ?></p>
    </div>
</div>

<?php tav_render_ui_shell_notice('§8 Exceptions panel'); ?>

<div class="tav-exceptions-grid">
    <?php foreach ($sections as $key => $section) : ?>
        <section class="tav-card tav-exceptions-section" id="tav-exception-<?php echo esc_attr($key); ?>">
            <div class="tav-card-header">
                <h2 class="tav-card-title"><?php echo esc_html($section['title']); ?></h2>
                <span class="tav-nav-badge"><?php echo esc_html((string) count($section['rows'])); ?></span>
            </div>
            <p class="tav-text-muted tav-card-desc"><?php echo esc_html($section['desc']); ?></p>
            <?php if (empty($section['rows'])) : ?>
                <p class="tav-empty-inline"><?php esc_html_e('None', 'the-admin-vault'); ?></p>
            <?php else : ?>
                <div class="tav-table-wrap">
                    <table class="tav-table tav-table-compact">
                        <thead>
                            <tr>
                                <?php foreach (array_keys($section['rows'][0]) as $col) : ?>
                                    <th><?php echo esc_html(ucwords(str_replace('_', ' ', $col))); ?></th>
                                <?php endforeach; ?>
                                <th><?php esc_html_e('Action', 'the-admin-vault'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($section['rows'] as $row) : ?>
                                <tr>
                                    <?php foreach ($row as $val) : ?>
                                        <td><?php echo esc_html($val); ?></td>
                                    <?php endforeach; ?>
                                    <td><button type="button" class="tav-btn tav-btn-secondary tav-btn-sm" disabled><?php esc_html_e('Open', 'the-admin-vault'); ?></button></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>
