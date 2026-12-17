<?php
/**
 * The student panel — /panel/
 *
 * Section ordering only. Access is enforced in inc/auth.php on
 * `template_redirect`, which has already bounced anyone signed out to /login/
 * by the time this file runs.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

$zandi_user = wp_get_current_user();

if ( ! $zandi_user->exists() ) {
	return;
}

/*
 * Asked once for the whole page. A VIP student — inc/vip.php — sees the quiet
 * gold version the owner chose (option B, 17 December 2026): a «عضو VIP» pill,
 * ONE key for all five courses, the courses as tiles and a card for the
 * private sessions. Everybody else sees the panel exactly as before.
 */
$args = array(
	'user' => $zandi_user,
	'vip'  => function_exists( 'zandi_student_is_vip' ) && zandi_student_is_vip( $zandi_user->ID ),
);

get_header();
?>

<main id="main">
	<div class="container">
		<?php
		get_template_part( 'template-parts/panel/welcome', null, $args );

		// The VIP's key and its private sessions: nothing for anybody else.
		if ( $args['vip'] ) {
			get_template_part( 'template-parts/panel/vip-key', null, $args );
		}

		get_template_part( 'template-parts/panel/courses', null, $args );

		if ( $args['vip'] ) {
			get_template_part( 'template-parts/panel/vip-sessions', null, $args );
		}

		// Renders nothing until the student has actually sat the placement test.
		get_template_part( 'template-parts/panel/placement', null, $args );

		/*
		 * Renders nothing for a student with no podcast subscription. It sits
		 * above support because a subscription that has lapsed, or one that is
		 * paid for but not yet connected to Telegram, is something to act on —
		 * and the connect step is the one nobody expects.
		 */
		get_template_part( 'template-parts/panel/podcast', null, $args );

		/*
		 * Support sits above the interview note and the account details on
		 * purpose. With enrolment not yet wired, this is often the only section
		 * on the page with something to act on — and the tab row in
		 * welcome.php is built to this order. See zandi_panel_nav().
		 */
		get_template_part( 'template-parts/panel/support', null, $args );

		get_template_part( 'template-parts/panel/interview', null, $args );
		get_template_part( 'template-parts/panel/profile', null, $args );
		?>
	</div>
</main>

<?php
get_footer();
