<?php
declare(strict_types=1);

final class JsonContentRepository
{
    private const DIRECTORIES = [
        'projects' => 'content/projets',
        'realizations' => 'content/bts-sio/realisations',
        'veille' => 'content/bts-sio/veilles',
    ];

    private const CATEGORIZED_DIRECTORIES = [
        'experiences' => [
            'scolaire' => 'content/experiences/scolaire',
            'professionnel' => 'content/experiences/professionnel',
        ],
    ];

    private string $projectRoot;

    public function __construct()
    {
        $this->projectRoot = dirname(__DIR__, 2);
    }

    public function all(string $type, ?string $category = null): array
    {
        $directory = $this->directory($type, $category);
        $files = glob($directory . DIRECTORY_SEPARATOR . '*.json');
        if ($files === false) {
            throw new RuntimeException('Impossible de lire les fichiers de contenu.');
        }

        $items = [];
        foreach ($files as $file) {
            $id = basename($file, '.json');
            if (!preg_match('/^[a-z0-9][a-z0-9-]*$/D', $id)) {
                throw new UnexpectedValueException('Un identifiant de fichier de contenu est invalide.');
            }
            $item = $this->readItem($file, $directory);
            $item['id'] = $id;
            if ($type === 'experiences') {
                $item['category'] = $category;
            }
            $items[] = $item;
        }

        usort(
            $items,
            static fn(array $left, array $right): int =>
                ($right['rank'] ?? 0) <=> ($left['rank'] ?? 0)
        );

        return $items;
    }

    public function find(string $type, string $id, ?string $category = null): ?array
    {
        if (!preg_match('/^[a-z0-9][a-z0-9-]*$/D', $id)) {
            return null;
        }

        $directory = $this->directory($type, $category);
        $file = $directory . DIRECTORY_SEPARATOR . $id . '.json';
        if (!is_file($file)) {
            return null;
        }

        $item = $this->readItem($file, $directory);
        $item['id'] = $id;
        if ($type === 'experiences') {
            $item['category'] = $category;
        }

        return $item;
    }

    public function referentiel(): array
    {
        $file = $this->projectRoot . DIRECTORY_SEPARATOR
            . 'content' . DIRECTORY_SEPARATOR . 'bts-sio'
            . DIRECTORY_SEPARATOR . 'referentiel-sio.json';
        if (!is_file($file)) {
            return [];
        }

        $contents = file_get_contents($file);
        if ($contents === false) {
            throw new RuntimeException('Impossible de lire le référentiel BTS SIO.');
        }

        $data = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new UnexpectedValueException('Le référentiel BTS SIO doit contenir un objet JSON.');
        }

        return $data;
    }

    private function directory(string $type, ?string $category): string
    {
        if (isset(self::DIRECTORIES[$type])) {
            if ($category !== null) {
                throw new InvalidArgumentException('Catégorie de contenu inattendue.');
            }
            $relativePath = self::DIRECTORIES[$type];
        } elseif (isset(self::CATEGORIZED_DIRECTORIES[$type])) {
            if (!is_string($category)
                || !isset(self::CATEGORIZED_DIRECTORIES[$type][$category])
            ) {
                throw new InvalidArgumentException('Catégorie de contenu invalide.');
            }
            $relativePath = self::CATEGORIZED_DIRECTORIES[$type][$category];
        } else {
            throw new InvalidArgumentException('Type de contenu invalide.');
        }

        $path = $this->projectRoot . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        $realDirectory = realpath($path);
        if ($realDirectory === false) {
            throw new RuntimeException('Le dossier de contenu est introuvable.');
        }
        $realRoot = realpath($this->projectRoot);
        if ($realRoot === false) {
            throw new RuntimeException('La racine du projet est introuvable.');
        }
        $rootPrefix = rtrim($realRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($realDirectory, $rootPrefix)) {
            throw new RuntimeException('Le chemin de contenu est hors du projet.');
        }
        if (!is_dir($realDirectory)) {
            throw new RuntimeException('Le chemin de contenu ne désigne pas un dossier.');
        }

        return $realDirectory;
    }

    private function readItem(string $file, string $directory): array
    {
        $realFile = realpath($file);
        $prefix = rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if ($realFile === false || !str_starts_with($realFile, $prefix)) {
            throw new RuntimeException('Chemin de contenu hors du dossier autorisé.');
        }

        $contents = file_get_contents($realFile);
        if ($contents === false) {
            throw new RuntimeException('Impossible de lire un fichier de contenu.');
        }

        $item = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($item)) {
            throw new UnexpectedValueException('Chaque fichier de contenu doit contenir un objet JSON.');
        }

        return $item;
    }
}
