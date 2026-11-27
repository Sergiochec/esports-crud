CREATE DATABASE IF NOT EXISTS esports_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE esports_db;

-- Entidad Fuerte: Torneos (10 campos además del ID)
CREATE TABLE torneos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    videojuego VARCHAR(80) NOT NULL,
    organizador VARCHAR(100) NOT NULL,
    region VARCHAR(50) NOT NULL,
    premio_usd DECIMAL(10,2) NOT NULL,
    cupo_equipos INT NOT NULL,
    formato VARCHAR(50) NOT NULL,
    fecha_inicio DATE NOT NULL,
    estado ENUM('Programado', 'En Curso', 'Finalizado') NOT NULL,
    sede VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

-- Entidad Débil: Partidas (Relación identificadora: PK compuesta por torneo_id + numero_partida)
CREATE TABLE partidas (
    torneo_id INT NOT NULL,
    numero_partida INT NOT NULL,
    equipo_local VARCHAR(80) NOT NULL,
    equipo_visitante VARCHAR(80) NOT NULL,
    puntaje_local INT DEFAULT 0,
    puntaje_visitante INT DEFAULT 0,
    fase VARCHAR(50) NOT NULL,
    fecha_hora DATETIME NOT NULL,
    PRIMARY KEY (torneo_id, numero_partida),
    CONSTRAINT fk_partida_torneo FOREIGN KEY (torneo_id) 
        REFERENCES torneos(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Procedimiento para generar 100 registros en entidad fuerte y 50 en entidad débil
DELIMITER //
CREATE PROCEDURE poblar_datos()
BEGIN
    DECLARE i INT DEFAULT 1;
    DECLARE j INT DEFAULT 1;
    DECLARE v_juego VARCHAR(80);
    DECLARE v_region VARCHAR(50);
    DECLARE v_estado VARCHAR(20);
    
    WHILE i <= 100 DO
        SET v_juego = ELT((i % 5) + 1, 'League of Legends', 'Valorant', 'Counter-Strike 2', 'Dota 2', 'Rocket League');
        SET v_region = ELT((i % 4) + 1, 'LATAM', 'Norteamérica', 'Europa', 'Asia');
        SET v_estado = ELT((i % 3) + 1, 'Programado', 'En Curso', 'Finalizado');
        
        INSERT INTO torneos (nombre, videojuego, organizador, region, premio_usd, cupo_equipos, formato, fecha_inicio, estado, sede)
        VALUES (
            CONCAT('Championship Series #', i),
            v_juego,
            CONCAT('Esports Org ', (i % 10) + 1),
            v_region,
            (i * 500) + 1000,
            16,
            IF(i % 2 = 0, 'Eliminación Directa', 'Fase de Grupos'),
            DATE_ADD('2026-01-10', INTERVAL i DAY),
            v_estado,
            CONCAT('Arena ', (i % 8) + 1)
        );
        SET i = i + 1;
    END WHILE;

    WHILE j <= 50 DO
        INSERT INTO partidas (torneo_id, numero_partida, equipo_local, equipo_visitante, puntaje_local, puntaje_visitante, fase, fecha_hora)
        VALUES (
            (j % 25) + 1,
            j,
            CONCAT('Team Alpha ', j),
            CONCAT('Squad Omega ', j),
            (j % 3),
            ((j + 1) % 3),
            IF(j % 2 = 0, 'Cuartos de Final', 'Semifinal'),
            DATE_ADD('2026-02-01 15:00:00', INTERVAL j HOUR)
        );
        SET j = j + 1;
    END WHILE;
END //
DELIMITER ;

CALL poblar_datos();
DROP PROCEDURE poblar_datos;