--Спортивный сайт. База данных

DROP DATABASE IF EXISTS sport_site;
CREATE DATABASE sport_site CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sport_site;

-- Таблица пользователей
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    avatar VARCHAR(255) DEFAULT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Таблица соревнований
CREATE TABLE competitions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    sport_type VARCHAR(100) NOT NULL,
    description TEXT,
    logo VARCHAR(255) DEFAULT NULL,
    start_date DATE,
    end_date DATE,
    status ENUM('upcoming', 'active', 'finished') DEFAULT 'upcoming',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Таблица команд
CREATE TABLE teams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    city VARCHAR(100),
    country VARCHAR(100) DEFAULT 'Россия',
    founded_year INT,
    logo VARCHAR(255) DEFAULT NULL,
    cover_image VARCHAR(255) DEFAULT NULL,
    description TEXT,
    coach VARCHAR(200),
    stadium VARCHAR(200),
    website VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Связь команд и соревнований
CREATE TABLE competition_teams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    competition_id INT NOT NULL,
    team_id INT NOT NULL,
    FOREIGN KEY (competition_id) REFERENCES competitions(id) ON DELETE CASCADE,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
    UNIQUE KEY unique_comp_team (competition_id, team_id)
) ENGINE=InnoDB;

-- Турнирные таблицы
CREATE TABLE standings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    competition_id INT NOT NULL,
    team_id INT NOT NULL,
    position INT DEFAULT 0,
    played INT DEFAULT 0,
    wins INT DEFAULT 0,
    draws INT DEFAULT 0,
    losses INT DEFAULT 0,
    goals_for INT DEFAULT 0,
    goals_against INT DEFAULT 0,
    points INT DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (competition_id) REFERENCES competitions(id) ON DELETE CASCADE,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
    UNIQUE KEY unique_standing (competition_id, team_id)
) ENGINE=InnoDB;

