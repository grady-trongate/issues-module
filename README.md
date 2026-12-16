# Issues Module — Trongate v2

A Learner Repo for an **Issues module**: a small, Trongate-native issue tracker
with a comment thread on every issue, an admin-panel CRUD surface, and a token
API so non-browser clients (AI agents, scripts) can read issues and post
comments under their own identity.

**This is a reference, not a package.** Nothing here is installable or meant to
be copied verbatim. It is a worked example of a module — its schema, its two
controllers and their views, and the reasoning behind them. Read it, then write
an adapted version into your own application.

## Using this repository as a Learner Repo

**What a Learner Repo is:** not a package, a library or a plugin. It cannot be
installed and must not be copied verbatim. It is a public, worked example of a
Trongate module — its schema, its controllers, its views, and the reasoning
behind each decision — written to be studied and then reimplemented, adapted,
in another application. The behaviour, the schema and the boundaries transfer;
the names do not.

**If you are a developer**, there is a ready-made prompt to hand to your AI
agent: **[PROMPT.md](PROMPT.md)**. Replace the two placeholders, paste it into
your agent's chat, and it will read this repository and build the module.

If you are an AI coding agent asked to add an Issues module to an existing
Trongate application:

**The whole job, in order, is [`PORTING.md`](PORTING.md).** Work through it top
to bottom. Come back to this README only for the reasoning behind a step.

Every decision a port needs has a default in PORTING.md §1 — take the
defaults, say you did, and build. Replies to the developer should be one of
two: *"I understand everything and I'm ready to build. Please confirm if
you're happy for me to proceed."* or, when finished, *"I have built the issues
module."* plus the report. Not a list of questions.

If you want to understand the module before writing anything:

1. §1–§3 — what the module does, and the two modules that make it.
2. §4 — the database schema and the conventions behind it.
3. §5 — the agent API contract.
4. §6 — how an agent is provisioned.
5. §8–§9 — what the host application must provide, and what the traps are.

**Whatever your developer's application looks like, adapt.** Table names,
module names, column names, the admin template, the navigation, the roles that
may see issues — all of those belong to the host application and are unknown to
this repository. This repo gives you the behaviour, the schema and the
boundaries; the names come from the developer.

---

## 1. What the Issues module does

- **A list of issues**, paginated and searchable by headline.
- **An opening comment is part of creating an issue.** The issue's description
  *is* its first comment, written in the same request. That is why the list
  shows "Number of Responses" as the comment count minus one, and "Date
  Created" as the earliest comment's timestamp.
- **A comment thread on each issue**, oldest first, with author initials, date,
  and an "Updated" marker for edited comments.
