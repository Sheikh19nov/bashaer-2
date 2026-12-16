<?php
/**
 * Product search form.
 *
 * Rendered more than once per page (inline at lg, inside the mobile panel), so
 * the field id is generated to keep the label association unique.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

$bashaer_field_id = wp_unique_id( 'bsh-search-field-' );
?>
<form role="search" method="get" class="bsh-search" action="<?php echo esc_url( home_url( '/' ) ); ?>" data-bsh-suggest="<?php echo esc_url( rest_url( 'bashaer/v1/suggest' ) ); ?>">
	<label for="<?php echo esc_attr( $bashaer_field_id ); ?>" class="screen-reader-text">
		<?php esc_html_e( 'Search products', 'bashaer' ); ?>
	</label>

	<div class="bsh-search-box">
		<span class="bsh-search-icon" aria-hidden="true"><?php bashaer_icon( 'search', 'h-[18px] w-[18px]' ); ?></span>

		<input
			id="<?php echo esc_attr( $bashaer_field_id ); ?>"
			class="bsh-input bsh-search-input"
			type="search"
			name="s"
			value="<?php echo esc_attr( get_search_query() ); ?>"
			placeholder="<?php esc_attr_e( 'Search shoes, furniture…', 'bashaer' ); ?>"
			data-bsh-suggest-input
			enterkeyhint="search"
			autocomplete="off"
		>

		<?php // Restrict results to products so the blog never pollutes the listing. ?>
		<input type="hidden" name="post_type" value="product">

		<kbd class="bsh-search-kbd" aria-hidden="true">/</kbd>

		<button type="submit" class="bsh-search-submit">
			<span class="screen-reader-text"><?php esc_html_e( 'Submit search', 'bashaer' ); ?></span>
			<?php bashaer_icon( 'arrow', 'h-4 w-4' ); ?>
		</button>

		<div class="bsh-suggest" data-bsh-suggest-list role="listbox" aria-label="<?php esc_attr_e( 'Suggestions', 'bashaer' ); ?>" hidden></div>
	</div>
</form>
