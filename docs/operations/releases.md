---
type: Operations
title: Releases
description: "How a change reaches merchants through Packagist: the branches it passes, the release steps and the add-on rule."
stale_after: "2027-06-02"
---

# Releases

A release puts tested changes of the plugin in front of merchants, who install it from Packagist as `leanpay/payment`. Packagist is the plugin's release channel: the plugin has no environment of its own to deploy to. The test shops a change is tried on belong to the [website repository](https://github.com/magebitcom/leanpay-magento-website).

## The path to production

| Stage | Branch | What is checked there, and by which side | Who approves the move onward | How the client is told |
|---|---|---|---|---|
| The Luma test shop | `staging`, which the pull request of a feature branch `feature/LMM-<n>` goes into | Magebit's developer tries the change on the shop and posts the result and the shop address in the Jira ticket; Leanpay's reviewer checks on the same shop | Leanpay | In the Jira ticket |
| The release branch | `release/<dd.mm.yyyy>`, cut from `master`, where each approved feature branch is merged | | | |
| `master`, which the Hyva test shop runs | `master`, through the release branch's pull request | | | |
| Packagist, `leanpay/payment` | A tag on `master` with the version, with no `v` prefix, and a GitHub release from it | Packagist lists the new version | | A Jira comment with the Packagist and GitHub release links, the ZIP link and the update commands; Leanpay publishes the version on its own website |

A feature branch has also been merged straight into `master` with its own version bump and release notes; the release branch is the way when approved changes from several branches ship together.

## Before a release

- Test the change on a test shop (Luma shows `staging`) and post the result and the shop address in the Jira ticket. What to try by hand is in [Testing](../testing/README.md).

## The release

Magebit releases the plugin. The last releases follow this order, read from the branch and tag history of this repository:

1. Branch `release/<dd.mm.yyyy>` from `master` and merge each feature branch into it.
2. Raise `version` in `composer.json`.
3. Add `docs/releases/<version>.md` and a summary entry at the top of `docs/releases/README.md`. The file is named after the version ([release notes](../releases/README.md)).
4. Open the pull request from the release branch into `master` and merge it.
5. Tag the release on `master` with the version, with no `v` prefix, and create the GitHub release from the tag ([releases](https://github.com/magebitcom/leanpay-integration/releases)).
6. Check that the package `leanpay/payment` on [Packagist](https://packagist.org/packages/leanpay/payment) lists the new version.
7. Comment in the ticket for Leanpay: the Packagist and GitHub release links, the ZIP link of the tag, and the update commands (`composer require leanpay/payment:^<version>`, then `bin/magento setup:upgrade`, `setup:di:compile`, `setup:static-content:deploy` in production mode, and `cache:flush`).

### The Hyva add-on

The Hyva add-on, [leanpay-hyva-compatibility](https://github.com/magebitcom/leanpay-hyva-compatibility), requires this plugin. If the add-on needs the release, release it in its own repository the same way. Its Composer file names the minimum plugin version it needs. A change to what the add-on reads from the plugin needs an add-on release too, after the plugin's own: [the system map](../architecture/README.md#the-hyva-add-on) says what it reads.

## After a release

Leanpay publishes the new version on its own website.
