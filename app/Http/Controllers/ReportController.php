<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Inertia\Inertia;
use App\Models\Checkin;
use App\Models\Contact;
use App\Models\Category;
use App\Models\Checkout;
use App\Models\Transfer;
use App\Models\Warehouse;
use App\Models\Adjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Resources\CheckinCollection;
use App\Http\Resources\CheckoutCollection;
use App\Http\Resources\TransferCollection;
use App\Http\Resources\AdjustmentCollection;
use App\Http\Resources\SupplierCollection;

class ReportController extends Controller
{
    public function adjustment(Request $request)
    {
        $filters = $request->all('start_date', 'end_date', 'start_created_at', 'end_created_at', 'reference', 'user_id', 'warehouse_id', 'draft', 'trashed', 'category_id');

        return Inertia::render('Report/Adjustment', [
            'filters'     => $filters,
            'users'       => User::ofAccount()->get(),
            'categories'  => Category::ofAccount()->get(),
            'warehouses'  => Warehouse::ofAccount()->active()->get(),
            'contacts'    => Contact::ofAccount()->get(),
            'adjustments' => new AdjustmentCollection(
                Adjustment::with(['warehouse', 'user'])->reportFilter($filters)->orderByDesc('id')->paginate()->withQueryString()
            ),
        ]);
    }

    public function checkin(Request $request)
    {
        $filters = $request->all('start_date', 'end_date', 'start_created_at', 'end_created_at', 'reference', 'contact_id', 'user_id', 'warehouse_id', 'draft', 'trashed', 'category_id');

        return Inertia::render('Report/Checkin', [
            'filters'    => $filters,
            'users'      => User::ofAccount()->get(),
            'contacts'   => Contact::ofAccount()->get(),
            'categories' => Category::ofAccount()->get(),
            'warehouses' => Warehouse::ofAccount()->active()->get(),
            'checkins'   => new CheckinCollection(
                Checkin::with(['contact', 'warehouse', 'user'])->reportFilter($filters)->orderByDesc('id')->paginate()->withQueryString()
            ),
        ]);
    }

    public function checkout(Request $request)
    {
        $filters = $request->all('start_date', 'end_date', 'start_created_at', 'end_created_at', 'reference', 'contact_id', 'user_id', 'warehouse_id', 'draft', 'trashed', 'category_id');

        return Inertia::render('Report/Checkout', [
            'filters'    => $filters,
            'users'      => User::ofAccount()->get(),
            'contacts'   => Contact::ofAccount()->get(),
            'categories' => Category::ofAccount()->get(),
            'warehouses' => Warehouse::ofAccount()->active()->get(),
            'checkouts'  => new CheckoutCollection(
                Checkout::with(['contact', 'warehouse', 'user'])->reportFilter($filters)->orderByDesc('id')->paginate()->withQueryString()
            ),
        ]);
    }

    public function index()
    {
        $data = Item::selectRaw('COUNT(*) as items')->without('unit')
            ->addSelect(['contacts' => Contact::selectRaw('COUNT(*) as contacts')])
            ->addSelect(['categories' => Category::selectRaw('COUNT(*) as categories')])
            ->addSelect(['warehouses' => Warehouse::selectRaw('COUNT(*) as warehouses')])
            ->addSelect(['checkins' => Checkin::selectRaw('COUNT(*) as checkins')])
            ->addSelect(['checkouts' => Checkout::selectRaw('COUNT(*) as checkouts')])
            ->addSelect(['transfers' => Transfer::selectRaw('COUNT(*) as transfers')])
            ->addSelect(['adjustments' => Adjustment::selectRaw('COUNT(*) as adjustments')])
            ->addSelect(['units' => Unit::selectRaw('COUNT(*) as units')])
            ->addSelect(['users' => User::selectRaw('COUNT(*) as users')])
            ->addSelect(['roles' => Role::selectRaw('COUNT(*) as roles')])
            ->first();

        return Inertia::render('Report/Index', ['data' => $data]);
    }

    public function transfer(Request $request)
    {
        $filters = $request->all('start_date', 'end_date', 'start_created_at', 'end_created_at', 'reference', 'from_warehouse_id', 'user_id', 'to_warehouse_id', 'draft', 'trashed', 'category_id');

        return Inertia::render('Report/Transfer', [
            'filters'    => $filters,
            'users'      => User::ofAccount()->get(),
            'categories' => Category::ofAccount()->get(),
            'warehouses' => Warehouse::ofAccount()->active()->get(),
            'contacts'   => Contact::ofAccount()->get(),
            'transfers'  => new TransferCollection(
                Transfer::with(['fromWarehouse', 'toWarehouse', 'user'])->reportFilter($filters)->orderByDesc('id')->paginate()->withQueryString()
            ),
        ]);
    }

