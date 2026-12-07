<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogger
{
    /**
     * Keys that must never appear in audit logs.
     *
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'password_hash',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'phone',
        'cnic',
        'cnic_number',
        'token',
        'secret',
        'document_content',
        'verification_document',
    ];

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        ?User $actor,
        string $action,
        string $entityType,
        ?int $entityId,
        ?array $before = null,
        ?array $after = null,
        array $metadata = [],
    ): AuditLog {
        $request = app()->bound('request') ? app('request') : null;
        $safeMetadata = $this->sanitize($metadata) ?? [];

        if ($request instanceof Request && ! app()->runningInConsole()) {
            $safeMetadata = array_merge([
                'ip' => $request->ip(),
                'locale' => app()->getLocale(),
            ], $safeMetadata);
        }

        return AuditLog::create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'before_changes' => $before !== null ? $this->sanitize($before) : null,
            'after_changes' => $after !== null ? $this->sanitize($after) : null,
            'metadata' => $safeMetadata,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function sanitize(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string) $key);

            if (in_array($lowerKey, self::SENSITIVE_KEYS, true)) {
                $clean[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $clean[$key] = $this->sanitize($value);
                continue;
            }

            $clean[$key] = $value;
        }

        return $clean;
    }
}
