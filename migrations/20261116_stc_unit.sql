CREATE TABLE IF NOT EXISTS `stc_unit` (
  `stc_unit_id` int(11) NOT NULL AUTO_INCREMENT,
  `stc_unit_title` varchar(50) NOT NULL,
  `stc_unit_status` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`stc_unit_id`),
  UNIQUE KEY `stc_unit_title_unique` (`stc_unit_title`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `stc_unit` (`stc_unit_title`, `stc_unit_status`)
SELECT UPPER(TRIM(stc_product_unit)), 1
FROM stc_product
WHERE stc_product_unit IS NOT NULL AND TRIM(stc_product_unit) <> ''
GROUP BY UPPER(TRIM(stc_product_unit));

INSERT IGNORE INTO `stc_unit` (`stc_unit_title`, `stc_unit_status`) VALUES
('BAG',1),('BOTTLE',1),('BOX',1),('BUNDLE',1),('CASE',1),('CBM',1),('CFT',1),('COIL',1),('CUMTR',1),('DRUM',1),('FEET',1),('GM',1),('JAR',1),('KGS',1),('LOT',1),('LTR',1),('MTR',1),('MTS',1),('NOS',1),('PAIR',1),('PKT',1),('ROLL',1),('SET',1),('SQFT',1),('SQMM',1),('SQMT',1),('TONS',1);
