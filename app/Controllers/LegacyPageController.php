<?php
declare(strict_types=1);

final class LegacyPageController
{
    private string $projectRoot;

    public function __construct()
    {
        $this->projectRoot = dirname(__DIR__, 2);
    }

    public function show(string $relativePath): void
    {
        require $this->projectRoot . DIRECTORY_SEPARATOR . $relativePath;
    }
}
