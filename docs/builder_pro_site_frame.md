# SentinelBuilder Pro Site Frame

Builder-Pro-3F expands Builder Pro from a single sample content tree into a complete editable site frame.

## JSON Structure

Each seeded Builder Pro page now uses this high-level tree:

```text
page
  global_header
    header
      logo
      nav
        nav_item
      button
  page_content
    section
      container/grid/column/widgets
  global_footer
    footer
      footer_column
        logo/text/footer_nav/button
```

The header and footer are included inside each page JSON for this phase. They are global frame areas from an editing perspective, but no separate global storage table is introduced yet.

## Header

The seeded header includes:

- Editable SentinelHunter logo text and tagline.
- Navigation items for Home, Product, Pricing, Pilot Review, Docs, and Contact.
- A Start Pilot Review CTA button.

These nodes appear in the Builder Pro structure tree as `Global Header`, `Header`, `Logo`, `Primary Navigation`, `Nav Item`, and `Header CTA Button`.

## Footer

The seeded footer includes:

- Brand block and short SentinelHunter description.
- Platform and resource link columns.
- Footer CTA.
- Dynamic copyright text using `{{date.year}}`.

Footer nodes appear under `Global Footer` in the tree and use the same safe content/style/advanced settings model as page content widgets.

## Page Content

Known slugs receive page-specific content:

- `home`: hero, metrics/trust badges, feature grid, process timeline, CTA.
- `product`: hero, feature grid, security workflow, metrics/dashboard section, FAQ.
- `pricing`: hero, pricing cards, comparison content, FAQ, CTA.
- `pilot_review`: hero, process timeline, scope cards, CTA.
- `docs`: hero, docs grid, escaped code snippet, support CTA.
- `contact`: hero, contact panel, support note.
- `login`, `register`, `dashboard`: simpler portal pages with header/footer plus practical page sections.

## Rendering

The PHP renderer supports the frame element types and emits safe semantic markup:

- `header` renders as `<header>`.
- `page_content` renders as `<main>`.
- `footer` renders as `<footer>`.
- `logo`, `nav_item`, `footer_nav`, and `social_link` render as escaped links only after URL validation.

No public page is replaced in Builder-Pro-3F. This remains an admin/preview/storage improvement before drag/drop work begins.
