<?php
/**
 * BriefCandidate custom post type — Creator × Brief junction (P0).
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

add_action('init', 'tav_register_brief_candidate_cpt');

function tav_register_brief_candidate_cpt(): void
{
    register_post_type('brief_candidate', [
        'labels' => [
            'name'          => __('Brief Candidates', 'the-admin-vault'),
            'singular_name' => __('Brief Candidate', 'the-admin-vault'),
            'add_new_item'  => __('Add Brief Candidate', 'the-admin-vault'),
            'edit_item'     => __('Edit Brief Candidate', 'the-admin-vault'),
            'all_items'     => __('Brief Candidates', 'the-admin-vault'),
            'search_items'  => __('Search Brief Candidates', 'the-admin-vault'),
            'not_found'     => __('No brief candidates found.', 'the-admin-vault'),
        ],
        'description'         => __('Junction record linking a creator to a brief.', 'the-admin-vault'),
        'public'              => false,
        'publicly_queryable'  => false,
        'exclude_from_search' => true,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'menu_icon'           => 'dashicons-randomize',
        'show_in_rest'        => false,
        'capability_type'     => 'brief_candidate',
        'map_meta_cap'        => true,
        'supports'            => ['title'],
        'rewrite'             => false,
        'query_var'           => false,
    ]);

    register_taxonomy('vs_internal_tag', ['storyteller'], [
        'labels' => [
            'name'          => __('Internal Tags', 'the-admin-vault'),
            'singular_name' => __('Internal Tag', 'the-admin-vault'),
        ],
        'hierarchical'      => false,
        'public'            => false,
        'show_ui'             => true,
        'show_admin_column'   => false,
        'show_in_rest'        => true,
        'show_in_quick_edit'  => true,
    ]);
}

/**
 * Capabilities granted to administrator (and extended in roles.php).
 *
 * @return string[]
 */
function tav_get_brief_candidate_caps(): array
{
    return [
        'edit_brief_candidate',
        'read_brief_candidate',
        'delete_brief_candidate',
        'edit_brief_candidates',
        'edit_others_brief_candidates',
        'publish_brief_candidates',
        'read_private_brief_candidates',
        'delete_brief_candidates',
        'delete_private_brief_candidates',
        'delete_published_brief_candidates',
        'delete_others_brief_candidates',
        'edit_private_brief_candidates',
        'edit_published_brief_candidates',
        'create_brief_candidates',
    ];
}

function tav_grant_brief_candidate_caps_to_role(string $role_name): void
{
    $role = get_role($role_name);
    if (!$role) {
        return;
    }

    foreach (tav_get_brief_candidate_caps() as $cap) {
        $role->add_cap($cap);
    }
}

add_action('admin_init', 'tav_ensure_brief_candidate_caps');

function tav_ensure_brief_candidate_caps(): void
{
    if (get_option('tav_brief_candidate_caps_done')) {
        return;
    }

    tav_grant_brief_candidate_caps_to_role('administrator');
    update_option('tav_brief_candidate_caps_done', true);
}
