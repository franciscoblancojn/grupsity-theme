<?php
/**
 * Grupsity: SEO general del sitio (complementa a Rank Math, que sigue siendo el plugin de SEO).
 *
 * - Portada: título y meta description si no tiene unos propios en Rank Math, y un H1 visible que dice qué se
 *   vende (el del logo, «Grupsity.Com», pasa a <p>).
 * - Páginas de `PAGE_SEO` (por slug): título, meta description y H1 visible si no tienen unos propios en Rank Math
 *   (Marcas no traía H1 y Contacto tomaba el correo como descripción). Filtro `grupsity_page_seo`.
 * - Schema: las páginas no son artículos, así que salen sin `Article` ni `Person`. El producto lleva `brand`,
 *   `mpn` (el SKU es la referencia del fabricante), `gtin` si WooCommerce lo tiene y su nombre sin el del sitio.
 * - `noindex` y fuera del sitemap: ofertas por porcentaje, archivos de atributos y páginas internas o de
 *   demostración.
 * - /llms.txt propio (el de Rank Math listaba el carrito y las entradas de demostración).
 *
 * Filtros: `grupsity_noindex_pages`, `grupsity_llms_txt` (false = dejar el de Rank Math).
 *
 * @package Grupsity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Grupsity_Site_Seo {

	/** Categoría de ofertas: ella se indexa; sus hijas (Ofertas 5 %, 10 %…), no. */
	const OFFERS_SLUG = 'oferta';

	/** Páginas (slug) que no aportan nada en Google. */
	const NOINDEX_PAGES = array(
		// De uso interno y sus duplicadas.
		'carrito-de-compras', 'carro', 'verificar', 'caja-tienda', 'mi-cuenta', 'mi-cuenta-2', 'comparar', 'comparar-2',
		'lista-de-deseos', 'lista-de-deseos-2', 'tu-visto-recientemente', 'seguimiento-de-pedidos', 'tienda-2',
		// De demostración del tema.
		'home-mobile-with-ajax', 'home-with-ajax', 'home-mobile', 'muy-pronto', 'carrusel-de-tiendas',
		// Con texto de relleno: quitarlas de aquí cuando tengan contenido real.
		'ofertas-del-dia',
	);

	const LLMS_CACHE = 'grupsity_llms_txt';

	const HOME_TITLE       = 'Relojes y Joyas de Marca en Colombia | Grupsity';
	const HOME_H1          = 'Relojes y joyas de marca para hombre y mujer';
	const HOME_DESCRIPTION = 'Relojes y joyas de marca para hombre y mujer: Guess, Citizen, Swatch, Bulova, Timex, Michael Kors y más. Compra en línea con envío a toda Colombia.';

	/** Por slug de página: title, description y h1 (null = el de siempre). */
	const PAGE_SEO = array(
		'marca'    => array(
			'title'       => 'Marcas de Relojes y Joyas en Colombia | Grupsity',
			'description' => 'Marcas de relojes y joyas en Grupsity: Guess, Swatch, Citizen, Skechers, Timex, Bulova, Michael Kors, Casio y más, con envío a toda Colombia.',
			'h1'          => 'Marcas de relojes y joyas',
		),
		'contacto' => array(
			'title'       => null,
			'description' => 'Contacta a Grupsity por correo o WhatsApp para resolver dudas sobre relojes, joyas, pedidos, envíos y garantías.',
			'h1'          => null,
		),
	);

	public static function init() {
		add_filter( 'rank_math/frontend/title', array( __CLASS__, 'title' ), 21 );
		add_filter( 'rank_math/frontend/description', array( __CLASS__, 'description' ), 21 );
		add_filter( 'rank_math/frontend/robots', array( __CLASS__, 'robots' ), 20 );
		add_filter( 'rank_math/sitemap/entry', array( __CLASS__, 'sitemap_entry' ), 20, 3 );
		add_filter( 'rank_math/sitemap/exclude_taxonomy', array( __CLASS__, 'exclude_taxonomy' ), 20, 2 );
		add_filter( 'rank_math/json_ld', array( __CLASS__, 'json_ld' ), 99 );
		add_filter( 'grupsity_site_title_tag', array( __CLASS__, 'site_title_tag' ) );
		add_action( 'martfury_after_header', array( __CLASS__, 'render_home_h1' ), 20 );
		add_action( 'template_redirect', array( __CLASS__, 'start_single_h1' ), 99 );
		add_action( 'init', array( __CLASS__, 'serve_llms_txt' ), 1 );
		foreach ( array( 'edited_term', 'created_term', 'delete_term', 'save_post_page', 'switch_theme' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'clear_llms_cache' ) );
		}
	}

	/** ¿La página tiene un valor propio en Rank Math? */
	public static function has_custom( $post_id, $key ) {
		return $post_id > 0 && '' !== trim( (string) get_post_meta( $post_id, $key, true ) );
	}

	// ------------------------------------------------------------------ portada y página de categorías

	/** Valor de `PAGE_SEO` para la página actual (title, description o h1), o null. */
	public static function page_seo( $key, $meta = '' ) {
		if ( ! is_page() || is_front_page() ) {
			return null;
		}
		$post = get_queried_object();
		$all  = (array) apply_filters( 'grupsity_page_seo', self::PAGE_SEO );
		if ( ! $post instanceof WP_Post || empty( $all[ $post->post_name ][ $key ] ) || ( $meta && self::has_custom( $post->ID, $meta ) ) ) {
			return null;
		}

		return (string) $all[ $post->post_name ][ $key ];
	}

	public static function title( $title ) {
		if ( is_front_page() && ! self::has_custom( (int) get_option( 'page_on_front' ), 'rank_math_title' ) ) {
			return self::HOME_TITLE;
		}
		$page = self::page_seo( 'title', 'rank_math_title' );

		return null !== $page ? $page : $title;
	}

	public static function description( $description ) {
		if ( is_front_page() && ! self::has_custom( (int) get_option( 'page_on_front' ), 'rank_math_description' ) ) {
			return self::HOME_DESCRIPTION;
		}
		$page = self::page_seo( 'description', 'rank_math_description' );
		if ( null !== $page ) {
			return $page;
		}
		if ( '' === trim( (string) $description ) && Grupsity_Categories_Page::is_categories_page() ) {
			return 'Todas las categorías de Grupsity: relojes y joyas para hombre y mujer por estilo, tipo y marca, con envío a toda Colombia.';
		}

		return $description;
	}

	public static function site_title_tag( $tag ) {
		return is_front_page() ? 'p' : $tag;
	}

	public static function render_home_h1() {
		if ( is_front_page() && ! is_paged() ) {
			echo '<div class="grupsity-home-title"><div class="container"><h1>' . esc_html( self::HOME_H1 ) . '</h1></div></div>';
		}
		$page = self::page_seo( 'h1' );
		if ( null !== $page ) {
			echo '<div class="grupsity-home-title"><div class="container"><h1>' . esc_html( $page ) . '</h1></div></div>';
		}
	}

	// ------------------------------------------------------------------ noindex y sitemap

	public static function is_noindex_term( $term ) {
		if ( ! $term instanceof WP_Term ) {
			return false;
		}
		if ( 0 === strpos( $term->taxonomy, 'pa_' ) ) {
			return true;
		}
		if ( 'product_cat' !== $term->taxonomy || ! $term->parent ) {
			return false;
		}
		$parent = get_term( $term->parent, 'product_cat' );

		return $parent instanceof WP_Term && self::OFFERS_SLUG === $parent->slug;
	}

	public static function is_noindex_page( $post ) {
		if ( ! $post instanceof WP_Post || 'page' !== $post->post_type || (int) get_option( 'page_on_front' ) === $post->ID ) {
			return false;
		}
		if ( function_exists( 'wc_get_page_id' ) ) {
			if ( wc_get_page_id( 'shop' ) === $post->ID ) {
				return false;
			}
			if ( in_array( $post->ID, array( wc_get_page_id( 'cart' ), wc_get_page_id( 'checkout' ), wc_get_page_id( 'myaccount' ) ), true ) ) {
				return true;
			}
		}

		return in_array( $post->post_name, (array) apply_filters( 'grupsity_noindex_pages', self::NOINDEX_PAGES ), true );
	}

	public static function robots( $robots ) {
		$object = get_queried_object();
		if ( ( is_tax() && self::is_noindex_term( $object ) ) || ( is_page() && self::is_noindex_page( $object ) ) ) {
			$robots           = (array) $robots;
			$robots['index']  = 'noindex';
			$robots['follow'] = 'follow';
		}

		return $robots;
	}

	public static function sitemap_entry( $url, $type = '', $object = null ) {
		if ( 'term' === $type && self::is_noindex_term( $object ) ) {
			return false;
		}
		if ( 'post' === $type && ! empty( $object->ID ) && self::is_noindex_page( get_post( (int) $object->ID ) ) ) {
			return false;
		}

		return $url;
	}

	public static function exclude_taxonomy( $exclude, $taxonomy = '' ) {
		return 0 === strpos( (string) $taxonomy, 'pa_' ) ? true : $exclude;
	}

	// ------------------------------------------------------------------ schema

	public static function json_ld( $data ) {
		if ( ! is_array( $data ) ) {
			return $data;
		}
		foreach ( $data as $key => $entity ) {
			$types = is_array( $entity ) ? (array) ( $entity['@type'] ?? array() ) : array();
			if ( is_page() && array_intersect( $types, array( 'Article', 'BlogPosting', 'NewsArticle', 'Person' ) ) ) {
				unset( $data[ $key ] );
			} elseif ( in_array( 'Product', $types, true ) && function_exists( 'is_product' ) && is_product() ) {
				$data[ $key ] = self::product_schema( $entity, wc_get_product( get_queried_object_id() ) );
			}
		}

		return $data;
	}

	/** Completa lo que falta; lo que Rank Math ya traiga no se cambia, salvo el nombre. */
	private static function product_schema( $entity, $product ) {
		if ( ! $product instanceof WC_Product ) {
			return $entity;
		}
		$entity['name'] = html_entity_decode( wp_strip_all_tags( $product->get_name() ), ENT_QUOTES, 'UTF-8' );

		if ( empty( $entity['brand'] ) && taxonomy_exists( 'product_brand' ) ) {
			$brands = get_the_terms( $product->get_id(), 'product_brand' );
			if ( is_array( $brands ) && $brands ) {
				$entity['brand'] = array(
					'@type' => 'Brand',
					'name'  => Grupsity_Archive_Seo::public_brand( html_entity_decode( $brands[0]->name, ENT_QUOTES, 'UTF-8' ) ),
				);
			}
		}
		if ( empty( $entity['mpn'] ) && '' !== (string) $product->get_sku() ) {
			$entity['mpn'] = $product->get_sku();
		}
		$gtin = method_exists( $product, 'get_global_unique_id' ) ? preg_replace( '/\D/', '', (string) $product->get_global_unique_id() ) : '';
		if ( in_array( strlen( $gtin ), array( 8, 12, 13, 14 ), true ) && ! array_intersect( array( 'gtin', 'gtin8', 'gtin12', 'gtin13', 'gtin14' ), array_keys( $entity ) ) ) {
			$entity['gtin'] = $gtin;
		}

		return $entity;
	}

	// ------------------------------------------------------------------ llms.txt

	public static function serve_llms_txt() {
		$path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$home = untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
		if ( $home . '/llms.txt' !== $path || ! apply_filters( 'grupsity_llms_txt', true ) ) {
			return;
		}
		// Las taxonomías de WooCommerce se registran en init (prioridad 5).
		add_action( 'wp_loaded', array( __CLASS__, 'print_llms_txt' ) );
	}

	public static function print_llms_txt() {
		$body = get_transient( self::LLMS_CACHE );
		if ( false === $body ) {
			$body = self::llms_txt();
			set_transient( self::LLMS_CACHE, $body, 6 * HOUR_IN_SECONDS );
		}
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- texto plano
		exit;
	}

	public static function clear_llms_cache() {
		delete_transient( self::LLMS_CACHE );
	}

	private static function plain( $html, $max = 220 ) {
		$text = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' ) ) );

		return function_exists( 'mb_strlen' ) && mb_strlen( $text ) > $max ? rtrim( mb_substr( $text, 0, $max - 1 ) ) . '…' : $text;
	}

	private static function line( $name, $url, $text = '' ) {
		if ( ! is_string( $url ) || '' === $url ) {
			return ''; // get_term_link() puede devolver WP_Error
		}

		return '- [' . self::plain( $name, 120 ) . '](' . $url . ')' . ( '' !== $text ? ': ' . $text : '' ) . "\n";
	}

	/** Categorías con productos y sus hijas, con el nombre completo. */
	private static function category_lines( $parent = 0, $indent = '' ) {
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $parent, 'hide_empty' => true ) );
		$out   = '';
		foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
			if ( self::is_noindex_term( $term ) || in_array( $term->slug, array( 'uncategorized', 'sin-categorizar' ), true ) ) {
				continue;
			}
			$out .= $indent . self::line( Grupsity_Archive_Seo::full_name( $term ), get_term_link( $term ), self::plain( $term->description ) );
			$out .= self::category_lines( $term->term_id, $indent . '  ' );
		}

		return $out;
	}

	/** Contenido de /llms.txt (Markdown, formato llmstxt.org). */
	public static function llms_txt() {
		$out  = "# Grupsity\n\n> Tienda en línea de relojes y joyas de marca para hombre y mujer, con envío a toda Colombia.\n\n";
		$out .= sprintf( "Catálogo: %d productos. Tienda: %s\n\n", (int) wp_count_posts( 'product' )->publish, function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) );

		$lines = self::category_lines();
		if ( '' !== $lines ) {
			$out .= "## Categorías\n\n" . $lines . "\n";
		}

		$brands = taxonomy_exists( 'product_brand' ) ? get_terms( array( 'taxonomy' => 'product_brand', 'hide_empty' => true ) ) : array();
		$lines  = '';
		foreach ( is_wp_error( $brands ) ? array() : $brands as $brand ) {
			$lines .= self::line( Grupsity_Archive_Seo::full_name( $brand ), get_term_link( $brand ), self::plain( $brand->description ) );
		}
		if ( '' !== $lines ) {
			$out .= "## Marcas\n\n" . $lines . "\n";
		}

		$skip  = array( (int) get_option( 'page_on_front' ), function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0 );
		$lines = '';
		foreach ( get_posts( array( 'post_type' => 'page', 'numberposts' => 60, 'orderby' => 'title', 'order' => 'ASC' ) ) as $page ) {
			$robots = (array) get_post_meta( $page->ID, 'rank_math_robots', true );
			if ( ! in_array( $page->ID, $skip, true ) && ! self::is_noindex_page( $page ) && ! in_array( 'noindex', $robots, true ) ) {
				$lines .= self::line( get_the_title( $page ), get_permalink( $page ) );
			}
		}
		if ( '' !== $lines ) {
			$out .= "## Información\n\n" . $lines . "\n";
		}

		return $out . "## Opcional\n\n" . self::line( 'Mapa del sitio', home_url( '/sitemap_index.xml' ) );
	}

	/**
	 * En móvil, Martfury pone el título de la página en un H1 dentro de la barra superior («header-go-back»).
	 * Si la página ya tiene su propio H1 (productos, políticas, «Sobre nosotras»…), ese pasa a texto para que haya uno solo.
	 * En páginas sin otro H1 (Contacto, blog) se deja como está.
	 */
	public static function start_single_h1() {
		if ( is_admin() || is_feed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		ob_start( array( __CLASS__, 'single_h1' ) );
	}

	public static function single_h1( $html ) {
		if ( false === strpos( $html, 'header-go-back' ) || substr_count( strtolower( $html ), '<h1' ) < 2 ) {
			return $html;
		}

		return (string) preg_replace(
			'#(<a\b[^>]*class="header-go-back[^"]*"[^>]*>\s*<i\b[^>]*></i>)\s*<h1>(.*?)</h1>#s',
			'$1<span class="grupsity-mobile-title">$2</span>',
			$html,
			1
		);
	}
}
