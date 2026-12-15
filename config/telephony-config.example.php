<?php
return [
    'enabled' => false,
    'middleware_url' => 'http://middleware.example:8766',
    'token_file' => '/etc/kienzlefon-app/telephony-token',
    // Durch die in der Middleware eingerichtete Anlagenkennung ersetzen.
    'pbx_id' => 'praxis',
];
