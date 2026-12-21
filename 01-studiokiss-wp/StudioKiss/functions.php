<?php
/* Основные функции и настройки темы */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'STUDIOKISS_VERSION', '2.0.0' );
define( 'STUDIOKISS_URI', get_template_directory_uri() );
define( 'STUDIOKISS_DIR', get_template_directory() );

// Возможности темы, меню и размеры изображений
function studiokiss_setup() {
	load_theme_textdomain( 'studiokiss', STUDIOKISS_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
	);
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 64,
			'width'       => 220,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);

	register_nav_menus(
		array(
			'primary' => 'Главное меню (шапка)',
			'quick'   => 'Блок меню на главной (О нас, Наши услуги, Контакты)',
			'footer'  => 'Меню в футере',
		)
	);

	add_image_size( 'studiokiss-card', 800, 600, true );
	add_image_size( 'studiokiss-banner', 1600, 900, true );
}
add_action( 'after_setup_theme', 'studiokiss_setup' );

// Подключение шрифтов, стилей и скриптов
function studiokiss_enqueue_assets() {
	wp_enqueue_style(
		'studiokiss-fonts',
		'https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@400;500;600&family=Unbounded:wght@400;500&display=swap',
		array(),
		null
	);

	wp_enqueue_style(
		'studiokiss-main',
		STUDIOKISS_URI . '/assets/css/main.css',
		array( 'studiokiss-fonts' ),
		STUDIOKISS_VERSION
	);

	wp_enqueue_style(
		'studiokiss-theme-meta',
		get_stylesheet_uri(),
		array( 'studiokiss-main' ),
		STUDIOKISS_VERSION
	);

	wp_enqueue_script(
		'studiokiss-main',
		STUDIOKISS_URI . '/assets/js/main.js',
		array(),
		STUDIOKISS_VERSION,
		true
	);

	wp_localize_script(
		'studiokiss-main',
		'studioKissData',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'studiokiss_booking_nonce' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'studiokiss_enqueue_assets' );

// Пользовательские типы записей и таксономия услуг
function studiokiss_register_post_types() {
	register_post_type(
		'studiokiss_service',
		array(
			'labels'       => array(
				'name'          => 'Наши услуги',
				'singular_name' => 'Услуга',
				'add_new_item'  => 'Добавить услугу',
				'edit_item'     => 'Редактировать услугу',
			),
			'public'       => true,
			'has_archive'  => false,
			'menu_icon'    => 'dashicons-camera',
			'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
			'rewrite'      => array( 'slug' => 'service' ),
			'show_in_rest' => true,
		)
	);

	register_taxonomy(
		'service_category',
		'studiokiss_service',
		array(
			'labels'            => array(
				'name'          => 'Категории услуг',
				'singular_name' => 'Категория услуги',
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'service-category' ),
		)
	);

	register_post_type(
		'studiokiss_studio',
		array(
			'labels'       => array(
				'name'          => 'Интерьерные студии',
				'singular_name' => 'Студийный зал',
				'add_new_item'  => 'Добавить зал',
			),
			'public'       => true,
			'menu_icon'    => 'dashicons-building',
			'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
			'rewrite'      => array( 'slug' => 'studio-hall' ),
			'show_in_rest' => true,
		)
	);

	register_post_type(
		'studiokiss_gallery',
		array(
			'labels'       => array(
				'name'          => 'Галерея работ',
				'singular_name' => 'Фотография',
				'add_new_item'  => 'Добавить фото',
			),
			'public'       => true,
			'menu_icon'    => 'dashicons-format-gallery',
			'supports'     => array( 'title', 'thumbnail', 'excerpt' ),
			'show_in_rest' => true,
		)
	);

	register_post_type(
		'studiokiss_booking',
		array(
			'labels'          => array(
				'name'          => 'Заявки',
				'singular_name' => 'Заявка',
				'menu_name'     => 'Заявки на съёмку',
			),
			'public'          => false,
			'show_ui'         => true,
			'menu_icon'       => 'dashicons-calendar-alt',
			'supports'        => array( 'title', 'editor' ),
			'capability_type' => 'post',
		)
	);
}
add_action( 'init', 'studiokiss_register_post_types' );

// Метабокс параметров для услуг и залов
function studiokiss_add_meta_boxes() {
	add_meta_box(
		'studiokiss_price_box',
		'Параметры предложения',
		'studiokiss_render_price_meta_box',
		array( 'studiokiss_service', 'studiokiss_studio' ),
		'side',
		'default'
	);
}
add_action( 'add_meta_boxes', 'studiokiss_add_meta_boxes' );

function studiokiss_render_price_meta_box( $post ) {
	wp_nonce_field( 'studiokiss_save_price', 'studiokiss_price_nonce' );
	$price    = get_post_meta( $post->ID, '_studiokiss_price', true );
	$duration = get_post_meta( $post->ID, '_studiokiss_duration', true );
	$area     = get_post_meta( $post->ID, '_studiokiss_area', true );
	$ceiling  = get_post_meta( $post->ID, '_studiokiss_ceiling', true );
	$light    = get_post_meta( $post->ID, '_studiokiss_light', true );
	?>
	<p>
		<label for="studiokiss_price"><strong>Стоимость (например, 3 100 ₽ / час):</strong></label><br>
		<input type="text" id="studiokiss_price" name="studiokiss_price" value="<?php echo esc_attr( $price ); ?>" style="width:100%;margin-top:4px;">
	</p>
	<p>
		<label for="studiokiss_duration"><strong>Длительность / вместимость:</strong></label><br>
		<input type="text" id="studiokiss_duration" name="studiokiss_duration" value="<?php echo esc_attr( $duration ); ?>" style="width:100%;margin-top:4px;">
	</p>
	<p>
		<label for="studiokiss_area"><strong>Площадь (для залов, например 92 м²):</strong></label><br>
		<input type="text" id="studiokiss_area" name="studiokiss_area" value="<?php echo esc_attr( $area ); ?>" style="width:100%;margin-top:4px;">
	</p>
	<p>
		<label for="studiokiss_ceiling"><strong>Высота потолков (для залов, например 4,6 м):</strong></label><br>
		<input type="text" id="studiokiss_ceiling" name="studiokiss_ceiling" value="<?php echo esc_attr( $ceiling ); ?>" style="width:100%;margin-top:4px;">
	</p>
	<p>
		<label for="studiokiss_light"><strong>Световое оснащение (для залов):</strong></label><br>
		<input type="text" id="studiokiss_light" name="studiokiss_light" value="<?php echo esc_attr( $light ); ?>" style="width:100%;margin-top:4px;">
	</p>
	<?php
}

function studiokiss_save_meta_boxes( $post_id ) {
	if ( ! isset( $_POST['studiokiss_price_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['studiokiss_price_nonce'] ) ), 'studiokiss_save_price' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( array( 'price', 'duration', 'area', 'ceiling', 'light' ) as $field ) {
		$key = 'studiokiss_' . $field;
		if ( isset( $_POST[ $key ] ) ) {
			update_post_meta( $post_id, '_' . $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
		}
	}
}
add_action( 'save_post', 'studiokiss_save_meta_boxes' );

// Поля контактов и реквизитов в Customizer
function studiokiss_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'studiokiss_contacts',
		array(
			'title'    => 'Контакты и реквизиты StudioKiss',
			'priority' => 30,
		)
	);

	$fields = array(
		'studiokiss_phone'     => array( 'Телефон', '+7 (812) 604-28-15' ),
		'studiokiss_phone_ext' => array( 'Телефон (коммерция)', '+7 (812) 604-28-16' ),
		'studiokiss_email'     => array( 'Электронная почта', 'desk@studiokiss.spb.ru' ),
		'studiokiss_address'   => array( 'Адрес', 'г. Санкт-Петербург, ул. Некрасова, д. 39Б, м. Чернышевская' ),
		'studiokiss_hours'     => array( 'Режим работы', 'Ежедневно, 09:00–23:00' ),
		'studiokiss_company'   => array( 'Реквизиты организации', 'ООО «СтудиоКисс СПб» · ИНН 7842198340 · ОГРН 1247800051920' ),
		'studiokiss_vk'        => array( 'Ссылка ВКонтакте', 'https://vk.com/' ),
		'studiokiss_telegram'  => array( 'Ссылка Telegram', 'https://t.me/' ),
		'studiokiss_instagram' => array( 'Ссылка портфолио (Behance)', 'https://behance.net/' ),
	);

	foreach ( $fields as $id => $meta ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $meta[1],
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $meta[0],
				'section' => 'studiokiss_contacts',
				'type'    => 'text',
			)
		);
	}
}
add_action( 'customize_register', 'studiokiss_customize_register' );

