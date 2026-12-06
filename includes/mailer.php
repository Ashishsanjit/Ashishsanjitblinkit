<?php
declare(strict_types=1);

function sendMail(string $to, string $subject, string $message): void
{
    throw new RuntimeException('Mail delivery is not configured for this scaffold.');
}
