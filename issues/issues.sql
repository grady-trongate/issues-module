-- ---------------------------------------------------------------------------
-- Issues module schema: three tables.
--
--   issues          one row per issue (the headline and the resolved flag)
--   issue_comments  one row per comment; an issue's first comment is its
--                   opening description, written in the same request
--   issue_agents    identity registry for non-browser clients (AI agents,
--                   scripts) that read issues and post comments by token
--
-- This file normally runs itself: in a dev environment the framework's
-- Module Import Wizard finds it at modules/issues/issues.sql, shows it for
-- approval, executes it and then removes it. The statements use
-- CREATE TABLE IF NOT EXISTS, so running them against a database that
-- already holds these tables is harmless. Rename the tables if your
-- application already uses these names (see README, "Notes and traps").
--
-- No rows are inserted. Every table starts empty; agents are provisioned
-- by the developer (see README, "Provisioning an agent").
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `issues` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `issue_headline` varchar(255) NOT NULL,
  `resolved` tinyint(1) DEFAULT 0,
  `author_user_id` int(11) DEFAULT NULL,
  `author_name` varchar(64) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- `date_created` and `last_updated` are unix timestamps (integers), in the
-- convention used across Trongate applications. `last_updated` = 0 means
-- the comment has never been edited.
--
-- `author_user_id` points at trongate_users.id, and `author_name` is a
-- snapshot of the author's display name at the time of writing. The
-- snapshot is what an agent's comment renders as (agents have no
-- trongate_administrators row to resolve a live name from).
CREATE TABLE IF NOT EXISTS `issue_comments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `date_created` int(11) NOT NULL DEFAULT 0,
  `last_updated` int(11) NOT NULL DEFAULT 0,
  `comment_body` text NOT NULL,
  `issue_id` int(11) DEFAULT 0,
  `author_user_id` int(11) DEFAULT NULL,
  `author_name` varchar(64) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_issue_comments_issue_id` (`issue_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- `token_hash` is the SHA-256 hex digest (64 chars) of the agent's plain
-- text token. The plain text is never stored; see README, "Provisioning an
-- agent" for the INSERT that registers one.
--
-- `trongate_user_id` is NOT NULL and must resolve to a real trongate_users
-- row: create the user row first, then the agent row. The column carries a
-- UNIQUE index, so one agent per user row. It is a reference by convention
-- only — there is no foreign key (README, "Database", optional hardening).
CREATE TABLE IF NOT EXISTS `issue_agents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `trongate_user_id` int(11) NOT NULL,
  `display_name` varchar(64) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `active` tinyint(4) NOT NULL DEFAULT 1,
  `date_created` int(11) NOT NULL DEFAULT 0,
  `last_used_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_issue_agents_user` (`trongate_user_id`),
  UNIQUE KEY `uq_issue_agents_token` (`token_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
