<?php
/**
 * Workspace UI partials — findings table & STEPP scoring (§2.6, §11.1).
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

$placeholder_findings = [
    ['type' => 'commercial_conflict', 'severity' => 'material', 'description' => __('Owns supplement brand (inherited)', 'the-admin-vault'), 'evidence_url' => 'https://example.com', 'date' => '2025-03-01', 'client_visible' => true, 'inherited' => true],
];
?>

<div class="tav-bc-section tav-ui-shell-section">
    <div class="tav-bc-section-header">
        <h3><?php esc_html_e('Findings table', 'the-admin-vault'); ?> <span class="tav-ui-shell-tag"><?php esc_html_e('§2.6', 'the-admin-vault'); ?></span></h3>
        <p class="tav-text-muted"><?php esc_html_e('Creator-level facts; brief-specific assessment per row below.', 'the-admin-vault'); ?></p>
    </div>
    <div class="tav-table-wrap">
        <table class="tav-table tav-findings-table">
            <thead>
                <tr>
                    <th><?php esc_html_e('Type', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Severity', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Description', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Evidence URL', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Date observed', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Client visible', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Brief implication', 'the-admin-vault'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($placeholder_findings as $i => $f) : ?>
                    <tr class="<?php echo !empty($f['inherited']) ? 'tav-row-inherited' : ''; ?>">
                        <td>
                            <select name="finding_type[<?php echo esc_attr((string) $i); ?>]" disabled>
                                <?php foreach ($finding_types as $val => $lbl) : ?>
                                    <option value="<?php echo esc_attr($val); ?>" <?php selected($f['type'], $val); ?>><?php echo esc_html($lbl); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <select name="finding_severity[<?php echo esc_attr((string) $i); ?>]" disabled>
                                <?php foreach ($severities as $val => $lbl) : ?>
                                    <option value="<?php echo esc_attr($val); ?>" <?php selected($f['severity'], $val); ?>><?php echo esc_html($lbl); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input type="text" value="<?php echo esc_attr($f['description']); ?>" disabled></td>
                        <td><input type="url" value="<?php echo esc_attr($f['evidence_url']); ?>" disabled></td>
                        <td><input type="date" value="<?php echo esc_attr($f['date']); ?>" disabled></td>
                        <td><input type="checkbox" <?php checked($f['client_visible']); ?> disabled></td>
                        <td><textarea rows="2" placeholder="<?php esc_attr_e('Assessment for this client…', 'the-admin-vault'); ?>" disabled></textarea></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <button type="button" class="tav-btn tav-btn-secondary tav-btn-sm" disabled><?php esc_html_e('+ Add finding', 'the-admin-vault'); ?></button>
</div>

<div class="tav-bc-section tav-ui-shell-section">
    <h3><?php esc_html_e('STEPP scoring', 'the-admin-vault'); ?> <span class="tav-ui-shell-tag"><?php esc_html_e('§11.1', 'the-admin-vault'); ?></span></h3>
    <p class="tav-text-muted"><?php esc_html_e('Score 1–5 + evidence URL + note per dimension. No composite shown to clients.', 'the-admin-vault'); ?></p>
    <div class="tav-stepp-grid">
        <?php foreach ($stepp_dims as $key => $dim) : ?>
            <div class="tav-stepp-card <?php echo $dim['lives_on'] === 'Creator' ? 'tav-field-inherited' : 'tav-field-fresh'; ?>">
                <div class="tav-stepp-card-header">
                    <strong><?php echo esc_html($dim['label']); ?></strong>
                    <span class="tav-text-muted"><?php echo esc_html($dim['lives_on']); ?></span>
                </div>
                <p class="tav-text-muted tav-stepp-def"><?php echo esc_html($dim['definition']); ?></p>
                <div class="tav-stepp-score-row">
                    <?php for ($s = 1; $s <= 5; $s++) : ?>
                        <label class="tav-score-pill"><input type="radio" name="stepp_<?php echo esc_attr($key); ?>" value="<?php echo esc_attr((string) $s); ?>" disabled> <?php echo esc_html((string) $s); ?></label>
                    <?php endfor; ?>
                </div>
                <input type="url" class="tav-input-block" placeholder="<?php esc_attr_e('Evidence URL (required)', 'the-admin-vault'); ?>" disabled>
                <textarea rows="2" placeholder="<?php esc_attr_e('Note', 'the-admin-vault'); ?>" disabled></textarea>
            </div>
        <?php endforeach; ?>
    </div>
</div>
