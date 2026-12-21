<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ═══════════════════════════════════════════════════════════════════════════════
//  METADATA EXTRACTOR
// ═══════════════════════════════════════════════════════════════════════════════

class SaifrMetadata {

    public static function frontmatter( WP_Post $post ): string {

        if ( ! SAIFR_INCLUDE_METADATA ) {
            return '';
        }

        $meta = self::extract( $post );

        $yaml  = "---\n";
        $yaml .= "title: " . self::yamlEscape( $meta['title'] ) . "\n";

        if ( ! empty( $meta['description'] ) ) {
            $yaml .= "description: " . self::yamlEscape( $meta['description'] ) . "\n";
        }

        if ( ! empty( $meta['featured_image'] ) ) {
            $yaml .= "featured_image: " . $meta['featured_image'] . "\n";
        }

        $yaml .= "date: " . $meta['date'] . "\n";

        if ( ! empty( $meta['modified'] ) && $meta['modified'] !== $meta['date'] ) {
            $yaml .= "modified: " . $meta['modified'] . "\n";
        }

        if ( ! empty( $meta['author'] ) ) {
            $yaml .= "author: " . self::yamlEscape( $meta['author'] ) . "\n";
        }

        $yaml .= "url: " . $meta['url'] . "\n";

        $schema_data = function_exists( 'saifr_schema_get_content_schema_data' ) ? saifr_schema_get_content_schema_data( $post ) : [];
        if ( in_array( $schema_data['type'] ?? '', [ 'Event', 'Course' ], true ) ) {
            $schema_fields = [
                'startDate'       => 'start_date',
                'endDate'         => 'end_date',
                'locationName'    => 'location',
                'locationAddress' => 'address',
                'price'           => 'price',
                'priceCurrency'   => 'price_currency',
            ];
            foreach ( $schema_fields as $schema_key => $yaml_key ) {
                if ( ! empty( $schema_data['values'][ $schema_key ] ) || ( $schema_data['values'][ $schema_key ] ?? '' ) === '0' ) {
                    $yaml .= $yaml_key . ': ' . self::yamlEscape( (string) $schema_data['values'][ $schema_key ] ) . "\n";
                }
            }
        }

        if ( ! empty( $meta['categories'] ) ) {
            $yaml .= "categories: [" . implode( ', ', array_map( [ self::class, 'yamlEscape' ], $meta['categories'] ) ) . "]\n";
        }

        if ( ! empty( $meta['tags'] ) ) {
            $yaml .= "tags: [" . implode( ', ', array_map( [ self::class, 'yamlEscape' ], $meta['tags'] ) ) . "]\n";
        }

        $yaml .= "---\n\n";

        return $yaml;
    }

    public static function extract( WP_Post $post ): array {

        $post_id = $post->ID;

        // TranslatePress: titolo e descrizione SEO sono scritti nella lingua predefinita
        // (l'estratto dal contenuto viene tradotto prima di essere ridotto a testo).
        $title = saifr_translate_text( (string) ( self::getSeoTitle( $post_id ) ?: get_the_title( $post_id ) ) );
        $seo_description = self::getSeoDescription( $post_id );
        $description = $seo_description !== '' ? saifr_translate_text( $seo_description ) : self::generateExcerpt( $post );

        $featured_image = '';
        if ( has_post_thumbnail( $post_id ) ) {
            $featured_image = get_the_post_thumbnail_url( $post_id, 'large' ) ?: '';
        }

        $date = get_the_date( 'Y-m-d', $post_id );
        $modified = get_the_modified_date( 'Y-m-d', $post_id );
        $author = get_the_author_meta( 'display_name', $post->post_author );
        $url = saifr_post_public_url( $post );

        $categories = [];
        if ( $post->post_type === 'post' ) {
            $cats = get_the_category( $post_id );
            foreach ( $cats as $cat ) {
                if ( $cat->slug !== 'uncategorized' ) {
                    $categories[] = $cat->name;
                }
            }
        }

        $tags = [];
        $post_tags = get_the_tags( $post_id );
        if ( $post_tags ) {
            foreach ( $post_tags as $tag ) {
                $tags[] = $tag->name;
            }
        }

        return [
            'title'          => $title,
            'description'    => $description,
            'featured_image' => $featured_image,
            'date'           => $date,
            'modified'       => $modified,
            'author'         => $author,
            'url'            => $url,
            'categories'     => $categories,
            'tags'           => $tags,
        ];
    }

