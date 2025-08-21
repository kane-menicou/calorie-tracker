<?php

declare(strict_types=1);

namespace App\Model;

readonly class RangeQuestion
{
    public function __construct(
        public string $content,
        public int    $min,
        public int    $max,
    ){
    }

    public function toArray(): array
    {
        return [
            'content' => $this->content,
            'min' => $this->min,
            'max' => $this->max,
        ];
    }

    public static function fromArray(array $array): RangeQuestion
    {
        return new RangeQuestion(
            $array['content'],
            $array['min'],
            $array['max'],
        );
    }
}
