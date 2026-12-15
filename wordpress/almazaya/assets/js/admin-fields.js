( function () {
  'use strict';

  function roots() {
    return Array.prototype.slice.call( document.querySelectorAll( '.almazaya-fields' ) );
  }

  function fieldInput( row ) {
    return row ? row.querySelector( 'input[type="text"], textarea' ) : null;
  }

  function previewUrl( root, value ) {
    if ( ! value ) { return ''; }
    if ( /^(https?:)?\/\//i.test( value ) || value.charAt( 0 ) === '/' ) {
      return value;
    }
    var base = root.getAttribute( 'data-theme-uri' ) || '';
    return base + value.replace( /^assets\/img\//, '' );
  }

  function refreshPreview( root, row ) {
    var image = row.querySelector( '.almazaya-field__image img' );

    if ( ! image ) {
      return;
    }

    var input = fieldInput( row );
    var url = previewUrl( root, input ? input.value : '' );

    if ( url ) {
      image.src = url;
      image.hidden = false;
    } else {
      image.removeAttribute( 'src' );
      image.hidden = true;
    }
  }

  function markChanged( row ) {
    var input = fieldInput( row );

    if ( ! input ) {
      return;
    }

    var original = input.getAttribute( 'data-default' ) || '';
    row.classList.toggle( 'is-changed', input.value !== original );
  }

  function applySearch( root ) {
    var input = root.querySelector( '.almazaya-fields__search' );
    var empty = root.querySelector( '.almazaya-fields__empty' );
    var sections = Array.prototype.slice.call( root.querySelectorAll( '.almazaya-section' ) );
    var query = input ? input.value.trim().toLowerCase() : '';
    var total = 0;

    sections.forEach( function ( section ) {
      var rows = Array.prototype.slice.call( section.querySelectorAll( '.almazaya-field' ) );
      var visible = 0;

      rows.forEach( function ( row ) {
        var haystack = ( row.getAttribute( 'data-search' ) || '' ).toLowerCase();
        var hit = ! query || haystack.indexOf( query ) !== -1;
        row.hidden = ! hit;
        if ( hit ) { visible += 1; }
      } );

      section.hidden = visible === 0;
      if ( query && visible ) { section.open = true; }
      total += visible;
    } );

    if ( empty ) { empty.hidden = total !== 0; }
  }

  function openMedia( root, row ) {
    if ( ! window.wp || ! window.wp.media ) { return; }

    var input = fieldInput( row );

    if ( ! input ) { return; }

    var frame = window.wp.media( {
      title: 'Pilih gambar',
      button: { text: 'Gunakan gambar' },
      multiple: false
    } );

    frame.on( 'select', function () {
      var attachment = frame.state().get( 'selection' ).first().toJSON();
      input.value = attachment.url;
      refreshPreview( root, row );
      markChanged( row );
    } );

    frame.open();
  }

  document.addEventListener( 'input', function ( event ) {
    var input = event.target;

    if ( input.classList.contains( 'almazaya-fields__search' ) ) {
      var root = input.closest( '.almazaya-fields' );
      if ( root ) { applySearch( root ); }
      return;
    }

    var row = input.closest ? input.closest( '.almazaya-field' ) : null;

    if ( row ) {
      var container = row.closest( '.almazaya-fields' );
      markChanged( row );
      if ( container && row.getAttribute( 'data-type' ) === 'image' ) {
        refreshPreview( container, row );
      }
    }
  } );

  document.addEventListener( 'click', function ( event ) {
    var button = event.target.closest ? event.target.closest( 'button, a' ) : null;

    if ( ! button ) { return; }

    var root = button.closest( '.almazaya-fields' );

    if ( ! root ) { return; }

    if ( button.hasAttribute( 'data-action' ) ) {
      var action = button.getAttribute( 'data-action' );
      var sections = Array.prototype.slice.call( root.querySelectorAll( '.almazaya-section' ) );

      sections.forEach( function ( section ) {
        section.open = action === 'expand';
      } );

      event.preventDefault();
      return;
    }

    if ( button.classList.contains( 'almazaya-reset' ) ) {
      var row = button.closest( '.almazaya-field' );
      var input = fieldInput( row );

      if ( input ) {
        input.value = input.getAttribute( 'data-default' ) || '';
        markChanged( row );
        refreshPreview( root, row );
      }

      event.preventDefault();
      return;
    }

    if ( button.classList.contains( 'almazaya-pick' ) ) {
      openMedia( root, button.closest( '.almazaya-field' ) );
      event.preventDefault();
    }
  } );

  document.addEventListener( 'keydown', function ( event ) {
    if ( event.key !== 'Enter' ) { return; }

    var target = event.target;

    // The search box sits inside the post form; Enter would publish the page.
    if ( target && target.classList.contains( 'almazaya-fields__search' ) ) {
      event.preventDefault();
    }
  } );

  document.addEventListener( 'DOMContentLoaded', function () {
    roots().forEach( applySearch );
  } );
} )();
