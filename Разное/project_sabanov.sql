-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1
-- Время создания: Июн 05 2026 г., 17:00
-- Версия сервера: 10.4.32-MariaDB
-- Версия PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `project_sabanov`
--

-- --------------------------------------------------------

--
-- Структура таблицы `cars`
--

CREATE TABLE `cars` (
  `id` int(11) NOT NULL,
  `client_id` int(11) DEFAULT NULL,
  `model` varchar(50) DEFAULT NULL,
  `number_plate` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `cars`
--

INSERT INTO `cars` (`id`, `client_id`, `model`, `number_plate`) VALUES
(1, 1, 'Lada Vesta', 'А123АА777'),
(2, 1, 'Kia Rio', 'В456ВВ777'),
(3, 2, 'Hyundai Solaris', 'Е789ЕЕ777'),
(4, 2, 'Hyundai Solaris', 'К012КК777'),
(5, 3, 'Toyota Camry', 'М345ММ777');

-- --------------------------------------------------------

--
-- Структура таблицы `clients`
--

CREATE TABLE `clients` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `clients`
--

INSERT INTO `clients` (`id`, `full_name`, `phone`) VALUES
(1, 'Иванов Иван Иванович', '+79001112233'),
(2, 'ООО \"Такси Парк\"', '+79004445566'),
(3, 'Петров Петр Петрович', '+79007778899');

-- --------------------------------------------------------

--
-- Структура таблицы `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `car_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `shift_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('new','accepted','paid','process','done') DEFAULT 'new',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `orders`
--

INSERT INTO `orders` (`id`, `car_id`, `user_id`, `shift_id`, `description`, `status`, `created_at`) VALUES
(1, 1, 1, NULL, 'Замена масла и фильтров, стук в подвеске', 'new', '2026-06-02 11:25:10'),
(2, 3, 1, NULL, 'Замена тормозных колодок', 'process', '2026-06-02 11:25:10'),
(3, 5, 1, NULL, 'Стук при повороте руля', 'done', '2026-06-02 11:25:10'),
(4, 1, 4, 1, 'Поломка двигателя', 'done', '2026-06-02 22:53:49');

-- --------------------------------------------------------

--
-- Дублирующая структура для представления `order_costs`
-- (См. Ниже фактическое представление)
--
CREATE TABLE `order_costs` (
`order_id` int(11)
,`client_name` varchar(100)
,`car_model` varchar(50)
,`car_number` varchar(20)
,`parts_count` bigint(21)
,`total_cost` decimal(42,2)
);

-- --------------------------------------------------------

--
-- Структура таблицы `order_parts`
--

CREATE TABLE `order_parts` (
  `id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `part_id` int(11) DEFAULT NULL,
  `quantity` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `order_parts`
--

INSERT INTO `order_parts` (`id`, `order_id`, `part_id`, `quantity`) VALUES
(1, 1, 1, 1),
(2, 1, 2, 1),
(3, 1, 6, 1),
(4, 2, 4, 2),
(5, 3, 5, 1),
(6, 4, 5, 3),
(7, 4, 4, 1),
(8, 4, 3, 1);

-- --------------------------------------------------------

--
-- Структура таблицы `parts`
--

CREATE TABLE `parts` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `parts`
--

INSERT INTO `parts` (`id`, `name`, `price`) VALUES
(1, 'Масло моторное 5W-30 (4л)', 2500.00),
(2, 'Фильтр масляный', 450.00),
(3, 'Фильтр воздушный', 300.00),
(4, 'Тормозные колодки передние', 1200.00),
(5, 'Диагностика ходовой части', 800.00),
(6, 'Замена масла (работа)', 500.00);

-- --------------------------------------------------------

--
-- Структура таблицы `shifts`
--

CREATE TABLE `shifts` (
  `id` int(11) NOT NULL,
  `shift_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `status` enum('planned','active','closed') DEFAULT 'planned'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `shifts`
--

INSERT INTO `shifts` (`id`, `shift_date`, `start_time`, `end_time`, `status`) VALUES
(1, '2026-06-13', '09:00:00', '18:00:00', 'planned');

-- --------------------------------------------------------

--
-- Структура таблицы `shift_assignments`
--

CREATE TABLE `shift_assignments` (
  `id` int(11) NOT NULL,
  `shift_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `shift_assignments`
--

INSERT INTO `shift_assignments` (`id`, `shift_id`, `user_id`) VALUES
(2, 1, 2),
(1, 1, 4);

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `login` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `fio` varchar(150) DEFAULT NULL,
  `role` enum('master_receiver','Auto_mechanic','Autodiagnostic','n') DEFAULT 'n',
  `is_blocked` tinyint(1) DEFAULT 0,
  `fail_attempts` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `login`, `password`, `fio`, `role`, `is_blocked`, `fail_attempts`) VALUES
(1, 'admin', '$2y$10$WOqMg1/B2H1HdT05yKZ90Oi/XIPkHGDQ9Ava2DZBo/vLA8IYWUif.', 'Администров Админ Админович', 'master_receiver', 0, 0),
(2, 'user', '$2y$10$Y4WuExGP6Of7Jv.iNDk3d.jMvJLvy6NbEO4ZZJNf/s382l8rGAbqy', 'Механиков Механик Механикович', 'Auto_mechanic', 0, 0),
(4, 'diagnostic1', '$2y$10$T8UOBrYf8gjERnazvDmQVeLY57nYF5/OFV/FIjd4SxSBzYW1le.d6', 'Диагностик Диагностив Дигма', 'Autodiagnostic', 0, 0);

-- --------------------------------------------------------

--
-- Структура для представления `order_costs`
--
DROP TABLE IF EXISTS `order_costs`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `order_costs`  AS SELECT `o`.`id` AS `order_id`, `c`.`full_name` AS `client_name`, `car`.`model` AS `car_model`, `car`.`number_plate` AS `car_number`, count(`op`.`id`) AS `parts_count`, sum(`op`.`quantity` * `p`.`price`) AS `total_cost` FROM ((((`orders` `o` join `cars` `car` on(`o`.`car_id` = `car`.`id`)) join `clients` `c` on(`car`.`client_id` = `c`.`id`)) join `order_parts` `op` on(`op`.`order_id` = `o`.`id`)) join `parts` `p` on(`op`.`part_id` = `p`.`id`)) GROUP BY `o`.`id`, `c`.`full_name`, `car`.`model`, `car`.`number_plate` ;

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `cars`
--
ALTER TABLE `cars`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`);

--
-- Индексы таблицы `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `car_id` (`car_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `fk_orders_shifts` (`shift_id`);

--
-- Индексы таблицы `order_parts`
--
ALTER TABLE `order_parts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `part_id` (`part_id`);

--
-- Индексы таблицы `parts`
--
ALTER TABLE `parts`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `shifts`
--
ALTER TABLE `shifts`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `shift_assignments`
--
ALTER TABLE `shift_assignments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_assignment` (`shift_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `login` (`login`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `cars`
--
ALTER TABLE `cars`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT для таблицы `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблицы `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT для таблицы `order_parts`
--
ALTER TABLE `order_parts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT для таблицы `parts`
--
ALTER TABLE `parts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT для таблицы `shifts`
--
ALTER TABLE `shifts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT для таблицы `shift_assignments`
--
ALTER TABLE `shift_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `cars`
--
ALTER TABLE `cars`
  ADD CONSTRAINT `cars_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`);

--
-- Ограничения внешнего ключа таблицы `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_shifts` FOREIGN KEY (`shift_id`) REFERENCES `shifts` (`id`),
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`),
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Ограничения внешнего ключа таблицы `order_parts`
--
ALTER TABLE `order_parts`
  ADD CONSTRAINT `order_parts_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `order_parts_ibfk_2` FOREIGN KEY (`part_id`) REFERENCES `parts` (`id`);

--
-- Ограничения внешнего ключа таблицы `shift_assignments`
--
ALTER TABLE `shift_assignments`
  ADD CONSTRAINT `shift_assignments_ibfk_1` FOREIGN KEY (`shift_id`) REFERENCES `shifts` (`id`),
  ADD CONSTRAINT `shift_assignments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