-- Трансляции
CREATE TABLE broadcasts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    competition_id INT NOT NULL,
    home_team_id INT NOT NULL,
    away_team_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    match_date DATETIME NOT NULL,
    venue VARCHAR(200),
    home_score INT DEFAULT 0,
    away_score INT DEFAULT 0,
    status ENUM('upcoming', 'live', 'finished') DEFAULT 'upcoming',
    image VARCHAR(255) DEFAULT NULL,
    views_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (competition_id) REFERENCES competitions(id) ON DELETE CASCADE,
    FOREIGN KEY (home_team_id) REFERENCES teams(id) ON DELETE CASCADE,
    FOREIGN KEY (away_team_id) REFERENCES teams(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- События трансляции
CREATE TABLE broadcast_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    broadcast_id INT NOT NULL,
    minute INT,
    event_type ENUM('goal', 'card', 'substitution', 'info', 'start', 'end', 'halftime', 'var', 'penalty') DEFAULT 'info',
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (broadcast_id) REFERENCES broadcasts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Комментарии
CREATE TABLE comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    broadcast_id INT NOT NULL,
    content TEXT NOT NULL,
    likes_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (broadcast_id) REFERENCES broadcasts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Пользователи
INSERT INTO users (username, email, password, role) VALUES 
('admin', 'admin@sport.local', '$2y$12$ht096qByNJFsG1QG//efAOpKEBo/9rMAWd1n3kHzmkSjCt42slj1.', 'admin'),
('Иван_Болельщик', 'ivan@mail.ru', '$2y$12$ArY5rkNPP3LCB5GxYXVcE.93NgnFn9fOA3jBUZfwB4IQO.t4mJSSK', 'user'),
('SportFan2024', 'fan@gmail.com', '$2y$12$ArY5rkNPP3LCB5GxYXVcE.93NgnFn9fOA3jBUZfwB4IQO.t4mJSSK', 'user'),
('RedWhite_Ultra', 'ultra@yandex.ru', '$2y$12$ArY5rkNPP3LCB5GxYXVcE.93NgnFn9fOA3jBUZfwB4IQO.t4mJSSK', 'user'),
('ZenitForever', 'zenit@mail.ru', '$2y$12$ArY5rkNPP3LCB5GxYXVcE.93NgnFn9fOA3jBUZfwB4IQO.t4mJSSK', 'user'),
('HockeyLover', 'hockey@gmail.com', '$2y$12$ArY5rkNPP3LCB5GxYXVcE.93NgnFn9fOA3jBUZfwB4IQO.t4mJSSK', 'user'),
('BasketKing', 'basket@mail.ru', '$2y$12$ArY5rkNPP3LCB5GxYXVcE.93NgnFn9fOA3jBUZfwB4IQO.t4mJSSK', 'user'),
('VolleyMaster', 'volley@yandex.ru', '$2y$12$ArY5rkNPP3LCB5GxYXVcE.93NgnFn9fOA3jBUZfwB4IQO.t4mJSSK', 'user');

-- Соревнования (разные виды спорта)
INSERT INTO competitions (name, sport_type, description, start_date, end_date, status) VALUES
('Чемпионат России по футболу 2025/26', 'Футбол', 'Российская Премьер-Лига — высший дивизион в системе футбольных лиг России. 16 лучших клубов страны борются за звание чемпиона.', '2025-07-15', '2026-05-30', 'active'),
('Кубок России по футболу 2025/26', 'Футбол', 'Главный кубковый турнир российского футбола. Участвуют клубы всех лиг — от премьер-лиги до любительских команд.', '2025-09-01', '2026-05-15', 'active'),
('КХЛ 2025/26', 'Хоккей', 'Континентальная хоккейная лига — международная хоккейная лига, объединяющая клубы из России, Беларуси, Казахстана и Китая.', '2025-09-01', '2026-04-30', 'active'),
('Единая лига ВТБ 2025/26', 'Баскетбол', 'Объединённый чемпионат по баскетболу. Сильнейшие клубы России, Беларуси, Казахстана и Эстонии.', '2025-10-01', '2026-06-15', 'active'),
('Суперлига по волейболу 2025/26', 'Волейбол', 'Чемпионат России по волейболу среди мужских команд. Сильнейшие волейбольные клубы страны.', '2025-10-15', '2026-05-01', 'active'),
('Чемпионат мира по биатлону 2026', 'Биатлон', 'Главный старт сезона в биатлоне. Лучшие спортсмены мира соревнуются в Антхольце, Италия.', '2026-02-10', '2026-02-21', 'upcoming'),
('Лига Чемпионов УЕФА 2025/26', 'Футбол', 'Главный клубный турнир Европы. 36 лучших команд континента борются за самый престижный трофей.', '2025-09-17', '2026-05-30', 'active'),
('Чемпионат России по теннису 2026', 'Теннис', 'Национальный чемпионат по теннису среди профессионалов.', '2026-06-01', '2026-06-14', 'upcoming');

-- Футбольные команды
INSERT INTO teams (name, city, country, founded_year, description, coach, stadium, website) VALUES
('Спартак', 'Москва', 'Россия', 1922, 'Один из самых титулованных и популярных клубов России. 12-кратный чемпион СССР, 10-кратный чемпион России. Известен страстными болельщиками и богатой историей.', 'Гильермо Абаскаль', 'Открытие Банк Арена (45 000)', 'https://spartak.com'),
('ЦСКА', 'Москва', 'Россия', 1911, 'Армейский футбольный клуб с богатейшей историей. 7-кратный чемпион СССР, 6-кратный чемпион России. Обладатель Кубка УЕФА 2005.', 'Владимир Федотов', 'ВЭБ Арена (30 000)', 'https://cska.ru'),
('Зенит', 'Санкт-Петербург', 'Россия', 1925, 'Самый титулованный клуб России последнего десятилетия. 6-кратный чемпион России подряд (2018-2023). Обладатель Кубка УЕФА и Суперкубка УЕФА.', 'Сергей Семак', 'Газпром Арена (68 000)', 'https://fc-zenit.ru'),
('Локомотив', 'Москва', 'Россия', 1936, 'Железнодорожный клуб с преданными болельщиками. 3-кратный чемпион России. Известен своей академией и молодыми талантами.', 'Михаил Галактионов', 'РЖД Арена (27 000)', 'https://fclm.ru'),
('Динамо', 'Москва', 'Россия', 1923, 'Один из старейших клубов страны с великой историей. 11-кратный чемпион СССР. Легендарный Лев Яшин — воспитанник клуба.', 'Марцел Личка', 'ВТБ Арена (26 000)', 'https://fcdynamo.ru'),
('Краснодар', 'Краснодар', 'Россия', 2008, 'Молодой амбициозный клуб с современной инфраструктурой. Один из красивейших стадионов Европы. Сильная академия.', 'Владимир Ивич', 'Стадион Краснодар (34 000)', 'https://fckrasnodar.ru'),
('Ростов', 'Ростов-на-Дону', 'Россия', 1930, 'Южный клуб с богатыми традициями. Финалист Кубка России, участник Лиги Чемпионов.', 'Валерий Карпин', 'Ростов Арена (45 000)', 'https://fc-rostov.ru'),
('Рубин', 'Казань', 'Россия', 1958, 'Двукратный чемпион России (2008, 2009). Клуб из столицы Татарстана с амбициозными планами.', 'Рашид Рахимов', 'Ак Барс Арена (45 000)', 'https://rubin-kazan.ru');

-- Хоккейные команды
INSERT INTO teams (name, city, country, founded_year, description, coach, stadium) VALUES
('СКА', 'Санкт-Петербург', 'Россия', 1946, 'Один из сильнейших клубов КХЛ. Двукратный обладатель Кубка Гагарина. Звёздный состав и мощная поддержка.', 'Роман Ротенберг', 'Ледовый дворец (12 300)'),
('ЦСКА Москва (хоккей)', 'Москва', 'Россия', 1946, 'Легендарный армейский хоккейный клуб. Рекордсмен по титулам в советском хоккее. Трёхкратный обладатель Кубка Гагарина.', 'Сергей Фёдоров', 'ЦСКА Арена (12 100)'),
('Ак Барс', 'Казань', 'Россия', 1956, 'Трёхкратный обладатель Кубка Гагарина. Один из самых стабильных клубов лиги с отличной школой.', 'Зинэтула Билялетдинов', 'Татнефть Арена (10 000)'),
('Металлург', 'Магнитогорск', 'Россия', 1950, 'Двукратный обладатель Кубка Гагарина. Клуб из хоккейного города с великими традициями.', 'Андрей Разин', 'Арена Металлург (7 700)');

-- Баскетбольные команды
INSERT INTO teams (name, city, country, founded_year, description, coach, stadium) VALUES
('ЦСКА Москва (баскетбол)', 'Москва', 'Россия', 1924, 'Самый титулованный баскетбольный клуб Европы. 8-кратный победитель Евролиги. Легенда российского баскетбола.', 'Димитрис Итудис', 'Мегаспорт (14 000)'),
('Зенит (баскетбол)', 'Санкт-Петербург', 'Россия', 2014, 'Молодой амбициозный клуб. Участник Евролиги. Быстро прогрессирует и привлекает звёзд.', 'Хави Паскуаль', 'Сибур Арена (7 000)'),
('УНИКС', 'Казань', 'Россия', 1991, 'Один из сильнейших клубов России. Чемпион Еврокубка. Стабильно выступает в еврокубках.', 'Велимир Перасович', 'Баскет-холл (7 500)'),
('Локомотив-Кубань', 'Краснодар', 'Россия', 1946, 'Клуб с большой историей. Участник Евролиги. Сильный состав и амбиции.', 'Эмануэле Молин', 'Баскет-холл Краснодар (3 000)');

-- Волейбольные команды
INSERT INTO teams (name, city, country, founded_year, description, coach, stadium) VALUES
('Зенит (волейбол)', 'Казань', 'Россия', 1999, 'Многократный чемпион России. Победитель Лиги чемпионов. Один из сильнейших клубов мира.', 'Алексей Вербов', 'Центр волейбола (6 000)'),
('Динамо (волейбол)', 'Москва', 'Россия', 1923, 'Легендарный волейбольный клуб с богатой историей. Многократный чемпион СССР и России.', 'Константин Брянский', 'Дворец спорта Динамо (5 000)'),
('Локомотив (волейбол)', 'Новосибирск', 'Россия', 1977, 'Сильный сибирский клуб. Регулярный участник еврокубков. Отличная школа волейбола.', 'Пламен Константинов', 'ЛДС Сибирь (7 000)'),
('Белогорье', 'Белгород', 'Россия', 1976, 'Один из самых титулованных клубов России. 10-кратный чемпион страны.', 'Борис Колчин', 'Космос (5 000)');

-- Связь команд с соревнованиями
INSERT INTO competition_teams (competition_id, team_id) VALUES
-- РПЛ (футбол)
(1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6), (1, 7), (1, 8),
-- Кубок России (футбол)
(2, 1), (2, 2), (2, 3), (2, 4), (2, 5), (2, 6), (2, 7), (2, 8),
-- КХЛ (хоккей)
(3, 9), (3, 10), (3, 11), (3, 12),
-- ВТБ (баскетбол)
(4, 13), (4, 14), (4, 15), (4, 16),
-- Суперлига (волейбол)
(5, 17), (5, 18), (5, 19), (5, 20),
-- Лига Чемпионов
(7, 3);

-- Турнирная таблица РПЛ
INSERT INTO standings (competition_id, team_id, played, wins, draws, losses, goals_for, goals_against, points) VALUES
(1, 3, 22, 17, 3, 2, 52, 14, 54),
(1, 1, 22, 15, 4, 3, 45, 19, 49),
(1, 2, 22, 14, 5, 3, 41, 18, 47),
(1, 6, 22, 13, 4, 5, 38, 22, 43),
(1, 4, 22, 11, 6, 5, 33, 24, 39),
(1, 5, 22, 10, 5, 7, 31, 28, 35),
(1, 7, 22, 8, 7, 7, 29, 30, 31),
(1, 8, 22, 7, 6, 9, 25, 32, 27);

-- Турнирная таблица КХЛ
INSERT INTO standings (competition_id, team_id, played, wins, draws, losses, goals_for, goals_against, points) VALUES
(3, 9, 50, 35, 0, 15, 180, 120, 70),
(3, 10, 50, 33, 0, 17, 165, 115, 66),
(3, 11, 50, 30, 0, 20, 155, 130, 60),
(3, 12, 50, 28, 0, 22, 145, 140, 56);

-- Трансляции (много матчей)
INSERT INTO broadcasts (competition_id, home_team_id, away_team_id, title, match_date, venue, home_score, away_score, status, views_count) VALUES
-- Футбол
(1, 1, 3, 'Спартак — Зенит', '2026-01-26 19:00:00', 'Открытие Банк Арена', 2, 1, 'finished', 45230),
(1, 2, 4, 'ЦСКА — Локомотив', '2026-01-27 17:00:00', 'ВЭБ Арена', 0, 0, 'upcoming', 0),
(1, 5, 6, 'Динамо — Краснодар', '2026-01-28 19:30:00', 'ВТБ Арена', 0, 0, 'upcoming', 0),
(1, 3, 1, 'Зенит — Спартак', '2026-02-02 18:00:00', 'Газпром Арена', 0, 0, 'upcoming', 0),
(1, 7, 8, 'Ростов — Рубин', '2026-01-29 14:00:00', 'Ростов Арена', 0, 0, 'upcoming', 0),
(1, 6, 2, 'Краснодар — ЦСКА', '2026-02-05 20:00:00', 'Стадион Краснодар', 0, 0, 'upcoming', 0),
-- Хоккей
(3, 9, 10, 'СКА — ЦСКА', '2026-01-26 19:30:00', 'Ледовый дворец', 3, 2, 'finished', 28450),
(3, 11, 12, 'Ак Барс — Металлург', '2026-01-27 19:00:00', 'Татнефть Арена', 0, 0, 'upcoming', 0),
(3, 10, 9, 'ЦСКА — СКА', '2026-01-30 19:30:00', 'ЦСКА Арена', 0, 0, 'upcoming', 0),
-- Баскетбол
(4, 13, 14, 'ЦСКА — Зенит', '2026-01-26 18:00:00', 'Мегаспорт', 88, 82, 'finished', 12340),
(4, 15, 16, 'УНИКС — Локомотив-Кубань', '2026-01-28 19:00:00', 'Баскет-холл', 0, 0, 'upcoming', 0),
-- Волейбол
(5, 17, 18, 'Зенит Казань — Динамо', '2026-01-27 18:00:00', 'Центр волейбола', 3, 1, 'finished', 8920),
(5, 19, 20, 'Локомотив — Белогорье', '2026-01-29 17:00:00', 'ЛДС Сибирь', 0, 0, 'upcoming', 0);

-- События для футбольного матча Спартак - Зенит
INSERT INTO broadcast_events (broadcast_id, minute, event_type, message) VALUES
(1, 0, 'start', '⚽ Матч начался! Главное дерби российского футбола! Стадион гудит от 45 тысяч болельщиков. Спартак в красно-белом, Зенит в традиционном синем.'),
(1, 8, 'info', 'Зенит владеет мячом, но Спартак компактно обороняется. Малком пытается обострить на правом фланге.'),
(1, 15, 'info', '🔥 Опасный момент! Промес бьёт из-за штрафной — мяч летит рядом со штангой!'),
(1, 23, 'goal', '⚽ ГОООЛ! 1:0! СПАРТАК ОТКРЫВАЕТ СЧЁТ! Соболев замыкает подачу с углового мощным ударом головой! Трибуны взрываются!'),
(1, 28, 'info', 'Зенит пытается отыграться. Клаудиньо опасно бьёт — вратарь Спартака в прыжке переводит на угловой!'),
(1, 35, 'card', '🟨 Жёлтая карточка Барриосу (Зенит) за грубый подкат на Промесе. Справедливое решение.'),
(1, 42, 'info', 'Добавленное время первого тайма. Напряжённая борьба в центре поля.'),
(1, 45, 'halftime', '⏸️ Конец первого тайма! Спартак 1:0 Зенит. Хозяева заслуженно впереди благодаря голу Соболева.'),
(1, 46, 'start', '▶️ Начало второго тайма. Семак произвёл две замены — вышли Сергеев и Мостовой.'),
(1, 52, 'info', 'Зенит прибавил в движении! Давление на ворота Спартака усиливается.'),
(1, 55, 'goal', '⚽ ГОООЛ! 1:1! ЗЕНИТ СРАВНИВАЕТ! Клаудиньо головой замыкает навес Дугласа Сантоса! Красивый гол!'),
(1, 63, 'var', '📺 VAR проверяет положение вне игры... Гол засчитан! Всё чисто.'),
(1, 68, 'substitution', '🔄 Замена в Спартаке: Игнатов вместо уставшего Мартинса.'),
(1, 72, 'info', '🔥 Какой момент! Промес выходит один на один, но Кержаков спасает Зенит!'),
(1, 78, 'card', '🟨 Жёлтая карточка Чистякову (Зенит) за фол последней надежды.'),
(1, 84, 'goal', '⚽ ГОООООЛ! 2:1! СПАРТАК ВЫРЫВАЕТ ПОБЕДУ! Промес! Гениальный удар в дальний угол с острого угла! НЕВЕРОЯТНО!'),
(1, 88, 'info', 'Зенит бросает все силы вперёд! Спартак обороняется всей командой.'),
(1, 90, 'info', '⏱️ 4 минуты добавленного времени! Нервная концовка!'),
(1, 94, 'end', '🏁 ФИНАЛЬНЫЙ СВИСТОК! СПАРТАК ПОБЕЖДАЕТ 2:1! Фантастическая игра, фантастическая атмосфера! Промес — герой матча!');

-- События для хоккейного матча СКА - ЦСКА
INSERT INTO broadcast_events (broadcast_id, minute, event_type, message) VALUES
(7, 0, 'start', '🏒 Матч начался! Армейское дерби КХЛ! СКА против ЦСКА в битве за лидерство в конференции!'),
(7, 5, 'info', 'Высокий темп с первых минут. Обе команды играют жёстко, много силовых приёмов.'),
(7, 8, 'goal', '🚨 ГОООЛ! 1:0 СКА! Шипачёв открывает счёт броском в касание! Классическая комбинация!'),
(7, 15, 'penalty', '2 минуты штрафа ЦСКА. Удаление за задержку клюшкой.'),
(7, 17, 'goal', '🚨 ГОООЛ! 2:0 СКА! Реализация большинства! Гусев точен с пятачка!'),
(7, 25, 'goal', '🚨 ГОООЛ! 2:1! ЦСКА сокращает отставание! Окулов забивает в контратаке!'),
(7, 40, 'info', '⏸️ Конец второго периода. СКА ведёт 2:1. Напряжённая борьба продолжается.'),
(7, 48, 'goal', '🚨 ГОООЛ! 2:2! ЦСКА сравнивает! Капризов с острого угла застаёт врасплох вратаря!'),
(7, 55, 'penalty', '2 минуты штрафа СКА за атаку игрока, не владеющего шайбой.'),
(7, 58, 'goal', '🚨 ГОООЛ! 3:2 СКА! В меньшинстве! Шипачёв оформляет дубль в контратаке! НЕВЕРОЯТНО!'),
(7, 60, 'end', '🏁 Матч окончен! СКА побеждает ЦСКА 3:2! Шипачёв — звезда матча с двумя голами!');

-- События для баскетбольного матча
INSERT INTO broadcast_events (broadcast_id, minute, event_type, message) VALUES
(10, 0, 'start', '🏀 Начало матча! ЦСКА против Зенита — главное противостояние Единой лиги ВТБ!'),
(10, 5, 'info', 'ЦСКА начинает активно — серия из трёх трёхочковых! 12:4'),
(10, 10, 'info', 'Зенит сокращает отставание. Воронцевич набирает 8 очков подряд. 18:16'),
(10, 20, 'halftime', '⏸️ Конец первой половины. ЦСКА 42:38 Зенит. Плотная борьба!'),
(10, 30, 'info', 'Третья четверть — ЦСКА уходит в отрыв. Хайнс доминирует под кольцом. 68:58'),
(10, 40, 'end', '🏁 Финальная сирена! ЦСКА 88:82 Зенит! Отличная игра обеих команд!');

-- Комментарии к матчам
INSERT INTO comments (user_id, broadcast_id, content, likes_count, created_at) VALUES
-- Комментарии к Спартак - Зенит
(2, 1, 'Какой матч! Давно такого не видел! Спартак чемпион! 🔴⚪', 45, '2026-01-26 19:25:00'),
(3, 1, 'Промес — лучший легионер РПЛ! Гений!', 38, '2026-01-26 19:45:00'),
(4, 1, 'Красно-белые, вперёд! Это наш год! 💪', 52, '2026-01-26 19:50:00'),
(5, 1, 'Несправедливо... Судья помогал Спартаку весь матч', 12, '2026-01-26 20:00:00'),
(2, 1, 'Соболев — машина! Как он забил головой — это было мощно!', 29, '2026-01-26 20:05:00'),
(3, 1, 'Атмосфера на стадионе просто огонь! Хочу на следующий матч!', 33, '2026-01-26 20:10:00'),
(4, 1, 'Вторая половина была нервной. Думал, не выстоим!', 18, '2026-01-26 20:15:00'),
(6, 1, 'Классный матч! Обе команды старались. Футбол победил!', 41, '2026-01-26 20:20:00'),
-- Комментарии к СКА - ЦСКА (хоккей)
(6, 7, 'Шипачёв — легенда! Два гола, один в меньшинстве! 🏒', 67, '2026-01-26 21:30:00'),
(3, 7, 'Хоккей высочайшего уровня! КХЛ лучшая лига мира после НХЛ!', 44, '2026-01-26 21:35:00'),
(2, 7, 'Гол в меньшинстве — это что-то невероятное!', 39, '2026-01-26 21:40:00'),
(5, 7, 'ЦСКА заслуживал как минимум ничью. Горько...', 15, '2026-01-26 21:45:00'),
-- Комментарии к баскетболу
(7, 10, 'ЦСКА снова лучший! Евролига ждёт! 🏀', 28, '2026-01-26 20:00:00'),
(3, 10, 'Хайнс — доминатор! Как он играл под кольцом — класс!', 22, '2026-01-26 20:05:00'),
-- Комментарии к волейболу
(8, 12, 'Зенит Казань непобедим дома! 💪', 19, '2026-01-27 20:30:00'),
(3, 12, 'Волейбол в Казани — это всегда праздник!', 15, '2026-01-27 20:35:00');

-- Обновление логотипов для всех команд ЦСКА
UPDATE teams SET logo = 'uploads/teams/cska_logo.png' WHERE name LIKE 'ЦСКА%';

-- Обновление логотипа для команды УНИКС
UPDATE teams SET logo = 'uploads/teams/unics_logo.png' WHERE name = 'УНИКС';

-- Обновление логотипа для команды Спартак
UPDATE teams SET logo = 'uploads/teams/spartak_logo.png' WHERE name = 'Спартак';

-- Обновление логотипа для команды СКА
UPDATE teams SET logo = 'uploads/teams/ska_logo.png' WHERE name = 'СКА';

-- Обновление логотипа для команды Ростов
UPDATE teams SET logo = 'uploads/teams/rostov_logo.png' WHERE name = 'Ростов';

-- Обновление логотипа для команды Рубин
UPDATE teams SET logo = 'uploads/teams/rubin_logo.png' WHERE name = 'Рубин';

-- Обновление логотипа для команды Металлург
UPDATE teams SET logo = 'uploads/teams/metallurg_logo.png' WHERE name = 'Металлург';

-- Обновление логотипа для команды Локомотив-Кубань
UPDATE teams SET logo = 'uploads/teams/lokomotiv_kuban_logo.png' WHERE name = 'Локомотив-Кубань';

-- Обновление логотипа для команды Локомотив (волейбол)
UPDATE teams SET logo = 'uploads/teams/lokomotiv_volleyball_logo.png' WHERE name = 'Локомотив (волейбол)';

-- Обновление логотипа для команды Локомотив (футбол)
UPDATE teams SET logo = 'uploads/teams/lokomotiv_logo.png' WHERE name = 'Локомотив';

-- Обновление логотипа для команды Краснодар
UPDATE teams SET logo = 'uploads/teams/krasnodar_logo.png' WHERE name = 'Краснодар';

-- Обновление логотипов для всех команд Зенит
UPDATE teams SET logo = 'uploads/teams/zenit_logo.png' WHERE name LIKE 'Зенит%';

-- Обновление логотипов для всех команд Динамо
UPDATE teams SET logo = 'uploads/teams/dynamo_logo.png' WHERE name LIKE 'Динамо%';

-- Обновление логотипа для команды Белогорье
UPDATE teams SET logo = 'uploads/teams/belogorie_logo.png' WHERE name = 'Белогорье';

-- Обновление логотипа для команды Ак Барс
UPDATE teams SET logo = 'uploads/teams/ak_bars_logo.png' WHERE name = 'Ак Барс';

-- Обновление обложки для команды Ак Барс
UPDATE teams SET cover_image = 'uploads/teams/ak_bars_cover.jpg' WHERE name = 'Ак Барс';

-- Обновление обложки для команды Белогорье
UPDATE teams SET cover_image = 'uploads/teams/belogorie_cover.jpg' WHERE name = 'Белогорье';

-- Обновление обложки для команды Динамо
UPDATE teams SET cover_image = 'uploads/teams/dynamo_cover.jpg' WHERE name = 'Динамо';

-- Обновление обложки для команды Динамо (волейбол)
UPDATE teams SET cover_image = 'uploads/teams/dynamo_volleyball_cover.jpg' WHERE name = 'Динамо (волейбол)';

-- Обновление обложки для команды Зенит (волейбол)
UPDATE teams SET cover_image = 'uploads/teams/zenit_volleyball_cover.jpg' WHERE name = 'Зенит (волейбол)';

-- Обновление обложки для команды Зенит (баскетбол)
UPDATE teams SET cover_image = 'uploads/teams/zenit_basketball_cover.jpg' WHERE name = 'Зенит (баскетбол)';

-- Обновление обложки для команды Зенит (футбол)
UPDATE teams SET cover_image = 'uploads/teams/zenit_cover.jpg' WHERE name = 'Зенит';

-- Обновление обложки для команды Краснодар
UPDATE teams SET cover_image = 'uploads/teams/krasnodar_cover.jpg' WHERE name = 'Краснодар';

-- Обновление обложки для команды Локомотив
UPDATE teams SET cover_image = 'uploads/teams/lokomotiv_cover.jpg' WHERE name = 'Локомотив';

-- Обновление обложки для команды Локомотив (волейбол)
UPDATE teams SET cover_image = 'uploads/teams/lokomotiv_volleyball_cover.jpg' WHERE name = 'Локомотив (волейбол)';

-- Обновление обложки для команды Локомотив-Кубань
UPDATE teams SET cover_image = 'uploads/teams/lokomotiv_kuban_cover.jpg' WHERE name = 'Локомотив-Кубань';

-- Обновление обложки для команды Металлург
UPDATE teams SET cover_image = 'uploads/teams/metallurg_cover.jpg' WHERE name = 'Металлург';

-- Обновление обложки для команды Ростов
UPDATE teams SET cover_image = 'uploads/teams/rostov_cover.jpg' WHERE name = 'Ростов';

-- Обновление обложки для команды Рубин
UPDATE teams SET cover_image = 'uploads/teams/rubin_cover.jpg' WHERE name = 'Рубин';

-- Обновление обложки для команды СКА
UPDATE teams SET cover_image = 'uploads/teams/ska_cover.jpg' WHERE name = 'СКА';

-- Обновление обложки для команды Спартак
UPDATE teams SET cover_image = 'uploads/teams/spartak_cover.jpg' WHERE name = 'Спартак';

-- Обновление обложки для команды УНИКС
UPDATE teams SET cover_image = 'uploads/teams/unics_cover.jpg' WHERE name = 'УНИКС';

-- Обновление обложки для команды ЦСКА
UPDATE teams SET cover_image = 'uploads/teams/cska_cover.jpg' WHERE name = 'ЦСКА';

-- Обновление обложки для команды ЦСКА Москва (баскетбол)
UPDATE teams SET cover_image = 'uploads/teams/cska_basketball_cover.jpg' WHERE name = 'ЦСКА Москва (баскетбол)';

-- Обновление обложки для команды ЦСКА Москва (хоккей)
UPDATE teams SET cover_image = 'uploads/teams/cska_hockey_cover.jpg' WHERE name = 'ЦСКА Москва (хоккей)';

-- КАРТИНКИ ТУРНИРОВ
UPDATE competitions SET cover_image = 'uploads/competitions/russian_premier_league_2025_26.jpg' WHERE name LIKE '%Чемпионат России по футболу%';
UPDATE competitions SET cover_image = 'uploads/competitions/russian_cup_2025_26.jpg' WHERE name LIKE '%Кубок России%';
UPDATE competitions SET cover_image = 'uploads/competitions/khl_2025_26.jpg' WHERE name LIKE '%КХЛ%';
UPDATE competitions SET cover_image = 'uploads/competitions/vtb_league_2025_26.jpg' WHERE name LIKE '%ВТБ%';
UPDATE competitions SET cover_image = 'uploads/competitions/volleyball_superleague_2025_26.jpg' WHERE name LIKE '%Суперлига по волейболу%';
UPDATE competitions SET cover_image = 'uploads/competitions/biathlon_world_championship_2026.jpg' WHERE name LIKE '%биатлон%';
UPDATE competitions SET cover_image = 'uploads/competitions/uefa_champions_league_2025_26.jpg' WHERE name LIKE '%Лига Чемпионов%';
UPDATE competitions SET cover_image = 'uploads/competitions/russian_tennis_championship_2026.jpg' WHERE name LIKE '%теннис%';

-- ИНДЕКСЫ ДЛЯ ОПТИМИЗАЦИИ
CREATE INDEX idx_broadcasts_status ON broadcasts(status);
CREATE INDEX idx_broadcasts_match_date ON broadcasts(match_date);
CREATE INDEX idx_competitions_status ON competitions(status);
CREATE INDEX idx_competitions_sport_type ON competitions(sport_type);
CREATE INDEX idx_comments_broadcast_id ON comments(broadcast_id);
CREATE INDEX idx_comments_created_at ON comments(created_at);
CREATE INDEX idx_broadcast_events_broadcast_id ON broadcast_events(broadcast_id);

