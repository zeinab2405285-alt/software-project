<?php
declare(strict_types=1);

return [
    // Prototype only: there is no mail server, so the reset link is shown on screen.
    // In production set this to false and e-mail the link to the user instead.
    'show_reset_link' => getenv('SIS_SHOW_RESET_LINK') !== '0',
    'reset_token_minutes' => 30,
];
