<?php

use App\Support\PublicReference;
use App\Support\IsolatedQaDatabase;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private function assertIsolated(): void
    {
        if (!app()->environment('testing') || !IsolatedQaDatabase::matchesConnection()) throw new RuntimeException('F7 migration is isolated QA only; main activation is not authorized.');
        $identity=DB::selectOne('SELECT DATABASE() AS db, @@port AS port, @@datadir AS datadir, @@version AS version, @@event_scheduler AS scheduler, @@bind_address AS bind_address');
        if (!$identity || !preg_match('/^siapegawai_pilot_access_[a-f0-9]{12}_testing$/D',$identity->db) || (int)$identity->port!==3309 || strtolower(rtrim(str_replace('\\','/',$identity->datadir),'/'))!=='e:/development/backup/fig-p4-v02/restore/data' || !str_contains(strtolower($identity->version),'mariadb') || !in_array(strtoupper($identity->scheduler),['OFF','DISABLED'],true) || $identity->bind_address!=='127.0.0.1') throw new RuntimeException('F7 migration database identity mismatch.');
    }
    public function up(): void
    {
        $this->assertIsolated();
        foreach (PublicReference::TABLES as $table) {
            if (!Schema::hasColumn($table,'public_id')) {
                Schema::table($table,fn(Blueprint $t)=>$t->uuid('public_id')->nullable());
            }
            $index='sg_public_id_unique';
            if (!Schema::hasIndex($table,$index,'unique')) Schema::table($table,fn(Blueprint $t)=>$t->unique('public_id',$index));
            DB::table($table)->whereNull('public_id')->select('id')->chunkById(500,function($rows) use($table) {
                foreach ($rows as $row) DB::table($table)->where('id',$row->id)->whereNull('public_id')->update(['public_id'=>PublicReference::uuid()]);
            });
            DB::table($table)->select('id','public_id')->chunkById(500,function($rows) {
                foreach($rows as $row) if(!PublicReference::isUuid($row->public_id)) throw new RuntimeException('Invalid public identifier; no overwrite.');
            });
            Schema::table($table,fn(Blueprint $t)=>$t->uuid('public_id')->nullable(false)->change());
        }
    }
    /** Explicit QA-only rollback compatibility exercise. Preserve mappings and indexes. */
    public function relaxForCompatibility(): void
    {
        $this->assertIsolated();
        foreach (PublicReference::TABLES as $table) {
            if (!Schema::hasColumn($table,'public_id') || !Schema::hasIndex($table,'sg_public_id_unique','unique')) throw new RuntimeException('F7 readiness required before relaxation');
        }
        foreach (PublicReference::TABLES as $table) Schema::table($table,fn(Blueprint $t)=>$t->uuid('public_id')->nullable()->change());
    }
    public function down(): void
    {
        throw new RuntimeException('F7 public identifiers are retained; use an explicitly authorized recovery plan.');
    }
};
