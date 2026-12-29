<?php
/**
 * Live data queries for §8 operator panels (exceptions, roster health, researchers, money).
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

/**
 * Collapse whitespace and truncate for table cells.
 */
function tav_ops_truncate(string $text, int $max = 72): string
{
    $text = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags($text)) ?? '');
    if ($text === '') {
        return '—';
    }

    $len = function_exists('mb_strlen') ? mb_strlen($text) : strlen($text);
    if ($len <= $max) {
        return $text;
    }

    $cut = function_exists('mb_substr') ? mb_substr($text, 0, max(1, $max - 1)) : substr($text, 0, max(1, $max - 1));

    return rtrim($cut) . '…';
}

/**
 * Format a stored date string for ops tables.
 */
function tav_ops_format_date(string $raw): string
{
    $raw = trim($raw);
    if ($raw === '') {
        return '—';
    }

    $ts = strtotime($raw);
    if (!$ts) {
        return $raw;
    }

    return date_i18n(get_option('date_format') ?: 'M j, Y', $ts);
}

/**
 * Status pill class matching Requests view conventions.
 */
function tav_ops_status_badge_class(string $status): string
{
    $map = [
        'pending_payment'         => 'tav-status-pending-payment',
        'awaiting_payment'        => 'tav-status-pending-payment',
        'draft'                   => 'tav-status-archived',
        'paid'                    => 'tav-status-paid',
        'invoiced_approved'       => 'tav-status-paid',
        'assigned'                => 'tav-status-assigned',
        'screening'               => 'tav-status-vetting',
        'awaiting_client_ranking' => 'tav-status-ready-review',
        'clearance'               => 'tav-status-pending',
        'internal_qa'             => 'tav-status-pending',
        'outreach'                => 'tav-status-matching',
        'completed'               => 'tav-status-completed',
        'closed'                  => 'tav-status-completed',
        'cancelled'               => 'tav-status-cancelled',
        'archived'                => 'tav-status-archived',
    ];

    return $map[$status] ?? 'tav-status-pending';
}

/**
 * Brief title for ops tables.
 */
function tav_ops_brief_label(int $request_id): string
{
    if (function_exists('ccc_get_request_display_name')) {
        $name = ccc_get_request_display_name($request_id);
        if ($name !== '') {
            return $name;
        }
    }

    $title = get_the_title($request_id);

    return $title !== '' ? $title : sprintf(__('Brief #%d', 'the-admin-vault'), $request_id);
}

/**
 * Client display name for a brief (org first; never a raw email).
 */
function tav_ops_brief_client_name(int $request_id): string
{
    $client_id = (int) get_post_field('post_author', $request_id);
    if ($client_id <= 0) {
        return '—';
    }

    $org = trim((string) get_user_meta($client_id, 'organization_name', true));
    if ($org !== '') {
        return $org;
    }

    $user  = get_userdata($client_id);
    $name  = $user ? trim((string) $user->display_name) : '';
    $email = $user ? trim((string) $user->user_email) : '';
    $full  = $user ? trim(trim((string) $user->first_name) . ' ' . trim((string) $user->last_name)) : '';

    if ($name !== '' && !str_contains($name, '@')) {
        return $name;
    }
    if ($full !== '') {
        return $full;
    }
    if ($email !== '') {
        $local = strstr($email, '@', true);

        return is_string($local) && $local !== '' ? $local : sprintf(__('Client #%d', 'the-admin-vault'), $client_id);
    }

    return sprintf(__('Client #%d', 'the-admin-vault'), $client_id);
}

/**
 * Workspace deep-link for a brief.
 */
function tav_ops_brief_workspace_url(int $request_id): string
{
    return tav_get_dashboard_view_url('brief-workspace', ['request_id' => $request_id]);
}

/**
 * Exceptions panel sections with live rows.
 *
 * @return array<string, array{title: string, desc: string, rows: array<int, array<string, string>>, empty_note?: string}>
 */
