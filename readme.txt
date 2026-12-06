=== Staipa Barra Amministrazione ===
Contributors: staipa
Tags: admin bar, toolbar, barra, amministrazione
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Alleggerisce la barra di amministrazione: scegli quali voci nascondere, con una casella per ogni voce.

== Description ==

Il plugin annota da solo le voci principali della barra di amministrazione mentre navighi il sito. In Staipa → Barra amministrazione trovi l'elenco: spunta quelle da nascondere e salva.

* Nascondere una voce la toglie solo dalla barra: la funzione resta raggiungibile dal menu laterale.
* Il menu del tuo account non si può nascondere.
* Le scelte valgono per tutti gli utenti che vedono la barra.
* Barra compatta: sul sito pubblico la barra può restare chiusa (solo su telefoni o ovunque) e aprirsi con un'icona in un angolo in basso.

= Interruttore di emergenza =

In wp-config.php: `define( 'STAIPA_SPEGNI', 'barra-amministrazione' );` riporta la barra completa senza entrare nel pannello. La stessa costante vale per tutti i plugin Staipa (più nomi separati da virgola, oppure `tutti`).

== Installation ==

1. Carica il plugin e attivalo.
2. Naviga qualche pagina con la barra visibile.
3. Apri Staipa → Barra amministrazione e scegli le voci da nascondere.

== Changelog ==

= 1.4 =
* Barra compatta: nuova scelta "Sui computer la barra parte aperta o chiusa". Sui telefoni parte sempre chiusa; il browser ricorda l'ultima scelta separatamente per telefono e computer.

= 1.3 =
* Telefoni: la barra resta agganciata in cima allo schermo. Con i temi che danno al body position:relative compariva una striscia vuota sopra la barra e la barra copriva la testata. Si può spegnere dalle impostazioni.

= 1.2 =
* Barra compatta sul sito pubblico: la barra parte chiusa e si apre con un'icona rotonda in basso, a sinistra o a destra. Si può attivare solo sui telefoni o su tutti i dispositivi; il browser ricorda se l'hai lasciata aperta. Con la barra chiusa la testata del tema non si sposta e il sito si vede come lo vede un visitatore.

= 1.1 =
* Le impostazioni sono nel menù **Staipa** della barra laterale dell'amministrazione (Staipa → …), che si apre su Staipa Git Updater. I vecchi indirizzi in Impostazioni e Strumenti portano alla pagina nuova; dopo il salvataggio compare di nuovo "Impostazioni salvate".

= 1.0.2 =
* Nomi delle voci più puliti nell'elenco delle impostazioni (caratteri speciali decodificati).

= 1.0.1 =
* Lavora subito prima che la barra venga disegnata, così nasconde anche le voci che alcuni plugin (WP Fastest Cache, UpdraftPlus, Maintenance) aggiungono all'ultimo momento.

= 1.0 =
* Prima versione: sostituisce lo snippet "Barra di amministrazione alleggerita".
