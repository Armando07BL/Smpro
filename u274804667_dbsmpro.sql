-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1:3306
-- Tiempo de generación: 18-05-2026 a las 04:27:07
-- Versión del servidor: 11.8.6-MariaDB-log
-- Versión de PHP: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `u274804667_dbsmpro`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `admin_roles`
--

CREATE TABLE `admin_roles` (
  `id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `can_manage_admins` tinyint(1) NOT NULL DEFAULT 0,
  `can_manage_settings` tinyint(1) NOT NULL DEFAULT 0,
  `can_delete_records` tinyint(1) NOT NULL DEFAULT 0,
  `can_manage_reports` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `admin_roles`
--

INSERT INTO `admin_roles` (`id`, `code`, `nombre`, `descripcion`, `can_manage_admins`, `can_manage_settings`, `can_delete_records`, `can_manage_reports`, `created_at`) VALUES
(1, 'principal', 'Administrador principal', 'Acceso total al sistema.', 1, 1, 1, 1, '2026-05-02 14:02:20'),
(2, 'secundario', 'Administrador secundario', 'Operacion con restricciones.', 0, 0, 0, 1, '2026-05-02 14:02:20');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `automation_runs`
--

CREATE TABLE `automation_runs` (
  `id` int(11) NOT NULL,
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
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `codigos`
--

CREATE TABLE `codigos` (
  `id` int(11) NOT NULL,
  `codigo` varchar(50) NOT NULL,
  `id_socio` int(11) NOT NULL,
  `id_curso` int(11) NOT NULL,
  `id_nivel` int(11) DEFAULT NULL,
  `precio_especial` decimal(10,2) DEFAULT NULL,
  `fecha_expiracion` datetime DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` timestamp NULL DEFAULT current_timestamp(),
  `stripe_link` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `course_registrations`
--

CREATE TABLE `course_registrations` (
  `id` int(11) NOT NULL,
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
  `certificate_file` varchar(500) DEFAULT NULL,
  `certificate_uploaded_at` datetime DEFAULT NULL,
  `certificate_sent_at` datetime DEFAULT NULL,
  `certificate_sent_by` int(11) DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cursos`
--

CREATE TABLE `cursos` (
  `id` int(11) NOT NULL,
  `nombre` varchar(200) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `id_tipo` int(11) DEFAULT 1 COMMENT 'FK a tipos_curso',
  `icono` varchar(50) DEFAULT NULL COMMENT 'Icono FontAwesome',
  `activo` tinyint(1) DEFAULT 1,
  `precio` decimal(10,2) DEFAULT NULL COMMENT 'Precio base del curso normal',
  `stripe_link` varchar(500) DEFAULT NULL COMMENT 'Link de pago del curso normal',
  `moodle_course_id` int(11) DEFAULT NULL,
  `fecha_creacion` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `cursos`
--

INSERT INTO `cursos` (`id`, `nombre`, `descripcion`, `id_tipo`, `icono`, `activo`, `precio`, `stripe_link`, `moodle_course_id`, `fecha_creacion`) VALUES
(1, 'La tecnologia y mi ser', 'Descubre como la tecnologia puede mejorar tu vida personal y profesional.', 1, 'fa-user-circle', 1, 900.00, 'https://buy.stripe.com/bJeeVc3Ud3GjawKfCI0x207', 5, '2026-04-25 14:14:14'),
(2, 'Tecnologia Mobile en la vida cotidiana', 'Domina tu dispositivo movil y aprovecha al maximo sus funcionalidades.', 1, 'fa-mobile-alt', 1, 900.00, 'https://buy.stripe.com/dRm14maiB90D20eduA0x209', 8, '2026-04-25 14:14:14'),
(3, 'Seguridad digital para personas comunes', 'Protege tu informacion y navega seguro en internet.', 1, 'fa-shield-alt', 1, 900.00, 'https://buy.stripe.com/cNi8wO8ata4HeN0gGM0x208', 7, '2026-04-25 14:14:14'),
(4, 'Primeros auxilios en TI para Godinez', 'Soluciona problemas tecnicos comunes sin depender de nadie.', 1, 'fa-tools', 1, 900.00, 'https://buy.stripe.com/14AdR862la4H7kygGM0x203', 6, '2026-04-25 14:14:14'),
(5, 'Ofimatica con Copilot', 'Domina Word, Excel, PowerPoint y mas con ayuda de Copilot.', 2, 'fa-laptop-code', 1, NULL, NULL, NULL, '2026-04-25 14:14:14');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `curso_nivel`
--

CREATE TABLE `curso_nivel` (
  `id_curso` int(11) NOT NULL,
  `id_nivel` int(11) NOT NULL,
  `precio` decimal(10,2) NOT NULL COMMENT 'Precio por nivel',
  `stripe_link` varchar(500) NOT NULL COMMENT 'Link de pago por nivel'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `curso_nivel`
--

INSERT INTO `curso_nivel` (`id_curso`, `id_nivel`, `precio`, `stripe_link`) VALUES
(5, 1, 900.00, 'https://buy.stripe.com/3cI3cucqJdgT34i0HO0x20a'),
(5, 2, 1700.00, 'https://buy.stripe.com/9B63cu8at1ybfR4gGM0x205'),
(5, 3, 2200.00, 'https://buy.stripe.com/dRm8wOgGZekXeN0aio0x206');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `email_dispatches`
--

CREATE TABLE `email_dispatches` (
  `id` int(11) NOT NULL,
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
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `event_reminder_logs`
--

CREATE TABLE `event_reminder_logs` (
  `id` int(11) NOT NULL,
  `registration_type` varchar(30) NOT NULL,
  `registration_id` int(11) NOT NULL,
  `reminder_type` varchar(30) NOT NULL,
  `event_id` int(10) UNSIGNED NOT NULL,
  `sent_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `masterclass_history`
--

CREATE TABLE `masterclass_history` (
  `id` int(11) NOT NULL,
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
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `masterclass_history`
--

INSERT INTO `masterclass_history` (`id`, `title`, `description`, `event_date`, `event_time`, `duration`, `modalidad`, `zoom_link`, `meeting_id`, `meeting_password`, `created_by`, `is_current`, `created_at`) VALUES
(3, 'Master Class: Primeros auxilios en TI -ver 4', 'Descubre las herramientas esenciales para tu evolución digital. Una sesión especial completamente gratuita.', '2026-05-27', '19:00:00', '90 minutos', 'Zoom en vivo', 'https://us06web.zoom.us/j/85484884997?pwd=xn3oaycqnuONfpArU3mBRC1aHALzYy.1', '854 8488 4997', '302648', 1, 1, '2026-05-02 19:00:49');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `masterclass_registrations`
--

CREATE TABLE `masterclass_registrations` (
  `id` int(11) NOT NULL,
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
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `masterclass_registrations`
--

INSERT INTO `masterclass_registrations` (`id`, `masterclass_history_id`, `nombre`, `correo`, `telefono`, `motivo`, `attended`, `attendance_marked_at`, `certificate_file`, `certificate_uploaded_at`, `certificate_sent_at`, `certificate_sent_by`, `admin_notes`, `created_at`, `updated_at`) VALUES
(1, 3, 'DOLORES HERNÁNDEZ ESCALERA', 'lolisbere@gmail.com', '5513075398', 'Quiero aprender', 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-05-02 19:04:37', '2026-05-02 19:04:37'),
(4, 3, 'Gabriela Aragón Villafuerte', 'gavillafuerte@gmail.com', '5527126217', 'No sabes no cuando podemos ocupar los primeros auxilios', 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-05-18 03:45:21', '2026-05-18 03:45:21');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `niveles`
--

CREATE TABLE `niveles` (
  `id` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL COMMENT 'Basico, Intermedio, Avanzado',
  `orden` int(11) DEFAULT 1 COMMENT 'Orden de visualizacion',
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `niveles`
--

INSERT INTO `niveles` (`id`, `nombre`, `orden`, `activo`) VALUES
(1, 'Basico', 1, 1),
(2, 'Intermedio', 2, 1),
(3, 'Avanzado', 3, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `site_events`
--

CREATE TABLE `site_events` (
  `id` int(10) UNSIGNED NOT NULL,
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `site_events`
--

INSERT INTO `site_events` (`id`, `event_type`, `title`, `course_id`, `level_id`, `event_date`, `event_time`, `modalidad`, `zoom_link`, `meeting_id`, `meeting_password`, `total_duration_hours`, `section_count`, `hours_per_section`, `schedule_distribution`, `internal_notes`, `sort_order`, `active`, `created_at`, `updated_at`) VALUES
(9, 'masterclass', 'Master Class: Primeros auxilios en TI -ver 4', NULL, NULL, '2026-05-27', '19:00:00', 'Zoom en vivo', 'https://us06web.zoom.us/j/85484884997?pwd=xn3oaycqnuONfpArU3mBRC1aHALzYy.1', '854 8488 4997', '302648', NULL, NULL, NULL, NULL, NULL, 0, 1, '2026-05-02 19:00:49', '2026-05-02 19:00:49');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `site_masterclass`
--

CREATE TABLE `site_masterclass` (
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `site_masterclass`
--

INSERT INTO `site_masterclass` (`id`, `title`, `description`, `event_date`, `event_time`, `duration`, `modalidad`, `zoom_link`, `meeting_id`, `meeting_password`, `updated_at`) VALUES
(1, 'Master Class: Primeros auxilios en TI -ver 4', 'Descubre las herramientas esenciales para tu evolución digital. Una sesión especial completamente gratuita.', '2026-05-27', '19:00:00', '90 minutos', 'Zoom en vivo', 'https://us06web.zoom.us/j/85484884997?pwd=xn3oaycqnuONfpArU3mBRC1aHALzYy.1', '854 8488 4997', '302648', '2026-05-02 19:00:48');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `socios`
--

CREATE TABLE `socios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `socios`
--

INSERT INTO `socios` (`id`, `nombre`, `activo`, `fecha_creacion`) VALUES
(1, 'SmPro', 1, '2026-04-15 07:32:36'),
(2, 'CaRHi', 1, '2026-04-15 07:32:36'),
(3, 'Ricardo Camarena', 0, '2026-04-15 07:32:36');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `socio_curso`
--

CREATE TABLE `socio_curso` (
  `id_socio` int(11) NOT NULL,
  `id_curso` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `socio_curso`
--

INSERT INTO `socio_curso` (`id_socio`, `id_curso`) VALUES
(1, 1),
(2, 1),
(3, 1),
(1, 2),
(2, 2),
(3, 2),
(1, 3),
(2, 3),
(3, 3),
(1, 4),
(2, 4),
(3, 4),
(1, 5),
(2, 5);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipos_curso`
--

CREATE TABLE `tipos_curso` (
  `id` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL COMMENT 'normal | por_nivel',
  `descripcion` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tipos_curso`
--

INSERT INTO `tipos_curso` (`id`, `nombre`, `descripcion`, `activo`) VALUES
(1, 'normal', 'Curso individual sin niveles', 1),
(2, 'por_nivel', 'Curso con niveles (Basico, Intermedio, Avanzado)', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios_admin`
--

CREATE TABLE `usuarios_admin` (
  `id` int(11) NOT NULL,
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
  `last_login_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios_admin`
--

INSERT INTO `usuarios_admin` (`id`, `usuario`, `correo`, `password_hash`, `nombre`, `role_id`, `activo`, `can_manage_admins`, `can_manage_settings`, `can_delete_records`, `can_manage_reports`, `avatar_url`, `is_blocked`, `password_reset_token`, `password_reset_expires_at`, `security_alert_token`, `security_alert_expires_at`, `created_at`, `updated_at`, `last_login_at`) VALUES
(1, 'Alukard', 'alukard6841@gmail.com', '$2y$10$C9NekXZa8/s2j0kSb0U6T.ND6vFwhNNnSNUtCPgmeN0lOy/aeSmFi', 'Armando', 1, 1, 1, 1, 1, 1, '/img/admin_avatars/admin_avatar_1779075861_d788df444ca4.jpg', 0, NULL, NULL, '2f492c9232339427c953f0001cd64a70409f26fdc65a5c6c', '2026-05-18 21:44:21', '2026-05-02 14:02:20', '2026-05-18 03:44:21', '2026-05-18 03:37:04');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `admin_roles`
--
ALTER TABLE `admin_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_admin_roles_code` (`code`);

--
-- Indices de la tabla `automation_runs`
--
ALTER TABLE `automation_runs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_automation_runs_started` (`started_at`),
  ADD KEY `idx_automation_runs_source` (`run_source`),
  ADD KEY `idx_automation_runs_admin` (`triggered_by_admin_id`);

--
-- Indices de la tabla `codigos`
--
ALTER TABLE `codigos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo` (`codigo`),
  ADD KEY `id_socio` (`id_socio`),
  ADD KEY `id_curso` (`id_curso`),
  ADD KEY `id_nivel` (`id_nivel`);

--
-- Indices de la tabla `course_registrations`
--
ALTER TABLE `course_registrations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_course_reg_course` (`course_id`),
  ADD KEY `idx_course_reg_level` (`level_id`),
  ADD KEY `idx_course_reg_event` (`event_id`),
  ADD KEY `idx_course_reg_confirmation_sent_by` (`confirmation_sent_by`),
  ADD KEY `idx_course_reg_certificate_sent_by` (`certificate_sent_by`),
  ADD KEY `idx_course_regs_moodle_user_id` (`moodle_user_id`);

--
-- Indices de la tabla `cursos`
--
ALTER TABLE `cursos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`),
  ADD KEY `id_tipo` (`id_tipo`),
  ADD KEY `idx_cursos_moodle_course_id` (`moodle_course_id`);

--
-- Indices de la tabla `curso_nivel`
--
ALTER TABLE `curso_nivel`
  ADD PRIMARY KEY (`id_curso`,`id_nivel`),
  ADD KEY `id_nivel` (`id_nivel`);

--
-- Indices de la tabla `email_dispatches`
--
ALTER TABLE `email_dispatches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_email_dispatch_dedupe` (`dedupe_key`),
  ADD KEY `idx_email_dispatch_status` (`status`,`next_attempt_at`),
  ADD KEY `idx_email_dispatch_event` (`event_id`),
  ADD KEY `idx_email_dispatch_related` (`related_type`,`related_id`),
  ADD KEY `idx_email_dispatch_created_by_admin` (`created_by_admin_id`);

--
-- Indices de la tabla `event_reminder_logs`
--
ALTER TABLE `event_reminder_logs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_reminder_once` (`registration_type`,`registration_id`,`reminder_type`,`event_id`),
  ADD KEY `idx_event_reminder_event` (`event_id`);

--
-- Indices de la tabla `masterclass_history`
--
ALTER TABLE `masterclass_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_masterclass_current` (`is_current`),
  ADD KEY `idx_masterclass_created_by` (`created_by`);

--
-- Indices de la tabla `masterclass_registrations`
--
ALTER TABLE `masterclass_registrations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_master_reg_history` (`masterclass_history_id`),
  ADD KEY `idx_master_reg_attended` (`attended`),
  ADD KEY `idx_master_reg_certificate_sent_by` (`certificate_sent_by`);

--
-- Indices de la tabla `niveles`
--
ALTER TABLE `niveles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `orden` (`orden`);

--
-- Indices de la tabla `site_events`
--
ALTER TABLE `site_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_site_events_course` (`course_id`,`level_id`,`event_date`),
  ADD KEY `idx_site_events_level` (`level_id`);

--
-- Indices de la tabla `site_masterclass`
--
ALTER TABLE `site_masterclass`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `socios`
--
ALTER TABLE `socios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `socio_curso`
--
ALTER TABLE `socio_curso`
  ADD PRIMARY KEY (`id_socio`,`id_curso`),
  ADD KEY `id_curso` (`id_curso`);

--
-- Indices de la tabla `tipos_curso`
--
ALTER TABLE `tipos_curso`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `usuarios_admin`
--
ALTER TABLE `usuarios_admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `usuario` (`usuario`),
  ADD KEY `idx_usuarios_admin_role` (`role_id`),
  ADD KEY `idx_usuarios_admin_correo` (`correo`),
  ADD KEY `idx_usuarios_admin_password_reset_token` (`password_reset_token`),
  ADD KEY `idx_usuarios_admin_security_alert_token` (`security_alert_token`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `admin_roles`
--
ALTER TABLE `admin_roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1893;

--
-- AUTO_INCREMENT de la tabla `automation_runs`
--
ALTER TABLE `automation_runs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `codigos`
--
ALTER TABLE `codigos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `course_registrations`
--
ALTER TABLE `course_registrations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cursos`
--
ALTER TABLE `cursos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `email_dispatches`
--
ALTER TABLE `email_dispatches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `event_reminder_logs`
--
ALTER TABLE `event_reminder_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `masterclass_history`
--
ALTER TABLE `masterclass_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `masterclass_registrations`
--
ALTER TABLE `masterclass_registrations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `niveles`
--
ALTER TABLE `niveles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `site_events`
--
ALTER TABLE `site_events`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `socios`
--
ALTER TABLE `socios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `tipos_curso`
--
ALTER TABLE `tipos_curso`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `usuarios_admin`
--
ALTER TABLE `usuarios_admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `automation_runs`
--
ALTER TABLE `automation_runs`
  ADD CONSTRAINT `fk_automation_runs_admin` FOREIGN KEY (`triggered_by_admin_id`) REFERENCES `usuarios_admin` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `codigos`
--
ALTER TABLE `codigos`
  ADD CONSTRAINT `cod_ibfk_1` FOREIGN KEY (`id_socio`) REFERENCES `socios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cod_ibfk_2` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cod_ibfk_3` FOREIGN KEY (`id_nivel`) REFERENCES `niveles` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `course_registrations`
--
ALTER TABLE `course_registrations`
  ADD CONSTRAINT `fk_course_registrations_certificate_by` FOREIGN KEY (`certificate_sent_by`) REFERENCES `usuarios_admin` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_course_registrations_confirmation_by` FOREIGN KEY (`confirmation_sent_by`) REFERENCES `usuarios_admin` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_course_registrations_course` FOREIGN KEY (`course_id`) REFERENCES `cursos` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_course_registrations_event` FOREIGN KEY (`event_id`) REFERENCES `site_events` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_course_registrations_level` FOREIGN KEY (`level_id`) REFERENCES `niveles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `cursos`
--
ALTER TABLE `cursos`
  ADD CONSTRAINT `cursos_ibfk_1` FOREIGN KEY (`id_tipo`) REFERENCES `tipos_curso` (`id`);

--
-- Filtros para la tabla `curso_nivel`
--
ALTER TABLE `curso_nivel`
  ADD CONSTRAINT `cn_ibfk_1` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cn_ibfk_2` FOREIGN KEY (`id_nivel`) REFERENCES `niveles` (`id`);

--
-- Filtros para la tabla `email_dispatches`
--
ALTER TABLE `email_dispatches`
  ADD CONSTRAINT `fk_email_dispatches_created_by_admin` FOREIGN KEY (`created_by_admin_id`) REFERENCES `usuarios_admin` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_email_dispatches_event` FOREIGN KEY (`event_id`) REFERENCES `site_events` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `event_reminder_logs`
--
ALTER TABLE `event_reminder_logs`
  ADD CONSTRAINT `fk_event_reminder_logs_event` FOREIGN KEY (`event_id`) REFERENCES `site_events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `masterclass_history`
--
ALTER TABLE `masterclass_history`
  ADD CONSTRAINT `fk_masterclass_history_created_by` FOREIGN KEY (`created_by`) REFERENCES `usuarios_admin` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `masterclass_registrations`
--
ALTER TABLE `masterclass_registrations`
  ADD CONSTRAINT `fk_masterclass_registrations_history` FOREIGN KEY (`masterclass_history_id`) REFERENCES `masterclass_history` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_masterclass_registrations_sent_by` FOREIGN KEY (`certificate_sent_by`) REFERENCES `usuarios_admin` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `site_events`
--
ALTER TABLE `site_events`
  ADD CONSTRAINT `fk_site_events_course` FOREIGN KEY (`course_id`) REFERENCES `cursos` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_site_events_level` FOREIGN KEY (`level_id`) REFERENCES `niveles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `socio_curso`
--
ALTER TABLE `socio_curso`
  ADD CONSTRAINT `sc_ibfk_1` FOREIGN KEY (`id_socio`) REFERENCES `socios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sc_ibfk_2` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `usuarios_admin`
--
ALTER TABLE `usuarios_admin`
  ADD CONSTRAINT `fk_usuarios_admin_role` FOREIGN KEY (`role_id`) REFERENCES `admin_roles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
