<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\Category;
use App\Models\User;
use App\Notifications\TrainingUploaded;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CoreWorkflowsTest extends TestCase
{
    use RefreshDatabase;

    private function seedClubCategories(): array
    {
        return [
            'pre_infantil' => Category::create(['nombre' => 'Pre Infantil', 'edad_min' => 0,  'edad_max' => 13]),
            'infantil'     => Category::create(['nombre' => 'Infantil',     'edad_min' => 14, 'edad_max' => 15]),
            'menores'      => Category::create(['nombre' => 'Menores',      'edad_min' => 16, 'edad_max' => 17]),
            'juvenil'      => Category::create(['nombre' => 'Juvenil',      'edad_min' => 18, 'edad_max' => 19]),
            'ascenso'      => Category::create(['nombre' => 'Ascenso',      'edad_min' => 20, 'edad_max' => 99]),
        ];
    }

    private function seedRoles(): void
    {
        Role::firstOrCreate(['name' => 'SuperAdmin']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Coach']);
    }

    public function test_category_assignment_at_every_age_boundary(): void
    {
        $cats = $this->seedClubCategories();

        $this->assertSame($cats['pre_infantil']->id, Category::resolverPorEdad(12)->id);
        $this->assertSame($cats['pre_infantil']->id, Category::resolverPorEdad(13)->id);
        $this->assertSame($cats['infantil']->id,     Category::resolverPorEdad(14)->id);
        $this->assertSame($cats['infantil']->id,     Category::resolverPorEdad(15)->id);
        $this->assertSame($cats['menores']->id,      Category::resolverPorEdad(16)->id);
        $this->assertSame($cats['menores']->id,      Category::resolverPorEdad(17)->id);
        $this->assertSame($cats['juvenil']->id,      Category::resolverPorEdad(18)->id);
        $this->assertSame($cats['juvenil']->id,      Category::resolverPorEdad(19)->id);
        $this->assertSame($cats['ascenso']->id,      Category::resolverPorEdad(20)->id);
    }

    public function test_recalcular_categorias_command_updates_athlete_when_age_changes(): void
    {
        $cats = $this->seedClubCategories();

        // Atleta registrado antes en Menores (16-17), pero ya cumplió 18 años -> debe pasar a Juvenil
        $athlete = Athlete::create([
            'nombre' => 'Sofia',
            'apellido_paterno' => 'Rojas',
            'ci' => '7788991',
            'fecha_nacimiento' => now()->subYears(18)->subDays(2)->toDateString(),
            'category_id' => $cats['menores']->id,
            'genero' => 'Femenino',
            'habilitado_booleano' => true,
        ]);

        Artisan::call('atletas:recalcular-categorias');

        $athlete->refresh();
        $this->assertSame($cats['juvenil']->id, $athlete->category_id);
    }

    public function test_training_notifications_only_reach_active_admins_and_matching_category_coaches(): void
    {
        Notification::fake();
        $this->seedRoles();
        $cats = $this->seedClubCategories();

        $uploaderCoach = User::create([
            'name' => 'Coach Menores Autor',
            'username' => 'cmenores1',
            'email' => 'cmenores1@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $uploaderCoach->assignRole('Coach');
        $uploaderCoach->categories()->sync([$cats['menores']->id]);

        $peerCoachSameCat = User::create([
            'name' => 'Coach Menores Par',
            'username' => 'cmenores2',
            'email' => 'cmenores2@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $peerCoachSameCat->assignRole('Coach');
        $peerCoachSameCat->categories()->sync([$cats['menores']->id]);

        $coachOtherCat = User::create([
            'name' => 'Coach Juvenil',
            'username' => 'cjuvenil',
            'email' => 'cjuvenil@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $coachOtherCat->assignRole('Coach');
        $coachOtherCat->categories()->sync([$cats['juvenil']->id]);

        $inactiveCoachSameCat = User::create([
            'name' => 'Coach Menores Inactivo',
            'username' => 'cmenoresinact',
            'email' => 'cmenoresinact@test.com',
            'password' => bcrypt('password'),
            'is_active' => false,
        ]);
        $inactiveCoachSameCat->assignRole('Coach');
        $inactiveCoachSameCat->categories()->sync([$cats['menores']->id]);

        $activeAdmin = User::create([
            'name' => 'Admin Activo',
            'username' => 'adminact',
            'email' => 'adminact@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $activeAdmin->assignRole('Admin');

        $inactiveAdmin = User::create([
            'name' => 'Admin Inactivo',
            'username' => 'admininact',
            'email' => 'admininact@test.com',
            'password' => bcrypt('password'),
            'is_active' => false,
        ]);
        $inactiveAdmin->assignRole('Admin');

        $response = $this->actingAs($uploaderCoach)->post(route('trainings.store'), [
            'category_id' => $cats['menores']->id,
            'fecha' => now()->toDateString(),
        ]);

        $response->assertRedirect(route('coach.planificaciones'));

        Notification::assertSentTo($activeAdmin, TrainingUploaded::class);
        Notification::assertSentTo($peerCoachSameCat, TrainingUploaded::class);

        Notification::assertNotSentTo($uploaderCoach, TrainingUploaded::class);
        Notification::assertNotSentTo($coachOtherCat, TrainingUploaded::class);
        Notification::assertNotSentTo($inactiveCoachSameCat, TrainingUploaded::class);
        Notification::assertNotSentTo($inactiveAdmin, TrainingUploaded::class);
    }
}
