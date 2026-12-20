<?php

declare(strict_types = 1);

use QuantumTecnology\FalconDataHub\Auth\TokenManager;
use QuantumTecnology\FalconDataHub\Auth\TokenStore;
use QuantumTecnology\FalconDataHub\FalconConfig;
use QuantumTecnology\FalconDataHub\Resources\Ai\AiResource;

/*
|--------------------------------------------------------------------------
| IA — o modelo é o nome real, e é opcional
|--------------------------------------------------------------------------
|
| Sem `$model` o corpo vai SEM o campo, e o servidor usa o modelo padrão. É o
| caminho mais seguro: a lista de modelos muda quando o modelo é trocado, e um
| nome fixado no código passaria a cair no padrão sem aviso.
|
*/

function makeAiResource(array $responses): array
{
    $config = new FalconConfig(baseUrl: 'https://datahub.test', token: 'tok_123');
    $http   = fakeClient($responses);

    return [new AiResource($http, new TokenManager($http, $config, new TokenStore()), $config), $http];
}

function chatReply(): array
{
    return ['object' => 'chat.completion', 'model' => 'gemma4:12b', 'choices' => [['message' => ['content' => 'ok']]]];
}

it('sem modelo, não manda o campo e deixa o servidor usar o padrão', function (): void {
    [$ai, $http] = makeAiResource([jsonResponse(chatReply())]);

    $ai->ask('oi');

    expect($http->lastRequest()['payload'])->not->toHaveKey('model')
        ->and($http->lastRequest()['payload']['messages'])->toBe([['role' => 'user', 'content' => 'oi']]);
});

it('com modelo, manda o nome real pedido', function (): void {
    [$ai, $http] = makeAiResource([jsonResponse(chatReply())]);

    $ai->chat([['role' => 'user', 'content' => 'oi']], 'qwen3.5:9b', ['max_tokens' => 800]);

    expect($http->lastRequest()['payload'])->toMatchArray(['model' => 'qwen3.5:9b', 'max_tokens' => 800]);
});
