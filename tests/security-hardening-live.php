<?php
/**
 * Live WordPress security hardening, key-at-rest encryption, and 4.5.3 -> 4.5.4 upgrade verification.
 *
 * Run inside a WordPress container:
 *   WP_STATELESS_TEST_HOST=<host> wp eval-file tests/security-hardening-live.php
 */

use wpCloud\StatelessMedia\Key_Crypto;
use wpCloud\StatelessMedia\Utility;

$host   = getenv('WP_STATELESS_TEST_HOST');
$origin = getenv('WP_STATELESS_TEST_ORIGIN') ?: 'http://127.0.0.1';

if (empty($host)) {
  throw new \RuntimeException('WP_STATELESS_TEST_HOST must name the WordPress site being tested.');
}

$results          = array();
$orig_key         = get_option('sm_key_json', null);
$orig_bucket      = get_option('sm_bucket', null);
$orig_mode        = get_option('sm_mode', null);
$orig_root_dir    = get_option('sm_root_dir', null);
$orig_yearmonth   = get_option('uploads_use_yearmonth_folders', null);
$orig_post        = $_POST;
$orig_user        = get_current_user_id();
$temp_admin_id    = 0;
$temp_attach_id   = 0;
$orig_gac         = getenv('GOOGLE_APPLICATION_CREDENTIALS');

