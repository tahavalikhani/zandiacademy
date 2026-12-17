<?php
/**
 * Panel greeting.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

$zandi_copy = zandi_panel_copy();
$zandi_user = $args['user'];

// display_name falls back to the login, which for a student is their phone
// number — greeting someone by their own phone number would be absurd.
$zandi_name = $zandi_user->display_name;

if ( ! $zandi_name || zandi_is_valid_phone( $zandi_name ) ) {
	$zandi_name = $zandi_user->first_name;
}
?>

<section class="panel-welcome<?php echo ! empty( $args['vip'] ) ? ' panel-welcome--vip' : ''; ?>" aria-labelledby="panel-title">
	<?php
	/*
	 * A VIP student's pill is gold and says so; it takes the red badge's place
	 * rather than sitting beside it, because two pills over one greeting is
	 * one too many.
	 */
	if ( ! empty( $args['vip'] ) ) :
		$zandi_vip_copy = zandi_vip_page_copy();
		?>
		<p class="panel-vip-badge">
			<?php zandi_icon( 'sparkle', array( 'class' => 'panel-vip-badge__star', 'fill' => 'currentColor', 'stroke' => 0 ) ); ?>
			<?php echo zandi_bidi( $zandi_vip_copy['panel_badge'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?>
		</p>
	<?php else : ?>
		<?php zandi_badge( $zandi_copy['eyebrow'], 'rouge' ); ?>
	<?php endif; ?>

	<h1 class="panel-welcome__title" id="panel-title">
		<?php
		echo $zandi_name
			? zandi_bidi( sprintf( $zandi_copy['greeting'], $zandi_name ) )
			: 'سلام';
		?>
	</h1>

	<p class="panel-welcome__lead"><?php echo esc_html( $zandi_copy['intro'] ); ?></p>

	<?php
	if ( ! empty( $args['vip'] ) ) :
		$zandi_vip_parts = zandi_vip_parts( 'digit' );
		?>
		<?php
		/*
		 * Three items, not one string joined by «·»: a middle dot beside a
		 * Persian digit reads as a zero («· ۶ ماه» looked like «۶۰ ماه» in the
		 * first render). The separator is a hairline drawn in panel.css.
		 */
		$zandi_vip_items = array_filter(
			array(
				$zandi_vip_parts['courses'],
				zandi_vip_private_sessions() ? zandi_fa_digits( (string) zandi_vip_private_sessions() ) . ' جلسه‌ی خصوصی' : '',
				$zandi_vip_parts['podcast'],
			)
		);
		?>
		<ul class="panel-vip-summary">
			<?php foreach ( $zandi_vip_items as $zandi_vip_item ) : ?>
				<li><?php echo esc_html( $zandi_vip_item ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<nav class="panel-tabs" aria-label="<?php echo esc_attr( $zandi_copy['eyebrow'] ); ?>">
		<?php foreach ( zandi_panel_nav() as $zandi_item ) : ?>
			<a href="<?php echo esc_url( $zandi_item['url'] ); ?>"><?php echo esc_html( $zandi_item['label'] ); ?></a>
		<?php endforeach; ?>
	</nav>
</section>
