<?php

namespace Tests\App;

/**
 * Tests of the access to the administration (App\Controllers\AdminController). The login is not a permission:
 * a logged-in user without the role admin must not get in.
 */
class AdminAccessTest extends AppTestCase
{
    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        $this->assertRedirectToLogin($this->browser()->get('?c=admin'));
    }

    public function testLoggedInUserWithoutRoleAdminGets403(): void
    {
        $this->assertStatus(403, $this->browser('alice')->get('?c=admin'));
    }

    public function testAdminCanOpenAdministration(): void
    {
        $result = $this->browser('admin')->get('?c=admin');

        $this->assertStatus(200, $result);
        $this->assertStringContainsString('alice', $result->body);
    }

    public function testLinkToAdministrationIsShownOnlyToAdmin(): void
    {
        // Hiding the link is only a convenience, the access is checked by authorize() (the test above)
        $this->assertStringNotContainsString('?c=admin', $this->browser('alice')->get('?c=post')->body);
        $this->assertStringContainsString('?c=admin', $this->browser('admin')->get('?c=post')->body);
    }
}
