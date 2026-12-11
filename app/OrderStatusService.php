<?php
// app/OrderStatusService.php
// Niveau 3 - Etape 4 : transitions de statut de reservation + historique.
// Les transitions autorisees sont definies dans UN SEUL tableau PHP,
// et le controle est fait cote serveur (l'interface peut etre manipulee).

class OrderStatusService
{
    // Tableau unique des transitions autorisees.
    // next = statut cible, roles = roles autorises, owner_allowed = proprietaire autorise.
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
        ];
    }

    // Statuts cibles autorises pour un utilisateur et une reservation donnes.
    public static function allowedNextStatuses(string $oldStatus, array $user, array $order): array
    {
        $result = [];
        foreach (self::transitions()[$oldStatus] ?? [] as $rule) {
            if (self::ruleAllows($rule, $user, $order)) {
                $result[] = $rule['next'];
            }
        }
        return $result;
    }

    private static function ruleAllows(array $rule, array $user, array $order): bool
    {
        $role = $user['role'] ?? '';
        $isOwner = isset($order['user_id']) && (int) $order['user_id'] === (int) ($user['id'] ?? 0);

        if (in_array($role, $rule['roles'], true)) {
            if ($role === 'user') {
                return !empty($rule['owner_allowed']) && $isOwner;
            }
            return true;
        }

        return !empty($rule['owner_allowed']) && $isOwner;
    }

    public static function canTransition(string $oldStatus, string $newStatus, array $user, array $order): bool
    {
        foreach (self::transitions()[$oldStatus] ?? [] as $rule) {
            if ($rule['next'] === $newStatus && self::ruleAllows($rule, $user, $order)) {
                return true;
            }
        }
        return false;
    }

    // Change le statut et enregistre l'historique dans la MEME transaction PDO.
    // Lance une RuntimeException si la transition est interdite.
    public static function changeStatus(PDO $pdo, int $orderId, string $newStatus, array $user): void
    {
        $stmt = $pdo->prepare("SELECT id, user_id, status, deleted_at FROM orders WHERE id = :id");
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            throw new RuntimeException("Reservation introuvable.");
        }
        if (!empty($order['deleted_at'])) {
            throw new RuntimeException("Reservation supprimee.");
        }

        $oldStatus = $order['status'];
        if ($oldStatus === $newStatus) {
            return;
        }

        // Controle cote serveur : indispensable, meme si l'interface cache le bouton.
        if (!self::canTransition($oldStatus, $newStatus, $user, $order)) {
            throw new RuntimeException("Transition de statut non autorisee.");
        }

        $started = false;
        try {
            if (!$pdo->inTransaction()) {
                $pdo->beginTransaction();
                $started = true;
            }

            $upd = $pdo->prepare("UPDATE orders SET status = :status WHERE id = :id");
            $upd->execute([':status' => $newStatus, ':id' => $orderId]);

            $hist = $pdo->prepare(
                "INSERT INTO order_status_history (order_id, old_status, new_status, user_id, changed_at)
                 VALUES (:order_id, :old_status, :new_status, :user_id, :changed_at)"
            );
            $hist->execute([
                ':order_id' => $orderId,
                ':old_status' => $oldStatus,
                ':new_status' => $newStatus,
                ':user_id' => $user['id'] ?? null,
                ':changed_at' => date('Y-m-d H:i:s'),
            ]);

            if ($started) {
                $pdo->commit();
            }
        } catch (Throwable $e) {
            if ($started && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
