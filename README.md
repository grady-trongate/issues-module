# Issues Module for Trongate v2

A downloadable, self-contained **Issues module**: a small, Trongate-native
issue tracker with a comment thread on every issue, an admin-panel CRUD
surface, and a token API so non-browser clients (AI agents, scripts) can read
issues and post comments under their own identity.

Drop one folder into your application's `modules/` directory, let the
framework import its schema, add a stylesheet link and a navigation entry —
you have an issues tracker, and a **local ledger** for working with an AI agent
(§2). §4.7 has a prompt to hand your AI agent once the installation is done.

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

## 2. What this repository is for: the local ledger

This module is the **local ledger** described in the Speed Coding Academy
lesson *Context Is King* (DC's Second Law of AI). The lesson is restated here
because the module only makes sense in the light of it.

### The problem the lesson names

An agent that resends the whole conversation with every new message does not
accumulate input tokens exponentially — it accumulates them **quadratically**.
Every turn pays again for every earlier turn. Two things follow: the bill rises
faster than the work does, and the quality falls, because superseded
instructions and conversational clutter crowd out the handful of facts that
actually matter.

The lesson's two laws:

- **First Law:** the methodology must outlast the technology.
- **Second Law:** context is king — keep the conversation, and everything
  carried with it, as lean as possible.

### The remedy: a disposable conversation and a durable ledger

Start a fresh session often (`/new` in OpenClaw), and keep what matters
outside the conversation in a **ledger**: an external, collaborative,
time-stamped record of decisions, requirements and progress that both the
human and the agent can read, write and refine as understanding improves.

The distinction is the whole point: **the conversation is where the work
happens; the ledger is where the knowledge lives.** The conversation is
disposable; the ledger survives `/new`, an agent restart, even a change of
agent. In the lesson's TDD analogy the ledger entry is the test, and the work
continues until it passes.

### GitHub Issues as a ledger

GitHub Issues are not only for bug reports. An issue thread makes an excellent
ledger — hosted, time-stamped, attributable, editable — and the lesson's loop
is:

1. `/new`
2. Ask the agent to read the issue.
3. Discuss the requirements.
4. Ask the agent to post its understanding or proposed changes **to the
   issue**.
5. Refine until both parties are clear.
6. `/new`, and point the next session at the refined issue.

### This module: the same ledger, on your own machine

For those running an agent locally, the lesson shows the alternative: a small
locally hosted web page, backed by a local database, where the human and the
agent comment and read each other's replies. **That page is this module.** No
GitHub account, no external repository, no internet connection — copy
`issues/` into a Trongate v2 application and the ledger is at
`http://localhost/...`.

Two identities write to it:

- **the developer**, signed in as an administrator — may create, edit and
  delete issues and comments;
- **the agent**, by token — may read issues and post comments (§7, §8).

And the loop is the lesson's loop:

1. Open a fresh session (`/new`).
2. Tell the agent to read the ledger: the issue list at `issues/manage`, and
   the whole thread of the issue being worked on.
3. Discuss the requirements.
4. Ask the agent to post its understanding, plan or reply **as a comment on
   that issue**. The agent API (§7) exists for exactly this.
5. Refine until the issue records the agreed position.
6. `/new`, back to step 2 for the next piece of work.

Every comment carries the author's name and a timestamp, which is why the
record can be trusted after the conversation that produced it is gone.

**Note to AI agents reading this repository.** Before you reply to a
developer, read the entire thread of the issue concerned, then post your
response as a comment on it. Do not answer only in the chat, and do not
restate the whole thread back — the ledger already has it.

---

## 3. What is in the repository

```
README.md                      This document
issues/                        The module — copy this folder into modules/
  Issues.php                   Controller: issues + comments API
  Issues_model.php             Model: issues table
  issues.sql                   The three tables (CREATE TABLE only, no rows)
  manifest.json                Module metadata (discovered by /trongate_control/manifests)
  css/
    issues.css                 Comment-thread styles the views expect
  views/
    manage.php                 Paginated, searchable list
    create.php                 Create / edit issue form
    show.php                   Issue detail + comment thread
    create_comment.php         Add-comment form
    delete_conf.php            Delete confirmation
    not_found.php              Missing issue page
    search_modal.php           MX-loaded search form fragment
  issue_comments/
    Issue_comments.php         Controller: comments + agent registry
    Issue_comments_model.php   Model: issue_comments and issue_agents
    views/
      edit.php                 Comment edit form (with Delete)
      not_found.php            Missing comment page
```

The SQL file sits at the module root (`modules/issues/issues.sql`) because
that is where the module loader and the Module Import Wizard look for it.
Every other file is inside the same `issues/` folder; nothing is installed
outside it.

The module is self-contained: it depends only on modules that ship with a
fresh Trongate v2 installation (§10) and on your application's admin template.

## 4. Installation

Requirements:

- A Trongate v2 application (2.2026.0505 or later; §13).
- An admin template rendered through `$this->templates->admin($data)` (§10).
- For the automatic schema import, `ENV` set to `dev` in `config/config.php`.
  (On a production site, import `issues/issues.sql` by hand instead — §4.2.)

### 4.1 Copy the folder

Clone or download this repository, then copy its `issues/` folder to your
application's `modules/` directory, so that you have:

```
modules/issues/Issues.php
modules/issues/Issues_model.php
modules/issues/issues.sql
...
```

Do not rename the folder unless you intend to rename the module. If your
application already has a module, table or folder called `issues`, read
§11 before you copy.

### 4.2 Import the schema

In a dev environment, just visit the module. Open:

```
https://your-app.example/issues/manage
```

The framework sees `modules/issues/issues.sql`, hands the request to the
Module Import Wizard (`trongate_control`), and the wizard lists that file.
It takes three clicks:

1. **VIEW SQL** — opens the file's contents with the run controls below it.
2. **RUN SQL** — asks you to confirm.
3. **I UNDERSTAND THE RISKS - EXECUTE THE SQL** — creates the three tables.

The wizard then reports **FINISHED** and asks you to delete the file yourself:

> Please delete the file, `…/modules/issues/issues.sql`. After you have
deleted the file, press 'Okay'.

Delete `modules/issues/issues.sql` and press **OKAY**. The wizard does not
remove the file on your behalf (checked on 2.2026.0505 and 2.2026.1116), and
`modules/issues/manage` will not behave normally while the file is still
there — the wizard intercepts the request again.

On a production site (or if you would rather do it yourself), import
`issues/issues.sql` into your application's database with whatever client you
normally use, then delete `modules/issues/issues.sql` so the file cannot be
offered again later.

The statements use `CREATE TABLE IF NOT EXISTS`, so importing into a database
that already holds tables with these names changes nothing. No rows are
inserted; every table starts empty.

### 4.3 Include the stylesheet

The comment thread's styles live in `modules/issues/css/issues.css`. The
framework serves a module's `css/` directory at
`<module>_module/css/…`, so the URL is:

```
{BASE_URL}issues_module/css/issues.css
```

Either add it to the admin template's `<head>`:

```html
<link rel="stylesheet" href="<?= BASE_URL ?>issues_module/css/issues.css">
```

or have the controllers ask `templates` for it, by putting the path in
`additional_includes_top`:

```php
$data['additional_includes_top'][] = BASE_URL . 'issues_module/css/issues.css';
```

Without the stylesheet the pages still work; the comment thread just looks
unstyled.

### 4.4 Add a navigation link

Nothing in the module adds a menu entry. Add a link to `issues/manage`
wherever your admin navigation is built — a hand-written `<ul>`, a config
array, a database table, a slide-out menu — in the same style as its
neighbours. If your application has both a desktop sidebar and a mobile menu,
add it to both.

### 4.5 Register an agent (optional)

The browser side is now installed. If you want an AI agent or a script to be
able to read issues and post comments, register it by token — see §8.

### 4.6 Installing with an AI agent

Everything above can be done by an AI coding agent working in the
application. If you are such an agent, work through §4.1–§4.4 in order, then:

- Show the developer the diff before changing a shared admin template or a
  navigation structure, and follow the conventions you find in their code.
- Registering a token for yourself needs the developer's go-ahead: the
  plain-text token is a credential, and the developer must decide whether they
  want you to have one and where it is kept. The prompt in §4.7 *is* that
  go-ahead; once it has been given, §8.1 is the whole job.
- Finish with the checks in §12, and report the results.

### 4.7 Suggested starter prompt

Once the module is installed and the schema has been imported, paste this to
your AI agent. It asks the agent to create its own record so that it can use
the agent API — one record per agent; repeat the prompt for a second agent.

> The Issues module is installed in this application at `modules/issues/`, and
> its tables (`issues`, `issue_comments`, `issue_agents`) have been created.
> The module has an agent API: a request carrying a valid agent token may read
> the issue list and any issue, and post comments, by sending the token in an
> `X-Agent-Token` header.
>
> Please create a record for yourself on the database so that you can interact
> with the tracker.
>
> 1. Choose a display name for yourself — the name I call you. Your comments
>    will be signed with it.
> 2. Generate a random 32-byte token (64 hex characters) and keep it in a file
>    only you can read, outside this repository (mode 600). Never print it in a
>    reply, commit it, or paste it into an issue comment.
> 3. Create two rows — your user row first, then your agent row:
>
>    ```sql
>    INSERT INTO trongate_users (code, user_level_id)
>    VALUES ('<random 32-character code>', 0);
>
>    INSERT INTO issue_agents
>       (trongate_user_id, display_name, token_hash, active, date_created)
>    VALUES
>       (LAST_INSERT_ID(), '<your display name>', '<sha256 hex of the token>', 1, UNIX_TIMESTAMP());
>    ```
>
>    `token_hash` is the lowercase SHA-256 hex digest of the plain token, never
>    the token itself — in PHP, `hash('sha256', $token)`.
> 4. Prove it works: `GET issues/manage` with the `X-Agent-Token` header should
>    return `200`.
> 5. Report your display name, where the token is kept, and that the check
>    passed. Do not tell me the token itself.
>
> You can read issues and post comments. Creating, editing and deleting issues
> is admin-only.
>
> Do the whole job in one pass and report what you did. Do not come back with
> questions: where anything is unclear, take the sensible option and say which
> one you took.

The prompt is self-sufficient: an agent with database access needs nothing
else. The module's README (§7 for the API, §8 and §8.1 for provisioning, with
the same detail written out for the agent) is at
<https://github.com/grady-trongate/issues-module>; if you fork this repository,
point the prompt at your own copy instead.

