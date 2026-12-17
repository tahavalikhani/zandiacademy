<?php
/**
 * «کلید VIP» — the one key that opens every course in the VIP.
 *
 * ONCE, NOT FIVE TIMES. Without this card a VIP student would see the same
 * forty-character key printed on five course cards and wonder whether they are
 * five keys. It is the licence block the course cards use — the same classes,
 * so theme.js finds the key and reveals the copy button the same way — in a
 * white card with a gold hairline: option B, the quiet one.
 *
 * Rendered only for a VIP student; template-dashboard.php asks.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

$zandi_copy    = zandi_vip_page_copy();
$zandi_user_id = $args['user']->ID;
$zandi_vip_lic = zandi_vip_licence( $zandi_user_id );
$zandi_licence = $zandi_vip_lic['code'];
$zandi_player  = $zandi_vip_lic['download'];
$zandi_count   = zandi_vip_count_word( count( zandi_vip_courses() ) );
?>

<section class="panel-section" id="vip-key" aria-labelledby="vip-key-title">
	<h2 class="panel-section__title" id="vip-key-title"><?php echo zandi_bidi( $zandi_copy['key_title'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?></h2>

	<div class="panel-vip-key">
		<?php if ( '' !== $zandi_licence ) : ?>
			<div class="panel-licence panel-licence--vip">
				<div class="panel-licence__head">
					<span class="panel-licence__label">
						<?php zandi_icon( 'key', array( 'class' => 'panel-vip-key__icon' ) ); ?>
						<?php echo esc_html( sprintf( $zandi_copy['key_label'], $zandi_count ) ); ?>
					</span>

					<?php // Hidden until theme.js knows the browser can copy — see courses.php. ?>
					<button
						type="button"
						class="btn btn--primary btn--sm panel-licence__copy"
						aria-live="polite"
						aria-label="<?php echo esc_attr( $zandi_copy['key_sr'] ); ?>"
						hidden
					>
						<span class="panel-licence__state panel-licence__state--idle">
							<?php zandi_icon( 'clipboard', array( 'class' => 'btn__icon' ) ); ?>
							<?php echo esc_html( zandi_panel_copy()['licence_copy'] ); ?>
						</span>
						<span class="panel-licence__state panel-licence__state--done">
							<?php zandi_icon( 'check', array( 'class' => 'btn__icon' ) ); ?>
							<?php echo esc_html( zandi_panel_copy()['licence_copied'] ); ?>
						</span>
					</button>
				</div>

				<code class="panel-licence__key" dir="ltr"><?php echo esc_html( $zandi_licence ); ?></code>

				<?php if ( '' !== $zandi_player ) : ?>
					<p class="panel-vip-key__actions">
						<?php
						zandi_button(
							array(
								'label'       => $zandi_copy['key_download'],
								'url'         => $zandi_player,
								'variant'     => 'secondary',
								'size'        => 'sm',
								'icon_before' => 'download',
								'attrs'       => array( 'rel' => 'noopener' ),
							)
						);
						?>
					</p>
				<?php endif; ?>

				<div class="panel-licence__help">
					<p class="panel-licence__help-title"><?php echo esc_html( $zandi_copy['key_help'] ); ?></p>

					<ol class="panel-licence__steps">
						<?php foreach ( (array) $zandi_copy['key_steps'] as $zandi_step ) : ?>
							<li><?php echo zandi_bidi( sprintf( $zandi_step, $zandi_count ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?></li>
						<?php endforeach; ?>
					</ol>
				</div>
			</div>
		<?php else : ?>
			<?php
			/*
			 * Paid, key not issued yet — SpotPlayer makes it in the background,
			 * usually within seconds. Said plainly, for the reason courses.php
			 * gives: a blank card after paying reads as a failed purchase.
			 */
			?>
			<div class="panel-licence panel-licence--pending">
				<span class="panel-licence__label"><?php echo esc_html( $zandi_copy['key_pending'] ); ?></span>
				<p class="panel-licence__note"><?php echo zandi_bidi( $zandi_copy['key_pending_body'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?></p>
			</div>
		<?php endif; ?>
	</div>
</section>
