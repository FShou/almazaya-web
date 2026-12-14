( function ( wp ) {
  if ( ! wp || ! wp.blocks ) { return; }
  wp.blocks.registerBlockType( 'almazaya/site-part', {
    attributes: { part: { type: 'string', default: 'header' } },
    edit: function () { return null; },
    save: function () { return null; }
  } );
} )( window.wp );
