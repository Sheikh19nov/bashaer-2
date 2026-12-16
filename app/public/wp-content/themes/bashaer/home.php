<?php
/**
 * Blog index.
 *
 * Used when a page is set as the posts page. The intro is that page's
 * content, so it stays editable in wp-admin.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

get_header();

$bashaer_posts_page = (int) get_option( 'page_for_posts' );
$bashaer_intro      = $bashaer_posts_page ? (string) get_post_field( 'post_content', $bashaer_posts_page ) : '';
?>

<main id="primary" class="site-main">
	<header class="entry-header">
		<h1 class="entry-title"><?php single_post_title(); ?></h1>
	</header>

	<?php if ( '' !== trim( $bashaer_intro ) ) : ?>
		<div class="entry-content">
			<?php echo apply_filters( 'the_content', $bashaer_intro ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Page content, escaped by the_content. ?>
		</div>
	<?php endif; ?>

	<?php if ( have_posts() ) : ?>
		<div class="bsh-post-list">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article <?php post_class( 'bsh-post-card' ); ?>>
					<h2 class="bsh-post-title">
						<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					</h2>
					<p class="bsh-post-date">
						<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'd M Y' ) ); ?></time>
					</p>
					<?php if ( has_excerpt() || '' !== get_the_content() ) : ?>
						<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 32 ) ); ?></p>
					<?php endif; ?>
				</article>
				<?php
			endwhile;
			?>
		</div>
		<?php
		the_posts_pagination(
			array(
				'mid_size'  => 1,
				'prev_text' => __( 'Newer', 'bashaer' ),
				'next_text' => __( 'Older', 'bashaer' ),
			)
		);
		?>
	<?php else : ?>
		<p class="bsh-post-empty"><?php esc_html_e( 'No notes yet. When we write about a drop or how to care for a pair, it will be here.', 'bashaer' ); ?></p>
	<?php endif; ?>
</main>

<?php
get_footer();
