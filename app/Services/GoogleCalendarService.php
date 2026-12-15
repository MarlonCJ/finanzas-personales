<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PlannedEventType;
use App\Models\PlannedExpenseEvent;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class GoogleCalendarService
{
    private const CALENDAR_BASE_URL = 'https://www.googleapis.com/calendar/v3/calendars';

    public function __construct(
        private readonly GoogleOAuthService $oauthService
    ) {}

    /**
     * Crea un evento de gasto planeado (festividad, impuesto, compra) y lo sincroniza en Google Calendar si está conectado.
     *
     * @param  array<string, mixed>  $data
     */
    public function createPlannedEvent(User $user, array $data): PlannedExpenseEvent
    {
        $amount = Money::fromCents(Money::toCents((string) $data['estimated_amount']));
        if (Money::toCents($amount) <= 0) {
            throw new DomainException('El monto estimado debe ser mayor a cero.');
        }

        $eventType = $data['event_type'] instanceof PlannedEventType
            ? $data['event_type']
            : PlannedEventType::from((string) $data['event_type']);

        $event = DB::transaction(function () use ($user, $data, $amount, $eventType): PlannedExpenseEvent {
            return PlannedExpenseEvent::create([
                'user_id' => $user->id,
                'category_id' => isset($data['category_id']) && $data['category_id'] !== '' ? (int) $data['category_id'] : null,
                'account_id' => isset($data['account_id']) && $data['account_id'] !== '' ? (int) $data['account_id'] : null,
                'title' => trim((string) $data['title']),
                'event_type' => $eventType,
                'estimated_amount' => $amount,
                'currency' => $user->default_currency ?: 'COP',
                'event_date' => (string) $data['event_date'],
                'reminder_days_before' => (int) ($data['reminder_days_before'] ?? 3),
                'notes' => isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null,
            ]);
        });

        $integration = $user->googleIntegration;
        if ($integration !== null && $integration->is_connected) {
            $event = $this->syncEventToGoogle($event);
        }

        return $event;
    }

    public function syncEventToGoogle(PlannedExpenseEvent $event): PlannedExpenseEvent
    {
        $event->loadMissing(['user.googleIntegration', 'category', 'account']);
        $integration = $event->user?->googleIntegration;

        if ($integration === null || ! $integration->is_connected) {
            throw new DomainException('Conecta tu cuenta de Google para sincronizar eventos en Google Calendar.');
        }

        $accessToken = $this->oauthService->getValidAccessToken($integration);
        $calendarId = urlencode($integration->calendar_id ?: 'primary');

        $startDate = CarbonImmutable::parse($event->event_date->toDateString());
        $endDate = $startDate->addDay();

        $descriptionLines = [
            'Tipo: '.$event->event_type->label(),
            'Presupuesto estimado: '.Money::format((string) $event->estimated_amount, $event->currency),
        ];
        if ($event->category !== null) {
            $descriptionLines[] = 'Categoría: '.$event->category->full_name;
        }
        if ($event->account !== null) {
            $descriptionLines[] = 'Cuenta prevista: '.$event->account->name;
        }
        if ($event->notes !== null) {
            $descriptionLines[] = 'Notas: '.$event->notes;
        }
        $descriptionLines[] = 'Programado desde '.config('app.name', 'Finanzas Personales');

        $reminderMinutes = max(1, $event->reminder_days_before) * 1440;

        $payload = [
            'summary' => '[Gasto] '.$event->title.' ('.Money::format((string) $event->estimated_amount, $event->currency).')',
            'description' => implode("\n", $descriptionLines),
            'start' => ['date' => $startDate->toDateString()],
            'end' => ['date' => $endDate->toDateString()],
            'reminders' => [
                'useDefault' => false,
                'overrides' => [
                    ['method' => 'popup', 'minutes' => $reminderMinutes],
                    ['method' => 'email', 'minutes' => $reminderMinutes],
                ],
            ],
        ];

        $response = Http::withToken($accessToken)
            ->timeout(15)
            ->post(self::CALENDAR_BASE_URL."/{$calendarId}/events", $payload);

        if (! $response->successful()) {
            throw new DomainException('No se pudo crear el evento en Google Calendar (HTTP '.$response->status().').');
        }

        /** @var array<string, mixed> $created */
        $created = $response->json();

        $event->update([
            'google_event_id' => isset($created['id']) ? (string) $created['id'] : null,
            'google_event_link' => isset($created['htmlLink']) ? (string) $created['htmlLink'] : null,
            'synced_at' => now(),
        ]);

        return $event->refresh();
    }

    public function deletePlannedEvent(PlannedExpenseEvent $event): void
    {
        $event->loadMissing('user.googleIntegration');
        $integration = $event->user?->googleIntegration;

        if ($event->google_event_id !== null && $integration !== null && $integration->is_connected) {
            try {
                $accessToken = $this->oauthService->getValidAccessToken($integration);
                $calendarId = urlencode($integration->calendar_id ?: 'primary');
                $eventId = urlencode($event->google_event_id);

                Http::withToken($accessToken)
                    ->timeout(10)
                    ->delete(self::CALENDAR_BASE_URL."/{$calendarId}/events/{$eventId}");
            } catch (\Throwable) {
                // Eliminar localmente aunque el evento ya no exista en Google Calendar
            }
        }

        $event->delete();
    }
}
