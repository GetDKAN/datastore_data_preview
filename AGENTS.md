# Agent instructions for Datastore Data Preview

## Commands

- Install dependencies: `composer install`
- Run the full unit suite: `vendor/bin/phpunit`
- Run one test file: `vendor/bin/phpunit tests/src/Unit/Service/DataPreviewBuilderTest.php`
- Run one test method: `vendor/bin/phpunit tests/src/Unit/Service/DataPreviewBuilderTest.php --filter testPageSizeSelectValueFromQueryParam`
- There is no build step for this PHP/Drupal module.
- There is no module-local lint command; PHPCS/Drupal standards are not installed by this module's `composer.json` and `vendor/bin/phpcs` is not currently present.

## High-level architecture

This is a Drupal/DKAN module that renders paginated, sortable previews of DKAN datastore resources across several entry points: dataset node display, dataset edit-form preview links, a block plugin, a `#type => data_preview` render element, and an admin route at `/admin/dkan/data-preview/{resource_id}`.

The data access layer is centered on `DataSourceInterface::fetchData()` returning a `DataSourceResult` with row objects, a total count, and schema. `DatabaseDataSource` queries DKAN datastore tables through `dkan.datastore.service` using `{identifier}__{version}` IDs. `ApiDataSource` POSTs to `/api/1/datastore/query/{distributionUuid}` and can target an external DKAN base URL. `ArrayDataSource` is an in-memory implementation for programmatic use and tests.

`DataPreviewBuilder` is the central render-array builder. It probes the data source for schema, builds sortable table headers, reads Drupal table-sort and pager query params, creates the pager, page-size selector, result summary, and attaches the `datastore_data_preview/data_preview` library. The Twig wrapper in `templates/datastore-data-preview.html.twig` and `js/data-preview.js` work together: AJAX navigation fetches the current page, extracts `.data-preview-wrapper`, replaces its contents, and updates browser history.

Resource resolution is split from rendering. `ResourceIdResolver` accepts already-resolved `{identifier}__{version}` IDs or resolves distribution UUIDs through DKAN metastore metadata, including `RootedJsonData` normalization. `DataPreviewController` uses this resolver before returning the render element. Dataset node integration in `datastore_data_preview.module` uses DKAN `DatasetInfo` and only creates previews for distributions with `DataResource::IMPORTABLE_FILE_TYPES`.

## Key conventions

- Service IDs use the `dkan.data_preview.*` namespace from `datastore_data_preview.services.yml`; keep new services consistent with that pattern.
- Database-source resource IDs are `{identifier}__{version}`. API-source resource IDs are distribution UUIDs accepted by DKAN's datastore query endpoint. Do not interchange these without `ResourceIdResolver`.
- Data source schemas use Drupal-style `['fields' => [machine_name => ['type' => ..., 'description' => ...]]]`; `record_number` is internal and should stay hidden from headers and rows.
- `fetchData()` implementations must honor the shared signature: `$limit`, `$offset`, nullable sort field, sort direction, DKAN-style conditions, and selected properties. `totalCount` should represent all matching rows before pagination.
- The builder expects `columns` as an array. UI-facing surfaces such as block config and render-element properties may accept comma-separated strings, but parse those before calling `DataPreviewBuilder::build()`.
- Cache contexts for preview output must include relevant URL query args: `page_size`, `sort`, `order`, and `page`.
- `ApiDataSource::setBaseUrl()` mutates a shared service instance. Existing callers reset it in a `finally` block after external API use; preserve that pattern.
- Unit tests are PHPUnit tests under `tests/src/Unit` with bootstrap stubs in `tests/stubs` for external DKAN/Drupal classes. Tests that instantiate translated Drupal classes use `StringTranslationStubTrait`.
- `templates/node--data.html.twig` intentionally overrides DKAN's `node--data` template to insert `{{ content.data_preview }}` after Downloads; treat changes there as changes to the DKAN display override, not a standalone template.
