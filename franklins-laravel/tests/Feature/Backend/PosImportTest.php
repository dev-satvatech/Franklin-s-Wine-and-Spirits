<?php

namespace Tests\Feature\Backend;

use App\Enums\ImportProblem;
use App\Enums\ProductStatus;
use App\Enums\SyncRunStatus;
use App\Jobs\RunCsvImport;
use App\Models\Category;
use App\Models\Department;
use App\Models\PosItem;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\Role;
use App\Models\SyncRun;
use App\Models\User;
use App\Services\BottlePos\ImportRunner;
use App\Services\BottlePos\ImportSaver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Mockery;
use RuntimeException;
use Tests\TestCase;

/** Importing inventory from a BottlePOS CSV file: docs/bottlepos-import.md. The rows are like those of a real export. */
class PosImportTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = 'ID,Stock Code,UPC Full,Name,Size,Unit Cost,Modifiers Price,Category Name,Qty On Hand,Do Not Show To Webstore';

    private const WINE = '3,"8858600189","88586001895","14 HANDS CAB SAUV","750ML","9.28","13.99","WINE","5.00",0';

    private const TEQUILA = '2,"0301313621","7503013136214","123 DOS REPOSADO","750ML","56.15","69.99","LIQUOR","5.00",0';

    private const BEER = '1,"8500004018","085000040188","10 BALL SKREWDRIVER","24OZ","2.30","2.99","BEER","8.00",0';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        foreach (['wine' => 'Wine', 'spirits' => 'Spirits', 'beer' => 'Beer', 'extras' => 'Extras'] as $slug => $name) {
            Department::factory()->create(['department_slug' => $slug, 'department_name' => $name]);
        }
        $this->actingAs(User::factory()->admin()->create(['user_first_name' => 'Morgan', 'user_last_name' => 'Reed']), 'admin');
    }

    public function test_a_file_is_previewed_then_imported(): void
    {
        $run = $this->upload([self::BEER, self::TEQUILA, self::WINE]);

        $this->get("/portal/pos-imports/{$run->getKey()}")->assertOk()->assertSee('Preview: nothing is saved yet')->assertSee('Import 3 rows')->assertDontSee('Rows that will fail');
        $this->assertSame([0, 0, 0], [PosItem::count(), ProductFamily::count(), ProductBarcode::count()]);

        $this->import($run)->assertJson(['progress' => ['name' => 'items.csv', 'active' => false, 'status' => 'Completed', 'total' => 3, 'processed' => 3, 'imported' => 3, 'failed' => 0, 'percent' => 100]]);

        $item = PosItem::firstWhere('pos_item_bottlepos_id', '0301313621');
        $this->assertSame(['123 DOS REPOSADO', 'LIQUOR', '69.99', null, 5, true, 0], [$item->pos_item_name, $item->pos_item_department, $item->pos_item_price, $item->pos_item_sale_price, $item->pos_item_qty_on_hand, $item->pos_item_is_active, $item->pos_item_missed_syncs]);
        $this->assertNotNull($item->pos_item_last_seen_at);
        $product = $item->productItem;
        $this->assertSame(['07503013136214', '750.00', 'ml', 1, ProductStatus::Draft], [$product->product_item_gtin, $product->product_item_volume, $product->product_item_volume_unit, $product->product_item_pack_count, $product->product_item_status]);
        $this->assertSame(['123 DOS REPOSADO', '123-dos-reposado', 'Spirits', ProductStatus::Draft], [$product->family->product_family_name, $product->family->product_family_slug, $product->family->department->department_name, $product->family->product_family_status]);
        $this->assertSame(['7503013136214' => '07503013136214'], $product->barcodes->pluck('product_barcode_gtin14', 'product_barcode_code_raw')->all());
        // The UPC lost its first zero in the file.
        $this->assertSame('00088586001895', PosItem::firstWhere('pos_item_bottlepos_id', '8858600189')->productItem->product_item_gtin);

        $run->refresh();
        $this->assertSame([SyncRunStatus::Success, 3, 0, 3, 3, 0], [$run->sync_run_status, $run->sync_run_seen_count, $run->sync_run_failed_count, $run->sync_run_created_count, $run->sync_run_products_count, $run->sync_run_departments_count]);
        $this->get("/portal/pos-imports/{$run->getKey()}")->assertSee('Success')->assertSee('Successful records')->assertSee('Import this file again');
    }

    public function test_ten_rows_then_all_adds_only_the_rest(): void
    {
        $run = $this->upload([self::BEER, self::TEQUILA, self::WINE], 1);
        $this->import($run);
        $this->assertSame(['8500004018'], PosItem::pluck('pos_item_bottlepos_id')->all());

        $this->post("/portal/pos-imports/{$run->getKey()}/rows", ['rows' => 'all'])->assertRedirect();
        $again = SyncRun::latest('sync_run_id')->first();
        $this->assertFalse($again->is($run));
        $this->assertSame($run->sync_run_file_path, $again->sync_run_file_path); // two lines in the history, one stored file
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $this->import($again);

        $this->assertSame([3, 3, 3], [PosItem::count(), ProductFamily::count(), ProductBarcode::count()]);
        $this->assertSame([2, 0, 3], [$again->refresh()->sync_run_created_count, $again->sync_run_updated_count, $again->imported()]);
        $this->assertSame(SyncRunStatus::Success, $run->refresh()->sync_run_status); // the first line stays as it was
    }

    public function test_the_rows_of_a_preview_can_be_changed(): void
    {
        $run = $this->upload([self::BEER, self::WINE]);
        $this->post("/portal/pos-imports/{$run->getKey()}/rows", ['rows' => 'first', 'limit' => 1])->assertRedirect("/portal/pos-imports/{$run->getKey()}");
        $this->get("/portal/pos-imports/{$run->getKey()}")->assertSee('Import 1 row');
        $this->assertSame(1, SyncRun::count());
        $this->post("/portal/pos-imports/{$run->getKey()}/rows", ['rows' => 'first', 'limit' => 0])->assertSessionHasErrors('limit');
        $this->post("/portal/pos-imports/{$run->getKey()}/rows", ['rows' => 'first'])->assertSessionHasErrors('limit');
    }

    public function test_a_later_file_updates_the_pos_item_and_leaves_the_product_alone(): void
    {
        $this->import($this->upload([self::WINE]));
        $item = PosItem::sole();
        $item->productItem->family->update(['product_family_name' => '14 Hands Cabernet Sauvignon', 'product_family_status' => ProductStatus::Published, 'department_id' => Department::firstWhere('department_key', 'extras')->getKey()]);
        $item->update(['pos_item_sale_price' => '9.99']);

        $run = $this->upload(['3,"8858600189","88586001895","14 HANDS CABERNET","1.5L","9","15.49","LIQUOR","2.00",1']);
        $this->import($run);

        $item->refresh();
        $this->assertSame(['14 HANDS CABERNET', 'LIQUOR', '15.49', '9.99', 2, false], [$item->pos_item_name, $item->pos_item_department, $item->pos_item_price, $item->pos_item_sale_price, $item->pos_item_qty_on_hand, $item->pos_item_is_active]);
        $family = ProductFamily::sole();
        $this->assertSame(['14 Hands Cabernet Sauvignon', ProductStatus::Published, 'extras'], [$family->product_family_name, $family->product_family_status, $family->department->department_key]);
        $this->assertSame('750.00', ProductItem::sole()->product_item_volume);
        $this->assertSame([0, 1, 0], [$run->refresh()->sync_run_created_count, $run->sync_run_updated_count, $run->sync_run_products_count]);
    }

    public function test_an_import_finds_a_product_staff_created_by_its_upc(): void
    {
        $this->postJson('/portal/products', [
            'product_family_name' => '14 Hands', 'department_id' => Department::first()->getKey(), 'product_family_status' => 'published',
            'items' => [['upc' => '088586001895', 'product_item_pack_count' => 1]],
        ])->assertCreated();

        $this->import($this->upload([self::WINE]));
        $this->assertSame(ProductItem::sole()->getKey(), PosItem::sole()->product_item_id);
        $this->assertSame('14 Hands', ProductFamily::sole()->product_family_name);
        $this->get('/portal/products/'.ProductFamily::sole()->getKey())->assertSee('5 in stock')->assertSee('$13.99');
    }

    public function test_a_deleted_product_comes_back_as_a_draft_with_the_same_file(): void
    {
        $this->import($this->upload([self::WINE]));
        $family = ProductFamily::sole();
        $family->update(['product_family_status' => ProductStatus::Published]);
        $this->delete("/portal/products/{$family->getKey()}")->assertSessionHasNoErrors();
        $this->assertSame([1, 0], [PosItem::count(), ProductFamily::count()]);

        $this->import($this->upload([self::WINE]));
        $this->assertSame([1, ProductStatus::Draft], [PosItem::count(), ProductFamily::sole()->product_family_status]);
        $this->assertSame(ProductItem::sole()->getKey(), PosItem::sole()->product_item_id);
    }

    public function test_all_stock_codes_and_upcs_of_a_row_find_the_same_item(): void
    {
        $this->import($this->upload(['1,"5004263874, 5764100214","850042638743, 0000","BUZZ BALL BLUE","200ML","1","4.49","LIQUOR","-28.00, 72.00",0']));
        $item = PosItem::sole();
        $this->assertSame(['5004263874', '5764100214'], $item->codes->pluck('pos_item_code')->all());
        $this->assertSame(44, $item->pos_item_qty_on_hand);

        // BottlePOS added a code in front, and a UPC.
        $this->import($this->upload(['1,"9990001112, 5764100214","850042638743, 7503013136214","BUZZ BALL BLUE","200ML","1","4.49","LIQUOR","1.00, 2.00",0']));
        $item = PosItem::sole();
        $this->assertSame('5004263874', $item->pos_item_bottlepos_id);
        $this->assertSame(['5004263874', '5764100214', '9990001112'], $item->codes()->orderBy('pos_item_code')->pluck('pos_item_code')->all());
        $this->assertSame(['00850042638743', '07503013136214'], ProductItem::sole()->barcodes()->orderBy('product_barcode_gtin14')->pluck('product_barcode_gtin14')->all());
    }

    public function test_codes_that_differ_only_in_a_zero_are_different_items(): void
    {
        $this->import($this->upload(['1,"0301","","A","750ML","1","1","WINE","1",0', '2,"301","","B","750ML","1","2","WINE","1",0']))->assertJsonPath('progress.failed', 0);

        $this->assertSame(['A', 'B'], PosItem::orderBy('pos_item_id')->pluck('pos_item_name')->all());
        $run = $this->upload(['2,"301","","B2","750ML","1","2","WINE","1",0', '1,"0301","","A","750ML","1","1","WINE","1",0']);
        $this->import($run);
        $this->assertSame(['A', 'B2'], PosItem::orderBy('pos_item_id')->pluck('pos_item_name')->all());
        $this->assertSame(1, $run->refresh()->sync_run_updated_count);
    }

    public function test_a_new_item_is_linked_to_the_product_with_its_upc(): void
    {
        $byItem = ProductItem::factory()->create(['product_item_gtin' => '00088586001895']);
        $byBarcode = ProductItem::factory()->create();
        ProductBarcode::factory()->create(['product_item_id' => $byBarcode->getKey(), 'product_barcode_gtin14' => '07503013136214']);

        $run = $this->upload([self::WINE, self::TEQUILA]);
        $this->import($run);

        $this->assertSame([$byItem->getKey(), $byBarcode->getKey()], PosItem::orderBy('pos_item_id')->pluck('product_item_id')->all());
        $this->assertSame([2, 0], [ProductFamily::count(), $run->refresh()->sync_run_products_count]);
    }

    public function test_conflicts_are_held_back_and_never_guessed(): void
    {
        [$one, $two] = ProductItem::factory()->count(2)->create();
        ProductBarcode::factory()->create(['product_item_id' => $one->getKey(), 'product_barcode_gtin14' => '00088586001895']);
        ProductBarcode::factory()->create(['product_item_id' => $two->getKey(), 'product_barcode_gtin14' => '07503013136214']);
        PosItem::factory()->create(['pos_item_bottlepos_id' => '111', 'pos_item_name' => 'OLD ONE', 'pos_item_missed_syncs' => 1]);
        PosItem::factory()->create(['pos_item_bottlepos_id' => '222', 'pos_item_missed_syncs' => 1]);

        $run = $this->upload([
            '1,"501","88586001895, 7503013136214","TWO PRODUCTS","750ML","1","1","WINE","1",0',
            '2,"111, 222","","TWO ITEMS","750ML","1","1","WINE","1",0',
            '3,"503","085000040188","FIRST","750ML","1","1","WINE","1",0',
            '4,"504","085000040188","SAME UPC","750ML","1","1","WINE","1",0',
            '5,"503","","SAME CODE","750ML","1","1","WINE","1",0',
            '6,"506","","NO DEPARTMENT","750ML","1","1","","1",0',
            '7,"507","","NO PRICE","750ML","1","","WINE","1",0',
        ]);
        $page = $this->get("/portal/pos-imports/{$run->getKey()}")->assertSee('Rows that will fail');
        $this->assertSame([7, 1, 6], [$page->viewData('preview')['rows'], $page->viewData('preview')['imported'], $page->viewData('preview')['failed']]);
        $this->import($run);

        $this->assertSame([SyncRunStatus::Partial, 6], [$run->refresh()->sync_run_status, $run->sync_run_failed_count]);
        $this->assertSame([
            2 => 'upc_conflict', 3 => 'code_conflict', 5 => 'shared_upc', 6 => 'repeated_code', 7 => 'no_department', 8 => 'unreadable_row',
        ], $run->issues()->where('sync_issue_is_failure', true)->orderBy('sync_issue_row')->pluck('sync_issue_kind', 'sync_issue_row')->all());
        // Saved without a product, so nothing is lost.
        $this->assertSame(['501', '504', '506'], PosItem::whereNull('product_item_id')->whereNotIn('pos_item_bottlepos_id', ['111', '222'])->orderBy('pos_item_id')->pluck('pos_item_bottlepos_id')->all());
        $this->assertSame('OLD ONE', PosItem::firstWhere('pos_item_bottlepos_id', '111')->pos_item_name);
        $this->assertSame([0, 0], PosItem::whereIn('pos_item_bottlepos_id', ['111', '222'])->pluck('pos_item_missed_syncs')->all()); // they are in the file
        $this->get("/portal/pos-imports/{$run->getKey()}")->assertSee('Failed rows (6)')->assertSee('is also on row 4')->assertSee('Partially Successful')->assertSee('NO PRICE');
        $this->get('/portal/pos-imports')->assertSee('1 row: No Category Name');
    }

    /** The same file again holds the same rows back, and a corrected one finishes them. */
    public function test_a_row_that_was_held_back_gets_its_product_once_it_is_corrected(): void
    {
        $line = fn (string $category) => ['6,"506","","NEW THING","750ML","1","1.00","'.$category.'","1",0'];
        $this->import($this->upload($line('')));
        $again = $this->upload($line(''));
        $this->import($again)->assertJsonPath('progress.failed', 1);
        $this->assertSame([SyncRunStatus::Failed, 0], [$again->refresh()->sync_run_status, $again->sync_run_updated_count]);
        $this->assertSame(0, ProductFamily::count());

        $this->import($this->upload($line('WINE')))->assertJsonPath('progress.failed', 0);
        $this->assertSame(ProductItem::sole()->getKey(), PosItem::sole()->product_item_id);
    }

    public function test_a_second_item_of_the_file_never_joins_the_product_of_another(): void
    {
        $product = ProductItem::factory()->create(['product_item_gtin' => '00088586001895']);
        ProductBarcode::factory()->create(['product_item_id' => $product->getKey(), 'product_barcode_gtin14' => '07503013136214']);

        foreach (range(1, 2) as $time) {
            $run = $this->upload([self::WINE, self::TEQUILA]);
            $this->assertSame(1, $this->get("/portal/pos-imports/{$run->getKey()}")->viewData('preview')['failed']);
            $this->import($run)->assertJsonPath('progress.failed', 1);
            $this->assertSame(ImportProblem::SharedUpc->value, $run->issues()->sole()->sync_issue_kind);
            $this->assertSame([$product->getKey(), null], PosItem::orderBy('pos_item_id')->pluck('product_item_id')->all());
        }
    }

    public function test_rows_to_check_are_imported_with_a_warning(): void
    {
        $run = $this->upload([
            '1,"501","0000","NO UPC","","1","5","WINE","1",0',
            '2,"502","0000","OTHER WITHOUT UPC","7LB","1","0.00","WINE","1",0',
            '3,"503","4444, 085000040188","BAD UPC","750ML","1","5","WINE","1",0',
        ]);
        $this->import($run)->assertJson(['progress' => ['imported' => 3, 'failed' => 0]]);

        $this->assertSame(['no_upc', 'no_size', 'no_upc', 'no_price', 'unknown_size', 'invalid_upc'], $run->issues()->orderBy('sync_issue_id')->pluck('sync_issue_kind')->all());
        $this->assertSame(0, $run->issues()->where('sync_issue_is_failure', true)->count());
        $this->assertSame(SyncRunStatus::Success, $run->refresh()->sync_run_status);
        $this->assertSame(3, ProductFamily::count()); // "0000" never joins two products
        $this->assertFalse(PosItem::firstWhere('pos_item_bottlepos_id', '502')->pos_item_is_active);
        $this->assertSame('7LB', PosItem::firstWhere('pos_item_bottlepos_id', '502')->productItem->product_item_pack_note);
        $this->assertNull(ProductBarcode::firstWhere('product_barcode_code_raw', '4444')->product_barcode_gtin14);
        $this->get("/portal/pos-imports/{$run->getKey()}")->assertSee('Warnings (6)')->assertDontSee('Failed rows');
    }

    public function test_departments_are_found_by_name_or_created_inactive(): void
    {
        $spirits = Department::firstWhere('department_key', 'spirits');
        $spirits->update(['department_name' => 'Spirits & Liquor', 'department_slug' => 'hard-stuff']); // staff renamed it
        $liqueur = Category::factory()->create(['department_id' => $spirits->getKey(), 'category_slug' => 'liqueur', 'category_name' => 'Liqueur']);
        $soda = Category::factory()->create(['department_id' => Department::firstWhere('department_key', 'extras')->getKey(), 'category_slug' => 'soda-and-water', 'category_name' => 'Soda & Water']);
        $names = ['LIQUOR', 'LIQUEUR', 'SODA', 'wine', 'RTD MIX', 'RTD MIX', 'CIGARS'];
        $run = $this->upload(array_map(fn (int $i, string $name) => "{$i},\"70{$i}\",\"\",\"ITEM {$i}\",\"750ML\",\"1\",\"5\",\"{$name}\",\"1\",0", array_keys($names), $names));

        $this->get("/portal/pos-imports/{$run->getKey()}")->assertSee('RTD MIX, CIGARS');
        $this->import($run);

        $this->assertSame(['spirits', 'spirits', 'extras', 'wine', 'rtd-mix', 'rtd-mix', 'cigars'], ProductFamily::with('department')->orderBy('product_family_id')->get()->pluck('department.department_key')->all());
        $this->assertSame([null, $liqueur->getKey(), $soda->getKey()], ProductFamily::orderBy('product_family_id')->limit(3)->pluck('category_id')->all());
        $this->assertSame(['RTD MIX', false], [Department::firstWhere('department_key', 'rtd-mix')->department_name, Department::firstWhere('department_key', 'rtd-mix')->department_is_active]);
        $this->assertSame(2, $run->refresh()->sync_run_departments_count);
        $this->assertSame(6, Department::count());
    }

    public function test_products_with_the_same_name_get_their_own_address(): void
    {
        $this->import($this->upload([
            '1,"1","","TITO\'S VODKA","750ML","1","5","LIQUOR","1",0', '2,"2","","TITO\'S VODKA","1.75L","1","5","LIQUOR","1",0', '3,"3","","TITO\'S VODKA","1.75L","1","5","LIQUOR","1",0',
        ]));
        $this->assertSame(['titos-vodka', 'titos-vodka-175l', 'titos-vodka-175l-2'], array_map(fn ($slug) => str_replace('1-75l', '175l', $slug), ProductFamily::orderBy('product_family_id')->pluck('product_family_slug')->all()));
    }

    public function test_items_missing_from_two_full_files_in_a_row_become_inactive(): void
    {
        $this->import($this->upload([self::BEER, self::TEQUILA, self::WINE]));
        $wine = PosItem::firstWhere('pos_item_bottlepos_id', '8858600189');
        config(['bottlepos.import.smallest_share' => 0.1]);

        $this->travel(1)->minutes();
        $this->import($this->upload([self::BEER], 5)); // more than the file has, but still "first rows"
        $this->assertSame([0, true], [$wine->refresh()->pos_item_missed_syncs, $wine->pos_item_is_active]);

        $this->travel(1)->minutes();
        $this->import($this->upload([self::BEER, self::TEQUILA]));
        $this->assertSame([1, true], [$wine->refresh()->pos_item_missed_syncs, $wine->pos_item_is_active]);

        $this->travel(1)->minutes();
        $run = $this->upload([self::BEER, self::TEQUILA]);
        $this->get("/portal/pos-imports/{$run->getKey()}")->assertSee('1 POS item will become inactive');
        $this->import($run);
        $this->assertSame([2, false, 1], [$wine->refresh()->pos_item_missed_syncs, $wine->pos_item_is_active, $run->refresh()->sync_run_deactivated_count]);

        $this->travel(1)->minutes();
        $this->import($this->upload([self::BEER, self::TEQUILA, self::WINE])); // it is back
        $this->assertSame([0, true], [$wine->refresh()->pos_item_missed_syncs, $wine->pos_item_is_active]);
    }

    public function test_a_file_with_far_fewer_rows_needs_a_confirmation(): void
    {
        $this->import($this->upload([self::BEER, self::TEQUILA, self::WINE]));
        $run = $this->upload([self::BEER]);

        $this->get("/portal/pos-imports/{$run->getKey()}")->assertSee('I checked that the file is complete');
        $this->post("/portal/pos-imports/{$run->getKey()}/import")
            ->assertSessionHasErrors(['import' => 'This file has 1 rows and the last full import had 3. Check that the file is complete, and tick the box to import it anyway.']);
        $this->assertSame([SyncRunStatus::Uploaded, 0], [$run->refresh()->sync_run_status, $run->sync_run_seen_count]);

        $this->import($run, ['complete' => 1]);
        $this->assertSame(SyncRunStatus::Success, $run->refresh()->sync_run_status);
    }

    public function test_the_import_is_a_background_job_and_the_page_only_shows_how_far_it_is(): void
    {
        Queue::fake();
        config(['bottlepos.import.rows_per_batch' => 2]);
        $run = $this->upload($this->lines(5));
        $page = "/portal/pos-imports/{$run->getKey()}";

        $this->import($run)->assertJson(['progress' => ['active' => true, 'status' => 'Pending', 'total' => 5, 'processed' => 0, 'percent' => 0, 'started' => '—', 'finished' => '—']]);
        $this->assertSame(0, PosItem::count());

        // Pressing again, refreshing and asking how far it is start nothing.
        $this->import($run);
        $this->get($page)->assertOk()->assertSee('Pending')->assertSee('Cancel import')->assertSee('data-status-url', false)->assertDontSee('data-import-form', false);
        $this->get('/portal/pos-imports')->assertSee('Import status')->assertSee('data-status-url', false);
        Queue::assertPushed(RunCsvImport::class, 1);

        // One at a time.
        $other = $this->upload([self::BEER]);
        $this->post("/portal/pos-imports/{$other->getKey()}/import")->assertSessionHasErrors(['import' => 'Another import is in progress. Wait until it is done, or cancel it first.']);
        $this->post("{$page}/rows", ['rows' => 'all'])->assertConflict();

        app(ImportRunner::class)->advance($run);
        $this->getJson("{$page}/status")->assertJson(['progress' => ['active' => true, 'status' => 'Running', 'processed' => 2, 'percent' => 40, 'finished' => '—']])
            ->assertJsonPath('progress.started', fn (string $time) => $time !== '—');
        $this->get($page)->assertSee('Running');
        $this->assertSame(2, PosItem::count());

        // The job goes on after the last batch, whoever did it.
        (new RunCsvImport($run->getKey()))->handle(app(ImportRunner::class));
        (new RunCsvImport($run->getKey()))->handle(app(ImportRunner::class)); // once too often
        $this->getJson("{$page}/status")->assertJson(['progress' => ['active' => false, 'status' => 'Completed', 'processed' => 5, 'percent' => 100]]);
        $this->assertSame([5, 5], [PosItem::count(), $run->refresh()->sync_run_created_count]);
        $this->get('/portal/pos-imports')->assertDontSee('Import status');
    }

    public function test_a_job_that_worked_long_enough_goes_back_in_the_queue(): void
    {
        Queue::fake();
        config(['bottlepos.import.rows_per_batch' => 1, 'bottlepos.import.seconds_per_job' => 0]);
        $run = $this->upload($this->lines(2));
        $this->import($run);

        $job = (new RunCsvImport($run->getKey()))->withFakeQueueInteractions();
        $job->handle(app(ImportRunner::class));
        $job->assertReleased();
        $this->assertSame([SyncRunStatus::Running, 1], [$run->refresh()->sync_run_status, $run->sync_run_seen_count]);

        $job = (new RunCsvImport($run->getKey()))->withFakeQueueInteractions();
        $job->handle(app(ImportRunner::class));
        $job->assertNotReleased();
        $this->assertSame(SyncRunStatus::Success, $run->refresh()->sync_run_status);
    }

    public function test_the_scheduler_only_starts_a_worker_for_an_import_and_revives_a_stuck_one(): void
    {
        Queue::fake();
        $runner = app(ImportRunner::class);
        $run = $this->upload([self::BEER]);
        $this->assertFalse($runner->hasWork());

        $this->import($run);
        $this->assertTrue($runner->hasWork());
        Queue::assertPushed(RunCsvImport::class, 1);

        $this->travel(2)->minutes();
        $this->getJson("/portal/pos-imports/{$run->getKey()}/status")->assertJsonPath('progress.note', fn (string $note) => str_contains($note, 'has not started this import yet'));
        $this->travel(2)->minutes();
        $this->assertTrue($runner->hasWork());
        $this->assertTrue($runner->hasWork());
        Queue::assertPushed(RunCsvImport::class, 2); // one new job, not one each minute
    }

    public function test_an_import_can_be_cancelled(): void
    {
        Queue::fake();
        config(['bottlepos.import.rows_per_batch' => 1]);
        $run = $this->upload([self::BEER, self::WINE]);
        $this->import($run);
        app(ImportRunner::class)->advance($run);
        $this->post("/portal/pos-imports/{$run->getKey()}/cancel")->assertRedirect();

        $this->assertSame([SyncRunStatus::Cancelled, 'Cancelled by Morgan Reed. The rows that were already saved are kept.', 1], [$run->refresh()->sync_run_status, $run->sync_run_error_message, $run->imported()]);
        $this->assertNotNull($run->sync_run_finished_at);
        (new RunCsvImport($run->getKey()))->handle(app(ImportRunner::class)); // its job is still in the queue
        $this->assertSame([1, SyncRunStatus::Cancelled], [PosItem::count(), $run->refresh()->sync_run_status]);
        $this->get('/portal/pos-imports')->assertSee('Cancelled');

        $next = $this->upload([self::BEER], 1); // the next one can start, and be cancelled before the server gets to it
        $this->import($next);
        $this->post("/portal/pos-imports/{$next->getKey()}/cancel");
        $this->getJson("/portal/pos-imports/{$next->getKey()}/status")->assertJson(['progress' => ['status' => 'Cancelled', 'processed' => 0, 'started' => '—']]);
        $this->assertSame(0, $next->refresh()->sync_run_seen_count);

        $done = SyncRun::create(['sync_run_type' => 'csv', 'sync_run_status' => 'success', 'sync_run_started_at' => now()]);
        $this->post("/portal/pos-imports/{$done->getKey()}/cancel");
        $this->assertSame(SyncRunStatus::Success, $done->refresh()->sync_run_status);
    }

    public function test_an_import_whose_job_gave_up_is_marked_as_failed(): void
    {
        Queue::fake();
        $run = $this->upload([self::BEER]);
        $this->import($run);
        (new RunCsvImport($run->getKey()))->failed(new RuntimeException('secret detail'));

        $this->assertSame(SyncRunStatus::Failed, $run->refresh()->sync_run_status);
        $this->get("/portal/pos-imports/{$run->getKey()}")->assertSee('because of an error on the server')->assertDontSee('secret detail');
    }

    public function test_one_row_that_can_not_be_saved_does_not_stop_the_others(): void
    {
        $saver = Mockery::mock(ImportSaver::class);
        $saver->shouldReceive('save')->andReturnUsing(fn () => throw new RuntimeException('disk'), fn () => ['created' => 1, 'updated' => 0, 'products' => 1, 'departments' => 0]);
        $this->app->instance(ImportSaver::class, $saver);

        $run = $this->upload([self::BEER, self::WINE]);
        $this->import($run)->assertJson(['progress' => ['imported' => 1, 'failed' => 1]]);
        $issue = $run->issues()->sole();
        $this->assertSame(['not_saved', 2], [$issue->sync_issue_kind, $issue->sync_issue_row]);
        $this->assertStringNotContainsString('disk', $issue->sync_issue_details['reason']);
    }

    public function test_a_missing_stored_file_ends_the_import(): void
    {
        $run = $this->upload([self::BEER]);
        Storage::disk('local')->delete($run->sync_run_file_path);

        $this->get("/portal/pos-imports/{$run->getKey()}")->assertOk()->assertSee('could not be opened')->assertDontSee('Download CSV');
        $this->import($run)->assertJsonPath('progress.active', false);
        $this->assertSame(SyncRunStatus::Failed, $run->refresh()->sync_run_status);
        $this->get("/portal/pos-imports/{$run->getKey()}/download")->assertNotFound();
    }

    public function test_every_upload_is_kept_with_its_result(): void
    {
        $good = $this->upload([self::BEER], name: 'items 12/29 "final".csv');
        $this->import($good);
        $refused = $this->upload(['x'], name: 'orders.csv', header: 'a,b');

        $this->assertSame([SyncRunStatus::Failed, 0], [$refused->sync_run_status, $refused->sync_run_file_rows]);
        $this->get("/portal/pos-imports/{$refused->getKey()}")->assertOk()->assertSee('not a BottlePOS item file')->assertSee('Download CSV')->assertDontSee('Import this file again');
        $this->import($refused)->assertJsonPath('progress.active', false);
        $this->post("/portal/pos-imports/{$refused->getKey()}/rows", ['rows' => 'all'])->assertConflict();

        $history = $this->get('/portal/pos-imports')->assertOk()->assertSeeInOrder(['orders.csv', 'Failed', '29 &quot;final&quot;.csv', 'Success'], false)->assertSee('Morgan Reed')->assertSee('All rows');
        $this->assertCount(2, $history->viewData('runs'));
        $this->assertCount(2, Storage::disk('local')->allFiles());

        $download = $this->get("/portal/pos-imports/{$good->getKey()}/download")->assertOk();
        $this->assertSame(self::HEADER."\n".self::BEER."\n", $download->streamedContent());
        $this->assertStringContainsString('final', $download->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('text/csv', $download->headers->get('Content-Type'));
    }

    public function test_only_csv_files_with_a_number_of_rows_are_taken(): void
    {
        $this->post('/portal/pos-imports', ['rows' => 'all'])->assertSessionHasErrors('file');
        $this->post('/portal/pos-imports', ['rows' => 'all', 'file' => UploadedFile::fake()->create('items.xlsx', 5)])->assertSessionHasErrors(['file' => 'Choose a .csv file, as BottlePOS exports it.']);
        $this->post('/portal/pos-imports', ['rows' => 'all', 'file' => UploadedFile::fake()->create('items.csv', 10241)])->assertSessionHasErrors('file');
        $this->post('/portal/pos-imports', ['rows' => 'first', 'limit' => '-3', 'file' => UploadedFile::fake()->create('items.csv', 5)])->assertSessionHasErrors('limit');
        $this->assertSame(0, SyncRun::count());
    }

    public function test_only_the_import_permission_opens_it(): void
    {
        $run = $this->upload([self::BEER]);
        $this->actingAs(User::factory()->withRole(Role::SHOP_MANAGER)->create(), 'admin');

        foreach (['', "/{$run->getKey()}", "/{$run->getKey()}/download"] as $page) {
            $this->get('/portal/pos-imports'.$page)->assertForbidden();
        }
        $this->post("/portal/pos-imports/{$run->getKey()}/import")->assertForbidden();
        $this->post("/portal/pos-imports/{$run->getKey()}/cancel")->assertForbidden();
        $this->getJson("/portal/pos-imports/{$run->getKey()}/status")->assertForbidden();
        $this->get('/portal/dashboard')->assertDontSee('pos-imports', false);
    }

    public function test_the_dashboard_counts_imports_not_uploads(): void
    {
        $this->import($this->upload([self::BEER]));
        $this->upload([self::BEER]);
        $this->upload(['x'], header: 'a,b');
        $this->get('/portal/dashboard')->assertSee('Healthy')->assertSee('Import a CSV file');
    }

    public function test_an_automatic_sync_has_no_import_page(): void
    {
        $run = SyncRun::create(['sync_run_type' => 'full', 'sync_run_started_at' => now()]);
        $this->get("/portal/pos-imports/{$run->getKey()}")->assertNotFound();
        $this->get('/portal/pos-imports')->assertSee('No files yet');
    }

    /** @return list<string> */
    private function lines(int $count): array
    {
        return array_map(fn (int $i) => "{$i},\"90{$i}\",\"\",\"ITEM {$i}\",\"750ML\",\"1\",\"5\",\"WINE\",\"1\",0", range(1, $count));
    }

    /** @param  list<string>  $lines */
    private function upload(array $lines, ?int $limit = null, string $name = 'items.csv', string $header = self::HEADER): SyncRun
    {
        $file = UploadedFile::fake()->createWithContent($name, $header."\n".implode("\n", $lines)."\n");
        $response = $this->post('/portal/pos-imports', ['file' => $file] + ($limit === null ? ['rows' => 'all'] : ['rows' => 'first', 'limit' => $limit]));
        $run = SyncRun::latest('sync_run_id')->first();
        $response->assertRedirect("/portal/pos-imports/{$run->getKey()}");

        return $run;
    }

    /**
     * Presses Import. The queue is "sync" in the tests, so the background job runs at once.
     *
     * @param  array<string, mixed>  $data
     * @return TestResponse the progress
     */
    private function import(SyncRun $run, array $data = []): TestResponse
    {
        $this->post("/portal/pos-imports/{$run->getKey()}/import", $data)->assertRedirect("/portal/pos-imports/{$run->getKey()}")->assertSessionHasNoErrors();

        return $this->getJson("/portal/pos-imports/{$run->getKey()}/status")->assertOk();
    }
}
