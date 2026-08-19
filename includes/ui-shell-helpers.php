<?php
/**
 * UI shell helpers — placeholder data and badges for spec §8 views (no backend logic).
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

/**
 * Render a notice that the screen is a UI preview.
 */
function tav_render_ui_shell_notice(string $spec_ref = ''): void
{
    $ref = $spec_ref !== '' ? ' ' . $spec_ref : '';
    echo '<div class="tav-notice tav-notice-info tav-ui-shell-notice"><p>';
    esc_html_e('UI preview — layout and fields per build spec. Backend logic not connected yet.', 'the-admin-vault');
    if ($ref !== '') {
        echo ' <span class="tav-text-muted">(' . esc_html(trim($ref)) . ')</span>';
    }
    echo '</p></div>';
}

/**
 * §4 roles matrix for the permissions reference screen.
 *
 * @return array<int, array{capability: string, admin: string, reviewer: string, researcher: string, client: string}>
 */
function tav_get_roles_matrix_rows(): array
{
    return [
        ['capability' => __('View all briefs', 'the-admin-vault'), 'admin' => '✓', 'reviewer' => '✓', 'researcher' => __('Assigned', 'the-admin-vault'), 'client' => __('Own', 'the-admin-vault')],
        ['capability' => __('Create / edit brief', 'the-admin-vault'), 'admin' => '✓', 'reviewer' => '✓', 'researcher' => '—', 'client' => __('Own, pre-payment', 'the-admin-vault')],
        ['capability' => __('Assign researchers', 'the-admin-vault'), 'admin' => '✓', 'reviewer' => '✓', 'researcher' => '—', 'client' => '—'],
        ['capability' => __('Search creator roster', 'the-admin-vault'), 'admin' => '✓', 'reviewer' => '✓', 'researcher' => __('Basic', 'the-admin-vault'), 'client' => '—'],
        ['capability' => __('Bulk export creators', 'the-admin-vault'), 'admin' => '✓', 'reviewer' => '—', 'researcher' => '—', 'client' => '—'],
        ['capability' => __('Create / edit creator', 'the-admin-vault'), 'admin' => '✓', 'reviewer' => '✓', 'researcher' => __('Up to screened', 'the-admin-vault'), 'client' => '—'],
        ['capability' => __('Promote to cleared', 'the-admin-vault'), 'admin' => '✓', 'reviewer' => '✓', 'researcher' => '—', 'client' => '—'],
        ['capability' => __('View findings', 'the-admin-vault'), 'admin' => __('All', 'the-admin-vault'), 'reviewer' => __('All', 'the-admin-vault'), 'researcher' => __('Own briefs', 'the-admin-vault'), 'client' => __('Post-clearance', 'the-admin-vault')],
        ['capability' => __('Pass / return QA', 'the-admin-vault'), 'admin' => '✓', 'reviewer' => '✓', 'researcher' => '—', 'client' => '—'],
        ['capability' => __('Rank candidates', 'the-admin-vault'), 'admin' => '✓', 'reviewer' => '✓', 'researcher' => '—', 'client' => '✓'],
        ['capability' => __('Billing configuration', 'the-admin-vault'), 'admin' => '✓', 'reviewer' => '—', 'researcher' => '—', 'client' => '—'],
    ];
}

/**
 * §11.1 STEPP dimension definitions for UI shells.
 *
 * @return array<string, array{label: string, lives_on: string, definition: string}>
 */
function tav_get_stepp_dimension_defs(): array
{
    return [
        'standards' => [
            'label'      => __('Standards', 'the-admin-vault'),
            'lives_on'   => __('Creator', 'the-admin-vault'),
            'definition' => __('Verifiable expertise, accuracy track record, editorial guidelines.', 'the-admin-vault'),
        ],
        'transparency' => [
            'label'      => __('Transparency', 'the-admin-vault'),
            'lives_on'   => __('BriefCandidate', 'the-admin-vault'),
            'definition' => __('Discloses paid partnerships; organic audience growth.', 'the-admin-vault'),
        ],
        'engagement' => [
            'label'      => __('Engagement', 'the-admin-vault'),
            'lives_on'   => __('Creator', 'the-admin-vault'),
            'definition' => __('Genuine two-way interaction; comment quality over raw rate.', 'the-admin-vault'),
        ],
        'platform_native' => [
            'label'      => __('Platform-Native', 'the-admin-vault'),
            'lives_on'   => __('Creator', 'the-admin-vault'),
            'definition' => __('Content built for the platform format.', 'the-admin-vault'),
        ],
        'public_service' => [
            'label'      => __('Public Service', 'the-admin-vault'),
            'lives_on'   => __('BriefCandidate', 'the-admin-vault'),
            'definition' => __('Orientation toward informing vs promoting; client mission fit.', 'the-admin-vault'),
        ],
    ];
}

/**
 * §2.6 finding types for UI table headers.
 *
 * @return string[]
 */
function tav_get_finding_type_options(): array
{
    return [
        'commercial_conflict'       => __('Commercial conflict', 'the-admin-vault'),
        'organisational_affiliation' => __('Organisational affiliation', 'the-admin-vault'),
        'political_positioning'       => __('Political positioning', 'the-admin-vault'),
        'past_public_statements'      => __('Past public statements', 'the-admin-vault'),
        'audience_authenticity'       => __('Audience authenticity', 'the-admin-vault'),
        'platform_risk'               => __('Platform risk', 'the-admin-vault'),
        'legal_regulatory'            => __('Legal or regulatory', 'the-admin-vault'),
        'other'                       => __('Other', 'the-admin-vault'),
    ];
}

/**
 * §2.6 severity options.
 *
 * @return string[]
 */
function tav_get_finding_severity_options(): array
{
    return [
        'informational'  => __('Informational', 'the-admin-vault'),
        'advisory'       => __('Advisory', 'the-admin-vault'),
        'material'       => __('Material', 'the-admin-vault'),
        'disqualifying'  => __('Disqualifying', 'the-admin-vault'),
    ];
}
