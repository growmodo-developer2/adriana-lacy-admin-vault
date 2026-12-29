<?php
/**
 * Plugin Name:  The Admin Vault
 * Plugin URI:   https://github.com/oyic/the-admin-vault
 * Description:  A private, admin-only vault for managing Storyteller profiles — social handles, verified metrics, private contact info, and authenticity scores. Built on ACF Pro.
 * Version:      1.14.15
 * Author:       OYIC
 * Author URI:   https://oyic.com
 * License:      GPL-2.0-or-later
 * Text Domain:  the-admin-vault
 * Requires PHP: 8.0
 */

defined('ABSPATH') || exit;

/*--------------------------------------------------------------
 * Constants
 *------------------------------------------------------------*/
define('TAV_VERSION', '1.14.15');
define('TAV_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('TAV_PLUGIN_URL', plugin_dir_url(__FILE__));

/*--------------------------------------------------------------
 * P0 includes — BriefCandidate, schema, roles, migration
 *------------------------------------------------------------*/
require_once TAV_PLUGIN_DIR . 'includes/geo-data.php';
require_once TAV_PLUGIN_DIR . 'includes/cpt-brief-candidate.php';
require_once TAV_PLUGIN_DIR . 'includes/roles.php';
require_once TAV_PLUGIN_DIR . 'includes/view-access.php';
require_once TAV_PLUGIN_DIR . 'includes/brief-candidate-helpers.php';
require_once TAV_PLUGIN_DIR . 'includes/clearance-type.php';
require_once TAV_PLUGIN_DIR . 'includes/acf-brief-candidate.php';
require_once TAV_PLUGIN_DIR . 'includes/platform-handles.php';
require_once TAV_PLUGIN_DIR . 'includes/acf-storyteller-p0.php';
require_once TAV_PLUGIN_DIR . 'includes/migrate-p0.php';
require_once TAV_PLUGIN_DIR . 'includes/brief-assignments.php';
require_once TAV_PLUGIN_DIR . 'includes/acf-brief-assignment.php';
require_once TAV_PLUGIN_DIR . 'includes/brief-workspace-helpers.php';
require_once TAV_PLUGIN_DIR . 'includes/brief-client-handoff.php';
require_once TAV_PLUGIN_DIR . 'includes/brief-backend-create.php';
require_once TAV_PLUGIN_DIR . 'includes/ui-shell-helpers.php';
require_once TAV_PLUGIN_DIR . 'includes/ops-panels.php';
require_once TAV_PLUGIN_DIR . 'includes/findings-stepp.php';
require_once TAV_PLUGIN_DIR . 'includes/roster-export.php';
require_once TAV_PLUGIN_DIR . 'includes/qa-checklist.php';
require_once TAV_PLUGIN_DIR . 'includes/outreach-attempts.php';
require_once TAV_PLUGIN_DIR . 'includes/clearance-expiry.php';
require_once TAV_PLUGIN_DIR . 'includes/roster-merge.php';
require_once TAV_PLUGIN_DIR . 'includes/creator-signup.php';
require_once TAV_PLUGIN_DIR . 'includes/researcher-metrics.php';
require_once TAV_PLUGIN_DIR . 'includes/storyteller-form.php';

/*--------------------------------------------------------------
 * Load Admin Dashboard
 *------------------------------------------------------------*/
require_once TAV_PLUGIN_DIR . 'frontend/admin-portal.php';
require_once TAV_PLUGIN_DIR . 'admin/dashboard.php';

/*--------------------------------------------------------------
 * 1. Register Custom Post Type — Storytellers
 *
 *  • Hidden from the front-end (public = false, publicly_queryable = false,
 *    exclude_from_search = true, has_archive = false).
 *  • show_ui = true so it appears in WP Admin.
 *  • Capability type mapped to 'storyteller' with map_meta_cap so we
 *    can restrict access exclusively to Administrators.
 *------------------------------------------------------------*/
add_action('init', 'tav_register_storytellers_cpt');

function tav_register_storytellers_cpt(): void
{

    $labels = [
        'name' => __('Storytellers', 'the-admin-vault'),
        'singular_name' => __('Storyteller', 'the-admin-vault'),
        'add_new' => __('Add New Storyteller', 'the-admin-vault'),
        'add_new_item' => __('Add New Storyteller', 'the-admin-vault'),
        'edit_item' => __('Edit Storyteller', 'the-admin-vault'),
        'new_item' => __('New Storyteller', 'the-admin-vault'),
        'view_item' => __('View Storyteller', 'the-admin-vault'),
        'search_items' => __('Search Storytellers', 'the-admin-vault'),
        'not_found' => __('No Storytellers found.', 'the-admin-vault'),
        'not_found_in_trash' => __('No Storytellers found in Trash.', 'the-admin-vault'),
        'all_items' => __('All Storytellers', 'the-admin-vault'),
        'menu_name' => __('Storytellers', 'the-admin-vault'),
    ];

    $args = [
        'labels' => $labels,
        'description' => __('Private storyteller profiles — admin eyes only.', 'the-admin-vault'),

        /* ── Front-end visibility: NONE ────────────────── */
        'public' => false,
        'publicly_queryable' => false,
        'exclude_from_search' => true,
        'has_archive' => false,

        /* ── Admin visibility ──────────────────────────── */
        'show_ui' => true,
        'show_in_menu' => false,
        'show_in_nav_menus' => false,
        'show_in_rest' => false, // Disables the block editor (Gutenberg) to use the classic interface.
        'menu_position' => 25,
        'menu_icon' => 'dashicons-id-alt',

        /* ── Capabilities — locked to 'storyteller' type ─ */
        'capability_type' => 'storyteller',
        'map_meta_cap' => true,

        /* ── Features ──────────────────────────────────── */
        'supports' => ['title', 'editor', 'thumbnail', 'revisions'],
        'rewrite' => false,
        'query_var' => false,
    ];

    register_post_type('storyteller', $args);

    /* ── Register Taxonomy: Storyteller Tags ────────── */
    register_taxonomy('storyteller_tag', ['storyteller'], [
        'labels' => [
            'name' => __('Tags', 'the-admin-vault'),
            'singular_name' => __('Tag', 'the-admin-vault'),
            'menu_name' => __('Tags', 'the-admin-vault'),
        ],
        'hierarchical' => false,
        'show_ui' => true,
        'show_admin_column' => true,
        'show_in_quick_edit' => true,
        'show_in_rest' => true,
    ]);

    /* ── Register Taxonomy: Niches ───────────────────── */
    register_taxonomy('vs_niche', ['storyteller', 'request', 'vs_request'], [
        'labels' => [
            'name' => __('Niches', 'the-admin-vault'),
            'singular_name' => __('Niche', 'the-admin-vault'),
            'menu_name' => __('Niches', 'the-admin-vault'),
            'all_items' => __('All Niches', 'the-admin-vault'),
            'edit_item' => __('Edit Niche', 'the-admin-vault'),
            'view_item' => __('View Niche', 'the-admin-vault'),
            'update_item' => __('Update Niche', 'the-admin-vault'),
            'add_new_item' => __('Add New Niche', 'the-admin-vault'),
            'new_item_name' => __('New Niche Name', 'the-admin-vault'),
            'search_items' => __('Search Niches', 'the-admin-vault'),
            'popular_items' => __('Popular Niches', 'the-admin-vault'),
            'separate_items_with_commas' => __('Separate niches with commas', 'the-admin-vault'),
            'add_or_remove_items' => __('Add or remove niches', 'the-admin-vault'),
            'choose_from_most_used' => __('Choose from the most used niches', 'the-admin-vault'),
            'not_found' => __('No niches found.', 'the-admin-vault'),
        ],
        'hierarchical' => true, // Better for management like categories
        'show_ui' => true,
        'show_admin_column' => true,
        'show_in_quick_edit' => true,
        'show_in_rest' => true,
    ]);
}

/*--------------------------------------------------------------
 * 2. Grant Storyteller Capabilities to Administrators Only
 *
 *  Runs once on plugin activation and adds the full set of
 *  primitive caps for the 'storyteller' capability type to the
 *  'administrator' role.
 *------------------------------------------------------------*/
register_activation_hook(__FILE__, 'tav_add_caps');

function tav_add_caps(): void
{

    $role = get_role('administrator');

    if (!$role) {
        return;
    }

    $caps = [
        'edit_storyteller',
        'read_storyteller',
        'delete_storyteller',
        'edit_storytellers',
        'edit_others_storytellers',
        'publish_storytellers',
        'read_private_storytellers',
        'delete_storytellers',
        'delete_private_storytellers',
        'delete_published_storytellers',
        'delete_others_storytellers',
        'edit_private_storytellers',
        'edit_published_storytellers',
        'create_storytellers',
    ];

    foreach ($caps as $cap) {
        $role->add_cap($cap);
    }

    if (function_exists('tav_grant_brief_candidate_caps_to_role')) {
        tav_grant_brief_candidate_caps_to_role('administrator');
    }
}

/*--------------------------------------------------------------
 * 3. Remove Storyteller Capabilities on Deactivation (clean-up)
 *------------------------------------------------------------*/
register_deactivation_hook(__FILE__, 'tav_remove_caps');

function tav_remove_caps(): void
{

    $role = get_role('administrator');

    if (!$role) {
        return;
    }

    $caps = [
        'edit_storyteller',
        'read_storyteller',
        'delete_storyteller',
        'edit_storytellers',
        'edit_others_storytellers',
        'publish_storytellers',
        'read_private_storytellers',
        'delete_storytellers',
        'delete_private_storytellers',
        'delete_published_storytellers',
        'delete_others_storytellers',
        'edit_private_storytellers',
        'edit_published_storytellers',
        'create_storytellers',
    ];

    foreach ($caps as $cap) {
        $role->remove_cap($cap);
    }
}

/*--------------------------------------------------------------
 * 4. Register ACF Field Group (programmatic — no JSON import)
 *
 *  Requires Advanced Custom Fields PRO to be active.
 *  Fields:
 *    ┌─────────────────────────┬────────────────────────┐
 *    │ Social Handles          │ Group (sub-fields)     │
 *    │  ├ Instagram            │ Text                   │
 *    │  ├ TikTok               │ Text                   │
 *    │  ├ YouTube              │ Text                   │
 *    │  ├ X / Twitter          │ Text                   │
 *    │  └ Facebook             │ Text                   │
 *    │ Verified Metrics        │ Number                 │
 *    │ Private Contact (Email) │ Email                  │
 *    │ Authenticity Score      │ Range (1 – 100)        │
 *    │ Campaign Status         │ Select                 │
 *    └─────────────────────────┴────────────────────────┘
 *------------------------------------------------------------*/
add_action('acf/include_fields', 'tav_register_acf_fields');

function tav_register_acf_fields(): void
{

    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    acf_add_local_field_group([
        'key' => 'group_tav_storyteller',
        'title' => __('Storyteller Vault Data', 'the-admin-vault'),
        'fields' => [
            /* ── Profile Image (Image) ────────────────── */
            [
                'key' => 'field_tav_profile_image',
                'label' => __('Profile Image', 'the-admin-vault'),
                'name' => 'profile_image',
                'type' => 'image',
                'instructions' => __('Upload a profile image for the storyteller.', 'the-admin-vault'),
                'return_format' => 'id',
                'preview_size' => 'thumbnail',
                'library' => 'all',
                'wrapper' => ['width' => '50'],
            ],



            /* ── Bio (Textarea) ───────────────────────── */
            [
                'key' => 'field_tav_bio',
                'label' => __('Bio', 'the-admin-vault'),
                'name' => 'bio',
                'type' => 'textarea',
                'instructions' => __('Short biography for the storyteller.', 'the-admin-vault'),
                'rows' => 4,
                'wrapper' => ['width' => '100'],
            ],

            /* ── Platforms (Repeater) ─────────────────── */
            [
                'key' => 'field_tav_platforms_repeater',
                'label' => __('Platforms', 'the-admin-vault'),
                'name' => 'platforms_repeater',
                'type' => 'repeater',
                'instructions' => __('Add platforms and metrics.', 'the-admin-vault'),
                'button_label' => __('Add Platform', 'the-admin-vault'),
                'layout' => 'block', // Using block layout for more fields
                'wrapper' => ['width' => '100'],
                'sub_fields' => [
                    [
                        'key' => 'field_tav_plat_name',
                        'label' => __('Platform Name', 'the-admin-vault'),
                        'name' => 'platform_name',
                        'type' => 'select',
                        'choices' => [
                            'instagram' => 'Instagram',
                            'tiktok' => 'TikTok',
                            'youtube' => 'YouTube',
                            'twitter' => 'X / Twitter',
                            'facebook' => 'Facebook',
                            'linkedin' => 'LinkedIn',
                            'website' => 'Website',
                            'other' => 'Other',
                        ],
                        'wrapper' => ['width' => '25'],
                    ],
                    [
                        'key' => 'field_tav_plat_handle',
                        'label' => __('Handle', 'the-admin-vault'),
                        'name' => 'handle',
                        'type' => 'text',
                        'placeholder' => '@username',
                        'wrapper' => ['width' => '25'],
                    ],
                    [
                        'key' => 'field_tav_plat_followers',
                        'label' => __('Follower Count', 'the-admin-vault'),
                        'name' => 'follower_count',
                        'type' => 'number',
                        'wrapper' => ['width' => '25'],
                    ],
                    [
                        'key' => 'field_tav_plat_engagement',
                        'label' => __('Engagement Rate (%)', 'the-admin-vault'),
                        'name' => 'engagement_rate',
                        'type' => 'number',
                        'step' => '0.01',
                        'wrapper' => ['width' => '25'],
                    ],
                    [
                        'key' => 'field_tav_plat_url',
                        'label' => __('Profile URL', 'the-admin-vault'),
                        'name' => 'profile_url',
                        'type' => 'url',
                        'wrapper' => ['width' => '50'],
                    ],
                    [
                        'key' => 'field_tav_plat_normalized_handle',
                        'label' => __('Normalized Handle', 'the-admin-vault'),
                        'name' => 'normalized_handle',
                        'type' => 'text',
                        'readonly' => 1,
                        'wrapper' => ['width' => '25'],
                    ],
                    [
                        'key' => 'field_tav_plat_figures_as_of',
                        'label' => __('Figures As Of', 'the-admin-vault'),
                        'name' => 'figures_as_of',
                        'type' => 'date_picker',
                        'return_format' => 'Y-m-d',
                        'wrapper' => ['width' => '25'],
                    ],
                    [
                        'key' => 'field_tav_plat_denominator_type',
                        'label' => __('Denominator Type', 'the-admin-vault'),
                        'name' => 'denominator_type',
                        'type' => 'select',
                        'choices' => tav_get_denominator_type_choices(),
                        'default_value' => 'follower',
                        'wrapper' => ['width' => '25'],
                    ],
                    [
                        'key' => 'field_tav_plat_sample_size',
                        'label' => __('Sample Size', 'the-admin-vault'),
                        'name' => 'sample_size',
                        'type' => 'number',
                        'default_value' => 12,
                        'wrapper' => ['width' => '25'],
                    ],
                ],
            ],

            /* ── Niches (Taxonomy) ─────────────────── */
            [
                'key' => 'field_tav_storyteller_niche',
                'label' => __('Niches', 'the-admin-vault'),
                'name' => 'niche',
                'type' => 'taxonomy',
                'taxonomy' => 'vs_niche',
                'field_type' => 'multi_select',
                'load_save_terms' => 1,
                'return_format' => 'id',
                'multiple' => 1,
                'add_term' => 0,
                'load_terms' => 1,
                'save_terms' => 1,
                'wrapper' => ['width' => '50'],
            ],



            /* ── Private Contact (Email) ──────────────── */
            [
                'key' => 'field_tav_private_contact',
                'label' => __('Private Contact', 'the-admin-vault'),
                'name' => 'private_contact',
                'type' => 'email',
                'instructions' => __('Private email address — never exposed on the front-end.', 'the-admin-vault'),
                'placeholder' => 'name@example.com',
                'wrapper' => ['width' => '33'],
            ],

            /* ── Authenticity Score (1 – 100) ─────────── */
            [
                'key' => 'field_tav_authenticity_score',
                'label' => __('Authenticity Score', 'the-admin-vault'),
                'name' => 'authenticity_score',
                'type' => 'range',
                'instructions' => __('Internal authenticity rating from 1 (lowest) to 100 (highest).', 'the-admin-vault'),
                'min' => 1,
                'max' => 100,
                'step' => 1,
                'default_value' => 50,
                'prepend' => '🛡️',
                'append' => '/ 100',
                'wrapper' => ['width' => '34'],
            ],

            /* ── Campaign Status (Select) ─────────────── */
            [
                'key' => 'field_tav_campaign_status',
                'label' => __('Campaign Status', 'the-admin-vault'),
                'name' => 'campaign_status',
                'type' => 'select',
                'instructions' => __('Current campaign engagement status for this storyteller.', 'the-admin-vault'),
                'choices' => [
                    'prospect' => __('Prospect', 'the-admin-vault'),
                    'active' => __('Active', 'the-admin-vault'),
                    'paused' => __('Paused', 'the-admin-vault'),
                    'completed' => __('Completed', 'the-admin-vault'),
                    'declined' => __('Declined', 'the-admin-vault'),
                    'verified' => __('Verified', 'the-admin-vault'),
                    'pending' => __('Pending', 'the-admin-vault'),
                ],
                'default_value' => 'prospect',
                'return_format' => 'value',
                'allow_null' => false,
                'ui' => true,
                'wrapper' => ['width' => '33'],
            ],
            [
                'key' => 'field_tav_location',
                'label' => __('Location', 'the-admin-vault'),
                'name' => 'location',
                'type' => 'text',
                'placeholder' => __('e.g. Berlin, Germany', 'the-admin-vault'),
                'wrapper' => ['width' => '50'],
            ],
            /* ── Sample Work (Repeater) ───────────────── */
            [
                'key' => 'field_tav_sample_work',
                'label' => __('Sample Work', 'the-admin-vault'),
                'name' => 'sample_work',
                'type' => 'repeater',
                'button_label' => __('Add Sample', 'the-admin-vault'),
                'wrapper' => ['width' => '100'],
                'sub_fields' => [
                    [
                        'key' => 'field_tav_sw_title',
                        'label' => __('Content Title', 'the-admin-vault'),
                        'name' => 'content_title',
                        'type' => 'text',
                        'wrapper' => ['width' => '30'],
                    ],
                    [
                        'key' => 'field_tav_sw_platform',
                        'label' => __('Platform', 'the-admin-vault'),
                        'name' => 'platform',
                        'type' => 'select',
                        'choices' => [
                            'instagram' => 'Instagram',
                            'tiktok' => 'TikTok',
                            'youtube' => 'YouTube',
                            'twitter' => 'X / Twitter',
                            'facebook' => 'Facebook',
                            'other' => 'Other',
                        ],
                        'wrapper' => ['width' => '20'],
                    ],
                    [
                        'key' => 'field_tav_sw_views',
                        'label' => __('View Count', 'the-admin-vault'),
                        'name' => 'view_count',
                        'type' => 'number',
                        'wrapper' => ['width' => '20'],
                    ],
                    [
                        'key' => 'field_tav_sw_url',
                        'label' => __('URL', 'the-admin-vault'),
                        'name' => 'url',
                        'type' => 'url',
                        'wrapper' => ['width' => '30'],
                    ],
                ],
            ],

            /* ── Verification Notes (Wysiwyg) ─────────── */
            [
                'key' => 'field_tav_verif_notes',
                'label' => __('Verification Notes', 'the-admin-vault'),
                'name' => 'verification_notes',
                'type' => 'wysiwyg',
                'instructions' => __('Internal notes regarding verification.', 'the-admin-vault'),
                'wrapper' => ['width' => '100'],
            ],

            /* ── Date Added (Date Picker) ─────────────── */
            [
                'key'            => 'field_tav_date_added',
                'name'           => 'date_added',
                'label'          => __('Date Added', 'the-admin-vault'),
                'type'           => 'date_picker',
                'display_format' => 'F j, Y',
                'return_format'  => 'Y-m-d',
                'first_day'      => 1,
                'parent'         => 'group_tav_storyteller',
                'wrapper'        => ['width' => '25'],
            ],

        ],

        /* ── Location rule: only on Storyteller CPT ──── */
        'location' => [
            [
                [
                    'param' => 'post_type',
                    'operator' => '==',
                    'value' => 'storyteller',
                ],
            ],
        ],

        /* ── Group settings ──────────────────────────── */
        'menu_order' => 0,
        'position' => 'normal',
        'style' => 'default',
        'label_placement' => 'top',
        'instruction_placement' => 'label',
        'active' => true,
    ]);
}



/**
 * Rename "Title" to "Name" in acf_form for storytellers.
 */
add_filter('acf/prepare_field/name=_post_title', 'tav_rename_title_to_name');

function tav_rename_title_to_name($field)
{
    if (get_post_type() === 'storyteller' || (isset($_GET['view']) && in_array($_GET['view'], ['add-teller', 'edit-teller']))) {
        $field['label'] = __('Name', 'the-admin-vault');
    }
    return $field;
}

/*--------------------------------------------------------------
 * 5. Admin Columns - surface key data on the list table
 *
 *  Shows Authenticity Score, Campaign Status, Verified Metrics,
 *  and Private Contact directly in the Storytellers admin list
 *  for quick overview without opening each post.
 *------------------------------------------------------------*/
add_filter('manage_storyteller_posts_columns', 'tav_storyteller_columns');

function tav_storyteller_columns(array $columns): array
{

    // Insert custom columns after the title.
    $new_columns = [];

    foreach ($columns as $key => $label) {
        $new_columns[$key] = $label;

        if ('title' === $key) {
            $new_columns['authenticity_score'] = __('Authenticity', 'the-admin-vault');
            $new_columns['campaign_status'] = __('Campaign Status', 'the-admin-vault');
            $new_columns['verified_metrics'] = __('Metrics', 'the-admin-vault');
            $new_columns['private_contact'] = __('Contact', 'the-admin-vault');
        }
    }

    return $new_columns;
}

add_action('manage_storyteller_posts_custom_column', 'tav_storyteller_column_content', 10, 2);

function tav_storyteller_column_content(string $column, int $post_id): void
{

    switch ($column) {

        case 'authenticity_score':
            $score = (int)get_field('authenticity_score', $post_id);
            $color = $score >= 70 ? '#00a32a' : ($score >= 40 ? '#dba617' : '#d63638');
            $bg = $score >= 70 ? '#edfaef' : ($score >= 40 ? '#fef8e8' : '#fce8e9');

            // Visual mini-bar + numeric label.
            printf(
                '<div class="tav-score-wrap">' .
                '<div class="tav-score-bar" style="--tav-pct:%1$d%%;--tav-color:%2$s;--tav-bg:%3$s;"></div>' .
                '<span class="tav-score-label" style="color:%2$s;">%1$d</span>' .
                '</div>',
                $score,
                esc_attr($color),
                esc_attr($bg)
            );
            break;

        case 'campaign_status':
            $status = get_field('campaign_status', $post_id);
            echo tav_render_status_pill($status);
            break;

        case 'verified_metrics':
            // Sum followers from platforms repeater
            $total = 0;
            if (have_rows('platforms_repeater', $post_id)) {
                while (have_rows('platforms_repeater', $post_id)) {
                    the_row();
                    $total += (int)get_sub_field('follower_count');
                }
            }
            echo esc_html($total > 0 ? number_format($total) : '—');
            break;

        case 'private_contact':
            $email = get_field('private_contact', $post_id);
            echo $email ? sprintf('<a href="mailto:%1$s">%1$s</a>', esc_attr($email)) : '—';
            break;
    }
}

/**
 * Render a colour-coded status pill.
 */
function tav_render_status_pill(?string $status): string
{
    $map = [
        'prospect' => ['label' => __('Prospect', 'the-admin-vault'), 'color' => '#2271b1', 'bg' => '#e7f3fe'],
        'active' => ['label' => __('Active', 'the-admin-vault'), 'color' => '#00a32a', 'bg' => '#edfaef'],
        'paused' => ['label' => __('Paused', 'the-admin-vault'), 'color' => '#996800', 'bg' => '#fef8e8'],
        'completed' => ['label' => __('Completed', 'the-admin-vault'), 'color' => '#6c6c6c', 'bg' => '#f0f0f0'],
        'declined' => ['label' => __('Declined', 'the-admin-vault'), 'color' => '#d63638', 'bg' => '#fce8e9'],
    ];

    if (!$status || !isset($map[$status])) {
        return '<span class="tav-pill" style="--pill-fg:#787c82;--pill-bg:#f0f0f0;">—</span>';
    }

    $s = $map[$status];

    return sprintf(
        '<span class="tav-pill" style="--pill-fg:%s;--pill-bg:%s;">%s</span>',
        esc_attr($s['color']),
        esc_attr($s['bg']),
        esc_html($s['label'])
    );
}

/*--------------------------------------------------------------
 * 6. Make columns sortable
 *------------------------------------------------------------*/
add_filter('manage_edit-storyteller_sortable_columns', 'tav_storyteller_sortable_columns');

function tav_storyteller_sortable_columns(array $columns): array
{
    $columns['authenticity_score'] = 'authenticity_score';
    $columns['verified_metrics'] = 'verified_metrics';
    $columns['campaign_status'] = 'campaign_status';
    return $columns;
}

/*--------------------------------------------------------------
 * 6b. Admin Columns for Requests
 *------------------------------------------------------------*/
add_filter('manage_request_posts_columns', 'tav_request_columns');

function tav_request_columns(array $columns): array
{
    $new_columns = [];
    foreach ($columns as $key => $label) {
        $new_columns[$key] = $label;
        if ('title' === $key) {
            $new_columns['client'] = __('Client', 'the-admin-vault');
        }
    }
    return $new_columns;
}

add_action('manage_request_posts_custom_column', 'tav_request_column_content', 10, 2);

function tav_request_column_content(string $column, int $post_id): void
{
    if ('client' === $column) {
        $author_id = get_post_field('post_author', $post_id);
        $user = get_userdata($author_id);
        if ($user) {
            echo esc_html($user->display_name) . ' (' . esc_html($user->user_email) . ')';
        } else {
            echo '—';
        }
    }
}

/*--------------------------------------------------------------
 * 7. Filter Dropdowns - Authenticity Score Range & Campaign Status
 *
 *  Adds two dropdown <select> filters above the list table so
 *  admins can narrow results at a glance.
 *------------------------------------------------------------*/
add_action('restrict_manage_posts', 'tav_admin_filter_dropdowns', 10, 2);

function tav_admin_filter_dropdowns(string $post_type, string $which): void
{
    if ('storyteller' !== $post_type) {
        return;
    }

    // - Authenticity Score Range dropdown --------------------
    $current_score = $_GET['tav_score_range'] ?? '';
    $score_ranges = [
        '' => __('All Scores', 'the-admin-vault'),
        '80-100' => __('80 – 100 (Excellent)', 'the-admin-vault'),
        '60-79' => __('60 – 79 (Good)', 'the-admin-vault'),
        '40-59' => __('40 – 59 (Average)', 'the-admin-vault'),
        '20-39' => __('20 – 39 (Low)', 'the-admin-vault'),
        '1-19' => __('1 – 19 (Critical)', 'the-admin-vault'),
    ];

    echo '<select name="tav_score_range" id="tav_score_range">';
    foreach ($score_ranges as $value => $label) {
        printf(
            '<option value="%s"%s>%s</option>',
            esc_attr($value),
            selected($current_score, $value, false),
            esc_html($label)
        );
    }
    echo '</select>';

    // - Campaign Status dropdown ----------------------------
    $current_status = $_GET['tav_campaign_status'] ?? '';
    $statuses = [
        '' => __('All Statuses', 'the-admin-vault'),
        'prospect' => __('Prospect', 'the-admin-vault'),
        'active' => __('Active', 'the-admin-vault'),
        'paused' => __('Paused', 'the-admin-vault'),
        'completed' => __('Completed', 'the-admin-vault'),
        'declined' => __('Declined', 'the-admin-vault'),
    ];

    echo '<select name="tav_campaign_status" id="tav_campaign_status">';
    foreach ($statuses as $value => $label) {
        printf(
            '<option value="%s"%s>%s</option>',
            esc_attr($value),
            selected($current_status, $value, false),
            esc_html($label)
        );
    }
    echo '</select>';
}

/*--------------------------------------------------------------
 * 8. Apply Filters & Column Sorting via pre_get_posts
 *------------------------------------------------------------*/
add_action('pre_get_posts', 'tav_storyteller_query_mods');

function tav_storyteller_query_mods(\WP_Query $query): void
{
    if (!is_admin() || !$query->is_main_query()) {
        return;
    }

    if ('storyteller' !== $query->get('post_type')) {
        return;
    }

    $meta_query = (array)$query->get('meta_query');

    // - Handle Authenticity Score range filter --------------
    $score_range = $_GET['tav_score_range'] ?? '';
    if ($score_range && preg_match('/^(\d+)-(\d+)$/', $score_range, $m)) {
        $meta_query[] = [
            'key' => 'authenticity_score',
            'value' => [(int)$m[1], (int)$m[2]],
            'type' => 'NUMERIC',
            'compare' => 'BETWEEN',
        ];
    }

    // - Handle Campaign Status filter ----------------------
    $campaign_status = $_GET['tav_campaign_status'] ?? '';
    if ($campaign_status) {
        $meta_query[] = [
            'key' => 'campaign_status',
            'value' => sanitize_text_field($campaign_status),
            'compare' => '=',
        ];
    }

    if (!empty($meta_query)) {
        // Fix for removed verified_metrics meta key:
        // We cannot easily filter by calculated meta value in a simple query without custom SQL or saving total as a separate meta.
        // For now, if sorting by verified_metrics, we might need a workaround or save total_followers on save_post.
        $query->set('meta_query', $meta_query);
    }

    // - Handle column sorting ------------------------------
    $orderby = $query->get('orderby');

    if ('authenticity_score' === $orderby) {
        $query->set('meta_key', 'authenticity_score');
        $query->set('orderby', 'meta_value_num');
    }

    if ('verified_metrics' === $orderby) {
        // Sorting by repeater sum is complex. Ideally we hook into save_post to update a 'total_followers' meta.
        // Disabling sort for now to avoid errors, or map to a new meta if implemented.
        // $query->set('meta_key', 'verified_metrics');
        // $query->set('orderby', 'meta_value_num');
    }

    if ('campaign_status' === $orderby) {
        $query->set('meta_key', 'campaign_status');
        $query->set('orderby', 'meta_value');
    }
}

/*--------------------------------------------------------------
 * 9. Inline CSS for column pills & score bar
 *
 *  Scoped to the Storyteller list screen only.
 *------------------------------------------------------------*/
add_action('admin_head', 'tav_admin_column_styles');

function tav_admin_column_styles(): void
{
    $screen = get_current_screen();

    if (!$screen || 'edit-storyteller' !== $screen->id) {
        return;
    }

    echo '<style id="tav-column-styles">
    .tav-pill {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.5;
        white-space: nowrap;
        color: var(--pill-fg);
        background: var(--pill-bg);
    }
    .tav-score-wrap {
        display: flex;
        align-items: center;
        gap: 8px;
        min-width: 100px;
    }
    .tav-score-bar {
        flex: 1;
        height: 8px;
        border-radius: 4px;
        background: var(--tav-bg);
        position: relative;
        overflow: hidden;
    }
    .tav-score-bar::after {
        content: "";
        position: absolute;
        inset: 0;
        width: var(--tav-pct);
        background: var(--tav-color);
        border-radius: 4px;
        transition: width .3s ease;
    }
    .tav-score-label {
        font-weight: 600;
        font-size: 13px;
        font-variant-numeric: tabular-nums;
        min-width: 24px;
    }
    .column-authenticity_score,
    .column-campaign_status,
    .column-verified_metrics,
    .column-private_contact { white-space: nowrap; }
    .column-title { width: 25%; }
    .column-authenticity_score { width: 12%; }
    .column-campaign_status    { width: 14%; }
    .column-verified_metrics   { width: 10%; }
    .column-private_contact    { width: 18%; }
    </style>';
}

/**
 * Sync ACF Profile Image field with WP Featured Image
 */
add_action('acf/update_value/name=profile_image', 'tav_sync_profile_image', 10, 3);
function tav_sync_profile_image($value, $post_id, $field)
{
    if (is_numeric($post_id)) {
        update_post_meta($post_id, '_thumbnail_id', $value);
    }
    return $value;
}

/*--------------------------------------------------------------
 * 12. Helper Functions & Niche Management
 *------------------------------------------------------------*/

/**
 * Get configured niches from settings
 * Returns array like ['slug' => 'Label']
 */
if (!function_exists('tav_get_niches')) {
    function tav_get_niches(): array {
        $terms = get_terms([
            'taxonomy' => 'vs_niche',
            'hide_empty' => false,
        ]);

        $niches = [];

        if (!is_wp_error($terms) && !empty($terms)) {
            foreach ($terms as $term) {
                $niches[$term->slug] = $term->name;
            }
        }

        // Fallback/Legacy logic if no terms exist yet
        if (empty($niches)) {
            $raw = get_option('tav_niches_list');
            
            if (empty($raw)) {
                return [
                    'climate' => 'Climate',
                    'health' => 'Health',
                    'politics' => 'Politics',
                    'tech' => 'Tech',
                    'fashion' => 'Fashion',
                    'lifestyle' => 'Lifestyle',
                ];
            }

            $lines = preg_split("/\r\n|\n|\r/", $raw);
            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line)) continue;
                
                if (strpos($line, ':') !== false) {
                    list($slug, $label) = array_map('trim', explode(':', $line, 2));
                    $niches[$slug] = $label;
                } else {
                    $slug = sanitize_title($line);
                    $niches[$slug] = $line;
                }
            }
        }
        
        return $niches;
    }
}

