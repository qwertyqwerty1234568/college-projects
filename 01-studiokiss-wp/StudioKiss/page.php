<?php
/* Шаблон обычной страницы */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<section class="page-hero">
		<div class="container">
			<span class="eyebrow eyebrow--dark">StudioKiss®</span>
			<h1><?php the_title(); ?></h1>
		</div>
	</section>
	<section class="section section--paper">
		<div class="container entry-content">
			<?php the_content(); ?>
		</div>
	</section>
	<?php
endwhile;
get_footer();
