<?php

namespace App\Services\Browser;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Multi-step headless Playwright session (login → navigate → download PDFs).
 */
class BrowserSession
{
    /** @var list<array<string, mixed>> */
    protected array $steps = [];

    protected int $timeout = 30;

    public function setTimeout(int $seconds): static
    {
        $this->timeout = $seconds;

        return $this;
    }

    public function goto(string $url, string $waitUntil = 'domcontentloaded'): static
    {
        $this->steps[] = ['action' => 'goto', 'url' => $url, 'waitUntil' => $waitUntil];

        return $this;
    }

    public function fill(string $selector, string $value): static
    {
        $this->steps[] = ['action' => 'fill', 'selector' => $selector, 'value' => $value];

        return $this;
    }

    public function click(string $selector, bool $waitNavigation = false): static
    {
        $this->steps[] = ['action' => 'click', 'selector' => $selector, 'waitNavigation' => $waitNavigation];

        return $this;
    }

    public function wait(?string $selector = null, ?int $ms = null): static
    {
        $this->steps[] = array_filter(['action' => 'wait', 'selector' => $selector, 'ms' => $ms], fn ($v) => $v !== null);

        return $this;
    }

    /**
     * Extract PDF download links from the current page.
     */
    public function pdfLinks(?string $selector = null): static
    {
        $step = ['action' => 'pdf_links'];
        if ($selector) {
            $step['selector'] = $selector;
        }
        $this->steps[] = $step;

        return $this;
    }

    /**
     * Download a file at $url via the browser context (keeps auth cookies).
     */
    public function download(string $url): static
    {
        $this->steps[] = ['action' => 'download', 'url' => $url];

        return $this;
    }

    public function html(): static
    {
        $this->steps[] = ['action' => 'html'];

        return $this;
    }

    public function evaluate(string $expression): static
    {
        $this->steps[] = ['action' => 'eval', 'expression' => $expression];

        return $this;
    }

    /**
     * Run all steps and return the results array.
     *
     * @return list<array<string, mixed>>
     *
     * @throws RuntimeException
     */
    public function run(): array
    {
        $script = base_path('scripts/playwright-session.mjs');
        if (! is_file($script)) {
            throw new RuntimeException('Playwright session script missing: scripts/playwright-session.mjs');
        }

        $payload = json_encode([
            'steps' => $this->steps,
            'timeout' => $this->timeout * 1000,
        ], JSON_THROW_ON_ERROR);

        $result = Process::path(base_path())
            ->timeout($this->timeout + 30)
            ->input($payload)
            ->run(['node', $script]);

        if (! $result->successful()) {
            Log::error('BrowserSession failed', ['stderr' => $result->errorOutput()]);
            throw new RuntimeException('BrowserSession: '.$result->errorOutput());
        }

        $out = json_decode($result->output(), true, 512, JSON_THROW_ON_ERROR);

        if (! ($out['ok'] ?? false)) {
            throw new RuntimeException('BrowserSession error: '.($out['error'] ?? 'unknown'));
        }

        return $out['results'] ?? [];
    }

    public function reset(): static
    {
        $this->steps = [];

        return $this;
    }
}
