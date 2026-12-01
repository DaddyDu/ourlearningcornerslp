<?php

namespace App\Console\Commands;

use App\Models\LearningMaterial;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;

#[Signature('materials:sync-to-s3 {--dry-run : Preview files that would be uploaded without writing to S3} {--force : Overwrite files that already exist on S3} {--delete-local : Remove local files after a successful S3 upload}')]
#[Description('Upload locally stored learning material attachments to AWS S3')]
class SyncMaterialsToS3 extends Command
{
    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');
        $deleteLocal = (bool) $this->option('delete-local');

        if (! $dryRun) {
            if (! class_exists(AwsS3V3Adapter::class)) {
                $this->error('Missing S3 driver. Install it first: composer require league/flysystem-aws-s3-v3 "^3.0"');

                return self::FAILURE;
            }

            if (empty(config('filesystems.disks.s3.bucket')) || empty(config('filesystems.disks.s3.key')) || empty(config('filesystems.disks.s3.secret'))) {
                $this->error('AWS S3 credentials or bucket are not configured. Set AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, AWS_DEFAULT_REGION, and AWS_BUCKET in .env.');

                return self::FAILURE;
            }
        }

        $localDisk = Storage::disk('local');
        $materials = LearningMaterial::query()
            ->whereNotNull('file_path')
            ->orderBy('id')
            ->get();

        if ($materials->isEmpty()) {
            $this->info('No learning materials with uploaded files found.');

            return self::SUCCESS;
        }

        $uploaded = 0;
        $skipped = 0;
        $missing = 0;

        foreach ($materials as $material) {
            $path = (string) $material->file_path;

            if (! $localDisk->exists($path)) {
                $this->warn("[#{$material->id}] Missing on local disk: {$path}");
                $missing++;

                continue;
            }

            if ($dryRun) {
                $this->line("[DRY RUN] Would upload #{$material->id} ({$material->title}): {$path}");
                $uploaded++;

                continue;
            }

            $s3Disk = Storage::disk('s3');

            if (! $force && $s3Disk->exists($path)) {
                $this->line("[#{$material->id}] Already exists on S3, skipping: {$path}");
                $skipped++;

                continue;
            }

            $stream = $localDisk->readStream($path);

            if ($stream === null) {
                $this->error("[#{$material->id}] Could not open local stream: {$path}");

                return self::FAILURE;
            }

            try {
                $written = $s3Disk->writeStream($path, $stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            if (! $written) {
                $this->error("[#{$material->id}] Failed uploading to S3: {$path}");

                return self::FAILURE;
            }

            $this->info("[#{$material->id}] Uploaded to S3: {$path}");
            $uploaded++;

            if ($deleteLocal) {
                $localDisk->delete($path);
            }
        }

        $this->newLine();
        $this->info("Summary: uploaded={$uploaded}, skipped={$skipped}, missing={$missing}");

        if (! $dryRun && $uploaded > 0) {
            $this->comment('When ready to serve and store directly on S3, set MATERIALS_DISK=s3 in .env.');
        }

        return self::SUCCESS;
    }
}
