(function (wp) {
  wp.domReady(function () {
    wp.blocks.registerBlockVariation('core/query', {
      name: 'upcoming-events',
      title: 'Upcoming Events',
      description: 'Show future and today’s events, earliest first.',
      icon: 'calendar-alt',
      attributes: {
        namespace: 'upcoming-events/upcoming',
        query: { perPage: 6, pages: 0, offset: 0, postType: 'ue_event', order: 'asc', orderBy: 'date', inherit: false },
      },
      isActive: ['namespace'],
      scope: ['inserter'],
      innerBlocks: [
        ['core/post-template', {}, [
          ['core/post-title', { isLink: true }],
          ['core/post-excerpt', {}],
        ]],
        ['core/query-pagination', {}, [
          ['core/query-pagination-previous'],
          ['core/query-pagination-numbers'],
          ['core/query-pagination-next'],
        ]],
        ['core/query-no-results', {}, [['core/paragraph', { content: 'No upcoming events.' }]]],
      ],
    });
  });
})(window.wp);
