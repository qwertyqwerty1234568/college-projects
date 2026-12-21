<?php
/**
 * Template Name: Интерьерные студии
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
$studios = studiokiss_default_studios();
$q       = new WP_Query(
	array(
		'post_type'      => 'studiokiss_studio',
		'posts_per_page' => 12,
		'post_status'    => 'publish',
	)
);
if ( $q->have_posts() ) {
	$studios = array();
	$idx     = 1;
	$total   = max( 1, (int) $q->post_count );
	while ( $q->have_posts() ) {
		$q->the_post();
		$studios[] = array(
			'code'        => sprintf( '%02d / %02d', $idx++, $total ),
			'title'       => get_the_title(),
			'description' => has_excerpt() ? get_the_excerpt() : wp_trim_words( get_the_content(), 30 ),
			'price'       => get_post_meta( get_the_ID(), '_studiokiss_price', true ) ?: '3 100 ₽ / час',
			'area'        => get_post_meta( get_the_ID(), '_studiokiss_area', true ) ?: '90 м²',
			'ceiling'     => get_post_meta( get_the_ID(), '_studiokiss_ceiling', true ) ?: '4,5 м',
			'light'       => get_post_meta( get_the_ID(), '_studiokiss_light', true ) ?: 'Profoto D2 + LED',
			'image'       => get_the_post_thumbnail_url( get_the_ID(), 'studiokiss-banner' ) ?: STUDIOKISS_URI . '/assets/images/studio_interior_loft.jpg',
		);
	}
	wp_reset_postdata();
}
?>
<section class="page-hero">
	<div class="container">
		<span class="eyebrow eyebrow--dark">Локации и свет</span>
		<h1>Интерьерные студии</h1>
		<p class="page-lead">Три независимых зала с техпаспортом освещения, дизайнерской мебелью и полным набором оборудования Profoto и Aputure.</p>
	</div>
</section>

<section class="section section--paper">
	<div class="container studios-list">
		<?php foreach ( $studios as $studio ) : ?>
			<article class="studio-slide--static">
				<div class="studio-media">
					<img src="<?php echo esc_url( $studio['image'] ); ?>" alt="<?php echo esc_attr( $studio['title'] ); ?>" loading="lazy">
					<span class="studio-tag-overlay"><?php echo esc_html( $studio['code'] ); ?></span>
				</div>
				<div class="studio-info">
					<div>
						<span class="eyebrow eyebrow--dark">Зал <?php echo esc_html( $studio['code'] ); ?> · Санкт-Петербург</span>
						<h2><?php echo esc_html( $studio['title'] ); ?></h2>
						<p class="studio-desc"><?php echo esc_html( $studio['description'] ); ?></p>
					</div>

					<div class="studio-specs">
						<div class="spec-cell">
							<span class="spec-label">Площадь</span>
							<span class="spec-value"><?php echo esc_html( $studio['area'] ); ?></span>
						</div>
						<div class="spec-cell">
							<span class="spec-label">Потолки</span>
							<span class="spec-value"><?php echo esc_html( $studio['ceiling'] ); ?></span>
						</div>
						<div class="spec-cell">
							<span class="spec-label">Свет</span>
							<span class="spec-value"><?php echo esc_html( $studio['light'] ); ?></span>
						</div>
						<div class="spec-cell">
							<span class="spec-label">Стоимость</span>
							<span class="spec-value spec-value--accent"><?php echo esc_html( $studio['price'] ); ?></span>
						</div>
					</div>

					<div class="studio-actions">
						<a href="<?php echo esc_url( studiokiss_page_url( 'booking' ) ); ?>" class="btn btn-primary btn-sm"><span>Забронировать зал</span><?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					</div>
				</div>
			</article>
		<?php endforeach; ?>
	</div>
</section>
<?php
get_footer();
