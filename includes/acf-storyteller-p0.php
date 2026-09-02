<?php
/**
 * P0 ACF fields for storyteller CPT — record_status, geography, contact, rates.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

add_action('acf/include_fields', 'tav_register_storyteller_p0_acf_fields');

function tav_register_storyteller_p0_acf_fields(): void
{
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    acf_add_local_field_group([
        'key'    => 'group_tav_storyteller_p0',
        'title'  => __('Storyteller P0 Fields', 'the-admin-vault'),
        'fields' => [
            [
                'key'           => 'field_tav_record_status',
                'label'         => __('Record Status', 'the-admin-vault'),
                'name'          => 'record_status',
                'type'          => 'select',
                'choices'       => [
                    'candidate'          => __('Candidate', 'the-admin-vault'),
                    'screened'           => __('Screened', 'the-admin-vault'),
                    'cleared_somewhere'  => __('Cleared Somewhere', 'the-admin-vault'),
                    'flagged'            => __('Flagged', 'the-admin-vault'),
                    'rejected'           => __('Rejected', 'the-admin-vault'),
                    'archived'           => __('Archived', 'the-admin-vault'),
                ],
                'default_value' => 'candidate',
                'wrapper'       => ['width' => '33'],
            ],
            [
                'key'           => 'field_tav_country',
                'label'         => __('Country', 'the-admin-vault'),
                'name'          => 'country',
                'type'          => 'select',
                'choices'       => tav_get_country_choices(),
                'allow_null'    => 1,
                'ui'            => 1,
                'wrapper'       => ['width' => '33'],
            ],
            [
                'key'     => 'field_tav_city',
                'label'   => __('City', 'the-admin-vault'),
                'name'    => 'city',
                'type'    => 'text',
                'wrapper' => ['width' => '33'],
            ],
            [
                'key'           => 'field_tav_languages',
                'label'         => __('Languages', 'the-admin-vault'),
                'name'          => 'languages',
                'type'          => 'select',
                'choices'       => tav_get_language_choices(),
                'multiple'      => 1,
                'ui'            => 1,
                'return_format' => 'value',
                'wrapper'       => ['width' => '50'],
            ],
            [
                'key'           => 'field_tav_contact_email',
                'label'         => __('Contact Email', 'the-admin-vault'),
                'name'          => 'contact_email',
                'type'          => 'email',
                'wrapper'       => ['width' => '50'],
            ],
            [
                'key'     => 'field_tav_manager_contact',
                'label'   => __('Manager Contact', 'the-admin-vault'),
                'name'    => 'manager_contact',
                'type'    => 'text',
                'wrapper' => ['width' => '33'],
            ],
            [
                'key'     => 'field_tav_preferred_channel',
                'label'   => __('Preferred Channel', 'the-admin-vault'),
                'name'    => 'preferred_channel',
                'type'    => 'select',
                'choices' => ['dm' => 'DM', 'email' => 'Email', 'manager' => 'Manager'],
                'allow_null' => 1,
                'wrapper' => ['width' => '33'],
            ],
            [
                'key'           => 'field_tav_takes_sponsored_work',
                'label'         => __('Takes Sponsored Work', 'the-admin-vault'),
                'name'          => 'takes_sponsored_work',
                'type'          => 'true_false',
                'ui'            => 1,
                'default_value' => 0,
                'wrapper'       => ['width' => '33'],
            ],
            [
                'key'     => 'field_tav_rate_range_low',
                'label'   => __('Rate Range Low', 'the-admin-vault'),
                'name'    => 'rate_range_low',
                'type'    => 'number',
                'wrapper' => ['width' => '25'],
            ],
            [
                'key'     => 'field_tav_rate_range_high',
                'label'   => __('Rate Range High', 'the-admin-vault'),
                'name'    => 'rate_range_high',
                'type'    => 'number',
                'wrapper' => ['width' => '25'],
            ],
            [
                'key'            => 'field_tav_rate_as_of',
                'label'          => __('Rate As Of', 'the-admin-vault'),
                'name'           => 'rate_as_of',
                'type'           => 'date_picker',
                'return_format'  => 'Y-m-d',
                'wrapper'        => ['width' => '25'],
            ],
            [
                'key'           => 'field_tav_added_by',
                'label'         => __('Added By', 'the-admin-vault'),
                'name'          => 'added_by',
                'type'          => 'user',
                'return_format' => 'id',
                'wrapper'       => ['width' => '25'],
            ],
            [
                'key'     => 'field_tav_source',
                'label'   => __('Source', 'the-admin-vault'),
                'name'    => 'source',
                'type'    => 'text',
                'wrapper' => ['width' => '50'],
            ],
            [
                'key'           => 'field_tav_internal_tags',
                'label'         => __('Internal Tags', 'the-admin-vault'),
                'name'          => 'internal_tags',
                'type'          => 'taxonomy',
                'taxonomy'      => 'vs_internal_tag',
                'field_type'    => 'multi_select',
                'load_save_terms' => 1,
                'return_format' => 'id',
                'add_term'      => 1,
                'wrapper'       => ['width' => '50'],
            ],
            [
                'key'          => 'field_tav_engaged_with',
                'label'        => __('Engaged With (clients)', 'the-admin-vault'),
                'name'         => 'engaged_with',
                'type'         => 'user',
                'role'         => ['um_client'],
                'multiple'     => 1,
                'return_format'=> 'id',
                'instructions' => __('Client accounts this creator has been delivered to. Auto-populated on clearance delivery.', 'the-admin-vault'),
                'wrapper'      => ['width' => '100'],
            ],
        ],
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'storyteller']]],
        'menu_order' => 1,
        'active'     => true,
    ]);
}
