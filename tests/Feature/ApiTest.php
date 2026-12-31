<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class ApiTest extends TestCase
{
 use RefreshDatabase;
 public function test_token_login_permissions_and_revocation(): void {
  $user=User::factory()->create(['role'=>'staf','password'=>'secret123']);
  $this->get('/api/member')->assertUnauthorized();
  $this->postJson('/api/login',['email'=>$user->email,'password'=>'wrong'])->assertUnprocessable();
  $token=$this->postJson('/api/login',['email'=>$user->email,'password'=>'secret123'])->assertOk()->json('token');
  $headers=['Authorization'=>'Bearer '.$token];
  $this->getJson('/api/me',$headers)->assertOk()->assertJsonPath('data.id',$user->id);
  $this->getJson('/api/pemilik/laporan',$headers)->assertForbidden();
  $this->postJson('/api/sesi-cuci',['machine_number'=>'1','weight_kg'=>9],$headers)->assertUnprocessable();
  $this->postJson('/api/sesi-cuci',['machine_number'=>'1','weight_kg'=>2],$headers)->assertCreated();
  $this->getJson('/api/sesi-cuci',$headers)->assertOk()->assertJsonCount(1,'data');
  $this->postJson('/api/logout',[],$headers)->assertOk();
  $this->assertDatabaseCount('personal_access_tokens',0);
 }
 public function test_owner_can_read_report(): void {
  $user=User::factory()->create(['role'=>'pemilik']);
  $token=$user->createToken('test')->plainTextToken;
  $this->getJson('/api/pemilik/laporan',['Authorization'=>'Bearer '.$token])->assertOk()->assertJsonStructure(['data'=>['totalRevenue']]);
 }
}
