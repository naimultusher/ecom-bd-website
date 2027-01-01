<?php

namespace App\Filament\Resources;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Filament\Resources\OrderResource\Pages;
use App\Models\District;
use App\Models\FraudCheck;
use App\Models\IntegrationSetting;
use App\Models\Order;
use App\Models\Thana;
use App\Services\Couriers\CourierManager;
use App\Services\Fraud\FraudCheckerManager;
use App\Support\PhoneNormalizer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;
    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?string $navigationGroup = 'Orders & Fulfillment';
    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_orders'));
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Order::where('status', OrderStatus::Pending)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Customer & Shipping Info')->schema([
                Forms\Components\TextInput::make('order_number')
                    ->default(fn () => Order::generateOrderNumber())
                    ->required()
                    ->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('customer_name')->required(),
                Forms\Components\TextInput::make('customer_phone')->required()->placeholder('01XXXXXXXXX'),
                Forms\Components\TextInput::make('customer_email')->email(),
                Forms\Components\Select::make('district_id')
                    ->label('District')
                    ->options(District::orderBy('sort_order')->pluck('name', 'id'))
                    ->searchable()
                    ->live(),
                Forms\Components\Select::make('thana_id')
                    ->label('Thana')
                    ->options(fn (Forms\Get $get) => $get('district_id') ? Thana::where('district_id', $get('district_id'))->pluck('name', 'id') : [])
                    ->searchable(),
                Forms\Components\Textarea::make('shipping_address')->required()->columnSpanFull(),
                Forms\Components\Select::make('source')
                    ->options(['web' => 'Website', 'whatsapp' => 'WhatsApp', 'facebook' => 'Facebook', 'phone' => 'Phone', 'manual' => 'Manual'])
                    ->default('manual'),
                Forms\Components\Textarea::make('order_note'),
                Forms\Components\Textarea::make('admin_note'),
            ])->columns(2),

            Forms\Components\Section::make('Order Status & Totals')->schema([
                Forms\Components\Select::make('status')->options(collect(OrderStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()]))->required()->default('pending'),
                Forms\Components\Select::make('payment_method')->options(collect(PaymentMethod::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()]))->required()->default('cod'),
                Forms\Components\Select::make('payment_status')->options(collect(PaymentStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()]))->required()->default('unpaid'),
                Forms\Components\TextInput::make('subtotal')->numeric()->required()->default(0),
                Forms\Components\TextInput::make('discount_amount')->numeric()->default(0),
                Forms\Components\TextInput::make('delivery_charge')->numeric()->default(70),
                Forms\Components\TextInput::make('total_amount')->numeric()->required()->default(0),
                Forms\Components\TextInput::make('paid_amount')->numeric()->default(0),
                Forms\Components\TextInput::make('due_amount')->numeric()->default(0),
            ])->columns(3),

            Forms\Components\Section::make('Courier Details')->schema([
                Forms\Components\TextInput::make('courier_provider')->disabled(),
                Forms\Components\TextInput::make('courier_consignment_id')->disabled(),
                Forms\Components\TextInput::make('courier_tracking_code')->disabled(),
                Forms\Components\TextInput::make('courier_status')->disabled(),
            ])->columns(4),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('order_number')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('customer_name')->searchable(),
                Tables\Columns\TextColumn::make('customer_phone')
                    ->label('Phone (History)')
                    ->searchable(query: function (Builder $query, string $search) {
                        $normalized = PhoneNormalizer::normalize($search) ?? preg_replace('/\D+/', '', $search);
                        $query->where('customer_phone', 'like', "%{$normalized}%")
                            ->orWhere('order_number', 'like', "%{$search}%");
                    })
                    ->description(function (Order $record) {
                        $total = Order::where('customer_phone', $record->customer_phone)->count();
                        $returned = Order::where('customer_phone', $record->customer_phone)->whereIn('status', ['returned', 'cancelled'])->count();
                        $rate = $total > 0 ? round((($total - $returned) / $total) * 100) : 100;

                        return "{$total} orders • {$rate}% success";
                    }),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->color(fn (OrderStatus $state) => $state->color()),
                Tables\Columns\TextColumn::make('payment_status')->badge()
                    ->color(fn (PaymentStatus $state) => match ($state) {
                        PaymentStatus::Paid => 'success',
                        PaymentStatus::PartialPaid => 'warning',
                        PaymentStatus::Failed, PaymentStatus::Cancelled => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('total_amount')->label('Total')->formatStateUsing(fn ($state) => '৳' . number_format((float) $state))->sortable(),
                Tables\Columns\TextColumn::make('due_amount')->label('COD Due')->formatStateUsing(fn ($state) => '৳' . number_format((float) $state)),
                Tables\Columns\TextColumn::make('courier_tracking_code')
                    ->label('Courier')
                    ->formatStateUsing(fn (Order $record) => $record->courier_provider ? strtoupper($record->courier_provider) . ': ' . ($record->courier_tracking_code ?: 'Sent') : '—'),
                Tables\Columns\TextColumn::make('fraud_status')
                    ->label('Fraud Risk')
                    ->getStateUsing(function (Order $record) {
                        $fc = FraudCheck::where('phone', $record->customer_phone)->first();
                        if (! $fc) {
                            return 'Unchecked';
                        }

                        return $fc->badge_label;
                    })
                    ->badge()
                    ->color(function (string $state) {
                        if (str_contains($state, 'FAKE')) {
                            return 'danger';
                        }
                        if (str_contains($state, 'Medium')) {
                            return 'warning';
                        }
                        if (str_contains($state, 'Safe')) {
                            return 'success';
                        }

                        return 'gray';
                    }),
                Tables\Columns\TextColumn::make('created_at')->dateTime('d M, h:i A')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(collect(OrderStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])),
                Tables\Filters\SelectFilter::make('payment_status')->options(collect(PaymentStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])),
                Tables\Filters\SelectFilter::make('payment_method')->options(collect(PaymentMethod::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('check_fraud')
                    ->label('Check Fraud')
                    ->icon('heroicon-o-shield-exclamation')
                    ->color('warning')
                    ->action(function (Order $record, FraudCheckerManager $manager) {
                        $fc = $manager->checkPhone($record->customer_phone);
                        Notification::make()
                            ->title($fc->badge_label)
                            ->body("Via {$fc->provider}: {$fc->total_parcels} total, {$fc->success_parcels} delivered, {$fc->cancel_parcels} cancelled.")
                            ->color($fc->is_fake ? 'danger' : 'success')
                            ->send();
                    }),
                Tables\Actions\Action::make('send_courier')
                    ->label('Send Courier')
                    ->icon('heroicon-o-truck')
                    ->color('primary')
                    ->form([
                        Forms\Components\Select::make('provider')
                            ->label('Select Courier')
                            ->options(fn () => IntegrationSetting::where('group', 'courier')->where('is_enabled', true)->pluck('label', 'key'))
                            ->required(),
                    ])
                    ->action(function (Order $record, array $data, CourierManager $manager) {
                        try {
                            $result = $manager->transferOrder($record, $data['provider']);
                            if ($result['success']) {
                                Notification::make()->title("Transferred! Tracking: {$result['tracking_code']}")->success()->send();
                            } else {
                                Notification::make()->title('Courier Transfer Failed')->body($result['message'] ?? 'Check credentials.')->danger()->send();
                            }
                        } catch (\Throwable $e) {
                            Notification::make()->title('Error')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Tables\Actions\Action::make('print_invoice')
                    ->label('Print Invoice')
                    ->icon('heroicon-o-printer')
                    ->color('primary')
                    ->url(fn (Order $record) => route('admin.invoices.print', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('print_a4')
                    ->label('A4 PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->url(fn (Order $record) => route('admin.invoices.a4', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('print_thermal')
                    ->label('80mm POS')
                    ->icon('heroicon-o-receipt-percent')
                    ->url(fn (Order $record) => route('admin.invoices.thermal', $record))
                    ->openUrlInNewTab(),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('bulk_courier')
                    ->label('Send Selected to Courier')
                    ->icon('heroicon-o-truck')
                    ->color('primary')
                    ->form([
                        Forms\Components\Select::make('provider')
                            ->label('Select Courier')
                            ->options(fn () => IntegrationSetting::where('group', 'courier')->where('is_enabled', true)->pluck('label', 'key'))
                            ->required(),
                    ])
                    ->action(function (Collection $records, array $data, CourierManager $manager) {
                        $ok = 0;
                        $fail = 0;
                        foreach ($records as $order) {
                            try {
                                $res = $manager->transferOrder($order, $data['provider']);
                                $res['success'] ? $ok++ : $fail++;
                            } catch (\Throwable) {
                                $fail++;
                            }
                        }
                        Notification::make()->title("Courier Transfer: {$ok} succeeded, {$fail} failed.")->info()->send();
                    }),
                Tables\Actions\BulkAction::make('bulk_check_fraud')
                    ->label('Check Fraud Risk (Selected)')
                    ->icon('heroicon-o-shield-exclamation')
                    ->color('warning')
                    ->action(function (Collection $records, FraudCheckerManager $manager) {
                        $fake = 0;
                        foreach ($records as $order) {
                            if ($manager->checkPhone($order->customer_phone)->is_fake) {
                                $fake++;
                            }
                        }
                        Notification::make()
                            ->title("Checked {$records->count()} orders: {$fake} flagged as FAKE / High Risk.")
                            ->color($fake > 0 ? 'danger' : 'success')
                            ->send();
                    }),
                Tables\Actions\BulkAction::make('bulk_labels')
                    ->label('Print Bulk Shipping Labels')
                    ->icon('heroicon-o-printer')
                    ->action(fn (Collection $records) => redirect()->to(route('admin.invoices.bulk-labels', ['ids' => $records->pluck('id')->implode(',')]))),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
