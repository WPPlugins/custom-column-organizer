=== Custom Column Organizer ===
Tags: admin columns, custom fields, pods, acf
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Organize WordPress admin columns with native fields, custom fields, taxonomies, Pods and ACF.

== Description ==

Your WordPress content. Your columns. Your workflow.

Custom Column Organizer (CCO) lets administrators configure WordPress administration list tables for posts, pages and custom post types. Pods and Advanced Custom Fields (ACF) are optional integrations.

* Organize: choose columns, labels, widths and named layouts, with a live preview.
* Sort: sort supported columns.
* Filter: combine filters for supported fields.
* Edit: opt in to inline editing for supported fields or link to the full editor.
* Export: download the visible columns of the current post list as CSV, including matching records across pages.

WordPress permissions apply. Custom metadata editing is restricted to administrators with the applicable editing permissions. Fields with detected conditional logic are not eligible for inline editing. No external service is required by CCO.

== Installation ==

1. Install and activate the plugin.
2. Open CCO in the administration menu.
3. Select a post type, configure columns and save.
4. Open the post list to use the configured layout.

== Frequently Asked Questions ==

= Are Pods or ACF required? =

No. They are optional integrations.

= Can every field be edited inline? =

No. Use the full editor for complex fields and fields that depend on other fields or workflows. Inline editing is opt-in and limited to supported fields and authorized users.

= Does CSV export include all pages? =

Yes, for supported post lists. The export follows the current list query and visible columns, subject to read permissions. Very large exports may be limited by server resources.

= Is the media library supported for CSV export? =

No. CSV export currently supports post lists, not the media library.

== Changelog ==

= 1.1.1 =
* Readable JavaScript and CSS source included; no build tools required.
* Use WordPress enqueue APIs for list controls and native filters.
* Validate layout field identifiers against discovered fields.

= 1.1.0 =
* Consolidate the existing column organization, sorting, filtering, editing and CSV export features.
* Expand installation instructions and documentation; include the GPL license text.

= 1.0.75 =
* Respect WordPress post editing locks in inline editing.
* Restrict date filter options by post ownership and post type capabilities.
* Update product slogan.

= 1.0.74 =
* Allow taxonomy inline editing for users with post editing and term assignment permissions; retain administrator restrictions for custom metadata.

= 1.0.73 =
* Escape nonce form markup in the layout saved notice.

= 1.0.72 =
* Open the saved column layout from the success notice.

= 1.0.71 =
* Fix column selection JavaScript error.

= 1.0.70 =
* Add translator context and escape translated error messages.

= 1.0.69 =
* English source strings and bundled Dutch translations.
* Hide redundant native category filter for active CCO layouts.

= 1.0.68 =
* Prefix module loader variable, enable preview query filters and cache distinct filter options for the current request.

= 1.0.67 =
* Detect conditional Pods fields before inline editing; use full editor for unsupported configured inline fields.

= 1.0.66 =
* Centralize ACF inline authorization for active scalar fields; retain ACF validation and update_field storage. Remove temporary authorization diagnostics.

= 1.0.65 =
* List authorization filter callbacks on denied metadata edits; no permission changes.

= 1.0.64 =
* Diagnose denied metadata capabilities without changing authorization.

= 1.0.63 =
* Distinguish inline field eligibility errors for diagnosis; preserve existing permission checks and storage.

= 1.0.62 =
* Remove temporary Currency diagnostics; retain locale-aware input, storage verification and rollback.

= 1.0.54 =
* Add opt-in inline editing for supported Pods and ACF scalar fields and links to the full editor.

= 1.0.53 =
* Export media URLs with one URL per line in each cell; refine button spacing and taxonomy filter labels.

= 1.0.52 =
* Export full image URLs, align export button spacing and use neutral custom filter labels.

= 1.0.51 =
* Export active post list columns, filters and sorting to CSV.

= 1.0.50 =
* Add filters for Pods custom simple choice fields and full filter labels on hover.

= 1.0.49 =
* Explicitly validate, unslash and sanitize read-only filter input; document nonce exception.

= 1.0.48 =
* Hide and disable any remaining native date dropdown even when no CCO filters are enabled.

= 1.0.47 =
* Suppress the native date filter for active CCO layouts, including layouts without filters. Preserve other native filter controls.

= 1.0.46 =
* Restore pre-1.0.42 list and preview alignment; retain filter styling.

= 1.0.45 =
* Adjust filter dropdown text alignment with explicit line height and zero margin.

= 1.0.44 =
* Strengthen vertical alignment and remove desktop pointer detection dependency for title actions.

= 1.0.43 =
* Refine vertical title and checkbox alignment and add breathing room around filters.

= 1.0.42 =
* Dedicated filter column, vertical alignment, optional month/year filter, relevant authors and neutral taxonomy fallback.

= 1.0.41 =
* Compact filters, plural taxonomy labels, author filter and direct list link after saving.

= 1.0.40 =
* Optional column filters for taxonomies, status and supported scalar metadata.

= 1.0.39 =
* Refine general settings, enable menu save only when changed, and align source column.

= 1.0.38 =
* Full-width available field picker with sortable field and source headings and native-style add row actions.

= 1.0.37 =
* Compact field picker, source labels and overview widths. Apply preview columns to unsaved named layouts.

= 1.0.36 =
* Compact editor with visible field options, hide actions and native preview checkboxes.

= 1.0.35 =
* Compact column editor with searchable field picker and expandable settings.

= 1.0.34 =
* Show selected column labels in layout order in the overview.

= 1.0.33 =
* Simplify layout overview and move creation above the table.

= 1.0.27 =
* Refine layout management, field visibility and compact column editor.

= 1.0.25 =
* Remove redundant Open button from layout settings; switch directly on selection.

= 1.0.24 =
* Configure visible columns using checkboxes and retain inactive column settings.

= 1.0.23 =
* Place profile selector alongside native list filters and switch on selection.
* Clarify profile management controls.

= 1.0.21 =
* Named column profiles and per-user selection.
= 1.0.20 =
* Use the plugin text domain consistently and bundle Dutch translations for standard field labels and the image viewer.
= 1.0.19 =
* Correct core label translation calls, sanitize list HTML output and cache metadata discovery per request.
= 1.0.18 =
* Full-screen transparent image viewer with navigation between visible thumbnails in the same cell.
= 1.0.17 =
* Optional image enlargement in admin lists and live previews.
= 1.0.16 =
* Use the plugin header version for the administration heading and asset cache versioning.

= 1.0.15 =
* Classify Beaver Builder templates as technical post types.

= 1.0.14 =
* Improved technical post type classification using WordPress registration properties.

= 1.0.13 =
* Add Tested up to header based on the reported WordPress 7.1.5 test environment.
* Use a short-lived, user-specific confirmation notice after saving menu position.

= 1.0.12 =
* Validate submitted layout properties and request parameters.
* Add directory readme and remove custom Update URI and unused text domain loader.

== Source code ==

All JavaScript and CSS source files are included in the assets directory and are loaded directly. No compilation or build tools are required.
