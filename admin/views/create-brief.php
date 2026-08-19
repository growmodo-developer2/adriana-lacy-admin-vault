<?php
/**
 * Backend brief + client creation — Build Spec §10 P1, §9 route 2 (UI shell).
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

if (!current_user_can('edit_storytellers')) {
    echo '<div class="tav-notice tav-notice-error"><p>' . esc_html__('You do not have permission to create briefs.', 'the-admin-vault') . '</p></div>';
    return;
}

$deliverable_types = [
    'amplify'   => __('Amplify published work', 'the-admin-vault'),
    'original'  => __('Original content', 'the-admin-vault'),
    'on_camera' => __('On-camera', 'the-admin-vault'),
    'event'     => __('Event or panel', 'the-admin-vault'),
    'advisory'  => __('Advisory', 'the-admin-vault'),
];

$risk_levels = ['low' => __('Low', 'the-admin-vault'), 'medium' => __('Medium', 'the-admin-vault'), 'high' => __('High', 'the-admin-vault')];
?>

<div class="tav-page-header">
    <div>
        <h1 class="tav-page-title"><?php esc_html_e('Create Brief (Backend)', 'the-admin-vault'); ?></h1>
        <p class="tav-page-subtitle"><?php esc_html_e('Create a client and brief without self-serve intake; issue payment link or mark invoiced.', 'the-admin-vault'); ?></p>
    </div>
</div>

<?php tav_render_ui_shell_notice('§10 P1 — Backend brief creation'); ?>

<form class="tav-form-shell tav-create-brief-form" method="post" action="#">
    <fieldset class="tav-card" style="margin-bottom: 1.5rem;">
        <legend class="tav-card-title"><?php esc_html_e('Client', 'the-admin-vault'); ?></legend>
        <div class="tav-bc-form-grid">
            <div class="tav-form-group">
                <label for="cb_client_mode"><?php esc_html_e('Client', 'the-admin-vault'); ?></label>
                <select id="cb_client_mode" name="client_mode" disabled>
                    <option><?php esc_html_e('Select existing client', 'the-admin-vault'); ?></option>
                    <option><?php esc_html_e('Create new client organisation', 'the-admin-vault'); ?></option>
                </select>
            </div>
            <div class="tav-form-group">
                <label for="cb_org_name"><?php esc_html_e('Organisation name', 'the-admin-vault'); ?></label>
                <input type="text" id="cb_org_name" name="org_name" placeholder="<?php esc_attr_e('Acme Corp', 'the-admin-vault'); ?>" disabled>
            </div>
            <div class="tav-form-group">
                <label for="cb_contact_email"><?php esc_html_e('Primary contact email', 'the-admin-vault'); ?></label>
                <input type="email" id="cb_contact_email" name="contact_email" disabled>
            </div>
        </div>
    </fieldset>

    <fieldset class="tav-card" style="margin-bottom: 1.5rem;">
        <legend class="tav-card-title"><?php esc_html_e('Brief — §6 intake fields', 'the-admin-vault'); ?></legend>
        <div class="tav-bc-form-grid">
            <div class="tav-form-group">
                <label for="cb_title"><?php esc_html_e('Brief title', 'the-admin-vault'); ?></label>
                <input type="text" id="cb_title" name="title" disabled>
            </div>
            <div class="tav-form-group">
                <label for="cb_target_n"><?php esc_html_e('Target creator count (N)', 'the-admin-vault'); ?></label>
                <input type="number" id="cb_target_n" name="target_n" min="1" max="10" value="5" disabled>
            </div>
            <div class="tav-form-group">
                <label><?php esc_html_e('Derived pool sizes', 'the-admin-vault'); ?></label>
                <p class="tav-text-muted"><?php esc_html_e('Screened pool: max(2N, 10) capped at 18 · Ranking size: ceil(N × 1.5)', 'the-admin-vault'); ?></p>
                <p><strong><?php esc_html_e('Screened:', 'the-admin-vault'); ?></strong> 10 &middot; <strong><?php esc_html_e('Ranking:', 'the-admin-vault'); ?></strong> 8</p>
            </div>
            <div class="tav-form-group">
                <label for="cb_country"><?php esc_html_e('Country', 'the-admin-vault'); ?></label>
                <select id="cb_country" name="country" disabled><option><?php esc_html_e('United States', 'the-admin-vault'); ?></option></select>
            </div>
            <div class="tav-form-group">
                <label for="cb_city"><?php esc_html_e('City (optional)', 'the-admin-vault'); ?></label>
                <input type="text" id="cb_city" name="city" disabled>
            </div>
            <div class="tav-form-group">
                <label for="cb_language"><?php esc_html_e('Language (required)', 'the-admin-vault'); ?></label>
                <select id="cb_language" name="language" disabled><option><?php esc_html_e('English', 'the-admin-vault'); ?></option></select>
            </div>
            <div class="tav-form-group">
                <label for="cb_platforms"><?php esc_html_e('Platforms', 'the-admin-vault'); ?></label>
                <select id="cb_platforms" name="platforms[]" multiple disabled>
                    <option>Instagram</option><option>TikTok</option><option>YouTube</option>
                </select>
            </div>
            <div class="tav-form-group">
                <label for="cb_follower_floor"><?php esc_html_e('Follower floor', 'the-admin-vault'); ?></label>
                <input type="number" id="cb_follower_floor" name="follower_floor" disabled>
            </div>
            <div class="tav-form-group">
                <label for="cb_deliverable"><?php esc_html_e('Deliverable type', 'the-admin-vault'); ?></label>
                <select id="cb_deliverable" name="deliverable_type" disabled>
                    <?php foreach ($deliverable_types as $val => $lbl) : ?>
                        <option value="<?php echo esc_attr($val); ?>"><?php echo esc_html($lbl); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="tav-form-group">
                <label for="cb_budget"><?php esc_html_e('Budget range per creator', 'the-admin-vault'); ?></label>
                <input type="text" id="cb_budget" name="budget_range" placeholder="$2,000 – $5,000" disabled>
            </div>
        </div>

        <h3 class="tav-subsection-title"><?php esc_html_e('Risk tolerance', 'the-admin-vault'); ?></h3>
        <p class="tav-text-muted"><?php esc_html_e('Low / medium / high for each dimension — scored against findings at clearance.', 'the-admin-vault'); ?></p>
        <div class="tav-bc-form-grid">
            <?php foreach ([
                'risk_political'   => __('Political outspokenness', 'the-admin-vault'),
                'risk_commercial'  => __('Own commercial product lines', 'the-admin-vault'),
                'risk_criticism'   => __('Prior public criticism of institutions', 'the-admin-vault'),
            ] as $name => $label) : ?>
                <div class="tav-form-group">
                    <label><?php echo esc_html($label); ?></label>
                    <div class="tav-risk-toggles">
                        <?php foreach ($risk_levels as $val => $lvl) : ?>
                            <label class="tav-radio-pill"><input type="radio" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($val); ?>" disabled> <?php echo esc_html($lvl); ?></label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </fieldset>

    <fieldset class="tav-card" style="margin-bottom: 1.5rem;">
        <legend class="tav-card-title"><?php esc_html_e('Payment route — §9', 'the-admin-vault'); ?></legend>
        <div class="tav-bc-form-grid">
            <div class="tav-form-group">
                <label><?php esc_html_e('Route', 'the-admin-vault'); ?></label>
                <div class="tav-risk-toggles">
                    <label class="tav-radio-pill"><input type="radio" name="payment_route" value="stripe_link" checked disabled> <?php esc_html_e('Stripe payment link', 'the-admin-vault'); ?></label>
                    <label class="tav-radio-pill"><input type="radio" name="payment_route" value="invoiced" disabled> <?php esc_html_e('Invoiced (PO / net terms)', 'the-admin-vault'); ?></label>
                </div>
            </div>
            <div class="tav-form-group">
                <label for="cb_po"><?php esc_html_e('PO number (invoiced)', 'the-admin-vault'); ?></label>
                <input type="text" id="cb_po" name="po_number" disabled>
            </div>
            <div class="tav-form-group">
                <label for="cb_amount"><?php esc_html_e('Amount', 'the-admin-vault'); ?></label>
                <input type="text" id="cb_amount" name="amount" disabled>
            </div>
        </div>
        <p class="tav-text-muted"><?php esc_html_e('On save: auto roster match runs, sourced BriefCandidate rows created, roster coverage % stored.', 'the-admin-vault'); ?></p>
    </fieldset>

    <div class="tav-bc-form-actions">
        <button type="button" class="tav-btn tav-btn-secondary" disabled><?php esc_html_e('Save draft', 'the-admin-vault'); ?></button>
        <button type="button" class="tav-btn tav-btn-primary" disabled><?php esc_html_e('Create brief & send payment link', 'the-admin-vault'); ?></button>
    </div>
</form>
