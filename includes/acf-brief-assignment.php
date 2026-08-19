<?php
/**
 * ACF — brief assignment block on Request (P1).
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

add_action('acf/include_fields', 'tav_register_brief_assignment_acf_fields');

function tav_register_brief_assignment_acf_fields(): void
{
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    acf_add_local_field_group([
        'key'    => 'group_tav_brief_assignment',
        'title'  => __('Brief Assignment (P1)', 'the-admin-vault'),
        'fields' => [
            [
                'key'        => 'field_ba_block',
                'label'      => __('Researcher Assignment', 'the-admin-vault'),
                'name'       => 'brief_assignment',
                'type'       => 'group',
                'layout'     => 'block',
                'sub_fields' => [
                    [
                        'key'           => 'field_ba_researcher',
                        'label'         => __('Primary Researcher', 'the-admin-vault'),
                        'name'          => 'researcher_id',
                        'type'          => 'user',
                        'role'          => ['vs_researcher', 'administrator'],
                        'return_format' => 'id',
                        'allow_null'    => 1,
                    ],
                    [
                        'key'           => 'field_ba_backup',
                        'label'         => __('Backup Researcher', 'the-admin-vault'),
                        'name'          => 'backup_researcher_id',
                        'type'          => 'user',
                        'role'          => ['vs_researcher', 'administrator'],
                        'return_format' => 'id',
                        'allow_null'    => 1,
                    ],
                    [
                        'key'     => 'field_ba_status',
                        'label'   => __('Assignment Status', 'the-admin-vault'),
                        'name'    => 'assignment_status',
                        'type'    => 'select',
                        'choices' => tav_get_assignment_status_choices(),
                        'default_value' => 'unassigned',
                    ],
                    [
                        'key'            => 'field_ba_offered_at',
                        'label'          => __('Offered At', 'the-admin-vault'),
                        'name'           => 'offered_at',
                        'type'           => 'date_time_picker',
                        'return_format'  => 'Y-m-d H:i:s',
                        'display_format' => 'Y-m-d H:i',
                    ],
                    [
                        'key'            => 'field_ba_deadline',
                        'label'          => __('Response Deadline', 'the-admin-vault'),
                        'name'           => 'response_deadline',
                        'type'           => 'date_time_picker',
                        'return_format'  => 'Y-m-d H:i:s',
                        'display_format' => 'Y-m-d H:i',
                    ],
                    [
                        'key'            => 'field_ba_accepted_at',
                        'label'          => __('Accepted At', 'the-admin-vault'),
                        'name'           => 'accepted_at',
                        'type'           => 'date_time_picker',
                        'return_format'  => 'Y-m-d H:i:s',
                        'display_format' => 'Y-m-d H:i',
                    ],
                    [
                        'key'            => 'field_ba_declined_at',
                        'label'          => __('Declined At', 'the-admin-vault'),
                        'name'           => 'declined_at',
                        'type'           => 'date_time_picker',
                        'return_format'  => 'Y-m-d H:i:s',
                        'display_format' => 'Y-m-d H:i',
                    ],
                    [
                        'key'           => 'field_ba_assigned_by',
                        'label'         => __('Assigned By', 'the-admin-vault'),
                        'name'          => 'assigned_by',
                        'type'          => 'user',
                        'return_format' => 'id',
                        'allow_null'    => 1,
                    ],
                    [
                        'key'   => 'field_ba_declined_reason',
                        'label' => __('Decline Reason', 'the-admin-vault'),
                        'name'  => 'declined_reason',
                        'type'  => 'textarea',
                        'rows'  => 2,
                    ],
                    [
                        'key'           => 'field_ba_previous_researcher',
                        'label'         => __('Previous Researcher', 'the-admin-vault'),
                        'name'          => 'previous_researcher_id',
                        'type'          => 'user',
                        'return_format' => 'id',
                        'allow_null'    => 1,
                    ],
                ],
            ],
        ],
        'location' => [
            [
                [
                    'param'    => 'post_type',
                    'operator' => '==',
                    'value'    => 'request',
                ],
            ],
        ],
        'menu_order' => 5,
        'position'   => 'normal',
        'style'      => 'default',
    ]);
}
