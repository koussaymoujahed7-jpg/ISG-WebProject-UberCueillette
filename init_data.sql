-- Run this in PhpMyAdmin to populate reference data
-- Database: uber-ceuillette

-- Type de fruits
INSERT INTO `type_fruit` (`id_type_fruit`, `libelle`) VALUES
(1, 'Olives'),
(2, 'Agrumes'),
(3, 'Tomates'),
(4, 'Dattes'),
(5, 'Raisins'),
(6, 'Figues'),
(7, 'Grenades'),
(8, 'Pommes');

-- Gouvernorats de Tunisie
INSERT INTO `gouvernorat` (`id_gouvernorat`, `libelle`) VALUES
(1, 'Tunis'),
(2, 'Ariana'),
(3, 'Ben Arous'),
(4, 'Manouba'),
(5, 'Nabeul'),
(6, 'Zaghouan'),
(7, 'Bizerte'),
(8, 'Béja'),
(9, 'Jendouba'),
(10, 'Le Kef'),
(11, 'Siliana'),
(12, 'Sousse'),
(13, 'Monastir'),
(14, 'Mahdia'),
(15, 'Sfax'),
(16, 'Kairouan'),
(17, 'Kasserine'),
(18, 'Sidi Bouzid'),
(19, 'Gabès'),
(20, 'Médenine'),
(21, 'Tataouine'),
(22, 'Gafsa'),
(23, 'Tozeur'),
(24, 'Kébili');
