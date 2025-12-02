CREATE TABLE IF NOT EXISTS `{pfx}carrier_city` (
   `id_carrier_city` int(11) NOT NULL AUTO_INCREMENT,
  `id_carrier` int(11) NOT NULL,
  `id_country` int(11) NOT NULL,
  `country_iso_code` char(2) NOT NULL,
  `id_state` int(11) NOT NULL,
  `state_iso_code` char(2) NOT NULL,
  `city` varchar(255) NOT NULL,
  `postcode` varchar(16) NOT NULL,
  `active` tinyint(1) NOT NULL,
  `date_add` datetime NOT NULL,
  `date_upd` datetime DEFAULT NULL,
  PRIMARY KEY (`id_carrier_city`),
  KEY `id_carrier` (`id_carrier`),
  KEY `id_country` (`id_country`),
  KEY `id_state` (`id_state`),
  KEY `country_iso_code` (`country_iso_code`),
  KEY `state_iso_code` (`state_iso_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;