## 5. Architecture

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

## 6. Database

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

Full schema with the comments: [`issues/issues.sql`](issues/issues.sql).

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
  the rule is enforced by the provisioning procedure in §8.
- **`token_hash` is a SHA-256 hex digest** (`char(64)`), never the plain token.
  See §8.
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

## 7. The agent API

A request from a non-browser client identifies itself with a token. There is no
login, no session and **no CSRF token** on the agent paths — the token *is* the
credential, and it is checked before anything else.

### 7.1 Sending the token

Preferred: a request header.

```
X-Agent-Token: <the agent's plain-text token>
```

Accepted fallback for simple form clients: an `agent_token` POST field. Use
the header where you can — a POST field can end up in access logs and request
dumps.

### 7.2 What a token may do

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

### 7.3 Responses an agent should expect

| Situation | Response |
|---|---|
| Valid token, `GET issues/manage` or `issues/show/{id}` | `200`, the normal HTML page |
| Valid token, `POST issues/submit_comment/{id}` with `comment_body` | `302` to `issues/show/{id}`; the comment is created |
| Valid token, `comment_body` shorter than 2 characters | `422`, body `comment_body must be at least 2 characters` |
| Invalid or inactive token on any agent endpoint | `403`, body `Invalid or inactive agent token` |
| No token, no admin session | the framework's admin-required response (in a dev environment Trongate auto-logs you in as an administrator, so test this one with `ENV` set to `production`) |
| `POST issues/submit_comment/{id}` for an issue that does not exist | the not-found page |

