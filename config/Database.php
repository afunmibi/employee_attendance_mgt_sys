<?php
/**
 * Database Configuration
 * Secure database connection using MySQLi with singleton pattern
 */

require_once __DIR__ . '/environment.php';

class Database {
    private static ?Database $instance = null;
    private ?mysqli $connection = null;
    private string $host;
    private string $username;
    private string $password;
    private string $database;
    private int $port;
    private string $charset;
    
    /**
     * Private constructor to prevent direct instantiation
     */
    private function __construct() {
        $this->host = DB_HOST;
        $this->username = DB_USERNAME;
        $this->password = DB_PASSWORD;
        $this->database = DB_NAME;
        $this->port = DB_PORT;
        $this->charset = DB_CHARSET;
        
        $this->connect();
    }
    
    /**
     * Prevent cloning
     */
    private function __clone() {}
    
    /**
     * Get singleton instance
     */
    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Establish database connection
     */
    private function connect(): void {
        try {
            $this->connection = new mysqli(
                $this->host,
                $this->username,
                $this->password,
                $this->database,
                $this->port
            );
            
            if ($this->connection->connect_error) {
                throw new Exception('Connection failed: ' . $this->connection->connect_error);
            }
            
            // Set charset
            if (!$this->connection->set_charset($this->charset)) {
                throw new Exception('Error loading character set ' . $this->charset . ': ' . $this->connection->error);
            }
            
            // Set sql_mode for strict consistency
            $this->connection->query("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
            
        } catch (Exception $e) {
            $this->logError($e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Get database connection
     */
    public function getConnection(): mysqli {
        if ($this->connection === null || !$this->isConnected()) {
            $this->connect();
        }
        return $this->connection;
    }
    
    /**
     * Check if connection is active
     */
    public function isConnected(): bool {
        return $this->connection !== null && $this->connection->ping();
    }
    
    /**
     * Close database connection
     */
    public function close(): void {
        if ($this->connection !== null) {
            $this->connection->close();
            $this->connection = null;
        }
    }
    
    /**
     * Begin transaction
     */
    public function beginTransaction(): bool {
        return $this->getConnection()->begin_transaction();
    }
    
    /**
     * Commit transaction
     */
    public function commit(): bool {
        return $this->getConnection()->commit();
    }
    
    /**
     * Rollback transaction
     */
    public function rollback(): bool {
        return $this->getConnection()->rollback();
    }
    
    /**
     * Execute SELECT query with prepared statement
     * 
     * @param string $sql SQL query with placeholders
     * @param array $params Parameters to bind
     * @param string $types Types of parameters (i=integer, d=double, s=string, b=blob)
     * @return array|false Array of results or false on failure
     */
    public function select(string $sql, array $params = [], string $types = '') {
        $conn = $this->getConnection();
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            $this->logError('Prepare failed: ' . $conn->error);
            return false;
        }
        
        if (!empty($params)) {
            if (empty($types)) {
                $types = $this->getParamTypes($params);
            }
            $stmt->bind_param($types, ...$params);
        }
        
        if (!$stmt->execute()) {
            $this->logError('Execute failed: ' . $stmt->error);
            $stmt->close();
            return false;
        }
        
        $result = $stmt->get_result();
        $data = [];
        
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        
        $stmt->close();
        return $data;
    }
    
    /**
     * Execute INSERT query with prepared statement
     * 
     * @param string $sql SQL query with placeholders
     * @param array $params Parameters to bind
     * @param string $types Types of parameters
     * @return int|false Last insert ID or false on failure
     */
    public function insert(string $sql, array $params = [], string $types = '') {
        $conn = $this->getConnection();
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            $this->logError('Prepare failed: ' . $conn->error);
            return false;
        }
        
        if (!empty($params)) {
            if (empty($types)) {
                $types = $this->getParamTypes($params);
            }
            $stmt->bind_param($types, ...$params);
        }
        
        if (!$stmt->execute()) {
            $this->logError('Execute failed: ' . $stmt->error);
            $stmt->close();
            return false;
        }
        
        $insertId = $stmt->insert_id;
        $stmt->close();
        
        return $insertId ?: true;
    }
    
    /**
     * Execute UPDATE query with prepared statement
     * 
     * @param string $sql SQL query with placeholders
     * @param array $params Parameters to bind
     * @param string $types Types of parameters
     * @return int|false Number of affected rows or false on failure
     */
    public function update(string $sql, array $params = [], string $types = '') {
        return $this->execute($sql, $params, $types);
    }
    
    /**
     * Execute DELETE query with prepared statement
     * 
     * @param string $sql SQL query with placeholders
     * @param array $params Parameters to bind
     * @param string $types Types of parameters
     * @return int|false Number of affected rows or false on failure
     */
    public function delete(string $sql, array $params = [], string $types = '') {
        return $this->execute($sql, $params, $types);
    }
    
    /**
     * Execute query (UPDATE/DELETE)
     * 
     * @param string $sql SQL query with placeholders
     * @param array $params Parameters to bind
     * @param string $types Types of parameters
     * @return int|false Number of affected rows or false on failure
     */
    private function execute(string $sql, array $params = [], string $types = '') {
        $conn = $this->getConnection();
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            $this->logError('Prepare failed: ' . $conn->error);
            return false;
        }
        
        if (!empty($params)) {
            if (empty($types)) {
                $types = $this->getParamTypes($params);
            }
            $stmt->bind_param($types, ...$params);
        }
        
        if (!$stmt->execute()) {
            $this->logError('Execute failed: ' . $stmt->error);
            $stmt->close();
            return false;
        }
        
        $affectedRows = $stmt->affected_rows;
        $stmt->close();
        
        return $affectedRows;
    }
    
    /**
     * Get single row
     */
    public function fetchOne(string $sql, array $params = [], string $types = '') {
        $results = $this->select($sql, $params, $types);
        return $results ? $results[0] : null;
    }
    
    /**
     * Get single value
     */
    public function fetchValue(string $sql, array $params = [], string $types = '') {
        $result = $this->fetchOne($sql, $params, $types);
        return $result ? array_values($result)[0] : null;
    }
    
    /**
     * Escape string
     */
    public function escape(string $string): string {
        return $this->getConnection()->real_escape_string($string);
    }
    
    /**
     * Get last error
     */
    public function getLastError(): string {
        return $this->getConnection()->error;
    }
    
    /**
     * Get last insert ID
     */
    public function getLastInsertId(): int {
        return $this->getConnection()->insert_id;
    }
    
    /**
     * Get affected rows
     */
    public function getAffectedRows(): int {
        return $this->getConnection()->affected_rows;
    }
    
    /**
     * Determine parameter types automatically
     */
    private function getParamTypes(array $params): string {
        $types = '';
        foreach ($params as $param) {
            if (is_int($param)) {
                $types .= 'i';
            } elseif (is_float($param)) {
                $types .= 'd';
            } elseif (is_string($param)) {
                $types .= 's';
            } else {
                $types .= 'b';
            }
        }
        return $types;
    }
    
    /**
     * Log errors to file
     */
    private function logError(string $message): void {
        $logFile = __DIR__ . '/../logs/database_errors.log';
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[$timestamp] $message\n";
        
        // Create logs directory if it doesn't exist
        $logDir = dirname($logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        error_log($logMessage, 3, $logFile);
    }
    
    /**
     * Destructor - close connection
     */
    public function __destruct() {
        $this->close();
    }
}

// Usage Examples:

/*
// Get instance
$db = Database::getInstance();

// SELECT example
$users = $db->select("SELECT * FROM users WHERE role = ? AND is_active = ?", ['admin', 1], 'si');

// INSERT example
$userId = $db->insert(
    "INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)",
    ['john_doe', 'hashed_password', 'employee'],
    'sss'
);

// UPDATE example
$affected = $db->update(
    "UPDATE users SET last_login = NOW() WHERE id = ?",
    [$userId],
    'i'
);

// DELETE example
$deleted = $db->delete("DELETE FROM users WHERE id = ?", [$userId], 'i');

// Transaction example
$db->beginTransaction();
try {
    $db->insert("INSERT INTO employees ...", [...]);
    $db->insert("INSERT INTO users ...", [...]);
    $db->commit();
} catch (Exception $e) {
    $db->rollback();
    throw $e;
}

// Fetch single row
$user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [1], 'i');

// Fetch single value
$count = $db->fetchValue("SELECT COUNT(*) FROM users WHERE role = ?", ['admin'], 's');
*/
