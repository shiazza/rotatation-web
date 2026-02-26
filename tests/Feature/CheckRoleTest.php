<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckRole;
use App\Models\FirebaseUser;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class CheckRoleTest extends TestCase
{
    public function test_user_with_correct_role_can_pass()
    {
        // Arrange
        $user = new FirebaseUser(['id' => 'user1', 'role' => 'admin']);
        
        $request = Request::create('/admin', 'GET');
        $request->setUserResolver(function () use ($user) {
            return $user;
        });

        $middleware = new CheckRole();

        // Act
        $response = $middleware->handle($request, function ($req) {
            return response('OK');
        }, 'admin', 'superadmin');

        // Assert
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('OK', $response->getContent());
    }

    public function test_user_with_incorrect_role_is_forbidden()
    {
        // Arrange
        $user = new FirebaseUser(['id' => 'user2', 'role' => 'user']);
        
        $request = Request::create('/admin', 'GET');
        $request->setUserResolver(function () use ($user) {
            return $user;
        });

        $middleware = new CheckRole();

        // Act
        $response = $middleware->handle($request, function ($req) {
            return response('OK');
        }, 'admin');

        // Assert
        $this->assertEquals(403, $response->getStatusCode()); // Forbidden
        $this->assertEquals('{"message":"Forbidden"}', $response->getContent());
    }

    public function test_unauthenticated_user_is_unauthorized()
    {
        // Arrange
        $request = Request::create('/admin', 'GET');
        // No user set

        $middleware = new CheckRole();

        // Act
        $response = $middleware->handle($request, function ($req) {
            return response('OK');
        }, 'admin');

        // Assert
        $this->assertEquals(401, $response->getStatusCode()); // Unauthorized
        $this->assertEquals('{"message":"Unauthorized"}', $response->getContent());
    }
}
