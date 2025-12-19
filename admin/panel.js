// panel.js CORREGIDO - Funciones de moderar/eliminar arregladas

// Estado global del panel de administración
let adminState = {
    currentSection: 'dashboard',
    currentPage: 0,
    filters: {
        status: '',
        type: '',
        category: '',
        rating: '',
        search: ''
    },
    stats: {},
    isLoading: false
};

// Configuración
const ADMIN_API = 'api.php';

// Variable global para el callback de confirmación
let currentConfirmCallback = null;

// Inicialización
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Inicializando panel de administración...');
    initializeAdmin();
    setupEventListeners();
    loadDashboardData();
});

function initializeAdmin() {
    console.log('Configurando panel...');
    setupNavigation();
    setInterval(refreshCurrentSection, 300000); // Auto-refresh cada 5 minutos
}

function setupEventListeners() {
    // Mobile menu toggle
    const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
    if (mobileMenuToggle) {
        mobileMenuToggle.addEventListener('click', function() {
            const sidebar = document.getElementById('admin-sidebar');
            if (sidebar) {
                sidebar.classList.toggle('show');
            }
        });
    }
    
    // Close mobile menu when clicking outside
    document.addEventListener('click', function(e) {
        const sidebar = document.getElementById('admin-sidebar');
        const mobileToggle = document.getElementById('mobile-menu-toggle');
        
        if (window.innerWidth <= 1024 && 
            sidebar && mobileToggle &&
            !sidebar.contains(e.target) && 
            !mobileToggle.contains(e.target) &&
            sidebar.classList.contains('show')) {
            sidebar.classList.remove('show');
        }
    });
    
    // Logout
    const logoutBtn = document.getElementById('logout-btn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', handleLogout);
    }
    
    // Refresh
    const refreshBtn = document.getElementById('refresh-btn');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', refreshCurrentSection);
    }
    
    // Filtros
    setupFilterListeners();
    
    // Paginación
    const prevBtn = document.getElementById('prev-page');
    const nextBtn = document.getElementById('next-page');
    if (prevBtn) prevBtn.addEventListener('click', () => changePage(-1));
    if (nextBtn) nextBtn.addEventListener('click', () => changePage(1));
    
    // Cambio de contraseña
    const passwordForm = document.getElementById('change-password-form');
    if (passwordForm) {
        passwordForm.addEventListener('submit', handlePasswordChange);
    }
    
    // Modal
    setupModalListeners();
    
    // Export
    const exportBtn = document.getElementById('export-btn');
    if (exportBtn) {
        exportBtn.addEventListener('click', exportOpinions);
    }
}

function setupNavigation() {
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            const section = this.dataset.section;
            if (section) {
                showSection(section);
                
                // Actualizar clase activa
                document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
                this.classList.add('active');
                
                // Actualizar título
                const icon = this.querySelector('i');
                const iconClass = icon ? icon.className : 'fas fa-cog';
                const text = this.textContent.trim();
                updatePageTitle(iconClass, text);
            }
        });
    });
}

function updatePageTitle(icon, text) {
    const title = document.getElementById('page-title');
    if (title) {
        title.innerHTML = `<i class="${icon}"></i> ${text}`;
    }
}

function showSection(sectionName) {
    // Ocultar todas las secciones
    document.querySelectorAll('[id$="-section"]').forEach(section => {
        section.style.display = 'none';
    });
    
    // Mostrar la sección seleccionada
    const targetSection = document.getElementById(`${sectionName}-section`);
    if (targetSection) {
        targetSection.style.display = 'block';
        adminState.currentSection = sectionName;
        
        // Cargar datos específicos de la sección
        switch(sectionName) {
            case 'dashboard':
                loadDashboardData();
                break;
            case 'opinions':
                loadAllOpinions();
                break;
            case 'stats':
                loadDetailedStats();
                break;
        }
    }
}

