<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201022715 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE app_user (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_88BDF3E9E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE contribution (id INT AUTO_INCREMENT NOT NULL, role VARCHAR(20) NOT NULL, sort_order INT NOT NULL, edition_id INT NOT NULL, contributor_id INT NOT NULL, INDEX IDX_EA351E1574281A5E (edition_id), INDEX IDX_EA351E157A19A357 (contributor_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE contributor (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(180) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE document_copy (id INT AUTO_INCREMENT NOT NULL, barcode VARCHAR(40) NOT NULL, status VARCHAR(20) NOT NULL, edition_id INT NOT NULL, home_site_id INT NOT NULL, current_site_id INT NOT NULL, UNIQUE INDEX UNIQ_EA0E371197AE0266 (barcode), INDEX IDX_EA0E371174281A5E (edition_id), INDEX IDX_EA0E3711439DDD1E (home_site_id), INDEX IDX_EA0E37115CB093C3 (current_site_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE edition (id INT AUTO_INCREMENT NOT NULL, isbn VARCHAR(20) DEFAULT NULL, title VARCHAR(255) NOT NULL, publisher VARCHAR(255) DEFAULT NULL, language VARCHAR(5) DEFAULT \'fr\' NOT NULL, publication_year INT DEFAULT NULL, medium VARCHAR(20) NOT NULL, cover_url VARCHAR(500) DEFAULT NULL, replacement_price_cents INT NOT NULL, needs_review TINYINT NOT NULL, work_id INT NOT NULL, UNIQUE INDEX UNIQ_A891181FCC1CF4E6 (isbn), INDEX IDX_A891181FBB3453DB (work_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE library_member (id INT AUTO_INCREMENT NOT NULL, member_number VARCHAR(20) NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, subscription_start DATE NOT NULL, subscription_end DATE NOT NULL, blocked_until DATETIME DEFAULT NULL, user_id INT DEFAULT NULL, plan_id INT NOT NULL, home_site_id INT NOT NULL, UNIQUE INDEX UNIQ_DB0662F3B2469D67 (member_number), UNIQUE INDEX UNIQ_DB0662F3A76ED395 (user_id), INDEX IDX_DB0662F3E899029B (plan_id), INDEX IDX_DB0662F3439DDD1E (home_site_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE loan (id INT AUTO_INCREMENT NOT NULL, loaned_at DATETIME NOT NULL, due_at DATETIME NOT NULL, returned_at DATETIME DEFAULT NULL, renewals_count INT NOT NULL, copy_id INT NOT NULL, member_id INT NOT NULL, checkout_site_id INT NOT NULL, return_site_id INT DEFAULT NULL, INDEX idx_loan_copy_returned (copy_id, returned_at), INDEX idx_loan_member_returned (member_id, returned_at), INDEX IDX_C5D30D03A8752772 (copy_id), INDEX IDX_C5D30D037597D3FE (member_id), INDEX IDX_C5D30D03AD6F23F (checkout_site_id), INDEX IDX_C5D30D03E0950499 (return_site_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE membership_plan (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(60) NOT NULL, max_loans INT NOT NULL, loan_days INT NOT NULL, max_renewals INT NOT NULL, renewal_days INT NOT NULL, max_reservations INT NOT NULL, daily_penalty_cents INT NOT NULL, annual_fee_cents INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE penalty (id INT AUTO_INCREMENT NOT NULL, amount_cents INT NOT NULL, reason VARCHAR(20) NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, member_id INT NOT NULL, loan_id INT DEFAULT NULL, INDEX IDX_AFE28FD87597D3FE (member_id), INDEX IDX_AFE28FD8CE73868F (loan_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE reservation (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, status VARCHAR(20) NOT NULL, ready_at DATETIME DEFAULT NULL, hold_expires_at DATETIME DEFAULT NULL, member_id INT NOT NULL, edition_id INT NOT NULL, pickup_site_id INT NOT NULL, assigned_copy_id INT DEFAULT NULL, INDEX idx_reservation_queue (edition_id, status, created_at), INDEX IDX_42C849557597D3FE (member_id), INDEX IDX_42C8495574281A5E (edition_id), INDEX IDX_42C84955999F10EB (pickup_site_id), INDEX IDX_42C84955A2ED9FFD (assigned_copy_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE site (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, address VARCHAR(255) DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE transfer (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(20) NOT NULL, requested_at DATETIME NOT NULL, received_at DATETIME DEFAULT NULL, copy_id INT NOT NULL, from_site_id INT NOT NULL, to_site_id INT NOT NULL, reservation_id INT DEFAULT NULL, INDEX IDX_4034A3C0A8752772 (copy_id), INDEX IDX_4034A3C070E3F5E9 (from_site_id), INDEX IDX_4034A3C078252BB3 (to_site_id), INDEX IDX_4034A3C0B83297E7 (reservation_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE work (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, original_title VARCHAR(255) DEFAULT NULL, first_publication_year INT DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE contribution ADD CONSTRAINT FK_EA351E1574281A5E FOREIGN KEY (edition_id) REFERENCES edition (id)');
        $this->addSql('ALTER TABLE contribution ADD CONSTRAINT FK_EA351E157A19A357 FOREIGN KEY (contributor_id) REFERENCES contributor (id)');
        $this->addSql('ALTER TABLE document_copy ADD CONSTRAINT FK_EA0E371174281A5E FOREIGN KEY (edition_id) REFERENCES edition (id)');
        $this->addSql('ALTER TABLE document_copy ADD CONSTRAINT FK_EA0E3711439DDD1E FOREIGN KEY (home_site_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE document_copy ADD CONSTRAINT FK_EA0E37115CB093C3 FOREIGN KEY (current_site_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE edition ADD CONSTRAINT FK_A891181FBB3453DB FOREIGN KEY (work_id) REFERENCES work (id)');
        $this->addSql('ALTER TABLE library_member ADD CONSTRAINT FK_DB0662F3A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE library_member ADD CONSTRAINT FK_DB0662F3E899029B FOREIGN KEY (plan_id) REFERENCES membership_plan (id)');
        $this->addSql('ALTER TABLE library_member ADD CONSTRAINT FK_DB0662F3439DDD1E FOREIGN KEY (home_site_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE loan ADD CONSTRAINT FK_C5D30D03A8752772 FOREIGN KEY (copy_id) REFERENCES document_copy (id)');
        $this->addSql('ALTER TABLE loan ADD CONSTRAINT FK_C5D30D037597D3FE FOREIGN KEY (member_id) REFERENCES library_member (id)');
        $this->addSql('ALTER TABLE loan ADD CONSTRAINT FK_C5D30D03AD6F23F FOREIGN KEY (checkout_site_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE loan ADD CONSTRAINT FK_C5D30D03E0950499 FOREIGN KEY (return_site_id) REFERENCES site (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE penalty ADD CONSTRAINT FK_AFE28FD87597D3FE FOREIGN KEY (member_id) REFERENCES library_member (id)');
        $this->addSql('ALTER TABLE penalty ADD CONSTRAINT FK_AFE28FD8CE73868F FOREIGN KEY (loan_id) REFERENCES loan (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C849557597D3FE FOREIGN KEY (member_id) REFERENCES library_member (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C8495574281A5E FOREIGN KEY (edition_id) REFERENCES edition (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C84955999F10EB FOREIGN KEY (pickup_site_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C84955A2ED9FFD FOREIGN KEY (assigned_copy_id) REFERENCES document_copy (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE transfer ADD CONSTRAINT FK_4034A3C0A8752772 FOREIGN KEY (copy_id) REFERENCES document_copy (id)');
        $this->addSql('ALTER TABLE transfer ADD CONSTRAINT FK_4034A3C070E3F5E9 FOREIGN KEY (from_site_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE transfer ADD CONSTRAINT FK_4034A3C078252BB3 FOREIGN KEY (to_site_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE transfer ADD CONSTRAINT FK_4034A3C0B83297E7 FOREIGN KEY (reservation_id) REFERENCES reservation (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE contribution DROP FOREIGN KEY FK_EA351E1574281A5E');
        $this->addSql('ALTER TABLE contribution DROP FOREIGN KEY FK_EA351E157A19A357');
        $this->addSql('ALTER TABLE document_copy DROP FOREIGN KEY FK_EA0E371174281A5E');
        $this->addSql('ALTER TABLE document_copy DROP FOREIGN KEY FK_EA0E3711439DDD1E');
        $this->addSql('ALTER TABLE document_copy DROP FOREIGN KEY FK_EA0E37115CB093C3');
        $this->addSql('ALTER TABLE edition DROP FOREIGN KEY FK_A891181FBB3453DB');
        $this->addSql('ALTER TABLE library_member DROP FOREIGN KEY FK_DB0662F3A76ED395');
        $this->addSql('ALTER TABLE library_member DROP FOREIGN KEY FK_DB0662F3E899029B');
        $this->addSql('ALTER TABLE library_member DROP FOREIGN KEY FK_DB0662F3439DDD1E');
        $this->addSql('ALTER TABLE loan DROP FOREIGN KEY FK_C5D30D03A8752772');
        $this->addSql('ALTER TABLE loan DROP FOREIGN KEY FK_C5D30D037597D3FE');
        $this->addSql('ALTER TABLE loan DROP FOREIGN KEY FK_C5D30D03AD6F23F');
        $this->addSql('ALTER TABLE loan DROP FOREIGN KEY FK_C5D30D03E0950499');
        $this->addSql('ALTER TABLE penalty DROP FOREIGN KEY FK_AFE28FD87597D3FE');
        $this->addSql('ALTER TABLE penalty DROP FOREIGN KEY FK_AFE28FD8CE73868F');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C849557597D3FE');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C8495574281A5E');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C84955999F10EB');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C84955A2ED9FFD');
        $this->addSql('ALTER TABLE transfer DROP FOREIGN KEY FK_4034A3C0A8752772');
        $this->addSql('ALTER TABLE transfer DROP FOREIGN KEY FK_4034A3C070E3F5E9');
        $this->addSql('ALTER TABLE transfer DROP FOREIGN KEY FK_4034A3C078252BB3');
        $this->addSql('ALTER TABLE transfer DROP FOREIGN KEY FK_4034A3C0B83297E7');
        $this->addSql('DROP TABLE app_user');
        $this->addSql('DROP TABLE contribution');
        $this->addSql('DROP TABLE contributor');
        $this->addSql('DROP TABLE document_copy');
        $this->addSql('DROP TABLE edition');
        $this->addSql('DROP TABLE library_member');
        $this->addSql('DROP TABLE loan');
        $this->addSql('DROP TABLE membership_plan');
        $this->addSql('DROP TABLE penalty');
        $this->addSql('DROP TABLE reservation');
        $this->addSql('DROP TABLE site');
        $this->addSql('DROP TABLE transfer');
        $this->addSql('DROP TABLE work');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
