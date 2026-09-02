<?php
/**
 * Creator roster merge tool — Build Spec §2.4.
 *
 * @package TheAdminVault
 */

defined('ABSPATH') || exit;

if (!tav_user_can('vs_view_roster_full')) {
    echo '<div class="tav-notice tav-notice-error"><p>' . esc_html__('You do not have permission to merge creator records.', 'the-admin-vault') . '</p></div>';
    return;
}

$creators = get_posts([
    'post_type'      => 'storyteller',
    'post_status'    => 'publish',
    'posts_per_page' => 500,
    'orderby'        => 'title',
    'order'          => 'ASC',
]);

$error = get_transient('tav_roster_merge_error_' . get_current_user_id());
if ($error) {
    delete_transient('tav_roster_merge_error_' . get_current_user_id());
}
?>

<div class="tav-page-header">
    <div>
        <h1 class="tav-page-title"><?php esc_html_e('Merge Creator Records', 'the-admin-vault'); ?></h1>
        <p class="tav-page-subtitle"><?php esc_html_e('Combine duplicate roster entries — BriefCandidate history moves to the kept record.', 'the-admin-vault'); ?></p>
    </div>
</div>

<?php if (!empty($_GET['merged'])) : ?>
    <div class="tav-notice tav-notice-success"><p><?php esc_html_e('Records merged successfully.', 'the-admin-vault'); ?></p></div>
<?php endif; ?>

<?php if ($error) : ?>
    <div class="tav-notice tav-notice-error"><p><?php echo esc_html($error); ?></p></div>
<?php endif; ?>

<form class="tav-form-shell" method="post" action="<?php echo esc_url(tav_get_dashboard_view_url('roster-merge')); ?>">
    <?php wp_nonce_field('tav_roster_merge', 'tav_roster_merge_nonce'); ?>
    <input type="hidden" name="view" value="roster-merge">
    <div class="tav-bc-form-grid">
        <div class="tav-form-group">
            <label for="keep_id"><?php esc_html_e('Keep this record', 'the-admin-vault'); ?></label>
            <select id="keep_id" name="keep_id" required>
                <option value=""><?php esc_html_e('Select…', 'the-admin-vault'); ?></option>
                <?php foreach ($creators as $post) : ?>
                    <option value="<?php echo esc_attr((string) $post->ID); ?>"><?php echo esc_html($post->post_title . ' #' . $post->ID); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="tav-form-group">
            <label for="merge_id"><?php esc_html_e('Merge this duplicate into it', 'the-admin-vault'); ?></label>
            <select id="merge_id" name="merge_id" required>
                <option value=""><?php esc_html_e('Select…', 'the-admin-vault'); ?></option>
                <?php foreach ($creators as $post) : ?>
                    <option value="<?php echo esc_attr((string) $post->ID); ?>"><?php echo esc_html($post->post_title . ' #' . $post->ID); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <p class="tav-text-muted"><?php esc_html_e('The merged record is archived as a draft. Platform rows, sample work and engaged-with clients are combined on the kept record.', 'the-admin-vault'); ?></p>
    <button type="submit" class="tav-btn tav-btn-primary" onclick="return confirm('<?php echo esc_js(__('Merge these records? This cannot be undone easily.', 'the-admin-vault')); ?>');"><?php esc_html_e('Merge records', 'the-admin-vault'); ?></button>
</form>
