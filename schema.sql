-- EC Lightboard database schema
-- Reverse-engineered from the running database.
-- Structure only: no production data or AUTO_INCREMENT counters.
-- Target: MariaDB compatible with utf8mb4_uca1400_ai_ci.
-- Import into an empty database selected by the user.
-- Update to date as of 12/31/2026

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE `roles` (
  `roleID` int(11) NOT NULL,
  `roleName` varchar(45) NOT NULL,
  PRIMARY KEY (`roleID`),
  UNIQUE KEY `roleName_UNIQUE` (`roleName`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE `users` (
  `userID` int(11) NOT NULL AUTO_INCREMENT,
  `Fname` varchar(45) NOT NULL,
  `Lname` varchar(45) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `roleID` int(11) NOT NULL,
  PRIMARY KEY (`userID`),
  UNIQUE KEY `email_UNIQUE` (`email`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `fk_users_roleID_idx` (`roleID`),
  CONSTRAINT `fk_users_roleID` FOREIGN KEY (`roleID`) REFERENCES `roles` (`roleID`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE `customDisplay` (
  `cDisplayID` int(11) NOT NULL AUTO_INCREMENT,
  `userID` int(11) DEFAULT NULL,
  `name` varchar(45) NOT NULL,
  `mimeType` varchar(100) NOT NULL,
  `display` mediumblob NOT NULL,
  `pixel_map` text NOT NULL,
  `isAnimated` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`cDisplayID`),
  KEY `fk_cDisplay_userID_idx` (`userID`),
  CONSTRAINT `fk_cDisplay_userID` FOREIGN KEY (`userID`) REFERENCES `users` (`userID`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE `customDisplayFrames` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `displayID` int(11) NOT NULL,
  `frameNumber` int(11) NOT NULL,
  `pixel_map` mediumtext NOT NULL,
  `delayMs` int(11) NOT NULL DEFAULT 100,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_display_frame` (`displayID`,`frameNumber`),
  CONSTRAINT `fk_display_frames` FOREIGN KEY (`displayID`) REFERENCES `customDisplay` (`cDisplayID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE `presetDisplay` (
  `pDisplayID` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(45) NOT NULL,
  `mimeType` varchar(100) NOT NULL,
  `display` mediumblob NOT NULL,
  `pixel_map` text NOT NULL,
  `isAnimated` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`pDisplayID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE `presetDisplayFrames` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pDisplayID` int(11) NOT NULL,
  `frameNumber` int(11) NOT NULL,
  `pixel_map` mediumtext NOT NULL,
  `delayMs` int(11) NOT NULL DEFAULT 100,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_preset_frame` (`pDisplayID`,`frameNumber`),
  CONSTRAINT `fk_preset_display_frames` FOREIGN KEY (`pDisplayID`) REFERENCES `presetDisplay` (`pDisplayID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `display_jobs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `source` char(1) NOT NULL,
  `image_id` int(11) NOT NULL,
  `brightness` tinyint(3) unsigned NOT NULL,
  `status` enum('pending','claimed','done','failed','cancelled') NOT NULL DEFAULT 'pending',
  `job_type` enum('normal','scheduled','restore','blackout') NOT NULL DEFAULT 'normal',
  `schedule_event_id` int(11) DEFAULT NULL,
  `sketch` mediumtext DEFAULT NULL,
  `log` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `claimed_at` datetime DEFAULT NULL,
  `finished_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `status` (`status`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `lightboard_state` (
  `id` tinyint(3) unsigned NOT NULL,
  `normal_source` char(1) DEFAULT NULL,
  `normal_image_id` int(11) DEFAULT NULL,
  `normal_brightness` tinyint(3) unsigned DEFAULT NULL,
  `normal_sketch` mediumtext DEFAULT NULL,
  `current_mode` enum('normal','scheduled','blackout') NOT NULL DEFAULT 'normal',
  `current_event_id` int(11) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `schedule` (
  `eventID` int(11) NOT NULL AUTO_INCREMENT,
  `userID` int(11) DEFAULT NULL,
  `startEvent` datetime NOT NULL,
  `endEvent` datetime NOT NULL,
  `cDisplayID` int(11) DEFAULT NULL,
  `brightness` tinyint(3) unsigned NOT NULL DEFAULT 35,
  `pDisplayID` int(11) DEFAULT NULL,
  `note` varchar(250) DEFAULT NULL,
  `status` enum('pending','approved','denied','cancelled') NOT NULL DEFAULT 'pending',
  `createdAt` datetime DEFAULT NULL,
  PRIMARY KEY (`eventID`),
  KEY `fk_event_userID_idx` (`userID`),
  KEY `fk_event_cDisplay_idx` (`cDisplayID`),
  KEY `fk_event_pDisplay_idx` (`pDisplayID`),
  KEY `idx_event_time` (`startEvent`,`endEvent`),
  KEY `idx_schedule_status_time` (`status`,`startEvent`,`endEvent`),
  CONSTRAINT `fk_event_cDisplay` FOREIGN KEY (`cDisplayID`) REFERENCES `customDisplay` (`cDisplayID`),
  CONSTRAINT `fk_event_pDisplay` FOREIGN KEY (`pDisplayID`) REFERENCES `presetDisplay` (`pDisplayID`),
  CONSTRAINT `fk_event_userID` FOREIGN KEY (`userID`) REFERENCES `users` (`userID`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_one_display` CHECK ((`cDisplayID` is not null and `pDisplayID` is null) or (`cDisplayID` is null and `pDisplayID` is not null)),
  CONSTRAINT `chk_time_order` CHECK (`endEvent` > `startEvent`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- No triggers, stored procedures, stored functions, or views were reported.
-- No seed rows included. Roles, initial state and presets may need separate setup.
