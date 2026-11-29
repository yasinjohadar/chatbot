<?php

it('returns a successful response', function () {
    // No public frontend: the home page sends visitors to the admin panel.
    $this->get('/')->assertRedirect(route('admin.dashboard'));
});
