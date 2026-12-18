---
title: Home
description: {{SITE_DESCRIPTION_YAML}}
layout: home
hero:
  title: {{SITE_NAME_YAML}}
  lead: 'This is the home page: sites/content/index.md. Its layout is sites/views/layouts/home.blade.php.'
  actions:
    - label: About
      url: /about
features:
  - title: Write in Markdown
    text: Add folders and .md files to sites/content; each becomes a page.
  - title: Data in YAML
    text: Data-only items (team, products) as .yaml files, listed with collections.
  - title: Livewire built in
    text: Embed collections, search, galleries and forms right in your markdown.
---

## Latest pages

<livewire:collection path="" :limit="3" template="card" sort="order,title" />
