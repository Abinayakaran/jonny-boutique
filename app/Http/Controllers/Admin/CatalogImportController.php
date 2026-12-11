<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Marketplace;
use App\Http\Controllers\Controller;
use App\Models\CatalogImport;
use App\Models\MarketplaceConnection;
use App\Services\Catalog\CatalogImporter;
use App\Services\Catalog\SpreadsheetReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CatalogImportController extends Controller
{
    public function index(): View
    {
        return view('admin.imports.index', [
            'imports' => CatalogImport::with('user:id,name')->latest('id')->limit(25)->get(),
            'connections' => collect(Marketplace::cases())->mapWithKeys(fn ($m) => [$m->value => MarketplaceConnection::for($m)]),
            'xlsx' => SpreadsheetReader::supportsXlsx(),
        ]);
    }

    public function store(Request $request, SpreadsheetReader $reader, CatalogImporter $importer): RedirectResponse
    {
        $types = SpreadsheetReader::supportsXlsx() ? 'csv,txt,xlsx' : 'csv,txt';
        $request->validate(['file' => ['required', 'file', "mimes:{$types}", 'max:5120']], [
            'file.mimes' => SpreadsheetReader::supportsXlsx() ? 'Upload a .csv or .xlsx file.' : 'Upload a .csv file (in Excel: File › Save as › CSV UTF-8).',
        ]);

        $file = $request->file('file');

        try {
            $import = $importer->stage(
                $reader->rows($file->getRealPath(), $file->getClientOriginalExtension()),
                'csv',
                $request->user(),
                mb_substr(basename($file->getClientOriginalName()), 0, 200),
            );
        } catch (RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return redirect()->route('admin.imports.show', $import)->with('success', "{$import->total_rows} rows read. Review them, then import the ones you want.");
    }

    public function show(Request $request, CatalogImport $import): View
    {
        $filter = $request->validate(['status' => ['nullable', Rule::in(['new', 'existing', 'invalid', 'duplicate', 'applied'])]])['status'] ?? null;

        $rows = $import->rows()->with('product:id,name,slug,status')
            ->when($filter === 'applied', fn ($q) => $q->whereNotNull('applied_at'))
            ->when($filter && $filter !== 'applied', fn ($q) => $q->where('match_status', $filter)->whereNull('applied_at'))
            ->paginate(100)->withQueryString();

        return view('admin.imports.show', [
            'import' => $import,
            'rows' => $rows,
            'filter' => $filter,
            'counts' => $import->rows()->selectRaw("match_status, SUM(applied_at IS NULL) pending, SUM(applied_at IS NOT NULL) applied")->groupBy('match_status')->get()->keyBy('match_status'),
        ]);
    }

    public function apply(Request $request, CatalogImport $import, CatalogImporter $importer): RedirectResponse
    {
        $data = $request->validate(['rows' => ['required', 'array', 'max:500'], 'rows.*' => ['integer']], ['rows.required' => 'Select at least one row to import.']);
        $result = $importer->apply($import, $data['rows']);

        $parts = array_filter([
            $result['created'] ? "{$result['created']} draft product(s) created" : null,
            $result['updated'] ? "{$result['updated']} product(s) updated" : null,
            $result['skipped'] ? "{$result['skipped']} skipped" : null,
        ]);

        return redirect()->route('admin.imports.show', $import)->with('success', ($parts ? implode(', ', $parts) : 'Nothing to import').'. New products are drafts — add photos and publish them from Products.');
    }

    public function destroy(CatalogImport $import): RedirectResponse
    {
        $import->delete();

        return redirect()->route('admin.imports.index')->with('success', 'Import discarded. Products already imported are not affected.');
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, CatalogImporter::header());
            $example = array_fill_keys(CatalogImporter::header(), '');
            $example = array_merge($example, [
                'sku' => 'JB-EXAMPLE-01', 'name' => 'Example Cotton Kurta', 'category' => 'Kurtas', 'gender' => 'women',
                'short_description' => 'Delete this example row before importing.', 'fabric' => 'Cotton', 'colour' => 'Sage Green',
                'colour_hex' => '#5b7f6c', 'mrp' => '1499', 'sizes' => 'S|M|L|XL',
                'amazon_url' => 'https://www.amazon.in/dp/B0EXAMPLE1', 'amazon_price' => '899', 'amazon_id' => 'B0EXAMPLE1', 'amazon_in_stock' => 'yes',
            ]);
            fputcsv($out, array_values($example));
            fclose($out);
        }, 'jonny-catalogue-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function export(CatalogImporter $importer): StreamedResponse
    {
        return response()->streamDownload(function () use ($importer) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($importer->exportRows() as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, 'jonny-catalogue-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