function tav_get_exceptions_panel_sections(): array
{
    $sections = [
        'overdue_stages' => [
            'title' => __('Past stage deadline', 'the-admin-vault'),
            'desc'  => __('Briefs past internal SLA for current stage.', 'the-admin-vault'),
            'rows'  => [],
        ],
        'stale_client' => [
            'title' => __('Awaiting client response', 'the-admin-vault'),
            'desc'  => __('Client ranking window exceeded threshold.', 'the-admin-vault'),
            'rows'  => [],
        ],
        'payments' => [
            'title' => __('Outstanding payments', 'the-admin-vault'),
            'desc'  => __('Awaiting payment beyond terms with ageing.', 'the-admin-vault'),
            'rows'  => [],
        ],
        'expiring_clearances' => [
            'title' => __('Clearances expiring (30 days)', 'the-admin-vault'),
            'desc'  => __('Valid-until date within next 30 days.', 'the-admin-vault'),
            'rows'  => [],
        ],
        'stuck_outreach' => [
            'title' => __('Stuck outreach', 'the-admin-vault'),
            'desc'  => __('No creator response past follow-up window.', 'the-admin-vault'),
            'rows'  => [],
        ],
        'qa_returns' => [
            'title' => __('Repeat QA returns', 'the-admin-vault'),
            'desc'  => __('Same brief returned more than once.', 'the-admin-vault'),
            'rows'  => [],
        ],
    ];

    $briefs = function_exists('ccc_get_pipeline_brief_posts') ? ccc_get_pipeline_brief_posts(500) : [];

    foreach ($briefs as $post) {
        $id = $post->ID;
        if (function_exists('ccc_brief_is_stage_overdue') && ccc_brief_is_stage_overdue($id)) {
            $status = function_exists('ccc_get_request_status') ? ccc_get_request_status($id) : '';
            $due    = function_exists('ccc_get_brief_stage_due_display')
                ? ccc_get_brief_stage_due_display($id)
                : tav_ops_format_date((string) get_post_meta($id, 'stage_due', true));
            $days   = function_exists('ccc_get_brief_days_in_status') ? ccc_get_brief_days_in_status($id) : 0;
            $sections['overdue_stages']['rows'][] = [
                'brief'   => tav_ops_brief_label($id),
                'client'  => tav_ops_brief_client_name($id),
                'status'  => $status,
                'due'     => $due,
                'days'    => sprintf(__('%d days', 'the-admin-vault'), $days),
                '_url'    => tav_ops_brief_workspace_url($id),
                '_action' => __('Workspace', 'the-admin-vault'),
            ];
        }

        $status = function_exists('ccc_get_request_status') ? ccc_get_request_status($id) : '';
        if ($status === 'awaiting_client_ranking') {
            $sla_days = function_exists('ccc_get_brief_sla_business_days_map')
                ? (ccc_get_brief_sla_business_days_map()['awaiting_client_ranking'] ?? 5)
                : 5;
            $days_in  = function_exists('ccc_get_brief_days_in_status') ? ccc_get_brief_days_in_status($id) : 0;
            if ($days_in > $sla_days) {
                $since = (string) get_post_meta($id, 'screened_pool_released_at', true);
                if ($since === '') {
                    $since = (string) get_post_meta($id, 'status_entered_at', true);
                }
                $sections['stale_client']['rows'][] = [
                    'brief'   => tav_ops_brief_label($id),
                    'client'  => tav_ops_brief_client_name($id),
                    'status'  => $status,
                    'since'   => tav_ops_format_date($since),
                    'days'    => sprintf(__('%d days', 'the-admin-vault'), $days_in),
                    '_url'    => tav_ops_brief_workspace_url($id),
                    '_action' => __('Workspace', 'the-admin-vault'),
                ];
            }
        }

        // Stuck outreach rows filled after loop via tav_get_stuck_outreach_rows().

        $returns = (int) get_post_meta($id, 'qa_return_count', true);
        if ($returns > 1) {
            $assignment = function_exists('tav_get_brief_assignment') ? tav_get_brief_assignment($id) : [];
            $rid        = (int) ($assignment['researcher_id'] ?? 0);
            $rname      = $rid > 0 ? (get_userdata($rid)->display_name ?? ('#' . $rid)) : '—';
            $sections['qa_returns']['rows'][] = [
                'brief'      => tav_ops_brief_label($id),
                'researcher' => $rname,
                'returns'    => (string) $returns,
                'last'       => tav_ops_format_date((string) get_post_meta($id, 'qa_last_return_at', true)),
                '_url'       => tav_ops_brief_workspace_url($id),
                '_action'    => __('Workspace', 'the-admin-vault'),
            ];
        }
    }

    $payment_briefs = get_posts([
        'post_type'      => 'request',
        'post_status'    => 'publish',
        'posts_per_page' => 100,
        'meta_query'     => [[
            'key'     => 'status',
            'value'   => ['pending_payment', 'awaiting_payment'],
            'compare' => 'IN',
        ]],
    ]);

    foreach ($payment_briefs as $post) {
        $id     = $post->ID;
        $amount = function_exists('ccc_get_brief_amount_display') ? ccc_get_brief_amount_display($id) : '—';
        $age    = max(0, (int) floor((time() - strtotime($post->post_date_gmt ?: $post->post_date)) / DAY_IN_SECONDS));
        $sections['payments']['rows'][] = [
            'brief'   => tav_ops_brief_label($id),
            'client'  => tav_ops_brief_client_name($id),
            'amount'  => $amount,
            'age'     => sprintf(__('%d days', 'the-admin-vault'), $age),
            'terms'   => __('On checkout', 'the-admin-vault'),
            '_url'    => tav_ops_brief_workspace_url($id),
            '_action' => __('Workspace', 'the-admin-vault'),
        ];
    }

    $candidates = get_posts([
        'post_type'      => 'brief_candidate',
        'post_status'    => 'publish',
        'posts_per_page' => 200,
        'meta_query'     => [[
            'key'     => 'stage',
            'value'   => 'cleared',
            'compare' => '=',
        ]],
    ]);

    $today    = strtotime('today');
    $horizon  = strtotime('+30 days', $today);

    foreach ($candidates as $bc) {
        $block = function_exists('get_field') ? get_field('clearance_block', $bc->ID) : [];
        $until = is_array($block) ? trim((string) ($block['valid_until'] ?? '')) : '';
        if ($until === '') {
            continue;
        }
        $ts = strtotime($until);
        if (!$ts || $ts < $today || $ts > $horizon) {
            continue;
        }

        $creator_id = (int) (function_exists('get_field') ? get_field('creator', $bc->ID) : 0);
        $brief_id   = (int) (function_exists('get_field') ? get_field('brief', $bc->ID) : 0);
        $reviewer   = is_array($block) ? (int) ($block['reviewed_by'] ?? 0) : 0;
        $sections['expiring_clearances']['rows'][] = [
            'creator'     => $creator_id > 0 ? get_the_title($creator_id) : '—',
            'brief'       => $brief_id > 0 ? tav_ops_brief_label($brief_id) : '—',
            'valid_until' => tav_ops_format_date($until),
            'reviewer'    => $reviewer > 0 ? (get_userdata($reviewer)->display_name ?? '—') : '—',
            '_url'        => $brief_id > 0 ? tav_ops_brief_workspace_url($brief_id) : '',
            '_action'     => __('Workspace', 'the-admin-vault'),
        ];
    }

    if (function_exists('tav_get_stuck_outreach_rows')) {
        $sections['stuck_outreach']['rows'] = tav_get_stuck_outreach_rows();
        unset($sections['stuck_outreach']['empty_note']);
    }

    return $sections;
}

