<?php
/**
 * Grupsity: traducción de los textos que salen en inglés en el sitio (como en TeDotamos).
 *
 * Martfury no trae traducción es_CO, y a WooCommerce y WCBoost les faltan algunas cadenas.
 * El filtro gettext solo actúa cuando la cadena NO tiene traducción (la traducción devuelta es
 * igual al original), así que nunca pisa lo que ya esté traducido en los .mo o en Loco Translate.
 * Para añadir una: copiar el texto original exacto (con sus %s) como clave.
 *
 * Además, textos que no son cadenas traducibles sino valores guardados en inglés:
 * - Nombre del paquete de envío «Shipment» / «Shipping» (título del envío en el carrito y el
 *   checkout) → «Envío».
 * - Casilla de términos del checkout guardada como «I have read and agree to the website
 *   [terms]» (WooCommerce → Ajustes → Avanzado / Personalizar → WooCommerce → Finalizar compra).
 * - Descripción por defecto de la pasarela Wompi «Pay via Wompi gateway.».
 * - Etiqueta de accesibilidad del acordeón anidado de Elementor (texto fijo en el código, no traducible).
 *
 * Plurales (ngettext): `PLURALS`, con la forma plural original como clave.
 * Si se cambian en sus ajustes a otro texto, se respeta.
 *
 * @package Grupsity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Grupsity_Translations {

	/** Dominios a los que se aplica. */
	const DOMAINS = array( 'martfury', 'martfury-addons', 'woocommerce', 'wcboost-wishlist', 'wcboost-products-compare' );

	/** Plural original => array( singular, plural ) traducidos. */
	const PLURALS = array(
		'%s products' => array( '%s producto', '%s productos' ), // contador de la página de marcas (Martfury Addons)
	);

	const ACCORDION_LABEL = 'Accordion. Open links with Enter or Space, close with Escape, and navigate with Arrow Keys';

	const STRINGS = array(
		// Checkout y carrito.
		'Your order'                      => 'Tu pedido',
		'Have a coupon?'                  => '¿Tienes un cupón?',
		'Click here to enter your code'   => 'Haz clic aquí para ingresar tu código',
		'Coupon code'                     => 'Código del cupón',
		'Apply coupon'                    => 'Aplicar cupón',
		'If you have a coupon code, please apply it below.' => 'Si tienes un código de cupón, aplícalo abajo.',
		'Update cart'                     => 'Actualizar carrito',
		'Cart totals'                     => 'Total del carrito',
		'Proceed to checkout'             => 'Finalizar compra',
		'Continue Shopping'               => 'Seguir comprando',
		'Returning customer?'             => '¿Ya eres cliente?',
		// Aviso «añadido al carrito» (Personalizar → WooCommerce → Product Notifications).
		'has been added to your cart.'    => 'se ha añadido a tu carrito.',
		'have been added to your cart.'   => 'se han añadido a tu carrito.',
		'View Cart'                       => 'Ver carrito',
		// Página del carrito (plantillas de Martfury).
		'Product'                         => 'Producto',
		'Price'                           => 'Precio',
		'Quantity'                        => 'Cantidad',
		'%s quantity'                     => 'Cantidad de %s',
		'Back To Shop'                    => 'Seguir comprando',
		'Your Cart Items'                 => 'Productos en tu carrito',
		'Coupon Discount'                 => 'Cupón de descuento',
		'Remove'                          => 'Quitar',
		'Remove this item'                => 'Quitar este producto',
		'Available on backorder'          => 'Disponible bajo pedido',
		'Shipping to %s.'                 => 'Envío a %s.',
		'Change address'                  => 'Cambiar dirección',
		'Enter a different address'       => 'Ingresar otra dirección',
		'Enter your address to view shipping options.' => 'Ingresa tu dirección para ver las opciones de envío.',
		'Shipping costs are calculated during checkout.' => 'El envío se calcula al finalizar la compra.',
		'Shipping options will be updated during checkout.' => 'Las opciones de envío se actualizan al finalizar la compra.',
		'No shipping options were found for %s.' => 'No encontramos opciones de envío para %s.',
		'There are no shipping options available. Please ensure that your address has been entered correctly, or contact us if you need any help.' => 'No hay opciones de envío disponibles. Revisa que tu dirección esté bien escrita o escríbenos si necesitas ayuda.',
		'(estimated for %s)'              => '(estimado para %s)',
		'Click here to login'             => 'Haz clic aquí para iniciar sesión',
		'No products in the cart.'        => 'No hay productos en el carrito.',
		// Cabecera y migas de pan.
		'All'                             => 'Todas',
		'Home'                            => 'Inicio',
		'Main Menu'                       => 'Menú',
		'Category'                        => 'Categoría',
		'Back to'                         => 'Volver a',
		'Not Found'                       => 'No encontrado',
		'All Categories'                  => 'Todas las categorías', // widget de categorías (Martfury Addons)
		// Página 404 y búsqueda sin resultados.
		'ohh! page not found'             => '¡Uy! No encontramos esta página',
		"It seems we can't find what you're looking for. Perhaps searching can help or go back to " => 'No encontramos lo que buscas. Prueba con el buscador o vuelve a ',
		'Homepage'                        => 'la página de inicio',
		'It seems we can&rsquo;t find what you&rsquo;re looking for. Perhaps searching can help.' => 'No encontramos lo que buscas. Prueba con otras palabras en el buscador.',
		'Your Recently Viewed Products'   => 'Productos que viste recientemente',
		// Catálogo y fichas.
		'Search Results for'              => 'Resultados de búsqueda para',
		'Products found'                  => 'productos encontrados',
		'View'                            => 'Vista',
		'Filter Products'                 => 'Filtrar productos',
		'Out Of Stock'                    => 'Agotado',
		'Roll over image to zoom in'      => 'Pasa el cursor sobre la imagen para ampliarla',
		'Click to open expanded view'     => 'Haz clic para ver la imagen ampliada',
		'1 of 5 stars'                    => '1 de 5 estrellas',
		'2 of 5 stars'                    => '2 de 5 estrellas',
		'3 of 5 stars'                    => '3 de 5 estrellas',
		'4 of 5 stars'                    => '4 de 5 estrellas',
		'5 of 5 stars'                    => '5 de 5 estrellas',
		'Filter'                          => 'Filtrar',
		'Quick View'                      => 'Vista rápida',
		'Qty'                             => 'Cant.',
		'Clear'                           => 'Limpiar',
		'Reviews'                         => 'Reseñas',
		'There are no reviews yet.'       => 'Todavía no hay reseñas.',
		'Description'                     => 'Descripción',
		'Specification'                   => 'Especificaciones',
		'Add a review'                    => 'Escribe una reseña',
		'Be the first to review &ldquo;%s&rdquo;' => 'Sé el primero en opinar sobre &ldquo;%s&rdquo;',
		'Your rating of this product'     => 'Tu calificación',
		'Rate&hellip;'                    => 'Califica&hellip;',
		'Perfect'                         => 'Excelente',
		'Good'                            => 'Bueno',
		'Average'                         => 'Regular',
		'Not that bad'                    => 'No está mal',
		'Very poor'                       => 'Muy malo',
		'Brand:'                          => 'Marca:',
		'Write your review here...'       => 'Escribe tu reseña aquí…',
		'Name'                            => 'Nombre',
		'Submit'                          => 'Enviar',
		'Email'                           => 'Correo electrónico',
		'Price range: %1$s through %2$s'  => 'Rango de precios: de %1$s a %2$s',
		'Next Page'                       => 'Página siguiente',
		'Previous Page'                   => 'Página anterior',
		'Loading'                         => 'Cargando',
		'Loading more products'           => 'Cargando más productos…',
		'Product Pagination'              => 'Paginación de productos',
		// Visor de fotos de la ficha (PhotoSwipe).
		'Close (Esc)'                     => 'Cerrar (Esc)',
		'Share'                           => 'Compartir',
		'Toggle fullscreen'               => 'Pantalla completa',
		'Zoom in/out'                     => 'Acercar/alejar',
		'Previous (arrow left)'           => 'Anterior (flecha izquierda)',
		'Next (arrow right)'              => 'Siguiente (flecha derecha)',
		'Close'                           => 'Cerrar',
		// Favoritos y comparar (WCBoost).
		'Wishlist'                        => 'Favoritos',
		'Add to wishlist'                 => 'Añadir a favoritos',
		'View wishlist'                   => 'Ver favoritos',
		'Add %s to the wishlist'          => 'Añadir %s a favoritos',
		'The wishlist is empty.'          => 'Tu lista de favoritos está vacía.',
		'Compare'                         => 'Comparar',
		'Compare %s'                      => 'Comparar %s',
		'Compare products'                => 'Comparar productos',
		'There is no product to compare.' => 'No hay productos para comparar.',
		'Return to shop'                  => 'Volver a la tienda',
		// Mi cuenta.
		'Username or email address'       => 'Usuario o correo electrónico',
		'Password'                        => 'Contraseña',
		'Remember me'                     => 'Recordarme',
		'Forgot your password?'           => '¿Olvidaste tu contraseña?',
		'Register'                        => 'Registrarse',
		'Log In Your Account'             => 'Inicia sesión en tu cuenta',
		'Register An Account'             => 'Crea tu cuenta',
		'Log in'                          => 'Iniciar sesión',
		'Username'                        => 'Usuario',
		'Email address'                   => 'Correo electrónico',
		'A password will be sent to your email address.' => 'Te enviaremos una contraseña a tu correo.',
	);

	public static function init() {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return; // solo el sitio (y sus respuestas AJAX, p. ej. el checkout al recalcular)
		}
		add_filter( 'gettext', array( __CLASS__, 'translate' ), 20, 3 );
		add_filter( 'ngettext', array( __CLASS__, 'translate_plural' ), 20, 5 );
		add_filter( 'elementor/widget/render_content', array( __CLASS__, 'accordion_label' ), 20, 2 );
		add_filter( 'woocommerce_shipping_package_name', array( __CLASS__, 'shipping_package_name' ), 99 );
		add_filter( 'woocommerce_get_terms_and_conditions_checkbox_text', array( __CLASS__, 'terms_checkbox_text' ), 20 );
		add_filter( 'woocommerce_gateway_description', array( __CLASS__, 'gateway_description' ), 20, 2 );
	}

	public static function translate( $translation, $text, $domain ) {
		if ( $translation === $text && isset( self::STRINGS[ $text ] ) && in_array( $domain, self::DOMAINS, true ) ) {
			return self::STRINGS[ $text ];
		}

		return $translation;
	}

	public static function translate_plural( $translation, $single, $plural, $number, $domain ) {
		if ( isset( self::PLURALS[ $plural ] ) && in_array( $domain, self::DOMAINS, true ) && in_array( $translation, array( $single, $plural ), true ) ) {
			return self::PLURALS[ $plural ][ 1 === (int) $number ? 0 : 1 ];
		}

		return $translation;
	}

	public static function accordion_label( $content, $widget = null ) {
		return false !== strpos( (string) $content, self::ACCORDION_LABEL )
			? str_replace( self::ACCORDION_LABEL, 'Acordeón. Abre con Enter o Espacio, cierra con Escape y muévete con las flechas', $content )
			: $content;
	}

	public static function shipping_package_name( $name ) {
		return in_array( trim( wp_strip_all_tags( (string) $name ) ), array( 'Shipment', 'Shipping' ), true ) ? 'Envío' : $name;
	}

	public static function terms_checkbox_text( $text ) {
		$english = 'I have read and agree to the website';
		if ( 0 === stripos( trim( (string) $text ), $english ) ) {
			$text = 'He leído y acepto los' . substr( trim( $text ), strlen( $english ) );
		}

		return $text;
	}

	public static function gateway_description( $description, $gateway_id ) {
		if ( 'wompi' === $gateway_id && 'Pay via Wompi gateway.' === trim( wp_strip_all_tags( (string) $description ) ) ) {
			return 'Paga de forma segura a través de Wompi.';
		}

		return $description;
	}
}
