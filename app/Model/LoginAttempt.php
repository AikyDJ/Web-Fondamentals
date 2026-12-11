<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * ActiveRecord model for the login_attempt table.
 *
 * Une ligne par adresse IP. Elle est supprimée automatiquement 24 h après la
 * dernière tentative échouée (voir App\repository\LoginAttemptRepository).
 *
 * @property int    $id
 * @property string $ip_address
 * @property int    $attempts
 * @property string $last_attempt_at
 */
class LoginAttempt extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'login_attempt');
    }
}
