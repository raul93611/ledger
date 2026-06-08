<?php
// ============================================================
// MyFinance — pure validation helpers for the investments API.
//
// Kept in its own file (no session / DB / header side effects) so the
// rules can be unit-tested directly, without booting the API stack.
// ============================================================

/**
 * Validate and normalize an investment "add" amount for a record type.
 *
 * Returns ['amount' => float] on success, or ['error' => string] on failure.
 *
 * Rules:
 *   - amount must be numeric and non-zero
 *   - entry:     may be negative — a negative entry records a capital withdrawal
 *   - valuation: must be positive — a total portfolio value can't be <= 0
 *
 * @param mixed  $rawAmount raw input (string/number) as received from the client
 * @param string $type      'entry' or 'valuation' (assumed already validated)
 */
function validateInvestmentAmount($rawAmount, string $type): array
{
    $amount = filter_var($rawAmount, FILTER_VALIDATE_FLOAT);

    if ($amount === false) {
        return ['error' => 'Invalid amount'];
    }
    if ($amount == 0) {
        return ['error' => 'Amount cannot be zero'];
    }
    if ($type === 'valuation' && $amount < 0) {
        return ['error' => 'Valuation cannot be negative'];
    }

    return ['amount' => $amount];
}
