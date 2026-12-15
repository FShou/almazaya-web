( function ( wp ) {
  if ( ! wp || ! wp.blocks || ! wp.element || ! wp.serverSideRender ) { return; }

  var el = wp.element.createElement;

  wp.blocks.registerBlockType( 'almazaya/page', {
    edit: function ( props ) {
      var postId = 0;
      try {
        postId = wp.data.select( 'core/editor' ).getCurrentPostId();
      } catch ( error ) {
        postId = 0;
      }

      return el(
        'div',
        { className: 'almazaya-page-block' },
        el(
          'p',
          { className: 'almazaya-page-block__note' },
          'Konten halaman ini diedit lewat panel “Konten halaman” di bawah editor. Pratinjau di bawah memakai konten tersimpan.'
        ),
        el( wp.serverSideRender, {
          block: 'almazaya/page',
          attributes: props.attributes,
          urlQueryArgs: { post_id: postId }
        } )
      );
    },
    save: function () { return null; }
  } );
} )( window.wp );
