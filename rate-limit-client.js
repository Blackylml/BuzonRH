// rate-limit-client.js CORREGIDO - Sistema de gestión de límites del lado del cliente

// Verificar que crypto esté disponible
if (!window.crypto || !window.crypto.subtle) {
    console.warn('⚠️ Web Crypto API no disponible - usando fallback');
}

// Configuración del sistema de límites
const RATE_LIMIT_CONFIG = {
    CHECK_INTERVAL: 30000, // 30 segundos
    COOLDOWN_CHECK_INTERVAL: 1000, // 1 segundo para timer
    CACHE_DURATION: 60000, // 1 minuto
    API_ENDPOINTS: {
        CHECK_LIMITS: 'api.php',
        SUBMIT_OPINION: 'api.php'
    }
};

// Sistema de fingerprinting del cliente (simplificado para evitar errores)
class ClientFingerprint {
    constructor() {
        this.fingerprint = null;
        this.components = {};
        this.isGenerating = false;
    }
    
    async generateFingerprint() {
        if (this.isGenerating) {
            while (this.isGenerating) {
                await new Promise(resolve => setTimeout(resolve, 50));
            }
            return this.fingerprint;
        }
        
        this.isGenerating = true;
        
        try {
            const components = await this.collectComponents();
            this.components = components;
            
            const combinedString = Object.values(components).join('|');
            this.fingerprint = await this.hashString(combinedString);
            return this.fingerprint;
            
        } catch (error) {
            console.warn('⚠️ Error generando fingerprint:', error);
            return await this.generateBasicFingerprint();
        } finally {
            this.isGenerating = false;
        }
    }
    
    async collectComponents() {
        const components = {};
        
        try {
            // Información básica del navegador
            components.userAgent = navigator.userAgent || 'unknown';
            components.language = navigator.language || 'unknown';
            components.languages = (navigator.languages && navigator.languages.join(',')) || 'unknown';
            components.platform = navigator.platform || 'unknown';
            components.cookieEnabled = navigator.cookieEnabled || false;
            
            // Información de pantalla
            components.screenResolution = `${screen.width}x${screen.height}`;
            components.screenColorDepth = screen.colorDepth || 'unknown';
            components.devicePixelRatio = window.devicePixelRatio || 1;
            
            // Zona horaria
            try {
                components.timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
                components.timezoneOffset = new Date().getTimezoneOffset();
            } catch (e) {
                components.timezone = 'unknown';
                components.timezoneOffset = 0;
            }
            
            // Hardware info (si está disponible)
            components.hardwareConcurrency = navigator.hardwareConcurrency || 'unknown';
            components.deviceMemory = navigator.deviceMemory || 'unknown';
            
            // Canvas fingerprint (simplificado)
            components.canvasFingerprint = await this.getSimpleCanvasFingerprint();
            
            // WebGL básico
            components.webglInfo = this.getBasicWebGLInfo();
            
        } catch (error) {
            console.warn('⚠️ Error recolectando componentes:', error);
            components.fallback = 'error_' + Date.now();
        }
        
        return components;
    }
    
    async getSimpleCanvasFingerprint() {
        try {
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');
            
            if (!ctx) return 'no_canvas';
            
            // Dibujo simple
            ctx.textBaseline = 'top';
            ctx.font = '14px Arial';
            ctx.fillText('Fingerprint 🔒', 2, 2);
            ctx.fillStyle = 'rgba(255, 0, 0, 0.5)';
            ctx.fillRect(0, 0, 50, 25);
            
            return canvas.toDataURL().substring(0, 100); // Solo los primeros 100 caracteres
        } catch (error) {
            return 'canvas_error';
        }
    }
    
    getBasicWebGLInfo() {
        try {
            const canvas = document.createElement('canvas');
            const gl = canvas.getContext('webgl') || canvas.getContext('experimental-webgl');
            
            if (!gl) return 'no_webgl';
            
            const vendor = gl.getParameter(gl.VENDOR) || 'unknown';
            const renderer = gl.getParameter(gl.RENDERER) || 'unknown';
            
            return `${vendor}|${renderer}`.substring(0, 100);
        } catch (error) {
            return 'webgl_error';
        }
    }
    
