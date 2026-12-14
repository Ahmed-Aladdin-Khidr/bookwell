<?php
/** Preview or explicitly execute the reviewed studio restoration via WP-CLI. */
if (!defined('WP_CLI') || !WP_CLI) { throw new RuntimeException('WP-CLI only.'); }
require __DIR__ . '/../plugin/bookwell-marketing/restore-studio-operation.php';
