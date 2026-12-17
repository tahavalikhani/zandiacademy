<?php
/**
 * VIP — «VIP یعنی چی؟»: the three things it is, one short paragraph each.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

$zandi_copy  = zandi_vip_page_copy();
$zandi_items = zandi_vip_explainers();
?>

<section class="vip-section" aria-labelledby="vip-what-title">
	<div class="container vip-section__inner">
		<div class="vip-heading">
			<p class="vip-eyebrow"><?php echo zandi_bidi( $zandi_copy['what_eyebrow'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?></p>
			<h2 class="vip-heading__title" id="vip-what-title"><?php echo esc_html( sprintf( $zandi_copy['what_title'], zandi_vip_count_word( count( $zandi_items ) ) ) ); ?></h2>
		</div>

		<ul class="vip-explain">
			<?php foreach ( $zandi_items as $zandi_item ) : ?>
				<li class="vip-explain__item">
					<span class="vip-explain__icon"><?php zandi_icon( $zandi_item['icon'] ); ?></span>
					<div class="vip-explain__text">
						<h3 class="vip-explain__title"><?php echo zandi_bidi( $zandi_item['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?></h3>
						<p class="vip-explain__body"><?php echo zandi_bidi( $zandi_item['body'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?></p>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
