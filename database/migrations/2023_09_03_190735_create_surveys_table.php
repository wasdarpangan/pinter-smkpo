<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Survey;

class CreateSurveysTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('surveys', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->text('label')->nullable();
            $table->string('type', 50)->nullable();
            $table->smallInteger('order')->nullable();
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps(6);
        });

        $items = [
            ['order' => 1, 'label' => 'Kualitas materi PINTeR SMKPO', 'type' => 'Skala'],
            ['order' => 2, 'label' => 'Kesesuaian materi dengan kompetensi yang dikembangkan', 'type' => 'Skala'],
            ['order' => 3, 'label' => 'Kemudahan penyampaian materi oleh fasilitator untuk dipahami', 'type' => 'Skala'],
            ['order' => 4, 'label' => 'Aplikasi/platform PINTeR SMKPO', 'type' => 'Skala'],
            ['order' => 5, 'label' => 'Saran dan masukan untuk perbaikan', 'type' => 'Free Text'],
        ];
        foreach ($items as $key => $value) {
            Survey::create($value);
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('surveys');
    }
}
