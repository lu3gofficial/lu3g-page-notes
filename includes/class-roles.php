<?php
/**
 * Ruoli e permessi delle note.
 *
 * - Le note hanno un permesso tutto loro, "lu3g_page_notes", slegato dalla modifica di articoli e pagine.
 *   Lo ricevono i ruoli spuntati in Impostazioni → Note LU3G (l'amministratore sempre).
 * - Il ruolo "Revisore note" (lu3g_note_reviewer) ha solo "read" e il permesso delle note: si collega, guarda il
 *   sito e scrive le note, e nient'altro.
 * - Chi può usare le note ma nient'altro in bacheca (niente "edit_posts") viene riportato sul sito quando apre la
 *   bacheca, tranne il proprio profilo; si può spegnere nelle impostazioni.
 *
 * Fino alla 1.2.0 il permesso era uno di quelli di WordPress (manage_options, edit_pages, edit_posts): al primo
 * avvio della 1.3.0 i ruoli che avevano quel permesso ricevono il nuovo, così nessuno perde l'accesso.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LU3G_PN_Roles {

	const CAP          = 'lu3g_page_notes';
	const ROLE         = 'lu3g_note_reviewer';
	const OPT_ROLES    = 'lu3g_pn_roles';
	const OPT_LOCK     = 'lu3g_pn_lock_admin';
	const OPT_SCHEMA   = 'lu3g_pn_roles_schema';
	const SCHEMA       = 1;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_upgrade' ), 5 );
		add_action( 'update_option_' . self::OPT_ROLES, array( __CLASS__, 'sync' ) );
		add_action( 'add_option_' . self::OPT_ROLES, array( __CLASS__, 'sync' ) );
		add_action( 'admin_init', array( __CLASS__, 'keep_out_of_admin' ), 1 );
		add_action( 'admin_page_access_denied', array( __CLASS__, 'keep_out_of_admin' ), 1 ); // pagine vietate: WordPress si ferma prima di admin_init
		add_filter( 'login_redirect', array( __CLASS__, 'login_redirect' ), 20, 3 );
		add_filter( 'show_admin_bar', array( __CLASS__, 'show_admin_bar' ), 20 );
		add_action( 'admin_bar_menu', array( __CLASS__, 'trim_admin_bar' ), 999 );
	}

	/** Attivazione del plugin: ruolo e permessi pronti subito. */
	public static function activate() {
		self::maybe_upgrade( true );
	}

	/* ------------------------------------------------------------------ ruoli e permesso */

	/** Crea il ruolo "Revisore note" e, al primo avvio, sceglie i ruoli dal vecchio livello. */
	public static function maybe_upgrade( $force = false ) {
		if ( ! $force && (int) get_option( self::OPT_SCHEMA ) >= self::SCHEMA ) {
			return;
		}
		if ( ! get_role( self::ROLE ) ) {
			add_role( self::ROLE, 'Revisore note', array( 'read' => true, self::CAP => true ) );
		}
		if ( false === get_option( self::OPT_ROLES, false ) ) {
			$old   = (string) get_option( 'lu3g_pn_capability', 'edit_pages' );
			$old   = in_array( $old, array( 'manage_options', 'edit_pages', 'edit_posts' ), true ) ? $old : 'edit_pages';
			$roles = array();
			foreach ( wp_roles()->role_objects as $slug => $role ) {
				if ( $role->has_cap( $old ) ) {
					$roles[] = $slug;
				}
			}
			update_option( self::OPT_ROLES, $roles ); // fa partire sync()
		} else {
			self::sync();
		}
		update_option( self::OPT_SCHEMA, self::SCHEMA );
	}

	/** Ruoli spuntati, con amministratore e Revisore note sempre dentro. */
	public static function selected() {
		$roles = get_option( self::OPT_ROLES, array() );
		$roles = is_array( $roles ) ? $roles : array();
		return array_values( array_unique( array_merge( array( 'administrator', self::ROLE ), $roles ) ) );
	}

	/** Ruoli sempre abilitati (la casella nelle impostazioni è spuntata e bloccata). */
	public static function fixed() {
		return array( 'administrator', self::ROLE );
	}

	/** Dà il permesso ai ruoli scelti e lo toglie agli altri. */
	public static function sync() {
		$selected = self::selected();
		foreach ( wp_roles()->role_objects as $slug => $role ) {
			$want = in_array( $slug, $selected, true );
			if ( $want && ! $role->has_cap( self::CAP ) ) {
				$role->add_cap( self::CAP );
			} elseif ( ! $want && $role->has_cap( self::CAP ) ) {
				$role->remove_cap( self::CAP );
			}
		}
	}

	public static function sanitize_roles( $value ) {
		$known = array_keys( wp_roles()->get_names() );
		$value = is_array( $value ) ? array_map( 'sanitize_key', $value ) : array();
		return array_values( array_intersect( array_unique( array_merge( self::fixed(), $value ) ), $known ) );
	}

	/* ------------------------------------------------------------------ solo note, niente bacheca */

	/** Utente collegato che può usare le note ma non scrivere contenuti né gestire il sito. */
	public static function notes_only( $user = null ) {
		$user = $user ? $user : wp_get_current_user();
		if ( ! $user || ! $user->exists() ) {
			return false;
		}
		return $user->has_cap( self::CAP ) && ! $user->has_cap( 'edit_posts' ) && ! $user->has_cap( 'manage_options' );
	}

	public static function lock_enabled() {
		return '0' !== (string) get_option( self::OPT_LOCK, '1' );
	}

	/** In bacheca resta solo il profilo: il resto riporta al sito, dove ci sono le note. */
	public static function keep_out_of_admin() {
		if ( ! self::lock_enabled() || ! self::notes_only() || wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			return;
		}
		global $pagenow;
		if ( in_array( $pagenow, array( 'profile.php', 'admin-post.php', 'async-upload.php' ), true ) ) {
			return;
		}
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}

	public static function login_redirect( $redirect_to, $requested, $user ) {
		if ( self::lock_enabled() && $user instanceof WP_User && self::notes_only( $user ) ) {
			$home = home_url( '/' );
			// se arrivava da una pagina del sito, ci torna; se puntava alla bacheca, va in home
			return ( $requested && 0 === strpos( $requested, $home ) && false === strpos( $requested, '/wp-admin' ) ) ? $requested : $home;
		}
		return $redirect_to;
	}

	/** La barra in alto serve a loro per accendere le note: sempre visibile. */
	public static function show_admin_bar( $show ) {
		return self::notes_only() ? true : $show;
	}

	/** Barra essenziale: via logo WordPress e collegamenti alla bacheca. */
	public static function trim_admin_bar( $bar ) {
		if ( ! self::lock_enabled() || ! self::notes_only() ) {
			return;
		}
		foreach ( array( 'wp-logo', 'dashboard', 'appearance', 'site-name' ) as $node ) {
			$bar->remove_node( $node );
		}
	}
}
