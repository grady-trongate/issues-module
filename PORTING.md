# Porting the Issues module — the short version

The whole job, in order. The module in `modules/issues/` is the answer key:
every file named below is there, running, with the reasoning marked in the
comments. Read the README only when something here surprises you.

## What your reply to the developer should be

The developer handed you a URL and a sentence. They have not read this repo and
they do not want to. Keep every reply short. They expect one of two replies:

- before building: *"I understand everything and I'm ready to build. Please
  confirm if you're happy for me to proceed."* — one short message, not a
  list of questions;
- when finished: *"I have built the issues module."* followed by at most four
  one-line bullets: the §1 defaults you took, anything you adapted (or
  "nothing"), the verification result, and the agent token if you created one.

No essay, no headings, no sections, no walkthrough, no restating this repo.

Do not reply with technical questions. Every decision a port needs has a
**default** in §1: take the default, say in your report that you took it, and
carry on. A question is warranted only if the developer's own files contradict
each other — and then ask one short question, not a questionnaire.

## 0. The shape of it

- Two modules: `issues` (owns `issues`) and `issues-issue_comments` (owns
  `issue_comments` and `issue_agents`).
- An issue's opening description **is** its first comment, written in the same
  request. The list's "Date Created" is `MIN(comment.date_created)` and its
  "Number of Responses" is `comment_count - 1`.
- Administrators use it through the admin panel; agents use the same pages
  with an `X-Agent-Token` header, and may read and comment only.
- Page output goes through the host's `templates->admin($data)`; the comment
  thread's styles ship in `css/issues.css`.

## 1. Decisions — the defaults you take

Write these down for your report before touching a file. Most of the time lost
on a port is a half-renamed copy. **These are defaults, not questions: take
them and carry on.**

1. **Module and table names — keep the repo's:** `issues`, `issue_comments`,
   `issue_agents`, and the URL prefixes `issues/…` and
   `issues-issue_comments/…`. Grep the host for a module or table already
   using those names. If there is a collision, choose the obvious rename in the
   host's own naming style, record it, and carry on.
2. **Will agents be used? — yes.** The agent API is the point of the module.
   Create `issue_agents`, keep the token path and `require_access()`, and
   provision a row for the developer's agent (§6). Omit the agent API only if
   the developer has explicitly said they do not want agents.
3. **Who may see issues? — administrators**, through the framework's
   `trongate_security->make_sure_allowed()`, exactly as shipped. A fresh
   Trongate v2 application defines only the admin level. If the host's
   `config/login.php` defines more levels, mention that in your report; do not
   ask which roles to allow.
4. **The host's admin template — read it, do not ask about it.** Open its
   `admin()` view: does it call `display($data)`? Which CSS classes does it
   provide? Where is its navigation built — desktop menu, mobile menu, both?
   §4 tells you what to do with each answer.

Do not write these four back to the developer as questions.

## 2. Schema

Import [`sql/issues.sql`](sql/issues.sql) (or transcribe the three tables from
it). `CREATE TABLE IF NOT EXISTS` — nothing is dropped. Then confirm:

```bash
mysql -u… -p… dbname < sql/verify_issues.sql   # queries 1 and 5 first
```

Each agent needs a `trongate_users` row **before** its `issue_agents` row —
`trongate_user_id` is `NOT NULL` and has a `UNIQUE` index.

## 3. The module files

Copy both modules into the host's `modules/` directory and rename whatever
your decisions in §1 changed:

```
modules/issues/Issues.php
modules/issues/Issues_model.php
modules/issues/views/{manage,create,show,create_comment,delete_conf,not_found,search_modal}.php
modules/issues/issue_comments/Issue_comments.php
modules/issues/issue_comments/Issue_comments_model.php
modules/issues/issue_comments/views/{edit,not_found}.php
css/issues.css                      → wherever the host keeps module CSS
```

Then fix the names that the code contains literally (grep for each):

```bash
grep -rn "issues-issue_comments" modules/issues    # module-to-module calls + links
grep -rn "'issues" modules/issues                  # redirects, pagination_root, form actions
grep -rn "issue_comments\|issue_agents" modules/issues   # table names in models
```

