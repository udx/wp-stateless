<?php
/**
 * Checks for File URL Replacement in post content and meta.
 *
 * Run in WordPress with the plugin active, no requests to Google are made:
 * wp eval-file tests/file-url-replacement.php
 */

$stateless = ud_get_stateless_media();
$saved = array();
foreach ( array( 'root_dir', 'body_rewrite_types', 'bucket', 'custom_domain' ) as $key ) {
  $saved[ $key ] = $stateless->get( 'sm.' . $key );
}
$stateless->set( 'sm.body_rewrite_types', 'jpg jpeg png gif pdf' );
$stateless->set( 'sm.bucket', 'bucket' );
$stateless->set( 'sm.custom_domain', 'https://cdn.example.com' );

$host = $stateless->get_gs_host();
$local = 'https://example.com/wp-content/uploads';
$bucket = 'https://storage.googleapis.com/bucket';
$now = gmdate( 'Y/m' );
$uploads = $local . '/' . $now;
$upload_dir = function ( $data ) use ( &$uploads ) {
  $data['url'] = $uploads;
  return $data;
};
add_filter( 'upload_dir', $upload_dir, 100 );

$by_month = '/%date_year/date_month%/';

// what is checked, bucket folder, upload URL, content, expected content
$checks = array(
  array( 'image of this month', $by_month, "$local/$now", "<img src=\"$local/$now/a.jpg\">", "<img src=\"$host/$now/a.jpg\">" ),
  array( 'image of an earlier month', $by_month, "$local/$now", "<img src=\"$local/2019/03/a.jpg\">", "<img src=\"$host/2019/03/a.jpg\">" ),
  array( 'link to a PDF of an earlier month', $by_month, "$local/$now", "<a href='$local/2019/03/a.pdf'>a</a>", "<a href='$host/2019/03/a.pdf'>a</a>" ),
  array( 'two months in one post', $by_month, "$local/$now", "<img src=\"$local/2019/03/a.jpg\"><img src=\"$local/2020/11/b.png\">", "<img src=\"$host/2019/03/a.jpg\"><img src=\"$host/2020/11/b.png\">" ),
  array( 'site time already in the next month', $by_month, "$local/2099/01", "<img src=\"$local/2099/01/a.jpg\">", "<img src=\"$host/2099/01/a.jpg\">" ),
  array( 'folder before the month', '/media/%date_year/date_month%/', "$local/$now", "<img src=\"$local/2019/03/a.jpg\">", "<img src=\"$host/media/2019/03/a.jpg\">" ),
  array( 'bucket folder without months', '/media/', "$local/$now", "<img src=\"$local/2019/03/a.jpg\">", "<img src=\"$host/media/a.jpg\">" ),
  array( 'no month folders at all', '', $local, "<img src=\"$local/a.jpg\">", "<img src=\"$host/a.jpg\">" ),
  array( 'Stateless mode with a custom domain', $by_month, "$bucket/$now", "<img src=\"$bucket/2019/03/a.jpg\">", "<img src=\"$host/2019/03/a.jpg\">" ),
  array( 'this month in a fixed folder too', "/archive/$now$by_month", "$local/$now", "<img src=\"$local/2019/03/a.jpg\">", "<img src=\"$host/archive/$now/2019/03/a.jpg\">" ),
  array( 'fixed date after the month, Stateless mode', '/%date_year/date_month%/2020/11/', "$bucket/$now/2020/11", "<img src=\"$bucket/2019/03/2020/11/a.jpg\">", "<img src=\"$host/2019/03/2020/11/a.jpg\">" ),
  array( 'PDF preview of the File block (#800)', '/uploads/', "$bucket/uploads", "<object data=\"$bucket/uploads/a.pdf\" type=\"application/pdf\"></object>", "<object data=\"$host/uploads/a.pdf\" type=\"application/pdf\"></object>" ),
  array( 'poster of the Video block', $by_month, "$local/$now", "<video poster=\"$local/$now/a.jpg\" src=\"$local/$now/a.mp4\"></video>", "<video poster=\"$host/$now/a.jpg\" src=\"$local/$now/a.mp4\"></video>" ),
  array( 'image next to a file type that is not replaced', $by_month, "$local/$now", "<a href=\"$local/$now/a.webp\"><img src=\"$local/$now/a.jpg\"></a>", "<a href=\"$local/$now/a.webp\"><img src=\"$host/$now/a.jpg\"></a>" ),
  array( 'other folders in uploads', $by_month, "$local/$now", "<img src=\"$local/plugin/a.jpg\">", "<img src=\"$local/plugin/a.jpg\">" ),
  array( 'other sites', $by_month, "$local/$now", '<img src="https://example.org/2019/03/a.jpg">', '<img src="https://example.org/2019/03/a.jpg">' ),
);

$failed = 0;
$report = function ( $name, $actual, $expected ) use ( &$failed ) {
  $ok = $actual === $expected;
  $failed += $ok ? 0 : 1;
  echo ( $ok ? 'ok    ' : 'FAIL  ' ) . $name . "\n" . ( $ok ? '' : '      got ' . json_encode( $actual, JSON_UNESCAPED_SLASHES ) . "\n" );
};

foreach ( $checks as $check ) {
  list( $name, $root_dir, $uploads, $content, $expected ) = $check;
  $stateless->set( 'sm.root_dir', $root_dir );
  $report( $name, $stateless->the_content_filter( $content ), $expected );
}

$stateless->set( 'sm.root_dir', $by_month );
$uploads = "$local/$now";
$report(
  'meta, nested',
  $stateless->convert_to_gs_link( array( 'files' => array( "$local/2019/03/a.pdf", "$local/$now/b.jpg", "$local/$now/c.webp" ) ), true ),
  array( 'files' => array( "$host/2019/03/a.pdf", "$host/$now/b.jpg", "$local/$now/c.webp" ) )
);

remove_filter( 'upload_dir', $upload_dir, 100 );
foreach ( $saved as $key => $value ) {
  $stateless->set( 'sm.' . $key, $value );
}

if ( $failed ) {
  throw new \RuntimeException( $failed . ' checks failed.' );
}
