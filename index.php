<?php
/**
 * Root Entrypoint Redirect
 * Redirects any direct requests to graamsetu/ to the secure public/ directory.
 */
header('Location: public/');
exit;
