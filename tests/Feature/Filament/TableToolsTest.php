<?php

use App\Domain\Catalog\Models\BusinessUnit;
use App\Domain\Event\Models\EventRegistration;
use App\Domain\Payment\Models\Order;
use App\Domain\Payment\Models\Payment;
use App\Filament\Resources\BusinessUnitResource\Pages\ListBusinessUnits;
use App\Filament\Resources\EventResource\Pages\EditEvent;
use App\Filament\Resources\EventResource\RelationManagers\RegistrationsRelationManager;
use App\Filament\Resources\PaymentResource\Pages\ManagePayments;
use App\Filament\Widgets\PaymentsAwaitingVerification;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::factory()->owner()->create());
});

/**
 * @return list<class-string<ListRecords>>
 */
function adminListPages(): array
{
    $pages = [];

    foreach (Filament::getPanel('admin')->getResources() as $resource) {
        $index = $resource::getPages()['index'] ?? null;

        if ($index) {
            $pages[] = $index->getPage();
        }
    }

    return $pages;
}

describe('row selection and export', function () {
    it('gives every admin list a checkbox column with the export action', function () {
        $pages = adminListPages();

        expect($pages)->not->toBeEmpty();

        foreach ($pages as $page) {
            Livewire::test($page)
                ->assertTableBulkActionExists('export')
                ->assertSuccessful();
        }
    });

    it('adds the export to the relation managers but not to the dashboard widgets', function () {
        $registration = EventRegistration::factory()->create();

        Livewire::test(RegistrationsRelationManager::class, ['ownerRecord' => $registration->event, 'pageClass' => EditEvent::class])
            ->assertTableBulkActionExists('export');

        Livewire::test(PaymentsAwaitingVerification::class)
            ->assertTableBulkActionDoesNotExist('export');
    });

    it('exports the picked rows as a CSV with the columns the table shows', function () {
        $picked = Payment::factory()->create(['order_id' => Order::factory()->create(['customer_name' => 'Budi Santoso'])->id]);
        Payment::factory()->create(['order_id' => Order::factory()->create(['customer_name' => 'Citra Lestari'])->id]);

        $response = Livewire::test(ManagePayments::class)
            ->callTableBulkAction('export', [$picked], ['format' => 'csv']);

        $response->assertFileDownloaded();

        $csv = base64_decode((string) ($response->effects['download']['content'] ?? ''));

        expect($csv)->toContain('Pemesan')
            ->toContain('Budi Santoso')
            ->not->toContain('Citra Lestari');
    });

    it('downloads an Excel file by default', function () {
        $payment = Payment::factory()->create();

        $response = Livewire::test(ManagePayments::class)
            ->callTableBulkAction('export', [$payment], ['format' => 'xlsx'])
            ->assertFileDownloaded();

        // An .xlsx file is a zip archive.
        expect(base64_decode((string) $response->effects['download']['content']))->toStartWith('PK');
    });

    it('stops a spreadsheet from running text that starts like a formula', function () {
        $payment = Payment::factory()->create([
            'order_id' => Order::factory()->create(['customer_name' => '=HYPERLINK("http://evil.test","klik")'])->id,
        ]);

        $response = Livewire::test(ManagePayments::class)
            ->callTableBulkAction('export', [$payment], ['format' => 'csv']);

        $csv = base64_decode((string) ($response->effects['download']['content'] ?? ''));

        expect($csv)->toContain("'=HYPERLINK")->not->toContain(';=HYPERLINK');
    });
});

describe('search and sort per column', function () {
    it('searches one column at a time', function () {
        $budi = Payment::factory()->create(['order_id' => Order::factory()->create(['customer_name' => 'Budi Santoso'])->id]);
        $citra = Payment::factory()->create(['order_id' => Order::factory()->create(['customer_name' => 'Citra Lestari'])->id]);

        Livewire::test(ManagePayments::class)
            ->assertTableColumnExists('order.customer_name', fn ($column): bool => $column->isIndividuallySearchable())
            ->searchTableColumns(['order.customer_name' => 'Budi'])
            ->assertCanSeeTableRecords([$budi])
            ->assertCanNotSeeTableRecords([$citra]);
    });

    it('sorts the translated name columns by their Indonesian text', function () {
        $c = BusinessUnit::factory()->create(['name' => ['id' => 'Toilet', 'en' => 'Alpha']]);
        $a = BusinessUnit::factory()->create(['name' => ['id' => 'Mushola', 'en' => 'Zulu']]);
        $b = BusinessUnit::factory()->create(['name' => ['id' => 'Taman', 'en' => 'Mike']]);

        Livewire::test(ListBusinessUnits::class)
            ->assertTableColumnExists('name', fn ($column): bool => $column->isIndividuallySearchable() && $column->isSortable())
            ->sortTable('name')
            ->assertCanSeeTableRecords([$a, $b, $c], inOrder: true)
            ->sortTable('name', 'desc')
            ->assertCanSeeTableRecords([$c, $b, $a], inOrder: true);
    });
});

describe('column pinning', function () {
    it('loads the pin script on admin pages', function () {
        $this->withSession(['auth.password_confirmed_at' => time()])
            ->get('/admin/payments')
            ->assertOk()
            ->assertSee('siwapasTablePin', false)
            ->assertSee('siwapas-pin-button', false);
    });
});
