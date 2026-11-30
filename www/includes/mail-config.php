<?php
return [
    'enabled'    => true,   // false = write emails to uploads/mail-log.txt instead of sending
    'host'       => 'smtp.gmail.com',
    'port'       => 587,
    'username'   => 'YOUR_ACCOUNT@gmail.com',           // your Gmail address
    'password'   => 'YOUR_16_CHARACTER_APP_PASSWORD',   // see https://support.google.com/accounts/answer/185833?hl=en
    'from_email' => 'YOUR_ACCOUNT@gmail.com',           // the "from" address for emails sent by this app
    'from_name'  => 'Notes App',
];