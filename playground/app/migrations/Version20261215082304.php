<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261215082304 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add AI session and message tables, map timestamps of user and newsletter';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE ai_message (id INT AUTO_INCREMENT NOT NULL, uuid VARCHAR(36) DEFAULT NULL, role VARCHAR(32) DEFAULT NULL, content LONGTEXT DEFAULT NULL, reasoning LONGTEXT DEFAULT NULL, model VARCHAR(255) DEFAULT NULL, createdAt DATETIME DEFAULT NULL, updatedAt DATETIME DEFAULT NULL, session_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_8AB83EACD17F50A6 (uuid), INDEX IDX_8AB83EAC613FECDF (session_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ai_session (id INT AUTO_INCREMENT NOT NULL, uuid VARCHAR(36) DEFAULT NULL, title VARCHAR(255) DEFAULT NULL, agent VARCHAR(255) DEFAULT NULL, createdAt DATETIME DEFAULT NULL, updatedAt DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_EC41DB07D17F50A6 (uuid), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE ai_message ADD CONSTRAINT FK_8AB83EAC613FECDF FOREIGN KEY (session_id) REFERENCES ai_session (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ai_message DROP FOREIGN KEY FK_8AB83EAC613FECDF');
        $this->addSql('DROP TABLE ai_message');
        $this->addSql('DROP TABLE ai_session');
    }
}
