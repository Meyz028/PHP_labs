USE sports_league;

-- slow: запит із циклу N+1
EXPLAIN SELECT AVG(points) FROM teams WHERE city = 'Місто 7';

-- fast: агрегація (GROUP BY city)
EXPLAIN SELECT city, ROUND(AVG(points), 2) FROM teams GROUP BY city;

-- фільтр варіанта 20 (?city=...)
EXPLAIN SELECT id, name, city, points FROM teams WHERE city = 'Місто 7';

-- повний список без WHERE: індекс не допоможе (type=ALL) — тут виграє кеш
EXPLAIN SELECT id, name, city, points FROM teams;

-- standings
EXPLAIN SELECT id, name, city, points FROM teams ORDER BY points DESC, name ASC LIMIT 100;