// Возвращает контакт из Customizer или значение по умолчанию
function studiokiss_contact( $key ) {
	$defaults = array(
		'phone'     => '+7 (812) 604-28-15',
		'phone_ext' => '+7 (812) 604-28-16',
		'email'     => 'desk@studiokiss.spb.ru',
		'address'   => 'г. Санкт-Петербург, ул. Некрасова, д. 39Б, м. Чернышевская',
		'hours'     => 'Ежедневно, 09:00–23:00',
		'company'   => 'ООО «СтудиоКисс СПб» · ИНН 7842198340 · ОГРН 1247800051920',
		'vk'        => 'https://vk.com/',
		'telegram'  => 'https://t.me/',
		'instagram' => 'https://behance.net/',
	);
	return get_theme_mod( 'studiokiss_' . $key, $defaults[ $key ] ?? '' );
}

// Небольшая SVG-иконка по имени
function studiokiss_icon( $name ) {
	$paths = array(
		'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'arrow-left'  => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
		'arrow-up'    => '<path d="M12 19V5M6 11l6-6 6 6"/>',
		'close'       => '<path d="M6 6l12 12M18 6L6 18"/>',
	);
	$body = isset( $paths[ $name ] ) ? $paths[ $name ] : '';
	if ( $body === '' ) {
		return '';
	}
	return '<svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
}

