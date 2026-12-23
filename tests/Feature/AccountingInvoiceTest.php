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

    public function test_accounts_years_are_bounded_and_cached()
    {
        Schema::create('payments', fn ($t) => $t->dateTime('created_at'));
        DB::connection()->getPdo()->sqliteCreateFunction('YEAR', fn ($v) => $v ? (int)substr($v,0,4) : null);
        DB::table('payments')->insert(['created_at'=>'2024-03-01']);
        config(['oel.accounts_year_max'=>2030]);
        $years = new \App\Services\AccountYears('2028');
        $this->assertSame(range(max(2030,now()->year),2024), $years->options());
        $this->assertSame(2028, $years->selected);
        DB::table('payments')->insert(['created_at'=>'2018-01-01']);
        foreach (['abc','2023','9999',[],null,'2025.5'] as $bad) {
            $range = new \App\Services\AccountYears($bad);
            $this->assertSame(now()->year, $range->selected);
            $this->assertSame(2024, $range->first);
        }
    }

    public function test_one_ledger_query_matches_both_legacy_ids_without_crossing_accounts()
    {
        DB::statement('CREATE TABLE payments (id INTEGER, user_id INTEGER, customer_email TEXT, payment_status TEXT, payment_id TEXT, payment_method TEXT, amount REAL, created_at TEXT, fallowp_unique_id TEXT, product_name TEXT)');
        DB::statement('CREATE TABLE payments_link (id INTEGER, email TEXT, master_service INTEGER, sub_service TEXT, discount REAL, panding REAL, razorpay_payment_id TEXT, payment_mode TEXT, amount REAL, fallowp_unique_id TEXT)');
        DB::statement('CREATE TABLE master_service (id INTEGER, name TEXT)');
        $student = (new \App\Models\StudentByAgent())->forceFill(['id'=>40, 'student_user_id'=>7, 'email'=>'a@example.test']);
        foreach ([[1,40,'a',100,0],[2,7,'a',50,25],[3,41,'a',500,100],[4,40,'b',300,80]] as [$id,$user,$prefix,$paid,$due]) {
            $email = $prefix.'@example.test';
            DB::table('payments')->insert(['id'=>$id, 'user_id'=>$user, 'customer_email'=>$email,
                'payment_status'=>'success','fallowp_unique_id'=>$id,'created_at'=>'2026-11-0'.$id]);
            DB::table('payments_link')->insert(['id'=>$id,'email'=>$email,'master_service'=>1,
                'amount'=>$paid,'panding'=>$due,'fallowp_unique_id'=>$id]);
        }
        DB::enableQueryLog();
        $rows = \App\Services\StudentAccount::payments($student);
        $this->assertCount(1, DB::getQueryLog());
        $this->assertSame([2,1], $rows->pluck('id')->all());
        $this->assertEquals(150, $rows->first()->total_paid);
        $this->assertEquals(25, $rows->first()->total_due);
        $this->assertEquals(1, $rows->first()->is_due);
    }
}
