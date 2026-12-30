<?php
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}
?>
<h2><?php esc_html_e('Enable or disable compatibility with other plugins.', 'stateless-media'); ?></h2>

<p><?php
echo wp_kses_post(
  sprintf(
    /* translators: %s: WordPress.org support forum URL */
    __("Having an issue with another plugin? <a target='_blank' rel='noopener noreferrer' href='%s'>Submit feedback</a> and let us know your issue!", 'stateless-media'),
    esc_url('https://wordpress.org/support/plugin/wp-stateless/')
  )
);
?></p>

<form method="post" action="">
  <input type="hidden" name="action" value="stateless_modules">
  <?php wp_nonce_field('wp-stateless-modules', '_smnonce'); ?>

  <table class="form-table">

    <?php foreach ($modules as $module) : ?>
      <tr>
        <th><label for="<?php echo esc_attr($module->id); ?>"><?php echo esc_html($module->title); ?></label></th>

        <td>
          <?php
          $name = sprintf('stateless-modules[%s]', $module->id);

          $is_disabled = $module->is_constant || ($module->is_network_override || !$module->is_plugin_active || !$module->is_mode_supported) && !is_network_admin();
          ?>

          <select name="<?php echo esc_attr($name); ?>" id="<?php echo esc_attr($module->id); ?>" <?php disabled($is_disabled, true); ?>>
            <?php if (is_network_admin()) : ?>
              <option value="" <?php selected( $module->enabled, '' ); ?>><?php esc_html_e("Don't override", 'stateless-media'); ?></option>
            <?php endif; ?>

            <?php if ( $module->enabled == 'inactive' ) : ?>
              <option value="inactive" <?php selected( $module->enabled, 'inactive' ); ?>><?php esc_html_e('Not Available', 'stateless-media'); ?></option>
            <?php endif; ?>

            <option value="false" <?php selected( $module->enabled, 'false' ); ?>><?php esc_html_e('Disable', 'stateless-media'); ?></option>
            <option value="true" <?php selected( $module->enabled, 'true' ); ?>><?php esc_html_e('Enable', 'stateless-media'); ?></option>
          </select>

          <p class="description">
            <?php if ( !$module->is_plugin_active && $module->is_plugin && $module->is_mode_supported ) : ?>
              <strong><?php esc_html_e('Please activate the plugin first.', 'stateless-media'); ?></strong>
            <?php endif; ?>

            <?php if ( !$module->is_plugin_active && $module->is_theme && $module->is_mode_supported ) : ?>
              <strong><?php esc_html_e('Please activate the theme first.', 'stateless-media'); ?></strong>
            <?php endif; ?>

            <?php if ( !$module->is_mode_supported ) : ?>
              <strong><?php
              /* translators: %s: WP-Stateless mode name */
              echo esc_html(sprintf(__('This compatibility does not support %s mode.', 'stateless-media'), $module->mode));
              ?></strong>
            <?php endif; ?>

            <?php if ( $module->is_constant ) : ?>
              <strong><?php esc_html_e('Currently configured via a constant.', 'stateless-media'); ?></strong>
            <?php endif; ?>

            <?php if ( $module->is_network_override ) : ?>
              <strong><?php esc_html_e('Currently configured via network settings.', 'stateless-media'); ?></strong>
            <?php endif; ?>

            <span><?php echo wp_kses_post($module->description); ?></span>
          </p>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>

  <?php submit_button(null, 'primary', 'submit', true, array('id' => 'save-compatibility')); ?>
</form>
