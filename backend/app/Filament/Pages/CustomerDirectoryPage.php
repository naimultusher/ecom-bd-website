<?php

namespace App\Filament\Pages;

use App\Jobs\SendBulkSmsCampaignJob;
use App\Models\BlockedContact;
use App\Models\FraudCheck;
use App\Models\Order;
use App\Models\SmsCampaign;
use App\Models\SmsTemplate;
use App\Models\User;
use App\Services\Fraud\FraudCheckerManager;
use App\Services\Sms\SmsManager;
use App\Support\PhoneNormalizer;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class CustomerDirectoryPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationGroup = 'Customers & Fraud';
    protected static ?string $navigationLabel = 'All Customers (Orders + Signups)';
    protected static ?string $title = 'Customers Directory (Orders & Sign-Ups)';
    protected static ?int $navigationSort = 1;
    protected static string $view = 'filament.pages.customer-directory-page';

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_customers'));
    }

    public string $search = '';
    public string $sourceFilter = 'all'; // all | registered | guest | both | repeat
    public array $selectedPhones = [];
    public string $smsMessage = '';
    public bool $showSmsModal = false;
    public ?string $singleTargetPhone = null;
    public ?string $singleTargetName = null;

    public function getCustomersProperty(): Collection
    {
        $map = [];

        // 1. Pull all signed-up non-admin users
        $users = User::where('is_admin', false)->latest()->get();
        foreach ($users as $u) {
            $phone = PhoneNormalizer::normalize($u->phone) ?? '';
            $key = $phone !== '' ? $phone : 'email:' . strtolower($u->email);
            $map[$key] = [
                'key' => $key,
                'name' => $u->name,
                'phone' => $phone,
                'email' => $u->email,
                'district' => '—',
                'is_registered' => true,
                'is_guest_order' => false,
                'orders_count' => 0,
                'returned_count' => 0,
                'total_spent' => 0.0,
                'last_activity' => $u->created_at?->toDateTimeString(),
                'is_blocked' => (bool) $u->is_blocked,
            ];
        }

        // 2. Merge all orders (guest + registered) grouped by normalized phone
        $orders = Order::latest()->get();
        foreach ($orders as $o) {
            $phone = PhoneNormalizer::normalize($o->customer_phone) ?? '';
            if ($phone === '') {
                continue;
            }

            if (! isset($map[$phone])) {
                $map[$phone] = [
                    'key' => $phone,
                    'name' => $o->customer_name,
                    'phone' => $phone,
                    'email' => $o->customer_email,
                    'district' => $o->district_name ?: '—',
                    'is_registered' => false,
                    'is_guest_order' => true,
                    'orders_count' => 0,
                    'returned_count' => 0,
                    'total_spent' => 0.0,
                    'last_activity' => $o->created_at?->toDateTimeString(),
                    'is_blocked' => false,
                ];
            } else {
                $map[$phone]['is_guest_order'] = true;
                if ($map[$phone]['district'] === '—' && $o->district_name) {
                    $map[$phone]['district'] = $o->district_name;
                }
                if (empty($map[$phone]['email']) && $o->customer_email) {
                    $map[$phone]['email'] = $o->customer_email;
                }
            }

            $map[$phone]['orders_count']++;
            if (in_array($o->status->value, ['returned', 'cancelled'], true)) {
                $map[$phone]['returned_count']++;
            } else {
                $map[$phone]['total_spent'] += (float) $o->total_amount;
            }

            if (! $map[$phone]['last_activity'] || $o->created_at?->toDateTimeString() > $map[$phone]['last_activity']) {
                $map[$phone]['last_activity'] = $o->created_at?->toDateTimeString();
            }
        }

        // 3. Apply blocklist & fraud check flags
        $blockedPhones = BlockedContact::where('type', 'phone')->where('is_active', true)->pluck('value')->all();
        $fraudChecks = FraudCheck::all()->keyBy('phone');
        foreach ($map as &$row) {
            if ($row['phone'] !== '' && in_array($row['phone'], $blockedPhones, true)) {
                $row['is_blocked'] = true;
            }
            $fc = $row['phone'] !== '' ? $fraudChecks->get($row['phone']) : null;
            $row['fraud_label'] = $fc ? $fc->badge_label : 'Unchecked';
            $row['fraud_is_fake'] = (bool) ($fc?->is_fake ?? false);
            $row['fraud_risk'] = $fc?->risk_level ?? 'unknown';
            $row['source'] = ($row['is_registered'] && $row['orders_count'] > 0)
                ? 'both'
                : ($row['is_registered'] ? 'registered' : 'guest');
            $total = $row['orders_count'];
            $row['success_rate'] = $total > 0 ? (int) round((($total - $row['returned_count']) / $total) * 100) : 100;
        }
        unset($row);

        $collection = collect(array_values($map))->sortByDesc('last_activity')->values();

        // Filter by source
        if ($this->sourceFilter === 'registered') {
            $collection = $collection->where('is_registered', true)->values();
        } elseif ($this->sourceFilter === 'guest') {
            $collection = $collection->where('source', 'guest')->values();
        } elseif ($this->sourceFilter === 'both') {
            $collection = $collection->where('source', 'both')->values();
        } elseif ($this->sourceFilter === 'repeat') {
            $collection = $collection->filter(fn ($c) => $c['orders_count'] >= 2)->values();
        } elseif ($this->sourceFilter === 'fake') {
            $collection = $collection->filter(fn ($c) => $c['fraud_is_fake'] || $c['fraud_risk'] === 'high')->values();
        }

        // Search filter
        $term = mb_strtolower(trim($this->search));
        if ($term !== '') {
            $digits = PhoneNormalizer::normalize($term) ?? preg_replace('/\D+/', '', $term);
            $collection = $collection->filter(function ($c) use ($term, $digits) {
                return str_contains(mb_strtolower($c['name'] ?? ''), $term)
                    || str_contains(mb_strtolower($c['email'] ?? ''), $term)
                    || str_contains(mb_strtolower($c['district'] ?? ''), $term)
                    || ($digits !== '' && str_contains($c['phone'], $digits));
            })->values();
        }

        return $collection;
    }

    public function getStatsProperty(): array
    {
        $all = $this->getCustomersProperty();

        return [
            'total' => $all->count(),
            'with_phone' => $all->filter(fn ($c) => $c['phone'] !== '')->count(),
            'registered' => $all->where('is_registered', true)->count(),
            'guests' => $all->where('source', 'guest')->count(),
            'total_revenue' => (float) $all->sum('total_spent'),
        ];
    }

    public function getTemplatesProperty(): Collection
    {
        return SmsTemplate::where('is_active', true)->orderBy('category')->get();
    }

    public function selectAllFiltered(): void
    {
        $this->selectedPhones = $this->customers
            ->pluck('phone')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function clearSelection(): void
    {
        $this->selectedPhones = [];
    }

    public function applyTemplate(string $body): void
    {
        $this->smsMessage = $body;
    }

    public function openSingleSms(string $phone, string $name): void
    {
        $this->singleTargetPhone = $phone;
        $this->singleTargetName = $name;
        $this->showSmsModal = true;
    }

    public function openBulkSms(): void
    {
        if (empty($this->selectedPhones)) {
            $this->selectAllFiltered();
        }
        $this->singleTargetPhone = null;
        $this->singleTargetName = null;
        $this->showSmsModal = true;
    }

    public function sendSmsNow(SmsManager $smsManager): void
    {
        $msg = trim($this->smsMessage);
        if ($msg === '') {
            Notification::make()->title('Please enter an SMS message.')->danger()->send();
            return;
        }

        if ($this->singleTargetPhone) {
            $personalized = str_replace('{customer_name}', $this->singleTargetName ?: 'Customer', $msg);
            $log = $smsManager->send($this->singleTargetPhone, $personalized);

            $this->showSmsModal = false;
            $this->smsMessage = '';

            if ($log->status === 'sent') {
                Notification::make()->title("SMS sent to {$this->singleTargetPhone}!")->success()->send();
            } else {
                Notification::make()
                    ->title('SMS Logged (Gateway Not Active)')
                    ->body($log->provider_response ?: 'Enable a Bangladeshi SMS gateway in Integration Hub.')
                    ->warning()
                    ->send();
            }
            return;
        }

        $phones = collect($this->selectedPhones)->filter()->unique()->values();
        if ($phones->isEmpty()) {
            Notification::make()->title('No valid phone numbers selected.')->danger()->send();
            return;
        }

        $campaign = SmsCampaign::create([
            'title' => 'Customer Broadcast (' . $phones->count() . ' recipients)',
            'audience' => 'selected',
            'message' => $msg,
            'total_recipients' => $phones->count(),
            'status' => 'queued',
            'created_by' => auth()->id(),
        ]);

        SendBulkSmsCampaignJob::dispatch($campaign, $phones->all());

        $this->showSmsModal = false;
        $this->smsMessage = '';
        $this->selectedPhones = [];

        Notification::make()
            ->title("Bulk SMS queued for {$phones->count()} customers!")
            ->body('View delivery status under Marketing & Comms → SMS Logs.')
            ->success()
            ->send();
    }

    public function checkCustomerFraud(string $phone, FraudCheckerManager $manager): void
    {
        $fc = $manager->checkPhone($phone);
        Notification::make()
            ->title($fc->badge_label)
            ->body("Checked via {$fc->provider}: {$fc->total_parcels} total, {$fc->success_parcels} delivered, {$fc->cancel_parcels} cancelled.")
            ->color($fc->is_fake ? 'danger' : 'success')
            ->send();
    }

    public function toggleBlock(string $phone): void
    {
        $existing = BlockedContact::where('type', 'phone')->where('value', $phone)->first();
        if ($existing) {
            $existing->update(['is_active' => ! $existing->is_active]);
            Notification::make()
                ->title($existing->is_active ? "Blocked {$phone}" : "Unblocked {$phone}")
                ->info()
                ->send();
        } else {
            BlockedContact::create([
                'type' => 'phone',
                'value' => $phone,
                'reason' => 'Blocked from Customers Directory',
                'blocked_by' => auth()->id(),
                'is_active' => true,
            ]);
            Notification::make()->title("Blocked {$phone}")->warning()->send();
        }
    }
}
