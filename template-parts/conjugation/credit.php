<?php
/**
 * The attribution line. REQUIRED BY THE DATA'S LICENCE — do not remove it.
 *
 * Every table on these pages is French Wiktionary's (CC BY-SA), which requires
 * credit on the page that uses it and requires saying the adapted data is
 * under the same licence. The copy holds two links of its own, so it goes
 * through wp_kses() with exactly the attributes it uses.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

$zandi_copy = zandi_conjugation_copy();
?>
<footer class="conj-credit">
	<div class="container">
		<p class="conj-credit__line">
			<?php
			echo wp_kses(
				$zandi_copy['credit'],
				array(
					'a' => array(
						'href' => true,
						'rel'  => true,
					),
				)
			);
			?>
		</p>
	</div>
</footer>
