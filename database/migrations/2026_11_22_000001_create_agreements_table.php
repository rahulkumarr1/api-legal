<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAgreementsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('agreements', function (Blueprint $table) {
            $table->id();
            $table->string('agreement_no')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('director_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('legal_email');
            $table->string('md_email');
            $table->string('tenure_type')->nullable();
            $table->date('tenure_start')->nullable();
            $table->date('tenure_end')->nullable();
            $table->unsignedSmallInteger('termination_notice_days')->nullable();
            $table->string('signature_mode')->default('virtual');
            $table->text('purpose')->nullable();
            $table->string('vendor_name')->nullable();
            $table->string('vendor_email')->nullable();
            $table->string('status')->default('pending_manager');
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->unsignedBigInteger('attachment_size')->nullable();
            $table->string('legal_document_path')->nullable();
            $table->string('legal_document_name')->nullable();
            $table->unsignedBigInteger('legal_document_size')->nullable();
            $table->string('signed_file_path')->nullable();
            $table->string('signed_file_name')->nullable();
            $table->unsignedBigInteger('signed_file_size')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['manager_id', 'status']);
            $table->index(['director_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('agreements');
    }
}
