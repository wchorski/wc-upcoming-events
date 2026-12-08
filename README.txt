Upcoming Events v1.1.0
======================
Upgrade: Upload ZIP via Plugins > Add New > Upload Plugin and replace existing plugin.
The existing ue_event post type and event metadata keys are unchanged.

1. Events > Add New: enter event date, time, and location in Event Details.
2. Create a normal Page titled Events (the plugin no longer enables the automatic archive).
3. Insert the "Upcoming Events" Query Loop variation into the page.
4. Its Post Template includes the "Event Details" block showing date, time and location.
   You can move or remove that block, and toggle its fields in the sidebar.
5. Select the outer Upcoming Events Query Loop block and open its "Event date range" sidebar panel.
   Default: From 0 days (today) through 2 years (future).
   Example: From -30 days through +6 months.
6. Save the page. Visit the published page to verify the filtered results.

Important:
- Range endpoints are inclusive and relative to today's date in WordPress site timezone.
- The filter applies to the published Query Loop; WordPress editor previews use a different REST query and may show unfiltered events.
- Events missing an event date are excluded.
- Date filtering is calendar-day based; today's events remain listed even if their time has passed.
- Event date, time and location are stored in existing post meta fields. Existing events are preserved.
- If /events/ still displays an archive, visit Settings > Permalinks > Save Changes.
- The Query Loop must be the plugin's "Upcoming Events" variation, not a generic Query Loop.
