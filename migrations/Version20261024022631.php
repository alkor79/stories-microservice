<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Catches migration history up to the real schema.
 *
 * The columns/tables below already exist on dev/prod (added by hand at some
 * point, bypassing migrations), but are missing from a database built from
 * migrations alone — which is exactly what broke building a fresh test
 * database. Every change is guarded on the current (introspected) schema so
 * this migration does real work on a fresh DB but is a no-op everywhere the
 * change is already present.
 */
final class Version20261024022631 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Sync migration history with schema changes that were applied by hand (story_likes/story_views tables, story_items.likes/item_expire/item_code, story_history.story_action/aditional_info, story_phones.story, story_stories location/category columns).';
    }

    public function up(Schema $schema): void
    {
        if (!$schema->hasTable('story_likes')) {
            $this->addSql(<<<'SQL'
                CREATE TABLE story_likes (id INT AUTO_INCREMENT NOT NULL, item_id_id INT DEFAULT NULL, ip VARCHAR(50) NOT NULL, like_date DATETIME NOT NULL, item_code VARCHAR(40) NOT NULL, INDEX IDX_958AEEDE55E38587 (item_id_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
                SQL);
            $this->addSql(<<<'SQL'
                ALTER TABLE story_likes ADD CONSTRAINT FK_958AEEDE55E38587 FOREIGN KEY (item_id_id) REFERENCES story_items (id)
                SQL);
        }

        if (!$schema->hasTable('story_views')) {
            $this->addSql(<<<'SQL'
                CREATE TABLE story_views (id INT AUTO_INCREMENT NOT NULL, item_id_id INT DEFAULT NULL, ip VARCHAR(64) NOT NULL, view_date DATETIME NOT NULL, item_code VARCHAR(40) NOT NULL, INDEX IDX_CDB03C2455E38587 (item_id_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
                SQL);
            $this->addSql(<<<'SQL'
                ALTER TABLE story_views ADD CONSTRAINT FK_CDB03C2455E38587 FOREIGN KEY (item_id_id) REFERENCES story_items (id)
                SQL);
        }

        $storyHistory = $schema->getTable('story_history');
        if (!$storyHistory->hasColumn('story_action')) {
            $this->addSql('ALTER TABLE story_history ADD story_action VARCHAR(255) NOT NULL');
        }
        if (!$storyHistory->hasColumn('aditional_info')) {
            $this->addSql('ALTER TABLE story_history ADD aditional_info VARCHAR(255) DEFAULT NULL');
        }

        $storyItems = $schema->getTable('story_items');
        if (!$storyItems->hasColumn('likes')) {
            $this->addSql('ALTER TABLE story_items ADD likes INT DEFAULT NULL');
        }
        if (!$storyItems->hasColumn('item_expire')) {
            $this->addSql('ALTER TABLE story_items ADD item_expire DATETIME DEFAULT NULL');
        }
        if (!$storyItems->hasColumn('item_code')) {
            $this->addSql('ALTER TABLE story_items ADD item_code VARCHAR(32) DEFAULT NULL');
            $this->addSql('CREATE INDEX story_item_code ON story_items (item_code)');
        }

        $storyPhones = $schema->getTable('story_phones');
        if ($storyPhones->hasColumn('story_id') && !$storyPhones->hasColumn('story')) {
            $this->addSql('ALTER TABLE story_phones DROP FOREIGN KEY FK_AC2B9C07AA5D4036');
            $this->addSql('DROP INDEX IDX_AC2B9C07AA5D4036 ON story_phones');
            $this->addSql('ALTER TABLE story_phones ADD story INT DEFAULT NULL, DROP story_id');
            $this->addSql('ALTER TABLE story_phones ADD CONSTRAINT FK_AC2B9C07EB560438 FOREIGN KEY (story) REFERENCES story_stories (id)');
            $this->addSql('CREATE INDEX IDX_AC2B9C07EB560438 ON story_phones (story)');
        }

        $storyStories = $schema->getTable('story_stories');
        $missing = [];
        if (!$storyStories->hasColumn('story_provincia')) {
            $missing[] = 'ADD story_provincia INT NOT NULL';
        }
        if (!$storyStories->hasColumn('story_city')) {
            $missing[] = 'ADD story_city VARCHAR(255) DEFAULT NULL';
        }
        if (!$storyStories->hasColumn('last_change')) {
            $missing[] = 'ADD last_change DATETIME DEFAULT NULL';
        }
        if (!$storyStories->hasColumn('ad_url')) {
            $missing[] = 'ADD ad_url VARCHAR(255) NOT NULL';
        }
        if (!$storyStories->hasColumn('story_category')) {
            $missing[] = 'ADD story_category INT NOT NULL';
        }
        if ($storyStories->getColumn('expiration_date')->getNotnull()) {
            $missing[] = 'CHANGE expiration_date expiration_date DATETIME DEFAULT NULL';
        }
        if ($missing) {
            $this->addSql('ALTER TABLE story_stories '.implode(', ', $missing));
        }
    }

    public function down(Schema $schema): void
    {
        // Deliberately a no-op: on every environment that matters (dev/prod),
        // this migration made no changes (the columns/tables already existed),
        // and the current entities depend on all of them being present.
        // Reverting here would mean dropping columns real data relies on.
    }
}