    async generateBasicFingerprint() {
        const basic = [
            navigator.userAgent || 'unknown',
            screen.width || 0,
            screen.height || 0,
            navigator.language || 'unknown',
            new Date().getTimezoneOffset() || 0
        ].join('|');
        
        return await this.hashString(basic);
    }
    
    async hashString(str) {
        try {
            if (window.crypto && window.crypto.subtle) {
                const encoder = new TextEncoder();
                const data = encoder.encode(str);
                const hashBuffer = await crypto.subtle.digest('SHA-256', data);
                const hashArray = Array.from(new Uint8Array(hashBuffer));
                return hashArray.map(b => b.toString(16).padStart(2, '0')).join('');
            } else {
                // Fallback simple hash
                let hash = 0;
                for (let i = 0; i < str.length; i++) {
                    const char = str.charCodeAt(i);
                    hash = ((hash << 5) - hash) + char;
                    hash = hash & hash; // Convert to 32bit integer
                }
                return Math.abs(hash).toString(16);
            }
        } catch (error) {
            console.warn('⚠️ Error generando hash:', error);
            // Hash ultra simple
            return str.length.toString() + Date.now().toString(36);
        }
    }
    
    async getFingerprint() {
        if (!this.fingerprint) {
            await this.generateFingerprint();
        }
        return this.fingerprint;
    }
}

// Gestor de límites de velocidad
class EnhancedRateLimitManager {
    constructor() {
        this.fingerprint = new ClientFingerprint();
        this.statusCache = null;
        this.lastCheck = null;
        this.cooldownTimers = new Map();
        this.isChecking = false;
    }
    
