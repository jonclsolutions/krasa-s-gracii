<?php

/**
 * @file CzechTextsTest.php
 * @path api/tests/Feature/Core/CzechTextsTest.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description The Czech texts of the API (lang/cs.json, lang/cs/validation.php): every English sentence
 *   the code answers with or sends by e-mail has its translation and keeps its placeholders; error
 *   answers, validation and every system e-mail are Czech in an installation with the locale `cs`.
 * @dependencies Tests\TestCase (sets the locale `en` - each test here switches to `cs`), TranslateApiMessages,
 *   EmailText, the Mailables of App\Mail, the sources in app / bootstrap / routes / resources/views.
 */

namespace Tests\Feature\Core;

use App\Http\Middleware\TranslateApiMessages;
use App\Mail\Auth\AccountActivationMail;
use App\Mail\Auth\EmailChangedNotification;
use App\Mail\Auth\PasswordChangedNotification;
use App\Mail\Auth\PasswordResetRequested;
use App\Mail\Auth\TwoFactorCodeMail;
use App\Mail\Auth\TwoFactorDisabledNotification;
use App\Mail\Core\SecurityAlertMail;
use App\Mail\Core\SystemStatusAlertMail;
use App\Models\Core\CoreSecurityEvent;
use App\Models\Core\CoreSystemCheck;
use App\Models\Legal\SiteSetting;
use App\Support\Mail\EmailText;
use App\Support\SystemStatus\SystemStatusTexts;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use PhpToken;
use ReflectionClass;
use Tests\TestCase;

/**
 * @description Czech answers and e-mails.
 */
class CzechTextsTest extends TestCase
{
    /**
     * Calls whose argument (its number from 0) is a sentence for people.
     */
    private const SENTENCE_CALLS = ['__' => 0, 'trans_choice' => 0, 'rich' => 0, 'fail' => 0, '$fail' => 0, 'add' => 1, 'MediaFileException' => 1];

