<?php
/**
 * Clase para manejo de límites de velocidad anónimos
 * Archivo: rate_limiter.php
 */

class AnonymousRateLimiter {
    private $pdo;
    private $config;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->config = [
            // Límites por IP
            'max_per_hour' => 3,
            'max_per_day' => 5,
            'max_per_week' => 10,
            
            // Límites por fingerprint del navegador
            'max_per_fingerprint_day' => 3,
            
            // Tiempo mínimo entre opiniones (minutos)
            'cooldown_minutes' => 15,
            
            // Límites globales del sistema
            'max_global_per_hour' => 50,
            
            // Configuración de tokens
            'token_duration_hours' => 24,
            'max_tokens_per_ip' => 5
        ];
        
        $this->initializeTables();
    }
    
    private function initializeTables() {
        try {
            // Tabla para tracking de límites
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS rate_limits (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    ip_hash VARCHAR(64) NOT NULL,
                    browser_fingerprint VARCHAR(128),
                    last_opinion_time DATETIME,
                    opinions_today INTEGER DEFAULT 0,
                    opinions_this_week INTEGER DEFAULT 0,
                    last_reset_day DATE,
                    last_reset_week DATE,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )
            ");
            
            // Tabla para tokens temporales (opcional)
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS opinion_tokens (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    token_hash VARCHAR(128) NOT NULL UNIQUE,
                    ip_hash VARCHAR(64) NOT NULL,
                    browser_fingerprint VARCHAR(128),
                    expires_at DATETIME NOT NULL,
                    used BOOLEAN DEFAULT 0,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )
            ");
            
            // Índices para optimización
            $this->pdo->exec("CREATE INDEX IF NOT EXISTS idx_rate_limits_ip ON rate_limits(ip_hash)");
            $this->pdo->exec("CREATE INDEX IF NOT EXISTS idx_rate_limits_fingerprint ON rate_limits(browser_fingerprint)");
            $this->pdo->exec("CREATE INDEX IF NOT EXISTS idx_tokens_hash ON opinion_tokens(token_hash)");
            $this->pdo->exec("CREATE INDEX IF NOT EXISTS idx_tokens_expires ON opinion_tokens(expires_at)");
            
        } catch (PDOException $e) {
            error_log("Error inicializando tablas de rate limiting: " . $e->getMessage());
        }
    }
    
    /**
     * Genera un fingerprint del navegador basado en headers y características
     */
    private function generateBrowserFingerprint() {
        $components = [
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '',
            $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '',
            $_SERVER['HTTP_ACCEPT'] ?? '',
        ];
        
        return hash('sha256', implode('|', $components));
    }
    
    /**
     * Obtiene o crea un registro de límites para un usuario
     */
    private function getRateLimitRecord($ip_hash, $fingerprint) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM rate_limits 
            WHERE ip_hash = ? OR browser_fingerprint = ?
            ORDER BY last_opinion_time DESC 
            LIMIT 1
        ");
        $stmt->execute([$ip_hash, $fingerprint]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$record) {
            // Crear nuevo registro
            $stmt = $this->pdo->prepare("
                INSERT INTO rate_limits (ip_hash, browser_fingerprint, last_reset_day, last_reset_week)
                VALUES (?, ?, DATE('now'), DATE('now'))
            ");
            $stmt->execute([$ip_hash, $fingerprint]);
            
            $stmt = $this->pdo->prepare("
                SELECT * FROM rate_limits WHERE id = ?
            ");
            $stmt->execute([$this->pdo->lastInsertId()]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        return $record;
    }
    
    /**
     * Resetea contadores si ha pasado el tiempo necesario
     */
    private function resetCountersIfNeeded($record) {
        $today = date('Y-m-d');
        $current_week = date('Y-W');
        $record_week = date('Y-W', strtotime($record['last_reset_week']));
        
        $updates = [];
        $params = [];
        
        // Reset diario
        if ($record['last_reset_day'] !== $today) {
            $updates[] = "opinions_today = 0, last_reset_day = ?";
            $params[] = $today;
        }
        
        // Reset semanal
        if ($record_week !== $current_week) {
            $updates[] = "opinions_this_week = 0, last_reset_week = ?";
            $params[] = date('Y-m-d');
        }
        
        if (!empty($updates)) {
            $params[] = $record['id'];
            $sql = "UPDATE rate_limits SET " . implode(', ', $updates) . " WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            // Recargar record actualizado
            $stmt = $this->pdo->prepare("SELECT * FROM rate_limits WHERE id = ?");
            $stmt->execute([$record['id']]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        return $record;
    }
    
    /**
     * Verifica si el usuario puede enviar una nueva opinión
     */
    public function canSubmitOpinion($additional_data = []) {
        $ip_hash = $_SERVER['REMOTE_ADDR'];
        $fingerprint = $this->generateBrowserFingerprint();
        
        // Si se proporciona fingerprint adicional del cliente, usarlo
        if (!empty($additional_data['client_fingerprint'])) {
            $fingerprint = hash('sha256', $fingerprint . $additional_data['client_fingerprint']);
        }
        
        $record = $this->getRateLimitRecord($ip_hash, $fingerprint);
        $record = $this->resetCountersIfNeeded($record);
        
        $now = new DateTime();
        $errors = [];
        
        // Verificar cooldown
        if ($record['last_opinion_time']) {
            $last_time = new DateTime($record['last_opinion_time']);
            $diff_minutes = ($now->getTimestamp() - $last_time->getTimestamp()) / 60;
            
            if ($diff_minutes < $this->config['cooldown_minutes']) {
                $remaining = $this->config['cooldown_minutes'] - floor($diff_minutes);
                $errors[] = "Debes esperar {$remaining} minutos antes de enviar otra opinión.";
            }
        }
        
        // Verificar límites diarios
        if ($record['opinions_today'] >= $this->config['max_per_day']) {
            $errors[] = "Has alcanzado el límite de {$this->config['max_per_day']} opiniones por día.";
        }
        
        // Verificar límites semanales
        if ($record['opinions_this_week'] >= $this->config['max_per_week']) {
            $errors[] = "Has alcanzado el límite de {$this->config['max_per_week']} opiniones por semana.";
        }
        
        // Verificar límites por hora (últimos 60 minutos)
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as count FROM opiniones 
            WHERE ip_hash = ? 
            AND fecha_creacion > datetime('now', '-1 hour')
        ");
        $stmt->execute([$ip_hash]);
        $hourly_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        if ($hourly_count >= $this->config['max_per_hour']) {
            $errors[] = "Has alcanzado el límite de {$this->config['max_per_hour']} opiniones por hora.";
        }
        
        // Verificar límites globales del sistema
        $stmt = $this->pdo->query("
            SELECT COUNT(*) as count FROM opiniones 
            WHERE fecha_creacion > datetime('now', '-1 hour')
        ");
        $global_hourly = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        if ($global_hourly >= $this->config['max_global_per_hour']) {
            $errors[] = "El sistema está experimentando mucha actividad. Intenta más tarde.";
        }
        
        return [
            'can_submit' => empty($errors),
            'errors' => $errors,
            'record_id' => $record['id'],
            'remaining_today' => max(0, $this->config['max_per_day'] - $record['opinions_today']),
            'remaining_week' => max(0, $this->config['max_per_week'] - $record['opinions_this_week'])
        ];
    }
    
    /**
     * Registra que se ha enviado una opinión
     */
    public function recordOpinionSubmission($record_id) {
        $stmt = $this->pdo->prepare("
            UPDATE rate_limits 
            SET 
                last_opinion_time = datetime('now'),
                opinions_today = opinions_today + 1,
                opinions_this_week = opinions_this_week + 1
            WHERE id = ?
        ");
        return $stmt->execute([$record_id]);
    }
    
    /**
     * Obtiene estadísticas de uso para el administrador
     */
    public function getUsageStats() {
        $stats = [];
        
        try {
            // Usuarios únicos hoy
            $stmt = $this->pdo->query("
                SELECT COUNT(DISTINCT ip_hash) as unique_ips_today
                FROM opiniones 
                WHERE DATE(fecha_creacion) = DATE('now')
            ");
            $stats['unique_users_today'] = $stmt->fetch(PDO::FETCH_ASSOC)['unique_ips_today'];
            
            // Opiniones por hora en las últimas 24 horas
            $stmt = $this->pdo->query("
                SELECT 
                    strftime('%H', fecha_creacion) as hour,
                    COUNT(*) as count
                FROM opiniones 
                WHERE fecha_creacion > datetime('now', '-24 hours')
                GROUP BY strftime('%H', fecha_creacion)
                ORDER BY hour
            ");
            $stats['hourly_distribution'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Top IPs (para detectar posible abuso)
            $stmt = $this->pdo->query("
                SELECT 
                    ip_hash,
                    COUNT(*) as opinion_count,
                    MIN(fecha_creacion) as first_opinion,
                    MAX(fecha_creacion) as last_opinion
                FROM opiniones 
                WHERE fecha_creacion > datetime('now', '-7 days')
                GROUP BY ip_hash
                HAVING opinion_count >= 5
                ORDER BY opinion_count DESC
                LIMIT 10
            ");
            $stats['heavy_users'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error obteniendo estadísticas de uso: " . $e->getMessage());
            $stats = [
                'unique_users_today' => 0,
                'hourly_distribution' => [],
                'heavy_users' => []
            ];
        }
        
        return $stats;
    }
    
    /**
     * Limpia registros antiguos para mantener la base de datos optimizada
     */
    public function cleanup() {
        try {
            // Limpiar tokens expirados
            $this->pdo->exec("DELETE FROM opinion_tokens WHERE expires_at < datetime('now', '-7 days')");
            
            // Limpiar registros de rate limiting muy antiguos (más de 3 meses)
            $this->pdo->exec("
                DELETE FROM rate_limits 
                WHERE last_opinion_time < datetime('now', '-3 months')
                OR (last_opinion_time IS NULL AND created_at < datetime('now', '-1 month'))
            ");
            
            return true;
        } catch (PDOException $e) {
            error_log("Error en cleanup de rate limiting: " . $e->getMessage());
            return false;
        }
    }
}
?>