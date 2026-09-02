<?php
/**
 * Workspace partials — findings table & STEPP scoring (§2.6, §11.1).
 *
 * @package TheAdminVault
 *
 * @param int  $bc_id
 * @param int  $creator_id
 * @param bool $can_edit
 */

defined('ABSPATH') || exit;

if (!isset($bc_id, $creator_id, $can_edit)) {
    return;
}

$finding_types = function_exists('tav_get_finding_type_options') ? tav_get_finding_type_options() : [];
$severities    = function_exists('tav_get_finding_severity_options') ? tav_get_finding_severity_options() : [];
$stepp_dims    = function_exists('tav_get_stepp_dimension_defs') ? tav_get_stepp_dimension_defs() : [];

$findings     = function_exists('tav_get_creator_findings') ? tav_get_creator_findings($creator_id) : [];
$implications = function_exists('tav_get_finding_implications') ? tav_get_finding_implications($bc_id) : [];
$creator_stepp = function_exists('tav_get_stepp_scores') ? tav_get_stepp_scores($creator_id, 'creator') : [];
$bc_stepp      = function_exists('tav_get_stepp_scores') ? tav_get_stepp_scores($bc_id, 'brief_candidate') : [];

if (empty($findings)) {
    $findings = [['id' => '', 'type' => '', 'severity' => '', 'description' => '', 'evidence_url' => '', 'date_observed' => '', 'client_visible' => false]];
}

$creator_dims = ['standards', 'engagement', 'platform_native'];
$bc_dims      = ['transparency', 'public_service'];
?>

<div class="tav-bc-section">
    <div class="tav-bc-section-header">
        <h3><?php esc_html_e('Findings', 'the-admin-vault'); ?></h3>
        <p class="tav-text-muted"><?php esc_html_e('Facts about the creator. Write a brief-specific implication on each row. Evidence URL is required.', 'the-admin-vault'); ?></p>
    </div>
    <div class="tav-findings-list" data-findings-table>
        <?php foreach ($findings as $i => $f) :
            $fid = (string) ($f['id'] ?? '');
            $impl = (string) ($implications[$fid] ?? $implications[$i] ?? '');
            ?>
            <article class="tav-finding-card">
                <input type="hidden" name="finding_id[<?php echo esc_attr((string) $i); ?>]" value="<?php echo esc_attr($fid); ?>">
                <div class="tav-finding-card-grid">
                    <label>
                        <span><?php esc_html_e('Type', 'the-admin-vault'); ?></span>
                        <select name="finding_type[<?php echo esc_attr((string) $i); ?>]" <?php disabled(!$can_edit); ?>>
                            <option value=""><?php esc_html_e('—', 'the-admin-vault'); ?></option>
                            <?php foreach ($finding_types as $val => $lbl) : ?>
                                <option value="<?php echo esc_attr($val); ?>" <?php selected($f['type'] ?? '', $val); ?>><?php echo esc_html($lbl); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        <span><?php esc_html_e('Severity', 'the-admin-vault'); ?></span>
                        <select name="finding_severity[<?php echo esc_attr((string) $i); ?>]" <?php disabled(!$can_edit); ?>>
                            <?php foreach ($severities as $val => $lbl) : ?>
                                <option value="<?php echo esc_attr($val); ?>" <?php selected($f['severity'] ?? '', $val); ?>><?php echo esc_html($lbl); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        <span><?php esc_html_e('Date observed', 'the-admin-vault'); ?></span>
                        <input type="date" name="finding_date[<?php echo esc_attr((string) $i); ?>]" value="<?php echo esc_attr($f['date_observed'] ?? ''); ?>" <?php disabled(!$can_edit); ?>>
                    </label>
                    <label class="tav-finding-visible">
                        <input type="checkbox" name="finding_client_visible[<?php echo esc_attr((string) $i); ?>]" value="1" <?php checked(!empty($f['client_visible'])); ?> <?php disabled(!$can_edit); ?>>
                        <?php esc_html_e('Client visible', 'the-admin-vault'); ?>
                    </label>
                </div>
                <label>
                    <span><?php esc_html_e('Description', 'the-admin-vault'); ?></span>
                    <input type="text" name="finding_description[<?php echo esc_attr((string) $i); ?>]" value="<?php echo esc_attr($f['description'] ?? ''); ?>" <?php disabled(!$can_edit); ?>>
                </label>
                <label>
                    <span><?php esc_html_e('Evidence URL', 'the-admin-vault'); ?></span>
                    <input type="url" name="finding_evidence_url[<?php echo esc_attr((string) $i); ?>]" value="<?php echo esc_attr($f['evidence_url'] ?? ''); ?>" <?php disabled(!$can_edit); ?>>
                </label>
                <label>
                    <span><?php esc_html_e('Implication for this client', 'the-admin-vault'); ?></span>
                    <textarea name="finding_implication[<?php echo esc_attr((string) $i); ?>]" rows="2" placeholder="<?php esc_attr_e('Whether this fact is a problem here…', 'the-admin-vault'); ?>" <?php disabled(!$can_edit); ?>><?php echo esc_textarea($impl); ?></textarea>
                </label>
            </article>
        <?php endforeach; ?>
    </div>
    <?php if ($can_edit) : ?>
        <button type="button" class="tav-btn tav-btn-secondary tav-btn-sm" data-add-finding-row><?php esc_html_e('+ Add finding', 'the-admin-vault'); ?></button>
    <?php endif; ?>
</div>

<div class="tav-bc-section">
    <h3><?php esc_html_e('STEPP scoring', 'the-admin-vault'); ?></h3>
    <p class="tav-text-muted"><?php esc_html_e('Score 1–5 with an evidence URL and note. No composite is shown to clients.', 'the-admin-vault'); ?></p>
    <div class="tav-stepp-grid">
        <?php foreach ($stepp_dims as $key => $dim) :
            $on_creator = in_array($key, $creator_dims, true);
            $scores     = $on_creator ? $creator_stepp : $bc_stepp;
            $score_val  = (int) ($scores[$key]['score'] ?? 0);
            $evidence   = (string) ($scores[$key]['evidence_url'] ?? '');
            $note       = (string) ($scores[$key]['note'] ?? '');
            ?>
            <div class="tav-stepp-card <?php echo $on_creator ? 'tav-field-inherited' : 'tav-field-fresh'; ?>">
                <div class="tav-stepp-card-header">
                    <strong><?php echo esc_html($dim['label']); ?></strong>
                    <span class="tav-text-muted"><?php echo esc_html($dim['lives_on']); ?></span>
                </div>
                <p class="tav-text-muted tav-stepp-def"><?php echo esc_html($dim['definition']); ?></p>
                <div class="tav-stepp-score-row">
                    <?php for ($s = 1; $s <= 5; $s++) : ?>
                        <label class="tav-score-pill">
                            <input type="radio" name="stepp_score[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr((string) $s); ?>" <?php checked($score_val, $s); ?> <?php disabled(!$can_edit); ?>>
                            <?php echo esc_html((string) $s); ?>
                        </label>
                    <?php endfor; ?>
                </div>
                <input type="url" class="tav-input-block" name="stepp_evidence[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr($evidence); ?>" placeholder="<?php esc_attr_e('Evidence URL', 'the-admin-vault'); ?>" <?php disabled(!$can_edit); ?>>
                <textarea name="stepp_note[<?php echo esc_attr($key); ?>]" rows="2" placeholder="<?php esc_attr_e('Note', 'the-admin-vault'); ?>" <?php disabled(!$can_edit); ?>><?php echo esc_textarea($note); ?></textarea>
            </div>
        <?php endforeach; ?>
    </div>
</div>
