<?php
/**
 * Grupsity: slider de imágenes de la tienda (/tienda/) y de la página de categorías (/tienda/categorias/).
 *
 * Va entre el encabezado de la página (título o migas de pan) y el contenido, con el gancho
 * martfury_after_header (prioridad 15: después del encabezado de Martfury, que va con 10).
 * Se activa y se configura en Apariencia → Grupsity → General → «Slider de la tienda»:
 * casilla de activar, segundos entre imágenes y una línea por imagen
 * (`imagen|enlace|texto alternativo`, donde la imagen es un ID de la biblioteca de medios o una URL;
 * el botón «Elegir de la biblioteca» añade las líneas solo).
 *
 * Funciona con cualquier diseño. Sin JavaScript se desliza igual (scroll-snap).
 *
 * @package Grupsity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Grupsity_Shop_Slider {

	public static function init() {
		add_action( 'martfury_after_header', array( __CLASS__, 'render' ), 15 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 21 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_enqueue' ) );
	}

	/** ¿Tienda, cualquier categoría de producto (primera página) o la página de categorías? */
	public static function is_target() {
		if ( ! is_search() && ! is_paged() && ( ( function_exists( 'is_shop' ) && is_shop() ) || ( function_exists( 'is_product_category' ) && is_product_category() ) ) ) {
			return true;
		}

		return class_exists( 'Grupsity_Categories_Page' ) && Grupsity_Categories_Page::is_categories_page();
	}

	public static function enabled() {
		return (bool) Grupsity_Admin::get_option( 'shop_slider_on' ) && self::slides();
	}

	/**
	 * Diapositivas de la opción shop_slider.
	 *
	 * @return array[] Cada una: image (ID o URL), url, alt.
	 */
	public static function slides() {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) Grupsity_Admin::get_option( 'shop_slider' ) ) as $line ) {
			$parts = array_pad( array_map( 'trim', explode( '|', $line, 3 ) ), 3, '' );
			if ( '' === $parts[0] ) {
				continue;
			}
			$out[] = array(
				'image' => $parts[0],
				'url'   => $parts[1],
				'alt'   => $parts[2],
			);
		}

		return $out;
	}

	public static function enqueue() {
		if ( ! self::is_target() ) {
			return;
		}
		// Título más pegado a las migas y al contenido (Martfury le pone 115 px arriba en las páginas).
		$css = 'body .page-header-page .entry-title{padding-top:16px;padding-bottom:12px}'
			. 'body .page-header-catalog .page-title{padding-top:16px;padding-bottom:12px}';
		if ( self::enabled() ) {
			$css .= self::css();
		}
		wp_add_inline_style( 'grupsity', $css );
	}

	/** Biblioteca de medios (wp.media) solo en la página de ajustes del tema. */
	public static function admin_enqueue( $hook ) {
		if ( 'appearance_page_' . Grupsity_Admin::PAGE === $hook ) {
			wp_enqueue_media();
		}
	}

	public static function render() {
		if ( ! self::is_target() || ! self::enabled() ) {
			return;
		}
		$items = array();
		foreach ( self::slides() as $i => $slide ) {
			$img = self::image( $slide, 0 === $i );
			if ( '' === $img ) {
				continue;
			}
			$url     = Grupsity_Design_V1::url( $slide['url'] );
			$items[] = $url ? '<a class="gsl__link" href="' . esc_url( $url ) . '">' . $img . '</a>' : $img;
		}
		if ( ! $items ) {
			return;
		}
		$secs  = max( 0, (int) Grupsity_Admin::get_option( 'shop_slider_secs' ) );
		$multi = count( $items ) > 1;
		?>
<div class="gsl-wrap container">
	<div class="gsl" data-gsl data-secs="<?php echo esc_attr( $secs ); ?>" role="region" aria-roledescription="carrusel" aria-label="Destacados de la tienda">
		<ul class="gsl__track">
			<?php foreach ( $items as $n => $item ) : ?>
				<li class="gsl__slide" aria-label="<?php echo esc_attr( sprintf( '%d de %d', $n + 1, count( $items ) ) ); ?>"><?php echo $item; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
			<?php endforeach; ?>
		</ul>
		<?php if ( $multi ) : ?>
			<button type="button" class="gsl__btn gsl__btn--prev" aria-label="Anterior"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M15 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
			<button type="button" class="gsl__btn gsl__btn--next" aria-label="Siguiente"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
			<div class="gsl__dots"></div>
		<?php endif; ?>
	</div>
</div>
<script>
(function () {
	var root = document.currentScript.previousElementSibling.querySelector('[data-gsl]');
	if (!root) { return; }
	var track = root.querySelector('.gsl__track');
	var slides = track.children;
	if (slides.length < 2) { return; }
	var prev = root.querySelector('.gsl__btn--prev');
	var next = root.querySelector('.gsl__btn--next');
	var dotsBox = root.querySelector('.gsl__dots');
	var still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var secs = parseInt(root.getAttribute('data-secs'), 10) || 0;
	var paused = false;
	var dots = [];
	function index() { return Math.round(track.scrollLeft / track.clientWidth); }
	function go(i) {
		var n = slides.length;
		i = (i + n) % n;
		track.scrollTo({ left: i * track.clientWidth, behavior: still ? 'auto' : 'smooth' });
	}
	function mark() {
		var cur = index();
		dots.forEach(function (d, i) { d.setAttribute('aria-current', i === cur ? 'true' : 'false'); });
	}
	for (var i = 0; i < slides.length; i++) {
		(function (n) {
			var b = document.createElement('button');
			b.type = 'button';
			b.setAttribute('aria-label', 'Ir a la imagen ' + (n + 1));
			b.addEventListener('click', function () { go(n); });
			dotsBox.appendChild(b);
			dots.push(b);
		})(i);
	}
	prev.addEventListener('click', function () { go(index() - 1); });
	next.addEventListener('click', function () { go(index() + 1); });
	track.addEventListener('scroll', mark, { passive: true });
	window.addEventListener('resize', mark);
	mark();
	if (still || secs < 1) { return; }
	['mouseenter', 'focusin', 'touchstart'].forEach(function (e) { root.addEventListener(e, function () { paused = true; }, { passive: true }); });
	['mouseleave', 'focusout'].forEach(function (e) { root.addEventListener(e, function () { paused = false; }); });
	setInterval(function () {
		if (!paused && !document.hidden) { go(index() + 1); }
	}, secs * 1000);
})();
</script>
		<?php
	}

	/** Imagen desde un ID de la biblioteca de medios o una URL. La primera carga sin «lazy» (es lo primero que se ve). */
	private static function image( $slide, $first ) {
		$value = $slide['image'];
		$attrs = array(
			'loading'  => $first ? 'eager' : 'lazy',
			'decoding' => 'async',
			'sizes'    => '(min-width: 1360px) 1320px, 100vw',
		);
		$id = ctype_digit( $value ) ? (int) $value : 0;
		if ( ! $id && preg_match( '#^(https?:)?//|^/#', $value ) ) {
			$id = attachment_url_to_postid( $value );
		}
		if ( $id ) {
			if ( '' !== $slide['alt'] ) {
				$attrs['alt'] = $slide['alt'];
			}
			$html = wp_get_attachment_image( $id, 'full', false, $attrs );
			if ( $html ) {
				return $html;
			}
		}
		if ( ! preg_match( '#^(https?:)?//|^/#', $value ) ) {
			return '';
		}

		return sprintf(
			'<img src="%s" alt="%s" loading="%s" decoding="async">',
			esc_url( 0 === strpos( $value, '/' ) && 0 !== strpos( $value, '//' ) ? home_url( $value ) : $value ),
			esc_attr( $slide['alt'] ),
			$first ? 'eager' : 'lazy'
		);
	}

	private static function css() {
		return '.gsl-wrap{margin:16px auto}'
			. '.gsl{position:relative;border-radius:var(--g-radius,8px);overflow:hidden;background:#f3f4f6}'
			. '.gsl__track{display:flex;margin:0!important;padding:0!important;list-style:none;overflow-x:auto;scroll-snap-type:x mandatory;overscroll-behavior-x:contain;scrollbar-width:none}'
			. '.gsl__track::-webkit-scrollbar{display:none}'
			. '.gsl__slide{flex:0 0 100%;margin:0;padding:0;scroll-snap-align:start}'
			. '.gsl__slide img{display:block;width:100%;height:auto}'
			. '.gsl__link{display:block}'
			. '.gsl__btn{position:absolute;top:50%;z-index:2;display:flex;align-items:center;justify-content:center;width:40px;height:40px;padding:0;border:0;border-radius:50%;background:rgba(31,35,41,.85);color:#fff;cursor:pointer;transform:translateY(-50%);transition:background-color .2s}'
			. '.gsl__btn:hover{background:var(--g-ink,#1f2329);color:var(--g-green,#93b700)}'
			. '.gsl__btn--prev{left:12px}.gsl__btn--next{right:12px}'
			. '.gsl__dots{position:absolute;left:0;right:0;bottom:10px;display:flex;justify-content:center;gap:8px}'
			. '.gsl__dots button{width:10px;height:10px;padding:0;border:2px solid #fff;border-radius:50%;background:rgba(31,35,41,.45);cursor:pointer}'
			. '.gsl__dots button[aria-current="true"]{background:var(--g-green,#93b700)}'
			. '@media (max-width:767px){.gsl-wrap{margin:10px auto}.gsl__btn{width:32px;height:32px}.gsl__btn--prev{left:6px}.gsl__btn--next{right:6px}}';
	}

	/** Bloque de ajustes (Apariencia → Grupsity → General). */
	public static function render_admin_fields( $name ) {
		?>
		<tr>
			<th scope="row">Slider de la tienda</th>
			<td>
				<p><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[shop_slider_on]" value="1" <?php checked( 1, (int) Grupsity_Admin::get_option( 'shop_slider_on' ) ); ?>> <strong>Mostrar el slider</strong> en <code>/tienda/</code>, <code>/tienda/categorias/</code> y todas las categorías de producto</label></p>
				<p class="description">Sale entre el título (o las migas de pan, si la página no tiene título) y el contenido. Desmarcar lo oculta sin borrar las imágenes.</p>
				<p><label>Cambiar de imagen cada <input type="number" min="0" max="30" step="1" name="<?php echo esc_attr( $name ); ?>[shop_slider_secs]" value="<?php echo esc_attr( Grupsity_Admin::get_option( 'shop_slider_secs' ) ); ?>" class="small-text"> segundos</label> <span class="description">(0 = sin avance automático)</span></p>
				<p><label for="grupsity-shop-slider"><strong>Imágenes</strong> — una línea por imagen: <code>imagen|enlace|texto alternativo</code> (enlace y texto son opcionales)</label></p>
				<textarea id="grupsity-shop-slider" name="<?php echo esc_attr( $name ); ?>[shop_slider]" rows="6" class="large-text code" placeholder="1234|/hombre/|Relojes para hombre&#10;https://grupsity.com/wp-content/uploads/…/banner.jpg|/oferta/|Ofertas"><?php echo esc_textarea( Grupsity_Admin::get_option( 'shop_slider' ) ); ?></textarea>
				<p>
					<button type="button" class="button" id="grupsity-shop-slider-pick">Elegir de la biblioteca…</button>
					<span class="description">Añade una línea por cada imagen elegida. El orden es el de las líneas. Tamaño recomendado: 1320×400 px (todas iguales).</span>
				</p>
				<script>
				(function () {
					var btn = document.getElementById('grupsity-shop-slider-pick');
					var area = document.getElementById('grupsity-shop-slider');
					if (!btn || !area) { return; }
					var frame;
					btn.addEventListener('click', function () {
						if (!window.wp || !wp.media) {
							alert('No cargó la biblioteca de medios. Recarga la página (Ctrl+F5) e inténtalo de nuevo.');
							return;
						}
						if (!frame) {
							frame = wp.media({ title: 'Imágenes del slider', button: { text: 'Añadir al slider' }, library: { type: 'image' }, multiple: true });
							frame.on('select', function () {
								var lines = frame.state().get('selection').map(function (a) {
									return a.get('id') + '||' + String(a.get('alt') || '').replace(/[|\r\n]+/g, ' ');
								});
								area.value = (area.value.replace(/\s+$/, '') + '\n' + lines.join('\n')).replace(/^\n/, '');
							});
						}
						frame.open();
					});
				})();
				</script>
			</td>
		</tr>
		<?php
	}
}
