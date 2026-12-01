<?php
// Firebase Admin (IMAP/RTDB માટે)
define('FIREBASE_DB_URL', getenv('FIREBASE_DB_URL') ?: 'https://your-project.firebaseio.com');
define('FIREBASE_CREDENTIALS', getenv('FIREBASE_CREDENTIALS') ?: ''); // service account JSON path

// Google Login માટે (Firebase Auth)
define('FIREBASE_PROJECT_ID',  getenv('FIREBASE_PROJECT_ID')  ?: 'your-project-id');
define('FIREBASE_WEB_API_KEY', getenv('FIREBASE_WEB_API_KEY') ?: '');
define('FIREBASE_AUTH_DOMAIN', getenv('FIREBASE_AUTH_DOMAIN') ?: 'your-project.firebaseapp.com');

// Session / Security
define('ENCRYPTION_KEY', getenv('ENCRYPTION_KEY') ?: '');
define('API_RATE_LIMIT_PER_MINUTE', 30);
