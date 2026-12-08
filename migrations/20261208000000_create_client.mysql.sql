-- MySQL migration: client table (Rano & Jiro Pro)
CREATE TABLE IF NOT EXISTS `client` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_user` INT UNSIGNED NOT NULL,
    `nom` VARCHAR(255) NOT NULL,
    `prenom` VARCHAR(255) NOT NULL,
    `adresse` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `telephone` VARCHAR(32) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`id_user`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `uq_client_email` (`email`),
    UNIQUE KEY `uq_client_telephone` (`telephone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
