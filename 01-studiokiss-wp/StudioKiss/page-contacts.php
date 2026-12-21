<?php
/**
 * Template Name: Контакты
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
$sk_phone     = studiokiss_contact( 'phone' );
$sk_phone_ext = studiokiss_contact( 'phone_ext' );
$sk_email     = studiokiss_contact( 'email' );
$sk_address   = studiokiss_contact( 'address' );
$sk_hours     = studiokiss_contact( 'hours' );
$sk_company   = studiokiss_contact( 'company' );
?>
<section class="page-hero">
	<div class="container">
		<span class="eyebrow eyebrow--dark">03 · Локация и связь</span>
		<h1>Контакты</h1>
		<p class="page-lead">Фотодом расположен в Центральном районе Санкт-Петербурга, в 6 минутах пешком от станции метро «Чернышевская».</p>
	</div>
</section>

<section class="section section--paper">
	<div class="container">
		<div class="contacts-grid">
			<div class="contacts-card">
				<h2>Информация о компании</h2>
				<p>ООО «СтудиоКисс СПб» принимает заявки на индивидуальные, свадебные, семейные и коммерческие съёмки, а также сдаёт залы «Контраст», «Моно» и «Воздух» в почасовую аренду.</p>

				<dl class="contacts-list">
					<div>
						<dt>Адрес</dt>
						<dd><?php echo esc_html( $sk_address ); ?></dd>
					</div>
					<div>
						<dt>Телефоны</dt>
						<dd>
							<a href="tel:<?php echo esc_attr( preg_replace( '/[^+\d]/', '', $sk_phone ) ); ?>"><?php echo esc_html( $sk_phone ); ?></a> (администратор)<br>
							<a href="tel:<?php echo esc_attr( preg_replace( '/[^+\d]/', '', $sk_phone_ext ) ); ?>"><?php echo esc_html( $sk_phone_ext ); ?></a> (продакшн и бренды)
						</dd>
					</div>
					<div>
						<dt>Электронная почта</dt>
						<dd><a href="mailto:<?php echo esc_attr( $sk_email ); ?>"><?php echo esc_html( $sk_email ); ?></a></dd>
					</div>
					<div>
						<dt>Режим работы</dt>
						<dd><?php echo esc_html( $sk_hours ); ?></dd>
					</div>
					<div>
						<dt>Реквизиты</dt>
						<dd><?php echo esc_html( $sk_company ); ?></dd>
					</div>
				</dl>

				<div>
					<a href="<?php echo esc_url( studiokiss_page_url( 'booking' ) ); ?>" class="btn btn-primary"><span>Оставить заявку</span><?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
			</div>

			<div class="map-blueprint">
				<div class="map-crosshair">
					<span class="map-crosshair-dot" aria-hidden="true"></span>
					<span>59.9394° N, 30.3541° E</span>
				</div>
				<div class="map-card">
					<span class="eyebrow eyebrow--light">СПб · Центр</span>
					<h3>StudioKiss — Некрасова, 39Б</h3>
					<p><?php echo esc_html( $sk_address ); ?></p>
					<p class="map-note">м. Чернышевская · двор 2 · домофон 39Б</p>
				</div>
			</div>
		</div>
	</div>
</section>
<?php
get_footer();
