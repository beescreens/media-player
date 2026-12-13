# Claude Code Review in CI (personal OAuth token)

<!-- plan-id: 0bfdb515-24e3-49bc-8749-6d2beafc4588 -->

- Date: 2026-12-13 10:40 UTC
- Agent: Claude Code
- Status: approved

## Initial request

> I want to integrate Claude Code Review in my CI taking inspirations from this official documentation (https://code.claude.com/docs/en/github-actions#run-a-skill). I want to make use of my personal account oauth token.

## Discussion

**Claude:**

> I have what I need. Three decisions are yours to make, and each one changes the workflow file:

**Question:** How should the review post its comments on beescreens/media-player PRs? The token from `claude setup-token` only pays for the review on your personal subscription. Posting to GitHub needs a separate GitHub identity.

- Claude GitHub App (Recommended): This is the documented default. Comments are posted as claude[bot]. Someone who administers the beescreens org has to install https://github.com/apps/claude on the repo once. The plugin's "Claude already commented, skip" check works reliably.
- Built-in GITHUB_TOKEN: Nothing to install. Comments are posted as github-actions[bot], and the job needs `pull-requests: write`. The plugin may not recognise those comments as its own, so it could review the same PR again.

**Answer:**

> I want the choice to be the most idiomatic while not making claude part of the repo contributors. Keep in mind that ultimately, agents may plan/implement/review but humans are in charge of approving and merging PRs. The comments author can be claude[bot] but I don't want it to appear in the list of contributors.

**Question:** When should Claude review a PR? Each review spends your personal plan usage: at least 8 subagent calls, 3 of them on Opus. The plugin stops on its own once Claude has commented on a PR.

- Once per PR (Recommended): Runs when a PR is opened, reopened, or marked ready for review. Draft PRs and fork PRs are skipped before anything runs.
- On every push (docs example): Also runs on `synchronize`. After the first Claude comment, the plugin skips the review, but each push still starts a short run. If the first run failed (for example because you hit a usage limit), the next push retries it.
- On demand via a label: Runs only when someone adds a `claude-review` label to the PR. You get the most control over your quota, but nothing happens automatically.

**Answer:**

> Once per PR, on every commit and I should be able to ask manually for a review from the MR.

**Question:** Should I add a short "Claude Code Review" section to README.md? It would explain how to create the CLAUDE_CODE_OAUTH_TOKEN secret with `claude setup-token` and how to renew it.

- Yes, add a README section: Add setup steps next to the README's existing setup instructions, so other maintainers know how to set up and renew the secret.
- No, workflow only: Only add the workflow file. I'll give you the setup steps here in the chat instead.

**Answer:**

> Yes, add a README section

---

**Question:** Here is how I read "once per PR, on every commit": the workflow runs on every push, but the plugin reviews each PR only once. Later pushes are cheap no-ops, and they retry the review if the first one failed. For asking for a review manually from the PR page, which mechanism do you want?

- Comment `@claude review` (Recommended): Uses the `issue_comment` trigger. The action only accepts commenters with write access, and the timeline shows who asked. If you add the general @claude assistant workflow later, the two would overlap on this phrase.
- Add a `claude-review` label: One click in the PR sidebar. Only people with triage access or higher can add labels. The workflow removes the label afterwards so it can be added again, which needs `pull-requests: write` on the GITHUB_TOKEN.

**Answer:**

> Not answered

**Question:** The code-review plugin refuses to review a PR Claude has already commented on, and has no override flag. When you ask manually after a first review, what should happen?

- Force a fresh review (Recommended): The manual prompt tells Claude to ignore its earlier comments and review the PR as it stands. Each manual request costs a full review of your plan usage. The override is a plain-language instruction, so it depends on Claude following it.
- Keep the plugin's skip rule: A manual request only reviews when no Claude review exists yet, for example when the automatic run failed or hit a usage limit. It never spends usage on a second review.

**Answer:**

> Not answered

---

**Claude:**

> No response requested.

**Comment:**

> Our conversation was interrupted. Ask me the questions you meant to ask again.

---

**Question:** Here is how I read "once per PR, on every commit": the workflow runs on every push, but the code-review plugin reviews each PR only once. Later pushes are cheap no-ops, and they retry the review if the first one failed. For asking for a review manually from the PR page, which mechanism do you want?

- Comment `@claude review` (Recommended): Uses the `issue_comment` trigger. The action only accepts commenters with write access, and the timeline shows who asked. If you add the general @claude assistant workflow later, the two would overlap on this phrase.
- Add a `claude-review` label: One click in the PR sidebar. Only people with triage access or higher can add labels. The workflow removes the label afterwards so it can be added again, which needs `pull-requests: write` on the GITHUB_TOKEN.

**Answer:**

> No you didn't understand. I meant to trigger the review upon PR creation AND on every susbequent commit AND manually through @claude review.

**Question:** The code-review plugin refuses to review a PR Claude has already commented on, and it has no flag to override that. When you ask for a review manually after a first review, what should happen?

- Force a fresh review (Recommended): The manual prompt tells Claude to ignore its earlier comments and review the PR as it stands. Each manual request costs a full review of your plan usage. The override is a plain-language instruction, so it depends on Claude following it.
- Keep the plugin's skip rule: A manual request only reviews when no Claude review exists yet, for example when the automatic run failed or hit a usage limit. It never spends usage on a second review.

**Answer:**

> Rework the approach not to depend on the limiting plugin. Find a simple and cut-and-dried workaround that allows for multiple subsequents reviews. Ideally, I want to be able to also set the effort of the review dynamically be it through configuration or parameters.

---

**Comment on the plan:**

> Integrate into the existing main.yaml workflow file and change the effort parameter in order for it to be a flag in the MR (if no flag then default effort). Make sure that this run on every feature branch, no need to review the main branch since we are following the standard git flow (main -> branch out into feature branch -> push commits on it -> merge back onto main)

---

**Claude:**

> Understood. Before I rewrite the plan, there's one ambiguity. "A flag in the MR" could mean two different mechanisms, and they work differently:

**Question:** "A flag in the MR" for the review effort: which of these do you mean? In both cases, no flag means the review runs at Claude Code's default effort.

- A PR label (Recommended): Labels such as `claude-effort:high` on the PR. A label stays on the PR, so every automatic review on later pushes and every `@claude review` uses that effort until the label is removed.
- A flag in the comment: The effort is given only when asking manually, e.g. `@claude review --effort high`. Automatic reviews on push always use the default effort.

**Answer:**

> Not answered

---

**Question:** "A flag in the MR" for the review effort: which of these do you mean? In both cases, no flag means the review runs at Claude Code's default effort.

- A PR label (Recommended): Labels such as `claude-effort:high` on the PR. A label stays on the PR, so every automatic review on later pushes and every `@claude review` runs at that effort until the label is removed. With no label: `/code-review --comment 42` at the default effort.
- A flag in the comment: Only when asking manually, e.g. `@claude review --effort high` runs `/code-review high --comment 42`. Automatic reviews on push always run at the default effort.

**Answer:**

> A PR label (Recommended)

---

**Comment on the plan:**

> Separate the workflow back into a separate file to prevent the noise in the Actions tab and remove the trigger on every subsequent commits.

---

**Comment on the plan:**

> Add a trigger which also run a code review when a PR is approved

---

**Comment on the plan:**

> Let's change our trigger approach and keep only the manual trigger alongside when a contributor sets his PR as "Ready for review". Additionally, suggest me a fix for the first known trade-off knowing I want to avoid skipped run. If not easily feasible, skip it.

---

**Question:** To avoid skipped runs, the workflow can drop the `@claude review` comment and trigger only on `ready_for_review`. You would ask again from the PR page by clicking "Re-run jobs" on the Claude check (Checks tab, up to 30 days after the first run), or by "Convert to draft" then "Ready for review". Either way it reviews the latest commits at the current label's effort. Which do you want?

- Re-run / draft toggle (Recommended): Triggers only on `ready_for_review`, so there are no skipped runs at all. There is no comment parsing, and no `issue_comment` permissions to worry about. The draft toggle notifies the requested reviewers again.
- Keep `@claude review`: Keep the comment trigger and accept the trade-off: every comment on any issue or PR creates a skipped run in the Claude Code Review workflow's list (`main.yaml` is unaffected).

**Answer:**

> Re-run / draft toggle (Recommended)

## Final plan

<!-- final-plan -->

# Claude Code Review in CI (personal OAuth token)

## Context

We want Claude to review pull requests on `beescreens/media-player`, following
https://code.claude.com/docs/en/github-actions#run-a-skill, billed to the
maintainer's personal Claude subscription (`claude setup-token` →
`CLAUDE_CODE_OAUTH_TOKEN`). The user's requirements:

