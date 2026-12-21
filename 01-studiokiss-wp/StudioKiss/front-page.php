<?php
/* Главная страница */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

// Галерея работ (из записей или демо-данных)
$gallery_query = new WP_Query(
	array(
		'post_type'      => 'studiokiss_gallery',
		'posts_per_page' => 5,
		'post_status'    => 'publish',
	)
);
$gallery_slides = array();
if ( $gallery_query->have_posts() ) {
	while ( $gallery_query->have_posts() ) {
		$gallery_query->the_post();
		$gallery_slides[] = array(
			'title'    => get_the_title(),
			'category' => has_excerpt() ? get_the_excerpt() : 'Галерея работ · StudioKiss',
			'desc'     => 'Петербургская фотостудия полного цикла: три интерьерных зала, импульсный парк Profoto D2 и журнальный постпродакшн.',
			'cta_text' => 'Заказать мероприятие',
			'cta_url'  => '#booking',
			'image'    => get_the_post_thumbnail_url( get_the_ID(), 'studiokiss-banner' ) ?: STUDIOKISS_URI . '/assets/images/studio_interior_loft.jpg',
		);
	}
	wp_reset_postdata();
} else {
	$gallery_slides = studiokiss_default_gallery();
}
$first_slide = $gallery_slides[0];

// На главной выводим максимум 3 услуги
$services_query = new WP_Query(
	array(
		'post_type'      => 'studiokiss_service',
		'posts_per_page' => 3,
		'post_status'    => 'publish',
	)
);
$featured_services = array();
if ( $services_query->have_posts() ) {
	while ( $services_query->have_posts() ) {
		$services_query->the_post();
		$terms               = get_the_terms( get_the_ID(), 'service_category' );
		$featured_services[] = array(
			'title'    => get_the_title(),
			'category' => ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : 'Услуга',
			'price'    => get_post_meta( get_the_ID(), '_studiokiss_price', true ) ?: 'от 7 200 ₽',
			'image'    => get_the_post_thumbnail_url( get_the_ID(), 'studiokiss-card' ) ?: STUDIOKISS_URI . '/assets/images/service_portrait.jpg',
			'url'      => get_permalink(),
		);
	}
	wp_reset_postdata();
} else {
	$all_defaults = array_slice( studiokiss_default_services(), 0, 3 );
	foreach ( $all_defaults as $item ) {
		$item['url']         = add_query_arg( 'cat', $item['cat_slug'], studiokiss_page_url( 'services' ) );
		$featured_services[] = $item;
	}
}

// Интерьерные студии (из записей или демо-данных)
$studios_query = new WP_Query(
	array(
		'post_type'      => 'studiokiss_studio',
		'posts_per_page' => 5,
		'post_status'    => 'publish',
	)
);
$studio_slides = array();
if ( $studios_query->have_posts() ) {
	$s_idx   = 1;
	$s_total = max( 1, (int) $studios_query->post_count );
	while ( $studios_query->have_posts() ) {
		$studios_query->the_post();
		$studio_slides[] = array(
			'code'        => sprintf( '%02d / %02d', $s_idx++, $s_total ),
			'title'       => get_the_title(),
			'description' => has_excerpt() ? get_the_excerpt() : wp_trim_words( get_the_content(), 22 ),
			'price'       => get_post_meta( get_the_ID(), '_studiokiss_price', true ) ?: '3 100 ₽ / час',
			'area'        => get_post_meta( get_the_ID(), '_studiokiss_area', true ) ?: '90 м²',
			'ceiling'     => get_post_meta( get_the_ID(), '_studiokiss_ceiling', true ) ?: '4,5 м',
			'light'       => get_post_meta( get_the_ID(), '_studiokiss_light', true ) ?: 'Profoto D2 + LED',
			'image'       => get_the_post_thumbnail_url( get_the_ID(), 'studiokiss-banner' ) ?: STUDIOKISS_URI . '/assets/images/studio_interior_loft.jpg',
		);
	}
	wp_reset_postdata();
} else {
	$studio_slides = studiokiss_default_studios();
}

