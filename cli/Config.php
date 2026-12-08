<?php

namespace kupisa\cli;

use yii\console\Exception;

/**
 * The sites a repository is connected to, kept in `.kupisa.json` in its root: every site by its host name with
 * the SSH key it is reached with, the package of content it has when the repository keeps one per site, and what
 * the site is (its uid, name, region, language, theme and enabled modules, see {@see Remote::info()}), and the
 * selected one, which the commands work on. The file belongs to one
 * developer on one computer, so it is kept out of git.
 */
class Config
{
    public const FILE = '.kupisa.json';

    /**
     * @var array<string, array<string, mixed>> The connected sites by host name, in the order they were
     * connected: the `key` of each, its `content` package when it has one and what the site is.
     */
    public array $sites = [];

    /** @var string|null The host name of the selected site, null while no site is connected. */
    public string|null $current = null;

    /**
     * Reads the file of the current directory, or gives an empty configuration when there is none yet.
     */
    public static function load(): self
    {
        $config = new self();

        if (!is_file(self::FILE)) {
            return $config;
        }

        $data = json_decode((string) file_get_contents(self::FILE), true);

        if (!is_array($data)) {
            throw new Exception(self::FILE . ' is not valid JSON. Fix it, or delete it and connect again.');
        }

        $config->sites   = $data['sites'] ?? [];
        $config->current = $data['current'] ?? null;

        return $config;
    }

    /**
     * Writes the file, and names it in `.gitignore` the first time.
     */
    public function save(): void
    {
        if (!is_file(self::FILE)) {
            $this->ignore();
        }

        $data = [
            'current' => $this->current,
            'sites'   => $this->sites,
        ];

        file_put_contents(self::FILE, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
    }

    /**
     * Whether a site is connected.
     */
    public function has(string $host): bool
    {
        return isset($this->sites[$host]);
    }

    /**
     * Connects a site, or gives a connected one another key or what it is now; a connected site keeps its
     * package of content. The first site connected is the selected one.
     *
     * @param array<string, mixed> $info What the site is, as {@see Remote::info()} gives it.
     */
    public function add(string $host, string $key, array $info): void
    {
        $package = $this->package($host);

        $this->sites[$host] = ['key' => $key, ...($package === null ? [] : ['content' => $package]), ...$info];
        $this->current    ??= $host;
    }

    /**
     * The package of content of a connected site, the directory under `content/` it is kept in, or null for a
     * site whose package is `content/` itself.
     */
    public function package(string $host): string|null
    {
        return $this->sites[$host]['content'] ?? null;
    }

    /**
     * Gives a connected site its package of content.
     */
    public function setPackage(string $host, string $package): void
    {
        $this->sites[$host]['content'] = $package;
    }

    /**
     * Disconnects a site. When it was the selected one, the first of those left is selected.
     */
    public function remove(string $host): void
    {
        unset($this->sites[$host]);

        if ($this->current === $host) {
            $this->current = array_key_first($this->sites);
        }
    }

    /**
     * The key of the site connected last, offered as the key of the next one.
     */
    public function lastKey(): string|null
    {
        $last = array_key_last($this->sites);

        return $last === null ? null : $this->sites[$last]['key'];
    }

    /**
     * Adds the file to `.gitignore`, unless it is named there already.
     */
    private function ignore(): void
    {
        $lines = is_file('.gitignore') ? file('.gitignore', FILE_IGNORE_NEW_LINES) : [];

        if (in_array('/' . self::FILE, $lines, true)) {
            return;
        }

        $comment = '# The sites this copy is connected to (`vendor/bin/kupisa connect`), with the SSH key of this computer.';

        file_put_contents('.gitignore', ($lines === [] ? '' : "\n") . "$comment\n/" . self::FILE . "\n", FILE_APPEND);
    }
}
