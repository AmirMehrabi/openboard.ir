# Voting and ranking

The live feed defaults to chronological New. Voting, public scores, ranked Top, and comment downvotes each have a separate environment switch. Refresh Laravel's config cache after adjusting one.

A ballot is a desired value of 1, 0, or, for eligible comment voters, -1. A composite primary key enforces one ballot per target and member. The database transaction locks the target, checks the member and current ballot, and updates the score delta and submission rank. A repeat request preserves the same ballot and aggregate. An invalidated ballot cannot be recreated through the vote endpoint.

Score visibility applies to HTML and JSON. Vote responses contain the requesting member's ballot and include the aggregate only when public scores are enabled. The browser rolls back an optimistic change when it cannot confirm the result. Standard form submission uses the same endpoint.

Top sorts by `max(score - ranking_penalty, 0) / (age_hours + offset)^gravity`, then by recency and ID. The scheduler recalculates ranks every five minutes. Run `php8.5 artisan board:rank --reconcile` to recalculate the aggregate from valid ballots and update ranks. Comment downvotes additionally require a verified account of configurable age and karma. Karma for this gate is calculated from current scores on visible contributions.

For rollout, keep all switches off at first. Enable voting privately while scores and Top remain hidden. Review ballot integrity before enabling Top, and decide public scores separately.

A reviewed ballot can be invalidated on the private operator terminal with `php8.5 artisan board:invalidate-vote <submission|comment> <target-id> <username> --by=<moderator-email> --reason=<reason>`. The command updates the aggregate and records the reviewer and reason in the same transaction.
