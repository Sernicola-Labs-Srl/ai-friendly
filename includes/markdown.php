<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
//  3 â€” *.md
// â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•

function saifr_serve_markdown( string $rel_path ): void {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public debug flag, restricted to admins before enabling debug mode.
    $debug_requested = isset( $_GET['debug'] ) && sanitize_text_field( wp_unslash( $_GET['debug'] ) ) !== '';
    $debug_mode = $debug_requested && current_user_can( 'manage_options' );
    $options = wp_parse_args( get_option( 'saifr_options', [] ), saifr_get_default_options() );
    $normalized_rel_path = saifr_normalize_relative_path( $rel_path );
    $archive_post_type = saifr_resolve_archive_post_type( $normalized_rel_path );

    try {
        $post_id = saifr_resolve_post( $rel_path );
        if ( ! $post_id ) {
            if ( $archive_post_type !== '' ) {
                saifr_serve_archive_markdown( $archive_post_type, $debug_mode, $debug_requested );
            }
            saifr_404();
        }

        $post = get_post( $post_id );
        if ( ! $post || $post->post_status !== 'publish' ) {
            if ( $archive_post_type !== '' ) {
                saifr_serve_archive_markdown( $archive_post_type, $debug_mode, $debug_requested );
            }
            saifr_404();
        }
        
        // Verifica filtri inclusione/esclusione
        $filter = new SaifrContentFilter();
        if ( ! $filter->shouldInclude( $post ) ) {
            if ( $archive_post_type !== '' ) {
                saifr_serve_archive_markdown( $archive_post_type, $debug_mode, $debug_requested );
            }
            saifr_404();
        }
        
        if ( ! saifr_can_serve_post( $post, 'serve' ) ) {
            if ( $archive_post_type !== '' ) {
                saifr_serve_archive_markdown( $archive_post_type, $debug_mode, $debug_requested );
            }
            saifr_404();
        }

        $canonical = saifr_post_public_url( $post );
        $canonical = apply_filters( 'saifr_md_canonical_url', $canonical, $post_id, $post );

        // Prova a servire versione statica se abilitato
        // Con TranslatePress la versione statica è nella sola lingua predefinita: le altre si generano al volo.
        $lang_suffix = saifr_markdown_cache_language_suffix();
        if ( ! empty( $options['static_md_files'] ) && ! $debug_mode && $lang_suffix === '' ) {
            $static_content = SaifrVersioning::getVersion( $post_id );
            if ( is_string( $static_content ) && saifr_markdown_has_visible_content( $static_content ) ) {
                saifr_reset_output_buffers();
                
                status_header( 200 );
                header( 'Content-Type: text/markdown; charset=UTF-8' );
                header( 'X-Content-Type-Options: nosniff' );
                header( 'X-Robots-Tag: noindex, follow' );
                header( 'Link: <' . $canonical . '>; rel="canonical"', false );
                header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
                header( 'Pragma: no-cache' );
                header( 'Expires: 0' );
                header( 'X-AI-Friendly-Source: static' );
                header( 'X-AI-Friendly-MD-Length: ' . strlen( $static_content ) );
                header( 'X-AI-Friendly-Version: ' . SAIFR_VERSION );
                
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markdown response, not HTML; nosniff prevents MIME reinterpretation.
                echo $static_content;
                exit;
            }
        }

        // Genera dinamicamente (con cache)
        $md = '';
        $cache_key = '';
        if ( ! $debug_mode ) {
            $modified = get_post_modified_time( 'U', true, $post );
            $cache_key = 'saifr_md_' . $post_id . $lang_suffix . '_' . ( $modified ?: time() );
            $cached = get_transient( $cache_key );
            if ( is_string( $cached ) && saifr_markdown_has_visible_content( $cached ) ) {
                $md = $cached;
            }
        }
        
        if ( $md === '' ) {
            $md = saifr_generate_markdown( $post );
            
            if ( ! saifr_markdown_has_visible_content( $md ) ) {
                $md = saifr_fallback_markdown( $post );
            }

            if ( ! $debug_mode && saifr_markdown_has_visible_content( $md ) && $cache_key !== '' ) {
                $ttl = (int) apply_filters( 'saifr_md_cache_ttl', HOUR_IN_SECONDS, $post_id, $post );
                if ( $ttl < 0 ) {
                    $ttl = 0;
                }
                set_transient( $cache_key, $md, $ttl );
                update_post_meta( $post_id, '_saifr_md_cache_key', $cache_key );
            }
        }
        
        if ( $debug_mode ) {
            $debug_output = "---\n## DEBUG INFO\n\n";
            $debug_output .= "**Post ID:** {$post_id}\n\n";
            $debug_output .= "**Post Type:** {$post->post_type}\n\n";
            $debug_output .= "**Static version:** " . ( SaifrVersioning::hasValidVersion( $post_id ) ? 'Yes' : 'No' ) . "\n\n";
            $debug_output .= "**Checksum:** " . md5( $md ) . "\n\n";
            $debug_output .= '**Path:** ' . saifr_normalize_relative_path( $rel_path ) . "\n\n";
            $debug_output .= "---\n\n";
            
            // Inserisci dopo frontmatter
            $md = preg_replace( '/^(---\n.*?\n---\n\n)/s', "$1" . $debug_output, $md ) ?? $debug_output . $md;
        }

        if ( ! saifr_markdown_has_visible_content( $md ) ) {
            $md = saifr_fallback_markdown( $post );
        }

        saifr_reset_output_buffers();

        status_header( 200 );
        header( 'Content-Type: text/markdown; charset=UTF-8' );
        header( 'X-Content-Type-Options: nosniff' );
        header( 'X-Robots-Tag: noindex, follow' );
        header( 'Link: <' . $canonical . '>; rel="canonical"', false );
        header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
        header( 'Pragma: no-cache' );
        header( 'Expires: 0' );
        header( 'X-AI-Friendly-Source: dynamic' );
        header( 'X-AI-Friendly-MD-Length: ' . strlen( $md ) );
        header( 'X-AI-Friendly-Version: ' . SAIFR_VERSION );
        header( 'X-AI-Friendly-Debug-Requested: ' . ( $debug_requested ? '1' : '0' ) );
        header( 'X-AI-Friendly-Debug-Admin: ' . ( $debug_mode ? '1' : '0' ) );

        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markdown response, not HTML; nosniff prevents MIME reinterpretation.
        echo $md;
        exit;

    } catch ( Throwable $e ) {
        status_header( 500 );
        header( 'Content-Type: text/plain; charset=UTF-8' );
        echo $debug_mode
            ? esc_html__( 'Error:', 'sernicola-labs-ai-friendly' ) . ' ' . esc_html( $e->getMessage() )
            : esc_html__( 'Error generating the Markdown content.', 'sernicola-labs-ai-friendly' );
        exit;
    }
}

