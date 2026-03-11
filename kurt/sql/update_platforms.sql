-- ============================================================
--  update_platforms.sql  — Full Schema + Data (Updated)
-- ============================================================

CREATE DATABASE IF NOT EXISTS `phpbook-1`;
USE `phpbook-1`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `user_article`;
DROP TABLE IF EXISTS `comment`;
DROP TABLE IF EXISTS `article`;
DROP TABLE IF EXISTS `category`;
DROP TABLE IF EXISTS `image`;
DROP TABLE IF EXISTS `member`;
SET FOREIGN_KEY_CHECKS = 1;

-- ── Category ──────────────────────────────────────────────
CREATE TABLE `category` (
  `id`   int(11)     NOT NULL AUTO_INCREMENT,
  `name` varchar(64) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Image ─────────────────────────────────────────────────
CREATE TABLE `image` (
  `id`   int(11)       NOT NULL AUTO_INCREMENT,
  `file` varchar(254)  NOT NULL,
  `alt`  varchar(1000) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Member ────────────────────────────────────────────────
CREATE TABLE `member` (
  `id`            int(11)      NOT NULL AUTO_INCREMENT,
  `forename`      varchar(254) NOT NULL,
  `surname`       varchar(254) NOT NULL,
  `username`      varchar(80)  NOT NULL UNIQUE,
  `password_hash` varchar(255) NOT NULL,
  `created_at`    datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Article ───────────────────────────────────────────────
CREATE TABLE `article` (
  `id`          int(11)      NOT NULL AUTO_INCREMENT,
  `title`       varchar(80)  NOT NULL,
  `summary`     varchar(254) NOT NULL,
  `content`     text         NOT NULL,
  `history`     text         DEFAULT NULL,
  `owner`       varchar(255) DEFAULT NULL,
  `category_id` int(11)      NOT NULL,
  `member_id`   int(11)      NOT NULL,
  `image_id`    int(11)      DEFAULT NULL,
  `published`   tinyint(1)   NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  FOREIGN KEY (`category_id`) REFERENCES `category`(`id`),
  FOREIGN KEY (`image_id`)    REFERENCES `image`(`id`),
  FOREIGN KEY (`member_id`)   REFERENCES `member`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Comment ───────────────────────────────────────────────
CREATE TABLE `comment` (
  `id`         int(11)  NOT NULL AUTO_INCREMENT,
  `article_id` int(11)  NOT NULL,
  `member_id`  int(11)  NOT NULL,
  `body`       text     NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`article_id`) REFERENCES `article`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`member_id`)  REFERENCES `member`(`id`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── User Article ──────────────────────────────────────────
CREATE TABLE `user_article` (
  `id`         int(11)      NOT NULL AUTO_INCREMENT,
  `article_id` int(11)      NOT NULL,
  `member_id`  int(11)      NOT NULL,
  `title`      varchar(255) NOT NULL,
  `body`       text         NOT NULL,
  `created_at` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`article_id`) REFERENCES `article`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`member_id`)  REFERENCES `member`(`id`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Categories ────────────────────────────────────────────
INSERT INTO `category` (`id`, `name`) VALUES
(1, 'Social Media'),
(2, 'Media Sharing'),
(3, 'AI Tools'),
(4, 'Discussion Forums'),
(5, 'Professional Networking'),
(6, 'Video Content');

-- ── Images ────────────────────────────────────────────────
INSERT INTO `image` (`id`, `file`, `alt`) VALUES
(1,  'tiktok.png',    'TikTok Logo'),
(2,  'facebook.png',  'Facebook Logo'),
(3,  'instagram.png', 'Instagram Logo'),
(4,  'youtube.png',   'YouTube Logo'),
(5,  'x.png',         'X Twitter Logo'),
(6,  'snapchat.png',  'Snapchat Logo'),
(7,  'google.png',    'Google Logo'),
(8,  'reddit.png',    'Reddit Logo'),
(9,  'chatgpt.png',   'ChatGPT Logo'),
(10, 'gemini.png',    'Google Gemini Logo');

-- ── Default admin ─────────────────────────────────────────
-- password = "password"
INSERT INTO `member` (`id`, `forename`, `surname`, `username`, `password_hash`) VALUES
(1, 'Admin', 'User', 'admin',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- ── Articles ──────────────────────────────────────────────
INSERT INTO `article` (`id`,`title`,`summary`,`content`,`history`,`owner`,`category_id`,`member_id`,`image_id`) VALUES

-- Social Media
(1, 'Facebook',
 'Connect with friends and the world.',
 'Facebook is the world''s largest social network, offering tools for personal connections, groups, marketplace, events, and business pages. With over 3 billion monthly active users, it remains the dominant force in social networking.',
 'Founded in February 2004 by Mark Zuckerberg alongside fellow Harvard students Eduardo Saverin, Andrew McCollum, Dustin Moskovitz, and Chris Hughes. Initially launched as "TheFacebook" for Harvard students, it expanded to other universities and opened to the public in 2006. Facebook went public in 2012 in one of the largest tech IPOs in history. In 2021, the parent company was rebranded to Meta Platforms, Inc.',
 'Meta Platforms, Inc.',
 1, 1, 2),

(2, 'Snapchat',
 'Snap, chat and share your world.',
 'Snapchat is a multimedia messaging app known for disappearing photos and videos, creative filters, AR lenses, Stories, and Spotlight. It pioneered ephemeral content and heavily influenced how other platforms approach short-form and AR features.',
 'Founded in 2011 by Evan Spiegel, Bobby Murphy, and Reggie Brown while studying at Stanford University. Originally called "Picaboo", it was relaunched as Snapchat in 2012. The app introduced the Stories format in 2013, which was later copied by Instagram, Facebook, and WhatsApp. Snap Inc. went public in 2017.',
 'Snap Inc.',
 1, 1, 6),

(3, 'Reddit',
 'The front page of the internet.',
 'Reddit is a network of communities where people can share news, content, and discussions. Organized into subreddits covering virtually every topic imaginable, it is one of the most visited websites in the world and a major driver of internet culture.',
 'Founded in June 2005 by Steve Huffman and Alexis Ohanian while attending the University of Virginia. Reddit was acquired by Condé Nast in 2006 and later spun off as an independent company. It became a cultural phenomenon with communities like r/AskReddit, r/worldnews, and r/gaming. Reddit went public on the NYSE in March 2024.',
 'Reddit, Inc.',
 4, 1, 8),

-- Media Sharing
(4, 'Instagram',
 'Capture and share your moments.',
 'Instagram is a photo and video sharing platform focused on visual storytelling through Posts, Reels, Stories, and Live. It is home to a massive creator economy, brand marketing, and cultural trends, with over 2 billion monthly active users.',
 'Created by Kevin Systrom and Mike Krieger, launching in October 2010. It became the fastest app to reach 1 million users. Facebook acquired Instagram in April 2012 for approximately $1 billion. Over the years it evolved from a photo filter app into a full multimedia platform, adding Stories in 2016, IGTV in 2018, and Reels in 2020.',
 'Meta Platforms, Inc.',
 2, 1, 3),

(5, 'YouTube',
 'The world''s largest video platform.',
 'YouTube allows users to watch, upload, share, and comment on video content. From short clips to feature-length documentaries, music videos to live streams, it hosts over 800 million videos and sees over 500 hours of content uploaded every minute.',
 'Founded in February 2005 by Chad Hurley, Steve Chen, and Jawed Karim, three former PayPal employees. The first video was uploaded on April 23, 2005. Google acquired YouTube in October 2006 for $1.65 billion in stock. YouTube introduced the Partner Program in 2007, allowing creators to monetize content, which helped birth the creator economy.',
 'Alphabet Inc. (Google)',
 6, 1, 4),

(6, 'TikTok',
 'Short-form video for everyone.',
 'TikTok is the world''s leading short-form video platform, enabling users to create, discover, and share 15-second to 10-minute videos. Its powerful recommendation algorithm surfaces content regardless of follower count, making viral reach accessible to anyone.',
 'Launched internationally in September 2017 by ByteDance, a Chinese technology company. It merged with Musical.ly in August 2018, absorbing its 100 million user base. TikTok rapidly became the most downloaded app globally and fundamentally changed social media with its For You Page algorithm. It faced regulatory scrutiny in multiple countries over data privacy concerns.',
 'ByteDance',
 2, 1, 1),

-- AI Tools
(7, 'ChatGPT',
 'The world''s most popular AI assistant.',
 'ChatGPT is a conversational AI developed by OpenAI, capable of answering questions, writing code, drafting content, analyzing documents, generating images, and much more. It is built on the GPT series of large language models and has become the fastest-growing consumer application in history.',
 'OpenAI was founded in December 2015 by Sam Altman, Elon Musk, Greg Brockman, and others. GPT-1 was released in 2018, followed by GPT-2 in 2019 and GPT-3 in 2020. ChatGPT launched in November 2022 and reached 1 million users in just 5 days, and 100 million users in 2 months. GPT-4 was released in March 2023. Microsoft invested $13 billion in OpenAI and integrated it into Bing and Office 365.',
 'OpenAI',
 3, 1, 9),

(8, 'Google Gemini',
 'Google''s most capable AI model.',
 'Google Gemini is a family of multimodal AI models developed by Google DeepMind. It can understand and generate text, code, images, audio, and video. Gemini is integrated across Google products including Search, Gmail, Docs, and Android, making it one of the most widely distributed AI systems in the world.',
 'Google began its AI journey with the founding of Google Brain in 2011 and the acquisition of DeepMind in 2014 for $500 million. The original Bard chatbot launched in March 2023 as a response to ChatGPT. In December 2023, Google unveiled Gemini as its most powerful model family. Bard was rebranded to Gemini in February 2024, with Gemini Ultra, Pro, and Nano variants for different use cases.',
 'Google DeepMind (Alphabet Inc.)',
 3, 1, 10),

-- Professional
(9, 'Google',
 'The world''s most visited website.',
 'Google is the world''s dominant search engine, handling over 8.5 billion searches per day. Beyond search, Google offers an ecosystem of products including Gmail, Google Maps, Google Drive, Chrome, Android, YouTube, and Google Cloud, making it one of the most influential technology companies on the planet.',
 'Founded in September 1998 by Larry Page and Sergey Brin while PhD students at Stanford University. Originally called "BackRub", the project became Google and quickly surpassed competitors like Yahoo and AltaVista. Google went public in August 2004. The parent company Alphabet Inc. was created in 2015. Google has since acquired YouTube (2006), Android (2005), and DoubleClick (2008), among hundreds of other companies.',
 'Alphabet Inc.',
 5, 1, 7);