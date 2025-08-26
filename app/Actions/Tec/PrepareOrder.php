<?php

namespace App\Actions\Tec;

use App\Models\Checkin;
use App\Actions\Tec\OrderData;
use Illuminate\Support\Facades\DB;

class PrepareOrder
{
    protected $attachments;

    protected $data;

    protected $form;

    protected $model;

    protected $updating;

    public function __construct($data, $attachments, $model, $updating = false)
    {
        $this->data = $data;
        $this->model = $model;
        $this->updating = $updating;
        $this->attachments = $attachments;
    }

    public function process()
    {
        // Process the data using OrderData to set warehouse_id and other required fields
        $this->data = (new OrderData())($this->data, $this->model);
        
        // Always ensure account_id is preserved - this is critical
        if (isset($this->data['account_id'])) {
            // Keep the account_id from the data
        } elseif ($this->model->account_id) {
            // Use the model's account_id if data doesn't have it
            $this->data['account_id'] = $this->model->account_id;
        } else {
            // Fallback to account_id = 1 if neither has it
            $this->data['account_id'] = 1;
        }
        
        // Ensure all items have account_id set
        if (isset($this->data['items']) && is_array($this->data['items'])) {
            foreach ($this->data['items'] as &$item) {
                if (!isset($item['account_id'])) {
                    $item['account_id'] = $this->data['account_id'];
                }
            }
        }
        
        return $this;
    }

    public function save()
    {
        DB::transaction(function () {
            // Final safety check - ensure account_id is always set
            if (!isset($this->data['account_id'])) {
                $this->data['account_id'] = 1;
            }
            
            $this->model->fill($this->data)->save();
            $relation_children = [];
            $relation_children[] = ['field' => 'id', 'relation' => 'serials', 'sync' => true, 'assoc' => false];
            $relation_children[] = ['field' => 'id', 'relation' => 'variations', 'sync' => true, 'assoc' => false];
            $this->model->syncHasMany($this->data['items'], 'items', 'id', true, $relation_children, ($this->model instanceof Checkin));
            $this->model->saveAttachments($this->attachments);
            $this->model->refresh();
        }, 2);

        return $this->model;
    }
}
