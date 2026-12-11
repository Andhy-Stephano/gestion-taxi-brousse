<?php
// app/AuditLog.php
// Journal des actions sensibles (Niveau 3 - Etape 3).
// Andhy: table + fonction d'écriture. Midera: branchement dans le code existant.

class AuditLog
{
    /**
     * Enregistre une action dans audit_log.
     *
     * @param string      $action   Nom court de l'action (ex: login_failed)
     * @param string|null $entity   Type d'entité (user, customer, order...)
     * @param int|null    $entityId ID de l'entité concernée
     * @param string|null $details  Détails texte (JAMAIS de mot de passe, JAMAIS de jeton)
     */
    public static function write(string $action, ?string $entity = null, $entityId = null, ?string $details = null): void
    {
        try {
            $pdo = Database::getConnection();

            // user_id peut être NULL (ex: connexion échouée pour un e-mail inconnu,
            // ou action système sans utilisateur connecté).
            $user = $_SESSION['user'] ?? null;
            $userId = $user['id'] ?? null;

            // IP pour aider à enquêter en cas d'abus (info simple, côté serveur).
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;

            $stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, entity, entity_id, details, ip, created_at)
                                   VALUES (:user_id, :action, :entity, :entity_id, :details, :ip, :created_at)");
            $stmt->execute([
                ':user_id' => $userId,
                ':action' => $action,
                ':entity' => $entity,
                ':entity_id' => $entityId !== null ? (int)$entityId : null,
                ':details' => $details,
                ':ip' => $ip,
                ':created_at' => date('Y-m-d H:i:s')
            ]);
        } catch (Throwable $e) {
            // Le journal ne doit pas casser l'application ; on logue l'erreur technique.
            app_log('AuditLog write error: ' . $e->getMessage());
        }
    }
}
