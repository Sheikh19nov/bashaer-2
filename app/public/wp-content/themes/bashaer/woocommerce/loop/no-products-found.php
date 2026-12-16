<?php
/**
 * Displayed when no products are found matching the current query
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/loop/no-products-found.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * WooCommerce's notice is kept so the message stays translatable and filterable.
 * A search field and a way back to the shop sit underneath it.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 7.8.0
 */

defined( 'ABSPATH' ) || exit;

?>
<div class="woocommerce-no-products-found bsh-empty">
	<?php wc_print_notice( esc_html__( 'No products were found matching your selection.', 'woocommerce' ), 'notice' ); ?>

	<p class="bsh-empty-text">
		<?php esc_html_e( 'Try a shorter search, or browse the full catalogue.', 'bashaer' ); ?>
	</p>

	<div class="bsh-empty-search">
		<?php get_template_part( 'template-parts/search-form-product' ); ?>
	</div>

	<a class="bsh-btn-ghost" href="<?php echo esc_url( bashaer_shop_url() ); ?>">
		<?php esc_html_e( 'Browse all products', 'bashaer' ); ?>
	</a>
</div>
