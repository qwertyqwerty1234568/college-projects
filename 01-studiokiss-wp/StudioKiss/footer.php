<?php
/* Подвал сайта */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$sk_phone     = studiokiss_contact( 'phone' );
$sk_email     = studiokiss_contact( 'email' );
$sk_address   = studiokiss_contact( 'address' );
$sk_hours     = studiokiss_contact( 'hours' );
$sk_company   = studiokiss_contact( 'company' );
$sk_vk        = studiokiss_contact( 'vk' );
$sk_telegram  = studiokiss_contact( 'telegram' );
$sk_instagram = studiokiss_contact( 'instagram' );
?>
</main>

<footer class="site-footer">
	<div class="container">
		<div class="footer-grid">
			<div class="footer-cell">
				<a class="brand-logo brand-logo--light" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<span class="brand-mark" aria-hidden="true">SK</span>
					<span class="brand-text">
						<span class="brand-name">StudioKiss<sup>®</sup></span>
						<span class="brand-tag">Санкт-Петербург</span>
					</span>
				</a>
				<p class="footer-lead">Три архитектурных зала в центре Петербурга и команда продакшна для свадеб, портретов и брендов.</p>
				<div class="social-links social-links--footer">
					<a href="<?php echo esc_url( $sk_vk ); ?>" target="_blank" rel="noopener noreferrer" class="social-btn" aria-label="ВКонтакте">VK</a>
					<a href="<?php echo esc_url( $sk_telegram ); ?>" target="_blank" rel="noopener noreferrer" class="social-btn" aria-label="Telegram">TG</a>
					<a href="<?php echo esc_url( $sk_instagram ); ?>" target="_blank" rel="noopener noreferrer" class="social-btn" aria-label="Behance">BE</a>
				</div>
			</div>

			<div class="footer-cell">
				<h3 class="footer-title">Навигация</h3>
				<?php
				if ( has_nav_menu( 'footer' ) ) {
					wp_nav_menu(
						array(
							'theme_location' => 'footer',
							'container'      => false,
							'menu_class'     => 'footer-menu',
						)
					);
				} else {
					?>
					<ul class="footer-menu">
						<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Главная</a></li>
						<li><a href="<?php echo esc_url( studiokiss_page_url( 'about' ) ); ?>">О нас</a></li>
						<li><a href="<?php echo esc_url( studiokiss_page_url( 'gallery' ) ); ?>">Галерея работ</a></li>
						<li><a href="<?php echo esc_url( studiokiss_page_url( 'booking' ) ); ?>">Заказать мероприятие</a></li>
						<li><a href="<?php echo esc_url( studiokiss_page_url( 'services' ) ); ?>">Наши услуги</a></li>
						<li><a href="<?php echo esc_url( studiokiss_page_url( 'studios' ) ); ?>">Интерьерные студии</a></li>
						<li><a href="<?php echo esc_url( studiokiss_page_url( 'contacts' ) ); ?>">Контакты</a></li>
					</ul>
					<?php
				}
				?>
			</div>

			<div class="footer-cell">
				<h3 class="footer-title">Контакты</h3>
				<ul class="footer-contacts">
					<li><a href="tel:<?php echo esc_attr( preg_replace( '/[^+\d]/', '', $sk_phone ) ); ?>"><?php echo esc_html( $sk_phone ); ?></a></li>
					<li><a href="mailto:<?php echo esc_attr( $sk_email ); ?>"><?php echo esc_html( $sk_email ); ?></a></li>
					<li><?php echo esc_html( $sk_address ); ?></li>
					<li><?php echo esc_html( $sk_hours ); ?></li>
				</ul>
			</div>

			<div class="footer-cell">
				<h3 class="footer-title">Реквизиты организации</h3>
				<p class="footer-requisites"><?php echo esc_html( $sk_company ); ?></p>
				<p class="footer-requisites">Р/с 40702810755000192841<br>Северо-Западный банк ПАО Сбербанк<br>г. Санкт-Петербург · БИК 044030653</p>
			</div>
		</div>
	</div>

	<div class="footer-bottom">
		<div class="container footer-bottom-inner">
			<span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> ООО «СтудиоКисс СПб», все права защищены</span>
			<a href="#top" class="back-to-top"><span>Наверх</span><?php echo studiokiss_icon( 'arrow-up' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
