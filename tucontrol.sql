-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: db:3306
-- Tiempo de generación: 13-12-2026 a las 03:51:03
-- Versión del servidor: 8.4.13
-- Versión de PHP: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `tucontrol`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `accounts`
--

CREATE TABLE `accounts` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `name` varchar(70) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kind` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `opening_cents` bigint UNSIGNED NOT NULL DEFAULT '0',
  `credit_limit_cents` bigint UNSIGNED DEFAULT NULL,
  `closing_day` tinyint UNSIGNED DEFAULT NULL,
  `due_day` tinyint UNSIGNED DEFAULT NULL,
  `is_savings` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `accounts`
--

INSERT INTO `accounts` (`id`, `user_id`, `name`, `kind`, `created_at`, `updated_at`, `opening_cents`, `credit_limit_cents`, `closing_day`, `due_day`, `is_savings`) VALUES
(1, 1, 'Efectivo', 'cash', '2026-11-08 21:03:47', '2026-11-08 22:17:00', 0, NULL, NULL, NULL, 1),
(2, 1, 'ahorros banrural', 'bank', '2026-11-08 21:46:28', '2026-11-09 20:26:16', 25000000, NULL, NULL, NULL, 1),
(5, 2, 'Efectivo', 'cash', '2026-11-15 11:20:53', '2026-11-15 11:20:53', 0, NULL, NULL, NULL, 0),
(6, 1, 'Tarjeta Atlantida Black', 'card', '2026-11-15 11:35:50', '2026-11-15 11:35:50', 500000, 12500000, 9, 30, 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `assistant_exchanges`
--

CREATE TABLE `assistant_exchanges` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `message` varchar(1000) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reply` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `draft` json DEFAULT NULL,
  `status` varchar(16) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `assistant_exchanges`
--

