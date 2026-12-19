<?php
/**
 * VIP — the price card, after the courses, for whoever read down to here.
 *
 * Says once more what the price buys, as three ticks, then the button.
 * NO «اگه جداگونه بخری» LINE: the VIP costs more than its parts bought
 * separately (December 2026), so that comparison would argue against it.
 * zandi_vip_separate_total() is there for the day it is lower.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

$zandi_copy  = zandi_vip_page_copy();
$zandi_price = zandi_vip_price_text();
$zandi_euro  = zandi_vip_price_euro_text();
$zandi_state = zandi_vip_enrol_state();
?>

<section class="vip-section vip-section--buy" id="buy" aria-labelledby="vip-buy-title">
	<div class="container vip-section__inner">
		<div class="vip-buy">
			<?php zandi_vip_rosette( 'vip-buy__rosette' ); ?>

			<h2 class="vip-buy__eyebrow" id="vip-buy-title">
				<?php zandi_icon( 'sparkle', array( 'class' => 'vip-buy__star', 'fill' => 'currentColor', 'stroke' => 0 ) ); ?>
				<?php echo zandi_bidi( $zandi_copy['price_eyebrow'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?>
			</h2>

			<?php if ( '' !== $zandi_price && 'owned' !== $zandi_state ) : ?>
				<p class="vip-buy__price"><?php echo esc_html( $zandi_price ); ?> <span class="vip-buy__unit"><?php echo esc_html( $zandi_copy['unit'] ); ?></span></p>
				<?php if ( '' !== $zandi_euro ) : ?>
					<p class="vip-buy__alt"><?php echo esc_html( $zandi_copy['or'] ); ?> <span dir="ltr" class="latin"><?php echo esc_html( $zandi_euro ); ?></span></p>
				<?php endif; ?>
			<?php endif; ?>

			<ul class="vip-buy__list">
				<?php foreach ( zandi_vip_includes_list() as $zandi_line ) : ?>
					<li>
						<?php zandi_icon( 'check', array( 'class' => 'vip-buy__tick', 'stroke' => 2.2 ) ); ?>
						<span><?php echo zandi_bidi( $zandi_line ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?></span>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php zandi_vip_control( array( 'class' => 'vip-btn--block' ) ); ?>

			<?php if ( 'buy' === $zandi_state ) : ?>
				<p class="vip-buy__pay"><?php echo esc_html( $zandi_copy['pay'] ); ?></p>
			<?php endif; ?>
		</div>
	</div>
</section>
