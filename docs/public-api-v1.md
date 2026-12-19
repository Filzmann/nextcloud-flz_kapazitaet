# Public API V1

Provider app ID: `flz_kapazitaet`  
Namespace: `OCA\FlzKapazitaet\PublicApi\V1`  
Contract version: `1.0`

Consumers first check native app activation, then
`class_exists(CapacityQueryEvent::class)` (or `AssistantContextQueryEvent::class`),
then dispatch the event. A missing, disabled, or incompatible provider must be
handled as an empty result without a fatal error and without any fallback to
private app state, foreign tables, or internal classes.

## Versionshandshake (FR-02)

`OCA\FlzKapazitaet\PublicApi\V1\Contract` is the central handshake class of
this public V1 boundary: `Contract::APP_ID === 'flz_kapazitaet'`,
`Contract::VERSION === '1.0'`, and `Contract::supports($requestedVersion)`
returns `true` only for exactly `1.0`. Consumers check activation, then
`class_exists(Contract::class)`, then `Contract::supports('1.0')` and treat
any other outcome fail-closed (empty result — never rights, never fallback
data). The public value objects (`CapacityInterval`, `AssistantContext`)
expose `CONTRACT_VERSION = Contract::VERSION` and `contractVersion()`, so the
per-object version always matches the app-level handshake. Contract test:
`tests/Contract/PublicApiV1ContractTest.php` (handshake, fail-closed event
semantics without listener, filtering of unrequested UIDs/days, and
`InvalidArgumentException` on manipulated values).

## Capacity query

`CapacityQueryEvent` asks activated providers synchronously for capacity
notices of a visible time range. The constructor takes a half-open interval
(`start`, `end`, `start < end`, otherwise `InvalidArgumentException`) and a
list of employee UIDs; UIDs are deduplicated and empty values filtered.

`add(CapacityInterval)` accepts only intervals whose `employeeUid` was
requested and whose day overlaps the query interval; everything else is
silently ignored. `capacities()` returns the accepted list.

`CapacityInterval` is an immutable value object: `employeeUid`, `day`
(calendar day `JJJJ-MM-TT`), `restriction`, optional `note` (max 500 chars).
An empty restriction means all shifts of the day; otherwise it is the
canonical comma list of `frueh`/`spaet`/`tag`/`nacht` with OR semantics
(normalized by `CapacityMatching`). Invalid day formats or restrictions
throw `InvalidArgumentException`. `overlaps()` compares the UTC day against
the half-open query interval. `toArray()` serializes
`uid`/`day`/`restriction`/`note`.

Known consumer: `flz_akut` (`CapacityGateway`). Contract test:
`tests/capacity-event-v1-contract.php` in the parent workspace, anchored in
`check-apps`.

## Assistant context query

`AssistantContextQueryEvent` asks activated providers synchronously for
context hints (entry date, DPA membership, office team) for a set of
assistant UIDs. `add(AssistantContext)` accepts only contexts for requested
UIDs; `contexts()` returns them keyed by UID. Without a listener the result
is empty — a valid state that grants no rights.

`AssistantContext` is an immutable value object: `employeeUid`, optional
`entryDate` (`JJJJ-MM-TT`), `dpa` flag, optional `team` (trimmed, max 100
chars). All fields except the UID are optional; providers supply only what
they can substantiate. Invalid entry dates or team names throw
`InvalidArgumentException`. `toArray()` serializes
`entryDate`/`dpa`/`team`.

The consumer is `flz_kapazitaet` itself (suggestion list display); providers
are e.g. `flzrecruitment` or a planned DPA module. Contract test:
`tests/capacity-event-v1-contract.php` in the parent workspace, anchored in
`check-apps`.

## Compatibility

V1 changes are additive. A breaking semantic or type change requires a new
major public namespace and consumer migration. Fail-closed is contractual:
an empty result without an installed provider or listener is never an
authoritative statement about capacities or context and never grants
permissions.
