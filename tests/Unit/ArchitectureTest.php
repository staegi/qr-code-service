<?php

declare(strict_types=1);

// The ruleset's baseline as tests: a rule that only lives in CLAUDE.md is
// forgotten, a red test is not.

arch('debugging statements not used')
    ->expect(['dd', 'dump', 'var_dump', 'ray', 'print_r'])
    ->not
    ->toBeUsed();

arch('env() used only in config files')
    ->expect('App')
    ->not
    ->toUse('env');

arch('strict types declared in all app classes')
    ->expect('App')
    ->toUseStrictTypes();

arch('config() helper not used, use Config facade instead')
    ->expect('App')
    ->not
    ->toUse('config');

arch('sleep functions not used')
    ->expect(['sleep', 'usleep', 'time_nanosleep'])
    ->not
    ->toBeUsed();

arch('curl functions not used, use Http facade instead')
    ->expect('App')
    ->not
    ->toUse('curl_init', 'curl_exec', 'curl_setopt');

arch('echo and print_r not used, use logging instead')
    ->expect(['echo', 'print_r'])
    ->not
    ->toBeUsed();
