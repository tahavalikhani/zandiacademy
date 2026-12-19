<?php
/**
 * VIP — the hero: what it is, four numbers, the price and the button.
 *
 * Navy with a faint gold rosette in one corner — the guilloché the brand uses
 * instead of a landmark — and gold only on the mark, the numbers and the
 * button. The owner asked for yellow because it is elegant; on navy it stays
 * elegant only while it is small.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

$zandi_copy   = zandi_vip_page_copy();
$zandi_price  = zandi_vip_price_text();
$zandi_euro   = zandi_vip_price_euro_text();
$zandi_state  = zandi_vip_enrol_state();
$zandi_notice = function_exists( 'zandi_enrol_notice' ) ? zandi_enrol_notice() : '';
?>

<section class="vip-hero" aria-labelledby="vip-title">
	<?php zandi_vip_rosette( 'vip-hero__rosette' ); ?>

	<div class="container vip-hero__inner">
		<?php
		zandi_breadcrumb(
			array(
				array(
					'label' => 'خانه',
					'url'   => home_url( '/' ),
				),
				array(
					'label' => 'دوره‌ها',
					'url'   => zandi_section_url( 'courses' ),
				),
				array( 'label' => $zandi_copy['crumb'] ),
			)
		);
		?>

		<p class="vip-mark" aria-hidden="true">
			<?php zandi_icon( 'sparkle', array( 'class' => 'vip-mark__star', 'fill' => 'currentColor', 'stroke' => 0 ) ); ?>
			<span class="vip-mark__word" dir="ltr">VIP</span>
		</p>

		<h1 class="vip-hero__title" id="vip-title"><?php echo esc_html( zandi_vip_headline() ); ?></h1>

		<p class="vip-hero__lead"><?php echo zandi_bidi( zandi_vip_lead() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?></p>

		<ul class="vip-stats">
			<?php foreach ( zandi_vip_stats() as $zandi_stat ) : ?>
				<li class="vip-stats__item">
					<span class="vip-stats__value"><?php echo esc_html( $zandi_stat['value'] ); ?></span>
					<span class="vip-stats__label"><?php echo esc_html( $zandi_stat['label'] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>

		<div class="vip-hero__buy">
			<?php if ( '' !== $zandi_price && 'owned' !== $zandi_state ) : ?>
				<p class="vip-hero__price">
					<span class="vip-hero__price-label"><?php echo esc_html( $zandi_copy['price_label'] ); ?></span>
					<span class="vip-hero__price-value"><?php echo esc_html( $zandi_price ); ?> <span class="vip-hero__unit"><?php echo esc_html( $zandi_copy['unit'] ); ?></span></span>
				</p>
				<?php if ( '' !== $zandi_euro ) : ?>
					<p class="vip-hero__alt"><?php echo esc_html( $zandi_copy['or'] ); ?> <span dir="ltr" class="latin"><?php echo esc_html( $zandi_euro ); ?></span></p>
				<?php endif; ?>
			<?php endif; ?>

			<?php if ( 'owned' === $zandi_state ) : ?>
				<p class="vip-hero__owned"><?php echo zandi_bidi( $zandi_copy['owned_note'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?></p>
			<?php endif; ?>

			<?php
			/*
			 * A bounced purchase lands here — zandi_vip_enrol_back() — and
			 * says what happened above the button, the way a course page does.
			 * The notice takes the #enrol id when there is one, so the
			 * redirect's anchor lands on the explanation, not the button.
			 */
			if ( '' !== $zandi_notice ) :
				?>
				<p class="vip-note" role="status" id="enrol"><?php echo esc_html( $zandi_notice ); ?></p>
				<?php
			endif;

			zandi_vip_control(
				array(
					'id'    => '' === $zandi_notice ? 'enrol' : '',
					'class' => 'vip-btn--block',
				)
			);
			?>
		</div>
	</div>
</section>
