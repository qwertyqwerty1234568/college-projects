<?php
/* Карточка отдельной услуги */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
while ( have_posts() ) :
	the_post();
	$price    = get_post_meta( get_the_ID(), '_studiokiss_price', true ) ?: 'По запросу';
	$duration = get_post_meta( get_the_ID(), '_studiokiss_duration', true );
	$terms    = get_the_terms( get_the_ID(), 'service_category' );
	?>
	<section class="page-hero">
		<div class="container">
			<span class="eyebrow eyebrow--dark"><?php echo ( $terms && ! is_wp_error( $terms ) ) ? esc_html( $terms[0]->name ) : 'Услуга'; ?></span>
			<h1><?php the_title(); ?></h1>
		</div>
	</section>

	<section class="section section--paper">
		<div class="container">
			<div class="about-grid">
				<div class="about-media">
					<img src="<?php echo esc_url( get_the_post_thumbnail_url( get_the_ID(), 'studiokiss-banner' ) ?: STUDIOKISS_URI . '/assets/images/service_portrait.jpg' ); ?>" alt="<?php the_title_attribute(); ?>">
				</div>
				<div class="about-copy">
					<div class="service-detail-meta">
						<span class="service-price service-price--lg"><?php echo esc_html( $price ); ?></span>
						<?php if ( $duration ) : ?>
							<span class="service-meta-line"><?php echo esc_html( $duration ); ?></span>
						<?php endif; ?>
					</div>
					<div class="entry-content"><?php the_content(); ?></div>
					<div class="hero-actions">
						<a href="<?php echo esc_url( studiokiss_page_url( 'booking' ) ); ?>" class="btn btn-primary"><span>Заказать услугу</span><?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
						<a href="<?php echo esc_url( studiokiss_page_url( 'services' ) ); ?>" class="btn btn-outline"><?php echo studiokiss_icon( 'arrow-left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>К списку услуг</span></a>
					</div>
				</div>
			</div>
		</div>
	</section>
	<?php
endwhile;
get_footer();
