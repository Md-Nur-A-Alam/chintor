<?php

namespace App\Console\Commands;

use App\Support\AdminTranslator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;

class ListUntranslatedAdminText extends Command
{
    /**
     * @var string
     */
    protected $signature = 'admin:untranslated {--files : Show the files each phrase is used in}';

    /**
     * @var string
     */
    protected $description = 'List Bangla text in the admin panel that has no English entry in lang/en/admin-ui.php';

    /**
     * Folders and files holding admin panel text.
     *
     * @var list<string>
     */
    private const SOURCES = [
        'resources/views/admin',
        'resources/views/components/admin',
        'resources/views/components/layouts/admin.blade.php',
        'app/Http/Controllers/Admin',
        'app/Http/Requests',
        'app/Enums',
        'app/Support/AdminNavigation.php',
        'app/Services/SiteFeatures.php',
        'app/Services/StaffNotifier.php',
        'app/Services/ExamArena.php',
        'app/Services/Media',
        'app/Models',
        'app/Http/Middleware/EnsureActiveStaff.php',
        'resources/views/components/form',
    ];

    public function handle(): int
    {
        /** @var array<string, list<string>> $missing */
        $missing = [];

        foreach ($this->sourceFiles() as $file) {
            $code = preg_replace(['/\{\{--.*?--\}\}/su', '/\/\*.*?\*\//su', '/^\s*(\/\/|\*).*$/mu'], '', $file->getContents()) ?? '';

            preg_match_all('/[\x{0980}-\x{09FF}](?:[\x{0980}-\x{09FF} ,:;!?()\-–—\/’“”০-৯0-9a-zA-Z&·]*[\x{0980}-\x{09FF}!?])?/u', $code, $matches);

            foreach ($matches[0] as $phrase) {
                $phrase = trim($phrase);

                if (mb_strlen($phrase) > 1 && preg_match('/[\x{0980}-\x{09FF}]/u', AdminTranslator::replace($phrase))) {
                    $missing[$phrase][] = $file->getRelativePathname();
                }
            }
        }

        ksort($missing);

        foreach ($missing as $phrase => $files) {
            $this->line($this->option('files') ? $phrase.'   <fg=gray>'.implode(', ', array_unique($files)).'</>' : $phrase);
        }

        $this->newLine();
        $this->info(count($missing).' Bangla phrase(s) without an English entry.');

        return self::SUCCESS;
    }

    /**
     * @return list<SplFileInfo>
     */
    private function sourceFiles(): array
    {
        $files = [];

        foreach (self::SOURCES as $source) {
            $path = base_path($source);

            if (is_file($path)) {
                $files[] = new SplFileInfo($path, dirname($source), $source);

                continue;
            }

            foreach (File::allFiles($path) as $file) {
                $files[] = $file;
            }
        }

        return $files;
    }
}
