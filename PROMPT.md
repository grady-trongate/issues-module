# Sample prompt — give this to your AI agent

A ready-made prompt to hand to an AI coding agent when you want an Issues
module added to an existing Trongate v2 application.

Replace the two placeholders (or leave them — the prompt tells the agent to
work them out from the application's config), then paste the block into your
agent's chat. Nothing else needs changing.

| Placeholder | Replace with | Example |
| --- | --- | --- |
| `[APP_NAME]` | The folder name of your Trongate v2 application | `tg_app` |
| `[BASE_URL]` | The base URL of that application, **with the trailing slash** | `http://localhost/tg_app/` |

## The prompt

```text
I'd like you to add an Issues module to my Trongate v2 application, using a
Trongate "Learner Repo" as your reference.

The application is called [APP_NAME] and its base URL is [BASE_URL]. If those
bracketed values have not been filled in, get them from the application's own
config rather than asking me.

What a Learner Repo is
----------------------
A Learner Repo is not a package, a library or a plugin. It cannot be installed
and it must not be copied verbatim into my application. It is a public, worked
example of a Trongate module — its schema, its controllers, its views, and the
reasoning behind each decision — written so that an AI agent can study it and
then write an adapted version for a different application. What transfers is the
behaviour, the schema and the boundaries. What does not transfer is the naming:
table names, module names, column names, the admin template, the navigation and
the roles that may see issues all belong to my application, and you are expected
to read them from my code. Treat the repo as a lesson to learn from, not code to
import. Where my application differs, adapt quietly and note it in one line at
the end.

The Learner Repo for this job:

    https://github.com/grady-trongate/issues-module

Read `README.md` and `PORTING.md` in that repository, in full. `PORTING.md` is
the job, in order; `README.md` carries the reasoning behind each step.

Read my application as well: its config, its modules, its admin template, its
admin navigation, the sign-in / admin check it uses, and its CSS.

Then build it. Every decision a port needs has a default in PORTING.md §1 —
take the default, note it in your report, and carry on. Do not come back to me
with a list of technical questions; I have not read this repository and I do
not want to choose between options. Ask only if my own files contradict each
other, and then ask one short question rather than a questionnaire.

Work through PORTING.md steps 2–6: the schema (`sql/issues.sql`), the module
files, every rename, the navigation link and stylesheet wiring, the template
class names, and the agent row. Confirm the document root from my application's
own configuration rather than asking.

Follow Trongate v2 standards throughout: each model private to its module, and
module-to-module calls made through public controller methods; no PHP function
definitions in view files; snake_case; K&R bracing; form helpers echoed inside
one PHP block with a single `validation_errors()` above the form; `out()` for
output; parameter binding for SQL; the framework's form helpers for CSRF.

When it is built, verify it against the table in PORTING.md §7 — actually
exercise every check (admin login, empty list, create issue with opening
comment, thread renders with date and `0` responses, add/edit/delete a comment,
delete an issue and confirm its comments are gone, search, agent comment with a
valid token and no CSRF token, invalid token → 403, 1-character agent comment →
422, direct URL hit on `issues-issue_comments/fetch_for_issue/1` → 403, and
`issues/manage` with no session and no token), and run `sql/verify_issues.sql`.

Never commit an agent token, a credential, or any personal detail to the
repository.

How to reply
------------
Keep it short. When you are ready to build, reply only:
"I understand everything and I'm ready to build. Please confirm if you're happy
for me to proceed."

When it is built, reply in this exact shape and nothing more:

    I have built the issues module.

    - Defaults: <the PORTING.md §1 defaults you took, in one line>
    - Adapted: <anything you changed for my application, in one line; or "nothing">
    - Verified: every PORTING.md §7 check passed (or name the one that did not)
    - Agent token: <the plain token, on its own line, if you provisioned an agent>

No essay, no headings, no sections, no walkthrough, no restating the repo, no
list of files, and no feedback about the Learner Repo. Five lines or fewer.
```

## What to expect back

The agent should not answer with a list of technical questions. The expected
replies are one of these two, and nothing in between:

- before building: *"I understand everything and I'm ready to build. Please
  confirm if you're happy for me to proceed."*
- when finished: *"I have built the issues module."* — followed by the short
  report above.

If your agent replies with questions about options, say "Use the defaults in
PORTING.md §1 and build it." and, please, report it on
[issue #1](../../issues/1) so the Learner Repo can be tightened.
