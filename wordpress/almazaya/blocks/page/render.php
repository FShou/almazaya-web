<?php
/**
 * Server-side render for the almazaya/page block.
 *
 * @package AlMazaya
 */

return almazaya_block_page( isset( $attributes ) && is_array( $attributes ) ? $attributes : array() );
