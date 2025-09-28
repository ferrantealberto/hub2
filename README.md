# 🚀 WAsender Ecosystem - Suite Modulare WordPress SaaS

## 🎯 **Panoramica del Progetto**

WAsender Ecosystem è una piattaforma SaaS modulare bassu su WordPress che utilizza un'architettura **Hub & Spoke** per la gestione multi-tenant di servizi WhatsApp. Il sistema permette ai clienti di gestire QR Code, auto-responder, form dinamici e funzionalità avanzate di personalizzazione in un'unica interfaccia integrata.

### **🏗️ Architettura Hub & Spoke**

L'ecosistema segue un pattern architetturale Hub & Spoke che garantisce:
- ✅ **Scalabilità Massima**: Aggiunta di nuovi moduli senza modifiche al core
- ✅ **Separazione dei Concetti**: Ogni modulo ha responsabilità specifiche
- ✅ **Comunicazione Centralizzata**: Gestione unificata dei messaggi WhatsApp
- ✅ **Multi-Tenancy**: Isolamento completo dei dati tra clienti

---

## 🧩 **Componenti del Sistema**

### **🎯 HUB - Wasenderapi_Manager_pro** *(Il Cervello)*
**Versione**: 1.1.0  
**Responsabilità**: Gestione centrale, autenticazione, routing messaggi

- 🔐 **Gestione Tenant**: Anagrafica clienti, piani, fatturazione
- 🔑 **API Management**: Token, segreti webhook, configurazioni
- 📥 **Webhook Globale**: Endpoint unico per messaggi WhatsApp in entrata
- 👥 **User Management**: Dashboard unificata per utenti finali
- 📊 **Analytics**: Statistiche utilizzo e monitoraggio

**Endpoint Critici**:
```
https://wapower.weblabfactory.it/wp-json/whatsapp-triggers/v1/webhook
```

### **⚙️ SPOKE 1 - whatsapp-triggers** *(L'Auto-Responder)*
**Responsabilità**: Risposte automatiche intelligenti

- 🤖 **Auto-Responder**: Risposte programmate e contestuali
- 📝 **Template Messaggi**: Gestione messaggi predefiniti
- 🎯 **Trigger Logic**: Logica di attivazione basata su contenuto
- 📋 **Command System**: Sistema di comandi personalizzabili

### **📱 SPOKE 2 - wasender-multi** *(Il Generatore)*
**Versione**: 3.0.2  
**Responsabilità**: Generazione QR e form dinamici

- 🔲 **QR Code Generation**: Creazione QR personalizzabili
- 📋 **Form Builder**: Costruttore form visuale avanzato
- 🎨 **Template Engine**: Sistema template per form
- 📊 **Analytics QR**: Tracciamento click e utilizzo

### **⚡ SPOKE 3 - wasender-qr-advanced** *(Il Personalizzatore)*
**Versione**: 1.0.1  
**Responsabilità**: Funzionalità avanzate QR Code

- 🎨 **Visual Customization**: Personalizzazione colori, dimensioni, loghi
- 🔗 **Smart Links**: Generazione link brevi e condivisibili
- 📚 **QR Library**: Gestione libreria QR Code personali
- 📝 **Template System**: Template messaggi intelligenti
- 💾 **Export Functions**: Esportazione in PNG ad alta qualità

---

## 🔄 **Flusso di Comunicazione**

### **1. Ingresso Messaggio WhatsApp**
```mermaid
graph TD
    A[Utente WhatsApp] --> B[Provider API]
    B --> C[Webhook Globale Hub]
    C --> D[Autenticazione Tenant]
    D --> E[Hook Globale: wasender_global_webhook_message]
    E --> F[SPOKE 1: whatsapp-triggers]
    E --> G[SPOKE 2: wasender-multi] 
    E --> H[SPOKE 3: wasender-qr-advanced]
```

### **2. Autenticazione e Routing**
1. **Ricezione**: Webhook globale riceve il messaggio
2. **Verifica**: Controllo `X-Webhook-Secret` header
3. **Identificazione**: Lookup tenant tramite `webhook_secret`
4. **Broadcast**: Lancio dell'action hook `wasender_global_webhook_message`
5. **Elaborazione**: Ogni SPOKE decide autonomamente se e come processare

### **3. Comunicazione Inter-Plugin**
```php
// Hook principale per broadcast messaggi
add_action('wasender_global_webhook_message', 'plugin_handler', 10, 2);

// API condivise dell'Hub per accesso configurazioni tenant
$tenant_config = WAsender_Manager_Pro_User_Integration::get_current_user_tenant_config();
$api_token = WAsender_Manager_Pro_User_Integration::get_current_user_wasender_token();
```

---

## 🗄️ **Struttura Database**

