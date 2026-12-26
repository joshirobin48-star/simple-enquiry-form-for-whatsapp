<?php
/**
 * Remove plugin settings on uninstall.
 *
 * @package SimpleEnquiryForm
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'sefw_settings' );
