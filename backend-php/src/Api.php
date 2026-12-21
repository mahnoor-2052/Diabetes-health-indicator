<?php
class Api
{
    public function __construct(private PDO $db, private Closure $predictor)
    {
        $db->exec('CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY, email TEXT UNIQUE, password TEXT, token TEXT)');
        $db->exec('CREATE TABLE IF NOT EXISTS records(id INTEGER PRIMARY KEY, user_id INTEGER, input TEXT, label TEXT, probability REAL, created TEXT DEFAULT CURRENT_TIMESTAMP)');
    }

    /**
     * @param array<mixed> $body
     * @return array{int, array<mixed>}
     */
    public function handle(string $method, string $path, array $body, string $token = ''): array
    {
        if ($path === '/api/health') {
            return [200, ['status' => 'ok']];
        }
        if ($method === 'POST' && ($path === '/api/register' || $path === '/api/login')) {
            $email = $body['email'] ?? null;
            $pass = $body['password'] ?? null;
            if (!is_string($email) || !is_string($pass) || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
                return [422, ['error' => 'Valid email and password (8+ characters) required']];
            }
            $user = $this->row('SELECT * FROM users WHERE email = ?', [$email]);
            if ($path === '/api/register') {
                if ($user) {
                    return [409, ['error' => 'Email already registered']];
                }
                $this->run('INSERT INTO users(email, password) VALUES(?, ?)', [$email, password_hash($pass, PASSWORD_DEFAULT)]);
                return [201, ['status' => 'registered']];
            }
            if (!$user || !password_verify($pass, $user['password'])) {
                return [401, ['error' => 'Wrong email or password']];
            }
            $new = bin2hex(random_bytes(32));
            $this->run('UPDATE users SET token = ? WHERE id = ?', [hash('sha256', $new), $user['id']]);
            return [200, ['token' => $new]];
        }
        $user = $token === '' ? null : $this->row('SELECT * FROM users WHERE token = ?', [hash('sha256', $token)]);
        if (!$user) {
            return [401, ['error' => 'Login required']];
        }
        if ($method === 'POST' && $path === '/api/predict') {
            [$code, $result] = ($this->predictor)($body);
            if ($code === 200) {
                $this->run('INSERT INTO records(user_id, input, label, probability) VALUES(?, ?, ?, ?)',
                    [$user['id'], json_encode($body), $result['label'], $result['probability']]);
            }
            return [$code, $result];
        }
        if ($method === 'GET' && $path === '/api/records') {
            return [200, $this->run('SELECT id, label, probability, created FROM records WHERE user_id = ? ORDER BY id DESC', [$user['id']])->fetchAll(PDO::FETCH_ASSOC)];
        }
        if ($method === 'GET' && preg_match('#^/api/records/(\d+)$#', $path, $m)) {
            $record = $this->row('SELECT * FROM records WHERE id = ? AND user_id = ?', [$m[1], $user['id']]);
            return $record ? [200, $record] : [404, ['error' => 'Not found']];
        }
        return [404, ['error' => 'Not found']];
    }

    /** @param array<mixed> $args */
    private function run(string $sql, array $args): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($args);
        return $statement;
    }

    /**
     * @param array<mixed> $args
     * @return array<string, mixed>|null
     */
    private function row(string $sql, array $args): ?array
    {
        return $this->run($sql, $args)->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
