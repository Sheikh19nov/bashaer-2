<?php
/**
 * App-style tab bar on phones and small tablets.
 *
 * The cart count inside uses the same markup as the header bubble, so the
 * fetch and the WooCommerce fragment refresh both copies.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

$bashaer_on_shop = function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() );
?>
<nav class="bsh-bottom-nav lg:hidden" aria-label="<?php esc_attr_e( 'Quick links', 'bashaer' ); ?>">
	<a class="bsh-bottom-link" href="<?php echo esc_url( home_url( '/' ) ); ?>"<?php echo is_front_page() ? ' aria-current="page"' : ''; ?>>
		<?php bashaer_icon( 'home', 'h-[22px] w-[22px]' ); ?>
		<span><?php esc_html_e( 'Home', 'bashaer' ); ?></span>
	</a>

	<a class="bsh-bottom-link" href="<?php echo esc_url( bashaer_shop_url() ); ?>"<?php echo $bashaer_on_shop ? ' aria-current="page"' : ''; ?>>
		<?php bashaer_icon( 'grid', 'h-[22px] w-[22px]' ); ?>
		<span><?php esc_html_e( 'Shop', 'bashaer' ); ?></span>
	</a>

	<button type="button" class="bsh-bottom-link" data-bsh-search-toggle aria-controls="bsh-search-panel" aria-expanded="false">
		<?php bashaer_icon( 'search', 'h-[22px] w-[22px]' ); ?>
		<span><?php esc_html_e( 'Search', 'bashaer' ); ?></span>
	</button>

	<button type="button" class="bsh-bottom-link" data-bsh-saved-open>
		<span class="relative">
			<?php bashaer_icon( 'heart', 'h-[22px] w-[22px]' ); ?>
			<span class="bsh-saved-count" data-bsh-saved-count hidden aria-hidden="true"></span>
		</span>
		<span><?php esc_html_e( 'Saved', 'bashaer' ); ?></span>
	</button>

	<a class="bsh-bottom-link" href="<?php echo esc_url( bashaer_cart_url() ); ?>" data-bsh-minicart-open>
		<span class="relative">
			<?php bashaer_icon( 'cart', 'h-[22px] w-[22px]' ); ?>
			<?php bashaer_cart_count(); ?>
		</span>
		<span><?php esc_html_e( 'Cart', 'bashaer' ); ?></span>
	</a>
</nav>
