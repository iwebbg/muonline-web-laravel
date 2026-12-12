<?php

namespace App\CharacterEdit;

/**
 * Carries the committed before and after state of one administrator character edit.
 */
final readonly class CharacterEditResult
{
    /**
     * Creates the immutable result of one committed edit.
     */
    public function __construct(
        public CharacterEditSnapshot $before,
        public CharacterEditSnapshot $after,
    ) {}
}
