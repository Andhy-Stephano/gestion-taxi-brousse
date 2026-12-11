<?php
// app/AuditLog.php
// Journal des actions sensibles. Une seule fonction pour tout le projet.
// Règle : ne jamais enregistrer de mot de passe ni de jeton.

class AuditLog
{
    public static function write(string $action, ?string $entity = null, ?int $entityId = null, ?string $details = null): void
    {
        try {
            $pdo = Database::getConnection();

            // user_id peut etre NULL (ex: action avant connexion).
            $userId = isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;

            $stmt = $pdo->prepare(
                "INSERT INTO audit_log (user_id, action, entity, entity_id, details, ip)
                 VALUES (:user_id, :action, :entity, :entity_id, :details, :ip)"
            );
            $stmt->execute([
                ':user_id' => $userId,
                ':action' => $action,
                ':entity' => $entity,
                ':entity_id' => $entityId,
                ':details' => $details,
                ':ip' => $ip,
            ]);
        } catch (Throwable $e) {
            // Le journal ne doit jamais casser l'application.
        }
    }
}
