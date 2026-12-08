# wc-upcoming-events
wordpress plugin for simple event marketing


1. Upload upcoming-events.zip through Plugins > Add New > Upload Plugin.
2. Activate it.
3. Go to Events > Add New. Enter a title, content, and Event Details date (required to appear in feed).
4. Edit a page, insert the "Upcoming Events" Query Loop variation, then style its Post Template.
5. Events dated before today (site timezone) are excluded automatically; event posts remain published.

Notes:
- The feed uses the calendar DATE, not event end time. Today's events remain listed all day.
- The event date is stored as YYYY-MM-DD.
- The Query Loop frontend is filtered. The editor's preview may still show past events, because WordPress's REST preview does not automatically pass the variation namespace.
- Event date/time/location are editable in the Event Details meta box; add them to your theme templates if you want them displayed publicly.
- The variation provides title and excerpt by default.

## prepare for update
- zip the whole folder, not just the contents `zip -r upcoming-events.zip upcoming-events -x "*.git*" "*.DS_Store"`