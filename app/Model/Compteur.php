<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * ActiveRecord model for the compteur table.
 *
 * @property int $id
 * @property int $user_id
 * @property int $num_serie
 * @property int $type_compteur_id
 */
class Compteur extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'compteur');
    }
}
