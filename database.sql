-- Denzil Media Database Schema & Seed Data
-- Currency: Ghana Cedis (GH₵)
-- MySQL 5.7+ / 8.0 / MariaDB compatible

CREATE DATABASE IF NOT EXISTS `denzil_media` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `denzil_media`;

-- Users table
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `phone` VARCHAR(40) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('client', 'admin') DEFAULT 'client',
  `city` VARCHAR(80) DEFAULT 'Accra / Kumasi',
  `marketing_opt_in` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Services table
CREATE TABLE IF NOT EXISTS `services` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(60) NOT NULL UNIQUE,
  `name` VARCHAR(120) NOT NULL,
  `category` ENUM('Photography', 'Videography', 'Video Podcasting') NOT NULL,
  `tagline` VARCHAR(255),
  `description` TEXT NOT NULL,
  `starting_price` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `currency` VARCHAR(10) DEFAULT 'GH₵',
  `duration_label` VARCHAR(80) DEFAULT 'Half Day',
  `image_url` TEXT,
  `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bookings table
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `booking_ref` VARCHAR(32) NOT NULL UNIQUE,
  `submission_token` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `user_id` INT DEFAULT NULL,
  `service_id` INT NULL,
  `client_name` VARCHAR(120) NOT NULL,
  `client_email` VARCHAR(150) NOT NULL,
  `client_phone` VARCHAR(40) NOT NULL,
  `service_name` VARCHAR(120) NOT NULL,
  `package_name` VARCHAR(120) NOT NULL,
  `booking_date` DATE NOT NULL,
  `time_slot` VARCHAR(40) NOT NULL,
  `start_time` TIME NULL,
  `end_time` TIME NULL,
  `location` VARCHAR(255) NOT NULL,
  `event_type` VARCHAR(150) NOT NULL,
  `total_amount` DECIMAL(10, 2) NOT NULL,
  `status` ENUM('Pending', 'Confirmed', 'Rescheduled', 'Completed', 'Cancelled', 'Rejected') DEFAULT 'Pending',
  `notes` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `admin_seen_at` DATETIME NULL,
  `admin_email_sent_at` DATETIME NULL,
  `customer_email_sent_at` DATETIME NULL,
  UNIQUE KEY `uq_booking_submission_token` (`submission_token`),
  KEY `idx_booking_service_slot` (`service_id`, `booking_date`, `status`, `start_time`, `end_time`),
  CONSTRAINT `fk_booking_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Serialize booking and approval checks for a date without deleting lock records.
