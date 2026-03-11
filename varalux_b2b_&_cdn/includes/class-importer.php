<?php
/**
 * Importatore prodotti da file XLSX/CSV.
 * Legge i file XLSX con ZipArchive + SimpleXML (nessuna dipendenza esterna).
 * Mappa le colonne del file ai campi WooCommerce e ai campi personalizzati Varalux.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Varalux_Importer {

    private static $instance = null;

    // Mappa colonne XLSX -> meta keys
    private $colonne_map = array(
        'INDICE'        => '_varalux_indice',
        'Cod.'          => '_sku',
        'Titolo'        => '_titolo',
        'Descrizione'   => '_descrizione',
        'Fornitore'     => '_varalux_fornitore',
        'Cod. a barre'  => '_varalux_cod_barre',
        'Categoria'     => '_categoria',
        'IMBALLO'       => '_varalux_imballo',
        'SOTTOIMBALLO'  => '_varalux_sottoimballo',
        'Prezzo'        => '_prezzo',
        'Link Immagine' => '_immagine',
        'e-commerce'    => '_varalux_ecommerce',
        'Listino 1'     => '_varalux_listino_1',
        'Listino 2'     => '_varalux_listino_2',
        'Listino 3'     => '_varalux_listino_3',
    );

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu', array( $this, 'aggiungi_pagina_import' ) );
        add_action( 'wp_ajax_varalux_import_file', array( $this, 'gestisci_import' ) );
    }

    public function aggiungi_pagina_import() {
        add_submenu_page(
            'woocommerce',
            'Importa Prodotti XLSX',
            'Importa XLSX',
            'manage_woocommerce',
            'varalux-import',
            array( $this, 'mostra_pagina_import' )
        );
    }

    // =========================================================================
    // PAGINA DI IMPORT IN ADMIN
    // =========================================================================

    public function mostra_pagina_import() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( 'Permessi insufficienti.' );
        }
        ?>
        <div class="wrap">
            <h1>Importa Prodotti da XLSX / CSV</h1>
            <p>Carica un file <strong>.xlsx</strong> o <strong>.csv</strong> con le colonne:
                INDICE, Cod., Titolo, Descrizione, Fornitore, Cod. a barre, Categoria, IMBALLO, SOTTOIMBALLO, Prezzo, Link Immagine, e-commerce, Listino 1, Listino 2, Listino 3</p>

            <form id="varalux-import-form" enctype="multipart/form-data">
                <?php wp_nonce_field( 'varalux_import', 'varalux_import_nonce' ); ?>

                <table class="form-table">
                    <tr>
                        <th><label for="varalux_file">File XLSX o CSV</label></th>
                        <td>
                            <input type="file" id="varalux_file" name="varalux_file"
                                   accept=".xlsx,.csv,.xls" required />
                        </td>
                    </tr>
                    <tr>
                        <th>Modalita acquisto predefinita</th>
                        <td>
                            <select name="varalux_modalita_default" id="varalux_modalita_default">
                                <option value="entrambi">Imballo e sottoimballo</option>
                                <option value="imballo">Solo per imballo</option>
                                <option value="sottoimballo">Solo per sottoimballo</option>
                                <option value="singolo">Singolo pezzo</option>
                            </select>
                            <p class="description">Modalita di acquisto applicata ai prodotti importati</p>
                        </td>
                    </tr>
                    <tr>
                        <th>Aggiornamento prodotti esistenti</th>
                        <td>
                            <label>
                                <input type="checkbox" name="varalux_update_existing" value="1" checked />
                                Aggiorna i prodotti esistenti (in base al codice/SKU)
                            </label>
                        </td>
                    </tr>
                </table>

                <p class="submit">
                    <button type="submit" class="button button-primary" id="varalux-import-btn">
                        Avvia importazione
                    </button>
                </p>
            </form>

            <div id="varalux-import-progress" style="display:none;">
                <h3>Importazione in corso...</h3>
                <div style="background:#f0f0f0;border-radius:4px;overflow:hidden;height:24px;margin-bottom:10px;">
                    <div id="varalux-progress-bar"
                         style="background:#0073aa;height:100%;width:0%;transition:width 0.3s;"></div>
                </div>
                <p id="varalux-progress-text">Preparazione...</p>
            </div>

            <div id="varalux-import-result" style="display:none;">
                <h3>Risultato importazione</h3>
                <div id="varalux-result-content"></div>
            </div>

            <div id="varalux-import-log" style="display:none;margin-top:20px;">
                <h3>Log dettagliato</h3>
                <textarea id="varalux-log-area" rows="15" style="width:100%;font-family:monospace;font-size:12px;"
                          readonly></textarea>
            </div>
        </div>

        <script type="text/javascript">
        (function() {
            var form = document.getElementById('varalux-import-form');
            var btn = document.getElementById('varalux-import-btn');
            var progress = document.getElementById('varalux-import-progress');
            var progressBar = document.getElementById('varalux-progress-bar');
            var progressText = document.getElementById('varalux-progress-text');
            var resultDiv = document.getElementById('varalux-import-result');
            var resultContent = document.getElementById('varalux-result-content');
            var logDiv = document.getElementById('varalux-import-log');
            var logArea = document.getElementById('varalux-log-area');

            form.addEventListener('submit', function(e) {
                e.preventDefault();
                var formData = new FormData(form);
                formData.append('action', 'varalux_import_file');

                btn.disabled = true;
                progress.style.display = 'block';
                resultDiv.style.display = 'none';
                logDiv.style.display = 'none';
                progressBar.style.width = '10%';
                progressText.textContent = 'Caricamento file...';

                fetch(ajaxurl, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    progressBar.style.width = '100%';
                    progress.style.display = 'none';
                    resultDiv.style.display = 'block';

                    if (data.success) {
                        var d = data.data;
                        resultContent.innerHTML =
                            '<div class="notice notice-success"><p>' +
                            '<strong>Importazione completata!</strong><br>' +
                            'Prodotti creati: <strong>' + d.creati + '</strong><br>' +
                            'Prodotti aggiornati: <strong>' + d.aggiornati + '</strong><br>' +
                            'Righe saltate: <strong>' + d.saltati + '</strong><br>' +
                            'Errori: <strong>' + d.errori + '</strong>' +
                            '</p></div>';
                        if (d.log && d.log.length > 0) {
                            logDiv.style.display = 'block';
                            logArea.value = d.log.join("\n");
                        }
                    } else {
                        resultContent.innerHTML =
                            '<div class="notice notice-error"><p>' +
                            '<strong>Errore:</strong> ' + (data.data || 'Errore sconosciuto') +
                            '</p></div>';
                    }
                    btn.disabled = false;
                })
                .catch(function(err) {
                    progress.style.display = 'none';
                    resultDiv.style.display = 'block';
                    resultContent.innerHTML =
                        '<div class="notice notice-error"><p>Errore di connessione: ' + err.message + '</p></div>';
                    btn.disabled = false;
                });
            });
        })();
        </script>
        <?php
    }

    // =========================================================================
    // GESTIONE IMPORT AJAX
    // =========================================================================

    public function gestisci_import() {
        check_ajax_referer( 'varalux_import', 'varalux_import_nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( 'Permessi insufficienti.' );
        }

        if ( empty( $_FILES['varalux_file'] ) || $_FILES['varalux_file']['error'] !== UPLOAD_ERR_OK ) {
            wp_send_json_error( 'Nessun file caricato o errore nel caricamento.' );
        }

        $file = $_FILES['varalux_file'];
        $ext  = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );

        if ( ! in_array( $ext, array( 'xlsx', 'csv', 'xls' ), true ) ) {
            wp_send_json_error( 'Formato file non supportato. Usa .xlsx o .csv' );
        }

        $modalita_default  = isset( $_POST['varalux_modalita_default'] )
            ? sanitize_text_field( $_POST['varalux_modalita_default'] ) : 'entrambi';
        $update_existing   = ! empty( $_POST['varalux_update_existing'] );

        $righe = array();
        $log   = array();

        if ( $ext === 'csv' ) {
            $righe = $this->leggi_csv( $file['tmp_name'], $log );
        } else {
            $righe = $this->leggi_xlsx( $file['tmp_name'], $log );
        }

        if ( empty( $righe ) ) {
            wp_send_json_error( 'Nessuna riga valida trovata nel file.' );
        }

        $log[] = 'Trovate ' . count( $righe ) . ' righe nel file.';

        $risultato = $this->importa_prodotti( $righe, $modalita_default, $update_existing, $log );

        wp_send_json_success( array(
            'creati'     => $risultato['creati'],
            'aggiornati' => $risultato['aggiornati'],
            'saltati'    => $risultato['saltati'],
            'errori'     => $risultato['errori'],
            'log'        => $log,
        ) );
    }

    // =========================================================================
    // LETTURA FILE CSV
    // =========================================================================

    private function leggi_csv( $filepath, &$log ) {
        $righe  = array();
        $handle = fopen( $filepath, 'r' );
        if ( ! $handle ) {
            $log[] = 'ERRORE: impossibile aprire il file CSV.';
            return $righe;
        }

        $intestazioni = fgetcsv( $handle );
        if ( ! $intestazioni ) {
            $log[] = 'ERRORE: intestazioni non trovate nel CSV.';
            fclose( $handle );
            return $righe;
        }

        $intestazioni = array_map( 'trim', $intestazioni );
        $log[] = 'Colonne CSV: ' . implode( ', ', $intestazioni );

        $num_riga = 1;
        while ( ( $riga = fgetcsv( $handle ) ) !== false ) {
            $num_riga++;
            if ( count( $riga ) < count( $intestazioni ) ) {
                $riga = array_pad( $riga, count( $intestazioni ), '' );
            }
            $dati = array();
            foreach ( $intestazioni as $i => $col ) {
                $dati[ $col ] = isset( $riga[ $i ] ) ? trim( $riga[ $i ] ) : '';
            }
            $righe[] = $dati;
        }
        fclose( $handle );
        return $righe;
    }

    // =========================================================================
    // LETTURA FILE XLSX (senza librerie esterne)
    // =========================================================================

    private function leggi_xlsx( $filepath, &$log ) {
        $righe = array();

        if ( ! class_exists( 'ZipArchive' ) ) {
            $log[] = 'ERRORE: estensione ZipArchive non disponibile sul server. Usa un file CSV.';
            return $righe;
        }

        $zip = new ZipArchive();
        if ( $zip->open( $filepath ) !== true ) {
            $log[] = 'ERRORE: impossibile aprire il file XLSX.';
            return $righe;
        }

        // Leggi le stringhe condivise (shared strings)
        $shared_strings = array();
        $ss_xml = $zip->getFromName( 'xl/sharedStrings.xml' );
        if ( $ss_xml ) {
            $ss = simplexml_load_string( $ss_xml );
            if ( $ss ) {
                foreach ( $ss->si as $si ) {
                    $testo = '';
                    if ( isset( $si->t ) ) {
                        $testo = (string) $si->t;
                    } elseif ( isset( $si->r ) ) {
                        foreach ( $si->r as $r ) {
                            $testo .= (string) $r->t;
                        }
                    }
                    $shared_strings[] = $testo;
                }
            }
        }

        // Leggi il primo foglio
        $sheet_xml = $zip->getFromName( 'xl/worksheets/sheet1.xml' );
        if ( ! $sheet_xml ) {
            $log[] = 'ERRORE: foglio sheet1.xml non trovato nel file XLSX.';
            $zip->close();
            return $righe;
        }

        $sheet = simplexml_load_string( $sheet_xml );
        if ( ! $sheet ) {
            $log[] = 'ERRORE: impossibile leggere il foglio XLSX.';
            $zip->close();
            return $righe;
        }

        $tutte_righe = array();
        foreach ( $sheet->sheetData->row as $row ) {
            $riga_dati = array();
            foreach ( $row->c as $cell ) {
                $col_ref = $this->xlsx_col_index( (string) $cell['r'] );
                $valore  = '';

                $tipo = isset( $cell['t'] ) ? (string) $cell['t'] : '';
                if ( $tipo === 's' && isset( $cell->v ) ) {
                    $idx = intval( (string) $cell->v );
                    $valore = isset( $shared_strings[ $idx ] ) ? $shared_strings[ $idx ] : '';
                } elseif ( isset( $cell->v ) ) {
                    $valore = (string) $cell->v;
                } elseif ( $tipo === 'inlineStr' && isset( $cell->is->t ) ) {
                    $valore = (string) $cell->is->t;
                }

                $riga_dati[ $col_ref ] = $valore;
            }
            $tutte_righe[] = $riga_dati;
        }

        $zip->close();

        if ( empty( $tutte_righe ) ) {
            return $righe;
        }

        // La prima riga contiene le intestazioni
        $intestazioni_raw = array_shift( $tutte_righe );
        $intestazioni = array();
        $max_col = 0;
        foreach ( $intestazioni_raw as $col_idx => $nome ) {
            $intestazioni[ $col_idx ] = trim( $nome );
            if ( $col_idx > $max_col ) {
                $max_col = $col_idx;
            }
        }

        $log[] = 'Colonne XLSX: ' . implode( ', ', $intestazioni );

        foreach ( $tutte_righe as $riga_raw ) {
            $dati = array();
            foreach ( $intestazioni as $col_idx => $col_nome ) {
                $dati[ $col_nome ] = isset( $riga_raw[ $col_idx ] ) ? trim( $riga_raw[ $col_idx ] ) : '';
            }
            $righe[] = $dati;
        }

        return $righe;
    }

    /**
     * Converte un riferimento cella XLSX (es. "A1", "BC12") nell'indice numerico della colonna.
     */
    private function xlsx_col_index( $cell_ref ) {
        $lettere = preg_replace( '/[0-9]/', '', $cell_ref );
        $index   = 0;
        $len     = strlen( $lettere );
        for ( $i = 0; $i < $len; $i++ ) {
            $index = $index * 26 + ( ord( strtoupper( $lettere[ $i ] ) ) - ord( 'A' ) + 1 );
        }
        return $index - 1;
    }

    // =========================================================================
    // IMPORTAZIONE PRODOTTI
    // =========================================================================

    private function importa_prodotti( $righe, $modalita_default, $update_existing, &$log ) {
        $creati     = 0;
        $aggiornati = 0;
        $saltati    = 0;
        $errori     = 0;

        foreach ( $righe as $idx => $riga ) {
            $num = $idx + 2; // +2 perche la riga 1 e l'intestazione e partiamo da 0

            $codice = $this->ottieni_campo( $riga, 'Cod.' );
            $titolo = $this->ottieni_campo( $riga, 'Titolo' );

            // Salta righe senza codice o titolo
            if ( empty( $codice ) && empty( $titolo ) ) {
                $log[] = "Riga {$num}: saltata (nessun codice o titolo)";
                $saltati++;
                continue;
            }

            // Flag e-commerce: salta prodotti con "No"
            $ecommerce = strtolower( $this->ottieni_campo( $riga, 'e-commerce' ) );
            $mostra_ecommerce = ( $ecommerce !== 'no' );

            // Cerca prodotto esistente per SKU
            $product_id = 0;
            if ( ! empty( $codice ) ) {
                $product_id = wc_get_product_id_by_sku( $codice );
            }

            try {
                if ( $product_id && $update_existing ) {
                    $product = wc_get_product( $product_id );
                    if ( ! $product ) {
                        $log[] = "Riga {$num}: prodotto con SKU {$codice} non trovato (ID {$product_id}), creazione nuovo";
                        $product = new WC_Product_Simple();
                    } else {
                        $log[] = "Riga {$num}: aggiornamento prodotto SKU {$codice} (ID {$product_id})";
                    }
                } elseif ( $product_id && ! $update_existing ) {
                    $log[] = "Riga {$num}: SKU {$codice} gia esistente, saltato";
                    $saltati++;
                    continue;
                } else {
                    $product = new WC_Product_Simple();
                    $log[] = "Riga {$num}: creazione nuovo prodotto SKU {$codice}";
                }

                // Dati base prodotto
                if ( ! empty( $titolo ) ) {
                    $product->set_name( sanitize_text_field( $titolo ) );
                }
                if ( ! empty( $codice ) ) {
                    $product->set_sku( sanitize_text_field( $codice ) );
                }

                $descrizione = $this->ottieni_campo( $riga, 'Descrizione' );
                if ( ! empty( $descrizione ) ) {
                    $product->set_description( sanitize_textarea_field( $descrizione ) );
                }

                // Prezzo
                $prezzo = $this->ottieni_campo( $riga, 'Prezzo' );
                if ( ! empty( $prezzo ) ) {
                    $prezzo_pulito = str_replace( ',', '.', $prezzo );
                    $prezzo_pulito = preg_replace( '/[^0-9.]/', '', $prezzo_pulito );
                    if ( is_numeric( $prezzo_pulito ) ) {
                        $product->set_regular_price( $prezzo_pulito );
                    }
                }

                // Categoria
                $categoria = $this->ottieni_campo( $riga, 'Categoria' );
                if ( ! empty( $categoria ) ) {
                    $cat_ids = $this->ottieni_o_crea_categoria( sanitize_text_field( $categoria ) );
                    $product->set_category_ids( $cat_ids );
                }

                // Visibilita in base al flag e-commerce
                if ( ! $mostra_ecommerce ) {
                    $product->set_catalog_visibility( 'hidden' );
                    $product->set_status( 'draft' );
                } else {
                    $product->set_status( 'publish' );
                    $product->set_catalog_visibility( 'visible' );
                }

                // Gestione stock
                $product->set_manage_stock( false );
                $product->set_stock_status( 'instock' );

                // Indice per ordinamento (usato come menu_order)
                $indice = $this->ottieni_campo( $riga, 'INDICE' );
                if ( ! empty( $indice ) ) {
                    $indice_num = intval( preg_replace( '/^0+/', '', $indice ) );
                    $product->set_menu_order( $indice_num );
                }

                // Salva il prodotto
                $product->save();
                $pid = $product->get_id();

                if ( ! $pid ) {
                    $log[] = "Riga {$num}: ERRORE nel salvataggio del prodotto";
                    $errori++;
                    continue;
                }

                // Salva i campi personalizzati Varalux
                $this->salva_meta_prodotto( $pid, $riga, $modalita_default );

                // Gestisci immagine CDN
                $immagine_url = $this->ottieni_campo( $riga, 'Link Immagine' );
                if ( ! empty( $immagine_url ) ) {
                    update_post_meta( $pid, Varalux_CDN_Images::META_KEY, esc_url( $immagine_url ) );
                }

                // Codice a barre
                $cod_barre = $this->ottieni_campo( $riga, 'Cod. a barre' );
                if ( ! empty( $cod_barre ) ) {
                    update_post_meta( $pid, Varalux_Custom_Fields::META_COD_BARRE, sanitize_text_field( $cod_barre ) );
                }

                if ( $product_id ) {
                    $aggiornati++;
                } else {
                    $creati++;
                }

            } catch ( Exception $e ) {
                $log[] = "Riga {$num}: ERRORE — " . $e->getMessage();
                $errori++;
            }
        }

        return array(
            'creati'     => $creati,
            'aggiornati' => $aggiornati,
            'saltati'    => $saltati,
            'errori'     => $errori,
        );
    }

    /**
     * Salva tutti i meta personalizzati Varalux per un prodotto.
     */
    private function salva_meta_prodotto( $product_id, $riga, $modalita_default ) {
        $indice = $this->ottieni_campo( $riga, 'INDICE' );
        if ( $indice !== '' ) {
            update_post_meta( $product_id, Varalux_Custom_Fields::META_INDICE, sanitize_text_field( $indice ) );
        }

        $fornitore = $this->ottieni_campo( $riga, 'Fornitore' );
        if ( ! empty( $fornitore ) ) {
            update_post_meta( $product_id, Varalux_Custom_Fields::META_FORNITORE, sanitize_text_field( $fornitore ) );
        }

        $imballo = $this->ottieni_campo( $riga, 'IMBALLO' );
        if ( $imballo !== '' ) {
            update_post_meta( $product_id, Varalux_Custom_Fields::META_IMBALLO, intval( $imballo ) );
        }

        $sottoimballo = $this->ottieni_campo( $riga, 'SOTTOIMBALLO' );
        $sotto_val = ( $sottoimballo !== '' ) ? intval( $sottoimballo ) : 0;
        update_post_meta( $product_id, Varalux_Custom_Fields::META_SOTTOIMBALLO, $sotto_val );

        // Determina la modalita di acquisto
        $imballo_val = intval( $imballo );
        if ( $imballo_val > 0 && $sotto_val > 0 ) {
            $modalita = 'entrambi';
        } elseif ( $imballo_val > 0 && $sotto_val <= 0 ) {
            $modalita = 'imballo';
        } elseif ( $sotto_val > 0 ) {
            $modalita = 'sottoimballo';
        } else {
            $modalita = $modalita_default;
        }
        update_post_meta( $product_id, Varalux_Custom_Fields::META_MODALITA_QTY, $modalita );

        $ecommerce = strtolower( $this->ottieni_campo( $riga, 'e-commerce' ) );
        $ecom_val = ( $ecommerce === 'no' ) ? 'no' : 'si';
        update_post_meta( $product_id, Varalux_Custom_Fields::META_ECOMMERCE, $ecom_val );

        $listino_1 = $this->ottieni_campo( $riga, 'Listino 1' );
        if ( $listino_1 !== '' ) {
            $listino_1 = str_replace( ',', '.', $listino_1 );
            $listino_1 = preg_replace( '/[^0-9.]/', '', $listino_1 );
            update_post_meta( $product_id, Varalux_Custom_Fields::META_LISTINO_1, $listino_1 );
        }

        $listino_2 = $this->ottieni_campo( $riga, 'Listino 2' );
        if ( $listino_2 !== '' ) {
            $listino_2 = str_replace( ',', '.', $listino_2 );
            $listino_2 = preg_replace( '/[^0-9.]/', '', $listino_2 );
            update_post_meta( $product_id, Varalux_Custom_Fields::META_LISTINO_2, $listino_2 );
        }

        $listino_3 = $this->ottieni_campo( $riga, 'Listino 3' );
        if ( $listino_3 !== '' ) {
            $listino_3 = str_replace( ',', '.', $listino_3 );
            $listino_3 = preg_replace( '/[^0-9.]/', '', $listino_3 );
            update_post_meta( $product_id, Varalux_Custom_Fields::META_LISTINO_3, $listino_3 );
        }
    }

    /**
     * Cerca o crea una categoria WooCommerce per nome.
     */
    private function ottieni_o_crea_categoria( $nome ) {
        $nome_pulito = trim( $nome );
        if ( empty( $nome_pulito ) ) {
            return array();
        }

        $term = get_term_by( 'name', $nome_pulito, 'product_cat' );
        if ( $term ) {
            return array( $term->term_id );
        }

        $result = wp_insert_term( $nome_pulito, 'product_cat' );
        if ( is_wp_error( $result ) ) {
            $term = get_term_by( 'slug', sanitize_title( $nome_pulito ), 'product_cat' );
            if ( $term ) {
                return array( $term->term_id );
            }
            return array();
        }

        return array( $result['term_id'] );
    }

    /**
     * Ottiene un campo dalla riga, gestendo nomi colonna con varianti.
     */
    private function ottieni_campo( $riga, $nome_colonna ) {
        if ( isset( $riga[ $nome_colonna ] ) ) {
            return $riga[ $nome_colonna ];
        }
        // Prova varianti senza accenti e case insensitive
        $nome_lower = strtolower( $nome_colonna );
        foreach ( $riga as $key => $val ) {
            if ( strtolower( trim( $key ) ) === $nome_lower ) {
                return $val;
            }
        }
        return '';
    }
}