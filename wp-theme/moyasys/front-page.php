<?php
/**
 * Home page. Texts come from the Home page fields (Pages → Home),
 * cards from Solutions and Industries.
 *
 * @package Moyasys
 */

defined( 'ABSPATH' ) || exit;
get_header();

$moy_slides = array();
for ( $moy_i = 0; $moy_i < 4; $moy_i++ ) {
	$moy_t = moy_field( "hero.$moy_i.title" );
	if ( $moy_t ) {
		$moy_slides[] = $moy_i;
	}
}
?>
<main id="main">

<?php if ( $moy_slides ) : ?>
<section class="hero" data-slider aria-roledescription="carousel" aria-label="<?php echo esc_attr( moy_t( 'slider_label' ) ); ?>">
	<div class="slides">
		<?php foreach ( $moy_slides as $moy_n => $moy_i ) : ?>
			<?php
			$moy_tag  = 0 === $moy_n ? 'h1' : 'h2';
			$moy_l1   = moy_field( "hero.$moy_i.btn1_label" );
			$moy_l2   = moy_field( "hero.$moy_i.btn2_label" );
			$moy_art  = 'hero-' . ( ( $moy_i % 4 ) + 1 );
			?>
			<div class="slide<?php echo 0 === $moy_n ? ' active' : ''; ?>" role="group" aria-roledescription="slide" aria-label="<?php echo esc_attr( ( $moy_n + 1 ) . ' / ' . count( $moy_slides ) ); ?>">
				<div class="slide-bg" style="<?php echo esc_attr( moy_bg_style( moy_field( "hero.$moy_i.image" ), $moy_art, 'moy-hero' ) ); ?>"></div>
				<div class="container"><div class="slide-content">
					<?php if ( moy_field( "hero.$moy_i.eyebrow" ) ) : ?>
						<span class="eyebrow"><?php echo esc_html( moy_field( "hero.$moy_i.eyebrow" ) ); ?></span>
					<?php endif; ?>
					<<?php echo $moy_tag; // phpcs:ignore ?>><?php echo esc_html( moy_field( "hero.$moy_i.title" ) ); ?></<?php echo $moy_tag; // phpcs:ignore ?>>
					<?php if ( moy_field( "hero.$moy_i.text" ) ) : ?>
						<p><?php echo esc_html( moy_field( "hero.$moy_i.text" ) ); ?></p>
					<?php endif; ?>
					<div class="hero-actions">
						<?php if ( $moy_l1 ) : ?>
							<a class="btn btn-primary" href="<?php echo esc_url( moy_link( moy_field( "hero.$moy_i.btn1_link" ) ) ); ?>"><?php echo esc_html( $moy_l1 ); ?></a>
						<?php endif; ?>
						<?php if ( $moy_l2 ) : ?>
							<a class="btn btn-light" href="<?php echo esc_url( moy_link( moy_field( "hero.$moy_i.btn2_link" ) ) ); ?>"><?php echo esc_html( $moy_l2 ); ?></a>
						<?php endif; ?>
					</div>
				</div></div>
			</div>
		<?php endforeach; ?>
	</div>
	<?php if ( count( $moy_slides ) > 1 ) : ?>
	<div class="slider-controls"><div class="container">
		<div class="slider-dots">
			<?php foreach ( $moy_slides as $moy_n => $moy_i ) : ?>
				<button type="button" aria-label="<?php echo esc_attr( moy_t( 'goto' ) . ' ' . ( $moy_n + 1 ) ); ?>"<?php echo 0 === $moy_n ? ' aria-current="true"' : ''; ?>></button>
			<?php endforeach; ?>
		</div>
		<div class="slider-arrows">
			<button class="slider-arrow prev" type="button" aria-label="<?php echo esc_attr( moy_t( 'prev' ) ); ?>"><?php echo moy_icon( 'chevl' ); // phpcs:ignore ?></button>
			<button class="slider-arrow next" type="button" aria-label="<?php echo esc_attr( moy_t( 'next' ) ); ?>"><?php echo moy_icon( 'chev' ); // phpcs:ignore ?></button>
		</div>
	</div></div>
	<?php endif; ?>
</section>
<?php endif; ?>

<section class="section" id="about" aria-labelledby="about-h">
	<div class="container">
		<div class="about-grid">
			<div class="reveal">
				<span class="kicker"><?php echo esc_html( moy_field( 'about.kicker' ) ); ?></span>
				<h2 class="h2" id="about-h"><?php echo esc_html( moy_field( 'about.title' ) ); ?></h2>
			</div>
			<div class="about-text reveal"><?php echo moy_paragraphs( moy_field( 'about.text' ) ); // phpcs:ignore -- escaped inside. ?></div>
		</div>
		<div class="stats">
			<?php for ( $moy_i = 0; $moy_i < 4; $moy_i++ ) : ?>
				<?php if ( moy_field( "stats.$moy_i.title" ) ) : ?>
					<div class="stat reveal"><b><?php echo esc_html( moy_field( "stats.$moy_i.title" ) ); ?></b><span><?php echo esc_html( moy_field( "stats.$moy_i.text" ) ); ?></span></div>
				<?php endif; ?>
			<?php endfor; ?>
		</div>
	</div>
</section>

