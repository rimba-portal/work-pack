<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\Facades\Filament;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Schema;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Rimba\MediaLibrary\Filament\Resources\MediaResource;
use Rimba\MediaLibrary\MediaLibraryServiceProvider;
use Rimba\WorkPack\WorkPackServiceProvider;
use Spatie\Permission\PermissionServiceProvider;
use Spatie\Permission\Traits\HasRoles;

#[Unguarded]
#[Table(name: 'users')]
#[WithoutTimestamps]
class TestUser extends Authenticatable
{
    use HasRoles;
}

class TestPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->default()->id('test')->path('test')->discoverResources(
            in: __DIR__.'/../src/Http/UI/Team/Resources',
            for: 'Rimba\\WorkPack\\Http\\UI\\Team\\Resources',
        )->resources([MediaResource::class]);
    }
}

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            BladeIconsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            SupportServiceProvider::class,
            ActionsServiceProvider::class,
            SchemasServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            NotificationsServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            FilamentServiceProvider::class,
            PermissionServiceProvider::class,
            MediaLibraryServiceProvider::class,
            WorkPackServiceProvider::class,
            TestPanelProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true]);
        $app['config']->set('auth.providers.users.model', TestUser::class);
    }

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('test'));
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });
        $permissionPath = dirname((new \ReflectionClass(PermissionServiceProvider::class))->getFileName(), 2);
        (require $permissionPath.'/database/migrations/create_permission_tables.php.stub')->up();
        $migrator = app('migrator');
        $migrator->getRepository()->createRepository();
        $mediaPath = dirname((new \ReflectionClass(MediaLibraryServiceProvider::class))->getFileName(), 2);
        $migrator->run($mediaPath.'/database/migrations');
        $migrator->run(__DIR__.'/../database/migrations');
    }
}