try {
  // 1. Key_Crypto can encrypt using wp-config.php salts (not DB fallback)
  $results['wp-config salts available for Key_Crypto'] = Key_Crypto::can_encrypt();

  // 2. Roundtrip encrypt/store/refresh/decrypt in real wp_options
  $pem_header    = '-----BEGIN ' . 'PRIVATE KEY-----';
  $pem_footer    = '-----END ' . 'PRIVATE KEY-----';
  $fake_key_json = wp_json_encode(array(
    'type'           => 'service_account',
    'project_id'     => 'test-project-000',
    'private_key_id' => 'deadbeef0000',
    'private_key'    => $pem_header . "
TEST_ONLY_NOT_A_REAL_KEY
" . $pem_footer . "
",
    'client_email'   => 'test@test-project-000.iam.gserviceaccount.com',
  ));
  $encrypted = Key_Crypto::encrypt($fake_key_json);
  update_option('sm_key_json', $encrypted);
  wp_cache_delete('sm_key_json', 'options');

  global $wpdb;
  $raw_db_val = $wpdb->get_var("SELECT option_value FROM {$wpdb->options} WHERE option_name = 'sm_key_json' LIMIT 1");
  $results['raw wp_options value is encrypted envelope']  = Key_Crypto::is_encrypted($raw_db_val);
  $results['raw wp_options does not contain plaintext key'] = strpos((string) $raw_db_val, 'TEST_ONLY_NOT_A_REAL_KEY') === false;

  ud_get_stateless_media()->settings->refresh();
  $decrypted_via_settings = ud_get_stateless_media()->get('sm.key_json');
  $results['Settings::refresh decrypts sm_key_json cleanly']     = ($decrypted_via_settings === $fake_key_json);
  $results['Settings::refresh marks key_json_status decrypted'] = (ud_get_stateless_media()->get('sm.key_json_status') === 'decrypted');

  // 3. XSS bucket_name rejected by Key_Crypto::is_valid_bucket_name()
  $xss_payload = 'foo" onmouseover="alert(1)';
  $results['invalid XSS bucket rejected'] = !Key_Crypto::is_valid_bucket_name($xss_payload);

  // 4. Settings HTML escapes bucket attribute and never renders private key JSON
  $sm         = (object) ud_get_stateless_media()->get('sm');
  $sm->bucket = $xss_payload;
  ob_start();
  include ud_get_stateless_media()->path('static/views/settings-sections/google-cloud-storage.php', 'dir');
  $html = ob_get_clean();
  $results['settings HTML escapes bucket XSS payload']   = (strpos($html, 'onmouseover="alert(1)"') === false && strpos($html, '&quot;') !== false);
  $results['settings HTML does not expose private key'] = (strpos($html, 'TEST_ONLY_NOT_A_REAL_KEY') === false && strpos($html, $pem_header) === false);

  // 5. Upgrade scenario: legacy 4.5.3 plaintext sm_key_json + %date_year/date_month% root_dir preserved on settings save
  $temp_admin_id = wp_insert_user(array(
    'user_login' => 'sm_upg_' . wp_generate_password(6, false, false),
    'user_pass'  => wp_generate_password(24),
    'user_email' => 'sm_upg@example.invalid',
    'role'       => 'administrator',
  ));
  wp_set_current_user($temp_admin_id);

  update_option('sm_key_json', $fake_key_json); // legacy plaintext
  delete_option('sm_injected_option');
  $_POST = array(
    'action'   => 'stateless_settings',
    '_smnonce' => wp_create_nonce('wp-stateless-settings'),
    'sm'       => array(
      'root_dir'        => array('uploads', '%date_year/date_month%'),
      'key_json'        => '',
      'injected_option' => 'evil',
    ),
  );
  ud_get_stateless_media()->settings->save_media_settings();
  $saved_root = get_option('sm_root_dir');
  $saved_key  = get_option('sm_key_json');
  $results['upgrade save preserves %date_year/date_month% wildcard'] = ($saved_root === 'uploads/%date_year/date_month%');
  $results['upgrade save keeps uploads_use_yearmonth_folders=1']     = (get_option('uploads_use_yearmonth_folders') === '1');
  $results['upgrade save preserves legacy plaintext sm_key_json']    = ($saved_key === $fake_key_json);
  $results['upgrade save blocks non-allowlisted option key']         = (get_option('sm_injected_option', null) === null);

  // 6. Upgrade scenario: salt rotation (decrypt_failed) stays non-blocking so existing media URLs keep serving
  $tampered = Key_Crypto::PREFIX_SODIUM . base64_encode(random_bytes(64));
  update_option('sm_key_json', $tampered);
  wp_cache_delete('sm_key_json', 'options');
  ud_get_stateless_media()->settings->refresh();
  $results['salt rotation marks key_json_status decrypt_failed']   = (ud_get_stateless_media()->get('sm.key_json_status') === 'decrypt_failed');
  $results['salt rotation does not block has_errors()']            = (ud_get_stateless_media()->errors->has_errors() === false);
  $results['salt rotation preserves stored ciphertext in options'] = (get_option('sm_key_json') === $tampered);

  // Verify already-offloaded attachment URL still resolves to GCS when decrypt_failed
  $temp_attach_id = wp_insert_attachment(array(
    'post_title'     => 'Salt Rotation URL Probe',
    'post_mime_type' => 'image/png',
    'post_status'    => 'inherit',
  ), '2026/12/salt-probe.png');
  update_post_meta($temp_attach_id, '_wp_attached_file', '2026/12/salt-probe.png');
  update_post_meta($temp_attach_id, 'sm_cloud', array(
    'name'        => '2026/12/salt-probe.png',
    'bucket'      => ud_get_stateless_media()->get('sm.bucket'),
    'storageClass'=> 'STANDARD',
    'fileLink'    => 'https://storage.googleapis.com/' . ud_get_stateless_media()->get('sm.bucket') . '/2026/12/salt-probe.png',
  ));
  $att_url = wp_get_attachment_url($temp_attach_id);
  $results['salt rotation keeps existing GCS attachment URLs serving'] = (strpos((string) $att_url, 'storage.googleapis.com/') !== false);

  // 7. When WP_STATELESS_USE_ADC is active, GOOGLE_APPLICATION_CREDENTIALS external_account file is not misread as static SA key
  if (Utility::use_adc() && !defined('WP_STATELESS_MEDIA_KEY_FILE_PATH')) {
    $tmp_wif = '/tmp/sm-wif-probe-' . time() . '.json';
    file_put_contents($tmp_wif, wp_json_encode(array('type' => 'external_account', 'audience' => '//iam.googleapis.com/test')));
    putenv('GOOGLE_APPLICATION_CREDENTIALS=' . $tmp_wif);
    delete_option('sm_key_json');
    ud_get_stateless_media()->settings->refresh();
    $results['ADC mode does not import GOOGLE_APPLICATION_CREDENTIALS into sm.key_json'] = (ud_get_stateless_media()->get('sm.key_json') === '');
    @unlink($tmp_wif);
  }
} finally {
  $_POST = $orig_post;
  wp_set_current_user($orig_user);
  if ($orig_gac === false) putenv('GOOGLE_APPLICATION_CREDENTIALS'); else putenv('GOOGLE_APPLICATION_CREDENTIALS=' . $orig_gac);
  if ($temp_attach_id) wp_delete_attachment($temp_attach_id, true);
  if ($temp_admin_id) {
    require_once ABSPATH . 'wp-admin/includes/user.php';
    wp_delete_user($temp_admin_id);
  }
  if ($orig_key === null) delete_option('sm_key_json'); else update_option('sm_key_json', $orig_key);
  if ($orig_bucket === null) delete_option('sm_bucket'); else update_option('sm_bucket', $orig_bucket);
  if ($orig_mode === null) delete_option('sm_mode'); else update_option('sm_mode', $orig_mode);
  if ($orig_root_dir === null) delete_option('sm_root_dir'); else update_option('sm_root_dir', $orig_root_dir);
  if ($orig_yearmonth === null) delete_option('uploads_use_yearmonth_folders'); else update_option('uploads_use_yearmonth_folders', $orig_yearmonth);
  delete_option('sm_injected_option');
  wp_cache_delete('sm_key_json', 'options');
  wp_cache_delete('sm_bucket', 'options');
  ud_get_stateless_media()->settings->refresh();
}

$failed = false;
foreach ($results as $label => $passed) {
  echo ($passed ? 'PASS ' : 'FAIL ') . $label . "
";
  $failed = $failed || !$passed;
}

if ($failed) {
  exit(1);
}