/**
 * Dynamically populate ACF niche choices
 */
add_filter('acf/load_field/name=niche_tags', 'tav_load_niche_choices');
add_filter('acf/load_field/name=niche', 'tav_load_niche_choices');

function tav_load_niche_choices($field) {
    // If the taxonomy terms aren't keys, but we want the slug as key and name as value
    $field['choices'] = tav_get_niches();
    return $field;
}

/*--------------------------------------------------------------
 * 13. Persist aggregate engagement rate on storyteller save
 *
 * Fires after ACF saves all fields (priority 20, after ACF's
 * own save at priority 10). Reads the platforms_repeater rows,
 * averages every engagement_rate value that is numeric and > 0,
 * and writes the result to the flat meta key
 * tav_avg_engagement_rate (2 decimal places).
 *
 * This flat key is then used for the fulfillment filter query
 * instead of the LIKE wildcard on platforms_repeater_%_engagement_rate.
 *------------------------------------------------------------*/
add_action('acf/save_post', 'tav_persist_avg_engagement_rate', 20);

function tav_persist_avg_engagement_rate($post_id): void
{
    // $post_id can be an integer or a string like 'options'; skip non-posts.
    if (!is_numeric($post_id)) {
        return;
    }

    $post_id = (int) $post_id;

    if (get_post_type($post_id) !== 'storyteller') {
        return;
    }

    $rows  = get_field('platforms_repeater', $post_id);

    $avg = is_array($rows) ? tav_get_primary_engagement_rate($rows) : 0.0;

    update_post_meta($post_id, 'tav_avg_engagement_rate', $avg);

    $total_followers = 0;
    $platform_slugs  = [];
    if (!empty($rows) && is_array($rows)) {
        foreach ($rows as $row) {
            $total_followers += (int) ($row['follower_count'] ?? 0);
            $slug = tav_normalize_platform_slug((string) ($row['platform_name'] ?? ''));
            if ($slug !== '') {
                $platform_slugs[] = $slug;
            }
        }
    }

    update_post_meta($post_id, 'tav_total_followers', $total_followers);
    update_post_meta($post_id, 'tav_platforms', implode(',', array_unique($platform_slugs)));
}

