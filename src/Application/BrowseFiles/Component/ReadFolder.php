<?php

declare(strict_types=1);

namespace App\Application\BrowseFiles\Component;

use App\Application\Shared\Fields;
use App\Application\Shared\Files\FileAnswer;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

/** A folder with its folders and files; without a path the folders at the top, where no file is. */
final readonly class ReadFolder
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $path = $input->data['path'] ?? null;

        return is_string($path) ? $this->folder($path, $input->data) : $this->top();
    }

    private function top(): Reply|Problem
    {
        $result = $this->gateway->execute('ListTopFolders', []);
        if ($result instanceof Problem) {
            return $result;
        }
        $folders = $result->data['folders'] ?? null;
        if (!is_array($folders)) {
            return FileAnswer::files()->unavailable();
        }
        $rows = [];
        foreach ($folders as $folder) {
            $name = is_array($folder) ? $folder['name'] ?? null : null;
            $rows[] = ['path' => $name, 'name' => $name];
        }

        return new Reply(['path' => null, 'folders' => $rows, 'files' => [], 'totalCount' => 0, 'nextCursor' => null]);
    }

    /** @param array<string, mixed> $variables */
    private function folder(string $path, array $variables): Reply|Problem
    {
        $result = $this->gateway->execute('BrowseFiles', $variables);
        if ($result instanceof Problem) {
            return $result;
        }
        $folder = $result->data['directory'] ?? null;
        if ($folder === null && array_key_exists('directory', $result->data)) {
            return new Problem('not_found', "There is no folder $path. Without a path this lists those at the top.");
        }
        if (!is_array($folder) || !is_array($folder['directories'] ?? null)) {
            return FileAnswer::files()->unavailable();
        }
        $files = FileAnswer::files()->page(new Reply(['files' => $folder['files'] ?? null]), 'files');

        return $files instanceof Problem ? $files : new Reply([
            'path' => $path,
            'folders' => array_map(
                static fn(array $inside): array => Fields::only($inside, ['path', 'name']),
                array_values(array_filter($folder['directories'], is_array(...))),
            ),
            'files' => array_map(static fn(array $file): array => self::file($file, $path), $files['nodes']),
            'totalCount' => $files['totalCount'],
            'nextCursor' => $files['nextCursor'],
        ]);
    }

    /**
     * @param array<mixed> $file
     * @return array<string, mixed>
     */
    private static function file(array $file, string $folder): array
    {
        $id = $file['id'] ?? null;

        return Fields::only($file, ['id', 'name', 'size', 'mediaType', 'updatedAt'])
            + ['adminPath' => is_string($id) ? FileAnswer::adminPath($id, "$folder/") : null];
    }
}