### **Tabelle Centrali (HUB)**
```sql
-- Gestione tenant/clienti
wp_wasender_tenants
├── id, name, slug, user_id
├── api_token, wasender_api_token  
├── webhook_secret, phone_number
└── plan_id, status, created_at

-- Statistiche utilizzo
wp_wasender_usage_stats
├── tenant_id, period, messages_sent
├── api_calls, storage_used
└── created_at

-- Log conversazioni centralizzato
wp_wasender_conversations
├── tenant_id, from_number, to_number
├── message_text, message_type, direction
└── created_at, updated_at
```

### **Tabelle Specializzate (SPOKES)**

**whatsapp-triggers**:
```sql
wp_wa_user_sessions        -- Sessioni utente attive
wp_wa_conversations        -- Log conversazioni specifiche (da consolidare)
```

**wasender-multi**:
```sql
wp_wasender_qr_logs        -- Log QR Code generati
wp_wasender_forms          -- Configurazioni form custom
```

**wasender-qr-advanced**:
```sql
wp_wasender_qr_advanced_saved      -- QR Code salvati
wp_wasender_qr_advanced_shortlinks -- Link brevi interni
wp_wasender_qr_advanced_templates  -- Template personalizzati
```

---

## ⚙️ **Installazione e Configurazione**

### **Prerequisiti**
- WordPress 5.8+
- PHP 8.0+
- MySQL 5.7+ / MariaDB 10.3+
- Estensioni: curl, gd, json, mbstring

### **Ordine di Installazione**
```bash
# 1. OBBLIGATORIO: Installare prima l'HUB
wp plugin install wasenderapi-manager-pro
wp plugin activate wasenderapi-manager-pro

# 2. Installare gli SPOKES (ordine non importante)
wp plugin install whatsapp-triggers
wp plugin activate whatsapp-triggers

wp plugin install wasender-multi  
wp plugin activate wasender-multi

wp plugin install wasender-qr-advanced
wp plugin activate wasender-qr-advanced
```

### **Configurazione Iniziale**

#### **1. Configurazione HUB**
```php
// Nel wp-admin > WAsender Manager
- Configurare URL API Wasender
- Impostare API Token master
- Creare primo tenant di test
- Verificare connettività webhook
```

#### **2. Configurazione Webhook Provider**
```bash
# Su wasenderapi.com o provider equivalente
Webhook URL: https://wapower.weblabfactory.it/wp-json/whatsapp-triggers/v1/webhook
Method: POST
Headers: 
  - Content-Type: application/json
  - X-Webhook-Secret: [tenant_webhook_secret]
```

#### **3. Verifica Integrazione**
```php
// Test connectivity endpoint
GET /wp-json/wasender-manager/v1/test
POST /wp-json/whatsapp-triggers/v1/webhook (test message)
```

---

## 🛠️ **API e Hook di Sviluppo**

### **Hook Actions Principali**
```php
// Hook globale per messaggi WhatsApp
do_action('wasender_global_webhook_message', $message_data, $tenant);

// Hook di sistema
add_action('wasender_tenant_created', $callback);
add_action('wasender_tenant_updated', $callback);  
add_action('wasender_manager_activated', $callback);
```

### **Hook Filters per UI**
```php
// Aggiungere tab alla dashboard utente
add_filter('wasender_user_dashboard_tabs', function($tabs) {
    $tabs['my_module'] = [
        'title' => '🔥 My Module',
        'priority' => 50,
        'is_hidden' => false
    ];
    return $tabs;
});

// Renderizzare contenuto tab
add_action('wasender_user_dashboard_content', function($active_tab, $tenant_config) {
    if ($active_tab === 'my_module') {
        // Render your module interface
    }
}, 10, 2);
```

### **API Statiche Condivise**
```php
// Accesso configurazione tenant corrente
$config = WAsender_Manager_Pro_User_Integration::get_current_user_tenant_config();
/* Returns:
[
    'tenant_id' => 123,
    'name' => 'Cliente Demo',
    'api_token' => 'internal_token_xyz',
    'wasender_api_token' => 'ext_api_abc123',
    'wasender_api_url' => 'https://api.wasender.com/v1',
    'phone_number' => '+393331234567',
    'webhook_secret' => 'secret_def456'
]
*/

// Scorciatoia per token API
$token = WAsender_Manager_Pro_User_Integration::get_current_user_wasender_token();
```

---

## 📋 **Shortcodes Disponibili**

### **Dashboard Unificata**
```php
[wasender_user_dashboard]
// Parametri opzionali:
// - default_tab="dashboard|autoresponder|qr_generator|qr_advanced"
// - theme="light|dark"
```

### **Componenti Specializzati**
```php
// Form QR avanzati
[wasender_qr_form qr_size="256" form_id="custom_form"]
[wasender_qr_simple phone="+393331234567" message="Ciao!"]

// Accesso tenant (admin)
[wasender_tenant_dashboard tenant_id="123"]

// Diagnostica (debug)
[wasender_diag]
```

