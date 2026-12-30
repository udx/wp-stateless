<?php

if ( ! defined( 'ABSPATH' ) ) {
  exit;
}
/** Backward-compatible entry point for callers of the former iframe wizard. */
\wpCloud\StatelessMedia\GoogleConnect::instance()->render_page();
