---
key: page-about-this-project
title: About this project
slug: about-this-project
author: daniel.ward
order: 4
rev: 5
excerpt: How this portfolio demo was built: goals, stack and plugins, the parts written by hand, time spent, testing and what was left out.
---
Xê Dịch Journal is a portfolio demo website. The magazine, its writers and its stories are fictional, although the places and travel information are real. The site exists to show how a fast, accessible and maintainable blog can be built on WordPress with a hand-coded theme.

## Goals

- A clean reading experience: 18 px body text, a column of about 70 characters and a clear hierarchy of serif headings.
- Content that is easy to manage in the standard WordPress editor, with no page builder.
- Data that survives a change of theme: destinations live in a plugin, not in the theme.
- Strong basics: accessibility, performance, SEO and security.

## How it was built

The work went through five stages, each ending with a written hand-off: a plan with acceptance criteria, a design with colour tokens and static wireframes, the build in small numbered tasks, testing, and a code review. Nothing was built by clicking around the admin. Two scripts set up WordPress and load every page, story, destination, image and menu from plain text files, so the whole site can be rebuilt from scratch and running them twice never creates duplicates.

## Stack

- WordPress with the GeneratePress parent theme.
- A child theme, xdj-child, for templates, styles and display logic.
- A small plugin, xdj-core, for the Destination post type, the Region taxonomy, trip details, SEO tags, the block pattern and the site forms.
- Two self-hosted variable fonts, Fraunces and Inter.

## Plugins and themes in use

- Theme: GeneratePress 3.6.1 (free, from wordpress.org) as the parent theme, with the child theme xdj-child 0.4.0 written for this site.
- Plugin written for this site: xdj-core 0.3.0.
- UpdraftPlus 1.26.16 (free, from wordpress.org) for backups: manual, stored on the same machine, nothing sent to a cloud service.
- Two Factor 0.17.0 (free, from wordpress.org) for optional two-step login.
- Limit Login Attempts Reloaded 3.4.11 (free, from wordpress.org) to slow down password guessing, in local mode with no cloud service.
- WP Super Cache 3.1.5 (free, from wordpress.org) for page caching: pages are kept for 30 minutes, never for logged-in users or form results.
- These four were added in a later change request so that backups, login security and caching use well-tested tools instead of custom code.
- SQLite Database Integration 3.1.3 (free, from wordpress.org) stores the data on the development machine instead of MySQL. It runs as a database drop-in, so the plugin itself stays inactive in the list.
- Antispam Bee 2.11.13 is installed but switched off, because comments were removed from the site. It was kept, not deleted, in case comments return.
- Akismet and Hello Dolly, which come with WordPress, are left inactive.
- No SEO, form, share or page-builder plugin: those features are written by hand (see below).

## Time spent

About one working day. The whole site was built on a single day in focused sessions with a team of AI agents (planner, designer, builder, tester and reviewer), each step checked and approved before the next began:

1. Plan: pages, data model, 14 build tasks and the acceptance criteria.
2. Design: colour and type tokens, six static wireframes, photos and icons.
3. First build: setup and seed scripts, the post type and the page templates, followed by testing and a first code review.
4. Content and features: twelve stories, SEO tags, table of contents and related content.
5. A change request: working forms, motion, a new home hero and comments switched off, followed by a security review and fixes.
6. Finishing: breadcrumbs, share buttons, the block pattern, performance work, favicon, coding standards and documentation, followed by final testing and review.

## Written by hand

1. Every page template, from the home page to the 404 page.
2. The Destination post type, Region taxonomy and trip-info fields with a secure editing box.
3. The design system: colour tokens, type scale and responsive grid, with no CSS framework.
4. A mobile menu and search panel that work without JavaScript.
5. Reading-time estimates and an automatic table of contents on longer stories.
6. Meta descriptions, Open Graph tags and structured data (Article and BreadcrumbList) without an SEO plugin, plus a visible breadcrumb built from the same data.
7. Share buttons with no third-party script: a plain Facebook link and a Copy link button that announces the result to screen readers.
8. A "Trip at a glance" block pattern that writers can drop into any story.
9. Contact, newsletter and trip quote forms with spam protection (honeypot, time check and rate limits), stored as private inquiries in the admin.
10. Light motion without any library: scroll reveal, image hover, a back-to-top button and parallax photo bands, all switched off for visitors who prefer reduced motion.

## How it was checked

- Automated browser tests at four screen widths: no horizontal scrolling, no text under 16 px, every page with one main heading and a meta description, working forms and no console errors.
- Accessibility checks with axe and Lighthouse, plus keyboard checks of the menu, table of contents and forms.
- Lighthouse on a simulated mid-range phone, with the hero image preloaded, a smaller image file for phones and only the fonts the first screen needs.
- WordPress Coding Standards (PHPCS) on the theme and plugin, and zero PHP warnings with debugging switched on.
- A theme switch test: with a default WordPress theme active, all six destinations are still there.

## What is not included

There is no shop, no payment, no real booking system and no newsletter service. Comments are switched off. The forms store submissions on the demo site, the quote form only gives a rough estimate, and email never leaves the development machine. The public copy of this site is a static export: it reads the same, but forms and search only work on the full WordPress version.
