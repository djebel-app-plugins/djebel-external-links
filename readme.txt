=== Djebel External Links ===

Adds rel="nofollow noopener" and target="_blank" to every outgoing (external) link
on the page, so external links open in a new tab and are not followed.

== How it works ==

Hooks the `app.page.full_content` filter (priority 100, after URLs are finalized) and
rewrites every `<a href="http(s)://...">` whose host differs from the current site host.
Internal and relative links are left untouched. An existing `rel` is preserved — only
`nofollow` is appended when missing; an existing `target` is never overwritten.

== Configuration (app.ini) ==

  [plugins]
  ; turn the whole plugin off
  djebel-external-links.enabled = 0

  ; override the rel value applied to external links (default: nofollow noopener)
  djebel-external-links.rel = nofollow noopener noreferrer

  ; override / disable the target (default: _blank; set empty to skip target)
  djebel-external-links.target = _blank

== Filters ==

  app.plugin.external_links.process_link  ($process_bool, $ctx['href'])
    Return false to skip a specific external link (e.g. allow-list your own domains).

== Roadmap ==

* Stays link-type-agnostic on purpose: nofollow + new window for every external link.
  rel="sponsored" for paid/affiliate links is NOT this plugin's job — that belongs to a
  future djebel-affiliates plugin, which creates the links from keyword mappings and so
  knows they are paid. (The rel value here is still configurable if ever needed.)

== Author ==

Svetoslav Marinov (Slavi) — https://orbisius.com
