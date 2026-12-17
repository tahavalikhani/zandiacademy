<?php
/**
 * VIP — four questions, answered in the open, and the way back to the courses.
 *
 * Plain headings and paragraphs rather than <details>: there are four, each
 * two lines long, and a closed disclosure would hide the very answer somebody
 * scrolled down for.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

$zandi_copy = zandi_vip_page_copy();
?>

<section class="vip-section vip-section--faq" aria-labelledby="vip-faq-title">
	<div class="container vip-section__inner">
		<div class="vip-heading">
			<p class="vip-eyebrow"><?php echo esc_html( $zandi_copy['faq_eyebrow'] ); ?></p>
			<h2 class="vip-heading__title" id="vip-faq-title"><?php echo esc_html( $zandi_copy['faq_title'] ); ?></h2>
		</div>

		<div class="vip-faq">
			<?php foreach ( zandi_vip_faq() as $zandi_qa ) : ?>
				<div class="vip-faq__item">
					<h3 class="vip-faq__q"><?php echo zandi_bidi( $zandi_qa['q'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?></h3>
					<p class="vip-faq__a"><?php echo zandi_bidi( $zandi_qa['a'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?></p>
				</div>
			<?php endforeach; ?>
		</div>

		<p class="vip-all">
			<a class="vip-all__link" href="<?php echo esc_url( zandi_section_url( 'courses' ) ); ?>">
				<?php echo esc_html( $zandi_copy['all_courses'] ); ?>
				<?php zandi_icon( zandi_chevron_forward(), array( 'class' => 'vip-all__chev' ) ); ?>
			</a>
		</p>
	</div>
</section>
