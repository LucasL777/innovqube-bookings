<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * La racine du site renvoie vers le catalogue.
     */
    public function test_the_home_page_redirects_to_the_catalogue(): void
    {
        $this->get('/')->assertRedirect('/properties');
    }
}
