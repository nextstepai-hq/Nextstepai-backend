<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureAdministrator;
use App\Models\User;
use Illuminate\Http\Request;
use Tests\TestCase;

class AdminMiddlewareTest extends TestCase
{
    public function test_suspended_account_is_rejected(): void
    {
        $request = Request::create('/api/protected', 'GET');
        $request->setUserResolver(fn () => (object) ['status' => 'suspended']);

        $response = (new EnsureAccountIsActive())->handle(
            $request,
            fn () => response()->json(['passed' => true])
        );

        $this->assertSame(403, $response->getStatusCode());
        $this->assertSame('account_suspended', $response->getData(true)['code']);
    }

    public function test_legacy_account_without_status_remains_active(): void
    {
        $request = Request::create('/api/protected', 'GET');
        $request->setUserResolver(fn () => (object) ['status' => null]);

        $response = (new EnsureAccountIsActive())->handle(
            $request,
            fn () => response()->json(['passed' => true])
        );

        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_non_administrator_is_rejected_from_admin_routes(): void
    {
        $user = new class {
            public function canAccessAdminArea(string $area): bool
            {
                return false;
            }
        };
        $request = Request::create('/api/admin', 'GET');
        $request->setUserResolver(fn () => $user);

        $response = (new EnsureAdministrator())->handle(
            $request,
            fn () => response()->json(['passed' => true])
        );

        $this->assertSame(403, $response->getStatusCode());
    }

    public function test_administrator_can_continue_through_admin_middleware(): void
    {
        $user = new class {
            public function canAccessAdminArea(string $area): bool
            {
                return true;
            }
        };
        $request = Request::create('/api/admin', 'GET');
        $request->setUserResolver(fn () => $user);

        $response = (new EnsureAdministrator())->handle(
            $request,
            fn () => response()->json(['passed' => true])
        );

        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_support_agent_has_only_support_user_permissions(): void
    {
        $user = new User(['role' => 'support_agent']);

        $this->assertTrue($user->canAccessAdminArea('users.read'));
        $this->assertTrue($user->canAccessAdminArea('users.support'));
        $this->assertFalse($user->canAccessAdminArea('users.profile'));
        $this->assertFalse($user->canAccessAdminArea('users.export'));
        $this->assertFalse($user->canAccessAdminArea('users.manage'));
    }
}
