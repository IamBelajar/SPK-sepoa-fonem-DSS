<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
class AdminAuthTest extends TestCase {
 use RefreshDatabase;
 public function test_guest_is_redirected_and_valid_login_works(): void { $this->get('/admin/dashboard')->assertRedirect('/login'); User::factory()->create(['email'=>'admin@sempoafonem.test','password'=>Hash::make('password')]); $this->post('/login',['email'=>'admin@sempoafonem.test','password'=>'password'])->assertRedirect('/admin/dashboard'); $this->assertAuthenticated(); }
 public function test_invalid_login_and_logout(): void { $this->from('/login')->post('/login',['email'=>'bad@example.test','password'=>'bad'])->assertRedirect('/login')->assertSessionHasErrors('email'); $user=User::factory()->create(); $this->actingAs($user)->post('/logout')->assertRedirect('/'); $this->assertGuest(); }
}
