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
            <h1 class="tav-page-title"><?php esc_html_e('Creator roster', 'the-admin-vault'); ?></h1>
            <p class="tav-page-subtitle"><?php esc_html_e('Creator records, clearance history, and roster coverage.', 'the-admin-vault'); ?></p>
        </div>
        <a href="<?php echo esc_url(tav_get_dashboard_view_url('add-teller')); ?>" class="tav-btn tav-btn-primary">
            <span class="dashicons dashicons-plus"></span>
            <?php esc_html_e('Add creator', 'the-admin-vault'); ?>
        </a>
        <?php if (tav_user_can('vs_export_roster') && function_exists('tav_get_roster_export_url')) : ?>
            <a href="<?php echo esc_url(tav_get_roster_export_url()); ?>" class="tav-btn tav-btn-secondary"><?php esc_html_e('Export CSV', 'the-admin-vault'); ?></a>
        <?php endif; ?>
    </div>
    <?php if (!empty($_GET['saved'])) : ?>
        <div class="tav-form-notice tav-form-notice--success">
            <?php esc_html_e('Creator saved.', 'the-admin-vault'); ?>
        </div>
    <?php endif; ?>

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
                    <th><?php esc_html_e('Name', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Region', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Niche', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Platform', 'the-admin-vault'); ?></th>
                    <th><?php esc_html_e('Followers', 'the-admin-vault'); ?></th>
                    <?php if ($can_view_full_roster) : ?>
                        <th><?php esc_html_e('Engagement', 'the-admin-vault'); ?></th>
                        <th><?php esc_html_e('Status', 'the-admin-vault'); ?></th>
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
                        <td colspan="<?php echo esc_attr((string) $roster_col_count); ?>" class="tav-empty"><?php esc_html_e('No creators found.', 'the-admin-vault'); ?></td>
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
    $title = $is_edit_teller ? __('Edit creator', 'the-admin-vault') : __('Add creator', 'the-admin-vault');
    $can_view_full_roster = tav_user_can('vs_view_roster_full');
    $can_promote_cleared  = tav_user_can('tav_promote_cleared');
    $record_status_choices = $can_promote_cleared
        ? ['candidate', 'screened', 'cleared_somewhere', 'flagged', 'rejected', 'archived']
        : ['candidate', 'screened'];
    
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
    $takes_sponsored_work = false;
    $rate_range_low = '';
    $rate_range_high = '';
    $rate_as_of = '';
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
        $takes_sponsored_work = (bool) get_field('takes_sponsored_work', $post_id);
        $rate_range_low = get_field('rate_range_low', $post_id);
        $rate_range_low = ($rate_range_low === null || $rate_range_low === false) ? '' : (string) $rate_range_low;
        $rate_range_high = get_field('rate_range_high', $post_id);
        $rate_range_high = ($rate_range_high === null || $rate_range_high === false) ? '' : (string) $rate_range_high;
        $rate_as_of = (string) (get_field('rate_as_of', $post_id) ?: '');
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

    $sticky = function_exists('tav_consume_storyteller_form_error') ? tav_consume_storyteller_form_error() : null;
    $form_error = '';
    if (is_array($sticky)) {
        $form_error = (string) ($sticky['message'] ?? '');
        $payload    = is_array($sticky['payload'] ?? null) ? $sticky['payload'] : [];
        if ($payload) {
            $first_name           = (string) ($payload['first_name'] ?? $first_name);
            $last_name            = (string) ($payload['last_name'] ?? $last_name);
            $bio                  = (string) ($payload['bio'] ?? $bio);
            $country              = (string) ($payload['country'] ?? $country);
            $city                 = (string) ($payload['city'] ?? $city);
            $languages            = (array) ($payload['languages'] ?? $languages);
            $record_status        = (string) ($payload['record_status'] ?? $record_status);
            $contact_email        = (string) ($payload['contact_email'] ?? $contact_email);
            $takes_sponsored_work = !empty($payload['takes_sponsored_work']);
            $rate_range_low       = (string) ($payload['rate_range_low'] ?? $rate_range_low);
            $rate_range_high      = (string) ($payload['rate_range_high'] ?? $rate_range_high);
            $rate_as_of           = (string) ($payload['rate_as_of'] ?? $rate_as_of);
            $engaged_with         = (array) ($payload['engaged_with'] ?? $engaged_with);
            $date_added           = (string) ($payload['date_added'] ?? $date_added);
            $profile_image_id     = (int) ($payload['profile_image'] ?? $profile_image_id);
            $selected_niches      = (array) ($payload['niche'] ?? $selected_niches);
            $internal_tag_ids     = (array) ($payload['internal_tags'] ?? $internal_tag_ids);
            $platforms            = (array) ($payload['platforms'] ?? $platforms);
            $sample_works         = (array) ($payload['sample_work'] ?? $sample_works);
        }
    } elseif (!empty($_GET['tav_form_error'])) {
        $form_error = sanitize_text_field(wp_unslash($_GET['tav_form_error']));
    }

    if (empty($platforms)) {
        $platforms = [tav_get_empty_platform_row()];
    }
    if (empty($sample_works)) {
        $sample_works = [tav_get_empty_sample_row()];
    }
    if ($date_added === '' && !$is_edit_teller) {
        $date_added = current_time('Y-m-d');
    }

    $engagement_warnings = ($is_edit_teller && $post_id !== 'new_post')
        ? tav_get_platform_row_warnings(is_array($platforms) ? $platforms : [])
        : [];

    $all_niches = get_terms([
        'taxonomy'   => 'vs_niche',
        'hide_empty' => false,
    ]);
    $all_internal_tags = get_terms([
        'taxonomy'   => 'vs_internal_tag',
        'hide_empty' => false,
    ]);

    $form_action = $is_edit_teller
        ? tav_get_dashboard_view_url('edit-teller', ['post_id' => $post_id])
        : tav_get_dashboard_view_url('add-teller');
    $niche_choices = [];
    if (!is_wp_error($all_niches)) {
        foreach ($all_niches as $niche_term) {
            $niche_choices[(string) $niche_term->term_id] = $niche_term->name;
        }
    }
    $internal_choices = [];
    if (!is_wp_error($all_internal_tags)) {
        foreach ($all_internal_tags as $tag_term) {
            $internal_choices[(string) $tag_term->term_id] = $tag_term->name;
        }
    }
    $client_choices = [];
    if ($can_view_full_roster) {
        foreach (get_users(['role' => 'um_client', 'orderby' => 'display_name', 'order' => 'ASC']) as $client_user) {
            $client_choices[(string) $client_user->ID] = $client_user->display_name . ' (' . $client_user->user_email . ')';
        }
    }
    ?>

    <a href="<?php echo esc_url(tav_get_dashboard_view_url('storytellers')); ?>" class="tav-back-link">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M10 12L6 8L10 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <?php esc_html_e('Back to roster', 'the-admin-vault'); ?>
    </a>

    <div class="tav-st-form-header">
        <h1 class="tav-form-title"><?php echo esc_html($title); ?></h1>
        <p class="tav-page-subtitle"><?php esc_html_e('Name, country, language, and at least one platform handle are required so this record can match briefs.', 'the-admin-vault'); ?></p>
    </div>

    <div id="tav-dedup-banner" class="tav-form-notice tav-form-notice--warning" hidden></div>
    <div id="tav-form-client-errors" class="tav-form-notice tav-form-notice--error" hidden></div>

    <?php if (!empty($_GET['saved'])): ?>
        <div class="tav-form-notice tav-form-notice--success">
            <?php esc_html_e('Creator saved.', 'the-admin-vault'); ?>
        </div>
    <?php endif; ?>

    <?php if ($form_error !== ''): ?>
        <div class="tav-form-notice tav-form-notice--error" role="alert">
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

    <div class="tav-storyteller-form-panel tav-st-form">
        <form id="tav-storyteller-form" class="tav-st-form-el" method="post" action="<?php echo esc_url($form_action); ?>" enctype="multipart/form-data" novalidate>
            <?php wp_nonce_field('tav_save_storyteller', 'tav_storyteller_nonce'); ?>
            <input type="hidden" name="tav_action" value="save_storyteller">
            <input type="hidden" name="view" value="<?php echo esc_attr($is_edit_teller ? 'edit-teller' : 'add-teller'); ?>">
            <input type="hidden" name="post_id" value="<?php echo esc_attr($is_edit_teller ? (string) $post_id : ''); ?>">

            <section class="tav-st-section">
                <header class="tav-cb-panel-head">
                    <h2 class="tav-cb-panel-title"><?php esc_html_e('Identity', 'the-admin-vault'); ?></h2>
                    <p class="tav-cb-panel-desc"><?php esc_html_e('Who this person is on the roster.', 'the-admin-vault'); ?></p>
                </header>
                <div class="tav-form-row tav-form-row--2col">
                    <div class="tav-form-group">
                        <label for="first_name"><?php esc_html_e('First name', 'the-admin-vault'); ?> <span class="tav-cb-req">*</span></label>
                        <input type="text" id="first_name" name="first_name" value="<?php echo esc_attr($first_name); ?>" required autocomplete="given-name">
                    </div>
                    <div class="tav-form-group">
                        <label for="last_name"><?php esc_html_e('Last name', 'the-admin-vault'); ?></label>
                        <input type="text" id="last_name" name="last_name" value="<?php echo esc_attr($last_name); ?>" autocomplete="family-name">
                    </div>
                </div>
                <div class="tav-form-group">
                    <label><?php esc_html_e('Profile image', 'the-admin-vault'); ?> <span class="tav-cb-optional"><?php esc_html_e('(optional)', 'the-admin-vault'); ?></span></label>
                    <div class="tav-upload-zone" id="profile-image-zone">
                        <input type="hidden" name="profile_image" id="profile_image" value="<?php echo esc_attr((string) $profile_image_id); ?>">
                        <div class="tav-upload-preview" id="profile-image-preview" style="<?php echo $profile_image_id ? '' : 'display:none;'; ?>">
                            <?php if ($profile_image_id): ?>
                                <?php echo wp_get_attachment_image((int) $profile_image_id, 'thumbnail'); ?>
                            <?php endif; ?>
                            <button type="button" class="tav-upload-remove" id="remove-profile-image">&times;</button>
                        </div>
                        <div class="tav-upload-placeholder" id="profile-image-placeholder" style="<?php echo $profile_image_id ? 'display:none;' : ''; ?>">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M21 15V19C21 19.5304 20.7893 20.0391 20.4142 20.4142C20.0391 20.7893 19.5304 21 19 21H5C4.46957 21 3.96086 20.7893 3.58579 20.4142C3.21071 20.0391 3 19.5304 3 19V15" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M17 8L12 3L7 8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M12 3V15" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span class="tav-upload-text"><?php esc_html_e('Click to upload a photo', 'the-admin-vault'); ?></span>
                            <span class="tav-upload-hint"><?php esc_html_e('PNG or JPG. Optional — you can add this later.', 'the-admin-vault'); ?></span>
                        </div>
                    </div>
                </div>
                <div class="tav-form-group">
                    <label for="bio"><?php esc_html_e('Bio', 'the-admin-vault'); ?> <span class="tav-cb-optional"><?php esc_html_e('(optional)', 'the-admin-vault'); ?></span></label>
                    <textarea id="bio" name="bio" rows="3" placeholder="<?php esc_attr_e('Short creator bio for the clearance record…', 'the-admin-vault'); ?>"><?php echo esc_textarea($bio); ?></textarea>
                </div>
            </section>

            <section class="tav-st-section">
                <header class="tav-cb-panel-head">
                    <h2 class="tav-cb-panel-title"><?php esc_html_e('Location and language', 'the-admin-vault'); ?></h2>
                    <p class="tav-cb-panel-desc"><?php esc_html_e('Used to auto-match this creator onto briefs.', 'the-admin-vault'); ?></p>
                </header>
                <div class="tav-form-row tav-form-row--3col">
                    <div class="tav-form-group">
                        <label for="country"><?php esc_html_e('Country', 'the-admin-vault'); ?> <span class="tav-cb-req">*</span></label>
                        <select id="country" name="country" required>
                            <option value=""><?php esc_html_e('Select country…', 'the-admin-vault'); ?></option>
                            <?php foreach (tav_get_country_choices() as $code => $label): ?>
                                <option value="<?php echo esc_attr($code); ?>" <?php selected($country, $code); ?>><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="tav-form-group">
                        <label for="city"><?php esc_html_e('City', 'the-admin-vault'); ?> <span class="tav-cb-optional"><?php esc_html_e('(optional)', 'the-admin-vault'); ?></span></label>
                        <input type="text" id="city" name="city" value="<?php echo esc_attr($city); ?>">
                    </div>
                    <div class="tav-form-group">
                        <label for="record_status"><?php esc_html_e('Record status', 'the-admin-vault'); ?></label>
                        <?php if (in_array($record_status, $record_status_choices, true)) : ?>
                        <select id="record_status" name="record_status">
                            <?php foreach ($record_status_choices as $status_opt): ?>
                                <option value="<?php echo esc_attr($status_opt); ?>" <?php selected($record_status, $status_opt); ?>><?php echo esc_html(ucwords(str_replace('_', ' ', $status_opt))); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php else : ?>
                        <input type="text" value="<?php echo esc_attr(ucwords(str_replace('_', ' ', $record_status))); ?>" readonly>
                        <input type="hidden" name="record_status" value="<?php echo esc_attr($record_status); ?>">
                        <?php endif; ?>
                    </div>
                </div>
                <div class="tav-form-group">
                    <span class="tav-cb-field-label"><?php esc_html_e('Languages', 'the-admin-vault'); ?> <span class="tav-cb-req">*</span></span>
                    <?php tav_render_choice_chips('languages[]', tav_get_language_choices(), $languages); ?>
                </div>
                <?php if ($location && !$country): ?>
                <div class="tav-form-group">
                    <label><?php esc_html_e('Legacy location', 'the-admin-vault'); ?></label>
                    <input type="text" name="location" value="<?php echo esc_attr($location); ?>" readonly>
                </div>
                <?php endif; ?>
            </section>

            <section class="tav-st-section">
                <header class="tav-cb-panel-head">
                    <h2 class="tav-cb-panel-title"><?php esc_html_e('Contact and rates', 'the-admin-vault'); ?></h2>
                    <p class="tav-cb-panel-desc"><?php esc_html_e('How to reach them, and what they typically charge.', 'the-admin-vault'); ?></p>
                </header>
                <div class="tav-form-row tav-form-row--2col">
                    <div class="tav-form-group">
                        <label for="contact_email"><?php esc_html_e('Contact email', 'the-admin-vault'); ?> <span class="tav-cb-optional"><?php esc_html_e('(optional)', 'the-admin-vault'); ?></span></label>
                        <input type="email" id="contact_email" name="contact_email" value="<?php echo esc_attr($contact_email); ?>" autocomplete="email">
                    </div>
                    <div class="tav-form-group">
                        <span class="tav-cb-field-label"><?php esc_html_e('Commercial', 'the-admin-vault'); ?></span>
                        <label class="tav-st-toggle">
                            <input type="checkbox" id="takes_sponsored_work" name="takes_sponsored_work" value="1" <?php checked($takes_sponsored_work); ?>>
                            <span><?php esc_html_e('Takes sponsored work', 'the-admin-vault'); ?></span>
                        </label>
                    </div>
                </div>
                <div class="tav-form-row tav-form-row--3col">
                    <div class="tav-form-group">
                        <label for="rate_range_low"><?php esc_html_e('Rate low (USD)', 'the-admin-vault'); ?></label>
                        <input type="number" min="0" step="1" id="rate_range_low" name="rate_range_low" value="<?php echo esc_attr($rate_range_low); ?>">
                    </div>
                    <div class="tav-form-group">
                        <label for="rate_range_high"><?php esc_html_e('Rate high (USD)', 'the-admin-vault'); ?></label>
                        <input type="number" min="0" step="1" id="rate_range_high" name="rate_range_high" value="<?php echo esc_attr($rate_range_high); ?>">
                    </div>
                    <div class="tav-form-group">
                        <label for="rate_as_of"><?php esc_html_e('Rate as of', 'the-admin-vault'); ?></label>
                        <input type="date" id="rate_as_of" name="rate_as_of" value="<?php echo esc_attr($rate_as_of); ?>">
                    </div>
                </div>
            </section>

            <section class="tav-st-section">
                <header class="tav-cb-panel-head">
                    <h2 class="tav-cb-panel-title"><?php esc_html_e('Platforms', 'the-admin-vault'); ?></h2>
                    <p class="tav-cb-panel-desc"><?php esc_html_e('At least one network + handle. Engagement above 15% is flagged; above 40% is rejected. Figures date defaults to today.', 'the-admin-vault'); ?></p>
                </header>
                <div id="platforms-container">
                    <?php foreach ($platforms as $index => $platform): ?>
                        <?php tav_render_storyteller_platform_row((int) $index, is_array($platform) ? $platform : tav_get_empty_platform_row(), (int) $index > 0); ?>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="tav-add-row-btn" id="add-platform">
                    <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M6 1V11M1 6H11" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                    <?php esc_html_e('Add another platform', 'the-admin-vault'); ?>
                </button>
                <template id="tav-platform-row-template">
                    <?php tav_render_storyteller_platform_row(9999, tav_get_empty_platform_row(), true); ?>
                </template>
                <div class="tav-form-row tav-form-row--2col tav-st-averages">
                    <div class="tav-form-group">
                        <label for="engagement_rate"><?php esc_html_e('Avg engagement (follower-based)', 'the-admin-vault'); ?></label>
                        <input type="text" id="engagement_rate" value="<?php echo esc_attr($engagement_rate > 0 ? $engagement_rate . '%' : '—'); ?>" readonly class="tav-input-readonly">
                    </div>
                    <div class="tav-form-group">
                        <label for="engagement_rate_view"><?php esc_html_e('Avg engagement (view-based)', 'the-admin-vault'); ?></label>
                        <input type="text" id="engagement_rate_view" value="<?php echo esc_attr($engagement_rate_view > 0 ? $engagement_rate_view . '%' : '—'); ?>" readonly class="tav-input-readonly">
                    </div>
                </div>
            </section>

            <section class="tav-st-section">
                <header class="tav-cb-panel-head">
                    <h2 class="tav-cb-panel-title"><?php esc_html_e('Niches', 'the-admin-vault'); ?></h2>
                    <p class="tav-cb-panel-desc"><?php esc_html_e('Select every subject area this creator covers.', 'the-admin-vault'); ?></p>
                </header>
                <div class="tav-form-group">
                    <?php if ($niche_choices === []) : ?>
                        <p class="tav-text-muted"><?php esc_html_e('No niches configured yet.', 'the-admin-vault'); ?></p>
                    <?php else : ?>
                        <?php tav_render_choice_chips('niche[]', $niche_choices, array_map('strval', $selected_niches)); ?>
                    <?php endif; ?>
                </div>
            </section>

            <section class="tav-st-section">
                <header class="tav-cb-panel-head">
                    <h2 class="tav-cb-panel-title"><?php esc_html_e('Sample work', 'the-admin-vault'); ?> <span class="tav-cb-optional"><?php esc_html_e('(optional)', 'the-admin-vault'); ?></span></h2>
                    <p class="tav-cb-panel-desc"><?php esc_html_e('Links the client can review at ranking. Leave blank if you do not have them yet.', 'the-admin-vault'); ?></p>
                </header>
                <div id="sample-work-container">
                    <?php foreach ($sample_works as $index => $sample): ?>
                        <?php tav_render_storyteller_sample_row((int) $index, is_array($sample) ? $sample : tav_get_empty_sample_row(), (int) $index > 0); ?>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="tav-add-row-btn" id="add-sample-work">
                    <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M6 1V11M1 6H11" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                    <?php esc_html_e('Add another work', 'the-admin-vault'); ?>
                </button>
                <template id="tav-sample-row-template">
                    <?php tav_render_storyteller_sample_row(9999, tav_get_empty_sample_row(), true); ?>
                </template>
            </section>

            <section class="tav-st-section">
                <header class="tav-cb-panel-head">
                    <h2 class="tav-cb-panel-title"><?php esc_html_e('Record details', 'the-admin-vault'); ?></h2>
                    <p class="tav-cb-panel-desc"><?php esc_html_e('Internal metadata. Not shown to the client at ranking.', 'the-admin-vault'); ?></p>
                </header>
                <div class="tav-form-group">
                    <label for="date_added"><?php esc_html_e('Date added', 'the-admin-vault'); ?></label>
                    <input type="date" id="date_added" name="date_added" value="<?php echo esc_attr($date_added); ?>">
                </div>
                <?php if ($can_view_full_roster) : ?>
                <div class="tav-form-group">
                    <span class="tav-cb-field-label"><?php esc_html_e('Internal tags', 'the-admin-vault'); ?></span>
                    <?php if ($internal_choices === []) : ?>
                        <p class="tav-text-muted"><?php esc_html_e('No internal tags yet.', 'the-admin-vault'); ?></p>
                    <?php else : ?>
                        <?php tav_render_choice_chips('internal_tags[]', $internal_choices, array_map('strval', $internal_tag_ids)); ?>
                    <?php endif; ?>
                </div>
                <div class="tav-form-group">
                    <span class="tav-cb-field-label"><?php esc_html_e('Engaged with (clients)', 'the-admin-vault'); ?></span>
                    <?php if ($client_choices === []) : ?>
                        <p class="tav-text-muted"><?php esc_html_e('No client accounts yet.', 'the-admin-vault'); ?></p>
                    <?php else : ?>
                        <?php tav_render_choice_chips('engaged_with[]', $client_choices, array_map('strval', is_array($engaged_with) ? $engaged_with : [])); ?>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </section>

            <div class="tav-form-actions tav-st-form-actions">
                <a href="<?php echo esc_url(tav_get_dashboard_view_url('storytellers')); ?>" class="tav-btn-cancel">
                    <?php esc_html_e('Cancel', 'the-admin-vault'); ?>
                </a>
                <button type="submit" class="tav-btn-submit" id="tav-storyteller-submit">
                    <?php echo $is_edit_teller ? esc_html__('Update creator', 'the-admin-vault') : esc_html__('Add creator', 'the-admin-vault'); ?>
                </button>
            </div>
        </form>
    </div>
<?php endif; ?>
