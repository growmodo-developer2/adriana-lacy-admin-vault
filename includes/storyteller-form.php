<?php
/**
 * Creator add/edit form helpers — validation, sticky POST, row markup.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

/**
 * @return array<string, string>
 */
function tav_enqueue_storyteller_form_assets(): void
{
    wp_enqueue_media();

    $form_js = TAV_PLUGIN_DIR . 'assets/js/storyteller-form.js';
    wp_enqueue_script(
        'tav-storyteller-form',
        TAV_PLUGIN_URL . 'assets/js/storyteller-form.js',
        ['jquery'],
        file_exists($form_js) ? (string) filemtime($form_js) : TAV_VERSION,
        true
    );

    wp_localize_script('tav-storyteller-form', 'tavStorytellerForm', [
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('tav_dashboard_nonce'),
        'today'   => current_time('Y-m-d'),
        'i18n'    => [
            'selectImage'      => __('Select profile image', 'the-admin-vault'),
            'useImage'         => __('Use this image', 'the-admin-vault'),
            'mediaUnavailable' => __('Image library is not available in this session. Save the record, then add a photo from WordPress Admin.', 'the-admin-vault'),
            'firstName'        => __('Enter a first name.', 'the-admin-vault'),
            'country'          => __('Select a country.', 'the-admin-vault'),
            'languages'        => __('Select at least one language.', 'the-admin-vault'),
            'platform'         => __('Add at least one platform with a handle.', 'the-admin-vault'),
            'platformPair'     => __('Each platform row needs both a network and a handle.', 'the-admin-vault'),
            'email'            => __('Enter a valid contact email, or leave it blank.', 'the-admin-vault'),
            'rateRange'        => __('Rate range high cannot be lower than rate range low.', 'the-admin-vault'),
            'engagementBlock'  => __('Above 40% — this will be rejected on save.', 'the-admin-vault'),
            'engagementWarn'   => __('Above 15% — verify before saving.', 'the-admin-vault'),
            'handleExists'     => __('This handle already exists. Open the existing record instead of creating a duplicate:', 'the-admin-vault'),
            'similarName'      => __('A similar name is already on the roster. This is a warning — handles change. Existing records:', 'the-admin-vault'),
        ],
    ]);
}

/**
 * @return array<string, string>
 */
function tav_get_storyteller_platform_choices(): array
{
    return [
        'instagram' => __('Instagram', 'the-admin-vault'),
        'tiktok'    => __('TikTok', 'the-admin-vault'),
        'youtube'   => __('YouTube', 'the-admin-vault'),
        'twitter'   => __('X / Twitter', 'the-admin-vault'),
        'facebook'  => __('Facebook', 'the-admin-vault'),
        'linkedin'  => __('LinkedIn', 'the-admin-vault'),
        'website'   => __('Website', 'the-admin-vault'),
        'other'     => __('Other', 'the-admin-vault'),
    ];
}

/**
 * @return array<string, mixed>
 */
function tav_get_empty_platform_row(): array
{
    return [
        'platform_name'     => '',
        'handle'            => '',
        'follower_count'    => '',
        'engagement_rate'   => '',
        'profile_url'       => '',
        'figures_as_of'     => current_time('Y-m-d'),
        'denominator_type'  => 'follower',
        'sample_size'       => 12,
        'normalized_handle' => '',
    ];
}

/**
 * @return array<string, mixed>
 */
function tav_get_empty_sample_row(): array
{
    return [
        'content_title' => '',
        'platform'      => '',
        'view_count'    => '',
        'url'           => '',
    ];
}

function tav_storyteller_form_notice_key(): string
{
    return 'tav_storyteller_form_' . get_current_user_id();
}

/**
 * Keep submitted values after a failed save so the operator does not retype.
 *
 * @param array<string, mixed> $payload
 */
function tav_store_storyteller_form_error(string $message, array $payload = []): void
{
    set_transient(
        tav_storyteller_form_notice_key(),
        [
            'message' => $message,
            'payload' => $payload,
        ],
        10 * MINUTE_IN_SECONDS
    );
}

/**
 * @return array{message: string, payload: array<string, mixed>}|null
 */