/**
 * Verifica se un post puÃ² essere servito pubblicamente (llms.txt o .md).
 * Consente override tramite filtro.
 */
function saifr_can_serve_post( WP_Post $post, string $context = 'public' ): bool {
    $can = true;
    
    // Contenuto protetto da password
    if ( post_password_required( $post ) ) {
        $can = false;
    }
    
    // Verifica capability solo per il contesto di serving diretto
    if ( $can && $context === 'serve' ) {
        // I contenuti pubblicati devono essere accessibili anche agli utenti non loggati.
        // La capability serve solo per contenuti non pubblici.
        if ( $post->post_status !== 'publish' && ! current_user_can( 'read_post', $post->ID ) ) {
            $can = false;
        }
    }
    
    /**
     * Filtra la possibilitÃ  di servire un contenuto.
     *
     * @param bool    $can     True se il contenuto puÃ² essere servito.
     * @param WP_Post $post    Il post in esame.
     * @param string  $context Contesto: 'llms', 'serve', o altro.
     */
    return (bool) apply_filters( 'saifr_can_serve_post', $can, $post, $context );
}

function saifr_get_rendered_content_safe( WP_Post $source_post, bool $debug = false ): string {
    $content = $source_post->post_content;
    $post_id = $source_post->ID;

    $builder_content = saifr_try_page_builders( $post_id, $content, $debug );
    if ( ! empty( trim( wp_strip_all_tags( $builder_content ) ) ) ) {
        return $builder_content;
    }

    $html = $content;

    if ( function_exists( 'has_blocks' ) && has_blocks( $html ) ) {
        if ( function_exists( 'do_blocks' ) ) {
            $html = do_blocks( $html );
        }
    }

    if ( function_exists( 'do_shortcode' ) ) {
        $html = do_shortcode( $html );
    }

    if ( function_exists( 'wpautop' ) ) {
        $html = wpautop( $html );
    }

    $text_check = trim( wp_strip_all_tags( $html ) );
    if ( strlen( $text_check ) > 50 ) {
        return $html;
    }

    $filtered = '';
    $old_global_post = null;
    global $post;
    try {
        $old_global_post = $post;
        $post = get_post( $post_id );
        setup_postdata( $post );

        ob_start();
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core content filter.
        $filtered = apply_filters( 'the_content', $content );
        ob_end_clean();
    } catch ( Throwable $e ) {
        // Ignora
    } finally {
        wp_reset_postdata();
        if ( $old_global_post instanceof WP_Post ) {
            $post = $old_global_post;
        }
    }

    if ( strlen( trim( wp_strip_all_tags( $filtered ) ) ) > 50 ) {
        return $filtered;
    }

    $fallback = saifr_extract_text_from_raw( $content );
    if ( ! empty( $fallback ) ) {
        return wpautop( $fallback );
    }

    return '';
}

