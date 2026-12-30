<?php
/**
 * Live WordPress security hardening & key-at-rest encryption verification.
 *
 * Run inside a WordPress container:
 *   WP_STATELESS_TEST_HOST=<host> wp eval-file tests/security-hardening-live.php
 */

use wpCloud\StatelessMedia\Key_Crypto;

$host   = getenv('WP_STATELESS_TEST_HOST');
$origin = getenv('WP_STATELESS_TEST_ORIGIN') ?: 'http://127.0.0.1';

if (empty($host)) {
  throw new \RuntimeException('WP_STATELESS_TEST_HOST must name the WordPress site being tested.');
}

$results     = array();
$orig_key    = get_option('sm_key_json', null);
$orig_bucket = get_option('sm_bucket', null);
$orig_mode   = get_option('sm_mode', null);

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
} finally {
  if ($orig_key === null) delete_option('sm_key_json'); else update_option('sm_key_json', $orig_key);
  if ($orig_bucket === null) delete_option('sm_bucket'); else update_option('sm_bucket', $orig_bucket);
  if ($orig_mode === null) delete_option('sm_mode'); else update_option('sm_mode', $orig_mode);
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
