<?php

namespace Amplify\System\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;

class MoveStorageToCloud extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'amplify:move-storage {from} {to?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        try {

            $from = $this->argument('from');

            if (!is_dir($from)) {
                throw new \InvalidArgumentException("The storage folder [{$from}] does not exist.");
            }

            $uploadDiskConfig = config('filesystems.disks.uploads');

            $to = $this->argument('to');

            if (is_null($uploadDiskConfig)) {
                throw new \RuntimeException('The `uploads` disk is not configured.');
            }

            if ($uploadDiskConfig['driver'] === 'local') {
                throw new \RuntimeException('The `uploads` disk driver cannot be [local].');
            }

            $fromStorage = Storage::build([
                'driver' => 'local',
                'root' => $from,
                'visibility' => 'private',
                'throw' => true
            ]);

            $files = [];

            $this->outputComponents()->task(
                "Collecting file(s) path from source directory",
                function () use ($fromStorage, &$files) {
                    $files = $fromStorage->allFiles();
                });

            if (empty($files)) {
                throw new \RuntimeException('No files found on source directory.');
            }

            set_time_limit(0);

            $uploadDisk = Storage::disk('uploads');

            $uploaded = 0;
            $failed = 0;

            foreach ($files as $file) {
                set_time_limit(120);

                try {
                    $destination = is_null($to) ? $file : trim($to, '/').'/'.ltrim($file, '/');

                    $uploadStatus = $uploadDisk->put($destination, $fromStorage->get($file));

                    if ($uploadStatus) {
                        $uploaded++;
                        $status = 'SUCCESS';
                    } else {
                        $failed++;
                        $status = 'FAILED';
                    }
                } catch (\Throwable $exception) {
                    $failed++;
                    $status = class_basename($exception).': '.$exception->getMessage();
                }

                $bgColor = match ($status) {
                    'SUCCESS' => 'green',
                    'FAILED' => 'yellow',
                    default => 'red',
                };

                $message = match ($status) {
                    'SUCCESS', 'FAILED' => $destination,
                    default => $status,
                };

                $title = match ($status) {
                    'SUCCESS' => 'SUCCESS',
                    'FAILED' => 'FAILED',
                    default => 'ERROR',
                };

                $this->outputComponents()->twoColumnDetail($message, "<fg=bright-{$bgColor};options=bold>{$title}</>");
                $this->appendToFileLog($destination, $status);
            }

            $this->outputComponents()->twoColumnDetail('Uploaded', number_format($uploaded));
            $this->outputComponents()->twoColumnDetail('Failed', number_format($failed));

            return self::SUCCESS;

        } catch (\Exception $exception) {
            $this->outputComponents()->twoColumnDetail($exception->getMessage(), class_basename($exception));
            return self::FAILURE;
        }
    }

    private function appendToFileLog(string $file, string $status): void
    {
        file_put_contents(
            storage_path('move-storage.log'),
            now()->toDateTimeString().' | '.$file.' => '.$status.PHP_EOL,
            FILE_APPEND
        );
    }
}
