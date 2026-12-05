<?php
// Local development only. Copy this file to app/config.php (gitignored) and fill it in.
// On App Engine the app reads credentials from env_variables in app.yaml instead.
//
// To connect from your laptop, add your public IP under
// Cloud SQL instance -> Connections -> Networking -> Authorized networks.
return [
    'host' => 'CLOUD_SQL_PUBLIC_IP',
    'port' => 3306,
    'name' => 'pantry_buddy',
    'user' => 'pb_app',
    'pass' => 'CHANGE_ME',
];
