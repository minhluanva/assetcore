<?php

namespace App\Services;

class RestockAdjustmentContext
{
    protected static ?string $source = null;

    protected static ?string $actorName = null;

    protected static ?string $notes = null;

    public static function using(string $source, callable $callback, ?string $actorName = null, ?string $notes = null): mixed
    {
        $previousSource = self::$source;
        $previousActorName = self::$actorName;
        $previousNotes = self::$notes;

        self::$source = $source;
        self::$actorName = $actorName;
        self::$notes = $notes;

        try {
            return $callback();
        } finally {
            self::$source = $previousSource;
            self::$actorName = $previousActorName;
            self::$notes = $previousNotes;
        }
    }

    public static function source(): string
    {
        if (self::$source) {
            return self::$source;
        }

        return auth()->check()
            ? \App\Models\RestockOrderAdjustment::SOURCE_WAREHOUSE
            : \App\Models\RestockOrderAdjustment::SOURCE_SYSTEM;
    }

    public static function actorName(): ?string
    {
        if (self::$actorName) {
            return self::$actorName;
        }

        return auth()->user()?->name;
    }

    public static function notes(): ?string
    {
        return self::$notes;
    }
}
