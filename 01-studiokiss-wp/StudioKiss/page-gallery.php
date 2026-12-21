<?php
/**
 * Template Name: Галерея работ
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
$gallery = studiokiss_default_gallery();
$q       = new WP_Query(
	array(
		'post_type'      => 'studiokiss_gallery',
		'posts_per_page' => 24,
		'post_status'    => 'publish',
	)
);
if ( $q->have_posts() ) {
	$gallery = array();
	while ( $q->have_posts() ) {
		$q->the_post();
		$gallery[] = array(
			'title'    => get_the_title(),
			'category' => has_excerpt() ? get_the_excerpt() : 'Архив StudioKiss',
			'image'    => get_the_post_thumbnail_url( get_the_ID(), 'studiokiss-banner' ) ?: STUDIOKISS_URI . '/assets/images/studio_interior_loft.jpg',
		);
	}
	wp_reset_postdata();
}
?>
<section class="page-hero">
	<div class="container">
		<span class="eyebrow eyebrow--dark">Портфолио и серии</span>
		<h1>Галерея работ</h1>
		<p class="page-lead">Избранные кадры из архива фотодома «StudioKiss». Нажмите на любую работу, чтобы открыть её в полноразмерном просмотре.</p>
	</div>
</section>

<section class="section section--paper">
	<div class="container">
		<div class="gallery-grid">
			<?php foreach ( $gallery as $item ) : ?>
				<figure class="gallery-item" data-lightbox="<?php echo esc_url( $item['image'] ); ?>" data-caption="<?php echo esc_attr( $item['title'] ); ?>" data-category="<?php echo esc_attr( $item['category'] ); ?>">
					<div class="gallery-item-media">
						<img src="<?php echo esc_url( $item['image'] ); ?>" alt="<?php echo esc_attr( $item['title'] ); ?>" loading="lazy">
					</div>
					<figcaption>
						<span class="gallery-cat"><?php echo esc_html( $item['category'] ); ?></span>
						<strong><?php echo esc_html( $item['title'] ); ?></strong>
					</figcaption>
				</figure>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<div class="lightbox" data-lightbox-modal aria-hidden="true">
	<button type="button" class="lightbox-close" aria-label="Закрыть" data-lightbox-close><?php echo studiokiss_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	<img src="" alt="" data-lightbox-img>
	<div class="lightbox-meta">
		<span class="lightbox-cat" data-lightbox-cat></span>
		<p class="lightbox-caption" data-lightbox-caption></p>
	</div>
</div>
<?php
get_footer();
