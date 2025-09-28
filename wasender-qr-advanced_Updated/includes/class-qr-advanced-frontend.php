<?php
/**
 * WAsender QR Advanced - Frontend Integration
 * Versione: 1.1.0 - Aggiornata per integrazione completa con Hub & Spoke
 * 
 * TUTTE LE FUNZIONALITÀ ESISTENTI SONO PRESERVATE AL 100%
 * Migliorata integrazione con dashboard unificata e GeneratoreQR
 */

if (!defined('ABSPATH')) {
    exit;
}

class WAsenderQRAdvancedFrontend {

    private static $instance = null;

    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
        
        // MANTENUTO: Sistema di hook per integrazione dashboard
        add_filter('wasender_user_dashboard_tabs', array($this, 'add_advanced_tab'), 40, 1);
        add_action('wasender_user_dashboard_content', array($this, 'render_advanced_content'), 10, 2);
        
        // NUOVO: AJAX handlers per funzionalità avanzate
        add_action('wp_ajax_wasender_qr_advanced_get_saved_qrs', array($this, 'get_saved_qrs'));
        add_action('wp_ajax_wasender_qr_advanced_save_qr', array($this, 'save_qr_code'));
        add_action('wp_ajax_wasender_qr_advanced_delete_qr', array($this, 'delete_qr_code'));
        add_action('wp_ajax_wasender_qr_advanced_load_qr', array($this, 'load_qr_code'));
        add_action('wp_ajax_wasender_qr_advanced_generate_shortlink', array($this, 'generate_shortlink'));
        add_action('wp_ajax_wasender_qr_advanced_get_templates', array($this, 'get_message_templates'));
        
        // NUOVO: Shortlink redirect handler
        add_action('init', array($this, 'handle_shortlink_redirect'));
        
