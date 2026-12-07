<?php
/**
 * The tool's front page under the search box: how many verbs, and two short
 * lists to start from.
 *
 * Both lists are chosen by tools/conjugation/build.py from how often each verb
 * occurs in Tatoeba's French sentences, not picked by hand, so they stay true
 * when the data is rebuilt.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

$zandi_copy  = zandi_conjugation_copy();
$zandi_meta  = zandi_conj_read( 'meta' );
$zandi_lists = array(
	'common'    => $zandi_copy['common_title'],
	'reflexive' => $zandi_copy['reflexive_title'],
);
?>
<div class="conj-home">
	<?php if ( ! empty( $zandi_meta['counts']['verbs'] ) ) : ?>
		<p class="conj-home__stats"><?php echo esc_html( sprintf( $zandi_copy['stats'], zandi_fa_number( (int) $zandi_meta['counts']['verbs'] ) ) ); ?></p>
	<?php endif; ?>

	<?php foreach ( $zandi_lists as $zandi_key => $zandi_title ) : ?>
		<?php if ( ! empty( $zandi_meta[ $zandi_key ] ) ) : ?>
			<section class="conj-section">
				<h2 class="conj-section__title"><?php echo esc_html( $zandi_title ); ?></h2>
				<ul class="conj-chips">
					<?php foreach ( $zandi_meta[ $zandi_key ] as $zandi_verb ) : ?>
						<li><a class="conj-chip" href="<?php echo esc_url( zandi_conjugation_url( $zandi_verb ) ); ?>" lang="fr" dir="ltr"><?php echo esc_html( $zandi_verb ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>
	<?php endforeach; ?>
</div>
