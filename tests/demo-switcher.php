<?php

use App\Http\Controllers\DemoAccountController;
use App\Models\User;
use Database\Seeders\DemoAdminSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
// Bewaar de testaccounts en de sessie alleen in het geheugen.
config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array', 'demo.account_switcher' => true]);
Illuminate\Support\Facades\DB::purge('sqlite');
Illuminate\Support\Facades\Artisan::call('migrate',['--database' => 'sqlite', '--force' => true]);
$app->instance('env', 'local');
$student = User::create(['naam' => 'Student', 'email' => 'student@example.test', 'rol' => 'student', 'password' => 'Test12345!']);
$coach = User::create(['naam' => 'Coach', 'email' => 'coach@example.test', 'rol' => 'coach', 'password' => 'Test12345!']);
$session = app('session')->driver();
$session->start();
Auth::login($student);
$request = Request::create('/demo/account-wisselen', 'POST',['role' => 'coach']);
$request->setLaravelSession($session);
$request->setUserResolver(fn () => Auth::user());
$controller = new DemoAccountController();

// Bij het wisselen naar de coach moeten ook het sessienummer en het beveiligingstoken veranderen.
$previousSession = $session->getId();
$previousToken = $session->token();
$response = $controller->switchAccount($request);
if (Auth::id() !== $coach->id || $previousSession === $session->getId() || $previousToken === $session->token()) {
    throw new RuntimeException('Accountwisseling moet een nieuwe sessie en CSRF-token gebruiken.');
}
if ($response->getTargetUrl() !== route('home')) {
    throw new RuntimeException('Verkeerde doelpagina.');
}

// De tweede student heeft een eigen accountkeuze.
$wesley = User::create(['naam' => 'Wesley Rinsma', 'email' => 'student2@example.test', 'rol' => 'student', 'password' => 'Demo12345!']);
$request->merge(['role' => 'student2']);
$controller->switchAccount($request);
if (Auth::id() !== $wesley->id) {
    throw new RuntimeException('Tweede student is geen aparte accountkeuze.');
}

// Nogmaals demoaccounts aanmaken moet het bestaande beheerderswachtwoord behouden.
$adminSeeder = new DemoAdminSeeder();
$adminSeeder->run();
$admin = User::where('email', config('demo.accounts.beheerder.email'))->firstOrFail();
$adminSeeder->run();
if ($admin->password !== $admin->fresh()->password) {
    throw new RuntimeException('De seeder heeft een bestaand account gewijzigd.');
}
$request->merge(['role' => 'beheerder']);
$controller->switchAccount($request);
if (Auth::id() !== $admin->id || ! $admin->canUseRole('beheerder')) {
    throw new RuntimeException('Het demobeheeraccount kan niet worden gebruikt.');
}

// Buiten de lokale omgeving en bij een uitgeschakelde wisselaar hoort dezelfde 404.
foreach ([['production', true], ['testing', true], ['local', false]] as [$environment, $enabled]) {
    $app->instance('env', $environment);
    config(['demo.account_switcher' => $enabled]);
    try {
        $controller->switchAccount($request);
        throw new RuntimeException('Accountwisseling had geblokkeerd moeten worden.');
    } catch (HttpException $error) {
        if ($error->getStatusCode() !== 404) {
            throw $error;
        }
    }
}

// Ook lokaal mag je alleen een bekende accountkeuze gebruiken.
config(['demo.account_switcher' => true]);
$request->merge(['role' => 'willekeurig-account']);
try {
    $controller->switchAccount($request);
    throw new RuntimeException('Onbekende accountkeuze moet worden geweigerd.');
} catch (ValidationException) {
    // De onbekende keuze is afgewezen.
}
echo "OK: account wisselen, sessievernieuwing, allowlist en uitschakeling buiten local.\n";
