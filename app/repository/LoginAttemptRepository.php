<?php

declare(strict_types=1);

namespace App\repository;

use App\Model\LoginAttempt;
use PDO;

/**
 * Suivi des tentatives de connexion échouées, par adresse IP.
 *
 * Pourquoi par IP ? Au moment du login, l'identité de l'utilisateur n'est pas
 * encore connue : on ne peut donc pas incrémenter un compteur sur une ligne
 * users avant d'avoir vérifié les identifiants. L'IP est disponible avant
 * toute vérification.
 *
 * Rétention : les lignes dont la dernière tentative date de plus de 24 h sont
 * purgées à chaque tentative (pas besoin de cron).
 */
final class LoginAttemptRepository
{
    /** Durée de rétention d'une ligne (fenêtre glissante de 24 h). */
    public const RETENTION_MODIFIER = '-1 day';

    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Supprime toutes les tentatives dont la dernière activité date de plus
     * de 24 h. Appelée avant chaque vérification de connexion.
     */
    public function purgeExpired(): void
    {
        $request = $this->pdo->prepare(
            "DELETE FROM login_attempt
             WHERE last_attempt_at < datetime('now', :retention)"
        );
        $request->execute(['retention' => self::RETENTION_MODIFIER]);
    }

    /**
     * Retourne la tentative active pour cette IP, ou null si aucune ligne
     * récente n'existe. Une ligne expirée est supprimée au passage.
     */
    public function findByIp(string $ip): ?LoginAttempt
    {
        $request = $this->pdo->prepare(
            "SELECT id, ip_address, attempts, last_attempt_at
             FROM login_attempt
             WHERE ip_address = :ip
               AND last_attempt_at >= datetime('now', :retention)
             LIMIT 1"
        );
        $request->execute([
            'ip' => $ip,
            'retention' => self::RETENTION_MODIFIER,
        ]);
        $row = $request->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            // Nettoie une éventuelle ligne expirée pour cette IP afin que
            // l'INSERT ... ON CONFLICT suivant reparte de zéro.
            $this->deleteExpiredForIp($ip);

            return null;
        }

        $attempt = new LoginAttempt($this->pdo);
        $attempt->id = (int) $row['id'];
        $attempt->ip_address = (string) $row['ip_address'];
        $attempt->attempts = (int) $row['attempts'];
        $attempt->last_attempt_at = (string) $row['last_attempt_at'];

        return $attempt;
    }

    /**
     * Enregistre un échec pour cette IP et retourne le nouveau total.
     * La ligne existante est mise à jour de façon atomique (UPSERT).
     */
    public function recordFailure(string $ip): int
    {
        $this->purgeExpired();

        $request = $this->pdo->prepare(
            "INSERT INTO login_attempt (ip_address, attempts, last_attempt_at)
             VALUES (:ip, 1, datetime('now'))
             ON CONFLICT(ip_address) DO UPDATE SET
                 attempts = login_attempt.attempts + 1,
                 last_attempt_at = datetime('now')"
        );
        $request->execute(['ip' => $ip]);

        $select = $this->pdo->prepare(
            'SELECT attempts FROM login_attempt WHERE ip_address = :ip LIMIT 1'
        );
        $select->execute(['ip' => $ip]);
        $attempts = $select->fetchColumn();

        return $attempts === false ? 1 : (int) $attempts;
    }

    /**
     * Efface immédiatement le compteur d'une IP (connexion réussie).
     */
    public function clear(string $ip): void
    {
        $request = $this->pdo->prepare(
            'DELETE FROM login_attempt WHERE ip_address = :ip'
        );
        $request->execute(['ip' => $ip]);
    }

    private function deleteExpiredForIp(string $ip): void
    {
        $request = $this->pdo->prepare(
            "DELETE FROM login_attempt
             WHERE ip_address = :ip
               AND last_attempt_at < datetime('now', :retention)"
        );
        $request->execute([
            'ip' => $ip,
            'retention' => self::RETENTION_MODIFIER,
        ]);
    }
}
