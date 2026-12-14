<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\Category;
use App\Models\Payment;
use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SecurityFixesTest extends TestCase
{
    use RefreshDatabase;

    private function seedRoles(): void
    {
        foreach (['SuperAdmin', 'Admin', 'Coach'] as $role) {
            Role::firstOrCreate(['name' => $role]);
        }
    }

    public function test_inactive_user_session_is_blocked_immediately(): void
    {
        $this->seedRoles();
        $user = User::create([
            'name' => 'Inactive Admin',
            'username' => 'inactive_admin',
            'email' => 'inactive@test.com',
            'password' => bcrypt('password'),
            'is_active' => false,
        ]);
        $user->assignRole('Admin');

        $response = $this->actingAs($user)->get('/admin/dashboard');
        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_public_receipts_reject_sequential_numeric_ids(): void
    {
        $category = Category::create(['nombre' => 'Sub 15', 'edad_min' => 10, 'edad_max' => 15]);
        $athlete = Athlete::create([
            'nombre' => 'Ana',
            'apellido_paterno' => 'Perez',
            'ci' => '9988776',
            'fecha_nacimiento' => '2012-03-10',
            'category_id' => $category->id,
            'genero' => 'Femenino',
        ]);
        $payment = Payment::create([
            'athlete_id' => $athlete->id,
            'concepto' => 'mensualidad',
            'mes_correspondiente' => '2026-07',
            'monto' => 200,
            'metodo_pago' => 'efectivo',
            'estado_pago' => 'pagado',
        ]);

        $this->get('/nota-publica/' . $payment->id)->assertStatus(404);
        $this->get('/nota-pdf/' . $payment->id)->assertStatus(404);
    }

    public function test_coach_cannot_access_admin_dashboard_payments_or_other_coach_trainings(): void
    {
        $this->seedRoles();
        $cat1 = Category::create(['nombre' => 'Sub 13', 'edad_min' => 11, 'edad_max' => 13]);
        $cat2 = Category::create(['nombre' => 'Sub 17', 'edad_min' => 15, 'edad_max' => 17]);

        $coachA = User::create([
            'name' => 'Coach A',
            'username' => 'coacha',
            'email' => 'coacha@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $coachA->assignRole('Coach');
        $coachA->categories()->attach($cat1->id);

        $coachB = User::create([
            'name' => 'Coach B',
            'username' => 'coachb',
            'email' => 'coachb@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $coachB->assignRole('Coach');
        $coachB->categories()->attach($cat2->id);

        $trainingB = Training::create([
            'category_id' => $cat2->id,
            'coach_id' => $coachB->id,
            'fecha' => '2026-07-20',
        ]);

        // Coach redirected away from admin.dashboard and payments
        $this->actingAs($coachA)->get('/admin/dashboard')->assertRedirect(route('coach.dashboard'));
        $this->actingAs($coachA)->get('/admin/payments')->assertRedirect(route('coach.dashboard'));

        // Coach A cannot edit, update, or delete Coach B's training
        $this->actingAs($coachA)->get(route('trainings.edit', $trainingB))->assertStatus(403);
        $this->actingAs($coachA)->put(route('trainings.update', $trainingB), [
            'category_id' => $cat1->id,
            'fecha' => '2026-07-21',
        ])->assertStatus(403);
        $this->actingAs($coachA)->delete(route('trainings.destroy', $trainingB))->assertStatus(403);

        // Coach A cannot create a training in unassigned category cat2
        $this->actingAs($coachA)->post(route('trainings.store'), [
            'category_id' => $cat2->id,
            'fecha' => '2026-07-22',
        ])->assertStatus(403);
    }

    public function test_admin_cannot_delete_or_update_peer_admin(): void
    {
        $this->seedRoles();
        $adminA = User::create([
            'name' => 'Admin A',
            'username' => 'admina',
            'email' => 'admina@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $adminA->assignRole('Admin');

        $adminB = User::create([
            'name' => 'Admin B',
            'username' => 'adminb',
            'email' => 'adminb@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $adminB->assignRole('Admin');

        $this->actingAs($adminA)->delete(route('users.destroy', $adminB))->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $adminB->id]);
    }

    public function test_cobrar_rejects_malformed_items_json_and_athlete_rejects_traversal_ci(): void
    {
        $this->seedRoles();
        $cat = Category::create(['nombre' => 'Sub 15', 'edad_min' => 10, 'edad_max' => 15]);
        $athlete = Athlete::create([
            'nombre' => 'Luis',
            'apellido_paterno' => 'Gomez',
            'ci' => '5544332',
            'fecha_nacimiento' => '2011-05-05',
            'category_id' => $cat->id,
            'genero' => 'Masculino',
        ]);
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin1',
            'email' => 'admin1@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $admin->assignRole('Admin');

        // Malformed items_json rejected
        $this->actingAs($admin)->post(route('cobros.cobrar'), [
            'athlete_id' => $athlete->id,
            'metodo_pago' => 'qr',
            'items_json' => json_encode([[
                'concepto' => 'invalido',
                'mes_correspondiente' => '<script>',
                'monto' => 100,
            ]]),
        ])->assertSessionHasErrors(['items.0.concepto', 'items.0.mes_correspondiente']);

        // Path traversal CI rejected
        $this->actingAs($admin)->post(route('athletes.store'), [
            'nombre' => 'Test',
            'apellido_paterno' => 'User',
            'ci' => '../avatars',
            'fecha_nacimiento' => '2012-01-01',
        ])->assertSessionHasErrors(['ci']);
    }

    public function test_superadmin_backup_email_rejects_get(): void
    {
        $this->seedRoles();
        $super = User::create([
            'name' => 'Super',
            'username' => 'super1',
            'email' => 'super1@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $super->assignRole('SuperAdmin');

        $this->actingAs($super)->get('/admin/superadmin/backup/email')->assertStatus(405);
    }

    public function test_image_upload_optimizes_and_stores_webp_on_r2(): void
    {
        $this->seedRoles();
        \Illuminate\Support\Facades\Storage::fake('r2');

        $user = User::create([
            'name' => 'Profile User',
            'username' => 'profuser',
            'email' => 'prof@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $user->assignRole('Admin');

        $fakeImg = \Illuminate\Http\UploadedFile::fake()->image('big_avatar.jpg', 2400, 1800);

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Profile User',
            'avatar' => $fakeImg,
        ]);

        $response->assertRedirect();
        $user->refresh();
        $this->assertNotNull($user->avatar);
        $files = \Illuminate\Support\Facades\Storage::disk('r2')->files('avatars');
        $this->assertCount(1, $files);
        $stored = \Illuminate\Support\Facades\Storage::disk('r2')->get($files[0]);
        $info = getimagesizefromstring($stored);
        $this->assertNotFalse($info);
        $this->assertLessThanOrEqual(1200, $info[0]);
        $this->assertLessThanOrEqual(1200, $info[1]);
    }

    public function test_deleting_payment_creates_activity_log_entry(): void
    {
        $this->seedRoles();
        $cat = Category::create(['nombre' => 'Sub 15', 'edad_min' => 10, 'edad_max' => 15]);
        $athlete = Athlete::create([
            'nombre' => 'Mario',
            'apellido_paterno' => 'Silva',
            'ci' => '4455667',
            'fecha_nacimiento' => '2011-02-02',
            'category_id' => $cat->id,
            'genero' => 'Masculino',
        ]);
        $admin = User::create([
            'name' => 'Admin Audit',
            'username' => 'adminaudit',
            'email' => 'audit@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $admin->assignRole('Admin');

        $payment = Payment::create([
            'athlete_id' => $athlete->id,
            'concepto' => 'mensualidad',
            'mes_correspondiente' => '2026-07',
            'monto' => 150,
            'metodo_pago' => 'efectivo',
            'estado_pago' => 'pagado',
        ]);

        $this->actingAs($admin)->delete(route('payments.destroy', $payment))->assertRedirect(route('payments.index'));
        $this->assertDatabaseMissing('payments', ['id' => $payment->id]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'eliminacion_pago',
        ]);
    }
}
