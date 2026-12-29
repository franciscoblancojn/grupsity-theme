<?php
/**
 * Grupsity: menos ruido de rastreadores (bots) en el catálogo.
 *
 * Los registros de Hostinger (28-dic-2026) mostraron cientos de IPs distintas pidiendo `?add-to-cart=ID` en los listados
 * (una petición GET agrega el producto al carrito y WooCommerce / Facebook for WooCommerce lo cuenta como `AddToCart`),
 * y miles de peticiones a filtros, comparar y favoritos. Aquí:
 *
 * 1. El botón «Añadir al carrito» de los listados ya no enlaza a `?add-to-cart=ID`: enlaza a la ficha del producto.
 *    El clic sigue añadiendo por AJAX (WooCommerce usa `data-product_id`, no el `href`). Sin JavaScript, el clic lleva
 *    a la ficha, donde el formulario añade por POST. Solo se cambia si el
 *    botón lleva la clase `ajax_add_to_cart`; en cualquier otro caso (AJAX apagado, variables, agrupados, externos) no
 *    se toca nada. La barra fija de la ficha (`sticky-product-info.php`) también enlaza a la ficha.
 * 2. `robots.txt` pide no rastrear los filtros y las acciones del catálogo (ordenar, marca, precio, atributos,
 *    comparar, favoritos). Solo lo respetan los rastreadores que cumplen las reglas.
 *
 * Filtros: `grupsity_loop_add_to_cart_safe_url` (false = dejar el enlace original),
 *          `grupsity_robots_disallow` (lista de reglas `Disallow` añadidas a robots.txt).
 *
 * @package Grupsity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Grupsity_Bots {

	public static function init() {
		add_filter( 'woocommerce_loop_add_to_cart_link', array( __CLASS__, 'loop_link' ), 20, 2 );
		add_filter( 'robots_txt', array( __CLASS__, 'robots_txt' ), 99, 2 );
	}

	/**
	 * Botón del listado: si es de AJAX (clase `ajax_add_to_cart`), su `href` pasa de `?add-to-cart=ID` a la ficha.
	 * Solo se toca el HTML de ese botón; otros usos de `add_to_cart_url()` (favoritos, comparar…) quedan igual.
	 *
	 * @param string     $html    HTML del enlace.
	 * @param WC_Product $product Producto.
	 * @return string
	 */
	public static function loop_link( $html, $product ) {
		if ( ! $product instanceof WC_Product || false === strpos( $html, 'ajax_add_to_cart' ) ) {
			return $html;
		}
		if ( ! apply_filters( 'grupsity_loop_add_to_cart_safe_url', true, $product ) ) {
			return $html;
		}
		$permalink = esc_url( $product->get_permalink() );
		return preg_replace_callback(
			'/\shref="[^"]*[?&](?:amp;|#038;)?add-to-cart=\d+[^"]*"/',
			function () use ( $permalink ) {
				return ' href="' . $permalink . '"';
			},
			$html,
			1
		);
	}

	/** Reglas que se añaden a robots.txt (comodines `*` que entienden Google, Bing y otros). */
	public static function disallow_rules() {
		$rules = array(
			'/*?orderby=',
			'/*?*orderby=',
			'/*?*product_brand=',
			'/*?*min_price=',
			'/*?*max_price=',
			'/*?*filter_',
			'/*?*add_to_compare=',
			'/*?*remove_compare_item=',
			'/*?*add-to-wishlist=',
			'/*?*pdf-catalog=',
		);
		return array_values( array_unique( array_filter( (array) apply_filters( 'grupsity_robots_disallow', $rules ) ) ) );
	}

	/**
	 * Añade las reglas al bloque `User-agent: *` de robots.txt (antes de la línea del sitemap).
	 *
	 * @param string $output Contenido actual.
	 * @param bool   $public Si el sitio es público.
	 * @return string
	 */
	public static function robots_txt( $output, $public ) {
		if ( ! $public ) {
			return $output;
		}
		$lines = array();
		foreach ( self::disallow_rules() as $rule ) {
			if ( false === strpos( $output, 'Disallow: ' . $rule . "\n" ) && false === strpos( $output, 'Disallow: ' . $rule . "\r" ) ) {
				$lines[] = 'Disallow: ' . $rule;
			}
		}
		if ( ! $lines ) {
			return $output;
		}
		$block = implode( "\n", $lines ) . "\n";
		// Dentro del grupo `User-agent: *`: justo después de su último «Disallow/Allow» antes de una línea en blanco.
		if ( preg_match( '/^User-agent:\s*\*\s*$/mi', $output, $m, PREG_OFFSET_CAPTURE ) ) {
			$start = $m[0][1];
			$end   = strpos( $output, "\n\n", $start );
			if ( false === $end ) {
				return rtrim( $output ) . "\n" . $block;
			}
			return substr( $output, 0, $end + 1 ) . $block . substr( $output, $end + 1 );
		}
		return rtrim( $output ) . "\n\nUser-agent: *\n" . $block;
	}
}
