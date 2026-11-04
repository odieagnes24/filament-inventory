<?php

test('the root URL redirects guests to the panel login page', function () {
    $this->get('/')->assertRedirect('/login');
});