CREATE TABLE IF NOT EXISTS `booking_schedule_locks` (
  `booking_date` DATE NOT NULL PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Portfolio projects table
CREATE TABLE IF NOT EXISTS `portfolio` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `event_id` INT NULL,
  `title` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(220) UNIQUE,
  `category` ENUM('Photography', 'Videography', 'Video Podcasting', 'Events') NOT NULL,
  `client_name` VARCHAR(150),
  `location` VARCHAR(150),
  `cover_image` TEXT NOT NULL,
  `description` TEXT,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('draft','published') NOT NULL DEFAULT 'draft',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_portfolio_event_id` (`event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Portfolio media table
CREATE TABLE IF NOT EXISTS `portfolio_media` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT NOT NULL,
  `media_type` ENUM('image','video') NOT NULL,
  `media_url` TEXT NOT NULL,
  `caption` VARCHAR(255),
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_project_id` (`project_id`),
  CONSTRAINT `fk_portfolio_media_project` FOREIGN KEY (`project_id`) REFERENCES `portfolio` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Podcasts table
CREATE TABLE IF NOT EXISTS `podcasts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `episode_number` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `guest_name` VARCHAR(150),
  `guest_role` VARCHAR(150),
  `duration` VARCHAR(40),
  `release_date` DATE,
  `thumbnail_url` TEXT NOT NULL,
  `video_url` TEXT,
  `description` TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Events table
CREATE TABLE IF NOT EXISTS `events` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `event_date` VARCHAR(80) NOT NULL,
  `event_start_date` DATE NULL,
  `event_time` VARCHAR(80) NOT NULL,
  `location` VARCHAR(255) NOT NULL,
  `price` DECIMAL(10, 2) DEFAULT 0.00,
  `capacity` INT DEFAULT 50,
  `registered_count` INT DEFAULT 0,
  `banner_image` TEXT,
  `summary` VARCHAR(255),
  `description` TEXT,
  `status` ENUM('upcoming','ongoing','completed','cancelled') NOT NULL DEFAULT 'upcoming',
  `manual_completed` TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Event registrations table
CREATE TABLE IF NOT EXISTS `event_registrations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `event_id` INT NOT NULL,
  `attendee_name` VARCHAR(150) NOT NULL,
  `attendee_email` VARCHAR(150) NOT NULL,
  `attendee_phone` VARCHAR(40) NOT NULL,
  `ticket_code` VARCHAR(64) NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inquiries table
CREATE TABLE IF NOT EXISTS `inquiries` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(40),
  `subject` VARCHAR(200),
  `message` TEXT NOT NULL,
  `status` ENUM('New', 'Replied') DEFAULT 'New',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SEED DATA
INSERT INTO `services` (`slug`, `name`, `category`, `tagline`, `description`, `starting_price`, `currency`, `duration_label`, `image_url`) VALUES
('srv-photo', 'Professional Photography', 'Photography', 'Editorial portraits, commercial brand aesthetics, and fashion.', 'High-end lighting, color correction, and creative direction.', 1800.00, 'GH₵', '2 to 8 Hours', 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?q=80&w=1200'),
('srv-video', 'Cinematic Videography', 'Videography', '4K music videos, commercial ads, and documentary films.', 'Cinema cameras, gimbal stabilization, and DaVinci color grading.', 4200.00, 'GH₵', 'Half Day / Full Day', 'https://images.unsplash.com/photo-1492691527719-9d1e07e534b4?q=80&w=1200'),
('srv-podcast', 'Video Podcasting', 'Video Podcasting', 'Multi-camera studio podcast recording and clip editing.', '3-camera 4K switching, Shure SM7B microphones, and social reels.', 2500.00, 'GH₵', '2 Hours Session', 'https://images.unsplash.com/photo-1590602847861-f357a9332bbc?q=80&w=1200');

INSERT INTO `portfolio` (`title`, `category`, `client_name`, `location`, `cover_image`, `description`) VALUES
('Kente Royalty Editorial', 'Photography', 'Ohemaa Luxury', 'Kumasi, Ghana', 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?q=80&w=1200', 'Fashion editorial honoring traditional Ashanti craftsmanship.'),
('Afrobeat Symphony Video', 'Videography', 'Kofi Beats', 'Accra, Ghana', 'https://images.unsplash.com/photo-1518173946687-a4c8892bbd9f?q=80&w=1200', '4K cinema narrative music video with anamorphic lenses.'),
('The Creative Pulse Ep. 15', 'Video Podcasting', 'Denzil Media', 'Kumasi Studio', 'https://images.unsplash.com/photo-1590602847861-f357a9332bbc?q=80&w=1200', 'Studio conversation with Ghanaian filmmakers on distribution.'),
('Accra Street Culture', 'Photography', 'Urban Brand', 'Accra, Ghana', 'https://images.unsplash.com/photo-1492691527719-9d1e07e534b4?q=80&w=1200', 'Urban documentary photo series capturing street fashion.');

INSERT INTO `podcasts` (`episode_number`, `title`, `guest_name`, `guest_role`, `duration`, `release_date`, `thumbnail_url`, `video_url`, `description`) VALUES
(15, 'Directing African Cinema & Visual Color', 'Kofi Asamoah', 'Film Director', '48 min', '2026-09-01', 'https://images.unsplash.com/photo-1590602847861-f357a9332bbc?q=80&w=1200', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'Deep dive into cinema lighting, color grading in DaVinci Resolve, and Ghanaian film storytelling.'),
(14, 'Commercial Lighting on Indie Film Sets', 'Ama Serwaa', 'Cinematographer', '42 min', '2026-08-20', 'https://images.unsplash.com/photo-1478737270239-2f02b77fc618?q=80&w=1200', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'How to achieve high-end Hollywood lighting on independent budgets in West Africa.');

INSERT INTO `events` (`title`, `event_date`, `event_start_date`, `event_time`, `location`, `price`, `capacity`, `registered_count`, `banner_image`, `summary`, `description`, `status`, `manual_completed`) VALUES
('Cinema Lighting Masterclass', 'October 18, 2026', '2026-10-18', '10:00 AM - 4:00 PM', 'Ridge Studio, Kumasi', 450.00, 30, 24, 'https://images.unsplash.com/photo-1492691527719-9d1e07e534b4?q=80&w=1200', 'Hands-on lighting and cinematic framing for film sets.', 'Hands-on three-point lighting, shaping contrast ratios, and diffusion techniques.', 'completed', 1),
('Studio Podcast Blueprint Workshop', 'November 05, 2026', '2026-11-05', '1:00 PM - 5:00 PM', 'East Legon Creative Hub, Accra', 0.00, 40, 31, 'https://images.unsplash.com/photo-1590602847861-f357a9332bbc?q=80&w=1200', 'Learn multi-camera podcast production and social clips.', 'Setting up multi-camera studio audio, switcher workflows, and live recording.', 'completed', 1);

ALTER TABLE `portfolio`
  ADD CONSTRAINT `fk_portfolio_event`
  FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE SET NULL;
