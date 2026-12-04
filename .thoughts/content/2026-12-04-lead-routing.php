<?php
/**
 * Routes quote requests and contact messages to the contractor's real inbox
 * (the routing table still held development test addresses @6ft8.example).
 * Job applications have no entry and fall back to the WordPress admin email.
 */
$routing                = (array) get_option( 'cc_core_routing_table', array() );
$routing['residential'] = 'lewis@6ft8construction.com';
$routing['commercial']  = 'lewis@6ft8construction.com';
$routing['contact']     = 'lewis@6ft8construction.com';
update_option( 'cc_core_routing_table', $routing );
WP_CLI::success( 'Lead routing: ' . wp_json_encode( $routing ) );
