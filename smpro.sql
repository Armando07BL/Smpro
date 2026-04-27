-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1:3306
-- Tiempo de generación: 27-04-2026 a las 19:41:22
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
  `fecha_creacion` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `cursos`
--

INSERT INTO `cursos` (`id`, `nombre`, `descripcion`, `id_tipo`, `icono`, `activo`, `precio`, `stripe_link`, `fecha_creacion`) VALUES
(1, 'La tecnologia y mi ser', 'Descubre como la tecnologia puede mejorar tu vida personal y profesional.', 1, 'fa-user-circle', 1, 700.00, 'https://buy.stripe.com/fZu28q3UdccPeN0fCI0x200', '2026-04-25 14:14:14'),
(2, 'Tecnologia Mobile en la vida cotidiana', 'Domina tu dispositivo movil y aprovecha al maximo sus funcionalidades.', 1, 'fa-mobile-alt', 1, 700.00, 'https://buy.stripe.com/00w28q4Yh1yb0Wa9ek0x201', '2026-04-25 14:14:14'),
(3, 'Seguridad digital para personas comunes', 'Protege tu informacion y navega seguro en internet.', 1, 'fa-shield-alt', 1, 700.00, 'https://buy.stripe.com/14A00i62l4Kn7ky0HO0x202', '2026-04-25 14:14:14'),
(4, 'Primeros auxilios en TI para Godinez', 'Soluciona problemas tecnicos comunes sin depender de nadie.', 1, 'fa-tools', 1, 900.00, 'https://buy.stripe.com/14AdR862la4H7kygGM0x203', '2026-04-25 14:14:14'),
(5, 'Ofimatica con Copilot', 'Domina Word, Excel, PowerPoint y mas con ayuda de Copilot.', 2, 'fa-laptop-code', 1, NULL, NULL, '2026-04-25 14:14:14');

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
(5, 1, 1200.00, 'https://buy.stripe.com/5kQ7sKcqJ90D9sGcqw0x204'),
(5, 2, 1700.00, 'https://buy.stripe.com/9B63cu8at1ybfR4gGM0x205'),
(5, 3, 2200.00, 'https://buy.stripe.com/dRm8wOgGZekXeN0aio0x206');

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
  `event_date` date NOT NULL,
  `event_time` time NOT NULL,
  `modalidad` varchar(150) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `site_events`
--

INSERT INTO `site_events` (`id`, `event_type`, `title`, `event_date`, `event_time`, `modalidad`, `sort_order`, `active`, `created_at`, `updated_at`) VALUES
(7, 'masterclass', 'Master Class: Primeros auxilios en TI -ver 3', '2026-04-29', '19:00:00', 'Zoom en vivo', 1, 1, '2026-04-27 19:21:54', '2026-04-27 19:21:54');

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
(1, 'Master Class: Primeros auxilios en TI -ver 3', 'Descubre las herramientas esenciales para tu evolución digital. Una sesión especial completamente gratuita.', '2026-04-29', '19:00:00', '90 minutos', 'Zoom en vivo', 'https://us06web.zoom.us/j/85484884997?pwd=xn3oaycqnuONfpArU3mBRC1aHALzYy.1', '854 8488 4997', '302648', '2026-04-25 16:00:21');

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
  `password_hash` varchar(255) NOT NULL,
  `nombre` varchar(100) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios_admin`
--

INSERT INTO `usuarios_admin` (`id`, `usuario`, `password_hash`, `nombre`, `activo`) VALUES
(1, 'Alukard', '$2y$10$C9NekXZa8/s2j0kSb0U6T.ND6vFwhNNnSNUtCPgmeN0lOy/aeSmFi', 'Armando', 1);

--
-- Índices para tablas volcadas
--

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
-- Indices de la tabla `cursos`
--
ALTER TABLE `cursos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`),
  ADD KEY `id_tipo` (`id_tipo`);

--
-- Indices de la tabla `curso_nivel`
--
ALTER TABLE `curso_nivel`
  ADD PRIMARY KEY (`id_curso`,`id_nivel`),
  ADD KEY `id_nivel` (`id_nivel`);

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
  ADD PRIMARY KEY (`id`);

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
  ADD UNIQUE KEY `usuario` (`usuario`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `codigos`
--
ALTER TABLE `codigos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `cursos`
--
ALTER TABLE `cursos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `niveles`
--
ALTER TABLE `niveles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `site_events`
--
ALTER TABLE `site_events`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `codigos`
--
ALTER TABLE `codigos`
  ADD CONSTRAINT `cod_ibfk_1` FOREIGN KEY (`id_socio`) REFERENCES `socios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cod_ibfk_2` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cod_ibfk_3` FOREIGN KEY (`id_nivel`) REFERENCES `niveles` (`id`) ON DELETE SET NULL;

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
-- Filtros para la tabla `socio_curso`
--
ALTER TABLE `socio_curso`
  ADD CONSTRAINT `sc_ibfk_1` FOREIGN KEY (`id_socio`) REFERENCES `socios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sc_ibfk_2` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
