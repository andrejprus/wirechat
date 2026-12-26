# 20 · Invitation lookups

The unique token key is selective on its own. [InviteLookups](../../../app/Support/InviteLookups.php) caches results per request or job, groups lookups by panel and sends unseen tokens in batches of at most 250. It resolves actual inviteable classes and delegates ambiguous case comparisons to the configured collation. Panel matching remains mandatory. This release neither changes tokens nor remaps existing aliases.

[Invite](../../../app/Models/Invite.php) keeps separate primary and additional scopes. The SQL active filter excludes revoked links and requires no expiration or a future expiration, plus no limit or usages below the limit. The object predicates test expiration and usage separately. Revocation and `markUsed()` are writes. A frequently updated composite ending in usage counters would impose maintenance on every use. An index predicate involving the current time would age independently of the stored row.

| SQLite lookup | Median without → with candidate, ms | Decision |
| --- | ---: | --- |
| I1 panel and 100 tokens among 10,000 | 0.44171 → 0.54383 | Existing unique lookup is sufficient |
| I2 latest four additional active invitations, ten links on group | 0.07254 → 0.07225 | Retain target pair |
| I2 concentrated group, 9,001 links | 0.05979 → 0.06246 | No benefit on that skew either |

The concentrated control points all 9,000 non-primary links at group 1 and retains its primary link. See [the full candidate record](index-candidates.json). The additional tree cost 491,520 bytes on that distribution. The empty-invitation allocation in the million-message private profile is not a token benchmark. [Collations and nullable dates](04-column-inventory.md) still require host-level review.
