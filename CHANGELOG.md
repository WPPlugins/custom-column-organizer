## 1.1.0
- Release packaging, expanded documentation and GPL license text.
- No functional changes from 1.0.75.

## 1.0.75
- Respect WordPress post editing locks.
- Restrict date filter options by ownership and capabilities.
- Update product slogan.

## 1.0.74
- Align taxonomy inline editing permissions with WordPress post editing and term assignment capabilities. Retain administrator restrictions for custom metadata.

## 1.0.73
- Escape nonce form markup in the layout saved notice.

## 1.0.70
- Add translator comments and escape translated error messages.

## 1.0.69
- English interface and expanded Dutch translations.
- Hide redundant native category filter.

## 1.0.67
- Detect conditional Pods fields in configuration, rendering and AJAX; fall back to full editor for unsupported inline fields.

## 1.0.66
- Central ACF inline eligibility and authorization for active scalar fields; preserve ACF validation and storage. Remove temporary diagnostics. Pods unchanged.

## 1.0.65
- List authorization filter callbacks on denied metadata edits without changing permissions.

## 1.0.64
- Diagnose denied metadata capabilities without changing authorization.

## 1.0.63
- Distinguish inline eligibility errors without changing permissions or storage.

## 1.0.62
- Remove temporary Currency diagnostics while retaining the tested metadata route, parser checks and rollback verification.

## 1.0.61
- Verify Currency metadata with Pods interception temporarily disabled; retain diagnostics and localize the inline input.

## 1.0.60
- Use Pods API meta writer for validated Currency values and rollback; retain diagnostics and verify fresh metadata.

## 1.0.59
- Temporary administrator-only Pods Currency save diagnostics in the inline editor.
- Update Tested up to header to 7.2 for test environment.

## 1.0.58
- Preflight numeric input using installed Pods parser; verify storage and rollback.
- Respect author support and permissions; compact edit icon lane.

## 1.0.57
- Locale-aware Pods decimal input and storage verification.
- Resolve ACF fields with post context during AJAX and canonicalize field IDs.
- Align title edit icons, inset icon lane, guard duplicate selections and retain active editor profile.

## 1.0.56
- Normalize decimal input, align editing controls, use taxonomy checkboxes, minute precision for publication dates and inline error messages.

## 1.0.55
- Inline title, author, taxonomy, dates, URLs and oEmbed; configuration widths and title icon placement.

## 1.0.54
- Add per-column editing modes: none, inline, full editor.
- Initial inline support for Pods meta text, number and currency and ACF text and number; administrator access only.
- Add AJAX nonce, active layout and record permission checks.

## 1.0.53
- Export media attachment and oEmbed URLs, with one URL per line in each cell.
- Refine action button spacing and taxonomy filter labels.

## 1.0.52
- Export full attachment image URLs, including ACF galleries and Pods image fields.
- Adjust export button spacing and neutral custom filter labels.

## 1.0.51
- Add CSV export for configured post lists, respecting filters, sorting and access checks.

## 1.0.50
- Add Pods custom simple choice filters (single and multi-value metadata).
- Show full selected filter label on hover.

## 1.0.49
- Explicitly validate, unslash and sanitize read-only filter input; document nonce exception.

## 1.0.48
- Add an independent fallback for the native date dropdown on active CCO layouts, including layouts without enabled filters.

## 1.0.47
- Suppress the native date dropdown for active CCO post list layouts independently of enabled CCO filters. Hide the native submit button when no other native filter requires it.

## 1.0.46
- Restore list and preview alignment and native row actions from 1.0.41. Retain filter controls and filter row styling from 1.0.45.

## 1.0.45
- Adjust vertical text alignment inside filter dropdowns without changing control or filter row height.

## 1.0.44
- Enforce vertical alignment in CCO list cells and remove pointer detection dependency for desktop title actions. Preserve keyboard focus and touch access.

## 1.0.43
- Center native title content independently of contextual row actions on desktop; preserve touch layout.
- Center row checkboxes and add 5px vertical padding to the filter row.

