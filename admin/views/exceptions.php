<?php
/**
 * Exceptions panel — Build Spec §8.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

if (!tav_user_can('vs_view_all_briefs')) {
    echo '<div class="tav-notice tav-notice-error"><p>' . esc_html__('You do not have permission to view exceptions.', 'the-admin-vault') . '</p></div>';
    return;
}

$sections = function_exists('tav_get_exceptions_panel_sections') ? tav_get_exceptions_panel_sections() : [];
$attention = 0;
foreach ($sections as $section) {
    $attention += count($section['rows'] ?? []);
}

$col_labels = [
    'brief'        => __('Brief', 'the-admin-vault'),
    'client'       => __('Client', 'the-admin-vault'),
    'status'       => __('Status', 'the-admin-vault'),
    'due'          => __('Due', 'the-admin-vault'),
    'days'         => __('In stage', 'the-admin-vault'),
    'amount'       => __('Amount', 'the-admin-vault'),
    'age'          => __('Age', 'the-admin-vault'),
    'terms'        => __('Terms', 'the-admin-vault'),
    'since'        => __('Since', 'the-admin-vault'),
    'creator'      => __('Creator', 'the-admin-vault'),
    'researcher'   => __('Researcher', 'the-admin-vault'),
    'returns'      => __('Returns', 'the-admin-vault'),
    'last'         => __('Last return', 'the-admin-vault'),
    'valid_until'  => __('Valid until', 'the-admin-vault'),
    'last_contact' => __('Last contact', 'the-admin-vault'),
    'channel'      => __('Channel', 'the-admin-vault'),
    'reviewer'     => __('Reviewer', 'the-admin-vault'),
];
?>

<div class="tav-page-header">
    <div>
        <h1 class="tav-page-title"><?php esc_html_e('Exceptions', 'the-admin-vault'); ?></h1>
        <p class="tav-page-subtitle"><?php esc_html_e('Operational issues surfaced automatically — no manual hunting.', 'the-admin-vault'); ?></p>
    </div>
    <?php if ($attention > 0) : ?>
        <span class="tav-exceptions-attention"><?php printf(esc_html__('%d items need a decision', 'the-admin-vault'), $attention); ?></span>
    <?php else : ?>
        <span class="tav-exceptions-attention tav-exceptions-attention--clear"><?php esc_html_e('All queues clear', 'the-admin-vault'); ?></span>
    <?php endif; ?>
</div>

<div class="tav-exceptions-grid">
    <?php foreach ($sections as $key => $section) :
        $rows  = $section['rows'] ?? [];
        $count = count($rows);
        $empty = $count === 0;
        ?>
        <section class="tav-card tav-exceptions-section<?php echo $empty ? ' is-empty' : ''; ?>" id="tav-exception-<?php echo esc_attr($key); ?>">
            <div class="tav-card-header">
                <h2 class="tav-card-title"><?php echo esc_html($section['title']); ?></h2>
                <span class="tav-card-count<?php echo $empty ? ' is-zero' : ''; ?>"><?php echo esc_html((string) $count); ?></span>
            </div>
            <?php if ($empty) : ?>
                <div class="tav-exceptions-empty">
                    <p class="tav-exceptions-empty-label"><?php echo esc_html($section['empty_note'] ?? __('All clear', 'the-admin-vault')); ?></p>
                    <p class="tav-exceptions-empty-desc"><?php echo esc_html($section['desc']); ?></p>
                </div>
            <?php else : ?>
                <p class="tav-text-muted tav-card-desc"><?php echo esc_html($section['desc']); ?></p>
                <?php
                $display_cols = array_values(array_filter(
                    array_keys($rows[0]),
                    static fn(string $col): bool => !str_starts_with($col, '_')
                ));
                $title_col = in_array('brief', $display_cols, true) ? 'brief' : ($display_cols[0] ?? '');
                ?>
                <ul class="tav-ex-list">
                    <?php foreach ($rows as $row) :
                        $url    = (string) ($row['_url'] ?? '');
                        $action = (string) ($row['_action'] ?? __('Workspace', 'the-admin-vault'));
                        $title  = (string) ($row[$title_col] ?? '');
                        $short  = function_exists('tav_ops_truncate') ? tav_ops_truncate($title, 90) : $title;
                        ?>
                        <li class="tav-ex-row">
                            <div class="tav-ex-row-main">
                                <p class="tav-ex-row-title" title="<?php echo esc_attr($title); ?>"><?php echo esc_html($short); ?></p>
                                <div class="tav-ex-row-meta">
                                    <?php foreach ($display_cols as $col) :
                                        if ($col === $title_col) {
                                            continue;
                                        }
                                        $raw = (string) ($row[$col] ?? '');
                                        if ($raw === '') {
                                            continue;
                                        }
                                        $label = $col_labels[$col] ?? ucwords(str_replace('_', ' ', $col));
                                        if ($col === 'status') {
                                            $display = function_exists('ccc_get_brief_status_display')
                                                ? ccc_get_brief_status_display($raw)
                                                : ['label' => ucwords(str_replace('_', ' ', $raw))];
                                            $class = function_exists('tav_ops_status_badge_class')
                                                ? tav_ops_status_badge_class($raw)
                                                : 'tav-status-pending';
                                            ?>
                                            <span class="tav-ex-chip">
                                                <span class="tav-status-badge <?php echo esc_attr($class); ?>">
                                                    <span class="tav-status-dot"></span>
                                                    <?php echo esc_html((string) $display['label']); ?>
                                                </span>
                                            </span>
                                            <?php
                                            continue;
                                        }
                                        $value = function_exists('tav_ops_truncate') ? tav_ops_truncate($raw, 42) : $raw;
                                        ?>
                                        <span class="tav-ex-chip" title="<?php echo esc_attr($raw); ?>">
                                            <span class="tav-ex-chip-label"><?php echo esc_html($label); ?></span>
                                            <span class="tav-ex-chip-value"><?php echo esc_html($value); ?></span>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="tav-ex-row-action">
                                <?php if ($url !== '') : ?>
                                    <a href="<?php echo esc_url($url); ?>" class="tav-btn tav-btn-secondary tav-btn-sm"><?php echo esc_html($action); ?></a>
                                <?php else : ?>
                                    <span class="tav-text-muted">—</span>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>
