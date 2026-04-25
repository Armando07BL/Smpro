-- phpMyAdmin SQL Dump
-- version 5.2.2
-- Estructura restructurada con tablas normalizadas
-- tipos_curso, niveles, curso_nivel

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Tabla: tipos_curso
--
CREATE TABLE `tipos_curso` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL COMMENT 'normal | por_nivel',
  `descripcion` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tipos_curso` (`id`, `nombre`, `descripcion`, `activo`) VALUES
(1, 'normal', 'Curso individual sin niveles', 1),
(2, 'por_nivel', 'Curso con niveles (Básico, Intermedio, Avanzado)', 1);

--
-- Tabla: niveles
--
CREATE TABLE `niveles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL COMMENT 'Básico, Intermedio, Avanzado',
  `orden` int(11) DEFAULT 1 COMMENT 'Orden de visualización',
  `activo` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `niveles` (`id`, `nombre`, `orden`, `activo`) VALUES
(1, 'Básico', 1, 1),
(2, 'Intermedio', 2, 1),
(3, 'Avanzado', 3, 1);

--
-- Tabla: cursos
--
CREATE TABLE `cursos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `id_tipo` int(11) DEFAULT 1 COMMENT 'FK a tipos_curso',
  `icono` varchar(50) DEFAULT NULL COMMENT 'Icono FontAwesome',
  `activo` tinyint(1) DEFAULT 1,
  `precio` decimal(10,2) DEFAULT NULL COMMENT 'Precio directo para curso normal',
  `stripe_link` varchar(500) DEFAULT NULL COMMENT 'Link de pago directo para curso normal',
  `fecha_creacion` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cursos` (`id`, `nombre`, `descripcion`, `id_tipo`, `icono`, `activo`, `precio`, `stripe_link`) VALUES
(1, 'La tecnología y mi ser', 'Descubre cómo la tecnología puede mejorar tu vida personal y profesional.', 1, 'fa-user-circle', 1, NULL, NULL),
(2, 'Tecnología Mobile en la vida cotidiana', 'Domina tu dispositivo móvil y aprovecha al máximo sus funcionalidades.', 1, 'fa-mobile-alt', 1, NULL, NULL),
(3, 'Seguridad digital para personas comunes', 'Protege tu información y navega seguro en internet.', 1, 'fa-shield-alt', 1, NULL, NULL),
(4, 'Primeros auxilios en TI para Godínez', 'Soluciona problemas técnicos comunes sin depender de nadie.', 1, 'fa-tools', 1, NULL, NULL),
(5, 'Ofimática con Copilot', 'Domina Word, Excel, PowerPoint y más con ayuda de Copilot.', 2, 'fa-laptop-code', 1, NULL, NULL);

