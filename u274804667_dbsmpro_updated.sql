-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1:3306
-- Tiempo de generación: 18-05-2026 a las 04:27:07 (ACTUALIZADO)
-- Versión del servidor: 11.8.6-MariaDB-log
-- Versión de PHP: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- SELECCIONAR LA BASE DE DATOS
USE `u274804667_dbsmpro`;

-- DESHABILITAR VERIFICACIÓN DE CLAVES FORÁNEAS TEMPORALMENTE
SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------

--
-- Tablas sin dependencias externas (se crean primero)
--

-- Tabla: tipos_curso
CREATE TABLE IF NOT EXISTS `tipos_curso` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL COMMENT 'normal | por_nivel',
  `descripcion` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `tipos_curso` (`id`, `nombre`, `descripcion`, `activo`) VALUES
(1, 'normal', 'Curso individual sin niveles', 1),
(2, 'por_nivel', 'Curso con niveles (Basico, Intermedio, Avanzado)', 1);

-- Tabla: niveles
CREATE TABLE IF NOT EXISTS `niveles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL COMMENT 'Basico, Intermedio, Avanzado',
  `orden` int(11) DEFAULT 1 COMMENT 'Orden de visualizacion',
  `activo` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `orden` (`orden`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `niveles` (`id`, `nombre`, `orden`, `activo`) VALUES
(1, 'Basico', 1, 1),
(2, 'Intermedio', 2, 1),
(3, 'Avanzado', 3, 1);

-- Tabla: socios
CREATE TABLE IF NOT EXISTS `socios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `socios` (`id`, `nombre`, `activo`, `fecha_creacion`) VALUES
(1, 'SmPro', 1, '2026-04-15 07:32:36'),
(2, 'CaRHi', 1, '2026-04-15 07:32:36'),
(3, 'Ricardo Camarena', 0, '2026-04-15 07:32:36');

