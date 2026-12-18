<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CategoryType;
use App\Enums\CommitmentScheduleType;
use App\Http\Requests\PaymentCommitmentRequest;
use App\Models\PaymentCommitment;
use App\Models\User;
use App\Services\PaymentCommitmentService;
use App\Support\Money;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentCommitmentController extends Controller
{
    public function __construct(
        private readonly PaymentCommitmentService $commitmentService
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $autoExecuted = $this->commitmentService->processDueAutomaticCommitments($user);
        $summary = $this->commitmentService->summaryForUser($user);

        $accounts = $user->accounts()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $expenseCategories = $user->categories()
            ->where('type', CategoryType::Expense->value)
            ->orderBy('name')
            ->get();

        return view('commitments.index', [
            'commitments' => $summary['commitments'],
            'logs' => $summary['logs'],
            'stats' => $summary['stats'],
            'accounts' => $accounts,
            'expenseCategories' => $expenseCategories,
            'scheduleTypes' => CommitmentScheduleType::cases(),
            'defaultCurrency' => $user->default_currency ?: 'COP',
            'autoExecutedNow' => $autoExecuted,
        ]);
    }

    public function store(PaymentCommitmentRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();
        $data['auto_pay'] = $request->boolean('auto_pay');

        try {
            $result = $this->commitmentService->create($user, $data);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $commitment = $result['commitment'];
        $msg = "Compromiso «{$commitment->title}» programado correctamente.";
        if ($result['auto_executed'] > 0) {
            $msg .= " Fynanzia ejecutó automáticamente {$result['auto_executed']} pago(s) vencido(s) y lo descontó de la cuenta configurada.";
        }

        return redirect()
            ->route('commitments.index')
            ->with('status', $msg);
    }

    public function edit(Request $request, PaymentCommitment $paymentCommitment): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($paymentCommitment->user_id === $user->id, 403);

        $accounts = $user->accounts()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $expenseCategories = $user->categories()
            ->where('type', CategoryType::Expense->value)
            ->orderBy('name')
            ->get();

        return view('commitments.edit', [
            'commitment' => $paymentCommitment,
            'accounts' => $accounts,
            'expenseCategories' => $expenseCategories,
            'scheduleTypes' => CommitmentScheduleType::cases(),
        ]);
    }

    public function update(PaymentCommitmentRequest $request, PaymentCommitment $paymentCommitment): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($paymentCommitment->user_id === $user->id, 403);

        $data = $request->validated();
        $data['auto_pay'] = $request->boolean('auto_pay');

        try {
            $this->commitmentService->update($paymentCommitment, $data);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('commitments.index')
            ->with('status', "Compromiso «{$paymentCommitment->title}» actualizado correctamente.");
    }

    public function pay(Request $request, PaymentCommitment $paymentCommitment): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($paymentCommitment->user_id === $user->id, 403);

        try {
            $log = $this->commitmentService->executePayment($paymentCommitment, 'manual');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $amountFmt = Money::format((string) $log->amount, $log->currency ?: 'COP');
        $afterFmt = $log->account_balance_after !== null
            ? Money::format((string) $log->account_balance_after, $log->currency ?: 'COP')
            : '';
        $accName = $paymentCommitment->account?->name ?? 'cuenta configurada';

        return redirect()
            ->route('commitments.index')
            ->with('status', "Pago de «{$paymentCommitment->title}» ({$amountFmt}) descontado de «{$accName}». Saldo actual: {$afterFmt}.");
    }

    public function toggleStatus(Request $request, PaymentCommitment $paymentCommitment): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($paymentCommitment->user_id === $user->id, 403);

        try {
            $updated = $this->commitmentService->toggleStatus($paymentCommitment);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('commitments.index')
            ->with('status', "Compromiso «{$updated->title}» ahora está {$updated->status->label()}.");
    }

    public function toggleAutoPay(Request $request, PaymentCommitment $paymentCommitment): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($paymentCommitment->user_id === $user->id, 403);

        $updated = $this->commitmentService->toggleAutoPay($paymentCommitment);
        $state = $updated->auto_pay ? 'activado' : 'desactivado';

        return redirect()
            ->route('commitments.index')
            ->with('status', "Pago automático {$state} para «{$updated->title}».");
    }

    public function processDue(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $count = $this->commitmentService->processDueAutomaticCommitments($user);

        $msg = $count > 0
            ? "Se ejecutaron {$count} pago(s) automático(s) y se descontaron de sus cuentas configuradas."
            : 'No había pagos automáticos pendientes por ejecutar para hoy.';

        return redirect()
            ->route('commitments.index')
            ->with('status', $msg);
    }

    public function destroy(Request $request, PaymentCommitment $paymentCommitment): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($paymentCommitment->user_id === $user->id, 403);

        $title = $paymentCommitment->title;
        $paymentCommitment->delete();

        return redirect()
            ->route('commitments.index')
            ->with('status', "Compromiso «{$title}» eliminado correctamente.");
    }
}
