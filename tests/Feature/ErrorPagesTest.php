<?php

it('renders the localized not-found screen', function (): void {
    $this->get('/path-that-does-not-exist')->assertNotFound()
        ->assertInertia(fn ($page) => $page->component('Errors/404', false));
});
