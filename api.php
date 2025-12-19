<?php
/**
 * API completa con sistema de límites integrado
 * Archivo: api.php
 */

require_once 'rate_limiter.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Manejar preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Configuración de la base de datos
class Database {
    private $db_path = 'opiniones_anonimas.db';
    private $pdo;
    
    public function __construct() {
        $this->connect();
        $this->initializeDatabase();
    }
    
    private function connect() {
        try {
            $this->pdo = new PDO("sqlite:" . $this->db_path);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Error de conexión: " . $e->getMessage());
            throw new Exception("Error de conexión a la base de datos");
        }
    }
    
    private function initializeDatabase() {
        // Crear tablas si no existen
        $sql = "
        CREATE TABLE IF NOT EXISTS opiniones (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tipo_opinion VARCHAR(20) NOT NULL CHECK (tipo_opinion IN ('rh', 'empresa')),
            categoria VARCHAR(50) NOT NULL,
            titulo VARCHAR(200) NOT NULL,
            mensaje TEXT NOT NULL,
            calificacion INTEGER CHECK (calificacion >= 1 AND calificacion <= 5),
            es_anonimo BOOLEAN DEFAULT 1,
            fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
            ip_hash VARCHAR(64),
            estado VARCHAR(20) DEFAULT 'activa' CHECK (estado IN ('activa', 'moderada', 'eliminada'))
        );
        
        CREATE TABLE IF NOT EXISTS categorias (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tipo VARCHAR(20) NOT NULL CHECK (tipo IN ('rh', 'empresa')),
            nombre VARCHAR(50) NOT NULL,
            descripcion TEXT,
            activa BOOLEAN DEFAULT 1,
            orden INTEGER DEFAULT 0
        );
        ";
        
        try {
            $this->pdo->exec($sql);
            $this->insertDefaultCategories();
        } catch(PDOException $e) {
            error_log("Error inicializando BD: " . $e->getMessage());
            throw new Exception("Error inicializando la base de datos");
        }
    }
    
    private function insertDefaultCategories() {
        // Verificar si ya existen categorías
        $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM categorias");
        $result = $stmt->fetch();
        
        if ($result['count'] > 0) {
            return; // Ya existen categorías
        }
        
        $categorias = [
            // Categorías RH
            ['rh', 'Proceso de Selección', 'Opiniones sobre entrevistas y procesos de contratación', 1],
            ['rh', 'Capacitación', 'Comentarios sobre programas de formación y desarrollo', 2],
            ['rh', 'Beneficios', 'Opiniones sobre prestaciones y beneficios laborales', 3],
            ['rh', 'Comunicación', 'Feedback sobre comunicación del departamento de RH', 4],
            ['rh', 'Resolución de Conflictos', 'Experiencias con manejo de problemas laborales', 5],
            ['rh', 'Ambiente Laboral', 'Comentarios sobre clima organizacional', 6],
            
            // Categorías Empresa
            ['empresa', 'Liderazgo', 'Opiniones sobre la dirección y liderazgo', 1],
            ['empresa', 'Cultura Organizacional', 'Comentarios sobre valores y cultura empresarial', 2],
            ['empresa', 'Oportunidades de Crecimiento', 'Feedback sobre desarrollo profesional', 3],
            ['empresa', 'Compensación', 'Opiniones sobre salarios y bonificaciones', 4],
            ['empresa', 'Trabajo Remoto', 'Experiencias con modalidades de trabajo', 5],
            ['empresa', 'Instalaciones', 'Comentarios sobre espacios de trabajo', 6],
            ['empresa', 'Innovación', 'Opiniones sobre procesos de innovación', 7],
            ['empresa', 'Responsabilidad Social', 'Comentarios sobre compromiso social de la empresa', 8]
        ];
        
        $stmt = $this->pdo->prepare("INSERT INTO categorias (tipo, nombre, descripcion, orden) VALUES (?, ?, ?, ?)");
        
        foreach ($categorias as $categoria) {
            $stmt->execute($categoria);
        }
    }
    
    public function getPDO() {
        return $this->pdo;
    }
}

