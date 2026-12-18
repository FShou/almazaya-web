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

  function itemField( item, fid ) {
    var suffix = '[' + fid + ']';
    var inputs = item.querySelectorAll( 'input, textarea' );

    for ( var i = 0; i < inputs.length; i++ ) {
      var name = inputs[i].name || '';

      if ( name.slice( -suffix.length ) === suffix ) {
        return inputs[i];
      }
    }

    return null;
  }

  function setItemField( item, fid, value ) {
    var input = itemField( item, fid );

    if ( ! input || input.value === value ) {
      return;
    }

    input.value = value;
    input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
  }

  function countryCoords( option ) {
    if ( option.hasAttribute( 'data-x' ) ) {
      return {
        x: option.getAttribute( 'data-x' ),
        y: option.getAttribute( 'data-y' ),
        lx: option.getAttribute( 'data-lx' ),
        ly: option.getAttribute( 'data-ly' ),
        anchor: option.getAttribute( 'data-anchor' )
      };
    }

    var lat = parseFloat( option.getAttribute( 'data-lat' ) );
    var lng = parseFloat( option.getAttribute( 'data-lng' ) );
    var x = Math.min( 1000, Math.max( 0, 2.4526 * lng + 533.87 ) );
    var y = Math.min( 480, Math.max( 0, -2.9005 * lat + 274.46 ) );

    return {
      x: x.toFixed( 1 ),
      y: y.toFixed( 1 ),
      lx: x.toFixed( 1 ),
      ly: Math.max( 14, y - 20 ).toFixed( 1 ),
      anchor: 'middle'
    };
  }

  function applyCountryPick( select ) {
    var item = select.closest( '.almazaya-item' );
    var option = select.options[ select.selectedIndex ];

    if ( ! item || ! option || ! option.value ) {
      return;
    }

    var group = select.closest( '.almazaya-group' );
    var coords = countryCoords( option );
    var name = option.getAttribute( 'data-en' ) || '';
    var flag = option.getAttribute( 'data-flag' ) || '';
    var previous = select.getAttribute( 'data-selected' ) || '';
    var previousOption = null;

    for ( var i = 0; i < select.options.length; i++ ) {
      if ( select.options[i].value === previous ) {
        previousOption = select.options[i];
        break;
      }
    }

    setItemField( item, 'd2', coords.x );
    setItemField( item, 'd3', coords.y );
    setItemField( item, 'd4', coords.lx );
    setItemField( item, 'd5', coords.ly );
    setItemField( item, 'd6', coords.anchor );
    setItemField( item, 'd7', name );
    setItemField( item, 't41', name.toLowerCase() );
    setItemField( item, 'd1', name.toLowerCase() );
    setItemField( item, 't43', ( flag ? flag + ' ' : '' ) + name );
    setItemField( item, 't53', flag );

    var keyInput = item.querySelector( '.almazaya-item__key-input' );

    if ( keyInput && group ) {
      var oldCode = previous.toLowerCase();
      var oldName = previousOption
        ? ( previousOption.getAttribute( 'data-en' ) || '' ).toLowerCase().replace( /[^a-z0-9]+/g, '-' ).replace( /^-+|-+$/g, '' )
        : '';
      var newName = name.toLowerCase().replace( /[^a-z0-9]+/g, '-' ).replace( /^-+|-+$/g, '' );
      var rename = ! keyInput.value || /^item(-\d+)?$/.test( keyInput.value ) || keyInput.value === oldCode || ( oldName && keyInput.value === oldName );

      if ( rename ) {
        keyInput.value = uniqueKey( group, newName || option.value.toLowerCase() );
        updateItemKey( item );
      }
    }

    select.setAttribute( 'data-selected', option.value );

    if ( group ) {
      clearReset( group );
    }

    markItem( item );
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

  document.addEventListener( 'change', function ( event ) {
    var select = event.target;

    if ( select && select.classList && select.classList.contains( 'almazaya-country__pick' ) ) {
      applyCountryPick( select );
    }
  } );

  document.addEventListener( 'DOMContentLoaded', function () {
    roots().forEach( applySearch );
  } );
} )();