INSERT INTO `assistant_exchanges` (`id`, `user_id`, `message`, `reply`, `draft`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 'hola cómo estás quiero saber cuánto dinero tengo mis tarjeta de banco en cuenta de banco', 'Hola. Cuéntame qué pagaste o recibiste, o pregúntame cuánto llevas gastado.', NULL, NULL, '2026-11-30 21:58:14', '2026-11-30 21:58:14'),
(2, 1, 'fíjate que le paguen quinientos mentiras al barbero', 'Puedo consultar gastos, ingresos, transferencias y saldo en efectivo. Prueba con «¿Cuánto gasté en enero?», «¿Qué transferencias hice hoy?» o «¿Cuánto tengo en efectivo?».', NULL, NULL, '2026-11-30 21:58:44', '2026-11-30 21:58:44'),
(3, 1, 'cuánto tengo en efectivo', 'Tu saldo actual en efectivo según tus registros es L 3,800.00.\n• Efectivo · L 3,800.00', NULL, NULL, '2026-11-30 21:59:13', '2026-11-30 21:59:13'),
(4, 1, 'davis debo tome esta leyendo la base de datos', 'Puedo consultar gastos, ingresos, transferencias y saldo en efectivo. Prueba con «¿Cuánto gasté en enero?», «¿Qué transferencias hice hoy?» o «¿Cuánto tengo en efectivo?».', NULL, NULL, '2026-11-30 21:59:43', '2026-11-30 21:59:43'),
(5, 1, '¿Qué pagos pendientes tengo?', 'Pagos pendientes en tu agenda:\n• internet de la casa · L 800.00 · 10/11/2026 (vencido)\n• Tarjeta Atlantida Black · deuda registrada L 5,000.00 · próxima fecha de pago 30/11/2026', NULL, NULL, '2026-11-30 21:59:53', '2026-11-30 21:59:53'),
(6, 1, '¿Cuánto gasté ayer?', 'No encontré gastos registrados para 29/11/2026.', NULL, NULL, '2026-11-30 22:19:26', '2026-11-30 22:19:26'),
(7, 1, '¿Qué pagos pendientes tengo?', 'Pagos pendientes en tu agenda:\n• internet de la casa · L 800.00 · 10/11/2026 (vencido)\n• Tarjeta Atlantida Black · deuda registrada L 5,000.00 · próxima fecha de pago 30/11/2026', NULL, NULL, '2026-11-30 22:19:29', '2026-11-30 22:19:29'),
(8, 1, '¿Cuánto tengo en efectivo?', 'Tu saldo actual en efectivo según tus registros es L 3,800.00.\n• Efectivo · L 3,800.00', NULL, NULL, '2026-11-30 22:19:48', '2026-11-30 22:19:48'),
(9, 1, '¿Cuánto tengo en efectivo?', 'Tu saldo actual en efectivo según tus registros es L 3,800.00.\n• Efectivo · L 3,800.00', NULL, NULL, '2026-11-30 22:19:50', '2026-11-30 22:19:50'),
(10, 1, 'gaste 500 hoy', '¿Qué cuenta usaste? ¿Pagaste en efectivo, por transferencia o con tarjeta?', NULL, NULL, '2026-12-02 21:05:03', '2026-12-02 21:05:03'),
(11, 1, 'efectivo', '¿En qué categoría lo ponemos? Tienes Alimentación, Estudios, Otros gastos, Transporte y Vivienda.', NULL, NULL, '2026-12-02 21:05:22', '2026-12-02 21:05:22'),
(12, 1, 'hola gaste quinientos de empire hoy', '¿En qué categoría lo ponemos? Tienes Alimentación, Estudios, Otros gastos, Transporte y Vivienda.', NULL, NULL, '2026-12-02 21:05:40', '2026-12-02 21:05:40'),
(13, 1, 'pongamos en otro castos', '¿En qué categoría lo ponemos? Tienes Alimentación, Estudios, Otros gastos, Transporte y Vivienda.', NULL, NULL, '2026-12-02 21:06:08', '2026-12-02 21:06:08'),
(14, 1, 'en otro', '¿En qué categoría lo ponemos? Tienes Alimentación, Estudios, Otros gastos, Transporte y Vivienda.', NULL, NULL, '2026-12-02 21:06:32', '2026-12-02 21:06:32'),
(15, 1, 'en otros gastos', 'Revisa los movimientos y confirma para guardarlos:\nGasto · L 500.00 · Efectivo · Otros gastos · 2026-12-02 · gaste 500 hoy', '[{\"note\": \"gaste 500 hoy\", \"type\": \"expense\", \"account_id\": 1, \"category_id\": 7, \"occurred_on\": \"2026-12-02\", \"amount_cents\": 50000}]', 'confirmed', '2026-12-02 21:06:48', '2026-12-02 21:07:11'),
(16, 1, 'hola cómo estás', 'Hola, estoy bien, gracias por preguntar. ¿Cómo estás tú?', NULL, NULL, '2026-12-02 21:25:43', '2026-12-02 21:25:43'),
(17, 1, 'te quinientos le en piedras', 'Lo siento, pero no puedo ayudar con eso.', NULL, NULL, '2026-12-02 21:25:59', '2026-12-02 21:25:59'),
(18, 1, 'si irte que hoy gaste con quinientos en', 'Entiendo, tienes que pagar 500 le piedras. ¿Cómo puedo asistirte con eso?', NULL, NULL, '2026-12-02 21:26:29', '2026-12-02 21:26:29'),
(19, 1, '500 limpiras hoy.', 'Para anotarlo bien, ¿ese dinero salió de tu cuenta o lo recibiste? Puedes decir, por ejemplo, «fue un gasto en efectivo».', NULL, NULL, '2026-12-02 21:49:02', '2026-12-02 21:49:02'),
(20, 1, 'hola gasté quinientos de empiras hoy', '¿Qué cuenta usaste? ¿Pagaste en efectivo, por transferencia o con tarjeta?', NULL, NULL, '2026-12-02 21:49:16', '2026-12-02 21:49:16'),
(21, 1, 'Gaste en efectivo.', '¿En qué categoría lo ponemos? Tienes Alimentación, Estudios, Otros gastos, Transporte y Vivienda.', NULL, NULL, '2026-12-02 21:49:39', '2026-12-02 21:49:39'),
(22, 1, 'Vivienda.', 'Revisa los movimientos y confirma para guardarlos:\nGasto · L 500.00 · Efectivo · Vivienda · 2026-12-02 · hola gasté quinientos de empiras hoy', '[{\"note\": \"hola gasté quinientos de empiras hoy\", \"type\": \"expense\", \"account_id\": 1, \"category_id\": 5, \"occurred_on\": \"2026-12-02\", \"amount_cents\": 50000}]', 'confirmed', '2026-12-02 21:49:59', '2026-12-02 21:55:59'),
(23, 1, 'Muéstrame mis últimos movimientos', 'Estos son los registros más recientes:\n02/12/2026 · Vivienda · L 500.00 · Efectivo\n02/12/2026 · Otros gastos · L 500.00 · Efectivo\n30/11/2026 · Alimentación · L 2,500.00 · Efectivo\n09/11/2026 · Vivienda · L 200.00 · Efectivo\n08/11/2026 · Transporte · L 5,000.00 · Efectivo', NULL, NULL, '2026-12-03 21:41:27', '2026-12-03 21:41:27'),
(24, 1, 'quiero registrar un gasto de 500 de empiras.', '¿Qué cuenta usaste? ¿Pagaste en efectivo, por transferencia o con tarjeta?', NULL, NULL, '2026-12-03 21:56:58', '2026-12-03 21:56:58'),
(25, 1, 'y caste en una tarjeta de crédito.', '¿Cuál tarjeta de crédito utilizaste? Tienes Tarjeta Atlantida Black.', NULL, NULL, '2026-12-03 21:57:20', '2026-12-03 21:57:20'),
(26, 1, 'Y si no te metas, planta y avalaca.', 'Entendido. ¿Cuál es el monto del gasto?', NULL, NULL, '2026-12-03 21:58:14', '2026-12-03 21:58:14'),
(27, 1, 'Hola.', 'Hola! ¿Cómo puedo asistirte hoy?', NULL, NULL, '2026-12-03 22:09:14', '2026-12-03 22:09:14'),
(28, 1, 'Ya te quiero revisitar un ingreso de 5.000 euros.', 'Para anotarlo bien, ¿ese dinero salió de tu cuenta o lo recibiste? Puedes decir, por ejemplo, «fue un gasto en efectivo».', NULL, NULL, '2026-12-03 22:09:38', '2026-12-03 22:09:38'),
(29, 1, 'No, fue un ingreso.', '¿De cuánto fue el movimiento en lempiras?', NULL, NULL, '2026-12-03 22:09:58', '2026-12-03 22:09:58'),
(30, 1, '5 mil', '¿En qué cuenta recibiste el ingreso? Tienes ahorros banrural y Efectivo.', NULL, NULL, '2026-12-03 22:10:12', '2026-12-03 22:10:12'),
(31, 1, 'efectivo.', '¿Cuándo fue? Puedes decir hoy, ayer o la fecha completa.', NULL, NULL, '2026-12-03 22:10:27', '2026-12-03 22:10:27'),
(32, 1, 'Pues ayer.', '¿En qué categoría lo ponemos? Tienes Otros ingresos y Salario.', NULL, NULL, '2026-12-03 22:10:44', '2026-12-03 22:10:44'),
(33, 1, 'otros ingresos.', 'Revisa los movimientos y confirma para guardarlos:\nIngreso · L 5.00 · Efectivo · Otros ingresos · 2026-12-02 · Recibí: Ya te quiero revisitar un ingreso de 5.000 euros. No, fue un ingreso.', '[{\"note\": \"Recibí: Ya te quiero revisitar un ingreso de 5.000 euros. No, fue un ingreso.\", \"type\": \"income\", \"account_id\": 1, \"category_id\": 2, \"occurred_on\": \"2026-12-02\", \"amount_cents\": 500}]', 'pending', '2026-12-03 22:11:01', '2026-12-03 22:11:01'),
(34, 1, 'gasté 500 de empiras hoy', '¿Qué cuenta usaste? ¿Pagaste en efectivo, por transferencia o con tarjeta?', NULL, NULL, '2026-12-05 16:29:54', '2026-12-05 16:29:54'),
(35, 1, 'en efectivo.', '¿En qué categoría lo ponemos? Tienes Alimentación, Estudios, Otros gastos, Transporte y Vivienda.', NULL, NULL, '2026-12-05 16:30:11', '2026-12-05 16:30:11'),
(36, 1, 'en otros gastos.', '¿Para qué pagaste L 500.00? Dime el concepto que quieres guardar. Por ejemplo, «combustible para ir a clases».', NULL, NULL, '2026-12-05 16:30:28', '2026-12-05 16:30:28'),
(37, 1, 'Churros.', 'Moneda: lempiras (HNL). Revisa cada concepto y confirma para guardar:\nGasto · L 500.00 · Efectivo · Otros gastos · 2026-12-05 · Churros.', '[{\"note\": \"Churros.\", \"type\": \"expense\", \"account_id\": 1, \"category_id\": 7, \"occurred_on\": \"2026-12-05\", \"amount_cents\": 50000}]', 'confirmed', '2026-12-05 16:30:50', '2026-12-05 16:31:07'),
(38, 1, '¡Agaron!', '¿Qué categoría se ajusta a la cantidad gastada? Por ejemplo, \"Transporte\", \"Vivienda\" o \"Otros gastos\".', NULL, NULL, '2026-12-05 16:31:49', '2026-12-05 16:31:49'),
(39, 1, 'Bueno, como es...', '¿Qué categoría se ajusta a la cantidad gastada? Por ejemplo, \"Transporte\", \"Vivienda\" o \"Otros gastos\".', NULL, NULL, '2026-12-05 22:15:23', '2026-12-05 22:15:23'),
(40, 1, 'hoy gaste 500 lempiras', '¿Qué cuenta usaste? ¿Pagaste en efectivo, por transferencia o con tarjeta?', NULL, NULL, '2026-12-06 11:46:02', '2026-12-06 11:46:02'),
(41, 1, 'en efectivo', '¿En qué categoría lo ponemos? Tienes Alimentación, Estudios, Otros gastos, Transporte y Vivienda.', NULL, NULL, '2026-12-06 11:46:30', '2026-12-06 11:46:30'),
(42, 1, 'alimentacion', '¿Para qué pagaste L 500.00? Dime el concepto que quieres guardar. Por ejemplo, «combustible para ir a clases».', NULL, NULL, '2026-12-06 11:46:47', '2026-12-06 11:46:47'),
(43, 1, 'carnitas el gordo', 'Moneda: lempiras (HNL). Revisa cada concepto y confirma para guardar:\nGasto · L 500.00 · Efectivo · Alimentación · 2026-12-06 · carnitas el gordo', '[{\"note\": \"carnitas el gordo\", \"type\": \"expense\", \"account_id\": 1, \"category_id\": 3, \"occurred_on\": \"2026-12-06\", \"amount_cents\": 50000}]', 'confirmed', '2026-12-06 11:48:21', '2026-12-06 11:48:26'),
(44, 1, 'Hola, hoy tuvimos un gasto de 5.000 empiras en el supermer\ncado.', 'Para anotarlo bien, ¿ese dinero salió de tu cuenta o lo recibiste? Puedes decir, por ejemplo, «fue un gasto en efectivo».', NULL, NULL, '2026-12-12 21:01:43', '2026-12-12 21:01:43'),
(45, 1, 'fue un gasto en la tarjeta de crédito.', '¿Cuál tarjeta de crédito utilizaste? Tienes Tarjeta Atlantida Black.', NULL, NULL, '2026-12-12 21:02:03', '2026-12-12 21:02:03'),
(46, 1, 'Si fue en las Lanti habla, en las Lanti de Abac.', 'Entendido. ¿Cómo te llaman en las Lanti de Abac? Por ejemplo, \"Tarjeta Atlantida Black\".', NULL, NULL, '2026-12-12 21:02:48', '2026-12-12 21:02:48'),
(47, 1, 'Voy a la planta abac.', '¿Cuál tarjeta de crédito utilizaste? Tienes Tarjeta Atlantida Black.', NULL, NULL, '2026-12-12 21:03:43', '2026-12-12 21:03:43'),
(48, 1, 'Atlantía Black.', '¿En qué categoría lo ponemos? Tienes Alimentación, Estudios, Otros gastos, Transporte y Vivienda.', NULL, NULL, '2026-12-12 21:03:57', '2026-12-12 21:03:57'),
(49, 1, 'alimentación.', '¿Para qué pagaste L 5,000.00? Dime el concepto que quieres guardar. Por ejemplo, «combustible para ir a clases».', NULL, NULL, '2026-12-12 21:04:14', '2026-12-12 21:04:14'),
(50, 1, 'Supermercado.', 'Moneda: lempiras (HNL). Revisa cada concepto y confirma para guardar:\nGasto · L 5,000.00 · Tarjeta Atlantida Black · Alimentación · 2026-12-12 · Supermercado.', '[{\"note\": \"Supermercado.\", \"type\": \"expense\", \"account_id\": 6, \"category_id\": 3, \"occurred_on\": \"2026-12-12\", \"amount_cents\": 500000}]', 'confirmed', '2026-12-12 21:04:32', '2026-12-12 21:04:51'),
(51, 1, 'La quería decirte que hoy gasté 3000 limpiras en una compra\n de unos tenis, un cloud.', '¿Qué cuenta usaste? ¿Pagaste en efectivo, por transferencia o con tarjeta?', NULL, NULL, '2026-12-12 21:21:49', '2026-12-12 21:21:49'),
(52, 1, 'en el efecto.', '¿Qué cuenta usaste? ¿Pagaste en efectivo, por transferencia o con tarjeta?', NULL, NULL, '2026-12-12 21:22:04', '2026-12-12 21:22:04'),
(53, 1, 'en efectivo.', '¿En qué categoría lo ponemos? Tienes Alimentación, Estudios, Otros gastos, Transporte y Vivienda.', NULL, NULL, '2026-12-12 21:22:18', '2026-12-12 21:22:18'),
(54, 1, 'Otro gastos.', '¿En qué categoría lo ponemos? Tienes Alimentación, Estudios, Otros gastos, Transporte y Vivienda.', NULL, NULL, '2026-12-12 21:22:34', '2026-12-12 21:22:34'),
(55, 1, 'otros gastos.', '¿Para qué pagaste L 3,000.00? Dime el concepto que quieres guardar. Por ejemplo, «combustible para ir a clases».', NULL, NULL, '2026-12-12 21:22:51', '2026-12-12 21:22:51'),
(56, 1, 'Tenéis, compré tenéis.', 'Moneda: lempiras (HNL). Revisa cada concepto y confirma para guardar:\nGasto · L 3,000.00 · Efectivo · Otros gastos · 2026-12-12 · Tenéis, compré tenéis.', '[{\"note\": \"Tenéis, compré tenéis.\", \"type\": \"expense\", \"account_id\": 1, \"category_id\": 7, \"occurred_on\": \"2026-12-12\", \"amount_cents\": 300000}]', 'pending', '2026-12-12 21:23:12', '2026-12-12 21:23:12'),
(57, 1, 'me gustaría modificar el concepto, solo poner compretenis.', 'Entendido. ¿Deseas modificar el concepto de este gasto?', NULL, NULL, '2026-12-12 21:24:02', '2026-12-12 21:24:02'),
(58, 1, 'Sí.', 'Entonces, ¿cómo desearías que se refiera en la factura? Por ejemplo, \"compre tenéis\" o \"compre tenéis en la tienda XYZ\".', NULL, NULL, '2026-12-12 21:24:34', '2026-12-12 21:24:34'),
(59, 1, 'Compre tenis.', '¿De cuánto fue el movimiento en lempiras?', NULL, NULL, '2026-12-12 21:24:52', '2026-12-12 21:24:52'),
(60, 1, '3 mil.', '¿Qué cuenta usaste? ¿Pagaste en efectivo, por transferencia o con tarjeta?', NULL, NULL, '2026-12-12 21:25:05', '2026-12-12 21:25:05'),
(61, 1, 'en efectivo.', '¿Cuándo fue? Puedes decir hoy, ayer o la fecha completa.', NULL, NULL, '2026-12-12 21:25:28', '2026-12-12 21:25:28'),
(62, 1, 'Ayer!', '¿En qué categoría lo ponemos? Tienes Alimentación, Estudios, Otros gastos, Transporte y Vivienda.', NULL, NULL, '2026-12-12 21:25:46', '2026-12-12 21:25:46'),
(63, 1, 'otros gastos.', '¿Para qué pagaste L 3,000.00? Dime el concepto que quieres guardar. Por ejemplo, «combustible para ir a clases».', NULL, NULL, '2026-12-12 21:26:03', '2026-12-12 21:26:03'),
(64, 1, 'compré unos tenis.', 'Moneda: lempiras (HNL). Revisa cada concepto y confirma para guardar:\nGasto · L 3,000.00 · Efectivo · Otros gastos · 2026-12-11 · compré unos tenis.', '[{\"note\": \"compré unos tenis.\", \"type\": \"expense\", \"account_id\": 1, \"category_id\": 7, \"occurred_on\": \"2026-12-11\", \"amount_cents\": 300000}]', 'confirmed', '2026-12-12 21:26:24', '2026-12-12 21:26:30'),
(65, 1, 'Hola, ayer fíjate que se me olvidó registraron gasto de\n 3000 empiras.', 'Para anotarlo bien, ¿ese dinero salió de tu cuenta o lo recibiste? Puedes decir, por ejemplo, «fue un gasto en efectivo».', NULL, NULL, '2026-12-12 21:40:26', '2026-12-12 21:40:26'),
(66, 1, 'fue un gasto en la tarjeta de crédito.', '¿Cuál tarjeta de crédito utilizaste? Tienes Tarjeta Atlantida Black.', NULL, NULL, '2026-12-12 21:40:47', '2026-12-12 21:40:47'),
(67, 1, '¡Bien!', '¿Cuál tarjeta de crédito utilizaste? Tienes Tarjeta Atlantida Black.', NULL, NULL, '2026-12-12 21:41:03', '2026-12-12 21:41:03'),
(68, 1, '¡Atlanti, have luck!', '¿Cuál tarjeta de crédito utilizaste? Tienes Tarjeta Atlantida Black.', NULL, NULL, '2026-12-12 21:41:18', '2026-12-12 21:41:18'),
(69, 1, 'Atlantía Black.', '¿En qué categoría lo ponemos? Tienes Alimentación, Estudios, Otros gastos, Transporte y Vivienda.', NULL, NULL, '2026-12-12 21:41:33', '2026-12-12 21:41:33'),
(70, 1, 'alimentación.', '¿Para qué pagaste L 3,000.00? Dime el concepto que quieres guardar. Por ejemplo, «combustible para ir a clases».', NULL, NULL, '2026-12-12 21:41:53', '2026-12-12 21:41:53'),
(71, 1, 'Salida con mi novio.', 'Moneda: lempiras (HNL). Revisa cada concepto y confirma para guardar:\nGasto · L 3,000.00 · Tarjeta Atlantida Black · Alimentación · 2026-12-11 · Salida con mi novio.', '[{\"note\": \"Salida con mi novio.\", \"type\": \"expense\", \"account_id\": 6, \"category_id\": 3, \"occurred_on\": \"2026-12-11\", \"amount_cents\": 300000}]', 'confirmed', '2026-12-12 21:42:15', '2026-12-12 21:47:54');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `budgets`
--

