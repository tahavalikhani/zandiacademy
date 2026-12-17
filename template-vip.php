<?php
/**
 * VIP — /vip/
 *
 * Section ordering only. The offer, the counts and every string live in
 * inc/vip.php.
 *
 * Short on purpose — the owner's brief (17 December 2026): not long like a
 * course page; say what it opens, link each course for its details, and say
 * it clearly enough that nobody is confused. The price and the button are in
 * the hero and again after the courses, for somebody who read down to them.
 *
 * No `.reveal` anywhere: the hero is above the fold, and the rest is the
 * explanation the owner asked for, which must not wait on a script.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<main id="main" class="vip-page">
	<?php
	get_template_part( 'template-parts/vip/hero' );
	get_template_part( 'template-parts/vip/what' );
	get_template_part( 'template-parts/vip/courses' );
	get_template_part( 'template-parts/vip/buy' );
	get_template_part( 'template-parts/vip/steps' );
	get_template_part( 'template-parts/vip/faq' );
	?>
</main>

<?php
get_footer();
