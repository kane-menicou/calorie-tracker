<?php

declare(strict_types=1);

namespace App\Entity;

use App\Model\RangeQuestion;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use function array_map;

#[ORM\Entity]
class Meal
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: 'ulid')]
        private string $id,
        #[ORM\Column(type: 'integer')]
        private int $calories,
        #[ORM\Column(type: 'text')]
        private string $originalPrompt,
        #[ORM\Column(type: 'text')]
        private string $name,
        #[ORM\Column(type: 'datetime_immutable')]
        private DateTimeImmutable $eatenAt,
        #[ORM\Column(type: 'json')]
        private array $questions,
    )
    {
    }

    public function getId(): string
    {
        return $this->id;
    }

    /**
     * @return list<RangeQuestion>
     */
    public function getQuestions(): array
    {
        return array_map(
            fn(array $question): RangeQuestion => new RangeQuestion(
                $question['content'],
                $question['min'],
                $question['max'],
            ),
            $this->questions,
        );
    }

    public function getOriginalPrompt(): string
    {
        return $this->originalPrompt;
    }

    public function getCalories(): int
    {
        return $this->calories;
    }

    public function setCalories(int $calories): void
    {
        $this->calories = $calories;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEatenAt(): DateTimeImmutable
    {
        return $this->eatenAt;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function setEatenAt(DateTimeImmutable $eatenAt): void
    {
        $this->eatenAt = $eatenAt;
    }
}
