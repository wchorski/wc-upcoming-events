(function (wp) {
  var el = wp.element.createElement;
  var Fragment = wp.element.Fragment;
  var InspectorControls = wp.blockEditor.InspectorControls;
  var PanelBody = wp.components.PanelBody;
  var TextControl = wp.components.TextControl;
  var SelectControl = wp.components.SelectControl;
  var ToggleControl = wp.components.ToggleControl;
  var ServerSideRender = wp.serverSideRender;

  wp.domReady(function () {
    wp.blocks.registerBlockType('upcoming-events/details', {
      apiVersion: 2,
      title: 'Event Details',
      icon: 'calendar-alt',
      category: 'widgets',
      usesContext: ['postId', 'postType'],
      attributes: {
        showDate: { type: 'boolean', default: true },
        showTime: { type: 'boolean', default: true },
        showLocation: { type: 'boolean', default: true }
      },
      edit: function (props) {
        var controls = ['Date', 'Time', 'Location'].map(function (label) {
          var key = 'show' + label;
          return el(ToggleControl, {
            key: key, label: 'Show ' + label.toLowerCase(),
            checked: props.attributes[key] !== false,
            onChange: function (v) { var update = {}; update[key] = v; props.setAttributes(update); }
          });
        });
        return el(Fragment, {},
          el(InspectorControls, {}, el(PanelBody, { title: 'Event details', initialOpen: true }, controls)),
          el('div', wp.blockEditor.useBlockProps(),
            props.context && props.context.postId
              ? el(ServerSideRender, { block: 'upcoming-events/details', attributes: props.attributes, urlQueryArgs: { post_id: props.context.postId } })
              : el('em', {}, 'Event details will appear for each event in the Query Loop.')
          )
        );
      },
      save: function () { return null; }
    });

    wp.blocks.registerBlockVariation('core/query', {
      name: 'upcoming-events',
      title: 'Upcoming Events',
      description: 'Events in a rolling date range, sorted by event date. (Editor preview shows all events; the front end applies this filter range.)',
      icon: 'calendar-alt',
      attributes: {
        namespace: 'upcoming-events/upcoming',
        query: { perPage: 6, pages: 0, offset: 0, postType: 'ue_event', order: 'asc', orderBy: 'date', inherit: false,
          ueStartOffset: 0, ueStartUnit: 'days', ueEndOffset: 2, ueEndUnit: 'years' }
      },
      isActive: ['namespace'],
      scope: ['inserter'],
      innerBlocks: [
        ['core/post-template', {}, [
          ['core/post-title', { isLink: true }],
          ['upcoming-events/details', {}],
          ['core/post-excerpt', {}]
        ]],
        ['core/query-pagination', {}, [
          ['core/query-pagination-previous'], ['core/query-pagination-numbers'], ['core/query-pagination-next']
        ]],
        ['core/query-no-results', {}, [['core/paragraph', { content: 'No events in this date range.' }]]]
      ]
    });
  });

  var withDateRangeControls = wp.compose.createHigherOrderComponent(function (BlockEdit) {
    return function (props) {
      if (props.name !== 'core/query' || props.attributes.namespace !== 'upcoming-events/upcoming') return el(BlockEdit, props);
      var query = props.attributes.query || {};
      var unitOptions = [
        { label: 'Days', value: 'days' },
        { label: 'Months', value: 'months' },
        { label: 'Years', value: 'years' }
      ];
      function setQuery(name, value) {
        var next = Object.assign({}, query);
        next[name] = value;
        props.setAttributes({ query: next });
      }
      function offsetControl(prefix, title, defaultOffset, defaultUnit) {
        var offsetKey = 'ue' + prefix + 'Offset';
        var unitKey = 'ue' + prefix + 'Unit';
        return el('div', { key: prefix, style: { marginBottom: '16px' } },
          el('strong', {}, title),
          el(TextControl, {
            label: 'Offset from today (negative = past)',
            type: 'number', step: '1', min: '-36500', max: '36500',
            value: query[offsetKey] === undefined ? defaultOffset : query[offsetKey],
            onChange: function (v) { setQuery(offsetKey, v === '' ? 0 : Math.max(-36500, Math.min(36500, parseInt(v, 10) || 0))); }
          }),
          el(SelectControl, {
            label: 'Unit', value: query[unitKey] || defaultUnit,
            options: unitOptions, onChange: function (v) { setQuery(unitKey, v); }
          })
        );
      }
      return el(Fragment, {},
        el(BlockEdit, props),
        el(InspectorControls, {},
          el(PanelBody, { title: 'Event date range', initialOpen: true },
            el('p', {}, 'Rolling dates relative to today. Use negative offsets for past events.'),
            offsetControl('Start', 'From', 0, 'days'),
            offsetControl('End', 'Through', 2, 'years'),
            el('p', {}, 'Example: From -30 days through +6 months.')
          )
        )
      );
    };
  }, 'withEventDateRangeControls');
  wp.hooks.addFilter('editor.BlockEdit', 'upcoming-events/date-range-controls', withDateRangeControls);

  if (wp.plugins && (wp.editor || wp.editPost)) {
    var Panel = (wp.editor && wp.editor.PluginDocumentSettingPanel) ||
                (wp.editPost && wp.editPost.PluginDocumentSettingPanel);
    var EventPanel = function () {
      var postType = wp.data.useSelect(function (select) {
        return select('core/editor').getCurrentPostType();
      }, []);
      var entity = wp.coreData.useEntityProp('postType', 'ue_event', 'meta');
      if (postType !== 'ue_event' || !Panel) return null;
      var meta = entity[0] || {};
      var setMeta = entity[1];
      function field(key, label, type) {
        return el(TextControl, {
          key: key, label: label, type: type, value: meta[key] || '',
          onChange: function (v) {
            var next = {}; next[key] = v;
            setMeta(Object.assign({}, meta, next));
          }
        });
      }
      return el(Panel, { name: 'ue-event-details', title: 'Event Details' },
        field('ue_event_date', 'Date', 'date'),
        field('ue_event_time', 'Time', 'time'),
        field('ue_event_location', 'Location', 'text')
      );
    };
    wp.plugins.registerPlugin('ue-event-details', { render: EventPanel });
  }

})(window.wp);
