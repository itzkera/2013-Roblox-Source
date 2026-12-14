<?php
declare(strict_types=1);

if (!isset($db)) {
    require_once dirname(__DIR__, 3) . '/Backend/db.php';
    $db = Db::connect();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

header('Cache-Control: no-store');

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if (
    $username === '' ||
    $password === '' ||
    strlen($username) > 32 ||
    strlen($password) > 1024
) {
    http_response_code(400);
    exit('Invalid username or password.');
}

try {
    $stmt = $db->prepare(
        "SELECT id, username, password_hash, is_banned
         FROM users
         WHERE username = ?
         LIMIT 1"
    );

    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        !$user ||
        !password_verify($password, $user['password_hash'])
    ) {
        http_response_code(401);
        exit('Invalid username or password.');
    }

    if ($user['is_banned']) {
        http_response_code(403);
        exit('This account is unavailable.');
    }

    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);

    $expires = time() + (60 * 60 * 24 * 7);

    $stmt = $db->prepare(
        "INSERT INTO sessions
         (user_id, token_hash, expires_at)
         VALUES (?, ?, ?)"
    );

    $stmt->execute([
        $user['id'],
        $tokenHash,
        date('Y-m-d H:i:s', $expires)
    ]);

    setcookie('velocity_session', $token, [
        'expires' => $expires,
        'path' => '/',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    header('Location: /Home/home', true, 303);
    exit;

} catch (Throwable $e) {

    http_response_code(500);
    exit('An internal error occurred.');
}