    async checkLimits(force = false) {
        if (this.isChecking && !force) {
            return this.statusCache;
        }
        
        if (!force && this.statusCache && this.lastCheck) {
            const timeSinceCheck = Date.now() - this.lastCheck;
            if (timeSinceCheck < RATE_LIMIT_CONFIG.CACHE_DURATION) {
                return this.statusCache;
            }
        }
        
        this.isChecking = true;
        
        try {
            const clientFingerprint = await this.fingerprint.getFingerprint();
            
            const response = await fetch(RATE_LIMIT_CONFIG.API_ENDPOINTS.CHECK_LIMITS, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'get_limit_status',
                    client_fingerprint: clientFingerprint
                })
            });
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const responseText = await response.text();
            console.log('🔒 Respuesta de límites (primeros 200 chars):', responseText.substring(0, 200));
            
            let data;
            try {
                data = JSON.parse(responseText);
            } catch (parseError) {
                console.error('❌ Error parseando respuesta de límites:', parseError);
                console.error('📄 Respuesta completa:', responseText);
                throw new Error('Respuesta del servidor inválida para límites');
            }
            
            if (data.success) {
                this.statusCache = data;
                this.lastCheck = Date.now();
                this.updateUI(data);
                this.handleCooldown(data);
                return data;
            } else {
                console.error('❌ Error en respuesta de límites:', data.message);
                return this.createFallbackLimitData();
            }
        } catch (error) {
            console.error('❌ Error verificando límites:', error);
            return this.createFallbackLimitData();
    }
    
    createFallbackLimitData() 
        // Datos por defecto cuando el sistema de límites no está disponible
        return {
            success: true,
            can_submit: true,
            remaining_today: 5,
            remaining_week: 10,
            errors: [],
            next_available: null,
            limits: {
                per_hour: 3,
                per_day: 5,
                per_week: 10,
                cooldown_minutes: 15
            },
            fallback: true
        };
    }
    
    updateUI(limitData) {
        this.updateLimitInfo(limitData);
        this.updateFormState(limitData);
        this.updateSubmitButton(limitData);
        this.updateHeaderIndicator(limitData);
    }
    
    updateLimitInfo(limitData) {
        const limitInfo = document.getElementById('limit-info');
        if (!limitInfo) return;
        
        if (limitData.can_submit) {
            const progressPercentage = limitData.limits ? 
                (limitData.remaining_today / limitData.limits.per_day) * 100 : 100;
            
            limitInfo.innerHTML = `
                <div class="limit-status success">
                    <i class="fas fa-check-circle"></i>
                    <div>
                        <div class="font-semibold">¡Puedes enviar tu opinión!</div>
                        <div class="text-sm opacity-80">
                            Restantes hoy: ${limitData.remaining_today} | 
                            Esta semana: ${limitData.remaining_week}
                            ${limitData.fallback ? ' (Modo básico)' : ''}
                        </div>
                        <div class="limit-progress mt-2">
                            <div class="limit-progress-bar bg-green-500" style="width: ${progressPercentage}%;"></div>
                        </div>
                    </div>
                </div>
            `;
        } else {
            const primaryError = limitData.errors[0] || 'Has alcanzado el límite de envíos.';
            const errorType = this.getErrorType(limitData.errors);
            
            limitInfo.innerHTML = `
                <div class="limit-status ${errorType}">
                    <i class="fas fa-${errorType === 'warning' ? 'clock' : 'exclamation-circle'}"></i>
                    <div>
                        <div class="font-semibold">${this.escapeHtml(primaryError)}</div>
                        ${limitData.errors.length > 1 ? 
                            `<div class="text-sm opacity-80 mt-1">${limitData.errors.slice(1).map(e => this.escapeHtml(e)).join('<br>')}</div>` 
                            : ''
                        }
                        ${limitData.next_available ? 
                            `<div class="text-sm opacity-80 mt-1">
                                Próximo envío disponible: ${this.formatDateTime(limitData.next_available)}
                            </div>` 
                            : ''
                        }
                    </div>
                </div>
            `;
        }
    }
    
    updateHeaderIndicator(limitData) {
        const indicator = document.getElementById('header-limit-indicator');
        const text = document.getElementById('header-limit-text');
        
        if (!indicator || !text) return;
        
        if (limitData.can_submit) {
            indicator.style.display = 'flex';
            text.textContent = `${limitData.remaining_today} restantes hoy`;
            indicator.style.background = 'rgba(34, 197, 94, 0.2)';
            indicator.style.color = 'rgba(34, 197, 94, 1)';
        } else {
            indicator.style.display = 'flex';
            text.textContent = 'Límite alcanzado';
            indicator.style.background = 'rgba(239, 68, 68, 0.2)';
            indicator.style.color = 'rgba(239, 68, 68, 1)';
        }
    }
    
    getErrorType(errors) {
        const errorText = errors.join(' ').toLowerCase();
        if (errorText.includes('esperar') || errorText.includes('minutos')) {
            return 'warning';
        }
        return 'error';
    }
    
    updateFormState(limitData) {
        const form = document.getElementById('opinionForm');
        if (!form) return;
        
        if (limitData.can_submit) {
            form.classList.remove('form-disabled');
            this.enableFormElements(form, true);
        } else {
            form.classList.add('form-disabled');
            this.enableFormElements(form, false);
        }
    }
    
    enableFormElements(form, enabled) {
        const elements = form.querySelectorAll('input:not([type="hidden"]), select, textarea');
        elements.forEach(element => {
            element.disabled = !enabled;
        });
    }
    
    updateSubmitButton(limitData) {
        const submitBtn = document.getElementById('submit-btn');
        const submitText = document.getElementById('submit-text');
        
        if (!submitBtn) return;
        
        if (limitData.can_submit) {
            submitBtn.disabled = false;
            submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            if (submitText) submitText.textContent = 'Enviar Opinión';
        } else {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
            
            if (submitText) {
                if (limitData.next_available) {
                    submitText.textContent = 'En tiempo de espera';
                } else {
                    submitText.textContent = 'Límite alcanzado';
                }
            }
        }
    }
    
    handleCooldown(limitData) {
        if (limitData.next_available) {
            const nextTime = new Date(limitData.next_available);
            const now = new Date();
            
            if (nextTime > now) {
                this.startCooldownTimer(nextTime);
            } else {
                this.stopCooldownTimer();
            }
        } else {
            this.stopCooldownTimer();
        }
    }
    
    startCooldownTimer(targetTime) {
        const cooldownInfo = document.getElementById('cooldown-info');
        const timer = document.getElementById('cooldown-timer');
        const progress = document.getElementById('cooldown-progress');
        
        if (!cooldownInfo) return;
        
        cooldownInfo.classList.remove('hidden');
        
        const totalDuration = 15 * 60 * 1000; // 15 minutos en ms
        const startTime = new Date(targetTime.getTime() - totalDuration);
        
        // Limpiar timer anterior si existe
        if (this.cooldownTimers.has('main')) {
            clearInterval(this.cooldownTimers.get('main'));
        }
        
        const updateTimer = () => {
            const now = new Date();
            const diff = targetTime - now;
            
            if (diff <= 0) {
                if (timer) timer.textContent = '00:00';
                if (progress) progress.style.width = '100%';
                cooldownInfo.classList.add('hidden');
                
                // Limpiar timer
                if (this.cooldownTimers.has('main')) {
                    clearInterval(this.cooldownTimers.get('main'));
                    this.cooldownTimers.delete('main');
                }
                
                // Recargar límites automáticamente
                this.checkLimits(true);
                return;
            }
            
            const minutes = Math.floor(diff / 60000);
            const seconds = Math.floor((diff % 60000) / 1000);
            
            if (timer) {
                timer.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            }
            
            // Calcular progreso
            if (progress) {
                const elapsed = now - startTime;
                const percentage = Math.min(Math.max((elapsed / totalDuration) * 100, 0), 100);
                progress.style.width = `${percentage}%`;
            }
        };
        
        // Ejecutar inmediatamente y luego cada segundo
        updateTimer();
        const intervalId = setInterval(updateTimer, RATE_LIMIT_CONFIG.COOLDOWN_CHECK_INTERVAL);
        this.cooldownTimers.set('main', intervalId);
    }
    
    stopCooldownTimer() {
        const cooldownInfo = document.getElementById('cooldown-info');
        if (cooldownInfo) {
            cooldownInfo.classList.add('hidden');
        }
        
        // Limpiar todos los timers
        this.cooldownTimers.forEach((intervalId) => {
            clearInterval(intervalId);
        });
        this.cooldownTimers.clear();
    }
    
    async submitOpinion(formData) {
        // Verificar límites antes del envío
        const limitCheck = await this.checkLimits(true);
        if (!limitCheck || !limitCheck.can_submit) {
            throw new Error('No puedes enviar más opiniones en este momento.');
        }
        
        const clientFingerprint = await this.fingerprint.getFingerprint();
        
        // Agregar fingerprint a los datos
        const submitData = {
            action: 'create_opinion',
            ...formData,
            client_fingerprint: clientFingerprint
        };
        
        try {
            const response = await fetch(RATE_LIMIT_CONFIG.API_ENDPOINTS.SUBMIT_OPINION, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(submitData)
            });
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const responseText = await response.text();
            console.log('📨 Respuesta de envío (primeros 200 chars):', responseText.substring(0, 200));
            
            let result;
            try {
                result = JSON.parse(responseText);
            } catch (parseError) {
                console.error('❌ Error parseando respuesta de envío:', parseError);
                throw new Error('Respuesta del servidor inválida');
            }
            
            // Actualizar límites después del envío exitoso
            if (result.success) {
                // Invalidar caché para forzar nueva verificación
                this.statusCache = null;
                this.lastCheck = null;
                
                // Verificar nuevos límites después de un pequeño delay
                setTimeout(() => {
                    this.checkLimits(true);
                }, 1000);
            }
            
            return result;
        } catch (error) {
            console.error('❌ Error enviando opinión:', error);
            throw error;
        }
    }
    
    formatDateTime(dateTimeString) {
        try {
            const date = new Date(dateTimeString);
            return date.toLocaleString('es-ES', {
                hour: '2-digit',
                minute: '2-digit',
                day: '2-digit',
                month: '2-digit',
                year: 'numeric'
            });
        } catch (error) {
            return dateTimeString;
        }
    }
    
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    // Método para debug y estadísticas
    getDebugInfo() {
        return {
            statusCache: this.statusCache,
            lastCheck: this.lastCheck,
            fingerprint: this.fingerprint.fingerprint,
            components: this.fingerprint.components,
            activeCooldownTimers: this.cooldownTimers.size,
            isChecking: this.isChecking
        };
    }
}

