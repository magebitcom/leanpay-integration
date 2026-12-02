---
type: Index
title: Decisions
description: "What was decided in this module, why, and what it binds the code to, and how to add a decision."
---

# Decisions

Open a decision before you try something again that was already weighed, or before you change code a decision binds. Each decision file names the code it binds in its `covers`, so the docs check asks for it when that code changes.

## Adding a decision

Add a decision only when a source states its reason, a plausible change would break it, and it records a real choice: an alternative tried or weighed and rejected, a measured cost, or a limit outside the module (a law, a contract, a rule of Leanpay or another third party). Anything else, such as a rule that only says what a feature does, a bug fix or a workaround for how Magento behaves, is one line under "Before you change it" in the doc of the part it changes.

- Name the file by its rule, as a slug: `promotion-badge-uses-checkout-resolution.md`. No ids, and the name stays when the decision changes.
- Frontmatter: `type: Decision`, `title`, `description`, `source:` (the ticket, pull request or commit it came from, as a link), and `covers` with the files that enforce the rule.
- Sections: `## Context`, `## Decision`, `## Consequences`, then `## Evidence` when something was measured, and `## Constraint` with the one enforceable statement when it binds the code.
- Edit a decision in place when its outcome changes. Never add a second file that replaces it.

## The decisions

None yet.
