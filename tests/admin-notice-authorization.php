<?php
/**
 * Live authorization regression checks for admin notice AJAX handlers.
 *
 * Run in a WordPress container with WP_STATELESS_TEST_HOST set:
 * wp eval-file tests/admin-notice-authorization.php
 */

$host = getenv( 'WP_STATELESS_TEST_HOST' );
$origin = getenv( 'WP_STATELESS_TEST_ORIGIN' ) ?: 'http://127.0.0.1';

if ( empty( $host ) ) {
  throw new \RuntimeException( 'WP_STATELESS_TEST_HOST must name the WordPress site being tested.' );
}

$users = array();
$probe_option = 'dismissed_stateless_authz_' . wp_generate_password( 10, false, false );
$original_modules = get_option( 'stateless-modules', null );
$original_migrations_notify = get_option( 'sm_migrations_notify', null );
$results = array();

function stateless_authz_cookies( $response ) {
  $cookies = array();
  foreach ( $response['cookies'] as $cookie ) {
    $cookies[ $cookie->name ] = $cookie->value;
  }
  return $cookies;
}

function stateless_authz_request( $cookies, $path, $host, $origin, $body = null ) {
  $args = array(
    'timeout' => 20,
    'redirection' => 0,
    'headers' => array( 'Host' => $host, 'X-Forwarded-Proto' => 'https' ),
    'cookies' => $cookies,
  );

  if ( $body !== null ) {
    $args['body'] = $body;
    $response = wp_remote_post( $origin . $path, $args );
  }
  else {
    $response = wp_remote_get( $origin . $path, $args );
  }

  if ( is_wp_error( $response ) ) {
    throw new \RuntimeException( $response->get_error_message() );
  }

  return $response;
}

function stateless_authz_context( $user, $host, $origin ) {
  $login_page = stateless_authz_request( array(), '/wp-login.php', $host, $origin );
  $response = stateless_authz_request( stateless_authz_cookies( $login_page ), '/wp-login.php', $host, $origin, array(
    'log' => get_userdata( $user['id'] )->user_login,
    'pwd' => $user['password'],
    'wp-submit' => 'Log In',
    'redirect_to' => admin_url( 'profile.php' ),
    'testcookie' => 1,
  ) );
  $cookies = stateless_authz_cookies( $response );
  $authenticated = false;
  foreach ( array_keys( $cookies ) as $name ) {
    if ( strpos( $name, 'wordpress_logged_in_' ) === 0 ) {
      $authenticated = true;
    }
  }

  if ( ! $authenticated ) {
    throw new \RuntimeException( 'The disposable account could not log in through wp-login.php.' );
  }

  $response = stateless_authz_request( $cookies, '/wp-admin/profile.php', $host, $origin );
  $status = wp_remote_retrieve_response_code( $response );
  $html = wp_remote_retrieve_body( $response );

  if ( $status !== 200 ) {
    $location = wp_remote_retrieve_header( $response, 'location' );
    throw new \RuntimeException( "Authenticated profile request returned HTTP {$status}" . ( $location ? " with redirect to {$location}." : '.' ) );
  }

  $nonces = array();
  if ( preg_match( '/var stateless_error_notice_vars = (\{[^}]+\});/', $html, $matches ) ) {
    $nonces = json_decode( $matches[1], true );
  }

  return array( $nonces, $cookies );
}

function stateless_authz_ajax( $context, $action, $key, $host, $origin ) {
  list( $nonces, $cookies ) = $context;
  $nonce_key = $action === 'stateless_notice_dismiss' ? 'dismiss_nonce' : 'enable_action_nonce';
  if ( empty( $nonces[ $nonce_key ] ) ) {
    throw new \RuntimeException( "The {$nonce_key} nonce was not localized on the admin page." );
  }

  $response = stateless_authz_request( $cookies, '/wp-admin/admin-ajax.php', $host, $origin, array(
    'action' => $action,
    'key' => $key,
    '_ajax_nonce' => $nonces[ $nonce_key ],
  ) );

  return array(
    'status' => wp_remote_retrieve_response_code( $response ),
    'data' => json_decode( wp_remote_retrieve_body( $response ), true ),
  );
}

function stateless_authz_blocked( $result ) {
  return $result['status'] === 403 && isset( $result['data']['success'] ) && $result['data']['success'] === false;
}

function stateless_authz_succeeded( $result ) {
  return $result['status'] === 200 && isset( $result['data']['success'] ) && in_array( $result['data']['success'], array( '1', 1, true ), true );
}