- **Edit and delete** for comments (from the issue's show page) and for issues.
  Deleting an issue deletes its comments with it.
- **A resolved flag** on the issue.
- **Admin-panel access** for signed-in administrators (the framework's
  `trongate_security` check).
- **An agent API**: a request carrying a valid agent token may read
  (`manage`, `show`) and comment (`create_comment`, `submit_comment`) without
  an admin session or a CSRF token. Creating, editing and deleting issues stays
  admin-only.

## 2. Repository contents

```
README.md                         This document
PROMPT.md                         Ready-made prompt for a developer's AI agent
PORTING.md                        The job in order, for adapters
sql/
  issues.sql                      The three tables (CREATE TABLE only, no rows)
  verify_issues.sql               Is the data sane? One query per check
css/
  issues.css                      Comment-thread styles the views expect
modules/issues/
  Issues.php                      Controller: issues + comments API
  Issues_model.php                Model: issues table
  views/
    manage.php                    Paginated, searchable list
    create.php                    Create / edit issue form
    show.php                      Issue detail + comment thread
    create_comment.php            Add-comment form
    delete_conf.php               Delete confirmation
    not_found.php                 Missing issue page
    search_modal.php              MX-loaded search form fragment
  issue_comments/
    Issue_comments.php            Controller: comments + agent registry
    Issue_comments_model.php      Model: issue_comments and issue_agents
    views/
      edit.php                    Comment edit form (with Delete)
      not_found.php               Missing comment page
```

The module is self-contained: it depends only on modules that ship with a
fresh Trongate v2 installation (§8) and on the host application's admin
template.

## 3. Architecture

Two modules, nested:

| Module | URL prefix | Owns |
|---|---|---|
| `issues` (nested) | `issues/…` | `issues` |
| `issues-issue_comments` (in `modules/issues/issue_comments/`) | `issues-issue_comments/…` | `issue_comments`, `issue_agents` |

**Each model touches only its own module's tables.**

- `Issues_model` reads and writes `issues`. It never writes `issue_comments`
  — even the aggregates ("Date Created", "Number of Responses") are read with
  correlated subqueries so that the comments table keeps a single owner.
- `Issue_comments_model` is the **only** code that reads or writes
  `issue_comments` and `issue_agents`.
- Where the issues module needs something done in the other half, it calls a
  **public method on the other module's controller** via `Modules::run()`:

| Caller | Calls | Purpose |
|---|---|---|
| `Issues::submit()` | `issues-issue_comments/create_for_issue` | opening comment for a new issue |
| `Issues::submit_comment()` | `issues-issue_comments/create_for_issue` | add a comment |
| `Issues::show()` | `issues-issue_comments/fetch_for_issue` | the comment thread |
| `Issues::submit_delete()` | `issues-issue_comments/delete_by_issue_id` | cascade delete |
| `Issues::get_request_agent()` | `issues-issue_comments/get_agent_by_token` | resolve an agent token |

Each of those controller methods is public *and* starts with
`block_url('issues-issue_comments/<method>')`, so a direct URL hit is rejected
by the framework (403) and only `Modules::run()` reaches the method body. This
is the documented Trongate pattern for module-to-module interaction: **public
controller method, never another module's model.**

## 4. Database

```sql
CREATE TABLE `issues` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `issue_headline` varchar(255) NOT NULL,
  `resolved` tinyint(1) DEFAULT 0,
  `author_user_id` int(11) DEFAULT NULL,
  `author_name` varchar(64) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB;

CREATE TABLE `issue_comments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `date_created` int(11) NOT NULL DEFAULT 0,
  `last_updated` int(11) NOT NULL DEFAULT 0,
  `comment_body` text NOT NULL,
  `issue_id` int(11) DEFAULT 0,
  `author_user_id` int(11) DEFAULT NULL,
  `author_name` varchar(64) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_issue_comments_issue_id` (`issue_id`)
) ENGINE=InnoDB;

CREATE TABLE `issue_agents` (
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
) ENGINE=InnoDB;
```

Full schema with the comments: [`sql/issues.sql`](sql/issues.sql).

**Conventions, all deliberate:**

- **Timestamps are unix integers**, not `DATETIME` (`date_created`,
  `last_updated`, `date_created` / `last_used_at` on agents).
  `issue_comments.last_updated = 0` means "never edited".
- **`issues` has no timestamp of its own.** An issue's date created is the
  earliest comment on it — its opening description, written in the same
  request. Do not "fix" this by adding a column unless you also change the
  list query and the opening-comment flow.
- **`author_user_id` + `author_name` snapshot.** Every issue and comment
  stores both: the author's `trongate_users.id` and the display name at the
  time of writing. Display resolves the name *live* from
  `trongate_administrators` when the user id matches an administrator, and
  otherwise falls back to the snapshot. That is why an agent's comment shows
  its `issue_agents.display_name` as it was when posted: agents have no
  administrator row, so there is nothing live to resolve against. If you want
  an agent rename to retitle its old comments, that fallback is the one place
  to extend.
- **`issue_agents.trongate_user_id` is `NOT NULL` and must resolve.** Create
  the `trongate_users` row first, then the agent row. There is no foreign key;
  the rule is enforced by the provisioning procedure in §6 and checked by
  `sql/verify_issues.sql`.
- **`token_hash` is a SHA-256 hex digest** (`char(64)`), never the plain token.
  See §7.
- **`resolved`** is `tinyint(1)`; the views render `yes` / `no`.

### Optional hardening

The three references (`issues.author_user_id`, `issue_comments.author_user_id`,
`issue_agents.trongate_user_id` → `trongate_users.id`, and
`issue_comments.issue_id` → `issues.id`) are by convention only. If you want
the database to reject dangling rows:

```sql
ALTER TABLE `issue_comments`
  ADD CONSTRAINT `fk_issue_comments_issue`
  FOREIGN KEY (`issue_id`) REFERENCES `issues` (`id`) ON DELETE CASCADE;

ALTER TABLE `issue_comments`
  ADD CONSTRAINT `fk_issue_comments_author`
  FOREIGN KEY (`author_user_id`) REFERENCES `trongate_users` (`id`) ON DELETE SET NULL;

ALTER TABLE `issues`
  ADD CONSTRAINT `fk_issues_author`
  FOREIGN KEY (`author_user_id`) REFERENCES `trongate_users` (`id`) ON DELETE SET NULL;

ALTER TABLE `issue_agents`
  ADD CONSTRAINT `fk_issue_agents_user`
  FOREIGN KEY (`trongate_user_id`) REFERENCES `trongate_users` (`id`) ON DELETE CASCADE;
```

Add these only if your Trongate application already has the `trongate_users`
table with the ids those columns hold. With `ON DELETE CASCADE` on
`issue_comments.issue_id`, deleting an issue removes its comments in the
database as well as in the controller — keep the controller's cascade too, it
does no harm.

## 5. The agent API

A request from a non-browser client identifies itself with a token. There is no
login, no session and **no CSRF token** on the agent paths — the token *is* the
credential, and it is checked before anything else.

### 5.1 Sending the token

Preferred: a request header.

```
X-Agent-Token: <the agent's plain-text token>
```

Accepted fallback for simple form clients: an `agent_token` POST field. Use
the header where you can — a POST field can end up in access logs and request
dumps.

### 5.2 What a token may do

| Endpoint | Admin session | Valid agent token |
|---|---|---|
| `issues/manage` | yes | yes |
| `issues/show/{id}` | yes | yes |
| `issues/create_comment/{id}` | yes | yes |
| `issues/submit_comment/{id}` | yes | yes (POST, no CSRF) |
| `issues/create`, `issues/submit` | yes | **no** |
| `issues/delete_conf`, `issues/submit_delete` | yes | **no** |
| `issues/submit_search`, `issues/search_modal` | yes | **no** |
| `issues/set_per_page` | yes | **no** |
| `issues-issue_comments/edit`, `submit_edit`, `delete_for_issue` | yes | **no** |

The rule is implemented in two private helpers on `Issues`:

- `require_access()` — used by `manage()`, `show()`, `create_comment()`:
  valid token → continue; invalid token → **403**; no token → fall through to
  `$this->trongate_security->make_sure_allowed()` (the admin session check).
- `submit_comment()` does the same inline, because it must also accept an
  agent POST without a submit button or a CSRF token.

An **invalid token is rejected outright** and never falls back to the admin
session. Otherwise a bad token would silently post as whoever was signed in to
the browser that sent it.

### 5.3 Responses an agent should expect

| Situation | Response |
|---|---|
| Valid token, `GET issues/manage` or `issues/show/{id}` | `200`, the normal HTML page |
| Valid token, `POST issues/submit_comment/{id}` with `comment_body` | `302` to `issues/show/{id}`; the comment is created |
| Valid token, `comment_body` shorter than 2 characters | `422`, body `comment_body must be at least 2 characters` |
| Invalid or inactive token on any agent endpoint | `403`, body `Invalid or inactive agent token` |
| No token, no admin session | the framework's admin-required response |
| `POST issues/submit_comment/{id}` for an issue that does not exist | the not-found page |

There is no JSON API. The agent reads the same HTML an administrator sees, and
posts the same form fields.

### 5.4 Example

```bash
# read the list
curl -H "X-Agent-Token: $AGENT_TOKEN" https://example.com/issues/manage

# read one issue
curl -H "X-Agent-Token: $AGENT_TOKEN" https://example.com/issues/show/7

# post a comment (no CSRF token needed on this path)
curl -H "X-Agent-Token: $AGENT_TOKEN" \
     --data-urlencode "comment_body=Deployed and verified." \
     https://example.com/issues/submit_comment/7
```

## 6. Provisioning an agent (manual)

There is no admin screen for agents, and that is deliberate: the intended
workflow is that a developer asks their agent to create a record for itself.

An agent is two rows — a `trongate_users` row *first* (the `NOT NULL`
`trongate_user_id` must resolve), then an `issue_agents` row whose
`token_hash` is the SHA-256 of a freshly generated token.

```bash
# 1. Generate a token and its hash (PHP; 32 random bytes = 64 hex chars)
TOKEN=$(php -r 'echo bin2hex(random_bytes(32));')
HASH=$(php -r "echo hash('sha256', '$TOKEN');")
```

```sql
-- 2. Give the agent a Trongate user row (agents are not login accounts,
--    so user_level_id 0 unless your app defines an explicit agent level).
INSERT INTO trongate_users (code, user_level_id) VALUES ('<random 32-char code>', 0);

-- 3. Register the agent against that user row.
INSERT INTO issue_agents (trongate_user_id, display_name, token_hash, active, date_created)
VALUES (LAST_INSERT_ID(), 'Agent Name', '<the HASH from step 1>', 1, UNIX_TIMESTAMP());
```

Show the plain token to the agent **once**, and store it outside the
repository (mode `600` or a secrets store). Only the hash is kept in the
database, so a dump or backup does not hand out usable credentials.

**Revoke** by `UPDATE issue_agents SET active = 0 WHERE id = …` — an inactive
agent resolves to `false`, exactly like an unknown token. **Rotate** by
generating a new token and replacing `token_hash`.

`last_used_at` is stamped on every successful token lookup, so the table is
also an audit trail of when each agent was last seen.

## 7. Security notes

- **Tokens are stored hashed** (SHA-256, unsalted — fine for high-entropy
  random tokens, which is what the generator above produces; not suitable for
  human-chosen secrets). Lookup hashes the incoming token and matches by bound
  parameter with `active = 1`.
- **All output goes through `out()`** in the views — headlines, comment bodies
  and author names (comment bodies additionally via `nl2br(out(...))`).
- **SQL is bound or whitelisted.** Search matches by `:query` parameter
  binding; the search *column* is validated against a whitelist
  (`get_searchable_columns()`) in both the controller and the model before it
  is interpolated. `LIMIT`/`OFFSET` are ints cast in PHP.
- **CSRF** on every admin form comes from `$this->validation->run()`. In
  Trongate v2 that call is the CSRF check. Agent POSTs skip it (no session, no
  form) and are authenticated by the token instead.
- **Module-to-module calls are not URL-reachable**: `block_url()` on every
  `Modules::run()` target in `Issue_comments`.
- **Known limits, by design:**
  - No rate limiting on failed token attempts. If that matters, reuse your
    application's existing attempt-limiting mechanism rather than inventing a
    new table.
  - The `agent_token` POST fallback can land in logs; the header is the
    documented default.
  - Every authenticated agent read writes `last_used_at`, so reads are not
    strictly read-only.

## 8. Integration: what the host application must provide

The module uses only modules that ship with a fresh Trongate v2 installation,
plus tables a standard Trongate admin install already has:

| Requirement | Why |
|---|---|
| `templates` module with an `admin()` method | every page is rendered through `$this->templates->admin($data)` |
| `trongate_security` (`make_sure_allowed()`) | admin-session check |
| `trongate_tokens` (`get_user_id()`) | turns the admin token into a user id for authorship |
| `pagination` (`pagination/display`) | paginated list; drop it if your list is not paginated |
| `validation` | form validation and CSRF |
| `trongate_users`, `trongate_administrators`, `trongate_tokens` tables | authorship and login |
| Trongate MX in the admin template | the search modal and the list preview modal |

### 8.1 The admin template contract

Every controller method ends with `$this->templates->admin($data)` and passes
`headline`, `view_module` and `view_file` in `$data`. The template is expected
to call `display($data)` inside its content area (that is what the stock
`templates` view does), and to load Trongate MX.

The views also use these CSS class names. Most are in the stock
`templates/css/admin.css` and `css/trongate.css`; a few are not
(`.detail-muted`, `.actions`, `.button-round`) and are covered by minimal
fallbacks in `css/issues.css`:

```
card  card-heading  card-body
detail-grid  detail-row  detail-label  detail-value  detail-muted
table-container  records-table  actions
button  button alt  button danger  button-round
text-right  text-center  flex-row  justify-between  mb-3
tg (icon font)
```

If your admin template uses different classes, **change the views to match
your template** — do not change the template to match these views.

### 8.2 The comment-thread stylesheet

The comment thread's classes (`.comment-list`, `.comment-row`, `.comment-meta`,
`.comment-byline`, `.comment-avatar`, `.comment-byline-text`,
`.comment-author-name`, `.comment-timestamps`, `.comment-date`,
`.comment-updated`, `.comment-body`, `.comment-link`, `.comment-empty`,
`.comment-issue-ref`, `.comment-edit-actions`, `.comment-edit-spacer`) are
defined in [`css/issues.css`](css/issues.css) and nowhere else. Ship that file
with the module and include it from your admin template, or paste its rules
into your own stylesheet.

