<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WishlistResource\Pages;
use App\Models\Wishlist;
use App\Services\Sms\SmsManager;
use App\Support\PhoneNormalizer;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class WishlistResource extends Resource
{
    protected static ?string $model = Wishlist::class;
    protected static ?string $navigationIcon = 'heroicon-o-heart';
    protected static ?string $navigationGroup = 'Customers & Fraud';
    protected static ?string $navigationLabel = 'Wishlist Leads';
    protected static ?string $modelLabel = 'Wishlist Lead';
    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_customers'));
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Wishlist::where('is_contacted', false)->whereNotNull('customer_phone')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\ImageColumn::make('product.thumbnail')->label('Img')->disk('public')->square(),
                Tables\Columns\TextColumn::make('product.name')->label('Product')->searchable()->weight('bold')->limit(30),
                Tables\Columns\TextColumn::make('product.effective_price')
                    ->label('Price')
                    ->formatStateUsing(fn ($state) => '৳' . number_format((float) $state)),
                Tables\Columns\TextColumn::make('customer_name')
                    ->label('Customer')
                    ->searchable()
                    ->placeholder('Guest (no name yet)'),
                Tables\Columns\TextColumn::make('customer_phone')
                    ->label('Phone')
                    ->searchable()
                    ->copyable()
                    ->placeholder('No phone yet'),
                Tables\Columns\IconColumn::make('is_contacted')
                    ->boolean()
                    ->label('Contacted')
                    ->trueColor('success')
                    ->falseColor('warning'),
                Tables\Columns\TextColumn::make('created_at')->label('Added')->since()->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_contacted')->label('Contacted'),
                Tables\Filters\Filter::make('has_phone')
                    ->label('Has Phone Number')
                    ->query(fn ($query) => $query->whereNotNull('customer_phone')),
                Tables\Filters\SelectFilter::make('product_id')->relationship('product', 'name')->searchable(),
            ])
            ->actions([
                Tables\Actions\Action::make('call')
                    ->label('Call')
                    ->icon('heroicon-o-phone')
                    ->color('gray')
                    ->visible(fn (Wishlist $r) => ! empty($r->customer_phone))
                    ->url(fn (Wishlist $r) => "tel:{$r->customer_phone}"),
                Tables\Actions\Action::make('whatsapp')
                    ->label('WhatsApp')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->visible(fn (Wishlist $r) => ! empty($r->customer_phone))
                    ->url(function (Wishlist $r) {
                        $intl = PhoneNormalizer::toInternational($r->customer_phone) ?? $r->customer_phone;
                        $name = $r->customer_name ?: 'there';
                        $prod = $r->product?->name ?? 'your wishlisted product';
                        $price = $r->product ? '৳' . number_format($r->product->effective_price) : '';
                        $text = "Assalamu Alaikum {$name}! We noticed you saved *{$prod}* ({$price}) to your wishlist. Let us know if you have any questions or would like a special offer!";

                        return "https://wa.me/{$intl}?text=" . urlencode($text);
                    })
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('send_sms')
                    ->label('SMS')
                    ->icon('heroicon-o-device-phone-mobile')
                    ->color('primary')
                    ->visible(fn (Wishlist $r) => ! empty($r->customer_phone))
                    ->form(fn (Wishlist $r) => [
                        Forms\Components\Textarea::make('message')
                            ->label('SMS Message')
                            ->required()
                            ->rows(3)
                            ->default('Dear ' . ($r->customer_name ?: 'Customer') . ', ' . ($r->product?->name ?? 'your wishlisted product') . ' is in stock at TechHaat BD! Need help ordering? Call 09678-001122.'),
                    ])
                    ->action(function (Wishlist $record, array $data, SmsManager $smsManager) {
                        $log = $smsManager->send($record->customer_phone, $data['message']);
                        $record->update(['is_contacted' => true, 'contacted_at' => now()]);
                        if ($log->status === 'sent') {
                            Notification::make()->title("SMS sent to {$record->customer_phone}!")->success()->send();
                        } else {
                            Notification::make()->title('SMS logged (check gateway in Integration Hub)')->warning()->send();
                        }
                    }),
                Tables\Actions\Action::make('mark_contacted')
                    ->label(fn (Wishlist $r) => $r->is_contacted ? 'Unmark' : 'Done')
                    ->icon('heroicon-o-check-circle')
                    ->color('info')
                    ->action(function (Wishlist $record) {
                        $next = ! $record->is_contacted;
                        $record->update(['is_contacted' => $next, 'contacted_at' => $next ? now() : null]);
                    }),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageWishlists::route('/')];
    }
}
