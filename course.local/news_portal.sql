-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Хост: MySQL-8.4:3306
-- Время создания: Дек 21 2026 г., 07:34
-- Версия сервера: 8.4.8
-- Версия PHP: 8.5.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `news_portal`
--

-- --------------------------------------------------------

--
-- Структура таблицы `articles`
--

CREATE TABLE `articles` (
  `id` int NOT NULL,
  `author_id` int NOT NULL,
  `category_id` int NOT NULL,
  `title` varchar(255) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `content` longtext NOT NULL,
  `image` varchar(255) NOT NULL,
  `status` enum('draft','pending','active','removed') NOT NULL DEFAULT 'pending',
  `is_premium` tinyint(1) NOT NULL DEFAULT '0',
  `rejection_reason` text,
  `cannot_resubmit` tinyint(1) NOT NULL DEFAULT '0',
  `views` int NOT NULL DEFAULT '0',
  `is_deleted` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `published_at` datetime DEFAULT NULL,
  `moderated_at` datetime DEFAULT NULL,
  `moderated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `articles`
--

INSERT INTO `articles` (`id`, `author_id`, `category_id`, `title`, `subtitle`, `content`, `image`, `status`, `is_premium`, `rejection_reason`, `cannot_resubmit`, `views`, `is_deleted`, `created_at`, `updated_at`, `published_at`, `moderated_at`, `moderated_by`) VALUES
(3, 3, 1, 'fwejkhewrkjihd', 'lksdffjljsdlfj', 'lksdfjlsdjfopsdjfosdjfoisdjfiosdjfvsdf', 'art_6b23b594541c1.jpg', 'removed', 0, 'фывфвфвфывфыв', 1, 5, 1, '2026-12-17 16:12:36', '2026-12-17 16:49:39', '2026-12-17 16:13:06', '2026-12-17 16:14:57', 1),
(4, 3, 2, 'dsfkhjsdkjlh', 'sdlkfsdjfl', 'dsfsdlkfjsdlfjsdlkfasdadlkajsdl ajold ajslkdajsldjalk djasl;d jqw', 'art_6b23b71f85641.jpg', 'removed', 0, 'dcsjkhgiuhsdfoi', 0, 3, 1, '2026-12-17 16:19:11', '2026-12-17 16:49:39', '2026-12-17 16:19:36', '2026-12-17 16:20:01', 1),
(5, 3, 6, 'asdasdadasdasdasdasd', 'fsdfsdfsdfsdfsdfd', 'sdaf sad;lkfkjsadolfj saldkfjoklasd jfklasd jf', 'art_6b23b82b200fd.jpg', 'active', 0, NULL, 0, 2, 1, '2026-12-17 16:23:39', '2026-12-17 16:49:39', '2026-12-17 16:23:42', '2026-12-17 16:23:42', 1),
(7, 8, 1, 'Новая реформа местного самоуправления', 'Что изменится для регионов в ближайший год', 'Правительство объявило о начале масштабной реформы местного самоуправления. Основные изменения коснутся распределения бюджетов между федеральным центром и регионами.\r\n\r\nПо словам представителей профильного министерства, реформа рассчитана на три года и включает несколько этапов. Первый этап стартует уже в следующем квартале.\r\n\r\nЭксперты отмечают, что подобные инициативы требуют тщательной проработки и согласования с региональными властями.', 'seed_1.svg', 'active', 1, NULL, 0, 347, 0, '2026-12-15 20:02:46', '2026-12-20 23:19:42', '2026-12-15 20:02:46', '2026-12-15 20:02:46', 6),
(8, 8, 2, 'Центральный банк сохранил ключевую ставку', 'Решение регулятора совпало с ожиданиями аналитиков', 'На очередном заседании совета директоров Центральный банк принял решение сохранить ключевую ставку на прежнем уровне.\r\n\r\nВ комментарии регулятор отметил, что текущий уровень ставки позволяет поддерживать баланс между сдерживанием инфляции и стимулированием экономического роста.\r\n\r\nАналитики ожидают, что следующее решение может быть принято уже на ближайшем заседании, если инфляционные показатели продолжат снижаться.', 'article2.jpg', 'active', 1, NULL, 0, 297, 0, '2026-12-17 20:02:46', '2026-12-21 07:07:03', '2026-12-17 20:02:46', '2026-12-17 20:02:46', 6),
(9, 9, 3, 'Открыт новый способ хранения данных', 'Технология обещает снизить энергопотребление в 5 раз', 'Международная группа исследователей представила новый метод хранения данных, основанный на использовании магнитных наноструктур.\r\n\r\nПо заявлению авторов, технология позволяет не только увеличить плотность записи, но и снизить энергопотребление в несколько раз по сравнению с современными жёсткими дисками.\r\n\r\nКоммерциализация разработки ожидается в течение ближайших пяти лет.', 'seed_3.svg', 'active', 0, NULL, 0, 168, 0, '2026-12-18 20:02:46', '2026-12-21 02:54:35', '2026-12-18 20:02:46', '2026-12-18 20:02:46', 7),
(10, 8, 5, 'Чемпионат мира: итоги первого дня', 'Сборная России начала турнир с уверенной победы', 'Первый день чемпионата мира принёс сборной России уверенную победу со счётом 3:1. Матч прошёл на центральном стадионе при полных трибунах.\r\n\r\nГлавный тренер отметил слаженную игру команды и высокую самоотдачу футболистов. Следующий матч сборная проведёт через три дня.', 'seed_4.svg', 'active', 0, NULL, 0, 417, 0, '2026-12-14 20:02:46', '2026-12-21 03:21:41', '2026-12-14 20:02:46', '2026-12-14 20:02:46', 6),
(11, 9, 4, 'Выставка современного искусства открылась в столице', 'Экспозиция объединяет работы 40 художников', 'В главном выставочном зале столицы открылась ежегодная выставка современного искусства. В экспозицию вошли работы более 40 художников из разных регионов страны.\r\n\r\nВыставка продлится до конца месяца. Вход свободный для всех желающих.', 'seed_5.svg', 'active', 0, NULL, 0, 98, 0, '2026-12-16 20:02:46', '2026-12-16 20:02:46', '2026-12-16 20:02:46', '2026-12-16 20:02:46', 7),
(12, 8, 6, 'Учёные обнаружили новый вид глубоководных рыб', 'Открытие сделано в ходе экспедиции в Тихом океане', 'Международная группа биологов обнаружила новый вид рыб на глубине более 4 километров. Открытие было сделано в ходе трёхмесячной экспедиции в Тихом океане.\r\n\r\nНовый вид получил название в честь руководителя экспедиции. По словам учёных, находка расширяет представления о биоразнообразии глубоководных экосистем.', 'seed_6.svg', 'active', 0, NULL, 0, 242, 0, '2026-12-19 20:02:46', '2026-12-21 03:18:47', '2026-12-19 20:02:46', '2026-12-19 20:02:46', 6),
(13, 9, 1, 'Международный саммит завершился подписанием соглашения', 'Стороны договорились о совместных мерах по борьбе с изменением климата', 'В столице завершился двухдневный международный саммит, посвящённый вопросам климатической политики. По итогам встречи стороны подписали совместное соглашение.\r\n\r\nДокумент предусматривает координацию усилий по сокращению выбросов и обмен технологиями. Следующая встреча запланирована на следующий год.', 'seed_7.svg', 'active', 0, NULL, 0, 188, 0, '2026-12-13 20:02:46', '2026-12-20 20:06:04', '2026-12-13 20:02:46', '2026-12-13 20:02:46', 6),
(14, 5, 2, 'Аналитика: как изменился рынок труда за год', 'Итоги года в цифрах и трендах', 'За последние двенадцать месяцев рынок труда претерпел заметные изменения. Наиболее востребованными остаются специалисты в сфере IT и инженерии.\r\n\r\nСредняя заработная плата в ряде отраслей выросла на 8–12 процентов. Одновременно наблюдается рост числа вакансий в удалённом формате.', 'seed_8.svg', 'active', 0, NULL, 0, 146, 0, '2026-12-10 20:02:46', '2026-12-20 20:05:16', '2026-12-10 20:02:46', '2026-12-10 20:02:46', 6),
(15, 6, 3, 'Обзор: новые стандарты шифрования', 'Что нужно знать разработчикам и пользователям', 'В этом году вступили в силу новые стандарты шифрования, которые затрагивают как корпоративные системы, так и повседневные сервисы.\r\n\r\nОсновное изменение касается перехода на более стойкие алгоритмы. Разработчикам рекомендуется проверить используемые библиотеки на совместимость с новыми требованиями.', 'seed_9.svg', 'active', 0, NULL, 0, 112, 0, '2026-12-12 20:02:46', '2026-12-12 20:02:46', '2026-12-12 20:02:46', '2026-12-12 20:02:46', 7),
(16, 10, 6, 'Почему кошки любят коробки: моё исследование', 'Короткое наблюдение за домашними животными', 'Многие владельцы кошек замечают: стоит оставить пустую коробку — питомец обязательно в неё залезет. Я решил понаблюдать за своими кошками и записать результаты.\r\n\r\nЗа две недели наблюдений выяснилось, что коробка даёт животным ощущение безопасности и помогает им быстрее адаптироваться к новой обстановке. Надеюсь, мои наблюдения будут полезны другим владельцам.', 'seed_10.svg', 'active', 0, NULL, 0, 78, 0, '2026-12-15 20:02:46', '2026-12-15 20:02:46', '2026-12-15 20:02:46', '2026-12-15 20:02:46', 6),
(17, 11, 4, 'Рецензия на новый фильм «Тени будущего»', 'Размышления после просмотра', 'Новый фильм «Тени будущего» вызвал неоднозначную реакцию зрителей. С одной стороны, визуальный ряд и работа оператора заслуживают самых высоких оценок.\r\n\r\nС другой — сценарий местами провисает, а финал оставляет больше вопросов, чем ответов. Тем не менее, фильм стоит посмотреть хотя бы ради атмосферы.', 'seed_11.svg', 'active', 0, NULL, 0, 65, 0, '2026-12-17 20:02:46', '2026-12-17 20:02:46', '2026-12-17 20:02:46', '2026-12-17 20:02:46', 6);

-- --------------------------------------------------------

--
-- Структура таблицы `article_sources`
--

CREATE TABLE `article_sources` (
  `id` int NOT NULL,
  `article_id` int NOT NULL,
  `url` varchar(500) NOT NULL,
  `title` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `article_sources`
--

INSERT INTO `article_sources` (`id`, `article_id`, `url`, `title`) VALUES
(25, 3, 'https://course.local/messages/', NULL),
(27, 4, 'https://course.local/messages/', NULL),
(28, 5, 'https://course.local/messages/', NULL);

-- --------------------------------------------------------

--
-- Структура таблицы `article_tags`
--

CREATE TABLE `article_tags` (
  `article_id` int NOT NULL,
  `tag_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `article_tags`
--

INSERT INTO `article_tags` (`article_id`, `tag_id`) VALUES
(4, 5),
(4, 6),
(4, 7);

-- --------------------------------------------------------

--
-- Структура таблицы `article_views`
--

CREATE TABLE `article_views` (
  `id` int NOT NULL,
  `article_id` int NOT NULL,
  `user_id` int NOT NULL,
  `viewed_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `article_views`
--

INSERT INTO `article_views` (`id`, `article_id`, `user_id`, `viewed_at`) VALUES
(58, 3, 3, '2026-12-17 16:14:11'),
(59, 3, 3, '2026-12-17 16:14:14'),
(60, 3, 1, '2026-12-17 16:14:19'),
(61, 3, 1, '2026-12-17 16:14:22'),
(62, 3, 1, '2026-12-17 16:14:22'),
(66, 4, 3, '2026-12-17 16:19:41'),
(67, 4, 3, '2026-12-17 16:19:44'),
(68, 4, 3, '2026-12-17 16:19:45'),
(69, 5, 3, '2026-12-17 16:24:32'),
(70, 5, 1, '2026-12-17 16:48:26'),
(88, 10, 1, '2026-12-20 20:03:33'),
(89, 12, 1, '2026-12-20 20:04:21'),
(90, 14, 1, '2026-12-20 20:05:16'),
(91, 10, 1, '2026-12-20 20:05:49'),
(92, 7, 1, '2026-12-20 20:05:52'),
(93, 10, 1, '2026-12-20 20:05:58'),
(94, 7, 1, '2026-12-20 20:06:00'),
(95, 13, 1, '2026-12-20 20:06:04'),
(96, 9, 1, '2026-12-20 20:06:06'),
(97, 7, 1, '2026-12-20 20:11:23'),
(98, 12, 1, '2026-12-20 20:27:13'),
(99, 12, 1, '2026-12-20 20:28:31'),
(100, 12, 1, '2026-12-20 20:28:31'),
(101, 12, 1, '2026-12-20 20:28:32'),
(102, 8, 1, '2026-12-20 21:17:31'),
(103, 8, 1, '2026-12-20 21:17:34'),
(104, 8, 1, '2026-12-20 21:17:40'),
(105, 8, 1, '2026-12-20 21:17:41'),
(106, 8, 1, '2026-12-20 21:17:43'),
(107, 8, 1, '2026-12-20 21:17:48'),
(108, 8, 1, '2026-12-20 21:17:48'),
(109, 9, 1, '2026-12-20 22:03:32'),
(110, 9, 1, '2026-12-20 22:46:58'),
(111, 9, 1, '2026-12-20 22:47:01'),
(112, 9, 1, '2026-12-20 22:47:01'),
(113, 9, 1, '2026-12-20 22:47:03'),
(114, 9, 1, '2026-12-20 22:47:03'),
(115, 9, 1, '2026-12-20 22:47:04'),
(116, 9, 1, '2026-12-20 22:47:04'),
(117, 12, 4, '2026-12-20 22:47:25'),
(118, 12, 4, '2026-12-20 22:47:27'),
(119, 12, 4, '2026-12-20 22:47:27'),
(120, 12, 1, '2026-12-20 22:48:03'),
(121, 12, 1, '2026-12-20 22:48:06'),
(122, 9, 1, '2026-12-20 22:48:30'),
(123, 9, 1, '2026-12-20 22:48:30'),
(125, 7, 1, '2026-12-20 23:19:33'),
(126, 7, 1, '2026-12-20 23:19:42'),
(127, 10, 1, '2026-12-21 02:26:38'),
(128, 9, 1, '2026-12-21 02:54:35'),
(129, 12, 1, '2026-12-21 03:18:47'),
(130, 10, 1, '2026-12-21 03:21:41'),
(131, 8, 1, '2026-12-21 07:06:53'),
(132, 8, 1, '2026-12-21 07:07:03'),
(133, 8, 1, '2026-12-21 07:07:03');

-- --------------------------------------------------------

--
-- Структура таблицы `categories`
--

CREATE TABLE `categories` (
  `id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `description`) VALUES
(1, 'Политика', 'politika', 'Политические события и аналитика'),
(2, 'Экономика', 'ekonomika', 'Финансы, бизнес, рынки'),
(3, 'Технологии', 'tekhnologii', 'IT, наука и техника'),
(4, 'Культура', 'kultura', 'Искусство, кино, музыка'),
(5, 'Спорт', 'sport', 'Спортивные события'),
(6, 'Наука', 'nauka', 'Научные открытия и исследования');

-- --------------------------------------------------------

--
-- Структура таблицы `comments`
--

CREATE TABLE `comments` (
  `id` int NOT NULL,
  `article_id` int NOT NULL,
  `user_id` int NOT NULL,
  `text` text NOT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `comments`
--

INSERT INTO `comments` (`id`, `article_id`, `user_id`, `text`, `is_deleted`, `created_at`) VALUES
(2, 9, 1, 'asff', 0, '2026-12-20 22:47:01'),
(3, 12, 4, 'asdsdfsdf', 0, '2026-12-20 22:47:27'),
(4, 8, 1, 'первый', 0, '2026-12-21 07:07:03');

-- --------------------------------------------------------

--
-- Структура таблицы `comment_likes`
--

CREATE TABLE `comment_likes` (
  `comment_id` int NOT NULL,
  `user_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `comment_likes`
--

INSERT INTO `comment_likes` (`comment_id`, `user_id`) VALUES
(2, 1);

-- --------------------------------------------------------

--
-- Структура таблицы `messages`
--

CREATE TABLE `messages` (
  `id` int NOT NULL,
  `sender_id` int NOT NULL,
  `receiver_id` int NOT NULL,
  `text` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `is_service` tinyint(1) NOT NULL DEFAULT '0',
  `is_hidden` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `messages`
--

INSERT INTO `messages` (`id`, `sender_id`, `receiver_id`, `text`, `is_read`, `is_service`, `is_hidden`, `created_at`) VALUES
(1, 1, 1, 'Ваша публикация «Продам козла» одобрена и опубликована.', 0, 1, 0, '2026-12-17 15:23:20'),
(2, 1, 1, 'Ваша публикация «Продам козла» снята с публикации. Причина: УЖАС', 0, 1, 0, '2026-12-17 15:24:30'),
(3, 1, 1, 'Ваша публикация «Продам козла» одобрена и опубликована.', 0, 1, 0, '2026-12-17 15:25:47'),
(4, 1, 1, 'Ваша публикация «Продам козла» одобрена и опубликована.', 0, 1, 0, '2026-12-17 15:43:54'),
(5, 1, 1, 'Ваша публикация «Продам козла» снята с публикации. Причина: ыва', 0, 1, 0, '2026-12-17 15:48:45'),
(6, 1, 1, 'Ваша публикация «Продам козла» одобрена и опубликована.', 0, 1, 0, '2026-12-17 15:48:58'),
(7, 1, 1, 'Ваша публикация «Продам козла» снята с публикации. Причина: фываавыа2', 0, 1, 0, '2026-12-17 15:49:18'),
(8, 1, 1, 'Ваша публикация «Продам козла» одобрена и опубликована.', 0, 1, 0, '2026-12-17 15:49:32'),
(9, 1, 1, 'Ваша публикация «Продам козла» снята с публикации. Причина: фывфыв', 0, 1, 0, '2026-12-17 15:49:50'),
(10, 1, 1, 'Ваша публикация «Продам козла» отклонена. Причина: переделай', 0, 1, 0, '2026-12-17 15:50:07'),
(11, 1, 1, 'Ваша публикация «Продам козла» снята с публикации. Причина: ывавапвап', 0, 1, 0, '2026-12-17 15:50:36'),
(12, 1, 1, 'Ваша публикация «Продам козла» одобрена и опубликована.', 0, 1, 0, '2026-12-17 15:50:51'),
(13, 1, 1, 'Ваша публикация «Продам козла» одобрена и опубликована.', 0, 1, 0, '2026-12-17 15:50:54'),
(14, 1, 1, 'Ваша публикация «Продам козла» снята с публикации. Причина: fsdfsdfsdfsdf', 0, 1, 0, '2026-12-17 15:52:56'),
(15, 1, 1, 'Ваша публикация «Продам козла» одобрена и опубликована.', 0, 1, 0, '2026-12-17 16:01:55'),
(16, 1, 3, 'Ваша публикация «fwejkhewrkjihd» отклонена. Причина: орилплор', 1, 1, 0, '2026-12-17 16:12:44'),
(17, 1, 3, 'Ваша публикация «fwejkhewrkjihd» одобрена и опубликована.', 1, 1, 0, '2026-12-17 16:13:06'),
(18, 3, 2, 'ирол', 1, 0, 0, '2026-12-17 16:13:21'),
(19, 1, 3, 'вапвапвап', 1, 1, 0, '2026-12-17 16:13:28'),
(20, 1, 3, 'Ваша публикация «fwejkhewrkjihd» снята с публикации. Причина: ваываываыва', 1, 1, 0, '2026-12-17 16:14:28'),
(21, 1, 3, 'Ваша публикация «fwejkhewrkjihd» отклонена. Причина: фывфвфвфывфыв Повторная отправка этой публикации запрещена.', 1, 1, 0, '2026-12-17 16:14:57'),
(22, 1, 3, 'Ваша публикация «dsfkhjsdkjlh» одобрена и опубликована.', 1, 1, 0, '2026-12-17 16:19:36'),
(23, 1, 3, 'Ваша публикация «dsfkhjsdkjlh» снята с публикации. Причина: dcsjkhgiuhsdfoi', 1, 1, 0, '2026-12-17 16:20:01'),
(24, 1, 3, 'Ваша публикация {{link|/article/?id=5|«asdasdadasdasdasdasd»}} одобрена и опубликована.', 1, 1, 0, '2026-12-17 16:23:43'),
(25, 3, 2, 'круто', 1, 0, 0, '2026-12-17 16:24:38'),
(26, 1, 3, 'ага', 1, 1, 0, '2026-12-17 16:24:46'),
(27, 3, 2, 'а', 1, 0, 0, '2026-12-17 16:25:08'),
(28, 3, 2, 'ыфвфыв', 1, 0, 0, '2026-12-17 16:26:54'),
(29, 1, 3, 'ываывава', 1, 1, 0, '2026-12-17 16:27:00'),
(30, 3, 2, 'ываыва', 1, 0, 0, '2026-12-17 16:27:06'),
(31, 3, 2, 'sdfkj', 1, 0, 0, '2026-12-17 16:35:34'),
(32, 3, 2, 'ыалывалывлаова', 1, 0, 0, '2026-12-17 16:42:59'),
(33, 1, 3, 'ваываьбывадывао', 1, 1, 0, '2026-12-17 16:43:08'),
(34, 3, 2, 'ваываывлаоыдваовыа', 1, 0, 0, '2026-12-17 16:43:13'),
(35, 3, 2, 'выаывщдаывадывоа', 1, 0, 0, '2026-12-17 16:45:07'),
(36, 3, 2, 'ало', 1, 0, 0, '2026-12-17 16:45:11'),
(37, 1, 3, 'да', 1, 1, 0, '2026-12-17 16:45:16'),
(38, 3, 2, 'че', 1, 0, 0, '2026-12-17 16:45:21'),
(39, 1, 3, 'да ну нафиг', 1, 1, 0, '2026-12-17 16:45:30'),
(40, 1, 3, 'Ваш аккаунт заблокирован. Тип: ограничение публикаций. Срок: 1 дн.. Причина: надоел', 1, 1, 0, '2026-12-17 16:48:49'),
(41, 3, 2, 'фывлдфыводыаоываыва', 1, 0, 0, '2026-12-17 16:48:59'),
(42, 1, 3, 'Ваш аккаунт разблокирован. Доступ восстановлен.', 1, 1, 0, '2026-12-17 16:49:13'),
(43, 1, 3, 'Ваш аккаунт заблокирован. Тип: полная блокировка аккаунта. Срок: 1 дн.. Причина: да просто так', 1, 1, 0, '2026-12-17 16:49:39'),
(44, 1, 3, 'Ваш аккаунт разблокирован. Доступ восстановлен.', 1, 1, 0, '2026-12-17 16:50:12'),
(45, 1, 3, 'Ваш аккаунт заблокирован. Тип: ограничение публикаций. Срок: 1 дн.. Причина: asdadasdasds', 1, 1, 0, '2026-12-17 16:50:45'),
(46, 3, 2, 'да за что', 1, 0, 0, '2026-12-17 16:50:53'),
(47, 3, 2, 'ladno', 1, 0, 0, '2026-12-17 17:05:16'),
(48, 1, 3, 'Ваш аккаунт разблокирован. Доступ восстановлен.', 1, 1, 0, '2026-12-17 17:13:05'),
(49, 1, 3, 'цулщдшок', 1, 1, 0, '2026-12-17 17:13:58'),
(50, 1, 4, 'Ваша роль на сайте изменена: admin', 0, 1, 0, '2026-12-17 17:14:46'),
(51, 1, 4, 'Ваша роль на сайте изменена: moderator', 0, 1, 0, '2026-12-17 17:14:50'),
(52, 3, 2, 'dfskmjlfds', 1, 0, 0, '2026-12-17 17:15:30'),
(53, 4, 3, 'не пиши сюда', 1, 1, 0, '2026-12-17 17:15:38'),
(54, 1, 1, 'Ваша публикация «Продам коня» снята с публикации. Причина: фывфывфывфвф Повторная отправка запрещена.', 0, 1, 0, '2026-12-17 17:59:00'),
(55, 1, 1, 'Ваша публикация «Продам козла» снята с публикации. Причина: аываываываыва Повторная отправка запрещена.', 0, 1, 0, '2026-12-17 17:59:10'),
(56, 1, 1, 'Ваша публикация {{link|/article/?id=6|«sedfjkhsdkjfhsdkfhwesdofhweioh»}} одобрена и опубликована.', 0, 1, 0, '2026-12-17 18:01:11'),
(57, 1, 3, 'sfd;/\'.f.ds', 0, 1, 0, '2026-12-20 22:46:03'),
(58, 4, 1, 'fdsff', 1, 0, 0, '2026-12-20 23:13:06'),
(59, 1, 4, 'bububuybyubyu', 1, 0, 0, '2026-12-20 23:13:32'),
(60, 1, 1, 'Ваша публикация «sedfjkhsdkjfhsdkfhwesdofhweioh» снята с публикации. Причина: hgvbvjhubv Повторная отправка запрещена.', 0, 1, 0, '2026-12-20 23:13:51');

-- --------------------------------------------------------

--
-- Структура таблицы `ratings`
--

CREATE TABLE `ratings` (
  `id` int NOT NULL,
  `article_id` int NOT NULL,
  `user_id` int NOT NULL,
  `value` tinyint NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `reports`
--

CREATE TABLE `reports` (
  `id` int NOT NULL,
  `article_id` int NOT NULL,
  `user_id` int NOT NULL,
  `reason` text NOT NULL,
  `status` enum('new','resolved','rejected') NOT NULL DEFAULT 'new',
  `resolved_by` int DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `reports`
--

INSERT INTO `reports` (`id`, `article_id`, `user_id`, `reason`, `status`, `resolved_by`, `resolved_at`, `created_at`) VALUES
(11, 3, 1, 'аываыва', 'resolved', 1, '2026-12-17 16:14:28', '2026-12-17 16:14:22'),
(12, 4, 3, 'fsdfsdfsdf sdf lksdjfsfsd', 'resolved', 1, '2026-12-17 16:20:01', '2026-12-17 16:19:45');

-- --------------------------------------------------------

--
-- Структура таблицы `service_account`
--

CREATE TABLE `service_account` (
  `id` int NOT NULL,
  `display_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `service_account`
--

INSERT INTO `service_account` (`id`, `display_name`) VALUES
(1, 'Служба Поддержки');

-- --------------------------------------------------------

--
-- Структура таблицы `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id` int NOT NULL,
  `subscriber_id` int NOT NULL,
  `target_type` enum('category','author') NOT NULL,
  `target_id` int NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `subscriptions`
--

INSERT INTO `subscriptions` (`id`, `subscriber_id`, `target_type`, `target_id`, `created_at`) VALUES
(4, 4, 'author', 1, '2026-12-20 23:12:56');

-- --------------------------------------------------------

--
-- Структура таблицы `tags`
--

CREATE TABLE `tags` (
  `id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `tags`
--

INSERT INTO `tags` (`id`, `name`, `slug`) VALUES
(1, 'экономика', 'экономика'),
(2, 'санкции', 'санкции'),
(3, 'саня', 'саня'),
(4, 'новости', 'новости'),
(5, 'dfsdf', 'dfsdf'),
(6, 'fsdkfsd', 'fsdkfsd'),
(7, 'sdfsdofo', 'sdfsdofo'),
(8, 'news', 'news'),
(9, 'politics', 'politics'),
(10, 'trends', 'trends'),
(11, 'twitch', 'twitch'),
(12, 'fdslf', 'fdslf'),
(13, 'китай', 'китай');

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `login` varchar(50) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('user','publisher','moderator','admin','service') NOT NULL DEFAULT 'user',
  `bio` text,
  `avatar` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `username`, `login`, `email`, `password_hash`, `role`, `bio`, `avatar`, `created_at`) VALUES
(1, 'Bolvan4ik', 'PatroviumStare', 'something@mail.com', '$2y$12$izBeTnSHJg8W9mYTb.RxX.Ac1JKS9eQl08/sUYWWohvc9/rAPJhA6', 'admin', 'да просто так', 'ava_6b23b1f39f81e.jpg', '2026-12-17 15:08:41'),
(2, 'Служба Поддержки', '__service__', 'service@local', 'disabled', 'service', NULL, NULL, '2026-12-17 15:22:33'),
(3, 'username', 'username', 'username@mail.com', '$2y$12$ISv9GH99ECF5ctgtdrDiqeIbu01YUUfVTKwmr/B0cK.pS5EuAvgEu', 'user', NULL, NULL, '2026-12-17 15:51:25'),
(4, '090909', '090909', 'example@mail.com', '$2y$12$YRGxiUGq18VaeZi/PQt90O.kX2D9NyjAuUXeM2N1PY7fIvu5CDih2', 'moderator', NULL, NULL, '2026-12-17 17:14:38'),
(5, 'Admin', 'admin', 'admin@test.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Администратор портала', 'seed_1.svg', '2026-10-21 20:02:46'),
(6, 'Moderation', 'moder1', 'moder1@test.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'moderator', 'Модератор контента', NULL, '2026-10-26 20:02:46'),
(7, 'Moderator2', 'moder2', 'moder2@test.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'moderator', 'Модератор сообщества', NULL, '2026-10-31 20:02:46'),
(8, 'Редакция РБК', 'publish1', 'rbc@test.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'publisher', 'Официальное издание', 'seed_2.svg', '2026-11-05 20:02:46'),
(9, 'Московский Вестник', 'publish2', 'vestnik@test.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'publisher', 'Городское издание', 'seed_3.svg', '2026-11-10 20:02:46'),
(10, 'Иван Петров', 'user1', 'user1@test.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'Читатель и автор', 'seed_4.svg', '2026-11-20 20:02:46'),
(11, 'Мария Сидорова', 'user2', 'user2@test.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'Журналист-любитель', 'seed_5.svg', '2026-11-22 20:02:46'),
(12, 'Александр Кузнецов', 'user3', 'user3@test.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'Пишу про технологии', NULL, '2026-11-25 20:02:46'),
(13, 'Елена Иванова', 'user4', 'user4@test.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'Экономический обозреватель', NULL, '2026-11-28 20:02:46'),
(14, 'Дмитрий Соколов', 'user5', 'user5@test.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'Просто читатель', NULL, '2026-11-30 20:02:46'),
(15, 'Ольга Морозова', 'user6', 'user6@test.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'Люблю спорт', NULL, '2026-12-02 20:02:46'),
(16, 'Сергей Волков', 'user7', 'user7@test.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', NULL, NULL, '2026-12-05 20:02:46'),
(17, 'Анна Лебедева', 'user8', 'user8@test.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', NULL, NULL, '2026-12-08 20:02:46'),
(18, 'Николай Орлов', 'user9', 'user9@test.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', NULL, NULL, '2026-12-10 20:02:46'),
(19, 'Екатерина Зайцева', 'user10', 'user10@test.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', NULL, NULL, '2026-12-12 20:02:46');

-- --------------------------------------------------------

--
-- Структура таблицы `user_blocks`
--

CREATE TABLE `user_blocks` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `block_type` enum('full','publish_only') NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  `reason` text NOT NULL,
  `keep_articles` tinyint(1) NOT NULL DEFAULT '0',
  `keep_comments` tinyint(1) NOT NULL DEFAULT '0',
  `blocked_by` int NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `user_blocks`
--

INSERT INTO `user_blocks` (`id`, `user_id`, `block_type`, `expires_at`, `reason`, `keep_articles`, `keep_comments`, `blocked_by`, `is_active`, `created_at`) VALUES
(1, 3, 'publish_only', '2026-12-18 16:48:49', 'надоел', 0, 0, 1, 0, '2026-12-17 16:48:49'),
(2, 3, 'full', '2026-12-18 16:49:39', 'да просто так', 0, 0, 1, 0, '2026-12-17 16:49:39'),
(3, 3, 'publish_only', '2026-12-18 16:50:45', 'asdadasdasds', 0, 0, 1, 0, '2026-12-17 16:50:45');

-- --------------------------------------------------------

--
-- Структура таблицы `user_recommendation_categories`
--

CREATE TABLE `user_recommendation_categories` (
  `user_id` int NOT NULL,
  `category_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `user_recommendation_categories`
--

INSERT INTO `user_recommendation_categories` (`user_id`, `category_id`) VALUES
(1, 2),
(1, 3);

-- --------------------------------------------------------

--
-- Структура таблицы `user_recommendation_tags`
--

CREATE TABLE `user_recommendation_tags` (
  `user_id` int NOT NULL,
  `tag_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `user_recommendation_tags`
--

INSERT INTO `user_recommendation_tags` (`user_id`, `tag_id`) VALUES
(1, 13);

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `articles`
--
ALTER TABLE `articles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `moderated_by` (`moderated_by`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_published` (`published_at`),
  ADD KEY `idx_author` (`author_id`),
  ADD KEY `idx_category` (`category_id`);

--
-- Индексы таблицы `article_sources`
--
ALTER TABLE `article_sources`
  ADD PRIMARY KEY (`id`),
  ADD KEY `article_id` (`article_id`);

--
-- Индексы таблицы `article_tags`
--
ALTER TABLE `article_tags`
  ADD PRIMARY KEY (`article_id`,`tag_id`),
  ADD KEY `tag_id` (`tag_id`);

--
-- Индексы таблицы `article_views`
--
ALTER TABLE `article_views`
  ADD PRIMARY KEY (`id`),
  ADD KEY `article_id` (`article_id`),
  ADD KEY `idx_user` (`user_id`,`viewed_at`);

--
-- Индексы таблицы `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Индексы таблицы `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_article` (`article_id`);

--
-- Индексы таблицы `comment_likes`
--
ALTER TABLE `comment_likes`
  ADD PRIMARY KEY (`comment_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Индексы таблицы `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_receiver` (`receiver_id`,`is_read`),
  ADD KEY `idx_pair` (`sender_id`,`receiver_id`);

--
-- Индексы таблицы `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_rating` (`article_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Индексы таблицы `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `article_id` (`article_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `resolved_by` (`resolved_by`);

--
-- Индексы таблицы `service_account`
--
ALTER TABLE `service_account`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_sub` (`subscriber_id`,`target_type`,`target_id`);

--
-- Индексы таблицы `tags`
--
ALTER TABLE `tags`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `login` (`login`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Индексы таблицы `user_blocks`
--
ALTER TABLE `user_blocks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `blocked_by` (`blocked_by`);

--
-- Индексы таблицы `user_recommendation_categories`
--
ALTER TABLE `user_recommendation_categories`
  ADD PRIMARY KEY (`user_id`,`category_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Индексы таблицы `user_recommendation_tags`
--
ALTER TABLE `user_recommendation_tags`
  ADD PRIMARY KEY (`user_id`,`tag_id`),
  ADD KEY `tag_id` (`tag_id`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `articles`
--
ALTER TABLE `articles`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT для таблицы `article_sources`
--
ALTER TABLE `article_sources`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT для таблицы `article_views`
--
ALTER TABLE `article_views`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=134;

--
-- AUTO_INCREMENT для таблицы `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT для таблицы `comments`
--
ALTER TABLE `comments`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT для таблицы `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- AUTO_INCREMENT для таблицы `ratings`
--
ALTER TABLE `ratings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT для таблицы `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT для таблицы `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT для таблицы `tags`
--
ALTER TABLE `tags`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT для таблицы `user_blocks`
--
ALTER TABLE `user_blocks`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `articles`
--
ALTER TABLE `articles`
  ADD CONSTRAINT `articles_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `articles_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `articles_ibfk_3` FOREIGN KEY (`moderated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `article_sources`
--
ALTER TABLE `article_sources`
  ADD CONSTRAINT `article_sources_ibfk_1` FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `article_tags`
--
ALTER TABLE `article_tags`
  ADD CONSTRAINT `article_tags_ibfk_1` FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `article_tags_ibfk_2` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `article_views`
--
ALTER TABLE `article_views`
  ADD CONSTRAINT `article_views_ibfk_1` FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `article_views_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `comments`
--
ALTER TABLE `comments`
  ADD CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `comment_likes`
--
ALTER TABLE `comment_likes`
  ADD CONSTRAINT `comment_likes_ibfk_1` FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comment_likes_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `ratings`
--
ALTER TABLE `ratings`
  ADD CONSTRAINT `ratings_ibfk_1` FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ratings_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reports_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reports_ibfk_3` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD CONSTRAINT `subscriptions_ibfk_1` FOREIGN KEY (`subscriber_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `user_blocks`
--
ALTER TABLE `user_blocks`
  ADD CONSTRAINT `user_blocks_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_blocks_ibfk_2` FOREIGN KEY (`blocked_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `user_recommendation_categories`
--
ALTER TABLE `user_recommendation_categories`
  ADD CONSTRAINT `user_recommendation_categories_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_recommendation_categories_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `user_recommendation_tags`
--
ALTER TABLE `user_recommendation_tags`
  ADD CONSTRAINT `user_recommendation_tags_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_recommendation_tags_ibfk_2` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