/**
 * Roster health — record_status totals.
 *
 * @return array<string, int>
 */
function tav_get_roster_record_status_counts(): array
{
    $statuses = ['candidate', 'screened', 'cleared_somewhere', 'flagged', 'rejected', 'archived', 'refresh_required'];
    $counts   = array_fill_keys($statuses, 0);

    $posts = get_posts([
        'post_type'      => 'storyteller',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ]);

    foreach ($posts as $id) {
        $status = function_exists('get_field') ? (string) get_field('record_status', $id) : 'candidate';
        if ($status === '') {
            $status = 'candidate';
        }
        if (!isset($counts[$status])) {
            $counts[$status] = 0;
        }
        ++$counts[$status];
    }

    return $counts;
}

/**
 * Top coverage buckets (country × language × niche).
 *
 * @return array<int, array{region: string, language: string, niche: string, count: int}>
 */
function tav_get_roster_coverage_buckets(int $limit = 25): array
{
    $buckets = [];

    $posts = get_posts([
        'post_type'      => 'storyteller',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
    ]);

    foreach ($posts as $post) {
        $id      = $post->ID;
        $country = function_exists('get_field') ? (string) get_field('country', $id) : '';
        if ($country === '' && function_exists('get_field')) {
            $loc = get_field('location', $id);
            if (is_array($loc)) {
                $country = (string) ($loc['country'] ?? '');
            }
        }
        $lang = function_exists('get_field') ? (string) get_field('primary_language', $id) : '';
        if ($lang === '') {
            $langs = function_exists('get_field') ? get_field('languages', $id) : [];
            $lang  = is_array($langs) && !empty($langs[0]) ? (string) $langs[0] : '';
        }
        $terms  = wp_get_post_terms($id, 'vs_niche', ['fields' => 'names']);
        $niche  = !empty($terms[0]) ? (string) $terms[0] : __('Other', 'the-admin-vault');
        $key    = strtolower($country . '|' . $lang . '|' . $niche);
        if (!isset($buckets[$key])) {
            $buckets[$key] = [
                'region'   => $country !== '' ? $country : __('Unknown', 'the-admin-vault'),
                'language' => $lang !== '' ? $lang : __('Unknown', 'the-admin-vault'),
                'niche'    => $niche,
                'count'    => 0,
            ];
        }
        ++$buckets[$key]['count'];
    }

    $rows = array_values($buckets);
    usort($rows, static fn(array $a, array $b): int => $b['count'] <=> $a['count']);

    return array_slice($rows, 0, $limit);
}