function tav_consume_storyteller_form_error(): ?array
{
    $key  = tav_storyteller_form_notice_key();
    $data = get_transient($key);
    if (!is_array($data)) {
        return null;
    }

    delete_transient($key);

    return [
        'message' => (string) ($data['message'] ?? ''),
        'payload' => is_array($data['payload'] ?? null) ? $data['payload'] : [],
    ];
}

function tav_redirect_storyteller_form_error(int $post_id, string $message, array $payload = []): void
{
    tav_store_storyteller_form_error($message, $payload);

    $url = $post_id > 0
        ? tav_get_dashboard_view_url('edit-teller', ['post_id' => $post_id])
        : tav_get_dashboard_view_url('add-teller');

    wp_safe_redirect($url);
    exit;
}

/**
 * @return array<string, mixed>
 */
function tav_collect_storyteller_form_payload(): array
{
    $platforms = [];
    if (!empty($_POST['platforms']) && is_array($_POST['platforms'])) {
        foreach ($_POST['platforms'] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $platforms[] = [
                'platform_name'    => sanitize_text_field($row['platform_name'] ?? ''),
                'handle'           => sanitize_text_field($row['handle'] ?? ''),
                'follower_count'   => sanitize_text_field((string) ($row['follower_count'] ?? '')),
                'engagement_rate'  => sanitize_text_field((string) ($row['engagement_rate'] ?? '')),
                'profile_url'      => esc_url_raw($row['profile_url'] ?? ''),
                'figures_as_of'    => sanitize_text_field($row['figures_as_of'] ?? ''),
                'denominator_type' => sanitize_text_field($row['denominator_type'] ?? 'follower'),
                'sample_size'      => sanitize_text_field((string) ($row['sample_size'] ?? '12')),
            ];
        }
    }

    $samples = [];
    if (!empty($_POST['sample_work']) && is_array($_POST['sample_work'])) {
        foreach ($_POST['sample_work'] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $samples[] = [
                'content_title' => sanitize_text_field($row['content_title'] ?? ''),
                'platform'      => sanitize_text_field($row['platform'] ?? ''),
                'view_count'    => sanitize_text_field((string) ($row['view_count'] ?? '')),
                'url'           => esc_url_raw($row['url'] ?? ''),
            ];
        }
    }

    return [
        'first_name'            => sanitize_text_field($_POST['first_name'] ?? ''),
        'last_name'             => sanitize_text_field($_POST['last_name'] ?? ''),
        'bio'                   => sanitize_textarea_field($_POST['bio'] ?? ''),
        'country'               => sanitize_text_field($_POST['country'] ?? ''),
        'city'                  => sanitize_text_field($_POST['city'] ?? ''),
        'record_status'         => sanitize_key((string) ($_POST['record_status'] ?? 'candidate')),
        'languages'             => isset($_POST['languages']) ? array_map('sanitize_text_field', (array) $_POST['languages']) : [],
        'contact_email'         => sanitize_email($_POST['contact_email'] ?? ''),
        'takes_sponsored_work'  => isset($_POST['takes_sponsored_work']) ? 1 : 0,
        'engaged_with'          => array_map('intval', (array) ($_POST['engaged_with'] ?? [])),
        'rate_range_low'        => sanitize_text_field((string) ($_POST['rate_range_low'] ?? '')),
        'rate_range_high'       => sanitize_text_field((string) ($_POST['rate_range_high'] ?? '')),
        'rate_as_of'            => sanitize_text_field((string) ($_POST['rate_as_of'] ?? '')),
        'profile_image'         => (int) ($_POST['profile_image'] ?? 0),
        'date_added'            => sanitize_text_field((string) ($_POST['date_added'] ?? '')),
        'niche'                 => array_map('intval', (array) ($_POST['niche'] ?? [])),
        'internal_tags'         => array_map('intval', (array) ($_POST['internal_tags'] ?? [])),
        'platforms'             => $platforms,
        'sample_work'           => $samples,
    ];
}

/**
 * @param array<string, mixed> $payload
 */
