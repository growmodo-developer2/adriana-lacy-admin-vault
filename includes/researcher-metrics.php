<?php
/**
 * Researcher turnaround and quality metrics — Build Spec §8, §10 P2.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

/**
 * Average days from sourced → screened and screened → cleared for a researcher.
 *
 * @return array{avg_screen: string, avg_clear: string, quality_score: string}
 */
function tav_get_researcher_performance_metrics(int $user_id): array
{
    $screen_days = [];
    $clear_days  = [];
    $returns     = 0;
    $briefs      = 0;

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
        ++$briefs;
        $returns += (int) get_post_meta($req_id, 'qa_return_count', true);

        $candidates = get_posts([
            'post_type'      => 'brief_candidate',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'meta_query'     => [[
                'key'   => 'brief',
                'value' => $req_id,
            ]],
        ]);

        foreach ($candidates as $bc) {
            $screening = function_exists('get_field') ? get_field('screening_block', $bc->ID) : [];
            $clearance = function_exists('get_field') ? get_field('clearance_block', $bc->ID) : [];
            $screened_on = is_array($screening) ? ($screening['screened_on'] ?? '') : '';
            $reviewed_on = is_array($clearance) ? ($clearance['reviewed_on'] ?? '') : '';
            $created     = get_post_field('post_date', $bc->ID);

            if ($screened_on && $created) {
                $delta = (strtotime($screened_on) - strtotime($created)) / DAY_IN_SECONDS;
                if ($delta >= 0) {
                    $screen_days[] = $delta;
                }
            }
            if ($reviewed_on && $screened_on) {
                $delta = (strtotime($reviewed_on) - strtotime($screened_on)) / DAY_IN_SECONDS;
                if ($delta >= 0) {
                    $clear_days[] = $delta;
                }
            }
        }
    }

    $avg = static function (array $vals): string {
        if (empty($vals)) {
            return '—';
        }

        return round(array_sum($vals) / count($vals), 1) . 'd';
    };

    $return_rate = $briefs > 0 ? round(($returns / $briefs) * 100) : 0;
    $quality     = max(0, min(100, 100 - $return_rate));

    return [
        'avg_screen'    => $avg($screen_days),
        'avg_clear'     => $avg($clear_days),
        'quality_score' => $briefs > 0 ? $quality . '%' : '—',
        'qa_returns'    => $briefs > 0 ? $return_rate . '%' : '—',
    ];
}
