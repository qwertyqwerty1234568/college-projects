<?php
/**
 * Template Name: О нас
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<section class="page-hero">
	<div class="container">
		<span class="eyebrow eyebrow--dark">01 · Манифест и команда</span>
		<h1>О фотостудии «StudioKiss»</h1>
		<p class="page-lead">Мы построили в центре Петербурга пространство для точной, выразительной фотографии — без визуального шума, с дисциплиной света и уважением к каждому кадру.</p>
	</div>
</section>

<section class="section section--paper">
	<div class="container">
		<div class="about-grid">
			<div class="about-media">
				<img src="<?php echo esc_url( has_post_thumbnail() ? get_the_post_thumbnail_url( get_the_ID(), 'studiokiss-banner' ) : STUDIOKISS_URI . '/assets/images/studio_interior_loft.jpg' ); ?>" alt="Интерьер фотодома StudioKiss в Санкт-Петербурге">
			</div>
			<div class="about-copy">
				<span class="eyebrow eyebrow--dark">Санкт-Петербург · с 2019 года</span>
				<h2>Архитектура, свет и чистый редакционный кадр</h2>
				<?php
				if ( have_posts() && trim( get_the_content() ) !== '' ) {
					while ( have_posts() ) {
						the_post();
						the_content();
					}
				} else {
					?>
					<p>«StudioKiss» основан командой петербургских фотографов и светооператоров как независимая площадка нового формата. Три зала общей площадью 275 м² спроектированы вокруг естественного света и строгой геометрии плоскостей.</p>
					<p>Мы ведём индивидуальные, свадебные, семейные и коммерческие проекты: от камерных портретов для прессы до масштабных лукбуков и предметных кампейнов для российских и международных брендов.</p>
					<?php
				}
				?>
				<div class="stats-row">
					<div class="stat-box">
						<span class="stat-value">03</span>
						<span class="stat-label">архитектурных зала</span>
					</div>
					<div class="stat-box">
						<span class="stat-value">275</span>
						<span class="stat-label">м² пространства</span>
					</div>
					<div class="stat-box">
						<span class="stat-value">5 200+</span>
						<span class="stat-label">снятых проектов</span>
					</div>
				</div>
				<div>
					<a href="<?php echo esc_url( studiokiss_page_url( 'booking' ) ); ?>" class="btn btn-primary"><span>Записаться на съёмку</span><?php echo studiokiss_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
			</div>
		</div>
	</div>
</section>
<?php
get_footer();
