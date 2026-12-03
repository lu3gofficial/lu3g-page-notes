# Registro delle modifiche

## 1.1.0
- Nuovo pulsante **Copia prompt** nella barra delle note: copia negli appunti un prompt pronto per Claude con tutte le note aperte, di questa pagina o di tutto il sito, raggruppate per pagina e numerate come sulle pagine. Per ogni nota: richiesta, risposte, testo che c'era nella zona, titolo vicino, widget Elementor (tipo, data-id, ID del contenuto), selettore CSS, immagini, link, dimensione e posizione della zona e link diretto alla nota.
- Con ogni nuova nota si salva il contesto della zona (meta `_lu3g_pn_context`), così il prompt descrive anche le note di pagine che non sono aperte. Per le note della pagina aperta il contesto si completa con quello che si vede ora, anche per le note scritte con la 1.0.
- API: nuova rotta `GET notes/all?status=open|resolved|all` con le note di tutto il sito; `POST notes` accetta `context`.
- Pulsanti leggibili al passaggio del mouse: ogni stato (hover, focus, attivo) fissa insieme sfondo, bordo e testo, così i temi e i kit di Elementor non lasciano più testo bianco su grigio chiaro. Hover più chiari: nero → blu per i pulsanti principali, verde pieno per "Risolta", rosso pieno per "Elimina".
- Su mobile la barra va a capo invece di uscire dallo schermo.

## 1.0.1
- `includes/class-updater.php` ora è generato dal modello comune di [lu3g-updater](https://github.com/lu3gofficial/lu3g-updater) (1.0.0), a partire dal nuovo file `.lu3g-updater`. Il codice dell'updater è lo stesso di prima: cambia solo il commento in cima.
- Release avviabile anche da GitHub, senza computer: *Actions → Release → Run workflow* sul branch `main`. Il tag lo crea l'automazione dalla `Version` del plugin, e si ferma se quella versione è già pubblicata.

## 1.0.0
- Prima versione: note disegnate sulle pagine dal frontend, con risposte, stato aperta/risolta, modifica ed eliminazione.
- Zone agganciate agli elementi della pagina (id, data-id di Elementor o percorso CSS) con posizione di riserva sulla pagina intera.
- Pulsante nella barra admin con il numero di note aperte, elenco delle note della pagina, link diretto a una nota (`?lu3g-note=ID`).
- Bacheca: menu "Note LU3G" con pagina, stato e risposte, filtro aperte/risolte; impostazioni per scegliere chi usa le note.
- API REST `lu3g-notes/v1`, riservata agli utenti con il permesso.
- Aggiornamenti automatici dalle release GitHub, come gli altri plugin LU3G.
