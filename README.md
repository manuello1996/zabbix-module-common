# Shared Zabbix module components

The source repository for reusable components used by VMware Monitoring, Docker
Monitoring, NetApp Monitoring and Fortinet Monitoring. It is a developer dependency. Installed modules
contain their own generated copies and never load files from this repository.

Shared components include complete reusable renderers and their styles and
browser behavior. Collection, permissions, routes, state mapping and domain table
content remain in their respective modules. Module adapters preserve
different unit labels, missing-value policies, search delays and storage rules.

| Source | Responsibility | Current callers |
| --- | --- | --- |
| `templates/LocationHierarchy.php.in` | Macro parsing, stable keys, ancestors, tree sorting, pre-pagination aggregation and page headers | VMware and NetApp main inventories |
| `templates/LocationRows.php.in` | Group buttons, counts, indentation and descendant row visibility | VMware and NetApp main inventories |
| `templates/SearchControl.php.in` | Complete NetApp-standard search bar: label, native input, Clear button, hint and live status | VMware tabs, Docker containers/images/graphs, NetApp and Fortinet tabs |
| `templates/common.js.in` | Debounced input events, IME, clear/Escape/submit and nested collapse presentation | All four modules |
| `templates/LatestValues.php.in` | Permission-scoped Item API metadata and native Zabbix history aggregation for latest values and clocks | All four modules |
| `templates/Formatting.php.in` | Byte, duration and rate formatting | All four modules |
| `templates/Summary.php.in` | Summary strips/cards, values, units, live IDs and optional charts/bars | All four modules, including Docker tab summaries |
| `templates/Breadcrumbs.php.in` | Accessible breadcrumb navigation, separators and current page | All four detail views; VMware compatibility adapter |
| `templates/ProblemBadges.php.in` | Severity ordering, native badge metadata, scoped problem links and unavailable/empty states | All four modules; Docker asynchronous problem loader |
| `templates/CapacityBar.php.in` | Bounded progress bars, accessibility, warning/critical/stale presentation | VMware capacity, Docker memory, NetApp capacity |
| `templates/SortableHeader.php.in` | Native server sorting and accessible client controls | All four modules; VMware tabs and Docker containers/images |
| `templates/Sparkline.php.in` | History placeholders and metadata | VMware hypervisors, Docker containers/summaries and Fortinet percentage metrics |
| `templates/ItemActions.php.in` | Native Zabbix item-menu links, session configuration and parent-page handlers | All four modules; Fortinet dashboard values also use the JavaScript helper |
| `templates/Pager.php.in` | Native pagination, total-based pagination, AJAX navigation and client controls | All four modules |
| `templates/RowDetails.php.in` | NetApp-standard expand buttons, accessible detail rows, responsive metric groups and table wrappers | NetApp resources, VMware datastore/port details, Docker image/mount/Compose and container detail tables, Fortinet cluster/VDOM members |
| `templates/AutoRefresh.php.in` | VMware-standard opt-in checkbox, refresh interval bounds and accessible status | All four main inventory pages |
| `templates/components.js.in` | Sparkline drawing, sorting, paging, badges, expandable rows and auto-refresh scheduling/status | All four modules |
| `templates/components.css.in` | Complete shared component styles, light/dark themes and reduced motion | All four modules |

VMware keeps CProfile persistence, ordered save requests and pending-write replay.
NetApp keeps its per-user browser-tab collapse state and permission-aware problem
aggregation. Docker's main inventory retains its existing host-group filtering;
the extraction does not add location grouping where none existed. Search request
URLs, response validation, cache lifetimes and stale-response guards remain with
the caller. Paging markup and client slicing are shared; modules retain their
server queries, page preferences, filters and request state.

Use `Summary::card()` and `Summary::strip()` for summaries; values can be native
Zabbix links/tags. `Breadcrumbs::make()` supplies separators automatically.
`CapacityBar::render()` accepts thresholds, tone and stale status while callers
retain their measurement labels and source-item links. `ItemActions::link()`
receives a caller-built return URL so detail/tab/search context is preserved.

Call `ItemActions::init($this)` once in a full PHP view to load Zabbix's dialog
dependencies and initialize the shared handlers. Zabbix checks the signed-in
user's host permissions, role, item type and retention when opening the menu.
The common visibility policy hides Create trigger, Create dependent item and
Create dependent discovery rule on links rendered by this component. Other native
item menus keep their normal entries. Configuration and Execute now remain native
server-authorized actions; execute requests include the current session's item
CSRF token. Existing native page handlers are preserved. Successful edits restore
the original URL and refresh the page; `ItemActions.install({onSuccess})` allows a
module to refresh its own tab instead. Dashboard renderers can use
`ItemActions.html(label, itemid)` and initialize with PHP's session-specific
`ItemActions::options()`. Missing/invalid item IDs stay plain text. Derived values
must not be assigned an arbitrary source item.

