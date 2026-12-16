<?php
/**
 * Blog page.
 *
 * The page at /blog/ stays a normal page, so the shop front page is left
 * alone. Posts are listed under the page's own introduction.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

get_header();

$bashaer_paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
$bashaer_posts = new WP_Query(
	array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'paged'               => $bashaer_paged,
		'ignore_sticky_posts' => true,
	)
);
?>

<main id="primary" class="site-main">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<header class="entry-header">
			<h1 class="entry-title"><?php the_title(); ?></h1>
		</header>
		<div class="entry-content">
			<?php the_content(); ?>
		</div>
		<?php
	endwhile;
	?>

	<?php if ( $bashaer_posts->have_posts() ) : ?>
		<div class="bsh-post-list">
			<?php
			while ( $bashaer_posts->have_posts() ) :
				$bashaer_posts->the_post();
				?>
				<article <?php post_class( 'bsh-post-card' ); ?>>
					<h2 class="bsh-post-title">
						<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					</h2>
					<p class="bsh-post-date">
						<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'd M Y' ) ); ?></time>
					</p>
					<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 32 ) ); ?></p>
				</article>
				<?php
			endwhile;
			?>
		</div>
		<?php
		$bashaer_links = paginate_links(
			array(
				'total'     => (int) $bashaer_posts->max_num_pages,
				'current'   => $bashaer_paged,
				'prev_text' => __( 'Newer', 'bashaer' ),
				'next_text' => __( 'Older', 'bashaer' ),
			)
		);

		if ( is_string( $bashaer_links ) && '' !== $bashaer_links ) {
			echo '<nav class="bsh-post-pages" aria-label="' . esc_attr__( 'Blog pages', 'bashaer' ) . '">' . $bashaer_links . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- paginate_links escapes its links.
		}

		wp_reset_postdata();
		?>
	<?php else : ?>
		<p class="bsh-post-empty"><?php esc_html_e( 'No notes yet. When we write about a drop or how to care for a pair, it will be here.', 'bashaer' ); ?></p>
	<?php endif; ?>
</main>

<?php
get_footer();