function tav_validate_storyteller_form_payload(array $payload): WP_Error|true
{
    $errors = new WP_Error();

    if (trim((string) ($payload['first_name'] ?? '')) === '') {
        $errors->add('first_name', __('Enter a first name.', 'the-admin-vault'));
    }

    $country = (string) ($payload['country'] ?? '');
    if ($country === '' || !array_key_exists($country, tav_get_country_choices())) {
        $errors->add('country', __('Select a country.', 'the-admin-vault'));
    }

    $languages = array_values(array_intersect((array) ($payload['languages'] ?? []), array_keys(tav_get_language_choices())));
    if ($languages === []) {
        $errors->add('languages', __('Select at least one language.', 'the-admin-vault'));
    }

    $email = (string) ($payload['contact_email'] ?? '');
    if ($email !== '' && !is_email($email)) {
        $errors->add('contact_email', __('Enter a valid contact email, or leave it blank.', 'the-admin-vault'));
    }

    $low  = trim((string) ($payload['rate_range_low'] ?? ''));
    $high = trim((string) ($payload['rate_range_high'] ?? ''));
    if ($low !== '' && $high !== '' && (int) $high < (int) $low) {
        $errors->add('rate_range', __('Rate range high cannot be lower than rate range low.', 'the-admin-vault'));
    }

    $complete_platforms = 0;
    foreach ((array) ($payload['platforms'] ?? []) as $row) {
        $platform = trim((string) ($row['platform_name'] ?? ''));
        $handle   = trim((string) ($row['handle'] ?? ''));
        if ($platform === '' && $handle === '') {
            continue;
        }
        if ($platform === '' || $handle === '') {
            $errors->add('platforms', __('Each platform row needs both a network and a handle.', 'the-admin-vault'));
            break;
        }
        $complete_platforms++;
    }

    if ($complete_platforms < 1) {
        $errors->add('platforms', __('Add at least one platform with a handle. Roster matching uses this.', 'the-admin-vault'));
    }

    if ($errors->has_errors()) {
        return $errors;
    }

    return true;
}

/**
 * @param array<string, mixed> $row
 */
function tav_render_storyteller_platform_row(int $index, array $row, bool $can_remove = false): void
{
    $choices = tav_get_storyteller_platform_choices();
    $denoms  = tav_get_denominator_type_choices();
    ?>
    <div class="tav-repeater-row tav-platform-row tav-st-card" data-index="<?php echo esc_attr((string) $index); ?>">
        <?php if ($can_remove) : ?>
            <button type="button" class="tav-repeater-remove tav-st-card-remove" aria-label="<?php esc_attr_e('Remove platform', 'the-admin-vault'); ?>">&times;</button>
        <?php endif; ?>
        <div class="tav-form-row tav-form-row--4col">
            <div class="tav-form-group">
                <label><?php esc_html_e('Platform', 'the-admin-vault'); ?> <span class="tav-cb-req">*</span></label>
                <select name="platforms[<?php echo (int) $index; ?>][platform_name]">
                    <option value=""><?php esc_html_e('Select…', 'the-admin-vault'); ?></option>
                    <?php foreach ($choices as $val => $label) : ?>
                        <option value="<?php echo esc_attr($val); ?>" <?php selected($row['platform_name'] ?? '', $val); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="tav-form-group">
                <label><?php esc_html_e('Handle', 'the-admin-vault'); ?> <span class="tav-cb-req">*</span></label>
                <input type="text" name="platforms[<?php echo (int) $index; ?>][handle]" value="<?php echo esc_attr($row['handle'] ?? ''); ?>" placeholder="@handle" autocomplete="off">
            </div>
            <div class="tav-form-group">
                <label><?php esc_html_e('Followers', 'the-admin-vault'); ?></label>
                <input type="number" min="0" name="platforms[<?php echo (int) $index; ?>][follower_count]" value="<?php echo esc_attr((string) ($row['follower_count'] ?? '')); ?>" placeholder="10000">
            </div>
            <div class="tav-form-group">
                <label><?php esc_html_e('Engagement %', 'the-admin-vault'); ?></label>
                <input type="number" step="0.01" min="0" max="40" name="platforms[<?php echo (int) $index; ?>][engagement_rate]" value="<?php echo esc_attr((string) ($row['engagement_rate'] ?? '')); ?>" placeholder="3.5" class="tav-engagement-input">
            </div>
        </div>
        <div class="tav-form-row tav-form-row--4col tav-platform-row-meta">
            <div class="tav-form-group">
                <label class="tav-sublabel"><?php esc_html_e('Profile URL', 'the-admin-vault'); ?></label>
                <input type="url" name="platforms[<?php echo (int) $index; ?>][profile_url]" value="<?php echo esc_attr($row['profile_url'] ?? ''); ?>" placeholder="https://">
            </div>
            <div class="tav-form-group">
                <label class="tav-sublabel"><?php esc_html_e('Figures as of', 'the-admin-vault'); ?></label>
                <input type="date" name="platforms[<?php echo (int) $index; ?>][figures_as_of]" value="<?php echo esc_attr($row['figures_as_of'] ?? ''); ?>">
            </div>
            <div class="tav-form-group">
                <label class="tav-sublabel"><?php esc_html_e('Denominator', 'the-admin-vault'); ?></label>
                <select name="platforms[<?php echo (int) $index; ?>][denominator_type]">
                    <?php foreach ($denoms as $val => $label) : ?>
                        <option value="<?php echo esc_attr($val); ?>" <?php selected($row['denominator_type'] ?? 'follower', $val); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="tav-form-group">
                <label class="tav-sublabel"><?php esc_html_e('Sample size', 'the-admin-vault'); ?></label>
                <input type="number" min="1" name="platforms[<?php echo (int) $index; ?>][sample_size]" value="<?php echo esc_attr((string) ($row['sample_size'] ?? 12)); ?>">
            </div>
        </div>
        <p class="tav-field-hint tav-st-normalized">
            <?php esc_html_e('Normalized handle (set on save):', 'the-admin-vault'); ?>
            <code><?php echo esc_html(($row['normalized_handle'] ?? '') !== '' ? (string) $row['normalized_handle'] : '—'); ?></code>
        </p>
    </div>
    <?php
}

