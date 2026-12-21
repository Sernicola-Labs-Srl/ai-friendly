<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
//  2 â€” llms.txt
// â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•

function saifr_serve_llms_txt(): void {

    $body = saifr_build_llms_txt();
    $body = (string) apply_filters( 'saifr_llms_txt_response_body', $body );

    saifr_reset_output_buffers();

    status_header( 200 );
    header( 'Content-Type: text/plain; charset=UTF-8' );
    header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
    header( 'Pragma: no-cache' );
    header( 'Expires: 0' );
    header( 'X-Content-Type-Options: nosniff' );
    header( 'X-AI-Friendly-Version: ' . SAIFR_VERSION );
    header( 'X-AI-Friendly-LLMS-Length: ' . strlen( $body ) );
    header( 'Content-Length: ' . strlen( $body ) );
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markdown is served as text/plain and must remain unescaped.
    echo $body;
    exit;
}

/**
 * Rimuove i file statici llms.txt e llms-full.txt pubblicati dalle versioni
 * precedenti nel document root.
 *
 * I file fisici vengono serviti direttamente dal web server senza charset, con
 * gli accenti rovinati: i contenuti ora escono sempre dalle risposte dinamiche.
 * Un file viene cancellato solo se il suo hash coincide con quello salvato dal
 * plugin; un file di altri o modificato a mano resta intatto.
 */
function saifr_cleanup_legacy_static_files(): void {
    $remaining = false;

    foreach ( [
        'llms.txt'      => 'saifr_static_llms_hash',
        'llms-full.txt' => 'saifr_static_llms_full_hash',
    ] as $file_name => $option ) {
        $target = trailingslashit( ABSPATH ) . $file_name;
        $known  = (string) get_option( $option, '' );

        if ( is_file( $target ) ) {
            $current_hash = hash_file( 'sha256', $target );
            if ( $known !== '' && is_string( $current_hash ) && hash_equals( $known, $current_hash ) ) {
                // Il corpus completo viene spostato nella nuova posizione protetta,
                // così resta disponibile senza attendere una nuova rigenerazione.
                if ( $file_name === 'llms-full.txt' && saifr_llms_full_prepare_dir() && ! is_file( saifr_llms_full_target() ) ) {
                    if ( ! @rename( $target, saifr_llms_full_target() ) && @copy( $target, saifr_llms_full_target() ) ) {
                        wp_delete_file( $target );
                    }
                }
                if ( is_file( $target ) ) {
                    wp_delete_file( $target );
                }
            }
            if ( is_file( $target ) ) {
                $remaining = true;
            }
        }

        delete_option( $option );
    }

    delete_transient( 'saifr_static_llms_notice' );
    update_option( 'saifr_static_files_cleaned', '1' );

    if ( $remaining ) {
        saifr_notify_static_llms_external_file();
    }
}

function saifr_notify_static_llms_external_file(): void {
    if ( function_exists( 'saifr_push_admin_notice' ) && ! get_transient( 'saifr_static_llms_notice' ) ) {
        saifr_push_admin_notice( __( 'AI Friendly: a llms.txt or llms-full.txt file not managed by the plugin exists in the site root. The web server serves it instead of the dynamic response, often without a UTF-8 charset: remove or move it to restore correct accents.', 'sernicola-labs-ai-friendly' ), 'warning' );
        set_transient( 'saifr_static_llms_notice', 1, DAY_IN_SECONDS );
    }
}

// Esegue la pulizia una sola volta dopo l'aggiornamento (opzione con autoload).
add_action( 'init', static function (): void {
    if ( get_option( 'saifr_static_files_cleaned', '' ) === '' ) {
        saifr_cleanup_legacy_static_files();
    }
}, 5 );

/**
 * Costruisce llms.txt nella lingua indicata (o in quella della richiesta se vuota).
 * La lingua viene impostata solo per la durata della costruzione.
 */
function saifr_build_llms_txt( string $lang = '' ): string {
    if ( $lang === '' ) {
        return saifr_build_llms_txt_current();
    }
    $previous = saifr_switch_language( $lang );
    try {
        return saifr_build_llms_txt_current();
    } finally {
        saifr_restore_language( $previous );
    }
}

/** Testo personalizzato per la lingua: quella specifica, altrimenti il testo predefinito. */
function saifr_llms_custom_content( array $options, string $lang ): string {
    $by_lang = is_array( $options['llms_content_i18n'] ?? null ) ? $options['llms_content_i18n'] : [];
    $text    = $lang !== '' ? trim( (string) ( $by_lang[ $lang ] ?? '' ) ) : '';
    return $text !== '' ? $text : trim( (string) ( $options['llms_content'] ?? '' ) );
}

/** Sezione con i link a llms.txt delle altre lingue; vuota su un sito monolingua. */
function saifr_llms_languages_section(): string {
    $names = saifr_active_language_names();
    if ( count( $names ) < 2 ) {
        return '';
    }
    $out = '## ' . __( 'Languages', 'sernicola-labs-ai-friendly' ) . "\n";
    foreach ( $names as $code => $name ) {
        $out .= "- [{$name}](" . saifr_llms_url_for_language( (string) $code ) . ")\n";
    }
    return $out . "\n";
}

