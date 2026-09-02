<?php
defined('ABSPATH') || exit;

// Helper function to render status pill (if not already available globally or included)
if (!function_exists('tav_render_status_pill_view')) {
    function tav_render_status_pill_view(?string $status): string {
        // Implementation usage relies on tav_render_status_pill in main file or we can duplicate if needed,
        // but since this is an include, main functions should be available.
        return function_exists('tav_render_status_pill') ? tav_render_status_pill($status) : $status;
    }
}

if ($is_storytellers):
    $search_query    = sanitize_text_field($_GET['st_search'] ?? $_GET['s'] ?? '');
    $country_query   = isset($_GET['st_country']) ? sanitize_text_field($_GET['st_country']) : '';
    $city_query      = isset($_GET['st_city']) ? sanitize_text_field($_GET['st_city']) : '';
    $language_query  = isset($_GET['st_language']) ? sanitize_text_field($_GET['st_language']) : '';
    $niche_query     = isset($_GET['niche']) ? sanitize_text_field($_GET['niche']) : '';
    $has_active_filters = ($search_query !== '' || $country_query !== '' || $city_query !== ''
        || $language_query !== '' || $niche_query !== '');
    $has_php_search = ($search_query !== '');
    $niches = tav_get_niches();
    $storytellers_form_action = tav_get_dashboard_view_url('storytellers');
    $country_choices  = tav_get_country_choices();
    $language_choices = tav_get_language_choices();
    // §4 gives a researcher roster search on basic fields. Engagement rate and
    // record status are internal assessment signals, so they are held back from
    // anyone without full roster access.
    $can_view_full_roster = tav_user_can('vs_view_roster_full');
    $roster_col_count     = $can_view_full_roster ? 8 : 6;
