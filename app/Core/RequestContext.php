<?php
/** Holds the active Request for late-bound helpers (Response error rendering). */
class RequestContext
{
    private static ?Request $request = null;

    public static function set(Request $request): void
    {
        self::$request = $request;
    }

    public static function current(): ?Request
    {
        return self::$request;
    }
}
