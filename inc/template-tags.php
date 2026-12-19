<?php
/**
 * Reusable output helpers — the PHP half of the design system.
 *
 * Templates compose these rather than repeating markup, which is what keeps the
 * button, badge, card and avatar treatments identical everywhere.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Converts Latin digits to Persian digits.
 *
 * Vazirmatn's `ss01` feature would do this in the font, but it applies to every
 * Latin digit on the page and corrupts CEFR codes such as A2/B2. The feature is
 * therefore off and localisation happens here, where it can be targeted.
 *
 * @param string|int $value Value to localise.
 * @return string
 */
function zandi_fa_digits( $value ) {
	return str_replace(
		array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' ),
		array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ),
		(string) $value
	);
}

/**
 * Formats a number with thousands separators, then localises the digits.
 *
 * @param int $value Number to format.
 * @return string
 */
function zandi_fa_number( $value ) {
	return zandi_fa_digits( number_format_i18n( (int) $value ) );
}

/**
 * Renders a button, as a link when a URL is given and a <button> otherwise.
 *
 * @param array $args {
 *     @type string $label    Button text. Required.
 *     @type string $url      Href. Renders an <a> when present.
 *     @type string $variant  primary|secondary|on-dark|outline-on-dark. Default primary.
 *     @type string $size     sm|md|lg. Default md.
 *     @type string $class    Extra class names.
 *     @type string $icon     Optional icon name rendered after the label.
 *     @type string $icon_before Optional icon name rendered before the label.
 *     @type string $type     Button type when not a link. Default 'button'.
 *     @type string $sr_label Optional screen-reader-only label replacing $label
 *                            for assistive tech, for repeated actions in a grid.
 *     @type array  $attrs    Extra HTML attributes as name => value.
 * }
 * @return void
 */
function zandi_button( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'label'    => '',
			'url'      => '',
			'variant'  => 'primary',
			'size'     => 'md',
			'class'    => '',
			'icon'     => '',
			'icon_before' => '',
			'type'     => 'button',
			'sr_label' => '',
			'attrs'    => array(),
		)
	);

	$classes = trim( sprintf( 'btn btn--%s btn--%s %s', $args['variant'], $args['size'], $args['class'] ) );

	$extra = '';
	foreach ( $args['attrs'] as $name => $value ) {
		$extra .= sprintf( ' %s="%s"', esc_attr( $name ), esc_attr( $value ) );
	}

	// A repeated action ("مشاهده دوره") needs a specific accessible name.
	$label_markup = $args['sr_label']
		? sprintf(
			'<span aria-hidden="true">%s</span><span class="screen-reader-text">%s</span>',
			esc_html( $args['label'] ),
			esc_html( $args['sr_label'] )
		)
		: esc_html( $args['label'] );

	$icon_markup = $args['icon'] ? zandi_get_icon( $args['icon'], array( 'class' => 'btn__icon' ) ) : '';

	// A leading icon reads before the label in the flex row.
	if ( $args['icon_before'] ) {
		$label_markup = zandi_get_icon( $args['icon_before'], array( 'class' => 'btn__icon' ) ) . $label_markup;
	}

	if ( $args['url'] ) {
		printf(
			'<a href="%1$s" class="%2$s"%3$s>%4$s%5$s</a>',
			esc_url( $args['url'] ),
			esc_attr( $classes ),
			$extra, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped per attribute above.
			$label_markup, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			$icon_markup // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed icon registry.
		);
		return;
	}

	printf(
		'<button type="%1$s" class="%2$s"%3$s>%4$s%5$s</button>',
		esc_attr( $args['type'] ),
		esc_attr( $classes ),
		$extra, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped per attribute above.
		$label_markup, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		$icon_markup // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed icon registry.
	);
}

/**
 * Renders a badge.
 *
 * @param string $label   Badge text.
 * @param string $variant navy|rouge|neutral|on-dark. Default navy.
 * @param array  $args    Optional. {
 *     @type string $class Extra class names.
 *     @type bool   $dot   Whether to show the leading accent dot.
 *     @type string $icon  Optional registry glyph before the label.
 * }
 * @return void
 */
function zandi_badge( $label, $variant = 'navy', $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'class' => '',
			'dot'   => false,
			'icon'  => '',
		)
	);

	$lead = $args['dot'] ? '<span class="badge__dot" aria-hidden="true"></span>' : '';

	// A leading glyph from the registry, decorative — the label already says it.
	if ( $args['icon'] ) {
		$lead .= zandi_get_icon( $args['icon'], array( 'class' => 'badge__icon', 'stroke' => 1.9 ) );
	}

	printf(
		'<span class="badge badge--%1$s %2$s">%3$s%4$s</span>',
		esc_attr( $variant ),
		esc_attr( $args['class'] ),
		$lead, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup and the icon registry.
		esc_html( $label )
	);
}

/**
 * Renders a star rating.
 *
 * The stars are decorative; the value is announced once as text so a screen
 * reader hears "امتیاز ۵ از ۵" rather than five icon names.
 *
 * @param int    $value Filled stars.
 * @param int    $max   Total stars. Default 5.
 * @param string $class Extra class names.
 * @return void
 */
