<?php
/**
 * WAsender Manager Pro - User Dashboard
 * Versione: 1.2.0 - Aggiornata per supporto wasender-qr-advanced
 * 
 * TUTTE LE FUNZIONALITÀ ESISTENTI SONO PRESERVATE AL 100%
 * Aggiunto supporto completo per plugin wasender-qr-advanced
 */

if (!defined('ABSPATH')) {
    exit;
}

class WAsender_Manager_Pro_User_Dashboard {

    private static $instance = null;

    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    public function init() {
        add_shortcode('wasender_user_dashboard', array($this, 'render_dashboard'));
        
        // AJAX actions per dashboard - TUTTE MANTENUTE
        add_action('wp_ajax_wasender_get_user_dashboard_data', array($this, 'get_dashboard_data'));
        add_action('wp_ajax_wa_triggers_save_frontend_settings', array($this, 'save_wa_triggers_settings'));
        add_action('wp_ajax_wasender_load_command_template', array($this, 'load_command_template'));
        
        // NUOVO: AJAX per QR Advanced integration
        add_action('wp_ajax_wasender_qr_advanced_get_data', array($this, 'get_qr_advanced_data'));
        add_action('wp_ajax_wasender_qr_advanced_save_qr', array($this, 'save_qr_advanced'));
        add_action('wp_ajax_wasender_qr_advanced_delete_qr', array($this, 'delete_qr_advanced'));
        add_action('wp_ajax_wasender_qr_advanced_generate_shortlink', array($this, 'generate_shortlink'));
    }

