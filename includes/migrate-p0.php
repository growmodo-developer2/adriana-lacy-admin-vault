<?php
/**
 * One-time P0 migration for test records.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

/**
 * Run P0 data migration.
 *
 * @param bool $dry_run When true, report what would change without writing anything.
 *
 * @return array{dry_run: bool, brief_candidates: int, locations: int, request_locations: int, tags: int, contacts: int, record_statuses: int, handles: int, ambiguous: string[]}
 */
function tav_run_p0_migration(bool $dry_run = false): array
{
    $stats = [
        'dry_run'           => $dry_run,
        'brief_candidates'  => 0,
        'locations'         => 0,
        'request_locations' => 0,
        'tags'              => 0,
        'contacts'          => 0,
        'record_statuses'   => 0,
        'handles'           => 0,
        'ambiguous'         => [],
    ];

    $requests = get_posts([
        'post_type'      => 'request',
        'post_status'    => 'any',
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ]);

    foreach ($requests as $request_id) {
        if (function_exists('get_field')) {
            $brief   = get_field('project_brief', $request_id);
            $country = is_array($brief) ? (string) ($brief['country'] ?? '') : '';
            $city    = is_array($brief) ? (string) ($brief['city'] ?? '') : '';

            if ($country === '' && $city === '') {
                $legacy = is_array($brief) ? (string) ($brief['location'] ?? '') : '';
                if ($legacy === '') {
                    $legacy = (string) get_post_meta($request_id, 'location', true);
                }

                if ($legacy !== '') {
                    $parsed = tav_parse_legacy_location($legacy);
                    if ($parsed['ambiguous']) {
                        $stats['ambiguous'][] = "Request #{$request_id}: {$legacy}";
                    }

                    if (!$dry_run && is_array($brief)) {
                        if ($parsed['country']) {
                            $brief['country'] = $parsed['country'];
                        }
                        if ($parsed['city']) {
                            $brief['city'] = $parsed['city'];
                        }
                        update_field('project_brief', $brief, $request_id);
                    }

                    $stats['request_locations']++;
                }
            }
        }

        $storyteller_ids = get_post_meta($request_id, 'storytellers', true);
        if (!is_array($storyteller_ids) || empty($storyteller_ids)) {
            continue;
        }

        $seen = [];

        foreach ($storyteller_ids as $creator_id) {
            $creator_id = is_object($creator_id) ? (int) $creator_id->ID : (int) $creator_id;
            if ($creator_id <= 0 || isset($seen[$creator_id])) {
                continue;
            }
            $seen[$creator_id] = true;

            if (tav_find_brief_candidate($request_id, $creator_id)) {
                continue;
            }

            if ($dry_run) {
                $stats['brief_candidates']++;
                continue;
            }

            $result = tav_find_or_create_brief_candidate($request_id, $creator_id, tav_get_new_brief_candidate_defaults());
            if (!is_wp_error($result)) {
                $stats['brief_candidates']++;
            }
        }

        if (!$dry_run && function_exists('tav_promote_brief_candidates_for_client_review')) {
            $status = (string) get_post_meta($request_id, 'status', true);
            if (in_array($status, ['ready_review', 'assigned', 'completed'], true)) {
                $active_ids = [];
                foreach ($storyteller_ids as $creator_id) {
                    $creator_id = is_object($creator_id) ? (int) $creator_id->ID : (int) $creator_id;
                    if ($creator_id > 0) {
                        $active_ids[] = $creator_id;
                    }
                }
                if (!empty($active_ids)) {
                    tav_promote_brief_candidates_for_client_review($request_id, $active_ids);
                }
            }
        }
    }

    $storytellers = get_posts([
        'post_type'      => 'storyteller',
        'post_status'    => 'any',
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ]);

    foreach ($storytellers as $storyteller_id) {
        if (function_exists('get_field')) {
            $country = get_field('country', $storyteller_id);
            $city    = get_field('city', $storyteller_id);
            if (empty($country) && empty($city)) {
                $legacy = get_field('location', $storyteller_id);
                if ($legacy) {
                    $parsed = tav_parse_legacy_location((string) $legacy);
                    if ($parsed['country'] && !$dry_run) {
                        update_field('country', $parsed['country'], $storyteller_id);
                    }
                    if ($parsed['city'] && !$dry_run) {
                        update_field('city', $parsed['city'], $storyteller_id);
                    }
                    if ($parsed['ambiguous']) {
                        $stats['ambiguous'][] = "Storyteller #{$storyteller_id}: {$legacy}";
                    }
                    $stats['locations']++;
                }
            }

            $org_tags = get_field('organization_tags', $storyteller_id);
            if ($org_tags && taxonomy_exists('vs_internal_tag')) {
                $tags = array_filter(array_map('trim', explode(',', (string) $org_tags)));
                if (!empty($tags)) {
                    if (!$dry_run) {
                        wp_set_object_terms($storyteller_id, $tags, 'vs_internal_tag');
                    }
                    $stats['tags']++;
                }
            }

            $contact = get_field('private_contact', $storyteller_id);
            if ($contact && !get_field('contact_email', $storyteller_id)) {
                if (!$dry_run) {
                    update_field('contact_email', $contact, $storyteller_id);
                }
                $stats['contacts']++;
            }

            if (!get_field('record_status', $storyteller_id)) {
                if (!$dry_run) {
                    update_field('record_status', 'candidate', $storyteller_id);
                }
                $stats['record_statuses']++;
            }

            $rows = get_field('platforms_repeater', $storyteller_id);
            if (is_array($rows)) {
                $updated = false;
                foreach ($rows as &$row) {
                    $handle = (string) ($row['handle'] ?? '');
                    if ($handle !== '' && empty($row['normalized_handle'])) {
                        $row['normalized_handle'] = tav_normalize_platform_handle($handle);
                        $updated = true;
                        $stats['handles']++;
                    }
                    if (empty($row['denominator_type'])) {
                        $row['denominator_type'] = 'follower';
                        $updated = true;
                    }
                }
                unset($row);
                if ($updated && !$dry_run) {
                    update_field('platforms_repeater', $rows, $storyteller_id);
                }
            }
        }
    }

    if (!$dry_run) {
        update_option('tav_p0_migration_done', current_time('mysql'));
    }

    return $stats;
}

