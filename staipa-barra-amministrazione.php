<?php
/**
 * Plugin Name: Staipa Barra Amministrazione
 * Description: Alleggerisce la barra di amministrazione di WordPress: scegli dalle impostazioni quali voci nascondere, con una casella per ogni voce. Le voci vengono rilevate da sole mentre navighi il sito. Impostazioni in Staipa → Barra amministrazione.
 * Version: 1.1
 * Author: Stefano Giolo
 * Author URI: https://www.stefanogiolo.it
 * License: GPLv2 or later
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: staipa-barra-amministrazione
 * GitHub Plugin URI: staipa/staipa-barra-amministrazione
 * Primary Branch: main
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/staipa-menu.php';

final class Staipa_Barra_Amministrazione {

	const SLUG   = 'barra-amministrazione';
	const OPTION = 'staipa_barra_amministrazione';
	const VISTE  = 'staipa_barra_amministrazione_rilevate';
	const PAGE   = 'staipa-barra-amministrazione';

	/** Voci fisse di WordPress che non conviene permettere di nascondere. */
	const PROTETTE = array( 'top-secondary', 'my-account', 'menu-toggle' );

	public static function init() {
		$self = new self();
		// Alcuni plugin aggiungono le loro voci solo all'ultimo momento
		// (wp_before_admin_bar_render): per questo si lavora lì, per ultimi.
		add_action( 'wp_before_admin_bar_render', array( $self, 'filtra_barra' ), PHP_INT_MAX );
		add_action( 'admin_menu', array( $self, 'menu' ) );
		add_action( 'admin_init', array( $self, 'registra_impostazioni' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $self, 'link_azioni' ) );
		add_filter( 'plugin_row_meta', array( $self, 'link_meta' ), 10, 2 );
	}

	/**
	 * Interruttore di emergenza: in wp-config.php
	 * define( 'STAIPA_SPEGNI', 'barra-amministrazione' );
	 * (più plugin separati da virgola) spegne il plugin senza entrare nel pannello.
	 */
	public static function spento() {
		if ( ! defined( 'STAIPA_SPEGNI' ) ) {
			return false;
		}
		$lista = array_map( 'trim', explode( ',', (string) STAIPA_SPEGNI ) );
		return in_array( self::SLUG, $lista, true ) || in_array( 'tutti', $lista, true );
	}

	/** Impostazioni scelte dall'utente (salvate dal modulo). */
	public static function opzioni() {
		$o = get_option( self::OPTION, array() );
		$o = is_array( $o ) ? $o : array();
		return array(
			'nascoste' => isset( $o['nascoste'] ) && is_array( $o['nascoste'] ) ? array_values( $o['nascoste'] ) : array(),
		);
	}

	/** Voci viste nella barra, annotate dal plugin: id => testo. */
	public static function rilevate() {
		$r = get_option( self::VISTE, array() );
		return is_array( $r ) ? $r : array();
	}

	/**
	 * Annota le voci principali della barra (per mostrarle nelle impostazioni)
	 * e poi toglie quelle scelte. Gira per ultimo, subito prima che la barra
	 * venga disegnata, dopo che tutti i plugin hanno aggiunto le loro voci.
	 */
	public function filtra_barra() {
		global $wp_admin_bar;
		$bar = $wp_admin_bar;
		if ( ! is_object( $bar ) || ! method_exists( $bar, 'get_nodes' ) ) {
			return;
		}
		$o = self::opzioni();

		if ( current_user_can( 'manage_options' ) ) {
			$this->annota( $bar );
		}

		if ( self::spento() ) {
			return;
		}

		foreach ( $o['nascoste'] as $id ) {
			if ( ! in_array( $id, self::PROTETTE, true ) ) {
				$bar->remove_node( $id );
			}
		}
	}

	/**
	 * @param WP_Admin_Bar $bar
	 */
	private function annota( $bar ) {
		$nodi = $bar->get_nodes();
		if ( ! is_array( $nodi ) ) {
			return;
		}
		$rilevate = self::rilevate();
		$cambiato = false;
		foreach ( $nodi as $nodo ) {
			// Solo le voci principali: a sinistra (parent vuoto) o a destra (top-secondary).
			if ( ! empty( $nodo->parent ) && 'top-secondary' !== $nodo->parent ) {
				continue;
			}
			if ( in_array( $nodo->id, self::PROTETTE, true ) ) {
				continue;
			}
			$titolo = trim( html_entity_decode( wp_strip_all_tags( (string) $nodo->title ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' === $titolo && ! empty( $nodo->meta['title'] ) ) {
				$titolo = trim( html_entity_decode( wp_strip_all_tags( (string) $nodo->meta['title'] ), ENT_QUOTES, 'UTF-8' ) );
			}
			// Via i numeri (commenti in attesa, aggiornamenti...): cambiano di continuo
			// e farebbero riscrivere l'elenco a ogni pagina.
			$titolo = trim( preg_replace( '/\s+/', ' ', preg_replace( '/\d+/', '', $titolo ) ) );
			if ( ! isset( $rilevate[ $nodo->id ] ) || $rilevate[ $nodo->id ] !== $titolo ) {
				$rilevate[ $nodo->id ] = $titolo;
				$cambiato              = true;
			}
		}
		if ( $cambiato ) {
			ksort( $rilevate );
			update_option( self::VISTE, $rilevate, false );
		}
	}

	public function menu() {
		Staipa_Menu::pagina( 'Barra amministrazione', 'Barra amministrazione', 'manage_options', self::PAGE, array( $this, 'pagina' ), 60 );
	}

	public function registra_impostazioni() {
		register_setting(
			self::PAGE,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'pulisci' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Tiene solo l'elenco delle voci nascoste; la casella "dimentica"
	 * svuota l'elenco delle voci rilevate (tranne quelle nascoste).
	 *
	 * @param mixed $valore
	 * @return array
	 */
	public function pulisci( $valore ) {
		$nascoste = array();
		if ( is_array( $valore ) && isset( $valore['nascoste'] ) && is_array( $valore['nascoste'] ) ) {
			foreach ( $valore['nascoste'] as $id ) {
				$id = sanitize_text_field( wp_unslash( $id ) );
				if ( '' !== $id && ! in_array( $id, self::PROTETTE, true ) ) {
					$nascoste[] = $id;
				}
			}
		}
		if ( is_array( $valore ) && ! empty( $valore['dimentica'] ) ) {
			// Si ripopola da solo alla prossima pagina visitata.
			update_option( self::VISTE, array_intersect_key( self::rilevate(), array_flip( $nascoste ) ), false );
		}
		return array(
			'nascoste' => array_values( array_unique( $nascoste ) ),
		);
	}

	public function pagina() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o        = self::opzioni();
		$rilevate = self::rilevate();
		// Le voci nascoste non rilevate (es. plugin disattivato) restano in elenco per poterle togliere.
		foreach ( $o['nascoste'] as $id ) {
			if ( ! isset( $rilevate[ $id ] ) ) {
				$rilevate[ $id ] = '';
			}
		}
		ksort( $rilevate );
		?>
		<div class="wrap">
			<h1>Barra amministrazione</h1>
			<?php if ( self::spento() ) : ?>
				<div class="notice notice-warning"><p>Il plugin è spento da <code>wp-config.php</code> (costante <code>STAIPA_SPEGNI</code>): le scelte qui sotto vengono salvate ma non applicate.</p></div>
			<?php endif; ?>
			<p>Spunta le voci da nascondere nella barra in alto. L'elenco si riempie da solo con le voci che compaiono mentre navighi il sito (pannello e pagine pubbliche): se ne manca una, apri una pagina in cui compare e ricarica questa.</p>
			<form method="post" action="options.php">
				<?php settings_fields( self::PAGE ); ?>
				<table class="widefat striped" style="max-width:720px">
					<thead><tr><th style="width:90px">Nascondi</th><th>Voce</th><th>Codice</th></tr></thead>
					<tbody>
					<?php if ( empty( $rilevate ) ) : ?>
						<tr><td colspan="3">Nessuna voce rilevata finora: visita una qualsiasi pagina con la barra visibile e torna qui.</td></tr>
					<?php endif; ?>
					<?php foreach ( $rilevate as $id => $titolo ) : ?>
						<tr>
							<td><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[nascoste][]" value="<?php echo esc_attr( $id ); ?>" id="sba-<?php echo esc_attr( $id ); ?>" <?php checked( in_array( $id, $o['nascoste'], true ) ); ?>></td>
							<td><label for="sba-<?php echo esc_attr( $id ); ?>"><?php echo '' !== $titolo ? esc_html( $titolo ) : '<em>(senza testo: solo icona, o voce non più presente)</em>'; ?></label></td>
							<td><code><?php echo esc_html( $id ); ?></code></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[dimentica]" value="1"> Dimentica le voci non spuntate (utile dopo aver tolto dei plugin: l'elenco si ricostruisce da solo)</label></p>
				<?php submit_button( 'Salva' ); ?>
			</form>
			<?php $this->guida(); ?>
		</div>
		<?php
	}

	private function guida() {
		?>
		<h2 id="guida">Guida</h2>
		<ul style="list-style:disc;padding-left:20px;max-width:720px">
			<li>Nascondere una voce la toglie solo dalla barra in alto: la funzione resta raggiungibile dal menu laterale del pannello.</li>
			<li>Le voci con il tuo nome utente e il menu dell'account non si possono nascondere.</li>
			<li>Le scelte valgono per tutti gli utenti che vedono la barra.</li>
			<li><strong>Emergenza:</strong> se qualcosa non va e non riesci a entrare nel pannello, aggiungi in <code>wp-config.php</code> la riga <code>define( 'STAIPA_SPEGNI', 'barra-amministrazione' );</code> e la barra torna completa. Puoi elencare più plugin Staipa separati da virgola, oppure scrivere <code>tutti</code>.</li>
		</ul>
		<?php
	}

	public function link_azioni( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ) . '">Impostazioni</a>' );
		return $links;
	}

	public function link_meta( $meta, $file ) {
		if ( plugin_basename( __FILE__ ) === $file ) {
			$meta[] = '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ) . '#guida">Guida</a>';
		}
		return $meta;
	}
}

Staipa_Barra_Amministrazione::init();
