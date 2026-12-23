<?php
/**
 * Bacheca: pagina LU3G → Note (sotto il menu di LU3G Hub; senza Hub, voce propria "LU3G Note"), con le schede
 * Note (tutte le note del sito) e Impostazioni (ruoli, Revisore note, bacheca).
 *
 * Grafica come gli altri plugin LU3G (LU3G MailUp, LU3G Manutenzione): intestazione scura con il logo, card bianche,
 * Manrope, barra di salvataggio in basso. Regole in assets/css/admin.css con il prefisso lpn-.
 *
 * Le azioni passano da admin-post.php con nonce: risolvere/riaprire chi usa le note, eliminare chi ha scritto la
 * nota o un amministratore (come dal sito), salvare le impostazioni solo un amministratore.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LU3G_PN_Admin {

	const PAGE     = 'lu3g-page-notes';
	const PER_PAGE = 30;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 ); // dopo LU3G Hub (priorità 10)
		add_action( 'admin_init', array( __CLASS__, 'redirect_old_screens' ) );
		add_action( 'admin_page_access_denied', array( __CLASS__, 'redirect_old_screens' ) ); // la vecchia pagina non esiste più: WordPress si ferma prima di admin_init
		add_action( 'admin_post_lu3g_pn_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_lu3g_pn_status', array( __CLASS__, 'handle_status' ) );
		add_action( 'admin_post_lu3g_pn_delete', array( __CLASS__, 'handle_delete' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( LU3G_PN_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE ), array_filter( $args, 'strlen' ) ), admin_url( 'admin.php' ) );
	}

	/** Indirizzo della pagina con la nota aperta: lo script accende le note e apre quella. */
	public static function view_url( $post_id ) {
		$url = (string) get_post_meta( $post_id, '_lu3g_pn_url', true );
		return $url ? add_query_arg( 'lu3g-note', (int) $post_id, $url ) : '';
	}

	/* ------------------------------------------------------------------ menu */

	/** Sotto il menu "LU3G" di LU3G Hub, come gli altri plugin LU3G; senza Hub, voce propria "LU3G Note". */
	public static function menu() {
		global $admin_page_hooks;
		$cap = LU3G_PN_Notes::capability();
		if ( isset( $admin_page_hooks['lu3g-hub'] ) ) {
			$hook = add_submenu_page( 'lu3g-hub', 'LU3G Page Notes', 'Note', $cap, self::PAGE, array( __CLASS__, 'render' ) );
		} else {
			$svg  = (string) file_get_contents( LU3G_PN_PATH . 'assets/lu3g-icon.svg' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$hook = add_menu_page( 'LU3G Page Notes', 'LU3G Note', $cap, self::PAGE, array( __CLASS__, 'render' ), 'data:image/svg+xml;base64,' . base64_encode( $svg ), 84 ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		}
		add_action( 'load-' . $hook, array( __CLASS__, 'load' ) );
	}

	/** Fino alla 1.3.0: elenco in "Note LU3G" e impostazioni in Impostazioni → Note LU3G. I vecchi indirizzi arrivano qui. */
	public static function redirect_old_screens() {
		global $pagenow;
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- solo rinvii
		if ( 'options-general.php' === $pagenow && isset( $_GET['page'] ) && self::PAGE === $_GET['page'] ) {
			wp_safe_redirect( self::url( array( 'tab' => 'impostazioni' ) ) );
			exit;
		}
		if ( 'edit.php' === $pagenow && isset( $_GET['post_type'] ) && LU3G_PN_Notes::TYPE === $_GET['post_type'] ) {
			$status = isset( $_GET['lu3g_status'] ) ? sanitize_key( $_GET['lu3g_status'] ) : '';
			wp_safe_redirect( self::url( array( 'status' => $status ) ) );
			exit;
		}
		// phpcs:enable
	}

	public static function load() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter(
			'admin_body_class',
			function ( $c ) {
				return $c . ' lu3g-page-notes-page';
			}
		);
	}

	public static function assets() {
		wp_enqueue_style( 'lu3g-page-notes-admin', LU3G_PN_URL . 'assets/css/admin.css', array(), LU3G_PN_VERSION );
		wp_add_inline_style( 'lu3g-page-notes-admin', '@font-face{font-family:"LU3G Manrope";src:url(' . esc_url( LU3G_PN_URL . 'assets/fonts/manrope-latin-wght.woff2' ) . ') format("woff2");font-weight:200 800;font-display:swap}' );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">Apri</a>' );
		return $links;
	}

	/* ------------------------------------------------------------------ azioni */

	private static function flash( $type, $message ) {
		set_transient( 'lu3g_pn_flash_' . get_current_user_id(), array( $type, $message ), 60 );
	}

	private static function back( array $fallback = array() ) {
		$back = isset( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( $back ? $back : self::url( $fallback ) );
		exit;
	}

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Permesso negato.' );
		}
		check_admin_referer( 'lu3g_pn_save' );
		$roles = isset( $_POST['roles'] ) ? (array) wp_unslash( $_POST['roles'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- pulito da sanitize_roles()
		update_option( LU3G_PN_Roles::OPT_ROLES, LU3G_PN_Roles::sanitize_roles( $roles ) );
		LU3G_PN_Roles::sync();
		update_option( LU3G_PN_Roles::OPT_LOCK, empty( $_POST['lock'] ) ? '0' : '1' );
		self::flash( 'ok', 'Impostazioni salvate.' );
		self::back( array( 'tab' => 'impostazioni' ) );
	}

	private static function note_from_post() {
		$id   = isset( $_POST['note'] ) ? (int) $_POST['note'] : 0; // phpcs:ignore WordPress.Security.NonceVerification -- verificato da chi chiama
		$post = get_post( $id );
		return $post && LU3G_PN_Notes::TYPE === $post->post_type ? $post : null;
	}

	public static function handle_status() {
		if ( ! LU3G_PN_Notes::can_use() ) {
			wp_die( 'Permesso negato.' );
		}
		$post = self::note_from_post();
		check_admin_referer( 'lu3g_pn_status_' . ( $post ? $post->ID : 0 ) );
		if ( $post ) {
			$resolved = isset( $_POST['status'] ) && 'resolved' === $_POST['status'];
			update_post_meta( $post->ID, '_lu3g_pn_status', $resolved ? 'resolved' : 'open' );
			self::flash( 'ok', $resolved ? 'Nota segnata come risolta.' : 'Nota riaperta.' );
		}
		self::back();
	}

	public static function handle_delete() {
		$post = self::note_from_post();
		check_admin_referer( 'lu3g_pn_delete_' . ( $post ? $post->ID : 0 ) );
		if ( ! $post || ! LU3G_PN_Notes::can_edit( $post ) ) {
			wp_die( 'Solo chi ha scritto la nota o un amministratore può eliminarla.' );
		}
		wp_delete_post( $post->ID, true ); // le risposte se ne vanno con LU3G_PN_Notes::delete_replies()
		self::flash( 'ok', 'Nota eliminata.' );
		self::back();
	}

	/* ------------------------------------------------------------------ pagina */

	/** Numero di note per stato (aperte, risolte) e di pagine con note aperte. */
	private static function counts() {
		$open  = 0;
		$done  = 0;
		$pages = array();
		$ids   = get_posts(
			array(
				'post_type'      => LU3G_PN_Notes::TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		update_meta_cache( 'post', $ids );
		foreach ( $ids as $id ) {
			if ( 'resolved' === get_post_meta( $id, '_lu3g_pn_status', true ) ) {
				++$done;
			} else {
				++$open;
				$pages[ (string) get_post_meta( $id, '_lu3g_pn_page', true ) ] = true;
			}
		}
		return array(
			'open'     => $open,
			'resolved' => $done,
			'all'      => $open + $done,
			'pages'    => count( $pages ),
		);
	}

	public static function render() {
		if ( ! LU3G_PN_Notes::can_use() ) {
			wp_die( 'Permessi insufficienti.' );
		}
		$admin  = current_user_can( 'manage_options' );
		$tab    = $admin && isset( $_GET['tab'] ) && 'impostazioni' === $_GET['tab'] ? 'impostazioni' : 'note'; // phpcs:ignore WordPress.Security.NonceVerification
		$counts = self::counts();
		$key    = 'lu3g_pn_flash_' . get_current_user_id();
		$flash  = get_transient( $key );
		delete_transient( $key );
		$logo = (string) file_get_contents( LU3G_PN_PATH . 'assets/lu3g-logo.svg' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		?>
		<div class="wrap lu3g-page-notes"><h1 class="screen-reader-text">LU3G Page Notes</h1>
			<header class="lpn-hero"><div class="lpn-hero__glow" aria-hidden="true"></div>
				<div class="lpn-hero__brand"><div class="lpn-hero__logo"><?php echo $logo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG del plugin ?></div><div>
					<p class="lpn-hero__eyebrow">LU3G Page Notes</p>
					<h2 class="lpn-hero__title">Note sulle pagine</h2>
					<p class="lpn-hero__lead">Le note si scrivono guardando il sito: nella barra in alto premi <strong>Note LU3G</strong>, poi <strong>Nuova nota</strong> e disegna la zona. Qui trovi quelle di tutto il sito.</p>
				</div></div>
				<dl class="lpn-stats lpn-stats--3">
					<div><dt>Note aperte</dt><dd><?php echo (int) $counts['open']; ?></dd></div>
					<div><dt>Pagine con note aperte</dt><dd><?php echo (int) $counts['pages']; ?></dd></div>
					<div><dt>Risolte</dt><dd><?php echo (int) $counts['resolved']; ?></dd></div>
				</dl>
			</header>

			<?php if ( $admin ) : ?>
				<nav class="lpn-tabs" aria-label="Sezioni">
					<a href="<?php echo esc_url( self::url() ); ?>" class="<?php echo 'note' === $tab ? 'is-active' : ''; ?>">Note<?php echo $counts['open'] && 'note' !== $tab ? ' <span class="lpn-tabs__count">' . (int) $counts['open'] . '</span>' : ''; ?></a>
					<a href="<?php echo esc_url( self::url( array( 'tab' => 'impostazioni' ) ) ); ?>" class="<?php echo 'impostazioni' === $tab ? 'is-active' : ''; ?>">Impostazioni</a>
				</nav>
			<?php endif; ?>

			<div class="lpn-body">
				<?php if ( is_array( $flash ) ) : ?>
					<p class="lpn-msg <?php echo 'error' === $flash[0] ? 'is-error' : 'is-ok'; ?>" role="status"><?php echo esc_html( $flash[1] ); ?></p>
				<?php endif; ?>
				<?php
				if ( 'impostazioni' === $tab ) {
					self::render_settings();
				} else {
					self::render_notes( $counts );
				}
				?>
			</div>
			<p class="lpn-foot">LU3G Page Notes <?php echo esc_html( LU3G_PN_VERSION ); ?></p>
		</div>
		<?php
	}

	/** Titolo di una card, con il numero del passo (0 = senza numero). */
	private static function head( $n, $title, $desc = '' ) {
		return '<h3>' . ( $n ? '<span class="lpn-step">' . (int) $n . '</span>' : '' ) . esc_html( $title ) . '</h3>' . ( $desc ? '<p>' . esc_html( $desc ) . '</p>' : '' );
	}

	/* ------------------------------------------------------------------ scheda Note */

	/** Nome leggibile della pagina di una nota: titolo del contenuto, o il percorso. */
	private static function page_label( $note_id, array &$cache ) {
		$key = (string) get_post_meta( $note_id, '_lu3g_pn_page', true );
		if ( ! isset( $cache[ $key ] ) ) {
			$post          = LU3G_PN_Source::post_for_url( (string) get_post_meta( $note_id, '_lu3g_pn_url', true ) );
			$cache[ $key ] = $post ? get_the_title( $post ) : ( '/' === $key ? 'Home' : '/' . $key );
		}
		return array( $cache[ $key ], '/' === $key ? '/' : '/' . $key );
	}

	private static function render_notes( array $counts ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- filtri in sola lettura
		$status = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : 'open';
		$status = in_array( $status, array( 'open', 'resolved', 'all' ), true ) ? $status : 'open';
		$paged  = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1;
		// phpcs:enable
		$args = array(
			'post_type'      => LU3G_PN_Notes::TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => self::PER_PAGE,
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		if ( 'resolved' === $status ) {
			$args['meta_query'] = array( array( 'key' => '_lu3g_pn_status', 'value' => 'resolved' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		} elseif ( 'open' === $status ) {
			$args['meta_query'] = array( array( 'key' => '_lu3g_pn_status', 'value' => 'resolved', 'compare' => '!=' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}
		$query  = new WP_Query( $args );
		$labels = array(
			'open'     => 'Aperte',
			'resolved' => 'Risolte',
			'all'      => 'Tutte',
		);
		$back   = self::url( array( 'status' => 'open' === $status ? '' : $status, 'paged' => $paged > 1 ? (string) $paged : '' ) );
		$cache  = array();
		?>
		<section class="lpn-card">
			<div class="lpn-card__head"><?php echo self::head( 0, 'Note del sito', 'Dalla più recente. "Apri sul sito" porta alla pagina con la nota già aperta, dove si risponde e si vede la zona. Per passare le note a Claude usa "Copia prompt" nella barra delle note sul sito.' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<nav class="lpn-filters" aria-label="Filtra per stato">
				<?php foreach ( $labels as $value => $label ) : ?>
					<a href="<?php echo esc_url( self::url( array( 'status' => 'open' === $value ? '' : $value ) ) ); ?>" class="<?php echo $status === $value ? 'is-active' : ''; ?>"><?php echo esc_html( $label ); ?> <span><?php echo (int) $counts[ $value ]; ?></span></a>
				<?php endforeach; ?>
			</nav>
			<table class="lpn-table lpn-table--notes">
				<thead><tr><th class="lpn-col-note">Nota</th><th class="lpn-col-page">Pagina</th><th class="lpn-col-status">Stato</th><th class="lpn-col-actions"><span class="screen-reader-text">Azioni</span></th></tr></thead>
				<tbody>
				<?php if ( ! $query->posts ) : ?>
					<tr><td colspan="4" class="lpn-empty"><?php echo 'open' === $status ? 'Nessuna nota aperta. Le note si aggiungono dal sito: barra in alto → Note LU3G.' : 'Nessuna nota.'; ?></td></tr>
				<?php endif; ?>
				<?php
				foreach ( $query->posts as $post ) :
					$resolved = 'resolved' === get_post_meta( $post->ID, '_lu3g_pn_status', true );
					$author   = LU3G_PN_Notes::author( $post->post_author );
					$replies  = LU3G_PN_Notes::reply_count( $post->ID );
					$page     = self::page_label( $post->ID, $cache );
					$view     = self::view_url( $post->ID );
					?>
					<tr>
						<td>
							<div class="lpn-note-text"><?php echo esc_html( wp_trim_words( $post->post_content, 40, '…' ) ); ?></div>
							<small><?php echo esc_html( $author['name'] ); ?> · <?php echo esc_html( wp_date( 'j M Y, H:i', get_post_time( 'U', true, $post ) ) ); ?><?php echo $replies ? ' · ' . esc_html( 1 === $replies ? '1 risposta' : $replies . ' risposte' ) : ''; ?></small>
						</td>
						<td><strong><?php echo esc_html( $page[0] ); ?></strong><br><small><?php echo esc_html( $page[1] ); ?></small></td>
						<td><span class="lpn-badge <?php echo $resolved ? 'is-resolved' : 'is-open'; ?>"><?php echo $resolved ? 'Risolta' : 'Aperta'; ?></span></td>
						<td><div class="lpn-actions">
							<?php if ( $view ) : ?>
								<a class="lpn-btn lpn-btn--small lpn-btn--primary" href="<?php echo esc_url( $view ); ?>" target="_blank" rel="noopener">Apri sul sito</a>
							<?php endif; ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<?php wp_nonce_field( 'lu3g_pn_status_' . $post->ID ); ?>
								<input type="hidden" name="action" value="lu3g_pn_status"><input type="hidden" name="note" value="<?php echo (int) $post->ID; ?>">
								<input type="hidden" name="status" value="<?php echo $resolved ? 'open' : 'resolved'; ?>"><input type="hidden" name="back" value="<?php echo esc_url( $back ); ?>">
								<button type="submit" class="lpn-btn lpn-btn--small <?php echo $resolved ? '' : 'lpn-btn--ok'; ?>"><?php echo $resolved ? 'Riapri' : '✓ Risolta'; ?></button>
							</form>
							<?php if ( LU3G_PN_Notes::can_edit( $post ) ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('Eliminare questa nota e le sue risposte?');">
									<?php wp_nonce_field( 'lu3g_pn_delete_' . $post->ID ); ?>
									<input type="hidden" name="action" value="lu3g_pn_delete"><input type="hidden" name="note" value="<?php echo (int) $post->ID; ?>"><input type="hidden" name="back" value="<?php echo esc_url( $back ); ?>">
									<button type="submit" class="lpn-btn lpn-btn--small lpn-btn--danger">Elimina</button>
								</form>
							<?php endif; ?>
						</div></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php
			if ( $query->max_num_pages > 1 ) {
				echo '<div class="lpn-pages">';
				echo paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					array(
						'base'      => add_query_arg( 'paged', '%#%', self::url( array( 'status' => 'open' === $status ? '' : $status ) ) ),
						'format'    => '',
						'current'   => $paged,
						'total'     => $query->max_num_pages,
						'prev_text' => '‹',
						'next_text' => '›',
					)
				);
				echo '</div>';
			}
			?>
		</section>
		<?php
	}

	/* ------------------------------------------------------------------ scheda Impostazioni */

	private static function render_settings() {
		$selected = LU3G_PN_Roles::selected();
		$fixed    = LU3G_PN_Roles::fixed();
		$names    = wp_roles()->get_names();
		$users    = count_users();
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'lu3g_pn_save' ); ?>
			<input type="hidden" name="action" value="lu3g_pn_save">

			<section class="lpn-card">
				<div class="lpn-card__head"><?php echo self::head( 1, 'Ruoli che usano le note', 'Chi ha uno di questi ruoli vede le note sul sito, ne scrive di nuove, risponde, le segna come risolte e vede questa pagina. Una nota la modifica o la elimina chi l\'ha scritta o un amministratore. I visitatori non collegati non vedono niente.' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<div class="lpn-roles">
					<?php
					foreach ( $names as $slug => $label ) :
						$is_fixed = in_array( $slug, $fixed, true );
						$count    = isset( $users['avail_roles'][ $slug ] ) ? (int) $users['avail_roles'][ $slug ] : 0;
						?>
						<label class="lpn-toggle lpn-role<?php echo $is_fixed ? ' is-fixed' : ''; ?>">
							<input type="checkbox" name="roles[]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( in_array( $slug, $selected, true ) ); ?> <?php disabled( $is_fixed ); ?>>
							<span class="lpn-toggle__ui" aria-hidden="true"></span>
							<span><strong><?php echo esc_html( translate_user_role( $label ) ); ?></strong>
							<small><?php echo esc_html( ( 1 === $count ? '1 utente' : $count . ' utenti' ) . ( $is_fixed ? ' · sempre abilitato' : '' ) ); ?></small></span>
						</label>
					<?php endforeach; ?>
				</div>
			</section>

			<section class="lpn-card">
				<div class="lpn-card__head"><?php echo self::head( 2, 'Ruolo "Revisore note"' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<p class="lpn-help" style="margin-top:0 !important">Per chi deve <strong>solo</strong> lasciare note, per esempio un cliente: in <a href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>">Utenti → Aggiungi nuovo</a> scegli il ruolo <strong>Revisore note</strong>, oppure cambia il ruolo a un utente esistente. Può collegarsi, guardare il sito e usare le note, nient'altro: non scrive articoli o pagine e non cambia impostazioni.</p>
			</section>

			<section class="lpn-card">
				<div class="lpn-card__head"><?php echo self::head( 3, 'Bacheca' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<label class="lpn-toggle">
					<input type="checkbox" name="lock" value="1" <?php checked( LU3G_PN_Roles::lock_enabled() ); ?>>
					<span class="lpn-toggle__ui" aria-hidden="true"></span>
					<span><strong>Chi può usare solo le note resta sul sito</strong>
					<small>Dopo il login va direttamente al sito con la barra delle note, e se apre la bacheca torna al sito (il proprio profilo resta raggiungibile, per cambiare la password). Vale per il Revisore note e per ogni ruolo che non può scrivere contenuti, come Sottoscrittore o Cliente.</small></span>
				</label>
			</section>

			<div class="lpn-savebar"><span class="lpn-savebar__text">I permessi cambiano subito per tutti gli utenti dei ruoli scelti.</span><span class="lpn-savebar__actions">
				<button type="submit" class="lpn-btn lpn-btn--primary">Salva impostazioni</button>
			</span></div>
		</form>
		<?php
	}
}
