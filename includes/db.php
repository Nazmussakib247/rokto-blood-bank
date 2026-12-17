<?php
/**
 * Single PDO database layer for the whole application.
 *
 * Exposes one lazily-created PDO singleton plus thin query helpers.
 * Every caller MUST use parameterised queries — never concatenate input.
 *
 * Helpers:
 *   db()                     -> PDO instance
 *   q($sql, $params = [])    -> PDOStatement (executed)
 *   row($sql, $params = [])  -> single row (assoc) or null
 *   all($sql, $params = [])  -> array of rows (assoc)
 *   insert($sql, $params=[]) -> last insert id (string)
 */

require_once __DIR__ . '/../config.php';

/**
 * Return the shared PDO connection, creating it on first use.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false, // real prepared statements
        PDO::ATTR_STRINGIFY_FETCHES  => false,
    ]);

    return $pdo;
}

/**
 * Prepare + execute a statement and return it.
 */
function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/**
 * Fetch a single row or null.
 */
function row(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

/**
 * Fetch all rows.
 */
function all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

/**
 * Execute an INSERT and return the new id.
 */
function insert(string $sql, array $params = []): string
{
    q($sql, $params);
    return db()->lastInsertId();
}

/**
 * Read a settings value (with optional default). Cached per request.
 */
function setting(string $key, ?string $default = null): ?string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (all('SELECT `key`, `value` FROM settings') as $r) {
            $cache[$r['key']] = $r['value'];
        }
    }
    return $cache[$key] ?? $default;
}
