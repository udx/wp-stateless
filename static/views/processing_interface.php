<?php
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}
?>
<div class="wrap">

  <div id="errors" class="stateless-admin-notice admin-error">
    <strong><?php esc_html_e('Errors encountered. Try reloading the page.', 'stateless-media'); ?></strong>
    <ul></ul>
  </div>

  <div class="metabox-holder processes-holder">
    <p class="processing-hint"><strong><?php esc_html_e('Hint', 'stateless-media'); ?>:</strong> <?php esc_html_e('You can close this page once processing is started.', 'stateless-media'); ?></p>

    <div class="postbox-container">
      <?php foreach ($processes as $process) : ?>

        <div class="postbox" data-id="<?php echo esc_attr(preg_replace('/[^a-zA-Z0-9]/', '', $process->id)); ?>">

          <div class="postbox-header">
            <h2 class="hndle">
              <div class="title-holder"><?php echo esc_html($process->name); ?></div>

              <span>
                <span title="<?php esc_attr_e('Processing in progress...', 'stateless-media'); ?>" class="loading dashicons dashicons-update"></span>

                <?php if ($process->helper) : ?>
                  <a href="javascript:;" data-position='{"edge":"left","align":"center"}' data-title="<?php echo esc_attr($process->helper['title']); ?>" data-text="<?php echo esc_attr($process->helper['content']); ?>" class="pointer dashicons dashicons-info"></a>
                <?php endif; ?>
              </span>
            </h2>
          </div>

          <div class="inside">
            <ul>
              <li><strong><?php esc_html_e('Total Items', 'stateless-media'); ?>:</strong> <span><?php echo esc_html($process->total_items); ?></span></li>
            </ul>

            <?php if ($process->allow_limit) : ?>
              <div class="options">
                <label><?php esc_html_e('Enable Limit', 'stateless-media'); ?> <input type="checkbox" class="limit_enabled"/></label>

                <label class="limit_field">
                  <input type="number" style="width:80px" />
                </label>
              </div>
            <?php endif; ?>

            <?php if ($process->allow_sorting) : ?>
              <div class="options">
                <label>
                  <?php esc_html_e('Start from', 'stateless-media'); ?>
                  <select class="order_value">
                    <option value="desc" selected><?php esc_html_e('newest', 'stateless-media'); ?></option>
                    <option value="asc"><?php esc_html_e('oldest', 'stateless-media'); ?></option>
                  </select>
                </label>
              </div>
            <?php endif; ?>

            <div class="progress">
              <div class="bar-wrapper">
                <div class="legend">
                  <strong class="total"><?php esc_html_e('Total', 'stateless-media'); ?>: <span></span></strong>
                  <strong class="queued"><?php esc_html_e('Queued', 'stateless-media'); ?>: <span></span></strong>
                  <strong class="processed"><?php esc_html_e('Processed', 'stateless-media'); ?>: <span></span></strong>
                </div>

                <div class="bar total">
                  <div class="bar queued">
                    <div class="bar processed">&nbsp;</div>
                  </div>
                </div>
              </div>
            </div>

            <div class="progress-notice"></div>

            <div class="actions">
              <button type="button" class="button button-primary disabled"><?php esc_html_e('Run', 'stateless-media'); ?></button>
              <button type="button" class="button button-secondary disabled"><?php esc_html_e('Stop', 'stateless-media'); ?></button>
            </div>

          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

</div>
