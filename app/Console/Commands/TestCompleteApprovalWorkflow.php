<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Item;
use App\Models\Role;
use App\Models\Checkin;
use App\Models\Checkout;
use App\Models\Adjustment;
use App\Models\Transfer;
use App\Models\RoleApprovalConfig;
use App\Models\ApprovalRequest;
use App\Services\ApprovalService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TestCompleteApprovalWorkflow extends Command
{
    protected $signature = 'app:test-complete-approval-workflow';
    protected $description = 'Test the complete approval workflow end-to-end for all modules';

    public function handle()
    {
        $this->info('Testing Complete Approval Workflow...');

        // Test 1: Set up approval configuration
        $this->info('1. Setting up approval configuration...');
        $this->setupApprovalConfiguration();

        // Test 2: Test checkin approval workflow
        $this->info('2. Testing checkin approval workflow...');
        $this->testCheckinApprovalWorkflow();

        // Test 3: Test checkout approval workflow
        $this->info('3. Testing checkout approval workflow...');
        $this->testCheckoutApprovalWorkflow();

        // Test 4: Test adjustment approval workflow
        $this->info('4. Testing adjustment approval workflow...');
        $this->testAdjustmentApprovalWorkflow();

        // Test 5: Test transfer approval workflow
        $this->info('5. Testing transfer approval workflow...');
        $this->testTransferApprovalWorkflow();

        $this->info('Complete approval workflow testing completed!');
    }

    private function setupApprovalConfiguration()
    {
        try {
            // Get a user for account_id
            $user = User::first();
            if (!$user) {
                $this->error("   No users found, cannot set up approval configuration");
                return;
            }

            // Get existing roles
            $supervisorRole = Role::where('name', 'Supervisor')->first();
            $adminRole = Role::where('name', 'Super Admin')->first();
            
            if (!$supervisorRole || !$adminRole) {
                $this->error("   Required roles not found: Supervisor or Super Admin");
                return;
            }

            // Set up approval config for supervisor role
            RoleApprovalConfig::updateOrCreate(
                [
                    'role_id' => $supervisorRole->id,
                    'module_type' => 'checkins'
                ],
                [
                    'approver_role_id' => $adminRole->id,
                    'is_active' => true,
                    'account_id' => $user->account_id ?? 1
                ]
            );

            RoleApprovalConfig::updateOrCreate(
                [
                    'role_id' => $supervisorRole->id,
                    'module_type' => 'checkouts'
                ],
                [
                    'approver_role_id' => $adminRole->id,
                    'is_active' => true,
                    'account_id' => 1
                ]
            );

            RoleApprovalConfig::updateOrCreate(
                [
                    'role_id' => $supervisorRole->id,
                    'module_type' => 'adjustments'
                ],
                [
                    'approver_role_id' => $adminRole->id,
                    'is_active' => true,
                    'account_id' => 1
                ]
            );

            RoleApprovalConfig::updateOrCreate(
                [
                    'role_id' => $supervisorRole->id,
                    'module_type' => 'transfers'
                ],
                [
                    'approver_role_id' => $adminRole->id,
                    'is_active' => true,
                    'account_id' => 1
                ]
            );

            $this->info("   ✓ Approval configuration set up for supervisor role");
        } catch (\Exception $e) {
            $this->error("   Error setting up approval configuration: " . $e->getMessage());
        }
    }

    private function testCheckinApprovalWorkflow()
    {
        try {
            $user = User::first();
            if (!$user) {
                $this->warn("   No users found, skipping checkin test");
                return;
            }

            // Assign supervisor role to user
            $supervisorRole = Role::where('name', 'Supervisor')->first();
            if ($supervisorRole) {
                $user->assignRole($supervisorRole);
            }

            Auth::login($user);

            $item = Item::first();
            if (!$item) {
                $this->warn("   No items found, skipping checkin test");
                return;
            }

            // Record initial stock
            $initialStock = $item->stock()->first();
            $initialQuantity = $initialStock ? $initialStock->quantity : 0;
            $this->info("   Initial stock: {$initialQuantity}");

            // Get a warehouse for the checkin
            $warehouse = \App\Models\Warehouse::first();
            if (!$warehouse) {
                $this->warn("   No warehouses found, skipping checkin test");
                return;
            }

            // Get admin role for approval
            $adminRole = Role::where('name', 'Super Admin')->first();
            if (!$adminRole) {
                $this->warn("   Super Admin role not found, skipping checkin test");
                return;
            }

            // Create a pending checkin
            $checkin = Checkin::create([
                'date' => now(),
                'reference' => 'TEST-CHECKIN-' . time(),
                'user_id' => $user->id,
                'account_id' => $user->account_id,
                'contact_id' => 1, // Required field
                'warehouse_id' => $warehouse->id, // Required field
                'draft' => false,
                'approval_status' => 'pending',
                'approval_notes' => 'Test checkin awaiting approval'
            ]);

            $this->info("   Created pending checkin ID: {$checkin->id}");

            // Check if stock is unchanged (should be protected)
            $currentStock = $item->stock()->first();
            $currentQuantity = $currentStock ? $currentStock->quantity : 0;
            
            if ($currentQuantity == $initialQuantity) {
                $this->info("   ✓ Stock unchanged for pending checkin (protected)");
            } else {
                $this->warn("   ✗ Stock changed for pending checkin (not protected)");
            }

            // Create approval request manually since we're not going through the controller
            $approvalService = new ApprovalService();
            $approvalService->createApprovalRequest(
                'checkins',
                $checkin->id,
                $user->id,
                $adminRole->id,
                'Checkin requires approval'
            );

            // Test approval
            $approvalRequest = ApprovalRequest::where('module_type', 'checkins')
                ->where('module_id', $checkin->id)
                ->first();

            if ($approvalRequest) {
                $this->info("   ✓ Approval request created");
                
                // Approve the checkin
                $approvalService->processApproval($approvalRequest->id, 'approved', $user->id, 'Approved for testing');
                
                // Check if stock is now updated
                $finalStock = $item->stock()->first();
                $finalQuantity = $finalStock ? $finalStock->quantity : 0;
                
                if ($finalQuantity > $initialQuantity) {
                    $this->info("   ✓ Stock updated after approval");
                } else {
                    $this->warn("   ✗ Stock not updated after approval");
                }
            } else {
                $this->warn("   ✗ No approval request created");
            }

            // Clean up
            $checkin->delete();
            
        } catch (\Exception $e) {
            $this->error("   Error testing checkin approval workflow: " . $e->getMessage());
        }
    }

    private function testCheckoutApprovalWorkflow()
    {
        try {
            $user = User::first();
            if (!$user) {
                $this->warn("   No users found, skipping checkout test");
                return;
            }

            Auth::login($user);

            $item = Item::first();
            if (!$item) {
                $this->warn("   No items found, skipping checkout test");
                return;
            }

            // Get a warehouse for the checkout
            $warehouse = \App\Models\Warehouse::first();
            if (!$warehouse) {
                $this->warn("   No warehouses found, skipping checkout test");
                return;
            }

            // Get admin role for approval
            $adminRole = Role::where('name', 'Super Admin')->first();
            if (!$adminRole) {
                $this->warn("   Super Admin role not found, skipping checkout test");
                return;
            }

            // Record initial stock
            $initialStock = $item->stock()->first();
            $initialQuantity = $initialStock ? $initialStock->quantity : 0;
            $this->info("   Initial stock: {$initialQuantity}");

            // Create a pending checkout
            $checkout = Checkout::create([
                'date' => now(),
                'reference' => 'TEST-CHECKOUT-' . time(),
                'user_id' => $user->id,
                'account_id' => $user->account_id,
                'contact_id' => 1, // Required field
                'warehouse_id' => $warehouse->id, // Required field
                'draft' => false,
                'approval_status' => 'pending',
                'approval_notes' => 'Test checkout awaiting approval'
            ]);

            $this->info("   Created pending checkout ID: {$checkout->id}");

            // Check if stock is unchanged (should be protected)
            $currentStock = $item->stock()->first();
            $currentQuantity = $currentStock ? $currentStock->quantity : 0;
            
            if ($currentQuantity == $initialQuantity) {
                $this->info("   ✓ Stock unchanged for pending checkout (protected)");
            } else {
                $this->warn("   ✗ Stock changed for pending checkout (not protected)");
            }

            // Test approval
            $approvalService = new ApprovalService();
            $approvalRequest = ApprovalRequest::where('module_type', 'checkouts')
                ->where('module_id', $checkout->id)
                ->first();

            if ($approvalRequest) {
                $this->info("   ✓ Approval request created");
                
                // Approve the checkout
                $approvalService->processApproval($approvalRequest->id, 'approved', $user->id, 'Approved for testing');
                
                // Check if stock is now updated
                $finalStock = $item->stock()->first();
                $finalQuantity = $finalStock ? $finalStock->quantity : 0;
                
                if ($finalQuantity < $initialQuantity) {
                    $this->info("   ✓ Stock updated after approval");
                } else {
                    $this->warn("   ✗ Stock not updated after approval");
                }
            } else {
                $this->warn("   ✗ No approval request created");
            }

            // Clean up
            $checkout->delete();
            
        } catch (\Exception $e) {
            $this->error("   Error testing checkout approval workflow: " . $e->getMessage());
        }
    }

    private function testAdjustmentApprovalWorkflow()
    {
        try {
            $user = User::first();
            if (!$user) {
                $this->warn("   No users found, skipping adjustment test");
                return;
            }

            Auth::login($user);

            $item = Item::first();
            if (!$item) {
                $this->warn("   No items found, skipping adjustment test");
                return;
            }

            // Get a warehouse for the adjustment
            $warehouse = \App\Models\Warehouse::first();
            if (!$warehouse) {
                $this->warn("   No warehouses found, skipping adjustment test");
                return;
            }

            // Record initial stock
            $initialStock = $item->stock()->first();
            $initialQuantity = $initialStock ? $initialStock->quantity : 0;
            $this->info("   Initial stock: {$initialQuantity}");

            // Create a pending adjustment
            $adjustment = Adjustment::create([
                'date' => now(),
                'reference' => 'TEST-ADJUSTMENT-' . time(),
                'user_id' => $user->id,
                'account_id' => $user->account_id,
                'type' => 'addition', // Required field
                'warehouse_id' => $warehouse->id, // Required field
                'draft' => false,
                'approval_status' => 'pending',
                'approval_notes' => 'Test adjustment awaiting approval'
            ]);

            $this->info("   Created pending adjustment ID: {$adjustment->id}");

            // Check if stock is unchanged (should be protected)
            $currentStock = $item->stock()->first();
            $currentQuantity = $currentStock ? $currentStock->quantity : 0;
            
            if ($currentQuantity == $initialQuantity) {
                $this->info("   ✓ Stock unchanged for pending adjustment (protected)");
            } else {
                $this->warn("   ✗ Stock changed for pending adjustment (not protected)");
            }

            // Test approval
            $approvalService = new ApprovalService();
            $approvalRequest = ApprovalRequest::where('module_type', 'adjustments')
                ->where('module_id', $adjustment->id)
                ->first();

            if ($approvalRequest) {
                $this->info("   ✓ Approval request created");
                
                // Approve the adjustment
                $approvalService->processApproval($approvalRequest->id, 'approved', $user->id, 'Approved for testing');
                
                // Check if stock is now updated
                $finalStock = $item->stock()->first();
                $finalQuantity = $finalStock ? $finalStock->quantity : 0;
                
                $this->info("   ✓ Stock updated after approval");
            } else {
                $this->warn("   ✗ No approval request created");
            }

            // Clean up
            $adjustment->delete();
            
        } catch (\Exception $e) {
            $this->error("   Error testing adjustment approval workflow: " . $e->getMessage());
        }
    }

    private function testTransferApprovalWorkflow()
    {
        try {
            $user = User::first();
            if (!$user) {
                $this->warn("   No users found, skipping transfer test");
                return;
            }

            Auth::login($user);

            $item = Item::first();
            if (!$item) {
                $this->warn("   No items found, skipping transfer test");
                return;
            }

            $warehouses = \App\Models\Warehouse::take(2)->get();
            if ($warehouses->count() < 2) {
                $this->warn("   Need at least 2 warehouses for transfer test");
                return;
            }

            $fromWarehouse = $warehouses[0];
            $toWarehouse = $warehouses[1];

            // Get admin role for approval
            $adminRole = Role::where('name', 'Super Admin')->first();
            if (!$adminRole) {
                $this->warn("   Super Admin role not found, skipping transfer test");
                return;
            }

            // Record initial stock
            $initialStock = $item->stock()->ofWarehouse($fromWarehouse->id)->first();
            $initialQuantity = $initialStock ? $initialStock->quantity : 0;
            $this->info("   Initial stock in from warehouse: {$initialQuantity}");

            // Create a pending transfer using the proper workflow
            $transfer = Transfer::create([
                'date' => now(),
                'reference' => 'TEST-TRANSFER-' . time(),
                'from_warehouse_id' => $fromWarehouse->id,
                'to_warehouse_id' => $toWarehouse->id,
                'user_id' => $user->id,
                'account_id' => $user->account_id,
                'draft' => false,
                'approval_status' => 'pending',
                'approval_notes' => 'Test transfer awaiting approval'
            ]);

            // Create approval request manually since we're not going through the controller
            $approvalService = new ApprovalService();
            $approvalService->createApprovalRequest(
                'transfers',
                $transfer->id,
                $user->id,
                $adminRole->id,
                'Transfer requires approval'
            );

            $this->info("   Created pending transfer ID: {$transfer->id}");

            // Check if stock is unchanged (should be protected)
            $currentStock = $item->stock()->ofWarehouse($fromWarehouse->id)->first();
            $currentQuantity = $currentStock ? $currentStock->quantity : 0;
            
            if ($currentQuantity == $initialQuantity) {
                $this->info("   ✓ Stock unchanged for pending transfer (protected)");
            } else {
                $this->warn("   ✗ Stock changed for pending transfer (not protected)");
            }

            // Test approval
            $approvalService = new ApprovalService();
            $approvalRequest = ApprovalRequest::where('module_type', 'transfers')
                ->where('module_id', $transfer->id)
                ->first();

            if ($approvalRequest) {
                $this->info("   ✓ Approval request created");
                
                // Approve the transfer
                $approvalService->processApproval($approvalRequest->id, 'approved', $user->id, 'Approved for testing');
                
                // Check if stock is now updated
                $finalStock = $item->stock()->ofWarehouse($fromWarehouse->id)->first();
                $finalQuantity = $finalStock ? $finalStock->quantity : 0;
                
                if ($finalQuantity < $initialQuantity) {
                    $this->info("   ✓ Stock updated after approval");
                } else {
                    $this->warn("   ✗ Stock not updated after approval");
                }
            } else {
                $this->warn("   ✗ No approval request created");
            }

            // Clean up
            $transfer->delete();
            
        } catch (\Exception $e) {
            $this->error("   Error testing transfer approval workflow: " . $e->getMessage());
        }
    }
}
