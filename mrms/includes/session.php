<?php

declare(strict_types=1);

function ensure_session_started(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function session_regenerate_safe(): void
{
    ensure_session_started();
    if (PHP_VERSION_ID >= 70300) {
        session_regenerate_id(true);
        return;
    }

    session_regenerate_id(true);
}
