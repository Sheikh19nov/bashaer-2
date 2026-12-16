<?php
/**
 * The homepage template.
 *
 * Assembled from template parts. Reorder, remove or add entries in the section
 * list below (or hook bashaer/home_sections) and the page follows; no other file
 * needs touching.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

get_header();

$bashaer_sections = apply_filters(
	'bashaer/home_sections',
	array(
		'hero',
		'category-catalog',
		'editorial',
		'cta-band',
		'trust-strip',
	)
);
?>

<main id="primary" class="site-main">
	<?php
	foreach ( $bashaer_sections as $bashaer_section ) {
		$bashaer_part_args = array();

		if ( 'category-catalog' === $bashaer_section ) {
			$bashaer_part_args['carousel'] = true;
		}

		get_template_part( 'template-parts/' . $bashaer_section, null, $bashaer_part_args );
	}
	?>
</main><!-- #primary -->

<?php
get_footer();