function zandi_rating( $value, $max = 5, $class = '' ) {
	$star = '<path d="M10 1.8l2.4 4.9 5.4.8-3.9 3.8.9 5.4-4.8-2.5-4.8 2.5.9-5.4L2.2 7.5l5.4-.8L10 1.8z"/>';

	printf( '<div class="rating %s">', esc_attr( $class ) );

	printf(
		'<span class="screen-reader-text">%s</span>',
		esc_html(
			sprintf(
				/* translators: 1: rating value, 2: maximum rating. */
				'امتیاز %1$s از %2$s',
				zandi_fa_digits( $value ),
				zandi_fa_digits( $max )
			)
		)
	);

	for ( $index = 0; $index < $max; $index++ ) {
		printf(
			'<svg viewBox="0 0 20 20" aria-hidden="true" class="%s">%s</svg>',
			$index < $value ? 'is-filled' : '',
			$star // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed literal path.
		);
	}

	echo '</div>';
}

/**
 * The first character of a UTF-8 string, without assuming mbstring.
 *
 * mb_substr() was called directly on the homepage path, in zandi_avatar(), and
 * it was the only unguarded mbstring call left in the theme — everything in
 * inc/auth.php sits behind the function_exists() check at the top of
 * zandi_clean_provider_form(). On a host built without the extension that one
 * call is a fatal error on the front page, which is a poor trade for a single
 * letter in a fallback avatar.
 *
 * The fallback is a PCRE match rather than substr(): substr() would cut a
 * two-byte Persian letter in half and print a replacement character.
 * PCRE with /u is a WordPress requirement, so it is always there.
 *
 * @param string $string Any string.
 * @return string One character, or ''.
 */
function zandi_first_char( $string ) {
	if ( function_exists( 'mb_substr' ) ) {
		return mb_substr( $string, 0, 1, 'UTF-8' );
	}

	return preg_match( '/^./u', $string, $match ) ? $match[0] : '';
}

/**
 * A `srcset` for a theme image that ships pre-scaled variants beside it.
 *
 * The theme's photographs are plain files in assets/images/, not media-library
 * attachments, so `wp_get_attachment_image()` and core's responsive-image
 * machinery never see them — and the site was serving every one of them at full
 * size to every device. shima.webp is 1282px wide and 74 KB, and the hero
 * renders it about 350px wide on a phone, where it is also the largest paint.
 *
 * Variants are committed as ordinary files named `{name}-{width}.{ext}` beside
 * the original. There is no build step in this repository by design; they are
 * generated once with GD and checked in, and they are SCALED, NEVER CROPPED —
 * the owner frames her own photographs and the layout adapts to them.
 *
 * Returns '' when no variant is installed, so the caller prints no `srcset` at
 * all and the plain `src` keeps working. Deleting the variants is a safe way to
 * undo this.
 *
 * @param string         $relative_path Theme-relative path, e.g. 'assets/images/shima.webp'.
 * @param array<int,int> $widths        Variant widths to look for.
 * @return string A srcset value, or ''.
 */
function zandi_image_srcset( $relative_path, $widths = array( 480, 640, 960 ) ) {
	$path = get_theme_file_path( $relative_path );

	if ( ! file_exists( $path ) ) {
		return '';
	}

	$extension = pathinfo( $relative_path, PATHINFO_EXTENSION );
	$base      = substr( $relative_path, 0, -( strlen( $extension ) + 1 ) );
	$sources   = array();

	foreach ( $widths as $width ) {
		$variant = sprintf( '%s-%d.%s', $base, (int) $width, $extension );

		if ( file_exists( get_theme_file_path( $variant ) ) ) {
			$sources[ (int) $width ] = zandi_asset_uri( $variant ) . ' ' . (int) $width . 'w';
		}
	}

	if ( ! $sources ) {
		return '';
	}

	// The original goes last, at its own natural width — without it the browser
	// has no full-size candidate for a wide screen at 2× density.
	$size = @getimagesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A malformed image is not worth a warning; the variants still work.

	if ( $size && ! empty( $size[0] ) ) {
		$sources[ (int) $size[0] ] = zandi_asset_uri( $relative_path ) . ' ' . (int) $size[0] . 'w';
	}

	ksort( $sources );

	return implode( ', ', $sources );
}

/**
 * Renders an avatar, falling back to initials when there is no image.
 *
 * Arabic-script letters join when placed side by side, so two initials read as
 * a garbled word ("شیما زندی" → "شز"). Persian names therefore get a single
 * letter; Latin names keep the familiar two.
 *
 * @param string $name  Person's name.
 * @param array  $args  Optional. {
 *     @type string $image Image URL.
 *     @type string $size  sm|md|lg. Default md.
 *     @type int    $index Palette index for the initials background.
 * }
 * @return void
 */