async function loadDashboardData() {
    try {
        adminState.isLoading = true;
        console.log('🔄 Cargando datos del dashboard...');
        
        // Cargar estadísticas generales
        console.log('📊 Obteniendo estadísticas...');
        const statsResponse = await fetch(`${ADMIN_API}?action=get_admin_stats`);
        
        if (!statsResponse.ok) {
            throw new Error(`HTTP ${statsResponse.status}: ${statsResponse.statusText}`);
        }
        
        const statsText = await statsResponse.text();
        console.log('📝 Respuesta cruda del servidor:', statsText);
        
        let statsData;
        try {
            statsData = JSON.parse(statsText);
        } catch (parseError) {
            console.error('❌ Error parseando JSON:', parseError);
            console.error('📄 Contenido recibido:', statsText);
            throw new Error('Respuesta del servidor no es JSON válido');
        }
        
        if (statsData.success) {
            console.log('✅ Estadísticas cargadas:', statsData.stats);
            updateDashboardStats(statsData.stats);
        } else {
            console.error('❌ Error en respuesta de stats:', statsData.message);
            showNotification('Error cargando estadísticas: ' + statsData.message, 'error');
        }
        
        // Cargar opiniones recientes
        console.log('💬 Obteniendo opiniones recientes...');
        const opinionsResponse = await fetch(`${ADMIN_API}?action=get_recent_opinions&limit=5`);
        
        if (!opinionsResponse.ok) {
            throw new Error(`HTTP ${opinionsResponse.status}: ${opinionsResponse.statusText}`);
        }
        
        const opinionsData = await opinionsResponse.json();
        
        if (opinionsData.success) {
            console.log('✅ Opiniones recientes cargadas:', opinionsData.opinions.length);
            displayRecentOpinions(opinionsData.opinions);
        } else {
            console.error('❌ Error en respuesta de opiniones:', opinionsData.message);
            showNotification('Error cargando opiniones recientes: ' + opinionsData.message, 'error');
        }
        
    } catch (error) {
        console.error('❌ Error cargando dashboard:', error);
        showNotification('Error cargando datos del dashboard: ' + error.message, 'error');
        
        // Mostrar estadísticas vacías en caso de error
        updateDashboardStats({
            general: {
                total_opiniones: 0,
                promedio_general: 0
            },
            por_tipo: {}
        });
        
        displayRecentOpinions([]);
        
    } finally {
        adminState.isLoading = false;
        console.log('✅ Carga del dashboard completada');
    }
}

function updateDashboardStats(stats) {
    console.log('📊 Actualizando estadísticas del dashboard:', stats);
    
    const totalOpinions = stats.general?.total_opiniones || 0;
    const rhOpinions = stats.por_tipo?.rh?.total || 0;
    const empresaOpinions = stats.por_tipo?.empresa?.total || 0;
    const avgRating = stats.general?.promedio_general || 0;
    
    console.log('📈 Stats procesadas:', {
        total: totalOpinions,
        rh: rhOpinions,
        empresa: empresaOpinions,
        promedio: avgRating
    });
    
    // Actualizar elementos DOM de forma segura
    const elements = {
        'total-opinions': totalOpinions,
        'rh-opinions': rhOpinions,
        'empresa-opinions': empresaOpinions,
        'avg-rating': avgRating.toFixed(1),
        'opinions-count': totalOpinions
    };
    
    for (const [id, value] of Object.entries(elements)) {
        const element = document.getElementById(id);
        if (element) {
            element.textContent = value;
            console.log(`✅ Actualizado ${id}: ${value}`);
        } else {
            console.warn(`⚠️ Elemento no encontrado: ${id}`);
        }
    }
}

function displayRecentOpinions(opinions) {
    const container = document.getElementById('recent-opinions');
    
    if (!container) {
        console.error('Container recent-opinions no encontrado');
        return;
    }
    
    if (opinions.length === 0) {
        container.innerHTML = `
            <div class="p-8 text-center text-gray-500">
                <i class="fas fa-comment-slash text-4xl mb-4"></i>
                <h3 class="text-lg font-semibold mb-2">No hay opiniones recientes</h3>
                <p>Las nuevas opiniones aparecerán aquí</p>
            </div>
        `;
        return;
    }
    
    console.log('📋 Mostrando', opinions.length, 'opiniones recientes');
    container.innerHTML = opinions.map(opinion => createOpinionHTML(opinion, true)).join('');
}

