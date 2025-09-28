/**
 * WAsender QR Advanced - Frontend JavaScript
 * Versione: 1.1.0 - Script completo per plugin wasender-qr-advanced
 * Integrato con dashboard unificata e GeneratoreQR
 */

(function($) {
    'use strict';

    // ===============================
    // CONFIGURAZIONE E VARIABILI
    // ===============================
    
    const QrAdvanced = {
        // Stato dell'applicazione
        state: {
            currentQr: null,
            savedQrs: [],
            templates: [],
            isLoading: false,
            currentPage: 1,
            itemsPerPage: 6
        },
        
        // Configurazione
        config: {
            maxQrSize: 1024,
            minQrSize: 128,
            defaultColors: {
                foreground: '#000000',
                background: '#FFFFFF'
            },
            animationDuration: 300
        },
        
        // Elementi DOM cachati
        elements: {},
        
        // Inizializzazione
        init: function() {
            console.log('🚀 Inizializzazione WAsender QR Advanced...');
            
            this.cacheElements();
            this.bindEvents();
            this.loadInitialData();
            this.checkMainQrIntegration();
            this.initColorPickers();
            this.initRangeSliders();
            
            console.log('✅ QR Advanced inizializzato correttamente');
        },
        
        // Cache elementi DOM
        cacheElements: function() {
            this.elements = {
                // Containers principali
                container: $('#qr-advanced-tab-content'),
                
                // Status indicator
                statusLight: $('#qr-status-light'),
                statusText: $('#qr-status-text'),
                
                // Shortlink section
                shareableLink: $('#shareable-link'),
                copyShareableBtn: $('#copy-shareable-link'),
                createShortlinkBtn: $('#create-custom-shortlink'),
                shortlinkStats: $('#shortlink-stats'),
                
                // Template section
                templateSelector: $('#message-template-selector'),
                dynamicFields: $('#dynamic-fields-container'),
                templateActions: $('.template-actions'),
                composeBtn: $('#compose-message-btn'),
                previewBtn: $('#preview-template-btn'),
                templatePreview: $('#template-preview'),
                manageTemplatesBtn: $('#manage-templates-btn'),
                
                // Customization section
                qrPreview: $('#advanced-qr-preview'),
                qrColor: $('#qr-color'),
                qrBgColor: $('#qr-bg-color'),
                qrSize: $('#qr-size'),
                qrMargin: $('#qr-margin'),
                applyBtn: $('#apply-customizations-btn'),
                exportPngBtn: $('#export-qr-png-btn'),
                exportSvgBtn: $('#export-qr-svg-btn'),
                resetBtn: $('#reset-customizations-btn'),
                
                // Management section
                saveQrName: $('#save-qr-name'),
                saveQrBtn: $('#save-qr-btn'),
                savedQrsList: $('#saved-qrs-list'),
                qrSearch: $('#qr-search'),
                qrFilter: $('#qr-filter'),
                
                // Analytics
                totalQrGenerated: $('#total-qr-generated'),
                totalClicks: $('#total-clicks'),
                clicksToday: $('#clicks-today'),
                shortlinksActive: $('#shortlinks-active'),
                refreshAnalyticsBtn: $('#refresh-analytics-btn'),
                
                // Modal elements
                templateModal: $('#template-management-modal')
            };
        },
        
        // Bind eventi
        bindEvents: function() {
            const self = this;
            
            // Shortlink events
            this.elements.copyShareableBtn.on('click', () => this.copyShareableLink());
            this.elements.createShortlinkBtn.on('click', () => this.createCustomShortlink());
            
            // Template events
            this.elements.templateSelector.on('change', (e) => this.handleTemplateChange(e));
            this.elements.composeBtn.on('click', () => this.applyTemplate());
            this.elements.previewBtn.on('click', () => this.previewTemplate());
            this.elements.manageTemplatesBtn.on('click', () => this.openTemplateModal());
            
            // Customization events
            this.elements.qrColor.on('change', (e) => this.updateColorDisplay(e.target));
            this.elements.qrBgColor.on('change', (e) => this.updateColorDisplay(e.target));
            this.elements.qrSize.on('input', (e) => this.updateSizeDisplay(e.target));
            if (this.elements.qrMargin.length) {
                this.elements.qrMargin.on('input', (e) => this.updateMarginDisplay(e.target));
            }
            this.elements.applyBtn.on('click', () => this.applyCustomizations());
            this.elements.exportPngBtn.on('click', () => this.exportQrAsPng());
            this.elements.exportSvgBtn.on('click', () => this.exportQrAsSvg());
            this.elements.resetBtn.on('click', () => this.resetCustomizations());
            
            // Management events
            this.elements.saveQrBtn.on('click', () => this.saveCurrentQr());
            this.elements.qrSearch.on('input', () => this.filterSavedQrs());
            this.elements.qrFilter.on('change', () => this.filterSavedQrs());
            
            // Dynamic events for saved QRs
            $(document).on('click', '.load-qr-btn', (e) => this.loadSavedQr(e));
            $(document).on('click', '.delete-qr-btn', (e) => this.deleteSavedQr(e));
            $(document).on('click', '.copy-qr-link-btn', (e) => this.copySavedQrLink(e));
            
            // Analytics events
            this.elements.refreshAnalyticsBtn.on('click', () => this.loadAnalytics());
            
            // Modal events
            $('.modal-close').on('click', () => this.closeModals());
            $(document).on('keydown', (e) => {
                if (e.key === 'Escape') this.closeModals();
            });
            
            // Integrazione con generatore principale
            $(document).on('qrGenerated', (event, qrData) => this.handleMainQrGenerated(qrData));
            $(document).on('wasenderQrUpdated', (event, qrData) => this.handleMainQrGenerated(qrData));
            
            // Window events
            $(window).on('resize', () => this.handleResize());
        },
        
        // ===============================
        // CARICAMENTO DATI INIZIALI
        // ===============================
        
        loadInitialData: function() {
            this.loadSavedQrs();
            this.loadMessageTemplates();
            this.loadAnalytics();
        },
        
        loadSavedQrs: function() {
            this.setLoading(this.elements.savedQrsList, true, 'Caricamento QR Code salvati...');
            
            this.ajaxRequest('wasender_qr_advanced_get_saved_qrs', {}, (response) => {
                if (response.success) {
                    this.state.savedQrs = response.data || [];
                    this.renderSavedQrs();
                } else {
                    this.showError('Errore nel caricamento dei QR Code: ' + response.data);
                }
            });
        },
        
        loadMessageTemplates: function() {
            // Carica template predefiniti + custom
            const defaultTemplates = [
                {
                    id: 'welcome',
                    template_name: '👋 Benvenuto',
                    template_fields: JSON.stringify([
                        {name: 'nome_azienda', label: 'Nome Azienda', placeholder: 'La Tua Azienda'},
                        {name: 'settore', label: 'Settore', placeholder: 'es: Ristorante, Negozio...'}
                    ]),
                    template_message: 'Ciao! Benvenuto da {nome_azienda}! 👋\\n\\nSiamo un {settore} e saremo felici di aiutarti.\\n\\nScrivici per ricevere maggiori informazioni!'
                },
                {
                    id: 'support',
                    template_name: '🆘 Supporto',
                    template_fields: JSON.stringify([
                        {name: 'nome_supporto', label: 'Nome Operatore', placeholder: 'Marco'},
                        {name: 'orario_supporto', label: 'Orario Supporto', placeholder: '9-18'}
                    ]),
                    template_message: 'Ciao! Sono {nome_supporto} del supporto clienti 🆘\\n\\nSono disponibile dalle {orario_supporto} per aiutarti con qualsiasi domanda.\\n\\nCome posso assisterti oggi?'
                },
                {
                    id: 'promo',
                    template_name: '🎉 Promozione',
                    template_fields: JSON.stringify([
                        {name: 'offerta', label: 'Dettagli Offerta', placeholder: 'Sconto 20%'},
                        {name: 'scadenza', label: 'Scadenza', placeholder: '31/12/2024'}
                    ]),
                    template_message: '🎉 OFFERTA SPECIALE! 🎉\\n\\n{offerta}\\n\\nValida fino al {scadenza}\\n\\nNon perdere questa occasione! Contattaci subito per maggiori dettagli.'
                },
                {
                    id: 'info',
                    template_name: 'ℹ️ Informazioni',
                    template_fields: JSON.stringify([
                        {name: 'tipo_info', label: 'Tipo Informazione', placeholder: 'Orari, Prezzi, Servizi...'},
                        {name: 'contatto_extra', label: 'Contatto Aggiuntivo', placeholder: 'email@esempio.com'}
                    ]),
                    template_message: 'ℹ️ Informazioni su {tipo_info}\\n\\nPer ricevere dettagli completi, scrivici qui o contattaci a:\\n{contatto_extra}\\n\\nSaremo felici di aiutarti!'
                }
            ];
            
            // Carica template custom via AJAX
            this.ajaxRequest('wasender_qr_advanced_get_templates', {}, (response) => {
                if (response.success) {
                    const customTemplates = response.data || [];
                    this.state.templates = [...defaultTemplates, ...customTemplates];
                } else {
                    this.state.templates = defaultTemplates;
                }
                this.renderTemplateSelector();
            });
        },
        
        loadAnalytics: function() {
            this.ajaxRequest('wasender_qr_advanced_get_analytics', {}, (response) => {
                if (response.success) {
                    const data = response.data;
                    this.updateAnalyticsDisplay(data);
                }
            });
        },
        
        // ===============================
        // INTEGRAZIONE CON GENERATORE PRINCIPALE
        // ===============================
        
        checkMainQrIntegration: function() {
            // Controlla se c'è già un QR generato
            const mainQrUrl = $('#generated-url').val();
            
            if (mainQrUrl && !mainQrUrl.includes('Genera') && mainQrUrl.startsWith('http')) {
                this.handleMainQrGenerated({url: mainQrUrl});
            } else {
                this.updateStatusIndicator('waiting', '⏳ In attesa di QR Code dal generatore principale...');
            }
            
            // Polling periodico per controllare nuovi QR
            setInterval(() => {
                const currentUrl = $('#generated-url').val();
                if (currentUrl && currentUrl !== this.elements.shareableLink.val() && currentUrl.startsWith('http')) {
                    this.handleMainQrGenerated({url: currentUrl});
                }
            }, 2000);
        },
        
        handleMainQrGenerated: function(qrData) {
            if (qrData && qrData.url) {
                this.elements.shareableLink.val(qrData.url);
                this.updateStatusIndicator('active', '✅ QR Code disponibile dal generatore principale');
                
                // Applica personalizzazioni se già impostate
                if (this.hasCustomizations()) {
                    setTimeout(() => this.applyCustomizations(), 500);
                }
                
                this.showToast('🎉 Nuovo QR Code ricevuto! Ora puoi personalizzarlo.', 'success');
            }
        },
        
        updateStatusIndicator: function(status, text) {
            this.elements.statusLight.removeClass('active');
            if (status === 'active') {
                this.elements.statusLight.addClass('active');
            }
            this.elements.statusText.text(text);
        },
        
        // ===============================
        // GESTIONE SHORTLINKS
        // ===============================
        
        copyShareableLink: function() {
            const link = this.elements.shareableLink.val();
            
            if (!link || link.includes('Genera')) {
                this.showToast(wasenderQrAdvanced.strings.generateQrFirst, 'error');
                return;
            }
            
            this.copyToClipboard(link).then(() => {
                this.showToast(wasenderQrAdvanced.strings.linkCopied, 'success');
            }).catch(() => {
                this.showToast('Errore nella copia del link', 'error');
            });
        },
        
        createCustomShortlink: function() {
            const longUrl = this.elements.shareableLink.val();
            
            if (!longUrl || longUrl.includes('Genera')) {
                this.showToast(wasenderQrAdvanced.strings.generateQrFirst, 'error');
                return;
            }
            
            const customCode = prompt('Inserisci un codice personalizzato per il link breve (opzionale):');
            if (customCode === null) return;
            
            this.setButtonLoading(this.elements.createShortlinkBtn, true);
            
            this.ajaxRequest('wasender_qr_advanced_generate_shortlink', {
                long_url: longUrl,
                custom_code: customCode.trim(),
                title: 'QR Code WhatsApp'
            }, (response) => {
                if (response.success) {
                    this.elements.shareableLink.val(response.data.short_url);
                    this.showToast(wasenderQrAdvanced.strings.shortlinkGenerated, 'success');
                } else {
                    this.showToast('Errore: ' + response.data, 'error');
                }
            }, () => {
                this.setButtonLoading(this.elements.createShortlinkBtn, false);
            });
        },
        
        // ===============================
        // GESTIONE TEMPLATE
        // ===============================
        
        renderTemplateSelector: function() {
            let html = '<option value="">Seleziona un template...</option>';
            
            this.state.templates.forEach(template => {
                html += `<option value="${template.id || template.template_name}">${this.escapeHtml(template.template_name)}</option>`;
            });
            
            this.elements.templateSelector.html(html);
        },
        
        handleTemplateChange: function(event) {
            const selectedValue = $(event.target).val();
            
            if (!selectedValue) {
                this.elements.dynamicFields.empty().hide();
                this.elements.templateActions.hide();
                return;
            }
            
            const template = this.state.templates.find(t => (t.id || t.template_name) === selectedValue);
            if (!template) return;
            
            this.renderDynamicFields(template);
            this.elements.templateActions.show();
        },
        
        renderDynamicFields: function(template) {
            let fields = [];
            
            try {
                fields = JSON.parse(template.template_fields || '[]');
            } catch (error) {
                console.warn('Errore parsing template fields:', error);
                fields = [];
            }
            
            let html = '';
            fields.forEach(field => {
                html += `
                    <div class="field-group">
                        <label class="control-label" for="template_${field.name}">
                            ${this.escapeHtml(field.label)}
                        </label>
                        <input type="text" 
                               id="template_${field.name}" 
                               name="${field.name}"
                               placeholder="${this.escapeHtml(field.placeholder || '')}"
                               class="template-field">
                    </div>
                `;
            });
            
            this.elements.dynamicFields.html(html).show();
            this.elements.dynamicFields.data('template', template);
        },
        
        applyTemplate: function() {
            const template = this.elements.dynamicFields.data('template');
            if (!template) {
                this.showToast('Seleziona prima un template', 'error');
                return;
            }
            
            let message = template.template_message.replace(/\\n/g, '\\n');
            
            // Sostituisci placeholder
            this.elements.dynamicFields.find('.template-field').each((i, field) => {
                const $field = $(field);
                const fieldName = $field.attr('name');
                const fieldValue = $field.val() || $field.attr('placeholder');
                const placeholder = '{' + fieldName + '}';
                message = message.replace(new RegExp(this.escapeRegExp(placeholder), 'g'), fieldValue);
            });
            
            // Applica al campo principale se esiste
            const mainMessageField = $('#messageText');
            if (mainMessageField.length) {
                mainMessageField.val(message.replace(/\\n/g, '\\n'));
                this.showToast(wasenderQrAdvanced.strings.templateApplied, 'success');
                
                // Trigger evento per rigenerare QR
                mainMessageField.trigger('input').trigger('change');
            } else {
                // Mostra anteprima
                this.showTemplatePreview(message);
            }
        },
        
        previewTemplate: function() {
            const template = this.elements.dynamicFields.data('template');
            if (!template) return;
            
            let message = template.template_message.replace(/\\n/g, '\\n');
            
            // Sostituisci placeholder con valori o placeholder text
            this.elements.dynamicFields.find('.template-field').each((i, field) => {
                const $field = $(field);
                const fieldName = $field.attr('name');
                const fieldValue = $field.val() || `[${$field.attr('placeholder')}]`;
                const placeholder = '{' + fieldName + '}';
                message = message.replace(new RegExp(this.escapeRegExp(placeholder), 'g'), fieldValue);
            });
            
            this.showTemplatePreview(message);
        },
        
        showTemplatePreview: function(message) {
            const previewContent = $('#message-preview-content');
            previewContent.text(message.replace(/\\n/g, '\\n'));
            this.elements.templatePreview.show();
        },
        
        openTemplateModal: function() {
            this.elements.templateModal.show();
        },
        
        closeModals: function() {
            $('.wasender-modal').hide();
        },
        
        // ===============================
        // PERSONALIZZAZIONE QR
        // ===============================
        
        initColorPickers: function() {
            this.elements.qrColor.each((i, el) => this.updateColorDisplay(el));
            this.elements.qrBgColor.each((i, el) => this.updateColorDisplay(el));
        },
        
        initRangeSliders: function() {
            this.elements.qrSize.each((i, el) => this.updateSizeDisplay(el));
            if (this.elements.qrMargin.length) {
                this.elements.qrMargin.each((i, el) => this.updateMarginDisplay(el));
            }
        },
        
        updateColorDisplay: function(input) {
            const $input = $(input);
            const colorValue = $input.val();
            const $wrapper = $input.closest('.color-input-wrapper');
            const $valueSpan = $wrapper.find('.color-value');
            
            $valueSpan.text(colorValue.toUpperCase());
        },
        
        updateSizeDisplay: function(input) {
            const $input = $(input);
            const sizeValue = $input.val();
            const $wrapper = $input.closest('.size-input-wrapper');
            const $valueSpan = $wrapper.find('.size-value');
            
            $valueSpan.text(sizeValue + 'px');
        },
        
        updateMarginDisplay: function(input) {
            const $input = $(input);
            const marginValue = $input.val();
            const $wrapper = $input.closest('.margin-input-wrapper');
            const $valueSpan = $wrapper.find('.margin-value');
            
            $valueSpan.text(marginValue + 'px');
        },
        
        hasCustomizations: function() {
            return this.elements.qrColor.val() !== this.config.defaultColors.foreground ||
                   this.elements.qrBgColor.val() !== this.config.defaultColors.background ||
                   parseInt(this.elements.qrSize.val()) !== 256;
        },
        
        applyCustomizations: function() {
            const qrUrl = this.elements.shareableLink.val();
            
            if (!qrUrl || qrUrl.includes('Genera')) {
                this.showToast(wasenderQrAdvanced.strings.generateQrFirst, 'error');
                return;
            }
            
            const config = {
                url: qrUrl,
                color: this.elements.qrColor.val(),
                bgColor: this.elements.qrBgColor.val(),
                size: parseInt(this.elements.qrSize.val()),
                margin: this.elements.qrMargin.length ? parseInt(this.elements.qrMargin.val()) : 4
            };
            
            try {
                this.generateCustomQr(config);
                this.showToast(wasenderQrAdvanced.strings.customizationApplied, 'success');
            } catch (error) {
                console.error('Errore generazione QR:', error);
                this.showToast('Errore nella personalizzazione del QR Code', 'error');
            }
        },
        
        generateCustomQr: function(config) {
            const container = this.elements.qrPreview;
            container.empty();
            
            const canvas = document.createElement('canvas');
            
            this.state.currentQr = new QRious({
                element: canvas,
                value: config.url,
                size: config.size,
                foreground: config.color,
                background: config.bgColor,
                margin: config.margin || 4
            });
            
            container.append(canvas);
            
            // Salva configurazione per export/save
            this.state.currentQr.config = config;
            this.state.currentQr.canvas = canvas;
        },
        
        exportQrAsPng: function() {
            if (!this.state.currentQr || !this.state.currentQr.canvas) {
                this.showToast('Applica prima le personalizzazioni al QR Code', 'error');
                return;
            }
            
            try {
                const canvas = this.state.currentQr.canvas;
                const link = document.createElement('a');
                link.download = `qr-whatsapp-${Date.now()}.png`;
                link.href = canvas.toDataURL('image/png');
                link.click();
                
                this.showToast(wasenderQrAdvanced.strings.exportSuccess, 'success');
            } catch (error) {
                console.error('Errore export PNG:', error);
                this.showToast('Errore durante l\\'export del PNG', 'error');
            }
        },
        
        exportQrAsSvg: function() {
            if (!this.state.currentQr) {
                this.showToast('Applica prima le personalizzazioni al QR Code', 'error');
                return;
            }
            
            try {
                // Genera SVG usando la libreria QRious se supportata
                const svgData = this.generateSvgFromQr(this.state.currentQr.config);
                const blob = new Blob([svgData], {type: 'image/svg+xml'});
                const url = URL.createObjectURL(blob);
                
                const link = document.createElement('a');
                link.download = `qr-whatsapp-${Date.now()}.svg`;
                link.href = url;
                link.click();
                
                URL.revokeObjectURL(url);
                this.showToast('QR Code esportato come SVG!', 'success');
            } catch (error) {
                console.error('Errore export SVG:', error);
                this.showToast('Errore durante l\\'export del SVG', 'error');
            }
        },
        
        generateSvgFromQr: function(config) {
            // Implementazione base SVG - può essere migliorata
            return `
                <svg xmlns="http://www.w3.org/2000/svg" width="${config.size}" height="${config.size}">
                    <rect width="100%" height="100%" fill="${config.bgColor}"/>
                    <!-- QR data would be generated here -->
                    <text x="50%" y="50%" text-anchor="middle" fill="${config.color}">QR Code</text>
                </svg>
            `;
        },
        
        resetCustomizations: function() {
            this.elements.qrColor.val(this.config.defaultColors.foreground);
            this.elements.qrBgColor.val(this.config.defaultColors.background);
            this.elements.qrSize.val(256);
            if (this.elements.qrMargin.length) {
                this.elements.qrMargin.val(4);
            }
            
            this.initColorPickers();
            this.initRangeSliders();
            
            // Rimuovi QR personalizzato
            this.elements.qrPreview.html(`
                <div class="qr-placeholder">
                    <div class="placeholder-icon">📱</div>
                    <div class="placeholder-text">Il QR personalizzato apparirà qui...</div>
                    <div class="placeholder-hint">Genera un QR Code e applica le personalizzazioni</div>
                </div>
            `);
            
            this.state.currentQr = null;
            this.showToast('Personalizzazioni resettate', 'success');
        },
        
        // ===============================
        // GESTIONE QR SALVATI
        // ===============================
        
        saveCurrentQr: function() {
            const qrName = this.elements.saveQrName.val().trim();
            
            if (!qrName) {
                this.showToast(wasenderQrAdvanced.strings.nameRequired, 'error');
                this.elements.saveQrName.focus();
                return;
            }
            
            if (!this.state.currentQr || !this.state.currentQr.config) {
                this.showToast('Genera e personalizza un QR Code prima di salvarlo', 'error');
                return;
            }
            
            this.setButtonLoading(this.elements.saveQrBtn, true);
            
            const qrConfig = JSON.stringify({
                type: 'advanced',
                color: this.state.currentQr.config.color,
                bgColor: this.state.currentQr.config.bgColor,
                size: this.state.currentQr.config.size,
                margin: this.state.currentQr.config.margin
            });
            
            this.ajaxRequest('wasender_qr_advanced_save_qr', {
                qr_name: qrName,
                qr_config: qrConfig,
                qr_url: this.state.currentQr.config.url,
                short_url: this.elements.shareableLink.val()
            }, (response) => {
                if (response.success) {
                    this.showToast(wasenderQrAdvanced.strings.qrSaved, 'success');
                    this.elements.saveQrName.val('');
                    this.loadSavedQrs();
                } else {
                    this.showToast('Errore: ' + response.data, 'error');
                }
            }, () => {
                this.setButtonLoading(this.elements.saveQrBtn, false);
            });
        },
        
        renderSavedQrs: function() {
            const container = this.elements.savedQrsList;
            
            if (this.state.savedQrs.length === 0) {
                container.html(`
                    <div class="loading-placeholder">
                        📱 Nessun QR Code salvato ancora.<br>
                        <small>Genera un QR Code e salvalo per iniziare la tua libreria personale!</small>
                    </div>
                `);
                return;
            }
            
            // Applica filtri
            const filteredQrs = this.getFilteredQrs();
            
            let html = '';
            filteredQrs.forEach(qr => {
                const createdDate = new Date(qr.created_at).toLocaleDateString('it-IT');
                const qrConfig = this.parseJsonSafely(qr.qr_config);
                
                html += `
                    <div class="saved-qr-item" data-qr-id="${qr.id}">
                        <div class="qr-item-header">
                            <h6 class="qr-item-title">${this.escapeHtml(qr.qr_name)}</h6>
                            <span class="qr-item-date">${createdDate}</span>
                        </div>
                        
                        <div class="qr-item-preview">
                            <canvas class="saved-qr-canvas" width="80" height="80" data-url="${this.escapeHtml(qr.qr_url || '')}"></canvas>
                        </div>
                        
                        <div class="qr-item-info">
                            <div class="qr-info-item">
                                <span class="qr-info-label">Click:</span>
                                <span>${qr.clicks || 0}</span>
                            </div>
                            <div class="qr-info-item">
                                <span class="qr-info-label">Tipo:</span>
                                <span>${qrConfig.type || 'Standard'}</span>
                            </div>
                        </div>
                        
                        <div class="qr-item-actions">
                            <button class="btn btn-primary load-qr-btn" data-qr-id="${qr.id}">
                                <span class="btn-icon">📱</span> Carica
                            </button>
                            <button class="btn btn-secondary copy-qr-link-btn" data-qr-url="${this.escapeHtml(qr.qr_url || '')}">
                                <span class="btn-icon">📋</span> Copia Link
                            </button>
                            <button class="btn btn-secondary delete-qr-btn" data-qr-id="${qr.id}">
                                <span class="btn-icon">🗑️</span> Elimina
                            </button>
                        </div>
                    </div>
                `;
            });
            
            container.html(html);
            
            // Genera preview QR
            setTimeout(() => this.generateSavedQrPreviews(), 100);
        },
        
        generateSavedQrPreviews: function() {
            $('.saved-qr-canvas').each((i, canvas) => {
                const qrUrl = $(canvas).data('url');
                
                if (qrUrl && qrUrl.startsWith('http')) {
                    try {
                        new QRious({
                            element: canvas,
                            value: qrUrl,
                            size: 80,
                            foreground: '#333333',
                            background: '#ffffff'
                        });
                    } catch (error) {
                        console.warn('Errore generazione preview QR:', error);
                        $(canvas).parent().html('<span style="color: #999;">Preview non disponibile</span>');
                    }
                }
            });
        },
        
        getFilteredQrs: function() {
            let filtered = [...this.state.savedQrs];
            
            // Filtro ricerca
            const searchTerm = this.elements.qrSearch.val().toLowerCase();
            if (searchTerm) {
                filtered = filtered.filter(qr => 
                    qr.qr_name.toLowerCase().includes(searchTerm) ||
                    (qr.qr_url && qr.qr_url.toLowerCase().includes(searchTerm))
                );
            }
            
            // Filtro tipo
            const filterType = this.elements.qrFilter.val();
            if (filterType === 'recent') {
                filtered.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
            } else if (filterType === 'popular') {
                filtered.sort((a, b) => (b.clicks || 0) - (a.clicks || 0));
            } else if (filterType === 'custom') {
                filtered = filtered.filter(qr => {
                    const config = this.parseJsonSafely(qr.qr_config);
                    return config.type === 'advanced';
                });
            }
            
            return filtered;
        },
        
        filterSavedQrs: function() {
            this.renderSavedQrs();
        },
        
        loadSavedQr: function(event) {
            const qrId = $(event.target).closest('.load-qr-btn').data('qr-id');
            const qrData = this.state.savedQrs.find(qr => qr.id == qrId);
            
            if (!qrData) {
                this.showToast('QR Code non trovato', 'error');
                return;
            }
            
            try {
                const qrConfig = this.parseJsonSafely(qrData.qr_config);
                
                // Applica configurazioni
                if (qrConfig.color) this.elements.qrColor.val(qrConfig.color);
                if (qrConfig.bgColor) this.elements.qrBgColor.val(qrConfig.bgColor);
                if (qrConfig.size) this.elements.qrSize.val(qrConfig.size);
                if (qrConfig.margin && this.elements.qrMargin.length) {
                    this.elements.qrMargin.val(qrConfig.margin);
                }
                
                // Aggiorna display
                this.initColorPickers();
                this.initRangeSliders();
                
                // Carica URL
                if (qrData.short_url) {
                    this.elements.shareableLink.val(qrData.short_url);
                } else if (qrData.qr_url) {
                    this.elements.shareableLink.val(qrData.qr_url);
                }
                
                // Applica personalizzazioni se c'è un URL
                if (qrData.qr_url) {
                    setTimeout(() => this.applyCustomizations(), 200);
                }
                
                this.showToast(wasenderQrAdvanced.strings.qrLoaded, 'success');
                
            } catch (error) {
                console.error('Errore caricamento QR:', error);
                this.showToast('Errore nel caricamento del QR Code', 'error');
            }
        },
        
        deleteSavedQr: function(event) {
            const qrId = $(event.target).closest('.delete-qr-btn').data('qr-id');
            
            if (!confirm(wasenderQrAdvanced.strings.confirmDelete)) {
                return;
            }
            
            const $btn = $(event.target).closest('.delete-qr-btn');
            this.setButtonLoading($btn, true);
            
            this.ajaxRequest('wasender_qr_advanced_delete_qr', {
                qr_id: qrId
            }, (response) => {
                if (response.success) {
                    this.showToast(wasenderQrAdvanced.strings.qrDeleted, 'success');
                    this.state.savedQrs = this.state.savedQrs.filter(qr => qr.id != qrId);
                    this.renderSavedQrs();
                } else {
                    this.showToast('Errore: ' + response.data, 'error');
                }
            }, () => {
                this.setButtonLoading($btn, false);
            });
        },
        
        copySavedQrLink: function(event) {
            const qrUrl = $(event.target).closest('.copy-qr-link-btn').data('qr-url');
            
            if (!qrUrl) {
                this.showToast('Link non disponibile', 'error');
                return;
            }
            
            this.copyToClipboard(qrUrl).then(() => {
                this.showToast(wasenderQrAdvanced.strings.linkCopied, 'success');
            });
        },
        
        // ===============================
        // ANALYTICS
        // ===============================
        
        updateAnalyticsDisplay: function(data) {
            this.elements.totalQrGenerated.text(data.total_qr || 0);
            this.elements.totalClicks.text(data.total_clicks || 0);
            this.elements.clicksToday.text(data.clicks_today || 0);
            this.elements.shortlinksActive.text(data.shortlinks_active || 0);
        },
        
        // ===============================
        // UTILITY FUNCTIONS
        // ===============================
        
        ajaxRequest: function(action, data, successCallback, completeCallback) {
            const requestData = {
                action: action,
                nonce: wasenderQrAdvanced.nonce,
                ...data
            };
            
            $.ajax({
                url: wasenderQrAdvanced.ajaxurl,
                type: 'POST',
                data: requestData,
                success: successCallback || function(response) {
                    console.log('AJAX Success:', response);
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    this.showToast('Errore di connessione: ' + error, 'error');
                }.bind(this),
                complete: completeCallback || function() {}
            });
        },
        
        showToast: function(message, type = 'success') {
            // Rimuovi toast esistenti
            $('.qr-advanced-toast').remove();
            
            const toastClass = `qr-advanced-toast ${type === 'error' ? 'error' : (type === 'warning' ? 'warning' : '')}`;
            const toast = $(`<div class="${toastClass}">${this.escapeHtml(message)}</div>`);
            
            $('body').append(toast);
            
            // Mostra con animazione
            setTimeout(() => toast.addClass('show'), 100);
            
            // Nascondi dopo 4 secondi
            setTimeout(() => {
                toast.removeClass('show');
                setTimeout(() => toast.remove(), this.config.animationDuration);
            }, 4000);
        },
        
        setLoading: function($element, isLoading, message = 'Caricamento...') {
            if (isLoading) {
                $element.html(`
                    <div class="loading-placeholder">
                        <div class="loading-spinner">⏳</div>
                        ${message}
                    </div>
                `);
            }
        },
        
        setButtonLoading: function($button, isLoading) {
            if (isLoading) {
                if (!$button.data('original-html')) {
                    $button.data('original-html', $button.html());
                }
                $button.addClass('loading').prop('disabled', true);
            } else {
                const originalHtml = $button.data('original-html');
                if (originalHtml) {
                    $button.html(originalHtml).removeClass('loading').prop('disabled', false);
                }
            }
        },
        
        copyToClipboard: function(text) {
            return new Promise((resolve, reject) => {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(resolve).catch(reject);
                } else {
                    // Fallback
                    const textArea = document.createElement('textarea');
                    textArea.value = text;
                    textArea.style.position = 'fixed';
                    textArea.style.opacity = '0';
                    document.body.appendChild(textArea);
                    textArea.select();
                    
                    try {
                        const successful = document.execCommand('copy');
                        document.body.removeChild(textArea);
                        if (successful) resolve();
                        else reject(new Error('Copy command failed'));
                    } catch (err) {
                        document.body.removeChild(textArea);
                        reject(err);
                    }
                }
            });
        },
        
        escapeHtml: function(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        },
        
        escapeRegExp: function(string) {
            return string.replace(/[.*+?^${}()|[\\]\\\\]/g, '\\\\$&');
        },
        
        parseJsonSafely: function(jsonString) {
            try {
                return JSON.parse(jsonString || '{}');
            } catch (error) {
                return {};
            }
        },
        
        showError: function(message) {
            console.error('QR Advanced Error:', message);
            this.showToast(message, 'error');
        },
        
        handleResize: function() {
            // Handle responsive behavior if needed
        }
    };

    // ===============================
    // INIZIALIZZAZIONE
    // ===============================
    
    $(document).ready(function() {
        // Controllo se siamo nella tab QR Advanced
        if ($('#qr-advanced-tab-content').length > 0) {
            QrAdvanced.init();
        }
        
        // Esposizione API globale per integrazione
        window.wasenderQrAdvanced = {
            loadQrFromMain: function(qrUrl) {
                if (QrAdvanced.elements.shareableLink) {
                    QrAdvanced.elements.shareableLink.val(qrUrl);
                    QrAdvanced.handleMainQrGenerated({url: qrUrl});
                }
            },
            
            getCurrentQr: function() {
                return QrAdvanced.state.currentQr;
            },
            
            applyCustomizations: function() {
                QrAdvanced.applyCustomizations();
            },
            
            showToast: function(message, type) {
                QrAdvanced.showToast(message, type);
            },
            
            getSavedQrs: function() {
                return QrAdvanced.state.savedQrs;
            }
        };
    });

})(jQuery);