// Демо-данные, если записи ещё не созданы в админке
function studiokiss_default_gallery() {
	return array(
		array(
			'title'    => 'Свет, форма и характер',
			'category' => 'Галерея работ · Архитектура света',
			'desc'     => 'Петербургская фотостудия полного цикла: три интерьерных зала, импульсный парк Profoto D2 и журнальный постпродакшн.',
			'cta_text' => 'Заказать мероприятие',
			'cta_url'  => '#booking',
			'image'    => STUDIOKISS_URI . '/assets/images/studio_interior_loft.jpg',
		),
		array(
			'title'    => 'Свадебная серия без шаблонов',
			'category' => 'Галерея работ · Свадьбы и Love Story',
			'desc'     => 'Выстроенная композиция, живая эмоция и вневременная эстетика чёрно-белой и цветной фотографии в центре Санкт-Петербурга.',
			'cta_text' => 'Смотреть услуги',
			'cta_url'  => studiokiss_page_url( 'services' ),
			'image'    => STUDIOKISS_URI . '/assets/images/service_wedding.jpg',
		),
		array(
			'title'    => 'Арт-портрет и редакционный кадр',
			'category' => 'Галерея работ · Портреты',
			'desc'     => 'Портретные сессии для прессы, основателей брендов, артистов и личных архивов с жёстким и мягким студийным светом.',
			'cta_text' => 'Записаться',
			'cta_url'  => '#booking',
			'image'    => STUDIOKISS_URI . '/assets/images/service_portrait.jpg',
		),
		array(
			'title'    => 'Предметный продакшн для брендов',
			'category' => 'Галерея работ · Коммерция',
			'desc'     => 'Парфюмерия, косметика, аксессуары и лукбуки: архитектурные тени, камень, металл и точная цветопередача под любые площадки.',
			'cta_text' => 'Коммерческие съёмки',
			'cta_url'  => add_query_arg( 'cat', 'kommerciya', studiokiss_page_url( 'services' ) ),
			'image'    => STUDIOKISS_URI . '/assets/images/service_product.jpg',
		),
		array(
			'title'    => 'Зал «Моно»: цвет и циклорама',
			'category' => 'Галерея работ · Интерьерные залы',
			'desc'     => 'Угловая матовая циклорама, подвесы Aputure RGB и чистая геометрия пространства для клипов, кампейнов и лукбуков.',
			'cta_text' => 'Все залы студии',
			'cta_url'  => studiokiss_page_url( 'studios' ),
			'image'    => STUDIOKISS_URI . '/assets/images/studio_interior_neon.jpg',
		),
	);
}