-- Tabla: admin_roles
CREATE TABLE IF NOT EXISTS `admin_roles` (
  `id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `can_manage_admins` tinyint(1) NOT NULL DEFAULT 0,
  `can_manage_settings` tinyint(1) NOT NULL DEFAULT 0,
  `can_delete_records` tinyint(1) NOT NULL DEFAULT 0,
  `can_manage_reports` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_roles_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `admin_roles` (`id`, `code`, `nombre`, `descripcion`, `can_manage_admins`, `can_manage_settings`, `can_delete_records`, `can_manage_reports`, `created_at`) VALUES
(1, 'principal', 'Administrador principal', 'Acceso total al sistema.', 1, 1, 1, 1, '2026-05-02 14:02:20'),
(2, 'secundario', 'Administrador secundario', 'Operacion con restricciones.', 0, 0, 0, 1, '2026-05-02 14:02:20');

-- Tabla: cursos (depende de tipos_curso)
CREATE TABLE IF NOT EXISTS `cursos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `id_tipo` int(11) DEFAULT 1 COMMENT 'FK a tipos_curso',
  `icono` varchar(50) DEFAULT NULL COMMENT 'Icono FontAwesome (DEPRECATED - usar imagen_archivo)',
  `imagen_archivo` varchar(255) DEFAULT NULL COMMENT 'Nombre del archivo de imagen del curso',
  `imagen_url` varchar(500) DEFAULT NULL COMMENT 'URL de la imagen subida',
  `activo` tinyint(1) DEFAULT 1,
  `precio` decimal(10,2) DEFAULT NULL COMMENT 'Precio base del curso normal',
  `stripe_link` varchar(500) DEFAULT NULL COMMENT 'Link de pago del curso normal',
  `moodle_course_id` int(11) DEFAULT NULL,
  `fecha_creacion` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`),
  KEY `id_tipo` (`id_tipo`),
  KEY `idx_cursos_moodle_course_id` (`moodle_course_id`),
  CONSTRAINT `cursos_ibfk_1` FOREIGN KEY (`id_tipo`) REFERENCES `tipos_curso` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `cursos` (`id`, `nombre`, `descripcion`, `id_tipo`, `icono`, `imagen_archivo`, `imagen_url`, `activo`, `precio`, `stripe_link`, `moodle_course_id`, `fecha_creacion`) VALUES
(1, 'La tecnologia y mi ser', 'Descubre como la tecnologia puede mejorar tu vida personal y profesional.', 1, 'fa-user-circle', NULL, NULL, 1, 900.00, 'https://buy.stripe.com/bJeeVc3Ud3GjawKfCI0x207', 5, '2026-04-25 14:14:14'),
(2, 'Tecnologia Mobile en la vida cotidiana', 'Domina tu dispositivo movil y aprovecha al maximo sus funcionalidades.', 1, 'fa-mobile-alt', NULL, NULL, 1, 900.00, 'https://buy.stripe.com/dRm14maiB90D20eduA0x209', 8, '2026-04-25 14:14:14'),
(3, 'Seguridad digital para personas comunes', 'Protege tu informacion y navega seguro en internet.', 1, 'fa-shield-alt', NULL, NULL, 1, 900.00, 'https://buy.stripe.com/cNi8wO8ata4HeN0gGM0x208', 7, '2026-04-25 14:14:14'),
(4, 'Primeros auxilios en TI para Godinez', 'Soluciona problemas tecnicos comunes sin depender de nadie.', 1, 'fa-tools', NULL, NULL, 1, 900.00, 'https://buy.stripe.com/14AdR862la4H7kygGM0x203', 6, '2026-04-25 14:14:14'),
(5, 'Ofimatica con Copilot', 'Domina Word, Excel, PowerPoint y mas con ayuda de Copilot.', 2, 'fa-laptop-code', NULL, NULL, 1, NULL, NULL, NULL, '2026-04-25 14:14:14');

-- Tabla: curso_nivel (depende de cursos y niveles)
CREATE TABLE IF NOT EXISTS `curso_nivel` (
  `id_curso` int(11) NOT NULL,
  `id_nivel` int(11) NOT NULL,
  `precio` decimal(10,2) NOT NULL COMMENT 'Precio por nivel',
  `stripe_link` varchar(500) NOT NULL COMMENT 'Link de pago por nivel',
  `moodle_course_id` int(11) DEFAULT NULL COMMENT 'ID único del curso en Moodle para este nivel',
  PRIMARY KEY (`id_curso`,`id_nivel`),
  KEY `id_nivel` (`id_nivel`),
  KEY `idx_curso_nivel_moodle_course_id` (`moodle_course_id`),
  CONSTRAINT `cn_ibfk_1` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cn_ibfk_2` FOREIGN KEY (`id_nivel`) REFERENCES `niveles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `curso_nivel` (`id_curso`, `id_nivel`, `precio`, `stripe_link`, `moodle_course_id`) VALUES
(5, 1, 900.00, 'https://buy.stripe.com/3cI3cucqJdgT34i0HO0x20a', NULL),
(5, 2, 1700.00, 'https://buy.stripe.com/9B63cu8at1ybfR4gGM0x205', NULL),
(5, 3, 2200.00, 'https://buy.stripe.com/dRm8wOgGZekXeN0aio0x206', NULL);

-- Tabla: socio_curso (depende de socios y cursos)
CREATE TABLE IF NOT EXISTS `socio_curso` (
  `id_socio` int(11) NOT NULL,
  `id_curso` int(11) NOT NULL,
  PRIMARY KEY (`id_socio`,`id_curso`),
  KEY `id_curso` (`id_curso`),
  CONSTRAINT `sc_ibfk_1` FOREIGN KEY (`id_socio`) REFERENCES `socios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sc_ibfk_2` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `socio_curso` (`id_socio`, `id_curso`) VALUES
(1, 1), (2, 1), (3, 1),
(1, 2), (2, 2), (3, 2),
(1, 3), (2, 3), (3, 3),
(1, 4), (2, 4), (3, 4),
(1, 5), (2, 5);

-- Tabla: usuarios_admin (depende de admin_roles)
CREATE TABLE IF NOT EXISTS `usuarios_admin` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario` varchar(50) NOT NULL,
  `correo` varchar(190) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nombre` varchar(100) DEFAULT NULL,
  `role_id` int(11) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `can_manage_admins` tinyint(1) NOT NULL DEFAULT 0,
  `can_manage_settings` tinyint(1) NOT NULL DEFAULT 0,
  `can_delete_records` tinyint(1) NOT NULL DEFAULT 0,
  `can_manage_reports` tinyint(1) NOT NULL DEFAULT 0,
  `avatar_url` varchar(500) DEFAULT NULL,
  `is_blocked` tinyint(1) NOT NULL DEFAULT 0,
  `password_reset_token` varchar(255) DEFAULT NULL,
  `password_reset_expires_at` datetime DEFAULT NULL,
  `security_alert_token` varchar(255) DEFAULT NULL,
  `security_alert_expires_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_login_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario` (`usuario`),
  KEY `idx_usuarios_admin_role` (`role_id`),
  KEY `idx_usuarios_admin_correo` (`correo`),
  KEY `idx_usuarios_admin_password_reset_token` (`password_reset_token`),
  KEY `idx_usuarios_admin_security_alert_token` (`security_alert_token`),
  CONSTRAINT `fk_usuarios_admin_role` FOREIGN KEY (`role_id`) REFERENCES `admin_roles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `usuarios_admin` (`id`, `usuario`, `correo`, `password_hash`, `nombre`, `role_id`, `activo`, `can_manage_admins`, `can_manage_settings`, `can_delete_records`, `can_manage_reports`, `avatar_url`, `is_blocked`, `password_reset_token`, `password_reset_expires_at`, `security_alert_token`, `security_alert_expires_at`, `created_at`, `updated_at`, `last_login_at`) VALUES
(1, 'Alukard', 'alukard6841@gmail.com', '$2y$10$C9NekXZa8/s2j0kSb0U6T.ND6vFwhNNnSNUtCPgmeN0lOy/aeSmFi', 'Armando', 1, 1, 1, 1, 1, 1, '/img/admin_avatars/admin_avatar_1779075861_d788df444ca4.jpg', 0, NULL, NULL, '2f492c9232339427c953f0001cd64a70409f26fdc65a5c6c', '2026-05-18 21:44:21', '2026-05-02 14:02:20', '2026-05-18 03:44:21', '2026-05-18 03:37:04');

-- --------------------------------------------------------
-- Ahora las tablas que dependen de usuarios_admin
-- --------------------------------------------------------

-- Tabla: automation_runs (depende de usuarios_admin)
CREATE TABLE IF NOT EXISTS `automation_runs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `run_source` varchar(30) NOT NULL,
  `triggered_by_admin_id` int(11) DEFAULT NULL,
  `confirmations_queued` int(11) NOT NULL DEFAULT 0,
  `reminders_queued` int(11) NOT NULL DEFAULT 0,
  `dispatched_processed` int(11) NOT NULL DEFAULT 0,
  `dispatched_sent` int(11) NOT NULL DEFAULT 0,
  `dispatched_failed` int(11) NOT NULL DEFAULT 0,
  `pending_after_run` int(11) NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  `started_at` datetime NOT NULL,
  `finished_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_automation_runs_started` (`started_at`),
  KEY `idx_automation_runs_source` (`run_source`),
  KEY `idx_automation_runs_admin` (`triggered_by_admin_id`),
  CONSTRAINT `fk_automation_runs_admin` FOREIGN KEY (`triggered_by_admin_id`) REFERENCES `usuarios_admin` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: codigos (depende de socios, cursos, niveles)
CREATE TABLE IF NOT EXISTS `codigos` (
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
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `id_socio` (`id_socio`),
  KEY `id_curso` (`id_curso`),
  KEY `id_nivel` (`id_nivel`),
  CONSTRAINT `cod_ibfk_1` FOREIGN KEY (`id_socio`) REFERENCES `socios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cod_ibfk_2` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cod_ibfk_3` FOREIGN KEY (`id_nivel`) REFERENCES `niveles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: site_events (depende de cursos, niveles)
CREATE TABLE IF NOT EXISTS `site_events` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_type` varchar(50) NOT NULL DEFAULT 'evento',
  `title` varchar(255) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `level_id` int(11) DEFAULT NULL,
  `event_date` date NOT NULL,
  `event_time` time NOT NULL,
  `modalidad` varchar(150) DEFAULT NULL,
  `zoom_link` varchar(500) DEFAULT NULL,
  `meeting_id` varchar(100) DEFAULT NULL,
  `meeting_password` varchar(100) DEFAULT NULL,
  `total_duration_hours` decimal(10,2) DEFAULT NULL,
  `section_count` int(11) DEFAULT NULL,
  `hours_per_section` decimal(10,2) DEFAULT NULL,
  `schedule_distribution` text DEFAULT NULL,
  `internal_notes` text DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_site_events_course` (`course_id`,`level_id`,`event_date`),
  KEY `idx_site_events_level` (`level_id`),
  CONSTRAINT `fk_site_events_course` FOREIGN KEY (`course_id`) REFERENCES `cursos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_site_events_level` FOREIGN KEY (`level_id`) REFERENCES `niveles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `site_events` (`id`, `event_type`, `title`, `course_id`, `level_id`, `event_date`, `event_time`, `modalidad`, `zoom_link`, `meeting_id`, `meeting_password`, `total_duration_hours`, `section_count`, `hours_per_section`, `schedule_distribution`, `internal_notes`, `sort_order`, `active`, `created_at`, `updated_at`) VALUES
(9, 'masterclass', 'Master Class: Primeros auxilios en TI -ver 4', NULL, NULL, '2026-05-27', '19:00:00', 'Zoom en vivo', 'https://us06web.zoom.us/j/85484884997?pwd=xn3oaycqnuONfpArU3mBRC1aHALzYy.1', '854 8488 4997', '302648', NULL, NULL, NULL, NULL, NULL, 0, 1, '2026-05-02 19:00:49', '2026-05-02 19:00:49');

-- Tabla: course_registrations (depende de cursos, niveles, site_events, usuarios_admin)
CREATE TABLE IF NOT EXISTS `course_registrations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_id` int(11) NOT NULL,
  `level_id` int(11) DEFAULT NULL,
  `event_id` int(10) UNSIGNED DEFAULT NULL,
  `nombre` varchar(150) NOT NULL,
  `correo` varchar(190) NOT NULL,
  `telefono` varchar(50) DEFAULT NULL,
  `socio_comercial` varchar(150) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `monto` decimal(10,2) DEFAULT NULL,
  `payment_confirmed` tinyint(1) NOT NULL DEFAULT 0,
  `payment_confirmed_at` datetime DEFAULT NULL,
  `attended` tinyint(1) NOT NULL DEFAULT 0,
  `attendance_marked_at` datetime DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `registration_source` varchar(50) NOT NULL DEFAULT 'web_checkout',
  `confirmation_sent_at` datetime DEFAULT NULL,
  `confirmation_sent_by` int(11) DEFAULT NULL,
  `moodle_user_id` int(11) DEFAULT NULL,
  `moodle_course_id` int(11) DEFAULT NULL,
  `certificate_file` varchar(500) DEFAULT NULL,
  `certificate_uploaded_at` datetime DEFAULT NULL,
  `certificate_sent_at` datetime DEFAULT NULL,
  `certificate_sent_by` int(11) DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_course_reg_course` (`course_id`),
  KEY `idx_course_reg_level` (`level_id`),
  KEY `idx_course_reg_event` (`event_id`),
  KEY `idx_course_reg_confirmation_sent_by` (`confirmation_sent_by`),
  KEY `idx_course_reg_certificate_sent_by` (`certificate_sent_by`),
  KEY `idx_course_regs_moodle_user_id` (`moodle_user_id`),
  KEY `idx_course_regs_moodle_course_id` (`moodle_course_id`),
  CONSTRAINT `fk_course_registrations_certificate_by` FOREIGN KEY (`certificate_sent_by`) REFERENCES `usuarios_admin` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_course_registrations_confirmation_by` FOREIGN KEY (`confirmation_sent_by`) REFERENCES `usuarios_admin` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_course_registrations_course` FOREIGN KEY (`course_id`) REFERENCES `cursos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_course_registrations_event` FOREIGN KEY (`event_id`) REFERENCES `site_events` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_course_registrations_level` FOREIGN KEY (`level_id`) REFERENCES `niveles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: email_dispatches (depende de site_events, usuarios_admin)
CREATE TABLE IF NOT EXISTS `email_dispatches` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `dedupe_key` varchar(190) DEFAULT NULL,
  `origin` varchar(30) NOT NULL DEFAULT 'automation',
  `template_code` varchar(60) NOT NULL,
  `recipient_email` varchar(190) NOT NULL,
  `recipient_name` varchar(150) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `body_html` longtext NOT NULL,
  `reply_to` varchar(190) DEFAULT NULL,
  `attachments_json` longtext DEFAULT NULL,
  `metadata_json` longtext DEFAULT NULL,
  `related_type` varchar(30) DEFAULT NULL,
  `related_id` int(11) DEFAULT NULL,
  `event_id` int(10) UNSIGNED DEFAULT NULL,
  `created_by_admin_id` int(11) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `attempt_count` int(11) NOT NULL DEFAULT 0,
  `max_attempts` int(11) NOT NULL DEFAULT 3,
  `next_attempt_at` datetime DEFAULT NULL,
  `last_attempt_at` datetime DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `last_error` text DEFAULT NULL,
  `transport_debug` longtext DEFAULT NULL,
  `runner_source` varchar(30) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_email_dispatch_dedupe` (`dedupe_key`),
  KEY `idx_email_dispatch_status` (`status`,`next_attempt_at`),
  KEY `idx_email_dispatch_event` (`event_id`),
  KEY `idx_email_dispatch_related` (`related_type`,`related_id`),
  KEY `idx_email_dispatch_created_by_admin` (`created_by_admin_id`),
  CONSTRAINT `fk_email_dispatches_created_by_admin` FOREIGN KEY (`created_by_admin_id`) REFERENCES `usuarios_admin` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_email_dispatches_event` FOREIGN KEY (`event_id`) REFERENCES `site_events` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: event_reminder_logs (depende de site_events)
CREATE TABLE IF NOT EXISTS `event_reminder_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `registration_type` varchar(30) NOT NULL,
  `registration_id` int(11) NOT NULL,
  `reminder_type` varchar(30) NOT NULL,
  `event_id` int(10) UNSIGNED NOT NULL,
  `sent_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reminder_once` (`registration_type`,`registration_id`,`reminder_type`,`event_id`),
  KEY `idx_event_reminder_event` (`event_id`),
  CONSTRAINT `fk_event_reminder_logs_event` FOREIGN KEY (`event_id`) REFERENCES `site_events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: masterclass_history (depende de usuarios_admin)
CREATE TABLE IF NOT EXISTS `masterclass_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `event_date` date DEFAULT NULL,
  `event_time` time DEFAULT NULL,
  `duration` varchar(100) DEFAULT NULL,
  `modalidad` varchar(150) DEFAULT NULL,
  `zoom_link` varchar(500) DEFAULT NULL,
  `meeting_id` varchar(100) DEFAULT NULL,
  `meeting_password` varchar(100) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_masterclass_current` (`is_current`),
  KEY `idx_masterclass_created_by` (`created_by`),
  CONSTRAINT `fk_masterclass_history_created_by` FOREIGN KEY (`created_by`) REFERENCES `usuarios_admin` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `masterclass_history` (`id`, `title`, `description`, `event_date`, `event_time`, `duration`, `modalidad`, `zoom_link`, `meeting_id`, `meeting_password`, `created_by`, `is_current`, `created_at`) VALUES
(3, 'Master Class: Primeros auxilios en TI -ver 4', 'Descubre las herramientas esenciales para tu evolución digital. Una sesión especial completamente gratuita.', '2026-05-27', '19:00:00', '90 minutos', 'Zoom en vivo', 'https://us06web.zoom.us/j/85484884997?pwd=xn3oaycqnuONfpArU3mBRC1aHALzYy.1', '854 8488 4997', '302648', 1, 1, '2026-05-02 19:00:49');

-- Tabla: masterclass_registrations (depende de masterclass_history, usuarios_admin)
CREATE TABLE IF NOT EXISTS `masterclass_registrations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `masterclass_history_id` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `correo` varchar(190) NOT NULL,
  `telefono` varchar(50) NOT NULL,
  `motivo` text DEFAULT NULL,
  `attended` tinyint(1) NOT NULL DEFAULT 0,
  `attendance_marked_at` datetime DEFAULT NULL,
  `certificate_file` varchar(500) DEFAULT NULL,
  `certificate_uploaded_at` datetime DEFAULT NULL,
  `certificate_sent_at` datetime DEFAULT NULL,
  `certificate_sent_by` int(11) DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_master_reg_history` (`masterclass_history_id`),
  KEY `idx_master_reg_attended` (`attended`),
  KEY `idx_master_reg_certificate_sent_by` (`certificate_sent_by`),
  CONSTRAINT `fk_masterclass_registrations_history` FOREIGN KEY (`masterclass_history_id`) REFERENCES `masterclass_history` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_masterclass_registrations_sent_by` FOREIGN KEY (`certificate_sent_by`) REFERENCES `usuarios_admin` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `masterclass_registrations` (`id`, `masterclass_history_id`, `nombre`, `correo`, `telefono`, `motivo`, `attended`, `attendance_marked_at`, `certificate_file`, `certificate_uploaded_at`, `certificate_sent_at`, `certificate_sent_by`, `admin_notes`, `created_at`, `updated_at`) VALUES
(1, 3, 'DOLORES HERNÁNDEZ ESCALERA', 'lolisbere@gmail.com', '5513075398', 'Quiero aprender', 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-05-02 19:04:37', '2026-05-02 19:04:37'),
(4, 3, 'Gabriela Aragón Villafuerte', 'gavillafuerte@gmail.com', '5527126217', 'No sabes no cuando podemos ocupar los primeros auxilios', 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-05-18 03:45:21', '2026-05-18 03:45:21');

-- Tabla: site_masterclass (no tiene FK)
CREATE TABLE IF NOT EXISTS `site_masterclass` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `event_date` date DEFAULT NULL,
  `event_time` time DEFAULT NULL,
  `duration` varchar(100) DEFAULT NULL,
  `modalidad` varchar(150) DEFAULT NULL,
  `zoom_link` varchar(500) DEFAULT NULL,
  `meeting_id` varchar(100) DEFAULT NULL,
  `meeting_password` varchar(100) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `site_masterclass` (`id`, `title`, `description`, `event_date`, `event_time`, `duration`, `modalidad`, `zoom_link`, `meeting_id`, `meeting_password`, `updated_at`) VALUES
(1, 'Master Class: Primeros auxilios en TI -ver 4', 'Descubre las herramientas esenciales para tu evolución digital. Una sesión especial completamente gratuita.', '2026-05-27', '19:00:00', '90 minutos', 'Zoom en vivo', 'https://us06web.zoom.us/j/85484884997?pwd=xn3oaycqnuONfpArU3mBRC1aHALzYy.1', '854 8488 4997', '302648', '2026-05-02 19:00:48');

-- REACTIVAR VERIFICACIÓN DE CLAVES FORÁNEAS
SET FOREIGN_KEY_CHECKS = 1;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;