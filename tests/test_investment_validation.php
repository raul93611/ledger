<?php
// ============================================================
// Unit test — validateInvestmentAmount()
//
// Run inside the LAMP php container:
//   docker exec lamp-php83 php /var/www/html/ledger/tests/test_investment_validation.php
//
// No framework: plain PHP assertions, exits non-zero on any failure.
// Covers the "record a withdrawal" bug: a negative `entry` amount must be
// accepted (it represents pulling capital out), while zero and negative
// valuations stay rejected.
// ============================================================

require __DIR__ . '/../api/validation.php';

$failures = 0;
function check(string $label, bool $cond): void
{
    global $failures;
    if ($cond) {
        echo "  PASS: $label\n";
    } else {
        echo "  FAIL: $label\n";
        $failures++;
    }
}

// Positive entry — normal capital deposit
$r = validateInvestmentAmount('1000', 'entry');
check('positive entry accepted', isset($r['amount']) && $r['amount'] === 1000.0);

// Negative entry — a withdrawal of capital (the bug: this was rejected)
$r = validateInvestmentAmount('-300', 'entry');
check('negative entry (withdrawal) accepted', isset($r['amount']) && $r['amount'] === -300.0);

// Fractional negative entry
$r = validateInvestmentAmount('-49.50', 'entry');
check('fractional negative entry accepted', isset($r['amount']) && $r['amount'] === -49.5);

// Positive valuation — normal snapshot
$r = validateInvestmentAmount('1200', 'valuation');
check('positive valuation accepted', isset($r['amount']) && $r['amount'] === 1200.0);

// Negative valuation — a total portfolio value can't be negative
$r = validateInvestmentAmount('-50', 'valuation');
check('negative valuation rejected', isset($r['error']));

// Zero is rejected for both types
$r = validateInvestmentAmount('0', 'entry');
check('zero entry rejected', isset($r['error']));
$r = validateInvestmentAmount('0', 'valuation');
check('zero valuation rejected', isset($r['error']));

// Non-numeric / empty input is rejected
$r = validateInvestmentAmount('', 'entry');
check('empty input rejected', isset($r['error']));
$r = validateInvestmentAmount('abc', 'entry');
check('non-numeric input rejected', isset($r['error']));

echo $failures === 0 ? "\nALL PASSED\n" : "\n$failures FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
