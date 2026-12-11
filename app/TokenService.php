<?php
// app/TokenService.php
// Service de jetons à usage général (reset / verify / email_change).
// Niveau 3 - Etape 1 (Andhy) ; réutilisé par Midera.

class TokenService
{
    // Crée un jeton en base et retourne le jeton "clair" (à mettre dans le lien).
    // On NE stocke PAS le jeton clair en base, seulement son hachage SHA-256.
    // Pourquoi hacher : si la base est volée, les jetons ne sont pas directement utilisables.
    public static function create(PDO $pdo, int $userId, string $type, int $ttlMinutes): string
    {
        $token = bin2hex(random_bytes(32)); // 64 caractères hex, aléatoire et difficile à deviner
        $tokenHash = hash('sha256', $token); // empreinte du jeton (ce qu'on stocke)
        $expiresAt = date('Y-m-d H:i:s', time() + ($ttlMinutes * 60));

        $stmt = $pdo->prepare("INSERT INTO auth_token (user_id, type, token_hash, expires_at, used_at, created_at)
                               VALUES (:user_id, :type, :token_hash, :expires_at, NULL, :created_at)");
        $stmt->execute([
            ':user_id' => $userId,
            ':type' => $type,
            ':token_hash' => $tokenHash,
            ':expires_at' => $expiresAt,
            ':created_at' => date('Y-m-d H:i:s')
        ]);

        return $token; // le lien contiendra ce jeton clair
    }

    // Cherche un jeton valide (bon type, pas expiré, pas utilisé, hachage identique).
    // Retourne la ligne token + infos user, ou null si invalide.
    public static function findValid(PDO $pdo, string $token, string $type): ?array
    {
        $tokenHash = hash('sha256', $token); // on re-hache le jeton reçu pour comparer

        $stmt = $pdo->prepare("SELECT t.id, t.user_id, t.type, t.token_hash, t.expires_at, t.used_at,
                                      u.email, u.name
                               FROM auth_token t
                               JOIN user u ON u.id = t.user_id
                               WHERE t.type = :type AND t.used_at IS NULL");
        $stmt->execute([':type' => $type]);
        $rows = $stmt->fetchAll();

        $now = date('Y-m-d H:i:s');
        foreach ($rows as $row) {
            // hash_equals évite les comparaisons "timing attack" (comparaison en temps constant).
            if (hash_equals($row['token_hash'], $tokenHash)) {
                if ($row['expires_at'] < $now) {
                    return null; // jeton expiré
                }
                return $row; // jeton valide
            }
        }

        return null; // inconnu / déjà utilisé / non trouvé
    }

    // Marque un jeton comme utilisé (usage unique).
    public static function markUsed(PDO $pdo, int $tokenId): void
    {
        $stmt = $pdo->prepare("UPDATE auth_token SET used_at = :used_at WHERE id = :id AND used_at IS NULL");
        $stmt->execute([
            ':used_at' => date('Y-m-d H:i:s'),
            ':id' => $tokenId
        ]);
    }

    // Compte les demandes récentes pour une adresse e-mail (limite anti-abus).
    // On compte les jetons créés pour des users ayant cet e-mail sur la période.
    public static function countRecentRequests(PDO $pdo, string $email, string $type, int $minutes): int
    {
        $since = date('Y-m-d H:i:s', time() - ($minutes * 60));
        $stmt = $pdo->prepare("SELECT COUNT(*)
                               FROM auth_token t
                               JOIN user u ON u.id = t.user_id
                               WHERE u.email = :email
                                 AND t.type = :type
                                 AND t.created_at >= :since");
        $stmt->execute([
            ':email' => $email,
            ':type' => $type,
            ':since' => $since
        ]);
        return (int) $stmt->fetchColumn();
    }
}
