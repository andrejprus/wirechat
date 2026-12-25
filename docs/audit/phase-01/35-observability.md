# 35. Observability

Baseline `b7e36f4`.

## Facts

| Signal | What exists | Gap |
|---|---|---|
| Failed jobs / queued events | `QueueFailure::log`: class, ids, exception class and code, no messages or bodies (`Jobs/Support/QueueFailure.php`) | no queue latency or age metric |
| Stale notification | `Log::error` when a first attempt is older than 60 s (`NotifyParticipants`) | `MessageCreated::broadcastWhen` drops late events with no log |
| Broadcast failures in the request | `Log::error($th->getMessage())` at `Chat.php:835,1084,1406`, `Links/Send.php:187` | no ids, no context; exception text is logged, unlike the identifiers-only rule above |
| `sendMessageTo(broadcast: true)` | `catch (Throwable) {}` (`InteractsWithWirechat.php:592`); same for the panel lookup at `:425` | silent loss |
| Attachment cleanup | warning with path and exception | failed `delete()` on row deletion not logged |
| Thumbnails | `report()` | - |
| Live updates / channels | `ShouldRescue` reports; warning when no panel is registered | subscription refusals not logged |
| Metrics, traces, health checks, package events for delivery | none found | no publish counts, fan-out size or failure rate |

`NotifyParticipant` rejected by the broadcaster (see WC-RT-001) surfaces only as a generic failed-job entry or a one-line error.

## Strengths
Failure logging is deliberate about privacy and never masks the original exception.

## Recommendations (not implemented)
- Phase 38: one helper for all broadcast failures (event, ids, exception class); log dropped late broadcasts; document `queue:failed`, queue names and worker monitoring.