/**
 * Creators with stale platform figures.
 *
 * @return array<int, array{creator: string, platform: string, figures_as_of: string, days_stale: string, creator_id: int}>
 */
function tav_get_roster_stale_figures_rows(int $limit = 50): array
{
    $rows  = [];
    $posts = get_posts([
        'post_type'      => 'storyteller',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ]);

    foreach ($posts as $creator_id) {
        if (!function_exists('tav_get_stale_creator_platform_rows')) {
            break;
        }
        foreach (tav_get_stale_creator_platform_rows($creator_id) as $platform_row) {
            $as_of = trim((string) ($platform_row['figures_as_of'] ?? ''));
            $days  = $as_of !== '' ? max(0, (int) floor((time() - strtotime($as_of)) / DAY_IN_SECONDS)) : '—';
            $rows[] = [
                'creator'       => get_the_title($creator_id),
                'platform'      => (string) ($platform_row['platform'] ?? '—'),
                'figures_as_of' => $as_of !== '' ? $as_of : __('Undated', 'the-admin-vault'),
                'days_stale'    => is_int($days) ? (string) $days : $days,
                'creator_id'    => $creator_id,
            ];
        }
    }

    usort($rows, static fn(array $a, array $b): int => (int) $b['days_stale'] <=> (int) $a['days_stale']);

    return array_slice($rows, 0, $limit);
}

/**
 * Duplicate handle groups awaiting merge (P2 tool — surfaced for visibility).
 *
 * @return array<int, array{handle: string, platform: string, candidates: string, status: string}>
 */
