<?php
/**
 * Dove si trova nel database il contenuto della zona di una nota: serve al prompt per Claude ("Copia prompt"),
 * così chi ha già accesso in modifica al sito va dritto al campo da cambiare senza cercare la zona sulla pagina.
 *
 * Per ogni nota si ricava:
 * - il contenuto WordPress della pagina (ID, tipo, titolo, editor usato) a partire dal suo indirizzo;
 * - con Elementor: il documento che contiene la zona (la pagina o un template di header, footer, Theme Builder),
 *   l'elemento dentro il meta _elementor_data (id, tipo di widget, percorso) e i campi di contenuto con il loro
 *   valore attuale;
 * - con l'editor a blocchi: il blocco che contiene il testo della zona e il suo HTML attuale.
 *
 * L'id dell'elemento e del documento arrivano dal contesto salvato con la nota (widget_id, document) o, per le
 * note più vecchie, dal selettore della zona (.elementor-element[data-id="..."]).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LU3G_PN_Source {

	const MAX_VALUE = 800;

	/** _elementor_data già decodificati in questa richiesta, per documento. */
	private static $docs = array();

	/** Posizione nel database per una nota nel formato dell'API (LU3G_PN_Notes::format()). */
	public static function locate( array $note ) {
		$out  = array();
		$ctx  = is_array( $note['context'] ) ? $note['context'] : array();
		$post = self::post_for_url( $note['url'] );
		if ( $post ) {
			$out['post'] = self::post_info( $post );
		}

		{
			$element_id = ! empty( $ctx['widget_id'] ) ? (string) $ctx['widget_id'] : self::id_from_selector( isset( $note['anchor']['selector'] ) ? $note['anchor']['selector'] : '' );
			if ( '' !== $element_id ) {
				$candidates = array();
				if ( ! empty( $ctx['document'] ) ) {
					$candidates[] = (int) $ctx['document'];
				}
				if ( $post ) {
					$candidates[] = $post->ID;
				}
				$found = self::find_in_documents( array_unique( array_filter( $candidates ) ), $element_id );
				if ( ! $found ) {
					$found = self::find_in_documents( self::template_ids(), $element_id );
				}
				if ( $found ) {
					$out['elementor'] = $found;
				}
			}
		}

		if ( empty( $out['elementor'] ) && $post && ! empty( $ctx['text'] ) && has_blocks( $post->post_content ) ) {
			$block = self::find_block( $post, $ctx['text'] );
			if ( $block ) {
				$out['block'] = $block;
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------------ contenuto della pagina */

	private static function post_for_url( $url ) {
		$url = remove_query_arg( 'lu3g-note', (string) $url );
		$id  = url_to_postid( $url );
		if ( ! $id ) {
			$path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
			$home = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
			if ( $path === $home && 'page' === get_option( 'show_on_front' ) ) {
				$id = (int) get_option( 'page_on_front' );
			}
		}
		if ( ! $id && function_exists( 'wc_get_page_id' ) ) {
			$shop = wc_get_page_id( 'shop' );
			if ( $shop > 0 && untrailingslashit( get_permalink( $shop ) ) === untrailingslashit( strtok( $url, '?' ) ) ) {
				$id = $shop;
			}
		}
		$post = $id ? get_post( $id ) : null;
		return $post && 'trash' !== $post->post_status ? $post : null;
	}

	private static function post_info( WP_Post $post ) {
		$elementor = 'builder' === get_post_meta( $post->ID, '_elementor_edit_mode', true );
		$editor    = $elementor ? 'elementor' : ( has_blocks( $post->post_content ) ? 'blocks' : 'classic' );
		return array(
			'id'        => $post->ID,
			'type'      => $post->post_type,
			'title'     => get_the_title( $post ),
			'editor'    => $editor,
			'edit_url'  => $elementor ? admin_url( 'post.php?post=' . $post->ID . '&action=elementor' ) : (string) get_edit_post_link( $post->ID, 'raw' ),
			'is_front'  => (int) get_option( 'page_on_front' ) === $post->ID,
		);
	}

	/* ------------------------------------------------------------------ Elementor */

	private static function id_from_selector( $selector ) {
		if ( preg_match_all( '/data-id="([a-z0-9]+)"/i', (string) $selector, $m ) ) {
			return (string) end( $m[1] );
		}
		return '';
	}

	/** Template di Elementor (header, footer, single, popup, sezioni globali): dove cercare se non è nella pagina. */
	private static function template_ids() {
		return get_posts(
			array(
				'post_type'      => 'elementor_library',
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
	}

	private static function data( $doc_id ) {
		if ( ! array_key_exists( $doc_id, self::$docs ) ) {
			$raw                    = get_post_meta( $doc_id, '_elementor_data', true );
			$data                   = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
			self::$docs[ $doc_id ] = is_array( $data ) ? $data : null;
		}
		return self::$docs[ $doc_id ];
	}

	private static function find_in_documents( $doc_ids, $element_id ) {
		foreach ( $doc_ids as $doc_id ) {
			$data = self::data( (int) $doc_id );
			if ( ! $data ) {
				continue;
			}
			$path  = array();
			$found = self::walk( $data, $element_id, $path );
			if ( $found ) {
				return self::element_info( (int) $doc_id, $found, $path );
			}
		}
		return null;
	}

	/** Cerca l'elemento con questo id; $path riceve gli antenati (dal più esterno). */
	private static function walk( array $elements, $id, array &$path ) {
		foreach ( $elements as $el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}
			if ( isset( $el['id'] ) && (string) $el['id'] === $id ) {
				return $el;
			}
			if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
				$path[] = $el;
				$found  = self::walk( $el['elements'], $id, $path );
				if ( $found ) {
					return $found;
				}
				array_pop( $path );
			}
		}
		return null;
	}

	private static function label( array $el ) {
		$type = ! empty( $el['widgetType'] ) ? $el['widgetType'] : ( isset( $el['elType'] ) ? $el['elType'] : 'elemento' );
		return $type . ' ' . ( isset( $el['id'] ) ? $el['id'] : '?' );
	}

	private static function element_info( $doc_id, array $el, array $ancestors ) {
		$doc      = get_post( $doc_id );
		$template = (string) get_post_meta( $doc_id, '_elementor_template_type', true );
		return array(
			'document' => array(
				'id'       => $doc_id,
				'title'    => $doc ? get_the_title( $doc ) : '',
				'type'     => $doc ? $doc->post_type : '',
				'template' => $template,
				'edit_url' => admin_url( 'post.php?post=' . $doc_id . '&action=elementor' ),
			),
			'id'       => isset( $el['id'] ) ? (string) $el['id'] : '',
			'el_type'  => isset( $el['elType'] ) ? (string) $el['elType'] : '',
			'widget'   => isset( $el['widgetType'] ) ? (string) $el['widgetType'] : '',
			'path'     => array_map( array( __CLASS__, 'label' ), $ancestors ),
			'fields'   => self::content_fields( isset( $el['settings'] ) && is_array( $el['settings'] ) ? $el['settings'] : array() ),
		);
	}

	/**
	 * Campi di contenuto di un widget con il valore attuale: testi, link, immagini, elenchi ripetibili.
	 * Le impostazioni di stile (colori, tipografia, spaziature, ecc.) restano fuori.
	 */
	private static function content_fields( array $settings, $depth = 0 ) {
		$style  = '/^_|typography|color|colour|_size|^size|margin|padding|border|align|width|height|css|animation|background|shadow|hover|motion|position|z_index|gap|spacing|font|weight|transform|transition|radius|opacity|display|hide_|responsive|_tablet$|_mobile$|^view$|_type$|^layout|object_fit|^ratio|overlay|blend|filter|sticky|entrance/i';
		$fields = array();
		foreach ( $settings as $key => $value ) {
			if ( preg_match( $style, (string) $key ) ) {
				continue;
			}
			if ( is_string( $value ) ) {
				if ( '' === trim( $value ) || ( ! preg_match( '/[a-zà-ú]{2}/iu', $value ) && ! preg_match( '#^(https?:)?/#', $value ) ) ) {
					continue; // valori come "yes", "1", "px"
				}
				if ( in_array( strtolower( $value ), array( 'yes', 'no', 'none', 'default', 'inherit', 'auto', 'custom', 'left', 'right', 'center' ), true ) ) {
					continue;
				}
				$fields[ $key ] = self::clip( $value );
			} elseif ( is_array( $value ) ) {
				if ( isset( $value['url'] ) ) {
					$item = array( 'url' => (string) $value['url'] );
					if ( ! empty( $value['id'] ) ) {
						$item['id'] = (int) $value['id'];
					}
					if ( ! empty( $value['alt'] ) ) {
						$item['alt'] = self::clip( $value['alt'] );
					}
					if ( ! empty( $value['is_external'] ) ) {
						$item['is_external'] = true;
					}
					if ( '' !== $item['url'] || ! empty( $item['id'] ) ) {
						$fields[ $key ] = $item;
					}
				} elseif ( isset( $value['value'] ) && isset( $value['library'] ) ) {
					$fields[ $key ] = array( 'icon' => (string) $value['value'] );
				} elseif ( $depth < 1 && array_values( $value ) === $value && $value && is_array( $value[0] ) ) {
					$items = array();
					foreach ( array_slice( $value, 0, 20 ) as $row ) {
						if ( is_array( $row ) ) {
							$row_fields = self::content_fields( $row, $depth + 1 );
							unset( $row_fields['_id'] );
							if ( $row_fields ) {
								$items[] = array( '_id' => isset( $row['_id'] ) ? (string) $row['_id'] : '' ) + $row_fields;
							}
						}
					}
					if ( $items ) {
						$fields[ $key ] = $items;
					}
				}
			}
		}
		return $fields;
	}

	private static function clip( $value ) {
		$value = (string) $value;
		$len   = function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value );
		if ( $len <= self::MAX_VALUE ) {
			return $value;
		}
		return ( function_exists( 'mb_substr' ) ? mb_substr( $value, 0, self::MAX_VALUE ) : substr( $value, 0, self::MAX_VALUE ) ) . '…';
	}

	/* ------------------------------------------------------------------ editor a blocchi */

	private static function normalize( $text ) {
		$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
		return strtolower( trim( preg_replace( '/\s+/u', ' ', $text ) ) );
	}

	/** Blocco più interno che contiene l'inizio del testo della zona. */
	private static function find_block( WP_Post $post, $text ) {
		$needle = self::normalize( $text );
		$needle = function_exists( 'mb_substr' ) ? mb_substr( $needle, 0, 60 ) : substr( $needle, 0, 60 );
		if ( strlen( $needle ) < 3 ) {
			return null;
		}
		$found = null;
		$walk  = function ( $blocks, $prefix ) use ( &$walk, &$found, $needle ) {
			$n = 0; // solo i blocchi veri: gli spazi tra un blocco e l'altro non contano
			foreach ( $blocks as $block ) {
				if ( empty( $block['blockName'] ) ) {
					continue;
				}
				$where = $prefix . ( ++$n );
				if ( ! empty( $block['innerBlocks'] ) ) {
					$walk( $block['innerBlocks'], $where . '.' );
					if ( $found ) {
						return;
					}
				}
				if ( false !== strpos( self::normalize( $block['innerHTML'] ), $needle ) ) {
					$found = array(
						'name'  => $block['blockName'],
						'index' => $where,
						'html'  => self::clip( trim( $block['innerHTML'] ) ),
					);
					return;
				}
			}
		};
		$walk( parse_blocks( $post->post_content ), '' );
		return $found;
	}
}
