<?php
// admin/api.php CORREGIDO - Con funciones de moderar/eliminar
require_once 'auth.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Log de debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Manejar preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

class AdminAPI {
    private $auth;
    private $pdo;
    
    public function __construct() {
        $this->auth = new AdminAuth();
        
        // Verificar autenticación para todas las acciones
        if (!$this->auth->isLoggedIn()) {
            $this->sendResponse(['success' => false, 'message' => 'No autorizado'], 401);
        }
        
        // Conectar a la base de datos
        try {
            $this->pdo = new PDO("sqlite:../opiniones_anonimas.db");
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Database connection error: " . $e->getMessage());
            $this->sendResponse(['success' => false, 'message' => 'Error de base de datos'], 500);
        }
    }
    
    public function handleRequest() {
        try {
            $method = $_SERVER['REQUEST_METHOD'];
            
            if ($method === 'GET') {
                $action = $_GET['action'] ?? '';
                error_log("Admin API: GET request with action: " . $action);
                $this->handleGetRequest($action);
            } else if ($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                $action = $input['action'] ?? '';
                error_log("Admin API: POST request with action: " . $action . " with data: " . json_encode($input));
                $this->handlePostRequest($action, $input);
            } else {
                $this->sendResponse(['success' => false, 'message' => 'Método no permitido'], 405);
            }
        } catch (Exception $e) {
            error_log("Admin API Error: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            $this->sendResponse(['success' => false, 'message' => 'Error interno del servidor: ' . $e->getMessage()], 500);
        }
    }
    
    private function handleGetRequest($action) {
        switch ($action) {
            case 'get_admin_stats':
            case 'get_stats': // Alias para compatibilidad
                $this->getAdminStats();
                break;
                
            case 'get_recent_opinions':
                $this->getRecentOpinions();
                break;
                
            case 'get_all_opinions':
                $this->getAllOpinions();
                break;
                
            case 'get_detailed_stats':
                $this->getDetailedStats();
                break;
                
            case 'export_opinions':
                $this->exportOpinions();
                break;
                
            case 'check_session':
                $this->checkSession();
                break;
                
            default:
                $this->sendResponse(['success' => false, 'message' => 'Acción no reconocida: ' . $action], 400);
        }
    }
    
    private function handlePostRequest($action, $data) {
        switch ($action) {
            case 'update_opinion_status':
                $this->updateOpinionStatus($data);
                break;
                
            case 'bulk_update_opinions':
                $this->bulkUpdateOpinions($data);
                break;
                
            case 'delete_opinion_permanently':
                $this->deleteOpinionPermanently($data);
                break;
                
            default:
                $this->sendResponse(['success' => false, 'message' => 'Acción no reconocida: ' . $action], 400);
        }
    }
    
    private function getAdminStats() {
        try {
            error_log("Getting admin stats...");
            $stats = [];
            
            // Total de opiniones por estado
            $stmt = $this->pdo->query("
                SELECT 
                    estado,
                    COUNT(*) as total
                FROM opiniones 
                GROUP BY estado
            ");
            
            $stats['por_estado'] = [];
            while ($row = $stmt->fetch()) {
                $stats['por_estado'][$row['estado']] = (int)$row['total'];
            }
            
            // Total de opiniones por tipo (solo activas para stats públicas)
            $stmt = $this->pdo->query("
                SELECT 
                    tipo_opinion,
                    COUNT(*) as total,
                    AVG(calificacion) as promedio_calificacion
                FROM opiniones 
                WHERE estado = 'activa'
                GROUP BY tipo_opinion
            ");
            
            $stats['por_tipo'] = [];
            while ($row = $stmt->fetch()) {
                $stats['por_tipo'][$row['tipo_opinion']] = [
                    'total' => (int)$row['total'],
                    'promedio_calificacion' => round((float)$row['promedio_calificacion'], 2)
                ];
            }
            
            // Estadísticas por categoría
            $stmt = $this->pdo->query("
                SELECT 
                    tipo_opinion,
                    categoria,
                    COUNT(*) as total,
                    AVG(calificacion) as promedio_calificacion
                FROM opiniones 
                WHERE estado = 'activa'
                GROUP BY tipo_opinion, categoria
                ORDER BY tipo_opinion, total DESC
            ");
            
            $stats['por_categoria'] = [];
            while ($row = $stmt->fetch()) {
                if (!isset($stats['por_categoria'][$row['tipo_opinion']])) {
                    $stats['por_categoria'][$row['tipo_opinion']] = [];
                }
                
                $stats['por_categoria'][$row['tipo_opinion']][] = [
                    'categoria' => $row['categoria'],
                    'total' => (int)$row['total'],
                    'promedio_calificacion' => round((float)$row['promedio_calificacion'], 2)
                ];
            }
            
            // Distribución de calificaciones
            $stmt = $this->pdo->query("
                SELECT 
                    calificacion,
                    COUNT(*) as total
                FROM opiniones 
                WHERE estado = 'activa'
                GROUP BY calificacion
                ORDER BY calificacion
            ");
            
            $stats['distribucion_calificaciones'] = [];
            while ($row = $stmt->fetch()) {
                $stats['distribucion_calificaciones'][$row['calificacion']] = (int)$row['total'];
            }
            
            // Total general
            $stmt = $this->pdo->query("
                SELECT 
                    COUNT(*) as total_general,
                    AVG(calificacion) as promedio_general,
                    COUNT(CASE WHEN estado = 'activa' THEN 1 END) as total_activas,
                    COUNT(CASE WHEN estado = 'moderada' THEN 1 END) as total_moderadas,
                    COUNT(CASE WHEN estado = 'eliminada' THEN 1 END) as total_eliminadas
                FROM opiniones
            ");
            $general = $stmt->fetch();
            
            $stats['general'] = [
                'total_opiniones' => (int)$general['total_activas'],
                'total_todas' => (int)$general['total_general'],
                'total_activas' => (int)$general['total_activas'],
                'total_moderadas' => (int)$general['total_moderadas'],
                'total_eliminadas' => (int)$general['total_eliminadas'],
                'promedio_general' => round((float)$general['promedio_general'], 2)
            ];
            
            error_log("Stats generated successfully: " . json_encode($stats['general']));
            $this->sendResponse(['success' => true, 'stats' => $stats]);
            
        } catch (Exception $e) {
            error_log("Error in getAdminStats: " . $e->getMessage());
            
            // Devolver estadísticas vacías en caso de error
            $empty_stats = [
                'general' => [
                    'total_opiniones' => 0,
                    'total_todas' => 0,
                    'total_activas' => 0,
                    'total_moderadas' => 0,
                    'total_eliminadas' => 0,
                    'promedio_general' => 0
                ],
                'por_tipo' => [],
                'por_categoria' => [],
                'distribucion_calificaciones' => []
            ];
            
            $this->sendResponse(['success' => true, 'stats' => $empty_stats]);
        }
    }
    
    private function getRecentOpinions() {
        $limit = min((int)($_GET['limit'] ?? 10), 50);
        
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, tipo_opinion, categoria, titulo, mensaje, calificacion, estado, fecha_creacion
                FROM opiniones 
                ORDER BY fecha_creacion DESC 
                LIMIT ?
            ");
            $stmt->execute([$limit]);
            
            $opinions = [];
            while ($row = $stmt->fetch()) {
                $opinions[] = [
                    'id' => (int)$row['id'],
                    'tipo_opinion' => $row['tipo_opinion'],
                    'categoria' => $row['categoria'],
                    'titulo' => $row['titulo'],
                    'mensaje' => $row['mensaje'],
                    'calificacion' => (int)$row['calificacion'],
                    'estado' => $row['estado'],
                    'fecha_creacion' => $row['fecha_creacion']
                ];
            }
            
            $this->sendResponse(['success' => true, 'opinions' => $opinions]);
            
        } catch (Exception $e) {
            error_log("Error in getRecentOpinions: " . $e->getMessage());
            $this->sendResponse(['success' => false, 'message' => 'Error obteniendo opiniones recientes'], 500);
        }
    }
    
    private function getAllOpinions() {
        try {
            $page = (int)($_GET['page'] ?? 0);
            $limit = min((int)($_GET['limit'] ?? 10), 50);
            $offset = $page * $limit;
            
            // Construir filtros
            $where_conditions = ['1=1'];
            $params = [];
            
            if (!empty($_GET['status'])) {
                $where_conditions[] = "estado = ?";
                $params[] = $_GET['status'];
            }
            
            if (!empty($_GET['type'])) {
                $where_conditions[] = "tipo_opinion = ?";
                $params[] = $_GET['type'];
            }
            
            if (!empty($_GET['category'])) {
                $where_conditions[] = "categoria = ?";
                $params[] = $_GET['category'];
            }
            
            if (!empty($_GET['rating'])) {
                $where_conditions[] = "calificacion = ?";
                $params[] = (int)$_GET['rating'];
            }
            
            if (!empty($_GET['search'])) {
                $where_conditions[] = "(titulo LIKE ? OR mensaje LIKE ?)";
                $search_term = '%' . $_GET['search'] . '%';
                $params[] = $search_term;
                $params[] = $search_term;
            }
            
            $where_clause = implode(' AND ', $where_conditions);
            
            // Contar total para paginación
            $count_sql = "SELECT COUNT(*) as total FROM opiniones WHERE {$where_clause}";
            $count_stmt = $this->pdo->prepare($count_sql);
            $count_stmt->execute($params);
            $total_count = $count_stmt->fetch()['total'];
            
            // Obtener opiniones
            $sql = "
                SELECT id, tipo_opinion, categoria, titulo, mensaje, calificacion, estado, fecha_creacion
                FROM opiniones 
                WHERE {$where_clause}
                ORDER BY fecha_creacion DESC 
                LIMIT ? OFFSET ?
            ";
            
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            $opinions = [];
            while ($row = $stmt->fetch()) {
                $opinions[] = [
                    'id' => (int)$row['id'],
                    'tipo_opinion' => $row['tipo_opinion'],
                    'categoria' => $row['categoria'],
                    'titulo' => $row['titulo'],
                    'mensaje' => $row['mensaje'],
                    'calificacion' => (int)$row['calificacion'],
                    'estado' => $row['estado'],
                    'fecha_creacion' => $row['fecha_creacion']
                ];
            }
            
            $total_pages = ceil($total_count / $limit);
            $has_more = ($page + 1) < $total_pages;
            
            $pagination = [
                'current_page' => $page,
                'total_pages' => $total_pages,
                'total_count' => $total_count,
                'has_more' => $has_more,
                'per_page' => $limit
            ];
            
            $this->sendResponse([
                'success' => true, 
                'opinions' => $opinions,
                'pagination' => $pagination
            ]);
            
        } catch (Exception $e) {
            error_log("Error in getAllOpinions: " . $e->getMessage());
            $this->sendResponse(['success' => false, 'message' => 'Error obteniendo opiniones'], 500);
        }
    }
    
    private function getDetailedStats() {
        $this->getAdminStats();
    }
    
    // *** FUNCIÓN PRINCIPAL PARA ACTUALIZAR ESTADO DE OPINIÓN ***
    private function updateOpinionStatus($data) {
        try {
            $id = (int)($data['id'] ?? 0);
            $status = $data['status'] ?? '';
            
            error_log("Updating opinion status - ID: {$id}, Status: {$status}");
            
            // Validar datos
            if (!$id || $id <= 0) {
                $this->sendResponse(['success' => false, 'message' => 'ID de opinión inválido'], 400);
                return;
            }
            
            if (!in_array($status, ['activa', 'moderada', 'eliminada'])) {
                $this->sendResponse(['success' => false, 'message' => 'Estado inválido'], 400);
                return;
            }
            
            // Verificar que la opinión existe
            $stmt = $this->pdo->prepare("SELECT id, estado FROM opiniones WHERE id = ?");
            $stmt->execute([$id]);
            $opinion = $stmt->fetch();
            
            if (!$opinion) {
                $this->sendResponse(['success' => false, 'message' => 'Opinión no encontrada'], 404);
                return;
            }
            
            // Actualizar estado
            $stmt = $this->pdo->prepare("UPDATE opiniones SET estado = ? WHERE id = ?");
            $success = $stmt->execute([$status, $id]);
            
            if ($success && $stmt->rowCount() > 0) {
                error_log("Opinion {$id} status updated successfully to {$status}");
                $this->sendResponse([
                    'success' => true, 
                    'message' => "Opinión {$status} correctamente",
                    'id' => $id,
                    'new_status' => $status,
                    'old_status' => $opinion['estado']
                ]);
            } else {
                error_log("Failed to update opinion {$id} status");
                $this->sendResponse(['success' => false, 'message' => 'Error al actualizar la opinión'], 500);
            }
            
        } catch (Exception $e) {
            error_log("Error in updateOpinionStatus: " . $e->getMessage());
            $this->sendResponse(['success' => false, 'message' => 'Error interno del servidor'], 500);
        }
    }
    
    private function bulkUpdateOpinions($data) {
        try {
            $ids = $data['ids'] ?? [];
            $status = $data['status'] ?? '';
            
            if (empty($ids) || !is_array($ids)) {
                $this->sendResponse(['success' => false, 'message' => 'Lista de IDs inválida'], 400);
                return;
            }
            
            if (!in_array($status, ['activa', 'moderada', 'eliminada'])) {
                $this->sendResponse(['success' => false, 'message' => 'Estado inválido'], 400);
                return;
            }
            
            // Sanitizar IDs
            $ids = array_map('intval', $ids);
            $ids = array_filter($ids, function($id) { return $id > 0; });
            
            if (empty($ids)) {
                $this->sendResponse(['success' => false, 'message' => 'No hay IDs válidos'], 400);
                return;
            }
            
            $placeholders = str_repeat('?,', count($ids) - 1) . '?';
            $sql = "UPDATE opiniones SET estado = ? WHERE id IN ({$placeholders})";
            
            $params = array_merge([$status], $ids);
            $stmt = $this->pdo->prepare($sql);
            $success = $stmt->execute($params);
            
            if ($success) {
                $affected = $stmt->rowCount();
                $this->sendResponse([
                    'success' => true, 
                    'message' => "Se actualizaron {$affected} opiniones",
                    'affected_count' => $affected
                ]);
            } else {
                $this->sendResponse(['success' => false, 'message' => 'Error al actualizar opiniones'], 500);
            }
            
        } catch (Exception $e) {
            error_log("Error in bulkUpdateOpinions: " . $e->getMessage());
            $this->sendResponse(['success' => false, 'message' => 'Error interno del servidor'], 500);
        }
    }
    
    private function deleteOpinionPermanently($data) {
        try {
            $id = (int)($data['id'] ?? 0);
            
            if (!$id || $id <= 0) {
                $this->sendResponse(['success' => false, 'message' => 'ID inválido'], 400);
                return;
            }
            
            $stmt = $this->pdo->prepare("DELETE FROM opiniones WHERE id = ?");
            $success = $stmt->execute([$id]);
            
            if ($success && $stmt->rowCount() > 0) {
                $this->sendResponse(['success' => true, 'message' => 'Opinión eliminada permanentemente']);
            } else {
                $this->sendResponse(['success' => false, 'message' => 'Opinión no encontrada o error al eliminar'], 404);
            }
            
        } catch (Exception $e) {
            error_log("Error in deleteOpinionPermanently: " . $e->getMessage());
            $this->sendResponse(['success' => false, 'message' => 'Error interno del servidor'], 500);
        }
    }
    
    private function exportOpinions() {
        try {
            // Construir filtros similares a getAllOpinions
            $where_conditions = ['1=1'];
            $params = [];
            
            if (!empty($_GET['status'])) {
                $where_conditions[] = "estado = ?";
                $params[] = $_GET['status'];
            }
            
            if (!empty($_GET['type'])) {
                $where_conditions[] = "tipo_opinion = ?";
                $params[] = $_GET['type'];
            }
            
            if (!empty($_GET['category'])) {
                $where_conditions[] = "categoria = ?";
                $params[] = $_GET['category'];
            }
            
            if (!empty($_GET['rating'])) {
                $where_conditions[] = "calificacion = ?";
                $params[] = (int)$_GET['rating'];
            }
            
            if (!empty($_GET['search'])) {
                $where_conditions[] = "(titulo LIKE ? OR mensaje LIKE ?)";
                $search_term = '%' . $_GET['search'] . '%';
                $params[] = $search_term;
                $params[] = $search_term;
            }
            
            $where_clause = implode(' AND ', $where_conditions);
            
            $sql = "
                SELECT 
                    id,
                    tipo_opinion,
                    categoria,
                    titulo,
                    mensaje,
                    calificacion,
                    estado,
                    fecha_creacion
                FROM opiniones 
                WHERE {$where_clause}
                ORDER BY fecha_creacion DESC
            ";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            // Configurar headers para descarga CSV
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="opiniones_' . date('Y-m-d') . '.csv"');
            header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
            header('Pragma: public');
            
            $output = fopen('php://output', 'w');
            
            // BOM para UTF-8
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Headers del CSV
            fputcsv($output, [
                'ID',
                'Tipo',
                'Categoría',
                'Título',
                'Mensaje',
                'Calificación',
                'Estado',
                'Fecha de Creación'
            ], ';');
            
            // Datos
            while ($row = $stmt->fetch()) {
                fputcsv($output, [
                    $row['id'],
                    $row['tipo_opinion'] === 'rh' ? 'Recursos Humanos' : 'Empresa',
                    $row['categoria'],
                    $row['titulo'],
                    $row['mensaje'],
                    $row['calificacion'],
                    ucfirst($row['estado']),
                    $row['fecha_creacion']
                ], ';');
            }
            
            fclose($output);
            exit();
            
        } catch (Exception $e) {
            error_log("Error in exportOpinions: " . $e->getMessage());
            $this->sendResponse(['success' => false, 'message' => 'Error exportando datos'], 500);
        }
    }
    
    private function checkSession() {
        try {
            $this->sendResponse([
                'success' => true, 
                'user' => [
                    'usuario' => $_SESSION['admin_usuario'] ?? 'unknown',
                    'nombre' => $_SESSION['admin_nombre'] ?? 'Admin'
                ]
            ]);
        } catch (Exception $e) {
            error_log("Error in checkSession: " . $e->getMessage());
            $this->sendResponse(['success' => false, 'message' => 'Error verificando sesión'], 500);
        }
    }
    
    private function sendResponse($data, $status_code = 200) {
        http_response_code($status_code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit();
    }
}

// Inicializar y manejar la request
try {
    $api = new AdminAPI();
    $api->handleRequest();
} catch (Exception $e) {
    error_log("Fatal error in AdminAPI: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error interno del servidor'
    ], JSON_UNESCAPED_UNICODE);
}
?>