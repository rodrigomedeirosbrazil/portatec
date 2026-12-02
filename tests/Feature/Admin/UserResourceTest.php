<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // E-mail já configurado em phpunit.xml (PORTATEC_SUPER_ADMIN_EMAILS).
        $this->actingAs(User::factory()->create(['email' => 'contato@medeirostec.com.br']));
    }

    public function test_editing_a_user_name_without_touching_the_password_keeps_the_old_password(): void
    {
        $user = User::factory()->create(['name' => 'Nome Antigo', 'password' => 'senha-original']);

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->fillForm(['name' => 'Nome Novo'])
            ->call('save')
            ->assertHasNoFormErrors();

        $user->refresh();
        $this->assertSame('Nome Novo', $user->name);
        $this->assertTrue(Hash::check('senha-original', $user->password));
    }

    public function test_editing_a_user_with_a_new_password_replaces_it(): void
    {
        $user = User::factory()->create(['password' => 'senha-original']);

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->fillForm(['password' => 'senha-nova-123'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('senha-nova-123', $user->refresh()->password));
    }

    public function test_creating_a_user_requires_a_password(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Fulano', 'email' => 'fulano@example.com', 'password' => ''])
            ->call('create')
            ->assertHasFormErrors(['password' => 'required']);
    }

    public function test_creating_a_user_stores_a_hashed_password(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Fulano', 'email' => 'fulano@example.com', 'password' => 'senha-segura-1'])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'fulano@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('senha-segura-1', $user->password));
    }

    public function test_email_must_be_unique_but_a_user_can_keep_its_own(): void
    {
        User::factory()->create(['email' => 'ocupado@example.com']);
        $user = User::factory()->create(['email' => 'meu@example.com']);

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Fulano', 'email' => 'ocupado@example.com', 'password' => 'senha-segura-1'])
            ->call('create')
            ->assertHasFormErrors(['email' => 'unique']);

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->fillForm(['name' => 'Outro Nome'])
            ->call('save')
            ->assertHasNoFormErrors();
    }
}
