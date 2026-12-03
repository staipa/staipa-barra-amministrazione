# Staipa Barra Amministrazione

Plugin WordPress che alleggerisce la barra di amministrazione (la barra nera in alto): dalle impostazioni scegli quali voci nascondere, con una casella per ogni voce.

## Come si usa

1. Attiva il plugin.
2. Naviga qualche pagina del pannello e del sito pubblico con la barra visibile: il plugin annota da solo le voci che compaiono.
3. Vai in **Staipa → Barra amministrazione**, spunta le voci da nascondere e salva.

Note:

- Nascondere una voce la toglie solo dalla barra: la funzione resta raggiungibile dal menu laterale.
- Il menu del tuo account (in alto a destra) non si può nascondere.
- Le scelte valgono per tutti gli utenti che vedono la barra.
- La casella "Dimentica le voci non spuntate" svuota l'elenco delle voci rilevate (tranne quelle nascoste): utile dopo aver tolto dei plugin.

## Interruttore di emergenza

Se qualcosa non va e non riesci a entrare nel pannello, aggiungi in `wp-config.php`:

```php
define( 'STAIPA_SPEGNI', 'barra-amministrazione' );
```

La barra torna completa. La stessa costante vale per tutti i plugin Staipa: puoi elencarne più di uno separati da virgola, oppure scrivere `tutti`.

## Menù Staipa

Le impostazioni sono nella voce **Staipa** della barra laterale dell'amministrazione, condivisa da tutti i plugin Staipa e aperta su Staipa Git Updater. Il menù è nel file `staipa-menu.php`, uguale in ogni plugin: vale la prima copia caricata. I vecchi indirizzi (Impostazioni → …, Strumenti → …) portano alla pagina nuova.

## Aggiornamenti

Il plugin si aggiorna da GitHub con [Staipa Git Updater](https://github.com/staipa/staipa-git-updater): un aggiornamento arriva quando cambia il numero di `Version` nell'intestazione del file principale.

## Disinstallazione

Cancellando il plugin dal pannello si cancellano anche le sue impostazioni.

## Licenza

GPLv2 o successiva.