?>
    <!-- ── Storytellers Database View ────────── -->
    <div class="tav-page-header tav-storytellers-header">
        <div class="tav-storytellers-header-left">
            <h1 class="tav-page-title"><?php esc_html_e('Storyteller Database', 'the-admin-vault'); ?></h1>
            <p class="tav-page-subtitle"><?php esc_html_e('Creator records, clearance history and roster coverage', 'the-admin-vault'); ?></p>
        </div>
        <a href="<?php echo esc_url(tav_get_dashboard_view_url('add-teller')); ?>" class="tav-btn tav-btn-primary">
            <span class="dashicons dashicons-plus"></span>
            <?php esc_html_e('Add Storyteller', 'the-admin-vault'); ?>
        </a>
        <?php if (tav_user_can('vs_export_roster') && function_exists('tav_get_roster_export_url')) : ?>
            <a href="<?php echo esc_url(tav_get_roster_export_url()); ?>" class="tav-btn tav-btn-secondary"><?php esc_html_e('Export CSV', 'the-admin-vault'); ?></a>
        <?php endif; ?>
    </div>

    <form method="get" action="<?php echo esc_url($storytellers_form_action); ?>" class="tav-storytellers-toolbar" id="tav-storytellers-toolbar">
        <?php tav_render_dashboard_form_hiddens('storytellers'); ?>

        <div class="tav-search-input-wrap tav-storytellers-search">
            <svg class="tav-search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <path d="m21 21-4.35-4.35"></path>
            </svg>
            <input
                type="search"
                name="st_search"
                value="<?php echo esc_attr($search_query); ?>"
                placeholder="<?php esc_attr_e('Search by name, handle, city or niche...', 'the-admin-vault'); ?>"
                class="tav-search-input"
                autocomplete="off"
                enterkeyhint="search"
            >
            <?php if ($search_query !== ''): ?>
                <a href="<?php echo esc_url(tav_storytellers_filter_url(['st_search' => ''])); ?>" class="tav-search-clear tav-storytellers-nav" aria-label="<?php esc_attr_e('Clear search', 'the-admin-vault'); ?>">&times;</a>
            <?php endif; ?>
        </div>
        <button type="submit" class="tav-search-submit"><?php esc_html_e('Search', 'the-admin-vault'); ?></button>

        <div class="tav-storytellers-filters">
            <select name="st_country" class="tav-storytellers-select">
                <option value=""><?php esc_html_e('All Countries', 'the-admin-vault'); ?></option>
                <?php foreach ($country_choices as $code => $label): ?>
                    <option value="<?php echo esc_attr($code); ?>" <?php selected($country_query, $code); ?>>
                        <?php echo esc_html($label); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input
                type="text"
                name="st_city"
                value="<?php echo esc_attr($city_query); ?>"
                placeholder="<?php esc_attr_e('City...', 'the-admin-vault'); ?>"
                class="tav-storytellers-select tav-storytellers-text"
                autocomplete="off"
            >

            <select name="st_language" class="tav-storytellers-select">
                <option value=""><?php esc_html_e('All Languages', 'the-admin-vault'); ?></option>
                <?php foreach ($language_choices as $code => $label): ?>
                    <option value="<?php echo esc_attr($code); ?>" <?php selected($language_query, $code); ?>>
                        <?php echo esc_html($label); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="niche" class="tav-storytellers-select">
                <option value=""><?php esc_html_e('All Niches', 'the-admin-vault'); ?></option>
                <?php foreach ($niches as $slug => $label): ?>
                    <option value="<?php echo esc_attr($slug); ?>" <?php selected($niche_query, $slug); ?>><?php echo esc_html($label); ?></option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="tav-btn-filter tav-storytellers-apply"><?php esc_html_e('Apply', 'the-admin-vault'); ?></button>

            <?php if ($has_active_filters): ?>
                <a href="<?php echo esc_url(tav_get_dashboard_view_url('storytellers')); ?>" class="tav-storytellers-clear tav-storytellers-nav">
                    <?php esc_html_e('Clear', 'the-admin-vault'); ?>
                </a>
            <?php endif; ?>
        </div>
    </form>

    <div class="tav-storytellers-results" id="tav-storytellers-results">
        <div class="tav-storytellers-loading" id="tav-storytellers-loading" aria-hidden="true">
            <span class="tav-storytellers-spinner" aria-hidden="true"></span>
            <span class="tav-storytellers-loading-text"><?php esc_html_e('Loading…', 'the-admin-vault'); ?></span>
        </div>

    <div class="tav-boutique-table-wrap tav-storytellers-table-wrap">
        <table class="tav-boutique-table tav-storytellers-table">
            <thead>
                <tr>
                    <th class="tav-col-sortable"><?php esc_html_e('Name', 'the-admin-vault'); ?> <span class="tav-sort-icon">↕</span></th>
                    <th class="tav-col-sortable"><?php esc_html_e('Region', 'the-admin-vault'); ?> <span class="tav-sort-icon">↕</span></th>
                    <th class="tav-col-sortable"><?php esc_html_e('Niche', 'the-admin-vault'); ?> <span class="tav-sort-icon">↕</span></th>
                    <th class="tav-col-sortable"><?php esc_html_e('Platform', 'the-admin-vault'); ?> <span class="tav-sort-icon">↕</span></th>
                    <th class="tav-col-sortable"><?php esc_html_e('Followers', 'the-admin-vault'); ?> <span class="tav-sort-icon">↕</span></th>
                    <?php if ($can_view_full_roster) : ?>
                        <th class="tav-col-sortable"><?php esc_html_e('Engagement', 'the-admin-vault'); ?> <span class="tav-sort-icon">↕</span></th>
                        <th class="tav-col-sortable"><?php esc_html_e('Status', 'the-admin-vault'); ?> <span class="tav-sort-icon">↕</span></th>
                    <?php endif; ?>
                    <th class="tav-col-actions"><?php esc_html_e('Actions', 'the-admin-vault'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php
                $paged = max(1, (int)($_GET['paged'] ?? 1));
                $posts_per_page = 20;
                
                $args = [
                    'post_type'      => 'storyteller',
                    'post_status'    => 'publish',
                    'orderby'        => 'title',
                    'order'          => 'ASC',
                ];

                // Geography filters run against the P0 fields, with the deprecated
                // free-text `location` as an OR-fallback so records that have not
                // been through the migration are still findable.
                $meta_query = [];

                if ($country_query) {
                    $country_label = $country_choices[$country_query] ?? $country_query;
                    $meta_query[] = [
                        'relation' => 'OR',
                        [
                            'key'     => 'country',
                            'value'   => $country_query,
                            'compare' => '=',
                        ],
                        [
                            'key'     => 'location',
                            'value'   => $country_label,
                            'compare' => 'LIKE',
                        ],
                    ];
                }

                if ($city_query) {
                    $meta_query[] = [
                        'relation' => 'OR',
                        [
                            'key'     => 'city',
                            'value'   => $city_query,
                            'compare' => 'LIKE',
                        ],
                        [
                            'key'     => 'location',
                            'value'   => $city_query,
                            'compare' => 'LIKE',
                        ],
                    ];
                }

                if ($language_query) {
                    // `languages` is a multi-select, stored serialized by ACF.
                    $meta_query[] = [
                        'key'     => 'languages',
                        'value'   => '"' . $language_query . '"',
                        'compare' => 'LIKE',
                    ];
                }

                if (!empty($meta_query)) {
                    $meta_query['relation'] = 'AND';
                    $args['meta_query']     = $meta_query;
                }

                if ($niche_query) {
                    $args['tax_query'] = [
                        [
                            'taxonomy' => 'vs_niche',
                            'field'    => 'slug',
                            'terms'    => $niche_query,
                        ],
                    ];
                }

                if ($has_php_search) {
                    $args['posts_per_page'] = -1;
                    $st_query = new WP_Query($args);
                    $matched  = array_values(array_filter(
                        $st_query->posts,
                        static function ($post) use ($search_query) {
                            return tav_storyteller_matches_search($post->ID, $search_query);
                        }
                    ));
                    wp_reset_postdata();

                    $total_items = count($matched);
                    $total_pages = max(1, (int) ceil($total_items / $posts_per_page));
                    $paged       = min($paged, $total_pages);
                    $all_st      = array_slice($matched, ($paged - 1) * $posts_per_page, $posts_per_page);
                } else {
                    $args['posts_per_page'] = $posts_per_page;
                    $args['paged']          = $paged;
                    $st_query               = new WP_Query($args);
                    $all_st                 = $st_query->posts;
                    $total_pages            = max(1, (int) $st_query->max_num_pages);
                    wp_reset_postdata();
                }

                if (!empty($all_st)):
                    foreach ($all_st as $post):
                        $loc = tav_format_location_display(
                            get_field('country', $post->ID),
                            get_field('city', $post->ID),
                            get_field('location', $post->ID) ?: ''
                        ) ?: '—';

                        $row_languages = (array) (get_field('languages', $post->ID) ?: []);
                        $language_labels = array_map(
                            static fn($code) => $language_choices[$code] ?? $code,
                            $row_languages
                        );
                        
                        // Aggregate data from the platforms repeater.
                        // Read via get_field() (array) instead of have_rows():
                        // have_rows() can mis-read when iterating many posts in a
                        // single request, which made saved rows show 0 followers
                        // and "—" platforms. get_field() matches how the save hook
                        // reads the data, so the list always reflects saved values.
                        $plat_list = [];
                        $followers = 0;

                        $platform_rows = get_field('platforms_repeater', $post->ID);
                        if (is_array($platform_rows)) {
                            foreach ($platform_rows as $p_row) {
                                $p_name = (string) ($p_row['platform_name'] ?? '');
                                if ($p_name !== '') {
                                    $plat_list[] = ucfirst($p_name);
                                }
                                $followers += (int) ($p_row['follower_count'] ?? 0);
                            }
                        }

                        $niche_terms = wp_get_post_terms($post->ID, 'vs_niche', ['fields' => 'names']);
                        $niche = !empty($niche_terms) ? implode(', ', $niche_terms) : '—';

                        $plat_str    = !empty($plat_list) ? implode(', ', array_unique($plat_list)) : '—';
                        // Read the pre-calculated average written by tav_persist_avg_engagement_rate.
                        $engagement  = (float) get_post_meta($post->ID, 'tav_avg_engagement_rate', true);

                        $record_status = get_field('record_status', $post->ID) ?: 'candidate';
                        $bio = get_field('bio', $post->ID) ?: '';
                        $bio_excerpt = $bio ? wp_trim_words(wp_strip_all_tags($bio), 8, '…') : '';
                        $initials = tav_get_initials($post->post_title);
                        $thumb_id = get_post_thumbnail_id($post->ID);
                        $profile_image_id = get_field('profile_image', $post->ID);
                        if (!$thumb_id && $profile_image_id) {
                            $thumb_id = (int) $profile_image_id;
                        }

                        ?>
                        <tr>
                            <td>
                                <div class="tav-cell-name">
                                    <div class="tav-boutique-avatar">
                                        <?php if ($thumb_id):
                                            echo wp_get_attachment_image($thumb_id, [40, 40]);
                                        else:
                                            echo esc_html($initials);
                                        endif; ?>
                                    </div>
                                    <div class="tav-name-stack">
                                        <span class="tav-name-text"><?php echo esc_html($post->post_title); ?></span>
                                        <?php if ($bio_excerpt): ?>
                                            <span class="tav-name-role"><?php echo esc_html($bio_excerpt); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="tav-cell-secondary"><?php echo esc_html($loc); ?></span>
                                <?php if (!empty($language_labels)): ?>
                                    <span class="tav-cell-muted tav-cell-languages"><?php echo esc_html(implode(', ', $language_labels)); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><span class="tav-cell-secondary tav-cell-niche"><?php echo esc_html($niche); ?></span></td>
                            <td><span class="tav-cell-secondary"><?php echo esc_html($plat_str); ?></span></td>
                            <td><span class="tav-cell-primary"><?php echo esc_html(tav_format_metric((int)$followers)); ?></span></td>
                            <?php if ($can_view_full_roster) : ?>
                            <td>
                                <?php if ($engagement > 0):
                                    $eng_class = $engagement >= 6 ? 'tav-eng-high' : ($engagement >= 3 ? 'tav-eng-mid' : 'tav-eng-low');
                                ?>
                                    <span class="tav-engagement-badge <?php echo esc_attr($eng_class); ?>">
                                        <?php echo esc_html(rtrim(rtrim(number_format($engagement, 1), '0'), '.') . '%'); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="tav-cell-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="tav-record-status tav-record-status--<?php echo esc_attr($record_status); ?>">
                                    <?php echo esc_html(ucwords(str_replace('_', ' ', $record_status))); ?>
                                </span>
                            </td>
                            <?php endif; ?>
                            <td class="actions tav-col-actions">
                                <div class="tav-actions-wrap">
                                    <a href="<?php echo esc_url(tav_get_dashboard_view_url('edit-teller', ['post_id' => $post->ID])); ?>" class="tav-btn-icon" title="Edit">
                                        <span class="dashicons dashicons-edit"></span>
                                    </a>
                                    <?php if (current_user_can('delete_post', $post->ID)) : ?>
                                    <a href="<?php echo esc_url(get_delete_post_link($post->ID)); ?>" class="tav-btn-icon delete" title="Delete">
                                        <span class="dashicons dashicons-trash"></span>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php
                    endforeach;
                else: ?>
                    <tr>
                        <td colspan="<?php echo esc_attr((string) $roster_col_count); ?>" class="tav-empty"><?php esc_html_e('No storytellers found.', 'the-admin-vault'); ?></td>
                    </tr>
                <?php
                endif; ?>
            </tbody>
        </table>
    </div>

    <div class="tav-pagination-wrap tav-storytellers-pagination">
        <span class="tav-pagination-info">
            <?php printf(esc_html__('Page %1$d of %2$d', 'the-admin-vault'), $paged, max(1, (int) $total_pages)); ?>
        </span>
        <div class="tav-pagination-buttons">
            <?php if ($paged > 1): ?>
                <a href="<?php echo esc_url(tav_storytellers_filter_url(['paged' => $paged - 1])); ?>" class="tav-btn tav-btn-outline tav-storytellers-nav">
                    <?php esc_html_e('Previous', 'the-admin-vault'); ?>
                </a>
            <?php else: ?>
                <button type="button" class="tav-btn tav-btn-outline" disabled>
                    <?php esc_html_e('Previous', 'the-admin-vault'); ?>
                </button>
            <?php endif; ?>

            <?php if ($paged < $total_pages): ?>
                <a href="<?php echo esc_url(tav_storytellers_filter_url(['paged' => $paged + 1])); ?>" class="tav-btn tav-btn-primary tav-storytellers-nav">
                    <?php esc_html_e('Next', 'the-admin-vault'); ?>
                </a>
            <?php else: ?>
                <button type="button" class="tav-btn tav-btn-primary" disabled>
                    <?php esc_html_e('Next', 'the-admin-vault'); ?>
                </button>
            <?php endif; ?>
        </div>
    </div>
    </div><!-- /.tav-storytellers-results -->

<?php elseif ($is_add_teller || $is_edit_teller):
    $post_id = $is_edit_teller ? (int)$_GET['post_id'] : 'new_post';
    $title = $is_edit_teller ? __('Edit Storyteller', 'the-admin-vault') : __('Add New Storyteller', 'the-admin-vault');
    
    // Get existing data if editing
    $first_name = '';
    $last_name = '';
    $bio = '';
    $location = '';
    $country = '';
    $city = '';
    $languages = [];
    $record_status = 'candidate';
    $contact_email = '';
    $engaged_with = [];
    $internal_tag_ids = [];
    $date_added = '';
    $engagement_rate = 0.0;
    $engagement_rate_view = 0.0;
    $platforms = [];
    $sample_works = [];
    $profile_image_id = '';
    $selected_niches = [];
    
    if ($is_edit_teller && $post_id !== 'new_post') {
        $post = get_post($post_id);
        if ($post) {
            $full_name = $post->post_title;
            $name_parts = explode(' ', $full_name, 2);
            $first_name = $name_parts[0] ?? '';
            $last_name = $name_parts[1] ?? '';
        }
        $bio = get_field('bio', $post_id) ?: '';
        $country = get_field('country', $post_id) ?: '';
        $city = get_field('city', $post_id) ?: '';
        $location = get_field('location', $post_id) ?: '';
        $languages = (array) (get_field('languages', $post_id) ?: []);
        $record_status = get_field('record_status', $post_id) ?: 'candidate';
        $contact_email = get_field('contact_email', $post_id) ?: get_field('private_contact', $post_id) ?: '';
        $engaged_with = get_field('engaged_with', $post_id) ?: [];
        if (!is_array($engaged_with)) {
            $engaged_with = $engaged_with !== '' ? [(int) $engaged_with] : [];
        }
        $date_added = get_field('date_added', $post_id) ?: '';
        $profile_image_id = get_field('profile_image', $post_id) ?: '';
        
        // Get platforms
        $platforms = get_field('platforms_repeater', $post_id) ?: [];
        
        // Get sample works
        $sample_works = get_field('sample_work', $post_id) ?: [];
        
        // Get niches
        $niche_terms = wp_get_post_terms($post_id, 'vs_niche', ['fields' => 'ids']);
        $selected_niches = is_array($niche_terms) ? $niche_terms : [];

        $internal_terms = wp_get_post_terms($post_id, 'vs_internal_tag', ['fields' => 'ids']);
        $internal_tag_ids = is_array($internal_terms) ? $internal_terms : [];
        
        // Follower- and view-based rates are never averaged together (§11.2), so the
        // preview mirrors the persisted value: one weighted figure per denominator.
        $engagement_rate      = tav_calculate_weighted_engagement_rate($platforms, 'follower');
        $engagement_rate_view = tav_calculate_weighted_engagement_rate($platforms, 'view');
    }

    $engagement_warnings = $is_edit_teller && $post_id !== 'new_post'
        ? tav_get_platform_row_warnings($platforms)
        : [];
    $form_error = isset($_GET['tav_form_error']) ? sanitize_text_field(wp_unslash($_GET['tav_form_error'])) : '';
    
    // Get all niches for dropdown
    $all_niches = get_terms([
        'taxonomy' => 'vs_niche',
        'hide_empty' => false,
    ]);

    $all_internal_tags = get_terms([
        'taxonomy'   => 'vs_internal_tag',
        'hide_empty' => false,
    ]);
    
    // Platform choices
    $platform_choices = [
        'instagram' => 'Instagram',
        'tiktok' => 'TikTok',
        'youtube' => 'YouTube',
        'twitter' => 'X / Twitter',
        'facebook' => 'Facebook',
        'linkedin' => 'LinkedIn',
        'website' => 'Website',
        'other' => 'Other',
    ];
    ?>
    
    <!-- Back Link -->
    <a href="<?php echo esc_url(tav_get_dashboard_view_url('storytellers')); ?>" class="tav-back-link">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M10 12L6 8L10 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <?php esc_html_e('Back to Storytellers', 'the-admin-vault'); ?>
    </a>
    
    <h1 class="tav-form-title"><?php echo esc_html($title); ?></h1>
    <div id="tav-dedup-banner" class="tav-form-notice tav-form-notice--warning" hidden></div>

    <?php if (!empty($_GET['saved'])): ?>
        <div class="tav-form-notice tav-form-notice--success">
            <?php esc_html_e('Storyteller saved.', 'the-admin-vault'); ?>
        </div>
    <?php endif; ?>

    <?php if ($form_error !== ''): ?>
        <div class="tav-form-notice tav-form-notice--error">
            <strong><?php esc_html_e('Not saved:', 'the-admin-vault'); ?></strong>
            <?php echo esc_html($form_error); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($engagement_warnings)): ?>
        <div class="tav-form-notice tav-form-notice--warning">
            <strong><?php esc_html_e('Check these figures:', 'the-admin-vault'); ?></strong>
            <ul>
                <?php foreach ($engagement_warnings as $warning): ?>
                    <li><?php echo esc_html($warning); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="tav-storyteller-form-panel">
        <form id="tav-storyteller-form" method="post" enctype="multipart/form-data">
            <?php wp_nonce_field('tav_save_storyteller', 'tav_storyteller_nonce'); ?>
            <input type="hidden" name="tav_action" value="save_storyteller">
            <input type="hidden" name="post_id" value="<?php echo esc_attr($is_edit_teller ? $post_id : ''); ?>">
            
            <!-- Name Fields -->
            <div class="tav-form-row tav-form-row--2col">
                <div class="tav-form-group">
                    <label for="first_name"><?php esc_html_e('First Name', 'the-admin-vault'); ?></label>
                    <input type="text" id="first_name" name="first_name" value="<?php echo esc_attr($first_name); ?>" placeholder="<?php esc_attr_e('First Name...', 'the-admin-vault'); ?>">
                </div>
                <div class="tav-form-group">
                    <label for="last_name"><?php esc_html_e('Last Name', 'the-admin-vault'); ?></label>
                    <input type="text" id="last_name" name="last_name" value="<?php echo esc_attr($last_name); ?>" placeholder="<?php esc_attr_e('Last Name...', 'the-admin-vault'); ?>">
                </div>
            </div>
            
            <!-- Profile Image -->
            <div class="tav-form-group">
                <label><?php esc_html_e('Profile Image', 'the-admin-vault'); ?></label>
                <div class="tav-upload-zone" id="profile-image-zone">
                    <input type="hidden" name="profile_image" id="profile_image" value="<?php echo esc_attr($profile_image_id); ?>">
                    <div class="tav-upload-preview" id="profile-image-preview" style="<?php echo $profile_image_id ? '' : 'display:none;'; ?>">
                        <?php if ($profile_image_id): ?>
                            <?php echo wp_get_attachment_image($profile_image_id, 'thumbnail'); ?>
                        <?php endif; ?>
                        <button type="button" class="tav-upload-remove" id="remove-profile-image">&times;</button>
                    </div>
                    <div class="tav-upload-placeholder" id="profile-image-placeholder" style="<?php echo $profile_image_id ? 'display:none;' : ''; ?>">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M21 15V19C21 19.5304 20.7893 20.0391 20.4142 20.4142C20.0391 20.7893 19.5304 21 19 21H5C4.46957 21 3.96086 20.7893 3.58579 20.4142C3.21071 20.0391 3 19.5304 3 19V15" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M17 8L12 3L7 8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M12 3V15" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span class="tav-upload-text"><?php esc_html_e('Click to upload and attach files', 'the-admin-vault'); ?></span>
                        <span class="tav-upload-hint"><?php esc_html_e('PNG, JPG (max. 800×400px)', 'the-admin-vault'); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Bio -->
            <div class="tav-form-group">
                <label for="bio"><?php esc_html_e('Bio', 'the-admin-vault'); ?></label>
                <textarea id="bio" name="bio" rows="4" placeholder="<?php esc_attr_e('Placeholder text here...', 'the-admin-vault'); ?>"><?php echo esc_textarea($bio); ?></textarea>
            </div>
            
            <!-- Geography + Record Status -->
            <div class="tav-form-row tav-form-row--3col">
                <div class="tav-form-group">
                    <label for="country"><?php esc_html_e('Country', 'the-admin-vault'); ?></label>
                    <select id="country" name="country">
                        <option value=""><?php esc_html_e('Select country...', 'the-admin-vault'); ?></option>
                        <?php foreach (tav_get_country_choices() as $code => $label): ?>
                            <option value="<?php echo esc_attr($code); ?>" <?php selected($country, $code); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="tav-form-group">
                    <label for="city"><?php esc_html_e('City', 'the-admin-vault'); ?></label>
                    <input type="text" id="city" name="city" value="<?php echo esc_attr($city); ?>" placeholder="<?php esc_attr_e('City...', 'the-admin-vault'); ?>">
                </div>
                <div class="tav-form-group">
                    <label for="record_status"><?php esc_html_e('Record Status', 'the-admin-vault'); ?></label>
                    <select id="record_status" name="record_status">
                        <?php foreach (['candidate', 'screened', 'cleared_somewhere', 'flagged', 'rejected', 'archived'] as $status_opt): ?>
                            <option value="<?php echo esc_attr($status_opt); ?>" <?php selected($record_status, $status_opt); ?>><?php echo esc_html(ucwords(str_replace('_', ' ', $status_opt))); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="tav-form-group">
                <label for="languages"><?php esc_html_e('Languages', 'the-admin-vault'); ?></label>
                <select id="languages" name="languages[]" multiple size="5">
                    <?php foreach (tav_get_language_choices() as $code => $label): ?>
                        <option value="<?php echo esc_attr($code); ?>" <?php selected(in_array($code, $languages, true)); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="description"><?php esc_html_e('Hold Ctrl / Cmd to select more than one.', 'the-admin-vault'); ?></p>
            </div>

            <?php if ($location && !$country): ?>
            <div class="tav-form-group">
                <label><?php esc_html_e('Legacy Location', 'the-admin-vault'); ?></label>
                <input type="text" name="location" value="<?php echo esc_attr($location); ?>" readonly>
            </div>
            <?php endif; ?>

            <div class="tav-form-row tav-form-row--2col">
                <div class="tav-form-group">
                    <label for="contact_email"><?php esc_html_e('Contact Email', 'the-admin-vault'); ?></label>
                    <input type="email" id="contact_email" name="contact_email" value="<?php echo esc_attr($contact_email); ?>">
                </div>
                <div class="tav-form-group">
                    <label for="engaged_with"><?php esc_html_e('Engaged With (clients)', 'the-admin-vault'); ?></label>
                    <?php
                    $engaged_ids = is_array($engaged_with) ? array_map('intval', $engaged_with) : [];
                    $clients     = get_users(['role' => 'um_client', 'orderby' => 'display_name', 'order' => 'ASC']);
                    ?>
                    <select id="engaged_with" name="engaged_with[]" multiple size="4" class="tav-input-block">
                        <?php foreach ($clients as $client_user) : ?>
                            <option value="<?php echo esc_attr((string) $client_user->ID); ?>" <?php selected(in_array((int) $client_user->ID, $engaged_ids, true)); ?>>
                                <?php echo esc_html($client_user->display_name . ' (' . $client_user->user_email . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <!-- Platforms -->
            <div class="tav-form-group">
                <label><?php esc_html_e('Platforms', 'the-admin-vault'); ?></label>
                <p class="tav-field-hint">
                    <?php esc_html_e('Engagement is accepted up to 25%, warned above 15% and rejected above 40%. Record the figures date and denominator so rates are never averaged across different bases.', 'the-admin-vault'); ?>
                </p>
                <div id="platforms-container">
                    <?php 
                    if (empty($platforms)) {
                        $platforms = [['platform_name' => '', 'handle' => '', 'follower_count' => '', 'profile_url' => '', 'engagement_rate' => '']];
                    }
                    foreach ($platforms as $index => $platform): 
                    ?>
                    <div class="tav-repeater-row tav-platform-row" data-index="<?php echo $index; ?>">
                        <div class="tav-form-row tav-form-row--5col">
                            <div class="tav-form-group">
                                <select name="platforms[<?php echo $index; ?>][platform_name]">
                                    <option value=""><?php esc_html_e('Select platform', 'the-admin-vault'); ?></option>
                                    <?php foreach ($platform_choices as $val => $label): ?>
                                        <option value="<?php echo esc_attr($val); ?>" <?php selected($platform['platform_name'] ?? '', $val); ?>><?php echo esc_html($label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="tav-form-group">
                                <input type="text" name="platforms[<?php echo $index; ?>][handle]" value="<?php echo esc_attr($platform['handle'] ?? ''); ?>" placeholder="<?php esc_attr_e('Handle...', 'the-admin-vault'); ?>">
                            </div>
                            <div class="tav-form-group">
                                <input type="number" name="platforms[<?php echo $index; ?>][follower_count]" value="<?php echo esc_attr($platform['follower_count'] ?? ''); ?>" placeholder="<?php esc_attr_e('Followers...', 'the-admin-vault'); ?>">
                            </div>
                            <div class="tav-form-group">
                                <input type="number" step="0.01" min="0" max="40" name="platforms[<?php echo $index; ?>][engagement_rate]" value="<?php echo esc_attr($platform['engagement_rate'] ?? ''); ?>" placeholder="<?php esc_attr_e('Eng. %...', 'the-admin-vault'); ?>" class="tav-engagement-input">
                            </div>
                            <div class="tav-form-group">
                                <input type="url" name="platforms[<?php echo $index; ?>][profile_url]" value="<?php echo esc_attr($platform['profile_url'] ?? ''); ?>" placeholder="<?php esc_attr_e('Profile URL...', 'the-admin-vault'); ?>">
                            </div>
                        </div>
                        <div class="tav-form-row tav-form-row--4col tav-platform-row-meta">
                            <div class="tav-form-group">
                                <label class="tav-sublabel"><?php esc_html_e('Figures as of', 'the-admin-vault'); ?></label>
                                <input type="date" name="platforms[<?php echo $index; ?>][figures_as_of]" value="<?php echo esc_attr($platform['figures_as_of'] ?? ''); ?>">
                            </div>
                            <div class="tav-form-group">
                                <label class="tav-sublabel"><?php esc_html_e('Denominator', 'the-admin-vault'); ?></label>
                                <select name="platforms[<?php echo $index; ?>][denominator_type]">
                                    <?php foreach (tav_get_denominator_type_choices() as $val => $label): ?>
                                        <option value="<?php echo esc_attr($val); ?>" <?php selected($platform['denominator_type'] ?? 'follower', $val); ?>><?php echo esc_html($label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="tav-form-group">
                                <label class="tav-sublabel"><?php esc_html_e('Sample size', 'the-admin-vault'); ?></label>
                                <input type="number" min="1" name="platforms[<?php echo $index; ?>][sample_size]" value="<?php echo esc_attr($platform['sample_size'] ?? 12); ?>" placeholder="12">
                            </div>
                            <div class="tav-form-group">
                                <label class="tav-sublabel"><?php esc_html_e('Normalized handle', 'the-admin-vault'); ?></label>
                                <input type="text" value="<?php echo esc_attr($platform['normalized_handle'] ?? ''); ?>" readonly class="tav-input-readonly" placeholder="<?php esc_attr_e('Set on save', 'the-admin-vault'); ?>">
                            </div>
                        </div>
                        <?php if ($index > 0): ?>
                        <button type="button" class="tav-repeater-remove" onclick="this.closest('.tav-repeater-row').remove();">&times;</button>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="tav-add-row-btn" id="add-platform">
                    <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M6 1V11M1 6H11" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                    <?php esc_html_e('Add Another Platform', 'the-admin-vault'); ?>
                </button>
            </div>
            
            <!-- Average Engagement Rate (calculated, read-only) -->
            <div class="tav-form-row tav-form-row--2col">
                <div class="tav-form-group">
                    <label for="engagement_rate"><?php esc_html_e('Average Engagement Rate (follower-based)', 'the-admin-vault'); ?></label>
                    <input type="text" id="engagement_rate" value="<?php echo esc_attr($engagement_rate > 0 ? $engagement_rate . '%' : '—'); ?>" readonly class="tav-input-readonly">
                    <p class="tav-field-hint"><?php esc_html_e('Follower-weighted across follower-based platform rows.', 'the-admin-vault'); ?></p>
                </div>
                <div class="tav-form-group">
                    <label for="engagement_rate_view"><?php esc_html_e('Average Engagement Rate (view-based)', 'the-admin-vault'); ?></label>
                    <input type="text" id="engagement_rate_view" value="<?php echo esc_attr($engagement_rate_view > 0 ? $engagement_rate_view . '%' : '—'); ?>" readonly class="tav-input-readonly">
                    <p class="tav-field-hint"><?php esc_html_e('Kept separate — view-based rates are never averaged with follower-based ones.', 'the-admin-vault'); ?></p>
                </div>
            </div>
            
            <!-- Niche -->
            <div class="tav-form-group">
                <label for="niche"><?php esc_html_e('Niche', 'the-admin-vault'); ?></label>
                <select id="niche" name="niche[]" multiple class="tav-select-multiple">
                    <option value="" disabled><?php esc_html_e('Select a niche', 'the-admin-vault'); ?></option>
                    <?php if (!is_wp_error($all_niches)): foreach ($all_niches as $niche): ?>
                        <option value="<?php echo esc_attr($niche->term_id); ?>" <?php echo in_array($niche->term_id, $selected_niches) ? 'selected' : ''; ?>>
                            <?php echo esc_html($niche->name); ?>
                        </option>
                    <?php endforeach; endif; ?>
                </select>
            </div>
            
            <!-- Sample Work -->
            <div class="tav-form-group">
                <label><?php esc_html_e('Sample Work', 'the-admin-vault'); ?></label>
                <div id="sample-work-container">
                    <?php 
                    if (empty($sample_works)) {
                        $sample_works = [['content_title' => '', 'platform' => '', 'view_count' => '', 'url' => '']];
                    }
                    foreach ($sample_works as $index => $sample): 
                    ?>
                    <div class="tav-repeater-row tav-sample-row" data-index="<?php echo $index; ?>">
                        <div class="tav-form-row tav-form-row--4col">
                            <div class="tav-form-group">
                                <input type="text" name="sample_work[<?php echo $index; ?>][content_title]" value="<?php echo esc_attr($sample['content_title'] ?? ''); ?>" placeholder="<?php esc_attr_e('Content title...', 'the-admin-vault'); ?>">
                            </div>
                            <div class="tav-form-group">
                                <select name="sample_work[<?php echo $index; ?>][platform]">
                                    <option value=""><?php esc_html_e('Platform', 'the-admin-vault'); ?></option>
                                    <?php foreach ($platform_choices as $val => $label): ?>
                                        <option value="<?php echo esc_attr($val); ?>" <?php selected($sample['platform'] ?? '', $val); ?>><?php echo esc_html($label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="tav-form-group">
                                <input type="number" name="sample_work[<?php echo $index; ?>][view_count]" value="<?php echo esc_attr($sample['view_count'] ?? ''); ?>" placeholder="<?php esc_attr_e('View count...', 'the-admin-vault'); ?>">
                            </div>
                            <div class="tav-form-group">
                                <input type="url" name="sample_work[<?php echo $index; ?>][url]" value="<?php echo esc_attr($sample['url'] ?? ''); ?>" placeholder="<?php esc_attr_e('URL...', 'the-admin-vault'); ?>">
                            </div>
                        </div>
                        <?php if ($index > 0): ?>
                        <button type="button" class="tav-repeater-remove" onclick="this.closest('.tav-repeater-row').remove();">&times;</button>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="tav-add-row-btn" id="add-sample-work">
                    <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M6 1V11M1 6H11" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                    <?php esc_html_e('Add Another Work', 'the-admin-vault'); ?>
                </button>
            </div>
            
            <!-- Date Added -->
            <div class="tav-form-group">
                <label for="date_added"><?php esc_html_e('Date Added', 'the-admin-vault'); ?></label>
                <input type="date" id="date_added" name="date_added" value="<?php echo esc_attr($date_added); ?>" placeholder="<?php esc_attr_e('Date', 'the-admin-vault'); ?>">
            </div>
            
            <!-- Internal Tags -->
            <div class="tav-form-group">
                <label for="internal_tags"><?php esc_html_e('Internal Tags', 'the-admin-vault'); ?></label>
                <select id="internal_tags" name="internal_tags[]" multiple size="4">
                    <?php if (!is_wp_error($all_internal_tags)) : foreach ($all_internal_tags as $tag): ?>
                        <option value="<?php echo esc_attr($tag->term_id); ?>" <?php echo in_array($tag->term_id, $internal_tag_ids, true) ? 'selected' : ''; ?>><?php echo esc_html($tag->name); ?></option>
                    <?php endforeach; endif; ?>
                </select>
            </div>
            
            <!-- Form Actions -->
            <div class="tav-form-actions">
                <a href="<?php echo esc_url(tav_get_dashboard_view_url('storytellers')); ?>" class="tav-btn-cancel">
                    <?php esc_html_e('Cancel', 'the-admin-vault'); ?>
                </a>
                <button type="submit" class="tav-btn-submit">
                    <?php echo $is_edit_teller ? esc_html__('Update Storyteller', 'the-admin-vault') : esc_html__('Add Storyteller', 'the-admin-vault'); ?>
                </button>
            </div>
        </form>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        // Platform choices template
        var platformChoices = <?php echo json_encode($platform_choices); ?>;
        
        // Add Platform Row
        var denominatorChoices = <?php echo json_encode(tav_get_denominator_type_choices()); ?>;
        var platformIndex = <?php echo count($platforms); ?>;
        $('#add-platform').on('click', function() {
            var optionsHtml = '<option value=""><?php esc_html_e('Select platform', 'the-admin-vault'); ?></option>';
            $.each(platformChoices, function(val, label) {
                optionsHtml += '<option value="' + val + '">' + label + '</option>';
            });

            var denominatorHtml = '';
            $.each(denominatorChoices, function(val, label) {
                denominatorHtml += '<option value="' + val + '">' + label + '</option>';
            });

            var html = '<div class="tav-repeater-row tav-platform-row" data-index="' + platformIndex + '">' +
                '<div class="tav-form-row tav-form-row--5col">' +
                    '<div class="tav-form-group"><select name="platforms[' + platformIndex + '][platform_name]">' + optionsHtml + '</select></div>' +
                    '<div class="tav-form-group"><input type="text" name="platforms[' + platformIndex + '][handle]" placeholder="<?php esc_attr_e('Handle...', 'the-admin-vault'); ?>"></div>' +
                    '<div class="tav-form-group"><input type="number" name="platforms[' + platformIndex + '][follower_count]" placeholder="<?php esc_attr_e('Followers...', 'the-admin-vault'); ?>"></div>' +
                    '<div class="tav-form-group"><input type="number" step="0.01" min="0" max="40" class="tav-engagement-input" name="platforms[' + platformIndex + '][engagement_rate]" placeholder="<?php esc_attr_e('Eng. %...', 'the-admin-vault'); ?>"></div>' +
                    '<div class="tav-form-group"><input type="url" name="platforms[' + platformIndex + '][profile_url]" placeholder="<?php esc_attr_e('Profile URL...', 'the-admin-vault'); ?>"></div>' +
                '</div>' +
                '<div class="tav-form-row tav-form-row--4col tav-platform-row-meta">' +
                    '<div class="tav-form-group"><label class="tav-sublabel"><?php esc_html_e('Figures as of', 'the-admin-vault'); ?></label><input type="date" name="platforms[' + platformIndex + '][figures_as_of]"></div>' +
                    '<div class="tav-form-group"><label class="tav-sublabel"><?php esc_html_e('Denominator', 'the-admin-vault'); ?></label><select name="platforms[' + platformIndex + '][denominator_type]">' + denominatorHtml + '</select></div>' +
                    '<div class="tav-form-group"><label class="tav-sublabel"><?php esc_html_e('Sample size', 'the-admin-vault'); ?></label><input type="number" min="1" name="platforms[' + platformIndex + '][sample_size]" value="12"></div>' +
                    '<div class="tav-form-group"><label class="tav-sublabel"><?php esc_html_e('Normalized handle', 'the-admin-vault'); ?></label><input type="text" readonly class="tav-input-readonly" placeholder="<?php esc_attr_e('Set on save', 'the-admin-vault'); ?>"></div>' +
                '</div>' +
                '<button type="button" class="tav-repeater-remove" onclick="this.closest(\'.tav-repeater-row\').remove();">&times;</button>' +
            '</div>';
            $('#platforms-container').append(html);
            platformIndex++;
        });

        function tavShowDedup(html) {
            var $b = $('#tav-dedup-banner');
            if (!html) {
                $b.prop('hidden', true).empty();
                return;
            }
            $b.html(html).prop('hidden', false);
        }

        function tavLookupHandle($row) {
            if (typeof tavData === 'undefined') {
                return;
            }
            var platform = $row.find('select[name*="[platform_name]"]').val();
            var handle = $row.find('input[name*="[handle]"]').val();
            if (!platform || !handle) {
                return;
            }
            $.post(tavData.ajaxurl, {
                action: 'tav_lookup_platform_handle',
                nonce: tavData.nonce,
                platform: platform,
                handle: handle,
                exclude: $('input[name="post_id"]').val() || 0
            }, function (res) {
                if (!res || !res.success || !res.data || !res.data.match) {
                    return;
                }
                var m = res.data.match;
                tavShowDedup(
                    '<strong><?php echo esc_js(__('This handle already exists.', 'the-admin-vault')); ?></strong> ' +
                    '<?php echo esc_js(__('Open the existing record instead of creating a duplicate:', 'the-admin-vault')); ?> ' +
                    '<a href="' + m.url + '">' + m.title + '</a>'
                );
            });
        }

        $('#platforms-container').on('blur', 'input[name*="[handle]"]', function () {
            tavLookupHandle($(this).closest('.tav-platform-row'));
        });
        $('#platforms-container').on('change', 'select[name*="[platform_name]"]', function () {
            tavLookupHandle($(this).closest('.tav-platform-row'));
        });

        var nameTimer;
        function tavLookupName() {
            if (typeof tavData === 'undefined') {
                return;
            }
            clearTimeout(nameTimer);
            nameTimer = setTimeout(function () {
                $.post(tavData.ajaxurl, {
                    action: 'tav_lookup_creator_name',
                    nonce: tavData.nonce,
                    first_name: $('#first_name').val(),
                    last_name: $('#last_name').val(),
                    exclude: $('input[name="post_id"]').val() || 0
                }, function (res) {
                    if (!res || !res.success || !res.data || !res.data.matches || !res.data.matches.length) {
                        return;
                    }
                    var links = res.data.matches.map(function (m) {
                        return '<a href="' + m.url + '">' + m.title + '</a>';
                    }).join(', ');
                    tavShowDedup(
                        '<strong><?php echo esc_js(__('A similar name is already on the roster.', 'the-admin-vault')); ?></strong> ' +
                        '<?php echo esc_js(__('This is a warning — handles change. Existing records:', 'the-admin-vault')); ?> ' +
                        links
                    );
                });
            }, 400);
        }
        $('#first_name, #last_name').on('blur', tavLookupName);

        // Mirror the server-side engagement bounds while typing (§11.2).
        $('#platforms-container').on('input', '.tav-engagement-input', function() {
            var $input = $(this);
            var rate   = parseFloat($input.val());
            var $row   = $input.closest('.tav-platform-row');
            $row.find('.tav-inline-warning').remove();
            $input.removeClass('tav-input-error tav-input-warning');

            if (isNaN(rate)) {
                return;
            }
            if (rate > 40) {
                $input.addClass('tav-input-error');
                $input.after('<span class="tav-inline-warning tav-inline-warning--error"><?php echo esc_js(__('Above 40% — this will be rejected on save.', 'the-admin-vault')); ?></span>');
            } else if (rate > 15) {
                $input.addClass('tav-input-warning');
                $input.after('<span class="tav-inline-warning"><?php echo esc_js(__('Above 15% — verify before saving.', 'the-admin-vault')); ?></span>');
            }
        });
        
        // Add Sample Work Row
        var sampleIndex = <?php echo count($sample_works); ?>;
        $('#add-sample-work').on('click', function() {
            var optionsHtml = '<option value=""><?php esc_html_e('Platform', 'the-admin-vault'); ?></option>';
            $.each(platformChoices, function(val, label) {
                optionsHtml += '<option value="' + val + '">' + label + '</option>';
            });
            
            var html = '<div class="tav-repeater-row tav-sample-row" data-index="' + sampleIndex + '">' +
                '<div class="tav-form-row tav-form-row--4col">' +
                    '<div class="tav-form-group"><input type="text" name="sample_work[' + sampleIndex + '][content_title]" placeholder="<?php esc_attr_e('Content title...', 'the-admin-vault'); ?>"></div>' +
                    '<div class="tav-form-group"><select name="sample_work[' + sampleIndex + '][platform]">' + optionsHtml + '</select></div>' +
                    '<div class="tav-form-group"><input type="number" name="sample_work[' + sampleIndex + '][view_count]" placeholder="<?php esc_attr_e('View count...', 'the-admin-vault'); ?>"></div>' +
                    '<div class="tav-form-group"><input type="url" name="sample_work[' + sampleIndex + '][url]" placeholder="<?php esc_attr_e('URL...', 'the-admin-vault'); ?>"></div>' +
                '</div>' +
                '<button type="button" class="tav-repeater-remove" onclick="this.closest(\'.tav-repeater-row\').remove();">&times;</button>' +
            '</div>';
            $('#sample-work-container').append(html);
            sampleIndex++;
        });
        
        // Profile Image Upload
        $('#profile-image-zone').on('click', function(e) {
            if ($(e.target).hasClass('tav-upload-remove')) return;
            
            var frame = wp.media({
                title: '<?php esc_html_e('Select Profile Image', 'the-admin-vault'); ?>',
                button: { text: '<?php esc_html_e('Use this image', 'the-admin-vault'); ?>' },
                multiple: false
            });
            
            frame.on('select', function() {
                var attachment = frame.state().get('selection').first().toJSON();
                $('#profile_image').val(attachment.id);
                $('#profile-image-preview').html('<img src="' + attachment.sizes.thumbnail.url + '" alt=""><button type="button" class="tav-upload-remove" id="remove-profile-image">&times;</button>').show();
                $('#profile-image-placeholder').hide();
            });
            
            frame.open();
        });
        
        // Remove Profile Image
        $(document).on('click', '#remove-profile-image', function(e) {
            e.stopPropagation();
            $('#profile_image').val('');
            $('#profile-image-preview').hide().html('');
            $('#profile-image-placeholder').show();
        });
    });
    </script>
<?php endif; ?>
        