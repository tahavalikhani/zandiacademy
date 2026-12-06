<?php
/**
 * The homepage hero's three ways in.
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

echo "\n— Three ways in —\n";
check_true( 'renders without a notice or warning', true );
check_true( 'exactly three buttons', 3 === count( $links[1] ) );
check_true( 'the first goes to the A1 course', isset( $links[1][0] ) && zandi_course_url( 'a1' ) === $links[1][0] );
check_true( 'the second to the catalogue', isset( $links[1][1] ) && zandi_section_url( 'courses' ) === $links[1][1] );
check_true( 'the third to the placement test', isset( $links[1][2] ) && zandi_placement_url() === $links[1][2] );
check_true( 'the beginners\' button carries the owner\'s words', false !== strpos( $actions, 'شروع زبان فرانسه (از صفر)' ) );
check_true( 'so does the catalogue\'s', false !== strpos( $actions, 'قبلا زبان فرانسه خوندم' ) );
check_true( 'and the test\'s', false !== strpos( $actions, 'تعیین سطح رایگان' ) );
check_true( 'the old «روش تدریسم رو ببین» is gone', false === strpos( $actions, 'روش تدریس' ) );

echo "\n— The level range reads in order —\n";
check_true( '«A2 - B1» is one left-to-right island, so it never reads «B1 - A2»', false !== strpos( $actions, '<span dir="ltr" class="latin-run">A2 - B1</span>' ) );

echo "\n— The test's tile: green, with a dot and nothing under it —\n";
$test = substr( $actions, strrpos( $actions, '<a ' ) );
check_true( 'the test is the green tile', false !== strpos( $test, 'btn--emerald btn--tile' ) );
check_true( 'and the only one', 1 === substr_count( $actions, 'btn--emerald' ) );
check_true( 'only the test carries a dot', 1 === substr_count( $actions, 'btn__dot' ) && false !== strpos( $test, 'btn__dot' ) );
check_true( 'no second line under it — the owner took «۳۰ سوال، حدود ۱۲ دقیقه» off', false === strpos( $test, 'btn__note' ) && false === strpos( $actions, 'دقیقه' ) );

echo "\n— Layout —\n";
$css = file_get_contents( $theme . '/style.css' );
check_true( 'the tiles are in style.css\'s text-align restore list', (bool) preg_match( '/:is\([^{]*\.btn--tile,/s', $css ) );
check_true( 'the green dot overrides the red one', false !== strpos( $css, ".btn--emerald .btn__dot {\n\tbackground: var(--success);" ) );

echo "\n" . $pass . ' passed, ' . $fail . " failed\n";
exit( $fail ? 1 : 0 );
