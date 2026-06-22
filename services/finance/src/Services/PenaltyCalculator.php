<?php
// services/finance/src/Services/PenaltyCalculator.php

namespace CampRent\Services\Finance;

class PenaltyCalculator
{
    private float $lateFeePerDay;
    private float $depositPercentage;
    private float $insurancePercentage;
    private int   $gracePeriodHours;

    public function __construct()
    {
        $this->lateFeePerDay     = (float) ($_ENV['LATE_FEE_PER_DAY'] ?? 25000);
        $this->depositPercentage = (float) ($_ENV['DEPOSIT_PERCENTAGE'] ?? 30);
        $this->insurancePercentage = (float) ($_ENV['INSURANCE_PERCENTAGE'] ?? 5);
        $this->gracePeriodHours  = (int) ($_ENV['GRACE_PERIOD_HOURS'] ?? 2);
    }

    /**
     * Calculate late return fee
     */
    public function calculateLateFee(string $endDate, ?string $actualReturnDate = null): array
    {
        $returnTime = $actualReturnDate ? strtotime($actualReturnDate) : time();
        $deadline   = strtotime($endDate . ' 23:59:59') + ($this->gracePeriodHours * 3600);

        if ($returnTime <= $deadline) {
            return ['days_late' => 0, 'fee' => 0, 'within_grace' => true];
        }

        $secondsLate = $returnTime - $deadline;
        $daysLate    = (int) ceil($secondsLate / 86400);
        $fee         = $daysLate * $this->lateFeePerDay;

        return [
            'days_late'     => $daysLate,
            'fee'           => $fee,
            'within_grace'  => false,
            'deadline'      => date('Y-m-d H:i:s', $deadline),
            'returned_at'   => date('Y-m-d H:i:s', $returnTime),
        ];
    }

    /**
     * Calculate damage charge based on condition
     */
    public function calculateDamageCharge(float $replacementValue, string $condition, ?string $damageLevel = null): array
    {
        $percentages = [
            'good'     => ['min' => 0,    'max' => 0,    'label' => 'Tidak ada kerusakan'],
            'fair'     => ['min' => 0,    'max' => 0,    'label' => 'Wajar (wear & tear)'],
            'poor'     => ['min' => 10,   'max' => 30,   'label' => 'Rusak Ringan'],
            'damaged'  => ['min' => 50,   'max' => 100,  'label' => 'Rusak Berat'],
            'lost'     => ['min' => 100,  'max' => 100,  'label' => 'Hilang'],
        ];

        $range = $percentages[$condition] ?? $percentages['good'];
        $chargePercent = $range['min'];

        // More granular damage levels
        if ($damageLevel) {
            $chargePercent = match ($damageLevel) {
                'minor'     => 15,
                'moderate'  => 30,
                'severe'    => 70,
                'total_loss'=> 100,
                default     => $range['min'],
            };
        }

        $chargeAmount = $replacementValue * $chargePercent / 100;

        return [
            'condition'       => $condition,
            'damage_level'    => $damageLevel,
            'charge_percent'  => $chargePercent,
            'charge_amount'   => $chargeAmount,
            'replacement_value' => $replacementValue,
            'label'           => $range['label'],
        ];
    }

    /**
     * Calculate deposit refund
     */
    public function calculateDepositRefund(float $depositAmount, float $lateFee, float $damageCharge): array
    {
        $totalDeductions = $lateFee + $damageCharge;
        $refundAmount    = max(0, $depositAmount - $totalDeductions);
        $additionalCharge = max(0, $totalDeductions - $depositAmount);

        return [
            'deposit_held'       => $depositAmount,
            'late_fee'           => $lateFee,
            'damage_charge'      => $damageCharge,
            'total_deductions'   => $totalDeductions,
            'refund_amount'      => $refundAmount,
            'additional_charge'  => $additionalCharge,
            'status'             => $additionalCharge > 0 ? 'customer_owes' : 'full_refund',
        ];
    }

    /**
     * Full calculation for a booking return
     */
    public function processReturn(array $booking, string $conditionIn, ?string $damageLevel = null): array
    {
        // Late fee
        $lateResult = $this->calculateLateFee($booking['end_date']);

        // Damage charge
        $replacementValue = $booking['deposit_amount'] / ($this->depositPercentage / 100);
        $damageResult = $this->calculateDamageCharge($replacementValue, $conditionIn, $damageLevel);

        // Deposit refund
        $refundResult = $this->calculateDepositRefund(
            $booking['deposit_amount'],
            $lateResult['fee'],
            $damageResult['charge_amount']
        );

        return [
            'late_fee'       => $lateResult,
            'damage_charge'  => $damageResult,
            'deposit_refund' => $refundResult,
            'summary' => [
                'total_penalty'  => $lateResult['fee'] + $damageResult['charge_amount'],
                'refund_amount'  => $refundResult['refund_amount'],
                'additional_due' => $refundResult['additional_charge'],
            ]
        ];
    }
}
