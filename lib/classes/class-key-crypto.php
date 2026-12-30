<?php

/**
 * At-rest encryption for stored Service Account JSON keys and bucket name validation.
 *
 * Derives a 256-bit key exclusively from wp-config.php constants (WP_STATELESS_ENCRYPTION_KEY
 * or WordPress salt constants) so database dumps alone cannot decrypt sm_key_json.
 *
 * @since 4.5.4
 */

namespace wpCloud\StatelessMedia {

  if (!class_exists('wpCloud\StatelessMedia\Key_Crypto')) {

    final class Key_Crypto {

      const PREFIX_SODIUM  = 'smenc:v1:';
      const PREFIX_OPENSSL = 'smenc:v2:';
      const KEY_CONTEXT    = 'wp-stateless-key-json-v1';

      /**
       * WordPress default placeholder salt strings that must never be treated as real entropy.
       */
      private static $placeholder_salts = array(
        'put your unique phrase here',
        '',
      );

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
       * Derive a 32-byte binary encryption key strictly from wp-config.php constants.
       *
       * Intentionally avoids wp_salt() because wp_salt() falls back to a secret_key row
       * stored in wp_options when constants are absent, which would place the decryption key
       * inside the same SQL dump being protected.
       *
       * @return string|null 32-byte raw key, or null when no wp-config.php key material exists.
       */
      public static function get_encryption_key() {
        if (defined('WP_STATELESS_ENCRYPTION_KEY') && is_string(WP_STATELESS_ENCRYPTION_KEY)) {
          $dedicated = trim(WP_STATELESS_ENCRYPTION_KEY);
          if ($dedicated !== '') {
            return hash('sha256', $dedicated . '|' . self::KEY_CONTEXT, true);
          }
        }

        $parts = array();
        foreach (array('AUTH_KEY', 'SECURE_AUTH_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT') as $const) {
          if (!defined($const)) {
            continue;
          }
          $val = constant($const);
          if (!is_string($val)) {
            continue;
          }
          $trimmed = trim($val);
          if ($trimmed === '' || in_array(strtolower($trimmed), self::$placeholder_salts, true)) {
            continue;
          }
          $parts[] = $const . ':' . $val;
        }

        if (empty($parts)) {
          return null;
        }

        return hash('sha256', implode('|', $parts) . '|' . self::KEY_CONTEXT, true);
      }

      /**
       * Whether this environment has both key material in wp-config.php and a supported cipher.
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
       * Graceful fallback: if wp-config.php has no salt constants or no cipher extension is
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

        if (function_exists('sodium_crypto_secretbox')) {
          $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
          $box   = sodium_crypto_secretbox($plaintext, $nonce, $key);
          return self::PREFIX_SODIUM . base64_encode($nonce . $box);
        }

        if (function_exists('openssl_encrypt') && in_array('aes-256-gcm', openssl_get_cipher_methods(), true)) {
          $iv  = random_bytes(12);
          $tag = '';
          $box = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
          if ($box !== false && strlen($tag) === 16) {
            return self::PREFIX_OPENSSL . base64_encode($iv . $tag . $box);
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
          if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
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
        if (!is_string($bucket)) {
          return false;
        }
        return (bool) preg_match('/^[a-z0-9][a-z0-9._-]{1,220}[a-z0-9]$/', $bucket);
      }
    }
  }
}