function saifr_try_page_builders( int $post_id, string $content, bool $debug = false ): string {

    $breakdance_data = get_post_meta( $post_id, '_breakdance_data', true );
    if ( ! empty( $breakdance_data ) ) {
        $extracted = saifr_extract_breakdance_text( $breakdance_data );
        if ( ! empty( $extracted ) ) {
            return wpautop( $extracted );
        }
    }

    $yootheme_data = get_post_meta( $post_id, '_yootheme', true );
    if ( ! empty( $yootheme_data ) ) {
        if ( is_string( $yootheme_data ) ) {
            $data = json_decode( $yootheme_data, true );
            if ( is_array( $data ) ) {
                $extracted = saifr_extract_yootheme_text( $data );
                if ( ! empty( trim( $extracted ) ) ) {
                    return wpautop( $extracted );
                }
            }
        }
    }

    $elementor_data = get_post_meta( $post_id, '_elementor_data', true );
    if ( ! empty( $elementor_data ) ) {
        // L'HTML renderizzato da Elementor conserva titoli, paragrafi, link e pulsanti
        // (anche per i widget atomici di Elementor 4); il JSON grezzo li appiattirebbe.
        $rendered = saifr_render_elementor_html( $post_id );
        if ( trim( wp_strip_all_tags( $rendered ) ) !== '' ) {
            return $rendered;
        }
        if ( is_string( $elementor_data ) ) {
            $data = json_decode( $elementor_data, true );
            if ( is_array( $data ) ) {
                $extracted = saifr_extract_elementor_text( $data );
                if ( ! empty( trim( $extracted ) ) ) {
                    return wpautop( $extracted );
                }
            }
        }
    }

    $oxygen_data = get_post_meta( $post_id, 'ct_builder_shortcodes', true );
    if ( ! empty( $oxygen_data ) ) {
        $extracted = saifr_extract_text_from_raw( $oxygen_data );
        if ( ! empty( $extracted ) ) {
            return wpautop( $extracted );
        }
    }

    $bricks_data = get_post_meta( $post_id, '_bricks_page_content_2', true );
    if ( empty( $bricks_data ) ) {
        $bricks_data = get_post_meta( $post_id, '_bricks_page_content', true );
    }
    if ( ! empty( $bricks_data ) && is_array( $bricks_data ) ) {
        $extracted = saifr_extract_bricks_text( $bricks_data );
        if ( ! empty( $extracted ) ) {
            return wpautop( $extracted );
        }
    }

    $options = wp_parse_args( get_option( 'saifr_options', [] ), saifr_get_default_options() );
    if ( ! empty( $options['include_acf_fields'] ) ) {
        $acf_text = saifr_extract_acf_text( $post_id );
        if ( $acf_text !== '' ) {
            return wpautop( $acf_text );
        }
    }

    return '';
}

function saifr_extract_breakdance_text( $data ): string {
    if ( is_string( $data ) ) {
        $data = json_decode( $data, true );
        if ( ! is_array( $data ) ) {
            $data = maybe_unserialize( $data );
        }
    }
    if ( ! is_array( $data ) ) {
        return '';
    }
    return saifr_recursive_text_extract( $data, [ 'text', 'content', 'title', 'heading', 'paragraph', 'html', 'value' ] );
}

function saifr_extract_elementor_text( array $data ): string {
    return saifr_recursive_text_extract( $data, [ 'title', 'description', 'content', 'text', 'editor', 'html', 'heading_title', 'paragraph' ] );
}

/** HTML del contenuto costruito con Elementor, come lo vedrebbe il visitatore. */
function saifr_render_elementor_html( int $post_id ): string {
    if ( ! class_exists( '\Elementor\Plugin' ) ) {
        return '';
    }

    try {
        $plugin = \Elementor\Plugin::$instance;
        if ( ! is_object( $plugin ) || ! isset( $plugin->frontend ) || ! method_exists( $plugin->frontend, 'get_builder_content_for_display' ) ) {
            return '';
        }
        $html = $plugin->frontend->get_builder_content_for_display( $post_id, false );
    } catch ( Throwable $e ) {
        return '';
    }

    return is_string( $html ) ? $html : '';
}

/**
 * Valore testuale di una proprietà atomica di Elementor 4, del tipo
 * {"$$type":"html","value":"..."} o {"$$type":"html-v3","value":{"content":{"value":"..."}}}.
 */
function saifr_atomic_prop_string( $prop, int $depth = 0 ): string {
    if ( $depth > 6 ) {
        return '';
    }
    if ( is_string( $prop ) ) {
        return $prop;
    }
    if ( ! is_array( $prop ) || ! array_key_exists( '$$type', $prop ) ) {
        return '';
    }
    $value = $prop['value'] ?? '';
    if ( is_string( $value ) ) {
        return $value;
    }
    if ( is_array( $value ) ) {
        $inner = $value['content'] ?? ( $value['value'] ?? '' );
        return saifr_atomic_prop_string( $inner, $depth + 1 );
    }
    return '';
}

function saifr_extract_bricks_text( array $data ): string {
    return saifr_recursive_text_extract( $data, [ 'text', 'content', 'title', 'heading', 'paragraph', 'html' ] );
}

