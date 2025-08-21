<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250820213550 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE meal (id UUID NOT NULL, calories INT NOT NULL, original_prompt TEXT NOT NULL, name TEXT NOT NULL, eaten_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, questions JSON NOT NULL, PRIMARY KEY(id))');
        $this->addSql('COMMENT ON COLUMN meal.id IS \'(DC2Type:ulid)\'');
        $this->addSql('COMMENT ON COLUMN meal.eaten_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('CREATE TABLE prompt (id UUID NOT NULL, content TEXT NOT NULL, result JSON NOT NULL, PRIMARY KEY(id))');
        $this->addSql('COMMENT ON COLUMN prompt.id IS \'(DC2Type:ulid)\'');
        $this->addSql('CREATE TABLE "user" (id UUID NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, roles JSON NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL ON "user" (email)');
        $this->addSql('COMMENT ON COLUMN "user".id IS \'(DC2Type:ulid)\'');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SCHEMA public');
        $this->addSql('DROP TABLE meal');
        $this->addSql('DROP TABLE prompt');
        $this->addSql('DROP TABLE "user"');
    }
}