<?php $moy_solutions = moy_items( 'moy_solution' ); ?>
<?php if ( $moy_solutions ) : ?>
<section class="section section-tint" id="solutions" aria-labelledby="sol-h">
	<div class="container">
		<?php moy_section_head( moy_field( 'sol.kicker' ), moy_field( 'sol.title' ), moy_field( 'sol.lead' ), 'sol-h' ); ?>
		<div class="cards">
			<?php foreach ( $moy_solutions as $moy_p ) : ?>
				<?php
				$moy_name = moy_post_field( $moy_p->ID, 'title' );
				$moy_art  = moy_post_field( $moy_p->ID, 'main.art' );
				$moy_tech = moy_post_field( $moy_p->ID, 'main.tech' );
				$moy_mkts = moy_post_field( $moy_p->ID, 'main.markets' );
				?>
				<article class="card reveal">
					<div class="card-media" style="<?php echo esc_attr( moy_bg_style( get_post_thumbnail_id( $moy_p ), 'card-' . ( $moy_art ? $moy_art : 'control' ) ) ); ?>" role="img" aria-label="<?php echo esc_attr( $moy_name ); ?>"></div>
					<div class="card-body">
						<h3><?php echo esc_html( $moy_name ); ?></h3>
						<p><?php echo esc_html( moy_post_field( $moy_p->ID, 'main.desc' ) ); ?></p>
						<?php if ( $moy_tech ) : ?>
							<hr><h4><?php echo esc_html( moy_t( 'tech_h' ) ); ?></h4><p class="tags"><?php echo esc_html( $moy_tech ); ?></p>
						<?php endif; ?>
						<?php if ( $moy_mkts ) : ?>
							<hr><h4><?php echo esc_html( moy_t( 'markets_h' ) ); ?></h4><p class="tags"><?php echo esc_html( $moy_mkts ); ?></p>
						<?php endif; ?>
						<a class="text-link" href="<?php echo esc_url( moy_contact_url( 'type=expert&area=' . $moy_p->post_name ) ); ?>"><?php echo esc_html( moy_t( 'sol_link' ) ); ?> <?php echo moy_icon( 'arrow' ); // phpcs:ignore ?><span class="visually-hidden">: <?php echo esc_html( $moy_name ); ?></span></a>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<?php $moy_industries = moy_items( 'moy_industry' ); ?>
<?php if ( $moy_industries ) : ?>
<section class="section" id="industries" aria-labelledby="ind-h">
	<div class="container">
		<?php moy_section_head( moy_field( 'ind.kicker' ), moy_field( 'ind.title' ), moy_field( 'ind.lead' ), 'ind-h' ); ?>
		<div class="industries">
			<?php foreach ( $moy_industries as $moy_p ) : ?>
				<?php
				$moy_name = moy_post_field( $moy_p->ID, 'title' );
				$moy_art  = moy_post_field( $moy_p->ID, 'main.art' );
				?>
				<div class="industry reveal">
					<div class="circle" style="<?php echo esc_attr( moy_bg_style( get_post_thumbnail_id( $moy_p ), 'card-' . ( $moy_art ? $moy_art : 'industrial' ), 'moy-circle' ) ); ?>" role="img" aria-label="<?php echo esc_attr( $moy_name ); ?>"></div>
					<h3><?php echo esc_html( $moy_name ); ?></h3>
					<div class="bar"></div>
					<p><?php echo esc_html( moy_post_field( $moy_p->ID, 'main.desc' ) ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="section section-tint" aria-labelledby="why-h">
	<div class="container why-grid">
		<div class="reveal">
			<span class="kicker"><?php echo esc_html( moy_field( 'why.kicker' ) ); ?></span>
			<h2 class="h2" id="why-h"><?php echo esc_html( moy_field( 'why.title' ) ); ?></h2>
			<p><?php echo esc_html( moy_field( 'why.text' ) ); ?></p>
			<a class="btn btn-primary" href="<?php echo esc_url( moy_contact_url( 'type=expert' ) ); ?>"><?php echo esc_html( moy_t( 'cta_primary' ) ); ?></a>
		</div>
		<ul class="checks reveal">
			<?php for ( $moy_i = 0; $moy_i < 5; $moy_i++ ) : ?>
				<?php if ( moy_field( "why_items.$moy_i.title" ) ) : ?>
					<li><span class="tick"><?php echo moy_icon( 'check' ); // phpcs:ignore ?></span><div><strong><?php echo esc_html( moy_field( "why_items.$moy_i.title" ) ); ?></strong><span><?php echo esc_html( moy_field( "why_items.$moy_i.text" ) ); ?></span></div></li>
				<?php endif; ?>
			<?php endfor; ?>
		</ul>
	</div>
</section>

<section class="section" aria-labelledby="cta-h">
	<div class="container">
		<div class="cta-band reveal" style="<?php echo esc_attr( '--art:url(' . MOY_URI . '/assets/img/art/hero-2.svg)' ); ?>">
			<div><h2 id="cta-h"><?php echo esc_html( moy_field( 'cta.title' ) ); ?></h2><p><?php echo esc_html( moy_field( 'cta.text' ) ); ?></p></div>
			<div class="hero-actions">
				<a class="btn btn-primary" href="<?php echo esc_url( moy_contact_url( 'type=expert' ) ); ?>"><?php echo esc_html( moy_t( 'cta_primary' ) ); ?></a>
				<a class="btn btn-light" href="<?php echo esc_url( moy_whatsapp_url() ); ?>" target="_blank" rel="noopener"><?php echo esc_html( moy_t( 'cta_wa' ) ); ?></a>
			</div>
		</div>
	</div>
</section>

</main>
<?php
get_footer();
