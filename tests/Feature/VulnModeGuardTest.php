<?php

namespace Tests\Feature;

use Tests\TestCase;

class VulnModeGuardTest extends TestCase
{
    public function test_vuln_routes_are_reachable_on_localhost_when_enabled(): void
    {
        config(['security.enable_vuln_routes' => true]);

        $this->get('/vuln/test')->assertOk();
    }

    public function test_vuln_routes_return_404_when_disabled(): void
    {
        config(['security.enable_vuln_routes' => false]);

        $this->get('/vuln/test')->assertNotFound();
    }

    public function test_vuln_routes_return_404_from_non_localhost(): void
    {
        config(['security.enable_vuln_routes' => true]);

        $this->withServerVariables(['REMOTE_ADDR' => '192.168.56.10'])
            ->get('/vuln/test')
            ->assertNotFound();
    }
}
