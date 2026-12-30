<?php

namespace Tests\Unit\Services\BottlePos;

use App\Services\BottlePos\ImportException;
use App\Services\BottlePos\ImportFile;
use App\Services\BottlePos\ImportRow;
use App\Services\Catalog\GtinNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ImportFileTest extends TestCase
{
    private const HEADER = 'Stock Code,UPC Full,Name,Size,Modifiers Price,Category Name,Qty On Hand,Do Not Show To Webstore';

    public function test_columns_are_found_by_name_in_any_order(): void
    {
        $file = $this->read("\xEF\xBB\xBFID, qty on  HAND ,Do Not Show To Webstore,Unit Cost,Category Name,Modifiers Price,Size,NAME,UPC Full,Stock Code\n"
            .'7,"8.00",0,"2.30","BEER","2.99","24OZ","10 BALL  SKREWDRIVER","085000040188","8500004018"'."\n");

        $row = $file->rows[0];
        $this->assertSame([2, ['8500004018'], '10 BALL SKREWDRIVER', 'BEER', '2.99', 8, false, '24OZ', null],
            [$row->number, $row->codes, $row->name, $row->department, $row->price, $row->quantity, $row->hidden, $row->size, $row->error]);
        $this->assertSame(['00085000040188'], $row->gtins());
    }

    public function test_a_missing_column_is_named(): void
    {
        $this->expectExceptionObject(new ImportException('The file has no column named UPC Full, Qty On Hand.'));
        $this->read("Stock Code,Name,Size,Modifiers Price,Category Name,Do Not Show To Webstore\n1,A,750ML,1,WINE,0\n");
    }

    /** @return array<string, array{string, string}> */
    public static function refused(): array
    {
        return [
            'another file' => ["a,b\n1,2\n", 'not a BottlePOS item file'],
            'empty' => ['', 'not a BottlePOS item file'],
            'a spreadsheet with another name' => ["PK\x03\x04\x00\x00\xFF", 'not a BottlePOS item file'],
            'only a header' => [self::HEADER."\n\n", 'no rows'],
            'a column twice' => [self::HEADER.",Name\n1,,A,,1,WINE,1,0,B\n", 'more than one column named Name'],
        ];
    }

    #[DataProvider('refused')]
    public function test_other_files_are_refused(string $content, string $message): void
    {
        $this->expectException(ImportException::class);
        $this->expectExceptionMessage($message);
        $this->read($content);
    }

    public function test_several_values_in_a_cell_are_one_item(): void
    {
        $row = $this->row('"5004263874, 5764100214, 5004263875","850042638743, 0000, 0000",BUZZ BALL BLUE,200ML,4.49,LIQUOR,"-28.00, 24.00, 48.00",0');

        $this->assertSame(['5004263874', '5764100214', '5004263875'], $row->codes);
        $this->assertSame(['00850042638743'], $row->gtins());
        $this->assertSame([], $row->invalidUpcs);
        $this->assertSame(44, $row->quantity);
    }

    public function test_codes_stay_text_and_keep_their_zeroes(): void
    {
        $row = $this->row('"0301313621, 301313621","085000040188, 85000040188, 7503013136214",A,750ML,69.99,LIQUOR,5.00,0');

        $this->assertSame(['0301313621', '301313621'], $row->codes);
        // The UPC with and without its first zero is one code.
        $this->assertSame(['00085000040188', '07503013136214'], $row->gtins());
    }

    public function test_a_code_that_is_not_a_upc_is_kept_apart(): void
    {
        $row = $this->row('1,"4444, 123-salem-100, 85000040189, 0000",A,750ML,1,WINE,1,0');

        $this->assertSame([], $row->upcs);
        $this->assertSame(['4444', '123-salem-100', '85000040189'], $row->invalidUpcs);
    }

    public function test_do_not_show_to_webstore_is_reversed(): void
    {
        $this->assertTrue($this->row('1,,A,,1.00,WINE,1,0')->isActive());
        $this->assertFalse($this->row('1,,A,,1.00,WINE,1,1')->isActive());
        $this->assertFalse($this->row('1,,A,,0.00,WINE,1,0')->isActive()); // nobody can order it for free
    }

    /** @return array<string, array{string, string}> */
    public static function unreadable(): array
    {
        return [
            'no stock code' => [',,A,,1,WINE,1,0', 'Stock Code is empty'],
            'no name' => ['1,,,,1,WINE,1,0', 'Name is empty'],
            'no price' => ['1,,A,,,WINE,1,0', 'is not a price'],
            'a negative price' => ['1,,A,,-1,WINE,1,0', 'is not a price'],
            'two prices' => ['1,,A,,"1.99, 2.99",WINE,1,0', 'is not a price'],
            'no quantity' => ['1,,A,,1,WINE,,0', 'is not a number'],
            'quantity in words' => ['1,,A,,1,WINE,"5, many",0', 'is not a number'],
            'unclear visibility' => ['1,,A,,1,WINE,1,maybe', 'is not 0 or 1'],
            'too many values' => ['1,,A, B,,1,WINE,1,0', 'more values than the header'],
            'too few values' => ['1,,A', 'is not a price'],
            'a code changed by a spreadsheet' => ['8.50000E+11,,A,,1,WINE,1,0', 'A spreadsheet program changed'],
        ];
    }

    #[DataProvider('unreadable')]
    public function test_a_row_that_can_not_be_read_says_why(string $line, string $error): void
    {
        $this->assertStringContainsString($error, (string) $this->row($line)->error);
    }

    public function test_names_with_commas_line_breaks_and_old_encodings(): void
    {
        $file = $this->read(self::HEADER."\n1,,\"GIN, \"\"DRY\"\"\nLONDON\",,\"1,299.00\",WINE,1,0\n\n2,,CH\xC2TEAU,,1,WINE,1.5,0\n");

        $this->assertSame('GIN, "DRY" LONDON', $file->rows[0]->name);
        $this->assertSame('1299.00', $file->rows[0]->price);
        $this->assertSame('CHÂTEAU', $file->rows[1]->name);
        $this->assertSame(4, $file->rows[1]->number); // the empty line counts, as in a spreadsheet
        $this->assertSame(1, $file->rows[1]->quantity);
    }

    private function row(string $line): ImportRow
    {
        return $this->read(self::HEADER."\n".$line."\n")->rows[0];
    }

    private function read(string $content): ImportFile
    {
        $path = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, $content);
        try {
            return ImportFile::read($path, new GtinNormalizer);
        } finally {
            unlink($path);
        }
    }
}