/*--------------------------------------------------------------
 * 14. One-time backfill: populate tav_avg_engagement_rate on
 *     all existing storyteller posts.
 *
 * Guarded by the option tav_engagement_backfill_done so it
 * only runs once — on the first admin page load after this
 * version of the plugin is deployed.
 *------------------------------------------------------------*/
add_action('admin_init', 'tav_backfill_engagement_rates');

function tav_backfill_engagement_rates(): void
{
    if (get_option('tav_engagement_backfill_done')) {
        return;
    }

    $post_ids = get_posts([
        'post_type'      => 'storyteller',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ]);

    foreach ($post_ids as $post_id) {
        $rates = [];
        $rows  = get_field('platforms_repeater', $post_id);

        if (!empty($rows) && is_array($rows)) {
            foreach ($rows as $row) {
                $rate = isset($row['engagement_rate']) ? (float) $row['engagement_rate'] : 0.0;
                if ($rate > 0) {
                    $rates[] = $rate;
                }
            }
        }

        $avg = !empty($rates) ? round(array_sum($rates) / count($rates), 2) : 0.0;
        update_post_meta($post_id, 'tav_avg_engagement_rate', $avg);

        $total_followers = 0;
        $platform_slugs  = [];
        if (!empty($rows) && is_array($rows)) {
            foreach ($rows as $row) {
                $total_followers += (int) ($row['follower_count'] ?? 0);
                $slug = function_exists('tav_normalize_platform_slug')
                    ? tav_normalize_platform_slug((string) ($row['platform_name'] ?? ''))
                    : strtolower((string) ($row['platform_name'] ?? ''));
                if ($slug !== '') {
                    $platform_slugs[] = $slug;
                }
            }
        }
        update_post_meta($post_id, 'tav_total_followers', $total_followers);
        update_post_meta($post_id, 'tav_platforms', implode(',', array_unique($platform_slugs)));
    }

    update_option('tav_engagement_backfill_done', true);
}

