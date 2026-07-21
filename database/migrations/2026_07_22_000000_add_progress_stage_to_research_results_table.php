<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PolzaAi\SerpResearch\Domain\Enums\ResearchProgressStage;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('research_results', function (Blueprint $table) {
            $table->string('progress_stage')
                ->default(ResearchProgressStage::Starting->value)
                ->after('status');
        });

        DB::table('research_results')
            ->where('status', 'done')
            ->update(['progress_stage' => ResearchProgressStage::Completed->value]);
    }

    public function down(): void
    {
        Schema::table('research_results', function (Blueprint $table) {
            $table->dropColumn('progress_stage');
        });
    }
};
