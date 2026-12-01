<?php

namespace ICanBoogie\View;

use LogicException;
use Throwable;

/**
 * Exception thrown when the closure of a section returns a value instead of echoing its content.
 */
class SectionClosureReturnedValue extends LogicException implements Exception
{
    public function __construct(
        public readonly string $section,
        ?Throwable $previous = null,
    ) {
        parent::__construct(
            "The closure for the section `$section` returned a value, it must echo its content instead."
            . " To use a value as content, pass it as a string.",
            previous: $previous,
        );
    }
}
