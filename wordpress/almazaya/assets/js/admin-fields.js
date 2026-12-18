( function () {
  'use strict';

  function each( list, fn ) {
    Array.prototype.forEach.call( list, fn );
  }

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

      each( section.querySelectorAll( '.almazaya-item' ), function ( item ) {
        if ( ! query ) {
          item.hidden = false;
          return;
        }

        var own = Array.prototype.filter.call( item.querySelectorAll( '.almazaya-field' ), function ( row ) {
          return ! row.hidden;
        } ).length;

        item.hidden = own === 0;
        if ( own ) { item.open = true; }
      } );

      each( section.querySelectorAll( '.almazaya-group' ), function ( group ) {
        if ( ! query ) {
          group.hidden = false;
          return;
        }

        var own = Array.prototype.filter.call( group.querySelectorAll( '.almazaya-field' ), function ( row ) {
          return ! row.hidden;
        } ).length;

        group.hidden = own === 0;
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

  /* Repeat groups ------------------------------------------------------- */

  function escapeRegExp( value ) {
    return String( value ).replace( /[.*+?^${}()|[\]\\]/g, '\\$&' );
  }

  function groupItems( group ) {
    return Array.prototype.slice.call( group.querySelectorAll( '.almazaya-items > .almazaya-item' ) );
  }

  function renumber( group ) {
    var label = ( group.getAttribute( 'data-label' ) || 'Item' ).toLowerCase();
    var items = groupItems( group );

    items.forEach( function ( item, index ) {
      var number = item.querySelector( ':scope > summary .almazaya-item__num' );
      if ( number ) { number.textContent = String( index + 1 ); }
    } );

    var count = group.querySelector( '[data-count]' );
    if ( count ) { count.textContent = items.length + ' ' + label; }
  }

  function nextIndex( group ) {
    var next = parseInt( group.getAttribute( 'data-next-index' ) || '0', 10 );

    if ( ! next ) {
      groupItems( group ).forEach( function ( item ) {
        next = Math.max( next, ( parseInt( item.getAttribute( 'data-index' ), 10 ) || 0 ) + 1 );
      } );
    }

    group.setAttribute( 'data-next-index', String( next + 1 ) );
    return next;
  }

  function reindex( group, item, oldIndex, newIndex ) {
    var gid = group.getAttribute( 'data-group' ) || '';
    var nameRe = new RegExp( '(almazaya_group\\[' + escapeRegExp( gid ) + '\\]\\[)' + escapeRegExp( oldIndex ) + '(\\])', 'g' );
    var idRe = new RegExp( '(almazaya-group-' + escapeRegExp( gid ) + '-)' + escapeRegExp( oldIndex ) + '(-)', 'g' );

    each( item.querySelectorAll( 'input, textarea' ), function ( input ) {
      if ( input.name ) { input.name = input.name.replace( nameRe, '$1' + newIndex + '$2' ); }
      if ( input.id ) { input.id = input.id.replace( idRe, '$1' + newIndex + '$2' ); }
    } );

    each( item.querySelectorAll( 'label[for]' ), function ( label ) {
      label.setAttribute( 'for', label.getAttribute( 'for' ).replace( idRe, '$1' + newIndex + '$2' ) );
    } );

    item.setAttribute( 'data-index', String( newIndex ) );
  }

  function uniqueKey( group, base ) {
    base = String( base || 'item' ).replace( /[^A-Za-z0-9_-]/g, '' ) || 'item';

    var used = {};
    each( group.querySelectorAll( '.almazaya-item__key-input' ), function ( input ) {
      used[ input.value ] = true;
    } );

    if ( ! used[ base ] ) { return base; }

    var n = 2;
    while ( used[ base + '-' + n ] ) { n += 1; }
    return base + '-' + n;
  }

  function markItem( item ) {
    each( item.querySelectorAll( '.almazaya-field' ), function ( row ) {
      markChanged( row );
    } );
  }

  function updateItemKey( item ) {
    var input = item.querySelector( '.almazaya-item__key-input' );
    var label = item.querySelector( ':scope > summary .almazaya-item__key' );

    if ( input && label ) {
      label.textContent = input.value;
    }
  }

  function templateItem( group ) {
    var template = group.querySelector( 'template.almazaya-item-template' );
    return template && template.content ? template.content.firstElementChild : null;
  }

  function clearReset( group ) {
    var flag = group.querySelector( '.almazaya-group__reset-flag' );

    if ( flag ) {
      flag.value = '';
      flag.disabled = true;
    }

    group.classList.remove( 'is-reset' );
  }

  function addItem( group ) {
    var prototype = templateItem( group );
    if ( ! prototype ) { return; }

    var item = prototype.cloneNode( true );
    var index = nextIndex( group );
    var key = item.querySelector( '.almazaya-item__key-input' );

    if ( key ) { key.value = uniqueKey( group, 'item' ); }
    reindex( group, item, '__i__', index );
    updateItemKey( item );
    clearReset( group );

    group.querySelector( '.almazaya-items' ).appendChild( item );
    item.open = true;
    markItem( item );
    renumber( group );
    item.scrollIntoView( { block: 'nearest' } );
  }

  function duplicateItem( group, source ) {
    var copy = source.cloneNode( true );
    var index = nextIndex( group );
    var key = copy.querySelector( '.almazaya-item__key-input' );

    reindex( group, copy, source.getAttribute( 'data-index' ), index );

    if ( key ) { key.value = uniqueKey( group, key.value || 'item' ); }
    updateItemKey( copy );

    clearReset( group );
    source.parentNode.insertBefore( copy, source.nextSibling );
    copy.open = true;
    markItem( copy );
    renumber( group );
    copy.scrollIntoView( { block: 'nearest' } );
  }

  function moveItem( group, item, direction ) {
    if ( direction < 0 && item.previousElementSibling ) {
      item.parentNode.insertBefore( item, item.previousElementSibling );
    } else if ( direction > 0 && item.nextElementSibling ) {
      item.parentNode.insertBefore( item.nextElementSibling, item );
    } else {
      return;
    }

    clearReset( group );
    renumber( group );
    item.open = true;
    item.scrollIntoView( { block: 'nearest' } );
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
      var group = row.closest( '.almazaya-group' );

      markChanged( row );

      if ( container && row.getAttribute( 'data-type' ) === 'image' ) {
        refreshPreview( container, row );
      }

      if ( group ) { clearReset( group ); }
    }
  } );

  document.addEventListener( 'click', function ( event ) {
    var button = event.target.closest ? event.target.closest( 'button, a' ) : null;

    if ( ! button ) { return; }

    var root = button.closest( '.almazaya-fields' );

    if ( ! root ) { return; }

    var group = button.closest( '.almazaya-group' );

    if ( button.hasAttribute( 'data-action' ) ) {
      var action = button.getAttribute( 'data-action' );
      var sections = Array.prototype.slice.call( root.querySelectorAll( '.almazaya-section' ) );

      sections.forEach( function ( section ) {
        section.open = action === 'expand';
      } );

      event.preventDefault();
      return;
    }

    if ( group && button.classList.contains( 'almazaya-add' ) ) {
      addItem( group );
      event.preventDefault();
      return;
    }

    if ( group && button.hasAttribute( 'data-duplicate' ) ) {
      duplicateItem( group, button.closest( '.almazaya-item' ) );
      event.preventDefault();
      return;
    }

    if ( group && button.hasAttribute( 'data-remove' ) ) {
      var remove = button.closest( '.almazaya-item' );

      if ( remove ) {
        remove.parentNode.removeChild( remove );
        clearReset( group );
        renumber( group );
      }

      event.preventDefault();
      return;
    }

    if ( group && button.hasAttribute( 'data-move' ) ) {
      moveItem( group, button.closest( '.almazaya-item' ), parseInt( button.getAttribute( 'data-move' ), 10 ) || 0 );
      event.preventDefault();
      return;
    }

    if ( group && button.classList.contains( 'almazaya-group-reset' ) ) {
      var flag = group.querySelector( '.almazaya-group__reset-flag' );
      var note = group.querySelector( '.almazaya-group__note' );

      if ( flag ) {
        flag.value = '1';
        flag.disabled = false;
      }

      group.classList.add( 'is-reset' );
      if ( note ) { note.hidden = false; }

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
