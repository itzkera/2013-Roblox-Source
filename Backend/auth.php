
<?php

function currentUser(PDO $db): ?array
{
    $token = $_COOKIE['velocity_session'] ?? '';

    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }

    $stmt = $db->prepare("
        SELECT u.id, u.username, u.display_name, u.robux, u.is_admin
        FROM sessions s
        JOIN users u ON u.id = s.user_id
        WHERE s.token_hash = ?
          AND s.expires_at > NOW()
          AND u.is_banned = 0
        LIMIT 1
    ");

    $stmt->execute([hash('sha256', $token)]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    return $user ?: null;
}
