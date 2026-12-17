<?php
/**
 * VIP — «بعد از خرید»: what happens once it is paid for.
 *
 * Numbered by the list itself, in Persian — `list-style-type: persian` is
 * the one place a counter could otherwise leak Latin digits into the page.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

$zandi_copy  = zandi_vip_page_copy();
$zandi_steps = zandi_vip_steps();
?>

<section class="vip-section" aria-labelledby="vip-steps-title">
	<div class="container vip-section__inner">
		<div class="vip-heading">
			<p class="vip-eyebrow"><?php echo esc_html( $zandi_copy['steps_eyebrow'] ); ?></p>
			<h2 class="vip-heading__title" id="vip-steps-title"><?php echo esc_html( sprintf( $zandi_copy['steps_title'], zandi_vip_count_word( count( $zandi_steps ) ) ) ); ?></h2>
		</div>

		<ol class="vip-steps">
			<?php foreach ( $zandi_steps as $zandi_step ) : ?>
				<li class="vip-steps__item">
					<?php
					if ( ! empty( $zandi_step['url'] ) ) {
						// The text holds a %s where the link goes; the rest is escaped.
						$zandi_bits = explode( '%s', $zandi_step['text'], 2 );
						echo zandi_bidi( $zandi_bits[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi().
						printf( '<a href="%1$s">%2$s</a>', esc_url( $zandi_step['url'] ), esc_html( $zandi_step['link'] ) );
						echo isset( $zandi_bits[1] ) ? zandi_bidi( $zandi_bits[1] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi().
					} else {
						echo zandi_bidi( $zandi_step['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi().
					}
					?>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>
