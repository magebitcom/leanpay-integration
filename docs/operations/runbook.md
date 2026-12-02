---
type: Operations
title: Runbook
description: "Procedures for the plugin: refreshing installment plans and clearing expired promotion data."
covers:
  - Console/Import.php
  - Console/RemoveExpiredPromotionsCommand.php
  - Cron/RemoveExpiredPromotions.php
tags:
  - runbook
---

# Runbook

Commands run with `bin/magento` in a shop that has the plugin; in the website repository's local stack and on its test shops the wrapper is `d/magento`. Standard Magento cron, cache and indexing commands are Magento's own ([CLI guide](https://experienceleague.adobe.com/en/docs/commerce-operations/configuration-guide/cli/common-cli-commands)).

## Refresh the installment plans

A shop shows no installment badge until it holds plans for its market ([Installment plans](../functionality/installment-plans.md)).

1. Run `bin/magento leanpay:import`. It needs Leanpay enabled at default level and an API key for the market.
2. Where cron does not run, use the command rather than the Refresh button in Stores > Configuration > Sales > Payment Methods > Leanpay Installment price: the button only queues the import for the next cron run.
3. After starting a sleeping shop, run the command: a cron run missed while the machine was off is not made up later. To see that a cron run happened, search `var/log/cron.log` for the job name `leanpay_sync_installment`.
4. To check the result, count the plans per market: `select api_type, count(*) from leanpay_installment group by api_type`.

## Clear expired promotion data

`bin/magento leanpay:promotions` clears the Leanpay promotion fields of every product whose promotion end date is before today, in every store view. It runs the job `leanpay_remove_expired_promotions` once, whether or not Automatic Removal Of Promotion Data is on, so on a test shop it also erases test promotions whose end date has passed.
