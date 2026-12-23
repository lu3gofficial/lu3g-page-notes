# Registro delle modifiche

## 1.4.0
- Nuova pagina **LU3G → Note** sotto il menu di LU3G Hub, come gli altri plugin LU3G (senza Hub: voce propria **LU3G Note**), con la stessa grafica: intestazione scura con logo e numeri (note aperte, pagine con note aperte, risolte), card bianche, Manrope, barra di salvataggio.
- Scheda **Note**: tutte le note del sito con filtro Aperte / Risolte / Tutte, pagina di ogni nota, **Apri sul sito**, **Risolta / Riapri** ed **Elimina** (per chi ha scritto la nota o un amministratore). La vedono tutti i ruoli che usano le note.
- Scheda **Impostazioni** (solo amministratori): ruoli con interruttori, ruolo Revisore note, "Chi può usare solo le note resta sul sito".
- Spariti il menu "Note LU3G" e la pagina in *Impostazioni*: i vecchi indirizzi portano alla nuova pagina.

## 1.3.0
- Le note hanno un permesso tutto loro, `lu3g_page_notes`, slegato dalla modifica di articoli e pagine.
- *Impostazioni → Note LU3G*: una casella per ogni ruolo (anche quelli di altri plugin) al posto dei tre livelli. Al primo avvio vengono spuntati i ruoli che avevano il livello scelto prima, quindi nessuno perde l'accesso.
- Nuovo ruolo **Revisore note**: si collega, guarda il sito e usa le note, nient'altro.
- Chi può usare solo le note resta sul sito: dopo il login va al sito, se apre la bacheca torna al sito (il profilo resta raggiungibile), la barra in alto è sempre visibile e senza collegamenti alla bacheca, e non vede **Copia prompt**. Si può spegnere nelle impostazioni.
- Elenco delle note in bacheca per chiunque usi le note; le note degli altri in bacheca le modifica ed elimina solo un amministratore, come già dal sito.

## 1.2.0
- Il prompt di **Copia prompt** ora dà per scontato che Claude possa già modificare il sito e gli dice **dove** si trova il contenuto di ogni zona, invece di fargliela cercare sulla pagina:
  - contenuto WordPress della pagina (tipo, ID, titolo, editor usato, link all'editor);
  - con Elementor: documento che contiene la zona, cioè la pagina o un template condiviso (header, footer, Theme Builder, sezioni salvate), l'elemento dentro `_elementor_data` (id, widget, percorso) e i campi di contenuto con il valore attuale (testi, link, immagini con ID, elenchi ripetibili con `_id`);
  - con l'editor a blocchi: il blocco che contiene il testo della zona, la sua posizione e l'HTML attuale.
- Istruzioni del prompt riscritte come modifiche dirette: dove sta il JSON di Elementor, come salvarlo, rigenerare il CSS, controllare il valore attuale prima di cambiarlo.
- Funziona anche per le note scritte prima della 1.1.0: l'elemento si ricava dal selettore della zona.
- Nuovo file `includes/class-source.php`; `GET notes/all` accetta `source=1`.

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