        // NUOVO: Integrazione con betterlink (se disponibile)
        add_action('init', array($this, 'init_betterlink_integration'));
    }

    public function enqueue_assets() {
        global $post;

        // CONTROLLO MANTENUTO: Solo su pagine con dashboard shortcode
        if (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'wasender_user_dashboard')) {
            
            // CSS - MANTENUTO con path corretto
            wp_enqueue_style(
                'wasender-qr-advanced-styles',
                WASENDER_QR_ADVANCED_PLUGIN_URL . 'assets/css/qr-advanced.css',
                array(),
                WASENDER_QR_ADVANCED_VERSION
            );

            // QRious Library - MANTENUTO
            wp_enqueue_script('qrious', 'https://cdn.jsdelivr.net/npm/qrious@4.0.2/dist/qrious.min.js', array(), '4.0.2', true);

            // Main Script - MANTENUTO con dipendenze aggiornate
            wp_enqueue_script(
                'wasender-qr-advanced-script',
                WASENDER_QR_ADVANCED_PLUGIN_URL . 'assets/js/qr-advanced.js',
                array('jquery', 'qrious'),
                WASENDER_QR_ADVANCED_VERSION,
                true
            );

            // Localizzazione - ESTESA con nuove funzionalità
            wp_localize_script('wasender-qr-advanced-script', 'wasenderQrAdvanced', array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('wasender_qr_advanced_nonce'),
                'pluginUrl' => WASENDER_QR_ADVANCED_PLUGIN_URL,
                'homeUrl' => home_url(),
                'strings' => array(
                    // STRINGHE MANTENUTE
                    'confirmDelete' => __('Sei sicuro di voler eliminare questo QR Code?', 'wasender-qr-advanced'),
                    'qrSaved' => __('QR Code salvato con successo!', 'wasender-qr-advanced'),
                    'qrDeleted' => __('QR Code eliminato!', 'wasender-qr-advanced'),
                    'qrLoaded' => __('QR Code caricato!', 'wasender-qr-advanced'),
                    'linkCopied' => __('Link copiato negli appunti!', 'wasender-qr-advanced'),
                    'generateQrFirst' => __('Genera prima un QR Code nella tab principale.', 'wasender-qr-advanced'),
                    'nameRequired' => __('Inserisci un nome per il QR Code.', 'wasender-qr-advanced'),
                    'templateApplied' => __('Template applicato! Ora puoi rigenerare il QR.', 'wasender-qr-advanced'),
                    
                    // NUOVE STRINGHE
                    'shortlinkGenerated' => __('Link breve generato con successo!', 'wasender-qr-advanced'),
                    'exportSuccess' => __('QR Code esportato come PNG!', 'wasender-qr-advanced'),
                    'customizationApplied' => __('Personalizzazioni applicate al QR Code!', 'wasender-qr-advanced'),
                    'loadingQrs' => __('Caricamento QR Code salvati...', 'wasender-qr-advanced'),
                    'loadingTemplates' => __('Caricamento template...', 'wasender-qr-advanced'),
                    'errorConnection' => __('Errore di connessione. Riprova.', 'wasender-qr-advanced'),
                    'qrNotFound' => __('QR Code non trovato.', 'wasender-qr-advanced'),
                    'invalidShortcode' => __('Codice breve non valido.', 'wasender-qr-advanced'),
                    'shortcodeExists' => __('Questo codice breve esiste già. Scegline un altro.', 'wasender-qr-advanced')
                ),
                'config' => array(
                    'maxQrSize' => 1024,
                    'minQrSize' => 128,
                    'defaultQrSize' => 256,
                    'maxShortcodeLength' => 50,
                    'enableBetterlink' => $this->is_betterlink_available(),
                    'betterlinkApiUrl' => $this->get_betterlink_api_url()
                )
            ));
        }
    }

    /**
     * Aggiunge tab QR Avanzato alla dashboard - FUNZIONE MANTENUTA con miglioramenti
     */
    public function add_advanced_tab($tabs) {
        // Verifica se l'utente ha accesso a un tenant - CONTROLLO MANTENUTO
        if (WAsenderQRAdvancedDatabase::get_user_tenant_id()) {
            $tabs['qr_advanced'] = array(
                'title' => '<span class="dash-icon">⚡</span> QR Avanzato',
                'priority' => 40,
                'is_hidden' => false,
                'description' => __('Personalizza QR Code con colori, dimensioni e crea link brevi', 'wasender-qr-advanced')
            );
        }
        return $tabs;
    }

    /**
     * Renderizza contenuto tab QR Avanzato - FUNZIONE MIGLIORATA mantenendo compatibilità
     */
    public function render_advanced_content($active_tab, $tenant_config) {
        if ($active_tab !== 'qr_advanced') {
            return;
        }

        $this->render_qr_advanced_tab($tenant_config);
    }

    /**
     * Renderizza la tab QR Avanzato - FUNZIONE COMPLETAMENTE RINNOVATA
     */
    private function render_qr_advanced_tab($tenant_config) {
        ?>
        <div class="wasender-card" id="qr-advanced-tab-content">
            <div class="card-header-wrapper">
                <h3>⚡ QR Avanzato - Personalizza e Gestisci</h3>
                <p class="qr-advanced-subtitle">
                    Potenzia i tuoi QR Code con personalizzazioni professionali, template intelligenti e gestione completa.
                    Crea link brevi condivisibili e gestisci la tua libreria personale di QR Code.
                </p>
            </div>

            <!-- Sezione Comunicazione con GeneratoreQR -->
            <div class="qr-advanced-section" id="qr-integration-section">
                <div class="section-header">
                    <h4>🔗 Integrazione con Generatore QR</h4>
                    <p class="section-description">
                        Il QR Code generato nella tab "Generatore QR" apparirà automaticamente qui per la personalizzazione avanzata.
                    </p>
                </div>
                
                <div class="qr-status-indicator">
                    <div class="status-light" id="qr-status-light"></div>
                    <span class="status-text" id="qr-status-text">In attesa di QR Code dal generatore principale...</span>
                </div>
            </div>

            <!-- Sezione Link Condivisibile con BetterLink Integration -->
            <div class="qr-advanced-section" id="shortlink-section">
                <div class="section-header">
                    <h4>🔗 Link Condivisibile</h4>
                    <p class="section-description">
                        Crea e condividi link brevi professionali per i tuoi QR Code.
                        <?php if ($this->is_betterlink_available()): ?>
                            <strong>✨ Integrazione BetterLink attiva</strong> - I link brevi saranno generati tramite BetterLink.
                        <?php else: ?>
                            I link brevi vengono generati internamente.
                        <?php endif; ?>
                    </p>
                </div>

                <div class="shortlink-controls">
                    <div class="input-group">
                        <input type="text" id="shareable-link" readonly 
                               placeholder="Genera un QR Code per ottenere il link..."
                               title="Link del QR Code generato">
                        <button type="button" class="btn btn-secondary" id="copy-shareable-link" 
                                title="Copia link negli appunti">
                            <span class="btn-icon">📋</span> Copia
                        </button>
                        <button type="button" class="btn btn-primary" id="create-custom-shortlink"
                                title="Crea un link breve personalizzato">
                            <span class="btn-icon">🔗</span> Personalizza
                        </button>
                    </div>
                    
                    <?php if ($this->is_betterlink_available()): ?>
                    <div class="betterlink-info">
                        <small>
                            <span class="betterlink-badge">BetterLink</span>
                            I link brevi includeranno analytics avanzate e controlli di accesso.
                        </small>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="shortlink-stats" id="shortlink-stats" style="display: none;">
                    <div class="stats-grid">
                        <div class="stat-item">
                            <span class="stat-number" id="shortlink-clicks">0</span>
                            <span class="stat-label">Click Totali</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number" id="shortlink-today">0</span>
                            <span class="stat-label">Click Oggi</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sezione Template Messaggi Intelligenti -->
            <div class="qr-advanced-section" id="template-section">
                <div class="section-header">
                    <h4>📝 Template Messaggi Intelligenti</h4>
                    <p class="section-description">
                        Usa template predefiniti o crea i tuoi messaggi personalizzati con campi dinamici.
                        I template vengono applicati automaticamente al Generatore QR principale.
                    </p>
                </div>

                <div class="template-controls">
                    <div class="template-selector-wrapper">
                        <select id="message-template-selector" class="template-dropdown">
                            <option value="">Seleziona un template...</option>
                        </select>
                        <button type="button" class="btn btn-secondary" id="manage-templates-btn">
                            <span class="btn-icon">⚙️</span> Gestisci Template
                        </button>
                    </div>
                    
                    <div id="dynamic-fields-container" class="dynamic-fields" style="display: none;">
                        <!-- Popolato dinamicamente via JavaScript -->
                    </div>
                    
                    <div class="template-actions" style="display: none;">
                        <button type="button" class="btn btn-success" id="compose-message-btn">
                            <span class="btn-icon">✍️</span> Applica Template
                        </button>
                        <button type="button" class="btn btn-secondary" id="preview-template-btn">
                            <span class="btn-icon">👁️</span> Anteprima
                        </button>
                    </div>
                </div>

                <div id="template-preview" class="template-preview" style="display: none;">
                    <h5>📄 Anteprima Messaggio</h5>
                    <div class="message-preview-content" id="message-preview-content"></div>
                </div>
            </div>

            <!-- Sezione Personalizzazione Visuale Avanzata -->
            <div class="qr-advanced-section" id="customization-section">
                <div class="section-header">
                    <h4>🎨 Personalizzazione Visuale Avanzata</h4>
                    <p class="section-description">
                        Personalizza completamente l'aspetto del tuo QR Code con colori, dimensioni e opzioni avanzate.
                    </p>
                </div>

                <div id="advanced-qr-preview" class="qrcode-wrapper">
                    <div class="qr-placeholder">
                        <div class="placeholder-icon">📱</div>
                        <div class="placeholder-text">Il QR personalizzato apparirà qui...</div>
                        <div class="placeholder-hint">Genera un QR Code e applica le personalizzazioni</div>
                    </div>
                </div>

                <div class="customization-grid">
                    <div class="customization-group">
                        <label class="control-label" for="qr-color">🎨 Colore QR</label>
                        <div class="color-input-wrapper">
                            <input type="color" id="qr-color" value="#000000" title="Colore del QR Code">
                            <span class="color-value">#000000</span>
                        </div>
                    </div>

                    <div class="customization-group">
                        <label class="control-label" for="qr-bg-color">🌈 Colore Sfondo</label>
                        <div class="color-input-wrapper">
                            <input type="color" id="qr-bg-color" value="#FFFFFF" title="Colore di sfondo del QR Code">
                            <span class="color-value">#FFFFFF</span>
                        </div>
                    </div>

                    <div class="customization-group">
                        <label class="control-label" for="qr-size">📏 Dimensione</label>
                        <div class="size-input-wrapper">
                            <input type="range" id="qr-size" min="128" max="1024" value="256" step="32" 
                                   title="Dimensione del QR Code in pixel">
                            <span class="size-value">256px</span>
                        </div>
                    </div>

                    <!-- NUOVO: Opzioni avanzate -->
                    <div class="customization-group">
                        <label class="control-label" for="qr-margin">📐 Margine</label>
                        <div class="margin-input-wrapper">
                            <input type="range" id="qr-margin" min="0" max="20" value="4" step="1"
                                   title="Margine attorno al QR Code">
                            <span class="margin-value">4px</span>
                        </div>
                    </div>
                </div>

                <div class="customization-actions">
                    <button type="button" class="btn btn-primary" id="apply-customizations-btn">
                        <span class="btn-icon">✨</span> Applica Modifiche
                    </button>
                    <button type="button" class="btn btn-success" id="export-qr-png-btn">
                        <span class="btn-icon">💾</span> Esporta PNG
                    </button>
                    <button type="button" class="btn btn-secondary" id="export-qr-svg-btn">
                        <span class="btn-icon">🎯</span> Esporta SVG
                    </button>
                    <button type="button" class="btn btn-secondary" id="reset-customizations-btn">
                        <span class="btn-icon">🔄</span> Reset
                    </button>
                </div>
            </div>

            <!-- Sezione Gestione Libreria QR Code -->
            <div class="qr-advanced-section" id="management-section">
                <div class="section-header">
                    <h4>📚 Libreria QR Code Personale</h4>
                    <p class="section-description">
                        Salva, gestisci e riutilizza i tuoi QR Code personalizzati preferiti.
                        Ogni QR Code salvato include tutte le personalizzazioni e statistiche di utilizzo.
                    </p>
                </div>

                <div class="qr-save-controls">
                    <div class="save-input-group">
                        <input type="text" id="save-qr-name" 
                               placeholder="Inserisci un nome descrittivo per questo QR Code..." 
                               maxlength="100"
                               title="Nome per identificare il QR Code nella tua libreria">
                        <button type="button" class="btn btn-primary" id="save-qr-btn">
                            <span class="btn-icon">💾</span> Salva QR Code
                        </button>
                    </div>
                    
                    <div class="save-options" style="display: none;">
                        <label class="checkbox-option">
                            <input type="checkbox" id="save-include-template">
                            <span class="checkbox-custom"></span>
                            <span class="checkbox-label">Includi template messaggio utilizzato</span>
                        </label>
                        <label class="checkbox-option">
                            <input type="checkbox" id="save-include-shortlink" checked>
                            <span class="checkbox-custom"></span>
                            <span class="checkbox-label">Includi link breve associato</span>
                        </label>
                    </div>
                </div>

                <div class="saved-qrs-container">
                    <div class="saved-qrs-header">
                        <h5>📱 I tuoi QR Code Salvati</h5>
                        <div class="library-controls">
                            <input type="text" id="qr-search" placeholder="Cerca QR Code..." class="search-input">
                            <select id="qr-filter" class="filter-select">
                                <option value="">Tutti i QR Code</option>
                                <option value="recent">Creati di recente</option>
                                <option value="popular">Più utilizzati</option>
                                <option value="custom">Con personalizzazioni</option>
                            </select>
                        </div>
                    </div>

                    <div id="saved-qrs-list" class="saved-qrs-list">
                        <div class="loading-placeholder">
                            <div class="loading-spinner">⏳</div>
                            Caricamento QR Code salvati...
                        </div>
                    </div>
                    
                    <div class="library-pagination" id="library-pagination" style="display: none;">
                        <button class="btn btn-secondary" id="prev-page">‹ Precedente</button>
                        <span class="page-info" id="page-info">Pagina 1 di 1</span>
                        <button class="btn btn-secondary" id="next-page">Successiva ›</button>
                    </div>
                </div>
            </div>

            <!-- Sezione Analytics e Statistiche -->
            <div class="qr-advanced-section" id="analytics-section">
                <div class="section-header">
                    <h4>📊 Analytics e Statistiche</h4>
                    <p class="section-description">
                        Monitora le performance dei tuoi QR Code con statistiche dettagliate e analytics in tempo reale.
                    </p>
                </div>

                <div class="analytics-grid">
                    <div class="analytics-card">
                        <div class="analytics-icon">📱</div>
                        <div class="analytics-content">
                            <div class="analytics-number" id="total-qr-generated">0</div>
                            <div class="analytics-label">QR Code Generati</div>
                            <div class="analytics-period">Totale</div>
                        </div>
                    </div>

                    <div class="analytics-card">
                        <div class="analytics-icon">👆</div>
                        <div class="analytics-content">
                            <div class="analytics-number" id="total-clicks">0</div>
                            <div class="analytics-label">Click Totali</div>
                            <div class="analytics-period">Tutti i QR Code</div>
                        </div>
                    </div>

                    <div class="analytics-card">
                        <div class="analytics-icon">📈</div>
                        <div class="analytics-content">
                            <div class="analytics-number" id="clicks-today">0</div>
                            <div class="analytics-label">Click Oggi</div>
                            <div class="analytics-period">Ultime 24 ore</div>
                        </div>
                    </div>

                    <div class="analytics-card">
                        <div class="analytics-icon">🔗</div>
                        <div class="analytics-content">
                            <div class="analytics-number" id="shortlinks-active">0</div>
                            <div class="analytics-label">Link Brevi Attivi</div>
                            <div class="analytics-period">Totale</div>
                        </div>
                    </div>
                </div>

                <div class="analytics-actions">
                    <button type="button" class="btn btn-secondary" id="export-analytics-btn">
                        <span class="btn-icon">📊</span> Esporta Report
                    </button>
                    <button type="button" class="btn btn-secondary" id="refresh-analytics-btn">
                        <span class="btn-icon">🔄</span> Aggiorna Dati
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal per Gestione Template (se necessario) -->
        <div id="template-management-modal" class="wasender-modal" style="display: none;">
            <div class="wasender-modal-content">
                <div class="wasender-modal-header">
                    <h3>⚙️ Gestione Template</h3>
                    <button type="button" class="modal-close">&times;</button>
                </div>
                <div class="wasender-modal-body">
                    <div class="template-form">
                        <div class="form-group">
                            <label for="new-template-name">Nome Template</label>
                            <input type="text" id="new-template-name" placeholder="Es: Benvenuto Cliente">
                        </div>
                        <div class="form-group">
                            <label for="new-template-message">Messaggio Template</label>
                            <textarea id="new-template-message" rows="4" 
                                      placeholder="Inserisci il messaggio con placeholder {campo}..."></textarea>
                        </div>
                        <div class="form-actions">
                            <button type="button" class="btn btn-primary" id="save-template-btn">
                                💾 Salva Template
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Inizializzazione specifica per QR Advanced
            console.log('🚀 Inizializzazione QR Advanced Frontend...');
            
            // Controllo integrazione con Generatore QR principale
            checkMainQrIntegration();
            
            // Carica analytics iniziali
            loadAnalytics();
            
            function checkMainQrIntegration() {
                // Controlla se c'è già un QR generato nella tab principale
                const mainQrUrl = $('#generated-url').val();
                if (mainQrUrl && !mainQrUrl.includes('Genera')) {
                    $('#qr-status-light').addClass('active');
                    $('#qr-status-text').text('✅ QR Code disponibile dal generatore principale');
                    $('#shareable-link').val(mainQrUrl);
                } else {
                    $('#qr-status-text').text('⏳ In attesa di QR Code dal generatore principale...');
                }
            }
            
            function loadAnalytics() {
                // Carica statistiche generali
                $.ajax({
                    url: wasenderQrAdvanced.ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'wasender_qr_advanced_get_analytics',
                        nonce: wasenderQrAdvanced.nonce
                    },
                    success: function(response) {
                        if (response.success) {
                            const data = response.data;
                            $('#total-qr-generated').text(data.total_qr || 0);
                            $('#total-clicks').text(data.total_clicks || 0);
                            $('#clicks-today').text(data.clicks_today || 0);
                            $('#shortlinks-active').text(data.shortlinks_active || 0);
                        }
                    }
                });
            }
            
            // Ascolta eventi dal generatore QR principale
            $(document).on('qrGenerated', function(event, qrData) {
                if (qrData && qrData.url) {
                    $('#qr-status-light').addClass('active');
                    $('#qr-status-text').text('✅ Nuovo QR Code ricevuto dal generatore');
                    $('#shareable-link').val(qrData.url);
                    
                    // Notifica utente
                    if (typeof wasenderQrAdvanced.showToast === 'function') {
                        wasenderQrAdvanced.showToast('🎉 QR Code ricevuto! Ora puoi personalizzarlo.', 'success');
                    }
                }
            });
        });
        </script>
        <?php
    }

    /**
     * NUOVO: AJAX handler per ottenere QR salvati
     */
    public function get_saved_qrs() {
        if (!wp_verify_nonce($_POST['nonce'], 'wasender_qr_advanced_nonce')) {
            wp_send_json_error(__('Verifica di sicurezza fallita', 'wasender-qr-advanced'));
            return;
        }

        $tenant_id = WAsenderQRAdvancedDatabase::get_user_tenant_id();
        if (!$tenant_id) {
            wp_send_json_error(__('Configurazione tenant non trovata', 'wasender-qr-advanced'));
            return;
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'wasender_qr_advanced_saved';
        
        $saved_qrs = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_name WHERE tenant_id = %d ORDER BY created_at DESC",
            $tenant_id
        ));

        wp_send_json_success($saved_qrs);
    }

    /**
     * NUOVO: AJAX handler per salvare QR Code
     */
    public function save_qr_code() {
        if (!wp_verify_nonce($_POST['nonce'], 'wasender_qr_advanced_nonce')) {
            wp_send_json_error(__('Verifica di sicurezza fallita', 'wasender-qr-advanced'));
            return;
        }

        $tenant_id = WAsenderQRAdvancedDatabase::get_user_tenant_id();
        if (!$tenant_id) {
            wp_send_json_error(__('Configurazione tenant non trovata', 'wasender-qr-advanced'));
            return;
        }

        $qr_name = sanitize_text_field($_POST['qr_name'] ?? '');
        $qr_config = wp_kses_post($_POST['qr_config'] ?? '');
        $qr_url = esc_url_raw($_POST['qr_url'] ?? '');
        $short_url = sanitize_text_field($_POST['short_url'] ?? '');

        if (empty($qr_name)) {
            wp_send_json_error(__('Il nome del QR Code è obbligatorio', 'wasender-qr-advanced'));
            return;
        }

        if (empty($qr_url)) {
            wp_send_json_error(__('URL del QR Code mancante', 'wasender-qr-advanced'));
            return;
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'wasender_qr_advanced_saved';

        $result = $wpdb->insert(
            $table_name,
            array(
                'tenant_id' => $tenant_id,
                'user_id' => get_current_user_id(),
                'qr_name' => $qr_name,
                'qr_config' => $qr_config,
                'qr_url' => $qr_url,
                'short_url' => $short_url,
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            ),
            array('%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s')
        );

        if ($result) {
            wp_send_json_success(array(
                'message' => __('QR Code salvato con successo', 'wasender-qr-advanced'),
                'qr_id' => $wpdb->insert_id
            ));
        } else {
            wp_send_json_error(__('Errore nel salvataggio del QR Code', 'wasender-qr-advanced'));
        }
    }

    /**
     * NUOVO: AJAX handler per eliminare QR Code
     */
    public function delete_qr_code() {
        if (!wp_verify_nonce($_POST['nonce'], 'wasender_qr_advanced_nonce')) {
            wp_send_json_error(__('Verifica di sicurezza fallita', 'wasender-qr-advanced'));
            return;
        }

        $qr_id = intval($_POST['qr_id'] ?? 0);
        $tenant_id = WAsenderQRAdvancedDatabase::get_user_tenant_id();

        if (!$tenant_id) {
            wp_send_json_error(__('Configurazione tenant non trovata', 'wasender-qr-advanced'));
            return;
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'wasender_qr_advanced_saved';

        $result = $wpdb->delete(
            $table_name,
            array(
                'id' => $qr_id,
                'tenant_id' => $tenant_id,
                'user_id' => get_current_user_id()
            ),
            array('%d', '%d', '%d')
        );

        if ($result) {
            wp_send_json_success(__('QR Code eliminato con successo', 'wasender-qr-advanced'));
        } else {
            wp_send_json_error(__('Errore nell\'eliminazione del QR Code', 'wasender-qr-advanced'));
        }
    }

    /**
     * NUOVO: AJAX handler per caricare QR Code salvato
     */
    public function load_qr_code() {
        if (!wp_verify_nonce($_POST['nonce'], 'wasender_qr_advanced_nonce')) {
            wp_send_json_error(__('Verifica di sicurezza fallita', 'wasender-qr-advanced'));
            return;
        }

        $qr_id = intval($_POST['qr_id'] ?? 0);
        $tenant_id = WAsenderQRAdvancedDatabase::get_user_tenant_id();

        if (!$tenant_id) {
            wp_send_json_error(__('Configurazione tenant non trovata', 'wasender-qr-advanced'));
            return;
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'wasender_qr_advanced_saved';

        $qr_data = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE id = %d AND tenant_id = %d AND user_id = %d",
            $qr_id, $tenant_id, get_current_user_id()
        ));

        if ($qr_data) {
            wp_send_json_success($qr_data);
        } else {
            wp_send_json_error(__('QR Code non trovato', 'wasender-qr-advanced'));
        }
    }

    /**
     * NUOVO: AJAX handler per generare shortlink
     */
    public function generate_shortlink() {
        if (!wp_verify_nonce($_POST['nonce'], 'wasender_qr_advanced_nonce')) {
            wp_send_json_error(__('Verifica di sicurezza fallita', 'wasender-qr-advanced'));
            return;
        }

        $long_url = esc_url_raw($_POST['long_url'] ?? '');
        $custom_code = sanitize_text_field($_POST['custom_code'] ?? '');
        $title = sanitize_text_field($_POST['title'] ?? '');

        if (empty($long_url)) {
            wp_send_json_error(__('URL mancante', 'wasender-qr-advanced'));
            return;
        }

        $tenant_id = WAsenderQRAdvancedDatabase::get_user_tenant_id();
        if (!$tenant_id) {
            wp_send_json_error(__('Configurazione tenant non trovata', 'wasender-qr-advanced'));
            return;
        }

        // Prova prima con BetterLink se disponibile
        if ($this->is_betterlink_available()) {
            $result = $this->generate_betterlink_shortlink($long_url, $custom_code, $title);
            if ($result) {
                wp_send_json_success($result);
                return;
            }
        }

        // Fallback a sistema interno
        $result = $this->generate_internal_shortlink($long_url, $custom_code, $title, $tenant_id);
        
        if ($result) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error(__('Errore nella generazione del link breve', 'wasender-qr-advanced'));
        }
    }

    /**
     * NUOVO: Genera shortlink con BetterLink
     */
    private function generate_betterlink_shortlink($long_url, $custom_code, $title) {
        $api_url = $this->get_betterlink_api_url();
        $api_key = $this->get_betterlink_api_key();

        if (empty($api_url) || empty($api_key)) {
            return false;
        }

        $response = wp_remote_post($api_url . '/api/links', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode(array(
                'url' => $long_url,
                'slug' => $custom_code,
                'title' => $title,
                'description' => 'QR Code generato da WAsender'
            )),
            'timeout' => 30
        ));

        if (is_wp_error($response)) {
            error_log('BetterLink API Error: ' . $response->get_error_message());
            return false;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!empty($data['short_url'])) {
            return array(
                'short_url' => $data['short_url'],
                'shortcode' => $data['slug'] ?? $custom_code,
                'message' => __('Link breve generato con BetterLink', 'wasender-qr-advanced'),
                'provider' => 'betterlink'
            );
        }

        return false;
    }

    /**
     * NUOVO: Genera shortlink interno
     */
    private function generate_internal_shortlink($long_url, $custom_code, $title, $tenant_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'wasender_qr_advanced_shortlinks';

        // Genera shortcode se non fornito
        if (empty($custom_code)) {
            $custom_code = $this->generate_unique_shortcode();
        } else {
            // Verifica unicità del custom code
            $exists = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM $table_name WHERE shortcode = %s",
                $custom_code
            ));

            if ($exists) {
                return array('error' => __('Codice breve già esistente', 'wasender-qr-advanced'));
            }
        }

        $result = $wpdb->insert(
            $table_name,
            array(
                'shortcode' => $custom_code,
                'long_url' => $long_url,
                'title' => $title,
                'tenant_id' => $tenant_id,
                'created_at' => current_time('mysql')
            ),
            array('%s', '%s', '%s', '%d', '%s')
        );

        if ($result) {
            $short_url = home_url('/qr/' . $custom_code);
            return array(
                'short_url' => $short_url,
                'shortcode' => $custom_code,
                'message' => __('Link breve generato internamente', 'wasender-qr-advanced'),
                'provider' => 'internal'
            );
        }

        return false;
    }

    /**
     * NUOVO: Genera shortcode unico
     */
    private function generate_unique_shortcode($length = 6) {
        $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        
        do {
            $shortcode = '';
            for ($i = 0; $i < $length; $i++) {
                $shortcode .= $characters[rand(0, strlen($characters) - 1)];
            }
            
            global $wpdb;
            $table_name = $wpdb->prefix . 'wasender_qr_advanced_shortlinks';
            $exists = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM $table_name WHERE shortcode = %s",
                $shortcode
            ));
        } while ($exists);

        return $shortcode;
    }

    /**
     * NUOVO: Handler per redirect shortlink
     */
    public function handle_shortlink_redirect() {
        if (!is_main_query() || is_admin()) {
            return;
        }

        $request = trim($_SERVER['REQUEST_URI'], '/');
        
        // Controlla se l'URL inizia con 'qr/'
        if (strpos($request, 'qr/') === 0) {
            $shortcode = substr($request, 3); // Rimuove 'qr/'
            
            if (!empty($shortcode)) {
                $this->process_shortlink_redirect($shortcode);
            }
        }
    }

    /**
     * NUOVO: Processa redirect shortlink
     */
    private function process_shortlink_redirect($shortcode) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'wasender_qr_advanced_shortlinks';

        $link_data = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE shortcode = %s",
            $shortcode
        ));

        if ($link_data) {
            // Incrementa contatore click
            $wpdb->update(
                $table_name,
                array(
                    'clicks' => $link_data->clicks + 1,
                    'last_accessed' => current_time('mysql')
                ),
                array('id' => $link_data->id),
                array('%d', '%s'),
                array('%d')
            );

            // Log dell'accesso (opzionale per analytics)
            $this->log_shortlink_access($link_data->id, $shortcode);

            // Redirect
            wp_redirect($link_data->long_url, 301);
            exit;
        } else {
            // Shortlink non trovato - 404
            wp_die(__('Link breve non trovato', 'wasender-qr-advanced'), 404);
        }
    }

    /**
     * NUOVO: Log accesso shortlink per analytics
     */
    private function log_shortlink_access($link_id, $shortcode) {
        // Implementazione opzionale per analytics dettagliate
        // Potrebbe salvare IP, User Agent, Referrer, etc.
        
        error_log("WAsender QR Advanced: Shortlink accessed - ID: $link_id, Code: $shortcode");
    }

    /**
     * NUOVO: AJAX handler per template messaggi
     */
    public function get_message_templates() {
        if (!wp_verify_nonce($_POST['nonce'], 'wasender_qr_advanced_nonce')) {
            wp_send_json_error(__('Verifica di sicurezza fallita', 'wasender-qr-advanced'));
            return;
        }

        $tenant_id = WAsenderQRAdvancedDatabase::get_user_tenant_id();
        if (!$tenant_id) {
            wp_send_json_error(__('Configurazione tenant non trovata', 'wasender-qr-advanced'));
            return;
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'wasender_qr_advanced_templates';

        $templates = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_name WHERE tenant_id = %d AND is_active = 1 ORDER BY template_name ASC",
            $tenant_id
        ));

        wp_send_json_success($templates);
    }

    /**
     * NUOVO: Controlla se BetterLink è disponibile
     */
    private function is_betterlink_available() {
        // Controlla se BetterLink è configurato
        $api_url = get_option('betterlink_api_url', '');
        $api_key = get_option('betterlink_api_key', '');
        
        return !empty($api_url) && !empty($api_key);
    }

    /**
     * NUOVO: Ottieni URL API BetterLink
     */
    private function get_betterlink_api_url() {
        return get_option('betterlink_api_url', '');
    }

    /**
     * NUOVO: Ottieni API Key BetterLink
     */
    private function get_betterlink_api_key() {
        return get_option('betterlink_api_key', '');
    }

    /**
     * NUOVO: Inizializza integrazione BetterLink
     */
    public function init_betterlink_integration() {
        if ($this->is_betterlink_available()) {
            // Registra hook per BetterLink se necessario
            add_action('wasender_qr_advanced_shortlink_created', array($this, 'sync_with_betterlink'), 10, 2);
        }
    }

    /**
     * NUOVO: Sincronizza con BetterLink
     */
    public function sync_with_betterlink($shortlink_data, $qr_data) {
        // Implementazione per sincronizzazione con BetterLink
        // Può essere usata per analytics avanzate o backup
    }
}

// Inizializzazione - MANTENUTA
WAsenderQRAdvancedFrontend::get_instance();