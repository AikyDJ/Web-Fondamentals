<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Raised when submitted data fails business validation.
 *
 * Services throw this exception instead of returning an `['ok' => false]`
 * array. Controllers catch it and expose {@see self::getErrors()} to the view.
 */
final class ValidationException extends RuntimeException
{
    /** @var array<string, string> */
    private array $errors;

    /**
     * @param array<string, string> $errors Field name => human readable message.
     */
    public function __construct(
        array $errors,
        string $message = 'Les données fournies sont invalides.',
        ?Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);

        $this->errors = $errors;
    }

    /**
     * @return array<string, string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