    public function supplier(Request $request)
    {
        // Get suppliers with their transactions
        $suppliers = Contact::ofAccount()
            ->orderBy('name')
            ->paginate()
            ->through(function ($supplier) {
                // Load checkins with filters and only paid status
                $supplier->checkins = Checkin::where('contact_id', $supplier->id)
                    ->where('account_id', $supplier->account_id)
                    ->where('payment_status', 'paid')
                    ->with(['items' => function($query) {
                        $query->select('id', 'checkin_id', 'item_id', 'quantity', 'price')
                            ->with(['item' => function($q) {
                                $q->select('id', 'name');
                            }]);
                    }])
                    ->get();

                // Log first checkin data for debugging
                if ($supplier->checkins->isNotEmpty()) {
                    \Log::info('First Checkin Data:', [
                        'checkin_id' => $supplier->checkins->first()->id,
                        'items' => $supplier->checkins->first()->items->map(function($item) {
                            return [
                                'id' => $item->id,
                                'quantity' => $item->quantity,
                                'raw_price' => $item->getRawOriginal('price'),
                                'price' => $item->price,
                                'item_name' => $item->item->name
                            ];
                        })
                    ]);
                }

                // Transform checkins data
                $supplier->checkins = $supplier->checkins->map(function($checkin) {
                    return [
                        'id' => $checkin->id,
                        'reference' => $checkin->reference,
                        'date' => $checkin->date,
                        'items' => $checkin->items->map(function($item) {
                            return [
                                'id' => $item->id,
                                'name' => $item->item->name,
                                'quantity' => $item->quantity,
                                'price' => $item->getRawOriginal('price') ?? 0
                            ];
                        })
                    ];
                });

                // Load checkouts with filters
                $supplier->checkouts = Checkout::where('contact_id', $supplier->id)
                    ->where('account_id', $supplier->account_id)
                    // ->withTrashed() // Uncomment to include soft deleted records
                    ->with(['items' => function($query) {
                        $query->select('id', 'checkout_id', 'item_id', 'quantity')
                            ->with(['item' => function($q) {
                                $q->select('id', 'name', 'price');
                            }]);
                    }])
                    ->get();

                // Log checkout data for debugging
                \Log::info('Checkout Data for Supplier:', [
                    'supplier_id' => $supplier->id,
                    'total_checkouts' => $supplier->checkouts->count(),
                    'checkouts' => $supplier->checkouts->map(function($checkout) {
                        return [
                            'id' => $checkout->id,
                            'reference' => $checkout->reference,
                            'approval_status' => $checkout->approval_status,
                            'deleted_at' => $checkout->deleted_at,
                            'items_count' => $checkout->items->count(),
                            'items' => $checkout->items->map(function($item) {
                                return [
                                    'id' => $item->id,
                                    'quantity' => $item->quantity,
                                    'item_name' => $item->item->name,
                                    'raw_price' => $item->item->getRawOriginal('price'),
                                    'price' => $item->item->price
                                ];
                            })
                        ];
                    })
                ]);

                // Transform checkouts data
                $supplier->checkouts = $supplier->checkouts->map(function($checkout) {
                    return [
                        'id' => $checkout->id,
                        'reference' => $checkout->reference,
                        'date' => $checkout->date,
                        'items' => $checkout->items->map(function($item) {
                            return [
                                'id' => $item->id,
                                'name' => $item->item->name,
                                'quantity' => $item->quantity,
                                'price' => $item->item->getRawOriginal('price') ?? 0
                            ];
                        })
                    ];
                });

                return $supplier;
            });

        // Log the first supplier's data for debugging
        if ($suppliers->isNotEmpty()) {
            \Log::info('First Supplier Data:', [
                'supplier_id' => $suppliers->first()->id,
                'checkins_count' => count($suppliers->first()->checkins),
                'checkouts_count' => count($suppliers->first()->checkouts),
                'first_checkin' => $suppliers->first()->checkins[0] ?? null,
                'first_checkout' => $suppliers->first()->checkouts[0] ?? null
            ]);
        }

        return Inertia::render('Report/Supplier', [
            'suppliers' => $suppliers
        ]);
    }

    public function checkinCsv(Request $request)
    {
        // Get the selected supplier ID from the request
        $supplierId = $request->query('supplier_id');
        
        if (!$supplierId) {
            return response()->json(['error' => 'No supplier selected'], 400);
        }

        // Get the supplier details
        $supplier = Contact::ofAccount()->findOrFail($supplierId);
        
        // Create a unique filename
        $safeSupplierName = preg_replace('/[^a-zA-Z0-9]/', '_', $supplier->name);
        $filename = "checkin_report_{$safeSupplierName}_" . date('Y-m-d_His') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ];