try {
  $test_modules = is_array( $original_modules ) ? $original_modules : array();
  $test_modules['ewww'] = 'false';
  update_option( 'stateless-modules', $test_modules );

  foreach ( array( 'subscriber', 'administrator' ) as $role ) {
    $login = 'stateless_authz_' . $role . '_' . wp_generate_password( 10, false, false );
    $password = wp_generate_password( 32 );
    $user_id = wp_insert_user( array(
      'user_login' => $login,
      'user_email' => $login . '@example.invalid',
      'user_pass' => $password,
      'role' => $role,
    ) );

    if ( is_wp_error( $user_id ) ) {
      throw new \RuntimeException( $user_id->get_error_message() );
    }

    $users[] = array( 'id' => $user_id, 'password' => $password );
  }

  $subscriber_context = stateless_authz_context( $users[0], $host, $origin );
  $administrator_context = stateless_authz_context( $users[1], $host, $origin );

  $results['subscriber nonces not localized'] = array(
    'passed' => empty( $subscriber_context[0] ),
  );

  // Also test defense-in-depth: even if a Subscriber somehow obtained valid nonces for their session,
  // both AJAX handlers must still reject them with HTTP 403.
  $session_token = '';
  foreach ( $subscriber_context[1] as $cookie_name => $cookie_val ) {
    if ( strpos( $cookie_name, 'wordpress_logged_in_' ) === 0 ) {
      $parts = explode( '|', urldecode( $cookie_val ) );
      if ( isset( $parts[2] ) ) {
        $session_token = $parts[2];
      }
    }
  }
  $prev_user_id = get_current_user_id();
  wp_set_current_user( $users[0]['id'] );
  $sub_action_nonce = function( $action ) use ( $users, $session_token ) {
    $i = wp_nonce_tick( $action );
    return substr( wp_hash( $i . '|' . $action . '|' . $users[0]['id'] . '|' . $session_token, 'nonce' ), -12, 10 );
  };
  $subscriber_forged_context = array(
    array(
      'dismiss_nonce' => $sub_action_nonce( 'stateless_notice_dismiss' ),
      'enable_action_nonce' => $sub_action_nonce( 'stateless_enable_notice_button_action' ),
    ),
    $subscriber_context[1],
  );
  wp_set_current_user( $prev_user_id );

  $checks = array(
    'subscriber dismissal blocked' => array( $subscriber_forged_context, 'stateless_notice_dismiss', 'stateless_authz_blocked' ),
    'subscriber module change blocked' => array( $subscriber_forged_context, 'stateless_enable_notice_button_action', 'stateless_authz_blocked' ),
    'administrator dismissal allowed' => array( $administrator_context, 'stateless_notice_dismiss', 'stateless_authz_succeeded' ),
    'administrator module change allowed' => array( $administrator_context, 'stateless_enable_notice_button_action', 'stateless_authz_succeeded' ),
  );

  foreach ( $checks as $label => $check ) {
    $key = $check[1] === 'stateless_notice_dismiss' ? $probe_option : 'ewww';
    $response = stateless_authz_ajax( $check[0], $check[1], $key, $host, $origin );
    $subscriber = strpos( $label, 'subscriber' ) === 0;
    $passed = $check[2]( $response );

    if ( $check[1] === 'stateless_notice_dismiss' ) {
      wp_cache_delete( $probe_option, 'options' );
      $dismissed = get_option( $probe_option, null );
      $passed = $passed && ( $subscriber ? $dismissed === null : $dismissed !== null );
    }
    else {
      wp_cache_delete( 'stateless-modules', 'options' );
      $modules = get_option( 'stateless-modules', array() );
      $enabled = isset( $modules['ewww'] ) && $modules['ewww'] === 'true';
      $passed = $passed && ( $subscriber ? ! $enabled : $enabled );
    }

    $results[ $label ] = array( 'passed' => $passed, 'status' => $response['status'] );
  }
}
finally {
  if ( $original_modules === null ) {
    delete_option( 'stateless-modules' );
  }
  else {
    update_option( 'stateless-modules', $original_modules );
  }

  if ( $original_migrations_notify === null ) {
    delete_option( 'sm_migrations_notify' );
  }
  else {
    update_option( 'sm_migrations_notify', $original_migrations_notify );
  }

  delete_option( $probe_option );
  require_once ABSPATH . 'wp-admin/includes/user.php';
  foreach ( $users as $user ) {
    wp_delete_user( $user['id'] );
  }
}

wp_cache_delete( 'stateless-modules', 'options' );
wp_cache_delete( 'sm_migrations_notify', 'options' );
wp_cache_delete( $probe_option, 'options' );
$results['test state restored'] = array(
  'passed' => get_option( 'stateless-modules', null ) === $original_modules &&
    get_option( 'sm_migrations_notify', null ) === $original_migrations_notify &&
    get_option( $probe_option, null ) === null,
);

$failed = false;
foreach ( $results as $label => $result ) {
  $status = isset( $result['status'] ) ? ' (HTTP ' . $result['status'] . ')' : '';
  echo ( $result['passed'] ? 'PASS ' : 'FAIL ' ) . $label . $status . "\n";
  $failed = $failed || ! $result['passed'];
}

if ( $failed ) {
  exit( 1 );
}
