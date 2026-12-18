<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ═══════════════════════════════════════════════════════════════════════════════
//  6 — Utility
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Converte un permalink nell'URL Markdown corrispondente.
 *
 * Se è noto l'ID del contenuto, la home viene riconosciuta da quello (anche per
 * le traduzioni WPML/Polylang) e non dal percorso del permalink, che nelle
 * installazioni multilingua può non coincidere con la home della lingua attiva.
 */
function saifr_permalink_to_md( string $permalink, int $post_id = 0 ): string {
    if ( $post_id > 0 && saifr_is_front_page_post( $post_id ) ) {
        return trailingslashit( saifr_front_page_url( $post_id ) ) . 'index.html.md';
    }

    $home_path = saifr_normalize_url_path( home_url( '/' ) );
    $path      = saifr_normalize_url_path( $permalink );

    if ( $path === $home_path ) {
        return trailingslashit( home_url() ) . 'index.html.md';
    }

    return rtrim( $permalink, '/' ) . '.md';
}

/** URL Markdown di un contenuto, con riconoscimento della home per ID. */
function saifr_post_md_url( WP_Post $post ): string {
    return saifr_permalink_to_md( saifr_post_public_url( $post ), (int) $post->ID );
}

/** URL pubblico di un contenuto; per la home è la home della sua lingua. */
function saifr_post_public_url( WP_Post $post ): string {
    if ( saifr_is_front_page_post( (int) $post->ID ) ) {
        return saifr_front_page_url( (int) $post->ID );
    }

    // In contesti senza lingua della richiesta (cron, admin, WP-CLI) WPML costruirebbe
    // il permalink nella lingua corrente: lo calcoliamo nella lingua del contenuto.
    $permalink = '';
    if ( saifr_wpml_is_available() ) {
        $lang = saifr_post_language_code( (int) $post->ID, (string) $post->post_type );
        // phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML public API hooks.
        $previous = apply_filters( 'wpml_current_language', null );
        if ( $lang !== '' && is_string( $previous ) && $previous !== $lang ) {
            do_action( 'wpml_switch_language', $lang );
            $permalink = get_permalink( $post->ID );
            do_action( 'wpml_switch_language', $previous );
        }
        // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
    }
    if ( ! is_string( $permalink ) || $permalink === '' ) {
        $permalink = get_permalink( $post->ID );
    }
    if ( is_string( $permalink ) && $permalink !== '' ) {
        // Con TranslatePress il permalink dipende dalla lingua della richiesta: lo portiamo in quella attiva.
        $translated = saifr_trp_url_for_language( $permalink, saifr_current_language_code() );
        if ( $translated !== '' ) {
            $permalink = $translated;
        }
    }
    return is_string( $permalink ) ? $permalink : '';
}

/** Vero se TranslatePress gestisce le lingue (e nessun altro plugin multilingua è attivo). */
function saifr_translatepress_is_available(): bool {
    return class_exists( 'TRP_Translate_Press' )
        && function_exists( 'trp_translate' )
        && ! saifr_wpml_is_available()
        && ! saifr_polylang_is_available();
}

/** Componente di TranslatePress (settings, url_converter, languages...), o null se non disponibile. */
function saifr_trp_component( string $name ): ?object {
    if ( ! saifr_translatepress_is_available() ) {
        return null;
    }
    $component = TRP_Translate_Press::get_trp_instance()->get_component( $name );
    return is_object( $component ) ? $component : null;
}

/** Impostazioni di TranslatePress. */
function saifr_trp_settings(): array {
    $settings = saifr_trp_component( 'settings' );
    $values   = $settings && method_exists( $settings, 'get_settings' ) ? $settings->get_settings() : [];
    return is_array( $values ) ? $values : [];
}

