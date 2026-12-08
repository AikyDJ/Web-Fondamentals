<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * ActiveRecord model for the client table.
 *
 * @property int         $id
 * @property string      $nom
 * @property string      $prenom
 * @property string      $adresse
 * @property string      $email
 * @property string      $telephone
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class Client extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'client');
    }
}