## 1.0.42
- Dedicated filter checkbox column in layout editor.
- Vertically center list and preview cells.
- Optional native month/year date filter in column row; preserve third-party filters.
- Restrict author choices to authors with content in the current post type.
- Use neutral Alles when taxonomy plural label is not distinct.
- Roadmap: configurable user list with linked per-post-type counts.

## 1.0.41
- Compact filter controls and reduced row padding.
- Use WordPress plural taxonomy labels for the unfiltered option.
- Add optional author filter.
- Add direct post type list link to successful layout save notice.

## 1.0.40
- Optional per-column dropdown filters, combined on the server before pagination.
- Support taxonomy, status and selected scalar metadata; metadata remains administrator-only.
- Limit dropdowns to 200 distinct values; no media or multi-value metadata filters yet.

## 1.0.39
- Enable menu position save only when changed.
- Keep technical information compact, add headings and CCO version, and separate sections.
- Move available field source column left to a 50/50 split.

## 1.0.38
- Full-width available field picker with sortable field and source headings.
- Move Add to accessible row actions; preserve search and sort while adding fields.

## 1.0.37
- Compact available field picker with count and aligned actions.
- Refine source labels and overview widths.
- Apply native recognized columns to unsaved named layouts, matching editor preview.

## 1.0.36
- Compact editor, visible settings, hide actions, searchable alphabetical available fields and native preview checkboxes.

## 1.0.35
- Compact selected-column editor, searchable field picker and expandable settings.
- Move default sorting above selected columns.

## 1.0.34
- Show selected column labels in saved order alongside the column count.
- Use custom titles and wrap long lists.

## 1.0.33
- Native-style row actions on hover and focus, visible on touch.
- Recoverable layout trash, restore and permanent deletion.

## 1.0.32
- Consolidate layout activation and viewing into overview row actions.
- Move new layout creation above the table, with a collapsible form.

## 1.0.31
- Separate editing from active layout selection; copying stays on overview with confirmation.
- Preserve active layout on management actions except deletion of active layout.
- Refine overview spacing and controls; apply configured columns at late filter priority.

## 1.0.30
- Active layout selection on the layout management screen, with immediate per-user selection and contextual list link.
- Separate layout management and creation sections.

## 1.0.29
- Deduplicate defined ACF and Pods metadata; classify active ACF nested storage paths separately.
- Independent technical and other metadata toggles.
- Full-width layout overview, wider display options and dynamic list link.

## 1.0.28
- Row-based layout actions and dedicated creation form.
- Compact aligned controls and visible-row striping.

## 1.0.27
- Compact full-width editor, metadata visibility, layout overview, save controls and system information.

## 1.0.26
- Split layout management, column editing and general settings.
- Hide technical Pods fields by default; validate layout names; Dutch translations.

## 1.0.25
- Remove redundant Open button from layout settings.
- Retain automatic selection and unsaved-change confirmation.

## 1.0.24
- Show all available fields with visibility checkboxes per layout.
- Retain inactive column settings separately from active list columns.
- Clarify layout terminology and instructions.

# 1.0.0 — initial test release
Dynamic column layouts, native metadata, Pods and ACF discovery, ordering and scalar sorting. Dutch prototype interface. Admin-only custom field values. Live compatibility not verified.

## 1.0.1
- Live preview, automatic type selection, alphabetical list, technical type toggle, native default columns and navigation.
- Preview is a sample; media list integration and Pods/ACF compatibility require runtime testing.

- Larger drag handle, floating sortable row, insertion placeholder and live preview during reordering; keyboard arrow controls retained on the handle.

## 1.0.2
- Debounced width preview, responsive configuration rows, touch grip bridge, return navigation, media list hooks, native media columns and comment support checks.
- Runtime verification required; preview remains a three-record sample.

## 1.0.3
- ACF single select, radio and button group sorting by displayed label.
- ACF choice labels independent of return format, including multiple selections.
- ACF gallery thumbnails (up to four, plus remaining count).
- Shared metadata ordering for preview and list, retaining missing values.
- Runtime verification pending.

