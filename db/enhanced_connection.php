<?php
/**
 * Enhanced Database Connection
 *
 * This file provides an improved database connection with better error handling,
 * automatic table creation, and connection pooling capabilities.
 */

// Include configuration file
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/utilities.php';

// Set error reporting based on config settings
error_reporting(E_ALL);
ini_set('display_errors', DISPLAY_ERRORS ? 1 : 0);
ini_set('log_errors', 1);
ini_set('error_log', PATH_LOGS . '/error.log');

// Create logs directory if it doesn't exist
if (!file_exists(PATH_LOGS)) {
    mkdir(PATH_LOGS, 0755, true);
}

// Initialize connection variable
$conn = null;
$db_error = null;

// Database connection class
class Database {
    private static $instance = null;
    private $connection = null;
    private $error = null;
    private $transaction_active = false;

    // Private constructor to prevent direct instantiation
    private function __construct() {
        $this->connect();
    }

    // Get singleton instance
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    // Connect to database
    private function connect() {
        try {
            $options = array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
                PDO::ATTR_PERSISTENT => true // Use persistent connections
            );

            // First check if MySQL server is running
            try {
                $test_conn = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS, $options);

                // Check if database exists, create if not
                $sql = "SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '" . DB_NAME . "'";
                $result = $test_conn->query($sql);

                if ($result->rowCount() == 0) {
                    // Database doesn't exist, create it
                    $sql = "CREATE DATABASE " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
                    $test_conn->exec($sql);
                    $this->logMessage("Created database " . DB_NAME, 'info');
                }

                // Close test connection
                $test_conn = null;
            } catch (PDOException $e) {
                $this->logMessage("Error checking database: " . $e->getMessage(), 'error');
                throw $e; // Re-throw to be caught by the outer try-catch
            }

