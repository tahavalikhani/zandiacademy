<?php
/**
 * صرف فعل — /conjugation/ and every verb under it.
 *
 * View selection only. What each address shows is worked out once by
 * zandi_conjugation_state() in inc/conjugation.php; every partial reads it.
 *
 *   home        the search box and the common verbs
 *   verb        one verb's full conjugation
 *   choices     a search several verbs fit
 *   notfound    nothing fits (answers 404 when it is a verb address)
 *   unavailable the data files are missing — an honest empty state
 *
 * No `.reveal` anywhere: the table IS the content above the fold, and hiding
 * it until a script runs is the slow-largest-paint mistake CLAUDE.md records
 * for the homepage hero.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

$zandi_state = zandi_conjugation_state();

get_header();
?>

<main id="main" class="conj-page" data-conj-view="<?php echo esc_attr( $zandi_state['view'] ); ?>">
	<?php get_template_part( 'template-parts/conjugation/search' ); ?>

	<div class="container conj-body">
		<?php
		switch ( $zandi_state['view'] ) {
			case 'verb':
				get_template_part( 'template-parts/conjugation/verb' );
				break;
			case 'choices':
			case 'notfound':
			case 'unavailable':
				get_template_part( 'template-parts/conjugation/not-found' );
				break;
			default:
				get_template_part( 'template-parts/conjugation/home' );
		}
		?>
	</div>

	<?php get_template_part( 'template-parts/conjugation/credit' ); ?>
</main>

<?php
get_footer();
