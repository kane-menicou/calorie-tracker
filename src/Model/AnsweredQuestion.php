<?php

declare(strict_types=1);

namespace App\Model;

readonly class AnsweredQuestion
{
    public function __construct(
        public RangeQuestion $question,
        public string $answer,
    ) {
    }
}
