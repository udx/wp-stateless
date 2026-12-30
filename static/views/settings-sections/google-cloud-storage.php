<?php
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}
?>
<tr>
  <th scope="row"><?php _e('Google Cloud Storage (GCS)', ud_get_stateless_media()->domain); ?></th>

  <td>
    <?php
    $use_adc = wpCloud\StatelessMedia\Utility::use_adc();
    $gcs_configured = (!empty($sm->key_json) || $use_adc) && !empty($sm->bucket);
    $key_readonly = !empty($sm->readonly['key_json']);
    $key_status = isset($sm->key_json_status) ? (string) $sm->key_json_status : '';
    $has_stored_key = !empty($sm->key_json) || $key_status === 'decrypt_failed' || $key_status === 'missing_key';
    $connect_hidden = wpCloud\StatelessMedia\GoogleConnect::hidden_for_site() && !wpCloud\StatelessMedia\GoogleConnect::instance()->network_scope();
    if (defined('WP_STATELESS_MEDIA_HIDE_SETUP_ASSISTANT') && WP_STATELESS_MEDIA_HIDE_SETUP_ASSISTANT == true) $connect_hidden = true;
    ?>
    <?php if (!$gcs_configured && !$connect_hidden) : ?>
      <div class="notice notice-info inline">
        <p><strong><?php _e('The easiest way to get started is Stateless Connect.', ud_get_stateless_media()->domain); ?></strong></p>
        <p><?php _e('Sign in with Google and WP-Stateless can create and connect your storage. You do not need to create a service account or copy a key yourself.', ud_get_stateless_media()->domain); ?></p>
        <p><a class="button button-primary" href="<?php echo esc_url(wpCloud\StatelessMedia\GoogleConnect::instance()->page_url()); ?>"><?php _e('Connect with Google', ud_get_stateless_media()->domain); ?></a></p>
      </div>
    <?php endif; ?>
    <fieldset>
      <legend class="screen-reader-text"><span><?php _e('Google Cloud Storage (GCS)', ud_get_stateless_media()->domain); ?></span></legend>

      <details class="stateless-manual-gcs" <?php if ($gcs_configured) echo 'open'; ?>>
        <summary><?php _e('Advanced: configure a bucket and service account manually', ud_get_stateless_media()->domain); ?></summary>

      <h4><?php _e('Bucket', ud_get_stateless_media()->domain); ?></h4>

      <p>
        <label for="bucket_name">
          <input name="sm[bucket]" type="text" id="bucket_name" class="regular-text ltr" value="<?php echo esc_attr($sm->bucket); ?>">
        </label>
      </p>

      <p class="description">
        <strong id="notice-bucket"></strong>
        <?php _e('The name of the GCS bucket.', ud_get_stateless_media()->domain); ?>
      </p>

      <hr>

      <h4><?php _e('Service Account JSON', ud_get_stateless_media()->domain); ?></h4>

      <?php if ($use_adc && empty($sm->key_json)) : ?>
        <p class="description"><strong><?php _e('Authenticated via Application Default Credentials / Workload Identity (WP_STATELESS_USE_ADC). No static service account key is stored.', ud_get_stateless_media()->domain); ?></strong></p>
      <?php elseif ($key_readonly) : ?>
        <p class="description"><strong><?php _e('Service account key is configured via constant or environment variable and is not displayed here.', ud_get_stateless_media()->domain); ?></strong></p>
      <?php elseif ($key_status === 'decrypt_failed' || $key_status === 'missing_key') : ?>
        <p class="description" style="color:#b32d2e;"><strong><?php _e('An encrypted service account key is stored, but could not be decrypted because the wp-config.php security keys changed or are missing. Paste a replacement JSON key below or reconnect with Stateless Connect.', ud_get_stateless_media()->domain); ?></strong></p>
      <?php elseif ($has_stored_key && $key_status === 'decrypted') : ?>
        <p class="description">
          <strong><?php printf(esc_html__('Encrypted at rest using %s from wp-config.php.', ud_get_stateless_media()->domain), '<code>' . esc_html(wpCloud\StatelessMedia\Key_Crypto::get_key_source_label()) . '</code>'); ?></strong>
          <?php _e('For security, the private key is not displayed here. Leave blank to keep the current key, or paste a new JSON key below to replace it. If your wp-config.php security keys ever change, simply reconnect with Google or re-paste your key.', ud_get_stateless_media()->domain); ?>
        </p>
      <?php elseif ($has_stored_key && $key_status === 'plaintext') : ?>
        <p class="description">
          <strong><?php _e('A service account key is stored in plaintext in the database.', ud_get_stateless_media()->domain); ?></strong>
          <?php if (wpCloud\StatelessMedia\Key_Crypto::can_encrypt()) : ?>
            <?php printf(esc_html__('You can encrypt it at rest using %s from wp-config.php (or define WP_STATELESS_ENCRYPTION_KEY in wp-config.php).', ud_get_stateless_media()->domain), '<code>' . esc_html(wpCloud\StatelessMedia\Key_Crypto::get_key_source_label()) . '</code>'); ?>
            <br>
            <a class="button button-secondary" style="margin-top:6px;" href="<?php echo esc_url(ud_get_stateless_media()->settings->get_encrypt_key_action_url(is_network_admin())); ?>"><?php _e('Encrypt GCP Key Now', ud_get_stateless_media()->domain); ?></a>
          <?php else : ?>
            <?php _e('Leave blank to keep the current key, or paste a new JSON key below to replace it.', ud_get_stateless_media()->domain); ?>
          <?php endif; ?>
        </p>
      <?php endif; ?>

      <p>
        <label for="service_account_json">
          <textarea name="sm[key_json]"
            type="text"
            id="service_account_json"
            class="regular-text ltr"
            autocomplete="off"
            autocorrect="off"
            autocapitalize="off"
            spellcheck="false"
            placeholder="<?php echo esc_attr($has_stored_key ? __('Stored securely -- leave blank to keep current key, or paste a new JSON key to replace it', ud_get_stateless_media()->domain) : ''); ?>"
          ></textarea>
        </label>
      </p>

      <?php if ($has_stored_key && !$key_readonly) : ?>
        <p>
          <label for="sm_clear_key_json">
            <input type="checkbox" name="sm_clear_key_json" id="sm_clear_key_json" value="1">
            <?php _e('Remove stored service account key when saving', ud_get_stateless_media()->domain); ?>
          </label>
        </p>
      <?php endif; ?>

      <p class="description">
        <strong id="notice-key_json"></strong>
        <?php _e('Private key in JSON format for the service account WP-Stateless will use to connect to your Google Cloud project and bucket. Only needed for manual configuration.', ud_get_stateless_media()->domain); ?>
      </p>
      </details>

      <hr>

      <h4><?php _e('Cache-Control', ud_get_stateless_media()->domain); ?></h4>

      <p>
        <label for="gcs_cache_control_text">
          <input name="sm[cache_control]" type="text" id="gcs_cache_control_text" class="regular-text ltr" placeholder="<?php echo esc_attr(ud_get_stateless_media()->get_default_cache_control()); ?>" value="<?php echo esc_attr($sm->cache_control); ?>">
        </label>
      </p>

      <p class="description">
        <strong id="notice-cache_control"></strong>
        <?php _e('Override the default cache control assigned by GCS.', ud_get_stateless_media()->domain); ?>
      </p>

      <hr>

      <h4><?php _e('Delete GCS File', ud_get_stateless_media()->domain); ?></h4>

      <p>
        <select name="sm[delete_remote]" id="gcs_delete_file">
          <?php if (is_network_admin()) : ?>
            <option value="" <?php selected( $sm->delete_remote, '' ); ?>><?php _e('Don\'t override', ud_get_stateless_media()->domain); ?></option>
          <?php endif; ?>
          <option value="true" <?php selected( $sm->delete_remote, 'true' ); ?>><?php _e('Enable', ud_get_stateless_media()->domain); ?></option>
          <option value="false" <?php selected( $sm->delete_remote, 'false' ); ?>><?php _e('Disable', ud_get_stateless_media()->domain); ?></option>
        </select>
      </p>

      <p class="description">
        <strong id="notice-delete_remote"></strong>
        <?php _e('Delete the GCS file when the file is deleted from WordPress.', ud_get_stateless_media()->domain); ?>
      </p>

    </fieldset>
  </td>
</tr>
