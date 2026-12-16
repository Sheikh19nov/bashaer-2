<?php
/**
 * Homepage departments: Men and Women, three groups each, one row at a time.
 *
 * Without scripting every department and group is listed in full under its
 * own heading, and each tab is a link to it. ui.js turns the links into tabs.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

$bashaer_depts = function_exists( 'bashaer_home_departments' ) ? bashaer_home_departments() : array();

if ( ! $bashaer_depts ) {
	return;
}
?>
<section class="bsh-section bsh-depts" id="shop-departments" data-bsh-depts>
	<div class="bsh-container">
		<div class="bsh-section-head bsh-depts-head">
			<h2 class="bsh-section-title">
				<?php esc_html_e( 'Shop by category', 'bashaer' ); ?>
				<?php bashaer_micro_ar( 'shop_by_category' ); ?>
			</h2>

			<?php if ( count( $bashaer_depts ) > 1 ) : ?>
				<div class="bsh-dept-tabs" data-bsh-tabs aria-label="<?php esc_attr_e( 'Departments', 'bashaer' ); ?>">
					<?php foreach ( $bashaer_depts as $bashaer_dept ) : ?>
						<a class="bsh-dept-tab" href="#dept-<?php echo esc_attr( $bashaer_dept['key'] ); ?>" data-bsh-tab>
							<?php echo esc_html( $bashaer_dept['name'] ); ?>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="bsh-dept-stage">
			<?php foreach ( $bashaer_depts as $bashaer_dept ) : ?>
				<div class="bsh-dept" id="dept-<?php echo esc_attr( $bashaer_dept['key'] ); ?>" data-bsh-panel>
					<h3 class="bsh-dept-name"><?php echo esc_html( $bashaer_dept['name'] ); ?></h3>

					<?php if ( count( $bashaer_dept['groups'] ) > 1 ) : ?>
						<div class="bsh-group-tabs" data-bsh-tabs aria-label="<?php echo esc_attr( $bashaer_dept['name'] ); ?>">
							<?php foreach ( $bashaer_dept['groups'] as $bashaer_group ) : ?>
								<a class="bsh-group-tab" href="#group-<?php echo esc_attr( $bashaer_group['key'] ); ?>" data-bsh-tab>
									<?php echo esc_html( $bashaer_group['name'] ); ?>
									<span class="bsh-group-count"><?php echo esc_html( number_format_i18n( (int) $bashaer_group['count'] ) ); ?></span>
								</a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<?php foreach ( $bashaer_dept['groups'] as $bashaer_group ) : ?>
						<div class="bsh-group" id="group-<?php echo esc_attr( $bashaer_group['key'] ); ?>" data-bsh-panel data-bsh-scroller>
							<div class="bsh-group-head">
								<h4 class="bsh-group-title"><?php echo esc_html( $bashaer_group['name'] ); ?></h4>
								<div class="bsh-group-tools">
									<?php if ( '' !== $bashaer_group['url'] ) : ?>
										<a class="bsh-section-link" href="<?php echo esc_url( $bashaer_group['url'] ); ?>">
											<?php
											printf(
												/* translators: 1: number of products, 2: group name. */
												esc_html__( 'See all %1$s %2$s', 'bashaer' ),
												esc_html( number_format_i18n( (int) $bashaer_group['count'] ) ),
												'<span class="screen-reader-text">' . esc_html( $bashaer_group['name'] ) . '</span>'
											);
											?>
											<?php bashaer_icon( 'arrow', 'h-4 w-4' ); ?>
										</a>
									<?php endif; ?>
									<div class="bsh-scroller-nav">
										<button type="button" class="bsh-scroller-btn" data-bsh-scroller-prev aria-label="<?php echo esc_attr( sprintf( /* translators: %s: group name. */ __( 'Previous %s', 'bashaer' ), $bashaer_group['name'] ) ); ?>">
											<?php bashaer_icon( 'chevron-left', 'h-5 w-5' ); ?>
										</button>
										<button type="button" class="bsh-scroller-btn" data-bsh-scroller-next aria-label="<?php echo esc_attr( sprintf( /* translators: %s: group name. */ __( 'Next %s', 'bashaer' ), $bashaer_group['name'] ) ); ?>">
											<?php bashaer_icon( 'chevron-right', 'h-5 w-5' ); ?>
										</button>
									</div>
								</div>
							</div>

							<ul class="bsh-scroller bsh-scroller--in bsh-coverflow" data-bsh-scroller-track>
								<?php foreach ( $bashaer_group['products'] as $bashaer_product ) : ?>
									<li class="bsh-scroller-item">
										<?php get_template_part( 'template-parts/product-card', null, array( 'product' => $bashaer_product ) ); ?>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
