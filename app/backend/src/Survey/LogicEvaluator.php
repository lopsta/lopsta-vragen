<?php
declare(strict_types=1);

namespace Survey\Survey;

final class LogicEvaluator
{
    public function evaluate(array $condition, array $answers): bool
    {
        if (isset($condition['all']) && is_array($condition['all'])) {
            foreach ($condition['all'] as $c) { if (!$this->evaluate((array)$c, $answers)) { return false; } }
            return true;
        }
        if (isset($condition['any']) && is_array($condition['any'])) {
            foreach ($condition['any'] as $c) { if ($this->evaluate((array)$c, $answers)) { return true; } }
            return false;
        }
        if (isset($condition['not']) && is_array($condition['not'])) {
            return !$this->evaluate($condition['not'], $answers);
        }

        $qid = (string)($condition['questionId'] ?? $condition['question'] ?? '');
        $op = (string)($condition['operator'] ?? 'equals');
        $expected = $condition['value'] ?? null;
        $actual = $answers[$qid] ?? null;

        return match ($op) {
            'equals' => $actual === $expected,
            'notEquals' => $actual !== $expected,
            'in' => is_array($expected) && in_array($actual, $expected, true),
            'notIn' => is_array($expected) && !in_array($actual, $expected, true),
            'contains' => is_array($actual) ? in_array($expected, $actual, true) : (is_string($actual) && is_string($expected) && str_contains($actual, $expected)),
            'greaterThan' => is_numeric($actual) && is_numeric($expected) && $actual > $expected,
            'greaterOrEqual' => is_numeric($actual) && is_numeric($expected) && $actual >= $expected,
            'lessThan' => is_numeric($actual) && is_numeric($expected) && $actual < $expected,
            'lessOrEqual' => is_numeric($actual) && is_numeric($expected) && $actual <= $expected,
            'answered' => $this->isAnswered($actual),
            'notAnswered' => !$this->isAnswered($actual),
            default => false,
        };
    }

    public function isVisible(string $targetType, string $targetId, array $survey, array $answers): bool
    {
        $rules = array_values(array_filter($survey['logic'] ?? [], static fn($r) => ($r['targetType'] ?? '') === $targetType && ($r['targetId'] ?? '') === $targetId));
        foreach ($rules as $rule) {
            if (!$this->evaluate((array)($rule['condition'] ?? []), $answers)) { return false; }
        }
        return true;
    }

    private function isAnswered(mixed $value): bool
    {
        if ($value === null || $value === '') { return false; }
        if (is_array($value)) { return count($value) > 0; }
        return true;
    }
}
