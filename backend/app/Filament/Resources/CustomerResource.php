<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerResource\Pages;
use App\Models\BlockedContact;
use App\Models\FraudCheck;
use App\Models\User;
use App\Services\Fraud\FraudCheckerManager;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;

class CustomerResource extends Resource
{
    protected static ?string $model = User::class;
    protected static ?string $navigationIcon = 'heroicon-o-user-circle';
    protected static ?string $navigationGroup = 'Customers & Fraud';
    protected static ?string $navigationLabel = 'Signed-Up Customers';
    protected static ?string $modelLabel = 'Customer';
    protected static ?string $slug = 'signed-up-customers';
    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_customers'));
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('is_admin', false);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Customer Account Information')->schema([
                Forms\Components\TextInput::make('name')->required()->maxLength(120),
                Forms\Components\TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('phone')->label('Mobile Number (BD)')->placeholder('01XXXXXXXXX')->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('password')
                    ->password()
                    ->revealable()
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? Hash::make($state) : null)
                    ->dehydrated(fn ($state) => filled($state))
                    ->required(fn (string $operation) => $operation === 'create')
                    ->helperText('Leave blank while editing to keep the current password.'),
                Forms\Components\Toggle::make('is_blocked')->label('Block Customer Account & Phone')->live(),
                Forms\Components\TextInput::make('blocked_reason')
                    ->label('Reason for Blocking')
                    ->visible(fn (Forms\Get $get) => (bool) $get('is_blocked'))
                    ->placeholder('e.g., Fake orders / repeated refusal'),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('phone')->searchable()->copyable()->placeholder('—'),
                Tables\Columns\TextColumn::make('email')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('orders_count')->counts('orders')->label('Orders')->badge(),
                Tables\Columns\TextColumn::make('fraud_status')
                    ->label('Fraud Risk')
                    ->getStateUsing(function (User $record) {
                        if (! $record->phone) {
                            return 'No Phone';
                        }
                        $fc = FraudCheck::where('phone', $record->phone)->first();

                        return $fc ? $fc->badge_label : 'Unchecked';
                    })
                    ->badge()
                    ->color(fn (string $state) => str_contains($state, 'FAKE') ? 'danger' : (str_contains($state, 'Medium') ? 'warning' : (str_contains($state, 'Safe') ? 'success' : 'gray'))),
                Tables\Columns\IconColumn::make('is_blocked')->boolean()->trueIcon('heroicon-o-no-symbol')->falseIcon('heroicon-o-check-circle')->trueColor('danger')->falseColor('success')->label('Blocked'),
                Tables\Columns\TextColumn::make('last_ip')->label('Last IP')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')->label('Signed Up')->dateTime('d M Y, h:i A')->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_blocked')->label('Blocked Status'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('check_fraud')
                    ->label('Check Fraud')
                    ->icon('heroicon-o-shield-exclamation')
                    ->color('warning')
                    ->visible(fn (User $record) => ! empty($record->phone))
                    ->action(function (User $record, FraudCheckerManager $manager) {
                        $fc = $manager->checkPhone($record->phone);
                        Notification::make()
                            ->title($fc->badge_label)
                            ->body("Via {$fc->provider}: {$fc->total_parcels} total, {$fc->success_parcels} delivered, {$fc->cancel_parcels} cancelled.")
                            ->color($fc->is_fake ? 'danger' : 'success')
                            ->send();
                    }),
                Tables\Actions\Action::make('toggle_block')
                    ->label(fn (User $record) => $record->is_blocked ? 'Unblock' : 'Block')
                    ->icon(fn (User $record) => $record->is_blocked ? 'heroicon-o-check-circle' : 'heroicon-o-no-symbol')
                    ->color(fn (User $record) => $record->is_blocked ? 'success' : 'danger')
                    ->requiresConfirmation()
                    ->form(fn (User $record) => $record->is_blocked ? [] : [
                        Forms\Components\TextInput::make('reason')->label('Block Reason')->default('Blocked by Admin'),
                    ])
                    ->action(function (User $record, array $data) {
                        $nextBlocked = ! $record->is_blocked;
                        $record->update([
                            'is_blocked' => $nextBlocked,
                            'blocked_reason' => $nextBlocked ? ($data['reason'] ?? 'Blocked by Admin') : null,
                        ]);

                        if ($record->phone) {
                            if ($nextBlocked) {
                                BlockedContact::updateOrCreate(
                                    ['type' => 'phone', 'value' => $record->phone],
                                    ['reason' => $data['reason'] ?? 'Customer account blocked', 'blocked_by' => auth()->id(), 'is_active' => true]
                                );
                            } else {
                                BlockedContact::where('type', 'phone')->where('value', $record->phone)->update(['is_active' => false]);
                            }
                        }

                        Notification::make()
                            ->title($nextBlocked ? "{$record->name} has been blocked." : "{$record->name} has been unblocked.")
                            ->info()
                            ->send();
                    }),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomers::route('/'),
            'create' => Pages\CreateCustomer::route('/create'),
            'edit' => Pages\EditCustomer::route('/{record}/edit'),
        ];
    }
}
