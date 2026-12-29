<?php
/**
 * Brief workspace — candidate list with screening / clearance panels (P1 Phase 2).
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

$request_id = isset($_GET['request_id']) ? (int) $_GET['request_id'] : 0;

if ($request_id <= 0 || get_post_type($request_id) !== 'request') {
    echo '<div class="tav-notice tav-notice-error"><p>' . esc_html__('Invalid brief.', 'the-admin-vault') . '</p></div>';
    return;
}

if (!tav_user_can_access_brief_workspace($request_id)) {
    echo '<div class="tav-notice tav-notice-error"><p>' . esc_html__('You do not have access to this brief workspace.', 'the-admin-vault') . '</p></div>';
    return;
}

$can_edit       = tav_user_can_edit_brief_workspace($request_id);
$can_amend      = function_exists('tav_user_can_deliver_brief_clearance')
    && tav_user_can_deliver_brief_clearance($request_id)
    && function_exists('tav_brief_is_immutable')
    && tav_brief_is_immutable($request_id);
$can_edit_clearance = $can_edit || $can_amend;
$can_review     = function_exists('tav_user_can_review_brief_qa') && tav_user_can_review_brief_qa($request_id);
$assignment     = tav_get_brief_assignment($request_id);
$brief_status   = function_exists('ccc_get_request_status') ? ccc_get_request_status($request_id) : '';
$display        = function_exists('ccc_get_brief_status_display')
    ? ccc_get_brief_status_display($brief_status)
    : ['label' => $brief_status, 'badge' => 'default'];
$title          = function_exists('ccc_get_request_display_name')
    ? ccc_get_request_display_name($request_id)
    : get_the_title($request_id);
$candidates     = tav_get_brief_candidates_for_brief($request_id);
$stage_choices  = tav_get_brief_candidate_stage_choices();
$expand_id      = isset($_GET['candidate_id']) ? (int) $_GET['candidate_id'] : 0;

$workspace_errors = [
    'freshness_gate' => __('Save blocked: refresh stale platform figures before marking screened.', 'the-admin-vault'),
    'locked'         => __('This brief is locked while internal QA is in progress.', 'the-admin-vault'),
    'immutable'      => __('This brief has been delivered and cannot be edited.', 'the-admin-vault'),
    'forbidden'      => __('You do not have permission for this action.', 'the-admin-vault'),
    'invalid'        => __('Could not save — invalid request.', 'the-admin-vault'),
    'pool_too_small' => __('Not enough screened candidates to release for ranking.', 'the-admin-vault'),
    'authenticity_required' => __('Audience authenticity result and date are required before marking screened.', 'the-admin-vault'),
    'authenticity_stale' => __('Cannot mark as screened until the audience authenticity check is within 90 days.', 'the-admin-vault'),
    'finding_evidence'   => __('Every finding needs an evidence URL.', 'the-admin-vault'),
    'handoff_state'  => __('This brief is not in a state for that handoff.', 'the-admin-vault'),
    'qa_checklist'   => __('Complete the QA checklist before passing.', 'the-admin-vault'),
];
$workspace_saved_labels = [
    'save_screening'        => __('Screening saved.', 'the-admin-vault'),
    'mark_screened'         => __('Candidate marked as screened.', 'the-admin-vault'),
    'reject_screen'         => __('Candidate rejected at screen.', 'the-admin-vault'),
    'save_clearance'        => __('Clearance saved.', 'the-admin-vault'),
    'submit_for_review'     => __('Submitted for internal QA.', 'the-admin-vault'),
    'qa_pass'               => __('QA decision recorded.', 'the-admin-vault'),
    'qa_return'             => __('Clearance returned to researcher.', 'the-admin-vault'),
    'release_screened_pool' => __('Screened pool released — the client has been emailed to rank.', 'the-admin-vault'),
    'refresh_roster_match'  => __('Roster matches refreshed for this brief.', 'the-admin-vault'),
    'deliver_brief'         => __('Clearance record delivered to the client.', 'the-admin-vault'),
    'outreach_logged'       => __('Outreach attempt logged.', 'the-admin-vault'),
];

$can_handoff     = function_exists('tav_user_can_manage_brief_handoff') && tav_user_can_manage_brief_handoff($request_id);
$can_release     = $can_handoff && tav_brief_can_release_screened_pool($request_id);
$can_deliver     = function_exists('tav_user_can_deliver_brief_clearance')
    && tav_user_can_deliver_brief_clearance($request_id)
    && tav_brief_can_deliver_to_client($request_id);
$ranking_summary = function_exists('tav_get_brief_ranking_summary') ? tav_get_brief_ranking_summary($request_id) : null;
$ranking_size    = function_exists('ccc_get_brief_ranking_size') ? ccc_get_brief_ranking_size($request_id) : 0;
$screened_count  = count(tav_get_brief_candidate_ids_at_stage($request_id, 'screened'));
?>

<div class="tav-page-header">
    <div>
        <a href="<?php echo esc_url(tav_get_dashboard_view_url('my-assignments')); ?>" class="tav-back-link">&larr; <?php esc_html_e('My Assignments', 'the-admin-vault'); ?></a>
        <h1 class="tav-page-title"><?php echo esc_html($title); ?></h1>
        <p class="tav-page-subtitle">
            <?php esc_html_e('Brief workspace', 'the-admin-vault'); ?>
            &middot; #<?php echo esc_html((string) $request_id); ?>
            &middot; <span class="tav-status-pill tav-status-<?php echo esc_attr($display['badge']); ?>"><?php echo esc_html($display['label']); ?></span>
        </p>
    </div>
    <?php
    // §4 lets admins and reviewers rank for a client who has gone quiet. The
    // screened view they rank in is the client's own, opened by brief.
    $can_rank_for_client = function_exists('ccc_user_can_rank_brief')
        && ccc_user_can_rank_brief($request_id)
        && function_exists('ccc_brief_ranking_is_open')
        && ccc_brief_ranking_is_open($request_id);
    if ($can_rank_for_client && function_exists('ccc_rank_candidates_page_url')) :
        ?>
        <div class="tav-page-header-actions">
            <a class="tav-btn tav-btn-secondary" href="<?php echo esc_url(ccc_rank_candidates_page_url($request_id)); ?>">
                <?php esc_html_e('Rank for client', 'the-admin-vault'); ?>
            </a>
        </div>
    <?php endif; ?>
</div>

<?php if (!empty($_GET['workspace_saved'])) :
    $saved_key = sanitize_key(wp_unslash($_GET['workspace_saved']));
    $saved_msg = $workspace_saved_labels[$saved_key] ?? __('Changes saved.', 'the-admin-vault');
    ?>
    <div class="tav-notice tav-notice-success"><p><?php echo esc_html($saved_msg); ?></p></div>
<?php endif; ?>

<?php if (!empty($_GET['workspace_error'])) :
    $err_key = sanitize_key(wp_unslash($_GET['workspace_error']));
    $err_detail = get_transient('tav_workspace_error_' . get_current_user_id());
    delete_transient('tav_workspace_error_' . get_current_user_id());
    $err_msg = is_string($err_detail) && $err_detail !== ''
        ? $err_detail
        : ($workspace_errors[$err_key] ?? __('Could not save changes.', 'the-admin-vault'));
    ?>
    <div class="tav-notice tav-notice-error"><p><?php echo esc_html($err_msg); ?></p></div>
<?php endif; ?>

<?php if (!$can_edit && $brief_status === 'internal_qa') : ?>
    <div class="tav-notice tav-notice-warning"><p><?php esc_html_e('Editing is locked while this brief awaits internal QA. A reviewer must pass or return clearance work.', 'the-admin-vault'); ?></p></div>
<?php endif; ?>

<div class="tav-ux-strip">
    <div class="tav-ux-stat">
        <span class="tav-ux-stat-label"><?php esc_html_e('Researcher', 'the-admin-vault'); ?></span>
        <span class="tav-ux-stat-value"><?php
            $rid = (int) ($assignment['researcher_id'] ?? 0);
            echo $rid > 0 ? esc_html(get_userdata($rid)->display_name ?? ('#' . $rid)) : '—';
        ?></span>
    </div>
    <div class="tav-ux-stat">
        <span class="tav-ux-stat-label"><?php esc_html_e('Assignment', 'the-admin-vault'); ?></span>
        <span class="tav-ux-stat-value"><?php
            $choices = tav_get_assignment_status_choices();
            $ast = (string) ($assignment['assignment_status'] ?? '');
            echo esc_html($choices[$ast] ?? ($ast !== '' ? $ast : '—'));
        ?></span>
    </div>
    <?php if (function_exists('ccc_get_brief_stage_due_display')) : ?>
    <div class="tav-ux-stat">
        <span class="tav-ux-stat-label"><?php esc_html_e('Stage due', 'the-admin-vault'); ?></span>
        <span class="tav-ux-stat-value">
            <?php echo esc_html(ccc_get_brief_stage_due_display($request_id)); ?>
            <?php if (function_exists('ccc_brief_is_stage_overdue') && ccc_brief_is_stage_overdue($request_id)) : ?>
                <span class="tav-pipeline-overdue-badge"><?php esc_html_e('Overdue', 'the-admin-vault'); ?></span>
            <?php elseif (get_post_meta($request_id, 'sla_paused', true)) : ?>
                <span class="tav-pipeline-paused-badge"><?php esc_html_e('Client window', 'the-admin-vault'); ?></span>
            <?php endif; ?>
        </span>
    </div>
    <div class="tav-ux-stat">
        <span class="tav-ux-stat-label"><?php esc_html_e('Days in status', 'the-admin-vault'); ?></span>
        <span class="tav-ux-stat-value"><?php echo esc_html((string) (function_exists('ccc_get_brief_days_in_status') ? ccc_get_brief_days_in_status($request_id) : 0)); ?></span>
    </div>
    <?php endif; ?>
    <div class="tav-ux-stat">
        <span class="tav-ux-stat-label"><?php esc_html_e('Creators needed', 'the-admin-vault'); ?></span>
        <span class="tav-ux-stat-value"><?php echo esc_html((string) ($ranking_summary['target'] ?? 0)); ?></span>
    </div>
    <div class="tav-ux-stat">
        <span class="tav-ux-stat-label"><?php esc_html_e('Client ranks', 'the-admin-vault'); ?></span>
        <span class="tav-ux-stat-value"><?php echo esc_html((string) $ranking_size); ?></span>
    </div>
    <div class="tav-ux-stat">
        <span class="tav-ux-stat-label"><?php esc_html_e('Screened', 'the-admin-vault'); ?></span>
        <span class="tav-ux-stat-value"><?php echo esc_html((string) $screened_count); ?></span>
    </div>
    <?php if (function_exists('ccc_get_brief_roster_coverage')) :
        $roster = ccc_get_brief_roster_coverage($request_id);
        if ($roster['matched_at'] !== '') : ?>
    <div class="tav-ux-stat">
        <span class="tav-ux-stat-label"><?php esc_html_e('Roster coverage', 'the-admin-vault'); ?></span>
        <span class="tav-ux-stat-value"><?php echo esc_html((string) ((int) $roster['coverage'])); ?>%</span>
    </div>
        <?php endif;
    endif; ?>
    <?php if (!empty($ranking_summary['ranked'])) : ?>
    <div class="tav-ux-stat">
        <span class="tav-ux-stat-label"><?php esc_html_e('Ranked', 'the-admin-vault'); ?></span>
        <span class="tav-ux-stat-value"><?php echo esc_html((string) $ranking_summary['ranked']); ?></span>
    </div>
    <div class="tav-ux-stat">
        <span class="tav-ux-stat-label"><?php esc_html_e('Cleared / in clearance', 'the-admin-vault'); ?></span>
        <span class="tav-ux-stat-value"><?php echo esc_html(sprintf('%d / %d', (int) $ranking_summary['cleared'], (int) $ranking_summary['in_clearance'])); ?></span>
    </div>
    <?php endif; ?>
</div>
<p class="tav-text-muted tav-workspace-legend">
    <span class="tav-workspace-legend-item">
        <span class="tav-field-legend tav-field-legend--inherited" aria-hidden="true"></span>
        <strong class="tav-workspace-legend-label"><?php esc_html_e('Inherited', 'the-admin-vault'); ?></strong>
        <?php esc_html_e('from creator profile', 'the-admin-vault'); ?>
    </span>
    <span class="tav-workspace-legend-item">
        <span class="tav-field-legend tav-field-legend--fresh" aria-hidden="true"></span>
        <strong class="tav-workspace-legend-label"><?php esc_html_e('Fresh', 'the-admin-vault'); ?></strong>
        <?php esc_html_e('entered for this brief', 'the-admin-vault'); ?>
    </span>
</p>

<div class="tav-card tav-card--compact tav-workspace-handoff">
    <h2 class="tav-card-title"><?php esc_html_e('Next action', 'the-admin-vault'); ?></h2>

    <?php if ($can_release) : ?>
        <form method="post" action="<?php echo esc_url(tav_get_dashboard_view_url('brief-workspace', ['request_id' => $request_id])); ?>">
            <?php wp_nonce_field('tav_brief_workspace_save', 'tav_workspace_nonce'); ?>
            <input type="hidden" name="view" value="brief-workspace">
            <input type="hidden" name="request_id" value="<?php echo esc_attr((string) $request_id); ?>">
            <input type="hidden" name="workspace_panel" value="brief">
            <p class="tav-text-muted"><?php esc_html_e('Releases every screened candidate to the client and emails them to rank. The internal SLA clock pauses for the ranking window.', 'the-admin-vault'); ?></p>
            <button type="submit" name="workspace_action" value="release_screened_pool" class="tav-btn tav-btn-primary"><?php esc_html_e('Release screened pool for ranking', 'the-admin-vault'); ?></button>
        </form>
    <?php elseif ($brief_status === 'awaiting_client_ranking') : ?>
        <p class="tav-text-muted"><?php esc_html_e('Waiting on the client to submit their ranking. Clearance work items are generated automatically when it lands.', 'the-admin-vault'); ?></p>
    <?php elseif ($screened_count > 0 && $screened_count < $ranking_size) : ?>
        <p class="tav-bc-freshness-warn">
            <?php printf(
                esc_html__('%1$d of %2$d screened. Screen %3$d more before the client can rank.', 'the-admin-vault'),
                (int) $screened_count,
                (int) $ranking_size,
                (int) ($ranking_size - $screened_count)
            ); ?>
        </p>
    <?php endif; ?>

    <?php if ($can_edit && in_array($brief_status, ['assigned', 'screening'], true) && function_exists('ccc_auto_match_brief_roster')) : ?>
        <form method="post" action="<?php echo esc_url(tav_get_dashboard_view_url('brief-workspace', ['request_id' => $request_id])); ?>" class="tav-workspace-roster-sync">
            <?php wp_nonce_field('tav_brief_workspace_save', 'tav_workspace_nonce'); ?>
            <input type="hidden" name="view" value="brief-workspace">
            <input type="hidden" name="request_id" value="<?php echo esc_attr((string) $request_id); ?>">
            <input type="hidden" name="workspace_panel" value="brief">
            <p class="tav-text-muted"><?php esc_html_e('Pull newly matching roster creators onto this brief as sourced candidates.', 'the-admin-vault'); ?></p>
            <button type="submit" name="workspace_action" value="refresh_roster_match" class="tav-btn tav-btn-secondary"><?php esc_html_e('Refresh roster matches', 'the-admin-vault'); ?></button>
        </form>
    <?php endif; ?>

    <?php if ($can_deliver) : ?>
        <form method="post" action="<?php echo esc_url(tav_get_dashboard_view_url('brief-workspace', ['request_id' => $request_id])); ?>">
            <?php wp_nonce_field('tav_brief_workspace_save', 'tav_workspace_nonce'); ?>
            <input type="hidden" name="view" value="brief-workspace">
            <input type="hidden" name="request_id" value="<?php echo esc_attr((string) $request_id); ?>">
            <input type="hidden" name="workspace_panel" value="brief">
            <p class="tav-text-muted"><?php esc_html_e('Delivery releases the cleared view — findings, conflicts, reviewer and validity dates — and makes the record immutable.', 'the-admin-vault'); ?></p>
            <button type="submit" name="workspace_action" value="deliver_brief" class="tav-btn tav-btn-primary"><?php esc_html_e('Deliver clearance record to client', 'the-admin-vault'); ?></button>
        </form>
    <?php endif; ?>
</div>

<div class="tav-card tav-workspace-candidates">
    <h2 class="tav-card-title"><?php esc_html_e('Candidates', 'the-admin-vault'); ?> (<?php echo esc_html((string) count($candidates)); ?>)</h2>

    <?php if (empty($candidates)) : ?>
        <p class="tav-text-muted"><?php esc_html_e('No candidates yet. Roster matches appear here after the brief is saved. Source additional creators if coverage is short.', 'the-admin-vault'); ?></p>
    <?php else : ?>
        <div class="tav-bc-list">
            <?php foreach ($candidates as $bc) :
                $bc_id         = $bc->ID;
                $creator_id    = function_exists('get_field') ? (int) get_field('creator', $bc_id) : 0;
                $stage         = function_exists('get_field') ? (string) get_field('stage', $bc_id) : '';
                $vis           = function_exists('get_field') ? (string) get_field('visibility', $bc_id) : '';
                $rationale     = function_exists('get_field') ? (string) get_field('fit_rationale', $bc_id) : '';
                $screening     = function_exists('get_field') ? get_field('screening_block', $bc_id) : [];
                $interest      = function_exists('get_field') ? get_field('interest_block', $bc_id) : [];
                $clearance     = function_exists('get_field') ? get_field('clearance_block', $bc_id) : [];
                $creator_name  = $creator_id > 0 ? get_the_title($creator_id) : __('Unknown', 'the-admin-vault');
                $panel_type    = tav_get_brief_workspace_panel_type($stage);
                $is_expanded   = $expand_id === $bc_id;
                $stale_rows    = $creator_id > 0 ? tav_get_stale_creator_platform_rows($creator_id) : [];
                $has_stale     = !empty($stale_rows);
                $checked_dq    = tav_parse_disqualifier_checked(is_array($screening) ? $screening : []);
                $platform_rows = $creator_id > 0 ? tav_get_creator_platform_rows($creator_id) : [];
                $conflicts     = is_array($clearance) && is_array($clearance['conflicts'] ?? null) ? $clearance['conflicts'] : [];
                if (empty($conflicts)) {
                    $conflicts = [['conflict_type' => '', 'note' => '', 'evidence_url' => '']];
                }
                ?>
                <details class="tav-bc-row<?php echo $is_expanded ? ' is-expanded' : ''; ?>"<?php echo $is_expanded ? ' open' : ''; ?>>
                    <summary class="tav-bc-summary">
                        <?php $client_rank = (int) get_post_meta($bc_id, 'client_rank', true); ?>
                        <?php if ($client_rank > 0) : ?>
                            <span class="tav-bc-summary-rank" title="<?php esc_attr_e('Client rank', 'the-admin-vault'); ?>">#<?php echo esc_html((string) $client_rank); ?></span>
                        <?php endif; ?>
                        <span class="tav-bc-summary-name"><?php echo esc_html($creator_name); ?></span>
                        <span class="tav-status-pill"><?php echo esc_html($stage_choices[$stage] ?? $stage); ?></span>
                        <span class="tav-text-muted tav-bc-summary-vis"><?php echo esc_html($vis); ?></span>
                        <?php if ($has_stale && $panel_type === 'screening') : ?>
                            <span class="tav-bc-stale-badge" title="<?php esc_attr_e('Stale platform figures', 'the-admin-vault'); ?>"><?php esc_html_e('Stale figures', 'the-admin-vault'); ?></span>
                        <?php endif; ?>
                    </summary>

                    <div class="tav-bc-panel">
                        <?php if ($panel_type === 'readonly') : ?>
                            <p class="tav-text-muted"><?php esc_html_e('This candidate stage does not have an editable panel.', 'the-admin-vault'); ?></p>
                        <?php elseif ($panel_type === 'screening') : ?>
                            <form method="post" action="<?php echo esc_url(tav_get_dashboard_view_url('brief-workspace', ['request_id' => $request_id])); ?>" class="tav-bc-form">
                                <?php wp_nonce_field('tav_brief_workspace_save', 'tav_workspace_nonce'); ?>
                                <input type="hidden" name="view" value="brief-workspace">
                                <input type="hidden" name="request_id" value="<?php echo esc_attr((string) $request_id); ?>">
                                <input type="hidden" name="candidate_id" value="<?php echo esc_attr((string) $bc_id); ?>">
                                <input type="hidden" name="workspace_panel" value="screening">

                                <div class="tav-bc-section tav-field-inherited">
                                    <h3><?php esc_html_e('Creator profile (inherited)', 'the-admin-vault'); ?></h3>
                                    <?php if ($creator_id > 0 && function_exists('ccc_get_creator_location_display')) : ?>
                                        <p><strong><?php esc_html_e('Location', 'the-admin-vault'); ?>:</strong> <?php echo esc_html(ccc_get_creator_location_display($creator_id)); ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($platform_rows)) : ?>
                                        <ul class="tav-bc-platform-list">
                                            <?php foreach ($platform_rows as $prow) :
                                                $plabel = ucfirst((string) ($prow['platform_name'] ?? ''));
                                                $as_of  = trim((string) ($prow['figures_as_of'] ?? ''));
                                                $is_row_stale = false;
                                                foreach ($stale_rows as $sr) {
                                                    if (($sr['platform_name'] ?? '') === ($prow['platform_name'] ?? '')) {
                                                        $is_row_stale = true;
                                                        break;
                                                    }
                                                }
                                                ?>
                                                <li class="<?php echo $is_row_stale ? 'tav-figures-stale' : ''; ?>">
                                                    <?php echo esc_html($plabel); ?>
                                                    — <?php echo esc_html(number_format_i18n((int) ($prow['follower_count'] ?? 0))); ?> <?php esc_html_e('followers', 'the-admin-vault'); ?>
                                                    <?php if ($as_of !== '') : ?>
                                                        · <?php esc_html_e('Figures as of', 'the-admin-vault'); ?> <?php echo esc_html($as_of); ?>
                                                    <?php else : ?>
                                                        · <em><?php esc_html_e('No figures date', 'the-admin-vault'); ?></em>
                                                    <?php endif; ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else : ?>
                                        <p class="tav-text-muted"><?php esc_html_e('No platform rows on creator.', 'the-admin-vault'); ?></p>
                                    <?php endif; ?>
                                    <?php if ($has_stale) : ?>
                                        <p class="tav-bc-freshness-warn"><?php esc_html_e('Platform figures are stale or undated. Update the creator record before marking screened.', 'the-admin-vault'); ?></p>
                                    <?php endif; ?>
                                </div>

                                <div class="tav-bc-section tav-field-fresh">
                                    <h3><?php esc_html_e('Screening (this brief)', 'the-admin-vault'); ?></h3>

                                    <div class="tav-form-group">
                                        <label for="fit_rationale_<?php echo esc_attr((string) $bc_id); ?>"><?php esc_html_e('Fit rationale', 'the-admin-vault'); ?></label>
                                        <textarea id="fit_rationale_<?php echo esc_attr((string) $bc_id); ?>" name="fit_rationale" rows="2" <?php disabled(!$can_edit); ?>><?php echo esc_textarea($rationale); ?></textarea>
                                    </div>

                                    <fieldset class="tav-dq-fieldset">
                                        <legend><?php esc_html_e('Disqualifier checklist', 'the-admin-vault'); ?> (<?php echo esc_html(TAV_DISQUALIFIER_CHECKLIST_VERSION); ?>)</legend>
                                        <?php
                                        $tier_labels = tav_get_disqualifier_tier_labels();
                                        $current_tier = '';
                                        foreach (tav_get_disqualifier_checklist_items() as $dq_item) :
                                            if (($dq_item['tier'] ?? '') !== $current_tier) {
                                                $current_tier = $dq_item['tier'];
                                                echo '<p class="tav-dq-tier-label">' . esc_html($tier_labels[$current_tier] ?? $current_tier) . '</p>';
                                            }
                                            $dq_id = $dq_item['id'];
                                            ?>
                                            <label class="tav-dq-item">
                                                <input type="checkbox" name="disqualifier_checked[]" value="<?php echo esc_attr($dq_id); ?>" <?php checked(in_array($dq_id, $checked_dq, true)); ?> <?php disabled(!$can_edit); ?>>
                                                <?php echo esc_html($dq_item['label']); ?>
                                            </label>
                                        <?php endforeach; ?>
                                    </fieldset>

                                    <div class="tav-bc-form-grid">
                                        <div class="tav-form-group">
                                            <label><?php esc_html_e('Audience authenticity', 'the-admin-vault'); ?></label>
                                            <select name="audience_authenticity_result" <?php disabled(!$can_edit); ?>>
                                                <option value=""><?php esc_html_e('—', 'the-admin-vault'); ?></option>
                                                <?php foreach (['pass' => 'Pass', 'review' => 'Review', 'fail' => 'Fail'] as $val => $lbl) : ?>
                                                    <option value="<?php echo esc_attr($val); ?>" <?php selected(is_array($screening) ? ($screening['audience_authenticity_result'] ?? '') : '', $val); ?>><?php echo esc_html($lbl); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="tav-form-group">
                                            <label><?php esc_html_e('Authenticity method', 'the-admin-vault'); ?></label>
                                            <input type="text" name="audience_authenticity_method" value="<?php echo esc_attr(is_array($screening) ? (string) ($screening['audience_authenticity_method'] ?? '') : ''); ?>" <?php disabled(!$can_edit); ?>>
                                        </div>
                                        <div class="tav-form-group">
                                            <label><?php esc_html_e('Authenticity date', 'the-admin-vault'); ?></label>
                                            <input type="date" name="audience_authenticity_date" value="<?php echo esc_attr(is_array($screening) ? (string) ($screening['audience_authenticity_date'] ?? '') : ''); ?>" <?php disabled(!$can_edit); ?>>
                                        </div>
                                    </div>

                                    <div class="tav-bc-form-grid">
                                        <div class="tav-form-group">
                                            <label><?php esc_html_e('Contact status', 'the-admin-vault'); ?></label>
                                            <select name="contact_status" <?php disabled(!$can_edit); ?>>
                                                <option value=""><?php esc_html_e('—', 'the-admin-vault'); ?></option>
                                                <?php foreach (['not_contacted' => 'Not Contacted', 'contacted' => 'Contacted', 'interested' => 'Interested', 'declined' => 'Declined', 'no_response' => 'No Response'] as $val => $lbl) : ?>
                                                    <option value="<?php echo esc_attr($val); ?>" <?php selected(is_array($interest) ? ($interest['contact_status'] ?? '') : '', $val); ?>><?php echo esc_html($lbl); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="tav-form-group">
                                            <label><?php esc_html_e('Rate quoted', 'the-admin-vault'); ?></label>
                                            <input type="text" name="rate_quoted" value="<?php echo esc_attr(is_array($interest) ? (string) ($interest['rate_quoted'] ?? '') : ''); ?>" <?php disabled(!$can_edit); ?>>
                                        </div>
                                        <div class="tav-form-group">
                                            <label><?php esc_html_e('Preferred channel', 'the-admin-vault'); ?></label>
                                            <select name="preferred_channel" <?php disabled(!$can_edit); ?>>
                                                <option value=""><?php esc_html_e('—', 'the-admin-vault'); ?></option>
                                                <?php foreach (['dm' => 'DM', 'email' => 'Email', 'manager' => 'Manager'] as $val => $lbl) : ?>
                                                    <option value="<?php echo esc_attr($val); ?>" <?php selected(is_array($interest) ? ($interest['preferred_channel'] ?? '') : '', $val); ?>><?php echo esc_html($lbl); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>

                                    <?php if ($can_edit) : ?>
                                        <div class="tav-bc-form-actions">
                                            <button type="submit" name="workspace_action" value="save_screening" class="tav-btn tav-btn-secondary"><?php esc_html_e('Save screening', 'the-admin-vault'); ?></button>
                                            <button type="submit" name="workspace_action" value="mark_screened" class="tav-btn tav-btn-primary" <?php disabled($has_stale); ?>><?php esc_html_e('Mark screened', 'the-admin-vault'); ?></button>
                                            <button type="submit" name="workspace_action" value="reject_screen" class="tav-btn tav-btn-secondary"><?php esc_html_e('Reject at screen', 'the-admin-vault'); ?></button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </form>

                        <?php else : /* clearance */ ?>
                            <form method="post" action="<?php echo esc_url(tav_get_dashboard_view_url('brief-workspace', ['request_id' => $request_id])); ?>" class="tav-bc-form">
                                <?php wp_nonce_field('tav_brief_workspace_save', 'tav_workspace_nonce'); ?>
                                <input type="hidden" name="view" value="brief-workspace">
                                <input type="hidden" name="request_id" value="<?php echo esc_attr((string) $request_id); ?>">
                                <input type="hidden" name="candidate_id" value="<?php echo esc_attr((string) $bc_id); ?>">
                                <input type="hidden" name="workspace_panel" value="clearance">

                                <div class="tav-bc-section tav-field-fresh">
                                    <h3><?php esc_html_e('Clearance (this brief)', 'the-admin-vault'); ?></h3>

                                    <?php
                                    // §5: the system decides standard vs refresh from the clearance
                                    // history, so scope is not a researcher judgement call.
                                    $clearance_type = tav_get_brief_candidate_clearance_type($bc_id);
                                    $prior          = $clearance_type === 'refresh'
                                        ? tav_find_creator_valid_clearance(tav_get_candidate_creator_id($bc_id), $bc_id)
                                        : null;
                                    ?>
                                    <p class="tav-text-muted">
                                        <strong><?php esc_html_e('Clearance type:', 'the-admin-vault'); ?></strong>
                                        <?php echo esc_html(tav_get_clearance_type_label($clearance_type)); ?>
                                        <?php if ($prior !== null) : ?>
                                            &middot;
                                            <?php printf(
                                                esc_html__('prior clearance valid until %s — check what has changed since.', 'the-admin-vault'),
                                                esc_html($prior['valid_until'])
                                            ); ?>
                                        <?php else : ?>
                                            &middot; <?php esc_html_e('no clearance on record for this creator — full check required.', 'the-admin-vault'); ?>
                                        <?php endif; ?>
                                    </p>

                                    <div class="tav-form-group">
                                        <label><?php esc_html_e('Findings narrative', 'the-admin-vault'); ?></label>
                                        <textarea name="findings_narrative" rows="4" <?php disabled(!$can_edit_clearance); ?>><?php echo esc_textarea(is_array($clearance) ? (string) ($clearance['findings_narrative'] ?? '') : ''); ?></textarea>
                                    </div>

                                    <?php
                                    $amendments = function_exists('get_post_meta')
                                        ? get_post_meta($bc_id, 'clearance_amendments', true)
                                        : [];
                                    if (is_array($amendments) && !empty($amendments)) :
                                        ?>
                                        <div class="tav-bc-amendments">
                                            <h4><?php esc_html_e('Amendment log', 'the-admin-vault'); ?></h4>
                                            <ul class="tav-amendment-list">
                                                <?php foreach (array_reverse($amendments) as $entry) :
                                                    $by = (int) ($entry['amended_by'] ?? 0);
                                                    $who = $by > 0 ? (get_userdata($by)->display_name ?? ('#' . $by)) : '—';
                                                    ?>
                                                    <li>
                                                        <span class="tav-text-muted"><?php echo esc_html(substr((string) ($entry['amended_at'] ?? ''), 0, 10)); ?></span>
                                                        — <?php echo esc_html($who); ?>:
                                                        <?php echo esc_html((string) ($entry['field'] ?? 'field')); ?>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    <?php endif; ?>

                                    <div class="tav-bc-conflicts">
                                        <h4><?php esc_html_e('Conflicts', 'the-admin-vault'); ?></h4>
                                        <?php
                                        $engaged_labels = function_exists('tav_get_creator_engaged_client_labels')
                                            ? tav_get_creator_engaged_client_labels((int) $creator_id)
                                            : [];
                                        if (!empty($engaged_labels)) :
                                            ?>
                                            <p class="tav-notice tav-notice-info tav-conflict-hint">
                                                <?php echo esc_html(sprintf(
                                                    __('Already engaged with: %s. Confirm whether that is a conflict for this client.', 'the-admin-vault'),
                                                    implode(', ', $engaged_labels)
                                                )); ?>
                                            </p>
                                        <?php endif; ?>
                                        <?php foreach ($conflicts as $ci => $conflict) : ?>
                                            <div class="tav-bc-conflict-row">
                                                <input type="text" name="conflict_type[]" placeholder="<?php esc_attr_e('Type', 'the-admin-vault'); ?>" value="<?php echo esc_attr((string) ($conflict['conflict_type'] ?? '')); ?>" <?php disabled(!$can_edit); ?>>
                                                <input type="url" name="conflict_url[]" placeholder="<?php esc_attr_e('Evidence URL', 'the-admin-vault'); ?>" value="<?php echo esc_attr((string) ($conflict['evidence_url'] ?? '')); ?>" <?php disabled(!$can_edit); ?>>
                                                <textarea name="conflict_note[]" rows="2" placeholder="<?php esc_attr_e('Note', 'the-admin-vault'); ?>" <?php disabled(!$can_edit); ?>><?php echo esc_textarea((string) ($conflict['note'] ?? '')); ?></textarea>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>

                                    <?php
                                    if (in_array($panel_type, ['clearance'], true)) {
                                        require TAV_PLUGIN_DIR . 'admin/views/partials/workspace-findings-stepp.php';
                                    }
                                    ?>

                                    <div class="tav-bc-form-grid">
                                        <div class="tav-form-group">
                                            <label><?php esc_html_e('Controversy scan terms', 'the-admin-vault'); ?></label>
                                            <input type="text" name="controversy_scan_terms" value="<?php echo esc_attr(is_array($clearance) ? (string) ($clearance['controversy_scan_terms'] ?? '') : ''); ?>" <?php disabled(!$can_edit); ?>>
                                        </div>
                                        <div class="tav-form-group">
                                            <label><?php esc_html_e('Controversy scan platforms', 'the-admin-vault'); ?></label>
                                            <input type="text" name="controversy_scan_platforms" value="<?php echo esc_attr(is_array($clearance) ? (string) ($clearance['controversy_scan_platforms'] ?? '') : ''); ?>" <?php disabled(!$can_edit); ?>>
                                        </div>
                                        <div class="tav-form-group">
                                            <label><?php esc_html_e('Controversy scan date', 'the-admin-vault'); ?></label>
                                            <input type="date" name="controversy_scan_date" value="<?php echo esc_attr(is_array($clearance) ? (string) ($clearance['controversy_scan_date'] ?? '') : ''); ?>" <?php disabled(!$can_edit); ?>>
                                        </div>
                                    </div>

                                    <div class="tav-bc-form-grid">
                                        <div class="tav-form-group">
                                            <label><?php esc_html_e('Overall recommendation', 'the-admin-vault'); ?></label>
                                            <select name="overall_recommendation" <?php disabled(!$can_edit); ?>>
                                                <option value=""><?php esc_html_e('—', 'the-admin-vault'); ?></option>
                                                <?php foreach (['clear' => 'Clear', 'clear_with_conditions' => 'Clear with Conditions', 'flag' => 'Flag', 'reject' => 'Reject'] as $val => $lbl) : ?>
                                                    <option value="<?php echo esc_attr($val); ?>" <?php selected(is_array($clearance) ? ($clearance['overall_recommendation'] ?? '') : '', $val); ?>><?php echo esc_html($lbl); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="tav-form-group">
                                            <label><?php esc_html_e('Valid until', 'the-admin-vault'); ?></label>
                                            <input type="date" name="valid_until" value="<?php echo esc_attr(is_array($clearance) ? (string) ($clearance['valid_until'] ?? '') : ''); ?>" <?php disabled(!$can_edit); ?>>
                                        </div>
                                    </div>

                                    <?php
                                    $qa_status = is_array($clearance) ? (string) ($clearance['qa_status'] ?? '') : '';
                                    if ($qa_status !== '') :
                                        ?>
                                        <p class="tav-text-muted"><?php printf(esc_html__('QA status: %s', 'the-admin-vault'), esc_html(ucfirst($qa_status))); ?></p>
                                        <?php if ($qa_status === 'returned' && !empty($clearance['qa_notes'])) : ?>
                                            <p class="tav-bc-freshness-warn"><?php echo esc_html((string) $clearance['qa_notes']); ?></p>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php if ($can_edit || $can_amend) : ?>
                                        <div class="tav-bc-form-actions">
                                            <button type="submit" name="workspace_action" value="save_clearance" class="tav-btn tav-btn-secondary"><?php esc_html_e('Save clearance', 'the-admin-vault'); ?></button>
                                            <?php if ($can_edit) : ?>
                                            <button type="submit" name="workspace_action" value="submit_for_review" class="tav-btn tav-btn-primary"><?php esc_html_e('Submit for internal QA', 'the-admin-vault'); ?></button>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </form>

                            <?php
                            $qa_status_val = is_array($clearance) ? (string) ($clearance['qa_status'] ?? '') : '';
                            $show_qa_panel = $can_review
                                && in_array($stage, ['in_clearance', 'client_ranked'], true)
                                && in_array($qa_status_val, ['', 'pending'], true);
                            if ($show_qa_panel) :
                                ?>
                                <form method="post" action="<?php echo esc_url(tav_get_dashboard_view_url('brief-workspace', ['request_id' => $request_id])); ?>" class="tav-bc-form tav-bc-qa-form">
                                    <?php wp_nonce_field('tav_brief_workspace_save', 'tav_workspace_nonce'); ?>
                                    <input type="hidden" name="view" value="brief-workspace">
                                    <input type="hidden" name="request_id" value="<?php echo esc_attr((string) $request_id); ?>">
                                    <input type="hidden" name="candidate_id" value="<?php echo esc_attr((string) $bc_id); ?>">
                                    <input type="hidden" name="workspace_panel" value="qa">
                                    <div class="tav-bc-section tav-field-fresh tav-bc-qa-section">
                                        <h3><?php esc_html_e('Internal QA (reviewer)', 'the-admin-vault'); ?></h3>
                                        <?php
                                        $qa_saved = function_exists('tav_get_saved_qa_checklist')
                                            ? tav_get_saved_qa_checklist($bc_id)
                                            : [];
                                        $qa_items = function_exists('tav_get_qa_checklist_items')
                                            ? tav_get_qa_checklist_items()
                                            : [];
                                        ?>
                                        <div class="tav-qa-checklist">
                                            <p class="tav-text-muted"><?php esc_html_e('Complete every item before passing QA.', 'the-admin-vault'); ?></p>
                                            <?php foreach ($qa_items as $slug => $qlabel) : ?>
                                                <label class="tav-checkbox-row">
                                                    <input type="checkbox" name="qa_check[<?php echo esc_attr($slug); ?>]" value="1" <?php checked(!empty($qa_saved[$slug])); ?>>
                                                    <?php echo esc_html($qlabel); ?>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                        <p class="tav-text-muted"><?php esc_html_e('Pass records your decision against the recommendation above. A flag or reject outcome drops this candidate and pulls the next one down the client\'s ranking into clearance — the client is not consulted again.', 'the-admin-vault'); ?></p>
                                        <div class="tav-form-group">
                                            <label for="qa_notes_<?php echo esc_attr((string) $bc_id); ?>"><?php esc_html_e('Return notes (required to return)', 'the-admin-vault'); ?></label>
                                            <textarea id="qa_notes_<?php echo esc_attr((string) $bc_id); ?>" name="qa_notes" rows="3" placeholder="<?php esc_attr_e('Explain what the researcher must fix…', 'the-admin-vault'); ?>"></textarea>
                                        </div>
                                        <div class="tav-bc-form-actions">
                                            <button type="submit" name="workspace_action" value="qa_pass" class="tav-btn tav-btn-primary"><?php esc_html_e('Pass QA', 'the-admin-vault'); ?></button>
                                            <button type="submit" name="workspace_action" value="qa_return" class="tav-btn tav-btn-secondary"><?php esc_html_e('Return to researcher', 'the-admin-vault'); ?></button>
                                        </div>
                                    </div>
                                </form>
                            <?php endif; ?>

                        <?php endif; ?>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php
