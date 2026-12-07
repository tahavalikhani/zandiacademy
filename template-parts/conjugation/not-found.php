<?php
/**
 * Nothing fits, several verbs fit, or the data is missing.
 *
 * A verb address that finds nothing answers 404 (zandi_conjugation_status()),
 * but the page is still the tool with its search box, not the theme's 404 —
 * somebody who mistyped one letter should be one click from the verb.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

$zandi_copy  = zandi_conjugation_copy();
$zandi_state = zandi_conjugation_state();
$zandi_query = isset( $zandi_state['query'] ) ? $zandi_state['query'] : '';
$zandi_verbs = array();

if ( 'choices' === $zandi_state['view'] ) {
	$zandi_verbs = $zandi_state['verbs'];
} elseif ( 'notfound' === $zandi_state['view'] ) {
	$zandi_verbs = zandi_conj_suggestions( $zandi_query );
}
?>
<div class="conj-none">
	<?php if ( 'unavailable' === $zandi_state['view'] ) : ?>
		<p class="conj-none__lead"><?php echo esc_html( $zandi_copy['unavailable'] ); ?></p>
	<?php else : ?>
		<h1 class="conj-none__title"><?php echo esc_html( 'choices' === $zandi_state['view'] ? $zandi_copy['choices_title'] : $zandi_copy['notfound_title'] ); ?></h1>
		<p class="conj-none__lead">
			<?php
			$zandi_template = 'choices' === $zandi_state['view'] ? $zandi_copy['choices_lead'] : ( $zandi_verbs ? $zandi_copy['notfound_lead'] : $zandi_copy['notfound_none'] );
			printf( esc_html( $zandi_template ), '<span dir="auto">' . esc_html( $zandi_query ) . '</span>' );
			?>
		</p>

		<?php if ( $zandi_verbs ) : ?>
			<ul class="conj-chips">
				<?php foreach ( $zandi_verbs as $zandi_verb ) : ?>
					<li><a class="conj-chip" href="<?php echo esc_url( zandi_conjugation_url( $zandi_verb ) ); ?>" lang="fr" dir="ltr"><?php echo esc_html( $zandi_verb ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	<?php endif; ?>
</div>