---

## 🔒 **Sicurezza e Best Practices**

### **Autenticazione Multi-Livello**
1. **WordPress Authentication**: Login utente standard
2. **Tenant Isolation**: Accesso dati isolato per tenant
3. **API Tokens**: Token unici per chiamate esterne
4. **Webhook Secrets**: Verifica provenienza messaggi
5. **Rate Limiting**: Protezione contro abusi

### **Validazione Input**
```php
// Sempre validare e sanitizzare input
$phone = sanitize_text_field($_POST['phone']);
$message = wp_kses_post($_POST['message']);

// Verificare nonce su operazioni sensibili
if (!wp_verify_nonce($_POST['nonce'], 'wasender_action')) {
    wp_die('Security check failed');
}
```

### **Gestione Errori**
```php
// Logging centralizzato
error_log("WAsender: " . $error_message);

// Response standardizzate
wp_send_json_error(['message' => 'Invalid tenant configuration']);
wp_send_json_success(['data' => $result]);
```

---

## 🚀 **Sviluppo Nuovi Moduli**

### **Template Modulo SPOKE**

```php
<?php
/**
 * Plugin Name: WAsender My Module
 * Description: Modulo custom per WAsender Ecosystem
 * Version: 1.0.0
 * Requires: wasenderapi-manager-pro
 */

// Prevent direct access
if (!defined('ABSPATH')) exit;

class WAsender_My_Module {
    
    public function __construct() {
        add_action('plugins_loaded', [$this, 'init']);
    }
    
    public function init() {
        // 1. Verificare dipendenza dall'HUB
        if (!class_exists('WAsender_Manager_Pro_Manager')) {
            add_action('admin_notices', [$this, 'missing_dependency_notice']);
            return;
        }
        
        // 2. Hook su messaggio globale
        add_action('wasender_global_webhook_message', [$this, 'handle_message'], 10, 2);
        
        // 3. Aggiungere tab dashboard (opzionale)
        add_filter('wasender_user_dashboard_tabs', [$this, 'add_dashboard_tab']);
        add_action('wasender_user_dashboard_content', [$this, 'render_dashboard_content'], 10, 2);
    }
    
    public function handle_message($message_data, $tenant) {
        // La tua logica di elaborazione messaggi
        if (strpos($message_data['message'], '!mycommand') === 0) {
            $this->process_my_command($message_data, $tenant);
        }
    }
    
    public function add_dashboard_tab($tabs) {
        $tabs['my_module'] = [
            'title' => '🔥 My Module',
            'priority' => 60,
            'is_hidden' => false
        ];
        return $tabs;
    }
    
    public function render_dashboard_content($active_tab, $tenant_config) {
        if ($active_tab !== 'my_module') return;
        
        // Render your interface here
        echo '<div class="wasender-card">';
        echo '<h3>🔥 My Module Interface</h3>';
        echo '<p>Tenant ID: ' . $tenant_config['tenant_id'] . '</p>';
        echo '</div>';
    }
    
    private function process_my_command($message_data, $tenant) {
        // Usare API condivise per inviare risposta
        $config = WAsender_Manager_Pro_User_Integration::get_current_user_tenant_config();
        
        if ($config && !empty($config['wasender_api_token'])) {
            // Inviare messaggio di risposta via API
            $this->send_whatsapp_message($config, $message_data['from'], 'Comando ricevuto!');
        }
    }
}

// Initialize plugin
new WAsender_My_Module();
```

---

## 📊 **Monitoraggio e Debug**

### **Log Files**
```bash
# WordPress standard
wp-content/debug.log

# Plugin-specific (se configurato)
wp-content/uploads/wasender-logs/
├── webhook.log          # Log webhook in entrata
├── api-calls.log        # Chiamate API esterne
├── tenant-activity.log  # Attività tenant
└── errors.log          # Errori sistema
```

### **Debug Endpoints**
```php
// Verifica stato sistema
GET /wp-json/wasender-manager/v1/system-status

// Test configurazione tenant
GET /wp-json/wasender-manager/v1/tenant/123/test

// Diagnostica QR
[wasender_diag] shortcode nella pagina
```

### **Monitoring Dashboard**
```php
// Nel wp-admin > WAsender Manager > Dashboard
- Messaggi processati oggi/mese
- Errori API recenti  
- Utilizzo per tenant
- Performance statistiche
- Log eventi in tempo reale
```

---

## 🎨 **Personalizzazione Tema**