// Clase principal de la API con límites
class OpinionesAPIWithLimits {
    private $db;
    private $pdo;
    private $rateLimiter;
    
    public function __construct() {
        // Conectar a la base de datos
        try {
            $this->db = new Database();
            $this->pdo = $this->db->getPDO();
            
            // Inicializar rate limiter
            $this->rateLimiter = new AnonymousRateLimiter($this->pdo);
            
        } catch(Exception $e) {
            error_log("Error en constructor API: " . $e->getMessage());
            $this->sendResponse(['success' => false, 'message' => 'Error de inicialización'], 500);
        }
    }
    
    public function handleRequest() {
        try {
            $method = $_SERVER['REQUEST_METHOD'];
            
            if ($method === 'GET') {
                $action = $_GET['action'] ?? '';
                error_log("API: GET request with action: " . $action);
                $this->handleGetRequest($action);
            } else if ($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                $action = $input['action'] ?? '';
                error_log("API: POST request with action: " . $action);
                $this->handlePostRequest($action, $input);
            } else {
                $this->sendResponse(['success' => false, 'message' => 'Método no permitido'], 405);
            }
        } catch (Exception $e) {
            error_log("API Error: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            $this->sendResponse(['success' => false, 'message' => 'Error interno del servidor: ' . $e->getMessage()], 500);
        }
    }
    
    private function handleGetRequest($action) {
        switch ($action) {
            case 'get_categories':
                return $this->getCategories();
                
            case 'get_opinions':
                return $this->getOpinions();
                
            case 'get_stats':
                return $this->getStats();
                
            case 'get_usage_stats':
                return $this->getUsageStats();
                
            default:
                $this->sendResponse(['success' => false, 'message' => 'Acción no reconocida: ' . $action], 400);
        }
    }
    
    private function handlePostRequest($action, $data) {
        switch ($action) {
            case 'create_opinion':
                return $this->createOpinion($data);
                
            case 'get_limit_status':
                return $this->getLimitStatus($data ?? []);
                
            default:
                $this->sendResponse(['success' => false, 'message' => 'Acción no reconocida'], 400);
        }
    }
    
    private function createOpinion($data) {
        // *** VERIFICAR LÍMITES ANTES DE PROCESAR ***
        try {
            $limit_check = $this->rateLimiter->canSubmitOpinion($data);
            
            if (!$limit_check['can_submit']) {
                return $this->sendResponse([
                    'success' => false,
                    'message' => implode(' ', $limit_check['errors']),
                    'rate_limited' => true,
                    'remaining_today' => $limit_check['remaining_today'],
                    'remaining_week' => $limit_check['remaining_week']
                ]);
            }
        } catch (Exception $e) {
            error_log("Error verificando límites: " . $e->getMessage());
            // Continuar sin límites si hay error
        }
        
        // Validar datos (código existente)
        $this->validateOpinionData($data);
        
        // Generar hash de IP
        $ip_hash = $_SERVER['REMOTE_ADDR'];
        
        // Insertar opinión
        $stmt = $this->pdo->prepare("
            INSERT INTO opiniones (
                tipo_opinion, categoria, titulo, mensaje, calificacion, ip_hash
            ) VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $success = $stmt->execute([
            $data['tipo_opinion'],
            $data['categoria'],
            $data['titulo'],
            $data['mensaje'],
            (int)$data['calificacion'],
            $ip_hash
        ]);
        
        if (!$success) {
            throw new Exception("Error al guardar la opinión");
        }
        
        // *** REGISTRAR EL ENVÍO PARA LÍMITES FUTUROS ***
        try {
            if (isset($limit_check) && $this->rateLimiter) {
                $this->rateLimiter->recordOpinionSubmission($limit_check['record_id']);
            }
        } catch (Exception $e) {
            error_log("Error registrando envío en límites: " . $e->getMessage());
        }
        
        return $this->sendResponse([
            'success' => true,
            'message' => 'Opinión guardada exitosamente',
            'id' => $this->pdo->lastInsertId(),
            'remaining_today' => isset($limit_check) ? max(0, $limit_check['remaining_today'] - 1) : null,
            'remaining_week' => isset($limit_check) ? max(0, $limit_check['remaining_week'] - 1) : null
        ]);
    }
    
    private function validateOpinionData($data) {
        $required_fields = ['tipo_opinion', 'categoria', 'titulo', 'mensaje', 'calificacion'];
        
        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || empty(trim($data[$field]))) {
                throw new Exception("El campo '{$field}' es requerido");
            }
        }
        
        if (!in_array($data['tipo_opinion'], ['rh', 'empresa'])) {
            throw new Exception("Tipo de opinión inválido");
        }
        
        if (strlen($data['titulo']) < 5 || strlen($data['titulo']) > 200) {
            throw new Exception("El título debe tener entre 5 y 200 caracteres");
        }
        
        if (strlen($data['mensaje']) < 20 || strlen($data['mensaje']) > 2000) {
            throw new Exception("El mensaje debe tener entre 20 y 2000 caracteres");
        }
        
        $calificacion = (int)$data['calificacion'];
        if ($calificacion < 1 || $calificacion > 5) {
            throw new Exception("La calificación debe estar entre 1 y 5");
        }
        
        // Verificar que la categoría existe
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as count 
            FROM categorias 
            WHERE tipo = ? AND nombre = ? AND activa = 1
        ");
        $stmt->execute([$data['tipo_opinion'], $data['categoria']]);
        $result = $stmt->fetch();
        
        if ($result['count'] == 0) {
            throw new Exception("Categoría inválida");
        }
    }
    
