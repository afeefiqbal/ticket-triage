<?php

namespace App\Triage;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final readonly class TriageResult
{
    public function __construct(
        public TicketCategory $category,
        public TicketPriority $priority,
        public string $summary,
    ) {}

    /**
     * Turn the model's raw reply into a result, or throw. Nothing the model
     * says reaches the database without passing through here.
     */
    public static function fromJson(string $json): self
    {
        // Some models wrap JSON in a Markdown code fence even when told not to.
        $json = preg_replace('/^\s*```(?:json)?\s*(.*?)\s*```\s*$/s', '$1', $json);

        $data = json_decode($json, associative: true);

        if (! is_array($data)) {
            throw new TriageException('The model did not return a JSON object.');
        }

        $validator = Validator::make($data, [
            'category' => ['required', 'string', Rule::enum(TicketCategory::class)],
            'priority' => ['required', 'string', Rule::enum(TicketPriority::class)],
            'summary' => ['required', 'string', 'max:200', 'not_regex:/[\r\n]/'],
        ]);

        if ($validator->fails()) {
            throw new TriageException('The model returned invalid JSON: '.implode(' ', $validator->errors()->all()));
        }

        return new self(
            TicketCategory::from($data['category']),
            TicketPriority::from($data['priority']),
            trim($data['summary']),
        );
    }
}