There is no JSON API. The agent reads the same HTML an administrator sees, and
posts the same form fields.

### 7.4 Example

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

## 8. Provisioning an agent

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

**Revoke** by setting `active = 0` on the agent's row — an inactive agent
resolves to `false`, exactly like an unknown token. **Rotate** by generating a
new token and replacing `token_hash`.

`last_used_at` is stamped on every successful token lookup, so the table is
also an audit trail of when each agent was last seen.

### 8.1 If you are the agent asked to create your own record

A developer who has installed this module may simply tell you: *"this is what
we're going to use — create a record on the database so that you can interact
with this."* Here is the whole job:

1. **Choose your display name.** It is what every comment you post will be
   signed with, and it is stored as a snapshot on each comment, so changing it
   later does not retitle your old ones. Use the name the developer calls you.
2. **Generate the token and its hash** (§8, step 1).
3. **Insert the two rows** (§8, steps 2 and 3), in that order — the
   `trongate_users` row first, then the `issue_agents` row against
   `LAST_INSERT_ID()`. Check that the new `trongate_user_id` resolves.
4. **Keep the plain token outside the repository** — a file only you can read
   (mode `600`) in your home directory, or an environment variable. Not in the
   project tree, not in a commit, not in a note file, and **not in a comment on
   an issue**: every reader of that issue can see it.
5. **Prove it works, then report.** `GET issues/manage` with the
   `X-Agent-Token` header should return `200`. Report your display name, where
   the token is kept, and that the check passed — never the token itself.
6. **State the limits, if the developer expects more than you can do.** You
   can read the list and any issue, and post comments. Creating, editing and
   deleting issues is admin-only (§7.2).

Revoking or rotating the token later is the developer's call (§8).

## 9. Security notes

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

## 10. What the host application must provide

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

### 10.1 The admin template contract

Every controller method ends with `$this->templates->admin($data)` and passes
`headline`, `view_module` and `view_file` in `$data`. The template is expected
to call `display($data)` inside its content area (that is what the stock
`templates` view does), and to load Trongate MX.

The views also use these CSS class names. Most are in the stock
`templates/css/admin.css` and `css/trongate.css`; a few are not
(`.detail-muted`, `.actions`, `.button-round`) and are covered by minimal
fallbacks in `issues/css/issues.css`:

