RavenDB PHP Client - Release notes
==================================

## 7.2.11

The client now matches the RavenDB 7.2 C# client feature set. It is tested against RavenDB 6.2, 7.1 and 7.2 servers on PHP 8.4, 8.5 and 8.6.

### Requirements

- PHP 8.4 or newer (was 8.1).
- symfony/serializer 7.4 or 8.x. Serializer metadata now comes from PHP attributes instead of doctrine annotations.

### Added

- **Request executor:** failover, broadcast, topology updates, and failed-request and succeeded-request events.
- **Session:** advanced session API, revisions in the session, cluster-wide transactions with atomic guards, JSON Patch, conditional load and a closed-session check.
- **Querying:**
  - query events, includes (also typed includes with `include($path, $class)`), lazy queries, facets, suggestions, highlighting and spatial;
  - vector search;
  - `selectFields(Class::class)` uses all public properties;
  - projection property naming convention.
- **Indexes:** full index definition API, including JavaScript and multi-map indexes, auto index definitions and index errors.
- **Documents:** attachments (bulk delete and remote attachments), time series, counters, compare exchange, bulk insert (with progress and compression) and streaming (also raw streams).
- **Subscriptions:** subscriptions and subscription workers.
- **Changes API:** document, index, counter, time series and operation changes.
- **Operations:**
  - database administration and records, configuration, certificates and statistics;
  - backup and restore, smuggler, replication and server-wide tasks;
  - ETL, queue sinks, AI integrations and AI agents, sharding and offline migration.
- **Conventions:** property name converter.

### Behaviour changes

- `store($entity, $id)` uses the Auto concurrency check. With optimistic concurrency it throws `ConcurrencyException` instead of overwriting.
- `waitForReplicationAfterSaveChanges()` and `waitForIndexesAfterSaveChanges()` throw on timeout by default.
- **Session after close:** `saveChanges()` and queries throw `IllegalStateException` once the session is closed. `saveChanges()` also throws after the store is closed.
- **NoTracking sessions:** includes throw `IllegalStateException`.
- **Session patches:** they use JSON Patch by default. The JavaScript patch behaviour is available as a convention.
- **Bulk insert:** compresses by default.
- **HTTP timeout:** requests without their own timeout no longer fail after PHP's `default_socket_timeout` (60s). The new `globalHttpClientTimeout` convention (default 12h, as in C#) caps each request. Without curl, PHP limits the idle part of that timeout to 2147s.
- **`preserveDocumentPropertiesNotFoundOnModel`:** defaults to `true`.
- **Empty arrays and maps in documents:**
  - empty PHP arrays are stored as `[]`;
  - empty `ObjectMap`, `StringMap`, `TypedMap`, `stdClass` and `ArrayObject` values are stored as `{}`;
  - maps whose keys are `0..n-1` are stored as JSON objects.
- **Dates:**
  - dates are written with microsecond precision;
  - dates in URL parameters and time series operations are converted to UTC;
  - values ending in `Z` are read as UTC;
  - time series append truncates timestamps to milliseconds.
- **`NaN` and `INF` floats:** they can be stored. They are written as `"NaN"`, `"Infinity"` and `"-Infinity"` and read back as floats for `float` properties and `float[]` arrays.
- **Projections into a class:**
  - numeric and boolean strings are converted to the declared property type (symfony/serializer 8.1+);
  - deserialization errors rethrow the original exception.
- **Nested ids:** nested objects with `@metadata.@id` get their id filled on load, query, refresh, subscriptions and after `saveChanges()`.
- **Anonymous classes:** instances get no collection and a server-generated id. `Raven-PHP-Type` is not written for them.
- **Signatures:**
  - several id-related signatures accept `?string`;
  - `include()` and `includeDocuments()` have an optional `$includeClass` parameter. Custom implementations of the session, loader or subscription include builder interfaces must add it.
- **Statistics:** `DatabaseStatistics::getStaleIndexes()` returns index names.
- **`registerIdConvention`:** for a subclass it no longer overrides the parent's convention.
- **Change detection:** `whatChanged()` reports array changes under the property name. Touching metadata without changing it no longer counts as a change.
- **HTTP cache:** `noCaching()` sessions no longer write to it.

### Fixes

Highlights:

- request field names and response fields aligned with the 7.x server;
- `StringUtils` no longer treats `"0"` as empty;
- the attachment move response is read correctly;
- the first topology fetch reports a clear error when all nodes fail;
- RQL keywords used as include paths or facet fields are quoted;
- `DocumentStore::close()` closes all request executors;
- lazy load with all ids missing no longer throws;
- an operation that completes without a result returns `null`;
- `loadStartingWith()` with an empty prefix applies `matches`, `exclude` and `startAfter`.

### Not supported

- Aggressive caching.
- Client-side validation of ETL and queue connection strings (the server validates them).

## 5.2.5

Added support for :
- spatial
- counter indexes
- session
- more like this
- lazy loading
- revisions
- suggestions

## 5.2.4

Changes:
- added support for counters

## 5.2.3

Changes:
- Added support for TimeSeries
- Read me file update

## 5.2.2

Removed:
- support for php 7.4 and 8.0

## 5.2.1

Added features:

- *session*
    - ability to track objects
    - crud
    - delete
    - include
    - no tracking
    - cluster transactions
    - conditional load

- *attachments*
    - crud
    - session
    - move, rename

- *indexes*
    - crud (static/auto)
    - modify state: (setting index priority, enabling/disabling indexes, start/stop index, list/clean indexing errors, getting terms)

- *query*
    - static/dynamic indexes
    - document query methos (where equals, starts with, etc)
    - aggregation (group by )
    - count, order, take/skip
    - boost, proximity, fuzzy
    - select fields (projection)
    - delete/patch by query

- *https support*
    - certificates crud
    - request executor

- *compare exchange*
    - crud
    - session

- *patch*
    - by script
    - by path

- *databases*
    - crud

