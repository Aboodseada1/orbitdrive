<?php
// WAHA relay configuration – change if needed
return [
  'WAHA_URL' => 'https://your-waha-instance.com',
  // Provide both forms to maximize compatibility across WAHA builds
  'WAHA_API_KEY' => 'sha512:YOUR_HASHED_API_KEY_HERE',
  'WAHA_API_KEY_PLAIN' => 'YOUR_PLAIN_API_KEY_HERE',
  'WAHA_SESSION' => 'default', // active WAHA session name
  'MAX_FILE_MB' => 50,
];
