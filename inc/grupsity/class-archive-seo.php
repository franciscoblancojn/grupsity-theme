<?php
/**
 * Grupsity: SEO de las categorías y marcas de productos y de la tienda.
 *
 * Los términos se llaman «Elegante», «Hombre» o «Aretes» y el importador los busca por ese nombre: no se
 * renombran. Aquí se calcula el nombre completo con la jerarquía («Relojes Elegantes para Hombre») y se usa en:
 *
 * - El H1 visible del catálogo (el diseño del catálogo no imprime ninguno).
 * - El título de Rank Math, «<nombre> en Colombia | Grupsity», si el término no tiene uno propio.
 * - La meta description, si el término no tiene ni descripción ni una propia.
 *
 * Filtros: `grupsity_term_full_name`, `grupsity_archive_title_suffix`, `grupsity_archive_seo_description`.
 *
 * @package Grupsity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Grupsity_Archive_Seo {

	const TAXONOMIES = array( 'product_cat', 'product_brand' );

	/** Nombre corto de la tienda en los títulos. */
	const BRAND = 'Grupsity';

	const GENDERS = array( 'hombre', 'mujer', 'unisex' );

	/** Estilos que no son adjetivos: cómo se dicen en plural junto a «Relojes» ('' = sin «Relojes» delante). */
	const STYLE_NOUNS = array(
		'cronógrafo' => 'Relojes Cronógrafo',
		'smartwatch' => 'Smartwatch',
	);

	public static function init() {
		add_action( 'woocommerce_archive_description', array( __CLASS__, 'render_h1' ), 5 );
		add_filter( 'martfury_get_header_mobile_link_html', array( __CLASS__, 'mobile_header' ) );
		add_filter( 'rank_math/frontend/title', array( __CLASS__, 'title' ), 21 );
		add_filter( 'rank_math/frontend/description', array( __CLASS__, 'description' ), 21 );
	}

	/** Categoría o marca del archivo actual, o null. */
	public static function term() {
		$term = is_tax( self::TAXONOMIES ) ? get_queried_object() : null;

		return $term instanceof WP_Term ? $term : null;
	}

	private static function lower( $text ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	}

	private static function name( WP_Term $term ) {
		return trim( html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) );
	}

	/** Plural de un adjetivo: Elegante → Elegantes, Casual → Casuales. */
	private static function plural( $word ) {
		if ( preg_match( '/s$/iu', $word ) ) {
			return $word;
		}

		return $word . ( preg_match( '/[aeiouáéó]$/iu', $word ) ? 's' : 'es' );
	}

	/** Nombre completo del término: «Relojes Elegantes para Hombre», «Aretes para Mujer», «Relojes Guess». */
	public static function full_name( WP_Term $term ) {
		$name = 'product_brand' === $term->taxonomy ? self::brand_name( $term ) : self::category_name( $term );

		return (string) apply_filters( 'grupsity_term_full_name', $name, $term );
	}

	/** «Guess» → «Relojes Guess»; «Michael Kors Joyas» → «Joyas Michael Kors». */
	private static function brand_name( WP_Term $term ) {
		$name  = self::name( $term );
		$brand = self::public_brand( $name );

		return ( $brand === $name ? 'Relojes ' : 'Joyas ' ) . $brand;
	}

	/** Nombre comercial de la marca: «Michael Kors Joyas» → «Michael Kors» (el importador usa el otro). */
	public static function public_brand( $name ) {
		$brand = trim( preg_replace( '/\s+joyas$/iu', '', (string) $name ) );

		return '' === $brand ? (string) $name : $brand;
	}

	private static function category_name( WP_Term $term ) {
		// «Ofertas15%» → «Ofertas 15%».
		$name      = preg_replace( '/(\p{L})(\d)/u', '$1 $2', self::name( $term ) );
		$ancestors = array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) );

		if ( ! $ancestors ) {
			return self::has_both_genders( $term ) ? $name . ' para Hombre y Mujer' : $name;
		}

		$root = get_term( $ancestors[0], $term->taxonomy );
		if ( ! $root instanceof WP_Term ) {
			return $name;
		}
		$root_name = self::name( $root );
		if ( in_array( self::lower( $name ), self::GENDERS, true ) ) {
			return $root_name . ' para ' . $name;
		}

		$gender = '';
		foreach ( array_slice( $ancestors, 1 ) as $id ) {
			$parent = get_term( $id, $term->taxonomy );
			if ( $parent instanceof WP_Term && in_array( self::lower( self::name( $parent ) ), self::GENDERS, true ) ) {
				$gender = ' para ' . self::name( $parent );
			}
		}
		if ( '' === $gender ) {
			return $name; // p. ej. Ofertas › Ofertas 10%
		}
		// En las joyas, el último nivel ya es un sustantivo (Aretes); en los relojes, un estilo (Elegante).
		if ( 'relojes' !== self::lower( $root_name ) ) {
			return $name . $gender;
		}
		$key = self::lower( $name );

		return ( self::STYLE_NOUNS[ $key ] ?? $root_name . ' ' . self::plural( $name ) ) . $gender;
	}

	private static function has_both_genders( WP_Term $term ) {
		$names = get_terms(
			array(
				'taxonomy'   => $term->taxonomy,
				'parent'     => $term->term_id,
				'hide_empty' => true,
				'fields'     => 'names',
			)
		);
		$names = is_wp_error( $names ) ? array() : array_map( array( __CLASS__, 'lower' ), $names );

		return ! array_diff( array( 'hombre', 'mujer' ), $names );
	}

	/** La página principal de la tienda (no una búsqueda). */
	public static function is_shop_page() {
		return function_exists( 'is_shop' ) && is_shop() && ! is_search();
	}

	public static function render_h1() {
		$term = self::term();
		if ( $term ) {
			$text = self::full_name( $term );
		} elseif ( self::is_shop_page() ) {
			$text = 'Tienda de Relojes y Joyas';
		} else {
			return;
		}
		echo '<h1 class="grupsity-archive-title">' . esc_html( $text ) . '</h1>';
	}

	/** El encabezado móvil de Martfury pone su propio H1 («Elegante»): aquí pasa a texto para que haya uno solo. */
	public static function mobile_header( $html ) {
		if ( ! self::term() && ! self::is_shop_page() ) {
			return $html;
		}

		return str_replace( array( '<h1>', '</h1>' ), array( '<span class="grupsity-mobile-title">', '</span>' ), (string) $html );
	}

	/** « - Página 2» en las páginas siguientes, para que no repitan el título de la primera. */
	private static function page_suffix() {
		$page = absint( get_query_var( 'paged' ) );

		return $page > 1 ? ' - Página ' . $page : '';
	}

	private static function compose( $name ) {
		$suffix = (string) apply_filters( 'grupsity_archive_title_suffix', ' en Colombia', $name );

		return $name . $suffix . self::page_suffix() . ' | ' . self::BRAND;
	}

	public static function title( $title ) {
		$term = self::term();
		if ( $term ) {
			$custom = trim( (string) get_term_meta( $term->term_id, 'rank_math_title', true ) );

			return '' === $custom ? self::compose( self::full_name( $term ) ) : $title;
		}
		if ( self::is_shop_page() && ! Grupsity_Site_Seo::has_custom( wc_get_page_id( 'shop' ), 'rank_math_title' ) ) {
			return self::compose( 'Tienda de Relojes y Joyas' );
		}

		return $title;
	}

	public static function description( $description ) {
		if ( self::is_shop_page() ) {
			// Sin una propia, Rank Math pone «Productos Archive - <sitio>».
			return Grupsity_Site_Seo::has_custom( wc_get_page_id( 'shop' ), 'rank_math_description' ) ? $description
				: 'Tienda de relojes y joyas de marca para hombre y mujer. Filtra por marca, estilo y precio, y compra en línea con envío a toda Colombia en ' . self::BRAND . '.';
		}
		$term = self::term();
		if ( $term && '' !== trim( (string) $description ) ) {
			// Sin una propia en Rank Math, la meta es la descripción completa del término (400–550 caracteres):
			// se deja en frases completas que quepan en el resultado de Google.
			$custom = '' !== trim( (string) get_term_meta( $term->term_id, 'rank_math_description', true ) );
			return $custom ? $description : self::shorten( $description );
		}
		if ( ! $term || $term->count < 1 ) {
			return $description;
		}
		$new = sprintf(
			'%1$s en Colombia: %2$s. Compara modelos y precios, y compra en línea con envío a todo el país en %3$s.',
			self::full_name( $term ),
			sprintf( 1 === (int) $term->count ? '%d referencia' : '%d referencias', $term->count ),
			self::BRAND
		);

		return (string) apply_filters( 'grupsity_archive_seo_description', $new, $term );
	}

	/**
	 * Frases completas hasta $max caracteres; si la primera ya es más larga, se corta por palabra con «…».
	 */
	public static function shorten( $text, $max = 160 ) {
		$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' ) ) ) );
		if ( mb_strlen( $text ) <= $max ) {
			return $text;
		}
		$out = '';
		foreach ( preg_split( '/(?<=[.!?])\s+/u', $text ) as $sentence ) {
			$next = '' === $out ? $sentence : $out . ' ' . $sentence;
			if ( mb_strlen( $next ) > $max ) {
				break;
			}
			$out = $next;
		}
		if ( '' === $out ) {
			$out = mb_substr( $text, 0, $max - 1 );
			$out = preg_replace( '/\s+\S*$/u', '', $out ) . '…';
		}
		return $out;
	}
}