add_action('admin_init', 'tav_backfill_storyteller_filter_meta');

function tav_backfill_storyteller_filter_meta(): void
{
    if (get_option('tav_storyteller_filters_backfill_done')) {
        return;
    }

    $post_ids = get_posts([
        'post_type'      => 'storyteller',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ]);

    foreach ($post_ids as $post_id) {
        $rows            = get_field('platforms_repeater', $post_id);
        $total_followers = 0;
        $platform_slugs  = [];

        if (!empty($rows) && is_array($rows)) {
            foreach ($rows as $row) {
                $total_followers += (int) ($row['follower_count'] ?? 0);
                $slug = function_exists('tav_normalize_platform_slug')
                    ? tav_normalize_platform_slug((string) ($row['platform_name'] ?? ''))
                    : strtolower((string) ($row['platform_name'] ?? ''));
                if ($slug !== '') {
                    $platform_slugs[] = $slug;
                }
            }
        }

        update_post_meta($post_id, 'tav_total_followers', $total_followers);
        update_post_meta($post_id, 'tav_platforms', implode(',', array_unique($platform_slugs)));
    }

    update_option('tav_storyteller_filters_backfill_done', true);
}

/*--------------------------------------------------------------
 * 15. Custom password reset email
 *
 *  Overrides the default WordPress reset email with the admin-
 *  editable template stored in tav_email_reset_subject /
 *  tav_email_reset_body. If either option is empty, the default
 *  WordPress behavior is preserved.
 *------------------------------------------------------------*/
