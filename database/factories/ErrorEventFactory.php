<?php

namespace Database\Factories;

use App\Enums\ErrorSeverity;
use App\Enums\ErrorStatus;
use App\Models\ErrorEvent;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ErrorEvent>
 */
class ErrorEventFactory extends Factory
{
    protected $model = ErrorEvent::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $message = fake()->sentence(6);

        return [
            'public_id' => (string) Str::uuid(),
            'fingerprint' => hash('sha256', $message.fake()->unique()->numerify('###')),
            'source' => ErrorEvent::SOURCE_SERVER,
            'severity' => ErrorSeverity::Error,
            'status' => ErrorStatus::Open,
            'exception_class' => 'RuntimeException',
            'message' => $message,
            'file' => base_path('app/Http/Controllers/Admin/DashboardController.php'),
            'line' => 42,
            'trace' => '#0 {main}',
            'module' => 'application',
            'url' => 'https://shop.test/admin',
            'method' => 'GET',
            'route' => 'admin.dashboard',
            'user_id' => null,
            'ip' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'browser' => 'Chrome 131',
            'platform' => 'Windows',
            'request_context' => ['query' => []],
        ];
    }

    public function critical(): static
    {
        return $this->state(fn () => ['severity' => ErrorSeverity::Critical]);
    }

    public function warning(): static
    {
        return $this->state(fn () => ['severity' => ErrorSeverity::Warning]);
    }

    public function resolved(): static
    {
        return $this->state(fn () => [
            'status' => ErrorStatus::Resolved,
            'resolved_at' => now(),
        ]);
    }

    public function inModule(string $module): static
    {
        return $this->state(fn () => ['module' => $module]);
    }

    public function fingerprint(string $fingerprint): static
    {
        return $this->state(fn () => ['fingerprint' => $fingerprint]);
    }
}
