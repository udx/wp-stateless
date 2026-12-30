<?php

if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

class SM_CLI {

  /**
   * Launch an external WP-CLI command using WP-CLI's native launcher.
   *
   * @param string $command Command to call
   * @param bool   $exit_on_error Whether to exit if the command returns an error status
   * @param bool   $return_detailed Whether to return an exit status (default) or detailed execution results
   *
   * @return int|object The command exit status, or a ProcessRun instance
   */
  public static function launch( $command, $exit_on_error = true, $return_detailed = false ) {
    if ( class_exists( '\WP_CLI' ) ) {
      return \WP_CLI::launch( $command, $exit_on_error, $return_detailed );
    }

    return 1;
  }

}
