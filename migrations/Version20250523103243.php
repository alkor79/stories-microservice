<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250523103243 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE story_history (id INT AUTO_INCREMENT NOT NULL, story_id_id INT NOT NULL, action_date DATETIME NOT NULL, admin_id INT DEFAULT NULL, ip VARCHAR(255) DEFAULT NULL, INDEX IDX_7446E0C9A3043EF4 (story_id_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE story_items (id INT AUTO_INCREMENT NOT NULL, story_id_id INT NOT NULL, item_link VARCHAR(255) NOT NULL, item_type INT NOT NULL, item_status INT NOT NULL, INDEX IDX_3D5E49EEA3043EF4 (story_id_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE story_stories (id INT AUTO_INCREMENT NOT NULL, ad_id INT NOT NULL, user_id INT NOT NULL, story_name VARCHAR(255) NOT NULL, creation_date DATETIME NOT NULL, phone VARCHAR(15) NOT NULL, mini_image VARCHAR(255) NOT NULL, expiration_date DATETIME NOT NULL, story_status INT NOT NULL, INDEX ad_idx (ad_id), INDEX user_id_idx (user_id), INDEX expiration_date_idx (expiration_date), INDEX story_status_idx (story_status), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE story_history ADD CONSTRAINT FK_7446E0C9A3043EF4 FOREIGN KEY (story_id_id) REFERENCES story_stories (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE story_items ADD CONSTRAINT FK_3D5E49EEA3043EF4 FOREIGN KEY (story_id_id) REFERENCES story_stories (id)
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE story_history DROP FOREIGN KEY FK_7446E0C9A3043EF4
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE story_items DROP FOREIGN KEY FK_3D5E49EEA3043EF4
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE story_history
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE story_items
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE story_stories
        SQL);
    }
}