`Issues_model::$table_name` is the issues table. The comments table and the
agents table are literal in `Issue_comments_model` and in
`Issues_model::comment_stats_select()` — rename both.

## 4. Bootstrap the module into the host

1. **Nav link.** Add an entry pointing at `issues/manage` to the host's admin
   navigation, in the host's own style. If the host has a desktop and a mobile
   menu, add it to both. If you cannot find the navigation, **tell the
   developer** — the module is unreachable from the UI until this is done.
2. **CSS.** Include `issues.css` from the admin template (e.g. a `<link>` next
   to the admin stylesheet, or `'additional_includes_top'` in `$data`). The
   thread renders unstyled without it.
3. **Template classes.** Compare the class names the views use
   (`card`, `detail-grid`, `records-table`, `button alt`, …) with the host's
   admin stylesheet; change the views to match the host, not the other way
   round. `issues.css` carries fallbacks for `.detail-muted`, `.actions` and
   `.button-round`; remove that block if your template already styles them.

## 5. Confirm the wiring

With the module in place and the host's admin session active:

1. `issues/manage` — empty list, no warnings.
2. Create an issue with an opening comment — it appears with a date created
   and `0` responses.
3. Open it, add a comment, edit it ("Updated …" appears), delete it.
4. Delete the issue — its comments go with it.
5. Search a headline.

## 6. An agent row (only if agents will use the module)

```bash
TOKEN=$(php -r 'echo bin2hex(random_bytes(32));')
HASH=$(php -r "echo hash('sha256', '$TOKEN');")
```

```sql
INSERT INTO trongate_users (code, user_level_id) VALUES ('<random 32 chars>', 0);
INSERT INTO issue_agents (trongate_user_id, display_name, token_hash, active, date_created)
VALUES (LAST_INSERT_ID(), 'Agent Name', '<the HASH>', 1, UNIX_TIMESTAMP());
```

Give the plain token to the agent once and keep it out of the repository. Then
check the agent path:

```bash
curl -H "X-Agent-Token: $TOKEN" http://your-host/issues/manage          # 200
curl -H "X-Agent-Token: $TOKEN" -d "comment_body=Posted by the agent." \
     http://your-host/issues/submit_comment/1                            # 302, comment created
curl -H "X-Agent-Token: wrong"  http://your-host/issues/manage          # 403
```

## 7. Verify

`sql/verify_issues.sql` covers the database. These are the checks that catch
real mistakes:

| Check | Expected |
|---|---|
| Create an issue | Row shows a date created and `0` responses |
| Open the issue | Opening comment present in the thread |
| Post a comment with a valid agent token and no CSRF token | Created, stamped with the agent's display name |
| Post a comment with an invalid token | `403`; nothing written |
| Post a 1-character comment as an agent | `422`; nothing written |
| `GET issues-issue_comments/fetch_for_issue/1` directly | `403` |
| Delete an issue | Its comments are gone too (verify query #2 returns no rows) |
| Search the list | "Showing results for …"; paging keeps the search |
| Visit `issues/manage` with no session and no token | Not the list — the admin check fires |

## 8. The mistakes that cost the most time

1. **Renaming a table in the model but not in `comment_stats_select()`** — the
   list query then fails or aggregates another table.
2. **Skipping the delete cascade** (`issues-issue_comments/delete_by_issue_id`)
   — orphaned comments with a stale `issue_id`.
3. **Allowing an invalid token to fall through to the admin session** — a bad
   token would silently post as the signed-in administrator. Invalid means 403.
4. **Forgetting the `trongate_users` row before the `issue_agents` row** —
   `trongate_user_id` is `NOT NULL` and dangling ids show up as "Unknown"
   authors.
5. **Changing the `author_name` snapshot logic** so that it resolves agents
   from `trongate_administrators` — agents have no administrator row; the
   snapshot is what renders.
6. **Adding a `NOT NULL` column to `issues`** without updating the insert
   payload and the views — the create form will fail at the database.
7. **Forgetting the admin-nav link** — module works, nobody can reach it.
