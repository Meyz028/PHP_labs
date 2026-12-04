-- Крок 4. Фільтр варіанта 20: WHERE city = ...
USE sports_league;

EXPLAIN SELECT * FROM teams WHERE city = 'Місто 7';
-- ДО: type=ALL, key=NULL, rows≈5000 (повне сканування)

CREATE INDEX idx_teams_city ON teams (city);

EXPLAIN SELECT * FROM teams WHERE city = 'Місто 7';
-- ПІСЛЯ: type=ref, key=idx_teams_city, rows≈100 (5000 / 50 міст)
