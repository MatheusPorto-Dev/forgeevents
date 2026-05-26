-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 24-Maio-2026 às 22:19
-- Versão do servidor: 10.4.32-MariaDB
-- versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `forgeevents`
--

-- --------------------------------------------------------

--
-- Estrutura da tabela `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura da tabela `events`
--

CREATE TABLE `events` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `event_date` date NOT NULL,
  `event_time` time NOT NULL,
  `location` varchar(200) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `capacity` int(11) NOT NULL DEFAULT 50,
  `tickets_sold` int(11) NOT NULL DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `events`
--

INSERT INTO `events` (`id`, `title`, `description`, `event_date`, `event_time`, `location`, `price`, `capacity`, `tickets_sold`, `image`, `category`, `created_at`) VALUES
(1, 'Workshop de Soldadura Básica', 'Aprende as técnicas fundamentais de soldadura MIG/MAG. Ideal para quem quer começar do zero. Inclui todo o material necessário e equipamento de proteção individual.', '2026-07-15', '09:00:00', 'Centro de Formação Industrial, Lisboa', 45.00, 20, 13, 'event_6a135b3712dcb.jpg', 'Soldadura', '2026-05-24 19:33:55'),
(2, 'Mecânica de Automóveis para Iniciantes', 'Um dia inteiro a perceber como funciona o motor, travões e suspensão. Fazes a tua própria revisão básica no final do workshop.', '2026-07-22', '10:00:00', 'Garagem Técnica Porto, Porto', 55.00, 15, 10, 'event_6a135c3a26365.jpg', 'Mecânica', '2026-05-24 19:33:55'),
(3, 'Carpintaria Criativa', 'Aprende a trabalhar a madeira com ferramentas manuais e elétricas. No final levas para casa a peça que criares durante o workshop.', '2026-08-05', '09:30:00', 'Oficina Madeira e Arte, Viseu', 35.00, 12, 5, 'event_6a135b19193a9.jpg', 'Carpintaria', '2026-05-24 19:33:55'),
(4, 'Eletricidade Residencial Básica', 'Percebe como funciona a instalação elétrica de casa. Aprende a fazer ligações seguras, trocar tomadas e disjuntores.', '2026-08-12', '14:00:00', 'Centro Técnico, Braga', 40.00, 18, 11, 'event_6a135b4a23d12.jpg', 'Eletricidade', '2026-05-24 19:33:55'),
(5, 'Serralharia e Estruturas Metálicas', 'Workshop intensivo de serralharia. Corte, dobragem e montagem de estruturas metálicas simples. Inclui almoço e material.', '2026-08-20', '08:30:00', 'Oficina MetalForge, Setúbal', 60.00, 10, 5, 'event_6a135b82a7221.jpg', 'Serralharia', '2026-05-24 19:33:55'),
(6, 'Pintura e Acabamentos Industriais', 'Técnicas profissionais de pintura, desde a preparação da superfície até ao acabamento final. Trabalhas com spray e rolo industrial.', '2026-09-03', '10:00:00', 'Atelier Industrial, Coimbra', 30.00, 25, 7, 'event_6a135afd122a6.jpg', 'Pintura', '2026-05-24 19:33:55'),
(7, 'Hidráulica e Pneumática Básica', 'Introdução aos sistemas hidráulicos e pneumáticos. Ideal para quem trabalha ou quer trabalhar em manutenção industrial.', '2026-09-10', '09:00:00', 'Centro de Formação Técnica, Aveiro', 50.00, 16, 4, 'event_6a135ccd91dc2.jpg', 'Hidráulica', '2026-05-24 19:33:55'),
(8, 'Impressão 3D e Prototipagem', 'Aprende a usar impressoras 3D, desde o design no software até à peça final impressa. Levas para casa o teu protótipo.', '2026-09-18', '14:00:00', 'FabLab Lisboa, Lisboa', 45.00, 20, 15, 'event_6a135cd764166.jpg', 'Tecnologia', '2026-05-24 19:33:55');

-- --------------------------------------------------------

--
-- Estrutura da tabela `purchases`
--

CREATE TABLE `purchases` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `total_price` decimal(10,2) NOT NULL,
  `status` enum('pendente','confirmado','cancelado') DEFAULT 'confirmado',
  `purchased_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `purchases`
--

INSERT INTO `purchases` (`id`, `user_id`, `event_id`, `quantity`, `total_price`, `status`, `purchased_at`) VALUES
(1, 2, 1, 1, 45.00, 'pendente', '2025-06-10 13:30:00'),
(2, 2, 3, 2, 70.00, 'confirmado', '2025-06-15 09:00:00'),
(3, 3, 2, 1, 55.00, 'confirmado', '2025-06-12 08:00:00'),
(4, 3, 5, 1, 60.00, 'pendente', '2025-06-18 15:00:00'),
(5, 4, 4, 1, 40.00, 'confirmado', '2025-06-11 10:00:00'),
(6, 4, 8, 2, 90.00, 'confirmado', '2025-06-20 14:30:00'),
(8, 5, 5, 2, 120.00, 'pendente', '2026-05-24 19:38:02'),
(9, 1, 2, 2, 110.00, 'pendente', '2026-05-24 19:44:44'),
(10, 1, 1, 1, 45.00, 'cancelado', '2026-05-24 19:56:22'),
(11, 1, 4, 1, 40.00, 'pendente', '2026-05-24 19:59:17');

-- --------------------------------------------------------

--
-- Estrutura da tabela `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `role`, `created_at`) VALUES
(1, 'Jorge Ferreira', 'admin@forgeevents.pt', '$2y$10$tyHfINfL8XqBhUhZWsr4TeG7YFz7X5wLNXL.UMCM2KL.4vNsXFLgq', '912345678', 'admin', '2026-05-24 19:33:55'),
(2, 'Ana Costa', 'ana@email.pt', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '923456789', 'user', '2026-05-24 19:33:55'),
(3, 'Rui Santos', 'rui@email.pt', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '934567890', 'user', '2026-05-24 19:33:55'),
(4, 'Maria Oliveira', 'maria@email.pt', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '945678901', 'user', '2026-05-24 19:33:55'),
(5, 'matheus', 'matheus@gmail.com', '$2y$10$t2dUs22gDeqHzXDsWb7sf.iIDEUhp5uI9NcQoBDiXDCruWqiXz5lW', '+351 934 664 162', 'user', '2026-05-24 19:37:07');

--
-- Índices para tabelas despejadas
--

--
-- Índices para tabela `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `event_id` (`event_id`);

--
-- Índices para tabela `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`);

--
-- Índices para tabela `purchases`
--
ALTER TABLE `purchases`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `event_id` (`event_id`);

--
-- Índices para tabela `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT de tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de tabela `purchases`
--
ALTER TABLE `purchases`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de tabela `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Restrições para despejos de tabelas
--

--
-- Limitadores para a tabela `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `purchases`
--
ALTER TABLE `purchases`
  ADD CONSTRAINT `purchases_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `purchases_ibfk_2` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