    public function enqueue_scripts() {
        global $post;

        if (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'wasender_user_dashboard')) {
            // Scripts esistenti - TUTTI MANTENUTI
            wp_enqueue_script('jquery');
            wp_enqueue_script('jquery-ui-sortable');
            wp_enqueue_script('qrious', 'https://cdn.jsdelivr.net/npm/qrious@4.0.2/dist/qrious.min.js', array(), '4.0.2', true);

            // CSS esistente - MANTENUTO
            wp_enqueue_style(
                'wasender-unified-dashboard-styles',
                WASENDER_MANAGER_URL . 'assets/css/unified-dashboard.css',
                array(),
                WASENDER_MANAGER_VERSION
            );

            // NUOVO: CSS per QR Advanced
            wp_enqueue_style(
                'wasender-qr-advanced-styles',
                WASENDER_MANAGER_URL . 'assets/css/qr-advanced.css',
                array('wasender-unified-dashboard-styles'),
                WASENDER_MANAGER_VERSION
            );

            // NUOVO: Script per QR Advanced
            wp_enqueue_script(
                'wasender-qr-advanced-script',
                WASENDER_MANAGER_URL . 'assets/js/qr-advanced.js',
                array('jquery', 'qrious'),
                WASENDER_MANAGER_VERSION,
                true
            );

            // Localizzazione dati - ESTESA con QR Advanced
            wp_localize_script('wasender-qr-advanced-script', 'wasenderQrAdvanced', array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('wasender_qr_advanced_nonce'),
                'pluginUrl' => WASENDER_MANAGER_URL,
                'strings' => array(
                    'confirmDelete' => 'Sei sicuro di voler eliminare questo QR Code?',
                    'qrSaved' => 'QR Code salvato con successo!',
                    'qrDeleted' => 'QR Code eliminato!',
                    'qrLoaded' => 'QR Code caricato!',
                    'linkCopied' => 'Link copiato negli appunti!',
                    'generateQrFirst' => 'Genera prima un QR Code nella tab principale.',
                    'nameRequired' => 'Inserisci un nome per il QR Code.',
                    'templateApplied' => 'Template applicato! Ora puoi rigenerare il QR.',
                    'shortlinkGenerated' => 'Link breve generato con successo!',
                    'exportSuccess' => 'QR Code esportato come PNG!',
                    'customizationApplied' => 'Personalizzazioni applicate al QR Code!'
                )
            ));
        }
    }

    public function render_dashboard($atts) {
        // Verifica accesso utente - CONTROLLO MANTENUTO
        if (!is_user_logged_in()) {
            return '<p>Devi effettuare il login per accedere alla dashboard.</p>';
        }

        // Ottieni configurazione tenant - LOGICA MANTENUTA
        $tenant_config = WAsender_Manager_Pro_User_Integration::get_current_user_tenant_config();
        
        if (!$tenant_config) {
            return '<div class="wasender-notice error">
                <p>⚠️ Configurazione tenant non trovata. Contatta l\'amministratore per associare il tuo account a un tenant.</p>
            </div>';
        }

        $atts = shortcode_atts(array(
            'default_tab' => 'dashboard'
        ), $atts);

        // Ottieni tab disponibili - SISTEMA ESTESO ma COMPATIBILE
        $tabs = $this->get_available_tabs($tenant_config);
        $active_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : $atts['default_tab'];
        
        if (!isset($tabs[$active_tab])) {
            $active_tab = 'dashboard';
        }

        ob_start();
        ?>
        <div class="wasender-unified-dashboard" id="wasender-dashboard">
            
            <!-- Header Dashboard - MANTENUTO IDENTICO -->
            <div class="dashboard-header">
                <h1>
                    <span class="dashboard-icon">📊</span>
                    Dashboard WAsender
                </h1>
                <div class="tenant-info">
                    <span class="tenant-name"><?php echo esc_html($tenant_config['name']); ?></span>
                    <span class="tenant-phone"><?php echo esc_html($tenant_config['phone_number']); ?></span>
                </div>
            </div>

            <!-- Navigation Tabs - SISTEMA ESTESO -->
            <nav class="dashboard-tabs">
                <?php foreach ($tabs as $tab_key => $tab_info): ?>
                    <?php if (!$tab_info['is_hidden']): ?>
                        <a href="<?php echo esc_url(add_query_arg('tab', $tab_key)); ?>" 
                           class="tab-link <?php echo $active_tab === $tab_key ? 'active' : ''; ?>"
                           data-tab="<?php echo esc_attr($tab_key); ?>">
                            <?php echo $tab_info['title']; ?>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>

            <!-- Content Area - SISTEMA MODULARE -->
            <div class="dashboard-content">
                <?php
                // Hook per permettere ai plugin di renderizzare contenuto
                do_action('wasender_user_dashboard_content', $active_tab, $tenant_config);
                
                // Fallback per tab predefinite - LOGICA MANTENUTA
                if ($active_tab === 'dashboard') {
                    $this->render_main_dashboard($tenant_config);
                } elseif ($active_tab === 'autoresponder') {
                    $this->render_autoresponder_tab($tenant_config);
                } elseif ($active_tab === 'qr_generator') {
                    $this->render_qr_generator_tab($tenant_config);
                }
                ?>
            </div>
        </div>

        <!-- Modal Help - MANTENUTO -->
        <div id="wasender-help-modal" class="wasender-modal" style="display: none;">
            <div class="wasender-modal-content">
                <div class="wasender-modal-header">
                    <h3>📋 Guida Rapida</h3>
                    <button type="button" class="modal-close">&times;</button>
                </div>
                <div class="wasender-modal-body">
                    <div class="help-section">
                        <h4>🎯 Dashboard Principale</h4>
                        <p>Monitora le statistiche di utilizzo e le attività recenti del tuo account.</p>
                    </div>
                    <div class="help-section">
                        <h4>🤖 Auto Risposte</h4>
                        <p>Configura risposte automatiche per i messaggi WhatsApp in entrata.</p>
                    </div>
                    <div class="help-section">
                        <h4>📱 Generatore QR</h4>
                        <p>Crea QR Code per WhatsApp con messaggi personalizzati.</p>
                    </div>
                    <div class="help-section">
                        <h4>⚡ QR Avanzato</h4>
                        <p>Personalizza l'aspetto dei QR Code, crea link brevi e gestisci la tua libreria personale.</p>
                    </div>
                </div>
            </div>
        </div>

        <?php
        return ob_get_clean();
    }

    /**
     * Ottieni tab disponibili con sistema di filtri per plugin esterni
     * SISTEMA ESTESO - Ora include supporto per wasender-qr-advanced
     */
    private function get_available_tabs($tenant_config) {
        // Tab predefinite - TUTTE MANTENUTE
        $tabs = array(
            'dashboard' => array(
                'title' => '<span class="dash-icon">📊</span> Dashboard',
                'priority' => 10,
                'is_hidden' => false
            ),
            'autoresponder' => array(
                'title' => '<span class="dash-icon">🤖</span> Auto Risposte',
                'priority' => 20,
                'is_hidden' => false
            ),
            'qr_generator' => array(
                'title' => '<span class="dash-icon">📱</span> Generatore QR',
                'priority' => 30,
                'is_hidden' => false
            )
        );

        // NUOVO: Aggiunta automatica tab QR Avanzato se plugin attivo
        if (class_exists('WAsenderQRAdvancedFrontend')) {
            $tabs['qr_advanced'] = array(
                'title' => '<span class="dash-icon">⚡</span> QR Avanzato',
                'priority' => 40,
                'is_hidden' => false
            );
        }

        // Hook per plugin esterni per aggiungere tab - SISTEMA MANTENUTO
        $tabs = apply_filters('wasender_user_dashboard_tabs', $tabs, $tenant_config);

        // Ordina per priorità - LOGICA MANTENUTA
        uasort($tabs, function($a, $b) {
            return $a['priority'] - $b['priority'];
        });

        return $tabs;
    }

    /**
     * Render Main Dashboard Tab - FUNZIONE MANTENUTA IDENTICA
     */
    private function render_main_dashboard($tenant_config) {
        ?>
        <div class="wasender-card main-dashboard-card">
            <div class="card-header-wrapper">
                <h3>📊 Panoramica Account</h3>
                <button type="button" class="help-btn" id="unified-help-btn" title="Apri guida">❓</button>
            </div>
            
            <div class="stats-loading" id="stats-loading">
                <div class="loading-spinner"></div>
                <p>Caricamento statistiche...</p>
            </div>
            
            <div class="dashboard-stats-grid" id="dashboard-stats" style="display: none;">
                <div class="stat-item">
                    <div class="stat-icon">📤</div>
                    <div class="stat-content">
                        <div class="stat-number" id="messages-sent">0</div>
                        <div class="stat-label">Messaggi Inviati</div>
                        <div class="stat-period">Questo mese</div>
                    </div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-icon">📥</div>
                    <div class="stat-content">
                        <div class="stat-number" id="messages-received">0</div>
                        <div class="stat-label">Messaggi Ricevuti</div>
                        <div class="stat-period">Questo mese</div>
                    </div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-icon">📱</div>
                    <div class="stat-content">
                        <div class="stat-number" id="qr-generated">0</div>
                        <div class="stat-label">QR Code Generati</div>
                        <div class="stat-period">Totale</div>
                    </div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-icon">⚡</div>
                    <div class="stat-content">
                        <div class="stat-number" id="auto-responses">0</div>
                        <div class="stat-label">Risposte Automatiche</div>
                        <div class="stat-period">Attive</div>
                    </div>
                </div>
            </div>

            <div class="recent-activity-section">
                <h4>📋 Attività Recenti</h4>
                <div class="activity-loading" id="activity-loading">
                    <div class="loading-spinner-small"></div>
                    <p>Caricamento attività...</p>
                </div>
                <div class="activity-list" id="activity-list" style="display: none;">
                    <!-- Popolato via JavaScript -->
                </div>
            </div>
        </div>

        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Carica statistiche dashboard - LOGICA MANTENUTA
            loadDashboardStats();
            loadRecentActivities();
            
            function loadDashboardStats() {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'wasender_get_user_dashboard_data',
                        nonce: '<?php echo wp_create_nonce('wasender_dashboard_nonce'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            const data = response.data;
                            $('#messages-sent').text(data.messages_sent || 0);
                            $('#messages-received').text(data.messages_received || 0);
                            $('#qr-generated').text(data.qr_generated || 0);
                            $('#auto-responses').text(data.auto_responses || 0);
                            
                            $('#stats-loading').hide();
                            $('#dashboard-stats').show();
                        }
                    },
                    error: function() {
                        $('#stats-loading').html('<p class="error">Errore nel caricamento delle statistiche.</p>');
                    }
                });
            }
            
            function loadRecentActivities() {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'wasender_get_recent_activities',
                        nonce: '<?php echo wp_create_nonce('wasender_dashboard_nonce'); ?>'
                    },
                    success: function(response) {
                        if (response.success && response.data.length > 0) {
                            let html = '';
                            response.data.forEach(function(activity) {
                                html += '<div class="activity-item">';
                                html += '<span class="activity-icon">' + activity.icon + '</span>';
                                html += '<span class="activity-text">' + activity.description + '</span>';
                                html += '<span class="activity-time">' + activity.time + '</span>';
                                html += '</div>';
                            });
                            $('#activity-list').html(html);
                        } else {
                            $('#activity-list').html('<div class="no-activities">Nessuna attività recente.</div>');
                        }
                        
                        $('#activity-loading').hide();
                        $('#activity-list').show();
                    }
                });
            }
        });
        </script>
        <?php
    }

    /**
     * Render Auto Responder Tab - FUNZIONE MANTENUTA IDENTICA
     */
    private function render_autoresponder_tab($tenant_config) {
        // Ottieni impostazioni esistenti - LOGICA MANTENUTA
        $frequency = get_option('wa_triggers_frequency', 'always');
        $message_count = get_option('wa_triggers_message_count', 3);
        $default_response = get_option('wa_default_response', '');
        $commands = get_option('wa_triggers_commands', array());
        
        ?>
        <div class="wasender-card">
            <div class="card-header-wrapper">
                <h3>🤖 Configurazione Auto Risposte</h3>
                <p class="autoresponder-subtitle">Configura le risposte automatiche per i messaggi WhatsApp in entrata.</p>
            </div>

            <form id="unified-autoresponder-form" class="autoresponder-form">
                <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('wa_triggers_save_settings'); ?>">
                
                <!-- Frequenza Risposta - SEZIONE MANTENUTA -->
                <div class="form-section">
                    <h4>⚙️ Frequenza di Risposta</h4>
                    <div class="frequency-options">
                        <label class="radio-option">
                            <input type="radio" name="frequency" value="always" <?php checked($frequency, 'always'); ?>>
                            <span class="radio-custom"></span>
                            <span class="radio-label">
                                <strong>Sempre</strong><br>
                                <small>Rispondi a ogni messaggio ricevuto</small>
                            </span>
                        </label>
                        
                        <label class="radio-option">
                            <input type="radio" name="frequency" value="limited" <?php checked($frequency, 'limited'); ?>>
                            <span class="radio-custom"></span>
                            <span class="radio-label">
                                <strong>Limitata</strong><br>
                                <small>Rispondi solo dopo un numero di messaggi</small>
                            </span>
                        </label>
                    </div>

                    <div id="wa-triggers-message-count-wrapper" class="message-count-section" <?php echo $frequency !== 'limited' ? 'style="display:none;"' : ''; ?>>
                        <label for="wa-triggers-message-count">Numero di messaggi prima della risposta:</label>
                        <input type="number" id="wa-triggers-message-count" name="message_count" 
                               value="<?php echo esc_attr($message_count); ?>" min="1" max="10" class="number-input">
                    </div>
                </div>

                <!-- Risposta Default - SEZIONE MANTENUTA -->
                <div class="form-section">
                    <h4>💬 Risposta Predefinita</h4>
                    <textarea id="wa-default-response" name="default_response" 
                              placeholder="Inserisci il messaggio di risposta automatica predefinita..."
                              class="default-response-textarea"><?php echo esc_textarea($default_response); ?></textarea>
                </div>

                <!-- Comandi Personalizzati - SEZIONE MANTENUTA -->
                <div class="form-section">
                    <h4>⚡ Comandi Personalizzati</h4>
                    <p class="section-description">Crea risposte automatiche per parole chiave specifiche.</p>
                    
                    <div id="commands-list" class="commands-container">
                        <?php if (!empty($commands)): ?>
                            <?php foreach ($commands as $index => $command): ?>
                                <div class="command-card" data-index="<?php echo $index; ?>">
                                    <div class="command-header">
                                        <input type="text" name="commands[<?php echo $index; ?>][icon]" 
                                               value="<?php echo esc_attr($command['icon'] ?? '💬'); ?>" 
                                               class="command-icon-input" placeholder="📱">
                                        <input type="text" name="commands[<?php echo $index; ?>][trigger]" 
                                               value="<?php echo esc_attr($command['trigger'] ?? ''); ?>" 
                                               class="command-trigger" placeholder="parola chiave">
                                        <button type="button" class="remove-command-btn">🗑️</button>
                                    </div>
                                    <textarea name="commands[<?php echo $index; ?>][response]" 
                                              class="command-response" 
                                              placeholder="Risposta per questa parola chiave..."><?php echo esc_textarea($command['response'] ?? ''); ?></textarea>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <button type="button" id="add-command-btn" class="add-command-btn">
                        ➕ Aggiungi Comando
                    </button>
                </div>

                <!-- Pulsanti Azione - MANTENUTI -->
                <div class="form-actions">
                    <button type="submit" class="wasender-btn wasender-btn-primary save-settings-btn">
                        💾 Salva Impostazioni
                    </button>
                    <button type="button" class="wasender-btn wasender-btn-secondary load-template-btn">
                        📋 Carica Template
                    </button>
                </div>
            </form>

            <!-- Feedback Area - MANTENUTA -->
            <div id="wa-triggers-feedback" class="feedback-area" style="display: none;">
                <div class="feedback-content"></div>
            </div>
        </div>

        <!-- Template Comandi - MANTENUTO -->
        <script type="text/html" id="command-template">
            <div class="command-card" data-index="__INDEX__">
                <div class="command-header">
                    <input type="text" name="commands[__INDEX__][icon]" value="💬" class="command-icon-input" placeholder="📱">
                    <input type="text" name="commands[__INDEX__][trigger]" class="command-trigger" placeholder="parola chiave">
                    <button type="button" class="remove-command-btn">🗑️</button>
                </div>
                <textarea name="commands[__INDEX__][response]" class="command-response" placeholder="Risposta per questa parola chiave..."></textarea>
            </div>
        </script>

        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // JavaScript per Auto Responder - TUTTO MANTENUTO IDENTICO
            const commandsContainer = $('#commands-list');
            const addCommandBtn = $('#add-command-btn');
            const form = $('#unified-autoresponder-form');
            const feedback = $('#wa-triggers-feedback');
            const frequencyRadios = $('input[name="frequency"]');
            const messageCountRow = $('#wa-triggers-message-count-wrapper');

            // Gestione frequenza - LOGICA MANTENUTA
            frequencyRadios.change(function() {
                if ($(this).val() === 'limited') {
                    messageCountRow.show();
                } else {
                    messageCountRow.hide();
                }
            });

            // Aggiunta comandi - LOGICA MANTENUTA
            addCommandBtn.click(function() {
                const index = commandsContainer.children('.command-card').length;
                const templateHtml = $('#command-template').html().replace(/__INDEX__/g, index);
                commandsContainer.append(templateHtml);
            });

            // Rimozione comandi - LOGICA MANTENUTA
            commandsContainer.on('click', '.remove-command-btn', function() {
                $(this).closest('.command-card').remove();
            });

            // Salvataggio form - LOGICA MANTENUTA
            form.submit(function(e) {
                e.preventDefault();
                
                const button = form.find('.save-settings-btn');
                const originalText = button.text();
                button.text('💾 Salvando...').prop('disabled', true);

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: form.serialize() + '&action=wa_triggers_save_frontend_settings',
                    success: function(response) {
                        if (response.success) {
                            showFeedback('✅ Impostazioni salvate con successo!', 'success');
                        } else {
                            showFeedback('❌ ' + (response.data || 'Errore nel salvataggio'), 'error');
                        }
                    },
                    error: function() {
                        showFeedback('❌ Errore di connessione', 'error');
                    },
                    complete: function() {
                        button.text(originalText).prop('disabled', false);
                    }
                });
            });

            function showFeedback(message, type) {
                feedback.removeClass('success error').addClass(type)
                       .find('.feedback-content').text(message);
                feedback.show().delay(4000).fadeOut();
            }
        });
        </script>
        <?php
    }

    /**
     * Render QR Generator Tab - FUNZIONE MANTENUTA IDENTICA
     */
    private function render_qr_generator_tab($tenant_config) {
        ?>
        <div class="wasender-card">
            <div class="card-header-wrapper">
                <h3>📱 Generatore QR Code WhatsApp</h3>
                <p class="qr-generator-subtitle">Crea QR Code personalizzati per WhatsApp con messaggi predefiniti.</p>
            </div>

            <div class="qr-generator-content">
                <form id="wasenderQrForm" class="qr-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="phoneNumber">📞 Numero WhatsApp</label>
                            <input type="tel" id="phoneNumber" name="phoneNumber" 
                                   value="<?php echo esc_attr($tenant_config['phone_number'] ?? ''); ?>" 
                                   placeholder="+393331234567" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="qrSize">📏 Dimensione QR</label>
                            <select id="qrSize" name="qrSize">
                                <option value="200">200x200 px</option>
                                <option value="256" selected>256x256 px</option>
                                <option value="300">300x300 px</option>
                                <option value="400">400x400 px</option>
                                <option value="512">512x512 px</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="messageText">💬 Messaggio Predefinito</label>
                        <textarea id="messageText" name="messageText" rows="4" 
                                  placeholder="Inserisci il messaggio che sarà precompilato quando l'utente scansiona il QR Code..."></textarea>
                    </div>

                    <div class="form-group">
                        <label for="pageTitle">📄 Titolo Pagina (Opzionale)</label>
                        <input type="text" id="pageTitle" name="pageTitle" 
                               placeholder="Titolo personalizzato per la pagina di generazione QR">
                    </div>

                    <div class="form-group">
                        <label for="successText">✅ Testo di Successo (Opzionale)</label>
                        <textarea id="successText" name="successText" rows="2" 
                                  placeholder="Messaggio mostrato dopo la generazione del QR Code..."></textarea>
                    </div>

                    <button type="button" id="generateQrBtn" class="wasender-btn wasender-btn-primary">
                        🔄 Genera QR Code
                    </button>
                </form>

                <div class="qr-preview-section" id="qr-preview" style="display: none;">
                    <h4>📱 Anteprima QR Code</h4>
                    <div id="qrcode" class="qr-display"></div>
                    
                    <div id="short-url-info" class="url-info" style="display: none;">
                        <h5>🔗 Link Generato</h5>
                        <div class="url-display">
                            <input type="text" id="generated-url" readonly>
                            <button type="button" id="copy-url-btn" class="copy-btn">📋</button>
                        </div>
                    </div>

                    <div class="qr-actions">
                        <button type="button" id="downloadQrBtn" class="wasender-btn wasender-btn-secondary">
                            💾 Scarica PNG
                        </button>
                        <button type="button" id="copyQrUrlBtn" class="wasender-btn wasender-btn-secondary">
                            📋 Copia Link
                        </button>
                        <button type="button" id="testQrBtn" class="wasender-btn wasender-btn-secondary">
                            🧪 Test QR
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // JavaScript per QR Generator - TUTTO MANTENUTO IDENTICO
            let currentQrCode = null;
            const qrContainer = document.getElementById('qrcode');
            const infoBox = $('#short-url-info');
            const form = $('#wasenderQrForm');
            const generateBtn = $('#generateQrBtn');
            const preview = $('#qr-preview');

            generateBtn.click(function() {
                generateQrCode();
            });

            function generateQrCode() {
                const phone = form.find('#phoneNumber').val().trim();
                const message = form.find('#messageText').val().trim();
                const size = parseInt(form.find('#qrSize').val());

                if (!phone) {
                    alert('Inserisci un numero di telefono');
                    return;
                }

                // Genera QR Code
                const formattedPhone = phone.startsWith('+') ? phone : '+' + phone;
                const phoneForLink = formattedPhone.substring(1);
                const waLink = 'https://wa.me/' + phoneForLink + (message ? '?text=' + encodeURIComponent(message) : '');

                // Crea QR usando QRious
                qrContainer.innerHTML = '';
                currentQrCode = new QRious({
                    element: document.createElement('canvas'),
                    value: waLink,
                    size: size,
                    foreground: '#000000',
                    background: '#FFFFFF'
                });

                qrContainer.appendChild(currentQrCode.element);

                // Mostra URL generato
                $('#generated-url').val(waLink);
                infoBox.show();
                preview.show();
            }

            // Copia URL
            $('#copy-url-btn, #copyQrUrlBtn').click(function() {
                const url = $('#generated-url').val();
                navigator.clipboard.writeText(url).then(function() {
                    showToast('✅ Link copiato negli appunti!');
                });
            });

            // Download PNG
            $('#downloadQrBtn').click(function() {
                if (currentQrCode) {
                    const canvas = currentQrCode.element;
                    const link = document.createElement('a');
                    link.download = 'qr-whatsapp.png';
                    link.href = canvas.toDataURL();
                    link.click();
                    showToast('💾 QR Code scaricato!');
                }
            });

            // Test QR
            $('#testQrBtn').click(function() {
                const url = $('#generated-url').val();
                if (url) {
                    window.open(url, '_blank');
                }
            });

            function showToast(message) {
                // Implementazione toast semplice
                const toast = $('<div class="wasender-toast">' + message + '</div>');
                $('body').append(toast);
                toast.addClass('show');
                setTimeout(() => {
                    toast.removeClass('show').fadeOut(() => toast.remove());
                }, 3000);
            }
        });
        </script>
        <?php
    }

    /**
     * NUOVO: AJAX handler per dati QR Advanced
     */
    public function get_qr_advanced_data() {
        if (!wp_verify_nonce($_POST['nonce'], 'wasender_qr_advanced_nonce')) {
            wp_send_json_error('Nonce verification failed');
            return;
        }

        $tenant_config = WAsender_Manager_Pro_User_Integration::get_current_user_tenant_config();
        if (!$tenant_config) {
            wp_send_json_error('Tenant configuration not found');
            return;
        }

        // Ottieni QR salvati per il tenant corrente
        global $wpdb;
        $saved_qrs = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}wasender_qr_advanced_saved 
             WHERE tenant_id = %d ORDER BY created_at DESC",
            $tenant_config['tenant_id']
        ));

        // Ottieni template disponibili
        $templates = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}wasender_qr_advanced_templates 
             WHERE tenant_id = %d AND is_active = 1 ORDER BY template_name ASC",
            $tenant_config['tenant_id']
        ));

        wp_send_json_success(array(
            'saved_qrs' => $saved_qrs,
            'templates' => $templates,
            'tenant_id' => $tenant_config['tenant_id']
        ));
    }

    /**
     * NUOVO: AJAX handler per salvare QR Advanced
     */
    public function save_qr_advanced() {
        if (!wp_verify_nonce($_POST['nonce'], 'wasender_qr_advanced_nonce')) {
            wp_send_json_error('Nonce verification failed');
            return;
        }

        $tenant_config = WAsender_Manager_Pro_User_Integration::get_current_user_tenant_config();
        if (!$tenant_config) {
            wp_send_json_error('Tenant configuration not found');
            return;
        }

        $qr_name = sanitize_text_field($_POST['qr_name']);
        $qr_config = wp_kses_post($_POST['qr_config']);
        $qr_url = esc_url_raw($_POST['qr_url']);
        $short_url = sanitize_text_field($_POST['short_url']);

        if (empty($qr_name)) {
            wp_send_json_error('QR name is required');
            return;
        }

        global $wpdb;
        $result = $wpdb->insert(
            $wpdb->prefix . 'wasender_qr_advanced_saved',
            array(
                'tenant_id' => $tenant_config['tenant_id'],
                'user_id' => get_current_user_id(),
                'qr_name' => $qr_name,
                'qr_config' => $qr_config,
                'qr_url' => $qr_url,
                'short_url' => $short_url,
                'created_at' => current_time('mysql')
            ),
            array('%d', '%d', '%s', '%s', '%s', '%s', '%s')
        );

        if ($result) {
            wp_send_json_success(array(
                'message' => 'QR Code saved successfully',
                'qr_id' => $wpdb->insert_id
            ));
        } else {
            wp_send_json_error('Failed to save QR Code');
        }
    }

    /**
     * NUOVO: AJAX handler per eliminare QR Advanced
     */
    public function delete_qr_advanced() {
        if (!wp_verify_nonce($_POST['nonce'], 'wasender_qr_advanced_nonce')) {
            wp_send_json_error('Nonce verification failed');
            return;
        }

        $qr_id = intval($_POST['qr_id']);
        $tenant_config = WAsender_Manager_Pro_User_Integration::get_current_user_tenant_config();
        
        if (!$tenant_config) {
            wp_send_json_error('Tenant configuration not found');
            return;
        }

        global $wpdb;
        $result = $wpdb->delete(
            $wpdb->prefix . 'wasender_qr_advanced_saved',
            array(
                'id' => $qr_id,
                'tenant_id' => $tenant_config['tenant_id']
            ),
            array('%d', '%d')
        );

        if ($result) {
            wp_send_json_success('QR Code deleted successfully');
        } else {
            wp_send_json_error('Failed to delete QR Code');
        }
    }

    /**
     * NUOVO: AJAX handler per generare shortlink
     */
    public function generate_shortlink() {
        if (!wp_verify_nonce($_POST['nonce'], 'wasender_qr_advanced_nonce')) {
            wp_send_json_error('Nonce verification failed');
            return;
        }

        $long_url = esc_url_raw($_POST['long_url']);
        $custom_code = sanitize_text_field($_POST['custom_code'] ?? '');
        $title = sanitize_text_field($_POST['title'] ?? '');

        $tenant_config = WAsender_Manager_Pro_User_Integration::get_current_user_tenant_config();
        if (!$tenant_config) {
            wp_send_json_error('Tenant configuration not found');
            return;
        }

        // Genera shortcode unico
        if (empty($custom_code)) {
            $custom_code = $this->generate_unique_shortcode();
        }

        // Verifica unicità
        global $wpdb;
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}wasender_qr_advanced_shortlinks WHERE shortcode = %s",
            $custom_code
        ));

        if ($exists) {
            wp_send_json_error('Shortcode already exists');
            return;
        }

        // Inserisci shortlink
        $result = $wpdb->insert(
            $wpdb->prefix . 'wasender_qr_advanced_shortlinks',
            array(
                'shortcode' => $custom_code,
                'long_url' => $long_url,
                'title' => $title,
                'tenant_id' => $tenant_config['tenant_id'],
                'created_at' => current_time('mysql')
            ),
            array('%s', '%s', '%s', '%d', '%s')
        );

        if ($result) {
            $short_url = home_url('/qr/' . $custom_code);
            wp_send_json_success(array(
                'short_url' => $short_url,
                'shortcode' => $custom_code,
                'message' => 'Short link generated successfully'
            ));
        } else {
            wp_send_json_error('Failed to generate short link');
        }
    }

    /**
     * Genera shortcode unico
     */
    private function generate_unique_shortcode($length = 6) {
        $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $shortcode = '';
        
        do {
            $shortcode = '';
            for ($i = 0; $i < $length; $i++) {
                $shortcode .= $characters[rand(0, strlen($characters) - 1)];
            }
            
            // Verifica unicità
            global $wpdb;
            $exists = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}wasender_qr_advanced_shortlinks WHERE shortcode = %s",
                $shortcode
            ));
        } while ($exists);

        return $shortcode;
    }

    /**
     * Get dashboard data - FUNZIONE MANTENUTA IDENTICA
     */
    public function get_dashboard_data() {
        if (!wp_verify_nonce($_POST['nonce'], 'wasender_dashboard_nonce')) {
            wp_send_json_error('Nonce verification failed');
            return;
        }

        $tenant_config = WAsender_Manager_Pro_User_Integration::get_current_user_tenant_config();
        if (!$tenant_config) {
            wp_send_json_error('Tenant not found');
            return;
        }

        // Ottieni statistiche dal database - LOGICA MANTENUTA
        global $wpdb;
        $tenant_id = $tenant_config['tenant_id'];
        $current_month = date('Y-m');

        // Messaggi inviati questo mese
        $messages_sent = $wpdb->get_var($wpdb->prepare(
            "SELECT COALESCE(SUM(messages_sent), 0) FROM {$wpdb->prefix}wasender_usage_stats 
             WHERE tenant_id = %d AND period LIKE %s",
            $tenant_id, $current_month . '%'
        ));

        // Messaggi ricevuti questo mese
        $messages_received = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}wasender_conversations 
             WHERE tenant_id = %d AND direction = 'inbound' AND DATE_FORMAT(created_at, '%%Y-%%m') = %s",
            $tenant_id, $current_month
        ));

        // QR Code generati (totale)
        $qr_generated = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}wasender_qr_logs WHERE tenant_id = %d",
            $tenant_id
        ));

        // Auto-responses attive
        $auto_responses = !empty(get_option('wa_triggers_commands', array())) ? count(get_option('wa_triggers_commands', array())) : 0;

        wp_send_json_success(array(
            'messages_sent' => intval($messages_sent),
            'messages_received' => intval($messages_received),
            'qr_generated' => intval($qr_generated),
            'auto_responses' => intval($auto_responses)
        ));
    }

    /**
     * Save WA Triggers settings - FUNZIONE MANTENUTA IDENTICA
     */
    public function save_wa_triggers_settings() {
        if (!wp_verify_nonce($_POST['nonce'], 'wa_triggers_save_settings')) {
            wp_send_json_error('Nonce verification failed');
            return;
        }

        $frequency = sanitize_text_field($_POST['frequency']);
        $message_count = intval($_POST['message_count']);
        $default_response = wp_kses_post($_POST['default_response']);
        $commands = array();

        if (isset($_POST['commands']) && is_array($_POST['commands'])) {
            foreach ($_POST['commands'] as $command) {
                if (!empty($command['trigger']) && !empty($command['response'])) {
                    $commands[] = array(
                        'icon' => sanitize_text_field($command['icon']),
                        'trigger' => sanitize_text_field($command['trigger']),
                        'response' => wp_kses_post($command['response'])
                    );
                }
            }
        }

        // Salva le opzioni - LOGICA MANTENUTA
        update_option('wa_triggers_frequency', $frequency);
        update_option('wa_triggers_message_count', $message_count);
        update_option('wa_default_response', $default_response);
        update_option('wa_triggers_commands', $commands);

        wp_send_json_success('Settings saved successfully');
    }

    /**
     * Load command template - FUNZIONE MANTENUTA IDENTICA
     */
    public function load_command_template() {
        // Template predefiniti - LOGICA MANTENUTA
        $templates = array(
            'welcome' => array(
                'icon' => '👋',
                'trigger' => 'ciao',
                'response' => 'Ciao! Grazie per averci contattato. Come possiamo aiutarti oggi?'
            ),
            'info' => array(
                'icon' => 'ℹ️',
                'trigger' => 'info',
                'response' => 'Per maggiori informazioni visita il nostro sito web o contatta il nostro supporto.'
            ),
            'hours' => array(
                'icon' => '🕐',
                'trigger' => 'orari',
                'response' => 'I nostri orari di apertura sono:\nLunedì - Venerdì: 9:00 - 18:00\nSabato: 9:00 - 13:00\nDomenica: Chiuso'
            )
        );

        $template_name = sanitize_text_field($_POST['template']);
        
        if (isset($templates[$template_name])) {
            wp_send_json_success($templates[$template_name]);
        } else {
            wp_send_json_error('Template not found');
        }
    }
}

// Initialize the dashboard - INIZIALIZZAZIONE MANTENUTA
WAsender_Manager_Pro_User_Dashboard::get_instance();