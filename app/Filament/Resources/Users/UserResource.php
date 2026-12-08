<?php

namespace App\Filament\Resources\Users;

use App\Filament\Concerns\TranslatableResource;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Schemas\UserInfolist;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use App\Services\PortalAccessService;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class UserResource extends Resource
{
    use TranslatableResource;

    protected static ?string $model = User::class;

    protected static string|UnitEnum|null $navigationGroup = 'Kelola Pengguna';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::UserGroup;

    public static function canAccess(): bool
    {
        if (! filament()->auth()->check()) {
            return false;
        }

        if (filament()->getCurrentPanel()?->getId() === PortalAccessService::PANEL_PLANNING_NON_SP) {
            return static::canManageUsers();
        }

        return true;
    }

    /**
     * Memeriksa apakah pengguna saat ini memiliki izin pengelolaan akun (kelola tabel, tambah, ubah, hapus, atau Developer).
     */
    public static function canManageUsers(): bool
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return false;
        }

        return static::canViewAny()
            || static::canCreate()
            || $user->can('Update User')
            || $user->can('Delete User')
            || $user->hasRole('Developer');
    }

    public static function getNavigationLabel(): string
    {
        return __('Daftar Pengguna');
    }

    public static function getModelLabel(): string
    {
        return __('user.user_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Daftar Pengguna');
    }

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 100;

    protected static ?string $slug = 'users';

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return UserInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'view' => ViewUser::route('/{record}'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
