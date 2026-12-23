<?php

namespace Tests\Feature;

use App\Http\Controllers\AccountingController;
use App\Models\User;
use App\Services\InvoiceAmounts;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AccountingInvoiceTest extends TestCase
{
    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        // Provide the two lookup tables read by AppServiceProvider during boot.
        $app->booting(function () {
            config(['database.default' => 'kit', 'database.connections.kit' => [
                'driver' => 'sqlite', 'database' => ':memory:',
            ]]);
            Schema::create('countries', function ($table) {
                $table->id();
            });
            Schema::create('bookings', function ($table) {
                $table->date('date');
                $table->string('status');
            });
        });
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
    }

    public function test_inclusive_tax_balances_to_the_paise()
    {
        $state = config('oel.company.state_code');
        $same = InvoiceAmounts::split(35000, $state);
        $this->assertEquals(29661.02, $same['base']);
        $this->assertEquals(5338.98, $same['gst']);
        $this->assertEquals(['CGST'=>2669.49, 'SGST'=>2669.49], $same['parts']);
        $this->assertEquals(['IGST'=>5338.98], InvoiceAmounts::split(35000, '03')['parts']);
        $this->assertEquals(['IGST'=>5338.98], InvoiceAmounts::split(35000, null)['parts']);
        $odd = InvoiceAmounts::split(100.01, $state);
        $this->assertEquals(100.01, round($odd['base'] + array_sum($odd['parts']), 2));
    }

    public function test_indian_words()
    {
        $this->assertSame('Forty Eight Thousand Rupees Only', InvoiceAmounts::words(48000));
        $this->assertSame('One Crore Two Lakh Three Thousand Four Rupees and Five Paise Only',
            InvoiceAmounts::words(10203004.05));
    }

    public function test_another_students_invoice_is_forbidden()
    {
        Schema::create('student_by_agent', function ($table) {
            $table->id();
            $table->integer('student_user_id');
            $table->string('email');
        });
        DB::table('student_by_agent')->insert(['student_user_id'=>7, 'email'=>'owner@example.test']);
        $student = (new User())->forceFill(['id'=>8, 'email'=>'other@example.test', 'admin_type'=>'student']);
        $request = Request::create('/accounting/student-invoice/1', 'GET', ['pdf'=>1]);
        $request->setUserResolver(fn () => $student);
        try {
            (new AccountingController())->student_invoice($request, 1);
            $this->fail('Foreign invoice was accessible');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_four_items_fit_one_a4_invoice()
    {
        $line = ['mode'=>'Cash', 'reference'=>null, 'date'=>'19 Dec 2026', 'service'=>'Visa Processing',
            'tags'=>collect(['Review', 'Counselling', 'Documentation', 'Application']),
            'amount'=>12500, 'discount'=>500, 'total'=>12000, 'settled'=>true];
        $pdf = Pdf::loadView('admin.accounting.invoice-pdf', [
            'company'=>config('oel.company'), 'lines'=>collect(array_fill(0, 4, $line)),
            'number'=>'OEL-2026-001', 'payment'=>(object)['created_at'=>now()],
            'due'=>false, 'student'=>(object)['email'=>'owner@example.test','name'=>'Test Student','phone_number'=>'0000000000'],
            'state'=>'Punjab', 'code'=>'03', 'profile'=>null,
            'tax'=>InvoiceAmounts::split(48000, '03'), 'words'=>InvoiceAmounts::words(48000),
        ])->setPaper('a4');
        $pdf->render();
        $this->assertSame(1, $pdf->getDomPDF()->getCanvas()->get_page_count());
    }
}
