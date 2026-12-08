<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * ActiveRecord model for the users table.
 *
 * @property int         $id
 * @property string      $email
 * @property string      $password_hash
 * @property string      $role
 * @property int         $is_active
 * @property int         $login_attempts
 * @property string|null $locked_until
 * @property string|null $last_login_at
 * @property string      $created_at
 * @property string      $updated_at
 */
class User extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'users');
    }
}
