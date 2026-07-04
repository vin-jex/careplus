<?php get_header(); ?>

<section class="section">
	<div class="container" style="max-width:760px;">
		<?php while ( have_posts() ) : the_post(); ?>
			<h1><?php the_title(); ?></h1>
			<div class="entry-content"><?php the_content(); ?></div>
		<?php endwhile; ?>
	</div>
</section>

<?php get_footer(); ?>