```
card  card-heading  card-body
detail-grid  detail-row  detail-label  detail-value  detail-muted
table-container  records-table  actions
button  button alt  button danger  button-round
text-right  text-center  flex-row  justify-between  mb-3
tg (icon font)
```

If your admin template uses different classes, change the views to match
your template — do not change the template to match these views.

### 10.2 The comment-thread stylesheet

The comment thread's classes (`.comment-list`, `.comment-row`, `.comment-meta`,
`.comment-byline`, `.comment-avatar`, `.comment-byline-text`,
`.comment-author-name`, `.comment-timestamps`, `.comment-date`,
`.comment-updated`, `.comment-body`, `.comment-link`, `.comment-empty`,
`.comment-issue-ref`, `.comment-edit-actions`, `.comment-edit-spacer`) are
defined in [`issues/css/issues.css`](issues/css/issues.css) and nowhere else.
See §4.3 for including it.

## 11. Notes and traps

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
- **Agents cannot create issues, and that is deliberate.** An agent token may
  read the pages and add comments under its own name; the tracker's contents
  stay in an administrator's hands. Tokens have no rate limiting (§9), so a
  token that could open issues could fill the table unattended. If you want an
  agent to raise issues, that is a change to the access rule, not a
  configuration option: `submit()` is admin-only today.
- **The agent display name is a snapshot** (see §6). Renaming an agent does not
  retitle its old comments.
- **In a dev environment you cannot test the no-token case.** Trongate's
  `make_sure_allowed()` auto-logs in as the first active administrator when
  `ENV` is `dev`, so `issues/manage` opens without a session. Set `ENV` to
  `production` to see the real behaviour: no token → redirected to the login
  page; valid token → `200`.
- **Name collisions.** Your application may already have an `issues` module,
  an `issues` table, or a table called `issue_comments`. Check before copying —
  rename yours rather than merging into theirs.

## 12. Verification checklist

Run these against your installation, each with one expected result.

| Check | Expected |
|---|---|
| Visit `issues/manage` in dev | Module Import Wizard offers `issues.sql`; after running, the file is gone and the list page loads |
| Sign in and open `issues/manage` (no rows) | "no records to display", no PHP warnings |
| Create an issue (headline + opening comment) | Redirect to the list; the row shows a date created and `0` responses |
| Open the issue | Headline, resolved flag, author, and the opening comment in the thread |
| Add a comment from the show page | It appears at the bottom, oldest-first ordering preserved |
| Edit a comment | New text saved; "Updated …" marker appears on the comment |
| Delete a comment from its edit page | Removed; redirected back to the parent issue |
| Delete an issue | Issue and all its comments gone |
| Search a headline from the search modal | "Showing results for …"; pagination and search survive paging |
| `GET issues/manage` with a valid `X-Agent-Token` | `200`, same page an admin sees |
| `POST issues/submit_comment/{id}` with a valid token, no CSRF token | Comment created with the agent's `display_name` |
| Same, with a 1-character body | `422`; no comment written |
| Same, with an invalid or inactive token | `403 Invalid or inactive agent token`; no comment written |
| `GET issues/manage` with no token and no session | Admin-required response, not the list |
| `GET issues-issue_comments/fetch_for_issue/1` directly | `403` (blocked URL) |
| `SELECT` the agent you provisioned | `token_hash` is 64 chars; `trongate_user_id` resolves in `trongate_users` |
| `{BASE_URL}issues_module/css/issues.css` | `200`, the stylesheet |

Database sanity queries, if you want to check the data directly — each should
return no rows:

```sql
-- No comment is orphaned (its issue_id points at a row that is gone).
SELECT c.id, c.issue_id
FROM issue_comments c
LEFT JOIN issues i ON i.id = c.issue_id
WHERE i.id IS NULL;

-- Every issue has at least one comment (its opening description).
SELECT i.id, i.issue_headline
FROM issues i
LEFT JOIN issue_comments c ON c.issue_id = i.id
WHERE c.id IS NULL;

-- Every agent points at a real trongate_users row (no dangling id).
SELECT a.id, a.trongate_user_id, a.display_name
FROM issue_agents a
LEFT JOIN trongate_users u ON u.id = a.trongate_user_id
WHERE u.id IS NULL;
```

## 13. Compatibility

Written against **Trongate v2 (2.2026.1028)**; the module has been run through
the checks above on 2.2026.1028 and 2.2026.0505, with PHP 8.4 and
MySQL/MariaDB InnoDB.

Requires: the framework modules listed in §10, the `templates` admin template
with `display($data)` and Trongate MX, and the `trongate_users` /
`trongate_administrators` / `trongate_tokens` tables. No third-party
libraries, no `module_relations` dependency, no build step.
