<?php
/**
 * Grupsity: página de categorías (como /tienda/categorias/ de TeDotamos).
 *
 * - Plantilla de página «Categorías (Grupsity)» (se registra siempre, para poder asignarla).
 *   La página se crea con el botón de Apariencia → Grupsity → General → «Página de categorías»
 *   (hija de la página de la tienda → /tienda/categorias/).
 * - La página muestra una cabecera y una tarjeta por sección (Relojes para Hombre, Relojes para
 *   Dama, Joyas…) con imagen, número de productos y sus subcategorías. Las secciones salen de
 *   la opción v1_categories_sections (`Título|slug-de-la-categoría`, una por línea); vacía =
 *   DEFAULT_SECTIONS. Si ninguna existe o tiene productos, las categorías principales.
 * - Imagen de cada tarjeta: la de la categoría (Productos → Categorías → Miniatura) o, si no
 *   tiene, la foto del producto más reciente de esa categoría.
 * - En la portada, los enlaces que van a la tienda (/tienda/) pasan a ir a esta página, para que
 *   el visitante elija primero la sección. Solo si la página existe.
 *
 * @package Grupsity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Grupsity_Categories_Page {

	const TEMPLATE = 'grupsity-categorias.php';

	const DEFAULT_SECTIONS = "Relojes para Hombre|hombre\nRelojes para Dama|mujer\nJoyas|joyas\nOfertas|oferta";

	public static function init() {
		add_filter( 'theme_page_templates', array( __CLASS__, 'register_template' ) );
		add_action( 'admin_post_grupsity_categories_page', array( __CLASS__, 'handle_create' ) );
		add_filter( 'request', array( __CLASS__, 'fix_request' ) );
		if ( 'v1' !== Grupsity_Designs::current() ) {
			return;
		}
		add_filter( 'template_include', array( __CLASS__, 'template_include' ), 100 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'elementor/frontend/the_content', array( __CLASS__, 'home_shop_links' ) );
	}

	/**
	 * /tienda/categorias/ daba 404: las reglas de URL de los productos y categorías sin base
	 * (Premmerce Permalink Manager / WooCommerce) capturan «tienda/…» antes que las de páginas y
	 * buscan un producto o categoría «categorias». Si la ruta pedida es exactamente la de la
	 * página de categorías, se carga la página. No toca las reglas guardadas (sin flush).
	 */
	public static function fix_request( $vars ) {
		if ( is_admin() || empty( $_SERVER['REQUEST_URI'] ) ) {
			return $vars;
		}
		$path = trim( (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$home = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
		if ( '' !== $home && 0 === strpos( $path, $home . '/' ) ) {
			$path = substr( $path, strlen( $home ) + 1 );
		}
		if ( '' === $path ) {
			return $vars;
		}
		$id = self::page_id();
		if ( ! $id || rawurldecode( $path ) !== get_page_uri( $id ) ) {
			return $vars;
		}

		return array( 'pagename' => get_page_uri( $id ) );
	}

	public static function register_template( $templates ) {
		$templates[ self::TEMPLATE ] = 'Categorías (Grupsity)';

		return $templates;
	}

	public static function is_categories_page() {
		return is_page() && self::TEMPLATE === get_page_template_slug();
	}

	public static function template_include( $template ) {
		if ( ! self::is_categories_page() ) {
			return $template;
		}
		$file = __DIR__ . '/templates/categories.php';

		return file_exists( $file ) ? $file : $template;
	}

	public static function body_class( $classes ) {
		if ( self::is_categories_page() ) {
			$classes[] = 'gv1-categories-page';
		}

		return $classes;
	}

	/** Página publicada con la plantilla de categorías (0 si no hay). */
	public static function page_id() {
		static $id = null;
		if ( null !== $id ) {
			return $id;
		}
		$pages = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'meta_key'       => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => self::TEMPLATE, // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'         => 'ids',
			)
		);

		$id = $pages ? (int) $pages[0] : 0;

		return $id;
	}

	public static function shop_url() {
		return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	}

	/** URL de la página de categorías; si no existe, la tienda. */
	public static function url() {
		$id = self::page_id();

		return $id ? get_permalink( $id ) : self::shop_url();
	}

	/**
	 * Secciones de la página: `Título|slug` por línea. Vacío = categorías principales.
	 *
	 * @return array[] Cada una: term (WP_Term), title.
	 */
	public static function sections() {
		$raw = trim( (string) Grupsity_Admin::get_option( 'v1_categories_sections' ) );
		$raw = '' === $raw ? self::DEFAULT_SECTIONS : $raw;
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );
			if ( count( $parts ) < 2 || '' === $parts[1] ) {
				continue;
			}
			$term = ctype_digit( $parts[1] ) ? get_term( (int) $parts[1], 'product_cat' ) : get_term_by( 'slug', sanitize_title( $parts[1] ), 'product_cat' );
			if ( $term && ! is_wp_error( $term ) && self::product_count( $term ) > 0 ) {
				$out[] = array(
					'term'  => $term,
					'title' => '' !== $parts[0] ? $parts[0] : $term->name,
				);
			}
		}
		if ( ! $out ) {
			foreach ( Grupsity_Design_V1::top_categories() as $term ) {
				$out[] = array(
					'term'  => $term,
					'title' => $term->name,
				);
			}
		}

		return $out;
	}

	/**
	 * Productos de la categoría contando sus subcategorías. WooCommerce guarda ese total en
	 * product_count_product_cat; $term->count solo cuenta los asignados directamente (Joyas
	 * salía con «1 producto» y tiene 35 en Mujer).
	 */
	public static function product_count( $term ) {
		$total = get_term_meta( $term->term_id, 'product_count_product_cat', true );

		return '' !== $total && false !== $total ? max( (int) $total, (int) $term->count ) : (int) $term->count;
	}

	/**
	 * Subcategorías (con productos) que se muestran en la tarjeta. Si la sección tiene una sola
	 * subcategoría y esta tiene las suyas (Joyas → Mujer → Aretes, Brazaletes…), se muestran las
	 * de ese nivel, que son las que sirven para elegir.
	 *
	 * @return WP_Term[]
	 */
	public static function children( $term ) {
		$children = self::direct_children( $term->term_id );
		if ( 1 === count( $children ) ) {
			$grandchildren = self::direct_children( $children[0]->term_id );
			if ( $grandchildren ) {
				return $grandchildren;
			}
		}

		return $children;
	}

	private static function direct_children( $parent_id ) {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'parent'     => $parent_id,
				'hide_empty' => true,
				'menu_order' => 'ASC',
			)
		);

		return is_wp_error( $terms ) ? array() : array_values( $terms );
	}

	/** Imagen de la tarjeta: miniatura de la categoría o foto del producto más reciente. */
	public static function image( $term ) {
		$thumb_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		if ( ! $thumb_id ) {
			$ids = get_posts(
				array(
					'post_type'      => 'product',
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'meta_key'       => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery
					'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
						array(
							'taxonomy' => 'product_cat',
							'field'    => 'term_id',
							'terms'    => $term->term_id,
						),
					),
				)
			);
			$thumb_id = $ids ? (int) get_post_thumbnail_id( $ids[0] ) : 0;
		}
		if ( $thumb_id ) {
			return wp_get_attachment_image( $thumb_id, 'woocommerce_thumbnail', false, array( 'alt' => $term->name, 'loading' => 'lazy' ) );
		}

		return function_exists( 'wc_placeholder_img' ) ? wc_placeholder_img( 'woocommerce_thumbnail' ) : '';
	}

	public static function offers_term() {
		foreach ( array( 'ofertas', 'oferta' ) as $slug ) {
			$term = get_term_by( 'slug', $slug, 'product_cat' );
			if ( $term && ! is_wp_error( $term ) && self::product_count( $term ) > 0 ) {
				return $term;
			}
		}

		return null;
	}

	/**
	 * Portada: los enlaces a la tienda llevan a la página de categorías (si existe).
	 */
	public static function home_shop_links( $content ) {
		if ( ! is_front_page() || ! self::page_id() ) {
			return $content;
		}
		$shop = untrailingslashit( self::shop_url() );
		$to   = esc_url( self::url() );

		return preg_replace( '#href=(["\'])' . preg_quote( $shop, '#' ) . '/?\1#', 'href=$1' . $to . '$1', $content );
	}

	// ------------------------------------------------------------------ admin

	/** Botón «Crear página Categorías» (Apariencia → Grupsity → General). */
	public static function render_admin() {
		$id   = self::page_id();
		$shop = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
		?>
		<h2 class="title">Página de categorías</h2>
		<p>Muestra las secciones de la tienda (Relojes para Hombre, Relojes para Dama, Joyas…) con sus subcategorías, como en TeDotamos. En la portada, los enlaces a la tienda llevan a esta página.</p>
		<?php if ( $id ) : ?>
			<p>✅ <a href="<?php echo esc_url( get_permalink( $id ) ); ?>" target="_blank"><?php echo esc_html( get_permalink( $id ) ); ?></a> · <a href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>">Editar</a> (el texto que escribas en la página sale en la cabecera).</p>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="grupsity_categories_page">
				<?php wp_nonce_field( 'grupsity_categories_page' ); ?>
				<p>⚠️ No existe. <?php submit_button( $shop ? 'Crear página «Categorías» en /tienda/categorias/' : 'Crear página «Categorías»', 'primary', 'submit', false ); ?></p>
			</form>
		<?php endif; ?>
		<?php
	}

	public static function handle_create() {
		if ( ! current_user_can( 'edit_pages' ) || ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( 'No tienes permisos para esta acción.', 403 );
		}
		check_admin_referer( 'grupsity_categories_page' );
		$ok      = true;
		$message = 'La página de categorías ya existe.';
		if ( ! self::page_id() ) {
			$page_id = wp_insert_post(
				array(
					'post_type'   => 'page',
					'post_status' => 'publish',
					'post_title'  => 'Categorías',
					'post_name'   => 'categorias',
					'post_parent' => function_exists( 'wc_get_page_id' ) ? max( 0, (int) wc_get_page_id( 'shop' ) ) : 0,
				),
				true
			);
			$ok = ! is_wp_error( $page_id );
			if ( $ok ) {
				update_post_meta( $page_id, '_wp_page_template', self::TEMPLATE );
				$message = 'Se creó la página «Categorías»: ' . get_permalink( $page_id ) . '. Purga la caché para que la portada enlace a ella.';
			} else {
				$message = $page_id->get_error_message();
			}
		}
		set_transient( 'grupsity_admin_message', array( 'text' => $message, 'ok' => $ok ), 60 );
		wp_safe_redirect( Grupsity_Admin::page_url( 'general' ) );
		exit;
	}
}