function zandi_avatar( $name, $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'image' => '',
			'size'  => 'md',
			'index' => 0,
		)
	);

	if ( $args['image'] ) {
		// Matches the rendered sizes in style.css, so the space is reserved
		// before the stylesheet lands and the row cannot jump.
		$pixels = array(
			'sm' => 40,
			'md' => 48,
			'lg' => 56,
		);
		$size   = isset( $pixels[ $args['size'] ] ) ? $pixels[ $args['size'] ] : 48;

		printf(
			'<img src="%1$s" alt="%2$s" width="%4$d" height="%4$d" loading="lazy" decoding="async" class="avatar avatar--%3$s" />',
			esc_url( $args['image'] ),
			esc_attr( $name ),
			esc_attr( $args['size'] ),
			(int) $size
		);
		return;
	}

	$words = preg_split( '/\s+/u', trim( $name ), -1, PREG_SPLIT_NO_EMPTY );

	if ( ! $words ) {
		// A blank name. preg_split with NO_EMPTY returns an empty array, and
		// $words[0] below would then be an undefined index — a fatal on PHP 8.
		return;
	}

	if ( preg_match( '/\p{Arabic}/u', $name ) ) {
		$initials = zandi_first_char( $words[0] );
	} else {
		$initials = '';
		foreach ( array_slice( $words, 0, 2 ) as $word ) {
			$initials .= zandi_first_char( $word );
		}
	}

	printf(
		'<span class="avatar avatar--%1$s avatar--tone-%2$d" aria-hidden="true">%3$s</span>',
		esc_attr( $args['size'] ),
		(int) ( $args['index'] % 4 ),
		esc_html( $initials )
	);
}

/**
 * Renders a section heading: eyebrow, title and description.
 *
 * @param array $args {
 *     @type string $id          Section id; the title gets "{$id}-title".
 *     @type string $eyebrow     Small label above the title.
 *     @type string $title       Heading text. Required.
 *     @type string $description Supporting paragraph.
 *     @type string $align       center|start. Default center.
 *     @type bool   $on_dark     Whether the heading sits on a dark panel.
 * }
 * @return void
 */
function zandi_section_heading( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'id'          => '',
			'eyebrow'     => '',
			'title'       => '',
			'description' => '',
			'align'       => 'center',
			'on_dark'     => false,
		)
	);

	$classes = 'section-heading reveal';

	if ( 'start' === $args['align'] ) {
		$classes .= ' section-heading--start';
	}

	if ( $args['on_dark'] ) {
		$classes .= ' section-heading--on-dark';
	}
	?>
	<div class="<?php echo esc_attr( $classes ); ?>">
		<?php if ( $args['eyebrow'] ) : ?>
			<?php zandi_badge( $args['eyebrow'], $args['on_dark'] ? 'on-dark' : 'rouge' ); ?>
		<?php endif; ?>

		<h2 class="section-heading__title"<?php echo $args['id'] ? ' id="' . esc_attr( $args['id'] ) . '-title"' : ''; ?>>
			<?php echo esc_html( $args['title'] ); ?>
		</h2>

		<?php if ( $args['description'] ) : ?>
			<p class="section-heading__description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Renders a section heading unless the surrounding page already states it.
 *
 * A standalone section page puts the section's name in its <h1>, so the partial
 * repeating it immediately below reads as a stutter. Passing
 * `suppress_heading` from the page template skips it; on the homepage, where
 * there is no such <h1>, the heading always renders.
 *
 * @param array $args    The partial's incoming $args.
 * @param array $heading Arguments for zandi_section_heading().
 * @return void
 */
function zandi_maybe_section_heading( $args, $heading ) {
	if ( ! empty( $args['suppress_heading'] ) ) {
		return;
	}

	zandi_section_heading( $heading );
}

/**
 * Renders the academy wordmark.
 *
 * The mark is the ز / Z ligature from the owner's logo pack: a Latin Z whose
 * tail sweeps into the Persian «ز», with the red dot above it. The dot is the
 * brand's smallest ownable unit — the dot of ز, a French accent, and a full
 * stop — which is why the pack's one hard rule is that **red is only ever the
 * dot**. It stops meaning anything the moment red spreads to buttons and
 * banners, and that is already the site's rule too.
 *
 * The mark it replaced was an abstract Z cut from a rounded navy tile with a
 * red hairline, drawn before there was a real logo.
 *
 * THE SVG IS INLINE, NOT AN <img>. CSS has to reach `stroke` and `fill` so one
 * mark serves the white header and the navy footer with a class change, and so
 * the draw-on animation can run without a second file.
 *
 * COLOUR: the pack ships #1D2E5C / #DC3327; this renders the site's own
 * --navy-700 (#1B365D) and --rouge-500 (#C8102E) instead. The pairs are within
 * a couple of percent of each other, and a logo navy that is *almost* the
 * header navy beside it reads as a mistake rather than as a second brand.
 * CLAUDE.md's «one palette» rule wins. Flagged to the owner.
 *
 * @param bool $on_dark Whether the logo sits on a dark background.
 * @return void
 */
