<?php
require_once 'auth.php';

$auth = new AdminAuth();
$auth->requireAuth(); // Redirige al login si no está autenticado
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - Opiniones</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        burgundy: '#6D2323',
                        crimson: '#DC2032',
                        cream: '#E5D0AC',
                        ivory: '#FEF9E1',
                    },
                    fontFamily: {
                        sans: ['Segoe UI', 'Tahoma', 'Geneva', 'Verdana', 'sans-serif'],
                    },
                    animation: {
                        'slide-in': 'slideIn 0.3s ease-out',
                        'fade-in': 'fadeIn 0.4s ease-out',
                        'pulse-gentle': 'pulseGentle 2s ease-in-out infinite',
                        'bounce-subtle': 'bounceSubtle 1s ease-in-out infinite',
                        'shimmer': 'shimmer 2s linear infinite',
                    },
                    keyframes: {
                        slideIn: {
                            'from': { opacity: '0', transform: 'translateY(-20px)' },
                            'to': { opacity: '1', transform: 'translateY(0)' }
                        },
                        fadeIn: {
                            'from': { opacity: '0' },
                            'to': { opacity: '1' }
                        },
                        pulseGentle: {
                            '0%, 100%': { transform: 'scale(1)' },
                            '50%': { transform: 'scale(1.02)' }
                        },
                        bounceSubtle: {
                            '0%, 100%': { transform: 'translateY(0)' },
                            '50%': { transform: 'translateY(-2px)' }
                        },
                        shimmer: {
                            '0%': { backgroundPosition: '-200% 0' },
                            '100%': { backgroundPosition: '200% 0' }
                        }
                    }
                }
            }
        }
    </script>
    <style>
        @media (prefers-reduced-motion: reduce) {
            * {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
        
        .shimmer-bg {
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            background-size: 200% 100%;
        }
        
        .glass-effect {
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.9);
        }
        
        .sidebar-shadow {
            box-shadow: 4px 0 20px rgba(109, 35, 35, 0.1);
        }
    </style>
</head>
<body class="font-sans bg-ivory">
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <aside class="fixed left-0 top-0 z-40 w-72 h-screen bg-gradient-to-b from-burgundy to-crimson text-white transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out sidebar-shadow" id="admin-sidebar">
            <!-- Header del Sidebar -->
            <div class="p-6 border-b border-white/20">
                <div class="animate-fade-in">
                    <h1 class="text-2xl font-bold flex items-center gap-3 mb-2">
                        <i class="fas fa-shield-alt text-cream animate-bounce-subtle"></i>
                        Admin Panel
                    </h1>
                    <div class="flex items-center gap-2 text-ivory/80 text-sm">
                        <i class="fas fa-user text-cream"></i>
                        <span><?php echo htmlspecialchars($_SESSION['admin_nombre']); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Navegación -->
            <nav class="p-4">
                <ul class="space-y-2">
                    <li class="animate-fade-in" style="animation-delay: 0.1s;">
                        <a href="#dashboard" class="nav-link group flex items-center gap-3 p-3 rounded-xl hover:bg-white/10 transition-all duration-200 active" data-section="dashboard">
                            <i class="fas fa-tachometer-alt text-cream group-hover:scale-110 transition-transform duration-200"></i>
                            <span class="font-medium">Dashboard</span>
                        </a>
                    </li>
                    <li class="animate-fade-in" style="animation-delay: 0.2s;">
                        <a href="#opinions" class="nav-link group flex items-center gap-3 p-3 rounded-xl hover:bg-white/10 transition-all duration-200" data-section="opinions">
                            <i class="fas fa-comments text-cream group-hover:scale-110 transition-transform duration-200"></i>
                            <span class="font-medium">Opiniones</span>
                            <span class="badge ml-auto bg-cream text-burgundy px-2 py-1 rounded-full text-xs font-bold" id="opinions-count">0</span>
                        </a>
                    </li>
                    <li class="animate-fade-in" style="animation-delay: 0.3s;">
                        <a href="#stats" class="nav-link group flex items-center gap-3 p-3 rounded-xl hover:bg-white/10 transition-all duration-200" data-section="stats">
                            <i class="fas fa-chart-bar text-cream group-hover:scale-110 transition-transform duration-200"></i>
                            <span class="font-medium">Estadísticas</span>
                        </a>
                    </li>
                    <li class="animate-fade-in" style="animation-delay: 0.4s;">
                        <a href="#" id="logout-btn" class="group flex items-center gap-3 p-3 rounded-xl hover:bg-red-500/20 hover:text-red-200 transition-all duration-200">
                            <i class="fas fa-sign-out-alt text-red-300 group-hover:scale-110 transition-transform duration-200"></i>
                            <span class="font-medium">Cerrar Sesión</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 lg:ml-72 transition-all duration-300" id="admin-main">
            <!-- Topbar -->
            <div class="glass-effect border-b border-cream/30 p-4 lg:p-6 sticky top-0 z-30">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <button class="lg:hidden text-burgundy hover:bg-cream/30 p-2 rounded-lg transition-colors duration-200" id="mobile-menu-toggle">
                            <i class="fas fa-bars text-xl"></i>
                        </button>
                        <h2 class="text-2xl lg:text-3xl font-bold text-burgundy flex items-center gap-3 animate-fade-in" id="page-title">
                            <i class="fas fa-tachometer-alt text-crimson"></i>
                            Dashboard
                        </h2>
                    </div>
                    
                    <div class="flex items-center gap-3">
                        <a href="../index.html" target="_blank" class="hidden sm:flex items-center gap-2 bg-cream hover:bg-burgundy hover:text-white text-burgundy px-4 py-2 rounded-full font-medium transition-all duration-200 transform hover:scale-105">
                            <i class="fas fa-external-link-alt text-sm"></i>
                            <span class="hidden md:inline">Ver sitio público</span>
                        </a>
                        <button class="bg-gradient-to-r from-crimson to-burgundy hover:from-burgundy hover:to-crimson text-white px-4 py-2 rounded-full font-medium transition-all duration-200 transform hover:scale-105 flex items-center gap-2" id="refresh-btn">
                            <i class="fas fa-sync-alt"></i>
                            <span class="hidden sm:inline">Actualizar</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Dashboard Section -->
            <div id="dashboard-section" class="p-4 lg:p-6">
                <!-- Stats Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 mb-8">
                    <div class="bg-white rounded-2xl p-6 shadow-lg border border-cream/50 relative overflow-hidden group hover:shadow-xl transition-all duration-300 animate-fade-in">
                        <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-crimson to-burgundy"></div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="bg-gradient-to-br from-crimson/10 to-burgundy/10 p-3 rounded-xl">
                                <i class="fas fa-comments text-2xl text-crimson group-hover:scale-110 transition-transform duration-200"></i>
                            </div>
                            <div class="text-right">
                                <div class="text-3xl font-bold text-burgundy" id="total-opinions">0</div>
                                <div class="text-sm text-gray-500 uppercase tracking-wide">Total Opiniones</div>
                            </div>
                        </div>
                        <div class="shimmer-bg animate-shimmer absolute inset-0 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                    </div>
                    
                    <div class="bg-white rounded-2xl p-6 shadow-lg border border-cream/50 relative overflow-hidden group hover:shadow-xl transition-all duration-300 animate-fade-in" style="animation-delay: 0.1s;">
                        <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-blue-500 to-blue-600"></div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="bg-gradient-to-br from-blue-100 to-blue-50 p-3 rounded-xl">
                                <i class="fas fa-users text-2xl text-blue-600 group-hover:scale-110 transition-transform duration-200"></i>
                            </div>
                            <div class="text-right">
                                <div class="text-3xl font-bold text-burgundy" id="rh-opinions">0</div>
                                <div class="text-sm text-gray-500 uppercase tracking-wide">Opiniones RH</div>
                            </div>
                        </div>
                        <div class="shimmer-bg animate-shimmer absolute inset-0 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                    </div>
                    
                    <div class="bg-white rounded-2xl p-6 shadow-lg border border-cream/50 relative overflow-hidden group hover:shadow-xl transition-all duration-300 animate-fade-in" style="animation-delay: 0.2s;">
                        <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-purple-500 to-purple-600"></div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="bg-gradient-to-br from-purple-100 to-purple-50 p-3 rounded-xl">
                                <i class="fas fa-building text-2xl text-purple-600 group-hover:scale-110 transition-transform duration-200"></i>
                            </div>
                            <div class="text-right">
                                <div class="text-3xl font-bold text-burgundy" id="empresa-opinions">0</div>
                                <div class="text-sm text-gray-500 uppercase tracking-wide">Opiniones Empresa</div>
                            </div>
                        </div>
                        <div class="shimmer-bg animate-shimmer absolute inset-0 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                    </div>
                    
                    <div class="bg-white rounded-2xl p-6 shadow-lg border border-cream/50 relative overflow-hidden group hover:shadow-xl transition-all duration-300 animate-fade-in" style="animation-delay: 0.3s;">
                        <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-yellow-500 to-orange-500"></div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="bg-gradient-to-br from-yellow-100 to-orange-50 p-3 rounded-xl">
                                <i class="fas fa-star text-2xl text-yellow-600 group-hover:scale-110 transition-transform duration-200"></i>
                            </div>
                            <div class="text-right">
                                <div class="text-3xl font-bold text-burgundy" id="avg-rating">0.0</div>
                                <div class="text-sm text-gray-500 uppercase tracking-wide">Calificación Promedio</div>
                            </div>
                        </div>
                        <div class="shimmer-bg animate-shimmer absolute inset-0 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                    </div>
                </div>

                <!-- Opiniones Recientes -->
                <div class="bg-white rounded-2xl shadow-lg border border-cream/50 overflow-hidden animate-fade-in" style="animation-delay: 0.4s;">
                    <div class="bg-gradient-to-r from-burgundy to-crimson text-white p-6">
                        <h3 class="text-xl font-bold flex items-center gap-3">
                            <i class="fas fa-clock"></i>
                            Opiniones Recientes
                        </h3>
                    </div>
                    <div id="recent-opinions" class="max-h-96 overflow-y-auto">
                        <div class="flex items-center justify-center p-12 text-gray-500">
                            <div class="text-center">
                                <i class="fas fa-spinner fa-spin text-3xl mb-4 text-crimson"></i>
                                <p>Cargando opiniones recientes...</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Opinions Section -->
            <div id="opinions-section" class="p-4 lg:p-6 hidden">
                <div class="bg-white rounded-2xl shadow-lg border border-cream/50 overflow-hidden">
                    <div class="bg-gradient-to-r from-burgundy to-crimson text-white p-6 flex items-center justify-between">
                        <h3 class="text-xl font-bold flex items-center gap-3">
                            <i class="fas fa-comments"></i>
                            Gestión de Opiniones
                        </h3>
                        <button class="bg-white/20 hover:bg-white/30 px-4 py-2 rounded-full font-medium transition-all duration-200 flex items-center gap-2" id="export-btn">
                            <i class="fas fa-download"></i>
                            Exportar
                        </button>
                    </div>
                    
                    <!-- Filtros -->
                    <div class="bg-gradient-to-r from-ivory to-cream p-6 border-b border-cream">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-burgundy mb-2">Estado</label>
                                <select id="filter-status" class="w-full p-3 border-2 border-cream rounded-xl bg-white focus:border-crimson focus:ring-4 focus:ring-crimson/10 transition-all duration-200">
                                    <option value="">Todos</option>
                                    <option value="activa">Activas</option>
                                    <option value="moderada">Moderadas</option>
                                    <option value="eliminada">Eliminadas</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-semibold text-burgundy mb-2">Tipo</label>
                                <select id="filter-type" class="w-full p-3 border-2 border-cream rounded-xl bg-white focus:border-crimson focus:ring-4 focus:ring-crimson/10 transition-all duration-200">
                                    <option value="">Todos</option>
                                    <option value="rh">Recursos Humanos</option>
                                    <option value="empresa">Empresa</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-semibold text-burgundy mb-2">Categoría</label>
                                <select id="filter-category" class="w-full p-3 border-2 border-cream rounded-xl bg-white focus:border-crimson focus:ring-4 focus:ring-crimson/10 transition-all duration-200">
                                    <option value="">Todas</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-semibold text-burgundy mb-2">Calificación</label>
                                <select id="filter-rating" class="w-full p-3 border-2 border-cream rounded-xl bg-white focus:border-crimson focus:ring-4 focus:ring-crimson/10 transition-all duration-200">
                                    <option value="">Todas</option>
                                    <option value="5">5 estrellas</option>
                                    <option value="4">4 estrellas</option>
                                    <option value="3">3 estrellas</option>
                                    <option value="2">2 estrellas</option>
                                    <option value="1">1 estrella</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-semibold text-burgundy mb-2">Buscar texto</label>
                                <input type="text" id="search-text" placeholder="Buscar en título o mensaje..." class="w-full p-3 border-2 border-cream rounded-xl bg-white focus:border-crimson focus:ring-4 focus:ring-crimson/10 transition-all duration-200">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Lista de Opiniones -->
                    <div id="all-opinions" class="min-h-[400px]">
                        <div class="flex items-center justify-center p-12 text-gray-500">
                            <div class="text-center">
                                <i class="fas fa-spinner fa-spin text-3xl mb-4 text-crimson"></i>
                                <p>Cargando todas las opiniones...</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Paginación -->
                    <div class="bg-gray-50 p-4 flex items-center justify-between border-t border-gray-200">
                        <button id="prev-page" disabled class="flex items-center gap-2 px-4 py-2 bg-gray-200 text-gray-500 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed hover:bg-gray-300 transition-colors duration-200">
                            <i class="fas fa-chevron-left"></i>
                            Anterior
                        </button>
                        <span class="text-gray-600 font-medium" id="page-info">Página 1 de 1</span>
                        <button id="next-page" disabled class="flex items-center gap-2 px-4 py-2 bg-gray-200 text-gray-500 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed hover:bg-gray-300 transition-colors duration-200">
                            Siguiente
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Stats Section -->
            <div id="stats-section" class="p-4 lg:p-6 hidden">
                <div class="bg-white rounded-2xl shadow-lg border border-cream/50 overflow-hidden">
                    <div class="bg-gradient-to-r from-burgundy to-crimson text-white p-6">
                        <h3 class="text-xl font-bold flex items-center gap-3">
                            <i class="fas fa-chart-bar"></i>
                            Estadísticas Detalladas
                        </h3>
                    </div>
                    <div id="detailed-stats" class="p-8">
                        <div class="flex items-center justify-center p-12 text-gray-500">
                            <div class="text-center">
                                <i class="fas fa-spinner fa-spin text-3xl mb-4 text-crimson"></i>
                                <p>Cargando estadísticas...</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Settings Section -->
            <div id="settings-section" class="p-4 lg:p-6 hidden">
                <div class="bg-white rounded-2xl shadow-lg border border-cream/50 overflow-hidden">
                    <div class="bg-gradient-to-r from-burgundy to-crimson text-white p-6">
                        <h3 class="text-xl font-bold flex items-center gap-3">
                            <i class="fas fa-cog"></i>
                            Configuración
                        </h3>
                    </div>
                    <div class="p-6">
                        <div class="max-w-md">
                            <h4 class="text-lg font-semibold text-burgundy mb-4">Cambiar Contraseña</h4>
                            <form id="change-password-form" class="space-y-4">
                                <div>
                                    <label for="current-password" class="block text-sm font-medium text-gray-700 mb-2">Contraseña Actual</label>
                                    <input type="password" id="current-password" required class="w-full p-3 border-2 border-cream rounded-xl focus:border-crimson focus:ring-4 focus:ring-crimson/10 transition-all duration-200">
                                </div>
                                <div>
                                    <label for="new-password" class="block text-sm font-medium text-gray-700 mb-2">Nueva Contraseña</label>
                                    <input type="password" id="new-password" required minlength="8" class="w-full p-3 border-2 border-cream rounded-xl focus:border-crimson focus:ring-4 focus:ring-crimson/10 transition-all duration-200">
                                </div>
                                <div>
                                    <label for="confirm-password" class="block text-sm font-medium text-gray-700 mb-2">Confirmar Nueva Contraseña</label>
                                    <input type="password" id="confirm-password" required class="w-full p-3 border-2 border-cream rounded-xl focus:border-crimson focus:ring-4 focus:ring-crimson/10 transition-all duration-200">
                                </div>
                                <button type="submit" class="bg-gradient-to-r from-crimson to-burgundy hover:from-burgundy hover:to-crimson text-white px-6 py-3 rounded-xl font-medium transition-all duration-200 transform hover:scale-105 flex items-center gap-2">
                                    <i class="fas fa-save"></i>
                                    Cambiar Contraseña
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal para confirmaciones -->
    <div id="confirm-modal" class="fixed inset-0 z-50 hidden bg-black/50 backdrop-blur-sm">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full animate-slide-in">
                <div class="bg-gradient-to-r from-burgundy to-crimson text-white p-6 rounded-t-2xl flex items-center justify-between">
                    <h3 id="modal-title" class="text-lg font-bold">Confirmar Acción</h3>
                    <button class="text-white/80 hover:text-white p-1 rounded-full hover:bg-white/20 transition-all duration-200" id="modal-close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="p-6">
                    <p id="modal-message" class="text-gray-600 mb-6">¿Estás seguro de realizar esta acción?</p>
                    <div class="flex gap-3 justify-end">
                        <button class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg font-medium transition-all duration-200" id="modal-cancel">Cancelar</button>
                        <button class="bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700 text-white px-4 py-2 rounded-lg font-medium transition-all duration-200" id="modal-confirm">Confirmar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="panel.js"></script>
    
    <!-- Animaciones optimizadas y funciones de renderizado -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Animación de aparición de elementos
            const animateElements = document.querySelectorAll('.animate-fade-in');
            animateElements.forEach((el, index) => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    el.style.transition = 'opacity 0.5s ease-out, transform 0.5s ease-out';
                    el.style.opacity = '1';
                    el.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });

        // Función para crear HTML de opinión (versión mejorada)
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
                            `` :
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
                <div class="border-b border-gray-100 p-6 hover:bg-gray-50 transition-colors duration-200 animate-fade-in" data-id="${opinion.id}">
                    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                        <div class="flex-1">
                            <div class="flex items-start justify-between gap-4 mb-3">
                                <h4 class="text-lg font-semibold text-burgundy leading-tight">${escapeHtml(opinion.titulo)}</h4>
                                <div class="flex items-center gap-1 text-sm">
                                    ${stars}
                                </div>
                            </div>
                            
                            <div class="flex flex-wrap items-center gap-2 mb-3">
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium ${typeClass}">
                                    <i class="${typeIcon} mr-1"></i>${typeText}
                                </span>
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-cream text-burgundy">
                                    ${escapeHtml(opinion.categoria)}
                                </span>
                                ${statusIndicator}
                            </div>
                            
                            <div class="bg-gradient-to-r from-ivory to-cream p-4 rounded-lg border-l-4 border-crimson mb-3">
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

        // Función para mostrar estadísticas detalladas
        function displayDetailedStats(stats) {
            const container = document.getElementById('detailed-stats');
            
            if (!container) {
                console.error('Container detailed-stats no encontrado');
                return;
            }
            
            let html = `
                <div class="space-y-8">
                    <div class="bg-gradient-to-r from-burgundy/5 to-crimson/5 rounded-2xl p-6 border border-burgundy/10">
                        <h4 class="text-xl font-bold text-burgundy mb-6 flex items-center gap-2">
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
                    
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <div class="bg-gradient-to-r from-blue-50 to-blue-100 rounded-2xl p-6 border border-blue-200">
                            <h5 class="font-bold text-blue-800 mb-4 flex items-center gap-2">
                                <i class="fas fa-users"></i>
                                Estadísticas RH
                            </h5>
                            <div class="space-y-2">
                                <div class="flex justify-between">
                                    <span class="text-blue-700">Total:</span>
                                    <span class="font-semibold text-blue-900">${stats.por_tipo?.rh?.total || 0}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-blue-700">Promedio:</span>
                                    <span class="font-semibold text-blue-900">${(stats.por_tipo?.rh?.promedio_calificacion || 0).toFixed(1)} ⭐</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-gradient-to-r from-purple-50 to-purple-100 rounded-2xl p-6 border border-purple-200">
                            <h5 class="font-bold text-purple-800 mb-4 flex items-center gap-2">
                                <i class="fas fa-building"></i>
                                Estadísticas Empresa
                            </h5>
                            <div class="space-y-2">
                                <div class="flex justify-between">
                                    <span class="text-purple-700">Total:</span>
                                    <span class="font-semibold text-purple-900">${stats.por_tipo?.empresa?.total || 0}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-purple-700">Promedio:</span>
                                    <span class="font-semibold text-purple-900">${(stats.por_tipo?.empresa?.promedio_calificacion || 0).toFixed(1)} ⭐</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            container.innerHTML = html;
            
            // Animar las barras de progreso
            setTimeout(() => {
                const bars = container.querySelectorAll('[style*="width"]');
                bars.forEach(bar => {
                    const width = bar.style.width;
                    bar.style.width = '0%';
                    setTimeout(() => {
                        bar.style.width = width;
                    }, 100);
                });
            }, 100);
        }

        // Función auxiliar para escapar HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>
</html>