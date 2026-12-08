<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * ActiveRecord model for the releve_consommation table.
 *
 * @property int    $id
 * @property int    $compteur_id
 * @property int    $consommation_id
 * @property string $date_releve
 */
class ReleveConsommation extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'releve_consommation');
    }
}