async function loadAllOpinions() {
    try {
        adminState.isLoading = true;
        
        const params = new URLSearchParams({
            action: 'get_all_opinions',
            page: adminState.currentPage,
            limit: 10,
            ...adminState.filters
        });
        
        const response = await fetch(`${ADMIN_API}?${params}`);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const data = await response.json();
        
        if (data.success) {
            displayAllOpinions(data.opinions);
            updatePagination(data.pagination);
        } else {
            showNotification('Error cargando opiniones: ' + data.message, 'error');
        }
        
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error de conexión: ' + error.message, 'error');
    } finally {
        adminState.isLoading = false;
    }
}

function displayAllOpinions(opinions) {
    const container = document.getElementById('all-opinions');
    
    if (!container) {
        console.error('Container all-opinions no encontrado');
        return;
    }
    
    if (opinions.length === 0) {
        container.innerHTML = `
            <div class="p-8 text-center text-gray-500">
                <i class="fas fa-search text-4xl mb-4"></i>
                <h3 class="text-lg font-semibold mb-2">No se encontraron opiniones</h3>
                <p>Intenta ajustar los filtros de búsqueda</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = opinions.map(opinion => createOpinionHTML(opinion, false)).join('');
}

function createOpinionHTML(opinion, isRecent = false) {
    const stars = Array.from({length: 5}, (_, i) => {
        const isFilled = i < opinion.calificacion;
        return `<span class="star ${isFilled ? 'text-yellow-400' : 'text-gray-300'}">
            <i class="fa${isFilled ? 's' : 'r'} fa-star"></i>
        </span>`;
    }).join('');
    
    const fecha = new Date(opinion.fecha_creacion).toLocaleDateString('es-ES', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
    
    const typeClass = opinion.tipo_opinion === 'rh' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800';
    const typeIcon = opinion.tipo_opinion === 'rh' ? 'fas fa-users' : 'fas fa-building';
    const typeText = opinion.tipo_opinion === 'rh' ? 'RH' : 'Empresa';
    
    let actions = '';
    if (!isRecent) {
        actions = `
            <div class="flex gap-2 mt-4">
                ${opinion.estado === 'activa' ? 
                    `<button onclick="moderateOpinion(${opinion.id})" class="bg-yellow-500 hover:bg-yellow-600 text-white px-3 py-1 rounded-lg text-sm font-medium transition-colors duration-200 flex items-center gap-1">
                        <i class="fas fa-eye-slash text-xs"></i> Moderar
                    </button>
                    <button onclick="deleteOpinion(${opinion.id})" class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded-lg text-sm font-medium transition-colors duration-200 flex items-center gap-1">
                        <i class="fas fa-trash text-xs"></i> Eliminar
                    </button>` :
                    `<button onclick="restoreOpinion(${opinion.id})" class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded-lg text-sm font-medium transition-colors duration-200 flex items-center gap-1">
                        <i class="fas fa-undo text-xs"></i> Restaurar
                    </button>`
                }
            </div>
        `;
    }
    
    const statusIndicator = opinion.estado !== 'activa' ? 
        `<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
            ${opinion.estado.toUpperCase()}
        </span>` : '';
    
    return `
        <div class="border-b border-gray-100 p-6 hover:bg-gray-50 transition-colors duration-200" data-id="${opinion.id}">
            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                <div class="flex-1">
                    <div class="flex items-start justify-between gap-4 mb-3">
                        <h4 class="text-lg font-semibold text-gray-800 leading-tight">${escapeHtml(opinion.titulo)}</h4>
                        <div class="flex items-center gap-1 text-sm">
                            ${stars}
                        </div>
                    </div>
                    
                    <div class="flex flex-wrap items-center gap-2 mb-3">
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium ${typeClass}">
                            <i class="${typeIcon} mr-1"></i>${typeText}
                        </span>
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                            ${escapeHtml(opinion.categoria)}
                        </span>
                        ${statusIndicator}
                    </div>
                    
                    <div class="bg-gray-50 p-4 rounded-lg border-l-4 border-blue-500 mb-3">
                        <p class="text-gray-700 leading-relaxed">${escapeHtml(opinion.mensaje).replace(/\n/g, '<br>')}</p>
                    </div>
                </div>
            </div>
            
            <div class="flex items-center justify-between pt-4 border-t border-gray-100">
                <div class="flex items-center gap-2 text-sm text-gray-500">
                    <i class="fas fa-clock"></i>
                    <span>${fecha}</span>
                </div>
                ${actions}
            </div>
        </div>
    `;
}

// *** FUNCIONES DE GESTIÓN DE OPINIONES - CORREGIDAS ***

// Funciones globales para que funcionen desde el HTML
window.moderateOpinion = function(id) {
    console.log('🔄 Moderando opinión:', id);
    showConfirmModal(
        'Moderar Opinión',
        '¿Estás seguro de que quieres moderar esta opinión? Se ocultará del público pero permanecerá en el sistema.',
        function() {
            updateOpinionStatus(id, 'moderada');
        }
    );
};

window.deleteOpinion = function(id) {
    console.log('🗑️ Eliminando opinión:', id);
    showConfirmModal(
        'Eliminar Opinión',
        '¿Estás seguro de que quieres eliminar esta opinión? Esta acción se puede revertir.',
        function() {
            updateOpinionStatus(id, 'eliminada');
        }
    );
};

window.restoreOpinion = function(id) {
    console.log('♻️ Restaurando opinión:', id);
    updateOpinionStatus(id, 'activa');
};

async function updateOpinionStatus(id, status) {
    try {
        console.log(`🔄 Actualizando opinión ${id} a estado: ${status}`);
        
        const response = await fetch(ADMIN_API, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'update_opinion_status',
                id: id,
                status: status
            })
        });
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const result = await response.json();
        
        if (result.success) {
            showNotification(`Opinión ${status} correctamente`, 'success');
            refreshCurrentSection();
        } else {
            showNotification(result.message || 'Error al actualizar opinión', 'error');
        }
    } catch (error) {
        console.error('❌ Error actualizando opinión:', error);
        showNotification('Error de conexión al actualizar opinión', 'error');
    }
}

// Funciones utilitarias
function setupFilterListeners() {
    const filters = ['filter-status', 'filter-type', 'filter-category', 'filter-rating', 'search-text'];
    
    filters.forEach(filterId => {
        const element = document.getElementById(filterId);
        if (element) {
            element.addEventListener('change', handleFilterChange);
            if (element.type === 'text') {
                let timeout;
                element.addEventListener('input', function() {
                    clearTimeout(timeout);
                    timeout = setTimeout(handleFilterChange, 500);
                });
            }
        }
    });
}

function handleFilterChange() {
    adminState.filters = {
        status: document.getElementById('filter-status')?.value || '',
        type: document.getElementById('filter-type')?.value || '',
        category: document.getElementById('filter-category')?.value || '',
        rating: document.getElementById('filter-rating')?.value || '',
        search: document.getElementById('search-text')?.value || ''
    };
    
    adminState.currentPage = 0;
    loadAllOpinions();
}

function updatePagination(pagination) {
    const prevBtn = document.getElementById('prev-page');
    const nextBtn = document.getElementById('next-page');
    const pageInfo = document.getElementById('page-info');
    
    if (prevBtn) prevBtn.disabled = pagination.current_page === 0;
    if (nextBtn) nextBtn.disabled = !pagination.has_more;
    
    if (pageInfo) {
        pageInfo.textContent = `Página ${pagination.current_page + 1} de ${pagination.total_pages}`;
    }
}

function changePage(direction) {
    adminState.currentPage += direction;
    if (adminState.currentPage < 0) adminState.currentPage = 0;
    
    loadAllOpinions();
}

// Logout
async function handleLogout() {
    try {
        const response = await fetch('auth.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ action: 'logout' })
        });
        
        const result = await response.json();
        
        if (result.success) {
            window.location.href = 'login.php';
        }
    } catch (error) {
        console.error('Error en logout:', error);
        window.location.href = 'login.php';
    }
}

// Cambio de contraseña
async function handlePasswordChange(e) {
    e.preventDefault();
    
    const currentPassword = document.getElementById('current-password')?.value || '';
    const newPassword = document.getElementById('new-password')?.value || '';
    const confirmPassword = document.getElementById('confirm-password')?.value || '';
    
    if (newPassword !== confirmPassword) {
        showNotification('Las contraseñas no coinciden', 'error');
        return;
    }
    
    if (newPassword.length < 8) {
        showNotification('La nueva contraseña debe tener al menos 8 caracteres', 'error');
        return;
    }
    
    try {
        const response = await fetch('auth.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'change_password',
                current_password: currentPassword,
                new_password: newPassword
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Contraseña actualizada correctamente', 'success');
            const form = document.getElementById('change-password-form');
            if (form) form.reset();
        } else {
            showNotification(result.message, 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error de conexión', 'error');
    }
}

// Exportar opiniones
async function exportOpinions() {
    try {
        const params = new URLSearchParams({
            action: 'export_opinions',
            ...adminState.filters
        });
        
        const response = await fetch(`${ADMIN_API}?${params}`);
        
        if (response.ok) {
            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `opiniones_${new Date().toISOString().split('T')[0]}.csv`;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
            
            showNotification('Exportación completada', 'success');
        } else {
            showNotification('Error al exportar datos', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error de conexión', 'error');
    }
}

// Estadísticas detalladas
async function loadDetailedStats() {
    try {
        const response = await fetch(`${ADMIN_API}?action=get_detailed_stats`);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const data = await response.json();
        
        if (data.success) {
            displayDetailedStats(data.stats);
        } else {
            showNotification('Error cargando estadísticas detalladas', 'error');
        }
    } catch (error) {
        console.error('Error cargando estadísticas:', error);
        showNotification('Error cargando estadísticas: ' + error.message, 'error');
    }
}

function displayDetailedStats(stats) {
    const container = document.getElementById('detailed-stats');
    
    if (!container) {
        console.error('Container detailed-stats no encontrado');
        return;
    }
    
    let html = `
        <div class="space-y-8">
            <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-2xl p-6 border border-blue-200">
                <h4 class="text-xl font-bold text-blue-800 mb-6 flex items-center gap-2">
                    <i class="fas fa-star text-yellow-500"></i>
                    Distribución por Calificación
                </h4>
                <div class="space-y-4">
    `;
    
    for (let i = 5; i >= 1; i--) {
        const count = stats.distribucion_calificaciones?.[i] || 0;
        const total = stats.general?.total_opiniones || 1;
        const percentage = ((count / total) * 100).toFixed(1);
        
        const starColors = ['text-red-500', 'text-orange-500', 'text-yellow-500', 'text-lime-500', 'text-green-500'];
        const bgColors = ['bg-red-500', 'bg-orange-500', 'bg-yellow-500', 'bg-lime-500', 'bg-green-500'];
        
        html += `
            <div class="flex items-center gap-4">
                <div class="flex items-center gap-1 w-16">
                    <span class="font-medium text-gray-700">${i}</span>
                    <i class="fas fa-star ${starColors[i-1]} text-sm"></i>
                </div>
                <div class="flex-1 bg-gray-200 rounded-full h-3 overflow-hidden">
                    <div class="h-full ${bgColors[i-1]} transition-all duration-1000 ease-out rounded-full" style="width: ${percentage}%;"></div>
                </div>
                <div class="text-right min-w-[100px]">
                    <span class="font-semibold text-gray-900">${count}</span>
                    <span class="text-sm text-gray-500 ml-2">(${percentage}%)</span>
                </div>
            </div>
        `;
    }
    
    html += `
                </div>
            </div>
        </div>
    `;
    
    container.innerHTML = html;
}

// Sistema de notificaciones
function showNotification(message, type = 'info') {
    // Remover notificaciones existentes
    const existingNotifications = document.querySelectorAll('.admin-notification');
    existingNotifications.forEach(n => n.remove());
    
    const notification = document.createElement('div');
    notification.className = `admin-notification fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg max-w-sm ${getNotificationClass(type)}`;
    notification.innerHTML = `
        <div class="flex items-center">
            <i class="fas fa-${getNotificationIcon(type)} mr-2"></i>
            <span class="flex-1">${escapeHtml(message)}</span>
            <button onclick="this.parentElement.parentElement.remove()" class="ml-2 text-current opacity-70 hover:opacity-100">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 5000);
}

