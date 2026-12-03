<?php

use EtienneScherrer\Traffic\Detection\BotUserAgent;

it('treats a bot agent as a bot', function (?string $userAgent) {
    expect(BotUserAgent::matches($userAgent))->toBeTrue();
})->with([
    'googlebot' => 'Googlebot/2.1',
    'blackbox' => 'Blackbox Exporter/0.25',
    'curl' => 'curl/8.5',
    'python' => 'python-requests/2.32',
    'facebook' => 'facebookexternalhit/1.1',
    'gptbot' => 'GPTBot/1.0',
    'claudebot' => 'ClaudeBot/1.0',
    'empty' => '',
    'null' => null,
]);

it('treats a browser as no bot', function (string $userAgent) {
    expect(BotUserAgent::matches($userAgent))->toBeFalse();
})->with([
    'firefox' => 'Mozilla/5.0 (X11; Linux x86_64; rv:133.0) Gecko/20100101 Firefox/133.0',
    'safari ios' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1',
]);

it('treats an extra bot from config as a bot', function () {
    $userAgent = 'Mozilla/5.0 (compatible; uptimekuma/1.23)';

    expect(BotUserAgent::matches($userAgent))->toBeFalse();

    config(['traffic.extra_bots' => ['UptimeKuma']]);

    expect(BotUserAgent::matches($userAgent))->toBeTrue();
});

it('ignores empty extra bot entries', function (array $extraBots) {
    config(['traffic.extra_bots' => $extraBots]);

    expect(BotUserAgent::matches('Mozilla/5.0 (X11; Linux x86_64; rv:133.0) Gecko/20100101 Firefox/133.0'))->toBeFalse();
})->with([
    'empty string' => [['']],
    'whitespace' => [[' ']],
    'mixed' => [['', ' ', 'UptimeKuma']],
]);

it('matches an extra bot with regex metacharacters literally', function () {
    config(['traffic.extra_bots' => ['Probe (v1.0)+', '.']]);

    expect(BotUserAgent::matches('Mozilla Probe (v1.0)+ Safari'))->toBeTrue()
        ->and(BotUserAgent::matches('Mozilla Firefox'))->toBeFalse()
        ->and(BotUserAgent::matches('Mozilla Probe (v1x0)+ Safari'))->toBeFalse()
        ->and(BotUserAgent::matches('Mozilla Firefox.'))->toBeTrue();
});
