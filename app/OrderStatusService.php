<?php
// app/OrderStatusService.php
// Niveau 3 - Etape 4 (Midera) : transitions de statut + historique.
// Les transitions autorisées sont définies dans UN SEUL tableau PHP.

class OrderStatusService
{
    /**
     * Tableau des transitions autorisées.
     * Clé = statut de départ.
     * Valeur = liste des règles possibles (next = statut cible, roles = rôles autorisés).
     *
     * Proposition de départ (à ajuster avec Andhy) :
     * - draft -> validated (utilisateur propriétaire ou gestionnaire)
     * - validated -> delivered (gestionnaire)
     * - draft ou validated -> cancelled (gestionnaire seulement)
     *
     * On garde aussi la compatibilité avec le schéma actuel (pending/confirmed/cancelled)
     * si des données existent déjà.
     */
    public static function transitions(): array
    {
        return [
            'draft' => [
                ['next' => 'validated', 'roles' => ['user', 'manager', 'admin'], 'owner_allowed' => true],
                ['next' => 'cancelled', 'roles' => ['manager', 'admin'], 'owner_allowed' => false],
            ],
            'validated' => [
                ['next' => 'delivered', 'roles' => ['manager', 'admin'], 'owner_allowed' => false],
                ['next' => 'cancelled', 'roles' => ['manager', 'admin'], 'owner_allowed' => false],
            ],
            // Compatibilité avec l'ancien schéma
            'pending' => [
                ['next' => 'confirmed', 'roles' => ['manager', 'admin'], 'owner_allowed' => false],
                ['next' => 'cancelled', 'roles' => ['manager', 'admin'], 'owner_allowed' => false],
            ],
            'confirmed' => [
                ['next' => 'delivered', 'roles' => ['manager', 'admin'], 'owner_allowed' => false],
                ['next' => 'cancelled', 'roles' => ['manager', 'admin'], 'owner_allowed' => false],
            ],
            // delivered / cancelled : pas de sortie
        ];
    }

    // Vérifie si la transition est autorisée côté serveur.
    public static function canTransition(string $oldStatus, string $newStatus, array $user, array $order): bool
    {
        $rules = self::transitions()[$oldStatus] ?? [];
        foreach ($rules as $rule) {
            if ($rule['next'] !== $newStatus) {
                continue;
            }
            $role = $user['role'] ?? '';
            $isOwner = isset($order['user_id']) && (int)$order['user_id'] === (int)($user['id'] ?? 0);

            // Autorisé si le rôle est dans la liste, ou si propriétaire autorisé et c'est bien le propriétaire.
            if (in_array($role, $rule['roles'], true)) {
                if ($role === 'user') {
                    // Un simple utilisateur ne peut valider que sa propre réservation (si owner_allowed)
                    return !empty($rule['owner_allowed']) && $isOwner;
                }
                return true; // manager/admin
            }

            // Cas propriétaire explicitement autorisé
            if (!empty($rule['owner_allowed']) && $isOwner) {
                return true;
            }
        }
        return false;
    }

    /**
     * Change le statut d'une réservation et enregistre l'historique dans la MÊME transaction.
     * Lance une Exception si transition interdite.
     */
    public static function changeStatus(PDO $pdo, int $orderId, string $newStatus, array $user): void
    {
        // On récupère la réservation (verrou logique via transaction)
        $stmt = $pdo->prepare("SELECT id, user_id, status, deleted_at FROM orders WHERE id = :id");
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            throw new RuntimeException("Réservation introuvable.");
        }
        if (!empty($order['deleted_at'])) {
            throw new RuntimeException("Réservation supprimée.");
        }

        $oldStatus = $order['status'];
        if ($oldStatus === $newStatus) {
            return; // rien à faire
        }

        // Contrôle côté serveur (important : l'interface peut être manipulée)
        if (!self::canTransition($oldStatus, $newStatus, $user, $order)) {
            throw new RuntimeException("Transition de statut non autorisée.");
        }

        $startedTransaction = false;
        try {
            if (!$pdo->inTransaction()) {
                $pdo->beginTransaction();
                $startedTransaction = true;
            }

            // 1) Mettre à jour le statut
            $upd = $pdo->prepare("UPDATE orders SET status = :status WHERE id = :id");
            $upd->execute([':status' => $newStatus, ':id' => $orderId]);

            // 2) Enregistrer l'historique dans la même transaction
            $hist = $pdo->prepare("INSERT INTO order_status_history (order_id, old_status, new_status, user_id, changed_at)
                                   VALUES (:order_id, :old_status, :new_status, :user_id, :changed_at)");
            $hist->execute([
                ':order_id' => $orderId,
                ':old_status' => $oldStatus,
                ':new_status' => $newStatus,
                ':user_id' => $user['id'] ?? null,
                ':changed_at' => date('Y-m-d H:i:s')
            ]);

            if ($startedTransaction) {
                $pdo->commit();
            }
        } catch (Throwable $e) {
            if ($startedTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
