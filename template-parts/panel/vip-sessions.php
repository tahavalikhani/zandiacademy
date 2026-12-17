<?php
/**
 * «جلسه‌های خصوصی با شیما» — the VIP's private sessions.
 *
 * Nothing on the site books them yet. The button goes to the contact page,
 * which is staffed, until the owner says how she wants them arranged; then
 * this card is where the booking goes.
 *
 * Rendered only for a VIP student whose VIP carries sessions.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

$zandi_sessions = zandi_vip_private_sessions();

if ( ! $zandi_sessions ) {
	return;
}

$zandi_copy = zandi_vip_page_copy();
?>

<section class="panel-section" id="vip-sessions" aria-labelledby="vip-sessions-title">
	<h2 class="panel-section__title" id="vip-sessions-title"><?php echo esc_html( $zandi_copy['sessions_title'] ); ?></h2>

	<div class="panel-vip-sessions">
		<p class="panel-vip-sessions__count">
			<span class="panel-vip-sessions__icon"><?php zandi_icon( 'user' ); ?></span>
			<?php echo esc_html( zandi_vip_tidy( sprintf( $zandi_copy['sessions_count'], zandi_fa_digits( (string) $zandi_sessions ), zandi_vip_session_length_text() ) ) ); ?>
		</p>

		<p class="panel-vip-sessions__body"><?php echo esc_html( $zandi_copy['sessions_body'] ); ?></p>

		<p class="panel-vip-sessions__action">
			<?php
			zandi_button(
				array(
					'label'       => $zandi_copy['sessions_cta'],
					'url'         => zandi_support_url(),
					'size'        => 'sm',
					'icon_before' => 'calendar',
				)
			);
			?>
		</p>
	</div>
</section>