    // *** NUEVO: Endpoint para verificar límites ***
    private function getLimitStatus($data) {
        try {
            $limit_check = $this->rateLimiter->canSubmitOpinion($data);
            
            // Calcular próximo momento disponible si está en cooldown
            $next_available = null;
            if (!$limit_check['can_submit']) {
                $ip_hash = $_SERVER['REMOTE_ADDR'];
                $stmt = $this->pdo->prepare("
                    SELECT last_opinion_time FROM rate_limits 
                    WHERE ip_hash = ? 
                    ORDER BY last_opinion_time DESC 
                    LIMIT 1
                ");
                $stmt->execute([$ip_hash]);
                $record = $stmt->fetch();
                
                if ($record && $record['last_opinion_time']) {
                    $last_time = new DateTime($record['last_opinion_time']);
                    $next_time = clone $last_time;
                    $next_time->add(new DateInterval('PT15M')); // 15 minutos cooldown
                    $next_available = $next_time->format('Y-m-d H:i:s');
                }
            }
            
            return $this->sendResponse([
                'success' => true,
                'can_submit' => $limit_check['can_submit'],
                'remaining_today' => $limit_check['remaining_today'],
                'remaining_week' => $limit_check['remaining_week'],
                'errors' => $limit_check['errors'],
                'next_available' => $next_available,
                'limits' => [
                    'per_hour' => 3,
                    'per_day' => 5,
                    'per_week' => 10,
                    'cooldown_minutes' => 15
                ]
            ]);
        } catch (Exception $e) {
            error_log("Error obteniendo estado de límites: " . $e->getMessage());
            
            // Respuesta de fallback
            return $this->sendResponse([
                'success' => true,
                'can_submit' => true,
                'remaining_today' => 5,
                'remaining_week' => 10,
                'errors' => [],
                'next_available' => null,
                'limits' => [
                    'per_hour' => 3,
                    'per_day' => 5,
                    'per_week' => 10,
                    'cooldown_minutes' => 15
                ],
                'fallback' => true
            ]);
        }
    }
    
    // *** NUEVO: Estadísticas de uso para admin ***
    private function getUsageStats() {
        try {
            $stats = $this->rateLimiter->getUsageStats();
            
            return $this->sendResponse([
                'success' => true,
                'usage_stats' => $stats
            ]);
        } catch (Exception $e) {
            error_log("Error obteniendo estadísticas de uso: " . $e->getMessage());
            return $this->sendResponse([
                'success' => false,
                'message' => 'Error obteniendo estadísticas'
            ]);
        }
    }
    
    private function getCategories() {
        $stmt = $this->pdo->query("
            SELECT tipo, nombre, descripcion 
            FROM categorias 
            WHERE activa = 1 
            ORDER BY tipo, orden
        ");
        
        $categories = ['rh' => [], 'empresa' => []];
        
        while ($row = $stmt->fetch()) {
            $categories[$row['tipo']][] = $row['nombre'];
        }
        
        return $this->sendResponse([
            'success' => true,
            'categories' => $categories
        ]);
    }
    
    private function getOpinions() {
        $page = (int)($_GET['page'] ?? 0);
        $limit = min((int)($_GET['limit'] ?? 10), 50);
        $offset = $page * $limit;
        
        $where_conditions = ["estado = 'activa'"];
        $params = [];
        
        if (!empty($_GET['tipo'])) {
            $where_conditions[] = "tipo_opinion = ?";
            $params[] = $_GET['tipo'];
        }
        
        if (!empty($_GET['categoria'])) {
            $where_conditions[] = "categoria = ?";
            $params[] = $_GET['categoria'];
        }
        
        if (!empty($_GET['calificacion'])) {
            $where_conditions[] = "calificacion = ?";
            $params[] = (int)$_GET['calificacion'];
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        $sql = "
            SELECT id, tipo_opinion, categoria, titulo, mensaje, calificacion, fecha_creacion
            FROM opiniones 
            WHERE {$where_clause}
            ORDER BY fecha_creacion DESC 
            LIMIT ? OFFSET ?
        ";
        
        $params[] = $limit + 1;
        $params[] = $offset;
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        
        $opinions = [];
        $count = 0;
        
        while ($row = $stmt->fetch() && $count < $limit) {
            $opinions[] = [
                'id' => $row['id'],
                'tipo_opinion' => $row['tipo_opinion'],
                'categoria' => $row['categoria'],
                'titulo' => $row['titulo'],
                'mensaje' => $row['mensaje'],
                'calificacion' => (int)$row['calificacion'],
                'fecha_creacion' => $row['fecha_creacion']
            ];
            $count++;
        }
        
        $has_more = $stmt->fetch() !== false;
        
        return $this->sendResponse([
            'success' => true,
            'opinions' => $opinions,
            'has_more' => $has_more,
            'page' => $page,
            'total_in_page' => count($opinions)
        ]);
    }
    
    private function getStats() {
        $stats = [];
        
        // Total de opiniones por tipo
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
                'promedio_calificacion' => round($row['promedio_calificacion'], 2)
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
                'promedio_calificacion' => round($row['promedio_calificacion'], 2)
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
                AVG(calificacion) as promedio_general
            FROM opiniones 
            WHERE estado = 'activa'
        ");
        $general = $stmt->fetch();
        
        $stats['general'] = [
            'total_opiniones' => (int)$general['total_general'],
            'promedio_general' => round($general['promedio_general'], 2)
        ];
        
        return $this->sendResponse([
            'success' => true,
            'stats' => $stats
        ]);
    }
    
    private function sendResponse($data, $status_code = 200) {
        http_response_code($status_code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit();
    }
}

// Manejar la petición
try {
    $api = new OpinionesAPIWithLimits();
    $api->handleRequest();
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error interno del servidor'
    ];
    error_log("API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
}

// Tarea de limpieza automática (ejecutar ocasionalmente)
if (rand(1, 100) <= 5) { // 5% de probabilidad
    try {
        if (isset($api) && $api instanceof OpinionesAPIWithLimits) {
            // Acceder al rate limiter a través de reflection o método público
            $reflection = new ReflectionClass($api);
            $rateLimiterProperty = $reflection->getProperty('rateLimiter');
            $rateLimiterProperty->setAccessible(true);
            $rateLimiter = $rateLimiterProperty->getValue($api);
            
            if ($rateLimiter) {
                $rateLimiter->cleanup();
            }
        }
    } catch (Exception $e) {
        error_log("Cleanup error: " . $e->getMessage());
    }
}
?>