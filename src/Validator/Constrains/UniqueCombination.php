<?php
namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

#[Attribute]
class UniqueCombination extends Constraint
{
    public string $message = 'The combination of {{ field1 }} and {{ field2 }} already exists.';
    public array $fields;

    public function getTargets(): string|array
    {
        return self::CLASS_CONSTRAINT;
    }
}