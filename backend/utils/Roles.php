<?php

class Roles
{
    const ADMIN = 'admin';
    const ANALYST = 'analyst';
    const CLIENT = 'client';

    public static function all()
    {
        return [self::ADMIN, self::ANALYST, self::CLIENT];
    }
}