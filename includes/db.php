<?php
/**
 * Rachaita E-Commerce — Database Connection
 *
 * Singleton PDO connection with security-hardened settings.
 * Uses prepared statements exclusively — no string concatenation in SQL.
 */

require_once __DIR__ . '/config.php';

/**
 * Get the PDO database connection (singleton pattern).
 *
 * @return PDO
 * @throws PDOException If connection fails
 */
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST
             . ';dbname=' . DB_NAME
             . ';charset=' . DB_CHARSET;

        $options = [
            // Security: Use real prepared statements, not emulated
            PDO::ATTR_EMULATE_PREPARES   => false,
            // Throw exceptions on errors
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Return associative arrays by default
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Prevent multiple statements in one query (SQL injection defense)
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            if (APP_DEBUG) {
                throw $e;
            }
            // Production: generic error, log the real one
            error_log('Database connection failed: ' . $e->getMessage());
            die('A database error occurred. Please try again later.');
        }
    }

    return $pdo;
}

/**
 * Execute a SELECT query and return all rows.
 *
 * @param string $sql    SQL query with ? or :named placeholders
 * @param array  $params Parameters to bind
 * @return array
 */
function dbFetchAll(string $sql, array $params = []): array
{
    $stmt = getDB()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Execute a SELECT query and return a single row.
 *
 * @param string $sql    SQL query with placeholders
 * @param array  $params Parameters to bind
 * @return array|false
 */
function dbFetchOne(string $sql, array $params = [])
{
    $stmt = getDB()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch();
}

/**
 * Execute an INSERT/UPDATE/DELETE query and return affected row count.
 *
 * @param string $sql    SQL query with placeholders
 * @param array  $params Parameters to bind
 * @return int Affected rows
 */
function dbExecute(string $sql, array $params = []): int
{
    $stmt = getDB()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

/**
 * Execute an INSERT and return the last inserted ID.
 *
 * @param string $sql    INSERT query with placeholders
 * @param array  $params Parameters to bind
 * @return string Last insert ID
 */
function dbInsert(string $sql, array $params = []): string
{
    $stmt = getDB()->prepare($sql);
    $stmt->execute($params);
    return getDB()->lastInsertId();
}

/**
 * In-request settings cache shared by getSetting() and setSetting().
 *
 * @return array Reference to cached settings
 */
function &settingsCache(): array
{
    static $cache = [];
    return $cache;
}

/**
 * Get a single site setting value (cached per request).
 *
 * @param string $key     Setting key
 * @param mixed  $default Default value if not found
 * @return mixed
 */
function getSetting(string $key, $default = null)
{
    static $loaded = false;
    $cache = &settingsCache();

    if (!$loaded) {
        try {
            $rows = dbFetchAll('SELECT setting_key, setting_value FROM site_settings');
            foreach ($rows as $row) {
                $cache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $e) {
            // Settings table unavailable — fall back to defaults
            error_log('Settings load failed: ' . $e->getMessage());
        }
        $loaded = true;
    }

    return array_key_exists($key, $cache) ? $cache[$key] : $default;
}

/**
 * Update a site setting value.
 *
 * @param string $key   Setting key
 * @param string $value New value
 * @return int Affected rows
 */
function setSetting(string $key, string $value): int
{
    $affected = dbExecute(
        'INSERT INTO site_settings (setting_key, setting_value) 
         VALUES (?, ?) 
         ON DUPLICATE KEY UPDATE setting_value = ?',
        [$key, $value, $value]
    );
    $cache = &settingsCache();
    $cache[$key] = $value;
    return $affected;
}
