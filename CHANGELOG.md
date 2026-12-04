# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/)
and this project adheres to [Semantic Versioning](http://semver.org/)

## [Unreleased]
### Added
- `scout:index` creates an index with the settings and the mappings from your config, and `scout:delete-index` deletes an index. Before, both commands stopped with "Not implemented". Run `scout:index` before the first save of a model: when a model is saved and its index does not exist, Elasticsearch creates an index without your config, and `scout:import` then fails with `invalid_alias_name_exception`. `scout:delete-index` deletes only an exact match: the index with this name, or all indices behind the alias with this name. [#223](https://github.com/matchish/laravel-scout-elasticsearch/issues/223)

### Changed
- README says to keep `__class_name` in the list of the `source` option when you use `get()`, `paginate()` or `MixedSearch`. Without it, these methods fail with `Class "" not found`. The README no longer says that `source` keeps fields out of the returned models: `get()` loads the models from the database.

## [7.15.1] - 2026-11-28
### Fixed
- `scout:import` no longer stops with "Non-static method ... cannot be called statically" when a model declares Scout's `makeAllSearchableUsing` method as `public`. It also no longer stops with "Call to a member function when() on null" when the method changes the query and returns nothing. A `protected` method that returns the query works as before. [#366](https://github.com/matchish/laravel-scout-elasticsearch/pull/366)

## [7.15.0] - 2026-11-28
### Added
- The `elasticsearch.searchable_namespaces` config sets the namespaces and directories that `scout:import` and `scout:flush` search for searchable models when no model is given. Before, they searched only the application namespace, so models in another namespace were not found. Without the config, the behavior does not change. A config that does not map each namespace to a directory throws an `InvalidArgumentException`. [#243](https://github.com/matchish/laravel-scout-elasticsearch/issues/243) [#349](https://github.com/matchish/laravel-scout-elasticsearch/pull/349)

### Fixed
- `scout:import` and `scout:flush` without a model no longer stop with "Call to a member function toCodeString() on null" when a searched file contains an anonymous class (`new class`), for example a migration. The search for searchable models now skips anonymous classes. [#244](https://github.com/matchish/laravel-scout-elasticsearch/issues/244) [#363](https://github.com/matchish/laravel-scout-elasticsearch/pull/363)
- PHP no longer reports the deprecation "Return type of ...::getIterator() should either be compatible with IteratorAggregate::getIterator(): Traversable" when it loads `HitsIteratorAggregate` or `EloquentHitsIteratorAggregate`. The interface method keeps its signature, so your own `HitsIteratorAggregate` classes need no change. [#351](https://github.com/matchish/laravel-scout-elasticsearch/pull/351)
- `scout:import` and `scout:flush` without a model no longer try to create an object of an abstract class that uses the `Searchable` trait, for example a base model. Before, they stopped with "Cannot instantiate abstract class". Models that extend such a class are still found. [#364](https://github.com/matchish/laravel-scout-elasticsearch/pull/364)

### Changed
- README documents eager loading on import with Scout's `makeAllSearchableUsing` method. Its custom import source example now puts each class in its own file. Before, the example put the scope class in the factory's file, so a queue worker could not load it, and a queued import failed with "The script tried to call a method on an incomplete object". [#203](https://github.com/matchish/laravel-scout-elasticsearch/issues/203) [#360](https://github.com/matchish/laravel-scout-elasticsearch/pull/360)

## [7.14.3] - 2026-11-10
### Added
- `scout:import` and `scout:flush` without a model argument now show a hint when a fatal error stops PHP during the model search. The hint gives the class, the file and the line, and tells how to prevent the search. [#345](https://github.com/matchish/laravel-scout-elasticsearch/pull/345)

### Fixed
- `scout:import` and `scout:flush` without a model argument no longer fail with "Cannot use ... because the name is already in use" when the files are valid. Before, the model search used one list of `use` statements for all files in `app/`, and the result depended on the file order. A real duplicate `use` in one file now skips that file, as a syntax error does. [#284](https://github.com/matchish/laravel-scout-elasticsearch/issues/284) [#344](https://github.com/matchish/laravel-scout-elasticsearch/pull/344)

## [7.14.2] - 2026-11-02
### Fixed
- `scout:import` without a model argument failed with a class-not-found error wherever `nikic/php-parser` was absent — for example after `composer install --no-dev`. The package uses it to find searchable models but never declared it: until 7.12.0 it arrived through `roave/better-reflection`. `nikic/php-parser` and `symfony/finder` are now direct dependencies. [#273](https://github.com/matchish/laravel-scout-elasticsearch/issues/273) [#326](https://github.com/matchish/laravel-scout-elasticsearch/pull/326)
- `where()` with an unsupported operator, for example `like`, now throws an `InvalidArgumentException` that names the operator. Before, Elasticsearch rejected the query with a 400 error. `<>` now works the same as `!=`. [#333](https://github.com/matchish/laravel-scout-elasticsearch/pull/333)
- `where()` with a `null` value now checks if the field has a value: `= null` finds documents without a value, and `!= null` finds documents with a value. Before, Elasticsearch rejected the query with a 400 error. [#333](https://github.com/matchish/laravel-scout-elasticsearch/pull/333)

### Changed
- `where()` with the `<>` operator and an Elasticsearch query object now excludes the documents that match it (`must_not`). Before, the operator was ignored and the query object became a filter. [#333](https://github.com/matchish/laravel-scout-elasticsearch/pull/333)
- README documents how to work with results, with a custom `HitsIteratorAggregate` that keeps the highlights from a search. [#328](https://github.com/matchish/laravel-scout-elasticsearch/pull/328)

## [7.14.1] - 2026-11-01
### Fixed
- `paginate()` on a `MixedSearch` with a `query()` callback now works. Before, it failed with "Base table or view not found", because Scout counted rows in a table that does not exist. [#227](https://github.com/matchish/laravel-scout-elasticsearch/issues/227) [#341](https://github.com/matchish/laravel-scout-elasticsearch/pull/341)
- `MixedSearch` now leaves out soft-deleted models when `scout.soft_delete` is `true`, as `Model::search()` does. Before, it returned them. Use `withTrashed()` to include them. [#342](https://github.com/matchish/laravel-scout-elasticsearch/pull/342)

## [7.14.0] - 2026-10-31
### Removed
- Support for PHP 8.0 and 8.1, Laravel 8–11 and Laravel Scout 8–10. These versions no longer get security fixes, and Composer refuses to install any Laravel 8–11 release because of open security advisories. The package now requires PHP 8.2+, Laravel 12 or 13 and Scout 11. Composer keeps applications on older versions on 7.13.x. [#339](https://github.com/matchish/laravel-scout-elasticsearch/pull/339)
### Changed
- Tests run on PHP 8.2–8.5 with Laravel 12 and 13, PHPUnit 11/12 and Orchestra Testbench 10/11. `nunomaduro/larastan` is replaced by `larastan/larastan` 3. [#339](https://github.com/matchish/laravel-scout-elasticsearch/pull/339)
- README lists the supported versions and the support policy. [#339](https://github.com/matchish/laravel-scout-elasticsearch/pull/339)
- README documents full-text queries and scoring for `where()`. [#332](https://github.com/matchish/laravel-scout-elasticsearch/pull/332)

## [7.13.0] - 2026-05-09
### Added
- Support for Laravel Scout v11.1.0+ by updating query where handling for the new Scout where structure and operators. [#322](https://github.com/matchish/laravel-scout-elasticsearch/pull/322)

## [7.12.0] - 2025-08-26
### Changed
- Removed `roave/better-reflection` dependency and replaced usage with native PHP reflection in `SearchableListFactory`, reducing package size while maintaining behavior. [#314](https://github.com/matchish/laravel-scout-elasticsearch/pull/314)
- Dockerfile updated to use `netcat-openbsd` instead of deprecated `netcat`. [#314](https://github.com/matchish/laravel-scout-elasticsearch/pull/314)
- 
## [7.11.1] - 2025-05-02
### Added
- Support for legacy environment variables from `mailerlite/laravel-elasticsearch`, allowing smoother migration without requiring `.env` changes. [#XXX]([link-to-pr](https://github.com/matchish/laravel-scout-elasticsearch/pull/307))

## [7.11.0] - 2025-02-20
### Fixed
- SearchFactory adds empty `query_string` query even if query string is empty when no `where` clauses are set.
- DefaultImportSource do not work properly with model that have complex scopes https://github.com/matchish/laravel-scout-elasticsearch/pull/298

## [7.10.0] - 2024-12-12
### Added
- Use [`source` in options](https://github.com/matchish/laravel-scout-elasticsearch/pull/293) to set returned fields

## [7.9.0] - 2024-11-14
### Fixed
- [Using pagination with custom query in Scout Builder](https://github.com/matchish/laravel-scout-elasticsearch/pull/290).
### Added
- [Using `options()` of a builder](https://github.com/matchish/laravel-scout-elasticsearch/issues/252) for set `from` parameter.
- Supporting `take()` method of builder for setting response `size`.

## [7.8.0] - 2024-06-24
### Added
- [Added supports of whereNotIn condition](https://github.com/matchish/laravel-scout-elasticsearch/pull/282).

## [7.6.2] - 2024-06-24
### Fixed
- [Change if conditions order in soft deletes check for compatibility](https://github.com/matchish/laravel-scout-elasticsearch/pull/282).

## [7.6.1] - 2024-05-14
### Fixed
- fix for [parser incompatibility](https://github.com/matchish/laravel-scout-elasticsearch/issues/273)

## [7.6.0] - 2024-02-23
### Added
- Add one more condition. If the search() method does not pass any parameter, there is no need to add QueryStringQuery object.
  
## [7.5.0] - 2023-11-30
### Added
- [Added support for php 8.3](https://github.com/matchish/laravel-scout-elasticsearch/pull/266)
  
## [7.3.0] - 2023-07-31
### Added
- [Added support for `makeSearchableUsing` in Laravel Scout. This allows you to prepare and modify a collection of models before they are made searchable. For example, you may want to eager load a relationship so that the relationship data can be efficiently added to your search index.](https://github.com/matchish/laravel-scout-elasticsearch/pull/253)

## [7.2.2] - 2023-06-06
### Fixed
- [Check the `routing` attribute is loaded before reading it, so models using `preventAccessingMissingAttributes` no longer throw `MissingAttributeException`](https://github.com/matchish/laravel-scout-elasticsearch/issues/247)

## [7.0.0] - 2023-02-01
### Changed
- No duplicates in search on reindex anymore. updates/inserts will be visible only after reindex. For most projects should be ok but for some could be breaking changes

## [6.0.2] - 2022-06-16
### Added
- Elasticsearch basic authentication support
- Elasticsearch CloudId and Api Key credential support

## [6.0.1] - 2022-06-09
### Added
- LazyMap implemented for ElasticsearchEngine

## [6.0.0] - 2022-04-30
### Added
- Elasticsearch 8 Support

## [5.0.2] - 2022-03-24
### Added
-  multiple ElasticSearch nodes support

## [5.0.1] - 2021-07-23
### Added
- whereIn filter support

## [5.0.0] - 2021-05-13
### Added
-  PHP 8 Support
-  Laravel Scout 9 Support

## [4.0.10] - 2021-08-01
### Fixed
-  Avoid ambiguous In Some Cases

## [4.0.9] - 2021-07-29
### Fixed
-  Avoid Conflict Helper Function `resolve()` In Some Packages

## [4.0.8] - 2021-07-23
### Added
-  whereIn filter support

## [4.0.7] - 2021-04-21
Support Scout 9
## [4.0.6] - 2021-04-21
### Fixed
-  Hot fix for https://github.com/matchish/laravel-scout-elasticsearch/issues/160

## [4.0.5] - 2021-01-05
### Fixed
-  Find searchable classes when inherited through traits

## [4.0.4] - 2020-12-14
### Fixed
-  Parse PHP to find searchable classes without loading them

## [4.0.3] - 2020-12-02
### Fixed
-  Compatible with Laravel Telescope as dev requirement [#135](https://github.com/matchish/laravel-scout-elasticsearch/issues/135)

## [4.0.2] - 2020-10-18
### Added
-  Laravel 8 Support

## [4.0.1] - 2020-03-26
### Fixed
-  Prevent unnessasary send `\Laravel\Scout\Jobs\MakeSearchable` to a queue

## [4.0.0] - 2020-03-12
### Added
-  Scout 8 Support

## [3.0.6] - 2021-01-05
### Fixed
-  Find searchable classes when inherited through traits

## [3.0.5] - 2020-12-10
### Fixed
-  Parse PHP to find searchable classes without loading them

## [3.0.4] - 2020-12-03
### Fixed
-  Compatible with Laravel Telescope as dev requirement [#135](https://github.com/matchish/laravel-scout-elasticsearch/issues/135)

## [3.0.3] - 2020-03-14
### Added
-  Load config from package [#84](https://github.com/matchish/laravel-scout-elasticsearch/issues/84)

## [3.0.2] - 2020-03-14
### Added
-  Populate routing meta-field [#90](https://github.com/matchish/laravel-scout-elasticsearch/issues/90)

## [3.0.1] - 2020-03-02
### Fixed
-  Respect the model uses soft delete

## [3.0.0] - 2019-11-17
### Added
- Elasticsearch 7 support
- Added interface binding for HitsIteratorAggregate for custom implementation

## [2.1.0] - 2019-11-13
### Added
- Import source factory
- Using global scopes only for import

## [2.0.4] - 2019-11-10
### Fixed
- Throw more descriptive exception if there are elasticsearch errors on update

## [2.0.3] - 2019-11-04
### Fixed
- Throw exception if there are elasticsearch errors on update

## [2.0.2] - 2019-05-10
### Added
- Search amongst multiple models

## [2.0.1] - 2019-05-06
### Added
- Progress report for console commands

## [2.0.0] - 2019-04-09
### Added
- ElasticSearch service provider

### Changed
- ScoutElasticSearchService don't config elasticsearch client anymore

### Fixed
- Empty elasticsearch host when config is cached

### Added
- Default config

## [1.1.0] - 2019-04-09
### Added
- Default config

## [1.0.0] - 2019-03-30
### Added
- Import console command
- Flush console command
- Implemented all basic scout engine methods
