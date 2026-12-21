# Changelog

## 2.4.1

- Le pagine `.md` non riportano più le variabili dei plugin SEO non sostituite nel titolo e nella descrizione (ad esempio `%%sitename%%` di Yoast SEO, `%sep%` di Rank Math, `#site_title` di All in One SEO, `%%post_title%%` di SEOPress): vengono risolte con la funzione del plugin SEO stesso. Se il plugin SEO non è attivo si usano il titolo del contenuto o l'estratto. Dopo l'aggiornamento i file Markdown statici che contengono queste variabili vengono rigenerati automaticamente.
- Pagine, articoli e prodotti WooCommerce non sono più proposti tra i tipi di contenuto personalizzati nelle impostazioni, quindi `llms.txt` non può più elencarli due volte. Le impostazioni che li avevano già tra i tipi personalizzati vengono spostate sull'opzione dedicata durante l'aggiornamento.

## 2.4.0

- Supporto a TranslatePress: `/llms.txt` e `/llms-full.txt` per lingua (ad esempio `/de/llms.txt`) e pagine `.md` per lingua (ad esempio `/de/pagina.md`) con titolo, descrizione e contenuto tradotti da TranslatePress. Poiché TranslatePress non duplica i contenuti, il Markdown tradotto viene generato al volo e messo in cache per lingua; le versioni statiche restano nella sola lingua predefinita. Le pagine `.md` funzionano anche con gli slug tradotti dall'add-on SEO Pack (ad esempio `/de/unternehmen.md`).

## 2.3.4

- `llms.txt` multilingua con WPML e Polylang: ogni lingua ha il proprio `/llms.txt` (ad esempio `/en/llms.txt`), con un testo personalizzato modificabile per lingua dalle impostazioni del plugin. L'elenco automatico termina con i link agli llms.txt delle altre lingue; se una lingua non ha un testo proprio si usa quello predefinito.
- `llms-full.txt` viene generato e servito per lingua (un corpus separato per ogni lingua non predefinita).
- La descrizione di ripiego del sito ("Website") è ora traducibile.

## 2.3.3

