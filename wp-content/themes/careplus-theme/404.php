<?php
/**
 * Template: 404 Not Found
 */
get_header(); ?>

<section class="section">
	<div class="container" style="text-align:center; max-width:520px;">
		<span class="eyebrow">Error 404</span>
		<h1>Page Not Found</h1>
		<p>The page you're looking for doesn't exist or may have moved.</p>
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn-primary"><?php echo careplus_icon( 'home' ); ?> Back to Home</a>
	</div>
</section>

<?php get_footer(); ?>