            // Connect to the database
            $this->connection = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                $options
            );

            // Check if required tables exist
            $this->checkRequiredTables();

        } catch(PDOException $e) {
            $this->error = $e->getMessage();
            $this->logMessage("Database Connection Error: " . $e->getMessage(), 'error');

            // Log more detailed connection information for troubleshooting
            $connection_info = [
                'host' => DB_HOST,
                'database' => DB_NAME,
                'user' => DB_USER,
                'error_code' => $e->getCode(),
                'error_message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ];
            $this->logMessage("Connection details: " . json_encode($connection_info, JSON_PRETTY_PRINT), 'error');

            $this->connection = null;
        }
    }

    // Check if required tables exist
    private function checkRequiredTables() {
        if ($this->connection === null) {
            return;
        }

        $required_tables = [
            'account',
            'login_attempts',
            'user_activity_log',
            'audit_log',
            'password_reset_tokens',
            'contact_messages',
            'persons',
            'towns',
            'kebeles',
            'birth_records',
            'death_records',
            'marriage_records',
            'divorce_records',
            'certificates',
            'system_images'
        ];

        $missing_tables = [];

        foreach ($required_tables as $table) {
            $sql = "SHOW TABLES LIKE '$table'";
            $result = $this->connection->query($sql);

            if ($result->rowCount() == 0) {
                $missing_tables[] = $table;
            }
        }

        if (!empty($missing_tables)) {
            $this->logMessage("Missing tables: " . implode(', ', $missing_tables), 'warning');

            // Suggest running the database rebuild script
            if (count($missing_tables) > 3) {
                $this->logMessage("Multiple tables missing. Consider running the database rebuild script.", 'warning');
            }
        }
    }

    // Log a message
    private function logMessage($message, $level = 'info') {
        error_log("[$level] $message");
    }

    // Get connection
    public function getConnection() {
        return $this->connection;
    }

    // Get error
    public function getError() {
        return $this->error;
    }

    // Check if connected
    public function isConnected() {
        return $this->connection !== null;
    }

    // Begin transaction
    public function beginTransaction() {
        if (!$this->isConnected()) {
            $this->logMessage("Cannot begin transaction: Database connection not available", 'error');
            return false;
        }

        if ($this->transaction_active) {
            $this->logMessage("Transaction already active", 'warning');
            return true;
        }

        $result = $this->connection->beginTransaction();
        if ($result) {
            $this->transaction_active = true;
        }
        return $result;
    }

    // Commit transaction
    public function commit() {
        if (!$this->isConnected()) {
            $this->logMessage("Cannot commit transaction: Database connection not available", 'error');
            return false;
        }

        if (!$this->transaction_active) {
            $this->logMessage("No active transaction to commit", 'warning');
            return false;
        }

        $result = $this->connection->commit();
        if ($result) {
            $this->transaction_active = false;
        }
        return $result;
    }

    // Rollback transaction
    public function rollback() {
        if (!$this->isConnected()) {
            $this->logMessage("Cannot rollback transaction: Database connection not available", 'error');
            return false;
        }

        if (!$this->transaction_active) {
            $this->logMessage("No active transaction to rollback", 'warning');
            return true; // Return true instead of false to avoid exceptions
        }

        try {
            $result = $this->connection->rollBack();
            if ($result) {
                $this->transaction_active = false;
            }
            return $result;
        } catch (PDOException $e) {
            $this->logMessage("Rollback Error: " . $e->getMessage(), 'error');
            $this->transaction_active = false; // Reset transaction state
            return false;
        }
    }

    // Execute a query
    public function query($sql, $params = []) {
        if (!$this->isConnected()) {
            $this->logMessage("Cannot execute query: Database connection not available", 'error');
            return false;
        }

        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch(PDOException $e) {
            $this->logMessage("Query Error: " . $e->getMessage(), 'error');
            return false;
        }
    }

    // Execute a statement and return the affected row count (int), or false on error.
    // Used by verify/approve/reject handlers so a 0-row update is never
    // reported as a success. (Added 2026-12-07 fix.)
    public function execute($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        if ($stmt === false) {
            return false;
        }
        return $stmt->rowCount();
    }

    // Last insert id of the current connection (used by certificate pages)
    public function lastInsertId() {
        return $this->isConnected() ? $this->connection->lastInsertId() : false;
    }

    // Get a single record
    public function getRecord($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt ? $stmt->fetch() : false;
    }

    // Get multiple records
    public function getRecords($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt ? $stmt->fetchAll() : [];
    }

    // Insert a record
    public function insert($table, $data) {
        if (!$this->isConnected()) {
            $this->logMessage("Cannot insert record: Database connection not available", 'error');
            return false;
        }

        try {
            $columns = implode(', ', array_keys($data));
            $placeholders = implode(', ', array_fill(0, count($data), '?'));
            $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";

            $stmt = $this->connection->prepare($sql);
            $stmt->execute(array_values($data));

            return $this->connection->lastInsertId();
        } catch(PDOException $e) {
            $this->logMessage("Insert Error: " . $e->getMessage(), 'error');
            return false;
        }
    }

    // Update a record
    public function update($table, $data, $where, $where_params = []) {
        if (!$this->isConnected()) {
            $this->logMessage("Cannot update record: Database connection not available", 'error');
            return false;
        }

        try {
            $set_clause = implode('=?, ', array_keys($data)) . '=?';
            $sql = "UPDATE $table SET $set_clause WHERE $where";

            $params = array_merge(array_values($data), $where_params);

            $stmt = $this->connection->prepare($sql);
            return $stmt->execute($params);
        } catch(PDOException $e) {
            $this->logMessage("Update Error: " . $e->getMessage(), 'error');
            return false;
        }
    }

    // Delete a record
    public function delete($table, $where, $params = []) {
        if (!$this->isConnected()) {
            $this->logMessage("Cannot delete record: Database connection not available", 'error');
            return false;
        }

        try {
            $sql = "DELETE FROM $table WHERE $where";
            $stmt = $this->connection->prepare($sql);
            return $stmt->execute($params);
        } catch(PDOException $e) {
            $this->logMessage("Delete Error: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Execute a callback function within a transaction
     *
     * @param callable $callback Function to execute within transaction
     * @param int $max_retries Number of times to retry on deadlock
     * @return mixed Result of the callback or false on failure
     */
    public function executeTransaction($callback, $max_retries = 3) {
        if (!$this->isConnected()) {
            $this->logMessage("Cannot execute transaction: Database connection not available", 'error');
            return false;
        }

        $retry_count = 0;

        while ($retry_count <= $max_retries) {
            try {
                $this->beginTransaction();
                $result = $callback($this);
                $this->commit();
                return $result;
            } catch (PDOException $e) {
                $this->rollback();

                // Check if it's a deadlock error (MySQL error 1213)
                if ($e->getCode() == 1213 && $retry_count < $max_retries) {
                    $retry_count++;
                    $this->logMessage("Deadlock detected, retrying transaction (attempt $retry_count of $max_retries)", 'warning');
                    // Wait a bit before retrying (exponential backoff)
                    usleep(rand(100000, 500000) * $retry_count);
                    continue;
                }

                $this->logMessage("Transaction Error: " . $e->getMessage(), 'error');
                return false;
            } catch (Exception $e) {
                $this->rollback();
                $this->logMessage("Transaction Error: " . $e->getMessage(), 'error');
                return false;
            }
        }

        return false;
    }
}

// Initialize database connection
$db = Database::getInstance();
$conn = $db->getConnection();
$db_error = $db->getError();

// Function to check if database connection is available
function is_db_connected() {
    global $db;
    return $db->isConnected();
}

// Backward compatibility functions
function safe_query($sql, $params = []) {
    global $db;
    return $db->query($sql, $params);
}

function get_record($sql, $params = []) {
    global $db;
    return $db->getRecord($sql, $params);
}

function get_records($sql, $params = []) {
    global $db;
    return $db->getRecords($sql, $params);
}

function insert_record($table, $data) {
    global $db;
    return $db->insert($table, $data);
}

function update_record($table, $data, $where, $where_params = []) {
    global $db;
    return $db->update($table, $data, $where, $where_params);
}

function delete_record($table, $where, $params = []) {
    global $db;
    return $db->delete($table, $where, $params);
}

function begin_transaction() {
    global $db;
    return $db->beginTransaction();
}

function commit_transaction() {
    global $db;
    return $db->commit();
}

function rollback_transaction() {
    global $db;
    return $db->rollback();
}

/**
 * Execute a callback function within a transaction
 *
 * @param callable $callback Function to execute within transaction
 * @param int $max_retries Number of times to retry on deadlock
 * @return mixed Result of the callback or false on failure
 */
function execute_transaction($callback, $max_retries = 3) {
    global $db;
    return $db->executeTransaction($callback, $max_retries);
}
?>