function saifr_extract_yootheme_text( array $data, string $result = '' ): string {
    return saifr_recursive_text_extract( $data, [ 'content', 'text', 'title', 'lead', 'meta', 'heading', 'paragraph' ], $result );
}

function saifr_extract_acf_text( int $post_id ): string {
    if ( ! function_exists( 'get_fields' ) ) {
        return '';
    }

    $fields = get_fields( $post_id );
    if ( ! is_array( $fields ) || empty( $fields ) ) {
        return '';
    }

    $text = saifr_recursive_mixed_text_extract( $fields );
    $text = preg_replace( "/\n{3,}/", "\n\n", $text ) ?? $text;
    return trim( $text );
}

function saifr_recursive_mixed_text_extract( $value, int $depth = 0, string $result = '', string $current_key = '', bool $media_context = false ): string {
    if ( $depth > 8 ) {
        return $result;
    }

    if ( is_string( $value ) ) {
        $clean = trim( wp_strip_all_tags( html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
        if (
            $clean !== ''
            && strlen( $clean ) > 2
            && ! saifr_should_skip_acf_string_value( $clean, $current_key, $media_context )
        ) {
            $result .= $clean . "\n\n";
        }
        return $result;
    }

    if ( is_array( $value ) ) {
        $media_context = $media_context || saifr_is_media_like_array( $value );

        foreach ( $value as $key => $item ) {
            if ( is_string( $key ) ) {
                if ( saifr_should_skip_acf_key( $key, $media_context ) ) {
                    continue;
                }
                $result = saifr_recursive_mixed_text_extract( $item, $depth + 1, $result, $key, $media_context );
                continue;
            }
            $result = saifr_recursive_mixed_text_extract( $item, $depth + 1, $result, '', $media_context );
        }
        return $result;
    }

    if ( is_object( $value ) ) {
        return saifr_recursive_mixed_text_extract( get_object_vars( $value ), $depth + 1, $result, $current_key, $media_context );
    }

    return $result;
}

function saifr_should_skip_acf_key( string $key, bool $media_context = false ): bool {
    if ( $key === '' || str_starts_with( $key, '_' ) ) {
        return true;
    }

    $normalized = strtolower( $key );
    $ignored_generic = [
        'acf_fc_layout',
        'id',
        'key',
        'menu_order',
        'guid',
    ];
    if ( in_array( $normalized, $ignored_generic, true ) ) {
        return true;
    }

    if ( ! $media_context ) {
        return false;
    }

    $ignored_media = [
        'name',
        'filename',
        'filesize',
        'status',
        'post_status',
        'post_type',
        'type',
        'subtype',
        'mime_type',
        'filemime',
        'extension',
        'date',
        'date_gmt',
        'modified',
        'modified_gmt',
        'uploaded_to',
        'width',
        'height',
        'sizes',
        'icon',
    ];

    return in_array( $normalized, $ignored_media, true );
}

function saifr_should_skip_acf_string_value( string $value, string $current_key = '', bool $media_context = false ): bool {
    if ( preg_match( '#^https?://\S+$#i', $value ) ) {
        return true;
    }

    if ( $media_context ) {
        if ( preg_match( '/^\d{4}-\d{2}-\d{2}(?:[ T]\d{2}:\d{2}:\d{2})?$/', $value ) ) {
            return true;
        }
        if ( preg_match( '/^[a-z]+\/[a-z0-9.+-]+$/i', $value ) ) {
            return true;
        }
        if ( preg_match( '/^[a-z0-9._-]+\.(?:jpg|jpeg|png|webp|gif|svg|pdf|docx?|xlsx?)$/i', $value ) ) {
            return true;
        }
        if ( preg_match( '/^[a-z0-9._-]{3,}$/i', $value ) && ! preg_match( '/\s/u', $value ) ) {
            $key = strtolower( $current_key );
            if ( in_array( $key, [ 'name', 'filename', 'slug', 'post_name' ], true ) ) {
                return true;
            }
        }
    }

    return false;
}

function saifr_is_media_like_array( array $value ): bool {
    $keys = array_map(
        static fn( $k ) => is_string( $k ) ? strtolower( $k ) : '',
        array_keys( $value )
    );
    $signals = [
        'mime_type',
        'subtype',
        'filename',
        'filesize',
        'sizes',
        'width',
        'height',
        'icon',
        'uploaded_to',
    ];

    $count = 0;
    foreach ( $signals as $signal ) {
        if ( in_array( $signal, $keys, true ) ) {
            $count++;
        }
    }

    return $count >= 2;
}

function saifr_recursive_text_extract( array $data, array $keys, string $result = '' ): string {
    foreach ( $data as $key => $value ) {
        if ( is_array( $value ) && in_array( $key, $keys, true ) && array_key_exists( '$$type', $value ) ) {
            // Proprietà atomica (Elementor 4): il testo sta dentro "value".
            $atomic = saifr_atomic_prop_string( $value );
            if ( $atomic !== '' ) {
                $value = $atomic;
            }
        }
        if ( is_string( $value ) && in_array( $key, $keys, true ) ) {
            $clean = saifr_strip_tags_spaced( html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
            if ( ! empty( $clean ) && strlen( $clean ) > 2 ) {
                $result .= $clean . "\n\n";
            }
        } elseif ( is_array( $value ) ) {
            $result = saifr_recursive_text_extract( $value, $keys, $result );
        }
    }
    return $result;
}

function saifr_extract_text_from_raw( string $content ): string {
    $text = preg_replace( '/\[[^\]]+\]/', '', $content ) ?? $content;
    $text = preg_replace( '/\{[^}]+\}/', '', $text ) ?? $text;
    $text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    return saifr_strip_tags_spaced( $text );
}

/**
 * Suffisso della cache Markdown per la lingua attiva con TranslatePress (stesso contenuto, più lingue);
 * stringa vuota per la lingua predefinita e per gli altri plugin multilingua (un contenuto per lingua).
 */
function saifr_markdown_cache_language_suffix(): string {
    if ( ! saifr_translatepress_is_available() ) {
        return '';
    }
    $lang = saifr_current_language_code();
    return ( $lang === '' || $lang === saifr_default_language_code() ) ? '' : '_' . sanitize_key( $lang );
}

function saifr_resolve_post( string $path ): int {
    $path = saifr_normalize_relative_path( $path );
    if ( empty( $path ) ) {
        return saifr_resolve_front_page_post();
    }

    // Home di una lingua secondaria (es. /en/index.html.md): serve la home tradotta.
    $language_home_id = saifr_resolve_language_home_post( $path );
    if ( $language_home_id > 0 ) {
        return $language_home_id;
    }

    // TranslatePress: con gli slug tradotti il percorso richiesto va riportato a quello originale.
    $path = saifr_trp_original_path( $path );

    $public_types = get_post_types( [ 'public' => true ], 'names' );
    if ( empty( $public_types ) ) {
        $public_types = [ 'page', 'post', 'product' ];
    }

    // First pass: let WordPress resolve the URL exactly as routed.
    $url_candidates = [
        home_url( '/' . $path ),
        home_url( '/' . $path . '/' ),
    ];
    foreach ( $url_candidates as $candidate ) {
        $candidate_id = url_to_postid( $candidate );
        if ( $candidate_id > 0 ) {
            $candidate_post = get_post( $candidate_id );
            if ( $candidate_post && $candidate_post->post_status === 'publish' ) {
                return (int) $candidate_id;
            }
        }
    }

    $page = get_page_by_path( $path, OBJECT, $public_types );
    if ( $page && $page->post_status === 'publish' ) {
        return $page->ID;
    }

    $slug = basename( $path );
    if ( ! empty( $slug ) ) {
        $slug_candidates = array_values(
            array_unique(
                array_filter(
                    [
                        $slug,
                        sanitize_title( $slug ),
                    ]
                )
            )
        );

        foreach ( $slug_candidates as $slug_candidate ) {
            $posts = get_posts( [
                'name'           => $slug_candidate,
                'post_type'      => $public_types,
                'post_status'    => 'publish',
                'posts_per_page' => 20,
                'no_found_rows'  => true,
            ] );

            if ( empty( $posts ) ) {
                continue;
            }

            foreach ( $posts as $post ) {
                $permalink = get_permalink( $post->ID );
                if ( ! is_string( $permalink ) || $permalink === '' ) {
                    continue;
                }
                if ( saifr_relative_path_from_url( $permalink ) === $path ) {
                    return (int) $post->ID;
                }
            }

            // Evita match ambigui: fallback solo se c'e un candidato unico.
            if ( count( $posts ) === 1 ) {
                return (int) $posts[0]->ID;
            }
        }
    }

    return 0;
}

/** Risolve il percorso della home di una lingua (es. "en") nella home statica tradotta. */
function saifr_resolve_language_home_post( string $path ): int {
    foreach ( saifr_active_language_codes() as $lang ) {
        if ( saifr_relative_path_from_url( saifr_home_url_for_language( $lang ) ) !== $path ) {
            continue;
        }
        $front_id = saifr_front_page_id_for_language( $lang );
        $post     = $front_id > 0 ? get_post( $front_id ) : null;
        if ( $post && $post->post_status === 'publish' ) {
            return $front_id;
        }
    }
    return 0;
}

function saifr_resolve_front_page_post(): int {
    if ( get_option( 'show_on_front' ) !== 'page' ) {
        return 0;
    }

    $front_page_id = (int) get_option( 'page_on_front' );
    if ( $front_page_id <= 0 ) {
        return 0;
    }

    // Con WPML/Polylang la home richiesta è quella della lingua attiva (es. /en/index.html.md).
    $current_lang = '';
    if ( saifr_wpml_is_available() ) {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML public API hook.
        $wpml_lang    = apply_filters( 'wpml_current_language', null );
        $current_lang = is_string( $wpml_lang ) && $wpml_lang !== 'all' ? $wpml_lang : '';
    } elseif ( function_exists( 'pll_current_language' ) ) {
        $pll_lang     = pll_current_language();
        $current_lang = is_string( $pll_lang ) ? $pll_lang : '';
    }
    if ( $current_lang !== '' ) {
        $translated_id = saifr_front_page_id_for_language( $current_lang );
        if ( $translated_id > 0 ) {
            $front_page_id = $translated_id;
        }
    }

    $post = get_post( $front_page_id );
    return ( $post && $post->post_status === 'publish' ) ? $front_page_id : 0;
}

/**
 * Estrae testo "canonico" da un prodotto WooCommerce se disponibile.
 *
 * @return array{text:string,attributes_count:int}
 */
function saifr_extract_woocommerce_product_text( int $post_id ): array {
    if ( ! function_exists( 'wc_get_product' ) ) {
        return [ 'text' => '', 'attributes_count' => 0 ];
    }

    $product = wc_get_product( $post_id );
    if ( ! $product instanceof WC_Product ) {
        return [ 'text' => '', 'attributes_count' => 0 ];
    }

    $parts = [];

    $short_description = method_exists( $product, 'get_short_description' ) ? (string) $product->get_short_description() : '';
    $short_description = saifr_strip_tags_spaced( html_entity_decode( $short_description, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
    if ( $short_description !== '' ) {
        $parts[] = $short_description;
    }

    $description = method_exists( $product, 'get_description' ) ? (string) $product->get_description() : '';
    $description = saifr_strip_tags_spaced( html_entity_decode( $description, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
    if ( $description !== '' ) {
        $parts[] = $description;
    }

    $attributes_count = 0;
    if ( method_exists( $product, 'get_attributes' ) ) {
        $attributes = $product->get_attributes();
        if ( is_array( $attributes ) ) {
            foreach ( $attributes as $attribute ) {
                if ( ! $attribute instanceof WC_Product_Attribute ) {
                    continue;
                }

                if ( method_exists( $attribute, 'get_visible' ) && ! $attribute->get_visible() ) {
                    continue;
                }

                $values = [];
                if ( method_exists( $attribute, 'is_taxonomy' ) && $attribute->is_taxonomy() ) {
                    $taxonomy = method_exists( $attribute, 'get_name' ) ? (string) $attribute->get_name() : '';
                    if ( $taxonomy !== '' && function_exists( 'wc_get_product_terms' ) ) {
                        $values = wc_get_product_terms( $post_id, $taxonomy, [ 'fields' => 'names' ] );
                    }
                } else {
                    $options = method_exists( $attribute, 'get_options' ) ? $attribute->get_options() : [];
                    if ( is_array( $options ) ) {
                        $values = array_map( 'strval', $options );
                    }
                }

                $values = array_values(
                    array_filter(
                        array_map(
                            static fn( $v ) => trim( wp_strip_all_tags( html_entity_decode( (string) $v, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ),
                            is_array( $values ) ? $values : []
                        ),
                        static fn( string $v ): bool => $v !== ''
                    )
                );

                if ( empty( $values ) ) {
                    continue;
                }

                $label = '';
                if ( function_exists( 'wc_attribute_label' ) && method_exists( $attribute, 'get_name' ) ) {
                    $label = trim( (string) wc_attribute_label( (string) $attribute->get_name(), $product ) );
                }

                $line = implode( ', ', array_unique( $values ) );
                if ( $label !== '' ) {
                    $line = $label . ': ' . $line;
                }

                if ( trim( $line ) !== '' ) {
                    $parts[] = $line;
                    $attributes_count++;
                }
            }
        }
    }

    return [
        'text' => saifr_merge_builder_text_parts( $parts ),
        'attributes_count' => $attributes_count,
    ];
}

function saifr_match_translated_post_to_path( int $post_id, string $requested_path ): int {
    if ( $post_id <= 0 || $requested_path === '' ) {
        return $post_id;
    }

    $requested_path = saifr_normalize_relative_path( $requested_path );
    $trace = saifr_debug_get_resolve_trace();
    $trace['before_id'] = $post_id;
    $trace['after_id'] = $post_id;
    $trace['engine'] = 'none';
    $trace['matched'] = false;

    $direct_permalink = get_permalink( $post_id );
    if ( is_string( $direct_permalink ) && $direct_permalink !== '' ) {
        $direct_path = saifr_relative_path_from_url( $direct_permalink );
        $trace['selected_permalink_path'] = $direct_path;
        if ( $direct_path === $requested_path ) {
            saifr_debug_set_resolve_trace( $trace );
            return $post_id;
        }
    }

    if ( saifr_wpml_is_available() ) {
        $matched_id = saifr_match_wpml_translation_to_path( $post_id, $requested_path, $trace );
        $trace['engine'] = 'wpml';
        if ( $matched_id > 0 ) {
            $trace['matched'] = true;
            $trace['after_id'] = $matched_id;
            saifr_debug_set_resolve_trace( $trace );
            return $matched_id;
        }
        saifr_debug_set_resolve_trace( $trace );
        return $post_id;
    }

    if ( saifr_polylang_is_available() ) {
        $matched_id = saifr_match_polylang_translation_to_path( $post_id, $requested_path, $trace );
        $trace['engine'] = 'polylang';
        if ( $matched_id > 0 ) {
            $trace['matched'] = true;
            $trace['after_id'] = $matched_id;
            saifr_debug_set_resolve_trace( $trace );
            return $matched_id;
        }
        saifr_debug_set_resolve_trace( $trace );
        return $post_id;
    }

    saifr_debug_set_resolve_trace( $trace );
    return $post_id;
}

function saifr_match_wpml_translation_to_path( int $post_id, string $requested_path, array &$trace ): int {
    $post = get_post( $post_id );
    if ( ! $post || ! is_string( $post->post_type ) || $post->post_type === '' ) {
        return 0;
    }

    // phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML public API hooks are defined by WPML.
    $languages = apply_filters( 'wpml_active_languages', null, [ 'skip_missing' => 0 ] );
    if ( ! is_array( $languages ) || empty( $languages ) ) {
        return 0;
    }

    $original_lang = apply_filters( 'wpml_current_language', null );
    $checked_ids = [];

    foreach ( $languages as $lang => $lang_info ) {
        $translated_id = apply_filters( 'wpml_object_id', $post_id, $post->post_type, false, $lang );
        $translated_id = (int) $translated_id;
        if ( $translated_id <= 0 || isset( $checked_ids[ $translated_id ] ) ) {
            continue;
        }
        $checked_ids[ $translated_id ] = true;

        if ( is_string( $lang ) && $lang !== '' ) {
            do_action( 'wpml_switch_language', $lang );
        }

        $translated_permalink = get_permalink( $translated_id );
        if ( is_string( $translated_permalink ) && $translated_permalink !== '' ) {
            $translated_path = saifr_relative_path_from_url( $translated_permalink );
            $trace['selected_permalink_path'] = $translated_path;
            if ( $translated_path === $requested_path ) {
                if ( is_string( $original_lang ) && $original_lang !== '' ) {
                    do_action( 'wpml_switch_language', $original_lang );
                }
                return $translated_id;
            }
        }
    }

    if ( is_string( $original_lang ) && $original_lang !== '' ) {
        do_action( 'wpml_switch_language', $original_lang );
    }
    // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

    return 0;
}

function saifr_wpml_is_available(): bool {
    return has_filter( 'wpml_object_id' ) || defined( 'ICL_SITEPRESS_VERSION' ) || function_exists( 'icl_object_id' );
}

function saifr_match_polylang_translation_to_path( int $post_id, string $requested_path, array &$trace ): int {
    if ( ! function_exists( 'pll_get_post' ) || ! function_exists( 'pll_languages_list' ) ) {
        return 0;
    }

    $languages = pll_languages_list( [ 'fields' => 'slug' ] );
    if ( ! is_array( $languages ) || empty( $languages ) ) {
        return 0;
    }

    $checked_ids = [];
    foreach ( $languages as $lang ) {
        if ( ! is_string( $lang ) || $lang === '' ) {
            continue;
        }

        $translated_id = (int) pll_get_post( $post_id, $lang );
        if ( $translated_id <= 0 || isset( $checked_ids[ $translated_id ] ) ) {
            continue;
        }
        $checked_ids[ $translated_id ] = true;

        $translated_permalink = get_permalink( $translated_id );
        if ( ! is_string( $translated_permalink ) || $translated_permalink === '' ) {
            continue;
        }

        $translated_path = saifr_relative_path_from_url( $translated_permalink );
        $trace['selected_permalink_path'] = $translated_path;
        if ( $translated_path === $requested_path ) {
            return $translated_id;
        }
    }

    return 0;
}

function saifr_polylang_is_available(): bool {
    return function_exists( 'pll_get_post' ) && function_exists( 'pll_languages_list' );
}

function saifr_resolve_archive_post_type( string $path ): string {
    $path = saifr_normalize_relative_path( $path );
    if ( $path === '' ) {
        return '';
    }

    $filter = new SaifrContentFilter();
    $post_types = get_post_types( [ 'public' => true ], 'objects' );

    foreach ( $post_types as $post_type => $obj ) {
        if ( empty( $obj->has_archive ) ) {
            continue;
        }
        if ( ! $filter->isPostTypeEnabled( $post_type ) ) {
            continue;
        }

        $archive_url = get_post_type_archive_link( $post_type );
        if ( is_string( $archive_url ) && $archive_url !== '' ) {
            if ( saifr_relative_path_from_url( $archive_url ) === $path ) {
                return $post_type;
            }
        }

        $archive_slug = '';
        if ( is_string( $obj->has_archive ) && $obj->has_archive !== '' ) {
            $archive_slug = $obj->has_archive;
        } elseif ( isset( $obj->rewrite['slug'] ) && is_string( $obj->rewrite['slug'] ) ) {
            $archive_slug = $obj->rewrite['slug'];
        } else {
            $archive_slug = $post_type;
        }

        if ( saifr_normalize_relative_path( $archive_slug ) === $path ) {
            return $post_type;
        }
    }

    return '';
}

function saifr_serve_archive_markdown( string $post_type, bool $debug_mode = false, bool $debug_requested = false ): never {
    $obj = get_post_type_object( $post_type );
    if ( ! $obj ) {
        saifr_404();
    }

    $title = $obj->labels->name ?? ucfirst( $post_type );
    $archive_url = get_post_type_archive_link( $post_type );
    if ( ! is_string( $archive_url ) || $archive_url === '' ) {
        saifr_404();
    }

    $posts = get_posts( array_merge( [
        'post_type'      => $post_type,
        'post_status'    => 'publish',
        'posts_per_page' => 50,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    ], saifr_language_query_args() ) );

    $filter = new SaifrContentFilter();
    $items = array_filter(
        $posts,
        static fn( WP_Post $p ): bool => $filter->shouldInclude( $p ) && saifr_can_serve_post( $p, 'llms' )
    );

    $md = "# {$title}\n\n";
    foreach ( $items as $item ) {
        $item_title = get_the_title( $item->ID );
        $item_url = get_permalink( $item->ID );
        if ( ! is_string( $item_url ) || $item_url === '' ) {
            continue;
        }
        $md_url = saifr_post_md_url( $item );
        $excerpt = saifr_excerpt( $item );
        $md .= "- [{$item_title}]({$md_url})";
        $md .= $excerpt !== '' ? ": {$excerpt}" : '';
        $md .= "\n";
    }

    if ( $debug_mode ) {
        $md .= "\n\n---\n\n";
        $md .= "Post type: `{$post_type}`\n";
        $md .= 'Items: ' . count( $items ) . "\n";
    }
    if ( ! saifr_markdown_has_visible_content( $md ) ) {
        $md = "# {$title}\n\n_Contenuto non disponibile._\n";
    }

    saifr_reset_output_buffers();
    status_header( 200 );
    header( 'Content-Type: text/markdown; charset=UTF-8' );
    header( 'X-Content-Type-Options: nosniff' );
    header( 'X-Robots-Tag: noindex, follow' );
    header( 'Link: <' . $archive_url . '>; rel="canonical"', false );
    header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
    header( 'Pragma: no-cache' );
    header( 'Expires: 0' );
    header( 'X-AI-Friendly-Source: archive' );
    header( 'X-AI-Friendly-MD-Length: ' . strlen( $md ) );
    header( 'X-AI-Friendly-Version: ' . SAIFR_VERSION );
    header( 'X-AI-Friendly-Debug-Requested: ' . ( $debug_requested ? '1' : '0' ) );
    header( 'X-AI-Friendly-Debug-Admin: ' . ( $debug_mode ? '1' : '0' ) );
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markdown response, not HTML; nosniff prevents MIME reinterpretation.
    echo $md;
    exit;
}

function saifr_relative_path_from_url( string $url ): string {
    $parsed_path = wp_parse_url( $url, PHP_URL_PATH );
    if ( ! is_string( $parsed_path ) || $parsed_path === '' ) {
        return '';
    }

    $parsed_path = rawurldecode( $parsed_path );
    $wp_base = rtrim( wp_parse_url( home_url(), PHP_URL_PATH ) ?? '', '/' );

    if ( $wp_base !== '' && str_starts_with( $parsed_path, $wp_base ) ) {
        $parsed_path = substr( $parsed_path, strlen( $wp_base ) );
    }

    return saifr_normalize_relative_path( $parsed_path );
}

function saifr_normalize_relative_path( string $path ): string {
    $normalized = trim( rawurldecode( $path ), '/' );
    $normalized = preg_replace( '#/+#', '/', $normalized ) ?? $normalized;
    return $normalized;
}

function saifr_markdown_has_visible_content( string $content ): bool {
    $probe = preg_replace( '/^\xEF\xBB\xBF/', '', $content ) ?? $content;
    return trim( $probe ) !== '';
}

function saifr_fallback_markdown( WP_Post $post ): string {
    $md = SaifrMetadata::frontmatter( $post );
    $md .= '# ' . get_the_title( $post->ID ) . "\n\n";
    $excerpt = saifr_excerpt( $post );
    $md .= $excerpt !== '' ? $excerpt . "\n" : "_Contenuto non disponibile._\n";
    if ( ! saifr_markdown_has_visible_content( $md ) ) {
        $md = "# Documento\n\n_Contenuto non disponibile._\n";
    }
    return $md;
}

function saifr_reset_output_buffers(): void {
    while ( ob_get_level() > 0 ) {
        @ob_end_clean();
    }
}

function saifr_404(): never {
    status_header( 404 );
    header( 'Content-Type: text/plain; charset=UTF-8' );
    echo esc_html__( 'Content not found.', 'sernicola-labs-ai-friendly' );
    exit;
}