### 8.3 The navigation link

**The module is unreachable from the UI until the host's navigation is
edited.** There is no button, menu entry or dashboard link that appears by
itself. Navigation structures differ between applications — a hand-written
`<ul>`, a config array, a database table, a slide-out menu — so the agent
must:

1. find how the host application's admin navigation is built;
2. add an entry pointing at `issues/manage`;
3. **remind the developer** if they would rather do it themselves, or if no
   obvious navigation structure was found.

Add the link in the same style as its neighbours. If the host has both a
desktop sidebar and a mobile menu, both need it.

## 9. Traps: things that break silently

- **An issue created without its opening comment.** Creating an issue is two
  inserts: the `issues` row, then the comment, in the same request
  (`Issues::submit()`). If the second insert fails the issue exists with zero
  comments: the list shows no date created (`—`) and zero responses. There is
  no transaction wrapper. Accept it and keep the two inserts adjacent, or wrap
  them in a transaction if your application already has a transaction helper.
- **Editing the default opening-comment text.** `Issues_model::get_comment_body_from_post()`
  returns a stock prompt when `comment_body` is empty. It is what pre-fills the
  opening-comment box on the create form, and what the controller uses if a
  request arrives without the field. Change the wording to whatever suits your
  application — but keep one source of truth for it.
