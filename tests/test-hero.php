<?php
/**
 * The homepage hero's two ways in.
 *
 * COMMAND LINE ONLY. The theme directory is served over HTTP, so every file in
 * it has to assume a stranger can request it. `php tests/test-hero.php` runs it;
 * a browser gets nothing.
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

require __DIR__ . '/wp-stub.php';

set_error_handler(
	function ( $no, $str, $file, $line ) {
		throw new ErrorException( $str . ' — ' . basename( $file ) . ':' . $line, 0, $no, $file, $line );
	}
);

$GLOBALS['stub_logged_in'] = false;
$GLOBALS['stub_is_admin']  = false;

function is_front_page() { return true; }
function zandi_asset_uri( $p ) { return get_theme_file_uri( $p ); }

$theme = ZANDI_THEME;
require $theme . '/inc/icons.php';
require $theme . '/inc/courses.php';
require $theme . '/inc/template-tags.php';
require $theme . '/inc/content.php';
require $theme . '/inc/placement.php';

$pass = 0;
$fail = 0;

function check_true( $label, $got ) {
	global $pass, $fail;
	if ( $got ) { ++$pass; echo "  ok   $label\n"; return; }
	++$fail; echo "  FAIL $label\n";
}

$hero = zandi_hero();

ob_start();
include $theme . '/template-parts/home/hero.php';
$html = ob_get_clean();

preg_match( '#<div class="hero__actions">(.*?)</div>#s', $html, $m );
$actions = isset( $m[1] ) ? $m[1] : '';

preg_match_all( '#<a href="([^"]+)"#', $actions, $links );

echo "\n— Two ways in —\n";
check_true( 'renders without a notice or warning', true );
check_true( 'exactly two buttons', 2 === count( $links[1] ) );
check_true( 'the first goes to the A1 course', isset( $links[1][0] ) && zandi_course_url( 'a1' ) === $links[1][0] );
check_true( 'the second to the placement test — the owner, 17 December 2026', isset( $links[1][1] ) && zandi_placement_url() === $links[1][1] );
check_true( 'to its intro, not straight into the questions', isset( $links[1][1] ) && false === strpos( $links[1][1], 'start=' ) );
check_true( 'the beginners\' button carries the owner\'s words', false !== strpos( $actions, '>شروع زبان فرانسه (از صفر)<' ) );
check_true( 'the second carries hers, and nothing after them — «A2 - B1» was taken off', false !== strpos( $actions, '>قبلا زبان فرانسه خوندم</a>' ) );
check_true( 'no level codes anywhere in the buttons', ! preg_match( '/\b[ABC][12]\b/', $actions ) );
check_true( 'still no third button to the test, and no «تعیین سطح» label — tried on 6 December and taken off', 1 === substr_count( $actions, zandi_placement_url() ) && false === strpos( $actions, 'تعیین سطح' ) );
check_true( 'the old «روش تدریسم رو ببین» is gone', false === strpos( $actions, 'روش تدریس' ) );
check_true( 'the start button is the filled one, with the arrow', (bool) preg_match( '#<a href="[^"]+/courses/a1/" class="btn btn--primary btn--lg[^"]*">[^<]+<svg#', $actions ) );
check_true( 'the other is the outlined one', false !== strpos( $actions, 'class="btn btn--secondary btn--lg' ) );

echo "\n" . $pass . ' passed, ' . $fail . " failed\n";
exit( $fail ? 1 : 0 );
