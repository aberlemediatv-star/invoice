<?php

namespace App\Services\Companies;

use App\Models\CloudImportConnection;
use App\Models\Company;
use App\Models\CostCenter;
use App\Models\Invoice;
use App\Models\Portal;
use App\Models\QuickbooksConnection;
use App\Models\Supplier;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CompanyMergeService
{
    /**
     * Merge $source into $target (e.g. duplicate legal entities, coworking locations). Deletes $source after moving data.
     *
     * @throws InvalidArgumentException
     */
    public function mergeCompanies(Company $source, Company $target, User $actor): void
    {
        if ($source->is($target)) {
            throw new InvalidArgumentException(__('Select a target company.'));
        }

        if (! $actor->companies()->where('companies.id', $source->id)->exists()
            || ! $actor->companies()->where('companies.id', $target->id)->exists()) {
            throw new InvalidArgumentException(__('You must belong to both companies.'));
        }

        $sourceId = $source->id;
        $targetId = $target->id;

        $invoiceIdsToSync = Invoice::query()->where('company_id', $sourceId)->pluck('id')->all();

        Invoice::withoutSyncingToSearch(function () use ($sourceId, $targetId, $source): void {
            DB::transaction(function () use ($sourceId, $targetId, $source): void {
                $this->mergePortals($sourceId, $targetId);
                $this->mergeQuickbooksConnections($sourceId, $targetId);
                $this->mergeCloudImportConnections($sourceId, $targetId);
                $this->mergeSuppliers($sourceId, $targetId);
                $this->mergeCostCenters($sourceId, $targetId);
                $this->mergeTags($sourceId, $targetId);

                Invoice::query()->where('company_id', $sourceId)->update(['company_id' => $targetId]);

                $sourceUserIds = DB::table('company_user')->where('company_id', $sourceId)->pluck('user_id');
                foreach ($sourceUserIds as $userId) {
                    $exists = DB::table('company_user')
                        ->where('company_id', $targetId)
                        ->where('user_id', $userId)
                        ->exists();
                    if (! $exists) {
                        DB::table('company_user')->insert([
                            'company_id' => $targetId,
                            'user_id' => $userId,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                User::query()->where('current_company_id', $sourceId)->update(['current_company_id' => $targetId]);

                $source->delete();
            });
        });

        if ($invoiceIdsToSync !== []) {
            Invoice::query()->whereIn('id', $invoiceIdsToSync)->get()->searchable();
        }
    }

    private function mergePortals(int $sourceId, int $targetId): void
    {
        $portals = Portal::query()->where('company_id', $sourceId)->get();
        foreach ($portals as $portal) {
            $existing = Portal::query()
                ->where('company_id', $targetId)
                ->where('collector_key', $portal->collector_key)
                ->first();
            if ($existing) {
                Invoice::query()->where('portal_id', $portal->id)->update(['portal_id' => $existing->id]);
                $portal->delete();
            } else {
                $portal->update(['company_id' => $targetId]);
            }
        }
    }

    private function mergeQuickbooksConnections(int $sourceId, int $targetId): void
    {
        $rows = QuickbooksConnection::query()->where('company_id', $sourceId)->get();
        foreach ($rows as $conn) {
            $existing = QuickbooksConnection::query()
                ->where('company_id', $targetId)
                ->when(
                    $conn->realm_id === null,
                    fn ($q) => $q->whereNull('realm_id'),
                    fn ($q) => $q->where('realm_id', $conn->realm_id)
                )
                ->first();
            if ($existing) {
                $conn->delete();
            } else {
                $conn->update(['company_id' => $targetId]);
            }
        }
    }

    private function mergeCloudImportConnections(int $sourceId, int $targetId): void
    {
        $rows = CloudImportConnection::query()->where('company_id', $sourceId)->get();
        foreach ($rows as $conn) {
            $existing = CloudImportConnection::query()
                ->where('company_id', $targetId)
                ->where('provider', $conn->provider)
                ->first();
            if ($existing) {
                $conn->delete();
            } else {
                $conn->update(['company_id' => $targetId]);
            }
        }
    }

    private function mergeSuppliers(int $sourceId, int $targetId): void
    {
        $rows = Supplier::query()->where('company_id', $sourceId)->get();
        foreach ($rows as $supplier) {
            $existing = Supplier::query()
                ->where('company_id', $targetId)
                ->where('name', $supplier->name)
                ->first();
            if ($existing) {
                Invoice::query()->where('supplier_id', $supplier->id)->update(['supplier_id' => $existing->id]);
                $supplier->delete();
            } else {
                $supplier->update(['company_id' => $targetId]);
            }
        }
    }

    private function mergeCostCenters(int $sourceId, int $targetId): void
    {
        $rows = CostCenter::query()->where('company_id', $sourceId)->get();
        foreach ($rows as $cc) {
            $existing = CostCenter::query()
                ->where('company_id', $targetId)
                ->where('code', $cc->code)
                ->first();
            if ($existing) {
                Invoice::query()->where('cost_center_id', $cc->id)->update(['cost_center_id' => $existing->id]);
                $cc->delete();
            } else {
                $cc->update(['company_id' => $targetId]);
            }
        }
    }

    private function mergeTags(int $sourceId, int $targetId): void
    {
        $rows = Tag::query()->where('company_id', $sourceId)->get();
        foreach ($rows as $tag) {
            $existing = Tag::query()
                ->where('company_id', $targetId)
                ->where('slug', $tag->slug)
                ->first();
            if ($existing) {
                $pairs = DB::table('invoice_tag')->where('tag_id', $tag->id)->get();
                foreach ($pairs as $row) {
                    $dup = DB::table('invoice_tag')
                        ->where('invoice_id', $row->invoice_id)
                        ->where('tag_id', $existing->id)
                        ->exists();
                    if ($dup) {
                        DB::table('invoice_tag')
                            ->where('invoice_id', $row->invoice_id)
                            ->where('tag_id', $tag->id)
                            ->delete();
                    } else {
                        DB::table('invoice_tag')
                            ->where('invoice_id', $row->invoice_id)
                            ->where('tag_id', $tag->id)
                            ->update(['tag_id' => $existing->id]);
                    }
                }
                $tag->delete();
            } else {
                $tag->update(['company_id' => $targetId]);
            }
        }
    }
}