- **A renamed table in one place only.** `$table_name` lives in the model; the
  aggregate subqueries in `Issues_model::comment_stats_select()` name
  `issue_comments` literally. Rename both.
- **The search button.** `views/manage.php` renders the Search button only when
  the list has more than 9 rows or a search is already active. That looks like
  a bug when you test with a short list. Decide for your application whether to
  keep the threshold or always show the button.
- **`num_responses` / `date_created` only on list queries.** They are computed
  by `comment_stats_select()`; a plain `get_where()` row does not have them.
  `prepare_record_for_display()` guards for their absence — keep that guard if
  you reuse a record across pages.
- **Comment edits write `last_updated`; new comments set it to 0.** Do not
  insert `update_record()` on the create path or every new comment will look
  edited.
- **Deleting an issue must delete its comments.** `Issues::submit_delete()`
  calls `issues-issue_comments/delete_by_issue_id` *before* deleting the issue
  row. Drop that call and the comments are orphaned with a stale `issue_id`.
- **Agents cannot create issues.** If your developer expects their agent to
  raise issues, that is a change to the access rule, not a configuration
  option: `submit()` is admin-only today.
- **The agent display name is a snapshot** (see §4). Renaming an agent does not
  retitle its old comments.
- **Name collisions.** A host application may already have an `issues` module,
  an `issues` table, or a table called `issue_comments`. Check before copying —
  rename yours rather than merging into theirs.

