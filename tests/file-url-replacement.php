<?php
/**
 * Checks for File URL Replacement in post content.
 *
 * Run on a single site with the plugin active, the checks make no requests:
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
$local = 'https://www.example.com/wp-content/uploads';
$bucket = 'https://storage.googleapis.com/bucket';
$now = gmdate( 'Y/m' );
$uploads = $local . '/' . $now;
$upload_dir = function ( $data ) use ( &$uploads, $local ) {
  $data['url'] = $uploads;
  $data['subdir'] = strpos( $uploads, "$local/" ) === 0 ? substr( $uploads, strlen( $local ) ) : '';
  $data['path'] = get_temp_dir(); // wp_upload_dir() creates this folder, in Stateless mode it would be gs://
  return $data;
};
add_filter( 'upload_dir', $upload_dir, 100 );

$limit = ini_set( 'pcre.backtrack_limit', '1000000' ); // the default, for the very long address
$by_month = '/%date_year/date_month%/';

// what is checked, bucket folder, upload URL, content, expected content
$checks = array(
  array( 'image of this month', $by_month, "$local/$now", "<img src=\"$local/$now/a.jpg\">", "<img src=\"$host/$now/a.jpg\">" ),
  array( 'image of an earlier month', $by_month, "$local/$now", "<img src=\"$local/2019/03/a.jpg\">", "<img src=\"$host/2019/03/a.jpg\">" ),
  array( 'link to a PDF of an earlier month', $by_month, "$local/$now", "<a href='$local/2019/03/a.pdf'>a</a>", "<a href='$host/2019/03/a.pdf'>a</a>" ),
  array( 'two months in one post', $by_month, "$local/$now", "<img src=\"$local/2019/03/a.jpg\"><img src=\"$local/2020/11/b.png\">", "<img src=\"$host/2019/03/a.jpg\"><img src=\"$host/2020/11/b.png\">" ),
  array( 'site time already in the next month', $by_month, "$local/2099/01", "<img src=\"$local/2099/01/a.jpg\">", "<img src=\"$host/2099/01/a.jpg\">" ),
  array( 'folder before the month', '/media/%date_year/date_month%/', "$local/$now", "<img src=\"$local/2019/03/a.jpg\">", "<img src=\"$host/media/2019/03/a.jpg\">" ),
  array( 'months only in WordPress', '/media/', "$local/$now", "<img src=\"$local/$now/a.jpg\"><img src=\"$local/2019/03/a.jpg\">", "<img src=\"$host/media/a.jpg\"><img src=\"$local/2019/03/a.jpg\">" ),
  array( 'months only in the bucket folder', $by_month, $local, "<a href=\"$local/a.pdf\">a</a><object data=\"$local/a.pdf\"></object>", "<a href=\"$host/$now/a.pdf\">a</a><object data=\"$local/a.pdf\"></object>" ),
  array( 'no month folders at all', '', $local, "<img src=\"$local/a.jpg\">", "<img src=\"$host/a.jpg\">" ),
  array( 'Stateless mode with a custom domain', $by_month, "$bucket/$now", "<img src=\"$bucket/2019/03/a.jpg\">", "<img src=\"$host/2019/03/a.jpg\">" ),
  array( 'this month in a fixed folder too', "{$by_month}archive/$now/", "$local/$now", "<img src=\"$local/2019/03/a.jpg\">", "<img src=\"$host/2019/03/archive/$now/a.jpg\">" ),
  array( 'fixed date after the month, Stateless mode', '/%date_year/date_month%/2020/11/', "$bucket/$now/2020/11", "<img src=\"$bucket/2019/03/2020/11/a.jpg\">", "<img src=\"$host/2019/03/2020/11/a.jpg\">" ),
  array( 'PDF preview of the File block (#800)', '/uploads/', "$bucket/uploads", "<object data=\"$bucket/uploads/a.pdf\" type=\"application/pdf\"></object>", "<object data=\"$host/uploads/a.pdf\" type=\"application/pdf\"></object>" ),
  array( 'poster of the Video block', $by_month, "$local/$now", "<video poster=\"$local/$now/a.jpg\" src=\"$local/$now/a.mp4\"></video>", "<video poster=\"$host/$now/a.jpg\" src=\"$local/$now/a.mp4\"></video>" ),
  array( 'image next to a file type that is not replaced', $by_month, "$local/$now", "<a href=\"$local/$now/a.webp\"><img src=\"$local/$now/a.jpg\"></a>", "<a href=\"$local/$now/a.webp\"><img src=\"$host/$now/a.jpg\"></a>" ),
  array( 'apostrophe in the file name', $by_month, "$local/$now", "<a href=\"$local/2019/03/O'Brien.pdf\">a</a>", "<a href=\"$host/2019/03/O'Brien.pdf\">a</a>" ),
  array( 'apostrophe after something that looks like a file type', $by_month, "$local/$now", "<a href=\"$local/$now/cat.jpg's.webp\">a</a>", "<a href=\"$local/$now/cat.jpg's.webp\">a</a>" ),
  array( 'very long address', $by_month, "$local/$now", "<a href=\"$local/$now/a.jpg?c=" . str_repeat( 'v', 1000000 ) . '">a</a>', "<a href=\"$local/$now/a.jpg?c=" . str_repeat( 'v', 1000000 ) . '">a</a>' ),
  array( 'address inside another address', $by_month, "$local/$now", "<a href=\"$local/2019/03/a.jpg?src='$local/2019/03/b.jpg'&amp;page=2\">a</a>", "<a href=\"$local/2019/03/a.jpg?src='$local/2019/03/b.jpg'&amp;page=2\">a</a>" ),
  array( 'address in a link to another site', $by_month, "$local/$now", "<a href=\"https://viewer.example.org/?metadata='$local/$now/a.pdf'&amp;path=/data='$local/$now/a.pdf'\">a</a>", "<a href=\"https://viewer.example.org/?metadata='$local/$now/a.pdf'&amp;path=/data='$local/$now/a.pdf'\">a</a>" ),
  array( 'data and poster in a text', $by_month, "$local/$now", "<span title=\"data='$local/$now/a.pdf'\"></span><code>const poster=\"$local/$now/a.jpg\";</code><video-js poster=\"$local/$now/a.jpg\">", "<span title=\"data='$local/$now/a.pdf'\"></span><code>const poster=\"$local/$now/a.jpg\";</code><video-js poster=\"$local/$now/a.jpg\">" ),
  array( 'data and poster after another attribute', $by_month, "$local/$now", "<object title=\"1 > 0, data='$local/$now/a.pdf'\" data=\"$local/2019/03/a.pdf\"></object><video controls\n poster='$local/2019/03/a.jpg'>", "<object title=\"1 > 0, data='$local/$now/a.pdf'\" data=\"$host/2019/03/a.pdf\"></object><video controls\n poster='$host/2019/03/a.jpg'>" ),
  array( 'other folders in uploads', $by_month, "$local/$now", "<img src=\"$local/plugin/a.jpg\">", "<img src=\"$local/plugin/a.jpg\">" ),
  array( 'fixed upload folder that looks like a month', $by_month, 'https://www.example.com/files/2020/11', '<img src="https://www.example.com/files/2019/03/a.jpg">', '<img src="https://www.example.com/files/2019/03/a.jpg">' ),
  array( 'other sites', $by_month, "$local/$now", '<img src="https://www-example.com/wp-content/uploads/2019/03/a.jpg">', '<img src="https://www-example.com/wp-content/uploads/2019/03/a.jpg">' ),
);

$failed = 0;
foreach ( $checks as $check ) {
  list( $name, $root_dir, $uploads, $content, $expected ) = $check;
  $stateless->set( 'sm.root_dir', $root_dir );
  $actual = $stateless->the_content_filter( $content );
  $failed += $actual === $expected ? 0 : 1;
  echo $actual === $expected ? "ok    $name\n" : "FAIL  $name\n      got $actual\n";
}

ini_set( 'pcre.backtrack_limit', $limit );
remove_filter( 'upload_dir', $upload_dir, 100 );
foreach ( $saved as $key => $value ) {
  $stateless->set( 'sm.' . $key, $value );
}

if ( $failed ) {
  throw new \RuntimeException( $failed . ' checks failed.' );
}