    /** Meta del titolo SEO, per plugin, nell'ordine in cui vengono lette. */
    private const SEO_TITLE_KEYS = [
        'yoast'    => '_yoast_wpseo_title',
        'rankmath' => 'rank_math_title',
        'aioseo'   => '_aioseo_title',
        'seopress' => '_seopress_titles_title',
    ];

    /** Meta della descrizione SEO, per plugin, nell'ordine in cui vengono lette. */
    private const SEO_DESCRIPTION_KEYS = [
        'yoast'    => '_yoast_wpseo_metadesc',
        'rankmath' => 'rank_math_description',
        'aioseo'   => '_aioseo_description',
        'seopress' => '_seopress_titles_desc',
    ];

    /** Segnaposto non risolti, per plugin: servono solo quando il plugin SEO non è attivo. */
    private const SEO_VARIABLE_PATTERNS = [
        'yoast'    => '/%%[^%\s]+%%/',
        'rankmath' => '/%[a-z0-9_]+(?:\([^)%]*\))?%/i',
        'aioseo'   => '/#[a-z][a-z_]*/i',
        'seopress' => '/%%[^%\s]+%%/',
    ];

    private static function getSeoTitle( int $post_id ): string {
        return self::readSeoValue( $post_id, self::SEO_TITLE_KEYS );
    }

    private static function getSeoDescription( int $post_id ): string {
        return self::readSeoValue( $post_id, self::SEO_DESCRIPTION_KEYS );
    }

    /**
     * Primo valore SEO non vuoto, con le variabili del plugin di provenienza sostituite.
     * Un valore che contiene ancora variabili non risolvibili viene scartato: chi chiama
     * ripiega sul titolo del contenuto o sull'estratto.
     *
     * @param array<string, string> $keys Plugin => meta key.
     */
    private static function readSeoValue( int $post_id, array $keys ): string {
        foreach ( $keys as $source => $meta_key ) {
            $value = get_post_meta( $post_id, $meta_key, true );
            if ( ! is_string( $value ) || trim( $value ) === '' ) {
                continue;
            }

            $resolved = self::resolveSeoVariables( $value, $post_id, $source );
            if ( $resolved !== '' ) {
                return $resolved;
            }
        }

        return '';
    }

