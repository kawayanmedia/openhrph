<?php

it('sends the bare domain to the admin panel', function () {
    $this->get('/')->assertRedirect('/'.trim(config('admin.path'), '/'));
});