function zandi_logo( $on_dark = false ) {
	$site = zandi_site();
	?>
	<span class="logo<?php echo $on_dark ? ' logo--on-dark' : ''; ?>">
		<?php
		/*
		 * `overflow: visible` is set on .logo__mark in style.css — without it
		 * the round stroke caps are clipped by the viewBox, which is tight to
		 * the path. The viewBox is the pack's own and must not be recropped.
		 */
		?>
		<svg class="logo__mark" viewBox="15.5 5 81 90" fill="none" aria-hidden="true" focusable="false">
			<circle class="logo__dot" cx="68" cy="13" r="8" />
			<path
				class="logo__z"
				d="M22,34 H82 L28,78 C46,93 78,93 90,70"
				stroke-width="13"
				stroke-linecap="round"
				stroke-linejoin="round"
			/>
		</svg>

		<span class="logo__text">
			<span class="logo__name"><?php echo esc_html( $site['name'] ); ?></span>
			<span class="logo__sub" lang="fr">FRANÇAIS</span>
		</span>
	</span>
	<?php
}

/**
 * A "there is more below" cue between two sections.
 *
 * A course page is long and every section ends on a finished-looking card, so
 * the bottom of one reads as the bottom of the page. This is the arrow that
 * says otherwise.
 *
 * Decorative on purpose. It is `aria-hidden` and not a link: a keyboard user
 * already knows the page continues, and a tab stop between every section would
 * be eight stops of nothing on the way to the enrol button.
 *
 * COST: one inline SVG from the registry — no request — and one CSS keyframe
 * that animates `transform` only. Transform-only animations run on the
 * compositor, so they cause no style recalculation, no layout and no repaint;
 * browsers also stop ticking them while the element is off-screen. Do not add
 * `will-change` here: it would promote eight permanent layers to save nothing.
 * The animation is off entirely under `prefers-reduced-motion`.
 *
 * @return void
 */
function zandi_scroll_cue() {
	?>
	<div class="c-cue" aria-hidden="true">
		<?php zandi_icon( 'arrowDown', array( 'class' => 'c-cue__arrow' ) ); ?>
	</div>
	<?php
}

/**
 * Renders a breadcrumb trail.
 *
 * Course and section pages sit one or two levels below the homepage, and until
 * this existed a visitor who landed on /courses/a1 had no way of telling where
 * they were or how to get back out.
 *
 * The separator is drawn as an icon rather than written as a › character:
 * mirrored punctuation is flipped by the bidi algorithm inside a Persian run, so
 * a literal chevron ends up pointing back the way it came.
 *
 * @param array<int,array{label:string,url?:string}> $trail Items in reading
 *                                                          order, shallowest
 *                                                          first. The last is
 *                                                          the current page and
 *                                                          is never a link.
 * @return void
 */
