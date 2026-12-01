<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
//  1 â€” INTERCEPT
// â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•

add_action( 'template_redirect', function () {

    $request_uri = isset( $_SERVER['REQUEST_URI'] )
        ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) )
        : '';
    if ( empty( $request_uri ) ) {
        return;
    }

    $parsed = wp_parse_url( $request_uri, PHP_URL_PATH );
    if ( $parsed === false || $parsed === null ) {
        return;
    }

    $full = rawurldecode( $parsed );

    $wp_base = rtrim( wp_parse_url( home_url(), PHP_URL_PATH ) ?? '', '/' );
    $rel     = ( $wp_base !== '' && str_starts_with( $full, $wp_base ) )
             ? substr( $full, strlen( $wp_base ) )
             : $full;
    $rel = $rel ?: '/';

    // llms.txt per lingua con prefisso nel percorso (/en/llms.txt): la lingua viene
    // riconosciuta qui anche quando il plugin multilingua non l'ha ancora impostata.
    if ( preg_match( '#^/([A-Za-z]{2,3}(?:[-_][A-Za-z0-9]{2,8})*)(/llms(?:-full)?\.txt)$#', $rel, $lang_match ) ) {
        $lang_code = saifr_match_language_code( $lang_match[1] );
        if ( $lang_code !== '' ) {
            saifr_switch_language( $lang_code );
            $rel = $lang_match[2];
        }
    }

    if ( $rel === '/llms.txt' ) {
        saifr_serve_llms_txt();
        exit;
    }

    if ( $rel === '/llms-full.txt' ) {
        saifr_serve_llms_full();
        exit;
    }

    if ( $rel === '/index.html.md' || $rel === '/.md' ) {
        saifr_serve_markdown( '/' );
        exit;
    }

    if ( preg_match( '#^(.+?)(?:/index\.html\.md|\.md)$#i', $rel, $m ) ) {
        saifr_serve_markdown( $m[1] );
        exit;
    }

}, 1 );