// Hacer la clase disponible globalmente
window.EnhancedRateLimitManager = EnhancedRateLimitManager;

// Auto-inicialización si el DOM ya está cargado
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeRateLimitingSystem);
} else {
    initializeRateLimitingSystem();
}

function initializeRateLimitingSystem() {
    console.log('🔒 Inicializando sistema de límites...');
    
    // Verificar que los elementos necesarios existan
    const form = document.getElementById('opinionForm');
    if (!form) {
        console.warn('⚠️ Formulario no encontrado - esperando...');
        // Reintentar después de un segundo
        setTimeout(initializeRateLimitingSystem, 1000);
        return;
    }
    
    // Solo inicializar si no existe ya una instancia global
    if (!window.rateLimitManager) {
        window.rateLimitManager = new EnhancedRateLimitManager();
        
        // Verificación inicial de límites
        window.rateLimitManager.checkLimits().then(limitData => {
            if (limitData) {
                console.log('✅ Sistema de límites inicializado:', limitData.fallback ? 'Modo básico' : 'Modo completo');
            }
        }).catch(error => {
            console.warn('⚠️ Error en inicialización de límites:', error);
        });
        
        // Verificaciones periódicas
        setInterval(() => {
            if (window.rateLimitManager) {
                window.rateLimitManager.checkLimits().catch(error => {
                    console.warn('⚠️ Error en verificación periódica:', error);
                });
            }
        }, RATE_LIMIT_CONFIG.CHECK_INTERVAL);
        
        // Manejar visibilidad de página
        document.addEventListener('visibilitychange', function() {
            if (document.visibilityState === 'visible' && window.rateLimitManager) {
                window.rateLimitManager.checkLimits(true).catch(error => {
                    console.warn('⚠️ Error verificando límites al volver a la página:', error);
                });
            }
        });
        
        console.log('✅ Sistema de límites configurado correctamente');
    }
}

