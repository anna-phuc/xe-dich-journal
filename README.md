# Xê Dịch Journal

Travel magazine about Vietnam – hand-coded GeneratePress child theme, custom blocks and a data plugin.

Portfolio demo website – not a real business. All people and companies on the site are fictional.

- **Live static preview (Vercel):** _add the link after the first deploy_
- **Full case study, features and screenshots:** [sites/xe-dich-journal/README.md](sites/xe-dich-journal/README.md)

## What is in this repository

| Path | Content |
| --- | --- |
| `sites/xe-dich-journal/wp-content/themes/` | Child theme written for this site |
| `sites/xe-dich-journal/wp-content/plugins/` | Plugin(s) written for this site (data, blocks/widgets, forms, settings) |
| `sites/xe-dich-journal/seed/` | Idempotent WP-CLI seed that builds the whole site from scratch |
| `sites/xe-dich-journal/handoff/` | Plan, design, build log, QA and review reports of the AI agent team |
| `static/xe-dich-journal/` | Static export of the WordPress site, deployed to Vercel (Root Directory) |
| `scripts/`, `shared/` | Local tooling: install, serve, WP-CLI wrapper, static export |
| `qa/` | Playwright, axe and Lighthouse checks |

## Run it locally

Needs the PHP 8.2 + WP-CLI bundled with LocalWP (no Docker, no MySQL – SQLite).

```bash
bash scripts/setup-site.sh xe-dich-journal
bash scripts/serve.sh xe-dich-journal
```

Then rebuild the static copy with `cd sites/xe-dich-journal && bash ../../scripts/static-export.sh xe-dich-journal`.
