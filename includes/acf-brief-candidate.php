<?php
/**
 * ACF field group — BriefCandidate junction (P0).
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

add_action('acf/include_fields', 'tav_register_brief_candidate_acf_fields');

function tav_register_brief_candidate_acf_fields(): void
{
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    acf_add_local_field_group([
        'key'    => 'group_tav_brief_candidate',
        'title'  => __('Brief Candidate Data', 'the-admin-vault'),
        'fields' => [
            [
                'key'           => 'field_bc_creator',
                'label'         => __('Creator', 'the-admin-vault'),
                'name'          => 'creator',
                'type'          => 'post_object',
                'post_type'     => ['storyteller'],
                'return_format' => 'id',
                'required'      => 1,
                'wrapper'       => ['width' => '50'],
            ],
            [
                'key'           => 'field_bc_brief',
                'label'         => __('Brief', 'the-admin-vault'),
                'name'          => 'brief',
                'type'          => 'post_object',
                'post_type'     => ['request'],
                'return_format' => 'id',
                'required'      => 1,
                'wrapper'       => ['width' => '50'],
            ],
            [
                'key'           => 'field_bc_stage',
                'label'         => __('Stage', 'the-admin-vault'),
                'name'          => 'stage',
                'type'          => 'select',
                'choices'       => tav_get_brief_candidate_stage_choices(),
                'default_value' => 'sourced',
                'required'      => 1,
                'wrapper'       => ['width' => '33'],
            ],
            [
                'key'           => 'field_bc_visibility',
                'label'         => __('Visibility', 'the-admin-vault'),
                'name'          => 'visibility',
                'type'          => 'select',
                'choices'       => tav_get_visibility_choices(),
                'default_value' => 'internal',
                'required'      => 1,
                'wrapper'       => ['width' => '33'],
            ],
            [
                'key'     => 'field_bc_client_rank',
                'label'   => __('Client Rank', 'the-admin-vault'),
                'name'    => 'client_rank',
                'type'    => 'number',
                'wrapper' => ['width' => '33'],
            ],
            [
                'key'   => 'field_bc_fit_rationale',
                'label' => __('Fit Rationale', 'the-admin-vault'),
                'name'  => 'fit_rationale',
                'type'  => 'textarea',
                'rows'  => 2,
                'instructions' => __('One line, client-visible at screened stage.', 'the-admin-vault'),
            ],
            [
                'key'        => 'field_bc_screening_block',
                'label'      => __('Screening Block', 'the-admin-vault'),
                'name'       => 'screening_block',
                'type'       => 'group',
                'layout'     => 'block',
                'sub_fields' => [
                    ['key' => 'field_bc_sb_checklist_version', 'label' => __('Checklist Version', 'the-admin-vault'), 'name' => 'disqualifier_checklist_version', 'type' => 'text'],
                    ['key' => 'field_bc_sb_dq_checked', 'label' => __('Disqualifier Checked (JSON)', 'the-admin-vault'), 'name' => 'disqualifier_checked', 'type' => 'textarea', 'rows' => 2, 'instructions' => __('Stored by brief workspace UI.', 'the-admin-vault')],
                    ['key' => 'field_bc_sb_auth_result', 'label' => __('Audience Authenticity Result', 'the-admin-vault'), 'name' => 'audience_authenticity_result', 'type' => 'select', 'choices' => ['pass' => 'Pass', 'review' => 'Review', 'fail' => 'Fail'], 'allow_null' => 1],
                    ['key' => 'field_bc_sb_auth_method', 'label' => __('Authenticity Method', 'the-admin-vault'), 'name' => 'audience_authenticity_method', 'type' => 'text'],
                    ['key' => 'field_bc_sb_auth_date', 'label' => __('Authenticity Date', 'the-admin-vault'), 'name' => 'audience_authenticity_date', 'type' => 'date_picker', 'return_format' => 'Y-m-d'],
                    ['key' => 'field_bc_sb_screened_by', 'label' => __('Screened By', 'the-admin-vault'), 'name' => 'screened_by', 'type' => 'user', 'return_format' => 'id'],
                    ['key' => 'field_bc_sb_screened_on', 'label' => __('Screened On', 'the-admin-vault'), 'name' => 'screened_on', 'type' => 'date_time_picker', 'return_format' => 'Y-m-d H:i:s'],
                ],
            ],
            [
                'key'        => 'field_bc_interest_block',
                'label'      => __('Interest Block', 'the-admin-vault'),
                'name'       => 'interest_block',
                'type'       => 'group',
                'layout'     => 'block',
                'sub_fields' => [
                    ['key' => 'field_bc_ib_contact_status', 'label' => __('Contact Status', 'the-admin-vault'), 'name' => 'contact_status', 'type' => 'select', 'choices' => ['not_contacted' => 'Not Contacted', 'contacted' => 'Contacted', 'interested' => 'Interested', 'declined' => 'Declined', 'no_response' => 'No Response'], 'allow_null' => 1],
                    ['key' => 'field_bc_ib_rate_quoted', 'label' => __('Rate Quoted', 'the-admin-vault'), 'name' => 'rate_quoted', 'type' => 'text'],
                    ['key' => 'field_bc_ib_preferred_channel', 'label' => __('Preferred Channel', 'the-admin-vault'), 'name' => 'preferred_channel', 'type' => 'select', 'choices' => ['dm' => 'DM', 'email' => 'Email', 'manager' => 'Manager'], 'allow_null' => 1],
                ],
            ],
            [
                'key'        => 'field_bc_clearance_block',
                'label'      => __('Clearance Block', 'the-admin-vault'),
                'name'       => 'clearance_block',
                'type'       => 'group',
                'layout'     => 'block',
                'instructions' => __('Replaces global is_verified on creator.', 'the-admin-vault'),
                'sub_fields' => [
                    ['key' => 'field_bc_cb_clearance_type', 'label' => __('Clearance Type', 'the-admin-vault'), 'name' => 'clearance_type', 'type' => 'select', 'choices' => tav_get_clearance_type_choices(), 'allow_null' => 1, 'disabled' => 1, 'instructions' => __('System-derived (§5): refresh when this creator has a clearance still inside its validity window.', 'the-admin-vault')],
                    ['key' => 'field_bc_cb_findings', 'label' => __('Findings Narrative', 'the-admin-vault'), 'name' => 'findings_narrative', 'type' => 'wysiwyg', 'tabs' => 'visual', 'toolbar' => 'basic'],
                    ['key' => 'field_bc_cb_conflicts', 'label' => __('Conflicts', 'the-admin-vault'), 'name' => 'conflicts', 'type' => 'repeater', 'layout' => 'table', 'button_label' => __('Add Conflict', 'the-admin-vault'), 'sub_fields' => [
                        ['key' => 'field_bc_cb_conflict_type', 'label' => __('Type', 'the-admin-vault'), 'name' => 'conflict_type', 'type' => 'text'],
                        ['key' => 'field_bc_cb_conflict_note', 'label' => __('Note', 'the-admin-vault'), 'name' => 'note', 'type' => 'textarea', 'rows' => 2],
                        ['key' => 'field_bc_cb_conflict_url', 'label' => __('Evidence URL', 'the-admin-vault'), 'name' => 'evidence_url', 'type' => 'url'],
                    ]],
                    ['key' => 'field_bc_cb_scan_terms', 'label' => __('Controversy Scan Terms', 'the-admin-vault'), 'name' => 'controversy_scan_terms', 'type' => 'text'],
                    ['key' => 'field_bc_cb_scan_platforms', 'label' => __('Controversy Scan Platforms', 'the-admin-vault'), 'name' => 'controversy_scan_platforms', 'type' => 'text'],
                    ['key' => 'field_bc_cb_scan_date', 'label' => __('Controversy Scan Date', 'the-admin-vault'), 'name' => 'controversy_scan_date', 'type' => 'date_picker', 'return_format' => 'Y-m-d'],
                    ['key' => 'field_bc_cb_recommendation', 'label' => __('Overall Recommendation', 'the-admin-vault'), 'name' => 'overall_recommendation', 'type' => 'select', 'choices' => ['clear' => 'Clear', 'clear_with_conditions' => 'Clear with Conditions', 'flag' => 'Flag', 'reject' => 'Reject'], 'allow_null' => 1],
                    ['key' => 'field_bc_cb_reviewed_by', 'label' => __('Reviewed By', 'the-admin-vault'), 'name' => 'reviewed_by', 'type' => 'user', 'return_format' => 'id'],
                    ['key' => 'field_bc_cb_reviewed_on', 'label' => __('Reviewed On', 'the-admin-vault'), 'name' => 'reviewed_on', 'type' => 'date_time_picker', 'return_format' => 'Y-m-d H:i:s'],
                    ['key' => 'field_bc_cb_valid_until', 'label' => __('Valid Until', 'the-admin-vault'), 'name' => 'valid_until', 'type' => 'date_picker', 'return_format' => 'Y-m-d'],
                    ['key' => 'field_bc_cb_qa_status', 'label' => __('QA Status', 'the-admin-vault'), 'name' => 'qa_status', 'type' => 'select', 'choices' => ['pending' => 'Pending', 'passed' => 'Passed', 'returned' => 'Returned'], 'allow_null' => 1],
                    ['key' => 'field_bc_cb_qa_notes', 'label' => __('QA Notes', 'the-admin-vault'), 'name' => 'qa_notes', 'type' => 'textarea', 'rows' => 3],
                    ['key' => 'field_bc_cb_qa_by', 'label' => __('QA By', 'the-admin-vault'), 'name' => 'qa_by', 'type' => 'user', 'return_format' => 'id'],
                ],
            ],
        ],
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'brief_candidate']]],
        'active'   => true,
    ]);
}
