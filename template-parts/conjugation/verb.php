<?php
/**
 * One verb's full conjugation.
 *
 * The verb's facts first — helper verb, participles, group — then every
 * tense, each with its Persian name, its French name and one line on when it
 * is used (the dictionary's own tense copy, zandi_dictionary_tenses()). The
 * forms are a `dir="ltr"` list, so «j’ai pris» reads left to right on a
 * right-to-left page.
 *
 * A search for a form («prends») lands here with ?from=prends, and every row
 * that form appears in is marked.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

$zandi_copy   = zandi_conjugation_copy();
$zandi_state  = zandi_conjugation_state();
$zandi_verb   = $zandi_state['verb'];
$zandi_info   = $zandi_state['info'];
$zandi_table  = (array) $zandi_state['table'];
$zandi_tenses = zandi_dictionary_tenses();
$zandi_from   = isset( $zandi_state['from'] ) ? zandi_dict_norm_fr( $zandi_state['from'] ) : '';
$zandi_layout = zandi_conjugation_layout();

$zandi_facts = array();

if ( '' !== $zandi_info['aux'] ) {
	$zandi_facts[] = array( $zandi_copy['aux'], 'auxiliaire', $zandi_info['aux'] );
}

if ( '' !== $zandi_info['pp'] ) {
	$zandi_facts[] = array( $zandi_copy['pp'], 'participe passé', $zandi_info['pp'] );
}

if ( '' !== $zandi_info['ppr'] ) {
	$zandi_facts[] = array( $zandi_copy['ppr'], 'participe présent', $zandi_info['ppr'] );
}

if ( '' !== $zandi_info['ger'] ) {
	$zandi_facts[] = array( $zandi_copy['ger'], 'gérondif', $zandi_info['ger'] );
}

/**
 * Draws one tense.
 *
 * @param string $name  Tense name.
 * @param string $level 'h2' or 'h3'.
 */
