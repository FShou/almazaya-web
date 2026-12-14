( function ( wp ) {
  if ( ! wp || ! wp.blocks ) { return; }
  wp.blocks.registerBlockType( 'almazaya/not-found', {
    edit: function () { return null; },
    save: function () { return null; }
  } );
} )( window.wp );