--
-- Tabla: curso_nivel
--
CREATE TABLE `curso_nivel` (
  `id_curso` int(11) NOT NULL,
  `id_nivel` int(11) NOT NULL,
  `precio` decimal(10,2) NOT NULL COMMENT 'Precio por nivel',
  `stripe_link` varchar(500) NOT NULL COMMENT 'Link de pago por nivel',
  PRIMARY KEY (`id_curso`,`id_nivel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `curso_nivel` (`id_curso`, `id_nivel`, `precio`, `stripe_link`) VALUES
(5, 1, 1200.00, 'https://buy.stripe.com/5kQ7sKcqJ90D9sGcqw0x204'),
(5, 2, 1700.00, 'https://buy.stripe.com/9B63cu8at1ybfR4gGM0x205'),
(5, 3, 2200.00, 'https://buy.stripe.com/dRm8wOgGZekXeN0aio0x206');

--
-- Tabla: socios
--
CREATE TABLE `socios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `socios` (`id`, `nombre`, `activo`, `fecha_creacion`) VALUES
(1, 'SmPro', 1, '2026-04-15 07:32:36'),
(2, 'CaRHi', 1, '2026-04-15 07:32:36'),
(3, 'Ricardo Camarena', 0, '2026-04-15 07:32:36');

--
-- Tabla: socio_curso
--
CREATE TABLE `socio_curso` (
  `id_socio` int(11) NOT NULL,
  `id_curso` int(11) NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `stripe_link` varchar(500) NOT NULL,
  PRIMARY KEY (`id_socio`,`id_curso`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `socio_curso` (`id_socio`, `id_curso`, `precio`, `stripe_link`) VALUES
(1, 1, 700.00, 'https://buy.stripe.com/fZu28q3UdccPeN0fCI0x200'),
(1, 2, 700.00, 'https://buy.stripe.com/00w28q4Yh1yb0Wa9ek0x201'),
(1, 3, 700.00, 'https://buy.stripe.com/14A00i62l4Kn7ky0HO0x202'),
(1, 4, 900.00, 'https://buy.stripe.com/14AdR862la4H7kygGM0x203'),
(2, 1, 700.00, 'https://buy.stripe.com/fZu28q3UdccPeN0fCI0x200'),
(2, 2, 700.00, 'https://buy.stripe.com/00w28q4Yh1yb0Wa9ek0x201'),
(2, 3, 1000.00, 'https://buy.stripe.com/14A00i62l4Kn7ky0HO0x202'),
(2, 4, 900.00, 'https://buy.stripe.com/14AdR862la4H7kygGM0x203'),
(3, 1, 700.00, 'https://buy.stripe.com/fZu28q3UdccPeN0fCI0x200'),
(3, 2, 700.00, 'https://buy.stripe.com/00w28q4Yh1yb0Wa9ek0x201'),
(3, 3, 700.00, 'https://buy.stripe.com/14A00i62l4Kn7ky0HO0x202'),
(3, 4, 900.00, 'https://buy.stripe.com/14AdR862la4H7kygGM0x203');

--
-- Tabla: codigos
--
CREATE TABLE `codigos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(50) NOT NULL,
  `id_socio` int(11) NOT NULL,
  `id_curso` int(11) NOT NULL,
  `id_nivel` int(11) DEFAULT NULL,
  `precio_especial` decimal(10,2) DEFAULT NULL,
  `fecha_expiracion` datetime DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` timestamp NULL DEFAULT current_timestamp(),
  `stripe_link` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tabla: usuarios_admin
--
CREATE TABLE `usuarios_admin` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nombre` varchar(100) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `usuarios_admin` (`id`, `usuario`, `password_hash`, `nombre`, `activo`) VALUES
(1, 'Alukard', '$2y$10$C9NekXZa8/s2j0kSb0U6T.ND6vFwhNNnSNUtCPgmeN0lOy/aeSmFi', 'Armando', 1);

--
-- Índices y Foreign Keys
--
ALTER TABLE `cursos`
  ADD UNIQUE KEY `nombre` (`nombre`),
  ADD KEY `id_tipo` (`id_tipo`);

ALTER TABLE `tipos_curso`
  ADD UNIQUE KEY `nombre` (`nombre`);

ALTER TABLE `niveles`
  ADD KEY `orden` (`orden`);

ALTER TABLE `curso_nivel`
  ADD KEY `id_nivel` (`id_nivel`);

ALTER TABLE `socios`
  ADD UNIQUE KEY `nombre` (`nombre`);

ALTER TABLE `socio_curso`
  ADD KEY `id_curso` (`id_curso`);

ALTER TABLE `codigos`
  ADD UNIQUE KEY `codigo` (`codigo`),
  ADD KEY `id_socio` (`id_socio`),
  ADD KEY `id_curso` (`id_curso`),
  ADD KEY `id_nivel` (`id_nivel`);

ALTER TABLE `usuarios_admin`
  ADD UNIQUE KEY `usuario` (`usuario`);

ALTER TABLE `cursos`
  ADD CONSTRAINT `cursos_ibfk_1` FOREIGN KEY (`id_tipo`) REFERENCES `tipos_curso` (`id`);

ALTER TABLE `curso_nivel`
  ADD CONSTRAINT `cn_ibfk_1` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cn_ibfk_2` FOREIGN KEY (`id_nivel`) REFERENCES `niveles` (`id`);

ALTER TABLE `socio_curso`
  ADD CONSTRAINT `sc_ibfk_1` FOREIGN KEY (`id_socio`) REFERENCES `socios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sc_ibfk_2` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id`) ON DELETE CASCADE;

ALTER TABLE `codigos`
  ADD CONSTRAINT `cod_ibfk_1` FOREIGN KEY (`id_socio`) REFERENCES `socios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cod_ibfk_2` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cod_ibfk_3` FOREIGN KEY (`id_nivel`) REFERENCES `niveles` (`id`) ON DELETE SET NULL;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

