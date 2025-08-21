<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Meal;
use App\Entity\User;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class MealRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Meal::class);
    }

    /**
     * @return array<DateTimeImmutable, list<Meal>>
     */
    public function getMealsGroupedByDay(): array
    {
        /** @var list<Meal> $meals */
        $meals = $this->findBy([], ['eatenAt' => 'DESC']);

        $result = [];
        foreach ($meals as $meal) {
            $result[$meal->getEatenAt()->format('Y-m-d')][] = $meal;
        }

        return $result;
    }
}