    /**
     * Sostituisce le variabili dei plugin SEO (%%sitename%% di Yoast, %sep% di Rank Math,
     * #site_title di AIOSEO, %%post_title%% di SEOPress) con la funzione del plugin stesso.
     */
    private static function resolveSeoVariables( string $value, int $post_id, string $source ): string {
        $pattern = self::SEO_VARIABLE_PATTERNS[ $source ] ?? null;
        if ( $pattern === null || ! preg_match( $pattern, $value ) ) {
            return trim( $value );
        }

        $resolved = null;
        try {
            $resolved = self::replaceWithSeoPlugin( $value, $post_id, $source );
        } catch ( Throwable $e ) {
            $resolved = null;
        }

        if ( $resolved === null ) {
            // Plugin SEO non attivo o API non disponibile: niente segnaposto grezzi nell'output.
            return '';
        }

        $resolved = html_entity_decode( wp_strip_all_tags( $resolved ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        $resolved = trim( (string) preg_replace( '/\s+/u', ' ', $resolved ) );

        // Variabili rimaste dopo la sostituzione: Yoast e SEOPress le tolgono anche nell'HTML,
        // per Rank Math significa che la sostituzione non è avvenuta e si ripiega sul titolo.
        // Per AIOSEO un "#parola" rimasto può essere testo vero (un hashtag): resta.
        if ( preg_match( $pattern, $resolved ) ) {
            if ( in_array( $source, [ 'yoast', 'seopress' ], true ) ) {
                $resolved = trim( (string) preg_replace( '/\s+/u', ' ', (string) preg_replace( $pattern, '', $resolved ) ) );
            } elseif ( $source === 'rankmath' ) {
                return '';
            }
        }

        return $resolved;
    }

    /** Risultato della sostituzione, o null se il plugin non offre l'API. */
    private static function replaceWithSeoPlugin( string $value, int $post_id, string $source ): ?string {
        $post = get_post( $post_id );

        switch ( $source ) {
            case 'yoast':
                if ( function_exists( 'wpseo_replace_vars' ) ) {
                    return (string) wpseo_replace_vars( $value, $post ? $post : [] );
                }
                return null;

            case 'rankmath':
                if ( ! class_exists( '\RankMath\Helper' ) || ! method_exists( '\RankMath\Helper', 'replace_vars' ) ) {
                    return null;
                }
                // Rank Math registra le variabili solo su `wp` (frontend) o nell'admin: in cron,
                // REST e WP-CLI va fatto qui, altrimenti le variabili restano grezze.
                if ( function_exists( 'rank_math' ) ) {
                    $rank_math = rank_math();
                    if ( is_object( $rank_math ) && isset( $rank_math->variables ) && is_object( $rank_math->variables ) && method_exists( $rank_math->variables, 'setup' ) ) {
                        $rank_math->variables->setup();
                    }
                }
                return (string) \RankMath\Helper::replace_vars( $value, $post ? $post : [] );

            case 'aioseo':
                // I tag di AIOSEO sono registrati su `wp_loaded`: prima non verrebbe sostituito nulla.
                if ( function_exists( 'aioseo' ) && did_action( 'wp_loaded' ) ) {
                    $aioseo = aioseo();
                    if ( is_object( $aioseo ) && isset( $aioseo->tags ) && is_object( $aioseo->tags ) && method_exists( $aioseo->tags, 'replaceTags' ) ) {
                        return (string) $aioseo->tags->replaceTags( $value, $post_id );
                    }
                }
                return null;

            case 'seopress':
                if ( function_exists( 'seopress_get_service' ) ) {
                    $context_service = seopress_get_service( 'ContextPage' );
                    $tags_service    = seopress_get_service( 'TagsToString' );
                    if ( is_object( $context_service ) && is_object( $tags_service )
                        && method_exists( $context_service, 'buildContextWithCurrentId' )
                        && method_exists( $tags_service, 'replace' ) ) {
                        // Il servizio di contesto è condiviso con l'output della pagina in corso:
                        // si lavora su una copia per non sostituirne il contesto.
                        $context = ( clone $context_service )->buildContextWithCurrentId( $post_id )->getContext();
                        return (string) $tags_service->replace( $value, $context );
                    }
                }
                return null;
        }

        return null;
    }

    private static function generateExcerpt( WP_Post $post ): string {
        $raw = $post->post_excerpt !== '' ? $post->post_excerpt : $post->post_content;
        if ( $post->post_excerpt === '' ) {
            // Skip leading headings and navigation links before deriving a description.
            $raw = preg_replace( '/^\s*(?:(?:<h[1-3]\b[^>]*>.*?<\/h[1-3]>|<p\b[^>]*>\s*<a\b[^>]*>\s*Torna\s+al(?:la|lo|l[\x{2019}\x{0027}])?\s+.*?<\/a>\s*<\/p>)\s*)+/isu', '', $raw ) ?? $raw;
        }
        $raw  = saifr_translate_text( $raw );
        $text = preg_replace( '/\[[^\]]+\]/', '', $raw ) ?? $raw;
        $text = saifr_strip_tags_spaced( $text );

        if ( mb_strlen( $text ) <= 300 ) {
            return $text;
        }

        $candidate = mb_substr( $text, 0, 301 );
        if ( preg_match( '/^(.+[.!?])(?:\s|$)/us', $candidate, $matches ) ) {
            return trim( $matches[1] );
        }

        $cut = mb_substr( $text, 0, 300 );
        $whole_words = trim( (string) preg_replace( '/\s+\S*$/u', '', $cut ) );
        return $whole_words !== '' ? $whole_words : $cut;
    }

    private static function yamlEscape( string $s ): string {
        if ( preg_match( '/[:\[\]{}#&*!|>\'"%@`]/', $s ) || str_contains( $s, "\n" ) ) {
            return '"' . str_replace( [ '"', "\n" ], [ '\\"', ' ' ], $s ) . '"';
        }
        return $s;
    }
}

