<?php
/**
 * Default avatar placeholder
 * Replace with actual default-avatar.png image
 */

header('Content-Type: image/svg+xml');
echo '<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200" viewBox="0 0 200 200">
  <rect width="200" height="200" fill="#e5e7eb"/>
  <circle cx="100" cy="80" r="40" fill="#9ca3af"/>
  <ellipse cx="100" cy="180" rx="70" ry="60" fill="#9ca3af"/>
</svg>';