function getNotificationClass(type) {
    const classes = {
        success: 'bg-green-500 text-white',
        error: 'bg-red-500 text-white',
        warning: 'bg-yellow-500 text-black',
        info: 'bg-blue-500 text-white'
    };
    return classes[type] || classes.info;
}

function getNotificationIcon(type) {
    const icons = {
        success: 'check-circle',
        error: 'exclamation-circle',
        warning: 'exclamation-triangle',
        info: 'info-circle'
    };
    return icons[type] || icons.info;
}

// Modal de confirmación - CORREGIDO
function setupModalListeners() {
    const modal = document.getElementById('confirm-modal');
    const closeBtn = document.getElementById('modal-close');
    const cancelBtn = document.getElementById('modal-cancel');
    
    if (closeBtn) {
        closeBtn.addEventListener('click', closeConfirmModal);
    }
    
    if (cancelBtn) {
        cancelBtn.addEventListener('click', closeConfirmModal);
    }
    
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeConfirmModal();
            }
        });
    }
}

function showConfirmModal(title, message, onConfirm) {
    const modal = document.getElementById('confirm-modal');
    const titleEl = document.getElementById('modal-title');
    const messageEl = document.getElementById('modal-message');
    const confirmBtn = document.getElementById('modal-confirm');
    
    if (!modal || !titleEl || !messageEl || !confirmBtn) {
        console.error('❌ Elementos del modal no encontrados');
        // Ejecutar directamente si no hay modal
        if (confirm(message)) {
            onConfirm();
        }
        return;
    }
    
    titleEl.textContent = title;
    messageEl.textContent = message;
    
    // Guardar callback actual
    currentConfirmCallback = onConfirm;
    
    // Limpiar event listeners anteriores
    const newConfirmBtn = confirmBtn.cloneNode(true);
    confirmBtn.parentNode.replaceChild(newConfirmBtn, confirmBtn);
    
    // Agregar nuevo event listener
    newConfirmBtn.addEventListener('click', function() {
        if (currentConfirmCallback) {
            currentConfirmCallback();
            currentConfirmCallback = null;
        }
        closeConfirmModal();
    });
    
    modal.style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeConfirmModal() {
    const modal = document.getElementById('confirm-modal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
    currentConfirmCallback = null;
}

// Función para refrescar la sección actual
function refreshCurrentSection() {
    switch(adminState.currentSection) {
        case 'dashboard':
            loadDashboardData();
            break;
        case 'opinions':
            loadAllOpinions();
            break;
        case 'stats':
            loadDetailedStats();
            break;
    }
    
    showNotification('Datos actualizados', 'success');
}

// Función utilitaria para escapar HTML
function escapeHtml(text) {
    if (typeof text !== 'string') {
        return String(text);
    }
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Verificar sesión periódicamente
setInterval(async function() {
    try {
        const response = await fetch(`${ADMIN_API}?action=check_session`);
        if (!response.ok) {
            throw new Error('Session check failed');
        }
        const result = await response.json();
        
        if (!result.success) {
            console.warn('⚠️ Sesión expirada, redirigiendo al login...');
            window.location.href = 'login.php';
        }
    } catch (error) {
        console.error('❌ Error verificando sesión:', error);
        // En caso de error, asumir que la sesión sigue válida
    }
}, 60000); // Cada minuto

// Funciones de utilidad global
window.escapeHtml = escapeHtml;
window.showNotification = showNotification;
window.refreshCurrentSection = refreshCurrentSection;

console.log('✅ Panel.js cargado correctamente');