=== LU3G Page Notes ===
Contributors: lu3g
Tags: notes, feedback, review, comments, frontend
Requires at least: 6.0
Requires PHP: 7.4
Stable tag: 1.4.0
License: GPLv2 or later

Note sulle pagine del sito, direttamente dal frontend: si disegna una zona, si scrive un commento e si risponde.

== Descrizione ==
Pensato per le revisioni dei siti con il cliente e tra colleghi.

* Pulsante "Note LU3G" nella barra admin: mostra le zone commentate della pagina.
* Nuova nota: si trascina per disegnare la zona e si scrive il testo.
* Risposte, stato "risolta", modifica ed eliminazione per chi ha scritto la nota o per gli amministratori.
* Le zone seguono gli elementi della pagina anche su tablet e mobile.
* Elenco di tutte le note in bacheca, con filtro per stato e link alla pagina con la nota aperta.
* "Copia prompt": copia le note aperte della pagina o di tutto il sito in un prompt pronto per Claude, con la descrizione di ogni zona.
* Solo i ruoli scelti in LU3G → Note → Impostazioni usano le note; il ruolo "Revisore note" può solo lasciare note e resta sul sito. I visitatori non vedono niente.

== Aggiornamenti ==
Il plugin si aggiorna da solo dalle release di https://github.com/lu3gofficial/lu3g-page-notes.

== Changelog ==

= 1.4.0 =
* Nuova pagina LU3G → Note nel menu di LU3G Hub, con la grafica dei plugin LU3G: elenco delle note e impostazioni.

= 1.3.0 =
* Permesso dedicato alle note, scelta dei ruoli con una casella per ruolo, nuovo ruolo "Revisore note" che può solo usare le note.

= 1.2.0 =
* Il prompt di "Copia prompt" dice dove modificare nel database: contenuto, documento ed elemento di Elementor (anche nei template di header e footer) o blocco, con il valore attuale dei campi.

= 1.1.0 =
* Nuovo pulsante "Copia prompt" nella barra: prompt per Claude con le note aperte della pagina o di tutto il sito.
* Con ogni nota si salva cosa c'era nella zona (testo, titolo vicino, widget Elementor, immagini, link).
* Pulsanti leggibili al passaggio del mouse anche con temi ed Elementor che cambiano i colori dei pulsanti.

= 1.0.1 =
* Aggiornamenti dal modello comune lu3g-updater; release avviabile anche da Actions → Run workflow.

= 1.0.0 =
* Prima versione.
