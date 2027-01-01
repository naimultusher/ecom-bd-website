<?php

namespace App\Filament\Resources;

use App\Enums\InquiryStatus;
use App\Enums\InquiryType;
use App\Filament\Resources\InquiryResource\Pages;
use App\Models\Inquiry;
use App\Support\PhoneNormalizer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class InquiryResource extends Resource
{
    protected static ?string $model = Inquiry::class;
    protected static ?string $navigationIcon = 'heroicon-o-inbox-arrow-down';
    protected static ?string $navigationGroup = 'Content & CMS';
    protected static ?string $navigationLabel = 'Customer Inquiries';
    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_inquiries'));
    }

    public static function getNavigationBadge(): ?string
    {
        $unread = Inquiry::where('is_read', false)->count();

        return $unread > 0 ? (string) $unread : null;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('type')->options(collect(InquiryType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()]))->disabled(),
            Forms\Components\Select::make('status')->options(collect(InquiryStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()]))->required(),
            Forms\Components\TextInput::make('name')->disabled(),
            Forms\Components\TextInput::make('phone')->disabled(),
            Forms\Components\TextInput::make('email')->disabled(),
            Forms\Components\TextInput::make('order_number')->disabled(),
            Forms\Components\Textarea::make('message')->disabled()->columnSpanFull(),
            Forms\Components\Textarea::make('admin_note')->label('Internal Admin Note')->columnSpanFull(),
            Forms\Components\Toggle::make('is_read')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\IconColumn::make('is_read')->boolean()->label('Read'),
                Tables\Columns\TextColumn::make('type')->badge(),
                Tables\Columns\TextColumn::make('name')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('phone')->searchable(),
                Tables\Columns\TextColumn::make('subject')->limit(30),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->color(fn (InquiryStatus $state) => match ($state) {
                        InquiryStatus::Resolved => 'success',
                        InquiryStatus::InProgress => 'info',
                        default => 'warning',
                    }),
                Tables\Columns\TextColumn::make('created_at')->since(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')->options(collect(InquiryType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])),
                Tables\Filters\SelectFilter::make('status')->options(collect(InquiryStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('call')->label('Call')->icon('heroicon-o-phone')->url(fn (Inquiry $r) => "tel:{$r->phone}"),
                Tables\Actions\Action::make('whatsapp')->label('WhatsApp')->icon('heroicon-o-chat-bubble-left-right')->color('success')
                    ->url(fn (Inquiry $r) => 'https://wa.me/' . PhoneNormalizer::toInternational($r->phone))
                    ->openUrlInNewTab(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInquiries::route('/'),
            'edit' => Pages\EditInquiry::route('/{record}/edit'),
        ];
    }
}
