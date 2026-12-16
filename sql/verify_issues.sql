-- Verification queries for the Issues module.
-- Replace the table names if you renamed them during the port.
-- Each query states its expected result in the comment above it.

-- 1. The three tables exist, with the expected engines.
--    Expected: three rows.
SELECT TABLE_NAME, ENGINE
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('issues', 'issue_comments', 'issue_agents')
ORDER BY TABLE_NAME;

-- 2. No comment is orphaned (its issue_id points at a row that is gone).
--    Expected: no rows.
SELECT c.id, c.issue_id
FROM issue_comments c
LEFT JOIN issues i ON i.id = c.issue_id
WHERE i.id IS NULL;

-- 3. Every agent points at a real trongate_users row (no dangling id).
--    Expected: no rows.
SELECT a.id, a.trongate_user_id, a.display_name
FROM issue_agents a
LEFT JOIN trongate_users u ON u.id = a.trongate_user_id
WHERE u.id IS NULL;

-- 4. Every issue has at least one comment (its opening description).
--    Expected: no rows. An issue with zero comments renders no date
--    created and zero responses (README section 9, "Traps").
SELECT i.id, i.issue_headline
FROM issues i
LEFT JOIN issue_comments c ON c.issue_id = i.id
WHERE c.id IS NULL;

-- 5. Agent tokens are stored hashed, never in plain text.
--    Expected: no rows.
SELECT id, display_name FROM issue_agents WHERE CHAR_LENGTH(token_hash) <> 64;

-- 6. Inactive agents are excluded from token lookups by the query itself.
--    Expected: the agents you expect to be able to post, all active = 1.
SELECT id, display_name, active, FROM_UNIXTIME(date_created) AS created,
       IF(last_used_at > 0, FROM_UNIXTIME(last_used_at), 'never') AS last_used
FROM issue_agents
ORDER BY id;

-- 7. Counts, for a sanity check after exercising the pages.
--    Expected: comments >= issues, and 'first comments' = issues.
SELECT
  (SELECT COUNT(*) FROM issues) AS issues,
  (SELECT COUNT(*) FROM issue_comments) AS comments,
  (SELECT COUNT(DISTINCT issue_id) FROM issue_comments) AS issues_with_comments;