CREATE TABLE `budgets` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `category_id` bigint UNSIGNED NOT NULL,
  `type` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'expense',
  `month` date NOT NULL,
  `limit_cents` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `budgets`
--

INSERT INTO `budgets` (`id`, `user_id`, `category_id`, `type`, `month`, `limit_cents`, `created_at`, `updated_at`) VALUES
(1, 1, 6, 'expense', '2026-11-01', 550000, '2026-11-08 21:44:15', '2026-11-08 21:44:15');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categories`
--

CREATE TABLE `categories` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `name` varchar(70) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `categories`
--

INSERT INTO `categories` (`id`, `user_id`, `name`, `type`, `created_at`, `updated_at`) VALUES
(1, 1, 'Salario', 'income', '2026-11-08 21:03:47', '2026-11-08 21:03:47'),
(2, 1, 'Otros ingresos', 'income', '2026-11-08 21:03:47', '2026-11-08 21:03:47'),
(3, 1, 'Alimentación', 'expense', '2026-11-08 21:03:47', '2026-11-08 21:03:47'),
(4, 1, 'Transporte', 'expense', '2026-11-08 21:03:47', '2026-11-08 21:03:47'),
(5, 1, 'Vivienda', 'expense', '2026-11-08 21:03:47', '2026-11-08 21:03:47'),
(6, 1, 'Estudios', 'expense', '2026-11-08 21:03:47', '2026-11-08 21:03:47'),
(7, 1, 'Otros gastos', 'expense', '2026-11-08 21:03:47', '2026-11-08 21:03:47'),
(9, 2, 'Salario', 'income', '2026-11-15 11:20:53', '2026-11-15 11:20:53'),
(10, 2, 'Otros ingresos', 'income', '2026-11-15 11:20:53', '2026-11-15 11:20:53'),
(11, 2, 'Alimentación', 'expense', '2026-11-15 11:20:53', '2026-11-15 11:20:53'),
(12, 2, 'Transporte', 'expense', '2026-11-15 11:20:53', '2026-11-15 11:20:53'),
(13, 2, 'Vivienda', 'expense', '2026-11-15 11:20:53', '2026-11-15 11:20:53'),
(14, 2, 'Estudios', 'expense', '2026-11-15 11:20:53', '2026-11-15 11:20:53'),
(15, 2, 'Otros gastos', 'expense', '2026-11-15 11:20:53', '2026-11-15 11:20:53');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `fixed_expenses`
--

CREATE TABLE `fixed_expenses` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `name` varchar(90) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount_cents` bigint UNSIGNED NOT NULL,
  `due_on` date NOT NULL,
  `monthly_day` tinyint UNSIGNED DEFAULT NULL,
  `remind_days` tinyint UNSIGNED NOT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `fixed_expenses`