- A **separate workflow file**. `main.yaml` is untouched.
- Review a PR when a contributor marks it **Ready for review**, and on manual
  request from the PR page, with **no skipped runs** in the Actions tab.
  - Manual request: **Re-run jobs** on the Claude check, or **Convert to draft**
    then **Ready for review**.
  - So `ready_for_review` is the only trigger. There is no `issue_comment`,
    which would start a run for every comment.
- The effort is a **PR label** `claude-effort:<low|medium|high|xhigh|max>`.
  Without a label, Claude Code's default effort applies.
- Agents review; humans approve and merge. claude[bot] may comment but must
  never commit, so it never shows up in the repo's contributor list.

**Engine: the built-in `/code-review` skill, not the documented plugin.** The
docs example runs `code-review@claude-plugins-official`. That plugin stops when
"Claude has already commented on this PR" and has no override, so a re-run would
never get a second review. Claude Code's built-in
`/code-review [low|medium|high|xhigh|max] [--comment] [pr#]` has no such rule
(checked in the installed v2.1.346 binary):

- `--comment` posts each finding as an inline comment through
  `mcp__github_inline_comment__create_inline_comment`.
- It reads the diff with `gh pr diff <PR>`.
- With no level given, a fresh CI session uses its default effort.

The action's inline-comment server reads the PR head SHA live with `pulls.get`
on each post, so comments from a re-run attach to the latest commit (checked in
the action's source).

Auth for posting: the **Claude GitHub App** (the action's default, OIDC via
`id-token: write`), so comments appear as claude[bot].

## Changes

### 1. New `.github/workflows/code-review.yaml`

Use `main.yaml`'s conventions: `.yaml` extension, 4-space indent, a
workflow-level `concurrency` block with a short comment, short step names,
`actions/checkout@v7`. Then run Prettier, because `proseWrap: always` refolds
long scalars.

- `name: Claude Code Review`
- **Trigger:** `on.pull_request.types: [ready_for_review]`. Add a comment that
  re-running the job, or converting to draft and marking ready again, asks for
  another review.
- **Concurrency:** group `${{ github.workflow }}-${{ github.event.pull_request.number }}`,
  `cancel-in-progress: true`. A newer request cancels a running review of the
  same PR.
- **Job `review`** ("Review with Claude")
  - `if: github.event.pull_request.head.repo.full_name == github.repository`.
    GitHub withholds secrets from fork PRs. This is the only case that can
    produce a skipped run.
  - `timeout-minutes: 30`.
  - **Permissions:** `contents: read`, `pull-requests: read`, `issues: read`,
    `id-token: write`.
  - **Steps:**
    1. **Checkout** (`actions/checkout@v7`) with
       `ref: refs/pull/${{ github.event.pull_request.number }}/head` and
       `fetch-depth: 1`. A re-run replays the original `github.sha`; the head ref
       gets the latest commits, and the skill only uses local files for context
       when they contain the diff's added lines.
    2. **Resolve review arguments** (id `review`, bash, with env
       `GH_TOKEN: ${{ github.token }}` and
       `PR_NUMBER: ${{ github.event.pull_request.number }}`).
       - Read the PR's labels as they are now with
         `gh pr view "${PR_NUMBER}" --repo "${GITHUB_REPOSITORY}" --json labels --jq '.labels[].name'`,
         so a re-run picks up a label changed since the original event.
       - Walk `max xhigh high medium low`; the first matching
         `claude-effort:<level>` wins (the highest, if several are set).
       - Write `arguments=${level:+${level} }--comment ${PR_NUMBER}` to
         `$GITHUB_OUTPUT`.
    3. **Review** with `anthropics/claude-code-action@v1`:
       - `claude_code_oauth_token: ${{ secrets.CLAUDE_CODE_OAUTH_TOKEN }}`
       - `prompt: /code-review ${{ steps.review.outputs.arguments }}`
       - `claude_args` (a `|` block scalar, so Prettier doesn't refold it):
         - `--allowedTools "mcp__github_inline_comment__create_inline_comment,Bash(gh pr diff:*),Bash(gh pr view:*)"`.
           The inline-comment MCP server only starts when this list names it.
         - `--disallowedTools "Bash(git add:*),Bash(git rm:*),Bash(git commit:*),Bash(git push:*),Bash(gh pr review:*),Bash(gh pr merge:*),Bash(gh api:*)"`.
           Per the action's security.md, deny rules for git add/rm/commit/push
           in `claude_args` also cover its commit scripts. Claude can't commit,
           so it never becomes a contributor. It also can't approve or merge.

### 2. `README.md`: new `## Code review with Claude` section at the end

Match the README's style: numbered steps, **bold** UI labels, 80 columns.

1. A Claude Pro, Max, Team or Enterprise account runs `claude setup-token`.
   Reviews use that person's plan usage.
2. Add the repository secret `CLAUDE_CODE_OAUTH_TOKEN` (**Settings → Secrets and
   variables → Actions**).
3. An org owner installs the Claude GitHub App (https://github.com/apps/claude)
   on the repository.
4. Create the labels `claude-effort:low`, `claude-effort:medium`,
   `claude-effort:high`, `claude-effort:xhigh` and `claude-effort:max`
   (**Issues → Labels**).
5. Usage:
   - Open the PR as a draft. Claude reviews it when you click **Ready for
     review**.
   - To ask again, click **Re-run jobs** on the **Review with Claude** check (up
     to 30 days after its first run), or **Convert to draft** then **Ready for
     review**. Either reviews the latest commits.
   - A `claude-effort:*` label sets the effort of the next review.
6. Renewal: when runs fail to authenticate, run `claude setup-token` again and
   replace the secret.
7. Claude only comments. It cannot commit, approve or merge.

### 3. Memory (after approval)

Save a `feedback` memory: Claude must never appear as a repo contributor. Leave
the `Co-Authored-By: Claude` trailer out of commits here (GitHub counts
co-authors as contributors; the history has none), and humans approve and merge
PRs. Commits are made only if the user asks.

## Known trade-offs (no action)

- A PR opened directly as ready (not as a draft) fires no `ready_for_review`
  event. It is only reviewed after **Convert to draft** → **Ready for review**.
- **Re-run jobs** only works up to 30 days after the original run. The draft
  toggle always works, but it notifies the requested reviewers again.

## Verification

1. `npx prettier --check .github/workflows/code-review.yaml README.md` (CI's
   `review-javascript` job runs `prettier --check .`), fixing with `--write` if
   needed.
2. Manual setup, done by the user: create the secret, install the App, and
   create the labels.
3. Open this branch's PR as a draft, then click **Ready for review**. The PR
   uses its own workflow file, so everything can be tested before merge.
   - `Review with Claude` runs, and its log shows `/code-review --comment <n>`.
   - claude[bot] posts inline comments, or the log says there were no findings.
4. Push a commit and add a comment: no `Claude Code Review` run appears, not
   even a skipped one.
5. Add `claude-effort:high` and click **Re-run jobs**:
   - The log shows `/code-review high --comment <n>`.
   - It reviews the new commit, and its comments attach to the latest head.
6. **Convert to draft** → **Ready for review**: a new run starts.
7. Confirm that no commit by claude[bot] exists on the PR.
8. No PHP or app code changes, so no Pest tests.

## Outcome

<!-- outcome -->

> The workflow is done. Next I'll save the preference about contributors, as the plan says:
