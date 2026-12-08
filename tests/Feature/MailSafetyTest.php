<?php

// The container's real environment sets MAIL_MAILER=smtp. Tests must never send through it: sign-up tests use made-up
// addresses, and every run used to email the real inbox and come back as "Address not found".
test('tests never send real mail', function () {
    expect(config('mail.default'))->toBe('array');
});
