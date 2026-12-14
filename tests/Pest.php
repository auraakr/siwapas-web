<?php

use App\Domain\Payment\Models\Order;
use App\Domain\Payment\Models\Payment;
use App\Domain\Payment\Models\PaymentProof;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * An order that has uploaded a proof and waits for an admin, with its pending payment.
 *
 * @return array{0: Order, 1: Payment, 2: PaymentProof}
 */
function orderAwaitingVerification(): array
{
    $order = Order::factory()->awaitingVerification()->create();
    $payment = Payment::factory()->for($order)->create();
    $proof = PaymentProof::factory()->for($payment)->create();

    return [$order, $payment, $proof];
}

/**
 * Every "key => text" of one language in resources/js/lib/i18n.ts.
 *
 * @return array<string, string>
 */
function frontendMessages(string $locale): array
{
    $source = file_get_contents(resource_path('js/lib/i18n.ts'));
    [$indonesian, $english] = preg_split('/^(?=const en\b)/m', $source);

    preg_match_all(
        "/^\\s*'([\\w.]+)':\\s*(?:'((?:\\\\.|[^'\\\\])*)'|\"((?:\\\\.|[^\"\\\\])*)\")/m",
        $locale === 'id' ? $indonesian : $english,
        $matches,
        PREG_SET_ORDER,
    );

    return collect($matches)->mapWithKeys(fn (array $match): array => [$match[1] => $match[2].($match[3] ?? '')])->all();
}

/**
 * @return list<string>
 */
function placeholdersIn(string $text): array
{
    preg_match_all('/\{\w+\}/', $text, $matches);
    $found = array_values(array_unique($matches[0]));
    sort($found);

    return $found;
}
