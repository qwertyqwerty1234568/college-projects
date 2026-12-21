<?php
/* Шапка сайта */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$sk_phone      = studiokiss_contact( 'phone' );
$sk_email      = studiokiss_contact( 'email' );
$sk_vk         = studiokiss_contact( 'vk' );
$sk_telegram   = studiokiss_contact( 'telegram' );
$sk_instagram  = studiokiss_contact( 'instagram' );
$sk_phone_href = 'tel:' . preg_replace( '/[^+\d]/', '', $sk_phone );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header class="site-header" id="top">
	<div class="header-grid">
		<a class="brand-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<span class="brand-mark" aria-hidden="true">SK</span>
			<span class="brand-text">
				<span class="brand-name">StudioKiss<sup>®</sup></span>
				<span class="brand-tag">Санкт-Петербург</span>
			</span>
		</a>

		<nav class="primary-nav" id="primary-nav" aria-label="Основная навигация" data-nav>
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'nav-list',
					)
				);
			} else {
				?>
				<ul class="nav-list">
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="<?php echo is_front_page() ? 'is-active' : ''; ?>">Главная</a></li>
					<li><a href="<?php echo esc_url( studiokiss_page_url( 'about' ) ); ?>" class="<?php echo is_page( 'about' ) ? 'is-active' : ''; ?>">О нас</a></li>
					<li><a href="<?php echo esc_url( studiokiss_page_url( 'gallery' ) ); ?>" class="<?php echo is_page( 'gallery' ) ? 'is-active' : ''; ?>">Галерея</a></li>
					<li><a href="<?php echo esc_url( studiokiss_page_url( 'services' ) ); ?>" class="<?php echo is_page( 'services' ) ? 'is-active' : ''; ?>">Услуги</a></li>
					<li><a href="<?php echo esc_url( studiokiss_page_url( 'studios' ) ); ?>" class="<?php echo is_page( 'studios' ) ? 'is-active' : ''; ?>">Студии</a></li>
					<li><a href="<?php echo esc_url( studiokiss_page_url( 'contacts' ) ); ?>" class="<?php echo is_page( 'contacts' ) ? 'is-active' : ''; ?>">Контакты</a></li>
				</ul>
				<?php
			}
			?>

			<div class="nav-mobile-meta">
				<div>
					<a href="<?php echo esc_url( $sk_phone_href ); ?>"><?php echo esc_html( $sk_phone ); ?></a><br>
					<a href="mailto:<?php echo esc_attr( $sk_email ); ?>"><?php echo esc_html( $sk_email ); ?></a>
				</div>
				<div class="nav-mobile-socials" aria-label="Социальные сети StudioKiss">
					<a href="<?php echo esc_url( $sk_vk ); ?>" target="_blank" rel="noopener noreferrer" aria-label="ВКонтакте" class="social-btn">VK</a>
					<a href="<?php echo esc_url( $sk_telegram ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Telegram" class="social-btn">TG</a>
					<a href="<?php echo esc_url( $sk_instagram ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Behance" class="social-btn">BE</a>
				</div>
				<a href="<?php echo esc_url( is_front_page() ? '#booking' : studiokiss_page_url( 'booking' ) ); ?>" class="btn btn-primary btn-block"><span>Заказать мероприятие</span><?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			</div>
		</nav>

		<div class="header-right">
			<div class="header-contacts">
				<a href="<?php echo esc_url( $sk_phone_href ); ?>"><?php echo esc_html( $sk_phone ); ?></a>
				<a href="mailto:<?php echo esc_attr( $sk_email ); ?>"><?php echo esc_html( $sk_email ); ?></a>
			</div>
			<div class="header-socials" aria-label="Социальные сети StudioKiss">
				<a href="<?php echo esc_url( $sk_vk ); ?>" target="_blank" rel="noopener noreferrer" aria-label="ВКонтакте" class="social-btn">VK</a>
				<a href="<?php echo esc_url( $sk_telegram ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Telegram" class="social-btn">TG</a>
				<a href="<?php echo esc_url( $sk_instagram ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Behance" class="social-btn">BE</a>
			</div>
			<a href="<?php echo esc_url( is_front_page() ? '#booking' : studiokiss_page_url( 'booking' ) ); ?>" class="header-cta"><span>Заявка</span><?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		</div>

		<button class="burger-btn" type="button" aria-label="Открыть меню" aria-expanded="false" aria-controls="primary-nav" data-burger>
			<span></span>
			<span></span>
			<span></span>
		</button>
	</div>
</header>

<main class="site-main">
