# Templates for stratified views

If a view has an `embed_stratify_query` display, the module adds theme
suggestions, so that a theme can have templates for all stratified views, or for
the rows in one of the two sets. See the [README](README.md) for how to set up
such a view.

## Names of the templates

In these names, `articles` is the machine name of the view.

| Template | Used for |
|---|---|
| `views-view--views-stratify.html.twig` | All displays of all stratified views |
| `views-view--views-stratify--exclusive-rows.html.twig` | `exclusive_rows` displays |
| `views-view--views-stratify--remainder-rows.html.twig` | `remainder_rows` displays |
| `views-view--articles--exclusive-rows.html.twig` | `exclusive_rows` displays of one view |
| `views-view--articles--remainder-rows.html.twig` | `remainder_rows` displays of one view |

Instead of `views-view`, the names can start with:

- `views-view-fields`: the fields of one row
- `views-view-field`: a single field. There is no
  `views-view-field--views-stratify.html.twig`.
- `views-view-unformatted`, `views-view-table`, `views-view-grid` or
  `views-view-list`: the format of the view
- `views-view-yse-slider`: the slider format, if the site has it

Put them in the `templates` directory of your theme, or in a directory below it,
and clear the caches.

## Which template is used

If a theme has several templates that match, the first of these is used:

1. The templates that Views itself suggests, such as
   `views-view--articles--block-exclusive-rows.html.twig` (one display) or
   `views-view--articles.html.twig` (one view)
2. `views-view--views-stratify--exclusive-rows.html.twig`
3. `views-view--articles--exclusive-rows.html.twig`
4. `views-view--views-stratify.html.twig`
5. `views-view.html.twig`

Two things may be unexpected:

- **The template for all views (2) comes before the one for one view (3).** To
  treat one view differently, use a template for its display (1). For
  `views-view-field`, the order is the other way around: 3 comes before 2.
- **None of the module's templates is used if the theme has a template for the
  view**, such as `views-view--articles.html.twig`.

To see which templates are possible, turn on *Twig development mode* at
`/admin/config/development/settings` and look at the comments in the HTML.
