<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Prompt
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: 'ulid')]
        private string $id,
        #[ORM\Column(type: 'text')]
        private string $content,
        #[ORM\Column(type: 'json')]
        private array $result,
    ) {
    }

    public function getResult(): array
    {
        return $this->result;
    }
}
