<?php
// app/TokenHelpers.php
// Gestion des jetons a usage general (reset, verify, email_change).
// Regle de securite : on ne stocke QUE le hachage du jeton, jamais le jeton en clair.

// Cree un jeton, stocke son hachage SHA-256 et renvoie le jeton brut (a mettre dans le lien).
function create_user_token(PDO $pdo, ?int $userId, string $type, int $minutes): string
{
    // random_bytes genere des octets imprevisibles ; bin2hex les rend lisibles.
    $raw = bin2hex(random_bytes(32));

    // hash('sha256', ...) : si la base est volee, le hachage ne permet pas de reconstruire le lien.
    $hash = hash('sha256', $raw);

    // On calcule l'expiration avec SQLite (datetime('now')) pour rester coherent avec CURRENT_TIMESTAMP.
    $stmt = $pdo->prepare(
        "INSERT INTO user_token (user_id, type, token_hash, expires_at)
         VALUES (:user_id, :type, :token_hash, datetime('now', :offset))"
    );
    $stmt->execute([
        ':user_id' => $userId,
        ':type' => $type,
        ':token_hash' => $hash,
        ':offset' => '+' . $minutes . ' minutes',
    ]);

    return $raw;
}

// Cherche un jeton valide (bon type, non expire, non utilise) et compare avec hash_equals.
function find_user_token(PDO $pdo, string $raw, string $type): ?array
{
    if ($raw === '') {
        return null;
    }

    $hash = hash('sha256', $raw);

    $stmt = $pdo->prepare(
        "SELECT id, user_id, type, token_hash, expires_at, used_at
         FROM user_token
         WHERE type = :type
           AND used_at IS NULL
           AND expires_at > datetime('now')"
    );
    $stmt->execute([':type' => $type]);

    // hash_equals compare sans fuite de temps (contre les attaques de timing).
    foreach ($stmt->fetchAll() as $row) {
        if (hash_equals($row['token_hash'], $hash)) {
            return $row;
        }
    }

    return null;
}

// Marque le jeton comme utilise (usage unique).
function consume_user_token(PDO $pdo, int $tokenId): void
{
    $stmt = $pdo->prepare("UPDATE user_token SET used_at = CURRENT_TIMESTAMP WHERE id = :id AND used_at IS NULL");
    $stmt->execute([':id' => $tokenId]);
}

// Invalide tous les jetons actifs d'un utilisateur pour un type donne.
function invalidate_user_tokens(PDO $pdo, int $userId, string $type): void
{
    $stmt = $pdo->prepare(
        "UPDATE user_token
         SET used_at = CURRENT_TIMESTAMP
         WHERE user_id = :user_id AND type = :type AND used_at IS NULL"
    );
    $stmt->execute([':user_id' => $userId, ':type' => $type]);
}