add_action('admin_menu', 'tav_register_p0_migration_tools_page');

function tav_register_p0_migration_tools_page(): void
{
    add_management_page(
        __('VS P0 Migration', 'the-admin-vault'),
        __('VS P0 Migration', 'the-admin-vault'),
        'manage_options',
        'tav-p0-migration',
        'tav_render_p0_migration_tools_page'
    );
}

function tav_render_p0_migration_tools_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $last_run = get_option('tav_p0_migration_done');
    $stats    = null;
    $blocked  = false;

    if (isset($_POST['tav_p0_dry_run']) && check_admin_referer('tav_p0_migration')) {
        $stats = tav_run_p0_migration(true);
    } elseif (isset($_POST['tav_run_p0_migration']) && check_admin_referer('tav_p0_migration')) {
        // Guard against an accidental second pass over already-migrated data.
        if ($last_run && empty($_POST['tav_p0_confirm_rerun'])) {
            $blocked = true;
        } else {
            $stats    = tav_run_p0_migration(false);
            $last_run = get_option('tav_p0_migration_done');
        }
    }
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Verified Storytellers — P0 Migration', 'the-admin-vault'); ?></h1>
        <p><?php esc_html_e('Migrates test records: storytellers meta → BriefCandidate, location → country/city, request brief locations → country/city, organization tags → internal tags, normalized handles.', 'the-admin-vault'); ?></p>
        <p><?php esc_html_e('Run the dry run first — it reports exactly what would change without writing anything.', 'the-admin-vault'); ?></p>
        <?php if ($last_run): ?>
            <p><strong><?php esc_html_e('Last run:', 'the-admin-vault'); ?></strong> <?php echo esc_html($last_run); ?></p>
        <?php endif; ?>
        <?php if ($blocked): ?>
            <div class="notice notice-warning"><p>
                <?php esc_html_e('This migration has already been run. Tick the confirmation box below to run it again.', 'the-admin-vault'); ?>
            </p></div>
        <?php endif; ?>
        <form method="post">
            <?php wp_nonce_field('tav_p0_migration'); ?>
            <?php if ($last_run): ?>
                <p><label>
                    <input type="checkbox" name="tav_p0_confirm_rerun" value="1">
                    <?php esc_html_e('Yes, run the migration again', 'the-admin-vault'); ?>
                </label></p>
            <?php endif; ?>
            <p>
                <input type="submit" name="tav_p0_dry_run" class="button" value="<?php esc_attr_e('Preview changes (dry run)', 'the-admin-vault'); ?>">
                <input type="submit" name="tav_run_p0_migration" class="button button-primary" value="<?php esc_attr_e('Run P0 Migration', 'the-admin-vault'); ?>">
            </p>
        </form>
        <?php if (is_array($stats)): ?>
            <h2>
                <?php echo $stats['dry_run']
                    ? esc_html__('Dry run — nothing was saved', 'the-admin-vault')
                    : esc_html__('Results', 'the-admin-vault'); ?>
            </h2>
            <ul>
                <li><?php echo esc_html(sprintf(
                    $stats['dry_run']
                        ? __('Brief candidates to create: %d', 'the-admin-vault')
                        : __('Brief candidates created: %d', 'the-admin-vault'),
                    $stats['brief_candidates']
                )); ?></li>
                <li><?php echo esc_html(sprintf(__('Locations parsed: %d', 'the-admin-vault'), $stats['locations'])); ?></li>
                <li><?php echo esc_html(sprintf(__('Request locations parsed: %d', 'the-admin-vault'), $stats['request_locations'])); ?></li>
                <li><?php echo esc_html(sprintf(__('Internal tag sets: %d', 'the-admin-vault'), $stats['tags'])); ?></li>
                <li><?php echo esc_html(sprintf(__('Contact emails backfilled: %d', 'the-admin-vault'), $stats['contacts'])); ?></li>
                <li><?php echo esc_html(sprintf(__('Record statuses defaulted: %d', 'the-admin-vault'), $stats['record_statuses'])); ?></li>
                <li><?php echo esc_html(sprintf(__('Handles normalized: %d', 'the-admin-vault'), $stats['handles'])); ?></li>
            </ul>
            <?php if (!empty($stats['ambiguous'])): ?>
                <h3><?php esc_html_e('Ambiguous locations (manual review)', 'the-admin-vault'); ?></h3>
                <ul>
                    <?php foreach ($stats['ambiguous'] as $line): ?>
                        <li><?php echo esc_html($line); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php
}

if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command('tav migrate-p0', static function ($args, $assoc_args) {
        $dry_run = !empty($assoc_args['dry-run']);

        if (!$dry_run && get_option('tav_p0_migration_done') && empty($assoc_args['force'])) {
            WP_CLI::error('P0 migration has already been run. Pass --force to run it again, or --dry-run to preview.');
        }

        $stats = tav_run_p0_migration($dry_run);

        WP_CLI::success($dry_run ? 'P0 migration dry run complete — nothing was saved.' : 'P0 migration complete.');
        WP_CLI::log(json_encode($stats, JSON_PRETTY_PRINT));
    });
}