    /** @var array<string, string> Czech texts by the English ones. */
    private array $texts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->setLocale('cs');
        $this->texts = json_decode((string) file_get_contents(lang_path('cs.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @description Every sentence of the code has a Czech text and none is put together from parts (it
     *   could not be translated).
     * @input `'message' => …`, sentences in arrays and the calls of SENTENCE_CALLS in app (without the
     *   commands and the logs, which stay English, and the seeded data), bootstrap/app.php, routes and the
     *   compiled e-mail templates; constants *MESSAGE; messages() of every form request; names and
     *   results of the system checks.
     * @output No sentence without a translation.
     */
    public function test_every_sentence_of_the_code_is_translated(): void
    {
        $sentences = [...array_values(SystemStatusTexts::LABELS), ...array_values(SystemStatusTexts::RESULTS)];
        $composed = [];
        $sources = array_filter(File::allFiles(app_path()), fn ($file) => !preg_match('#^(Console|Logging|Traits/LogsActivity|Apps/[^/]+/Database)#', $file->getRelativePathname()));
        foreach ([...$sources, ...File::allFiles(base_path('routes')), ...File::allFiles(resource_path('views'))] as $file) {
            $code = $file->getContents();
            if (str_ends_with($file->getFilename(), '.blade.php')) {
                $code = Blade::compileString($code);
            }
            [$found, $parts] = $this->sentencesOf($code);
            $sentences = [...$sentences, ...$found];
            $composed = [...$composed, ...array_map(fn (string $part) => "{$file->getRelativePathname()}: {$part}", $parts)];
        }
        $sentences = [...$sentences, ...$this->sentencesOf((string) file_get_contents(base_path('bootstrap/app.php')))[0]];
        foreach (File::allFiles(app_path('Http/Requests')) as $file) {
            $class = 'App\\Http\\Requests\\' . str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
            if (is_subclass_of($class, FormRequest::class) && !(new ReflectionClass($class))->isAbstract()) {
                $sentences = [...$sentences, ...array_values((new $class())->messages())];
            }
        }

        $this->assertGreaterThan(250, count(array_unique($sentences)));
        $this->assertSame([], $composed);
        $this->assertSame([], array_values(array_diff(array_unique($sentences), array_keys($this->texts))));
    }

    /**
     * @description A new installation speaks Czech: both templates of .env and the default without one.
     * @input api/.env.example, deploy/production.docker.env.example, config/app.php.
     * @output The locale cs in all three.
     */
    public function test_a_new_installation_is_czech(): void
    {
        foreach (['.env.example', '../deploy/production.docker.env.example'] as $template) {
            if (is_file(base_path($template))) { // the image of the API has only its own folder
                $this->assertMatchesRegularExpression('/^APP_LOCALE=cs$/m', (string) file_get_contents(base_path($template)), $template);
            }
        }
        $this->assertStringContainsString("env('APP_LOCALE', 'cs')", (string) file_get_contents(config_path('app.php')));
    }

    /**
     * @description A Czech text uses only the placeholders of its English one (an unknown one would stay
     *   in the text) and none is empty.
     * @input lang/cs.json.
     * @output No foreign placeholder, no empty text.
     */
    public function test_placeholders_match(): void
    {
        $placeholders = function (string $text): array {
            preg_match_all('/:[a-z]+\b|\{[a-z_]+\}/', $text, $matches);

            return array_unique($matches[0]);
        };
        foreach ($this->texts as $english => $czech) {
            $this->assertNotSame('', trim($czech), $english);
            $this->assertSame([], array_values(array_diff($placeholders($czech), $placeholders($english))), $english);
        }
    }

    /**
     * @description The Czech validator knows every rule of the installed Laravel with its placeholders.
     * @input lang/en/validation.php of the framework, lang/cs/validation.php.
     * @output The same keys; no foreign placeholder.
     */
    public function test_validator_texts_are_complete(): void
    {
        $english = Arr::except(Arr::dot(require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php')), ['custom.attribute-name.rule-name', 'attributes']);
        $czech = Arr::dot(Arr::except(require lang_path('cs/validation.php'), 'attributes'));
        $this->assertSame([], array_values(array_diff(array_keys($english), array_keys($czech))));
        foreach ($czech as $key => $text) {
            preg_match_all('/:[a-z]+/', $text, $used);
            foreach ($used[0] as $placeholder) {
                $this->assertStringContainsString($placeholder, $english[$key] ?? '', $key);
            }
        }
    }

    /**
     * @description Error answers are Czech: the sign-in, a request without a session, an unknown
     *   address, the validator (names of the fields, own sentences of a form, "and 1 more").
     * @input POST /api/login with a wrong password and empty; GET /api/core/users without a session and
     *   POST without an e-mail and a name as a sysadmin; GET /api/unknown.
     * @output The Czech sentences with the same status codes.
     */
    public function test_error_answers_are_czech(): void
    {
        $this->postJson('/api/login', ['email' => 'nobody@example.com', 'password' => 'Wrong-Password-1'])
            ->assertUnauthorized()->assertJsonPath('message', 'Nesprávný e-mail nebo heslo.');
        $this->postJson('/api/login', [])->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Pole „E-mail“ je povinné.')
            ->assertJsonPath('message', 'Pole „E-mail“ je povinné. (a další 1 chyba)');
        $this->getJson('/api/core/users')->assertUnauthorized()->assertJsonPath('message', 'Nejste přihlášeni.');
        $this->signIn($this->sysadmin());
        $this->postJson('/api/core/users', ['role_id' => 1])->assertUnprocessable()
            ->assertJsonPath('message', 'Vyplňte přihlašovací e-mail. (a další 1 chyba)')
            ->assertJsonPath('errors.full_name.0', 'Vyplňte celé jméno.');
        $this->getJson('/api/unknown')->assertNotFound()->assertJsonPath('message', 'Nenalezeno.');
    }

    /**
     * @description Only the texts of an error and of a message change: nested texts of `errors` too, an
     *   unknown text, other keys, an empty object, an answer with data and another kind of answer stay.
     * @input Middleware with a 422 (known + unknown text, code, empty object), a 200 with a message only
     *   and one with data, a list, a plain 500; the 422 with the locale `en`.
     * @output Translated message and nested text; everything else as sent.
     */
    public function test_only_error_texts_are_translated(): void
    {
        $body = ['message' => 'Record not found.', 'error_code' => 'Record not found.', 'data' => (object) [],
            'errors' => ['name' => ['The name is required.', 'Own text'], 'count' => 3]];
        $handle = fn (mixed $response) => app(TranslateApiMessages::class)->handle(new Request(), fn () => $response);

        $translated = $handle(new JsonResponse($body, 422));
        $this->assertSame('{"message":"Záznam nebyl nalezen.","error_code":"Record not found.","data":{},"errors":{"name":["Vyplňte název.","Own text"],"count":3}}',
            json_encode($translated->getData(), JSON_UNESCAPED_UNICODE));
        $this->assertSame('Záznam je smazaný.', $handle(new JsonResponse(['message' => 'Record was deleted.']))->getData()->message);
        $this->assertSame('Record was deleted.', $handle(new JsonResponse(['data' => [], 'message' => 'Record was deleted.']))->getData()->message);
        $this->assertSame(['Record not found.'], $handle(new JsonResponse(['Record not found.'], 422))->getData());
        $this->assertSame('Record not found.', $handle(response('Record not found.', 500))->getContent());

        $this->app->setLocale('en');
        $this->assertSame('Record not found.', $handle(new JsonResponse($body, 422))->getData()->message);
    }

    /**
     * @description The answers of exceptions go through the translation as well.
     * @input A route refusing the access (403) and one over its limit (429).
     * @output Czech messages.
     */
    public function test_answers_of_exceptions_are_czech(): void
    {
        Route::get('/api/test-forbidden', fn () => throw new \Illuminate\Auth\Access\AuthorizationException())->middleware('api');
        Route::get('/api/test-limit', fn () => ['ok' => true])->middleware(['api', 'throttle:1,1']);

        $this->getJson('/api/test-forbidden')->assertForbidden()->assertJsonPath('message', 'K tomuto kroku nemáte oprávnění.');
        $this->getJson('/api/test-limit')->assertOk();
        $this->getJson('/api/test-limit')->assertTooManyRequests()->assertJsonPath('message', 'Příliš mnoho požadavků. Zkuste to prosím později.');
    }

    /**
     * @description A sentence with highlighted values: the values are bold and escaped, the sentence too.
     * @input EmailText::rich() with a value carrying HTML; an unknown sentence with HTML.
     * @output Escaped HTML, only `<strong>` around the value.
     */
    public function test_highlighted_values_are_escaped(): void
    {
        $this->assertSame('IP adresa: <strong style="color:#222222;">&lt;b&gt;1&lt;/b&gt;</strong>', (string) EmailText::rich('IP address: :value', ['value' => '<b>1</b>']));
        $this->assertSame('&lt;i&gt; <strong style="color:#222222;">5</strong>', (string) EmailText::rich('<i> :n', ['n' => 5]));
    }

    /**
     * @description Every e-mail of the accounts is Czech - subject, text, number of minutes / hours and
     *   the language of the document - and signed by the company with its contact.
     * @input The six Mailables for one account; a company profile.
     * @output Czech subjects and sentences; lang="cs"; no English sentence of the dictionary.
     */
    public function test_account_emails_are_czech(): void
    {
        $user = $this->userWith([]);
        $user->full_name = 'Jana <b>Nová</b>';
        SiteSetting::query()->delete();
        SiteSetting::query()->forceCreate(['company_name' => 'Grácie Testovací', 'contact_email' => 'info@gracie.example']);
        $mails = [
            'Aktivace účtu' => [new AccountActivationMail($user, 'token'), ['Nastavit heslo a aktivovat účet', 'Odkaz platí 48 hodin a jde použít jen jednou.']],
            'Ověřovací kód pro přihlášení' => [new TwoFactorCodeMail($user, '123456', 10), ['Kód platí 10 minut.', '123456']],
            'Žádost o obnovení hesla' => [new PasswordResetRequested($user, 'https://example.com/r', 1), ['Odkaz platí 1 minutu a jde použít jen jednou.', $user->user_email . '</strong>.']],
            'Nastavte si nové heslo k účtu' => [new PasswordResetRequested($user, 'https://example.com/r', 1440, true), ['Odkaz platí 24 hodin a jde použít jen jednou.', 'Nové heslo si zvolíte sami']],
            'Vaše heslo se změnilo' => [new PasswordChangedNotification($user, '1. 1. 2027'), ['Heslo k vašemu účtu se změnilo 1. 1. 2027.', 'Nebyli jste to vy?']],
            'Váš přihlašovací e-mail se změnil' => [new EmailChangedNotification($user, 'old@example.com', '1. 1. 2027'), ['old@example.com</strong> na <strong']],
            'Dvoufázové ověření vašeho účtu je vypnuté' => [new TwoFactorDisabledNotification($user, '1. 1. 2027'), ['Můj účet → Zabezpečení']],
        ];
        foreach ($mails as $subject => [$mail, $expected]) {
            $mail->assertHasSubject($subject);
            $this->assertCzechMail($mail->render(), [...$expected, 'S pozdravem<br>', 'Grácie Testovací', 'info@gracie.example']);
        }
    }

    /**
     * @description The alerts for the administrators are Czech: a security event and the system status
     *   (its checks, their results, the number of problems in the right form).
     * @input A critical and a probing event; a run with two failing checks and a warning, then resolved.
     * @output Czech subjects and sentences, the names of the admin.
     */
    public function test_alert_emails_are_czech(): void
    {
        $event = new CoreSecurityEvent();
        $event->forceFill(['id' => 5, 'event_type' => 'login_brute_force_suspected', 'ip_address' => null, 'route' => 'api/login', 'occurrences' => 7, 'last_seen_at' => now()]);
        $critical = new SecurityAlertMail($event, 60);
        $critical->assertHasSubject('Bezpečnostní upozornění: Podezření na brute-force útok');
        $this->assertCzechMail($critical->render(), ['Kritická bezpečnostní událost: Podezření na brute-force útok', 'následujících 60 minut', 'neznámá</strong>', '>7</strong>']);
        $probing = new SecurityAlertMail($event, 30, SecurityAlertMail::KIND_PROBING);
        $probing->assertHasSubject('Opakovaný pokus o útok: Podezření na brute-force útok');
        $this->assertCzechMail($probing->render(), ['i se zkoušenými adresami']);

        $run = new CoreSystemCheck();
        $run->forceFill(['created_at' => now(), 'checks' => [
            ['key' => 'database', 'status' => 'fail', 'code' => 'unreachable', 'values' => []],
            ['key' => 'backups', 'status' => 'fail', 'code' => 'old', 'values' => ['hours' => 50]],
            ['key' => 'mail', 'status' => 'warn', 'code' => 'odd', 'values' => []],
        ]]);
        $problem = new SystemStatusAlertMail(SystemStatusAlertMail::PROBLEM, $run, ['database', 'backups']);
        $this->assertStringEndsWith('Stav systému: 2 nové problémy', $problem->envelope()->subject);
        $this->assertCzechMail($problem->render(), ['Databáze není dostupná.', 'Nejnovější záloha je stará 50 h – noční záloha neproběhla.', 'Výsledek: odd.', 'Ke každému problému přijde jeden e-mail']);
        $resolved = new SystemStatusAlertMail(SystemStatusAlertMail::RESOLVED, $run, ['database']);
        $this->assertStringEndsWith('Stav systému: vyřešeno', $resolved->envelope()->subject);
        $this->assertCzechMail($resolved->render(), ['Kontrola systému je zase v pořádku', 'Stále hlásí chybu']);
    }

    /**
     * @description Checks a rendered e-mail: the expected parts, Czech document, no sentence left in English.
     * @param string $html Rendered e-mail.
     * @param string[] $expected Parts of the HTML.
     */
    private function assertCzechMail(string $html, array $expected): void
    {
        $this->assertStringContainsString('<html lang="cs">', $html);
        $this->assertStringContainsString('S pozdravem', $html);
        $this->assertStringNotContainsString('<b>', $html);
        foreach ($expected as $part) {
            $this->assertStringContainsString($part, $html);
        }
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES);
        foreach (array_keys($this->texts) as $english) {
            if (str_word_count($english) > 3 && !preg_match('/[:{]/', $english)) {
                $this->assertStringNotContainsString($english, $text);
            }
        }
    }

    /**
     * @description Sentences for people in a PHP source: the text of `'message' => …`, every other
     *   array value that is a whole sentence, the constants *MESSAGE and the calls in SENTENCE_CALLS.
     * @param string $code PHP source.
     * @return array{0: string[], 1: string[]} Sentences; pieces put together with variables.
     */
    private function sentencesOf(string $code): array
    {
        $tokens = array_values(array_filter(PhpToken::tokenize($code), fn (PhpToken $t) => !$t->isIgnorable()));
        $literal = fn (PhpToken $token): string => stripslashes(substr($token->text, 1, -1));
        $sentences = $composed = [];
        foreach ($tokens as $i => $token) {
            $next = $tokens[$i + 1] ?? null;
            $value = $tokens[$i + 2] ?? null;
            if ($token->text === "'message'" && $next?->text === '=>' && $value) {
                if ($value->text === '"' || ($value->is(T_CONSTANT_ENCAPSED_STRING) && ($tokens[$i + 3]->text ?? '') === '.')) {
                    $composed[] = $value->text . ($tokens[$i + 3]->text ?? '');
                } elseif ($value->is(T_CONSTANT_ENCAPSED_STRING)) {
                    $sentences[] = $literal($value);
                }
            }
            // messages of validate() and lists of answers in the controllers
            if ($token->text === '=>' && $next?->is(T_CONSTANT_ENCAPSED_STRING) && preg_match('/^[A-Z][^\\\\]* .*\.$/', $literal($next))) {
                $sentences[] = $literal($next);
            }
            if ($token->is(T_CONST) && str_ends_with($next?->text ?? '', 'MESSAGE') && $tokens[$i + 3]->is(T_CONSTANT_ENCAPSED_STRING)) {
                $sentences[] = $literal($tokens[$i + 3]);
            }
            $argument = self::SENTENCE_CALLS[ltrim($token->text, '\\')] ?? null;
            if ($argument !== null && $next?->text === '(') {
                $sentences = [...$sentences, ...$this->argument($tokens, $i + 2, $argument, $literal)];
            }
        }

        // keys of the validator have their own file; a permission or a class name is no sentence
        return [array_values(array_filter($sentences, fn (string $s) => preg_match('/[A-Z ]/', $s) && !str_contains($s, '\\'))), $composed];
    }

    /**
     * @description Literals of one argument of a call.
     * @param PhpToken[] $tokens Tokens of the source.
     * @param int $from Index after the opening bracket.
     * @param int $number Number of the argument from 0.
     * @param callable $literal Text of a literal token.
     * @return string[]
     */
    private function argument(array $tokens, int $from, int $number, callable $literal): array
    {
        $found = [];
        for ($depth = 0, $at = 0, $i = $from; isset($tokens[$i]) && $depth >= 0; $i++) {
            $text = $tokens[$i]->text;
            if (in_array($text, ['(', '[', '{'], true)) {
                $depth++;
            } elseif (in_array($text, [')', ']', '}'], true)) {
                $depth--;
            } elseif ($text === ',' && $depth === 0) {
                $at++;
            } elseif ($at === $number && $depth === 0 && $tokens[$i]->is(T_CONSTANT_ENCAPSED_STRING)) {
                $found[] = $literal($tokens[$i]);
            }
        }

        return $found;
    }
}
