-- Складений індекс: покриває WHERE city = ? (+ AVG(points)) і GROUP BY city
USE sports_league;
CREATE INDEX idx_teams_city_points ON teams (city, points);

-- Відкат:
-- DROP INDEX idx_teams_city_points ON teams;
