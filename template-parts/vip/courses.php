<?php
/**
 * VIP — the courses it opens, in their two families, each linking to its page.
 *
 * Quiet on purpose: the owner asked that the course links «shouldn't be too
 * bold». A card says what the course is in one line and gives its facts, and
 * the link is an underlined «جزئیات دوره», not a button competing with the
 * one that buys the VIP. Every line is the catalogue's own — inc/courses.php.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

$zandi_copy   = zandi_vip_page_copy();
$zandi_groups = zandi_vip_course_groups();

if ( ! $zandi_groups ) {
	return;
}
?>

<section class="vip-section" aria-labelledby="vip-courses-title">
	<div class="container vip-section__inner">
		<div class="vip-heading">
			<p class="vip-eyebrow"><?php echo zandi_bidi( $zandi_copy['courses_eyebrow'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?></p>
			<h2 class="vip-heading__title" id="vip-courses-title">
				<?php
				echo esc_html(
					count( $zandi_groups ) > 1
						? sprintf( $zandi_copy['courses_title'], zandi_vip_count_word( count( zandi_vip_courses() ) ) )
						: zandi_vip_count_word( count( zandi_vip_courses() ) ) . ' دوره'
				);
				?>
			</h2>
		</div>

		<?php foreach ( $zandi_groups as $zandi_family => $zandi_group ) : ?>
			<div class="vip-family vip-family--<?php echo esc_attr( $zandi_family ); ?>">
				<div class="vip-family__head">
					<h3 class="vip-family__title"><?php echo esc_html( $zandi_group['title'] ); ?></h3>
					<p class="vip-family__note"><?php echo esc_html( $zandi_group['note'] ); ?></p>
				</div>

				<ul class="vip-courses">
					<?php foreach ( $zandi_group['courses'] as $zandi_course ) : ?>
						<li class="vip-course">
							<?php if ( '' !== $zandi_course['level'] ) : ?>
								<span class="vip-course__code" dir="ltr" aria-hidden="true"><?php echo esc_html( $zandi_course['level'] ); ?></span>
							<?php endif; ?>
							<div class="vip-course__text">
								<h4 class="vip-course__name"><?php echo zandi_bidi( $zandi_course['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?></h4>
								<p class="vip-course__line"><?php echo zandi_bidi( $zandi_course['line'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?></p>
								<?php if ( '' !== $zandi_course['meta'] ) : ?>
									<p class="vip-course__meta"><?php echo zandi_bidi( $zandi_course['meta'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?></p>
								<?php endif; ?>
								<a class="vip-course__more" href="<?php echo esc_url( $zandi_course['url'] ); ?>">
									<?php echo esc_html( $zandi_copy['course_more'] ); ?>
									<span class="screen-reader-text"><?php echo esc_html( ' — ' . $zandi_course['name'] ); ?></span>
									<?php zandi_icon( zandi_chevron_forward(), array( 'class' => 'vip-course__chev' ) ); ?>
								</a>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endforeach; ?>
	</div>
</section>
