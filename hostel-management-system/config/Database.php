<?php
/**
 * Database Configuration Class
 * 
 * Handles all database connections using MySQLi prepared statements
 * Prevents SQL injection through parametrized queries
 * 
 * @version 1.0.0
 * @author Senior Developer
 */

class Database {
    // Database credentials - loaded from config
    private $host;
    private $db_name;
    private $username;
    private $password;
    private $port;
    
    // Connection properties
    private $connection;
    private $error;

    /**
     * Ensure there is an active database connection before querying.
     *
     * @throws Exception
     */
    private function ensureConnection() {
        if (!$this->connection instanceof mysqli) {
            $message = $this->error ?: 'Database connection is not available';
            throw new Exception($message);
        }
    }
    
    /**
     * Constructor - Establish database connection
     */
    public function __construct() {
        $this->host = DB_HOST;
        $this->db_name = DB_NAME;
        $this->username = DB_USER;
        $this->password = DB_PASS;
        $this->port = DB_PORT;
        
        $this->connect();
    }
    
    /**
     * Establish MySQLi connection
     * 
     * @return void
     */
    private function connect() {
        try {
            $this->connection = new mysqli(
                $this->host,
                $this->username,
                $this->password,
                $this->db_name,
                $this->port
            );
            
            // Check connection
            if ($this->connection->connect_error) {
                throw new Exception('Database Connection Error: ' . $this->connection->connect_error);
            }
            
            // Set charset to utf8mb4
            $this->connection->set_charset("utf8mb4");
            
        } catch (Exception $e) {
            $this->error = $e->getMessage();
            $this->handleError($this->error);
        }
    }
    
    /**
     * Get database connection object
     * 
     * @return mysqli
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Execute prepared statement for INSERT/UPDATE/DELETE
     * 
     * @param string $query SQL query with placeholders (?)
     * @param array $params Parameters to bind
     * @param string $types Data types (s=string, i=integer, d=double, b=blob)
     * @return bool|int Returns affected rows or false on failure
     */
    public function execute($query, $params = [], $types = '') {
        try {
            $this->ensureConnection();
            $stmt = $this->connection->prepare($query);
            
            if (!$stmt) {
                throw new Exception('Prepare failed: ' . $this->connection->error);
            }
            
            // Bind parameters if provided
            if (!empty($params)) {
                // Auto-detect types if not provided
                if (empty($types)) {
                    $types = '';
                    foreach ($params as $param) {
                        if (is_int($param)) {
                            $types .= 'i';
                        } elseif (is_float($param)) {
                            $types .= 'd';
                        } else {
                            $types .= 's';
                        }
                    }
                }
                
                // Create references for bind_param (required for proper binding)
                $refs = array($types);
                foreach ($params as &$param) {
                    $refs[] = &$param;
                }
                
                // Bind parameters using call_user_func_array
                call_user_func_array(array($stmt, 'bind_param'), $refs);
            }
            
            // Execute statement
            if (!$stmt->execute()) {
                throw new Exception('Execute failed: ' . $stmt->error);
            }
            
            $affected_rows = $this->connection->affected_rows;
            $stmt->close();
            
            return $affected_rows;
            
        } catch (Exception $e) {
            $this->error = $e->getMessage();
            $this->handleError($this->error);
            return false;
        }
    }
    
    /**
     * Execute prepared statement for SELECT queries
     * 
     * @param string $query SQL query with placeholders (?)
     * @param array $params Parameters to bind
     * @param string $types Data types
     * @return array|false Returns array of results or false on failure
     */
    public function query($query, $params = [], $types = '') {
        try {
            $this->ensureConnection();
            $stmt = $this->connection->prepare($query);
            
            if (!$stmt) {
                throw new Exception('Prepare failed: ' . $this->connection->error);
            }
            
            // Bind parameters if provided
            if (!empty($params)) {
                if (empty($types)) {
                    $types = '';
                    foreach ($params as $param) {
                        if (is_int($param)) {
                            $types .= 'i';
                        } elseif (is_float($param)) {
                            $types .= 'd';
                        } else {
                            $types .= 's';
                        }
                    }
                }
                
                $stmt->bind_param($types, ...$params);
            }
            
            // Execute statement
            if (!$stmt->execute()) {
                throw new Exception('Execute failed: ' . $stmt->error);
            }
            
            // Get result
            $result = $stmt->get_result();
            $data = [];
            
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            
            $stmt->close();
            
            return $data;
            
        } catch (Exception $e) {
            $this->error = $e->getMessage();
            $this->handleError($this->error);
            return false;
        }
    }
    
    /**
     * Execute prepared statement and return single row
     * 
     * @param string $query SQL query
     * @param array $params Parameters to bind
     * @param string $types Data types
     * @return array|false Returns single row as array or false
     */
    public function getRow($query, $params = [], $types = '') {
        $result = $this->query($query, $params, $types);
        
        if ($result && !empty($result)) {
            return $result[0];
        }
        
        return false;
    }
    
    /**
     * Get last inserted ID
     * 
     * @return int Last insert ID
     */
    public function getLastInsertId() {
        if (!$this->connection instanceof mysqli) {
            return 0;
        }

        return $this->connection->insert_id;
    }
    
    /**
     * Start database transaction
     * 
     * @return bool
     */
    public function beginTransaction() {
        if (!$this->connection instanceof mysqli) {
            return false;
        }

        return $this->connection->begin_transaction();
    }
    
    /**
     * Commit transaction
     * 
     * @return bool
     */
    public function commit() {
        if (!$this->connection instanceof mysqli) {
            return false;
        }

        return $this->connection->commit();
    }
    
    /**
     * Rollback transaction
     * 
     * @return bool
     */
    public function rollback() {
        if (!$this->connection instanceof mysqli) {
            return false;
        }

        return $this->connection->rollback();
    }
    
    /**
     * Get last error message
     * 
     * @return string
     */
    public function getError() {
        return $this->error;
    }
    
    /**
     * Handle database errors
     * 
     * @param string $error Error message
     * @return void
     */
    private function handleError($error) {
        // Log error to file for production
        error_log('Database Error: ' . $error, 0);
        
        // Only show detailed error in development mode
        if (defined('APP_ENV') && APP_ENV === 'development') {
            echo '<div class="alert alert-danger">Error: ' . htmlspecialchars($error) . '</div>';
        } else {
            echo '<div class="alert alert-danger">A database error occurred. Please try again later.</div>';
        }
    }
    
    /**
     * Close database connection
     * 
     * @return void
     */
    public function disconnect() {
        if ($this->connection) {
            $this->connection->close();
        }
    }
    
    /**
     * Destructor - Close connection
     */
    public function __destruct() {
        $this->disconnect();
    }
}
?>