$zandi_render = function ( $name, $level = 'h2' ) use ( $zandi_table, $zandi_tenses, $zandi_from ) {
	if ( empty( $zandi_table[ $name ] ) || ! isset( $zandi_tenses[ $name ] ) ) {
		return;
	}

	$tense = $zandi_tenses[ $name ];
	$rows  = $zandi_table[ $name ];
	?>
	<section class="conj-tense" id="<?php echo esc_attr( 'tense-' . str_replace( '_', '-', $name ) ); ?>">
		<<?php echo tag_escape( $level ); ?> class="conj-tense__title">
			<span class="conj-tense__fa"><?php echo esc_html( $tense['fa'] ); ?></span>
			<span class="conj-tense__fr" lang="fr" dir="ltr"><?php echo esc_html( $tense['fr'] ); ?></span>
		</<?php echo tag_escape( $level ); ?>>
		<p class="conj-tense__use"><?php echo esc_html( $tense['use'] ); ?></p>
		<ul class="conj-rows<?php echo count( $rows ) > 3 ? ' conj-rows--six' : ''; ?>" dir="ltr" lang="fr">
			<?php foreach ( $rows as $zandi_row ) : ?>
				<?php echo zandi_conjugation_row( $zandi_row[0], $zandi_row[1], $zandi_from ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php
};
?>
<article class="conj-verb conj-verb--<?php echo esc_attr( $zandi_layout ); ?>" data-verb="<?php echo esc_attr( $zandi_verb ); ?>">
	<header class="conj-verb__head">
		<h1 class="conj-verb__title">
			<span class="conj-verb__label"><?php echo esc_html( $zandi_copy['verb_title'] ); ?></span>
			<span class="conj-verb__word" lang="fr" dir="ltr"><?php echo esc_html( $zandi_verb ); ?></span>
		</h1>
		<button class="conj-listen" type="button" data-say="<?php echo esc_attr( $zandi_verb ); ?>" hidden>
			<?php zandi_icon( 'speaker', array( 'class' => 'conj-listen__icon' ) ); ?>
			<span class="screen-reader-text"><?php echo esc_html( $zandi_copy['listen'] ); ?></span>
		</button>
		<?php if ( $zandi_info['group'] && isset( $zandi_copy['groups'][ $zandi_info['group'] ] ) ) : ?>
			<p class="conj-verb__group"><?php echo esc_html( $zandi_copy['group'] . ' ' . $zandi_copy['groups'][ $zandi_info['group'] ] ); ?></p>
		<?php endif; ?>
	</header>

	<?php if ( $zandi_facts ) : ?>
		<dl class="conj-facts">
			<?php foreach ( $zandi_facts as $zandi_fact ) : ?>
				<div class="conj-fact<?php echo zandi_conjugation_form_matches( $zandi_fact[2], $zandi_from ) ? ' is-match' : ''; ?>">
					<dt class="conj-fact__label"><?php echo esc_html( $zandi_fact[0] ); ?> <span lang="fr" dir="ltr"><?php echo esc_html( $zandi_fact[1] ); ?></span></dt>
					<dd class="conj-fact__value" lang="fr" dir="ltr"><?php echo esc_html( $zandi_fact[2] ); ?></dd>
				</div>
			<?php endforeach; ?>
		</dl>
	<?php endif; ?>

	<?php
	$zandi_notes = array();

	if ( isset( $zandi_state['from'] ) ) {
		$zandi_notes[] = array(
			'is-match',
			sprintf( esc_html( $zandi_copy['from_note'] ), '<b lang="fr" dir="ltr">' . esc_html( $zandi_state['from'] ) . '</b>', '<b lang="fr" dir="ltr">' . esc_html( $zandi_verb ) . '</b>' ),
		);
	}

	if ( $zandi_info['agrees'] ) {
		$zandi_notes[] = array( '', zandi_bidi( $zandi_copy['agree_note'] ) );
	}

	if ( $zandi_info['impersonal'] ) {
		$zandi_notes[] = array( '', zandi_bidi( $zandi_copy['impersonal'] ) );
	}

	if ( '' !== $zandi_info['partner'] ) {
		$zandi_notes[] = array(
			'',
			esc_html( $zandi_info['reflexive'] ? $zandi_copy['partner_base'] : $zandi_copy['partner_refl'] ) . ': <a href="' . esc_url( zandi_conjugation_url( $zandi_info['partner'] ) ) . '" lang="fr" dir="ltr">' . esc_html( $zandi_info['partner'] ) . '</a>',
		);
	}
	?>
	<?php if ( $zandi_notes ) : ?>
		<ul class="conj-notes">
			<?php foreach ( $zandi_notes as $zandi_note ) : ?>
				<li class="conj-note <?php echo esc_attr( $zandi_note[0] ); ?>"><?php echo $zandi_note[1]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above. ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<?php if ( 'moods' === $zandi_layout ) : ?>
		<?php $zandi_groups = zandi_conjugation_by_mood( array_keys( $zandi_table ) ); ?>
		<nav class="conj-jump" aria-label="<?php echo esc_attr( $zandi_copy['jump_label'] ); ?>">
			<?php foreach ( array_keys( $zandi_groups ) as $zandi_mood ) : ?>
				<a class="conj-jump__link" href="#mood-<?php echo esc_attr( $zandi_mood ); ?>"><?php echo esc_html( $zandi_copy['moods'][ $zandi_mood ][0] ); ?></a>
			<?php endforeach; ?>
		</nav>

		<?php foreach ( $zandi_groups as $zandi_mood => $zandi_names ) : ?>
			<section class="conj-mood" id="mood-<?php echo esc_attr( $zandi_mood ); ?>">
				<h2 class="conj-mood__title">
					<?php echo esc_html( $zandi_copy['moods'][ $zandi_mood ][0] ); ?>
					<span lang="fr" dir="ltr"><?php echo esc_html( $zandi_copy['moods'][ $zandi_mood ][1] ); ?></span>
				</h2>
				<div class="conj-tenses">
					<?php
					foreach ( $zandi_names as $zandi_name ) {
						$zandi_render( $zandi_name, 'h3' );
					}
					?>
				</div>
			</section>
		<?php endforeach; ?>
	<?php else : ?>
		<nav class="conj-jump" aria-label="<?php echo esc_attr( $zandi_copy['jump_label'] ); ?>">
			<?php foreach ( $zandi_tenses as $zandi_name => $zandi_tense ) : ?>
				<?php if ( $zandi_tense['main'] && ! empty( $zandi_table[ $zandi_name ] ) ) : ?>
					<a class="conj-jump__link" href="#tense-<?php echo esc_attr( str_replace( '_', '-', $zandi_name ) ); ?>"><?php echo esc_html( $zandi_tense['fa'] ); ?></a>
				<?php endif; ?>
			<?php endforeach; ?>
		</nav>

		<div class="conj-tenses">
			<?php
			foreach ( $zandi_tenses as $zandi_name => $zandi_tense ) {
				if ( $zandi_tense['main'] ) {
					$zandi_render( $zandi_name );
				}
			}
			?>
		</div>

		<details class="conj-more"<?php echo $zandi_from && zandi_conjugation_from_in_more( $zandi_table, $zandi_from ) ? ' open' : ''; ?>>
			<summary>
				<span class="conj-more__title"><?php echo esc_html( $zandi_copy['more'] ); ?></span>
				<span class="conj-more__hint"><?php echo esc_html( $zandi_copy['more_hint'] ); ?></span>
			</summary>
			<div class="conj-tenses">
				<?php
				foreach ( $zandi_tenses as $zandi_name => $zandi_tense ) {
					if ( ! $zandi_tense['main'] ) {
						$zandi_render( $zandi_name );
					}
				}
				?>
			</div>
		</details>
	<?php endif; ?>
</article>
