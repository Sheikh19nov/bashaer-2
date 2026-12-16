<?php
/**
 * Scrolling promise strip above the header.
 *
 * The list is printed twice so the marquee loops without a gap; the copy is
 * hidden from assistive technology. With reduced motion it sits still.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

$bashaer_messages = (array) apply_filters(
	'bashaer/announcements',
	array(
		__( 'COD nationwide', 'bashaer' ),
		__( '100% original brands', 'bashaer' ),
		__( '2–3 days Rawalpindi & Islamabad, 3–5 days elsewhere', 'bashaer' ),
		__( '7-day exchange', 'bashaer' ),
		__( 'Order on WhatsApp', 'bashaer' ),
	)
);

$bashaer_messages = array_values(
	array_filter(
		array_map( 'strval', $bashaer_messages ),
		static function ( $message ) {
			return '' !== $message && ! preg_match( '/\p{Arabic}/u', $message );
		}
	)
);

if ( ! $bashaer_messages ) {
	return;
}
?>
<div class="bsh-announce" role="region" aria-label="<?php esc_attr_e( 'Store promises', 'bashaer' ); ?>">
	<div class="bsh-announce-track">
		<?php for ( $bashaer_copy = 0; $bashaer_copy < 2; $bashaer_copy++ ) : ?>
			<ul class="bsh-announce-list"<?php echo $bashaer_copy ? ' aria-hidden="true"' : ''; ?>>
				<?php foreach ( $bashaer_messages as $bashaer_message ) : ?>
					<li class="bsh-announce-item"><?php echo esc_html( $bashaer_message ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endfor; ?>
	</div>
</div>