`Summary::grid()` provides responsive independent cards for detail-page metrics. It keeps values and units on one line and puts charts below the figure. `Summary::card()` accepts a `footer` for related information such as used/total storage, avoiding separate cards and repeated usage panels. `strip()` keeps the compact inventory-count layout for existing callers.
`SortableHeader::native()` delegates server headers to Zabbix; `render()` and
the shared JavaScript helper support client sorting without changing comparators.
`Pager` retains native `CPagerHelper` behavior and adds `forTotal()`, `ajax()` and
`controls()`. Its JavaScript helper bounds page numbers, slices filtered rows and
updates counts/buttons. Every sparkline uses a fixed 0–100% vertical axis; there
is no automatic scaling mode. Values outside the range are bounded visually,
while tooltips retain the actual percentages. Docker converts memory history
from bytes to a percentage of node memory before drawing; missing node capacity
displays an unavailable history. Disabled states and history fetching remain with
the adapters.

`RowDetails` owns the common layout for table sub-elements: an explicit native
button beside the resource name, a shaded expanded row and bordered groups with
headings and metric tables. Its grid uses two columns and switches to one at
1100px. Use `toggle()`, `name()`, `row()`, `group()`, `grid()` and `table()` to
compose the layout. Pass `records: true` to `group()` for multi-column entity
tables, keeping their columns balanced instead of using metric/value widths.
The JavaScript helper synchronizes the button, hidden panel
and parent-row highlight; native buttons provide keyboard activation. NetApp
retains search-triggered expansion, VMware retains lazy attachment loading and
retry, and Docker keeps image detail rows with their parents during sorting and
filtering. VMware tab panels omit headings that repeat the selected tab.

`AutoRefresh::control()` and `status()` provide the common main-page controls.
The JavaScript `AutoRefresh` scheduler starts disabled on every page load; the
Zabbix user's refresh preference determines its interval, with a 10-second
minimum and a 60-second fallback when the preference is off. Refreshes wait for
the preceding request to finish and skip hidden pages, open Zabbix popups and
busy views. Disabling cancels the next timer; an in-flight request may finish.
Modules pause/resume around navigation and searches, supply their own request
and call `updated()` after success. Failures retain the current results and
retry while enabled. Status labels and colors are shared, and inventory caches
expire within the chosen interval (at most 60 seconds). Docker's previous
always-on polling now requires the checkbox; it also has a manual Refresh button.
Current filters, tabs, sorting and pagination remain in each module's adapter.

The manifest loads `common.css`, `components.css`, then the module themes, and
`common.js`, `components.js`, then module integration scripts. Module themes do
not redefine shared component selectors. Each module loads its own bundled
`includes/common/bootstrap.php`; no runtime sibling repository is required.

Use `SearchControl::bar($hint, $value, $input_attributes, $options)` for tab
searches. Its markup and styles are shared, including native square text inputs,
260px input width, card spacing, clear controls and light/dark theme colors.
Module-specific input styles are deliberately excluded from this component.
`input()` is only the low-level field factory, not the complete tab-search UI.
The shared event handler scopes each Clear button to its own bar, including tabs
with multiple search fields. Optional labels, status hooks and extra controls
preserve module-specific filtering without replacing the standard presentation.

## Latest item values

Use `LatestValues::get($options)` for item lists with explicit output fields.
The Item API checks permissions on every call. Only the returned IDs reach
`Manager::History()->getAggregatedValues()` with `AGGREGATE_LAST`. Each batch
contains up to 500 items. The collector looks back 15 minutes first and checks
the rest of the configured history period only for missing items. Values and
missing results are reused within the current PHP request. Single-result limits,
binary items, previous values and nanoseconds keep the standard Item API path.

## Local layout

Keep these Git repositories alongside each other:

```text
modules/
  zabbix-module-common/
  zabbix-module-wmvare-monitoring/
  zabbix-module-docker/
  zabbix-module-netapp-monitoring/
  FortiGateOverview/
```

The VMware repository's existing spelling is intentional here.

Edit files in `templates/` to update shared runtime components. Edit
`tools/release.py` and `tools/release.ps1` to update the
release tooling. Each module's `common.config.json` supplies its prefixes and CSS
variables. Generated PHP classes live under that module's own namespace, and CSS
selectors keep its existing prefix, so installed modules can use different common
versions together.

## Preview a shared change

From any module directory, using Windows PowerShell:

```powershell
.\release.ps1 -SyncOnly
.\release.ps1 -Version 1.2.1 -LocalOnly
```

`-SyncOnly` refreshes the generated files without changing the module version or
Git history. `-LocalOnly` also updates the local manifest version and builds the
ZIP in `dist/`, without committing, tagging, pushing or contacting GitHub. Choose
a version appropriate to that module; `1.2.1` is only an example.

## Publish a module from your machine