function tav_get_roster_duplicate_handle_rows(): array
{
    $groups = [];
    $posts  = get_posts([
        'post_type'      => 'storyteller',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
    ]);

    foreach ($posts as $post) {
        if (!function_exists('tav_get_creator_platform_rows')) {
            break;
        }
        foreach (tav_get_creator_platform_rows($post->ID) as $row) {
            $handle = strtolower(trim((string) ($row['handle'] ?? '')));
            $plat   = strtolower(trim((string) ($row['platform'] ?? '')));
            if ($handle === '' || $plat === '') {
                continue;
            }
            $key = $plat . ':' . $handle;
            $groups[$key]['handle']   = (string) ($row['handle'] ?? '');
            $groups[$key]['platform'] = (string) ($row['platform'] ?? '');
            $groups[$key]['ids'][]    = $post->ID;
        }
    }

    $rows = [];
    foreach ($groups as $group) {
        $ids = array_unique($group['ids'] ?? []);
        if (count($ids) < 2) {
            continue;
        }
        $rows[] = [
            'handle'     => $group['handle'],
            'platform'   => $group['platform'],
            'candidates' => sprintf(__('%d records', 'the-admin-vault'), count($ids)),
            'status'     => __('Awaiting merge', 'the-admin-vault'),
        ];
    }

    return $rows;
}

/**
 * Researcher load rows for §8 panel.
 *
 * @return array<int, array<string, mixed>>
 */
function tav_get_researcher_load_rows(): array
{
    $choices = function_exists('tav_get_researcher_user_choices') ? tav_get_researcher_user_choices() : [];
    $rows    = [];

    foreach ($choices as $user_id => $label) {
        $user_id  = (int) $user_id;
        $capacity = function_exists('tav_get_researcher_capacity') ? tav_get_researcher_capacity($user_id) : 0;
        $until    = function_exists('tav_get_researcher_unavailable_until') ? tav_get_researcher_unavailable_until($user_id) : '';
        $active   = 0;
        $pending  = 0;
        $returns  = 0;
        $briefs   = 0;

        $requests = get_posts([
            'post_type'      => 'request',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ]);

        foreach ($requests as $req_id) {
            $assignment = function_exists('tav_get_brief_assignment') ? tav_get_brief_assignment($req_id) : [];
            if ((int) ($assignment['researcher_id'] ?? 0) !== $user_id) {
                continue;
            }
            $ast = (string) ($assignment['assignment_status'] ?? '');
            if ($ast === 'pending_acceptance') {
                ++$pending;
            }
            if ($ast === 'accepted') {
                ++$active;
            }
            $returns += (int) get_post_meta($req_id, 'qa_return_count', true);
            ++$briefs;
        }

        $qa_rate = $briefs > 0 ? round(($returns / $briefs) * 100) . '%' : '—';

        if ($until !== '' && strtotime($until) >= strtotime('today')) {
            $status = 'unavailable';
        } elseif ($capacity > 0 && $active >= $capacity) {
            $status = 'at_capacity';
        } else {
            $status = 'available';
        }

        $metrics = function_exists('tav_get_researcher_performance_metrics')
            ? tav_get_researcher_performance_metrics($user_id)
            : ['avg_screen' => '—', 'avg_clear' => '—', 'qa_returns' => $qa_rate, 'quality_score' => '—'];

        $rows[] = [
            'name'           => $label,
            'capacity'       => $capacity,
            'active'         => $active,
            'pending'        => $pending,
            'avg_screen'     => $metrics['avg_screen'],
            'avg_clear'      => $metrics['avg_clear'],
            'qa_returns'     => $metrics['qa_returns'] !== '—' ? $metrics['qa_returns'] : $qa_rate,
            'quality_score'  => $metrics['quality_score'],
            'status'         => $status,
            'user_id'        => $user_id,
        ];
    }

    return $rows;
}

/**
 * Money dashboard stats.
 *
 * @return array<string, string>
 */
function tav_get_money_dashboard_stats(): array
{
    $revenue = function_exists('tav_get_revenue') ? tav_get_revenue() : ['month' => 0.0, 'all_time' => 0.0];
    $fmt     = static function (float $n): string {
        return function_exists('wc_price') ? wp_strip_all_tags(wc_price($n)) : '$' . number_format($n, 2);
    };

    $awaiting = 0.0;
    if (class_exists('WooCommerce')) {
        $pending = wc_get_orders(['status' => ['pending', 'on-hold'], 'limit' => -1]);
        foreach ($pending as $order) {
            $awaiting += (float) $order->get_total();
        }
    }

    $brief_count = (int) wp_count_posts('request')->publish;
    $avg         = $brief_count > 0 ? $revenue['all_time'] / max(1, $brief_count) : 0.0;

    return [
        'booked_month'  => $fmt((float) $revenue['month']),
        'awaiting'      => $fmt($awaiting),
        'invoiced'      => $fmt(tav_get_invoiced_outstanding_total()),
        'collected'     => $fmt((float) $revenue['all_time']),
        'avg_per_brief' => $fmt($avg),
    ];
}