// Función mejorada para mostrar modal de éxito (global)
function showSuccessModal(result = null) {
    const modal = document.getElementById('modal');
    const modalLimitInfo = document.getElementById('modal-limit-info');
    
    if (modalLimitInfo && result && (result.remaining_today !== undefined || result.remaining_week !== undefined)) {
        const remainingToday = result.remaining_today ?? 'N/A';
        const remainingWeek = result.remaining_week ?? 'N/A';
        
        modalLimitInfo.innerHTML = `
            <div class="flex items-center justify-center gap-2 text-green-600">
                <i class="fas fa-check-circle"></i>
                <span>Puedes enviar ${remainingToday} opiniones más hoy</span>
            </div>
            <div class="text-xs text-gray-400 mt-1">
                ${remainingWeek} opiniones restantes esta semana
            </div>
        `;
    } else if (modalLimitInfo) {
        modalLimitInfo.innerHTML = `
            <div class="text-sm text-gray-500">
                <i class="fas fa-check-circle"></i>
                Opinión enviada correctamente
            </div>
        `;
    }
    
    if (modal) {
        modal.style.display = 'block';
        document.body.style.overflow = 'hidden';
    }
}

// Hacer disponible globalmente
window.showSuccessModal = showSuccessModal;

// Debug en desarrollo
if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
    window.debugRateLimit = () => {
        if (window.rateLimitManager) {
            console.log('🔒 Rate Limit Debug Info:', window.rateLimitManager.getDebugInfo());
        } else {
            console.log('❌ Rate Limit Manager no inicializado');
        }
    };
}