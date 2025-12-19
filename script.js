// script.js CORREGIDO - Integración con sistema de límites

// Configuración global
const CONFIG = {
    API_BASE: 'api.php',
    MAX_TITLE_LENGTH: 200,
    MAX_MESSAGE_LENGTH: 2000
};

// Estado global de la aplicación
let appState = {
    categories: {
        rh: [],
        empresa: []
    },
    rateLimitManager: null
};

// Categorías predefinidas (backup si falla la carga desde BD)
const DEFAULT_CATEGORIES = {
    rh: [
        'Proceso de Selección',
        'Capacitación',
        'Beneficios',
        'Comunicación',
        'Resolución de Conflictos',
        'Ambiente Laboral'
    ],
    empresa: [
        'Liderazgo',
        'Cultura Organizacional',
        'Oportunidades de Crecimiento',
        'Compensación',
        'Trabajo Remoto',
        'Instalaciones',
        'Innovación',
        'Responsabilidad Social'
    ]
};

// Inicialización cuando se carga el DOM
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Iniciando aplicación de opiniones...');
    initializeApp();
    setupEventListeners();
    loadCategories().then(() => {
        console.log('✅ Categorías cargadas exitosamente');
    });
    
    // Inicializar sistema de límites si está disponible
    if (typeof EnhancedRateLimitManager !== 'undefined') {
        appState.rateLimitManager = new EnhancedRateLimitManager();
        initializeRateLimiting();
    } else {
        console.warn('⚠️ Sistema de límites no disponible - funcionando sin restricciones');
    }
});

// Inicializar sistema de límites
function initializeRateLimiting() {
    if (!appState.rateLimitManager) return;
    
    console.log('🔒 Inicializando sistema de límites...');
    
    // Verificación inicial
    appState.rateLimitManager.checkLimits().then(limitData => {
        if (limitData) {
            console.log('📊 Estado inicial de límites:', limitData);
        }
    }).catch(error => {
        console.warn('⚠️ Error verificando límites iniciales:', error);
    });
    
    // Verificaciones periódicas (cada 30 segundos)
    setInterval(() => {
        if (appState.rateLimitManager) {
            appState.rateLimitManager.checkLimits().catch(error => {
                console.warn('⚠️ Error en verificación periódica:', error);
            });
        }
    }, 30000);
}

// Inicializar la aplicación
function initializeApp() {
    console.log('Configurando aplicación...');
    setupScrollBehavior();
    setupCharacterCounters();
    setupRatingSystem();
}

// Configurar event listeners
function setupEventListeners() {
    // Formulario de opinión
    const form = document.getElementById('opinionForm');
    if (form) {
        form.addEventListener('submit', handleFormSubmit);
    }

    // Selector de tipo de opinión
    const tipoSelect = document.getElementById('tipo_opinion');
    if (tipoSelect) {
        tipoSelect.addEventListener('change', handleTipoChange);
    }

    // Modal
    setupModalListeners();

    // Navegación suave
    setupSmoothScroll();
}

// Configurar navegación suave
function setupSmoothScroll() {
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            
            if (href && href.startsWith('#')) {
                e.preventDefault();
                const targetId = href.substring(1);
                scrollToSection(targetId);

                // Actualizar clase activa
                document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
                this.classList.add('active');
            }
        });
    });
}

// Función para scroll suave
function scrollToSection(sectionId) {
    const section = document.getElementById(sectionId);
    if (section) {
        const headerHeight = 80;
        const offsetTop = section.offsetTop - headerHeight;
        
        window.scrollTo({
            top: offsetTop,
            behavior: 'smooth'
        });
    }
}

// Configurar contadores de caracteres
function setupCharacterCounters() {
    const titulo = document.getElementById('titulo');
    const mensaje = document.getElementById('mensaje');
    
    if (titulo) {
        titulo.addEventListener('input', function() {
            updateCharCounter('titulo-counter', this.value.length, CONFIG.MAX_TITLE_LENGTH);
        });
    }
    
    if (mensaje) {
        mensaje.addEventListener('input', function() {
            updateCharCounter('mensaje-counter', this.value.length, CONFIG.MAX_MESSAGE_LENGTH);
        });
    }
}

// Actualizar contador de caracteres
function updateCharCounter(counterId, current, max) {
    const counter = document.getElementById(counterId);
    if (counter) {
        counter.textContent = current;
        counter.style.color = current > max * 0.9 ? '#DC2032' : '#666';
    }
}