        $callback = function() use ($supplier) {
            $file = fopen('php://output', 'w');
            
            // Add CSV headers
            fputcsv($file, ["Checkin Report for: {$supplier->name}"]);
            fputcsv($file, ['Reference Number', 'Supplier Name', 'Price', 'Date']);

            // Get checkins for this supplier
            $checkins = Checkin::where('contact_id', $supplier->id)
                ->where('account_id', $supplier->account_id)
                ->with(['items', 'contact'])
                ->get();

            foreach ($checkins as $checkin) {
                $totalPrice = $checkin->items->sum(function($item) {
                    return $item->price * $item->quantity;
                });

                fputcsv($file, [
                    $checkin->reference,
                    $supplier->name,
                    $totalPrice,
                    $checkin->date
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function checkoutCsv(Request $request)
    {
        // Get the selected supplier ID from the request
        $supplierId = $request->query('supplier_id');
        
        if (!$supplierId) {
            return response()->json(['error' => 'No supplier selected'], 400);
        }

        // Get the supplier details
        $supplier = Contact::ofAccount()->findOrFail($supplierId);
        
        // Create a unique filename
        $safeSupplierName = preg_replace('/[^a-zA-Z0-9]/', '_', $supplier->name);
        $filename = "checkout_report_{$safeSupplierName}_" . date('Y-m-d_His') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ];

        $callback = function() use ($supplier) {
            $file = fopen('php://output', 'w');
            
            // Add CSV headers
            fputcsv($file, ["Checkout Report for: {$supplier->name}"]);
            fputcsv($file, ['Reference Number', 'Supplier Name', 'Price', 'Date']);

            // Get checkouts for this supplier
            $checkouts = Checkout::where('contact_id', $supplier->id)
                ->where('account_id', $supplier->account_id)
                ->with(['items.item', 'contact'])
                ->get();

            foreach ($checkouts as $checkout) {
                $totalPrice = $checkout->items->sum(function($item) {
                    return ($item->item->price ?? 0) * $item->quantity;
                });

                fputcsv($file, [
                    $checkout->reference,
                    $supplier->name,
                    $totalPrice,
                    $checkout->date
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function adjustmentCsv(Request $request)
    {
        try {
            \Log::info('Starting adjustment CSV generation', [
                'supplier_id' => $request->query('supplier_id'),
                'account_id' => auth()->user()->account_id
            ]);
            // Get the selected supplier ID from the request
            $supplierId = $request->query('supplier_id');
            
            if (!$supplierId) {
                return response()->json(['error' => 'No supplier selected'], 400);
            }

            // Get the supplier details
            $supplier = Contact::ofAccount()->findOrFail($supplierId);
            
            // Create a unique filename
            $safeSupplierName = preg_replace('/[^a-zA-Z0-9]/', '_', $supplier->name);
            $filename = "adjustment_report_{$safeSupplierName}_" . date('Y-m-d_His') . '.csv';
            
            // Create CSV content
            $csvContent = "";
            $handle = fopen('php://temp', 'r+');
            
            // Add CSV headers
            fputcsv($handle, ["Adjustment Report for: {$supplier->name}"]);
            fputcsv($handle, ['Reference Number', 'Supplier Name', 'Price', 'Date']);

            // Get adjustments for this supplier
            $adjustments = Adjustment::where('account_id', $supplier->account_id)
                ->with(['items.item'])
                ->get();

            \Log::info('Found adjustments', [
                'count' => $adjustments->count(),
                'supplier_name' => $supplier->name,
                'account_id' => $supplier->account_id
            ]);

            foreach ($adjustments as $adjustment) {
                $totalPrice = $adjustment->items->sum(function($item) {
                    return ($item->item->price ?? 0) * $item->quantity;
                });

                fputcsv($handle, [
                    $adjustment->reference,
                    $supplier->name,
                    $totalPrice,
                    $adjustment->date
                ]);
            }

            rewind($handle);
            $csvContent = stream_get_contents($handle);
            fclose($handle);

            return response($csvContent)
                ->header('Content-Type', 'text/csv')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"')
                ->header('Cache-Control', 'no-store, no-cache')
                ->header('Pragma', 'no-cache')
                ->header('Expires', '0');
        } catch (\Exception $e) {
            \Log::error('Error generating adjustment CSV: ' . $e->getMessage(), [
                'exception' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'Failed to generate CSV: ' . $e->getMessage()], 500);
        }
    }

    public function transferCsv(Request $request)
    {
        try {
            \Log::info('Starting transfer CSV generation', [
                'supplier_id' => $request->query('supplier_id'),
                'account_id' => auth()->user()->account_id
            ]);
            // Get the selected supplier ID from the request
            $supplierId = $request->query('supplier_id');
            
            if (!$supplierId) {
                return response()->json(['error' => 'No supplier selected'], 400);
            }

            // Get the supplier details
            $supplier = Contact::ofAccount()->findOrFail($supplierId);
            
            // Create a unique filename
            $safeSupplierName = preg_replace('/[^a-zA-Z0-9]/', '_', $supplier->name);
            $filename = "transfer_report_{$safeSupplierName}_" . date('Y-m-d_His') . '.csv';
            
            // Create CSV content
            $csvContent = "";
            $handle = fopen('php://temp', 'r+');
            
            // Add CSV headers
            fputcsv($handle, ["Transfer Report for: {$supplier->name}"]);
            fputcsv($handle, ['Reference Number', 'Supplier Name', 'Price', 'Date']);

            // Get transfers for this supplier
            $transfers = Transfer::where('account_id', $supplier->account_id)
                ->with(['items.item'])
                ->get();

            \Log::info('Found transfers', [
                'count' => $transfers->count(),
                'supplier_name' => $supplier->name,
                'account_id' => $supplier->account_id
            ]);

            foreach ($transfers as $transfer) {
                $totalPrice = $transfer->items->sum(function($item) {
                    return ($item->item->price ?? 0) * $item->quantity;
                });

                fputcsv($handle, [
                    $transfer->reference,
                    $supplier->name,
                    $totalPrice,
                    $transfer->date
                ]);
            }

            rewind($handle);
            $csvContent = stream_get_contents($handle);
            fclose($handle);

            return response($csvContent)
                ->header('Content-Type', 'text/csv')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"')
                ->header('Cache-Control', 'no-store, no-cache')
                ->header('Pragma', 'no-cache')
                ->header('Expires', '0');
        } catch (\Exception $e) {
            \Log::error('Error generating transfer CSV: ' . $e->getMessage(), [
                'exception' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'Failed to generate CSV: ' . $e->getMessage()], 500);
        }
    }

    public function supplierCsv(Request $request)
    {
        // Get the selected supplier ID from the request
        $supplierId = $request->query('supplier_id');
        
        if (!$supplierId) {
            return response()->json(['error' => 'No supplier selected'], 400);
        }

        // Get the supplier details
        $supplier = Contact::ofAccount()->findOrFail($supplierId);
        
        // Create a unique filename using supplier name and date
        $safeSupplierName = preg_replace('/[^a-zA-Z0-9]/', '_', $supplier->name); // Replace special chars with underscore
        $filename = "supplier_report_{$safeSupplierName}_" . date('Y-m-d_His') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ];

        $callback = function() use ($supplier) {
            $file = fopen('php://output', 'w');
            
            // Add CSV headers with supplier info
            fputcsv($file, ["Supplier Report for: {$supplier->name}"]);
            fputcsv($file, ['Reference Number', 'Debit (Approved Check-ins)', 'Credit (All Check-outs)', 'Date']);

            // Get approved check-ins (debits) for this supplier
            $checkins = Checkin::where('contact_id', $supplier->id)
                ->where('account_id', $supplier->account_id)
                ->where('payment_status', 'paid')
                ->with(['items'])
                ->get();

            // Get all check-outs (credits) for this supplier
            $checkouts = Checkout::where('contact_id', $supplier->id)
                ->where('account_id', $supplier->account_id)
                ->with(['items'])
                ->get();

            // Process each checkin
            foreach ($checkins as $checkin) {
                $debitAmount = $checkin->items->sum(function($item) {
                    return $item->price * $item->quantity;
                });

                fputcsv($file, [
                    $checkin->reference,
                    $debitAmount,
                    0, // No credit for check-ins
                    $checkin->date
                ]);
            }

            // Process each checkout
            foreach ($checkouts as $checkout) {
                $creditAmount = $checkout->items->sum(function($item) {
                    return ($item->item->price ?? 0) * $item->quantity;
                });

                fputcsv($file, [
                    $checkout->reference,
                    0, // No debit for check-outs
                    $creditAmount,
                    $checkout->date
                ]);
            }

            // Add totals
            $totalDebit = $checkins->sum(function($checkin) {
                return $checkin->items->sum(function($item) {
                    return $item->price * $item->quantity;
                });
            });

            $totalCredit = $checkouts->sum(function($checkout) {
                return $checkout->items->sum(function($item) {
                    return ($item->item->price ?? 0) * $item->quantity;
                });
            });

            // Add empty row before totals
            fputcsv($file, []);
            fputcsv($file, ['Total', $totalDebit, $totalCredit, '']);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
