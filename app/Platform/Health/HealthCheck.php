<?php

namespace App\Platform\Health;

final class HealthCheck
{
    public const OK = 'ok';

    public const WARNING = 'warning';

    public const ERROR = 'error';

    private function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $status,
        public readonly string $message,
        public readonly ?string $hint = null,
    ) {}

    public static function ok(string $key, string $label, string $message): self
    {
        return new self($key, $label, self::OK, $message);
    }

    public static function warning(string $key, string $label, string $message, ?string $hint = null): self
    {
        return new self($key, $label, self::WARNING, $message, $hint);
    }

    public static function error(string $key, string $label, string $message, ?string $hint = null): self
    {
        return new self($key, $label, self::ERROR, $message, $hint);
    }

    public function toArray(): array
    {
        return ['key' => $this->key, 'label' => $this->label, 'status' => $this->status, 'message' => $this->message, 'hint' => $this->hint];
    }
}