add_filter('retrieve_password_title', 'tav_custom_password_reset_subject', 10, 3);
add_filter('retrieve_password_message', 'tav_custom_password_reset_email', 10, 4);

function tav_custom_password_reset_subject($title, $user_login, $user_data)
{
    $subject = get_option('tav_email_reset_subject', '');
    if (empty($subject)) {
        return $title;
    }
    $replacements = [
        '{{user_name}}'  => $user_data->display_name ?: $user_login,
        '{{site_name}}'  => get_bloginfo('name'),
        '{{reset_link}}' => '',
    ];
    return str_replace(array_keys($replacements), array_values($replacements), $subject);
}

function tav_custom_password_reset_email($message, $key, $user_login, $user_data)
{
    $body = get_option('tav_email_reset_body', '');
    if (empty($body)) {
        return $message;
    }
    $reset_link = network_site_url("wp-login.php?action=rp&key=$key&login=" . rawurlencode($user_login), 'login');
    $replacements = [
        '{{user_name}}'  => $user_data->display_name ?: $user_login,
        '{{reset_link}}' => $reset_link,
        '{{site_name}}'  => get_bloginfo('name'),
    ];
    return str_replace(array_keys($replacements), array_values($replacements), $body);
}

/*--------------------------------------------------------------
 * 16. Custom Storyteller Form Handler
 *
 *  Handles the custom storyteller add/edit form submission
 *  from the Figma-matched UI.
 *------------------------------------------------------------*/
