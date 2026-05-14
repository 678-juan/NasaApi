-- Base de datos del proyecto NASA Explorer
DROP DATABASE IF EXISTS `nasaapi`;
CREATE DATABASE `nasaapi` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `nasaapi`;

-- Tabla de usuarios
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de eventos / respuestas del mini-juego
CREATE TABLE `eventos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre_evento` VARCHAR(255) NOT NULL,
  `fecha` DATE NOT NULL,
  `usuario` VARCHAR(150) DEFAULT NULL,
  `user_id` INT DEFAULT NULL,
  `foto_url` TEXT DEFAULT NULL,
  `acierto` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_eventos_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de puntos por usuario (1 punto por respuesta correcta)
CREATE TABLE `puntos` (
  `user_id` INT PRIMARY KEY,
  `puntos` INT NOT NULL DEFAULT 0,
  CONSTRAINT `fk_puntos_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Datos de ejemplo
INSERT INTO `users` (`username`, `password`) VALUES
  ('alice', 'password1'),
  ('bob', 'password2'),
  ('carla', 'secret');

INSERT INTO `puntos` (`user_id`, `puntos`) VALUES
  (1, 0),
  (2, 0),
  (3, 0);

INSERT INTO `eventos` (`nombre_evento`, `fecha`, `usuario`, `user_id`, `foto_url`, `acierto`)
VALUES ('Imagen del día ejemplo', '2026-05-14', 'alice', 1, 'https://example.com/imagen-ejemplo.jpg', 1);