// Sistema de calificación con estrellas
function setupRatingSystem() {
    const stars = document.querySelectorAll('.star');
    const ratingInput = document.getElementById('calificacion');
    const ratingText = document.getElementById('rating-text');
    
    const ratingTexts = {
        1: 'Muy insatisfecho',
        2: 'Insatisfecho',
        3: 'Neutral',
        4: 'Satisfecho',
        5: 'Muy satisfecho'
    };
    
    stars.forEach((star, index) => {
        star.addEventListener('click', function() {
            const rating = parseInt(this.dataset.rating);
            setRating(rating, stars, ratingInput, ratingText, ratingTexts);
        });
        
        star.addEventListener('mouseenter', function() {
            const rating = parseInt(this.dataset.rating);
            highlightStars(stars, rating);
        });
    });
    
    const ratingsContainer = document.getElementById('rating-stars');
    if (ratingsContainer) {
        ratingsContainer.addEventListener('mouseleave', function() {
            const currentRating = parseInt(ratingInput ? ratingInput.value : 0) || 0;
            highlightStars(stars, currentRating);
        });
    }
}

// Establecer calificación
function setRating(rating, stars, ratingInput, ratingText, ratingTexts) {
    if (ratingInput) ratingInput.value = rating;
    if (ratingText) ratingText.textContent = ratingTexts[rating];
    highlightStars(stars, rating);
}

// Resaltar estrellas
function highlightStars(stars, rating) {
    stars.forEach((star, index) => {
        const starRating = index + 1;
        const icon = star.querySelector('i');
        
        if (icon) {
            if (starRating <= rating) {
                icon.className = 'fas fa-star';
                star.classList.add('active');
            } else {
                icon.className = 'far fa-star';
                star.classList.remove('active');
            }
        }
    });
}

// Cargar categorías desde la base de datos
async function loadCategories() {
    try {
        console.log('📡 Cargando categorías...');
        const response = await fetch(`${CONFIG.API_BASE}?action=get_categories`);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const responseText = await response.text();
        console.log('📄 Respuesta del servidor:', responseText.substring(0, 200));
        
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (parseError) {
            console.error('❌ Error parseando JSON:', parseError);
            console.error('📄 Contenido recibido:', responseText);
            throw new Error('La respuesta del servidor no es JSON válido');
        }
        
        if (data.success) {
            appState.categories = data.categories;
            console.log('✅ Categorías cargadas:', appState.categories);
        } else {
            console.warn('⚠️ Error en respuesta, usando categorías por defecto');
            appState.categories = DEFAULT_CATEGORIES;
        }
        
    } catch (error) {
        console.error('❌ Error cargando categorías:', error);
        appState.categories = DEFAULT_CATEGORIES;
        console.log('📋 Usando categorías por defecto');
    }
}

// Manejar cambio de tipo de opinión
function handleTipoChange() {
    const tipoSelect = document.getElementById('tipo_opinion');
    const categoriaSelect = document.getElementById('categoria');
    
    if (!tipoSelect || !categoriaSelect) {
        console.error('❌ Elementos del formulario no encontrados');
        return;
    }
    
    const tipo = tipoSelect.value;
    
    console.log('🔄 Tipo seleccionado:', tipo);
    console.log('📂 Categorías disponibles:', appState.categories);
    
    categoriaSelect.innerHTML = '<option value="">Selecciona una categoría</option>';
    categoriaSelect.disabled = !tipo;
    
    if (tipo && appState.categories[tipo]) {
        appState.categories[tipo].forEach(categoria => {
            const option = document.createElement('option');
            option.value = categoria;
            option.textContent = categoria;
            categoriaSelect.appendChild(option);
        });
        categoriaSelect.disabled = false;
        console.log(`✅ Cargadas ${appState.categories[tipo].length} categorías para ${tipo}`);
    } else {
        console.warn(`⚠️ No se encontraron categorías para el tipo: ${tipo}`);
    }
}

// Manejar envío del formulario
async function handleFormSubmit(e) {
    e.preventDefault();
    
    console.log('📝 Procesando envío del formulario...');
    
    const formData = new FormData(e.target);
    const data = Object.fromEntries(formData.entries());
    
    console.log('📊 Datos del formulario:', data);
    
    // Validación
    if (!validateForm(data)) {
        return;
    }
    
    const submitBtn = e.target.querySelector('button[type="submit"]');
    const submitText = document.getElementById('submit-text');
    
    if (!submitBtn || !submitText) {
        console.error('❌ Botón de envío no encontrado');
        showError('Error en la interfaz del formulario');
        return;
    }
    
    const originalText = submitText.textContent;
    
    try {
        // Verificar límites si el sistema está disponible
        if (appState.rateLimitManager) {
            console.log('🔒 Verificando límites...');
            const limitStatus = await appState.rateLimitManager.checkLimits(true);
            if (!limitStatus || !limitStatus.can_submit) {
                showError('No puedes enviar más opiniones en este momento.');
                return;
            }
        }
        
        // UI de carga
        submitBtn.disabled = true;
        submitBtn.classList.add('form-loading');
        submitText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';
        
        // Enviar opinión
        let result;
        if (appState.rateLimitManager) {
            result = await appState.rateLimitManager.submitOpinion(data);
        } else {
            result = await submitOpinionFallback(data);
        }
        
        console.log('📨 Respuesta del servidor:', result);
        
        if (result.success) {
            showSuccessModal(result);
            resetForm();
        } else {
            if (result.rate_limited) {
                showError(`Límite alcanzado: ${result.message}`);
            } else {
                showError(result.message || 'Error al enviar la opinión');
            }
        }
        
    } catch (error) {
        console.error('❌ Error:', error);
        showError(error.message || 'Error de conexión. Intenta nuevamente.');
    } finally {
        // Restaurar UI
        submitBtn.disabled = false;
        submitBtn.classList.remove('form-loading');
        submitText.textContent = originalText;
    }
}

