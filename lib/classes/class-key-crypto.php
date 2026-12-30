<?php

/**
 * At-rest encryption for stored Service Account JSON keys and bucket name validation.
 *
 * Derives a 256-bit key via HKDF-SHA256 strictly from wp-config.php constants:
 *   1. WP_STATELESS_ENCRYPTION_KEY (dedicated constant, immune to host salt shuffles)
 *   2. LOGGED_IN_KEY / LOGGED_IN_SALT (stable across AUTH_KEY-only logout rotations)
 *   3. AUTH_KEY / SECURE_AUTH_KEY / AUTH_SALT / SECURE_AUTH_SALT (last-resort fallback)
 *
 * Intentionally never calls wp_salt() so a database dump alone can never contain both
 * the ciphertext and a wp_options.secret_key fallback.
 *
 * @since 4.5.4
 */

namespace wpCloud\StatelessMedia {

  if (!defined('ABSPATH')) {
    exit;
  }

  if (!class_exists('wpCloud\StatelessMedia\Key_Crypto')) {

    final class Key_Crypto {

      const PREFIX_SODIUM  = 'smenc:v1:';
      const PREFIX_OPENSSL = 'smenc:v2:';
      const KEY_CONTEXT    = 'wp-stateless-key-json-v1';

      /**
       * Check whether a stored option value uses the WP-Stateless encrypted envelope.
       *
       * @param mixed $value
       * @return bool
       */
      public static function is_encrypted($value) {
        if (!is_string($value) || $value === '') {
          return false;
        }
        return strpos($value, self::PREFIX_SODIUM) === 0 || strpos($value, self::PREFIX_OPENSSL) === 0;
      }

      /**
       * Validate that a wp-config.php key/salt constant has usable entropy and is not a
       * default English or localized placeholder string.
       *
       * @param mixed $val
       * @return bool
       */
      private static function is_usable_secret($val) {
        if (!is_string($val)) {
          return false;
        }
        $trimmed = trim($val);
        if (strlen($trimmed) < 16) {
          return false;
        }
        $lower = strtolower($trimmed);
        if ($lower === 'put your unique phrase here') {
          return false;
        }
        if (function_exists('__') && strtolower(trim((string) __('put your unique phrase here'))) === $lower) {
          return false;
        }
        if (count(array_unique(str_split($trimmed))) < 8) {
          return false;
        }
        return true;
      }

      /**
       * Resolve the active key source metadata from wp-config.php constants.
       *
       * @return array{material:string,source:string,label:string}|null
       */
      private static function resolve_key_source() {
        if (defined('WP_STATELESS_ENCRYPTION_KEY') && self::is_usable_secret(WP_STATELESS_ENCRYPTION_KEY)) {
          return array(
            'material' => 'WP_STATELESS_ENCRYPTION_KEY:' . trim(WP_STATELESS_ENCRYPTION_KEY),
            'source'   => 'dedicated',
            'label'    => 'WP_STATELESS_ENCRYPTION_KEY',
          );
        }

        $logged_in_parts = array();
        foreach (array('LOGGED_IN_KEY', 'LOGGED_IN_SALT') as $const) {
          if (defined($const) && self::is_usable_secret(constant($const))) {
            $logged_in_parts[] = $const . ':' . constant($const);
          }
        }
        if (!empty($logged_in_parts)) {
          return array(
            'material' => implode('|', $logged_in_parts),
            'source'   => 'logged_in_salts',
            'label'    => 'LOGGED_IN_KEY / LOGGED_IN_SALT',
          );
        }

        $auth_parts = array();
        foreach (array('AUTH_KEY', 'SECURE_AUTH_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT') as $const) {
          if (defined($const) && self::is_usable_secret(constant($const))) {
            $auth_parts[] = $const . ':' . constant($const);
          }
        }
        if (!empty($auth_parts)) {
          return array(
            'material' => implode('|', $auth_parts),
            'source'   => 'auth_salts',
            'label'    => 'AUTH_KEY / SECURE_AUTH_KEY',
          );
        }

        return null;
      }

      /**
       * Derive a 32-byte domain-separated binary encryption key via HKDF-SHA256.
       *
       * @return string|null 32-byte raw key, or null when no usable wp-config.php key material exists.
       */
      public static function get_encryption_key() {
        $resolved = self::resolve_key_source();
        if ($resolved === null) {
          return null;
        }

        if (function_exists('hash_hkdf')) {
          return hash_hkdf('sha256', $resolved['material'], 32, self::KEY_CONTEXT);
        }

        return hash('sha256', $resolved['material'] . '|' . self::KEY_CONTEXT, true);
      }

      /**
       * Human-readable label for the wp-config.php constant(s) currently protecting keys.
       *
       * @return string
       */
      public static function get_key_source_label() {
        $resolved = self::resolve_key_source();
        return $resolved !== null ? $resolved['label'] : '';
      }

      /**
       * Whether a dedicated WP_STATELESS_ENCRYPTION_KEY constant is active.
       *
       * @return bool
       */
      public static function has_dedicated_key() {
        $resolved = self::resolve_key_source();
        return $resolved !== null && $resolved['source'] === 'dedicated';
      }

      /**
       * Whether this environment has both usable wp-config.php key material and a supported AEAD cipher.
       *
       * @return bool
       */
      public static function can_encrypt() {
        if (self::get_encryption_key() === null) {
          return false;
        }
        if (function_exists('sodium_crypto_secretbox')) {
          return true;
        }
        if (function_exists('openssl_encrypt') && in_array('aes-256-gcm', openssl_get_cipher_methods(), true)) {
          return true;
        }
        return false;
      }

      /**
       * Encrypt a plaintext service account JSON string for storage in wp_options.
       *
       * Idempotent: already-encrypted envelopes are returned unchanged.
       * Self-verifies roundtrip decryption before returning ciphertext.
       * Graceful fallback: if wp-config.php has no usable salt constants or no AEAD cipher is
       * available, returns the plaintext unchanged so sites are not broken.
       *
       * @param string $plaintext
       * @return string
       */
      public static function encrypt($plaintext) {
        $plaintext = (string) $plaintext;
        if ($plaintext === '' || self::is_encrypted($plaintext)) {
          return $plaintext;
        }

        $key = self::get_encryption_key();
        if ($key === null) {
          return $plaintext;
        }

        $encoded = null;

        if (function_exists('sodium_crypto_secretbox')) {
          $nonce   = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
          $box     = sodium_crypto_secretbox($plaintext, $nonce, $key);
          $encoded = self::PREFIX_SODIUM . base64_encode($nonce . $box);
        } elseif (function_exists('openssl_encrypt') && in_array('aes-256-gcm', openssl_get_cipher_methods(), true)) {
          $iv  = random_bytes(12);
          $tag = '';
          $box = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
          if ($box !== false && strlen($tag) === 16) {
            $encoded = self::PREFIX_OPENSSL . base64_encode($iv . $tag . $box);
          }
        }

        if ($encoded !== null) {
          $verify_status = null;
          if (self::decrypt($encoded, $verify_status) === $plaintext && $verify_status === 'decrypted') {
            return $encoded;
          }
        }

        return $plaintext;
      }

      /**
       * Decrypt a stored service account JSON string.
       *
       * Backward-compatible: legacy plaintext values are returned as-is with status 'plaintext'.
       * On salt rotation or missing key, returns '' with status 'decrypt_failed' or 'missing_key'
       * without mutating the stored option.
       *
       * @param mixed       $stored
       * @param string|null $status Output status: empty|plaintext|decrypted|missing_key|decrypt_failed
       * @return string
       */
      public static function decrypt($stored, &$status = null) {
        $stored = (string) $stored;
        if ($stored === '') {
          $status = 'empty';
          return '';
        }

        if (!self::is_encrypted($stored)) {
          $status = 'plaintext';
          return $stored;
        }

        $key = self::get_encryption_key();
        if ($key === null) {
          $status = 'missing_key';
          return '';
        }

        if (strpos($stored, self::PREFIX_SODIUM) === 0 && function_exists('sodium_crypto_secretbox_open')) {
          $raw = base64_decode(substr($stored, strlen(self::PREFIX_SODIUM)), true);
          if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
            $status = 'decrypt_failed';
            return '';
          }
          $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
          $box   = substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
          $plain = sodium_crypto_secretbox_open($box, $nonce, $key);
          if ($plain === false) {
            $status = 'decrypt_failed';
            return '';
          }
          $status = 'decrypted';
          return $plain;
        }

        if (strpos($stored, self::PREFIX_OPENSSL) === 0 && function_exists('openssl_decrypt')) {
          $raw = base64_decode(substr($stored, strlen(self::PREFIX_OPENSSL)), true);
          if ($raw === false || strlen($raw) <= 28) {
            $status = 'decrypt_failed';
            return '';
          }
          $iv    = substr($raw, 0, 12);
          $tag   = substr($raw, 12, 16);
          $box   = substr($raw, 28);
          $plain = openssl_decrypt($box, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
          if ($plain === false) {
            $status = 'decrypt_failed';
            return '';
          }
          $status = 'decrypted';
          return $plain;
        }

        $status = 'decrypt_failed';
        return '';
      }

      /**
       * Validate a Google Cloud Storage bucket name per GCS naming rules.
       *
       * @param string $bucket
       * @return bool
       */
      public static function is_valid_bucket_name($bucket) {
        if (!is_string($bucket) || $bucket === '') {
          return false;
        }
        $has_dot = strpos($bucket, '.') !== false;
        $max_len = $has_dot ? 222 : 63;
        $len     = strlen($bucket);
        if ($len < 3 || $len > $max_len) {
          return false;
        }
        if (!preg_match('/^[a-z0-9][a-z0-9._-]*[a-z0-9]$/', $bucket)) {
          return false;
        }
        if (strpos($bucket, '..') !== false) {
          return false;
        }
        if ($has_dot) {
          foreach (explode('.', $bucket) as $label) {
            if ($label === '' || strlen($label) > 63) {
              return false;
            }
          }
        }
        if (filter_var($bucket, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
          return false;
        }
        if (strpos($bucket, 'goog') === 0 || strpos($bucket, 'google') !== false || strpos($bucket, 'g00gle') !== false) {
          return false;
        }
        return true;
      }
    }
  }
}
