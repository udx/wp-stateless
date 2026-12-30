<?php
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}
?>
<div class="metabox-holder">
  <div class="postbox">
	  <h2 class="hndle stateless-info-heading">
      <?php esc_html_e('Info', 'stateless-media'); ?>
      <div>
        <span class="stateless-info-copy-success"><?php esc_html_e('Copied!', 'stateless-media'); ?></span>
        <button type="button" class="button copy-button" data-clipboard-text="<?php echo esc_attr($copy_text); ?>"><?php esc_html_e('Copy Info to Clipboard', 'stateless-media'); ?></button>
      </div>
    </h2>

    <div class="inside">
      <div class="main">

        <div id="stateless-info">

          <?php foreach( $sections as $key => $section ) : ?>

            <h3 class="stateless-info-heading">
              <button class="stateless-info-button" data-section="stateless-info-block-<?php echo esc_attr($key); ?>" type="button">
                <span class="title"><?php echo esc_html($section->title); ?></span>
                <span class="dashicons dashicons-arrow-down-alt2"></span>
              </button>
            </h3>

            <div id="stateless-info-block-<?php echo esc_attr($key); ?>" class="stateless-info-block hidden">
              <table class="widefat striped" role="presentation">
                <tbody>

                <?php foreach( $section->rows as $row_key => $row ) : ?>
                    <tr class="<?php echo esc_attr($row_key); ?>">
                      <td class="label"><?php echo esc_html($row->label); ?></td>
                      <td class="value"><?php echo wp_kses_post($row->value); ?></td>
                    </tr>
                  <?php endforeach; ?>

                </tbody>
              </table>
            </div>

          <?php endforeach; ?>

        </div> <!-- id="stateless-info" -->

      </div> <!-- class="main" -->
    </div> <!-- class="inside" -->

  </div>
</div>
