<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\LabTest;
use App\Models\Medicine;
use App\Models\Operation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(
            $request->user()?->canAccessServicesSection(),
            403,
            'Only administrators and doctors can access the Services catalog.'
        );

        $category = strtolower(trim((string) $request->input('category', 'all')));
        if (! in_array($category, ['all', 'departments', 'diagnostics', 'procedures', 'pharmacy'], true)) {
            $category = 'all';
        }

        $search = trim((string) $request->input('q', ''));
        $items = collect();

        // 0. Dedicated `services` table if present in database
        if (Schema::hasTable('services')) {
            $rows = DB::table('services')->orderBy('id')->get();
            foreach ($rows as $row) {
                $name = $row->name ?? $row->title ?? ('Service #'.$row->id);
                $catSlug = strtolower((string) ($row->category ?? 'departments'));
                $mappedCat = match (true) {
                    str_contains($catSlug, 'lab'), str_contains($catSlug, 'diag') => 'diagnostics',
                    str_contains($catSlug, 'surg'), str_contains($catSlug, 'proc'), str_contains($catSlug, 'oper') => 'procedures',
                    str_contains($catSlug, 'pharm'), str_contains($catSlug, 'med') => 'pharmacy',
                    default => 'departments',
                };

                $price = isset($row->price) ? ('$'.number_format((float) $row->price, 2)) : (isset($row->fee) ? ('$'.number_format((float) $row->fee, 2)) : 'Standard Tariff');
                $status = ucfirst((string) ($row->status ?? 'Active'));

                $items->push([
                    'code' => 'SRV-'.str_pad((string) $row->id, 3, '0', STR_PAD_LEFT),
                    'name' => $name,
                    'category' => $mappedCat,
                    'category_label' => ucfirst($mappedCat),
                    'description' => $row->description ?? 'Clinical service offering',
                    'rate' => $price,
                    'status' => $status,
                    'badge_class' => strtolower($status) === 'inactive'
                        ? 'bg-[#F3F1EA] text-[#6E716A]'
                        : 'bg-[#EEF2EC] text-[#14241E]',
                ]);
            }
        }

        // 1. Departments / Clinical Units
        if (Schema::hasTable('departments')) {
            $departments = Department::orderBy('id')->get();
            foreach ($departments as $dept) {
                $name = $dept->name ?? $dept->title ?? ('Department #'.$dept->id);
                $desc = $dept->description ?? ($dept->code ? 'Unit code: '.$dept->code : 'Outpatient & inpatient clinical department');
                $rate = isset($dept->consultation_fee)
                    ? ('$'.number_format((float) $dept->consultation_fee, 2))
                    : 'Consultation';

                $items->push([
                    'code' => 'DEP-'.str_pad((string) $dept->id, 3, '0', STR_PAD_LEFT),
                    'name' => $name,
                    'category' => 'departments',
                    'category_label' => 'Departments',
                    'description' => $desc,
                    'rate' => $rate,
                    'status' => 'Active',
                    'badge_class' => 'bg-[#EEF2EC] text-[#14241E]',
                ]);
            }
        }

        // 2. Diagnostic / Lab Tests
        if (Schema::hasTable('lab_tests')) {
            $tests = LabTest::orderBy('id')->get();
            foreach ($tests as $test) {
                $name = $test->test_name ?? $test->name ?? $test->title ?? ('Lab Panel #'.$test->id);
                $desc = $test->description ?? ($test->sample_type ? 'Sample: '.$test->sample_type : 'Diagnostic laboratory test');
                $priceVal = $test->price ?? $test->cost ?? null;
                $rate = is_numeric($priceVal) ? ('$'.number_format((float) $priceVal, 2)) : 'Lab Tariff';

                $items->push([
                    'code' => 'LAB-'.str_pad((string) $test->id, 3, '0', STR_PAD_LEFT),
                    'name' => $name,
                    'category' => 'diagnostics',
                    'category_label' => 'Diagnostics',
                    'description' => $desc,
                    'rate' => $rate,
                    'status' => 'Available',
                    'badge_class' => 'bg-[#EBF5FB] text-[#1B4F72]',
                ]);
            }
        }

        // 3. Surgical / Procedural Offerings
        if (Schema::hasTable('operations')) {
            $ops = Operation::orderByDesc('id')->take(25)->get();
            foreach ($ops as $op) {
                $name = $op->title ?? $op->procedure_name ?? $op->name ?? ('Procedure #'.$op->id);
                $desc = $op->description ?? ($op->notes ?? 'Scheduled clinical procedure');
                $priceVal = $op->fee ?? $op->cost ?? $op->price ?? null;
                $rate = is_numeric($priceVal) ? ('$'.number_format((float) $priceVal, 2)) : 'Surgical Tariff';

                $items->push([
                    'code' => 'PRC-'.str_pad((string) $op->id, 3, '0', STR_PAD_LEFT),
                    'name' => $name,
                    'category' => 'procedures',
                    'category_label' => 'Procedures',
                    'description' => $desc,
                    'rate' => $rate,
                    'status' => ucfirst((string) ($op->status ?? 'Active')),
                    'badge_class' => 'bg-[#F3F1EA] text-[#1C1C1B]',
                ]);
            }
        }

        // 4. Pharmacy / Formulary Items
        if (Schema::hasTable('medicines')) {
            $meds = Medicine::orderBy('id')->take(30)->get();
            foreach ($meds as $med) {
                $name = $med->name ?? $med->title ?? ('Medication #'.$med->id);
                $stock = isset($med->stock_quantity)
                    ? ('Stock: '.(int) $med->stock_quantity)
                    : (isset($med->quantity) ? ('Stock: '.(int) $med->quantity) : 'Pharmacy formulary item');
                $priceVal = $med->unit_price ?? $med->price ?? null;
                $rate = is_numeric($priceVal) ? ('$'.number_format((float) $priceVal, 2)) : 'Formulary';
                $isOut = isset($med->stock_quantity) && (int) $med->stock_quantity <= 0;

                $items->push([
                    'code' => 'MED-'.str_pad((string) $med->id, 3, '0', STR_PAD_LEFT),
                    'name' => $name,
                    'category' => 'pharmacy',
                    'category_label' => 'Pharmacy',
                    'description' => $stock,
                    'rate' => $rate,
                    'status' => $isOut ? 'Out of Stock' : 'In Stock',
                    'badge_class' => $isOut ? 'bg-[#F9EAEA] text-[#8B2626]' : 'bg-[#EEF2EC] text-[#14241E]',
                ]);
            }
        }

        $counts = [
            'all' => $items->count(),
            'departments' => $items->where('category', 'departments')->count(),
            'diagnostics' => $items->where('category', 'diagnostics')->count(),
            'procedures' => $items->where('category', 'procedures')->count(),
            'pharmacy' => $items->where('category', 'pharmacy')->count(),
        ];

        $filteredItems = $items
            ->when($category !== 'all', fn ($col) => $col->where('category', $category))
            ->when($search !== '', function ($col) use ($search) {
                $needle = mb_strtolower($search);

                return $col->filter(function ($item) use ($needle) {
                    return str_contains(mb_strtolower($item['code']), $needle)
                        || str_contains(mb_strtolower($item['name']), $needle)
                        || str_contains(mb_strtolower($item['category_label']), $needle)
                        || str_contains(mb_strtolower($item['description']), $needle);
                });
            })
            ->values();

        return view('services.index', compact(
            'filteredItems',
            'counts',
            'category',
            'search'
        ));
    }
}