- Le stringhe dell'interfaccia admin ora hanno l'inglese come lingua sorgente, come richiesto da WordPress.org: il plugin è traducibile su translate.wordpress.org e la traduzione italiana inclusa è ricostruita sopra di esse.
- Corretto il pulsante "+ Sintesi" dell'editor llms.txt, la cui etichetta finiva dentro l'attributo dello snippet, e tradotti i testi admin rimasti fissi (snippet dell'editor, selettore della pagina profilo, messaggio di avanzamento della rigenerazione).

## 2.3.2

- `/llms.txt` e `/llms-full.txt` escono solo da risposte dinamiche con `Content-Type: text/plain; charset=UTF-8`: i web server che servono i file statici senza charset non rovinano più gli accenti. All'aggiornamento i file statici delle versioni precedenti vengono rimossi solo se coincidono ancora con l'hash salvato dal plugin; un file di altri resta intatto e viene segnalato nell'admin. Il corpus completo ora risiede in `uploads/sernicola-labs-ai-friendly/corpus`, fuori dalla radice pubblica.
- Corretto l'incollaggio delle parole in corrispondenza di `<br>` e della chiusura dei blocchi nel convertitore HTML → Markdown (titoli, liste, link, tabelle) e nella generazione di descrizioni, estratti e testo dei prodotti WooCommerce.
- Con WPML o Polylang le sezioni di `llms.txt` e gli indici degli archivi Markdown elencano solo i contenuti della lingua attiva; la home di ogni lingua usa il proprio `index.html.md` e il proprio URL nel frontmatter e nell'intestazione `Link: canonical`.
- Aggiunto `wpml-config.xml` per registrare i testi traducibili del plugin in WPML String Translation.
- Le pagine Elementor, compresi i widget atomici di Elementor 4, vengono lette dall'HTML renderizzato per conservare titoli, link e pulsanti.

## 2.3.1

- Conservate le virgole presenti negli URL `sameAs` configurati per l'identità e le entità collegate.
- Migliorate le descrizioni ricavate dal contenuto: eliminati i titoli e i link di ritorno iniziali e il troncamento con puntini di sospensione.

## 2.3.0

- Rigenerazione completa persistente a blocchi, batch configurabili da 1 contenuto e tempi separati per query, generazione, pulizia e sincronizzazione dell'indice.
- Aggiornamento delle versioni Markdown e della cache quando cambia il nome visualizzato di un autore.
- Corpus opzionale `/llms-full.txt` pubblicato atomicamente dopo la rigenerazione completa; entità HTML decodificate nell'indice breve.
- Schema Service coordinato con Rank Math e Yoast SEO, Place e fondatori migliorati, FAQ Advanced Accordion e adattatori generici per tipi pagina, Organization, Article, FAQ ACF e traduzioni dei nodi globali.

## 2.2.2

- Pubblicato `llms.txt` come file statico nel document root per evitare l'avvio di PHP sulle richieste; la rotta dinamica resta disponibile quando il file non è presente.
- Aggiornato atomicamente il file statico solo quando il contenuto cambia e sincronizzato dopo salvataggi, cambi di stato, impostazioni, ripristino snapshot e rigenerazioni.
- Preservati i file `llms.txt` preesistenti o modificati esternamente; segnalati nell'admin i conflitti e gli errori di scrittura, e rimossi alla disinstallazione solo i file ancora riconosciuti come generati dal plugin.

## 2.2.0

- Corretto il salvataggio della pagina impostazioni: dalla 2.1.1 il pulsante «Salva impostazioni» non veniva riconosciuto e le modifiche andavano perse.
- Aggiunto lo schema automatico per tipo di contenuto: ogni post type può generare `Event`, `Course` o `Service` leggendo date, luogo, prezzo e altri campi da meta, ACF, tassonomie o valori fissi (`meta:`, `acf:`, `tax:`, `text:`), con suggerimento delle chiavi disponibili nell'interfaccia.
- Il metabox del singolo contenuto mostra i valori ricavati automaticamente, permette di sovrascriverli, aggiunge modalità di partecipazione e prezzo e consente di disattivare lo schema automatico per quel contenuto.
- Gli `Event` includono `eventStatus`, `eventAttendanceMode`, luogo fisico o `VirtualLocation`, `offers` e `isAccessibleForFree`; un `Event` senza data di inizio non viene più pubblicato. I `Course` con date generano `hasCourseInstance`.
- Riconosciuti i formati data più comuni (ISO 8601, `Ymd` di ACF, timestamp Unix, gg/mm/aaaa con o senza orario) e i prezzi scritti a mano («€ 1.200,50», «Gratuito»).
- Aggiunte le entità collegate: testate (`Periodical`, `Newspaper`), collane, podcast, siti, cicli di eventi (`EventSeries`), brand e società del gruppo, collegate all'organizzazione come `publisher`, `organizer`, `brand` o `subOrganization`, con ISSN/ISBN e `sameAs`.
- Aggiunti al catalogo servizi l'indicazione IVA inclusa/esclusa e la periodicità mensile o annuale, emesse come `UnitPriceSpecification`; i prezzi vengono normalizzati nel formato Schema.org.
- Gli orari dei contatti scritti come «Lu-Ve 09:00-13:00, 14:00-18:00» vengono convertiti in `OpeningHoursSpecification` strutturate.
- In modalità Yoast i nodi del contenuto puntano alla `WebPage` di Yoast, che usa il permalink come `@id`.
- `llms.txt` e il frontmatter dei file `.md` riportano data, luogo e prezzo di eventi e corsi.
- Aggiunto il completamento dello schema `Product` di WooCommerce per le schede commerciante di Google: brand predefinito o letto dal prodotto (es. `tax:product_brand`), regole di spedizione per paese con soglia di gratuità e tempi di preparazione/consegna (`OfferShippingDetails`), politica di reso (`MerchantReturnPolicy`) e `validFrom` del prezzo. Funziona con i dati strutturati di WooCommerce, Yoast WooCommerce SEO e Rank Math e non sovrascrive valori già presenti; la sezione compare solo con WooCommerce attivo.
- Nuovi filtri: `saifr_woo_schema_enabled`, `saifr_woo_product_markup`, `saifr_schema_type_rule`, `saifr_schema_mapped_value`, `saifr_schema_parse_datetime`, `saifr_schema_related_entity_types`, `saifr_schema_related_entity_node`, `saifr_schema_llms_facts`; `saifr_schema_content_node` riceve come quarto argomento i dati risolti.

## 2.1.1

- Sanificati immediatamente tutti i valori inviati dalle pagine admin e dalle azioni AJAX in base al tipo atteso, prima della validazione o del salvataggio.
- Aggiunta una sanificazione difensiva durante creazione, lettura, ripristino e migrazione degli snapshot `llms.txt`.

## 2.1.0

- Adottato il nome distintivo Sernicola Labs AI Friendly e il nuovo slug `sernicola-labs-ai-friendly`.
- Sostituiti dichiarazioni globali, opzioni, metadati, hook, azioni AJAX e asset con il prefisso univoco `saifr`.
- Risolti i percorsi dei file generati tramite `wp_upload_dir()` per supportare upload personalizzati e multisite.
- Aggiunta la migrazione automatica e non distruttiva di impostazioni, metadati personalizzati e snapshot dalle versioni con prefisso `ai_fr`, con disattivazione sicura del vecchio plugin e riepilogo temporaneo nella Content Hub fino a rigenerazione e rimozione completate.
- Allineati disinstallazione, documentazione e pacchetto di release alla nuova identità del plugin.

## 2.0.1

- Aggiunto nel footer della pagina amministrativa il credito di sviluppo a Sernicola Labs.
- Uniformate per riga le altezze delle card della Content Hub e allineate le azioni principali al bordo inferiore.
- Resa esplicitamente opt-in l'estrazione dei campi ACF, per evitare la pubblicazione involontaria di valori non visibili nel frontend.
- Rinominata la telemetria locale in registro attività, rimossi gli identificativi utente, documentata la privacy e aggiunta la pulizia completa alla disinstallazione.
- Allineata la dichiarazione GPLv3-or-later al file di licenza incluso e aggiunti i metadati per le traduzioni WordPress.
- Rimossi l'updater GitHub e l'header `Update URI` per la compatibilità con la directory ufficiale wordpress.org.
- Corrette le verifiche di sicurezza e compatibilità segnalate da Plugin Check e ripulito il pacchetto di distribuzione dai file di sviluppo.

## 2.0.0

- Corretto un errore critico nelle pagine singole quando il rilevamento automatico delle FAQ Breakdance era attivo: il guard di compatibilità non interrompe più l'inizializzazione di `SAIFR_FAQ_VERSION`.
- Rifinita l'intera UI admin con pulsanti indipendenti dallo schema colore WordPress, card neutre, moduli Schema bilanciati, media compatti e repeater responsive con stati vuoti espliciti
- Aggiunta la visibilita contestuale dei campi `Person` e `Organization`, preservando i valori non pertinenti senza alterarli
- Uniformata l'intera interfaccia AI Content Hub con un design system admin condiviso, card coerenti, focus accessibili, layout responsive e barra di salvataggio con stato delle modifiche
- Sostituito il wizard dimostrativo con una configurazione guidata in cinque passi basata sui dati reali del sito, con stato di sessione, riepilogo, salvataggio AJAX e prima generazione o validazione dinamica
- Trasformate le sezioni Rules e Automation in gruppi di card, mantenendo le tabelle solo per gli elenchi di dati
- Aggiunto il multi-typing reale di `Organization` tramite array `@type`, mantenendo la compatibilita con il campo storico
- Aggiunti `ContactPoint` ripetibili con telefono, email, lingue e orari di reparto
- Aggiunti sede fisica `Place`, coordinate `GeoCoordinates`, accesso con trasporto pubblico e `openingHoursSpecification`
- Aggiunte certificazioni `hasCertification` e coppie `identifier` / `PropertyValue` per RUNTS, REA, ATECO e altri registri
- Aggiunto un metabox per contenuto che genera nodi `Course`, `Event`, `Service` e `FAQPage` riusando i metadati WordPress
- Integrata la lettura automatica delle FAQ Breakdance, inclusi i Global Block, con cache invalidata alla modifica e fusione con le FAQ manuali; l'opzione appare solo quando Breakdance è attivo
- Riordinata la pagina Semantic Schema spostando la realizzazione del sito dopo i dati principali e il catalogo
- Ridisegnata la UI Semantic Schema con gerarchia visiva più netta, campi ripetibili etichettati e numerati, azioni coerenti e layout responsive
- Aggiunte sorgenti WordPress ripetibili per `OfferCatalog`: ID termine, `taxonomy:slug`, permalink di tassonomie, pagine e CPT risolvono automaticamente nome, URL e descrizione

## 1.9.2
- Aggiunti i campi modificabili per attribuire la realizzazione del sito a una persona o organizzazione tramite `creator` nel nodo JSON-LD `WebSite`
- Resi univoci i filename Markdown statici tramite post ID, evitando collisioni tra contenuti gerarchici o tradotti con lo stesso slug
- Rimossi automaticamente i file Markdown statici obsoleti, esclusi, rinominati o rimasti senza un contenuto valido
- Corretto l'output degli endpoint Markdown evitando la conversione di URL, blockquote e markup inline in entità HTML
- Rafforzato l'output JSON-LD standalone codificando i caratteri che potrebbero chiudere anticipatamente il tag `<script>`
- Spostati gli snapshot `llms.txt` fuori dai file pubblici nella directory `uploads`, con migrazione nel database e pulizia della retention legacy
- Rimosso il dominio dell'installazione dallo `User-Agent` usato per controllare gli aggiornamenti GitHub
- Reso sicuro per UTF-8 il troncamento di excerpt e descrizioni Markdown tramite le funzioni native di WordPress

## 1.9.1
- Resi neutri e riutilizzabili i placeholder dei campi societari nella sezione Schema

## 1.9.0
- Aggiunti dati societari opzionali per `Organization`: ragione sociale, partita IVA, codice fiscale, LEI, `iso6523Code` e ticker
- Aggiunti logo aziendale dedicato, indirizzo `PostalAddress` e contatto pubblico `ContactPoint`
- Aggiunti fondatori configurabili con ruolo opzionale, per evitare incarichi non verificati o non aggiornati
- Corretto il riconoscimento delle versioni GitHub per tag con prefissi come `v1.9.0` e `v.1.9.0`
- Aggiunte diagnostiche per release GitHub non raggiungibile o priva dello ZIP installabile
- Aggiunta GitHub Action di release per allegare sempre `sernicola-labs-ai-friendly.zip` con cartella radice interna `sernicola-labs-ai-friendly/`

## 1.8.3
- Fix pulsante "Aggiungi servizio" nel repeater del catalogo servizi Schema
- Bump versione asset admin per evitare cache del JavaScript precedente

## 1.8.2
- Aggiunto link "GitHub" nel listato plugin di WordPress accanto ad "Impostazioni"
- Nome pubblico semplificato in "AI Friendly" e descrizione aggiornata per includere llms.txt, Markdown e Semantic Schema JSON-LD
- Aggiunto link rapido a Schema Markup Validator nella sezione Schema
- Aggiunti campi Semantic Schema per contesto business `Organization`: tipo aggiuntivo, slogan, fondazione, aree servite e catalogo servizi `OfferCatalog`
- Sostituito il campo JSON del catalogo servizi con campi ripetibili per creare offerte senza scrivere JSON manuale
- Aggiunta diagnostica per catalogo servizi JSON non valido

## 1.8.1
- Updater GitHub per repository pubblico con `Update URI`, controllo release latest e supporto update nativo WordPress
- Scheda dei dettagli della versione collegata alle GitHub Releases tramite `plugins_api`

## 1.8.0
- Nuovo modulo Semantic Schema JSON-LD con identità `Person`/`Organization`, `sameAs`, `knowsAbout`, lingue, immagine, licenza e pagina `ProfilePage`
- Modalità di compatibilità dello schema: auto, standalone, estensione Yoast, estensione Rank Math
- Fallback standalone con grafo minimo `WebSite`, entità principale e `WebPage` per singoli contenuti
- Nuova sezione admin "Schema" e card Overview con provider SEO rilevato/output effettivo
- UI sezione Schema riorganizzata in card compatte con status, campi raggruppati e controlli immagine più chiari
- Diagnostica Semantic Schema per nome entità, profili `sameAs` e fallback della modalità
- Merge dei nodi JSON-LD AI Friendly nei nodi Yoast/Rank Math esistenti con lo stesso `@id`, evitando duplicati `Person`/`Organization`
- Pulizia JSON-LD: deduplica URL `sameAs`, rimozione `jobTitle` da `Organization` e rimozione dimensioni immagine vuote

## 1.7.1
- Fix URL e serving della homepage in formato `.md` tramite `/index.html.md`
- Hardening `llms.txt` contro cache proxy vuote/stale con header no-cache e diagnostica lunghezza
- Fix output `llms.txt` con body raw `text/plain` e `Content-Length` esplicito
- UI admin: notice "Impostazioni salvate" riposizionata e rifinita come toast chiudibile
- UI admin: azione "Riapri Wizard" spostata nella barra di navigazione

## 1.7.0
- Estrazione contenuti più robusta per builder/ACF con selezione a punteggio tra candidati (`builder`, `rendered`, `the_content`, `fallback`) e debug esteso in `?debug=1`
- Merge deduplicato migliorato (`builder_merged`) per recuperare testo distribuito tra ACF/builder/WooCommerce ed evitare duplicati quasi-identici
- Supporto WooCommerce prodotti: descrizione breve, descrizione e attributi visibili valorizzati inclusi nell'estrazione
- Fix multilingua WPML/Polylang:
  - risoluzione `.md` allineata alla traduzione con permalink corrispondente alla path richiesta
  - generazione markdown in contesto lingua del post (anche per rigenerazioni statiche)
  - trace debug della risoluzione lingua/permalink
- Fix collisione file statici `.md` tra traduzioni con stesso slug (filename statico ora include `post_id`) con cleanup legacy sicuro del vecchio file condiviso
- Output `.md` servito come markdown raw (rimozione `esc_html()` sull'intero payload) per evitare entità HTML indesiderate
- Diagnostica `robots.txt` migliorata:
  - rilevazione reale di `Disallow: /` per `User-agent:*`
  - warning soft per restrizioni parziali senza falso positivo "blocca tutto il sito"
- UI admin:
  - severità visiva per warning/error diagnostici (`Critico`, `Attenzione`, `Info`)
  - stato/progresso rigenerazione visibile in Overview e sezione Markdown con pulsanti disabilitati durante il run

## 1.6.4
- Compliance hardening per Plugin Check / WordPress Coding Standards
- Protezione accesso diretto nel file principale plugin (`ABSPATH` guard)
- Miglioramenti i18n su stringhe scheduler con placeholders e commento translators
- Pulizia warning su query preparate e metadata eventi admin
- Allineamento metadati release (`readme.txt`, versioni interne)

## 1.6.3
- Fix robustezza serving `.md` per CPT pubblici con resolver URL più affidabile
- Supporto archivio CPT in Markdown (es. `/podcast.md`) quando `has_archive` è attivo
- Estrazione contenuti migliorata per contenuti ACF (inclusi repeater/flexible content)
- Filtro anti-rumore su metadati media ACF (slug file, mime, status, timestamp tecnici)
- Gestione versioni statiche vuote/BOM: non vengono servite come output valido
- Hardening output HTTP su `.md` con no-cache e header diagnostici:
  - `X-AI-Friendly-Source`
  - `X-AI-Friendly-Version`
  - `X-AI-Friendly-MD-Length`
  - `X-AI-Friendly-Debug-Requested`
  - `X-AI-Friendly-Debug-Admin`
- Invalidation cache estesa a chiavi meta ACF
- Aggiornata label versione in pagina opzioni da valore hardcoded a costante plugin

## 1.6.2
- Editor llms con syntax highlighting via CodeMirror (core WordPress)
- Diff snapshot completo line-by-line affiancato con numerazione righe
- Paginazione tabella contenuti in Content Manager
- Notifiche errori rigenerazione: admin notice e email configurabile
- Diagnostica sitemap/robots estesa in Overview

## 1.6.1
- Wizard iniziale a 3 step: tipo sito, inclusioni iniziali, generazione bozza llms
- Diff snapshot llms a due colonne con confronto di 2 snapshot selezionati
- Validazione link markdown in preview live
- Note automatiche snapshot con delta linee/token rispetto allo snapshot precedente
- Nuovo endpoint AJAX: `saifr_compare_llms_snapshots`

## 1.6.0
- Nuova UI admin "AI Content Hub" con macro-sezioni: Overview, Content, Rules, Automation
- Dashboard overview con stato llms.txt, stato Markdown Pack e warning diagnostici
- Nuovi endpoint AJAX: overview stats, content items, toggle exclusion, timeline, diagnostics, preview, snapshot, restore, simulation
- Telemetry eventi su option `saifr_event_log` (ring buffer max 200)
- Snapshot llms memorizzati nella directory upload del sito
- Refactor `admin/settings-page.php` con asset separati CSS/JS

## 1.5.2
- Header HTTP `Link` canonical per le versioni .md (non sovrascrive altri Link header)
- `X-Robots-Tag` aggiornato a `noindex, follow`
- Nuovo filtro `saifr_md_canonical_url` per override del canonical

## 1.5.1
- Fix TypeError in meta cache invalidation (deleted_post_meta array)
- Cache invalidation: meta hooks + filters
- Filename whitelist per file .md statici
- Access checks per .md/llms.txt con filtro per regole custom

## 1.5.0
- Controllo granulare inclusioni/esclusioni (categorie, CPT, template, pattern URL, noindex)
- Pannello admin con tab organizzati
- Salvataggio versioni MD statiche su disco
- Scheduler per rigenerazione automatica (cron, on-save, checksum)

## 1.4.0
- Frontmatter YAML con metadati
- Normalizzazione heading (H1 unico)
- Rimozione shortcode intelligente
- Pulizia HTML avanzata
- Filtro immagini senza alt text

## 1.3.0
- Supporto page builder (Elementor, Breakdance, YOOtheme, ecc.)
- Metabox per esclusione singoli contenuti
- Pagina opzioni admin
