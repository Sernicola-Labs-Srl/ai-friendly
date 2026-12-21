<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function saifr_get_default_options(): array {
    return [
        // Contenuto llms.txt
        'llms_content'      => '',
        'llms_content_i18n' => [], // Testo per lingua (codice => Markdown); vuoto = usa llms_content
        'llms_include_auto' => '1',
        'llms_full_enabled' => '',
        
        // Tipi di contenuto da includere
        'include_pages'     => '1',
        'include_posts'     => '1',
        'include_products'  => '',
        'include_cpt'       => [],  // Array di CPT custom da includere
        'include_acf_fields' => '', // Estrazione campi ACF: opt-in per evitare dati non destinati al frontend
        
        // Esclusioni
        'exclude_categories'    => [],      // ID categorie da escludere
        'exclude_tags'          => [],      // ID tag da escludere
        'exclude_templates'     => [],      // Template da escludere
        'exclude_url_patterns'  => '',      // Pattern URL (uno per riga)
        'exclude_noindex'       => '1',     // Escludi pagine con noindex
        'exclude_password'      => '1',     // Escludi contenuti protetti da password
        
        // Versioning MD
        'static_md_files'       => '',      // Salva e servi file MD statici (piÃ¹ veloce)
        
        // Scheduler
        'auto_regenerate'       => '',      // Attiva rigenerazione automatica
        'regenerate_interval'   => 24,      // Ore tra rigenerazioni
        'regenerate_batch_size' => 100,     // Numero max contenuti processati per singolo run cron
        'regenerate_on_save'    => '1',     // Rigenera quando un contenuto viene salvato
        'regenerate_on_change'  => '1',     // Rigenera solo se checksum cambiato

        // UI Hub
        'onboarding_done'       => '',
        'ui_version'            => 'hub-v2',

        // Notifiche
        'notify_admin_notice'   => '1',
        'notify_email'          => '',
        'notify_email_to'       => '',

        // JSON-LD / Semantic identity
        'schema_enabled'        => '',
        'schema_breakdance_faq_enabled' => '1',
        'schema_mode'           => 'auto',
        'schema_creator_type'   => 'Organization',
        'schema_creator_name'   => '',
        'schema_creator_url'    => '',
        'schema_entity_type'    => 'Person',
        'schema_name'           => '',
        'schema_alternate_name' => '',
        'schema_description'    => '',
        'schema_disambiguating_description' => '',
        'schema_job_title'      => '',
        'schema_additional_type' => '',
        'schema_types'          => [],
        'schema_slogan'         => '',
        'schema_founding_date'  => '',
        'schema_legal_name'     => '',
        'schema_vat_id'         => '',
        'schema_tax_id'         => '',
        'schema_lei_code'       => '',
        'schema_ticker_symbol'  => '',
        'schema_logo_id'        => 0,
        'schema_street_address' => '',
        'schema_postal_code'    => '',
        'schema_address_locality' => '',
        'schema_address_region' => '',
        'schema_address_country' => '',
        'schema_contact_type'   => '',
        'schema_contact_email'  => '',
        'schema_contact_languages' => '',
        'schema_contacts'       => [],
        'schema_opening_hours'  => [],
        'schema_place_name'     => '',
        'schema_place_type'     => 'Place',
        'schema_latitude'       => '',
        'schema_longitude'      => '',
        'schema_public_transportation_access' => '',
        'schema_certifications' => [],
        'schema_identifiers'    => [],
        'schema_founders'       => '',
        'schema_area_served'    => '',
        'schema_services'       => [],
        'schema_offer_sources'  => [],
        'schema_offer_catalog'  => '',
        'schema_related_entities' => [],
        'schema_type_rules'     => [],
        'schema_image_id'       => 0,
        'schema_same_as'        => '',
        'schema_knows_about'    => '',
        'schema_knows_language' => '',
        'schema_license'        => '',
        'schema_profile_page_id' => 0,

        // WooCommerce: dati per le schede commerciante
        'woo_schema_enabled'    => '',
        'woo_brand_name'        => '',
        'woo_brand_source'      => '',
        'woo_shipping_rules'    => [],
        'woo_return_category'   => '',
        'woo_return_countries'  => '',
        'woo_return_days'       => '',
        'woo_return_method'     => 'mail',
        'woo_return_fees'       => 'customer',
        'woo_return_fee_amount' => '',
        'woo_valid_from'        => '',
    ];
}

function saifr_is_breakdance_active(): bool {
    if ( defined( 'BREAKDANCE_VERSION' ) || defined( '__BREAKDANCE_VERSION' ) ) {
        return true;
    }

    $active_plugins = (array) get_option( 'active_plugins', [] );
    if ( is_multisite() ) {
        $active_plugins = array_merge( $active_plugins, array_keys( (array) get_site_option( 'active_sitewide_plugins', [] ) ) );
    }

    $active = false;
    foreach ( $active_plugins as $plugin_file ) {
        $plugin_file = strtolower( str_replace( '\\', '/', (string) $plugin_file ) );
        if ( preg_match( '#(^|/)breakdance(?:/|[-_.])#', $plugin_file ) ) {
            $active = true;
            break;
        }
    }

    return (bool) apply_filters( 'saifr_breakdance_active', $active, $active_plugins );
}

/**
 * Tipi di contenuto con un'opzione dedicata (include_pages, include_posts,
 * include_products): non vanno mai trattati anche come CPT, altrimenti
 * llms.txt li elencherebbe due volte.
 *
 * @return string[]
 */
function saifr_dedicated_post_types(): array {
    return [ 'page', 'post', 'product' ];
}

/**
 * Normalizza l'elenco dei CPT da includere: chiavi valide, senza doppioni e
 * senza i tipi che hanno già un'opzione dedicata.
 *
 * @param mixed $types
 * @return string[]
 */
function saifr_sanitize_include_cpt( $types ): array {
    $types = array_filter( array_map( 'sanitize_key', array_map( 'strval', (array) $types ) ) );
    return array_values( array_unique( array_diff( $types, saifr_dedicated_post_types() ) ) );
}
