# LU3G Page Notes

Note sulle pagine del sito, direttamente dal frontend. Si disegna una zona della pagina, si scrive un commento e i colleghi rispondono, sempre guardando il sito.

## Uso

1. Collegati al sito con un utente di un ruolo abilitato (di serie: amministratori, editor e Revisore note).
2. Nella barra admin in alto premi **Note LU3G**: compaiono le zone già commentate e una barra in basso a destra.
3. **+ Nuova nota**, poi trascina per disegnare la zona (un clic crea una zona piccola), scrivi il testo e premi **Salva nota** (o Ctrl+Invio).
4. Clicca una zona per leggere la nota, rispondere, segnarla come **risolta** o riaprirla. Chi l'ha scritta (o un amministratore) può modificarla ed eliminarla.
5. **Elenco** mostra tutte le note della pagina; la spunta **Risolte** mostra anche quelle chiuse.
6. **Copia prompt** copia negli appunti un prompt per Claude con le note aperte di **questa pagina** o di **tutto il sito**. Il prompt dà per scontato che Claude possa già modificare il sito (database, API o WP-CLI) e per ogni nota dice dove si trova il contenuto: ID del contenuto, documento ed elemento di Elementor con il valore attuale dei campi, oppure il blocco di Gutenberg. Le note risolte restano fuori.

In bacheca la pagina **LU3G → Note** (menu di [LU3G Hub](https://github.com/lu3gofficial/lu3g-hub); senza Hub, voce **LU3G Note**) elenca le note di tutto il sito, con filtro Aperte / Risolte / Tutte, **Apri sul sito** (pagina con la nota già aperta, `?lu3g-note=ID`), **Risolta / Riapri** ed **Elimina**. Grafica comune ai plugin LU3G: intestazione scura con il logo, card, Manrope.

## Impostazioni

*LU3G → Note → Impostazioni* (solo amministratori; i vecchi indirizzi *Impostazioni → Note LU3G* ed `edit.php?post_type=lu3g_note` portano qui):

- **Ruoli che usano le note**: una casella per ogni ruolo, anche quelli aggiunti da altri plugin. I ruoli spuntati ricevono il permesso `lu3g_page_notes`, che vale solo per le note (vederle, scriverle, rispondere, segnarle come risolte, vedere l'elenco in bacheca). Amministratore e Revisore note sono sempre abilitati.
- **Ruolo "Revisore note"** (`lu3g_note_reviewer`): solo `read` e `lu3g_page_notes`. Per chi deve solo lasciare note, per esempio un cliente: si crea l'utente con questo ruolo e basta.
- **Chi può usare solo le note resta sul sito** (attivo di serie): chi ha il permesso delle note ma non può scrivere contenuti (`edit_posts`) dopo il login va al sito, e se apre la bacheca torna al sito, tranne il proprio profilo. La barra in alto resta sempre visibile e non ha collegamenti alla bacheca. A questi utenti non compare **Copia prompt**, che serve a chi sviluppa.

Modificare o eliminare una nota: chi l'ha scritta o un amministratore. I visitatori non vedono niente e non scaricano nessun file del plugin; l'API risponde solo agli utenti con il permesso.

Dalla 1.2.0 in giù il permesso era un livello (solo amministratori / editor e amministratori / anche autori): al primo avvio della 1.3.0 i ruoli che avevano quel livello vengono spuntati da soli.

## Come funziona

| File | Contenuto |
|---|---|
| `lu3g-page-notes.php` | Bootstrap, intestazione con `Update URI`, costanti `LU3G_PN_*` |
| `includes/class-roles.php` | Permesso `lu3g_page_notes`, ruoli scelti, ruolo Revisore note, niente bacheca per chi usa solo le note |
| `includes/class-notes.php` | Tipi di contenuto `lu3g_note` (nota) e `lu3g_note_reply` (risposta, figlia della nota), permessi, chiave della pagina, formato per l'API |
| `includes/class-source.php` | Dove si trova nel database il contenuto di una zona: contenuto WordPress, documento ed elemento di Elementor (anche nei template), blocco di Gutenberg |
| `includes/class-rest.php` | API `lu3g-notes/v1`: elenco (della pagina e di tutto il sito), creazione, modifica, eliminazione di note e risposte |
| `includes/class-frontend.php` | Pulsante nella barra admin e caricamento degli asset solo per chi ha il permesso |
| `includes/class-admin.php` | Pagina LU3G → Note (sotto LU3G Hub, o voce propria): schede Note e Impostazioni, azioni via admin-post |
| `includes/class-updater.php` | Aggiornamenti dalle release GitHub, come negli altri plugin LU3G |
| `assets/js/page-notes.js` | Livello delle note: disegno, popover, risposte, elenco, prompt per Claude (JavaScript senza dipendenze) |
| `assets/css/page-notes.css` | Stili del livello sul sito, tutti sotto `.lu3g-pn-*` |
| `assets/css/admin.css`, `assets/fonts/`, `assets/lu3g-*.svg` | Grafica LU3G della pagina in bacheca (prefisso `lpn-`, Manrope, logo e icona) |

**Pagina.** Le note si legano all'indirizzo, ridotto a percorso relativo alla home senza parametri di tracciamento (`/chi-siamo/?utm_source=x` → `chi-siamo`). Funziona per pagine, articoli, archivi e prodotti.

**Posizione delle zone.** Ogni zona si salva in due modi:
- agganciata all'elemento della pagina che la contiene (selettore CSS che preferisce `id` e `data-id` di Elementor) con coordinate in frazioni del suo riquadro: se la finestra si stringe o si passa al mobile, la zona segue l'elemento;
- in coordinate della pagina intera, usate se l'elemento non c'è più o è nascosto a quella larghezza. In quel caso la zona ha il bordo puntinato e la nota dice che la posizione è approssimativa.

**Contesto per il prompt.** Quando si salva una nota, lo script registra cosa c'era nella zona: testo, titolo più vicino sopra la zona, elemento e selettore, widget di Elementor (tipo, `data-id`, ID del contenuto `data-elementor-id`), immagini, link, larghezza della finestra. Finisce nel meta `_lu3g_pn_context` e serve al prompt anche per le pagine che non sono aperte.

**Hook** per estensioni: `lu3g_page_notes_created( $note_id )`, `lu3g_page_notes_replied( $reply_id, $note_id )`, filtri `lu3g_page_notes_capability` e `lu3g_page_notes_active`.

## Rilascio

Come gli altri plugin LU3G: aggiorna `Version:` e `LU3G_PN_VERSION` in `lu3g-page-notes.php`, `Stable tag:` in `readme.txt`, aggiungi la voce in `CHANGELOG.md`, poi invia il tag `vX.Y.Z`. La GitHub Action controlla la versione, crea `lu3g-page-notes.zip` con `bin/build.sh` e pubblica la release.

LU3G Hub lo trova da solo se il repository è pubblico, ha la proprietà `Plugin_Wordpress` = `yes` e l'ultima release ha lo zip.
