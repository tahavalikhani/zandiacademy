<?php
/**
 * Sitemap provider for /conjugation/: the front page and one URL per verb.
 *
 * A provider of its own rather than more lines in Zandi_Sitemap_Provider,
 * which is a short list of pages. This one is 5,000-odd URLs, and core pages
 * it at wp_sitemaps_get_max_urls() a sheet (2,000 by default), so it lives at
 * wp-sitemap-conjugation-1.xml, -2, -3 beside the theme's own.
 *
 * The URLs come from zandi_conjugation_sitemap_urls(), which reads the verb
 * list only when a sitemap is actually requested and returns none while
 * zandi_conjugation_noindex() is true.
 *
 * Required from zandi_add_sitemap_provider() in inc/seo.php, after
 * WP_Sitemaps_Provider and the parent class are confirmed loaded.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lists every verb page in wp-sitemap.xml.
 */
class Zandi_Conjugation_Sitemap_Provider extends Zandi_Sitemap_Provider {

	/**
	 * Provider name, used in the sitemap URL. Letters only: core's rewrite
	 * rule for sitemap names is [a-z]+.
	 *
	 * @var string
	 */
	protected $name = 'conjugation';

	/**
	 * Object type this provider describes.
	 *
	 * @var string
	 */
	protected $object_type = 'conjugation';

	/**
	 * Every URL this provider owns, most common verb first.
	 *
	 * @return array<int,string>
	 */
	protected function zandi_urls() {
		static $urls = null;

		if ( null === $urls ) {
			$urls = zandi_conjugation_sitemap_urls();
		}

		return $urls;
	}
}