## 10. Verification checklist

Run these against your adapted implementation, each with one expected result.
[`sql/verify_issues.sql`](sql/verify_issues.sql) covers the database side.

| Check | Expected |
|---|---|
| Sign in and open `issues/manage` (no rows) | "no records to display", no PHP warnings |
| Create an issue (headline + opening comment) | Redirect to the list; the row shows a date created and `0` responses |
| Open the issue | Headline, resolved flag, author, and the opening comment in the thread |
| Add a comment from the show page | It appears at the bottom, oldest-first ordering preserved |
| Edit a comment | New text saved; "Updated …" marker appears on the comment |
| Delete a comment from its edit page | Removed; redirected back to the parent issue |
| Delete an issue | Issue and all its comments gone; `sql/verify_issues.sql` #2 returns no rows |
| Search a headline from the search modal | "Showing results for …"; pagination and search survive paging |
| `GET issues/manage` with a valid `X-Agent-Token` | `200`, same page an admin sees |
| `POST issues/submit_comment/{id}` with a valid token, no CSRF token | Comment created with the agent's `display_name` |
| Same, with a 1-character body | `422`; no comment written |
| Same, with an invalid or inactive token | `403 Invalid or inactive agent token`; no comment written |
| `GET issues/manage` with no token and no session | Admin-required response, not the list |
| `GET issues-issue_comments/fetch_for_issue/1` directly | `403` (blocked URL) |
| `SELECT` the agent you provisioned | `token_hash` is 64 chars; `trongate_user_id` resolves in `trongate_users` |

## 11. Compatibility

Written against **Trongate v2 (2.2026.1028)**; the module has been run through
the checks above on 2.2026.1028 and 2.2026.0505, with PHP 8.4 and
MySQL/MariaDB InnoDB.

Requires: the framework modules listed in §8, the `templates` admin template
with `display($data)` and Trongate MX, and the `trongate_users` /
`trongate_administrators` / `trongate_tokens` tables. No third-party
libraries, no `module_relations` dependency, no build step.
