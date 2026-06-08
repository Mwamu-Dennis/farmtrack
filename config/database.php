<?php
/**
 * Database Configuration File
 * FarmTrack - Database Connection Class
 */

class Database {
    private $host = 'localhost';
    private $db_name = 'farmtrack_db';
    private $username = 'root';
    private $password = '';
    private $conn;

    /**
     * Get database connection
     * @return PDO|null
     */
    public function connect() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );
            
            // Set PDO attributes for better error handling and performance
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            
            // Set charset to UTF-8
            $this->conn->exec("SET NAMES utf8mb4");
            $this->conn->exec("SET CHARACTER SET utf8mb4");
            
        } catch(PDOException $e) {
            // Log the error for debugging
            error_log("Database Connection Error: " . $e->getMessage());
            
            // Show a user-friendly message
            die("Connection failed. Please check your database settings.");
        }

        return $this->conn;
    }

    /**
     * Test database connection
     * @return bool|string Returns true if successful, error message if failed
     */
    public function testConnection() {
        try {
            $conn = $this->connect();
            if ($conn) {
                return true;
            }
            return "Connection failed";
        } catch(Exception $e) {
            return $e->getMessage();
        }
    }

    /**
     * Get the current connection (if exists)
     * @return PDO|null
     */
    public function getConnection() {
        return $this->conn;
    }

    /**
     * Close the database connection
     */
    public function closeConnection() {
        $this->conn = null;
    }
}
?>