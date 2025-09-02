-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Jun 13, 2025 at 07:18 AM
-- Server version: 9.1.0
-- PHP Version: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `animerushdb`
--

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `review_id` int NOT NULL,
  `rating` int NOT NULL,
  `content` text NOT NULL,
  `review_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `user_id` int DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`review_id`, `rating`, `content`, `review_date`, `user_id`, `image_path`) VALUES
(2, 5, '\"Unstoppable Ascent!\"\r\n\r\n\"Solo Leveling\" is the ultimate power fantasy. Sung Jinwoo\'s rise from the weakest to an unstoppable force is incredibly engaging. The action is top-tier, and the constant progression keeps you hooked. A must-read for fans of strong protagonists and epic battles!', '2025-06-04 17:21:34', 1, 'uploads/6840809e1c79a1.55984056.jpeg'),
(4, 4, 'Pokémon is a long-running adventure anime that follows Ash Ketchum and his partner Pikachu as they travel across various regions to become Pokémon Masters. The series combines action, friendship, and light-hearted humor, appealing mostly to children and nostalgic fans.\r\n\r\nPros:\r\n\r\nMemorable characters (especially Pikachu and Team Rocket)\r\n\r\nConsistent themes of friendship and perseverance\r\n\r\nExpansive world with evolving storylines and regions\r\n\r\nCons:\r\n\r\nRepetitive plot formula across seasons\r\n\r\nLimited character development for some side characters\r\n\r\nTargeted mainly at younger audiences; older viewers may find it predictable\r\n\r\nVerdict:\r\nA classic anime that helped define childhood for many. While it may lack depth for mature audiences, its charm and longevity are undeniable.', '2025-06-11 02:55:28', 1, 'uploads/reviews/6848f020771673.22276334.jpg'),
(5, 4, 'Saitama – One Punch Man\r\nSaitama is a parody of the overpowered hero trope—he defeats any enemy with a single punch, which ironically leaves him bored and emotionally unfulfilled. Despite his immense strength, he remains humble, relatable, and often comedic. His plain appearance hides a deeper commentary on what it means to be a true hero beyond strength. The show cleverly balances intense action with satire and deadpan humour, making Saitama an unforgettable and refreshing protagonist.', '2025-06-13 05:56:31', 1, 'uploads/reviews/6848f4eeec1592.28576354.jpg'),
(6, 4, 'Dragon Ball is a lighthearted, adventurous start to Goku’s journey. Blending martial arts, humor, and a quest for the seven Dragon Balls, it showcases Goku’s growth from a curious boy to a skilled fighter. With a mix of quirky characters, clever fights, and classic anime charm, it’s more comedic and exploratory than its sequel DBZ, laying the groundwork for the legendary saga to come.', '2025-06-11 03:33:39', 1, 'uploads/reviews/6848f63a166773.80435298.gif'),
(7, 5, 'Dragon Ball Z delivers high-stakes battles, emotional character arcs, and unforgettable villains like Frieza, Cell, and Majin Buu. The power scaling keeps escalating, keeping fans hooked with each new transformation and fusion. Beyond the action, it explores sacrifice, legacy, and family, especially through characters like Gohan and Vegeta. Though some arcs are drawn out, the show’s impact on shonen anime is unmatched.', '2025-06-11 04:34:45', 2, 'uploads/reviews/68490765068603.19878095.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `name` varchar(50) NOT NULL,
  `value` tinyint(1) DEFAULT '0'
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`name`, `value`) VALUES
('dark_mode', 0);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int NOT NULL,
  `username` varchar(191) NOT NULL,
  `email` varchar(191) NOT NULL,
  `profile_img_path` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `email`, `profile_img_path`, `password`) VALUES
(1, 'holylance', 'test@gmail.com', 'uploads/profiles/profile_6848d910a43f77.90054713.jpg', '$2y$10$2M/rUPkdmSMXyBCKtaMVnOvrsaEq5OiDDfWM5PDUxv6mTe/FB0xx2'),
(2, 'testuser123', 'test2@gmail.com', NULL, '$2y$10$On10pnklnFsErapmz/pV6eS9IoSUX6a7oTUaBkS2lj0j8afu1iqye');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`review_id`),
  ADD KEY `fk_user_id` (`user_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `review_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