/**
 * @param array<string, mixed> $row
 */
function tav_render_storyteller_sample_row(int $index, array $row, bool $can_remove = false): void
{
    $choices = tav_get_storyteller_platform_choices();
    ?>
    <div class="tav-repeater-row tav-sample-row tav-st-card" data-index="<?php echo esc_attr((string) $index); ?>">
        <?php if ($can_remove) : ?>
            <button type="button" class="tav-repeater-remove tav-st-card-remove" aria-label="<?php esc_attr_e('Remove sample', 'the-admin-vault'); ?>">&times;</button>
        <?php endif; ?>
        <div class="tav-form-row tav-form-row--4col">
            <div class="tav-form-group">
                <label><?php esc_html_e('Title', 'the-admin-vault'); ?></label>
                <input type="text" name="sample_work[<?php echo (int) $index; ?>][content_title]" value="<?php echo esc_attr($row['content_title'] ?? ''); ?>" placeholder="<?php esc_attr_e('Piece of work', 'the-admin-vault'); ?>">
            </div>
            <div class="tav-form-group">
                <label><?php esc_html_e('Platform', 'the-admin-vault'); ?></label>
                <select name="sample_work[<?php echo (int) $index; ?>][platform]">
                    <option value=""><?php esc_html_e('Select…', 'the-admin-vault'); ?></option>
                    <?php foreach ($choices as $val => $label) : ?>
                        <option value="<?php echo esc_attr($val); ?>" <?php selected($row['platform'] ?? '', $val); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="tav-form-group">
                <label><?php esc_html_e('Views', 'the-admin-vault'); ?></label>
                <input type="number" min="0" name="sample_work[<?php echo (int) $index; ?>][view_count]" value="<?php echo esc_attr((string) ($row['view_count'] ?? '')); ?>">
            </div>
            <div class="tav-form-group">
                <label><?php esc_html_e('URL', 'the-admin-vault'); ?></label>
                <input type="url" name="sample_work[<?php echo (int) $index; ?>][url]" value="<?php echo esc_attr($row['url'] ?? ''); ?>" placeholder="https://">
            </div>
        </div>
    </div>
    <?php
}

/**
 * @param array<string, string> $choices
 * @param array<int|string>     $selected
 */
function tav_render_choice_chips(string $name, array $choices, array $selected, bool $multiple = true): void
{
    $selected = array_map('strval', $selected);
    ?>
    <div class="tav-cb-chips" role="<?php echo $multiple ? 'group' : 'radiogroup'; ?>">
        <?php foreach ($choices as $val => $label) : ?>
            <label class="tav-cb-chip">
                <input type="<?php echo $multiple ? 'checkbox' : 'radio'; ?>" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr((string) $val); ?>" <?php checked(in_array((string) $val, $selected, true)); ?>>
                <span><?php echo esc_html($label); ?></span>
            </label>
        <?php endforeach; ?>
    </div>
    <?php
}