$show_outreach = in_array($brief_status, ['outreach', 'delivered'], true)
    && ($can_edit || $can_handoff);
$outreach_attempts = function_exists('tav_get_outreach_attempts') ? tav_get_outreach_attempts($request_id) : [];
$outreach_candidate_id = $expand_id > 0 ? $expand_id : (!empty($candidates) ? (int) $candidates[0]->ID : 0);
if ($show_outreach) :
    ?>
    <div class="tav-card" style="margin-top: 1.5rem;">
        <h2 class="tav-card-title"><?php esc_html_e('Outreach log', 'the-admin-vault'); ?></h2>
        <?php if (!empty($outreach_attempts)) : ?>
            <div class="tav-table-wrap">
                <table class="tav-table tav-table-compact">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Creator', 'the-admin-vault'); ?></th>
                            <th><?php esc_html_e('Channel', 'the-admin-vault'); ?></th>
                            <th><?php esc_html_e('Outcome', 'the-admin-vault'); ?></th>
                            <th><?php esc_html_e('Contacted', 'the-admin-vault'); ?></th>
                            <th><?php esc_html_e('Notes', 'the-admin-vault'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($outreach_attempts as $row) : ?>
                            <tr>
                                <td><?php echo esc_html($row['creator']); ?></td>
                                <td><?php echo esc_html($row['channel']); ?></td>
                                <td><?php echo esc_html($row['outcome']); ?></td>
                                <td><?php echo esc_html(substr($row['contacted_at'], 0, 10)); ?></td>
                                <td><?php echo esc_html($row['notes']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else : ?>
            <p class="tav-text-muted"><?php esc_html_e('No outreach attempts logged yet.', 'the-admin-vault'); ?></p>
        <?php endif; ?>

        <?php if ($can_edit && $outreach_candidate_id > 0) : ?>
            <form method="post" action="<?php echo esc_url(tav_get_dashboard_view_url('brief-workspace', ['request_id' => $request_id])); ?>" class="tav-bc-form" style="margin-top: 1rem;">
                <?php wp_nonce_field('tav_brief_workspace_save', 'tav_workspace_nonce'); ?>
                <input type="hidden" name="view" value="brief-workspace">
                <input type="hidden" name="request_id" value="<?php echo esc_attr((string) $request_id); ?>">
                <input type="hidden" name="candidate_id" value="<?php echo esc_attr((string) $outreach_candidate_id); ?>">
                <input type="hidden" name="workspace_panel" value="outreach">
                <div class="tav-bc-form-grid">
                    <div class="tav-form-group">
                        <label for="outreach_channel"><?php esc_html_e('Channel', 'the-admin-vault'); ?></label>
                        <select id="outreach_channel" name="outreach_channel" required>
                            <option value="dm"><?php esc_html_e('DM', 'the-admin-vault'); ?></option>
                            <option value="email"><?php esc_html_e('Email', 'the-admin-vault'); ?></option>
                            <option value="manager"><?php esc_html_e('Manager', 'the-admin-vault'); ?></option>
                        </select>
                    </div>
                    <div class="tav-form-group">
                        <label for="outreach_outcome"><?php esc_html_e('Outcome', 'the-admin-vault'); ?></label>
                        <select id="outreach_outcome" name="outreach_outcome" required>
                            <option value="sent"><?php esc_html_e('Sent', 'the-admin-vault'); ?></option>
                            <option value="replied"><?php esc_html_e('Replied', 'the-admin-vault'); ?></option>
                            <option value="declined"><?php esc_html_e('Declined', 'the-admin-vault'); ?></option>
                            <option value="no_response"><?php esc_html_e('No response', 'the-admin-vault'); ?></option>
                        </select>
                    </div>
                    <div class="tav-form-group" style="grid-column: 1 / -1;">
                        <label for="outreach_notes"><?php esc_html_e('Notes', 'the-admin-vault'); ?></label>
                        <textarea id="outreach_notes" name="outreach_notes" rows="2"></textarea>
                    </div>
                </div>
                <button type="submit" class="tav-btn tav-btn-primary"><?php esc_html_e('Log outreach attempt', 'the-admin-vault'); ?></button>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>
</div>
