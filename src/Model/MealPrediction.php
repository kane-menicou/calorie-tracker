<?php

declare(strict_types=1);

namespace App\Model;

class MealPrediction
{
    public function __construct(
        public readonly string $name,
        public readonly int $minCalories,
        public readonly int $maxCalories,
        public readonly int $guessedCalories,
        /**
         * @var list<RangeQuestion>
         */
        public readonly array $questions,
    ) {
    }
}
