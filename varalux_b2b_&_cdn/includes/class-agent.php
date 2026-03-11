<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Varalux_Agent {

    const ROLE_AGENT           = 'varalux_agent';
    const USER_META_AGENT      = '_varalux_is_agent';
    const ORDER_META_AGENT_ID  = '_varalux_agent_id';
    const ORDER_META_CLIENT_ID = '_varalux_agent_client_id';

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'init', array( $this, 'registra_ruolo_agente' ) );
        add_action( 'init', array( $this, 'registra_endpoint' ) );
        add_filter( 'woocommerce_account_menu_items', array( $this, 'menu_agente' ), 20, 1 );
        add_action( 'woocommerce_account_varalux-agente_endpoint', array( $this, 'render_pannello_agente' ) );

        add_action( 'show_user_profile', array( $this, 'mostra_campo_agente' ) );
        add_action( 'edit_user_profile', array( $this, 'mostra_campo_agente' ) );
        add_action( 'personal_options_update', array( $this, 'salva_campo_agente' ) );
        add_action( 'edit_user_profile_update', array( $this, 'salva_campo_agente' ) );

        add_filter( 'manage_users_columns', array( $this, 'colonna_agente' ) );
        add_filter( 'manage_users_custom_column', array( $this, 'mostra_colonna_agente' ), 10, 3 );

        add_action( 'wp_ajax_varalux_agent_create_order', array( $this, 'ajax_crea_ordine_agente' ) );
        add_action( 'wp_ajax_varalux_agent_search_clients', array( $this, 'ajax_cerca_clienti' ) );
        add_action( 'wp_ajax_varalux_agent_search_products', array( $this, 'ajax_cerca_prodotti' ) );

        add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'mostra_info_agente_admin' ), 20, 1 );
        add_action( 'add_meta_boxes', array( $this, 'metabox_agente' ) );
        add_action( 'wp_head', array( $this, 'stili_agente' ) );
    }

    public function registra_ruolo_agente() {
        if ( ! get_role( self::ROLE_AGENT ) ) {
            add_role( self::ROLE_AGENT, 'Agente Varalux', array(
                'read'         => true,
                'edit_posts'   => false,
                'delete_posts' => false,
            ) );
        }
    }

    public function registra_endpoint() {
        add_rewrite_endpoint( 'varalux-agente', EP_PAGES );
    }

    public static function utente_is_agente( $user_id = 0 ) {
        if ( ! $user_id ) {
            $user_id = get_current_user_id();
        }
        if ( ! $user_id ) {
            return false;
        }
        $user = get_userdata( $user_id );
        if ( $user && in_array( self::ROLE_AGENT, (array) $user->roles, true ) ) {
            return true;
        }
        return get_user_meta( $user_id, self::USER_META_AGENT, true ) === 'yes';
    }

    public function menu_agente( $items ) {
        if ( ! self::utente_is_agente() ) {
            return $items;
        }
        $new_items = array();
        foreach ( $items as $key => $label ) {
            $new_items[ $key ] = $label;
            if ( $key === 'varalux-ordini' || $key === 'orders' ) {
                $new_items['varalux-agente'] = 'Pannello Agente';
            }
        }
        return $new_items;
    }

    public function mostra_campo_agente( $user ) {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }
        $is_agent = get_user_meta( $user->ID, self::USER_META_AGENT, true );
        ?>
        <h3>Varalux Agente</h3>
        <table class="form-table">
            <tr>
                <th><label for="varalux_is_agent">Ruolo Agente</label></th>
                <td>
                    <label>
                        <input type="checkbox" name="varalux_is_agent" id="varalux_is_agent"
                               value="yes" <?php checked( $is_agent, 'yes' ); ?> />
                        Questo utente puo creare ordini per conto dei clienti
                    </label>
                </td>
            </tr>
        </table>
        <?php
    }

    public function salva_campo_agente( $user_id ) {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }
        $val = ! empty( $_POST['varalux_is_agent'] ) ? 'yes' : 'no';
        update_user_meta( $user_id, self::USER_META_AGENT, $val );

        $user = get_userdata( $user_id );
        if ( $val === 'yes' ) {
            if ( ! in_array( self::ROLE_AGENT, (array) $user->roles, true ) ) {
                $user->add_role( self::ROLE_AGENT );
            }
        } else {
            $user->remove_role( self::ROLE_AGENT );
        }
    }

    public function colonna_agente( $columns ) {
        $columns['varalux_agent'] = 'Agente';
        return $columns;
    }

    public function mostra_colonna_agente( $val, $column_name, $user_id ) {
        if ( $column_name !== 'varalux_agent' ) {
            return $val;
        }
        if ( self::utente_is_agente( $user_id ) ) {
            return '<span style="color:#0073aa;font-weight:600;">Agente</span>';
        }
        return '<span style="color:#999;">&mdash;</span>';
    }

    public function stili_agente() {
        if ( ! is_account_page() ) {
            return;
        }
        if ( ! self::utente_is_agente() ) {
            return;
        }
        ?>
        <style>
        .varalux-agent-panel {
            max-width: 100%;
        }
        .varalux-agent-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 2px solid #0073aa;
        }
        .varalux-agent-header h2 {
            font-size: 22px;
            font-weight: 700;
            color: #1f2937;
            margin: 0;
        }
        .varalux-agent-form {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
        }
        .varalux-agent-section {
            margin-bottom: 24px;
            padding-bottom: 20px;
            border-bottom: 1px solid #f3f4f6;
        }
        .varalux-agent-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        .varalux-agent-section h3 {
            font-size: 15px;
            font-weight: 700;
            color: #1f2937;
            margin: 0 0 14px 0;
        }
        .varalux-agent-field {
            margin-bottom: 12px;
        }
        .varalux-agent-field label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 5px;
        }
        .varalux-agent-field input,
        .varalux-agent-field select,
        .varalux-agent-field textarea {
            width: 100%;
            padding: 10px 14px;
            font-size: 14px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #f9fafb;
            box-sizing: border-box;
            transition: border-color 0.2s;
        }
        .varalux-agent-field input:focus,
        .varalux-agent-field select:focus,
        .varalux-agent-field textarea:focus {
            border-color: #0073aa;
            outline: none;
            background: #fff;
        }
        .varalux-search-results {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            max-height: 200px;
            overflow-y: auto;
            display: none;
            margin-top: 4px;
            background: #fff;
        }
        .varalux-search-results.active {
            display: block;
        }
        .varalux-search-item {
            padding: 10px 14px;
            cursor: pointer;
            font-size: 13px;
            border-bottom: 1px solid #f3f4f6;
            transition: background 0.1s;
        }
        .varalux-search-item:hover {
            background: #f0f9ff;
        }
        .varalux-search-item:last-child {
            border-bottom: none;
        }
        .varalux-product-list {
            margin-top: 12px;
        }
        .varalux-product-row {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            margin-bottom: 8px;
            flex-wrap: wrap;
        }
        .varalux-product-row .name {
            flex: 1;
            font-size: 14px;
            font-weight: 600;
            color: #1f2937;
            min-width: 120px;
        }
        .varalux-product-row input {
            width: 70px;
            padding: 6px 8px;
            font-size: 13px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            text-align: center;
        }
        .varalux-product-row .remove-product {
            color: #ef4444;
            cursor: pointer;
            font-size: 18px;
            font-weight: 700;
            border: none;
            background: none;
            padding: 0 4px;
        }
        .varalux-agent-submit {
            display: block;
            width: 100%;
            padding: 14px 24px;
            background: #0073aa;
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s;
            margin-top: 20px;
        }
        .varalux-agent-submit:hover {
            background: #005a87;
        }
        .varalux-agent-submit:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }
        .varalux-agent-msg {
            margin-top: 12px;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 14px;
            display: none;
        }
        .varalux-agent-msg.success {
            display: block;
            background: #dcfce7;
            color: #166534;
        }
        .varalux-agent-msg.error {
            display: block;
            background: #fee2e2;
            color: #991b1b;
        }
        .varalux-selected-client {
            display: none;
            padding: 10px 14px;
            background: #dbeafe;
            border-radius: 8px;
            margin-top: 8px;
            font-size: 14px;
            color: #1e40af;
        }
        .varalux-selected-client.active {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .varalux-selected-client .remove-client {
            color: #1e40af;
            cursor: pointer;
            font-weight: 700;
            font-size: 16px;
            border: none;
            background: none;
        }
        @media (max-width: 600px) {
            .varalux-agent-form {
                padding: 16px;
            }
            .varalux-product-row {
                flex-direction: column;
                align-items: stretch;
                gap: 8px;
            }
            .varalux-product-row input {
                width: 100%;
            }
        }
        </style>
        <?php
    }

    public function render_pannello_agente() {
        if ( ! self::utente_is_agente() ) {
            echo '<p>Non hai i permessi per accedere a questa sezione.</p>';
            return;
        }
        $ajax_url = admin_url( 'admin-ajax.php' );
        $nonce = wp_create_nonce( 'varalux_agent_action' );
        ?>
        <div class="varalux-agent-panel">
            <div class="varalux-agent-header">
                <h2>Crea Ordine per Cliente</h2>
            </div>
            <div class="varalux-agent-form" id="varalux-agent-form">
                <div class="varalux-agent-section">
                    <h3>1. Seleziona Cliente</h3>
                    <div class="varalux-agent-field">
                        <label>Cerca cliente (nome, email, azienda)</label>
                        <input type="text" id="varalux-client-search" placeholder="Digita per cercare..." autocomplete="off" />
                        <div class="varalux-search-results" id="varalux-client-results"></div>
                        <div class="varalux-selected-client" id="varalux-selected-client">
                            <span id="varalux-client-name"></span>
                            <button type="button" class="remove-client" id="varalux-remove-client">&times;</button>
                        </div>
                        <input type="hidden" id="varalux-client-id" value="" />
                    </div>
                </div>

                <div class="varalux-agent-section">
                    <h3>2. Aggiungi Prodotti</h3>
                    <div class="varalux-agent-field">
                        <label>Cerca prodotto (nome, SKU, codice)</label>
                        <input type="text" id="varalux-product-search" placeholder="Digita per cercare..." autocomplete="off" />
                        <div class="varalux-search-results" id="varalux-product-results"></div>
                    </div>
                    <div class="varalux-product-list" id="varalux-product-list"></div>
                </div>

                <div class="varalux-agent-section">
                    <h3>3. Note ordine</h3>
                    <div class="varalux-agent-field">
                        <textarea id="varalux-agent-order-note" rows="3" placeholder="Aggiungi eventuali note..."></textarea>
                    </div>
                </div>

                <button type="button" class="varalux-agent-submit" id="varalux-agent-submit">Crea Ordine</button>
                <div class="varalux-agent-msg" id="varalux-agent-msg"></div>
            </div>
        </div>

        <script>
        (function(){
            var ajaxUrl = '<?php echo esc_js( $ajax_url ); ?>';
            var nonce = '<?php echo esc_js( $nonce ); ?>';
            var clientSearch = document.getElementById('varalux-client-search');
            var clientResults = document.getElementById('varalux-client-results');
            var selectedClient = document.getElementById('varalux-selected-client');
            var clientNameEl = document.getElementById('varalux-client-name');
            var clientIdInput = document.getElementById('varalux-client-id');
            var removeClientBtn = document.getElementById('varalux-remove-client');
            var productSearch = document.getElementById('varalux-product-search');
            var productResults = document.getElementById('varalux-product-results');
            var productList = document.getElementById('varalux-product-list');
            var submitBtn = document.getElementById('varalux-agent-submit');
            var msgEl = document.getElementById('varalux-agent-msg');
            var products = [];
            var searchTimer;

            clientSearch.addEventListener('input', function(){
                clearTimeout(searchTimer);
                var q = clientSearch.value.trim();
                if (q.length < 2) { clientResults.classList.remove('active'); return; }
                searchTimer = setTimeout(function(){
                    var fd = new FormData();
                    fd.append('action', 'varalux_agent_search_clients');
                    fd.append('_wpnonce', nonce);
                    fd.append('q', q);
                    fetch(ajaxUrl, {method:'POST', body:fd, credentials:'same-origin'})
                    .then(function(r){return r.json();})
                    .then(function(data){
                        if (!data.success) return;
                        clientResults.innerHTML = '';
                        data.data.forEach(function(c){
                            var div = document.createElement('div');
                            div.className = 'varalux-search-item';
                            div.textContent = c.name + ' — ' + c.email;
                            if (c.company) div.textContent += ' (' + c.company + ')';
                            div.setAttribute('data-id', c.id);
                            div.setAttribute('data-name', c.name + ' — ' + c.email);
                            clientResults.appendChild(div);
                        });
                        clientResults.classList.toggle('active', data.data.length > 0);
                    });
                }, 400);
            });

            clientResults.addEventListener('click', function(e){
                var item = e.target.closest('.varalux-search-item');
                if (!item) return;
                clientIdInput.value = item.getAttribute('data-id');
                clientNameEl.textContent = item.getAttribute('data-name');
                selectedClient.classList.add('active');
                clientSearch.style.display = 'none';
                clientResults.classList.remove('active');
            });

            removeClientBtn.addEventListener('click', function(){
                clientIdInput.value = '';
                clientNameEl.textContent = '';
                selectedClient.classList.remove('active');
                clientSearch.style.display = '';
                clientSearch.value = '';
            });

            var productTimer;
            productSearch.addEventListener('input', function(){
                clearTimeout(productTimer);
                var q = productSearch.value.trim();
                if (q.length < 2) { productResults.classList.remove('active'); return; }
                productTimer = setTimeout(function(){
                    var fd = new FormData();
                    fd.append('action', 'varalux_agent_search_products');
                    fd.append('_wpnonce', nonce);
                    fd.append('q', q);
                    fetch(ajaxUrl, {method:'POST', body:fd, credentials:'same-origin'})
                    .then(function(r){return r.json();})
                    .then(function(data){
                        if (!data.success) return;
                        productResults.innerHTML = '';
                        data.data.forEach(function(p){
                            var div = document.createElement('div');
                            div.className = 'varalux-search-item';
                            div.textContent = p.name + (p.sku ? ' (SKU: '+p.sku+')' : '') + ' — ' + p.price_html;
                            div.setAttribute('data-id', p.id);
                            div.setAttribute('data-name', p.name);
                            div.setAttribute('data-price', p.price);
                            div.setAttribute('data-imballo', p.imballo || '1');
                            productResults.appendChild(div);
                        });
                        productResults.classList.toggle('active', data.data.length > 0);
                    });
                }, 400);
            });

            productResults.addEventListener('click', function(e){
                var item = e.target.closest('.varalux-search-item');
                if (!item) return;
                var pid = item.getAttribute('data-id');
                if (products.find(function(p){ return p.id === pid; })) return;
                var prod = {
                    id: pid,
                    name: item.getAttribute('data-name'),
                    price: item.getAttribute('data-price'),
                    imballo: parseInt(item.getAttribute('data-imballo')) || 1,
                    qty: parseInt(item.getAttribute('data-imballo')) || 1,
                };
                products.push(prod);
                renderProducts();
                productResults.classList.remove('active');
                productSearch.value = '';
            });

            function renderProducts() {
                productList.innerHTML = '';
                products.forEach(function(p, i){
                    var row = document.createElement('div');
                    row.className = 'varalux-product-row';
                    row.innerHTML = '<span class="name">' + p.name + '</span>' +
                        '<label style="font-size:12px;color:#6b7280;">Qty:</label>' +
                        '<input type="number" class="prod-qty" data-index="'+i+'" value="'+p.qty+'" min="1" step="'+p.imballo+'" />' +
                        '<label style="font-size:12px;color:#6b7280;">Prezzo:</label>' +
                        '<input type="text" class="prod-price" data-index="'+i+'" value="'+parseFloat(p.price).toFixed(2)+'" />' +
                        '<button type="button" class="remove-product" data-index="'+i+'">&times;</button>';
                    productList.appendChild(row);
                });
                productList.querySelectorAll('.prod-qty').forEach(function(inp){
                    inp.addEventListener('change', function(){
                        products[this.getAttribute('data-index')].qty = parseInt(this.value) || 1;
                    });
                });
                productList.querySelectorAll('.prod-price').forEach(function(inp){
                    inp.addEventListener('change', function(){
                        products[this.getAttribute('data-index')].price = this.value;
                    });
                });
                productList.querySelectorAll('.remove-product').forEach(function(btn){
                    btn.addEventListener('click', function(){
                        products.splice(parseInt(this.getAttribute('data-index')), 1);
                        renderProducts();
                    });
                });
            }

            submitBtn.addEventListener('click', function(){
                var clientId = clientIdInput.value;
                if (!clientId) { alert('Seleziona un cliente.'); return; }
                if (products.length === 0) { alert('Aggiungi almeno un prodotto.'); return; }
                submitBtn.disabled = true;
                submitBtn.textContent = 'Creazione in corso...';
                msgEl.className = 'varalux-agent-msg';
                msgEl.style.display = 'none';
                var noteEl = document.getElementById('varalux-agent-order-note');
                var fd = new FormData();
                fd.append('action', 'varalux_agent_create_order');
                fd.append('_wpnonce', nonce);
                fd.append('client_id', clientId);
                fd.append('note', noteEl ? noteEl.value : '');
                fd.append('products', JSON.stringify(products.map(function(p){
                    return { id: p.id, qty: p.qty, price: p.price };
                })));
                fetch(ajaxUrl, {method:'POST', body:fd, credentials:'same-origin'})
                .then(function(r){return r.json();})
                .then(function(data){
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Crea Ordine';
                    if (data.success) {
                        msgEl.className = 'varalux-agent-msg success';
                        msgEl.textContent = data.data.message;
                        msgEl.style.display = 'block';
                        products = [];
                        renderProducts();
                        clientIdInput.value = '';
                        clientNameEl.textContent = '';
                        selectedClient.classList.remove('active');
                        clientSearch.style.display = '';
                        clientSearch.value = '';
                        if (noteEl) noteEl.value = '';
                    } else {
                        msgEl.className = 'varalux-agent-msg error';
                        msgEl.textContent = data.data || 'Errore';
                        msgEl.style.display = 'block';
                    }
                })
                .catch(function(){
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Crea Ordine';
                    msgEl.className = 'varalux-agent-msg error';
                    msgEl.textContent = 'Errore di connessione';
                    msgEl.style.display = 'block';
                });
            });
        })();
        </script>
        <?php
    }

    public function ajax_cerca_clienti() {
        if ( ! wp_verify_nonce( $_POST['_wpnonce'], 'varalux_agent_action' ) ) {
            wp_send_json_error( 'Nonce non valido.' );
        }
        if ( ! self::utente_is_agente() && ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( 'Non autorizzato.' );
        }

        $q = sanitize_text_field( wp_unslash( $_POST['q'] ) );
        $users = get_users( array(
            'search'         => '*' . $q . '*',
            'search_columns' => array( 'user_login', 'user_email', 'user_nicename', 'display_name' ),
            'number'         => 10,
            'role__not_in'   => array( 'administrator' ),
        ) );

        $results = array();
        foreach ( $users as $user ) {
            $results[] = array(
                'id'      => $user->ID,
                'name'    => $user->display_name,
                'email'   => $user->user_email,
                'company' => get_user_meta( $user->ID, 'billing_company', true ),
            );
        }

        wp_send_json_success( $results );
    }

    public function ajax_cerca_prodotti() {
        if ( ! wp_verify_nonce( $_POST['_wpnonce'], 'varalux_agent_action' ) ) {
            wp_send_json_error( 'Nonce non valido.' );
        }
        if ( ! self::utente_is_agente() && ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( 'Non autorizzato.' );
        }

        $q = sanitize_text_field( wp_unslash( $_POST['q'] ) );
        $args = array(
            'status'  => 'publish',
            'limit'   => 10,
            's'       => $q,
            'orderby' => 'title',
            'order'   => 'ASC',
        );
        $products = wc_get_products( $args );
        $results = array();
        foreach ( $products as $product ) {
            $pid = $product->get_id();
            $imballo = intval( get_post_meta( $pid, Varalux_Custom_Fields::META_IMBALLO, true ) );
            $results[] = array(
                'id'         => $pid,
                'name'       => $product->get_name(),
                'sku'        => $product->get_sku(),
                'price'      => $product->get_price(),
                'price_html' => strip_tags( wc_price( $product->get_price() ) ),
                'imballo'    => $imballo > 0 ? $imballo : 1,
            );
        }

        wp_send_json_success( $results );
    }

    public function ajax_crea_ordine_agente() {
        if ( ! wp_verify_nonce( $_POST['_wpnonce'], 'varalux_agent_action' ) ) {
            wp_send_json_error( 'Nonce non valido.' );
        }
        if ( ! self::utente_is_agente() && ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( 'Non autorizzato.' );
        }

        $agent_id = get_current_user_id();
        $client_id = intval( $_POST['client_id'] );
        $note = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
        $products_json = isset( $_POST['products'] ) ? $_POST['products'] : '[]';
        $products_data = json_decode( stripslashes( $products_json ), true );

        if ( empty( $products_data ) || ! is_array( $products_data ) ) {
            wp_send_json_error( 'Nessun prodotto selezionato.' );
        }

        $client = get_userdata( $client_id );
        if ( ! $client ) {
            wp_send_json_error( 'Cliente non trovato.' );
        }

        $order = wc_create_order( array(
            'customer_id' => $client_id,
            'status'      => 'on-hold',
        ) );

        if ( is_wp_error( $order ) ) {
            wp_send_json_error( 'Errore nella creazione dell\'ordine.' );
        }

        foreach ( $products_data as $p ) {
            $product = wc_get_product( intval( $p['id'] ) );
            if ( ! $product ) {
                continue;
            }
            $qty = intval( $p['qty'] );
            if ( $qty <= 0 ) {
                $qty = 1;
            }
            $custom_price = floatval( str_replace( ',', '.', $p['price'] ) );
            $item_id = $order->add_product( $product, $qty, array(
                'subtotal' => $custom_price * $qty,
                'total'    => $custom_price * $qty,
            ) );
        }

        $order->set_address( array(
            'first_name' => get_user_meta( $client_id, 'billing_first_name', true ),
            'last_name'  => get_user_meta( $client_id, 'billing_last_name', true ),
            'company'    => get_user_meta( $client_id, 'billing_company', true ),
            'email'      => $client->user_email,
            'phone'      => get_user_meta( $client_id, 'billing_phone', true ),
            'address_1'  => get_user_meta( $client_id, 'billing_address_1', true ),
            'city'       => get_user_meta( $client_id, 'billing_city', true ),
            'postcode'   => get_user_meta( $client_id, 'billing_postcode', true ),
            'state'      => get_user_meta( $client_id, 'billing_state', true ),
            'country'    => get_user_meta( $client_id, 'billing_country', true ) ?: 'IT',
        ), 'billing' );

        $order->set_payment_method( 'cod' );
        $order->set_payment_method_title( 'Contrassegno' );
        $order->calculate_totals();

        $order->update_meta_data( self::ORDER_META_AGENT_ID, $agent_id );
        $order->update_meta_data( self::ORDER_META_CLIENT_ID, $client_id );

        if ( ! empty( $note ) ) {
            $order->update_meta_data( '_varalux_note_ordine', $note );
        }

        $agent_user = get_userdata( $agent_id );
        $agent_name = $agent_user ? $agent_user->display_name : 'Agente #' . $agent_id;
        $order->add_order_note( sprintf( 'Ordine creato dall\'agente %s per il cliente %s.', $agent_name, $client->display_name ) );

        $order->save();

        wp_send_json_success( array(
            'message'  => 'Ordine #' . $order->get_order_number() . ' creato con successo!',
            'order_id' => $order->get_id(),
        ) );
    }

    public function mostra_info_agente_admin( $order ) {
        $agent_id = $order->get_meta( self::ORDER_META_AGENT_ID, true );
        if ( empty( $agent_id ) ) {
            return;
        }
        $agent = get_userdata( intval( $agent_id ) );
        $agent_name = $agent ? $agent->display_name : 'Sconosciuto';
        $agent_email = $agent ? $agent->user_email : '';

        echo '<p style="margin-top:12px;padding:10px 14px;background:#eff6ff;border-radius:8px;border-left:4px solid #0073aa;font-size:13px;color:#1e40af;">';
        echo '<strong>Ordine creato da agente:</strong><br>';
        echo esc_html( $agent_name );
        if ( $agent_email ) {
            echo ' <small>(' . esc_html( $agent_email ) . ')</small>';
        }
        echo '</p>';
    }

    public function metabox_agente() {
        add_meta_box(
            'varalux_agent_info',
            'Varalux - Info Agente',
            array( $this, 'render_metabox_agente' ),
            'shop_order',
            'side',
            'default'
        );
        add_meta_box(
            'varalux_agent_info',
            'Varalux - Info Agente',
            array( $this, 'render_metabox_agente' ),
            'woocommerce_page_wc-orders',
            'side',
            'default'
        );
    }

    public function render_metabox_agente( $post_or_order ) {
        $order = $post_or_order instanceof WP_Post ? wc_get_order( $post_or_order->ID ) : $post_or_order;
        if ( ! $order ) {
            return;
        }
        $agent_id = $order->get_meta( self::ORDER_META_AGENT_ID, true );
        if ( empty( $agent_id ) ) {
            echo '<p style="font-size:13px;color:#6b7280;">Questo ordine non e stato creato da un agente.</p>';
            return;
        }
        $agent = get_userdata( intval( $agent_id ) );
        echo '<div style="padding:4px 0;">';
        if ( $agent ) {
            echo '<p style="margin:0 0 6px 0;font-size:13px;"><strong>Agente:</strong> ' . esc_html( $agent->display_name ) . '</p>';
            echo '<p style="margin:0 0 6px 0;font-size:12px;color:#6b7280;">' . esc_html( $agent->user_email ) . '</p>';
            $edit_url = get_edit_user_link( $agent->ID );
            echo '<a href="' . esc_url( $edit_url ) . '" style="font-size:12px;">Profilo agente</a>';
        } else {
            echo '<p style="font-size:13px;color:#ef4444;">Agente non trovato (ID: ' . intval( $agent_id ) . ')</p>';
        }
        echo '</div>';
    }
}