-- Run in your assigned Codd database, not a new database.
CREATE TABLE IF NOT EXISTS santa_users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, username VARCHAR(24) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL, magic INT UNSIGNED NOT NULL DEFAULT 0,
 story INT UNSIGNED NOT NULL DEFAULT 0, theme VARCHAR(10) NOT NULL DEFAULT 'day'
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS santa_games (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL,
 mode VARCHAR(5) NOT NULL, size INT UNSIGNED NOT NULL, difficulty VARCHAR(8) NOT NULL,
 initial_board TEXT NOT NULL, solution_path TEXT NOT NULL, move_log MEDIUMTEXT,
 moves INT UNSIGNED NOT NULL DEFAULT 0, seconds_elapsed INT UNSIGNED NOT NULL DEFAULT 0,
 assisted TINYINT NOT NULL DEFAULT 0, hints INT UNSIGNED NOT NULL DEFAULT 0, previews INT UNSIGNED NOT NULL DEFAULT 0,
 status VARCHAR(12) NOT NULL DEFAULT 'active', started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 finished_at DATETIME NULL, FOREIGN KEY (user_id) REFERENCES santa_users(id),
 INDEX ranking (status,mode,size,difficulty,assisted,moves,seconds_elapsed,id), INDEX history (user_id,status,id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS santa_gifts (
 user_id INT UNSIGNED NOT NULL, gift VARCHAR(40) NOT NULL, earned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (user_id,gift), FOREIGN KEY (user_id) REFERENCES santa_users(id)
) ENGINE=InnoDB;