/**
 * Sum of invoiced-but-unpaid backend brief amounts.
 */
function tav_get_invoiced_outstanding_total(): float
{
    $total = 0.0;
    $posts = get_posts([
        'post_type'      => 'request',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'meta_query'     => [[
            'key'     => 'status',
            'value'   => 'pending_payment',
            'compare' => '=',
        ]],
    ]);

    foreach ($posts as $post) {
        $route = (string) get_post_meta($post->ID, 'payment_route', true);
        if ($route !== 'invoiced') {
            continue;
        }
        $amount = (float) get_post_meta($post->ID, 'backend_brief_amount', true);
        $total += $amount;
    }

    return $total;
}

/**
 * Ageing rows for outstanding payments.
 *
 * @return array<int, array{client: string, brief: string, amount: string, bucket: string, request_id: int}>
 */
function tav_get_money_ageing_rows(): array
{
    $rows = [];

    if (!class_exists('WooCommerce')) {
        return $rows;
    }

    $orders = wc_get_orders(['status' => ['pending', 'on-hold', 'failed'], 'limit' => 50, 'orderby' => 'date', 'order' => 'ASC']);
    foreach ($orders as $order) {
        $created = $order->get_date_created();
        $days    = $created ? max(0, (int) floor((time() - $created->getTimestamp()) / DAY_IN_SECONDS)) : 0;
        $bucket  = $days <= 30 ? __('0–30 days', 'the-admin-vault') : ($days <= 60 ? __('31–60 days', 'the-admin-vault') : __('61+ days', 'the-admin-vault'));
        $client = trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name());
        if ($client === '') {
            $client = trim((string) $order->get_billing_company());
        }
        if ($client === '') {
            $customer_id = (int) $order->get_customer_id();
            if ($customer_id > 0) {
                $customer = get_userdata($customer_id);
                $client   = $customer ? (string) $customer->display_name : '';
            }
        }
        if ($client === '') {
            $client = '—';
        }
        $rows[]  = [
            'client'     => $client,
            'brief'      => __('Order #', 'the-admin-vault') . $order->get_id(),
            'amount'     => wp_strip_all_tags($order->get_formatted_order_total()),
            'bucket'     => $bucket,
            'request_id' => 0,
        ];
    }

    return $rows;
}

/**
 * Admin home KPIs for a clearance system (not a talent directory).
 *
 * @return array<string, int>
 */
function tav_get_clearance_ops_stats(): array
{
    $stats = [
        'active'           => 0,
        'overdue'          => 0,
        'awaiting_ranking' => 0,
        'expiring'         => 0,
        'roster'           => (int) (wp_count_posts('storyteller')->publish ?? 0),
    ];

    $briefs = function_exists('ccc_get_pipeline_brief_posts') ? ccc_get_pipeline_brief_posts(400) : [];
    foreach ($briefs as $post) {
        $id     = $post->ID;
        $status = function_exists('ccc_get_request_status') ? ccc_get_request_status($id) : '';
        if (!in_array($status, ['delivered', 'closed', 'cancelled', 'draft'], true)) {
            ++$stats['active'];
        }
        if (function_exists('ccc_brief_is_stage_overdue') && ccc_brief_is_stage_overdue($id)) {
            ++$stats['overdue'];
        }
        if ($status === 'awaiting_client_ranking') {
            ++$stats['awaiting_ranking'];
        }
    }

    $sections = tav_get_exceptions_panel_sections();
    $stats['expiring'] = isset($sections['expiring_clearances']['rows'])
        ? count($sections['expiring_clearances']['rows'])
        : 0;

    return $stats;
}