### **CSS Classes**
```css
/* Contenitori principali */
.wasender-container         /* Wrapper generale */
.wasender-card             /* Card componenti */
.wasender-grid            /* Grid responsive */

/* Form elementi */  
.wasender-form            /* Form styling */
.wasender-form-group      /* Gruppi input */
.wasender-btn             /* Bottoni */
.wasender-btn-primary     /* Bottone primario */

/* QR Code elementi */
.wasender-qrcode          /* Container QR */
.wasender-qr-preview      /* Preview area */
.wasender-qr-options      /* Opzioni personalizzazione */

/* Dashboard */
.wasender-dashboard-tab   /* Tab dashboard */
.wasender-tab-content     /* Contenuto tab */
.wasender-stats-grid      /* Griglia statistiche */
```

### **Hooks per Temi**
```php
// Aggiungere CSS custom
add_action('wp_enqueue_scripts', function() {
    if (is_wasender_page()) {
        wp_enqueue_style('my-wasender-theme', get_template_directory_uri() . '/wasender-custom.css');
    }
});

// Modificare template
add_filter('wasender_qr_template', function($template, $type) {
    return locate_template(['wasender/qr-' . $type . '.php']) ?: $template;
}, 10, 2);
```

---

## 🔧 **Troubleshooting**

### **Problemi Comuni**

#### **1. Webhook Non Ricevuto**
```bash
# Verifica URL endpoint
curl -X POST https://wapower.weblabfactory.it/wp-json/whatsapp-triggers/v1/webhook \
  -H "Content-Type: application/json" \
  -H "X-Webhook-Secret: your_tenant_secret" \
  -d '{"message":"test"}'

# Controlla log PHP errors
tail -f wp-content/debug.log
```

#### **2. Tenant Non Trovato**
```php
// Debug tenant configuration
$tenant = WAsender_Manager_Pro_Tenant_Manager::get_tenant_by_secret($webhook_secret);
var_dump($tenant); // Deve restituire oggetto valido
```

#### **3. Dashboard Non Carica**
```php
// Verificare utente associato a tenant
$config = WAsender_Manager_Pro_User_Integration::get_current_user_tenant_config();
var_dump($config); // Deve restituire array configurazione
```

#### **4. API Calls Falliscono**
```php
// Test connettività API
$response = wp_remote_post($api_url, [
    'headers' => ['Authorization' => 'Bearer ' . $api_token],
    'body' => json_encode($data)
]);

if (is_wp_error($response)) {
    error_log('API Error: ' . $response->get_error_message());
}
```

### **Checklist Diagnostica**
- [ ] Plugin HUB attivato e configurato
- [ ] Tabelle database create correttamente
- [ ] URL webhook configurato su provider
- [ ] Segreti webhook corrispondenti
- [ ] Tenant associato a utente WordPress
- [ ] Token API validi e attivi
- [ ] Permessi file/directory corretti
- [ ] SSL certificato valido per webhook

---

## 📈 **Roadmap Sviluppo**

### **Versione 2.0** *(Q1 2025)*
- [ ] Unificazione tabelle conversazioni
- [ ] API REST completa per integrazioni esterne
- [ ] Sistema plugin marketplace interno
- [ ] Dashboard analytics avanzato
- [ ] Multi-language support

### **Versione 2.5** *(Q2 2025)*  
- [ ] Integrazione ChatGPT/AI per auto-responder
- [ ] Sistema webhook multipli per tenant
- [ ] Backup/restore configurazioni
- [ ] White-label completo per reseller

### **Versione 3.0** *(Q3 2025)*
- [ ] Microservices architecture
- [ ] Kubernetes deployment ready
- [ ] Real-time dashboard con WebSockets
- [ ] Advanced analytics con ML

---

## 📞 **Supporto e Contributi**

### **Documentazione Tecnica**
- 📖 **Plugin Documentation**: `/docs/` directory in ogni plugin
- 🔧 **API Reference**: Disponibile in `/docs/api/`
- 🎓 **Developer Guides**: Tutorial passo-passo per estensioni

### **Community & Support**
- 🐛 **Bug Reports**: GitHub Issues
- 💡 **Feature Requests**: GitHub Discussions  
- 📧 **Email Support**: developer@weblabfactory.it
- 💬 **Developer Chat**: Discord community

### **Contribuire al Progetto**
```bash
# Fork repository
git clone https://github.com/weblabfactory/wasender-ecosystem.git

# Creare feature branch
git checkout -b feature/my-awesome-feature

# Commit changes
git commit -m "feat: add awesome feature"

# Push e creare PR
git push origin feature/my-awesome-feature
```

---

## ©️ **Licenza e Crediti**

**Autore**: WebLab Factory  
**Licenza**: GPL v3.0  
**Versione Documentazione**: 1.0  
**Ultimo Aggiornamento**: Settembre 2025

---

*🚀 Questo README è un documento vivente che evolve con il progetto. Per suggerimenti o correzioni, apri una issue su GitHub!*