function studiokiss_default_studios() {
	return array(
		array(
			'code'        => '01 / 03',
			'title'       => 'Зал «Контраст»',
			'description' => 'Южная сторона с панорамными окнами, бетонные плоскости, дубовый пол и графичная мебель. Подходит для портретов, editorial и свадебных сборов.',
			'price'       => '3 100 ₽ / час',
			'area'        => '92 м²',
			'ceiling'     => '4,6 м',
			'light'       => 'Юг + Profoto D2',
			'image'       => STUDIOKISS_URI . '/assets/images/studio_interior_loft.jpg',
		),
		array(
			'code'        => '02 / 03',
			'title'       => 'Зал «Моно»',
			'description' => 'Угловая белая циклорама, система потолочного подвеса, постоянный LED-свет Aputure RGB и подиумы для коммерческих лукбуков и видеопродакшна.',
			'price'       => '2 700 ₽ / час',
			'area'        => '78 м²',
			'ceiling'     => '4,2 м',
			'light'       => 'Циклорама + RGB',
			'image'       => STUDIOKISS_URI . '/assets/images/studio_interior_neon.jpg',
		),
		array(
			'code'        => '03 / 03',
			'title'       => 'Зал «Воздух»',
			'description' => 'Просторный исторический зал с четырьмя арочными окнами, лепниной, ростовыми зеркалами и возможностью полного затемнения блэкаут-шторами.',
			'price'       => '3 400 ₽ / час',
			'area'        => '105 м²',
			'ceiling'     => '5,0 м',
			'light'       => '4 окна + фэшн-сет',
			'image'       => STUDIOKISS_URI . '/assets/images/studio_interior_classic.jpg',
		),
	);
}

