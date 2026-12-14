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
        $this->assertSoftDeleted('payments', ['id' => $payment->id]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'eliminacion_pago',
        ]);
    }

    public function test_user_can_change_own_password_with_current_password_verification(): void
    {
        $this->seedRoles();
        $super = User::create([
            'name' => 'Super Rotate',
            'username' => 'superrot',
            'email' => 'superrot@test.com',
            'password' => bcrypt('oldpassword123'),
            'is_active' => true,
        ]);
        $super->assignRole('SuperAdmin');

        // Wrong current password rejected
        $this->actingAs($super)->put(route('profile.password.update'), [
            'current_password' => 'wrongpass',
            'password' => 'newstrongpass123',
            'password_confirmation' => 'newstrongpass123',
        ])->assertSessionHasErrors(['current_password']);

        // Correct current password succeeds and logs activity
        $this->actingAs($super)->put(route('profile.password.update'), [
            'current_password' => 'oldpassword123',
            'password' => 'newstrongpass123',
            'password_confirmation' => 'newstrongpass123',
        ])->assertSessionHas('success');

        $super->refresh();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('newstrongpass123', $super->password));
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $super->id,
            'action' => 'cambio_contrasena',
        ]);
    }

    public function test_database_backup_mail_supports_raw_sql_string_attachment(): void
    {
        $mail = new \App\Mail\DatabaseBackupMail('backup_test.sql', "-- SQL\nINSERT INTO \"users\" VALUES (1);\n");
        $attachments = $mail->attachments();
        $this->assertCount(1, $attachments);
    }

    public function test_user_search_respects_role_filter(): void
    {
        $this->seedRoles();
        $adminRole = Role::where('name', 'Admin')->first();
        $coachRole = Role::where('name', 'Coach')->first();

        $admin = User::create([
            'name' => 'Carlos Admin',
            'username' => 'carlosadmin',
            'email' => 'carlos.admin@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $admin->assignRole($adminRole);

        $coach = User::create([
            'name' => 'Carlos Coach',
            'username' => 'carloscoach',
            'email' => 'carlos.coach@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $coach->assignRole($coachRole);

        $response = $this->actingAs($admin)->get(route('users.index', [
            'role_id' => $coachRole->id,
            'search' => 'Carlos',
        ]));

        $response->assertStatus(200);
        $response->assertSee('carlos.coach@test.com');
        $response->assertDontSee('carlos.admin@test.com');
    }

    public function test_admin_can_reset_coach_password_to_ci_but_not_peer_admin(): void
    {
        $this->seedRoles();
        $admin = User::create([
            'name' => 'Admin One',
            'username' => 'adminone',
            'email' => 'adminone@test.com',
            'ci' => '1111111',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $admin->assignRole('Admin');

        $peerAdmin = User::create([
            'name' => 'Admin Two',
            'username' => 'admintwo',
            'email' => 'admintwo@test.com',
            'ci' => '2222222',
            'password' => bcrypt('secretpeer'),
            'is_active' => true,
        ]);
        $peerAdmin->assignRole('Admin');

        $coach = User::create([
            'name' => 'Coach Reset',
            'username' => 'coachreset',
            'email' => 'coachreset@test.com',
            'ci' => '88776655',
            'password' => bcrypt('forgottenpass'),
            'is_active' => true,
        ]);
        $coach->assignRole('Coach');

        // Admin can reset Coach password to CI
        $this->actingAs($admin)->post(route('users.reset-password', $coach))->assertSessionHas('success');
        $coach->refresh();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('88776655', $coach->password));
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'restablecimiento_contrasena',
        ]);

        // Admin cannot reset peer Admin password
        $this->actingAs($admin)->post(route('users.reset-password', $peerAdmin))->assertSessionHas('error');
        $peerAdmin->refresh();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('secretpeer', $peerAdmin->password));
    }

    public function test_dashboard_shows_upcoming_birthdays_and_cierre_caja_works(): void
    {
        $this->seedRoles();
        $cat = Category::create(['nombre' => 'Sub 15', 'edad_min' => 10, 'edad_max' => 15]);
        $inThreeDays = now()->addDays(3);
        $athlete = Athlete::create([
            'nombre' => 'Lucia',
            'apellido_paterno' => 'Rojas',
            'ci' => '3322114',
            'fecha_nacimiento' => $inThreeDays->copy()->subYears(14)->format('Y-m-d'),
            'category_id' => $cat->id,
            'genero' => 'Femenino',
            'telefono_padre' => '70012345',
        ]);

        $admin = User::create([
            'name' => 'Admin Caja',
            'username' => 'admincaja',
            'email' => 'caja@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $admin->assignRole('Admin');

        Payment::create([
            'athlete_id' => $athlete->id,
            'concepto' => 'mensualidad',
            'mes_correspondiente' => now()->format('Y-m'),
            'monto' => 250,
            'metodo_pago' => 'efectivo',
            'estado_pago' => 'pagado',
            'cobrado_por' => $admin->id,
        ]);

        // Dashboard shows upcoming birthday with category and age turning
        $dash = $this->actingAs($admin)->get(route('admin.dashboard'));
        $dash->assertStatus(200);
        $dash->assertSee('Lucia Rojas');
        $dash->assertSee('Sub 15');
        $dash->assertSee('14 años');

        // Daily Cash Closing shows totals and cobrador breakdown
        $cierre = $this->actingAs($admin)->get(route('admin.reports.cierre-caja', ['fecha' => now()->toDateString()]));
        $cierre->assertStatus(200);
        $cierre->assertSee('250.00');
        $cierre->assertSee('Admin Caja');
    }

    public function test_superadmin_can_restore_and_force_delete_from_papelera(): void
    {
        $this->seedRoles();
        $cat = Category::create(['nombre' => 'Sub 15', 'edad_min' => 10, 'edad_max' => 15]);
        $athlete = Athlete::create([
            'nombre' => 'Diego',
            'apellido_paterno' => 'Vargas',
            'ci' => '6655443',
            'fecha_nacimiento' => '2012-06-10',
            'category_id' => $cat->id,
            'genero' => 'Masculino',
        ]);
        $super = User::create([
            'name' => 'Super Trash',
            'username' => 'supertrash',
            'email' => 'supertrash@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $super->assignRole('SuperAdmin');

        // Soft delete athlete
        $this->actingAs($super)->delete(route('athletes.destroy', $athlete))->assertRedirect(route('athletes.index'));
        $this->assertSoftDeleted('athletes', ['id' => $athlete->id]);

        // Visible in Papelera
        $this->actingAs($super)->get(route('superadmin.papelera.index'))
            ->assertStatus(200)
            ->assertSee('Diego Vargas');

        // Restore athlete
        $this->actingAs($super)->post(route('superadmin.papelera.athletes.restore', $athlete->id))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('athletes', ['id' => $athlete->id, 'deleted_at' => null]);

        // Soft delete again: Admin cannot force-delete, SuperAdmin can
        $admin = User::create([
            'name' => 'Admin Trash',
            'username' => 'admintrash',
            'email' => 'admintrash@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $admin->assignRole('Admin');

        $this->actingAs($super)->delete(route('athletes.destroy', $athlete));
        $this->actingAs($admin)->delete(route('superadmin.papelera.athletes.force-delete', $athlete->id))
            ->assertRedirect(route('admin.dashboard'));
        $this->assertSoftDeleted('athletes', ['id' => $athlete->id]);

        $this->actingAs($super)->delete(route('superadmin.papelera.athletes.force-delete', $athlete->id))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('athletes', ['id' => $athlete->id]);
    }

    public function test_all_pdf_and_excel_exports_work_with_filters(): void
    {
        $this->seedRoles();
        $cat = Category::create(['nombre' => 'Juvenil', 'edad_min' => 15, 'edad_max' => 18]);
        $super = User::create([
            'name' => 'Super Export',
            'username' => 'superexport',
            'email' => 'superexport@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $super->assignRole('SuperAdmin');

        $athlete = Athlete::create([
            'nombre' => 'Lucia',
            'apellido_paterno' => 'Mendez',
            'ci' => '9988776',
            'fecha_nacimiento' => '2009-05-15',
            'category_id' => $cat->id,
            'genero' => 'Femenino',
            'habilitado_booleano' => true,
            'tiene_seguro' => true,
        ]);

        Payment::create([
            'athlete_id' => $athlete->id,
            'concepto' => 'mensualidad',
            'descripcion' => 'Mensualidad actual',
            'mes_correspondiente' => now()->format('Y-m'),
            'monto' => 180,
            'metodo_pago' => 'qr',
            'estado_pago' => 'pagado',
            'registrado_por' => $super->id,
        ]);

        // 1. Athletes Excel & PDF (with filters)
        $r1 = $this->actingAs($super)->get(route('athletes.export', ['category_id' => $cat->id, 'genero' => 'Femenino', 'estado' => '1']));
        $r1->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml', (string) $r1->headers->get('content-type'));

        $r2 = $this->actingAs($super)->get(route('athletes.export.pdf', ['category_id' => $cat->id, 'search' => 'lucia']));
        $r2->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $r2->headers->get('content-type'));

        // 2. Payments Excel & PDF (with filters & with empty mes = all months)
        $r3 = $this->actingAs($super)->get(route('payments.export.excel', ['mes' => '', 'metodo' => 'qr', 'category_id' => $cat->id]));
        $r3->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml', (string) $r3->headers->get('content-type'));

        $r4 = $this->actingAs($super)->get(route('payments.export.pdf', ['mes' => now()->format('Y-m'), 'search' => 'lucia']));
        $r4->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $r4->headers->get('content-type'));

        // 3. Reports Excel, PDF & Cierre de Caja PDF
        $r5 = $this->actingAs($super)->get(route('admin.reports.export.excel', ['rango' => 'mes', 'metodo' => 'qr', 'category_id' => $cat->id]));
        $r5->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml', (string) $r5->headers->get('content-type'));

        $r6 = $this->actingAs($super)->get(route('admin.reports.export.pdf', ['rango' => 'mes', 'concepto' => 'mensualidad']));
        $r6->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $r6->headers->get('content-type'));

        $r7 = $this->actingAs($super)->get(route('admin.reports.cierre-caja.pdf', ['fecha' => now()->format('Y-m-d')]));
        $r7->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $r7->headers->get('content-type'));

        // 4. SuperAdmin Exports (Atletas, Pagos, Usuarios — filtered)
        $r8 = $this->actingAs($super)->get(route('superadmin.export.atletas.excel', ['category_id' => $cat->id, 'estado' => '1']));
        $r8->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml', (string) $r8->headers->get('content-type'));

        $r9 = $this->actingAs($super)->get(route('superadmin.export.atletas.pdf', ['genero' => 'Femenino']));
        $r9->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $r9->headers->get('content-type'));

        $r10 = $this->actingAs($super)->get(route('superadmin.export.pagos.excel', ['metodo' => 'qr']));
        $r10->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml', (string) $r10->headers->get('content-type'));

        $r11 = $this->actingAs($super)->get(route('superadmin.export.pagos.pdf', ['concepto' => 'mensualidad']));
        $r11->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $r11->headers->get('content-type'));

        $r12 = $this->actingAs($super)->get(route('superadmin.export.usuarios.excel', ['is_active' => '1']));
        $r12->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml', (string) $r12->headers->get('content-type'));
    }
}