function saifr_build_llms_txt_current(): string {

    $options = wp_parse_args( get_option( 'saifr_options', [] ), saifr_get_default_options() );
    $filter = new SaifrContentFilter();

    $custom_content = saifr_llms_custom_content( $options, saifr_current_language_code() );
    $include_auto   = ! empty( $options['llms_include_auto'] );

    if ( $custom_content !== '' && ! $include_auto ) {
        return apply_filters( 'saifr_llms_txt_content', html_entity_decode( $custom_content, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
    }

    $out = '';

    if ( $custom_content !== '' ) {
        $out = $custom_content . "\n\n";
    } else {
        $name = get_bloginfo( 'blogname' );
        $desc = get_bloginfo( 'description' ) ?: __( 'Website', 'sernicola-labs-ai-friendly' );
        $out  = "# {$name}\n";
        $out .= "> {$desc}\n\n";
    }

    if ( $include_auto || $custom_content === '' ) {
        
        // Pagine
        if ( ! empty( $options['include_pages'] ) ) {
            $out .= saifr_section( __( 'Pages', 'sernicola-labs-ai-friendly' ), [
                'post_type'      => 'page',
                'post_status'    => 'publish',
                'posts_per_page' => SAIFR_PAGES_LIMIT,
                'orderby'        => 'menu_order date',
                'order'          => 'ASC',
            ], $filter );
        }

        // Post
        if ( ! empty( $options['include_posts'] ) ) {
            $out .= saifr_section( __( 'Posts', 'sernicola-labs-ai-friendly' ), [
                'post_type'      => 'post',
                'post_status'    => 'publish',
                'posts_per_page' => SAIFR_POSTS_LIMIT,
                'orderby'        => 'date',
                'order'          => 'DESC',
            ], $filter );
        }

        // Prodotti WooCommerce
        if ( ! empty( $options['include_products'] ) && class_exists( 'WooCommerce' ) ) {
            $out .= saifr_section( __( 'Products', 'sernicola-labs-ai-friendly' ), [
                'post_type'      => 'product',
                'post_status'    => 'publish',
                'posts_per_page' => 20,
                'orderby'        => 'date',
                'order'          => 'DESC',
            ], $filter );
        }
        
        // CPT custom
        // Pagine, articoli e prodotti hanno già la loro sezione: saltati anche se salvati come CPT.
        foreach ( saifr_sanitize_include_cpt( $options['include_cpt'] ?? [] ) as $cpt ) {
            $cpt_obj = get_post_type_object( $cpt );
            $label = $cpt_obj ? $cpt_obj->labels->name : ucfirst( $cpt );
            
            $out .= saifr_section( $label, [
                'post_type'      => $cpt,
                'post_status'    => 'publish',
                'posts_per_page' => 20,
                'orderby'        => 'date',
                'order'          => 'DESC',
            ], $filter );
        }

        $out .= saifr_llms_languages_section();
    }

    return apply_filters( 'saifr_llms_txt_content', html_entity_decode( $out, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
}

/**
 * Il corpus completo vive in uploads, fuori dalla radice pubblica: così il web
 * server non lo serve come file statico e /llms-full.txt esce sempre dalla
 * risposta dinamica, con il charset corretto.
 */
function saifr_llms_full_dir(): string {
    return trailingslashit( saifr_storage_root() ) . 'corpus';
}

/**
 * Percorso del corpus: il file storico per la lingua predefinita (o su un sito
 * monolingua), un file separato per ciascuna altra lingua.
 */
function saifr_llms_full_target( string $lang = '' ): string {
    // Estensione volutamente non testuale: non deve sembrare un file servibile.
    $suffix = ( $lang !== '' && $lang !== saifr_default_language_code() ) ? '-' . sanitize_key( $lang ) : '';
    return trailingslashit( saifr_llms_full_dir() ) . 'llms-full' . $suffix . '.corpus';
}

/** Elenco di tutti i corpus presenti (qualsiasi lingua). */
function saifr_llms_full_all_targets(): array {
    $files = glob( trailingslashit( saifr_llms_full_dir() ) . 'llms-full*.corpus' );
    return is_array( $files ) ? $files : [];
}

/**
 * File temporaneo in cui accodare un contenuto durante la rigenerazione: quello
 * base per la lingua predefinita, uno dedicato per le altre lingue.
 */
function saifr_llms_full_temp_for_post( string $base_temporary, WP_Post $post ): string {
    $lang = saifr_post_language_code( (int) $post->ID, (string) $post->post_type );
    if ( $lang === '' || $lang === saifr_default_language_code() ) {
        return $base_temporary;
    }
    return $base_temporary . '.' . sanitize_key( $lang );
}

function saifr_llms_full_prepare_dir(): bool {
    $dir = saifr_llms_full_dir();
    if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
        return false;
    }
    $htaccess = trailingslashit( $dir ) . '.htaccess';
    if ( ! is_file( $htaccess ) ) {
        @file_put_contents( $htaccess, "Options -Indexes
<IfModule mod_authz_core.c>
Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
Deny from all
</IfModule>
" );
    }
    $index = trailingslashit( $dir ) . 'index.php';
    if ( ! is_file( $index ) ) {
        @file_put_contents( $index, "<?php
// Silence is golden.
" );
    }
    return is_writable( $dir );
}

function saifr_llms_full_begin( string $job_id ): string {
    if ( ! saifr_llms_full_prepare_dir() ) {
        return '';
    }
    // Elimina i temporanei di lavori interrotti da più di un giorno.
    foreach ( (array) glob( trailingslashit( saifr_llms_full_dir() ) . '.saifr-llms-full-*.tmp*' ) as $stale ) {
        if ( is_string( $stale ) && is_file( $stale ) && filemtime( $stale ) < time() - DAY_IN_SECONDS ) {
            wp_delete_file( $stale );
        }
    }
    $temporary = trailingslashit( saifr_llms_full_dir() ) . '.saifr-llms-full-' . sanitize_file_name( $job_id ) . '.tmp';
    return file_put_contents( $temporary, '', LOCK_EX ) === false ? '' : $temporary;
}

function saifr_llms_full_append( string $temporary, WP_Post $post, string $markdown ): bool {
    $entry = "

---

Source: " . saifr_post_public_url( $post ) . "

" . trim( $markdown ) . "
";
    return file_put_contents( $temporary, $entry, FILE_APPEND | LOCK_EX ) === strlen( $entry );
}

function saifr_llms_full_publish( string $temporary ): bool {
    if ( ! is_file( $temporary ) || ! @rename( $temporary, saifr_llms_full_target() ) ) {
        return false;
    }
    // Corpus delle altre lingue: pubblicati quelli generati, rimossi quelli senza contenuti.
    foreach ( saifr_active_language_codes() as $lang ) {
        $target = saifr_llms_full_target( $lang );
        if ( $target === saifr_llms_full_target() ) {
            continue;
        }
        $lang_temporary = $temporary . '.' . sanitize_key( $lang );
        if ( is_file( $lang_temporary ) ) {
            if ( ! @rename( $lang_temporary, $target ) ) {
                return false;
            }
        } elseif ( is_file( $target ) ) {
            wp_delete_file( $target );
        }
    }
    return true;
}

add_action( 'updated_option', static function ( string $name ): void {
    if ( $name !== 'saifr_options' ) return;
    $options = wp_parse_args( get_option( 'saifr_options', [] ), saifr_get_default_options() );
    if ( ! empty( $options['llms_full_enabled'] ) ) {
        saifr_request_corpus_refresh();
        return;
    }
    foreach ( saifr_llms_full_all_targets() as $target ) {
        wp_delete_file( $target );
    }
}, 20, 1 );

function saifr_serve_llms_full(): void {
    $options = wp_parse_args( get_option( 'saifr_options', [] ), saifr_get_default_options() );
    $file = saifr_llms_full_target( saifr_current_language_code() );
    if ( empty( $options['llms_full_enabled'] ) || ! is_file( $file ) ) {
        saifr_404();
    }
    $size = filesize( $file );
    if ( $size === false ) {
        saifr_404();
    }
    saifr_reset_output_buffers();
    status_header( 200 );
    header( 'Content-Type: text/plain; charset=UTF-8' );
    header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
    header( 'X-Content-Type-Options: nosniff' );
    header( 'X-AI-Friendly-Version: ' . SAIFR_VERSION );
    header( 'Content-Length: ' . $size );
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text response.
    readfile( $file );
    exit;
}

function saifr_section( string $heading, array $query_args, SaifrContentFilter $filter ): string {

    $posts = get_posts( array_merge( $query_args, saifr_language_query_args() ) );
    
    // Filtra con le regole di inclusione/esclusione
    $items = array_filter( $posts, fn( WP_Post $p ) => $filter->shouldInclude( $p ) );

    if ( empty( $items ) ) {
        return '';
    }

    $lines = "## {$heading}\n";

    foreach ( $items as $item ) {
        if ( ! saifr_can_serve_post( $item, 'llms' ) ) {
            continue;
        }
        $title   = saifr_translate_text( get_the_title( $item->ID ) );
        $md_url  = saifr_post_md_url( $item );
        $excerpt = saifr_excerpt( $item );
        $facts   = function_exists( 'saifr_schema_get_llms_facts' ) ? saifr_schema_get_llms_facts( $item ) : '';

        $lines .= "- [{$title}]({$md_url})";
        $lines .= $facts !== '' ? " ({$facts})" : '';
        $lines .= $excerpt !== '' ? ": {$excerpt}" : '';
        $lines .= "\n";
    }

    return $lines . "\n";
}


