# Architecture

Datastore Data Preview is a Drupal/DKAN module for rendering paginated, sortable previews of DKAN datastore resources. It is intentionally small: data retrieval is isolated behind a data-source interface, and all UI entry points eventually render the same `data_preview` element.

## Runtime flow

1. A caller creates a preview through one of the module entry points: dataset node display, dataset edit-form preview link, block plugin, render element, or the admin preview route.
2. Resource IDs are normalized when needed. Database-backed previews use `{identifier}__{version}`; API-backed previews use DKAN 4 distribution UUIDs.
3. `DataPreviewBuilder` probes the selected data source for schema, resolves table sort and pager state from URL query parameters, fetches the current page, and returns a themed render array.
4. `templates/datastore-data-preview.html.twig` renders the controls, table, and pager. `js/data-preview.js` intercepts page-size, sort, and pager interactions and swaps the `.data-preview-wrapper` contents from a fetched page response.

## Main components

| Component | Responsibility |
|---|---|
| `DataSourceInterface` | Shared contract for paginated data retrieval with schema and total count |
| `DatabaseDataSource` | Queries DKAN datastore tables through `dkan.datastore.service` |
| `ApiDataSource` | POSTs to DKAN 4's `/api/1/datastore/query/{distributionUuid}` endpoint |
| `ArrayDataSource` | Provides in-memory data for tests or programmatic previews |
| `DataPreviewBuilder` | Builds the table, pager, page-size selector, result summary, cache contexts, and attached library |
| `ResourceIdResolver` | Resolves distribution UUIDs or nodes to `{identifier}__{version}` IDs |
| `DataPreview` render element | Turns render-array properties into a built preview |
| `DataPreviewBlock` | Exposes configurable previews through Drupal block placement |
| `DataPreviewController` | Provides the admin preview route |

## DKAN integration points

`datastore_data_preview.module` integrates with DKAN dataset nodes by registering a `data_preview` display extra field, enabling it on install for `node.data.default`, appending previews for importable distributions, and adding edit-form links beside distribution `downloadURL` fields. It uses DKAN `DatasetInfo` distribution data and `DataResource::IMPORTABLE_FILE_TYPES` so non-tabular resources do not get preview tables.

The module also overrides DKAN's `node--data` template path through `hook_theme_registry_alter()` so the bundled `templates/node--data.html.twig` can render `{{ content.data_preview }}` after the Downloads section.

## Extension points

Add new backing stores by implementing `DataSourceInterface` and returning `DataSourceResult` with Drupal-style schema fields. Keep `record_number` hidden from rendered output and make `totalCount` represent all matching rows before pagination.

Prefer adding new UI surfaces by rendering `#type => 'data_preview'` or by calling `dkan.data_preview.builder` directly with an existing `DataSourceInterface` implementation.
