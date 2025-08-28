CREATE TABLE accessibility_violations (
  id INT UNSIGNED AUTO_INCREMENT NOT NULL,
  scanned_url VARCHAR(2048) NOT NULL,
  impact VARCHAR(50) NOT NULL,
  description VARCHAR(255) NOT NULL,
  help_url VARCHAR(2048) NOT NULL,
  nodes LONGTEXT NOT NULL,
  timestamp INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  INDEX timestamp_impact (timestamp, impact),
  INDEX timestamp_description (timestamp, description)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
