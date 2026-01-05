<?php
/**
 * Database Configuration
 * Daybook Application
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'daybook');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Get PDO Database Connection
 * @return PDO
 */
function getDB(): PDO {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            throw new Exception("Database connection failed. Please check your configuration.");
        }
    }
    
    return $pdo;
}

/**
 * Execute a query with parameters
 * @param string $sql
 * @param array $params
 * @return PDOStatement
 */
function dbQuery(string $sql, array $params = []): PDOStatement {
    $stmt = getDB()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/**
 * Get single row
 * @param string $sql
 * @param array $params
 * @return array|null
 */
function dbFetchOne(string $sql, array $params = []): ?array {
    $result = dbQuery($sql, $params)->fetch();
    return $result ?: null;
}

/**
 * Get all rows
 * @param string $sql
 * @param array $params
 * @return array
 */
function dbFetchAll(string $sql, array $params = []): array {
    return dbQuery($sql, $params)->fetchAll();
}

/**
 * Insert and return last insert ID
 * @param string $sql
 * @param array $params
 * @return int
 */
function dbInsert(string $sql, array $params = []): int {
    dbQuery($sql, $params);
    return (int) getDB()->lastInsertId();
}

/**
 * Update and return affected rows
 * @param string $sql
 * @param array $params
 * @return int
 */
function dbUpdate(string $sql, array $params = []): int {
    return dbQuery($sql, $params)->rowCount();
}