function zandi_breadcrumb( $trail ) {
	$trail = array_values( array_filter( (array) $trail ) );

	if ( count( $trail ) < 2 ) {
		return; // A trail of one is just the page title.
	}

	$last      = count( $trail ) - 1;
	$separator = zandi_get_icon( zandi_chevron_forward(), array( 'class' => 'breadcrumb__sep' ) );
	?>
	<nav class="breadcrumb" aria-label="مسیر صفحه">
		<ol class="breadcrumb__list">
			<?php foreach ( $trail as $index => $item ) : ?>
				<li class="breadcrumb__item">
					<?php if ( $index === $last || empty( $item['url'] ) ) : ?>
						<span class="breadcrumb__current" aria-current="page"><?php echo zandi_bidi( $item['label'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?></span>
					<?php else : ?>
						<a class="breadcrumb__link" href="<?php echo esc_url( $item['url'] ); ?>"><?php echo zandi_bidi( $item['label'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?></a>
						<?php echo $separator; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed icon registry. ?>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</nav>
	<?php
}

/**
 * Renders the guilloché engraving used on the hero and final-CTA panels.
 *
 * An abstract nod to the geometry of French banknotes and Sèvres porcelain
 * rather than a landmark. Pure SVG, so it costs no image bytes and stays sharp
 * at any pixel density.
 *
 * @param string $variant 'hero'|'cta'|'thumb'.
 * @return void
 */
function zandi_engraving( $variant = 'hero' ) {
	if ( 'thumb' === $variant ) {
		?>
		<svg viewBox="0 0 320 200" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
			<g fill="none" stroke="white" stroke-opacity="0.16" stroke-width="1">
				<circle cx="255" cy="42" r="34" />
				<circle cx="255" cy="42" r="58" />
				<circle cx="255" cy="42" r="84" />
				<circle cx="255" cy="42" r="112" />
			</g>
			<path d="M0 168 C 80 140, 150 190, 320 132 L320 200 L0 200 Z" fill="white" fill-opacity="0.06" />
			<path d="M0 186 C 90 160, 170 204, 320 156 L320 200 L0 200 Z" fill="white" fill-opacity="0.05" />
		</svg>
		<?php
		return;
	}

	if ( 'cta' === $variant ) {
		?>
		<svg class="cta__engraving" viewBox="0 0 1200 480" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
			<g fill="none" stroke="white" stroke-opacity="0.09">
				<?php foreach ( array( 90, 150, 215, 285, 360, 440 ) as $radius ) : ?>
					<circle cx="1010" cy="60" r="<?php echo esc_attr( $radius ); ?>" />
				<?php endforeach; ?>
			</g>
			<g fill="none" stroke="white" stroke-opacity="0.06">
				<?php foreach ( array( 70, 130, 195 ) as $radius ) : ?>
					<circle cx="120" cy="430" r="<?php echo esc_attr( $radius ); ?>" />
				<?php endforeach; ?>
			</g>
		</svg>
		<?php
		return;
	}
	?>
	<svg class="hero-visual__engraving" viewBox="0 0 400 460" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
		<g fill="none" stroke="white" stroke-opacity="0.14">
			<?php foreach ( array( 44, 76, 110, 146, 184, 224, 266 ) as $radius ) : ?>
				<circle cx="320" cy="70" r="<?php echo esc_attr( $radius ); ?>" />
			<?php endforeach; ?>
		</g>
		<g fill="none" stroke="white" stroke-opacity="0.09">
			<?php foreach ( array( 30, 58, 90, 126, 166 ) as $radius ) : ?>
				<circle cx="60" cy="400" r="<?php echo esc_attr( $radius ); ?>" />
			<?php endforeach; ?>
		</g>
		<path d="M0 330 C 110 292, 210 372, 400 288 L400 460 L0 460 Z" fill="white" fill-opacity="0.05" />
		<path d="M0 372 C 120 336, 240 408, 400 340 L400 460 L0 460 Z" fill="white" fill-opacity="0.04" />
	</svg>
	<?php
}

/**
 * Renders the tricolore mark.
 *
 * `dir="ltr"` belongs on the inner row, not the positioned box: `inset-inline-start`
 * resolves against the element's own direction, so setting it on the wrapper
 * would flip the mark to the opposite edge of the panel.
 *
 * @return void
 */
function zandi_tricolore() {
	?>
	<div class="tricolore" aria-hidden="true">
		<div class="tricolore__row" dir="ltr">
			<span class="tricolore__blue"></span>
			<span class="tricolore__white"></span>
			<span class="tricolore__red"></span>
		</div>
	</div>
	<?php
}

/**
 * Escapes text and isolates any Latin run inside it.
 *
 * A Latin fragment sitting in a right-to-left paragraph — «دوره مکالمه A1 · A2 · B1»
 * — is reordered by the bidi algorithm, because the separators around it are
 * neutral and inherit the paragraph's direction. The visible result is
 * «B1 · A2 · A1», i.e. the wrong course order. Wrapping each run in a
 * direction-isolated span pins it to its own logical order.
 *
 * Use this instead of esc_html() for any Persian string that may contain
 * French, level codes or Latin punctuation.
 *
 * @param string $text Raw text.
 * @return string Escaped HTML, safe to echo.
 */
function zandi_bidi( $text ) {
	$escaped = esc_html( $text );

	/*
	 * A run is one or more Latin words chained by anything that can appear
	 * *between* two of them: a space, an apostrophe, a comma, a dot, a slash,
	 * a hyphen or dash, a middot, an ellipsis.
	 *
	 * WHY THE CHAIN IS THIS WIDE. It used to be `[·\-–\/]` only, so it broke on
	 * a plain space — and two adjacent Latin runs with only a neutral space
	 * between them are two separate islands, which the bidi algorithm lays out
	 * right-to-left relative to each other. «Les nombres» rendered «nombres
	 * Les», «ne … pas» rendered «pas … ne», and «L'alphabet» rendered
	 * «alphabet'L». It also matched `[A-Za-z]` only, so an accented letter
	 * split a word in half: «présenter» came out as «senterépr».
	 *
	 * `\p{Latin}` covers the accents. The chain group must END on a letter or
	 * digit, so a full stop closing the surrounding Persian sentence is left
	 * outside the run where it belongs.
	 *
	 * `&#039;` and `&amp;` are in the list because this runs on the *escaped*
	 * string, where esc_html() has already turned an apostrophe and an
	 * ampersand into those entities — which is why «L'alphabet» still split in
	 * half after the chain was widened to include the apostrophe itself.
	 *
	 * The leading `(?<!&)` stops the letters of an entity being mistaken for a
	 * word: without it, «Plus naturel 1 & 2» produced a run containing the
	 * `amp` out of `&amp;`.
	 *
	 * The em dash is here for a syllabus title like «Les pronoms relatifs —
	 * Dont / Ce dont», where both sides are French. It cannot over-reach on the
	 * commoner «L'alphabet — حروف الفبا», because the chain has to continue on
	 * a Latin letter and Persian is not one.
	 */
	$pattern = '/(?<!&)(\p{Latin}[\p{Latin}0-9]*(?:(?:&#0?39;|&apos;|&amp;|[ \'’·,.\-–—+\/…])+[\p{Latin}0-9]+)*)/u';

	return preg_replace(
		$pattern,
		'<span dir="ltr" class="latin-run">$1</span>',
		$escaped
	);
}

/**
 * Renders a 16:9 video slot.
 *
 * With no `src` it draws a deliberate empty state — a hatched frame with a play
 * badge — rather than a broken embed, so the layout is final before the videos
 * exist and nothing shifts when they arrive.
 *
 * @param array $args {
 *     @type string $src     Embed URL. Renders the placeholder when empty.
 *     @type string $title   Accessible title for the iframe.
 *     @type string $caption Text under the frame.
 *     @type string $note    Text inside the placeholder.
 *     @type string $class   Extra class names.
 * }
 * @return void
 */
function zandi_video( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'src'     => '',
			'file'    => '',
			'poster'  => '',
			'title'   => 'ویدیوی دوره',
			'caption' => '',
			'note'    => 'ویدیو به‌زودی اینجا قرار می‌گیرد',
			'class'   => '',
		)
	);
	?>
	<div class="c-video <?php echo esc_attr( $args['class'] ); ?>">
		<div class="c-video__frame">
			<?php if ( $args['file'] ) : ?>
				<?php
				/*
				 * Self-hosted, and played by the browser's own player.
				 *
				 * preload="none" is the whole reason this is cheaper than an
				 * embed rather than merely ad-free. Paired with a poster the
				 * browser fetches ZERO bytes of video until someone presses
				 * play, so a visitor who scrolls past pays for one image —
				 * where an iframe would cost a DNS lookup, a TLS handshake and
				 * a third-party player bundle whether or not it is watched.
				 * Do not "improve" this to metadata or auto: it is on the
				 * conversion path, and this file is careful about first paint
				 * everywhere else for the same reason.
				 *
				 * No autoplay and no muted-autoplay loop. The clip is Shima
				 * talking; it is worth nothing without sound and starting it
				 * uninvited on a metered Iranian connection is hostile.
				 */
				?>
				<video
					controls
					preload="none"
					playsinline
					<?php if ( $args['poster'] ) : ?>
						poster="<?php echo esc_url( $args['poster'] ); ?>"
					<?php endif; ?>
					title="<?php echo esc_attr( $args['title'] ); ?>"
				>
					<source src="<?php echo esc_url( $args['file'] ); ?>" type="video/mp4">
					<a href="<?php echo esc_url( $args['file'] ); ?>" download>دانلود ویدیو</a>
				</video>
			<?php elseif ( $args['src'] ) : ?>
				<iframe
					src="<?php echo esc_url( $args['src'] ); ?>"
					title="<?php echo esc_attr( $args['title'] ); ?>"
					loading="lazy"
					allowfullscreen
				></iframe>
			<?php else : ?>
				<?php /* No video uploaded for this slot yet — see zandi_course_video(). */ ?>
				<div class="c-video__empty">
					<span class="c-video__play" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="currentColor">
							<path d="M8 5.5v13l11-6.5-11-6.5Z" />
						</svg>
					</span>
					<span class="c-video__note"><?php echo esc_html( $args['note'] ); ?></span>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( $args['caption'] ) : ?>
			<p class="c-video__caption"><?php echo esc_html( $args['caption'] ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Formats a Toman price in Persian digits.
 *
 * @param int $amount Amount in Toman.
 * @return string
 */
function zandi_price_toman( $amount ) {
	return zandi_fa_digits( number_format( (int) $amount ) );
}

/**
 * A Toman price in millions, the way the owner writes it: «۱۰۰ میلیون».
 *
 * The owner's instruction for the VIP (19 December 2026): «۱۰۰ میلیون
 * تومان», not «۱۰۰٬۰۰۰٬۰۰۰». She first asked for «۱۰۰م تومان» and changed it
 * the same day; «۱۰۰م» also reads as «صدم», hundredth. A price that is not a
 * whole number of millions keeps up to three decimals with the Persian decimal
 * separator («۹۹٫۹ میلیون»), so nothing is rounded away. Under a million there
 * is nothing to shorten and the full figure comes back. The space before
 * «میلیون» is a no-break space, so the number and its word never wrap apart.
 * The caller prints «تومان» after it, as it does after zandi_price_toman().
 *
 * @param int $amount Amount in Toman.
 * @return string
 */
function zandi_price_toman_short( $amount ) {
	$amount = (int) $amount;

	if ( $amount < 1000000 ) {
		return zandi_price_toman( $amount );
	}

	$millions = rtrim( rtrim( number_format( $amount / 1000000, 3, '.', '' ), '0' ), '.' );

	return zandi_fa_digits( str_replace( '.', '٫', $millions ) ) . "\u{00A0}میلیون";
}

/**
 * A yes/no mark for the "who it is for" lists.
 *
 * Shape carries the meaning alongside colour — a ring for yes, a slash for no —
 * so the lists still read without colour vision.
 *
 * @param string $type 'yes' or 'no'.
 * @return void
 */
function zandi_mark( $type = 'yes' ) {
	if ( 'no' === $type ) {
		?>
		<svg class="c-mark c-mark--no" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
			<circle cx="10" cy="10" r="7.5" />
			<path d="M6.8 13.2 13.2 6.8" stroke-linecap="round" />
		</svg>
		<?php
		return;
	}
	?>
	<svg class="c-mark c-mark--yes" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
		<circle cx="10" cy="10" r="7.5" />
		<path d="m6.7 10.3 2.4 2.4 4.3-4.9" stroke-linecap="round" stroke-linejoin="round" />
	</svg>
	<?php
}

/**
 * The checkmark used in the outcomes list.
 *
 * @return void
 */
function zandi_check() {
	?>
	<svg class="c-check" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
		<path d="m4 10.5 4 4 8-9" stroke-linecap="round" stroke-linejoin="round" />
	</svg>
	<?php
}

/**
 * Renders the post meta line used on archives and single posts.
 *
 * @return void
 */
function zandi_post_meta() {
	?>
	<div class="page-hero__meta">
		<span>
			<?php zandi_icon( 'calendar' ); ?>
			<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>">
				<?php echo esc_html( get_the_date() ); ?>
			</time>
		</span>
		<span>
			<?php zandi_icon( 'user' ); ?>
			<?php echo esc_html( get_the_author() ); ?>
		</span>
		<?php if ( has_category() ) : ?>
			<span>
				<?php zandi_icon( 'tag' ); ?>
				<?php echo get_the_category_list( '، ' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core-escaped link list. ?>
			</span>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Renders one card in the post grid.
 *
 * @return void
 */
function zandi_post_card() {
	?>
	<article <?php post_class( 'card card--interactive card--flush post-card reveal reveal--scale' ); ?>>
		<?php if ( has_post_thumbnail() ) : ?>
			<div class="post-card__media">
				<div class="post-card__thumb">
					<a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
						<?php the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy' ) ); ?>
					</a>
				</div>
			</div>
		<?php endif; ?>

		<div class="post-card__body">
			<p class="post-card__meta">
				<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>">
					<?php echo esc_html( get_the_date() ); ?>
				</time>
			</p>

			<h2 class="post-card__title">
				<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
			</h2>

			<p class="post-card__excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p>

			<?php
			zandi_button(
				array(
					'label'    => 'ادامه مطلب',
					'sr_label' => sprintf( 'ادامه مطلب: %s', get_the_title() ),
					'url'      => get_permalink(),
					'variant'  => 'secondary',
					'size'     => 'sm',
					'class'    => 'post-card__more',
					'icon'     => zandi_arrow_forward(),
				)
			);
			?>
		</div>
	</article>
	<?php
}

/**
 * The student-reviews carousel.
 *
 * ONE COMPONENT, THREE PLACEMENTS — the homepage, every course page, and any
 * section page that composes the partial. It lives here rather than in a partial
 * because the markup would otherwise be written out twice and drift; the
 * partials keep only their own section chrome (.section vs .c-section) and call
 * this for the body.
 *
 * Nothing inside carries .reveal. The track is a horizontal scroller, and an
 * item that starts at opacity 0 inside one may never be revealed at all — the
 * observer only fires for elements that enter the VIEWPORT, and a card two
 * screens along the track never does. The section wrapper around this keeps its
 * .reveal, which is what actually animates the block in.
 *
 * With JavaScript off this is a native scroll-snap strip: every review is
 * readable in full, unclamped, and the track scrolls by touch or trackpad. The
 * clamp, the «ادامه مطلب» button and the autoplay are all additive.
 *
 * @param array<int,array<string,mixed>> $items Optional. Defaults to zandi_testimonials().
 * @return void
 */
function zandi_testimonials_carousel( $items = null ) {
	$copy  = zandi_testimonials_copy();
	$items = null === $items ? zandi_testimonials() : zandi_sort_testimonials( $items );

	if ( empty( $items ) ) {
		?>
		<div class="empty-note reveal">
			<p class="empty-note__title"><?php echo esc_html( $copy['empty_title'] ); ?></p>
			<p class="empty-note__body"><?php echo esc_html( $copy['empty_body'] ); ?></p>
		</div>
		<?php
		return;
	}

	// A fixed literal, not an icon-registry entry: it is decoration behind the
	// text rather than a symbol that means anything on its own.
	$quote_mark = '<path d="M9.5 6.5C7 7.6 5.5 9.8 5.5 12.6v4.9h5.2v-5.2H8.3c0-2 .6-3.3 2.4-4.2l-1.2-1.6Zm8.4 0c-2.5 1.1-4 3.3-4 6.1v4.9h5.2v-5.2h-2.4c0-2 .6-3.3 2.4-4.2l-1.2-1.6Z"/>';
	?>

	<?php
	/*
	 * The labelled region is the WRAPPER, not the list. role="region" on the
	 * <ul> replaced its list role, so a screen reader announced a labelled
	 * region and lost «list, 6 items» — the one thing that says how many
	 * reviews there are. The <ul> keeps its list semantics and keeps
	 * tabindex="0", because it is the element that actually scrolls and a
	 * keyboard user needs to be able to put focus in it to scroll with the
	 * arrow keys. No CSS depends on either attribute.
	 */
	?>
	<div class="carousel reveal" role="region" aria-label="<?php echo esc_attr( $copy['aria'] ); ?>" data-carousel data-carousel-autoplay>
		<ul class="carousel__track" tabindex="0">
			<?php foreach ( $items as $index => $item ) : ?>
				<?php
				$name   = isset( $item['name'] ) ? $item['name'] : '';
				$quote  = isset( $item['quote'] ) ? $item['quote'] : '';
				$levels = zandi_testimonial_levels( $item );

				if ( '' === $quote ) {
					continue;
				}

				// Unique per card so aria-controls has something to point at.
				$quote_id = 'testimonial-quote-' . ( $index + 1 );
				?>
				<li class="carousel__item">
					<?php
					/*
					 * A returning student's card is tinted, so «this person
					 * came back and bought the next course» reads at a glance
					 * and not only from the badge four lines down. Navy, faintly
					 * — red is only ever the dot in the mark.
					 */
					?>
					<figure class="card testimonial<?php echo '' !== $levels ? ' testimonial--returning' : ''; ?>">
						<svg class="testimonial__quote-mark" viewBox="0 0 24 24" aria-hidden="true">
							<?php echo $quote_mark; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed literal path. ?>
						</svg>

						<div class="testimonial__body">
							<?php
							/*
							 * zandi_bidi(), NOT esc_html() — and that is a real
							 * bug fix, not tidying. Students write French inside
							 * Persian sentences: «مورد Imparfait رو فرقش با
							 * passée composé فهمیدم», «پایه ی A1و تموم شد». A
							 * bare Latin island in an RTL paragraph is laid out
							 * right-to-left against its neighbours, so two
							 * French words either side of a Persian one swap
							 * places and a level code lands on the wrong side of
							 * the word it belongs to. zandi_bidi() wraps each
							 * run in dir="ltr" and escapes as it goes.
							 *
							 * nl2br on top, so the student's own line breaks
							 * survive — several open on a greeting and break.
							 * It runs second because zandi_bidi()'s chain never
							 * matches across a newline, so the two cannot
							 * interfere.
							 */
							?>
							<blockquote class="testimonial__quote" id="<?php echo esc_attr( $quote_id ); ?>" data-testimonial-quote>
								<?php echo nl2br( zandi_bidi( $quote ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- zandi_bidi() escapes; nl2br only adds <br>. ?>
							</blockquote>

							<?php
							/*
							 * Ships hidden and is revealed by theme.js only when
							 * the text is actually clipped, so a short review
							 * gets no dead control. Both labels are in the
							 * markup rather than in the script — a user-facing
							 * string in theme.js is beyond the reach of every
							 * filter, which is what zandi_testimonials_copy()
							 * exists to prevent. They share one grid cell so the
							 * button cannot resize as it is pressed.
							 */
							?>
							<button
								class="testimonial__more"
								type="button"
								data-testimonial-more
								aria-controls="<?php echo esc_attr( $quote_id ); ?>"
								aria-expanded="false"
								hidden
							>
								<span class="testimonial__more-label"><?php echo esc_html( $copy['more'] ); ?></span>
								<span class="testimonial__more-label testimonial__more-label--less" aria-hidden="true"><?php echo esc_html( $copy['less'] ); ?></span>

								<?php
								/*
								 * Six buttons all called «ادامه مطلب» are six
								 * identical entries in a screen reader's list of
								 * controls, with nothing to say which review
								 * each one opens. The student's name is appended
								 * out of sight — the same trick zandi_button()
								 * plays with `sr_label`.
								 */
								?>
								<span class="screen-reader-text"><?php echo esc_html( sprintf( $copy['more_sr'], $name ) ); ?></span>
							</button>
						</div>

						<figcaption class="testimonial__footer">
							<?php zandi_avatar( $name, array( 'index' => $index ) ); ?>

							<span class="testimonial__author">
								<span class="testimonial__name"><?php echo esc_html( $name ); ?></span>

								<?php if ( '' !== $levels ) : ?>
									<?php
									/*
									 * Only for a student who bought more than
									 * one course, and it is a record of what
									 * they paid for, not a placement level.
									 *
									 * dir="ltr" goes on this ELEMENT, never on
									 * a span inside it: «A1 · A2 · B1» is Latin
									 * with neutral separators and reverses in an
									 * RTL line. The codes never go through
									 * zandi_fa_digits() — that is exactly what
									 * Vazirmatn's disabled ss01 protects.
									 */
									?>
									<span class="testimonial__badge" dir="ltr"><?php echo esc_html( $levels ); ?></span>
								<?php endif; ?>
							</span>
						</figcaption>
					</figure>
				</li>
			<?php endforeach; ?>
		</ul>

		<div class="carousel__controls">
			<button type="button" class="carousel__btn" data-carousel-prev aria-label="<?php echo esc_attr( $copy['prev'] ); ?>" disabled>
				<?php zandi_icon( zandi_arrow_back() ); ?>
			</button>
			<button type="button" class="carousel__btn" data-carousel-next aria-label="<?php echo esc_attr( $copy['next'] ); ?>">
				<?php zandi_icon( zandi_arrow_forward() ); ?>
			</button>
		</div>
	</div>
	<?php
}
