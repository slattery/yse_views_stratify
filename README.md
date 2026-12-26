# YSE Views Stratify

## Introduction

This module splits the rows of a view over two displays without overlap, such
as featured content at the top of a page and all other content below it.

It has no settings. The machine names of the displays turn it on:

| Machine name | What the display does |
|---|---|
| `embed_stratify_query` (exactly) | Chooses the rows of the first set. It is not shown itself. |
| Contains `exclusive_rows` | Shows only the rows of the first set |
| Contains `remainder_rows` | Shows all other rows |

Other displays of the view do not change.

## Requirements

- Drupal 11.5 or later, with the Views module
- PHP 8.3 or later

Sites on Drupal 10 should stay on version 1.

## Installation

Install as you would any custom Drupal module. If this repository is listed in
your project's `composer.json`:

```bash
composer require slattery/yse_views_stratify:^3.0
drush pm:install yse_views_stratify
```

## Updating from version 1

Clear the caches. There are no database updates. The rows on a page can change
in these cases:

- **`embed_stratify_query` has a full or mini pager.** It now always uses its
  first page. Before, the page number in the address also changed which rows
  were in the first set, so rows could be repeated.
- **Only the two displays have contextual filters, not `embed_stratify_query`.**
  Filters by date, by term with depth, for several values (`1+2`), with a
  relationship, or with the exception value (`all`) now work. Before, the first
  set was usually empty and all rows were in the other one.
- **The two displays have different contextual filters.** They no longer share
  one result if the values happen to be the same.

Views of entity types whose ID field is not `nid`, `uid`, `tid`, `mid`, `cid`
or `id`, such as content revisions, no longer give an error.

For code that extends `ViewsStratifyService`: `getBaseField()` is gone, because
the ID field now comes from Views, and the two caches are no longer static.

## Configuration

1. Create or edit a view. Set the filters, fields and sort order that both sets
   share.
2. Add an *Embed* display. If you can't choose this type, turn on *Allow
   embedded displays* at `/admin/structure/views/settings`.
3. Under *Advanced*, change its *Machine name* to `embed_stratify_query`.
4. In this display, choose the rows of the first set, for example with a filter
   on *Promoted to front page*. Override the settings for this display only.
5. Add a display with `exclusive_rows` in its machine name, such as
   `block_exclusive_rows`.
6. Add a display with `remainder_rows` in its machine name, such as
   `page_remainder_rows`.
7. Save the view, and place both displays on the page.

To limit the first set, for example to the three newest items, choose *Display a
specified number of items* as the pager of `embed_stratify_query`. All other
rows, including other promoted content, are then in the second set.

The filters of the two displays still apply. If a row of the first set does not
match the filters of the `exclusive_rows` display, it is in neither.

### Contextual filters

The first set is chosen with the contextual filter values of the display that is
shown. If `embed_stratify_query` has no contextual filters, it uses those of
that display, with their relationships.

Give both displays the same contextual filters and values. Otherwise the first
set is not the same for both, and rows can be missing or repeated.

### Views in the header or footer of another view

If a display is placed in another view and its contextual filters get no value,
the first set is chosen with the route parameters of the page, such as the node
ID on `/node/5`. The displays themselves don't use these. The first set can then
be empty, or have fewer rows than you expect.

To avoid this, turn on *Inherit contextual filters* in the settings of the view
area, or give the contextual filter a default value.

### Templates

The module adds theme suggestions, so that a theme can have other templates for
the two sets. See
[TWIG_SUGGESTIONS_IMPLEMENTATION.md](TWIG_SUGGESTIONS_IMPLEMENTATION.md).

## Limitations

- It works with views of database tables, such as content, users, terms and
  media. Search API views are not supported.
- Views with *Use aggregation* have not been tested.
- The IDs of the first set become part of the query of both displays. Limit the
  number of rows of `embed_stratify_query` if it could select thousands.

## Troubleshooting

Problems are logged in the channel `yse_views_stratify`.

| What you see | Possible cause |
|---|---|
| Both displays show all rows | `embed_stratify_query` is missing, misspelled, or not an *Embed* display |
| One display shows all rows | Its machine name lacks `exclusive_rows` or `remainder_rows`, or has both |
| The first set is empty, and the other one has all rows | `embed_stratify_query` has no results, or its query failed (see the log) |

## Tests

From the root of a Drupal site with `drupal/core-dev`:

```bash
vendor/bin/phpunit -c web/core web/modules/custom/yse_views_stratify
```

## Maintainers

- [slattery](https://github.com/slattery)