## 1.0.4
- Per-column display options for ACF repeaters, Google Map and oEmbed.
- Configurable plain-text length for supported text fields and excerpts.
- Shared rendering for live preview and saved list; existing layout option retained.
- No new tables or map/video embeds. Runtime testing pending.

## 1.0.5
- Discover Pods fields through the Pods instance API, accepting array-like definitions.
- Normalize legacy Meta column identifiers to recognized Pods identifiers without changing stored layouts until save.
- Pods boolean labels, numeric currency display (without assumed currency symbol), and post relationship titles.
- Scalar sorting enabled only for confirmed meta storage; relationship sorting not enabled.
- ACF rendering unchanged. Live Pods compatibility requires testing.

## 1.0.6
- Shared post relationship display modes for Pods and ACF: all, limited, count; optional authorized edit links.
- Currency symbol from available Pods currency_sign setting; no guessed default.
- Additional text length controls for code and HTML fields.
- Shared preview and list rendering; runtime verification pending.

## 1.0.7
- Immediate width dropdown, automatic or 10–50% in 5% increments; preserve legacy widths.
- Warn about overallocated widths; automatic table layout.
- Recognize single/multiple post relationships from Pods and ACF definitions; hide multi-value controls for single fields. Unknown cardinality retains controls.
- Runtime verification pending.

## 1.0.8
- Visual column resizing in preview, keyboard resizing, automatic reset, pixel widths with legacy percentage compatibility.
- Removed percentage selector; wide tables can scroll. Runtime testing required.

## 1.0.9
- Shared column-group sizing logic for preview and WordPress list; native header widths no longer override configured widths.
- Double-click anywhere in a preview header to restore automatic width; boundary reset retained.
- List-only horizontal scrolling. Runtime comparison still required, especially automatic columns with different content and hidden columns.

## 1.0.10
- Shared explicit pixel allocation fills the available container; automatic columns share spare space with a 100px starting width, fixed columns retain requested widths when automatic columns exist.
- If all columns are fixed, spare space is distributed proportionally; overflow scrolls instead of compressing columns.
- Recalculate on container resize and list column visibility changes. Runtime WordPress verification pending.

## 1.0.11
- Short admin menu label CCO; full plugin name retained.
- Optional site-wide menu placement after an existing top-level menu item; separate setting and nonce-protected save.
- Existing layout option, rendering and integrations unchanged. Runtime verification pending.

## 1.0.12
- Validate submitted layout properties and request parameters.
- Add directory readme; remove custom Update URI and unused translation loader.
- Runtime verification pending.

## 1.0.13
- Add Tested up to: 7.1 based on the reported 7.1.5 test environment.
- Replace query-string menu confirmation with a short-lived per-user transient. Runtime verification pending.

## 1.0.14
- Classify technical post types using public visibility and admin menu registration, retaining known infrastructure exceptions and access through the existing toggle.

## 1.0.15
- Classify Beaver Builder templates (fl-builder-template) as technical post types.

## 1.0.16
- Use the plugin header version for the administration heading and asset cache versioning. No layout or storage changes.

## 1.0.17
- Optional accessible image enlargement for supported attachment thumbnails in lists and previews.
- New interface strings use the plugin text domain.

## 1.0.18
- Full-screen transparent lightbox, edge controls and keyboard navigation between visible images in a single cell.

## 1.0.19
- Correct core label translation calls, sanitize list HTML output and cache metadata discovery per request.
- Keep the lightbox design and layout settings unchanged.

## 1.0.20
- Use the plugin text domain for standard labels and bundle Dutch translations for standalone installations.

## 1.0.21
- Named column profiles with separate storage and per-user selection.

## 1.0.22
- Move list profile selector out of the admin notice area into a standalone form immediately above the list form.
- Existing profiles and layouts unchanged. Runtime verification required.

## 1.0.23
- Compact list profile selector and automatic switching; clearer settings controls.
