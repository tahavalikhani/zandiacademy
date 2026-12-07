<?php
/**
 * The search band at the top of every conjugation page.
 *
 * A plain GET form: with scripts off it still searches, and the server
 * redirects a hit to its verb. conjugation.js adds suggestions while typing and
 * the row of French letters — both ship `hidden` and are revealed only by the
 * script that makes them work (CLAUDE.md, «A control that only works with
 * JavaScript ships hidden»).
 *
 * The suggestions come from one static file, assets/conjugation/verbs.json,
 * read by the browser straight from the web server: typing never runs PHP.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

$zandi_copy    = zandi_conjugation_copy();
$zandi_state   = zandi_conjugation_state();
$zandi_is_home = 'home' === $zandi_state['view'];
$zandi_value   = isset( $zandi_state['query'] ) ? $zandi_state['query'] : '';
$zandi_letters = array( 'é', 'è', 'ê', 'à', 'â', 'ç', 'ô', 'û', 'ù', 'î', 'ï', 'ë', 'œ' );
$zandi_trail   = array(
	array(
		'label' => 'خانه',
		'url'   => home_url( '/' ),
	),
	array(
		'label' => $zandi_copy['eyebrow'],
		'url'   => zandi_conjugation_url(),
	),
);

if ( 'verb' === $zandi_state['view'] ) {
	$zandi_trail[] = array( 'label' => $zandi_state['verb'] );
}
?>
<section class="conj-hero<?php echo $zandi_is_home ? ' conj-hero--home' : ''; ?>">
	<div class="container">
		<?php if ( $zandi_is_home ) : ?>
			<p class="conj-hero__eyebrow"><?php echo esc_html( $zandi_copy['eyebrow'] ); ?></p>
			<h1 class="conj-hero__title"><?php echo esc_html( $zandi_copy['title'] ); ?></h1>
			<p class="conj-hero__lead"><?php echo zandi_bidi( $zandi_copy['lead'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?></p>
		<?php else : ?>
			<?php zandi_breadcrumb( $zandi_trail ); ?>
		<?php endif; ?>

		<form
			class="conj-search"
			role="search"
			method="get"
			action="<?php echo esc_url( zandi_pretty_permalinks() ? zandi_conjugation_url() : home_url( '/' ) ); ?>"
			data-verbs="<?php echo esc_url( get_theme_file_uri( 'assets/conjugation/verbs.json' ) . '?ver=' . rawurlencode( zandi_conjugation_data_version() ) ); ?>"
			data-verb-url="<?php echo esc_url( zandi_conjugation_url( '__VERB__' ) ); ?>"
		>
			<?php if ( ! zandi_pretty_permalinks() ) : ?>
				<input type="hidden" name="zandi_conjugation" value="1">
			<?php endif; ?>

			<label class="conj-search__label" for="conj-q"><?php echo esc_html( $zandi_copy['search_label'] ); ?></label>

			<div class="conj-search__row">
				<div class="conj-search__field">
					<?php zandi_icon( 'search', array( 'class' => 'conj-search__icon' ) ); ?>
					<input
						id="conj-q"
						class="conj-search__input"
						type="search"
						name="q"
						value="<?php echo esc_attr( $zandi_value ); ?>"
						lang="fr"
						dir="ltr"
						autocomplete="off"
						autocapitalize="off"
						spellcheck="false"
						enterkeyhint="search"
						placeholder="prendre"
						role="combobox"
						aria-autocomplete="list"
						aria-expanded="false"
						aria-controls="conj-suggest"
						<?php echo $zandi_is_home ? 'aria-describedby="conj-hint"' : ''; ?>
						required
					>
				</div>
				<button class="btn btn--primary btn--lg conj-search__submit" type="submit"><?php echo esc_html( $zandi_copy['search_button'] ); ?></button>
			</div>

			<ul id="conj-suggest" class="conj-suggest" role="listbox" aria-label="<?php echo esc_attr( $zandi_copy['suggest_label'] ); ?>" hidden></ul>

			<div class="conj-accents" role="group" aria-label="<?php echo esc_attr( $zandi_copy['accents_label'] ); ?>" hidden>
				<?php foreach ( $zandi_letters as $zandi_letter ) : ?>
					<button class="conj-accents__key" type="button" lang="fr" data-letter="<?php echo esc_attr( $zandi_letter ); ?>"><?php echo esc_html( $zandi_letter ); ?></button>
				<?php endforeach; ?>
			</div>

			<?php if ( $zandi_is_home ) : // On a verb page the reader came for the table; the how-to is for the first visit. ?>
				<p id="conj-hint" class="conj-search__hint"><?php echo zandi_bidi( $zandi_copy['search_hint'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?></p>
			<?php endif; ?>
		</form>
	</div>
</section>
