<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Actions\Tec\PrepareOrder;
use App\Models\Checkin;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class TestPrepareOrder extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:test-prepare-order';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('=== TESTING PREPARE ORDER ===');
        
        // Set up fake user context for testing
        $user = User::first();
        if (!$user) {
            $this->error('No users found in database');
            return;
        }
        Auth::login($user);
        $this->info('Authenticated as user: ' . $user->name);
        
        // Test data
        $data = [
            'date' => now()->format('Y-m-d'),
            'contact_id' => 1,
            'warehouse_id' => 1,
            'reference' => 'TEST-001',
            'draft' => false,
            'items' => [
                [
                    'item_id' => 1,
                    'quantity' => 1,
                    'price' => 0,
                    'unit_id' => 1,
                    'weight' => 0,
                    'selected' => [
                        'serials' => [],
                        'variations' => []
                    ]
                ]
            ]
        ];
        
        $this->info('Creating PrepareOrder instance...');
        $prepareOrder = new PrepareOrder($data, [], new Checkin());
        
        $this->info('Processing data...');
        $prepareOrder->process();
        
        $this->info('Saving...');
        $result = $prepareOrder->save();
        
        $this->info('=== RESULT ===');
        $this->info('Result class: ' . get_class($result));
        $this->info('Result ID: ' . ($result->id ?? 'NO ID'));
        $this->info('Result data: ' . json_encode($result->toArray()));
        
        if ($result instanceof Checkin) {
            $this->info('✅ SUCCESS: Result is a Checkin model');
        } else {
            $this->error('❌ FAILED: Result is NOT a Checkin model');
        }
        
        if (isset($result->id)) {
            $this->info('✅ SUCCESS: Result has an ID: ' . $result->id);
        } else {
            $this->error('❌ FAILED: Result has NO ID');
        }
    }
}
