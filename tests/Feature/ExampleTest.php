<?php

it('sends the home page straight to the sign-in page', function () {
    $this->get('/')->assertRedirect('/login');
});
