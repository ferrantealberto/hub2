/**
 * WAsender QR Advanced - Dashboard Integration JavaScript
 * Versione: 1.0.0 - Script per funzionalità QR Advanced nella dashboard unificata
 */

(function($) {
    'use strict';

    // ===============================
    // VARIABILI GLOBALI
    // ===============================
    
    let currentQrData = null;
    let currentQrCode = null;
    let savedQrList = [];
    let templateList = [];
    let isGeneratingShortlink = false;

    // ===============================
    // INIZIALIZZAZIONE
    // ===============================
    
    $(document).ready(function() {
        initQrAdvanced();
    });

    function initQrAdvanced() {
        // Controllo se siamo nella tab QR Advanced
        if ($('#qr-advanced-tab-content').length === 0) {
            return;
        }

        console.log('🚀 Inizializzazione QR Advanced...');
        
        // Bind eventi
        bindEvents();
        
        // Carica dati iniziali
        loadQrAdvancedData();
        loadMessageTemplates();
        
        // Inizializza componenti
        initColorPickers();
        initSizeSlider();
        initQrPreview();
        
        console.log('✅ QR Advanced inizializzato correttamente');
    }

    // ===============================
    // EVENT BINDING
    // ===============================
    
    function bindEvents() {
        // Shortlink controls
        $('#copy-shareable-link').on('click', copyShareableLink);
        $('#create-custom-shortlink').on('click', createCustomShortlink);
        
        // Template controls
        $('#message-template-selector').on('change', handleTemplateChange);
        $('#compose-message-btn').on('click', applyTemplate);
        
        // Customization controls
        $('#qr-color, #qr-bg-color').on('change', updateColorValue);
        $('#qr-size').on('input', updateSizeValue);
        $('#apply-customizations-btn').on('click', applyCustomizations);
        $('#export-qr-png-btn').on('click', exportQrAsPng);
        
        // Management controls
        $('#save-qr-btn').on('click', saveCurrentQr);
        $(document).on('click', '.load-qr-btn', loadSavedQr);
        $(document).on('click', '.delete-qr-btn', deleteSavedQr);
        $(document).on('click', '.copy-qr-link-btn', copySavedQrLink);
        
        // Integrazione con Generatore QR principale
        $(document).on('qrGenerated', handleMainQrGenerated);
    }

    // ===============================
    // CARICAMENTO DATI
    // ===============================
    
    function loadQrAdvancedData() {
        showLoading('#saved-qrs-list', 'Caricamento QR salvati...');
        
        $.ajax({
            url: wasenderQrAdvanced.ajaxurl,
            type: 'POST',
            data: {
                action: 'wasender_qr_advanced_get_data',
                nonce: wasenderQrAdvanced.nonce
            },
            success: function(response) {
                if (response.success) {
                    savedQrList = response.data.saved_qrs || [];
                    templateList = response.data.templates || [];
                    
                    renderSavedQrList();
                    renderTemplateSelector();
                } else {
                    showError('Errore nel caricamento dati: ' + response.data);
                }
            },
            error: function(xhr, status, error) {
                showError('Errore di connessione: ' + error);
            }
        });
    }

    function loadMessageTemplates() {
        // Template predefiniti integrati
        const defaultTemplates = [
            {
                id: 'welcome',
                template_name: '👋 Benvenuto',
                template_fields: JSON.stringify([
                    {name: 'nome_azienda', label: 'Nome Azienda', placeholder: 'La Tua Azienda'},
                    {name: 'settore', label: 'Settore', placeholder: 'es: Ristorante, Negozio...'}
                ]),
                template_message: 'Ciao! Benvenuto da {nome_azienda}! 👋\n\nSiamo un {settore} e saremo felici di aiutarti.\n\nScrivici per ricevere maggiori informazioni!'
            },
            {
                id: 'support',
                template_name: '🆘 Supporto',
                template_fields: JSON.stringify([
                    {name: 'nome_supporto', label: 'Nome Operatore', placeholder: 'Marco'},
                    {name: 'orario_supporto', label: 'Orario Supporto', placeholder: '9-18'}
                ]),
                template_message: 'Ciao! Sono {nome_supporto} del supporto clienti 🆘\n\nSono disponibile dalle {orario_supporto} per aiutarti con qualsiasi domanda.\n\nCome posso assisterti oggi?'
            },
            {
                id: 'promo',
                template_name: '🎉 Promozione',
                template_fields: JSON.stringify([
                    {name: 'offerta', label: 'Dettagli Offerta', placeholder: 'Sconto 20%'},
                    {name: 'scadenza', label: 'Scadenza', placeholder: '31/12/2024'}
                ]),
                template_message: '🎉 OFFERTA SPECIALE! 🎉\n\n{offerta}\n\nValidita fino al {scadenza}\n\nNon perdere questa occasione! Contattaci subito per maggiori dettagli.'
            },
            {
                id: 'info',
                template_name: 'ℹ️ Informazioni',
                template_fields: JSON.stringify([
                    {name: 'tipo_info', label: 'Tipo Informazione', placeholder: 'Orari, Prezzi, Servizi...'},
                    {name: 'contatto_extra', label: 'Contatto Aggiuntivo', placeholder: 'email@esempio.com'}
                ]),
                template_message: 'ℹ️ Informazioni su {tipo_info}\n\nPer ricevere dettagli completi, scrivici qui o contattaci a:\n{contatto_extra}\n\nSaremo felici di aiutarti!'
            }
        ];

        // Combina template predefiniti con quelli custom del tenant
        const allTemplates = [...defaultTemplates, ...templateList];
        templateList = allTemplates;
        
        renderTemplateSelector();
    }

    // ===============================
    // RENDERING
    // ===============================
    
    function renderSavedQrList() {
        const container = $('#saved-qrs-list');
        
        if (savedQrList.length === 0) {
            container.html(`
                <div class="loading-placeholder">
                    📱 Nessun QR Code salvato ancora.<br>
                    <small>Genera un QR Code e salvalo per iniziare la tua libreria personale!</small>
                </div>
            `);
            return;
        }

        let html = '';
        savedQrList.forEach(function(qr) {
            const createdDate = new Date(qr.created_at).toLocaleDateString('it-IT');
            const qrConfig = qr.qr_config ? JSON.parse(qr.qr_config) : {};
            
            html += `
                <div class="saved-qr-item" data-qr-id="${qr.id}">
                    <div class="qr-item-header">
                        <h6 class="qr-item-title">${escapeHtml(qr.qr_name)}</h6>
                        <span class="qr-item-date">${createdDate}</span>
                    </div>
                    
                    <div class="qr-item-preview">
                        <canvas class="saved-qr-canvas" width="80" height="80"></canvas>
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
                        <button class="btn btn-secondary copy-qr-link-btn" data-qr-url="${escapeHtml(qr.qr_url || '')}">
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
        
        // Genera preview QR per ogni item salvato
        generateSavedQrPreviews();
    }

    function renderTemplateSelector() {
        const selector = $('#message-template-selector');
        let html = '<option value="">Seleziona un template...</option>';
        
        templateList.forEach(function(template) {
            html += `<option value="${template.id || template.template_name}">${escapeHtml(template.template_name)}</option>`;
        });
        
        selector.html(html);
    }

    function generateSavedQrPreviews() {
        $('.saved-qr-canvas').each(function() {
            const canvas = this;
            const qrItem = $(this).closest('.saved-qr-item');
            const qrId = qrItem.data('qr-id');
            const qrData = savedQrList.find(qr => qr.id == qrId);
            
            if (qrData && qrData.qr_url) {
                try {
                    const qr = new QRious({
                        element: canvas,
                        value: qrData.qr_url,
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
    }

    // ===============================
    // SHORTLINK FUNCTIONALITY
    // ===============================
    
    function copyShareableLink() {
        const shareableLink = $('#shareable-link').val();
        
        if (!shareableLink || shareableLink.includes('Genera un QR Code')) {
            showToast(wasenderQrAdvanced.strings.generateQrFirst, 'error');
            return;
        }

        copyToClipboard(shareableLink).then(function() {
            showToast(wasenderQrAdvanced.strings.linkCopied, 'success');
        });
    }

    function createCustomShortlink() {
        const longUrl = $('#shareable-link').val();
        
        if (!longUrl || longUrl.includes('Genera un QR Code')) {
            showToast(wasenderQrAdvanced.strings.generateQrFirst, 'error');
            return;
        }

        const customCode = prompt('Inserisci un codice personalizzato per il link breve (opzionale):');
        if (customCode === null) return; // Utente ha cancellato

        if (isGeneratingShortlink) return;
        isGeneratingShortlink = true;

        const btn = $('#create-custom-shortlink');
        const originalText = btn.html();
        btn.addClass('loading').html('<span class="btn-icon">⏳</span> Generando...');

        $.ajax({
            url: wasenderQrAdvanced.ajaxurl,
            type: 'POST',
            data: {
                action: 'wasender_qr_advanced_generate_shortlink',
                nonce: wasenderQrAdvanced.nonce,
                long_url: longUrl,
                custom_code: customCode.trim(),
                title: 'QR Code WhatsApp'
            },
            success: function(response) {
                if (response.success) {
                    $('#shareable-link').val(response.data.short_url);
                    showToast(wasenderQrAdvanced.strings.shortlinkGenerated, 'success');
                } else {
                    showToast('Errore: ' + response.data, 'error');
                }
            },
            error: function() {
                showToast('Errore di connessione', 'error');
            },
            complete: function() {
                btn.removeClass('loading').html(originalText);
                isGeneratingShortlink = false;
            }
        });
    }

    // ===============================
    // TEMPLATE FUNCTIONALITY
    // ===============================
    
    function handleTemplateChange() {
        const selectedValue = $(this).val();
        const fieldsContainer = $('#dynamic-fields-container');
        const actionsContainer = $('.template-actions');
        
        if (!selectedValue) {
            fieldsContainer.empty();
            actionsContainer.hide();
            return;
        }

        const template = templateList.find(t => (t.id || t.template_name) === selectedValue);
        if (!template) return;

        // Parse template fields
        let fields = [];
        try {
            fields = JSON.parse(template.template_fields || '[]');
        } catch (error) {
            console.warn('Errore parsing template fields:', error);
        }

        // Genera campi dinamici
        let html = '';
        if (fields.length > 0) {
            fields.forEach(function(field) {
                html += `
                    <div class="field-group">
                        <label class="control-label" for="template_${field.name}">
                            ${escapeHtml(field.label)}
                        </label>
                        <input type="text" 
                               id="template_${field.name}" 
                               name="${field.name}"
                               placeholder="${escapeHtml(field.placeholder || '')}"
                               class="template-field">
                    </div>
                `;
            });
        }

        fieldsContainer.html(html);
        actionsContainer.show();
        
        // Store template data
        fieldsContainer.data('template', template);
    }

    function applyTemplate() {
        const fieldsContainer = $('#dynamic-fields-container');
        const template = fieldsContainer.data('template');
        
        if (!template) {
            showToast('Seleziona prima un template', 'error');
            return;
        }

        let message = template.template_message;
        
        // Sostituisci placeholder con valori dei campi
        fieldsContainer.find('.template-field').each(function() {
            const fieldName = $(this).attr('name');
            const fieldValue = $(this).val() || $(this).attr('placeholder');
            const placeholder = '{' + fieldName + '}';
            message = message.replace(new RegExp(placeholder, 'g'), fieldValue);
        });

        // Applica il messaggio al form QR principale se esiste
        const mainMessageField = $('#messageText');
        if (mainMessageField.length) {
            mainMessageField.val(message);
            showToast(wasenderQrAdvanced.strings.templateApplied, 'success');
        } else {
            // Fallback: mostra il messaggio generato
            alert('Messaggio generato:\n\n' + message);
        }
    }

    // ===============================
    // CUSTOMIZATION FUNCTIONALITY
    // ===============================
    
    function initColorPickers() {
        $('#qr-color, #qr-bg-color').each(function() {
            updateColorValue.call(this);
        });
    }

    function initSizeSlider() {
        updateSizeValue.call($('#qr-size')[0]);
    }

    function initQrPreview() {
        // Ascolta gli eventi del generatore QR principale
        if (typeof window.wasenderMainQr !== 'undefined') {
            // Se il QR principale è già stato generato, mostra nella preview advanced
            updateAdvancedPreview();
        }
    }

    function updateColorValue() {
        const colorInput = $(this);
        const colorValue = colorInput.val();
        const wrapper = colorInput.closest('.color-input-wrapper');
        const valueSpan = wrapper.find('.color-value');
        
        valueSpan.text(colorValue.toUpperCase());
    }

    function updateSizeValue() {
        const sizeInput = $(this);
        const sizeValue = sizeInput.val();
        const wrapper = sizeInput.closest('.size-input-wrapper');
        const valueSpan = wrapper.find('.size-value');
        
        valueSpan.text(sizeValue + 'px');
    }

    function applyCustomizations() {
        const qrColor = $('#qr-color').val();
        const qrBgColor = $('#qr-bg-color').val();
        const qrSize = parseInt($('#qr-size').val());
        
        // Ottieni URL del QR corrente dal generatore principale
        const mainGeneratedUrl = $('#generated-url').val();
        if (!mainGeneratedUrl || mainGeneratedUrl.includes('Genera')) {
            showToast(wasenderQrAdvanced.strings.generateQrFirst, 'error');
            return;
        }

        // Genera QR personalizzato nella preview advanced
        const previewContainer = $('#advanced-qr-preview');
        previewContainer.html('');
        
        try {
            const canvas = document.createElement('canvas');
            currentQrCode = new QRious({
                element: canvas,
                value: mainGeneratedUrl,
                size: qrSize,
                foreground: qrColor,
                background: qrBgColor
            });
            
            previewContainer.append(canvas);
            
            // Salva i dati QR correnti per export/save
            currentQrData = {
                url: mainGeneratedUrl,
                color: qrColor,
                bgColor: qrBgColor,
                size: qrSize,
                canvas: canvas
            };
            
            showToast(wasenderQrAdvanced.strings.customizationApplied, 'success');
            
        } catch (error) {
            console.error('Errore generazione QR personalizzato:', error);
            showToast('Errore nella personalizzazione del QR Code', 'error');
        }
    }

    function exportQrAsPng() {
        if (!currentQrCode || !currentQrData) {
            showToast('Applica prima le personalizzazioni al QR Code', 'error');
            return;
        }

        try {
            const canvas = currentQrData.canvas;
            const link = document.createElement('a');
            link.download = 'qr-whatsapp-personalizzato.png';
            link.href = canvas.toDataURL('image/png');
            link.click();
            
            showToast(wasenderQrAdvanced.strings.exportSuccess, 'success');
            
        } catch (error) {
            console.error('Errore export PNG:', error);
            showToast('Errore durante l\'export del PNG', 'error');
        }
    }

    // ===============================
    // MANAGEMENT FUNCTIONALITY
    // ===============================
    
    function saveCurrentQr() {
        const qrName = $('#save-qr-name').val().trim();
        
        if (!qrName) {
            showToast(wasenderQrAdvanced.strings.nameRequired, 'error');
            $('#save-qr-name').focus();
            return;
        }

        if (!currentQrData) {
            showToast('Genera e personalizza un QR Code prima di salvarlo', 'error');
            return;
        }

        const btn = $('#save-qr-btn');
        const originalText = btn.html();
        btn.addClass('loading').html('<span class="btn-icon">💾</span> Salvando...');

        const qrConfig = JSON.stringify({
            type: 'advanced',
            color: currentQrData.color,
            bgColor: currentQrData.bgColor,
            size: currentQrData.size
        });

        $.ajax({
            url: wasenderQrAdvanced.ajaxurl,
            type: 'POST',
            data: {
                action: 'wasender_qr_advanced_save_qr',
                nonce: wasenderQrAdvanced.nonce,
                qr_name: qrName,
                qr_config: qrConfig,
                qr_url: currentQrData.url,
                short_url: $('#shareable-link').val()
            },
            success: function(response) {
                if (response.success) {
                    showToast(wasenderQrAdvanced.strings.qrSaved, 'success');
                    $('#save-qr-name').val('');
                    
                    // Ricarica la lista QR salvati
                    loadQrAdvancedData();
                } else {
                    showToast('Errore: ' + response.data, 'error');
                }
            },
            error: function() {
                showToast('Errore di connessione', 'error');
            },
            complete: function() {
                btn.removeClass('loading').html(originalText);
            }
        });
    }

    function loadSavedQr() {
        const qrId = $(this).data('qr-id');
        const qrData = savedQrList.find(qr => qr.id == qrId);
        
        if (!qrData) {
            showToast('QR Code non trovato', 'error');
            return;
        }

        try {
            // Carica configurazione QR
            const qrConfig = qrData.qr_config ? JSON.parse(qrData.qr_config) : {};
            
            // Applica ai controlli di personalizzazione
            if (qrConfig.color) $('#qr-color').val(qrConfig.color);
            if (qrConfig.bgColor) $('#qr-bg-color').val(qrConfig.bgColor);
            if (qrConfig.size) $('#qr-size').val(qrConfig.size);
            
            // Aggiorna display valori
            updateColorValue.call($('#qr-color')[0]);
            updateColorValue.call($('#qr-bg-color')[0]);
            updateSizeValue.call($('#qr-size')[0]);
            
            // Carica URL nel campo condivisibile
            if (qrData.short_url) {
                $('#shareable-link').val(qrData.short_url);
            } else if (qrData.qr_url) {
                $('#shareable-link').val(qrData.qr_url);
            }
            
            // Se c'è un URL, applica le personalizzazioni
            if (qrData.qr_url) {
                // Simula la presenza di un QR generato nel main generator
                $('#generated-url').val(qrData.qr_url);
                
                // Applica le personalizzazioni
                setTimeout(applyCustomizations, 100);
            }
            
            showToast(wasenderQrAdvanced.strings.qrLoaded, 'success');
            
        } catch (error) {
            console.error('Errore caricamento QR:', error);
            showToast('Errore nel caricamento del QR Code', 'error');
        }
    }

    function deleteSavedQr() {
        const qrId = $(this).data('qr-id');
        
        if (!confirm(wasenderQrAdvanced.strings.confirmDelete)) {
            return;
        }

        const btn = $(this);
        const originalText = btn.html();
        btn.addClass('loading').html('<span class="btn-icon">🗑️</span> Eliminando...');

        $.ajax({
            url: wasenderQrAdvanced.ajaxurl,
            type: 'POST',
            data: {
                action: 'wasender_qr_advanced_delete_qr',
                nonce: wasenderQrAdvanced.nonce,
                qr_id: qrId
            },
            success: function(response) {
                if (response.success) {
                    showToast(wasenderQrAdvanced.strings.qrDeleted, 'success');
                    
                    // Rimuovi dalla lista e re-render
                    savedQrList = savedQrList.filter(qr => qr.id != qrId);
                    renderSavedQrList();
                } else {
                    showToast('Errore: ' + response.data, 'error');
                }
            },
            error: function() {
                showToast('Errore di connessione', 'error');
            },
            complete: function() {
                btn.removeClass('loading').html(originalText);
            }
        });
    }

    function copySavedQrLink() {
        const qrUrl = $(this).data('qr-url');
        
        if (!qrUrl) {
            showToast('Link non disponibile', 'error');
            return;
        }

        copyToClipboard(qrUrl).then(function() {
            showToast(wasenderQrAdvanced.strings.linkCopied, 'success');
        });
    }

    // ===============================
    // INTEGRAZIONE CON GENERATORE PRINCIPALE
    // ===============================
    
    function handleMainQrGenerated(event, qrData) {
        // Quando il generatore QR principale genera un QR,
        // aggiorna il campo shareable link nella tab advanced
        if (qrData && qrData.url) {
            $('#shareable-link').val(qrData.url);
            updateAdvancedPreview();
        }
    }

    function updateAdvancedPreview() {
        // Controlla se c'è un QR generato nel main tab
        const mainQrUrl = $('#generated-url').val();
        if (mainQrUrl && !mainQrUrl.includes('Genera')) {
            $('#shareable-link').val(mainQrUrl);
        }
    }

    // ===============================
    // UTILITY FUNCTIONS
    // ===============================
    
    function showToast(message, type = 'success') {
        // Rimuovi toast esistenti
        $('.qr-advanced-toast').remove();
        
        const toastClass = type === 'error' ? 'qr-advanced-toast error' : 'qr-advanced-toast';
        const toast = $(`<div class="${toastClass}">${escapeHtml(message)}</div>`);
        
        $('body').append(toast);
        
        // Mostra con animazione
        setTimeout(() => toast.addClass('show'), 100);
        
        // Nascondi dopo 4 secondi
        setTimeout(() => {
            toast.removeClass('show');
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    }

    function showLoading(selector, message = 'Caricamento...') {
        $(selector).html(`
            <div class="loading-placeholder">
                <div style="display: inline-block; animation: spin 1s linear infinite; margin-right: 10px;">⏳</div>
                ${message}
            </div>
        `);
    }

    function showError(message) {
        console.error('QR Advanced Error:', message);
        showToast(message, 'error');
    }

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function copyToClipboard(text) {
        return new Promise((resolve, reject) => {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(resolve).catch(reject);
            } else {
                // Fallback per browser più vecchi
                const textArea = document.createElement('textarea');
                textArea.value = text;
                textArea.style.position = 'fixed';
                textArea.style.opacity = '0';
                document.body.appendChild(textArea);
                textArea.select();
                
                try {
                    const successful = document.execCommand('copy');
                    document.body.removeChild(textArea);
                    
                    if (successful) {
                        resolve();
                    } else {
                        reject(new Error('Copy command failed'));
                    }
                } catch (err) {
                    document.body.removeChild(textArea);
                    reject(err);
                }
            }
        });
    }

    // ===============================
    // ESPOSIZIONE API PUBBLICA
    // ===============================
    
    // Esponi alcune funzioni per integrazione con altri script
    window.wasenderQrAdvanced = {
        loadQrFromMain: function(qrUrl) {
            $('#shareable-link').val(qrUrl);
            updateAdvancedPreview();
        },
        
        getCurrentQrData: function() {
            return currentQrData;
        },
        
        applyCustomizations: applyCustomizations,
        
        showToast: showToast
    };

    // ===============================
    // COMPATIBILITÀ E POLYFILL
    // ===============================
    
    // Aggiungi CSS per animazione spin se non presente
    if (!document.querySelector('style[data-qr-advanced]')) {
        const style = document.createElement('style');
        style.setAttribute('data-qr-advanced', 'true');
        style.textContent = `
            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
        `;
        document.head.appendChild(style);
    }

})(jQuery);