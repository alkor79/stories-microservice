<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250618054755 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE story_phones (id INT AUTO_INCREMENT NOT NULL, story_id INT NOT NULL, phone_number VARCHAR(15) NOT NULL, INDEX IDX_AC2B9C07AA5D4036 (story_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE story_phones ADD CONSTRAINT FK_AC2B9C07AA5D4036 FOREIGN KEY (story_id) REFERENCES story_stories (id)
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE story_phones DROP FOREIGN KEY FK_AC2B9C07AA5D4036
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE story_phones
        SQL);
    }
}
