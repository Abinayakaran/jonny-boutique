<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Analytics\AnalyticsReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $report = $this->report($request);

        return view('admin.analytics.index', $this->viewData($report, $request) + [
            'topViewed' => $report->topProducts('views', 15),
            'topClicked' => $report->topProducts('redirections', 15),
            'topLinks' => $report->topLinks(10),
        ]);
    }

    public function product(Request $request, Product $product): View
    {
        $report = $this->report($request, $product->id);

        return view('admin.analytics.product', $this->viewData($report, $request) + ['product' => $product]);
    }

    /** CSV export of the selected period (opens in Excel / Google Sheets). */
    public function export(Request $request): StreamedResponse
    {
        $report = $this->report($request);
        $product = $request->integer('product') ?: null;
        $rows = $report->exportRows();
        $filename = sprintf('jonny-analytics-%s-to-%s-%s.csv', $report->from->toDateString(), $report->to->toDateString(), $report->granularity);

        return response()->streamDownload(function () use ($rows, $report, $product) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows ₹ and names correctly
            fputcsv($out, ['Jonny Boutique analytics', $report->from->toDateString().' to '.$report->to->toDateString(), $product ? "Product #{$product}" : 'All products']);
            fputcsv($out, ['Redirections are clicks to a marketplace, not completed purchases. Bot traffic excluded.']);
            fputcsv($out, []);
            fputcsv($out, ['Period', 'Product views', 'Redirections', 'Amazon', 'Flipkart', 'Meesho', 'Click-through rate %']);
            foreach ($rows as $row) {
                fputcsv($out, array_values($row));
            }
            fputcsv($out, []);
            fputcsv($out, ['Top products', 'SKU', 'Views', 'Redirections', 'Amazon', 'Flipkart', 'Meesho', 'CTR %']);
            foreach ($report->topProducts('redirections', 50) as $p) {
                // Neutralise spreadsheet formula injection in product names.
                fputcsv($out, [self::csvSafe($p->name), self::csvSafe($p->sku), $p->views, $p->redirections, $p->amazon, $p->flipkart, $p->meesho, $p->ctr]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function report(Request $request, ?int $productId = null): AnalyticsReport
    {
        $data = $request->validate([
            'preset' => ['nullable', 'in:'.implode(',', array_keys(AnalyticsReport::PRESETS))],
            'from' => ['nullable', 'date', 'required_if:preset,custom', 'before_or_equal:to'],
            'to' => ['nullable', 'date', 'required_if:preset,custom', 'before_or_equal:today'],
            'granularity' => ['nullable', 'in:'.implode(',', array_keys(AnalyticsReport::GRANULARITIES))],
            'product' => ['nullable', 'integer', 'exists:products,id'],
        ]);

        $granularity = $data['granularity'] ?? 'day';
        $productId ??= $data['product'] ?? null;

        if (($data['preset'] ?? null) === 'custom') {
            $from = CarbonImmutable::parse($data['from']);
            $to = CarbonImmutable::parse($data['to']);
            // Cap ranges at 2 years to keep queries bounded.
            if ($from->diffInDays($to) > 731) {
                $from = $to->subDays(731);
            }

            return new AnalyticsReport($from, $to, $granularity, $productId);
        }

        return AnalyticsReport::preset($data['preset'] ?? '30d', $granularity, $productId);
    }

    private function viewData(AnalyticsReport $report, Request $request): array
    {
        return [
            'report' => $report,
            'preset' => $request->query('preset', '30d'),
            'totals' => $report->totalsWithChange(),
            'series' => $report->series(),
            'seriesByMarketplace' => $report->seriesByMarketplace(),
            'byMarketplace' => $report->byMarketplace(),
            'devices' => $report->devices(),
            'sources' => $report->sources(),
            'referrers' => $report->referrers(),
        ];
    }

    private static function csvSafe(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