/** Lingue pubblicate di TranslatePress nella forma locale (es. "de_DE"), predefinita compresa. */
function saifr_trp_locales(): array {
    $settings = saifr_trp_settings();
    $locales  = $settings['publish-languages'] ?? $settings['translation-languages'] ?? [];
    return is_array( $locales ) ? array_values( array_map( 'strval', $locales ) ) : [];
}

/** Locale predefinita di TranslatePress (es. "en_US"). */
function saifr_trp_default_locale(): string {
    $settings = saifr_trp_settings();
    return (string) ( $settings['default-language'] ?? '' );
}

/**
 * Codice breve di una lingua come compare nell'URL (es. "de"): è il codice usato dal plugin
 * per TranslatePress, anche per la lingua predefinita che può non avere il prefisso.
 */
function saifr_trp_slug( string $locale ): string {
    $settings = saifr_trp_settings();
    $slug     = $settings['url-slugs'][ $locale ] ?? '';
    if ( ! is_string( $slug ) || $slug === '' ) {
        $slug = strtolower( strtok( str_replace( '-', '_', $locale ), '_' ) ?: $locale );
    }
    return $slug;
}

/** Locale di TranslatePress corrispondente a un codice breve, o stringa vuota. */
function saifr_trp_locale_for_slug( string $slug ): string {
    $slug = strtolower( $slug );
    foreach ( saifr_trp_locales() as $locale ) {
        if ( strtolower( saifr_trp_slug( $locale ) ) === $slug || strtolower( $locale ) === $slug ) {
            return $locale;
        }
    }
    return '';
}

/** Traduce un testo o un frammento HTML (scritto nella lingua predefinita) nella lingua attiva, se è TranslatePress. */
function saifr_translate_text( string $text ): string {
    if ( $text === '' || ! saifr_translatepress_is_available() ) {
        return $text;
    }
    $lang = saifr_current_language_code();
    if ( $lang === '' || $lang === saifr_default_language_code() ) {
        return $text;
    }
    $translated = trp_translate( $text, null, false );
    return is_string( $translated ) && $translated !== '' ? $translated : $text;
}

/** Codici delle lingue diverse da quella predefinita quando i contenuti si traducono con TranslatePress; altrimenti vuoto. */
function saifr_translatepress_other_languages(): array {
    if ( ! saifr_translatepress_is_available() ) {
        return [];
    }
    $default = saifr_default_language_code();
    return array_values( array_filter( saifr_active_language_codes(), static fn( string $code ): bool => $code !== $default ) );
}

/** URL nella lingua indicata (codice breve) secondo TranslatePress; stringa vuota se non applicabile. */
function saifr_trp_url_for_language( string $url, string $lang ): string {
    $converter = saifr_trp_component( 'url_converter' );
    $locale    = $lang !== '' ? saifr_trp_locale_for_slug( $lang ) : '';
    if ( ! $converter || $locale === '' || ! method_exists( $converter, 'get_url_for_language' ) ) {
        return '';
    }
    $translated = $converter->get_url_for_language( $locale, $url, '' );
    return is_string( $translated ) ? $translated : '';
}

/**
 * Percorso originale (lingua predefinita) di un percorso richiesto in un'altra lingua.
 * Serve con gli slug tradotti di TranslatePress (es. "unternehmen" => "company");
 * senza traduzione degli slug, o fuori da TranslatePress, restituisce il percorso invariato.
 */
function saifr_trp_original_path( string $path ): string {
    $lang      = saifr_current_language_code();
    $converter = saifr_trp_component( 'url_converter' );
    $default   = saifr_trp_default_locale();
    if ( $path === '' || ! $converter || $default === '' || $lang === '' || $lang === saifr_default_language_code() ) {
        return $path;
    }
    $localized = saifr_trp_url_for_language( home_url( '/' . $path . '/' ), $lang );
    if ( $localized === '' ) {
        return $path;
    }
    $original = $converter->get_url_for_language( $default, $localized, '' );
    if ( ! is_string( $original ) || $original === '' ) {
        return $path;
    }
    $original_path = saifr_normalize_relative_path( saifr_relative_path_from_url( $original ) );
    return $original_path !== '' ? $original_path : $path;
}

