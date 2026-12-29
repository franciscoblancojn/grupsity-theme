<?php
/**
 * Grupsity: redirección 301 de los slugs viejos de categorías y marcas de producto.
 *
 * WordPress guarda el slug viejo de las entradas (_wp_old_slug), pero no el de los términos: si se cambia el slug de
 * una categoría o una marca, su URL anterior da 404 (y Google la tiene indexada). Aquí:
 *
 * - Al editar un término de `product_cat` o `product_brand` (en wp-admin o por la API REST), si cambia el slug se
 *   guarda «slug viejo → id del término» en la opción `grupsity_term_old_slugs`.
 * - En un 404 cuyo último segmento de la ruta (sin `/page/N/`) sea un slug viejo, redirige con 301 a la URL actual
 *   del término (conservando la página y la consulta).
 *
 * - Además, un mapa fijo de URLs de la tienda anterior (`/Marca/relojes-bulova/`, `/relojes-casio/`,
 *   `/mujer-relojes-digitales/`…) que hoy dan 404 (Search Console, dic-2026) y se llevan con 301 a su equivalente
 *   actual. Se descartan `/page/N/` y la consulta: eran filtros que ya no existen.
 *
 * Solo actúa en 404, así que nunca tapa una página, producto o término que exista con ese slug.
 * Filtros: `grupsity_term_redirect_taxonomies`, `grupsity_legacy_redirects` (ruta vieja sin barras → ruta nueva).
 *
 * @package Grupsity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Grupsity_Term_Redirects {

	const OPTION = 'grupsity_term_old_slugs';

	/** Slug de cada término antes de editarlo (edit_terms → edited_term). */
	private static $before = array();

	public static function init() {
		add_action( 'edit_terms', array( __CLASS__, 'remember' ), 10, 2 );
		add_action( 'edited_term', array( __CLASS__, 'record' ), 10, 3 );
		add_action( 'template_redirect', array( __CLASS__, 'redirect' ), 1 );
	}

	public static function taxonomies() {
		return (array) apply_filters( 'grupsity_term_redirect_taxonomies', array( 'product_cat', 'product_brand' ) );
	}

	public static function remember( $term_id, $taxonomy ) {
		if ( in_array( $taxonomy, self::taxonomies(), true ) ) {
			$term = get_term( $term_id, $taxonomy );
			if ( $term instanceof WP_Term ) {
				self::$before[ $term_id ] = $term->slug;
			}
		}
	}

	public static function record( $term_id, $tt_id, $taxonomy ) {
		if ( ! isset( self::$before[ $term_id ] ) ) {
			return;
		}
		$old  = self::$before[ $term_id ];
		$term = get_term( $term_id, $taxonomy );
		unset( self::$before[ $term_id ] );
		if ( ! $term instanceof WP_Term || $old === $term->slug ) {
			return;
		}
		$map = self::map();
		$map[ $taxonomy ][ $old ] = (int) $term_id;
		// Si el término vuelve a un slug viejo suyo, esa entrada ya no hace falta.
		unset( $map[ $taxonomy ][ $term->slug ] );
		update_option( self::OPTION, $map, false );
	}

	/** @return array<string, array<string, int>> taxonomía → slug viejo → id. */
	public static function map() {
		$map = get_option( self::OPTION, array() );

		return is_array( $map ) ? $map : array();
	}

	/**
	 * Slug que buscar a partir de la ruta pedida: último segmento sin `/page/N`.
	 *
	 * @return array{0:string,1:int} [slug, página]
	 */
	public static function parse_path( $path ) {
		$parts = array_values( array_filter( explode( '/', trim( (string) $path, '/' ) ), 'strlen' ) );
		$page  = 0;
		$n     = count( $parts );
		if ( $n >= 3 && 'page' === $parts[ $n - 2 ] && ctype_digit( $parts[ $n - 1 ] ) ) {
			$page  = (int) $parts[ $n - 1 ];
			$parts = array_slice( $parts, 0, $n - 2 );
		}

		return array( $parts ? strtolower( rawurldecode( end( $parts ) ) ) : '', $page );
	}

	/**
	 * URLs viejas (minúsculas, sin barras de los extremos) → ruta actual. Las de marca existen con y sin el prefijo
	 * `marca/` (se normaliza en `legacy_target`).
	 *
	 * @return array<string,string>
	 */
	public static function legacy_map() {
		$map = array(
			// Marcas: la tienda anterior usaba «relojes-<marca>» (y variantes de Casio y Armani).
			'relojes-bulova'             => '/marca/bulova/',
			'relojes-casio'              => '/marca/casio/',
			'casio-edifice'              => '/marca/casio/',
			'casio-vintage'              => '/marca/casio/',
			'relojes-guess'              => '/marca/guess/',
			'relojes-skechers'           => '/marca/skechers/',
			'skechers-relojes-de-hombre' => '/marca/skechers/',
			'relojes-armani'             => '/marca/armani/',
			'relojes-armani-exchange'    => '/marca/armani/',
			'armani-exchange'            => '/marca/armani/',
			'relojes-swatch'             => '/marca/swatch/',
			'relojes-michael-kors'       => '/marca/michael-kors/',
			'relojes-citizen'            => '/marca/citizen/',
			'citizen-relojes-de-mujer'   => '/marca/citizen/',
			// Categorías.
			'mujer-relojes-de-estilo-casual' => '/casual/',
			'mujer-relojes-digitales'    => '/digital-mujer/',
			'para-caballero'             => '/hombre/',
			'hombre-relojes-sumergibles' => '/hombre/',
			'relojes-de-hombre-automaticos' => '/hombre/',
			'relojes-deportivos'         => '/relojes/',
			'relojes-de-ninos'           => '/relojes/',
			'relojes-inteligentes-smartwatch' => '/relojes/',
			// Páginas.
			'politica-de-cambios-y-devoluciones' => '/reembolsos_devoluciones/',
		);

		return (array) apply_filters( 'grupsity_legacy_redirects', $map );
	}

	/**
	 * Destino de una ruta vieja, o '' si no está en el mapa. Acepta `/<slug>/`, `/marca/<slug>/` (cualquier
	 * mayúscula) y cualquier `/page/N/` detrás.
	 */
	public static function legacy_target( $path ) {
		$parts = array_values( array_filter( explode( '/', strtolower( trim( (string) $path, '/' ) ) ), 'strlen' ) );
		$n     = count( $parts );
		if ( $n >= 3 && 'page' === $parts[ $n - 2 ] && ctype_digit( $parts[ $n - 1 ] ) ) {
			$parts = array_slice( $parts, 0, $n - 2 );
		}
		if ( $parts && 'marca' === $parts[0] ) {
			array_shift( $parts );
		}
		if ( 1 !== count( $parts ) ) {
			return '';
		}
		$map = self::legacy_map();

		return isset( $map[ $parts[0] ] ) ? (string) $map[ $parts[0] ] : '';
	}

	public static function redirect() {
		if ( ! is_404() ) {
			return;
		}
		$uri    = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$legacy = self::legacy_target( (string) wp_parse_url( $uri, PHP_URL_PATH ) );
		if ( '' !== $legacy ) {
			wp_safe_redirect( home_url( $legacy ), 301, 'Grupsity' );
			exit;
		}
		$map = self::map();
		if ( ! $map ) {
			return;
		}
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		list( $slug, $page ) = self::parse_path( (string) wp_parse_url( $uri, PHP_URL_PATH ) );
		if ( '' === $slug ) {
			return;
		}
		foreach ( self::taxonomies() as $taxonomy ) {
			// Los slugs con caracteres no ASCII (p. ej. «co₂») se guardan codificados en minúsculas.
			$encoded = strtolower( rawurlencode( $slug ) );
			$id      = isset( $map[ $taxonomy ][ $slug ] ) ? (int) $map[ $taxonomy ][ $slug ] : ( isset( $map[ $taxonomy ][ $encoded ] ) ? (int) $map[ $taxonomy ][ $encoded ] : 0 );
			if ( ! $id ) {
				continue;
			}
			$url = get_term_link( $id, $taxonomy );
			if ( is_wp_error( $url ) ) {
				continue;
			}
			if ( $page > 1 ) {
				$url = trailingslashit( $url ) . 'page/' . $page . '/';
			}
			$query = (string) wp_parse_url( $uri, PHP_URL_QUERY );
			wp_safe_redirect( $query ? $url . '?' . $query : $url, 301, 'Grupsity' );
			exit;
		}
	}
}
