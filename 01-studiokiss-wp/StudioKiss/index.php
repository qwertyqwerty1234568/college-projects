<?php
/* Резервный шаблон записей */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<section class="page-hero">
	<div class="container">
		<span class="eyebrow eyebrow--dark">StudioKiss®</span>
		<h1><?php echo is_home() ? 'Новости и архив' : esc_html( get_the_title() ); ?></h1>
	</div>
</section>

<section class="section section--paper">
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<div class="services-grid">
				<?php
				$idx = 1;
				while ( have_posts() ) :
					the_post();
					?>
					<article class="service-card">
						<div class="service-card-top">
							<span class="service-index"><?php echo esc_html( sprintf( '%02d', $idx++ ) ); ?></span>
							<span class="service-badge">Материал</span>
						</div>
						<?php if ( has_post_thumbnail() ) : ?>
							<div class="service-media"><?php the_post_thumbnail( 'studiokiss-card' ); ?></div>
						<?php endif; ?>
						<div class="service-body">
							<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<p class="service-excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 20 ) ); ?></p>
							<div class="service-footer">
								<a href="<?php the_permalink(); ?>" class="btn btn-dark btn-sm"><span>Подробнее</span><?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
							</div>
						</div>
					</article>
				<?php endwhile; ?>
			</div>
			<div class="pagination-wrap">
				<?php the_posts_pagination(); ?>
			</div>
		<?php else : ?>
			<div class="empty-state">
				<p>Записей пока нет</p>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