// Обработка формы заявки при отключённом JS
$booking_feedback = null;
if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['studiokiss_booking_submit'] ) ) {
	if ( isset( $_POST['studiokiss_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['studiokiss_nonce'] ) ), 'studiokiss_booking_nonce' ) ) {
		$booking_feedback = studiokiss_process_booking_submission( $_POST );
	}
}
$sk_phone = studiokiss_contact( 'phone' );
$sk_email = studiokiss_contact( 'email' );
?>

<!-- Слайдер галереи работ -->
<section class="hero-section" id="gallery">
	<div class="hero-split" data-slider data-autoplay="5500">
		<div class="hero-panel">
			<div class="hero-panel-top">
				<span class="eyebrow eyebrow--light" data-slide-cat><?php echo esc_html( $first_slide['category'] ); ?></span>
				<span class="hero-edition">СПб · с 2019 года</span>
			</div>

			<div class="hero-panel-body">
				<h1 class="hero-title" data-slide-title><?php echo esc_html( $first_slide['title'] ); ?></h1>
				<p class="hero-subtitle" data-slide-desc><?php echo esc_html( $first_slide['desc'] ); ?></p>
				<div class="hero-actions">
					<a href="<?php echo esc_url( $first_slide['cta_url'] ); ?>" class="btn btn-primary" data-slide-cta>
						<span data-slide-cta-label><?php echo esc_html( $first_slide['cta_text'] ); ?></span>
						<?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
					<a href="<?php echo esc_url( studiokiss_page_url( 'gallery' ) ); ?>" class="btn btn-ghost">Галерея работ</a>
				</div>
			</div>

			<div class="hero-controls">
				<span class="slide-counter" data-slide-counter>01 / <?php echo esc_html( sprintf( '%02d', count( $gallery_slides ) ) ); ?></span>

				<div class="slider-bars" data-dots>
					<?php foreach ( $gallery_slides as $index => $slide ) : ?>
						<button type="button" class="slider-dot <?php echo $index === 0 ? 'is-active' : ''; ?>" aria-label="Слайд <?php echo (int) ( $index + 1 ); ?>" aria-pressed="<?php echo $index === 0 ? 'true' : 'false'; ?>" data-slide-to="<?php echo (int) $index; ?>"></button>
					<?php endforeach; ?>
				</div>

				<div class="slider-arrows-group">
					<button type="button" class="slider-arrow" aria-label="Предыдущий кадр" data-prev><?php echo studiokiss_icon( 'arrow-left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
					<button type="button" class="slider-arrow" aria-label="Следующий кадр" data-next><?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				</div>
			</div>
		</div>

		<div class="hero-media-stage">
			<div class="slider-track">
				<?php foreach ( $gallery_slides as $index => $slide ) : ?>
					<article
						class="slide hero-slide <?php echo $index === 0 ? 'is-active' : ''; ?>"
						data-cat="<?php echo esc_attr( $slide['category'] ); ?>"
						data-title="<?php echo esc_attr( $slide['title'] ); ?>"
						data-desc="<?php echo esc_attr( $slide['desc'] ); ?>"
						data-cta-text="<?php echo esc_attr( $slide['cta_text'] ); ?>"
						data-cta-url="<?php echo esc_attr( $slide['cta_url'] ); ?>"
					>
						<img src="<?php echo esc_url( $slide['image'] ); ?>" alt="<?php echo esc_attr( $slide['title'] ); ?>" loading="<?php echo $index === 0 ? 'eager' : 'lazy'; ?>">
					</article>
				<?php endforeach; ?>
			</div>
			<div class="hero-coords">59.939° N, 30.354° E · ул. Некрасова, 39Б</div>
		</div>
	</div>
</section>

<!-- Быстрое меню -->
<section class="quick-menu-section" aria-label="Быстрое меню">
	<div class="quick-menu-grid">
		<a href="<?php echo esc_url( studiokiss_page_url( 'about' ) ); ?>" class="quick-menu-card">
			<span class="qm-num">01</span>
			<span class="qm-title">О нас</span>
			<span class="qm-desc">Манифест, команда фотографов и история пространства</span>
			<span class="qm-arrow" aria-hidden="true"><?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		</a>
		<a href="<?php echo esc_url( studiokiss_page_url( 'services' ) ); ?>" class="quick-menu-card">
			<span class="qm-num">02</span>
			<span class="qm-title">Наши услуги</span>
			<span class="qm-desc">Портреты, свадьбы, семейные архивы и бренд-съёмка</span>
			<span class="qm-arrow" aria-hidden="true"><?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		</a>
		<a href="<?php echo esc_url( studiokiss_page_url( 'contacts' ) ); ?>" class="quick-menu-card">
			<span class="qm-num">03</span>
			<span class="qm-title">Контакты</span>
			<span class="qm-desc">м. Чернышевская, график, телефоны и реквизиты</span>
			<span class="qm-arrow" aria-hidden="true"><?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		</a>
	</div>
</section>

<!-- Наши услуги -->
<section class="section section--paper" id="services">
	<div class="container">
		<div class="section-head">
			<div>
				<span class="eyebrow eyebrow--dark">01 / 03 · Форматы съёмок</span>
				<h2>Наши услуги</h2>
			</div>
			<a href="<?php echo esc_url( studiokiss_page_url( 'services' ) ); ?>" class="link-arrow"><span>Все услуги с фильтром</span><?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		</div>

		<div class="services-grid">
			<?php foreach ( array_slice( $featured_services, 0, 3 ) as $i => $service ) : ?>
				<article class="service-card">
					<div class="service-card-top">
						<span class="service-index"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
						<span class="service-badge"><?php echo esc_html( $service['category'] ); ?></span>
					</div>
					<div class="service-media">
						<img src="<?php echo esc_url( $service['image'] ); ?>" alt="<?php echo esc_attr( $service['title'] ); ?>" loading="lazy">
					</div>
					<div class="service-body">
						<h3><?php echo esc_html( $service['title'] ); ?></h3>
						<div class="service-footer">
							<span class="service-price"><?php echo esc_html( $service['price'] ); ?></span>
							<a href="<?php echo esc_url( $service['url'] ); ?>" class="btn btn-dark btn-sm"><span>Подробнее</span><?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<!-- Интерьерные студии -->
<section class="section section--dark" id="studios">
	<div class="container">
		<div class="section-head">
			<div>
				<span class="eyebrow eyebrow--light">02 / 03 · Пространства СПб</span>
				<h2>Интерьерные студии</h2>
			</div>
			<a href="<?php echo esc_url( studiokiss_page_url( 'studios' ) ); ?>" class="link-arrow link-arrow--light"><span>Все залы подробно</span><?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		</div>

		<div class="studio-slider" data-slider data-autoplay="6400">
			<div class="slider-track">
				<?php foreach ( $studio_slides as $index => $studio ) : ?>
					<article class="slide studio-slide <?php echo $index === 0 ? 'is-active' : ''; ?>">
						<div class="studio-media">
							<img src="<?php echo esc_url( $studio['image'] ); ?>" alt="<?php echo esc_attr( $studio['title'] ); ?>" loading="lazy">
							<span class="studio-tag-overlay"><?php echo esc_html( $studio['code'] ); ?></span>
						</div>
						<div class="studio-info">
							<div>
								<span class="eyebrow eyebrow--light">Зал <?php echo esc_html( $studio['code'] ); ?> · Санкт-Петербург</span>
								<h3><?php echo esc_html( $studio['title'] ); ?></h3>
								<p class="studio-desc"><?php echo esc_html( $studio['description'] ); ?></p>
							</div>

							<div class="studio-specs" aria-label="Технические характеристики зала">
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
								<a href="#booking" class="btn btn-primary btn-sm"><span>Забронировать зал</span><?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
								<a href="<?php echo esc_url( studiokiss_page_url( 'studios' ) ); ?>" class="btn btn-ghost btn-sm">Техпаспорт</a>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>

			<div class="studio-slider-bar">
				<span class="slide-counter" data-slide-counter>01 / <?php echo esc_html( sprintf( '%02d', count( $studio_slides ) ) ); ?></span>
				<div class="slider-bars" data-dots>
					<?php foreach ( $studio_slides as $index => $studio ) : ?>
						<button type="button" class="slider-dot <?php echo $index === 0 ? 'is-active' : ''; ?>" aria-label="Зал <?php echo (int) ( $index + 1 ); ?>" aria-pressed="<?php echo $index === 0 ? 'true' : 'false'; ?>" data-slide-to="<?php echo (int) $index; ?>"></button>
					<?php endforeach; ?>
				</div>
				<div class="slider-arrows-group">
					<button type="button" class="slider-arrow" aria-label="Предыдущий зал" data-prev><?php echo studiokiss_icon( 'arrow-left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
					<button type="button" class="slider-arrow" aria-label="Следующий зал" data-next><?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				</div>
			</div>
		</div>
	</div>
</section>

<!-- Форма заявки -->
<section class="section section--paper" id="booking">
	<div class="container">
		<div class="booking-frame">
			<div class="booking-copy">
				<div>
					<span class="eyebrow eyebrow--dark">03 / 03 · Бронирование</span>
					<h2>Заказать мероприятие</h2>
					<p>Оставьте заявку на портрет, свадьбу, бренд-съёмку или почасовую аренду зала. Администратор перезвонит в течение 15 минут, закрепит дату и подготовит световые приборы к вашему приходу.</p>
				</div>

				<ul class="booking-perks">
					<li>Гримёрная на 3 рабочих места включена</li>
					<li>Парк Profoto D2 и постоянный свет Aputure RGB</li>
					<li>Первые кадры с цветокоррекцией через 24 часа</li>
					<li>Бесплатный перенос даты за 48 часов</li>
				</ul>

				<div class="booking-direct">
					<a href="tel:<?php echo esc_attr( preg_replace( '/[^+\d]/', '', $sk_phone ) ); ?>"><?php echo esc_html( $sk_phone ); ?></a>
					<a href="mailto:<?php echo esc_attr( $sk_email ); ?>"><?php echo esc_html( $sk_email ); ?></a>
				</div>
			</div>

			<form class="booking-form" method="post" action="#booking" data-booking-form>
				<?php wp_nonce_field( 'studiokiss_booking_nonce', 'studiokiss_nonce' ); ?>
				<div class="form-row">
					<label for="booking-event"><span>01</span> Мероприятие</label>
					<select id="booking-event" name="event" required>
						<option value="">Выберите формат мероприятия</option>
						<option value="Портрет и арт-съёмка">Портрет и арт-съёмка</option>
						<option value="Свадебная серия в студии">Свадебная серия в студии</option>
						<option value="Семейный архив">Семейный архив</option>
						<option value="Парная серия (Love Story)">Парная серия (Love Story)</option>
						<option value="Предметный и бренд-продакшн">Предметный и бренд-продакшн</option>
						<option value="Аренда зала (Контраст / Моно / Воздух)">Аренда зала (Контраст / Моно / Воздух)</option>
					</select>
				</div>

				<div class="form-row">
					<label for="booking-fio"><span>02</span> ФИО</label>
					<input type="text" id="booking-fio" name="fio" placeholder="Соколова Мария Андреевна" required>
				</div>

				<div class="form-grid-2">
					<div class="form-row">
						<label for="booking-phone"><span>03</span> Телефон</label>
						<input type="tel" id="booking-phone" name="phone" placeholder="+7 (921) 000-00-00" required>
					</div>
					<div class="form-row">
						<label for="booking-email"><span>04</span> Электронная почта</label>
						<input type="email" id="booking-email" name="email" placeholder="maria@example.ru" required>
					</div>
				</div>

				<div class="form-row">
					<label for="booking-date"><span>05</span> Предполагаемая дата</label>
					<input type="date" id="booking-date" name="event_date" required>
				</div>

				<button type="submit" name="studiokiss_booking_submit" value="1" class="btn btn-primary btn-block"><span>Отправить заявку</span><?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>

				<div class="form-feedback <?php echo $booking_feedback ? ( $booking_feedback['ok'] ? 'is-success' : 'is-error' ) : ''; ?>" role="status" aria-live="polite" data-form-feedback>
					<?php
					if ( $booking_feedback ) {
						echo esc_html( $booking_feedback['message'] );
					}
					?>
				</div>
			</form>
		</div>
	</div>
</section>

<?php
get_footer();
