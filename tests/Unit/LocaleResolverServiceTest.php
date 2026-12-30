<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\User;
use App\Services\LocaleResolverService;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Tests\TestCase;

class LocaleResolverServiceTest extends TestCase
{
    protected LocaleResolverService $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = app(LocaleResolverService::class);
    }

    public function testNormalizesAllPortugueseVariantsToPtBr(): void
    {
        $variants = [
            'pt',
            'PT',
            'pt-br',
            'pt-BR',
            'pt-brr',
            'pt_BR',
            'pt--BR',
            'pt-PT',
            'pt-BR;q=0.9',
            ' pt_br ; q=0.8 ',
        ];

        foreach ($variants as $variant) {
            $this->assertSame(
                LocaleResolverService::PT_BR,
                $this->resolver->normalize($variant),
                "Failed normalizing variant: {$variant}"
            );
        }
    }

    public function testNormalizesEnglishVariantsToEnUs(): void
    {
        $variants = ['en', 'EN', 'en-US', 'en-GB', 'en_AU', 'en-GB;q=0.7'];

        foreach ($variants as $variant) {
            $this->assertSame(
                LocaleResolverService::EN_US,
                $this->resolver->normalize($variant),
                "Failed normalizing variant: {$variant}"
            );
        }
    }

    public function testReturnsNullForEmptyOrUnsupportedLocales(): void
    {
        $this->assertNull($this->resolver->normalize(null));
        $this->assertNull($this->resolver->normalize(''));
        $this->assertNull($this->resolver->normalize('   '));
        $this->assertNull($this->resolver->normalize('fr-FR'));
        $this->assertNull($this->resolver->normalize('es-ES'));
    }

    public function testResolvePrioritizesSessionOverUserAndHeader(): void
    {
        $request = $this->makeRequestWithSession(['locale' => 'en-GB'], 'pt-BR');
        $user = new User(['locale' => 'pt-BR']);
        $request->setUserResolver(fn (): User => $user);

        $resolved = $this->resolver->resolve($request);

        $this->assertSame(LocaleResolverService::EN_US, $resolved);
    }

    public function testResolvePrioritizesUserPreferenceOverAcceptLanguage(): void
    {
        $request = $this->makeRequestWithSession([], 'en-US');
        $user = new User(['locale' => 'pt_BR']);
        $request->setUserResolver(fn (): User => $user);

        $resolved = $this->resolver->resolve($request);

        $this->assertSame(LocaleResolverService::PT_BR, $resolved);
    }

    public function testResolveFallsBackToAcceptLanguageThenDefault(): void
    {
        $englishRequest = Request::create('/', 'GET', [], [], [], [
            'HTTP_ACCEPT_LANGUAGE' => 'fr-FR,en-GB;q=0.8,pt-BR;q=0.5',
        ]);
        $unsupportedRequest = Request::create('/', 'GET', [], [], [], [
            'HTTP_ACCEPT_LANGUAGE' => 'de-DE,ja-JP',
        ]);

        $this->assertSame(LocaleResolverService::EN_US, $this->resolver->resolve($englishRequest));
        $this->assertSame(LocaleResolverService::PT_BR, $this->resolver->resolve($unsupportedRequest));
    }

    /**
     * @param  array<string, mixed>  $sessionData
     */
    protected function makeRequestWithSession(array $sessionData, string $acceptLanguage): Request
    {
        $request = Request::create('/', 'GET', [], [], [], [
            'HTTP_ACCEPT_LANGUAGE' => $acceptLanguage,
        ]);

        $session = new Store('test', new ArraySessionHandler(120));
        $session->start();

        foreach ($sessionData as $key => $value) {
            $session->put($key, $value);
        }

        $request->setLaravelSession($session);

        return $request;
    }
}
