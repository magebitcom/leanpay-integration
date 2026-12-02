# Leanpay payment plugin

The Magento 2 module `Leanpay_Payment` (Composer package `leanpay/payment`) that adds Leanpay installment payments, the installment badge and Leanpay promotions to a merchant's shop. The repository is the module only: no shop, no containers, no tests. It is developed through the submodule of the [website repository](https://github.com/magebitcom/leanpay-magento-website), see [local setup](docs/operations/local-setup.md).

## Branches and pull requests

Read from the merged pull requests and the commit log of this repository.

- `master` holds the released code and `staging` is what the Luma test shop runs. The Hyva test shop runs `master`.
- Cut a feature branch `feature/LMM-<n>` from `master`, and open the pull request into `staging`.
- A feature branch that conflicts with `staging` stays clean: cut `feature/LMM-<n>-PR_STAGING` from `staging`, merge the feature branch into it, and open the pull request from there.
- A release is a branch `release/<dd.mm.yyyy>` from `master` that collects the approved feature branches, with a pull request into `master`. A feature branch has also gone into `master` directly with its own version bump.
- A feature branch for the plugin's Slovenian-market version opens its pull request into `leanpay-slovenia-v-1.0.0`, and into `staging` and `master` beside it when the change belongs in the released plugin too.
- Release steps: [Releases](docs/operations/releases.md#the-release), The release. They are the version bump in `composer.json`, the release notes in `docs/releases/<version>.md` plus a summary at the top of `docs/releases/README.md`, the tag (no `v` prefix), the GitHub release and the Packagist check.
- Commit subjects start with the ticket key: `LMM-<n> <what changed>`. A docs-only commit is `docs(LMM-<n>): <what changed>`.

## Rules

- Keep checkout, the product-page badge and the listing badges on one promotion resolution; the badge must never advertise terms checkout does not apply ([promotions](docs/functionality/promotions.md)).
- Listing and widget code must not run a query per product card: promotion data is preloaded once per page.
- The notification route has no form key check; keep its signature check intact ([Paying with Leanpay](docs/functionality/paying-with-leanpay.md)).
- What the Hyva add-on reads (settings, promotion and plan lookups, the listing preload) changes only compatibly, or the add-on is released together with it ([system map](docs/architecture/README.md)).
- Never put an API key, secret word or sandbox login in the code, a doc or a ticket comment: they live in the shop's admin configuration.
- Leave the files in `docs/releases/` as they are, except to add the notes of a new release.

## Checks

No hook manager and no test suite exist. The docs check runs on pull requests into `staging`, `master` and `leanpay-slovenia-v-1.0.0`, and by hand ([docs/MAINTAINING.md](docs/MAINTAINING.md) says how). What to test by hand is in [testing](docs/testing/README.md).

## Documentation

Docs under `docs/` must stay up to date with the code, and this is enforced: the
PR gate fails when changed code is covered by a doc that
was not updated with it (`doc.untouched`), when a covered file changed after
the doc was last checked (`review.stale`), or when a module belongs to no doc
(`covers.unclaimed`). Update the docs on the same branch as the code.

Every change to `docs/`, a one-line fix included, goes through the
`write-project-docs` skill (magebit-skills), which picks its mode from the
request, or, without the skill, through `docs/MAINTAINING.md`. Do either
once the code change is done, before you commit; until then, leave `docs/`
alone. Never edit `docs/` any other way, and add `Docs-Reviewed` lines only
once the doc has been checked against the change. How to run the check
yourself: [docs/MAINTAINING.md](docs/MAINTAINING.md).

Before you change code, read the doc that covers it: the table below names
the doc for each subject, and a doc's `covers` frontmatter lists the code it
describes.

Where to look before you work, and where a new fact goes:

| A question about, or a fact that is... | Doc |
|---|---|
| A business rule, or what the client can change | The area doc under [docs/functionality/](docs/functionality/README.md) |
| What an outside system sends, receives or owns, and the work done by hand in its dashboard | Its doc under [docs/integrations/](docs/integrations/README.md) |
| A decision, a ruling or a constraint every agent must keep, or something evaluated and rejected | [docs/decisions/](docs/decisions/README.md) |
| How the module is built, what it stores, how the Hyva add-on depends on it | [The system map](docs/architecture/README.md) |
| A fact about a test shop | The website repository's docs (the test shops live there) |
| A development setup trap | [docs/operations/local-setup.md](docs/operations/local-setup.md) |
| A procedure | [docs/operations/runbook.md](docs/operations/runbook.md) |
| How a change is released, approved or rolled back | [docs/operations/releases.md](docs/operations/releases.md) |
| A symptom, its cause and its fix | [docs/operations/troubleshooting.md](docs/operations/troubleshooting.md) |
| How a change is tested, and which suite to run | [docs/testing/README.md](docs/testing/README.md) |
| A fact true for every Magebit project | The company skill that owns it, or the Magebit Brain |
| A preference of yours that is not about this project | Your own memory |
| The state of a task | The ticket |