/** Codici lingua attivi (WPML, Polylang o TranslatePress); vuoto se il sito non è multilingua. */
function saifr_active_language_codes(): array {
    if ( saifr_wpml_is_available() ) {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML public API hook.
        $languages = apply_filters( 'wpml_active_languages', null, [ 'skip_missing' => 0 ] );
        return is_array( $languages ) ? array_map( 'strval', array_keys( $languages ) ) : [];
    }
    if ( function_exists( 'pll_languages_list' ) ) {
        $languages = pll_languages_list( [ 'fields' => 'slug' ] );
        return is_array( $languages ) ? array_map( 'strval', $languages ) : [];
    }
    if ( saifr_translatepress_is_available() ) {
        $locales = saifr_trp_locales();
        return count( $locales ) > 1 ? array_map( 'saifr_trp_slug', $locales ) : [];
    }
    return [];
}

/** Nomi nativi delle lingue attive nella forma codice => nome (WPML o Polylang). */
function saifr_active_language_names(): array {
    $names = [];
    if ( saifr_wpml_is_available() ) {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML public API hook.
        $languages = apply_filters( 'wpml_active_languages', null, [ 'skip_missing' => 0 ] );
        foreach ( is_array( $languages ) ? $languages : [] as $code => $data ) {
            $names[ (string) $code ] = (string) ( $data['native_name'] ?? $code );
        }
        return $names;
    }
    if ( function_exists( 'pll_languages_list' ) ) {
        $slugs = pll_languages_list( [ 'fields' => 'slug' ] );
        $label = pll_languages_list( [ 'fields' => 'name' ] );
        foreach ( is_array( $slugs ) ? array_values( $slugs ) : [] as $i => $slug ) {
            $names[ (string) $slug ] = (string) ( is_array( $label ) && isset( $label[ $i ] ) ? $label[ $i ] : $slug );
        }
        return $names;
    }
    $languages = saifr_trp_component( 'languages' );
    $locales   = saifr_trp_locales();
    if ( $languages && count( $locales ) > 1 ) {
        $labels = $languages->get_language_names( $locales );
        foreach ( $locales as $locale ) {
            $names[ saifr_trp_slug( $locale ) ] = (string) ( $labels[ $locale ] ?? $locale );
        }
    }
    return $names;
}

/** Lingua predefinita del sito multilingua, o stringa vuota se il sito non lo è. */
function saifr_default_language_code(): string {
    if ( saifr_wpml_is_available() ) {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML public API hook.
        $code = apply_filters( 'wpml_default_language', null );
        return is_string( $code ) ? $code : '';
    }
    if ( function_exists( 'pll_default_language' ) ) {
        $code = pll_default_language();
        return is_string( $code ) ? $code : '';
    }
    if ( saifr_translatepress_is_available() && count( saifr_trp_locales() ) > 1 ) {
        $locale = saifr_trp_default_locale();
        return $locale !== '' ? saifr_trp_slug( $locale ) : '';
    }
    return '';
}

/** Lingua attiva nella richiesta corrente, o stringa vuota se non determinabile. */
function saifr_current_language_code(): string {
    if ( saifr_wpml_is_available() ) {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML public API hook.
        $code = apply_filters( 'wpml_current_language', null );
        return ( is_string( $code ) && $code !== 'all' ) ? $code : '';
    }
    if ( function_exists( 'pll_current_language' ) ) {
        $code = pll_current_language();
        return is_string( $code ) ? $code : '';
    }
    if ( saifr_translatepress_is_available() && count( saifr_trp_locales() ) > 1 ) {
        global $TRP_LANGUAGE;
        $locale = is_string( $TRP_LANGUAGE ) && in_array( $TRP_LANGUAGE, saifr_trp_locales(), true ) ? $TRP_LANGUAGE : saifr_trp_default_locale();
        return $locale !== '' ? saifr_trp_slug( $locale ) : '';
    }
    return '';
}

/**
 * Porta la richiesta nella lingua indicata e restituisce quella precedente,
 * da passare a saifr_restore_language(). Su un sito monolingua non fa nulla.
 */
function saifr_switch_language( string $lang ): string {
    $previous = saifr_current_language_code();
    if ( $lang === '' || $lang === $previous ) {
        return $previous;
    }
    if ( saifr_wpml_is_available() ) {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML public API hook.
        do_action( 'wpml_switch_language', $lang );
    } elseif ( function_exists( 'PLL' ) && is_object( PLL() ) && isset( PLL()->model ) ) {
        $language = PLL()->model->get_language( $lang );
        if ( $language ) {
            PLL()->curlang = $language;
        }
    } elseif ( saifr_translatepress_is_available() ) {
        $locale = saifr_trp_locale_for_slug( $lang );
        if ( $locale !== '' ) {
            global $TRP_LANGUAGE;
            $TRP_LANGUAGE = $locale; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- TranslatePress global.
        }
    }
    return $previous;
}

/** Ripristina la lingua restituita da saifr_switch_language(). */
function saifr_restore_language( string $previous ): void {
    if ( $previous !== '' && $previous !== saifr_current_language_code() ) {
        saifr_switch_language( $previous );
    }
}

/** Riconosce un codice lingua attivo (senza distinguere maiuscole e -/_); vuoto se non esiste. */
function saifr_match_language_code( string $candidate ): string {
    $normalize = static fn( string $value ): string => str_replace( '_', '-', strtolower( $value ) );
    foreach ( saifr_active_language_codes() as $code ) {
        if ( $normalize( $code ) === $normalize( $candidate ) ) {
            return $code;
        }
    }
    return '';
}

/** URL di llms.txt / llms-full.txt per una lingua, valido anche con lingua in parametro (?lang=). */
function saifr_llms_url_for_language( string $lang, string $file = 'llms.txt' ): string {
    $home  = saifr_home_url_for_language( $lang );
    $parts = wp_parse_url( $home );
    if ( empty( $parts['query'] ) ) {
        return trailingslashit( $home ) . $file;
    }
    $base = ( $parts['scheme'] ?? 'https' ) . '://' . ( $parts['host'] ?? '' ) . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
    return $base . trailingslashit( $parts['path'] ?? '/' ) . $file . '?' . $parts['query'];
}

/** Lingua di un contenuto, o stringa vuota se non determinabile. */
function saifr_post_language_code( int $post_id, string $post_type = 'page' ): string {
    if ( saifr_wpml_is_available() ) {
        $post_type = str_starts_with( $post_type, 'post_' ) ? $post_type : 'post_' . $post_type;
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML public API hook.
        $code = apply_filters( 'wpml_element_language_code', null, [ 'element_id' => $post_id, 'element_type' => $post_type ] );
        if ( is_string( $code ) && $code !== '' ) {
            return $code;
        }
        // Polylang espone gli hook wpml_* di compatibilità, ma non risolve sempre la lingua di un contenuto.
    }
    if ( function_exists( 'pll_get_post_language' ) ) {
        $code = pll_get_post_language( $post_id );
        return is_string( $code ) ? $code : '';
    }
    if ( saifr_translatepress_is_available() ) {
        // TranslatePress non duplica i contenuti: lo stesso contenuto esiste in ogni lingua, quella attiva.
        return saifr_current_language_code();
    }
    return '';
}

/** ID della home statica tradotta nella lingua indicata (0 se assente). */
function saifr_front_page_id_for_language( string $lang ): int {
    if ( get_option( 'show_on_front' ) !== 'page' ) {
        return 0;
    }
    $front_id = (int) get_option( 'page_on_front' );
    if ( $front_id <= 0 ) {
        return 0;
    }
    if ( $lang === '' ) {
        return $front_id;
    }
    if ( saifr_wpml_is_available() ) {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML public API hook.
        return (int) apply_filters( 'wpml_object_id', $front_id, 'page', false, $lang );
    }
    if ( function_exists( 'pll_get_post' ) ) {
        return (int) pll_get_post( $front_id, $lang );
    }
    return $front_id;
}

