<?php
/**
 * Template Name: Наши услуги
 * Фильтрация по категориям и пагинация.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();

$selected_cat = isset( $_GET['cat'] ) ? sanitize_title( wp_unslash( $_GET['cat'] ) ) : '';
$current_page = max( 1, (int) ( get_query_var( 'paged' ) ?: ( isset( $_GET['spage'] ) ? $_GET['spage'] : 1 ) ) );
$per_page     = 6;

$has_cpt = (int) wp_count_posts( 'studiokiss_service' )->publish > 0;

$categories  = array();
$items       = array();
$total_pages = 1;

if ( $has_cpt ) {
	$terms = get_terms(
		array(
			'taxonomy'   => 'service_category',
			'hide_empty' => true,
		)
	);
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			$categories[ $term->slug ] = $term->name;
		}
	}

	$args = array(
		'post_type'      => 'studiokiss_service',
		'post_status'    => 'publish',
		'posts_per_page' => $per_page,
		'paged'          => $current_page,
	);
	if ( $selected_cat !== '' ) {
		$args['tax_query'] = array(
			array(
				'taxonomy' => 'service_category',
				'field'    => 'slug',
				'terms'    => $selected_cat,
			),
		);
	}

	$query       = new WP_Query( $args );
	$total_pages = max( 1, (int) $query->max_num_pages );

	while ( $query->have_posts() ) {
		$query->the_post();
		$post_terms = get_the_terms( get_the_ID(), 'service_category' );
		$items[]    = array(
			'title'       => get_the_title(),
			'category'    => ( $post_terms && ! is_wp_error( $post_terms ) ) ? $post_terms[0]->name : 'Услуга',
			'price'       => get_post_meta( get_the_ID(), '_studiokiss_price', true ) ?: 'По запросу',
			'duration'    => get_post_meta( get_the_ID(), '_studiokiss_duration', true ),
			'description' => has_excerpt() ? get_the_excerpt() : wp_trim_words( get_the_content(), 20 ),
			'image'       => get_the_post_thumbnail_url( get_the_ID(), 'studiokiss-card' ) ?: STUDIOKISS_URI . '/assets/images/service_portrait.jpg',
			'url'         => get_permalink(),
		);
	}
	wp_reset_postdata();
} else {
	$all_services = studiokiss_default_services();
	foreach ( $all_services as $s ) {
		$categories[ $s['cat_slug'] ] = $s['category'];
	}
	$filtered = array_values(
		array_filter(
			$all_services,
			function ( $s ) use ( $selected_cat ) {
				return $selected_cat === '' || $s['cat_slug'] === $selected_cat;
			}
		)
	);
	$total_pages  = max( 1, (int) ceil( count( $filtered ) / $per_page ) );
	$current_page = min( $current_page, $total_pages );
	$slice        = array_slice( $filtered, ( $current_page - 1 ) * $per_page, $per_page );
	foreach ( $slice as $s ) {
		$s['url'] = studiokiss_page_url( 'booking' );
		$items[]  = $s;
	}
}

$base_url = get_permalink();
$offset   = ( $current_page - 1 ) * $per_page;
?>
<section class="page-hero">
	<div class="container">
		<span class="eyebrow eyebrow--dark">02 · Прайс и направления</span>
		<h1>Наши услуги</h1>
		<p class="page-lead">Фильтруйте форматы съёмок по категориям. В каждый пакет включены работа со светом, режиссура кадра и авторская цветокоррекция.</p>
	</div>
</section>

<section class="section section--paper">
	<div class="container">
		<div class="filter-bar" id="filter-bar" role="navigation" aria-label="Фильтр услуг по категориям">
			<a href="<?php echo esc_url( $base_url ); ?>" class="filter-pill <?php echo $selected_cat === '' ? 'is-active' : ''; ?>">Все услуги</a>
			<?php foreach ( $categories as $slug => $label ) : ?>
				<a href="<?php echo esc_url( add_query_arg( array( 'cat' => $slug ), $base_url ) ); ?>" class="filter-pill <?php echo $selected_cat === $slug ? 'is-active' : ''; ?>">
					<?php echo esc_html( $label ); ?>
				</a>
			<?php endforeach; ?>
		</div>

		<?php if ( ! empty( $items ) ) : ?>
			<div class="services-grid">
				<?php foreach ( $items as $i => $service ) : ?>
					<article class="service-card">
						<div class="service-card-top">
							<span class="service-index"><?php echo esc_html( sprintf( '%02d', $offset + $i + 1 ) ); ?></span>
							<span class="service-badge"><?php echo esc_html( $service['category'] ); ?></span>
						</div>
						<div class="service-media">
							<img src="<?php echo esc_url( $service['image'] ); ?>" alt="<?php echo esc_attr( $service['title'] ); ?>" loading="lazy">
						</div>
						<div class="service-body">
							<h3><?php echo esc_html( $service['title'] ); ?></h3>
							<?php if ( ! empty( $service['duration'] ) ) : ?>
								<span class="service-meta-line"><?php echo esc_html( $service['duration'] ); ?></span>
							<?php endif; ?>
							<p class="service-excerpt"><?php echo esc_html( $service['description'] ); ?></p>
							<div class="service-footer">
								<span class="service-price"><?php echo esc_html( $service['price'] ); ?></span>
								<a href="<?php echo esc_url( $service['url'] ); ?>" class="btn btn-dark btn-sm"><span>Заказать</span><?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>

			<?php if ( $total_pages > 1 ) : ?>
				<nav class="pagination-wrap" aria-label="Пагинация услуг">
					<?php if ( $current_page > 1 ) : ?>
						<a class="page-btn" href="<?php echo esc_url( add_query_arg( array_filter( array( 'cat' => $selected_cat, 'spage' => $current_page - 1 ) ), $base_url ) ); ?>"><?php echo studiokiss_icon( 'arrow-left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>Назад</span></a>
					<?php endif; ?>
					<?php for ( $i = 1; $i <= $total_pages; $i++ ) : ?>
						<a class="page-btn <?php echo $i === $current_page ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array_filter( array( 'cat' => $selected_cat, 'spage' => $i ) ), $base_url ) ); ?>" aria-current="<?php echo $i === $current_page ? 'page' : 'false'; ?>">
							<?php echo (int) $i; ?>
						</a>
					<?php endfor; ?>
					<?php if ( $current_page < $total_pages ) : ?>
						<a class="page-btn" href="<?php echo esc_url( add_query_arg( array_filter( array( 'cat' => $selected_cat, 'spage' => $current_page + 1 ) ), $base_url ) ); ?>"><span>Вперёд</span><?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<?php endif; ?>
				</nav>
			<?php endif; ?>
		<?php else : ?>
			<div class="empty-state">
				<p>В выбранной категории пока нет услуг</p>
				<a href="<?php echo esc_url( $base_url ); ?>" class="btn btn-primary btn-sm">Показать все услуги</a>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
