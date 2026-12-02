<?php

use App\Http\Controllers\Student\DashboardController;
use Illuminate\Support\Facades\Hash;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
// Gebruik een tijdelijke database zodat beide studenten alleen deze testgegevens hebben.
config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array']);
Illuminate\Support\Facades\DB::purge('sqlite');
Illuminate\Support\Facades\Artisan::call('migrate',['--database' => 'sqlite', '--force' => true]);

use App\Models\{LearningOutcome, Role, StudyPhase, User};
use App\Services\ProjectPoints;
use Database\Seeders\SecondStudentDemoSeeder;

$phase = StudyPhase::create(['naam' => 'Oriëntatiefase']);
$role = Role::create(['naam' => 'student']);
foreach (['Hardskills', 'Softskills'] as $kind) {
    for ($number = 1; $number <= 8; $number++) {
        LearningOutcome::create([
            'studiefase_id' => $phase->id,
            'code' => sprintf('IT_OF_LU_%s_%03d', $kind, $number),
            'titel' => $kind.' '.$number,
            'type' => $kind,
            'omschrijving' => 'Voorbeeld',
            'normwaarden' => '50',
        ]);
    }
}
$sam = User::create(['naam' => 'Sam de Vries', 'email' => 'student@example.test', 'password' => 'Demo12345!', 'rol' => 'student', 'studiefase_id' => $phase->id, 'hoofdrol_id' => $role->id]);
$project = $sam->assignments()->create(['onderwerp' => 'Alleen voor Sam', 'type' => 'Test', 'status' => 'completed', 'gevalideerde_uren' => 20]);
$project->learningOutcomes()->attach(LearningOutcome::first()->id,['max_points' => 20, 'urenpercentage' => 100]);
User::create(['naam' => 'Coach', 'email' => 'coach@example.test', 'password' => 'Demo12345!', 'rol' => 'coach']);

// Vergelijk Sams projecten vóór en na het toevoegen van Wesley.
$samProjectsBefore = $sam->assignments()->get()->toJson();
(new SecondStudentDemoSeeder())->run();
$wesley = User::where('email', 'student2@example.test')->firstOrFail();
if ($wesley->naam !== 'Wesley Rinsma' || ! Hash::check('Demo12345!', $wesley->password)) {
    throw new RuntimeException('Accountgegevens onjuist.');
}
if ($samProjectsBefore !== $sam->assignments()->get()->toJson()) {
    throw new RuntimeException('Sams gegevens zijn gewijzigd.');
}

// Elke student krijgt alleen de punten van zijn eigen projecten.
$projectPoints = app(ProjectPoints::class);
if (array_sum($projectPoints->forStudent($sam)) !== 20 || array_sum($projectPoints->forStudent($wesley)) !== 100) {
    throw new RuntimeException('Punten zijn niet per student gescheiden.');
}
// Controleer welke gegevens op Wesley's dashboard terechtkomen.
$dashboard = app(DashboardController::class);
$studentData = new ReflectionMethod($dashboard, 'studentData');
$data = $studentData->invoke($dashboard, $wesley);
if ($data['assignments']->count() !== 3 || $data['goals']->count() !== 3 || $data['reflections']->count() !== 1 || $data['feedback']->count() !== 1) {
    throw new RuntimeException('Dashboardgegevens ontbreken of zijn gemengd.');
}
if ($data['assignments']->contains('title', 'Alleen voor Sam')) {
    throw new RuntimeException('Project van andere student gelekt.');
}

// Nogmaals vullen mag geen dubbele projecten, leerdoelen of reflecties opleveren.
(new SecondStudentDemoSeeder())->run();
if ($wesley->assignments()->count() !== 3 || $wesley->learningGoals()->count() !== 3 || $wesley->reflections()->count() !== 1) {
    throw new RuntimeException('Seeder maakt dubbele gegevens.');
}
echo "OK: eigen punten, projecten, leerdoelen, reflecties en feedback; Sam ongewijzigd; opnieuw uitvoeren zonder duplicaten.\n";
