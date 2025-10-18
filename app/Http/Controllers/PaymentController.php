<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PaymentMethod;
use App\Models\PaymentTransaction;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    public function index()
    {
        $paymentMethods = PaymentMethod::active()->ordered()->get();
        $recentTransactions = PaymentTransaction::with(['sale', 'paymentMethod', 'processedBy'])
            ->latest()
            ->take(20)
            ->get();

        $stats = [
            'total_transactions_today' => PaymentTransaction::whereDate('created_at', today())->count(),
            'total_amount_today' => PaymentTransaction::whereDate('created_at', today())->completed()->sum('amount'),
            'failed_transactions_today' => PaymentTransaction::whereDate('created_at', today())->failed()->count(),
            'pending_transactions' => PaymentTransaction::pending()->count()
        ];

        return view('payments.index', compact('paymentMethods', 'recentTransactions', 'stats'));
    }

    public function processPayment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'sale_id' => 'required|exists:sales,id',
            'payments' => 'required|array|min:1',
            'payments.*.payment_method_id' => 'required|exists:payment_methods,id',
            'payments.*.amount' => 'required|numeric|min:0.01',
            'payments.*.reference_number' => 'nullable|string|max:255',
            'payments.*.notes' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $sale = Sale::findOrFail($request->sale_id);
            $totalPaymentAmount = collect($request->payments)->sum('amount');
            
            // Validate total payment amount doesn't exceed remaining balance
            $remainingBalance = $sale->getRemainingBalance();
            if ($totalPaymentAmount > $remainingBalance) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment amount exceeds remaining balance',
                    'remaining_balance' => $remainingBalance
                ], 400);
            }

            $transactions = [];
            foreach ($request->payments as $paymentData) {
                $paymentMethod = PaymentMethod::findOrFail($paymentData['payment_method_id']);
                $processingFee = $paymentMethod->calculateProcessingFee($paymentData['amount']);

                $transaction = PaymentTransaction::create([
                    'sale_id' => $sale->id,
                    'payment_method_id' => $paymentMethod->id,
                    'amount' => $paymentData['amount'],
                    'processing_fee' => $processingFee,
                    'reference_number' => $paymentData['reference_number'] ?? null,
                    'notes' => $paymentData['notes'] ?? null,
                    'status' => 'pending',
                    'processed_by' => auth()->id()
                ]);

                // Process payment based on method type
                $this->processPaymentByType($transaction, $paymentMethod, $paymentData);
                
                $transactions[] = $transaction->fresh();
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Payment processed successfully',
                'transactions' => $transactions,
                'sale' => $sale->fresh(),
                'remaining_balance' => $sale->getRemainingBalance()
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Payment processing failed: ' . $e->getMessage()
            ], 500);
        }
    }

    private function processPaymentByType(PaymentTransaction $transaction, PaymentMethod $paymentMethod, array $paymentData)
    {
        switch ($paymentMethod->type) {
            case 'cash':
                // Cash payments are immediately completed
                $transaction->markAsCompleted();
                break;
                
            case 'card':
                // Simulate card processing
                if ($this->processCardPayment($transaction, $paymentData)) {
                    $transaction->markAsCompleted();
                } else {
                    $transaction->markAsFailed('Card processing failed');
                }
                break;
                
            case 'digital_wallet':
                // Simulate digital wallet processing
                if ($this->processDigitalWalletPayment($transaction, $paymentMethod, $paymentData)) {
                    $transaction->markAsCompleted();
                } else {
                    $transaction->markAsFailed('Digital wallet processing failed');
                }
                break;
                
            case 'bank_transfer':
                // Bank transfers remain pending until confirmed
                $transaction->update(['status' => 'pending']);
                break;
                
            default:
                $transaction->markAsCompleted();
        }
    }

    private function processCardPayment(PaymentTransaction $transaction, array $paymentData)
    {
        // Simulate card processing logic
        // In a real implementation, this would integrate with a payment gateway
        
        // Generate a mock transaction ID
        $gatewayTransactionId = 'TXN_' . time() . '_' . rand(1000, 9999);
        
        $transaction->update([
            'gateway_transaction_id' => $gatewayTransactionId,
            'gateway_response' => [
                'status' => 'approved',
                'authorization_code' => 'AUTH_' . rand(100000, 999999),
                'last_four' => substr($paymentData['reference_number'] ?? '1234', -4),
                'card_type' => 'visa'
            ]
        ]);
        
        return true; // Simulate successful processing
    }

    private function processDigitalWalletPayment(PaymentTransaction $transaction, PaymentMethod $paymentMethod, array $paymentData)
    {
        // Simulate digital wallet processing
        $gatewayTransactionId = strtoupper($paymentMethod->name) . '_' . time() . '_' . rand(1000, 9999);
        
        $transaction->update([
            'gateway_transaction_id' => $gatewayTransactionId,
            'gateway_response' => [
                'status' => 'completed',
                'wallet_type' => $paymentMethod->name,
                'transaction_id' => $gatewayTransactionId
            ]
        ]);
        
        return true; // Simulate successful processing
    }

    public function getPaymentMethods()
    {
        $paymentMethods = PaymentMethod::active()->ordered()->get();
        
        return response()->json([
            'success' => true,
            'payment_methods' => $paymentMethods
        ]);
    }

    public function getSalePayments($saleId)
    {
        $sale = Sale::with(['paymentTransactions.paymentMethod', 'paymentTransactions.processedBy'])
            ->findOrFail($saleId);

        return response()->json([
            'success' => true,
            'sale' => $sale,
            'payments' => $sale->paymentTransactions,
            'payment_summary' => $sale->getPaymentSummary(),
            'remaining_balance' => $sale->getRemainingBalance(),
            'is_fully_paid' => $sale->isFullyPaid()
        ]);
    }

    public function refundPayment(Request $request, $transactionId)
    {
        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|max:500',
            'amount' => 'nullable|numeric|min:0.01'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $transaction = PaymentTransaction::findOrFail($transactionId);
            
            if (!$transaction->isCompleted()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Only completed transactions can be refunded'
                ], 400);
            }

            $refundAmount = $request->amount ?? $transaction->amount;
            
            if ($refundAmount > $transaction->amount) {
                return response()->json([
                    'success' => false,
                    'message' => 'Refund amount cannot exceed original transaction amount'
                ], 400);
            }

            // Process refund based on payment method
            $this->processRefund($transaction, $refundAmount, $request->reason);

            return response()->json([
                'success' => true,
                'message' => 'Refund processed successfully',
                'transaction' => $transaction->fresh()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Refund processing failed: ' . $e->getMessage()
            ], 500);
        }
    }

    private function processRefund(PaymentTransaction $transaction, $amount, $reason)
    {
        // In a real implementation, this would process the refund through the payment gateway
        $transaction->markAsRefunded($reason);
        
        // Update gateway response with refund information
        $gatewayResponse = $transaction->gateway_response ?? [];
        $gatewayResponse['refund'] = [
            'amount' => $amount,
            'reason' => $reason,
            'refund_id' => 'REF_' . time() . '_' . rand(1000, 9999),
            'processed_at' => now()->toISOString()
        ];
        
        $transaction->update(['gateway_response' => $gatewayResponse]);
    }
}
