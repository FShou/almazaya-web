<?php
$part = isset( $attributes['part'] ) ? $attributes['part'] : 'header';
return almazaya_render_site_part( $part );