Requirements: Git, Python 3.10 or newer, a configured Git author, and Git push
access to the module's existing `origin`. No PHP, npm, Composer or build tools are
required on the release machine. Zabbix still supplies PHP at runtime.

First commit shared changes in this repository. Increment `common.json`'s version
when releasing a new common-library version. The exact source commit and source
content hash are recorded independently in every module's `common.lock.json`.
Source text is normalized to LF before hashing and generation, preserving bundle
checksums across Windows and Linux clones.
The common repository can be pushed separately with normal Git commands; module
release scripts do not push other repositories.

Then, inside the module to publish:

```powershell
.\release.ps1 -Version 1.2.1
```

This command:

1. Imports the committed local common source, including the latest release tools.
2. Verifies the bundled files, routes and registered assets.
3. Updates the module manifest and creates `dist/<module-id>-1.2.1.zip`.
4. Commits **all nonignored changes in that module repository**.
5. Creates annotated tag `v1.2.1` and atomically pushes the current branch and tag
   to that module's `origin`.

Review your module changes before releasing. Nothing is force-pushed. A Git error
stops the command; the local commit, tag and ZIP are retained. After a temporary
network/authentication failure, the same command can retry an unchanged local
release. A branch divergence must be resolved with normal Git tools; if resolving
it changes the tagged commit, use a new version or deliberately recreate the local
unpublished tag.

For a GitHub Release with the ZIP attached, install GitHub CLI, authenticate with
`gh auth login`, then run:

```powershell
.\release.ps1 -Version 1.2.1 -GitHubRelease
```

The optional CLI/authentication check runs before the module is modified. Normal
branch/tag publishing does not need `gh`.

Python is an alternative entry point, including on Linux/macOS:

```text
python tools/release.py 1.2.1 --local-only
python tools/release.py 1.2.1
python tools/release.py --sync-only
```

Use `-CommonPath C:\path\to\zabbix-module-common` (Python: `--common-path`) for a
different local layout. If the sibling common repository is absent, the script
uses the verified, already-bundled version. `-UseBundled` (Python: `--bundled`)
explicitly selects it even when local common sources exist. Publishing refuses a
bundle produced from uncommitted common changes.

## Standalone distribution

Both the pushed module checkout and its ZIP contain all common runtime files.
There are no submodules, symlinks, external runtime fetches or shared Zabbix-module
dependencies. Each ZIP has one top-level directory named after the manifest ID;
extract it under Zabbix's `modules/`, scan the directory and enable the module.
Release tools, developer fixtures, Git metadata and local configuration are
excluded from deployment ZIPs. Module templates, Agent 2 configuration and images
are included when present and tracked or unignored in the module repository.
Tests, development directories, mocks, fixtures, caches and local environment/log
files are excluded even when nested inside runtime directories. GitHub's source
archives also honor the repositories' `export-ignore` rules for developer data.

To put this new local common repository on GitHub, create an empty
`zabbix-module-common` repository in the intended account, add its URL as `origin`,
and push `main`. No remote repository is assumed or created by the module scripts.

## Verification

```text
python -m unittest discover -s tests -p "test_*.py" -v
php tests/latest-values.php
php tests/formatters.php /path/to/modules
php tests/location-rendering.php /path/to/modules /path/to/zabbix/ui
php tests/components.php /path/to/modules /path/to/zabbix/ui
node tests/interactions.mjs
node tests/components.mjs
node tests/row-details.mjs
node tests/auto-refresh.mjs
node tests/item-actions.mjs
```

The item-menu JavaScript test accepts a Zabbix `js/menupopup.js` path as its
optional first argument (default: the local `service-tags` checkout). On the local
Zabbix 7.0 development server, `python -B tests/verify_item_actions.py` with
`ZABBIX_PASSWORD` set checks all four modules through real signed-in sessions.
It creates a temporary read-only user/group/role, checks menu restrictions and
revoked host access, and removes those objects in a `finally` block. It requires
the VMware, NetApp and Fortinet demos plus a Docker monitoring host; it never
executes or changes monitoring items.

Release integration tests use temporary Git repositories and a local bare remote.
They exercise actual commits, tags and pushes without contacting GitHub.
The interaction suite loads the generated assets and the actual module adapters,
including Docker's lazy graph/image controls and VMware's tab search behavior.
It checks all four namespaces together. Node is needed only for this test suite,
not for publishing or installing a module.

## Fortinet widget integration

Fortinet Monitoring uses the same bundled components on its dedicated pages while preserving its specialized dashboard widget and product collectors. Its `common.config.json` generates the isolated `FortinetCommon` namespace and `forti-common` CSS selectors. The release tool supports both module entrypoints (`Module.php`) and widget entrypoints (`Widget.php`), including collectors in `services/`. Fortinet development fixtures use native Zabbix trapper items and `history.push`; they stay outside shared runtime code and release archives.
