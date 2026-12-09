<?php
// બધા એરર્સ છુપાવો
error_reporting(0);
ini_set('display_errors', 0);

if (!defined('FIREBASE_PROJECT_ID')) define('FIREBASE_PROJECT_ID', 'gokuxpro-f5524');
if (!defined('FIREBASE_DB_URL')) define('FIREBASE_DB_URL', 'https://gokuxpro-f5524-default-rtdb.firebaseio.com');
if (!defined('ENCRYPTION_KEY')) define('ENCRYPTION_KEY', 'gokuxfam_super_secret_key_1234567890');
if (!defined('API_RATE_LIMIT_PER_MINUTE')) define('API_RATE_LIMIT_PER_MINUTE', 30);
// અંતે ?> મૂકવાની જરૂર નથી
