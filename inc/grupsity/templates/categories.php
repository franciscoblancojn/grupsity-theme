<?php
/**
 * Grupsity: página de categorías (plantilla «Categorías (Grupsity)», diseño V1).
 *
 * El título y las migas de pan los pone la cabecera de página de Martfury. Aquí: el texto de la
 * página (o uno por defecto), los botones «Ver todos los productos» / «Ofertas» y una tarjeta por
 * sección con su imagen, número de productos y subcategorías (Grupsity_Categories_Page).
 *
 * @package Grupsity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$sections = Grupsity_Categories_Page::sections();
$offers   = Grupsity_Categories_Page::offers_term();

get_header();
?>
<div id="primary" class="content-area col-md-12 col-sm-12 col-xs-12">
	<main id="main" class="site-main gv1-cpage">
		<section class="gv1-cpage__intro">
			<div class="gv1-cpage__text">
				<?php
				$has_content = false;
				while ( have_posts() ) {
					the_post();
					if ( trim( get_the_content() ) ) {
						$has_content = true;
						the_content();
					}
				}
				if ( ! $has_content ) {
					echo '<p>Elige una sección para ver sus productos. Todos son originales y con envío a toda Colombia.</p>';
				}
				?>
			</div>
			<div class="gv1-cpage__actions">
				<a class="gv1-cpage__btn gv1-cpage__btn--primary" href="<?php echo esc_url( Grupsity_Categories_Page::shop_url() ); ?>">
					<?php echo Grupsity_Design_V1::icon( 'bag' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span>Ver todos los productos</span>
				</a>
				<?php if ( $offers ) : ?>
					<a class="gv1-cpage__btn gv1-cpage__btn--ghost" href="<?php echo esc_url( get_term_link( $offers ) ); ?>">
						<?php echo Grupsity_Design_V1::icon( 'tag' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span>Ofertas</span>
					</a>
				<?php endif; ?>
			</div>
		</section>

		<?php if ( $sections ) : ?>
			<ul class="gv1-cats">
				<?php
				foreach ( $sections as $section ) :
					$term     = $section['term'];
					$link     = get_term_link( $term );
					$children = get_terms(
						array(
							'taxonomy'   => 'product_cat',
							'parent'     => $term->term_id,
							'hide_empty' => true,
							'menu_order' => 'ASC',
						)
					);
					$children = is_wp_error( $children ) ? array() : $children;
					?>
					<li class="gv1-cats__card">
						<a class="gv1-cats__main" href="<?php echo esc_url( $link ); ?>">
							<span class="gv1-cats__img"><?php echo Grupsity_Categories_Page::image( $term ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<span class="gv1-cats__body">
								<span class="gv1-cats__icon"><?php echo Grupsity_Design_V1::icon( Grupsity_Design_V1::category_icon( $term ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								<span class="gv1-cats__text">
									<strong><?php echo esc_html( $section['title'] ); ?></strong>
									<?php $count = Grupsity_Categories_Page::product_count( $term ); ?>
									<span><?php echo esc_html( sprintf( 1 === $count ? '%d producto' : '%d productos', $count ) ); ?></span>
								</span>
								<?php echo Grupsity_Design_V1::icon( 'arrow', 'gv1-icon gv1-cats__arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</span>
						</a>
						<?php if ( $children ) : ?>
							<ul class="gv1-cats__children">
								<?php foreach ( $children as $child ) : ?>
									<li><a href="<?php echo esc_url( get_term_link( $child ) ); ?>"><?php echo esc_html( $child->name ); ?> <span>(<?php echo (int) Grupsity_Categories_Page::product_count( $child ); ?>)</span></a></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p>Todavía no hay categorías con productos.</p>
		<?php endif; ?>
	</main>
</div>
<?php
get_footer();
