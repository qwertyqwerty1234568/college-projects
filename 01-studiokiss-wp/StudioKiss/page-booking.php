<?php
/**
 * Template Name: Заказать мероприятие
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
$sk_phone = studiokiss_contact( 'phone' );
$sk_email = studiokiss_contact( 'email' );
?>
<section class="page-hero">
	<div class="container">
		<span class="eyebrow eyebrow--dark">Онлайн-бронирование</span>
		<h1>Заказать мероприятие</h1>
		<p class="page-lead">Опишите формат съёмки или события — администратор проверит расписание залов и перезвонит в течение 15 минут.</p>
	</div>
</section>

<section class="section section--paper">
	<div class="container">
		<div class="booking-frame">
			<div class="booking-copy">
				<div>
					<span class="eyebrow eyebrow--dark">Без предоплаты на этапе заявки</span>
					<h2>Резерв зала и команды</h2>
					<p>Оплата вносится только после подтверждения свободных слотов и согласования светового сетапа с администратором.</p>
				</div>

				<ul class="booking-perks">
					<li>Бесплатный перенос даты за 48 часов</li>
					<li>Помощь ассистента со светом Profoto / Aputure</li>
					<li>Гримёрка на 3 места за час до съёмки</li>
					<li>Закрытый договор для юридических лиц</li>
				</ul>

				<div class="booking-direct">
					<a href="tel:<?php echo esc_attr( preg_replace( '/[^+\d]/', '', $sk_phone ) ); ?>"><?php echo esc_html( $sk_phone ); ?></a>
					<a href="mailto:<?php echo esc_attr( $sk_email ); ?>"><?php echo esc_html( $sk_email ); ?></a>
				</div>
			</div>

			<form class="booking-form" method="post" action="#booking-page-form" id="booking-page-form" data-booking-form>
				<?php wp_nonce_field( 'studiokiss_booking_nonce', 'studiokiss_nonce' ); ?>
				<div class="form-row">
					<label for="pb-event"><span>01</span> Мероприятие</label>
					<select id="pb-event" name="event" required>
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
					<label for="pb-fio"><span>02</span> ФИО</label>
					<input type="text" id="pb-fio" name="fio" placeholder="Соколова Мария Андреевна" required>
				</div>

				<div class="form-grid-2">
					<div class="form-row">
						<label for="pb-phone"><span>03</span> Телефон</label>
						<input type="tel" id="pb-phone" name="phone" placeholder="+7 (921) 000-00-00" required>
					</div>
					<div class="form-row">
						<label for="pb-email"><span>04</span> Электронная почта</label>
						<input type="email" id="pb-email" name="email" placeholder="maria@example.ru" required>
					</div>
				</div>

				<div class="form-row">
					<label for="pb-date"><span>05</span> Предполагаемая дата</label>
					<input type="date" id="pb-date" name="event_date" required>
				</div>

				<button type="submit" name="studiokiss_booking_submit" value="1" class="btn btn-primary btn-block"><span>Отправить заявку</span><?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<div class="form-feedback" role="status" aria-live="polite" data-form-feedback></div>
			</form>
		</div>
	</div>
</section>
<?php
get_footer();