--

INSERT INTO `fixed_expenses` (`id`, `user_id`, `name`, `amount_cents`, `due_on`, `monthly_day`, `remind_days`, `completed_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'internet de la casa', 80000, '2027-01-10', 10, 10, NULL, '2026-11-08 22:20:53', '2026-12-02 21:00:58');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `migrations`
--

CREATE TABLE `migrations` (
  `id` int UNSIGNED NOT NULL,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '2026_01_01_000001_create_users', 1),
(2, '2026_01_01_000002_create_ledger', 1),
(3, '2026_01_01_000003_expand_finance', 2),
(4, '2026_01_01_000004_add_savings_and_payment_reviews', 3),
(5, '2026_01_01_000005_add_fixed_expenses', 4),
(6, '2026_01_01_000006_create_password_reset_tokens', 5),
(7, '2026_01_01_000007_add_movement_history', 6),
(8, '2026_01_01_000008_create_assistant_exchanges', 7);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `movements`
--

CREATE TABLE `movements` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `account_id` bigint UNSIGNED NOT NULL,
  `category_id` bigint UNSIGNED NOT NULL,
  `type` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount_cents` bigint UNSIGNED NOT NULL,
  `occurred_on` date NOT NULL,
  `note` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `movements`
--

INSERT INTO `movements` (`id`, `user_id`, `account_id`, `category_id`, `type`, `amount_cents`, `occurred_on`, `note`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 1, 1, 'income', 1500000, '2026-11-08', 'salario', '2026-11-08 21:04:50', '2026-11-08 21:04:50', NULL),
(2, 1, 1, 6, 'expense', 250000, '2026-11-08', 'universidad', '2026-11-08 21:45:02', '2026-11-08 21:45:02', NULL),
(3, 1, 1, 4, 'expense', 500000, '2026-11-08', 'gaste 5000 en una gasolinera', '2026-11-08 22:46:33', '2026-11-08 22:46:33', NULL),
(4, 1, 1, 5, 'expense', 20000, '2026-11-09', 'pago de chapeador', '2026-11-09 20:13:42', '2026-11-09 20:13:42', NULL),
(7, 1, 1, 3, 'expense', 250000, '2026-11-30', 'gaste dos mil quinientos lempiras en un restaurante o y treinta de noviembre del dos mil veintiséis', '2026-11-30 21:26:54', '2026-11-30 21:26:54', NULL),
(8, 1, 1, 7, 'expense', 50000, '2026-12-02', 'gaste 500 hoy', '2026-12-02 21:07:11', '2026-12-02 21:07:11', NULL),
(9, 1, 1, 5, 'expense', 50000, '2026-12-02', 'hola gasté quinientos de empiras hoy', '2026-12-02 21:55:59', '2026-12-02 21:55:59', NULL),
(10, 1, 1, 7, 'expense', 50000, '2026-12-05', 'Churros.', '2026-12-05 16:31:07', '2026-12-05 16:31:07', NULL),
(11, 1, 1, 3, 'expense', 50000, '2026-12-06', 'carnitas el gordo', '2026-12-06 11:48:26', '2026-12-06 11:48:26', NULL),
(12, 1, 6, 3, 'expense', 500000, '2026-12-12', 'Supermercado.', '2026-12-12 21:04:51', '2026-12-12 21:04:51', NULL),
(13, 1, 1, 7, 'expense', 300000, '2026-12-11', 'compré unos tenis.', '2026-12-12 21:26:30', '2026-12-12 21:26:30', NULL),
(14, 1, 6, 3, 'expense', 300000, '2026-12-11', 'Salida con mi novio.', '2026-12-12 21:47:54', '2026-12-12 21:47:54', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `movement_changes`
--

CREATE TABLE `movement_changes` (
  `id` bigint UNSIGNED NOT NULL,
  `movement_id` bigint UNSIGNED NOT NULL,
  `action` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `previous` json DEFAULT NULL,
  `current` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `transfers`
--

CREATE TABLE `transfers` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `source_id` bigint UNSIGNED NOT NULL,
  `destination_id` bigint UNSIGNED NOT NULL,
  `amount_cents` bigint UNSIGNED NOT NULL,
  `occurred_on` date NOT NULL,
  `note` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `confirmation_id` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `card_payment_kind` varchar(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `transfers`
--

INSERT INTO `transfers` (`id`, `user_id`, `source_id`, `destination_id`, `amount_cents`, `occurred_on`, `note`, `created_at`, `updated_at`, `confirmation_id`, `card_payment_kind`) VALUES
(2, 1, 1, 2, 100000, '2026-11-09', 'ahorro porque me los puedo comer', '2026-11-09 20:46:19', '2026-11-09 20:46:19', NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'member',
  `theme` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'light',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `large_expense_cents` bigint UNSIGNED NOT NULL DEFAULT '100000',
  `monthly_savings_cents` bigint UNSIGNED NOT NULL DEFAULT '0',
  `savings_reminder_month` varchar(7) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `theme`, `remember_token`, `created_at`, `updated_at`, `large_expense_cents`, `monthly_savings_cents`, `savings_reminder_month`) VALUES
(1, 'Ruben Umanzor', 'ruben.umanzor6@gmail.com', '$2y$12$Io2bfZaO6TrbCXpLapdqleiIcTjyvSqFOuh5cFvjH142.xGHKUiV2', 'member', 'light', NULL, '2026-11-08 21:03:47', '2026-12-05 22:14:32', 100000, 800000, '2026-12'),
(2, 'Fernando Deras', 'fff@gmail.com', '$2y$12$g9qEuiaOAu3O6wbuvr8bbuVptrtFj7ivQsDnvAPLGnU4f7MNenE9i', 'member', 'light', NULL, '2026-11-15 11:20:53', '2026-11-15 11:20:53', 100000, 0, '2026-11');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `accounts`
--
ALTER TABLE `accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `accounts_user_id_name_unique` (`user_id`,`name`),
  ADD UNIQUE KEY `accounts_user_id_id_unique` (`user_id`,`id`);

--
-- Indices de la tabla `assistant_exchanges`
--
ALTER TABLE `assistant_exchanges`
  ADD PRIMARY KEY (`id`),
  ADD KEY `assistant_exchanges_user_id_id_index` (`user_id`,`id`);

--
-- Indices de la tabla `budgets`
--
ALTER TABLE `budgets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `budgets_user_id_month_category_id_unique` (`user_id`,`month`,`category_id`),
  ADD KEY `budget_owner_category_fk` (`user_id`,`category_id`,`type`);

--
-- Indices de la tabla `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `categories_user_id_type_name_unique` (`user_id`,`type`,`name`),
  ADD UNIQUE KEY `categories_user_id_id_type_unique` (`user_id`,`id`,`type`);

--
-- Indices de la tabla `fixed_expenses`
--
ALTER TABLE `fixed_expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fixed_expenses_user_id_completed_at_due_on_index` (`user_id`,`completed_at`,`due_on`);

--
-- Indices de la tabla `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `movements`
--
ALTER TABLE `movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `movements_user_id_occurred_on_index` (`user_id`,`occurred_on`),
  ADD KEY `movements_account_owner_fk` (`user_id`,`account_id`),
  ADD KEY `movements_category_owner_type_fk` (`user_id`,`category_id`,`type`);

--
-- Indices de la tabla `movement_changes`
--
ALTER TABLE `movement_changes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `movement_changes_movement_id_foreign` (`movement_id`);

--
-- Indices de la tabla `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indices de la tabla `transfers`
--
ALTER TABLE `transfers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transfers_confirmation_id_unique` (`confirmation_id`),
  ADD KEY `transfers_user_id_occurred_on_index` (`user_id`,`occurred_on`),
  ADD KEY `transfer_source_owner_fk` (`user_id`,`source_id`),
  ADD KEY `transfer_destination_owner_fk` (`user_id`,`destination_id`);

--
-- Indices de la tabla `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `accounts`
--
ALTER TABLE `accounts`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `assistant_exchanges`
--
ALTER TABLE `assistant_exchanges`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=72;

--
-- AUTO_INCREMENT de la tabla `budgets`
--
ALTER TABLE `budgets`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `categories`
--
ALTER TABLE `categories`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de la tabla `fixed_expenses`
--
ALTER TABLE `fixed_expenses`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `movements`
--
ALTER TABLE `movements`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT de la tabla `movement_changes`
--
ALTER TABLE `movement_changes`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `transfers`
--
ALTER TABLE `transfers`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `accounts`
--
ALTER TABLE `accounts`
  ADD CONSTRAINT `accounts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `assistant_exchanges`
--
ALTER TABLE `assistant_exchanges`
  ADD CONSTRAINT `assistant_exchanges_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `budgets`
--
ALTER TABLE `budgets`
  ADD CONSTRAINT `budget_owner_category_fk` FOREIGN KEY (`user_id`,`category_id`,`type`) REFERENCES `categories` (`user_id`, `id`, `type`) ON DELETE CASCADE;

--
-- Filtros para la tabla `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `categories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `fixed_expenses`
--
ALTER TABLE `fixed_expenses`
  ADD CONSTRAINT `fixed_expenses_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `movements`
--
ALTER TABLE `movements`
  ADD CONSTRAINT `movements_account_owner_fk` FOREIGN KEY (`user_id`,`account_id`) REFERENCES `accounts` (`user_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `movements_category_owner_type_fk` FOREIGN KEY (`user_id`,`category_id`,`type`) REFERENCES `categories` (`user_id`, `id`, `type`) ON DELETE CASCADE;

--
-- Filtros para la tabla `movement_changes`
--
ALTER TABLE `movement_changes`
  ADD CONSTRAINT `movement_changes_movement_id_foreign` FOREIGN KEY (`movement_id`) REFERENCES `movements` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `transfers`
--
ALTER TABLE `transfers`
  ADD CONSTRAINT `transfer_destination_owner_fk` FOREIGN KEY (`user_id`,`destination_id`) REFERENCES `accounts` (`user_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `transfer_source_owner_fk` FOREIGN KEY (`user_id`,`source_id`) REFERENCES `accounts` (`user_id`, `id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