/** Vero se il contenuto è la home statica o una sua traduzione. */
function saifr_is_front_page_post( int $post_id ): bool {
    if ( $post_id <= 0 || get_option( 'show_on_front' ) !== 'page' ) {
        return false;
    }
    $front_id = (int) get_option( 'page_on_front' );
    if ( $front_id <= 0 ) {
        return false;
    }
    if ( $post_id === $front_id ) {
        return true;
    }
    foreach ( saifr_active_language_codes() as $lang ) {
        if ( saifr_front_page_id_for_language( $lang ) === $post_id ) {
            return true;
        }
    }
    return false;
}

/** URL della home nella lingua indicata (o nella lingua attiva se vuota). */
function saifr_home_url_for_language( string $lang = '' ): string {
    if ( $lang !== '' ) {
        if ( saifr_wpml_is_available() ) {
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML public API hook.
            $url = apply_filters( 'wpml_permalink', home_url( '/' ), $lang );
            if ( is_string( $url ) && $url !== '' ) {
                return $url;
            }
        }
        if ( function_exists( 'pll_home_url' ) ) {
            $url = pll_home_url( $lang );
            if ( is_string( $url ) && $url !== '' ) {
                return $url;
            }
        }
        $url = saifr_trp_url_for_language( home_url( '/' ), $lang );
        if ( $url !== '' ) {
            return $url;
        }
    }
    return home_url( '/' );
}

/** URL della home nella lingua del contenuto indicato. */
function saifr_front_page_url( int $post_id ): string {
    $lang = saifr_post_language_code( $post_id );
    return saifr_home_url_for_language( $lang );
}

/**
 * Argomenti di query che limitano un elenco alla lingua attiva.
 *
 * get_posts() imposta suppress_filters a true e WPML non filtrerebbe per lingua.
 */
function saifr_language_query_args(): array {
    if ( saifr_wpml_is_available() ) {
        return [ 'suppress_filters' => false ];
    }
    if ( function_exists( 'pll_current_language' ) ) {
        $lang = pll_current_language();
        if ( is_string( $lang ) && $lang !== '' ) {
            return [ 'lang' => $lang ];
        }
    }
    return [];
}

function saifr_normalize_url_path( string $url ): string {
    $path = wp_parse_url( $url, PHP_URL_PATH );
    if ( ! is_string( $path ) || $path === '' ) {
        return '/';
    }

    $path = '/' . trim( rawurldecode( $path ), '/' );
    return $path === '/' ? '/' : rtrim( $path, '/' );
}

/**
 * Toglie i tag HTML senza incollare le parole: <br> e la chiusura dei blocchi
 * diventano uno spazio, poi gli spazi consecutivi vengono compattati.
 */
function saifr_strip_tags_spaced( string $html ): string {
    $html = preg_replace( '#</(?:p|div|li|h[1-6]|td|th|tr|blockquote|section|article|dt|dd)>|<br\s*/?>#i', '$0 ', $html ) ?? $html;
    $text = wp_strip_all_tags( $html );
    return trim( preg_replace( '/\s+/u', ' ', $text ) ?? $text );
}

function saifr_excerpt( WP_Post $post ): string {
    $raw  = $post->post_excerpt !== '' ? $post->post_excerpt : $post->post_content;
    $raw  = saifr_translate_text( $raw );
    $raw  = preg_replace( '/\[[^\]]+\]/', '', $raw ) ?? $raw;
    $text = saifr_strip_tags_spaced( $raw );

    return wp_html_excerpt( $text, SAIFR_EXCERPT_LEN, '…' );
}
