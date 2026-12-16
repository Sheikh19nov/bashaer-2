<?php
/**
 * Product Loop Start
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/loop/loop-start.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * data-bsh-products is printed only for the archive's own loop, so a related
 * products row on a single product page never becomes the target that
 * load-more.js appends to.
 *
 * @see         https://woocommerce.com/document/template-structure/
 * @package     WooCommerce\Templates
 * @version     3.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$bashaer_is_archive_loop = function_exists( 'bashaer_is_product_archive_loop' ) && bashaer_is_product_archive_loop();
?>
<ul class="products bsh-products columns-<?php echo esc_attr( wc_get_loop_prop( 'columns' ) ); ?>"<?php echo $bashaer_is_archive_loop ? ' data-bsh-products' : ''; ?>>
