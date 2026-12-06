<?php
/**
 * Plugin Name: Staipa Barra Amministrazione
 * Description: Alleggerisce la barra di amministrazione di WordPress: scegli dalle impostazioni quali voci nascondere, con una casella per ogni voce, e sul sito pubblico puoi ridurla a un'icona da aprire quando serve. Le voci vengono rilevate da sole mentre navighi il sito. Impostazioni in Staipa → Barra amministrazione.
 * Version: 1.4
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
		add_action( 'wp_head', array( $self, 'correggi_telefoni' ), 99 );
		add_action( 'wp_head', array( $self, 'compatta_stile' ), 99 );
		add_action( 'wp_footer', array( $self, 'compatta_pulsante' ), 99 );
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
			'nascoste'  => isset( $o['nascoste'] ) && is_array( $o['nascoste'] ) ? array_values( $o['nascoste'] ) : array(),
			'compatta'  => isset( $o['compatta'] ) && in_array( $o['compatta'], array( 'no', 'telefoni', 'sempre' ), true ) ? $o['compatta'] : 'no',
			'posizione' => isset( $o['posizione'] ) && in_array( $o['posizione'], array( 'sinistra', 'destra' ), true ) ? $o['posizione'] : 'sinistra',
			'correggi'  => isset( $o['correggi'] ) ? (int) (bool) $o['correggi'] : 1,
			'avvio'     => isset( $o['avvio'] ) && in_array( $o['avvio'], array( 'aperta', 'chiusa' ), true ) ? $o['avvio'] : 'aperta',
		);
	}

	/**
	 * Correzione per i telefoni: sotto i 600 pixel WordPress mette la barra
	 * in position:absolute. Se il tema dà al body position:relative, la barra
	 * viene calcolata dall'inizio del body (già spostato di 46 pixel) e resta
	 * una striscia vuota sopra, con la barra che copre la testata.
	 * Con position:fixed la barra si aggancia sempre al bordo dello schermo.
	 */
	public function correggi_telefoni() {
		if ( self::spento() || is_admin() || ! is_admin_bar_showing() || ! self::opzioni()['correggi'] ) {
			return;
		}
		echo '<style id="sba-correggi">@media screen and (max-width:600px){#wpadminbar{position:fixed!important;top:0!important}}</style>' . "\n";
	}

	/** Vero se sul sito pubblico la barra va ridotta a un'icona. */
	private function compatta_attiva() {
		if ( self::spento() || is_admin() || ! is_admin_bar_showing() ) {
			return false;
		}
		return 'no' !== self::opzioni()['compatta'];
	}

	/**
	 * Stile della barra compatta. La classe sba-chiusa sull'elemento html
	 * nasconde la barra e toglie lo spazio che WordPress le riserva in alto;
	 * lo script la mette subito, prima che la pagina venga disegnata,
	 * così la barra non compare per un attimo.
	 */
	public function compatta_stile() {
		if ( ! $this->compatta_attiva() ) {
			return;
		}
		$o     = self::opzioni();
		$lato  = 'destra' === $o['posizione'] ? 'right' : 'left';
		$solo  = 'telefoni' === $o['compatta'];
		$regole = 'html.sba-chiusa{margin-top:0!important}html.sba-chiusa #wpadminbar{display:none!important}'
			. '#sba-pulsante{position:fixed;bottom:16px;' . $lato . ':16px;z-index:100000;width:44px;height:44px;border-radius:50%;border:0;padding:0;margin:0;background:#1d2327;color:#fff;box-shadow:0 2px 8px rgba(0,0,0,.35);cursor:pointer;display:flex;align-items:center;justify-content:center;opacity:.85}'
			. '#sba-pulsante:hover,#sba-pulsante:focus-visible{opacity:1;outline:2px solid #fff;outline-offset:2px}'
			. '#sba-pulsante .dashicons{font-size:24px;width:24px;height:24px;line-height:24px}';
		if ( $solo ) {
			// Su schermi larghi la barra resta normale e l'icona non c'è.
			$regole .= '@media screen and (min-width:783px){#sba-pulsante{display:none!important}}';
		}
		echo '<style id="sba-compatta">' . $regole . '</style>' . "\n";
		// Stato iniziale: sui telefoni la barra parte chiusa; sui computer come
		// scelto nelle impostazioni. Il browser ricorda l'ultima scelta, separata
		// per telefono (sba-t) e computer (sba-c).
		$js = '(function(){var T=window.matchMedia("(max-width:782px)"),solo=' . ( $solo ? 'true' : 'false' ) . ',avvioC=' . wp_json_encode( $o['avvio'] ) . ';'
			. 'window.sbaChiave=function(){return T.matches?"sba-t":"sba-c";};'
			. 'window.sbaChiudi=function(){var tel=T.matches;if(solo&&!tel){return false;}var v=null;try{v=localStorage.getItem(window.sbaChiave());}catch(e){}'
			. 'if(v===null){return tel?true:(avvioC==="chiusa");}return v==="0";};'
			. 'if(window.sbaChiudi()){document.documentElement.classList.add("sba-chiusa");}})();';
		echo '<script id="sba-compatta-js">' . $js . '</script>' . "\n";
	}

	/** Icona per aprire e chiudere la barra, in un angolo in basso. */
	public function compatta_pulsante() {
		if ( ! $this->compatta_attiva() ) {
			return;
		}
		$o    = self::opzioni();
		$solo = 'telefoni' === $o['compatta'];
		?>
		<button type="button" id="sba-pulsante" aria-controls="wpadminbar"><span class="dashicons dashicons-wordpress" aria-hidden="true"></span></button>
		<script>
		(function(){
			var h=document.documentElement,b=document.body,p=document.getElementById('sba-pulsante'),
				m=window.matchMedia('(max-width:782px)');
			if(!p){return;}
			function chiusa(){return h.classList.contains('sba-chiusa');}
			function aggiorna(){
				var c=chiusa();
				// Molti temi spostano la testata di 32 o 46 pixel quando c'è la classe admin-bar.
				if(c){b.classList.remove('admin-bar');}else{b.classList.add('admin-bar');}
				p.setAttribute('aria-expanded',c?'false':'true');
				p.setAttribute('aria-label',c?'Mostra la barra di amministrazione':'Nascondi la barra di amministrazione');
				p.title=p.getAttribute('aria-label');
			}
			p.addEventListener('click',function(){
				h.classList.toggle('sba-chiusa');
				try{localStorage.setItem(window.sbaChiave(),chiusa()?'0':'1');}catch(e){}
				aggiorna();
			});
			if(m.addEventListener){m.addEventListener('change',function(e){if(!e.matches){h.classList.remove('sba-chiusa');}aggiorna();});}
			aggiorna();
		})();
		</script>
		<?php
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
		$compatta  = is_array( $valore ) && isset( $valore['compatta'] ) && in_array( $valore['compatta'], array( 'no', 'telefoni', 'sempre' ), true ) ? $valore['compatta'] : 'no';
		$avvio     = is_array( $valore ) && isset( $valore['avvio'] ) && in_array( $valore['avvio'], array( 'aperta', 'chiusa' ), true ) ? $valore['avvio'] : 'aperta';
		$posizione = is_array( $valore ) && isset( $valore['posizione'] ) && in_array( $valore['posizione'], array( 'sinistra', 'destra' ), true ) ? $valore['posizione'] : 'sinistra';
		return array(
			'nascoste'  => array_values( array_unique( $nascoste ) ),
			'compatta'  => $compatta,
			'posizione' => $posizione,
			'correggi'  => is_array( $valore ) && ! empty( $valore['correggi'] ) ? 1 : 0,
			'avvio'     => $avvio,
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
				<h2>Barra compatta sul sito pubblico</h2>
				<p style="max-width:720px">Sul sito (non nel pannello) la barra può restare chiusa e comparire solo quando tocchi l'icona in un angolo in basso. Così vedi il sito come lo vede chi non è collegato, e su telefono la barra non copre più il menu.</p>
				<table class="form-table" role="presentation" style="max-width:720px">
					<tr><th scope="row">Barra compatta</th><td>
						<?php foreach ( array( 'no' => 'No, barra sempre visibile', 'telefoni' => 'Solo su telefoni (schermi fino a 782 pixel)', 'sempre' => 'Su tutti i dispositivi' ) as $v => $l ) : ?>
							<label style="display:block"><input type="radio" name="<?php echo esc_attr( self::OPTION ); ?>[compatta]" value="<?php echo esc_attr( $v ); ?>" <?php checked( $o['compatta'], $v ); ?>> <?php echo esc_html( $l ); ?></label>
						<?php endforeach; ?>
					</td></tr>
					<tr><th scope="row">Sui computer la barra parte</th><td>
						<?php foreach ( array( 'aperta' => 'Aperta (si chiude con l\'icona)', 'chiusa' => 'Chiusa (si apre con l\'icona)' ) as $v => $l ) : ?>
							<label style="display:block"><input type="radio" name="<?php echo esc_attr( self::OPTION ); ?>[avvio]" value="<?php echo esc_attr( $v ); ?>" <?php checked( $o['avvio'], $v ); ?>> <?php echo esc_html( $l ); ?></label>
						<?php endforeach; ?>
						<p class="description">Vale con "Su tutti i dispositivi". Sui telefoni la barra parte sempre chiusa.</p>
					</td></tr>
					<tr><th scope="row">Posizione dell'icona</th><td>
						<?php foreach ( array( 'sinistra' => 'In basso a sinistra', 'destra' => 'In basso a destra' ) as $v => $l ) : ?>
							<label style="display:block"><input type="radio" name="<?php echo esc_attr( self::OPTION ); ?>[posizione]" value="<?php echo esc_attr( $v ); ?>" <?php checked( $o['posizione'], $v ); ?>> <?php echo esc_html( $l ); ?></label>
						<?php endforeach; ?>
					</td></tr>
					<tr><th scope="row">Telefoni</th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[correggi]" value="1" <?php checked( $o['correggi'], 1 ); ?>> Tieni la barra agganciata in cima allo schermo</label>
						<p class="description">Corregge la striscia vuota che compare sopra la barra sui telefoni con alcuni temi, quando la barra copre la testata.</p>
					</td></tr>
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
			<li><strong>Barra compatta:</strong> sul sito pubblico la barra parte chiusa e al suo posto c'è un'icona rotonda con il logo di WordPress in un angolo in basso. Toccala per aprire la barra, toccala di nuovo per chiuderla. Sui telefoni la barra parte chiusa; sui computer parte aperta o chiusa come scegli in "Sui computer la barra parte". Il browser ricorda se l'hai lasciata aperta o chiusa, separatamente per telefono e computer. Nel pannello di amministrazione la barra resta sempre normale.</li>
			<li>Con la barra chiusa il sito si vede come lo vede un visitatore: niente spazio in alto riservato alla barra e niente spostamenti della testata. Restano però le parti che il sito mostra solo a chi è collegato (per esempio i link "Modifica").</li>
			<li><strong>Telefoni, barra agganciata in cima:</strong> sugli schermi fino a 600 pixel WordPress fa scorrere la barra con la pagina. Con alcuni temi la barra finisce così 46 pixel più in basso, con una striscia vuota sopra e la testata coperta. La casella la tiene ferma in cima allo schermo. È attiva di partenza; toglila se il tuo tema non ha il problema.</li>
			<li>"Solo su telefoni" chiude la barra sugli schermi fino a 782 pixel, cioè dove WordPress la mostra più alta e dove copre più spesso il menu; sui computer resta normale.</li>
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
