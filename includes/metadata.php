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

    private static function getSeoTitle( int $post_id ): string {
        $title = get_post_meta( $post_id, '_yoast_wpseo_title', true );
        if ( ! empty( $title ) ) return $title;

        $title = get_post_meta( $post_id, 'rank_math_title', true );
        if ( ! empty( $title ) ) return $title;

        $title = get_post_meta( $post_id, '_aioseo_title', true );
        if ( ! empty( $title ) ) return $title;

        $title = get_post_meta( $post_id, '_seopress_titles_title', true );
        if ( ! empty( $title ) ) return $title;

        return '';
    }

    private static function getSeoDescription( int $post_id ): string {
        $desc = get_post_meta( $post_id, '_yoast_wpseo_metadesc', true );
        if ( ! empty( $desc ) ) return $desc;

        $desc = get_post_meta( $post_id, 'rank_math_description', true );
        if ( ! empty( $desc ) ) return $desc;

        $desc = get_post_meta( $post_id, '_aioseo_description', true );
        if ( ! empty( $desc ) ) return $desc;

        $desc = get_post_meta( $post_id, '_seopress_titles_desc', true );
        if ( ! empty( $desc ) ) return $desc;

        return '';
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