function studiokiss_default_services() {
	return array(
		array(
			'id'          => 1,
			'title'       => 'Портрет и арт-съёмка',
			'category'    => 'Портреты',
			'cat_slug'    => 'portrety',
			'price'       => '9 000 ₽',
			'duration'    => '1,5 часа · 25 кадров в ретуши',
			'description' => 'Работа с жёстким и мягким светом, режиссура поз и чистый редакционный цвет. Для личного бренда, прессы и портфолио.',
			'image'       => STUDIOKISS_URI . '/assets/images/service_portrait.jpg',
		),
		array(
			'id'          => 2,
			'title'       => 'Свадебная серия в студии',
			'category'    => 'Свадьбы и Love Story',
			'cat_slug'    => 'svadby',
			'price'       => '18 000 ₽',
			'duration'    => '2 часа · 60 кадров + анонс 24 ч',
			'description' => 'Монохромная и цветная съёмка пары и утра невесты в архитектурных залах StudioKiss без зависимости от петербургской погоды.',
			'image'       => STUDIOKISS_URI . '/assets/images/service_wedding.jpg',
		),
		array(
			'id'          => 3,
			'title'       => 'Предметный и бренд-продакшн',
			'category'    => 'Коммерция',
			'cat_slug'    => 'kommerciya',
			'price'       => '13 500 ₽',
			'duration'    => 'до 20 SKU · цвет + ретушь',
			'description' => 'Съёмка парфюмерии, косметики, аксессуаров и объектов с использованием фактур бетона, камня, стекла и металла.',
			'image'       => STUDIOKISS_URI . '/assets/images/service_product.jpg',
		),
		array(
			'id'          => 4,
			'title'       => 'Парная серия «Контраст»',
			'category'    => 'Свадьбы и Love Story',
			'cat_slug'    => 'svadby',
			'price'       => '11 900 ₽',
			'duration'    => '1,5 часа · 35 кадров',
			'description' => 'Камерная Love Story в зале «Контраст» с возможностью сменить до трёх образов и сочетанием дневного и импульсного света.',
			'image'       => STUDIOKISS_URI . '/assets/images/studio_interior_loft.jpg',
		),
		array(
			'id'          => 5,
			'title'       => 'Семейный архив в зале «Воздух»',
			'category'    => 'Семья',
			'cat_slug'    => 'semya',
			'price'       => '10 500 ₽',
			'duration'    => '1,5 часа · до 6 человек',
			'description' => 'Спокойная, вневременная съёмка семьи в просторном светлом зале. Консультация по палитре одежды входит в пакет.',
			'image'       => STUDIOKISS_URI . '/assets/images/studio_interior_classic.jpg',
		),
		array(
			'id'          => 6,
			'title'       => 'Визуал и контент для брендов',
			'category'    => 'Коммерция',
			'cat_slug'    => 'kommerciya',
			'price'       => '14 000 ₽',
			'duration'    => '2 часа · 50 фото и 5 видео',
			'description' => 'Системный пакет контента на месяц: имиджевые портреты, детали продукта, рабочие сцены и вертикальные ролики.',
			'image'       => STUDIOKISS_URI . '/assets/images/studio_interior_neon.jpg',
		),
		array(
			'id'          => 7,
			'title'       => 'Бизнес-портрет для прессы',
			'category'    => 'Портреты',
			'cat_slug'    => 'portrety',
			'price'       => '7 200 ₽',
			'duration'    => '1 час · 12 кадров',
			'description' => 'Строгие графичные портреты для руководителей, архитекторов, спикеров и корпоративных публикаций.',
			'image'       => STUDIOKISS_URI . '/assets/images/service_portrait.jpg',
		),
		array(
			'id'          => 8,
			'title'       => 'Семейная хроника: первый год',
			'category'    => 'Семья',
			'cat_slug'    => 'semya',
			'price'       => '9 400 ₽',
			'duration'    => '1 час · тихий тёплый зал',
			'description' => 'Деликатная съёмка в закрытом зале с мягким светом, отдельной зоной отдыха и быстрой подготовкой локации.',
			'image'       => STUDIOKISS_URI . '/assets/images/studio_interior_loft.jpg',
		),
		array(
			'id'          => 9,
			'title'       => 'Лукбук коллекции на циклораме',
			'category'    => 'Коммерция',
			'cat_slug'    => 'kommerciya',
			'price'       => '21 000 ₽',
			'duration'    => '3 часа · зал «Моно» включён',
			'description' => 'Каталожная и имиджевая съёмка новой коллекции одежды на угловой циклораме с ассистентом по свету.',
			'image'       => STUDIOKISS_URI . '/assets/images/studio_interior_neon.jpg',
		),
	);
}

// Ссылка на страницу по slug
function studiokiss_page_url( $slug ) {
	$page = get_page_by_path( $slug );
	if ( $page ) {
		return get_permalink( $page->ID );
	}
	return home_url( '/' . trim( $slug, '/' ) . '/' );
}