add_action('admin_init', 'tav_handle_storyteller_form_submission');

function tav_handle_storyteller_form_submission(): void
{
    if (!isset($_POST['tav_action']) || $_POST['tav_action'] !== 'save_storyteller') {
        return;
    }

    static $already_handled = false;
    if ($already_handled) {
        return;
    }
    $already_handled = true;

    if (!isset($_POST['tav_storyteller_nonce']) || !wp_verify_nonce($_POST['tav_storyteller_nonce'], 'tav_save_storyteller')) {
        wp_die(__('Security check failed.', 'the-admin-vault'));
    }

    // Reviewers and researchers own creator records too (WS-9), so the gate is the
    // storyteller capability rather than full site administration.
    if (!current_user_can('edit_storytellers')) {
        wp_die(__('You do not have permission to perform this action.', 'the-admin-vault'));
    }

    $post_id  = !empty($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $payload  = function_exists('tav_collect_storyteller_form_payload')
        ? tav_collect_storyteller_form_payload()
        : [];

    if (function_exists('tav_validate_storyteller_form_payload')) {
        $field_check = tav_validate_storyteller_form_payload($payload);
        if (is_wp_error($field_check)) {
            tav_redirect_storyteller_form_error($post_id, implode(' ', $field_check->get_error_messages()), $payload);
        }
    }

    // Platform rows are validated before anything is written: a rejected handle or
    // an out-of-bounds engagement rate must not leave half-saved data behind.
    $submitted_platforms = [];
    $today               = current_time('Y-m-d');
    foreach ((array) ($payload['platforms'] ?? []) as $platform) {
        if (empty($platform['platform_name']) && empty($platform['handle'])) {
            continue;
        }
        $handle      = sanitize_text_field($platform['handle'] ?? '');
        $figures_as  = sanitize_text_field($platform['figures_as_of'] ?? '');
        $has_figures = intval($platform['follower_count'] ?? 0) > 0 || floatval($platform['engagement_rate'] ?? 0) > 0;
        if ($has_figures && $figures_as === '') {
            $figures_as = $today;
        }
        $submitted_platforms[] = [
            'platform_name'     => sanitize_text_field($platform['platform_name'] ?? ''),
            'handle'            => $handle,
            'normalized_handle' => tav_normalize_platform_handle($handle),
            'follower_count'    => intval($platform['follower_count'] ?? 0),
            'profile_url'       => esc_url_raw($platform['profile_url'] ?? ''),
            'engagement_rate'   => floatval($platform['engagement_rate'] ?? 0),
            'figures_as_of'     => $figures_as,
            'denominator_type'  => array_key_exists((string) ($platform['denominator_type'] ?? ''), tav_get_denominator_type_choices())
                ? sanitize_text_field($platform['denominator_type'])
                : 'follower',
            'sample_size'       => max(1, intval($platform['sample_size'] ?? 12)),
        ];
    }

    $prepared_platforms = tav_prepare_platform_rows($submitted_platforms, $post_id);
    if (is_wp_error($prepared_platforms)) {
        tav_redirect_storyteller_form_error($post_id, $prepared_platforms->get_error_message(), $payload);
    }
    $first_name = sanitize_text_field((string) ($payload['first_name'] ?? ''));
    $last_name  = sanitize_text_field((string) ($payload['last_name'] ?? ''));
    $full_name  = trim($first_name . ' ' . $last_name);

    $post_data = [
        'post_type'   => 'storyteller',
        'post_status' => 'publish',
        'post_title'  => $full_name,
    ];

    if ($post_id > 0) {
        $post_data['ID'] = $post_id;
        $post_id = wp_update_post($post_data);
    } else {
        $post_id = wp_insert_post($post_data);
    }

    if (is_wp_error($post_id) || !$post_id) {
        wp_die(__('Failed to save storyteller.', 'the-admin-vault'));
    }

    // Save ACF fields
    if (function_exists('update_field')) {
        // Bio
        update_field('bio', sanitize_textarea_field($_POST['bio'] ?? ''), $post_id);

        // Location (legacy bridge — prefer country + city)
        $country = sanitize_text_field($_POST['country'] ?? '');
        $city    = sanitize_text_field($_POST['city'] ?? '');
        update_field('country', $country, $post_id);
        update_field('city', $city, $post_id);
        if ($country || $city) {
            update_field('location', tav_format_location_display($country, $city), $post_id);
        } else {
            update_field('location', sanitize_text_field($_POST['location'] ?? ''), $post_id);
        }

        $languages = isset($_POST['languages']) ? array_map('sanitize_text_field', (array) $_POST['languages']) : [];
        update_field('languages', array_values(array_intersect($languages, array_keys(tav_get_language_choices()))), $post_id);

        $posted_status  = sanitize_key((string) ($_POST['record_status'] ?? ''));
        $current_status = $post_id > 0
            ? sanitize_key((string) (get_field('record_status', $post_id) ?: 'candidate'))
            : 'candidate';
        $status_allowed = tav_user_can('tav_promote_cleared')
            ? ['candidate', 'screened', 'cleared_somewhere', 'flagged', 'rejected', 'archived']
            : ['candidate', 'screened'];
        if (!in_array($posted_status, $status_allowed, true)) {
            $posted_status = in_array($current_status, $status_allowed, true) ? $current_status : 'candidate';
        }
        if (!tav_user_can('tav_promote_cleared') && !in_array($current_status, $status_allowed, true)) {
            $posted_status = $current_status;
        }
        update_field('record_status', $posted_status, $post_id);
        update_field('contact_email', sanitize_email($_POST['contact_email'] ?? ''), $post_id);
        update_field('takes_sponsored_work', isset($_POST['takes_sponsored_work']) ? 1 : 0, $post_id);

        // §2.3 rate range. Empty stays empty rather than collapsing to 0, so an
        // unknown rate is never read as "free".
        foreach (['rate_range_low', 'rate_range_high'] as $rate_key) {
            $raw = trim((string) ($_POST[$rate_key] ?? ''));
            update_field($rate_key, $raw === '' ? '' : max(0, (int) $raw), $post_id);
        }
        $rate_as_of = trim((string) ($_POST['rate_as_of'] ?? ''));
        update_field('rate_as_of', preg_match('/^\d{4}-\d{2}-\d{2}$/', $rate_as_of) ? $rate_as_of : '', $post_id);

        if (tav_user_can('vs_view_roster_full')) {
            update_field('engaged_with', array_values(array_filter(array_map('intval', (array) ($_POST['engaged_with'] ?? [])))), $post_id);
        }

        if (!get_field('added_by', $post_id)) {
            update_field('added_by', get_current_user_id(), $post_id);
        }

        // Profile Image
        $profile_image = intval($_POST['profile_image'] ?? 0);
        if ($profile_image > 0) {
            update_field('profile_image', $profile_image, $post_id);
            set_post_thumbnail($post_id, $profile_image);
        } else {
            update_field('profile_image', '', $post_id);
            delete_post_thumbnail($post_id);
        }

        // Platforms — already normalized and validated above.
        $platforms = $prepared_platforms;
        update_field('platforms_repeater', $platforms, $post_id);

        // Sample Work
        $sample_works = [];
        if (!empty($_POST['sample_work']) && is_array($_POST['sample_work'])) {
            foreach ($_POST['sample_work'] as $sample) {
                if (!empty($sample['content_title']) || !empty($sample['url'])) {
                    $sample_works[] = [
                        'content_title' => sanitize_text_field($sample['content_title'] ?? ''),
                        'platform'      => sanitize_text_field($sample['platform'] ?? ''),
                        'view_count'    => intval($sample['view_count'] ?? 0),
                        'url'           => esc_url_raw($sample['url'] ?? ''),
                    ];
                }
            }
        }
        update_field('sample_work', $sample_works, $post_id);

        // Date Added — default to today on first save so roster records are dated.
        $date_added = sanitize_text_field((string) ($payload['date_added'] ?? ($_POST['date_added'] ?? '')));
        if ($date_added === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_added)) {
            $date_added = current_time('Y-m-d');
        }
        update_field('date_added', $date_added, $post_id);
    }

    // Internal tags taxonomy (reviewer/admin only — researchers must not rewrite them)
    if (tav_user_can('vs_view_roster_full')) {
        if (!empty($_POST['internal_tags']) && is_array($_POST['internal_tags'])) {
            $tag_ids = array_map('intval', $_POST['internal_tags']);
            wp_set_post_terms($post_id, $tag_ids, 'vs_internal_tag');
        } elseif (isset($_POST['internal_tags'])) {
            wp_set_post_terms($post_id, [], 'vs_internal_tag');
        }
    }

    // Save Niches (taxonomy)
    if (!empty($_POST['niche']) && is_array($_POST['niche'])) {
        $niche_ids = array_map('intval', $_POST['niche']);
        wp_set_post_terms($post_id, $niche_ids, 'vs_niche');
    } else {
        wp_set_post_terms($post_id, [], 'vs_niche');
    }

    // Clear ACF cache and trigger engagement rate calculation
    if (function_exists('acf_flush_value_cache')) {
        acf_flush_value_cache($post_id);
    }
    clean_post_cache($post_id);

    // Written here as well as in the ACF hook, so the list and fulfillment filters
    // reflect the save even when the hook does not fire.
    update_post_meta($post_id, 'tav_avg_engagement_rate', tav_get_primary_engagement_rate($platforms));
    
    // Also trigger ACF save action for any other hooks
    do_action('acf/save_post', $post_id);

    // Soft warnings (high-but-plausible rates, missing or stale figure dates) do not
    // block the save, so return to the record rather than the list — otherwise the
    // operator never sees them.
    if (!empty(tav_get_platform_row_warnings($platforms))) {
        wp_safe_redirect(tav_get_dashboard_view_url('edit-teller', [
            'post_id' => $post_id,
            'saved'   => '1',
        ]));
        exit;
    }

    wp_safe_redirect(tav_get_dashboard_view_url('storytellers', ['saved' => '1']));
    exit;
}