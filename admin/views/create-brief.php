<?php
/**
 * Backend brief + client creation — Build Spec §10 P1, §9 route 2.
 *
 * The write path lives in includes/brief-backend-create.php.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

if (!tav_user_can('vs_manage_briefs')) {
    echo '<div class="tav-notice tav-notice-error"><p>' . esc_html__('You do not have permission to create briefs.', 'the-admin-vault') . '</p></div>';
    return;
}

$deliverable_types = function_exists('ccc_get_deliverable_type_choices')
    ? ccc_get_deliverable_type_choices()
    : [];
$platform_choices  = function_exists('ccc_get_platform_choices') ? ccc_get_platform_choices() : [];
$risk_choices      = function_exists('ccc_get_risk_tolerance_choices') ? ccc_get_risk_tolerance_choices() : [];
$risk_dimensions   = function_exists('ccc_get_risk_tolerance_dimensions') ? ccc_get_risk_tolerance_dimensions() : [];
$countries         = function_exists('tav_get_country_choices') ? tav_get_country_choices() : [];
$languages         = function_exists('tav_get_language_choices') ? tav_get_language_choices() : [];
$clients           = tav_get_client_user_choices();
$org_type_choices  = function_exists('tav_get_organization_type_choices') ? tav_get_organization_type_choices() : [];
$niche_terms       = get_terms(['taxonomy' => 'vs_niche', 'hide_empty' => false]);
$niche_terms       = is_wp_error($niche_terms) ? [] : $niche_terms;

$risk_short = [
    'low'    => __('Low', 'the-admin-vault'),
    'medium' => __('Medium', 'the-admin-vault'),
    'high'   => __('High', 'the-admin-vault'),
];

$error_message = get_transient('tav_create_brief_error_' . get_current_user_id());
if ($error_message) {
    delete_transient('tav_create_brief_error_' . get_current_user_id());
}

$steps = [
    ['id' => 'client',   'label' => __('Client', 'the-admin-vault')],
    ['id' => 'brief',    'label' => __('Brief', 'the-admin-vault')],
    ['id' => 'creators', 'label' => __('Creators', 'the-admin-vault')],
    ['id' => 'payment',  'label' => __('Payment', 'the-admin-vault')],
];
?>

<div class="tav-page-header tav-cb-header">
    <div>
        <h1 class="tav-page-title"><?php esc_html_e('Create brief', 'the-admin-vault'); ?></h1>
        <p class="tav-page-subtitle"><?php esc_html_e('Four short steps. The roster is matched automatically when you save.', 'the-admin-vault'); ?></p>
    </div>
</div>

<?php if ($error_message) : ?>
    <div class="tav-notice tav-notice-error"><p><?php echo esc_html($error_message); ?></p></div>
<?php endif; ?>

<nav class="tav-cb-steps" aria-label="<?php esc_attr_e('Create brief steps', 'the-admin-vault'); ?>">
    <ol class="tav-cb-steps-list">
        <?php foreach ($steps as $index => $step) : ?>
            <li class="tav-cb-step<?php echo 0 === $index ? ' is-current' : ''; ?>" data-cb-step-item="<?php echo esc_attr((string) $index); ?>">
                <button type="button" class="tav-cb-step-btn" data-cb-goto="<?php echo esc_attr((string) $index); ?>" <?php disabled($index > 0); ?>>
                    <span class="tav-cb-step-num"><?php echo esc_html((string) ($index + 1)); ?></span>
                    <span class="tav-cb-step-label"><?php echo esc_html($step['label']); ?></span>
                </button>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>

<form class="tav-create-brief-form tav-storyteller-form-panel" method="post" action="<?php echo esc_url(tav_get_dashboard_view_url('create-brief')); ?>" novalidate>
    <?php wp_nonce_field('tav_create_brief', 'tav_create_brief_nonce'); ?>
    <input type="hidden" name="view" value="create-brief">

    <p class="tav-cb-step-error" data-cb-error hidden></p>

    <section class="tav-cb-panel" data-cb-panel="0" aria-labelledby="tav-cb-panel-0-title">
        <header class="tav-cb-panel-head">
            <h2 id="tav-cb-panel-0-title" class="tav-cb-panel-title"><?php esc_html_e('Who is this brief for?', 'the-admin-vault'); ?></h2>
            <p class="tav-cb-panel-desc"><?php esc_html_e('Pick an existing client, or add a new organisation.', 'the-admin-vault'); ?></p>
        </header>

        <div class="tav-cb-choices tav-cb-choices--2">
            <label class="tav-cb-choice">
                <input type="radio" name="client_mode" value="existing" checked data-cb-client-mode>
                <span class="tav-cb-choice-body">
                    <span class="tav-cb-choice-title"><?php esc_html_e('Existing client', 'the-admin-vault'); ?></span>
                    <span class="tav-cb-choice-hint"><?php esc_html_e('Attach this brief to an account already on the system.', 'the-admin-vault'); ?></span>
                </span>
            </label>
            <label class="tav-cb-choice">
                <input type="radio" name="client_mode" value="new" data-cb-client-mode>
                <span class="tav-cb-choice-body">
                    <span class="tav-cb-choice-title"><?php esc_html_e('New organisation', 'the-admin-vault'); ?></span>
                    <span class="tav-cb-choice-hint"><?php esc_html_e('Create a client account from a name and email.', 'the-admin-vault'); ?></span>
                </span>
            </label>
        </div>

        <div class="tav-cb-reveal" data-cb-client-existing>
            <div class="tav-form-group">
                <label for="cb_client_id"><?php esc_html_e('Client', 'the-admin-vault'); ?> <span class="tav-cb-req">*</span></label>
                <select id="cb_client_id" name="client_id">
                    <option value=""><?php esc_html_e('Select a client…', 'the-admin-vault'); ?></option>
                    <?php foreach ($clients as $client_id => $label) : ?>
                        <option value="<?php echo esc_attr((string) $client_id); ?>"><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (empty($clients)) : ?>
                    <p class="tav-text-muted"><?php esc_html_e('No client accounts yet — choose New organisation.', 'the-admin-vault'); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="tav-cb-reveal" data-cb-client-new hidden>
            <div class="tav-form-row tav-form-row--2col">
                <div class="tav-form-group">
                    <label for="cb_org_name"><?php esc_html_e('Organisation name', 'the-admin-vault'); ?> <span class="tav-cb-req">*</span></label>
                    <input type="text" id="cb_org_name" name="org_name" placeholder="<?php esc_attr_e('Acme Corp', 'the-admin-vault'); ?>" autocomplete="organization">
                </div>
                <div class="tav-form-group">
                    <label for="cb_contact_email"><?php esc_html_e('Primary contact email', 'the-admin-vault'); ?> <span class="tav-cb-req">*</span></label>
                    <input type="email" id="cb_contact_email" name="contact_email" placeholder="<?php esc_attr_e('name@organisation.com', 'the-admin-vault'); ?>" autocomplete="email">
                    <p class="tav-text-muted"><?php esc_html_e('If this email already has an account we will reuse it.', 'the-admin-vault'); ?></p>
                </div>
            </div>
        </div>

        <div class="tav-form-group">
            <label for="cb_org_type"><?php esc_html_e('Organisation type', 'the-admin-vault'); ?></label>
            <select id="cb_org_type" name="organization_type">
                <?php foreach ($org_type_choices as $val => $lbl) : ?>
                    <option value="<?php echo esc_attr($val); ?>"><?php echo esc_html($lbl); ?></option>
                <?php endforeach; ?>
            </select>
            <p class="tav-text-muted"><?php esc_html_e('Government and political clients get a 30-day clearance window instead of 90.', 'the-admin-vault'); ?></p>
        </div>
    </section>

    <section class="tav-cb-panel" data-cb-panel="1" hidden aria-labelledby="tav-cb-panel-1-title">
        <header class="tav-cb-panel-head">
            <h2 id="tav-cb-panel-1-title" class="tav-cb-panel-title"><?php esc_html_e('What is the brief?', 'the-admin-vault'); ?></h2>
            <p class="tav-cb-panel-desc"><?php esc_html_e('Title, how many creators, and the kind of work.', 'the-admin-vault'); ?></p>
        </header>

        <div class="tav-form-group">
            <label for="cb_title"><?php esc_html_e('Brief title', 'the-admin-vault'); ?> <span class="tav-cb-req">*</span></label>
            <input type="text" id="cb_title" name="title" placeholder="<?php esc_attr_e('e.g. Q4 nutrition amplify — US English', 'the-admin-vault'); ?>">
        </div>

        <div class="tav-form-group">
            <label for="cb_campaign_goal"><?php esc_html_e('Campaign goal', 'the-admin-vault'); ?> <span class="tav-cb-optional"><?php esc_html_e('(optional)', 'the-admin-vault'); ?></span></label>
            <textarea id="cb_campaign_goal" name="campaign_goal" rows="3" placeholder="<?php esc_attr_e('What success looks like for this client…', 'the-admin-vault'); ?>"></textarea>
        </div>

        <div class="tav-cb-count-block">
            <div class="tav-form-group tav-cb-count-input">
                <label for="cb_target_n"><?php esc_html_e('How many creators?', 'the-admin-vault'); ?></label>
                <input type="number" id="cb_target_n" name="target_n" min="1" max="20" value="5" data-cb-target>
            </div>
            <div class="tav-cb-pool" aria-live="polite">
                <div class="tav-cb-pool-item">
                    <span class="tav-cb-pool-value" data-cb-screened>10</span>
                    <span class="tav-cb-pool-label"><?php esc_html_e('We screen', 'the-admin-vault'); ?></span>
                </div>
                <div class="tav-cb-pool-item">
                    <span class="tav-cb-pool-value" data-cb-ranking>8</span>
                    <span class="tav-cb-pool-label"><?php esc_html_e('Client ranks', 'the-admin-vault'); ?></span>
                </div>
            </div>
        </div>

        <div class="tav-form-group tav-cb-form-group--flush">
            <span class="tav-cb-field-label"><?php esc_html_e('Deliverable type', 'the-admin-vault'); ?></span>
            <div class="tav-cb-choices tav-cb-choices--wrap">
                <?php $first_deliverable = true; ?>
                <?php foreach ($deliverable_types as $val => $lbl) : ?>
                    <label class="tav-cb-choice tav-cb-choice--compact">
                        <input type="radio" name="deliverable_type" value="<?php echo esc_attr($val); ?>" <?php checked($first_deliverable); ?>>
                        <span class="tav-cb-choice-body">
                            <span class="tav-cb-choice-title"><?php echo esc_html($lbl); ?></span>
                        </span>
                    </label>
                    <?php $first_deliverable = false; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="tav-cb-panel" data-cb-panel="2" hidden aria-labelledby="tav-cb-panel-2-title">
        <header class="tav-cb-panel-head">
            <h2 id="tav-cb-panel-2-title" class="tav-cb-panel-title"><?php esc_html_e('Who should we look for?', 'the-admin-vault'); ?></h2>
            <p class="tav-cb-panel-desc"><?php esc_html_e('Used to auto-match the roster. Leave a field blank if it does not matter.', 'the-admin-vault'); ?></p>
        </header>

        <div class="tav-form-row tav-form-row--3col">
            <div class="tav-form-group">
                <label for="cb_country"><?php esc_html_e('Country', 'the-admin-vault'); ?></label>
                <select id="cb_country" name="country">
                    <option value=""><?php esc_html_e('Any', 'the-admin-vault'); ?></option>
                    <?php foreach ($countries as $code => $label) : ?>
                        <option value="<?php echo esc_attr($code); ?>"><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="tav-form-group">
                <label for="cb_city"><?php esc_html_e('City', 'the-admin-vault'); ?> <span class="tav-cb-optional"><?php esc_html_e('(optional)', 'the-admin-vault'); ?></span></label>
                <input type="text" id="cb_city" name="city">
            </div>
            <div class="tav-form-group">
                <label for="cb_language"><?php esc_html_e('Language', 'the-admin-vault'); ?> <span class="tav-cb-req">*</span></label>
                <select id="cb_language" name="language">
                    <option value=""><?php esc_html_e('Select…', 'the-admin-vault'); ?></option>
                    <?php foreach ($languages as $code => $label) : ?>
                        <option value="<?php echo esc_attr($code); ?>" <?php selected($code, 'en'); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="tav-form-group">
            <span class="tav-cb-field-label"><?php esc_html_e('Niches', 'the-admin-vault'); ?></span>
            <?php if (empty($niche_terms)) : ?>
                <p class="tav-text-muted"><?php esc_html_e('No niches configured yet.', 'the-admin-vault'); ?></p>
            <?php else : ?>
                <div class="tav-cb-chips">
                    <?php foreach ($niche_terms as $term) : ?>
                        <label class="tav-cb-chip">
                            <input type="checkbox" name="niches[]" value="<?php echo esc_attr((string) $term->term_id); ?>">
                            <span><?php echo esc_html($term->name); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="tav-form-group">
            <span class="tav-cb-field-label"><?php esc_html_e('Platforms', 'the-admin-vault'); ?></span>
            <div class="tav-cb-chips">
                <?php foreach ($platform_choices as $slug => $label) : ?>
                    <label class="tav-cb-chip">
                        <input type="checkbox" name="platforms[]" value="<?php echo esc_attr($slug); ?>">
                        <span><?php echo esc_html($label); ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <p class="tav-text-muted"><?php esc_html_e('Leave empty if the platform does not matter.', 'the-admin-vault'); ?></p>
        </div>

        <div class="tav-form-group">
            <label for="cb_follower_floor"><?php esc_html_e('Minimum followers', 'the-admin-vault'); ?> <span class="tav-cb-optional"><?php esc_html_e('(optional)', 'the-admin-vault'); ?></span></label>
            <input type="number" id="cb_follower_floor" name="follower_floor" min="0" step="1000" placeholder="<?php esc_attr_e('e.g. 10000', 'the-admin-vault'); ?>">
        </div>

        <div class="tav-cb-risk">
            <div class="tav-cb-risk-head">
                <h3 class="tav-cb-risk-title"><?php esc_html_e('Risk tolerance', 'the-admin-vault'); ?></h3>
                <p class="tav-text-muted"><?php esc_html_e('What this client can live with. Borderline findings are weighed against this.', 'the-admin-vault'); ?></p>
            </div>
            <?php foreach ($risk_dimensions as $slug => $dimension) : ?>
                <div class="tav-cb-risk-row">
                    <div class="tav-cb-risk-copy">
                        <span class="tav-cb-risk-label"><?php echo esc_html($dimension['label']); ?></span>
                        <?php if (!empty($dimension['instructions'])) : ?>
                            <span class="tav-text-muted"><?php echo esc_html($dimension['instructions']); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="tav-risk-toggles" role="radiogroup" aria-label="<?php echo esc_attr($dimension['label']); ?>">
                        <?php foreach ($risk_choices as $val => $lbl) : ?>
                            <label class="tav-radio-pill" title="<?php echo esc_attr($lbl); ?>">
                                <input type="radio" name="risk_<?php echo esc_attr($slug); ?>" value="<?php echo esc_attr($val); ?>" <?php checked($val, 'medium'); ?>>
                                <?php echo esc_html($risk_short[$val] ?? ucfirst($val)); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="tav-cb-panel" data-cb-panel="3" hidden aria-labelledby="tav-cb-panel-3-title">
        <header class="tav-cb-panel-head">
            <h2 id="tav-cb-panel-3-title" class="tav-cb-panel-title"><?php esc_html_e('How will they pay?', 'the-admin-vault'); ?></h2>
            <p class="tav-cb-panel-desc"><?php esc_html_e('Assignment cannot start until the brief is paid or the invoice is marked approved.', 'the-admin-vault'); ?></p>
        </header>

        <div class="tav-cb-choices tav-cb-choices--2">
            <label class="tav-cb-choice">
                <input type="radio" name="payment_route" value="stripe_link" checked data-cb-payment-route>
                <span class="tav-cb-choice-body">
                    <span class="tav-cb-choice-title"><?php esc_html_e('Stripe payment link', 'the-admin-vault'); ?></span>
                    <span class="tav-cb-choice-hint"><?php esc_html_e('Client pays by card. The brief waits until Stripe confirms.', 'the-admin-vault'); ?></span>
                </span>
            </label>
            <label class="tav-cb-choice">
                <input type="radio" name="payment_route" value="invoiced" data-cb-payment-route>
                <span class="tav-cb-choice-body">
                    <span class="tav-cb-choice-title"><?php esc_html_e('Invoice', 'the-admin-vault'); ?></span>
                    <span class="tav-cb-choice-hint"><?php esc_html_e('PO and net terms. Use this for institutional buyers.', 'the-admin-vault'); ?></span>
                </span>
            </label>
        </div>

        <div class="tav-form-row tav-form-row--2col">
            <div class="tav-form-group">
                <label for="cb_amount"><?php esc_html_e('Amount', 'the-admin-vault'); ?></label>
                <input type="text" id="cb_amount" name="amount" inputmode="decimal" placeholder="2500">
            </div>
            <div class="tav-form-group" data-cb-invoice-only hidden>
                <label for="cb_po"><?php esc_html_e('PO number', 'the-admin-vault'); ?></label>
                <input type="text" id="cb_po" name="po_number" placeholder="<?php esc_attr_e('Optional', 'the-admin-vault'); ?>">
            </div>
        </div>

        <div class="tav-form-group" data-cb-invoice-only hidden>
            <label class="tav-checkbox-label">
                <input type="checkbox" name="mark_approved" value="1">
                <?php esc_html_e('Invoice already approved — clear the payment gate now', 'the-admin-vault'); ?>
            </label>
        </div>

        <aside class="tav-cb-summary" data-cb-summary>
            <h3 class="tav-cb-summary-title"><?php esc_html_e('Before you create', 'the-admin-vault'); ?></h3>
            <dl class="tav-cb-summary-dl">
                <div><dt><?php esc_html_e('Client', 'the-admin-vault'); ?></dt><dd data-cb-sum="client">—</dd></div>
                <div><dt><?php esc_html_e('Brief', 'the-admin-vault'); ?></dt><dd data-cb-sum="title">—</dd></div>
                <div><dt><?php esc_html_e('Creators', 'the-admin-vault'); ?></dt><dd data-cb-sum="count">—</dd></div>
                <div><dt><?php esc_html_e('Payment', 'the-admin-vault'); ?></dt><dd data-cb-sum="pay">—</dd></div>
            </dl>
        </aside>
    </section>

    <div class="tav-cb-footer">
        <button type="button" class="tav-btn tav-btn-secondary" data-cb-back hidden><?php esc_html_e('Back', 'the-admin-vault'); ?></button>
        <span class="tav-cb-footer-spacer"></span>
        <button type="button" class="tav-btn tav-btn-primary" data-cb-next><?php esc_html_e('Continue', 'the-admin-vault'); ?></button>
        <button type="submit" class="tav-btn tav-btn-primary" data-cb-submit hidden><?php esc_html_e('Create brief', 'the-admin-vault'); ?></button>
    </div>
</form>

<script>
(function () {
    var form = document.querySelector('.tav-create-brief-form');
    if (!form) {
        return;
    }

    var panels = Array.prototype.slice.call(form.querySelectorAll('[data-cb-panel]'));
    var stepItems = Array.prototype.slice.call(document.querySelectorAll('[data-cb-step-item]'));
    var gotoBtns = Array.prototype.slice.call(document.querySelectorAll('[data-cb-goto]'));
    var backBtn = form.querySelector('[data-cb-back]');
    var nextBtn = form.querySelector('[data-cb-next]');
    var submitBtn = form.querySelector('[data-cb-submit]');
    var errorEl = form.querySelector('[data-cb-error]');
    var current = 0;
    var maxReached = 0;

    var existingWrap = form.querySelector('[data-cb-client-existing]');
    var newWrap = form.querySelector('[data-cb-client-new]');
    var clientSelect = form.querySelector('#cb_client_id');
    var orgName = form.querySelector('#cb_org_name');
    var contactEmail = form.querySelector('#cb_contact_email');
    var invoiceOnly = form.querySelectorAll('[data-cb-invoice-only]');
    var target = form.querySelector('[data-cb-target]');
    var screened = form.querySelector('[data-cb-screened]');
    var ranking = form.querySelector('[data-cb-ranking]');

    function clientMode() {
        var checked = form.querySelector('input[name="client_mode"]:checked');
        return checked ? checked.value : 'existing';
    }

    function paymentRoute() {
        var checked = form.querySelector('input[name="payment_route"]:checked');
        return checked ? checked.value : 'stripe_link';
    }

    function applyClientMode() {
        var isNew = clientMode() === 'new';
        existingWrap.hidden = isNew;
        newWrap.hidden = !isNew;
        if (clientSelect) {
            clientSelect.disabled = isNew;
        }
        if (orgName) {
            orgName.disabled = !isNew;
        }
        if (contactEmail) {
            contactEmail.disabled = !isNew;
        }
    }

    function applyPaymentRoute() {
        var invoiced = paymentRoute() === 'invoiced';
        invoiceOnly.forEach(function (el) {
            el.hidden = !invoiced;
        });
        if (current === panels.length - 1) {
            fillSummary();
        }
    }

    function applySizes() {
        var n = Math.max(1, Math.min(20, parseInt(target.value, 10) || 5));
        screened.textContent = String(Math.min(18, Math.max(2 * n, 10)));
        ranking.textContent = String(Math.ceil(n * 1.5));
    }

    function setError(msg) {
        if (!errorEl) {
            return;
        }
        if (!msg) {
            errorEl.hidden = true;
            errorEl.textContent = '';
            return;
        }
        errorEl.hidden = false;
        errorEl.textContent = msg;
    }

    function validate(index) {
        setError('');
        if (index === 0) {
            if (clientMode() === 'existing') {
                if (!clientSelect || !clientSelect.value) {
                    setError(<?php echo wp_json_encode(__('Choose an existing client, or switch to a new organisation.', 'the-admin-vault')); ?>);
                    return false;
                }
            } else {
                if (!orgName || !orgName.value.trim()) {
                    setError(<?php echo wp_json_encode(__('Organisation name is required.', 'the-admin-vault')); ?>);
                    return false;
                }
                if (!contactEmail || !contactEmail.value.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(contactEmail.value.trim())) {
                    setError(<?php echo wp_json_encode(__('A valid contact email is required.', 'the-admin-vault')); ?>);
                    return false;
                }
            }
        }
        if (index === 1) {
            var title = form.querySelector('#cb_title');
            if (!title || !title.value.trim()) {
                setError(<?php echo wp_json_encode(__('Give the brief a title.', 'the-admin-vault')); ?>);
                return false;
            }
        }
        if (index === 2) {
            var language = form.querySelector('#cb_language');
            if (!language || !language.value) {
                setError(<?php echo wp_json_encode(__('Language is required.', 'the-admin-vault')); ?>);
                return false;
            }
        }
        return true;
    }

    function fillSummary() {
        var clientDd = form.querySelector('[data-cb-sum="client"]');
        var titleDd = form.querySelector('[data-cb-sum="title"]');
        var countDd = form.querySelector('[data-cb-sum="count"]');
        var payDd = form.querySelector('[data-cb-sum="pay"]');

        var clientLabel = '—';
        if (clientMode() === 'new') {
            clientLabel = (orgName && orgName.value.trim()) ? orgName.value.trim() : <?php echo wp_json_encode(__('New organisation', 'the-admin-vault')); ?>;
        } else if (clientSelect && clientSelect.selectedIndex > 0) {
            clientLabel = clientSelect.options[clientSelect.selectedIndex].text;
        }
        if (clientDd) {
            clientDd.textContent = clientLabel;
        }

        var title = form.querySelector('#cb_title');
        if (titleDd) {
            titleDd.textContent = title && title.value.trim() ? title.value.trim() : '—';
        }

        if (countDd) {
            countDd.textContent = (target.value || '5') + ' · ' + <?php echo wp_json_encode(__('screen', 'the-admin-vault')); ?> + ' ' + screened.textContent + ' · ' + <?php echo wp_json_encode(__('rank', 'the-admin-vault')); ?> + ' ' + ranking.textContent;
        }

        if (payDd) {
            payDd.textContent = paymentRoute() === 'invoiced'
                ? <?php echo wp_json_encode(__('Invoice', 'the-admin-vault')); ?>
                : <?php echo wp_json_encode(__('Stripe payment link', 'the-admin-vault')); ?>;
        }
    }

    function show(index, opts) {
        var options = opts || {};
        current = index;
        if (index > maxReached) {
            maxReached = index;
        }

        panels.forEach(function (panel, i) {
            panel.hidden = i !== index;
        });

        stepItems.forEach(function (item, i) {
            item.classList.toggle('is-current', i === index);
            item.classList.toggle('is-done', i < index);
            var btn = item.querySelector('[data-cb-goto]');
            if (btn) {
                btn.disabled = i > maxReached;
            }
        });

        backBtn.hidden = index === 0;
        nextBtn.hidden = index === panels.length - 1;
        submitBtn.hidden = index !== panels.length - 1;

        if (index === panels.length - 1) {
            fillSummary();
        }

        if (!options.silent) {
            var first = panels[index].querySelector('input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea');
            if (first && typeof first.focus === 'function') {
                first.focus({ preventScroll: true });
            }
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    form.querySelectorAll('input[name="client_mode"]').forEach(function (input) {
        input.addEventListener('change', applyClientMode);
    });
    form.querySelectorAll('input[name="payment_route"]').forEach(function (input) {
        input.addEventListener('change', applyPaymentRoute);
    });
    target.addEventListener('input', applySizes);

    nextBtn.addEventListener('click', function () {
        if (validate(current)) {
            show(current + 1);
        }
    });

    backBtn.addEventListener('click', function () {
        setError('');
        show(Math.max(0, current - 1));
    });

    gotoBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var i = parseInt(btn.getAttribute('data-cb-goto'), 10);
            if (isNaN(i) || i > maxReached) {
                return;
            }
            setError('');
            show(i);
        });
    });

    form.addEventListener('submit', function (e) {
        var i;
        for (i = 0; i < panels.length; i += 1) {
            if (!validate(i)) {
                e.preventDefault();
                show(i);
                return;
            }
        }
        submitBtn.disabled = true;
    });

    applyClientMode();
    applyPaymentRoute();
    applySizes();
    show(0, { silent: true });
})();
</script>