// Обработка заявки (используется и для AJAX, и для обычного POST)
function studiokiss_process_booking_submission( $data ) {
	$event = isset( $data['event'] ) ? sanitize_text_field( wp_unslash( $data['event'] ) ) : '';
	$name  = isset( $data['fio'] ) ? sanitize_text_field( wp_unslash( $data['fio'] ) ) : '';
	$phone = isset( $data['phone'] ) ? sanitize_text_field( wp_unslash( $data['phone'] ) ) : '';
	$email = isset( $data['email'] ) ? sanitize_email( wp_unslash( $data['email'] ) ) : '';
	$date  = isset( $data['event_date'] ) ? sanitize_text_field( wp_unslash( $data['event_date'] ) ) : '';

	$errors = array();
	if ( $event === '' ) {
		$errors[] = 'Укажите тип мероприятия.';
	}
	if ( mb_strlen( $name ) < 2 ) {
		$errors[] = 'Введите ваше ФИО.';
	}
	if ( mb_strlen( preg_replace( '/\D+/', '', $phone ) ) < 10 ) {
		$errors[] = 'Укажите корректный номер телефона.';
	}
	if ( ! is_email( $email ) ) {
		$errors[] = 'Укажите корректный адрес электронной почты.';
	}
	if ( $date === '' ) {
		$errors[] = 'Выберите предполагаемую дату мероприятия.';
	}

	if ( ! empty( $errors ) ) {
		return array(
			'ok'      => false,
			'message' => implode( ' ', $errors ),
		);
	}

	$content = sprintf(
		"Мероприятие: %s\nФИО: %s\nТелефон: %s\nEmail: %s\nПредполагаемая дата: %s",
		$event,
		$name,
		$phone,
		$email,
		$date
	);

	wp_insert_post(
		array(
			'post_type'    => 'studiokiss_booking',
			'post_status'  => 'publish',
			'post_title'   => sprintf( '%s — %s (%s)', $event, $name, $date ),
			'post_content' => $content,
		)
	);

	$admin_email = get_option( 'admin_email' );
	if ( is_email( $admin_email ) ) {
		@wp_mail( $admin_email, 'Новая заявка StudioKiss СПб: ' . $event, $content );
	}

	return array(
		'ok'      => true,
		'message' => sprintf( 'Заявка принята: %s — «%s» на %s. Администратор в СПб свяжется с вами в течение 15 минут.', $name, $event, $date ),
	);
}

function studiokiss_ajax_booking() {
	check_ajax_referer( 'studiokiss_booking_nonce', 'nonce' );
	$result = studiokiss_process_booking_submission( $_POST );
	if ( $result['ok'] ) {
		wp_send_json_success( $result );
	} else {
		wp_send_json_error( $result, 422 );
	}
}
add_action( 'wp_ajax_studiokiss_booking', 'studiokiss_ajax_booking' );
add_action( 'wp_ajax_nopriv_studiokiss_booking', 'studiokiss_ajax_booking' );

// Создаёт базовые страницы при активации темы
function studiokiss_create_default_pages() {
	$pages = array(
		'home'     => array( 'Главная', '' ),
		'about'    => array( 'О нас', 'page-about.php' ),
		'gallery'  => array( 'Галерея работ', 'page-gallery.php' ),
		'booking'  => array( 'Заказать мероприятие', 'page-booking.php' ),
		'services' => array( 'Наши услуги', 'page-services.php' ),
		'studios'  => array( 'Интерьерные студии', 'page-studios.php' ),
		'contacts' => array( 'Контакты', 'page-contacts.php' ),
	);

	$home_id = 0;
	foreach ( $pages as $slug => $meta ) {
		$existing = get_page_by_path( $slug );
		if ( ! $existing ) {
			$page_id = wp_insert_post(
				array(
					'post_title'  => $meta[0],
					'post_name'   => $slug,
					'post_status' => 'publish',
					'post_type'   => 'page',
				)
			);
			if ( $page_id && ! is_wp_error( $page_id ) && $meta[1] !== '' ) {
				update_post_meta( $page_id, '_wp_page_template', $meta[1] );
			}
		} else {
			$page_id = $existing->ID;
		}
		if ( $slug === 'home' ) {
			$home_id = $page_id;
		}
	}

	if ( $home_id ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home_id );
	}
}
add_action( 'after_switch_theme', 'studiokiss_create_default_pages' );