// Envío sin sistema de límites (fallback)
async function submitOpinionFallback(data) {
    const response = await fetch(CONFIG.API_BASE, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'create_opinion',
            ...data
        })
    });
    
    if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${response.statusText}`);
    }
    
    const responseText = await response.text();
    
    try {
        return JSON.parse(responseText);
    } catch (parseError) {
        console.error('❌ Error parseando respuesta:', responseText);
        throw new Error('Respuesta del servidor inválida');
    }
}

// Validar formulario
function validateForm(data) {
    const errors = [];
    
    console.log('🔍 Validando formulario:', data);
    
    if (!data.tipo_opinion) {
        errors.push('Selecciona el tipo de opinión');
    }
    
    if (!data.categoria) {
        errors.push('Selecciona una categoría');
    }
    
    if (!data.titulo || data.titulo.trim().length < 5) {
        errors.push('El título debe tener al menos 5 caracteres');
    }
    
    if (!data.mensaje || data.mensaje.trim().length < 20) {
        errors.push('El mensaje debe tener al menos 20 caracteres');
    }
    
    if (!data.calificacion || data.calificacion === '') {
        errors.push('Selecciona una calificación');
    }
    
    if (errors.length > 0) {
        console.error('❌ Errores de validación:', errors);
        showError(errors.join('\n'));
        return false;
    }
    
    return true;
}

// Resetear formulario
function resetForm() {
    const form = document.getElementById('opinionForm');
    if (form) {
        form.reset();
        
        // Resetear estrellas
        const stars = document.querySelectorAll('.star');
        const ratingText = document.getElementById('rating-text');
        
        stars.forEach(star => {
            star.classList.remove('active');
            const icon = star.querySelector('i');
            if (icon) {
                icon.className = 'far fa-star';
            }
        });
        
        if (ratingText) {
            ratingText.textContent = 'Selecciona una calificación';
        }
        
        // Resetear contadores
        const tituloCounter = document.getElementById('titulo-counter');
        const mensajeCounter = document.getElementById('mensaje-counter');
        
        if (tituloCounter) tituloCounter.textContent = '0';
        if (mensajeCounter) mensajeCounter.textContent = '0';
        
        // Deshabilitar selector de categoría
        const categoriaSelect = document.getElementById('categoria');
        if (categoriaSelect) {
            categoriaSelect.disabled = true;
            categoriaSelect.innerHTML = '<option value="">Primero selecciona el tipo de opinión</option>';
        }
    }
}

// Configurar modal
function setupModalListeners() {
    const modal = document.getElementById('modal');
    const closeBtns = document.querySelectorAll('.modal-close, [onclick="closeModal()"]');
    
    closeBtns.forEach(btn => {
        if (btn) {
            btn.addEventListener('click', closeModal);
        }
    });
    
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeModal();
            }
        });
    }
}

// Mostrar modal de éxito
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

// Cerrar modal
function closeModal() {
    const modal = document.getElementById('modal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

// Mostrar error
function showError(message) {
    // Crear modal de error dinámico
    const errorModal = document.createElement('div');
    errorModal.className = 'fixed inset-0 z-50 bg-black/50 backdrop-blur-sm';
    errorModal.innerHTML = `
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full">
                <div class="bg-red-500 text-white p-4 rounded-t-2xl flex items-center justify-between">
                    <h3 class="font-bold flex items-center gap-2">
                        <i class="fas fa-exclamation-triangle"></i>
                        Error
                    </h3>
                    <button class="text-white/80 hover:text-white p-1" onclick="this.closest('.fixed').remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="p-6">
                    <p class="text-gray-700 whitespace-pre-line">${escapeHtml(message)}</p>
                    <button onclick="this.closest('.fixed').remove()" 
                            class="mt-4 bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg font-medium transition-colors duration-200 w-full">
                        Entendido
                    </button>
                </div>
            </div>
        </div>
    `;
    
    document.body.appendChild(errorModal);
    
    // Auto-cerrar después de 10 segundos
    setTimeout(() => {
        if (errorModal.parentNode) {
            errorModal.remove();
        }
    }, 10000);
}

// Configurar comportamiento de scroll
function setupScrollBehavior() {
    let lastScrollTop = 0;
    const header = document.querySelector('header');
    
    if (header) {
        window.addEventListener('scroll', function() {
            const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
            
            if (scrollTop > lastScrollTop && scrollTop > 100) {
                // Scrolling down
                header.style.transform = 'translateY(-100%)';
            } else {
                // Scrolling up
                header.style.transform = 'translateY(0)';
            }
            
            lastScrollTop = scrollTop;
        });
    }
}

// Función utilitaria para escapar HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Funciones utilitarias globales
window.scrollToSection = scrollToSection;
window.resetForm = resetForm;
window.closeModal = closeModal;

// Debug en desarrollo
if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
    window.debugApp = () => {
        console.log('App State:', appState);
        if (appState.rateLimitManager) {
            console.log('Rate Limit Debug:', appState.rateLimitManager.getDebugInfo());
        }
    };
}
// JavaScript corregido para evitar conflictos
function setupCorrectedRatingSystem() {
    const starButtons = document.querySelectorAll('.star-btn');
    const ratingInput = document.getElementById('calificacion');
    const ratingText = document.getElementById('rating-text');
    
    let currentRating = 0;
    
    const ratingTexts = {
        1: 'Muy insatisfecho',
        2: 'Insatisfecho',
        3: 'Neutral', 
        4: 'Satisfecho',
        5: 'Muy satisfecho'
    };
    
    function setRating(rating) {
        currentRating = rating;
        
        // Actualizar input hidden
        if (ratingInput) ratingInput.value = rating;
        
        // Actualizar texto
        if (ratingText) {
            ratingText.textContent = ratingTexts[rating];
            ratingText.className = 'rating-text text-lg font-medium transition-colors duration-200 text-crimson font-semibold';
        }
        
        // Actualizar estrellas
        updateStarDisplay(rating);
    }
    
    function updateStarDisplay(rating) {
        starButtons.forEach((starBtn) => {
            const starRating = parseInt(starBtn.dataset.rating);
            
            // Remover clases anteriores
            starBtn.classList.remove('selected', 'highlighted', 'just-selected');
            
            if (starRating <= rating) {
                starBtn.classList.add('selected');
                if (starRating === rating) {
                    starBtn.classList.add('just-selected');
                    // Remover la clase después de la animación
                    setTimeout(() => {
                        starBtn.classList.remove('just-selected');
                    }, 300);
                }
            }
        });
    }
    
    function highlightStars(rating) {
        if (rating === currentRating) return;
        
        starButtons.forEach((starBtn) => {
            const starRating = parseInt(starBtn.dataset.rating);
            
            starBtn.classList.remove('highlighted');
            
            if (starRating <= rating) {
                starBtn.classList.add('highlighted');
            }
        });
    }
    
    function clearHighlight() {
        starButtons.forEach(starBtn => {
            starBtn.classList.remove('highlighted');
        });
    }
    
    // Event listeners
    starButtons.forEach((starBtn) => {
        // Click
        starBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const rating = parseInt(this.dataset.rating);
            setRating(rating);
        });
        
        // Hover
        starBtn.addEventListener('mouseenter', function() {
            const rating = parseInt(this.dataset.rating);
            highlightStars(rating);
        });
        
        // Keyboard support
        starBtn.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                const rating = parseInt(this.dataset.rating);
                setRating(rating);
            }
        });
    });
    
    // Container mouse leave
    const ratingContainer = document.getElementById('rating-stars');
    if (ratingContainer) {
        ratingContainer.addEventListener('mouseleave', clearHighlight);
    }
    
    // Función para reset
    window.resetRatingSystem = function() {
        currentRating = 0;
        if (ratingInput) ratingInput.value = '';
        if (ratingText) {
            ratingText.textContent = 'Selecciona una calificación';
            ratingText.className = 'rating-text text-lg font-medium text-gray-600 transition-colors duration-200';
        }
        
        starButtons.forEach(starBtn => {
            starBtn.classList.remove('selected', 'highlighted', 'just-selected');
        });
    };
}

// Inicializar cuando el DOM esté listo
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setupCorrectedRatingSystem);
} else {
    setupCorrectedRatingSystem();
}

// Actualizar la función resetForm existente
const originalResetForm = window.resetForm;
window.resetForm = function() {
    if (originalResetForm) originalResetForm();
    if (window.resetRatingSystem) window.resetRatingSystem();
};