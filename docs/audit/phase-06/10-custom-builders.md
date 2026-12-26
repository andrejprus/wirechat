# 10 · Builder compatibility decision

The recorded default builders and collection classes are listed per model in [models.json](models.json). Laravel 13 supports `newEloquentBuilder()` and `Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder`. A replacement builder would bind a package-specific class to every static query and relationship using the model. The observed performance costs came from repeated execution and unnecessary hydration. The public scopes remain useful on their existing builders.

History, unread queries and participant search each need contextual arguments or coordination across models. They are isolated in [query helpers](11-query-objects.md). No builder subclass, builder hierarchy or requirement for a host to change its builder was introduced. The panel modifier receives the normal Eloquent builder. Joins, extra filters, custom projections, eager loads and after-query behavior are checked in ListQueryTest. Custom participant resolution, conversation relationships and message subclasses retain their fallbacks.

A future builder would need a demonstrated group of related chainable operations plus compatibility tests for `Model::query()`, scope dispatch, soft deletion, morph targets and existing builder overrides. The current review found no measured reason to replace the extension point.

[Phase 06 contents](README.md)
